# Bonus retenus et exigences communes

> ## ⚠ Ce document n'est pas la parole de l'enseignant
>
> La fiche projet renvoie à deux onglets du classeur que nous n'avons pas :
> **« Projets »** (sujet complet) et **« Consignes »** (exigences communes de
> sécurité, de Git et de rendu, et vraisemblablement la liste des bonus).
>
> Une recherche sur internet menée le 6 décembre 2026 n'a rien donné : ces
> documents sont internes à l'ESCEP et ne sont pas publiés. Les seuls
> résultats étaient des maquettes de diplômes d'autres établissements et des
> mémoires sur des sujets voisins, sans rapport avec les consignes du groupe.
>
> **Tout ce qui suit est donc une proposition du binôme**, construite à
> partir des deux seuls documents que nous possédons réellement : le cahier
> des charges initial et la fiche projet (`docs/fiche-projet-g11.md`).
> Rien ici n'est recopié d'une consigne officielle. **À confirmer auprès de
> l'enseignant ou de Mariam dès que possible.**

---

## 1. Bonus retenus

La fiche demande d'en choisir **deux** et prévient : « choisir les 2 bonus
tôt pour ne pas les bâcler en fin de projet ». Le binôme en a retenu trois,
avec un ordre de priorité assumé.

### Bonus n° 1 — Assistant de planification *(prioritaire)*

Au lieu de se contenter de refuser une séance en conflit, l'application
**propose les créneaux libres** compatibles simultanément avec :

- le moniteur choisi,
- le véhicule choisi,
- et tous les candidats inscrits à la séance.

**Pourquoi celui-là.** C'est le prolongement direct du premier point
technique de la fiche, « détection des conflits de créneau sur trois
ressources ». Et il s'enchâsse dans le scénario de démonstration imposé
par la fiche : le conflit de moniteur est refusé, puis l'assistant propose
immédiatement le créneau suivant. On passe d'un message d'erreur à une aide à la décision.

**Mise en œuvre.** Une requête qui balaie les créneaux de la plage
d'ouverture (`heure_ouverture` à `heure_fermeture` dans `Configuration`),
sur les `jours_ouverture`, et qui écarte tout créneau chevauchant une séance
existante des trois ressources. Le test de chevauchement est celui déjà
documenté dans `docs/decisions-metier.md` :

```sql
heure_debut < :fin AND heure_fin > :debut
```

### Bonus n° 2 — Documents PDF officiels *(prioritaire)*

Génération de vrais fichiers PDF téléchargeables :

| Document | Contenu |
|---|---|
| Reçu de paiement | montant, date, mode de versement, reste à payer, nom de l'auto-école |
| Livret de progression | les 18 compétences avec leur niveau, par domaine |
| Convocation à l'examen | type, date, lieu, candidat |

**Pourquoi celui-là.** Le cahier des charges demande de « générer les
reçus » sans préciser de format : un PDF dépasse l'attendu. Le livret de
progression, lui, n'est demandé nulle part et met en valeur les trois tables
de compétences. C'est enfin le bonus dont le résultat se constate le plus
facilement : le correcteur obtient un document imprimable, qu'il peut
joindre à son évaluation sans avoir à lire une ligne de code.

**Mise en œuvre.** Bibliothèque PHP autonome, sans dépendance système, du
type FPDF (un seul fichier à déposer dans le projet, pas de Composer
nécessaire). À arbitrer au moment de l'implémentation.

### Bonus n° 3 — Graphiques Chart.js *(supplémentaire, abandonnable)*

Tableau de bord illustré : taux de réussite par catégorie de permis,
encaissements par mois, répartition des candidats par catégorie et par état
d'avancement.

**Pourquoi il passe en troisième.** Le tableau de bord est **déjà exigé** au
jalon 4. Un correcteur pourrait donc n'y voir qu'une amélioration de
l'existant plutôt qu'un bonus à part entière. Il reste visuellement très
efficace, mais c'est celui à sacrifier si le calendrier se tend : les deux
premiers sont des fonctionnalités que rien d'autre ne couvre.

---

## 2. Exigences communes, reconstituées

**Attention : liste reconstituée**, et non recopiée de l'onglet
« Consignes ». Elle croise les exigences explicites du cahier des charges
initial et les livrables du jalon 4 de la fiche. Elle est probablement
incomplète.

### Sécurité

- [ ] `password_hash()` et `password_verify()` pour les mots de passe
- [ ] PDO en requêtes préparées pour **toutes** les opérations SQL
- [ ] Middleware de vérification des rôles sur chaque action
- [ ] Validation de toutes les données côté serveur
- [ ] `htmlspecialchars()` sur tout affichage de donnée saisie (XSS)
- [ ] Jeton CSRF sur tous les formulaires de modification
- [ ] Sessions sécurisées : `httponly`, `samesite`
- [ ] Aucun identifiant de connexion versionné (`config/config.php` ignoré)

### Git

- [ ] Dépôt distant créé **et partagé** (jalon 1)
- [ ] Un commit explicite par fonctionnalité terminée
- [ ] Répartition du travail entre les membres **visible dans l'historique**
- [ ] Tag `v1.0` à la finalisation (jalon 4)

### Interface

- [ ] Français uniquement
- [ ] Responsive : mobile, tablette, ordinateur (Bootstrap 5)
- [ ] Messages de confirmation et d'erreur explicites
- [ ] Formulaires avec labels explicites
- [ ] Pagination au-delà de 20 éléments
- [ ] Page 404 personnalisée

### Documentation et rendu

- [ ] README à jour
- [ ] Diagramme de cas d'utilisation (jalon 1)
- [ ] MCD / MLD (jalon 1)
- [ ] Maquettes des écrans principaux (jalon 1)
- [ ] Rapport PDF (jalon 4)
- [ ] Tests des règles de gestion (jalon 4)

---

## 3. Questions à poser à l'enseignant

À régler avant le jalon 2, par ordre d'urgence :

1. **Les bonus sont-ils libres ou imposés ?** Si une liste existe dans
   l'onglet « Projets », nos trois choix sont peut-être hors sujet.
2. **L'onglet « Consignes » ajoute-t-il des exigences** que la liste
   ci-dessus ne couvre pas : structure de dossiers imposée, format du
   rapport, plateforme du dépôt Git, date de rendu ?
3. **Le sujet était prévu pour un trinôme et nous sommes deux.** Le
   périmètre est-il allégé, ou le maintient-on tel quel ? Nous l'avons
   maintenu, avec 14 tables pour 8 exigées.
4. **Y a-t-il un modèle de rapport** à respecter pour le PDF du jalon 4 ?
