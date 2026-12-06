-- =============================================================================
--  Projet   : AUTO_ECOLE_G11 — Gestion d'une auto-école
--  Fichier  : database/donnees_test.sql
--  Objet    : jeu de données de démonstration
--  Groupe   : n° 11 — Djibo Tahirou Mariam, Abdoul Malik Saley
-- =============================================================================
--
--  À exécuter APRÈS database/creation.sql.
--
--     C:\xampp\mysql\bin\mysql.exe -u root < database/donnees_test.sql
--
--  ATTENTION : ce script vide les tables de données avant de les remplir.
--  Les tables de référence CategoriePermis et Configuration ne sont pas
--  touchées : elles sont alimentées par creation.sql.
--
-- -----------------------------------------------------------------------------
--  MOT DE PASSE DES COMPTES DE TEST
-- -----------------------------------------------------------------------------
--  Tous les comptes de démonstration partagent le même mot de passe :
--
--        Auto2026!
--
--  L'empreinte stockée a été produite par password_hash() de PHP 8.2
--  (bcrypt, coût 10) et vérifiée avec password_verify(). Il s'agit de
--  données de démonstration : en exploitation réelle, chaque utilisateur
--  choisit son propre mot de passe.
--
-- -----------------------------------------------------------------------------
--  VOLUMES
-- -----------------------------------------------------------------------------
--    Utilisateur ....  43      Seance ........  75
--    Moniteur .......  20      Presence ...... ~200 (séances collectives)
--    Vehicule .......  20      Paiement ......  42
--    Candidat .......  24      Examen ........  20
--                              Resultat ......  24
--
-- -----------------------------------------------------------------------------
--  SCÉNARIOS COUVERTS (pour démontrer les règles de gestion)
-- -----------------------------------------------------------------------------
--    Mariama Hama (1) .... code obtenu, 20 h faites, soldé
--                          -> éligible à l'examen de conduite
--    Boubacar Abdou (2) .. code obtenu, 20 h faites, SOLDE DE 50 000 FCFA
--                          -> bloqué par la règle n° 4
--    Amina Garba (3) ..... code obtenu, soldé, seulement 8 h sur 20
--                          -> bloquée par la règle n° 2
--    Kadidja Maiga (13) .. 20 h faites, soldée, PAS ENCORE LE CODE
--                          -> bloquée par la règle n° 2
--    Mahamadou Sani (6) .. 12 h sur 30 et solde de 70 000 FCFA
--                          -> bloqué deux fois
--    Safia Ibrahim (7) ... code et conduite obtenus -> formation terminée
--    Halima Nouhou (15) .. permis A obtenu -> formation terminée
--    Hassane Moussa (4) .. ajourné deux fois au code
--
-- =============================================================================

USE auto_ecole_g11;
SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
--  1. Vidage des tables de données
-- -----------------------------------------------------------------------------
--  TRUNCATE remet aussi les compteurs AUTO_INCREMENT à 1, ce qui rend les
--  identifiants utilisés ci-dessous prévisibles et le script rejouable.

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE Resultat;
TRUNCATE TABLE Evaluation;
TRUNCATE TABLE Presence;
TRUNCATE TABLE Paiement;
TRUNCATE TABLE Seance;
TRUNCATE TABLE Examen;
TRUNCATE TABLE Vehicule;
TRUNCATE TABLE Moniteur;
TRUNCATE TABLE Candidat;
TRUNCATE TABLE Utilisateur;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
--  2. Comptes de connexion
-- -----------------------------------------------------------------------------
--  L'empreinte est placée dans une variable pour éviter de la répéter 43 fois
--  et pour garder le fichier lisible.

SET @empreinte = '$2y$10$phihTSVMJkl6B3RR/zGtR.W0TQuqK8f8jWNkkS4lAEBfDpusEK2fS';

-- Direction et secrétariat (3 comptes)
INSERT INTO Utilisateur (id, login, mot_de_passe_hash, role, actif, date_creation) VALUES
    (1, 'gerant.malik',      @empreinte, 'gerant',     TRUE, '2026-01-05 08:00:00'),
    (2, 'secretaire.mariam', @empreinte, 'secretaire', TRUE, '2026-01-05 08:15:00'),
    (3, 'secretaire.fati',   @empreinte, 'secretaire', TRUE, '2026-01-05 08:20:00');

-- Comptes des 20 moniteurs
INSERT INTO Utilisateur (id, login, mot_de_passe_hash, role, actif, date_creation) VALUES
    ( 4, 'ali.issoufou',       @empreinte, 'moniteur', TRUE,  '2026-01-06 08:00:00'),
    ( 5, 'sani.hamidou',       @empreinte, 'moniteur', TRUE,  '2026-01-06 08:05:00'),
    ( 6, 'moussa.garba',       @empreinte, 'moniteur', TRUE,  '2026-01-06 08:10:00'),
    ( 7, 'bachir.abdou',       @empreinte, 'moniteur', TRUE,  '2026-01-06 08:15:00'),
    ( 8, 'idrissa.oumarou',    @empreinte, 'moniteur', TRUE,  '2026-01-06 08:20:00'),
    ( 9, 'hassane.souley',     @empreinte, 'moniteur', TRUE,  '2026-01-06 08:25:00'),
    (10, 'ousmane.maiga',      @empreinte, 'moniteur', TRUE,  '2026-01-06 08:30:00'),
    (11, 'rabiou.zakari',      @empreinte, 'moniteur', TRUE,  '2026-01-06 08:35:00'),
    (12, 'yahaya.lawali',      @empreinte, 'moniteur', TRUE,  '2026-01-06 08:40:00'),
    (13, 'amadou.nouhou',      @empreinte, 'moniteur', TRUE,  '2026-01-06 08:45:00'),
    (14, 'boubacar.saidou',    @empreinte, 'moniteur', TRUE,  '2026-01-06 08:50:00'),
    (15, 'mahamadou.issaka',   @empreinte, 'moniteur', TRUE,  '2026-01-06 08:55:00'),
    (16, 'omar.salifou',       @empreinte, 'moniteur', TRUE,  '2026-01-06 09:00:00'),
    (17, 'souleymane.seyni',   @empreinte, 'moniteur', TRUE,  '2026-01-06 09:05:00'),
    (18, 'zakari.yacouba',     @empreinte, 'moniteur', TRUE,  '2026-01-06 09:10:00'),
    (19, 'ibrahim.adamou',     @empreinte, 'moniteur', TRUE,  '2026-01-06 09:15:00'),
    (20, 'sani.bello',         @empreinte, 'moniteur', FALSE, '2026-01-06 09:20:00'),
    (21, 'moussa.chaibou',     @empreinte, 'moniteur', TRUE,  '2026-01-06 09:25:00'),
    (22, 'aichatou.kane',      @empreinte, 'moniteur', TRUE,  '2026-01-06 09:30:00'),
    (23, 'hadiza.diallo',      @empreinte, 'moniteur', TRUE,  '2026-01-06 09:35:00');

