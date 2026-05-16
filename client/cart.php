<?php
// Start the session if not already started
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

// Ensure user is logged in
$userId = $_SESSION['user_id'] ?? null;
$cartItems = [];

if ($userId) {
    // Fetch from database (as before)
    $stmt = $pdo->prepare("
        SELECT c.id, c.quantity, p.id AS product_id, p.name, p.price,
               COALESCE(pi.image_url, 'default-product.jpg') AS image_url, p.stock
        FROM carts c
        JOIN products p ON c.product_id = p.id
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
        WHERE c.client_id = ?
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fetch from session for guests
    $cart = $_SESSION['cart'] ?? [];
    if (!empty($cart)) {
        $ids = array_keys($cart);
        $in  = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("
            SELECT id AS product_id, name, price, stock,
                   (SELECT image_url FROM product_images WHERE product_id = products.id AND is_primary = 1 LIMIT 1) AS image_url
            FROM products
            WHERE id IN ($in)
        ");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Add quantity from session
        foreach ($products as $prod) {
            $prod['quantity'] = $cart[$prod['product_id']];
            $cartItems[] = $prod;
        }
    }
}

// Calculate total price
$total = array_reduce($cartItems, function($carry, $item) {
    return $carry + ($item['price'] * $item['quantity']);
}, 0);

// Handle remove item from cart
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['action']) && $_POST['action'] === 'removeItem' &&
    isset($_POST['item_id'])
) {
    $itemId = $_POST['item_id'];
    $userId = $_SESSION['user_id'] ?? null;
    if ($userId) {
        // Remove from database using cart item ID
        $stmt = $pdo->prepare('DELETE FROM carts WHERE id = ? AND client_id = ?');
        $stmt->execute([$itemId, $userId]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'success', 'message' => 'Produit supprimé du panier.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Impossible de supprimer le produit.']);
        }
    } else {
        // Remove from session using product ID
        if (isset($_SESSION['cart'][$itemId])) {
            unset($_SESSION['cart'][$itemId]);
            echo json_encode(['status' => 'success', 'message' => 'Produit supprimé du panier.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Produit non trouvé dans le panier.']);
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier - BuyNet</title>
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
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }
        .cart-table th, .cart-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .cart-table th {
            background-color: #232f3e;
            color: white;
        }
        .cart-table tr {
            transition: box-shadow 0.2s, background 0.2s;
        }
        .cart-table tbody tr:hover {
            background: #f9fafb;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .cart-product-cell {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .cart-image {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.07);
            background: #fff;
        }
        .cart-product-name {
            font-weight: 600;
            color: #232f3e;
            font-size: 1.1em;
        }
        .quantity-input {
            width: 60px;
            padding: 7px;
            border: 1.5px solid #bbb;
            border-radius: 7px;
            font-size: 1em;
            text-align: center;
            background: #f8fafc;
        }
        .remove-btn {
            background: linear-gradient(90deg, #ff5858 0%, #ff7b7b 100%);
            color: white;
            border: none;
            padding: 7px 14px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 500;
            font-size: 1em;
            box-shadow: 0 1px 4px rgba(255,91,91,0.08);
            transition: background 0.2s;
        }
        .remove-btn:hover {
            background: linear-gradient(90deg, #ff3333 0%, #ff5858 100%);
        }
        .btn-detail {
            background: #e6eaf0;
            color: #232f3e;
            border-radius: 7px;
            padding: 7px 14px;
            font-weight: 500;
            font-size: 1em;
            margin-right: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            transition: background 0.2s;
        }
        .btn-detail:hover {
            background: #ffd000;
            color: #232f3e;
        }
        .cart-total {
            margin-top: 20px;
            text-align: right;
            font-size: 1.2em;
            font-weight: bold;
        }
        .checkout-btn {
            display: inline-block;
            background-color: #ffd000;
            color: #232f3e;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .checkout-btn:hover {
            background-color: #e6bb00;
        }
        .empty-cart {
            text-align: center;
            padding: 40px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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
        @media (max-width: 700px) {
            .cart-table, .cart-table thead, .cart-table tbody, .cart-table th, .cart-table td, .cart-table tr {
                display: block;
            }
            .cart-table th {
                display: none;
            }
            .cart-table td {
                border: none;
                padding: 10px 0;
            }
            .cart-product-cell {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <h1>Votre Panier</h1>
        <?php if (count($cartItems) > 0): ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Prix</th>
                        <th>Quantité</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <?php
                        $imgPath = (!empty($item['image_url']) && file_exists("../uploads/products/" . $item['image_url']))
                            ? "../uploads/products/" . e($item['image_url'])
                            : "../assets/img/placeholder.jpg";
                        ?>
                        <tr data-product-id="<?= $item['product_id'] ?>" data-price="<?= $item['price'] ?>">
                            <td>
                                <div class="cart-product-cell">
                                    <img src="<?= $imgPath ?>" alt="<?= e($item['name']) ?>" class="cart-image">
                                    <span class="cart-product-name"><?= e($item['name']) ?></span>
                                </div>
                            </td>
                            <td><?= formatPrice($item['price']) ?></td>
                            <td>
                                <input type="number" class="quantity-input" value="<?= $item['quantity'] ?>" min="1" data-id="<?= $item['id'] ?? $item['product_id'] ?>">
                            </td>
                            <td class="row-total"><?= formatPrice($item['price'] * $item['quantity']) ?></td>
                            <td>
                                <a href="product-detail.php?id=<?= $item['product_id'] ?>" class="btn btn-detail" style="margin-bottom:5px;display:inline-block;">
                                    <i class="fas fa-eye"></i> Voir plus
                                </a>
                                <button class="remove-btn" data-id="<?= $item['id'] ?? $item['product_id'] ?>">Supprimer</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="cart-total">
                Total: <?= formatPrice($total) ?>
            </div>
            <a href="checkout.php" class="checkout-btn">Procéder au paiement</a>
        <?php else: ?>
            <div class="empty-cart">
                <p>Votre panier est vide.</p>
                <a href="index.php" class="continue-shopping">Continuer vos achats</a>
            </div>
        <?php endif; ?>
        <a href="index.php" class="continue-shopping">
            <i class="fas fa-arrow-left"></i> Retourner à la boutique
        </a>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const quantityInputs = document.querySelectorAll('.quantity-input');
            const removeBtns = document.querySelectorAll('.remove-btn');

            function formatPrice(price) {
                return price.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' DH';
            }

            function recalculateTotals() {
                let total = 0;
                document.querySelectorAll('tr[data-product-id]').forEach(row => {
                    const price = parseFloat(row.dataset.price);
                    const qty = parseInt(row.querySelector('.quantity-input').value);
                    const rowTotal = price * qty;
                    row.querySelector('.row-total').textContent = formatPrice(rowTotal);
                    total += rowTotal;
                });
                document.querySelector('.cart-total').textContent = 'Total: ' + formatPrice(total);
            }

            quantityInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const itemId = this.dataset.id;
                    const newQuantity = this.value;
                    // Update row and cart total instantly
                    recalculateTotals();
                    // Then send to server
                    fetch('cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=updateQuantity&item_id=${encodeURIComponent(itemId)}&quantity=${encodeURIComponent(newQuantity)}`
                    }).then(response => response.json())
                      .then(data => {
                          if (data.status !== 'success') {
                              alert(data.message);
                          }
                      }).catch(error => console.error('Erreur:', error));
                });
            });

            removeBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const itemId = this.dataset.id;
                    fetch('cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=removeItem&item_id=${encodeURIComponent(itemId)}`
                    }).then(response => response.json())
                      .then(data => {
                          if (data.status === 'success') {
                              location.reload();
                          } else {
                              alert(data.message);
                          }
                      }).catch(error => console.error('Erreur:', error));
                });
            });
        });
    </script>
</body>
</html>