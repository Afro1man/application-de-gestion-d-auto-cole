-- =============================================================================
--  Projet   : AUTO_ECOLE_G11 — Gestion d'une auto-école
--  Fichier  : database/creation.sql
--  Objet    : création de la base, des tables, des contraintes d'intégrité
--             et des données de référence indispensables au fonctionnement
--  Groupe   : n° 11 — Djibo Tahirou Mariam, Abdoul Malik Saley
--  Formation: ESCEP Niger — Licence 3 Génie Logiciel — module IHM
--  SGBD     : MySQL 8 / MariaDB 10.4 ou version supérieure
--             (les contraintes CHECK sont réellement appliquées à partir de
--              MariaDB 10.2 et de MySQL 8.0.16)
-- =============================================================================
--
--  ATTENTION — Ce script SUPPRIME les tables existantes avant de les recréer.
--  Toutes les données présentes sont définitivement perdues. À n'exécuter que
--  sur une base de développement.
--
--  Exécution en ligne de commande (XAMPP) :
--     C:\xampp\mysql\bin\mysql.exe -u root < database/creation.sql
--
--  Exécution depuis phpMyAdmin :
--     onglet « Importer », puis choisir ce fichier.
--
-- =============================================================================
--  NOTE DE CONCEPTION — Normalisation en 3FN
-- =============================================================================
--  Le cahier des charges exige à la fois la 3FN et la présence d'une colonne
--  id_candidat dans la table Seance. Ces deux exigences sont incompatibles :
--
--    - Le groupe a retenu que les séances de code comme les séances de
--      conduite peuvent réunir plusieurs candidats.
--    - La liste des participants d'une séance est donc une relation
--      « plusieurs à plusieurs » entre Seance et Candidat, portée par la
--      table Presence.
--    - Conserver en plus id_candidat dans Seance créerait soit une seconde
--      source de vérité contradictoire, soit, dans le cas d'une séance
--      individuelle, une dépendance transitive
--      (Presence.id_seance -> Seance.id_candidat), ce qui viole la 3FN.
--
--  La colonne id_candidat a donc été retirée de Seance. L'inscription d'un
--  candidat à une séance se matérialise par une ligne dans Presence, dont la
--  colonne « present » indique ensuite s'il s'est effectivement présenté.
--  Ce choix est argumenté dans docs/decisions-metier.md.
--
--  Deux colonnes ont par ailleurs été ajoutées au modèle du cahier des
--  charges, car elles sont nécessaires aux règles de gestion demandées :
--
--    - CategoriePermis.frais_formation_defaut : tarif proposé automatiquement
--      à l'inscription selon la catégorie. Il dépend uniquement de la
--      catégorie, donc sa place est bien dans cette table (3FN respectée).
--      Candidat.frais_formation conserve le montant réellement convenu.
--    - Candidat.id_utilisateur et Moniteur.id_utilisateur : lien facultatif
--      vers le compte de connexion, indispensable pour qu'un moniteur voie
--      « son » planning et un candidat « son » dossier.
--
--  Trois tables ont été ajoutées pour le module « Progression », classé
--  Essentiel dans la fiche projet du groupe : DomaineCompetence, Competence
--  et Evaluation. Sans elles, le moniteur ne pourrait pas évaluer les
--  compétences d'un candidat, ce qui est exigé par la fiche et fait partie
--  du scénario de démonstration de la soutenance.
--
--  Le total est donc de 14 tables, pour un minimum de 8 exigé.
--
-- =============================================================================

-- -----------------------------------------------------------------------------
--  1. Création de la base de données
-- -----------------------------------------------------------------------------
--  utf8mb4 est indispensable pour stocker correctement les accents français
--  (é, è, à, ç) ainsi que les caractères spéciaux.

CREATE DATABASE IF NOT EXISTS auto_ecole_g11
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE auto_ecole_g11;

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
--  2. Suppression des tables existantes
-- -----------------------------------------------------------------------------
--  Les tables sont supprimées dans l'ordre inverse de leurs dépendances.
--  La désactivation temporaire du contrôle des clés étrangères évite toute
--  erreur d'ordre si le script est relancé sur une base incomplète.

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS Resultat;
DROP TABLE IF EXISTS Examen;
DROP TABLE IF EXISTS Paiement;
DROP TABLE IF EXISTS Evaluation;
DROP TABLE IF EXISTS Competence;
DROP TABLE IF EXISTS DomaineCompetence;
DROP TABLE IF EXISTS Presence;
DROP TABLE IF EXISTS Seance;
DROP TABLE IF EXISTS Vehicule;
DROP TABLE IF EXISTS Moniteur;
DROP TABLE IF EXISTS Candidat;
DROP TABLE IF EXISTS Configuration;
DROP TABLE IF EXISTS CategoriePermis;
DROP TABLE IF EXISTS Utilisateur;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
--  3. Création des tables
-- =============================================================================

