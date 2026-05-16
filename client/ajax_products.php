<?php
require_once '../config/db.php';

// Get filters from GET or POST
$filters = [];
if (isset($_REQUEST['search'])) {
    $filters['search'] = $_REQUEST['search'];
}
if (isset($_REQUEST['category_id'])) {
    $filters['category_id'] = $_REQUEST['category_id'];
}
if (isset($_REQUEST['min_price'])) {
    $filters['min_price'] = $_REQUEST['min_price'];
}
if (isset($_REQUEST['max_price'])) {
    $filters['max_price'] = $_REQUEST['max_price'];
}
$sort = $_REQUEST['sort'] ?? 'newest';
$page = isset($_REQUEST['p']) && is_numeric($_REQUEST['p']) ? (int)$_REQUEST['p'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
function formatPrice($price) {
    return number_format($price, 2, ',', ' ') . ' DH';
}

// Fetch products (reuse logic from products.php)
$sql = "
    SELECT 
        p.*, 
        c.name AS category_name,
        c.parent_id,
        (SELECT name FROM categories WHERE id = c.parent_id) AS parent_category_name,
        s.first_name AS seller_name, 
        s.shop_name,
        (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
        pi.image_url AS image_url
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN sellers s ON p.seller_id = s.id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
    WHERE p.status = 'active'";
$params = [];
if (!empty($filters['search'])) {
    $sql .= " AND (p.name LIKE :search OR p.description LIKE :search)";
    $params[':search'] = '%' . $filters['search'] . '%';
}
if (!empty($filters['category_id'])) {
    $sql .= " AND (p.category_id = :category_id OR c.parent_id = :category_id)";
    $params[':category_id'] = $filters['category_id'];
}
if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
    $sql .= " AND p.price >= :min_price";
    $params[':min_price'] = $filters['min_price'];
}
if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
    $sql .= " AND p.price <= :max_price";
    $params[':max_price'] = $filters['max_price'];
}
switch ($sort) {
    case 'price_low':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY p.name ASC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY p.name DESC";
        break;
    case 'rating':
        $sql .= " ORDER BY avg_rating DESC, p.created_at DESC";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY p.created_at DESC";
}
$sql .= " LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output only the product grid HTML
if (count($products) > 0) {
    echo '<div class="products-grid">';
    foreach($products as $product) {
        $rating = is_numeric($product['avg_rating']) ? $product['avg_rating'] . '/5' : "Non évalué";
        $imageFile = isset($product['image_url']) ? $product['image_url'] : '';
        $imagePath = '../uploads/products/' . e($imageFile);
        if (empty($imageFile) || !file_exists($imagePath)) {
            $imagePath = '../assets/img/placeholder.jpg';
        }
        echo '<div class="product-card">';
        echo '<div class="product-image"><img src="' . $imagePath . '" alt="' . e($product['name']) . '" loading="lazy"></div>';
        echo '<div class="product-details">';
        echo '<h3 class="product-name">' . e($product['name']) . '</h3>';
        echo '<div class="product-price">' . formatPrice($product['price']) . '</div>';
        echo '<div class="seller-name">Vendeur: ' . e($product['shop_name']) . '</div>';
        echo '<div class="category-tag">' . e($product['category_name']) . '</div>';
        echo '<div class="rating">';
        if (is_numeric($product['avg_rating'])) {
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
        echo '</div>';
        echo '<div class="btn-container">';
        echo '<button class="btn btn-cart add-to-cart" data-product-id="' . $product['id'] . '"><i class="fas fa-cart-plus"></i> Ajouter</button>';
        echo '<button class="btn btn-wishlist add-to-wishlist" data-product-id="' . $product['id'] . '"><i class="fas fa-heart"></i></button>';
        echo '<a href="product-detail.php?id=' . $product['id'] . '" class="btn btn-detail"><i class="fas fa-eye"></i> Voir plus</a>';
        echo '</div>';
        echo '</div></div>';
    }
    echo '</div>';
} else {
    echo '<div class="no-products">Aucun produit trouvé.</div>';
} 