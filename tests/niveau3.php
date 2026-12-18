<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Models\Reservation;
use Bungalows\Tarification;

function assertEq($actual, $expected, string $label): void
{
    if ($actual !== $expected) {
        fwrite(STDERR, "ECHEC [{$label}] : attendu=" . var_export($expected, true) . " obtenu=" . var_export($actual, true) . "\n");
        exit(1);
    }
    echo "OK [{$label}]\n";
}

$db = Base::ouvrir();

// Vérifier que les réservations de démonstration existent (Rakoto = Ylang 2027-01-10 -> 2027-01-14)
$stmt = $db->prepare("SELECT * FROM reservation WHERE email = ? AND arrivee = '2027-01-10'");
$stmt->execute(['rakoto@exemple.mg']);
$rakoto = $stmt->fetch(PDO::FETCH_ASSOC);
assertEq(is_array($rakoto), true, 'Réservation Rakoto présente');

// Vérification des formules d'annulation (R13 + R14)
$calc = function (int $net, int $verse, string $arrivee, string $jour): array {
    $jours = Dates::ecartJours($jour, $arrivee);
    $haute = Tarification::coefficientSaison($arrivee) === 150;
    if ($haute) {
        $taux = $jours >= 28 ? 0 : ($jours >= 14 ? 30 : ($jours >= 4 ? 70 : 100));
    } else {
        $taux = $jours >= 14 ? 0 : ($jours >= 7 ? 30 : ($jours >= 2 ? 70 : 100));
    }
    $penalite = intdiv($net * $taux + 50, 100);
    return [
        'jours' => $jours,
        'penalite' => $penalite,
        'remboursement' => max(0, $verse - $penalite),
        'reste_du' => max(0, $penalite - $verse),
    ];
};

// Rakoto : net 456000, versé 137000
assertEq($calc(456000, 137000, '2027-01-10', '2026-12-27'), ['jours' => 14, 'penalite' => 0,      'remboursement' => 137000, 'reste_du' => 0],      'Rakoto J-14');
assertEq($calc(456000, 137000, '2027-01-10', '2027-01-03'), ['jours' => 7,  'penalite' => 136800, 'remboursement' => 200,    'reste_du' => 0],      'Rakoto J-7');
assertEq($calc(456000, 137000, '2027-01-10', '2027-01-05'), ['jours' => 5,  'penalite' => 319200, 'remboursement' => 0,      'reste_du' => 182200], 'Rakoto J-5');

// Haute saison : Vanille 2027-08-10 -> 2027-08-15, net 1458000, versé 438000
assertEq($calc(1458000, 438000, '2027-08-10', '2027-07-13'), ['jours' => 28, 'penalite' => 0,       'remboursement' => 438000, 'reste_du' => 0],       'Août J-28');
assertEq($calc(1458000, 438000, '2027-08-10', '2027-07-28'), ['jours' => 13, 'penalite' => 1020600, 'remboursement' => 0,      'reste_du' => 582600],  'Août J-13');
assertEq($calc(1458000, 438000, '2027-08-10', '2027-08-06'), ['jours' => 4,  'penalite' => 1020600, 'remboursement' => 0,      'reste_du' => 582600],  'Août J-4');
assertEq($calc(1458000, 438000, '2027-08-10', '2027-08-07'), ['jours' => 3,  'penalite' => 1458000, 'remboursement' => 0,      'reste_du' => 1020000], 'Août J-3');

echo "Tous les tests niveau 3 (calculs) sont OK.\n";