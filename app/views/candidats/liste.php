<?php
/**
 * Vue — liste des candidats
 *
 * Variables fournies par CandidatControleur::liste() :
 *   $candidats    lignes de la page affichée
 *   $pagination   tableau renvoyé par Modele::paginer()
 *   $categories   catégories de permis, pour le filtre
 *   $recherche    texte cherché, pour le réafficher dans la case
 *   $idCategorie  catégorie filtrée, 0 si aucune
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP UTILISÉES ICI, ET POURQUOI
 * ---------------------------------------------------------------------
 * LA BARRE D'OUTILS
 *   .row .g-2            une ligne de la grille Bootstrap, avec 0,5 rem
 *                        de gouttière entre les colonnes. La grille
 *                        repose sur 12 colonnes : les largeurs doivent
 *                        totaliser 12 pour tenir sur une seule ligne.
 *   .col-12 .col-sm-6 .col-lg-5
 *                        la case de recherche occupe toute la largeur sur
 *                        téléphone (12/12), la moitié à partir de 576 px,
 *                        5/12 à partir de 992 px. C'est ainsi que
 *                        Bootstrap gère l'adaptation à la taille de
 *                        l'écran : une classe par palier, du plus petit
 *                        au plus grand, et chaque palier s'applique
 *                        aussi aux écrans plus larges tant qu'une autre
 *                        classe ne le remplace pas.
 *   .input-group         colle une icône, une case de saisie et un bouton
 *                        en un seul bloc aux angles arrondis, sans
 *                        espace entre eux.
 *   .input-group-text    la partie décorative du groupe (ici la loupe) :
 *                        même hauteur et même bordure que la case.
 *   .form-control        la case de saisie : hauteur, bordure, anneau de
 *                        focus. Repeinte aux couleurs du projet dans
 *                        style.css, section 7.
 *   .form-select         la liste déroulante, avec le chevron dessiné en
 *                        fond plutôt que la flèche du système.
 *   .btn .btn-primary    bouton d'action principale, rempli de la
 *                        couleur d'accent.
 *   .btn-outline-secondary  bouton secondaire, en version contour.
 *   .btn-sm              version compacte, utilisée dans les tableaux.
 *   .w-100               width: 100 %, pour que les boutons occupent
 *                        toute leur colonne sur téléphone.
 *   .d-flex .gap-2       met deux éléments côte à côte avec 0,5 rem
 *                        d'écart.
 *   .ms-auto             margin-left: auto — pousse l'élément à droite
 *                        dans un conteneur flex. « ms » = margin start,
 *                        qui devient margin-right dans une langue écrite
 *                        de droite à gauche.
 *   .text-nowrap         empêche un libellé de se couper en deux lignes.
 *   .text-end            aligne le contenu à droite (colonne des boutons).
 *   .fw-semibold         demi-gras.
 *   .visually-hidden     masque à l'écran, laisse lisible par un lecteur
 *                        d'écran. Employé pour les étiquettes de
 *                        formulaire déjà évidentes visuellement, et pour
 *                        la légende du tableau.
 *
 * Le tableau utilise .ae-tableau et non .table de Bootstrap : en-tête en
 * petites capitales grises, lignes séparées par un trait de 1 px, cadre
 * aux angles arrondis qui défile horizontalement sur petit écran.
 *
 * ---------------------------------------------------------------------
 * POURQUOI LE FILTRE EST-IL UN FORMULAIRE GET ?
 * ---------------------------------------------------------------------
 * Parce qu'une recherche ne modifie rien : elle doit pouvoir être mise
 * en favori, partagée et rechargée. Les critères apparaissent donc dans
 * l'adresse (?recherche=hama&categorie=2), ce qui permet aussi à la
 * pagination de les conserver d'une page à l'autre.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array<int, array<string, mixed>> $candidats */
/** @var array<string, mixed> $pagination */
/** @var array<int, array<string, mixed>> $categories */
/** @var string $recherche */
/** @var int $idCategorie */

/* Les boutons d'écriture n'apparaissent que pour les rôles qui y ont
   droit. Attention : ce n'est pas une sécurité — c'est routes/web.php
   qui interdit l'accès. Ici, on évite simplement de proposer à un
   moniteur une action qu'il ne pourrait pas mener à bien. */
$peutModifier = Authentification::aLeRole('gerant', 'secretaire');

$filtreActif = $recherche !== '' || $idCategorie > 0;
?>

