<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$action = $_GET['action'] ?? 'list'; // Détermine quoi afficher (liste ou formulaire)
$id = isset($_GET['id']) ? intval($_GET['id']) : 0; // ID si on veut supprimer

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Si clic sur "Enregistrer"
    $db = getDB(); // Connexion
    
    if (isset($_POST['save_entree'])) { // Bouton d'ajout
        $id_produit = intval($_POST['id_produit']); // ID du produit choisi
        $quantite_recue = intval($_POST['quantite_recue']); // Quantité ajoutée
        $id_fournisseur = intval($_POST['id_fournisseur']) ?: null;
        $id_bc = intval($_POST['id_bc']) ?: null;
        $numero_lot = trim($_POST['numero_lot']);
        $emplacement_stockage = trim($_POST['emplacement_stockage']);
        $observation = trim($_POST['observation']);
        
        if ($id_produit <= 0 || $quantite_recue <= 0) { // Validation
            $_SESSION['error'] = "Veuillez sélectionner un produit et indiquer une quantité valide.";
        } else {
            try {
                $db->beginTransaction(); // Sécurise l'opération double
                
                // 1. Crée la trace dans la table entree_stock
                $stmt = $db->prepare("INSERT INTO entree_stock 
                    (id_produit, quantite_recue, numero_lot, emplacement_stockage, id_fournisseur, id_utilisateur, id_bc, observation) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $id_produit, $quantite_recue, $numero_lot, $emplacement_stockage,
                    $id_fournisseur, $_SESSION['user_id'], $id_bc, $observation
                ]);
                
                // 2. Modifie la quantité réelle dans la table produit (via functions.php)
                updateStock($id_produit, $quantite_recue, 'entree', $_SESSION['user_id'], 'ENT-' . date('Ymd'));
                
                $db->commit(); // Tout est OK, on enregistre
                $_SESSION['success'] = "Entrée de stock enregistrée avec succès."; // Succès
                header('Location: entrees.php'); // Recharge la page
                exit(); // Fin
            } catch (PDOException $e) {
                $db->rollBack(); // Erreur SQL ? On annule tout
                $_SESSION['error'] = "Erreur: " . $e->getMessage(); // Affiche l'erreur
            }
        }
    }
}

// Suppression
if ($action === 'delete' && $id > 0) {
    $db = getDB();
    try {
        $db->beginTransaction();
        
        // Récupérer l'entrée
        $stmt = $db->prepare("SELECT * FROM entree_stock WHERE id_entree = ?");
        $stmt->execute([$id]);
        $entree = $stmt->fetch();
        
        if ($entree) {
            // Mettre à jour le stock (décrémenter)
            updateStock($entree['id_produit'], $entree['quantite_recue'], 'sortie', $_SESSION['user_id'], 'ANNUL-ENT-' . $id);
            
            // Supprimer l'entrée
            $stmt = $db->prepare("DELETE FROM entree_stock WHERE id_entree = ?");
            $stmt->execute([$id]);
            
            $db->commit();
            $_SESSION['success'] = "Entrée supprimée avec succès.";
        }
    } catch (PDOException $e) {
        $db->rollBack();
        $_SESSION['error'] = "Impossible de supprimer cette entrée.";
    }
    header('Location: entrees.php');
    exit();
}

// Récupérer les données
$db = getDB();
$produits = $db->query("SELECT id_produit, designation FROM produit ORDER BY designation")->fetchAll();
$fournisseurs = $db->query("SELECT id_fournisseur, nom_societe FROM fournisseur ORDER BY nom_societe")->fetchAll();
$bons_commande = $db->query("SELECT id_bc, ref_bc FROM bon_commande WHERE statutValidation = 'validee' ORDER BY date_emission DESC")->fetchAll();

// Liste des entrées
$stmt = $db->query("SELECT e.*, p.designation as nom_produit, f.nom_societe as nom_fournisseur, 
                          u.prenom as prenom_user, u.nom as nom_user
                   FROM entree_stock e
                   JOIN produit p ON e.id_produit = p.id_produit
                   LEFT JOIN fournisseur f ON e.id_fournisseur = f.id_fournisseur
                   LEFT JOIN utilisateur u ON e.id_utilisateur = u.id_utilisateur
                   ORDER BY e.date_reception DESC");
$entrees = $stmt->fetchAll();

$pageTitle = 'Entrées de Stock';
require_once 'includes/header.php';
?>

<?php if ($action === 'add'): ?>
<!-- Formulaire -->
<div class="card">
    <div class="card-header">
        <h5>Nouvelle Entrée de Stock</h5>
        <a href="entrees.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="id_produit" class="form-label">Produit *</label>
                    <select class="form-select" id="id_produit" name="id_produit" required>
                        <option value="">-- Sélectionner un produit --</option>
                        <?php foreach ($produits as $p): ?>
                        <option value="<?php echo $p['id_produit']; ?>">
                            <?php echo e($p['designation']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="quantite_recue" class="form-label">Quantité reçue *</label>
                    <input type="number" min="1" class="form-control" id="quantite_recue" name="quantite_recue" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="id_fournisseur" class="form-label">Fournisseur</label>
                    <select class="form-select" id="id_fournisseur" name="id_fournisseur">
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($fournisseurs as $f): ?>
                        <option value="<?php echo $f['id_fournisseur']; ?>">
                            <?php echo e($f['nom_societe']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="id_bc" class="form-label">Bon de commande</label>
                    <select class="form-select" id="id_bc" name="id_bc">
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($bons_commande as $bc): ?>
                        <option value="<?php echo $bc['id_bc']; ?>">
                            <?php echo e($bc['ref_bc']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="numero_lot" class="form-label">Numéro de lot</label>
                    <input type="text" class="form-control" id="numero_lot" name="numero_lot">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="emplacement_stockage" class="form-label">Emplacement de stockage</label>
                    <input type="text" class="form-control" id="emplacement_stockage" name="emplacement_stockage" placeholder="Ex: A-12-3">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label for="observation" class="form-label">Observation</label>
                    <textarea class="form-control" id="observation" name="observation" rows="2"></textarea>
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" name="save_entree" class="btn btn-success">
                    <i class="fas fa-arrow-down me-1"></i>Enregistrer l'entrée
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Liste des entrées -->
<div class="card">
    <div class="card-header">
        <h5>Historique des Entrées de Stock</h5>
        <a href="entrees.php?action=add" class="btn btn-success">
            <i class="fas fa-plus me-1"></i>Nouvelle entrée
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Produit</th>
                        <th>Qté</th>
                        <th>Fournisseur</th>
                        <th>Lot</th>
                        <th>Emplacement</th>
                        <th>Par</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entrees as $e): ?>
                    <tr>
                        <td><?php echo formatDate($e['date_reception']); ?></td>
                        <td><?php echo e($e['nom_produit']); ?></td>
                        <td><span class="badge badge-success">+<?php echo $e['quantite_recue']; ?></span></td>
                        <td><?php echo e($e['nom_fournisseur'] ?? 'N/A'); ?></td>
                        <td><code><?php echo e($e['numero_lot']); ?></code></td>
                        <td><?php echo e($e['emplacement_stockage']); ?></td>
                        <td><?php echo e($e['prenom_user'] . ' ' . $e['nom_user']); ?></td>
                        <td>
                            <a href="entrees.php?action=delete&id=<?php echo $e['id_entree']; ?>" 
                               class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($entrees)): ?>
            <div class="alert alert-info">Aucune entrée de stock enregistrée.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
