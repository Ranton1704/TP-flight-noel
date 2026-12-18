<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Reservation
{
    public static function creer(PDO $db, array $demande, array $bungalow, string $jourDuJour): array
    {
        $db->exec("BEGIN IMMEDIATE");

        try {
            $erreurs = [];

            $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);

            if (count($nuits) < Tarif::sejourMinimal($nuits)) {
                $erreurs[] = "Séjour trop court";
            }

            if (!Disponibilite::estDisponible($db, $demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
                $erreurs[] = "Bungalow occupé";
            }

            if (!empty($erreurs)) {
                $db->rollBack();
                return ['succes' => false, 'erreurs' => $erreurs];
            }

            $devis = Devis::calculer($db, $demande, $bungalow, $jourDuJour);

            $stmt = $db->prepare(
                "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, statut)
                 VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, :net, :taxe, :verse, 'CONFIRMEE')"
            );

            $stmt->execute([
                ':id_bungalow' => $demande['id_bungalow'],
                ':nom_client' => $demande['nom_client'],
                ':email' => $demande['email'],
                ':arrivee' => $demande['arrivee'],
                ':depart' => $demande['depart'],
                ':adultes' => $demande['adultes'],
                ':enfants' => $demande['enfants'],
                ':net' => $devis['net'],
                ':taxe' => $devis['taxe'],
                ':verse' => $devis['acompte'],
            ]);

            $id = (int) $db->lastInsertId();

            $db->commit();

            return [
                'succes' => true,
                'id' => $id,
                'devis' => $devis,
            ];
        } catch (\Exception $e) {
            $db->rollBack();
            return ['succes' => false, 'erreurs' => ['Erreur : ' . $e->getMessage()]];
        }
    }
}
