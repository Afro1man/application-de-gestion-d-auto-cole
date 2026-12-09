# Décisions métier — Projet AUTO_ECOLE_G11

Ce document recense les choix de gestion qui ne figuraient pas dans le cahier
des charges et qui ont été arbitrés avec le groupe. Il sert de référence pour
le schéma de la base de données, les données de test et les règles de gestion
vérifiées côté serveur.

Dernière mise à jour : 27 novembre 2026.

---

## 1. Heures minimales de conduite par catégorie

Valeurs par défaut inscrites dans la table `CategoriePermis`
(colonne `heures_min_conduite`) :

| Code | Libellé | Heures minimales |
|---|---|---|
| A | Motocyclette | 15 h |
| B | Véhicule léger (voiture) | 20 h |
| C | Poids lourd | 30 h |
| D | Transport en commun | 30 h |

Ces valeurs restent **paramétrables** : une table de configuration permettra
au gérant de les modifier sans toucher au code (règle de gestion n° 3).

---

## 2. Frais de formation par défaut

Montants exprimés en **francs CFA (XOF)**. Ils sont proposés automatiquement
à l'inscription d'un candidat, selon la catégorie choisie, et peuvent être
ajustés au cas par cas par la secrétaire.

| Code | Catégorie | Frais de formation |
|---|---|---|
| A | Motocyclette | 75 000 FCFA |
| B | Véhicule léger | 150 000 FCFA |
| C | Poids lourd | 250 000 FCFA |
| D | Transport en commun | 300 000 FCFA |

Le **solde** d'un candidat se calcule ainsi :

```
solde = frais_formation - somme des paiements enregistrés
```

Un solde strictement supérieur à zéro bloque l'inscription à un examen
(règle de gestion n° 4).

---

## 3. Modes de versement acceptés

Seuls deux modes de versement sont retenus pour la table `Paiement`
(colonne `type_versement`) :

- **especes** — paiement en liquide au guichet
- **cheque** — paiement par chèque

Ces deux valeurs seront imposées par une contrainte `CHECK` en base de
données. Toute autre valeur sera rejetée.

---

## 4. Barème des examens

- La note est exprimée **sur 20**.
- Contrainte en base : `note` comprise entre 0 et 20, ou laissée vide
  (`NULL`) tant que la correction n'a pas été saisie.
- Le seuil d'admission est de **12 / 20** : en dessous, le candidat est
  `ajourne` ; à partir de 12, il est `admis`.
- Le seuil est enregistré dans la table de configuration afin de pouvoir
  être modifié par le gérant.

---

## 5. Choix complémentaires retenus par défaut

Ces points n'ont pas été soumis au groupe car ils n'engagent pas la
gestion de l'auto-école ; ils peuvent être modifiés à tout moment.

| Sujet | Choix retenu |
|---|---|
| Horaires d'ouverture | 08 h 00 à 18 h 00, du lundi au samedi |
| Durée d'une séance de conduite | 1 heure |
| Durée d'une séance de code | 2 heures |
| Codification du sexe | `M` (masculin) / `F` (féminin) |
| Rôles des comptes | `gerant`, `secretaire`, `moniteur`, `candidat` |
| Types de séance | `code`, `conduite` |
| Types d'examen | `code`, `conduite` |
| Résultats possibles | `admis`, `ajourne` |
| Monnaie | Franc CFA (XOF), montants entiers |
| Pagination des listes | 20 éléments par page |

---

## 6. Environnement de développement constaté

- **XAMPP** installé dans `C:\xampp`
- **PHP** 8.2.12 (CLI) — conforme à l'exigence « PHP 8+ »
- **MariaDB** 10.4.32 — les contraintes `CHECK` sont bien prises en charge
  (disponibles depuis MariaDB 10.2)

### Emplacement du projet

Le projet est installé dans :

```
C:\Users\user\auto11\AUTO_ECOLE_G11
```

Il a d'abord été créé dans `C:\l3\IHM\AUTO_ECOLE_G11`, puis déplacé ici à la
demande du groupe le 27 novembre 2026, avec son dépôt Git et son historique.

Le dossier `C:\xampp\htdocs` n'est pas utilisé : l'application est servie par
le serveur web intégré de PHP.

```
C:\xampp\php\php.exe -S localhost:8000 -t public
```

