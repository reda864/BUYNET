<?php
// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include the database connection file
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

// Ensure user is logged in
$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    echo "<script>alert('Veuillez vous connecter pour accéder à la page de paiement.'); window.location.href = 'login.php';</script>";
    exit();
}

// Fetch cart items for the logged-in user
$stmt = $pdo->prepare("
    SELECT c.quantity, p.name, p.price
    FROM carts c
    JOIN products p ON c.product_id = p.id
    WHERE c.client_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total price
$total = array_reduce($cartItems, function($carry, $item) {
    return $carry + ($item['price'] * $item['quantity']);
}, 0);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Insert into orders table (only existing columns)
        $stmt = $pdo->prepare("INSERT INTO orders (client_id, total_amount, status, created_at) VALUES (?, ?, ?, NOW())");
        $status = 'pending';
        $stmt->execute([
            $userId,
            $total,
            $status
        ]);
        $orderId = $pdo->lastInsertId();

        // Insert each cart item into order_items
        $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $cartStmt = $pdo->prepare("SELECT c.product_id, c.quantity, p.price FROM carts c JOIN products p ON c.product_id = p.id WHERE c.client_id = ?");
        $cartStmt->execute([$userId]);
        $cartRows = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($cartRows as $row) {
            $stmtItem->execute([
                $orderId,
                $row['product_id'],
                $row['quantity'],
                $row['price']
            ]);
        }

        // Clear the user's cart
        $pdo->prepare("DELETE FROM carts WHERE client_id = ?")->execute([$userId]);

        $pdo->commit();

        echo "<script>alert('Commande passée avec succès!'); window.location.href = 'index.php';</script>";
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('Erreur lors de la sauvegarde de la commande: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement - BuyNet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f5f5;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }
        h1 {
            color: #232f3e;
            margin-bottom: 30px;
            text-align: center;
        }
        .checkout-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        .form-section, .order-summary {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        input[type="text"], input[type="email"], input[type="tel"], select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        .payment-methods {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        .payment-method {
            flex: 1;
            text-align: center;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .payment-method:hover, .payment-method.selected {
            border-color: #ffd000;
            background-color: #fffbeb;
        }
        .payment-method i {
            font-size: 24px;
            margin-bottom: 10px;
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .total {
            font-weight: bold;
            font-size: 1.2em;
            margin-top: 20px;
            text-align: right;
        }
        .submit-btn {
            background-color: #ffd000;
            color: #232f3e;
            border: none;
            padding: 15px 30px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }
        .submit-btn:hover {
            background-color: #e6bb00;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Finaliser votre commande</h1>
        <form id="checkout-form" method="POST" action="">
            <div class="checkout-grid">
                <div class="form-section">
                    <h2>Informations de livraison</h2>
                    <div class="form-group">
                        <label for="name">Nom complet</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Téléphone</label>
                        <input type="tel" id="phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Adresse</label>
                        <input type="text" id="address" name="address" required>
                    </div>
                    <div class="form-group">
                        <label for="city">Ville</label>
                        <input type="text" id="city" name="city" required>
                    </div>
                    <div class="form-group">
                        <label for="postal_code">Code postal</label>
                        <input type="text" id="postal_code" name="postal_code" required>
                    </div>
                    <h2>Méthode de paiement</h2>
                    <div class="payment-methods">
                        <div class="payment-method" data-method="card">
                            <i class="fas fa-credit-card"></i>
                            <div>Carte bancaire</div>
                        </div>
                        <div class="payment-method" data-method="paypal">
                            <i class="fab fa-paypal"></i>
                            <div>PayPal</div>
                        </div>
                        <div class="payment-method" data-method="cash">
                            <i class="fas fa-money-bill-wave"></i>
                            <div>Paiement à la livraison</div>
                        </div>
                    </div>
                    <input type="hidden" id="payment_method" name="payment_method" required>
                </div>
                <div class="order-summary">
                    <h2>Récapitulatif de la commande</h2>
                    <?php foreach ($cartItems as $item): ?>
                        <div class="order-item">
                            <span><?= e($item['name']) ?> (x<?= $item['quantity'] ?>)</span>
                            <span><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="total">
                        Total: <?= formatPrice($total) ?>
                    </div>
                    <button type="submit" class="submit-btn">Confirmer la commande</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('checkout-form');
            const paymentMethods = document.querySelectorAll('.payment-method');
            const paymentMethodInput = document.getElementById('payment_method');

            paymentMethods.forEach(method => {
                method.addEventListener('click', function() {
                    paymentMethods.forEach(m => m.classList.remove('selected'));
                    this.classList.add('selected');
                    paymentMethodInput.value = this.dataset.method;
                });
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                if (validateForm()) {
                    this.submit();
                }
            });

            function validateForm() {
                let isValid = true;
                const requiredFields = form.querySelectorAll('[required]');
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.style.borderColor = 'red';
                    } else {
                        field.style.borderColor = '';
                    }
                });

                if (!paymentMethodInput.value) {
                    isValid = false;
                    alert('Veuillez sélectionner une méthode de paiement.');
                }

                return isValid;
            }
        });
    </script>
</body>
</html>