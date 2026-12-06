<?php

declare(strict_types=1);

/**
 * Contrôleur d'authentification — AUTO_ECOLE_G11
 *
 * Gère la connexion et la déconnexion. C'est la porte d'entrée de
 * l'application : toutes les autres pages exigent d'être connecté.
 *
 * Mesures de sécurité appliquées ici, demandées par le cahier des charges :
 *
 *   - mot de passe vérifié avec password_verify() contre l'empreinte
 *     bcrypt stockée en base, jamais contre un mot de passe en clair ;
 *   - jeton CSRF exigé sur le formulaire, pour qu'un autre site ne puisse
 *     pas déclencher une connexion ou une déconnexion à l'insu de
 *     l'utilisateur ;
 *   - identifiant de session régénéré à la connexion (fixation de session) ;
 *   - message d'erreur identique que le login soit inconnu ou le mot de
 *     passe faux, afin de ne pas révéler quels comptes existent ;
 *   - nombre de tentatives limité, pour ralentir un essai systématique de
 *     mots de passe.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class AuthControleur extends Controleur
{
    /** Clé de session où sont comptées les tentatives échouées. */
    private const CLE_TENTATIVES = '__tentatives_connexion';

    /** Clé de session conservant l'identifiant saisi après un échec. */
    private const CLE_LOGIN_SAISI = '__login_saisi';

    /** Nombre d'échecs tolérés avant blocage temporaire. */
    private const TENTATIVES_MAX = 5;

    /** Durée du blocage, en secondes. */
    private const DUREE_BLOCAGE = 120;

    // -----------------------------------------------------------------
    // Affichage du formulaire
    // -----------------------------------------------------------------

    public function formulaire(): void
    {
        // Déjà connecté : inutile de redemander le mot de passe.
        if (Authentification::estConnecte()) {
            $this->rediriger('/');
        }

        // Après un échec, le contrôleur redirige vers cette page plutôt
        // que d'afficher directement le formulaire : ainsi, un
        // rafraîchissement du navigateur ne renvoie pas une seconde fois
        // le mot de passe. L'identifiant saisi est repassé par la session
        // pour que l'utilisateur n'ait pas à le retaper.
        $loginSaisi = (string) Session::obtenir(self::CLE_LOGIN_SAISI, '');
        Session::supprimer(self::CLE_LOGIN_SAISI);

        $this->rendreSansMenu('authentification/connexion', [
            'titre'              => 'Connexion',
            'sous_titre'         => 'Accès réservé au personnel et aux candidats inscrits',
            'login_prerempli'    => $loginSaisi,
            'secondes_restantes' => $this->secondesDeBlocageRestantes(),
        ]);
    }

    // -----------------------------------------------------------------
    // Traitement du formulaire
    // -----------------------------------------------------------------

    public function connecter(): void
    {
        // 1. Le jeton CSRF doit correspondre à celui de la session.
        $this->verifierJetonCsrf('/connexion');

        // 2. Lecture des champs saisis. L'identifiant est mémorisé tout de
        //    suite : quelle que soit la raison du refus, il sera réaffiché
        //    dans le formulaire. Le mot de passe, lui, n'est jamais
        //    conservé, pas même le temps d'une redirection.
        $login = $this->champPoste('login');
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

        Session::definir(self::CLE_LOGIN_SAISI, $login);

        // 3. Blocage temporaire après trop d'échecs.
        $restant = $this->secondesDeBlocageRestantes();

        if ($restant > 0) {
            $this->signalerErreur(sprintf(
                'Trop de tentatives de connexion échouées. Merci de patienter '
                . '%d seconde%s avant de réessayer.',
                $restant,
                $restant > 1 ? 's' : ''
            ));

            $this->rediriger('/connexion');
        }

        // 4. Contrôle élémentaire : les deux champs sont obligatoires.
        //    L'attribut « required » du formulaire fait déjà ce contrôle
        //    dans le navigateur, mais il se contourne en deux clics : la
        //    vérification côté serveur est la seule qui compte.
        if ($login === '' || $motDePasse === '') {
            $this->signalerErreur(
                'Merci de renseigner votre identifiant et votre mot de passe.'
            );

            $this->rediriger('/connexion');
        }

        // 5. Recherche du compte, puis vérification du mot de passe.
        //    La vérification a lieu même si le login est inconnu : le temps
        //    de réponse reste le même, ce qui empêche de deviner les
        //    identifiants existants (voir UtilisateurModele).
        $modele = new UtilisateurModele();
        $utilisateur = $modele->trouverParLogin($login);

        if (!$modele->motDePasseValide($utilisateur, $motDePasse)) {
            $this->enregistrerEchec();

            // Message volontairement vague : il ne dit pas lequel des deux
            // champs est faux.
            $this->signalerErreur(
                'Identifiant ou mot de passe incorrect. '
                . $this->messageDesTentativesRestantes()
            );

            $this->rediriger('/connexion');
        }

        /** @var array<string, mixed> $utilisateur le mot de passe est vérifié */

        // 6. Le mot de passe est bon : reste à vérifier que le compte est
        //    toujours actif. Ce contrôle vient après la vérification du mot
        //    de passe, et non avant : sinon, un attaquant apprendrait
        //    qu'un compte existe rien qu'en voyant ce message.
        if ((int) $utilisateur['actif'] !== 1) {
            $this->enregistrerEchec();

            $this->signalerErreur(
                'Ce compte a été désactivé. Adressez-vous au gérant de '
                . 'l\'auto-école pour le réactiver.'
            );

            $this->rediriger('/connexion');
        }

        // 7. Connexion acceptée.
        $modele->rafraichirEmpreinteSiNecessaire(
            (int) $utilisateur['id'],
            $motDePasse,
            (string) $utilisateur['mot_de_passe_hash']
        );

        $this->reinitialiserTentatives();
        Session::supprimer(self::CLE_LOGIN_SAISI);
        Authentification::connecter($utilisateur);

        // Le gérant et les secrétaires n'ont pas de fiche dans les tables
        // Candidat ou Moniteur : leur « nom complet » est alors leur
        // identifiant de connexion. Dans ce cas on salue sans nom, plutôt
        // que d'écrire « Bienvenue gerant.malik ».
        $nom = (string) $utilisateur['nom_complet'];
        $aUnVraiNom = $nom !== (string) $utilisateur['login'];
        $libelleDuRole = Authentification::libelleDuRole((string) $utilisateur['role']);

        $this->confirmer(
            $aUnVraiNom
                ? sprintf('Bienvenue %s. Vous êtes connecté en tant que %s.', $nom, $libelleDuRole)
                : sprintf('Bienvenue. Vous êtes connecté en tant que %s.', $libelleDuRole)
        );

        // Retour à la page demandée avant la connexion, ou accueil.
        $this->rediriger(Authentification::destination('/'));
    }

    // -----------------------------------------------------------------
    // Déconnexion
    // -----------------------------------------------------------------

    /**
     * La déconnexion se fait par un formulaire en POST, jamais par un
     * simple lien. Un lien en GET pourrait être déclenché à distance — par
     * une image pointant vers /deconnexion dans un courriel, par exemple —
     * et déconnecterait l'utilisateur sans son accord.
     */
    public function deconnecter(): void
    {
        $this->verifierJetonCsrf('/');

        Authentification::deconnecter();

        $this->confirmer('Vous avez été déconnecté. À bientôt.');
        $this->rediriger('/connexion');
    }

    // -----------------------------------------------------------------
    // Limitation des tentatives
    // -----------------------------------------------------------------

    /**
     * Compte un échec et déclenche le blocage au-delà du seuil.
     *
     * Limite assumée : ce comptage vit dans la session, donc dans un
     * cookie. Quelqu'un qui efface ses cookies repart de zéro. Une
     * protection complète demanderait une table en base, indexée sur
     * l'adresse IP — c'est noté comme amélioration possible dans la
     * documentation, et volontairement hors du périmètre du projet.
     */
    private function enregistrerEchec(): void
    {
        $tentatives = (int) Session::obtenir(self::CLE_TENTATIVES . '_nombre', 0) + 1;
        Session::definir(self::CLE_TENTATIVES . '_nombre', $tentatives);

        if ($tentatives >= self::TENTATIVES_MAX) {
            Session::definir(
                self::CLE_TENTATIVES . '_jusqu_a',
                time() + self::DUREE_BLOCAGE
            );
        }
    }

    /** Remet le compteur à zéro après une connexion réussie. */
    private function reinitialiserTentatives(): void
    {
        Session::supprimer(self::CLE_TENTATIVES . '_nombre');
        Session::supprimer(self::CLE_TENTATIVES . '_jusqu_a');
    }

    /** Secondes restantes avant de pouvoir réessayer (0 si non bloqué). */
    private function secondesDeBlocageRestantes(): int
    {
        $jusqua = (int) Session::obtenir(self::CLE_TENTATIVES . '_jusqu_a', 0);
        $restant = $jusqua - time();

        if ($restant <= 0) {
            // Le blocage est écoulé : on repart d'un compteur neuf.
            if ($jusqua !== 0) {
                $this->reinitialiserTentatives();
            }

            return 0;
        }

        return $restant;
    }

    /** Prévient l'utilisateur du nombre d'essais qu'il lui reste. */
    private function messageDesTentativesRestantes(): string
    {
        $faites = (int) Session::obtenir(self::CLE_TENTATIVES . '_nombre', 0);
        $restantes = self::TENTATIVES_MAX - $faites;

        if ($restantes <= 0) {
            return sprintf(
                'Le nombre d\'essais est atteint : nouvelle tentative possible '
                . 'dans %d secondes.',
                self::DUREE_BLOCAGE
            );
        }

        if ($restantes <= 2) {
            return sprintf(
                'Il vous reste %d tentative%s avant blocage temporaire.',
                $restantes,
                $restantes > 1 ? 's' : ''
            );
        }

        return '';
    }
}
