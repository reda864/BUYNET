<?php
// Only include this file if seller is logged in
if (!isset($_SESSION['seller_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!-- Sidebar -->
<aside class="w-64 bg-gray-800 text-white p-6 hidden md:block fixed h-full">
    <h2 class="text-2xl font-bold mb-8">BuyNet Vendor</h2>
    <nav class="space-y-4">
        <a href="dashboard.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-tachometer-alt mr-2"></i> Tableau de bord
        </a>
        <a href="GestionProduits.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'GestionProduits.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-box mr-2"></i> Produits
        </a>
        <a href="Commandes.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'Commandes.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-shopping-cart mr-2"></i> Commandes
        </a>
        <a href="product_reviews.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'product_reviews.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-star mr-2"></i> Avis
        </a>
        <a href="profil.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'profil.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-user mr-2"></i> Profil
        </a>
        <div class="pt-6 mt-6 border-t border-gray-700">
            <a href="logout.php" class="block px-4 py-2 text-red-400 hover:text-red-300 rounded transition">
                <i class="fas fa-sign-out-alt mr-2"></i> Déconnexion
            </a>
        </div>
    </nav>
</aside>

<!-- Mobile menu button -->
<div class="md:hidden fixed top-0 left-0 z-50 w-full bg-gray-800 text-white p-4 flex justify-between items-center">
    <h2 class="text-xl font-bold">BuyNet Vendor</h2>
    <button id="mobileMenuBtn" class="text-white focus:outline-none">
        <i class="fas fa-bars text-xl"></i>
    </button>
</div>

<!-- Mobile menu -->
<div id="mobileMenu" class="md:hidden fixed top-14 left-0 z-40 w-full bg-gray-800 text-white p-4 hidden">
    <nav class="space-y-4">
        <a href="dashboard.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-tachometer-alt mr-2"></i> Tableau de bord
        </a>
        <a href="GestionProduits.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'GestionProduits.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-box mr-2"></i> Produits
        </a>
        <a href="Commandes.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'Commandes.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-shopping-cart mr-2"></i> Commandes
        </a>
        <a href="product_reviews.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'product_reviews.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-star mr-2"></i> Avis
        </a>
        <a href="profil.php" class="block px-4 py-2 hover:bg-gray-700 rounded transition <?= basename($_SERVER['PHP_SELF']) == 'profil.php' ? 'bg-gray-700' : '' ?>">
            <i class="fas fa-user mr-2"></i> Profil
        </a>
        <div class="pt-4 mt-4 border-t border-gray-700">
            <a href="logout.php" class="block px-4 py-2 text-red-400 hover:text-red-300 rounded transition">
                <i class="fas fa-sign-out-alt mr-2"></i> Déconnexion
            </a>
        </div>
    </nav>
</div>

<script>
    // Mobile menu toggle
    document.addEventListener('DOMContentLoaded', function() {
        var btn = document.getElementById('mobileMenuBtn');
        if (btn) {
            btn.addEventListener('click', function() {
                const mobileMenu = document.getElementById('mobileMenu');
                if (mobileMenu.classList.contains('hidden')) {
                    mobileMenu.classList.remove('hidden');
                } else {
                    mobileMenu.classList.add('hidden');
                }
            });
        }
    });
</script> 