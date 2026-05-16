<?php
// Start output buffering
ob_start();

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php';
// Fetch active advertisements
$stmt = $pdo->query("SELECT * FROM advertisements WHERE status='active' ORDER BY created_at DESC");
$ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Fetch 4 random products
$stmt = $pdo->query("SELECT p.*, pi.image_url, c.name as category_name, s.shop_name 
                     FROM products p 
                     LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                     LEFT JOIN categories c ON p.category_id = c.id
                     LEFT JOIN sellers s ON p.seller_id = s.id
                     WHERE p.status = 'active'
                     ORDER BY RAND() LIMIT 4");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <title>BuyNet</title>
    <style>
        body {
            width: 100%;
            overflow-x: hidden;
            zoom: 1;
        }
        .container-fluid {
            max-width: 100%;
            padding: 0 15px;
        }
        @media screen and (max-width: 1200px) {
            body {
                zoom: 0.9;
            }
        }
        @media screen and (max-width: 992px) {
            body {
                zoom: 0.8;
            }
        }
    </style>
</head>
<body>
    <div> <?php include 'navbar.php' ?> </div>
    <div> <?php include 'sidebar.php' ?> </div>
    <div> <?php include '../visitor/categories.php' ?> </div>
    <div> <?php include 'info.php' ?> </div>
    <div> <?php include '../client/ads.php' ?> </div>
    <div> <?php include 'produit-vedette.php' ?> </div>
    <div> <?php include '../visitor/footer.php' ?> </div>
    
</body>
</html> 