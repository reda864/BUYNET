<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['seller_id'])) {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Fetch categories for dropdown
try {
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

$success_message = $error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $status = 'inactive';

    if ($name && $price > 0 && $stock >= 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO products (seller_id, category_id, name, description, price, stock, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$seller_id, $category_id ?: null, $name, $description, $price, $stock, $status]);
            $product_id = $pdo->lastInsertId();

            // Handle primary image upload
            if (!empty($_FILES['primary_image']['name'])) {
                $upload_dir = '../uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                if ($_FILES['primary_image']['error'] === UPLOAD_ERR_OK) {
                    $filename = uniqid('prod_', true) . '_' . basename($_FILES['primary_image']['name']);
                    $target = $upload_dir . $filename;
                    if (move_uploaded_file($_FILES['primary_image']['tmp_name'], $target)) {
                        $stmt_img = $pdo->prepare("INSERT INTO product_images (product_id, image_url, is_primary) VALUES (?, ?, 1)");
                        $stmt_img->execute([$product_id, $filename]);
                    }
                }
            }
            // Handle other images upload
            if (!empty($_FILES['other_images']['name'][0])) {
                $upload_dir = '../uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                foreach ($_FILES['other_images']['tmp_name'] as $idx => $tmp_name) {
                    if ($_FILES['other_images']['error'][$idx] === UPLOAD_ERR_OK) {
                        $filename = uniqid('prod_', true) . '_' . basename($_FILES['other_images']['name'][$idx]);
                        $target = $upload_dir . $filename;
                        if (move_uploaded_file($tmp_name, $target)) {
                            $stmt_img = $pdo->prepare("INSERT INTO product_images (product_id, image_url, is_primary) VALUES (?, ?, 0)");
                            $stmt_img->execute([$product_id, $filename]);
                        }
                    }
                }
            }
            $success_message = "Produit ajouté avec succès.";
        } catch (PDOException $e) {
            $error_message = "Erreur lors de l'ajout: " . $e->getMessage();
        }
    } else {
        $error_message = "Veuillez remplir tous les champs obligatoires correctement.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un produit - BuyNet</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <?php include 'sidebar.php'; ?>
        <main class="flex-1 p-4 md:p-8 md:ml-64 mt-14 md:mt-0">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Ajouter un produit</h1>
            <?php if ($success_message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6">
                    <?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data" class="bg-white rounded-lg shadow p-6 max-w-2xl mx-auto">
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Nom du produit *</label>
                    <input type="text" name="name" class="w-full border rounded px-3 py-2" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Description</label>
                    <textarea name="description" class="w-full border rounded px-3 py-2"></textarea>
                </div>
                <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Prix (DH) *</label>
                        <input type="number" name="price" step="0.01" min="0" class="w-full border rounded px-3 py-2" required>
                    </div>
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Stock *</label>
                        <input type="number" name="stock" min="0" class="w-full border rounded px-3 py-2" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Catégorie</label>
                    <select name="category_id" class="w-full border rounded px-3 py-2">
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Image principale *</label>
                    <input type="file" name="primary_image" accept="image/*" class="w-full" required>
                    <p class="text-xs text-gray-500 mt-1">Choisissez l'image principale du produit.</p>
                </div>
                <div class="mb-6">
                    <label class="block text-gray-700 font-semibold mb-2">Autres images</label>
                    <input type="file" name="other_images[]" multiple accept="image/*" class="w-full">
                    <p class="text-xs text-gray-500 mt-1">Vous pouvez sélectionner plusieurs images secondaires.</p>
                </div>
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition">Ajouter le produit</button>
            </form>
        </main>
    </div>
</body>
</html> 