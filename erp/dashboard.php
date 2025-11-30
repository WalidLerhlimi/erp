<?php
require "db.php";

// Redirection si non loggé
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// données produits pour table
$products = fetchAll($conn, "SELECT id, sku, name, quantity, unit_price, reorder_point FROM products ORDER BY name");

// données chart: stock par produit (top 10)
$chartData = fetchAll($conn, "SELECT name, quantity FROM products ORDER BY quantity DESC LIMIT 10");

// top sold approximation
$topSales = fetchAll($conn, "
    SELECT p.name, ABS(SUM(sm.change_qty)) as sold
    FROM stock_movements sm
    JOIN products p ON p.id=sm.product_id
    WHERE sm.movement_type='sale'
    GROUP BY p.id
    ORDER BY sold DESC
    LIMIT 5
");

// Alertes stock faible
$lowStock = fetchAll($conn, "
    SELECT name, quantity, reorder_point 
    FROM products 
    WHERE quantity <= reorder_point AND quantity > 0
    ORDER BY quantity ASC
");

// Alertes rupture de stock
$outOfStock = fetchAll($conn, "
    SELECT name, quantity, reorder_point 
    FROM products 
    WHERE quantity = 0
    ORDER BY name ASC
");
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Dashboard ERP</title>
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




        <?php if ($_SESSION['role_name'] === 'admin'): ?>
        <a class="btn btn-light btn-sm me-2" href="clients.php"><i class="fas fa-users me-1"></i>Clients</a>
        <a class="btn btn-light btn-sm me-2" href="users.php"><i class="fas fa-user-tie me-1"></i>Employés</a>
        <a class="btn btn-warning btn-sm me-2" href="suppliers.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
        <a class="btn btn-performance btn-sm me-2" href="emp_perf.php"><i class="fas fa-trophy me-1"></i>Performance</a>
        <?php endif; ?>
        <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-4">

<!-- 🔴 Alerte Stock Faible -->
<?php if (count($lowStock) > 0): ?>
<div class="alert alert-danger alert-stock d-flex justify-content-between align-items-center">
    <div>
        <strong><i class="fas fa-exclamation-triangle me-2"></i>Attention :</strong> <?= count($lowStock) ?> produit(s) ont un stock critique.
    </div>
    <button class="btn btn-sm btn-outline-light" data-bs-toggle="collapse" data-bs-target="#lowStockDetails">
        <i class="fas fa-chevron-down me-1"></i>Voir détails
    </button>
</div>

<div id="lowStockDetails" class="collapse mb-3">
    <div class="card card-body">
        <h6><i class="fas fa-list me-2"></i>Produits en stock critique :</h6>
        <ul class="mb-0">
            <?php foreach ($lowStock as $ls): ?>
            <li>
                <strong><?= htmlspecialchars($ls['name']) ?></strong> — 
                <span class="text-danger fw-bold">Stock actuel: <?= $ls['quantity'] ?> unités</span> / Seuil minimum: <?= $ls['reorder_point'] ?> unités
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<!-- 🔴 Alerte Rupture de Stock -->
<?php if (count($outOfStock) > 0): ?>
<div class="alert alert-warning alert-stock d-flex justify-content-between align-items-center">
    <div>
        <strong><i class="fas fa-times-circle me-2"></i>Alerte :</strong> <?= count($outOfStock) ?> produit(s) en rupture de stock.
    </div>
    <button class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#outOfStockDetails">
        <i class="fas fa-chevron-down me-1"></i>Voir détails
    </button>
</div>

<div id="outOfStockDetails" class="collapse mb-3">
    <div class="card card-body">
        <h6><i class="fas fa-list me-2"></i>Produits en rupture de stock :</h6>
        <ul class="mb-0">
            <?php foreach ($outOfStock as $os): ?>
            <li>
                <strong><?= htmlspecialchars($os['name']) ?></strong> — 
                <span class="text-danger fw-bold">Stock actuel: 0 unités</span>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">

    <!-- Stock Chart -->
    <div class="col-md-8">
        <div class="dashboard-card p-4">
            <h5 class="card-title"><i class="fas fa-boxes text-primary me-2"></i>Niveaux de stock (Top 10 produits)</h5>
            <div class="chart-container">
                <canvas id="stockChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Sales Chart -->
    <div class="col-md-4">
        <div class="dashboard-card p-4">
            <h5 class="card-title"><i class="fas fa-fire text-warning me-2"></i>Top ventes</h5>
            <div class="chart-container">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="col-12">
        <div class="row g-3">
            <div class="col-md-3">
                <div class="stats-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?=count($products)?></h4>
                            <p class="mb-0">Produits Total</p>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-cubes"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?=count($lowStock)?></h4>
                            <p class="mb-0">Stock Critique</p>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?=count($outOfStock)?></h4>
                            <p class="mb-0">Rupture Stock</p>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?=array_sum(array_column($topSales, 'sold'))?></h4>
                            <p class="mb-0">Ventes Total</p>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Table -->
    <div class="col-12">
        <div class="dashboard-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0"><i class="fas fa-list text-success me-2"></i>Liste des produits</h5>
                <div>
                    <a class="btn btn-success btn-sm" href="product_form.php"><i class="fas fa-plus me-1"></i>Produit</a>
                    <a class="btn btn-primary btn-sm" href="purchase_form.php"><i class="fas fa-cart-plus me-1"></i>Achat</a>
                    <a class="btn btn-warning btn-sm" href="sale_form.php"><i class="fas fa-shopping-cart me-1"></i>Vente</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-hover product-table">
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
                    <?php foreach($products as $p): 
                        $stockClass = '';
                        if ($p['quantity'] == 0) {
                            $stockClass = 'text-danger fw-bold';
                        } elseif ($p['quantity'] <= $p['reorder_point']) {
                            $stockClass = 'text-warning fw-bold';
                        }
                    ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?=htmlspecialchars($p['sku'])?></span></td>
                            <td><?=htmlspecialchars($p['name'])?></td>
                            <td class="<?=$stockClass?>"><?=intval($p['quantity'])?></td>
                            <td><?=number_format($p['unit_price'],2)?></td>
                            <td><?=intval($p['reorder_point'])?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="product_form.php?id=<?=$p['id']?>"><i class="fas fa-edit me-1"></i>Éditer</a>
                                <a class="btn btn-sm btn-outline-danger" href="product_delete.php?id=<?=$p['id']?>" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash me-1"></i>Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Gestion employés, fournisseurs et clients -->
    <?php if ($_SESSION['role_name'] === 'admin'): ?>

    <!-- Employés -->
    <div class="col-12">
        <div class="dashboard-card p-4 mt-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0"><i class="fas fa-user-tie text-primary me-2"></i>Gestion des employés</h5>
                <a class="btn btn-success btn-sm" href="user_form.php"><i class="fas fa-plus me-1"></i>Nouvel employé</a>
            </div>

            <?php 
            $employees = fetchAll($conn, "
                SELECT u.id, u.username, u.email, r.name as role
                FROM users u 
                JOIN roles r ON r.id = u.role_id 
                WHERE r.name != 'client'
                ORDER BY u.username
            ");
            ?>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-light">
                    <tr>
                        <th><i class="fas fa-user me-1"></i>Nom</th>
                        <th><i class="fas fa-envelope me-1"></i>Email</th>
                        <th><i class="fas fa-shield-alt me-1"></i>Rôle</th>
                        <th><i class="fas fa-cogs me-1"></i>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                        <?php foreach($employees as $e): ?>
                        <tr>
                            <td><?=htmlspecialchars($e['username'])?></td>
                            <td><?=htmlspecialchars($e['email'])?></td>
                            <td><span class="badge bg-info"><?=htmlspecialchars($e['role'])?></span></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="user_form.php?id=<?=$e['id']?>"><i class="fas fa-edit me-1"></i>Éditer</a>
                                <a class="btn btn-sm btn-outline-danger" href="user_delete.php?id=<?=$e['id']?>" onclick="return confirm('Supprimer cet employé ?')"><i class="fas fa-trash me-1"></i>Supprimer</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Fournisseurs -->
    <div class="col-12">
        <div class="dashboard-card p-4 mt-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0"><i class="fas fa-truck text-warning me-2"></i>Gestion des fournisseurs</h5>
                <a class="btn btn-success btn-sm" href="supplier_form.php"><i class="fas fa-plus me-1"></i>Nouveau fournisseur</a>
            </div>

            <?php 
            $suppliers = fetchAll($conn, "SELECT * FROM suppliers ORDER BY name");
            ?>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-light">
                    <tr>
                        <th><i class="fas fa-building me-1"></i>Nom</th>
                        <th><i class="fas fa-user me-1"></i>Contact</th>
                        <th><i class="fas fa-phone me-1"></i>Téléphone</th>
                        <th><i class="fas fa-envelope me-1"></i>Email</th>
                        <th><i class="fas fa-cogs me-1"></i>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                        <?php foreach($suppliers as $s): ?>
                        <tr>
                            <td><?=htmlspecialchars($s['name'])?></td>
                            <td><?=htmlspecialchars($s['contact_name'])?></td>
                            <td><?=htmlspecialchars($s['phone'])?></td>
                            <td><?=htmlspecialchars($s['email'])?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="supplier_form.php?id=<?=$s['id']?>"><i class="fas fa-edit me-1"></i>Éditer</a>
                                <a class="btn btn-sm btn-outline-danger" href="supplier_delete.php?id=<?=$s['id']?>" onclick="return confirm('Supprimer ce fournisseur ?')"><i class="fas fa-trash me-1"></i>Supprimer</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Clients -->
    <div class="col-12">
        <div class="dashboard-card p-4 mt-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0"><i class="fas fa-users text-success me-2"></i>Gestion des clients</h5>
                <a class="btn btn-success btn-sm" href="client_form.php"><i class="fas fa-plus me-1"></i>Nouveau client</a>
            </div>

            <?php 
            $clients = fetchAll($conn, "SELECT * FROM clients ORDER BY name");
            ?>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-light">
                    <tr>
                        <th><i class="fas fa-user me-1"></i>Nom</th>
                        <th><i class="fas fa-envelope me-1"></i>Email</th>
                        <th><i class="fas fa-phone me-1"></i>Téléphone</th>
                        <th><i class="fas fa-map-marker-alt me-1"></i>Adresse</th>
                        <th><i class="fas fa-cogs me-1"></i>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                        <?php foreach($clients as $c): ?>
                        <tr>
                            <td><?=htmlspecialchars($c['name'])?></td>
                            <td><?=htmlspecialchars($c['email'])?></td>
                            <td><?=htmlspecialchars($c['phone'])?></td>
                            <td><?=htmlspecialchars($c['address'])?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="client_form.php?id=<?=$c['id']?>"><i class="fas fa-edit me-1"></i>Éditer</a>
                                <a class="btn btn-sm btn-outline-danger" href="client_delete.php?id=<?=$c['id']?>" onclick="return confirm('Supprimer ce client ?')"><i class="fas fa-trash me-1"></i>Supprimer</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php endif; ?>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const stockLabels = <?= json_encode(array_column($chartData,'name')) ?>;
    const stockValues = <?= json_encode(array_map(function($r){ return (int)$r['quantity']; },$chartData)) ?>;

    const salesLabels = <?= json_encode(array_column($topSales,'name')) ?>;
    const salesValues = <?= json_encode(array_map(function($r){ return (int)$r['sold']; },$topSales)) ?>;

    // Stock Chart - Fixed with proper container sizing
    const stockCtx = document.getElementById('stockChart').getContext('2d');
    new Chart(stockCtx, {
        type: 'bar',
        data: { 
            labels: stockLabels, 
            datasets: [{ 
                label: 'Stock', 
                data: stockValues,
                backgroundColor: 'rgba(54, 162, 235, 0.8)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }] 
        },
        options: { 
            scales: { 
                y: { 
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                } 
            },
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 1000,
                easing: 'easeOutQuart'
            }
        }
    });

    // Sales Chart - Fixed with proper container sizing
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
        type: 'pie',
        data: { 
            labels: salesLabels, 
            datasets: [{ 
                data: salesValues,
                backgroundColor: [
                    '#FF6384',
                    '#36A2EB',
                    '#FFCE56',
                    '#4BC0C0',
                    '#9966FF'
                ]
            }] 
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 1000,
                easing: 'easeOutQuart'
            },
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Add hover animations for cards
    const cards = document.querySelectorAll('.dashboard-card');
    cards.forEach((card, index) => {
        card.style.animationDelay = (index * 0.1) + 's';
    });
});
</script>
</body>
</html>