
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Page information for shared admin layout
$pageTitle = 'Manage Education';
$pageDescription = 'Manage your academic qualifications and educational history.';
$activePage = 'education';

// CSRF token
if (empty($_SESSION['education_csrf'])) {
    $_SESSION['education_csrf'] = bin2hex(random_bytes(32));
}

// Escape output safely
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Fetch education records
$stmt = $pdo->query("
    SELECT *
    FROM education
    ORDER BY start_date DESC, id DESC
");

$education = $stmt->fetchAll();

// Shared layout
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="content-section">

    <div class="page-header">
        <div>
            <h2>Manage Education</h2>
            <p>Manage your academic qualifications and educational history.</p>
        </div>

        <a href="add.php" class="btn btn-primary">
            + Add Education
        </a>
    </div>

    <!-- Success and error messages -->
    <?php if (isset($_GET['success'])): ?>

        <div class="alert alert-success">
            Education record saved successfully.
        </div>

    <?php elseif (isset($_GET['error'])): ?>

        <div class="alert alert-error">
            Unable to complete the operation. Please try again.
        </div>

    <?php endif; ?>

    <!-- Education Table -->
    <div class="table-container">

        <?php if (!empty($education)): ?>

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Institution</th>
                        <th>Qualification</th>
                        <th>Field of Study</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($education as $i => $item): ?>

                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= e($item['institution']) ?>
                            </td>

                            <td>
                                <?= e($item['qualification']) ?>
                            </td>

                            <td>
                                <?= e($item['field_of_study']) ?>
                            </td>

                            <td>
                                <?= e($item['start_date']) ?>
                            </td>

                            <td>
                                <?= e($item['end_date'] ?: 'Present') ?>
                            </td>

                            <td>
                                <div class="action-links">

                                    <a
                                        href="edit.php?id=<?= (int)$item['id'] ?>"
                                        class="btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="delete.php"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this education record?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$item['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['education_csrf']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn-danger"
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

        <?php else: ?>

            <div class="empty-state">
                <h3>No Education Records Found</h3>
                <p>Add your first education record to display it here.</p>

                <a href="add.php" class="btn btn-primary">
                    + Add Education
                </a>
            </div>

        <?php endif; ?>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
