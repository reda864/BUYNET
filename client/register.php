<?php
// register.php

require_once '../config/db.php';
session_start();

// Use $pdo directly, no DB class

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $first_name = trim(htmlspecialchars($_POST['nom']));
    $last_name  = trim(htmlspecialchars($_POST['prenom']));
    $phone      = trim(htmlspecialchars($_POST['phone']));
    $email      = trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL));
    $password   = $_POST['password'];

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
        exit;
    }

    // Validate phone number format (allows optional + and 8-15 digits)
    if (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid phone number']);
        exit;
    }

    // Ensure password meets criteria
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Password must be at least 8 characters long and include letters and numbers'
        ]);
        exit;
    }

    try {
        // Check if email already exists in the clients table
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->rowCount() > 0) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
        } else {
            // Hash the password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO clients (first_name, last_name, phone, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$first_name, $last_name, $phone, $email, $hashedPassword]);
            echo json_encode(['status' => 'success', 'message' => 'Registration successful']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - BuyNet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(135deg, rgb(132,141,179), rgb(255,255,255), rgb(252,200,88));
            min-height: 100vh;
            font-family: 'Segoe UI', Arial, sans-serif;
            display: flex;
            align-items: center;
        }
        .form-container {
            max-width: 500px;
            margin: 30px auto;
            background: rgba(255,255,255,0.95);
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            border-radius: 20px;
            position: relative;
            overflow: hidden;
        }
        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, transparent, #ffcc00, transparent);
            animation: loading 2s linear infinite;
        }
        @keyframes loading {
            0% { left: -100%; }
            100% { left: 100%; }
        }
        .form-control {
            border: 2px solid #eee;
            border-radius: 10px;
            padding: 12px;
            transition: all 0.3s ease;
            background: rgba(255,255,255,0.9);
        }
        .form-control:focus {
            border-color: #ffcc00;
            box-shadow: 0 0 15px rgba(255,204,0,0.3);
            transform: translateY(-2px);
        }
        .btn-primary {
            background: linear-gradient(45deg, #ffcc00, #ff9900);
            border: none;
            color: #000;
            font-weight: bold;
            padding: 12px;
            border-radius: 10px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-primary:hover {
            background: linear-gradient(45deg, #ff9900, #ffcc00);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(255,204,0,0.4);
        }
        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #ffcc00;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2 class="text-center mb-4">Inscription</h2>
            <form id="registrationForm" method="POST">
                <div class="mb-3">
                    <input type="text" class="form-control" name="nom" id="nom" placeholder="Votre nom" required>
                </div>
                <div class="mb-3">
                    <input type="text" class="form-control" name="prenom" id="prenom" placeholder="Votre prénom" required>
                </div>
                <div class="mb-3">
                    <input type="tel" class="form-control" name="phone" id="phone" placeholder="Numéro de téléphone" required pattern="[0-9]{10}">
                </div>
                <div class="mb-3">
                    <input type="email" class="form-control" name="email" id="email" placeholder="Votre email" required>
                </div>
                <div class="mb-3">
                    <input type="password" class="form-control" name="password" id="password" placeholder="Mot de passe" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <span class="button-text">S'inscrire</span>
                    <div class="loading-spinner"></div>
                </button>
                <p class="login-link">Déjà un compte ? <a href="login.php">Connectez-vous</a></p>
            </form>
            <div id="responseMessage" class="mt-3 text-center"></div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#registrationForm').on('submit', function(e) {
                e.preventDefault();

                $('.button-text').hide();
                $('.loading-spinner').show();

                const formData = {
                    nom: $('#nom').val(),
                    prenom: $('#prenom').val(),
                    phone: $('#phone').val(),
                    email: $('#email').val(),
                    password: $('#password').val()
                };

                $.ajax({
                    url: 'register.php', // Ensure the path is correct
                    type: 'POST',
                    dataType: 'json',
                    data: formData,
                    success: function(response) {
                        console.log('Server response:', response);
                        if (response.status === 'success') {
                            $('#responseMessage').html('<div class="alert alert-success">' + response.message + '</div>');
                            setTimeout(() => {
                                window.location.href = 'login.php';
                            }, 2000);
                        } else {
                            $('#responseMessage').html('<div class="alert alert-danger">' + response.message + '</div>');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Ajax error:', error);
                        $('#responseMessage').html('<div class="alert alert-danger">Une erreur s\'est produite, veuillez réessayer.</div>');
                    },
                    complete: function() {
                        $('.button-text').show();
                        $('.loading-spinner').hide();
                    }
                });
            });
        });
    </script>
</body>
</html>
