<?php
require "db.php";
require "auth_check.php";

// Redirection si non loggé
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;
$client = $id ? fetchOne($conn, "SELECT * FROM clients WHERE id=?", "i", [$id]) : null;

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = $_POST['name']; $email = $_POST['email']; $phone = $_POST['phone']; $addr = $_POST['address'];
    if($_POST['id']){
        $stmt = $conn->prepare("UPDATE clients SET name=?, email=?, phone=?, address=? WHERE id=?");
        $stmt->bind_param("ssssi",$name,$email,$phone,$addr,$_POST['id']);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO clients (name,email,phone,address) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss",$name,$email,$phone,$addr);
        $stmt->execute();
    }
    header("Location: clients.php");
    exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title><?= $client ? "Éditer client" : "Nouveau client" ?> | VAULTA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

.btn-nav.active {
    background-color: var(--orange) !important;
    border-color: var(--orange) !important;
    color: var(--white) !important;
}

.btn-outline-light {
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
    color: rgba(255, 255, 255, 0.9) !important;
    background-color: transparent !important;
    font-size: 0.85rem;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-outline-light:hover {
    border-color: var(--orange) !important;
    background-color: rgba(249, 115, 22, 0.1) !important;
    color: var(--white) !important;
    transform: translateY(-1px);
}

/* ==================== MAIN CONTENT ==================== */
.container {
    padding-top: 2rem;
    padding-bottom: 3rem;
    max-width: 800px;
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
    font-size: 2rem;
    margin-bottom: 0.25rem;
}

.page-header p {
    color: var(--slate-light);
    margin: 0;
}

.page-header::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 80px;
    height: 2px;
    background-color: var(--orange);
}

/* ==================== FORM CARD ==================== */
.form-card {
    background-color: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    padding: 2rem;
    transition: all 0.3s ease;
}

.form-card:hover {
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border-color: rgba(249, 115, 22, 0.2);
}

/* Form Elements */
.form-label {
    color: var(--navy);
    font-weight: 600;
    font-size: 0.95rem;
    margin-bottom: 0.5rem;
}

.form-control, .form-select {
    border: 1px solid var(--border);
    border-radius: 6px;
    padding: 0.75rem 1rem;
    font-size: 0.95rem;
    color: var(--slate);
    transition: all 0.2s ease;
    background-color: var(--white);
}

.form-control:focus, .form-select:focus {
    border-color: var(--orange);
    box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
    outline: none;
}

.form-control::placeholder {
    color: var(--slate-light);
    opacity: 0.7;
}

textarea.form-control {
    min-height: 120px;
    resize: vertical;
}

/* Form Icons */
.form-icon {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--slate-light);
    font-size: 1rem;
}

.input-with-icon {
    position: relative;
}

.input-with-icon .form-control {
    padding-left: 2.75rem;
}

/* ==================== BUTTONS ==================== */
.btn-orange {
    background-color: var(--orange) !important;
    border: 1px solid var(--orange) !important;
    color: var(--white) !important;
    font-weight: 600;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-orange:hover {
    background-color: #EA580C !important;
    border-color: #EA580C !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3);
}

.btn-secondary {
    background-color: var(--slate) !important;
    border: 1px solid var(--slate) !important;
    color: var(--white) !important;
    font-weight: 500;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.btn-secondary:hover {
    background-color: #1E293B !important;
    border-color: #1E293B !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(51, 65, 85, 0.3);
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

.form-card {
    animation: fadeInUp 0.6s ease-out forwards;
    opacity: 0;
}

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
    
    .container {
        padding: 1rem;
    }
    
    .form-card {
        padding: 1.5rem;
    }
    
    .page-header h1 {
        font-size: 1.6rem;
    }
}
</style>
</head>
<body>
<!-- VAULTA Loader -->
<div id="vaulta-loader"></div>

<!-- Navigation Bar (EXACTLY as you specified) -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">VAULTA</a>
        <div class="d-flex align-items-center">
            <a class="btn btn-nav me-2" href="products.php"><i class="fas fa-cubes me-1"></i>Produits</a>
            <a class="btn btn-nav me-2" href="orders.php"><i class="fas fa-shopping-cart me-1"></i>Commandes</a>
            <a class="btn btn-nav me-2" href="emp_perf.php"><i class="fas fa-trophy me-1"></i>Performance</a>
            <a class="btn btn-nav me-2" href="suppliers.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
            <a class="btn btn-nav me-2" href="users.php"><i class="fas fa-user-tie me-1"></i>Employés</a>
            <a class="btn btn-nav me-2 active" href="clients.php"><i class="fas fa-users me-1"></i>Clients</a>
            <a class="btn btn-nav me-2" href="diagrams.php">
                <i class="fas fa-chart-pie me-1"></i>Analytics
            </a>
            <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?></span>
            <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container my-5">

<!-- Page Header -->
<div class="page-header">
    <h1><i class="fas fa-user-friends me-2"></i><?= $client ? "Éditer client" : "Nouveau client" ?></h1>
    <p><?= $client ? "Mettez à jour les informations du client" : "Ajoutez un nouveau client à votre base" ?></p>
</div>

<!-- Form Card -->
<div class="form-card">
    <form method="post">
        <input type="hidden" name="id" value="<?= $client['id'] ?? '' ?>">
        
        <div class="mb-4">
            <label class="form-label">Nom complet *</label>
            <div class="input-with-icon">
                <i class="form-icon fas fa-user"></i>
                <input type="text" name="name" class="form-control" required value="<?= $client['name'] ?? '' ?>" placeholder="Nom et prénom du client">
            </div>
            <small class="text-muted">Nom complet du client ou raison sociale</small>
        </div>

        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <label class="form-label">Adresse email</label>
                <div class="input-with-icon">
                    <i class="form-icon fas fa-envelope"></i>
                    <input type="email" name="email" class="form-control" value="<?= $client['email'] ?? '' ?>" placeholder="client@email.com">
                </div>
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label">Téléphone</label>
                <div class="input-with-icon">
                    <i class="form-icon fas fa-phone"></i>
                    <input type="text" name="phone" class="form-control" value="<?= $client['phone'] ?? '' ?>" placeholder="Numéro de téléphone">
                </div>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label">Adresse</label>
            <div class="input-with-icon">
                <i class="form-icon fas fa-map-marker-alt"></i>
                <textarea name="address" class="form-control" placeholder="Adresse postale complète"><?= $client['address'] ?? '' ?></textarea>
            </div>
            <small class="text-muted">Pour les livraisons et facturation</small>
        </div>

        <div class="d-flex justify-content-between pt-3 border-top">
            <a href="clients.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour à la liste
            </a>
            
            <div>
                <button type="submit" class="btn btn-orange">
                    <i class="fas fa-save me-2"></i><?= $client ? "Mettre à jour" : "Créer le client" ?>
                </button>
            </div>
        </div>
    </form>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.querySelector('form');
    const nameField = document.querySelector('input[name="name"]');
    
    form.addEventListener('submit', function(e) {
        if (nameField.value.trim() === '') {
            e.preventDefault();
            nameField.classList.add('is-invalid');
            nameField.focus();
            
            // Remove error after correction
            nameField.addEventListener('input', function() {
                if (this.value.trim() !== '') {
                    this.classList.remove('is-invalid');
                }
            });
        }
    });
    
    // Add validation styles
    const style = document.createElement('style');
    style.textContent = `
        .is-invalid {
            border-color: var(--danger) !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23EF4444'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23EF4444' stroke='none'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
        .is-invalid:focus {
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
        }
    `;
    document.head.appendChild(style);
});
</script>
</body>
</html>