phpMyAdmin (`http://localhost/phpmyadmin`) reste disponible pour administrer
la base de données : il dialogue directement avec MySQL et ne dépend pas de
l'emplacement du projet.

Si l'on souhaite malgré tout passer par Apache, une jonction depuis `htdocs`
vers le dossier du projet suffit ; elle se crée sans droits administrateur et
évite de dupliquer les fichiers :

```
New-Item -ItemType Junction -Path C:\xampp\htdocs\AUTO_ECOLE_G11 -Target C:\Users\user\auto11\AUTO_ECOLE_G11
```

---

## 7. Arbitrage sur la 3FN : la colonne `Seance.id_candidat`

Le cahier des charges demande **à la fois** la normalisation en 3FN et une
colonne `id_candidat` dans la table `Seance`. Ces deux exigences se
contredisent, et il a fallu trancher.

**Décision du groupe** : une séance de code **comme** une séance de conduite
peut réunir plusieurs candidats (par exemple deux candidats qui alternent au
volant sur la même heure).

**Conséquence** : la liste des participants d'une séance est une relation
« plusieurs à plusieurs » entre `Seance` et `Candidat`. C'est la table
`Presence` qui la porte. Conserver en plus `id_candidat` dans `Seance`
aurait créé :

- soit une seconde source de vérité contradictoire avec `Presence` ;
- soit, pour une séance individuelle, la dépendance transitive
  `Presence.id_seance → Seance.id_candidat`, ce qui viole précisément la 3FN
  exigée par ailleurs.

**La colonne `id_candidat` a donc été retirée de `Seance`.** L'inscription
d'un candidat à une séance se matérialise par une ligne dans `Presence` ;
la colonne `present` de cette même ligne indique ensuite s'il s'est
effectivement présenté (`NULL` tant que le moniteur n'a pas fait l'appel).

Le nombre de tables reste de **11** : les 10 demandées plus `Configuration`,
imposée par la règle de gestion n° 3.

### Deux colonnes ajoutées au modèle du cahier des charges

| Colonne ajoutée | Raison |
|---|---|
| `CategoriePermis.frais_formation_defaut` | Tarif proposé automatiquement à l'inscription. Il dépend uniquement de la catégorie, donc sa place est bien dans cette table : la 3FN est respectée. `Candidat.frais_formation` garde le montant réellement convenu. |
| `Candidat.id_utilisateur` et `Moniteur.id_utilisateur` | Lien facultatif vers le compte de connexion. Sans lui, impossible qu'un moniteur voie « son » planning ou qu'un candidat consulte « son » dossier, alors que le cahier des charges l'exige. |

---

## 8. Ce que la base de données ne peut pas vérifier seule

Les tests exécutés sur MariaDB (voir `database/tests_contraintes.sql`) ont
mis en évidence trois limites. Ces contrôles devront donc être écrits en PHP,
côté serveur.

### Les chevauchements partiels d'horaires

Les contraintes `UNIQUE (id_moniteur, date, heure_debut)` et
`UNIQUE (id_vehicule, date, heure_debut)` interdisent deux séances qui
**commencent** au même moment. Elles n'interceptent pas une séance de
09h30-10h30 qui empiète sur une séance de 09h00-10h00 : le test l'a bien
confirmé, les deux séances ont été acceptées.

La règle de gestion n° 1 exige donc un contrôle en PHP, avant tout
enregistrement, du type :

```sql
SELECT COUNT(*) FROM Seance
WHERE id_moniteur = ? AND `date` = ?
  AND heure_debut < ? AND heure_fin > ?;
```

Le même contrôle s'applique au véhicule et, via `Presence`, aux candidats.

### Le seuil d'admission et l'éligibilité aux examens

Une contrainte `CHECK` ne peut pas interroger une autre table. La base
vérifie seulement que la note est comprise entre 0 et 20. Le seuil
d'admission (12), la vérification du code obtenu, le décompte des heures de
conduite et le contrôle du solde (règles n° 2 et n° 4) relèvent tous du code
PHP.

### L'âge minimum du candidat

Une contrainte `CHECK` ne peut pas appeler `CURDATE()`, qui n'est pas
déterministe. La base garantit seulement que la date de naissance précède la
date d'inscription. L'âge minimum sera validé côté serveur.

### Note sur le jeu de données de test

