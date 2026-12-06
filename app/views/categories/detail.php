<?php
/**
 * Vue — détail d'une catégorie de permis
 *
 * Variables fournies par CategorieControleur::detail() :
 *   $categorie  la catégorie et ses chiffres
 *   $candidats  les candidats inscrits dans cette catégorie
 *
 * Le tableau des candidats montre, pour chacun, les trois conditions
 * qu'examinera la logique métier de l'étape 8 : code obtenu, heures de
 * conduite effectuées et solde réglé.
 *
 * ---------------------------------------------------------------------
 * LA JAUGE D'AVANCEMENT
 * ---------------------------------------------------------------------
 * Bootstrap fournit .progress, mais sa barre fait 1 rem de haut et porte
 * une bordure : beaucoup trop présente dans une cellule de tableau. La
 * nôtre (.ae-jauge) fait 6 px, n'a pas de bordure et se remplit d'un
 * dégradé dans la couleur d'accent. C'est le genre d'arbitrage qui
 * distingue une interface soignée d'un assemblage de composants par
 * défaut.
 *
 * La largeur du remplissage est écrite en style en ligne
 * (style="width: 42%") : c'est le seul cas où cela se justifie, puisque
 * la valeur est calculée pour chaque ligne et ne peut donc pas figurer
 * dans la feuille de style. L'entier est forcé par (int) avant
 * insertion, de sorte qu'aucune donnée de la base ne puisse se glisser
 * dans l'attribut style.
 *
 * role="img" et aria-label sur la jauge : sans eux, un lecteur d'écran
 * annoncerait deux div vides. L'attribut donne la phrase à lire.
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP UTILISÉES
 * ---------------------------------------------------------------------
 *   .row .g-3 .col-6 .col-lg-3   grille : deux tuiles par ligne sur
 *                                téléphone, quatre à partir de 992 px.
 *   .d-flex .justify-content-between   place les deux textes de la jauge
 *                                aux extrémités de la cellule.
 *   .d-block                     passe un <span> en bloc, pour que la
 *                                date d'inscription aille à la ligne.
 *   .mt-2 .mb-1 .mb-3 .mb-0      marges verticales.
 *   .btn-sm .btn-outline-secondary   bouton de retour.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array<string, mixed> $categorie */
/** @var array<int, array<string, mixed>> $candidats */

$heuresExigees = (float) $categorie['heures_min_conduite'];

$identifiant = (int) $categorie['id'];

/* Écriture réservée au gérant (voir routes/web.php). */
$peutModifier = Authentification::aLeRole('gerant');
?>

<?php /* Retour à gauche, actions à droite : l'ordre habituel, qui évite
         de viser Supprimer en voulant revenir en arrière. */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a class="btn btn-outline-secondary" href="<?= url('/categories') ?>">
        <?= icone('retour', 16) ?>Toutes les catégories
    </a>

    <?php if ($peutModifier): ?>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary"
               href="<?= url('/categories/' . $identifiant . '/modifier') ?>">
                <?= icone('crayon', 16) ?>Modifier
            </a>

            <?php /* La suppression est un formulaire POST portant le jeton
                     CSRF, et non un lien : un lien en GET pourrait être
                     déclenché par un simple préchargement du navigateur.
                     data-confirmation déclenche la question posée par
                     public/js/app.js avant l'envoi. */ ?>
            <form method="post"
                  action="<?= url('/categories/' . $identifiant . '/supprimer') ?>"
                  data-confirmation="Supprimer la catégorie <?= proteger($categorie['code']) ?> ? L'opération sera refusée si des candidats ou des véhicules y sont rattachés.">
                <?= champCsrf() ?>
                <button type="submit" class="btn btn-outline-danger">
                    <?= icone('poubelle', 16) ?>Supprimer
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="ae-tuile">
            <span class="ae-tuile-intitule">Heures minimum</span>
            <span class="ae-tuile-valeur"><?= proteger((string) $categorie['heures_min_conduite']) ?> h</span>
            <span class="ae-tuile-detail">Conduite, règle n° 2</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="ae-tuile">
            <span class="ae-tuile-intitule">Frais par défaut</span>
            <span class="ae-tuile-valeur"><?= proteger(montant($categorie['frais_formation_defaut'], false)) ?></span>
            <span class="ae-tuile-detail">Francs CFA</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="ae-tuile">
            <span class="ae-tuile-intitule">Candidats</span>
            <span class="ae-tuile-valeur"><?= proteger((string) $categorie['nombre_candidats']) ?></span>
            <span class="ae-tuile-detail">
                dont <?= proteger((string) $categorie['nombre_codes_obtenus']) ?> ayant le code
            </span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="ae-tuile">
            <span class="ae-tuile-intitule">Total encaissé</span>
            <span class="ae-tuile-valeur"><?= proteger(montant($categorie['total_encaisse'], false)) ?></span>
            <span class="ae-tuile-detail">Francs CFA</span>
        </div>
    </div>
