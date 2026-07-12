-- =====================================================
-- Système de Gestion de Stock - Base de données
-- =====================================================

-- =====================================================
-- Table: utilisateur
-- =====================================================
CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    tel VARCHAR(20),
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut BOOLEAN DEFAULT TRUE,
    role ENUM('administrateur', 'gestionnaire', 'magasinier') DEFAULT 'magasinier',
    INDEX idx_login (login),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: categorie
-- =====================================================
CREATE TABLE categorie (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    description TEXT,
    code_rayon VARCHAR(20),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code_rayon (code_rayon)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: fournisseur
-- =====================================================
CREATE TABLE fournisseur (
    id_fournisseur INT AUTO_INCREMENT PRIMARY KEY,
    code_fournisseur VARCHAR(50) NOT NULL UNIQUE,
    nom_societe VARCHAR(150) NOT NULL,
    contact_nom VARCHAR(100),
    adresse TEXT,
    tel VARCHAR(20),
    email VARCHAR(150),
    delai_moyen_livraison INT DEFAULT 7,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code_fournisseur (code_fournisseur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: client
-- =====================================================
CREATE TABLE client (
    id_client INT AUTO_INCREMENT PRIMARY KEY,
    codeclient VARCHAR(50) NOT NULL UNIQUE,
    prenom VARCHAR(100) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    adresse TEXT,
    codepostal VARCHAR(10),
    ville VARCHAR(100),
    telephone VARCHAR(20),
    email VARCHAR(150),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_codeclient (codeclient)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: produit
-- =====================================================
CREATE TABLE produit (
    id_produit INT AUTO_INCREMENT PRIMARY KEY,
    designation VARCHAR(200) NOT NULL,
    description TEXT,
    prixunitaire DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantiteStock INT NOT NULL DEFAULT 0,
    seuilAlerte INT NOT NULL DEFAULT 10,
    id_categorie INT,
    codebarre VARCHAR(50),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_categorie) REFERENCES categorie(id_categorie) ON DELETE SET NULL,
    INDEX idx_codebarre (codebarre),
    INDEX idx_categorie (id_categorie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: commande
-- =====================================================
CREATE TABLE commande (
    id_commande INT AUTO_INCREMENT PRIMARY KEY,
    numerocommande VARCHAR(50) NOT NULL UNIQUE,
    datecommande DATETIME DEFAULT CURRENT_TIMESTAMP,
    montant_total DECIMAL(12,2) DEFAULT 0.00,
    statut ENUM('en_attente', 'validee', 'en_cours', 'expediee', 'livree', 'annulee') DEFAULT 'en_attente',
    adresselivraison TEXT,
    id_client INT,
    id_utilisateur INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_client) REFERENCES client(id_client) ON DELETE SET NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    INDEX idx_numerocommande (numerocommande),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: ligne_commande
-- =====================================================
CREATE TABLE ligne_commande (
    id_ligne INT AUTO_INCREMENT PRIMARY KEY,
    id_commande INT NOT NULL,
    id_produit INT NOT NULL,
    quantiteCommandee INT NOT NULL DEFAULT 1,
    prixUnitaire DECIMAL(10,2) NOT NULL,
    remise_ligne DECIMAL(5,2) DEFAULT 0.00,
    FOREIGN KEY (id_commande) REFERENCES commande(id_commande) ON DELETE CASCADE,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE CASCADE,
    INDEX idx_commande (id_commande)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: bon_commande
-- =====================================================
CREATE TABLE bon_commande (
    id_bc INT AUTO_INCREMENT PRIMARY KEY,
    ref_bc VARCHAR(50) NOT NULL UNIQUE,
    date_emission DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_fournisseur INT NOT NULL,
    montantEstime DECIMAL(12,2) DEFAULT 0.00,
    statutValidation ENUM('en_attente', 'validee', 'refusee') DEFAULT 'en_attente',
    delai_livraisonPrevu INT DEFAULT 7,
    id_utilisateur INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_fournisseur) REFERENCES fournisseur(id_fournisseur) ON DELETE CASCADE,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    INDEX idx_ref_bc (ref_bc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: ligne_bc
-- =====================================================
CREATE TABLE ligne_bc (
    id_ligne_bc INT AUTO_INCREMENT PRIMARY KEY,
    id_bc INT NOT NULL,
    id_produit INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1,
    prix_estime DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_bc) REFERENCES bon_commande(id_bc) ON DELETE CASCADE,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: bon_reapprovisionnement
-- =====================================================
CREATE TABLE bon_reapprovisionnement (
    id_reappro INT AUTO_INCREMENT PRIMARY KEY,
    dateDemande DATETIME DEFAULT CURRENT_TIMESTAMP,
    niveauUrgence INT DEFAULT 1,
    quantiteDemande INT NOT NULL,
    auteurDemande VARCHAR(100),
    etat_reappro ENUM('en_attente', 'validee', 'commandee', 'recue') DEFAULT 'en_attente',
    id_produit INT NOT NULL,
    id_utilisateur INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE CASCADE,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: ligne_reapprovisionnement
-- =====================================================
CREATE TABLE ligne_reapprovisionnement (
    id_ligne_reappro INT AUTO_INCREMENT PRIMARY KEY,
    id_reappro INT NOT NULL,
    id_produit INT NOT NULL,
    quantiteACommander INT NOT NULL,
    quantite_recue INT DEFAULT 0,
    FOREIGN KEY (id_reappro) REFERENCES bon_reapprovisionnement(id_reappro) ON DELETE CASCADE,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: entree_stock
-- =====================================================
CREATE TABLE entree_stock (
    id_entree INT AUTO_INCREMENT PRIMARY KEY,
    date_reception DATETIME DEFAULT CURRENT_TIMESTAMP,
    quantite_recue INT NOT NULL,
    numero_lot VARCHAR(50),
    emplacement_stockage VARCHAR(100),
    id_produit INT NOT NULL,
    id_fournisseur INT,
    id_utilisateur INT,
    id_bc INT,
    observation TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE CASCADE,
    FOREIGN KEY (id_fournisseur) REFERENCES fournisseur(id_fournisseur) ON DELETE SET NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
    FOREIGN KEY (id_bc) REFERENCES bon_commande(id_bc) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: sortie_stock
-- =====================================================
CREATE TABLE sortie_stock (
    id_sortie INT AUTO_INCREMENT PRIMARY KEY,
    date_expedition DATETIME DEFAULT CURRENT_TIMESTAMP,
    quantite_sortie INT NOT NULL,
    mode_transport VARCHAR(50),
    numero_suivi VARCHAR(100),
    id_produit INT NOT NULL,
    id_commande INT,
    id_utilisateur INT,
    observation TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE CASCADE,
    FOREIGN KEY (id_commande) REFERENCES commande(id_commande) ON DELETE SET NULL,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: facture
-- =====================================================
CREATE TABLE facture (
    id_facture INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(50) NOT NULL UNIQUE,
    date_facturation DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut_paiement ENUM('non_payee', 'partiellement_payee', 'payee') DEFAULT 'non_payee',
    mode_reglement VARCHAR(50),
    montant_total DECIMAL(12,2) DEFAULT 0.00,
    montant_paye DECIMAL(12,2) DEFAULT 0.00,
    id_commande INT,
    id_client INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_commande) REFERENCES commande(id_commande) ON DELETE SET NULL,
    FOREIGN KEY (id_client) REFERENCES client(id_client) ON DELETE SET NULL,
    INDEX idx_reference (reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: historique_stock
-- =====================================================
CREATE TABLE historique_stock (
    id_historique INT AUTO_INCREMENT PRIMARY KEY,
    id_produit INT NOT NULL,
    type_mouvement ENUM('entree', 'sortie') NOT NULL,
    quantite INT NOT NULL,
    stock_avant INT NOT NULL,
    stock_apres INT NOT NULL,
    date_mouvement DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_utilisateur INT,
    reference_document VARCHAR(100),
    observation TEXT,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit) ON DELETE CASCADE,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Insertion des données par défaut
-- =====================================================

-- Utilisateurs par défaut (Mot de passe : password)
INSERT INTO utilisateur (login, password, nom, prenom, email, tel, role, statut) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'System', 'admin@upstock.com', '0123456789', 'administrateur', TRUE),
('manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gestion', 'Responsable', 'manager@upstock.com', '0123456788', 'gestionnaire', TRUE),
('stock', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Magasin', 'Agent', 'magasinier@upstock.com', '0123456787', 'magasinier', TRUE);

-- Quelques catégories par défaut
INSERT INTO categorie (libelle, description, code_rayon) VALUES
('Électronique', 'Produits électroniques et informatiques', 'ELC-001'),
('Mobilier', 'Mobilier de bureau et chaises', 'MOB-002'),
('Papeterie', 'Fournitures de bureau et papeterie', 'PAP-003'),
('Consommables', 'Consommables divers', 'CON-004');
