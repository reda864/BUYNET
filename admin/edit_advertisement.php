<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

require_once '../config/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: advertisements.php');
    exit();
}

$id = $_GET['id'];

// Check if product_id column exists
$stmt = $pdo->query("SHOW COLUMNS FROM advertisements LIKE 'product_id'");
$columnExists = $stmt->rowCount() > 0;

// Fetch advertisement details
$stmt = $pdo->prepare("SELECT * FROM advertisements WHERE id = ?");
$stmt->execute([$id]);
$advertisement = $stmt->fetch();

if (!$advertisement) {
    header('Location: advertisements.php');
    exit();
}

// Fetch all active products if column exists
if ($columnExists) {
    $stmt = $pdo->query("SELECT id, name FROM products WHERE status = 'active' ORDER BY name");
    $products = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $status = $_POST['status'];
    
    // Handle image upload
    $image_url = $advertisement['image_url'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "../uploads/ads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $filename = uniqid('ad_', true) . '_' . basename($_FILES['image']['name']);
        $target = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            // Delete old image if exists
            if ($image_url && file_exists($upload_dir . $image_url)) {
                unlink($upload_dir . $image_url);
            }
            $image_url = $filename;
        }
    }
    
    if ($columnExists) {
        $product_id = $_POST['product_id'];
        $stmt = $pdo->prepare("UPDATE advertisements SET title = ?, description = ?, image_url = ?, product_id = ?, status = ? WHERE id = ?");
        $stmt->execute([$title, $description, $image_url, $product_id, $status, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE advertisements SET title = ?, description = ?, image_url = ?, status = ? WHERE id = ?");
        $stmt->execute([$title, $description, $image_url, $status, $id]);
    }
    
    header('Location: advertisements.php?success=updated');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Advertisement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
</head>
<body>
    <?php include 's.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Modifier la publicité</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="title" class="form-label">Titre</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($advertisement['title']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($advertisement['description']); ?></textarea>
                            </div>
                            
                            <?php if ($columnExists): ?>
                                <div class="mb-3">
                                    <label for="product_id" class="form-label">Sélectionnez le produit</label>
                                    <select class="form-select" id="product_id" name="product_id" required>
                                        <option value="">Sélectionnez le produit</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>" <?php echo $advertisement['product_id'] == $product['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($product['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label for="image" class="form-label">Image actuelle</label>
                                <?php if ($advertisement['image_url']): ?>
                                    <img src="../uploads/ads/<?php echo htmlspecialchars($advertisement['image_url']); ?>" alt="Current Image" class="img-fluid mb-2" style="max-width: 200px;">
                                <?php else: ?>
                                    <p class="text-muted">Aucune image téléchargée</p>
                                <?php endif; ?>
                                <label for="image" class="form-label">Nouvelle image (Optionnel)</label>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                <small class="text-muted">Leave empty to keep the current image. Image will be saved in ./uploads/ads/ directory</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="status" class="form-label">Statut</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active" <?php echo $advertisement['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $advertisement['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Mettre à jour la publicité</button>
                                <a href="advertisements.php" class="btn btn-secondary">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 