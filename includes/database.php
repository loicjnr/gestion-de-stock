<?php
/**
 * Connexion à la base de données avec PDO
 */

require_once __DIR__ . '/config.php'; // Inclut les paramètres de connexion (DB_HOST, etc.)

class Database { // Classe pour gérer la base de données
    private static $instance = null; // Contiendra l'unique exemplaire de la classe
    private $pdo; // Contiendra l'objet de connexion PDO

    private function __construct() { // Constructeur privé : empêche de faire "new Database()" ailleurs
        try { // Tente de se connecter
            $dsn = "mysql:host=" . DB_HOST . ";port=3306;dbname=" . DB_NAME . ";charset=" . DB_CHARSET; // Format de l'URL de connexion
            $options = [ // Configuration de la connexion
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Lance une erreur si la requête SQL est mauvaise
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Récupère les données sous forme de tableau (clé => valeur)
                PDO::ATTR_EMULATE_PREPARES => false, // Utilise les vraies requêtes préparées de MySQL (plus sûr)
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options); // Crée la connexion
        } catch (PDOException $e) { // Si la connexion échoue
            die("Erreur de connexion à la base de données: " . $e->getMessage()); // Arrête tout et affiche l'erreur
        }
    }

    public static function getInstance() { // Méthode pour obtenir l'instance unique
        if (self::$instance === null) { // Si aucune connexion n'a encore été créée
            self::$instance = new self(); // On crée l'instance
        }
        return self::$instance; // On retourne l'instance
    }

    public function getConnection() { // Méthode pour récupérer l'objet de connexion PDO
        return $this->pdo; // Retourne l'objet PDO utilisable pour les requêtes
    }
}

// Fonction helper pour obtenir la connexion
function getDB() { // Plus simple à appeler que toute la classe
    return Database::getInstance()->getConnection(); // Renvoie l'objet PDO
}
