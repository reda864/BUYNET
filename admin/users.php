<?php
session_start();
require_once '../config/db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// Get all sellers
$stmt = $pdo->query("SELECT * FROM sellers ORDER BY id DESC");
$sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all clients
$stmt = $pdo->query("SELECT * FROM clients ORDER BY id DESC");
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle seller status update
if (isset($_POST['update_seller_status'])) {
    $seller_id = $_POST['seller_id'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE sellers SET status = ? WHERE id = ?");
        $stmt->execute([$status, $seller_id]);
        header('Location: users.php?success=1');
        exit;
    } catch (PDOException $e) {
        $error = "Erreur lors de la mise à jour du statut";
    }
}

// Handle client status update
if (isset($_POST['update_client_status'])) {
    $client_id = $_POST['client_id'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE clients SET status = ? WHERE id = ?");
        $stmt->execute([$status, $client_id]);
        header('Location: users.php?success=2');
        exit;
    } catch (PDOException $e) {
        $error = "Erreur lors de la mise à jour du statut";
    }
}

include 's.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Gestion des Utilisateurs</h1>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= $_GET['success'] == 1 ? 'Statut du vendeur mis à jour avec succès' : 'Statut du client mis à jour avec succès' ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Sellers Section -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Vendeurs</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sellers as $seller): ?>
                                <tr>
                                    <td><?= $seller['id'] ?></td>
                                    <td><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']) ?></td>
                                    <td><?= htmlspecialchars($seller['email']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $seller['status'] === 'active' ? 'success' : 'danger' ?>">
                                            <?= ucfirst($seller['status']) ?> 
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="seller_id" value="<?= $seller['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $seller['status'] === 'active' ? 'inactive' : 'active' ?>">
                                            <button type="submit" name="update_seller_status" class="btn btn-sm btn-<?= $seller['status'] === 'active' ? 'danger' : 'success' ?>">
                                                <?= $seller['status'] === 'active' ? 'Désactiver' : 'Activer' ?>
                                            </button>
                                        </form>
                                        <a href="seller_details.php?id=<?= $seller['id'] ?>" class="btn btn-sm btn-info">Voir plus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Clients Section -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Clients</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td><?= $client['id'] ?></td>
                                    <td><?= htmlspecialchars($client['first_name'] . ' ' . $client['last_name']) ?></td>
                                    <td><?= htmlspecialchars($client['email']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $client['status'] === 'active' ? 'success' : 'danger' ?>">
                                            <?= ucfirst($client['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="client_id" value="<?= $client['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $client['status'] === 'active' ? 'inactive' : 'active' ?>">
                                            <button type="submit" name="update_client_status" class="btn btn-sm btn-<?= $client['status'] === 'active' ? 'danger' : 'success' ?>">
                                                <?= $client['status'] === 'active' ? 'Désactiver' : 'Activer' ?>
                                            </button>
                                        </form>
                                        <a href="client_details.php?id=<?= $client['id'] ?>" class="btn btn-sm btn-info">Voir plus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div> 