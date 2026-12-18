<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;

final class Saison
{
    private const HAUTE = 150;
    private const MOYENNE = 120;
    private const BASSE = 100;

    /**
     * Retourne le coefficient de saison pour une nuit donnée.
     * R5 : haute (150%), moyenne (120%), basse (100%).
     *
     * @param string $nuit Date de la nuit (AAAA-MM-JJ)
     * @return int Coefficient (100, 120 ou 150)
     */
    public static function coefficient(string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            return self::BASSE;
        }

        $mois = (int) $date->format('n');
        $jour = (int) $date->format('j');

        // Haute saison : 15 juillet au 15 septembre, et 15 décembre au 5 janvier
        if (
            ($mois === 7 && $jour >= 15) || // 15 juillet → 31 juillet
            ($mois === 8) ||                // 1er août → 31 août
            ($mois === 9 && $jour <= 15) || // 1er septembre → 15 septembre
            ($mois === 12 && $jour >= 15) || // 15 décembre → 31 décembre
            ($mois === 1 && $jour <= 5)      // 1er janvier → 5 janvier
        ) {
            return self::HAUTE;
        }

        // Moyenne saison : 1er mai au 14 juillet, et 16 septembre au 30 novembre
        if (
            ($mois === 5) ||                // 1er mai → 31 mai
            ($mois === 6) ||                // 1er juin → 30 juin
            ($mois === 7 && $jour < 15) ||  // 1er juillet → 14 juillet
            ($mois === 9 && $jour > 15) ||  // 16 septembre → 30 septembre
            ($mois === 10) ||               // 1er octobre → 31 octobre
            ($mois === 11)                  // 1er novembre → 30 novembre
        ) {
            return self::MOYENNE;
        }

        // Basse saison : le reste (6 janvier au 30 avril, 1er au 14 décembre)
        return self::BASSE;
    }

    /**
     * Vérifie si une nuit est en haute saison.
     *
     * @param string $nuit Date de la nuit (AAAA-MM-JJ)
     * @return bool true si haute saison
     */
    public static function estHauteSaison(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }
}
