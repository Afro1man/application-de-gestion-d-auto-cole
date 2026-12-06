<?php

declare(strict_types=1);

/**
 * Authentification — AUTO_ECOLE_G11
 *
 * Mémorise en session l'utilisateur connecté et répond aux questions que
 * se posent le gabarit et les contrôleurs : y a-t-il quelqu'un de
 * connecté, quel est son rôle, comment s'appelle-t-il.
 *
 * Ce qui est conservé en session est volontairement réduit : identifiant,
 * login, rôle, nom affiché et, le cas échéant, la fiche candidat ou
 * moniteur correspondante. L'empreinte du mot de passe n'y figure jamais.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class Authentification
{
    /** Clé de session contenant l'utilisateur connecté. */
    private const CLE_UTILISATEUR = '__utilisateur';

    /** Clé de session mémorisant la page demandée avant la connexion. */
    private const CLE_DESTINATION = '__destination';

    /** Libellés affichés pour chaque rôle. */
    private const LIBELLES = [
        'gerant'     => 'Gérant',
        'secretaire' => 'Secrétaire',
        'moniteur'   => 'Moniteur',
        'candidat'   => 'Candidat',
    ];

    private function __construct()
    {
    }

    /**
     * Ouvre la session de travail d'un utilisateur authentifié.
     *
     * L'identifiant de session est régénéré : un identifiant obtenu avant
     * la connexion — par exemple glissé par un attaquant — cesse d'être
     * valable. C'est la protection contre la « fixation de session ».
     *
     * @param array<string, mixed> $utilisateur ligne renvoyée par UtilisateurModele
     */
    public static function connecter(array $utilisateur): void
    {
        Session::regenerer();

        Session::definir(self::CLE_UTILISATEUR, [
            'id'          => (int) $utilisateur['id'],
            'login'       => (string) $utilisateur['login'],
            'role'        => (string) $utilisateur['role'],
            'nom_complet' => (string) $utilisateur['nom_complet'],
            'id_candidat' => isset($utilisateur['id_candidat'])
                ? (int) $utilisateur['id_candidat'] : null,
            'id_moniteur' => isset($utilisateur['id_moniteur'])
                ? (int) $utilisateur['id_moniteur'] : null,
        ]);
    }

    /** Ferme la session de travail. */
    public static function deconnecter(): void
    {
        Session::supprimer(self::CLE_UTILISATEUR);
        Session::supprimer(self::CLE_DESTINATION);

        // Nouvel identifiant de session après la déconnexion : l'ancien ne
        // pourra pas être réutilisé.
        Session::regenerer();
    }

    public static function estConnecte(): bool
    {
        return is_array(Session::obtenir(self::CLE_UTILISATEUR));
    }

    /**
     * L'utilisateur connecté, ou null.
     *
     * @return array<string, mixed>|null
     */
    public static function utilisateur(): ?array
    {
        $utilisateur = Session::obtenir(self::CLE_UTILISATEUR);

        return is_array($utilisateur) ? $utilisateur : null;
    }

    public static function id(): ?int
    {
        return self::utilisateur()['id'] ?? null;
    }

    public static function role(): ?string
    {
        return self::utilisateur()['role'] ?? null;
    }

    /** Fiche candidat de l'utilisateur connecté, s'il est candidat. */
    public static function idCandidat(): ?int
    {
        return self::utilisateur()['id_candidat'] ?? null;
    }

    /** Fiche moniteur de l'utilisateur connecté, s'il est moniteur. */
    public static function idMoniteur(): ?int
    {
        return self::utilisateur()['id_moniteur'] ?? null;
    }

    /** Vrai si l'utilisateur connecté a l'un des rôles indiqués. */
    public static function aLeRole(string ...$roles): bool
    {
        $role = self::role();

        return $role !== null && in_array($role, $roles, true);
    }

    public static function nomAffiche(): string
    {
        return self::utilisateur()['nom_complet'] ?? '';
    }

    /** Libellé lisible du rôle : « gerant » devient « Gérant ». */
    public static function libelleDuRole(?string $role = null): string
    {
        $role ??= self::role();

        return self::LIBELLES[$role] ?? (string) $role;
    }

    /** Initiales affichées dans la pastille de l'en-tête. */
    public static function initiales(): string
    {
        $nom = trim(self::nomAffiche());

        if ($nom === '') {
            return '?';
        }

        $morceaux = preg_split('/[\s._-]+/', $nom) ?: [];
        $initiales = '';

        foreach (array_slice($morceaux, 0, 2) as $morceau) {
            if ($morceau !== '') {
                $initiales .= mb_strtoupper(mb_substr($morceau, 0, 1));
            }
        }

        return $initiales === '' ? '?' : $initiales;
    }

    // -----------------------------------------------------------------
    // Page demandée avant la connexion
    // -----------------------------------------------------------------

    /**
     * Mémorise la page que l'utilisateur voulait voir, pour l'y conduire
     * après sa connexion plutôt que de le renvoyer systématiquement à
     * l'accueil.
     */
    public static function memoriserDestination(string $chemin): void
    {
        // Seules les adresses internes sont acceptées : une valeur du type
        // « https://site-malveillant/ » servirait de rebond après connexion.
        if (!str_starts_with($chemin, '/') || str_starts_with($chemin, '//')) {
            return;
        }

        Session::definir(self::CLE_DESTINATION, $chemin);
    }

    /** Récupère et oublie la page mémorisée. */
    public static function destination(string $defaut = '/'): string
    {
        $chemin = Session::obtenir(self::CLE_DESTINATION);
        Session::supprimer(self::CLE_DESTINATION);

        return is_string($chemin) && $chemin !== '' ? $chemin : $defaut;
    }
}
