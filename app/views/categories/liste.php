<?php
/**
 * Vue — liste des catégories de permis
 *
 * Variable fournie par CategorieControleur::liste() :
 *   $categories  catégories avec leur effectif
 *
 * ---------------------------------------------------------------------
 * POURQUOI CE TABLEAU N'UTILISE PAS .table DE BOOTSTRAP
 * ---------------------------------------------------------------------
 * Bootstrap propose la classe .table. Nous utilisons la nôtre,
 * .ae-tableau, pour trois raisons visibles à l'écran :
 *   - l'en-tête est en petites capitales grises sur fond légèrement
 *     teinté, au lieu d'être en gras noir ;
 *   - les lignes ne sont séparées que par un trait de 1 px très clair,
 *     sans bordure extérieure ;
 *   - le tout est enfermé dans .ae-tableau-cadre, qui arrondit les
 *     angles et fait défiler le tableau horizontalement sur petit écran
 *     (overflow-x: auto) plutôt que de laisser la page déborder.
 * C'est exactement le traitement attendu dans le style retenu.
 *
 * Classes Bootstrap tout de même employées ici :
 *   .btn .btn-sm .btn-outline-secondary   bouton de petite taille, en
 *                                         version contour.
 *   .text-end                             aligne le contenu à droite.
 *   .fw-semibold                          demi-gras.
 *   .visually-hidden                      masque un texte à l'écran mais
 *                                         le laisse lisible par les
 *                                         lecteurs d'écran. Utilisé pour
 *                                         la légende du tableau et pour
 *                                         l'en-tête de la colonne des
 *                                         boutons, qui n'a pas de titre
 *                                         visible.
 *
 * La balise <caption> est la légende normalisée d'un tableau HTML : elle
 * est annoncée avant le contenu par les lecteurs d'écran, qui savent
 * alors de quoi traite le tableau. <th scope="col"> indique que chaque
 * cellule d'en-tête décrit une colonne — sans quoi la lecture cellule par
 * cellule devient incompréhensible.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array<int, array<string, mixed>> $categories */

/* L'écriture est réservée au gérant : les boutons n'apparaissent donc que
   pour lui. Ce n'est pas la sécurité — c'est routes/web.php qui interdit
   l'accès — mais il serait absurde de proposer à une secrétaire une
   action qui se terminerait par un refus. */
$peutModifier = Authentification::aLeRole('gerant');
?>

<?php if ($peutModifier): ?>
    <?php /* .d-flex + .justify-content-end pousse le bouton à droite,
             au-dessus du tableau. */ ?>
    <div class="d-flex justify-content-end mb-3">
        <a class="btn btn-primary" href="<?= url('/categories/nouvelle') ?>">
            <?= icone('plus', 16) ?>Nouvelle catégorie
        </a>
    </div>
<?php endif; ?>

<div class="ae-tableau-cadre">
    <table class="ae-tableau">
        <caption class="visually-hidden">
            Catégories de permis, heures de conduite minimum, frais de formation
            par défaut et nombre de candidats inscrits.
        </caption>
        <thead>
            <tr>
                <th scope="col">Code</th>
                <th scope="col">Libellé</th>
                <th scope="col" class="ae-nombre">Heures minimum</th>
                <th scope="col" class="ae-nombre">Frais par défaut</th>
                <th scope="col" class="ae-nombre">Candidats</th>
                <th scope="col"><span class="visually-hidden">Détail</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $categorie): ?>
                <tr>
                    <td>
                        <span class="ae-pastille ae-pastille-accent">
                            <?= proteger($categorie['code']) ?>
                        </span>
                    </td>
                    <td class="fw-semibold"><?= proteger($categorie['libelle']) ?></td>
                    <td class="ae-nombre"><?= proteger((string) $categorie['heures_min_conduite']) ?> h</td>
                    <td class="ae-nombre"><?= proteger(montant($categorie['frais_formation_defaut'])) ?></td>
                    <td class="ae-nombre"><?= proteger((string) $categorie['nombre_candidats']) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-secondary"
                           href="<?= url('/categories/' . (int) $categorie['id']) ?>">
                            Détail
                        </a>
                        <?php if ($peutModifier): ?>
                            <?php /* aria-label nomme la catégorie : huit
                                     boutons « Modifier » identiques ne
                                     disent rien à un lecteur d'écran. */ ?>
                            <a class="btn btn-sm btn-outline-secondary"
                               href="<?= url('/categories/' . (int) $categorie['id'] . '/modifier') ?>"
                               aria-label="Modifier la catégorie <?= proteger($categorie['code']) ?>">
                                <?= icone('crayon', 15) ?>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="ae-carte mt-3">
    <h2 class="ae-carte-titre"><?= icone('information', 18) ?>Rôle de cette table</h2>
    <p class="mb-0" style="color: var(--ae-texte-moyen);">
        Les heures de conduite minimum conditionnent l'autorisation de passer
        l'examen de conduite (règle de gestion n° 2), et les frais par défaut
        servent de base au calcul du solde d'un candidat (règle n° 4). Leur
        modification est réservée au gérant : la secrétaire et les moniteurs
        consultent cette table, mais ne la modifient pas.
    </p>
</div>
