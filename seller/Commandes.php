<?php
session_start();
require_once '../config/db.php';

// Ensure the vendor is logged in
if (!isset($_SESSION['seller_id'])) {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Handle order status update
if (isset($_POST['update_status']) && isset($_POST['order_item_id']) && isset($_POST['status'])) {
    $order_item_id = $_POST['order_item_id'];
    $status = $_POST['status'];
    try {
        // Update status in order_items table
        $stmt = $pdo->prepare("UPDATE order_items SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_item_id]);
        $success_message = "Statut de la commande mis à jour.";
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la mise à jour: " . $e->getMessage();
    }
}

// Fetch orders for products sold by this seller
try {
    $stmt = $pdo->prepare("
        SELECT oi.*, o.created_at as order_date, o.status as order_status, o.client_id, c.first_name as client_name, c.last_name as client_last_name, p.name as product_name
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        JOIN clients c ON o.client_id = c.id
        WHERE p.seller_id = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$seller_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Erreur: " . $e->getMessage();
    $orders = [];
}

// Status translation map
$status_translations = [
    'pending' => 'En attente',
    'processing' => 'En cours',
    'shipped' => 'Expédiée',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Commandes - BuyNet</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    .status-badge {
      display: inline-block;
      padding: 0.25rem 0.5rem;
      border-radius: 9999px;
      font-size: 0.75rem;
      font-weight: 500;
    }
    .status-pending {
      background-color: #FEF3C7;
      color: #92400E;
    }
    .status-processing {
      background-color: #DBEAFE;
      color: #1E40AF;
    }
    .status-shipped {
      background-color: #E0E7FF;
      color: #3730A3;
    }
    .status-delivered {
      background-color: #D1FAE5;
      color: #065F46;
    }
    .status-cancelled {
      background-color: #FEE2E2;
      color: #B91C1C;
    }
  </style>
</head>
<body class="bg-gray-100">
  <div class="flex min-h-screen">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>
    
    <!-- Mobile menu button -->
    <main class="flex-1 p-4 md:p-8 md:ml-64 mt-14 md:mt-0">

    <div class="md:hidden fixed top-0 left-0 z-50 w-full bg-gray-800 text-white p-4 flex justify-between items-center">
      <h2 class="text-xl font-bold">BuyNet Vendor</h2>
      <button id="mobileMenuBtn" class="text-white focus:outline-none">
        <i class="fas fa-bars text-xl"></i>
      </button>
    </div>

    <!-- Mobile menu -->
    <div id="mobileMenu" class="md:hidden fixed top-14 left-0 z-40 w-full bg-gray-800 text-white p-4 hidden">
      <nav class="space-y-4">
        <a href="index.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition">
          <i class="fas fa-tachometer-alt mr-2"></i> Tableau de bord
        </a>
        <a href="GestionProduits.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition">
          <i class="fas fa-box mr-2"></i> Produits
        </a>
        <a href="Commandes.php" class="block px-4 py-2 bg-gray-700 rounded transition">
          <i class="fas fa-shopping-cart mr-2"></i> Commandes
        </a>
        <div class="pt-4 mt-4 border-t border-gray-700">
          <a href="?logout" class="block px-4 py-2 text-red-400 hover:text-red-300 rounded transition">
            <i class="fas fa-sign-out-alt mr-2"></i> Déconnexion
          </a>
        </div>
      </nav>
    </div>

    <!-- Main content -->
    <main class="flex-1 p-4 md:p-8 md:ml-0 mt-14 md:mt-0">
      <?php if (isset($success_message)): ?>
        <div id="successAlert" class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow">
          <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <span><?= htmlspecialchars($success_message); ?></span>
          </div>
          <button onclick="document.getElementById('successAlert').style.display='none'" class="absolute top-0 right-0 mt-4 mr-4 text-green-700">
            <i class="fas fa-times"></i>
          </button>
        </div>
      <?php endif; ?>
      
      <?php if (isset($error_message)): ?>
        <div id="errorAlert" class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow">
          <div class="flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <span><?= htmlspecialchars($error_message); ?></span>
          </div>
          <button onclick="document.getElementById('errorAlert').style.display='none'" class="absolute top-0 right-0 mt-4 mr-4 text-red-700">
            <i class="fas fa-times"></i>
          </button>
        </div>
      <?php endif; ?>

      <div class="flex flex-col md:flex-row items-center justify-between mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mb-4 md:mb-0">Gestion des Commandes</h1>
        <div class="flex space-x-2">
          <button onclick="window.print()" class="bg-gray-600 text-white px-4 py-2 rounded flex items-center hover:bg-gray-700 transition">
            <i class="fas fa-print mr-2"></i> Imprimer
          </button>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full">
            <thead>
              <tr class="bg-gray-800 text-white">
                <th class="px-4 py-3 text-left">Produit</th>
                <th class="px-4 py-3 text-left">Client</th>
                <th class="px-4 py-3 text-center">Quantité</th>
                <th class="px-4 py-3 text-right">Montant</th>
                <th class="px-4 py-3 text-center">Date</th>
                <th class="px-4 py-3 text-center">Statut</th>
                <th class="px-4 py-3 text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($orders)): ?>
                <tr>
                  <td colspan="7" class="px-4 py-6 text-center text-gray-500">
                    <i class="fas fa-shopping-cart text-gray-300 text-4xl mb-3"></i>
                    <p>Aucune commande trouvée.</p>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($orders as $order): ?>
                  <tr class="border-b hover:bg-gray-50 transition">
                    <td class="px-4 py-3 font-medium"><?= htmlspecialchars($order['product_name']) ?></td>
                    <td class="px-4 py-3">
                      <div class="font-medium"><?= htmlspecialchars($order['client_name']) . ' ' . htmlspecialchars($order['client_last_name']) ?></div>
                    </td>
                    <td class="px-4 py-3 text-center"><?= $order['quantity'] ?></td>
                    <td class="px-4 py-3 text-right font-medium"><?= number_format($order['price'] * $order['quantity'], 2, ',', ' ') . " DH" ?></td>
                    <td class="px-4 py-3 text-center whitespace-nowrap"><?= date('d/m/Y H:i', strtotime($order['order_date'])) ?></td>
                    <td class="px-4 py-3 text-center">
                      <span class="status-badge status-<?= $order['order_status'] ?>">
                        <?= isset($status_translations[$order['order_status']]) ? $status_translations[$order['order_status']] : ucfirst($order['order_status']) ?>
                      </span>
                    </td>
                    <td class="px-4 py-3">
                      <form method="POST" class="flex items-center justify-center space-x-2">
                        <input type="hidden" name="order_item_id" value="<?= $order['id'] ?>">
                        <select name="status" class="border rounded px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                          <option value="pending" <?= $order['order_status'] == 'pending' ? 'selected' : '' ?>>En attente</option>
                          <option value="processing" <?= $order['order_status'] == 'processing' ? 'selected' : '' ?>>En cours</option>
                          <option value="shipped" <?= $order['order_status'] == 'shipped' ? 'selected' : '' ?>>Expédiée</option>
                          <option value="delivered" <?= $order['order_status'] == 'delivered' ? 'selected' : '' ?>>Livrée</option>
                          <option value="cancelled" <?= $order['order_status'] == 'cancelled' ? 'selected' : '' ?>>Annulée</option>
                        </select>
                        <button type="submit" name="update_status" class="bg-indigo-600 text-white px-3 py-1 rounded text-sm hover:bg-indigo-700 transition">
                          <i class="fas fa-check"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <script>
    // Mobile menu toggle
    document.getElementById('mobileMenuBtn').addEventListener('click', function() {
      const mobileMenu = document.getElementById('mobileMenu');
      if (mobileMenu.classList.contains('hidden')) {
        mobileMenu.classList.remove('hidden');
      } else {
        mobileMenu.classList.add('hidden');
      }
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
      const successAlert = document.getElementById('successAlert');
      const errorAlert = document.getElementById('errorAlert');
      
      if (successAlert) {
        successAlert.style.display = 'none';
      }
      
      if (errorAlert) {
        errorAlert.style.display = 'none';
      }
    }, 5000);
  </script>
</body>
</html>