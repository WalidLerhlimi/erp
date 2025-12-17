<?php
require "db.php";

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
<title>Performance | VAULTA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="style.css" rel="stylesheet">
</head>
<body>

<!-- VAULTA Loader -->
<div id="vaulta-loader"></div>

<!-- Loading Overlay -->
<div id="loading-overlay">
    <div class="loading-spinner"></div>
</div>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">VAULTA</a>
        <div class="d-flex align-items-center">
            <a class="btn btn-nav me-2" href="products.php"><i class="fas fa-cubes me-1"></i>Produits</a>
            <a class="btn btn-nav me-2" href="orders.php"><i class="fas fa-shopping-cart me-1"></i>Commandes</a>
            <a class="btn btn-nav me-2 active" href="emp_perf.php"><i class="fas fa-trophy me-1"></i>Performance</a>
            <a class="btn btn-nav me-2" href="fournisseur.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
            <a class="btn btn-nav me-2" href="users.php"><i class="fas fa-user-tie me-1"></i>Employés</a>
            <a class="btn btn-nav me-2" href="clients.php"><i class="fas fa-users me-1"></i>Clients</a>
            <a class="btn btn-nav me-2" href="diagrams.php">
                <i class="fas fa-chart-pie me-1"></i>Analytics
            </a>
            <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
            <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container my-5">

    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="page-header">
                    <h2><i class="fas fa-trophy text-primary me-2"></i>Performance des Employés</h2>
                    <p class="text-muted mb-0">Analyse des ventes et productivité par employé • <?=$date_label?></p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="?export=excel<?=isset($_GET['period']) ? '&period=' . $_GET['period'] : ''?>" 
                       class="btn btn-success btn-sm">
                        <i class="fas fa-file-excel me-1"></i>Exporter Excel
                    </a>
                    <a href="dashboard.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Retour
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stats-card">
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
        <div class="col-md-3">
            <div class="stats-card">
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
        <div class="col-md-3">
            <div class="stats-card">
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
        <div class="col-md-3">
            <div class="stats-card">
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

    <!-- Period Filter -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="dashboard-card p-4">
                <h5 class="mb-3"><i class="fas fa-filter text-primary me-2"></i>Filtrer par période</h5>
                <div class="btn-group" role="group">
                    <a href="?" class="btn btn-outline-primary <?=!isset($_GET['period']) ? 'active' : ''?>">Toutes les périodes</a>
                    <a href="?period=today" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'today' ? 'active' : ''?>">Aujourd'hui</a>
                    <a href="?period=week" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'week' ? 'active' : ''?>">Cette semaine</a>
                    <a href="?period=month" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'month' ? 'active' : ''?>">Ce mois</a>
                    <a href="?period=last_month" class="btn btn-outline-primary <?=($_GET['period'] ?? '') == 'last_month' ? 'active' : ''?>">Mois dernier</a>
                </div>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Période sélectionnée : <span class="fw-semibold"><?=$date_label?></span>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Employee Performance Table -->
    <div class="row">
        <div class="col-12">
            <div class="dashboard-card">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-ranking-star text-primary me-2"></i>Classement des Employés</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($performance_data)): ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-bar"></i>
                            <h5>Aucune donnée de performance disponible</h5>
                            <p class="mb-4">Les employés n'ont pas encore traité de commandes pour cette période.</p>
                            <a href="?" class="btn btn-primary">Voir toutes les périodes</a>
                        </div>
                    <?php else: ?>
                    
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead>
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
                                <tr>
                                    <td>
                                        <div class="rank-badge <?='rank-' . ($rank <= 3 ? $rank : 'other')?>">
                                            <?=$rank++?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="employee-name"><?=htmlspecialchars($employee['employee_name'])?></div>
                                        <small class="text-muted">ID: <?=$employee['employee_id']?></small>
                                    </td>
                                    <td>
                                        <i class="fas fa-envelope text-muted me-1"></i>
                                        <span class="text-muted"><?=htmlspecialchars($employee['employee_email'])?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?=$employee['total_orders']?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success"><?=$employee['total_products_sold']?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="revenue-amount text-success"><?=number_format($employee['total_revenue'], 2)?> MAD</span>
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
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Table Summary -->
                    <div class="border-top p-3">
                        <div class="row">
                            <div class="col-md-6">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Affichage de <?=count($performance_data)?> employé<?=count($performance_data) > 1 ? 's' : ''?> • 
                                    Période : <?=$date_label?>
                                </small>
                            </div>
                            <div class="col-md-6 text-end">
                                <small class="text-muted">
                                    Revenu total : <span class="fw-semibold text-success"><?=number_format($stats['total_revenue_generated'], 2)?> MAD</span>
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions Button -->
<div class="quick-actions">
    <button class="quick-action-btn" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" title="Retour en haut">
        <i class="fas fa-arrow-up"></i>
    </button>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Hide loading overlay
    setTimeout(() => {
        document.getElementById('loading-overlay').style.opacity = '0';
        setTimeout(() => {
            document.getElementById('loading-overlay').style.display = 'none';
        }, 300);
    }, 800);
    
    // Add scroll to top button functionality
    const scrollBtn = document.querySelector('.quick-action-btn');
    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            scrollBtn.classList.add('visible');
        } else {
            scrollBtn.classList.remove('visible');
        }
    });
    
    // Table row hover enhancement
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', () => {
            row.style.transform = 'translateX(4px)';
        });
        
        row.addEventListener('mouseleave', () => {
            row.style.transform = 'translateX(0)';
        });
    });
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Esc to go back to dashboard
        if (e.key === 'Escape') {
            window.location.href = 'dashboard.php';
        }
        // Ctrl/Cmd + E for export
        if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
            e.preventDefault();
            window.location.href = '?export=excel<?=isset($_GET['period']) ? '&period=' . $_GET['period'] : ''?>';
        }
    });
    
    // Show keyboard shortcut hint
    setTimeout(() => {
        console.log('💡 Astuce : Utilisez Échap pour retourner au tableau de bord ou Ctrl+E pour exporter en Excel.');
    }, 2000);
    
    // Highlight active period filter button
    const periodButtons = document.querySelectorAll('.btn-group .btn');
    periodButtons.forEach(btn => {
        if (btn.classList.contains('active')) {
            btn.style.backgroundColor = '#F97316';
            btn.style.borderColor = '#F97316';
            btn.style.color = 'white';
        }
    });
});
</script>
</body>
</html>