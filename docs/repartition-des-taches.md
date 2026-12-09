# Répartition du travail — Groupe n° 11

**Djibo Tahirou Mariam** et **Saley Issa Abdoul Malik**
ESCEP Niger — Licence 3 Génie Logiciel — Technologies et programmation Web
Année universitaire 2026-2027

---

## Pourquoi ce document

Le projet est donné à deux. Trois raisons de fixer le partage par écrit
plutôt que de se le dire oralement :

1. **La notation.** La fiche projet demande un dépôt Git « créé et
   partagé » dès le jalon 1. Un dépôt partagé n'est pas seulement un
   dépôt auquel deux personnes ont accès : c'est un dépôt où l'on voit
   deux personnes travailler. L'historique Git est la seule preuve
   objective de qui a fait quoi.
2. **Les conflits.** À deux sur les mêmes fichiers, on passe plus de
   temps à réconcilier des versions qu'à programmer. Un découpage net
   supprime le problème au lieu de le gérer.
3. **Le rendu.** Ce qui est évalué, c'est le dossier livré : il doit
   s'installer et tourner tel quel chez le correcteur. Un module écrit à
   moitié par l'un et à moitié par l'autre, que personne n'a relu en
   entier, est précisément ce qui casse au moment de l'installation.

---

## État de départ, dit franchement

Au moment où ce document est écrit, le dépôt compte **16 commits, tous
au nom d'un seul compte** (`Afro1man`, c'est-à-dire Malik). Mariam
n'apparaît nulle part dans l'historique.

Ce n'est pas un détail de forme. Un enseignant qui ouvre l'onglet
*Contributors* du dépôt voit un projet réalisé par une personne, quelle
que soit la réalité du travail fourni. **Deux actions sont à faire avant
d'écrire la moindre ligne de code supplémentaire :**

- [ ] Ajouter Mariam comme collaboratrice du dépôt
      (`Settings` → `Collaborators` → `Add people`).
- [ ] Vérifier que son Git local est configuré à son nom et à son
      adresse, sans quoi ses commits arriveraient sous une identité
      inconnue :

```powershell
git config --global user.name "Djibo Tahirou Mariam"
```

```powershell
git config --global user.email "adresse-du-compte-github@exemple.com"
```

L'adresse doit être **celle du compte GitHub**, sinon les commits ne lui
sont pas rattachés et n'apparaissent pas dans ses statistiques.

---

## Le principe : découper par module, pas par couche

La tentation naturelle est de dire « toi les modèles, moi les vues », ou
« toi le PHP, moi le CSS ». C'est le pire découpage possible dans une
architecture MVC, pour deux raisons :

- **Techniquement**, chaque fonctionnalité traverse les trois couches.
  Personne ne peut avancer sans attendre l'autre, et les deux modifient
  les mêmes fichiers en même temps.
- **Pour dépanner**, aucun des deux ne connaît une fonctionnalité de
  bout en bout. Le jour où l'enregistrement d'un paiement tombe en
  panne, il faut réunir deux personnes pour seulement comprendre d'où
  vient le problème — et la veille du dépôt, ce n'est pas toujours
  possible.

**Le découpage retenu est vertical : un module = un modèle + un
contrôleur + ses vues + ses routes.** Chacun livre des tranches entières
de l'application, qu'il a écrites, testées et qu'il peut défendre seul.

Le partage suit la logique métier de l'auto-école :

| | Domaine |
|---|---|
| **Mariam** | **Le volet pédagogique** : qui enseigne, avec quel véhicule, quand, et qui était présent. |
| **Malik** | **Le volet administratif et financier** : qui paie, qui progresse, qui est admis. |

---

## Ce qui est déjà fait (étapes 1 à 7, vague 1)

Réalisé par **Malik**. Mariam a participé aux décisions métier de
l'étape 1 (voir `docs/decisions-metier.md`) mais n'a pas écrit de code.

| Étape | Contenu |
|---|---|
| 1 | Arborescence, décisions métier |
| 2 | `creation.sql` — 14 tables, clés, contraintes `CHECK`, 3FN |
| 3 | `donnees_test.sql` — jeu de données complet |
| 4 | Connexion PDO, configuration, sessions sécurisées, jeton CSRF |
| 5 | Routeur MVC, contrôleur et modèle de base, gabarit Bootstrap |
| 6 | Authentification, rôles, contrôle d'accès route par route |
| 7 (vague 1) | Socle de validation et de pagination, module Candidats, Catégories en écriture |

