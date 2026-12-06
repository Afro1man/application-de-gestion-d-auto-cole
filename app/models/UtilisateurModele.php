<?php

declare(strict_types=1);

/**
 * Modèle des comptes utilisateurs — AUTO_ECOLE_G11
 *
 * Sert à l'authentification : retrouver un compte par son identifiant de
 * connexion, vérifier son mot de passe, savoir à quel candidat ou à quel
 * moniteur il correspond.
 *
 * Le mot de passe n'est jamais stocké en clair : la base ne contient que
 * l'empreinte produite par password_hash(), qui ne permet pas de retrouver
 * le mot de passe d'origine. La vérification se fait avec
 * password_verify(), qui compare en temps constant.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class UtilisateurModele extends Modele
{
    protected string $table = 'Utilisateur';

    /**
     * Empreinte factice utilisée lorsqu'aucun compte ne correspond.
     *
     * Sans elle, une tentative sur un login inexistant répondrait beaucoup
     * plus vite qu'une tentative sur un login réel, puisque password_verify()
     * ne serait pas appelé. En mesurant ce temps, un attaquant pourrait
     * deviner quels identifiants existent. On vérifie donc toujours un mot
     * de passe, même quand il n'y a personne à authentifier.
     */
    private const EMPREINTE_FACTICE =
        '$2y$10$usesomesillystringforsalttoavoidtimingleaksAAAAAAAAAAAAAAAAAA';

    /**
     * Retrouve un compte par son identifiant de connexion, avec le nom de
     * la personne lorsqu'il s'agit d'un candidat ou d'un moniteur.
     *
     * Le gérant et les secrétaires n'ont pas de fiche dans ces tables :
     * leur nom affiché est alors leur identifiant de connexion.
     *
     * @return array<string, mixed>|null
     */
    public function trouverParLogin(string $login): ?array
    {
        return $this->ligne(
            "SELECT u.id,
                    u.login,
                    u.mot_de_passe_hash,
                    u.role,
                    u.actif,
                    c.id AS id_candidat,
                    m.id AS id_moniteur,
                    COALESCE(
                        CONCAT(c.prenom, ' ', c.nom),
                        CONCAT(m.prenom, ' ', m.nom),
                        u.login
                    ) AS nom_complet
               FROM Utilisateur u
               LEFT JOIN Candidat c ON c.id_utilisateur = u.id
               LEFT JOIN Moniteur m ON m.id_utilisateur = u.id
              WHERE u.login = :login",
            [':login' => $login]
        );
    }

    /**
     * Vérifie un mot de passe face à l'empreinte d'un compte.
     *
     * @param array<string, mixed>|null $utilisateur null si le login est inconnu
     */
    public function motDePasseValide(?array $utilisateur, string $motDePasse): bool
    {
        $empreinte = is_array($utilisateur)
            ? (string) $utilisateur['mot_de_passe_hash']
            : self::EMPREINTE_FACTICE;

        $correspond = password_verify($motDePasse, $empreinte);

        // Un compte inconnu ne peut jamais être authentifié, même dans le
        // cas improbable où l'empreinte factice correspondrait.
        return $correspond && is_array($utilisateur);
    }

    /**
     * Recalcule l'empreinte si l'algorithme recommandé par PHP a changé
     * depuis la création du compte. Transparent pour l'utilisateur : son
     * mot de passe reste le même.
     */
    public function rafraichirEmpreinteSiNecessaire(int $identifiant, string $motDePasse, string $empreinte): void
    {
        if (!password_needs_rehash($empreinte, PASSWORD_DEFAULT)) {
            return;
        }

        $this->executer(
            'UPDATE Utilisateur SET mot_de_passe_hash = :empreinte WHERE id = :id',
            [
                ':empreinte' => password_hash($motDePasse, PASSWORD_DEFAULT),
                ':id'        => $identifiant,
            ]
        );
    }

    /**
     * Crée un compte. Utilisé à l'étape 7, lors de l'inscription d'un
     * candidat ou de l'embauche d'un moniteur.
     */
    public function creer(string $login, string $motDePasse, string $role): int
    {
        return $this->inserer([
            'login'             => $login,
            'mot_de_passe_hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
            'role'              => $role,
            'actif'             => 1,
        ]);
    }

    /** Indique si un identifiant de connexion est déjà pris. */
    public function loginExiste(string $login): bool
    {
        return (int) $this->valeur(
            'SELECT COUNT(*) FROM Utilisateur WHERE login = :login',
            [':login' => $login]
        ) > 0;
    }
}
