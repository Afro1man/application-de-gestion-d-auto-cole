<?php
/**
 * Vue — fiche d'un candidat
 *
 * Variables fournies par CandidatControleur::fiche() :
 *   $candidat   toutes les colonnes du candidat, sa catégorie, et les
 *               chiffres calculés par la base (total payé, heures de
 *               conduite, code obtenu)
 *   $solde      frais de formation moins total payé, calculé par bcsub
 *   $paiements  cinq derniers paiements
 *   $resultats  résultats d'examen, du plus récent au plus ancien
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP UTILISÉES ICI, ET POURQUOI
 * ---------------------------------------------------------------------
 *   .row .g-3             ligne de grille, gouttière de 1 rem.
 *   .col-lg-7 / .col-lg-5 à partir de 992 px, la page se partage en deux
 *                         colonnes de 7 et 5 douzièmes (total 12) ; en
 *                         dessous, les blocs s'empilent.
 *   .col-6 / .col-sm-4    les tuiles de chiffres : deux par ligne sur
 *                         téléphone, trois à partir de 576 px.
 *   .d-flex               display: flex, pour aligner les boutons.
 *   .flex-wrap            autorise le passage à la ligne sur petit écran.
 *   .gap-2                0,5 rem entre les éléments d'un conteneur flex.
 *   .justify-content-between   écarte deux éléments aux extrémités.
 *   .align-items-center   centre verticalement.
 *   .mb-0 .mb-1 .mb-2 .mb-3 .mt-3   marges verticales : 0 / 0,25 / 0,5 /
 *                         1 rem. Bootstrap numérote ses marges de 0 à 5.
 *   .btn .btn-primary .btn-outline-secondary .btn-outline-danger .btn-sm
 *                         les boutons. .btn-outline-danger est réservé à
 *                         la suppression : le rouge en contour signale le
 *                         danger sans crier, contrairement au bouton
 *                         plein.
 *   .text-nowrap          empêche la coupure d'une date ou d'un montant.
 *   .fw-semibold          demi-gras.
 *   .visually-hidden      masqué à l'écran, lu par les lecteurs d'écran.
 *
 * Les couples « intitulé / valeur » sont des listes de définitions
 * (<dl><dt><dd>) et non des tableaux : il ne s'agit pas de données à
 * deux dimensions. C'est la balise que le HTML prévoit pour cela, et les
 * lecteurs d'écran l'annoncent comme telle.
 *
 * ---------------------------------------------------------------------
 * LA SUPPRESSION : UN FORMULAIRE, PAS UN LIEN
 * ---------------------------------------------------------------------
 * Le bouton Supprimer est un <button> dans un <form method="post">, et
 * non un <a href>. Trois raisons :
 *   - un lien est appelé en GET, donc rechargeable et préchargeable par
 *     le navigateur : la fiche disparaîtrait sans que personne ne clique ;
 *   - le formulaire transporte le jeton CSRF, sans lequel le contrôleur
 *     refuse l'opération ;
 *   - l'attribut data-confirmation déclenche la question de public/js/app.js
 *     avant l'envoi. Si JavaScript est désactivé, la suppression reste
 *     possible : la protection réelle reste le jeton et le contrôle des
 *     clés étrangères, pas la boîte de dialogue.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array<string, mixed> $candidat */
/** @var string $solde */
/** @var array<int, array<string, mixed>> $paiements */
/** @var array<int, array<string, mixed>> $resultats */

$identifiant = (int) $candidat['id'];
$nomComplet = $candidat['prenom'] . ' ' . $candidat['nom'];

$peutModifier = Authentification::aLeRole('gerant', 'secretaire');

/* bccomp compare deux décimaux écrits en chaînes : 0 si égaux, -1 si le
   premier est le plus petit. Un solde nul ou négatif (trop-perçu) vaut
   « à jour ». */
$aJour = bccomp($solde, '0.00', 2) <= 0;

/* Heures de conduite effectuées sur heures exigées par la catégorie.
   heures_conduite arrive de MariaDB sous forme de chaîne décimale : ici
   la valeur sert uniquement à l'affichage et à une largeur en pourcent,
   un arrondi est donc sans conséquence. */
