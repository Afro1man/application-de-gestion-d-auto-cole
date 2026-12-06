<?php

/**
 * Modèle de configuration — Projet AUTO_ECOLE_G11
 *
 * COPIER CE FICHIER en « config/config.php » et y renseigner les valeurs
 * propres à son poste de travail :
 *
 *     config/config.example.php  ->  config/config.php
 *
 * Sous Windows, en ligne de commande, depuis la racine du projet :
 *     copy config\config.example.php config\config.php
 *
 * Le fichier config/config.php n'est jamais versionné : il est exclu par
 * le .gitignore, car il contient les identifiants de la base de données.
 * Ce modèle, lui, est versionné et ne doit contenir aucun vrai mot de passe.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

return [

    // -----------------------------------------------------------------
    // Connexion à la base de données MySQL / MariaDB
    // -----------------------------------------------------------------
    'base_de_donnees' => [

        // Serveur de base de données. « localhost » avec XAMPP ou WAMP.
        'hote' => 'localhost',

        // Port du serveur MySQL. 3306 est le port par défaut.
        'port' => 3306,

        // Nom de la base, créée par database/creation.sql.
        'nom' => 'auto_ecole_g11',

        // Utilisateur MySQL. Avec XAMPP, « root » sans mot de passe.
        'utilisateur' => 'root',

        // Mot de passe MySQL. À remplir si le serveur en exige un.
        'mot_de_passe' => '',
    ],

    // -----------------------------------------------------------------
    // Paramètres généraux de l'application
    // -----------------------------------------------------------------
    'application' => [

        // Nom affiché dans l'en-tête des pages. La valeur enregistrée dans
        // la table Configuration est prioritaire ; celle-ci sert de secours
        // si la base n'est pas joignable.
        'nom' => 'Auto-école du Groupe 11',

        // Environnement : 'developpement' ou 'production'.
        // En développement, les messages d'erreur sont détaillés à l'écran.
        // En production, ils sont uniquement écrits dans storage/logs.
        'environnement' => 'developpement',

        // Fuseau horaire, pour que les dates affichées soient justes.
        'fuseau_horaire' => 'Africa/Niamey',

        // Nombre d'éléments par page dans les listes. La valeur de la table
        // Configuration est prioritaire ; celle-ci sert de secours.
        'elements_par_page' => 20,
    ],

    // -----------------------------------------------------------------
    // Sessions
    // -----------------------------------------------------------------
    'session' => [

        // Nom du cookie de session. Un nom propre au projet évite les
        // collisions avec les autres applications servies par le même
        // serveur local (phpMyAdmin, autres projets dans htdocs...).
        'nom' => 'AUTOECOLE_G11',

        // Durée d'inactivité, en minutes, avant déconnexion automatique.
        'duree_minutes' => 120,

        // Cookie de session transmis uniquement en HTTPS.
        // À laisser à false en local (http://localhost), à passer à true
        // dès que le site est servi en HTTPS.
        'cookie_securise' => false,
    ],
];
