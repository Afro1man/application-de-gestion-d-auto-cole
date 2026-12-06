<?php

declare(strict_types=1);

/**
 * Table des routes — AUTO_ECOLE_G11
 *
 * Chaque ligne associe une méthode HTTP et une adresse à la méthode d'un
 * contrôleur, puis déclare qui a le droit d'y accéder. C'est le sommaire
 * de l'application : en lisant ce seul fichier, on sait quelles pages
 * existent et à qui elles sont réservées.
 *
 * Format :
 *   [méthode HTTP, adresse, [classe du contrôleur, méthode], accès]
 *
 * Valeurs possibles pour l'accès (quatrième élément, facultatif) :
 *   'public'                    accessible sans être connecté
 *   absent                      réservé aux utilisateurs connectés
 *   ['gerant', 'secretaire']    réservé à ces rôles
 *
 * Le contrôle est appliqué par ControleAcces, appelé par le routeur avant
 * d'instancier le contrôleur. Regrouper ces déclarations ici évite
 * l'erreur classique : un contrôle oublié dans un contrôleur, et la page
 * devient accessible à tout le monde sans que personne ne s'en aperçoive.
 *
 * Les routes des étapes suivantes (candidats, séances, présences,
 * paiements, examens, calendrier, tableaux de bord) viendront s'ajouter
 * ici.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

return [

    // -----------------------------------------------------------------
    // Authentification
    // -----------------------------------------------------------------
    // La page de connexion est la seule page publique de l'application.
    ['GET',  '/connexion',   [AuthControleur::class, 'formulaire'], 'public'],
    ['POST', '/connexion',   [AuthControleur::class, 'connecter'],  'public'],

    // La déconnexion passe par un formulaire en POST, et non par un lien :
    // un lien pourrait être déclenché à distance, par exemple par une
    // image pointant vers cette adresse.
    ['POST', '/deconnexion', [AuthControleur::class, 'deconnecter']],

    // -----------------------------------------------------------------
    // Accueil
    // -----------------------------------------------------------------
    ['GET', '/', [AccueilControleur::class, 'index']],

    // Page de diagnostic technique : versions du serveur, extensions PHP,
    // volumétrie. Réservée au gérant, qui administre l'application.
    ['GET', '/etat-du-systeme', [AccueilControleur::class, 'etat'], ['gerant']],

    // -----------------------------------------------------------------
    // Catégories de permis
    // -----------------------------------------------------------------
    // Consultation ouverte à tout le personnel : le secrétaire en a besoin
    // pour inscrire un candidat, le moniteur pour connaître les heures
    // exigées. La modification sera réservée au gérant à l'étape 7.
    ['GET', '/categories',             [CategorieControleur::class, 'liste'],
        ['gerant', 'secretaire', 'moniteur']],
    ['GET', '/categories/{id:entier}', [CategorieControleur::class, 'detail'],
        ['gerant', 'secretaire', 'moniteur']],
];
