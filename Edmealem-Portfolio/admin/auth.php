
<?php

// =====================================================
// 1. SECURE SESSION CONFIGURATION
// =====================================================

if (session_status() === PHP_SESSION_NONE) {

    // Prevent uninitialized session IDs.
    ini_set('session.use_strict_mode', '1');

    // Prevent session IDs from being passed through URLs.
    ini_set('session.use_only_cookies', '1');

    // Configure session cookie security.
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // Start session.
    session_start();
}

// =====================================================
// 2. VERIFY ADMIN AUTHENTICATION
// =====================================================

$adminId = $_SESSION['admin_id'] ?? null;

if (
    !is_scalar($adminId) ||
    filter_var($adminId, FILTER_VALIDATE_INT) === false ||
    (int) $adminId < 1
) {

    // Clear invalid authentication information.
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_username']
    );

    // =================================================
    // 3. SAVE REQUESTED PAGE
    // =================================================

    $requestedPage = $_SERVER['REQUEST_URI'] ?? '';

    // Only preserve local application paths.
    if (
        is_string($requestedPage) &&
        $requestedPage !== '' &&
        str_starts_with($requestedPage, '/Edmealem-Portfolio/admin/')
        && !str_contains($requestedPage, "\r")
        && !str_contains($requestedPage, "\n")
    ) {
        $_SESSION['redirect_after_login'] = $requestedPage;
    } else {
        $_SESSION['redirect_after_login'] = 'dashboard.php';
    }

    // =================================================
    // 4. REDIRECT TO LOGIN
    // =================================================

    header('Location: /Edmealem-Portfolio/admin/login.php');
    exit;
}

