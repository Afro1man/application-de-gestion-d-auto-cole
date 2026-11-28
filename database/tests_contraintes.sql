-- Test des contraintes de la base auto_ecole_g11.
-- Chaque instruction marquee « DOIT ECHOUER » doit provoquer une erreur.
-- Le tout est annule par ROLLBACK a la fin : la base reste vide.

USE auto_ecole_g11;
SET NAMES utf8mb4;
START TRANSACTION;

SELECT '=== A. Insertions valides (doivent toutes reussir) ===' AS etape;

INSERT INTO Utilisateur (login, mot_de_passe_hash, role)
VALUES ('gerant.test', '$2y$10$abcdefghijklmnopqrstuvwxyz0123456789ABCDEF', 'gerant');
SET @id_user = LAST_INSERT_ID();

INSERT INTO Moniteur (nom, prenom, telephone, disponibilites)
VALUES ('Issoufou', 'Ali', '90112233', 'lundi au vendredi, 08h-12h');
SET @id_moniteur = LAST_INSERT_ID();

INSERT INTO Vehicule (immatriculation, marque, modele, id_categorie)
VALUES ('AB-1234-RN', 'Toyota', 'Corolla', 2);
SET @id_vehicule = LAST_INSERT_ID();

INSERT INTO Candidat (nom, prenom, date_naissance, sexe, telephone, adresse,
                      id_categorie, date_inscription, pieces_fournies, frais_formation)
VALUES ('Mariam', 'Djibo', '2003-04-12', 'F', '96554433', 'Yantala, Niamey',
        2, '2026-01-15', 'acte de naissance, 4 photos', 150000.00);
SET @id_candidat = LAST_INSERT_ID();

INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('code', '2026-02-02', '08:00:00', '10:00:00', @id_moniteur, NULL);
SET @id_seance_code = LAST_INSERT_ID();

INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('conduite', '2026-02-02', '10:30:00', '11:30:00', @id_moniteur, @id_vehicule);
SET @id_seance_cond = LAST_INSERT_ID();

INSERT INTO Presence (id_seance, id_candidat, present)
VALUES (@id_seance_code, @id_candidat, TRUE);

INSERT INTO Presence (id_seance, id_candidat, present)
VALUES (@id_seance_cond, @id_candidat, NULL);

INSERT INTO Paiement (id_candidat, montant, `date`, type_versement)
VALUES (@id_candidat, 50000.00, '2026-01-15', 'especes');

INSERT INTO Examen (type, `date`, lieu)
VALUES ('code', '2026-03-10', 'Centre d''examen de Niamey');
SET @id_examen = LAST_INSERT_ID();

INSERT INTO Resultat (id_examen, id_candidat, resultat, note)
VALUES (@id_examen, @id_candidat, 'admis', 14.50);

SELECT 'Insertions valides terminees sans erreur.' AS resultat;

SELECT '=== B. Contraintes CHECK (chaque insertion DOIT ECHOUER) ===' AS etape;

SELECT 'Test 01 - role inconnu' AS test;
INSERT INTO Utilisateur (login, mot_de_passe_hash, role)
VALUES ('faux.role', '$2y$10$abcdefghijklmnopqrstuvwxyz0123456789ABCDEF', 'directeur');

SELECT 'Test 02 - mot de passe trop court (non hache)' AS test;
INSERT INTO Utilisateur (login, mot_de_passe_hash, role)
VALUES ('clair', 'motdepasse', 'gerant');

SELECT 'Test 03 - categorie de permis inconnue' AS test;
INSERT INTO CategoriePermis (code, libelle, heures_min_conduite, frais_formation_defaut)
VALUES ('Z', 'Categorie inventee', 10, 10000);

SELECT 'Test 04 - sexe invalide' AS test;
INSERT INTO Candidat (nom, prenom, date_naissance, sexe, telephone, id_categorie, date_inscription, frais_formation)
VALUES ('Test', 'Sexe', '2000-01-01', 'X', '90000000', 2, '2026-01-01', 100000);

SELECT 'Test 05 - naissance apres inscription' AS test;
INSERT INTO Candidat (nom, prenom, date_naissance, sexe, telephone, id_categorie, date_inscription, frais_formation)
VALUES ('Test', 'Dates', '2030-01-01', 'M', '90000000', 2, '2026-01-01', 100000);

SELECT 'Test 06 - telephone trop court' AS test;
INSERT INTO Candidat (nom, prenom, date_naissance, sexe, telephone, id_categorie, date_inscription, frais_formation)
VALUES ('Test', 'Tel', '2000-01-01', 'M', '123', 2, '2026-01-01', 100000);

SELECT 'Test 07 - frais de formation negatifs' AS test;
INSERT INTO Candidat (nom, prenom, date_naissance, sexe, telephone, id_categorie, date_inscription, frais_formation)
VALUES ('Test', 'Frais', '2000-01-01', 'M', '90000000', 2, '2026-01-01', -5000);

