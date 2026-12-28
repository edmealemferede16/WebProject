
<?php

// =====================================================
// 1. SECURE SESSION CONFIGURATION
// =====================================================

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// =====================================================
// 2. DATABASE CONNECTION
// =====================================================

require_once __DIR__ . '/../config/database.php';

// =====================================================
// 3. REDIRECT ALREADY AUTHENTICATED ADMINISTRATORS
// =====================================================

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// =====================================================
// 4. GENERATE LOGIN CSRF TOKEN
// =====================================================

if (
    empty($_SESSION['login_csrf']) ||
    !is_string($_SESSION['login_csrf'])
) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

// =====================================================
// 5. INITIALIZE VARIABLES
// =====================================================

$error = '';
$username = '';

// =====================================================
// 6. PROCESS LOGIN FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $usernameInput = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // -------------------------------------------------
    // 6.1 VALIDATE CSRF TOKEN
    // -------------------------------------------------

    if (
        !is_string($token) ||
        empty($_SESSION['login_csrf']) ||
        !hash_equals($_SESSION['login_csrf'], $token)
    ) {

        $error = 'Invalid request. Please refresh the page and try again.';

    }

    // -------------------------------------------------
    // 6.2 VALIDATE INPUT TYPES
    // -------------------------------------------------

    elseif (
        !is_string($usernameInput) ||
        !is_string($password)
    ) {

        $error = 'Please enter valid login information.';

    }

    else {

        $username = trim($usernameInput);

        // -------------------------------------------------
        // 6.3 VALIDATE REQUIRED FIELDS
        // -------------------------------------------------

        if ($username === '' || $password === '') {

            $error = 'Please enter both username and password.';

        }

        elseif (strlen($username) > 100) {

            $error = 'Incorrect username or password.';

        }

        // -------------------------------------------------
        // 6.4 VERIFY ADMINISTRATOR CREDENTIALS
        // -------------------------------------------------

        else {

            try {

                $stmt = $pdo->prepare("
                    SELECT id, username, password
                    FROM admins
                    WHERE username = :username
                    LIMIT 1
                ");

                $stmt->execute([
                    ':username' => $username
                ]);

                $admin = $stmt->fetch();

                if (
                    $admin &&
                    password_verify($password, $admin['password'])
                ) {

                    // Regenerate session ID after authentication.
                    session_regenerate_id(true);

                    // Store authenticated administrator details.
                    $_SESSION['admin_id'] = (int) $admin['id'];

                    $_SESSION['admin_username'] = $admin['username'];

                    // Remove login CSRF token.
                    unset($_SESSION['login_csrf']);

                    // -------------------------------------------------
                    // 6.5 RESTORE REQUESTED PAGE AFTER LOGIN
                    // -------------------------------------------------

                    $redirect = $_SESSION['redirect_after_login'] ?? '';

                    // Remove stored destination after reading it.
                    unset($_SESSION['redirect_after_login']);

                    // Default destination.
                    $destination = 'dashboard.php';

                    // Only allow internal admin application paths.
                    if (
                        is_string($redirect) &&
                        $redirect !== '' &&
                        !str_contains($redirect, "\r") &&
                        !str_contains($redirect, "\n")
                    ) {

                        $redirectPath = parse_url(
                            $redirect,
                            PHP_URL_PATH
                        );

                        if (
                            is_string($redirectPath) &&
                            str_starts_with(
                                $redirectPath,
                                '/Edmealem-Portfolio/admin/'
                            ) &&
                            $redirectPath !== '/Edmealem-Portfolio/admin/login.php' &&
                            $redirectPath !== '/Edmealem-Portfolio/admin/logout.php'
                        ) {

                            $destination = $redirect;
                        }
                    }

                    // Redirect administrator.
                    header('Location: ' . $destination);
                    exit;

                } else {

                    $error = 'Incorrect username or password.';

                }

            } catch (PDOException $e) {

                error_log(
                    'Admin login error: ' . $e->getMessage()
                );

                $error = 'A system error occurred. Please try again later.';

            }

        }

    }

    // -------------------------------------------------
    // 6.6 ROTATE CSRF TOKEN AFTER FAILED LOGIN
    // -------------------------------------------------

    if (empty($_SESSION['admin_id'])) {

        $_SESSION['login_csrf'] = bin2hex(random_bytes(32));

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Portfolio</title>

    <meta
        name="description"
        content="Administrator login for managing the portfolio website."
    >

    <link rel="stylesheet" href="admin-style.css">

    <style>

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            margin: 20px;
            padding: 35px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
            box-sizing: border-box;
        }

        .login-container h1 {
            margin: 0 0 8px;
            text-align: center;
            color: #172554;
        }

        .login-container p {
            margin-bottom: 25px;
            text-align: center;
            color: #64748b;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            color: #334155;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            box-sizing: border-box;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        }

        .login-button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #2563eb;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-button:hover {
            background: #1d4ed8;
        }

        .error-message {
            margin-bottom: 18px;
            padding: 12px;
            border-radius: 7px;
            background: #fee2e2;
            color: #991b1b;
            font-size: 14px;
        }

        .back-link {
            display: block;
            margin-top: 20px;
            text-align: center;
            color: #2563eb;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }

    </style>

</head>

<body>

<div class="login-container">

    <h1>Admin Login</h1>

    <p>
        Sign in to manage your portfolio website.
    </p>

    <!-- ERROR NOTIFICATION -->

    <?php if ($error !== ''): ?>

        <div class="error-message">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>


    <!-- LOGIN FORM -->

    <form method="POST" action="login.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <!-- USERNAME -->

        <div class="form-group">

            <label for="username">
                Username
            </label>

            <input
                type="text"
                id="username"
                name="username"
                autocomplete="username"
                maxlength="100"
                required
                autofocus
                value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
            >

        </div>


        <!-- PASSWORD -->

        <div class="form-group">

            <label for="password">
                Password
            </label>

            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >

        </div>


        <!-- LOGIN BUTTON -->

        <button
            type="submit"
            class="login-button"
        >
            Login
        </button>

    </form>


    <!-- BACK TO PORTFOLIO -->

    <a href="../index.php" class="back-link">
        ← Back to Portfolio
    </a>

</div>

</body>

</html>
