
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// HELPER FUNCTION
// =====================================================

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// =====================================================
// PAGE SETTINGS
// =====================================================

$pageTitle = 'Manage Messages';
$pageDescription = 'View and manage messages sent through your portfolio.';
$activePage = 'messages';

// =====================================================
// CSRF TOKEN
// =====================================================

if (empty($_SESSION['messages_csrf'])) {
    $_SESSION['messages_csrf'] = bin2hex(random_bytes(32));
}

// =====================================================
// MESSAGE STATISTICS
// =====================================================

$totalMessages = 0;
$unreadMessages = 0;
$readMessages = 0;

try {
    $totalMessages = (int) $pdo->query("
        SELECT COUNT(*) FROM messages
    ")->fetchColumn();

    $unreadMessages = (int) $pdo->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status = 'unread'
    ")->fetchColumn();

    $readMessages = (int) $pdo->query("
        SELECT COUNT(*)
        FROM messages
        WHERE status = 'read'
    ")->fetchColumn();

    // =================================================
    // FETCH ALL MESSAGES
    // =================================================

    $stmt = $pdo->query("
        SELECT
            id,
            sender_name,
            email,
            subject,
            message,
            status,
            created_at
        FROM messages
        ORDER BY
            CASE WHEN status = 'unread' THEN 0 ELSE 1 END,
            created_at DESC
    ");

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Messages index error: ' . $e->getMessage());

    $messages = [];
    $errorMessage = 'Unable to load messages. Please try again.';
}

// =====================================================
// NOTIFICATIONS
// =====================================================

$successMessages = [
    'deleted' => 'Message deleted successfully.',
    'updated' => 'Message status updated successfully.'
];

$errorMessages = [
    'invalid' => 'Invalid request or security token.',
    'notfound' => 'The requested message was not found.',
    'delete_failed' => 'Unable to delete the message.',
    'update_failed' => 'Unable to update the message status.'
];

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<section class="content-section">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div>
            <h2>Contact Messages</h2>
            <p>Manage messages received from your portfolio website.</p>
        </div>

    </div>


    <!-- SUCCESS NOTIFICATION -->

    <?php if (isset($successMessages[$success])): ?>

        <div class="alert alert-success">
            <?= e($successMessages[$success]) ?>
        </div>

    <?php endif; ?>


    <!-- ERROR NOTIFICATION -->

    <?php if (isset($errorMessages[$error])): ?>

        <div class="alert alert-error">
            <?= e($errorMessages[$error]) ?>
        </div>

    <?php endif; ?>


    <?php if (!empty($errorMessage)): ?>

        <div class="alert alert-error">
            <?= e($errorMessage) ?>
        </div>

    <?php endif; ?>


    <!-- MESSAGE STATISTICS -->

    <div class="message-stats">

        <div class="message-stat-card">

            <div class="message-stat-icon">
                📩
            </div>

            <div>
                <p>Total Messages</p>
                <h3><?= $totalMessages ?></h3>
            </div>

        </div>


        <div class="message-stat-card">

            <div class="message-stat-icon unread-icon">
                📬
            </div>

            <div>
                <p>Unread Messages</p>
                <h3><?= $unreadMessages ?></h3>
            </div>

        </div>


        <div class="message-stat-card">

            <div class="message-stat-icon read-icon">
                ✅
            </div>

            <div>
                <p>Read Messages</p>
                <h3><?= $readMessages ?></h3>
            </div>

        </div>

    </div>


    <!-- MESSAGE TABLE -->

    <div class="messages-table-header">

        <div>
            <h2>All Messages</h2>
            <p>Messages submitted through your contact form.</p>
        </div>

        <span class="message-total">
            <?= $totalMessages ?> messages
        </span>

    </div>


    <div class="table-container">

        <?php if (!empty($messages)): ?>

            <table>

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Sender</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($messages as $index => $message): ?>

                        <tr class="<?= $message['status'] === 'unread' ? 'unread-message' : '' ?>">

                            <td>
                                <?= $index + 1 ?>
                            </td>

                            <td>
                                <strong>
                                    <?= e($message['sender_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($message['email']) ?>
                            </td>

                            <td>
                                <?= e($message['subject'] ?: 'No subject') ?>
                            </td>

                            <td>
                                <?php
                                $timestamp = strtotime($message['created_at']);
                                echo $timestamp
                                    ? e(date('M d, Y', $timestamp))
                                    : 'Unknown date';
                                ?>
                            </td>

                            <td>

                                <?php if ($message['status'] === 'unread'): ?>

                                    <span class="message-status unread-status">
                                        Unread
                                    </span>

                                <?php else: ?>

                                    <span class="message-status read-status">
                                        Read
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <div class="action-links">

                                    <a
                                        href="view.php?id=<?= (int) $message['id'] ?>"
                                        class="btn-view"
                                    >
                                        View
                                    </a>


                                    <form
                                        action="delete.php"
                                        method="POST"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this message?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $message['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['messages_csrf']) ?>"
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

                <div class="empty-state-icon">
                    📭
                </div>

                <h3>No Messages Found</h3>

                <p>
                    You have not received any messages yet.
                    Messages submitted through your portfolio
                    contact form will appear here.
                </p>

            </div>

        <?php endif; ?>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
