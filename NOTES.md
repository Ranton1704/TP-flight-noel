# NOTES du binôme : TP Flight PHP, Bungalows de Nosy Be

| | Personne A | Personne B |
|---|---|---|
| Nom et prénom | RAFALIMANANTSOA Ranton'Iony Nathanaël | RASOA Miora |
| Numéro étudiant | ETU004242 | ETU004371 |

Dépôt public : `À COMPLÉTER (adresse du dépôt)`

> Les cases marquées **À VÉRIFIER** ou **À COMPLÉTER** sont à remplir après exécution des essais. Les réponses aux questions sont des bases de travail : chacun les relit, les reformule avec ses mots et vérifie qu'il peut les expliquer en séance.

---

## 1. Répartition

Détail complet : voir `REPARTITION.md`.

| Niveau | Personne A (ETU004242) | Personne B (ETU004371) |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4), route `POST /devis` | Disponibilité (R2) : condition de chevauchement, requête SQL, fermetures |
| 2 | Saisons, week-end, prix d'une nuit (R5, R6) | Séjour minimal (R7), remises (R8 à R10), taxe et acompte (R11, R12) |
| 3 | Annulation (R13, R14), table de décision, route `POST /annuler/@id` | Réservation sûre (R9, R15), route `POST /reserver`, `concurrence.php` |
| Bonus | Prochaine arrivée libre | Déclencheur `CHEVAUCHEMENT` |

Interdépendances :

- B utilise la classe des saisons de A pour le séjour minimal (R7) et la remise de fidélité (R9).
- A utilise les réservations créées par la route de B pour tester l'annulation, surtout en haute saison.
- La disponibilité de B ignore les réservations annulées : cela dépend de l'annulation de A.
- Chacun relit le code de l'autre avant de passer au niveau suivant (voir les journaux de bord).

Étiquettes de fin de niveau : `niveau-1` (A), `niveau-2` (B), `niveau-3` (A).

---

## 2. Architecture

### 2.1 Fichiers

```
public/index.php         routes Flight : /, POST /devis, POST /reserver, POST /annuler/@id
app/views/accueil.php    page unique (formulaire, résultat, liste des réservations)
src/Base.php             connexion SQLite
src/Dates.php            outils de dates (lire, écart en jours, ajouter, liste des nuits)
src/...                  classes des règles de gestion (espace de noms Bungalows)
schema.sql, seed.sql     tables et données de démonstration
concurrence.php          preuve de la double réservation et de la protection
journal/                 journaux de bord et journaux IA individuels
```

### 2.2 Classes de `src/` (noms à ajuster selon votre code)

| Classe | Rôle | Règles | Auteur |
|---|---|---|---|
| `Dates` | Lecture stricte `AAAA-MM-JJ`, écart en jours, liste des nuits | R1 | Départ (fourni) + A |
| `Validation` | Dates, capacité, adulte, durée maximale | R1, R3, R4 | A |
| `Disponibilite` | Requête SQL de conflit (réservations `CONFIRMEE`, fermetures) | R2 | B |
| `Saison` | Saison de chaque nuit | R5 | A |
| `Tarif` | Prix d'une nuit (saison × week-end), séjour minimal | R6, R7 | A (R6), B (R7) |
| `Devis` | Remises, taxe, acompte | R8 à R12 | B |
| `Annulation` | Pénalité, remboursement, reste dû | R13, R14 | A |
| `Reservation` | Transaction verrouillée, enregistrement | R15 | B |

### 2.3 Flux des trois routes

```
POST /devis     : lire la saisie → Validation → (si valide) Disponibilité + séjour minimal → Devis → page
POST /reserver  : BEGIN IMMEDIATE → mêmes contrôles et même devis → INSERT → COMMIT (ROLLBACK dans tous les autres cas)
POST /annuler   : charger la réservation → refus éventuels → Annulation → UPDATE statut ANNULEE → page
```

### 2.4 Principes suivis

