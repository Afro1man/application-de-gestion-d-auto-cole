        </main>

        <?php
        /**
         * Gabarit complet — partie basse
         *
         * Ferme <main>, la colonne de droite et le cadre ouverts par
         * entete.php, puis charge les scripts.
         *
         * Pourquoi les scripts sont-ils tout en bas, juste avant </body> ?
         * Parce que le navigateur interrompt la construction de la page
         * chaque fois qu'il rencontre une balise <script> : placés dans
         * l'en-tête, ces deux fichiers retarderaient l'affichage du
         * contenu. En bas de page, le texte apparaît d'abord, les
         * comportements s'ajoutent ensuite.
         *
         * Seule exception : le court script de choix du thème, qui est
         * dans l'en-tête et doit y rester. Il s'exécute avant le premier
         * affichage, sans quoi la page apparaîtrait en clair une fraction
         * de seconde avant de basculer en sombre.
         *
         * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
         */
        ?>

        <footer class="ae-pied">
            <p class="mb-0">
                <strong>Gestion d'une auto-école</strong> — ESCEP Niger, Licence 3
                Génie Logiciel, module Technologies et programmation Web,
                année universitaire 2026-2027.
            </p>
            <p class="mb-0 ae-pied-discret">
                Groupe n° 11 : Djibo Tahirou Mariam et Saley Issa Abdoul Malik.
                PHP <?= proteger(PHP_VERSION) ?> · MariaDB · Bootstrap 5.3.3
            </p>
        </footer>
    </div>
</div>

<?php
/* bootstrap.bundle.min.js réunit en un seul fichier le JavaScript de
   Bootstrap et la bibliothèque Popper, qui calcule la position des
   infobulles et des menus déroulants. C'est ce fichier qui fait
   fonctionner, sans une ligne de code de notre part :
     - l'ouverture et la fermeture du menu latéral en tiroir,
     - la croix de fermeture des messages,
     - le bloc repliable des comptes de démonstration.
   Il est servi depuis le projet, jamais depuis un CDN. */
?>
<script src="<?= url('/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>

<?php /* Notre propre script : thème, messages, confirmations, mot de passe. */ ?>
<script src="<?= url('/js/app.js') ?>"></script>
</body>
</html>
