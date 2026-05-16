<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php'; 
// Initialize cart and wishlist if not set
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['wishlist'])) $_SESSION['wishlist'] = [];

$action = $_POST['action'] ?? '';
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$userId = $_SESSION['user_id'] ?? null;

if ($action === 'cart' && $product_id) {
    if ($userId) {
        // Store in database for logged-in users
        $stmt = $pdo->prepare("SELECT quantity FROM carts WHERE client_id = ? AND product_id = ?");
        $stmt->execute([$userId, $product_id]);
        $existingCart = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingCart) {
            // Update quantity if product already in cart
            $stmt = $pdo->prepare("UPDATE carts SET quantity = quantity + 1 WHERE client_id = ? AND product_id = ?");
            $stmt->execute([$userId, $product_id]);
        } else {
            // Insert new cart item with quantity 1
            $stmt = $pdo->prepare("INSERT INTO carts (client_id, product_id, quantity) VALUES (?, ?, 1)");
            $stmt->execute([$userId, $product_id]);
        }
    } else {
        // Fallback to session for guests
        if (!isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] = 1;
        } else {
            $_SESSION['cart'][$product_id]++;
        }
    }
    echo json_encode(['success' => true, 'message' => 'Produit ajouté au panier !']);
    exit;
}

// Handle quantity update
if ($action === 'updateQuantity' && isset($_POST['item_id']) && isset($_POST['quantity'])) {
    $itemId = $_POST['item_id'];
    $quantity = max(1, intval($_POST['quantity'])); // Ensure minimum quantity is 1
    
    if ($userId) {
        // Update quantity in database
        $stmt = $pdo->prepare("UPDATE carts SET quantity = ? WHERE id = ? AND client_id = ?");
        $stmt->execute([$quantity, $itemId, $userId]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'success', 'message' => 'Quantité mise à jour.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Impossible de mettre à jour la quantité.']);
        }
    } else {
        // Update quantity in session
        if (isset($_SESSION['cart'][$itemId])) {
            $_SESSION['cart'][$itemId] = $quantity;
            echo json_encode(['status' => 'success', 'message' => 'Quantité mise à jour.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Produit non trouvé dans le panier.']);
        }
    }
    exit;
}

if ($action === 'wishlist' && $product_id) {
    if ($userId) {
        // Store in database for logged-in users
        $stmt = $pdo->prepare("SELECT id FROM wishlists WHERE client_id = ? AND product_id = ?");
        $stmt->execute([$userId, $product_id]);
        if ($stmt->rowCount() == 0) {
            $insert = $pdo->prepare("INSERT INTO wishlists (client_id, product_id) VALUES (?, ?)");
            $insert->execute([$userId, $product_id]);
        }
        echo json_encode(['success' => true, 'message' => 'Produit ajouté à la liste de souhaits !']);
    } else {
        // Fallback to session for guests
        $_SESSION['wishlist'][$product_id] = 1;
        echo json_encode(['success' => true, 'message' => 'Produit ajouté à la liste de souhaits (session) !']);
    }
    exit;
}

if ($action === 'review' && $product_id && isset($_POST['rating'], $_POST['comment'])) {
    $client_id = $_SESSION['user_id'] ?? null;
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    if (!$client_id) {
        echo json_encode(['success' => false, 'message' => 'Vous devez être connecté.']);
        exit;
    }
    if ($rating < 1 || $rating > 5 || !$comment) {
        echo json_encode(['success' => false, 'message' => 'Note ou commentaire invalide.']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO reviews (client_id, product_id, rating, comment, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->execute([$client_id, $product_id, $rating, $comment]);
    echo json_encode(['success' => true, 'message' => 'Avis soumis pour validation.']);
    exit;
}

if ($action === 'delete_review' && isset($_POST['review_id'])) {
    $review_id = intval($_POST['review_id']);
    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) {
        echo json_encode(['success' => false, 'message' => 'Non autorisé.']);
        exit;
    }
    // Get the product_id and seller_id for this review
    $stmt = $pdo->prepare("SELECT r.product_id, p.seller_id FROM reviews r JOIN products p ON r.product_id = p.id WHERE r.id = ?");
    $stmt->execute([$review_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || $row['seller_id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'Non autorisé.']);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([$review_id]);
    echo json_encode(['success' => true, 'message' => 'Avis supprimé.']);
    exit;
}

// Default response
echo json_encode(['success' => false, 'message' => 'Action inconnue ou ID produit manquant.']); 