<?php
require_once 'includes/config.php'; // Charge la config
require_once 'includes/functions.php'; // Charge les fonctions

// Rediriger si déjà connecté
if (isLoggedIn()) { // Si la session est déjà ouverte
    header('Location: index.php'); // Envoie vers l'accueil
    exit(); // Stoppe le script
}

$error = ''; // Initialise le message d'erreur

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Si formulaire envoyé
    $login = trim($_POST['login'] ?? ''); // Nettoie le nom d'utilisateur
    $password = $_POST['password'] ?? ''; // Récupère le MDP
    
    if (empty($login) || empty($password)) { // Si un champ est vide
        $error = 'Veuillez remplir tous les champs.'; // Affiche l'alerte
    } else {
        if (login($login, $password)) { // Appelle la fonction de connexion (functions.php)
            $_SESSION['success'] = 'Bienvenue, ' . $_SESSION['user_prenom'] . ' !'; // Prépare le message d'accueil
            header('Location: index.php'); // Redirige
            exit(); // Fin
        } else {
            $error = 'Identifiants incorrects.'; // Échec de connexion
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - <?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="logo">
            <i class="fas fa-warehouse"></i>
        </div>
        <h2><?php echo APP_NAME; ?></h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="login" class="form-label">Nom d'utilisateur</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="login" name="login" placeholder="Entrez votre login" required autofocus>
                </div>
            </div>
            
            <div class="mb-4">
                <label for="password" class="form-label">Mot de passe</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Entrez votre mot de passe" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 py-2">
                <i class="fas fa-sign-in-alt me-2"></i>Se connecter
            </button>
        </form>
        
        <hr class="my-4">
        
        <div class="text-center text-muted">
            <small>Version <?php echo APP_VERSION; ?></small>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
