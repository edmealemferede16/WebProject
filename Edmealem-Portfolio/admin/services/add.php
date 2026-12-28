
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Escape output safely.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Page settings.
$pageTitle = 'Add New Service';
$pageDescription = 'Create a new service for your portfolio website.';
$activePage = 'services';

// Generate CSRF token.
if (empty($_SESSION['services_csrf'])) {
    $_SESSION['services_csrf'] = bin2hex(random_bytes(32));
}

// Form values.
$title = '';
$description = '';
$icon = '';
$error = '';

// Handle form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    // Validate CSRF token.
    if (!hash_equals($_SESSION['services_csrf'], $token)) {

        $error = 'Invalid form submission. Please try again.';

    } else {

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '');

        // Validate required fields.
        if ($title === '' || $description === '') {

            $error = 'Service title and description are required.';

        } elseif (strlen($title) > 150) {

            $error = 'Service title must not exceed 150 characters.';

        } elseif (strlen($description) > 10000) {

            $error = 'Service description is too long.';

        } elseif (strlen($icon) > 100) {

            $error = 'Icon class must not exceed 100 characters.';

        } else {

            try {

                // Insert service into database.
                $stmt = $pdo->prepare("
                    INSERT INTO services (
                        title,
                        description,
                        icon
                    )
                    VALUES (
                        :title,
                        :description,
                        :icon
                    )
                ");

                $stmt->execute([
                    ':title' => $title,
                    ':description' => $description,
                    ':icon' => $icon !== '' ? $icon : null
                ]);

                // Rotate CSRF token.
                $_SESSION['services_csrf'] = bin2hex(random_bytes(32));

                // Redirect after successful insertion.
                header('Location: index.php?success=added');
                exit;

            } catch (PDOException $e) {

                error_log('Service insertion error: ' . $e->getMessage());

                $error = 'Unable to save service. Please try again.';
            }
        }
    }
}

// Shared admin layout.
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<section class="content-section">

    <div class="page-header">

        <div>
            <h2>Add New Service</h2>
            <p>Create a service to display on your portfolio website.</p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Back to Services
        </a>

    </div>

    <div class="form-container">

        <?php if ($error !== ''): ?>

            <div class="alert alert-error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['services_csrf']) ?>"
            >

            <div class="form-group">

                <label for="title">
                    Service Title *
                </label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    value="<?= e($title) ?>"
                    maxlength="150"
                    required
                    placeholder="e.g. Web Development"
                >

            </div>

            <div class="form-group">

                <label for="description">
                    Service Description *
                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="6"
                    maxlength="10000"
                    required
                    placeholder="Describe the service you provide..."
                ><?= e($description) ?></textarea>

            </div>

            <div class="form-group">

                <label for="icon">
                    Icon Class
                </label>

                <input
                    type="text"
                    id="icon"
                    name="icon"
                    value="<?= e($icon) ?>"
                    maxlength="100"
                    placeholder="e.g. fas fa-code"
                >

                <small>
                    Examples: fas fa-code, fas fa-database,
                    fas fa-laptop. Leave blank if you do not need an icon.
                </small>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    Save Service
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
