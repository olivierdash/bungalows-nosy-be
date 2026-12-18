# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1, R3, R4| |
| 2 | R5 a R7| |
| 3 | R13, R14| |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
- ValidateurDemande.php


## Cas limites repérés (au moins 5)

## Cas limites (niveau 1)

| N° | Exigence | Cas | Décision | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Arrivée le jour même (2026-12-18 → 2026-12-21, date du jour 2026-12-18) | Accepté : seule une arrivée strictement avant le jour est « dans le passé » | tests/niveau1.php, « arrivée = aujourd'hui OK » |
| 2 | R1 | Départ = arrivée (10 → 10 février) | Refusé : le départ doit être strictement après l'arrivée | tests/niveau1.php, « départ = arrivée » |
| 3 | R1 | 30 février 2027 | Refusé, et c'est le seul refus affiché (les autres contrôles ne sont pas faits) | tests/niveau1_devis.php, « 30 février : 1 seul refus » |
| 4 | R4 | 30 nuits, puis 31 nuits | 30 accepté, 31 refusé | tests/niveau1.php, « 30 nuits : OK » et « 31 nuits : refus » |
| 5 | R3 | 2 enfants = 1 place, 3 enfants = 2 places (arrondi supérieur). Vanille 2/4 contre 2/5 | 2 adultes + 4 enfants = 4 places : accepté. 2 adultes + 5 enfants = 5 places : refusé | tests/niveau1.php, « Vanille 2/4 : OK » et « 2/5 : refus » |
| 6 | R3 + R4 | 0 adulte et 1 enfant (Vanille) | Un seul refus, « au moins un adulte » : 1 enfant = 1 place, la capacité n'est pas dépassée | tests/niveau1_devis.php, « Vanille 0/1 : adulte » |
| 7 | R2 | Arrivée le jour d'un départ (Ylang 16 → 18 janvier, Rasoa part le 16) | Accepté : le jour du départ n'est pas une nuit | tests/niveau1_devis.php, « Ylang 16→18 janv : accepté » |
| 8 | R2 | Fermeture de Vanille, du 1er (inclus) au 8 mars (exclu) | 27 fév → 1er mars et 8 → 10 mars acceptés, 2 → 4 mars refusé | tests/niveau1_devis.php, les trois lignes sur Vanille |
| 9 | R4 + R2 | Vanille, 10 février → 13 mars (31 nuits, traverse la fermeture) | Deux refus affichés ensemble : durée et fermeture | tests/niveau1_devis.php, « plus de 30 nuits (Vanille) + fermeture : 2 refus » |
| 10 | R3 + R4 | Ylang, 0 adulte, 5 enfants, 31 nuits | Trois refus affichés ensemble : adulte, capacité et durée | tests/niveau1_devis.php, « cumul : 3 refus ensemble » |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. il y a chevauchement si : arrivée1 < départ2   ET   arrivée2 < départ1

2. Parce que la personne peut partir le meme jour, par exemple il arrive le matin et part l'apres midi.


## Bogue le plus instructif

## Un bogue instructif

**Symptôme.** Le test « plus de 30 nuits : refus » de tests/niveau1_devis.php échouait
(15 passés, 1 échoué). Il attendait 1 refus pour Vanille, du 10 février au 13 mars 2027.

**Cause.** Ce séjour de 31 nuits traverse la fermeture de Vanille (du 1er au 8 mars).
Le contrôleur renvoyait donc 2 refus : durée trop longue et bungalow fermé. Le code
était juste (l'énoncé, §2.4, dit que les refus s'affichent ensemble). C'est le test
qui était faux : son attente ne tenait pas compte des données de démonstration.

**Correction.** Le test a été séparé en deux. Sur Ylang (bungalow libre en février),
31 nuits donnent 1 seul refus. Sur Vanille, 31 nuits donnent 2 refus, ce qui vérifie
le cumul.

**Leçon.** Quand un test échoue, il faut vérifier les deux côtés : le code, et ce que
le test suppose. Pour isoler une règle, on choisit des données qui ne déclenchent pas
d'autres règles (ici, un bungalow sans fermeture). Un échec n'est pas toujours un
bogue du code.