- Les routes sont courtes : les règles de gestion sont dans `src/`.
- **La date du jour est un paramètre** de toutes les méthodes (jamais de `date()` dans une règle).
- **Montants en entiers** (ariary). Arrondi : `intdiv(valeur * pourcentage + moitié_du_diviseur, diviseur)`.
- Requêtes SQL avec **paramètres liés**.
- Annulation = suppression **logique** (statut `ANNULEE`), jamais de `DELETE`.

### 2.5 Transactions SQLite

`BEGIN` simple (différé) ne prend le verrou d'écriture qu'à la première écriture : deux clients peuvent donc lire « libre » en même temps. `BEGIN IMMEDIATE` prend le verrou d'écriture dès le début : le second client attend ou est refusé jusqu'au `COMMIT` du premier. `À COMPLÉTER : résultat de l'essai à la main avec deux connexions (B).`

---

## 3. Cas limites (au moins 5)

| N° | Exigence | Cas | Décision | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-2-5` (sans zéros) et 30 février 2027 | Refus : date invalide. Lecture stricte du format `AAAA-MM-JJ` | `curl` ; commit `91d2e6c` |
| 2 | R2 | Ylang 16 → 18 janvier 2027 (arrivée le jour du départ de Rasoa) | Accepté. Condition `début1 < fin2` **et** `début2 < fin1`, avec `<` strict | Tableau des 4 cas sur 4 ; essai de l'énoncé ; commit `4e1f9a2` |
| 3 | R2 | Réservation annulée | Ne bloque plus : filtre sur le statut `CONFIRMEE` | Essai Ylang 13 → 15 janvier ; commit `b73c0d8` |
| 4 | R2 | Fermeture de Vanille (1er mars inclus, 8 mars exclu) | 27 fév. → 1er mars accepté ; 2 → 4 mars refusé ; 8 → 10 mars accepté. Mêmes bornes que les réservations | Trois essais de l'énoncé ; commit `7d8e3f4` |
| 5 | R3 | Vanille, 2 adultes + 5 enfants | 2 + ⌈5/2⌉ = 5 places pour 4 : refus. Arrondi supérieur sur les enfants | Essai de l'énoncé ; commit `c05a7b1` |
| 6 | R5 | Nuit du 15 décembre | Haute saison. Test avec `ou` (15 décembre au 5 janvier), pas `et` | Essais 1er mai, 14 juillet, 15 décembre ; commit `e90d41b` |
| 7 | R6 | Vanille, vendredi 5 février 2027 | 216 000 Ar : calcul en entiers, pas de `float` | Essai de l'énoncé ; commit `18f7a5d` |
| 8 | R7 | Vanille 14 → 16 juillet 2027 | Refus : 3 nuits minimum, car la nuit du 15 est de haute saison. La boucle ne s'arrête pas à la première nuit | Essai de l'énoncé ; commit `d4c2e76` |
| 9 | R9 | Exemple E : séjour en haute saison d'une cliente fidèle | Aucune remise de fidélité : la remise n'est pas applicable | Exemple E de l'énoncé ; commit `3b5a8f1` |
| 10 | R12 | Exemple G : arrivée dans moins de 7 jours | Net entier exigé : 2 340 000 Ar | Exemple G ; commit `f6e07c3` |
| 11 | R14 | Annulation 13 jours avant, arrivée le 14 juillet puis le 15 juillet 2027 | 30 % (saison moyenne) puis 70 % (haute saison, seuils doublés) | **À VÉRIFIER** après le niveau 3 |
| 12 | R15 | Même séjour réservé deux fois de suite | Le second est refusé : bungalow occupé | **À VÉRIFIER** (`concurrence.php`, essai de l'énoncé) |

---

## 4. Table de décision de l'annulation (R13, R14)

Pénalité = pourcentage × **net**, arrondie à l'ariary le plus proche (0,5 vers le haut) : `intdiv(net * pct + 50, 100)`.
Remboursement = `max(0, versé − pénalité)`. Reste dû = `max(0, pénalité − versé)`.
La saison est celle de la **nuit d'arrivée** seulement (R14).

| Palier | Jours avant l'arrivée, hors haute saison | Jours avant l'arrivée, haute saison | Pénalité |
|---|---|---|---|
| 1 | 14 ou plus | 28 ou plus | 0 % |
| 2 | 7 à 13 | 14 à 27 | 30 % |
| 3 | 2 à 6 | 4 à 13 | 70 % |
| 4 | 0 ou 1, ou arrivée dépassée | 0 à 3, ou arrivée dépassée | 100 % |

Refus d'annulation : réservation inconnue ; déjà annulée ; date d'annulation égale ou postérieure au départ (séjour terminé).

### 4.1 Cas de test déduits de la table

Réservation de Rakoto (Ylang, 10 → 14 janvier 2027, net 456 000, versé 137 000, arrivée hors haute saison) :

| Date d'annulation | Jours avant | Palier | Pénalité | Remboursement | Reste dû | Résultat obtenu |
|---|---|---|---|---|---|---|
| 27 décembre 2026 | 14 | 1 | 0 | 137 000 | 0 | **À COMPLÉTER** |
| 3 janvier 2027 | 7 | 2 | 136 800 | 200 | 0 | **À COMPLÉTER** |
| 5 janvier 2027 | 5 | 3 | 319 200 | 0 | 182 200 | **À COMPLÉTER** |

Réservation Vanille 10 → 15 août 2027 (net 1 458 000, versé 438 000, arrivée en haute saison) :

| Date d'annulation | Jours avant | Palier | Pénalité | Remboursement | Reste dû | Résultat obtenu |
|---|---|---|---|---|---|---|
| 13 juillet 2027 | 28 | 1 | 0 | 438 000 | 0 | **À COMPLÉTER** |
| 28 juillet 2027 | 13 | 3 | 1 020 600 | 0 | 582 600 | **À COMPLÉTER** |
| 6 août 2027 | 4 | 3 | 1 020 600 | 0 | 582 600 | **À COMPLÉTER** |
| 7 août 2027 | 3 | 4 | 1 458 000 | 0 | 1 020 000 | **À COMPLÉTER** |

Les limites de chaque palier sont des bons choix de tests : 14 et 13, 7 et 6, 2 et 1 hors haute saison ; 28 et 27, 14 et 13, 4 et 3 en haute saison.

---

## 5. Réponses aux questions

### Q1. Condition unique de chevauchement (niveau 1)

Deux séjours se chevauchent si l'arrivée de chacun est **strictement avant** le départ de l'autre :

```
arrivée1 < départ2   ET   arrivée2 < départ1
```

| Période 1 | Période 2 | Chevauchement ? | Pourquoi |
|---|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non | `14 < 14` est faux |
| 10 → 14 janvier | 13 → 15 janvier | Oui | `10 < 15` et `13 < 14` |
| 10 → 20 janvier | 12 → 13 janvier | Oui | `10 < 13` et `12 < 20` |
| 10 → 12 janvier | 10 → 12 janvier | Oui | `10 < 12` et `10 < 12` |

Avec `<=` au lieu de `<`, le premier cas serait refusé à tort.

### Q2. Arrivée le jour d'un départ (niveau 1)

Le jour du départ n'est pas une nuit : le client qui part le 14 libère le bungalow le matin, et le client suivant peut arriver l'après-midi du même jour. Aucune nuit n'est partagée. Refuser cette arrivée laisserait le bungalow vide une nuit, donc un revenu perdu pour la gérante. Exemple de la vie réelle : dans un hôtel, un départ à 10 h et une arrivée à 14 h. Dans les données : Rakoto part d'Ylang le 14 janvier, Rasoa y arrive le 14 janvier.

### Q3. « Non cumulable » (R10) et « non applicable » (R9) (niveau 2)

- **Non applicable (R9)** : la remise n'existe pas pour ce séjour, elle n'est même pas candidate. Exemple E : une nuit est de haute saison, donc aucune remise de fidélité, quel que soit le nombre de séjours terminés du client.
- **Non cumulable (R10)** : la remise existe et est calculée, mais elle perd contre une remise plus forte. Exemple C : Faly a droit à 8 % de fidélité, mais la longue durée (10 %) est plus forte. La fidélité est écartée.

Différence : dans C, la remise participe à la comparaison puis perd. Dans E, elle n'y participe pas.

### Q4. Taxe de 28 000 Ar pour 14 nuits (niveau 2)

La taxe est de 2 000 Ar par adulte et par nuit, comptée sur les **7 premières nuits seulement** (R11) : 2 adultes × 7 nuits × 2 000 = 28 000. Les nuits 8 à 14 ne comptent pas. Les enfants sont exonérés.

### Q5. 14 et 15 juillet 2027, annulation 13 jours avant (niveau 3)

Le 14 juillet est en saison moyenne : 13 jours avant tombe dans le palier « 7 à 13 jours », soit 30 %. Le 15 juillet est le premier jour de la haute saison : les seuils sont doublés (R14), et 13 jours avant tombe dans le palier « 4 à 13 jours », soit 70 %. Raison de la gérante : en haute saison elle ne revend pas le bungalow, donc elle exige un délai plus long pour ne rien facturer.

### Q6. Pourquoi ne pas supprimer la ligne (`DELETE`) (niveau 3)

Une suppression efface l'historique. Informations perdues, par exemple :

1. La **pénalité et le reste dû** : après annulation du 28 juillet 2027, la gérante doit encore 582 600 Ar de pénalité non couverte. Sans la ligne, elle ne peut plus les réclamer.
2. La **date d'annulation** et le montant remboursé : impossible de justifier un remboursement ou de traiter un litige.

On perd aussi l'identité du client, la période réservée et les statistiques d'annulation. La suppression logique (`ANNULEE`) garde tout cela, et la réservation ne bloque plus le bungalow.

### Q7. Séquence d'une double réservation, et rôle de `BEGIN IMMEDIATE` (niveau 3)

Sans verrou :

```
Client 1 : vérifie la disponibilité d'Ylang        → libre
Client 2 : vérifie la disponibilité d'Ylang        → libre   (rien n'a encore été écrit)
Client 1 : INSERT de la réservation
Client 2 : INSERT de la réservation                → deux réservations confirmées sur les mêmes nuits
```

Avec `BEGIN IMMEDIATE`, le client 1 prend le verrou d'écriture avant de vérifier. Le client 2 ne peut pas démarrer sa propre transaction d'écriture tant que le client 1 n'a pas fait `COMMIT` (il attend ou reçoit une erreur « occupé »). Quand il y arrive, sa vérification voit la réservation du client 1 et refuse. Vérification et insertion forment ainsi une seule étape indivisible. Preuve : `concurrence.php`.

### Question bonus (si le bonus B est fait)

`À COMPLÉTER` : le déclencheur rend-il `BEGIN IMMEDIATE` inutile ?

---

## 6. Bogue instructif

**Bogue.** La date `2027-2-5` (mois et jour sans zéro) était acceptée à tort comme date valide.

**Pourquoi c'est instructif.** Notre convention compare les dates comme des **textes** (`<`, `>=`), ce qui n'est correct que si toutes les dates ont exactement le format `AAAA-MM-JJ`. Avec `2027-2-5`, la comparaison de texte donnerait des résultats faux (par exemple `2027-2-5` serait « après » `2027-10-1`).

**Correction.** Lecture stricte du format dans `Dates::lire` (commit `91d2e6c`). La validation de format est séparée de la règle métier.

**Vérification.** Essai `curl` avec `2027-2-5` et avec le 30 février 2027 : refus « date invalide ». Jeu d'essai « départ = arrivée » : refus.

**Leçon.** Toute règle qui s'appuie sur une convention (ici le texte `AAAA-MM-JJ`) doit **contrôler** cette convention à l'entrée, sinon l'erreur apparaît plus loin, loin de sa cause.

---

## 7. Ce qui reste à compléter

- [ ] Adresse du dépôt public (en-tête)
- [ ] Résultats obtenus des §4.1 (7 essais d'annulation)
- [ ] Cas limites 11 et 12 : vérifier après le niveau 3
- [ ] §2.2 : adapter les noms de classes à votre code
- [ ] §2.5 : résultat de l'essai à la main de `BEGIN IMMEDIATE`
- [ ] Reformuler les réponses Q1 à Q7 avec vos mots
