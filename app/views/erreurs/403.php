<?php
/**
 * Vue — erreur 403 (accès refusé)
 *
 * Affichée lorsqu'un utilisateur connecté tente d'atteindre une page
 * réservée à un autre rôle. Le contrôle des droits sera mis en place à
 * l'étape 6 par un filtre (middleware).
 *
 * Variable fournie par ErreurControleur::accesRefuse() :
 *   $precision  explication complémentaire éventuelle
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var string $precision */
?>

<div class="ae-carte" style="max-width: 640px;">
    <h2 class="ae-carte-titre"><?= icone('alerte', 18) ?>Vous n'avez pas accès à cette page</h2>

    <p style="color: var(--ae-texte-moyen);">
        <?php if ($precision !== ''): ?>
            <?= proteger($precision) ?>
        <?php else: ?>
            Cette page est réservée à un autre rôle que le vôtre. Si vous pensez
            qu'il s'agit d'une erreur, adressez-vous au gérant de l'auto-école.
        <?php endif; ?>
    </p>

    <hr class="my-3" style="border-color: var(--ae-trait);">

    <a class="btn btn-primary" href="<?= url('/') ?>">Retour à l'accueil</a>
</div>
