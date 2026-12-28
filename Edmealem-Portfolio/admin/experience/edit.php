
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// 1. HELPER FUNCTIONS
// =====================================================

if (!function_exists('experience_edit_e')) {
    function experience_edit_e($value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

function experience_edit_valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    $errors = DateTime::getLastErrors();

    return $parsed !== false
        && $parsed->format('Y-m-d') === $date
        && (
            $errors === false
            || (
                $errors['warning_count'] === 0
                && $errors['error_count'] === 0
            )
        );
}

// =====================================================
// 2. PAGE SETTINGS
// =====================================================

$pageTitle = 'Edit Experience';
$pageDescription = 'Update your professional experience.';
$activePage = 'experience';

// =====================================================
// 3. VALIDATE EXPERIENCE ID
// =====================================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php?error=invalid');
    exit;
}

// =====================================================
// 4. FETCH EXPERIENCE RECORD
// =====================================================

try {
    $stmt = $pdo->prepare("
        SELECT *
        FROM experience
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute([':id' => $id]);

    $experience = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('Experience edit fetch error: ' . $e->getMessage());

    header('Location: index.php?error=notfound');
    exit;
}

if (!$experience) {
    header('Location: index.php?error=notfound');
    exit;
}

// =====================================================
// 5. CSRF TOKEN
// =====================================================

if (empty($_SESSION['experience_csrf'])) {
    $_SESSION['experience_csrf'] = bin2hex(random_bytes(32));
}

// =====================================================
// 6. FORM VALUES
// =====================================================

$company = $experience['company'];
$position = $experience['position'];
$start_date = $experience['start_date'];
$end_date = $experience['end_date'] ?? '';
$description = $experience['description'] ?? '';

$errors = [];

// =====================================================
// 7. HANDLE FORM SUBMISSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $company = trim((string) ($_POST['company'] ?? ''));
    $position = trim((string) ($_POST['position'] ?? ''));
    $start_date = trim((string) ($_POST['start_date'] ?? ''));
    $end_date = trim((string) ($_POST['end_date'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));

    // CSRF VALIDATION

    $token = (string) ($_POST['csrf_token'] ?? '');

    if (
        empty($_SESSION['experience_csrf'])
        || !hash_equals($_SESSION['experience_csrf'], $token)
    ) {
        $errors[] = 'Security verification failed. Please refresh and try again.';
    }

    // COMPANY VALIDATION

    if ($company === '') {
        $errors[] = 'Company name is required.';
    } elseif (strlen($company) > 255) {
        $errors[] = 'Company name cannot exceed 255 characters.';
    }

    // POSITION VALIDATION

    if ($position === '') {
        $errors[] = 'Position is required.';
    } elseif (strlen($position) > 255) {
        $errors[] = 'Position cannot exceed 255 characters.';
    }

    // DESCRIPTION VALIDATION

    if (strlen($description) > 10000) {
        $errors[] = 'Description cannot exceed 10000 characters.';
    }

    // START DATE VALIDATION

    if ($start_date === '') {
        $errors[] = 'Start date is required.';
    } elseif (!experience_edit_valid_date($start_date)) {
        $errors[] = 'Please enter a valid start date.';
    }

    // END DATE VALIDATION

    if ($end_date !== '' && !experience_edit_valid_date($end_date)) {
        $errors[] = 'Please enter a valid end date.';
    }

    if (
        $start_date !== ''
        && $end_date !== ''
        && experience_edit_valid_date($start_date)
        && experience_edit_valid_date($end_date)
        && $end_date < $start_date
    ) {
        $errors[] = 'End date cannot be earlier than start date.';
    }

    // UPDATE RECORD

    if (empty($errors)) {

        try {
            $stmt = $pdo->prepare("
                UPDATE experience
                SET
                    company = :company,
                    position = :position,
                    start_date = :start_date,
                    end_date = :end_date,
                    description = :description
                WHERE id = :id
            ");

            $stmt->execute([
                ':company' => $company,
                ':position' => $position,
                ':start_date' => $start_date,
                ':end_date' => $end_date !== '' ? $end_date : null,
                ':description' => $description,
                ':id' => $id
            ]);

            $_SESSION['experience_csrf'] = bin2hex(random_bytes(32));

            header('Location: index.php?success=updated');
            exit;

        } catch (PDOException $e) {

            error_log('Experience update error: ' . $e->getMessage());

            $errors[] = 'Unable to update experience. Please try again.';
        }
    }
}

// =====================================================
// 8. SHARED LAYOUT
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="experience-page">

    <div class="experience-header">

        <div>
            <span class="experience-eyebrow">
                PROFESSIONAL HISTORY
            </span>

            <h2>Edit Experience</h2>

            <p>
                Update your company, position, employment dates, and description.
            </p>
        </div>

        <a href="index.php" class="experience-btn experience-btn-secondary">
            ← Back to Experience
        </a>

    </div>

    <?php if (!empty($errors)): ?>

        <div class="experience-alert experience-alert-error">

            <strong>Please correct the following:</strong>

            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= experience_edit_e($error) ?></li>
                <?php endforeach; ?>
            </ul>

        </div>

    <?php endif; ?>

    <div class="experience-form-card">

        <form method="POST" action="edit.php?id=<?= (int) $id ?>" class="experience-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= experience_edit_e($_SESSION['experience_csrf']) ?>"
            >

            <div class="experience-form-grid">

                <div class="experience-field">

                    <label for="company">
                        Company / Organization <span>*</span>
                    </label>

                    <input
                        type="text"
                        id="company"
                        name="company"
                        maxlength="255"
                        value="<?= experience_edit_e($company) ?>"
                        required
                    >

                </div>

                <div class="experience-field">

                    <label for="position">
                        Position / Job Title <span>*</span>
                    </label>

                    <input
                        type="text"
                        id="position"
                        name="position"
                        maxlength="255"
                        value="<?= experience_edit_e($position) ?>"
                        required
                    >

                </div>

                <div class="experience-field">

                    <label for="start_date">
                        Start Date <span>*</span>
                    </label>

                    <input
                        type="date"
                        id="start_date"
                        name="start_date"
                        value="<?= experience_edit_e($start_date) ?>"
                        required
                    >

                </div>

                <div class="experience-field">

                    <label for="end_date">
                        End Date
                    </label>

                    <input
                        type="date"
                        id="end_date"
                        name="end_date"
                        value="<?= experience_edit_e($end_date) ?>"
                    >

                    <small>
                        Leave empty if you currently work here.
                    </small>

                </div>

                <div class="experience-field experience-field-full">

                    <label for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="6"
                        maxlength="10000"
                        placeholder="Describe your responsibilities and achievements..."
                    ><?= experience_edit_e($description) ?></textarea>

                </div>

            </div>

            <div class="experience-form-actions">

                <button type="submit" class="experience-btn experience-btn-primary">
                    Update Experience
                </button>

                <a href="index.php" class="experience-btn experience-btn-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