SELECT 'Test 08 - heure de fin avant heure de debut' AS test;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('code', '2026-02-03', '10:00:00', '09:00:00', @id_moniteur, NULL);

SELECT 'Test 09 - seance de conduite SANS vehicule' AS test;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('conduite', '2026-02-03', '08:00:00', '09:00:00', @id_moniteur, NULL);

SELECT 'Test 10 - seance de code AVEC vehicule' AS test;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('code', '2026-02-04', '08:00:00', '10:00:00', @id_moniteur, @id_vehicule);

SELECT 'Test 11 - type de seance inconnu' AS test;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('theorie', '2026-02-05', '08:00:00', '09:00:00', @id_moniteur, NULL);

SELECT 'Test 12 - paiement de montant nul' AS test;
INSERT INTO Paiement (id_candidat, montant, `date`, type_versement)
VALUES (@id_candidat, 0, '2026-01-20', 'especes');

SELECT 'Test 13 - mode de versement refuse (mobile money)' AS test;
INSERT INTO Paiement (id_candidat, montant, `date`, type_versement)
VALUES (@id_candidat, 10000, '2026-01-20', 'mobile');

SELECT 'Test 14 - note superieure a 20' AS test;
INSERT INTO Resultat (id_examen, id_candidat, resultat, note)
VALUES (@id_examen, @id_candidat, 'admis', 25.00);

SELECT 'Test 15 - resultat autre que admis ou ajourne' AS test;
INSERT INTO Resultat (id_examen, id_candidat, resultat, note)
VALUES (@id_examen, @id_candidat, 'recale', 8.00);

SELECT '=== C. Contraintes UNIQUE (chaque insertion DOIT ECHOUER) ===' AS etape;

SELECT 'Test 16 - login deja pris' AS test;
INSERT INTO Utilisateur (login, mot_de_passe_hash, role)
VALUES ('gerant.test', '$2y$10$abcdefghijklmnopqrstuvwxyz0123456789ABCDEF', 'secretaire');

SELECT 'Test 17 - immatriculation deja enregistree' AS test;
INSERT INTO Vehicule (immatriculation, marque, modele, id_categorie)
VALUES ('AB-1234-RN', 'Nissan', 'Sunny', 2);

SELECT 'Test 18 - deux seances du meme moniteur sur le meme creneau' AS test;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('code', '2026-02-02', '08:00:00', '09:00:00', @id_moniteur, NULL);

SELECT 'Test 19 - deux seances du meme vehicule sur le meme creneau' AS test;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('conduite', '2026-02-02', '10:30:00', '11:30:00', @id_moniteur, @id_vehicule);

SELECT 'Test 20 - meme candidat deux fois sur la feuille de presence' AS test;
INSERT INTO Presence (id_seance, id_candidat, present)
VALUES (@id_seance_code, @id_candidat, FALSE);

SELECT 'Test 21 - deux resultats pour le meme candidat au meme examen' AS test;
INSERT INTO Resultat (id_examen, id_candidat, resultat, note)
VALUES (@id_examen, @id_candidat, 'ajourne', 9.00);

SELECT '=== D. Cles etrangeres (chaque insertion DOIT ECHOUER) ===' AS etape;

SELECT 'Test 22 - candidat rattache a une categorie inexistante' AS test;
INSERT INTO Candidat (nom, prenom, date_naissance, sexe, telephone, id_categorie, date_inscription, frais_formation)
VALUES ('Test', 'Categorie', '2000-01-01', 'M', '90000000', 999, '2026-01-01', 100000);

SELECT 'Test 23 - seance rattachee a un moniteur inexistant' AS test;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('code', '2026-02-06', '08:00:00', '10:00:00', 999, NULL);

SELECT 'Test 24 - presence rattachee a une seance inexistante' AS test;
INSERT INTO Presence (id_seance, id_candidat, present)
VALUES (999, @id_candidat, TRUE);

SELECT 'Test 25 - suppression interdite d une categorie encore utilisee' AS test;
DELETE FROM CategoriePermis WHERE code = 'B';

SELECT 'Test 26 - suppression interdite d un candidat ayant des paiements' AS test;
DELETE FROM Candidat WHERE id = @id_candidat;

SELECT '=== E. Suppressions en cascade (doivent reussir) ===' AS etape;

SELECT COUNT(*) AS presences_avant_suppression_seance FROM Presence WHERE id_seance = @id_seance_code;
DELETE FROM Seance WHERE id = @id_seance_code;
SELECT COUNT(*) AS presences_apres_suppression_seance FROM Presence WHERE id_seance = @id_seance_code;

SELECT COUNT(*) AS resultats_avant_suppression_examen FROM Resultat WHERE id_examen = @id_examen;
DELETE FROM Examen WHERE id = @id_examen;
SELECT COUNT(*) AS resultats_apres_suppression_examen FROM Resultat WHERE id_examen = @id_examen;

ROLLBACK;

