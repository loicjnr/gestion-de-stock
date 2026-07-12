<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$db = getDB();
$id = $_SESSION['user_id'];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profil'])) {
        $nom = trim($_POST['nom']); // Récupère le nouveau nom
        $prenom = trim($_POST['prenom']); // Nouveau prénom
        $email = trim($_POST['email']); // Nouvel email
        $tel = trim($_POST['tel']); // Nouveau tel
        
        if (empty($nom) || empty($prenom) || empty($email)) {
            $_SESSION['error'] = "Le nom, le prénom et l'email sont obligatoires."; // Validation
        } else {
            try {
                $stmt = $db->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, email = ?, tel = ? WHERE id_utilisateur = ?"); // SQL Update Profil
                $stmt->execute([$nom, $prenom, $email, $tel, $id]); // Exécution
                
                // Mettre à jour la session
                $_SESSION['user_nom'] = $nom; // Actualise les données en session
                $_SESSION['user_prenom'] = $prenom; // Actualise prénom
                $_SESSION['user_email'] = $email; // Actualise email
                
                $_SESSION['success'] = "Profil mis à jour avec succès."; // Succès
                header('Location: profil.php'); // Redirection
                exit(); // Fin
            } catch (PDOException $e) {
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $_SESSION['error'] = "Veuillez remplir tous les champs.";
        } elseif ($new_password !== $confirm_password) {
            $_SESSION['error'] = "Les nouveaux mots de passe ne correspondent pas.";
        } elseif (strlen($new_password) < 6) {
            $_SESSION['error'] = "Le nouveau mot de passe doit faire au moins 6 caractères.";
        } else {
            // Vérifier le mot de passe actuel
            $stmt = $db->prepare("SELECT password FROM utilisateur WHERE id_utilisateur = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            
            if (!password_verify($current_password, $user['password'])) {
                $_SESSION['error'] = "Mot de passe actuel incorrect.";
            } else {
                $stmt = $db->prepare("UPDATE utilisateur SET password = ? WHERE id_utilisateur = ?");
                $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $id]);
                $_SESSION['success'] = "Mot de passe changé avec succès.";
                header('Location: profil.php');
                exit();
            }
        }
    }
}

// Récupérer les infos utilisateur
$utilisateur = getById('utilisateur', $id, 'id_utilisateur');

// Statistiques de l'utilisateur
$stmt = $db->prepare("SELECT COUNT(*) as total FROM entree_stock WHERE id_utilisateur = ?");
$stmt->execute([$id]);
$nb_entrees = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM sortie_stock WHERE id_utilisateur = ?");
$stmt->execute([$id]);
$nb_sorties = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM commande WHERE id_utilisateur = ?");
$stmt->execute([$id]);
$nb_commandes = $stmt->fetch()['total'];

$pageTitle = 'Mon Profil';
require_once 'includes/header.php';
?>

<div class="row">
    <div class="col-lg-4">
        <!-- Carte profil -->
        <div class="card text-center">
            <div class="card-body">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 100px; height: 100px; font-size: 3rem;">
                    <i class="fas fa-user"></i>
                </div>
                <h4><?php echo e($utilisateur['prenom'] . ' ' . $utilisateur['nom']); ?></h4>
                <p class="text-muted text-capitalize"><?php echo $utilisateur['role']; ?></p>
                <p class="text-muted"><?php echo e($utilisateur['email']); ?></p>
                <p class="text-muted">Membre depuis <?php echo formatDate($utilisateur['date_inscription'], 'd/m/Y'); ?></p>
            </div>
        </div>
        
        <!-- Statistiques -->
        <div class="card mt-4">
            <div class="card-header">
                <h6>Mes activités</h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span><i class="fas fa-arrow-down text-success me-2"></i>Entrées</span>
                    <span class="badge badge-success"><?php echo $nb_entrees; ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span><i class="fas fa-arrow-up text-danger me-2"></i>Sorties</span>
                    <span class="badge badge-danger"><?php echo $nb_sorties; ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span><i class="fas fa-shopping-cart text-info me-2"></i>Commandes</span>
                    <span class="badge badge-info"><?php echo $nb_commandes; ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <!-- Modifier profil -->
        <div class="card">
            <div class="card-header">
                <h5>Modifier mon profil</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" name="nom" class="form-control" value="<?php echo e($utilisateur['nom']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prénom</label>
                            <input type="text" name="prenom" class="form-control" value="<?php echo e($utilisateur['prenom']); ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo e($utilisateur['email']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="text" name="tel" class="form-control" value="<?php echo e($utilisateur['tel']); ?>">
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="update_profil" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Mettre à jour
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Changer mot de passe -->
        <div class="card mt-4">
            <div class="card-header">
                <h5>Changer mon mot de passe</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Mot de passe actuel</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Nouveau mot de passe</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Confirmer</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="change_password" class="btn btn-warning">
                            <i class="fas fa-key me-1"></i>Changer le mot de passe
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
