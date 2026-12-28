
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// POST REQUEST ONLY
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// =====================================================
// VALIDATE CSRF TOKEN
// =====================================================

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['messages_csrf']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['messages_csrf'], $token)
) {
    header('Location: index.php?error=invalid');
    exit;
}

// =====================================================
// VALIDATE MESSAGE ID
// =====================================================

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php?error=invalid');
    exit;
}

// =====================================================
// DELETE MESSAGE
// =====================================================

try {

    $stmt = $pdo->prepare("
        DELETE FROM messages
        WHERE id = :id
    ");

    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() > 0) {

        header('Location: index.php?success=deleted');
        exit;
    }

    header('Location: index.php?error=notfound');
    exit;

} catch (PDOException $e) {

    error_log('Delete message error: ' . $e->getMessage());

    header('Location: index.php?error=delete_failed');
    exit;
}
