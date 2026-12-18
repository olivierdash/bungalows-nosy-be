<?php
namespace Bungalows\Models;

use Bungalows\Base;

class RemiseFideliteFille
{
    public ?int $id = null;
    public int $id_mere = 0;
    public int $nombre_sejour_min = 0;
    public ?int $nombre_sejour_max = null;
    public int $remise = 0;

    public function __construct(array $data = [])
    {
        if (isset($data['id']))                $this->id                = (int) $data['id'];
        if (isset($data['id_mere']))           $this->id_mere           = (int) $data['id_mere'];
        if (isset($data['nombre_sejour_min'])) $this->nombre_sejour_min = (int) $data['nombre_sejour_min'];
        if (array_key_exists('nombre_sejour_max', $data)) {
            $this->nombre_sejour_max = $data['nombre_sejour_max'] === null
                ? null
                : (int) $data['nombre_sejour_max'];
        }
        if (isset($data['remise']))            $this->remise            = (int) $data['remise'];
    }

    public static function findAll(): array
    {
        $db   = Base::ouvrir();
        $rows = $db->query('SELECT * FROM remise_fidelite_palier ORDER BY id_mere, nombre_sejour_min')
                   ->fetchAll(\PDO::FETCH_ASSOC);
        return array_map(fn($r) => new self($r), $rows);
    }

    public static function index(int $id): ?self
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare('SELECT * FROM remise_fidelite_palier WHERE id = ?');
        $stmt->execute([$id]);
        $row  = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new self($row) : null;
    }
}