Les volumes de `database/donnees_test.sql` dépassent le minimum de 20
enregistrements par table principale : 43 utilisateurs, 24 candidats,
20 moniteurs, 20 véhicules, 75 séances, 320 présences, 42 paiements,
20 examens et 24 résultats.

Deux choix méritent d'être signalés :

- **Vingt moniteurs pour vingt-quatre candidats** n'est pas réaliste pour une
  auto-école de cette taille. Ce volume répond à l'exigence de 20
  enregistrements par table principale posée par le cahier des charges.
- **Les séances de moto durent 3 heures** et celles de voiture 2 heures.
  Sans cela, atteindre 15 ou 20 heures de conduite aurait demandé des
  dizaines de séances par candidat et le fichier serait devenu illisible.
  Les durées par défaut de la table `Configuration` (60 et 120 minutes)
  restent les valeurs proposées à la saisie.

Le jeu de données a été contrôlé après chargement : aucun chevauchement
d'horaire pour un moniteur, un véhicule ou un candidat, aucun véhicule
employé pour une catégorie qui n'est pas la sienne, aucun véhicule
indisponible planifié, et aucun examen de conduite passé sans le code.

---

## 9. Évaluation des compétences (ajouté le 6 décembre 2026)

La fiche projet officielle classe le module « Progression » comme
**Essentiel** et exige que le moniteur évalue les compétences du candidat.
Aucune table ne le permettait : trois tables ont été ajoutées.

### Barème retenu

Le groupe a choisi une appréciation **à trois niveaux**, et non une note :

| Niveau stocké | Signification |
|---|---|
| `non_vu` | compétence pas encore abordée |
| `a_travailler` | abordée, pas encore maîtrisée |
| `acquis` | maîtrisée |

C'est plus proche des livrets d'apprentissage réels et plus rapide à saisir
pour un moniteur, éventuellement sur un téléphone. La valeur est contrainte
en base par un `CHECK`.

### Les trois tables

| Table | Rôle |
|---|---|
| `DomaineCompetence` | 4 domaines (maîtriser le véhicule, appréhender la route, circuler, conduite autonome) |
| `Competence` | 18 compétences de référence, ordonnées selon la progression pédagogique |
| `Evaluation` | l'appréciation d'une compétence pour un candidat lors d'une séance |

### Pourquoi `Evaluation` ne référence pas directement le candidat

`Evaluation` pointe vers `Presence`, et non vers `Seance` et `Candidat`
séparément. Deux bénéfices :

1. **La base interdit d'elle-même** d'évaluer un candidat sur une séance à
   laquelle il n'était pas inscrit, par simple clé étrangère. Avec deux clés
   séparées, rien n'aurait empêché cette incohérence.
2. Le couple séance + candidat n'est stocké qu'une fois, ce qui évite la
   redondance et respecte la 3FN.

L'historique est conservé : une compétence peut être réévaluée à chaque
séance, et la fiche de progression n'affiche que la dernière appréciation,
obtenue par `ROW_NUMBER()` classé sur la date de séance décroissante.

---

## 10. Choix techniques de la connexion PDO (6 décembre 2026)

### MariaDB, confirmé par l'enseignant

L'enseignant recommande **MariaDB**. C'est déjà le serveur utilisé : celui
fourni par XAMPP, en version 10.4.32. Tous les scripts ont été exécutés
dessus. Le code reste compatible MySQL 8, aucune syntaxe propriétaire
n'étant employée.

### Les montants arrivent en PHP sous forme de chaînes

Point vérifié par les tests, et important pour le module Paiements : même
avec `PDO::ATTR_STRINGIFY_FETCHES` à `false`, une colonne `DECIMAL` est
renvoyée **en chaîne de caractères**, et non en nombre.

```
frais_formation -> string "150000.00"
```

Ce n'est pas un défaut mais une protection : un `float` PHP ne peut pas
représenter exactement un décimal, et arrondir des montants en francs CFA
produirait des écarts de caisse. **Conséquence pour la suite** : ne jamais
additionner des montants en PHP avec `+` sur de longues listes ; faire les
totaux en SQL avec `SUM()`, ou utiliser `bcadd()`. Les identifiants, eux,
arrivent bien en entiers.

### Mode strict activé à la connexion

La connexion exécute :

