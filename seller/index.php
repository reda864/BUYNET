<?php
// Start session
session_start();

// Check if seller is logged in
if (!isset($_SESSION['seller_id'])) {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit;
}

// Handle logout
if (isset($_GET['logout'])) {
    // Clear all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    header('Location: login.php');
    exit;
}

// Include Database Connection
require_once '../config/db.php';

try {
    // Get seller ID from session
    $seller_id = $_SESSION['seller_id'];
    
    // Fetch Seller Details
    $stmt = $pdo->prepare("SELECT first_name FROM sellers WHERE id = ?");
    $stmt->execute([$seller_id]);
    $sellerDetails = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // If seller doesn't exist, redirect to login
    if (!$sellerDetails) {
        $_SESSION = array();
        session_destroy();
        header('Location: login.php');
        exit;
    }

    // Total products
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ?");
    $stmt->execute([$seller_id]);
    $totalProducts = $stmt->fetchColumn();

    // Total orders (number of order_items for this seller's products)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE p.seller_id = ?
    ");
    $stmt->execute([$seller_id]);
    $totalOrders = $stmt->fetchColumn();

    // Total revenue (sum of price * quantity for this seller's products)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(oi.price * oi.quantity), 0)
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE p.seller_id = ?
    ");
    $stmt->execute([$seller_id]);
    $totalRevenue = $stmt->fetchColumn();

    // Recent orders (last 5 order items for this seller's products)
    $stmt = $pdo->prepare("
        SELECT oi.*, o.created_at as order_date, o.client_id, c.first_name as client_name, c.last_name as client_last_name, p.name as product_name
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        JOIN clients c ON o.client_id = c.id
        WHERE p.seller_id = ?
        ORDER BY o.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$seller_id]);
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log the error (in a production environment)
    // error_log('Database error: ' . $e->getMessage());
    
    // Set an error message
    $errorMessage = "Une erreur s'est produite. Veuillez réessayer plus tard.";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Tableau de Bord</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    .logout-link {
      position: absolute;
      right: 20px;
      top: 30px;
      font-size: 1.5rem;
    }
  </style>
</head>
<body class="bg-gray-100">
  <div class="flex min-h-screen">
  <?php include 'sidebar.php'; ?>
    

    <main class="flex-1 p-8">
      <?php if (isset($errorMessage)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
          <?php echo htmlspecialchars($errorMessage); ?>
        </div>
      <?php else: ?>
        <h1 class="text-3xl font-bold mb-6">Bienvenue, <?php echo htmlspecialchars($sellerDetails['first_name']); ?></h1>
        <div class="navbar">
          <a href="?logout" class="text-red-600 hover:text-red-800 logout-link">Logout</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
          <div class="bg-white p-6 rounded shadow">
            <h3 class="text-xl font-semibold text-gray-700 mb-2">Total Produits</h3>
            <p class="text-3xl font-bold text-indigo-600"><?php echo $totalProducts; ?></p>
          </div>
          <div class="bg-white p-6 rounded shadow">
            <h3 class="text-xl font-semibold text-gray-700 mb-2">Total Commandes</h3>
            <p class="text-3xl font-bold text-indigo-600"><?php echo $totalOrders; ?></p>
          </div>
        </div>

        <div class="bg-white p-6 rounded shadow">
          <h2 class="text-2xl font-semibold text-gray-800 mb-4">Commandes Récentes</h2>

          <?php if (count($recentOrders) > 0): ?>
            <ul class="space-y-2">
              <?php foreach ($recentOrders as $order): ?>
                <li class="p-4 border rounded hover:bg-gray-50 transition">
                  <p class="font-medium text-gray-700"><?php echo htmlspecialchars($order['product_name']); ?></p>
                  <p class="text-gray-600">Par: <?php echo htmlspecialchars($order['client_name']); ?> <?php echo htmlspecialchars($order['client_last_name']); ?> le <?php echo date('d/m/Y', strtotime($order['order_date'])); ?></p>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="text-gray-600">Aucune commande récente.</p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>