<?php
namespace Bungalows\Models;

use Bungalows\Base;

class Bungalow
{
    public ?int $id = null;
    public string $nom = '';
    public int $capacite = 0;
    public int $prix_base = 0;

    public function __construct(array $data = [])
    {
        if (isset($data['id']))        $this->id        = (int) $data['id'];
        if (isset($data['nom']))       $this->nom       = (string) $data['nom'];
        if (isset($data['capacite']))  $this->capacite  = (int) $data['capacite'];
        if (isset($data['prix_base'])) $this->prix_base = (int) $data['prix_base'];
    }

    /* ---------- Lecture ---------- */

    public static function find(int $id): ?self
    {
        $db = Base::ouvrir();
        $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new self($row) : null;
    }

    public static function all(): array
    {
        $db = Base::ouvrir();
        $rows = $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(\PDO::FETCH_ASSOC);
        return array_map(fn($r) => new self($r), $rows);
    }

    /* ---------- Écriture ---------- */

    public function create(): int
    {
        $db = Base::ouvrir();
        $stmt = $db->prepare(
            'INSERT INTO bungalow (nom, capacite, prix_base) VALUES (?, ?, ?)'
        );
        $stmt->execute([$this->nom, $this->capacite, $this->prix_base]);
        $this->id = (int) $db->lastInsertId();
        return $this->id;
    }

    public function update(): bool
    {
        if ($this->id === null) {
            throw new \RuntimeException('Impossible de modifier un bungalow sans id.');
        }
        $db = Base::ouvrir();
        $stmt = $db->prepare(
            'UPDATE bungalow SET nom = ?, capacite = ?, prix_base = ? WHERE id = ?'
        );
        return $stmt->execute([$this->nom, $this->capacite, $this->prix_base, $this->id]);
    }

    /** Crée si non persisté, sinon met à jour. */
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
        $db = Base::ouvrir();
        $stmt = $db->prepare('DELETE FROM bungalow WHERE id = ?');
        return $stmt->execute([$this->id]);
    }
}