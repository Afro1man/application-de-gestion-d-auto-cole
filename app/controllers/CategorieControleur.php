<?php

declare(strict_types=1);

/**
 * Contrôleur des catégories de permis — AUTO_ECOLE_G11
 *
 * CRUD complet de la table de référence des catégories (A, B, C, D).
 *
 * La consultation est ouverte à tout le personnel ; l'écriture est
 * réservée au gérant (voir routes/web.php). Ce n'est pas une précaution
 * de principe : les deux colonnes heures_min_conduite et
 * frais_formation_defaut commandent directement les règles de gestion de
 * l'étape 8. Ramener « 20 h » à « 2 h » rendrait d'un coup tous les
 * candidats éligibles à l'examen de conduite.
 *
 * La structure des sept actions est la même que dans
 * CandidatControleur : les commentaires détaillés sur le schéma
 * « POST puis redirection puis GET » et sur le choix du POST pour les
 * écritures s'y trouvent, et ne sont pas répétés ici.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class CategorieControleur extends Controleur
{
    private CategoriePermisModele $modele;

    public function __construct()
    {
        $this->modele = new CategoriePermisModele();
    }

    public function liste(): void
    {
        $modele = $this->modele;

        $this->rendre('categories/liste', [
            'titre'      => 'Catégories de permis',
            'sous_titre' => 'Heures de conduite minimum et frais de formation par défaut',
            'categories' => $modele->toutesAvecEffectifs(),
        ]);
    }

    /**
     * Détail d'une catégorie.
     * L'identifiant est garanti numérique par le routeur ({id:entier}),
     * mais il peut désigner une ligne inexistante : il faut donc répondre
     * 404 plutôt que d'afficher une page vide.
     */
    public function detail(string $id): void
    {
        $modele = $this->modele;
        $categorie = $modele->detailAvecChiffres((int) $id);

        if ($categorie === null) {
            (new ErreurControleur())->pageIntrouvable(
                CHEMIN_DEMANDE,
                "La catégorie de permis n° " . (int) $id . " n'existe pas."
            );

            return;
        }

        $this->rendre('categories/detail', [
            'titre'      => 'Catégorie ' . $categorie['code'],
            'sous_titre' => (string) $categorie['libelle'],
            'categorie'  => $categorie,
            'candidats'  => $modele->candidatsDeLaCategorie((int) $id),
        ]);
    }

    // -----------------------------------------------------------------
    // Création
    // -----------------------------------------------------------------

    public function formulaireCreation(): void
    {
        $this->afficherFormulaire(categorie: null, saisie: [], erreurs: []);
    }

    public function creer(): void
    {
        $this->verifierJetonCsrf('/categories/nouvelle');

        $validateur = $this->valider();

        if (!$validateur->estValide()) {
            $this->afficherFormulaire(
                categorie: null,
                saisie: $validateur->saisie(),
                erreurs: $validateur->erreurs(),
                codeHttp: 422
            );

            return;
        }

        $identifiant = $this->modele->creer($validateur->valeurs());

        $this->confirmer(sprintf(
            'La catégorie %s « %s » a été créée.',
            $validateur->valeurs()['code'],
            $validateur->valeurs()['libelle']
        ));

        $this->rediriger('/categories/' . $identifiant);
    }

    // -----------------------------------------------------------------
    // Modification
    // -----------------------------------------------------------------

    public function formulaireModification(string $id): void
    {
        $identifiant = (int) $id;
        $categorie = $this->modele->trouver($identifiant);

        if ($categorie === null) {
            $this->categorieIntrouvable($identifiant);

            return;
        }

        $this->afficherFormulaire(
            categorie: $categorie,
            saisie: $categorie,
            erreurs: []
        );
    }

    public function mettreAJour(string $id): void
    {
        $identifiant = (int) $id;

        $this->verifierJetonCsrf('/categories/' . $identifiant . '/modifier');

        $categorie = $this->modele->trouver($identifiant);

        if ($categorie === null) {
            $this->categorieIntrouvable($identifiant);

            return;
        }

        $validateur = $this->valider($identifiant);

        if (!$validateur->estValide()) {
            $this->afficherFormulaire(
                categorie: $categorie,
                saisie: $validateur->saisie(),
                erreurs: $validateur->erreurs(),
                codeHttp: 422
            );

            return;
        }

        $this->modele->mettreAJour($identifiant, $validateur->valeurs());

        /* Le message rappelle la conséquence du changement : ces valeurs
           ne servent pas qu'à l'affichage, elles décident de qui peut
           passer l'examen. */
        $this->confirmer(sprintf(
            'La catégorie %s a été modifiée. Les %d h de conduite exigées '
            . "s'appliquent désormais à tous ses candidats.",
            $validateur->valeurs()['code'],
            $validateur->valeurs()['heures_min_conduite']
        ));

        $this->rediriger('/categories/' . $identifiant);
    }

    // -----------------------------------------------------------------
    // Suppression
    // -----------------------------------------------------------------

    /**
     * Suppression d'une catégorie.
     *
     * Deux clés étrangères sont en RESTRICT : Candidat.id_categorie et
     * Vehicule.id_categorie. Une catégorie utilisée ne peut donc pas
     * disparaître, et c'est volontaire. Plutôt que de laisser remonter
     * l'erreur SQL, on demande au modèle ce qui bloque pour l'écrire en
     * français.
     */
    public function supprimer(string $id): void
    {
        $identifiant = (int) $id;

        $this->verifierJetonCsrf('/categories/' . $identifiant);

        $categorie = $this->modele->trouver($identifiant);

        if ($categorie === null) {
            $this->categorieIntrouvable($identifiant);

            return;
        }

        $obstacles = $this->modele->obstaclesALaSuppression($identifiant);

        if ($obstacles !== []) {
            $this->signalerErreur(sprintf(
                'La catégorie %s ne peut pas être supprimée : %s. '
                . 'Réaffectez-les à une autre catégorie au préalable.',
                $categorie['code'],
                implode(' et ', $obstacles)
            ));

            $this->rediriger('/categories/' . $identifiant);
        }

        $this->modele->supprimer($identifiant);

        $this->confirmer(sprintf(
            'La catégorie %s « %s » a été supprimée.',
            $categorie['code'],
            $categorie['libelle']
        ));

        $this->rediriger('/categories');
    }

    // -----------------------------------------------------------------
    // Outils internes
    // -----------------------------------------------------------------

    /**
     * Règles de saisie, miroir des contraintes CHECK de la table
     * CategoriePermis :
     *   code in ('A','B','C','D')
     *   char_length(trim(libelle)) >= 3
     *   heures_min_conduite between 1 and 200
     *   frais_formation_defaut >= 0
     *
     * @param int|null $identifiant en modification, pour autoriser la
     *                              catégorie à conserver son propre code
     */
    private function valider(?int $identifiant = null): Validateur
    {
        $validateur = Validateur::pour($_POST)
            ->choix('code', 'Le code', CategoriePermisModele::CODES_AUTORISES)
            ->texte('libelle', 'Le libellé', 3, 60)
            ->entier('heures_min_conduite', 'Le nombre d\'heures minimum', 1, 200)
            ->montant('frais_formation_defaut', 'Le montant des frais par défaut');

        /* Le code porte une contrainte UNIQUE : deux catégories « B »
           sont impossibles. Le vérifier ici permet de nommer la
           catégorie qui occupe déjà le code, au lieu d'afficher une
           erreur de doublon. */
        $code = $validateur->valeurs()['code'] ?? null;

        if (is_string($code) && $this->modele->codeDejaUtilise($code, $identifiant)) {
            $validateur->ajouterErreur(
                'code',
                "Le code {$code} est déjà attribué à une autre catégorie."
            );
        }

        return $validateur;
    }

    /**
     * @param array<string, mixed>|null $categorie null en création
     * @param array<string, mixed>      $saisie
     * @param array<string, string>     $erreurs
     */
    private function afficherFormulaire(
        ?array $categorie,
        array $saisie,
        array $erreurs,
        int $codeHttp = 200
    ): void {
        $modification = $categorie !== null;

        if ($erreurs !== []) {
            $this->signalerErreur(
                count($erreurs) === 1
                    ? 'Le formulaire comporte une erreur : elle est signalée '
                        . 'sous la case concernée.'
                    : 'Le formulaire comporte ' . count($erreurs) . ' erreurs : '
                        . 'elles sont signalées sous les cases concernées.'
            );
        }

        $this->rendre('categories/formulaire', [
            'titre' => $modification
                ? 'Modifier la catégorie ' . $categorie['code']
                : 'Nouvelle catégorie de permis',
            'sous_titre' => $modification
                ? (string) $categorie['libelle']
                : 'Heures de conduite exigées et frais de formation par défaut',
            'categorie'    => $categorie,
            'modification' => $modification,
            'saisie'       => $saisie,
            'erreurs'      => $erreurs,
        ], $codeHttp);
    }

    private function categorieIntrouvable(int $identifiant): void
    {
        (new ErreurControleur())->pageIntrouvable(
            CHEMIN_DEMANDE,
            "La catégorie de permis n° {$identifiant} n'existe pas."
        );
    }
}
