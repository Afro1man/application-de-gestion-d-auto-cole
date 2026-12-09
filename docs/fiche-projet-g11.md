# Fiche projet officielle — Groupe 11

Transcription de `fiche11.xlsx` (onglet « Fiche G11 »), reçu le
6 décembre 2026. Ce document est la **référence officielle** du projet ; en
cas de divergence avec le cahier des charges initial, c'est la fiche qui
prime.

> **Deux onglets manquent.** La fiche renvoie à l'onglet « Projets » pour le
> sujet complet et à l'onglet « Consignes » pour les exigences communes
> (sécurité, Git, rapport…). Le fichier reçu ne contient que l'onglet
> « Fiche G11 ». Ces deux onglets restent à récupérer : ils contiennent
> notamment la liste des bonus parmi lesquels le groupe doit en choisir deux.

> **Note du 9 décembre 2026 — la mention « Soutenance » est à confirmer.**
> L'utilisateur a indiqué qu'il s'agit d'un **TP à rendre à la fin du
> programme du module**, sans soutenance orale : ce qui est évalué est le
> dossier livré, qui doit s'installer et tourner tel quel chez le
> correcteur. Or la transcription ci-dessous, au jalon 4, porte bien le
> mot « Soutenance », et l'objectif du projet décrit un « scénario de
> démonstration ».
>
> Le texte transcrit **n'a pas été modifié** : ce document est une pièce
> justificative, il doit rester le reflet exact de ce qui a été remis au
> groupe. La contradiction est donc signalée ici plutôt que corrigée.
> **Ce point reste à vérifier auprès de l'enseignant** : soit la fiche
> est périmée sur ce point, soit une restitution est attendue malgré
> tout. Le reste du projet a été réorienté vers le rendu écrit en
> attendant cette confirmation.

---

## Identification

| | |
|---|---|
| **Projet** | G11 — Gestion d'une auto-école |
| **Établissement** | ESCEP Niger |
| **Filière** | Génie Logiciel (Licence 3) |
| **Année universitaire** | 2026-2027 |
| **Module** | Technologies et programmation Web |
| **Membres** | Djibo Tahirou Mariam · Saley Issa Abdoul Malik |
| **Acteurs** | Gérant (administrateur) · Secrétaire · Moniteur · Candidat |
| **Entités (MCD indicatif)** | Candidat, CatégoriePermis, Moniteur, Véhicule, Séance, Présence, Paiement, Examen, Résultat |

## Objectif du projet

Suivre les candidats d'une auto-école de l'inscription à l'examen :
planning, paiements et progression. **Périmètre élargi (trinôme).**

---

## Découpage en modules

| Module | Contenu attendu | Priorité |
|---|---|---|
| Dossiers | Candidats, catégorie de permis, pièces fournies ; moniteurs ; véhicules | Essentiel |
| Planning | Séances de code et de conduite sans conflit moniteur / véhicule / candidat | Essentiel |
| Paiements | Tranches, reçus, reste à payer | Essentiel |
| Progression | Heures effectuées, **compétences évaluées par le moniteur** | Essentiel |
| Examens | Inscription code / conduite avec conditions, saisie des résultats | Essentiel |
| Tableau de bord | Candidats actifs, taux de réussite, encaissements | Important |

---

## Écrans principaux à réaliser

1. Dossier candidat
2. Planning (semaine)
3. Nouvelle séance
4. Paiements
5. Fiche progression
6. Inscription examen
7. Résultats
8. Espace candidat
9. Tableau de bord

---

## Points techniques clés

- Détection des conflits de créneau sur **trois ressources** : moniteur,
  véhicule, candidat
- Conditions d'inscription à l'examen vérifiées **côté serveur** : code
  obtenu, heures minimales, solde réglé
- Taux de réussite calculé par **requête d'agrégation**
- Paramètres (heures minimales) **stockés en table**

---

## Points de vigilance

- **Au moins 8 tables liées** (exigence trinôme)
- Bien répartir le travail entre les **3 membres** et le rendre **visible
  dans Git**
- **Choisir les 2 bonus tôt** pour ne pas les bâcler en fin de projet

---

## Scénario de démonstration attendu à la présentation

