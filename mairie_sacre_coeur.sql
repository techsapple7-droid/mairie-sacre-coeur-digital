-- ============================================================
--  BASE DE DONNÉES : mairie_sacre_coeur
--  Mairie de Sacré-Cœur, Dakar
--  Script de création des tables
-- ============================================================

CREATE DATABASE IF NOT EXISTS mairie_sacre_coeur
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE mairie_sacre_coeur;

-- ------------------------------------------------------------
-- TABLE : utilisateurs
-- Comptes des agents et citoyens connectés
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id              INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    nom             VARCHAR(100)        NOT NULL,
    prenom          VARCHAR(100)        NOT NULL,
    email           VARCHAR(180)        NOT NULL UNIQUE,
    telephone       VARCHAR(20)                  DEFAULT NULL,
    mot_de_passe    VARCHAR(255)        NOT NULL COMMENT 'Hash bcrypt',
    role            ENUM('citoyen','agent','admin') NOT NULL DEFAULT 'citoyen',
    est_actif       TINYINT(1)          NOT NULL DEFAULT 1,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP
                                        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_email (email),
    INDEX idx_role  (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Comptes utilisateurs de la plateforme';


-- ------------------------------------------------------------
-- TABLE : demandes
-- Demandes d'extraits de naissance
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS demandes (
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    utilisateur_id      INT UNSIGNED             DEFAULT NULL
                        COMMENT 'NULL si demande sans compte',
    -- Informations du demandeur
    demandeur_nom       VARCHAR(100)    NOT NULL,
    demandeur_prenom    VARCHAR(100)    NOT NULL,
    demandeur_telephone VARCHAR(20)     NOT NULL,
    demandeur_email     VARCHAR(180)             DEFAULT NULL,
    -- Informations de la personne concernée
    concerne_nom        VARCHAR(100)    NOT NULL,
    concerne_prenom     VARCHAR(100)    NOT NULL,
    concerne_date_naissance DATE        NOT NULL,
    concerne_lieu_naissance VARCHAR(150) NOT NULL,
    -- Suivi de la demande
    motif               VARCHAR(255)             DEFAULT NULL
                        COMMENT 'Ex: Inscription scolaire, CEDEAO…',
    nombre_copies       TINYINT UNSIGNED NOT NULL DEFAULT 1,
    statut              ENUM('en_attente','en_traitement','approuvee',
                             'rejetee','retiree')
                        NOT NULL DEFAULT 'en_attente',
    numero_suivi        VARCHAR(20)     NOT NULL UNIQUE
                        COMMENT 'Code alphanumérique généré à la création',
    commentaire_agent   TEXT                     DEFAULT NULL,
    traite_par          INT UNSIGNED             DEFAULT NULL
                        COMMENT "FK → utilisateurs(id) de l'agent",
    traite_le           DATETIME                 DEFAULT NULL,
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_statut        (statut),
    INDEX idx_numero_suivi  (numero_suivi),
    INDEX idx_utilisateur   (utilisateur_id),
    CONSTRAINT fk_demandes_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_demandes_agent
        FOREIGN KEY (traite_par) REFERENCES utilisateurs(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT="Demandes d'extraits de naissance";


-- ------------------------------------------------------------
-- TABLE : naissances
-- Déclarations de nouveau-nés
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS naissances (
    id                      INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    utilisateur_id          INT UNSIGNED             DEFAULT NULL,
    -- Identité de l'enfant
    enfant_nom              VARCHAR(100)    NOT NULL,
    enfant_prenom           VARCHAR(100)    NOT NULL,
    enfant_sexe             ENUM('M','F')   NOT NULL,
    enfant_date_naissance   DATE            NOT NULL,
    enfant_heure_naissance  TIME                     DEFAULT NULL,
    enfant_lieu_naissance   VARCHAR(150)    NOT NULL
                            COMMENT 'Hôpital, clinique ou domicile',
    -- Père
    pere_nom                VARCHAR(100)             DEFAULT NULL,
    pere_prenom             VARCHAR(100)             DEFAULT NULL,
    pere_date_naissance     DATE                     DEFAULT NULL,
    pere_lieu_naissance     VARCHAR(150)             DEFAULT NULL,
    pere_nationalite        VARCHAR(80)              DEFAULT NULL,
    pere_profession         VARCHAR(100)             DEFAULT NULL,
    pere_telephone          VARCHAR(20)              DEFAULT NULL,
    -- Mère
    mere_nom                VARCHAR(100)    NOT NULL,
    mere_prenom             VARCHAR(100)    NOT NULL,
    mere_date_naissance     DATE                     DEFAULT NULL,
    mere_lieu_naissance     VARCHAR(150)             DEFAULT NULL,
    mere_nationalite        VARCHAR(80)              DEFAULT NULL,
    mere_profession         VARCHAR(100)             DEFAULT NULL,
    mere_telephone          VARCHAR(20)              DEFAULT NULL,
    -- Déclarant (si différent des parents)
    declarant_nom           VARCHAR(100)             DEFAULT NULL,
    declarant_prenom        VARCHAR(100)             DEFAULT NULL,
    declarant_lien          VARCHAR(80)              DEFAULT NULL
                            COMMENT 'Ex: sage-femme, médecin, témoin',
    -- Suivi administratif
    numero_acte             VARCHAR(20)              DEFAULT NULL UNIQUE
                            COMMENT "Numéro d'acte attribué par l'agent",
    statut                  ENUM('soumise','en_verification','validee',
                                 'rejetee')
                            NOT NULL DEFAULT 'soumise',
    commentaire_agent       TEXT                     DEFAULT NULL,
    traite_par              INT UNSIGNED             DEFAULT NULL,
    traite_le               DATETIME                 DEFAULT NULL,
    created_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_statut_naiss  (statut),
    INDEX idx_numero_acte   (numero_acte),
    INDEX idx_util_naiss    (utilisateur_id),
    CONSTRAINT fk_naissances_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_naissances_agent
        FOREIGN KEY (traite_par) REFERENCES utilisateurs(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Déclarations de naissances';


-- ------------------------------------------------------------
-- Données de test : un compte admin par défaut
-- Mot de passe : Admin@2025  (hash bcrypt à regénérer en prod !)
-- ------------------------------------------------------------
INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role)
VALUES (
    'Diallo',
    'Mamadou',
    'admin@mairie-sacrecœur.sn',
    '+221 77 000 00 00',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- Admin@2025
    'admin'
);
