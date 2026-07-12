# UP-STOCK - Système de Gestion de Stock

Un système complet de gestion de stock (UP-STOCK) développé en PHP avec MySQL.

## Fonctionnalités

### Gestion des Utilisateurs

- **Authentification** sécurisée avec sessions
- **3 rôles** : Administrateur, Gestionnaire, Magasinier
- Gestion des profils et changement de mot de passe

### Gestion du Stock

- **Produits** : CRUD complet avec code-barres, prix, quantité, seuil d'alerte
- **Intelligence métier** : Cumul automatique des quantités lors de l'ajout d'un produit déjà existant (par désignation)
- **Catégories** : Organisation des produits par catégorie
- **Entrées de stock** : Réception de marchandises avec traçabilité
- **Sorties de stock** : Expéditions avec suivi
- **Historique complet** de tous les mouvements

### Gestion Commerciale

- **Clients** : Base de données clients
- **Fournisseurs** : Gestion des fournisseurs avec délais de livraison
- **Commandes clients** : Création et suivi des commandes
- **Bons de commande fournisseurs** : Gestion des achats

### Tableau de Bord

- Statistiques en temps réel
- Alertes de stock
- Derniers mouvements
- Actions rapides

## Structure de la Base de Données

Le système comprend 13 tables principales :

1. `utilisateur` - Gestion des utilisateurs
2. `categorie` - Catégories de produits
3. `produit` - Référentiel produits
4. `fournisseur` - Fournisseurs
5. `client` - Clients
6. `commande` - Commandes clients
7. `ligne_commande` - Lignes de commande
8. `bon_commande` - Bons de commande fournisseurs
9. `ligne_bc` - Lignes de BC
10. `bon_reapprovisionnement` - Bons de réapprovisionnement
11. `entree_stock` - Entrées de stock
12. `sortie_stock` - Sorties de stock
13. `historique_stock` - Historique des mouvements

## Installation

### Prérequis

- XAMPP (PHP 7.4+ et MySQL)
- Navigateur web moderne

### Étapes d'installation

1. **Déploiement Local**

   ```
   Copier le dossier 'gestion_stock' dans C:\xampp\htdocs\
   ```

2. **Base de Données (phpMyAdmin)**
   - Ouvrir phpMyAdmin (http://localhost/phpmyadmin)
   - Importer le fichier `database.sql`
   - Ou exécuter : `http://localhost/gestion_stock/database.sql`

3. **Configuration (optionnel)**
   - Modifier `includes/config.php` si nécessaire :
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'gestion_stock');
     define('DB_USER', 'root');
     define('DB_PASS', '');  // Laisser vide par défaut pour XAMPP
     ```

4. **Accéder à l'application**
   ```
   http://localhost/gestion_stock/
   ```

### Identifiants par défaut 

| Login   | Mot de passe | Rôle           |
| ------- | ------------ | -------------- |
| admin   | password     | Administrateur |
| manager | password     | Gestionnaire   |
| stock   | password     | Magasinier     |

## Utilisation

### Connexion

1. Accéder à la page de login
2. Entrer les identifiants
3. Le tableau de bord s'affiche avec les statistiques

### Navigation

- **Sidebar gauche** : Menu principal
- **Topbar** : Informations utilisateur
- **Tableau de bord** : Vue d'ensemble du stock

### Gestion des Produits

1. Aller dans "Produits"
2. Cliquer sur "Nouveau" pour ajouter
3. Remplir les informations (désignation, prix, stock, seuil d'alerte)
4. Enregistrer

### Entrées/Sorties de Stock

1. Aller dans "Entrées Stock" ou "Sorties Stock"
2. Sélectionner le produit
3. Indiquer la quantité
4. Optionnel : lier à un bon de commande ou une commande
5. Enregistrer

### Commandes Clients

1. Aller dans "Commandes"
2. Cliquer sur "Nouvelle"
3. Sélectionner le client
4. Ajouter les produits avec quantités
5. Créer la commande
6. Suivre le statut (En attente → Validée → En cours → Expédiée → Livrée)

## Rôles et Permissions

### Administrateur

- Accès complet à toutes les fonctionnalités
- Gestion des utilisateurs
- Gestion des catégories

### Gestionnaire

- Gestion des produits, clients, fournisseurs
- Gestion des commandes
- Bons de commande fournisseurs
- Consultation des rapports

### Magasinier

- Entrées et sorties de stock
- Consultation de l'historique
- Vérification des produits
- Consultation du stock

## Fonctionnalités Avancées

### Alertes de Stock

- Les produits dont le stock est inférieur au seuil d'alerte sont signalés
- Visible sur le tableau de bord

### Historique Complet

- Tous les mouvements de stock sont tracés
- Stock avant/après chaque opération
- Utilisateur et date de l'opération

### Export CSV

- Export de l'historique des mouvements
- Filtres par date, type, produit

### Code-barres

- Génération automatique EAN-13
- Recherche par code-barres

## Sécurité

- Mots de passe hashés (bcrypt)
- Protection contre les injections SQL (PDO prepared statements)
- Sessions sécurisées
- Vérification des permissions par rôle
- Protection CSRF sur les formulaires critiques

## Technologies Utilisées

- **Backend** : PHP 7.4+
- **Base de données** : MySQL 5.7+
- **Frontend** : HTML5, CSS3, JavaScript
- **Framework CSS** : Bootstrap 5
- **Icônes** : Font Awesome 6
- **Police** : Nunito (Google Fonts)

## Support

Pour toute question ou problème, veuillez consulter la documentation ou contacter l'administrateur système.

## Licence

Ce projet est développé dans un cadre éducatif.
