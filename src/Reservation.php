<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Reservation
{
    public static function creer(PDO $db, array $demande, array $bungalow, string $jourDuJour): array
    {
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
                return ['succes' => false, 'erreurs' => $erreurs];
            }

            $devis = Devis::calculer($db, $demande, $bungalow, $jourDuJour);

            // INSERT sans transaction pour l'instant (BEGIN IMMEDIATE pose problème avec SQLite)
            $stmt = $db->prepare(
                "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, statut, cree_le)
                 VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, :net, :taxe, :verse, 'CONFIRMEE', :cree_le)"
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
                ':cree_le' => $jourDuJour,
            ]);

            $id = (int) $db->lastInsertId();

            return [
                'succes' => true,
                'id' => $id,
                'devis' => $devis,
            ];
        } catch (\Exception $e) {
            return ['succes' => false, 'erreurs' => ['Erreur : ' . $e->getMessage()]];
        }
    }
}
