<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    if (isset($_POST['save_sortie'])) {
        $id_produit = intval($_POST['id_produit']); // Récupère le produit
        $quantite_sortie = intval($_POST['quantite_sortie']); // Quantité retirée
        $id_commande = intval($_POST['id_commande']) ?: null; // Commande liée (facultatif)
        $mode_transport = trim($_POST['mode_transport']); // Transporteur
        $numero_suivi = trim($_POST['numero_suivi']); // N° de suivi colis
        $observation = trim($_POST['observation']); // Notes
        
        if ($id_produit <= 0 || $quantite_sortie <= 0) {
            $_SESSION['error'] = "Veuillez sélectionner un produit et indiquer une quantité valide."; // Erreur saisie
        } else {
            // Vérifier le stock disponible
            $stmt = $db->prepare("SELECT quantiteStock, designation FROM produit WHERE id_produit = ?"); // SQL lecture stock
            $stmt->execute([$id_produit]); // Exécution
            $produit = $stmt->fetch(); // Récupère les données
            
            if (!$produit) {
                $_SESSION['error'] = "Produit non trouvé."; // Erreur produit
            } elseif ($produit['quantiteStock'] < $quantite_sortie) { // Vérifie si on a assez de stock
                $_SESSION['error'] = "Stock insuffisant. Disponible: " . $produit['quantiteStock']; // Erreur stock insuffisant
            } else {
                try {
                    $db->beginTransaction(); // Transaction sécurisée
                    
                    // Enregistrer la sortie
                    $stmt = $db->prepare("INSERT INTO sortie_stock 
                        (id_produit, quantite_sortie, mode_transport, numero_suivi, id_commande, id_utilisateur, observation) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([ // Enregistre l'acte de sortie
                        $id_produit, $quantite_sortie, $mode_transport, $numero_suivi,
                        $id_commande, $_SESSION['user_id'], $observation
                    ]);
                    
                    // Mettre à jour le stock
                    $ref_sortie = 'SORT-' . strtoupper(substr(uniqid(), -6)); // Génère réf historique
                    updateStock($id_produit, $quantite_sortie, 'sortie', $_SESSION['user_id'], $ref_sortie); // Appelle la fonction de calcul de stock
                    
                    $db->commit(); // Valide tout
                    $_SESSION['success'] = "Sortie de stock enregistrée avec succès."; // Succès
                    header('Location: sorties.php'); // Redirection
                    exit(); // Fin
                } catch (PDOException $e) {
                    $db->rollBack();
                    $_SESSION['error'] = "Erreur: " . $e->getMessage();
                }
            }
        }
    }
}

// Suppression
if ($action === 'delete' && $id > 0) {
    $db = getDB();
    try {
        $db->beginTransaction();
        
        // Récupérer la sortie
        $stmt = $db->prepare("SELECT * FROM sortie_stock WHERE id_sortie = ?");
        $stmt->execute([$id]);
        $sortie = $stmt->fetch();
        
        if ($sortie) {
            // Remettre le stock
            updateStock($sortie['id_produit'], $sortie['quantite_sortie'], 'entree', $_SESSION['user_id'], 'ANNUL-SORT-' . $id);
            
            // Supprimer la sortie
            $stmt = $db->prepare("DELETE FROM sortie_stock WHERE id_sortie = ?");
            $stmt->execute([$id]);
            
            $db->commit();
            $_SESSION['success'] = "Sortie supprimée avec succès.";
        }
    } catch (PDOException $e) {
        $db->rollBack();
        $_SESSION['error'] = "Impossible de supprimer cette sortie.";
    }
    header('Location: sorties.php');
    exit();
}

// Récupérer les données
$db = getDB();
$produits = $db->query("SELECT id_produit, designation, quantiteStock FROM produit WHERE quantiteStock > 0 ORDER BY designation")->fetchAll();
$commandes = $db->query("SELECT id_commande, numerocommande FROM commande WHERE statut IN ('validee', 'en_cours') ORDER BY datecommande DESC")->fetchAll();

