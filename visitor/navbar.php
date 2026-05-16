<?php

    $cartCount = 0;
    $wishlistCount = 0;

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BuyNet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .top-bar {
            padding: 10px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            background: #fff;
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
        
        /* Login Alert Styles */
        .login-alert-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s, visibility 0.3s;
        }
        
        .login-alert-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .login-alert {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 400px;
            padding: 20px;
            transform: translateY(-20px);
            transition: transform 0.3s;
        }
        
        .login-alert-overlay.active .login-alert {
            transform: translateY(0);
        }
        
        .login-alert-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .login-alert-icon {
            margin-right: 10px;
            color: #ffd000;
        }
        
        .login-alert-title {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }
        
        .login-alert-content {
            margin-bottom: 20px;
            color: #666;
        }
        
        .login-alert-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .login-alert-button {
            padding: 8px 16px;
            border-radius: 4px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
        }
        
        .login-alert-button-cancel {
            background-color: #f5f5f5;
            color: #666;
        }
        
        .login-alert-button-cancel:hover {
            background-color: #e5e5e5;
        }
        
        .login-alert-button-login {
            background-color: #ffd000;
            color: #000;
        }
        
        .login-alert-button-login:hover {
            background-color: #e6bc00;
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="social-links">
            <span>Suivez-nous</span>
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
        </div>
        <div class="top-right">
            <nav class="nav-links">
                    
                    <a href="../client/register.php"><i class="fas fa-user"></i> Se connecter</a>
                    <a href="../seller/register.php"><i class="fas fa-store"></i> Vendre</a>
            </nav>
        </div>
    </div>

    <header class="main-header">
        <a href="index.php" class="logo">BuyNet</a>
        <div class="search-bar">
            <input type="text" placeholder="Rechercher un produit...">
            <button class="search-button">
                <a href="products.php">
                    <i class="fas fa-search"></i>
                </a>
                
            </button>
        </div>
    </header>

    <!-- Login Alert Modal -->
    <div class="login-alert-overlay" id="loginAlertOverlay">
        <div class="login-alert">
            <div class="login-alert-header">
                <div class="login-alert-icon">
                    <i class="fas fa-user-lock"></i>
                </div>
                <h3 class="login-alert-title">Connexion requise</h3>
            </div>
            <div class="login-alert-content">
                <p>Veuillez vous connecter pour accéder à cette fonctionnalité. Créez un compte ou connectez-vous pour continuer.</p>
            </div>
            <div class="login-alert-buttons">
                <button class="login-alert-button login-alert-button-cancel" id="cancelLoginBtn">Annuler</button>
                <button class="login-alert-button login-alert-button-login" id="goToLoginBtn">Se connecter</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Get DOM elements
            const loginAlertOverlay = document.getElementById('loginAlertOverlay');
            const cancelLoginBtn = document.getElementById('cancelLoginBtn');
            const goToLoginBtn = document.getElementById('goToLoginBtn');
            
            // Get cart and wishlist buttons
            const cartButton = document.getElementById('cartButton');
            const wishlistButton = document.getElementById('wishlistButton');
            
            // Function to show the login alert
            function showLoginAlert() {
                loginAlertOverlay.classList.add('active');
            }
            
            // Function to hide the login alert
            function hideLoginAlert() {
                loginAlertOverlay.classList.remove('active');
            }
            
            // Function to redirect to login page
            function goToLogin() {
                window.location.href = '../client/register.php';
            }
            
            // Event listeners for the alert buttons
            cancelLoginBtn.addEventListener('click', hideLoginAlert);
            goToLoginBtn.addEventListener('click', goToLogin);
            
            // Close alert when clicking outside the alert
            loginAlertOverlay.addEventListener('click', function(event) {
                if (event.target === loginAlertOverlay) {
                    hideLoginAlert();
                }
            });
            
            // Add click event listeners to cart and wishlist buttons
            if (!<?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>) {
                if (cartButton) {
                    cartButton.addEventListener('click', function(e) {
                        e.preventDefault();
                        showLoginAlert();
                    });
                }
                
                if (wishlistButton) {
                    wishlistButton.addEventListener('click', function(e) {
                        e.preventDefault();
                        showLoginAlert();
                    });
                }
            }
        });
    </script>
</body>
</html>