-- Comptes des candidats. Les quatre derniers inscrits (21 à 24) n'ont pas
-- encore de compte : la secrétaire le leur créera plus tard.
INSERT INTO Utilisateur (id, login, mot_de_passe_hash, role, actif, date_creation) VALUES
    (24, 'mariama.hama',       @empreinte, 'candidat', TRUE,  '2026-01-15 09:00:00'),
    (25, 'boubacar.abdou',     @empreinte, 'candidat', TRUE,  '2026-01-20 09:00:00'),
    (26, 'amina.garba',        @empreinte, 'candidat', TRUE,  '2026-02-03 09:00:00'),
    (27, 'hassane.moussa',     @empreinte, 'candidat', TRUE,  '2026-02-10 09:00:00'),
    (28, 'zeinabou.ali',       @empreinte, 'candidat', TRUE,  '2026-02-17 09:00:00'),
    (29, 'mahamadou.sani',     @empreinte, 'candidat', TRUE,  '2026-03-02 09:00:00'),
    (30, 'safia.ibrahim',      @empreinte, 'candidat', TRUE,  '2026-01-12 09:00:00'),
    (31, 'nouhou.oumarou',     @empreinte, 'candidat', TRUE,  '2026-10-05 09:00:00'),
    (32, 'balkissa.yacouba',   @empreinte, 'candidat', TRUE,  '2026-03-16 09:00:00'),
    (33, 'omar.adamou',        @empreinte, 'candidat', TRUE,  '2026-04-06 09:00:00'),
    (34, 'ramatou.souley',     @empreinte, 'candidat', TRUE,  '2026-04-13 09:00:00'),
    (35, 'idrissa.lawali',     @empreinte, 'candidat', TRUE,  '2026-05-04 09:00:00'),
    (36, 'kadidja.maiga',      @empreinte, 'candidat', TRUE,  '2026-05-11 09:00:00'),
    (37, 'ousmane.zakari',     @empreinte, 'candidat', TRUE,  '2026-06-01 09:00:00'),
    (38, 'halima.nouhou',      @empreinte, 'candidat', TRUE,  '2026-01-26 09:00:00'),
    (39, 'rabiou.issaka',      @empreinte, 'candidat', TRUE,  '2026-10-12 09:00:00'),
    (40, 'nana.bello',         @empreinte, 'candidat', TRUE,  '2026-06-15 09:00:00'),
    (41, 'yahaya.chaibou',     @empreinte, 'candidat', TRUE,  '2026-07-06 09:00:00'),
    (42, 'salamatou.seyni',    @empreinte, 'candidat', TRUE,  '2026-07-13 09:00:00'),
    (43, 'abdoul.kane',        @empreinte, 'candidat', TRUE,  '2026-10-19 09:00:00');

-- -----------------------------------------------------------------------------
--  3. Moniteurs
-- -----------------------------------------------------------------------------

INSERT INTO Moniteur (id, id_utilisateur, nom, prenom, telephone, disponibilites) VALUES
    ( 1,  4, 'Issoufou', 'Ali',        '90112233', 'Lundi au vendredi, 08h-12h'),
    ( 2,  5, 'Hamidou',  'Sani',       '90112234', 'Lundi au vendredi, 08h-12h'),
    ( 3,  6, 'Garba',    'Moussa',     '90112235', 'Lundi au samedi, 08h-12h'),
    ( 4,  7, 'Abdou',    'Bachir',     '90112236', 'Mardi au samedi, 08h-12h'),
    ( 5,  8, 'Oumarou',  'Idrissa',    '90112237', 'Lundi, mercredi et vendredi, 08h-12h'),
    ( 6,  9, 'Souley',   'Hassane',    '90112238', 'Lundi au vendredi, 08h-12h'),
    ( 7, 10, 'Maiga',    'Ousmane',    '90112239', 'Mercredi au samedi, 08h-12h'),
    ( 8, 11, 'Zakari',   'Rabiou',     '90112240', 'Lundi au vendredi, 10h-13h, salle de code'),
    ( 9, 12, 'Lawali',   'Yahaya',     '90112241', 'Lundi au vendredi, 10h-13h, salle de code'),
    (10, 13, 'Nouhou',   'Amadou',     '90112242', 'Lundi au vendredi, 10h-13h, salle de code'),
    (11, 14, 'Saidou',   'Boubacar',   '90112243', 'Lundi au vendredi, 10h-13h, salle de code'),
    (12, 15, 'Issaka',   'Mahamadou',  '90112244', 'Mardi au samedi, 10h-13h, salle de code'),
    (13, 16, 'Salifou',  'Omar',       '90112245', 'Lundi au vendredi, 14h-18h'),
    (14, 17, 'Seyni',    'Souleymane', '90112246', 'Lundi au vendredi, 14h-18h'),
    (15, 18, 'Yacouba',  'Zakari',     '90112247', 'Mardi au samedi, 14h-18h'),
    (16, 19, 'Adamou',   'Ibrahim',    '90112248', 'Lundi au vendredi, 14h-18h'),
    (17, 20, 'Bello',    'Sani',       '90112249', 'En congé jusqu''en janvier 2027'),
    (18, 21, 'Chaibou',  'Moussa',     '90112250', 'Lundi au vendredi, 14h-18h'),
    (19, 22, 'Kane',     'Aichatou',   '90112251', 'Lundi au samedi, 14h-17h, spécialité moto'),
    (20, 23, 'Diallo',   'Hadiza',     '90112252', 'Mardi au samedi, 14h-17h, spécialité moto');

-- -----------------------------------------------------------------------------
--  4. Véhicules
-- -----------------------------------------------------------------------------
--  id_categorie : 1 = A (moto), 2 = B (voiture), 3 = C (poids lourd),
--                 4 = D (transport en commun)

