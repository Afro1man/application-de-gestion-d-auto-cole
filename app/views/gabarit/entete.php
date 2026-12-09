<?php
/**
 * Gabarit complet — partie haute (menu latéral et barre supérieure)
 *
 * Inclus par Controleur::rendre() avant la vue. Les variables disponibles
 * ici sont $titre, $sous_titre et $messages, préparées par le contrôleur.
 *
 * =====================================================================
 * STRUCTURE DE LA PAGE
 * =====================================================================
 *
 *   .ae-cadre                     conteneur en display:flex
 *   ├── aside.ae-menu             menu latéral (colonne de gauche)
 *   └── .ae-colonne               colonne de droite, en flex vertical
 *       ├── header.ae-barre       barre supérieure collante
 *       ├── main.ae-contenu       la vue s'insère ici
 *       └── footer.ae-pied        pied de page (dans pied.php)
 *
 * =====================================================================
 * BOOTSTRAP : CE QUE NOUS LUI EMPRUNTONS ICI
 * =====================================================================
 *
 * .offcanvas-lg .offcanvas-start
 *      Le « tiroir » de Bootstrap, en version responsive. Le suffixe -lg
 *      signifie : comporte-toi comme un tiroir coulissant TANT QUE
 *      l'écran est plus étroit que le point de rupture « lg » (992 px),
 *      et redeviens un bloc normal dans le flux au-delà. C'est ce seul
 *      mot qui nous donne un menu fixe sur ordinateur et un menu
 *      escamotable sur téléphone, sans écrire une ligne de JavaScript.
 *      .offcanvas-start le fait coulisser depuis le bord gauche
 *      (« start » = début de la ligne, donc la gauche dans une langue
 *      qui s'écrit de gauche à droite).
 *
 * .offcanvas-header / .offcanvas-body / .offcanvas-title
 *      Les trois zones du tiroir. L'en-tête ne sert que sur téléphone :
 *      il porte le titre et la croix de fermeture.
 *
 * data-bs-toggle="offcanvas" / data-bs-target="#menuLateral"
 *      Attributs lus par le JavaScript de Bootstrap : ils relient le
 *      bouton « hamburger » au tiroir à ouvrir. Aucun code de notre part.
 *
 * data-bs-dismiss="offcanvas"
 *      Le même mécanisme, pour fermer.
 *
 * .d-lg-none / .d-none .d-sm-block
 *      Classes d'affichage responsive. .d-lg-none veut dire
 *      display:none à partir de 992 px : le bouton hamburger et
 *      l'en-tête du tiroir disparaissent sur ordinateur, où le menu est
 *      déjà visible en permanence.
 *
 * .ms-auto
 *      margin-left:auto. Dans un conteneur flex, cette marge
 *      automatique pousse l'élément et tout ce qui le suit vers la
 *      droite. C'est ainsi que le bloc utilisateur se retrouve à
 *      l'extrémité de la barre supérieure.
 *
 * .btn-close
 *      La croix de fermeture dessinée par Bootstrap.
 *
 * .visually-hidden
 *      Masque un texte à l'écran sans le retirer de la page : les
 *      lecteurs d'écran le lisent toujours. Indispensable pour nommer un
 *      bouton qui n'affiche qu'une icône.
 *
 * Tout ce qui commence par .ae- est à nous : voir public/css/style.css.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var string $titre */
/** @var array<int, array{type: string, texte: string}> $messages */

$role = Authentification::role();

/**
 * Entrées du menu réalisées, dans l'ordre d'affichage.
 * [adresse, libellé, icône, correspondance par préfixe, rôles autorisés]
 *
 * La liste des rôles répète celle de routes/web.php, mais pour une autre
 * raison : les routes décident de ce qui est AUTORISÉ, le menu de ce qui
 * est PROPOSÉ. Une page absente du menu reste protégée par le routeur ;
 * masquer un lien n'a jamais été une sécurité.
 */
$entreesDuMenu = [
    ['/', 'Accueil', 'maison', false,
        ['gerant', 'secretaire', 'moniteur', 'candidat']],
    ['/candidats', 'Candidats', 'personnes', true,
        ['gerant', 'secretaire', 'moniteur']],
    ['/categories', 'Catégories de permis', 'carte', true,
        ['gerant', 'secretaire', 'moniteur']],
    ['/etat-du-systeme', 'État du système', 'pouls', false,
        ['gerant']],
];

/**
 * Modules prévus par la fiche projet, pas encore réalisés. Ils figurent
 * dans le menu, grisés, avec l'étape où ils arriveront : la progression
 * du projet reste lisible pendant la démonstration.
 * [libellé, icône, étape, rôles concernés]
 */
