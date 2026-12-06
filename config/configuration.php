<?php

/**
 * Lecture de la configuration du projet — AUTO_ECOLE_G11
 *
 * Charge une seule fois le fichier config/config.php et permet d'y accéder
 * par une clé « pointée », par exemple : Configuration::obtenir('base_de_donnees.hote')
 *
 * Si config/config.php est absent, un message explicite indique quoi faire
 * plutôt que de laisser PHP afficher une erreur incompréhensible.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class Configuration
{
    /** Valeurs chargées depuis config/config.php. Null tant que non chargé. */
    private static ?array $valeurs = null;

    /**
     * Charge le fichier de configuration, une seule fois par requête.
     *
     * @throws RuntimeException si le fichier est absent ou mal formé
     */
    public static function charger(): void
    {
        if (self::$valeurs !== null) {
            return; // Déjà chargé : on ne relit pas le fichier.
        }

        $chemin = __DIR__ . '/config.php';

        if (!is_file($chemin)) {
            throw new RuntimeException(
                "Le fichier de configuration config/config.php est introuvable. " .
                "Copiez config/config.example.php en config/config.php, " .
                "puis renseignez-y les identifiants de votre base MariaDB."
            );
        }

        $valeurs = require $chemin;

        if (!is_array($valeurs)) {
            throw new RuntimeException(
                "Le fichier config/config.php est mal formé : il doit se terminer " .
                "par « return [ ... ]; » et renvoyer un tableau."
            );
        }

        self::$valeurs = $valeurs;
    }

    /**
     * Retourne une valeur de configuration.
     *
     * @param string $cle    Clé pointée, par exemple 'session.duree_minutes'
     * @param mixed  $defaut Valeur retournée si la clé n'existe pas
     * @return mixed
     */
    public static function obtenir(string $cle, mixed $defaut = null): mixed
    {
        self::charger();

        $valeur = self::$valeurs;

        foreach (explode('.', $cle) as $morceau) {
            if (!is_array($valeur) || !array_key_exists($morceau, $valeur)) {
                return $defaut;
            }
            $valeur = $valeur[$morceau];
        }

        return $valeur;
    }

    /**
     * Retourne une valeur obligatoire : lève une exception si elle manque.
     * Utilisé pour les paramètres sans lesquels l'application ne peut pas
     * fonctionner, comme le nom de la base de données.
     *
     * @throws RuntimeException si la clé est absente
     */
    public static function obtenirObligatoire(string $cle): mixed
    {
        $valeur = self::obtenir($cle, null);

        if ($valeur === null) {
            throw new RuntimeException(
                "Le paramètre « {$cle} » est absent de config/config.php. " .
                "Comparez votre fichier avec config/config.example.php."
            );
        }

        return $valeur;
    }

    /** Indique si l'application tourne en environnement de développement. */
    public static function enDeveloppement(): bool
    {
        return self::obtenir('application.environnement', 'production') === 'developpement';
    }
}
