<?php
// tests/niveau1.php
require __DIR__ . '/../vendor/autoload.php';
use Bungalows\ValidateurDemande;

$pass = 0; $fail = 0;
function check(string $label, bool $ok): void {
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? "✓ " : "✗ ") . $label . "\n";
}

$jour = '2026-12-18';

// --- R1 ---
check("30 février refusé",   ValidateurDemande::validerDates('2027-02-30', '2027-03-04', $jour) !== []);
check("départ = arrivée",    ValidateurDemande::validerDates('2027-02-10', '2027-02-10', $jour) !== []);
check("arrivée passée",      ValidateurDemande::validerDates('2026-12-10', '2026-12-12', $jour) !== []);
check("arrivée = aujourd'hui OK", ValidateurDemande::validerDates($jour, '2026-12-21', $jour) === []);
check("dates valides OK",    ValidateurDemande::validerDates('2027-02-10', '2027-02-13', $jour) === []);

echo "\n$pass passés, $fail échoués\n";
exit($fail ? 1 : 0);