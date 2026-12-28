
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Page information
$pageTitle = 'Add Education';
$pageDescription = 'Add a new academic qualification or education record.';
$activePage = 'education';

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// CSRF token
if (empty($_SESSION['education_csrf'])) {
    $_SESSION['education_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $institution = trim($_POST['institution'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $field = trim($_POST['field_of_study'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $description = trim($_POST['description'] ?? '');

    // Validate CSRF token
    if (
        !is_string($token) ||
        !hash_equals($_SESSION['education_csrf'], $token)
    ) {
        $error = 'Invalid request. Refresh the page and try again.';

    } elseif (
        $institution === '' ||
        $qualification === '' ||
        $field === '' ||
        $startDate === ''
    ) {
        $error = 'Please complete all required fields.';

    } elseif (
        strlen($institution) > 255 ||
        strlen($qualification) > 255 ||
        strlen($field) > 255 ||
        strlen($description) > 10000
    ) {
        $error = 'One or more fields are too long.';

    } elseif (
        !DateTime::createFromFormat('!Y-m-d', $startDate) ||
        DateTime::createFromFormat('!Y-m-d', $startDate)->format('Y-m-d') !== $startDate ||
        (
            $endDate !== '' &&
            (
                !DateTime::createFromFormat('!Y-m-d', $endDate) ||
                DateTime::createFromFormat('!Y-m-d', $endDate)->format('Y-m-d') !== $endDate
            )
        )
    ) {
        $error = 'Please enter valid dates.';

    } elseif ($endDate !== '' && $endDate < $startDate) {
        $error = 'End date cannot be earlier than start date.';

    } else {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO education (
                    institution,
                    qualification,
                    field_of_study,
                    start_date,
                    end_date,
                    description
                )
                VALUES (
                    :institution,
                    :qualification,
                    :field,
                    :start_date,
                    :end_date,
                    :description
                )
            ");

            $stmt->execute([
                ':institution' => $institution,
                ':qualification' => $qualification,
                ':field' => $field,
                ':start_date' => $startDate,
                ':end_date' => $endDate !== '' ? $endDate : null,
                ':description' => $description
            ]);

            // Generate a new CSRF token
            $_SESSION['education_csrf'] = bin2hex(random_bytes(32));

            header('Location: index.php?success=1');
            exit;

        } catch (PDOException $exception) {

            error_log('Add education error: ' . $exception->getMessage());

            $error = 'Unable to save education record. Please try again.';
        }
    }
}

// Shared admin layout
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="content-section">

    <div class="page-header">
        <div>
            <h2>Add New Education</h2>
            <p>Add your academic qualifications and educational history.</p>
        </div>
    </div>

    <div class="form-container">

        <?php if ($error): ?>

            <div class="alert alert-error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['education_csrf']) ?>"
            >

            <!-- Institution -->
            <div class="form-group">

                <label for="institution">
                    Institution *
                </label>

                <input
                    type="text"
                    id="institution"
                    name="institution"
                    maxlength="255"
                    value="<?= e($_POST['institution'] ?? '') ?>"
                    placeholder="Enter institution name"
                    required
                >

            </div>

            <!-- Qualification -->
            <div class="form-group">

                <label for="qualification">
                    Qualification *
                </label>

                <input
                    type="text"
                    id="qualification"
                    name="qualification"
                    maxlength="255"
                    placeholder="e.g. Bachelor of Science"
                    value="<?= e($_POST['qualification'] ?? '') ?>"
                    required
                >

            </div>

            <!-- Field of Study -->
            <div class="form-group">

                <label for="field_of_study">
                    Field of Study *
                </label>

                <input
                    type="text"
                    id="field_of_study"
                    name="field_of_study"
                    maxlength="255"
                    placeholder="e.g. Information Technology"
                    value="<?= e($_POST['field_of_study'] ?? '') ?>"
                    required
                >

            </div>

            <!-- Start Date -->
            <div class="form-group">

                <label for="start_date">
                    Start Date *
                </label>

                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="<?= e($_POST['start_date'] ?? '') ?>"
                    required
                >

            </div>

            <!-- End Date -->
            <div class="form-group">

                <label for="end_date">
                    End Date
                </label>

                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="<?= e($_POST['end_date'] ?? '') ?>"
                >

                <small>
                    Leave blank if you are still studying.
                </small>

            </div>

            <!-- Description -->
            <div class="form-group">

                <label for="description">
                    Description
                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="5"
                    placeholder="Describe your education, achievements, or relevant activities..."
                ><?= e($_POST['description'] ?? '') ?></textarea>

            </div>

            <!-- Form Actions -->
            <div class="form-actions">

                <button type="submit" class="btn-primary">
                    Save Education
                </button>

                <a href="index.php" class="btn-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
