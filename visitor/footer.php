<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <title>Document</title>
    <style>
        /* Pied de Page */
        .footer {
            background: #2c3e50;
            color: #fff;
            padding: 40px 20px;
            text-align: center;
            margin-top: 60px;
            position: relative;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .footer p {
            margin: 10px 0;
            font-size: 16px;
        }

        .footer .social-links {
            margin-top: 20px;
        }

        .footer .social-links a {
            color: #fff;
            margin: 0 15px;
            font-size: 24px;
            transition: color 0.3s, transform 0.3s;
        }

        .footer .social-links a:hover {
            color: #ffd000;
            transform: translateY(-5px);
        }

        .footer .back-to-top {
            position: absolute;
            top: -25px;
            left: 50%;
            transform: translateX(-50%);
            background: #ffd000;
            color: #2c3e50;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            text-decoration: none;
            transition: background 0.3s, transform 0.3s;
        }

        .footer .back-to-top:hover {
            background: #e6b800;
            transform: translateX(-50%) translateY(-5px);
        }

        .footer .footer-links {
            margin-top: 20px;
        }

        .footer .footer-links a {
            color: #fff;
            margin: 0 10px;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }

        .footer .footer-links a:hover {
            color: #ffd000;
        }

        @media (max-width: 768px) {
            .footer .social-links a {
                font-size: 20px;
                margin: 0 10px;
            }

            .footer .back-to-top {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Pied de Page -->
    <footer class="footer">
        <a href="#" class="back-to-top"><i class="fas fa-arrow-up"></i></a>
        <div class="footer-content">
            <p>&copy; 2025 BuyNet. Tous droits réservés.</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-linkedin"></i></a>
            </div>
            <div class="footer-links">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="#">Contact Us</a>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scroll to top
        document.querySelector('.back-to-top').addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    </script>
</body>
</html>