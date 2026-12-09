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
| **Filière** | Génie Logiciel (Licence 3) |
| **Module** | Technologies et programmation Web |
| **Année universitaire** | 2026-2027 |
| **Groupe** | n° 11 |
| **Membres** | Djibo Tahirou Mariam — Saley Issa Abdoul Malik |
| **Langue de l'interface** | Français uniquement |

**Dépôt Git** :
<https://github.com/Afro1man/application-de-gestion-d-auto-cole>

La fiche projet officielle du groupe est transcrite dans
[docs/fiche-projet-g11.md](docs/fiche-projet-g11.md) : modules attendus,
écrans à réaliser, scénario de démonstration, jalons et livrables.

Le partage du travail entre les deux membres du groupe — qui réalise
quel module, comment éviter les conflits Git, et le suivi de ce qui est
fait — est décrit dans
[docs/repartition-des-taches.md](docs/repartition-des-taches.md).

---

## Technologies utilisées

- **Front-end** : HTML5, CSS3, JavaScript, Bootstrap 5
- **Back-end** : PHP 8+ avec PDO
- **Architecture** : MVC (Modèle — Vue — Contrôleur)
- **Base de données** : **MariaDB** 10.4, recommandée par l'enseignant et
  fournie par XAMPP (le code reste compatible MySQL 8)
- **Calendrier interactif** : FullCalendar
- **Environnement local** : XAMPP ou WAMP (Apache + PHP + MySQL)

---

## Arborescence du projet

