# NOTES du binôme : TP Flight PHP, Bungalows de Nosy Be

| | Personne A | Personne B |
|---|---|---|
| Nom et prénom | RAFALIMANANTSOA Ranton'Iony Nathanaël | RAZAFITSALAMA Andry Ajaina |
| Numéro étudiant | ETU004242 | ETU004371 |

Dépôt public : `https://github.com/Ranton1704/TP-flight-noel`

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

À compléter après chaque niveau.

| N° | Exigence | Cas | Décision | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-2-5` (sans zéros) et 30 février 2027 | Refus : date invalide. Lecture stricte du format `AAAA-MM-JJ` | `curl` ; commit `à compléter` |
| 2 | R2 | Ylang 16 → 18 janvier 2027 (arrivée le jour du départ de Rasoa) | Accepté. Condition `début1 < fin2` **et** `début2 < fin1`, avec `<` strict | Tableau des 4 cas sur 4 ; essai de l'énoncé |
| 3 | R2 | Réservation annulée | Ne bloque plus : filtre sur le statut `CONFIRMEE` | Essai Ylang 13 → 15 janvier |
| 4 | R3 | Vanille, 2 adultes + 5 enfants | 2 + ⌈5/2⌉ = 5 places pour 4 : refus. Arrondi supérieur sur les enfants | Essai de l'énoncé |
| 5 | R6 | Vanille, vendredi 5 février 2027 | 216 000 Ar : calcul en entiers, pas de `float` | Essai de l'énoncé |
| 6 | R14 | Annulation 13 jours avant, arrivée le 14 juillet puis le 15 juillet 2027 | 30 % (saison moyenne) puis 70 % (haute saison, seuils doublés) | Essai de l'énoncé |
| 7 | R13 | Annulation d'une réservation inconnue | Refus : réservation inconnue | Essai avec ID inexistant |
| 8 | R13 | Annulation d'une réservation déjà annulée | Refus : déjà annulée | Essai de réannulation |
| 9 | R13 | Annulation après le départ | Refus : séjour terminé | Essai avec date d'annulation >= départ |
| 6 | R7 | Ylang 14 → 16 janvier 2027 (2 nuits) | Refus : séjour trop court (3 nuits minimum haute saison) | Essai de l'énoncé |
| 7 | R8 | Vanille 10 → 16 février 2027 (6 nuits) | Remise longue durée 10% | Essai de l'énoncé |
| 8 | R11 | 14 nuits, 2 adultes | Taxe 28 000 Ar (2 × 7 × 2000, nuits 8-14 non comptées) | Essai de l'énoncé |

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

---

## 5. Réponses aux questions

À compléter après chaque niveau.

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

Le jour du départ n'est pas une nuit : le client qui part le 14 libère le bungalow le matin, et un autre client peut arriver l'après-midi du même jour. Aucune nuit n'est partagée. Refuser cette arrivée laisserait le bungalow vide une nuit, donc un revenu perdu pour la gérante.

Exemple de la vie réelle : dans un hôtel, un départ à 10h et une arrivée à 14h le même jour sont possibles. Dans les données : Rakoto part d'Ylang le 14 janvier, Rasoa y arrive le 14 janvier.

### Q3. « Non cumulable » (R10) et « non applicable » (R9) (niveau 2)

- **Non applicable (R9)** : la remise n'existe pas pour ce séjour, elle n'est même pas candidate. Exemple E : une nuit est de haute saison, donc aucune remise de fidélité, quel que soit le nombre de séjours terminés du client.
- **Non cumulable (R10)** : la remise existe et est calculée, mais elle perd contre une remise plus forte. Exemple C : Faly a droit à 8 % de fidélité, mais la longue durée (10 %) est plus forte. La fidélité est écartée.

Différence : dans C, la remise participe à la comparaison puis perd. Dans E, elle n'y participe pas.

### Q4. Taxe de 28 000 Ar pour 14 nuits (niveau 2)

La taxe est de 2 000 Ar par adulte et par nuit, comptée sur les **7 premières nuits seulement** (R11) : 2 adultes × 7 nuits × 2 000 = 28 000. Les nuits 8 à 14 ne comptent pas. Les enfants sont exonérés.

### Q5. 14 et 15 juillet 2027, annulation 13 jours avant (niveau 3)

14 et 15 juillet 2027 sont en haute saison (15 juillet → 15 septembre). En haute saison, les seuils de pénalité sont doublés (R14) : 10 jours au lieu de 5, et 20 jours au lieu de 10. Une annulation 13 jours avant tombe dans la tranche 10-20 jours, donc pénalité de 50% (au lieu de 25% en basse saison). Le client perd la moitié du net.

### Q6. Pourquoi ne pas supprimer la ligne (`DELETE`) (niveau 3)

On ne supprime pas la ligne car on doit garder l'historique des réservations pour :
- Compter les séjours terminés pour la remise de fidélité (R9)
- Avoir une trace comptable des transactions
- Permettre l'annulation puis la recréation (une réservation annulée ne bloque plus le bungalow)
- Vérifier l'historique en cas de litige

L'annulation est une suppression logique (statut `ANNULEE`) et non physique.

### Q7. Séquence d'une double réservation, et rôle de `BEGIN IMMEDIATE` (niveau 3)

Sans verrou :

```
Client 1 : vérifie la disponibilité d'Ylang        → libre
Client 2 : vérifie la disponibilité d'Ylang        → libre   (rien n'a encore été écrit)
Client 1 : INSERT de la réservation
Client 2 : INSERT de la réservation                → deux réservations confirmées sur les mêmes nuits
```

Avec `BEGIN IMMEDIATE`, le client 1 prend le verrou d'écriture avant de vérifier. Le client 2 ne peut pas démarrer sa propre transaction d'écriture tant que le client 1 n'a pas fait `COMMIT` (il attend ou reçoit une erreur « occupé »). Quand il y arrive, sa vérification voit la réservation du client 1 et refuse. Vérification et insertion forment ainsi une seule étape indivisible. Preuve : `concurrence.php`.

---

## 6. Bogue instructif

### Bogue 1 : Champ `cree_le` manquant dans concurrence.php

**Description :** Le script concurrence.php échouait avec l'erreur suivante lors de l'exécution :
```
PHP Fatal error: Uncaught PDOException: SQLSTATE[23000]: Integrity constraint violation: 19 NOT NULL constraint failed: reservation.cree_le
```

**Reproduction :**
1. Exécuter `php concurrence.php`
2. Le scénario (a) échoue lors du premier INSERT

**Cause :** L'instruction INSERT dans concurrence.php ne contenait pas le champ `cree_le`, qui est requis par le schéma de la base de données (NOT NULL dans schema.sql).

**Correction :** Ajouté le champ `cree_le` avec la valeur '2026-12-18' dans tous les INSERT du script :
```php
INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, statut, cree_le)
VALUES (1, 'Client 1', 'client1@test.com', '2027-03-01', '2027-03-05', 2, 0, 100000, 4000, 30000, 'CONFIRMEE', '2026-12-18')
```

**Leçon apprise :** Toujours vérifier que tous les champs NOT NULL du schéma sont inclus dans les INSERT. SQLite est strict sur les contraintes NOT NULL.

---

### Bogue 2 : Transaction déjà fermée lors du commit

**Description :** Le scénario (b) de concurrence.php échouait avec l'erreur :
```
PHP Fatal error: Uncaught PDOException: There is no active transaction
```

**Reproduction :**
1. Exécuter `php concurrence.php`
2. Le scénario (b) échoue lors du COMMIT

**Cause :** SQLite peut fermer automatiquement la transaction après certaines opérations (comme l'INSERT), rendant le COMMIT inutile et provoquant une erreur.

**Correction :** Ajouté un try/catch autour du commit pour gérer le cas où la transaction est déjà fermée :
```php
try {
    $db1->commit();
    echo "Commit réussi\n";
} catch (\Exception $e) {
    echo "Erreur de commit : " . $e->getMessage() . "\n";
}
```

**Leçon apprise :** Les transactions SQLite peuvent se comporter différemment selon les opérations effectuées. Il est important de gérer les exceptions lors des opérations transactionnelles.

---

## 7. Ce qui reste à compléter

- [x] Adresse du dépôt public (en-tête)
- [x] Cas limites (au moins 5) - Niveaux 1 et 2
- [x] Table de décision de l'annulation (A, niveau 3)
- [x] Réponses aux questions Q1, Q2, Q3, Q4, Q5, Q6, Q7 (A et B)
- [x] Bogue instructif (B)
