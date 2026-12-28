
<?php

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Validate CSRF token and project ID
$token = $_POST['csrf_token'] ?? '';
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (
    !is_string($token) ||
    empty($_SESSION['projects_csrf']) ||
    !hash_equals($_SESSION['projects_csrf'], $token) ||
    !$id ||
    $id < 1
) {
    header('Location: index.php?error=1');
    exit;
}

try {

    // Find the project before deleting it
    $stmt = $pdo->prepare("
        SELECT image
        FROM projects
        WHERE id = :id
    ");

    $stmt->execute([':id' => $id]);

    $project = $stmt->fetch();

    if (!$project) {
        header('Location: index.php?error=1');
        exit;
    }

    $oldImage = $project['image'];

    // Delete database record
    $stmt = $pdo->prepare("
        DELETE FROM projects
        WHERE id = :id
    ");

    $stmt->execute([':id' => $id]);

    // Delete associated image after successful database deletion
    if (!empty($oldImage)) {

        $imagePath = __DIR__ .
            '/../../uploads/projects/' .
            basename($oldImage);

        if (is_file($imagePath)) {
            if (!unlink($imagePath)) {
                error_log(
                    'Could not delete project image: ' . $imagePath
                );
            }
        }
    }

    // Generate a new CSRF token
    $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));

    header('Location: index.php?success=1');
    exit;

} catch (Throwable $e) {

    error_log('Delete project error: ' . $e->getMessage());

    header('Location: index.php?error=1');
    exit;
}
