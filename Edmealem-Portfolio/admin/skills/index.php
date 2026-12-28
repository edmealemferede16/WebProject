
<?php

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Shared admin layout settings
$pageTitle = 'Manage Skills';
$pageDescription = 'Add, update and manage your professional skills.';
$activePage = 'skills';

// Generate CSRF token
if (empty($_SESSION['skills_csrf'])) {
    $_SESSION['skills_csrf'] = bin2hex(random_bytes(32));
}

// Fetch skills
$stmt = $pdo->query("
    SELECT *
    FROM skills
    ORDER BY category ASC, skill_name ASC
");

$skills = $stmt->fetchAll();

// Include shared layout
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<div class="content">

    <div class="page-header">

        <div>
            <h1>Manage Skills</h1>
            <p>Add, update and manage your professional skills.</p>
        </div>

        <a href="add.php" class="btn btn-primary">
            + Add Skill
        </a>

    </div>

    <?php if (isset($_GET['success'])): ?>

        <div class="alert alert-success">
            Operation completed successfully.
        </div>

    <?php elseif (isset($_GET['error'])): ?>

        <div class="alert alert-error">
            Unable to complete the operation. Please try again.
        </div>

    <?php endif; ?>

    <div class="table-container">

        <?php if (!empty($skills)): ?>

            <table>

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Skill</th>
                        <th>Level</th>
                        <th>Category</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($skills as $i => $skill): ?>

                        <tr>

                            <td><?= $i + 1 ?></td>

                            <td>
                                <strong>
                                    <?= e($skill['skill_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($skill['skill_level']) ?>
                            </td>

                            <td>
                                <?= e($skill['category']) ?>
                            </td>

                            <td>

                                <div class="action-links">

                                    <a
                                        href="edit.php?id=<?= (int)$skill['id'] ?>"
                                        class="btn btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="delete.php"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this skill?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$skill['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['skills_csrf']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-danger"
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

                <h3>No Skills Found</h3>

                <p>
                    You haven't added any skills yet.
                    Start by adding your first professional skill.
                </p>

                <a href="add.php" class="btn btn-primary">
                    + Add Your First Skill
                </a>

            </div>

        <?php endif; ?>

    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
