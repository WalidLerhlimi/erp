<?php
require "db.php";

// Redirection si non loggé
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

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

// Export functionality
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="performance_employes_' . date('Y-m-d') . '.xls"');
    
    // Fetch data for export
    $performance_data = fetchAll($conn, "
        SELECT 
            u.username AS employee_name,
            u.email AS employee_email,
            COUNT(DISTINCT o.id) AS total_orders,
            SUM(oi.quantity) AS total_products_sold,
            SUM(o.total) AS total_revenue,
            GROUP_CONCAT(DISTINCT CONCAT(p.name, ' (x', SUM(oi.quantity), ')') SEPARATOR ', ') as products_breakdown
        FROM users u
        LEFT JOIN orders o ON u.id = o.verified_by AND o.status = 'completed' $date_filter
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE u.role_id = 2
        GROUP BY u.id, u.username, u.email
        HAVING total_orders > 0
        ORDER BY total_revenue DESC
    ");
    
    echo "Performance des Employés - " . $date_label . "\n\n";
    echo "Employé\tEmail\tCommandes Traitées\tProduits Vendus\tRevenu Total (MAD)\n";
    
    foreach ($performance_data as $row) {
        echo $row['employee_name'] . "\t";
        echo $row['employee_email'] . "\t";
        echo $row['total_orders'] . "\t";
        echo $row['total_products_sold'] . "\t";
        echo number_format($row['total_revenue'], 2) . "\n";
    }
    exit;
}