SELECT '=== F. Base rendue a son etat initial ===' AS etape;
SELECT
    (SELECT COUNT(*) FROM Utilisateur) AS utilisateurs,
    (SELECT COUNT(*) FROM Candidat)    AS candidats,
    (SELECT COUNT(*) FROM Moniteur)    AS moniteurs,
    (SELECT COUNT(*) FROM Vehicule)    AS vehicules,
    (SELECT COUNT(*) FROM Seance)      AS seances,
    (SELECT COUNT(*) FROM Presence)    AS presences,
    (SELECT COUNT(*) FROM Paiement)    AS paiements,
    (SELECT COUNT(*) FROM Examen)      AS examens,
    (SELECT COUNT(*) FROM Resultat)    AS resultats,
    (SELECT COUNT(*) FROM CategoriePermis) AS categories,
    (SELECT COUNT(*) FROM Configuration)   AS parametres;


-- ===========================================================
-- SECTION G : tests cibles complementaires
-- Verifient separement la contrainte du vehicule (un autre
-- moniteur avec le meme vehicule) et montrent que les
-- chevauchements partiels echappent aux contraintes UNIQUE.
-- ===========================================================

USE auto_ecole_g11;
SET NAMES utf8mb4;
START TRANSACTION;

SELECT '--- Preparation ---' AS etape;
INSERT INTO Utilisateur (login, mot_de_passe_hash, role)
VALUES ('gerant.test', '$2y$10$abcdefghijklmnopqrstuvwxyz0123456789ABCDEF', 'gerant');
SELECT COUNT(*) AS utilisateurs_apres_premier_insert FROM Utilisateur;

SELECT '--- Test A : meme login, DOIT ECHOUER ---' AS etape;
INSERT INTO Utilisateur (login, mot_de_passe_hash, role)
VALUES ('gerant.test', '$2y$10$abcdefghijklmnopqrstuvwxyz0123456789ABCDEF', 'secretaire');
SELECT COUNT(*) AS utilisateurs_apres_doublon FROM Utilisateur;

SELECT '--- Test B : login identique mais casse differente ---' AS etape;
INSERT INTO Utilisateur (login, mot_de_passe_hash, role)
VALUES ('Gerant.Test', '$2y$10$abcdefghijklmnopqrstuvwxyz0123456789ABCDEF', 'secretaire');
SELECT COUNT(*) AS utilisateurs_apres_casse FROM Utilisateur;

SELECT '--- Preparation : deux moniteurs, un vehicule ---' AS etape;
INSERT INTO Moniteur (nom, prenom, telephone) VALUES ('Issoufou', 'Ali', '90112233');
SET @mon1 = LAST_INSERT_ID();
INSERT INTO Moniteur (nom, prenom, telephone) VALUES ('Hamidou', 'Sani', '90445566');
SET @mon2 = LAST_INSERT_ID();
INSERT INTO Vehicule (immatriculation, marque, modele, id_categorie)
VALUES ('AB-1234-RN', 'Toyota', 'Corolla', 2);
SET @veh = LAST_INSERT_ID();

INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('conduite', '2026-02-02', '09:00:00', '10:00:00', @mon1, @veh);
SELECT 'Seance de reference creee pour le moniteur 1 avec le vehicule.' AS resultat;

SELECT '--- Test C : MEME vehicule, AUTRE moniteur, meme creneau. DOIT ECHOUER ---' AS etape;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('conduite', '2026-02-02', '09:00:00', '10:00:00', @mon2, @veh);
SELECT COUNT(*) AS seances_apres_test_c FROM Seance;

SELECT '--- Test D : deux seances de code le meme creneau, moniteurs differents. DOIT REUSSIR ---' AS etape;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('code', '2026-02-03', '08:00:00', '10:00:00', @mon1, NULL);
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('code', '2026-02-03', '08:00:00', '10:00:00', @mon2, NULL);
SELECT COUNT(*) AS seances_de_code_le_3_fevrier FROM Seance WHERE `date` = '2026-02-03';

SELECT '--- Test E : chevauchement partiel, NON detecte par UNIQUE (controle PHP necessaire) ---' AS etape;
INSERT INTO Seance (type, `date`, heure_debut, heure_fin, id_moniteur, id_vehicule)
VALUES ('conduite', '2026-02-02', '09:30:00', '10:30:00', @mon1, @veh);
SELECT COUNT(*) AS seances_du_moniteur1_le_2_fevrier FROM Seance
WHERE id_moniteur = @mon1 AND `date` = '2026-02-02';

ROLLBACK;
SELECT '--- Base rendue a son etat initial ---' AS etape;
SELECT (SELECT COUNT(*) FROM Utilisateur) AS utilisateurs,
       (SELECT COUNT(*) FROM Seance)      AS seances,
       (SELECT COUNT(*) FROM Moniteur)    AS moniteurs,
       (SELECT COUNT(*) FROM Vehicule)    AS vehicules;
