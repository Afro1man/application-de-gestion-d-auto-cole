<?php

declare(strict_types=1);

/**
 * Modèle de base — AUTO_ECOLE_G11
 *
 * Classe mère de tous les modèles. Elle fournit la connexion PDO et les
 * opérations communes : lire, compter, insérer, modifier, supprimer,
 * paginer. Les modèles concrets (CandidatModele, SeanceModele…) n'écrivent
 * donc que les requêtes propres à leur métier.
 *
 * Règle appliquée partout : toute valeur venant de l'utilisateur passe par
 * une requête préparée (:parametre). Les noms de tables et de colonnes,
 * eux, ne peuvent pas être paramétrés par PDO ; ils ne proviennent jamais
 * du navigateur mais uniquement du code des modèles, et les méthodes qui
 * les acceptent vérifient leur format.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

abstract class Modele
{
    protected PDO $pdo;

    /** Nom de la table principale du modèle (défini par la classe fille). */
    protected string $table = '';

    /** Nom de la clé primaire. */
    protected string $cle = 'id';

    public function __construct()
    {
        $this->pdo = BaseDeDonnees::connexion();
    }

    // -----------------------------------------------------------------
    // Exécution des requêtes
    // -----------------------------------------------------------------

    /**
     * Prépare et exécute une requête.
     *
     * @param array<string, mixed> $parametres
     */
    protected function executer(string $sql, array $parametres = []): PDOStatement
    {
        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);

        return $requete;
    }

    /**
     * Toutes les lignes d'une requête.
     *
     * @param array<string, mixed> $parametres
     * @return array<int, array<string, mixed>>
     */
    protected function lignes(string $sql, array $parametres = []): array
    {
        return $this->executer($sql, $parametres)->fetchAll();
    }

    /**
     * La première ligne d'une requête, ou null si aucun résultat.
     *
     * @param array<string, mixed> $parametres
     * @return array<string, mixed>|null
     */
    protected function ligne(string $sql, array $parametres = []): ?array
    {
        $ligne = $this->executer($sql, $parametres)->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * La première colonne de la première ligne (COUNT, SUM, MAX…).
     *
     * @param array<string, mixed> $parametres
     */
    protected function valeur(string $sql, array $parametres = []): mixed
    {
        $valeur = $this->executer($sql, $parametres)->fetchColumn();

        return $valeur === false ? null : $valeur;
    }

    // -----------------------------------------------------------------
    // Opérations courantes sur la table du modèle
    // -----------------------------------------------------------------

    /**
     * Toutes les lignes de la table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function tous(string $ordre = ''): array
    {
        $sql = 'SELECT * FROM ' . $this->nomDeTable();

        if ($ordre !== '') {
            $sql .= ' ORDER BY ' . $this->clauseDeTri($ordre);
        }

        return $this->lignes($sql);
    }

    /**
     * Une ligne désignée par sa clé primaire, ou null si elle n'existe pas.
     *
     * @return array<string, mixed>|null
     */
    public function trouver(int $identifiant): ?array
    {
        return $this->ligne(
            'SELECT * FROM ' . $this->nomDeTable()
            . ' WHERE ' . $this->nomDeColonne($this->cle) . ' = :id',
            [':id' => $identifiant]
        );
    }

    /** Nombre de lignes, éventuellement filtrées.
     *
     * @param array<string, mixed> $parametres
     */
    public function compter(string $condition = '', array $parametres = []): int
    {
        $sql = 'SELECT COUNT(*) FROM ' . $this->nomDeTable();

        if ($condition !== '') {
            $sql .= ' WHERE ' . $condition;
        }

        return (int) $this->valeur($sql, $parametres);
    }

    /** Indique si une ligne existe pour cette clé primaire. */
    public function existe(int $identifiant): bool
    {
        return $this->trouver($identifiant) !== null;
    }

    /**
     * Insère une ligne et renvoie son identifiant.
     *
     * @param array<string, mixed> $donnees  ['nom' => 'Hama', 'prenom' => 'Mariama']
     */
    protected function inserer(array $donnees): int
    {
        if ($donnees === []) {
            throw new InvalidArgumentException('Aucune donnée à insérer.');
        }

        $colonnes = [];
        $marqueurs = [];
        $parametres = [];

        foreach ($donnees as $colonne => $valeur) {
            $colonnes[] = $this->nomDeColonne((string) $colonne);
            $marqueurs[] = ':' . $colonne;
            $parametres[':' . $colonne] = $valeur;
        }

        $this->executer(
            'INSERT INTO ' . $this->nomDeTable()
            . ' (' . implode(', ', $colonnes) . ')'
            . ' VALUES (' . implode(', ', $marqueurs) . ')',
            $parametres
        );

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Modifie une ligne. Renvoie vrai si la requête a abouti.
     *
     * @param array<string, mixed> $donnees
     */
    protected function modifier(int $identifiant, array $donnees): bool
    {
        if ($donnees === []) {
            throw new InvalidArgumentException('Aucune donnée à modifier.');
        }

        $affectations = [];
        $parametres = [':cle_primaire' => $identifiant];

        foreach ($donnees as $colonne => $valeur) {
            $affectations[] = $this->nomDeColonne((string) $colonne) . ' = :' . $colonne;
            $parametres[':' . $colonne] = $valeur;
        }

        $requete = $this->executer(
            'UPDATE ' . $this->nomDeTable()
            . ' SET ' . implode(', ', $affectations)
            . ' WHERE ' . $this->nomDeColonne($this->cle) . ' = :cle_primaire',
            $parametres
        );

        return $requete->rowCount() >= 0;
    }

    /**
     * Supprime une ligne. Renvoie vrai si une ligne a bien été supprimée.
     *
     * Les contraintes ON DELETE RESTRICT de la base peuvent refuser la
     * suppression (par exemple un moniteur qui a des séances) : l'exception
     * PDO est alors transmise au contrôleur, qui affiche un message clair.
     */
    public function supprimer(int $identifiant): bool
    {
        $requete = $this->executer(
            'DELETE FROM ' . $this->nomDeTable()
            . ' WHERE ' . $this->nomDeColonne($this->cle) . ' = :id',
            [':id' => $identifiant]
        );

        return $requete->rowCount() === 1;
    }

    // -----------------------------------------------------------------
    // Transactions
    // -----------------------------------------------------------------

    /**
     * Exécute plusieurs écritures en une seule transaction : soit tout
     * réussit, soit rien n'est enregistré. Indispensable par exemple pour
     * créer un candidat et son compte utilisateur ensemble.
     */
    protected function dansUneTransaction(callable $operations): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $resultat = $operations();
            $this->pdo->commit();

            return $resultat;
        } catch (Throwable $erreur) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $erreur;
        }
    }

    // -----------------------------------------------------------------
    // Contrôle des identifiants SQL
    // -----------------------------------------------------------------

    /** Nom de la table, protégé par des accents graves. */
    protected function nomDeTable(): string
    {
        if ($this->table === '') {
            throw new LogicException(
                'Le modèle ' . static::class . ' doit indiquer sa table '
                . 'dans la propriété $table.'
            );
        }

        return $this->nomDeColonne($this->table);
    }

    /**
     * Vérifie qu'un nom de table ou de colonne est bien un identifiant
     * simple, puis le protège. Cette méthode est une ceinture de sécurité :
     * ces noms viennent du code du projet, jamais du navigateur.
     */
    protected function nomDeColonne(string $nom): string
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $nom) !== 1) {
            throw new InvalidArgumentException(
                "Identifiant SQL refusé : « {$nom} »."
            );
        }

        return '`' . $nom . '`';
    }

    /**
     * Vérifie une clause de tri du type « nom ASC » ou « date DESC, heure_debut ».
     */
    protected function clauseDeTri(string $ordre): string
    {
        $morceaux = [];

        foreach (explode(',', $ordre) as $expression) {
            $expression = trim($expression);

            if ($expression === '') {
                continue;
            }

            $elements = preg_split('/\s+/', $expression) ?: [];
            $colonne = $this->nomDeColonne($elements[0]);
            $sens = strtoupper($elements[1] ?? 'ASC');

            if (!in_array($sens, ['ASC', 'DESC'], true)) {
                throw new InvalidArgumentException(
                    "Sens de tri inconnu : « {$sens} » (attendu ASC ou DESC)."
                );
            }

            $morceaux[] = $colonne . ' ' . $sens;
        }

        if ($morceaux === []) {
            throw new InvalidArgumentException('Clause de tri vide.');
        }

        return implode(', ', $morceaux);
    }
}
