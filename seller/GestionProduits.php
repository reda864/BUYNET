<?php
session_start();
require_once '../config/db.php';

// Ensure the seller is logged in
if (!isset($_SESSION['seller_id'])) {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Handle product deletion
if (isset($_POST['delete_product'])) {
    $product_id = $_POST['product_id'];
    
    try {
        // First check if the product belongs to this seller
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND seller_id = ?");
        $stmt->execute([$product_id, $seller_id]);
        
        if ($stmt->rowCount() > 0) {
            // Delete the product
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $success_message = "Produit supprimé avec succès.";
        } else {
            $error_message = "Vous n'êtes pas autorisé à supprimer ce produit.";
        }
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la suppression: " . $e->getMessage();
    }
}

// Fetch seller's products and their images
try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.seller_id = ? ORDER BY p.created_at DESC");
    $stmt->execute([$seller_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Fetch images for all products
    $product_images = [];
    if ($products) {
        $ids = array_column($products, 'id');
        $in  = str_repeat('?,', count($ids) - 1) . '?';
        $stmt_img = $pdo->prepare("SELECT * FROM product_images WHERE product_id IN ($in)");
        $stmt_img->execute($ids);
        foreach ($stmt_img->fetchAll(PDO::FETCH_ASSOC) as $img) {
            $product_images[$img['product_id']][] = $img;
        }
    }
} catch (PDOException $e) {
    $error_message = "Erreur: " . $e->getMessage();
    $products = [];
    $product_images = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestion des Produits - BuyNet</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100">
  <div class="flex min-h-screen">
        <?php include 'sidebar.php'; ?>
        
        <!-- Main content -->
        <main class="flex-1 p-4 md:p-8 md:ml-64 mt-14 md:mt-0">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-gray-800">Gestion des Produits</h1>
                <a href="add_product.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                    <i class="fas fa-plus mr-2"></i> Ajouter un produit
                </a>
    </div>

      <?php if (isset($success_message)): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6">
                    <?= htmlspecialchars($success_message) ?>
        </div>
      <?php endif; ?>
      
      <?php if (isset($error_message)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">
                    <?= htmlspecialchars($error_message) ?>
        </div>
      <?php endif; ?>
      
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nom</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Catégorie</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Prix</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($products)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                                        Aucun produit trouvé. <a href="add_product.php" class="text-blue-600 hover:text-blue-800">Ajoutez votre premier produit</a>
                                    </td>
                                </tr>
                            <?php else: ?>
          <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php
                                            $imgs = $product_images[$product['id']] ?? [];
                                            $primary = null;
                                            $others = [];
                                            foreach ($imgs as $img) {
                                                if ($img['is_primary']) {
                                                    $primary = $img;
                                                } else {
                                                    $others[] = $img;
                                                }
                                            }
                                            ?>
                                            <?php if ($primary): ?>
                                                <img src="../uploads/products/<?= htmlspecialchars($primary['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="h-14 w-14 rounded object-cover border mb-1">
        <?php else: ?>
                                                <div class="h-14 w-14 rounded bg-gray-200 flex items-center justify-center mb-1">
                                                    <i class="fas fa-image text-gray-400"></i>
          </div>
        <?php endif; ?>
                                            <?php if ($others): ?>
                                                <div class="flex space-x-1 mt-1">
                                                    <?php foreach ($others as $img): ?>
                                                        <img src="../uploads/products/<?= htmlspecialchars($img['image_url']) ?>" alt="" class="h-7 w-7 rounded object-cover border">
    <?php endforeach; ?>
          </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= htmlspecialchars($product['name']) ?>
        </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                                <?= htmlspecialchars($product['category_name'] ?? 'Non catégorisé') ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?= number_format($product['price'], 2, ',', ' ') ?> DH
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?= $product['stock'] ?>
                                        </td>
                                        
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <a href="edit_product.php?id=<?= $product['id'] ?>" 
                                               class="text-indigo-600 hover:text-indigo-900 mr-3">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                <button type="submit" name="delete_product" 
                                                        class="text-red-600 hover:text-red-900"
                                                        onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">
                                                    <i class="fas fa-trash"></i>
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
</body>
</html>