-- Base de données pour le site e-commerce de gants de boxe
-- Créer la base de données
CREATE DATABASE IF NOT EXISTS boxing_gloves_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE boxing_gloves_shop;

-- Table users : Gestion des utilisateurs
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    adresse VARCHAR(255),
    ville VARCHAR(100),
    code_postal VARCHAR(10),
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table items : Gestion des produits (gants de boxe)
CREATE TABLE items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL,
    taille VARCHAR(20),
    poids VARCHAR(20),
    marque VARCHAR(100),
    couleur VARCHAR(50),
    categorie ENUM('entrainement', 'competition', 'sac', 'mma', 'accessoires') DEFAULT 'entrainement',
    image VARCHAR(255),
    date_publication TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table stock : Gestion des quantités en stock
CREATE TABLE stock (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_item INT NOT NULL,
    quantite INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_item) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table orders : Gestion des commandes
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_user INT NOT NULL,
    id_item INT NOT NULL,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    date_commande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_item) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table invoice : Gestion des factures
CREATE TABLE invoice (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_user INT NOT NULL,
    date_transaction TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    montant DECIMAL(10,2) NOT NULL,
    adresse_facturation VARCHAR(255),
    ville VARCHAR(100),
    code_postal VARCHAR(10),
    statut ENUM('en_attente', 'payee', 'annulee') DEFAULT 'en_attente',
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertion d'un administrateur par défaut
-- Mot de passe: Admin123!
INSERT INTO users (nom, prenom, email, password, role) VALUES 
('Admin', 'Système', 'admin@boxinggloves.com', '$2y$10$YourHashedPasswordHere', 'admin');

-- Insertion de quelques produits d'exemple
INSERT INTO items (nom, description, prix, taille, poids, marque, couleur, categorie, image) VALUES
('Gants Everlast Pro Style', 'Gants d\'entraînement professionnels avec rembourrage en mousse multicouche', 89.99, 'L', '12oz', 'Everlast', 'Rouge', 'entrainement', 'everlast-pro.jpg'),
('Gants Venum Elite', 'Gants de compétition avec système de fermeture velcro renforcé', 119.99, 'M', '10oz', 'Venum', 'Noir', 'competition', 'venum-elite.jpg'),
('Gants RDX Maya', 'Gants d\'entraînement en cuir véritable avec protection maximale', 99.99, 'L', '14oz', 'RDX', 'Bleu', 'entrainement', 'rdx-maya.jpg'),
('Gants Twins Special', 'Gants de Muay Thai professionnels avec fermeture à lacets', 149.99, 'XL', '16oz', 'Twins', 'Blanc', 'mma', 'twins-special.jpg'),
('Bandages de Boxe', 'Bandages élastiques 4m pour protection des mains', 12.99, 'Unique', 'N/A', 'Generic', 'Noir', 'accessoires', 'bandages.jpg');

-- Insertion des stocks correspondants
INSERT INTO stock (id_item, quantite) VALUES
(1, 15),
(2, 10),
(3, 8),
(4, 5),
(5, 50);