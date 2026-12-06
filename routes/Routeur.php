<?php

declare(strict_types=1);

/**
 * Routeur — AUTO_ECOLE_G11
 *
 * Fait le lien entre une adresse demandée par le navigateur et la méthode
 * d'un contrôleur. Exemple : « GET /categories/2 » appelle la méthode
 * detail() de CategorieControleur en lui passant 2.
 *
 * Les adresses peuvent contenir des paramètres entre accolades :
 *   /categories/{id:entier}   n'accepte que des chiffres
 *   /candidats/{nom:texte}    accepte tout sauf la barre oblique
 *   /candidats/{nom}          équivalent à :texte
 *
 * Le routeur distingue deux erreurs souvent confondues :
 *   - 404 : l'adresse ne correspond à aucune route ;
 *   - 405 : l'adresse existe, mais pas avec cette méthode HTTP (par
 *     exemple un GET sur une route réservée au POST).
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class Routeur
{
    /**
     * Routes enregistrées.
     * @var array<int, array{methode: string, motif: string, action: array{0: string, 1: string}, chemin: string, acces: array<int, string>|string|null}>
     */
    private array $routes = [];

    /** Types de paramètres reconnus dans les adresses. */
    private const TYPES = [
        'entier' => '[0-9]+',
        'texte'  => '[^/]+',
    ];

    /**
     * Charge la table des routes telle qu'elle est écrite dans
     * routes/web.php :
     *   [['GET', '/', [Controleur::class, 'methode'], accès], …]
     *
     * Le quatrième élément, facultatif, décrit qui a le droit d'accéder à
     * la page (voir ControleAcces) :
     *   'public'                 accessible sans être connecté
     *   absent ou null           réservé aux utilisateurs connectés
     *   ['gerant', 'secretaire'] réservé à ces rôles
     *
     * @param array<int, array{0: string, 1: string, 2: array{0: string, 1: string}, 3?: array<int, string>|string|null}> $routes
     */
    public function charger(array $routes): void
    {
        foreach ($routes as $route) {
            $this->ajouter($route[0], $route[1], $route[2], $route[3] ?? null);
        }
    }

    /**
     * Enregistre une route.
     *
     * @param array{0: string, 1: string}    $action [nom de la classe, nom de la méthode]
     * @param array<int, string>|string|null $acces  déclaration d'autorisation
     */
    public function ajouter(
        string $methodeHttp,
        string $chemin,
        array $action,
        array|string|null $acces = null
    ): void {
        $this->routes[] = [
            'methode' => strtoupper($methodeHttp),
            'motif'   => $this->construireMotif($chemin),
            'action'  => $action,
            'chemin'  => $chemin,
            'acces'   => $acces,
        ];
    }

    /**
     * Transforme « /categories/{id:entier} » en expression régulière
     * « #^/categories/(?P<id>[0-9]+)$# ».
     */
    private function construireMotif(string $chemin): string
    {
        $chemin = '/' . trim($chemin, '/');
        $chemin = $chemin === '/' ? '/' : rtrim($chemin, '/');

        // Les points, tirets et autres caractères spéciaux du chemin sont
        // neutralisés pour qu'ils ne soient pas interprétés comme des
        // symboles d'expression régulière. preg_quote échappant aussi les
        // accolades et les deux-points, on les rétablit juste après : sans
        // cela, les paramètres {id:entier} ne seraient plus reconnus.
        $echappe = preg_quote($chemin, '#');
        $echappe = str_replace(['\{', '\}', '\:'], ['{', '}', ':'], $echappe);

        $motif = preg_replace_callback(
            '/\{([a-z_]+)(?::([a-z]+))?\}/i',
            static function (array $trouve): string {
                $nom = $trouve[1];
                $type = $trouve[2] ?? 'texte';

                if (!isset(self::TYPES[$type])) {
                    throw new InvalidArgumentException(
                        "Type de paramètre de route inconnu : « {$type} ». "
                        . 'Types acceptés : ' . implode(', ', array_keys(self::TYPES)) . '.'
                    );
                }

                return '(?P<' . $nom . '>' . self::TYPES[$type] . ')';
            },
            $echappe
        );

        return '#^' . (string) $motif . '$#';
    }

    /**
     * Cherche la route correspondant à la requête.
     *
     * @return array{action: array{0: string, 1: string}, parametres: array<string, string>, acces: array<int, string>|string|null}|null
     */
    public function resoudre(string $methodeHttp, string $chemin): ?array
    {
        foreach ($this->routes as $route) {
            if ($route['methode'] !== $methodeHttp) {
                continue;
            }

            if (preg_match($route['motif'], $chemin, $trouve) === 1) {
                // On ne garde que les paramètres nommés, pas les groupes
                // numérotés que PCRE ajoute systématiquement.
                $parametres = array_filter(
                    $trouve,
                    static fn (string|int $cle): bool => is_string($cle),
                    ARRAY_FILTER_USE_KEY
                );

                return [
                    'action'     => $route['action'],
                    'parametres' => $parametres,
                    'acces'      => $route['acces'],
                ];
            }
        }

        return null;
    }

    /**
     * Indique les méthodes HTTP acceptées par une adresse donnée.
     * Sert à répondre 405 plutôt que 404 quand l'adresse existe.
     *
     * @return array<int, string>
     */
    public function methodesAutorisees(string $chemin): array
    {
        $methodes = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['motif'], $chemin) === 1) {
                $methodes[] = $route['methode'];
            }
        }

        return array_values(array_unique($methodes));
    }

    /**
     * Exécute la route correspondant à la requête, ou affiche la page
     * d'erreur appropriée.
     */
    public function distribuer(string $methodeHttp, string $chemin): void
    {
        $route = $this->resoudre($methodeHttp, $chemin);

        if ($route === null) {
            $autorisees = $this->methodesAutorisees($chemin);
            $erreur = new ErreurControleur();

            if ($autorisees !== []) {
                header('Allow: ' . implode(', ', $autorisees));
                $erreur->methodeNonAutorisee($methodeHttp, $autorisees);
                return;
            }

            $erreur->pageIntrouvable($chemin);
            return;
        }

        // La route existe : avant d'exécuter quoi que ce soit, on vérifie
        // que l'utilisateur a le droit de voir cette page. Le filtre se
        // charge lui-même de rediriger vers la connexion ou d'afficher la
        // page 403 ; il nous dit simplement s'il faut continuer.
        if (!ControleAcces::autorise($route['acces'], $chemin)) {
            return;
        }

        [$classe, $methode] = $route['action'];

        if (!class_exists($classe)) {
            throw new RuntimeException(
                "Le contrôleur « {$classe} » est déclaré dans routes/web.php mais "
                . "le fichier app/controllers/{$classe}.php est introuvable."
            );
        }

        $controleur = new $classe();

        if (!method_exists($controleur, $methode)) {
            throw new RuntimeException(
                "La méthode « {$methode}() » n'existe pas dans le contrôleur « {$classe} »."
            );
        }

        // Les paramètres de l'adresse sont passés dans l'ordre où ils
        // apparaissent dans le chemin.
        $controleur->{$methode}(...array_values($route['parametres']));
    }
}
