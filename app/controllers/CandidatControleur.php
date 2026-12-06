<?php

declare(strict_types=1);

/**
 * Contrôleur des candidats — AUTO_ECOLE_G11
 *
 * Premier CRUD complet de l'application : lister, consulter, créer,
 * modifier, supprimer. Les autres modules de l'étape 7 reprennent la
 * même ossature.
 *
 * ---------------------------------------------------------------------
 * LES SEPT ACTIONS ET LEURS ADRESSES
 * ---------------------------------------------------------------------
 *   GET  /candidats                    liste()
 *   GET  /candidats/nouveau            formulaireCreation()
 *   POST /candidats                    creer()
 *   GET  /candidats/{id}               fiche()
 *   GET  /candidats/{id}/modifier      formulaireModification()
 *   POST /candidats/{id}               mettreAJour()
 *   POST /candidats/{id}/supprimer     supprimer()
 *
 * ---------------------------------------------------------------------
 * POURQUOI LES MODIFICATIONS SONT-ELLES EN POST ET JAMAIS EN GET ?
 * ---------------------------------------------------------------------
 * Parce qu'une adresse appelée en GET doit pouvoir être rechargée,
 * mise en favori, préchargée par le navigateur ou visitée par un robot
 * sans rien changer. Une suppression accessible par
 * « /candidats/12/supprimer » en GET partirait au premier passage d'un
 * aspirateur de site. Toutes les écritures passent donc par un
 * formulaire POST, accompagné d'un jeton CSRF.
 *
 * ---------------------------------------------------------------------
 * POURQUOI UNE REDIRECTION APRÈS CHAQUE ÉCRITURE RÉUSSIE ?
 * ---------------------------------------------------------------------
 * C'est le schéma « POST puis redirection puis GET ». Sans lui, la page
 * affichée après l'enregistrement serait la réponse au POST : la
 * recharger (F5) proposerait de renvoyer le formulaire, et créerait un
 * second candidat identique. Après la redirection, la page affichée est
 * un GET, que l'on peut recharger sans risque. Le message de
 * confirmation traverse la redirection par la session.
 *
 * En cas d'erreur de saisie, en revanche, on n'effectue PAS de
 * redirection : le formulaire est réaffiché immédiatement, rempli de ce
 * que la personne avait saisi, avec un message sous chaque case fautive.
 * Le code HTTP renvoyé est alors 422 (« contenu non traitable »), qui
 * dit exactement cela.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class CandidatControleur extends Controleur
{
    private CandidatModele $candidats;
    private CategoriePermisModele $categories;

    public function __construct()
    {
        $this->candidats = new CandidatModele();
        $this->categories = new CategoriePermisModele();
    }

    // -----------------------------------------------------------------
    // Consultation
    // -----------------------------------------------------------------

    /** Liste paginée, avec recherche et filtre par catégorie. */
    public function liste(): void
    {
        $recherche = $this->parametreTexte('recherche');
        $idCategorie = $this->parametreEntier('categorie');

        $resultat = $this->candidats->listePaginee(
            [
                'recherche'    => $recherche,
                'id_categorie' => $idCategorie > 0 ? $idCategorie : null,
            ],
            max(1, $this->parametreEntier('page', 1))
        );

        $this->rendre('candidats/liste', [
            'titre'       => 'Candidats',
            'sous_titre'  => $this->sousTitreDeLaListe($resultat['total'], $recherche),
            'pagination'  => $resultat,
            'candidats'   => $resultat['lignes'],
            'categories'  => $this->categories->pourListeDeroulante(),
            'recherche'   => $recherche,
            'idCategorie' => $idCategorie,
        ]);
    }

    /** Fiche détaillée d'un candidat. */
    public function fiche(string $id): void
    {
        $identifiant = (int) $id;
        $candidat = $this->candidats->fiche($identifiant);

        if ($candidat === null) {
            $this->candidatIntrouvable($identifiant);

            return;
        }

        $this->rendre('candidats/fiche', [
            'titre'      => $candidat['prenom'] . ' ' . $candidat['nom'],
            'sous_titre' => 'Candidat n° ' . $identifiant
                . ' — catégorie ' . $candidat['code_categorie'],
            'candidat'   => $candidat,
            'solde'      => $this->candidats->solde(
                (string) $candidat['frais_formation'],
                (string) $candidat['total_paye']
            ),
            'paiements'  => $this->candidats->derniersPaiements($identifiant),
            'resultats'  => $this->candidats->resultats($identifiant),
        ]);
    }

    // -----------------------------------------------------------------
    // Création
    // -----------------------------------------------------------------

    /** Formulaire vide. */
    public function formulaireCreation(): void
    {
        $this->afficherFormulaire(
            candidat: null,
            saisie: [
                // La date du jour est proposée par défaut : c'est la
                // valeur juste dans la quasi-totalité des cas.
                'date_inscription' => date('Y-m-d'),
            ],
            erreurs: []
        );
    }

    /** Enregistrement d'un nouveau candidat. */
    public function creer(): void
    {
        $this->verifierJetonCsrf('/candidats/nouveau');

        $validateur = $this->valider();

        if (!$validateur->estValide()) {
            $this->afficherFormulaire(
                candidat: null,
                saisie: $validateur->saisie(),
                erreurs: $validateur->erreurs(),
                codeHttp: 422
            );

            return;
        }

        $identifiant = $this->candidats->creer($validateur->valeurs());

        $this->confirmer(sprintf(
            "L'inscription de %s %s est enregistrée sous le numéro %d.",
            $validateur->valeurs()['prenom'],
            $validateur->valeurs()['nom'],
            $identifiant
        ));

        $this->rediriger('/candidats/' . $identifiant);
    }

    // -----------------------------------------------------------------
    // Modification
    // -----------------------------------------------------------------

    /** Formulaire prérempli avec les valeurs enregistrées. */
    public function formulaireModification(string $id): void
    {
        $identifiant = (int) $id;
        $candidat = $this->candidats->trouver($identifiant);

        if ($candidat === null) {
            $this->candidatIntrouvable($identifiant);

            return;
        }

        $this->afficherFormulaire(
            candidat: $candidat,
            saisie: $candidat,
            erreurs: []
        );
    }

    /** Enregistrement des modifications. */
    public function mettreAJour(string $id): void
    {
        $identifiant = (int) $id;

        $this->verifierJetonCsrf('/candidats/' . $identifiant . '/modifier');

        $candidat = $this->candidats->trouver($identifiant);

        if ($candidat === null) {
            $this->candidatIntrouvable($identifiant);

            return;
        }

        $validateur = $this->valider();

        if (!$validateur->estValide()) {
            $this->afficherFormulaire(
                candidat: $candidat,
                saisie: $validateur->saisie(),
                erreurs: $validateur->erreurs(),
                codeHttp: 422
            );

            return;
        }

        $this->candidats->mettreAJour($identifiant, $validateur->valeurs());

        $this->confirmer(sprintf(
            'La fiche de %s %s a été mise à jour.',
            $validateur->valeurs()['prenom'],
            $validateur->valeurs()['nom']
        ));

        $this->rediriger('/candidats/' . $identifiant);
    }

    // -----------------------------------------------------------------
    // Suppression
    // -----------------------------------------------------------------

    /**
     * Suppression définitive.
     *
     * Trois vérifications successives, dans cet ordre : le jeton CSRF,
     * l'existence du candidat, puis les contraintes de la base. La
     * dernière est la plus intéressante : la clé étrangère
     * Paiement.id_candidat est en RESTRICT, et plutôt que d'attendre
     * l'exception SQL, on demande au modèle ce qui bloque pour
     * l'expliquer en français.
     */
    public function supprimer(string $id): void
    {
        $identifiant = (int) $id;

        $this->verifierJetonCsrf('/candidats/' . $identifiant);

        $candidat = $this->candidats->trouver($identifiant);

        if ($candidat === null) {
            $this->candidatIntrouvable($identifiant);

            return;
        }

        $nomComplet = $candidat['prenom'] . ' ' . $candidat['nom'];
        $obstacles = $this->candidats->obstaclesALaSuppression($identifiant);

        if ($obstacles !== []) {
            /* La tournure impersonnelle évite l'accord en genre :
                « Mariama Hama ne peut pas être supprimé » serait fautif, et
                le programme ne connaît pas toujours le genre de la personne
                — la colonne sexe existe, mais la bâtir dans chaque phrase
                rendrait le code illisible. */
            $this->signalerErreur(sprintf(
                'Impossible de supprimer %s : %s. Les paiements déjà '
                . 'encaissés doivent rester rattachés à un candidat ; '
                . "supprimez-les d'abord si l'inscription était une erreur.",
                $nomComplet,
                implode(' et ', $obstacles)
            ));

            $this->rediriger('/candidats/' . $identifiant);
        }

        /* Les présences et les résultats s'en vont en cascade : on les
           compte avant la suppression pour pouvoir dire ce qui a disparu.
           Après, l'information n'existe plus. */
        $consequences = $this->candidats->consequencesDeLaSuppression($identifiant);

        $this->candidats->supprimer($identifiant);

        $details = [];

        if ($consequences['presences'] > 0) {
            $details[] = $consequences['presences'] . ' présence(s)';
        }

        if ($consequences['resultats'] > 0) {
            $details[] = $consequences['resultats'] . ' résultat(s) d\'examen';
        }

        $this->confirmer(
            'La fiche de ' . $nomComplet . ' a été supprimée'
            . ($details === [] ? '.' : ', ainsi que ' . implode(' et ', $details) . '.')
        );

        $this->rediriger('/candidats');
    }

    // -----------------------------------------------------------------
    // Outils internes
    // -----------------------------------------------------------------

    /**
     * Applique au formulaire reçu les mêmes règles que les contraintes
     * CHECK de la table Candidat, mais en français.
     *
     * Les longueurs maximales reprennent exactement celles des colonnes :
     * nom et prénom VARCHAR(50), téléphone VARCHAR(20), adresse
     * VARCHAR(150), pièces fournies VARCHAR(255). Le mode SQL strict
     * refuserait une valeur trop longue au lieu de la tronquer : mieux
     * vaut l'annoncer avant.
     */
    private function valider(): Validateur
    {
        $validateur = Validateur::pour($_POST)
            ->texte('nom', 'Le nom', 2, 50)
            ->texte('prenom', 'Le prénom', 2, 50)
            ->choix(
                'sexe',
                'Le sexe',
                ['M', 'F'],
                true,
                ['M' => 'masculin', 'F' => 'féminin']
            )
            ->telephone('telephone', 'Le téléphone')
            ->texte('adresse', "L'adresse", 0, 150, false)
            ->texte('pieces_fournies', 'La liste des pièces fournies', 0, 255, false)
            ->date('date_naissance', 'La date de naissance')
            ->date('date_inscription', "La date d'inscription")
            ->dateAnterieure(
                'date_naissance',
                'date_inscription',
                "La date de naissance doit précéder la date d'inscription."
            )
            ->montant('frais_formation', 'Le montant des frais de formation');

        /* La catégorie est un entier, mais l'intervalle autorisé n'est pas
           une plage de nombres : c'est la liste des catégories existantes.
           On valide donc le format, puis l'existence. */
        $validateur->entier('id_categorie', 'La catégorie de permis', 1, PHP_INT_MAX);

        $idCategorie = $validateur->valeurs()['id_categorie'] ?? null;

        if (
            is_int($idCategorie)
            && !in_array($idCategorie, $this->categories->identifiantsExistants(), true)
        ) {
            $validateur->ajouterErreur(
                'id_categorie',
                "La catégorie de permis choisie n'existe pas."
            );
        }

        /* Un âge minimum à l'inscription sera ajouté à l'étape 8, avec les
           autres règles de gestion : la méthode Validateur::ageMinimum()
           est déjà écrite, mais la valeur exacte (16 ou 18 ans selon la
           catégorie) reste à confirmer avec l'énoncé. */

        return $validateur;
    }

    /**
     * Affiche le formulaire, en création comme en modification.
     *
     * @param array<string, mixed>|null $candidat null en création
     * @param array<string, mixed>      $saisie   valeurs à préremplir
     * @param array<string, string>     $erreurs  champ => message
     */
    private function afficherFormulaire(
        ?array $candidat,
        array $saisie,
        array $erreurs,
        int $codeHttp = 200
    ): void {
        $modification = $candidat !== null;

        if ($erreurs !== []) {
            $this->signalerErreur(
                count($erreurs) === 1
                    ? "Le formulaire comporte une erreur : elle est signalée "
                        . 'sous la case concernée.'
                    : 'Le formulaire comporte ' . count($erreurs) . ' erreurs : '
                        . 'elles sont signalées sous les cases concernées.'
            );
        }

        $this->rendre('candidats/formulaire', [
            'titre' => $modification
                ? 'Modifier ' . $candidat['prenom'] . ' ' . $candidat['nom']
                : 'Nouveau candidat',
            'sous_titre' => $modification
                ? 'Candidat n° ' . $candidat['id']
                : "Inscription d'un candidat à l'auto-école",
            'candidat'     => $candidat,
            'modification' => $modification,
            'saisie'       => $saisie,
            'erreurs'      => $erreurs,
            'categories'   => $this->categories->pourListeDeroulante(),
        ], $codeHttp);
    }

    /** Réponse 404 commune aux quatre actions qui attendent un identifiant. */
    private function candidatIntrouvable(int $identifiant): void
    {
        (new ErreurControleur())->pageIntrouvable(
            CHEMIN_DEMANDE,
            "Le candidat n° {$identifiant} n'existe pas. Il a peut-être été "
            . 'supprimé entre-temps.'
        );
    }

    /** Phrase affichée sous le titre de la liste. */
    private function sousTitreDeLaListe(int $total, string $recherche): string
    {
        if ($recherche !== '') {
            return $total === 0
                ? 'Aucun candidat ne correspond à « ' . $recherche . ' »'
                : $total . ' candidat' . ($total > 1 ? 's' : '')
                    . ' trouvé' . ($total > 1 ? 's' : '')
                    . ' pour « ' . $recherche . ' »';
        }

        return $total === 0
            ? 'Aucun candidat inscrit pour le moment'
            : $total . ' candidat' . ($total > 1 ? 's' : '') . ' inscrit'
                . ($total > 1 ? 's' : '');
    }
}