INSERT INTO Vehicule (id, immatriculation, marque, modele, id_categorie, disponible) VALUES
    ( 1, 'NE-1001-A', 'Yamaha',      'YBR 125',     1, TRUE),
    ( 2, 'NE-1002-A', 'Honda',       'CG 125',      1, TRUE),
    ( 3, 'NE-1003-A', 'TVS',         'Star HLX',    1, TRUE),
    ( 4, 'NE-1004-A', 'Bajaj',       'Boxer 100',   1, TRUE),
    ( 5, 'NE-1005-A', 'Haojue',      'HJ 125',      1, TRUE),
    ( 6, 'NE-2001-B', 'Toyota',      'Corolla',     2, TRUE),
    ( 7, 'NE-2002-B', 'Nissan',      'Sunny',       2, TRUE),
    ( 8, 'NE-2003-B', 'Hyundai',     'Accent',      2, TRUE),
    ( 9, 'NE-2004-B', 'Kia',         'Rio',         2, TRUE),
    (10, 'NE-2005-B', 'Peugeot',     '206',         2, TRUE),
    (11, 'NE-2006-B', 'Renault',     'Clio',        2, TRUE),
    (12, 'NE-2007-B', 'Suzuki',      'Alto',        2, FALSE),
    (13, 'NE-2008-B', 'Toyota',      'Yaris',       2, TRUE),
    (14, 'NE-2009-B', 'Volkswagen',  'Polo',        2, TRUE),
    (15, 'NE-3001-C', 'Mercedes',    'Actros',      3, TRUE),
    (16, 'NE-3002-C', 'Renault',     'Kerax',       3, TRUE),
    (17, 'NE-3003-C', 'Volvo',       'FH 12',       3, FALSE),
    (18, 'NE-4001-D', 'Toyota',      'Coaster',     4, TRUE),
    (19, 'NE-4002-D', 'Mercedes',    'Sprinter',    4, TRUE),
    (20, 'NE-4003-D', 'Iveco',       'Daily',       4, TRUE);

-- -----------------------------------------------------------------------------
--  5. Candidats
-- -----------------------------------------------------------------------------
--  Balkissa Yacouba (9) bénéficie d'une remise : 140 000 au lieu de 150 000.
--  C'est le cas qui montre que frais_formation peut différer du tarif par
--  défaut de la catégorie.

INSERT INTO Candidat (id, id_utilisateur, nom, prenom, date_naissance, sexe, telephone,
                      adresse, id_categorie, date_inscription, pieces_fournies, frais_formation) VALUES
    ( 1, 24, 'Hama',     'Mariama',    '2003-04-12', 'F', '96554401', 'Yantala, Niamey',        2, '2026-01-15', 'Acte de naissance, 4 photos, certificat de résidence', 150000.00),
    ( 2, 25, 'Abdou',    'Boubacar',   '2001-08-23', 'M', '96554402', 'Lazaret, Niamey',        2, '2026-01-20', 'Acte de naissance, 4 photos',                          150000.00),
    ( 3, 26, 'Garba',    'Amina',      '2004-02-05', 'F', '96554403', 'Dar es Salam, Niamey',   2, '2026-02-03', 'Acte de naissance, 4 photos, certificat de résidence', 150000.00),
    ( 4, 27, 'Moussa',   'Hassane',    '2000-11-30', 'M', '96554404', 'Koira Kano, Niamey',     2, '2026-02-10', 'Acte de naissance, 4 photos',                          150000.00),
    ( 5, 28, 'Ali',      'Zeinabou',   '2005-06-18', 'F', '96554405', 'Banifandou, Niamey',     1, '2026-02-17', 'Acte de naissance, 4 photos',                          75000.00),
    ( 6, 29, 'Sani',     'Mahamadou',  '1998-03-09', 'M', '96554406', 'Gamkalley, Niamey',      3, '2026-03-02', 'Acte de naissance, 4 photos, certificat médical',      250000.00),
    ( 7, 30, 'Ibrahim',  'Safia',      '2002-09-27', 'F', '96554407', 'Plateau, Niamey',        2, '2026-01-12', 'Dossier complet',                                      150000.00),
    ( 8, 31, 'Oumarou',  'Nouhou',     '2003-12-14', 'M', '96554408', 'Talladjé, Niamey',       2, '2026-10-05', 'Acte de naissance, photos manquantes',                 150000.00),
    ( 9, 32, 'Yacouba',  'Balkissa',   '2004-07-21', 'F', '96554409', 'Kouara Kano, Niamey',    2, '2026-03-16', 'Dossier complet',                                      140000.00),
    (10, 33, 'Adamou',   'Omar',       '2005-01-08', 'M', '96554410', 'Aéroport, Niamey',       1, '2026-04-06', 'Acte de naissance, 4 photos',                          75000.00),
    (11, 34, 'Souley',   'Ramatou',    '2002-05-16', 'F', '96554411', 'Madina, Niamey',         2, '2026-04-13', 'Dossier complet',                                      150000.00),
    (12, 35, 'Lawali',   'Idrissa',    '1996-10-02', 'M', '96554412', 'Route Filingué, Niamey', 4, '2026-05-04', 'Acte de naissance, certificat médical',                300000.00),
    (13, 36, 'Maiga',    'Kadidja',    '2003-03-25', 'F', '96554413', 'Francophonie, Niamey',   2, '2026-05-11', 'Dossier complet',                                      150000.00),
    (14, 37, 'Zakari',   'Ousmane',    '2001-07-11', 'M', '96554414', 'Bobiel, Niamey',         2, '2026-06-01', 'Acte de naissance, 4 photos',                          150000.00),
    (15, 38, 'Nouhou',   'Halima',     '2004-11-04', 'F', '96554415', 'Niamey 2000, Niamey',    1, '2026-01-26', 'Dossier complet',                                      75000.00),
    (16, 39, 'Issaka',   'Rabiou',     '1999-04-19', 'M', '96554416', 'Saga, Niamey',           3, '2026-10-12', 'Certificat médical manquant',                          250000.00),
    (17, 40, 'Bello',    'Nana',       '2003-08-07', 'F', '96554417', 'Karadjé, Niamey',        2, '2026-06-15', 'Dossier complet',                                      150000.00),
    (18, 41, 'Chaibou',  'Yahaya',     '2002-01-23', 'M', '96554418', 'Tondibiah, Niamey',      2, '2026-07-06', 'Dossier complet',                                      150000.00),
    (19, 42, 'Seyni',    'Salamatou',  '2004-05-29', 'F', '96554419', 'Recasement, Niamey',     2, '2026-07-13', 'Acte de naissance, 4 photos',                          150000.00),
    (20, 43, 'Kane',     'Abdoul',     '1997-02-13', 'M', '96554420', 'Boukoki, Niamey',        4, '2026-10-19', 'Acte de naissance, certificat médical',                300000.00),
    (21, NULL, 'Diallo', 'Roukayatou', '2005-09-16', 'F', '96554421', 'Yantala Haut, Niamey',   2, '2026-11-02', 'Acte de naissance, 4 photos',                          150000.00),
    (22, NULL, 'Salifou','Amadou',     '2006-03-03', 'M', '96554422', 'Pays-Bas, Niamey',       1, '2026-11-09', 'Acte de naissance, 2 photos',                          75000.00),
    (23, NULL, 'Hamidou','Aichatou',   '2004-12-28', 'F', '96554423', 'Zabarkan, Niamey',       2, '2026-11-16', 'Dossier complet',                                      150000.00),
    (24, NULL, 'Issoufou','Souleymane','1998-06-10', 'M', '96554424', 'Lamordé, Niamey',        3, '2026-11-23', 'Acte de naissance, certificat médical',                250000.00);

