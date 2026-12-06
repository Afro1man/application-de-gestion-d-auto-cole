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
 * ---------------------------------------------------------------------
 * L'ORDRE DES ROUTES COMPTE
 * ---------------------------------------------------------------------
 * Le routeur parcourt cette liste de haut en bas et s'arrête à la
 * première correspondance. « /candidats/nouveau » est donc déclaré avant
 * « /candidats/{id:entier} ». Ici la précaution est de pure lisibilité :
 * le type « entier » n'accepte que des chiffres, « nouveau » ne pourrait
 * pas être pris pour un identifiant. Mais la règle est bonne à tenir, car
 * un paramètre de type « texte » attraperait tout.
 *
 * Les routes des étapes suivantes (séances, présences, paiements,
 * examens, calendrier, tableaux de bord) viendront s'ajouter ici.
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

    // Écriture réservée au gérant : ces valeurs commandent les règles de
    // gestion (heures de conduite exigées, frais par défaut). Une
    // secrétaire qui modifierait « 20 h » en « 2 h » rendrait tous les
    // candidats éligibles à l'examen de conduite.
    ['GET',  '/categories/nouvelle',            [CategorieControleur::class, 'formulaireCreation'],     ['gerant']],
    ['POST', '/categories',                     [CategorieControleur::class, 'creer'],                  ['gerant']],
    ['GET',  '/categories/{id:entier}/modifier', [CategorieControleur::class, 'formulaireModification'], ['gerant']],
    ['POST', '/categories/{id:entier}',          [CategorieControleur::class, 'mettreAJour'],            ['gerant']],
    ['POST', '/categories/{id:entier}/supprimer',[CategorieControleur::class, 'supprimer'],              ['gerant']],

    // -----------------------------------------------------------------
    // Candidats
    // -----------------------------------------------------------------
    // Consultation : tout le personnel. Un moniteur doit pouvoir vérifier
    // les heures d'un candidat avant une séance, et le gérant suit les
    // effectifs. Le rôle « candidat » n'y figure pas : il n'aura accès
    // qu'à sa propre fiche, par une page distincte (étape 10).
    ['GET', '/candidats', [CandidatControleur::class, 'liste'],
        ['gerant', 'secretaire', 'moniteur']],

    // Création et modification : le gérant et la secrétaire. Inscrire un
    // candidat et fixer ses frais de formation relève de l'administration
    // de l'auto-école, pas de l'enseignement.
    ['GET',  '/candidats/nouveau', [CandidatControleur::class, 'formulaireCreation'],
        ['gerant', 'secretaire']],
    ['POST', '/candidats',         [CandidatControleur::class, 'creer'],
        ['gerant', 'secretaire']],

    ['GET', '/candidats/{id:entier}', [CandidatControleur::class, 'fiche'],
        ['gerant', 'secretaire', 'moniteur']],

    ['GET',  '/candidats/{id:entier}/modifier', [CandidatControleur::class, 'formulaireModification'],
        ['gerant', 'secretaire']],
    ['POST', '/candidats/{id:entier}',          [CandidatControleur::class, 'mettreAJour'],
        ['gerant', 'secretaire']],

    // Suppression : le gérant seul. Elle emporte en cascade les présences
    // et les résultats d'examen du candidat ; ce n'est pas une opération
    // de saisie courante.
    ['POST', '/candidats/{id:entier}/supprimer', [CandidatControleur::class, 'supprimer'],
        ['gerant']],
];
