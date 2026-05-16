-- ============================================
--  HOTEL LUXE - Base de données
-- ============================================

CREATE DATABASE IF NOT EXISTS hotel_luxe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_luxe;

-- Table des chambres
CREATE TABLE IF NOT EXISTS chambres (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(100) NOT NULL,
    type        ENUM('simple','double','suite','penthouse') NOT NULL,
    description TEXT,
    prix        DECIMAL(10,2) NOT NULL,
    capacite    TINYINT NOT NULL DEFAULT 2,
    image       VARCHAR(255) DEFAULT 'default.jpg',
    disponible  TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table des réservations
CREATE TABLE IF NOT EXISTS reservations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    chambre_id      INT NOT NULL,
    nom             VARCHAR(100) NOT NULL,
    prenom          VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL,
    telephone       VARCHAR(20),
    date_arrivee    DATE NOT NULL,
    date_depart     DATE NOT NULL,
    nb_personnes    TINYINT NOT NULL DEFAULT 1,
    message         TEXT,
    statut          ENUM('en_attente','confirmee','annulee') DEFAULT 'en_attente',
    prix_total      DECIMAL(10,2),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chambre_id) REFERENCES chambres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table admin
CREATE TABLE IF NOT EXISTS admins (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
--  Données de démonstration
-- ============================================

INSERT INTO chambres (nom, type, description, prix, capacite, image) VALUES
('Chambre Émeraude',    'simple',    'Une chambre intime et raffinée avec vue sur les jardins. Lit king-size, salle de bain en marbre et accès au spa inclus.',                200.00, 1, 'chambre1.jpg'),
('Suite Dorée',         'double',    'Spacieuse suite avec salon séparé, balcon panoramique et baignoire à remous. Idéale pour les couples en quête d\'intimité.',          450.00, 2, 'chambre2.jpg'),
('Suite Royale',        'suite',     'L\'apogée du luxe : deux chambres, salle à manger privée, butler service 24h/24 et terrasse avec piscine privative.',                 850.00, 4, 'chambre3.jpg'),
('Penthouse Impérial',  'penthouse', 'Un palais au sommet de l\'hôtel. Vue à 360°, piscine sur le toit, cuisine gastronomique privée et personnel dédié.',                 1500.00, 6, 'chambre4.jpg'),
('Chambre Saphir',      'simple',    'Chambre élégante avec mobilier d\'époque, vue sur la mer et petit-déjeuner gastronomique inclus chaque matin.',                       250.00, 2, 'chambre5.jpg'),
('Suite Prestige',      'double',    'Suite luxueuse avec jacuzzi privatif, dressing room et accès prioritaire à tous les services de l\'hôtel.',                           620.00, 3, 'chambre6.jpg');

-- Mot de passe admin : "admin123"
INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$lde5jrKGS1zuktrHnv/iLORkwV22AO67EhjGhzEnKISbNpZaipMBW');

-- Table des employés
CREATE TABLE IF NOT EXISTS employes (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100) NOT NULL,
    prenom          VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL,
    telephone       VARCHAR(20),
    poste           VARCHAR(100) NOT NULL,
    date_embauche   DATE NOT NULL,
    salaire         DECIMAL(10,2) DEFAULT 0,
    statut          ENUM('actif','inactif') DEFAULT 'actif',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table des paiements
CREATE TABLE IF NOT EXISTS paiements (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id  INT NOT NULL,
    montant         DECIMAL(10,2) NOT NULL,
    methode         ENUM('carte','virement','especes') DEFAULT 'carte',
    statut          ENUM('en_attente','accepte','refuse') DEFAULT 'en_attente',
    numero_carte    VARCHAR(20),
    reference       VARCHAR(50),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
