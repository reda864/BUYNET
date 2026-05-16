<?php

// Start output buffering
ob_start();

// Include database connection
require_once '../config/db.php';

// Initialize variables
$cartCount = 0;
$wishlistCount = 0;
$firstName = '';

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    try {
        $clientId = $_SESSION['user_id'];
        
        // Get cart count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM carts WHERE client_id = ?");
        $stmt->execute([$clientId]);
        $cartCount = $stmt->fetchColumn() ?: 0;
        
        // Get wishlist count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlists WHERE client_id = ?");
        $stmt->execute([$clientId]);
        $wishlistCount = $stmt->fetchColumn() ?: 0;
        
        // Get user's first name
        $stmt = $pdo->prepare("SELECT first_name FROM clients WHERE id = ?");
        $stmt->execute([$clientId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $firstName = htmlspecialchars($user['first_name']);
        } else {
            $firstName = "Utilisateur";
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        // Don't show error to user, just use default values
    }
}
?>
<style>
    .top-bar {
        padding: 10px 50px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #eee;
    }
    .social-links {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    .social-links span {
        color: #666;
        font-size: 14px;
    }
    .social-links a {
        color: #666;
        text-decoration: none;
        transition: color 0.3s;
    }
    .social-links a:hover {
        color: #000;
    }
    .top-right {
        display: flex;
        gap: 20px;
        align-items: center;
    }
    .main-header {
        padding: 20px 50px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(45deg, #f9f9f9, #ffffff);
    }
    .logo {
        font-size: 32px;
        font-weight: bold;
        color: #333;
        text-decoration: none;
    }
    .logo:hover {
        color: #ffd000;
    }
    .search-bar {
        flex: 1;
        max-width: 600px;
        margin: 0 40px;
        position: relative;
    }
    .search-bar input {
        width: 100%;
        padding: 12px 20px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
        background-color: #f5f5f5;
    }
    .search-button {
        position: absolute;
        right: 0;
        top: 0;
        height: 100%;
        width: 50px;
        background-color: #ffd000;
        border: none;
        border-radius: 0 5px 5px 0;
        cursor: pointer;
    }
    .icons-right {
        display: flex;
        gap: 20px;
        align-items: center;
    }
    .icon-button {
        display: flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
        color: #333;
        transition: all 0.3s ease-in-out;
    }
    .icon-button:hover {
        color: #ffd000;
        transform: scale(1.1);
    }
    .counter {
        background-color: #ffd000;
        color: #000;
        padding: 2px 6px;
        border-radius: 50%;
        font-size: 12px;
        transition: background-color 0.3s ease-in-out;
    }
    .icon-button:hover .counter {
        background-color: #333;
        color: #fff;
    }
    .nav-links {
        display: flex;
        gap: 1rem;
        align-items: center;
    }
    .nav-links a {
        color: black;
        text-decoration: none;
        padding: 0.75rem 1rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        position: relative;
        transition: all 0.3s ease;
    }
    .nav-links a:hover {
        color: #fbbf24;
    }
    .nav-links a::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        width: 0;
        height: 2px;
        background: #fbbf24;
        transition: all 0.3s ease;
        transform: translateX(-50%);
    }
</style>

<div class="top-bar">
    <div class="social-links">
        <span>Suivez-nous</span>
        <a href="#"><i class="fab fa-facebook-f"></i></a>
        <a href="#"><i class="fab fa-instagram"></i></a>
    </div>
    <div class="top-right">
        <nav class="nav-links">
            <?php if (isset($_SESSION['user_id'])) : ?>
                <a href="profile.php"><i class="fas fa-user-circle"></i> <?= $firstName ?></a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            <?php endif; ?>
        </nav>
    </div>
</div>
<header class="main-header">
    <a href="index.php" class="logo">BuyNet</a>
    <div class="search-bar">
        <input type="text" placeholder="Rechercher des produits...">
        <button class="search-button">
            <a href="products.php">
                <i class="fas fa-search"></i>
            </a>
        </button>
    </div>
    <div class="icons-right">
        <a href="wishlist.php" class="icon-button">
            <i class="far fa-heart"></i>
            <span class="counter"><?= $wishlistCount ?></span>
            <span class="d-none d-md-inline">Liste de souhaits</span>
        </a>
        <a href="cart.php" class="icon-button">
            <i class="fas fa-shopping-cart"></i>
            <span class="counter"><?= $cartCount ?></span>
            <span class="d-none d-md-inline">Mon panier</span>
        </a>
    </div>
</header>
<?php
// End output buffering and send output
ob_end_flush();
?> 