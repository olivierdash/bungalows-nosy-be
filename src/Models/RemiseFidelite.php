<?php
namespace Bungalows\Models;

use Bungalows\Base;

class RemiseFidelite
{
    public ?int $id = null;
    public string $nom = '';
    public int $etat = 0;

    public function __construct(array $data = [])
    {
        if (isset($data['id']))   $this->id   = (int) $data['id'];
        if (isset($data['nom']))  $this->nom  = (string) $data['nom'];
        if (isset($data['etat'])) $this->etat = (int) $data['etat'];
    }

    public static function findAll(): array
    {
        $db   = Base::ouvrir();
        $rows = $db->query('SELECT * FROM remise_fidelite ORDER BY id')
                   ->fetchAll(\PDO::FETCH_ASSOC);
        return array_map(fn($r) => new self($r), $rows);
    }

    public static function index(int $id): ?self
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare('SELECT * FROM remise_fidelite WHERE id = ?');
        $stmt->execute([$id]);
        $row  = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new self($row) : null;
    }
}