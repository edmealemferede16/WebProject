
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
// VALIDATE STATUS
// =====================================================

$status = $_POST['status'] ?? '';

if (!in_array($status, ['read', 'unread'], true)) {
    header('Location: view.php?id=' . $id . '&error=invalid');
    exit;
}

// =====================================================
// UPDATE MESSAGE STATUS
// =====================================================

try {

    // Confirm message exists.

    $check = $pdo->prepare("
        SELECT id
        FROM messages
        WHERE id = :id
        LIMIT 1
    ");

    $check->execute(['id' => $id]);

    if (!$check->fetchColumn()) {
        header('Location: index.php?error=notfound');
        exit;
    }

    // Update status.

    $stmt = $pdo->prepare("
        UPDATE messages
        SET status = :status
        WHERE id = :id
    ");

    $stmt->execute([
        'status' => $status,
        'id' => $id
    ]);

    header(
        'Location: view.php?id=' . $id . '&success=status_updated'
    );
    exit;

} catch (PDOException $e) {

    error_log('Update message status error: ' . $e->getMessage());

    header('Location: index.php?error=update_failed');
    exit;
}
