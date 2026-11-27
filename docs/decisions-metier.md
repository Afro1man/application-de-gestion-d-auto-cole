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

Le projet se trouve hors du dossier `htdocs`. Deux possibilités pour le
lancer :

1. Utiliser le serveur intégré de PHP depuis le dossier du projet :
   `C:\xampp\php\php.exe -S localhost:8000 -t public`
2. Copier ou lier le projet dans `C:\xampp\htdocs\` puis démarrer Apache.