> La secrétaire inscrit un candidat et planifie une séance ; un conflit de
> moniteur est refusé ; le moniteur évalue la séance ; l'inscription à
> l'examen de conduite est refusée (code non obtenu) puis acceptée ; le
> résultat met à jour le taux de réussite.

Ce scénario doit pouvoir être joué de bout en bout sur le jeu de données de
démonstration. Il impose six capacités, toutes à vérifier avant la
soutenance :

1. Inscription d'un candidat par la secrétaire
2. Planification d'une séance
3. **Refus** d'une séance en conflit de moniteur, avec message explicite
4. **Évaluation de la séance par le moniteur** (compétences)
5. **Refus puis acceptation** de l'inscription à l'examen de conduite
6. Mise à jour du **taux de réussite** après saisie du résultat

---

## Jalons et livrables

### Jalon 1 — Analyse et conception
- Cahier des charges validé
- Diagramme de cas d'utilisation
- MCD / MLD
- Maquettes des écrans principaux
- Dépôt Git créé **et partagé**

### Jalon 2 — Socle technique
- Base de données + script de données de test
- Authentification et rôles
- CRUD des entités de référence
- Gabarit (layout) responsive

### Jalon 3 — Cœur métier
- Planning sans conflit
- Paiements par tranches
- Progression
- Inscription aux examens avec conditions
- **+ 2 bonus**

### Jalon 4 — Finalisation
- Tableau de bord
- Contrôles de sécurité (CSRF, XSS, droits)
- Tests des règles de gestion
- README
- **Rapport PDF**
- **Tag `v1.0`**
- Soutenance

---

## Écarts constatés avec le travail déjà réalisé

État au 6 décembre 2026, après les étapes 1 à 3.

### Ce qui est déjà conforme

| Exigence de la fiche | État |
|---|---|
| Au moins 8 tables liées | 11 tables créées |
| Paramètres (heures minimales) en table | table `Configuration` |
| Base de données + données de test (jalon 2) | fait |
| Conditions d'examen vérifiées côté serveur | prévu, jeu de données déjà en place pour le démontrer |
| Conflits sur trois ressources | garde-fous `UNIQUE` posés, contrôle PHP prévu |

### Ce qui manque et qu'il faut ajouter

| Manque | Conséquence |
|---|---|
| ~~Aucune table pour les compétences évaluées~~ | **Corrigé le 6 décembre 2026** : ajout de `DomaineCompetence`, `Competence` et `Evaluation`, avec un barème à trois niveaux (`non_vu`, `a_travailler`, `acquis`). 18 compétences de référence et 288 évaluations dans le jeu de test. |
| Diagramme de cas d'utilisation | livrable du jalon 1 |
| MCD / MLD | livrable du jalon 1 |
| Maquettes des écrans principaux | livrable du jalon 1 |
| Dépôt Git distant partagé | livrable du jalon 1 ; demande une action manuelle (création du dépôt sur GitHub) |
| Rapport PDF | livrable du jalon 4 |
| Tag `v1.0` | livrable du jalon 4 |
| Choix des 2 bonus | **Tranché le 6 décembre 2026** faute d'onglet « Projets » : assistant de planification et documents PDF, plus les graphiques Chart.js en supplément. Voir [bonus-et-exigences.md](bonus-et-exigences.md) — choix du binôme, à confirmer auprès de l'enseignant. |
| ~~Troisième membre du groupe~~ | **Tranché le 6 décembre 2026** : le sujet avait été dimensionné pour un trinôme, mais le projet est finalement réalisé **en binôme** par Djibo Tahirou Mariam et Saley Issa Abdoul Malik. Le périmètre élargi est conservé, et l'exigence des 8 tables liées est largement dépassée : il y en a 14. |

### Divergences de forme avec le cahier des charges initial

- Le module est **Technologies et programmation Web**, et non IHM.
- Le nom complet est **Saley Issa Abdoul Malik**.
- L'année universitaire est **2026-2027**.
- Les entités de la fiche ne mentionnent ni `Utilisateur` ni
  `Configuration`, mais le MCD y est annoncé comme « indicatif » et les deux
  tables sont indispensables (authentification, paramètres en table).
