<?php
/**
 * Vue — formulaire d'un candidat (création et modification)
 *
 * Un seul fichier pour les deux usages. Les champs, leurs règles et
 * leurs messages sont identiques ; seuls changent le titre, l'adresse
 * d'envoi et le bouton. Deux fichiers presque semblables finiraient par
 * se désynchroniser.
 *
 * Variables fournies par CandidatControleur::afficherFormulaire() :
 *   $modification  vrai en modification, faux en création
 *   $candidat      le candidat enregistré, null en création
 *   $saisie        valeurs à préremplir (la base, ou la saisie refusée)
 *   $erreurs       champ => message, vide si aucune erreur
 *   $categories    catégories de permis pour la liste déroulante
 *
 * ---------------------------------------------------------------------
 * CLASSES BOOTSTRAP DE FORMULAIRE, ET CE QU'ELLES FONT VRAIMENT
 * ---------------------------------------------------------------------
 *   .form-label        l'étiquette au-dessus de la case : marge basse de
 *                      0,5 rem, taille et graisse harmonisées. Elle
 *                      porte toujours un attribut « for » égal à l'« id »
 *                      de la case : cliquer sur l'étiquette place alors
 *                      le curseur dans la case, et un lecteur d'écran
 *                      annonce l'intitulé au bon moment.
 *   .form-control      case de saisie (texte, date, nombre, zone de
 *                      texte) : hauteur, bordure, anneau de focus.
 *   .form-select       liste déroulante, avec le chevron dessiné en fond
 *                      à la place de la flèche du système, pour que
 *                      Windows, macOS et Android se ressemblent.
 *   .is-invalid        à ajouter sur une case fautive : Bootstrap la
 *                      borde de rouge ET rend visible le message
 *                      .invalid-feedback qui la suit. Sans .is-invalid,
 *                      ce message reste masqué (display: none) : c'est
 *                      ce couple de classes qui porte tout le mécanisme.
 *   .invalid-feedback  le message d'erreur sous la case. Il est écrit
 *                      dans la page par PHP, après la validation côté
 *                      serveur — ce n'est pas le message du navigateur.
 *   .form-text         texte d'aide gris sous une case (« montant en
 *                      FCFA, sans espaces »).
 *   .row .g-3          grille : deux champs par ligne sur écran large,
 *                      empilés sur téléphone. .g-3 donne 1 rem de
 *                      gouttière horizontale ET verticale, ce qui espace
 *                      correctement les champs une fois empilés.
 *   .col-12 .col-md-6 .col-md-4 .col-md-8
 *                      largeurs en douzièmes à partir de 768 px. Les
 *                      largeurs d'une même ligne totalisent 12.
 *   .d-flex .gap-2 .flex-wrap .mt-4
 *                      la barre de boutons en bas du formulaire.
 *   .btn .btn-primary .btn-outline-secondary   les deux boutons.
 *   .visually-hidden   masqué à l'écran, lu par les lecteurs d'écran.
 *
 * ---------------------------------------------------------------------
 * LES ATTRIBUTS HTML5 : UN CONFORT, JAMAIS UNE SÉCURITÉ
 * ---------------------------------------------------------------------
 * required, maxlength, min, type="date" et type="tel" font réagir le
 * navigateur avant l'envoi : c'est agréable, et cela évite un aller-retour
 * au serveur pour une case oubliée. Mais ces contrôles vivent dans le
 * navigateur, que n'importe qui peut contourner (outils de développement,
 * ou une simple requête envoyée à la main). La vérification qui compte
 * est celle d'app/outils/Validateur.php, côté serveur, et celle des
 * contraintes CHECK de la base. Les trois disent la même chose, à trois
 * niveaux de confiance différents.
 *
 * novalidate n'est volontairement PAS utilisé : autant profiter de l'aide
 * du navigateur. En revanche les messages affichés après l'envoi sont
 * toujours les nôtres, en français, sous la case concernée.
 *
 * ---------------------------------------------------------------------
 * POURQUOI RÉAFFICHER LA SAISIE APRÈS UNE ERREUR ?
 * ---------------------------------------------------------------------
 * Parce que rien n'est plus décourageant qu'un formulaire de dix champs
 * vidé parce qu'un numéro de téléphone comportait sept chiffres. Les
 * valeurs refusées sont donc réinjectées dans les cases, et seul le
 * champ fautif porte un message. La fonction proteger() les échappe :
 * une saisie contenant <script> est réaffichée comme du texte, jamais
 * exécutée.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var bool $modification */
/** @var array<string, mixed>|null $candidat */
/** @var array<string, mixed> $saisie */
/** @var array<string, string> $erreurs */
/** @var array<int, array<string, mixed>> $categories */

$identifiant = $modification ? (int) $candidat['id'] : 0;

/* Adresse d'envoi : la même que celle qui a servi à afficher la fiche en
   modification, /candidats en création. Deux adresses, une seule action
   « enregistrer » — c'est la convention REST : POST sur la collection
   pour créer, POST sur la ressource pour modifier. */
$action = $modification
    ? url('/candidats/' . $identifiant)
    : url('/candidats');

