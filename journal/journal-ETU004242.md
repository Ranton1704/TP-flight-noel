# Journal de bord individuel

**Nom et prénom :** RAFALIMANANTSOA Ranton'Iony Nathanaël
**Numéro étudiant :** ETU004242
**Binôme avec :** RAZAFITSALAMA Andry Ajaina (ETU004371)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | 18/12 11h10 | 1 | Validation des dates (R1) | 8602cc4 | Date invalide : refus | |
| 1 | 18/12 11h15 | 1 | Contrôle de capacité et adulte (R3, R4) | 8602cc4 | Vanille 2/5 : refus | |
| 2 | 18/12 11h20 | 1 | Condition de chevauchement (R2) | 8602cc4 | Ylang 16→18 janvier : accepté | |
| 3 | 18/12 11h25 | 1 | Requête SQL de disponibilité | 8602cc4 | Ylang 13→15 janvier : refus | |
| 4 | 18/12 11h30 | 1 | Fermetures dans la disponibilité | 8602cc4 | Vanille 2→4 mars : refus | |
| 5 | 18/12 11h35 | 1 | Route POST /devis, affichage des refus | 8602cc4 | Tous les essais de l'énoncé | |
| 6 | 18/12 11h40 | 2 | Saison de chaque nuit (R5) | e9f1eb2 | 15 décembre : haute saison | |
| 7 | 18/12 11h45 | 2 | Prix d'une nuit, week-end, arrondi (R6) | e9f1eb2 | Vendredi 5 février : 216 000 Ar | |
| 8 | 18/12 11h50 | 2 | Séjour minimal (R7) | e9f1eb2 | 14→16 juillet : refus (3 nuits min) | |
| 9 | 18/12 11h55 | 2 | Remises, taxe, acompte (R8 à R12) | e9f1eb2 | Exemple B : acompte 360 000 Ar | |
| 10 | 18/12 12h00 | 2 | Intégration devis dans POST /devis | e9f1eb2 | Tous les essais de l'énoncé | |
| 11 | 18/12 12h10 | 3 | Table de décision de l'annulation (R13, R14) | dd0300f | Table remplie dans NOTES.md | |
| 12 | 18/12 12h15 | 3 | Calcul de la pénalité (classe Annulation) | dd0300f | Réservation Rakoto : 3 essais hors haute saison | |
| 13 | 18/12 12h20 | 3 | Route POST /annuler/@id | dd0300f | Refus clairs affichés | |
| 14 | 18/12 12h25 | 3 | Jeux d'essai d'annulation | dd0300f | 7 essais de l'énoncé | |
| 15 | 18/12 12h30 | 3 | Cas limites niveau 3 dans NOTES.md | dd0300f | Cas 6-9 ajoutés | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `Niveau1` | 8602cc4 |
| 2 | `Niveau2` | b88c7fe |
| 3 | `niveau-3` | À créer après relectures croisées |
