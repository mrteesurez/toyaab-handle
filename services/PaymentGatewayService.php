<?php
/**
 * Payment gateway abstraction layer (Phase 13).
 *
 * Provider-agnostic design supporting Paystack, Flutterwave, and Stripe via
 * environment-configured credentials (BILLING_GATEWAY=none|paystack|flutterwave|stripe).
 *
 * Security & honesty guarantees:
 *  - No dummy keys, webhook secrets, or fake "success" checkouts.
 *  - Gateways remain cleanly disabled until real credentials exist in .env.
 *  - Raw card numbers, CVVs, and gateway secrets are never stored or logged.
 *  - External checkout redirects are allowlisted strictly to official gateway hosts.
 *  - Webhook payloads require cryptographic signature verification before processing.
 */

declare(strict_types=1);

function payment_gateway_supported(): array
{
    return ['paystack', 'flutterwave', 'stripe'];
}

function payment_gateway_labels(): array
{
    return [
        'none'        => 'Not configured',
        'paystack'    => 'Paystack',
        'flutterwave' => 'Flutterwave',
        'stripe'      => 'Stripe',
    ];
}

function payment_gateway_active(): string
{
    $gateway = strtolower(trim((string) th_config('billing.gateway', 'none')));

    return in_array($gateway, payment_gateway_supported(), true) ? $gateway : 'none';
}

function payment_gateway_is_configured(?string $gateway = null): bool
{
    $gw = strtolower(trim($gateway ?? payment_gateway_active()));
    if (!in_array($gw, payment_gateway_supported(), true)) {
        return false;
    }

    $cfg = (array) th_config('billing.' . $gw, []);

    return trim((string) ($cfg['secret_key'] ?? '')) !== '';
}

function payment_gateway_webhook_configured(string $gateway): bool
{
    $gw = strtolower(trim($gateway));
    if (!in_array($gw, payment_gateway_supported(), true)) {
        return false;
    }

    $cfg = (array) th_config('billing.' . $gw, []);
    if ($gw === 'paystack') {
        $secret = trim((string) ($cfg['webhook_secret'] ?? '')) ?: trim((string) ($cfg['secret_key'] ?? ''));

        return $secret !== '';
    }
    if ($gw === 'flutterwave') {
        return trim((string) ($cfg['webhook_hash'] ?? '')) !== '';
    }

    return trim((string) ($cfg['webhook_secret'] ?? '')) !== '';
}

function payment_gateway_status_summary(): array
{
    $active = payment_gateway_active();
    $labels = payment_gateway_labels();

    return [
        'active_gateway'     => $active,
        'active_label'       => $labels[$active] ?? 'Not configured',
        'checkout_ready'     => payment_gateway_is_configured($active),
        'webhook_ready'      => $active !== 'none' && payment_gateway_webhook_configured($active),
        'currency'           => strtoupper((string) th_config('billing.currency', 'USD')),
        'supported_gateways' => [
            'paystack'    => [
                'label'            => 'Paystack',
                'configured'       => payment_gateway_is_configured('paystack'),
                'webhook_ready'    => payment_gateway_webhook_configured('paystack'),
            ],
            'flutterwave' => [
                'label'            => 'Flutterwave',
                'configured'       => payment_gateway_is_configured('flutterwave'),
                'webhook_ready'    => payment_gateway_webhook_configured('flutterwave'),
            ],
            'stripe'      => [
                'label'            => 'Stripe',
                'configured'       => payment_gateway_is_configured('stripe'),
                'webhook_ready'    => payment_gateway_webhook_configured('stripe'),
            ],
        ],
    ];
}

function payment_gateway_allowed_checkout_host(string $gateway, string $url): bool
{
    $parts  = parse_url($url);
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host   = strtolower((string) ($parts['host'] ?? ''));
    if ($scheme !== 'https' || $host === '') {
        return false;
    }

    $allow = match ($gateway) {
        'paystack'    => ['checkout.paystack.com', 'standard.paystack.co'],
        'flutterwave' => ['checkout.flutterwave.com', 'checkout-v2.dev-flutterwave.com', 'ravemodal-dev.herokuapp.com'],
        'stripe'      => ['checkout.stripe.com'],
        default       => [],
    };

    return in_array($host, $allow, true);
}

/**
 * Low-level JSON/form HTTPS client using cURL when available, with stream fallback.
 *
 * @return array{ok:bool, status:int, body:array<string,mixed>, error:?string}
 */
