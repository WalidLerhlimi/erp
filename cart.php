<?php

require_once "db.php";


if (!isset($_SESSION['user_id']) ) {
    header("Location: cart.php");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$message = "";
$cart_items = []; // This will hold product details

// FETCH PRODUCT DETAILS FROM DATABASE for items in cart
if (count($cart) > 0) {
    $product_ids = array_keys($cart);
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
    $stmt->execute();
    $products_result = $stmt->get_result();
    
    while ($product = $products_result->fetch_assoc()) {
        $cart_items[$product['id']] = [
            'name' => $product['name'],
            'sku' => $product['sku'],
            'unit_price' => $product['unit_price'],
            'quantity' => $cart[$product['id']], // Get quantity from session
            'product_id' => $product['id']
        ];
    }
    $stmt->close();
}

// Mise à jour des quantités
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quantities'])) {
    foreach ($_POST['quantities'] as $id => $qty) {
        $id = intval($id);
        $qty = intval($qty);
        
        // Check if product exists and has enough stock
        $stmt = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();
        
        if ($product && $qty > 0 && $qty <= $product['quantity']) {
            $_SESSION['cart'][$id] = $qty;
            // Update local cart_items too
            if (isset($cart_items[$id])) {
                $cart_items[$id]['quantity'] = $qty;
            }
        } elseif ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
            unset($cart_items[$id]);
        } else {
            $message = "Erreur: Quantité non disponible pour certains produits";
        }
    }
    
    if (isset($_POST['update_cart']) && empty($message)) {
        $message = "Panier mis à jour avec succès !";
    }
}

// Supprimer un produit
if (isset($_GET['remove'])) {
    $remove_id = intval($_GET['remove']);
    if (isset($_SESSION['cart'][$remove_id])) {
        unset($_SESSION['cart'][$remove_id]);
        unset($cart_items[$remove_id]);
        $message = "Produit retiré du panier";
    }
}

// Passer la commande et enregistrer en DB
if (isset($_POST['checkout']) && count($cart_items) > 0) {
    // Validate all items have enough stock first
    $all_valid = true;
    foreach ($cart_items as $item) {
        $stmt = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmt->bind_param("i", $item['product_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();
        
        if (!$product || $item['quantity'] > $product['quantity']) {
            $all_valid = false;
            $message = "Erreur: Stock insuffisant pour " . $item['name'];
            break;
        }
    }
    
    if ($all_valid) {
        $total_order = 0;
        foreach ($cart_items as $item) {
            $total_order += $item['unit_price'] * $item['quantity'];
        }

        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insérer la commande
            $stmt = $conn->prepare("INSERT INTO orders (user_id, total) VALUES (?, ?)");
            $stmt->bind_param("id", $_SESSION['user_id'], $total_order);
            $stmt->execute();
            $order_id = $stmt->insert_id;
            $stmt->close();

            // Insérer les articles
            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
            foreach ($cart_items as $item) {
                $stmt_item->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['unit_price']);
                $stmt_item->execute();
                
                // Update product stock
                $stmt_update = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
                $stmt_update->bind_param("ii", $item['quantity'], $item['product_id']);
                $stmt_update->execute();
                $stmt_update->close();
            }
            $stmt_item->close();
            
            $conn->commit();
            
            // Vider le panier
            $_SESSION['cart'] = [];
            $cart_items = [];
            $message = "Commande enregistrée avec succès ! Votre numéro de commande est #$order_id";
            
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Erreur lors de la commande: " . $e->getMessage();
        }
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mon Panier | VAULTA</title>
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
    --success: #10B981;
    --warning: #F59E0B;
    --danger: #EF4444;
}

* {
    font-family: 'Inter', sans-serif;
    font-weight: 400;
}

body {
    background-color: var(--slate-bg);
    color: var(--slate);
    min-height: 100vh;
}

/* ==================== NAVBAR ==================== */
.navbar {
    background-color: var(--navy) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    padding: 0.75rem 0;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.1);
}

.navbar-brand {
    color: var(--white) !important;
    font-weight: 700;
    font-size: 1.4rem;
    letter-spacing: -0.5px;
}

.navbar-brand span {
    color: var(--orange);
}

.navbar-text {
    color: rgba(255, 255, 255, 0.9) !important;
    font-weight: 500;
    font-size: 0.9rem;
}

.btn-nav {
    background-color: rgba(255, 255, 255, 0.1) !important;
    border: 1px solid rgba(255, 255, 255, 0.2) !important;
    color: rgba(255, 255, 255, 0.95) !important;
    font-weight: 500;
    font-size: 0.85rem;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-nav:hover {
    background-color: rgba(255, 255, 255, 0.15) !important;
    border-color: rgba(255, 255, 255, 0.3) !important;
    transform: translateY(-1px);
}

/* ==================== CART PAGE ==================== */
.container {
    padding-top: 2rem;
    padding-bottom: 3rem;
}

.cart-card {
    background-color: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    padding: 2rem;
    transition: all 0.3s ease;
}

.cart-card:hover {
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.page-header {
    border-bottom: 2px solid var(--orange);
    padding-bottom: 1rem;
    margin-bottom: 2rem;
    position: relative;
}

.page-header h2 {
    color: var(--navy);
    font-weight: 700;
    font-size: 1.8rem;
    margin-bottom: 0.25rem;
}

.page-header::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 80px;
    height: 2px;
    background-color: var(--orange);
}

/* Table Styles */
.table {
    color: var(--slate);
    margin-bottom: 0;
}

.table thead th {
    background-color: var(--slate-bg);
    color: var(--navy);
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--border);
    padding: 1rem;
}

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
    border-bottom: 1px solid var(--border);
}

