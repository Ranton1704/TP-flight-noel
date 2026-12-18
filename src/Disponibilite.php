<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public static function estDisponible(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $idReservationIgnorer = null): bool
    {
        $sqlReservation = "SELECT COUNT(*) FROM reservation
                           WHERE id_bungalow = :id_bungalow
                           AND statut = 'CONFIRMEE'
                           AND arrivee < :depart
                           AND :arrivee < depart";
        
        $paramsReservation = [
            ':id_bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ];

        if ($idReservationIgnorer !== null) {
            $sqlReservation .= " AND id != :id_ignorer";
            $paramsReservation[':id_ignorer'] = $idReservationIgnorer;
        }

        $stmt = $db->prepare($sqlReservation);
        $stmt->execute($paramsReservation);
        $nbReservations = $stmt->fetchColumn();

        if ($nbReservations > 0) {
            return false;
        }

        $sqlFermeture = "SELECT COUNT(*) FROM fermeture
                         WHERE id_bungalow = :id_bungalow
                         AND debut < :depart
                         AND :arrivee < fin";

        $stmt = $db->prepare($sqlFermeture);
        $stmt->execute([
            ':id_bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ]);
        $nbFermetures = $stmt->fetchColumn();

        return $nbFermetures === 0;
    }
}
