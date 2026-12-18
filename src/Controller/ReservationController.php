<?php

declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Models\Bungalow;
use Bungalows\Tarification;
use Bungalows\Models\Reservation;
use Bungalows\ValidateurDemande;
use Flight;
use RuntimeException;
use Throwable;

final class ReservationController
{
    public static function devis(): void
    {
        $demande = self::lireDemande();
        $jour = self::jourDuFormulaire();

        try {
            $resultat = self::construireDevis($demande, $jour);
            page([
                'saisie'   => $demande,
                'jour'     => $jour,
                'resultat' => $resultat,
            ]);
        } catch (Throwable $e) {
            page([
                'saisie'  => $demande,
                'jour'    => $jour,
                'message' => [
                    'type'  => 'erreur',
                    'texte' => $e->getMessage(),
                ],
            ]);
        }
    }

    public static function reserver(): void
    {
        $demande = self::lireDemande();
        $jour = self::jourDuFormulaire();
        $db = Base::ouvrir();

        try {
            $resultat = self::construireDevis($demande, $jour);
            if (!empty($resultat['erreurs']) || empty($resultat['reservable'])) {
                page([
                    'saisie'   => $demande,
                    'jour'     => $jour,
                    'resultat' => $resultat,
                    'message'  => [
                        'type'  => 'erreur',
                        'texte' => 'La réservation ne peut pas être enregistrée : la demande contient des refus.',
                    ],
                ]);
                return;
            }

            $committed = false;
            $db->exec('BEGIN IMMEDIATE');
            try {
                $resultatTransaction = self::construireDevis($demande, $jour, $db);
                if (!empty($resultatTransaction['erreurs']) || empty($resultatTransaction['reservable'])) {
                    throw new RuntimeException('Le bungalow vient de devenir indisponible pour cette période.');
                }

                $montants = $resultatTransaction['montants'];
                $creeLe = date('Y-m-d H:i:s');
                $stmt = $db->prepare(
                    'INSERT INTO reservation
                     (id_bungalow, nom_client, email, arrivee, depart,
                      adultes, enfants, statut, net, taxe, verse,
                      penalite, remboursement, cree_le, annulee_le)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $demande['id_bungalow'],
                    $demande['nom_client'],
                    $demande['email'],
                    $demande['arrivee'],
                    $demande['depart'],
                    $demande['adultes'],
                    $demande['enfants'],
                    'CONFIRMEE',
                    $montants['net'],
                    $montants['taxe'],
                    $montants['acompte'],
                    null,
                    null,
                    $creeLe,
                    null,
                ]);
                $idReservation = (int) $db->lastInsertId();

                $db->exec('COMMIT');
                $committed = true;

                page([
                    'jour'    => $jour,
                    'message' => [
                        'type'  => 'ok',
                        'texte' => "Réservation enregistrée (n° {$idReservation}). Acompte versé : {$montants['acompte']} Ar.",
                    ],
                ]);
            } catch (Throwable $e) {
                if (!$committed) {
                    try {
                        $db->exec('ROLLBACK');
                    } catch (Throwable $ignored) {
                    }
                }
                throw $e;
            }
        } catch (Throwable $e) {
            page([
                'saisie'  => $demande,
                'jour'    => $jour,
                'message' => [
                    'type'  => 'erreur',
                    'texte' => $e->getMessage(),
                ],
            ]);
        }
    }

    public static function annuler(int $id): void
    {
        $jour = self::jourDuFormulaire();
        $db = Base::ouvrir();

        try {
            $db->exec('BEGIN IMMEDIATE');
            $committed = false;
            try {
                $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
                $stmt->execute([$id]);
                $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                if (!$row) {
                    throw new RuntimeException('Réservation inconnue.');
                }
                $reservation = new Reservation($row);

                if ($reservation->statut === 'ANNULEE') {
                    throw new RuntimeException('Cette réservation est déjà annulée.');
                }
                if (Dates::lire($jour) === null) {
                    throw new RuntimeException("Date d'annulation invalide : « $jour ».");
                }
                if ($jour >= $reservation->depart) {
                    throw new RuntimeException("Impossible d'annuler : le séjour est terminé ou la date d'annulation est invalide.");
                }

                $joursAvant = Dates::ecartJours($jour, $reservation->arrivee);
                $taux = self::tauxPenalite($joursAvant, $reservation->arrivee);
                $penalite = self::arrondirPourcentage($reservation->net, $taux);
                $remboursement = max(0, $reservation->verse - $penalite);
                $resteDu = max(0, $penalite - $reservation->verse);

                $stmtUpdate = $db->prepare(
                    'UPDATE reservation
                     SET statut = ?, penalite = ?, remboursement = ?, annulee_le = ?
                     WHERE id = ?'
                );
                $stmtUpdate->execute(['ANNULEE', $penalite, $remboursement, $jour . ' 00:00:00', $id]);
                $db->exec('COMMIT');
                $committed = true;

                page([
                    'jour'    => $jour,
                    'message' => [
                        'type'  => 'ok',
                        'texte' => "Réservation n° {$id} annulée. Pénalité : {$penalite} Ar. Remboursement : {$remboursement} Ar. Reste dû : {$resteDu} Ar.",
                    ],
                ]);
            } catch (Throwable $e) {
                if (!$committed) {
                    try {
                        $db->exec('ROLLBACK');
                    } catch (Throwable $ignored) {
                    }
                }
                throw $e;
            }
        } catch (Throwable $e) {
            page([
                'jour'    => $jour,
                'message' => [
                    'type'  => 'erreur',
                    'texte' => $e->getMessage(),
                ],
            ]);
        }
    }

    public static function construireDevis(array $demande, string $jour, ?\PDO $db = null): array
    {
        $erreurs = [];

        $bungalow = Bungalow::find($demande['id_bungalow']);
        if ($bungalow === null) {
            throw new RuntimeException('Bungalow inexistant.');
        }

        $erreursDates = ValidateurDemande::validerDates($demande['arrivee'], $demande['depart'], $jour);
        $erreurs = array_merge($erreurs, $erreursDates);

        if ($erreursDates === []) {
            $erreurs = array_merge($erreurs, ValidateurDemande::validerDuree($demande['arrivee'], $demande['depart']));
            $erreurs = array_merge($erreurs, ValidateurDemande::validerCapacite(
                $demande['adultes'],
                $demande['enfants'],
                $bungalow->capacite
            ));
            $erreurs = array_merge($erreurs, self::verifierDisponibilite($demande, $db));
        }

        if ($erreurs !== []) {
            return [
                'erreurs'    => $erreurs,
                'lignes'     => [],
                'detail'     => [],
                'reservable' => false,
            ];
        }

        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $sousTotal = count($nuits) * $bungalow->prix_base;
        $net = $sousTotal;
        $taxe = 2000 * $demande['adultes'] * min(count($nuits), 7);
        $acompte = self::calculerAcompte($net, $demande['arrivee'], $jour);

        /* Détail nuit par nuit — DOIT être défini avant d'être référencé. */
        $detail = array_map(
            fn(string $nuit) => [$nuit, $bungalow->prix_base],
            $nuits
        );

        return [
            'erreurs' => [],
            'lignes' => [
                ['Bungalow', $bungalow->nom],
                ['Client', $demande['nom_client'] !== '' ? $demande['nom_client'] : '-'],
                ['Nuits', (string) count($nuits)],
                ['Sous-total', $sousTotal],
                ['Net', $net],
                ['Taxe de séjour', $taxe],
                ['Total', $net + $taxe],
                ['Acompte à verser', $acompte],
                ['Message', 'Demande acceptable.'],
            ],
            'detail' => $detail,
            'reservable' => true,
            'montants' => [
                'sous_total' => $sousTotal,
                'net' => $net,
                'taxe' => $taxe,
                'acompte' => $acompte,
            ],
        ];
    }

    private static function verifierDisponibilite(array $demande, ?\PDO $db = null): array
    {
        $erreurs = [];

        $reservation = new Reservation([
            'id_bungalow' => $demande['id_bungalow'],
            'arrivee' => $demande['arrivee'],
            'depart' => $demande['depart'],
            'statut' => 'CONFIRMEE',
        ]);

        if (!self::estDisponible($reservation, $db)) {
            $erreurs[] = "Le bungalow n'est pas disponible sur cette période (réservation existante).";
        }

        $fermetures = self::fermeturesParBungalow($demande['id_bungalow'], $db);
        foreach ($fermetures as $fermeture) {
            if (self::chevauche($demande['arrivee'], $demande['depart'], $fermeture['debut'], $fermeture['fin'])) {
                $motif = !empty($fermeture['motif']) ? " ({$fermeture['motif']})" : '';
                $erreurs[] = "Le bungalow est fermé du {$fermeture['debut']} au {$fermeture['fin']}{$motif}.";
                break;
            }
        }

        return $erreurs;
    }

    private static function estDisponible(Reservation $reservation, ?\PDO $db = null): bool
    {
        $db ??= Base::ouvrir();

        $sql = 'SELECT COUNT(*) FROM reservation
                WHERE id_bungalow = :id_bungalow
                  AND statut      = :statut
                  AND NOT (depart <= :arrivee OR arrivee >= :depart)';
        $params = [
            ':id_bungalow' => $reservation->id_bungalow,
            ':statut' => 'CONFIRMEE',
            ':arrivee' => $reservation->arrivee,
            ':depart' => $reservation->depart,
        ];
        if ($reservation->id !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $reservation->id;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() === 0;
    }

    private static function fermeturesParBungalow(int $idBungalow, ?\PDO $db = null): array
    {
        $db ??= Base::ouvrir();
        $stmt = $db->prepare('SELECT debut, fin, motif FROM fermeture WHERE id_bungalow = ? ORDER BY debut');
        $stmt->execute([$idBungalow]);
        return $stmt->fetchAll();
    }

    private static function chevauche(string $debut1, string $fin1, string $debut2, string $fin2): bool
    {
        return !($fin1 <= $debut2 || $debut1 >= $fin2);
    }

    private static function calculerAcompte(int $net, string $arrivee, string $jour): int
    {
        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        if ($joursAvantArrivee < 7) {
            return $net;
        }
        $acompte = intdiv($net * 30 + 100000 - 1, 100000) * 1000;
        return min($acompte, $net);
    }

    private static function tauxPenalite(int $joursAvantArrivee, string $arrivee): int
    {
        $hauteSaisonArrivee = Tarification::coefficientSaison($arrivee) === 150;

        if ($hauteSaisonArrivee) {
            if ($joursAvantArrivee >= 28) return 0;
            if ($joursAvantArrivee >= 14) return 30;
            if ($joursAvantArrivee >= 4) return 70;
            return 100;
        }

        if ($joursAvantArrivee >= 14) return 0;
        if ($joursAvantArrivee >= 7) return 30;
        if ($joursAvantArrivee >= 2) return 70;
        return 100;
    }

    private static function arrondirPourcentage(int $montant, int $pourcentage): int
    {
        return intdiv($montant * $pourcentage + 50, 100);
    }

    private static function lireDemande(): array
    {
        $d = Flight::request()->data;
        return [
            'id_bungalow' => (int) $d->id_bungalow,
            'nom_client' => trim((string) $d->nom_client),
            'email' => trim((string) $d->email),
            'arrivee' => (string) $d->arrivee,
            'depart' => (string) $d->depart,
            'adultes' => (int) $d->adultes,
            'enfants' => (int) $d->enfants,
        ];
    }

    private static function jourDuFormulaire(): string
    {
        $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
        return $jour !== '' ? $jour : date('Y-m-d');
    }

    /* La méthode privée page() a été supprimée : on utilise le page() global
       défini dans public/index.php. */
}