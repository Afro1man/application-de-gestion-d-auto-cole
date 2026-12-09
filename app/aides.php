<?php

declare(strict_types=1);

/**
 * Fonctions d'aide à l'affichage — AUTO_ECOLE_G11
 *
 * Petites fonctions utilisées partout dans les vues. Elles sont volontairement
 * courtes et sans effet de bord : leur rôle est de rendre les gabarits lisibles
 * et d'éviter que l'on oublie une protection.
 *
 * La plus importante est proteger() : tout texte venant de la base de données
 * ou d'un formulaire doit passer par elle avant d'être affiché, sinon un
 * candidat pourrait enregistrer du code JavaScript dans son nom et le faire
 * exécuter chez les autres utilisateurs (faille XSS).
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

if (!function_exists('proteger')) {
    /**
     * Échappe un texte destiné à l'affichage HTML.
     * À utiliser systématiquement : <?= proteger($candidat['nom']) ?>
     */
    function proteger(mixed $valeur): string
    {
        if ($valeur === null) {
            return '';
        }

        return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /**
     * Construit une adresse interne en tenant compte du préfixe du site.
     * url('/categories') donne « /categories » avec le serveur intégré de PHP
     * et « /AUTO_ECOLE_G11/public/categories » derrière Apache.
     */
    function url(string $chemin = '/'): string
    {
        $prefixe = defined('PREFIXE_URL') ? PREFIXE_URL : '';
        $chemin = '/' . ltrim($chemin, '/');

        return $prefixe . ($chemin === '/' ? '/' : rtrim($chemin, '/'));
    }
}

if (!function_exists('cheminActif')) {
    /**
     * Renvoie « active » si le menu pointe sur la page affichée, afin que
     * Bootstrap mette l'onglet courant en évidence.
     */
    function cheminActif(string $chemin, bool $prefixeSuffit = false): string
    {
        $courant = defined('CHEMIN_DEMANDE') ? CHEMIN_DEMANDE : '/';
        $chemin = '/' . trim($chemin, '/');
        $chemin = $chemin === '/' ? '/' : rtrim($chemin, '/');

        if ($courant === $chemin) {
            return 'active';
        }

        if ($prefixeSuffit && $chemin !== '/' && str_starts_with($courant, $chemin . '/')) {
            return 'active';
        }

        return '';
    }
}

if (!function_exists('montant')) {
    /**
     * Met en forme une somme en francs CFA : 150000.00 → « 150 000 FCFA ».
     *
     * Les montants arrivent de MariaDB sous forme de chaînes de caractères
     * (colonnes DECIMAL), ce qui préserve leur précision. La conversion en
     * nombre faite ici ne sert qu'à l'affichage : les additions de montants
     * se font en SQL (SUM) ou avec bcadd(), jamais sur des float.
     */
    function montant(mixed $valeur, bool $avecDevise = true): string
    {
        $texte = number_format((float) $valeur, 0, ',', ' ');

        return $avecDevise ? $texte . ' FCFA' : $texte;
    }
}

if (!function_exists('dateFr')) {
    /** Convertit une date SQL en date française : 2026-01-15 → 15/01/2026. */
    function dateFr(?string $date): string
    {
        if ($date === null || $date === '' || str_starts_with($date, '0000')) {
            return '—';
        }

        $objet = date_create($date);

        return $objet === false ? proteger($date) : $objet->format('d/m/Y');
    }
}

if (!function_exists('heureFr')) {
    /** Convertit une heure SQL en heure française : 08:00:00 → « 08h00 ». */
    function heureFr(?string $heure): string
    {
        if ($heure === null || $heure === '') {
            return '—';
        }

        $morceaux = explode(':', $heure);

        return isset($morceaux[1])
            ? $morceaux[0] . 'h' . $morceaux[1]
            : proteger($heure);
    }
}

if (!function_exists('champCsrf')) {
    /**
     * Champ caché à placer dans chaque formulaire qui modifie des données.
     * La vérification côté serveur est assurée par Session::jetonCsrfValide().
     */
    function champCsrf(): string
    {
        return '<input type="hidden" name="jeton_csrf" value="'
            . proteger(Session::jetonCsrf()) . '">';
    }
}

