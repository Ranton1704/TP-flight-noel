# Répartition des tâches du binôme

TP Flight PHP : Bungalows de Nosy Be

| | Personne A | Personne B |
|---|---|---|
| Nom et prénom | RAFALIMANANTSOA Ranton'Iony Nathanaël | RASOA Miora |
| Numéro étudiant | ETU004242 | ETU004371 |
| Journal de bord | `journal/journal-ETU004242.md` | `journal/journal-ETU004371.md` |
| Journal IA | `journal/journal-ia-ETU004242.md` | `journal/journal-ia-ETU004371.md` |
| Chaîne de responsabilité | **Calendrier** : validation, saisons, week-end, annulation | **Disponibilité et argent** : chevauchement, remises, taxe, acompte, transaction |

---

## 1. Principe : équitable et interdépendant

**Équitable.** Les niveaux 1 et 2 sont terminés. D'après les journaux, A a fait 5 tâches et B en a fait 6, dont le bloc le plus lourd (R8 à R12). Au niveau 3, A reçoit donc un peu plus de travail pour rééquilibrer l'ensemble.

**Interdépendant.** Aucune personne ne peut terminer sa partie seule :

| A a besoin de B pour... | B a besoin de A pour... |
|---|---|
| Créer en base une réservation de haute saison avec net, taxe et acompte (`/reserver`) avant de tester l'annulation | Savoir si la nuit d'arrivée est de haute saison (classe des saisons, R5) |
| Vérifier qu'une réservation annulée ne bloque plus le bungalow (requête SQL de disponibilité, R2) | Libérer le bungalow par l'annulation, pour que « annuler puis recréer » fonctionne |
| Avoir le montant versé (acompte) enregistré correctement | Avoir la validation de la demande (R1, R3, R4) dans `/reserver` |

**Quatre règles de fonctionnement :**

1. Le propriétaire d'une tâche écrit le code, son partenaire **relit et exécute les jeux d'essai**.
2. Chacun répond en priorité aux questions de `NOTES.md` qui portent sur le **code de l'autre** : c'est la preuve que chacun peut expliquer l'ensemble du projet.
3. Chacun commit sur **ses** fichiers. Une correction dans le code de l'autre se fait par un commit du relecteur, noté dans les deux journaux.
4. L'étiquette `niveau-3` n'est posée qu'après les deux relectures croisées.

---

## 2. Déjà fait (niveaux 1 et 2)

D'après les journaux fournis. À vérifier avec `git log --oneline`.

| Niveau | Tâche | Auteur | Hash |
|---|---|---|---|
| 1 | Validation des dates (R1) | A | `91d2e6c` |
| 1 | Contrôle de capacité et d'adulte (R3, R4) | A | `c05a7b1` |
| 1 | Route `POST /devis`, affichage des refus | A | `2a6b9c0` |
| 1 | Condition de chevauchement (R2) | B | `4e1f9a2` |
| 1 | Requête SQL de disponibilité | B | `b73c0d8` |
| 1 | Fermetures dans la disponibilité | B | `7d8e3f4` |
| 2 | Saison de chaque nuit (R5) | A | `e90d41b` |
| 2 | Prix d'une nuit, week-end, arrondi (R6) | A | `18f7a5d` |
| 2 | Séjour minimal (R7) | B | `d4c2e76` |
| 2 | Remises, non-cumul, fidélité (R8 à R10) | B | `3b5a8f1` |
| 2 | Taxe et acompte (R11, R12) | B | `f6e07c3` |

Relectures croisées faites : A a relu `b73c0d8` (suite `7d8e3f4`) et `3b5a8f1` (suite `f6e07c3`). B a relu `91d2e6c` (suite `2a6b9c0`).

Étiquettes : `niveau-1` posée par A (`2a6b9c0`), `niveau-2` posée par B (`f6e07c3`).

---

## 3. Niveau 3 : tâches détaillées

### 3.1 Contrat d'interface (étape 0, à faire ensemble avant tout code)

À recopier dans `NOTES.md`, §2. Les noms sont des propositions, à adapter à votre code.

| Fournisseur | Ce qui est fourni | Entrées | Sorties |
|---|---|---|---|
| A | Calcul de la pénalité d'annulation (classe `Annulation`) | net, versé, date d'arrivée, date d'annulation (en paramètre) | pénalité, remboursement, reste dû, pourcentage appliqué (entiers) |
| B | Réservation sûre (classe `Reservation`) | les champs du formulaire, date du jour | soit la liste des refus, soit l'identifiant créé ; net, taxe, acompte (versé) enregistrés |

Colonnes de `reservation` utilisées par les deux (à confirmer dans `schema.sql`) : net, taxe, acompte versé, statut, pénalité, remboursement, date d'annulation.

### 3.2 Tâches de la personne A (ETU004242) : annulation

