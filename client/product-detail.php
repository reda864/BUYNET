<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include the database connection file and instantiate DB
require_once '../config/db.php';


// Function to escape output (prevents XSS)
function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Helper function to format price
function formatPrice($price) {
    return number_format($price, 2, ',', ' ') . ' DH';
}

// Check if a product ID is provided in the URL
if (isset($_GET['id'])) {
    $productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if ($productId === false || $productId <= 0) {
        header("Location: products.php");
        exit();
    }

    try {
        // Fetch product details
        $stmt = $pdo->prepare("
            SELECT p.*, c.name as category_name, s.first_name as seller_name, s.shop_name, s.email as seller_email
            FROM products p 
            JOIN categories c ON p.category_id = c.id
            JOIN sellers s ON p.seller_id = s.id
            WHERE p.id = ?
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo "<div style='color:red;text-align:center;margin:40px;font-size:1.3rem;'>Produit introuvable ou supprimé.</div>";
            exit();
        }

        // Check if product is in wishlist
        $inWishlist = false;
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlists WHERE client_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $productId]);
            $inWishlist = $stmt->fetchColumn() > 0;
        }

        // Check if product is in cart
        $inCart = false;
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM carts WHERE client_id = ? AND product_id = ?");
            $stmt->execute([$_SESSION['user_id'], $productId]);
            $inCart = $stmt->fetchColumn() > 0;
        }

        // Fetch all images for this product, including the main one
        try {
            $stmt = $pdo->prepare("SELECT image_url, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, created_at ASC");
            $stmt->execute([$productId]);
            $allProductImages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // If we have no images in the product_images table, we'll use the main image from products table
            if (empty($allProductImages) && !empty($product['image_url'])) {
                // Insert the main image into product_images for future reference
                $stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_url, is_primary) VALUES (?, ?, 1)");
                $stmt->execute([$productId, $product['image_url']]);
                
                $allProductImages = [[
                    'image_url' => $product['image_url'],
                    'is_primary' => 1
                ]];
            }
        } catch (PDOException $e) {
            // If there's an error, fallback to the main product image
            $allProductImages = [[
                'image_url' => $product['image_url'],
                'is_primary' => 1
            ]];
        }
        
        // Fetch all comments for this product, including user name
        $stmt = $pdo->prepare("SELECT r.*, c.first_name, c.last_name, p.name as product_name 
            FROM reviews r 
            JOIN clients c ON r.client_id = c.id 
            JOIN products p ON r.product_id = p.id 
            WHERE r.product_id = ? 
            ORDER BY r.created_at DESC");
        $stmt->execute([$productId]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate average rating
        $stmt = $pdo->prepare("
            SELECT AVG(rating) as average_rating, COUNT(*) as rating_count 
            FROM reviews 
            WHERE product_id = ?
        ");
        $stmt->execute([$productId]);
        $ratingData = $stmt->fetch(PDO::FETCH_ASSOC);
        $averageRating = $ratingData['average_rating'] !== null ? round($ratingData['average_rating'], 1) : null;
        $ratingCount = $ratingData['rating_count'] ?: 0;
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        echo "Erreur lors du chargement du produit: " . $e->getMessage();
        exit();
    }
} else {
    header("Location: products.php");
    exit();
}

// Handle adding product to cart (if applicable)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (!array_key_exists($productId, $_SESSION['cart'])) {
        $_SESSION['cart'][$productId] = 1;
    } else {
        $_SESSION['cart'][$productId]++;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($product['name']) ?> - BuyNet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        .product-detail {
            display: flex;
            flex-direction: column;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        @media (min-width: 768px) {
            .product-detail {
                flex-direction: row;
            }
        }
        .product-images {
            flex: 1;
            padding: 20px;
        }
        .main-image-container {
            position: relative;
            width: 100%;
            height: 400px;
            overflow: hidden;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .main-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: transform 0.3s ease;
        }
        .main-image:hover {
            transform: scale(1.05);
        }
        .thumbnail-container {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            max-width: 100%;
            justify-content: flex-start;
        }
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s ease-in-out;
        }
        .thumbnail:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .thumbnail.active {
            border-color: #ffd000;
        }
        .product-info {
            flex: 1;
            padding: 20px;
        }
        .product-name {
            font-size: 2rem;
            font-weight: 700;
            color: #232f3e;
            margin-bottom: 10px;
        }
        .product-category {
            font-size: 1rem;
            color: #777;
            margin-bottom: 10px;
        }
        .product-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #e67e22;
            margin-bottom: 10px;
        }
        .product-stock {
            font-size: 1rem;
            color: <?= $product['stock'] > 0 ? "#28a745" : "#dc3545" ?>;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .product-description {
            margin-bottom: 15px;
            color: #333;
        }
        .product-seller {
            margin-bottom: 15px;
            font-size: 1rem;
            color: #555;
        }
        .action-btn {
            padding: 10px;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: 600;
            margin-right: 10px;
        }
        .cart-btn {
            background: #ffd000;
            color: #232f3e;
        }
        .wish-btn {
            background: #ff4d4d;
            color: white;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .wish-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(255, 77, 77, 0.3);
        }
        .wish-btn:active {
            transform: scale(0.95);
        }
        .wish-btn i {
            transition: all 0.3s ease;
        }
        .wish-btn:hover i {
            transform: scale(1.2);
        }
        .wish-btn.disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        /* Add a pulse animation for the heart icon */
        @keyframes heartBeat {
            0% { transform: scale(1); }
            50% { transform: scale(1.3); }
            100% { transform: scale(1); }
        }
        .wish-btn.added i {
            animation: heartBeat 0.5s ease-in-out;
        }
        .action-btn:hover {
            opacity: 0.9;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #232f3e;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        
        /* Comment styles */
        .comments-section {
            margin-top: 30px;
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .comments-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .rating-summary {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .big-rating {
            font-size: 2rem;
            font-weight: bold;
            color: #232f3e;
        }
        .stars {
            color: #ffd000;
            font-size: 1.2rem;
        }
        .login-prompt {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .login-prompt a {
            color: #e67e22;
            font-weight: 600;
            text-decoration: none;
        }
        .login-prompt a:hover {
            text-decoration: underline;
        }
        .review-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            margin-bottom: 20px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .review-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 8px;
        }
        .review-avatar {
            width: 40px;
            height: 40px;
            background: #ffd000;
            color: #232f3e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.3rem;
            margin-right: 10px;
        }
        .reviewer-name {
            font-weight: 600;
            color: #232f3e;
            font-size: 1rem;
        }
        .review-date {
            color: #888;
            font-size: 0.9rem;
        }
        .review-stars {
            margin-left: auto;
            color: #ffd000;
            font-size: 1.1rem;
        }
        .review-body {
            margin-left: 50px;
        }
        .review-content {
            color: #333;
            font-size: 1.05rem;
            line-height: 1.6;
        }
        .verified-badge {
            background: #e7f5e6;
            color: #28a745;
            font-size: 0.85rem;
            border-radius: 4px;
            padding: 2px 8px;
            margin-left: 8px;
            font-weight: 500;
        }
        .no-comments {
            text-align: center;
            color: #777;
            padding: 20px;
        }
        #reviewForm {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            padding: 20px 24px;
            margin-bottom: 30px;
            max-width: 500px;
        }
        #reviewForm h3 {
            margin-top: 0;
        }
        #reviewForm textarea {
            width: 100%;
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 8px;
            font-size: 1rem;
            margin-bottom: 12px;
        }
        #reviewForm button[type=submit] {
            background: #ffd000;
            color: #232f3e;
            border: none;
            border-radius: 6px;
            padding: 10px 24px;
            font-weight: bold;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.2s;
        }
        #reviewForm button[type=submit]:hover {
            background: #e6bb00;
        }
        .star-rating {
            direction: rtl;
            display: flex;
            gap: 2px;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .star-rating input[type=radio] {
            display: none;
        }
        .star-rating label {
            color: #ccc;
            cursor: pointer;
            transition: color 0.2s;
        }
        .star-rating input[type=radio]:checked ~ label,
        .star-rating label:hover,
        .star-rating label:hover ~ label {
            color: #ffd000;
        }
        .comment-list {
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            padding: 20px;
            margin-top: 20px;
        }
        .see-all-btn {
            background: #ffd000;
            color: #232f3e;
            border: none;
            border-radius: 6px;
            padding: 10px 24px;
            font-weight: bold;
            cursor: pointer;
            font-size: 1rem;
            margin-top: 10px;
            transition: background 0.2s;
        }
        .see-all-btn:hover {
            background: #e6bb00;
        }
        .modal {
            position: fixed;
            z-index: 9999;
            left: 0; top: 0; width: 100vw; height: 100vh;
            background: rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: #fff;
            border-radius: 12px;
            padding: 30px 24px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        .close-modal {
            position: absolute;
            top: 10px; right: 18px;
            font-size: 2rem;
            color: #888;
            cursor: pointer;
        }
        .all-reviews-list {
            margin-bottom: 30px;
        }
        .review-form {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .review-form h3 {
            margin-bottom: 15px;
            color: #333;
        }
        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            margin-bottom: 15px;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            cursor: pointer;
            font-size: 25px;
            color: #ddd;
            padding: 5px;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #ffd000;
        }
        .review-form textarea {
            width: 100%;
            min-height: 100px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 15px;
            resize: vertical;
        }
        .submit-review {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .submit-review:hover {
            background: #45a049;
        }
        /* Flying product animation styles */
        .flying-product {
            position: fixed;
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            box-shadow: 0 0 20px rgba(0,0,0,0.2);
            z-index: 9999;
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.8s cubic-bezier(0.2, 0.5, 0.3, 1);
        }
        
        .flying-product img {
            width: 80%;
            height: 80%;
            object-fit: contain;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-20px);}
            60% {transform: translateY(-10px);}
        }
        
        .bounce {
            animation: bounce 0.5s ease-in-out;
        }
        
        .in-cart {
            background: #28a745 !important;
            color: white !important;
        }
        
        .in-wishlist {
            background: #ff4d4d !important;
            color: white !important;
        }
        
        /* Popup styles */
        .popup {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 30px rgba(0,0,0,0.2);
            z-index: 1000;
            display: none;
            text-align: center;
            min-width: 300px;
            animation: popupFade 0.3s ease-out;
        }
        
        .popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
            animation: overlayFade 0.3s ease-out;
        }
        
        .popup-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        
        .popup-title {
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        
        .popup-message {
            color: #666;
            margin-bottom: 20px;
        }
        
        .popup-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        
        .popup-button {
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .popup-button.primary {
            background: #ffd000;
            color: #232f3e;
        }
        
        .popup-button.secondary {
            background: #f5f5f5;
            color: #333;
        }
        
        .popup-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        @keyframes popupFade {
            from {
                opacity: 0;
                transform: translate(-50%, -60%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }
        
        @keyframes overlayFade {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    </style>
</head>
<body>
    <?php 
    // Include navbar at the start of body with absolute path
    $navbarPath = __DIR__ . '/navbar.php';
    if (file_exists($navbarPath)) {
        include $navbarPath;
    } else {
        echo "<!-- Navbar file not found at: " . $navbarPath . " -->";
    }
    ?>
    
    <!-- Add popup elements -->
    <div class="popup-overlay" id="popupOverlay"></div>
    <div class="popup" id="cartPopup">
        <div class="popup-icon">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="popup-title">Produit ajouté au panier</div>
        <div class="popup-message">Voulez-vous continuer vos achats ou aller au panier ?</div>
        <div class="popup-buttons">
            <button class="popup-button secondary" onclick="closePopup()">Continuer</button>
            <button class="popup-button primary" onclick="window.location.href='cart.php'">Voir le panier</button>
        </div>
    </div>
    
    <div class="popup" id="wishlistPopup">
        <div class="popup-icon">
            <i class="fas fa-heart"></i>
        </div>
        <div class="popup-title">Produit ajouté aux favoris</div>
        <div class="popup-message">Voulez-vous continuer vos achats ou voir vos favoris ?</div>
        <div class="popup-buttons">
            <button class="popup-button secondary" onclick="closePopup()">Continuer</button>
            <button class="popup-button primary" onclick="window.location.href='wishlist.php'">Voir les favoris</button>
        </div>
    </div>
    
    <div class="container">
        <a href="products.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Retour aux produits
        </a>
        <div class="product-detail">
            <div class="product-images">
                <!-- Main image container with enhanced styling -->
                <div class="main-image-container">
                    <?php if (!empty($allProductImages)): ?>
                        <img src="../uploads/products/<?= e($allProductImages[0]['image_url']) ?>" 
                             alt="<?= e($product['name']) ?>" 
                             class="main-image" 
                             id="mainImage">
                    <?php else: ?>
                        <img src="../assets/img/placeholder.jpg" 
                             alt="<?= e($product['name']) ?>" 
                             class="main-image" 
                             id="mainImage">
                    <?php endif; ?>
                </div>
                
                <!-- Thumbnails gallery -->
                <div class="thumbnail-container">
                    <?php foreach ($allProductImages as $index => $image): ?>
                        <img src="../uploads/products/<?= e($image['image_url']) ?>" 
                             alt="<?= e($product['name']) ?> - Image <?= $index + 1 ?>" 
                             class="thumbnail <?= $index === 0 ? 'active' : '' ?>" 
                             onclick="changeMainImage(this.src, this)">
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="product-info">
                <h1 class="product-name"><?= e($product['name']) ?></h1>
                <p class="product-category">Catégorie: <?= e($product['category_name']) ?></p>
                <p class="product-price"><?= formatPrice($product['price']) ?></p>
                <p class="product-stock"><?= $product['stock'] > 0 ? "En stock ({$product['stock']} disponibles)" : "Rupture de stock" ?></p>
                <p class="product-description"><?= e($product['description']) ?></p>
                <p class="product-seller">Vendu par: <?= e($product['seller_name']) ?> (<?= e($product['shop_name']) ?>)</p>
                <div>
                    <button class="action-btn cart-btn <?= $inCart ? 'in-cart' : '' ?>" data-id="<?= $product['id'] ?>">
                        <i class="fas fa-cart-plus"></i> <?= $inCart ? 'Déjà dans le panier' : 'Ajouter au panier' ?>
                    </button>
                    <button class="action-btn wish-btn <?= $inWishlist ? 'in-wishlist' : '' ?>" data-id="<?= $product['id'] ?>" id="wishlistBtn">
                        <i class="<?= $inWishlist ? 'fas' : 'far' ?> fa-heart"></i> <?= $inWishlist ? 'Déjà dans les favoris' : 'Favoris' ?>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Simple Comment Section -->
        <div class="comments-section" style="max-width:100%;margin:30px 0 30px 0;">
            <h2 style="font-size:1.5rem;font-weight:bold;margin-bottom:20px;">Commentaires</h2>
            <?php if (isset($_SESSION['user_id'])): ?>
                <form id="commentForm" style="background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:30px;">
                    <input type="hidden" name="product_id" value="<?= $productId ?>">
                    <label style="font-weight:600;">Note :</label>
                    <div id="starRating" style="display:inline-block;margin:0 0 15px 10px;">
                        <?php for ($i=1; $i<=5; $i++): ?>
                            <span class="star" data-value="<?= $i ?>" style="font-size:2rem;cursor:pointer;color:#ccc;">&#9733;</span>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating" id="ratingInput" value="0">
                    <br>
                    <textarea name="comment" required placeholder="Votre commentaire" style="width:100%;border-radius:6px;border:1px solid #ddd;padding:8px;margin-bottom:10px;"></textarea>
                    <button type="submit" style="background:#ffd000;color:#232f3e;border:none;border-radius:6px;padding:10px 24px;font-weight:bold;cursor:pointer;font-size:1rem;">Envoyer</button>
                </form>
            <?php endif; ?>

            <?php if (empty($comments)): ?>
                <p style="text-align:left;color:#777;">Aucun commentaire pour ce produit.</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                    <div style="background:#f9fafb;border-left:5px solid #ffd000;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:26px;padding:20px 26px 18px 22px;text-align:left;display:flex;flex-direction:column;gap:8px;">
                        <div style="display:flex;align-items:center;gap:14px;">
                            <span style="font-weight:700;color:#232f3e;font-size:1.13rem;">
                                <?= htmlspecialchars($comment['first_name']) ?> <?= strtoupper(substr($comment['last_name'],0,1)) ?>.
                            </span>
                            <span style="color:#888;font-size:0.97rem;">
                                <?= date('Y-m-d H:i', strtotime($comment['created_at'])) ?>
                            </span>
                            <span style="color:#888;font-size:0.97rem;">
                                Produit: <b><?= htmlspecialchars($comment['product_name']) ?></b>
                            </span>
                        </div>
                        <div style="font-size:1.3rem;font-weight:bold;letter-spacing:1px;">
                            <?php for ($i=1; $i<=5; $i++): ?>
                                <span style="color:<?= $i <= $comment['rating'] ? '#ffd000' : '#e0e0e0' ?>;">&#9733;</span>
                            <?php endfor; ?>
                        </div>
                        <div style="color:#222;font-size:1.08rem;margin-top:6px;line-height:1.7;">
                            <?= nl2br(htmlspecialchars($comment['comment'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add this div for the flying product -->
    <div id="flyingProduct" class="flying-product" style="display: none;">
        <img src="" alt="Flying product">
    </div>

    <!-- Custom Alert -->
    <div id="customAlert" class="custom-alert" style="display:none;position:fixed;top:30px;left:50%;transform:translateX(-50%);background:#ffd000;color:#232f3e;padding:18px 30px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.12);z-index:9999;min-width:200px;text-align:center;">
        <span id="customAlertMessage"></span>
        <button onclick="closeCustomAlert()" style="background:none;border:none;font-size:1.5rem;color:#232f3e;position:absolute;top:5px;right:10px;cursor:pointer;">&times;</button>
    </div>

    <script>
        function changeMainImage(src, thumbnail) {
            document.getElementById('mainImage').src = src;
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            if (thumbnail) {
                thumbnail.classList.add('active');
            }
        }
        // Function to create flying product animation
        function createFlyingProduct(startElement, endElement, imageUrl) {
            const flyingProduct = document.getElementById('flyingProduct');
            const flyingImg = flyingProduct.querySelector('img');
            
            // Get start and end positions
            const startRect = startElement.getBoundingClientRect();
            const endRect = endElement.getBoundingClientRect();
            
            // Set initial position and size
            flyingProduct.style.left = startRect.left + 'px';
            flyingProduct.style.top = startRect.top + 'px';
            flyingProduct.style.width = startRect.width + 'px';
            flyingProduct.style.height = startRect.height + 'px';
            
            // Set the product image
            flyingImg.src = imageUrl;
            
            // Show the flying product
            flyingProduct.style.display = 'flex';
            
            // Trigger animation
            requestAnimationFrame(() => {
                flyingProduct.style.left = endRect.left + 'px';
                flyingProduct.style.top = endRect.top + 'px';
                flyingProduct.style.width = '30px';
                flyingProduct.style.height = '30px';
                flyingProduct.style.opacity = '0';
            });
            
            // Remove the element after animation
            setTimeout(() => {
                flyingProduct.style.display = 'none';
                flyingProduct.style.opacity = '1';
            }, 800);
        }

        // Function to show popup
        function showPopup(type) {
            const overlay = document.getElementById('popupOverlay');
            const popup = document.getElementById(type + 'Popup');
            
            overlay.style.display = 'block';
            popup.style.display = 'block';
            
            // Close popup when clicking outside
            overlay.addEventListener('click', closePopup);
        }
        
        // Function to close popup
        function closePopup() {
            const overlay = document.getElementById('popupOverlay');
            const popups = document.querySelectorAll('.popup');
            
            overlay.style.display = 'none';
            popups.forEach(popup => popup.style.display = 'none');
        }

        // Cart button click handler
        document.querySelector('.cart-btn').addEventListener('click', function() {
            const productId = this.dataset.id;
            const button = this;
            
            // If already in cart, show message and return
            if (button.classList.contains('in-cart')) {
                const cartIcon = document.querySelector('.icon-button[href="cart.php"]');
                cartIcon.classList.add('bounce');
                setTimeout(() => cartIcon.classList.remove('bounce'), 500);
                return;
            }
            
            // Create flying product element
            const productImage = document.querySelector('.main-image').src;
            const productName = document.querySelector('.product-name').textContent;
            const productPrice = document.querySelector('.product-price').textContent;
            
            const flyingProduct = document.createElement('div');
            flyingProduct.className = 'flying-product';
            flyingProduct.innerHTML = `
                <img src="${productImage}" alt="${productName}">
                <div class="flying-product-info">
                    <div class="flying-product-name">${productName}</div>
                    <div class="flying-product-price">${productPrice}</div>
                </div>
            `;
            document.body.appendChild(flyingProduct);
            
            // Get cart icon position
            const cartIcon = document.querySelector('.icon-button[href="cart.php"]');
            const cartRect = cartIcon.getBoundingClientRect();
            
            // Animate flying product
            flyingProduct.style.display = 'flex';
            setTimeout(() => {
                flyingProduct.style.transform = `translate(${cartRect.left}px, ${cartRect.top}px) scale(0.1)`;
                flyingProduct.style.opacity = '0';
            }, 50);
            
            // Make AJAX request to add to cart
            fetch('action.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=cart&product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update cart icon and button state
                    cartIcon.classList.add('active');
                    button.classList.add('active');
                    button.innerHTML = '<i class="fas fa-cart-plus"></i> Déjà dans le panier';
                    
                    // Remove flying product after animation
                    setTimeout(() => {
                        flyingProduct.remove();
                    }, 1000);
                } else {
                    console.error('Error adding to cart:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        });

        // Wishlist button click handler
        document.querySelector('.wish-btn').addEventListener('click', function() {
            const productId = this.dataset.id;
            const button = this;
            
            // If already in wishlist, show message and return
            if (button.classList.contains('in-wishlist')) {
                const wishlistIcon = document.querySelector('.icon-button[href="wishlist.php"]');
                wishlistIcon.classList.add('bounce');
                setTimeout(() => wishlistIcon.classList.remove('bounce'), 500);
                return;
            }
            
            // Create flying product element
            const productImage = document.querySelector('.main-image').src;
            const productName = document.querySelector('.product-name').textContent;
            const productPrice = document.querySelector('.product-price').textContent;
            
            const flyingProduct = document.createElement('div');
            flyingProduct.className = 'flying-product';
            flyingProduct.innerHTML = `
                <img src="${productImage}" alt="${productName}">
                <div class="flying-product-info">
                    <div class="flying-product-name">${productName}</div>
                    <div class="flying-product-price">${productPrice}</div>
                </div>
            `;
            document.body.appendChild(flyingProduct);
            
            // Get wishlist icon position
            const wishlistIcon = document.querySelector('.icon-button[href="wishlist.php"]');
            const wishlistRect = wishlistIcon.getBoundingClientRect();
            
            // Animate flying product
            flyingProduct.style.display = 'flex';
            setTimeout(() => {
                flyingProduct.style.transform = `translate(${wishlistRect.left}px, ${wishlistRect.top}px) scale(0.1)`;
                flyingProduct.style.opacity = '0';
            }, 50);
            
            // Make AJAX request to add to wishlist
            fetch('action.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=wishlist&product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update wishlist icon and button state
                    wishlistIcon.classList.add('active');
                    button.classList.add('active');
                    button.innerHTML = '<i class="fas fa-heart"></i> Déjà dans les favoris';
                    
                    // Remove flying product after animation
                    setTimeout(() => {
                        flyingProduct.remove();
                    }, 1000);
                } else {
                    console.error('Error adding to wishlist:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        });

        // AJAX for cart and wishlist
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.cart-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const productId = this.dataset.id;
                    fetch('action.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=cart&product_id=' + encodeURIComponent(productId)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            this.textContent = 'Ajouté !';
                            this.disabled = true;
                        }
                    })
                    .catch(error => console.error('Error:', error));
                });
            });
            document.getElementById('wishlistBtn').addEventListener('click', function() {
                const productId = this.dataset.id;
                const button = this;
                const icon = button.querySelector('i');
                
                // Add loading effect
                button.disabled = true;
                icon.classList.remove('far', 'fa-heart');
                icon.classList.add('fas', 'fa-spinner', 'fa-spin');
                
                fetch('action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=wishlist&product_id=' + encodeURIComponent(productId)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Success effect
                        icon.classList.remove('fa-spinner', 'fa-spin');
                        icon.classList.add('fas', 'fa-heart');
                        button.style.backgroundColor = '#ff4d4d';
                        button.style.color = 'white';
                        
                        // Show success message
                        showCustomAlert('Produit ajouté à votre liste de souhaits !');
                        
                        // Update wishlist count
                        const wishlistCounter = document.querySelector('.icon-button[href="wishlist.php"] .counter');
                        if (wishlistCounter) {
                            const currentCount = parseInt(wishlistCounter.textContent) || 0;
                            wishlistCounter.textContent = currentCount + 1;
                        }
                    } else {
                        // Error effect
                        icon.classList.remove('fa-spinner', 'fa-spin');
                        icon.classList.add('far', 'fa-heart');
                        showCustomAlert(data.message || 'Une erreur est survenue');
                    }
                })
                .catch(error => {
                    // Error effect
                    icon.classList.remove('fa-spinner', 'fa-spin');
                    icon.classList.add('far', 'fa-heart');
                    showCustomAlert('Une erreur est survenue');
                })
                .finally(() => {
                    button.disabled = false;
                });
            });
            // Show all reviews modal
            document.getElementById('showAllReviewsBtn')?.addEventListener('click', function() {
                document.getElementById('allReviewsModal').style.display = 'flex';
            });
            document.getElementById('closeAllReviews')?.addEventListener('click', function() {
                document.getElementById('allReviewsModal').style.display = 'none';
            });
            // Star rating input logic for modal
            document.querySelectorAll('#starRatingInputModal input[type=radio]').forEach(star => {
                star.addEventListener('change', function() {
                    document.getElementById('ratingModal').value = this.value;
                });
            });
            // AJAX for review form in modal
            document.getElementById('reviewFormModal')?.addEventListener('submit', function(e) {
                e.preventDefault();
                const rating = document.getElementById('ratingModal').value;
                const comment = document.getElementById('commentModal').value;
                fetch('comment_action.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=<?= $productId ?>&rating=${rating}&comment=${encodeURIComponent(comment)}`
                })
                .then(response => response.json())
                .then(data => {
                    showCustomAlert(data.message);
                    if (data.success) location.reload();
                })
                .catch(error => showCustomAlert('Erreur: ' + error));
            });
            // Delete review (seller only)
            document.querySelectorAll('.delete-review-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!confirm('Supprimer cet avis ?')) return;
                    const reviewId = this.dataset.reviewId;
                    fetch('action.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=delete_review&review_id=' + encodeURIComponent(reviewId)
                    })
                    .then(response => response.json())
                    .then(data => {
                        showCustomAlert(data.message);
                        if (data.success) location.reload();
                    })
                    .catch(error => showCustomAlert('Erreur: ' + error));
                });
            });
            document.getElementById('reviewForm')?.addEventListener('submit', function(e) {
                e.preventDefault();
                const rating = document.querySelector('input[name="rating"]:checked')?.value;
                const comment = document.querySelector('textarea[name="comment"]').value;
                
                if (!rating || !comment) {
                    showCustomAlert('Veuillez remplir tous les champs.');
                    return;
                }

                fetch('comment_action.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=<?= $productId ?>&rating=${rating}&comment=${encodeURIComponent(comment)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showCustomAlert(data.message);
                        location.reload();
                    } else {
                        showCustomAlert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showCustomAlert('Une erreur est survenue.');
                });
            });
        });
        // Star rating UI
        let selectedRating = 0;
        document.querySelectorAll('#starRating .star').forEach(star => {
            star.addEventListener('mouseover', function() {
                highlightStars(this.dataset.value);
            });
            star.addEventListener('mouseout', function() {
                highlightStars(selectedRating);
            });
            star.addEventListener('click', function() {
                selectedRating = this.dataset.value;
                document.getElementById('ratingInput').value = selectedRating;
                highlightStars(selectedRating);
            });
        });
        function highlightStars(val) {
            document.querySelectorAll('#starRating .star').forEach(star => {
                star.style.color = (parseInt(star.dataset.value) <= val) ? '#ffd000' : '#ccc';
            });
        }
        document.getElementById('commentForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            if (document.getElementById('ratingInput').value == 0) {
                showCustomAlert('Veuillez choisir une note.');
                return;
            }
            const formData = new FormData(this);
            fetch('comment_action.php', {
                method: 'POST',
                body: new URLSearchParams(formData)
            })
            .then(r => r.json())
            .then(data => {
                showCustomAlert(data.message);
                if (data.status === 'success' && data.comment) {
                    // Remove 'Aucun commentaire...' if present
                    const commentsSection = document.querySelector('.comments-section');
                    const noComments = commentsSection.querySelector('p');
                    if (noComments && noComments.textContent.includes('Aucun commentaire')) {
                        noComments.remove();
                    }
                    // Create new comment HTML
                    const commentDiv = document.createElement('div');
                    commentDiv.style = "background:#f9fafb;border-left:5px solid #ffd000;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.06);margin-bottom:26px;padding:20px 26px 18px 22px;text-align:left;display:flex;flex-direction:column;gap:8px;";
                    commentDiv.innerHTML = `
                        <div style=\"display:flex;align-items:center;gap:14px;\">
                            <span style=\"font-weight:700;color:#232f3e;font-size:1.13rem;\">
                                ${data.comment.first_name} ${data.comment.last_name.charAt(0).toUpperCase()}.
                            </span>
                            <span style=\"color:#888;font-size:0.97rem;\">
                                ${new Date(data.comment.created_at).toLocaleString('fr-FR', {year:'numeric', month:'2-digit', day:'2-digit', hour:'2-digit', minute:'2-digit'})}
                            </span>
                        </div>
                        <div style=\"font-size:1.3rem;font-weight:bold;letter-spacing:1px;\">
                            ${[1,2,3,4,5].map(i => `<span style='color:${i <= data.comment.rating ? '#ffd000' : '#e0e0e0'};'>&#9733;</span>`).join('')}
                        </div>
                        <div style=\"color:#222;font-size:1.08rem;margin-top:6px;line-height:1.7;\">
                            ${data.comment.comment.replace(/\n/g, '<br>')}
                        </div>
                    `;
                    // Insert at the top, after the form
                    const form = document.getElementById('commentForm');
                    form.insertAdjacentElement('afterend', commentDiv);
                    // Reset form
                    form.reset();
                    document.getElementById('ratingInput').value = 0;
                    document.querySelectorAll('#starRating .star').forEach(star => star.style.color = '#ccc');
                }
            });
        });
        function showCustomAlert(message) {
            document.getElementById('customAlertMessage').innerHTML = message;
            document.getElementById('customAlert').style.display = 'flex';
        }
        function closeCustomAlert() {
            document.getElementById('customAlert').style.display = 'none';
        }
    </script>
</body>
</html>
