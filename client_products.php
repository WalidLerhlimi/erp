<?php
// client_products.php
require_once "db.php";

// Vérifier si l'utilisateur est connecté et est client
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role_name']) !== 'client') {
    header("Location: login.php");
    exit;
}

// Récupérer tous les produits
$products = fetchAll($conn, "SELECT * FROM products ORDER BY created_at DESC");

// Message pour actions
$message = "";
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
?>

<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Nos Produits</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
}

.dashboard-card {
    background: white;
    border-radius: 15px;
    border: none;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    height: 100%;
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 35px rgba(0,0,0,0.15);
}

.navbar-brand {
    font-weight: 600;
}

.product-price {
    font-size: 1.25rem;
    font-weight: bold;
    color: #4e54c8;
}

.btn-add-cart {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    transition: all 0.3s ease;
}

.btn-add-cart:hover {
    transform: scale(1.05);
    color: white;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
<div class="container-fluid">
    <a class="navbar-brand" href="#"><i class="fas fa-boxes me-2"></i>ERP - Client</a>
    <div class="d-flex align-items-center">
        <a class="btn btn-light btn-sm me-2" href="cart.php"><i class="fas fa-shopping-cart me-1"></i>Panier</a>
        <a class="btn btn-light btn-sm me-2" href="my_orders.php"><i class="fas fa-list me-1"></i>Mes Commandes</a>
        <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-5">

    <?php if($message != ""): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <h2 class="text-white mb-4"><i class="fas fa-store me-2"></i>Nos Produits</h2>

    <div class="row g-4">
        <?php if(count($products) > 0): ?>
            <?php foreach($products as $product): ?>
                <div class="col-md-6 col-lg-4 col-xl-3">
                    <div class="dashboard-card p-3 d-flex flex-column">
                        <div class="text-center mb-3">
                            <i class="fas fa-box-open fa-3x text-secondary opacity-50"></i>
                        </div>
                        <h4 class="card-title text-center mb-2"><?= htmlspecialchars($product['name']) ?></h4>
                        <p class="card-text text-muted text-center flex-grow-1"><?= htmlspecialchars($product['description']) ?></p>
                        
                        <div class="text-center mt-3">
                            <div class="product-price mb-2"><?= number_format($product['unit_price'], 2, ',', ' ') ?> €</div>
                            <div class="mb-3">
                                <span class="badge bg-<?= $product['quantity'] > 0 ? 'success' : 'danger' ?>">
                                    <?= $product['quantity'] > 0 ? 'En stock: ' . intval($product['quantity']) : 'Rupture de stock' ?>
                                </span>
                            </div>
                            
                            <form method="post" action="order_product.php">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <button type="submit" name="order" class="btn btn-add-cart w-100" <?= $product['quantity'] <= 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-cart-plus me-2"></i>Ajouter au panier
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle me-2"></i>Aucun produit disponible pour le moment.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
