/* =======================================================================
   Scripts de l'interface — AUTO_ECOLE_G11
   -----------------------------------------------------------------------
   JavaScript du projet, écrit sans bibliothèque : seul Bootstrap est
   chargé à côté, pour ses composants (tiroir du menu, fermeture des
   messages). Le calendrier interactif viendra s'ajouter à l'étape 9 avec
   FullCalendar.

   Contenu
     1. Choix du thème clair ou sombre, mémorisé dans le navigateur
     2. Disparition automatique des messages de confirmation
     3. Confirmation avant une suppression

   Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
   ======================================================================= */

(function () {
    'use strict';

    var CLE_THEME = 'ae-theme';

    /* -------------------------------------------------------------------
       1. Thème clair / sombre
       Le thème est appliqué très tôt par un petit script placé dans
       l'en-tête de la page ; ici on ne gère que le bouton de bascule.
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
       l'utilisateur les ferme lui-même.
       ---------------------------------------------------------------- */
    function masquerLesConfirmations() {
        var confirmations = document.querySelectorAll('.ae-alerte.alert-success');

        Array.prototype.forEach.call(confirmations, function (alerte) {
            window.setTimeout(function () {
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
       Tout bouton portant l'attribut data-confirmation demande une
       validation avant d'envoyer son formulaire. Utilisé par les CRUD de
       l'étape 7 : une suppression ne doit jamais partir sur un clic
       involontaire.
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

    document.addEventListener('DOMContentLoaded', function () {
        installerBoutonDeTheme();
        masquerLesConfirmations();
        installerLesConfirmations();
    });
})();
