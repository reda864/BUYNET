<?php
// Start session
session_start();

// Check if seller is logged in
if (!isset($_SESSION['seller_id'])) {
    header('Location: login.php');
    exit;
}

// Include Database Connection
require_once '../config/db.php';
// $pdo is already available from db.php, no need to use $db->getPDO();

// Get seller ID from session
$seller_id = $_SESSION['seller_id'];

// Fetch product reviews
try {
    $stmt = $pdo->prepare("SELECT r.*, p.name as product_name, c.first_name as client_name, c.last_name as client_last_name
                          FROM reviews r
                          JOIN products p ON r.product_id = p.id
                          JOIN clients c ON r.client_id = c.id
                          WHERE p.seller_id = ?
                          ORDER BY r.created_at DESC");
    $stmt->execute([$seller_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Erreur: " . $e->getMessage();
    $reviews = [];
}

// Calculate average rating
$total_rating = 0;
$rating_count = count($reviews);
if ($rating_count > 0) {
    foreach ($reviews as $review) {
        $total_rating += $review['rating'];
    }
    $average_rating = $total_rating / $rating_count;
} else {
    $average_rating = 0;
}

// Calculate rating distribution
$rating_distribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
foreach ($reviews as $review) {
    $rating_distribution[$review['rating']]++;
}

// Handle review deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review_id'])) {
    $deleteId = intval($_POST['delete_review_id']);
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([$deleteId]);
    header("Location: product_reviews.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'fr' ?>" dir="<?= (isset($_SESSION['lang']) && $_SESSION['lang'] === 'ar') ? 'rtl' : 'ltr' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Avis des Produits - BuyNet</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100">
  <div class="flex min-h-screen">
    <?php include 'sidebar.php'; ?>

    <!-- Main content -->
    <main class="flex-1 p-4 md:p-8 md:ml-64 mt-14 md:mt-0">
      <h1 class="text-2xl font-bold text-gray-800 mb-6">Avis des Produits</h1>

      <?php if (isset($error_message)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">
          <?= htmlspecialchars($error_message) ?>
        </div>
      <?php else: ?>
        <div class="flex justify-between items-center mb-6">
          <a href="index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-800 py-2 px-4 rounded">
            Retour au tableau de bord
          </a>
        </div>

        <!-- Rating Summary -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
          <div class="flex items-center justify-between">
            <div class="text-center">
              <div class="text-4xl font-bold text-gray-800"><?= number_format($average_rating, 1) ?></div>
              <div class="flex justify-center mt-2">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                  <i class="fas fa-star <?= $i <= round($average_rating) ? 'text-yellow-400' : 'text-gray-300' ?>"></i>
                <?php endfor; ?>
              </div>
              <div class="text-sm text-gray-500 mt-2"><?= $rating_count ?> avis</div>
            </div>
            <div class="flex-1 ml-8">
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <div class="flex items-center mb-2">
                  <div class="text-sm text-gray-600 w-8"><?= $i ?> étoiles</div>
                  <div class="flex-1 mx-2">
                    <div class="w-full bg-gray-200 rounded-full h-2">
                      <div class="bg-yellow-400 h-2 rounded-full" 
                           style="width: <?= $rating_count > 0 ? ($rating_distribution[$i] / $rating_count * 100) : 0 ?>%"></div>
                    </div>
                  </div>
                  <div class="text-sm text-gray-600 w-12"><?= $rating_distribution[$i] ?></div>
                </div>
              <?php endfor; ?>
            </div>
          </div>
        </div>

        <!-- Reviews Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
          <div class="overflow-x-auto">
            <table class="min-w-full">
              <thead class="bg-gray-50">
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Produit</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Note</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Commentaire</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($reviews)): ?>
                  <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                      Aucun avis trouvé.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($reviews as $review): ?>
                    <tr>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">
                          <?= htmlspecialchars($review['product_name']) ?>
                        </div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">
                          <?= htmlspecialchars($review['client_name'] . ' ' . $review['client_last_name']) ?>
                        </div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                          <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?= $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-300' ?>"></i>
                          <?php endfor; ?>
                        </div>
                      </td>
                      <td class="px-6 py-4">
                        <div class="text-sm text-gray-900">
                          <?= htmlspecialchars($review['comment']) ?>
                        </div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-500">
                          <?= date('d/m/Y H:i', strtotime($review['created_at'])) ?>
                        </div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <button class="delete-review-btn bg-red-500 hover:bg-red-700 text-white px-3 py-1 rounded" 
                                data-review-id="<?= $review['id'] ?>">
                          Supprimer
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>

  <script>
  document.querySelectorAll('.delete-review-btn').forEach(btn => {
      btn.addEventListener('click', function() {
          if (confirm('Voulez-vous vraiment supprimer cet avis ?')) {
              const form = document.createElement('form');
              form.method = 'POST';
              form.action = '';
              const input = document.createElement('input');
              input.type = 'hidden';
              input.name = 'delete_review_id';
              input.value = this.dataset.reviewId;
              form.appendChild(input);
              document.body.appendChild(form);
              form.submit();
          }
      });
  });
  </script>
</body>
</html>
