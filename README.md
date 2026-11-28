# AUTO_ECOLE_G11 — Gestion d'une auto-école

Application web de gestion d'une auto-école : inscriptions des candidats,
planification des séances de code et de conduite, suivi des paiements,
organisation des examens et consultation des résultats.

---

## Fiche du projet

| | |
|---|---|
| **Projet** | Gestion d'une auto-école |
| **Établissement** | ESCEP Niger |
| **Filière** | Licence 3 — Génie Logiciel |
| **Matière** | Interface Homme-Machine (IHM) |
| **Groupe** | n° 11 |
| **Membres** | Djibo Tahirou Mariam — Abdoul Malik Saley |
| **Durée prévue** | 1 mois |
| **Langue de l'interface** | Français uniquement |

---

## Technologies utilisées

- **Front-end** : HTML5, CSS3, JavaScript, Bootstrap 5
- **Back-end** : PHP 8+ avec PDO
- **Architecture** : MVC (Modèle — Vue — Contrôleur)
- **Base de données** : MySQL / MariaDB
- **Calendrier interactif** : FullCalendar
- **Environnement local** : XAMPP ou WAMP (Apache + PHP + MySQL)

---

## Arborescence du projet

```
AUTO_ECOLE_G11/
├── app/
│   ├── controllers/   Contrôleurs : reçoivent les requêtes, appellent les modèles
│   ├── models/        Modèles : accès à la base de données via PDO
│   ├── views/         Vues : gabarits HTML affichés à l'utilisateur
│   └── middleware/    Filtres : authentification, vérification des rôles, CSRF
├── config/
│   ├── database.php         Création de la connexion PDO
│   └── config.example.php   Modèle de configuration à copier en config.php
├── public/            Seul dossier exposé au serveur web (racine publique)
│   ├── css/           Feuilles de style du projet
│   ├── js/            Scripts JavaScript (dont le calendrier)
│   ├── images/        Images, logo, icônes
│   └── index.php      Point d'entrée unique de l'application
├── database/
│   ├── creation.sql       Script de création des tables et contraintes
│   └── donnees_test.sql   Jeu de données de test
├── docs/              Documentation, rapport, captures d'écran
├── routes/            Table des routes de l'application
├── storage/           Fichiers générés (journaux, reçus) — non versionné
├── .gitignore
└── README.md
```

---

## Rôles des utilisateurs

| Rôle | Droits principaux |
|---|---|
| **Gérant** (administrateur) | Accès complet, administration des comptes, statistiques et tableau de bord |
| **Secrétaire** | Gestion des candidats (créer, lire, modifier, supprimer), enregistrement des paiements, édition des reçus, suivi des inscriptions |
| **Moniteur** | Consultation de son planning et de ses candidats, saisie des présences, évaluation des compétences |
| **Candidat** | Consultation de ses informations, de son planning, de ses paiements, de sa progression et de ses résultats d'examen |

---

## Règles de gestion appliquées

1. Un moniteur, un véhicule ou un candidat ne peut pas avoir deux séances
   sur le même créneau horaire.
2. L'examen de conduite n'est autorisé que si le candidat a obtenu son code
   **et** effectué le nombre minimum d'heures de conduite.
3. Le nombre minimum d'heures de conduite est paramétrable (table de
   configuration), avec une valeur par défaut par catégorie de permis.
4. L'inscription à un examen est bloquée si le solde du candidat n'est pas
   entièrement réglé.

---

## Installation en local

### 1. Pré-requis

Installer **XAMPP** (ou WAMP) afin de disposer d'Apache, de PHP 8 et de MySQL.

### 2. Emplacement du projet

Sur le poste de développement, le projet se trouve dans :

```
C:\Users\user\auto11\AUTO_ECOLE_G11
```

