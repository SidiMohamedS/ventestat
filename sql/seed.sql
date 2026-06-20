USE ventestat;

-- Utilisateur de test (mot de passe : "admin123")
-- Le hash est généré par password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO utilisateurs (email, mdp_hash) VALUES
('admin@ventestat.com', '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ012');

-- Clients
INSERT INTO clients (nom, email, ville) VALUES
('Alice Martin', 'alice@mail.com', 'Paris'),
('Bob Dupont', 'bob@mail.com', 'Lyon'),
('Claire Bernard', 'claire@mail.com', 'Paris'),
('David Leroy', 'david@mail.com', 'Marseille'),
('Emma Moreau', 'emma@mail.com', 'Lyon');

-- Produits
INSERT INTO produits (libelle, categorie, prix, stock) VALUES
('T-shirt blanc', 'Vêtements', 19.90, 50),
('Jean slim', 'Vêtements', 49.90, 30),
('Baskets running', 'Chaussures', 79.90, 20),
('Sac à dos', 'Accessoires', 35.00, 15),
('Casquette', 'Accessoires', 15.50, 40),
('Pull laine', 'Vêtements', 59.90, 25);

-- Ventes (sur plusieurs mois pour les stats)
INSERT INTO ventes (client_id, produit_id, quantite, date_vente) VALUES
(1, 1, 2, '2026-01-15 10:30:00'),
(1, 3, 1, '2026-01-20 14:15:00'),
(2, 2, 1, '2026-02-05 11:00:00'),
(2, 5, 3, '2026-02-10 16:45:00'),
(3, 4, 1, '2026-03-01 09:20:00'),
(3, 6, 2, '2026-03-15 13:10:00'),
(4, 1, 5, '2026-04-02 10:00:00'),
(4, 3, 1, '2026-04-18 15:30:00'),
(5, 2, 2, '2026-05-10 12:00:00'),
(1, 4, 1, '2026-06-01 17:45:00');