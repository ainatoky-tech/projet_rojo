<?php
declare(strict_types=1);

namespace Bungalows;
use Bungalows\Dates;

final class TarifNuit
{
    /**
     * retourne le coeficient qui contient la majoration selon la saison
     */
    public static function coefficientSaison(string $nuit): int {
        $mmjj = substr($nuit,5); // MM-JJ
        if(($mmjj >= '07-15' && $mmjj <= '09-15') || $mmjj >= '12-15' || $mmjj <= '01-05'){
            return 150;
        }
        if (($mmjj >= '05-01' && $mmjj <= '07-14') || ($mmjj >= '09-16' && $mmjj <= '11-30')) {
            return 120;
        }
        return 100;
    }

    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = self::coefficientSaison($nuit);
        $jourSemaine = (int) Dates::lire($nuit)->format('N'); // 5 = vendredi, 6 = samedi
        $weekend = ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;

        return intdiv($prixBase * $saison * $weekend + 5000, 10000);
    }


    /**
     * retourne le nombre de nuits minimal exiger pour la liste des nuits 
     */
    public static function sejourMinimal(array $nuits): int
    {
        $min = 1;
        foreach ($nuits as $nuit) {
            $mmjj = substr($nuit, 5);
            // Au moins une nuit entre le 24 décembre et le 1er janvier (inclus) -> 5 nuits minimum
            if ($mmjj >= '12-24' || $mmjj <= '01-01') {
                return 5;
            }
            // Sinon, au moins une nuit en haute saison -> 3 nuits minimum
            if (self::coefficientSaison($nuit) === 150) {
                $min = 3;
            }
        }
        return $min;
    }
}
