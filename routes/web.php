<?php

declare(strict_types=1);

/**
 * Table des routes — AUTO_ECOLE_G11
 *
 * Chaque ligne associe une méthode HTTP et une adresse à la méthode d'un
 * contrôleur. C'est le sommaire de l'application : en lisant ce fichier, on
 * sait quelles pages existent.
 *
 * Format : [méthode HTTP, adresse, [classe du contrôleur, méthode]]
 *
 * Les routes des étapes suivantes (connexion, candidats, séances, paiements,
 * examens, calendrier, tableaux de bord) viendront s'ajouter ici.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

return [
    // Accueil
    ['GET', '/',                 [AccueilControleur::class, 'index']],
    ['GET', '/etat-du-systeme',  [AccueilControleur::class, 'etat']],

    // Catégories de permis (consultation ; la gestion complète arrive à l'étape 7)
    ['GET', '/categories',             [CategorieControleur::class, 'liste']],
    ['GET', '/categories/{id:entier}', [CategorieControleur::class, 'detail']],
];
