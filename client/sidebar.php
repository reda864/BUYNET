<?php
$slides = [
    [
        'category' => 'Meilleur Vendeur',
        'subtitle' => 'Les Meilleures Offres d\'Électronique',
        'title' => 'Obtenez les Derniers Gadgets High-Tech à des Prix Imbattables',
        'description' => 'Explorez notre large gamme d\'électroniques provenant de vendeurs de confiance. Profitez de remises exclusives et d\'une livraison rapide.',
        'button_text' => 'Acheter Maintenant',
        'image' => '../assets/img/tec.png',
        'alt' => 'Offres Électroniques'
    ],
    [
        'category' => 'Tendance Actuelle',
        'subtitle' => 'Les Dernières Tendances de la Mode',
        'title' => 'Améliorez Votre Style avec les Nouveautés',
        'description' => 'Découvrez les tendances les plus en vogue des grandes marques et boutiques locales. Achetez en toute confiance et avec style.',
        'button_text' => 'Explorer la Mode',
        'image' => '../assets/img/f.png',
        'alt' => 'Mode Tendance'
    ],
    [
        'category' => 'Offre Limitée',
        'subtitle' => 'Remises Exclusives',
        'title' => 'Faites des Économies sur les Appareils Ménagers',
        'description' => 'Trouvez les meilleures offres sur les appareils de cuisine et de maison chez des vendeurs vérifiés. Stock limité !',
        'button_text' => 'Saisir l\'Offre',
        'image' => '../assets/img/m.png',
        'alt' => 'Offres Ménagers'
    ],
    [
        'category' => 'Spécial Sport',
        'subtitle' => 'Tout pour les Passionnés de Sport',
        'title' => 'Découvrez Nos Articles de Sport de Qualité',
        'description' => 'Equipez-vous avec les meilleurs équipements et vêtements de sport pour toutes vos activités préférées.',
        'button_text' => 'Voir la Collection',
        'image' => '../assets/img/sport.png',
        'alt' => 'Articles de Sport'
    ]
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slider Autima Amélioré</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        
.sidebar-slider-container {
    position: relative;
    overflow: hidden;
    width: 100%;
    height: 600px;
    background: linear-gradient(45deg, #f9f9f9, #ffffff);
}

.sidebar-slide {
    position: absolute;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    padding: 0 8%;
    opacity: 0;
    transform: scale(0.95);
    transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
    pointer-events: none;
}

.sidebar-slide.active {
    opacity: 1;
    transform: scale(1);
    pointer-events: auto;
}

.sidebar-slide::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(45deg, rgba(255,208,0,0.1), transparent);
    z-index: 1;
}

.sidebar-slide-content {
    flex: 1;
    max-width: 600px;
    z-index: 2;
    opacity: 0;
    transform: translateY(30px);
    transition: all 1s cubic-bezier(0.4, 0, 0.2, 1) 0.2s;
}

.sidebar-slide.active .sidebar-slide-content {
    opacity: 1;
    transform: translateY(0);
}

.sidebar-slide-category {
    display: inline-block;
    padding: 8px 20px;
    background: rgba(255, 208, 0, 0.2);
    color: #333;
    border-radius: 25px;
    font-size: 14px;
    margin-bottom: 20px;
    font-weight: 500;
}

.sidebar-slide-subtitle {
    font-size: 24px;
    color: #666;
    margin-bottom: 20px;
    font-weight: 500;
    letter-spacing: 1px;
    position: relative;
    padding-left: 45px;
}

.sidebar-slide-subtitle::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    width: 35px;
    height: 2px;
    background: #ffd000;
    transform: translateY(-50%);
}

.sidebar-slide-title {
    font-size: 56px;
    color: #222;
    line-height: 1.2;
    margin-bottom: 30px;
    font-weight: 700;
    text-transform: capitalize;
}

.sidebar-slide-description {
    font-size: 16px;
    color: #666;
    line-height: 1.6;
    margin-bottom: 40px;
}

.sidebar-shopping-btn {
    display: inline-flex;
    align-items: center;
    padding: 15px 40px;
    background-color: #ffd000;
    color: #000;
    text-decoration: none;
    font-weight: 600;
    border-radius: 3px;
    text-transform: uppercase;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}

.sidebar-shopping-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.2);
    transition: all 0.5s;
}

.sidebar-shopping-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 208, 0, 0.3);
}

.sidebar-shopping-btn:hover::before {
    left: 100%;
}

.sidebar-slide-image {
    position: absolute;
    right: -5%;
    top: 50%;
    transform: translateY(-50%) scale(0.9);
    width: 55%;
    height: auto;
    z-index: 1;
    opacity: 0;
    transition: all 1s cubic-bezier(0.4, 0, 0.2, 1) 0.4s;
}

.sidebar-slide.active .sidebar-slide-image {
    right: 0;
    opacity: 1;
    transform: translateY(-50%) scale(1);
}

