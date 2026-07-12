<?php
/**
 * Configuration de la base de données
 * UP-STOCK - Système de Gestion de Stock
 */

define('DB_HOST', 'localhost'); // Adresse du serveur de base de données (ici en local)
define('DB_NAME', 'gestion_stock'); // Nom de la base de données à utiliser
define('DB_USER', 'root'); // Identifiant par défaut sur XAMPP
define('DB_PASS', ''); // Pas de mot de passe par défaut sur XAMPP
define('DB_CHARSET', 'utf8mb4'); // Encodage des caractères pour supporter les accents et emojis

// Configuration de l'application
define('APP_NAME', 'UP-STOCK'); // Nom de l'application affiché dans l'interface
define('APP_VERSION', '1.0.0'); // Version du logiciel
define('BASE_URL', 'http://localhost/gestion_stock/'); // URL locale
define('UPLOAD_PATH', __DIR__ . '/../uploads/'); // Chemin dossier pour stocker des fichiers téléchargés

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) { // Vérifie si une session PHP est déjà active
    session_start(); // Démarre la session si elle n'existe pas (nécessaire pour le login)
}

// Gestion des erreurs
define('DEBUG_MODE', true); // Variable pour activer/désactiver l'affichage des erreurs

if (DEBUG_MODE) { // Si on est en mode debug
    ini_set('display_errors', 1); // Affiche les erreurs sur la page
    ini_set('display_startup_errors', 1); // Affiche les erreurs liées au démarrage de PHP
    error_reporting(E_ALL); // Rapporte tous les types d'erreurs (Notice, Warning, etc.)
} else { // Si on est en production
    ini_set('display_errors', 0); // Masque les erreurs aux utilisateurs
    error_reporting(0); // Désactive le rapport d'erreurs
}

// Fuseau horaire
date_default_timezone_set('Europe/Paris'); // Définit l'heure par défaut du système