/**
 * Valeur à placer dans une case : d'abord la saisie refusée, sinon la
 * valeur enregistrée, sinon vide. Une colonne NULL devient une chaîne
 * vide, qu'un champ HTML sait afficher.
 */
$valeur = static function (string $champ) use ($saisie): string {
    $brut = $saisie[$champ] ?? '';

    return $brut === null ? '' : (string) $brut;
};

/**
 * Renvoie « is-invalid » si le champ a été refusé. Appliquée sur la case,
 * cette classe la borde de rouge et révèle le message qui la suit.
 */
$classeErreur = static function (string $champ) use ($erreurs): string {
    return isset($erreurs[$champ]) ? ' is-invalid' : '';
};

/**
 * Message d'erreur du champ, dans le conteneur que Bootstrap sait
 * afficher. aria-live n'est pas nécessaire : la page vient d'être
 * rechargée, le lecteur d'écran repart du début.
 */
$messageErreur = static function (string $champ) use ($erreurs): string {
    if (!isset($erreurs[$champ])) {
        return '';
    }

    return '<div class="invalid-feedback">' . proteger($erreurs[$champ]) . '</div>';
};
?>

<div class="ae-carte">
    <form method="post" action="<?= $action ?>" class="row g-3">

        <?php /* Le jeton CSRF accompagne toute écriture. Sans lui, un site
                 malveillant pourrait faire enregistrer un candidat à
                 l'insu de la secrétaire déjà connectée, simplement en lui
                 faisant ouvrir une page qui envoie ce formulaire. Le
                 contrôleur refuse l'opération si le jeton ne correspond
                 pas à celui de la session. */ ?>
        <?= champCsrf() ?>

        <!-- ============================================================ -->
        <!-- Identité                                                     -->
        <!-- ============================================================ -->
        <div class="col-12">
            <h2 class="ae-carte-titre"><?= icone('personnes', 18) ?>Identité</h2>
        </div>

        <div class="col-12 col-md-6">
            <label class="form-label" for="nom">
                Nom <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <input type="text"
                   class="form-control<?= $classeErreur('nom') ?>"
                   id="nom" name="nom"
                   value="<?= proteger($valeur('nom')) ?>"
                   required minlength="2" maxlength="50"
                   autocomplete="family-name">
            <?= $messageErreur('nom') ?>
        </div>

        <div class="col-12 col-md-6">
            <label class="form-label" for="prenom">
                Prénom <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <input type="text"
                   class="form-control<?= $classeErreur('prenom') ?>"
                   id="prenom" name="prenom"
                   value="<?= proteger($valeur('prenom')) ?>"
                   required minlength="2" maxlength="50"
                   autocomplete="given-name">
            <?= $messageErreur('prenom') ?>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label" for="date_naissance">
                Date de naissance <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <?php /* type="date" affiche le calendrier du système et envoie
                     toujours la valeur au format AAAA-MM-JJ, quel que soit
                     l'affichage local. C'est exactement le format attendu
                     par MariaDB : aucune conversion n'est nécessaire. */ ?>
            <input type="date"
                   class="form-control<?= $classeErreur('date_naissance') ?>"
                   id="date_naissance" name="date_naissance"
                   value="<?= proteger($valeur('date_naissance')) ?>"
                   required max="<?= date('Y-m-d') ?>">
            <?= $messageErreur('date_naissance') ?>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label" for="sexe">
                Sexe <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <select class="form-select<?= $classeErreur('sexe') ?>"
                    id="sexe" name="sexe" required>
                <?php /* L'option vide porte disabled : elle sert d'invite
                         sans pouvoir être choisie, ce qui force un choix
                         explicite au lieu d'accepter « M » par défaut. */ ?>
                <option value="" disabled <?= $valeur('sexe') === '' ? 'selected' : '' ?>>
                    À préciser…
                </option>
                <option value="M" <?= $valeur('sexe') === 'M' ? 'selected' : '' ?>>
                    Masculin
                </option>
                <option value="F" <?= $valeur('sexe') === 'F' ? 'selected' : '' ?>>
                    Féminin
                </option>
            </select>
            <?= $messageErreur('sexe') ?>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label" for="telephone">
                Téléphone <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <?php /* type="tel" n'impose aucun format — il n'existe pas de
                     format universel de numéro — mais il fait apparaître le
                     pavé numérique sur un téléphone. */ ?>
            <input type="tel"
                   class="form-control<?= $classeErreur('telephone') ?>"
                   id="telephone" name="telephone"
                   value="<?= proteger($valeur('telephone')) ?>"
                   required maxlength="20"
                   placeholder="96 12 34 56"
                   autocomplete="tel">
            <div class="form-text">Au moins 8 chiffres. L'indicatif +227 est accepté.</div>
            <?= $messageErreur('telephone') ?>
        </div>

        <div class="col-12">
            <label class="form-label" for="adresse">Adresse</label>
            <input type="text"
                   class="form-control<?= $classeErreur('adresse') ?>"
                   id="adresse" name="adresse"
                   value="<?= proteger($valeur('adresse')) ?>"
                   maxlength="150"
                   placeholder="Quartier, rue, ville">
            <div class="form-text">Facultative.</div>
            <?= $messageErreur('adresse') ?>
        </div>

        <div class="col-12">
            <hr class="ae-separateur">
        </div>

        <!-- ============================================================ -->
        <!-- Inscription                                                  -->
        <!-- ============================================================ -->
        <div class="col-12">
            <h2 class="ae-carte-titre"><?= icone('carte', 18) ?>Inscription</h2>
        </div>

        <div class="col-12 col-md-6">
            <label class="form-label" for="id_categorie">
                Catégorie de permis <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <select class="form-select<?= $classeErreur('id_categorie') ?>"
                    id="id_categorie" name="id_categorie" required
                    data-frais-par-categorie>
                <option value="" disabled
                    <?= $valeur('id_categorie') === '' ? 'selected' : '' ?>>
                    À choisir…
                </option>
                <?php foreach ($categories as $categorie): ?>
                    <?php /* data-frais transporte les frais par défaut de
                             chaque catégorie : app.js s'en sert pour
                             préremplir le montant quand la case est encore
                             vide. La valeur reste vérifiée côté serveur ;
                             ce n'est qu'une aide à la saisie. */ ?>
                    <option value="<?= (int) $categorie['id'] ?>"
                            data-frais="<?= proteger((string) $categorie['frais_formation_defaut']) ?>"
                        <?= $valeur('id_categorie') === (string) $categorie['id'] ? 'selected' : '' ?>>
                        <?= proteger(
                            $categorie['code'] . ' — ' . $categorie['libelle']
                            . ' (' . $categorie['heures_min_conduite'] . ' h, '
                            . montant($categorie['frais_formation_defaut']) . ')'
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">
                Elle fixe les heures de conduite minimum et les frais par défaut.
            </div>
            <?= $messageErreur('id_categorie') ?>
        </div>

        <div class="col-12 col-md-6">
            <label class="form-label" for="date_inscription">
                Date d'inscription <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <input type="date"
                   class="form-control<?= $classeErreur('date_inscription') ?>"
                   id="date_inscription" name="date_inscription"
                   value="<?= proteger($valeur('date_inscription')) ?>"
                   required>
            <div class="form-text">
                Elle doit être postérieure à la date de naissance.
            </div>
            <?= $messageErreur('date_inscription') ?>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label" for="frais_formation">
                Frais de formation <span class="ae-obligatoire" aria-hidden="true">*</span>
                <span class="visually-hidden">(obligatoire)</span>
            </label>
            <div class="input-group">
                <input type="text"
                       class="form-control ae-nombre<?= $classeErreur('frais_formation') ?>"
                       id="frais_formation" name="frais_formation"
                       value="<?= proteger($valeur('frais_formation')) ?>"
                       required inputmode="decimal"
                       placeholder="150000">
                <?php /* La monnaie vient de la table Configuration : si
                         l'auto-école changeait de devise, rien à modifier
                         dans le code. */ ?>
                <span class="input-group-text">
                    <?= proteger(ParametreModele::lire('monnaie', 'FCFA')) ?>
                </span>
                <?= $messageErreur('frais_formation') ?>
            </div>
            <div class="form-text">
                Montant négocié avec le candidat. La catégorie choisie en
                propose un par défaut.
            </div>
        </div>

        <div class="col-12 col-md-8">
            <label class="form-label" for="pieces_fournies">Pièces fournies</label>
            <?php /* Une zone de texte plutôt qu'une liste de cases à cocher :
                     la table stocke un texte libre (« Acte de naissance,
                     4 photos, certificat de résidence »), et la liste des
                     pièces exigées varie. rows="2" suffit pour une
                     énumération courte ; maxlength reprend la taille du
                     VARCHAR(255). */ ?>
            <textarea class="form-control<?= $classeErreur('pieces_fournies') ?>"
                      id="pieces_fournies" name="pieces_fournies"
                      rows="2" maxlength="255"
                      placeholder="Acte de naissance, 4 photos, certificat de résidence…"><?= proteger($valeur('pieces_fournies')) ?></textarea>
            <div class="form-text">
                Facultatif. Notez ici ce qui manque encore au dossier.
            </div>
            <?= $messageErreur('pieces_fournies') ?>
        </div>

        <!-- ============================================================ -->
        <!-- Boutons                                                      -->
        <!-- ============================================================ -->
        <div class="col-12">
            <div class="d-flex flex-wrap gap-2 mt-2">
                <button type="submit" class="btn btn-primary">
                    <?= icone('validation', 16) ?>
                    <?= $modification ? 'Enregistrer les modifications' : 'Inscrire le candidat' ?>
                </button>

                <?php /* Annuler est un lien, pas un bouton : il ne modifie
                         rien et ramène simplement là d'où l'on vient. */ ?>
                <a class="btn btn-outline-secondary"
                   href="<?= $modification
                       ? url('/candidats/' . $identifiant)
                       : url('/candidats') ?>">
                    Annuler
                </a>
            </div>

            <p class="form-text mt-2 mb-0">
                Les champs marqués d'une étoile sont obligatoires.
            </p>
        </div>
    </form>
</div>
