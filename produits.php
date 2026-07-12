<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    if (isset($_POST['save_produit'])) { // Si le formulaire d'ajout/modif est envoyé
        $data = [ // On prépare les données nettoyées
            'designation' => trim($_POST['designation']),
            'description' => trim($_POST['description']),
            'prixunitaire' => floatval($_POST['prixunitaire']),
            'quantiteStock' => intval($_POST['quantiteStock']),
            'seuilAlerte' => intval($_POST['seuilAlerte']),
            'id_categorie' => intval($_POST['id_categorie']) ?: null,
            'codebarre' => trim($_POST['codebarre']) ?: generateBarcode()
        ];
        
        if (empty($data['designation'])) { // Validation : le nom est requis
            $_SESSION['error'] = "La désignation est obligatoire."; 
        } else {
            // Vérifier si un produit avec cette désignation existe déjà
            $stmtCheck = $db->prepare("SELECT id_produit, quantiteStock FROM produit WHERE LOWER(designation) = LOWER(?) AND id_produit != ?"); // Cherche un doublon
            $stmtCheck->execute([$data['designation'], $id]); // Exécute la vérification
            $existingProduct = $stmtCheck->fetch(); // Récupère le résultat

            if ($existingProduct && $id == 0) { // Si on ajoute (id=0) et que le nom existe déjà
                // CAS AJOUT : Le produit existe déjà, on cumule la quantité
                try {
                    $newQty = $existingProduct['quantiteStock'] + $data['quantiteStock']; // Calcul du nouveau total
                    $stmtUpdate = $db->prepare("UPDATE produit SET quantiteStock = ?, prixunitaire = ?, id_categorie = ?, codebarre = ? WHERE id_produit = ?"); // Prépare l'unification
                    $stmtUpdate->execute([$newQty, $data['prixunitaire'], $data['id_categorie'], $data['codebarre'], $existingProduct['id_produit']]); // Applique le cumul
                    $_SESSION['success'] = "Le produit existait déjà. La quantité a été cumulée (Nouveau stock: $newQty)."; // Informe l'utilisateur
                    header('Location: produits.php'); // Redirige
                    exit(); // Arrête le script
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Erreur lors de la mise à jour : " . $e->getMessage();
                }
            } elseif ($existingProduct && $id > 0) {
                // CAS MODIF : On essaie de renommer un produit vers un nom déjà pris
                $_SESSION['error'] = "Un autre produit porte déjà la désignation '" . e($data['designation']) . "'.";
            } else {
                // Procéder à l'insertion ou mise à jour normale
            try {
                if ($id > 0) {
                    // Mise à jour
                    $fields = [];
                    $values = [];
                    foreach ($data as $key => $value) {
                        $fields[] = "$key = ?";
                        $values[] = $value;
                    }
                    $values[] = $id;
                    
                    $stmt = $db->prepare("UPDATE produit SET " . implode(', ', $fields) . " WHERE id_produit = ?");
                    $stmt->execute($values);
                    $_SESSION['success'] = "Produit mis à jour avec succès.";
                } else {
                    // Création
                    $fields = implode(', ', array_keys($data));
                    $placeholders = implode(', ', array_fill(0, count($data), '?'));
                    
                    $stmt = $db->prepare("INSERT INTO produit ($fields) VALUES ($placeholders)");
                    $stmt->execute(array_values($data));
                    $_SESSION['success'] = "Produit créé avec succès.";
                }
                
                header('Location: produits.php');
                exit();
            } catch (PDOException $e) {
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
            }
        }
    }
}

// Suppression
if ($action === 'delete' && $id > 0) {
    if (deleteById('produit', $id, 'id_produit')) {
        $_SESSION['success'] = "Produit supprimé avec succès.";
    } else {
        $_SESSION['error'] = "Impossible de supprimer ce produit.";
    }
    header('Location: produits.php');
    exit();
}

// Récupérer les données
$db = getDB();
$categories = $db->query("SELECT * FROM categorie ORDER BY libelle")->fetchAll();

if ($action === 'edit' && $id > 0) {
    $produit = getById('produit', $id, 'id_produit');
    if (!$produit) {
        $_SESSION['error'] = "Produit non trouvé.";
        header('Location: produits.php');
        exit();
    }
}

