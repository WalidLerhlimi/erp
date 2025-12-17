<?php
// home.php

require_once "db.php";

// Récupérer tous les produits depuis la table `products`
$products = fetchAll($conn, "SELECT * FROM products ORDER BY created_at DESC");

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart functionality (SAME AS YOUR SYSTEM)
if (isset($_GET['add_to_cart'])) {
    $product_id = $_GET['add_to_cart'];
    if (!isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] = 1;
    } else {
        $_SESSION['cart'][$product_id]++;
    }
    header('Location: home.php');
    exit;
}

// Get cart total count
$cart_count = array_sum($_SESSION['cart']);

// Function to get product icon (keeping your icons logic)
function getProductIcon($productName) {
    $name = strtolower($productName);
    
    if (strpos($name, 'clavier') !== false || strpos($name, 'keyboard') !== false) {
        return 'fa-keyboard';
    } elseif (strpos($name, 'souris') !== false || strpos($name, 'mouse') !== false) {
        return 'fa-mouse';
    } elseif (strpos($name, 'écran') !== false || strpos($name, 'monitor') !== false || strpos($name, 'screen') !== false) {
        return 'fa-tv';
    } elseif (strpos($name, 'ordinateur') !== false || strpos($name, 'pc') !== false || strpos($name, 'computer') !== false) {
        return 'fa-desktop';
    } elseif (strpos($name, 'câble') !== false || strpos($name, 'cable') !== false) {
        return 'fa-plug';
    } elseif (strpos($name, 'téléphone') !== false || strpos($name, 'phone') !== false || strpos($name, 'smartphone') !== false) {
        return 'fa-mobile-alt';
    } elseif (strpos($name, 'tablette') !== false || strpos($name, 'tablet') !== false) {
        return 'fa-tablet-alt';
    } elseif (strpos($name, 'casque') !== false || strpos($name, 'headphone') !== false || strpos($name, 'headset') !== false) {
        return 'fa-headphones';
    } elseif (strpos($name, 'imprimante') !== false || strpos($name, 'printer') !== false) {
        return 'fa-print';
    } else {
        return 'fa-cube';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>VAULTA | Votre Boutique en Ligne</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
    :root {
        --navy: #0F172A;
        --slate: #334155;
        --slate-light: #64748B;
        --slate-bg: #F8FAFC;
        --orange: #F97316;
        --orange-light: #FFF7ED;
        --white: #FFFFFF;
        --border: #E2E8F0;
        --card-bg: #FFFFFF;
        --success: #10B981;
        --warning: #F59E0B;
        --danger: #EF4444;
    }

    * {
        font-family: 'Inter', sans-serif;
        font-weight: 400;
    }

    body {
        background-color: var(--white);
        color: var(--slate);
        min-height: 100vh;
        overflow-x: hidden;
        position: relative;
    }

    /* ==================== NAVBAR ==================== */
    .navbar {
        background-color: var(--navy) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        padding: 1rem 0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.1);
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .navbar-brand {
        color: var(--white) !important;
        font-weight: 700;
        font-size: 1.8rem;
        letter-spacing: -0.5px;
    }

    .navbar-brand span {
        color: var(--orange);
    }

    .btn-login {
        background-color: var(--orange) !important;
        border: 1px solid var(--orange) !important;
        color: var(--white) !important;
        font-weight: 600;
        padding: 0.75rem 2rem;
        border-radius: 6px;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-block;
    }

    .btn-login:hover {
        background-color: #EA580C !important;
        border-color: #EA580C !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
        color: var(--white) !important;
    }

    /* Cart Icon */
    .cart-icon {
        position: relative;
        margin-right: 2rem;
        color: var(--white);
        text-decoration: none;
        font-size: 1.2rem;
        transition: all 0.2s ease;
    }

    .cart-icon:hover {
        color: var(--orange);
        transform: scale(1.1);
    }

    .cart-count {
        position: absolute;
        top: -8px;
        right: -8px;
        background-color: var(--orange);
        color: var(--white);
        font-size: 0.7rem;
        font-weight: 600;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* ==================== HERO SECTION ==================== */
    .hero-section {
        background: linear-gradient(135deg, var(--navy) 0%, #1E293B 100%);
        color: var(--white);
        padding: 5rem 0 3rem;
        text-align: center;
    }

    .hero-title {
        font-size: 3rem;
        font-weight: 800;
        line-height: 1.1;
        margin-bottom: 1rem;
    }

    .hero-title span {
        color: var(--orange);
    }

    .hero-subtitle {
        font-size: 1.2rem;
        font-weight: 400;
        color: rgba(255, 255, 255, 0.8);
        max-width: 700px;
        margin: 0 auto 2rem;
    }

    /* ==================== PRODUCTS SECTION ==================== */
    .products-section {
        padding: 3rem 0;
        background-color: var(--slate-bg);
    }

    .section-title {
        color: var(--navy);
        font-size: 2.2rem;
        font-weight: 700;
        text-align: center;
        margin-bottom: 3rem;
    }

    /* ==================== PRODUCT CARDS ==================== */
    .product-card {
        background-color: var(--white);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.5rem;
        transition: all 0.3s ease;
        height: 100%;
        position: relative;
        overflow: hidden;
        margin-bottom: 1.5rem;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        border-color: var(--orange);
    }

    .product-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, var(--orange-light) 0%, rgba(249, 115, 22, 0.1) 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
    }

    .product-card:hover .product-icon {
        transform: scale(1.1);
    }

    .product-icon i {
        font-size: 2rem;
        color: var(--orange);
    }

    .product-name {
        color: var(--navy);
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        line-height: 1.3;
    }

    .product-description {
        color: var(--slate-light);
        font-size: 0.9rem;
        line-height: 1.5;
        margin-bottom: 1rem;
        min-height: 40px;
    }

    .product-price {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--orange);
        margin-bottom: 0.5rem;
    }

    .stock-info {
        display: flex;
        align-items: center;
        margin-bottom: 1rem;
        font-size: 0.9rem;
    }

    .stock-indicator {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 8px;
    }

    .stock-good {
        background-color: var(--success);
    }

    .stock-medium {
        background-color: var(--warning);
    }

    .stock-low {
        background-color: var(--danger);
    }

    .stock-good-text {
        color: var(--success);
    }

    .stock-medium-text {
        color: var(--warning);
    }

    .stock-low-text {
        color: var(--danger);
    }

    /* Add to Cart Button */
    .btn-add-cart {
        width: 100%;
        background-color: var(--orange);
        border: 1px solid var(--orange);
        color: var(--white);
        font-weight: 600;
        padding: 0.75rem;
        border-radius: 8px;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 1rem;
        text-decoration: none;
    }

    .btn-add-cart:hover {
        background-color: #EA580C;
        border-color: #EA580C;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
        color: var(--white);
    }

    .btn-add-cart:disabled {
        background-color: var(--slate-light);
        border-color: var(--slate-light);
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    /* Product SKU */
    .product-sku {
        font-family: 'SF Mono', monospace;
        background-color: var(--slate-bg);
        color: var(--slate);
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.8rem;
        display: inline-block;
        margin-bottom: 0.5rem;
    }

    /* ==================== EMPTY STATE ==================== */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        background-color: var(--white);
        border: 2px dashed var(--border);
        border-radius: 12px;
    }

    .empty-state i {
        font-size: 3rem;
        color: var(--border);
        margin-bottom: 1rem;
    }

    .empty-state h4 {
        color: var(--slate);
        margin-bottom: 0.5rem;
    }

    /* ==================== FOOTER ==================== */
    .footer {
        background-color: var(--navy);
        color: var(--white);
        padding: 3rem 0 2rem;
        margin-top: 3rem;
    }

    .footer-brand {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .footer-brand span {
        color: var(--orange);
    }

    .footer-text {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
        line-height: 1.6;
    }

    .copyright {
        text-align: center;
        color: rgba(255, 255, 255, 0.5);
        font-size: 0.85rem;
        padding-top: 2rem;
        margin-top: 2rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    /* ==================== RESPONSIVE ==================== */
    @media (max-width: 768px) {
        .hero-title {
            font-size: 2.2rem;
        }
        
        .hero-subtitle {
            font-size: 1rem;
        }
        
        .section-title {
            font-size: 1.8rem;
        }
        
        .product-card {
            padding: 1.25rem;
        }
        
        .product-icon {
            width: 60px;
            height: 60px;
        }
        
        .product-icon i {
            font-size: 1.8rem;
        }
        
        .navbar-brand {
            font-size: 1.5rem;
        }
    }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="home.php">
                <span>V</span>AULTA
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a href="cart.php" class="cart-icon">
                            <i class="fas fa-shopping-cart"></i>
                            <?php if($cart_count > 0): ?>
                                <span class="cart-count"><?= $cart_count ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-login" href="login.php">
                            <i class="fas fa-user me-2"></i>Connexion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1 class="hero-title">
                Bienvenue sur <span>VAULTA</span><br>
                Votre Boutique en Ligne
            </h1>
            <p class="hero-subtitle">
                Découvrez nos produits de qualité au meilleur prix. 
                Livraison rapide et service client exceptionnel.
            </p>
        </div>
    </section>

    <!-- Products Section -->
    <section class="products-section">
        <div class="container">
            <h2 class="section-title">Nos Produits</h2>
            
            <?php if(count($products) > 0): ?>
                <div class="row">
                    <?php foreach($products as $product): 
                        $icon = getProductIcon($product['name']);
                        
                        // Stock status
                        $stockClass = '';
                        $stockTextClass = '';
                        $stockMessage = '';
                        $inStock = ($product['quantity'] > 0);
                        
                        if (!$inStock) {
                            $stockClass = 'stock-low';
                            $stockTextClass = 'stock-low-text';
                            $stockMessage = 'Rupture de stock';
                        } elseif ($product['quantity'] <= $product['reorder_point']) {
                            $stockClass = 'stock-low';
                            $stockTextClass = 'stock-low-text';
                            $stockMessage = 'Stock limité';
                        } elseif ($product['quantity'] <= $product['reorder_point'] * 2) {
                            $stockClass = 'stock-medium';
                            $stockTextClass = 'stock-medium-text';
                            $stockMessage = 'En stock';
                        } else {
                            $stockClass = 'stock-good';
                            $stockTextClass = 'stock-good-text';
                            $stockMessage = 'En stock';
                        }
                    ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <div class="product-card">
                            <div class="product-icon">
                                <i class="fas <?= $icon ?>"></i>
                            </div>
                            
                            <div class="product-sku"><?= htmlspecialchars($product['sku']) ?></div>
                            
                            <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                            
                            <p class="product-description">
                                <?= htmlspecialchars($product['description'] ?? 'Produit de qualité') ?>
                            </p>
                            
                            <div class="stock-info">
                                <span class="stock-indicator <?= $stockClass ?>"></span>
                                <span class="<?= $stockTextClass ?>"><?= $stockMessage ?> • <?= intval($product['quantity']) ?> unités</span>
                            </div>
                            
                            <div class="product-price"><?= number_format($product['unit_price'], 2, ',', ' ') ?> MAD</div>
                            
                            <?php if($inStock): ?>
                                <a href="home.php?add_to_cart=<?= $product['id'] ?>" class="btn-add-cart">
                                    <i class="fas fa-cart-plus me-2"></i>Ajouter au panier
                                </a>
                            <?php else: ?>
                                <button class="btn-add-cart" disabled>
                                    <i class="fas fa-times me-2"></i>Rupture de stock
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h4>Aucun produit disponible</h4>
                    <p>Nos produits seront bientôt disponibles. Revenez prochainement.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="footer-brand"><span>V</span>AULTA</div>
                    <p class="footer-text">
                        Votre boutique en ligne de confiance pour tous vos besoins.
                        Nous proposons des produits de qualité avec un service client exceptionnel.
                    </p>
                </div>
                <div class="col-lg-4 mb-4">
                    <p class="footer-text">
                        <i class="fas fa-phone me-2"></i> +212 6 16 nmrti makat3tash<br>
                        <i class="fas fa-envelope me-2"></i> contact@vaulta.ma<br>
                        <i class="fas fa-map-marker-alt me-2"></i> Sale, Maroc
                    </p>
                </div>
                <div class="col-lg-4 mb-4">
                    <p class="footer-text">
                        <strong>Horaires d'ouverture:</strong><br>
                        Lundi - Vendredi: 9h - 18h<br>
                        Samedi: 10h - 16h<br>
                        Dimanche: Fermé
                    </p>
                </div>
            </div>
            <div class="copyright">
                © 2024 VAULTA. Tous droits réservés.
                Made BY Abdu & Walid
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add smooth animation to product cards
        const productCards = document.querySelectorAll('.product-card');
        productCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
        
        // Add to cart animation
        const addToCartButtons = document.querySelectorAll('.btn-add-cart:not(:disabled)');
        addToCartButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-check me-2"></i>Ajouté!';
                this.style.backgroundColor = '#10B981';
                this.style.borderColor = '#10B981';
                
                setTimeout(() => {
                    this.innerHTML = originalText;
                    this.style.backgroundColor = '';
                    this.style.borderColor = '';
                }, 1500);
            });
        });
    });
    </script>
</body>
</html>