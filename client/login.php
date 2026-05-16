<?php
require_once '../config/db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF token generation (simple procedural version)
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Generate CSRF token for the form
$csrf_token = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check for CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
        exit;
    }
    
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
        exit;
    }

    try {
        // Fetch user from the database
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid email or password']);
            exit;
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid email or password']);
            exit;
        }

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_first_name'] = $user['first_name'];

        echo json_encode(['status' => 'success', 'message' => 'Login successful']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?= isset($_SESSION['lang']) ? $_SESSION['lang'] : 'fr' ?>" <?= (isset($_SESSION['lang']) && $_SESSION['lang'] === 'ar') ? 'dir="rtl"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - BuyNet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(135deg, rgb(132, 141, 179), rgb(255, 255, 255), rgb(252, 200, 88));
            min-height: 100vh;
            font-family: 'Segoe UI', Arial, sans-serif;
            display: flex;
            align-items: center;
        }
        .form-container {
            max-width: 500px;
            margin: 30px auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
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
            background: rgba(255, 255, 255, 0.9);
        }
        .form-control:focus {
            border-color: #ffcc00;
            box-shadow: 0 0 15px rgba(255, 204, 0, 0.3);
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
            box-shadow: 0 5px 15px rgba(255, 204, 0, 0.4);
        }
        .register-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .register-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(0, 0, 0, 0.3);
            border-radius: 50%;
            border-top-color: #000;
            animation: spin 1s ease-in-out infinite;
            margin: 0 auto;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        /* Password strength indicator */
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .password-feedback {
            font-size: 12px;
            margin-top: 5px;
        }
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
        }
        .password-container {
            position: relative;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2 class="text-center mb-4">Connexion</h2>
            <form id="loginForm">
                <input type="hidden" name="csrf_token" id="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="Votre email" required>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe</label>
                    <div class="password-container">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Mot de passe" required minlength="8">
                        <span class="password-toggle" id="passwordToggle">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>
                
            
                
                <button type="submit" class="btn btn-primary w-100">
                    <span class="button-text">Se connecter</span>
                    <div class="loading-spinner"></div>
                </button>
                
                <div class="d-flex justify-content-between mt-3">
                    <p class="register-link">Pas encore de compte ? <a href="./register.php">Inscrivez-vous</a></p>
                </div>
            </form>
            <div id="responseMessage" class="mt-3 text-center"></div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script>
        $(document).ready(function() {
            // Toggle password visibility
            $('#passwordToggle').click(function() {
                const passwordField = $('#password');
                const icon = $(this).find('i');
                
                if (passwordField.attr('type') === 'password') {
                    passwordField.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    passwordField.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });

            // Handle form submission
            $('#loginForm').on('submit', function(e) {
                e.preventDefault();

                $('.button-text').hide();
                $('.loading-spinner').show();

                // Form data collection
                const formData = {
                    email: $('#email').val(),
                    password: $('#password').val(),
                    csrf_token: $('#csrf_token').val(),
                    remember: $('#remember').is(':checked') ? 'on' : 'off'
                };

                console.log('Submitting form with data:', {
                    email: formData.email,
                    csrf_token: formData.csrf_token,
                    remember: formData.remember
                });

                // AJAX submission
                $.ajax({
                    url: 'login.php',
                    type: 'POST',
                    dataType: 'json',
                    data: formData,
                    success: function(response) {
                        console.log('Login response:', response);
                        
                        if (response.status === 'success') {
                            $('#responseMessage').html('<div class="alert alert-success">' + response.message + '</div>');
                            console.log('Login successful, redirecting to index.php in 2 seconds');
                            
                            // Set a simpler, more direct redirect method
                            setTimeout(function() {
                                console.log('Executing redirect now');
                                window.location.replace('./index.php');
                            }, 2000);
                        } else {
                            // Show the error message
                            $('#responseMessage').html('<div class="alert alert-danger">' + response.message + '</div>');
                            if (response.debug) {
                                console.error('Debug error:', response.debug);
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Ajax error details:', {
                            status: status,
                            error: error,
                            response: xhr.responseText
                        });
                        try {
                            // Try to parse response as JSON
                            const errorResponse = JSON.parse(xhr.responseText);
                            $('#responseMessage').html('<div class="alert alert-danger">' + (errorResponse.message || 'Une erreur s\'est produite, veuillez réessayer.') + '</div>');
                        } catch (e) {
                            // If not JSON, show generic error
                            $('#responseMessage').html('<div class="alert alert-danger">Une erreur s\'est produite, veuillez réessayer.</div>');
                        }
                    },
                    complete: function() {
                        $('.button-text').show();
                        $('.loading-spinner').hide();
                    }
                });
            });
            
            // Log out if session expired
            <?php if (isset($_GET['session_expired']) && $_GET['session_expired'] === '1'): ?>
            $('#responseMessage').html('<div class="alert alert-warning">Votre session a expiré. Veuillez vous reconnecter.</div>');
            <?php endif; ?>
        });
    </script>
</body>
</html>
