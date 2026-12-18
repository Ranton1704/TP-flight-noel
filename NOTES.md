# NOTES du binôme : TP Flight PHP, Bungalows de Nosy Be

| | Personne A | Personne B |
|---|---|---|
| Nom et prénom | RAFALIMANANTSOA Ranton'Iony Nathanaël | RAZAFITSALAMA Andry Ajaina |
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

À compléter après chaque niveau.

| N° | Exigence | Cas | Décision | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Ylang 16 → 18 janvier 2027 (arrivée le jour du départ de Rasoa) | Accepté | Condition `arrivée1 < depart2` ET `arrivee2 < depart1` |
| 2 | R2 | Ylang 14 → 16 janvier 2027 (arrivée le jour du départ de Rasoa) | Accepté | Pas de nuit commune |
| 3 | R2 | Réservation annulée | Accepté | Filtre sur statut 'CONFIRMEE' |
| 4 | R2 | Fermeture Vanille 1er → 8 mars | 27 fév → 1er mars accepté, 2 → 4 mars refusé | Mêmes bornes que réservations |
| 5 | | | | |

---

## 4. Table de décision de l'annulation (R13, R14)

À compléter au niveau 3.

---

## 5. Réponses aux questions

À compléter après chaque niveau.

### Q1. Condition unique de chevauchement (niveau 1)

À compléter par A.

### Q2. Arrivée le jour d'un départ (niveau 1)

Le jour du départ n'est pas une nuit : le client qui part le 14 libère le bungalow le matin, et un autre client peut arriver l'après-midi du même jour. Aucune nuit n'est partagée. Refuser cette arrivée laisserait le bungalow vide une nuit, donc un revenu perdu pour la gérante.

Exemple de la vie réelle : dans un hôtel, un départ à 10h et une arrivée à 14h le même jour sont possibles. Dans les données : Rakoto part d'Ylang le 14 janvier, Rasoa y arrive le 14 janvier.

### Q3. « Non cumulable » (R10) et « non applicable » (R9) (niveau 2)

À compléter par A.

### Q4. Taxe de 28 000 Ar pour 14 nuits (niveau 2)

À compléter par A.

### Q5. 14 et 15 juillet 2027, annulation 13 jours avant (niveau 3)

À compléter par B.

### Q6. Pourquoi ne pas supprimer la ligne (`DELETE`) (niveau 3)

À compléter par B.

### Q7. Séquence d'une double réservation, et rôle de `BEGIN IMMEDIATE` (niveau 3)

À compléter par A.

---

## 6. Bogue instructif

À compléter après avoir rencontré un bogue intéressant.

---

## 7. Ce qui reste à compléter

- [ ] Adresse du dépôt public (en-tête)
- [ ] Cas limites (au moins 5)
- [ ] Table de décision de l'annulation
- [ ] Réponses aux questions Q1 à Q7
- [ ] Bogue instructif
