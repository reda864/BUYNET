<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// Get statistics
$stats = [];

// Total sellers
$stmt = $pdo->query("SELECT COUNT(*) FROM sellers");
$stats['total_sellers'] = $stmt->fetchColumn();

// Total clients
$stmt = $pdo->query("SELECT COUNT(*) FROM clients");
$stats['total_clients'] = $stmt->fetchColumn();

// Total products
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$stats['total_products'] = $stmt->fetchColumn();

// Total orders
$stmt = $pdo->query("SELECT COUNT(*) FROM orders");
$stats['total_orders'] = $stmt->fetchColumn();

// Recent orders
$stmt = $pdo->query("
    SELECT o.*, c.first_name, c.last_name 
    FROM orders o 
    JOIN clients c ON o.client_id = c.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent reviews
$stmt = $pdo->query("
    SELECT r.*, c.first_name, c.last_name, p.name as product_name 
    FROM reviews r 
    JOIN clients c ON r.client_id = c.id 
    JOIN products p ON r.product_id = p.id 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$recent_reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 's.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Tableau de Bord</h1>
</div>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Vendeurs</h5>
                <h2 class="card-text"><?= $stats['total_sellers'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">Clients</h5>
                <h2 class="card-text"><?= $stats['total_clients'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Produits</h5>
                <h2 class="card-text"><?= $stats['total_products'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title">Commandes</h5>
                <h2 class="card-text"><?= $stats['total_orders'] ?></h2>
            </div>
        </div>
    </div>
</div>


   
</div> 