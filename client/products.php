<?php
require_once '../config/db.php';

// Check if database connection exists
if (!isset($pdo)) {
    die("Database connection not established. Please check your db.php configuration.");
}

/**
 * Count total number of products with optional filters
 */
function getTotalProducts($pdo, $filters = []) {
    $sql = "SELECT COUNT(*) FROM products p 
            JOIN categories c ON p.category_id = c.id
            JOIN sellers s ON p.seller_id = s.id
            WHERE p.status = 'active'";
    
    $params = [];
    
    // Add search filter
    if (!empty($filters['search'])) {
        $sql .= " AND (p.name LIKE :search OR p.description LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    
    // Add category filter
    if (!empty($filters['category_id'])) {
        $sql .= " AND (p.category_id = :category_id OR c.parent_id = :category_id)";
        $params[':category_id'] = $filters['category_id'];
    }
    
    // Add price range filters
    if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
        $sql .= " AND p.price >= :min_price";
        $params[':min_price'] = $filters['min_price'];
    }
    
    if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
        $sql .= " AND p.price <= :max_price";
        $params[':max_price'] = $filters['max_price'];
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    return $stmt->fetchColumn();
}

/**
 * Fetch products with average rating, using limit & offset for pagination
 * and optional filters
 */
function getProducts($pdo, $limit, $offset, $filters = [], $sort = 'newest') {
    $sql = "
        SELECT 
            p.*, 
            c.name AS category_name,
            c.parent_id,
            (SELECT name FROM categories WHERE id = c.parent_id) AS parent_category_name,
            s.first_name AS seller_name, 
            s.shop_name,
            (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
            pi.image_url AS image_url
        FROM products p
        JOIN categories c ON p.category_id = c.id
        JOIN sellers s ON p.seller_id = s.id
        LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
        WHERE p.status = 'active'";
    
    $params = [];
    
    // Add search filter
    if (!empty($filters['search'])) {
        $sql .= " AND (p.name LIKE :search OR p.description LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    
    // Add category filter
    if (!empty($filters['category_id'])) {
        $sql .= " AND (p.category_id = :category_id OR c.parent_id = :category_id)";
        $params[':category_id'] = $filters['category_id'];
    }
    
    // Add price range filters
    if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
        $sql .= " AND p.price >= :min_price";
        $params[':min_price'] = $filters['min_price'];
    }
    
    if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
        $sql .= " AND p.price <= :max_price";
        $params[':max_price'] = $filters['max_price'];
    }
    
    // Add sorting options
    switch ($sort) {
        case 'price_low':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'name_asc':
            $sql .= " ORDER BY p.name ASC";
            break;
        case 'name_desc':
            $sql .= " ORDER BY p.name DESC";
            break;
        case 'rating':
            $sql .= " ORDER BY avg_rating DESC, p.created_at DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY p.created_at DESC";
    }
    
    $sql .= " LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    
    // Bind all parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Render an error message
 */
function renderError($message) {
    echo "<div style='color:red;'>ERROR: " . htmlspecialchars($message) . "</div>";
}

/**
 * Main function to list products with pagination
 */
function listProducts() {
    try {
        // Get PDO connection from db.php
        global $pdo;
        
        $limit = 12; // products per page
        $page = isset($_GET['p']) && is_numeric($_GET['p']) ? (int)$_GET['p'] : 1;
        $offset = ($page - 1) * $limit;

        $filters = [];
        if (isset($_GET['search'])) {
            $filters['search'] = $_GET['search'];
        }
        if (isset($_GET['category_id'])) {
            $filters['category_id'] = $_GET['category_id'];
        }
        if (isset($_GET['min_price'])) {
            $filters['min_price'] = $_GET['min_price'];
        }
        if (isset($_GET['max_price'])) {
            $filters['max_price'] = $_GET['max_price'];
        }
        
        // Get sort parameter
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

        $totalProducts = getTotalProducts($pdo, $filters);
        $products = getProducts($pdo, $limit, $offset, $filters, $sort);
        $totalPages = ceil($totalProducts / $limit);

        renderView($pdo, $products, $page, $totalPages, $filters, $sort, $totalProducts);
    } catch (Exception $e) {
        renderError("An error occurred while fetching products: " . $e->getMessage());
    }
}


function renderView($pdo, $products, $page, $totalPages, $filters, $sort = 'newest', $totalProducts = 0) {
    // Helper functions for escaping data and formatting prices
    function e($data) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    function formatPrice($price) {
        return number_format($price, 2, ',', ' ') . ' DH';
    }
    
    // Get all categories for filter dropdown
    $categories = [];
    try {
        $stmt = $pdo->query("SELECT id, name, parent_id FROM categories ORDER BY parent_id, name");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Just continue without categories if there's an error
    }
    
    // Organize categories by parent
    $mainCategories = [];
    $subCategories = [];
    foreach ($categories as $category) {
        if (!$category['parent_id']) {
            $mainCategories[$category['id']] = $category;
        } else {
            if (!isset($subCategories[$category['parent_id']])) {
                $subCategories[$category['parent_id']] = [];
            }
            $subCategories[$category['parent_id']][] = $category;
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Nos Produits - BuyNet</title>
        <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <style>
            body {
                font-family: 'Inter', sans-serif;
                background-color: #f5f5f5;
                margin: 0;
                padding: 20px;
            }
            .container {
                max-width: 1200px;
                margin: 20px auto;
                padding: 20px;
            }
            .header h1 {
                text-align: center;
                color: #232f3e;
                margin-bottom: 30px;
            }
            .products-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
            .product-card {
                background: white;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            .product-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 15px rgba(0,0,0,0.1);
            }
            .product-image {
                height: 200px;
                overflow: hidden;
                display: flex;
                justify-content: center;
                align-items: center;
            }
             .product-image img {
                display: block;
                max-width: 100%;
                height: auto;
                object-fit: cover;
                max-height: 200px;
            }
            .product-details {
                padding: 15px;
                display: block;
            }
            .category-tag {
                display: inline-block;
                padding: 5px 10px;
                border-radius: 3px;
                background-color: #f0f0f0;
                color: #666;
                font-size: 12px;
                margin-bottom: 8px;
            }
            .product-name {
                font-weight: 600;
                font-size: 16px;
                color: #000;
                margin-bottom: 5px;
            }
            .product-price {
                font-weight: 700;
                font-size: 18px;
                color: #000;
            }
            .seller-name {
                font-size: 13px;
                color: #666;
                margin-bottom: 15px;
            }
            .btn-container {
                display: flex;
                gap: 10px;
                margin-top: 15px;
            }
            .btn {
                flex: 1;
                padding: 8px 10px;
                border: none;
                border-radius: 5px;
                font-size: 14px;
                cursor: pointer;
                transition: background-color 0.3s;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
            }
            .btn-cart {
                background-color: #ffd000;
                color: #000;
            }
            .btn-cart:hover {
                background-color: #e5bb00;
            }
            .btn-wishlist {
                background-color: #ff3737;
                color: #ffffff;
                border: 1px solid #ddd;
            }
            .btn-wishlist:hover {
                background-color: #ff6b6b;
            }
            .btn-detail {
                background-color: #34C759;
                color: #fff;
            }
            .btn-detail:hover {
                background-color: #2ecc71;
            }
            .rating {
                color: #ffd000;
                display: inline-block;
                margin-right: 5px;
            }
            .pagination {
                display: flex;
                justify-content: center;
                align-items: center;
                margin-top: 40px;
                gap: 10px;
            }
            .pagination a, .pagination span {
                display: inline-block;
                padding: 8px 12px;
                border-radius: 4px;
                text-decoration: none;
            }
            .pagination a {
                background-color: #f5f5f5;
                color: #333;
                border: 1px solid #ddd;
                transition: background-color 0.3s;
            }
            .pagination a:hover {
                background-color: #ebebeb;
            }
            .pagination .current {
                background-color: #ffd000;
                color: #000;
                border: 1px solid #e5bb00;
            }
            .login-alert-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 1000;
                visibility: hidden;
                opacity: 0;
                transition: opacity 0.3s, visibility 0.3s;
            }
            .login-alert-overlay.active {
                visibility: visible;
                opacity: 1;
            }
            .login-alert {
                background: white;
                padding: 30px;
                border-radius: 10px;
                text-align: center;
                max-width: 400px;
                width: 90%;
            }
            .login-alert h3 {
                margin-top: 0;
                font-size: 20px;
            }
            .alert-buttons {
                display: flex;
                justify-content: center;
                gap: 15px;
                margin-top: 20px;
            }
            .alert-btn {
                padding: 10px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
            }
            .alert-btn.primary {
                background-color: #ffd000;
                color: #000;
            }
            .alert-btn.secondary {
                background-color: #f5f5f5;
                color: #333;
                border: 1px solid #ddd;
            }
            .filter-section {
                background: white;
                border-radius: 10px;
                padding: 20px;
                margin-bottom: 30px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .filter-form {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 15px;
            }
            .filter-group {
                margin-bottom: 15px;
            }
            .filter-label {
                display: block;
                font-weight: 500;
                margin-bottom: 5px;
                color: #333;
            }
            .filter-input {
                width: 100%;
                padding: 8px 12px;
                border: 1px solid #ddd;
                border-radius: 5px;
                font-size: 14px;
            }
            .filter-select {
                width: 100%;
                padding: 8px 12px;
                border: 1px solid #ddd;
                border-radius: 5px;
                font-size: 14px;
                background-color: white;
            }
            .price-inputs {
                display: flex;
                gap: 10px;
            }
            .price-inputs input {
                width: 100%;
            }
            .filter-buttons {
                margin: 12px;
                display: flex;
                gap: 10px;
                align-items: flex-end;
            }
            .filter-button {
                padding: 10px 15px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-weight: 500;
                text-align: center;
                width: 100%;
            }
            .filter-button.apply {
                background-color: #ffd000;
                color: #000;
            }
            .filter-button.reset {
                background-color: #f5f5f5;
                color: #333;
                border: 1px solid #ddd;
            }
            .sort-container {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px;
            }
            .product-count {
                font-size: 14px;
                color: #666;
            }
            .sort-select {
                padding: 8px 12px;
                border: 1px solid #ddd;
                border-radius: 5px;
                font-size: 14px;
                background-color: white;
            }
            .active-filters {
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
                margin-bottom: 20px;
            }
            .filter-tag {
                display: inline-flex;
                align-items: center;
                background-color: #f0f0f0;
                padding: 5px 10px;
                border-radius: 5px;
                font-size: 13px;
                color: #333;
            }
            .filter-tag i {
                margin-left: 5px;
                cursor: pointer;
            }
            .no-products {
                text-align: center;
                padding: 40px;
                font-size: 18px;
                color: #666;
                background: white;
                border-radius: 10px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            /* Category Sidebar Styles */
            .category-tree {
                list-style: none;
                padding: 0;
                margin: 0;
            }
            .category-item {
                margin-bottom: 10px;
            }
            .main-category {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 8px 0;
                font-weight: 500;
                border-bottom: 1px solid #f0f0f0;
            }
            .main-category a {
                flex: 1;
                color: #333;
                text-decoration: none;
                transition: color 0.2s;
            }
            .main-category a:hover, .subcategory-list a:hover {
                color: #ffd000;
            }
            .main-category a.active, .subcategory-list a.active {
                color: #ffd000;
                font-weight: 600;
            }
            .toggle-btn {
                background: none;
                border: none;
                color: #999;
                cursor: pointer;
                padding: 5px;
            }
            .subcategory-list {
                list-style: none;
                padding-left: 15px;
                margin-top: 5px;
                display: none;
            }
            .subcategory-list.open {
                display: block;
            }
            .subcategory-list li {
                padding: 5px 0;
            }
            .subcategory-list a {
                color: #666;
                text-decoration: none;
                font-size: 14px;
            }
            
            /* Price Filter Styles */
            .price-filter-form {
                margin-top: 15px;
            }
            .price-range-inputs {
                display: flex;
                gap: 10px;
                margin-bottom: 15px;
            }
            .price-input-group {
                flex: 1;
            }
            .price-input-group label {
                display: block;
                margin-bottom: 5px;
                font-size: 13px;
                color: #666;
            }
            .price-input {
                width: 100%;
                padding: 8px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 14px;
            }
            .price-filter-btn {
                width: 100%;
                padding: 10px;
                background-color: #ffd000;
                color: #000;
                border: none;
                border-radius: 4px;
                font-weight: 500;
                cursor: pointer;
                transition: background-color 0.2s;
            }
            .price-filter-btn:hover {
                background-color: #e6bc00;
            }
            .custom-alert {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: linear-gradient(135deg, #fffbe6 60%, #ffe066 100%);
                color: #232f3e;
                border: 2px solid #ffd000;
                border-radius: 14px;
                box-shadow: 0 8px 32px rgba(0,0,0,0.18);
                padding: 28px 44px 28px 28px;
                z-index: 9999;
                font-size: 1.2rem;
                display: flex;
                align-items: center;
                gap: 18px;
                min-width: 320px;
                max-width: 90vw;
                animation: fadeInAlert 0.4s;
            }
            @keyframes fadeInAlert {
                from { opacity: 0; transform: translate(-50%, -60%);}
                to   { opacity: 1; transform: translate(-50%, -50%);}
            }
            .custom-alert-icon {
                font-size: 2.2rem;
                margin-right: 10px;
                display: flex;
                align-items: center;
            }
            .close-alert-btn {
                background: none;
                border: none;
                font-size: 2rem;
                color: #ffd000;
                cursor: pointer;
                margin-left: 10px;
                transition: color 0.2s;
            }
            .close-alert-btn:hover {
                color: #232f3e;
            }
        </style>
    </head>
    <body>
    <?php 
    // Include navbar at the start of body with absolute path
    $navbarPath = __DIR__ . '/navbar.php';
    if (file_exists($navbarPath)) {
        include $navbarPath;
    } else {
        echo "<!-- Navbar file not found at: " . $navbarPath . " -->";
    }
    ?>
        <div class="container">
            <div class="header">
            </div>
            
            <!-- Main content with sidebar layout -->
            <div class="flex flex-wrap md:flex-nowrap gap-6">
                <!-- Category Sidebar -->
                <div class="w-full md:w-64 shrink-0">
                    <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
                        <h3 class="text-lg font-semibold border-b pb-2 mb-3">Catégories</h3>
                        <ul class="category-tree">
                            <?php foreach ($mainCategories as $mainCat): ?>
                                <li class="category-item">
                                    <div class="main-category">
                                        <a href="?category_id=<?= $mainCat['id'] ?>" class="<?= isset($filters['category_id']) && $filters['category_id'] == $mainCat['id'] ? 'active' : '' ?>">
                                            <?= e($mainCat['name']) ?>
                                        </a>
                                        <?php if (isset($subCategories[$mainCat['id']])): ?>
                                            <button class="toggle-btn">
                                                <i class="fas fa-chevron-down"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (isset($subCategories[$mainCat['id']])): ?>
                                        <ul class="subcategory-list <?= isset($filters['category_id']) && ($filters['category_id'] == $mainCat['id'] || in_array($filters['category_id'], array_column($subCategories[$mainCat['id']], 'id'))) ? 'open' : '' ?>">
                                            <?php foreach ($subCategories[$mainCat['id']] as $subCat): ?>
                                                <li>
                                                    <a href="?category_id=<?= $subCat['id'] ?>" class="<?= isset($filters['category_id']) && $filters['category_id'] == $subCat['id'] ? 'active' : '' ?>">
                                                        <?= e($subCat['name']) ?>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <!-- Price Filter Card -->
                    <div class="bg-white rounded-lg shadow-sm p-4">
                        <h3 class="text-lg font-semibold border-b pb-2 mb-3">Prix</h3>
                        <form action="" method="GET" class="price-filter-form">
                            <?php if (isset($filters['category_id'])): ?>
                                <input type="hidden" name="category_id" value="<?= $filters['category_id'] ?>">
                            <?php endif; ?>
                            <?php if (isset($filters['search'])): ?>
                                <input type="hidden" name="search" value="<?= e($filters['search']) ?>">
                            <?php endif; ?>
                            <?php if (isset($_GET['sort'])): ?>
                                <input type="hidden" name="sort" value="<?= e($_GET['sort']) ?>">
                            <?php endif; ?>
                            <div class="price-range-inputs">
                                <div class="price-input-group">
                                    <label>Min:</label>
                                    <input type="number" name="min_price" class="price-input" placeholder="0" min="0" value="<?= isset($filters['min_price']) ? e($filters['min_price']) : '' ?>">
                                </div>
                                <div class="price-input-group">
                                    <label>Max:</label>
                                    <input type="number" name="max_price" class="price-input" placeholder="Max" min="0" value="<?= isset($filters['max_price']) ? e($filters['max_price']) : '' ?>">
                                </div>
                            </div>
                            <button type="submit" class="price-filter-btn">Appliquer</button>
                        </form>
                    </div>
                </div>
                
                <!-- Main Content -->
                <div class="flex-1">
                    <!-- Filter Section -->
                    <div class="filter-section">
                        <form action="" method="GET" class="filter-form">
                            <div class="filter-group">
                                <label for="search" class="filter-label">Recherche</label>
                                <input type="text" id="search" name="search" class="filter-input" placeholder="Nom du produit..." value="<?= isset($filters['search']) ? e($filters['search']) : '' ?>">
                            </div>
                            
                          
                            
                            <div class="filter-buttons">
                                <button type="submit" class="filter-button apply">Appliquer</button>
                                <a href="?" class="filter-button reset" style="display: inline-block; text-decoration: none;">Réinitialiser</a>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Active Filters -->
                    <?php if (!empty($filters)): ?>
                    <div class="active-filters">
                        <?php if (!empty($filters['search'])): ?>
                            <div class="filter-tag">
                                Recherche: <?= e($filters['search']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($filters['category_id'])): 
                            $categoryName = "";
                            foreach ($categories as $cat) {
                                if ($cat['id'] == $filters['category_id']) {
                                    $categoryName = $cat['name'];
                                    break;
                                }
                            }
                        ?>
                            <div class="filter-tag">
                                Catégorie: <?= e($categoryName) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($filters['min_price']) && $filters['min_price'] !== ''): ?>
                            <div class="filter-tag">
                                Prix min: <?= formatPrice($filters['min_price']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($filters['max_price']) && $filters['max_price'] !== ''): ?>
                            <div class="filter-tag">
                                Prix max: <?= formatPrice($filters['max_price']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    
                    
                    <?php if (count($products) > 0): ?>
                    <!-- Products Grid -->
                    <div class="products-grid" id="productsGrid">
                        <?php foreach($products as $product): 
                            $rating = is_numeric($product['avg_rating']) ? $product['avg_rating'] . '/5' : "Non évalué";
                            $imageFile = isset($product['image_url']) ? $product['image_url'] : '';
                            $imagePath = '../uploads/products/' . e($imageFile);
                            if (empty($imageFile) || !file_exists($imagePath)) {
                                $imagePath = '../assets/img/placeholder.jpg';
                            }
                        ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <img src="<?= $imagePath ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                                </div>
                                <div class="product-details">
                                    <h3 class="product-name"><?= e($product['name']) ?></h3>
                                    <div class="product-price"><?= formatPrice($product['price']) ?></div>
                                    <div class="seller-name">Vendeur: <?= e($product['shop_name']) ?></div>
                                    <div class="category-tag"><?= e($product['category_name']) ?></div>
                                    <div class="rating">
                                        <?php 
                                        if (is_numeric($product['avg_rating'])) {
                                            for ($i = 0; $i < floor($product['avg_rating']); $i++) {
                                                echo '<i class="fas fa-star"></i>';
                                            }
                                            if ($product['avg_rating'] - floor($product['avg_rating']) >= 0.5) {
                                                echo '<i class="fas fa-star-half-alt"></i>';
                                            }
                                            echo ' <span>(' . $product['avg_rating'] . ')</span>';
                                        } else {
                                            echo '<span>Non évalué</span>';
                                        }
                                        ?>
                                    </div>
                                    <div class="btn-container">
                                        <button class="btn btn-cart add-to-cart" data-product-id="<?= $product['id'] ?>">
                                            <i class="fas fa-cart-plus"></i> Ajouter
                                        </button>
                                        <button class="btn btn-wishlist add-to-wishlist" data-product-id="<?= $product['id'] ?>">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                        <a href="product-detail.php?id=<?= $product['id'] ?>" class="btn btn-detail">
                                            <i class="fas fa-eye"></i> Voir plus
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination Controls -->
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?p=<?= $page - 1 ?>">Précédent</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?p=<?= $i ?>" class="<?= ($i === $page) ? 'current' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?p=<?= $page + 1 ?>">Suivant</a>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                        <div class="no-products">
                            Aucun produit trouvé.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Modal for Login Alert -->
        <div id="loginAlertOverlay" class="login-alert-overlay">
            <div class="login-alert">
                <h3>Connexion requise</h3>
                <p>Veuillez vous connecter pour accéder à cette fonctionnalité.</p>
                <div class="alert-buttons">
                    <button class="alert-btn secondary" id="cancelLoginBtn">Annuler</button>
                    <button class="alert-btn primary" id="goToLoginBtn">Se connecter</button>
                </div>
            </div>
        </div>

        <!-- Custom Alert -->
        <div id="customAlert" class="custom-alert" style="display:none;">
            <span id="customAlertIcon" class="custom-alert-icon"></span>
            <span id="customAlertMessage"></span>
            <button onclick="closeCustomAlert()" class="close-alert-btn">&times;</button>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const cancelLoginBtn = document.getElementById('cancelLoginBtn');
                const goToLoginBtn = document.getElementById('goToLoginBtn');
                const loginAlertOverlay = document.getElementById('loginAlertOverlay');

                function showLoginAlert(type = 'wishlist') {
                    let message = '';
                    if (type === 'wishlist') {
                        message = 'Vous devez être connecté pour ajouter des articles à votre liste de souhaits.';
                    } else {
                        message = 'Vous devez être connecté pour ajouter des articles à votre panier.';
                    }
                    const alertBox = document.createElement('div');
                    alertBox.className = 'custom-alert';
                    alertBox.innerHTML = `
                        <div class="custom-alert-content">
                            <div class="custom-alert-header">
                                <i class="fas fa-exclamation-circle"></i>
                                <span>Connexion Requise</span>
                            </div>
                            <div class="custom-alert-message">${message}</div>
                            <div class="custom-alert-buttons">
                                <button class="login-btn">Se Connecter</button>
                                <button class="cancel-btn">Annuler</button>
                            </div>
                        </div>
                    `;
                    const style = document.createElement('style');
                    style.textContent = `
                        .custom-alert { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); display: flex; justify-content: center; align-items: center; z-index: 9999; }
                        .custom-alert-content { background-color: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2); width: 90%; max-width: 400px; overflow: hidden; }
                        .custom-alert-header { background-color: #f7d000; color: #333; padding: 15px; font-weight: bold; display: flex; align-items: center; gap: 10px; }
                        .custom-alert-message { padding: 20px 15px; color: #333; line-height: 1.5; }
                        .custom-alert-buttons { padding: 10px 15px 20px; display: flex; justify-content: flex-end; gap: 10px; }
                        .custom-alert-buttons button { padding: 8px 16px; border-radius: 4px; cursor: pointer; font-weight: 500; border: none; transition: all 0.3s ease; }
                        .login-btn { background-color: #f7d000; color: #333; }
                        .login-btn:hover { background-color: #e6c000; }
                        .cancel-btn { background-color: #f1f1f1; color: #333; }
                        .cancel-btn:hover { background-color: #e1e1e1; }
                    `;
                    document.head.appendChild(style);
                    document.body.appendChild(alertBox);
                    alertBox.querySelector('.login-btn').addEventListener('click', () => {
                        window.location.href = '../client/login.php';
                    });
                    alertBox.querySelector('.cancel-btn').addEventListener('click', () => {
                        document.body.removeChild(alertBox);
                    });
                    alertBox.addEventListener('click', (e) => {
                        if (e.target === alertBox) {
                            document.body.removeChild(alertBox);
                        }
                    });
                }

                // Add to Cart functionality
                document.querySelectorAll('.add-to-cart').forEach(button => {
                    button.addEventListener('click', function() {
                        const productId = this.dataset.productId;
                        fetch('action.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `action=cart&product_id=${productId}&quantity=1`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                showCustomAlert(data.message);
                            } else {
                                showCustomAlert(data.message || 'Une erreur est survenue', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showCustomAlert('Une erreur est survenue', 'error');
                        });
                    });
                });

                // Add to Wishlist functionality
                document.querySelectorAll('.add-to-wishlist').forEach(button => {
                    button.addEventListener('click', function() {
                        const productId = this.dataset.productId;
                        fetch('action.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `action=wishlist&product_id=${productId}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                showCustomAlert(data.message);
                            } else {
                                showCustomAlert(data.message || 'Une erreur est survenue', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showCustomAlert('Une erreur est survenue', 'error');
                        });
                    });
                });

                // Handle pagination with query parameters
                document.querySelectorAll('.pagination a').forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        const pageUrl = new URL(this.href);
                        const currentUrl = new URL(window.location.href);
                        
                        // Copy all parameters except page
                        for (const [key, value] of currentUrl.searchParams.entries()) {
                            if (key !== 'p') {
                                pageUrl.searchParams.set(key, value);
                            }
                        }
                        
                        window.location.href = pageUrl.toString();
                    });
                });
            });

            function showCustomAlert(message, type = 'success') {
                const alertBox = document.getElementById('customAlert');
                const alertMsg = document.getElementById('customAlertMessage');
                const alertIcon = document.getElementById('customAlertIcon');
                alertMsg.textContent = message;

                // Set icon and color based on type
                if (type === 'success') {
                    alertIcon.innerHTML = '<i class="fas fa-check-circle" style="color:#28a745;"></i>';
                } else if (type === 'error') {
                    alertIcon.innerHTML = '<i class="fas fa-times-circle" style="color:#dc3545;"></i>';
                } else if (type === 'info') {
                    alertIcon.innerHTML = '<i class="fas fa-info-circle" style="color:#17a2b8;"></i>';
                } else if (type === 'warning') {
                    alertIcon.innerHTML = '<i class="fas fa-exclamation-triangle" style="color:#ffc107;"></i>';
                } else {
                    alertIcon.innerHTML = '';
                }

                alertBox.style.display = 'flex';
                // Auto-close after 3 seconds
                setTimeout(() => {
                    alertBox.style.display = 'none';
                }, 3000);
            }
            function closeCustomAlert() {
                document.getElementById('customAlert').style.display = 'none';
            }

            // AJAX filter for products
            const filterForm = document.querySelector('.filter-form');
            const productsGrid = document.getElementById('productsGrid');

            function initFlyingEffect() {
                // Add to Cart
                document.querySelectorAll('.add-to-cart').forEach(button => {
                    button.onclick = function() {
                        const productCard = button.closest('.product-card');
                        const img = productCard.querySelector('.product-image img');
                        const cartIcon = document.querySelector('.icon-button[href="cart.php"]');
                        if (img && cartIcon) {
                            const flyingImg = img.cloneNode(true);
                            flyingImg.style.position = 'fixed';
                            const rect = img.getBoundingClientRect();
                            flyingImg.style.left = rect.left + 'px';
                            flyingImg.style.top = rect.top + 'px';
                            flyingImg.style.width = rect.width + 'px';
                            flyingImg.style.height = rect.height + 'px';
                            flyingImg.style.transition = 'all 0.8s cubic-bezier(0.2, 0.5, 0.3, 1)';
                            flyingImg.style.zIndex = 9999;
                            document.body.appendChild(flyingImg);
                            const cartRect = cartIcon.getBoundingClientRect();
                            setTimeout(() => {
                                flyingImg.style.left = cartRect.left + 'px';
                                flyingImg.style.top = cartRect.top + 'px';
                                flyingImg.style.width = '30px';
                                flyingImg.style.height = '30px';
                                flyingImg.style.opacity = '0';
                            }, 10);
                            setTimeout(() => {
                                flyingImg.remove();
                            }, 900);
                        }
                        // TODO: Add your AJAX add-to-cart logic here
                    };
                });
                // Add to Wishlist
                document.querySelectorAll('.add-to-wishlist').forEach(button => {
                    button.onclick = function() {
                        const productCard = button.closest('.product-card');
                        const img = productCard.querySelector('.product-image img');
                        const wishIcon = document.querySelector('.icon-button[href="wishlist.php"]');
                        if (img && wishIcon) {
                            const flyingImg = img.cloneNode(true);
                            flyingImg.style.position = 'fixed';
                            const rect = img.getBoundingClientRect();
                            flyingImg.style.left = rect.left + 'px';
                            flyingImg.style.top = rect.top + 'px';
                            flyingImg.style.width = rect.width + 'px';
                            flyingImg.style.height = rect.height + 'px';
                            flyingImg.style.transition = 'all 0.8s cubic-bezier(0.2, 0.5, 0.3, 1)';
                            flyingImg.style.zIndex = 9999;
                            document.body.appendChild(flyingImg);
                            const wishRect = wishIcon.getBoundingClientRect();
                            setTimeout(() => {
                                flyingImg.style.left = wishRect.left + 'px';
                                flyingImg.style.top = wishRect.top + 'px';
                                flyingImg.style.width = '30px';
                                flyingImg.style.height = '30px';
                                flyingImg.style.opacity = '0';
                            }, 10);
                            setTimeout(() => {
                                flyingImg.remove();
                            }, 900);
                        }
                        // TODO: Add your AJAX add-to-wishlist logic here
                    };
                });
            }

            if (filterForm && productsGrid) {
                filterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(filterForm);
                    fetch('ajax_products.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(r => r.text())
                    .then(html => {
                        productsGrid.innerHTML = html;
                        initFlyingEffect();
                    });
                });
            }
            // Initialize on page load
            initFlyingEffect();
        </script>
    </body>
    </html>
    <?php
}

// Call the main function to list products
listProducts();
?>