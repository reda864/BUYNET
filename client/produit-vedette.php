<?php
require_once '../config/db.php';
// Fetch 4 random featured products
$query = "SELECT p.*, s.shop_name, c.name as category_name, 
          COALESCE(AVG(r.rating), 0) as avg_rating,
          (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image_url
          FROM products p
          LEFT JOIN sellers s ON p.seller_id = s.id
          LEFT JOIN categories c ON p.category_id = c.id
          LEFT JOIN reviews r ON p.id = r.product_id
          WHERE p.status = 'active'
          GROUP BY p.id
          ORDER BY RAND()
          LIMIT 4";

$stmt = $pdo->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<style>
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 24px;
    align-items: stretch;
    margin-bottom: 20px;
}
.product-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.07);
    display: flex;
    flex-direction: column;
    height: 100%;
    transition: transform 0.2s, box-shadow 0.2s;
    overflow: hidden;
    position: relative;
}
.product-card:hover {
    transform: translateY(-4px) scale(1.02);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.product-image {
    width: 100%;
    height: 200px;
    background: #f8f8f8;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.product-image img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    display: block;
}
.product-details {
    padding: 18px 16px 16px 16px;
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.product-name {
    font-size: 1.1rem;
    font-weight: 600;
    color: #232f3e;
    margin-bottom: 8px;
}
.product-price {
    color: #eab308;
    font-weight: bold;
    margin-bottom: 8px;
}
.seller-name, .category-tag {
    font-size: 0.95em;
    color: #6b7280;
    margin-bottom: 4px;
}
.rating {
    margin-bottom: 10px;
    color: #fbbf24;
}
.btn-container {
    margin-top: auto;
}
.btn.btn-detail {
    background: #ffd000;
    color: #232f3e;
    border-radius: 6px;
    font-weight: bold;
    text-decoration: none;
    padding: 8px 18px;
    display: inline-block;
    transition: background 0.2s;
    border: none;
}
.btn.btn-detail:hover {
    background: #fbbf24;
    color: #1e3a8a;
}
@media (max-width: 600px) {
    .products-grid {
        grid-template-columns: 1fr;
    }
    .product-image {
        height: 140px;
    }
}
</style>
<div class="container" style="margin-top: 40px;">
    <h2 style="text-align:center; font-weight:bold; margin-bottom:30px;">Produits en vedette</h2>
    <div class="products-grid">
        <?php foreach ($products as $product): ?>
            <?php
            $imageFile = isset($product['image_url']) ? trim($product['image_url']) : '';
            $imagePath = '../uploads/products/' . $imageFile;
            $absolutePath = realpath(__DIR__ . '/../uploads/products/' . $imageFile);
            $fileExists = $absolutePath && is_file($absolutePath);
            if (!$imageFile || !$fileExists) {
                $imagePath = '../assets/img/placeholder.jpg';
            }
            ?>
            <div class="product-card">
                <div class="product-image">
                    <img src="<?= htmlspecialchars($imagePath) ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy">
                </div>
                <div class="product-details">
                    <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                    <div class="product-price"><?= number_format($product['price'], 2, ',', ' ') ?> DH</div>
                    <?php if (isset($product['shop_name'])): ?>
                        <div class="seller-name">Vendeur: <?= htmlspecialchars($product['shop_name']) ?></div>
                    <?php endif; ?>
                    <?php if (isset($product['category_name'])): ?>
                        <div class="category-tag"><?= htmlspecialchars($product['category_name']) ?></div>
                    <?php endif; ?>
                    <div class="rating">
                        <?php 
                        if (isset($product['avg_rating']) && is_numeric($product['avg_rating'])) {
                            for ($i = 0; $i < floor($product['avg_rating']); $i++) {
                                echo '<i class="fas fa-star"></i>';
                            }
                            if ($product['avg_rating'] - floor($product['avg_rating']) >= 0.5) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            }
                            echo ' <span>(' . $product['avg_rating'] . ')</span>';
                        } else {
                            echo '<span>Non évalué</span>';
                        }
                        ?>
                    </div>
                    <div class="btn-container">
                        <a href="product-detail.php?id=<?= $product['id'] ?>" class="btn btn-detail">
                            <i class="fas fa-eye"></i> Voir details
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div style="text-align:center; margin-top: 20px;">
        <a href="products.php#products-section" class="btn btn-primary" style="padding: 10px 24px; background: #ffd000; color: #232f3e; border-radius: 6px; font-weight: bold; text-decoration: none;">
            Voir plus
        </a>
    </div>
</div> 