<?php
/**
 * Authentication placeholders.
 *
 * PHASE 1 only renders the pages. The real login/registration logic
 * (password hashing, sessions, validation, rate limiting) arrives in PHASE 2.
 */

declare(strict_types=1);

function auth_login_page(): void
{
    th_view('auth/login', [
        'title'       => 'Sign in - Toyaab Handle',
        'description' => 'Sign in to manage your Toyaab Handle.',
    ]);
}

function auth_register_page(): void
{
    th_view('auth/register', [
        'title'       => 'Claim your handle - Toyaab Handle',
        'description' => 'Create a Toyaab Handle account and claim your @username.',
    ]);
}
