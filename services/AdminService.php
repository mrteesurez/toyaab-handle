<?php
/**
 * Admin and moderation domain logic (Phase 11.1).
 *
 * Enforces permission boundaries, validation, handle conflict safety,
 * media cleanup, and deterministic audit logging across every admin action.
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Admin.php';
require_once TH_ROOT . '/models/Report.php';
require_once TH_ROOT . '/services/HandleService.php';
require_once TH_ROOT . '/services/ProfileService.php';
require_once TH_ROOT . '/includes/upload.php';

function admin_moderation_statuses(): array
{
    return TH_PROFILE_MODERATION_STATUSES;
}

function admin_clearable_fields(): array
{
    return TH_MODERATION_CLEARABLE_FIELDS;
}

// ------------------------------------------------------------ user actions --

/**
 * @return array{ok:bool, error:?string}
 */
function admin_action_suspend_user(array $admin, int $targetUserId, ?string $reason): array
{
    $target = admin_user_detail($targetUserId);
    if ($target === null) {
        return ['ok' => false, 'error' => 'Account not found.'];
    }
    if ((int) $target['id'] === (int) $admin['id']) {
        return ['ok' => false, 'error' => 'You cannot suspend your own administrator account.'];
    }
    if (!empty($target['deleted_at'])) {
        return ['ok' => false, 'error' => 'Deleted accounts cannot be suspended.'];
    }
    if (($target['role'] ?? 'user') === 'admin' && !th_is_full_admin($admin)) {
        return ['ok' => false, 'error' => 'Only a full administrator can suspend an admin account.'];
    }

    $cleanReason = trim(th_clean((string) $reason));
    if (mb_strlen($cleanReason) > 255) {
        $cleanReason = mb_substr($cleanReason, 0, 255);
    }

    $pdo = th_db();
    $pdo->beginTransaction();
    try {
        admin_user_suspend($targetUserId, (int) $admin['id'], $cleanReason !== '' ? $cleanReason : null);
        admin_log_action(
            (int) $admin['id'],
            'user.suspend',
            'user',
            $targetUserId,
            $target['username'] ?: $target['email'],
            ['reason' => $cleanReason !== '' ? $cleanReason : null, 'previous_status' => $target['status']]
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return ['ok' => true, 'error' => null];
}

/**
 * @return array{ok:bool, error:?string}
 */
function admin_action_unsuspend_user(array $admin, int $targetUserId): array
{
    $target = admin_user_detail($targetUserId);
    if ($target === null) {
        return ['ok' => false, 'error' => 'Account not found.'];
    }
    if (!empty($target['deleted_at'])) {
        return ['ok' => false, 'error' => 'Deleted accounts cannot be unsuspended.'];
    }
    if (($target['status'] ?? '') !== 'suspended') {
        return ['ok' => false, 'error' => 'That account is not suspended.'];
    }

    $pdo = th_db();
    $pdo->beginTransaction();
    try {
        admin_user_unsuspend($targetUserId);
        admin_log_action(
            (int) $admin['id'],
            'user.unsuspend',
            'user',
            $targetUserId,
            $target['username'] ?: $target['email'],
            ['previous_reason' => $target['suspended_reason'] ?? null]
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return ['ok' => true, 'error' => null];
}

/**
 * @return array{ok:bool, error:?string}
 */
function admin_action_delete_user(array $admin, int $targetUserId, ?string $note): array
{
    if (!th_is_full_admin($admin)) {
        return ['ok' => false, 'error' => 'Only a full administrator can delete accounts.'];
    }

    $target = admin_user_detail($targetUserId);
    if ($target === null) {
        return ['ok' => false, 'error' => 'Account not found.'];
    }
    if ((int) $target['id'] === (int) $admin['id']) {
        return ['ok' => false, 'error' => 'You cannot delete your own administrator account.'];
    }
    if (!empty($target['deleted_at'])) {
        return ['ok' => false, 'error' => 'That account is already deleted.'];
    }

    $cleanNote = trim(th_clean((string) $note));
    if (mb_strlen($cleanNote) > 255) {
        $cleanNote = mb_substr($cleanNote, 0, 255);
    }

    admin_user_soft_delete($targetUserId);
    admin_log_action(
        (int) $admin['id'],
        'user.delete',
        'user',
        $targetUserId,
        $target['username'] ?: $target['email'],
        ['note' => $cleanNote !== '' ? $cleanNote : null, 'previous_status' => $target['status']]
    );

    return ['ok' => true, 'error' => null];
}

// ---------------------------------------------------------- handle actions --

/**
 * Reserve or protect a handle in the database.
 *
 * @return array{ok:bool, error:?string, handle:string}
 */
function admin_action_reserve_handle(
    array $admin,
    string $rawHandle,
    bool $isProtected,
    ?string $reason,
    bool $releaseOwner = false
): array {
    $handle = handle_normalize($rawHandle);
    if ($err = handle_format_error($handle)) {
        return ['ok' => false, 'error' => $err, 'handle' => $handle];
    }

    if (in_array($handle, th_config_reserved_handles(), true)) {
        return ['ok' => false, 'error' => '@' . $handle . ' is already system-protected in config/reserved_handles.php.', 'handle' => $handle];
    }

    $cleanReason = trim(th_clean((string) $reason));
    if (mb_strlen($cleanReason) > 255) {
        $cleanReason = mb_substr($cleanReason, 0, 255);
    }

    $owner = admin_handle_owner($handle);
    if ($owner !== null && !$releaseOwner) {
        return [
            'ok'     => false,
            'error'  => '@' . $handle . ' is currently assigned to an account (' . ($owner['email'] ?? 'user #' . $owner['id']) . '). Release it first or check "Release from current account".',
            'handle' => $handle,
        ];
    }

    $pdo = th_db();
    $pdo->beginTransaction();
    try {
        if ($owner !== null && $releaseOwner) {
            admin_handle_release_user((int) $owner['id']);
            admin_log_action(
                (int) $admin['id'],
                'handle.release',
                'handle',
                (int) $owner['id'],
                $handle,
                ['released_user_id' => (int) $owner['id'], 'released_email' => $owner['email'] ?? null, 'for_reserve' => true]
            );
        }

        admin_handle_upsert_reserved($handle, $isProtected, $cleanReason !== '' ? $cleanReason : null, (int) $admin['id']);
        admin_log_action(
            (int) $admin['id'],
            $isProtected ? 'handle.protect' : 'handle.reserve',
            'handle',
            null,
            $handle,
            ['is_protected' => $isProtected, 'reason' => $cleanReason !== '' ? $cleanReason : null]
        );

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    handle_clear_reserved_cache();

    return ['ok' => true, 'error' => null, 'handle' => $handle];
}

/**
 * Release a handle from an owning user and/or remove its DB reservation.
 *
 * @return array{ok:bool, error:?string, message:string}
 */
function admin_action_release_handle(array $admin, string $rawHandle, ?string $note = null): array
{
    $handle = handle_normalize($rawHandle);
    if ($err = handle_format_error($handle)) {
        return ['ok' => false, 'error' => $err, 'message' => ''];
    }

    $owner       = admin_handle_owner($handle);
    $reservedRow = admin_handle_reserved_row($handle);
    $inConfig    = in_array($handle, th_config_reserved_handles(), true);

    if ($owner === null && $reservedRow === null) {
        return [
            'ok'      => false,
            'error'   => $inConfig
                ? '@' . $handle . ' is protected in config/reserved_handles.php and cannot be released via the web panel.'
                : '@' . $handle . ' is neither claimed by a user nor reserved in the database.',
            'message' => '',
        ];
    }

    $cleanNote = trim(th_clean((string) $note));
    if (mb_strlen($cleanNote) > 255) {
        $cleanNote = mb_substr($cleanNote, 0, 255);
    }

    $releasedOwner = false;
    $removedReserve = false;

    $pdo = th_db();
    $pdo->beginTransaction();
    try {
        if ($owner !== null) {
            $releasedOwner = admin_handle_release_user((int) $owner['id']);
        }
        if ($reservedRow !== null) {
            $removedReserve = admin_handle_delete_reserved($handle);
        }

        admin_log_action(
            (int) $admin['id'],
            'handle.release',
            'handle',
            $owner !== null ? (int) $owner['id'] : null,
            $handle,
            [
                'released_owner'  => $releasedOwner,
                'owner_email'     => $owner['email'] ?? null,
                'removed_reserve' => $removedReserve,
                'note'            => $cleanNote !== '' ? $cleanNote : null,
            ]
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    handle_clear_reserved_cache();

    $msg = '@' . $handle . ' released.';
    if ($inConfig) {
        $msg .= ' Note: this handle remains in config/reserved_handles.php.';
    }

    return ['ok' => true, 'error' => null, 'message' => $msg];
}

// --------------------------------------------------------- profile actions --

/**
 * @return array{ok:bool, error:?string}
 */
function admin_action_moderate_profile(array $admin, int $profileId, string $status, ?string $note): array
{
    $profile = admin_profile_detail($profileId);
    if ($profile === null) {
        return ['ok' => false, 'error' => 'Profile not found.'];
    }
    if (!array_key_exists($status, TH_PROFILE_MODERATION_STATUSES)) {
        return ['ok' => false, 'error' => 'Invalid moderation status.'];
    }

    $cleanNote = trim(th_clean((string) $note));
    if (mb_strlen($cleanNote) > 500) {
        $cleanNote = mb_substr($cleanNote, 0, 500);
    }

    admin_profile_set_moderation($profileId, $status, $cleanNote !== '' ? $cleanNote : null, (int) $admin['id']);
    admin_log_action(
        (int) $admin['id'],
        $status === 'hidden' ? 'profile.hide' : 'profile.moderate',
        'profile',
        $profileId,
        $profile['username'] ?: ($profile['display_name'] ?: 'profile#' . $profileId),
        [
            'previous_status' => $profile['moderation_status'] ?? 'approved',
            'new_status'      => $status,
            'note'            => $cleanNote !== '' ? $cleanNote : null,
        ]
    );

    return ['ok' => true, 'error' => null];
}

/**
 * @param array<int,mixed> $fields
 * @return array{ok:bool, error:?string, cleared:array<int,string>}
 */
function admin_action_clear_profile_fields(array $admin, int $profileId, array $fields, ?string $note): array
{
    $profile = admin_profile_detail($profileId);
    if ($profile === null) {
        return ['ok' => false, 'error' => 'Profile not found.', 'cleared' => []];
    }

    $valid = [];
    foreach ($fields as $f) {
        $key = th_str($f);
        if (array_key_exists($key, TH_MODERATION_CLEARABLE_FIELDS)) {
            $valid[] = $key;
        }
    }
    $valid = array_values(array_unique($valid));
    if ($valid === []) {
        return ['ok' => false, 'error' => 'Select at least one profile field to clear.', 'cleared' => []];
    }

    $cleanNote = trim(th_clean((string) $note));
    if (mb_strlen($cleanNote) > 500) {
        $cleanNote = mb_substr($cleanNote, 0, 500);
    }

    $cleared = admin_profile_clear_fields($profileId, $valid, $cleanNote !== '' ? $cleanNote : null, (int) $admin['id']);
    $ownerUser = user_find((int) $profile['user_id']);
    if ($ownerUser !== null) {
        profile_refresh_completion($ownerUser, $profileId);
    }

    admin_log_action(
        (int) $admin['id'],
        'profile.clear_fields',
        'profile',
        $profileId,
        $profile['username'] ?: ($profile['display_name'] ?: 'profile#' . $profileId),
        ['cleared_fields' => $cleared, 'note' => $cleanNote !== '' ? $cleanNote : null]
    );

    return ['ok' => true, 'error' => null, 'cleared' => $cleared];
}

/**
 * @return array{ok:bool, error:?string}
 */
function admin_action_remove_profile_media(array $admin, int $profileId, string $kind): array
{
    $profile = admin_profile_detail($profileId);
    if ($profile === null) {
        return ['ok' => false, 'error' => 'Profile not found.'];
    }

    $kind = $kind === 'cover' ? 'cover' : 'avatar';
    $path  = $kind === 'cover' ? ($profile['cover_path'] ?? null) : ($profile['avatar_path'] ?? null);
    $thumb = $kind === 'cover' ? ($profile['cover_thumb_path'] ?? null) : ($profile['avatar_thumb_path'] ?? null);

    profile_update_image($profileId, $kind, null, null);
    th_delete_upload($path);
    th_delete_upload($thumb);

    $ownerUser = user_find((int) $profile['user_id']);
    if ($ownerUser !== null) {
        profile_refresh_completion($ownerUser, $profileId);
    }

    admin_log_action(
        (int) $admin['id'],
        'profile.remove_media',
        'profile',
        $profileId,
        $profile['username'] ?: ($profile['display_name'] ?: 'profile#' . $profileId),
        ['kind' => $kind]
    );

    return ['ok' => true, 'error' => null];
}

/**
 * @return array{ok:bool, error:?string}
 */
function admin_action_moderate_link(array $admin, int $profileId, int $linkId, string $op): array
{
    $profile = admin_profile_detail($profileId);
    if ($profile === null) {
        return ['ok' => false, 'error' => 'Profile not found.'];
    }

    $link = admin_profile_link_find($linkId, $profileId);
    if ($link === null) {
        return ['ok' => false, 'error' => 'Link not found for this profile.'];
    }

    if (!in_array($op, ['hide', 'show', 'delete'], true)) {
        return ['ok' => false, 'error' => 'Invalid link action.'];
    }

    if ($op === 'delete') {
        admin_profile_link_delete($linkId, $profileId);
    } else {
        admin_profile_link_set_visible($linkId, $profileId, $op === 'show');
    }

    admin_log_action(
        (int) $admin['id'],
        'profile.link_' . $op,
        'profile',
        $profileId,
        $profile['username'] ?: 'profile#' . $profileId,
        ['link_id' => $linkId, 'label' => $link['label'] ?? '', 'url' => $link['url'] ?? '']
    );

    return ['ok' => true, 'error' => null];
}

// ---------------------------------------------------------- report actions --

/**
 * @return array{ok:bool, error:?string}
 */
function admin_action_update_report(
    array $admin,
    int $reportId,
    string $status,
    ?string $resolutionNote,
    string $moderationAction = 'none'
): array {
    $report = report_find($reportId);
    if ($report === null) {
        return ['ok' => false, 'error' => 'Report not found.'];
    }
    if (!array_key_exists($status, TH_REPORT_STATUSES)) {
        return ['ok' => false, 'error' => 'Invalid report status.'];
    }

    $cleanNote = trim(th_clean((string) $resolutionNote));
    if (mb_strlen($cleanNote) > 500) {
        $cleanNote = mb_substr($cleanNote, 0, 500);
    }

    report_update_status($reportId, $status, $cleanNote !== '' ? $cleanNote : null, (int) $admin['id']);
    admin_log_action(
        (int) $admin['id'],
        'report.update',
        'report',
        $reportId,
        '@' . ($report['reported_handle'] ?? ''),
        [
            'previous_status'   => $report['status'] ?? 'open',
            'new_status'        => $status,
            'resolution_note'   => $cleanNote !== '' ? $cleanNote : null,
            'moderation_action' => $moderationAction,
        ]
    );

    if ($moderationAction === 'flag_profile' && !empty($report['reported_profile_id'])) {
        admin_action_moderate_profile($admin, (int) $report['reported_profile_id'], 'flagged', $cleanNote ?: ('Flagged from report #' . $reportId));
    } elseif ($moderationAction === 'hide_profile' && !empty($report['reported_profile_id'])) {
        admin_action_moderate_profile($admin, (int) $report['reported_profile_id'], 'hidden', $cleanNote ?: ('Hidden from report #' . $reportId));
    } elseif ($moderationAction === 'suspend_user' && !empty($report['reported_user_id'])) {
        admin_action_suspend_user($admin, (int) $report['reported_user_id'], $cleanNote ?: ('Suspended from report #' . $reportId));
    }

    return ['ok' => true, 'error' => null];
}
