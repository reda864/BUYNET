<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

// Handle review actions
if (isset($_POST['action']) && isset($_POST['review_id'])) {
    $review_id = $_POST['review_id'];
    $action = $_POST['action'];
    
    if ($action == 'approve') {
        $stmt = $pdo->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?");
    } elseif ($action == 'reject') {
        $stmt = $pdo->prepare("UPDATE reviews SET status = 'rejected' WHERE id = ?");
    } elseif ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    }
    
    $stmt->execute([$review_id]);
    header('Location: reviews.php');
    exit();
}

// Get all reviews with user and product information
$reviews = $pdo->query("
    SELECT r.*, CONCAT(c.first_name, ' ', c.last_name) as client_name, p.name as product_name 
    FROM reviews r 
    JOIN clients c ON r.client_id = c.id 
    JOIN products p ON r.product_id = p.id 
    ORDER BY r.created_at DESC
")->fetchAll();

include 's.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Gestion des Avis</h1>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produit</th>
                        <th>Client</th>
                        <th>Note</th>
                        <th>Commentaire</th>
                        <th>Date de création</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td><?= $review['id'] ?></td>
                        <td><?= htmlspecialchars($review['product_name']) ?></td>
                        <td><?= htmlspecialchars($review['client_name']) ?></td>
                        <td>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?= $i <= $review['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                            <?php endfor; ?>
                        </td>
                        <td><?= htmlspecialchars($review['comment']) ?></td>
                        
                        <td><?= date('d/m/Y', strtotime($review['created_at'])) ?></td>
                        <td>
                            <div class="btn-group" role="group">
                               
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet avis ?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div> 