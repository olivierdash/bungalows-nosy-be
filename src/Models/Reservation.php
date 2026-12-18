<?php
namespace Bungalows\Models;

use Bungalows\Base;

class Reservation
{
    public ?int $id = null;
    public int $id_bungalow = 0;
    public string $nom_client = '';
    public string $email = '';
    public string $arrivee = '';
    public string $depart = '';
    public int $adultes = 1;
    public int $enfants = 0;
    public string $statut = 'CONFIRMEE';
    public int $net = 0;
    public int $taxe = 0;
    public int $verse = 0;
    public ?int $penalite = null;
    public ?int $remboursement = null;
    public string $cree_le = '';
    public ?string $annulee_le = null;

    public function __construct(array $data = [])
    {
        if (isset($data['id']))                $this->id                = (int) $data['id'];
        if (isset($data['id_bungalow']))       $this->id_bungalow       = (int) $data['id_bungalow'];
        if (isset($data['nom_client']))        $this->nom_client        = (string) $data['nom_client'];
        if (isset($data['email']))             $this->email             = (string) $data['email'];
        if (isset($data['arrivee']))           $this->arrivee           = (string) $data['arrivee'];
        if (isset($data['depart']))            $this->depart            = (string) $data['depart'];
        if (isset($data['adultes']))           $this->adultes           = (int) $data['adultes'];
        if (isset($data['enfants']))           $this->enfants           = (int) $data['enfants'];
        if (isset($data['statut']))            $this->statut            = (string) $data['statut'];
        if (isset($data['net']))               $this->net               = (int) $data['net'];
        if (isset($data['taxe']))              $this->taxe              = (int) $data['taxe'];
        if (isset($data['verse']))             $this->verse             = (int) $data['verse'];
        if (array_key_exists('penalite', $data))      $this->penalite      = $data['penalite'] === null ? null : (int) $data['penalite'];
        if (array_key_exists('remboursement', $data)) $this->remboursement = $data['remboursement'] === null ? null : (int) $data['remboursement'];
        if (isset($data['cree_le']))           $this->cree_le           = (string) $data['cree_le'];
        if (array_key_exists('annulee_le', $data))    $this->annulee_le    = $data['annulee_le'];
    }

    /* ---------- Lecture ---------- */

