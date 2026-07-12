<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Si envoi de formulaire
    $db = getDB(); // Connexion DB
    
    if (isset($_POST['save_client'])) { // Si bouton "Enregistrer" cliqué
        $data = [ // Prépare les données
            'codeclient' => trim($_POST['codeclient']), // Supprime les espaces inutiles
            'prenom' => trim($_POST['prenom']), 
            'nom' => trim($_POST['nom']), 
            'adresse' => trim($_POST['adresse']),
            'codepostal' => trim($_POST['codepostal']),
            'ville' => trim($_POST['ville']),
            'telephone' => trim($_POST['telephone']),
            'email' => trim($_POST['email'])
        ];
        
        if (empty($data['codeclient']) || empty($data['nom'])) { // Vérification minimale
            $_SESSION['error'] = "Le code et le nom sont obligatoires."; 
        } else {
            try {
                if ($id > 0) { // Si ID présent, c'est une modification
                    $stmt = $db->prepare("UPDATE client SET 
                        codeclient = ?, prenom = ?, nom = ?, adresse = ?, 
                        codepostal = ?, ville = ?, telephone = ?, email = ? 
                        WHERE id_client = ?");
                    $stmt->execute([ // Exécute l'UPDATE
                        $data['codeclient'], $data['prenom'], $data['nom'], $data['adresse'],
                        $data['codepostal'], $data['ville'], $data['telephone'], $data['email'], $id
                    ]);
                    $_SESSION['success'] = "Client mis à jour avec succès.";
                } else { // Sinon c'est un nouveau client
                    $stmt = $db->prepare("INSERT INTO client 
                        (codeclient, prenom, nom, adresse, codepostal, ville, telephone, email) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([ // Exécute l'INSERT
                        $data['codeclient'], $data['prenom'], $data['nom'], $data['adresse'],
                        $data['codepostal'], $data['ville'], $data['telephone'], $data['email']
                    ]);
                    $_SESSION['success'] = "Client créé avec succès.";
                }
                
                header('Location: clients.php');
                exit();
            } catch (PDOException $e) {
                $_SESSION['error'] = "Erreur: " . $e->getMessage();
            }
        }
    }
}

// Suppression
if ($action === 'delete' && $id > 0) {
    if (deleteById('client', $id, 'id_client')) {
        $_SESSION['success'] = "Client supprimé avec succès.";
    } else {
        $_SESSION['error'] = "Impossible de supprimer ce client.";
    }
    header('Location: clients.php');
    exit();
}

// Récupérer les données
if ($action === 'edit' && $id > 0) {
    $client = getById('client', $id, 'id_client');
    if (!$client) {
        $_SESSION['error'] = "Client non trouvé.";
        header('Location: clients.php');
        exit();
    }
}

// Liste des clients
$clients = getAll('client', 'nom');

$pageTitle = 'Gestion des Clients';
require_once 'includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Formulaire -->
<div class="card">
    <div class="card-header">
        <h5><?php echo $action === 'add' ? 'Nouveau Client' : 'Modifier Client'; ?></h5>
        <a href="clients.php" class="btn btn-sm btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Retour
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="codeclient" class="form-label">Code Client *</label>
                    <input type="text" class="form-control" id="codeclient" name="codeclient" 
                           value="<?php echo $client['codeclient'] ?? 'C' . date('Y') . strtoupper(substr(uniqid(), -4)); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="nom" class="form-label">Nom *</label>
                    <input type="text" class="form-control" id="nom" name="nom" 
                           value="<?php echo $client['nom'] ?? ''; ?>" required>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="prenom" class="form-label">Prénom</label>
                    <input type="text" class="form-control" id="prenom" name="prenom" 
                           value="<?php echo $client['prenom'] ?? ''; ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="text" class="form-control" id="telephone" name="telephone" 
                           value="<?php echo $client['telephone'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?php echo $client['email'] ?? ''; ?>">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="codepostal" class="form-label">Code Postal</label>
                    <input type="text" class="form-control" id="codepostal" name="codepostal" 
                           value="<?php echo $client['codepostal'] ?? ''; ?>">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label for="ville" class="form-label">Ville</label>
                    <input type="text" class="form-control" id="ville" name="ville" 
                           value="<?php echo $client['ville'] ?? ''; ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label for="adresse" class="form-label">Adresse</label>
                    <textarea class="form-control" id="adresse" name="adresse" rows="2"><?php echo $client['adresse'] ?? ''; ?></textarea>
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" name="save_client" class="btn btn-primary">
                    <i class="fas fa-save me-1"></i>Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Liste des clients -->
<div class="card">
    <div class="card-header">
        <h5>Liste des Clients</h5>
        <a href="clients.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Nouveau
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>Ville</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $c): ?>
                    <tr>
                        <td><code><?php echo e($c['codeclient']); ?></code></td>
                        <td><?php echo e($c['nom']); ?></td>
                        <td><?php echo e($c['prenom']); ?></td>
                        <td><?php echo e($c['telephone']); ?></td>
                        <td><?php echo e($c['email']); ?></td>
                        <td><?php echo e($c['ville']); ?></td>
                        <td>
                            <a href="clients.php?action=edit&id=<?php echo $c['id_client']; ?>" class="btn btn-sm btn-info btn-action" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="clients.php?action=delete&id=<?php echo $c['id_client']; ?>" 
                               class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($clients)): ?>
            <div class="alert alert-info">Aucun client trouvé.</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
