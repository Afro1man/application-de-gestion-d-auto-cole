<?php
/**
 * Gabarit — partie haute (en-tête, menu latéral, barre supérieure)
 *
 * Inclus par Controleur::rendre() avant la vue. Les variables disponibles
 * ici sont $titre, $sous_titre et $messages, préparées par le contrôleur.
 *
 * Mise en forme : Bootstrap 5 servi localement (public/vendor/bootstrap)
 * complété par public/css/style.css, qui applique l'habillage du projet.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var string $titre */
/** @var string $sous_titre */
/** @var array<int, array{type: string, texte: string}> $messages */

/** Entrées du menu latéral : [adresse, libellé, icône, correspondance par préfixe]. */
$entreesDuMenu = [
    ['/',                'Accueil',             'maison', false],
    ['/categories',      'Catégories de permis', 'carte',  true],
    ['/etat-du-systeme', 'État du système',      'pouls',  false],
];

/** Modules prévus par la fiche projet, pas encore réalisés. */
$modulesAVenir = [
    ['Candidats',  'personnes',  'étape 7'],
    ['Moniteurs',  'personnes',  'étape 7'],
    ['Véhicules',  'voiture',    'étape 7'],
    ['Calendrier', 'calendrier', 'étape 9'],
    ['Paiements',  'argent',     'étape 7'],
    ['Examens',    'diplome',    'étape 7'],
];

/** Classe Bootstrap et icône associées à chaque type de message. */
$apparenceDesMessages = [
    'succes'        => ['alert-success', 'validation'],
    'erreur'        => ['alert-danger',  'alerte'],
    'avertissement' => ['alert-warning', 'alerte'],
    'information'   => ['alert-info',    'information'],
];
?>
<!doctype html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Application de gestion d'une auto-école : candidats, séances de code et de conduite, paiements, examens et résultats.">
    <title><?= proteger($titre) ?> · Auto-école G11</title>

    <script>
        // Applique le thème choisi avant le premier affichage : évite que la
        // page apparaisse en clair une fraction de seconde avant de passer
        // en sombre. Exécuté volontairement ici, dans l'en-tête.
        (function () {
            try {
                var theme = localStorage.getItem('ae-theme');
                if (!theme) {
                    theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (e) {
                // Stockage local indisponible : on reste sur le thème clair.
            }
        })();
    </script>

    <link rel="stylesheet" href="<?= url('/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url('/css/style.css') ?>">
</head>
<body>

<a class="ae-saut-contenu" href="#contenu">Aller directement au contenu</a>

<div class="ae-cadre">

    <!-- ------------------------------------------------------------ -->
    <!-- Menu latéral : fixe sur grand écran, tiroir sur téléphone     -->
    <!-- ------------------------------------------------------------ -->
    <aside class="ae-menu offcanvas-lg offcanvas-start" tabindex="-1" id="menuLateral"
           aria-labelledby="titreDuMenu">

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
                        <?php $actif = cheminActif($adresse, $parPrefixe); ?>
                        <li>
                            <a class="ae-lien <?= $actif ?>" href="<?= url($adresse) ?>"
                               <?= $actif !== '' ? 'aria-current="page"' : '' ?>>
                                <?= icone($symbole, 18) ?>
                                <span><?= proteger($libelle) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p class="ae-navigation-titre">Modules à venir</p>
                <ul class="ae-navigation-liste">
                    <?php foreach ($modulesAVenir as [$libelle, $symbole, $etape]): ?>
                        <li>
                            <span class="ae-lien ae-lien-inactif" aria-disabled="true">
                                <?= icone($symbole, 18) ?>
                                <span><?= proteger($libelle) ?></span>
                                <span class="ae-etiquette"><?= proteger($etape) ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="ae-menu-pied">
                <p class="mb-1 fw-semibold">Étape 5 réalisée</p>
                <p class="mb-0">Routeur MVC, contrôleur et modèle de base, gabarit responsive.</p>
            </div>
        </div>
    </aside>

    <!-- ------------------------------------------------------------ -->
    <!-- Colonne de droite : barre supérieure, contenu, pied de page   -->
    <!-- ------------------------------------------------------------ -->
    <div class="ae-colonne">

        <header class="ae-barre">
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

            <button class="ae-bouton-icone ms-auto" type="button" id="boutonTheme"
                    aria-label="Changer de thème clair ou sombre" title="Changer de thème">
                <span class="ae-icone-clair"><?= icone('soleil', 18) ?></span>
                <span class="ae-icone-sombre"><?= icone('lune', 18) ?></span>
            </button>
        </header>

        <main class="ae-contenu" id="contenu">

            <?php if ($messages !== []): ?>
                <div class="ae-messages">
                    <?php foreach ($messages as $message): ?>
                        <?php
                        [$classe, $symbole] = $apparenceDesMessages[$message['type']]
                            ?? ['alert-secondary', 'information'];
                        ?>
                        <div class="alert <?= $classe ?> ae-alerte alert-dismissible fade show" role="alert">
                            <?= icone($symbole, 18) ?>
                            <span><?= proteger($message['texte']) ?></span>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Fermer le message"></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="ae-entete-page">
                <h1 class="ae-titre"><?= proteger($titre) ?></h1>
                <?php if (($sous_titre ?? '') !== ''): ?>
                    <p class="ae-sous-titre"><?= proteger($sous_titre) ?></p>
                <?php endif; ?>
            </div>
