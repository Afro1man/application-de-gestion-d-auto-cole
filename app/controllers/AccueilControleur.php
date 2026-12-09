<?php

declare(strict_types=1);

/**
 * Contrôleur de l'accueil — AUTO_ECOLE_G11
 *
 * Affiche la page d'accueil et la page de diagnostic « État du système ».
 * Cette dernière sert à vérifier en un coup d'œil, sur le poste où le
 * dossier vient d'être installé, que PHP et MariaDB communiquent
 * correctement.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class AccueilControleur extends Controleur
{
    public function index(): void
    {
        // Un candidat n'a rien à faire avec les chiffres de gestion de
        // l'auto-école : il voit son propre espace. Les tableaux de bord
        // complets, propres à chaque rôle, seront construits à l'étape 10 ;
        // pour l'instant la distinction se limite à ces deux accueils.
        if (Authentification::aLeRole('candidat')) {
            $this->rendre('accueil/candidat', [
                'titre'      => 'Mon espace',
                'sous_titre' => 'Bienvenue ' . Authentification::nomAffiche(),
            ]);

            return;
        }

        $statistiques = new StatistiqueModele();
        $categories = new CategoriePermisModele();

        $this->rendre('accueil/index', [
            'titre'      => 'Accueil',
            'sous_titre' => 'Vue d\'ensemble de la formation et de l\'activité',
            'chiffres'   => $statistiques->chiffresCles(),
            'reussite'   => $statistiques->tauxDeReussite(),
            'categories' => $categories->toutesAvecEffectifs(),
        ]);
    }

    public function etat(): void
    {
        $statistiques = new StatistiqueModele();

        $this->rendre('accueil/etat', [
            'titre'       => 'État du système',
            'sous_titre'  => 'Vérification de l\'environnement technique',
            'technique'   => $statistiques->informationsTechniques(),
            'chiffres'    => $statistiques->chiffresCles(),
            'extensions'  => [
                'pdo'       => extension_loaded('pdo'),
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'mbstring'  => extension_loaded('mbstring'),
                'session'   => extension_loaded('session'),
                // bcmath sert aux calculs de montants : les colonnes DECIMAL
                // arrivent en PHP sous forme de chaînes, et les additionner
                // en virgule flottante finirait par introduire des écarts.
                'bcmath'    => extension_loaded('bcmath'),
            ],
        ]);
    }
}