-- -----------------------------------------------------------------------------
--  6. Sessions d'examen
-- -----------------------------------------------------------------------------
--  Sessions organisées sur l'année 2026, les deux dernières étant à venir.

INSERT INTO Examen (id, type, `date`, lieu) VALUES
    ( 1, 'code',     '2026-02-20', 'Centre d''examen de Niamey'),
    ( 2, 'conduite', '2026-02-27', 'Centre d''examen de Niamey'),
    ( 3, 'code',     '2026-03-20', 'Centre d''examen de Niamey'),
    ( 4, 'conduite', '2026-03-27', 'Centre d''examen de Niamey'),
    ( 5, 'code',     '2026-04-17', 'Centre d''examen de Niamey'),
    ( 6, 'conduite', '2026-04-24', 'Centre d''examen de Niamey'),
    ( 7, 'code',     '2026-05-15', 'Centre d''examen de Dosso'),
    ( 8, 'conduite', '2026-05-22', 'Centre d''examen de Dosso'),
    ( 9, 'code',     '2026-06-19', 'Centre d''examen de Niamey'),
    (10, 'conduite', '2026-06-26', 'Centre d''examen de Niamey'),
    (11, 'code',     '2026-07-17', 'Centre d''examen de Maradi'),
    (12, 'conduite', '2026-07-24', 'Centre d''examen de Maradi'),
    (13, 'code',     '2026-09-18', 'Centre d''examen de Niamey'),
    (14, 'conduite', '2026-09-25', 'Centre d''examen de Niamey'),
    (15, 'code',     '2026-10-16', 'Direction des Transports Terrestres, Niamey'),
    (16, 'conduite', '2026-10-23', 'Direction des Transports Terrestres, Niamey'),
    (17, 'code',     '2026-11-20', 'Direction des Transports Terrestres, Niamey'),
    (18, 'conduite', '2026-11-27', 'Direction des Transports Terrestres, Niamey'),
    (19, 'code',     '2026-12-18', 'Centre d''examen de Niamey'),
    (20, 'conduite', '2026-12-24', 'Centre d''examen de Niamey');

-- -----------------------------------------------------------------------------
--  7. Résultats aux examens
-- -----------------------------------------------------------------------------
--  Rappel : la note est sur 20 et le seuil d'admission est de 12. La
--  cohérence entre la note et la mention est garantie côté serveur, la base
--  ne vérifiant que l'intervalle 0-20.

INSERT INTO Resultat (id, id_examen, id_candidat, resultat, note) VALUES
    -- Examen du code du 19 juin 2026
    ( 1,  9,  7, 'admis',   17.00),
    -- Examen du code du 17 juillet 2026
    ( 2, 11, 15, 'admis',   14.00),
    -- Examen de conduite du 24 juillet 2026 : Halima obtient son permis A
    ( 3, 12, 15, 'admis',   16.00),
    -- Examen du code du 18 septembre 2026
    ( 4, 13,  5, 'admis',   16.00),
    ( 5, 13,  6, 'admis',   12.50),
    ( 6, 13, 12, 'admis',   13.00),
    -- Examen du code du 16 octobre 2026
    ( 7, 15,  1, 'admis',   15.50),
    ( 8, 15,  2, 'admis',   13.00),
    ( 9, 15,  4, 'ajourne',  9.00),
    (10, 15, 10, 'admis',   12.00),
    (11, 15, 11, 'ajourne',  7.50),
    -- Examen de conduite du 23 octobre 2026 : Safia obtient son permis B
    (12, 16,  7, 'admis',   15.00),
    -- Examen du code du 20 novembre 2026
    (13, 17,  3, 'admis',   14.00),
    (14, 17,  4, 'ajourne', 10.50),
    (15, 17,  9, 'ajourne',  8.00),
    (16, 17, 11, 'ajourne', 11.00),
    (17, 17, 14, 'admis',   12.00),
    (18, 17, 17, 'admis',   12.50),
    (19, 17, 18, 'ajourne',  9.50),
    (20, 17, 19, 'admis',   13.00),
    (21, 17, 21, 'ajourne',  6.00),
    (22, 17, 23, 'admis',   12.00),
    -- Examen de conduite du 27 novembre 2026 : Mariama échoue, elle repassera
    (23, 18,  1, 'ajourne', 10.00),
    -- Zeinabou est ajournée à la conduite, mais le centre d'examen n'a pas
    -- encore communiqué sa note : la colonne note reste vide. Elle remplit
    -- toujours les conditions pour se réinscrire.
    (24, 18,  5, 'ajourne',  NULL);

-- -----------------------------------------------------------------------------
--  8. Paiements
-- -----------------------------------------------------------------------------
--  Seuls les espèces et le chèque sont acceptés (décision du groupe).
--  Le solde d'un candidat vaut frais_formation moins la somme de ses
--  versements. Un solde non nul bloque l'inscription à un examen.