.table tbody tr:hover {
    background-color: rgba(249, 115, 22, 0.05);
}

/* Buttons */
.btn-orange {
    background-color: var(--orange) !important;
    border: 1px solid var(--orange) !important;
    color: var(--white) !important;
    font-weight: 600;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-orange:hover {
    background-color: #EA580C !important;
    border-color: #EA580C !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
}

.btn-secondary {
    background-color: var(--slate) !important;
    border: 1px solid var(--slate) !important;
    color: var(--white) !important;
    font-weight: 500;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-secondary:hover {
    background-color: #1E293B !important;
    border-color: #1E293B !important;
    transform: translateY(-1px);
}

.btn-outline-danger {
    border: 1px solid var(--danger) !important;
    color: var(--danger) !important;
    background-color: transparent !important;
}

.btn-outline-danger:hover {
    background-color: var(--danger) !important;
    color: var(--white) !important;
}

/* Empty Cart */
.empty-cart {
    text-align: center;
    padding: 4rem 2rem;
}

.empty-cart i {
    font-size: 4rem;
    color: var(--border);
    margin-bottom: 1.5rem;
}

.empty-cart h4 {
    color: var(--slate);
    margin-bottom: 1rem;
}

/* Alert */
.alert-success {
    background-color: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.3);
    border-left: 4px solid var(--success);
    color: var(--slate);
}

.alert-danger {
    background-color: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.3);
    border-left: 4px solid var(--danger);
    color: var(--slate);
}

/* Responsive */
@media (max-width: 768px) {
    .container {
        padding: 1rem;
    }
    
    .cart-card {
        padding: 1.5rem;
    }
    
    .table {
        font-size: 0.9rem;
    }
}
</style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar">
<div class="container-fluid">
    <a class="navbar-brand" href="home.php"><span>V</span>AULTA</a>
    <div class="d-flex align-items-center">
        <a class="btn btn-nav me-2" href="home.php"><i class="fas fa-home me-1"></i>Accueil</a>
        <a class="btn btn-nav me-2" href="cart.php"><i class="fas fa-shopping-cart me-1"></i>Panier</a>
        <a class="btn btn-nav me-2" href="my_orders.php"><i class="fas fa-list me-1"></i>Mes Commandes</a>
        <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-5">
    
    <?php if($message != ""): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="cart-card">
        <div class="page-header">
            <h2><i class="fas fa-shopping-cart me-2"></i>Mon Panier</h2>
        </div>

        <?php if(count($cart_items) > 0): ?>
            <form method="post" action="">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Prix unitaire</th>
                                <th>Quantité</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                $total_cart = 0;
                                foreach($cart_items as $item):
                                    $total = $item['unit_price'] * $item['quantity'];
                                    $total_cart += $total;
                            ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($item['name']) ?></td>
                                <td><?= number_format($item['unit_price'], 2, ',', ' ') ?> MAD</td>
                                <td>
                                    <input type="number" name="quantities[<?= $item['product_id'] ?>]" 
                                           value="<?= $item['quantity'] ?>" 
                                           min="1" 
                                           max="100"
                                           class="form-control" 
                                           style="width: 100px;">
                                </td>
                                <td class="fw-bold text-primary"><?= number_format($total, 2, ',', ' ') ?> MAD</td>
                                <td>
                                    <a class="btn btn-outline-danger btn-sm" 
                                       href="cart.php?remove=<?= $item['product_id'] ?>"
                                       onclick="return confirm('Retirer ce produit du panier?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="table-light">
                                <th colspan="3" class="text-end">Total du panier :</th>
                                <th colspan="2" class="h5 text-primary"><?= number_format($total_cart, 2, ',', ' ') ?> MAD</th>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-end mt-4 gap-2">
                    <a href="home.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Continuer mes achats
                    </a>
                    <button type="submit" name="update_cart" class="btn btn-info text-white">
                        <i class="fas fa-sync-alt me-2"></i>Mettre à jour
                    </button>
                    <button type="submit" name="checkout" class="btn btn-orange btn-lg">
                        <i class="fas fa-check me-2"></i>Passer la commande
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-basket"></i>
                <h4>Votre panier est vide</h4>
                <p class="text-muted mb-4">Ajoutez des produits depuis notre boutique pour commencer vos achats.</p>
                <a href="home.php" class="btn btn-orange">
                    <i class="fas fa-shopping-bag me-2"></i>Voir les produits
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Confirm before checkout
    const checkoutBtn = document.querySelector('button[name="checkout"]');
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', function(e) {
            if (!confirm('Confirmer votre commande ?')) {
                e.preventDefault();
            }
        });
    }
    
    // Auto-submit when quantity changes (optional)
    const quantityInputs = document.querySelectorAll('input[name^="quantities"]');
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            // Optional: auto-update on change
            // this.form.submit();
        });
    });
});
</script>
</body>
</html>