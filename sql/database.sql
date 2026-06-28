-- =====================================================================
-- Projet 7 : Gestion de vente de voiture
-- Script de création de la base de données
-- =====================================================================

CREATE DATABASE IF NOT EXISTS gestion_vente_voiture
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gestion_vente_voiture;

-- ---------------------------------------------------------------------
-- Table CLIENT
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS achat;
DROP TABLE IF EXISTS voiture;
DROP TABLE IF EXISTS client;

CREATE TABLE client (
    idcli      VARCHAR(20)  NOT NULL PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    contact    VARCHAR(50)  NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table VOITURE
-- ---------------------------------------------------------------------
CREATE TABLE voiture (
    idvoit     VARCHAR(20)   NOT NULL PRIMARY KEY,
    design     VARCHAR(150)  NOT NULL,
    prix       INT           NOT NULL,
    nombre     INT           NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Table ACHAT
-- A chaque achat, le nombre de voiture en vente diminue (qte)
-- ---------------------------------------------------------------------
-- Une facture (numAchat) peut comporter plusieurs lignes (plusieurs voitures
-- différentes achetées le même jour, comme dans l'exemple de facture du sujet
-- qui contient à la fois du MITSUBISHI et du PEUGEOT). La clé primaire est donc
-- composite : (numAchat, idvoit).
CREATE TABLE achat (
    numAchat   VARCHAR(20)  NOT NULL,
    idcli      VARCHAR(20)  NOT NULL,
    idvoit     VARCHAR(20)  NOT NULL,
    dateAchat  DATE         NOT NULL,
    qte        INT          NOT NULL,
    PRIMARY KEY (numAchat, idvoit),
    CONSTRAINT fk_achat_client  FOREIGN KEY (idcli)  REFERENCES client(idcli)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_achat_voiture FOREIGN KEY (idvoit) REFERENCES voiture(idvoit)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Données de test
-- ---------------------------------------------------------------------
INSERT INTO client (idcli, nom, contact) VALUES
('CLI01', 'NJIVASON Eric', '034 12 543 11'),
('CLI02', 'RAKOTO Hery', '033 45 678 90'),
('CLI03', 'RASOA Mialy', '032 11 222 33');

INSERT INTO voiture (idvoit, design, prix, nombre) VALUES
('V001', 'MITSUBISHI', 40000000, 10),
('V002', 'PEUGEOT', 5000000, 20),
('V003', 'TOYOTA HILUX', 60000000, 5),
('V004', 'RENAULT CLIO', 25000000, 8);

INSERT INTO achat (numAchat, idcli, idvoit, dateAchat, qte) VALUES
('A0001', 'CLI01', 'V001', '2023-05-20', 1),
('A0001', 'CLI01', 'V002', '2023-05-20', 2);

-- NB : numAchat n'est volontairement PAS une clé primaire à lui seul ci-dessus
-- car une même facture peut contenir plusieurs lignes (plusieurs voitures).
-- Voir remarque de conception dans le README.
