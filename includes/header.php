<?php
require_once __DIR__ . '/functions.php'; // Charge les outils de session et rôles
requireLogin(); // Bloque l'accès si l'utilisateur n'est pas connecté
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-warehouse"></i>
            <h3><?php echo APP_NAME; ?></h3>
        </div>
        
        <div class="sidebar-menu">
            <ul>
                <li>
                    <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Tableau de bord</span>
                    </a>
                </li>
                
                <li class="menu-title">Gestion Stock</li>
                
                <li>
                    <a href="produits.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'produits.php' ? 'active' : ''; ?>">
                        <i class="fas fa-boxes"></i>
                        <span>Produits</span>
                    </a>
                </li>
                
                <?php if (hasRole('administrateur')): ?>
                <li>
                    <a href="categories.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tags"></i>
                        <span>Catégories</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <li>
                    <a href="entrees.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'entrees.php' ? 'active' : ''; ?>">
                        <i class="fas fa-arrow-down"></i>
                        <span>Entrées Stock</span>
                    </a>
                </li>
                
                <li>
                    <a href="sorties.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'sorties.php' ? 'active' : ''; ?>">
                        <i class="fas fa-arrow-up"></i>
                        <span>Sorties Stock</span>
                    </a>
                </li>
                
                <li>
                    <a href="historique.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'historique.php' ? 'active' : ''; ?>">
                        <i class="fas fa-history"></i>
                        <span>Historique</span>
                    </a>
                </li>
                
                <?php if (hasRole('administrateur') || hasRole('gestionnaire')): ?>
                <li class="menu-title">Commercial</li>
                
                <li>
                    <a href="clients.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'clients.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Clients</span>
                    </a>
                </li>
                
                <li>
                    <a href="fournisseurs.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'fournisseurs.php' ? 'active' : ''; ?>">
                        <i class="fas fa-truck"></i>
                        <span>Fournisseurs</span>
                    </a>
                </li>
                
                <li>
                    <a href="commandes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'commandes.php' ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Commandes</span>
                    </a>
                </li>
                
                <li>
                    <a href="bons_commande.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'bons_commande.php' ? 'active' : ''; ?>">
                        <i class="fas fa-file-invoice"></i>
                        <span>Bons de Commande</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (hasRole('administrateur')): ?>
                <li class="menu-title">Administration</li>
                
                <li>
                    <a href="utilisateurs.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'utilisateurs.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-cog"></i>
                        <span>Utilisateurs</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="menu-title">Compte</li>
                
                <li>
                    <a href="profil.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'profil.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user"></i>
                        <span>Mon Profil</span>
                    </a>
                </li>
                
                <li>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Déconnexion</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <h4><?php echo isset($pageTitle) ? $pageTitle : 'Tableau de bord'; ?></h4>
            </div>
            <div class="topbar-right">
                <div class="user-info">
                    <div>
                        <span><?php echo (isset($_SESSION['user_prenom']) ? $_SESSION['user_prenom'] : '') . ' ' . (isset($_SESSION['user_nom']) ? $_SESSION['user_nom'] : ''); ?></span>
                        <small class="d-block text-muted text-capitalize"><?php echo isset($_SESSION['user_role']) ? $_SESSION['user_role'] : ''; ?></small>
                    </div>
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <?php showFlashMessage(); ?>
