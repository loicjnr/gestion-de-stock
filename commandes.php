<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$db = getDB();

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_commande'])) {
        $id_client = intval($_POST['id_client']);
        $adresselivraison = trim($_POST['adresselivraison']);
        $produits_commande = $_POST['produits'] ?? [];
        $quantites = $_POST['quantites'] ?? [];
        $prix_unitaires = $_POST['prix_unitaires'] ?? [];
        
        if ($id_client <= 0 || empty($produits_commande)) { // Vérifie qu'il y a un client et des articles
            $_SESSION['error'] = "Veuillez sélectionner un client et au moins un produit."; 
        } else {
            try {
                $db->beginTransaction(); // Démarre une transaction pour garantir l'intégrité
                
                // Créer la commande
                $numerocommande = generateReference('CMD', 'commande', 'numerocommande'); // Génère un numéro unique (ex: CMD-2024-ABC)
                $stmt = $db->prepare("INSERT INTO commande (numerocommande, id_client, id_utilisateur, adresselivraison) VALUES (?, ?, ?, ?)"); // SQL insertion parent
                $stmt->execute([$numerocommande, $id_client, $_SESSION['user_id'], $adresselivraison]); // Enregistre la commande globale
                $id_commande = $db->lastInsertId(); // Récupère l'ID automatique généré par MySQL pour lier les articles
                
                // Ajouter les lignes
                $montant_total = 0; // Initialise le compteur financier
                foreach ($produits_commande as $index => $id_produit) { // Boucle sur chaque produit ajouté au panier
                    $quantite = intval($quantites[$index]); // Qté saisie
                    $prix = floatval($prix_unitaires[$index]); // Prix saisi
                    
                    if ($quantite > 0 && $prix > 0) { // Si la ligne est valide
                        $stmt = $db->prepare("INSERT INTO ligne_commande (id_commande, id_produit, quantiteCommandee, prixUnitaire) VALUES (?, ?, ?, ?)"); // SQL insertion enfant
                        $stmt->execute([$id_commande, $id_produit, $quantite, $prix]); // Lie l'article à la commande via id_commande
                        $montant_total += $quantite * $prix; // Ajoute au total général
                    }
                }
                
                // Mettre à jour le montant total
                $stmt = $db->prepare("UPDATE commande SET montant_total = ? WHERE id_commande = ?"); // Met à jour le total dans la commande parent
                $stmt->execute([$montant_total, $id_commande]); // Enregistre le montant final
                
                $db->commit(); // Valide définitivement toutes les insertions
                $_SESSION['success'] = "Commande créée avec succès. N°: $numerocommande"; 
                header('Location: commandes.php');
                exit();
            } catch (PDOException $e) {
                $db->rollBack();
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
        }
    }
    
    // Changer le statut
    if (isset($_POST['change_statut'])) {
        $nouveau_statut = $_POST['nouveau_statut'];
        $stmt = $db->prepare("UPDATE commande SET statut = ? WHERE id_commande = ?");
        $stmt->execute([$nouveau_statut, $id]);
        $_SESSION['success'] = "Statut de la commande mis à jour.";
        header('Location: commandes.php');
        exit();
    }
}

// Suppression
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $db->prepare("DELETE FROM commande WHERE id_commande = ? AND statut = 'en_attente'");
        $stmt->execute([$id]);
        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Commande supprimée avec succès.";
        } else {
            $_SESSION['error'] = "Impossible de supprimer cette commande (statut avancé).";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Erreur lors de la suppression.";
    }
    header('Location: commandes.php');
    exit();
}

// Récupérer les données
$clients = $db->query("SELECT id_client, nom, prenom FROM client ORDER BY nom")->fetchAll();
$produits = $db->query("SELECT id_produit, designation, prixunitaire FROM produit ORDER BY designation")->fetchAll();

