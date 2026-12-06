<?php
/**
 * Vue — état du système
 *
 * Page de diagnostic : elle montre que PHP, MariaDB et la session
 * fonctionnent ensemble. Pratique pour vérifier l'installation sur un
 * autre poste, et le jour de la soutenance.
 *
 * Variables fournies par AccueilControleur::etat() :
 *   $technique   versions et réglages du serveur
 *   $chiffres    volumétrie de la base
 *   $extensions  extensions PHP requises
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array<string, string> $technique */
/** @var array<string, mixed> $chiffres */
/** @var array<string, bool> $extensions */

$intitules = [
    'version_php'       => 'Version de PHP',
    'version_serveur'   => 'Serveur de base de données',
    'base_de_donnees'   => 'Base utilisée',
    'jeu_de_caracteres' => 'Jeu de caractères de la connexion',
    'mode_sql'          => 'Mode SQL de la session',
    'date_du_serveur'   => 'Date et heure du serveur',
];

$tables = [
    'Candidats'  => $chiffres['candidats'],
    'Moniteurs'  => $chiffres['moniteurs'],
    'Véhicules'  => $chiffres['vehicules'],
    'Séances'    => $chiffres['seances'],
    'Examens'    => $chiffres['examens'],
];
?>

<div class="row g-3">

    <div class="col-lg-7">
        <div class="ae-carte">
            <h2 class="ae-carte-titre"><?= icone('pouls', 18) ?>Environnement</h2>

            <dl class="ae-definitions">
                <?php foreach ($technique as $cle => $valeur): ?>
                    <div>
                        <dt><?= proteger($intitules[$cle] ?? $cle) ?></dt>
                        <dd><?= proteger($valeur) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="ae-carte mb-3">
            <h2 class="ae-carte-titre"><?= icone('validation', 18) ?>Extensions PHP</h2>

            <dl class="ae-definitions">
                <?php foreach ($extensions as $nom => $presente): ?>
                    <div>
                        <dt><?= proteger($nom) ?></dt>
                        <dd>
                            <?php if ($presente): ?>
                                <span class="ae-pastille ae-pastille-succes">
                                    <?= icone('validation', 13) ?>chargée
                                </span>
                            <?php else: ?>
                                <span class="ae-pastille ae-pastille-danger">
                                    <?= icone('alerte', 13) ?>absente
                                </span>
                            <?php endif; ?>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>

        <div class="ae-carte">
            <h2 class="ae-carte-titre"><?= icone('carte', 18) ?>Volumétrie de la base</h2>

            <dl class="ae-definitions">
                <?php foreach ($tables as $nom => $nombre): ?>
                    <div>
                        <dt><?= proteger($nom) ?></dt>
                        <dd class="ae-nombre"><?= proteger((string) $nombre) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>
    </div>
</div>

<div class="ae-carte mt-3">
    <h2 class="ae-carte-titre"><?= icone('information', 18) ?>Comment lire cette page</h2>
    <p class="mb-0" style="color: var(--ae-texte-moyen);">
        Si les versions et la volumétrie s'affichent, c'est que le socle complet
        fonctionne : le routeur a trouvé la page, le contrôleur a appelé le
        modèle, le modèle a interrogé MariaDB par une requête préparée, et la vue
        a affiché le résultat. Le mode SQL doit contenir
        <code>STRICT_TRANS_TABLES</code> : il garantit qu'une valeur trop longue
        est refusée au lieu d'être tronquée en silence.
    </p>
</div>
