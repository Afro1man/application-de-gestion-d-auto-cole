<?php
/**
 * Fragment de vue — barre de pagination
 *
 * Inclus par toutes les listes paginées :
 *   <?php $pagination = $candidats; require RACINE . '/app/views/gabarit/pagination.php'; ?>
 *
 * Variable attendue :
 *   $pagination  tableau renvoyé par Modele::paginer() :
 *                lignes, page, pages, total, par_page, premier, dernier
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP UTILISÉES ICI
 * ---------------------------------------------------------------------
 * C'est l'un des rares endroits où nous reprenons un composant Bootstrap
 * tel quel, parce qu'il apporte autre chose que de l'apparence : la
 * structure <nav><ul class="pagination"> est celle que les lecteurs
 * d'écran savent annoncer comme une navigation entre pages.
 *
 *   .pagination               la liste horizontale des numéros. Bootstrap
 *                             met les <li> côte à côte et supprime les
 *                             puces.
 *   .pagination-sm            version compacte : moins haute, texte plus
 *                             petit. Choisie parce que la barre est un
 *                             élément secondaire de la page.
 *   .page-item                un maillon de la liste. Deux états :
 *                               .active   la page affichée en ce moment ;
 *                               .disabled un lien inutilisable (« Précédent »
 *                                         sur la première page).
 *   .page-link                le lien lui-même : zone cliquable, bordure,
 *                             couleur de survol.
 *   .d-flex                   display: flex, pour mettre la phrase
 *                             récapitulative et les numéros sur une même
 *                             ligne.
 *   .flex-wrap                autorise le passage à la ligne : sur un
 *                             téléphone, les numéros descendent sous la
 *                             phrase au lieu de déborder.
 *   .justify-content-between  colle la phrase à gauche, les numéros à
 *                             droite, et répartit l'espace entre les deux.
 *   .align-items-center       centre verticalement les deux blocs.
 *   .gap-2                    0,5 rem d'écart entre eux.
 *   .mt-3                     1 rem de marge au-dessus du tableau.
 *   .mb-0                     annule la marge basse que Bootstrap met
 *                             sous un <ul class="pagination">, sinon la
 *                             carte se retrouve trop haute.
 *
 * Le repeint de ces classes aux couleurs du projet (bordures fines,
 * accent orange sur la page active) se fait dans public/css/style.css,
 * section 7, en redéfinissant les variables --bs-pagination-* : aucune
 * déclaration !important n'est nécessaire.
 *
 * ---------------------------------------------------------------------
 * POURQUOI PAS TOUS LES NUMÉROS DE PAGE ?
 * ---------------------------------------------------------------------
 * Avec 2 000 candidats, la barre afficherait cent numéros. On n'en montre
 * donc qu'une fenêtre glissante de deux pages de part et d'autre de la
 * page courante, encadrée par « Précédent » et « Suivant ». Les sauts
 * sont signalés par une ellipse non cliquable.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array{page: int, pages: int, total: int, premier: int, dernier: int} $pagination */

$page  = (int) $pagination['page'];
$pages = (int) $pagination['pages'];

/**
 * Construit l'adresse d'une page en conservant les autres paramètres de
 * l'adresse courante : si la secrétaire a filtré sur « catégorie B » et
 * cherché « Hama », passer à la page 2 doit garder le filtre et la
 * recherche. On repart donc de $_GET, dont on remplace la seule clé
 * « page ».
 */
$adresseDeLaPage = static function (int $numero): string {
    $parametres = $_GET;
    $parametres['page'] = $numero;

    // http_build_query encode correctement les espaces et les accents
    // d'une recherche comme « Boubacar Maïga ».
    return url(CHEMIN_DEMANDE) . '?' . http_build_query($parametres);
};

/* Fenêtre de numéros affichés autour de la page courante. */
$premierNumero = max(1, $page - 2);
$dernierNumero = min($pages, $page + 2);
?>

<nav class="ae-pagination d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"
     aria-label="Pagination de la liste">

    <?php /* Phrase récapitulative : elle dit à la fois où l'on est et
             combien il y a d'éléments en tout. aria-live n'est pas utile
             ici, la page est rechargée à chaque changement. */ ?>
    <p class="ae-pagination-resume mb-0">
        <?php if ($pagination['total'] === 0): ?>
            Aucun élément à afficher.
        <?php else: ?>
            Éléments <strong><?= (int) $pagination['premier'] ?></strong>
            à <strong><?= (int) $pagination['dernier'] ?></strong>
            sur <strong><?= (int) $pagination['total'] ?></strong>
            — page <?= $page ?> sur <?= $pages ?>
        <?php endif; ?>
    </p>

    <?php if ($pages > 1): ?>
        <ul class="pagination pagination-sm mb-0">

            <?php /* Précédent. Sur la première page, le maillon reste
                     visible mais devient inopérant : la barre ne change
                     pas de largeur d'une page à l'autre.
                     aria-disabled et tabindex="-1" empêchent le clavier
                     d'atteindre un lien qui ne mène nulle part. */ ?>
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link"
                   href="<?= $page <= 1 ? '#' : proteger($adresseDeLaPage($page - 1)) ?>"
                   <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
                    <span aria-hidden="true">&lsaquo;</span>
                    <span class="visually-hidden">Page précédente</span>
                </a>
            </li>

            <?php if ($premierNumero > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= proteger($adresseDeLaPage(1)) ?>">1</a>
                </li>
                <?php if ($premierNumero > 2): ?>
                    <li class="page-item disabled">
                        <span class="page-link" aria-hidden="true">…</span>
                    </li>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($numero = $premierNumero; $numero <= $dernierNumero; $numero++): ?>
                <li class="page-item <?= $numero === $page ? 'active' : '' ?>">
                    <?php if ($numero === $page): ?>
                        <?php /* aria-current="page" est la manière normalisée
                                 de dire « vous êtes ici » : sans lui, un
                                 lecteur d'écran ne perçoit que la couleur. */ ?>
                        <span class="page-link" aria-current="page"><?= $numero ?></span>
                    <?php else: ?>
                        <a class="page-link" href="<?= proteger($adresseDeLaPage($numero)) ?>">
                            <?= $numero ?>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endfor; ?>

            <?php if ($dernierNumero < $pages): ?>
                <?php if ($dernierNumero < $pages - 1): ?>
                    <li class="page-item disabled">
                        <span class="page-link" aria-hidden="true">…</span>
                    </li>
                <?php endif; ?>
                <li class="page-item">
                    <a class="page-link" href="<?= proteger($adresseDeLaPage($pages)) ?>">
                        <?= $pages ?>
                    </a>
                </li>
            <?php endif; ?>

            <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                <a class="page-link"
                   href="<?= $page >= $pages ? '#' : proteger($adresseDeLaPage($page + 1)) ?>"
                   <?= $page >= $pages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
                    <span aria-hidden="true">&rsaquo;</span>
                    <span class="visually-hidden">Page suivante</span>
                </a>
            </li>
        </ul>
    <?php endif; ?>
</nav>
