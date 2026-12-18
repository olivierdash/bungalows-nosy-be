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
| 9 | R4 + R2 | Vanille, 10 février → 13 mars (31 nuits, traverse la fermeture) | Un seul refus, la durée. La disponibilité (R2) n'est contrôlée que si la demande est valide (énoncé, §2.4) | tests/niveau1_devis.php, « Vanille 31 nuits + fermeture : seul le refus de durée » |
| 10 | R3 + R4 | Ylang, 0 adulte, 5 enfants, 31 nuits | Trois refus affichés ensemble : adulte, capacité et durée | tests/niveau1_devis.php, « cumul : 3 refus ensemble » |
| 11 | R7 | Vanille, 14 → 16 juillet 2027 (2 nuits, celle du 15 est de haute saison) | Refusé : 3 nuits minimum. Le minimum se teste sur toutes les nuits, pas seulement la première | tests/niveau1_devis.php, « Vanille 14→16 juil. 2027 : refus (3 nuits minimum) » |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. il y a chevauchement si : arrivée1 < départ2   ET   arrivée2 < départ1

2. Parce que la personne peut partir le meme jour, par exemple il arrive le matin et part l'apres midi.

3. **Non cumulable (R10) vs non applicable (R9) :** dans l'exemple C, le client est éligible à la remise de fidélité (8 %), mais la remise de longue durée (10 %) est plus forte : les deux ne s'additionnent pas, on applique donc uniquement la plus forte (R10). Dans l'exemple E, la haute saison empêche purement et simplement l'existence de la remise de fidélité : elle est exclue dès le départ (R9).

4. **Taxe de 28 000 Ar pour 14 nuits (exemple F) :** d'après R11, la taxe de séjour (2 000 Ar par adulte et par nuit) n'est facturée que sur les **7 premières nuits**. Pour 2 adultes, cela donne `2 × 2 000 × 7 = 28 000 Ar`.

5. **14 juillet vs 15 juillet annulés à J-13 :** d'après R14, seule la **nuit d'arrivée** détermine si les seuils d'annulation sont doublés. Le 14 juillet est en saison moyenne (7 à 13 jours → 30 %), tandis que le 15 juillet est en haute saison (seuils doublés : 14 à 27 jours → 30 %, et 4 à 13 jours → 70 %).

6. **Pourquoi ne pas faire un `DELETE` :** supprimer la ligne ferait perdre des informations essentielles pour la gérante, notamment la **traçabilité financière** (pénalité retenue, remboursement effectué, reste dû, acompte versé) et l'**historique client/litige** (dates réservées et date d'annulation).

7. **Course entre deux clients et `BEGIN IMMEDIATE` :**
   - Séquence du bogue sans verrou : Client A vérifie la disponibilité (0 conflit) → Client B vérifie la disponibilité (0 conflit) → Client A insère → Client B insère = **double réservation**.
   - `BEGIN IMMEDIATE` demande le verrou d'écriture SQLite dès l'ouverture de la transaction. Tant que A n'a pas fait `COMMIT` ou `ROLLBACK`, B ne peut pas démarrer sa transaction d'écriture sur un état périmé et échoue ou revalide après le commit de A.
  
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


**Symptôme.** Le test « Vanille 10 février → 13 mars : 1 refus » échouait : le contrôleur
renvoyait 2 refus, la durée et la fermeture.

**Première explication, fausse.** J'avais conclu que le test se trompait, parce que ce
séjour traverse la fermeture de Vanille et que « les refus se cumulent ». J'ai alors
modifié le test pour attendre 2 refus, et il est passé.

**Cause réelle.** Le §2.4 de l'énoncé dit que la disponibilité (R2) et le séjour minimal
(R7) ne sont contrôlés **que si la demande est valide**, c'est-à-dire sans refus de R1,
R3 ni R4. Mon code contrôlait R2 dès que les dates étaient valides. Le test d'origine
avait raison, et c'est le code qui était faux.

**Comment je l'ai vu.** En relisant le §2.4 pour brancher R7 dans le contrôleur. Un
assistant IA m'avait d'abord fait « corriger » le test en citant ce paragraphe à contresens.

**Correction.** Dans `construireDevis`, R7 et R2 sont placés dans un second `if`, qui ne
s'exécute que si la liste des refus de R3 et R4 est vide. Le test attend de nouveau un
seul refus pour ce séjour.

**Leçon.** Quand un test et le code ne sont pas d'accord, je relis l'énoncé avant de
décider qui a tort. Je ne modifie pas un test pour le faire passer sans comprendre
pourquoi il échoue.