| N° | Tâche | Dépend de | Livrable | Terminé quand |
|---|---|---|---|---|
| A1 | **Table de décision** de l'annulation dans `NOTES.md` : une ligne par palier, deux saisons | Rien (à faire **avant** de coder) | Table remplie (R13, R14) | Les 7 essais de l'énoncé se lisent directement dans la table |
| A2 | **Calcul de la pénalité** : jours entre annulation et arrivée avec `Dates` ; saison de la **seule nuit d'arrivée** ; pourcentage ; pénalité `intdiv(net × pct + 50, 100)` ; `remboursement = max(0, versé − pénalité)` ; `reste dû = max(0, pénalité − versé)`. La date d'annulation est un **paramètre**, jamais `date()` | A1, classe des saisons (A, déjà faite) | Classe `Annulation` dans `src/` | Les 3 essais hors haute saison passent sur la réservation de Rakoto, sans passer par la base |
| A3 | **Route `POST /annuler/@id`** : refus si réservation inconnue, déjà annulée, ou date d'annulation égale ou postérieure au départ ; sinon `UPDATE` du statut en `ANNULEE` avec pénalité, remboursement et date. **Jamais de `DELETE`** | A2, B2 (réservation créée) | Route courte, logique dans `src/` | Messages de refus clairs affichés dans la page |
| A4 | **Jeux d'essai d'annulation** : 3 lignes hors haute saison, 4 lignes en haute saison (réservation Vanille 10 → 15 août 2027 créée avec la route de B), puis les autres essais de l'énoncé | A3, B2 | Résultats notés dans le journal de bord | Tous les montants de l'énoncé sont retrouvés |
| A5 | **Captures** : un refus, une annulation | A3 | Images dans le dépôt | Lisibles, avec le résultat visible |
| A6 | **`NOTES.md`** : cas limites des niveaux 1 et 3, réponses Q1, Q3, Q4, Q7 | Code de B à lire | Sections remplies | Les réponses sont reformulées par A |
| A7 | **Relecture de B** : la transaction de réservation (`COMMIT` ou `ROLLBACK` dans **tous** les cas, y compris exception) | B1 poussé | Remarque dans le journal, suite avec hash | Aucun chemin de sortie sans fermeture de la transaction |
| A8 | Pose et pousse l'étiquette `niveau-3` (`git push --tags`) | Relectures A7 et B7 faites | Étiquette visible en ligne | Hash noté dans le journal |

### 3.3 Tâches de la personne B (ETU004371) : réservation sûre

