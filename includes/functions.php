<?php
/**
 * Fonctions utilitaires du système
 */

require_once __DIR__ . '/database.php'; // Inclut la connexion DB pour que les fonctions l'utilisent

// ==================== AUTHENTIFICATION ====================

/**
 * Vérifier si l'utilisateur est connecté
 */
function isLoggedIn() { // Fonction pour tester la connexion
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']); // Retourne vrai si l'ID utilisateur est en session
}

/**
 * Vérifier le rôle de l'utilisateur
 */
function hasRole($role) { // Fonction pour vérifier les permissions
    return isset($_SESSION['user_role']) && // Vérifie si le rôle existe en session
        strtolower(trim($_SESSION['user_role'])) === strtolower(trim($role)); // Compare avec le rôle attendu (sans casse)
}

/**
 * Rediriger si non connecté
 */
function requireLogin() { // Sécurité de base
    if (!isLoggedIn()) { // Si non connecté
        $_SESSION['error'] = "Vous devez être connecté pour accéder à cette page."; // Prépare le message d'erreur
        header('Location: login.php'); // Redirige vers la page de login
        exit(); // Arrête l'exécution
    }
}

/**
 * Rediriger si pas le bon rôle
 */
function requireRole($role) { // Sécurité par rôle
    requireLogin(); // Vérifie d'abord la connexion
    if (!hasRole($role) && !hasRole('administrateur')) { // Si l'utilisateur n'a pas le rôle requis (et n'est pas admin)
        $_SESSION['error'] = "Vous n'avez pas les droits pour accéder à cette page."; // Message d'erreur
        header('Location: index.php'); // Redirige vers l'accueil
        exit(); // Arrête l'exécution
    }
}

/**
 * Connexion utilisateur
 */
function login($login, $password) { // Tente de connecter l'utilisateur
    $db = getDB(); // Récupère la connexion
    $login = strtolower(trim($login)); // Nettoie le login saisi
    $stmt = $db->prepare("SELECT * FROM utilisateur WHERE LOWER(login) = ? AND statut = 1"); // Prépare la requête SQL
    $stmt->execute([$login]); // Exécute avec le login
    $user = $stmt->fetch(); // Récupère les données trouvées

    if ($user && password_verify($password, $user['password'])) { // Si user existe et MDP correspond (haché)
        $_SESSION['user_id'] = $user['id_utilisateur']; // Stocke l'ID en session
        $_SESSION['user_login'] = $user['login']; // Stocke le login
        $_SESSION['user_nom'] = $user['nom']; // Stocke le nom
        $_SESSION['user_prenom'] = $user['prenom']; // Stocke le prénom
        $_SESSION['user_role'] = $user['role']; // Stocke le rôle (ex: admin)
        $_SESSION['user_email'] = $user['email']; // Stocke l'email
        return true; // Connexion réussie
    }
    return false; // Échec de connexion
}

/**
 * Déconnexion utilisateur
 */
function logout() {
    session_destroy();
    header('Location: login.php');
    exit();
}

// ==================== FONCTIONS CRUD ====================

/**
 * Récupérer tous les enregistrements d'une table
 */
function getAll($table, $orderBy = 'id', $order = 'DESC') {
    $db = getDB();
    $allowedTables = [
        'utilisateur', 'categorie', 'produit', 'fournisseur', 
        'client', 'commande', 'bon_commande', 'entree_stock', 
        'sortie_stock', 'facture', 'bon_reapprovisionnement', 
        'historique_stock'
    ];
    
    if (!in_array($table, $allowedTables)) {
        return [];
    }
    
    $stmt = $db->query("SELECT * FROM $table ORDER BY $orderBy $order");
    return $stmt->fetchAll();
}

/**
 * Récupérer un enregistrement par ID
 */