$heuresFaites = (float) $candidat['heures_conduite'];
$heuresExigees = (int) $candidat['heures_min_conduite'];
$avancement = $heuresExigees > 0
    ? min(100, (int) round($heuresFaites / $heuresExigees * 100))
    : 0;

/* Âge à la date d'inscription, puis âge aujourd'hui : c'est l'un des
   renseignements que la secrétaire cherche en premier sur une fiche. */
$naissance = new DateTimeImmutable((string) $candidat['date_naissance']);
$ageAujourdhui = (int) $naissance->diff(new DateTimeImmutable('today'))->format('%y');

/* Les modes de règlement sont stockés en base sous forme de codes courts
   (« especes », « cheque »), ce qui évite les accents dans les données.
   La traduction en libellés lisibles se fait ici, à l'affichage : c'est
   une affaire de présentation, pas de modèle. Deux modes seulement, comme
   décidé à l'étape 1. */
$modesDePaiement = [
    'especes' => 'Espèces',
    'cheque'  => 'Chèque',
];
?>

<?php /* Barre d'actions de la fiche. Le retour à la liste est à gauche,
         les actions qui modifient à droite : l'ordre habituel, qui évite
         de cliquer sur Supprimer en visant Retour. */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a class="btn btn-outline-secondary" href="<?= url('/candidats') ?>">
        <?= icone('retour', 16) ?>Retour à la liste
    </a>

    <?php if ($peutModifier): ?>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary"
               href="<?= url('/candidats/' . $identifiant . '/modifier') ?>">
                <?= icone('crayon', 16) ?>Modifier la fiche
            </a>

            <form method="post"
                  action="<?= url('/candidats/' . $identifiant . '/supprimer') ?>"
                  data-confirmation="Supprimer définitivement <?= proteger($nomComplet) ?> ? Ses présences et ses résultats d'examen seront supprimés avec lui. Cette action est irréversible.">
                <?= champCsrf() ?>
                <button type="submit" class="btn btn-outline-danger">
                    <?= icone('poubelle', 16) ?>Supprimer
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php /* Trois chiffres en tête de fiche : ce que la secrétaire regarde
         avant tout, sans avoir à lire la fiche entière. */ ?>
<div class="row g-3 mb-3">
    <div class="col-6 col-sm-4">
        <div class="ae-tuile">
            <span class="ae-tuile-intitule">
                <?= icone('argent', 15) ?>Reste à payer
            </span>
            <span class="ae-tuile-valeur">
                <?= $aJour ? 'Soldé' : proteger(montant($solde, false)) ?>
            </span>
            <span class="ae-tuile-detail">
                <?= proteger(montant($candidat['total_paye'], false)) ?>
                réglés sur <?= proteger(montant($candidat['frais_formation'])) ?>
            </span>
        </div>
    </div>

    <div class="col-6 col-sm-4">
        <div class="ae-tuile">
            <span class="ae-tuile-intitule">
                <?= icone('voiture', 15) ?>Heures de conduite
            </span>
            <span class="ae-tuile-valeur">
                <?= proteger(number_format($heuresFaites, 1, ',', ' ')) ?> h
            </span>
            <span class="ae-tuile-detail">
                sur <?= $heuresExigees ?> h exigées en catégorie
                <?= proteger($candidat['code_categorie']) ?>
            </span>
        </div>
    </div>

    <div class="col-12 col-sm-4">
        <div class="ae-tuile">
            <span class="ae-tuile-intitule">
                <?= icone('diplome', 15) ?>Examens
            </span>
            <span class="ae-tuile-valeur">
                <?php if ($candidat['conduite_obtenue']): ?>
                    Permis obtenu
                <?php elseif ($candidat['code_obtenu']): ?>
                    Code obtenu
                <?php else: ?>
                    En formation
                <?php endif; ?>
            </span>
            <span class="ae-tuile-detail">
                <?= count($resultats) ?> résultat<?= count($resultats) > 1 ? 's' : '' ?>
                enregistré<?= count($resultats) > 1 ? 's' : '' ?>
            </span>
        </div>
    </div>