| N° | Tâche | Dépend de | Livrable | Terminé quand |
|---|---|---|---|---|
| B1 | **Méthode de réservation (R15)** : `BEGIN IMMEDIATE` ; revalidation (R1, R3, R4) ; disponibilité (R2) ; séjour minimal (R7) ; devis ; `INSERT` avec l'acompte comme versé ; `COMMIT`. `ROLLBACK` dans tous les autres cas (bloc `try` / `finally`) | Validation de A (déjà faite) | Classe `Reservation` dans `src/` | Aucune sortie sans `COMMIT` ou `ROLLBACK` |
| B2 | **Route `POST /reserver`**, courte. **À pousser en premier**, même minimale, pour débloquer A4 | B1 | Route et message de confirmation ou d'erreur | La réservation Vanille 10 → 15 août 2027 se crée (net 1 458 000, taxe 20 000, acompte 438 000) |
| B3 | **`concurrence.php`** : deux connexions SQLite sur le même fichier. (a) vérification puis insertion **sans verrou** : la double réservation passe. (b) méthode protégée : la seconde demande est refusée tant que la première est en cours | B1 | Script exécutable en ligne de commande | Les deux scénarios affichent un résultat net et reproductible |
| B4 | **Jeux d'essai de réservation** : réserver deux fois de suite le même séjour (le second est refusé), réserver avec un nom de bungalow inexistant (refusé) | B2 | Résultats notés dans le journal de bord | Refus clairs affichés |
| B5 | **Captures** : un devis, une réservation | B2 | Images dans le dépôt | Lisibles |
| B6 | **`NOTES.md`** : cas limites du niveau 2, réponses Q2, Q5, Q6, bogue instructif | Code de A à lire | Sections remplies | Les réponses sont reformulées par B |
| B7 | **Relecture de A** : table de décision et R14 (seuils doublés, seule la nuit d'arrivée compte) | A1 et A2 poussés | Remarque dans le journal, suite avec hash | Les deux saisons de la table sont cohérentes avec R13 et R14 |
| B8 | Exécute les 7 essais d'annulation sur le code de A | A3 | Résultats notés | Montants identiques à l'énoncé |

### 3.4 Tâches qui traversent les deux codes (étape 5)

| Test | Qui crée | Qui annule ou vérifie | Résultat attendu |
|---|---|---|---|
| Annuler puis recréer la **même** réservation | B (`/reserver`) | A (`/annuler`), puis B recrée | Accepté : une réservation annulée ne bloque plus |
| Séjour annulé et fidélité (R9) | B (compte les séjours terminés) | A (annule) | Un séjour annulé ou futur n'est pas compté comme terminé |
| Annulation d'une réservation créée par la route de l'autre | B | A | Net, versé et statut corrects en base |

---

## 4. Ordre de travail et points de passage

```
Étape 0  Ensemble : contrat d'interface (§3.1)
Étape 1  A : A1 puis A2              B : B1 puis B2   ← B2 poussé en premier
Étape 2  A : A3                      B : B3
Étape 3  A : A4, A5                  B : B4, B5, B8
Étape 4  Relectures croisées : A7 et B7 (corrections avec hash dans les journaux)
Étape 5  Tests croisés (§3.4)
Étape 6  A8 : étiquette niveau-3, puis vérification de livraison (§7)
```

| Point de passage | Condition | Débloque |
|---|---|---|
| P0 | Contrat d'interface écrit | Étape 1 |
| P1 | B2 poussé (`/reserver` fonctionne) | A4 en haute saison |
| P2 | A2 poussé (calcul pur) | B7 et B8 |
| P3 | A3 poussé (`/annuler` fonctionne) | B8, étape 5 |
| P4 | A7 et B7 terminés | A8 (étiquette) |

---

## 5. Questions et captures de `NOTES.md`

| Élément | A (ETU004242) | B (ETU004371) | Lien avec le code de l'autre |
|---|---|---|---|
| Q1 : condition de chevauchement | **A** | | Code de B (R2) |
| Q2 : arrivée le jour d'un départ | | **B** | Code de B ; exemple concret |
| Q3 : « non cumulable » et « non applicable » | **A** | | Code de B (R9, R10) |
| Q4 : taxe de 28 000 Ar pour 14 nuits | **A** | | Code de B (R11) |
| Q5 : 14 et 15 juillet | | **B** | Code de A (R14) |
| Q6 : pourquoi pas de `DELETE` | | **B** | Code de A (annulation) |
| Q7 : séquence de la double réservation | **A** | | Code de B (R15) |
| Cas limites (au moins 5) | niveaux 1 et 3 | niveau 2 | |
| Bogue instructif | | **B** | Peut être un bogue relevé par la relecture de A |
| Captures | refus, annulation | devis, réservation | |

---

## 6. Bonus (facultatif)

| Bonus | Responsable | Relecteur | Dépendance |
|---|---|---|---|
| A : prochaine arrivée libre | A | B | Réutilise la requête de disponibilité de B |
| B : déclencheur `CHEVAUCHEMENT` dans `bonus-declencheur.sql` | B | A | Reprend la condition de chevauchement de B |
| Question bonus : le déclencheur rend-il `BEGIN IMMEDIATE` inutile ? | A | B | Utilise `concurrence.php` de B |

---

## 7. Règles Git et journaux

1. **Un commit par tâche**, message court en français (« Ajout du calcul de pénalité d'annulation »), puis `git push` tout de suite.
2. Avant chaque `git push` : `git pull --rebase`. Chacun travaille sur **ses** fichiers pour éviter les conflits.
3. `NOTES.md` est partagé : chacun n'écrit que dans **ses** sections (voir §5), commit et push à chaque ajout.
4. Chaque ligne de journal de bord contient : date et heure, niveau, tâche, **hash de son propre commit**, jeu d'essai vérifié.
5. Le hash écrit dans un journal doit correspondre à un commit **de son auteur**, visible dans l'historique en ligne.
6. Tout usage de l'IA est déclaré dans le **journal IA individuel** (demande, gardée, modifiée ou rejetée, vérification, hash).
7. Les fichiers de journal portent les vrais numéros : `journal-ETU004242.md`, `journal-ETU004371.md`, `journal-ia-ETU004242.md`, `journal-ia-ETU004371.md`.
8. Étiquettes : `niveau-1` (A), `niveau-2` (B), `niveau-3` (A), poussées avec `git push --tags`.

---

## 8. Vérification de livraison

| À vérifier | Responsable | Fait |
|---|---|---|
| Le dépôt s'ouvre en navigation privée, sans connexion | A | [ ] |
| Code complet : routes dans `public/index.php`, classes dans `src/` | A et B | [ ] |
| `concurrence.php` fonctionne, les deux scénarios affichent un résultat net | B | [ ] |
| Les deux journaux de bord sont complétés (hash, relectures, étiquettes) | A et B, chacun le sien | [ ] |
| Les deux journaux IA sont complétés (déclaration, bilan personnel) | A et B, chacun le sien | [ ] |
| Chaque hash d'un journal correspond à un commit de son auteur | A et B | [ ] |
| `NOTES.md` : répartition, architecture, 5 cas limites, table de décision, Q1 à Q7, bogue instructif | A et B | [ ] |
| Quatre captures d'écran : devis, refus, réservation, annulation | B (devis, réservation), A (refus, annulation) | [ ] |
| Étiquettes `niveau-1`, `niveau-2`, `niveau-3` poussées | A et B | [ ] |
| Aucun mot de passe, clé ou donnée personnelle réelle dans le dépôt | A et B | [ ] |
| Chacun peut expliquer **tout** le code en séance | A et B | [ ] |
