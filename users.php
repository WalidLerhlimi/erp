<?php
require "db.php";

// only admin access
if ($_SESSION['role_name'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$employees = fetchAll($conn, "
    SELECT u.id, u.username, u.email, r.name AS role
    FROM users u
    JOIN roles r ON r.id = u.role_id
    WHERE r.name != 'client'
    ORDER BY u.username
");

// Get employee stats
$stats = fetchAll($conn, "
    SELECT 
        COUNT(*) as total_employees,
        COUNT(DISTINCT r.name) as unique_roles,
        GROUP_CONCAT(DISTINCT r.name ORDER BY r.name) as role_list
    FROM users u
    JOIN roles r ON r.id = u.role_id
    WHERE r.name != 'client'
")[0];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Employés | VAULTA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="style.css" rel="stylesheet">
</head>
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
            <a class="btn btn-nav me-2" href="fournisseur.php"><i class="fas fa-truck me-1"></i>Fournisseurs</a>
            <a class="btn btn-nav me-2 active" href="users.php"><i class="fas fa-user-tie me-1"></i>Employés</a>
            <a class="btn btn-nav me-2" href="clients.php"><i class="fas fa-users me-1"></i>Clients</a>
            <a class="btn btn-nav me-2" href="diagrams.php">
                <i class="fas fa-chart-pie me-1"></i>Analytics
            </a>
            <span class="navbar-text me-3"><i class="fas fa-user me-1"></i><?=htmlspecialchars($_SESSION['username'])?> (<?=$_SESSION['role_name']?>)</span>
            <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container my-5">

    <!-- Admin Access Alert -->
    <div class="admin-alert dashboard-card">
        <div class="d-flex align-items-center">
            <i class="fas fa-shield-alt text-danger me-3" style="font-size: 1.5rem;"></i>
            <div>
                <strong>Accès Administrateur</strong>
                <p class="mb-0">Cette page est réservée aux administrateurs du système. Toutes les modifications sont enregistrées dans les logs.</p>
            </div>
        </div>
    </div>

    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
                <div class="mb-3 mb-md-0">
                    <h2 class="mb-2"><i class="fas fa-user-tie text-primary me-2"></i>Gestion des Employés</h2>
                    <p class="text-muted mb-0"><?= $stats['total_employees'] ?> employé(s) enregistré(s) • Accès: Admin seulement</p>
                </div>
                
                <div class="action-buttons">
                    <a class="btn btn-success" href="user_form.php">
                        <i class="fas fa-plus me-2"></i>Nouvel employé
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
                        <h4 class="mb-0"><?= $stats['total_employees'] ?></h4>
                        <p class="mb-0">Employés Total</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><?= $stats['unique_roles'] ?></h4>
                        <p class="mb-0">Rôles Uniques</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><?= count($employees) ?></h4>
                        <p class="mb-0">Actuellement</p>
                    </div>
                    <div class="stats-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Card -->
    <div class="dashboard-card">
        <div class="p-4">
            <?php if (empty($employees)): ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <i class="fas fa-user-tie"></i>
                    <h4>Aucun employé trouvé</h4>
                    <p class="mb-4">Commencez par ajouter votre premier employé au système.</p>
                    <a class="btn btn-primary" href="user_form.php">
                        <i class="fas fa-plus me-2"></i>Ajouter un employé
                    </a>
                </div>
            <?php else: ?>
            
            <!-- Employees Table with LINE BORDER -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($employees as $e): ?>
                    <tr>
                        <td>
                            <div class="employee-name">
                                <i class="fas fa-user text-muted me-2"></i>
                                <?= htmlspecialchars($e['username']) ?>
                            </div>
                            <div class="role-distribution">
                                <small class="text-muted">ID: <?= $e['id'] ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="employee-email">
                                <i class="fas fa-envelope text-muted me-2"></i>
                                <?= htmlspecialchars($e['email']) ?>
                            </div>
                        </td>
                        <td>
                            <?php
                            $role_class = strtolower($e['role']);
                            $role_icon = '';
                            switch($role_class) {
                                case 'admin':
                                    $role_icon = 'fa-shield-alt';
                                    break;
                                case 'employee':
                                    $role_icon = 'fa-user-tie';
                                    break;
                                case 'manager':
                                    $role_icon = 'fa-user-cog';
                                    break;
                                default:
                                    $role_icon = 'fa-user';
                            }
                            ?>
                            <span class="role-badge <?= $role_class ?>">
                                <i class="fas <?= $role_icon ?> me-1"></i>
                                <?= htmlspecialchars($e['role']) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="action-buttons justify-content-end">
                                <a class="btn btn-outline-primary btn-sm" href="user_form.php?id=<?= $e['id'] ?>" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($_SESSION['user_id'] != $e['id']): ?>
                                <a class="btn btn-outline-danger btn-sm" href="user_delete.php?id=<?= $e['id'] ?>" 
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet employé ? Cette action est irréversible.')" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php else: ?>
                                <button class="btn btn-outline-secondary btn-sm" disabled title="Vous ne pouvez pas vous supprimer">
                                    <i class="fas fa-ban"></i>
                                </button>
                                <?php endif; ?>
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
                        Affichage de <?= count($employees) ?> employé<?= count($employees) > 1 ? 's' : '' ?>
                        <?php if ($stats['role_list']): ?>
                            • Rôles: <?= str_replace(',', ', ', $stats['role_list']) ?>
                        <?php endif; ?>
                    </small>
                </div>
                <div class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="user_form.php">
                        <i class="fas fa-plus me-1"></i>Ajouter un autre employé
                    </a>
                </div>
            </div>
            
            <?php endif; ?>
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
    
    // Prevent self-deletion confirmation
    const deleteButtons = document.querySelectorAll('a[href*="user_delete"]');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('⚠️ Cette action est irréversible. L\'employé sera définitivement supprimé du système. Continuer ?')) {
                e.preventDefault();
            }
        });
    });
    
    // Update page title
    document.title = `Employés (${tableRows.length}) | VAULTA`;
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + N for new employee
        if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
            e.preventDefault();
            window.location.href = 'user_form.php';
        }
        // Esc to go back to dashboard
        if (e.key === 'Escape') {
            window.location.href = 'dashboard.php';
        }
        // Ctrl/Cmd + A to select all (for table)
        if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
            e.preventDefault();
            console.log('Export ou action groupée disponible ici');
        }
    });
    
    // Show keyboard shortcut hint
    setTimeout(() => {
        console.log('💡 Astuce : Utilisez Ctrl+N pour ajouter un nouvel employé, ou Échap pour retourner au tableau de bord.');
    }, 2000);
    
    // Highlight admin users in table
    const adminRows = document.querySelectorAll('.role-badge.admin').forEach(badge => {
        const row = badge.closest('tr');
        if (row) {
            row.style.borderLeft = '3px solid var(--danger)';
        }
    });
});
</script>
</body>
</html>