
<?php

// =====================================================
// 1. START SESSION
// =====================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================================
// 2. REQUIRE POST REQUEST
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

// =====================================================
// 3. VALIDATE LOGOUT CSRF TOKEN
// =====================================================

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['logout_csrf']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['logout_csrf'], $token)
) {
    http_response_code(403);
    exit('Invalid logout request. Please return to the dashboard and try again.');
}

// =====================================================
// 4. REMOVE SESSION VARIABLES
// =====================================================

$_SESSION = [];

// =====================================================
// 5. REMOVE SESSION COOKIE
// =====================================================

if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]
    );
}

// =====================================================
// 6. DESTROY SESSION
// =====================================================

session_destroy();

// =====================================================
// 7. REDIRECT TO LOGIN
// =====================================================

header('Location: login.php');
exit;

