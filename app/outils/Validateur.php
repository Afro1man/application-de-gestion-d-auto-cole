<?php

declare(strict_types=1);

/**
 * Validateur de formulaire — AUTO_ECOLE_G11
 *
 * Outil commun à tous les formulaires de l'application. Il reçoit les
 * données brutes envoyées par le navigateur ($_POST), applique une suite
 * de règles, et renvoie d'un côté les valeurs nettoyées, de l'autre les
 * messages d'erreur champ par champ.
 *
 * ---------------------------------------------------------------------
 * POURQUOI VALIDER EN PHP ALORS QUE LA BASE VÉRIFIE DÉJÀ ?
 * ---------------------------------------------------------------------
 * La base de données porte des contraintes CHECK (écrites à l'étape 2) :
 * par exemple « char_length(trim(nom)) >= 2 » ou « sexe in ('M','F') ».
 * Ce sont nos garde-fous de dernier recours : même un programme boguée
 * ne peut pas y insérer n'importe quoi. Mais une contrainte violée
 * provoque une exception SQL dont le message — « CONSTRAINT
 * `candidat_chk_2` failed » — est incompréhensible pour une secrétaire.
 *
 * Cette classe tient donc le même raisonnement que la base, mais en
 * français et champ par champ : la personne voit « Le nom doit comporter
 * au moins 2 caractères. » juste sous la case concernée, et le
 * formulaire lui est réaffiché avec ce qu'elle avait déjà saisi.
 *
 * Les règles ci-dessous sont volontairement le miroir exact des
 * contraintes CHECK de creation.sql. Si l'une change, l'autre doit
 * changer aussi.
 *
 * Et la validation HTML5 (required, minlength, type="number") ?
 * Elle est présente dans les formulaires, mais elle ne compte pas comme
 * une sécurité : elle vit dans le navigateur, que n'importe qui peut
 * contourner. La fiche projet exige des vérifications « côté serveur » :
 * c'est ce fichier.
 *
 * ---------------------------------------------------------------------
 * UTILISATION
 * ---------------------------------------------------------------------
 *   $validateur = Validateur::pour($_POST)
 *       ->texte('nom', 'Le nom', 2, 50)
 *       ->choix('sexe', 'Le sexe', ['M', 'F'])
 *       ->montant('frais_formation', 'Les frais de formation');
 *
 *   if (!$validateur->estValide()) {
 *       // $validateur->erreurs() => ['nom' => 'Le nom est obligatoire.']
 *   }
 *   $valeurs = $validateur->valeurs();
 *
 * Chaque méthode renvoie $this : les règles s'enchaînent en une seule
 * expression (on parle d'interface « fluide »).
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class Validateur
{
    /** Valeur maximale d'une colonne DECIMAL(10,2) : 99 999 999,99. */
    private const MONTANT_MAXIMAL = '99999999.99';

    /** @var array<string, string> champ => message d'erreur */
    private array $erreurs = [];

    /** @var array<string, mixed> champ => valeur nettoyée, prête pour la base */
    private array $valeurs = [];

    /** @param array<string, mixed> $donnees données brutes du formulaire */
    private function __construct(private array $donnees)
    {
    }

    /** @param array<string, mixed> $donnees */
    public static function pour(array $donnees): self
    {
        return new self($donnees);
    }

    // -----------------------------------------------------------------
    // Lecture des données brutes
    // -----------------------------------------------------------------

    /**
     * Valeur brute d'un champ, ramenée à une chaîne sans espaces aux
     * extrémités. Un champ absent ou d'un type inattendu (un tableau
     * envoyé à la place d'un texte, par exemple) devient une chaîne vide.
     */
    private function brut(string $champ): string
    {
        $valeur = $this->donnees[$champ] ?? '';

        if (is_int($valeur) || is_float($valeur)) {
            $valeur = (string) $valeur;
        }

        if (!is_string($valeur)) {
            return '';
        }

        /* Vérification de l'encodage.
           Toutes les pages du projet déclarent charset=utf-8, et un
           navigateur renvoie donc de l'UTF-8. Mais une requête fabriquée
           à la main, ou un copier-coller passé par un outil mal réglé,
           peut contenir des octets invalides. MariaDB les refuserait avec
           l'erreur « Incorrect string value », qui remonterait en page
           500 : autant l'intercepter ici et le dire en français.
           mb_check_encoding répond si la chaîne est de l'UTF-8 valide. */
        if (!mb_check_encoding($valeur, 'UTF-8')) {
            $this->refuser(
                $champ,
                'Ce champ contient des caractères que le serveur ne sait pas '
                . 'lire. Retapez-le, ou recopiez-le depuis un éditeur de '
                . 'texte simple.'
            );

            return '';
        }

        // Les espaces insécables (U+00A0) arrivent par copier-coller depuis
        // un tableur ; trim() seul ne les enlève pas.
        return trim(str_replace("\u{00A0}", ' ', $valeur));
    }

    // -----------------------------------------------------------------
    // Règles
    // -----------------------------------------------------------------

    /**
     * Champ texte libre.
     *
     * @param string $libelle      intitulé tel qu'il apparaît à l'écran,
     *                             article compris : « Le nom », « L'adresse ».
     * @param int    $longueurMin  0 pour un champ facultatif sans minimum
     * @param int    $longueurMax  doit valoir la taille du VARCHAR en base
     */
    public function texte(
        string $champ,
        string $libelle,
        int $longueurMin = 0,
        int $longueurMax = 255,
        bool $obligatoire = true
    ): self {
        $valeur = $this->brut($champ);

        if ($valeur === '') {
            if ($obligatoire) {
                return $this->refuser($champ, "{$libelle} est obligatoire.");
            }

            // Un champ facultatif laissé vide devient NULL en base, et non
            // une chaîne vide : « pas d'adresse connue » n'est pas la même
            // information qu'« adresse vide ».
            $this->valeurs[$champ] = null;

            return $this;
        }

        // mb_strlen compte les caractères, strlen compte les octets. « é »
        // occupe deux octets en UTF-8 : sans mb_, « José » ferait 5.
        $longueur = mb_strlen($valeur);

        if ($longueur < $longueurMin) {
            return $this->refuser(
                $champ,
                "{$libelle} doit comporter au moins {$longueurMin} caractères "
                . "(il en compte {$longueur})."
            );
        }

        if ($longueur > $longueurMax) {
            return $this->refuser(
                $champ,
                "{$libelle} ne peut pas dépasser {$longueurMax} caractères "
                . "(il en compte {$longueur})."
            );
        }

        $this->valeurs[$champ] = $valeur;

        return $this;
    }

    /**
     * Champ dont la valeur doit figurer dans une liste fermée : le sexe,
     * le code d'une catégorie, un mode de paiement. Le navigateur propose
     * un <select>, mais rien n'empêche d'envoyer autre chose : la liste
     * est donc revérifiée ici.
     *
     * @param array<int, string> $valeursAutorisees
     * @param array<string, string> $intitules  valeur => libellé affiché
     */
    public function choix(
        string $champ,
        string $libelle,
        array $valeursAutorisees,
        bool $obligatoire = true,
        array $intitules = []
    ): self {
        $valeur = $this->brut($champ);

        if ($valeur === '') {
            if ($obligatoire) {
                return $this->refuser($champ, "{$libelle} est obligatoire.");
            }

            $this->valeurs[$champ] = null;

            return $this;
        }

        if (!in_array($valeur, $valeursAutorisees, true)) {
            // On énumère les choix possibles dans leur forme lisible
            // plutôt que les codes stockés en base.
            $lisibles = array_map(
                static fn (string $v): string => $intitules[$v] ?? $v,
                $valeursAutorisees
            );

            return $this->refuser(
                $champ,
                "{$libelle} doit être choisi parmi : " . implode(', ', $lisibles) . '.'
            );
        }

        $this->valeurs[$champ] = $valeur;

        return $this;
    }

    /** Nombre entier compris dans un intervalle. */
    public function entier(
        string $champ,
        string $libelle,
        int $minimum,
        int $maximum,
        bool $obligatoire = true
    ): self {
        $valeur = $this->brut($champ);

        if ($valeur === '') {
            if ($obligatoire) {
                return $this->refuser($champ, "{$libelle} est obligatoire.");
            }

            $this->valeurs[$champ] = null;

            return $this;
        }

        if (preg_match('/^-?[0-9]+$/', $valeur) !== 1) {
            return $this->refuser(
                $champ,
                "{$libelle} doit être un nombre entier, sans virgule "
                . "(valeur reçue : « {$valeur} »)."
            );
        }

        $nombre = (int) $valeur;

        if ($nombre < $minimum || $nombre > $maximum) {
            return $this->refuser(
                $champ,
                "{$libelle} doit être comprise entre {$minimum} et {$maximum}."
            );
        }

        $this->valeurs[$champ] = $nombre;

        return $this;
    }

    /**
     * Montant en francs CFA, destiné à une colonne DECIMAL(10,2).
     *
     * La valeur nettoyée reste une CHAÎNE de caractères, jamais un float.
     * C'est volontaire : 0,1 n'a pas d'écriture exacte en binaire, et une
     * addition de flottants finit par produire des totaux faux de
     * quelques centimes. Les montants sont additionnés par MariaDB
     * (SUM) ou par bcmath, qui calculent en décimal.
     *
     * Saisies acceptées : « 150000 », « 150 000 », « 150000,50 »,
     * « 150000.50 ». Le séparateur de milliers et la virgule française
     * sont tolérés parce que c'est ainsi que les montants s'écrivent sur
     * les reçus de l'auto-école.
     */
    public function montant(
        string $champ,
        string $libelle,
        bool $obligatoire = true
    ): self {
        $valeur = $this->brut($champ);

        if ($valeur === '') {
            if ($obligatoire) {
                return $this->refuser($champ, "{$libelle} est obligatoire.");
            }

            $this->valeurs[$champ] = null;

            return $this;
        }

        // Espaces de milliers supprimés, virgule décimale convertie en point.
        $normalise = str_replace([' ', ','], ['', '.'], $valeur);

        if (preg_match('/^[0-9]+(\.[0-9]{1,2})?$/', $normalise) !== 1) {
            return $this->refuser(
                $champ,
                "{$libelle} doit être un montant positif, avec au plus deux "
                . "décimales (exemple : 150000 ou 150000,50)."
            );
        }

        // bccomp compare deux nombres décimaux donnés sous forme de
        // chaînes, avec 2 décimales de précision : il renvoie 1 si le
        // premier est le plus grand.
        if (bccomp($normalise, self::MONTANT_MAXIMAL, 2) === 1) {
            return $this->refuser(
                $champ,
                "{$libelle} dépasse le maximum enregistrable "
                . '(99 999 999,99 FCFA).'
            );
        }

        // bcadd(x, '0', 2) ramène la valeur à exactement deux décimales
        // sans passer par un flottant : « 150000 » devient « 150000.00 ».
        $this->valeurs[$champ] = bcadd($normalise, '0', 2);

        return $this;
    }

    /**
     * Date envoyée par un <input type="date">, donc au format AAAA-MM-JJ.
     *
     * Le contrôle ne se contente pas du format : il vérifie que la date
     * existe réellement. « 2026-02-30 » a la bonne forme mais n'est pas
     * un jour du calendrier ; PHP la ramènerait au 2 mars sans rien dire.
     */
    public function date(
        string $champ,
        string $libelle,
        bool $obligatoire = true
    ): self {
        $valeur = $this->brut($champ);

        if ($valeur === '') {
            if ($obligatoire) {
                return $this->refuser($champ, "{$libelle} est obligatoire.");
            }

            $this->valeurs[$champ] = null;

            return $this;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        // Si la date saisie n'existe pas, PHP la décale ; en réécrivant la
        // date obtenue au même format, on s'aperçoit qu'elle ne correspond
        // plus à la saisie.
        if ($date === false || $date->format('Y-m-d') !== $valeur) {
            return $this->refuser(
                $champ,
                "{$libelle} n'est pas une date valide (format attendu : "
                . 'jour/mois/année).'
            );
        }

        $this->valeurs[$champ] = $valeur;

        return $this;
    }

    /**
     * Numéro de téléphone nigérien. La base impose simplement 8 chiffres
     * au minimum ; on accepte les espaces et l'indicatif « +227 », très
     * répandus dans les carnets d'adresses, mais on compte uniquement les
     * chiffres.
     */
    public function telephone(
        string $champ,
        string $libelle,
        bool $obligatoire = true
    ): self {
        $valeur = $this->brut($champ);

        if ($valeur === '') {
            if ($obligatoire) {
                return $this->refuser($champ, "{$libelle} est obligatoire.");
            }

            $this->valeurs[$champ] = null;

            return $this;
        }

        if (preg_match('/^\+?[0-9 .\-]+$/', $valeur) !== 1) {
            return $this->refuser(
                $champ,
                "{$libelle} ne doit contenir que des chiffres, éventuellement "
                . "précédés de l'indicatif « +227 »."
            );
        }

        $chiffres = preg_replace('/[^0-9]/', '', $valeur) ?? '';

        if (strlen($chiffres) < 8) {
            return $this->refuser(
                $champ,
                "{$libelle} doit comporter au moins 8 chiffres "
                . '(exemple : 96 12 34 56).'
            );
        }

        if (mb_strlen($valeur) > 20) {
            return $this->refuser(
                $champ,
                "{$libelle} ne peut pas dépasser 20 caractères."
            );
        }

        $this->valeurs[$champ] = $valeur;

        return $this;
    }

    // -----------------------------------------------------------------
    // Règles portant sur deux champs à la fois
    // -----------------------------------------------------------------

    /**
     * Vérifie qu'une date est antérieure à une autre, par exemple que la
     * date de naissance précède la date d'inscription (contrainte CHECK
     * « date_naissance < date_inscription » de la table Candidat).
     *
     * Le contrôle est sauté si l'un des deux champs a déjà été refusé :
     * inutile d'empiler un second message sur une date illisible.
     */
    public function dateAnterieure(
        string $champAvant,
        string $champApres,
        string $message
    ): self {
        $avant = $this->valeurs[$champAvant] ?? null;
        $apres = $this->valeurs[$champApres] ?? null;

        if (!is_string($avant) || !is_string($apres)) {
            return $this;
        }

        // Deux dates au format AAAA-MM-JJ se comparent directement comme
        // des chaînes : les composants vont du plus significatif au moins
        // significatif, l'ordre alphabétique est donc l'ordre du temps.
        if ($avant >= $apres) {
            return $this->refuser($champAvant, $message);
        }

        return $this;
    }

    /**
     * Vérifie un âge minimum à une date donnée. La base ne peut pas
     * exprimer cette règle : une contrainte CHECK ne sait pas ce qu'est
     * « aujourd'hui », et un candidat valide le jour de son inscription
     * ne doit pas devenir invalide avec le temps. La règle est donc
     * vérifiée ici, au moment de la saisie.
     */
    public function ageMinimum(
        string $champNaissance,
        string $champReference,
        int $ageMinimum,
        string $libelle
    ): self {
        $naissance = $this->valeurs[$champNaissance] ?? null;
        $reference = $this->valeurs[$champReference] ?? null;

        if (!is_string($naissance) || !is_string($reference)) {
            return $this;
        }

        $dateNaissance = new DateTimeImmutable($naissance);
        $dateReference = new DateTimeImmutable($reference);

        // diff() tient compte des mois et des jours : quelqu'un né le
        // 31 décembre n'a pas 18 ans le 1er janvier suivant.
        $age = (int) $dateNaissance->diff($dateReference)->format('%y');

        if ($age < $ageMinimum) {
            return $this->refuser(
                $champNaissance,
                "{$libelle} doit avoir au moins {$ageMinimum} ans à la date "
                . "d'inscription (l'âge calculé est de {$age} ans)."
            );
        }

        return $this;
    }

    // -----------------------------------------------------------------
    // Erreurs ajoutées de l'extérieur
    // -----------------------------------------------------------------

    /**
     * Permet au contrôleur ou au modèle d'ajouter une erreur que le
     * validateur ne peut pas découvrir seul, parce qu'elle demande une
     * requête : « cette catégorie de permis n'existe pas », « ce login
     * est déjà pris ».
     */
    public function ajouterErreur(string $champ, string $message): self
    {
        return $this->refuser($champ, $message);
    }

    /** Enregistre une erreur et oublie la valeur correspondante. */
    private function refuser(string $champ, string $message): self
    {
        // On ne garde que la première erreur par champ : afficher trois
        // reproches sous la même case n'aide personne.
        $this->erreurs[$champ] ??= $message;
        unset($this->valeurs[$champ]);

        return $this;
    }

    // -----------------------------------------------------------------
    // Résultat
    // -----------------------------------------------------------------

    public function estValide(): bool
    {
        return $this->erreurs === [];
    }

    /** @return array<string, string> champ => message */
    public function erreurs(): array
    {
        return $this->erreurs;
    }

    /** Nombre d'erreurs, pour le message récapitulatif en haut du formulaire. */
    public function nombreDErreurs(): int
    {
        return count($this->erreurs);
    }

    /**
     * Valeurs nettoyées, prêtes à être passées au modèle.
     *
     * @param array<int, string> $champs  pour n'en retenir que certains
     * @return array<string, mixed>
     */
    public function valeurs(array $champs = []): array
    {
        if ($champs === []) {
            return $this->valeurs;
        }

        $retenues = [];

        foreach ($champs as $champ) {
            if (array_key_exists($champ, $this->valeurs)) {
                $retenues[$champ] = $this->valeurs[$champ];
            }
        }

        return $retenues;
    }

    /**
     * Données brutes de la saisie, pour réafficher le formulaire tel que
     * la personne l'avait rempli après une erreur. On ne lui demande pas
     * de tout retaper.
     *
     * @return array<string, mixed>
     */
    public function saisie(): array
    {
        return $this->donnees;
    }
}
