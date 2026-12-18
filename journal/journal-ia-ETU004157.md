# Journal d'usage de l'IA individuel

**Nom et prénom :** TAHIRINIAINA Sarobidy Olivier
**Numéro étudiant :** ETU004157
**Binôme avec :** NOMENJANAHARY Faniry Anthony (ETU003919)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

| 1 | hh | Claude (Anthropic), Sonnet 5.5 | Relecture de ma validation et du contrôleur par rapport à R1, R3, R4 | Gardée | Aucune : la garde proposée dans validerDuree n'a pas été appliquée | Lecture du code, tests/niveau1.php (11 sur 11) | c896f26 |
| 2 | 12h38 | Claude (Anthropic), Sonnet 5.5 | Tests du devis sur les 15 jeux d'essai du niveau 1 | Modifiée, puis corrigée | Test « plus de 30 nuits » séparé en deux sur conseil de l'IA, qui jugeait l'attente d'1 refus fausse. C'était une erreur : le test avait raison, voir la ligne 7 | tests/niveau1_devis.php : 17 sur 17, puis 20 sur 20 après correction | 6bad796 |
| 3 | 13h15 | Claude (Anthropic), Sonnet 5.5 | Réponses de NOTES.md : Q1, Q2, cas limites, architecture, bogue | Modifiée | <ce que tu as changé ou relu toi-même> | Relecture, comparaison avec l'énoncé | 1244993 |
| 4 | 14h10 | Claude (Anthropic), Sonnet 5.5 | Saison (R5) et prix d'une nuit avec week-end (R6) | Gardée | Aucune | 8 dates de saison et 5 prix de nuit vérifiés à la main | 5b7ffd7 |
| 5 | hh | Claude (Anthropic), Sonnet 5.5 | Séjour minimal (R7) | Gardée | Aucune | 8 séjours vérifiés à la main | 0b6c1ce |
| 6 | hh | Claude (Anthropic), Sonnet 5.5 | Tests du niveau 2 (R5 à R7) | Gardée | Aucune | tests/niveau2.php : 23 sur 23 | c3b2499 |
| 7 | hh | Claude (Anthropic), Sonnet 5.5 | Brancher R7 et corriger l'ordre des contrôles dans le devis | Gardée | Aucune | tests/niveau1_devis.php : 20 sur 20 | ebba93d |
| 8 | 15h12 | Claude (Anthropic), Sonnet 5.5 | Brancher le prix de chaque nuit (saison, week-end) dans le devis | Gardée | Aucune | Cas A et H de l'énoncé identiques, sous-total du cas B correct | a6b805a |
| 9 | 15h22 | Claude (Anthropic), Sonnet 5.5 | Tests du devis sur les cas A et H de l'énoncé | Gardée | Aucune | tests/niveau2.php : 25 sur 25 | c356616 |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
    Je teste et je relis ce qu'il a fait
2. Une chose comprise grâce à elle :
   
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
