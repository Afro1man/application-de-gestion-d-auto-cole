<?php
/**
 * Vue — erreur technique (code HTTP 500)
 *
 * Affichée par le gestionnaire d'exceptions de public/index.php lorsqu'une
 * erreur n'a pas pu être traitée. Cette page est volontairement autonome :
 * pas de gabarit, pas de Bootstrap, pas d'appel à la base de données ni à
 * la session. Si la panne vient justement de l'un d'eux, la page d'erreur
 * doit malgré tout s'afficher.
 *
 * En développement, le détail technique est montré pour pouvoir corriger.
 * En production, l'utilisateur ne voit qu'un message neutre : une trace
 * d'exécution renseignerait un attaquant sur l'arborescence du serveur.
 *
 * Variables fournies par le gestionnaire d'exceptions :
 *   $erreur    l'exception interceptée
 *   $detaille  vrai en environnement de développement
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var Throwable $erreur */
/** @var bool $detaille */

$echapper = static fn (string $texte): string
    => htmlspecialchars($texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Erreur technique · Auto-école G11</title>
    <style>
        :root { color-scheme: light dark; }

        body {
            margin: 0;
            padding: 2.5rem 1.25rem;
            background-color: #fafaf9;
            color: #1c1917;
            font-family: "Segoe UI", -apple-system, Roboto, Arial, sans-serif;
            font-size: 15px;
            line-height: 1.6;
        }

        .boite {
            max-width: 760px;
            margin: 0 auto;
            padding: 1.5rem 1.6rem;
            border: 1px solid #e7e5e4;
            border-radius: 14px;
            background-color: #fff;
            box-shadow: 0 1px 2px rgba(28, 25, 23, .05);
        }

        h1 { margin: 0 0 .75rem; font-size: 1.3rem; letter-spacing: -.015em; }
        p  { margin: 0 0 .9rem; }
        .discret { color: #78716c; }

        .detail {
            margin-top: 1.1rem;
            padding: .9rem 1rem;
            border: 1px solid #e7e5e4;
            border-radius: 10px;
            background-color: #f5f5f4;
            font-family: Consolas, "Courier New", monospace;
            font-size: 13px;
            overflow-x: auto;
        }

        .detail strong { color: #b91c1c; }

        .bouton {
            display: inline-block;
            margin-top: 1.1rem;
            padding: .5rem 1rem;
            border-radius: 10px;
            background-color: #ea580c;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
        }

        @media (prefers-color-scheme: dark) {
            body { background-color: #0c0a09; color: #fafaf9; }
            .boite { background-color: #1c1917; border-color: #2e2a27; }
            .detail { background-color: #262320; border-color: #2e2a27; }
            .discret { color: #a8a29e; }
        }
    </style>
</head>
<body>
    <div class="boite">
        <h1>Une erreur technique est survenue</h1>

        <p>
            L'application n'a pas pu afficher la page demandée. L'incident a été
            enregistré dans le journal des erreurs
            (<span class="discret">storage/logs/</span>).
        </p>

        <?php if ($detaille): ?>
            <p class="discret">
                Détail affiché parce que l'application est en environnement de
                développement. En production, ce bloc disparaît.
            </p>

            <div class="detail">
                <strong><?= $echapper($erreur::class) ?></strong><br>
                <?= $echapper($erreur->getMessage()) ?><br><br>
                Fichier : <?= $echapper($erreur->getFile()) ?><br>
                Ligne&nbsp;: <?= (int) $erreur->getLine() ?>
            </div>
        <?php else: ?>
            <p>
                Merci de réessayer dans un instant. Si le problème persiste,
                signalez-le au gérant de l'auto-école en précisant l'heure de
                la tentative.
            </p>
        <?php endif; ?>

        <a class="bouton" href="<?= $echapper(defined('PREFIXE_URL') ? (PREFIXE_URL . '/') : '/') ?>">
            Retour à l'accueil
        </a>
    </div>
</body>
</html>
