-- =====================================================
-- VenteStat - Script de création de la base de données
-- =====================================================

CREATE DATABASE IF NOT EXISTS ventestat
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ventestat;

-- Table des utilisateurs (pour l'authentification)
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(180) NOT NULL UNIQUE,
    mdp_hash VARCHAR(255) NOT NULL,  -- 255 car bcrypt peut évoluer
    cree_le DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table des clients
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(180) UNIQUE,
    ville VARCHAR(100),
    INDEX idx_ville (ville)  -- index pour les stats par ville
) ENGINE=InnoDB;

-- Table des produits
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(150) NOT NULL,
    categorie VARCHAR(80) NOT NULL,
    prix DECIMAL(10,2) NOT NULL CHECK (prix >= 0),
    stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
    INDEX idx_categorie (categorie)
) ENGINE=InnoDB;

-- Table des ventes (une ligne = un produit vendu dans une vente)
CREATE TABLE ventes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL CHECK (quantite > 0),
    date_vente DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE RESTRICT,
    INDEX idx_date (date_vente),
    INDEX idx_produit (produit_id)
) ENGINE=InnoDB;