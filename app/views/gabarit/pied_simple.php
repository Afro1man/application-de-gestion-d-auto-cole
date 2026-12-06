<?php
/**
 * Gabarit allégé — partie basse
 *
 * Ferme la page ouverte par entete_simple.php et charge les scripts.
 *
 * Les scripts sont placés tout en bas, juste avant </body>, et non dans
 * l'en-tête : le navigateur affiche ainsi le contenu sans attendre leur
 * téléchargement. La page paraît plus rapide.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */
?>

    <p class="ae-mention-legale">
        ESCEP Niger · Licence 3 Génie Logiciel · Technologies et programmation Web
        · Groupe n° 11
    </p>
</main>

<?php /* bootstrap.bundle.min.js contient Bootstrap et Popper (positionnement
         des infobulles et menus déroulants) réunis en un seul fichier. */ ?>
<script src="<?= url('/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('/js/app.js') ?>"></script>
</body>
</html>
