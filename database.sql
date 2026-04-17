-- ============================================================
-- DGTTC — Système de Vérification des Documents Administratifs
-- Base de données MySQL
-- ============================================================

CREATE DATABASE IF NOT EXISTS dgttc_verif CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dgttc_verif;

-- -------------------------------------------------------
-- Utilisateurs (agents terrain + administrateurs)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    matricule     VARCHAR(20) NOT NULL UNIQUE,
    nom           VARCHAR(100) NOT NULL,
    prenom        VARCHAR(100) NOT NULL,
    email         VARCHAR(150) UNIQUE,
    mot_de_passe  VARCHAR(255) NOT NULL,
    role          ENUM('agent','admin','superviseur') DEFAULT 'agent',
    zone          VARCHAR(100) COMMENT 'Zone / poste de contrôle',
    actif         TINYINT(1) DEFAULT 1,
    derniere_conn DATETIME,
    cree_le       DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Permis de conduire
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS permis_conduire (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    numero_permis   VARCHAR(30) NOT NULL UNIQUE,
    qr_code         VARCHAR(100) UNIQUE,
    nom             VARCHAR(100) NOT NULL,
    prenom          VARCHAR(100) NOT NULL,
    date_naissance  DATE NOT NULL,
    lieu_naissance  VARCHAR(100),
    nationalite     VARCHAR(60) DEFAULT 'Ivoirienne',
    categorie       SET('A','B','C','D','E') NOT NULL,
    date_delivrance DATE NOT NULL,
    date_expiration DATE NOT NULL,
    autorite        VARCHAR(100),
    photo_url       VARCHAR(255),
    statut          ENUM('valide','expire','suspendu','annule','perdu') DEFAULT 'valide',
    observations    TEXT
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Véhicules & Cartes grises
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS cartes_grises (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    numero_immat        VARCHAR(20) NOT NULL UNIQUE,
    qr_code             VARCHAR(100) UNIQUE,
    numero_chassis      VARCHAR(30) UNIQUE,
    marque              VARCHAR(60) NOT NULL,
    modele              VARCHAR(80),
    type_vehicule       ENUM('voiture','moto','camion','bus','tricycle','autre') DEFAULT 'voiture',
    couleur             VARCHAR(40),
    annee_fabrication   YEAR,
    puissance_fiscale   VARCHAR(10),
    energie             ENUM('essence','diesel','electrique','hybride','gaz') DEFAULT 'essence',
    nombre_places       TINYINT UNSIGNED DEFAULT 5,
    proprietaire_nom    VARCHAR(150) NOT NULL,
    proprietaire_adresse VARCHAR(255),
    date_mise_circ      DATE,
    date_delivrance     DATE NOT NULL,
    statut              ENUM('valide','suspendu','radié','vole') DEFAULT 'valide',
    observations        TEXT
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Visites techniques
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS visites_techniques (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    numero_vt        VARCHAR(30) NOT NULL UNIQUE,
    qr_code          VARCHAR(100) UNIQUE,
    numero_immat     VARCHAR(20) NOT NULL,
    centre_controle  VARCHAR(150) NOT NULL,
    date_visite      DATE NOT NULL,
    date_expiration  DATE NOT NULL,
    resultat         ENUM('favorable','defavorable','contre_visite') DEFAULT 'favorable',
    technicien       VARCHAR(100),
    observations     TEXT,
    statut           ENUM('valide','expire','invalide') DEFAULT 'valide'
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Assurances véhicule
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS assurances (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    numero_police    VARCHAR(40) NOT NULL UNIQUE,
    qr_code          VARCHAR(100) UNIQUE,
    numero_immat     VARCHAR(20) NOT NULL,
    compagnie        VARCHAR(120) NOT NULL,
    type_couverture  ENUM('tiers','tiers_etendu','tous_risques') DEFAULT 'tiers',
    souscripteur_nom VARCHAR(150) NOT NULL,
    date_effet       DATE NOT NULL,
    date_echeance    DATE NOT NULL,
    montant_prime    DECIMAL(12,2),
    agence           VARCHAR(120),
    statut           ENUM('valide','expire','resilie','suspendu') DEFAULT 'valide',
    observations     TEXT
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Journal des vérifications (audit trail)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS verifications (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    agent_id        INT,
    type_doc        ENUM('permis','carte_grise','visite_technique','assurance') NOT NULL,
    reference       VARCHAR(60) NOT NULL COMMENT 'Numéro saisi ou scanné',
    mode_saisie     ENUM('manuel','qr_scan') DEFAULT 'manuel',
    resultat        ENUM('valide','invalide','expire','non_trouve','suspendu') NOT NULL,
    details_json    JSON COMMENT 'Snapshot des données retournées',
    ip_source       VARCHAR(45),
    localisation    VARCHAR(255),
    cree_le         DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Alertes & infractions signalées
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS alertes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    agent_id     INT,
    type_doc     VARCHAR(40),
    reference    VARCHAR(60),
    motif        VARCHAR(255),
    gravite      ENUM('info','attention','critique') DEFAULT 'attention',
    statut       ENUM('ouverte','en_cours','resolue') DEFAULT 'ouverte',
    cree_le      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------
-- Données de démonstration
-- -------------------------------------------------------

-- Utilisateurs
INSERT INTO utilisateurs (matricule,nom,prenom,email,mot_de_passe,role,zone) VALUES
('ADM001','KONÉ','Amadou','admin@dgttc.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','Direction Générale'),
('AGT001','DIABATÉ','Fatou','f.diabate@dgttc.ci','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','agent','Poste Péage Yopougon'),
('AGT002','TRAORÉ','Moussa','m.traore@dgttc.ci','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','agent','Contrôle Adjamé');
-- Mot de passe par défaut: "password"

-- Permis de conduire (exemples)
INSERT INTO permis_conduire (numero_permis,qr_code,nom,prenom,date_naissance,categorie,date_delivrance,date_expiration,autorite,statut) VALUES
('PC-2021-045872','QR-PC-045872','KOUASSI','Jean-Baptiste','1990-03-15','B,A','2021-06-10','2031-06-10','DGTTC Abidjan','valide'),
('PC-2019-012345','QR-PC-012345','YÉBOUET','Marie','1985-07-22','B','2019-01-20','2024-01-20','DGTTC Bouaké','expire'),
('PC-2023-078901','QR-PC-078901','BAMBA','Ibrahim','1995-11-30','B,C','2023-03-05','2033-03-05','DGTTC Abidjan','valide'),
('PC-2020-099001','QR-PC-099001','ASSOUMOU','Cécile','1988-09-14','B','2020-08-12','2030-08-12','DGTTC San-Pédro','suspendu');

-- Cartes grises
INSERT INTO cartes_grises (numero_immat,qr_code,numero_chassis,marque,modele,type_vehicule,couleur,annee_fabrication,proprietaire_nom,date_delivrance,statut) VALUES
('AB1234CI','QR-CG-AB1234','VF37BHFPC48123456','Toyota','Corolla','voiture','Blanc',2018,'KOUASSI Jean-Baptiste','2018-04-10','valide'),
('CD5678CI','QR-CG-CD5678','WAUZZZ4G2DN012345','Volkswagen','Golf','voiture','Gris métallisé',2013,'YÉBOUET Marie','2013-09-20','valide'),
('EF9012CI','QR-CG-EF9012','TMBJP7NE5G0234567','Hyundai','Tucson','voiture','Noir',2016,'BAMBA Ibrahim','2016-11-05','valide'),
('GH3456CI','QR-CG-GH3456','KNAGC411895678901','Kia','Picanto','voiture','Rouge',2009,'ASSOUMOU Cécile','2009-07-18','suspendu');

-- Visites techniques
INSERT INTO visites_techniques (numero_vt,qr_code,numero_immat,centre_controle,date_visite,date_expiration,resultat,technicien,statut) VALUES
('VT-2024-001122','QR-VT-001122','AB1234CI','Centre SOCATCI Abidjan','2024-01-15','2025-01-15','favorable','KOFFI Serge','valide'),
('VT-2022-004455','QR-VT-004455','CD5678CI','Centre SOCATCI Bouaké','2022-06-10','2023-06-10','favorable','OUATTARA Paul','expire'),
('VT-2024-007788','QR-VT-007788','EF9012CI','Centre SOCATCI Abidjan','2024-03-20','2025-03-20','contre_visite','KOFFI Serge','valide'),
('VT-2023-009900','QR-VT-009900','GH3456CI','Centre SOCATCI Yopougon','2023-11-08','2024-11-08','favorable','DIALLO Awa','expire');

-- Assurances
INSERT INTO assurances (numero_police,qr_code,numero_immat,compagnie,type_couverture,souscripteur_nom,date_effet,date_echeance,montant_prime,agence,statut) VALUES
('POL-NSIA-2024-00123','QR-AS-00123','AB1234CI','NSIA Assurances','tous_risques','KOUASSI Jean-Baptiste','2024-01-01','2025-01-01',185000,'NSIA Plateau','valide'),
('POL-SAAR-2024-00456','QR-AS-00456','CD5678CI','SAAR CI','tiers','YÉBOUET Marie','2024-02-15','2025-02-15',75000,'SAAR Adjamé','valide'),
('POL-SAHAM-2023-00789','QR-AS-00789','EF9012CI','Saham Assurance','tiers_etendu','BAMBA Ibrahim','2023-06-01','2024-06-01',110000,'Saham Yopougon','expire'),
('POL-ALLIANZ-2024-00321','QR-AS-00321','GH3456CI','Allianz CI','tiers','ASSOUMOU Cécile','2024-03-01','2025-03-01',68000,'Allianz Cocody','suspendu');