// Liste des commandes avec détails
$stmt = $db->query("SELECT c.*, cl.nom as client_nom, cl.prenom as client_prenom,
                          u.prenom as user_prenom, u.nom as user_nom
                   FROM commande c
                   JOIN client cl ON c.id_client = cl.id_client
                   LEFT JOIN utilisateur u ON c.id_utilisateur = u.id_utilisateur
                   ORDER BY c.datecommande DESC");
$commandes = $stmt->fetchAll();

// Détails d'une commande
$commande_details = null;
$lignes_commande = [];
if (($action === 'view' || $action === 'edit') && $id > 0) {
    $stmt = $db->prepare("SELECT c.*, u.prenom as user_prenom, u.nom as user_nom 
                          FROM commande c 
                          LEFT JOIN utilisateur u ON c.id_utilisateur = u.id_utilisateur 
                          WHERE c.id_commande = ?");
    $stmt->execute([$id]);
    $commande_details = $stmt->fetch();
    if ($commande_details) {
        $stmt = $db->prepare("SELECT lc.*, p.designation 
                              FROM ligne_commande lc 
                              JOIN produit p ON lc.id_produit = p.id_produit 
                              WHERE lc.id_commande = ?");
        $stmt->execute([$id]);
        $lignes_commande = $stmt->fetchAll();
    }
}

$pageTitle = 'Gestion des Commandes';
require_once 'includes/header.php';
?>

<?php if ($action === 'add'): ?>
<!-- Formulaire nouvelle commande -->
<div class="card">
    <div class="card-header">
        <h5>Nouvelle Commande</h5>
        <a href="commandes.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="" id="commande-form">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Client *</label>
                    <select name="id_client" class="form-select" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($clients as $c): ?>
                        <option value="<?php echo $c['id_client']; ?>">
                            <?php echo e($c['nom'] . ' ' . $c['prenom']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Adresse de livraison</label>
                    <textarea name="adresselivraison" class="form-control" rows="1"></textarea>
                </div>
            </div>
            
            <h6 class="mt-4 mb-3">Produits</h6>
            <table class="table" id="produits-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Prix unitaire</th>
                        <th>Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="ligne-produit">
                        <td>
                            <select name="produits[]" class="form-select product-select" required>
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($produits as $p): ?>
                                <option value="<?php echo $p['id_produit']; ?>" data-price="<?php echo $p['prixunitaire']; ?>">
                                    <?php echo e($p['designation']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <input type="number" name="quantites[]" class="form-control qty-input" min="1" value="1" required>
                        </td>
                        <td>
                            <input type="number" name="prix_unitaires[]" class="form-control price-input" step="0.01" min="0" required>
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
                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                        <td colspan="2"><strong id="grand-total">0,00 FCFA</strong></td>
                    </tr>
                </tfoot>
            </table>
            
            <button type="button" class="btn btn-sm btn-outline-primary mb-3" id="add-product-row">
                <i class="fas fa-plus me-1"></i>Ajouter un produit
            </button>
            
            <div class="text-end">
                <button type="submit" name="save_commande" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Créer la commande
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tableBody = document.querySelector('#produits-table tbody');
    const addBtn = document.getElementById('add-product-row');
    const template = document.getElementById('ligne-template');

    function calculateTotals() {
        let grandTotal = 0;
        document.querySelectorAll('.ligne-produit').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
            const price = parseFloat(row.querySelector('.price-input').value) || 0;
            const total = qty * price;
            row.querySelector('.row-total').textContent = total.toLocaleString('fr-FR', {minimumFractionDigits: 2}) + ' FCFA';
            grandTotal += total;
        });
        document.getElementById('grand-total').textContent = grandTotal.toLocaleString('fr-FR', {minimumFractionDigits: 2}) + ' FCFA';
    }

    addBtn.addEventListener('click', function() {
        const clone = template.content.cloneNode(true);
        tableBody.appendChild(clone);
    });

    tableBody.addEventListener('change', function(e) {
        if (e.target.classList.contains('product-select')) {
            const option = e.target.options[e.target.selectedIndex];
            const price = option.getAttribute('data-price');
            const row = e.target.closest('tr');
            row.querySelector('.price-input').value = price;
            calculateTotals();
        }
        if (e.target.classList.contains('qty-input') || e.target.classList.contains('price-input')) {
            calculateTotals();
        }
    });

    tableBody.addEventListener('click', function(e) {
        if (e.target.closest('.btn-remove-row')) {
            const rows = document.querySelectorAll('.ligne-produit');
            if (rows.length > 1) {
                e.target.closest('tr').remove();
                calculateTotals();
            } else {
                alert('Il faut au moins un produit.');
            }
        }
    });
    
    // Initialisation du premier prix si sélectionné
    const firstSelect = document.querySelector('.product-select');
    if(firstSelect && firstSelect.value) {
        const price = firstSelect.options[firstSelect.selectedIndex].getAttribute('data-price');
        document.querySelector('.price-input').value = price;
        calculateTotals();
    }
});
</script>

<template id="ligne-template">
    <tr class="ligne-produit">
        <td>
            <select name="produits[]" class="form-select product-select" required>
                <option value="">-- Sélectionner --</option>
                <?php foreach ($produits as $p): ?>
                <option value="<?php echo $p['id_produit']; ?>" data-price="<?php echo $p['prixunitaire']; ?>">
                    <?php echo e($p['designation']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <input type="number" name="quantites[]" class="form-control qty-input" min="1" value="1" required>
        </td>
        <td>
            <input type="number" name="prix_unitaires[]" class="form-control price-input" step="0.01" min="0" required>
        </td>
        <td class="row-total">0,00 FCFA</td>
        <td>
            <button type="button" class="btn btn-sm btn-danger btn-remove-row">
                <i class="fas fa-times"></i>
            </button>
        </td>
    </tr>
</template>

<?php elseif ($action === 'view' && $commande_details): ?>
<!-- Détails de la commande -->
<div class="card">
    <div class="card-header">
        <h5>Détails de la Commande <?php echo e($commande_details['numerocommande']); ?></h5>
        <div>
            <a href="commandes.php" class="btn btn-sm btn-secondary">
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
                    <tr><td><strong>N°:</strong></td><td><?php echo e($commande_details['numerocommande']); ?></td></tr>
                    <tr><td><strong>Date:</strong></td><td><?php echo formatDate($commande_details['datecommande']); ?></td></tr>
                    <tr><td><strong>Statut:</strong></td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $commande_details['statut'] == 'livree' ? 'success' : 
                                     ($commande_details['statut'] == 'annulee' ? 'danger' : 
                                     ($commande_details['statut'] == 'en_cours' ? 'info' : 'warning')); 
                            ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $commande_details['statut'])); ?>
                            </span>
                        </td>
                    </tr>
                    <tr><td><strong>Par:</strong></td><td><?php echo e(($commande_details['user_prenom'] ?? '') . ' ' . ($commande_details['user_nom'] ?? '')); ?></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6>Client</h6>
                <?php
                $client = getById('client', $commande_details['id_client'], 'id_client');
                ?>
                <p>
                    <strong><?php echo e($client['nom'] . ' ' . $client['prenom']); ?></strong><br>
                    <?php echo e($client['adresse']); ?><br>
                    <?php echo e($client['codepostal'] . ' ' . $client['ville']); ?><br>
                    Tél: <?php echo e($client['telephone']); ?>
                </p>
            </div>
        </div>
        
        <h6>Produits commandés</h6>
        <table class="table">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Prix unitaire</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes_commande as $l): ?>
                <tr>
                    <td><?php echo e($l['designation']); ?></td>
                    <td><?php echo $l['quantiteCommandee']; ?></td>
                    <td><?php echo formatPrice($l['prixUnitaire']); ?></td>
                    <td><?php echo formatPrice($l['quantiteCommandee'] * $l['prixUnitaire']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                    <td><strong><?php echo formatPrice($commande_details['montant_total']); ?></strong></td>
                </tr>
            </tfoot>
        </table>
        
        <?php if ($commande_details['statut'] != 'livree' && $commande_details['statut'] != 'annulee'): ?>
        <form method="POST" action="" class="mt-4">
            <input type="hidden" name="change_statut" value="1">
            <div class="row align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Changer le statut</label>
                    <select name="nouveau_statut" class="form-select">
                        <option value="en_attente" <?php echo $commande_details['statut'] == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                        <option value="validee" <?php echo $commande_details['statut'] == 'validee' ? 'selected' : ''; ?>>Validée</option>
                        <option value="en_cours" <?php echo $commande_details['statut'] == 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                        <option value="expediee">Expédiée</option>
                        <option value="livree">Livrée</option>
                        <option value="annulee">Annulée</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">Mettre à jour</button>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- Liste des commandes -->
<div class="card">
    <div class="card-header">
        <h5>Liste des Commandes</h5>
        <a href="commandes.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nouvelle
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>N° Commande</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $c): ?>
                    <tr>
                        <td><code><?php echo e($c['numerocommande']); ?></code></td>
                        <td><?php echo formatDate($c['datecommande'], 'd/m/Y'); ?></td>
                        <td><?php echo e($c['client_nom'] . ' ' . $c['client_prenom']); ?></td>
                        <td><?php echo formatPrice($c['montant_total']); ?></td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $c['statut'] == 'livree' ? 'success' : 
                                     ($c['statut'] == 'annulee' ? 'danger' : 
                                     ($c['statut'] == 'en_cours' ? 'info' : 'warning')); 
                            ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $c['statut'])); ?>
                            </span>
                        </td>
                        <td>
                            <a href="commandes.php?action=view&id=<?php echo $c['id_commande']; ?>" class="btn btn-sm btn-info btn-action" title="Voir">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if ($c['statut'] == 'en_attente'): ?>
                            <a href="commandes.php?action=delete&id=<?php echo $c['id_commande']; ?>" 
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
        
        <?php if (empty($commandes)): ?>
            <div class="alert alert-info">Aucune commande trouvée.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
