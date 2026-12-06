/* =======================================================================
   Scripts de l'interface — AUTO_ECOLE_G11
   -----------------------------------------------------------------------
   JavaScript du projet, écrit sans bibliothèque : seul Bootstrap est
   chargé à côté, pour ses composants (tiroir du menu, fermeture des
   messages, blocs repliables). Le calendrier interactif viendra s'ajouter
   à l'étape 9 avec FullCalendar.

   Principe suivi partout dans ce fichier : le JavaScript n'est qu'un
   confort. Si un navigateur l'exécute mal ou pas du tout, l'application
   reste utilisable — les formulaires s'envoient, les pages s'affichent,
   les contrôles de sécurité ont lieu sur le serveur.

   Contenu
     1. Choix du thème clair ou sombre, mémorisé dans le navigateur
     2. Disparition automatique des messages de confirmation
     3. Confirmation avant une suppression
     4. Afficher ou masquer un mot de passe
     5. Comptes de démonstration : remplissage de l'identifiant
     6. Compte à rebours du blocage de connexion
     7. Frais de formation proposés par la catégorie choisie

   Tout le fichier est enfermé dans une fonction appelée immédiatement
   (function () { … })() : les variables déclarées à l'intérieur ne sont
   visibles que là, et ne risquent pas d'entrer en conflit avec celles de
   Bootstrap ou d'une bibliothèque ajoutée plus tard.

   Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
   ======================================================================= */

