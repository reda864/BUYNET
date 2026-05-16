<?php
// Start session
session_start();

// Check if seller is logged in
if (!isset($_SESSION['seller_id'])) {
    // Redirect to login page if not logged in
    header('Location: login.php');
    exit;
}

// Include Database Connection
require '../config/db.php';


// Get seller ID from session
$sellerId = $_SESSION['seller_id'];

// Handle comment response submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_response'])) {
    $commentId = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT);
    $response = trim($_POST['response']);
    
    if (!$commentId) {
        $_SESSION['error_message'] = "ID du commentaire invalide.";
        header("Location: product_comments.php");
        exit();
    }
    
    if (empty($response)) {
        $_SESSION['error_message'] = "La réponse ne peut pas être vide.";
        header("Location: product_comments.php");
        exit();
    }
    
    try {
        // Verify the comment is for a product owned by this seller
        $stmt = $pdo->prepare(
            "SELECT pc.id 
            FROM product_comments pc
            JOIN products p ON pc.product_id = p.id
            WHERE pc.id = ? AND p.seller_id = ?"
        );
        $stmt->execute([$commentId, $sellerId]);
        
        if ($stmt->rowCount() > 0) {
            // Update the comment with seller's response
            $stmt = $pdo->prepare(
                "UPDATE product_comments 
                SET seller_response = ?, response_date = NOW()
                WHERE id = ?"
            );
            $stmt->execute([$response, $commentId]);
            
            $_SESSION['success_message'] = "Votre réponse a été publiée avec succès.";
        } else {
            $_SESSION['error_message'] = "Vous n'êtes pas autorisé à répondre à ce commentaire.";
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur lors de la publication de la réponse: " . $e->getMessage();
    }
    
    header("Location: product_comments.php");
    exit();
}

// Get success/error messages from session if they exist
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';

