<?php
require_once '../config/db.php';

$stmt = $pdo->query("
    SELECT r.*, p.name AS product_name, c.first_name, c.last_name
    FROM reviews r
    JOIN products p ON r.product_id = p.id
    JOIN clients c ON r.client_id = c.id
    ORDER BY r.created_at DESC
");
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tous les avis - BuyNet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f5f5; }
        .container { max-width: 900px; margin: 40px auto; background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); padding: 30px; }
        .review-card { border-bottom: 1px solid #eee; padding: 20px 0; }
        .review-header { font-weight: bold; color: #232f3e; }
        .review-product { color: #888; font-size: 1rem; }
        .review-stars { color: #ffd000; font-size: 1.1rem; }
        .review-content { margin: 10px 0; color: #333; }
        .review-date { color: #aaa; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="container">
        <h1 style="font-size:2rem;margin-bottom:30px;">Tous les avis des clients</h1>
        <?php if (empty($reviews)): ?>
            <p>Aucun avis trouvé.</p>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <?= e($review['first_name']) ?> <?= strtoupper(substr($review['last_name'],0,1)) ?>.
                        <span class="review-product">sur <b><?= e($review['product_name']) ?></b></span>
                    </div>
                    <div class="review-stars">
                        <?php for ($i=1; $i<=5; $i++): ?>
                            <span style="color:<?= $i <= $review['rating'] ? '#ffd000' : '#ccc' ?>;">&#9733;</span>
                        <?php endfor; ?>
                    </div>
                    <div class="review-content"><?= e($review['comment']) ?></div>
                    <div class="review-date"><?= e($review['created_at']) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html> 