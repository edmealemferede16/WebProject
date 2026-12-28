
<?php

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Get CSRF token and skill ID
$token = $_POST['csrf_token'] ?? '';
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

// Validate request
if (
    !is_string($token) ||
    empty($_SESSION['skills_csrf']) ||
    !hash_equals($_SESSION['skills_csrf'], $token) ||
    !$id ||
    $id < 1
) {
    header('Location: index.php?error=1');
    exit;
}

try {

    // Check whether the skill exists
    $stmt = $pdo->prepare("
        SELECT id
        FROM skills
        WHERE id = :id
    ");

    $stmt->execute([':id' => $id]);

    $skill = $stmt->fetch();

    if (!$skill) {
        header('Location: index.php?error=1');
        exit;
    }

    // Delete skill
    $stmt = $pdo->prepare("
        DELETE FROM skills
        WHERE id = :id
    ");

    $stmt->execute([':id' => $id]);

    // Generate a new CSRF token
    $_SESSION['skills_csrf'] = bin2hex(random_bytes(32));

    header('Location: index.php?success=1');
    exit;

} catch (PDOException $e) {

    error_log('Delete skill error: ' . $e->getMessage());

    header('Location: index.php?error=1');
    exit;
}
