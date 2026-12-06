<?php

/**
 * Connexion à la base de données — AUTO_ECOLE_G11
 *
 * Fournit un unique objet PDO pour toute la durée d'une requête HTTP
 * (modèle « singleton »). Toutes les classes de app/models/ passent par
 * BaseDeDonnees::connexion() : il n'y a donc qu'un seul endroit dans le
 * projet où la connexion est configurée.
 *
 * Serveur visé : MariaDB (celui fourni par XAMPP), recommandé par
 * l'enseignant. Le code reste compatible MySQL 8.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

require_once __DIR__ . '/configuration.php';

final class BaseDeDonnees
{
    /** La connexion unique, créée à la première demande. */
    private static ?PDO $connexion = null;

    /** Empêche l'instanciation : la classe ne s'utilise qu'en statique. */
    private function __construct()
    {
    }

    /**
     * Retourne la connexion PDO, en la créant au premier appel.
     *
     * @throws RuntimeException si la connexion échoue
     */
    public static function connexion(): PDO
    {
        if (self::$connexion instanceof PDO) {
            return self::$connexion;
        }

        $hote        = Configuration::obtenirObligatoire('base_de_donnees.hote');
        $port        = (int) Configuration::obtenir('base_de_donnees.port', 3306);
        $nom         = Configuration::obtenirObligatoire('base_de_donnees.nom');
        $utilisateur = Configuration::obtenirObligatoire('base_de_donnees.utilisateur');
        $motDePasse  = (string) Configuration::obtenir('base_de_donnees.mot_de_passe', '');

        // Le jeu de caractères est déclaré dans le DSN : c'est la méthode
        // recommandée, elle évite d'avoir à envoyer un « SET NAMES » après
        // coup et protège contre certaines injections par jeu de caractères.
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $hote,
            $port,
            $nom
        );

        $options = [
            // Toute erreur SQL lève une exception, au lieu d'être silencieuse.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // Les résultats sont des tableaux associatifs : $ligne['nom'].
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            // Requêtes préparées réellement envoyées au serveur, et non
            // simulées par PHP. C'est la protection la plus solide contre
            // les injections SQL.
            PDO::ATTR_EMULATE_PREPARES => false,

            // Les entiers et décimaux arrivent en PHP comme des nombres,
            // et non comme des chaînes de caractères.
            PDO::ATTR_STRINGIFY_FETCHES => false,

            // Connexion non persistante : plus prévisible en développement.
            PDO::ATTR_PERSISTENT => false,
        ];

        try {
            $connexion = new PDO($dsn, $utilisateur, $motDePasse, $options);

            // Mode strict : MariaDB refuse une valeur trop longue ou d'un
            // type incorrect au lieu de la tronquer en silence. Sans cela,
            // un nom de 60 caractères inséré dans un VARCHAR(50) serait
            // coupé sans avertissement.
            $connexion->exec(
                "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'"
            );

            self::$connexion = $connexion;

            return self::$connexion;
        } catch (PDOException $erreur) {
            self::journaliser($erreur);

            throw new RuntimeException(
                self::messageUtilisateur($erreur, $hote, $nom),
                0,
                $erreur
            );
        }
    }

    /**
     * Construit un message d'erreur utile, sans jamais divulguer le mot de
     * passe. En développement, la cause probable est expliquée ; en
     * production, l'utilisateur reçoit un message neutre.
     */
    private static function messageUtilisateur(PDOException $erreur, string $hote, string $nom): string
    {
        if (!Configuration::enDeveloppement()) {
            return "La connexion à la base de données a échoué. "
                 . "Veuillez contacter l'administrateur de l'application.";
        }

        // Pour un échec de connexion, PDO place le code du pilote MariaDB
        // dans getCode() (vérifié : 1049, 1045, 2002). Pour une erreur de
        // requête il y place en revanche le SQLSTATE, et le code du pilote
        // se trouve alors dans errorInfo[1] : on privilégie donc ce dernier
        // quand il est disponible.
        $code = isset($erreur->errorInfo[1])
            ? (int) $erreur->errorInfo[1]
            : (int) $erreur->getCode();

        // 1049 : base inconnue — 1045 : identifiants refusés
        // 2002 : serveur injoignable
        $explication = match ($code) {
            1049 => "La base « {$nom} » n'existe pas sur {$hote}. "
                  . "Exécutez database/creation.sql, puis database/donnees_test.sql.",
            1045 => "L'utilisateur ou le mot de passe de config/config.php est refusé par MariaDB.",
            2002 => "Le serveur MariaDB est injoignable sur {$hote}. "
                  . "Démarrez MySQL depuis le panneau de contrôle XAMPP.",
            default => "Message renvoyé par le serveur : " . $erreur->getMessage(),
        };

        return "Connexion à la base de données impossible. " . $explication;
    }

    /**
     * Écrit l'erreur dans storage/logs/erreurs-AAAA-MM-JJ.log.
     * Le mot de passe n'apparaît jamais dans le journal.
     */
    private static function journaliser(Throwable $erreur): void
    {
        $dossier = dirname(__DIR__) . '/storage/logs';

        if (!is_dir($dossier)) {
            @mkdir($dossier, 0775, true);
        }

        $ligne = sprintf(
            "[%s] %s (code %s) dans %s ligne %d%s",
            date('Y-m-d H:i:s'),
            $erreur->getMessage(),
            $erreur->getCode(),
            $erreur->getFile(),
            $erreur->getLine(),
            PHP_EOL
        );

        @file_put_contents(
            $dossier . '/erreurs-' . date('Y-m-d') . '.log',
            $ligne,
            FILE_APPEND | LOCK_EX
        );
    }

    /**
     * Ferme la connexion. Utile dans les scripts en ligne de commande et
     * dans les tests ; inutile pour une page web, PHP fermant tout seul.
     */
    public static function fermer(): void
    {
        self::$connexion = null;
    }
}
