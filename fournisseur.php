<?php
session_start();
require "db.php";

// Redirection si non loggé
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Traitement du formulaire d'achat
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_purchase'])) {
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        $unit_price = $_POST['unit_price'];
        $supplier_name = $_POST['supplier_name'];
        $supplier_contact = $_POST['supplier_contact'];
        $total = $quantity * $unit_price;
        
        // Ajouter au stock
        $update_sql = "UPDATE products SET quantity = quantity + ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ii", $quantity, $product_id);
        
        if ($stmt->execute()) {
            // Enregistrer l'achat dans l'historique
            $purchase_sql = "INSERT INTO supplier_purchases (product_id, quantity, unit_price, total, supplier_name, supplier_contact, purchase_date) VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $pstmt = $conn->prepare($purchase_sql);
            $pstmt->bind_param("iiddss", $product_id, $quantity, $unit_price, $total, $supplier_name, $supplier_contact);
            $pstmt->execute();
            
            $success_message = "Achat enregistré avec succès! Stock mis à jour.";
        } else {
            $error_message = "Erreur lors de la mise à jour du stock.";
        }
    }
}

// Récupérer les produits
$products = fetchAll($conn, "SELECT id, sku, name, quantity, unit_price, reorder_point FROM products ORDER BY name");

// Récupérer les produits à réapprovisionner (stock critique)
$low_stock_products = fetchAll($conn, "SELECT * FROM products WHERE quantity <= reorder_point ORDER BY quantity ASC");