<div class="ae-carte mb-3">
    <form method="get" action="<?= url('/candidats') ?>" class="row g-2 align-items-end">

        <div class="col-12 col-sm-6 col-lg-5">
            <label class="form-label" for="recherche">Rechercher un candidat</label>
            <div class="input-group">
                <span class="input-group-text"><?= icone('loupe', 16) ?></span>
                <input type="search"
                       class="form-control"
                       id="recherche"
                       name="recherche"
                       value="<?= proteger($recherche) ?>"
                       maxlength="60"
                       placeholder="Nom, prénom ou téléphone">
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <label class="form-label" for="categorie">Catégorie</label>
            <select class="form-select" id="categorie" name="categorie">
                <option value="0">Toutes les catégories</option>
                <?php foreach ($categories as $categorie): ?>
                    <?php /* selected rouvre la liste sur le choix précédent :
                             sans cela, le filtre semblerait oublié après
                             le rechargement de la page. */ ?>
                    <option value="<?= (int) $categorie['id'] ?>"
                        <?= (int) $categorie['id'] === $idCategorie ? 'selected' : '' ?>>
                        <?= proteger($categorie['code'] . ' — ' . $categorie['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12 col-lg-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <?= icone('loupe', 16) ?>Filtrer
                </button>

                <?php if ($filtreActif): ?>
                    <a class="btn btn-outline-secondary text-nowrap"
                       href="<?= url('/candidats') ?>">
                        <?= icone('croix', 16) ?>Tout afficher
                    </a>
                <?php endif; ?>

                <?php if ($peutModifier): ?>
                    <a class="btn btn-primary ms-auto text-nowrap"
                       href="<?= url('/candidats/nouveau') ?>">
                        <?= icone('plus', 16) ?>Nouveau candidat
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<?php if ($candidats === []): ?>
    <?php /* État vide. Une liste vide sans explication laisse croire à une
             panne : on dit ce qui s'est passé et ce qu'on peut faire. */ ?>
    <div class="ae-carte ae-vide">
        <?= icone('personnes', 32, 'ae-vide-icone') ?>
        <p class="fw-semibold mb-1">
            <?= $filtreActif
                ? 'Aucun candidat ne correspond à ces critères.'
                : "Aucun candidat n'est encore inscrit." ?>
        </p>
        <p class="mb-3">
            <?= $filtreActif
                ? 'Essayez un autre nom, ou retirez le filtre de catégorie.'
                : "La liste se remplira au fur et à mesure des inscriptions." ?>
        </p>
        <?php if ($filtreActif): ?>
            <a class="btn btn-outline-secondary" href="<?= url('/candidats') ?>">
                <?= icone('croix', 16) ?>Tout afficher
            </a>
        <?php elseif ($peutModifier): ?>
            <a class="btn btn-primary" href="<?= url('/candidats/nouveau') ?>">
                <?= icone('plus', 16) ?>Inscrire le premier candidat
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>

    <div class="ae-tableau-cadre">
        <table class="ae-tableau">
            <caption class="visually-hidden">
                Candidats inscrits : nom, catégorie de permis, téléphone, date
                d'inscription, frais de formation, montant réglé et solde
                restant dû.
            </caption>
            <thead>
                <tr>
                    <th scope="col">Candidat</th>
                    <th scope="col">Catégorie</th>
                    <th scope="col">Téléphone</th>
                    <th scope="col">Inscription</th>
                    <th scope="col" class="ae-nombre">Frais</th>
                    <th scope="col" class="ae-nombre">Réglé</th>
                    <th scope="col" class="ae-nombre">Solde</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($candidats as $candidat): ?>
                    <?php
                    /* Le solde est calculé avec bcsub, qui soustrait deux
                       nombres décimaux écrits sous forme de chaînes. En
                       virgule flottante, 300000.00 - 300000.00 peut donner
                       0.0000000001, et le candidat paraîtrait devoir
                       encore de l'argent. */
                    $solde = bcsub(
                        (string) $candidat['frais_formation'],
                        (string) $candidat['total_paye'],
                        2
                    );

                    /* bccomp renvoie 0 si les deux nombres sont égaux :
                       c'est la bonne façon de tester « solde nul ». */
                    $solderegle = bccomp($solde, '0.00', 2) <= 0;
                    ?>
                    <tr>
                        <td class="fw-semibold">
                            <a class="ae-carte-lien"
                               href="<?= url('/candidats/' . (int) $candidat['id']) ?>">
                                <?= proteger($candidat['prenom'] . ' ' . $candidat['nom']) ?>
                            </a>
                        </td>
                        <td>
                            <span class="ae-pastille ae-pastille-accent">
                                <?= proteger($candidat['code_categorie']) ?>
                            </span>
                        </td>
                        <td class="text-nowrap"><?= proteger($candidat['telephone']) ?></td>
                        <td class="text-nowrap"><?= proteger(dateFr($candidat['date_inscription'])) ?></td>
                        <td class="ae-nombre"><?= proteger(montant($candidat['frais_formation'], false)) ?></td>
                        <td class="ae-nombre"><?= proteger(montant($candidat['total_paye'], false)) ?></td>
                        <td class="ae-nombre">
                            <?php if ($solderegle): ?>
                                <span class="ae-pastille ae-pastille-succes">
                                    <?= icone('validation', 13) ?>à jour
                                </span>
                            <?php else: ?>
                                <span class="ae-montant-du"><?= proteger(montant($solde, false)) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary"
                               href="<?= url('/candidats/' . (int) $candidat['id']) ?>">
                                Fiche
                            </a>
                            <?php if ($peutModifier): ?>
                                <?php /* aria-label décrit le bouton pour un
                                         lecteur d'écran : « Modifier » seul,
                                         répété huit fois dans la page, ne dit
                                         pas de qui il s'agit. */ ?>
                                <a class="btn btn-sm btn-outline-secondary"
                                   href="<?= url('/candidats/' . (int) $candidat['id'] . '/modifier') ?>"
                                   aria-label="Modifier <?= proteger($candidat['prenom'] . ' ' . $candidat['nom']) ?>">
                                    <?= icone('crayon', 15) ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php require RACINE . '/app/views/gabarit/pagination.php'; ?>
<?php endif; ?>