(function () {
    'use strict';

    var CLE_THEME = 'ae-theme';

    /* -------------------------------------------------------------------
       1. Thème clair / sombre
       Le thème est appliqué très tôt par un petit script placé dans
       l'en-tête de la page ; ici on ne gère que le bouton de bascule.
       Bootstrap 5.3 lit l'attribut data-bs-theme sur <html> et recalcule
       toutes ses couleurs : il n'y a aucune classe à ajouter ailleurs.
       ---------------------------------------------------------------- */
    function themeCourant() {
        return document.documentElement.getAttribute('data-bs-theme') || 'light';
    }

    function appliquerTheme(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);

        try {
            localStorage.setItem(CLE_THEME, theme);
        } catch (erreur) {
            /* Navigation privée ou stockage refusé : le thème reste
               valable pour la page en cours, sans être mémorisé. */
        }

        var bouton = document.getElementById('boutonTheme');

        if (bouton) {
            bouton.setAttribute(
                'title',
                theme === 'dark' ? 'Passer en thème clair' : 'Passer en thème sombre'
            );
        }
    }

    function installerBoutonDeTheme() {
        var bouton = document.getElementById('boutonTheme');

        if (!bouton) {
            return;
        }

        appliquerTheme(themeCourant());

        bouton.addEventListener('click', function () {
            appliquerTheme(themeCourant() === 'dark' ? 'light' : 'dark');
        });
    }

    /* -------------------------------------------------------------------
       2. Messages de confirmation
       Les confirmations disparaissent au bout de huit secondes ; les
       erreurs et les avertissements restent affichés jusqu'à ce que
       l'utilisateur les ferme lui-même. Une erreur que l'on n'a pas eu le
       temps de lire est une erreur perdue.
       ---------------------------------------------------------------- */
    function masquerLesConfirmations() {
        var confirmations = document.querySelectorAll('.ae-alerte.alert-success');

        Array.prototype.forEach.call(confirmations, function (alerte) {
            window.setTimeout(function () {
                // On passe par l'objet Alert de Bootstrap pour bénéficier
                // de son animation de disparition ; s'il n'est pas chargé,
                // on retire l'élément sans transition.
                if (window.bootstrap && window.bootstrap.Alert) {
                    window.bootstrap.Alert.getOrCreateInstance(alerte).close();
                } else {
                    alerte.remove();
                }
            }, 8000);
        });
    }

    /* -------------------------------------------------------------------
       3. Confirmation avant suppression
       Tout formulaire portant l'attribut data-confirmation demande une
       validation avant d'être envoyé. Utilisé par les CRUD de l'étape 7 :
       une suppression ne doit jamais partir sur un clic involontaire.

       L'écouteur est posé sur le document entier, et non sur chaque
       formulaire : les formulaires ajoutés plus tard à la page sont
       couverts automatiquement. C'est la « délégation d'événement ».
       ---------------------------------------------------------------- */
    function installerLesConfirmations() {
        document.addEventListener('submit', function (evenement) {
            var formulaire = evenement.target;

            if (!(formulaire instanceof HTMLFormElement)) {
                return;
            }

            var question = formulaire.getAttribute('data-confirmation');

            if (question && !window.confirm(question)) {
                evenement.preventDefault();
            }
        });
    }

    /* -------------------------------------------------------------------
       4. Afficher ou masquer un mot de passe
       Le bouton porte data-bascule-mot-de-passe="identifiant-du-champ".
       Basculer le type entre « password » et « text » suffit : c'est le
       navigateur qui masque les caractères.
       ---------------------------------------------------------------- */
    function installerBasculeMotDePasse() {
        var boutons = document.querySelectorAll('[data-bascule-mot-de-passe]');

        Array.prototype.forEach.call(boutons, function (bouton) {
            bouton.addEventListener('click', function () {
                var champ = document.getElementById(
                    bouton.getAttribute('data-bascule-mot-de-passe')
                );

                if (!champ) {
                    return;
                }

                var masque = champ.type === 'password';
                champ.type = masque ? 'text' : 'password';

                bouton.setAttribute(
                    'aria-label',
                    masque ? 'Masquer le mot de passe' : 'Afficher le mot de passe'
                );

                // Le curseur revient dans le champ : l'utilisateur peut
                // continuer à taper sans reprendre la souris.
                champ.focus();
            });
        });
    }

    /* -------------------------------------------------------------------
       5. Comptes de démonstration
       Sur la page de connexion, en développement uniquement, cliquer sur
       un identifiant le recopie dans le formulaire. Le mot de passe n'est
       jamais rempli automatiquement : il reste saisi à la main, même pour
       la démonstration.
       ---------------------------------------------------------------- */
    function installerComptesDeDemonstration() {
        var boutons = document.querySelectorAll('[data-remplir-login]');

        Array.prototype.forEach.call(boutons, function (bouton) {
            bouton.addEventListener('click', function () {
                var champLogin = document.getElementById('login');
                var champMotDePasse = document.getElementById('mot_de_passe');

                if (!champLogin) {
                    return;
                }

                champLogin.value = bouton.getAttribute('data-remplir-login');

                if (champMotDePasse) {
                    champMotDePasse.focus();
                }
            });
        });
    }

    /* -------------------------------------------------------------------
       6. Compte à rebours du blocage de connexion
     7. Frais de formation proposés par la catégorie choisie
       Après plusieurs échecs, le serveur suspend les tentatives. L'élément
       porte data-compte-a-rebours="secondes" : on décrémente l'affichage
       chaque seconde, puis on recharge la page pour que le serveur
       réactive le formulaire.

       Le décompte n'est qu'un affichage : c'est le serveur qui décide
       réellement si la tentative est acceptée. Modifier ce nombre dans le
       navigateur ne débloque rien.
       ---------------------------------------------------------------- */
    function installerCompteARebours() {
        var element = document.querySelector('[data-compte-a-rebours]');

        if (!element) {
            return;
        }

        var restant = parseInt(element.getAttribute('data-compte-a-rebours'), 10);

        if (isNaN(restant) || restant <= 0) {
            return;
        }

        var minuterie = window.setInterval(function () {
            restant -= 1;
            element.textContent = restant;

            if (restant <= 0) {
                window.clearInterval(minuterie);
                window.location.reload();
            }
        }, 1000);
    }

    /* -------------------------------------------------------------------
       7. Frais de formation proposés par la catégorie
       Dans le formulaire d'un candidat, la liste des catégories porte sur
       chaque option un attribut data-frais : les frais par défaut de
       cette catégorie, lus en base. Choisir une catégorie remplit alors
       la case du montant.

       Deux précautions qui font toute la différence à l'usage :
         - la case n'est remplie que si elle est VIDE. Un montant négocié
           avec le candidat, ou une valeur déjà enregistrée, ne doit jamais
           être écrasé parce qu'on a rouvert la liste ;
         - la valeur reste modifiable, et elle est de toute façon
           revérifiée par le serveur. Ce n'est qu'une aide à la saisie ;
           supprimer ce script ne change rien au fonctionnement du
           formulaire.
       ---------------------------------------------------------------- */
    function installerFraisParCategorie() {
        var liste = document.querySelector('[data-frais-par-categorie]');
        var champMontant = document.getElementById('frais_formation');

        if (!liste || !champMontant) {
            return;
        }

        liste.addEventListener('change', function () {
            if (champMontant.value.trim() !== '') {
                return;
            }

            var option = liste.options[liste.selectedIndex];
            var frais = option ? option.getAttribute('data-frais') : null;

            if (frais) {
                /* parseFloat puis String retire les décimales inutiles :
                   la base renvoie « 150000.00 », on écrit « 150000 ».
                   Le validateur accepte les deux formes. */
                champMontant.value = String(parseFloat(frais));
            }
        });
    }

    /* -------------------------------------------------------------------
       Mise en route
       DOMContentLoaded se déclenche quand le document est construit, sans
       attendre les images : les écouteurs sont posés au plus tôt.
       ---------------------------------------------------------------- */
    document.addEventListener('DOMContentLoaded', function () {
        installerBoutonDeTheme();
        masquerLesConfirmations();
        installerLesConfirmations();
        installerBasculeMotDePasse();
        installerComptesDeDemonstration();
        installerCompteARebours();
        installerFraisParCategorie();
    });
})();
