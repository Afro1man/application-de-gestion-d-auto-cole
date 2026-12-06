<?php

declare(strict_types=1);

/**
 * Contrôleur de base — AUTO_ECOLE_G11
 *
 * Tous les contrôleurs de l'application héritent de cette classe. Elle
 * rassemble ce dont ils ont tous besoin : afficher une vue dans le gabarit
 * général, rediriger, déposer un message pour la page suivante, répondre en
 * JSON (utile pour le calendrier de l'étape 9) et lire proprement les
 * données reçues d'un formulaire.
 *
 * Le contrôleur ne contient jamais de requête SQL : il appelle un modèle.
 * Il ne contient jamais de HTML : il appelle une vue. C'est tout l'intérêt
 * du découpage MVC.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

abstract class Controleur
{
    /** Clé de session où sont déposés les messages destinés à la page suivante. */
    private const CLE_MESSAGES = '__messages';

    // -----------------------------------------------------------------
    // Affichage
    // -----------------------------------------------------------------

    /**
     * Affiche une vue entourée du gabarit général (menu, en-tête, pied).
     *
     * @param string               $vue      chemin sous app/views/, sans « .php »
     * @param array<string, mixed> $donnees  variables mises à disposition de la vue
     */
    protected function rendre(string $vue, array $donnees = [], int $codeHttp = 200): void
    {
        $fichier = $this->fichierDeVue($vue);

        http_response_code($codeHttp);

        // Valeurs par défaut du gabarit, que la vue peut remplacer.
        $titre = $donnees['titre'] ?? 'Auto-école — Groupe 11';
        $messages = $this->recupererMessages();

        // extract() transforme ['candidats' => [...]] en $candidats : la vue
        // manipule des variables simples, sans $donnees['...'] partout.
        extract($donnees, EXTR_SKIP);

        require RACINE . '/app/views/gabarit/entete.php';
        require $fichier;
        require RACINE . '/app/views/gabarit/pied.php';
    }

    /**
     * Affiche une vue dans le gabarit allégé : ni menu latéral, ni barre
     * supérieure, le contenu centré dans la page.
     *
     * Utilisé par la page de connexion. Afficher le menu à quelqu'un qui
     * n'est pas encore identifié n'aurait pas de sens : aucun de ses liens
     * ne lui serait accessible.
     *
     * @param array<string, mixed> $donnees
     */
    protected function rendreSansMenu(string $vue, array $donnees = [], int $codeHttp = 200): void
    {
        $fichier = $this->fichierDeVue($vue);

        http_response_code($codeHttp);

        $titre = $donnees['titre'] ?? 'Auto-école — Groupe 11';
        $messages = $this->recupererMessages();

        extract($donnees, EXTR_SKIP);

        require RACINE . '/app/views/gabarit/entete_simple.php';
        require $fichier;
        require RACINE . '/app/views/gabarit/pied_simple.php';
    }

    /**
     * Affiche une vue seule, sans le gabarit (fragment, impression, reçu).
     *
     * @param array<string, mixed> $donnees
     */
    protected function rendreFragment(string $vue, array $donnees = [], int $codeHttp = 200): void
    {
        $fichier = $this->fichierDeVue($vue);

        http_response_code($codeHttp);
        extract($donnees, EXTR_SKIP);

        require $fichier;
    }

    /**
     * Vérifie le nom de la vue demandée et renvoie son chemin absolu.
     * Le contrôle du format interdit toute remontée de dossier (« ../ »).
     */
    private function fichierDeVue(string $vue): string
    {
        if (preg_match('#^[a-z0-9_]+(/[a-z0-9_]+)*$#', $vue) !== 1) {
            throw new InvalidArgumentException(
                "Nom de vue invalide : « {$vue} ». Attendu : « dossier/fichier » "
                . 'en minuscules, sans extension.'
            );
        }

        $fichier = RACINE . '/app/views/' . $vue . '.php';

        if (!is_file($fichier)) {
            throw new RuntimeException(
                "La vue « {$vue} » est introuvable : le fichier "
                . "app/views/{$vue}.php n'existe pas."
            );
        }

        return $fichier;
    }

    /**
     * Renvoie une réponse JSON. Utilisé par le calendrier (étape 9), qui
     * demande ses séances en arrière-plan.
     *
     * @param array<mixed> $donnees
     */
    protected function json(array $donnees, int $codeHttp = 200): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code($codeHttp);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // -----------------------------------------------------------------
    // Navigation
    // -----------------------------------------------------------------

    /** Redirige vers une adresse interne et arrête le traitement. */
    protected function rediriger(string $chemin): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Location: ' . url($chemin), true, 302);
        exit;
    }

    // -----------------------------------------------------------------
    // Messages à l'utilisateur
    // -----------------------------------------------------------------

    /**
     * Dépose un message qui sera affiché en haut de la page suivante.
     * Le cahier des charges demande des messages d'erreur et de
     * confirmation explicites : c'est le mécanisme prévu pour cela.
     *
     * @param string $type succes | erreur | avertissement | information
     */
    protected function ajouterMessage(string $type, string $texte): void
    {
        $messages = Session::obtenir(self::CLE_MESSAGES, []);
        $messages[] = ['type' => $type, 'texte' => $texte];

        Session::definir(self::CLE_MESSAGES, $messages);
    }

    /** Raccourci : message de confirmation après une opération réussie. */
    protected function confirmer(string $texte): void
    {
        $this->ajouterMessage('succes', $texte);
    }

    /** Raccourci : message d'erreur destiné à l'utilisateur. */
    protected function signalerErreur(string $texte): void
    {
        $this->ajouterMessage('erreur', $texte);
    }

    /**
     * Lit les messages en attente et les retire de la session : ils ne
     * s'affichent donc qu'une seule fois.
     *
     * @return array<int, array{type: string, texte: string}>
     */
    private function recupererMessages(): array
    {
        $messages = Session::obtenir(self::CLE_MESSAGES, []);
        Session::supprimer(self::CLE_MESSAGES);

        return is_array($messages) ? $messages : [];
    }

    // -----------------------------------------------------------------
    // Données reçues du navigateur
    // -----------------------------------------------------------------

    /** Valeur envoyée par un formulaire (POST), débarrassée de ses espaces. */
    protected function champPoste(string $nom, string $defaut = ''): string
    {
        $valeur = $_POST[$nom] ?? $defaut;

        return is_string($valeur) ? trim($valeur) : $defaut;
    }

    /** Paramètre lu dans l'adresse (?page=2), converti en entier. */
    protected function parametreEntier(string $nom, int $defaut = 0): int
    {
        $valeur = $_GET[$nom] ?? null;

        return is_numeric($valeur) ? (int) $valeur : $defaut;
    }

    /**
     * Paramètre texte lu dans l'adresse (?recherche=Hama).
     *
     * La valeur est tronquée : rien n'empêche d'appeler la page avec une
     * recherche de dix mille caractères, qui ne servirait qu'à faire
     * travailler la base pour rien.
     */
    protected function parametreTexte(string $nom, int $longueurMax = 60): string
    {
        $valeur = $_GET[$nom] ?? '';

        if (!is_string($valeur)) {
            return '';
        }

        return mb_substr(trim($valeur), 0, $longueurMax);
    }

    /**
     * Vérifie le jeton CSRF d'un formulaire. En cas d'échec, l'utilisateur
     * est renvoyé à l'adresse indiquée avec un message explicite.
     * (Généralisé à tous les formulaires à l'étape 11.)
     */
    protected function verifierJetonCsrf(string $retour = '/'): void
    {
        $jeton = $_POST['jeton_csrf'] ?? null;

        if (!Session::jetonCsrfValide(is_string($jeton) ? $jeton : null)) {
            $this->signalerErreur(
                "Votre formulaire a expiré ou n'a pas pu être authentifié. "
                . 'Par sécurité, l\'opération a été annulée : merci de recommencer.'
            );

            $this->rediriger($retour);
        }
    }
}