$modulesAVenir = [
    ['Moniteurs',      'personnes',  'étape 7', ['gerant']],
    ['Véhicules',      'voiture',    'étape 7', ['gerant', 'secretaire']],
    ['Mes candidats',  'personnes',  'étape 10', ['moniteur']],
    ['Présences',      'validation', 'étape 7', ['moniteur']],
    ['Mon planning',   'calendrier', 'étape 9', ['moniteur', 'candidat']],
    ['Calendrier',     'calendrier', 'étape 9', ['gerant', 'secretaire']],
    ['Paiements',      'argent',     'étape 7', ['gerant', 'secretaire']],
    ['Mes paiements',  'argent',     'étape 7', ['candidat']],
    ['Ma progression', 'pouls',      'étape 7', ['candidat']],
    ['Examens',        'diplome',    'étape 7', ['gerant', 'secretaire']],
    ['Mes résultats',  'diplome',    'étape 7', ['candidat']],
];

/**
 * Ne garde que les entrées correspondant au rôle de l'utilisateur.
 * La position des rôles diffère entre les deux tableaux, d'où le
 * paramètre $position.
 *
 * @param array<int, array<int, mixed>> $entrees
 * @return array<int, array<int, mixed>>
 */
$filtrerParRole = static function (array $entrees, int $position) use ($role): array {
    return array_values(array_filter(
        $entrees,
        static fn (array $entree): bool => $role !== null
            && in_array($role, $entree[$position], true)
    ));
};

