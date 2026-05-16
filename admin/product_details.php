<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch product with seller and category info
$stmt = $pdo->prepare("SELECT p.*, CONCAT(s.first_name, ' ', s.last_name) as seller_name, c.name as category_name FROM products p LEFT JOIN sellers s ON p.seller_id = s.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: products.php');
    exit();
}

// Fetch all images for this product
$stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ?");
$stmt->execute([$product_id]);
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 's.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Détails du Produit</h1>
    <div class="btn-group">
        <a href="products.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour aux Produits
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <h5>Images du Produit</h5>
                    <?php if ($images): ?>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <?php foreach ($images as $index => $img): ?>
                                <img src="../uploads/products/<?= htmlspecialchars($img['image_url']) ?>" 
                                     alt="Image du produit" 
                                     class="img-thumbnail" 
                                     style="width:90px;height:90px;object-fit:cover;"
                                     data-bs-toggle="modal" 
                                     data-bs-target="#imageModal"
                                     data-image-index="<?= $index ?>"
                                     data-image-src="../uploads/products/<?= htmlspecialchars($img['image_url']) ?>">
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="bg-light d-flex align-items-center justify-content-center" style="width:90px;height:90px;">
                            <i class="fas fa-image text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-8">
                <h4><?= htmlspecialchars($product['name']) ?></h4>
                <table class="table">
                    <tr>
                        <th>Catégorie</th>
                        <td><?= htmlspecialchars($product['category_name'] ?? 'Non catégorisé') ?></td>
                    </tr>
                    <tr>
                        <th>Vendeur</th>
                        <td><?= htmlspecialchars($product['seller_name'] ?? 'Inconnu') ?></td>
                    </tr>
                    <tr>
                        <th>Prix</th>
                        <td><?= number_format($product['price'], 2) ?> DH</td>
                    </tr>
                    <tr>
                        <th>Stock</th>
                        <td><?= $product['stock'] ?></td>
                    </tr>
                    <tr>
                        <th>Statut</th>
                        <td>
                            <span class="badge bg-<?= 
                                $product['status'] == 'approved' ? 'success' : 
                                ($product['status'] == 'rejected' ? 'danger' : 'warning') 
                            ?>">
                                <?= ucfirst($product['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Date de création</th>
                        <td><?= date('d/m/Y', strtotime($product['created_at'])) ?></td>
                    </tr>
                </table>
            </div>
        </div>
        <div class="mt-4">
            <h5>Description</h5>
            <div class="border rounded p-3 bg-light">
                <?= nl2br(htmlspecialchars($product['description'])) ?>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center">
                <img src="" class="img-fluid" id="modalImage">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    
    modal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const imageSrc = button.getAttribute('data-image-src');
        modalImage.src = imageSrc;
    });
});
</script>