INSERT INTO Paiement (id_candidat, montant, `date`, type_versement) VALUES
    -- Mariama Hama : 150 000 réglés en trois fois, solde nul
    ( 1,  60000.00, '2026-01-15', 'especes'),
    ( 1,  50000.00, '2026-04-10', 'especes'),
    ( 1,  40000.00, '2026-08-20', 'cheque'),
    -- Boubacar Abdou : 100 000 versés sur 150 000, il reste 50 000
    ( 2,  60000.00, '2026-01-20', 'especes'),
    ( 2,  40000.00, '2026-05-15', 'especes'),
    -- Amina Garba : soldée
    ( 3,  50000.00, '2026-02-03', 'especes'),
    ( 3,  50000.00, '2026-05-04', 'cheque'),
    ( 3,  50000.00, '2026-09-07', 'especes'),
    -- Hassane Moussa : soldé
    ( 4, 100000.00, '2026-02-10', 'cheque'),
    ( 4,  50000.00, '2026-06-08', 'especes'),
    -- Zeinabou Ali : soldée (permis A)
    ( 5,  40000.00, '2026-02-17', 'especes'),
    ( 5,  35000.00, '2026-05-18', 'especes'),
    -- Mahamadou Sani : 180 000 sur 250 000, il reste 70 000
    ( 6, 100000.00, '2026-03-02', 'cheque'),
    ( 6,  80000.00, '2026-07-06', 'cheque'),
    -- Safia Ibrahim : soldée, formation terminée
    ( 7,  50000.00, '2026-01-12', 'especes'),
    ( 7,  50000.00, '2026-03-09', 'especes'),
    ( 7,  50000.00, '2026-05-11', 'cheque'),
    -- Nouhou Oumarou : nouvel inscrit, premier versement
    ( 8,  50000.00, '2026-10-05', 'especes'),
    -- Balkissa Yacouba : remise accordée, 75 000 versés sur 140 000
    ( 9,  75000.00, '2026-03-16', 'especes'),
    -- Omar Adamou : soldé
    (10,  75000.00, '2026-04-06', 'cheque'),
    -- Ramatou Souley : soldée
    (11, 100000.00, '2026-04-13', 'especes'),
    (11,  50000.00, '2026-08-10', 'especes'),
    -- Idrissa Lawali : 200 000 sur 300 000
    (12, 150000.00, '2026-05-04', 'cheque'),
    (12,  50000.00, '2026-09-14', 'especes'),
    -- Kadidja Maiga : soldée
    (13,  60000.00, '2026-05-11', 'especes'),
    (13,  50000.00, '2026-08-17', 'especes'),
    (13,  40000.00, '2026-10-12', 'cheque'),
    -- Ousmane Zakari : 75 000 sur 150 000
    (14,  75000.00, '2026-06-01', 'especes'),
    -- Halima Nouhou : soldée, permis A obtenu
    (15,  40000.00, '2026-01-26', 'especes'),
    (15,  35000.00, '2026-03-23', 'especes'),
    -- Rabiou Issaka : premier versement
    (16, 100000.00, '2026-10-12', 'cheque'),
    -- Nana Bello : 100 000 sur 150 000
    (17,  60000.00, '2026-06-15', 'especes'),
    (17,  40000.00, '2026-09-21', 'especes'),
    -- Yahaya Chaibou : soldé
    (18,  50000.00, '2026-07-06', 'especes'),
    (18,  50000.00, '2026-09-07', 'especes'),
    (18,  50000.00, '2026-11-02', 'cheque'),
    -- Salamatou Seyni : 50 000 sur 150 000
    (19,  50000.00, '2026-07-13', 'especes'),
    -- Abdoul Kane : premier versement
    (20, 100000.00, '2026-10-19', 'cheque'),
    -- Les quatre derniers inscrits
    (21,  50000.00, '2026-11-02', 'especes'),
    (22,  25000.00, '2026-11-09', 'especes'),
    (23,  75000.00, '2026-11-16', 'especes'),
    (24, 100000.00, '2026-11-23', 'cheque');

-- -----------------------------------------------------------------------------
--  9. Séances
-- -----------------------------------------------------------------------------
--  Les séances sont regroupées par bloc. Chaque bloc correspond au suivi
--  d'un ou deux candidats avec un moniteur et un véhicule dédiés, ce qui
--  garantit l'absence de double réservation dans le jeu de données.
--
--  Blocs 1 et 2 : 10 séances de 2 h = 20 h, le minimum pour le permis B.

-- Bloc 1 — ids 1 à 10 — Mariama (1) et Boubacar (2) — moniteur 1, Corolla
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    ( 1, 'conduite', '2026-09-07', '08:00:00', '10:00:00', 1, 6),
    ( 2, 'conduite', '2026-09-09', '08:00:00', '10:00:00', 1, 6),
    ( 3, 'conduite', '2026-09-14', '08:00:00', '10:00:00', 1, 6),
    ( 4, 'conduite', '2026-09-16', '08:00:00', '10:00:00', 1, 6),
    ( 5, 'conduite', '2026-09-21', '08:00:00', '10:00:00', 1, 6),
    ( 6, 'conduite', '2026-09-23', '08:00:00', '10:00:00', 1, 6),
    ( 7, 'conduite', '2026-09-28', '08:00:00', '10:00:00', 1, 6),
    ( 8, 'conduite', '2026-09-30', '08:00:00', '10:00:00', 1, 6),
    ( 9, 'conduite', '2026-10-05', '08:00:00', '10:00:00', 1, 6),
    (10, 'conduite', '2026-10-07', '08:00:00', '10:00:00', 1, 6);

-- Bloc 2 — ids 11 à 20 — Safia (7) et Kadidja (13) — moniteur 2, Sunny
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (11, 'conduite', '2026-09-08', '08:00:00', '10:00:00', 2, 7),
    (12, 'conduite', '2026-09-10', '08:00:00', '10:00:00', 2, 7),
    (13, 'conduite', '2026-09-15', '08:00:00', '10:00:00', 2, 7),
    (14, 'conduite', '2026-09-17', '08:00:00', '10:00:00', 2, 7),
    (15, 'conduite', '2026-09-22', '08:00:00', '10:00:00', 2, 7),
    (16, 'conduite', '2026-09-24', '08:00:00', '10:00:00', 2, 7),
    (17, 'conduite', '2026-09-29', '08:00:00', '10:00:00', 2, 7),
    (18, 'conduite', '2026-10-01', '08:00:00', '10:00:00', 2, 7),
    (19, 'conduite', '2026-10-06', '08:00:00', '10:00:00', 2, 7),
    (20, 'conduite', '2026-10-08', '08:00:00', '10:00:00', 2, 7);