.sidebar-slider-nav {
    position: absolute;
    bottom: 40px;
    left: 50%;
    display: flex;
    gap: 15px;
    z-index: 3;
}

.sidebar-nav-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.2);
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
}

.sidebar-nav-dot::before {
    content: '';
    position: absolute;
    top: -4px;
    left: -4px;
    right: -4px;
    bottom: -4px;
    border: 2px solid #ffd000;
    border-radius: 50%;
    opacity: 0;
    transform: scale(0.5);
    transition: all 0.3s;
}

.sidebar-nav-dot.active {
    background: #ffd000;
}

.sidebar-nav-dot.active::before {
    opacity: 1;
    transform: scale(1);
}

.sidebar-nav-dot:hover {
    background: #ffd000;
}

.sidebar-slider-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 50px;
    height: 50px;
    background: #fff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 3;
    transition: all 0.3s;
    box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
}

.sidebar-slider-arrow:hover {
    background: #ffd000;
    transform: translateY(-50%) scale(1.1);
}

.sidebar-slider-arrow.prev {
    left: 30px;
}

.sidebar-slider-arrow.next {
    right: 30px;
}

    </style>
</head>
<body>
    <div class="sidebar-slider-container">
        <?php foreach ($slides as $index => $slide): ?>
            <div class="sidebar-slide <?php echo $index === 0 ? 'active' : ''; ?>" aria-hidden="<?php echo $index === 0 ? 'false' : 'true'; ?>">
                <div class="sidebar-slide-content">
                    <span class="sidebar-slide-category"><?php echo htmlspecialchars($slide['category']); ?></span>
                    <h2 class="sidebar-slide-subtitle"><?php echo htmlspecialchars($slide['subtitle']); ?></h2>
                    <h1 class="sidebar-slide-title"><?php echo htmlspecialchars($slide['title']); ?></h1>
                    <p class="sidebar-slide-description"><?php echo htmlspecialchars($slide['description']); ?></p>
                    <a href="products.php" class="sidebar-shopping-btn"><?php echo htmlspecialchars($slide['button_text']); ?></a>
                </div>
                <img src="<?php echo htmlspecialchars($slide['image']); ?>" alt="<?php echo htmlspecialchars($slide['alt']); ?>" class="sidebar-slide-image">
                <div class="progress-bar"><div class="progress"></div></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="sidebar-slider-nav" role="tablist">
        <?php foreach ($slides as $index => $slide): ?>
            <button class="sidebar-nav-dot <?php echo $index === 0 ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-label="Slide <?php echo $index + 1; ?>"></button>
        <?php endforeach; ?>
    </div>

    <button class="sidebar-slider-arrow prev" aria-label="Previous slide">&#10094;</button>
    <button class="sidebar-slider-arrow next" aria-label="Next slide">&#10095;</button>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const slides = document.querySelectorAll('.sidebar-slide');
            const dots = document.querySelectorAll('.sidebar-nav-dot');
            const prev = document.querySelector('.sidebar-slider-arrow.prev');
            const next = document.querySelector('.sidebar-slider-arrow.next');
            let currentSlide = 0;
            let isAnimating = false;

            function showSlide(n) {
                if (isAnimating) return;
                isAnimating = true;

                slides[currentSlide].classList.remove('active');
                dots[currentSlide].classList.remove('active');
                currentSlide = (n + slides.length) % slides.length;
                slides[currentSlide].classList.add('active');
                dots[currentSlide].classList.add('active');

                setTimeout(() => {
                    isAnimating = false;
                }, 500); // Match the transition duration
            }

            prev.addEventListener('click', () => showSlide(currentSlide - 1));
            next.addEventListener('click', () => showSlide(currentSlide + 1));

            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => showSlide(index));
            });

            // Auto slide every 5 seconds
            let autoSlideInterval = setInterval(() => showSlide(currentSlide + 1), 5000);

            // Pause auto-slide on hover
            const sliderContainer = document.querySelector('.sidebar-slider-container');
            sliderContainer.addEventListener('mouseenter', () => {
                clearInterval(autoSlideInterval);
            });

            sliderContainer.addEventListener('mouseleave', () => {
                autoSlideInterval = setInterval(() => showSlide(currentSlide + 1), 5000);
            });

            // Handle touch events for mobile
            let touchStartX = 0;
            let touchEndX = 0;

            sliderContainer.addEventListener('touchstart', (e) => {
                touchStartX = e.changedTouches[0].screenX;
            });

            sliderContainer.addEventListener('touchend', (e) => {
                touchEndX = e.changedTouches[0].screenX;
                handleSwipe();
            });

            function handleSwipe() {
                const swipeThreshold = 50;
                const diff = touchStartX - touchEndX;

                if (Math.abs(diff) > swipeThreshold) {
                    if (diff > 0) {
                        showSlide(currentSlide + 1);
                    } else {
                        showSlide(currentSlide - 1);
                    }
                }
            }
        });
    </script>
</body>
</html>