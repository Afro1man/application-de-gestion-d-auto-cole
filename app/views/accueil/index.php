<?php
/**
 * Vue — page d'accueil
 *
 * Variables fournies par AccueilControleur::index() :
 *   $chiffres   chiffres clés de l'auto-école
 *   $reussite   taux de réussite par type d'examen
 *   $categories catégories de permis avec leur effectif
 *
 * ---------------------------------------------------------------------
 * LA GRILLE DE BOOTSTRAP, UTILISÉE PARTOUT DANS CETTE PAGE
 * ---------------------------------------------------------------------
 * Bootstrap découpe la largeur disponible en 12 colonnes. On déclare
 * combien de douzièmes un bloc occupe, et à partir de quelle taille
 * d'écran.
 *
 *   .row        ouvre une ligne de la grille.
 *   .g-3        « gutter » : l'espace entre les colonnes, ici 1 rem.
 *               Il est obtenu par des marges intérieures sur les
 *               colonnes, compensées par une marge négative sur la
 *               ligne : les blocs des deux bords restent donc alignés
 *               sur le reste de la page.
 *   .col-6      6 douzièmes, soit la moitié, à TOUTES les tailles
 *               d'écran, y compris les plus petites.
 *   .col-lg-3   3 douzièmes (un quart) à partir de 992 px.
 *   .col-sm-6   la moitié à partir de 576 px.
 *   .col-xl-3   un quart à partir de 1200 px.
 *
 * Les points de rupture se cumulent et s'appliquent « à partir de » :
 * col-6 col-lg-3 veut donc dire « deux tuiles par ligne sur téléphone,
 * quatre sur ordinateur ». Tout le responsive de cette page tient dans
 * ces deux classes — aucune media query n'a été écrite.
 *
 * Autres classes utilisées ici :
 *   .mb-4 .mb-3 .mb-2 .mb-1 .mb-0   marge basse, de 1,5 rem à 0.
 *   .ps-3                           marge intérieure gauche (padding-start),
 *                                   pour décaler la liste numérotée.
 *   .d-flex .align-items-center     conteneur flex, éléments centrés
 *   .justify-content-between        verticalement et repoussés aux deux
 *                                   extrémités.
 *   .fw-semibold .fw-normal         graisse du texte.
 *   .text-uppercase                 texte en capitales.
 *   .h6                             donne à un titre la taille d'un h6
 *                                   sans changer son niveau dans le
 *                                   document : la hiérarchie h1 → h2
 *                                   reste correcte pour les lecteurs
 *                                   d'écran, seule l'apparence change.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array<string, mixed> $chiffres */
/** @var array<int, array<string, mixed>> $reussite */
/** @var array<int, array<string, mixed>> $categories */

$tuiles = [
    ['Candidats',   'personnes', (string) $chiffres['candidats'],
        $chiffres['candidats_en_cours'] . ' en formation'],
    ['Moniteurs',   'personnes', (string) $chiffres['moniteurs'],
        'Équipe pédagogique'],
    ['Véhicules',   'voiture',   (string) $chiffres['vehicules'],
        'Parc de l\'auto-école'],
    ['Séances',     'calendrier', (string) $chiffres['seances'],
        $chiffres['seances_a_venir'] . ' à venir'],
];
?>

<!-- Chiffres clés -->
<div class="row g-3 mb-4">
    <?php foreach ($tuiles as [$intitule, $symbole, $valeur, $detail]): ?>
        <div class="col-6 col-lg-3">
            <div class="ae-tuile">
                <span class="ae-tuile-intitule">
                    <?= icone($symbole, 15) ?><?= proteger($intitule) ?>
                </span>
                <span class="ae-tuile-valeur"><?= proteger($valeur) ?></span>
                <span class="ae-tuile-detail"><?= proteger($detail) ?></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">

    <!-- Encaissements et réussite -->
    <div class="col-lg-5">
        <div class="ae-carte">
            <h2 class="ae-carte-titre"><?= icone('argent', 18) ?>Activité</h2>

            <dl class="ae-definitions">
                <div>
                    <dt>Total encaissé</dt>
                    <dd><?= proteger(montant($chiffres['total_encaisse'])) ?></dd>
                </div>
                <div>
                    <dt>Examens organisés</dt>
                    <dd><?= proteger((string) $chiffres['examens']) ?></dd>
                </div>
                <?php foreach ($reussite as $ligne): ?>
                    <div>
                        <dt>Réussite — examen <?= proteger($ligne['type']) ?></dt>
                        <dd>
                            <?= proteger((string) $ligne['taux']) ?> %
                            <span class="ae-tuile-detail">
                                (<?= proteger((string) $ligne['nombre_admis']) ?>/<?= proteger((string) $ligne['nombre_resultats']) ?>)
                            </span>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>
    </div>

    <!-- Règles de gestion -->
    <div class="col-lg-7">
        <div class="ae-carte">
            <h2 class="ae-carte-titre"><?= icone('validation', 18) ?>Règles de gestion appliquées</h2>

            <ol class="mb-0 ps-3">
                <li class="mb-2">
                    Un moniteur, un véhicule ou un candidat ne peut pas avoir deux
                    séances sur le même créneau horaire.
                </li>
                <li class="mb-2">
                    L'examen de conduite n'est autorisé qu'avec le code obtenu
                    <strong>et</strong> le nombre minimum d'heures de conduite effectuées.
                </li>
                <li class="mb-2">
                    Ce nombre d'heures minimum est paramétrable, avec une valeur par
                    défaut propre à chaque catégorie de permis.
                </li>
                <li class="mb-0">
                    L'inscription à un examen est bloquée tant que le solde du
                    candidat n'est pas entièrement réglé.
                </li>
            </ol>
        </div>
    </div>
</div>

<!-- Catégories de permis -->
<h2 class="h6 text-uppercase mb-3" style="color: var(--ae-texte-doux); letter-spacing: .05em;">
    Catégories de permis
</h2>

<div class="row g-3">
    <?php foreach ($categories as $categorie): ?>
        <div class="col-sm-6 col-xl-3">
            <a class="ae-carte ae-carte-lien" href="<?= url('/categories/' . (int) $categorie['id']) ?>">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="ae-pastille ae-pastille-accent">
                        Permis <?= proteger($categorie['code']) ?>
                    </span>
                    <?= icone('fleche', 16) ?>
                </div>

                <p class="mb-2 fw-semibold"><?= proteger($categorie['libelle']) ?></p>

                <p class="mb-1 ae-tuile-detail">
                    <?= proteger((string) $categorie['heures_min_conduite']) ?> h de conduite minimum
                </p>
                <p class="mb-0 ae-tuile-detail">
                    <?= proteger(montant($categorie['frais_formation_defaut'])) ?>
                    ·
                    <?= proteger((string) $categorie['nombre_candidats']) ?> candidat<?= (int) $categorie['nombre_candidats'] > 1 ? 's' : '' ?>
                </p>
            </a>
        </div>
    <?php endforeach; ?>
</div>
