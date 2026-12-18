<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    /**
     * Vérifie si le bungalow est disponible pour la période demandée.
     * R2 : condition de chevauchement avec les réservations CONFIRMEE et les fermetures.
     *
     * @param PDO $db Base de données
     * @param int $idBungalow Identifiant du bungalow
     * @param string $arrivee Date d'arrivée (AAAA-MM-JJ)
     * @param string $depart Date de départ (AAAA-MM-JJ)
     * @param int|null $idReservationIgnorer Optionnel : ignorer une réservation précise (pour modification)
     * @return bool true si disponible, false si occupé
     */
    public static function estDisponible(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $idReservationIgnorer = null): bool
    {
        // Condition de chevauchement : deux séjours se chevauchent si
        // arrivée1 < départ2 ET arrivée2 < départ1 (avec < strict)
        // Donc un conflit existe si : nouvelle_arrivee < existant_depart ET existant_arrivee < nouveau_depart

        $sql = <<<SQL
            SELECT COUNT(*) AS nb
            FROM (
                SELECT arrivee, depart FROM reservation
                WHERE id_bungalow = :id_bungalow
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart
                  AND :arrivee < depart
                UNION ALL
                SELECT debut AS arrivee, fin AS depart FROM fermeture
                WHERE id_bungalow = :id_bungalow
                  AND debut < :depart
                  AND :arrivee < fin
            ) AS conflits
        SQL;

        $params = [
            ':id_bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ];

        if ($idReservationIgnorer !== null) {
            $sql = str_replace(
                "SELECT arrivee, depart FROM reservation",
                "SELECT arrivee, depart FROM reservation WHERE id != :id_ignore",
                $sql
            );
            $params[':id_ignore'] = $idReservationIgnorer;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();

        return (int) $result['nb'] === 0;
    }
}
