<?php
/**
 * Vue — erreur 405 (méthode HTTP non autorisée)
 *
 * Cas typique : une adresse réservée à l'envoi d'un formulaire (POST) est
 * ouverte directement dans la barre du navigateur (GET).
 *
 * Variables fournies par ErreurControleur::methodeNonAutorisee() :
 *   $methode     la méthode employée
 *   $autorisees  les méthodes acceptées par cette adresse
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var string $methode */
/** @var array<int, string> $autorisees */
?>

<div class="ae-carte" style="max-width: 640px;">
    <h2 class="ae-carte-titre"><?= icone('alerte', 18) ?>Action non autorisée sur cette adresse</h2>

    <p style="color: var(--ae-texte-moyen);">
        Cette page existe, mais elle ne répond pas à une requête
        <code><?= proteger($methode) ?></code>.
        Elle n'accepte que :
        <strong><?= proteger(implode(', ', $autorisees)) ?></strong>.
    </p>

    <p class="mb-0" style="color: var(--ae-texte-moyen);">
        Cela arrive lorsqu'une adresse réservée à la validation d'un formulaire
        est ouverte directement dans le navigateur. Passez par le formulaire
        correspondant.
    </p>

    <hr class="my-3" style="border-color: var(--ae-trait);">

    <a class="btn btn-primary" href="<?= url('/') ?>">Retour à l'accueil</a>
</div>