```sql
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'
```

Sans cela, MariaDB tronque en silence une valeur trop longue : un nom de
60 caractères inséré dans un `VARCHAR(50)` serait coupé sans avertissement.
Avec le mode strict, l'insertion est refusée (erreur 1406), ce qui a été
vérifié par un test.

### La session doit démarrer avant tout affichage

Si le moindre octet a déjà été envoyé au navigateur, PHP refuse **en
silence** d'appliquer le nom et les options du cookie de session : la
session démarrerait alors sans `httponly` ni `samesite`, donc sans les
protections exigées. `Session::demarrer()` lève donc une exception
explicite dans ce cas, en nommant le fichier et la ligne responsables.
`public/index.php` devra appeler `Session::demarrer()` en toute première
instruction.

### Remarque sur les identifiants de connexion

La collation `utf8mb4_unicode_ci` étant insensible à la casse, `gerant.test`
et `Gerant.Test` sont considérés comme le **même** login : le test a bien
rejeté le second. C'est le comportement souhaité, il évite deux comptes
qui ne se distinguent que par une majuscule.

---

## 11. Étape 5 — architecture MVC et interface

### Point d'entrée unique et racine publique

Toutes les requêtes passent par `public/index.php`. Seul le dossier
`public/` est exposé au serveur web : `config/config.php`, qui contient le
mot de passe de la base, les scripts SQL et les journaux d'erreurs sont
rangés au-dessus de la racine publique et ne peuvent donc pas être
téléchargés depuis le navigateur.

Deux fichiers `.htaccess` complètent cette protection pour la variante
Apache, où le projet est relié à `htdocs` par une jonction : celui de la
racine interdit tout accès, celui de `public/` rouvre le seul dossier
public. Sans cette précaution, l'adresse
`http://localhost/AUTO_ECOLE_G11/config/config.php` aurait affiché les
identifiants de la base.

### Commande de lancement

Le serveur intégré de PHP est lancé avec le point d'entrée en dernier
argument :

```
C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
```

Ce dernier argument fait de `index.php` le routeur du serveur. Sans lui,
`/categories` provoquerait une erreur 404 : le serveur chercherait un
fichier de ce nom. Le script laisse passer les fichiers qui existent
réellement (CSS, JavaScript, images), qui sont donc servis directement.

### Paramètres typés dans les adresses

Le routeur accepte `{id:entier}` et `{nom:texte}`. Une adresse comme
`/categories/abc` est donc refusée par le routeur lui-même, avant d'arriver
au contrôleur. Le contrôleur n'a plus qu'à traiter le cas d'un identifiant
numérique mais inexistant (`/categories/999`), qui donne une page 404
expliquant que la catégorie n'existe pas.

### 404 et 405 distingués

Une adresse inconnue donne un **404**. Une adresse qui existe mais à
laquelle on s'adresse avec la mauvaise méthode HTTP — par exemple en
ouvrant dans le navigateur une adresse réservée à la validation d'un
formulaire — donne un **405**, accompagné de l'en-tête `Allow`. C'est plus
juste qu'un 404, et cela aide au débogage pendant le développement.

### Le schéma réel prime sur les suppositions

Les premières requêtes de l'étape 5 ont été écrites de mémoire et se sont
révélées fausses : la colonne s'appelle `heures_min_conduite` et non
`heures_conduite_min`, la décision d'un examen est dans `Resultat.resultat`
et non `decision`, et surtout **la table `Examen` ne contient pas
`id_candidat`** : c'est `Resultat` qui porte le couple (examen, candidat).
Toutes les requêtes passent donc par `Resultat` pour savoir qui a obtenu
quoi. Les noms de colonnes ont été relus dans `information_schema` avant
correction.

### Pas de colonne « statut » pour un candidat

Le schéma ne stocke pas l'état d'avancement d'un candidat. Il se déduit des
résultats : un candidat est « en formation » tant qu'il n'a pas été admis à
l'examen de conduite. C'est volontaire — une colonne `statut` serait une
donnée redondante, qui deviendrait fausse dès qu'un résultat serait saisi
sans penser à la mettre à jour.

### Montants : calculs en SQL ou avec bcmath

