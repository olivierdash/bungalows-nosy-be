# Journal de bord individuel

**Nom et prénom :** TAHIRINIAINA Sarobidy Olivier
**Numéro étudiant :** ETU004157
**Binôme avec :** NOMENJANAHARY Faniry Anthony (ETU003919)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h03|1 |Ajout validation dates |93704a0 |5 passés, 0 échoués | |
| 2 | 18/12 12h46| 1 | Ajout controle capacite et duree |c896f26 |11 passés, 0 échoués | |
| 3 | 18/12 12h50 | 1 | Tests du devis sur les 15 jeux d'essai et le cumul des refus | 6bad796 | 17 passés, 0 échoués | Attente d'un test corrigée : 31 nuits + fermeture donnent 2 refus |
| 4 | 18/12 13h01 | 1 | Notes du niveau 1 (Q1, Q2, cas limites, architecture, bogue) | 1244993 | | |
| 5 | 18/12 13h30 | 2 | Saison (R5) et prix d'une nuit avec week-end (R6) | 5b7ffd7 | 8 dates de saison et 5 prix de nuit vérifiés | |
| 6 | 18/12 14h | 2 | Séjour minimal (R7) | 0b6c1ce | 8 séjours vérifiés (5, 3, 3, 1, 3, 5, 5, 3) | |
| 7 | 18/12 14h20 | 2 | Tests du niveau 2 (R5 à R7) | c3b2499 | 23 passés, 0 échoués | |
| 8 | 18/12 15h10 | 2 | Correction de l'ordre des contrôles (R2 et R7 seulement si la demande est valide) et séjour minimal branché dans le devis | ebba93d | 20 passés, 0 échoués | Le test d'origine avait raison : le bogue était dans le code |
| 9 | 18/12 15h23 | 2 | Prix de chaque nuit (saison, week-end) branché dans le devis | a6b805a | Cas A et H de l'énoncé identiques, sous-total du cas B correct | Remises d'Anthony attendues pour B |
| 10 | 18/12 15h27 | 2 | Tests du devis (cas A et H de l'énoncé) | c356616 | 25 passés, 0 échoués | |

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
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
