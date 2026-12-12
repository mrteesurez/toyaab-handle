<?php
/**
 * Reserved handles.
 *
 * Any handle listed here can never be claimed by a user. Keep everything
 * lowercase - matching is done against the normalized (lowercase) handle.
 *
 * To expand the list later: add entries to the arrays below, or drop extra
 * comma-separated names into the RESERVED_HANDLES environment variable
 * (see .env.example) - both sources are merged at runtime.
 */

declare(strict_types=1);

return [
    // --- routes the application owns (or may own soon) -------------------
    'about', 'account', 'accounts', 'admin', 'administrator', 'api', 'app',
    'apps', 'auth', 'billing', 'blog', 'careers', 'changelog', 'claim',
    'contact', 'cookies', 'dashboard', 'developer', 'developers', 'docs',
    'download', 'downloads', 'explore', 'faq', 'feed', 'feedback', 'forgot',
    'forgot-password', 'handle', 'handles', 'health', 'help', 'home', 'index',
    'invite', 'jobs', 'legal', 'login', 'logout', 'me', 'new', 'news',
    'notifications', 'password', 'press', 'pricing', 'privacy', 'profile',
    'profiles', 'register', 'report', 'reports', 'reset', 'reset-password', 'search', 'security',
    'settings', 'signin', 'signup', 'signout', 'status', 'support', 'terms',
    'upgrade', 'user', 'users', 'verify', 'verify-email',

    // --- infrastructure / asset paths ------------------------------------
    'assets', 'cdn', 'cgi', 'css', 'files', 'fonts', 'ftp', 'img', 'images',
    'js', 'mail', 'media', 'null', 'public', 'robots', 'root', 'sitemap',
    'smtp', 'ssl', 'static', 'storage', 'system', 'test', 'undefined',
    'upload', 'uploads', 'webmail', 'www', 'www1', 'www2',

    // --- brand protection --------------------------------------------------
    'toyaab', 'toyaabhandle', 'toyaabsearch', 'toyaabbrowser', 'toyaabaccount',
    'toyaab_official', 'official', 'staff', 'team', 'moderator', 'mod',
    'verified',
];