</div>

<div class="row g-3">

    <!-- ============================================================= -->
    <!-- Colonne de gauche : identité et avancement                    -->
    <!-- ============================================================= -->
    <div class="col-lg-7">

        <div class="ae-carte mb-3">
            <h2 class="ae-carte-titre"><?= icone('personnes', 18) ?>Identité</h2>

            <dl class="ae-definitions">
                <div>
                    <dt>Nom et prénom</dt>
                    <dd class="fw-semibold"><?= proteger($nomComplet) ?></dd>
                </div>
                <div>
                    <dt>Sexe</dt>
                    <dd><?= $candidat['sexe'] === 'M' ? 'Masculin' : 'Féminin' ?></dd>
                </div>
                <div>
                    <dt>Date de naissance</dt>
                    <dd>
                        <?= proteger(dateFr($candidat['date_naissance'])) ?>
                        <span class="ae-tuile-detail">(<?= $ageAujourdhui ?> ans)</span>
                    </dd>
                </div>
                <div>
                    <dt>Téléphone</dt>
                    <dd>
                        <?php /* tel: ouvre l'application téléphone sur un
                                 mobile. rawurlencode protège l'adresse si le
                                 numéro contient des espaces ou un « + ». */ ?>
                        <a class="ae-carte-lien"
                           href="tel:<?= rawurlencode(str_replace(' ', '', (string) $candidat['telephone'])) ?>">
                            <?= icone('telephone', 14) ?><?= proteger($candidat['telephone']) ?>
                        </a>
                    </dd>
                </div>
                <div>
                    <dt>Adresse</dt>
                    <dd>
                        <?php /* Une colonne NULL n'est pas une chaîne vide :
                                 on le dit, au lieu de laisser un blanc qui
                                 ressemble à un bogue. */ ?>
                        <?= $candidat['adresse'] === null
                            ? '<span class="ae-tuile-detail">non renseignée</span>'
                            : proteger($candidat['adresse']) ?>
                    </dd>
                </div>
            </dl>
        </div>

        <div class="ae-carte">
            <h2 class="ae-carte-titre"><?= icone('pouls', 18) ?>Avancement de la formation</h2>

            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="ae-tuile-detail">
                    <?= proteger(number_format($heuresFaites, 1, ',', ' ')) ?> h
                    de conduite sur <?= $heuresExigees ?> h
                </span>
                <span class="fw-semibold"><?= $avancement ?> %</span>
            </div>

            <?php /* La largeur du remplissage est le seul style en ligne
                     admis dans le projet : elle est calculée pour chaque
                     candidat et ne peut donc pas vivre dans la feuille de
                     style. (int) garantit qu'aucune donnée de la base ne se
                     glisse dans l'attribut style.
                     role="img" + aria-label donnent à la jauge un
                     équivalent textuel : une barre colorée seule n'est pas
                     perceptible par un lecteur d'écran. */ ?>
            <div class="ae-jauge mb-3" role="img"
                 aria-label="<?= $avancement ?> pour cent des heures de conduite exigées">
                <div class="ae-jauge-remplissage" style="width: <?= (int) $avancement ?>%;"></div>
            </div>

            <dl class="ae-definitions">
                <div>
                    <dt>Catégorie de permis</dt>
                    <dd>
                        <a class="ae-carte-lien"
                           href="<?= url('/categories/' . (int) $candidat['id_categorie']) ?>">
                            <?= proteger($candidat['code_categorie'] . ' — ' . $candidat['libelle_categorie']) ?>
                        </a>
                    </dd>
                </div>
                <div>
                    <dt>Séances de code suivies</dt>
                    <dd><?= (int) $candidat['seances_code_suivies'] ?></dd>
                </div>
                <div>
                    <dt>Code de la route</dt>
                    <dd>
                        <?php if ($candidat['code_obtenu']): ?>
                            <span class="ae-pastille ae-pastille-succes">
                                <?= icone('validation', 13) ?>obtenu
                            </span>
                        <?php else: ?>
                            <span class="ae-pastille ae-pastille-info">pas encore obtenu</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt>Date d'inscription</dt>
                    <dd><?= proteger(dateFr($candidat['date_inscription'])) ?></dd>
                </div>
                <div>
                    <dt>Pièces fournies</dt>
                    <dd>
                        <?= $candidat['pieces_fournies'] === null
                            ? '<span class="ae-tuile-detail">non renseignées</span>'
                            : proteger($candidat['pieces_fournies']) ?>
                    </dd>
                </div>
                <?php if ($candidat['login_utilisateur'] !== null): ?>
                    <div>
                        <dt>Compte de consultation</dt>
                        <dd>
                            <?= proteger($candidat['login_utilisateur']) ?>
                            <?php if (!$candidat['compte_actif']): ?>
                                <span class="ae-pastille ae-pastille-danger">désactivé</span>
                            <?php endif; ?>
                        </dd>
                    </div>
                <?php endif; ?>
            </dl>
        </div>
    </div>

    <!-- ============================================================= -->
    <!-- Colonne de droite : argent et examens                         -->
    <!-- ============================================================= -->
    <div class="col-lg-5">

        <div class="ae-carte mb-3">
            <h2 class="ae-carte-titre"><?= icone('argent', 18) ?>Derniers paiements</h2>

            <?php if ($paiements === []): ?>
                <p class="mb-0 ae-tuile-detail">Aucun paiement enregistré.</p>
            <?php else: ?>
                <div class="ae-tableau-cadre">
                    <table class="ae-tableau">
                        <caption class="visually-hidden">
                            Cinq derniers paiements : date, montant, mode de
                            règlement.
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Mode</th>
                                <th scope="col" class="ae-nombre">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paiements as $paiement): ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <?= proteger(dateFr($paiement['date_paiement'])) ?>
                                    </td>
                                    <td>
                                        <?= proteger(
                                            $modesDePaiement[$paiement['type_versement']]
                                            ?? $paiement['type_versement']
                                        ) ?>
                                    </td>
                                    <td class="ae-nombre">
                                        <?= proteger(montant($paiement['montant'], false)) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <p class="mb-0 mt-2 ae-tuile-detail">
                    <?= (int) $candidat['nombre_paiements'] ?> paiement<?= (int) $candidat['nombre_paiements'] > 1 ? 's' : '' ?>
                    au total, pour <?= proteger(montant($candidat['total_paye'])) ?>.
                    <?php if (!$aJour): ?>
                        Reste <strong><?= proteger(montant($solde)) ?></strong>.
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>

        <div class="ae-carte">
            <h2 class="ae-carte-titre"><?= icone('diplome', 18) ?>Résultats d'examen</h2>

            <?php if ($resultats === []): ?>
                <p class="mb-0 ae-tuile-detail">
                    Ce candidat n'a encore passé aucun examen.
                </p>
            <?php else: ?>
                <div class="ae-tableau-cadre">
                    <table class="ae-tableau">
                        <caption class="visually-hidden">
                            Résultats d'examen : date, épreuve, note et décision.
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Épreuve</th>
                                <th scope="col" class="ae-nombre">Note</th>
                                <th scope="col">Décision</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resultats as $resultat): ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <?= proteger(dateFr($resultat['date_examen'])) ?>
                                    </td>
                                    <td><?= $resultat['type'] === 'code' ? 'Code' : 'Conduite' ?></td>
                                    <td class="ae-nombre">
                                        <?php /* La note est facultative : un
                                                 candidat absent n'en a pas. */ ?>
                                        <?= $resultat['note'] === null
                                            ? '—'
                                            : proteger(number_format((float) $resultat['note'], 1, ',', ' ')) ?>
                                    </td>
                                    <td>
                                        <?php if ($resultat['resultat'] === 'admis'): ?>
                                            <span class="ae-pastille ae-pastille-succes">
                                                <?= icone('validation', 13) ?>admis
                                            </span>
                                        <?php elseif ($resultat['resultat'] === 'ajourne'): ?>
                                            <span class="ae-pastille ae-pastille-danger">ajourné</span>
                                        <?php else: ?>
                                            <span class="ae-pastille ae-pastille-info">
                                                <?= proteger($resultat['resultat']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