// Liste des produits
$where = '';
$params = [];
if (isset($_GET['alerte'])) {
    $where = 'WHERE p.quantiteStock <= p.seuilAlerte';
}

$search = $_GET['search'] ?? '';
if ($search) {
    $where = $where ? $where . " AND " : "WHERE ";
    $where .= "(p.designation LIKE ? OR p.codebarre LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $db->prepare("SELECT p.*, c.libelle as categorie_nom 
                    FROM produit p 
                    LEFT JOIN categorie c ON p.id_categorie = c.id_categorie 
                    $where
                    ORDER BY p.designation");
$stmt->execute($params);
$produits = $stmt->fetchAll();

$pageTitle = 'Gestion des Produits';
require_once 'includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Formulaire -->
<div class="card">
    <div class="card-header">
        <h5><?php echo $action === 'add' ? 'Nouveau Produit' : 'Modifier Produit'; ?></h5>
        <a href="produits.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="designation" class="form-label">Désignation *</label>
                    <input type="text" class="form-control" id="designation" name="designation" 
                           value="<?php echo $produit['designation'] ?? ''; ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="id_categorie" class="form-label">Catégorie</label>
                    <select class="form-select" id="id_categorie" name="id_categorie">
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id_categorie']; ?>" 
                            <?php echo (isset($produit) && $produit['id_categorie'] == $cat['id_categorie']) ? 'selected' : ''; ?>>
                            <?php echo e($cat['libelle']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo $produit['description'] ?? ''; ?></textarea>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="prixunitaire" class="form-label">Prix unitaire (FCFA) *</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="prixunitaire" name="prixunitaire" 
                           value="<?php echo $produit['prixunitaire'] ?? '0.00'; ?>" required>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="quantiteStock" class="form-label">Quantité en stock *</label>
                    <input type="number" min="0" class="form-control" id="quantiteStock" name="quantiteStock" 
                           value="<?php echo $produit['quantiteStock'] ?? '0'; ?>" required>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="seuilAlerte" class="form-label">Seuil d'alerte *</label>
                    <input type="number" min="0" class="form-control" id="seuilAlerte" name="seuilAlerte" 
                           value="<?php echo $produit['seuilAlerte'] ?? '10'; ?>" required>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="codebarre" class="form-label">Code-barres</label>
                    <input type="text" class="form-control" id="codebarre" name="codebarre" 
                           value="<?php echo $produit['codebarre'] ?? ''; ?>" placeholder="Auto-généré si vide">
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" name="save_produit" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Liste des produits -->
<div class="card">
    <div class="card-header">
        <h5>Liste des Produits</h5>
        <div class="d-flex gap-2">
            <form class="search-box" method="GET" action="">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control" placeholder="Rechercher..." 
                       value="<?php echo e($search); ?>">
            </form>
            <a href="produits.php?action=add" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Nouveau
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table" id="produits-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Code-barres</th>
                        <th>Désignation</th>
                        <th>Catégorie</th>
                        <th>Prix</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $p): ?>
                    <tr>
                        <td><?php echo $p['id_produit']; ?></td>
                        <td><code><?php echo e($p['codebarre']); ?></code></td>
                        <td><?php echo e($p['designation']); ?></td>
                        <td><?php echo e($p['categorie_nom'] ?? 'N/A'); ?></td>
                        <td><?php echo formatPrice($p['prixunitaire']); ?></td>
                        <td>
                            <?php if ($p['quantiteStock'] <= $p['seuilAlerte']): ?>
                                <span class="badge badge-danger"><?php echo $p['quantiteStock']; ?> / <?php echo $p['seuilAlerte']; ?></span>
                            <?php else: ?>
                                <span class="badge badge-success"><?php echo $p['quantiteStock']; ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="produits.php?action=edit&id=<?php echo $p['id_produit']; ?>" class="btn btn-sm btn-info btn-action" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="produits.php?action=delete&id=<?php echo $p['id_produit']; ?>" 
                               class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($produits)): ?>
            <div class="alert alert-info">Aucun produit trouvé.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
