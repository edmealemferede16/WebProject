
<?php

// =====================================================
// 1. AUTHENTICATION AND DATABASE
// =====================================================

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// 2. PAGE INFORMATION
// =====================================================

$pageTitle = 'Manage Projects';
$pageDescription = 'View, add, edit and manage your portfolio projects.';
$activePage = 'projects';

// =====================================================
// 3. CSRF TOKEN
// =====================================================

if (empty($_SESSION['projects_csrf'])) {
    $_SESSION['projects_csrf'] = bin2hex(random_bytes(32));
}

// =====================================================
// 4. FETCH PROJECTS
// =====================================================

try {

    $stmt = $pdo->query("
        SELECT *
        FROM projects
        ORDER BY created_at DESC, id DESC
    ");

    $projects = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log('Projects retrieval error: ' . $e->getMessage());

    $projects = [];
}

// =====================================================
// 5. HTML ESCAPE FUNCTION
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
// 6. SHARED HEADER AND SIDEBAR
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<!-- =====================================================
     PROJECTS CONTENT
===================================================== -->

<div class="content">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div>

            <h2>Manage Projects</h2>

            <p>
                View, add, edit and delete your portfolio projects.
            </p>

        </div>

        <a href="add.php" class="btn btn-primary">
            + Add New Project
        </a>

    </div>


    <!-- NOTIFICATIONS -->

    <?php if (isset($_GET['success'])): ?>

        <div class="alert alert-success">
            Project operation completed successfully.
        </div>

    <?php elseif (isset($_GET['error'])): ?>

        <div class="alert alert-error">
            Unable to complete the project operation.
        </div>

    <?php endif; ?>


    <!-- PROJECT TABLE -->

    <div class="table-container">

        <?php if (!empty($projects)): ?>

            <table>

                <thead>

                    <tr>
                        <th>#</th>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Technologies</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($projects as $index => $project): ?>

                        <tr>

                            <!-- NUMBER -->

                            <td>
                                <?= $index + 1 ?>
                            </td>


                            <!-- PROJECT IMAGE -->

                            <td>

                                <?php if (!empty($project['image'])): ?>

                                    <img
                                        class="project-image"
                                        src="../../uploads/projects/<?= rawurlencode(basename($project['image'])) ?>"
                                        alt="<?= e($project['title']) ?>"
                                    >

                                <?php else: ?>

                                    <span>No image</span>

                                <?php endif; ?>

                            </td>


                            <!-- TITLE -->

                            <td>
                                <?= e($project['title']) ?>
                            </td>


                            <!-- TECHNOLOGIES -->

                            <td>
                                <?= e($project['technologies']) ?>
                            </td>


                            <!-- CREATED DATE -->

                            <td>
                                <?= e($project['created_at']) ?>
                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <div class="action-links">

                                    <a
                                        class="btn btn-edit"
                                        href="edit.php?id=<?= (int) $project['id'] ?>"
                                    >
                                        Edit
                                    </a>


                                    <form
                                        class="delete-form"
                                        method="POST"
                                        action="delete.php"
                                        onsubmit="return confirm('Are you sure you want to delete this project?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $project['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['projects_csrf']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-delete"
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

                <h3>No Projects Found</h3>

                <p>
                    You have not added any projects yet.
                </p>

                <a href="add.php" class="btn btn-primary">
                    + Add Your First Project
                </a>

            </div>

        <?php endif; ?>

    </div>


    <!-- BACK TO DASHBOARD -->

    <p style="margin-top: 20px;">

        <a href="../dashboard.php">
            ← Back to Dashboard
        </a>

    </p>

</div>


<?php

// =====================================================
// 7. SHARED FOOTER
// =====================================================

require_once __DIR__ . '/../includes/footer.php';

?>
