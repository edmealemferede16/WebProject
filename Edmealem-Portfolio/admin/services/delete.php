
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Only allow POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Validate CSRF token.
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['services_csrf']) ||
    !hash_equals($_SESSION['services_csrf'], $token)
) {
    http_response_code(403);
    exit('Invalid form submission. Please try again.');
}

// Validate service ID.
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php?error=invalid');
    exit;
}

try {

    // Start database transaction.
    $pdo->beginTransaction();

    // Check whether the service exists.
    $stmt = $pdo->prepare("
        SELECT id
        FROM services
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$id]);

    $service = $stmt->fetch();

    if (!$service) {

        $pdo->rollBack();

        header('Location: index.php?error=notfound');
        exit;
    }

    // Delete service.
    $stmt = $pdo->prepare("
        DELETE FROM services
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    // Commit transaction.
    $pdo->commit();

    // Generate a new CSRF token.
    $_SESSION['services_csrf'] = bin2hex(random_bytes(32));

    // Redirect after successful deletion.
    header('Location: index.php?success=deleted');
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Service deletion error: ' . $e->getMessage());

    header('Location: index.php?error=delete_failed');
    exit;
}