-- Bloc 3 — ids 21 à 24 — Amina (3) et Ousmane (14) — 8 h seulement
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (21, 'conduite', '2026-10-12', '08:00:00', '10:00:00', 3, 8),
    (22, 'conduite', '2026-10-14', '08:00:00', '10:00:00', 3, 8),
    (23, 'conduite', '2026-10-19', '08:00:00', '10:00:00', 3, 8),
    (24, 'conduite', '2026-10-21', '08:00:00', '10:00:00', 3, 8);

-- Bloc 4 — ids 25 à 29 — Hassane (4) et Ramatou (11) — 10 h
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (25, 'conduite', '2026-10-13', '08:00:00', '10:00:00', 4, 9),
    (26, 'conduite', '2026-10-15', '08:00:00', '10:00:00', 4, 9),
    (27, 'conduite', '2026-10-20', '08:00:00', '10:00:00', 4, 9),
    (28, 'conduite', '2026-10-22', '08:00:00', '10:00:00', 4, 9),
    (29, 'conduite', '2026-10-27', '08:00:00', '10:00:00', 4, 9);

-- Bloc 5 — ids 30 à 32 — Nana (17) et Salamatou (19) — 6 h
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (30, 'conduite', '2026-11-02', '08:00:00', '10:00:00', 5, 10),
    (31, 'conduite', '2026-11-04', '08:00:00', '10:00:00', 5, 10),
    (32, 'conduite', '2026-11-09', '08:00:00', '10:00:00', 5, 10);

-- Bloc 6 — ids 33 à 37 — Zeinabou (5), moto, séances de 3 h = 15 h
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (33, 'conduite', '2026-10-05', '14:00:00', '17:00:00', 19, 1),
    (34, 'conduite', '2026-10-12', '14:00:00', '17:00:00', 19, 1),
    (35, 'conduite', '2026-10-19', '14:00:00', '17:00:00', 19, 1),
    (36, 'conduite', '2026-10-26', '14:00:00', '17:00:00', 19, 1),
    (37, 'conduite', '2026-11-02', '14:00:00', '17:00:00', 19, 1);

-- Bloc 7 — ids 38 à 42 — Halima (15), moto, 15 h avant son examen de juillet
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (38, 'conduite', '2026-05-05', '14:00:00', '17:00:00', 20, 2),
    (39, 'conduite', '2026-05-12', '14:00:00', '17:00:00', 20, 2),
    (40, 'conduite', '2026-05-19', '14:00:00', '17:00:00', 20, 2),
    (41, 'conduite', '2026-05-26', '14:00:00', '17:00:00', 20, 2),
    (42, 'conduite', '2026-06-02', '14:00:00', '17:00:00', 20, 2);

-- Bloc 8 — ids 43 et 44 — Omar (10), moto, 6 h sur 15
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (43, 'conduite', '2026-11-09', '14:00:00', '17:00:00', 19, 3),
    (44, 'conduite', '2026-11-16', '14:00:00', '17:00:00', 19, 3);

-- Bloc 9 — ids 45 à 50 — Mahamadou (6), poids lourd, 12 h sur 30
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (45, 'conduite', '2026-11-03', '08:00:00', '10:00:00', 6, 15),
    (46, 'conduite', '2026-11-05', '08:00:00', '10:00:00', 6, 15),
    (47, 'conduite', '2026-11-10', '08:00:00', '10:00:00', 6, 15),
    (48, 'conduite', '2026-11-12', '08:00:00', '10:00:00', 6, 15),
    (49, 'conduite', '2026-11-17', '08:00:00', '10:00:00', 6, 15),
    (50, 'conduite', '2026-11-19', '08:00:00', '10:00:00', 6, 15);

-- Bloc 10 — ids 51 et 52 — Idrissa (12), transport en commun, 4 h sur 30
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (51, 'conduite', '2026-11-04', '08:00:00', '10:00:00', 7, 18),
    (52, 'conduite', '2026-11-06', '08:00:00', '10:00:00', 7, 18);

-- Bloc 11 — ids 53 à 62 — séances de code collectives, en salle, sans véhicule
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (53, 'code', '2026-09-01', '10:30:00', '12:30:00',  8, NULL),
    (54, 'code', '2026-09-15', '10:30:00', '12:30:00',  8, NULL),
    (55, 'code', '2026-09-29', '10:30:00', '12:30:00',  9, NULL),
    (56, 'code', '2026-10-06', '10:30:00', '12:30:00',  9, NULL),
    (57, 'code', '2026-10-13', '10:30:00', '12:30:00', 10, NULL),
    (58, 'code', '2026-10-20', '10:30:00', '12:30:00', 10, NULL),
    (59, 'code', '2026-11-03', '10:30:00', '12:30:00', 11, NULL),
    (60, 'code', '2026-11-10', '10:30:00', '12:30:00', 11, NULL),
    (61, 'code', '2026-11-17', '10:30:00', '12:30:00', 12, NULL),
    (62, 'code', '2026-11-24', '10:30:00', '12:30:00', 12, NULL);

-- Bloc 12 — ids 63 à 75 — séances à venir en décembre 2026.
-- Elles alimentent le calendrier FullCalendar et leur appel n'est pas fait.
INSERT INTO Seance (id, type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule) VALUES
    (63, 'code',     '2026-12-01', '10:30:00', '12:30:00',  8, NULL),
    (64, 'code',     '2026-12-08', '10:30:00', '12:30:00',  8, NULL),
    (65, 'code',     '2026-12-15', '10:30:00', '12:30:00',  9, NULL),
    (66, 'conduite', '2026-12-02', '08:00:00', '10:00:00',  3, 8),
    (67, 'conduite', '2026-12-04', '08:00:00', '10:00:00',  3, 8),
    (68, 'conduite', '2026-12-09', '08:00:00', '10:00:00',  3, 8),
    (69, 'conduite', '2026-12-03', '08:00:00', '10:00:00',  4, 9),
    (70, 'conduite', '2026-12-10', '08:00:00', '10:00:00',  4, 9),
    (71, 'conduite', '2026-12-07', '08:00:00', '10:00:00',  5, 10),
    (72, 'conduite', '2026-12-14', '08:00:00', '10:00:00',  5, 10),
    (73, 'conduite', '2026-12-08', '08:00:00', '10:00:00',  6, 15),
    (74, 'conduite', '2026-12-09', '08:00:00', '10:00:00',  7, 18),
    (75, 'conduite', '2026-12-07', '14:00:00', '17:00:00', 19, 3);

