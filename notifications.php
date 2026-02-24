<?php
include_once('includes/db_config.php');
include_once('includes/header.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login");
    exit();
}
$user_id = $_SESSION['user_id'];

// Mark all notifications as read when the user visits this page
$mark_read_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$mark_read_stmt->bind_param("i", $user_id);
$mark_read_stmt->execute();

// Fetch all notifications for the user
$notifications_stmt = $conn->prepare("SELECT id, message, created_at, is_read FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$notifications_stmt->bind_param("i", $user_id);
$notifications_stmt->execute();
$notifications_result = $notifications_stmt->get_result();
?>
<main>
    <section class="page-header"><div class="container"><h1>আমার নোটিফিকেশন</h1></div></section>
    <div class="notifications-container">
        <?php if ($notifications_result && $notifications_result->num_rows > 0): ?>
            <?php while($notif = $notifications_result->fetch_assoc()): ?>
                <div class="notification-item">
                    <p><?= htmlspecialchars($notif['message']) ?></p>
                    <small><?= date("d M, Y, h:i A", strtotime($notif['created_at'])) ?></small>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center;">আপনার কোনো নোটিফিকেশন নেই।</p>
        <?php endif; ?>
    </div>
</main>
<?php include_once('includes/footer.php'); ?>
