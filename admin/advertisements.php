<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

require_once '../config/db.php';

// gestion delete annonce 
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM advertisements WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: advertisements.php?success=deleted');
    exit();
}

$stmt = $pdo->query("SHOW COLUMNS FROM advertisements LIKE 'product_id'");
$columnExists = $stmt->rowCount() > 0;

// Fetch ga3 les ads
if ($columnExists) {
    $stmt = $pdo->query("
        SELECT a.*, p.name as product_name, p.id as product_id 
        FROM advertisements a 
        LEFT JOIN products p ON a.product_id = p.id 
        ORDER BY a.created_at DESC
    ");
} else {
    $stmt = $pdo->query("SELECT * FROM advertisements ORDER BY created_at DESC");
}
$advertisements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage pub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        .ad-image {
            max-width: 150px;
            max-height: 150px;
            object-fit: contain;
        }
    </style>
</head>
<body>
    

    <div class="container mt-4">
        <?php include 's.php'; ?>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gérer les publicités</h2>
            <a href="add_advertisement.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Ajouter une nouvelle publicité
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                switch ($_GET['success']) {
                    case 'added':
                        echo "pub ajoutée avec succès!";
                        break;
                    case 'updated':
                        echo "pub mise à jour avec succès!";
                        break;
                    case 'deleted':
                        echo "pub supprimée avec succès!";
                        break;
                }
                ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Titre</th>
                        <th>Description</th>
                        <th>Image</th>
                        <?php if ($columnExists): ?>
                            <th>Product</th>
                        <?php endif; ?>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($advertisements as $ad): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ad['id']); ?></td>
                            <td><?php echo htmlspecialchars($ad['title']); ?></td>
                            <td><?php echo htmlspecialchars(substr($ad['description'], 0, 50)) . '...'; ?></td>
                            <td>
                                <?php 
                                $imagePath = '../uploads/ads/' . htmlspecialchars($ad['image_url']);
                                if (!empty($ad['image_url']) && file_exists($imagePath)) {
                                    echo '<img src="' . $imagePath . '" alt="Advertisement" class="ad-image">';
                                } else {
                                    echo '<span class="text-muted">No image</span>';
                                }
                                ?>
                            </td>
                            <?php if ($columnExists): ?>
                                <td>
                                    <?php if (isset($ad['product_id']) && $ad['product_id']): ?>
                                        <a href="product_details.php?id=<?php echo $ad['product_id']; ?>" target="_blank">
                                            <?php echo htmlspecialchars($ad['product_name']); ?>
                                        </a>
                                    <?php else: ?>
                                        Aucun produit lié
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span class="badge bg-<?php echo $ad['status'] == 'active' ? 'success' : 'danger'; ?>">
                                    <?php echo ucfirst($ad['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="edit_advertisement.php?id=<?php echo $ad['id']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="advertisements.php?delete=<?php echo $ad['id']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Voulez-vous vraiment supprimer cette publicité?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 