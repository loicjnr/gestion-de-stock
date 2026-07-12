<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireRole('administrateur');

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;


// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    if (isset($_POST['save_categorie'])) {
        $data = [ // Collecte et nettoie les entrées
            'libelle' => trim($_POST['libelle']), // Nom de la catégorie
            'description' => trim($_POST['description']), // Description
            'code_rayon' => trim($_POST['code_rayon']) // Emplacement rayon
        ];
        
        if (empty($data['libelle'])) {
            $_SESSION['error'] = "Le libellé est obligatoire."; // Erreur si vide
        } else {
            // Vérifier si la catégorie existe déjà (sauf pour elle-même en cas de modif)
            $stmtCheck = $db->prepare("SELECT id_categorie FROM categorie WHERE LOWER(libelle) = LOWER(?) AND id_categorie != ?"); // Requête de doublon
            $stmtCheck->execute([$data['libelle'], $id]); // Vérification SQL
            if ($stmtCheck->fetch()) {
                $_SESSION['error'] = "La catégorie '" . e($data['libelle']) . "' existe déjà."; // Alerte doublon
            } else {
            try {
                if ($id > 0) { // Mode Edition
                    $stmt = $db->prepare("UPDATE categorie SET libelle = ?, description = ?, code_rayon = ? WHERE id_categorie = ?"); // SQL Update
                    $stmt->execute([$data['libelle'], $data['description'], $data['code_rayon'], $id]); // Exécution
                    $_SESSION['success'] = "Catégorie mise à jour avec succès."; // Succès
                } else { // Mode Création
                    $stmt = $db->prepare("INSERT INTO categorie (libelle, description, code_rayon) VALUES (?, ?, ?)"); // SQL Insert
                    $stmt->execute([$data['libelle'], $data['description'], $data['code_rayon']]); // Exécution
                    $_SESSION['success'] = "Catégorie créée avec succès."; // Succès
                }
                
                header('Location: categories.php');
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
    try {
        if (deleteById('categorie', $id, 'id_categorie')) {
            $_SESSION['success'] = "Catégorie supprimée avec succès.";
        } else {
            $_SESSION['error'] = "Impossible de supprimer cette catégorie.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Impossible de supprimer: des produits sont associés à cette catégorie.";
    }
    header('Location: categories.php');
    exit();
}

$pageTitle = 'Gestion des Catégories';
require_once 'includes/header.php';

// Récupérer les données
if ($action === 'edit' && $id > 0) {
    $categorie = getById('categorie', $id, 'id_categorie');
    if (!$categorie) {
        $_SESSION['error'] = "Catégorie non trouvée.";
        header('Location: categories.php');
        exit();
    }
}

// Liste avec nombre de produits
$db = getDB();
$stmt = $db->query("SELECT c.*, COUNT(p.id_produit) as nb_produits 
                    FROM categorie c 
                    LEFT JOIN produit p ON c.id_categorie = p.id_categorie 
                    GROUP BY c.id_categorie 
                    ORDER BY c.libelle");
$categories = $stmt->fetchAll();
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Formulaire -->
<div class="card">
    <div class="card-header">
        <h5><?php echo $action === 'add' ? 'Nouvelle Catégorie' : 'Modifier Catégorie'; ?></h5>
        <a href="categories.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="libelle" class="form-label">Libellé *</label>
                    <input type="text" class="form-control" id="libelle" name="libelle" 
                           value="<?php echo $categorie['libelle'] ?? ''; ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="code_rayon" class="form-label">Code Rayon</label>
                    <input type="text" class="form-control" id="code_rayon" name="code_rayon" 
                           value="<?php echo $categorie['code_rayon'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo $categorie['description'] ?? ''; ?></textarea>
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" name="save_categorie" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Liste des catégories -->
<div class="card">
    <div class="card-header">
        <h5>Liste des Catégories</h5>
        <a href="categories.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nouvelle
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Libellé</th>
                        <th>Code Rayon</th>
                        <th>Description</th>
                        <th>Produits</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><?php echo $c['id_categorie']; ?></td>
                        <td><?php echo e($c['libelle']); ?></td>
                        <td><code><?php echo e($c['code_rayon']); ?></code></td>
                        <td><?php echo e($c['description']); ?></td>
                        <td>
                            <span class="badge badge-info"><?php echo $c['nb_produits']; ?></span>
                        </td>
                        <td>
                            <a href="categories.php?action=edit&id=<?php echo $c['id_categorie']; ?>" class="btn btn-sm btn-info btn-action" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="categories.php?action=delete&id=<?php echo $c['id_categorie']; ?>" 
                               class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($categories)): ?>
            <div class="alert alert-info">Aucune catégorie trouvée.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
