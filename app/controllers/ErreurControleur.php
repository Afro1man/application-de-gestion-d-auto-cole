<?php

declare(strict_types=1);

/**
 * Contrôleur des erreurs — AUTO_ECOLE_G11
 *
 * Affiche des pages d'erreur en français, dans le gabarit du site, au lieu
 * du message brut du serveur web. Le cahier des charges demande des
 * messages explicites : une page 404 indique donc l'adresse demandée et
 * propose un retour vers l'accueil.
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

final class ErreurControleur extends Controleur
{
    /** Page 404 : l'adresse demandée ne correspond à aucune page. */
    public function pageIntrouvable(string $chemin = '', string $precision = ''): void
    {
        $this->rendre('erreurs/404', [
            'titre'      => 'Page introuvable',
            'sous_titre' => 'Erreur 404',
            'chemin'     => $chemin !== '' ? $chemin : (defined('CHEMIN_DEMANDE') ? CHEMIN_DEMANDE : ''),
            'precision'  => $precision,
        ], 404);
    }

    /**
     * Page 405 : l'adresse existe, mais pas avec cette méthode HTTP.
     *
     * @param array<int, string> $autorisees
     */
    public function methodeNonAutorisee(string $methode, array $autorisees): void
    {
        $this->rendre('erreurs/405', [
            'titre'      => 'Action non autorisée',
            'sous_titre' => 'Erreur 405',
            'methode'    => $methode,
            'autorisees' => $autorisees,
        ], 405);
    }

    /** Page 403 : l'utilisateur est connecté mais n'a pas le droit requis. */
    public function accesRefuse(string $precision = ''): void
    {
        $this->rendre('erreurs/403', [
            'titre'      => 'Accès refusé',
            'sous_titre' => 'Erreur 403',
            'precision'  => $precision,
        ], 403);
    }
}
