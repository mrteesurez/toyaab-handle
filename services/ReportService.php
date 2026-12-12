<?php
/**
 * Public reporting business logic (Phase 11.1).
 *
 * Accepts abuse/impersonation/malicious-link reports without disclosing whether
 * private, pending, or suspended accounts exist.
 */

declare(strict_types=1);

require_once TH_ROOT . '/models/Report.php';
require_once TH_ROOT . '/models/User.php';
require_once TH_ROOT . '/models/Profile.php';
require_once TH_ROOT . '/services/HandleService.php';

function report_categories(): array
{
    return TH_REPORT_CATEGORIES;
}

function report_statuses(): array
{
    return TH_REPORT_STATUSES;
}

/**
 * Validate a submitted public report.
 *
 * @param array<string,mixed> $input
 * @return array{errors:array<string,string>, data:array{handle:string,category:string,description:?string}}
 */
function report_validate(array $input): array
{
    $errors = [];

    $handle = handle_normalize(th_str($input['handle'] ?? null));
    if ($handle === '') {
        $errors['handle'] = 'Enter the @handle of the profile you are reporting.';
    } elseif (!handle_is_valid($handle)) {
        $errors['handle'] = 'Enter a valid Toyaab Handle (3-30 letters, numbers or underscores).';
    }

    $category = th_clean(th_str($input['category'] ?? null));
    if (!array_key_exists($category, TH_REPORT_CATEGORIES)) {
        $errors['category'] = 'Choose the reason that best describes the issue.';
    }

    $description = trim(th_clean(th_str($input['description'] ?? null)));
    if (mb_strlen($description) > 1000) {
        $errors['description'] = 'Please keep additional details under 1000 characters.';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'handle'      => $handle,
            'category'    => $category,
            'description' => $description !== '' ? $description : null,
        ],
    ];
}

/**
 * Submit a report safely. Never leaks private profile presence in the return payload.
 *
 * @param array<string,mixed> $input
 * @return array{ok:bool, errors:array<string,string>, report_id:?int}
 */
function report_submit(array $input, ?array $reporterUser = null): array
{
    $validated = report_validate($input);
    if ($validated['errors'] !== []) {
        return ['ok' => false, 'errors' => $validated['errors'], 'report_id' => null];
    }

    $data = $validated['data'];
    $reportedUserId    = null;
    $reportedProfileId = null;

    if (!handle_is_reserved($data['handle'])) {
        $targetUser = user_find_by_username($data['handle']);
        if ($targetUser !== null && ($targetUser['status'] ?? '') !== 'deactivated') {
            $reportedUserId = (int) $targetUser['id'];
            $profile        = profile_find_by_user($reportedUserId);
            if ($profile !== null && !empty($profile['id'])) {
                $reportedProfileId = (int) $profile['id'];
            }
        }
    }

    $reporterId = $reporterUser !== null && !empty($reporterUser['id'])
        ? (int) $reporterUser['id']
        : null;

    $reportId = report_create(
        $data['handle'],
        $reportedUserId,
        $reportedProfileId,
        $reporterId,
        $data['category'],
        $data['description']
    );

    return ['ok' => true, 'errors' => [], 'report_id' => $reportId];
}