    public static function find(int $id): ?self
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $stmt->execute([$id]);
        $row  = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new self($row) : null;
    }

    public static function parBungalow(int $id_bungalow): array
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare(
            'SELECT * FROM reservation WHERE id_bungalow = ? ORDER BY arrivee'
        );
        $stmt->execute([$id_bungalow]);
        return array_map(
            fn($r) => new self($r),
            $stmt->fetchAll(\PDO::FETCH_ASSOC)
        );
    }

    /* ---------- Disponibilité ---------- */

    /**
     * Vérifie qu'aucune autre réservation CONFIRMEE du même bungalow
     * ne chevauche la période [arrivee, depart) de la réservation courante.
     *
     * Sémantique :
     *   - arrivee = début du séjour (nuit d'arrivée incluse)
     *   - depart  = fin du séjour   (nuit de départ exclue, jour libéré)
     *
     * Une réservation existante est en conflit si elle n'est
     * NI entièrement avant (depart <= new.arrivee)
     * NI entièrement après (arrivee >= new.depart).
     * Les enchaînements le jour même restent donc autorisés.
     *
     * @return bool true s'il n'y a aucun chevauchement (bungalow libre)
     */
    public function estDisponible(): bool
    {
        $db = Base::ouvrir();

        $sql = 'SELECT COUNT(*) FROM reservation
                WHERE id_bungalow = :id_bungalow
                  AND statut      = :statut
                  AND NOT (depart <= :arrivee OR arrivee >= :depart)';

        $params = [
            ':id_bungalow' => $this->id_bungalow,
            ':statut'      => 'CONFIRMEE',
            ':arrivee'     => $this->arrivee,
            ':depart'      => $this->depart,
        ];

        // En mise à jour, on exclut la réservation courante d'elle-même
        if ($this->id !== null) {
            $sql          .= ' AND id <> :id';
            $params[':id'] = $this->id;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() === 0;
    }

    /**
     * Variante qui lève une exception si le créneau est déjà pris.
     *
     * @throws \RuntimeException
     */
    public function verifierDisponibilite(): void
    {
        if (!$this->estDisponible()) {
            throw new \RuntimeException(
                "Conflit : le bungalow #{$this->id_bungalow} est déjà réservé " .
                "sur la période demandée ({$this->arrivee} → {$this->depart})."
            );
        }
    }

    /* ---------- Écriture ---------- */

    public function create(): int
    {
        // Seules les réservations CONFIRMEE bloquent le planning
        if ($this->statut === 'CONFIRMEE') {
            $this->verifierDisponibilite();
        }

        $db = Base::ouvrir();

        // cree_le est obligatoire en base : on le remplit à l'instant si vide
        if ($this->cree_le === '') {
            $this->cree_le = date('Y-m-d H:i:s');
        }

        $stmt = $db->prepare(
            'INSERT INTO reservation
             (id_bungalow, nom_client, email, arrivee, depart,
              adultes, enfants, statut, net, taxe, verse,
              penalite, remboursement, cree_le, annulee_le)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $this->id_bungalow,
            $this->nom_client,
            $this->email,
            $this->arrivee,
            $this->depart,
            $this->adultes,
            $this->enfants,
            $this->statut,
            $this->net,
            $this->taxe,
            $this->verse,
            $this->penalite,
            $this->remboursement,
            $this->cree_le,
            $this->annulee_le,
        ]);

        $this->id = (int) $db->lastInsertId();
        return $this->id;
    }

    public function update(): bool
    {
        if ($this->id === null) {
            throw new \RuntimeException('Impossible de modifier une réservation sans id.');
        }

        // Si la réservation passe/passe par CONFIRMEE, on doit revérifier
        if ($this->statut === 'CONFIRMEE') {
            $this->verifierDisponibilite();
        }

        $db   = Base::ouvrir();
        $stmt = $db->prepare(
            'UPDATE reservation SET
                id_bungalow   = ?,
                nom_client    = ?,
                email         = ?,
                arrivee       = ?,
                depart        = ?,
                adultes       = ?,
                enfants       = ?,
                statut        = ?,
                net           = ?,
                taxe          = ?,
                verse         = ?,
                penalite      = ?,
                remboursement = ?,
                cree_le       = ?,
                annulee_le    = ?
             WHERE id = ?'
        );

        return $stmt->execute([
            $this->id_bungalow,
            $this->nom_client,
            $this->email,
            $this->arrivee,
            $this->depart,
            $this->adultes,
            $this->enfants,
            $this->statut,
            $this->net,
            $this->taxe,
            $this->verse,
            $this->penalite,
            $this->remboursement,
            $this->cree_le,
            $this->annulee_le,
            $this->id,
        ]);
    }

    public function save(): bool
    {
        if ($this->id === null) {
            $this->create();
            return true;
        }
        return $this->update();
    }

    public function delete(): bool
    {
        if ($this->id === null) return false;
        $db   = Base::ouvrir();
        $stmt = $db->prepare('DELETE FROM reservation WHERE id = ?');
        return $stmt->execute([$this->id]);
    }

    /* ---------- Méthode métier ---------- */

    /**
     * Passe la réservation au statut ANNULEE en renseignant
     * le montant de la pénalité, le remboursement et la date d'annulation.
     */
    public function annuler(int $penalite, int $remboursement, ?string $date = null): bool
    {
        $this->statut        = 'ANNULEE';
        $this->penalite      = $penalite;
        $this->remboursement = $remboursement;
        $this->annulee_le    = $date ?? date('Y-m-d H:i:s');
        return $this->update();
    }
}