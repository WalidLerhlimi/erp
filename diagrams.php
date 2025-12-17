<?php
require "db.php";

// Redirection si non loggé
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get 80/20 data (revenue based)
$revenueData = fetchAll($conn, "
    SELECT 
        p.id,
        p.name,
        p.sku,
        SUM(ABS(sm.change_qty) * p.unit_price) as revenue,
        COUNT(DISTINCT sm.id) as sale_count
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.id
    WHERE sm.movement_type = 'sale'
    GROUP BY p.id
    ORDER BY revenue DESC
");

// Calculate 80/20 metrics
$totalRevenue = array_sum(array_column($revenueData, 'revenue'));
$cumulativePercent = 0;
$twentyPercentIndex = 0;
$eightyPercentRevenue = 0;
$productCount = count($revenueData);
$twentyPercentCount = ceil($productCount * 0.2);

foreach ($revenueData as $index => $product) {
    $percent = ($product['revenue'] / $totalRevenue) * 100;
    $cumulativePercent += $percent;
    
    if ($cumulativePercent >= 80 && $twentyPercentIndex === 0) {
        $twentyPercentIndex = $index + 1;
        $eightyPercentRevenue = $cumulativePercent;
    }
}

// Get other metrics for cards
$totalProducts = fetchSingle($conn, "SELECT COUNT(*) as count FROM products")['count'];
$totalSales = fetchSingle($conn, "SELECT COUNT(*) as count FROM stock_movements WHERE movement_type='sale'")['count'];
$topProduct = $revenueData[0] ?? null;
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Analyse 80/20 | VAULTA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
    --info: #3B82F6;
}

* {
    font-family: 'Inter', sans-serif;
    font-weight: 400;
}

body {
    background-color: var(--slate-bg);
    color: var(--slate);
    min-height: 100vh;
    overflow-x: hidden;
    position: relative;
}

/* ==================== VAULTA LOADER ==================== */
#vaulta-loader {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, transparent, var(--orange), transparent);
    z-index: 9999;
    opacity: 0;
    pointer-events: none;
    animation: vaultaDrive 2s cubic-bezier(0.65, 0, 0.35, 1) forwards;
    animation-delay: 0.5s;
}

@keyframes vaultaDrive {
    0% {
        opacity: 1;
        transform: translateX(-100%);
        width: 100px;
    }
    50% {
        opacity: 1;
        transform: translateX(40%);
        width: 200px;
    }
    100% {
        opacity: 0;
        transform: translateX(100vw);
        width: 100px;
    }
}

/* ==================== NAVIGATION ==================== */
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

.navbar-text {
    color: rgba(255, 255, 255, 0.9) !important;
    font-weight: 500;
    font-size: 0.9rem;
}

/* Navigation Buttons - Professional Style */
.btn-nav {
    background-color: rgba(255, 255, 255, 0.1) !important;
    border: 1px solid rgba(255, 255, 255, 0.2) !important;
    color: rgba(255, 255, 255, 0.95) !important;
    font-weight: 500;
    font-size: 0.85rem;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    transition: all 0.2s ease;
    position: relative;
    overflow: hidden;
}

.btn-nav::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    transition: transform 0.6s ease;
}

.btn-nav:hover {
    background-color: rgba(255, 255, 255, 0.15) !important;
    border-color: rgba(255, 255, 255, 0.3) !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.btn-nav:hover::after {
    transform: translateX(100%);
}

.btn-orange {
    background-color: var(--orange) !important;
    border: 1px solid var(--orange) !important;
    color: var(--white) !important;
    font-weight: 600;
    padding: 0.5rem 1.25rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-orange:hover {
    background-color: #EA580C !important;
    border-color: #EA580C !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
}

.btn-outline-orange {
    border: 1px solid var(--orange) !important;
    color: var(--orange) !important;
    background-color: transparent !important;
}

.btn-outline-orange:hover {
    background-color: var(--orange) !important;
    color: var(--white) !important;
    transform: translateY(-1px);
}

/* ==================== MAIN CONTENT ==================== */
.container {
    padding-top: 2rem;
    padding-bottom: 3rem;
}

/* Page Header */
.page-header {
    border-bottom: 2px solid var(--orange);
    padding-bottom: 1rem;
    margin-bottom: 2rem;
    position: relative;
}

.page-header h1 {
    color: var(--navy);
    font-weight: 700;
    font-size: 2.2rem;
    margin-bottom: 0.5rem;
}

.page-header::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 100px;
    height: 2px;
    background-color: var(--orange);
}

/* ==================== CARDS ==================== */
.dashboard-card {
    background-color: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    overflow: hidden;
}

.dashboard-card:hover {
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transform: translateY(-2px);
    border-color: rgba(249, 115, 22, 0.3);
}

/* Stats Cards */
.stats-card {
    background-color: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 1.25rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    height: 100%;
}

.stats-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background-color: var(--orange);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
    border-color: rgba(249, 115, 22, 0.3);
}

