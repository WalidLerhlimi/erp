<?php
require "db.php";

// Redirection si non loggé
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Date range filtering
$date_filter = "";
$date_label = "Toutes les périodes";
if (isset($_GET['period'])) {
    switch ($_GET['period']) {
        case 'today':
            $date_filter = " AND DATE(o.verified_at) = CURDATE()";
            $date_label = "Aujourd'hui";
            break;
        case 'week':
            $date_filter = " AND o.verified_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            $date_label = "Cette semaine";
            break;
        case 'month':
            $date_filter = " AND o.verified_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            $date_label = "Ce mois";
            break;
        case 'last_month':
            $date_filter = " AND o.verified_at >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND o.verified_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
            $date_label = "Mois dernier";
            break;
    }
}

// Main query for MY performance
$my_stats = fetchAll($conn, "
    SELECT 
        COUNT(DISTINCT o.id) AS total_orders,
        COALESCE(SUM(oi.quantity), 0) AS total_products_sold,
        COALESCE(SUM(o.total), 0) AS total_revenue
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.verified_by = $user_id AND o.status = 'completed' $date_filter
")[0];

// Products breakdown
$my_products = fetchAll($conn, "
    SELECT 
        p.name, 
        SUM(oi.quantity) as quantity,
        SUM(oi.quantity * p.unit_price) as revenue
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE o.verified_by = $user_id AND o.status = 'completed' $date_filter
    GROUP BY p.id, p.name
    ORDER BY quantity DESC
");

?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Ma Performance - ERP</title>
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

/* Specific styles for performance page */
.performance-card {
    background: white;
    border-radius: 15px;
    border: none;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}
.performance-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 35px rgba(0,0,0,0.15);
}
.stat-box {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
}
.period-badge {
    background: rgba(255,255,255,0.2);
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.9em;
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
<div class="container-fluid">
    <a class="navbar-brand" href="#"><i class="fas fa-boxes me-2"></i>ERP - Stock</a>
    <div class="d-flex align-items-center">
        <a class="btn btn-light btn-sm me-2" href="products1.php"><i class="fas fa-cubes me-1"></i>Produits</a>
        <a class="btn btn-orders btn-sm me-2" href="orders1.php"><i class="fas fa-shopping-cart me-1"></i>Commandes</a>
<a class="btn btn-performance btn-sm me-2" href="my_performance.php"><i class="fas fa-trophy me-1"></i>Performance</a>
<a class="btn btn-suppliers btn-sm me-2" href="suppliers1.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
<a class="btn btn-clients btn-sm me-2" href="clients1.php"><i class="fas fa-users me-1"></i>Clients</a>



        <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 text-white">
        <div>
            <h2 class="mb-1">Bonjour, <?=htmlspecialchars($_SESSION['username'])?> 👋</h2>
            <p class="mb-0 opacity-75">Voici vos statistiques de performance</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="employee.php" class="btn btn-outline-light btn-sm"><i class="fas fa-arrow-left me-1"></i>Retour</a>
            <div class="period-badge">
                <i class="fas fa-calendar me-1"></i><?=$date_label?>
            </div>
        </div>
    </div>

    <!-- Period Filter -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body p-2">
            <div class="btn-group w-100" role="group">
                <a href="?" class="btn btn-outline-primary <?=!isset($_GET['period']) ? 'active' : ''?>">Tout</a>
                <a href="?period=today" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'today' ? 'active' : ''?>">Aujourd'hui</a>
                <a href="?period=week" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'week' ? 'active' : ''?>">Cette semaine</a>
                <a href="?period=month" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'month' ? 'active' : ''?>">Ce mois</a>
            </div>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-box">
                <i class="fas fa-check-circle fa-2x mb-2 opacity-75"></i>
                <h3 class="fw-bold mb-0"><?=$my_stats['total_orders']?></h3>
                <small>Commandes Validées</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box" style="background: linear-gradient(135deg, #28a745, #20c997);">
                <i class="fas fa-box-open fa-2x mb-2 opacity-75"></i>
                <h3 class="fw-bold mb-0"><?=$my_stats['total_products_sold']?></h3>
                <small>Produits Vendus</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-box" style="background: linear-gradient(135deg, #ffc107, #fd7e14);">
                <i class="fas fa-coins fa-2x mb-2 opacity-75"></i>
                <h3 class="fw-bold mb-0"><?=number_format($my_stats['total_revenue'], 2)?> MAD</h3>
                <small>Chiffre d'Affaires Généré</small>
            </div>
        </div>
    </div>

    <!-- Products Table -->
    <div class="performance-card p-4">
        <h5 class="mb-4"><i class="fas fa-list text-primary me-2"></i>Détail par produit vendu</h5>
        
        <?php if (empty($my_products)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-inbox fa-3x mb-3"></i>
                <p>Aucune vente enregistrée pour cette période.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Produit</th>
                            <th class="text-center">Quantité Vendue</th>
                            <th class="text-end">Revenu Généré</th>
                            <th class="text-end">% du Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($my_products as $p): 
                            $percent = ($my_stats['total_revenue'] > 0) ? ($p['revenue'] / $my_stats['total_revenue'] * 100) : 0;
                        ?>
                        <tr>
                            <td class="fw-bold"><?=htmlspecialchars($p['name'])?></td>
                            <td class="text-center">
                                <span class="badge bg-secondary rounded-pill"><?=$p['quantity']?></span>
                            </td>
                            <td class="text-end"><?=number_format($p['revenue'], 2)?> MAD</td>
                            <td class="text-end" style="width: 150px;">
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar" role="progressbar" style="width: <?=$percent?>%"></div>
                                </div>
                                <small class="text-muted"><?=number_format($percent, 1)?>%</small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
