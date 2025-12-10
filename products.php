<?php
require "db.php";

// Fetch products
$products = fetchAll($conn, "SELECT * FROM products ORDER BY id DESC");
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Gestion des Produits</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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

.stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 15px;
    border: none;
    transition: transform 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-3px);
}

.btn-performance {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 25px;
    transition: all 0.3s ease;
}

.btn-performance:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
    color: white;
}

.btn-orders {
    background: linear-gradient(135deg, #ff6b6b, #ee5a52);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 25px;
    transition: all 0.3s ease;
}

.btn-orders:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
    color: white;
}

.stats-icon {
    font-size: 2.5rem;
    opacity: 0.8;
}

.product-table {
    border-radius: 12px;
    overflow: hidden;
}

.alert-stock {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.chart-container {
    position: relative;
    height: 300px;
    width: 100%;
}
.btn-performance {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 25px;
    transition: all 0.3s ease;
}

.btn-performance:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
    color: white;
}
/* Bouton Fournisseurs - Orange/Warning */
.btn-suppliers {
    background: linear-gradient(135deg, #ffc107, #fd7e14);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 25px;
    transition: all 0.3s ease;
}

.btn-suppliers:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
    color: white;
}

/* Bouton Employés - Bleu/Info */
.btn-employees {
    background: linear-gradient(135deg, #17a2b8, #138496);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 25px;
    transition: all 0.3s ease;
}

.btn-employees:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);
    color: white;
}

/* Bouton Clients - Violet/Primary */
.btn-clients {
    background: linear-gradient(135deg, #6f42c1, #e83e8c);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 25px;
    transition: all 0.3s ease;
}

.btn-clients:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(111, 66, 193, 0.3);
    color: white;
}
</style>    
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
<div class="container-fluid">
    <a class="navbar-brand" href="#"><i class="fas fa-boxes me-2"></i>ERP - Stock</a>
    <div class="d-flex align-items-center">
        <a class="btn btn-light btn-sm me-2" href="products.php"><i class="fas fa-cubes me-1"></i>Produits</a>
        <a class="btn btn-orders btn-sm me-2" href="orders.php"><i class="fas fa-shopping-cart me-1"></i>Commandes</a>
<a class="btn btn-performance btn-sm me-2" href="emp_perf.php"><i class="fas fa-trophy me-1"></i>Performance</a>
<a class="btn btn-suppliers btn-sm me-2" href="suppliers.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
<a class="btn btn-employees btn-sm me-2" href="users.php"><i class="fas fa-user-tie me-1"></i>Employés</a>
<a class="btn btn-clients btn-sm me-2" href="clients.php"><i class="fas fa-users me-1"></i>Clients</a>



        <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-5">
    <div class="dashboard-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><i class="fas fa-cubes text-primary me-2"></i>Liste des Produits</h2>
            <div>
                <a class="btn btn-success" href="product_form.php"><i class="fas fa-plus me-1"></i>Ajouter un produit</a>
                <a class="btn btn-secondary" href="dashboard.php"><i class="fas fa-arrow-left me-1"></i>Retour</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
                <thead class="table-light">
                <tr>
                    <th><i class="fas fa-barcode me-1"></i>Réf</th>
                    <th><i class="fas fa-cube me-1"></i>Produit</th>
                    <th><i class="fas fa-box me-1"></i>Stock</th>
                    <th><i class="fas fa-tag me-1"></i>Prix (MAD)</th>
                    <th><i class="fas fa-bell me-1"></i>Seuil</th>
                    <th><i class="fas fa-cogs me-1"></i>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $s): 
                    $stockClass = '';
                    if ($s['quantity'] == 0) {
                        $stockClass = 'text-danger fw-bold';
                    } elseif ($s['quantity'] <= $s['reorder_point']) {
                        $stockClass = 'text-warning fw-bold';
                    }
                ?>
                <tr>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($s['sku']) ?></span></td>
                    <td><?= htmlspecialchars($s['name']) ?></td>
                    <td class="<?=$stockClass?>"><?= htmlspecialchars($s['quantity']) ?></td>
                    <td><?= number_format($s['unit_price'], 2) ?></td>
                    <td><?= htmlspecialchars($s['reorder_point']) ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" href="product_form.php?id=<?= $s['id'] ?>"><i class="fas fa-edit me-1"></i>Éditer</a>
                        <a class="btn btn-sm btn-outline-danger" href="product_delete.php?id=<?= $s['id'] ?>" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash me-1"></i>Supprimer</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
