<?php

declare(strict_types=1);

namespace Bungalows;

use Bungalows\Dates;
final class ValidateurDemande
{
    public const DUREE_MAX_NUITS = 30;


    public static function validerCapacite(int $adultes, int $enfants, int $capacite): array
    {
        $erreurs = [];
        if ($adultes < 1) {
            $erreurs[] = "Il faut au moins un adulte.";
        }
        $places = $adultes + intdiv($enfants + 1, 2); // ceil(enfants / 2)
        if ($places > $capacite) {
            $erreurs[] = "Capacité dépassée : $places place(s) demandée(s) pour $capacite (adultes + enfants/2 arrondi supérieur).";
        }
        return $erreurs;
    }

    public static function validerDuree(string $arrivee, string $depart): array
    {
        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits > self::DUREE_MAX_NUITS) {
            return ["Un séjour dure au plus " . self::DUREE_MAX_NUITS . " nuits (demandé : $nuits)."];
        }
        return [];
    }

    public static function validerDates(string $arrivee, string $depart, string $dateJour): array
    {
        $erreurs = [];
        if (Dates::lire($arrivee) === null) {
            $erreurs[] = "Date d'arrivée invalide (format AAAA-MM-JJ attendu) : « $arrivee ».";
        }
        if (Dates::lire($depart) === null) {
            $erreurs[] = "Date de départ invalide (format AAAA-MM-JJ attendu) : « $depart ».";
        }
        if ($erreurs !== []) {
            return $erreurs;
        }
        if ($arrivee < $dateJour) {
            $erreurs[] = "La date d'arrivée ($arrivee) est dans le passé.";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = "La date de départ ($depart) doit être strictement après l'arrivée ($arrivee).";
        }
        return $erreurs;
    }
}
