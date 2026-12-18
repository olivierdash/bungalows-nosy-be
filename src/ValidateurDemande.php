<?php
declare(strict_types=1);
namespace Bungalows;

final class ValidateurDemande
{
    /**
     * R1 : dates valides (strict AAAA-MM-JJ), arrivée pas dans le passé,
     * départ strictement après arrivée.
     *
     * @return string[] liste d'erreurs (vide = OK)
     */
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