function getById($table, $id, $idField = 'id') {
    $db = getDB();
    $allowedTables = [
        'utilisateur', 'categorie', 'produit', 'fournisseur', 
        'client', 'commande', 'bon_commande', 'entree_stock', 
        'sortie_stock', 'facture', 'bon_reapprovisionnement', 
        'historique_stock'
    ];
    
    if (!in_array($table, $allowedTables)) {
        return null;
    }
    
    $stmt = $db->prepare("SELECT * FROM $table WHERE $idField = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Supprimer un enregistrement
 */
function deleteById($table, $id, $idField = 'id') {
    $db = getDB();
    $allowedTables = [
        'utilisateur', 'categorie', 'produit', 'fournisseur', 
        'client', 'commande', 'bon_commande', 'entree_stock', 
        'sortie_stock', 'facture', 'bon_reapprovisionnement'
    ];
    
    if (!in_array($table, $allowedTables)) {
        return false;
    }
    
    try {
        $stmt = $db->prepare("DELETE FROM $table WHERE $idField = ?");
        return $stmt->execute([$id]);
    } catch (PDOException $e) {
        return false;
    }
}

// ==================== FONCTIONS PRODUITS ====================

/**
 * Récupérer les produits avec leur catégorie
 */
function getProduitsWithCategorie() {
    $db = getDB();
    $stmt = $db->query("SELECT p.*, c.libelle as categorie_nom 
                        FROM produit p 
                        LEFT JOIN categorie c ON p.id_categorie = c.id_categorie 
                        ORDER BY p.designation");
    return $stmt->fetchAll();
}

/**
 * Récupérer les produits en alerte de stock
 */
function getProduitsAlerte() {
    $db = getDB();
    $stmt = $db->query("SELECT p.*, c.libelle as categorie_nom 
                        FROM produit p 
                        LEFT JOIN categorie c ON p.id_categorie = c.id_categorie 
                        WHERE p.quantiteStock <= p.seuilAlerte
                        ORDER BY (p.seuilAlerte - p.quantiteStock) DESC");
    return $stmt->fetchAll();
}

/**
 * Mettre à jour le stock d'un produit
 */
function updateStock($id_produit, $quantite, $type = 'entree', $id_utilisateur = null, $reference = null) {
    $db = getDB();
    $transactionStarted = false;

    try {
        if (!$db->inTransaction()) {
            $db->beginTransaction();
            $transactionStarted = true;
        }
        
        // Récupérer le stock actuel
        $stmt = $db->prepare("SELECT quantiteStock FROM produit WHERE id_produit = ?");
        $stmt->execute([$id_produit]);
        $produit = $stmt->fetch();
        
        if (!$produit) {
            return false;
        }
        
        $stockAvant = $produit['quantiteStock'];
        
        if ($type === 'entree') {
            $stockApres = $stockAvant + $quantite;
        } else {
            $stockApres = $stockAvant - $quantite;
            if ($stockApres < 0) {
                return false;
            }
        }
        
        // Mettre à jour le stock
        $stmt = $db->prepare("UPDATE produit SET quantiteStock = ? WHERE id_produit = ?");
        $stmt->execute([$stockApres, $id_produit]);
        
        // Enregistrer dans l'historique
        $stmt = $db->prepare("INSERT INTO historique_stock 
            (id_produit, type_mouvement, quantite, stock_avant, stock_apres, id_utilisateur, reference_document) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_produit, $type, $quantite, $stockAvant, $stockApres, $id_utilisateur, $reference]);
        
        if ($transactionStarted) {
            $db->commit();
        }
        return true;
    } catch (PDOException $e) {
        if ($transactionStarted && $db->inTransaction()) {
            $db->rollBack();
        }
        throw $e; // Propager l'erreur pour que le script appelant la gère
    }
}

// ==================== FONCTIONS STATISTIQUES ====================

/**
 * Statistiques du tableau de bord
 */
function getDashboardStats() {
    $db = getDB();
    $stats = [];
    
    // Nombre total de produits
    $stmt = $db->query("SELECT COUNT(*) as total FROM produit");
    $stats['total_produits'] = $stmt->fetch()['total'];
    
    // Valeur totale du stock
    $stmt = $db->query("SELECT SUM(quantiteStock * prixunitaire) as valeur FROM produit");
    $stats['valeur_stock'] = $stmt->fetch()['valeur'] ?: 0;
    
    // Produits en alerte
    $stmt = $db->query("SELECT COUNT(*) as total FROM produit WHERE quantiteStock <= seuilAlerte");
    $stats['produits_alerte'] = $stmt->fetch()['total'];
    
    // Total des catégories
    $stmt = $db->query("SELECT COUNT(*) as total FROM categorie");
    $stats['total_categories'] = $stmt->fetch()['total'];
    
    // Total des fournisseurs
    $stmt = $db->query("SELECT COUNT(*) as total FROM fournisseur");
    $stats['total_fournisseurs'] = $stmt->fetch()['total'];
    
    // Total des clients
    $stmt = $db->query("SELECT COUNT(*) as total FROM client");
    $stats['total_clients'] = $stmt->fetch()['total'];
    
    // Commandes en cours
    $stmt = $db->query("SELECT COUNT(*) as total FROM commande WHERE statut IN ('en_attente', 'en_cours')");
    $stats['commandes_en_cours'] = $stmt->fetch()['total'];
    
    // Mouvements récents
    $stmt = $db->query("SELECT COUNT(*) as total FROM historique_stock WHERE date_mouvement >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stats['mouvements_semaine'] = $stmt->fetch()['total'];
    
    return $stats;
}

/**
 * Récupérer les derniers mouvements de stock
 */
function getDerniersMouvements($limit = 10) {
    $db = getDB();
    $stmt = $db->prepare("SELECT h.*, p.designation as nom_produit, u.nom as nom_utilisateur, u.prenom as prenom_utilisateur
                          FROM historique_stock h
                          JOIN produit p ON h.id_produit = p.id_produit
                          LEFT JOIN utilisateur u ON h.id_utilisateur = u.id_utilisateur
                          ORDER BY h.date_mouvement DESC
                          LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * Récupérer la répartition du stock par catégorie pour le graphique
 */
function getStatsStockParCategorie() {
    $db = getDB();
    $stmt = $db->query("SELECT c.libelle, COALESCE(SUM(p.quantiteStock), 0) as total 
                        FROM categorie c 
                        LEFT JOIN produit p ON c.id_categorie = p.id_categorie 
                        GROUP BY c.id_categorie 
                        ORDER BY c.libelle -- Ajout d'un tri pour une cohérence
                        LIMIT 10"); 
    return $stmt->fetchAll();
}

/**
 * Récupérer l'évolution des mouvements sur les 7 derniers jours
 */
function getStatsMouvementsSeptJours() {
    $db = getDB();
    $stmt = $db->query("SELECT DATE(date_mouvement) as date, 
                        SUM(CASE WHEN type_mouvement = 'entree' THEN quantite ELSE 0 END) as entrees,
                        SUM(CASE WHEN type_mouvement = 'sortie' THEN quantite ELSE 0 END) as sorties
                        FROM historique_stock 
                        WHERE date_mouvement >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                        GROUP BY DATE(date_mouvement)
                        ORDER BY date ASC");
    return $stmt->fetchAll();
}

// ==================== FONCTIONS UTILITAIRES ====================

/**
 * Générer un numéro de référence unique
 */
function generateReference($prefix, $table, $field) {
    $db = getDB();
    $year = date('Y');
    $random = strtoupper(substr(uniqid(), -6));
    $reference = $prefix . '-' . $year . '-' . $random;
    
    // Vérifier si la référence existe déjà
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM $table WHERE $field = ?");
    $stmt->execute([$reference]);
    
    if ($stmt->fetch()['count'] > 0) {
        return generateReference($prefix, $table, $field);
    }
    
    return $reference;
}

/**
 * Formater un prix
 */
function formatPrice($price) {
    return number_format($price, 2, ',', ' ') . ' FCFA';
}

/**
 * Formater une date
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    return date($format, strtotime($date));
}

/**
 * Afficher un message flash
 */
function showFlashMessage() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
        echo $_SESSION['success'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['success']);
    }
    
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
        echo $_SESSION['error'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['error']);
    }
}

/**
 * Sécuriser une chaîne
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Générer un code barre EAN-13
 */
function generateBarcode() {
    $prefix = '200';
    $random = str_pad(mt_rand(0, 999999999), 9, '0', STR_PAD_LEFT);
    $barcode = $prefix . $random;
    
    // Calcul de la clé de contrôle
    $sum = 0;
    for ($i = 0; $i < 12; $i++) {
        $sum += ($i % 2 === 0) ? $barcode[$i] : $barcode[$i] * 3;
    }
    $checkDigit = (10 - ($sum % 10)) % 10;
    
    return $barcode . $checkDigit;
}
