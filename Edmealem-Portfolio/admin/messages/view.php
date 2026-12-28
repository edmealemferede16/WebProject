
<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/database.php';

// =====================================================
// 1. HELPER FUNCTION
// =====================================================

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// =====================================================
// 2. PAGE SETTINGS
// =====================================================

$pageTitle = 'Message Details';
$pageDescription = 'View and manage an individual contact message.';
$activePage = 'messages';

// =====================================================
// 3. CSRF TOKEN
// =====================================================

if (empty($_SESSION['messages_csrf'])) {
    $_SESSION['messages_csrf'] = bin2hex(random_bytes(32));
}

// =====================================================
// 4. VALIDATE MESSAGE ID
// =====================================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php?error=invalid');
    exit;
}

// =====================================================
// 5. FETCH MESSAGE
// =====================================================

$stmt = $pdo->prepare("
    SELECT *
    FROM messages
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$message = $stmt->fetch();

if (!$message) {
    header('Location: index.php?error=notfound');
    exit;
}

// =====================================================
// 6. AUTOMATICALLY MARK MESSAGE AS READ
// =====================================================

if ($message['status'] === 'unread') {

    $update = $pdo->prepare("
        UPDATE messages
        SET status = 'read'
        WHERE id = ?
          AND status = 'unread'
    ");

    $update->execute([$id]);

    $message['status'] = 'read';
}

// =====================================================
// 7. MESSAGE INFORMATION
// =====================================================

$isRead = $message['status'] === 'read';

$replySubject = 'Re: ' . ($message['subject'] ?: 'Your message');

$replyUrl = 'mailto:' . $message['email']
    . '?subject=' . rawurlencode($replySubject);

// Check whether the status was successfully updated.
$statusUpdated = (
    isset($_GET['success']) &&
    $_GET['success'] === 'status_updated'
);

// =====================================================
// 8. SHARED ADMIN LAYOUT
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<section class="content-section">

    <!-- PAGE HEADER -->

    <div class="page-header">

        <div>
            <h2>Message Details</h2>

            <p>
                Read and manage the selected contact message.
            </p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Back to Messages
        </a>

    </div>

    <!-- MESSAGE CARD -->

    <div class="message-details-container">

        <div class="message-details-card">

            <!-- STATUS UPDATE SUCCESS ALERT -->

            <?php if ($statusUpdated): ?>
                <div class="alert alert-success">
                    Message status updated successfully.
                </div>
            <?php endif; ?>

            <!-- MESSAGE HEADER -->

            <div class="message-details-header">

                <div>
                    <h2>
                        <?= e($message['subject'] ?: 'No Subject') ?>
                    </h2>

                    <p>
                        Received on <?= e($message['created_at']) ?>
                    </p>
                </div>

                <div>

                    <?php if ($isRead): ?>

                        <span class="message-status read-status">
                            Read
                        </span>

                    <?php else: ?>

                        <span class="message-status unread-status">
                            Unread
                        </span>

                    <?php endif; ?>

                </div>

            </div>

            <!-- SENDER INFORMATION -->

            <div class="message-sender-information">

                <div class="message-info-row">

                    <strong>Sender</strong>

                    <span>
                        <?= e($message['sender_name']) ?>
                    </span>

                </div>

                <div class="message-info-row">

                    <strong>Email Address</strong>

                    <span>
                        <a href="mailto:<?= e($message['email']) ?>">
                            <?= e($message['email']) ?>
                        </a>
                    </span>

                </div>

                <div class="message-info-row">

                    <strong>Date Received</strong>

                    <span>
                        <?= e($message['created_at']) ?>
                    </span>

                </div>

                <div class="message-info-row">

                    <strong>Message ID</strong>

                    <span>
                        #<?= (int)$message['id'] ?>
                    </span>

                </div>

            </div>

            <!-- MESSAGE CONTENT -->

            <div class="message-content-section">

                <h3>Message Content</h3>

                <div class="message-body">
                    <?= nl2br(e($message['message'])) ?>
                </div>

            </div>

            <!-- MESSAGE ACTIONS -->

            <div class="message-details-actions">

                <!-- REPLY -->

                <a
                    href="<?= e($replyUrl) ?>"
                    class="btn btn-primary"
                >
                    Reply by Email
                </a>

                <!-- UPDATE STATUS -->

                <form
                    action="update-status.php"
                    method="POST"
                >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$message['id'] ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['messages_csrf']) ?>"
                    >

                    <input
                        type="hidden"
                        name="status"
                        value="<?= $isRead ? 'unread' : 'read' ?>"
                    >

                    <button
                        type="submit"
                        class="btn btn-warning"
                    >
                        Mark as <?= $isRead ? 'Unread' : 'Read' ?>
                    </button>

                </form>

                <!-- DELETE MESSAGE -->

                <form
                    action="delete.php"
                    method="POST"
                    onsubmit="return confirm('Are you sure you want to permanently delete this message?');"
                >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$message['id'] ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['messages_csrf']) ?>"
                    >

                    <button
                        type="submit"
                        class="btn btn-danger"
                    >
                        Delete Message
                    </button>

                </form>

            </div>

        </div>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
