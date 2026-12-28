
<?php

// =====================================================
// 1. SESSION AND DATABASE CONNECTION
// =====================================================

session_start();

require_once __DIR__ . '/config/database.php';

// =====================================================
// 2. REDIRECT HELPER
// =====================================================

function redirectContact($status)
{
    header('Location: index.php?contact=' . $status . '#contact');
    exit;
}

// =====================================================
// 3. ACCEPT POST REQUESTS ONLY
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#contact');
    exit;
}

// =====================================================
// 4. VERIFY CSRF TOKEN
// =====================================================

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['portfolio_csrf'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $submittedToken === '' ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    error_log('Portfolio contact form: CSRF validation failed.');
    redirectContact('error');
}

// =====================================================
// 5. GET FORM DATA
// =====================================================

$name = trim($_POST['from_name'] ?? '');
$email = trim($_POST['from_email'] ?? '');
$message = trim($_POST['message'] ?? '');

// =====================================================
// 6. VALIDATE FORM DATA
// =====================================================

$nameLength = function_exists('mb_strlen')
    ? mb_strlen($name, 'UTF-8')
    : strlen($name);

$messageLength = function_exists('mb_strlen')
    ? mb_strlen($message, 'UTF-8')
    : strlen($message);

if (
    $name === '' ||
    $email === '' ||
    $message === '' ||
    $nameLength > 100 ||
    strlen($email) > 254 ||
    $messageLength > 5000 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    error_log('Portfolio contact form: Input validation failed.');
    redirectContact('error');
}

// =====================================================
// 7. SAVE MESSAGE TO DATABASE
// =====================================================

try {

    $sql = "
        INSERT INTO messages (
            sender_name,
            email,
            subject,
            message,
            status
        )
        VALUES (
            :sender_name,
            :email,
            :subject,
            :message,
            'unread'
        )
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':sender_name' => $name,
        ':email'       => $email,
        ':subject'     => 'Portfolio Contact Message',
        ':message'     => $message
    ]);

    // Generate a new token after successful submission.
    $_SESSION['portfolio_csrf'] = bin2hex(random_bytes(32));

    // Redirect with success message.
    redirectContact('success');

} catch (Throwable $e) {

    // Record the actual error in the PHP error log.
    error_log('Portfolio contact form error: ' . $e->getMessage());

    redirectContact('error');
}