Il n'est volontairement **pas** placé dans `C:\xampp\htdocs`. L'application
est servie par le serveur web intégré de PHP (voir l'étape 5 ci-dessous),
ce qui évite de dépendre d'Apache. phpMyAdmin reste utilisable normalement :
il dialogue directement avec MySQL et n'a pas besoin que le projet soit dans
`htdocs`.

### 3. Créer la base de données

Depuis **phpMyAdmin** ou la console MySQL, exécuter dans l'ordre :

```sql
SOURCE database/creation.sql;
SOURCE database/donnees_test.sql;
```

Pour contrôler que toutes les contraintes d'intégrité sont bien appliquées,
on peut rejouer la suite de tests. Elle tente volontairement d'insérer des
données invalides, affiche les erreurs attendues, puis annule tout par un
`ROLLBACK` : la base n'est pas modifiée.

```
C:\xampp\mysql\bin\mysql.exe -u root --force < database/tests_contraintes.sql
```

### 4. Configurer la connexion

Copier le modèle de configuration et y renseigner ses identifiants MySQL :

```
config/config.example.php  ->  config/config.php
```

Le fichier `config/config.php` n'est pas versionné : il contient les
identifiants propres à chaque poste de travail.

### 5. Lancer l'application

Démarrer **MySQL** depuis le panneau de contrôle XAMPP, puis lancer le
serveur intégré de PHP depuis la racine du projet :

```
C:\xampp\php\php.exe -S localhost:8000 -t public
```

Ouvrir ensuite dans le navigateur :

```
http://localhost:8000/
```

> **Variante avec Apache.** Si l'on préfère passer par Apache, créer une
> jonction depuis `htdocs` vers le projet (commande à lancer une seule fois,
> sans droits administrateur) :
>
> ```
> New-Item -ItemType Junction -Path C:\xampp\htdocs\AUTO_ECOLE_G11 -Target C:\Users\user\auto11\AUTO_ECOLE_G11
> ```
>
> L'application est alors accessible sur
> `http://localhost/AUTO_ECOLE_G11/public/`.

---

## Comptes de démonstration

Le jeu de données de test crée 43 comptes. **Tous utilisent le même mot de
passe** : `Auto2026!`

| Rôle | Exemple de login |
|---|---|
| Gérant | `gerant.malik` |
| Secrétaire | `secretaire.mariam`, `secretaire.fati` |
| Moniteur | `ali.issoufou`, `hadiza.diallo`, … (20 comptes) |
| Candidat | `mariama.hama`, `boubacar.abdou`, … (20 comptes) |

Le compte `sani.bello` est volontairement **désactivé** : il sert à vérifier
qu'un compte inactif ne peut pas se connecter.

Quelques candidats illustrent chaque règle de gestion :

| Candidat | Situation | Démontre |
|---|---|---|
| Mariama Hama | code obtenu, 20 h faites, soldée | peut passer la conduite |
| Boubacar Abdou | code obtenu, 20 h faites, solde de 50 000 FCFA | blocage par la règle n° 4 |
| Amina Garba | code obtenu, soldée, 8 h sur 20 | blocage par la règle n° 2 |
| Kadidja Maiga | 20 h faites, soldée, pas encore le code | blocage par la règle n° 2 |
| Safia Ibrahim | code et conduite obtenus | formation terminée |

---

## Avancement de la réalisation

- [x] **Étape 1** — Arborescence des dossiers et fichiers de base
- [x] **Étape 2** — Script SQL de création de la base (`creation.sql`) :
      11 tables, clés primaires et étrangères, `NOT NULL`, `UNIQUE`,
      contraintes `CHECK`, normalisation en 3FN, données de référence
- [x] **Étape 3** — Jeu de données de test (`donnees_test.sql`) :
      43 utilisateurs, 24 candidats, 20 moniteurs, 20 véhicules,
      75 séances, 320 présences, 42 paiements, 20 examens, 24 résultats
- [ ] **Étape 4** — Connexion PHP/PDO (`config/database.php`)
- [ ] **Étape 5** — Routeur MVC et contrôleur de base
- [ ] **Étape 6** — Authentification et gestion des rôles
- [ ] **Étape 7** — CRUD : Candidat, CategoriePermis, Moniteur, Vehicule,
      Seance, Presence, Paiement, Examen, Resultat
- [ ] **Étape 8** — Logique métier (heures, paiements, éligibilité aux examens)
- [ ] **Étape 9** — Intégration de FullCalendar
- [ ] **Étape 10** — Tableaux de bord par rôle
- [ ] **Étape 11** — Protection CSRF et passe de sécurité finale

---

## Sécurité

- Mots de passe stockés avec `password_hash()` et vérifiés avec
  `password_verify()`
- Toutes les requêtes SQL passent par des requêtes préparées PDO
- Vérification des autorisations par rôle à l'aide d'un middleware
- Validation de toutes les données côté serveur
- Échappement de l'affichage avec `htmlspecialchars()`
- Jeton CSRF sur les formulaires de modification
- Sessions sécurisées (`httponly`, `samesite`)
