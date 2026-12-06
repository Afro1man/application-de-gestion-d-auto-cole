<?php
/**
 * Vue — accueil d'un candidat
 *
 * Affichée à la place de l'accueil de gestion lorsque la personne
 * connectée a le rôle « candidat ». Elle ne montre aucun chiffre global
 * de l'auto-école : un candidat ne voit que ce qui le concerne.
 *
 * Le contenu de son espace — planning, paiements, progression,
 * résultats — sera rempli aux étapes 7 et 9, puis réuni dans un tableau
 * de bord à l'étape 10. Cette page annonce donc ce qui arrive, plutôt que
 * d'afficher une page vide.
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP UTILISÉES ICI
 * ---------------------------------------------------------------------
 *   .row .g-3      « row » ouvre une ligne de la grille à 12 colonnes de
 *                  Bootstrap ; « g-3 » (gutter) pose l'espacement entre
 *                  les colonnes, ici 1 rem. L'espacement est réalisé par
 *                  des marges négatives sur la ligne et des marges
 *                  intérieures sur les colonnes : les cartes des bords
 *                  restent donc alignées sur le reste de la page.
 *   .col-md-6      sur écran moyen (≥ 768 px) la colonne occupe 6 douzièmes,
 *                  soit la moitié de la largeur ; en dessous, elle prend
 *                  toute la largeur et les cartes s'empilent. C'est tout
 *                  le responsive de cette page, en une seule classe.
 *   .mb-0 / .mb-2  marge basse (margin-bottom) de 0 et de 0,5 rem.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/**
 * Les quatre espaces promis au candidat par la fiche projet.
 * [titre, icône, description, étape de réalisation]
 */
$espaces = [
    ['Mon planning', 'calendrier',
        'Les séances de code et de conduite auxquelles vous êtes inscrit, '
        . 'présentées dans un calendrier.', 'étape 9'],
    ['Mes paiements', 'argent',
        'Le détail de vos versements, le montant déjà réglé et ce qu\'il '
        . 'reste à payer.', 'étape 7'],
    ['Ma progression', 'pouls',
        'Les compétences évaluées par votre moniteur après chaque séance '
        . 'de conduite.', 'étape 7'],
    ['Mes résultats', 'diplome',
        'Vos résultats aux examens du code et de la conduite, avec la note '
        . 'obtenue.', 'étape 7'],
];
?>

<div class="ae-carte mb-3">
    <h2 class="ae-carte-titre"><?= icone('validation', 18) ?>Vous êtes connecté</h2>
    <p class="mb-0" style="color: var(--ae-texte-moyen);">
        Votre compte vous donne accès à votre dossier de formation. Les
        informations de gestion de l'auto-école — candidats, moniteurs,
        véhicules, encaissements — ne vous sont pas accessibles : chaque rôle
        ne voit que ce qui le concerne.
    </p>
</div>

<h2 class="h6 text-uppercase mb-3" style="color: var(--ae-texte-doux); letter-spacing: .05em;">
    Votre espace
</h2>

<!-- Grille Bootstrap : deux cartes par ligne à partir de 768 px -->
<div class="row g-3">
    <?php foreach ($espaces as [$titreEspace, $symbole, $description, $etape]): ?>
        <div class="col-md-6">
            <div class="ae-carte">
                <h3 class="ae-carte-titre">
                    <?= icone($symbole, 18) ?><?= proteger($titreEspace) ?>
                </h3>
                <p class="mb-2" style="color: var(--ae-texte-moyen);">
                    <?= proteger($description) ?>
                </p>
                <span class="ae-pastille"><?= proteger('Disponible à l\'' . $etape) ?></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>