function payment_gateway_http_request(string $method, string $url, array $headers = [], ?string $body = null): array
{
    $method = strtoupper($method);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'status' => 0, 'body' => [], 'error' => 'Could not initialize payment HTTP client.'];
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_FOLLOWLOCATION => false,
        ];
        if ($body !== null && $method !== 'GET') {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        $raw    = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw)) {
            return ['ok' => false, 'status' => $status, 'body' => [], 'error' => $err !== '' ? $err : 'Gateway connection failed.'];
        }

        $decoded = json_decode($raw, true);

        return [
            'ok'     => $status >= 200 && $status < 300,
            'status' => $status,
            'body'   => is_array($decoded) ? $decoded : [],
            'error'  => null,
        ];
    }

    $ctx = stream_context_create([
        'http' => [
            'method'        => $method,
            'header'        => implode("\r\n", $headers),
            'content'       => $body ?? '',
            'timeout'       => 15,
            'ignore_errors' => true,
        ],
        'ssl' => [
            'verify_peer'      => true,
            'verify_peer_name' => true,
        ],
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', (string) $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    if (!is_string($raw)) {
        return ['ok' => false, 'status' => $status, 'body' => [], 'error' => 'Gateway connection failed.'];
    }
    $decoded = json_decode($raw, true);

    return [
        'ok'     => $status >= 200 && $status < 300,
        'status' => $status,
        'body'   => is_array($decoded) ? $decoded : [],
        'error'  => null,
    ];
}

/**
 * Create a hosted checkout session with the active configured payment provider.
 *
 * @return array{ok:bool, checkout_url:?string, gateway_reference:string, error:?string}
 */
function payment_gateway_create_checkout(
    string $gateway,
    array $user,
    array $plan,
    string $interval,
    int $amountMinor,
    string $currency,
    string $reference,
    string $callbackUrl
): array {
    if (!payment_gateway_is_configured($gateway)) {
        return [
            'ok'                => false,
            'checkout_url'      => null,
            'gateway_reference' => $reference,
            'error'             => 'Online card/checkout billing is not enabled yet because payment gateway credentials are not configured in this environment.',
        ];
    }

    $currency = strtoupper($currency);
    $email    = (string) ($user['email'] ?? '');

    if ($gateway === 'paystack') {
        $secret  = trim((string) th_config('billing.paystack.secret_key', ''));
        $payload = json_encode([
            'email'        => $email,
            'amount'       => $amountMinor,
            'currency'     => $currency,
            'reference'    => $reference,
            'callback_url' => $callbackUrl,
            'metadata'     => [
                'user_id'          => (int) $user['id'],
                'plan_slug'        => (string) $plan['slug'],
                'billing_interval' => $interval,
            ],
        ], JSON_UNESCAPED_SLASHES);

        $res = payment_gateway_http_request(
            'POST',
            'https://api.paystack.co/transaction/initialize',
            [
                'Authorization: Bearer ' . $secret,
                'Content-Type: application/json',
            ],
            is_string($payload) ? $payload : '{}'
        );

        $url = (string) ($res['body']['data']['authorization_url'] ?? '');
        if ($res['ok'] && !empty($res['body']['status']) && payment_gateway_allowed_checkout_host('paystack', $url)) {
            return ['ok' => true, 'checkout_url' => $url, 'gateway_reference' => $reference, 'error' => null];
        }

        return ['ok' => false, 'checkout_url' => null, 'gateway_reference' => $reference, 'error' => 'Unable to start Paystack checkout right now.'];
    }

    if ($gateway === 'flutterwave') {
        $secret  = trim((string) th_config('billing.flutterwave.secret_key', ''));
        $payload = json_encode([
            'tx_ref'       => $reference,
            'amount'       => number_format($amountMinor / 100, 2, '.', ''),
            'currency'     => $currency,
            'redirect_url' => $callbackUrl,
            'customer'     => [
                'email' => $email,
                'name'  => (string) ($user['name'] ?? 'Toyaab Handle User'),
            ],
            'customizations' => [
                'title'       => 'Toyaab Handle ' . (string) $plan['name'],
                'description' => ucfirst($interval) . ' subscription plan',
            ],
            'meta' => [
                'user_id'          => (int) $user['id'],
                'plan_slug'        => (string) $plan['slug'],
                'billing_interval' => $interval,
            ],
        ], JSON_UNESCAPED_SLASHES);

        $res = payment_gateway_http_request(
            'POST',
            'https://api.flutterwave.com/v3/payments',
            [
                'Authorization: Bearer ' . $secret,
                'Content-Type: application/json',
            ],
            is_string($payload) ? $payload : '{}'
        );

        $url = (string) ($res['body']['data']['link'] ?? '');
        if ($res['ok'] && ($res['body']['status'] ?? '') === 'success' && payment_gateway_allowed_checkout_host('flutterwave', $url)) {
            return ['ok' => true, 'checkout_url' => $url, 'gateway_reference' => $reference, 'error' => null];
        }

        return ['ok' => false, 'checkout_url' => null, 'gateway_reference' => $reference, 'error' => 'Unable to start Flutterwave checkout right now.'];
    }

    // Stripe Checkout Session
    $secret = trim((string) th_config('billing.stripe.secret_key', ''));
    $cancelUrl = th_url('/dashboard/subscription');
    $form = http_build_query([
        'mode'                                        => 'payment',
        'success_url'                                 => $callbackUrl,
        'cancel_url'                                  => $cancelUrl,
        'customer_email'                              => $email,
        'client_reference_id'                         => $reference,
        'line_items[0][quantity]'                     => 1,
        'line_items[0][price_data][currency]'         => strtolower($currency),
        'line_items[0][price_data][unit_amount]'      => $amountMinor,
        'line_items[0][price_data][product_data][name]' => 'Toyaab Handle ' . (string) $plan['name'] . ' (' . ucfirst($interval) . ')',
        'metadata[reference]'                         => $reference,
        'metadata[user_id]'                           => (string) ((int) $user['id']),
        'metadata[plan_slug]'                         => (string) $plan['slug'],
        'metadata[billing_interval]'                  => $interval,
    ]);

    $res = payment_gateway_http_request(
        'POST',
        'https://api.stripe.com/v1/checkout/sessions',
        [
            'Authorization: Bearer ' . $secret,
            'Content-Type: application/x-www-form-urlencoded',
        ],
        $form
    );

    $url       = (string) ($res['body']['url'] ?? '');
    $sessionId = (string) ($res['body']['id'] ?? '');
    if ($res['ok'] && $sessionId !== '' && payment_gateway_allowed_checkout_host('stripe', $url)) {
        return ['ok' => true, 'checkout_url' => $url, 'gateway_reference' => $sessionId, 'error' => null];
    }

    return ['ok' => false, 'checkout_url' => null, 'gateway_reference' => $reference, 'error' => 'Unable to start Stripe checkout right now.'];
}

