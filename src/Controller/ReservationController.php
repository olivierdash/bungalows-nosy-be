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
            self::page([
                'saisie' => $demande,
                'jour' => $jour,
                'resultat' => $resultat,
            ]);
        } catch (Throwable $e) {
            self::page([
                'saisie' => $demande,
                'jour' => $jour,
                'message' => [
                    'type' => 'erreur',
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
                self::page([
                    'saisie' => $demande,
                    'jour' => $jour,
                    'resultat' => $resultat,
                    'message' => [
                        'type' => 'erreur',
                        'texte' => 'La réservation ne peut pas être enregistrée : la demande contient des refus.',
                    ],
                ]);
                return;
            }

            $db->beginTransaction();
            try {
                // Revalidation dans la transaction pour limiter les doubles réservations.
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

                self::page([
                    'jour' => $jour,
                    'message' => [
                        'type' => 'ok',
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
            self::page([
                'saisie' => $demande,
                'jour' => $jour,
                'message' => [
                    'type' => 'erreur',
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

                self::page([
                    'jour' => $jour,
                    'message' => [
                        'type' => 'ok',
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
            self::page([
                'jour' => $jour,
                'message' => [
                    'type' => 'erreur',
                    'texte' => $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * Valide la demande et construit le résultat du devis.
     * @return array{erreurs:string[],lignes:array<int,array{0:string,1:int|string}>,detail:array<int,array{0:string,1:int}>,reservable:bool,montants?:array{net:int,taxe:int,acompte:int,sous_total:int}}
     * @throws RuntimeException
     */
    public static function construireDevis(array $demande, string $jour, ?\PDO $db = null): array
    {
        $erreurs = [];

        $bungalow = Bungalow::find($demande['id_bungalow']);
        if ($bungalow === null) {
            throw new RuntimeException('Bungalow inexistant.');
        }

        // R1 : validation des dates (format + cohérence)
        $erreursDates = ValidateurDemande::validerDates($demande['arrivee'], $demande['depart'], $jour);
        $erreurs = array_merge($erreurs, $erreursDates);

        // Les autres contrôles ne sont faits que si les dates sont valides
        if ($erreursDates === []) {
            // R4 (durée) + R3 (adulte, capacité) : s'affichent ensemble
            $erreurs = array_merge(
                ValidateurDemande::validerDuree($demande['arrivee'], $demande['depart']),
                ValidateurDemande::validerCapacite($demande['adultes'], $demande['enfants'], $bungalow->capacite)
            );

            // R7 et R2 : contrôlés seulement si la demande est valide (énoncé, §2.4)
            if ($erreurs === []) {
                $nbNuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
                $minimum = Tarification::sejourMinimal($demande['arrivee'], $demande['depart']);
                if ($nbNuits < $minimum) {
                    $erreurs[] = "Séjour minimal : $minimum nuit(s) exigée(s) (demandé : $nbNuits).";
                }
                $erreurs = array_merge($erreurs, self::verifierDisponibilite($demande, $db));
            }
        }

        if ($erreurs !== []) {
            return [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ];
        }

        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $detail = array_map(
            fn(string $nuit) => [$nuit, Tarification::prixNuit($bungalow->prix_base, $nuit)],
            $nuits
        );
        $sousTotal = array_sum(array_column($detail, 1));
        $net = $sousTotal; // niveau 2 viendra enrichir ce calcul
        $taxe = 2000 * $demande['adultes'] * min(count($nuits), 7);
        $acompte = self::calculerAcompte($net, $demande['arrivee'], $jour);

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

    /**
     * Vérifie la disponibilité du bungalow (réservations + fermetures).
     * @return string[] liste des refus
     */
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

    /**
     * @return array<int, array{debut:string,fin:string,motif:?string}>
     */
    private static function fermeturesParBungalow(int $idBungalow, ?\PDO $db = null): array
    {
        $db ??= Base::ouvrir();
        $stmt = $db->prepare('SELECT debut, fin, motif FROM fermeture WHERE id_bungalow = ? ORDER BY debut');
        $stmt->execute([$idBungalow]);
        return $stmt->fetchAll();
    }

    /**
     * Deux périodes [debut1, fin1) et [debut2, fin2) se chevauchent
     * si elles ont au moins une nuit en commun.
     */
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
        // 30 % du net, arrondi au millier d'ariary supérieur, sans dépasser le net.
        $acompte = intdiv($net * 30 + 100000 - 1, 100000) * 1000;
        return min($acompte, $net);
    }

    private static function tauxPenalite(int $joursAvantArrivee, string $arrivee): int
    {
        $hauteSaisonArrivee = self::estHauteSaison($arrivee);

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

    private static function estHauteSaison(string $date): bool
    {
        $md = substr($date, 5, 5); // MM-DD
        // Haute saison: 15/07 -> 15/09 et 15/12 -> 05/01
        return ($md >= '07-15' && $md <= '09-15')
            || ($md >= '12-15' && $md <= '12-31')
            || ($md >= '01-01' && $md <= '01-05');
    }

    private static function arrondirPourcentage(int $montant, int $pourcentage): int
    {
        // Arrondi à l'ariary le plus proche (0,5 vers le haut) avec des entiers.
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

    /**
     * Affiche la page d'accueil avec les données du contexte.
     */
    private static function page(array $extra = []): void
    {
        $db = Base::ouvrir();
        Flight::render('accueil', $extra + [
            'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
            'reservations' => $db->query(
                'SELECT r.*, b.nom AS bungalow
                 FROM reservation r
                 JOIN bungalow b ON b.id = r.id_bungalow
                 ORDER BY r.arrivee, r.id'
            )->fetchAll(),
            'jour' => self::jourDuFormulaire(),
            'saisie' => [],
            'resultat' => null,
            'message' => null,
        ]);
    }
}
