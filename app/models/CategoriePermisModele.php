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

    // -----------------------------------------------------------------
    // Lecture pour les formulaires
    // -----------------------------------------------------------------

    /**
     * Catégories destinées à une liste déroulante <select>, dans l'ordre
     * des codes. Utilisée par le formulaire des candidats et par celui
     * des véhicules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pourListeDeroulante(): array
    {
        return $this->lignes(
            'SELECT id, code, libelle, heures_min_conduite, frais_formation_defaut
               FROM CategoriePermis
              ORDER BY code'
        );
    }

    /**
     * Identifiants existants, pour vérifier côté serveur que la catégorie
     * choisie dans un formulaire existe bien.
     *
     * Ce contrôle n'est pas une précaution de style : la clé étrangère
     * Candidat.id_categorie refuserait de toute façon une valeur
     * inconnue, mais avec un message SQL. Le vérifier ici permet
     * d'afficher « La catégorie de permis choisie n'existe pas. » sous la
     * bonne liste déroulante.
     *
     * @return array<int, int>
     */
    public function identifiantsExistants(): array
    {
        return array_map(
            'intval',
            $this->executer('SELECT id FROM CategoriePermis')
                 ->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    // -----------------------------------------------------------------
    // Écriture — réservée au gérant (voir routes/web.php)
    // -----------------------------------------------------------------

    /**
     * Colonnes que le formulaire peut écrire. « id » n'y figure pas : un
     * identifiant est attribué par la base, jamais saisi.
     *
     * @var array<int, string>
     */
    public const CHAMPS_MODIFIABLES = [
        'code',
        'libelle',
        'heures_min_conduite',
        'frais_formation_defaut',
    ];

    /** Codes de permis autorisés, miroir de la contrainte CHECK de la base. */
    public const CODES_AUTORISES = ['A', 'B', 'C', 'D'];

    /**
     * Indique si un code (A, B, C ou D) est déjà attribué.
     *
     * La colonne code porte une contrainte UNIQUE : deux catégories « B »
     * sont impossibles. On le vérifie avant d'écrire pour pouvoir dire
     * « Le code B est déjà utilisé par la catégorie Véhicules légers »
     * plutôt que de laisser remonter une erreur de doublon.
     *
     * @param int|null $saufIdentifiant à exclure du contrôle lors d'une
     *                                  modification : une catégorie a le
     *                                  droit de garder son propre code.
     */
    public function codeDejaUtilise(string $code, ?int $saufIdentifiant = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM CategoriePermis WHERE code = :code';
        $parametres = [':code' => $code];

        if ($saufIdentifiant !== null) {
            $sql .= ' AND id <> :sauf';
            $parametres[':sauf'] = $saufIdentifiant;
        }

        return (int) $this->valeur($sql, $parametres) > 0;
    }

    /**
     * Enregistre une nouvelle catégorie et renvoie son identifiant.
     *
     * @param array<string, mixed> $donnees valeurs déjà validées
     */
    public function creer(array $donnees): int
    {
        return $this->inserer($this->champsRetenus($donnees));
    }

    /**
     * @param array<string, mixed> $donnees valeurs déjà validées
     */
    public function mettreAJour(int $identifiant, array $donnees): bool
    {
        return $this->modifier($identifiant, $this->champsRetenus($donnees));
    }

    /**
     * Filtre les colonnes autorisées (protection contre l'envoi de champs
     * non prévus par le formulaire).
     *
     * @param array<string, mixed> $donnees
     * @return array<string, mixed>
     */
    private function champsRetenus(array $donnees): array
    {
        $retenus = [];

        foreach (self::CHAMPS_MODIFIABLES as $champ) {
            if (array_key_exists($champ, $donnees)) {
                $retenus[$champ] = $donnees[$champ];
            }
        }

        if ($retenus === []) {
            throw new InvalidArgumentException(
                'Aucune colonne modifiable fournie pour la catégorie.'
            );
        }

        return $retenus;
    }

    /**
     * Ce qui empêche de supprimer une catégorie.
     *
     * Deux clés étrangères sont en « ON DELETE RESTRICT » :
     * Candidat.id_categorie et Vehicule.id_categorie. C'est voulu :
     * supprimer la catégorie B alors que trente candidats y sont inscrits
     * laisserait ces inscriptions sans signification.
     *
     * @return array<int, string>
     */
    public function obstaclesALaSuppression(int $identifiant): array
    {
        $obstacles = [];

        $candidats = (int) $this->valeur(
            'SELECT COUNT(*) FROM Candidat WHERE id_categorie = :id',
            [':id' => $identifiant]
        );

        if ($candidats > 0) {
            $obstacles[] = $candidats === 1
                ? 'un candidat y est inscrit'
                : "{$candidats} candidats y sont inscrits";
        }

        $vehicules = (int) $this->valeur(
            'SELECT COUNT(*) FROM Vehicule WHERE id_categorie = :id',
            [':id' => $identifiant]
        );

        if ($vehicules > 0) {
            $obstacles[] = $vehicules === 1
                ? 'un véhicule lui est rattaché'
                : "{$vehicules} véhicules lui sont rattachés";
        }

        return $obstacles;
    }
}
