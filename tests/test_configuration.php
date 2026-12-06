<?php
/**
 * Tests de l etape 4 : configuration, connexion PDO, sessions securisees.
 * A lancer en ligne de commande depuis la racine du projet.
 */

// La session doit pouvoir demarrer sans qu aucun octet ne soit parti : on
// met tout l affichage en tampon, comme le fera public/index.php.
ob_start();

$racine = dirname(__DIR__);

require_once $racine . '/config/configuration.php';
require_once $racine . '/config/database.php';
require_once $racine . '/config/session.php';

$reussis = 0;
$echoues = 0;

function verifier(string $libelle, bool $condition, string $detail = ''): void
{
    global $reussis, $echoues;
    if ($condition) {
        $reussis++;
        echo "  [OK]    $libelle";
    } else {
        $echoues++;
        echo "  [ECHEC] $libelle";
    }
    if ($detail !== '') {
        echo "  -> $detail";
    }
    echo "\n";
}

echo "=== A. Classe Configuration ===\n";
verifier('nom de la base lu', Configuration::obtenir('base_de_donnees.nom') === 'auto_ecole_g11',
    Configuration::obtenir('base_de_donnees.nom'));
verifier('cle pointee a deux niveaux', Configuration::obtenir('session.duree_minutes') === 120,
    (string) Configuration::obtenir('session.duree_minutes'));
verifier('valeur par defaut si cle absente', Configuration::obtenir('cle.inexistante', 'defaut') === 'defaut');
verifier('environnement de developpement detecte', Configuration::enDeveloppement() === true);

try {
    Configuration::obtenirObligatoire('base_de_donnees.cle_absente');
    verifier('obtenirObligatoire leve une exception', false);
} catch (RuntimeException $e) {
    verifier('obtenirObligatoire leve une exception', true, $e->getMessage());
}

echo "\n=== B. Connexion PDO ===\n";
$pdo = BaseDeDonnees::connexion();
verifier('connexion obtenue', $pdo instanceof PDO);
verifier('singleton : deux appels, un seul objet', BaseDeDonnees::connexion() === $pdo);
verifier('erreurs en exceptions',
    $pdo->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION);
verifier('requetes preparees non emulees',
    $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) === false ||
    $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES) === 0);

$version = $pdo->query('SELECT VERSION() AS v')->fetch()['v'];
verifier('serveur MariaDB', str_contains($version, 'MariaDB'), $version);

$jeu = $pdo->query("SELECT @@character_set_connection AS c, @@collation_connection AS l")->fetch();
verifier('connexion en utf8mb4', $jeu['c'] === 'utf8mb4', $jeu['c'] . ' / ' . $jeu['l']);

$mode = $pdo->query('SELECT @@session.sql_mode AS m')->fetch()['m'];
verifier('mode strict actif', str_contains($mode, 'STRICT_TRANS_TABLES'), $mode);

echo "\n=== C. Requete preparee et typage ===\n";
$requete = $pdo->prepare(
    'SELECT c.id, c.nom, c.prenom, c.frais_formation, cp.code
       FROM Candidat c JOIN CategoriePermis cp ON cp.id = c.id_categorie
      WHERE c.id = :id'
);
$requete->execute([':id' => 1]);
$candidat = $requete->fetch();

verifier('resultat en tableau associatif', isset($candidat['nom']) && !isset($candidat[0]));
verifier('accents correctement lus', $candidat['prenom'] === 'Mariama', $candidat['prenom'] . ' ' . $candidat['nom']);
verifier('id renvoye comme entier', is_int($candidat['id']), get_debug_type($candidat['id']));
// Attendu : un DECIMAL arrive en chaine de caracteres, meme avec
// STRINGIFY_FETCHES a false. Le pilote MariaDB procede ainsi pour ne perdre
// aucune precision, un float PHP ne pouvant pas representer exactement un
// decimal. C est le comportement souhaitable pour des montants.
verifier('montant DECIMAL renvoye en chaine, sans perte de precision',
    is_string($candidat['frais_formation']) && $candidat['frais_formation'] === '150000.00',
    get_debug_type($candidat['frais_formation']) . ' = ' . $candidat['frais_formation']);

