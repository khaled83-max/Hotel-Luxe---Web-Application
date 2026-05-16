-- Exécuter dans phpMyAdmin si la base existe déjà
USE hotel_luxe;

UPDATE admins SET password = '$2y$10$lde5jrKGS1zuktrHnv/iLORkwV22AO67EhjGhzEnKISbNpZaipMBW' WHERE username = 'admin';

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
