<?php

declare(strict_types=1);

/**
 * Contrôleur des catégories de permis — AUTO_ECOLE_G11
 *
 * Consultation de la table de référence des catégories (A, B, C, D). La
 * gestion complète — création, modification, suppression — sera ajoutée à
 * l'étape 7, une fois l'authentification en place : seul le gérant doit
 * pouvoir modifier ces valeurs, qui conditionnent les règles de gestion.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class CategorieControleur extends Controleur
{
    public function liste(): void
    {
        $modele = new CategoriePermisModele();

        $this->rendre('categories/liste', [
            'titre'      => 'Catégories de permis',
            'sous_titre' => 'Heures de conduite minimum et frais de formation par défaut',
            'categories' => $modele->toutesAvecEffectifs(),
        ]);
    }

    /**
     * Détail d'une catégorie.
     * L'identifiant est garanti numérique par le routeur ({id:entier}),
     * mais il peut désigner une ligne inexistante : il faut donc répondre
     * 404 plutôt que d'afficher une page vide.
     */
    public function detail(string $id): void
    {
        $modele = new CategoriePermisModele();
        $categorie = $modele->detailAvecChiffres((int) $id);

        if ($categorie === null) {
            (new ErreurControleur())->pageIntrouvable(
                CHEMIN_DEMANDE,
                "La catégorie de permis n° " . (int) $id . " n'existe pas."
            );

            return;
        }

        $this->rendre('categories/detail', [
            'titre'      => 'Catégorie ' . $categorie['code'],
            'sous_titre' => (string) $categorie['libelle'],
            'categorie'  => $categorie,
            'candidats'  => $modele->candidatsDeLaCategorie((int) $id),
        ]);
    }
}
