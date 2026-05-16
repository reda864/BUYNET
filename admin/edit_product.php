<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch product details
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: products.php');
    exit();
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
            $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category_id=?, status=? WHERE id=?");
            $stmt->execute([$name, $description, $price, $stock, $category_id ?: null, $status, $product_id]);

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

include 's.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Modifier le Produit</h1>
    <div class="btn-group">
        <a href="products.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour aux Produits
        </a>
    </div>
</div>

<?php if ($success_message): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($success_message) ?>
    </div>
<?php endif; ?>

<?php if ($error_message): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error_message) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nom du produit *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="price" class="form-label">Prix (DH) *</label>
                                <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" value="<?= htmlspecialchars($product['price']) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="stock" class="form-label">Stock *</label>
                                <input type="number" class="form-control" id="stock" name="stock" min="0" value="<?= htmlspecialchars($product['stock']) ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Catégorie</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label">Statut</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" <?= $product['status'] == 'active' ? 'selected' : '' ?>>Actif</option>
                            <option value="inactive" <?= $product['status'] == 'inactive' ? 'selected' : '' ?>>Inactif</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Image principale</label>
                        <?php if ($primary_image): ?>
                            <img src="../uploads/products/<?= htmlspecialchars($primary_image['image_url']) ?>" 
                                 alt="Image principale" 
                                 class="img-thumbnail mb-2" 
                                 style="max-width: 200px;">
                        <?php endif; ?>
                        <input type="file" class="form-control" name="primary_image" accept="image/*">
                        <small class="text-muted">Choisissez une nouvelle image principale pour remplacer l'actuelle.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Autres images</label>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <?php foreach ($other_images as $img): ?>
                                <div class="position-relative">
                                    <img src="../uploads/products/<?= htmlspecialchars($img['image_url']) ?>" 
                                         alt="Image secondaire" 
                                         class="img-thumbnail" 
                                         style="width: 100px; height: 100px; object-fit: cover;">
                                    <button type="submit" 
                                            name="delete_image" 
                                            value="<?= $img['id'] ?>" 
                                            class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1"
                                            onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette image ?')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <input type="file" class="form-control" name="other_images[]" multiple accept="image/*">
                        <small class="text-muted">Ajoutez de nouvelles images secondaires.</small>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Enregistrer les modifications
                </button>
            </div>
        </form>
    </div>
</div> 