/**
 * Verify a transaction directly with the gateway API (never trust client query params).
 *
 * @return array{ok:bool, status:string, amount_minor:int, currency:string, gateway_event_id:?string, customer_ref:?string, subscription_ref:?string, error:?string}
 */
function payment_gateway_verify_transaction(string $gateway, string $reference): array
{
    $gw = strtolower(trim($gateway));
    if (!payment_gateway_is_configured($gw)) {
        return [
            'ok' => false, 'status' => 'failed', 'amount_minor' => 0, 'currency' => '',
            'gateway_event_id' => null, 'customer_ref' => null, 'subscription_ref' => null,
            'error' => 'Payment gateway is not configured.',
        ];
    }

    if ($gw === 'paystack') {
        $secret = trim((string) th_config('billing.paystack.secret_key', ''));
        $res    = payment_gateway_http_request(
            'GET',
            'https://api.paystack.co/transaction/verify/' . rawurlencode($reference),
            ['Authorization: Bearer ' . $secret]
        );
        $data = (array) ($res['body']['data'] ?? []);
        $paid = ($res['ok'] && !empty($res['body']['status']) && strtolower((string) ($data['status'] ?? '')) === 'success');

        return [
            'ok'               => $paid,
            'status'           => $paid ? 'succeeded' : strtolower((string) ($data['status'] ?? 'failed')),
            'amount_minor'     => (int) ($data['amount'] ?? 0),
            'currency'         => strtoupper((string) ($data['currency'] ?? '')),
            'gateway_event_id' => isset($data['id']) ? (string) $data['id'] : null,
            'customer_ref'     => isset($data['customer']['customer_code']) ? (string) $data['customer']['customer_code'] : null,
            'subscription_ref' => isset($data['plan_object']['plan_code']) ? (string) $data['plan_object']['plan_code'] : null,
            'error'            => $paid ? null : 'Transaction was not completed on Paystack.',
        ];
    }

    if ($gw === 'flutterwave') {
        $secret = trim((string) th_config('billing.flutterwave.secret_key', ''));
        $res    = payment_gateway_http_request(
            'GET',
            'https://api.flutterwave.com/v3/transactions/verify_by_reference?tx_ref=' . rawurlencode($reference),
            ['Authorization: Bearer ' . $secret]
        );
        $data = (array) ($res['body']['data'] ?? []);
        $paid = ($res['ok'] && ($res['body']['status'] ?? '') === 'success' && strtolower((string) ($data['status'] ?? '')) === 'successful');

        return [
            'ok'               => $paid,
            'status'           => $paid ? 'succeeded' : strtolower((string) ($data['status'] ?? 'failed')),
            'amount_minor'     => (int) round(((float) ($data['amount'] ?? 0)) * 100),
            'currency'         => strtoupper((string) ($data['currency'] ?? '')),
            'gateway_event_id' => isset($data['id']) ? (string) $data['id'] : null,
            'customer_ref'     => isset($data['customer']['id']) ? (string) $data['customer']['id'] : null,
            'subscription_ref' => null,
            'error'            => $paid ? null : 'Transaction was not completed on Flutterwave.',
        ];
    }

    // Stripe Checkout Session verification
    $secret = trim((string) th_config('billing.stripe.secret_key', ''));
    $res    = payment_gateway_http_request(
        'GET',
        'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($reference),
        ['Authorization: Bearer ' . $secret]
    );
    $data = $res['body'];
    $paid = ($res['ok'] && strtolower((string) ($data['payment_status'] ?? '')) === 'paid');

    return [
        'ok'               => $paid,
        'status'           => $paid ? 'succeeded' : strtolower((string) ($data['payment_status'] ?? 'failed')),
        'amount_minor'     => (int) ($data['amount_total'] ?? 0),
        'currency'         => strtoupper((string) ($data['currency'] ?? '')),
        'gateway_event_id' => isset($data['payment_intent']) ? (string) $data['payment_intent'] : null,
        'customer_ref'     => isset($data['customer']) ? (string) $data['customer'] : null,
        'subscription_ref' => isset($data['subscription']) ? (string) $data['subscription'] : null,
        'error'            => $paid ? null : 'Payment was not settled on Stripe.',
    ];
}

