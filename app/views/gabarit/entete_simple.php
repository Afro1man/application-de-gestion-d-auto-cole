<?php
/**
 * Gabarit allégé — partie haute
 *
 * Utilisé par la page de connexion : pas de menu latéral ni de barre
 * supérieure, puisque l'utilisateur n'est pas encore identifié et
 * n'aurait accès à aucun de leurs liens. Le contenu est simplement
 * centré dans la page.
 *
 * Variables disponibles : $titre, $sous_titre, $messages.
 *
 * ---------------------------------------------------------------------
 * CE QUE FAIT CHAQUE ÉLÉMENT DE L'EN-TÊTE HTML
 * ---------------------------------------------------------------------
 *   <meta charset="utf-8">     indispensable : sans lui, « Auto-école »
 *                              s'afficherait « Auto-Ã©cole ».
 *   <meta name="viewport">     dit au téléphone d'utiliser la largeur
 *                              réelle de son écran au lieu de simuler un
 *                              écran d'ordinateur puis de dézoomer.
 *                              Sans cette ligne, tout le responsive de
 *                              Bootstrap resterait sans effet.
 *   data-bs-theme              attribut de Bootstrap 5.3 : il vaut
 *                              « light » ou « dark » et commande le jeu
 *                              de couleurs de toute la page.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var string $titre */
/** @var array<int, array{type: string, texte: string}> $messages */
?>
<!doctype html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Connexion à l'application de gestion de l'auto-école du groupe 11.">
    <title><?= proteger($titre) ?> · Auto-école G11</title>

    <script>
        // Thème appliqué avant le premier affichage, pour éviter que la
        // page n'apparaisse en clair une fraction de seconde avant de
        // passer en sombre (effet de clignotement).
        (function () {
            try {
                var theme = localStorage.getItem('ae-theme');
                if (!theme) {
                    theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (e) {
                // Stockage local refusé : on reste sur le thème clair.
            }
        })();
    </script>

    <link rel="stylesheet" href="<?= url('/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url('/css/style.css') ?>">
</head>
<body class="ae-page-simple">

<main class="ae-conteneur-simple">
    <?php require RACINE . '/app/views/gabarit/messages.php'; ?>
