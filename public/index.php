<?php

declare(strict_types=1);

/**
 * Point d'entrée unique de l'application — AUTO_ECOLE_G11
 *
 * Toutes les requêtes du navigateur arrivent ici, et nulle part ailleurs.
 * C'est le principe du « contrôleur frontal » : un seul fichier public, qui
 * met en place l'environnement (session, base de données, gestion des
 * erreurs) puis confie la requête au routeur.
 *
 * Avantage de sécurité : seul le dossier public/ est exposé au serveur web.
 * Les fichiers de app/, config/, database/ et storage/ sont rangés au-dessus
 * de la racine publique, donc impossibles à télécharger depuis le navigateur
 * — y compris config/config.php, qui contient le mot de passe de la base.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

// ---------------------------------------------------------------------
// 1. Serveur web intégré de PHP : laisser passer les fichiers existants
// ---------------------------------------------------------------------
// Lancé avec « php -S localhost:8000 -t public public/index.php », ce
// fichier joue aussi le rôle de routeur du serveur intégré. En renvoyant
// false on lui dit : « ce chemin correspond à un vrai fichier, sers-le
// toi-même ». Sans cela, les feuilles de style et les images passeraient
// par le routeur de l'application et finiraient en page 404.
if (PHP_SAPI === 'cli-server') {
    $cheminPhysique = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $fichierPhysique = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $cheminPhysique);

    if ($cheminPhysique !== '/' && is_file($fichierPhysique)) {
        return false;
    }
}

/** Chemin absolu de la racine du projet (le dossier au-dessus de public/). */
define('RACINE', dirname(__DIR__));

// ---------------------------------------------------------------------
// 2. Tampon de sortie
// ---------------------------------------------------------------------
// Rien n'est envoyé au navigateur avant la fin du traitement. Deux
// bénéfices : la session peut être démarrée avec toutes ses protections
// (voir config/session.php), et si une erreur survient au milieu d'une
// vue, on peut jeter la page à moitié écrite et afficher proprement le
// message d'erreur à la place.
ob_start();

// ---------------------------------------------------------------------
// 3. Autochargement des classes
// ---------------------------------------------------------------------
// Dès qu'une classe inconnue est utilisée, PHP appelle cette fonction :
// plus besoin d'écrire un require pour chaque contrôleur ou modèle.
spl_autoload_register(static function (string $classe): void {
    // Un nom de classe ne doit contenir que des lettres, des chiffres et
    // des soulignés : on empêche ainsi toute tentative de remonter dans
    // l'arborescence des dossiers (« ../ ») par un nom fabriqué.
    if (preg_match('/^[A-Za-z0-9_]+$/', $classe) !== 1) {
        return;
    }

    $dossiers = [
        RACINE . '/app/controllers/',
        RACINE . '/app/models/',
        RACINE . '/app/middleware/',
        RACINE . '/app/outils/',
        RACINE . '/routes/',
    ];

    foreach ($dossiers as $dossier) {
        $fichier = $dossier . $classe . '.php';

        if (is_file($fichier)) {
            require_once $fichier;
            return;
        }
    }
});

// ---------------------------------------------------------------------
// 4. Socle technique (étape 4) et fonctions d'aide
// ---------------------------------------------------------------------
require_once RACINE . '/config/configuration.php';
require_once RACINE . '/config/database.php';
require_once RACINE . '/config/session.php';
require_once RACINE . '/app/aides.php';

// ---------------------------------------------------------------------
// 5. Gestion centralisée des erreurs
// ---------------------------------------------------------------------
// Une notice ou un avertissement PHP devient une exception : une erreur ne
// peut plus passer inaperçue au milieu d'une page.
set_error_handler(static function (int $niveau, string $message, string $fichier, int $ligne): bool {
    if ((error_reporting() & $niveau) === 0) {
        return false; // niveau volontairement masqué (opérateur @)
    }

    throw new ErrorException($message, 0, $niveau, $fichier, $ligne);
});

// Toute exception non rattrapée aboutit ici : l'utilisateur voit une page
// soignée en français au lieu d'une trace technique.
set_exception_handler(static function (Throwable $erreur): void {
    journaliserErreur($erreur);

    // On jette la page partiellement écrite avant d'afficher l'erreur.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    $detaille = Configuration::enDeveloppement();
    require RACINE . '/app/views/erreurs/erreur.php';
});

// ---------------------------------------------------------------------
// 6. Session sécurisée
// ---------------------------------------------------------------------
// Première instruction qui peut écrire un en-tête HTTP : elle doit venir
// avant tout affichage, sinon le cookie perdrait ses protections
// httponly et samesite (config/session.php lève une exception dans ce cas).
Session::demarrer();

// ---------------------------------------------------------------------
// 7. Analyse de l'adresse demandée
// ---------------------------------------------------------------------
// L'application doit fonctionner aussi bien à la racine d'un domaine
// (http://localhost:8000/) que dans un sous-dossier d'Apache
// (http://localhost/AUTO_ECOLE_G11/public/). On calcule donc le préfixe à
// retirer à partir de l'emplacement réel de ce fichier.
$prefixe = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

/** Préfixe à placer devant chaque lien du site ('' à la racine). */
define('PREFIXE_URL', $prefixe === '/' ? '' : $prefixe);

$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (PREFIXE_URL !== '' && str_starts_with($chemin, PREFIXE_URL)) {
    $chemin = substr($chemin, strlen(PREFIXE_URL));
}

$chemin = '/' . trim(rawurldecode($chemin), '/');

/** Chemin demandé, nettoyé : '/', '/categories', '/categories/2'… */
define('CHEMIN_DEMANDE', $chemin);

$methodeHttp = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// ---------------------------------------------------------------------
// 8. Routage
// ---------------------------------------------------------------------
$routeur = new Routeur();
$routeur->charger(require RACINE . '/routes/web.php');
$routeur->distribuer($methodeHttp, CHEMIN_DEMANDE);