/**
 * Cryptographically verify incoming webhook headers & parse a normalized event.
 *
 * @return array{ok:bool, event_id:string, event_type:string, reference:?string, gateway_sub_ref:?string, amount_minor:int, currency:string, error:?string}
 */
function payment_gateway_verify_webhook(string $gateway, string $rawBody, array $headers, ?int $now = null): array
{
    $gw = strtolower(trim($gateway));
    if (!in_array($gw, payment_gateway_supported(), true) || !payment_gateway_webhook_configured($gw)) {
        return [
            'ok' => false, 'event_id' => '', 'event_type' => '', 'reference' => null,
            'gateway_sub_ref' => null, 'amount_minor' => 0, 'currency' => '',
            'error' => 'Webhook gateway not configured.',
        ];
    }

    $normalizedHeaders = [];
    foreach ($headers as $k => $v) {
        if (is_string($k) && is_scalar($v)) {
            $normalizedHeaders[strtolower($k)] = trim((string) $v);
        }
    }

    if ($gw === 'paystack') {
        $secret = trim((string) th_config('billing.paystack.webhook_secret', ''))
            ?: trim((string) th_config('billing.paystack.secret_key', ''));
        $sig    = $normalizedHeaders['x-paystack-signature'] ?? '';
        $calc   = hash_hmac('sha512', $rawBody, $secret);
        if ($sig === '' || !hash_equals($calc, $sig)) {
            return ['ok' => false, 'event_id' => '', 'event_type' => '', 'reference' => null, 'gateway_sub_ref' => null, 'amount_minor' => 0, 'currency' => '', 'error' => 'Invalid Paystack signature.'];
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return ['ok' => false, 'event_id' => '', 'event_type' => '', 'reference' => null, 'gateway_sub_ref' => null, 'amount_minor' => 0, 'currency' => '', 'error' => 'Invalid JSON payload.'];
        }

        $data  = (array) ($payload['data'] ?? []);
        $event = strtolower((string) ($payload['event'] ?? ''));

        return [
            'ok'              => true,
            'event_id'        => (string) ($data['id'] ?? sha1($rawBody)),
            'event_type'      => $event,
            'reference'       => isset($data['reference']) ? (string) $data['reference'] : null,
            'gateway_sub_ref' => isset($data['subscription_code']) ? (string) $data['subscription_code'] : null,
            'amount_minor'    => (int) ($data['amount'] ?? 0),
            'currency'        => strtoupper((string) ($data['currency'] ?? '')),
            'error'           => null,
        ];
    }

    if ($gw === 'flutterwave') {
        $expectedHash = trim((string) th_config('billing.flutterwave.webhook_hash', ''));
        $incomingHash = $normalizedHeaders['verif-hash'] ?? '';
        if ($incomingHash === '' || !hash_equals($expectedHash, $incomingHash)) {
            return ['ok' => false, 'event_id' => '', 'event_type' => '', 'reference' => null, 'gateway_sub_ref' => null, 'amount_minor' => 0, 'currency' => '', 'error' => 'Invalid Flutterwave signature.'];
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return ['ok' => false, 'event_id' => '', 'event_type' => '', 'reference' => null, 'gateway_sub_ref' => null, 'amount_minor' => 0, 'currency' => '', 'error' => 'Invalid JSON payload.'];
        }

        $data  = (array) ($payload['data'] ?? []);
        $event = strtolower((string) ($payload['event'] ?? ''));

        return [
            'ok'              => true,
            'event_id'        => (string) ($data['id'] ?? sha1($rawBody)),
            'event_type'      => $event,
            'reference'       => isset($data['tx_ref']) ? (string) $data['tx_ref'] : null,
            'gateway_sub_ref' => null,
            'amount_minor'    => (int) round(((float) ($data['amount'] ?? 0)) * 100),
            'currency'        => strtoupper((string) ($data['currency'] ?? '')),
            'error'           => null,
        ];
    }

    // Stripe
    $secret    = trim((string) th_config('billing.stripe.webhook_secret', ''));
    $sigHeader = $normalizedHeaders['stripe-signature'] ?? '';
    $timestamp = null;
    $v1Sigs    = [];
    foreach (explode(',', $sigHeader) as $part) {
        $kv = explode('=', trim($part), 2);
        if (count($kv) !== 2) {
            continue;
        }
        if ($kv[0] === 't' && ctype_digit($kv[1])) {
            $timestamp = (int) $kv[1];
        } elseif ($kv[0] === 'v1') {
            $v1Sigs[] = $kv[1];
        }
    }

    $currentTime = $now ?? time();
    if ($timestamp === null || $v1Sigs === [] || abs($currentTime - $timestamp) > 300) {
        return ['ok' => false, 'event_id' => '', 'event_type' => '', 'reference' => null, 'gateway_sub_ref' => null, 'amount_minor' => 0, 'currency' => '', 'error' => 'Expired or missing Stripe signature timestamp.'];
    }

    $expectedSig = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
    $matched     = false;
    foreach ($v1Sigs as $candidate) {
        if (hash_equals($expectedSig, $candidate)) {
            $matched = true;
            break;
        }
    }
    if (!$matched) {
        return ['ok' => false, 'event_id' => '', 'event_type' => '', 'reference' => null, 'gateway_sub_ref' => null, 'amount_minor' => 0, 'currency' => '', 'error' => 'Invalid Stripe signature.'];
    }

    $payload = json_decode($rawBody, true);
    if (!is_array($payload)) {
        return ['ok' => false, 'event_id' => '', 'event_type' => '', 'reference' => null, 'gateway_sub_ref' => null, 'amount_minor' => 0, 'currency' => '', 'error' => 'Invalid JSON payload.'];
    }

    $obj   = (array) ($payload['data']['object'] ?? []);
    $event = strtolower((string) ($payload['type'] ?? ''));

    return [
        'ok'              => true,
        'event_id'        => (string) ($payload['id'] ?? sha1($rawBody)),
        'event_type'      => $event,
        'reference'       => isset($obj['id']) ? (string) $obj['id'] : (isset($obj['metadata']['reference']) ? (string) $obj['metadata']['reference'] : null),
        'gateway_sub_ref' => isset($obj['subscription']) ? (string) $obj['subscription'] : null,
        'amount_minor'    => (int) ($obj['amount_total'] ?? ($obj['amount_paid'] ?? 0)),
        'currency'        => strtoupper((string) ($obj['currency'] ?? '')),
        'error'           => null,
    ];
}
