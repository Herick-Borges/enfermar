<?php
$pageTitle = "Minhas Notificações";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/system_helper.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Handle "Mark as Read"
if (isset($_POST['mark_read'])) {
    markNotificationRead($_POST['notif_id']);
}

// Fetch Notifications
$stmt = $pdo->prepare("SELECT * FROM tbNotification WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();
?>

<main>
    <div class="container">
        <div class="page-header">
            <h1>Notificações</h1>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <p>Nenhuma notificação encontrada.</p>
            </div>
        <?php else: ?>
            <div class="notification-list">
                <?php foreach ($notifications as $n): ?>
                    <div class="card notification-card <?php echo $n['status']; ?>">
                        <div class="icon">
                            <?php 
                            switch($n['notification_type']) {
                                case 'medication_reminder': echo '💊'; break;
                                case 'appointment_reminder': echo '📅'; break;
                                case 'record_update': echo '📋'; break;
                                default: echo 'bell';
                            }
                            ?>
                        </div>
                        <div class="content">
                            <h3><?php echo htmlspecialchars($n['title']); ?></h3>
                            <p><?php echo htmlspecialchars($n['message']); ?></p>
                            <small><?php echo date('d/m/Y H:i', strtotime($n['created_at'])); ?></small>
                        </div>
                        <div class="actions">
                            <?php if ($n['status'] === 'pending'): ?>
                                <form method="POST">
                                    <input type="hidden" name="notif_id" value="<?php echo $n['id']; ?>">
                                    <button type="submit" name="mark_read" class="btn btn-sm btn-outline">Marcar como lida</button>
                                </form>
                            <?php else: ?>
                                <span class="read-badge">Lida</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<style>
    .notification-list { display: flex; flex-direction: column; gap: 10px; }
    .notification-card { display: flex; align-items: flex-start; gap: 15px; padding: 15px; }
    .notification-card.pending { border-left: 4px solid var(--primary-color); background: #f9f9f9; }
    .notification-card.read { opacity: 0.7; }
    
    .icon { font-size: 1.5rem; }
    .content { flex: 1; }
    .content h3 { margin: 0 0 5px 0; font-size: 1rem; }
    .content p { margin: 0 0 5px 0; font-size: 0.9rem; color: #555; }
    .content small { color: #999; font-size: 0.8rem; }
    
    .read-badge { font-size: 0.8rem; color: #999; }
    .btn-sm { padding: 2px 8px; font-size: 0.8rem; }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
