<?php

declare(strict_types=1);

/**
 * Modèle des candidats — AUTO_ECOLE_G11
 *
 * Table centrale de l'application : tout y mène. Un candidat est inscrit
 * dans une catégorie de permis, suit des séances dont on note la
 * présence, effectue des paiements, et passe des examens dont la table
 * Resultat porte la note.
 *
 * ---------------------------------------------------------------------
 * CE QUE CE MODÈLE NE FAIT PAS
 * ---------------------------------------------------------------------
 * Il ne décide pas si un candidat peut passer un examen, et il ne refuse
 * pas une saisie mal formée : la première règle est une règle de gestion
 * (étape 8), la seconde appartient au Validateur. Ici, uniquement des
 * requêtes SQL et ce qu'il faut pour les composer.
 *
 * ---------------------------------------------------------------------
 * LES MONTANTS SONT DES CHAÎNES, PAS DES NOMBRES
 * ---------------------------------------------------------------------
 * frais_formation est un DECIMAL(10,2). PDO configuré avec
 * STRINGIFY_FETCHES à false renvoie les entiers en entiers, mais les
 * DECIMAL restent des chaînes : PHP n'a pas de type décimal exact, et les
 * convertir en float ferait perdre des centimes. Les additions sont donc
 * confiées à MariaDB (SUM) ou à bcmath (bcsub), jamais à l'opérateur « - ».
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class CandidatModele extends Modele
{
    protected string $table = 'Candidat';

    /**
     * Colonnes que le formulaire est autorisé à écrire.
     *
     * Cette liste est une sécurité : même si un formulaire était trafiqué
     * pour envoyer un champ « id » ou « id_utilisateur », celui-ci serait
     * ignoré. On ne passe jamais $_POST directement à une requête.
     *
     * @var array<int, string>
     */
    public const CHAMPS_MODIFIABLES = [
        'nom',
        'prenom',
        'date_naissance',
        'sexe',
        'telephone',
        'adresse',
        'id_categorie',
        'date_inscription',
        'pieces_fournies',
        'frais_formation',
    ];

    // -----------------------------------------------------------------
    // Lecture
    // -----------------------------------------------------------------

    /**
     * Liste paginée, avec recherche par nom et filtre par catégorie.
     *
     * @param array{recherche?: string, id_categorie?: int|null} $filtres
     *
     * @return array{
     *     lignes: array<int, array<string, mixed>>,
     *     page: int, pages: int, total: int,
     *     par_page: int, premier: int, dernier: int
     * }
     */
    public function listePaginee(array $filtres = [], int $page = 1): array
    {
        $conditions = [];
        $parametres = [];

        $recherche = trim((string) ($filtres['recherche'] ?? ''));

        if ($recherche !== '') {
            /* LIKE avec des % de part et d'autre : « hama » trouve
               « Hamadou » comme « Ouhamane ». Les caractères spéciaux du
               LIKE (% et _) sont neutralisés, sinon une recherche sur
               « % » ramènerait toute la table. */
            $motif = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $recherche) . '%';

            /* Une seule comparaison, et ce n'est pas un raffinement :
               la version évidente — « c.nom LIKE :recherche OR c.prenom
               LIKE :recherche OR … » — échoue avec « SQLSTATE[HY093] :
               Invalid parameter number ».
               La raison tient au réglage de la connexion : avec
               PDO::ATTR_EMULATE_PREPARES à false, c'est MariaDB qui
               prépare la requête, et MariaDB ne connaît que des
               paramètres positionnels (?). PDO traduit les noms en
               positions, mais ne duplique pas la valeur d'un nom répété :
               il annonce quatre paramètres au serveur et n'en fournit
               qu'un.
               Trois issues : quatre noms différents portant la même
               valeur, l'émulation réactivée (qui affaiblirait la
               protection contre les injections), ou une seule
               comparaison. La troisième est la plus courte et la plus
               lisible.
               CONCAT_WS assemble les colonnes en une chaîne séparée par
               des espaces. « prénom nom » y est ajouté en plus de
               l'ordre naturel « nom prénom », pour qu'une recherche sur
               « Mariama Hama » aboutisse comme sur « Hama Mariama ». */
            $conditions[] = "CONCAT_WS(' ', c.nom, c.prenom, c.telephone,"
                . " CONCAT(c.prenom, ' ', c.nom)) LIKE :recherche";
            $parametres[':recherche'] = $motif;
        }

        $categorie = $filtres['id_categorie'] ?? null;

        if (is_int($categorie) && $categorie > 0) {
            $conditions[] = 'c.id_categorie = :id_categorie';
            $parametres[':id_categorie'] = $categorie;
        }

        /* Les conditions sont assemblées une seule fois et réutilisées
           par les deux requêtes de la pagination : le comptage doit
           porter exactement sur le même filtre que l'affichage, sans quoi
           le nombre de pages serait faux. */
        $filtrage = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $sqlLignes =
            'SELECT c.id,
                    c.nom,
                    c.prenom,
                    c.sexe,
                    c.telephone,
                    c.date_inscription,
                    c.frais_formation,
                    cp.code  AS code_categorie,
                    cp.libelle AS libelle_categorie,
                    (SELECT COALESCE(SUM(p.montant), 0)
                       FROM Paiement p
                      WHERE p.id_candidat = c.id) AS total_paye
               FROM Candidat c
               JOIN CategoriePermis cp ON cp.id = c.id_categorie'
            . $filtrage
            . ' ORDER BY c.nom, c.prenom';

        $sqlTotal =
            'SELECT COUNT(*)
               FROM Candidat c
               JOIN CategoriePermis cp ON cp.id = c.id_categorie'
            . $filtrage;

        return $this->paginer($sqlLignes, $sqlTotal, $parametres, $page);
    }

    /**
     * Fiche complète d'un candidat : ses informations, sa catégorie, et
     * les trois chiffres qui résument sa situation.
     *
     * Ces chiffres sont calculés par la base et non en PHP, pour deux
     * raisons : les montants restent en décimal exact, et une seule
     * requête part vers MariaDB au lieu de quatre.
     *
     * @return array<string, mixed>|null
     */
    public function fiche(int $identifiant): ?array
    {
        return $this->ligne(
            "SELECT c.*,
                    cp.code                   AS code_categorie,
                    cp.libelle                AS libelle_categorie,
                    cp.heures_min_conduite,
                    cp.frais_formation_defaut,
                    u.login                   AS login_utilisateur,
                    u.actif                   AS compte_actif,
                    (SELECT COALESCE(SUM(p.montant), 0)
                       FROM Paiement p
                      WHERE p.id_candidat = c.id)              AS total_paye,
                    (SELECT COUNT(*)
                       FROM Paiement p
                      WHERE p.id_candidat = c.id)              AS nombre_paiements,
                    -- Heures de conduite réellement suivies : la durée des
                    -- séances de conduite auxquelles le candidat était
                    -- présent, convertie de minutes en heures.
                    (SELECT COALESCE(SUM(
                                TIMESTAMPDIFF(MINUTE, s.heure_debut, s.heure_fin)
                            ), 0) / 60
                       FROM Presence pr
                       JOIN Seance s ON s.id = pr.id_seance
                      WHERE pr.id_candidat = c.id
                        AND pr.present = 1
                        AND s.type = 'conduite')                AS heures_conduite,
                    (SELECT COUNT(*)
                       FROM Presence pr
                       JOIN Seance s ON s.id = pr.id_seance
                      WHERE pr.id_candidat = c.id
                        AND pr.present = 1
                        AND s.type = 'code')                    AS seances_code_suivies,
                    -- EXISTS s'arrête au premier résultat trouvé : c'est
                    -- la façon la moins coûteuse de répondre à une
                    -- question par oui ou non.
                    EXISTS (SELECT 1
                              FROM Resultat r
                              JOIN Examen e ON e.id = r.id_examen
                             WHERE r.id_candidat = c.id
                               AND e.type = 'code'
                               AND r.resultat = 'admis')        AS code_obtenu,
                    EXISTS (SELECT 1
                              FROM Resultat r
                              JOIN Examen e ON e.id = r.id_examen
                             WHERE r.id_candidat = c.id
                               AND e.type = 'conduite'
                               AND r.resultat = 'admis')        AS conduite_obtenue
               FROM Candidat c
               JOIN CategoriePermis cp ON cp.id = c.id_categorie
               LEFT JOIN Utilisateur u ON u.id = c.id_utilisateur
              WHERE c.id = :id",
            [':id' => $identifiant]
        );
    }

    /**
     * Derniers paiements d'un candidat, pour l'encadré de sa fiche.
     * Le module Paiements complet viendra plus loin dans l'étape 7.
     *
     * @return array<int, array<string, mixed>>
     */
    public function derniersPaiements(int $identifiant, int $limite = 5): array
    {
        $requete = $this->pdo->prepare(
            // La colonne s'appelle « date » : c'est aussi le nom d'une
            // fonction SQL, elle est donc entourée d'accents graves.
            // L'alias date_paiement évite l'ambiguïté dans la vue.
            'SELECT p.id, p.`date` AS date_paiement, p.montant, p.type_versement
               FROM Paiement p
              WHERE p.id_candidat = :id
              ORDER BY p.`date` DESC, p.id DESC
              LIMIT :limite'
        );

        $requete->bindValue(':id', $identifiant, PDO::PARAM_INT);
        $requete->bindValue(':limite', $limite, PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    /**
     * Résultats d'examen d'un candidat, du plus récent au plus ancien.
     *
     * @return array<int, array<string, mixed>>
     */
    public function resultats(int $identifiant): array
    {
        return $this->lignes(
            // Comme dans Paiement, la colonne de date s'appelle simplement
            // « date » : accents graves obligatoires, et alias explicite
            // pour que la vue lise un nom parlant.
            'SELECT e.`date` AS date_examen, e.type, e.lieu, r.note, r.resultat
               FROM Resultat r
               JOIN Examen e ON e.id = r.id_examen
              WHERE r.id_candidat = :id
              ORDER BY e.`date` DESC',
            [':id' => $identifiant]
        );
    }

    /**
     * Solde restant dû : frais de formation moins total déjà payé.
     *
     * bcsub soustrait deux nombres décimaux donnés sous forme de chaînes,
     * avec deux décimales de précision. Écrire
     * « (float) $frais - (float) $paye » donnerait presque toujours le bon
     * résultat, et parfois « 0.009999999 » au lieu de zéro — ce qui
     * suffirait à refuser l'inscription d'un candidat pourtant à jour
     * (règle de gestion n° 4).
     */
    public function solde(string $fraisFormation, string $totalPaye): string
    {
        return bcsub($fraisFormation, $totalPaye, 2);
    }

    // -----------------------------------------------------------------
    // Écriture
    // -----------------------------------------------------------------

    /**
     * Enregistre un nouveau candidat et renvoie son identifiant.
     *
     * @param array<string, mixed> $donnees valeurs déjà validées
     */
    public function creer(array $donnees): int
    {
        return $this->inserer($this->champsRetenus($donnees));
    }

    /**
     * Met à jour un candidat.
     *
     * @param array<string, mixed> $donnees valeurs déjà validées
     */
    public function mettreAJour(int $identifiant, array $donnees): bool
    {
        return $this->modifier($identifiant, $this->champsRetenus($donnees));
    }

    /**
     * Ne garde que les colonnes autorisées à l'écriture, dans l'ordre de
     * CHAMPS_MODIFIABLES. C'est la protection contre le « mass
     * assignment » : une donnée supplémentaire glissée dans le formulaire
     * n'atteint jamais la requête.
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
                'Aucune colonne modifiable fournie pour le candidat.'
            );
        }

        return $retenus;
    }

    /**
     * Ce qui empêcherait la suppression d'un candidat.
     *
     * La base porte « ON DELETE RESTRICT » sur Paiement.id_candidat : un
     * candidat qui a versé de l'argent ne peut pas disparaître, sinon la
     * comptabilité de l'auto-école contiendrait des encaissements sans
     * origine. Les présences et les résultats, eux, sont en CASCADE : ils
     * n'ont pas de sens sans le candidat et s'en vont avec lui.
     *
     * Plutôt que de laisser MariaDB lever une exception au message
     * illisible, on vérifie d'abord, pour pouvoir expliquer en français
     * ce qui bloque et ce qu'il faut faire.
     *
     * @return array<int, string> liste des obstacles, vide si la
     *                            suppression est possible
     */
    public function obstaclesALaSuppression(int $identifiant): array
    {
        $obstacles = [];

        $paiements = (int) $this->valeur(
            'SELECT COUNT(*) FROM Paiement WHERE id_candidat = :id',
            [':id' => $identifiant]
        );

        if ($paiements > 0) {
            $obstacles[] = $paiements === 1
                ? 'un paiement est enregistré à son nom'
                : "{$paiements} paiements sont enregistrés à son nom";
        }

        return $obstacles;
    }

    /**
     * Ce que la suppression entraînera, pour l'annoncer avant de la
     * confirmer. Les présences et les résultats partent en cascade :
     * la personne doit le savoir avant de cliquer.
     *
     * @return array<string, int>
     */
    public function consequencesDeLaSuppression(int $identifiant): array
    {
        return [
            'presences' => (int) $this->valeur(
                'SELECT COUNT(*) FROM Presence WHERE id_candidat = :id',
                [':id' => $identifiant]
            ),
            'resultats' => (int) $this->valeur(
                'SELECT COUNT(*) FROM Resultat WHERE id_candidat = :id',
                [':id' => $identifiant]
            ),
        ];
    }
}
