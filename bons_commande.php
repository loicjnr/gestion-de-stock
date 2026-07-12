<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$db = getDB();

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_bc'])) {
        $id_fournisseur = intval($_POST['id_fournisseur']); // Récupère l'ID du fournisseur
        $delai_livraisonPrevu = intval($_POST['delai_livraisonPrevu']); // Récupère le délai de livraison
        $produits_bc = $_POST['produits'] ?? []; // Tableau des IDs de produits
        $quantites = $_POST['quantites'] ?? []; // Tableau des quantités
        $prix_estimes = $_POST['prix_estimes'] ?? []; // Tableau des prix estimés
        
        if ($id_fournisseur <= 0 || empty($produits_bc)) {
            $_SESSION['error'] = "Veuillez sélectionner un fournisseur et au moins un produit."; // Alerte si vide
        } else {
            try {
                $db->beginTransaction(); // Début de la transaction SQL
                
                // Créer le bon de commande
                $ref_bc = generateReference('BC', 'bon_commande', 'ref_bc'); // Génère une réf unique
                $stmt = $db->prepare("INSERT INTO bon_commande (ref_bc, id_fournisseur, id_utilisateur, delai_livraisonPrevu) VALUES (?, ?, ?, ?)"); // SQL insertion BC
                $stmt->execute([$ref_bc, $id_fournisseur, $_SESSION['user_id'], $delai_livraisonPrevu]); // Exécution
                $id_bc = $db->lastInsertId(); // Récupère l'ID auto-incrémenté
                
                // Ajouter les lignes
                $montantEstime = 0; // Calcul du montant total
                foreach ($produits_bc as $index => $id_produit) { // Boucle sur chaque produit du BC
                    $quantite = intval($quantites[$index]); // Quantité de la ligne
                    $prix = floatval($prix_estimes[$index]); // Prix estimé de la ligne
                    
                    if ($quantite > 0 && $prix > 0) { // Si ligne valide
                        $stmt = $db->prepare("INSERT INTO ligne_bc (id_bc, id_produit, quantite, prix_estime) VALUES (?, ?, ?, ?)"); // Insertion ligne
                        $stmt->execute([$id_bc, $id_produit, $quantite, $prix]); // Exécution
                        $montantEstime += $quantite * $prix; // Ajout au total
                    }
                }
                
                // Mettre à jour le montant estimé
                $stmt = $db->prepare("UPDATE bon_commande SET montantEstime = ? WHERE id_bc = ?");
                $stmt->execute([$montantEstime, $id_bc]);
                
                $db->commit();
                $_SESSION['success'] = "Bon de commande créé avec succès. Réf: $ref_bc";
                header('Location: bons_commande.php');
                exit();
            } catch (PDOException $e) {
                $db->rollBack();
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
        }
    }
    
    // Valider le bon de commande
    if (isset($_POST['valider_bc'])) {
        $stmt = $db->prepare("UPDATE bon_commande SET statutValidation = 'validee' WHERE id_bc = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Bon de commande validé.";
        header('Location: bons_commande.php');
        exit();
    }
}

// Suppression
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("DELETE FROM bon_commande WHERE id_bc = ? AND statutValidation = 'en_attente'");
        $stmt->execute([$id]);
        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Bon de commande supprimé avec succès.";
        } else {
            $_SESSION['error'] = "Impossible de supprimer ce bon (déjà validé).";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Erreur lors de la suppression.";
    }
    header('Location: bons_commande.php');
    exit();
}

// Récupérer les données
$fournisseurs = $db->query("SELECT id_fournisseur, nom_societe FROM fournisseur ORDER BY nom_societe")->fetchAll();
$produits = $db->query("SELECT id_produit, designation FROM produit ORDER BY designation")->fetchAll();

