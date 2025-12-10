<?php
// login.php
require_once "db.php";

$message = "";

if (isset($_POST['login'])) {
    $input = trim($_POST['input']); // username ou email
    $password_input = trim($_POST['password']);

    // Récupérer l'utilisateur par username ou email
    $sql = "SELECT u.*, r.name AS role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.username = ? OR u.email = ?";
    $user = fetchOne($conn, $sql, "ss", [$input, $input]);

    if ($user) {
        // Vérification du mot de passe (en clair ici, sinon utiliser password_verify)
        if ($password_input === $user['password_hash']) {

            // Stocker les infos en session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];

            // Redirection selon le rôle
            $role = strtolower($user['role_name']);
            if ($role === 'client') {
                header("Location: client_products.php");
            } elseif ($role === 'employee') {
                header("Location: employee.php");
            } else {
                header("Location: dashboard.php");
            }
            exit;

        } else {
            $message = "Mot de passe incorrect.";
        }
    } else {
        $message = "Utilisateur non trouvé.";
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Connexion ERP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-card {
    background: white;
    border-radius: 15px;
    border: none;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    width: 100%;
    max-width: 400px;
    padding: 2rem;
}

.btn-login {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(118, 75, 162, 0.4);
    color: white;
}

.form-control {
    border-radius: 8px;
    padding: 10px 15px;
}

.form-control:focus {
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.25);
    border-color: #667eea;
}
</style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <i class="fas fa-boxes fa-3x text-primary mb-3"></i>
        <h3 class="fw-bold text-dark">Connexion ERP</h3>
        <p class="text-muted">Gérez votre stock intelligemment</p>
    </div>

    <?php if($message != ""): ?>
        <div class="alert alert-danger d-flex align-items-center" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <div><?= htmlspecialchars($message) ?></div>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label class="form-label text-muted"><i class="fas fa-user me-2"></i>Identifiant</label>
            <input type="text" name="input" class="form-control" placeholder="Nom d'utilisateur ou Email" required>
        </div>
        
        <div class="mb-4">
            <label class="form-label text-muted"><i class="fas fa-lock me-2"></i>Mot de passe</label>
            <input type="password" name="password" class="form-control" placeholder="Votre mot de passe" required>
        </div>

        <button type="submit" name="login" class="btn btn-login w-100 mb-3">
            Se connecter <i class="fas fa-arrow-right ms-2"></i>
        </button>
    </form>
    
    <div class="text-center mt-3">
        <small class="text-muted">© <?= date('Y') ?> Smart Stock ERP</small>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
