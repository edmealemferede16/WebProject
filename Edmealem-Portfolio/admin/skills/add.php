
<?php

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Shared admin layout settings
$pageTitle = 'Add New Skill';
$pageDescription = 'Add a new professional skill to your portfolio.';
$activePage = 'skills';

// Generate CSRF token
if (empty($_SESSION['skills_csrf'])) {
    $_SESSION['skills_csrf'] = bin2hex(random_bytes(32));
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

    } elseif ($skillName === '' || $category === '') {
        $error = 'Skill name and category are required.';

    } elseif (
        strlen($skillName) > 150 ||
        strlen($category) > 100 ||
        !in_array($skillLevel, $allowedLevels, true)
    ) {
        $error = 'Please enter valid skill details and select a valid level.';

    } else {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO skills (
                    skill_name,
                    skill_level,
                    category
                )
                VALUES (
                    :skill_name,
                    :skill_level,
                    :category
                )
            ");

            $stmt->execute([
                ':skill_name' => $skillName,
                ':skill_level' => $skillLevel,
                ':category' => $category
            ]);

            // Generate a new CSRF token
            $_SESSION['skills_csrf'] = bin2hex(random_bytes(32));

            header('Location: index.php?success=1');
            exit;

        } catch (PDOException $exception) {

            error_log(
                'Add skill error: ' . $exception->getMessage()
            );

            $error = 'Unable to save skill. Please try again.';
        }
    }
}

// Shared admin layout
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<div class="content">

    <div class="page-header">

        <div>
            <h1>Add New Skill</h1>
            <p>Add a professional skill to your portfolio.</p>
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
                    placeholder="Example: PHP Development"
                    value="<?= e($_POST['skill_name'] ?? '') ?>"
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

                    <option value="">Select level</option>

                    <?php foreach ($allowedLevels as $level): ?>

                        <option
                            value="<?= e($level) ?>"
                            <?= (($_POST['skill_level'] ?? '') === $level)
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
                    placeholder="Programming, Networking, Database..."
                    value="<?= e($_POST['category'] ?? '') ?>"
                    required
                >

                <small>
                    Example: Programming, Database, Networking, Design.
                </small>

            </div>

            <div class="form-actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Save Skill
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
