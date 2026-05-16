<?php if (!isset($GLOBALS['__SIDEBAR_INCLUDED__'])): $GLOBALS['__SIDEBAR_INCLUDED__'] = true; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #23272b;
            --secondary-color: #0d6efd;
            --text-color: #bdbdbd;
            --hover-color: #0d6efd;
        }

        body {
            background: #f8f9fa;
            min-height: 100vh;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--primary-color);
            color: #fff;
            z-index: 1000;
            padding-top: 1rem;
            box-shadow: 2px 0 8px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .sidebar .nav-link {
            color: var(--text-color);
            font-size: 1.1rem;
            padding: 0.75rem 1.5rem;
            border-radius: 0 30px 30px 0;
            margin-bottom: 0.25rem;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar .nav-link.active, 
        .sidebar .nav-link:hover {
            background: var(--hover-color);
            color: #fff;
            transform: translateX(5px);
        }

        .sidebar .nav-link i {
            min-width: 22px;
            text-align: center;
        }

        .sidebar .nav {
            flex-direction: column;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
            transition: transform 0.2s ease;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            border-top: none;
            font-weight: 600;
        }

        .badge {
            padding: 0.5em 0.75em;
            font-weight: 500;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                box-shadow: none;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body>
    <div class="sidebar d-flex flex-column">
        <div class="mb-4 text-center">
            <span class="fs-4 fw-bold">Admin Panel</span>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= (basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'') ?>" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Tableau de Bord
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= (basename($_SERVER['PHP_SELF'])=='users.php'?'active':'') ?>" href="users.php">
                    <i class="fas fa-users"></i> Utilisateurs
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= (basename($_SERVER['PHP_SELF'])=='products.php'?'active':'') ?>" href="products.php">
                    <i class="fas fa-box"></i> Produits
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= (basename($_SERVER['PHP_SELF'])=='orders.php'?'active':'') ?>" href="orders.php">
                    <i class="fas fa-shopping-cart"></i> Commandes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= (basename($_SERVER['PHP_SELF'])=='categories.php'?'active':'') ?>" href="categories.php">
                    <i class="fas fa-tags"></i> Catégories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= (basename($_SERVER['PHP_SELF'])=='reviews.php'?'active':'') ?>" href="reviews.php">
                    <i class="fas fa-star"></i> Avis
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= (basename($_SERVER['PHP_SELF'])=='advertisements.php'?'active':'') ?>" href="advertisements.php">
                    <i class="fas fa-bullhorn"></i> Annonces
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= (basename($_SERVER['PHP_SELF'])=='contact_messages.php'?'active':'') ?>" href="contact_messages.php">
                    <i class="fas fa-envelope"></i> Messages
                    <?php
                    // Get unread messages count
                    $stmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'");
                    $unread_count = $stmt->fetchColumn();
                    if ($unread_count > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-2"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item mt-auto">
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </li>
        </ul>
    </div>
    <div class="main-content">
<?php else: ?>
    </div>
</body>
</html>
<?php endif; ?>