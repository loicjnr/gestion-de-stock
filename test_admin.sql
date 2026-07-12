-- test_admin.sql : script de validation pour le module administrateur
-- 1) Création de l'utilisateur test admin s'il n'existe pas
-- 2) Vérification du rôle et du statut
-- 3) Requêtes de contrôle

INSERT INTO utilisateur (login, password, nom, prenom, email, tel, statut, role)
SELECT 'admin_test',
       '$2y$10$w6Q9j0i6ALCBbXQmXUl23OL6bxmXj1kEjkXMAcDX8xwzGHDdXryaK',
       'Test', 'Admin', 'admin.test@example.com', '0000000000', 1, 'administrateur'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM utilisateur WHERE login = 'admin_test');

SELECT id_utilisateur, login, role, statut
FROM utilisateur
WHERE login = 'admin_test';

SELECT COUNT(*) AS nb_administrateurs
FROM utilisateur
WHERE role = 'administrateur' AND statut = 1;

-- 4) Nettoyage (optionnel)
-- DELETE FROM utilisateur WHERE login = 'admin_test';
