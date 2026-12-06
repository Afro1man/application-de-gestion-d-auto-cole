<?php

/**
 * Sessions sécurisées — AUTO_ECOLE_G11
 *
 * Démarre la session avec les protections exigées par le cahier des
 * charges : cookie inaccessible au JavaScript (httponly), non transmis aux
 * sites tiers (samesite), et transmis en HTTPS uniquement lorsque le site
 * est servi en HTTPS (secure).
 *
 * Gère aussi l'expiration pour inactivité et la régénération de
 * l'identifiant de session, qui empêche la « fixation de session » : un
 * identifiant obtenu avant la connexion ne reste pas valable après.
 *
 * L'authentification elle-même (vérification du mot de passe, rôles) sera
 * construite à l'étape 6, par-dessus cette base.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

require_once __DIR__ . '/configuration.php';

final class Session
{
    /** Clé interne où l'on mémorise l'horodatage de la dernière activité. */
    private const CLE_ACTIVITE = '__derniere_activite';

    /** Clé interne du jeton CSRF (utilisé à partir de l'étape 11). */
    private const CLE_JETON_CSRF = '__jeton_csrf';

    /** Vrai si la session précédente a été fermée pour inactivité. */
    private static bool $expiree = false;

    private function __construct()
    {
    }

    /**
     * Démarre la session si ce n'est pas déjà fait, puis applique
     * l'expiration pour inactivité.
     */
    public static function demarrer(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Si du contenu a déjà été envoyé au navigateur, PHP refuse en
        // silence de poser le nom et les options du cookie de session : la
        // session démarrerait alors SANS httponly ni samesite, donc sans
        // les protections exigées par le cahier des charges. Mieux vaut
        // échouer bruyamment que laisser passer un trou de sécurité.
        if (headers_sent($fichier, $ligne)) {
            throw new RuntimeException(
                "La session doit être démarrée avant tout affichage. Du contenu a "
                . "déjà été envoyé depuis « {$fichier} » ligne {$ligne}. "
                . "Appelez Session::demarrer() au tout début de public/index.php, "
                . "avant d'inclure la moindre vue."
            );
        }

        // Le fuseau horaire est fixé ici car toutes les pages passent par
        // le démarrage de session : les dates affichées sont ainsi justes.
        date_default_timezone_set(
            (string) Configuration::obtenir('application.fuseau_horaire', 'Africa/Niamey')
        );

        $dureeMinutes = (int) Configuration::obtenir('session.duree_minutes', 120);
        $dureeSecondes = $dureeMinutes * 60;

        session_name((string) Configuration::obtenir('session.nom', 'AUTOECOLE_G11'));

        session_set_cookie_params([
            // 0 : le cookie disparaît à la fermeture du navigateur. La durée
            // de validité réelle est contrôlée par notre propre test
            // d'inactivité, plus fiable que l'horloge du poste client.
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => self::connexionSecurisee(),
            'httponly' => true,   // inaccessible à document.cookie, donc au XSS
            'samesite' => 'Lax',  // non envoyé depuis un autre site, protège du CSRF
        ]);

        // Seuls les cookies sont acceptés comme support de session :
        // l'identifiant ne circulera jamais dans une URL.
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1'); // refuse un identifiant non généré par le serveur
        ini_set('session.gc_maxlifetime', (string) $dureeSecondes);

        session_start();

        self::verifierInactivite($dureeSecondes);
    }

    /**
     * Détruit la session si l'utilisateur est resté inactif trop longtemps,
     * puis met à jour l'horodatage d'activité.
     */
    private static function verifierInactivite(int $dureeSecondes): void
    {
        $maintenant = time();
        $derniere = $_SESSION[self::CLE_ACTIVITE] ?? null;

        if ($derniere !== null && ($maintenant - (int) $derniere) > $dureeSecondes) {
            self::detruire();
            session_start();           // nouvelle session, vide
            self::$expiree = true;     // la page de connexion pourra le dire
        }

        $_SESSION[self::CLE_ACTIVITE] = $maintenant;
    }

    public static function aExpire(): bool
    {
        return self::$expiree;
    }

    /** Détecte si la page est servie en HTTPS, derrière un proxy ou non. */
    private static function connexionSecurisee(): bool
    {
        if ((bool) Configuration::obtenir('session.cookie_securise', false)) {
            return true;
        }

        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }

        return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    // -----------------------------------------------------------------
    // Lecture et écriture
    // -----------------------------------------------------------------

    public static function definir(string $cle, mixed $valeur): void
    {
        self::demarrer();
        $_SESSION[$cle] = $valeur;
    }

    public static function obtenir(string $cle, mixed $defaut = null): mixed
    {
        self::demarrer();
        return $_SESSION[$cle] ?? $defaut;
    }

    public static function existe(string $cle): bool
    {
        self::demarrer();
        return isset($_SESSION[$cle]);
    }

    public static function supprimer(string $cle): void
    {
        self::demarrer();
        unset($_SESSION[$cle]);
    }

    /**
     * Régénère l'identifiant de session en conservant son contenu.
     * À appeler juste après une connexion réussie et après un changement
     * de mot de passe, pour éviter la fixation de session.
     */
    public static function regenerer(): void
    {
        self::demarrer();
        session_regenerate_id(true);
    }

    /** Vide et détruit complètement la session, cookie compris. */
    public static function detruire(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $parametres = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $parametres['path'],
                    'domain'   => $parametres['domain'],
                    'secure'   => $parametres['secure'],
                    'httponly' => $parametres['httponly'],
                    'samesite' => $parametres['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
    }

    // -----------------------------------------------------------------
    // Jeton CSRF — utilisé par les formulaires à partir de l'étape 11
    // -----------------------------------------------------------------

    /** Retourne le jeton CSRF de la session, en le créant au besoin. */
    public static function jetonCsrf(): string
    {
        self::demarrer();

        if (empty($_SESSION[self::CLE_JETON_CSRF])) {
            $_SESSION[self::CLE_JETON_CSRF] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CLE_JETON_CSRF];
    }

    /**
     * Vérifie un jeton reçu d'un formulaire.
     * hash_equals compare en temps constant, ce qui évite de divulguer le
     * jeton par la mesure du temps de réponse.
     */
    public static function jetonCsrfValide(?string $jetonRecu): bool
    {
        self::demarrer();

        $attendu = $_SESSION[self::CLE_JETON_CSRF] ?? '';

        if ($attendu === '' || $jetonRecu === null || $jetonRecu === '') {
            return false;
        }

        return hash_equals($attendu, $jetonRecu);
    }
}
