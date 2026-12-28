
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Shared admin layout settings
$pageTitle = 'Edit Project';
$pageDescription = 'Update an existing portfolio project.';
$activePage = 'projects';

// Generate CSRF token
if (empty($_SESSION['projects_csrf'])) {
    $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));
}

// Validate project ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php?error=1');
    exit;
}

// Fetch project
$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = :id");
$stmt->execute([':id' => $id]);
$project = $stmt->fetch();

if (!$project) {
    header('Location: index.php?error=1');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $technologies = trim($_POST['technologies'] ?? '');
    $projectUrl = trim($_POST['project_url'] ?? '');
    $githubUrl = trim($_POST['github_url'] ?? '');

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['projects_csrf'], $token)
    ) {
        $error = 'Invalid request. Refresh the page and try again.';

    } elseif ($title === '' || $description === '') {
        $error = 'Project title and description are required.';

    } elseif (
        strlen($title) > 255 ||
        ($projectUrl !== '' && !filter_var($projectUrl, FILTER_VALIDATE_URL)) ||
        ($githubUrl !== '' && !filter_var($githubUrl, FILTER_VALIDATE_URL))
    ) {
        $error = 'Please check the title and project URLs.';

    } else {

        $uploadDir = __DIR__ . '/../../uploads/projects/';
        $newImageName = null;
        $oldImage = $project['image'];

        try {

            // Create upload directory if it does not exist
            if (
                !is_dir($uploadDir) &&
                !mkdir($uploadDir, 0755, true)
            ) {
                throw new RuntimeException(
                    'Could not create upload directory.'
                );
            }

            // Process optional image replacement
            if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Image upload failed.');
                }

                if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                    throw new RuntimeException(
                        'Image must not exceed 5 MB.'
                    );
                }

                $tmp = $_FILES['image']['tmp_name'];

                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);

                $allowed = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/gif'  => 'gif',
                    'image/webp' => 'webp'
                ];

                if (
                    !isset($allowed[$mime]) ||
                    getimagesize($tmp) === false
                ) {
                    throw new RuntimeException(
                        'Only JPG, PNG, GIF and WEBP images are allowed.'
                    );
                }

                $newImageName =
                    bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

                if (
                    !move_uploaded_file(
                        $tmp,
                        $uploadDir . $newImageName
                    )
                ) {
                    throw new RuntimeException(
                        'Could not save the uploaded image.'
                    );
                }
            }

            // Keep the existing image if no replacement was uploaded
            $imageToSave = $newImageName ?? $oldImage;

            // Update project in database
            $stmt = $pdo->prepare("
                UPDATE projects
                SET
                    title = :title,
                    description = :description,
                    technologies = :technologies,
                    image = :image,
                    project_url = :project_url,
                    github_url = :github_url
                WHERE id = :id
            ");

            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':technologies' => $technologies,
                ':image' => $imageToSave,
                ':project_url' => $projectUrl,
                ':github_url' => $githubUrl,
                ':id' => $id
            ]);

            // Delete previous image only after successful database update
            if ($newImageName !== null && !empty($oldImage)) {

                $oldPath = $uploadDir . basename($oldImage);

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            // Rotate CSRF token
            $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));

            header('Location: index.php?success=1');
            exit;

        } catch (Throwable $exception) {

            // Remove newly uploaded image if saving failed
            if (
                $newImageName !== null &&
                is_file($uploadDir . $newImageName)
            ) {
                unlink($uploadDir . $newImageName);
            }

            error_log(
                'Edit project error: ' . $exception->getMessage()
            );

            $error = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Unable to update project. Please try again.';
        }
    }

    // Preserve submitted values if validation or saving fails
    $project['title'] = $title;
    $project['description'] = $description;
    $project['technologies'] = $technologies;
    $project['project_url'] = $projectUrl;
    $project['github_url'] = $githubUrl;
}

// Shared header and sidebar
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="content">

    <div class="page-header">
        <div>
            <h1>Edit Project</h1>
            <p>Update your project information below.</p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Back to Projects
        </a>
    </div>

    <div class="form-container">

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['projects_csrf']) ?>"
            >

            <div class="form-group">
                <label for="title">Project Title *</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="255"
                    value="<?= e($project['title']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="description">Description *</label>

                <textarea
                    id="description"
                    name="description"
                    required
                ><?= e($project['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="technologies">Technologies</label>

                <input
                    type="text"
                    id="technologies"
                    name="technologies"
                    value="<?= e($project['technologies']) ?>"
                    placeholder="PHP, MySQL, JavaScript, HTML, CSS"
                >
            </div>

            <div class="form-group">

                <label>Current Project Image</label>

                <?php if (!empty($project['image'])): ?>

                    <img
                        class="current-image"
                        src="../../uploads/projects/<?= rawurlencode(basename($project['image'])) ?>"
                        alt="Current project image"
                    >

                <?php else: ?>

                    <p>No image uploaded.</p>

                <?php endif; ?>

                <label for="image">Replace Image (optional)</label>

                <input
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.gif,.webp"
                >

                <small>
                    Maximum 5 MB. JPG, PNG, GIF or WEBP.
                    Leave empty to keep the current image.
                </small>

            </div>

            <div class="form-group">
                <label for="project_url">Live Project URL</label>

                <input
                    type="url"
                    id="project_url"
                    name="project_url"
                    value="<?= e($project['project_url']) ?>"
                    placeholder="https://example.com"
                >
            </div>

            <div class="form-group">
                <label for="github_url">GitHub URL</label>

                <input
                    type="url"
                    id="github_url"
                    name="github_url"
                    value="<?= e($project['github_url']) ?>"
                    placeholder="https://github.com/username/project"
                >
            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    Update Project
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
