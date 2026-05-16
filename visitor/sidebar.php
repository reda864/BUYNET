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
    <style>
        
.visitor-sidebar-slider-container {
    position: relative;
    overflow: hidden;
    width: 100%;
    height: 500px;
    background: linear-gradient(45deg, #f9f9f9, #ffffff);
}

.visitor-sidebar-slide {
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

.visitor-sidebar-slide.active {
    opacity: 1;
    transform: scale(1);
    pointer-events: auto;
}

.visitor-sidebar-slide::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(45deg, rgba(255,208,0,0.1), transparent);
    z-index: 1;
}

.visitor-sidebar-slide-content {
    flex: 1;
    max-width: 600px;
    z-index: 2;
    opacity: 0;
    transform: translateY(30px);
    transition: all 1s cubic-bezier(0.4, 0, 0.2, 1) 0.2s;
}

.visitor-sidebar-slide.active .visitor-sidebar-slide-content {
    opacity: 1;
    transform: translateY(0);
}

.visitor-sidebar-slide-category {
    display: inline-block;
    padding: 8px 20px;
    background: rgba(255, 208, 0, 0.2);
    color: #333;
    border-radius: 25px;
    font-size: 14px;
    margin-bottom: 20px;
    font-weight: 500;
}

.visitor-sidebar-slide-subtitle {
    font-size: 24px;
    color: #666;
    margin-bottom: 20px;
    font-weight: 500;
    letter-spacing: 1px;
    position: relative;
    padding-left: 45px;
}

.visitor-sidebar-slide-subtitle::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    width: 35px;
    height: 2px;
    background: #ffd000;
    transform: translateY(-50%);
}

.visitor-sidebar-slide-title {
    font-size: 56px;
    color: #222;
    line-height: 1.2;
    margin-bottom: 30px;
    font-weight: 700;
    text-transform: capitalize;
}

.visitor-sidebar-slide-description {
    font-size: 16px;
    color: #666;
    line-height: 1.6;
    margin-bottom: 40px;
}

.visitor-sidebar-shopping-btn {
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

.visitor-sidebar-shopping-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.2);
    transition: all 0.5s;
}

.visitor-sidebar-shopping-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 208, 0, 0.3);
}

.visitor-sidebar-shopping-btn:hover::before {
    left: 100%;
}

.visitor-sidebar-slide-image {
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

.visitor-sidebar-slide.active .visitor-sidebar-slide-image {
    right: 0;
    opacity: 1;
    transform: translateY(-50%) scale(1);
}

.visitor-sidebar-slider-nav {
    position: absolute;
    bottom: 40px;
    left: 50%;
    display: flex;
    gap: 15px;
    z-index: 3;
}

.visitor-sidebar-nav-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.2);
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
}