Les colonnes `DECIMAL` arrivent en PHP sous forme de chaînes de caractères,
pour ne perdre aucune précision. Les totaux sont donc calculés par MariaDB
(`SUM`) et les soustractions faites avec `bcsub()` / `bccomp()`. L'extension
`bcmath` a été vérifiée comme présente dans le PHP de XAMPP, et la page
« État du système » le contrôle à chaque affichage.

### Bootstrap servi en local

Bootstrap 5.3.3 est enregistré dans `public/vendor/bootstrap/` au lieu
d'être chargé depuis un CDN. Le dossier rendu doit s'installer et tourner
tel quel chez le correcteur : aucune dépendance à télécharger, et la même
apparence même sans connexion internet. Même raisonnement pour les icônes,
dessinées en SVG directement dans la page plutôt que chargées depuis une
police en ligne, et pour FullCalendar à l'étape 9.

### Thème clair et sombre

Le thème est choisi par l'utilisateur et mémorisé dans son navigateur
(`localStorage`). À la première visite, c'est le réglage du système
d'exploitation qui s'applique. Un court script placé dans l'en-tête
applique le thème avant le premier affichage, pour éviter que la page
n'apparaisse en clair une fraction de seconde avant de passer en sombre.

---

## 12. Étape 6 — authentification et rôles

### Les droits sont déclarés avec les routes

Chaque ligne de `routes/web.php` indique qui a le droit d'accéder à la
page : `'public'`, rien du tout (connecté, quel que soit le rôle), ou une
liste de rôles. Le filtre `ControleAcces` applique la règle **avant** que
le contrôleur ne soit instancié.

L'autre solution — un appel du type `$this->exigerRole('gerant')` au début
de chaque méthode — a été écartée : elle disperse la sécurité dans tous
les contrôleurs, et il suffit d'un oubli dans une méthode sur quarante
pour ouvrir une page à tout le monde, sans que rien ne le signale.

### Le menu n'est pas une sécurité

Le menu latéral n'affiche que les entrées correspondant au rôle. C'est un
confort : un utilisateur qui taperait l'adresse à la main serait quand
même arrêté par le filtre. Masquer un lien n'a jamais protégé une page, et
les deux mécanismes sont volontairement distincts dans le code.

### 403 et non 404 pour un accès refusé

Un utilisateur connecté qui demande une page réservée à un autre rôle
reçoit un **403**, avec l'indication des rôles autorisés et de son propre
rôle. Répondre 404 l'aurait laissé croire à une faute de frappe. Le
message est explicite, comme l'exige le cahier des charges.

### Aucune divulgation des comptes existants

Trois précautions, qui se complètent :

1. Le message est identique pour un identifiant inconnu et pour un mot de
   passe faux : « Identifiant ou mot de passe incorrect. »
2. `password_verify()` est appelé même lorsque l'identifiant n'existe pas,
   contre une empreinte factice. Sans cela, la réponse serait beaucoup
   plus rapide pour un compte inexistant, et cette différence de temps
   suffirait à dresser la liste des comptes réels.
3. Le message « ce compte a été désactivé » n'apparaît qu'**après**
   vérification du mot de passe. Affiché avant, il aurait révélé
   l'existence du compte à quiconque en devine le nom.

### Limitation des tentatives, et ses limites

Cinq échecs déclenchent un blocage de deux minutes, avec un compte à
rebours affiché. Le comptage se fait en session, donc dans un cookie :
**quelqu'un qui efface ses cookies repart de zéro**. Une protection
complète demanderait une table en base indexée sur l'adresse IP. C'est
assumé et documenté plutôt que présenté comme une défense complète ; le
dispositif gêne un essai manuel, pas un script déterminé.

### Déconnexion en POST

La déconnexion passe par un formulaire avec jeton CSRF, et non par un
lien. Un lien en `GET` pourrait être déclenché à distance — une image
pointant vers `/deconnexion` dans un courriel suffirait — et
déconnecterait l'utilisateur sans son accord.

### Ce que la session conserve

Identifiant, login, rôle, nom affiché, et la fiche candidat ou moniteur
correspondante. **Jamais l'empreinte du mot de passe.** Le rôle est relu
en session à chaque requête ; si un compte change de rôle, l'utilisateur
devra se reconnecter pour que le changement prenne effet — comportement
accepté pour ce projet.

### Pas de nom pour le gérant ni les secrétaires