// Accents dans une valeur de la table Configuration
$nom = $pdo->query("SELECT valeur FROM Configuration WHERE cle = 'nom_auto_ecole'")->fetch()['valeur'];
verifier('accents lus depuis Configuration', $nom === 'Auto-école du Groupe 11', $nom);

echo "\n=== D. Mode strict : pas de troncature silencieuse ===\n";
$pdo->beginTransaction();
try {
    $trop_long = str_repeat('A', 60); // la colonne nom fait VARCHAR(50)
    $insertion = $pdo->prepare(
        'INSERT INTO Candidat (nom, prenom, date_naissance, sexe, telephone,
                               id_categorie, date_inscription, frais_formation)
         VALUES (:nom, :prenom, :naissance, :sexe, :tel, :cat, :inscription, :frais)'
    );
    $insertion->execute([
        ':nom' => $trop_long, ':prenom' => 'Test', ':naissance' => '2000-01-01',
        ':sexe' => 'M', ':tel' => '90000000', ':cat' => 2,
        ':inscription' => '2026-01-01', ':frais' => 150000,
    ]);
    verifier('une valeur trop longue est refusee', false, 'elle a ete acceptee, donc tronquee');
} catch (PDOException $e) {
    verifier('une valeur trop longue est refusee', true,
        'code ' . ($e->errorInfo[1] ?? '?') . ' : ' . ($e->errorInfo[2] ?? ''));
}
$pdo->rollBack();

$apres = (int) $pdo->query('SELECT COUNT(*) AS n FROM Candidat')->fetch()['n'];
verifier('base inchangee apres annulation', $apres === 24, "$apres candidats");

echo "\n=== E. Sessions securisees ===\n";
Session::demarrer();
verifier('session active', session_status() === PHP_SESSION_ACTIVE);
verifier('nom du cookie propre au projet', session_name() === 'AUTOECOLE_G11', session_name());

$p = session_get_cookie_params();
verifier('cookie httponly', $p['httponly'] === true);
verifier('cookie samesite = Lax', ($p['samesite'] ?? '') === 'Lax', (string) ($p['samesite'] ?? 'absent'));
verifier('cookie secure desactive en local', $p['secure'] === false);
verifier('cookies uniquement, pas d identifiant dans l URL',
    ini_get('session.use_only_cookies') === '1');
verifier('mode strict de session actif', ini_get('session.use_strict_mode') === '1');

Session::definir('essai', 'valeur-test');
verifier('ecriture puis lecture', Session::obtenir('essai') === 'valeur-test');
verifier('existe() repond juste', Session::existe('essai') === true);
Session::supprimer('essai');
verifier('suppression effective', Session::obtenir('essai', 'absent') === 'absent');

echo "\n=== F. Jeton CSRF ===\n";
$jeton = Session::jetonCsrf();
verifier('jeton genere', strlen($jeton) === 64, strlen($jeton) . ' caracteres hexadecimaux');
verifier('jeton stable dans la session', Session::jetonCsrf() === $jeton);
verifier('bon jeton accepte', Session::jetonCsrfValide($jeton) === true);
verifier('mauvais jeton refuse', Session::jetonCsrfValide('00000000') === false);
verifier('jeton vide refuse', Session::jetonCsrfValide('') === false);
verifier('jeton nul refuse', Session::jetonCsrfValide(null) === false);

$avant = session_id();
Session::regenerer();
verifier('identifiant de session regenere', session_id() !== $avant,
    substr($avant, 0, 8) . '... -> ' . substr(session_id(), 0, 8) . '...');
verifier('contenu conserve apres regeneration', Session::jetonCsrf() === $jeton);

echo "\n=== G. Journalisation ===\n";
$dossier = $racine . '/storage/logs';
verifier('dossier des journaux present', is_dir($dossier));
verifier('dossier des journaux accessible en ecriture', is_writable($dossier));

echo "\n";
echo "==================================================\n";
printf("  %d tests reussis, %d echoues\n", $reussis, $echoues);
echo "==================================================\n";

exit($echoues === 0 ? 0 : 1);

