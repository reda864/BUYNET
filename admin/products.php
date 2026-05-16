<?php
session_start();
require_once '../config/db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// Handle product status update
if (isset($_POST['action']) && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    $action = $_POST['action'];
    
    if ($action == 'approve') {
        $stmt = $pdo->prepare("UPDATE products SET status = 'active' WHERE id = ?");
    } elseif ($action == 'reject') {
        $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id = ?");
    } elseif ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    }
    
    $stmt->execute([$product_id]);
    header('Location: products.php');
    exit();
}

// Get all products with seller and category information
$products = $pdo->query("
    SELECT p.*, 
           CONCAT(s.first_name, ' ', s.last_name) as seller_name, 
           c.name as category_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
    FROM products p 
    LEFT JOIN sellers s ON p.seller_id = s.id 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC
")->fetchAll();

include 's.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Gestion des Produits</h1>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Vendeur</th>
                        <th>Prix</th>
                        <th>Stock</th>
                        <th>Statut</th>
                        <th>Date de création</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <?php if ($product['primary_image']): ?>
                            <img src="../uploads/products/<?= htmlspecialchars($product['primary_image']) ?>" 
                                 alt="<?= htmlspecialchars($product['name']) ?>" 
                                 class="product-image" style="width:50px;height:50px;object-fit:cover;border-radius:5px;">
                            <?php else: ?>
                            <div class="product-image bg-light d-flex align-items-center justify-content-center" style="width:50px;height:50px;border-radius:5px;">
                                <i class="fas fa-image text-muted"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td><?= htmlspecialchars($product['category_name'] ?? 'Non catégorisé') ?></td>
                        <td><?= htmlspecialchars($product['seller_name'] ?? 'Inconnu') ?></td>
                        <td><?= number_format($product['price'], 2) ?> DH</td>
                        <td><?= $product['stock'] ?></td>
                        <td>
                            <span class="badge bg-<?= 
                                $product['status'] == 'active' ? 'success' : 
                                ($product['status'] == 'pending' ? 'warning' : 'danger') 
                            ?>">
                                <?= ucfirst($product['status']) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y', strtotime($product['created_at'])) ?></td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="product_details.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit_product.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($product['status'] == 'pending' || $product['status'] == 'inactive'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                                <?php elseif ($product['status'] == 'active'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-sm btn-warning">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">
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