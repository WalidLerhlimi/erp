<?php
require "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$suppliers = fetchAll($conn, "
    SELECT id, name, contact_name, phone, email, address, created_at,
           CAST(COALESCE(quality_score, 5.0) AS DECIMAL(3,1)) as quality_score,
           CAST(COALESCE(delivery_score, 5.0) AS DECIMAL(3,1)) as delivery_score,
           CAST(COALESCE(price_score, 5.0) AS DECIMAL(3,1)) as price_score,
           CAST(COALESCE(reliability_score, 5.0) AS DECIMAL(3,1)) as reliability_score
    FROM suppliers 
    ORDER BY name
");
// Get supplier stats
$stats = fetchAll($conn, "
    SELECT 
        COUNT(*) as total_suppliers,
        COUNT(DISTINCT address) as unique_locations,
        GROUP_CONCAT(DISTINCT SUBSTRING_INDEX(email, '@', -1)) as email_domains
    FROM suppliers
")[0];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Fournisseurs | VAULTA</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    /* ===== SINGLE COMPARATIVE RADAR GRAPH ===== */
.comparison-radar-section {
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 2px solid var(--border);
}

.comparison-radar-container {
    height: 500px;
    width: 100%;
    position: relative;
    margin: 2rem 0;
}

.radar-legend-comparison {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-top: 1.5rem;
    padding: 1.5rem;
    background: var(--white);
    border-radius: 8px;
    border: 1px solid var(--border);
    max-height: 200px;
    overflow-y: auto;
}

.legend-item-comparison {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    background: var(--slate-bg);
    border-radius: 6px;
    border: 1px solid var(--border);
    cursor: pointer;
    transition: all 0.2s ease;
    min-width: 160px;
}

.legend-item-comparison:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.legend-item-comparison.active {
    border-color: var(--orange);
    background: var(--orange-light);
    transform: translateY(-2px);
}

.legend-color-comparison {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    border: 2px solid transparent;
}

.legend-item-comparison.active .legend-color-comparison {
    border-color: var(--navy);
}

.legend-info {
    flex: 1;
    min-width: 0;
}

.legend-name {
    font-weight: 600;
    color: var(--navy);
    font-size: 0.85rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.legend-score {
    font-size: 0.75rem;
    color: var(--slate-light);
}

.radar-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.radar-title h4 {
    color: var(--navy);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.radar-actions {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-radar-action {
    background: var(--white);
    border: 1px solid var(--border);
    color: var(--slate);
    padding: 0.5rem 1rem;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 500;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-radar-action:hover {
    background: var(--slate-bg);
    border-color: var(--orange);
    transform: translateY(-1px);
}

.btn-radar-action.active {
    background: var(--orange-light);
    border-color: var(--orange);
    color: var(--orange);
}

.best-supplier-badge {
    position: absolute;
    top: -10px;
    right: -10px;
    background: linear-gradient(135deg, #FFD700, #FFA500);
    color: var(--navy);
    font-weight: 700;
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    border: 2px solid var(--white);
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    z-index: 10;
}

.radar-tooltip {
    position: absolute;
    background: var(--navy);
    color: white;
    padding: 0.75rem 1rem;
    border-radius: 6px;
    font-size: 0.85rem;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.2s;
    z-index: 1000;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    max-width: 250px;
}

.radar-tooltip:after {
    content: '';
    position: absolute;
    top: 100%;
    left: 20px;
    border: 6px solid transparent;
    border-top-color: var(--navy);
}

.performance-summary {
    margin-top: 1.5rem;
    padding: 1rem;
    background: var(--white);
    border-radius: 8px;
    border: 1px solid var(--border);
}

.performance-category {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--border);
}

.performance-category:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.category-badge {
    width: 10px;
    height: 10px;
    border-radius: 50%;
}

.category-label {
    font-weight: 500;
    color: var(--slate);
    font-size: 0.9rem;
    min-width: 100px;
}

.category-suppliers {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    flex: 1;
}

.category-supplier {
    background: var(--slate-bg);
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.8rem;
    color: var(--slate);
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.2s ease;
}

.category-supplier:hover {
    border-color: var(--orange);
    transform: translateY(-1px);
}

.supplier-highlighted {
    background: var(--orange-light);
    border-color: var(--orange);
    color: var(--orange);
    font-weight: 600;
}

/* Color definitions for suppliers 1-20 */
.color-red { background-color: #FF0000; }
.color-blue { background-color: #0000FF; }
.color-green { background-color: #008000; }
.color-yellow { background-color: #FFFF00; }
.color-orange { background-color: #FFA500; }
.color-purple { background-color: #800080; }
.color-pink { background-color: #FFC0CB; }
.color-brown { background-color: #A52A2A; }
.color-black { background-color: #000000; }
.color-white { background-color: #FFFFFF; border: 1px solid var(--border); }
.color-gray { background-color: #808080; }
.color-cyan { background-color: #00FFFF; }
.color-magenta { background-color: #FF00FF; }
.color-lime { background-color: #00FF00; }
.color-olive { background-color: #808000; }
.color-teal { background-color: #008080; }
.color-navy { background-color: #000080; }
.color-maroon { background-color: #800000; }
.color-silver { background-color: #C0C0C0; }
.color-gold { background-color: #FFD700; }
:root {
    --navy: #0F172A;
    --slate: #334155;
    --slate-light: #64748B;
    --slate-bg: #F1F5F9; /* Updated to Soft Cool Gray */
    --orange: #F97316;
    --orange-light: #FFF7ED;
    --white: #FFFFFF;
    --border: #E2E8F0; /* Light border color */
    --success: #10B981;
    --warning: #F59E0B;
    --danger: #EF4444;
    --info: #3B82F6;
    --card-border: #E2E8F0; /* Card border */
}

* {
    font-family: 'Inter', sans-serif;
}

body {
    background-color: var(--slate-bg); /* Soft Cool Gray background */
    color: var(--slate);
    font-weight: 400;
    min-height: 100vh;
    position: relative;
    overflow-x: hidden;
}

/* VAULTA Loader Animation */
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

/* Navigation */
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

.navbar-brand:hover {
    color: var(--orange) !important;
    transition: color 0.3s ease;
}

.navbar-text {
    color: rgba(255, 255, 255, 0.9) !important;
    font-weight: 500;
    font-size: 0.9rem;
}

/* Buttons - Unified Professional Style */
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

/* Primary Button */
.btn-primary {
    background-color: var(--orange) !important;
    border: 1px solid var(--orange) !important;
    color: var(--white) !important;
    font-weight: 600;
    padding: 0.5rem 1.25rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-primary:hover {
    background-color: #EA580C !important;
    border-color: #EA580C !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
}

.btn-outline-primary {
    border: 1px solid var(--orange) !important;
    color: var(--orange) !important;
    background-color: transparent !important;
}

.btn-outline-primary:hover {
    background-color: var(--orange) !important;
    color: var(--white) !important;
    transform: translateY(-1px);
}

.btn-success {
    background-color: var(--success) !important;
    border: 1px solid var(--success) !important;
    color: var(--white) !important;
}

.btn-success:hover {
    background-color: #0DA271 !important;
    border-color: #0DA271 !important;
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
    transform: translateY(-1px);
}

.btn-secondary {
    background-color: var(--slate) !important;
    border: 1px solid var(--slate) !important;
    color: var(--white) !important;
}

.btn-secondary:hover {
    background-color: #1E293B !important;
    border-color: #1E293B !important;
    transform: translateY(-1px);
}

/* Main Container */
.container {
    padding-top: 2rem;
    padding-bottom: 3rem;
}

/* Cards with LINE BORDERS */
.dashboard-card {
    background-color: var(--white);
    border: 1px solid var(--card-border); /* Line border */
    border-radius: 8px; /* Slightly rounded */
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    overflow: hidden;
}

.dashboard-card:hover {
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transform: translateY(-2px);
    border-color: rgba(249, 115, 22, 0.3); /* Orange tint on hover */
}

/* Stats Cards with borders */
.stats-card {
    background-color: var(--white);
    border: 1px solid var(--card-border); /* Line border */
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

/* Page Header */
.page-header {
    border-bottom: 1px solid var(--border);
    padding-bottom: 1rem;
    margin-bottom: 2rem;
}

.page-header h2 {
    color: var(--navy);
    font-weight: 700;
    margin: 0;
}

.page-header p {
    color: var(--slate-light);
    margin: 0.5rem 0 0 0;
}

/* Table with LINE BORDERS */
.table {
    color: var(--slate);
    margin-bottom: 0;
    border: 1px solid var(--border); /* Table border */
    border-radius: 8px;
    overflow: hidden;
}

.table thead th {
    background-color: var(--slate-bg);
    color: var(--navy);
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--border); /* Thicker border */
    padding: 1rem;
    vertical-align: middle;
}

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
    border-bottom: 1px solid var(--border); /* Row separator */
    transition: all 0.2s ease;
}

.table tbody tr {
    background-color: var(--white);
    transition: all 0.2s ease;
}

.table tbody tr:hover {
    background-color: var(--orange-light);
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: var(--slate-bg);
}

.table-striped tbody tr:nth-of-type(odd):hover {
    background-color: var(--orange-light);
}

/* Badges */
.badge {
    font-weight: 500;
    padding: 0.35rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    border: 1px solid transparent;
}

.badge.bg-secondary {
    background-color: var(--slate) !important;
    color: var(--white);
    border-color: var(--slate);
}

/* Animations */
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

.dashboard-card, .stats-card {
    animation: fadeInUp 0.6s ease-out forwards;
    opacity: 0;
}

.stats-card:nth-child(1) { animation-delay: 0.1s; }
.stats-card:nth-child(2) { animation-delay: 0.2s; }
.stats-card:nth-child(3) { animation-delay: 0.3s; }
.dashboard-card { animation-delay: 0.3s; }

/* Custom Scrollbar */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: var(--slate-bg);
}

::-webkit-scrollbar-thumb {
    background: var(--slate-light);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: var(--orange);
}

/* Loading Overlay */
#loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: var(--slate-bg);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9998;
    transition: opacity 0.3s ease;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 3px solid var(--border);
    border-top-color: var(--orange);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Quick Actions Bar */
.quick-actions {
    position: fixed;
    bottom: 2rem;
    right: 2rem;
    z-index: 100;
}

.quick-action-btn {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background-color: var(--orange);
    color: var(--white);
    border: none;
    box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    opacity: 0;
    visibility: hidden;
}

.quick-action-btn.visible {
    opacity: 1;
    visibility: visible;
}

.quick-action-btn:hover {
    transform: scale(1.1) rotate(90deg);
    box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
}

.quick-action-btn i {
    font-size: 1.2rem;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--slate-light);
    border: 1px solid var(--border);
    border-radius: 8px;
    background-color: var(--white);
}

.empty-state i {
    font-size: 3rem;
    color: var(--border);
    margin-bottom: 1rem;
}

.empty-state h4 {
    color: var(--slate);
    margin-bottom: 0.5rem;
}

/* Supplier Specific Styles */
.supplier-info-card {
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 1rem;
    background-color: var(--white);
    margin-bottom: 0.5rem;
}

.supplier-info-card:hover {
    border-color: var(--orange);
    background-color: var(--orange-light);
}

.supplier-contact {
    font-size: 0.9rem;
    color: var(--slate-light);
}

.supplier-address {
    font-size: 0.85rem;
    color: var(--slate-light);
    font-style: italic;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 0.5rem;
}

/* Mobile Responsiveness */
@media (max-width: 768px) {
    .navbar .d-flex {
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .btn-nav {
        font-size: 0.8rem;
        padding: 0.4rem 0.75rem;
    }
    
    .stats-card h4 {
        font-size: 1.5rem;
    }
    
    .page-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .action-buttons {
        width: 100%;
        justify-content: center;
    }
    
    .table {
        font-size: 0.9rem;
    }
}

/* Contact Icons */
.contact-icon {
    color: var(--slate-light);
    width: 20px;
    text-align: center;
}

/* Ensure Bootstrap doesn't override borders */
.table-light {
    background: var(--slate-bg) !important;
    color: var(--navy) !important;
}

.table-striped > tbody > tr:nth-of-type(odd) > * {
    background: var(--slate-bg) !important;
    border-color: var(--border) !important;
}

/* Logout button specific */
.btn-outline-light {
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
    color: rgba(255, 255, 255, 0.9) !important;
    background-color: transparent !important;
}

.btn-outline-light:hover {
    border-color: var(--orange) !important;
    background-color: rgba(249, 115, 22, 0.1) !important;
    color: var(--white) !important;
    transform: translateY(-1px);
}

/* ID Badge */
.id-badge {
    background-color: var(--slate-bg);
    color: var(--slate);
    border: 1px solid var(--border);
    border-radius: 4px;
    padding: 0.25rem 0.5rem;
    font-family: 'SF Mono', monospace;
    font-size: 0.85rem;
}
</style>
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
            <a class="btn btn-nav me-2" href="emp_perf.php"><i class="fas fa-trophy me-1"></i>Performance</a>
            <a class="btn btn-nav me-2 active" href="suppliers.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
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
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
                <div class="mb-3 mb-md-0">
                    <h2 class="mb-2"><i class="fas fa-truck text-primary me-2"></i>Gestion des Fournisseurs</h2>
                    <p class="text-muted mb-0"><?= $stats['total_suppliers'] ?> fournisseurs enregistrés</p>
                </div>
                
                <div class="action-buttons">
                    <a class="btn btn-success" href="supplier_form.php">
                        <i class="fas fa-plus me-2"></i>Nouveau fournisseur
                    </a>
                    <a class="btn btn-secondary" href="dashboard.php">
                        <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stats-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><?= $stats['total_suppliers'] ?></h4>
                        <p class="mb-0">Fournisseurs Total</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><?= $stats['unique_locations'] ?></h4>
                        <p class="mb-0">Localisations Uniques</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <?php 
                        $domains = $stats['email_domains'] ? explode(',', $stats['email_domains']) : [];
                        $unique_domains = count(array_unique($domains));
                        ?>
                        <h4 class="mb-0"><?= $unique_domains ?></h4>
                        <p class="mb-0">Domaines Email</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="dashboard-card">
        <div class="p-4">
            <?php if (empty($suppliers)): ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <i class="fas fa-truck"></i>
                    <h4>Aucun fournisseur trouvé</h4>
                    <p class="mb-4">Commencez par ajouter votre premier fournisseur.</p>
                    <a class="btn btn-primary" href="supplier_form.php">
                        <i class="fas fa-plus me-2"></i>Ajouter un fournisseur
                    </a>
                </div>
            <?php else: ?>
            
            <!-- Suppliers Table with LINE BORDER -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                    <tr>
                        <th width="80">ID</th>
                        <th>Nom</th>
                        <th>Contact</th>
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>Adresse</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($suppliers as $s): ?>
                    <tr>
                        <td>
                            <span class="id-badge">#<?= $s['id'] ?></span>
                        </td>
                        <td>
                            <div class="fw-medium"><?= htmlspecialchars($s['name']) ?></div>
                        </td>
                        <td>
                            <div class="supplier-contact">
                                <i class="fas fa-user contact-icon me-2"></i>
                                <?= htmlspecialchars($s['contact_name']) ?>
                            </div>
                        </td>
                        <td>
                            <div class="supplier-contact">
                                <i class="fas fa-phone contact-icon me-2"></i>
                                <?= htmlspecialchars($s['phone']) ?>
                            </div>
                        </td>
                        <td>
                            <div class="supplier-contact">
                                <i class="fas fa-envelope contact-icon me-2"></i>
                                <?= htmlspecialchars($s['email']) ?>
                            </div>
                        </td>
                        <td>
                            <div class="supplier-address">
                                <i class="fas fa-map-marker-alt contact-icon me-2"></i>
                                <?= htmlspecialchars($s['address']) ?>
                            </div>
                        </td>
                        <td class="text-end">
                            <div class="action-buttons">
                                <a class="btn btn-outline-primary btn-sm" href="supplier_form.php?id=<?= $s['id'] ?>" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a class="btn btn-outline-danger btn-sm" href="supplier_delete.php?id=<?= $s['id'] ?>" 
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce fournisseur ?')" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Table Summary -->
            <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
                <div class="text-muted">
                    <small>
                        <i class="fas fa-info-circle me-1"></i>
                        Affichage de <?= count($suppliers) ?> fournisseur<?= count($suppliers) > 1 ? 's' : '' ?>
                    </small>
                </div>
                <div class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="supplier_form.php">
                        <i class="fas fa-plus me-1"></i>Ajouter un autre fournisseur
                    </a>
                </div>
            </div>
            
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- ===== SINGLE COMPARATIVE RADAR GRAPH ===== -->
<div class="comparison-radar-section">
    <div class="radar-controls">
        <div class="radar-title">
            <h4><i class="fas fa-chart-radar text-primary me-2"></i>Comparaison des Fournisseurs</h4>
            <p class="text-muted mb-0 small">Cliquez sur un fournisseur dans le tableau ou la légende pour le mettre en évidence</p>
        </div>
        <div class="radar-actions">
            <button class="btn-radar-action" id="showAllSuppliers">
                <i class="fas fa-layer-group"></i>Tout afficher
            </button>
            <button class="btn-radar-action" id="showBestOnly">
                <i class="fas fa-crown"></i>Meilleur uniquement
            </button>
            <button class="btn-radar-action" id="exportRadar">
                <i class="fas fa-download"></i>Exporter
            </button>
        </div>
    </div>

    <div class="comparison-radar-container">
        <canvas id="supplierComparisonRadar"></canvas>
        <div id="radarTooltip" class="radar-tooltip"></div>
    </div>

    <div class="radar-legend-comparison" id="radarLegend">
        <!-- Legend will be populated by JavaScript -->
    </div>

    <!-- Performance Summary -->
    <div class="performance-summary">
        <h6 class="mb-3"><i class="fas fa-trophy me-2"></i>Performances par Catégorie</h6>
        <div id="performanceCategories">
            <!-- Categories will be populated by JavaScript -->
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
    // Add click event to table rows for radar highlighting
document.querySelectorAll('tbody tr').forEach(row => {
    row.style.cursor = 'pointer';
    row.addEventListener('click', function() {
        const supplierId = parseInt(this.querySelector('td:first-child .id-badge')?.textContent.replace('#', ''));
        if (supplierId) {
            // This will be handled by the new radar code
        }
    });
});
    // Add confirmation for delete actions
    const deleteButtons = document.querySelectorAll('a[href*="supplier_delete"]');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Cette action est irréversible. Voulez-vous vraiment supprimer ce fournisseur ?')) {
                e.preventDefault();
            }
        });
    });
    
    // Update page title
    document.title = `Fournisseurs (${tableRows.length}) | VAULTA`;
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + N for new supplier
        if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
            e.preventDefault();
            window.location.href = 'supplier_form.php';
        }
        // Esc to go back to dashboard
        if (e.key === 'Escape') {
            window.location.href = 'dashboard.php';
        }
    });
    
    // Show keyboard shortcut hint
    setTimeout(() => {
        console.log('💡 Astuce : Utilisez Ctrl+N pour ajouter un nouveau fournisseur, ou Échap pour retourner au tableau de bord.');
    }, 2000);
});
// ===== SUPPLIER COMPARISON RADAR =====
const supplierColors = [
    'color-red', 'color-blue', 'color-green', 'color-yellow',
    'color-orange', 'color-purple', 'color-pink', 'color-brown',
    'color-black', 'color-white', 'color-gray', 'color-cyan',
    'color-magenta', 'color-lime', 'color-olive', 'color-teal',
    'color-navy', 'color-maroon', 'color-silver', 'color-gold'
];

// Calculate overall scores and find best supplier
let bestSupplierId = null;
let bestSupplierScore = 0;
const suppliersWithScores = <?= json_encode(array_values($suppliers)) ?>;

suppliersWithScores.forEach((supplier, index) => {
    // CONVERTIR EN NOMBRES avec parseFloat()
    const q = parseFloat(supplier.quality_score) || 5.0;
    const d = parseFloat(supplier.delivery_score) || 5.0;
    const p = parseFloat(supplier.price_score) || 5.0;
    const r = parseFloat(supplier.reliability_score) || 5.0;
    
    const overall = (q + d + p + r) / 4;
    
    supplier.quality_score = q;
    supplier.delivery_score = d;
    supplier.price_score = p;
    supplier.reliability_score = r;
    supplier.overall_score = overall;
    supplier.colorClass = supplierColors[index % supplierColors.length];
    
    if (overall > bestSupplierScore) {
        bestSupplierScore = overall;
        bestSupplierId = supplier.id;
    }
});
let radarChart = null;
let highlightedSupplierId = null;

function initializeComparisonRadar() {
    const ctx = document.getElementById('supplierComparisonRadar');
    if (!ctx || suppliersWithScores.length === 0) return;

    const datasets = suppliersWithScores.map((supplier, index) => ({
        label: supplier.name,
       data: [
    parseFloat(supplier.quality_score),
    parseFloat(supplier.delivery_score),
    parseFloat(supplier.price_score),
    parseFloat(supplier.reliability_score)
],
        backgroundColor: `rgba(${getColorValues(supplier.colorClass)}, 0.1)`,
        borderColor: `rgba(${getColorValues(supplier.colorClass)}, 0.8)`,
        borderWidth: supplier.id === bestSupplierId ? 3 : 1.5,
        pointBackgroundColor: `rgba(${getColorValues(supplier.colorClass)}, 1)`,
        pointBorderColor: '#fff',
        pointBorderWidth: supplier.id === bestSupplierId ? 3 : 1,
        pointRadius: supplier.id === bestSupplierId ? 6 : 4,
        pointHoverRadius: 8,
        fill: true,
        tension: 0.1
    }));

    radarChart = new Chart(ctx, {
        type: 'radar',
        data: {
            labels: ['Qualité', 'Livraison', 'Prix', 'Fiabilité'],
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    beginAtZero: true,
                    max: 10,
                    ticks: {
                        display: false // No numbers on grid
                    },
                    grid: {
                        color: 'rgba(226, 232, 240, 0.3)',
                        circular: true
                    },
                    angleLines: {
                        color: 'rgba(226, 232, 240, 0.3)'
                    },
                    pointLabels: {
                        color: 'var(--slate)',
                        font: {
                            family: 'Inter',
                            size: 12,
                            weight: '600'
                        },
                        padding: 15
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    enabled: false, // We'll use custom tooltip
                    external: function(context) {
                        // Custom tooltip implementation
                        updateRadarTooltip(context);
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'nearest'
            },
            onHover: function(event, elements) {
                const canvas = event.native.target;
                if (elements.length > 0) {
                    const index = elements[0].datasetIndex;
                    const supplier = suppliersWithScores[index];
                    highlightTableRow(supplier.id);
                    canvas.style.cursor = 'pointer';
                } else {
                    resetTableHighlight();
                    canvas.style.cursor = 'default';
                }
            }
        }
    });

    // Initialize legend
    updateRadarLegend();
    
    // Initialize performance categories
    updatePerformanceCategories();
    
    // Add click event to radar
    ctx.onclick = function(event) {
        const points = radarChart.getElementsAtEventForMode(event, 'nearest', { intersect: true }, true);
        if (points.length > 0) {
            const index = points[0].datasetIndex;
            const supplier = suppliersWithScores[index];
            toggleSupplierHighlight(supplier.id);
        }
    };
}

function getColorValues(colorClass) {
    const colorMap = {
        'color-red': '255, 0, 0',
        'color-blue': '0, 0, 255',
        'color-green': '0, 128, 0',
        'color-yellow': '255, 255, 0',
        'color-orange': '255, 165, 0',
        'color-purple': '128, 0, 128',
        'color-pink': '255, 192, 203',
        'color-brown': '165, 42, 42',
        'color-black': '0, 0, 0',
        'color-white': '255, 255, 255',
        'color-gray': '128, 128, 128',
        'color-cyan': '0, 255, 255',
        'color-magenta': '255, 0, 255',
        'color-lime': '0, 255, 0',
        'color-olive': '128, 128, 0',
        'color-teal': '0, 128, 128',
        'color-navy': '0, 0, 128',
        'color-maroon': '128, 0, 0',
        'color-silver': '192, 192, 192',
        'color-gold': '255, 215, 0'
    };
    return colorMap[colorClass] || '100, 100, 100';
}

function updateRadarLegend() {
    const legendContainer = document.getElementById('radarLegend');
    if (!legendContainer) return;

    legendContainer.innerHTML = '';
    
    suppliersWithScores.forEach((supplier, index) => {
        const legendItem = document.createElement('div');
        legendItem.className = `legend-item-comparison ${highlightedSupplierId === supplier.id ? 'active' : ''}`;
        legendItem.dataset.supplierId = supplier.id;
        
        const isBest = supplier.id === bestSupplierId;
        
        legendItem.innerHTML = `
            <div class="legend-color-comparison ${supplier.colorClass}"></div>
            <div class="legend-info">
                <div class="legend-name">${supplier.name}</div>
                <div class="legend-score">Score: ${supplier.overall_score.toFixed(1)}/10</div>
            </div>
            ${isBest ? '<div class="best-supplier-badge">★</div>' : ''}
        `;
        
        legendItem.addEventListener('click', () => toggleSupplierHighlight(supplier.id));
        legendContainer.appendChild(legendItem);
    });
}

function updatePerformanceCategories() {
    const categoriesContainer = document.getElementById('performanceCategories');
    if (!categoriesContainer) return;

    const categories = [
        { label: 'Meilleure Qualité', key: 'quality_score', icon: 'fa-star' },
        { label: 'Livraison Rapide', key: 'delivery_score', icon: 'fa-truck-fast' },
        { label: 'Prix Compétitif', key: 'price_score', icon: 'fa-tag' },
        { label: 'Très Fiable', key: 'reliability_score', icon: 'fa-shield-alt' }
    ];

    categoriesContainer.innerHTML = '';
    
    categories.forEach(category => {
        // Find top 3 suppliers for this category
        const topSuppliers = [...suppliersWithScores]
            .sort((a, b) => b[category.key] - a[category.key])
            .slice(0, 3);
        
        const categoryDiv = document.createElement('div');
        categoryDiv.className = 'performance-category';
        
        categoryDiv.innerHTML = `
            <div class="category-badge ${topSuppliers[0]?.colorClass || ''}"></div>
            <div class="category-label">
                <i class="fas ${category.icon} me-1"></i>${category.label}
            </div>
            <div class="category-suppliers">
                ${topSuppliers.map(supplier => `
                    <span class="category-supplier ${highlightedSupplierId === supplier.id ? 'supplier-highlighted' : ''}" 
                          data-supplier-id="${supplier.id}">
                        ${supplier.name} (${supplier[category.key].toFixed(1)})
                    </span>
                `).join('')}
            </div>
        `;
        
        categoriesContainer.appendChild(categoryDiv);
    });

    // Add event listeners to category suppliers
    document.querySelectorAll('.category-supplier').forEach(item => {
        item.addEventListener('click', function() {
            const supplierId = parseInt(this.dataset.supplierId);
            toggleSupplierHighlight(supplierId);
        });
    });
}

function toggleSupplierHighlight(supplierId) {
    if (highlightedSupplierId === supplierId) {
        highlightedSupplierId = null;
    } else {
        highlightedSupplierId = supplierId;
    }
    
    updateRadarHighlight();
    updateRadarLegend();
    updatePerformanceCategories();
    highlightTableRow(highlightedSupplierId);
}

function updateRadarHighlight() {
    if (!radarChart) return;
    
    radarChart.data.datasets.forEach((dataset, index) => {
        const supplier = suppliersWithScores[index];
        const isHighlighted = supplier.id === highlightedSupplierId;
        const isBest = supplier.id === bestSupplierId;
        
        dataset.borderWidth = isBest ? 3 : (isHighlighted ? 3 : 1.5);
        dataset.borderColor = `rgba(${getColorValues(supplier.colorClass)}, ${isHighlighted ? '1' : '0.8'})`;
        dataset.backgroundColor = `rgba(${getColorValues(supplier.colorClass)}, ${isHighlighted ? '0.3' : '0.1'})`;
        dataset.pointRadius = isBest ? 6 : (isHighlighted ? 8 : 4);
    });
    
    radarChart.update();
}

function updateRadarTooltip(context) {
    const tooltip = document.getElementById('radarTooltip');
    if (!tooltip) return;

    if (context.tooltip.opacity === 0) {
        tooltip.style.opacity = '0';
        return;
    }

    const dataIndex = context.tooltip.dataPoints[0].datasetIndex;
    const pointIndex = context.tooltip.dataPoints[0].dataIndex;
    const supplier = suppliersWithScores[dataIndex];
    const labels = ['Qualité', 'Livraison', 'Prix', 'Fiabilité'];
    
    tooltip.innerHTML = `
        <div class="fw-bold">${supplier.name}</div>
        <div class="small">${labels[pointIndex]}: ${supplier[['quality_score','delivery_score','price_score','reliability_score'][pointIndex]].toFixed(1)}/10</div>
        <div class="small mt-1">Score global: ${supplier.overall_score.toFixed(1)}/10</div>
    `;
    
    tooltip.style.opacity = '1';
    tooltip.style.left = context.tooltip.caretX + 'px';
    tooltip.style.top = context.tooltip.caretY - 100 + 'px';
}

function highlightTableRow(supplierId) {
    document.querySelectorAll('tbody tr').forEach(row => {
        const rowSupplierId = parseInt(row.querySelector('td:first-child .id-badge')?.textContent.replace('#', ''));
        if (rowSupplierId === supplierId) {
            row.style.backgroundColor = 'var(--orange-light)';
            row.style.borderLeft = '4px solid var(--orange)';
        } else {
            row.style.backgroundColor = '';
            row.style.borderLeft = '';
        }
    });
}

function resetTableHighlight() {
    document.querySelectorAll('tbody tr').forEach(row => {
        if (highlightedSupplierId) {
            const rowSupplierId = parseInt(row.querySelector('td:first-child .id-badge')?.textContent.replace('#', ''));
            if (rowSupplierId !== highlightedSupplierId) {
                row.style.backgroundColor = '';
                row.style.borderLeft = '';
            }
        } else {
            row.style.backgroundColor = '';
            row.style.borderLeft = '';
        }
    });
}

// Add event listeners to table rows
document.querySelectorAll('tbody tr').forEach(row => {
    row.addEventListener('click', function() {
        const supplierId = parseInt(this.querySelector('td:first-child .id-badge')?.textContent.replace('#', ''));
        if (supplierId) {
            toggleSupplierHighlight(supplierId);
        }
    });
});

// Control buttons
document.getElementById('showAllSuppliers')?.addEventListener('click', () => {
    highlightedSupplierId = null;
    updateRadarHighlight();
    updateRadarLegend();
    updatePerformanceCategories();
    resetTableHighlight();
});

document.getElementById('showBestOnly')?.addEventListener('click', () => {
    toggleSupplierHighlight(bestSupplierId);
});

document.getElementById('exportRadar')?.addEventListener('click', () => {
    if (!radarChart) return;
    
    const link = document.createElement('a');
    link.download = `vaulta-fournisseurs-${new Date().toISOString().split('T')[0]}.png`;
    link.href = radarChart.toBase64Image();
    link.click();
});

// Initialize radar when page loads
document.addEventListener('DOMContentLoaded', function() {
    // ... your existing code ...
    
    // Initialize radar charts
    setTimeout(() => {
        if (suppliersWithScores.length > 0) {
            initializeComparisonRadar();
        }
    }, 1000);
});
</script>
</body>
</html>