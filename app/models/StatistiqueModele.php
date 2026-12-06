<?php

declare(strict_types=1);

/**
 * Modèle des statistiques — AUTO_ECOLE_G11
 *
 * Fournit les chiffres affichés sur la page d'accueil et, plus tard, sur
 * les tableaux de bord de l'étape 10. Chaque chiffre est obtenu par une
 * requête SQL d'agrégation : les totaux de montants sont calculés par
 * MariaDB (SUM) et non en PHP, pour éviter toute perte de précision sur
 * les colonnes DECIMAL.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class StatistiqueModele extends Modele
{
    // Ce modèle ne travaille pas sur une table unique : il interroge
    // plusieurs tables, la propriété $table reste donc inutilisée.

    /**
     * Chiffres clés de l'auto-école.
     *
     * @return array<string, mixed>
     */
    public function chiffresCles(): array
    {
        return [
            'candidats'           => $this->compterTable('Candidat'),
            // Un candidat est considéré « en formation » tant qu'il n'a pas
            // été admis à l'examen de conduite. Le schéma ne stocke pas cet
            // état dans une colonne : il se déduit des résultats, ce qui
            // évite une donnée redondante pouvant devenir fausse.
            'candidats_en_cours'  => (int) $this->valeur(
                "SELECT COUNT(*)
                   FROM Candidat c
                  WHERE NOT EXISTS (
                            SELECT 1
                              FROM Resultat r
                              JOIN Examen e ON e.id = r.id_examen
                             WHERE r.id_candidat = c.id
                               AND e.type = 'conduite'
                               AND r.resultat = 'admis'
                        )"
            ),
            'moniteurs'           => $this->compterTable('Moniteur'),
            'vehicules'           => $this->compterTable('Vehicule'),
            'seances'             => $this->compterTable('Seance'),
            'seances_a_venir'     => (int) $this->valeur(
                'SELECT COUNT(*) FROM Seance WHERE `date` >= CURDATE()'
            ),
            'examens'             => $this->compterTable('Examen'),
            'total_encaisse'      => (string) ($this->valeur(
                'SELECT COALESCE(SUM(montant), 0) FROM Paiement'
            ) ?? '0'),
        ];
    }

    /**
     * Taux de réussite aux examens, par type (code et conduite).
     *
     * @return array<int, array<string, mixed>>
     */
    public function tauxDeReussite(): array
    {
        return $this->lignes(
            "SELECT e.type,
                    COUNT(*) AS nombre_resultats,
                    SUM(CASE WHEN r.resultat = 'admis' THEN 1 ELSE 0 END) AS nombre_admis,
                    ROUND(
                        100 * SUM(CASE WHEN r.resultat = 'admis' THEN 1 ELSE 0 END) / COUNT(*),
                        1
                    ) AS taux
               FROM Resultat r
               JOIN Examen e ON e.id = r.id_examen
              GROUP BY e.type
              ORDER BY e.type"
        );
    }

    /**
     * Compte les lignes d'une table du projet.
     * Le nom est confronté à une liste fermée : aucune valeur venant du
     * navigateur ne peut donc atteindre la requête.
     */
    private function compterTable(string $table): int
    {
        $autorisees = [
            'Utilisateur', 'Candidat', 'Moniteur', 'Vehicule', 'Seance',
            'Presence', 'Paiement', 'Examen', 'Resultat', 'CategoriePermis',
            'Competence', 'Evaluation',
        ];

        if (!in_array($table, $autorisees, true)) {
            throw new InvalidArgumentException("Table inconnue : « {$table} ».");
        }

        return (int) $this->valeur('SELECT COUNT(*) FROM `' . $table . '`');
    }

    /**
     * Informations techniques affichées sur la page « État du système ».
     *
     * @return array<string, string>
     */
    public function informationsTechniques(): array
    {
        return [
            'version_php'       => PHP_VERSION,
            'version_serveur'   => (string) $this->valeur('SELECT VERSION()'),
            'base_de_donnees'   => (string) $this->valeur('SELECT DATABASE()'),
            'jeu_de_caracteres' => (string) $this->valeur('SELECT @@character_set_connection'),
            'mode_sql'          => (string) $this->valeur('SELECT @@session.sql_mode'),
            'date_du_serveur'   => (string) $this->valeur('SELECT NOW()'),
        ];
    }
}
