<?php
// Include Database Connection
require '../config/db.php';
session_start();

// Ensure the seller is logged in
if (!isset($_SESSION['seller_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Check if product_id is provided
if (!isset($_GET['product_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Product ID is required']);
    exit();
}

$product_id = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);

if ($product_id === false || $product_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid product ID']);
    exit();
}

try {
    // First verify that the product belongs to this seller
    $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND seller_id = ?");
    $stmt->execute([$product_id, $seller_id]);
    
    if ($stmt->rowCount() === 0) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'You are not authorized to view these images']);
        exit();
    }
    
    // Fetch all images for this product
    $stmt = $pdo->prepare("SELECT id, product_id, image_url, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, created_at ASC");
    $stmt->execute([$product_id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($images);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