// Récupérer l'historique des achats récents
$recent_purchases = fetchAll($conn, "
    SELECT sp.*, p.name as product_name, p.sku 
    FROM supplier_purchases sp 
    JOIN products p ON sp.product_id = p.id 
    ORDER BY sp.purchase_date DESC 
    LIMIT 10
");

// Calculer les statistiques
$total_purchases = fetchAll($conn, "SELECT COUNT(*) as count, SUM(total) as total FROM supplier_purchases")[0];
$monthly_purchases = fetchAll($conn, "
    SELECT MONTH(purchase_date) as month, SUM(total) as total 
    FROM supplier_purchases 
    WHERE YEAR(purchase_date) = YEAR(CURDATE()) 
    GROUP BY MONTH(purchase_date) 
    ORDER BY month
");

// Récupérer les fournisseurs fréquents
$top_suppliers = fetchAll($conn, "
    SELECT supplier_name, COUNT(*) as purchase_count, SUM(total) as total_spent 
    FROM supplier_purchases 
    GROUP BY supplier_name 
    ORDER BY total_spent DESC 
    LIMIT 5
");
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Achat Fournisseurs | VAULTA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --navy: #0F172A;
    --slate: #334155;
    --slate-light: #64748B;
    --slate-bg: #F1F5F9;
    --orange: #F97316;
    --orange-light: #FFF7ED;
    --white: #FFFFFF;
    --border: #E2E8F0;
    --success: #10B981;
    --warning: #F59E0B;
    --danger: #EF4444;
    --info: #3B82F6;
    --card-border: #E2E8F0;
    --client-primary: #8B5CF6;
    --purchase-primary: #0EA5E9;
}

* {
    font-family: 'Inter', sans-serif;
}

body {
    background-color: var(--slate-bg);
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
    background: linear-gradient(90deg, transparent, var(--purchase-primary), transparent);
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
    color: var(--purchase-primary) !important;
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
    background-color: var(--purchase-primary) !important;
    border: 1px solid var(--purchase-primary) !important;
    color: var(--white) !important;
    font-weight: 600;
    padding: 0.5rem 1.25rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-primary:hover {
    background-color: #0284C7 !important;
    border-color: #0284C7 !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
}

.btn-outline-primary {
    border: 1px solid var(--purchase-primary) !important;
    color: var(--purchase-primary) !important;
    background-color: transparent !important;
}

.btn-outline-primary:hover {
    background-color: var(--purchase-primary) !important;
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

.btn-warning {
    background-color: var(--warning) !important;
    border: 1px solid var(--warning) !important;
    color: var(--white) !important;
}

.btn-warning:hover {
    background-color: #D97706 !important;
    border-color: #D97706 !important;
    transform: translateY(-1px);
}

.btn-info {
    background-color: var(--info) !important;
    border: 1px solid var(--info) !important;
    color: var(--white) !important;
}

.btn-info:hover {
    background-color: #2563EB !important;
    border-color: #2563EB !important;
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
    border: 1px solid var(--card-border);
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    overflow: hidden;
}

.dashboard-card:hover {
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transform: translateY(-2px);
    border-color: rgba(14, 165, 233, 0.3);
}

/* Stats Cards with borders */
.stats-card {
    background-color: var(--white);
    border: 1px solid var(--card-border);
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
    background-color: var(--purchase-primary);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
    border-color: rgba(14, 165, 233, 0.3);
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
    color: var(--purchase-primary);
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
    border: 1px solid var(--border);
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
    background-color: rgba(14, 165, 233, 0.05);
    transform: translateX(4px);
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: var(--slate-bg);
}

.table-striped tbody tr:nth-of-type(odd):hover {
    background-color: rgba(14, 165, 233, 0.05);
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
.stats-card:nth-child(4) { animation-delay: 0.4s; }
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
    background: var(--purchase-primary);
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
    border-top-color: var(--purchase-primary);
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
    background-color: var(--purchase-primary);
    color: var(--white);
    border: none;
    box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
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
    box-shadow: 0 6px 20px rgba(14, 165, 233, 0.4);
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

/* Stock Alert Styles */
.stock-warning {
    background-color: #FEF3C7;
    border-left: 4px solid var(--warning);
    border-radius: 6px;
    transition: all 0.3s ease;
}

.stock-warning:hover {
    background-color: #FDE68A;
    transform: translateX(4px);
}

.stock-critical {
    background-color: #FEE2E2;
    border-left: 4px solid var(--danger);
    border-radius: 6px;
    transition: all 0.3s ease;
}

.stock-critical:hover {
    background-color: #FECACA;
    transform: translateX(4px);
}

/* Supplier Cards */
.supplier-card {
    border-left: 4px solid var(--warning);
    border-radius: 6px;
    transition: all 0.3s ease;
}

.supplier-card:hover {
    background-color: rgba(245, 158, 11, 0.05);
    transform: translateX(4px);
}

/* Purchase History Cards */
.purchase-history-card {
    border-left: 4px solid var(--info);
    border-radius: 6px;
    transition: all 0.3s ease;
}

.purchase-history-card:hover {
    background-color: rgba(59, 130, 246, 0.05);
    transform: translateX(4px);
}

/* Form Styles */
.form-control:focus {
    border-color: var(--purchase-primary);
    box-shadow: 0 0 0 0.25rem rgba(14, 165, 233, 0.25);
}

.form-label {
    color: var(--slate);
    font-weight: 500;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

/* Badge Styles */
.badge {
    font-weight: 500;
    padding: 0.4rem 0.8rem;
    border-radius: 4px;
}

.badge.bg-primary {
    background-color: var(--purchase-primary) !important;
}

.badge.bg-success {
    background-color: var(--success) !important;
}

.badge.bg-warning {
    background-color: var(--warning) !important;
}

.badge.bg-info {
    background-color: var(--info) !important;
}

/* Progress Bar */
.progress {
    height: 5px;
    background-color: var(--slate-bg);
    border-radius: 2px;
    overflow: hidden;
}

.progress-bar {
    background-color: var(--danger);
    border-radius: 2px;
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

/* Logout button specific */
.btn-outline-light {
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
    color: rgba(255, 255, 255, 0.9) !important;
    background-color: transparent !important;
}

.btn-outline-light:hover {
    border-color: var(--purchase-primary) !important;
    background-color: rgba(14, 165, 233, 0.1) !important;
    color: var(--white) !important;
    transform: translateY(-1px);
}

/* Quick Actions Buttons */
.quick-action-buttons .btn {
    border-radius: 6px;
    padding: 0.5rem 1rem;
    font-weight: 500;
    font-size: 0.85rem;
    transition: all 0.2s ease;
}

.quick-action-buttons .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
            <a class="btn btn-nav me-2 active" href="purchase_supplier.php"><i class="fas fa-truck-loading me-1"></i>Achats Fournisseurs</a>
            <a class="btn btn-nav me-2" href="suppliers.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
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

<!-- Messages d'alerte -->
<?php if (isset($success_message)): ?>
<div class="alert alert-success alert-dismissible fade show dashboard-card" role="alert">
    <div class="d-flex align-items-center">
        <i class="fas fa-check-circle me-2 text-success"></i>
        <span><?=$success_message?></span>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger alert-dismissible fade show dashboard-card" role="alert">
    <div class="d-flex align-items-center">
        <i class="fas fa-exclamation-circle me-2 text-danger"></i>
        <span><?=$error_message?></span>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Header Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="dashboard-card p-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="h3 mb-2"><i class="fas fa-truck-loading text-primary me-2"></i>Achats Fournisseurs</h1>
                    <p class="text-muted mb-0">Gestion des approvisionnements et réapprovisionnement de stock</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="d-flex flex-wrap gap-2 justify-content-end">
                        <span class="badge bg-primary"><?=count($low_stock_products)?> Produits à réapprovisionner</span>
                        <span class="badge bg-success"><?=$total_purchases['count']?> Achats total</span>
                        <span class="badge bg-warning"><?=count($top_suppliers)?> Fournisseurs actifs</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="dashboard-card p-3">
            <div class="d-flex flex-wrap gap-2 quick-action-buttons">
                <a href="#purchaseForm" class="btn btn-primary">
                    <i class="fas fa-cart-plus me-1"></i>Nouvel Achat
                </a>
                <a href="suppliers.php" class="btn btn-warning">
                    <i class="fas fa-users me-1"></i>Gérer Fournisseurs
                </a>
                <button class="btn btn-info" data-bs-toggle="collapse" data-bs-target="#historySection">
                    <i class="fas fa-history me-1"></i>Voir Historique
                </button>
                <button class="btn btn-success" onclick="generatePurchaseOrder()">
                    <i class="fas fa-file-pdf me-1"></i>Générer Bon de Commande
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- Formulaire d'Achat -->
    <div class="col-lg-6">
        <div class="dashboard-card p-4" id="purchaseForm">
            <h5 class="card-title mb-4"><i class="fas fa-cart-plus text-primary me-2"></i>Nouvel Achat Fournisseur</h5>
            
            <form method="POST" action="" id="purchaseForm">
                <div class="row g-3">
                    <!-- Information Fournisseur -->
                    <div class="col-12">
                        <h6 class="border-bottom pb-2"><i class="fas fa-truck me-2"></i>Information Fournisseur</h6>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Nom du Fournisseur *</label>
                        <input type="text" class="form-control" name="supplier_name" required 
                               placeholder="Ex: TechCorp, ElectroDist..." list="supplierSuggestions">
                        <datalist id="supplierSuggestions">
                            <?php foreach($top_suppliers as $supplier): ?>
                            <option value="<?=htmlspecialchars($supplier['supplier_name'])?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Contact</label>
                        <input type="text" class="form-control" name="supplier_contact" 
                               placeholder="Email ou téléphone">
                    </div>
                    
                    <!-- Sélection Produit -->
                    <div class="col-12 mt-3">
                        <h6 class="border-bottom pb-2"><i class="fas fa-cube me-2"></i>Sélection du Produit</h6>
                    </div>
                    
                    <div class="col-12">
                        <label class="form-label">Produit *</label>
                        <select class="form-control" name="product_id" id="productSelect" required onchange="updateProductInfo()">
                            <option value="">Sélectionner un produit...</option>
                            <?php foreach($products as $product): ?>
                            <option value="<?=$product['id']?>" 
                                    data-price="<?=$product['unit_price']?>"
                                    data-stock="<?=$product['quantity']?>"
                                    data-sku="<?=htmlspecialchars($product['sku'])?>">
                                <?=htmlspecialchars($product['name'])?> (SKU: <?=htmlspecialchars($product['sku'])?>)
                                <?php if($product['quantity'] <= $product['reorder_point']): ?>
                                    - ⚠️ Stock critique!
                                <?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Quantité *</label>
                        <input type="number" class="form-control" name="quantity" id="quantity" required min="1" value="1" oninput="calculateTotal()">
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Prix Unitaire (MAD) *</label>
                        <input type="number" class="form-control" name="unit_price" id="unit_price" required step="0.01" min="0" oninput="calculateTotal()">
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Total (MAD)</label>
                        <input type="text" class="form-control bg-light" id="totalPrice" readonly value="0.00">
                    </div>
                    
                    <!-- Information produit sélectionné -->
                    <div class="col-12">
                        <div class="alert alert-light mt-2 dashboard-card" id="productInfo" style="display: none;">
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted">Stock actuel: <span id="currentStock" class="fw-bold">0</span></small>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted">Référence: <span id="productSku" class="fw-bold">-</span></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Bouton Soumission -->
                    <div class="col-12 mt-4">
                        <div class="d-grid">
                            <button type="submit" name="add_purchase" class="btn btn-primary btn-lg">
                                <i class="fas fa-check-circle me-2"></i>Enregistrer l'Achat et Ajouter au Stock
                            </button>
                        </div>
                        <p class="text-muted text-center mt-2 small">
                            <i class="fas fa-info-circle me-1"></i>Le stock sera automatiquement mis à jour après validation
                        </p>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Liste des Produits à Réapprovisionner -->
    <div class="col-lg-6">
        <div class="dashboard-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="card-title mb-0"><i class="fas fa-exclamation-triangle text-warning me-2"></i>Produits à Réapprovisionner</h5>
                <span class="badge bg-warning"><?=count($low_stock_products)?> produits</span>
            </div>
            
            <div style="max-height: 400px; overflow-y: auto;">
                <div class="list-group">
                    <?php if (empty($low_stock_products)): ?>
                    <div class="alert alert-success dashboard-card">
                        <i class="fas fa-check-circle me-2"></i>Tous les produits ont un stock suffisant!
                    </div>
                    <?php else: ?>
                        <?php foreach($low_stock_products as $product): 
                            $stock_percent = ($product['quantity'] / $product['reorder_point']) * 100;
                            $alert_class = $product['quantity'] == 0 ? 'stock-critical' : 'stock-warning';
                        ?>
                        <div class="list-group-item <?=$alert_class?> mb-2">
                            <div class="d-flex w-100 justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?=htmlspecialchars($product['name'])?></h6>
                                    <small class="text-muted">SKU: <?=htmlspecialchars($product['sku'])?></small>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-danger">Stock: <?=$product['quantity']?> / <?=$product['reorder_point']?></div>
                                    <button class="btn btn-sm btn-primary mt-1" onclick="quickPurchase(<?=$product['id']?>, '<?=htmlspecialchars($product['name'])?>', <?=$product['unit_price']?>)">
                                        <i class="fas fa-cart-plus me-1"></i>Acheter
                                    </button>
                                </div>
                            </div>
                            <div class="mt-2">
                                <div class="progress">
                                    <div class="progress-bar" role="progressbar" 
                                         style="width: <?=min($stock_percent, 100)?>%"></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Fournisseurs Fréquents -->
        <div class="dashboard-card p-4 mt-4">
            <h5 class="card-title mb-4"><i class="fas fa-truck text-warning me-2"></i>Fournisseurs Fréquents</h5>
            
            <div class="list-group">
                <?php foreach($top_suppliers as $supplier): ?>
                <div class="list-group-item supplier-card mb-2">
                    <div class="d-flex w-100 justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1"><?=htmlspecialchars($supplier['supplier_name'])?></h6>
                            <small class="text-muted"><?=$supplier['purchase_count']?> achats</small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-success"><?=number_format($supplier['total_spent'], 0, ',', ' ')?> MAD</div>
                            <button class="btn btn-sm btn-outline-warning mt-1" onclick="selectSupplier('<?=htmlspecialchars($supplier['supplier_name'])?>')">
                                <i class="fas fa-check me-1"></i>Sélectionner
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Historique des Achats Récent -->
    <div class="col-12">
        <div class="dashboard-card p-4 collapse show" id="historySection">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="card-title mb-0"><i class="fas fa-history text-info me-2"></i>Historique des Achats Récents</h5>
                <span class="badge bg-info">Derniers 10 achats</span>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Produit</th>
                            <th>Fournisseur</th>
                            <th>Quantité</th>
                            <th>Prix Unitaire</th>
                            <th>Total</th>
                            <th>Contact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_purchases)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                <i class="fas fa-info-circle me-2"></i>Aucun achat enregistré
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach($recent_purchases as $purchase): ?>
                            <tr class="purchase-history-card">
                                <td><?=date('d/m/Y H:i', strtotime($purchase['purchase_date']))?></td>
                                <td>
                                    <?=htmlspecialchars($purchase['product_name'])?>
                                    <br><small class="text-muted">SKU: <?=htmlspecialchars($purchase['sku'])?></small>
                                </td>
                                <td><?=htmlspecialchars($purchase['supplier_name'])?></td>
                                <td class="fw-bold"><?=$purchase['quantity']?></td>
                                <td><?=number_format($purchase['unit_price'], 2, ',', ' ')?> MAD</td>
                                <td class="text-success fw-bold"><?=number_format($purchase['total'], 2, ',', ' ')?> MAD</td>
                                <td>
                                    <?php if($purchase['supplier_contact']): ?>
                                        <small><?=htmlspecialchars($purchase['supplier_contact'])?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Statistiques des Achats -->
    <div class="col-12">
        <div class="dashboard-card p-4">
            <h5 class="card-title mb-4"><i class="fas fa-chart-line text-success me-2"></i>Statistiques des Achats</h5>
            
            <div class="row">
                <div class="col-md-3">
                    <div class="stats-card p-3 text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h4 class="mb-0"><?=$total_purchases['count']?></h4>
                        <p class="mb-0">Achats Total</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stats-card p-3 text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h4 class="mb-0"><?=number_format($total_purchases['total'] ?? 0, 0, ',', ' ')?> MAD</h4>
                        <p class="mb-0">Montant Total</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stats-card p-3 text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <h4 class="mb-0"><?=count($low_stock_products)?></h4>
                        <p class="mb-0">À Réapprovisionner</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stats-card p-3 text-center">
                        <div class="stats-icon mb-2">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4 class="mb-0"><?=count($top_suppliers)?></h4>
                        <p class="mb-0">Fournisseurs Actifs</p>
                    </div>
                </div>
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
    
    // Update page title
    document.title = `Achats Fournisseurs | VAULTA`;
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + N for new purchase
        if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
            e.preventDefault();
            document.getElementById('purchaseForm').scrollIntoView({ behavior: 'smooth' });
            document.querySelector('input[name="supplier_name"]').focus();
        }
        // Esc to go back to dashboard
        if (e.key === 'Escape') {
            window.location.href = 'dashboard.php';
        }
    });
});

// Fonction pour mettre à jour les informations du produit sélectionné
function updateProductInfo() {
    const select = document.getElementById('productSelect');
    const selectedOption = select.options[select.selectedIndex];
    
    if (selectedOption.value) {
        const price = selectedOption.getAttribute('data-price');
        const stock = selectedOption.getAttribute('data-stock');
        const sku = selectedOption.getAttribute('data-sku');
        
        document.getElementById('unit_price').value = price;
        document.getElementById('currentStock').textContent = stock;
        document.getElementById('productSku').textContent = sku;
        
        // Afficher les informations
        document.getElementById('productInfo').style.display = 'block';
        
        // Calculer le total
        calculateTotal();
    } else {
        document.getElementById('productInfo').style.display = 'none';
    }
}

// Fonction pour calculer le total
function calculateTotal() {
    const quantity = parseFloat(document.getElementById('quantity').value) || 0;
    const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
    const total = quantity * unitPrice;
    
    document.getElementById('totalPrice').value = total.toFixed(2) + ' MAD';
}

// Fonction pour achat rapide (produits à réapprovisionner)
function quickPurchase(productId, productName, unitPrice) {
    document.getElementById('productSelect').value = productId;
    document.getElementById('unit_price').value = unitPrice;
    document.getElementById('quantity').value = 10;
    document.getElementById('quantity').focus();
    
    updateProductInfo();
    
    document.getElementById('purchaseForm').scrollIntoView({ behavior: 'smooth' });
    
    // Show notification
    showNotification(`Produit "${productName}" sélectionné pour achat rapide!`, 'info');
}

// Fonction pour sélectionner un fournisseur
function selectSupplier(supplierName) {
    document.querySelector('input[name="supplier_name"]').value = supplierName;
    document.querySelector('input[name="supplier_contact"]').focus();
    showNotification(`Fournisseur "${supplierName}" sélectionné`, 'success');
}

// Fonction pour générer un bon de commande
function generatePurchaseOrder() {
    const supplierName = document.querySelector('input[name="supplier_name"]').value;
    const productSelect = document.getElementById('productSelect');
    const productName = productSelect.options[productSelect.selectedIndex].text;
    const quantity = document.getElementById('quantity').value;
    const unitPrice = document.getElementById('unit_price').value;
    
    if (!supplierName || !productSelect.value) {
        showNotification('Veuillez remplir les informations fournisseur et produit.', 'warning');
        return;
    }
    
    showNotification('Génération du bon de commande en cours...', 'info');
    
    // Simulate PDF generation
    setTimeout(() => {
        showNotification('Bon de commande généré avec succès!', 'success');
    }, 1500);
}

// Form validation
document.getElementById('purchaseForm').addEventListener('submit', function(e) {
    const quantity = parseInt(document.getElementById('quantity').value);
    const unitPrice = parseFloat(document.getElementById('unit_price').value);
    
    if (quantity <= 0) {
        showNotification('La quantité doit être supérieure à 0.', 'warning');
        e.preventDefault();
        return false;
    }
    
    if (unitPrice <= 0) {
        showNotification('Le prix unitaire doit être supérieur à 0.', 'warning');
        e.preventDefault();
        return false;
    }
    
    const productSelect = document.getElementById('productSelect');
    const productName = productSelect.options[productSelect.selectedIndex].text;
    const total = quantity * unitPrice;
    
    const confirmMessage = `Confirmez-vous l'achat de:

Produit: ${productName}
Quantité: ${quantity}
Prix unitaire: ${unitPrice.toFixed(2)} MAD
Total: ${total.toFixed(2)} MAD

Le stock sera augmenté de ${quantity} unités.`;
    
    if (!confirm(confirmMessage)) {
        e.preventDefault();
        return false;
    }
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Traitement...';
    submitBtn.disabled = true;
    
    return true;
});

// Notification function
function showNotification(message, type = 'info') {
    const alertClass = {
        'success': 'alert-success',
        'warning': 'alert-warning',
        'info': 'alert-info',
        'danger': 'alert-danger'
    }[type] || 'alert-info';
    
    const iconClass = {
        'success': 'fa-check-circle',
        'warning': 'fa-exclamation-triangle',
        'info': 'fa-info-circle',
        'danger': 'fa-exclamation-circle'
    }[type] || 'fa-info-circle';
    
    const notification = document.createElement('div');
    notification.className = `alert ${alertClass} alert-dismissible fade show dashboard-card position-fixed`;
    notification.style.cssText = `
        top: 100px;
        right: 20px;
        z-index: 9999;
        max-width: 350px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    `;
    
    notification.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas ${iconClass} me-2"></i>
            <span>${message}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

// Show keyboard shortcut hint
setTimeout(() => {
    console.log('💡 Astuce : Utilisez Ctrl+N pour un nouvel achat rapide, ou Échap pour retourner au tableau de bord.');
}, 2000);
</script>
</body>
</html>