-- -----------------------------------------------------------------------------
--  10. Présences
-- -----------------------------------------------------------------------------
--  Rappel : une ligne dans Presence signifie que le candidat est inscrit à
--  la séance. La colonne present vaut TRUE s'il était là, FALSE s'il était
--  absent, et NULL tant que le moniteur n'a pas fait l'appel.
--
--  Les séances de conduite sont renseignées par bloc, avec INSERT ... SELECT
--  pour éviter de recopier des centaines de lignes à la main.

-- Bloc 1 : Mariama (1) et Boubacar (2), tous présents, 20 h chacun
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, TRUE FROM Seance s JOIN Candidat c ON c.id IN (1, 2)
WHERE s.id BETWEEN 1 AND 10;

-- Bloc 2 : Safia (7) et Kadidja (13), 20 h chacune
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, TRUE FROM Seance s JOIN Candidat c ON c.id IN (7, 13)
WHERE s.id BETWEEN 11 AND 20;

-- Bloc 3 : Amina (3) et Ousmane (14), 8 h chacun
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, TRUE FROM Seance s JOIN Candidat c ON c.id IN (3, 14)
WHERE s.id BETWEEN 21 AND 24;

-- Bloc 4 : Hassane (4) et Ramatou (11), 10 h chacun
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, TRUE FROM Seance s JOIN Candidat c ON c.id IN (4, 11)
WHERE s.id BETWEEN 25 AND 29;

-- Bloc 5 : Nana (17) et Salamatou (19), 6 h chacune
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, TRUE FROM Seance s JOIN Candidat c ON c.id IN (17, 19)
WHERE s.id BETWEEN 30 AND 32;

-- Blocs 6 à 10 : séances individuelles
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, 5, TRUE FROM Seance s WHERE s.id BETWEEN 33 AND 37;

INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, 15, TRUE FROM Seance s WHERE s.id BETWEEN 38 AND 42;

INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, 10, TRUE FROM Seance s WHERE s.id BETWEEN 43 AND 44;

INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, 6, TRUE FROM Seance s WHERE s.id BETWEEN 45 AND 50;

INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, 12, TRUE FROM Seance s WHERE s.id BETWEEN 51 AND 52;

-- Bloc 11 : séances de code collectives.
-- Chaque candidat déjà inscrit à la date de la séance y participe. Quelques
-- absences sont semées de façon déterministe pour que la feuille de présence
-- ne soit pas uniforme.
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id,
       c.id,
       CASE WHEN (s.id + c.id) % 9 = 0 THEN FALSE ELSE TRUE END
FROM Seance s
JOIN Candidat c ON c.date_inscription <= s.`date`
WHERE s.id BETWEEN 53 AND 62;

-- Bloc 12 : séances à venir. L'appel n'est pas encore fait, present reste NULL.
-- Code : les candidats qui n'ont pas encore obtenu leur code.
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, NULL
FROM Seance s
JOIN Candidat c ON c.id IN (4, 9, 11, 18, 21, 22, 24)
WHERE s.id BETWEEN 63 AND 65;

-- Conduite : poursuite de la formation des candidats concernés.
INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, NULL FROM Seance s JOIN Candidat c ON c.id IN (3, 14)
WHERE s.id BETWEEN 66 AND 68;

INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, NULL FROM Seance s JOIN Candidat c ON c.id IN (4, 11)
WHERE s.id BETWEEN 69 AND 70;

INSERT INTO Presence (id_seance, id_candidat, present)
SELECT s.id, c.id, NULL FROM Seance s JOIN Candidat c ON c.id IN (17, 19)
WHERE s.id BETWEEN 71 AND 72;

INSERT INTO Presence (id_seance, id_candidat, present) VALUES
    (73,  6, NULL),
    (74, 12, NULL),
    (75, 10, NULL);

-- -----------------------------------------------------------------------------
--  11. Évaluations des compétences
-- -----------------------------------------------------------------------------
--  Bilan de fin de séance : pour chaque candidat ayant suivi au moins une
--  séance de conduite, le moniteur a renseigné les 18 compétences lors de sa
--  dernière séance. Le niveau atteint dépend de son avancement réel, calculé
--  à partir des heures validées et des heures exigées par sa catégorie : un
--  candidat qui a fait toutes ses heures a presque tout acquis, un candidat
--  qui débute a encore beaucoup de compétences non vues.

CREATE TEMPORARY TABLE tmp_bilan (
    id_candidat INT UNSIGNED NOT NULL,
    id_presence INT UNSIGNED NOT NULL,
    avancement  DECIMAL(6,3) NOT NULL
);

INSERT INTO tmp_bilan (id_candidat, id_presence, avancement)
SELECT c.id,
       (SELECT pr.id
          FROM Presence pr
          JOIN Seance s ON s.id = pr.id_seance
         WHERE pr.id_candidat = c.id
           AND s.type = 'conduite'
           AND pr.present = TRUE
         ORDER BY s.`date` DESC, s.heure_debut DESC
         LIMIT 1),
       h.heures / cp.heures_min_conduite
FROM Candidat c
JOIN CategoriePermis cp ON cp.id = c.id_categorie
JOIN (
    SELECT pr.id_candidat,
           SUM(TIME_TO_SEC(TIMEDIFF(s.heure_fin, s.heure_debut))) / 3600 AS heures
      FROM Presence pr
      JOIN Seance s ON s.id = pr.id_seance
     WHERE s.type = 'conduite' AND pr.present = TRUE
     GROUP BY pr.id_candidat
) h ON h.id_candidat = c.id;

INSERT INTO Evaluation (id_presence, id_competence, niveau)
SELECT b.id_presence,
       k.id,
       CASE
           WHEN b.avancement >= 1.0
                THEN CASE WHEN k.ordre <= 16 THEN 'acquis' ELSE 'a_travailler' END
           WHEN b.avancement >= 0.5
                THEN CASE WHEN k.ordre <=  9 THEN 'acquis'
                          WHEN k.ordre <= 14 THEN 'a_travailler'
                          ELSE 'non_vu' END
           ELSE CASE WHEN k.ordre <=  4 THEN 'acquis'
                     WHEN k.ordre <=  8 THEN 'a_travailler'
                     ELSE 'non_vu' END
       END
FROM tmp_bilan b
CROSS JOIN Competence k;

DROP TEMPORARY TABLE tmp_bilan;

