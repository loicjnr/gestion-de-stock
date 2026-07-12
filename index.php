<?php
$pageTitle = 'Tableau de bord'; // Définit le titre de la page pour le header
require_once 'includes/header.php'; // Inclut l'entête et vérifie la connexion

// Récupérer les statistiques
$stats = getDashboardStats(); // Appelle la fonction qui compte les produits, clients, etc.

// Récupérer les produits en alerte
$produitsAlerte = getProduitsAlerte(); // Récupère les articles dont le stock est sous le seuil

// Récupérer les derniers mouvements
$derniersMouvements = getDerniersMouvements(5); // Récupère les 5 dernières entrées/sorties

// Définition des accès
$isAdmin = hasRole('administrateur'); // Vérifie si l'utilisateur est admin
$isGestionnaire = hasRole('gestionnaire'); // Vérifie si l'utilisateur est gestionnaire
$isMagasinier = hasRole('magasinier'); // Vérifie si l'utilisateur est magasinier

// Données pour les graphiques (uniquement pour Admin et Gestionnaire)
if ($isAdmin || $isGestionnaire) { // Filtre l'accès aux graphiques financiers
    $statsCategories = getStatsStockParCategorie(); // Données pour le graphique en camembert
    $statsMouvements = getStatsMouvementsSeptJours(); // Données pour le graphique de tendance
}
?>

<?php if ($isAdmin || $isGestionnaire): ?>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<?php endif; ?>

<!-- Section Statistiques Groupées -->
<div class="row g-3 mb-3">
    <div class="col-xl-3 col-lg-3 col-md-6 mb-3">
        <div class="card stats-card primary h-100">
            <div class="card-body">
                <div class="stats-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stats-number text-primary"><?php echo $stats['total_produits'] ?? 0; ?></div>
                <div class="stats-label">Total Produits</div>
            </div>
        </div>
    </div>
    
    <?php if ($isAdmin || $isGestionnaire): ?>
    <div class="col-xl-3 col-lg-3 col-md-6 mb-3">
        <div class="card stats-card success h-100">
            <div class="card-body">
                <div class="stats-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stats-number text-success"><?php echo formatPrice($stats['valeur_stock'] ?? 0); ?></div>
                <div class="stats-label">Valeur du Stock</div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="col-xl-3 col-lg-3 col-md-6 mb-3">
        <div class="card stats-card warning h-100">
            <div class="card-body">
                <div class="stats-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stats-number text-warning"><?php echo $stats['produits_alerte'] ?? 0; ?></div>
                <div class="stats-label">Alertes Stock</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-3 col-md-6 mb-3">
        <div class="card stats-card h-100" style="border-left-color: #6f42c1;">
            <div class="card-body">
                <div class="stats-icon" style="color: #6f42c1;">
                    <i class="fas fa-tags"></i>
                </div>
                <div class="stats-number" style="color: #6f42c1;"><?php echo $stats['total_categories'] ?? 0; ?></div>
                <div class="stats-label">Catégories</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-3 col-md-6 mb-3">
        <div class="card stats-card h-100" style="border-left-color: #fd7e14;">
            <div class="card-body">
                <div class="stats-icon" style="color: #fd7e14;">
                    <i class="fas fa-truck"></i>
                </div>
                <div class="stats-number" style="color: #fd7e14;"><?php echo $stats['total_fournisseurs'] ?? 0; ?></div>
                <div class="stats-label">Fournisseurs</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-3 col-md-6 mb-3">
        <div class="card stats-card h-100" style="border-left-color: #20c997;">
            <div class="card-body">
                <div class="stats-icon" style="color: #20c997;">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stats-number" style="color: #20c997;"><?php echo $stats['total_clients'] ?? 0; ?></div>
                <div class="stats-label">Clients</div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-lg-3 col-md-6 mb-3">
        <div class="card stats-card h-100" style="border-left-color: #dc3545;">
            <div class="card-body">
                <div class="stats-icon" style="color: #dc3545;">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <div class="stats-number" style="color: #dc3545;"><?php echo $stats['mouvements_semaine'] ?? 0; ?></div>
                <div class="stats-label">Mouvements (7j)</div>
            </div>
        </div>
    </div>
</div>

<?php if ($isAdmin || $isGestionnaire): ?>
<!-- Graphical Stats -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">
                <h5><i class="fas fa-chart-line text-primary me-2"></i>Activité des 7 derniers jours</h5>
            </div>
            <div class="card-body p-2">
                <div class="chart-container">
                    <canvas id="mouvementsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h5><i class="fas fa-chart-pie text-info me-2"></i>Stock par Catégorie</h5>
            </div>
            <div class="card-body p-2">
                <div class="chart-container">
                    <canvas id="categoriesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Alerts and Recent Movements -->
