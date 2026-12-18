<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    /**
     * Calcule la pénalité d'annulation selon R13 et R14.
     *
     * @param int $net Montant net de la réservation
     * @param int $verse Montant déjà versé
     * @param string $dateArrivee Date d'arrivée
     * @param string $dateAnnulation Date d'annulation (paramètre, jamais date())
     * @return array ['penalite' => int, 'remboursement' => int, 'reste_du' => int, 'pourcentage' => int]
     */
    public static function calculerPenalite(int $net, int $verse, string $dateArrivee, string $dateAnnulation): array
    {
        // Calculer le nombre de jours entre l'annulation et l'arrivée
        $joursAvant = Dates::ecartJours($dateAnnulation, $dateArrivee);

        // Déterminer si la nuit d'arrivée est en haute saison (R14)
        $estHauteSaison = Saison::estHauteSaison($dateArrivee);

        // Déterminer le pourcentage selon le palier
        $pourcentage = self::determinerPourcentage($joursAvant, $estHauteSaison);

        // Calculer la pénalité : intdiv(net × pct + 50, 100)
        $penalite = intdiv($net * $pourcentage + 50, 100);

        // Remboursement = max(0, versé − pénalité)
        $remboursement = max(0, $verse - $penalite);

        // Reste dû = max(0, pénalité − versé)
        $resteDu = max(0, $penalite - $verse);

        return [
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
            'pourcentage' => $pourcentage,
        ];
    }

    /**
     * Détermine le pourcentage de pénalité selon le nombre de jours et la saison.
     *
     * @param int $joursAvant Nombre de jours avant l'arrivée
     * @param bool $estHauteSaison Si la nuit d'arrivée est en haute saison
     * @return int Pourcentage (0, 30, 70 ou 100)
     */
    private static function determinerPourcentage(int $joursAvant, bool $estHauteSaison): int
    {
        if ($estHauteSaison) {
            // Seuils doublés en haute saison (R14)
            if ($joursAvant >= 28) {
                return 0;
            }
            if ($joursAvant >= 14) {
                return 30;
            }
            if ($joursAvant >= 4) {
                return 70;
            }
            return 100;
        } else {
            // Hors haute saison
            if ($joursAvant >= 14) {
                return 0;
            }
            if ($joursAvant >= 7) {
                return 30;
            }
            if ($joursAvant >= 2) {
                return 70;
            }
            return 100;
        }
    }
}