// Liste des bons de commande
$stmt = $db->query("SELECT bc.*, f.nom_societe as nom_fournisseur,
                          u.prenom as user_prenom, u.nom as user_nom
                   FROM bon_commande bc
                   JOIN fournisseur f ON bc.id_fournisseur = f.id_fournisseur
                   LEFT JOIN utilisateur u ON bc.id_utilisateur = u.id_utilisateur
                   ORDER BY bc.date_emission DESC");
$bons_commande = $stmt->fetchAll();

// Détails d'un bon
$bc_details = null;
$lignes_bc = [];
if (($action === 'view' || $action === 'edit') && $id > 0) {
    $bc_details = getById('bon_commande', $id, 'id_bc');
    if ($bc_details) {
        $stmt = $db->prepare("SELECT lb.*, p.designation 
                              FROM ligne_bc lb 
                              JOIN produit p ON lb.id_produit = p.id_produit 
                              WHERE lb.id_bc = ?");
        $stmt->execute([$id]);
        $lignes_bc = $stmt->fetchAll();
    }
}

$pageTitle = 'Bons de Commande Fournisseurs';
require_once 'includes/header.php';
?>

<?php if ($action === 'add'): ?>
<!-- Formulaire nouveau bon -->
<div class="card">
    <div class="card-header">
        <h5>Nouveau Bon de Commande</h5>
        <a href="bons_commande.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="" id="bc-form">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Fournisseur *</label>
                    <select name="id_fournisseur" class="form-select" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($fournisseurs as $f): ?>
                        <option value="<?php echo $f['id_fournisseur']; ?>">
                            <?php echo e($f['nom_societe']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Délai de livraison prévu (jours)</label>
                    <input type="number" name="delai_livraisonPrevu" class="form-control" min="1" value="7">
                </div>
            </div>
            
            <h6 class="mt-4 mb-3">Produits à commander</h6>
            <table class="table" id="produits-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Prix estimé</th>
                        <th>Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="ligne-produit">
                        <td>
                            <select name="produits[]" class="form-select" required>
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($produits as $p): ?>
                                <option value="<?php echo $p['id_produit']; ?>">
                                    <?php echo e($p['designation']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <input type="number" name="quantites[]" class="form-control qty-input" min="1" value="1" required>
                        </td>
                        <td>
                            <input type="number" name="prix_estimes[]" class="form-control price-input" step="0.01" min="0" required>
                        </td>
                        <td class="row-total">0,00 FCFA</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-danger btn-remove-row">
                                <i class="fas fa-times"></i>
                            </button>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end"><strong>Total estimé:</strong></td>
                        <td colspan="2"><strong id="grand-total">0,00 FCFA</strong></td>
                    </tr>
                </tfoot>
            </table>
            
            <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="add-product-row">
                <i class="fas fa-plus me-1"></i>Ajouter un produit
            </button>
            
            <div class="text-end">
                <button type="submit" name="save_bc" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Créer le bon de commande
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($action === 'view' && $bc_details): ?>
<!-- Détails du bon -->
<div class="card">
    <div class="card-header">
        <h5>Bon de Commande <?php echo e($bc_details['ref_bc']); ?></h5>
        <div>
            <a href="bons_commande.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Retour
            </a>
            <button class="btn btn-sm btn-outline-primary" onclick="window.print()">
                <i class="fas fa-print me-1"></i>Imprimer
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-md-6">
                <h6>Informations</h6>
                <table class="table table-sm table-borderless">
                    <tr><td><strong>Référence:</strong></td><td><?php echo e($bc_details['ref_bc']); ?></td></tr>
                    <tr><td><strong>Date:</strong></td><td><?php echo formatDate($bc_details['date_emission']); ?></td></tr>
                    <tr><td><strong>Statut:</strong></td>
                        <td>
                            <span class="badge badge-<?php echo $bc_details['statutValidation'] == 'validee' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($bc_details['statutValidation']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr><td><strong>Délai livraison:</strong></td><td><?php echo $bc_details['delai_livraisonPrevu']; ?> jours</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6>Fournisseur</h6>
                <?php
                $fournisseur = getById('fournisseur', $bc_details['id_fournisseur'], 'id_fournisseur');
                ?>
                <p>
                    <strong><?php echo e($fournisseur['nom_societe']); ?></strong><br>
                    <?php echo e($fournisseur['adresse']); ?><br>
                    Contact: <?php echo e($fournisseur['contact_nom']); ?><br>
                    Tél: <?php echo e($fournisseur['tel']); ?><br>
                    Email: <?php echo e($fournisseur['email']); ?>
                </p>
            </div>
        </div>
        
        <h6>Produits commandés</h6>
        <table class="table">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Prix estimé</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes_bc as $l): ?>
                <tr>
                    <td><?php echo e($l['designation']); ?></td>
                    <td><?php echo $l['quantite']; ?></td>
                    <td><?php echo formatPrice($l['prix_estime']); ?></td>
                    <td><?php echo formatPrice($l['quantite'] * $l['prix_estime']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end"><strong>Total estimé:</strong></td>
                    <td><strong><?php echo formatPrice($bc_details['montantEstime']); ?></strong></td>
                </tr>
            </tfoot>
        </table>
        
        <?php if ($bc_details['statutValidation'] == 'en_attente'): ?>
        <form method="POST" action="" class="mt-4">
            <input type="hidden" name="valider_bc" value="1">
            <button type="submit" class="btn btn-success" onclick="return confirm('Valider ce bon de commande ?')">
                <i class="fas fa-check me-1"></i>Valider le bon de commande
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- Liste des bons -->
<div class="card">
    <div class="card-header">
        <h5>Liste des Bons de Commande</h5>
        <a href="bons_commande.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nouveau
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Date</th>
                        <th>Fournisseur</th>
                        <th>Montant estimé</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bons_commande as $bc): ?>
                    <tr>
                        <td><code><?php echo e($bc['ref_bc']); ?></code></td>
                        <td><?php echo formatDate($bc['date_emission'], 'd/m/Y'); ?></td>
                        <td><?php echo e($bc['nom_fournisseur']); ?></td>
                        <td><?php echo formatPrice($bc['montantEstime']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $bc['statutValidation'] == 'validee' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($bc['statutValidation']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="bons_commande.php?action=view&id=<?php echo $bc['id_bc']; ?>" class="btn btn-sm btn-info btn-action" title="Voir">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if ($bc['statutValidation'] == 'en_attente'): ?>
                            <a href="bons_commande.php?action=delete&id=<?php echo $bc['id_bc']; ?>" 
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
        
        <?php if (empty($bons_commande)): ?>
            <div class="alert alert-info">Aucun bon de commande trouvé.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
