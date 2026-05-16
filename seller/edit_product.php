<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['seller_id'])) {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch product and check ownership
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
$stmt->execute([$product_id, $seller_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) {
    die('<div class="p-6 text-red-600 font-bold">Produit introuvable ou accès refusé.</div>');
}

// Fetch categories
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch images
$stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ?");
$stmt->execute([$product_id]);
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);
$primary_image = null;
$other_images = [];
foreach ($images as $img) {
    if ($img['is_primary']) {
        $primary_image = $img;
    } else {
        $other_images[] = $img;
    }
}

$success_message = $error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $status = $_POST['status'] ?? 'active';

    if ($name && $price > 0 && $stock >= 0) {
        try {
            $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category_id=?, status=? WHERE id=? AND seller_id=?");
            $stmt->execute([$name, $description, $price, $stock, $category_id ?: null, $status, $product_id, $seller_id]);

            // Handle primary image change
            if (!empty($_FILES['primary_image']['name'])) {
                $upload_dir = '../uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                if ($_FILES['primary_image']['error'] === UPLOAD_ERR_OK) {
                    $filename = uniqid('prod_', true) . '_' . basename($_FILES['primary_image']['name']);
                    $target = $upload_dir . $filename;
                    if (move_uploaded_file($_FILES['primary_image']['tmp_name'], $target)) {
                        // Remove old primary image from DB (and optionally from disk)
                        $pdo->prepare("DELETE FROM product_images WHERE product_id = ? AND is_primary = 1")->execute([$product_id]);
                        $stmt_img = $pdo->prepare("INSERT INTO product_images (product_id, image_url, is_primary) VALUES (?, ?, 1)");
                        $stmt_img->execute([$product_id, $filename]);
                    }
                }
            }
            // Handle new other images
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
            // Handle delete image
            if (!empty($_POST['delete_image'])) {
                $img_id = intval($_POST['delete_image']);
                $pdo->prepare("DELETE FROM product_images WHERE id = ? AND product_id = ?")->execute([$img_id, $product_id]);
            }
            $success_message = "Produit mis à jour avec succès.";
            // Refresh images
            $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ?");
            $stmt->execute([$product_id]);
            $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $primary_image = null;
            $other_images = [];
            foreach ($images as $img) {
                if ($img['is_primary']) {
                    $primary_image = $img;
                } else {
                    $other_images[] = $img;
                }
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la mise à jour: " . $e->getMessage();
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
    <title>Modifier le produit - BuyNet</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <?php include 'sidebar.php'; ?>
        <main class="flex-1 p-4 md:p-8 md:ml-64 mt-14 md:mt-0">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Modifier le produit</h1>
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
                    <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" class="w-full border rounded px-3 py-2" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Description</label>
                    <textarea name="description" class="w-full border rounded px-3 py-2"><?= htmlspecialchars($product['description']) ?></textarea>
                </div>
                <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Prix (DH) *</label>
                        <input type="number" name="price" step="0.01" min="0" value="<?= htmlspecialchars($product['price']) ?>" class="w-full border rounded px-3 py-2" required>
                    </div>
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Stock *</label>
                        <input type="number" name="stock" min="0" value="<?= htmlspecialchars($product['stock']) ?>" class="w-full border rounded px-3 py-2" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Catégorie</label>
                    <select name="category_id" class="w-full border rounded px-3 py-2">
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Statut</label>
                    <select name="status" class="w-full border rounded px-3 py-2">
                        <option value="active" <?= $product['status'] == 'active' ? 'selected' : '' ?>>Actif</option>
                        <option value="inactive" <?= $product['status'] == 'inactive' ? 'selected' : '' ?>>Inactif</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Image principale</label>
                    <?php if ($primary_image): ?>
                        <img src="../uploads/products/<?= htmlspecialchars($primary_image['image_url']) ?>" alt="" class="h-20 w-20 rounded object-cover border mb-2">
                    <?php else: ?>
                        <div class="h-20 w-20 rounded bg-gray-200 flex items-center justify-center mb-2">
                            <i class="fas fa-image text-gray-400"></i>
                        </div>
                    <?php endif; ?>
                    <input type="file" name="primary_image" accept="image/*" class="w-full">
                    <p class="text-xs text-gray-500 mt-1">Choisissez une nouvelle image principale pour remplacer l'actuelle.</p>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 font-semibold mb-2">Autres images</label>
                    <div class="flex flex-wrap gap-2 mb-2">
                        <?php foreach ($other_images as $img): ?>
                            <div class="relative group">
                                <img src="../uploads/products/<?= htmlspecialchars($img['image_url']) ?>" alt="" class="h-14 w-14 rounded object-cover border">
                                <button type="submit" name="delete_image" value="<?= $img['id'] ?>" class="absolute top-0 right-0 bg-red-600 text-white rounded-full p-1 text-xs opacity-80 group-hover:opacity-100"><i class="fas fa-times"></i></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="file" name="other_images[]" multiple accept="image/*" class="w-full">
                    <p class="text-xs text-gray-500 mt-1">Ajoutez de nouvelles images secondaires.</p>
                </div>
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition">Enregistrer les modifications</button>
            </form>
        </main>
    </div>
</body>
</html> 