<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
session_start();

// Include Database Connection
require_once '../config/db.php';

// Check if seller is already logged in
if (isset($_SESSION['seller_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM sellers WHERE email = ?");
            $stmt->execute([$email]);
            $seller = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($seller) {
                // Debug: show status
                // echo '<pre>Status: ' . $seller['status'] . '</pre>';
            }

            if ($seller && password_verify($password, $seller['password'])) {
                if ($seller['status'] === 'pending') {
                    $error = "Votre compte n'a pas encore été approuvé par l'administrateur.";
                } elseif ($seller['status'] === 'suspended') {
                    $error = "Votre compte a été suspendu. Veuillez contacter l'administrateur.";
                } elseif ($seller['status'] === 'active') {
                    $_SESSION['seller_id'] = $seller['id'];
                    $_SESSION['seller_email'] = $seller['email'];
                    $_SESSION['seller_name'] = $seller['first_name'] . ' ' . $seller['last_name'];
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = "Statut de compte inconnu. Veuillez contacter l'administrateur.";
                }
            } else {
                $error = 'Email ou mot de passe incorrect';
            }
        } catch (PDOException $e) {
            $error = 'Une erreur est survenue. Veuillez réessayer plus tard. ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Vendeur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, rgb(132, 141, 179), rgb(255, 255, 255), rgb(252, 200, 88));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-control {
            border: 1px solid #e5e7eb;
            padding: 0.75rem 1rem;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #f97316;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }
        .btn-primary {
            background: linear-gradient(45deg, #f97316, #fbbf24);
            border: none;
            padding: 0.75rem 1rem;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(45deg, #fbbf24, #f97316);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="text-center mb-4">
            <h1 class="h3 font-weight-normal">Connexion Vendeur</h1>
            <p class="text-muted">Connectez-vous à votre espace vendeur</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Se connecter</button>
        </form>

        <div class="text-center mt-3">
            <p class="text-muted">Pas encore de compte ? <a href="register.php" class="text-primary">S'inscrire</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
