<?php
require "db.php";

// Redirection si non loggé
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['status'];
    $employee_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("UPDATE orders SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?");
    $stmt->bind_param("sii", $new_status, $employee_id, $order_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Statut de la commande mis à jour avec succès!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Erreur lors de la mise à jour du statut.";
        $_SESSION['message_type'] = "danger";
    }
    
    header("Location: orders.php");
    exit;
}

// DEBUG: Let's see what's actually in the orders table
$debug_query = "SELECT id, status, total, user_id, created_at FROM orders";
$debug_result = $conn->query($debug_query);
$debug_orders = [];
if ($debug_result) {
    while ($row = $debug_result->fetch_assoc()) {
        $debug_orders[] = $row;
    }
}

// Get orders with proper status
$orders_query = "
    SELECT 
        o.id,
        o.total,
        o.status,
        o.created_at,
        o.verified_by,
        o.verified_at,
        c.name as client_name,
        c.email as client_email,
        u_verified.username as verified_by_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN clients c ON u.email = c.email
    LEFT JOIN users u_verified ON o.verified_by = u_verified.id
    ORDER BY o.created_at DESC
";

$result = $conn->query($orders_query);
$orders = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Get products for this order
        $order_id = $row['id'];
        $products_query = "
            SELECT p.name, oi.quantity 
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = $order_id
        ";
        $products_result = $conn->query($products_query);
        
        $products = [];
        $total_items = 0;
        if ($products_result) {
            while ($product_row = $products_result->fetch_assoc()) {
                $products[] = $product_row['name'] . ' (x' . $product_row['quantity'] . ')';
                $total_items += $product_row['quantity'];
            }
        }
        
        $row['products'] = implode(', ', $products);
        $row['total_items'] = $total_items;
        $orders[] = $row;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Gestion des Commandes - ERP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.status-pending { background-color: #fff3cd; color: #856404; }
.status-completed { background-color: #d1edff; color: #0c5460; }
.status-cancelled { background-color: #f8d7da; color: #721c24; }
.badge { font-size: 0.9em; }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
<div class="container-fluid">
    <a class="navbar-brand" href="#">ERP - Commandes</a>
    <div class="d-flex align-items-center">
        <a class="btn btn-light btn-sm me-2" href="dashboard.php">📊 Dashboard</a>
        <?php if ($_SESSION['role_name'] === 'admin'): ?>
        <a class="btn btn-light btn-sm me-2" href="clients.php">👥 Clients</a>
        <a class="btn btn-light btn-sm me-2" href="users.php">👨‍💼 Employés</a>
        <?php endif; ?>
        <span class="navbar-text me-3">Salut, <?=htmlspecialchars($_SESSION['username'])?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php">Déconnexion</a>
    </div>
</div>
</nav>

<div class="container my-4">
    
    <!-- Debug Info -->


    <!-- Message Flash -->
    <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-<?=$_SESSION['message_type']?> alert-dismissible fade show" role="alert">
        <?=$_SESSION['message']?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php 
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
    endif; ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">📋 Gestion des Commandes</h5>
            <div>
                <span class="badge bg-secondary"><?=count($orders)?> commande(s)</span>
            </div>
        </div>
        <div class="card-body">
            
            <?php if (empty($orders)): ?>
                <div class="text-center py-4">
                    <p class="text-muted">Aucune commande trouvée.</p>
                    <p class="text-warning">
                        <small>
                            Vérifiez que:<br>
                            1. Les statuts des commandes sont 'pending', 'completed' ou 'cancelled'<br>
                            2. La table orders a les colonnes verified_by et verified_at
                        </small>
                    </p>
                </div>
            <?php else: ?>
            
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Produits</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Vérifié par</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orders as $order): ?>
                        <tr>
                            <td><strong>#<?=$order['id']?></strong></td>
                            <td>
                                <div><?=htmlspecialchars($order['client_name'])?></div>
                                <small class="text-muted"><?=htmlspecialchars($order['client_email'])?></small>
                            </td>
                            <td>
                                <small><?=htmlspecialchars($order['products'])?></small>
                                <br><span class="badge bg-secondary"><?=$order['total_items']?> article(s)</span>
                            </td>
                            <td><strong><?=number_format($order['total'], 2)?> MAD</strong></td>
                            <td>
                                <span class="badge status-<?=$order['status']?>">
                                    <?php
                                    $status_labels = [
                                        'pending' => '⏳ En attente',
                                        'completed' => '✅ Complétée', 
                                        'cancelled' => '❌ Annulée',
                                        'En cours' => '🔄 En cours' // Fallback for old status
                                    ];
                                    echo $status_labels[$order['status']] ?? $order['status'];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <small><?=date('d/m/Y H:i', strtotime($order['created_at']))?></small>
                            </td>
                            <td>
                                <?php if ($order['verified_by_name']): ?>
                                    <small><?=htmlspecialchars($order['verified_by_name'])?></small>
                                    <br><small class="text-muted"><?=date('d/m/Y H:i', strtotime($order['verified_at']))?></small>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <!-- Status Change Forms -->
                                <div class="btn-group btn-group-sm">
                                    <?php if ($order['status'] == 'pending' || $order['status'] == 'En cours'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="order_id" value="<?=$order['id']?>">
                                            <input type="hidden" name="status" value="completed">
                                            <button type="submit" class="btn btn-success btn-sm" 
                                                    onclick="return confirm('Marquer cette commande comme complétée ?')">
                                                ✅
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="order_id" value="<?=$order['id']?>">
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Annuler cette commande ?')">
                                                ❌
                                            </button>
                                        </form>
                                    <?php elseif ($order['status'] == 'completed'): ?>
                                        <span class="text-success">✓ Traitée</span>
                                    <?php else: ?>
                                        <span class="text-danger">✗ Annulée</span>
                                    <?php endif; ?>
                                </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>