```
AUTO_ECOLE_G11/
├── app/
│   ├── controllers/   Contrôleurs : reçoivent les requêtes, appellent les modèles
│   │   ├── Controleur.php   Contrôleur de base : rendu, redirection, messages
│   │   └── …                Un contrôleur par module
│   ├── models/        Modèles : accès à la base de données via PDO
│   │   ├── Modele.php       Modèle de base : requêtes préparées, CRUD, transactions
│   │   └── …                Un modèle par table ou par domaine
│   ├── views/         Vues : gabarits HTML affichés à l'utilisateur
│   │   ├── gabarit/         En-tête, menu latéral et pied communs à toutes les pages
│   │   └── erreurs/         Pages 403, 404, 405 et erreur technique
│   ├── middleware/    Filtres : authentification, vérification des rôles, CSRF
│   └── aides.php      Fonctions d'affichage : échappement, liens, montants, icônes
├── config/
│   ├── config.example.php   Modèle de configuration à copier en config.php
│   ├── configuration.php    Lecture de la configuration par clé pointée
│   ├── database.php         Connexion PDO unique (singleton)
│   └── session.php          Sessions sécurisées et jeton CSRF
├── public/            Seul dossier exposé au serveur web (racine publique)
│   ├── css/style.css        Habillage du projet, posé sur Bootstrap
│   ├── js/app.js            Thème clair/sombre, messages, confirmations
│   ├── vendor/bootstrap/    Bootstrap 5.3.3 servi en local, sans CDN
│   ├── images/              Images, logo, icônes
│   ├── .htaccess            Réécriture des adresses (variante Apache)
│   └── index.php            Point d'entrée unique de l'application
├── database/
│   ├── creation.sql       Script de création des tables et contraintes
│   └── donnees_test.sql   Jeu de données de test
├── docs/              Documentation, rapport, captures d'écran
├── routes/
│   ├── Routeur.php    Classe qui associe une adresse à un contrôleur
│   └── web.php        Table des routes : le sommaire de l'application
├── tests/             Tests des règles de gestion (livrable du jalon 4)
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

Les droits ne sont pas éparpillés dans les contrôleurs : ils sont
déclarés **route par route** dans [routes/web.php](routes/web.php), à
côté de l'adresse concernée, et appliqués par
[app/middleware/ControleAcces.php](app/middleware/ControleAcces.php)
avant même que le contrôleur ne soit créé. On lit donc d'un seul coup
d'œil qui a accès à quoi, et il n'est pas possible d'ouvrir une page par
oubli d'un contrôle.

Le menu latéral s'adapte lui aussi au rôle, mais ce n'est qu'un confort
d'affichage : **masquer un lien n'a jamais protégé une page**. La seule
protection réelle est celle du filtre.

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

Démarrer **MySQL** depuis le panneau de contrôle XAMPP, puis **double-cliquer
sur `demarrer.bat`** à la racine du projet. Le script démarre le serveur et
ouvre l'application dans le navigateur. Pour arrêter : fermer la fenêtre
noire.

En cas de problème, il vérifie lui-même que PHP est installé et que
`config/config.php` existe, et affiche la marche à suivre.

<details>
<summary>Variante : lancer le serveur à la main</summary>

Depuis la racine du projet :

```
C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
```

> Le fichier `public/index.php` est indiqué une deuxième fois à la fin de
> la commande : il sert alors de routeur au serveur intégré. Sans lui, une
> adresse comme `/categories` renverrait une erreur 404, le serveur
> cherchant un fichier portant ce nom. Les feuilles de style, les scripts
> et les images restent servis directement, sans passer par PHP.

Ouvrir ensuite le navigateur à l'adresse :

```
http://localhost:8000/
```

</details>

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

## Jalons de la fiche projet

| Jalon | Livrables | État |
|---|---|---|
| **1 — Analyse et conception** | Cahier des charges, diagramme de cas d'utilisation, MCD / MLD, maquettes, dépôt Git partagé | partiel : cahier des charges fait, le reste à produire |
| **2 — Socle technique** | Base de données + données de test, authentification et rôles, CRUD de référence, gabarit responsive | base de données et données de test faites |
| **3 — Cœur métier** | Planning sans conflit, paiements par tranches, progression, examens sous conditions, **2 bonus** (assistant de planification, documents PDF) | à faire |
| **4 — Finalisation** | Tableau de bord, sécurité (CSRF, XSS, droits), tests des règles, README, rapport PDF, tag `v1.0`, soutenance * | à faire |

\* La fiche projet liste « Soutenance » au jalon 4, mais le projet a été
présenté comme un TP à rendre, sans restitution orale. Ce point reste à
confirmer auprès de l'enseignant ; voir la note du 9 décembre 2026 en tête
de [docs/fiche-projet-g11.md](docs/fiche-projet-g11.md). Le travail est
orienté vers le dossier livré : il doit s'installer et tourner tel quel
chez le correcteur.

## Avancement de la réalisation

- [x] **Étape 1** — Arborescence des dossiers et fichiers de base
- [x] **Étape 2** — Script SQL de création de la base (`creation.sql`) :
      14 tables, clés primaires et étrangères, `NOT NULL`, `UNIQUE`,
      contraintes `CHECK`, normalisation en 3FN, données de référence
- [x] **Étape 3** — Jeu de données de test (`donnees_test.sql`) :
      43 utilisateurs, 24 candidats, 20 moniteurs, 20 véhicules,
      75 séances, 320 présences, 42 paiements, 20 examens, 24 résultats,
      288 évaluations de compétences
- [x] **Étape 4** — Connexion PHP/PDO (`config/database.php`), lecture de la
      configuration, sessions sécurisées et jeton CSRF —
      39 tests automatisés, tous verts
- [x] **Étape 5** — Routeur MVC et contrôleur de base : point d'entrée
      unique, autochargement des classes, routeur avec paramètres typés
      (`{id:entier}`), contrôleur et modèle de base, gabarit responsive
      Bootstrap 5 servi en local, pages d'erreur 403, 404, 405 et 500
- [x] **Étape 6** — Authentification et gestion des rôles : connexion par
      `password_verify()`, jeton CSRF, limitation des tentatives,
      régénération de la session, filtre d'accès déclaré route par route,
      menu adapté au rôle, pages 403 et déconnexion sécurisée
- [ ] **Étape 7** — CRUD : Candidat, CategoriePermis, Moniteur, Vehicule,
      Seance, Presence, Paiement, Examen, Resultat
      — *vague 1 faite* : socle de validation côté serveur
      (`app/outils/Validateur.php`, miroir des contraintes `CHECK`),
      pagination des listes, module **Candidats** complet (liste avec
      recherche et filtre, fiche, création, modification, suppression)
      et **Catégories de permis** en écriture, réservé au gérant.
      Restent sept modules, répartis dans
      [docs/repartition-des-taches.md](docs/repartition-des-taches.md)
- [ ] **Étape 8** — Logique métier (heures, paiements, éligibilité aux examens)
- [ ] **Étape 9** — Intégration de FullCalendar
- [ ] **Étape 10** — Tableaux de bord par rôle
- [ ] **Étape 11** — Protection CSRF et passe de sécurité finale

---

## Pourquoi le projet ne contient aucun fichier `.html`

Le projet ne contient pas de pages `.html` que l'on ouvrirait en
double-cliquant. Ce n'est pas un oubli : c'est la conséquence directe de
deux exigences de la fiche projet.

La fiche ne nomme aucune technologie — ni PHP, ni MySQL, ni Bootstrap.
Mais elle demande, mot pour mot, une **« base de données + script de
données de test, authentification et rôles »** et des **« conditions
d'inscription à l'examen vérifiées côté serveur »**. Ces deux phrases
écartent à elles seules un site fait de pages `.html` statiques : il n'y
a ni serveur pour vérifier quoi que ce soit, ni base de données à
interroger. Il faut donc un langage exécuté côté serveur — ici PHP 8 —
et un vrai serveur de base de données.

Une page `.html` est un fichier figé : le serveur l'envoie tel quel. Nos
pages, elles, changent à chaque visite — le nombre de candidats, le nom
de l'utilisateur connecté, le menu qui dépend de son rôle. Il faut donc
que quelqu'un les fabrique à la demande, et c'est le rôle de PHP.

Le HTML du projet se trouve dans les **vues**, sous
[app/views/](app/views/). Ce sont des fichiers `.php` composés de HTML
dans lequel sont insérées de courtes instructions :

```php
<h1 class="ae-titre"><?= proteger($titre) ?></h1>
```

PHP exécute ce qui est entre `<?=` et `?>`, le remplace par la valeur,
et envoie au navigateur du **HTML pur** : le navigateur ne reçoit jamais
une ligne de PHP et ne sait même pas que PHP existe.

Conséquence pratique : l'application s'ouvre bien dans Chrome, mais par
une **adresse** (`http://localhost:8000/`) et non par un fichier. C'est
`demarrer.bat` qui s'en charge. Sans serveur, Chrome afficherait le code
source au lieu de la page.

