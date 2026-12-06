<?php
/**
 * Vue — formulaire d'une catégorie de permis (création et modification)
 *
 * Variables fournies par CategorieControleur::afficherFormulaire() :
 *   $modification  vrai en modification, faux en création
 *   $categorie     la catégorie enregistrée, null en création
 *   $saisie        valeurs à préremplir
 *   $erreurs       champ => message
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP UTILISÉES ICI
 * ---------------------------------------------------------------------
 * Les mêmes que dans candidats/formulaire.php, où elles sont décrites en
 * détail : .form-label, .form-control, .form-select, .is-invalid,
 * .invalid-feedback, .form-text, .row/.g-3, .col-12/.col-md-*,
 * .input-group, .d-flex/.gap-2, .btn-*.
 *
 * Un rappel sur le couple le plus important : une case ne devient rouge
 * et son message n'apparaît que si la case porte .is-invalid ET qu'un
 * élément .invalid-feedback la suit. Pris séparément, ni l'un ni l'autre
 * ne produit quoi que ce soit — .invalid-feedback est en display: none
 * par défaut.
 *
 * ---------------------------------------------------------------------
 * UNE MISE EN GARDE DANS LE FORMULAIRE
 * ---------------------------------------------------------------------
 * Ce formulaire ne ressemble pas aux autres : il ne saisit pas des
 * données, il règle des paramètres dont dépendent les règles de gestion.
 * L'encadré d'avertissement est donc là à dessein, et le message de
 * confirmation du contrôleur rappelle lui aussi la portée du changement.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var bool $modification */
/** @var array<string, mixed>|null $categorie */
/** @var array<string, mixed> $saisie */
/** @var array<string, string> $erreurs */

$identifiant = $modification ? (int) $categorie['id'] : 0;

$action = $modification
    ? url('/categories/' . $identifiant)
    : url('/categories');

$valeur = static function (string $champ) use ($saisie): string {
    $brut = $saisie[$champ] ?? '';

    return $brut === null ? '' : (string) $brut;
};

$classeErreur = static function (string $champ) use ($erreurs): string {
    return isset($erreurs[$champ]) ? ' is-invalid' : '';
};

$messageErreur = static function (string $champ) use ($erreurs): string {
    if (!isset($erreurs[$champ])) {
        return '';
    }

    return '<div class="invalid-feedback">' . proteger($erreurs[$champ]) . '</div>';
};

/* Libellés usuels des quatre codes, proposés comme aide à la saisie.
   Ils viennent des données de test de l'étape 3. */
$libellesUsuels = [
    'A' => 'Motocyclettes',
    'B' => 'Véhicules légers',
    'C' => 'Poids lourds',
    'D' => 'Transport en commun',
];
?>

<div class="ae-carte">
    <form method="post" action="<?= $action ?>" class="row g-3">
        <?= champCsrf() ?>

        <div class="col-12 col-md-3">
            <label class="form-label" for="code">
                Code <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <?php /* Une liste fermée, et non une case de texte : la base
                     n'accepte que A, B, C ou D (contrainte CHECK), et le
                     code porte en plus une contrainte UNIQUE. */ ?>
            <select class="form-select<?= $classeErreur('code') ?>"
                    id="code" name="code" required>
                <option value="" disabled <?= $valeur('code') === '' ? 'selected' : '' ?>>
                    …
                </option>
                <?php foreach (CategoriePermisModele::CODES_AUTORISES as $code): ?>
                    <option value="<?= proteger($code) ?>"
                        <?= $valeur('code') === $code ? 'selected' : '' ?>>
                        <?= proteger($code) ?>
                        — <?= proteger($libellesUsuels[$code] ?? '') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $messageErreur('code') ?>
        </div>

        <div class="col-12 col-md-9">
            <label class="form-label" for="libelle">
                Libellé <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <input type="text"
                   class="form-control<?= $classeErreur('libelle') ?>"
                   id="libelle" name="libelle"
                   value="<?= proteger($valeur('libelle')) ?>"
                   required minlength="3" maxlength="60"
                   placeholder="Véhicules légers">
            <div class="form-text">
                Le nom lisible de la catégorie, affiché partout dans
                l'application. De 3 à 60 caractères.
            </div>
            <?= $messageErreur('libelle') ?>
        </div>

        <div class="col-12 col-md-6">
            <label class="form-label" for="heures_min_conduite">
                Heures de conduite minimum
                <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <div class="input-group">
                <?php /* type="number" avec min et max : le navigateur
                         affiche des flèches et refuse une lettre. La base
                         impose « between 1 and 200 » ; les mêmes bornes
                         sont écrites ici et dans le validateur. */ ?>
                <input type="number"
                       class="form-control ae-nombre<?= $classeErreur('heures_min_conduite') ?>"
                       id="heures_min_conduite" name="heures_min_conduite"
                       value="<?= proteger($valeur('heures_min_conduite')) ?>"
                       required min="1" max="200" step="1">
                <span class="input-group-text">heures</span>
                <?= $messageErreur('heures_min_conduite') ?>
            </div>
            <div class="form-text">
                Nombre d'heures qu'un candidat doit avoir effectuées pour
                être autorisé à passer l'examen de conduite.
            </div>
        </div>

        <div class="col-12 col-md-6">
            <label class="form-label" for="frais_formation_defaut">
                Frais de formation par défaut
                <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <div class="input-group">
                <input type="text"
                       class="form-control ae-nombre<?= $classeErreur('frais_formation_defaut') ?>"
                       id="frais_formation_defaut" name="frais_formation_defaut"
                       value="<?= proteger($valeur('frais_formation_defaut')) ?>"
                       required inputmode="decimal"
                       placeholder="150000">
                <span class="input-group-text">
                    <?= proteger(ParametreModele::lire('monnaie', 'FCFA')) ?>
                </span>
                <?= $messageErreur('frais_formation_defaut') ?>
            </div>
            <div class="form-text">
                Montant proposé à l'inscription d'un candidat dans cette
                catégorie. Il reste modifiable candidat par candidat.
            </div>
        </div>

        <div class="col-12">
            <?php /* .alert .alert-warning est le composant « message » de
                     Bootstrap, décliné en jaune ; .ae-alerte est notre
                     classe, qui aligne l'icône et le texte côte à côte.
                     Les deux sont déjà employées par gabarit/messages.php.
                     Pas de role="alert" ici : cet attribut fait
                     interrompre la lecture en cours par un lecteur
                     d'écran, ce qui convient à un message apparu après une
                     action, pas à un texte présent dès l'ouverture de la
                     page. */ ?>
            <div class="alert alert-warning ae-alerte mb-0">
                <?= icone('alerte', 18) ?>
                <div>
                    <strong>Ces deux valeurs commandent les règles de gestion.</strong>
                    Les heures de conduite minimum décident de qui peut passer
                    l'examen de conduite ; les frais par défaut servent de base
                    au calcul du solde d'un candidat. Un changement s'applique
                    immédiatement à tous les candidats de la catégorie.
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="d-flex flex-wrap gap-2 mt-2">
                <button type="submit" class="btn btn-primary">
                    <?= icone('validation', 16) ?>
                    <?= $modification ? 'Enregistrer les modifications' : 'Créer la catégorie' ?>
                </button>

                <a class="btn btn-outline-secondary"
                   href="<?= $modification
                       ? url('/categories/' . $identifiant)
                       : url('/categories') ?>">
                    Annuler
                </a>
            </div>

            <p class="form-text mt-2 mb-0">
                Les champs marqués d'une étoile sont obligatoires.
            </p>
        </div>
    </form>
</div>
