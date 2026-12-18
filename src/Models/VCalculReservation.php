<?php
// app/models/VCalculReservation.php
namespace Bungalows\Models;

use Bungalows\Base;

class VCalculReservation
{
    public ?int   $id_reservation         = null;
    public int    $id_bungalow            = 0;
    public string $nom_client             = '';
    public string $email                  = '';
    public string $email_norm             = '';
    public string $arrivee                = '';
    public string $depart                 = '';
    public int    $adultes                = 0;
    public int    $enfants                = 0;
    public string $statut                 = '';
    public int    $taxe                   = 0;
    public int    $prix_base              = 0;
    public int    $nb_nuits               = 0;
    public int    $sous_total             = 0;
    public int    $haute_saison_presente  = 0;
    public int    $rld_pct                = 0;
    public int    $rf_pct                 = 0;
    public int    $remise_pct             = 0;
    public int    $remise_ariary          = 0;
    public int    $net_calcule            = 0;
    public int    $total_a_payer          = 0;

    public function __construct(array $data = [])
    {
        if (isset($data['id_reservation']))        $this->id_reservation        = (int)    $data['id_reservation'];
        if (isset($data['id_bungalow']))           $this->id_bungalow           = (int)    $data['id_bungalow'];
        if (isset($data['nom_client']))            $this->nom_client            = (string) $data['nom_client'];
        if (isset($data['email']))                 $this->email                 = (string) $data['email'];
        if (isset($data['email_norm']))            $this->email_norm            = (string) $data['email_norm'];
        if (isset($data['arrivee']))               $this->arrivee               = (string) $data['arrivee'];
        if (isset($data['depart']))                $this->depart                = (string) $data['depart'];
        if (isset($data['adultes']))               $this->adultes               = (int)    $data['adultes'];
        if (isset($data['enfants']))               $this->enfants               = (int)    $data['enfants'];
        if (isset($data['statut']))                $this->statut                = (string) $data['statut'];
        if (isset($data['taxe']))                  $this->taxe                  = (int)    $data['taxe'];
        if (isset($data['prix_base']))             $this->prix_base             = (int)    $data['prix_base'];
        if (isset($data['nb_nuits']))              $this->nb_nuits              = (int)    $data['nb_nuits'];
        if (isset($data['sous_total']))            $this->sous_total            = (int)    $data['sous_total'];
        if (isset($data['haute_saison_presente'])) $this->haute_saison_presente = (int)    $data['haute_saison_presente'];
        if (isset($data['rld_pct']))               $this->rld_pct               = (int)    $data['rld_pct'];
        if (isset($data['rf_pct']))                $this->rf_pct                = (int)    $data['rf_pct'];
        if (isset($data['remise_pct']))            $this->remise_pct            = (int)    $data['remise_pct'];
        if (isset($data['remise_ariary']))         $this->remise_ariary         = (int)    $data['remise_ariary'];
        if (isset($data['net_calcule']))           $this->net_calcule           = (int)    $data['net_calcule'];
        if (isset($data['total_a_payer']))         $this->total_a_payer         = (int)    $data['total_a_payer'];
    }

    /* ---------- Convention : findAll / index ---------- */

    public static function findAll(): array
    {
        $db   = Base::ouvrir();
        $rows = $db->query(
            'SELECT * FROM v_calcul_reservation
             ORDER BY arrivee DESC, id_reservation DESC'
        )->fetchAll(\PDO::FETCH_ASSOC);
        return array_map(fn($r) => new self($r), $rows);
    }

    public static function index(int $id): ?self
    {
        $db   = Base::ouvrir();
        $stmt = $db->prepare('SELECT * FROM v_calcul_reservation WHERE id_reservation = ?');
        $stmt->execute([$id]);
        $row  = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ? new self($row) : null;
    }
}