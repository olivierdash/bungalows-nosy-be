<?php
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Tarification;

$pass = 0; $fail = 0;
function check(string $label, bool $ok): void {
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? "✓ " : "✗ ") . $label . "\n";
}

// --- R5 : saison (bornes) ---
check("14 juillet : moyenne (120)",   Tarification::coefficientSaison('2027-07-14') === 120);
check("15 juillet : haute (150)",     Tarification::coefficientSaison('2027-07-15') === 150);
check("15 septembre : haute (150)",   Tarification::coefficientSaison('2027-09-15') === 150);
check("16 septembre : moyenne (120)", Tarification::coefficientSaison('2027-09-16') === 120);
check("5 janvier : haute (150)",      Tarification::coefficientSaison('2027-01-05') === 150);
check("6 janvier : basse (100)",      Tarification::coefficientSaison('2027-01-06') === 100);
check("14 décembre : basse (100)",    Tarification::coefficientSaison('2027-12-14') === 100);
check("15 décembre : haute (150)",    Tarification::coefficientSaison('2027-12-15') === 150);

// --- R6 : prix d'une nuit (Vanille, 180 000) ---
check("jeudi 4 février : 180 000",    Tarification::prixNuit(180000, '2027-02-04') === 180000);
check("vendredi 5 février : 216 000", Tarification::prixNuit(180000, '2027-02-05') === 216000);
check("samedi 6 février : 216 000",   Tarification::prixNuit(180000, '2027-02-06') === 216000);
check("dimanche 7 février : 180 000", Tarification::prixNuit(180000, '2027-02-07') === 180000);
check("vendredi 16 juillet : 324 000", Tarification::prixNuit(180000, '2027-07-16') === 324000);
check("arrondi 0,5 vers le haut : 150 002", Tarification::prixNuit(100001, '2027-08-10') === 150002);

// --- R7 : séjour minimal ---
check("24 → 27 déc. : 5",   Tarification::sejourMinimal('2027-12-24', '2027-12-27') === 5);
check("14 → 16 juil. : 3",  Tarification::sejourMinimal('2027-07-14', '2027-07-16') === 3);
check("20 → 23 déc. : 3",   Tarification::sejourMinimal('2027-12-20', '2027-12-23') === 3);
check("4 → 5 février : 1",  Tarification::sejourMinimal('2027-02-04', '2027-02-05') === 1);
check("23 → 24 déc. : 3 (nuit du 23 seulement)", Tarification::sejourMinimal('2027-12-23', '2027-12-24') === 3);
check("24 → 25 déc. : 5",   Tarification::sejourMinimal('2027-12-24', '2027-12-25') === 5);
check("1er → 2 janv. : 5",  Tarification::sejourMinimal('2028-01-01', '2028-01-02') === 5);
check("2 → 3 janv. : 3",    Tarification::sejourMinimal('2028-01-02', '2028-01-03') === 3);
check("28 déc. → 3 janv. : 5", Tarification::sejourMinimal('2027-12-28', '2028-01-03') === 5);

echo "\n$pass passés, $fail échoués\n";
exit($fail ? 1 : 0);