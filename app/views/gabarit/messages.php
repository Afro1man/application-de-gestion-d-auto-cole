<?php
/**
 * Gabarit — bandeau des messages à l'utilisateur
 *
 * Affiche les confirmations et les erreurs déposées par les contrôleurs.
 * Ce fragment est inclus par les deux gabarits (complet et allégé), afin
 * que le code d'affichage des messages n'existe qu'en un seul endroit.
 *
 * Variable attendue :
 *   $messages  tableau de ['type' => ..., 'texte' => ...]
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP UTILISÉES ICI
 * ---------------------------------------------------------------------
 *   .alert              composant « message » de Bootstrap : un bloc
 *                       coloré avec bordure et coins arrondis.
 *   .alert-success      déclinaison verte (réussite). Les autres variantes
 *   .alert-danger       utilisées sont rouge (erreur), jaune
 *   .alert-warning      (avertissement) et bleue (information).
 *   .alert-info
 *   .alert-dismissible  prévoit la place du bouton de fermeture à droite
 *                       et ajoute la marge intérieure nécessaire.
 *   .fade .show         couple d'animation de Bootstrap : .fade pose la
 *                       transition d'opacité, .show rend l'élément
 *                       visible. Au clic sur la croix, Bootstrap retire
 *                       .show, l'opacité descend à 0, puis l'élément est
 *                       supprimé du document.
 *   .btn-close          la croix de fermeture, dessinée par Bootstrap
 *                       lui-même (image SVG intégrée à sa feuille de
 *                       style) : aucune image à télécharger.
 *   data-bs-dismiss     attribut lu par le JavaScript de Bootstrap : il
 *                       relie la croix à l'alerte qui la contient, sans
 *                       une ligne de code de notre part.
 *   role="alert"        attribut d'accessibilité (norme WAI-ARIA) : les
 *                       lecteurs d'écran annoncent le message dès son
 *                       apparition.
 *
 * .ae-alerte est notre propre classe : elle aligne l'icône et le texte
 * (voir public/css/style.css, section 5).
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array<int, array{type: string, texte: string}> $messages */

// Correspondance entre nos types de messages, en français, et la classe
// Bootstrap plus l'icône à afficher. Passer par ce tableau évite d'écrire
// quatre blocs « if » dans la boucle.
$apparenceDesMessages = [
    'succes'        => ['alert-success', 'validation'],
    'erreur'        => ['alert-danger',  'alerte'],
    'avertissement' => ['alert-warning', 'alerte'],
    'information'   => ['alert-info',    'information'],
];
?>

<?php if ($messages !== []): ?>
    <div class="ae-messages">
        <?php foreach ($messages as $message): ?>
            <?php
            // Type inconnu : on retombe sur un message neutre plutôt que
            // de provoquer une erreur PHP.
            [$classeBootstrap, $symbole] = $apparenceDesMessages[$message['type']]
                ?? ['alert-secondary', 'information'];
            ?>
            <div class="alert <?= $classeBootstrap ?> ae-alerte alert-dismissible fade show"
                 role="alert">
                <?= icone($symbole, 18) ?>
                <span><?= proteger($message['texte']) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert"
                        aria-label="Fermer le message"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