// Liste des sorties
$stmt = $db->query("SELECT s.*, p.designation as nom_produit, c.numerocommande,
                          u.prenom as prenom_user, u.nom as nom_user
                   FROM sortie_stock s
                   JOIN produit p ON s.id_produit = p.id_produit
                   LEFT JOIN commande c ON s.id_commande = c.id_commande
                   LEFT JOIN utilisateur u ON s.id_utilisateur = u.id_utilisateur
                   ORDER BY s.date_expedition DESC");
$sorties = $stmt->fetchAll();

$pageTitle = 'Sorties de Stock';
require_once 'includes/header.php';
?>

<?php if ($action === 'add'): ?>
<!-- Formulaire -->
<div class="card">
    <div class="card-header">
        <h5>Nouvelle Sortie de Stock</h5>
        <a href="sorties.php" class="btn btn-sm btn-secondary">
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
                        <option value="<?php echo $p['id_produit']; ?>" data-stock="<?php echo $p['quantiteStock']; ?>">
                            <?php echo e($p['designation']); ?> (Stock: <?php echo $p['quantiteStock']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="quantite_sortie" class="form-label">Quantité à sortir *</label>
                    <input type="number" min="1" class="form-control" id="quantite_sortie" name="quantite_sortie" required>
                    <small class="text-muted" id="stock-info"></small>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="id_commande" class="form-label">Commande associée</label>
                    <select class="form-select" id="id_commande" name="id_commande">
                        <option value="">-- Aucune --</option>
                        <?php foreach ($commandes as $c): ?>
                        <option value="<?php echo $c['id_commande']; ?>">
                            <?php echo e($c['numerocommande']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="mode_transport" class="form-label">Mode de transport</label>
                    <select class="form-select" id="mode_transport" name="mode_transport">
                        <option value="">-- Sélectionner --</option>
                        <option value="standard">Standard</option>
                        <option value="express">Express</option>
                        <option value="retrait">Retrait sur place</option>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="numero_suivi" class="form-label">Numéro de suivi</label>
                    <input type="text" class="form-control" id="numero_suivi" name="numero_suivi">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label for="observation" class="form-label">Observation</label>
                    <textarea class="form-control" id="observation" name="observation" rows="2"></textarea>
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" name="save_sortie" class="btn btn-danger">
                    <i class="fas fa-arrow-up me-1"></i>Enregistrer la sortie
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('id_produit').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    const stock = option.getAttribute('data-stock');
    document.getElementById('stock-info').textContent = stock ? 'Stock disponible: ' + stock : '';
    document.getElementById('quantite_sortie').max = stock;
});
</script>

<?php else: ?>
<!-- Liste des sorties -->
<div class="card">
    <div class="card-header">
        <h5>Historique des Sorties de Stock</h5>
        <a href="sorties.php?action=add" class="btn btn-danger">
            <i class="fas fa-plus me-1"></i>Nouvelle sortie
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
                        <th>Commande</th>
                        <th>Transport</th>
                        <th>N° Suivi</th>
                        <th>Par</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sorties as $s): ?>
                    <tr>
                        <td><?php echo formatDate($s['date_expedition']); ?></td>
                        <td><?php echo e($s['nom_produit']); ?></td>
                        <td><span class="badge badge-danger">-<?php echo $s['quantite_sortie']; ?></span></td>
                        <td><?php echo e($s['numerocommande'] ?? 'N/A'); ?></td>
                        <td><?php echo e($s['mode_transport'] ?? 'N/A'); ?></td>
                        <td><code><?php echo e($s['numero_suivi']); ?></code></td>
                        <td><?php echo e($s['prenom_user'] . ' ' . $s['nom_user']); ?></td>
                        <td>
                            <a href="sorties.php?action=delete&id=<?php echo $s['id_sortie']; ?>" 
                               class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($sorties)): ?>
            <div class="alert alert-info">Aucune sortie de stock enregistrée.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
