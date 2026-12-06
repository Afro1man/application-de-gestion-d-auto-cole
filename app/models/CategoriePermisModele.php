<?php

declare(strict_types=1);

/**
 * Modèle des catégories de permis — AUTO_ECOLE_G11
 *
 * Table de référence du projet : elle fixe, pour chaque catégorie (A, B, C,
 * D), le nombre d'heures de conduite minimum et les frais de formation par
 * défaut. Ces deux valeurs servent à la règle de gestion n° 2 (autorisation
 * de l'examen de conduite) et au calcul du solde d'un candidat.
 *
 * Rappel sur le schéma de la base : un candidat n'est pas rattaché
 * directement à un examen. C'est la table Resultat qui porte le couple
 * (examen, candidat) ainsi que la décision et la note. Les requêtes
 * ci-dessous passent donc toutes par Resultat pour savoir qui a obtenu quoi.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class CategoriePermisModele extends Modele
{
    protected string $table = 'CategoriePermis';

    /**
     * Toutes les catégories, classées par code, avec le nombre de candidats
     * inscrits dans chacune.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toutesAvecEffectifs(): array
    {
        return $this->lignes(
            'SELECT cp.id,
                    cp.code,
                    cp.libelle,
                    cp.heures_min_conduite,
                    cp.frais_formation_defaut,
                    COUNT(c.id) AS nombre_candidats
               FROM CategoriePermis cp
               LEFT JOIN Candidat c ON c.id_categorie = cp.id
              GROUP BY cp.id, cp.code, cp.libelle,
                       cp.heures_min_conduite, cp.frais_formation_defaut
              ORDER BY cp.code'
        );
    }

    /**
     * Une catégorie et quelques chiffres sur sa promotion : effectif,
     * nombre de candidats ayant déjà obtenu le code, total encaissé.
     *
     * @return array<string, mixed>|null
     */
    public function detailAvecChiffres(int $identifiant): ?array
    {
        return $this->ligne(
            'SELECT cp.id,
                    cp.code,
                    cp.libelle,
                    cp.heures_min_conduite,
                    cp.frais_formation_defaut,
                    (SELECT COUNT(*) FROM Candidat c
                      WHERE c.id_categorie = cp.id)             AS nombre_candidats,
                    (SELECT COUNT(DISTINCT r.id_candidat)
                       FROM Resultat r
                       JOIN Examen e   ON e.id = r.id_examen
                       JOIN Candidat c ON c.id = r.id_candidat
                      WHERE c.id_categorie = cp.id
                        AND e.type = :type_code
                        AND r.resultat = :admis)                AS nombre_codes_obtenus,
                    (SELECT COALESCE(SUM(p.montant), 0)
                       FROM Paiement p
                       JOIN Candidat c ON c.id = p.id_candidat
                      WHERE c.id_categorie = cp.id)             AS total_encaisse
               FROM CategoriePermis cp
              WHERE cp.id = :id',
            [
                ':id'        => $identifiant,
                ':type_code' => 'code',
                ':admis'     => 'admis',
            ]
        );
    }

    /**
     * Candidats inscrits dans une catégorie, avec pour chacun le montant
     * déjà réglé, les heures de conduite effectuées et l'obtention du code.
     *
     * Ces trois informations sont précisément celles qu'exige la règle de
     * gestion n° 2 (code obtenu et heures minimum atteintes) et la règle
     * n° 4 (solde entièrement réglé). Tout est calculé par MariaDB : les
     * montants sont des DECIMAL, qui arrivent en PHP sous forme de chaînes,
     * et les additionner en virgule flottante finirait par fausser les
     * totaux.
     *
     * @return array<int, array<string, mixed>>
     */
    public function candidatsDeLaCategorie(int $identifiant, int $limite = 10): array
    {
        $requete = $this->pdo->prepare(
            "SELECT c.id,
                    c.nom,
                    c.prenom,
                    c.date_inscription,
                    c.frais_formation,
                    (SELECT COALESCE(SUM(p.montant), 0)
                       FROM Paiement p
                      WHERE p.id_candidat = c.id)                AS total_paye,
                    -- Durée des séances de conduite réellement suivies,
                    -- convertie de minutes en heures.
                    (SELECT COALESCE(SUM(
                                TIMESTAMPDIFF(MINUTE, s.heure_debut, s.heure_fin)
                            ), 0) / 60
                       FROM Presence pr
                       JOIN Seance s ON s.id = pr.id_seance
                      WHERE pr.id_candidat = c.id
                        AND pr.present = 1
                        AND s.type = 'conduite')                 AS heures_conduite,
                    EXISTS (SELECT 1
                              FROM Resultat r
                              JOIN Examen e ON e.id = r.id_examen
                             WHERE r.id_candidat = c.id
                               AND e.type = 'code'
                               AND r.resultat = 'admis')         AS code_obtenu
               FROM Candidat c
              WHERE c.id_categorie = :id
              ORDER BY c.nom, c.prenom
              LIMIT :limite"
        );

        // LIMIT n'accepte pas un paramètre de type chaîne : il faut déclarer
        // explicitement un entier, sinon MariaDB reçoit « '10' » et refuse.
        $requete->bindValue(':id', $identifiant, PDO::PARAM_INT);
        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }
}
