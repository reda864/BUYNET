<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Include the database connection file
require_once '../config/db.php';

$userId = $_SESSION['user_id'];
$successMessage = '';
$errorMessage = '';

// Fetch user information
try {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    $errorMessage = "Erreur lors de la récupération des informations utilisateur: " . $e->getMessage();
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    // Get form data
    $firstName = trim(htmlspecialchars($_POST['first_name']));
    $lastName = trim(htmlspecialchars($_POST['last_name']));
    $phone = trim(htmlspecialchars($_POST['phone'] ?? ''));
    $address = trim(htmlspecialchars($_POST['address'] ?? ''));
    $city = trim(htmlspecialchars($_POST['city'] ?? ''));
    
    // Validate inputs
    if (empty($firstName) || empty($lastName)) {
        $errorMessage = "Les champs nom et prénom sont obligatoires.";
    } else {
        try {
            // Handle profile picture upload
            $profilePicture = isset($user['profile_picture']) ? $user['profile_picture'] : ''; // Keep existing image by default
            
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../assets/img/profiles/';
                
                // Create directory if it doesn't exist
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $fileName = time() . '_' . basename($_FILES['profile_picture']['name']);
                $uploadPath = $uploadDir . $fileName;
                
                // Check if the file is an image
                $imageFileType = strtolower(pathinfo($uploadPath, PATHINFO_EXTENSION));
                $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (!in_array($imageFileType, $allowedTypes)) {
                    $errorMessage = "Seuls les fichiers JPG, JPEG, PNG et GIF sont autorisés.";
                } elseif ($_FILES['profile_picture']['size'] > 5000000) { // 5MB max
                    $errorMessage = "Le fichier est trop volumineux. La taille maximale est de 5MB.";
                } else {
                    // Delete old image if it exists
                    if ($profilePicture && $profilePicture !== 'default.jpg' && file_exists($uploadDir . $profilePicture)) {
                        unlink($uploadDir . $profilePicture);
                    }
                    
                    // Move the uploaded file
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
                        $profilePicture = $fileName;
                    } else {
                        $errorMessage = "Une erreur est survenue lors du téléchargement de l'image.";
                    }
                }
            }
            
            if (empty($errorMessage)) {
                try {
                    // Update user profile
                    $stmt = $pdo->prepare("
                        UPDATE clients 
                        SET first_name = ?, last_name = ?, phone = ?, address = ?, city = ?, profile_picture = ? 
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([$firstName, $lastName, $phone, $address, $city, $profilePicture, $userId]);
                    
                    if ($result) {
                        $successMessage = "Profil mis à jour avec succès!";
                        
                        // Reload user data
                        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
                        $stmt->execute([$userId]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    } else {
                        $errorMessage = "Échec de la mise à jour du profil. Veuillez réessayer.";
                    }
                } catch (PDOException $e) {
                    $errorMessage = "Erreur lors de la mise à jour du profil: " . $e->getMessage();
                }
            }
        } catch (PDOException $e) {
            $errorMessage = "Erreur lors de la mise à jour du profil: " . $e->getMessage();
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validate new password
    if (strlen($newPassword) < 8) {
        $errorMessage = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
    } elseif ($newPassword !== $confirmPassword) {
        $errorMessage = "Les mots de passe ne correspondent pas.";
    } else {
        try {
            // Verify current password
            if (password_verify($currentPassword, $user['password'])) {
                // Hash the new password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                
                // Update password
                $stmt = $pdo->prepare("UPDATE clients SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $userId]);
                
                $successMessage = "Mot de passe mis à jour avec succès!";
            } else {
                $errorMessage = "Le mot de passe actuel est incorrect.";
            }
        } catch (PDOException $e) {
            $errorMessage = "Erreur lors de la mise à jour du mot de passe: " . $e->getMessage();
        }
    }
}

// Default profile picture
$profilePicPath = '';
if (isset($user['profile_picture']) && !empty($user['profile_picture'])) {
    $profilePicPath = '../assets/img/profiles/' . $user['profile_picture'];
}

if (empty($profilePicPath) || !file_exists($profilePicPath)) {
    $profilePicPath = 'https://ui-avatars.com/api/?name=' . urlencode(($user['first_name'] ?? '') . '+' . ($user['last_name'] ?? '')) . '&background=FFD000&color=232F3E&size=150';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - BuyNet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #ffd000;
            --secondary-color: #ff9900;
            --dark-color: #232f3e;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #333;
        }
        
        .profile-container {
            max-width: 900px;
            margin: 40px auto;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: var(--dark-color);
            padding: 30px;
            text-align: center;
        }
        
        .profile-picture-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
        }
        
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #fff;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .profile-picture-edit {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #fff;
            border-radius: 50%;
            padding: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            cursor: pointer;
        }
        
        .profile-info {
            padding: 30px;
        }
        
        .form-control {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #ddd;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(255, 208, 0, 0.25);
        }
        
        .custom-file-upload {
            display: none;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: var(--dark-color);
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(255, 208, 0, 0.3);
            background: linear-gradient(45deg, var(--secondary-color), var(--primary-color));
        }
        
        .nav-tabs {
            border-bottom: 1px solid #ddd;
        }
        
        .nav-tabs .nav-link {
            border: none;
            color: #666;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 0;
            transition: all 0.3s ease;
        }
        
        .nav-tabs .nav-link:hover {
            color: var(--secondary-color);
        }
        
        .nav-tabs .nav-link.active {
            color: var(--dark-color);
            background-color: transparent;
            border-bottom: 3px solid var(--primary-color);
        }
        
        .tab-content {
            padding: 30px 0;
        }
        
        .alert {
            border-radius: 8px;
            font-weight: 500;
        }
        
        .return-home {
            margin-top: 20px;
            text-align: center;
        }
        
        .return-home a {
            color: var(--dark-color);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .return-home a:hover {
            color: var(--secondary-color);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="profile-container">
            <div class="profile-header">
                <div class="profile-picture-container">
                    <img id="profileImage" src="<?= $profilePicPath ?>" alt="Photo de profil" class="profile-picture">
                    <label for="profilePictureInput" class="profile-picture-edit">
                        <i class="fas fa-camera"></i>
                    </label>
                </div>
                <h2><?= htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></h2>
                <p><?= htmlspecialchars($user['email'] ?? '') ?></p>
            </div>
            
            <div class="profile-info">
                <?php if ($successMessage): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?= $successMessage ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($errorMessage): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?= $errorMessage ?>
                    </div>
                <?php endif; ?>
                
                <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="true">Informations personnelles</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab" aria-controls="password" aria-selected="false">Mot de passe</button>
                    </li>
                </ul>
                
                <div class="tab-content" id="profileTabsContent">
                    <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab">
                        <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data">
                            <input type="file" id="profilePictureInput" name="profile_picture" class="custom-file-upload" accept="image/*">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="first_name" class="form-label">Prénom</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="last_name" class="form-label">Nom</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled>
                                <small class="text-muted">L'email ne peut pas être modifié</small>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label">Adresse</label>
                                <textarea class="form-control" id="address" name="address" rows="2"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="city" class="form-label">Ville</label>
                                <input type="text" class="form-control" id="city" name="city" value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                            </div>
                            <button type="submit" name="update_profile" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-save me-2"></i>Mettre à jour le profil
                            </button>
                        </form>
                    </div>
                    
                    <div class="tab-pane fade" id="password" role="tabpanel" aria-labelledby="password-tab">
                        <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Mot de passe actuel</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="new_password" class="form-label">Nouveau mot de passe</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8">
                                <small class="text-muted">Au moins 8 caractères</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            
                            <button type="submit" name="change_password" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-key me-2"></i>Changer le mot de passe
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="return-home">
                    <a href="index.php"><i class="fas fa-arrow-left me-2"></i>Retour à l'accueil</a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview profile picture before upload
        const profilePictureInput = document.getElementById('profilePictureInput');
        const profileImage = document.getElementById('profileImage');
        
        profilePictureInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    profileImage.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Improved alert handling - fade out alerts instead of hiding them
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            if (alerts.length > 0) {
                setTimeout(() => {
                    alerts.forEach(alert => {
                        alert.style.opacity = '1';
                        alert.style.transition = 'opacity 1s ease-in-out';
                        alert.style.opacity = '0';
                        
                        setTimeout(() => {
                            alert.style.display = 'none';
                        }, 1000);
                    });
                }, 4000);
            }
        });
        
        // Prevent form auto-submission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>
