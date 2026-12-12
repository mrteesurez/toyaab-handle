<?php
/**
 * Subscription, plan, feature matrix, payment, and event data access (Phase 13).
 *
 * Every query uses PDO prepared statements. Read helpers gracefully catch
 * SQLSTATE 42S02 (missing table) so existing installs stay online before
 * database/migrations/009_monetization_subscriptions.sql is applied.
 */

declare(strict_types=1);

const TH_SUBSCRIPTION_STATUSES = [
    'active'    => 'Active',
    'trialing'  => 'Trialing',
    'past_due'  => 'Past due',
    'cancelled' => 'Cancelled',
    'expired'   => 'Expired',
    'suspended' => 'Suspended',
];

const TH_PAYMENT_STATUSES = [
    'pending'   => 'Pending',
    'succeeded' => 'Succeeded',
    'failed'    => 'Failed',
    'refunded'  => 'Refunded',
    'cancelled' => 'Cancelled',
];

function th_is_missing_table_exception(Throwable $e): bool
{
    if (!$e instanceof PDOException) {
        return false;
    }

    $code = (string) $e->getCode();
    $info = is_array($e->errorInfo ?? null) ? $e->errorInfo : [];
    $driverCode = (int) ($info[1] ?? 0);

    return $code === '42S02' || $driverCode === 1146;
}

// ------------------------------------------------------------------ plans ---