C'est le socle commun : les deux s'appuient dessus, personne n'a à le
réécrire. **Mariam doit en revanche le lire avant de commencer**, en
particulier `app/outils/Validateur.php`, `app/models/Modele.php` et
`app/controllers/CandidatControleur.php`, qui servent de modèle à tous
les modules suivants.

---

## Répartition du travail restant

### Étape 7 — les sept modules restants

| Module | Responsable | Tables concernées |
|---|---|---|
| Moniteurs | **Mariam** | `Moniteur` |
| Véhicules | **Mariam** | `Vehicule` |
| Séances | **Mariam** | `Seance` |
| Présences | **Mariam** | `Presence` |
| Paiements | **Malik** | `Paiement` |
| Examens | **Malik** | `Examen` |
| Résultats | **Malik** | `Resultat` |
| Progression et compétences | **Malik** | `Evaluation`, `Competence`, `DomaineCompetence` |

Quatre modules chacun. Chaque module se livre sur le même patron que
Candidats : liste paginée avec recherche, fiche, formulaire de création,
formulaire de modification, suppression avec messages explicites quand
une clé étrangère s'y oppose.

### Étapes 8 à 11

| Travail | Responsable | Détail |
|---|---|---|
| Étape 8 — règles de planning | **Mariam** | Détection des conflits de créneau sur les trois ressources (moniteur, véhicule, candidat), places maximales par type de séance, horaires et jours d'ouverture |
| Étape 8 — règles financières et d'examen | **Malik** | Calcul du solde, heures de conduite effectuées, conditions d'inscription à un examen, note d'admission |
| Étape 9 — calendrier FullCalendar | **Mariam** | Affichage des séances, alimentation en JSON, filtres |
| Étape 10 — tableaux de bord moniteur et candidat | **Mariam** | Les deux rôles tournés vers le planning |
| Étape 10 — tableaux de bord gérant et secrétaire | **Malik** | Les deux rôles tournés vers la gestion |
| Étape 11 — sécurité finale | **Malik** | Généralisation du jeton CSRF, revue XSS, vérification de la matrice des droits |

### Les bonus

| Bonus | Responsable | Pourquoi ce choix |
|---|---|---|
| n° 1 — Assistant de planification | **Mariam** | Prolongement direct du module Séances |
| n° 2 — Documents PDF | **Malik** | Reçus de paiement et relevés de notes, donc ses modules |
| n° 3 — Graphiques Chart.js *(abandonnable)* | à deux, si le temps le permet | Chacun sur son tableau de bord |

### Les livrables qui ne sont pas du code

| Livrable | Jalon | Responsable |
|---|---|---|
| Diagramme de cas d'utilisation | 1 | **Mariam** |
| MCD / MLD | 1 | **Mariam** |
| Maquettes des écrans principaux | 1 | **Mariam** |
| Tests des règles de gestion | 4 | **Malik** |
| README | 4 | **Malik** (tenu à jour au fil des étapes) |
| Rapport PDF | 4 | **à deux** — chacun rédige la partie qu'il a réalisée |
| Tag `v1.0` et dépôt final | 4 | **Malik** |

Les trois documents du jalon 1 sont attribués à Mariam parce qu'ils sont
**en retard** et qu'ils ne dépendent d'aucun code : ils peuvent être
produits en parallèle des modules, dès maintenant. Le MCD se déduit de
`creation.sql`, qui est déjà écrit et commenté.

---

## Les trois fichiers que tout le monde touche

Le découpage vertical isole presque tout, mais trois fichiers sont
communs à tous les modules. Ce sont les seuls endroits où un conflit Git
peut survenir.

| Fichier | Ce qu'on y ajoute |
|---|---|
| `routes/web.php` | Les routes du module |
| `app/views/gabarit/entete.php` | L'entrée de menu du module |
| `public/css/style.css` | Les classes `.ae-` propres au module |

**La règle, en une phrase : chacun écrit dans sa propre section, jamais
au milieu de celles de l'autre.**

Concrètement, dans `routes/web.php`, un bloc par module, séparé par un
commentaire, et on ajoute son bloc **à la fin** de la liste :

```php
    // -----------------------------------------------------------------
    // Moniteurs  (Mariam)
    // -----------------------------------------------------------------
    ['GET', '/moniteurs', [MoniteurControleur::class, 'liste'], ['gerant']],
```

Git fusionne sans difficulté deux ajouts faits à des endroits
différents du même fichier. Il ne bloque que lorsque les deux
modifient **les mêmes lignes**.

