<?php
session_start();
require_once '../config/db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Ensure `uploads/` folder exists
$uploadDir = '../seller/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Step configuration
$steps = [
    1 => ['title' => 'Informations Personnelles', 'icon' => 'fa-user', 'fields' => ['first_name', 'last_name', 'email', 'password']],
    2 => ['title' => 'Informations sur la Boutique', 'icon' => 'fa-store', 'fields' => ['shop_name', 'shop_description']],
    3 => ['title' => 'Adresse & Contact', 'icon' => 'fa-map-marker-alt', 'fields' => ['address', 'city', 'phone']],
    4 => ['title' => 'Documents', 'icon' => 'fa-file-upload', 'fields' => ['id_document1', 'id_document2']]
];

$current_step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

// API endpoint for AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token']);
        exit;
    }

    $step = (int)$_POST['step'];
    $data = [];
    $errors = [];

    // Validate inputs
    foreach ($steps[$step]['fields'] as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/pdf'];
            $maxSize = 5 * 1024 * 1024; // 5MB

            if (!in_array($_FILES[$field]['type'], $allowedTypes)) {
                $errors[$field] = 'Invalid file type. Only JPG, PNG and PDF are allowed.';
                continue;
            }

            if ($_FILES[$field]['size'] > $maxSize) {
                $errors[$field] = 'File size too large. Maximum size is 5MB.';
                continue;
            }

            $fileName = uniqid() . '_' . basename($_FILES[$field]['name']);
            $targetFile = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES[$field]['tmp_name'], $targetFile)) {
                $data[$field] = $fileName;
            } else {
                $errors[$field] = 'Error uploading file.';
            }
        } elseif (isset($_POST[$field])) {
            $value = trim($_POST[$field]);
            
            // Input validation
            switch ($field) {
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field] = 'Invalid email format';
                    }
                    break;
                case 'password':
                    if (strlen($value) < 8) {
                        $errors[$field] = 'Password must be at least 8 characters long';
                    }
                    break;
                case 'phone':
                    if (!preg_match('/^[0-9]{10}$/', $value)) {
                        $errors[$field] = 'Invalid phone number format';
                    }
                    break;
            }
            
            if (!isset($errors[$field])) {
                $data[$field] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
        }
    }

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    $_SESSION['step_' . $step] = $data;

    if ($step === count($steps)) {
        $userData = [];
        foreach ($_SESSION as $key => $value) {
            if (strpos($key, 'step_') === 0 && is_array($value)) {
                $userData = array_merge($userData, $value);
            }
        }

        // Encrypt password
        $userData['password'] = password_hash($userData['password'], PASSWORD_BCRYPT);

        try {
            // Start transaction
            $pdo->beginTransaction();

            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM sellers WHERE email = ?");
            $stmt->execute([$userData['email']]);
            if ($stmt->fetch()) {
                throw new Exception('Email already registered');
            }

            // Insert into sellers table
            $stmt = $pdo->prepare("
                INSERT INTO sellers (
                    first_name, last_name, email, password, 
                    shop_name, shop_description, 
                    address, city, phone, 
                    id_document1, id_document2, 
                    status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            $stmt->execute([
                $userData['first_name'],
                $userData['last_name'],
                $userData['email'],
                $userData['password'],
                $userData['shop_name'],
                $userData['shop_description'],
                $userData['address'],
                $userData['city'],
                $userData['phone'],
                $userData['id_document1'] ?? null,
                $userData['id_document2'] ?? null
            ]);

            $pdo->commit();
            session_destroy();
            echo json_encode(['success' => true, 'redirect' => 'login.php']);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
    } else {
        echo json_encode(['success' => true, 'next_step' => $step + 1]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Vendeur</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, rgb(132, 141, 179), rgb(255, 255, 255), rgb(252, 200, 88));
        }
        .step-active {
            border-left: 4px solid #f97316;
            background: linear-gradient(90deg, rgba(249, 115, 22, 0.1) 0%, rgba(249, 115, 22, 0) 100%);
        }
        .input-style {
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
            background: #f8fafc;
        }
        .input-style:focus {
            border-color: #f97316;
            background: white;
            outline: none;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }
        .gradient-button {
            background: linear-gradient(45deg, #f97316, #fbbf24);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .gradient-button:hover {
            background: linear-gradient(45deg, #fbbf24, #f97316);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .gradient-button:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .error-message {
            color: #dc2626;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        .loading {
            position: relative;
            pointer-events: none;
        }
        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid #ffffff;
            border-top-color: transparent;
            border-radius: 50%;
            animation: loading 0.6s linear infinite;
        }
        @keyframes loading {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>
<body>
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl w-full space-y-8">
            <div class="text-center">
                <h1 class="text-4xl font-bold text-black">Inscription Vendeur</h1>
                <p class="mt-2 text-gray-600">Suivez les étapes pour compléter votre inscription.</p>
            </div>
            <div class="card p-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-1">
                        <nav class="space-y-1">
                            <?php foreach ($steps as $step_num => $step): ?>
                                <a href="?step=<?= $step_num ?>" class="<?= $current_step === $step_num ? 'step-active' : '' ?> flex items-center text-sm font-medium px-3 py-2">
                                    <i class="fas fa-<?= $step['icon'] ?> mr-3 h-6 w-6 <?= $current_step === $step_num ? 'text-orange-500' : 'text-gray-400' ?>"></i>
                                    <span><?= $step['title'] ?></span>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    </div>

                    <div class="lg:col-span-2">
                        <h2 class="text-2xl font-bold mb-6"><?= $steps[$current_step]['title'] ?></h2>
                        <form id="registrationForm" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="step" value="<?= $current_step ?>">
                            <?php foreach ($steps[$current_step]['fields'] as $field): ?>
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700"><?= ucfirst(str_replace('_', ' ', $field)) ?></label>
                                    <div class="mt-1">
                                        <?php if (strpos($field, 'id_document') !== false): ?>
                                            <input type="file" name="<?= $field ?>" accept="image/*,.pdf" class="input-style w-full">
                                        <?php else: ?>
                                            <input type="<?= $field === 'password' ? 'password' : 'text' ?>" 
                                                   name="<?= $field ?>" 
                                                   required 
                                                   class="input-style w-full"
                                                   value="<?= isset($_SESSION['step_' . $current_step][$field]) ? htmlspecialchars($_SESSION['step_' . $current_step][$field]) : '' ?>">
                                        <?php endif; ?>
                                        <div class="error-message" id="<?= $field ?>_error"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <button type="submit" class="gradient-button w-full" id="submitButton">
                                <?= $current_step === count($steps) ? 'Terminer l\'inscription' : 'Continuer' ?>
                            </button>
                        </form>
                        <p class="text-center text-sm text-gray-600 mt-4">
                            Déjà un compte ? <a href="login.php" class="font-medium text-indigo-600 hover:text-indigo-500">Connectez-vous</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        $('#registrationForm').on('submit', function(e) {
            e.preventDefault();
            
            const form = $(this);
            const submitButton = $('#submitButton');
            const formData = new FormData(this);
            
            // Clear previous errors
            $('.error-message').empty();
            
            // Disable submit button and show loading state
            submitButton.prop('disabled', true).addClass('loading');
            
            $.ajax({
                url: window.location.href,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                xhr: function() {
                    const xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener('progress', function(e) {
                        if (e.lengthComputable) {
                            const percent = Math.round((e.loaded / e.total) * 100);
                            // You can add a progress bar here if needed
                        }
                    }, false);
                    return xhr;
                },
                success: function(response) {
                    if (response.success) {
                        if (response.redirect) {
                            window.location.href = response.redirect;
                        } else if (response.next_step) {
                            window.location.href = '?step=' + response.next_step;
                        }
                    } else {
                        if (response.errors) {
                            Object.keys(response.errors).forEach(function(field) {
                                $('#' + field + '_error').text(response.errors[field]);
                            });
                        } else {
                            alert(response.message || 'Une erreur est survenue');
                        }
                    }
                },
                error: function() {
                    alert('Une erreur est survenue lors de la communication avec le serveur');
                },
                complete: function() {
                    submitButton.prop('disabled', false).removeClass('loading');
                }
            });
        });
    });
    </script>
</body>
</html>