Ce découpage évite aussi de répéter le squelette HTML : il n'est écrit
qu'une fois, dans `app/views/gabarit/`. Modifier le menu dans
`entete.php` le modifie sur toutes les pages du site.

---

## Interface

L'interface est construite en **HTML5, CSS3, JavaScript et Bootstrap 5**,
sans aucun autre cadriciel. Le style suit les principes de conception
actuels : surfaces claires, traits fins, coins arrondis, ombres discrètes
et une seule couleur d'accent.

- **Menu latéral** fixe sur ordinateur, replié en tiroir sur téléphone.
- **Thème clair ou sombre**, choisi par l'utilisateur et mémorisé dans son
  navigateur ; le thème du système est respecté à la première visite.
- **Jetons de style** : toutes les couleurs et tous les arrondis sont
  déclarés une seule fois au début de `public/css/style.css`, ce qui
  permet de changer l'identité visuelle sans toucher au reste du code.
- **Bootstrap servi en local** (`public/vendor/bootstrap/`) plutôt que
  depuis un CDN : aucune dépendance à télécharger, et la même apparence
  même sans connexion internet. Le dossier s'installe et tourne tel quel.
- **Accessibilité** : lien d'évitement vers le contenu, contours de focus
  visibles au clavier, libellés sur les boutons sans texte, respect du
  réglage « réduire les animations ».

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
- Identifiant de session régénéré à la connexion et à la déconnexion
  (protection contre la fixation de session)
- Message d'erreur identique pour un identifiant inconnu et pour un
  mot de passe faux, et temps de réponse constant : impossible de
  deviner quels comptes existent
- Nombre de tentatives de connexion limité à cinq, puis blocage de deux
  minutes
- Déconnexion par formulaire `POST` avec jeton CSRF, jamais par un lien
