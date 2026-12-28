
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// 1. POST METHOD VALIDATION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// =====================================================
// 2. CSRF VALIDATION
// =====================================================

$token = (string) ($_POST['csrf_token'] ?? '');

if (
    empty($_SESSION['experience_csrf'])
    || !hash_equals($_SESSION['experience_csrf'], $token)
) {
    header('Location: index.php?error=csrf');
    exit;
}

// =====================================================
// 3. VALIDATE EXPERIENCE ID
// =====================================================

$id = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    header('Location: index.php?error=invalid');
    exit;
}

// =====================================================
// 4. DELETE EXPERIENCE RECORD
// =====================================================

try {

    $pdo->beginTransaction();

    // Lock the selected record before deleting it.

    $stmt = $pdo->prepare("
        SELECT id
        FROM experience
        WHERE id = :id
        FOR UPDATE
    ");

    $stmt->execute([':id' => $id]);

    $experience = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$experience) {

        $pdo->rollBack();

        header('Location: index.php?error=notfound');
        exit;
    }

    // Delete selected experience.

    $stmt = $pdo->prepare("
        DELETE FROM experience
        WHERE id = :id
    ");

    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() !== 1) {

        $pdo->rollBack();

        header('Location: index.php?error=delete_failed');
        exit;
    }

    $pdo->commit();

    // Generate a fresh CSRF token.

    $_SESSION['experience_csrf'] = bin2hex(random_bytes(32));

    header('Location: index.php?success=deleted');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Experience delete error: ' . $e->getMessage());

    header('Location: index.php?error=delete_failed');
    exit;
}
