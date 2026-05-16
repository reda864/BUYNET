<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: users.php');
    exit();
}

$seller_id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT * FROM sellers WHERE id = ?");
$stmt->execute([$seller_id]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$seller) {
    echo '<div class="alert alert-danger">Vendeur introuvable.</div>';
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails du Vendeur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <a href="users.php" class="btn btn-secondary mb-3">&larr; Retour</a>
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4>Détails du Vendeur</h4>
        </div>
        <div class="card-body">
            <dl class="row">
                <dt class="col-sm-3">Nom</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']) ?></dd>

                <dt class="col-sm-3">Email</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($seller['email']) ?></dd>

                <dt class="col-sm-3">Téléphone</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($seller['phone']) ?></dd>

                <dt class="col-sm-3">Boutique</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($seller['shop_name']) ?></dd>

                <dt class="col-sm-3">Description Boutique</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($seller['shop_description']) ?></dd>

                <dt class="col-sm-3">Adresse</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($seller['address']) ?></dd>

                <dt class="col-sm-3">Ville</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($seller['city']) ?></dd>

                <dt class="col-sm-3">Statut</dt>
                <dd class="col-sm-9">
                    <span class="badge bg-<?= $seller['status'] === 'active' ? 'success' : ($seller['status'] === 'pending' ? 'warning' : 'danger') ?>">
                        <?= ucfirst($seller['status']) ?>
                    </span>
                </dd>

                <dt class="col-sm-3">Date d'inscription</dt>
                <dd class="col-sm-9"><?= date('d/m/Y H:i', strtotime($seller['created_at'])) ?></dd>

                <dt class="col-sm-3">Documents</dt>
                <dd class="col-sm-9">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card shadow-sm border-0">
                                <div class="card-body text-center">
                                    <h6 class="mb-2">Document 1</h6>
                                    <?php if (!empty($seller['id_document1'])): ?>
                                        <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $seller['id_document1'])): ?>
                                            <img src="../seller/uploads/<?= htmlspecialchars($seller['id_document1']) ?>" alt="Document 1" style="max-width:100%;max-height:300px;object-fit:contain;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                                        <?php else: ?>
                                            <a href="../seller/uploads/<?= htmlspecialchars($seller['id_document1']) ?>" target="_blank" class="btn btn-outline-primary">Télécharger Document 1</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Aucun document</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card shadow-sm border-0">
                                <div class="card-body text-center">
                                    <h6 class="mb-2">Document 2</h6>
                                    <?php if (!empty($seller['id_document2'])): ?>
                                        <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $seller['id_document2'])): ?>
                                            <img src="../seller/uploads/<?= htmlspecialchars($seller['id_document2']) ?>" alt="Document 2" style="max-width:100%;max-height:300px;object-fit:contain;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                                        <?php else: ?>
                                            <a href="../seller/uploads/<?= htmlspecialchars($seller['id_document2']) ?>" target="_blank" class="btn btn-outline-primary">Télécharger Document 2</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Aucun document</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </dd>
            </dl>
        </div>
    </div>
</div>
</body>
</html> 