.visitor-sidebar-nav-dot::before {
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

.visitor-sidebar-nav-dot.active {
    background: #ffd000;
}

.visitor-sidebar-nav-dot.active::before {
    opacity: 1;
    transform: scale(1);
}

.visitor-sidebar-nav-dot:hover {
    background: #ffd000;
}

.visitor-sidebar-slider-arrow {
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

.visitor-sidebar-slider-arrow:hover {
    background: #ffd000;
    transform: translateY(-50%) scale(1.1);
}

.visitor-sidebar-slider-arrow.prev {
    left: 30px;
}

.visitor-sidebar-slider-arrow.next {
    right: 30px;
}

    </style>
</head>
<body>
    <div class="visitor-sidebar-slider-container">
        <div class="visitor-sidebar-slides-wrapper">
            <?php foreach ($slides as $index => $slide): ?>
                <div class="visitor-sidebar-slide <?php echo $index === 0 ? 'active' : ''; ?>" aria-hidden="<?php echo $index === 0 ? 'false' : 'true'; ?>">
                    <div class="visitor-sidebar-slide-content">
                        <span class="visitor-sidebar-slide-category"><?php echo htmlspecialchars($slide['category']); ?></span>
                        <h2 class="visitor-sidebar-slide-subtitle"><?php echo htmlspecialchars($slide['subtitle']); ?></h2>
                        <h1 class="visitor-sidebar-slide-title"><?php echo htmlspecialchars($slide['title']); ?></h1>
                        <p class="visitor-sidebar-slide-description"><?php echo htmlspecialchars($slide['description']); ?></p>
                        <a href="products.php" class="visitor-sidebar-shopping-btn"><?php echo htmlspecialchars($slide['button_text']); ?></a>
                    </div>
                    <img src="<?php echo htmlspecialchars($slide['image']); ?>" alt="<?php echo htmlspecialchars($slide['alt']); ?>" class="visitor-sidebar-slide-image">
                </div>
            <?php endforeach; ?>
        </div>
        <div class="visitor-sidebar-slider-nav" role="tablist">
            <?php foreach ($slides as $index => $slide): ?>
                <button class="visitor-sidebar-nav-dot <?php echo $index === 0 ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-label="Slide <?php echo $index + 1; ?>"></button>
            <?php endforeach; ?>
        </div>
        
        <!-- Add navigation buttons -->
        <button class="visitor-sidebar-slider-arrow prev" aria-label="Previous slide">
            <i class="bi bi-chevron-left"></i>
        </button>
        <button class="visitor-sidebar-slider-arrow next" aria-label="Next slide">
            <i class="bi bi-chevron-right"></i>
        </button>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const slides = document.querySelectorAll('.visitor-sidebar-slide');
            const dots = document.querySelectorAll('.visitor-sidebar-nav-dot');
            const prevBtn = document.querySelector('.visitor-sidebar-slider-arrow.prev');
            const nextBtn = document.querySelector('.visitor-sidebar-slider-arrow.next');
            let currentSlide = 0;
            let isAnimating = false;
            let slideInterval;

            function showSlide(n) {
                if (isAnimating) return;
                isAnimating = true;

                // Remove active class from current slide and dot
                slides[currentSlide].classList.remove('active');
                slides[currentSlide].setAttribute('aria-hidden', 'true');
                dots[currentSlide].classList.remove('active');
                dots[currentSlide].setAttribute('aria-selected', 'false');

                // Update current slide index
                currentSlide = (n + slides.length) % slides.length;

                // Add active class to new slide and dot
                slides[currentSlide].classList.add('active');
                slides[currentSlide].setAttribute('aria-hidden', 'false');
                dots[currentSlide].classList.add('active');
                dots[currentSlide].setAttribute('aria-selected', 'true');

                setTimeout(() => {
                    isAnimating = false;
                }, 800); // Match the transition duration
            }

            function nextSlide() {
                showSlide(currentSlide + 1);
            }

            function prevSlide() {
                showSlide(currentSlide - 1);
            }

            // Event listeners for buttons
            prevBtn.addEventListener('click', () => {
                if (!isAnimating) {
                    prevSlide();
                    resetInterval();
                }
            });

            nextBtn.addEventListener('click', () => {
                if (!isAnimating) {
                    nextSlide();
                    resetInterval();
                }
            });

            // Event listeners for dots
            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => {
                    if (!isAnimating) {
                        showSlide(index);
                        resetInterval();
                    }
                });
            });

            function startInterval() {
                slideInterval = setInterval(() => {
                    if (!isAnimating) {
                        nextSlide();
                    }
                }, 5000);
            }

            function resetInterval() {
                clearInterval(slideInterval);
                startInterval();
            }

            // Start automatic sliding
            startInterval();

            // Pause on hover
            const sliderContainer = document.querySelector('.visitor-sidebar-slider-container');
            sliderContainer.addEventListener('mouseenter', () => {
                clearInterval(slideInterval);
            });

            sliderContainer.addEventListener('mouseleave', () => {
                startInterval();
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
                        nextSlide();
                    } else {
                        prevSlide();
                    }
                }
            }
        });
    </script>
</body>
</html>