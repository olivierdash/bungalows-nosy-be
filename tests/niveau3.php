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

// --- Tests d'intégration SQLite (sur les vraies tables via Base::ouvrir()) ---
$stmtRakoto = $db->prepare("SELECT id, statut, depart FROM reservation WHERE email = ? AND arrivee = '2027-01-10'");
$stmtRakoto->execute(['rakoto@exemple.mg']);
$rakotoRow = $stmtRakoto->fetch(PDO::FETCH_ASSOC);
$stmtRakoto->closeCursor();
$stmtRakoto = null;
assertEq(is_array($rakotoRow), true, 'Rakoto récupéré pour test intégration');

$idRakoto = (int) $rakotoRow['id'];
$departRakoto = (string) $rakotoRow['depart'];

// Nettoyage préalable sur une connexion dédiée, puis fermeture avant create()
$db->exec("DELETE FROM reservation WHERE email = 'test-niveau3@exemple.mg'");
$db = null;

// 1. Créer une réservation de test sur une période libre (Baobab = id 3, 2027-11-10 -> 2027-11-12)
$r1 = new Reservation([
    'id_bungalow' => 3,
    'nom_client' => 'Test Niveau 3',
    'email' => 'test-niveau3@exemple.mg',
    'arrivee' => '2027-11-10',
    'depart' => '2027-11-12',
    'adultes' => 2,
    'enfants' => 0,
    'statut' => 'CONFIRMEE',
    'net' => 600000,
    'taxe' => 8000,
    'verse' => 180000,
]);
$idTest = $r1->create();
assertEq($idTest > 0, true, 'Création réservation de test OK');

// 2. Doublon exact : doit être refusé par verifierDisponibilite()
$doublon = new Reservation([
    'id_bungalow' => 3,
    'nom_client' => 'Test Doublon',
    'email' => 'test-niveau3@exemple.mg',
    'arrivee' => '2027-11-10',
    'depart' => '2027-11-12',
    'adultes' => 2,
    'enfants' => 0,
    'statut' => 'CONFIRMEE',
    'net' => 600000,
    'taxe' => 8000,
    'verse' => 180000,
]);
$doublonRefuse = false;
try {
    $doublon->create();
} catch (RuntimeException $e) {
    $doublonRefuse = true;
}
assertEq($doublonRefuse, true, 'Doublon refusé');

// 3. Annulation logique : passe à ANNULEE, ne bloque plus le bungalow
$r1->annuler(180000, 0, '2027-10-20 00:00:00');
$r1Relue = Reservation::find($idTest);
assertEq($r1Relue !== null && $r1Relue->statut === 'ANNULEE', true, 'Statut ANNULEE enregistré');
assertEq($r1Relue->penalite, 180000, 'Pénalité enregistrée');
assertEq($r1Relue->remboursement, 0, 'Remboursement enregistré');

// 4. Re-réservation sur la même période après annulation : acceptée
$idRe = $doublon->create();
assertEq($idRe > 0, true, 'Re-réservation après annulation acceptée');

// 5. Nettoyage final sur une connexion fraîche
$cleanupDb = Base::ouvrir();
$cleanupDb->exec("DELETE FROM reservation WHERE email = 'test-niveau3@exemple.mg'");
$cleanupDb = null;

echo "Tous les tests niveau 3 (calculs + intégration SQLite) sont OK.\n";