.stats-card:hover::before {
    opacity: 1;
}

.stats-card h4 {
    color: var(--navy);
    font-weight: 700;
    font-size: 1.8rem;
    margin-bottom: 0.25rem;
}

.stats-card p {
    color: var(--slate-light);
    font-size: 0.9rem;
    margin-bottom: 0;
    font-weight: 500;
}

.stats-icon {
    color: var(--orange);
    font-size: 2rem;
    opacity: 0.9;
    transition: transform 0.3s ease;
}

.stats-card:hover .stats-icon {
    transform: scale(1.1);
}

/* ==================== MAIN PARETO SECTION ==================== */
.pareto-main-section {
    min-height: 500px;
    margin-bottom: 2rem;
}

.chart-container {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 2rem;
    height: 500px;
    position: relative;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.chart-header {
    border-bottom: 1px solid var(--border);
    padding-bottom: 1rem;
    margin-bottom: 1.5rem;
}

.chart-header h3 {
    color: var(--navy);
    font-weight: 700;
    font-size: 1.5rem;
    margin-bottom: 0.25rem;
}

.chart-header p {
    color: var(--slate-light);
    margin: 0;
}

/* 80/20 Indicator Alert */
.alert-vip {
    background-color: var(--orange-light);
    border: 1px solid rgba(249, 115, 22, 0.3);
    border-left: 4px solid var(--orange);
    border-radius: 6px;
    padding: 1.25rem;
    margin-top: 10rem;
}

.alert-vip i {
    color: var(--orange);
    font-size: 1.5rem;
}

.vip-badge {
    background-color: var(--orange);
    color: var(--white);
    font-weight: 600;
    padding: 0.25rem 0.75rem;
    border-radius: 4px;
    margin: 0 0.25rem;
}

/* ==================== INSIGHTS SECTION ==================== */
.insights-grid {
    background-color: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 2rem;
}

.insight-card {
    border-left: 3px solid var(--orange);
    background-color: var(--orange-light);
    border-radius: 6px;
    padding: 1.25rem;
    margin-bottom: 1rem;
    transition: all 0.2s ease;
}

.insight-card:hover {
    transform: translateX(4px);
    box-shadow: 0 4px 12px rgba(249, 115, 22, 0.1);
}

.insight-card i {
    color: var(--orange);
    margin-right: 0.75rem;
}

.insight-card h6 {
    color: var(--navy);
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.insight-card p {
    color: var(--slate);
    font-size: 0.9rem;
    margin: 0;
}

.warning-card {
    border-left-color: var(--warning);
    background-color: rgba(245, 158, 11, 0.05);
}

.warning-card i {
    color: var(--warning);
}

/* ==================== TABLE ==================== */
.product-table {
    border: 1px solid var(--border);
    border-radius: 8px;
    overflow: hidden;
}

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
    vertical-align: middle;
}

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
    border-bottom: 1px solid var(--border);
    transition: all 0.2s ease;
}

.table tbody tr {
    background-color: var(--white);
    transition: all 0.2s ease;
}

.table tbody tr:hover {
    background-color: rgba(249, 115, 22, 0.05);
    transform: translateX(4px);
}

.table-success {
    background-color: rgba(16, 185, 129, 0.05) !important;
}

/* Progress Bar */
.progress {
    background-color: var(--slate-bg);
    border-radius: 4px;
    height: 8px;
}

.progress-bar {
    background-color: var(--orange);
    border-radius: 4px;
}

/* Top Product Alert */
.top-product-alert {
    background-color: var(--orange-light);
    border: 1px solid rgba(249, 115, 22, 0.3);
    border-left: 4px solid var(--orange);
    border-radius: 6px;
    padding: 1.25rem;
    margin-top: 1rem;
}

