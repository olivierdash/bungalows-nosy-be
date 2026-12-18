<?php
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Controller\ReservationController;

$pass = 0; $fail = 0;
function check(string $label, bool $ok): void {
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? "✓ " : "✗ ") . $label . "\n";
}

// ICI : ta fonction refus(), à écrire d'après l'algorithme donné plus haut

function refus(int $id, string $arrivee, string $depart, int $adultes, int $enfants): array
{
    $demande = [
        'id_bungalow' => $id,
        'nom_client'  => '',
        'email'       => '',
        'arrivee'     => $arrivee,
        'depart'      => $depart,
        'adultes'     => $adultes,
        'enfants'     => $enfants,
    ];
    $resultat = ReservationController::construireDevis($demande, '2026-12-18');
    return $resultat['erreurs'];
}

check("Ylang 2/1 : refus",            count(refus(1,'2027-02-10','2027-02-13',2,1)) === 1);
check("Vanille 2/4 : accepté",        refus(2,'2027-02-10','2027-02-13',2,4) === []);
check("Vanille 2/5 : refus",          count(refus(2,'2027-02-10','2027-02-13',2,5)) === 1);
check("Vanille 0/1 : adulte",         count(refus(2,'2027-02-10','2027-02-13',0,1)) === 1);
check("30 février : 1 seul refus",    count(refus(2,'2027-02-30','2027-03-04',2,0)) === 1);
check("10 → 10 : refus",              count(refus(2,'2027-02-10','2027-02-10',2,0)) === 1);
check("plus de 30 nuits (Ylang, libre) : 1 refus",    count(refus(1,'2027-02-10','2027-03-13',2,0)) === 1);
check("Vanille 31 nuits + fermeture : seul le refus de durée", count(refus(2,'2027-02-10','2027-03-13',2,0)) === 1);
check("arrivée passée : refus",       count(refus(1,'2026-12-10','2026-12-12',2,0)) === 1);
check("Ylang 14→16 janv : occupé",    count(refus(1,'2027-01-14','2027-01-16',2,0)) === 1);
check("Ylang 13→15 janv : occupé",    count(refus(1,'2027-01-13','2027-01-15',2,0)) === 1);
check("Ylang 12→16 janv : occupé",    count(refus(1,'2027-01-12','2027-01-16',2,0)) === 1);
check("Ylang 16→18 janv : accepté",   refus(1,'2027-01-16','2027-01-18',2,0) === []);
check("Vanille 2→4 mars : fermée",    count(refus(2,'2027-03-02','2027-03-04',2,0)) === 1);
check("Vanille 27 fév→1er mars : OK", refus(2,'2027-02-27','2027-03-01',2,0) === []);
check("Vanille 8→10 mars : OK",       refus(2,'2027-03-08','2027-03-10',2,0) === []);
check("cumul : 3 refus ensemble",     count(refus(1,'2027-02-10','2027-03-13',0,5)) === 3);
check("Vanille 24→27 déc. 2027 : refus (5 nuits minimum)",  count(refus(2,'2027-12-24','2027-12-27',2,0)) === 1);
check("Vanille 14→16 juil. 2027 : refus (3 nuits minimum)", count(refus(2,'2027-07-14','2027-07-16',2,0)) === 1);
check("Vanille 20→23 déc. 2027 : accepté",                  refus(2,'2027-12-20','2027-12-23',2,0) === []);

echo "\n$pass passés, $fail échoués\n";
exit($fail ? 1 : 0);