function subscription_plans_all(bool $activeOnly = true): array
{
    $sql = 'SELECT * FROM plans';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY display_order ASC, id ASC';

    try {
        return th_fetch_all($sql);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

function subscription_plan_find_by_slug(string $slug): ?array
{
    try {
        return th_fetch('SELECT * FROM plans WHERE slug = ? AND is_active = 1 LIMIT 1', [strtolower(trim($slug))]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

function subscription_plan_find_by_id(int $planId): ?array
{
    try {
        return th_fetch('SELECT * FROM plans WHERE id = ? LIMIT 1', [$planId]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

function subscription_features_matrix_rows(): array
{
    $sql = 'SELECT f.id AS feature_id,
                   f.feature_key,
                   f.name,
                   f.description,
                   f.feature_type,
                   f.implementation_status,
                   f.display_order,
                   p.slug AS plan_slug,
                   l.is_enabled,
                   l.limit_value,
                   l.limit_label
              FROM plan_features f
              INNER JOIN plan_feature_limits l ON l.feature_id = f.id
              INNER JOIN plans p ON p.id = l.plan_id
             WHERE p.is_active = 1
             ORDER BY f.display_order ASC, f.id ASC, p.display_order ASC';

    try {
        return th_fetch_all($sql);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

function subscription_plan_entitlements_map(int $planId): array
{
    $sql = 'SELECT f.feature_key,
                   f.name,
                   f.description,
                   f.feature_type,
                   f.implementation_status,
                   l.is_enabled,
                   l.limit_value,
                   l.limit_label
              FROM plan_feature_limits l
              INNER JOIN plan_features f ON f.id = l.feature_id
             WHERE l.plan_id = ?
             ORDER BY f.display_order ASC, f.id ASC';

    try {
        $rows = th_fetch_all($sql, [$planId]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }

    $map = [];
    foreach ($rows as $row) {
        $map[(string) $row['feature_key']] = $row;
    }

    return $map;
}

// ---------------------------------------------------------- subscriptions ---

function subscription_find_by_user(int $userId): ?array
{
    $sql = 'SELECT s.*,
                   p.slug AS plan_slug,
                   p.name AS plan_name,
                   p.description AS plan_description,
                   p.target_audience AS plan_target_audience,
                   p.monthly_price AS plan_monthly_price,
                   p.annual_price AS plan_annual_price,
                   p.currency AS plan_currency,
                   pp.slug AS pending_plan_slug,
                   pp.name AS pending_plan_name
              FROM subscriptions s
              INNER JOIN plans p ON p.id = s.plan_id
              LEFT JOIN plans pp ON pp.id = s.pending_plan_id
             WHERE s.user_id = ?
             LIMIT 1';

    try {
        return th_fetch($sql, [$userId]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

function subscription_find_by_id(int $subscriptionId): ?array
{
    $sql = 'SELECT s.*,
                   p.slug AS plan_slug,
                   p.name AS plan_name,
                   p.monthly_price AS plan_monthly_price,
                   p.annual_price AS plan_annual_price,
                   p.currency AS plan_currency,
                   pp.slug AS pending_plan_slug,
                   pp.name AS pending_plan_name,
                   u.name AS user_name,
                   u.email AS user_email,
                   u.username AS user_username,
                   u.username_display AS user_username_display,
                   u.status AS user_status,
                   u.deleted_at AS user_deleted_at
              FROM subscriptions s
              INNER JOIN plans p ON p.id = s.plan_id
              INNER JOIN users u ON u.id = s.user_id
              LEFT JOIN plans pp ON pp.id = s.pending_plan_id
             WHERE s.id = ?
             LIMIT 1';

    try {
        return th_fetch($sql, [$subscriptionId]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

function subscription_find_by_gateway_sub(string $gateway, string $gatewaySubRef): ?array
{
    if ($gateway === '' || $gatewaySubRef === '') {
        return null;
    }

    $sql = 'SELECT s.*, p.slug AS plan_slug, p.name AS plan_name
              FROM subscriptions s
              INNER JOIN plans p ON p.id = s.plan_id
             WHERE s.gateway = ? AND s.gateway_subscription_ref = ?
             LIMIT 1';

    try {
        return th_fetch($sql, [strtolower(trim($gateway)), trim($gatewaySubRef)]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

function subscription_assign_personal_row(int $userId): ?int
{
    $personal = subscription_plan_find_by_slug('personal');
    if ($personal === null) {
        return null;
    }

    try {
        th_query(
            "INSERT IGNORE INTO subscriptions
                (user_id, plan_id, billing_interval, status, cancel_at_period_end, started_at, current_period_start, current_period_end)
             VALUES (?, ?, 'lifetime', 'active', 0, NOW(), NOW(), NULL)",
            [$userId, (int) $personal['id']]
        );
        $sub = subscription_find_by_user($userId);

        return $sub !== null ? (int) $sub['id'] : null;
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

function subscription_update_row(int $subscriptionId, array $fields): void
{
    $allowed = [
        'plan_id',
        'billing_interval',
        'status',
        'cancel_at_period_end',
        'pending_plan_id',
        'pending_billing_interval',
        'current_period_start',
        'current_period_end',
        'trial_ends_at',
        'cancelled_at',
        'expired_at',
        'suspended_at',
        'suspended_reason',
        'gateway',
        'gateway_customer_ref',
        'gateway_subscription_ref',
    ];

    $set    = [];
    $params = [];
    foreach ($fields as $col => $val) {
        if (!in_array($col, $allowed, true)) {
            continue;
        }
        $set[]    = "`{$col}` = ?";
        $params[] = $val;
    }

    if ($set === []) {
        return;
    }

    $params[] = $subscriptionId;
    th_query('UPDATE subscriptions SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
}

// --------------------------------------------------------------- payments ---

function subscription_payment_create(array $data): int
{
    $pdo = th_db();
    th_query(
        'INSERT INTO payments
            (user_id, subscription_id, plan_id, billing_interval, amount, currency, payment_status, payment_gateway, gateway_reference, gateway_event_id, description, payment_date)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
        [
            (int) $data['user_id'],
            $data['subscription_id'] !== null ? (int) $data['subscription_id'] : null,
            (int) $data['plan_id'],
            (string) $data['billing_interval'],
            number_format((float) $data['amount'], 2, '.', ''),
            strtoupper((string) ($data['currency'] ?? 'USD')),
            (string) ($data['payment_status'] ?? 'pending'),
            strtolower((string) $data['payment_gateway']),
            (string) $data['gateway_reference'],
            $data['gateway_event_id'] ?? null,
            mb_substr((string) ($data['description'] ?? 'Subscription charge'), 0, 255),
        ]
    );

    return (int) $pdo->lastInsertId();
}

function subscription_payment_find_by_ref(string $gateway, string $reference): ?array
{
    $sql = 'SELECT pm.*, p.slug AS plan_slug, p.name AS plan_name
              FROM payments pm
              INNER JOIN plans p ON p.id = pm.plan_id
             WHERE pm.payment_gateway = ? AND pm.gateway_reference = ?
             LIMIT 1';

    try {
        return th_fetch($sql, [strtolower(trim($gateway)), trim($reference)]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return null;
        }
        throw $e;
    }
}

function subscription_payment_find_for_update(string $gateway, string $reference): ?array
{
    $sql = 'SELECT pm.*, p.slug AS plan_slug, p.name AS plan_name
              FROM payments pm
              INNER JOIN plans p ON p.id = pm.plan_id
             WHERE pm.payment_gateway = ? AND pm.gateway_reference = ?
             LIMIT 1
             FOR UPDATE';

    return th_fetch($sql, [strtolower(trim($gateway)), trim($reference)]);
}

function subscription_payment_mark_status(int $paymentId, string $status, ?string $gatewayEventId = null, bool $setVerifiedNow = false): void
{
    $sql = 'UPDATE payments SET payment_status = ?, gateway_event_id = COALESCE(?, gateway_event_id)';
    if ($setVerifiedNow) {
        $sql .= ', verified_at = COALESCE(verified_at, NOW())';
    }
    $sql .= ' WHERE id = ?';

    th_query($sql, [$status, $gatewayEventId, $paymentId]);
}

function subscription_payments_for_user(int $userId, int $limit = 25): array
{
    $limit = max(1, min(100, $limit));
    $sql = "SELECT pm.*, p.name AS plan_name, p.slug AS plan_slug
              FROM payments pm
              INNER JOIN plans p ON p.id = pm.plan_id
             WHERE pm.user_id = ?
             ORDER BY pm.created_at DESC, pm.id DESC
             LIMIT {$limit}";

    try {
        return th_fetch_all($sql, [$userId]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

// --------------------------------------------------- subscription events ---

function subscription_event_exists(string $gateway, string $gatewayEventId): bool
{
    if ($gateway === '' || $gatewayEventId === '') {
        return false;
    }

    try {
        return th_fetch(
            'SELECT id FROM subscription_events WHERE gateway = ? AND gateway_event_id = ? LIMIT 1',
            [strtolower(trim($gateway)), trim($gatewayEventId)]
        ) !== null;
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return false;
        }
        throw $e;
    }
}

function subscription_event_record(
    ?int $subscriptionId,
    int $userId,
    string $eventType,
    ?string $summary = null,
    ?int $paymentId = null,
    ?string $gateway = null,
    ?string $gatewayEventId = null,
    ?array $metadata = null
): bool {
    $json = null;
    if ($metadata !== null) {
        $encoded = json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $json = is_string($encoded) ? mb_substr($encoded, 0, 4000) : null;
    }

    try {
        $stmt = th_query(
            'INSERT IGNORE INTO subscription_events
                (subscription_id, user_id, payment_id, event_type, gateway, gateway_event_id, summary, metadata)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $subscriptionId,
                $userId,
                $paymentId,
                mb_substr($eventType, 0, 60),
                $gateway !== null && $gateway !== '' ? strtolower(mb_substr($gateway, 0, 40)) : null,
                $gatewayEventId !== null && $gatewayEventId !== '' ? mb_substr($gatewayEventId, 0, 190) : null,
                $summary !== null ? mb_substr($summary, 0, 255) : null,
                $json,
            ]
        );

        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return false;
        }
        throw $e;
    }
}

function subscription_events_for_user(int $userId, int $limit = 30): array
{
    $limit = max(1, min(100, $limit));
    $sql = "SELECT *
              FROM subscription_events
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT {$limit}";

    try {
        return th_fetch_all($sql, [$userId]);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

// ------------------------------------------------------ admin queries -------

function subscription_admin_overview_stats(): array
{
    $defaults = [
        'total_subscriptions' => 0,
        'personal_count'      => 0,
        'pro_count'           => 0,
        'business_count'      => 0,
        'paid_active_count'   => 0,
        'past_due_count'      => 0,
        'suspended_count'     => 0,
        'failed_payments'     => 0,
        'succeeded_payments'  => 0,
    ];

    try {
        $subRows = th_fetch_all(
            "SELECT p.slug, s.status, COUNT(*) AS cnt
               FROM subscriptions s
               INNER JOIN plans p ON p.id = s.plan_id
              GROUP BY p.slug, s.status"
        );
        foreach ($subRows as $row) {
            $cnt = (int) $row['cnt'];
            $slug = (string) $row['slug'];
            $status = (string) $row['status'];

            $defaults['total_subscriptions'] += $cnt;
            if ($slug === 'personal') {
                $defaults['personal_count'] += $cnt;
            } elseif ($slug === 'pro') {
                $defaults['pro_count'] += $cnt;
            } elseif ($slug === 'business') {
                $defaults['business_count'] += $cnt;
            }

            if ($slug !== 'personal' && in_array($status, ['active', 'trialing', 'cancelled'], true)) {
                $defaults['paid_active_count'] += $cnt;
            }
            if ($status === 'past_due') {
                $defaults['past_due_count'] += $cnt;
            }
            if ($status === 'suspended') {
                $defaults['suspended_count'] += $cnt;
            }
        }

        $payRows = th_fetch_all(
            "SELECT payment_status, COUNT(*) AS cnt FROM payments GROUP BY payment_status"
        );
        foreach ($payRows as $row) {
            if ($row['payment_status'] === 'failed') {
                $defaults['failed_payments'] += (int) $row['cnt'];
            } elseif ($row['payment_status'] === 'succeeded') {
                $defaults['succeeded_payments'] += (int) $row['cnt'];
            }
        }
    } catch (Throwable $e) {
        if (!th_is_missing_table_exception($e)) {
            throw $e;
        }
    }

    return $defaults;
}

function subscription_admin_filter_clause(string $query, string $planSlug, string $status): array
{
    $where  = [];
    $params = [];

    if ($query !== '') {
        $like = '%' . $query . '%';
        $where[]  = '(u.name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($planSlug !== '' && $planSlug !== 'all') {
        $where[]  = 'p.slug = ?';
        $params[] = $planSlug;
    }

    if ($status !== '' && $status !== 'all' && array_key_exists($status, TH_SUBSCRIPTION_STATUSES)) {
        $where[]  = 's.status = ?';
        $params[] = $status;
    }

    return [$where === [] ? '' : ' WHERE ' . implode(' AND ', $where), $params];
}

function subscription_admin_count(string $query, string $planSlug, string $status): int
{
    [$whereSql, $params] = subscription_admin_filter_clause($query, $planSlug, $status);

    try {
        $row = th_fetch(
            'SELECT COUNT(*) AS c
               FROM subscriptions s
               INNER JOIN users u ON u.id = s.user_id
               INNER JOIN plans p ON p.id = s.plan_id' . $whereSql,
            $params
        );

        return (int) ($row['c'] ?? 0);
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return 0;
        }
        throw $e;
    }
}

function subscription_admin_search(string $query, string $planSlug, string $status, int $limit = 25, int $offset = 0): array
{
    [$whereSql, $params] = subscription_admin_filter_clause($query, $planSlug, $status);
    $limit  = max(1, min(100, $limit));
    $offset = max(0, $offset);

    try {
        return th_fetch_all(
            "SELECT s.*,
                    p.slug AS plan_slug,
                    p.name AS plan_name,
                    p.monthly_price,
                    p.annual_price,
                    p.currency,
                    u.name AS user_name,
                    u.email AS user_email,
                    u.username AS user_username,
                    u.username_display AS user_username_display,
                    u.status AS user_status
               FROM subscriptions s
               INNER JOIN users u ON u.id = s.user_id
               INNER JOIN plans p ON p.id = s.plan_id
               {$whereSql}
              ORDER BY (p.slug = 'personal') ASC, s.updated_at DESC, s.id DESC
              LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}

function subscription_admin_recent_payments(string $statusFilter = 'all', int $limit = 25): array
{
    $limit  = max(1, min(100, $limit));
    $where  = '';
    $params = [];
    if ($statusFilter !== '' && $statusFilter !== 'all' && array_key_exists($statusFilter, TH_PAYMENT_STATUSES)) {
        $where    = ' WHERE pm.payment_status = ?';
        $params[] = $statusFilter;
    }

    try {
        return th_fetch_all(
            "SELECT pm.*,
                    p.name AS plan_name,
                    p.slug AS plan_slug,
                    u.name AS user_name,
                    u.email AS user_email,
                    u.username AS user_username,
                    u.username_display AS user_username_display
               FROM payments pm
               INNER JOIN users u ON u.id = pm.user_id
               INNER JOIN plans p ON p.id = pm.plan_id
               {$where}
              ORDER BY pm.created_at DESC, pm.id DESC
              LIMIT {$limit}",
            $params
        );
    } catch (Throwable $e) {
        if (th_is_missing_table_exception($e)) {
            return [];
        }
        throw $e;
    }
}
