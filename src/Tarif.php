<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarif
{
    private const WEEKEND = 120; // Majoration week-end : 20%

    /**
     * Calcule le prix d'une nuit en tenant compte de la saison et du week-end.
     * R6 : prix = base × saison% × week-end% / 10 000, arrondi à l'ariary le plus proche.
     *
     * @param int $prixBase Prix de base du bungalow
     * @param string $nuit Date de la nuit (AAAA-MM-JJ)
     * @return int Prix de la nuit en ariary
     */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = Saison::coefficient($nuit);
        $weekend = self::estWeekend($nuit) ? self::WEEKEND : 100;

        // Arrondi à l'entier le plus proche (0,5 vers le haut)
        return intdiv($prixBase * $saison * $weekend + 50, 10000);
    }

    /**
     * Vérifie si une nuit est un vendredi ou un samedi (week-end).
     *
     * @param string $nuit Date de la nuit (AAAA-MM-JJ)
     * @return bool true si vendredi ou samedi
     */
    private static function estWeekend(string $nuit): bool
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            return false;
        }

        $jourSemaine = (int) $date->format('N'); // 1 = lundi, 5 = vendredi, 6 = samedi
        return $jourSemaine === 5 || $jourSemaine === 6;
    }

    /**
     * Calcule le séjour minimal requis selon les nuits du séjour.
     * R7 : 5 nuits si au moins une nuit entre 24 décembre et 1er janvier,
     *      3 nuits si au moins une nuit de haute saison,
     *      sinon 1 nuit.
     *
     * @param array $nuits Liste des nuits du séjour
     * @return int Nombre minimum de nuits requis
     */
    public static function sejourMinimal(array $nuits): int
    {
        $aHauteSaisonNoel = false;
        $aHauteSaison = false;

        foreach ($nuits as $nuit) {
            $date = Dates::lire($nuit);
            if ($date === null) {
                continue;
            }

            $mois = (int) $date->format('n');
            $jour = (int) $date->format('j');

            // Période 24 décembre - 1er janvier (inclus)
            if (
                ($mois === 12 && $jour >= 24) ||
                ($mois === 1 && $jour <= 1)
            ) {
                $aHauteSaisonNoel = true;
            }

            if (Saison::estHauteSaison($nuit)) {
                $aHauteSaison = true;
            }
        }

        if ($aHauteSaisonNoel) {
            return 5;
        }
        if ($aHauteSaison) {
            return 3;
        }
        return 1;
    }
}