$entreesDuMenu = $filtrerParRole($entreesDuMenu, 4);
$modulesAVenir = $filtrerParRole($modulesAVenir, 3);
?>
<!doctype html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <?php /* Sans cette balise, le téléphone simulerait un écran large puis
             dézoomerait : tout le responsive de Bootstrap serait inopérant. */ ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Application de gestion d'une auto-école : candidats, séances de code et de conduite, paiements, examens et résultats.">
    <title><?= proteger($titre) ?> · Auto-école G11</title>

    <script>
        // Thème appliqué AVANT le premier affichage. Ce script est
        // volontairement placé dans l'en-tête et exécuté immédiatement :
        // s'il était chargé en bas de page avec le reste du JavaScript,
        // la page apparaîtrait en clair une fraction de seconde avant de
        // basculer en sombre, ce qui donne un clignotement désagréable.
        (function () {
            try {
                var theme = localStorage.getItem('ae-theme');
                if (!theme) {
                    // Première visite : on suit le réglage du système
                    // d'exploitation de l'utilisateur.
                    theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (e) {
                // Stockage local indisponible (navigation privée) :
                // on reste simplement sur le thème clair.
            }
        })();
    </script>

    <?php /* Bootstrap est servi depuis le projet et non depuis un CDN :
             l'application garde exactement la même apparence sans
             connexion internet. Le dossier rendu doit s'installer et
             tourner tel quel, sans aucun téléchargement préalable. */ ?>
    <link rel="stylesheet" href="<?= url('/vendor/bootstrap/bootstrap.min.css') ?>">
    <?php /* Notre feuille de style vient APRÈS celle de Bootstrap : à
             priorité égale, la dernière règle lue l'emporte, nos
             personnalisations peuvent donc redéfinir les siennes. */ ?>
    <link rel="stylesheet" href="<?= url('/css/style.css') ?>">
</head>
<body>

<?php /* Premier élément focalisable de la page : un utilisateur au clavier
         peut sauter le menu et aller droit au contenu. Le lien reste
         invisible tant qu'il n'a pas le focus (voir .ae-saut-contenu). */ ?>
<a class="ae-saut-contenu" href="#contenu">Aller directement au contenu</a>

<div class="ae-cadre">

    <!-- ============================================================= -->
    <!-- MENU LATÉRAL                                                  -->
    <!-- Fixe à partir de 992 px, tiroir coulissant en dessous.        -->
    <!-- ============================================================= -->
    <aside class="ae-menu offcanvas-lg offcanvas-start" tabindex="-1" id="menuLateral"
           aria-labelledby="titreDuMenu">

        <!-- En-tête visible uniquement en mode tiroir (téléphone) -->
        <div class="offcanvas-header d-lg-none">
            <span class="offcanvas-title fw-semibold" id="titreDuMenu">Navigation</span>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                    data-bs-target="#menuLateral" aria-label="Fermer le menu"></button>
        </div>

        <div class="offcanvas-body ae-menu-corps">

            <a class="ae-marque" href="<?= url('/') ?>">
                <span class="ae-marque-sigle" aria-hidden="true">AE</span>
                <span class="ae-marque-texte">
                    <span class="ae-marque-nom">Auto-école</span>
                    <span class="ae-marque-detail">Groupe n° 11</span>
                </span>
            </a>

            <nav class="ae-navigation" aria-label="Menu principal">
                <p class="ae-navigation-titre">Application</p>
                <ul class="ae-navigation-liste">
                    <?php foreach ($entreesDuMenu as [$adresse, $libelle, $symbole, $parPrefixe]): ?>
                        <?php
                        // cheminActif() renvoie « active » si le lien
                        // correspond à la page affichée.
                        $actif = cheminActif($adresse, $parPrefixe);
                        ?>
                        <li>
                            <a class="ae-lien <?= $actif ?>" href="<?= url($adresse) ?>"
                               <?php /* aria-current="page" : norme d'accessibilité
                                        qui annonce « vous êtes ici ». La couleur
                                        seule ne suffirait pas. */ ?>
                               <?= $actif !== '' ? 'aria-current="page"' : '' ?>>
                                <?= icone($symbole, 18) ?>
                                <span><?= proteger($libelle) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($modulesAVenir !== []): ?>
                    <p class="ae-navigation-titre">Modules à venir</p>
                    <ul class="ae-navigation-liste">
                        <?php foreach ($modulesAVenir as [$libelle, $symbole, $etape]): ?>
                            <li>
                                <?php /* <span> et non <a> : il n'y a pas encore de
                                         page à ouvrir. aria-disabled prévient les
                                         lecteurs d'écran que l'entrée est inactive. */ ?>
                                <span class="ae-lien ae-lien-inactif" aria-disabled="true">
                                    <?= icone($symbole, 18) ?>
                                    <span><?= proteger($libelle) ?></span>
                                    <span class="ae-etiquette"><?= proteger($etape) ?></span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </nav>

            <div class="ae-menu-pied">
                <p class="mb-1 fw-semibold">Étape 7 en cours</p>
                <p class="mb-0">Candidats et catégories en saisie complète.</p>
            </div>
        </div>
    </aside>

    <!-- ============================================================= -->
    <!-- COLONNE DE DROITE                                             -->
    <!-- ============================================================= -->
    <div class="ae-colonne">

        <header class="ae-barre">
            <?php /* Bouton hamburger : affiché seulement sous 992 px
                     (.d-lg-none), là où le menu est replié. */ ?>
            <button class="ae-bouton-icone d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#menuLateral"
                    aria-controls="menuLateral" aria-label="Ouvrir le menu">
                <?= icone('menu', 20) ?>
            </button>

            <div class="ae-barre-titre">
                <span class="ae-barre-nom">Gestion d'auto-école</span>
                <span class="ae-barre-separateur" aria-hidden="true">/</span>
                <span class="ae-barre-page"><?= proteger($titre) ?></span>
            </div>

            <?php /* .ms-auto : marge gauche automatique, qui repousse tout
                     ce bloc à l'extrémité droite de la barre. */ ?>
            <div class="ae-barre-actions ms-auto">

                <button class="ae-bouton-icone" type="button" id="boutonTheme"
                        aria-label="Changer de thème clair ou sombre" title="Changer de thème">
                    <span class="ae-icone-clair"><?= icone('soleil', 18) ?></span>
                    <span class="ae-icone-sombre"><?= icone('lune', 18) ?></span>
                </button>

                <?php if (Authentification::estConnecte()): ?>
                    <div class="ae-utilisateur">
                        <span class="ae-utilisateur-pastille" aria-hidden="true">
                            <?= proteger(Authentification::initiales()) ?>
                        </span>
                        <?php /* Masqué sous 576 px : sur un téléphone, seule
                                 la pastille d'initiales reste affichée. */ ?>
                        <span class="ae-utilisateur-texte d-none d-sm-flex">
                            <span class="ae-utilisateur-nom">
                                <?= proteger(Authentification::nomAffiche()) ?>
                            </span>
                            <span class="ae-utilisateur-role">
                                <?= proteger(Authentification::libelleDuRole()) ?>
                            </span>
                        </span>
                    </div>

                    <?php /* Déconnexion par formulaire POST et non par lien :
                             un lien en GET pourrait être déclenché à distance
                             (image dans un courriel) et déconnecterait
                             l'utilisateur à son insu. Le jeton CSRF ferme la
                             même porte pour le POST. */ ?>
                    <form method="post" action="<?= url('/deconnexion') ?>" class="m-0">
                        <?= champCsrf() ?>
                        <button class="ae-bouton-icone" type="submit"
                                aria-label="Se déconnecter" title="Se déconnecter">
                            <?= icone('sortie', 18) ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </header>

        <main class="ae-contenu" id="contenu">

            <?php require RACINE . '/app/views/gabarit/messages.php'; ?>

            <div class="ae-entete-page">
                <h1 class="ae-titre"><?= proteger($titre) ?></h1>
                <?php if (($sous_titre ?? '') !== ''): ?>
                    <p class="ae-sous-titre"><?= proteger($sous_titre) ?></p>
                <?php endif; ?>
            </div>
