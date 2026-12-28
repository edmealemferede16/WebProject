
<?php

// =====================================================
// 1. AUTHENTICATION AND DATABASE
// =====================================================

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

// =====================================================
// 2. PAGE INFORMATION
// =====================================================

$pageTitle = 'Dashboard';
$pageDescription = 'Manage your professional portfolio website.';
$activePage = 'dashboard';

$adminName = $_SESSION['admin_username']
    ?? $_SESSION['username']
    ?? 'Administrator';

// =====================================================
// 3. HTML ESCAPE FUNCTION
// =====================================================

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// =====================================================
// 4. DATABASE STATISTICS
// =====================================================

function getCount(PDO $pdo, string $table): int
{
    $allowedTables = [
        'projects',
        'skills',
        'education',
        'experience',
        'services',
        'messages'
    ];

    if (!in_array($table, $allowedTables, true)) {
        return 0;
    }

    try {
        $stmt = $pdo->query(
            "SELECT COUNT(*) FROM `$table`"
        );

        return (int) $stmt->fetchColumn();

    } catch (PDOException $e) {

        error_log(
            "Dashboard count error ($table): " . $e->getMessage()
        );

        return 0;
    }
}

$projectsCount = getCount($pdo, 'projects');
$skillsCount = getCount($pdo, 'skills');
$educationCount = getCount($pdo, 'education');
$experienceCount = getCount($pdo, 'experience');
$servicesCount = getCount($pdo, 'services');
$messagesCount = getCount($pdo, 'messages');

// =====================================================
// 5. UNREAD MESSAGES
// =====================================================