if (!function_exists('icone')) {
    /**
     * Renvoie une petite icône au format SVG, dessinée au trait.
     *
     * Les icônes sont écrites directement dans la page plutôt que chargées
     * depuis une police d'icônes en ligne : l'application reste ainsi
     * entièrement fonctionnelle sans connexion internet. Le dossier rendu
     * doit s'installer et tourner tel quel chez le correcteur, sans
     * dépendre d'un service en ligne qui pourrait être inaccessible.
     */
    function icone(string $nom, int $taille = 20, string $classe = ''): string
    {
        $dessins = [
            'maison'      => '<path d="M3 10.6 12 3.4l9 7.2"/><path d="M5.4 9.6V20.6h13.2V9.6"/><path d="M10 20.6v-5h4v5"/>',
            'carte'       => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M7 10.5h4"/><path d="M7 14h8"/>',
            'pouls'       => '<path d="M3 12h3.5l2.2-5.5 3.4 11L14.6 12H21"/>',
            'personnes'   => '<circle cx="9" cy="8" r="3.3"/><path d="M2.6 20a6.4 6.4 0 0 1 12.8 0"/><path d="M16.4 5.6a3 3 0 0 1 0 5"/><path d="M17.8 14.6A6.4 6.4 0 0 1 21.4 20"/>',
            'voiture'     => '<path d="M5.5 12.2 7.2 7.4h9.6l1.7 4.8"/><rect x="3.2" y="12.2" width="17.6" height="4.6" rx="1.6"/><circle cx="7.6" cy="18.4" r="1.4"/><circle cx="16.4" cy="18.4" r="1.4"/>',
            'calendrier'  => '<rect x="3" y="5.2" width="18" height="15.6" rx="2.5"/><path d="M8 3v4"/><path d="M16 3v4"/><path d="M3 10.4h18"/>',
            'argent'      => '<rect x="2.6" y="6" width="18.8" height="12" rx="2.5"/><circle cx="12" cy="12" r="2.8"/><path d="M6 12h.01"/><path d="M18 12h.01"/>',
            'diplome'     => '<path d="M3 7.6 12 4l9 3.6-9 3.6z"/><path d="M7 10.2v3.9c0 1.7 2.2 3 5 3s5-1.3 5-3v-3.9"/>',
            'menu'        => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
            'soleil'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2.4v2.2"/><path d="M12 19.4v2.2"/><path d="M2.4 12h2.2"/><path d="M19.4 12h2.2"/><path d="m5.2 5.2 1.6 1.6"/><path d="m17.2 17.2 1.6 1.6"/><path d="m18.8 5.2-1.6 1.6"/><path d="m6.8 17.2-1.6 1.6"/>',
            'lune'        => '<path d="M20.4 14.8A8.6 8.6 0 0 1 9.2 3.6 8.6 8.6 0 1 0 20.4 14.8Z"/>',
            'fleche'      => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
            'validation'  => '<circle cx="12" cy="12" r="8.8"/><path d="m8.2 12.4 2.7 2.7 5-5.6"/>',
            'alerte'      => '<path d="M12 4.2 2.9 19.8h18.2z"/><path d="M12 10v4.2"/><path d="M12 17.2h.01"/>',
            'information' => '<circle cx="12" cy="12" r="8.8"/><path d="M12 11.2v5.6"/><path d="M12 7.8h.01"/>',
            'boussole'    => '<circle cx="12" cy="12" r="8.8"/><path d="m15.2 8.8-2.4 4.8-4.8 2.4 2.4-4.8z"/>',
            // Porte avec une flèche vers l'extérieur : la déconnexion.
            'sortie'      => '<path d="M14 4.2h4.2a1.8 1.8 0 0 1 1.8 1.8v12a1.8 1.8 0 0 1-1.8 1.8H14"/><path d="m9 8-4 4 4 4"/><path d="M5 12h10"/>',
            // Cadenas : les pages protégées et la page de connexion.
            'cadenas'     => '<rect x="4.5" y="10.5" width="15" height="9.5" rx="2.2"/><path d="M8.2 10.5V7.8a3.8 3.8 0 0 1 7.6 0v2.7"/>',
            // Icônes des opérations d'un CRUD (étape 7).
            'plus'        => '<path d="M12 5v14"/><path d="M5 12h14"/>',
            'crayon'      => '<path d="M16.4 4.6a2 2 0 0 1 2.8 2.8L8.6 18H5v-3.6z"/><path d="m14.6 6.4 3 3"/>',
            'poubelle'    => '<path d="M4.5 7.2h15"/><path d="M9.6 7.2V5.4a1.4 1.4 0 0 1 1.4-1.4h2a1.4 1.4 0 0 1 1.4 1.4v1.8"/><path d="M6.6 7.2l.9 11.6a1.8 1.8 0 0 0 1.8 1.6h5.4a1.8 1.8 0 0 0 1.8-1.6l.9-11.6"/><path d="M10.4 10.8v6"/><path d="M13.6 10.8v6"/>',
            'loupe'       => '<circle cx="10.8" cy="10.8" r="6.4"/><path d="m15.6 15.6 4.2 4.2"/>',
            'telephone'   => '<path d="M6.4 3.8h3l1.4 3.6-2 1.4a10.6 10.6 0 0 0 5.4 5.4l1.4-2 3.6 1.4v3a1.8 1.8 0 0 1-2 1.8A15.6 15.6 0 0 1 4.6 5.8a1.8 1.8 0 0 1 1.8-2Z"/>',
            'croix'       => '<path d="m6.4 6.4 11.2 11.2"/><path d="m17.6 6.4-11.2 11.2"/>',
            'retour'      => '<path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>',
        ];

        if (!isset($dessins[$nom])) {
            throw new InvalidArgumentException("Icône inconnue : « {$nom} ».");
        }

        return sprintf(
            '<svg class="ae-icone %s" width="%d" height="%d" viewBox="0 0 24 24" '
            . 'fill="none" stroke="currentColor" stroke-width="1.7" '
            . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" '
            . 'focusable="false">%s</svg>',
            proteger($classe),
            $taille,
            $taille,
            $dessins[$nom]
        );
    }
}

if (!function_exists('journaliserErreur')) {
    /**
     * Écrit une erreur dans storage/logs/erreurs-AAAA-MM-JJ.log.
     * Utilisée par le gestionnaire d'exceptions de public/index.php.
     */
    function journaliserErreur(Throwable $erreur): void
    {
        $dossier = RACINE . '/storage/logs';

        if (!is_dir($dossier)) {
            @mkdir($dossier, 0775, true);
        }

        $ligne = sprintf(
            "[%s] %s : %s dans %s ligne %d%s",
            date('Y-m-d H:i:s'),
            $erreur::class,
            $erreur->getMessage(),
            $erreur->getFile(),
            $erreur->getLine(),
            PHP_EOL
        );

        @file_put_contents(
            $dossier . '/erreurs-' . date('Y-m-d') . '.log',
            $ligne,
            FILE_APPEND | LOCK_EX
        );
    }
}