</div>

<h2 class="h6 text-uppercase mb-3" style="color: var(--ae-texte-doux); letter-spacing: .05em;">
    Candidats inscrits
</h2>

<?php if ($candidats === []): ?>
    <div class="ae-carte">
        <p class="mb-0" style="color: var(--ae-texte-moyen);">
            Aucun candidat n'est inscrit dans cette catégorie pour le moment.
        </p>
    </div>
<?php else: ?>
    <div class="ae-tableau-cadre">
        <table class="ae-tableau">
            <caption class="visually-hidden">
                Candidats inscrits dans la catégorie
                <?= proteger($categorie['code']) ?> : code obtenu, heures de
                conduite effectuées et montant restant à payer.
            </caption>
            <thead>
                <tr>
                    <th scope="col">Candidat</th>
                    <th scope="col">Code</th>
                    <th scope="col">Heures de conduite</th>
                    <th scope="col" class="ae-nombre">Frais</th>
                    <th scope="col" class="ae-nombre">Déjà réglé</th>
                    <th scope="col" class="ae-nombre">Reste à payer</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($candidats as $candidat): ?>
                    <?php
                    // Les montants sont des DECIMAL, donc des chaînes de
                    // caractères en PHP : la soustraction passe par bcsub
                    // pour rester exacte au centime.
                    $reste = bcsub(
                        (string) $candidat['frais_formation'],
                        (string) $candidat['total_paye'],
                        2
                    );
                    $solde = bccomp($reste, '0', 2) <= 0;

                    $heuresFaites = (float) $candidat['heures_conduite'];
                    $avancement = $heuresExigees > 0
                        ? min(100, (int) round(100 * $heuresFaites / $heuresExigees))
                        : 0;
                    ?>
                    <tr>
                        <td class="fw-semibold">
                            <?= proteger($candidat['nom'] . ' ' . $candidat['prenom']) ?>
                            <span class="d-block ae-tuile-detail fw-normal">
                                inscrit le <?= proteger(dateFr($candidat['date_inscription'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ((int) $candidat['code_obtenu'] === 1): ?>
                                <span class="ae-pastille ae-pastille-succes">
                                    <?= icone('validation', 13) ?>obtenu
                                </span>
                            <?php else: ?>
                                <span class="ae-pastille">pas encore</span>
                            <?php endif; ?>
                        </td>
                        <td style="min-width: 160px;">
                            <div class="d-flex justify-content-between ae-tuile-detail mb-1">
                                <span>
                                    <?= proteger(number_format($heuresFaites, 1, ',', ' ')) ?> h
                                    sur <?= proteger((string) $categorie['heures_min_conduite']) ?> h
                                </span>
                                <span><?= proteger((string) $avancement) ?> %</span>
                            </div>
                            <div class="ae-jauge" role="img"
                                 aria-label="<?= proteger($avancement . ' pour cent des heures de conduite exigées') ?>">
                                <div class="ae-jauge-remplissage" style="width: <?= (int) $avancement ?>%;"></div>
                            </div>
                        </td>
                        <td class="ae-nombre"><?= proteger(montant($candidat['frais_formation'], false)) ?></td>
                        <td class="ae-nombre"><?= proteger(montant($candidat['total_paye'], false)) ?></td>
                        <td class="ae-nombre">
                            <?php if ($solde): ?>
                                <span class="ae-pastille ae-pastille-succes">soldé</span>
                            <?php else: ?>
                                <span class="ae-pastille ae-pastille-danger">
                                    <?= proteger(montant($reste, false)) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="mt-2 mb-0 ae-tuile-detail">
        Les dix premiers candidats sont affichés.
        <a class="ae-carte-lien d-inline"
           href="<?= url('/candidats?categorie=' . $identifiant) ?>">
            Voir la liste complète de cette catégorie
        </a>, avec recherche et pagination.
    </p>
<?php endif; ?>
