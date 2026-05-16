<?php
// Start output buffering
ob_start();

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php';
// Fetch active advertisements
$stmt = $pdo->query("SELECT * FROM advertisements WHERE status='active' ORDER BY created_at DESC");
$ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <title>BuyNet</title>
    <style>
        /* --- Slider styles from sidebar.php --- */
        .visitor-ads-slider-container {
            position: relative;
            overflow: hidden;
            width: 100%;
            height: 600px;
            background: linear-gradient(45deg, #f9f9f9, #ffffff);
        }
        .visitor-ads-slide {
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
            visibility: hidden;
        }
        .visitor-ads-slide.active {
            opacity: 1;
            transform: scale(1);
            pointer-events: auto;
            visibility: visible;
        }
        .visitor-ads-slide::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(255,208,0,0.1), transparent);
            z-index: 1;
        }
        .visitor-ads-slide-content {
            flex: 1;
            max-width: 600px;
            z-index: 2;
            opacity: 0;
            transform: translateY(30px);
            transition: all 1s cubic-bezier(0.4, 0, 0.2, 1) 0.2s;
        }
        .visitor-ads-slide.active .visitor-ads-slide-content {
            opacity: 1;
            transform: translateY(0);
        }
        .visitor-ads-slide-category {
            display: inline-block;
            padding: 8px 20px;
            background: rgba(255, 208, 0, 0.2);
            color: #333;
            border-radius: 25px;
            font-size: 14px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .visitor-ads-slide-subtitle {
            font-size: 24px;
            color: #666;
            margin-bottom: 20px;
            font-weight: 500;
            letter-spacing: 1px;
            position: relative;
            padding-left: 45px;
        }
        .visitor-ads-slide-subtitle::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            width: 35px;
            height: 2px;
            background: #ffd000;
            transform: translateY(-50%);
        }
        .visitor-ads-slide-title {
            font-size: 56px;
            color: #222;
            line-height: 1.2;
            margin-bottom: 30px;
            font-weight: 700;
            text-transform: capitalize;
        }
        .visitor-ads-slide-description {
            font-size: 16px;
            color: #666;
            line-height: 1.6;
            margin-bottom: 40px;
        }
        .visitor-ads-shopping-btn {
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
        .visitor-ads-shopping-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: all 0.5s;
        }
        .visitor-ads-shopping-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 208, 0, 0.3);
        }
        .visitor-ads-shopping-btn:hover::before {
            left: 100%;
        }
        .visitor-ads-slide-image {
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
        .visitor-ads-slide.active .visitor-ads-slide-image {
            right: 0;
            opacity: 1;
            transform: translateY(-50%) scale(1);
        }
        .visitor-ads-slider-nav {
            position: absolute;
            bottom: 40px;
            left: 50%;
            display: flex;
            gap: 15px;
            z-index: 3;
        }
        .visitor-ads-nav-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        .visitor-ads-nav-dot::before {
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
        .visitor-ads-nav-dot.active {
            background: #ffd000;
        }
        .visitor-ads-nav-dot.active::before {
            opacity: 1;
            transform: scale(1);
        }
        .visitor-ads-nav-dot:hover {
            background: #ffd000;
        }
        .visitor-ads-slider-arrow {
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
            border: none;
            font-size: 24px;
        }
        .visitor-ads-slider-arrow:hover {
            background: #ffd000;
            transform: translateY(-50%) scale(1.1);
        }
        .visitor-ads-slider-arrow.prev {
            left: 30px;
        }
        .visitor-ads-slider-arrow.next {
            right: 30px;
        }
        @media (max-width: 991.98px) {
            .visitor-ads-slider-container { height: 400px; }
            .visitor-ads-slide-title { font-size: 32px; }
            .visitor-ads-slide-content { max-width: 350px; }
            .visitor-ads-slide-image { width: 50%; }
        }
        @media (max-width: 600px) {
            .visitor-ads-slider-container { height: 250px; }
            .visitor-ads-slide-title { font-size: 18px; }
            .visitor-ads-slide-content { max-width: 200px; }
            .visitor-ads-slide-image { width: 40%; }
        }
    </style>
</head>
<body>
<?php if (count($ads) > 0): ?>
    <div class="visitor-ads-slider-container" style="margin-bottom: 40px;">
        <?php foreach ($ads as $index => $ad): ?>
            <div class="visitor-ads-slide <?= $index === 0 ? 'active' : '' ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                <div class="visitor-ads-slide-content">
                    <span class="visitor-ads-slide-category">Advertisement</span>
                    <h2 class="visitor-ads-slide-title"><?php echo htmlspecialchars($ad['title']); ?></h2>
                    <p class="visitor-ads-slide-description"><?php echo htmlspecialchars($ad['description']); ?></p>
                    <?php if (isset($ad['product_id']) && $ad['product_id']): ?>
                        <a href="product-detail.php?id=<?php echo $ad['product_id']; ?>" class="visitor-ads-shopping-btn">
                            View Product
                        </a>
                    <?php endif; ?>
                </div>
                <?php if (!empty($ad['image_url'])): ?>
                    <img src="../uploads/ads/<?php echo htmlspecialchars($ad['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($ad['title']); ?>" 
                         class="visitor-ads-slide-image">
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <div class="visitor-ads-slider-nav">
            <?php for ($i = 0; $i < count($ads); $i++): ?>
                <div class="visitor-ads-nav-dot <?= $i === 0 ? 'active' : '' ?>" data-slide="<?= $i ?>"></div>
            <?php endfor; ?>
        </div>
        
        <div class="visitor-ads-slider-arrow prev">
            <i class="bi bi-chevron-left"></i>
        </div>
        <div class="visitor-ads-slider-arrow next">
            <i class="bi bi-chevron-right"></i>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const slides = document.querySelectorAll('.visitor-ads-slide');
            const dots = document.querySelectorAll('.visitor-ads-nav-dot');
            const prevBtn = document.querySelector('.visitor-ads-slider-arrow.prev');
            const nextBtn = document.querySelector('.visitor-ads-slider-arrow.next');
            let currentSlide = 0;
            let slideInterval;
            let isAnimating = false;

            function showSlide(index) {
                if (isAnimating) return;
                isAnimating = true;

                slides.forEach(slide => {
                    slide.classList.remove('active');
                    slide.setAttribute('aria-hidden', 'true');
                });
                dots.forEach(dot => dot.classList.remove('active'));
                
                slides[index].classList.add('active');
                slides[index].setAttribute('aria-hidden', 'false');
                dots[index].classList.add('active');
                currentSlide = index;

                setTimeout(() => {
                    isAnimating = false;
                }, 800); // Match the transition duration
            }

            function nextSlide() {
                let next = currentSlide + 1;
                if (next >= slides.length) next = 0;
                showSlide(next);
            }

            function prevSlide() {
                let prev = currentSlide - 1;
                if (prev < 0) prev = slides.length - 1;
                showSlide(prev);
            }

            // Event listeners
            nextBtn.addEventListener('click', () => {
                if (!isAnimating) {
                    nextSlide();
                    resetInterval();
                }
            });

            prevBtn.addEventListener('click', () => {
                if (!isAnimating) {
                    prevSlide();
                    resetInterval();
                }
            });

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
            const sliderContainer = document.querySelector('.visitor-ads-slider-container');
            sliderContainer.addEventListener('mouseenter', () => {
                clearInterval(slideInterval);
            });

            sliderContainer.addEventListener('mouseleave', () => {
                startInterval();
            });
        });
    </script>
    <?php endif; ?>
    </body>
</html>