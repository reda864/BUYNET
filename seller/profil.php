<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['seller_id'])) {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION['seller_id'];

// Fetch seller profile
$stmt = $pdo->prepare("SELECT * FROM sellers WHERE id = ?");
$stmt->execute([$seller_id]);
$seller = $stmt->fetch(PDO::FETCH_ASSOC);

function is_image_file($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
}

function doc_card($filename, $label) {
    if (empty($filename)) return;
    $is_img = is_image_file($filename);
    $src = "uploads/" . htmlspecialchars($filename);
    ?>
    <div class="flex flex-col items-center border rounded-lg ">
        <?php if ($is_img): ?>
            <img src="<?= $src ?>" alt="<?= $label ?>" class="w-60 h-40 object-cover rounded border mb-2 bg-white" onerror="this.onerror=null;this.src='https://via.placeholder.com/160x160?text=No+Image';">
        <?php else: ?>
            <img src="https://via.placeholder.com/160x160?text=No+Image" alt="No Image" class="w-40 h-40 object-cover rounded border mb-2 bg-white">
        <?php endif; ?>
    </div>
    <?php
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil du Vendeur - BuyNet</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <?php include 'sidebar.php'; ?>
        <main class="flex-1 p-4 md:p-8 md:ml-64 mt-14 md:mt-0">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Profil du Vendeur</h1>
            <div class="bg-white rounded-lg shadow p-6 max-w-xl mx-auto">
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Nom:</span>
                    <span class="ml-2 text-gray-900"><?= htmlspecialchars($seller['first_name'] . ' ' . $seller['last_name']) ?></span>
                </div>
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Email:</span>
                    <span class="ml-2 text-gray-900"><?= htmlspecialchars($seller['email']) ?></span>
                </div>
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Nom de la boutique:</span>
                    <span class="ml-2 text-gray-900"><?= htmlspecialchars($seller['shop_name']) ?></span>
                </div>
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Description de la boutique:</span>
                    <span class="ml-2 text-gray-900"><?= htmlspecialchars($seller['shop_description']) ?></span>
                </div>
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Adresse:</span>
                    <span class="ml-2 text-gray-900"><?= htmlspecialchars($seller['address']) ?></span>
                </div>
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Ville:</span>
                    <span class="ml-2 text-gray-900"><?= htmlspecialchars($seller['city']) ?></span>
                </div>
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Téléphone:</span>
                    <span class="ml-2 text-gray-900"><?= htmlspecialchars($seller['phone']) ?></span>
                </div>
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Statut:</span>
                    <span class="ml-2 text-gray-900"><?= htmlspecialchars($seller['status']) ?></span>
                </div>
                <div class="mb-4">
                    <span class="font-semibold text-gray-700">Documents:</span>
                    <div class="flex space-x-4 mt-2">
                        <?php
                        doc_card($seller['id_document1'], 'Document 1');
                        doc_card($seller['id_document2'], 'Document 2');
                        ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html> 