.top-product-alert i {
    color: var(--orange);
    font-size: 1.5rem;
}

/* ==================== FILTERS ==================== */
.filter-container {
    background-color: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 1.25rem;
    margin-bottom: 2rem;
}

.filter-btn {
    background-color: transparent;
    border: 1px solid var(--border);
    color: var(--slate);
    padding: 0.5rem 1.25rem;
    border-radius: 6px;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.2s ease;
}

.filter-btn:hover, .filter-btn.active {
    background-color: var(--orange);
    border-color: var(--orange);
    color: var(--white);
    transform: translateY(-1px);
}

/* ==================== ANIMATIONS ==================== */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.dashboard-card, .stats-card, .insight-card {
    animation: fadeInUp 0.6s ease-out forwards;
    opacity: 0;
}

.stats-card:nth-child(1) { animation-delay: 0.1s; }
.stats-card:nth-child(2) { animation-delay: 0.2s; }
.stats-card:nth-child(3) { animation-delay: 0.3s; }
.stats-card:nth-child(4) { animation-delay: 0.4s; }
.dashboard-card { animation-delay: 0.3s; }

/* ==================== RESPONSIVE ==================== */
@media (max-width: 768px) {
    .navbar .d-flex {
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .btn-nav {
        font-size: 0.8rem;
        padding: 0.4rem 0.75rem;
    }
    
    .chart-container {
        height: 400px;
        padding: 1rem;
    }
    
    .page-header h1 {
        font-size: 1.8rem;
    }
    
    .stats-card h4 {
        font-size: 1.5rem;
    }
}
</style>
</head>
<body>
<!-- VAULTA Loader -->
<div id="vaulta-loader"></div>

<nav class="navbar navbar-expand-lg">
<div class="container-fluid">
<a class="navbar-brand" href="#"><i class="fas fa-chart-bar me-2"></i>VAULTA</a>
    <div class="d-flex align-items-center">
        <a class="btn btn-nav me-2" href="products.php"><i class="fas fa-cubes me-1"></i>Produits</a>
        <a class="btn btn-nav me-2" href="orders.php"><i class="fas fa-shopping-cart me-1"></i>Commandes</a>
                    <a class="btn btn-nav me-2" href="emp_perf.php"><i class="fas fa-trophy me-1"></i>Performance</a>

        <a class="btn btn-nav me-2" href="suppliers.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
        <a class="btn btn-nav me-2" href="users.php"><i class="fas fa-user-tie me-1"></i>Employés</a>
        <a class="btn btn-nav me-2" href="clients.php"><i class="fas fa-users me-1"></i>Clients</a>
<a class="btn btn-nav me-2" href="diagrams.php">
    <i class="fas fa-chart-pie me-1"></i>Analytics
</a>        
        <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-orange btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-5">

<!-- Page Header -->
<div class="page-header">
    <h1><i class="fas fa-chart-line me-2"></i>Analyse Pareto 80/20</h1>
    <p class="text-muted">Identification des produits qui génèrent 80% de votre revenu</p>
</div>

<!-- Quick Stats -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4><?=$totalProducts?></h4>
                    <p class="mb-0">Produits Totaux</p>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-cubes"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4><?=$totalSales?></h4>
                    <p class="mb-0">Ventes Total</p>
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
                    <h4><?=number_format($totalRevenue, 0, ',', ' ')?> MAD</h4>
                    <p class="mb-0">Revenu Total</p>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4><?=$twentyPercentCount?></h4>
                    <p class="mb-0">Produits VIP</p>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-crown"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="filter-container">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h5 class="mb-1"><i class="fas fa-sliders-h me-2"></i>Filtres d'analyse</h5>
            <p class="text-muted mb-0">Personnalisez votre vue des données</p>
        </div>
        <div class="col-md-6 text-end">
            <button class="filter-btn me-2 active">Revenu</button>
            <button class="filter-btn me-2">Quantité</button>
            <button class="filter-btn me-2">Profit</button>
            <button class="filter-btn"><i class="fas fa-calendar me-1"></i>Période</button>
        </div>
    </div>
</div>

<!-- Main Pareto Chart (Made Bigger) -->
<div class="pareto-main-section">
    <div class="dashboard-card">
        <div class="chart-container">
            <div class="chart-header">
                <h3><i class="fas fa-chart-bar me-2"></i>Analyse 80/20 - Distribution des Revenus</h3>
                <p>Visualisation de la règle de Pareto appliquée à vos produits</p>
            </div>
            <canvas id="paretoChart"></canvas>
        </div>
        
        <!-- 80/20 Line Indicator -->
        <div class="alert-vip d-flex align-items-center">
            <i class="fas fa-bullseye me-3"></i>
            <div>
                <strong>Point critique 80/20 atteint !</strong><br>
                <span class="text-dark">Les premiers <span class="vip-badge"><?=$twentyPercentCount?> produits (<?=round(($twentyPercentCount/$productCount)*100, 1)?>%)</span> 
                génèrent <span class="vip-badge"><?=round($eightyPercentRevenue, 1)?>% du revenu total</span></span>
            </div>
        </div>
    </div>
</div>

<!-- Insights & Recommendations -->
<div class="row g-4 mb-5">
    <div class="col-md-6">
        <div class="dashboard-card p-4 h-100">
            <h4 class="mb-4"><i class="fas fa-lightbulb me-2"></i>Recommandations stratégiques</h4>
            
            <div class="insights-grid">
                <div class="insight-card">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-star"></i>
                        <div>
                            <h6>Focus sur les produits VIP</h6>
                            <p class="mb-0">Augmentez le stock des <?=$twentyPercentCount?> produits principaux qui génèrent 80% du revenu.</p>
                        </div>
                    </div>
                </div>
                
                <div class="insight-card warning-card">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div>
                            <h6>Réévaluer les produits marginaux</h6>
                            <p class="mb-0">Considérez l'arrêt ou la réduction des <?=$productCount - $twentyPercentCount?> produits à faible performance.</p>
                        </div>
                    </div>
                </div>
                
                <div class="insight-card">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-chart-line"></i>
                        <div>
                            <h6>Optimisation des prix</h6>
                            <p class="mb-0">Les produits VIP peuvent supporter une augmentation de prix de 5-10%.</p>
                        </div>
                    </div>
                </div>
                
                <div class="insight-card">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-boxes"></i>
                        <div>
                            <h6>Gestion d'inventaire</h6>
                            <p class="mb-0">Allouez 80% de votre budget stock aux produits VIP.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="dashboard-card p-4 h-100">
            <h4 class="mb-4"><i class="fas fa-list-ol me-2"></i>Classement des produits</h4>
            
            <div class="table-responsive product-table">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Produit</th>
                            <th>Réf</th>
                            <th>Revenu (MAD)</th>
                            <th>% Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($revenueData as $index => $product): 
                            $percent = ($product['revenue'] / $totalRevenue) * 100;
                            $isVIP = $index < $twentyPercentCount;
                        ?>
                        <tr class="<?=$isVIP ? 'table-success' : ''?>">
                            <td>
                                <?php if($index < 3): ?>
                                    <span class="badge bg-warning"><?=$index+1?></span>
                                <?php else: ?>
                                    <span class="text-muted"><?=$index+1?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?=htmlspecialchars($product['name'])?>
                                <?php if($isVIP): ?>
                                    <span class="badge bg-orange text-white ms-2">VIP</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-secondary"><?=htmlspecialchars($product['sku'])?></span></td>
                            <td class="fw-bold"><?=number_format($product['revenue'], 0, ',', ' ')?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                        <div class="progress-bar" role="progressbar" style="width: <?=min($percent, 100)?>%"></div>
                                    </div>
                                    <small class="text-muted"><?=round($percent, 1)?>%</small>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($topProduct): ?>
            <div class="top-product-alert d-flex align-items-center mt-3">
                <i class="fas fa-trophy me-3"></i>
                <div>
                    <strong>Produit Star : <?=htmlspecialchars($topProduct['name'])?></strong><br>
                    <span class="text-dark">Génère <?=round(($topProduct['revenue']/$totalRevenue)*100, 1)?>% du revenu total avec 
                    <?=number_format($topProduct['revenue'], 0, ',', ' ')?> MAD</span>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Prepare data for Pareto chart
    const productNames = <?= json_encode(array_column($revenueData, 'name')) ?>;
    const revenues = <?= json_encode(array_column($revenueData, 'revenue')) ?>;
    
    // Calculate cumulative percentages
    const total = <?= $totalRevenue ?>;
    const cumulativePercentages = [];
    let runningTotal = 0;
    
    revenues.forEach(revenue => {
        runningTotal += revenue;
        cumulativePercentages.push((runningTotal / total) * 100);
    });
    
    // Create Pareto Chart
    const ctx = document.getElementById('paretoChart').getContext('2d');
    const paretoChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: productNames,
            datasets: [
                {
                    label: 'Revenu (MAD)',
                    data: revenues,
                    backgroundColor: revenues.map((rev, index) => {
                        // Orange for VIP products, Slate for others
                        return index < <?= $twentyPercentCount ?> 
                            ? 'rgba(249, 115, 22, 0.8)' 
                            : 'rgba(51, 65, 85, 0.6)';
                    }),
                    borderColor: revenues.map((rev, index) => {
                        return index < <?= $twentyPercentCount ?> 
                            ? 'rgba(249, 115, 22, 1)' 
                            : 'rgba(51, 65, 85, 1)';
                    }),
                    borderWidth: 1,
                    yAxisID: 'y',
                    borderRadius: 4
                },
                {
                    label: '% Cumulé',
                    data: cumulativePercentages,
                    type: 'line',
                    borderColor: '#0F172A',
                    backgroundColor: 'rgba(15, 23, 42, 0.1)',
                    borderWidth: 3,
                    pointRadius: 4,
                    pointBackgroundColor: '#0F172A',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    fill: false,
                    tension: 0.3,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: '#334155',
                        font: {
                            size: 13,
                            family: 'Inter'
                        },
                        padding: 20
                    }
                },
                tooltip: {
                    backgroundColor: '#0F172A',
                    titleColor: '#FFFFFF',
                    bodyColor: '#FFFFFF',
                    borderColor: '#F97316',
                    borderWidth: 1,
                    padding: 12,
                    cornerRadius: 6,
                    titleFont: {
                        family: 'Inter',
                        size: 13
                    },
                    bodyFont: {
                        family: 'Inter',
                        size: 12
                    },
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label.includes('Revenu')) {
                                return label + ': ' + context.parsed.y.toLocaleString() + ' MAD';
                            } else {
                                return label + ': ' + context.parsed.y.toFixed(1) + '%';
                            }
                        }
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: '#64748B',
                        maxRotation: 45,
                        minRotation: 45,
                        font: {
                            family: 'Inter',
                            size: 11
                        }
                    },
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)',
                        drawBorder: false
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Revenu (MAD)',
                        color: '#334155',
                        font: {
                            family: 'Inter',
                            size: 13,
                            weight: 600
                        }
                    },
                    ticks: {
                        color: '#64748B',
                        font: {
                            family: 'Inter',
                            size: 12
                        },
                        callback: function(value) {
                            return value.toLocaleString() + ' MAD';
                        }
                    },
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)',
                        drawBorder: false
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: '% Cumulé',
                        color: '#334155',
                        font: {
                            family: 'Inter',
                            size: 13,
                            weight: 600
                        }
                    },
                    ticks: {
                        color: '#64748B',
                        font: {
                            family: 'Inter',
                            size: 12
                        },
                        callback: function(value) {
                            return value.toFixed(0) + '%';
                        }
                    },
                    grid: {
                        drawOnChartArea: false,
                        color: 'rgba(226, 232, 240, 0.5)'
                    },
                    min: 0,
                    max: 100
                }
            },
            animation: {
                duration: 1500,
                easing: 'easeOutQuart'
            }
        }
    });
    
    // Add 80% line annotation
    const eightyPercentIndex = <?= $twentyPercentIndex ?>;
    if (eightyPercentIndex > 0) {
        const line80 = {
            type: 'line',
            yMin: 0,
            yMax: 100,
            xMin: eightyPercentIndex - 0.5,
            xMax: eightyPercentIndex - 0.5,
            borderColor: '#EF4444',
            borderWidth: 2,
            borderDash: [5, 5],
            label: {
                display: true,
                content: '80%',
                position: 'end',
                backgroundColor: '#EF4444',
                color: '#FFFFFF',
                font: {
                    size: 12,
                    weight: 'bold'
                },
                padding: 4,
                borderRadius: 4
            }
        };
        
        paretoChart.options.plugins.annotation = {
            annotations: { line80 }
        };
        paretoChart.update();
    }
    
    // Interactive filter buttons
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Table row hover effect enhancement
    const tableRows = document.querySelectorAll('.table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(4px)';
        });
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
        });
    });
});
</script>
</body>
</html>