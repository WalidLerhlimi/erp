<?php
// my_orders.php
require_once "db.php";

// Vérifier si l'utilisateur est connecté et est client
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role_name']) !== 'client') {
    header("Location: login.php");
    exit;
}

// Récupérer toutes les commandes de l'utilisateur
$orders = fetchAll($conn, "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC", "i", [$_SESSION['user_id']]);
?>

<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mes Commandes</title>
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
    margin-bottom: 20px;
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 35px rgba(0,0,0,0.15);
}

.navbar-brand {
    font-weight: 600;
}

.status-badge {
    font-size: 0.9rem;
    padding: 8px 12px;
    border-radius: 20px;
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
<div class="container-fluid">
    <a class="navbar-brand" href="#"><i class="fas fa-boxes me-2"></i>ERP - Client</a>
    <div class="d-flex align-items-center">
        <a class="btn btn-light btn-sm me-2" href="client_products.php"><i class="fas fa-cubes me-1"></i>Produits</a>
        <a class="btn btn-light btn-sm me-2" href="cart.php"><i class="fas fa-shopping-cart me-1"></i>Panier</a>
        <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-5">
    <h2 class="text-white mb-4"><i class="fas fa-list-alt me-2"></i>Mes Commandes</h2>

    <?php if(count($orders) > 0): ?>
        <?php foreach($orders as $order): ?>
            <div class="dashboard-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h5 class="mb-0 text-primary">
                        <i class="fas fa-receipt me-2"></i>Commande #<?= $order['id'] ?>
                    </h5>
                    <div>
                        <span class="badge bg-secondary me-2">
                            <i class="far fa-calendar-alt me-1"></i><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                        </span>
                        <?php 
                            $statusClass = 'bg-warning';
                            $statusIcon = 'fa-clock';
                            if($order['status'] == 'completed') { $statusClass = 'bg-success'; $statusIcon = 'fa-check-circle'; }
                            if($order['status'] == 'cancelled') { $statusClass = 'bg-danger'; $statusIcon = 'fa-times-circle'; }
                        ?>
                        <span class="badge <?= $statusClass ?>">
                            <i class="fas <?= $statusIcon ?> me-1"></i><?= htmlspecialchars($order['status']) ?>
                        </span>
                    </div>
                </div>

                <?php
                    $items = fetchAll($conn, "SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?", "i", [$order['id']]);
                    $total = 0;
                ?>
                <div class="table-responsive">
                    <table class="table table-sm table-borderless align-middle">
                        <thead class="text-muted">
                            <tr>
                                <th>Produit</th>
                                <th>Prix unitaire</th>
                                <th>Quantité</th>
                                <th class="text-end">Total Ligne</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $item): 
                                $item_total = $item['unit_price'] * $item['quantity'];
                                $total += $item_total;
                            ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($item['name']) ?></strong></td>
                                    <td><?= number_format($item['unit_price'], 2, ',', ' ') ?> €</td>
                                    <td>x <?= $item['quantity'] ?></td>
                                    <td class="text-end"><?= number_format($item_total, 2, ',', ' ') ?> €</td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="border-top">
                                <td colspan="3" class="text-end pt-3"><strong>Total Commande :</strong></td>
                                <td class="text-end pt-3"><strong class="text-primary h5"><?= number_format($total, 2, ',', ' ') ?> €</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="dashboard-card p-5 text-center">
            <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
            <p class="h4 text-muted">Vous n'avez aucune commande pour le moment.</p>
            <a href="client_products.php" class="btn btn-primary mt-3">Commencer mes achats</a>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
