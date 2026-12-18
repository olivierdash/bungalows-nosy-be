<?php
namespace Bungalows\Models;

use Bungalows\Base;

class StatutDemande
{
    public ?int $id = null;
    public string $libelle = '';

    public function __construct(array $data = [])
    {
        if (isset($data['id']))      $this->id      = (int) $data['id'];
        if (isset($data['libelle'])) $this->libelle = (string) $data['libelle'];
    }

    public static function findAll(): array
    {
        $db   = Base::ouvrir();
        $rows = $db->query('SELECT * FROM statut_demande ORDER BY id')
                   ->fetchAll(\PDO::FETCH_ASSOC);
        return array_map(fn($r) => new self($r), $rows);
    }

    public static function index(int $id): ?self
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare('SELECT * FROM statut_demande WHERE id = ?');
        $stmt->execute([$id]);
        $row  = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new self($row) : null;
    }
}