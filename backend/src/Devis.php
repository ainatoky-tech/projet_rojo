<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Devis
{
    public static function calculer(PDO $pdo, int $prixBase, array $demande, string $dateJour): array
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $nbNuits = count($nuits);

        $detail = [];
        $sousTotal = 0;
        $contientHauteSaison = false;

        foreach ($nuits as $nuit) {
            $prix = TarifNuit::prixNuit($prixBase, $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
            if (TarifNuit::coefficientSaison($nuit) === 150) {
                $contientHauteSaison = true;
            }
        }

        // R8 : Remise de longue durée
        $pctDuree = 0;
        if ($nbNuits >= 14) {
            $pctDuree = 15;
        } elseif ($nbNuits >= 7) {
            $pctDuree = 10;
        }

        // R9 : Remise de fidélité (non applicable si au moins une nuit de haute saison)
        $pctFidelite = 0;
        if (!$contientHauteSaison && $demande['email'] !== '') {
            $nbTermines = self::compterSejoursTermines($pdo, $demande['email'], $dateJour);
            if ($nbTermines >= 5) {
                $pctFidelite = 8;
            } elseif ($nbTermines >= 2) {
                $pctFidelite = 5;
            }
        }

        // R10 : Non cumulables — la plus forte l'emporte (longue durée prioritaire à égalité)
        $pctRemise = 0;
        $libelleRemise = 'aucune';
        if ($pctDuree > 0 || $pctFidelite > 0) {
            if ($pctDuree >= $pctFidelite) {
                $pctRemise = $pctDuree;
                $libelleRemise = "longue durée {$pctRemise} %";
            } else {
                $pctRemise = $pctFidelite;
                $libelleRemise = "fidélité {$pctRemise} %";
            }
        }

        $montantRemise = intdiv($sousTotal * $pctRemise + 50, 100);
        $net = $sousTotal - $montantRemise;

        // R11 : Taxe de séjour (2 000 Ar par adulte et par nuit, sur les 7 premières nuits max)
        $taxe = 2000 * $demande['adultes'] * min(7, $nbNuits);
        $total = $net + $taxe;

        // R12 : Acompte (net entier si arrivée < 7 jours, sinon 30 % arrondi au millier supérieur)
        $joursAvantArrivee = Dates::ecartJours($dateJour, $demande['arrivee']);
        if ($joursAvantArrivee < 7) {
            $acompte = $net;
        } else {
            $trentePct = intdiv($net * 30 + 50, 100);
            $acompte = min($net, intdiv($trentePct + 999, 1000) * 1000);
        }

        return [
            'nb_nuits' => $nbNuits,
            'sous_total' => $sousTotal,
            'remise' => $montantRemise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
            'detail' => $detail,
            'lignes' => [
                ['Nombre de nuits', (string) $nbNuits],
                ['Sous-total', $sousTotal],
                ['Remise (' . $libelleRemise . ')', $montantRemise > 0 ? -$montantRemise : 0],
                ['Net (hors taxe)', $net],
                ['Taxe de séjour (sur place)', $taxe],
                ['Total séjour', $total],
                ['Acompte à verser en ligne', $acompte],
            ],
        ];
    }

    private static function compterSejoursTermines(PDO $pdo, string $email, string $dateJour): int
    {
        $sql = '
            SELECT COUNT(*)
            FROM reservation
            WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
              AND statut = \'CONFIRMEE\'
              AND depart <= :date_jour
        ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':date_jour' => $dateJour,
        ]);
        return (int) $stmt->fetchColumn();
    }
}
