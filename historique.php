<?php
require_once 'includes/config.php'; // Config
require_once 'includes/functions.php'; // Fonctions
requireLogin(); // Sécurité : check login

$db = getDB(); // Connexion

// Filtres
$type_filter = $_GET['type'] ?? ''; // Récupère le type (entrée/sortie) de l'URL
$produit_filter = $_GET['produit'] ?? ''; // Récupère le produit de l'URL
$date_debut = $_GET['date_debut'] ?? ''; // Date min
$date_fin = $_GET['date_fin'] ?? ''; // Date max

// Construction de la requête
$where = []; // Liste des conditions SQL
$params = []; // Valeurs à injecter (sécurité)

if ($type_filter) { // Si on filtre par type
    $where[] = "h.type_mouvement = ?"; // Ajoute la condition
    $params[] = $type_filter; // Ajoute la valeur
}

if ($produit_filter) { // Filtre produit
    $where[] = "h.id_produit = ?"; 
    $params[] = $produit_filter;
}

if ($date_debut) { // Filtre date début
    $where[] = "h.date_mouvement >= ?"; 
    $params[] = $date_debut . ' 00:00:00'; // Début de journée
}

if ($date_fin) { // Filtre date fin
    $where[] = "h.date_mouvement <= ?"; 
    $params[] = $date_fin . ' 23:59:59'; // Fin de journée
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : ''; // Assemble les conditions avec 'AND'

// Récupérer les mouvements
$stmt = $db->prepare("SELECT h.*, p.designation as nom_produit, 
                             u.prenom as prenom_user, u.nom as nom_user
                      FROM historique_stock h
                      JOIN produit p ON h.id_produit = p.id_produit
                      LEFT JOIN utilisateur u ON h.id_utilisateur = u.id_utilisateur
                      $whereClause
                      ORDER BY h.date_mouvement DESC");
$stmt->execute($params);
$mouvements = $stmt->fetchAll();

// Récupérer les produits pour le filtre
$produits = $db->query("SELECT id_produit, designation FROM produit ORDER BY designation")->fetchAll();

// Statistiques
$total_entrees = 0;
$total_sorties = 0;
foreach ($mouvements as $m) {
    if ($m['type_mouvement'] == 'entree') {
        $total_entrees += $m['quantite'];
    } else {
        $total_sorties += $m['quantite'];
    }
}

$pageTitle = 'Historique des Mouvements';
require_once 'includes/header.php';
?>

<!-- Filtres -->
<div class="card mb-4">
    <div class="card-header">
        <h5><i class="fas fa-filter me-2"></i>Filtres</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Type de mouvement</label>
                <select name="type" class="form-select">
                    <option value="">Tous</option>
                    <option value="entree" <?php echo $type_filter == 'entree' ? 'selected' : ''; ?>>Entrées</option>
                    <option value="sortie" <?php echo $type_filter == 'sortie' ? 'selected' : ''; ?>>Sorties</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Produit</label>
                <select name="produit" class="form-select">
                    <option value="">Tous les produits</option>
                    <?php foreach ($produits as $p): ?>
                    <option value="<?php echo $p['id_produit']; ?>" <?php echo $produit_filter == $p['id_produit'] ? 'selected' : ''; ?>>
                        <?php echo e($p['designation']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Date début</label>
                <input type="date" name="date_debut" class="form-control" value="<?php echo $date_debut; ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Date fin</label>
                <input type="date" name="date_fin" class="form-control" value="<?php echo $date_fin; ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-1"></i>Filtrer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card stats-card success">
            <div class="card-body">
                <div class="stats-icon"><i class="fas fa-arrow-down"></i></div>
                <div class="stats-number text-success"><?php echo $total_entrees; ?></div>
                <div class="stats-label">Total Entrées</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stats-card danger">
            <div class="card-body">
                <div class="stats-icon"><i class="fas fa-arrow-up"></i></div>
                <div class="stats-number text-danger"><?php echo $total_sorties; ?></div>
                <div class="stats-label">Total Sorties</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stats-card info">
            <div class="card-body">
                <div class="stats-icon"><i class="fas fa-calculator"></i></div>
                <div class="stats-number text-info"><?php echo $total_entrees - $total_sorties; ?></div>
                <div class="stats-label">Balance</div>
            </div>
        </div>
    </div>
</div>

<!-- Liste des mouvements -->
<div class="card">
    <div class="card-header">
        <h5>Historique des Mouvements</h5>
        <button class="btn btn-sm btn-outline-secondary" onclick="exportTableToCSV('mouvements-table', 'historique_stock.csv')">
            <i class="fas fa-download me-1"></i>Exporter CSV
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table" id="mouvements-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Produit</th>
                        <th>Type</th>
                        <th>Qté</th>
                        <th>Stock Avant</th>
                        <th>Stock Après</th>
                        <th>Référence</th>
                        <th>Par</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mouvements as $m): ?>
                    <tr>
                        <td><?php echo formatDate($m['date_mouvement']); ?></td>
                        <td><?php echo e($m['nom_produit']); ?></td>
                        <td>
                            <?php if ($m['type_mouvement'] == 'entree'): ?>
                                <span class="badge badge-success"><i class="fas fa-arrow-down"></i> Entrée</span>
                            <?php else: ?>
                                <span class="badge badge-danger"><i class="fas fa-arrow-up"></i> Sortie</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $m['quantite']; ?></td>
                        <td><?php echo $m['stock_avant']; ?></td>
                        <td><?php echo $m['stock_apres']; ?></td>
                        <td><code><?php echo e($m['reference_document']); ?></code></td>
                        <td><?php echo e($m['prenom_user'] . ' ' . $m['nom_user']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($mouvements)): ?>
            <div class="alert alert-info">Aucun mouvement trouvé avec ces critères.</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
