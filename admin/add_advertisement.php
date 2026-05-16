<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

require_once '../config/db.php';

$stmt = $pdo->query("SHOW COLUMNS FROM advertisements LIKE 'product_id'");
$columnExists = $stmt->rowCount() > 0;

// Fetch ga3 l product li active by admin
if ($columnExists) {
    $stmt = $pdo->query("SELECT id, name FROM products WHERE status = 'active' ORDER BY name");
    $products = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $status = $_POST['status'];
    
    // Handle image upload
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "../uploads/ads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $filename = uniqid('ad_', true) . '_' . basename($_FILES['image']['name']);
        $target = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image_url = $filename;
        }
    }
    
    if ($columnExists) {
        $product_id = $_POST['product_id'];
        $stmt = $pdo->prepare("INSERT INTO advertisements (title, description, image_url, product_id, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $image_url, $product_id, $status]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO advertisements (title, description, image_url, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $description, $image_url, $status]);
    }
    
    header('Location: advertisements.php?success=added');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une publicité</title>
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
                        <h3 class="card-title">Ajouter une nouvelle publicité</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="title" class="form-label">Titre</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                            </div>
                            
                            <?php if ($columnExists): ?>
                                <div class="mb-3">
                                    <label for="product_id" class="form-label">Sélectionnez le produit</label>
                                    <select class="form-select" id="product_id" name="product_id" required>
                                        <option value="">Sélectionnez le produit</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>">
                                                <?php echo htmlspecialchars($product['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label for="image" class="form-label">Image</label>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="status" class="form-label">Statut</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Ajouter une nouvelle publicité</button>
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