<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Devis
{
    /**
     * Calcule le devis complet pour un séjour.
     * R8 à R12 : remises, taxe, acompte.
     *
     * @param PDO $db Base de données
     * @param array $demande Données du formulaire
     * @param array $bungalow Données du bungalow
     * @param string $jourDuJour Date du jour
     * @return array Devise complet avec sous-total, remise, net, taxe, total, acompte, détail
     */
    public static function calculer(PDO $db, array $demande, array $bungalow, string $jourDuJour): array
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $detail = [];

        // Calculer le prix de chaque nuit
        foreach ($nuits as $nuit) {
            $detail[] = [$nuit, Tarif::prixNuit($bungalow['prix_base'], $nuit)];
        }

        // Sous-total
        $sousTotal = array_sum(array_column($detail, 1));

        // Remise de longue durée (R8)
        $remiseLongueDuree = self::remiseLongueDuree(count($nuits));

        // Remise de fidélité (R9)
        $remiseFidelite = self::remiseFidelite($db, $demande['email'], $jourDuJour, $nuits);

        // Appliquer la plus forte remise (R10)
        $remise = max($remiseLongueDuree, $remiseFidelite);
        $typeRemise = '';
        if ($remise > 0) {
            if ($remiseLongueDuree >= $remiseFidelite) {
                $typeRemise = 'Longue durée';
            } else {
                $typeRemise = 'Fidélité';
            }
        }

        // Montant de la remise
        $montantRemise = $remise > 0 ? intdiv($sousTotal * $remise + 50, 100) : 0;

        // Net
        $net = $sousTotal - $montantRemise;

        // Taxe de séjour (R11) : 2 000 Ar par adulte et par nuit, sur les 7 premières nuits seulement
        $nuitsTaxe = min(count($nuits), 7);
        $taxe = $demande['adultes'] * $nuitsTaxe * 2000;

        // Total
        $total = $net + $taxe;

        // Acompte (R12) : 30% du net, arrondi au millier supérieur, sans dépasser le net
        // Si arrivée dans moins de 7 jours, net entier exigé
        $joursAvantArrivee = Dates::ecartJours($jourDuJour, $demande['arrivee']);
        if ($joursAvantArrivee < 7) {
            $acompte = $net;
        } else {
            $acomptePourcent = intdiv($net * 30 + 50, 100);
            // Arrondir au millier supérieur
            $acompte = intdiv($acomptePourcent + 999, 1000) * 1000;
            if ($acompte > $net) {
                $acompte = $net;
            }
        }

        return [
            'nuits' => count($nuits),
            'sous_total' => $sousTotal,
            'remise_type' => $typeRemise,
            'remise_pct' => $remise,
            'remise_montant' => $montantRemise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
            'detail' => $detail,
        ];
    }

    /**
     * Remise de longue durée (R8).
     * 10% à partir de 7 nuits, 15% à partir de 14 nuits.
     *
     * @param int $nombreNuits Nombre de nuits
     * @return int Pourcentage de remise (0, 10 ou 15)
     */
    private static function remiseLongueDuree(int $nombreNuits): int
    {
        if ($nombreNuits >= 14) {
            return 15;
        }
        if ($nombreNuits >= 7) {
            return 10;
        }
        return 0;
    }

    /**
     * Remise de fidélité (R9).
     * 5% pour au moins 2 séjours terminés, 8% pour au moins 5 séjours terminés.
     * Ne s'applique pas si au moins une nuit est de haute saison.
     *
     * @param PDO $db Base de données
     * @param string $email Email du client
     * @param string $jourDuJour Date du jour
     * @param array $nuits Liste des nuits du séjour
     * @return int Pourcentage de remise (0, 5 ou 8)
     */
    private static function remiseFidelite(PDO $db, string $email, string $jourDuJour, array $nuits): int
    {
        // Vérifier si au moins une nuit est de haute saison
        foreach ($nuits as $nuit) {
            if (Saison::estHauteSaison($nuit)) {
                return 0; // Non applicable en haute saison
            }
        }

        // Compter les séjours terminés du client
        $emailNormalise = trim(strtolower($email));
        $stmt = $db->prepare(
            "SELECT COUNT(*) AS nb FROM reservation
             WHERE LOWER(TRIM(email)) = :email
               AND statut = 'CONFIRMEE'
               AND depart <= :jour"
        );
        $stmt->execute([
            ':email' => $emailNormalise,
            ':jour' => $jourDuJour,
        ]);
        $result = $stmt->fetch();
        $sejoursTermines = (int) $result['nb'];

        if ($sejoursTermines >= 5) {
            return 8;
        }
        if ($sejoursTermines >= 2) {
            return 5;
        }
        return 0;
    }
}
