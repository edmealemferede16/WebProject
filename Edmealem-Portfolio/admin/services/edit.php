
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Escape output safely.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Page settings.
$pageTitle = 'Edit Service';
$pageDescription = 'Update your portfolio service information.';
$activePage = 'services';

// Generate CSRF token.
if (empty($_SESSION['services_csrf'])) {
    $_SESSION['services_csrf'] = bin2hex(random_bytes(32));
}

// Validate service ID.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

// Fetch existing service.
$stmt = $pdo->prepare("
    SELECT *
    FROM services
    WHERE id = ?
");

$stmt->execute([$id]);

$service = $stmt->fetch();

if (!$service) {
    header('Location: index.php');
    exit;
}

// Populate form with existing values.
$title = $service['title'];
$description = $service['description'];
$icon = $service['icon'] ?? '';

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

                // Update service in database.
                $stmt = $pdo->prepare("
                    UPDATE services
                    SET
                        title = :title,
                        description = :description,
                        icon = :icon
                    WHERE id = :id
                ");

                $stmt->execute([
                    ':title' => $title,
                    ':description' => $description,
                    ':icon' => $icon !== '' ? $icon : null,
                    ':id' => $id
                ]);

                // Rotate CSRF token.
                $_SESSION['services_csrf'] = bin2hex(random_bytes(32));

                // Redirect after successful update.
                header('Location: index.php?success=updated');
                exit;

            } catch (PDOException $e) {

                error_log('Service update error: ' . $e->getMessage());

                $error = 'Unable to update service. Please try again.';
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
            <h2>Edit Service</h2>
            <p>Update the service information displayed on your portfolio.</p>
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
                    Update Service
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
