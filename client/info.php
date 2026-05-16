<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BuyNet - Informations</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .info-section {
    display: flex;
    justify-content: space-around;
    padding: 40px 20px;
    background-color: #f8f9fa;
    text-align: center;
}

.info-item {
    flex: 1;
    margin: 10px;
    padding: 30px;
    background-color: #fff;
    border: 1px solid #ddd;
    border-radius: 10px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.info-item:hover {
    transform: translateY(-10px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
}

.info-item h3 {
    margin-bottom: 15px;
    font-size: 20px;
    color: #333;
}

.info-item p {
    font-size: 16px;
    color: #666;
}

.info-item i {
    font-size: 30px;
    color: #007bff;
    margin-bottom: 15px;
}

    </style>
</head>
<body>
    <div class="info-section">
        <div class="info-item">
            <i class="fas fa-shipping-fast"></i>
            <h3>Livraison Gratuite</h3>
            <p>Livraison gratuite sur toutes les commandes</p>
        </div>
        <div class="info-item">
            <i class="fas fa-headset"></i>
            <h3>Support 24/7</h3>
            <p>Contactez-nous 24 heures sur 24</p>
        </div>
        <div class="info-item">
            <i class="fas fa-money-bill-wave"></i>
            <h3>Remboursement 100%</h3>
            <p>Vous avez 30 jours pour retourner</p>
        </div>
        <div class="info-item">
            <i class="fas fa-shield-alt"></i>
            <h3>Paiement Sécurisé</h3>
            <p>Nous garantissons un paiement sécurisé</p>
        </div>
    </div>

    <!-- Font Awesome pour les icônes -->
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
</body>
</html>