// Clear the messages from session
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// Fetch comments for seller's products
try {
    $stmt = $pdo->prepare(
        "SELECT pc.*, p.name as product_name, p.image_url as product_image, c.first_name, c.last_name 
         FROM product_comments pc
         JOIN products p ON pc.product_id = p.id
         JOIN client c ON pc.client_id = c.id
         WHERE p.seller_id = ?
         ORDER BY pc.created_at DESC"
    );
    $stmt->execute([$sellerId]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Erreur lors du chargement des commentaires: " . $e->getMessage();
    $comments = [];
}

// Calculate stats
$totalComments = count($comments);
$respondedComments = 0;
$avgRating = 0;
$ratingSum = 0;

foreach ($comments as $comment) {
    $ratingSum += $comment['rating'];
    if (!empty($comment['seller_response'])) {
        $respondedComments++;
    }
}

$avgRating = $totalComments > 0 ? round($ratingSum / $totalComments, 1) : 0;
$responseRate = $totalComments > 0 ? round(($respondedComments / $totalComments) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Commentaires des Produits - BuyNet Vendeur</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .modal {
            transition: opacity 0.25s ease;
        }
        .rating {
            color: #ffd000;
        }
        .modal-container {
            z-index: 999;
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-gray-800 text-white p-6">
            <h2 class="text-2xl font-bold mb-8">BuyNet Vendor</h2>
            <nav class="space-y-4">
                <a href="index.php" class="block px-4 py-2 hover:bg-gray-700 rounded">Tableau de bord</a>
                <a href="GestionProduits.php" class="block px-4 py-2 hover:bg-gray-700 rounded">Produits</a>
                <a href="product_comments.php" class="block px-4 py-2 bg-gray-700 rounded">Avis clients</a>
                <a href="Commandes.php" class="block px-4 py-2 hover:bg-gray-700 rounded">Commandes</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-8">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold">Avis Clients</h1>
                <a href="?logout" class="text-red-600 hover:text-red-800">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>

            <?php if ($success_message): ?>
                <div id="successAlert" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div id="errorAlert" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded shadow">
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Total des avis</h3>
                    <p class="text-3xl font-bold text-indigo-600"><?= $totalComments ?></p>
                </div>
                <div class="bg-white p-6 rounded shadow">
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Note moyenne</h3>
                    <div class="flex items-center">
                        <span class="text-3xl font-bold text-indigo-600 mr-2"><?= $avgRating ?></span>
                        <div class="rating">
                            <?php
                            $fullStars = floor($avgRating);
                            $halfStar = $avgRating - $fullStars >= 0.5;
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $fullStars) {
                                    echo '<i class="fas fa-star"></i>';
                                } elseif ($i == $fullStars + 1 && $halfStar) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-6 rounded shadow">
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Taux de réponse</h3>
                    <p class="text-3xl font-bold text-indigo-600"><?= $responseRate ?>%</p>
                </div>
            </div>

            <!-- Comments List -->
            <div class="bg-white p-6 rounded shadow">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Commentaires des clients</h2>
                
                <?php if (empty($comments)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <p>Aucun commentaire n'a encore été publié sur vos produits.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-6">
                        <?php foreach ($comments as $comment): ?>
                            <div class="border rounded-lg p-6 hover:shadow-md transition">
                                <div class="flex items-start mb-4">
                                    <div class="flex-shrink-0 mr-4">
                                        <img src="assets/img/<?= htmlspecialchars($comment['product_image']) ?>" alt="<?= htmlspecialchars($comment['product_name']) ?>" class="w-20 h-20 object-cover rounded">
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex justify-between items-start">
                                            <h3 class="text-lg font-semibold">
                                                <?= htmlspecialchars($comment['product_name']) ?>
                                            </h3>
                                            <span class="text-sm text-gray-500">
                                                <?= date('d/m/Y', strtotime($comment['created_at'])) ?>
                                            </span>
                                        </div>
                                        <div class="rating my-2">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="<?= $i <= $comment['rating'] ? 'fas' : 'far' ?> fa-star"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <p class="mb-2">
                                            <span class="font-medium">
                                                <?= htmlspecialchars($comment['first_name']) ?> <?= htmlspecialchars(substr($comment['last_name'], 0, 1)) ?>.
                                            </span>
                                        </p>
                                        <p class="text-gray-700"><?= htmlspecialchars($comment['comment']) ?></p>
                                    </div>
                                </div>
                                
                                <?php if (!empty($comment['seller_response'])): ?>
                                    <!-- Seller's response -->
                                    <div class="mt-4 ml-24 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                        <div class="flex justify-between items-start">
                                            <p class="font-semibold text-indigo-600">Votre réponse:</p>
                                            <span class="text-xs text-gray-500">
                                                <?= date('d/m/Y', strtotime($comment['response_date'])) ?>
                                            </span>
                                        </div>
                                        <p class="text-gray-700 mt-2"><?= htmlspecialchars($comment['seller_response']) ?></p>
                                    </div>
                                <?php else: ?>
                                    <!-- Response button -->
                                    <div class="text-right mt-2">
                                        <button 
                                            class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 transition"
                                            onclick="openResponseModal(<?= $comment['id'] ?>)"
                                        >
                                            <i class="fas fa-reply mr-2"></i> Répondre
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Modal for responding to comments -->
    <div id="responseModal" class="modal fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center modal-container">
        <div class="bg-white rounded-lg w-full max-w-md mx-4">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-semibold">Répondre au commentaire</h3>
                    <button type="button" class="text-gray-400 hover:text-gray-600" onclick="closeResponseModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="responseForm" method="POST" action="product_comments.php">
                    <input type="hidden" name="comment_id" id="responseCommentId" value="">
                    <div class="mb-4">
                        <label for="response" class="block text-gray-700 mb-2">Votre réponse:</label>
                        <textarea 
                            id="response" 
                            name="response" 
                            class="w-full p-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            rows="4"
                            required
                        ></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="button" class="mr-2 px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300" onclick="closeResponseModal()">
                            Annuler
                        </button>
                        <button type="submit" name="submit_response" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                            Publier
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const successAlert = document.getElementById('successAlert');
            const errorAlert = document.getElementById('errorAlert');
            
            if (successAlert) successAlert.style.display = 'none';
            if (errorAlert) errorAlert.style.display = 'none';
        }, 5000);

        // Modal functions
        function openResponseModal(commentId) {
            document.getElementById('responseCommentId').value = commentId;
            document.getElementById('responseModal').classList.remove('hidden');
            document.getElementById('response').focus();
        }

        function closeResponseModal() {
            document.getElementById('responseModal').classList.add('hidden');
            document.getElementById('responseForm').reset();
        }
    </script>
</body>
</html>
