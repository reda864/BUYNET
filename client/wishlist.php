<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Start output buffering
ob_start();

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include the database connection file (should define $pdo)
require_once '../config/db.php';
// Use $pdo directly, no DB class

// Function to escape output (prevents XSS vulnerabilities)
function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Helper function to format price
function formatPrice($price) {
    return number_format($price, 2, ',', ' ') . ' DH';
}

// Support both logged-in users and guests
$userId = $_SESSION['user_id'] ?? null;

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Handle remove from wishlist
    if (isset($_POST['action']) && $_POST['action'] === 'remove') {
        $itemId = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
        
        if (!$itemId) {
            echo json_encode([
                'status' => 'error',
                'message' => 'ID de l\'article non valide.'
            ]);
            exit();
        }
        
        try {
            // Verify the item belongs to the current user before deleting
            $checkStmt = $pdo->prepare("SELECT id FROM wishlists WHERE id = ? AND client_id = ?");
            $checkStmt->execute([$itemId, $userId]);
            
            if ($checkStmt->rowCount() === 0) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Cet article n\'appartient pas à votre liste de souhaits.'
                ]);
                exit();
            }
            
            // Delete the item from the wishlist
            $deleteStmt = $pdo->prepare("DELETE FROM wishlists WHERE id = ? AND client_id = ?");
            $deleteStmt->execute([$itemId, $userId]);
            
            if ($deleteStmt->rowCount() > 0) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Article supprimé de votre liste de souhaits.'
                ]);
            } else {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Impossible de supprimer l\'article. Veuillez réessayer.'
                ]);
            }
        } catch (PDOException $e) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Une erreur est survenue: ' . $e->getMessage()
            ]);
        }
        exit();
    }
    
    // Handle add to cart
    if (isset($_POST['action']) && $_POST['action'] === 'addToCart') {
        $productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $userId = $_SESSION['user_id'] ?? null;

        if (!$productId) {
            echo json_encode([
                'status' => 'error',
                'message' => 'ID du produit non valide.'
            ]);
            exit();
        }

        try {
            if ($userId) {
                // Add to DB cart for logged-in users
                $productStmt = $pdo->prepare("SELECT id, stock FROM products WHERE id = ?");
                $productStmt->execute([$productId]);
                $product = $productStmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Produit non trouvé.'
                    ]);
                    exit();
                }

                if ($product['stock'] <= 0) {
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Ce produit est en rupture de stock.'
                    ]);
                    exit();
                }

                $checkCartStmt = $pdo->prepare("SELECT id, quantity FROM carts WHERE client_id = ? AND product_id = ?");
                $checkCartStmt->execute([$userId, $productId]);
                $cartItem = $checkCartStmt->fetch(PDO::FETCH_ASSOC);

                $pdo->beginTransaction();

                if ($cartItem) {
                    $updateStmt = $pdo->prepare("UPDATE carts SET quantity = quantity + 1 WHERE id = ?");
                    $updateStmt->execute([$cartItem['id']]);
                } else {
                    $insertStmt = $pdo->prepare("INSERT INTO carts (client_id, product_id, quantity) VALUES (?, ?, 1)");
                    $insertStmt->execute([$userId, $productId]);
                }

                $removeWishlistStmt = $pdo->prepare("DELETE FROM wishlists WHERE client_id = ? AND product_id = ?");
                $removeWishlistStmt->execute([$userId, $productId]);

                $pdo->commit();

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Produit ajouté au panier avec succès.'
                ]);
            } else {
                // Guest: add to session cart
                if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
                if (!isset($_SESSION['cart'][$productId])) {
                    $_SESSION['cart'][$productId] = 1;
                } else {
                    $_SESSION['cart'][$productId]++;
                }
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Produit ajouté au panier (session) !'
                ]);
            }
        } catch (Throwable $e) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Erreur serveur: ' . $e->getMessage()
            ]);
        }
        exit();
    }
}

