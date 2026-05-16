<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu de Navigation Amélioré</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        
.nav-container {
    background-image: linear-gradient(45deg, #ffe57f);
    padding: 0 2rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.main-nav {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 70px;
}

.nav-links {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.nav-links a {
    color: black;
    text-decoration: none;
    padding: 0.75rem 1rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 0.9rem;
    position: relative;
    transition: all 0.3s ease;
}

.nav-links a:hover {
    color:#fbbf24;
    
}

.nav-links a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    width: 0;
    height: 2px;
    background: #fbbf24;
    transition: all 0.3s ease;
    transform: translateX(-50%);
}

.nav-links a:hover::after {
    width: 80%;
}

.browse-categories {
    position: relative;
}

.browse-categories > a {
    background: #fbbf24;
    color: #1e3a8a !important;
    border-radius: 8px;
    padding: 0.75rem 1.5rem !important;
    font-weight: 600;
    text-decoration: none;
}

.browse-categories > a:hover {
    background: #f59e0b;
    transform: translateY(-2px);
}

.dropdown {
    position: relative;
}

.dropdown-content {
    position: absolute;
    top: 100%;
    left: 0;
    background: white;
    min-width: 220px;
    border-radius: 8px;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    opacity: 0;
    visibility: hidden;
    transform: translateY(10px);
    transition: all 0.3s ease;
    z-index: 100;
}

.dropdown:hover .dropdown-content {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-content a {
    color: #1f2937;
    padding: 0.75rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.dropdown-content a:hover {
    background: #f3f4f6;
    color: #2563eb;
}

.mega-menu {
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%) translateY(10px);
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
    padding: 2rem;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    z-index: 100;
    width: 1000px;
}

.dropdown:hover .mega-menu {
    opacity: 1;
    visibility: visible;
    transform: translateX(-50%) translateY(0);
}

.mega-menu-content {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 2rem;
}

.category-section h3 {
    color: #2563eb;
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.category-section ul {
    list-style: none;
}

.category-section ul li a {
    color: #4b5563;
    padding: 0.5rem 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.2s ease;
}

.category-section ul li a:hover {
    color: #2563eb;
    transform: translateX(5px);
}

/* Styles des icônes */
.icon-container {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    border-radius: 6px;
    background: rgba(37, 99, 235, 0.1);
    color: #2563eb;
}

/* Ajustements responsives */
@media (max-width: 1200px) {
    .mega-menu {
        width: 90vw;
    }
}

@media (max-width: 768px) {
    .nav-container {
        padding: 0 1rem;
    }
    
    .mega-menu-content {
        grid-template-columns: repeat(2, 1fr);
    }
}

    </style>
</head>
<body>
    <div class="nav-container">
        <nav class="main-nav">
            <!-- Browse Categories -->
            <div class="browse-categories">
                <a href="products.php">
                    <i class="fas fa-bars"></i>
                    Parcourir les catégories
                </a>
            </div>

            <!-- Navigation Links -->
            <div class="nav-links">
                
                

                <!-- Pages Dropdown -->
                <div class="dropdown">
                    <a href="#">
                        <i class="fas fa-file-alt"></i>
                        PAGES
                    </a>
                    <div class="dropdown-content">
                        <a href="../visitor/contact.php"><i class="fas fa-envelope"></i>Contactez-nous</a>
                    </div>
                </div>

                <!-- Boutique Mega Menu -->
                <div class="dropdown">
                    <a href="products.php">
                        <i class="fas fa-shopping-bag"></i>
                        BOUTIQUE
                    </a>
                    <div class="mega-menu">
                        <div class="mega-menu-content">
                            <?php
                            require_once '../config/db.php';

                            // Fetch main categories (parent_id is NULL)
                            $mainCategories = $pdo->query("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY name ASC")->fetchAll();

                            // Fetch subcategories for each main category
                            $subcategories = [];
                            foreach ($mainCategories as $main) {
                                $stmt = $pdo->prepare("SELECT id, name FROM categories WHERE parent_id = ? ORDER BY name ASC");
                                $stmt->execute([$main['id']]);
                                $subcategories[$main['id']] = $stmt->fetchAll();
                            }
                            ?>

                            <?php foreach ($mainCategories as $main): ?>
                            <div class="category-section">
                                <h3><i class="fas fa-shopping-bag"></i> <?= htmlspecialchars($main['name']) ?></h3>
                                <ul>
                                    <?php foreach ($subcategories[$main['id']] as $sub): ?>
                                    <li><a href="products.php?category_id=<?= $sub['id'] ?>"><i class="fas fa-angle-right"></i><?= htmlspecialchars($sub['name']) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Products Dropdown -->
                <div class="dropdown">
                    <a href="#">
                        <i class="fas fa-box-open"></i>
                        PRODUITS
                    </a>
                    <div class="dropdown-content">
                        <a href="products.php"><i class="fas fa-list"></i>Tous les produits</a>
                    </div>
                </div>
            </div>
        </nav>
    </div>
</body>
</html>