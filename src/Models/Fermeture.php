<?php
namespace Bungalows\Models;

use Bungalows\Base;

class Fermeture
{
    public ?int $id = null;
    public int $id_bungalow = 0;
    public string $debut = '';
    public string $fin = '';
    public ?string $motif = null;

    public function __construct(array $data = [])
    {
        if (isset($data['id']))          $this->id          = (int) $data['id'];
        if (isset($data['id_bungalow'])) $this->id_bungalow = (int) $data['id_bungalow'];
        if (isset($data['debut']))       $this->debut       = (string) $data['debut'];
        if (isset($data['fin']))         $this->fin         = (string) $data['fin'];
        if (array_key_exists('motif', $data)) $this->motif  = $data['motif'];
    }

    /* ---------- Lecture ---------- */

    public static function find(int $id): ?self
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare('SELECT * FROM fermeture WHERE id = ?');
        $stmt->execute([$id]);
        $row  = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new self($row) : null;
    }

    /** Toutes les fermetures d'un bungalow. */
    public static function parBungalow(int $id_bungalow): array
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare('SELECT * FROM fermeture WHERE id_bungalow = ? ORDER BY debut');
        $stmt->execute([$id_bungalow]);
        return array_map(
            fn($r) => new self($r),
            $stmt->fetchAll(\PDO::FETCH_ASSOC)
        );
    }

    /* ---------- Écriture ---------- */

    public function create(): int
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare(
            'INSERT INTO fermeture (id_bungalow, debut, fin, motif) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$this->id_bungalow, $this->debut, $this->fin, $this->motif]);
        $this->id = (int) $db->lastInsertId();
        return $this->id;
    }

    public function update(): bool
    {
        if ($this->id === null) {
            throw new \RuntimeException('Impossible de modifier une fermeture sans id.');
        }
        $db   = Base::ouvrir();
        $stmt = $db->prepare(
            'UPDATE fermeture SET id_bungalow = ?, debut = ?, fin = ?, motif = ? WHERE id = ?'
        );
        return $stmt->execute([
            $this->id_bungalow, $this->debut, $this->fin, $this->motif, $this->id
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
        $stmt = $db->prepare('DELETE FROM fermeture WHERE id = ?');
        return $stmt->execute([$this->id]);
    }
}