// Main query for employee performance
$performance_data = fetchAll($conn, "
    SELECT 
        u.id AS employee_id,
        u.username AS employee_name,
        u.email AS employee_email,
        COUNT(DISTINCT o.id) AS total_orders,
        SUM(oi.quantity) AS total_products_sold,
        SUM(o.total) AS total_revenue,
        GROUP_CONCAT(DISTINCT CONCAT(p.name, ' (x', SUM_PER_PRODUCT.quantity, ')') ORDER BY SUM_PER_PRODUCT.quantity DESC SEPARATOR ', ') as products_breakdown
    FROM users u
    LEFT JOIN orders o ON u.id = o.verified_by AND o.status = 'completed' $date_filter
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.id
    LEFT JOIN (
        SELECT o.verified_by, oi.product_id, SUM(oi.quantity) as quantity
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        WHERE o.status = 'completed' $date_filter
        GROUP BY o.verified_by, oi.product_id
    ) AS SUM_PER_PRODUCT ON u.id = SUM_PER_PRODUCT.verified_by AND p.id = SUM_PER_PRODUCT.product_id
    WHERE u.role_id = 2
    GROUP BY u.id, u.username, u.email
    HAVING total_orders > 0 OR total_products_sold > 0
    ORDER BY total_revenue DESC
");

// Statistics for the cards
$stats = fetchAll($conn, "
    SELECT 
        COUNT(DISTINCT u.id) AS total_employees,
        COUNT(DISTINCT o.id) AS total_orders_processed,
        COALESCE(SUM(oi.quantity), 0) AS total_products_sold,
        COALESCE(SUM(o.total), 0) AS total_revenue_generated
    FROM users u
    LEFT JOIN orders o ON u.id = o.verified_by AND o.status = 'completed' $date_filter
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE u.role_id = 2
")[0];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Performance des Employés - ERP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
.performance-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 15px;
    border: none;
    transition: transform 0.3s ease;
}
.performance-card:hover {
    transform: translateY(-5px);
}
.employee-card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    background: white;
}
.employee-card:hover {
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    transform: translateY(-3px);
}
.rank-badge {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: white;
}
.rank-1 { background: linear-gradient(135deg, #FFD700, #FFA500); }
.rank-2 { background: linear-gradient(135deg, #C0C0C0, #A9A9A9); }
.rank-3 { background: linear-gradient(135deg, #CD7F32, #8B4513); }
.rank-other { background: linear-gradient(135deg, #6c757d, #495057); }
.period-badge {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 0.9em;
}
.export-btn {
    background: linear-gradient(135deg, #17a2b8, #138496);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 25px;
    transition: all 0.3s ease;
}
.export-btn:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);
}
.stats-icon {
    font-size: 2.5rem;
    opacity: 0.8;
}
.product-badge {
    background: #e9ecef;
    border: 1px solid #dee2e6;
    border-radius: 15px;
    padding: 4px 12px;
    margin: 2px;
    font-size: 0.85em;
    display: inline-block;
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
<div class="container-fluid">
    <a class="navbar-brand" href="#"><i class="fas fa-chart-line me-2"></i>ERP - Performance</a>
    <div class="d-flex align-items-center">
        <a class="btn btn-light btn-sm me-2" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
        <a class="btn btn-light btn-sm me-2" href="orders.php"><i class="fas fa-shopping-cart me-1"></i>Commandes</a>
        <?php if ($_SESSION['role_name'] === 'admin'): ?>
        <a class="btn btn-light btn-sm me-2" href="users.php"><i class="fas fa-users me-1"></i>Employés</a>
        <?php endif; ?>
        <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-4">

    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1"><i class="fas fa-trophy text-warning me-2"></i>Performance des Employés</h2>
                    <p class="text-muted mb-0">Analyse des ventes et productivité par employé</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="period-badge">
                        <i class="fas fa-calendar me-1"></i><?=$date_label?>
                    </span>
                    <a href="?export=excel&period=<?=$_GET['period'] ?? ''?>" class="export-btn">
                        <i class="fas fa-file-excel me-1"></i>Export Excel
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card performance-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?=$stats['total_employees']?></h4>
                            <p class="mb-0">Employés Actifs</p>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card performance-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?=$stats['total_orders_processed']?></h4>
                            <p class="mb-0">Commandes Traitées</p>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card performance-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?=$stats['total_products_sold']?></h4>
                            <p class="mb-0">Produits Vendus</p>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-boxes"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card performance-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><?=number_format($stats['total_revenue_generated'], 2)?> MAD</h4>
                            <p class="mb-0">Revenu Généré</p>
                        </div>
                        <div class="stats-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Period Filter -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title"><i class="fas fa-filter me-2"></i>Filtrer par période</h6>
                    <div class="btn-group" role="group">
                        <a href="?" class="btn btn-outline-primary <?=!isset($_GET['period']) ? 'active' : ''?>">Toutes</a>
                        <a href="?period=today" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'today' ? 'active' : ''?>">Aujourd'hui</a>
                        <a href="?period=week" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'week' ? 'active' : ''?>">Cette semaine</a>
                        <a href="?period=month" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'month' ? 'active' : ''?>">Ce mois</a>
                        <a href="?period=last_month" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'last_month' ? 'active' : ''?>">Mois dernier</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Employee Performance Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-ranking-star me-2"></i>Classement des Employés</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($performance_data)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucune donnée de performance disponible</h5>
                            <p class="text-muted">Les employés n'ont pas encore traité de commandes pour cette période.</p>
                        </div>
                    <?php else: ?>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th width="80">Classement</th>
                                    <th>Employé</th>
                                    <th>Email</th>
                                    <th class="text-center">Commandes</th>
                                    <th class="text-center">Produits Vendus</th>
                                    <th class="text-center">Revenu Total</th>
                                    <th>Détail des Produits</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $rank = 1; ?>
                                <?php foreach($performance_data as $employee): ?>
                                <tr class="employee-card">
                                    <td>
                                        <div class="rank-badge <?='rank-' . ($rank <= 3 ? $rank : 'other')?>">
                                            <?=$rank++?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?=htmlspecialchars($employee['employee_name'])?></div>
                                        <small class="text-muted">ID: <?=$employee['employee_id']?></small>
                                    </td>
                                    <td>
                                        <i class="fas fa-envelope text-muted me-1"></i>
                                        <?=htmlspecialchars($employee['employee_email'])?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary fs-6"><?=$employee['total_orders']?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success fs-6"><?=$employee['total_products_sold']?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold text-success"><?=number_format($employee['total_revenue'], 2)?> MAD</span>
                                    </td>
                                    <td>
                                        <?php if ($employee['products_breakdown']): ?>
                                            <div class="d-flex flex-wrap">
                                                <?php 
                                                $products = explode(', ', $employee['products_breakdown']);
                                                foreach($products as $product): 
                                                    if (!empty(trim($product))):
                                                ?>
                                                    <span class="product-badge"><?=htmlspecialchars($product)?></span>
                                                <?php 
                                                    endif;
                                                endforeach; 
                                                ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">Aucun produit</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Simple animation for cards
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.employee-card');
    cards.forEach((card, index) => {
        card.style.animationDelay = (index * 0.1) + 's';
    });
});
</script>
</body>
</html>