<div class="row">
    <!-- Produits en alerte -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5><i class="fas fa-exclamation-triangle text-warning me-2"></i>Produits en alerte de stock</h5>
                <a href="produits.php?alerte=1" class="btn btn-sm btn-outline-warning">Voir tout</a>
            </div>
            <div class="card-body">
                <?php if (empty($produitsAlerte)): ?>
                    <div class="alert alert-success mb-0">
                        <i class="fas fa-check-circle me-2"></i>Aucun produit en alerte de stock.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th>Catégorie</th>
                                    <th>Stock</th>
                                    <th>Seuil</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($produitsAlerte, 0, 5) as $produit): ?>
                                <tr>
                                    <td><?php echo e($produit['designation']); ?></td>
                                    <td><?php echo e($produit['categorie_nom'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge badge-danger"><?php echo $produit['quantiteStock']; ?></span>
                                    </td>
                                    <td><?php echo $produit['seuilAlerte']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Derniers mouvements -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5><i class="fas fa-history text-info me-2"></i>Derniers mouvements</h5>
                <a href="historique.php" class="btn btn-sm btn-outline-info">Voir tout</a>
            </div>
            <div class="card-body">
                <?php if (empty($derniersMouvements)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle me-2"></i>Aucun mouvement enregistré.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Produit</th>
                                    <th>Type</th>
                                    <th>Qté</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($derniersMouvements as $mouvement): ?>
                                <tr>
                                    <td><?php echo formatDate($mouvement['date_mouvement'], 'd/m/Y H:i'); ?></td>
                                    <td><?php echo e($mouvement['nom_produit']); ?></td>
                                    <td>
                                        <?php if ($mouvement['type_mouvement'] == 'entree'): ?>
                                            <span class="badge badge-success"><i class="fas fa-arrow-down"></i> Entrée</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger"><i class="fas fa-arrow-up"></i> Sortie</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $mouvement['quantite']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-bolt text-primary me-2"></i>Actions rapides</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php if ($isAdmin || $isGestionnaire): ?>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <a href="produits.php?action=add" class="btn btn-outline-primary w-100 py-3">
                            <i class="fas fa-plus-circle fa-2x mb-2 d-block"></i>
                            Nouveau Produit
                        </a>
                    </div>
                    <?php endif; ?>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <a href="entrees.php?action=add" class="btn btn-outline-success w-100 py-3">
                            <i class="fas fa-arrow-down fa-2x mb-2 d-block"></i>
                            Entrée Stock
                        </a>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <a href="sorties.php?action=add" class="btn btn-outline-danger w-100 py-3">
                            <i class="fas fa-arrow-up fa-2x mb-2 d-block"></i>
                            Sortie Stock
                        </a>
                    </div>
                    <?php if ($isAdmin || $isGestionnaire): ?>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <a href="commandes.php?action=add" class="btn btn-outline-info w-100 py-3">
                            <i class="fas fa-shopping-cart fa-2x mb-2 d-block"></i>
                            Nouvelle Commande
                        </a>
                    </div>
                    <?php endif; ?>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <a href="bons_commande.php?action=add" class="btn btn-outline-warning w-100 py-3">
                            <i class="fas fa-file-invoice fa-2x mb-2 d-block"></i>
                            Bon de Commande
                        </a>
                    </div>
                    <div class="col-lg-2 col-md-4 col-6 mb-3">
                        <a href="historique.php" class="btn btn-outline-secondary w-100 py-3">
                            <i class="fas fa-chart-bar fa-2x mb-2 d-block"></i>
                            Rapports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($isAdmin || $isGestionnaire): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Graphique des mouvements (Barres)
    const ctxMouv = document.getElementById('mouvementsChart').getContext('2d');
    new Chart(ctxMouv, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_column($statsMouvements, 'date')); ?>,
            datasets: [{
                label: 'Entrées',
                data: <?php echo json_encode(array_column($statsMouvements, 'entrees')); ?>,
                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                borderColor: '#28a745',
                borderWidth: 1
            }, {
                label: 'Sorties',
                data: <?php echo json_encode(array_column($statsMouvements, 'sorties')); ?>,
                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                borderColor: '#dc3545',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false, // Désactive l'animation interne de Chart.js
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Graphique des catégories (Doughnut)
    const ctxCat = document.getElementById('categoriesChart').getContext('2d');
    new Chart(ctxCat, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($statsCategories, 'libelle')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($statsCategories, 'total')); ?>,
                backgroundColor: [
                    '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796'
                ],
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false, // Désactive l'animation interne de Chart.js
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>
<?php endif; ?>

<script>
    // Rafraîchissement automatique toutes les 5 minutes (300 000 millisecondes)
    setTimeout(function() {
        window.location.reload();
    }, 300000);
</script>

<?php require_once 'includes/footer.php'; ?>
