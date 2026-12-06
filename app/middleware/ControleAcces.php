<?php

declare(strict_types=1);

/**
 * Contrôle d'accès — AUTO_ECOLE_G11
 *
 * Filtre placé entre le routeur et les contrôleurs. Avant qu'une page ne
 * s'affiche, il répond à deux questions :
 *
 *   1. Faut-il être connecté pour voir cette page ?
 *   2. Le rôle de l'utilisateur connecté figure-t-il parmi ceux autorisés ?
 *
 * L'autorisation est déclarée dans routes/web.php, à côté de chaque route.
 * On lit donc d'un seul coup d'œil qui a le droit de faire quoi, ce qui
 * vaut mieux qu'un contrôle dispersé dans vingt contrôleurs — où il suffit
 * d'un oubli pour ouvrir une page à tout le monde.
 *
 * Trois valeurs possibles pour la déclaration d'accès :
 *   'public'                 page accessible sans être connecté
 *   null (ou absent)         il faut être connecté, quel que soit le rôle
 *   ['gerant', 'secretaire'] il faut être connecté ET avoir l'un de ces rôles
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class ControleAcces
{
    private function __construct()
    {
    }

    /**
     * Vérifie le droit d'accès à une route.
     *
     * @param array<int, string>|string|null $acces déclaration lue dans routes/web.php
     * @return bool vrai si la page peut être affichée, faux si le filtre a
     *              déjà répondu à la place du contrôleur (redirection ou
     *              page d'erreur)
     */
    public static function autorise(array|string|null $acces, string $chemin): bool
    {
        // ---------------------------------------------------------------
        // Cas 1 : page publique (la page de connexion, essentiellement).
        // ---------------------------------------------------------------
        if ($acces === 'public') {
            return true;
        }

        // ---------------------------------------------------------------
        // Cas 2 : il faut être connecté.
        // ---------------------------------------------------------------
        if (!Authentification::estConnecte()) {
            // On retient la page demandée pour y revenir après la
            // connexion : un utilisateur qui ouvre un lien direct vers une
            // fiche ne doit pas être renvoyé à l'accueil sans explication.
            Authentification::memoriserDestination($chemin);

            self::deposerMessage(
                'information',
                Session::aExpire()
                    ? 'Votre session a expiré après une période d\'inactivité. '
                      . 'Merci de vous reconnecter.'
                    : 'Vous devez être connecté pour accéder à cette page.'
            );

            self::redirigerVersConnexion();

            return false;
        }

        // ---------------------------------------------------------------
        // Cas 3 : il faut en plus avoir le bon rôle.
        // ---------------------------------------------------------------
        if (is_array($acces) && $acces !== [] && !Authentification::aLeRole(...$acces)) {
            // L'utilisateur est bien identifié, mais ce n'est pas son
            // domaine : 403 (interdit), et surtout pas 404, qui laisserait
            // croire à une erreur d'adresse.
            (new ErreurControleur())->accesRefuse(
                sprintf(
                    'Cette page est réservée aux rôles suivants : %s. '
                    . 'Vous êtes connecté en tant que %s.',
                    implode(', ', array_map(
                        static fn (string $role): string => Authentification::libelleDuRole($role),
                        $acces
                    )),
                    Authentification::libelleDuRole()
                )
            );

            return false;
        }

        return true;
    }

    /**
     * Dépose un message qui sera affiché sur la page de connexion.
     * Le mécanisme est le même que celui du contrôleur de base ; il est
     * réécrit ici car le filtre agit avant qu'un contrôleur n'existe.
     */
    private static function deposerMessage(string $type, string $texte): void
    {
        $messages = Session::obtenir('__messages', []);
        $messages[] = ['type' => $type, 'texte' => $texte];

        Session::definir('__messages', is_array($messages) ? $messages : []);
    }

    /** Renvoie le navigateur vers la page de connexion. */
    private static function redirigerVersConnexion(): void
    {
        // Le tampon de sortie est vidé avant d'envoyer l'en-tête de
        // redirection : rien ne doit avoir été écrit vers le navigateur.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Location: ' . url('/connexion'), true, 302);
        exit;
    }
}
