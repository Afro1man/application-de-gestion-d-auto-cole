<?php
/**
 * Vue — page de connexion
 *
 * Variables fournies par AuthControleur::formulaire() :
 *   $login_prerempli      identifiant déjà saisi, en cas d'échec
 *   $secondes_restantes   > 0 si l'utilisateur est bloqué temporairement
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP UTILISÉES DANS CE FORMULAIRE
 * ---------------------------------------------------------------------
 *   .form-label      met en forme l'étiquette d'un champ : taille,
 *                    graisse et petite marge sous le texte.
 *   .form-control    met en forme le champ de saisie : hauteur, marge
 *                    intérieure, bordure, coins arrondis, et surtout
 *                    width:100% — le champ occupe toute la largeur
 *                    disponible, ce qui le rend responsive sans effort.
 *   .input-group     regroupe un champ et un bouton collés l'un à
 *                    l'autre, en soudant leurs coins arrondis. Utilisé
 *                    ici pour le bouton « afficher le mot de passe ».
 *   .btn .btn-*      bouton. .btn pose la forme commune, .btn-primary la
 *                    couleur principale, .btn-outline-secondary une
 *                    version contour.
 *   .w-100           width:100% — classe utilitaire, pour que le bouton
 *                    de connexion fasse toute la largeur du formulaire.
 *   .collapse        contenu replié que Bootstrap déplie au clic, grâce à
 *                    data-bs-toggle="collapse" et data-bs-target.
 *   .visually-hidden masque un texte à l'écran tout en le laissant lisible
 *                    par les lecteurs d'écran.
 *   .table           tableau mis en forme par Bootstrap. .table-sm réduit
 *                    la hauteur des lignes.
 *
 * Attributs HTML importants pour la sécurité et le confort :
 *   autocomplete="username" / "current-password"
 *                    indiquent au navigateur et aux gestionnaires de mots
 *                    de passe la nature des champs, pour qu'ils proposent
 *                    le bon enregistrement.
 *   required         contrôle immédiat du navigateur. Il ne remplace pas
 *                    la vérification faite en PHP : un champ obligatoire
 *                    côté navigateur se contourne en deux clics.
 *   autofocus        place le curseur dans le champ dès l'ouverture.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var string $login_prerempli */
/** @var int $secondes_restantes */

$bloque = $secondes_restantes > 0;
?>

<!-- Carte de connexion : largeur limitée et centrée (voir .ae-carte-connexion) -->
<div class="ae-carte ae-carte-connexion">

    <!-- Marque de l'application, reprise du menu latéral -->
    <div class="ae-connexion-marque">
        <span class="ae-marque-sigle" aria-hidden="true">AE</span>
        <span class="ae-marque-texte">
            <span class="ae-marque-nom">Auto-école</span>
            <span class="ae-marque-detail">Groupe n° 11</span>
        </span>
    </div>

    <h1 class="ae-connexion-titre">Connexion</h1>
    <p class="ae-connexion-intro">
        Identifiez-vous pour accéder à la gestion de l'auto-école.
    </p>

    <?php if ($bloque): ?>
        <!-- role="alert" : le message est annoncé immédiatement par les
             lecteurs d'écran, sans attendre que l'utilisateur y arrive. -->
        <div class="alert alert-warning ae-alerte" role="alert">
            <?= icone('alerte', 18) ?>
            <span>
                Connexions suspendues après plusieurs échecs. Nouvelle tentative
                possible dans
                <strong data-compte-a-rebours="<?= (int) $secondes_restantes ?>">
                    <?= (int) $secondes_restantes ?>
                </strong> secondes.
            </span>
        </div>
    <?php endif; ?>

    <!-- La méthode POST est obligatoire : en GET, le mot de passe
         apparaîtrait dans l'adresse, donc dans l'historique du navigateur
         et dans les journaux du serveur. -->
    <form method="post" action="<?= url('/connexion') ?>" novalidate>

        <?php /* Jeton anti-CSRF : sans lui, un autre site pourrait soumettre
                 ce formulaire à la place de l'utilisateur. Vérifié par
                 AuthControleur::connecter(). */ ?>
        <?= champCsrf() ?>

        <div class="mb-3">
            <label class="form-label" for="login">Identifiant</label>
            <input class="form-control"
                   type="text"
                   id="login"
                   name="login"
                   value="<?= proteger($login_prerempli) ?>"
                   autocomplete="username"
                   maxlength="50"
                   required
                   <?= $login_prerempli === '' ? 'autofocus' : '' ?>>
        </div>

        <div class="mb-3">
            <label class="form-label" for="mot_de_passe">Mot de passe</label>

            <!-- .input-group soude le champ et le bouton en un seul bloc -->
            <div class="input-group">
                <input class="form-control"
                       type="password"
                       id="mot_de_passe"
                       name="mot_de_passe"
                       autocomplete="current-password"
                       required
                       <?= $login_prerempli !== '' ? 'autofocus' : '' ?>>

                <!-- Le bouton bascule le champ entre « password » et
                     « text ». Géré par public/js/app.js. -->
                <button class="btn btn-outline-secondary"
                        type="button"
                        data-bascule-mot-de-passe="mot_de_passe"
                        aria-label="Afficher ou masquer le mot de passe">
                    <?= icone('soleil', 16) ?>
                </button>
            </div>
        </div>

        <button class="btn btn-primary w-100" type="submit" <?= $bloque ? 'disabled' : '' ?>>
            Se connecter
        </button>
    </form>

    <?php if (Configuration::enDeveloppement()): ?>
        <!-- -------------------------------------------------------------
             Comptes de démonstration.
             Affichés UNIQUEMENT en environnement de développement : le
             test Configuration::enDeveloppement() les fait disparaître
             dès que l'application passe en production. Ils permettent de
             passer d'un rôle à l'autre sans aller chercher les
             identifiants dans le README — utile pendant le
             développement, et pour qui installe le dossier et veut
             essayer les quatre rôles.
             ------------------------------------------------------------- -->
        <hr class="ae-separateur">

        <p class="mb-2">
            <button class="btn btn-sm btn-outline-secondary w-100"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#comptesDemo"
                    aria-expanded="false"
                    aria-controls="comptesDemo">
                Comptes de démonstration
            </button>
        </p>

        <div class="collapse" id="comptesDemo">
            <p class="ae-connexion-note">
                Mot de passe commun à tous les comptes :
                <code>Auto2026!</code>. Cliquez sur un identifiant pour le
                recopier dans le formulaire.
            </p>

            <table class="table table-sm ae-tableau-demo">
                <caption class="visually-hidden">
                    Comptes de démonstration, un par rôle.
                </caption>
                <thead>
                    <tr>
                        <th scope="col">Rôle</th>
                        <th scope="col">Identifiant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Un compte par rôle, plus le compte désactivé qui sert
                    // à démontrer le refus de connexion.
                    $comptes = [
                        ['Gérant',     'gerant.malik'],
                        ['Secrétaire', 'secretaire.mariam'],
                        ['Moniteur',   'ali.issoufou'],
                        ['Candidat',   'mariama.hama'],
                        ['Désactivé',  'sani.bello'],
                    ];
                    ?>
                    <?php foreach ($comptes as [$role, $identifiant]): ?>
                        <tr>
                            <td><?= proteger($role) ?></td>
                            <td>
                                <button class="ae-bouton-copie"
                                        type="button"
                                        data-remplir-login="<?= proteger($identifiant) ?>">
                                    <?= proteger($identifiant) ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
