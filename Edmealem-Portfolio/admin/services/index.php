
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Escape output safely.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Page settings.
$pageTitle = 'Manage Services';
$pageDescription = 'Add, update and manage the services displayed on your portfolio.';
$activePage = 'services';

// Generate CSRF token.
if (empty($_SESSION['services_csrf'])) {
    $_SESSION['services_csrf'] = bin2hex(random_bytes(32));
}

// Fetch all services.
$stmt = $pdo->query("
    SELECT *
    FROM services
    ORDER BY id DESC
");

$services = $stmt->fetchAll();

// Success messages.
$successMessages = [
    'added' => 'Service added successfully.',
    'updated' => 'Service updated successfully.',
    'deleted' => 'Service deleted successfully.'
];

// Error messages.
$errorMessages = [
    'invalid' => 'Invalid service record.',
    'notfound' => 'The service record was not found.',
    'delete_failed' => 'Unable to delete service. Please try again.'
];

$successMessage = $successMessages[$_GET['success'] ?? ''] ?? '';
$errorMessage = $errorMessages[$_GET['error'] ?? ''] ?? '';

// Shared admin layout.
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<section class="content-section">

    <div class="page-header">
        <div>
            <h2>Manage Services</h2>
            <p>
                Add and manage the services displayed on your portfolio.
            </p>
        </div>

        <a href="add.php" class="btn btn-primary">
            + Add Service
        </a>
    </div>

    <?php if ($successMessage !== ''): ?>

        <div class="alert alert-success">
            <?= e($successMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>

        <div class="alert alert-error">
            <?= e($errorMessage) ?>
        </div>

    <?php endif; ?>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>#</th>
                    <th>Icon</th>
                    <th>Service Title</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($services)): ?>

                    <?php foreach ($services as $i => $service): ?>

                        <tr>

                            <td>
                                <?= $i + 1 ?>
                            </td>

                            <td>
                                <span class="service-icon">
                                    <?= e($service['icon'] ?: '—') ?>
                                </span>
                            </td>

                            <td>
                                <?= e($service['title']) ?>
                            </td>

                            <td>
                                <div class="description">
                                    <?= e($service['description']) ?>
                                </div>
                            </td>

                            <td>
                                <div class="action-links">

                                    <a
                                        href="edit.php?id=<?= (int)$service['id'] ?>"
                                        class="btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="delete.php"
                                        method="POST"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this service?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$service['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['services_csrf']) ?>"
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

                <?php else: ?>

                    <tr>
                        <td colspan="5">

                            <div class="empty-state">
                                <h3>No Services Found</h3>
                                <p>
                                    You haven't added any services yet.
                                    Add your first service to get started.
                                </p>

                                <a href="add.php" class="btn btn-primary">
                                    + Add Your First Service
                                </a>
                            </div>

                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
