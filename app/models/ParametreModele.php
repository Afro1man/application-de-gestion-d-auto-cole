<?php

declare(strict_types=1);

/**
 * Modèle des paramètres de l'auto-école — AUTO_ECOLE_G11
 *
 * Lit la table Configuration, qui contient les réglages modifiables par
 * le gérant : nom de l'auto-école, monnaie, heures d'ouverture, note
 * minimale d'admission, nombre d'éléments par page…
 *
 * ---------------------------------------------------------------------
 * POURQUOI UNE TABLE PLUTÔT QUE DES CONSTANTES DANS LE CODE ?
 * ---------------------------------------------------------------------
 * Parce que ces valeurs appartiennent à l'auto-école, pas au programme.
 * Si la note d'admission passait de 12 à 10, il faudrait sinon modifier
 * un fichier PHP et le redéployer ; avec une table, le gérant change une
 * ligne. C'est la différence entre un réglage métier et un réglage
 * technique — ces derniers (identifiants de la base, mode débogage)
 * restent dans config/config.php, qui n'est pas versionné.
 *
 * ---------------------------------------------------------------------
 * POURQUOI UN CACHE STATIQUE ?
 * ---------------------------------------------------------------------
 * Ces valeurs sont lues un peu partout : la pagination de chaque liste,
 * l'affichage de chaque montant, les règles de gestion. Sans précaution,
 * une seule page déclencherait des dizaines de SELECT identiques. La
 * table entière est donc chargée une fois par requête HTTP et conservée
 * dans une propriété statique. PHP repart de zéro à chaque requête : le
 * cache ne risque donc jamais d'être périmé d'une page à l'autre, et une
 * modification faite par le gérant est visible immédiatement.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class ParametreModele extends Modele
{
    protected string $table = 'Configuration';

    /**
     * Tous les paramètres, chargés une seule fois.
     * null tant que la table n'a pas été lue.
     *
     * @var array<string, string>|null
     */
    private static ?array $cache = null;

    /**
     * Valeur d'un paramètre, sous forme de chaîne.
     * $defaut est renvoyé si la clé est absente — l'application continue
     * de fonctionner même sur une base dont la table Configuration
     * n'aurait pas été remplie.
     *
     * Pourquoi « lire » et non « valeur » ? Parce que la classe mère
     * Modele possède déjà une méthode valeur(), qui renvoie la première
     * colonne de la première ligne d'une requête, et qui n'est pas
     * statique. PHP refuse qu'une classe fille transforme une méthode
     * d'instance en méthode statique : « Cannot make non static method
     * Modele::valeur() static ». L'erreur est levée au chargement de la
     * classe, donc avant toute exécution — un nom différent est la seule
     * issue propre.
     */
    public static function lire(string $cle, string $defaut = ''): string
    {
        return self::tousLesParametres()[$cle] ?? $defaut;
    }

    /** Valeur d'un paramètre numérique (nombre d'éléments par page, note…). */
    public static function entier(string $cle, int $defaut = 0): int
    {
        $valeur = self::lire($cle);

        return is_numeric($valeur) ? (int) $valeur : $defaut;
    }

    /**
     * Paramètre de type oui/non. La base stocke « 1 » ou « 0 » : c'est le
     * cas de solde_exige_pour_examen, qui commande la règle de gestion
     * n° 4.
     */
    public static function actif(string $cle, bool $defaut = false): bool
    {
        $valeur = self::lire($cle);

        return $valeur === '' ? $defaut : $valeur === '1';
    }

    /**
     * Charge la table au premier appel, puis se contente du cache.
     *
     * @return array<string, string>
     */
    private static function tousLesParametres(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $modele = new self();

        $cache = [];

        foreach ($modele->lignes('SELECT cle, valeur FROM Configuration') as $ligne) {
            $cache[(string) $ligne['cle']] = (string) $ligne['valeur'];
        }

        return self::$cache = $cache;
    }

    /**
     * Vide le cache. Utile dès que le gérant pourra modifier ces valeurs
     * depuis l'interface : la page de confirmation doit afficher les
     * nouveaux réglages, pas ceux lus en début de requête.
     */
    public static function oublierLeCache(): void
    {
        self::$cache = null;
    }

    /**
     * Tous les paramètres, pour la future page de réglages du gérant.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toutesLesLignes(): array
    {
        return $this->lignes(
            'SELECT cle, valeur, libelle FROM Configuration ORDER BY cle'
        );
    }
}
