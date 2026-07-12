<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    if (isset($_POST['save_fournisseur'])) {
        $data = [ // Capture des données fournisseur
            'code_fournisseur' => trim($_POST['code_fournisseur']), // Identifiant unique
            'nom_societe' => trim($_POST['nom_societe']), // Nom entreprise
            'contact_nom' => trim($_POST['contact_nom']), // Nom interlocuteur
            'adresse' => trim($_POST['adresse']), // Adresse physique
            'tel' => trim($_POST['tel']), // Téléphone
            'email' => trim($_POST['email']), // Courriel
            'delai_moyen_livraison' => intval($_POST['delai_moyen_livraison']) // Temps de livraison en jours
        ];
        
        if (empty($data['code_fournisseur']) || empty($data['nom_societe'])) {
            $_SESSION['error'] = "Le code et le nom de la société sont obligatoires.";
        } else {
            try {
                if ($id > 0) {
                    $stmt = $db->prepare("UPDATE fournisseur SET 
                        code_fournisseur = ?, nom_societe = ?, contact_nom = ?, 
                        adresse = ?, tel = ?, email = ?, delai_moyen_livraison = ? 
                        WHERE id_fournisseur = ?");
                    $stmt->execute([
                        $data['code_fournisseur'], $data['nom_societe'], $data['contact_nom'],
                        $data['adresse'], $data['tel'], $data['email'], 
                        $data['delai_moyen_livraison'], $id
                    ]);
                    $_SESSION['success'] = "Fournisseur mis à jour avec succès.";
                } else {
                    $stmt = $db->prepare("INSERT INTO fournisseur 
                        (code_fournisseur, nom_societe, contact_nom, adresse, tel, email, delai_moyen_livraison) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $data['code_fournisseur'], $data['nom_societe'], $data['contact_nom'],
                        $data['adresse'], $data['tel'], $data['email'], $data['delai_moyen_livraison']
                    ]);
                    $_SESSION['success'] = "Fournisseur créé avec succès.";
                }
                
                header('Location: fournisseurs.php');
                exit();
            } catch (PDOException $e) {
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
        }
    }
}

// Suppression
if ($action === 'delete' && $id > 0) {
    if (deleteById('fournisseur', $id, 'id_fournisseur')) {
        $_SESSION['success'] = "Fournisseur supprimé avec succès.";
    } else {
        $_SESSION['error'] = "Impossible de supprimer ce fournisseur.";
    }
    header('Location: fournisseurs.php');
    exit();
}

// Récupérer les données
if ($action === 'edit' && $id > 0) {
    $fournisseur = getById('fournisseur', $id, 'id_fournisseur');
    if (!$fournisseur) {
        $_SESSION['error'] = "Fournisseur non trouvé.";
        header('Location: fournisseurs.php');
        exit();
    }
}

// Liste des fournisseurs
$fournisseurs = getAll('fournisseur', 'nom_societe');

$pageTitle = 'Gestion des Fournisseurs';
require_once 'includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Formulaire -->
<div class="card">
    <div class="card-header">
        <h5><?php echo $action === 'add' ? 'Nouveau Fournisseur' : 'Modifier Fournisseur'; ?></h5>
        <a href="fournisseurs.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="code_fournisseur" class="form-label">Code Fournisseur *</label>
                    <input type="text" class="form-control" id="code_fournisseur" name="code_fournisseur" 
                           value="<?php echo $fournisseur['code_fournisseur'] ?? 'F' . date('Y') . strtoupper(substr(uniqid(), -4)); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="nom_societe" class="form-label">Nom de la société *</label>
                    <input type="text" class="form-control" id="nom_societe" name="nom_societe" 
                           value="<?php echo $fournisseur['nom_societe'] ?? ''; ?>" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="contact_nom" class="form-label">Nom du contact</label>
                    <input type="text" class="form-control" id="contact_nom" name="contact_nom" 
                           value="<?php echo $fournisseur['contact_nom'] ?? ''; ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="tel" class="form-label">Téléphone</label>
                    <input type="text" class="form-control" id="tel" name="tel" 
                           value="<?php echo $fournisseur['tel'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?php echo $fournisseur['email'] ?? ''; ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="delai_moyen_livraison" class="form-label">Délai moyen de livraison (jours)</label>
                    <input type="number" min="1" class="form-control" id="delai_moyen_livraison" name="delai_moyen_livraison" 
                           value="<?php echo $fournisseur['delai_moyen_livraison'] ?? '7'; ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label for="adresse" class="form-label">Adresse</label>
                    <textarea class="form-control" id="adresse" name="adresse" rows="2"><?php echo $fournisseur['adresse'] ?? ''; ?></textarea>
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" name="save_fournisseur" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Liste des fournisseurs -->
<div class="card">
    <div class="card-header">
        <h5>Liste des Fournisseurs</h5>
        <a href="fournisseurs.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nouveau
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Société</th>
                        <th>Contact</th>
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>Délai</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fournisseurs as $f): ?>
                    <tr>
                        <td><code><?php echo e($f['code_fournisseur']); ?></code></td>
                        <td><?php echo e($f['nom_societe']); ?></td>
                        <td><?php echo e($f['contact_nom']); ?></td>
                        <td><?php echo e($f['tel']); ?></td>
                        <td><?php echo e($f['email']); ?></td>
                        <td><?php echo $f['delai_moyen_livraison']; ?> j</td>
                        <td>
                            <a href="fournisseurs.php?action=edit&id=<?php echo $f['id_fournisseur']; ?>" class="btn btn-sm btn-info btn-action" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="fournisseurs.php?action=delete&id=<?php echo $f['id_fournisseur']; ?>" 
                               class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($fournisseurs)): ?>
            <div class="alert alert-info">Aucun fournisseur trouvé.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
