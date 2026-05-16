<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

// Handle order status update
if (isset($_POST['action']) && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    $action = $_POST['action'];
    if ($action == 'process') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'processing' WHERE id = ?");
    } elseif ($action == 'complete') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'completed' WHERE id = ?");
    } elseif ($action == 'cancel') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
    }
    $stmt->execute([$order_id]);
    header('Location: orders.php');
    exit();
}

// Fetch orders and items with error handling
try {
    $orders = $pdo->query("
        SELECT o.*, 
               CONCAT(c.first_name, ' ', c.last_name) as client_name, 
               c.email as client_email, 
               c.phone as client_phone, 
               c.address as client_address
        FROM orders o 
        JOIN clients c ON o.client_id = c.id 
        ORDER BY o.created_at DESC
    ")->fetchAll();
    foreach ($orders as &$order) {
        $stmt = $pdo->prepare("
            SELECT oi.*, p.name as product_name, p.seller_id,
                   CONCAT(s.first_name, ' ', s.last_name) as seller_name,
                   s.shop_name,
                   s.email as seller_email,
                   s.phone as seller_phone
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            JOIN sellers s ON p.seller_id = s.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order['id']]);
        $order['items'] = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}
$modals = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Orders Management - BuyNet Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
 
</head>
<body>
<?php include 's.php'; ?>

<div class="container-fluid">
    
    <div class="row">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        </div>
        <div class="col-md-9 col-lg-0 ">
            <h2>Gestion des commandes</h2>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                            <tr>
                                <th>Commande ID</th>
                                <th>Client</th>
                                <th>Produits</th>
                                <th>Montant total</th>
                                <th>Statut</th>
                                <th>Date de création</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?= $order['id'] ?></td>
                                    <td><?= htmlspecialchars($order['client_name']) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-info" type="button" data-bs-toggle="modal" data-bs-target="#orderItemsModal<?= $order['id'] ?>">
                                            <i class="fas fa-list"></i> Voir les détails
                                        </button>
                                    </td>
                                    <td><?= number_format($order['total_amount'], 2) ?> DH</td>
                                    <td>
                                        <span class="badge bg-<?= $order['status'] == 'completed' ? 'success' : ($order['status'] == 'processing' ? 'warning' : ($order['status'] == 'cancelled' ? 'danger' : 'info')) ?>">
                                            <?= ucfirst($order['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                                    <td>
                                        <?php if ($order['status'] == 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                <input type="hidden" name="action" value="process">
                                                <button type="submit" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-cog"></i> Process
                                                </button>
                                            </form>
                                        <?php elseif ($order['status'] == 'processing'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                <input type="hidden" name="action" value="complete">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Terminer
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($order['status'] != 'completed' && $order['status'] != 'cancelled'): ?>
                                            <form method="POST" id="cancelForm<?= $order['id'] ?>" style="display: inline;">
                                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                <input type="hidden" name="action" value="cancel">
                                                <button type="button" class="btn btn-sm btn-danger" onclick="confirmCancel(<?= $order['id'] ?>)">
                                                    <i class="fas fa-times"></i> Annuler
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php
                                // Collect modals in a variable
                                $modals .= '<div class="modal fade" id="orderItemsModal'.$order['id'].'" tabindex="-1" aria-labelledby="orderItemsModalLabel'.$order['id'].'" aria-hidden="true">';
                                $modals .= '<div class="modal-dialog modal-lg"><div class="modal-content">';
                                $modals .= '<div class="modal-header">';
                                $modals .= '<h5 class="modal-title" id="orderItemsModalLabel'.$order['id'].'">Order Details #'.$order['id'].'</h5>';
                                $modals .= '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>';
                                $modals .= '</div><div class="modal-body">';
                                
                                // Order Information Section
                                $modals .= '<div class="mb-4">';
                                $modals .= '<h6 class="fw-bold mb-3">Order Information</h6>';
                                $modals .= '<div class="row">';
                                $modals .= '<div class="col-md-6"><p><strong>Order Date:</strong> '.date('F j, Y', strtotime($order['created_at'])).'</p></div>';
                                $modals .= '<div class="col-md-6"><p><strong>Status:</strong> <span class="badge bg-'.($order['status'] == 'completed' ? 'success' : ($order['status'] == 'pending' ? 'warning' : 'info')).'">'.ucfirst($order['status']).'</span></p></div>';
                                $modals .= '</div>';
                                $modals .= '</div>';

                                // Client Information Section
                                $modals .= '<div class="mb-4">';
                                $modals .= '<h6 class="fw-bold mb-3">Client Information</h6>';
                                $modals .= '<div class="row">';
                                $modals .= '<div class="col-md-6"><p><strong>Name:</strong> '.htmlspecialchars($order['client_name']).'</p></div>';
                                $modals .= '<div class="col-md-6"><p><strong>Email:</strong> '.htmlspecialchars($order['client_email']).'</p></div>';
                                $modals .= '<div class="col-md-6"><p><strong>Phone:</strong> '.htmlspecialchars($order['client_phone']).'</p></div>';
                                $modals .= '<div class="col-md-6"><p><strong>Address:</strong> '.htmlspecialchars($order['client_address']).'</p></div>';
                                $modals .= '</div>';
                                $modals .= '</div>';

                                // Seller Information Section
                                $modals .= '<div class="mb-4">';
                                $modals .= '<h6 class="fw-bold mb-3">Seller Information</h6>';
                                $modals .= '<div class="row">';
                                if (!empty($order['items'])) {
                                    $firstItem = $order['items'][0];
                                    $modals .= '<div class="col-md-6"><p><strong>Shop Name:</strong> '.htmlspecialchars($firstItem['shop_name'] ?? 'N/A').'</p></div>';
                                    $modals .= '<div class="col-md-6"><p><strong>Seller Name:</strong> '.htmlspecialchars($firstItem['seller_name'] ?? 'N/A').'</p></div>';
                                    $modals .= '<div class="col-md-6"><p><strong>Seller Email:</strong> '.htmlspecialchars($firstItem['seller_email'] ?? 'N/A').'</p></div>';
                                    $modals .= '<div class="col-md-6"><p><strong>Seller Phone:</strong> '.htmlspecialchars($firstItem['seller_phone'] ?? 'N/A').'</p></div>';
                                } else {
                                    $modals .= '<div class="col-12"><p>No seller information available</p></div>';
                                }
                                $modals .= '</div>';
                                $modals .= '</div>';

                                // Products Information Section
                                $modals .= '<div class="mb-4">';
                                $modals .= '<h6 class="fw-bold mb-3">Products Information</h6>';
                                $modals .= '<div class="table-responsive">';
                                $modals .= '<table class="table table-bordered">';
                                $modals .= '<thead><tr>';
                                $modals .= '<th>Product</th>';
                                $modals .= '<th>Seller</th>';
                                $modals .= '<th>Quantity</th>';
                                $modals .= '<th>Unit Price</th>';
                                $modals .= '<th>Total</th>';
                                $modals .= '</tr></thead><tbody>';
                                
                                $total = 0;
                                foreach ($order['items'] as $item) {
                                    $itemTotal = $item['quantity'] * $item['price'];
                                    $total += $itemTotal;
                                    $modals .= '<tr>';
                                    $modals .= '<td>'.htmlspecialchars($item['product_name']).'</td>';
                                    $modals .= '<td>'.htmlspecialchars($item['shop_name'] ?? 'N/A').'</td>';
                                    $modals .= '<td>'.$item['quantity'].'</td>';
                                    $modals .= '<td>'.number_format($item['price'], 2).' DH</td>';
                                    $modals .= '<td>'.number_format($itemTotal, 2).' DH</td>';
                                    $modals .= '</tr>';
                                }
                                
                                $modals .= '<tr class="table-secondary">';
                                $modals .= '<td colspan="4" class="text-end"><strong>Total:</strong></td>';
                                $modals .= '<td><strong>'.number_format($total, 2).' DH</strong></td>';
                                $modals .= '</tr>';
                                $modals .= '</tbody></table>';
                                $modals .= '</div>';
                                $modals .= '</div>';

                                // Shipping Information Section
                                $modals .= '<div class="mb-4">';
                                $modals .= '<h6 class="fw-bold mb-3">Shipping Information</h6>';
                                $modals .= '<div class="row">';
                                $modals .= '<div class="col-md-6"><p><strong>Shipping Address:</strong> '.htmlspecialchars($order['client_address'] ?? 'N/A').'</p></div>';
                                $modals .= '<div class="col-md-6"><p><strong>Shipping Method:</strong> Standard Delivery</p></div>';
                                $modals .= '<div class="col-md-6"><p><strong>Tracking Number:</strong> Not available</p></div>';
                                $modals .= '</div>';
                                $modals .= '</div>';

                                $modals .= '</div><div class="modal-footer">';
                                $modals .= '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>';
                                $modals .= '</div></div></div></div>';
                                ?>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php if (!empty($modals)) echo $modals; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function confirmCancel(orderId) {
    if (confirm('Are you sure you want to cancel this order?')) {
        document.getElementById('cancelForm' + orderId).submit();
    }
}
</script>
</body>
</html> 