-- -----------------------------------------------------------------------------
--  Table Utilisateur — comptes de connexion à l'application
-- -----------------------------------------------------------------------------
--  Le mot de passe n'est jamais stocké en clair : la colonne reçoit le
--  résultat de password_hash() et la vérification se fait avec
--  password_verify(). 255 caractères laissent la place aux algorithmes
--  futurs (bcrypt en produit 60, argon2id davantage).

CREATE TABLE Utilisateur (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login             VARCHAR(50)  NOT NULL                 COMMENT 'Identifiant de connexion, unique',
    mot_de_passe_hash VARCHAR(255) NOT NULL                 COMMENT 'Empreinte produite par password_hash()',
    role              VARCHAR(12)  NOT NULL                 COMMENT 'gerant, secretaire, moniteur ou candidat',
    actif             BOOLEAN      NOT NULL DEFAULT TRUE    COMMENT 'Un compte desactive ne peut plus se connecter',
    date_creation     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_utilisateur       PRIMARY KEY (id),
    CONSTRAINT uq_utilisateur_login UNIQUE (login),
    CONSTRAINT ck_utilisateur_role  CHECK (role IN ('gerant', 'secretaire', 'moniteur', 'candidat')),
    CONSTRAINT ck_utilisateur_login CHECK (CHAR_LENGTH(TRIM(login)) >= 3),
    CONSTRAINT ck_utilisateur_hash  CHECK (CHAR_LENGTH(mot_de_passe_hash) >= 20)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Comptes de connexion et roles';

-- -----------------------------------------------------------------------------
--  Table CategoriePermis — catégories de permis proposées
-- -----------------------------------------------------------------------------
--  heures_min_conduite porte la règle de gestion n° 2 : nombre d'heures de
--  conduite à effectuer avant d'être autorisé à passer l'examen de conduite.
--  Cette valeur est modifiable par le gérant, ce qui satisfait la règle n° 3.

CREATE TABLE CategoriePermis (
    id                     INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    code                   CHAR(1)           NOT NULL COMMENT 'A, B, C ou D',
    libelle                VARCHAR(60)       NOT NULL COMMENT 'Designation en clair de la categorie',
    heures_min_conduite    SMALLINT UNSIGNED NOT NULL COMMENT 'Heures de conduite exigees avant examen',
    frais_formation_defaut DECIMAL(10,2)     NOT NULL COMMENT 'Tarif propose a inscription, en FCFA',

    CONSTRAINT pk_categorie        PRIMARY KEY (id),
    CONSTRAINT uq_categorie_code   UNIQUE (code),
    CONSTRAINT ck_categorie_code   CHECK (code IN ('A', 'B', 'C', 'D')),
    CONSTRAINT ck_categorie_heures CHECK (heures_min_conduite BETWEEN 1 AND 200),
    CONSTRAINT ck_categorie_frais  CHECK (frais_formation_defaut >= 0),
    CONSTRAINT ck_categorie_lib    CHECK (CHAR_LENGTH(TRIM(libelle)) >= 3)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Categories de permis et exigences associees';

-- -----------------------------------------------------------------------------
--  Table Configuration — paramètres modifiables par le gérant
-- -----------------------------------------------------------------------------
--  Table exigée par la règle de gestion n° 3. Elle évite d'inscrire des
--  valeurs fixes dans le code : seuil d'admission, horaires d'ouverture,
--  durée des séances, pagination, etc.

CREATE TABLE Configuration (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cle               VARCHAR(60)  NOT NULL COMMENT 'Nom technique du parametre',
    valeur            VARCHAR(255) NOT NULL COMMENT 'Valeur du parametre, stockee en texte',
    libelle           VARCHAR(150) NOT NULL COMMENT 'Explication affichee au gerant',
    date_modification DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                   ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT pk_configuration     PRIMARY KEY (id),
    CONSTRAINT uq_configuration_cle UNIQUE (cle),
    CONSTRAINT ck_configuration_cle CHECK (CHAR_LENGTH(TRIM(cle)) >= 3)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Parametres generaux de application';

-- -----------------------------------------------------------------------------
--  Table Candidat — élèves inscrits à l'auto-école
-- -----------------------------------------------------------------------------
--  frais_formation est le montant réellement convenu avec le candidat. Il est
--  pré-rempli depuis CategoriePermis.frais_formation_defaut mais reste
--  ajustable par la secrétaire. Le solde se calcule ainsi :
--      solde = frais_formation - SOMME(Paiement.montant)
--  Un solde non nul bloque l'inscription aux examens (règle n° 4).

CREATE TABLE Candidat (
    id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_utilisateur   INT UNSIGNED  NULL     COMMENT 'Compte de connexion du candidat, facultatif',
    nom              VARCHAR(50)   NOT NULL,
    prenom           VARCHAR(50)   NOT NULL,
    date_naissance   DATE          NOT NULL,
    sexe             CHAR(1)       NOT NULL COMMENT 'M pour masculin, F pour feminin',
    telephone        VARCHAR(20)   NOT NULL,
    adresse          VARCHAR(150)  NULL     COMMENT 'Quartier et ville de residence',
    id_categorie     INT UNSIGNED  NOT NULL COMMENT 'Categorie de permis preparee',
    date_inscription DATE          NOT NULL,
    pieces_fournies  VARCHAR(255)  NULL     COMMENT 'Pieces du dossier remises par le candidat',
    frais_formation  DECIMAL(10,2) NOT NULL COMMENT 'Montant total convenu, en FCFA',

    CONSTRAINT pk_candidat PRIMARY KEY (id),

    -- Un compte de connexion ne peut appartenir qu'à un seul candidat.
    CONSTRAINT uq_candidat_utilisateur UNIQUE (id_utilisateur),

    CONSTRAINT fk_candidat_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES Utilisateur (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    -- On interdit la suppression d'une catégorie encore utilisée.
    CONSTRAINT fk_candidat_categorie FOREIGN KEY (id_categorie)
        REFERENCES CategoriePermis (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT ck_candidat_sexe   CHECK (sexe IN ('M', 'F')),
    CONSTRAINT ck_candidat_nom    CHECK (CHAR_LENGTH(TRIM(nom)) >= 2),
    CONSTRAINT ck_candidat_prenom CHECK (CHAR_LENGTH(TRIM(prenom)) >= 2),
    CONSTRAINT ck_candidat_tel    CHECK (CHAR_LENGTH(TRIM(telephone)) >= 8),
    CONSTRAINT ck_candidat_frais  CHECK (frais_formation >= 0),

    -- Un candidat ne peut pas être inscrit avant d'être né.
    CONSTRAINT ck_candidat_dates  CHECK (date_naissance < date_inscription)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Candidats inscrits a la formation';

CREATE INDEX ix_candidat_categorie ON Candidat (id_categorie);
CREATE INDEX ix_candidat_nom       ON Candidat (nom, prenom);

-- -----------------------------------------------------------------------------
--  Table Moniteur — formateurs de l'auto-école
-- -----------------------------------------------------------------------------
--  disponibilites reste un texte libre saisi par le gérant
--  (exemple : « lundi au vendredi, 08h-12h »).

CREATE TABLE Moniteur (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur INT UNSIGNED NULL     COMMENT 'Compte de connexion du moniteur, facultatif',
    nom            VARCHAR(50)  NOT NULL,
    prenom         VARCHAR(50)  NOT NULL,
    telephone      VARCHAR(20)  NOT NULL,
    disponibilites VARCHAR(255) NULL     COMMENT 'Creneaux habituels de disponibilite',

    CONSTRAINT pk_moniteur             PRIMARY KEY (id),
    CONSTRAINT uq_moniteur_utilisateur UNIQUE (id_utilisateur),

    CONSTRAINT fk_moniteur_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES Utilisateur (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    CONSTRAINT ck_moniteur_nom    CHECK (CHAR_LENGTH(TRIM(nom)) >= 2),
    CONSTRAINT ck_moniteur_prenom CHECK (CHAR_LENGTH(TRIM(prenom)) >= 2),
    CONSTRAINT ck_moniteur_tel    CHECK (CHAR_LENGTH(TRIM(telephone)) >= 8)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Moniteurs charges des seances';

-- -----------------------------------------------------------------------------
--  Table Vehicule — parc de véhicules
-- -----------------------------------------------------------------------------
--  Un véhicule est rattaché à une catégorie : une moto ne sert pas à une
--  séance de permis B. Le contrôle de cohérence entre la catégorie du
--  véhicule et celle des candidats de la séance est fait côté serveur.

CREATE TABLE Vehicule (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    immatriculation VARCHAR(20)  NOT NULL COMMENT 'Plaque du vehicule, unique',
    marque          VARCHAR(40)  NOT NULL,
    modele          VARCHAR(40)  NOT NULL,
    id_categorie    INT UNSIGNED NOT NULL COMMENT 'Categorie de permis correspondante',
    disponible      BOOLEAN      NOT NULL DEFAULT TRUE
                                 COMMENT 'FALSE si le vehicule est en panne ou a entretien',

    CONSTRAINT pk_vehicule     PRIMARY KEY (id),
    CONSTRAINT uq_vehicule_imm UNIQUE (immatriculation),

    CONSTRAINT fk_vehicule_categorie FOREIGN KEY (id_categorie)
        REFERENCES CategoriePermis (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT ck_vehicule_imm    CHECK (CHAR_LENGTH(TRIM(immatriculation)) >= 4),
    CONSTRAINT ck_vehicule_marque CHECK (CHAR_LENGTH(TRIM(marque)) >= 2),
    CONSTRAINT ck_vehicule_modele CHECK (CHAR_LENGTH(TRIM(modele)) >= 1)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Vehicules de auto-ecole';

CREATE INDEX ix_vehicule_categorie ON Vehicule (id_categorie);

-- -----------------------------------------------------------------------------
--  Table Seance — séances de code et de conduite
-- -----------------------------------------------------------------------------
--  Une séance est un créneau animé par un moniteur. Les candidats qui y
--  participent sont enregistrés dans la table Presence.
--
--  Les deux contraintes UNIQUE constituent un garde-fou contre la règle de
--  gestion n° 1 : elles interdisent deux séances démarrant à la même heure,
--  le même jour, pour le même moniteur ou le même véhicule. Elles ne
--  détectent pas les chevauchements partiels (09h00-10h00 et 09h30-10h30) :
--  ce contrôle est effectué côté serveur avant tout enregistrement.

CREATE TABLE Seance (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type        VARCHAR(8)   NOT NULL COMMENT 'code ou conduite',
    `date`      DATE         NOT NULL,
    heure_debut TIME         NOT NULL,
    heure_fin   TIME         NOT NULL,
    id_moniteur INT UNSIGNED NOT NULL,
    id_vehicule INT UNSIGNED NULL     COMMENT 'Obligatoire pour la conduite, vide pour le code',

    CONSTRAINT pk_seance PRIMARY KEY (id),

    CONSTRAINT uq_seance_moniteur UNIQUE (id_moniteur, `date`, heure_debut),
    CONSTRAINT uq_seance_vehicule UNIQUE (id_vehicule, `date`, heure_debut),

    CONSTRAINT fk_seance_moniteur FOREIGN KEY (id_moniteur)
        REFERENCES Moniteur (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_seance_vehicule FOREIGN KEY (id_vehicule)
        REFERENCES Vehicule (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT ck_seance_type   CHECK (type IN ('code', 'conduite')),
    CONSTRAINT ck_seance_heures CHECK (heure_fin > heure_debut),

    -- Une séance de conduite exige un véhicule ; une séance de code n'en a pas.
    CONSTRAINT ck_seance_vehicule CHECK (
           (type = 'conduite' AND id_vehicule IS NOT NULL)
        OR (type = 'code'     AND id_vehicule IS NULL)
    )
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Seances planifiees de code et de conduite';

CREATE INDEX ix_seance_date     ON Seance (`date`);
CREATE INDEX ix_seance_moniteur ON Seance (id_moniteur, `date`);

-- -----------------------------------------------------------------------------
--  Table Presence — participation des candidats aux séances
-- -----------------------------------------------------------------------------
--  Cette table joue deux rôles :
--    1. l'existence d'une ligne signifie que le candidat est inscrit à la
--       séance (liste des participants) ;
--    2. la colonne present indique s'il s'est effectivement présenté.
--       Elle vaut NULL tant que le moniteur n'a pas fait l'appel.
--
--  Les heures de conduite validées d'un candidat sont calculées à partir des
--  séances de type « conduite » où present vaut TRUE.

CREATE TABLE Presence (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_seance   INT UNSIGNED NOT NULL,
    id_candidat INT UNSIGNED NOT NULL,
    present     BOOLEAN      NULL DEFAULT NULL
                             COMMENT 'TRUE present, FALSE absent, NULL appel non fait',

    CONSTRAINT pk_presence PRIMARY KEY (id),

    -- Un candidat n'apparaît qu'une seule fois sur la feuille d'une séance.
    CONSTRAINT uq_presence_seance_candidat UNIQUE (id_seance, id_candidat),

    CONSTRAINT fk_presence_seance FOREIGN KEY (id_seance)
        REFERENCES Seance (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_presence_candidat FOREIGN KEY (id_candidat)
        REFERENCES Candidat (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Feuille de presence par seance';

CREATE INDEX ix_presence_candidat ON Presence (id_candidat);

-- -----------------------------------------------------------------------------
--  Table DomaineCompetence — grandes familles de compétences
-- -----------------------------------------------------------------------------
--  Les compétences sont regroupées en domaines (maîtriser le véhicule,
--  appréhender la route, etc.) pour structurer la fiche de progression.
--  Le libellé du domaine est stocké une seule fois, et non répété sur
--  chaque compétence : la 3FN est ainsi respectée.

CREATE TABLE DomaineCompetence (
    id      INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    libelle VARCHAR(80)      NOT NULL,
    ordre   TINYINT UNSIGNED NOT NULL COMMENT 'Ordre affichage sur la fiche de progression',

    CONSTRAINT pk_domaine        PRIMARY KEY (id),
    CONSTRAINT uq_domaine_lib    UNIQUE (libelle),
    CONSTRAINT uq_domaine_ordre  UNIQUE (ordre),
    CONSTRAINT ck_domaine_lib    CHECK (CHAR_LENGTH(TRIM(libelle)) >= 3)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Domaines de competences';

-- -----------------------------------------------------------------------------
--  Table Competence — compétences évaluées par le moniteur
-- -----------------------------------------------------------------------------
--  Liste de référence, commune à toutes les catégories de permis. Le gérant
--  peut l'enrichir sans toucher au code.

CREATE TABLE Competence (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    id_domaine INT UNSIGNED     NOT NULL,
    libelle    VARCHAR(120)     NOT NULL,
    ordre      TINYINT UNSIGNED NOT NULL COMMENT 'Ordre de progression pedagogique',

    CONSTRAINT pk_competence      PRIMARY KEY (id),
    CONSTRAINT uq_competence_lib  UNIQUE (libelle),
    CONSTRAINT uq_competence_ord  UNIQUE (ordre),

    CONSTRAINT fk_competence_domaine FOREIGN KEY (id_domaine)
        REFERENCES DomaineCompetence (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT ck_competence_lib CHECK (CHAR_LENGTH(TRIM(libelle)) >= 3)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Referentiel des competences de conduite';

CREATE INDEX ix_competence_domaine ON Competence (id_domaine);

-- -----------------------------------------------------------------------------
--  Table Evaluation — appréciation d'une compétence lors d'une séance
-- -----------------------------------------------------------------------------
--  C'est la table qui porte le module « Progression » de la fiche projet :
--  à la fin d'une séance de conduite, le moniteur situe le candidat sur
--  chaque compétence travaillée.
--
--  Le niveau est volontairement qualitatif, à trois valeurs, et non une
--  note : c'est le choix du groupe, plus proche des livrets d'apprentissage
--  réels et plus rapide à saisir.
--
--  POINT DE CONCEPTION : Evaluation ne référence pas le candidat et la
--  séance séparément, mais la ligne de Presence qui les relie déjà. Cela
--  garantit par clé étrangère qu'on ne peut pas évaluer un candidat sur une
--  séance à laquelle il n'était pas inscrit, et évite de stocker deux fois
--  la même information (3FN).

CREATE TABLE Evaluation (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_presence   INT UNSIGNED NOT NULL COMMENT 'Le couple seance + candidat, via la feuille de presence',
    id_competence INT UNSIGNED NOT NULL,
    niveau        VARCHAR(12)  NOT NULL COMMENT 'non_vu, a_travailler ou acquis',
    commentaire   VARCHAR(255) NULL     COMMENT 'Remarque libre du moniteur',

    CONSTRAINT pk_evaluation PRIMARY KEY (id),

    -- Une compétence n'est appréciée qu'une fois par séance et par candidat.
    CONSTRAINT uq_evaluation UNIQUE (id_presence, id_competence),

    CONSTRAINT fk_evaluation_presence FOREIGN KEY (id_presence)
        REFERENCES Presence (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_evaluation_competence FOREIGN KEY (id_competence)
        REFERENCES Competence (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT ck_evaluation_niveau CHECK (niveau IN ('non_vu', 'a_travailler', 'acquis'))
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Appreciation des competences par seance';

CREATE INDEX ix_evaluation_competence ON Evaluation (id_competence);

-- -----------------------------------------------------------------------------
--  Table Paiement — versements des candidats
-- -----------------------------------------------------------------------------
--  Seuls les espèces et le chèque sont acceptés (décision du groupe).
--  La suppression d'un candidat est interdite s'il reste des paiements
--  enregistrés : la comptabilité ne doit pas disparaître par accident.

CREATE TABLE Paiement (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_candidat    INT UNSIGNED  NOT NULL,
    montant        DECIMAL(10,2) NOT NULL COMMENT 'Montant verse, en FCFA',
    `date`         DATE          NOT NULL COMMENT 'Date du versement',
    type_versement VARCHAR(10)   NOT NULL COMMENT 'especes ou cheque',

    CONSTRAINT pk_paiement PRIMARY KEY (id),

    CONSTRAINT fk_paiement_candidat FOREIGN KEY (id_candidat)
        REFERENCES Candidat (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT ck_paiement_montant CHECK (montant > 0),
    CONSTRAINT ck_paiement_type    CHECK (type_versement IN ('especes', 'cheque'))
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Versements effectues par les candidats';

CREATE INDEX ix_paiement_candidat ON Paiement (id_candidat, `date`);

-- -----------------------------------------------------------------------------
--  Table Examen — sessions d'examen organisées
-- -----------------------------------------------------------------------------
--  Deux examens du même type ne peuvent pas être organisés le même jour au
--  même endroit.

CREATE TABLE Examen (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type   VARCHAR(8)   NOT NULL COMMENT 'code ou conduite',
    `date` DATE         NOT NULL,
    lieu   VARCHAR(100) NOT NULL COMMENT 'Centre examen',

    CONSTRAINT pk_examen      PRIMARY KEY (id),
    CONSTRAINT uq_examen      UNIQUE (type, `date`, lieu),
    CONSTRAINT ck_examen_type CHECK (type IN ('code', 'conduite')),
    CONSTRAINT ck_examen_lieu CHECK (CHAR_LENGTH(TRIM(lieu)) >= 3)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Sessions examen';

CREATE INDEX ix_examen_date ON Examen (`date`);

-- -----------------------------------------------------------------------------
--  Table Resultat — résultats des candidats aux examens
-- -----------------------------------------------------------------------------
--  La note est exprimée sur 20 et peut rester vide tant que la correction
--  n'est pas saisie. Le seuil d'admission (12 par défaut) est enregistré
--  dans la table Configuration et vérifié côté serveur, car une contrainte
--  CHECK ne peut pas interroger une autre table.

CREATE TABLE Resultat (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_examen   INT UNSIGNED NOT NULL,
    id_candidat INT UNSIGNED NOT NULL,
    resultat    VARCHAR(8)   NOT NULL COMMENT 'admis ou ajourne',
    note        DECIMAL(4,2) NULL     COMMENT 'Note sur 20, vide si non corrigee',

    CONSTRAINT pk_resultat PRIMARY KEY (id),

    -- Un candidat n'a qu'un seul résultat par session d'examen.
    CONSTRAINT uq_resultat_examen_candidat UNIQUE (id_examen, id_candidat),

    CONSTRAINT fk_resultat_examen FOREIGN KEY (id_examen)
        REFERENCES Examen (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_resultat_candidat FOREIGN KEY (id_candidat)
        REFERENCES Candidat (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT ck_resultat_valeur CHECK (resultat IN ('admis', 'ajourne')),
    CONSTRAINT ck_resultat_note   CHECK (note IS NULL OR (note >= 0 AND note <= 20))
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Resultats obtenus aux examens';

CREATE INDEX ix_resultat_candidat ON Resultat (id_candidat);

-- =============================================================================
--  4. Données de référence
-- =============================================================================
--  Ces enregistrements ne sont pas des données de test : l'application ne
--  peut pas fonctionner sans eux. Les jeux de données de démonstration sont
--  dans database/donnees_test.sql.

-- Catégories de permis et exigences, telles qu'arbitrées par le groupe.
INSERT INTO CategoriePermis (code, libelle, heures_min_conduite, frais_formation_defaut) VALUES
    ('A', 'Motocyclette',             15,  75000.00),
    ('B', 'Véhicule léger (voiture)', 20, 150000.00),
    ('C', 'Poids lourd',              30, 250000.00),
    ('D', 'Transport en commun',      30, 300000.00);

-- Paramètres généraux modifiables par le gérant (règle de gestion n° 3).
INSERT INTO Configuration (cle, valeur, libelle) VALUES
    ('nom_auto_ecole',          'Auto-école du Groupe 11', 'Nom affiché dans l''en-tête et sur les reçus'),
    ('ville',                   'Niamey',                  'Ville de l''auto-école'),
    ('monnaie',                 'FCFA',                    'Monnaie utilisée pour les montants'),
    ('heures_min_conduite',     '20',                      'Heures de conduite exigées par défaut si la catégorie n''en précise pas'),
    ('note_maximale',           '20',                      'Note maximale d''un examen'),
    ('note_admission',          '12',                      'Note minimale pour être admis à un examen'),
    ('duree_seance_conduite',   '60',                      'Durée d''une séance de conduite, en minutes'),
    ('duree_seance_code',       '120',                     'Durée d''une séance de code, en minutes'),
    ('heure_ouverture',         '08:00',                   'Heure d''ouverture de l''auto-école'),
    ('heure_fermeture',         '18:00',                   'Heure de fermeture de l''auto-école'),
    ('jours_ouverture',         '1,2,3,4,5,6',             'Jours d''ouverture, de 1 pour lundi à 7 pour dimanche'),
    ('places_max_code',         '25',                      'Nombre maximal de candidats dans une séance de code'),
    ('places_max_conduite',     '2',                       'Nombre maximal de candidats dans une séance de conduite'),
    ('elements_par_page',       '20',                      'Nombre d''éléments affichés par page dans les listes'),
    ('solde_exige_pour_examen', '1',                       'Si 1, le solde doit être réglé pour s''inscrire à un examen');

-- Domaines de compétences, dans l'ordre de la fiche de progression.
INSERT INTO DomaineCompetence (id, libelle, ordre) VALUES
    (1, 'Maîtriser le véhicule',                  1),
    (2, 'Appréhender la route et la circulation', 2),
    (3, 'Circuler dans des conditions variées',   3),
    (4, 'Pratiquer une conduite autonome',        4);

-- Référentiel des compétences évaluées par le moniteur. La colonne « ordre »
-- suit la progression pédagogique : les premières compétences sont abordées
-- dès les premières heures, les dernières juste avant l'examen.
INSERT INTO Competence (id, id_domaine, libelle, ordre) VALUES
    ( 1, 1, 'S''installer au poste de conduite',               1),
    ( 2, 1, 'Démarrer et s''arrêter en sécurité',              2),
    ( 3, 1, 'Doser l''accélération et le freinage',            3),
    ( 4, 1, 'Utiliser la boîte de vitesses',                   4),
    ( 5, 1, 'Diriger le véhicule en courbe',                   5),
    ( 6, 2, 'Rechercher les indices utiles',                   6),
    ( 7, 2, 'Respecter la signalisation',                      7),
    ( 8, 2, 'Maintenir les distances de sécurité',             8),
    ( 9, 2, 'Franchir une intersection',                       9),
    (10, 2, 'Négocier un rond-point',                         10),
    (11, 3, 'Circuler en agglomération',                      11),
    (12, 3, 'Circuler hors agglomération',                    12),
    (13, 3, 'Dépasser et être dépassé',                       13),
    (14, 3, 'Conduire de nuit ou par visibilité réduite',     14),
    (15, 4, 'Stationner en créneau',                          15),
    (16, 4, 'Stationner en bataille',                         16),
    (17, 4, 'Faire demi-tour en sécurité',                    17),
    (18, 4, 'Conduire en autonomie sur un trajet complet',    18);

-- =============================================================================
--  Fin du script. Pour charger les données de démonstration, exécuter
--  ensuite database/donnees_test.sql.
-- =============================================================================
