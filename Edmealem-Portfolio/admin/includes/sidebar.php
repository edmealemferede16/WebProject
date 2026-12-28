
<?php

// =====================================================
// ADMIN SIDEBAR
// =====================================================

if (!isset($activePage)) {
    $activePage = '';
}

$baseUrl = '/Edmealem-Portfolio/admin/';

// =====================================================
// ADMIN INFORMATION
// =====================================================

$adminUsername = $_SESSION['admin_username']
    ?? $_SESSION['username']
    ?? 'Administrator';

// =====================================================
// PAGE INFORMATION
// =====================================================

$pageTitle = $pageTitle ?? 'Admin Dashboard';
$pageDescription = $pageDescription ?? 'Manage your portfolio website';

// =====================================================
// UNREAD MESSAGE NOTIFICATION
// =====================================================

$unreadMessages = 0;

if (isset($pdo)) {
    try {
        $unreadMessages = (int) $pdo->query("
            SELECT COUNT(*)
            FROM messages
            WHERE status = 'unread'
        ")->fetchColumn();

    } catch (PDOException $e) {
        error_log('Sidebar unread messages error: ' . $e->getMessage());
    }
}

// =====================================================
// LOGOUT CSRF TOKEN
// =====================================================

if (empty($_SESSION['logout_csrf'])) {
    $_SESSION['logout_csrf'] = bin2hex(random_bytes(32));
}

// =====================================================
// OUTPUT ESCAPING
// =====================================================

if (!function_exists('sidebar_e')) {
    function sidebar_e($value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

?>

<!-- ADMIN SIDEBAR -->

<aside class="sidebar">

    <div class="sidebar-brand">
        <h2>Admin Panel</h2>
        <p>Portfolio Management</p>
    </div>

    <nav class="sidebar-nav">

        <a href="<?= $baseUrl ?>dashboard.php"
           class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <span>📊</span>
            Dashboard
        </a>

        <a href="<?= $baseUrl ?>projects/index.php"
           class="<?= $activePage === 'projects' ? 'active' : '' ?>">
            <span>💼</span>
            Projects
        </a>

        <a href="<?= $baseUrl ?>skills/index.php"
           class="<?= $activePage === 'skills' ? 'active' : '' ?>">
            <span>⚡</span>
            Skills
        </a>

        <a href="<?= $baseUrl ?>education/index.php"
           class="<?= $activePage === 'education' ? 'active' : '' ?>">
            <span>🎓</span>
            Education
        </a>

        <a href="<?= $baseUrl ?>experience/index.php"
           class="<?= $activePage === 'experience' ? 'active' : '' ?>">
            <span>💻</span>
            Experience
        </a>

        <a href="<?= $baseUrl ?>services/index.php"
           class="<?= $activePage === 'services' ? 'active' : '' ?>">
            <span>🛠️</span>
            Services
        </a>

        <a href="<?= $baseUrl ?>messages/index.php"
           class="<?= $activePage === 'messages' ? 'active' : '' ?>">
            <span>✉️</span>
            Messages

            <?php if ($unreadMessages > 0): ?>
                <span class="notification-count">
                    <?= $unreadMessages > 99 ? '99+' : $unreadMessages ?>
                </span>
            <?php endif; ?>
        </a>

        <a href="<?= $baseUrl ?>profile/index.php"
           class="<?= $activePage === 'profile' ? 'active' : '' ?>">
            <span>👤</span>
            Profile
        </a>

    </nav>

    <div class="sidebar-bottom">

        <a href="/Edmealem-Portfolio/"
           target="_blank"
           rel="noopener noreferrer"
           class="sidebar-nav-link">
            <span>🌐</span>
            View Website
        </a>

        <form action="<?= $baseUrl ?>logout.php"
              method="POST"
              class="logout-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= sidebar_e($_SESSION['logout_csrf']) ?>"
            >

            <button type="submit" class="logout-link">
                <span>🚪</span>
                Logout
            </button>

        </form>

    </div>

</aside>

<!-- MAIN CONTENT -->

<main class="main-content">

    <header class="topbar">

        <?php if ($activePage !== 'dashboard'): ?>

            <div class="topbar-title">
                <h1><?= sidebar_e($pageTitle) ?></h1>
                <p><?= sidebar_e($pageDescription) ?></p>
            </div>

        <?php endif; ?>

        <div class="admin-info">

            <div class="admin-avatar">👤</div>

            <span>
                <?= sidebar_e($adminUsername) ?>
            </span>

        </div>

    </header>

<!-- IMPORTANT:
     Do not close main here.
     footer.php closes main after page content.
-->
