<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'buynet';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    $pdo->exec("USE $dbname");

    // Create tables
    // Create admin table
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create clients table
    $pdo->exec("CREATE TABLE IF NOT EXISTS clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        address TEXT,
        city VARCHAR(100),
        phone VARCHAR(20),
        status ENUM('active', 'suspended') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create sellers table
    $pdo->exec("CREATE TABLE IF NOT EXISTS sellers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        shop_name VARCHAR(100) NOT NULL,
        shop_description TEXT,
        address TEXT,
        city VARCHAR(100),
        phone VARCHAR(20),
        status ENUM('active', 'suspended') DEFAULT 'active',
        id_document1 VARCHAR(255) NULL,
        id_document2 VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create categories table
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        parent_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
    )");

    // Create products table
    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        seller_id INT NOT NULL,
        category_id INT,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        status ENUM('pending', 'active', 'inactive') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    )");

    // Create product_images table
    $pdo->exec("CREATE TABLE IF NOT EXISTS product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image_url VARCHAR(255) NOT NULL,
        is_primary BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // Create orders table
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
    )");

    // Create order_items table
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // Create carts table
    $pdo->exec("CREATE TABLE IF NOT EXISTS carts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // Create reviews table
    $pdo->exec("CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        product_id INT NOT NULL,
        rating INT NOT NULL,
        comment TEXT,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // Create wishlists table
    $pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        product_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )");

    // Create advertisements table
    $pdo->exec("CREATE TABLE IF NOT EXISTS advertisements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        image_url VARCHAR(255),
        product_id INT,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
    )");

    // Create contact_messages table
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        subject VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('unread', 'read') DEFAULT 'unread',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Create default admin if not exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admin (username, password, email) VALUES (?, ?, ?)");
        $stmt->execute(['admin', $hashed_password, 'admin@buynet.com']);
    }

    // Insert default categories and subcategories
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        $mainCategories = ['TECHNOLOGIE', 'MODE', 'MAISON', 'SPORT'];
        $mainCategoryIds = [];

        $insertMain = $pdo->prepare("INSERT INTO categories (name, parent_id) VALUES (?, NULL)");
        foreach ($mainCategories as $cat) {
            $insertMain->execute([$cat]);
            $mainCategoryIds[$cat] = $pdo->lastInsertId();
        }

        $subcategories = [
            'TECHNOLOGIE' => ['Telephones mobiles', 'Ordinateurs portables', 'Tablettes', 'Ecouteurs'],
            'MODE' => ['Vetements pour hommes', 'Vetements pour femmes', 'Chaussures', 'Accessoires', 'Bijoux'],
            'MAISON' => ['Appareils de cuisine', 'Decoration', 'Eclairage'],
            'SPORT' => ['Vetements de sport', 'Equipement de fitness', 'Accessoires', 'Cyclisme']
        ];

        $insertSub = $pdo->prepare("INSERT INTO categories (name, parent_id) VALUES (?, ?)");
        foreach ($subcategories as $main => $subs) {
            $parentId = $mainCategoryIds[$main];
            foreach ($subs as $sub) {
                $insertSub->execute([$sub, $parentId]);
            }
        }
    }

    // Insert default products if not exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $productCount = $stmt->fetchColumn();

    if ($productCount == 0) {

        // Get category IDs
        $stmt = $pdo->query("SELECT id, name FROM categories");
        $categories = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Get a seller ID (assuming we have at least one seller)
        $stmt = $pdo->query("SELECT id FROM sellers LIMIT 1");
        $seller_id = $stmt->fetchColumn();

        if (!$seller_id) {
            // Create a default seller if none exists
            $stmt = $pdo->prepare("INSERT INTO sellers (first_name, last_name, email, password, shop_name) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute(['Default', 'Seller', 'seller@example.com', password_hash('password123', PASSWORD_DEFAULT), 'Default Shop']);
            $seller_id = $pdo->lastInsertId();
        }

        // Sample products data
        $products = [
             // Technology Products
            [
                'name' => 'iPhone 13 Pro',
                'description' => 'Le dernier iPhone avec un appareil photo professionnel et un écran Super Retina XDR.',
                'price' => 999.99,
                'stock' => 50,
                'category' => 'Telephones mobiles',
                'images' => ['iphone13pro.jpg']
            ],
            [
                'name' => 'MacBook Pro M1',
                'description' => 'Ordinateur portable puissant avec puce M1, parfait pour les professionnels.',
                'price' => 1299.99,
                'stock' => 30,
                'category' => 'Ordinateurs portables',
                'images' => ['macbookpro.jpg']
            ],
            [
                'name' => 'iPad Air',
                'description' => 'Tablette polyvalente avec écran Retina et support Apple Pencil.',
                'price' => 599.99,
                'stock' => 40,
                'category' => 'Tablettes',
                'images' => ['ipadair.jpg']
            ],

            // Fashion Products
            [
                'name' => 'Chemise Slim Fit',
                'description' => 'Chemise élégante en coton pour homme, coupe slim fit.',
                'price' => 49.99,
                'stock' => 100,
                'category' => 'Vetements pour hommes',
                'images' => ['chemise.jpg']
            ],
            [
                'name' => 'Robe d\'été',
                'description' => 'Robe légère et élégante, parfaite pour l\'été.',
                'price' => 39.99,
                'stock' => 75,
                'category' => 'Vetements pour femmes',
                'images' => ['robe.jpg']
            ],
            [
                'name' => 'Baskets Nike Air Max',
                'description' => 'Baskets confortables avec amorti Air Max.',
                'price' => 129.99,
                'stock' => 60,
                'category' => 'Chaussures',
                'images' => ['nikeairmax.jpg']
            ],

            // Home Products
            [
                'name' => 'Robot Mixeur',
                'description' => 'Robot de cuisine multifonction avec 6 lames.',
                'price' => 199.99,
                'stock' => 25,
                'category' => 'Appareils de cuisine',
                'images' => ['robotmixeur.jpg']
            ],
            [
                'name' => 'Tableau Décoratif',
                'description' => 'Tableau moderne pour la décoration intérieure.',
                'price' => 89.99,
                'stock' => 20,
                'category' => 'Decoration',
                'images' => ['tableau.jpg']
            ],
            [
                'name' => 'Lampe LED Design',
                'description' => 'Lampe LED moderne avec contrôle de luminosité.',
                'price' => 59.99,
                'stock' => 45,
                'category' => 'Eclairage',
                'images' => ['lampe.jpg']
            ],

            // Sports Products
            [
                'name' => 'T-shirt de Sport',
                'description' => 'T-shirt respirant pour le sport.',
                'price' => 29.99,
                'stock' => 80,
                'category' => 'Vetements de sport',
                'images' => ['tshirtsport.jpg']
            ],
            [
                'name' => 'Dumbbells Set',
                'description' => 'Set d\'haltères ajustables pour le fitness.',
                'price' => 79.99,
                'stock' => 35,
                'category' => 'Equipement de fitness',
                'images' => ['dumbbells.jpg']
            ],
            [
                'name' => 'Vélo de Course',
                'description' => 'Vélo de course léger et performant.',
                'price' => 499.99,
                'stock' => 15,
                'category' => 'Cyclisme',
                'images' => ['velo.jpg']
            ]
        ];

        // Insert products and images
        $insertProduct = $pdo->prepare("INSERT INTO products (seller_id, category_id, name, description, price, stock, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
        $insertImage = $pdo->prepare("INSERT INTO product_images (product_id, image_url, is_primary) VALUES (?, ?, 1)");

        foreach ($products as $product) {
            $categoryId = array_search($product['category'], $categories);

            if ($categoryId) {
                $insertProduct->execute([
                    $seller_id,
                    $categoryId,
                    $product['name'],
                    $product['description'],
                    $product['price'],
                    $product['stock']
                ]);
                $productId = $pdo->lastInsertId();

                if (!empty($product['images'])) {
                     $insertImage->execute([$productId, $product['images'][0]]);
                }
            } else {
                 echo "Warning: Category '" . $product['category'] . "' not found for product '" . $product['name'] . "'. Product not inserted.<br>";
            }
        }
        echo "Default products insertion process completed.<br>";
    }
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}