
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Get submitted values
$token = $_POST['csrf_token'] ?? '';
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

// Validate CSRF token and ID
if (
    !is_string($token) ||
    empty($_SESSION['education_csrf']) ||
    !hash_equals($_SESSION['education_csrf'], $token) ||
    !$id ||
    $id < 1
) {
    header('Location: index.php?error=1');
    exit;
}

try {

    $pdo->beginTransaction();

    // Delete education record
    $stmt = $pdo->prepare("
        DELETE FROM education
        WHERE id = :id
    ");

    $stmt->execute([
        ':id' => $id
    ]);

    if ($stmt->rowCount() > 0) {

        $pdo->commit();

        // Generate a new CSRF token
        $_SESSION['education_csrf'] = bin2hex(random_bytes(32));

        header('Location: index.php?success=1');

    } else {

        $pdo->rollBack();

        header('Location: index.php?error=1');
    }

    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Delete education error: ' . $e->getMessage());

    header('Location: index.php?error=1');
    exit;
}
