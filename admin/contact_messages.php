<?php
require_once '../config/db.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle message status update
if (isset($_POST['mark_read']) && isset($_POST['message_id'])) {
    $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
    $stmt->execute([$_POST['message_id']]);
    header('Location: contact_messages.php');
    exit();
}

// Get all messages
$stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Include sidebar
require_once 's.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Messages de Contact</h1>
        <div class="d-flex gap-2">
            <span class="badge bg-primary p-2">
                <i class="fas fa-envelope"></i> Total: <?php echo count($messages); ?>
            </span>
            <?php
            $stmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");
            $unread_count = $stmt->fetchColumn();
            if ($unread_count > 0): ?>
                <span class="badge bg-danger p-2">
                    <i class="fas fa-envelope-open"></i> Non lus: <?php echo $unread_count; ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($messages)): ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">Aucun message de contact pour le moment</h5>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($messages as $message): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 <?php echo $message['status'] === 'unread' ? 'border-primary' : ''; ?>">
                        <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="card-title mb-0"><?php echo htmlspecialchars($message['subject']); ?></h5>
                                <small class="text-muted">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($message['name']); ?>
                                </small>
                            </div>
                            <span class="badge <?php echo $message['status'] === 'unread' ? 'bg-primary' : 'bg-success'; ?>">
                                <?php echo $message['status'] === 'unread' ? 'Non lu' : 'Lu'; ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <small class="text-muted">
                                    <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($message['email']); ?>
                                </small>
                                <small class="text-muted">
                                    <i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                        <?php if ($message['status'] === 'unread'): ?>
                            <div class="card-footer bg-transparent">
                                <form method="POST" class="d-grid">
                                    <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                    <button type="submit" name="mark_read" class="btn btn-primary btn-sm">
                                        <i class="fas fa-check"></i> Marquer comme lu
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
// Close the main-content div from s.php
echo '</div></body></html>';
?> 