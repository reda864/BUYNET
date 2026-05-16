<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php';
// $pdo is now available directly from db.php

header('Content-Type: application/json');

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    echo json_encode(['status' => 'error', 'message' => 'Veuillez vous connecter pour ajouter un commentaire.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'], $_POST['rating'], $_POST['comment'])) {
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $comment = trim($_POST['comment']);

    // Validate inputs
    if (!$productId || $productId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'ID produit invalide.']);
        exit();
    }

    if (!$rating || $rating < 1 || $rating > 5) {
        echo json_encode(['status' => 'error', 'message' => 'La notation doit être entre 1 et 5 étoiles.']);
        exit();
    }

    if (empty($comment)) {
        echo json_encode(['status' => 'error', 'message' => 'Le commentaire ne peut pas être vide.']);
        exit();
    }

    try {
        // Always insert a new comment
        $stmt = $pdo->prepare("INSERT INTO reviews (product_id, client_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$productId, $userId, $rating, $comment]);
        $reviewId = $pdo->lastInsertId();
        // Fetch the new comment with user info
        $stmt = $pdo->prepare("SELECT r.*, c.first_name, c.last_name FROM reviews r JOIN clients c ON r.client_id = c.id WHERE r.id = ?");
        $stmt->execute([$reviewId]);
        $newComment = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode([
            'status' => 'success',
            'message' => 'Votre avis a été ajouté.',
            'comment' => [
                'first_name' => $newComment['first_name'],
                'last_name' => $newComment['last_name'],
                'created_at' => $newComment['created_at'],
                'product_name' => '', // Optionally fetch product name if needed
                'rating' => $newComment['rating'],
                'comment' => $newComment['comment']
            ]
        ]);
    } catch (PDOException $e) {
        error_log("Comment error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Erreur lors de l\'ajout du commentaire.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Requête invalide.']);
}
