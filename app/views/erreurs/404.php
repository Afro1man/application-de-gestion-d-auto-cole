<?php
/**
 * Vue — erreur 404 (page introuvable)
 *
 * Variables fournies par ErreurControleur::pageIntrouvable() :
 *   $chemin     l'adresse demandée
 *   $precision  explication complémentaire éventuelle
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var string $chemin */
/** @var string $precision */
?>

<div class="ae-carte" style="max-width: 640px;">
    <h2 class="ae-carte-titre"><?= icone('boussole', 18) ?>Cette page n'existe pas</h2>

    <p style="color: var(--ae-texte-moyen);">
        <?php if ($precision !== ''): ?>
            <?= proteger($precision) ?>
        <?php else: ?>
            L'adresse demandée ne correspond à aucune page de l'application.
        <?php endif; ?>
    </p>

    <?php if ($chemin !== ''): ?>
        <p class="mb-3">
            Adresse demandée :
            <code><?= proteger($chemin) ?></code>
        </p>
    <?php endif; ?>

    <p class="mb-0" style="color: var(--ae-texte-moyen);">
        Vérifiez l'adresse saisie, ou revenez à l'accueil pour reprendre la
        navigation par le menu.
    </p>

    <hr class="my-3" style="border-color: var(--ae-trait);">

    <a class="btn btn-primary" href="<?= url('/') ?>">Retour à l'accueil</a>
</div>
