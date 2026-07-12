<?php
require_once 'includes/config.php'; // Charge la config
require_once 'includes/functions.php'; // Charge les fonctions
requireRole('administrateur'); // Seul un admin peut voir cette page

$action = $_GET['action'] ?? 'list'; // Récupère l'action (ajouter, modifier, supprimer) ou 'list' par défaut
$id = isset($_GET['id']) ? intval($_GET['id']) : 0; // Récupère l'ID passé dans l'URL (ex: modifier user n°5)


// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Si l'utilisateur a envoyé un formulaire
    $db = getDB(); // Connexion à la base
    
    if (isset($_POST['save_utilisateur'])) { // Si clic sur le bouton "Enregistrer"
        $data = [ // Collecte les données du formulaire
            'login' => trim($_POST['login']),
            'nom' => trim($_POST['nom']),
            'prenom' => trim($_POST['prenom']),
            'email' => trim($_POST['email']),
            'tel' => trim($_POST['tel']),
            'role' => $_POST['role'],
            'statut' => isset($_POST['statut']) ? 1 : 0
        ];
        
        if (empty($data['login']) || empty($data['nom']) || empty($data['email'])) { // Validation simple
            $_SESSION['error'] = "Le login, le nom et l'email sont obligatoires."; // Message d'erreur
        } else {
            try {
                if ($id > 0) { // Si un ID existe, c'est une MISE À JOUR (UPDATE)
                    $password_sql = '';
                    $params = [$data['login'], $data['nom'], $data['prenom'], $data['email'], $data['tel'], $data['role'], $data['statut']]; // Liste des paramètres SQL
                    
                    if (!empty($_POST['password'])) { // Si l'utilisateur veut changer le mot de passe
                        $password_sql = ', password = ?'; // Ajoute le champ dans la requête
                        $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hache le nouveau MDP
                    }
                    
                    $params[] = $id; // Ajoute l'ID pour la condition WHERE
                    
                    $stmt = $db->prepare("UPDATE utilisateur SET 
                        login = ?, nom = ?, prenom = ?, email = ?, tel = ?, role = ?, statut = ?
                        $password_sql WHERE id_utilisateur = ?");
                    $stmt->execute($params); // Exécute l'UPDATE
                    $_SESSION['success'] = "Utilisateur mis à jour avec succès."; // Message de succès
                } else { // Sinon c'est une CRÉATION (INSERT)
                    if (empty($_POST['password'])) { // MDP obligatoire pour les nouveaux
                        $_SESSION['error'] = "Le mot de passe est obligatoire pour un nouvel utilisateur.";
                    } else {
                        $stmt = $db->prepare("INSERT INTO utilisateur 
                            (login, password, nom, prenom, email, tel, role, statut) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([ // Exécute l'INSERT
                            $data['login'],
                            password_hash($_POST['password'], PASSWORD_DEFAULT), // Hache le MDP
                            $data['nom'], $data['prenom'], $data['email'], 
                            $data['tel'], $data['role'], $data['statut']
                        ]);
                        $_SESSION['success'] = "Utilisateur créé avec succès."; // Succès
                    }
                }
                
                if (!isset($_SESSION['error'])) {
                    header('Location: utilisateurs.php');
                    exit();
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
        }
    }
}

// Suppression
if ($action === 'delete' && $id > 0) {
    // Empêcher la suppression de son propre compte
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = "Vous ne pouvez pas supprimer votre propre compte.";
    } else {
        if (deleteById('utilisateur', $id, 'id_utilisateur')) {
            $_SESSION['success'] = "Utilisateur supprimé avec succès.";
        } else {
            $_SESSION['error'] = "Impossible de supprimer cet utilisateur.";
        }
    }
    header('Location: utilisateurs.php');
    exit();
}

$pageTitle = 'Gestion des Utilisateurs';
require_once 'includes/header.php';

// Récupérer les données
if ($action === 'edit' && $id > 0) {
    $utilisateur = getById('utilisateur', $id, 'id_utilisateur');
    if (!$utilisateur) {
        $_SESSION['error'] = "Utilisateur non trouvé.";
        header('Location: utilisateurs.php');
        exit();
    }
}

// Liste des utilisateurs
$utilisateurs = getAll('utilisateur', 'nom');
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Formulaire -->
<div class="card">
    <div class="card-header">
        <h5><?php echo $action === 'add' ? 'Nouvel Utilisateur' : 'Modifier Utilisateur'; ?></h5>
        <a href="utilisateurs.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="login" class="form-label">Login *</label>
                    <input type="text" class="form-control" id="login" name="login" 
                           value="<?php echo $utilisateur['login'] ?? ''; ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="role" class="form-label">Rôle *</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="magasinier" <?php echo (isset($utilisateur) && $utilisateur['role'] == 'magasinier') ? 'selected' : ''; ?>>Magasinier</option>
                        <option value="gestionnaire" <?php echo (isset($utilisateur) && $utilisateur['role'] == 'gestionnaire') ? 'selected' : ''; ?>>Gestionnaire</option>
                        <option value="administrateur" <?php echo (isset($utilisateur) && $utilisateur['role'] == 'administrateur') ? 'selected' : ''; ?>>Administrateur</option>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nom" class="form-label">Nom *</label>
                    <input type="text" class="form-control" id="nom" name="nom" 
                           value="<?php echo $utilisateur['nom'] ?? ''; ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="prenom" class="form-label">Prénom *</label>
                    <input type="text" class="form-control" id="prenom" name="prenom" 
                           value="<?php echo $utilisateur['prenom'] ?? ''; ?>" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?php echo $utilisateur['email'] ?? ''; ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="tel" class="form-label">Téléphone</label>
                    <input type="text" class="form-control" id="tel" name="tel" 
                           value="<?php echo $utilisateur['tel'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label">
                        Mot de passe <?php echo $action === 'edit' ? '(laisser vide pour ne pas changer)' : '*'; ?>
                    </label>
                    <input type="password" class="form-control" id="password" name="password" 
                           <?php echo $action === 'add' ? 'required' : ''; ?>>
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" id="statut" name="statut" value="1"
                               <?php echo (!isset($utilisateur) || $utilisateur['statut']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="statut">
                            Compte actif
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" name="save_utilisateur" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Liste des utilisateurs -->
<div class="card">
    <div class="card-header">
        <h5>Liste des Utilisateurs</h5>
        <a href="utilisateurs.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nouveau
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Login</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $u): ?>
                    <tr>
                        <td><code><?php echo e($u['login']); ?></code></td>
                        <td><?php echo e($u['nom']); ?></td>
                        <td><?php echo e($u['prenom']); ?></td>
                        <td><?php echo e($u['email']); ?></td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $u['role'] == 'administrateur' ? 'danger' : ($u['role'] == 'gestionnaire' ? 'warning' : 'info'); 
                            ?>">
                                <?php echo ucfirst($u['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($u['statut']): ?>
                                <span class="badge badge-success">Actif</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Inactif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="utilisateurs.php?action=edit&id=<?php echo $u['id_utilisateur']; ?>" class="btn btn-sm btn-info btn-action" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if ($u['id_utilisateur'] != $_SESSION['user_id']): ?>
                            <a href="utilisateurs.php?action=delete&id=<?php echo $u['id_utilisateur']; ?>" 
                               class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($utilisateurs)): ?>
            <div class="alert alert-info">Aucun utilisateur trouvé.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
