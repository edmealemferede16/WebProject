
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// 1. HELPER FUNCTION
// =====================================================

if (!function_exists('experience_e')) {
    function experience_e($value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// =====================================================
// 2. PAGE SETTINGS
// =====================================================

$pageTitle = 'Manage Experience';
$pageDescription = 'Add, edit, and manage your professional experience.';
$activePage = 'experience';

// =====================================================
// 3. CSRF TOKEN
// =====================================================

if (empty($_SESSION['experience_csrf'])) {
    $_SESSION['experience_csrf'] = bin2hex(random_bytes(32));
}

// =====================================================
// 4. FETCH EXPERIENCE RECORDS
// =====================================================

$experiences = [];
$databaseError = false;

try {
    $stmt = $pdo->query("
        SELECT
            id,
            company,
            position,
            start_date,
            end_date,
            description
        FROM experience
        ORDER BY start_date DESC, id DESC
    ");

    $experiences = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Experience index error: ' . $e->getMessage());
    $databaseError = true;
}

// =====================================================
// 5. NOTIFICATIONS
// =====================================================

$successMessages = [
    'added'   => 'Experience added successfully.',
    'updated' => 'Experience updated successfully.',
    'deleted' => 'Experience deleted successfully.'
];

$errorMessages = [
    'invalid'       => 'Invalid experience record.',
    'notfound'      => 'The experience record was not found.',
    'delete_failed' => 'Unable to delete experience. Please try again.',
    'csrf'          => 'Security verification failed. Please try again.'
];

$successKey = (string) ($_GET['success'] ?? '');
$errorKey = (string) ($_GET['error'] ?? '');

$successMessage = $successMessages[$successKey] ?? '';
$errorMessage = $errorMessages[$errorKey] ?? '';

// =====================================================
// 6. SHARED HEADER AND SIDEBAR
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="experience-page">

    <!-- PAGE HEADER -->

    <div class="experience-header">

        <div>
            <span class="experience-eyebrow">
                PROFESSIONAL HISTORY
            </span>

            <h2>My Experience</h2>

            <p>
                Manage your employment history and professional achievements.
            </p>
        </div>

        <a href="add.php" class="experience-btn experience-btn-primary">
            <span>+</span>
            Add Experience
        </a>

    </div>

    <!-- NOTIFICATIONS -->

    <?php if ($successMessage !== ''): ?>

        <div class="experience-alert experience-alert-success">
            <?= experience_e($successMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>

        <div class="experience-alert experience-alert-error">
            <?= experience_e($errorMessage) ?>
        </div>

    <?php endif; ?>

    <!-- DATABASE ERROR -->

    <?php if ($databaseError): ?>

        <div class="experience-alert experience-alert-error">
            Unable to load experience records. Please check the database connection and try again.
        </div>

    <?php else: ?>

        <!-- EXPERIENCE SUMMARY -->

        <div class="experience-summary">

            <div class="experience-summary-icon">
                💼
            </div>

            <div>
                <span>Total Experience Records</span>

                <strong>
                    <?= count($experiences) ?>
                </strong>
            </div>

        </div>

        <!-- EXPERIENCE TABLE -->

        <div class="experience-card">

            <div class="experience-card-header">

                <div>
                    <h3>Experience Records</h3>

                    <p>
                        Your professional employment history.
                    </p>
                </div>

                <span class="experience-record-count">
                    <?= count($experiences) ?> Records
                </span>

            </div>

            <?php if (!empty($experiences)): ?>

                <div class="experience-table-wrap">

                    <table class="experience-table">

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Company</th>
                                <th>Position</th>
                                <th>Duration</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($experiences as $index => $experience): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= experience_e($experience['company']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= experience_e($experience['position']) ?>
                                    </td>

                                    <td>
                                        <div class="experience-duration">

                                            <span>
                                                <?= !empty($experience['start_date'])
                                                    ? experience_e(date('M Y', strtotime($experience['start_date'])))
                                                    : 'Not specified' ?>
                                            </span>

                                            <span class="experience-date-separator">
                                                –
                                            </span>

                                            <span class="<?= empty($experience['end_date']) ? 'experience-present' : '' ?>">
                                                <?= !empty($experience['end_date'])
                                                    ? experience_e(date('M Y', strtotime($experience['end_date'])))
                                                    : 'Present' ?>
                                            </span>

                                        </div>
                                    </td>

                                    <td>
                                        <div class="experience-description">
                                            <?= experience_e($experience['description']) ?>
                                        </div>
                                    </td>

                                    <td>

                                        <div class="experience-actions">

                                            <a
                                                href="edit.php?id=<?= (int) $experience['id'] ?>"
                                                class="experience-btn experience-btn-edit"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                action="delete.php"
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this experience record?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $experience['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= experience_e($_SESSION['experience_csrf']) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="experience-btn experience-btn-delete"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <!-- EMPTY STATE -->

                <div class="experience-empty">

                    <div class="experience-empty-icon">
                        💼
                    </div>

                    <h3>No Experience Records Yet</h3>

                    <p>
                        You haven't added any professional experience.
                        Start by adding your first employment record.
                    </p>

                    <a href="add.php" class="experience-btn experience-btn-primary">
                        + Add Your First Experience
                    </a>

                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