try {

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status = 'unread'
    ");

    $unreadMessages = (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    error_log(
        'Unread message count error: ' . $e->getMessage()
    );

    $unreadMessages = 0;
}

// =====================================================
// 6. RECENT MESSAGES
// =====================================================

try {

    $stmt = $pdo->query("
        SELECT
            id,
            sender_name,
            email,
            subject,
            status,
            created_at
        FROM messages
        ORDER BY created_at DESC, id DESC
        LIMIT 5
    ");

    $recentMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log(
        'Recent messages error: ' . $e->getMessage()
    );

    $recentMessages = [];
}

// =====================================================
// 7. SHARED HEADER AND SIDEBAR
// =====================================================

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

?>

<!-- =====================================================
     DASHBOARD CONTENT
===================================================== -->

<div class="dashboard-content">

    <!-- WELCOME SECTION -->

    <section class="welcome-section">

        <div class="welcome-text">

            <span class="welcome-label">
                ADMINISTRATION
            </span>

            <h2>
                Welcome back, <?= e($adminName) ?>!
            </h2>

            <p>
                Here is an overview of your portfolio website.
                Manage your projects, skills, experience,
                services, and contact messages.
            </p>

        </div>

        <a
            href="../index.php"
            target="_blank"
            rel="noopener noreferrer"
            class="view-site-btn"
        >
            🌐 View Public Website
            <span>↗</span>
        </a>

    </section>


    <!-- =================================================
         WEBSITE STATISTICS
    ================================================== -->

    <section class="dashboard-section">

        <div class="dashboard-section-heading">

            <div>
                <h2>Website Statistics</h2>

                <p>
                    Overview of your portfolio content.
                </p>
            </div>

        </div>


        <div class="stats-grid">

            <!-- PROJECTS -->

            <div class="stat-card">

                <div class="stat-icon blue">
                    💼
                </div>

                <div class="stat-content">

                    <p>Total Projects</p>

                    <h2><?= $projectsCount ?></h2>

                    <a href="projects/index.php">
                        Manage Projects →
                    </a>

                </div>

            </div>


            <!-- SKILLS -->

            <div class="stat-card">

                <div class="stat-icon purple">
                    ⚡
                </div>

                <div class="stat-content">

                    <p>Total Skills</p>

                    <h2><?= $skillsCount ?></h2>

                    <a href="skills/index.php">
                        Manage Skills →
                    </a>

                </div>

            </div>


            <!-- EDUCATION -->

            <div class="stat-card">

                <div class="stat-icon green">
                    🎓
                </div>

                <div class="stat-content">

                    <p>Education Records</p>

                    <h2><?= $educationCount ?></h2>

                    <a href="education/index.php">
                        Manage Education →
                    </a>

                </div>

            </div>


            <!-- EXPERIENCE -->

            <div class="stat-card">

                <div class="stat-icon orange">
                    💻
                </div>

                <div class="stat-content">

                    <p>Work Experience</p>

                    <h2><?= $experienceCount ?></h2>

                    <a href="experience/index.php">
                        Manage Experience →
                    </a>

                </div>

            </div>


            <!-- SERVICES -->

            <div class="stat-card">

                <div class="stat-icon pink">
                    🛠️
                </div>

                <div class="stat-content">

                    <p>Professional Services</p>

                    <h2><?= $servicesCount ?></h2>

                    <a href="services/index.php">
                        Manage Services →
                    </a>

                </div>

            </div>


            <!-- TOTAL MESSAGES -->

            <div class="stat-card">

                <div class="stat-icon cyan">
                    ✉️
                </div>

                <div class="stat-content">

                    <p>Total Messages</p>

                    <h2><?= $messagesCount ?></h2>

                    <a href="messages/index.php">
                        View Messages →
                    </a>

                </div>

            </div>


            <!-- UNREAD MESSAGES -->

            <div class="stat-card unread-card">

                <div class="stat-icon red">
                    📩
                </div>

                <div class="stat-content">

                    <p>Unread Messages</p>

                    <h2><?= $unreadMessages ?></h2>

                    <a href="messages/index.php">
                        Read Messages →
                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- =================================================
         QUICK ACTIONS
    ================================================== -->

    <section class="dashboard-section">

        <div class="dashboard-section-heading">

            <div>
                <h2>Quick Actions</h2>

                <p>
                    Quickly manage your portfolio content.
                </p>
            </div>

        </div>


        <div class="quick-actions">

            <a href="projects/add.php" class="action-card">

                <span class="action-icon">➕</span>

                <div>
                    <h3>Add New Project</h3>
                    <p>Add a project to your portfolio.</p>
                </div>

                <span class="action-arrow">→</span>

            </a>


            <a href="skills/add.php" class="action-card">

                <span class="action-icon">⚡</span>

                <div>
                    <h3>Add New Skill</h3>
                    <p>Update your technical skills.</p>
                </div>

                <span class="action-arrow">→</span>

            </a>


            <a href="education/add.php" class="action-card">

                <span class="action-icon">🎓</span>

                <div>
                    <h3>Add Education</h3>
                    <p>Update your academic background.</p>
                </div>

                <span class="action-arrow">→</span>

            </a>


            <a href="experience/add.php" class="action-card">

                <span class="action-icon">💼</span>

                <div>
                    <h3>Add Experience</h3>
                    <p>Record professional experience.</p>
                </div>

                <span class="action-arrow">→</span>

            </a>


            <a href="services/add.php" class="action-card">

                <span class="action-icon">🛠️</span>

                <div>
                    <h3>Add Service</h3>
                    <p>Publish a professional service.</p>
                </div>

                <span class="action-arrow">→</span>

            </a>


            <a href="profile/index.php" class="action-card">

                <span class="action-icon">👤</span>

                <div>
                    <h3>Update Profile</h3>
                    <p>Update your personal information.</p>
                </div>

                <span class="action-arrow">→</span>

            </a>

        </div>

    </section>


    <!-- =================================================
         RECENT MESSAGES
    ================================================== -->

    <section class="dashboard-section recent-messages-section">

        <div class="section-heading">

            <div>
                <h2>Recent Messages</h2>

                <p>
                    Latest messages received from visitors.
                </p>
            </div>

            <a href="messages/index.php">
                View All Messages →
            </a>

        </div>


        <div class="table-container dashboard-table-container">

            <table>

                <thead>

                    <tr>
                        <th>Sender</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if (!empty($recentMessages)): ?>

                        <?php foreach ($recentMessages as $message): ?>

                            <?php

                            $isUnread = $message['status'] === 'unread';

                            $messageDate = !empty($message['created_at'])
                                ? strtotime($message['created_at'])
                                : false;

                            ?>

                            <tr class="<?= $isUnread ? 'dashboard-unread-row' : '' ?>">

                                <td>
                                    <strong>
                                        <?= e($message['sender_name']) ?>
                                    </strong>
                                </td>


                                <td>
                                    <a href="mailto:<?= e($message['email']) ?>">
                                        <?= e($message['email']) ?>
                                    </a>
                                </td>


                                <td>
                                    <?= e($message['subject'] ?: 'No Subject') ?>
                                </td>


                                <td>

                                    <span class="status-badge <?= $isUnread ? 'unread' : 'read' ?>">
                                        <?= $isUnread ? 'Unread' : 'Read' ?>
                                    </span>

                                </td>


                                <td>

                                    <?= $messageDate
                                        ? e(date('M d, Y', $messageDate))
                                        : 'Unknown Date'
                                    ?>

                                </td>


                                <td>

                                    <a
                                        href="messages/view.php?id=<?= (int) $message['id'] ?>"
                                        class="view-message-btn"
                                    >
                                        View
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" class="empty-message">

                                <div>
                                    📭
                                </div>

                                <strong>No Messages Yet</strong>

                                <p>
                                    New contact messages will appear here.
                                </p>

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<?php

// =====================================================
// 8. SHARED FOOTER
// =====================================================

require_once __DIR__ . '/includes/footer.php';

?>