-- Historique : Mariama (1) avait déjà été évaluée à sa quatrième séance.
-- Ces lignes permettent de montrer une progression dans le temps, et pas
-- seulement un état final.
INSERT INTO Evaluation (id_presence, id_competence, niveau)
SELECT p.id,
       k.id,
       CASE WHEN k.ordre <= 3 THEN 'acquis'
            WHEN k.ordre <= 6 THEN 'a_travailler'
            ELSE 'non_vu' END
FROM Presence p
CROSS JOIN Competence k
WHERE p.id_candidat = 1 AND p.id_seance = 4;

-- Quelques remarques écrites par les moniteurs. Chaque commentaire porte sur
-- une compétence effectivement classée « à travailler » pour le candidat
-- concerné : un commentaire sur une compétence non encore abordée n'aurait
-- pas de sens.
UPDATE Evaluation e JOIN Presence p ON p.id = e.id_presence
SET e.commentaire = 'Observation à élargir : le regard reste trop proche du véhicule.'
WHERE p.id_candidat = 3 AND e.id_competence = 6;

UPDATE Evaluation e JOIN Presence p ON p.id = e.id_presence
SET e.commentaire = 'Distances de sécurité souvent trop courtes en ville.'
WHERE p.id_candidat = 14 AND e.id_competence = 8;

UPDATE Evaluation e JOIN Presence p ON p.id = e.id_presence
SET e.commentaire = 'Demi-tour à revoir une fois avant l''examen, le reste est acquis.'
WHERE p.id_candidat = 1 AND e.id_competence = 17 AND p.id_seance = 10;

-- =============================================================================
--  12. Contrôles
-- =============================================================================
--  Ces requêtes ne modifient rien. Elles permettent de vérifier d'un coup
--  d'oeil que le chargement s'est bien passé et que les scénarios annoncés
--  sont bien en place.

SELECT '--- Volumes par table ---' AS controle;
SELECT
    (SELECT COUNT(*) FROM Utilisateur)     AS utilisateurs,
    (SELECT COUNT(*) FROM Moniteur)        AS moniteurs,
    (SELECT COUNT(*) FROM Vehicule)        AS vehicules,
    (SELECT COUNT(*) FROM Candidat)        AS candidats,
    (SELECT COUNT(*) FROM Seance)          AS seances,
    (SELECT COUNT(*) FROM Presence)        AS presences,
    (SELECT COUNT(*) FROM Paiement)        AS paiements,
    (SELECT COUNT(*) FROM Examen)          AS examens,
    (SELECT COUNT(*) FROM Resultat)        AS resultats,
    (SELECT COUNT(*) FROM Evaluation)      AS evaluations,
    (SELECT COUNT(*) FROM CategoriePermis) AS categories,
    (SELECT COUNT(*) FROM Competence)      AS competences,
    (SELECT COUNT(*) FROM Configuration)   AS parametres;

SELECT '--- Situation de chaque candidat au regard des regles de gestion ---' AS controle;
SELECT
    c.id,
    CONCAT(c.prenom, ' ', c.nom)                        AS candidat,
    cp.code                                             AS categorie,
    cp.heures_min_conduite                              AS heures_exigees,
    ROUND(COALESCE(h.heures_faites, 0), 1)              AS heures_faites,
    c.frais_formation                                   AS frais,
    COALESCE(p.total_paye, 0)                           AS paye,
    c.frais_formation - COALESCE(p.total_paye, 0)        AS solde,
    CASE WHEN EXISTS (
        SELECT 1 FROM Resultat r JOIN Examen e ON e.id = r.id_examen
        WHERE r.id_candidat = c.id AND e.type = 'code' AND r.resultat = 'admis'
    ) THEN 'oui' ELSE 'non' END                         AS code_obtenu,
    CASE
        WHEN NOT EXISTS (
            SELECT 1 FROM Resultat r JOIN Examen e ON e.id = r.id_examen
            WHERE r.id_candidat = c.id AND e.type = 'code' AND r.resultat = 'admis'
        ) THEN 'Non : code non obtenu'
        WHEN COALESCE(h.heures_faites, 0) < cp.heures_min_conduite
            THEN CONCAT('Non : ', ROUND(cp.heures_min_conduite - COALESCE(h.heures_faites, 0)), ' h de conduite manquantes')
        WHEN c.frais_formation - COALESCE(p.total_paye, 0) > 0
            THEN CONCAT('Non : solde de ',
                        REPLACE(FORMAT(c.frais_formation - COALESCE(p.total_paye, 0), 0), ',', ' '),
                        ' FCFA')
        ELSE 'Oui'
    END                                                 AS peut_passer_la_conduite
FROM Candidat c
JOIN CategoriePermis cp ON cp.id = c.id_categorie
LEFT JOIN (
    SELECT pr.id_candidat,
           SUM(TIME_TO_SEC(TIMEDIFF(s.heure_fin, s.heure_debut))) / 3600 AS heures_faites
    FROM Presence pr
    JOIN Seance s ON s.id = pr.id_seance
    WHERE s.type = 'conduite' AND pr.present = TRUE
    GROUP BY pr.id_candidat
) h ON h.id_candidat = c.id
LEFT JOIN (
    SELECT id_candidat, SUM(montant) AS total_paye
    FROM Paiement GROUP BY id_candidat
) p ON p.id_candidat = c.id
ORDER BY c.id;

SELECT '--- Fiche de progression : niveau atteint sur les 18 competences ---' AS controle;
-- Seule la dernière appréciation de chaque compétence compte : ROW_NUMBER()
-- classe les évaluations par date de séance décroissante et on ne garde que
-- la première. C'est la requête qui alimentera l'écran « Fiche progression ».
SELECT
    c.id,
    CONCAT(c.prenom, ' ', c.nom)      AS candidat,
    SUM(d.niveau = 'acquis')          AS acquis,
    SUM(d.niveau = 'a_travailler')    AS a_travailler,
    SUM(d.niveau = 'non_vu')          AS non_vu
FROM Candidat c
JOIN (
    SELECT p.id_candidat,
           e.id_competence,
           e.niveau,
           ROW_NUMBER() OVER (
               PARTITION BY p.id_candidat, e.id_competence
               ORDER BY s.`date` DESC, s.heure_debut DESC
           ) AS rang
    FROM Evaluation e
    JOIN Presence p ON p.id = e.id_presence
    JOIN Seance   s ON s.id = p.id_seance
) d ON d.id_candidat = c.id AND d.rang = 1
GROUP BY c.id, candidat
ORDER BY c.id;

-- =============================================================================
--  Fin du jeu de données de test.
-- =============================================================================
