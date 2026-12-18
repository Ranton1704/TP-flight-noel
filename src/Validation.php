<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Validation
{
    /** Liste des erreurs de validation (R1, R3, R4). */
    public static function valider(array $demande, array $bungalow, string $jourDuJour): array
    {
        $erreurs = [];

        // R1 : validation des dates
        $dateInvalide = self::dateInvalide($demande['arrivee'], $demande['depart'], $jourDuJour);
        if ($dateInvalide !== null) {
            $erreurs[] = $dateInvalide;
            return $erreurs; // Si date invalide, seul ce refus s'affiche
        }

        // R3 : capacité
        $placesNecessaires = $demande['adultes'] + (int) ceil($demande['enfants'] / 2);
        if ($placesNecessaires > $bungalow['capacite']) {
            $erreurs[] = "Capacité dépassée : {$placesNecessaires} places pour {$bungalow['capacite']}";
        }

        // R4 : au moins un adulte
        if ($demande['adultes'] < 1) {
            $erreurs[] = "Au moins un adulte est requis";
        }

        // R4 : durée maximale de 30 nuits
        $nuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
        if ($nuits > 30) {
            $erreurs[] = "Séjour trop long : {$nuits} nuits (maximum 30)";
        }

        return $erreurs;
    }

    /** R1 : retourne le message d'erreur si les dates sont invalides, null sinon. */
    private static function dateInvalide(string $arrivee, string $depart, string $jourDuJour): ?string
    {
        // Vérifier que les dates sont valides (format AAAA-MM-JJ)
        if (Dates::lire($arrivee) === null) {
            return "Date d'arrivée invalide";
        }
        if (Dates::lire($depart) === null) {
            return "Date de départ invalide";
        }

        // L'arrivée ne doit pas être dans le passé (arriver le jour même est permis)
        if ($arrivee < $jourDuJour) {
            return "Date d'arrivée dans le passé";
        }

        // Le départ doit être strictement après l'arrivée
        if ($depart <= $arrivee) {
            return "Le départ doit être après l'arrivée";
        }

        return null;
    }
}
