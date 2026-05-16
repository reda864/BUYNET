<?php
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
            header("Location: products.php");
            exit();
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
        
        // Fetch product comments and ratings for display
        try {
            $stmt = $pdo->prepare("
                SELECT r.*, c.first_name, c.last_name
                FROM reviews r
                JOIN clients c ON r.client_id = c.id
                WHERE r.product_id = ?
                ORDER BY r.created_at DESC
            ");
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
            $averageRating = round($ratingData['average_rating'], 1) ?: 0;
            $ratingCount = $ratingData['rating_count'] ?: 0;
        } catch (PDOException $e) {
            $comments = [];
            $averageRating = 0;
            $ratingCount = 0;
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        echo "Erreur lors du chargement du produit.";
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
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        .comment-list {
            margin-top: 20px;
        }
        .comment-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        .comment-item:last-child {
            border-bottom: none;
        }
        .comment-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .comment-user {
            font-weight: 600;
        }
        .comment-date {
            color: #777;
            font-size: 0.9rem;
        }
        .comment-rating {
            margin-bottom: 5px;
            color: #ffd000;
        }
        .comment-content {
            color: #333;
            line-height: 1.5;
        }
        .seller-response {
            margin-top: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .seller-response .seller-name {
            font-weight: 600;
            color: #232f3e;
        }
        .seller-response .response-content {
            color: #333;
            line-height: 1.5;
        }
        .no-comments {
            text-align: center;
            color: #777;
            padding: 20px;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-2 py-6">
        <a href="products.php" class="inline-block mb-4 text-blue-600 hover:underline"><i class="fas fa-arrow-left"></i> Retour aux produits</a>
        <div class="bg-white rounded-lg shadow-md flex flex-col md:flex-row overflow-hidden">
            <div class="md:w-1/2 p-6 flex flex-col items-center">
                <div class="w-full max-w-md aspect-w-1 aspect-h-1 mb-4">
                    <?php if (!empty($allProductImages)): ?>
                        <img src="../uploads/products/<?= e($allProductImages[0]['image_url']) ?>" alt="<?= e($product['name']) ?>" class="object-contain w-full h-80 rounded-lg shadow main-image">
                    <?php else: ?>
                        <img src="../assets/img/placeholder.jpg" alt="<?= e($product['name']) ?>" class="object-contain w-full h-80 rounded-lg shadow main-image">
                    <?php endif; ?>
                </div>
                <div class="flex gap-2 flex-wrap justify-center">
                    <?php foreach ($allProductImages as $index => $image): ?>
                        <img src="../uploads/products/<?= e($image['image_url']) ?>" alt="<?= e($product['name']) ?> - Image <?= $index + 1 ?>" class="w-16 h-16 object-cover rounded border-2 border-transparent hover:border-yellow-400 cursor-pointer thumbnail" onclick="changeMainImage(this.src, this)">
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="md:w-1/2 p-6 flex flex-col justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 mb-2"><?= e($product['name']) ?></h1>
                    <p class="text-sm text-gray-500 mb-1">Catégorie: <?= e($product['category_name']) ?></p>
                    <p class="text-xl text-yellow-600 font-semibold mb-1"><?= formatPrice($product['price']) ?></p>
                    <p class="mb-1 <?= $product['stock'] > 0 ? 'text-green-600' : 'text-red-600' ?> font-medium"><?= $product['stock'] > 0 ? "En stock ({$product['stock']} disponibles)" : "Rupture de stock" ?></p>
                    <p class="mb-2 text-gray-700">Vendu par: <span class="font-semibold text-blue-700"><?= e($product['seller_name']) ?> (<?= e($product['shop_name']) ?>)</span></p>
                    <p class="mb-4 text-gray-700">Description: <?= e($product['description']) ?></p>
                </div>
                <div class="flex gap-3 mt-4">
                    <button id="addToCartBtn" class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-bold py-2 px-4 rounded flex items-center"><i class="fas fa-cart-plus mr-2"></i> Ajouter au panier</button>
                    <button id="addToWishlistBtn" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded flex items-center"><i class="fas fa-heart mr-2"></i> Favoris</button>
                </div>
            </div>
        </div>
        <!-- Comments Section -->
        <div class="mt-8 bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold mb-4 text-gray-800">Avis clients</h2>
            <div class="flex items-center mb-4">
                <span class="text-2xl font-bold text-gray-800 mr-2"><?= $averageRating ?></span>
                <div class="flex text-yellow-400 text-lg mr-2">
                    <?php
                    $fullStars = floor($averageRating);
                    $halfStar = $averageRating - $fullStars >= 0.5;
                    for ($i = 1; $i <= 5; $i++) {
                        if ($i <= $fullStars) {
                            echo '<i class="fas fa-star"></i>';
                        } elseif ($i == $fullStars + 1 && $halfStar) {
                            echo '<i class="fas fa-star-half-alt"></i>';
                        } else {
                            echo '<i class="far fa-star"></i>';
                        }
                    }
                    ?>
                </div>
                <span class="text-gray-600">(<?= $ratingCount ?> avis)</span>
            </div>
            <div>
                <?php if (empty($comments)): ?>
                    <div class="text-center text-gray-400 py-8">Aucun avis pour ce produit.</div>
                <?php else: ?>
                    <?php foreach ($comments as $comment): ?>
                        <div class="mb-6 border-b pb-4">
                            <div class="flex items-center mb-1">
                                <span class="font-semibold text-gray-800 mr-2"><?= e($comment['first_name']) ?> <?= strtoupper(substr($comment['last_name'],0,1)) ?>.</span>
                                <div class="flex text-yellow-400 text-base mr-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="<?= $i <= $comment['rating'] ? 'fas' : 'far' ?> fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="text-gray-500 text-xs ml-2"><?= date('d/m/Y', strtotime($comment['created_at'])) ?></span>
                            </div>
                            <div class="text-gray-700 ml-1"> <?= e($comment['comment']) ?> </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div id="loginAlertOverlay" class="login-alert-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); display: none; justify-content: center; align-items: center; z-index: 1000;">
        <div class="login-alert" style="background: white; padding: 30px; border-radius: 10px; text-align: center; max-width: 400px; width: 90%;">
            <h3 style="margin-top: 0; font-size: 20px;">Connexion requise</h3>
            <p id="loginAlertMessage">Veuillez vous connecter pour accéder à cette fonctionnalité.</p>
            <div class="alert-buttons" style="display: flex; justify-content: center; gap: 15px; margin-top: 20px;">
                <button class="alert-btn secondary" id="cancelLoginBtn" style="padding: 10px 20px; border: none; border-radius: 5px; background-color: #f5f5f5; color: #333;">Annuler</button>
                <button class="alert-btn primary" id="goToLoginBtn" style="padding: 10px 20px; border: none; border-radius: 5px; background-color: #ffd000; color: #000;">Se connecter</button>
            </div>
        </div>
    </div>
    <script>
    function changeMainImage(src, thumbnail) {
        document.querySelector('.main-image').src = src;
        document.querySelectorAll('.thumbnail').forEach(thumb => {
            thumb.classList.remove('border-yellow-400');
        });
        if (thumbnail) {
            thumbnail.classList.add('border-yellow-400');
        }
    }

    // Login alert logic (copied from products.php)
    function showLoginAlert(type = 'wishlist') {
        let message = '';
        if (type === 'wishlist') {
            message = 'Vous devez être connecté pour ajouter des articles à votre liste de souhaits.';
        } else {
            message = 'Vous devez être connecté pour ajouter des articles à votre panier.';
        }
        document.getElementById('loginAlertMessage').textContent = message;
        document.getElementById('loginAlertOverlay').style.display = 'flex';
    }
    document.getElementById('cancelLoginBtn').onclick = function() {
        document.getElementById('loginAlertOverlay').style.display = 'none';
    };
    document.getElementById('goToLoginBtn').onclick = function() {
        window.location.href = '../client/login.php';
    };

    // Button click logic
    document.getElementById('addToCartBtn').onclick = function(e) {
        var isLoggedIn = <?php echo isset($_SESSION['client_id']) ? 'true' : 'false'; ?>;
        if (!isLoggedIn) {
            showLoginAlert('cart');
            e.preventDefault();
            return false;
        }
        // Add your cart logic here if logged in
    };
    document.getElementById('addToWishlistBtn').onclick = function(e) {
        var isLoggedIn = <?php echo isset($_SESSION['client_id']) ? 'true' : 'false'; ?>;
        if (!isLoggedIn) {
            showLoginAlert('wishlist');
            e.preventDefault();
            return false;
        }
        // Add your wishlist logic here if logged in
    };
    </script>
</body>
</html>