Ces comptes n'ont pas de fiche dans `Candidat` ni dans `Moniteur` : leur
nom affiché est leur identifiant de connexion. Le message d'accueil en
tient compte et dit simplement « Bienvenue. Vous êtes connecté en tant que
Gérant. » plutôt que « Bienvenue gerant.malik ».

### Accueil distinct pour le candidat

Un candidat ne voit pas les chiffres de gestion de l'auto-école mais son
propre espace. La distinction se limite pour l'instant à deux vues
d'accueil ; les tableaux de bord complets par rôle sont prévus à
l'étape 10.

### Comptes de démonstration affichés sur la page de connexion

La page de connexion propose la liste des comptes de démonstration, avec
le mot de passe commun, **uniquement lorsque `Configuration::enDeveloppement()`
renvoie vrai**. Le bloc disparaît dès que l'application passe en
production. Il sert à passer d'un rôle à l'autre sans aller chercher les
identifiants dans le README : pratique pendant le développement, et pour
qui installe le dossier et veut essayer les quatre rôles. Le mot de passe,
lui, n'est jamais prérempli automatiquement.

---

## 13. Pourquoi PHP, et non du HTML/CSS/JS seul

La question s'est posée deux fois pendant le développement : la fiche
projet ne nomme aucune technologie, et tous les TP du module faits
jusque-là sont en HTML/CSS/JavaScript pur. Voici la réponse, avec ses
pièces justificatives, pour qu'elle puisse être reprise telle quelle dans
le rapport remis avec le dossier.

### Ce que la fiche projet dit — et ne dit pas

Le classeur `fiche11.xlsx` ne contient **aucune** mention de PHP, MySQL,
MariaDB, Bootstrap, PDO ni MVC. Il serait donc faux d'affirmer que la
fiche « impose PHP ».

En revanche elle exige, mot pour mot, deux choses qu'une application
purement côté navigateur ne peut pas fournir :

> « Base de données + script de données de test, authentification et
> rôles, CRUD des entités de référence, gabarit (layout) responsive »

> « Conditions d'inscription à l'examen vérifiées **côté serveur** »

Sans serveur, il n'y a rien « côté serveur » à faire vérifier. Sans
système de gestion de base de données, il n'y a pas de « script de
données de test » au sens habituel. Et une authentification écrite
uniquement en JavaScript se contourne en ouvrant la console du
navigateur : ce n'est pas une authentification.

### Ce que le plan du cours dit

Le module **Technologies et programmation Web** comporte quatre
chapitres :

| Chapitre | Intitulé |
|---|---|
| 1 | Internet, le Web et le modèle client-serveur |
| 2 | HTML et CSS : structurer et mettre en forme une page |
| 3 | JavaScript : programmer côté client |
| 4 | **PHP : programmer côté serveur** |

Les travaux pratiques réalisés avant le projet (`hello.html`,
`tableau.html`, `dashboard.html`, « gestion courrier ») correspondent aux
chapitres 2 et 3, ce qui explique qu'ils soient en HTML/CSS/JS pur. La
formule « côté serveur » employée par la fiche est exactement le titre du
chapitre 4.

Le projet est donc la synthèse des quatre chapitres, et non l'application
d'un seul.

### Ce que le projet contient effectivement

Les quatre chapitres sont tous représentés, ce qui se montre en ouvrant
quatre fichiers :

| Chapitre | Où le voir |
|---|---|
| 1 — client-serveur | `public/index.php` : point d'entrée unique, routage des requêtes HTTP |
| 2 — HTML et CSS | `app/views/` pour le HTML, `public/css/style.css` pour le CSS |
| 3 — JavaScript | `public/js/app.js` : thème, messages, formulaires, sans bibliothèque |
| 4 — PHP côté serveur | `app/controllers/`, `app/models/`, `config/database.php` |

### Statut de la décision

Confirmé par le groupe le 6 décembre 2026 : **PHP est attendu pour ce
projet**. La pile reste HTML5, CSS3, JavaScript et Bootstrap 5 côté
navigateur, PHP 8 avec PDO et MariaDB côté serveur.

À noter pour la précision : MariaDB plutôt que MySQL vient d'une
recommandation orale de l'enseignant, pas d'un document écrit. Le code
n'utilise que du SQL standard via PDO et fonctionne indifféremment sur
l'un ou l'autre.
