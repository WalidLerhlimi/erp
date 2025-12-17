<?php
require "db.php";

// Fetch suppliers
$suppliers = fetchAll($conn, "SELECT * FROM suppliers ORDER BY id DESC");
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Gestion des Fournisseurs</title>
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
    <a class="navbar-brand" href="employee.php"><i class="fas fa-boxes me-2"></i>ERP - Stock</a>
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
    <div class="dashboard-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title mb-0"><i class="fas fa-truck text-warning me-2"></i>Liste des Fournisseurs</h5>
            <div>
                <a class="btn btn-secondary btn-sm me-2" href="employee.php"><i class="fas fa-arrow-left me-1"></i>Retour</a>
                <a class="btn btn-success btn-sm" href="supplier_form.php"><i class="fas fa-plus me-1"></i>Ajouter</a>
            </div>
        </div>

<table class="table table-bordered table-striped">
<thead>
<tr>
    <th>ID</th>
    <th>Nom</th>
    <th>Contact</th>
    <th>Téléphone</th>
    <th>Email</th>
    <th>Adresse</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($suppliers as $s): ?>
<tr>
    <td><?= $s['id'] ?></td>
    <td><?= htmlspecialchars($s['name']) ?></td>
    <td><?= htmlspecialchars($s['contact_name']) ?></td>
    <td><?= htmlspecialchars($s['phone']) ?></td>
    <td><?= htmlspecialchars($s['email']) ?></td>
    <td><?= htmlspecialchars($s['address']) ?></td>
    <td>
        <a class="btn btn-sm btn-primary" href="supplier_form.php?id=<?= $s['id'] ?>">Modifier</a>
        <a class="btn btn-sm btn-danger" href="supplier_delete.php?id=<?= $s['id'] ?>" onclick="return confirm('Supprimer ce fournisseur ?')">
            Supprimer
        </a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</body>
</html>
