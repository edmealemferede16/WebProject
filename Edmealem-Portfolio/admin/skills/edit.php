
<?php

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Shared admin layout settings
$pageTitle = 'Edit Skill';
$pageDescription = 'Update an existing professional skill.';
$activePage = 'skills';

// Generate CSRF token
if (empty($_SESSION['skills_csrf'])) {
    $_SESSION['skills_csrf'] = bin2hex(random_bytes(32));
}

// Validate skill ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php?error=1');
    exit;
}

// Fetch skill
$stmt = $pdo->prepare("
    SELECT *
    FROM skills
    WHERE id = :id
");

$stmt->execute([':id' => $id]);

$skill = $stmt->fetch();

if (!$skill) {
    header('Location: index.php?error=1');
    exit;
}

$error = '';

$allowedLevels = [
    'Beginner',
    'Intermediate',
    'Advanced',
    'Expert'
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $skillName = trim($_POST['skill_name'] ?? '');
    $skillLevel = trim($_POST['skill_level'] ?? '');
    $category = trim($_POST['category'] ?? '');

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['skills_csrf'], $token)
    ) {

        $error = 'Invalid request. Refresh the page and try again.';

    } elseif (
        $skillName === '' ||
        $category === '' ||
        strlen($skillName) > 150 ||
        strlen($category) > 100 ||
        !in_array($skillLevel, $allowedLevels, true)
    ) {

        $error = 'Please enter valid skill information.';

    } else {

        try {

            $stmt = $pdo->prepare("
                UPDATE skills
                SET
                    skill_name = :skill_name,
                    skill_level = :skill_level,
                    category = :category
                WHERE id = :id
            ");

            $stmt->execute([
                ':skill_name' => $skillName,
                ':skill_level' => $skillLevel,
                ':category' => $category,
                ':id' => $id
            ]);

            // Rotate CSRF token
            $_SESSION['skills_csrf'] = bin2hex(random_bytes(32));

            header('Location: index.php?success=1');
            exit;

        } catch (PDOException $exception) {

            error_log(
                'Edit skill error: ' . $exception->getMessage()
            );

            $error = 'Unable to update skill. Please try again.';
        }
    }

    // Preserve submitted values
    $skill['skill_name'] = $skillName;
    $skill['skill_level'] = $skillLevel;
    $skill['category'] = $category;
}

// Shared admin layout
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<div class="content">

    <div class="page-header">

        <div>
            <h1>Edit Skill</h1>
            <p>Update your professional skill information.</p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Back to Skills
        </a>

    </div>

    <div class="form-container">

        <?php if ($error !== ''): ?>

            <div class="alert alert-error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['skills_csrf']) ?>"
            >

            <div class="form-group">

                <label for="skill_name">
                    Skill Name *
                </label>

                <input
                    type="text"
                    id="skill_name"
                    name="skill_name"
                    maxlength="150"
                    value="<?= e($skill['skill_name']) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="skill_level">
                    Skill Level *
                </label>

                <select
                    id="skill_level"
                    name="skill_level"
                    required
                >

                    <?php foreach ($allowedLevels as $level): ?>

                        <option
                            value="<?= e($level) ?>"
                            <?= $skill['skill_level'] === $level
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($level) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="category">
                    Category *
                </label>

                <input
                    type="text"
                    id="category"
                    name="category"
                    maxlength="100"
                    value="<?= e($skill['category']) ?>"
                    placeholder="Programming, Networking, Database..."
                    required
                >

            </div>

            <div class="form-actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Update Skill
                </button>

                <a
                    href="index.php"
                    class="btn btn-secondary"
                >
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