$wishlistItems = [];
if ($userId) {
    // Fetch from database
    $stmt = $pdo->prepare("
        SELECT w.id, p.id AS product_id, p.name, p.price, p.stock,
               COALESCE(pi.image_url, 'default-product.jpg') AS image_url
        FROM wishlists w
        JOIN products p ON w.product_id = p.id
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
        WHERE w.client_id = ?
    ");
    $stmt->execute([$userId]);
    $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fetch from session for guests
    $wishlist = $_SESSION['wishlist'] ?? [];
    if (!empty($wishlist)) {
        $ids = array_keys($wishlist);
        $in  = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("
            SELECT id AS product_id, name, price, stock,
                   (SELECT image_url FROM product_images WHERE product_id = products.id AND is_primary = 1 LIMIT 1) AS image_url
            FROM products
            WHERE id IN ($in)
        ");
        $stmt->execute($ids);
        $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste de souhaits - BuyNet</title>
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
        h1 {
            color: #232f3e;
            margin-bottom: 20px;
            text-align: center;
        }
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .wishlist-item {
            background-color: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .wishlist-item:hover {
            transform: translateY(-5px);
        }
        .wishlist-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .wishlist-info {
            padding: 15px;
        }
        .wishlist-name {
            font-weight: bold;
            margin-bottom: 10px;
        }
        .wishlist-price {
            color: #e67e22;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .wishlist-stock {
            font-size: 0.9em;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .wishlist-actions {
            display: flex;
            justify-content: space-between;
        }
        .action-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }
        .add-to-cart-btn {
            background-color: #ffd000;
            color: #232f3e;
        }
        .add-to-cart-btn:hover {
            background-color: #e6bb00;
        }
        .remove-btn {
            background-color: #ff4d4d;
            color: white;
        }
        .remove-btn:hover {
            background-color: #ff3333;
        }
        .empty-wishlist {
            text-align: center;
            padding: 40px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .continue-shopping {
            display: inline-block;
            margin-top: 20px;
            color: #232f3e;
            text-decoration: none;
            font-weight: 500;
        }
        .continue-shopping:hover {
            text-decoration: underline;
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

        /* Custom Alert styles */
        .custom-alert {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(135deg, #fffbe6 60%, #ffe066 100%);
            color: #232f3e;
            border: 2px solid #ffd000;
            border-radius: 14px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
            padding: 28px 44px 28px 28px;
            z-index: 9999;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 18px;
            min-width: 320px;
            max-width: 90vw;
            animation: fadeInAlert 0.4s;
        }
        @keyframes fadeInAlert {
            from { opacity: 0; transform: translate(-50%, -60%);}
            to   { opacity: 1; transform: translate(-50%, -50%);}
        }
        .custom-alert-icon {
            font-size: 2.2rem;
            margin-right: 10px;
            display: flex;
            align-items: center;
        }
        .close-alert-btn {
            background: none;
            border: none;
            font-size: 2rem;
            color: #ffd000;
            cursor: pointer;
            margin-left: 10px;
            transition: color 0.2s;
        }
        .close-alert-btn:hover {
            color: #232f3e;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <!-- Add popup elements -->
    <div class="popup-overlay" id="popupOverlay"></div>
    <div class="popup" id="wishlistPopup">
        <div class="popup-icon">
            <i class="fas fa-heart"></i>
        </div>
        <div class="popup-title">Produit ajouté aux favoris</div>
        <div class="popup-message">Voulez-vous continuer vos achats ou voir vos favoris ?</div>
        <div class="popup-buttons">
            <button class="popup-button secondary" onclick="closePopup()">Continuer</button>
            <button class="popup-button primary" onclick="window.location.href='products.php'">Voir les produits</button>
        </div>
    </div>
    
    <!-- Custom Alert -->
    <div id="customAlert" class="custom-alert" style="display:none;">
        <span id="customAlertIcon" class="custom-alert-icon"></span>
        <span id="customAlertMessage"></span>
        <button onclick="closeCustomAlert()" class="close-alert-btn">&times;</button>
    </div>
    
    <div class="container">
        <h1>Votre Liste de Souhaits</h1>
        <?php if (count($wishlistItems) > 0): ?>
            <div class="wishlist-grid">
                <?php foreach ($wishlistItems as $item): 
                    // Calculate stock color for each item individually
                    $stockColor = $item['stock'] > 0 ? "#28a745" : "#dc3545";
                    // Fix image path
                    $imgPath = (!empty($item['image_url']) && file_exists("../uploads/products/" . $item['image_url']))
                        ? "../uploads/products/" . e($item['image_url'])
                        : "../assets/img/placeholder.jpg";
                ?>
                    <div class="wishlist-item">
                        <img src="<?= $imgPath ?>" alt="<?= e($item['name']) ?>" class="wishlist-image">
                        <div class="wishlist-info">
                            <div class="wishlist-name"><?= e($item['name']) ?></div>
                            <div class="wishlist-price"><?= formatPrice($item['price']) ?></div>
                            <div class="wishlist-stock" style="color: <?= $stockColor ?>;">
                                <?= $item['stock'] > 0 ? 'En stock' : 'Rupture de stock' ?>
                            </div>
                            <div class="wishlist-actions">
                                <button class="action-btn add-to-cart-btn" data-id="<?= $item['product_id'] ?>" <?= $item['stock'] <= 0 ? 'disabled' : '' ?>>
                                    Ajouter au panier
                                </button>
                                <button class="action-btn remove-btn" data-id="<?= $item['id'] ?>">
                                    Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-wishlist">
                <p>Votre liste de souhaits est vide.</p>
                <a href="index.php" class="continue-shopping">Découvrir des produits</a>
            </div>
        <?php endif; ?>
        <a href="index.php" class="continue-shopping">
            <i class="fas fa-arrow-left"></i> Continuer vos achats
        </a>
    </div>

    <script>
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
        
        // Show popup if coming from product page
        if (window.location.search.includes('added=true')) {
            showPopup('wishlist');
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const addToCartBtns = document.querySelectorAll('.add-to-cart-btn');
            const removeBtns = document.querySelectorAll('.remove-btn');

            addToCartBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const productId = this.dataset.id;
                    fetch('wishlist.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=addToCart&product_id=' + encodeURIComponent(productId)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showCustomAlert(data.message);
                            location.reload();
                        } else {
                            showCustomAlert(data.message, 'error');
                        }
                    }).catch(error => {
                        console.error('Erreur:', error);
                        showCustomAlert('Erreur lors de l\'ajout au panier.', 'error');
                    });
                });
            });

            removeBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const wishlistItemId = this.dataset.id;
                    fetch('wishlist.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=remove&item_id=' + encodeURIComponent(wishlistItemId)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showCustomAlert(data.message);
                            location.reload();
                        } else {
                            showCustomAlert(data.message, 'error');
                        }
                    }).catch(error => {
                        console.error('Erreur:', error);
                        showCustomAlert('Erreur lors de la suppression.', 'error');
                    });
                });
            });
        });

        function showCustomAlert(message, type = 'success') {
            const alertBox = document.getElementById('customAlert');
            const alertMsg = document.getElementById('customAlertMessage');
            const alertIcon = document.getElementById('customAlertIcon');
            alertMsg.textContent = message;

            // Set icon and color based on type
            if (type === 'success') {
                alertIcon.innerHTML = '<i class="fas fa-check-circle" style="color:#28a745;"></i>';
            } else if (type === 'error') {
                alertIcon.innerHTML = '<i class="fas fa-times-circle" style="color:#dc3545;"></i>';
            } else if (type === 'info') {
                alertIcon.innerHTML = '<i class="fas fa-info-circle" style="color:#17a2b8;"></i>';
            } else if (type === 'warning') {
                alertIcon.innerHTML = '<i class="fas fa-exclamation-triangle" style="color:#ffc107;"></i>';
            } else {
                alertIcon.innerHTML = '';
            }

            alertBox.style.display = 'flex';
            // Auto-close after 3 seconds
            setTimeout(() => {
                alertBox.style.display = 'none';
            }, 3000);
        }
        function closeCustomAlert() {
            document.getElementById('customAlert').style.display = 'none';
        }
    </script>
</body>
</html>