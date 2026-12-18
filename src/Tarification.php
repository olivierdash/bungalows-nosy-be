<?php

declare(strict_types=1);

namespace Bungalows;

final class Tarification
{
    /** Coefficient de saison d'une nuit : 150 (haute), 120 (moyenne) ou 100 (basse). */
    public static function coefficientSaison(string $nuit): int
    {
        $md = substr($nuit, 5, 5); // « MM-JJ » : se compare comme du texte

        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return 150;
        }
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return 120;
        }
        return 100;
    }

    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = self::coefficientSaison($nuit);
        $jour = (int) Dates::lire($nuit)->format('N'); // 1 = lundi ... 7 = dimanche
        $weekend = ($jour === 5 || $jour === 6) ? 120 : 100;

        return intdiv($prixBase * $saison * $weekend + 5000, 10000);
    }

    /** Nombre minimal de nuits : 5 (24 déc.–1er janv.), 3 (haute saison) ou 1. */
    public static function sejourMinimal(string $arrivee, string $depart): int
    {
        $minimum = 1;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $md = substr($nuit, 5, 5); // « MM-JJ »
            if ($md >= '12-24' || $md <= '01-01') {
                return 5;
            }
            if (self::coefficientSaison($nuit) === 150) {
                $minimum = 3;
            }
        }
        return $minimum;
    }
}
