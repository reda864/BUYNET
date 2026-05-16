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

$client_id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$client_id]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$client) {
    echo '<div class="alert alert-danger">Client introuvable.</div>';
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails du Client</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <a href="users.php" class="btn btn-secondary mb-3">&larr; Retour</a>
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4>Détails du Client</h4>
        </div>
        <div class="card-body">
            <dl class="row">
                <dt class="col-sm-3">Nom</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($client['first_name'] . ' ' . $client['last_name']) ?></dd>

                <dt class="col-sm-3">Email</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($client['email']) ?></dd>

                <dt class="col-sm-3">Téléphone</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($client['phone']) ?></dd>

                <dt class="col-sm-3">Adresse</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($client['address']) ?></dd>

                <dt class="col-sm-3">Ville</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($client['city']) ?></dd>

                <dt class="col-sm-3">Statut</dt>
                <dd class="col-sm-9">
                    <span class="badge bg-<?= $client['status'] === 'active' ? 'success' : 'danger' ?>">
                        <?= ucfirst($client['status']) ?>
                    </span>
                </dd>

                <dt class="col-sm-3">Date d'inscription</dt>
                <dd class="col-sm-9"><?= date('d/m/Y H:i', strtotime($client['created_at'])) ?></dd>
            </dl>
        </div>
    </div>
</div>
</body>
</html> 