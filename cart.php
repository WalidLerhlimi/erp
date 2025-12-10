<?php
require_once "db.php";

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role_name']) !== 'client') {
    header("Location: login.php");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$message = "";

// Mise à jour des quantités
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quantities'])) {
    foreach ($_POST['quantities'] as $id => $qty) {
        $id = intval($id);
        $qty = intval($qty);
        if (isset($_SESSION['cart'][$id])) {
            if ($qty > 0) {
                $_SESSION['cart'][$id]['quantity'] = $qty;
            } else {
                unset($_SESSION['cart'][$id]);
            }
        }
    }
    $cart = $_SESSION['cart']; // Refresh local variable
    
    if (isset($_POST['update_cart'])) {
        $message = "Panier mis à jour avec succès !";
    }
}

// Supprimer un produit
if (isset($_GET['remove'])) {
    $remove_id = intval($_GET['remove']);
    if (isset($cart[$remove_id])) {
        unset($cart[$remove_id]);
        $_SESSION['cart'] = $cart;
    }
}

// Passer la commande et enregistrer en DB
if (isset($_POST['checkout']) && count($cart) > 0) {
    $total_order = 0;
    foreach ($cart as $item) {
        $total_order += $item['unit_price'] * $item['quantity'];
    }

    // Insérer la commande
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total) VALUES (?, ?)");
    $stmt->bind_param("id", $_SESSION['user_id'], $total_order);
    $stmt->execute();
    $order_id = $stmt->insert_id;
    $stmt->close();

    // Insérer les articles
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
    foreach ($cart as $product_id => $item) {
        $stmt_item->bind_param("iiid", $order_id, $product_id, $item['quantity'], $item['unit_price']);
        $stmt_item->execute();
    }
    $stmt_item->close();

    // Vider le panier
    $_SESSION['cart'] = [];
    $message = "Commande enregistrée avec succès !";
}
?>

<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mon Panier</title>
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
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 35px rgba(0,0,0,0.15);
}

.navbar-brand {
    font-weight: 600;
}

.btn-primary-custom {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    transition: all 0.3s ease;
}

.btn-primary-custom:hover {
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
        <a class="btn btn-light btn-sm me-2" href="client_products.php"><i class="fas fa-cubes me-1"></i>Produits</a>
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

    <div class="dashboard-card p-4">
        <h2 class="mb-4"><i class="fas fa-shopping-cart text-primary me-2"></i>Mon Panier</h2>

        <?php if(count($cart) > 0): ?>
            <form method="post" action="">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-light">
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
                                foreach($cart as $id => $item):
                                    $total = $item['unit_price'] * $item['quantity'];
                                    $total_cart += $total;
                            ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($item['name']) ?></td>
                                <td><?= number_format($item['unit_price'], 2, ',', ' ') ?> €</td>
                                <td>
                                    <input type="number" name="quantities[<?= $id ?>]" value="<?= $item['quantity'] ?>" min="1" class="form-control form-control-sm" style="width: 80px;">
                                </td>
                                <td class="fw-bold text-primary"><?= number_format($total, 2, ',', ' ') ?> €</td>
                                <td>
                                    <a class="btn btn-outline-danger btn-sm" href="cart.php?remove=<?= $id ?>">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="table-light">
                                <th colspan="3" class="text-end">Total du panier :</th>
                                <th colspan="2" class="h5 text-primary"><?= number_format($total_cart, 2, ',', ' ') ?> €</th>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <a href="client_products.php" class="btn btn-secondary me-2">Continuer mes achats</a>
                    <button type="submit" name="update_cart" class="btn btn-info me-2 text-white">
                        <i class="fas fa-sync-alt me-2"></i>Mettre à jour
                    </button>
                    <button type="submit" name="checkout" class="btn btn-success btn-lg">
                        <i class="fas fa-check me-2"></i>Passer la commande
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-shopping-basket fa-4x text-muted mb-3"></i>
                <p class="h4 text-muted">Votre panier est vide.</p>
                <a href="client_products.php" class="btn btn-primary-custom mt-3">Voir les produits</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
