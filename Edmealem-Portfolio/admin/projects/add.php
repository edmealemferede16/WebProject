
<?php

// =====================================================
// 1. AUTHENTICATION AND DATABASE
// =====================================================

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// 2. PAGE INFORMATION
// =====================================================

$pageTitle = 'Add New Project';
$pageDescription = 'Add a new project to your portfolio.';
$activePage = 'projects';

// =====================================================
// 3. HTML ESCAPE FUNCTION
// =====================================================

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// =====================================================
// 4. CSRF TOKEN
// =====================================================

if (empty($_SESSION['projects_csrf'])) {
    $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

// =====================================================
// 5. HANDLE FORM SUBMISSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $technologies = trim($_POST['technologies'] ?? '');
    $projectUrl = trim($_POST['project_url'] ?? '');
    $githubUrl = trim($_POST['github_url'] ?? '');

    // Validate CSRF token.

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
        $imageName = null;

        try {

            // =====================================================
            // 6. CREATE UPLOAD DIRECTORY
            // =====================================================

            if (
                !is_dir($uploadDir) &&
                !mkdir($uploadDir, 0755, true) &&
                !is_dir($uploadDir)
            ) {
                throw new RuntimeException(
                    'Could not create upload directory.'
                );
            }

            // =====================================================
            // 7. IMAGE UPLOAD
            // =====================================================

            if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException(
                        'Image upload failed.'
                    );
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
                    'image/png' => 'png',
                    'image/gif' => 'gif',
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

                $imageName = bin2hex(random_bytes(16))
                    . '.'
                    . $allowed[$mime];

                if (
                    !move_uploaded_file(
                        $tmp,
                        $uploadDir . $imageName
                    )
                ) {
                    throw new RuntimeException(
                        'Could not save the uploaded image.'
                    );
                }
            }

            // =====================================================
            // 8. INSERT PROJECT INTO DATABASE
            // =====================================================

            $stmt = $pdo->prepare("
                INSERT INTO projects
                    (
                        title,
                        description,
                        technologies,
                        image,
                        project_url,
                        github_url
                    )
                VALUES
                    (
                        :title,
                        :description,
                        :technologies,
                        :image,
                        :project_url,
                        :github_url
                    )
            ");

            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':technologies' => $technologies,
                ':image' => $imageName,
                ':project_url' => $projectUrl,
                ':github_url' => $githubUrl
            ]);

            // =====================================================
            // 9. REFRESH CSRF TOKEN
            // =====================================================

            $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));

            // =====================================================
            // 10. REDIRECT
            // =====================================================

            header('Location: index.php?success=1');
            exit;

        } catch (Throwable $e) {

            // Remove uploaded image if database insertion fails.

            if (
                $imageName !== null &&
                is_file($uploadDir . $imageName)
            ) {
                unlink($uploadDir . $imageName);
            }

            error_log(
                'Add project error: ' . $e->getMessage()
            );

            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Unable to add project. Please try again.';
        }
    }
}

// =====================================================
// 11. SHARED HEADER AND SIDEBAR
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<!-- =====================================================
     ADD PROJECT FORM
===================================================== -->

<div class="content">

    <div class="page-header">

        <div>

            <h2>Add New Project</h2>

            <p>
                Enter your project information below.
            </p>

        </div>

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


            <!-- PROJECT TITLE -->

            <div class="form-group">

                <label for="title">
                    Project Title *
                </label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="255"
                    value="<?= e($_POST['title'] ?? '') ?>"
                    required
                >

            </div>


            <!-- DESCRIPTION -->

            <div class="form-group">

                <label for="description">
                    Description *
                </label>

                <textarea
                    id="description"
                    name="description"
                    required
                ><?= e($_POST['description'] ?? '') ?></textarea>

            </div>


            <!-- TECHNOLOGIES -->

            <div class="form-group">

                <label for="technologies">
                    Technologies
                </label>

                <input
                    type="text"
                    id="technologies"
                    name="technologies"
                    placeholder="PHP, MySQL, HTML, CSS, JavaScript"
                    value="<?= e($_POST['technologies'] ?? '') ?>"
                >

            </div>


            <!-- PROJECT IMAGE -->

            <div class="form-group">

                <label for="image">
                    Project Image
                </label>

                <input
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.gif,.webp"
                >

                <small>
                    Maximum 5 MB. JPG, PNG, GIF or WEBP.
                </small>

            </div>


            <!-- LIVE PROJECT URL -->

            <div class="form-group">

                <label for="project_url">
                    Live Project URL
                </label>

                <input
                    type="url"
                    id="project_url"
                    name="project_url"
                    placeholder="https://example.com"
                    value="<?= e($_POST['project_url'] ?? '') ?>"
                >

            </div>


            <!-- GITHUB URL -->

            <div class="form-group">

                <label for="github_url">
                    GitHub URL
                </label>

                <input
                    type="url"
                    id="github_url"
                    name="github_url"
                    placeholder="https://github.com/username/project"
                    value="<?= e($_POST['github_url'] ?? '') ?>"
                >

            </div>


            <!-- FORM BUTTONS -->

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    Save Project
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>


<?php

// =====================================================
// 12. SHARED FOOTER
// =====================================================

require_once __DIR__ . '/../includes/footer.php';

?>