Dans `style.css`, même principe : une section numérotée par module, à la
fin du fichier, jamais une modification d'une règle existante sans
prévenir l'autre.

---

## Méthode de travail Git

### Une branche par module

```powershell
git switch main
```

```powershell
git pull
```

```powershell
git switch -c module-moniteurs
```

On travaille, on commite au fur et à mesure, puis :

```powershell
git push -u origin module-moniteurs
```

Sur GitHub, on ouvre une *pull request* vers `main`. L'autre la relit,
puis on fusionne. **La relecture n'est pas une formalité** : c'est le
seul moment où chacun découvre le code de l'autre, et donc la seule
façon de pouvoir corriger le module de l'autre s'il est indisponible
avant le dépôt.

### Trois règles de discipline

1. **`git pull` avant chaque séance de travail.** Travailler sur une
   version vieille de trois jours est la première cause de conflit.
2. **Une branche ne vit pas plus de deux jours.** Plus elle vit
   longtemps, plus elle s'éloigne de `main`, et plus la fusion est
   douloureuse. Mieux vaut livrer la liste d'un module, la fusionner,
   puis faire le formulaire dans une seconde branche.
3. **Un commit = une chose.** Le message dit ce qui change et pourquoi,
   en français, comme ceux déjà présents dans l'historique.

### Si un conflit survient quand même

Il n'y a rien de grave : Git marque les deux versions dans le fichier,
on garde les deux blocs (puisqu'ils concernent des modules différents),
on supprime les marqueurs `<<<<<<<`, `=======` et `>>>>>>>`, puis :

```powershell
git add . ; git commit
```

---

## Avant le dépôt

Ce qui est remis, c'est le dossier : il est évalué tel qu'il s'installe
et tel qu'il tourne chez le correcteur, sans personne pour rattraper un
détail oublié. Trois conséquences.

1. **Chacun relit les modules de l'autre** au fur et à mesure, par les
   *pull requests*. C'est précisément pour cela que tout le code est
   commenté en détail, y compris les classes Bootstrap et les règles de
   style : les commentaires doivent permettre à celui qui n'a pas écrit
   la ligne de la corriger.
2. **Une installation à blanc** est à faire avant le dépôt, sur un poste
   où le projet n'a jamais tourné : cloner le dépôt, installer XAMPP,
   importer `creation.sql` puis `donnees_test.sql`, copier
   `config.example.php`, lancer `demarrer.bat`, et vérifier que la page
   « État du système » répond. En suivant le README **à la lettre**,
   sans utiliser ce qu'on sait déjà. C'est le seul moyen de découvrir
   une étape manquante avant que le correcteur ne la découvre.
3. **Le scénario de démonstration** décrit par la fiche (conflit de
   créneau refusé, puis créneau proposé par l'assistant) traverse les
   deux domaines. Il doit fonctionner de bout en bout sur cette
   installation neuve, avec les seules données de test livrées.

---

## Suivi

À cocher au fur et à mesure. Ce tableau est la réponse à la question
« qui a fait quoi ? », et il sert de base à la partie correspondante du
rapport PDF.

### Mariam

- [ ] Ajoutée comme collaboratrice du dépôt, Git configuré à son nom
- [ ] Diagramme de cas d'utilisation
- [ ] MCD / MLD
- [ ] Maquettes des écrans principaux
- [ ] Module Moniteurs
- [ ] Module Véhicules
- [ ] Module Séances
- [ ] Module Présences
- [ ] Étape 8 — règles de planning
- [ ] Étape 9 — calendrier FullCalendar
- [ ] Étape 10 — tableaux de bord moniteur et candidat
- [ ] Bonus n° 1 — assistant de planification

### Malik

- [x] Étapes 1 à 6 — socle complet
- [x] Étape 7, vague 1 — validation, pagination, Candidats, Catégories
- [ ] Module Paiements
- [ ] Module Examens
- [ ] Module Résultats
- [ ] Module Progression et compétences
- [ ] Étape 8 — règles financières et d'examen
- [ ] Étape 10 — tableaux de bord gérant et secrétaire
- [ ] Étape 11 — sécurité finale
- [ ] Bonus n° 2 — documents PDF
- [ ] Tests des règles de gestion
- [ ] Tag `v1.0`

### À deux

- [ ] Relecture croisée de tous les modules
- [ ] Rapport PDF
- [ ] Installation à blanc sur un poste neuf, README suivi à la lettre
- [ ] Scénario de démonstration vérifié sur cette installation neuve
- [ ] Bonus n° 3 — graphiques Chart.js *(si le temps le permet)*
