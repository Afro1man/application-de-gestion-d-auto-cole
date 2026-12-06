<?php
/**
 * Vue — liste des catégories de permis
 *
 * Variable fournie par CategorieControleur::liste() :
 *   $categories  catégories avec leur effectif
 *
 * Groupe n° 11 — Djibo Tahirou Mariam, Saley Issa Abdoul Malik
 */

/** @var array<int, array<string, mixed>> $categories */
?>

<div class="ae-tableau-cadre">
    <table class="ae-tableau">
        <caption class="visually-hidden">
            Catégories de permis, heures de conduite minimum, frais de formation
            par défaut et nombre de candidats inscrits.
        </caption>
        <thead>
            <tr>
                <th scope="col">Code</th>
                <th scope="col">Libellé</th>
                <th scope="col" class="ae-nombre">Heures minimum</th>
                <th scope="col" class="ae-nombre">Frais par défaut</th>
                <th scope="col" class="ae-nombre">Candidats</th>
                <th scope="col"><span class="visually-hidden">Détail</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $categorie): ?>
                <tr>
                    <td>
                        <span class="ae-pastille ae-pastille-accent">
                            <?= proteger($categorie['code']) ?>
                        </span>
                    </td>
                    <td class="fw-semibold"><?= proteger($categorie['libelle']) ?></td>
                    <td class="ae-nombre"><?= proteger((string) $categorie['heures_min_conduite']) ?> h</td>
                    <td class="ae-nombre"><?= proteger(montant($categorie['frais_formation_defaut'])) ?></td>
                    <td class="ae-nombre"><?= proteger((string) $categorie['nombre_candidats']) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary"
                           href="<?= url('/categories/' . (int) $categorie['id']) ?>">
                            Détail
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="ae-carte mt-3">
    <h2 class="ae-carte-titre"><?= icone('information', 18) ?>Rôle de cette table</h2>
    <p class="mb-0" style="color: var(--ae-texte-moyen);">
        Les heures de conduite minimum conditionnent l'autorisation de passer
        l'examen de conduite (règle de gestion n° 2), et les frais par défaut
        servent de base au calcul du solde d'un candidat (règle n° 4). Leur
        modification sera réservée au gérant, à l'étape 7, une fois
        l'authentification en place.
    </p>
</div>
