# Répartition des tâches du binôme

TP Flight PHP : Bungalows de Nosy Be

| | Personne A | Personne B |
|---|---|---|
| Nom et prénom | RAFALIMANANTSOA Ranton'Iony Nathanaël | RAZAFITSALAMA Andry Ajaina |
| Numéro étudiant | ETU004242 | ETU004371 |
| Journal de bord | `journal/journal-ETU004242.md` | `journal/journal-ETU004371.md` |
| Journal IA | `journal/journal-ia-ETU004242.md` | `journal/journal-ia-ETU004371.md` |

---

## Répartition par niveau (selon tp-etudiant.md)

| Niveau | Personne A (ETU004242) | Personne B (ETU004371) |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R15) |

---

## Détail des tâches

### Niveau 1

**Personne A (ETU004242) :**
- [x] R1 : Validation des dates (format AAAA-MM-JJ, arrivée pas dans le passé, départ > arrivée)
- [x] R3 : Contrôle de capacité (adultes + enfants/2 arrondi supérieur)
- [x] R4 : Durée maximale (30 nuits) et au moins un adulte
- [x] Route POST /devis (partie validation)

**Personne B (ETU004371) :**
- [x] R2 : Condition de chevauchement (arrivée1 < départ2 ET arrivée2 < départ1)
- [x] R2 : Requête SQL de disponibilité (réservations CONFIRMEE)
- [x] R2 : Prise en compte des fermetures
- [x] Intégration dans POST /devis
- [x] Jeux d'essai

### Niveau 2

**Personne A (ETU004242) :**
- [x] R5 : Saison de chaque nuit
- [x] R6 : Prix d'une nuit (saison × week-end)

**Personne B (ETU004371) :**
- [x] R7 : Séjour minimal (réalisé par A)
- [x] R8 : Remise de longue durée (réalisé par A)
- [x] R9 : Remise de fidélité (réalisé par A)
- [x] R10 : Non-cumul des remises (réalisé par A)
- [x] R11 : Taxe de séjour (réalisé par A)
- [x] R12 : Acompte (réalisé par A)

### Niveau 3

**Personne A (ETU004242) :**
- [x] R13 : Pénalité d'annulation
- [x] R14 : Haute saison (seuils doublés)
- [x] Route POST /annuler/@id
- [x] Table de décision

**Personne B (ETU004371) :**
- [x] R15 : Transaction BEGIN IMMEDIATE
- [x] Route POST /reserver
- [x] Script concurrence.php

---

## Interdépendances

- Au niveau 2, B a besoin du prix des nuits écrit par A : convenez ensemble des noms des méthodes avant de commencer.
- Au niveau 3, A a besoin de la route `/reserver` de B pour tester l'annulation en haute saison.

---

## Questions à répondre dans NOTES.md

| Question | Responsable | Statut |
|---|---|---|
| Q1 : Condition unique de chevauchement | A | [ ] |
| Q2 : Arrivée le jour d'un départ | B | [ ] |
| Q3 : « Non cumulable » et « non applicable » | A | [ ] |
| Q4 : Taxe de 28 000 Ar pour 14 nuits | A | [ ] |
| Q5 : 14 et 15 juillet 2027 | B | [ ] |
| Q6 : Pourquoi ne pas supprimer (DELETE) | B | [ ] |
| Q7 : Séquence de la double réservation | A | [ ] |

---

## Règles de travail

1. Un commit par tâche, avec message court en français.
2. Chacun relit le code de l'autre avant de passer au niveau suivant.
3. Chacun tient son propre journal de bord et journal IA.
4. Étiquettes : `niveau-1` (A), `niveau-2` (B), `niveau-3` (A).
