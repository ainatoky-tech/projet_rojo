<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class AnnulationReservation
{
    public static function estHauteSaisonArrivee(string $arrivee): bool
    {
        $md = substr($arrivee, 5); // MM-JJ

        return ($md >= '07-15' && $md <= '09-15')
            || $md >= '12-15'
            || $md <= '01-05';
    }

    private static function estDateValide(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        return checkdate($m, $d, $y);
    }

    public static function pourcentagePenalite(int $joursAvant, bool $hauteSaison): int
    {
        if ($hauteSaison) {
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
        }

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

    /**
     * @return array{
     *   ok: bool,
     *   erreur?: string,
     *   penalite?: int,
     *   remboursement?: int,
     *   reste_du?: int,
     *   pct?: int
     * }
     */
    public function annuler(PDO $pdo, int $reservationId, string $dateAnnulation): array
    {
        if ($reservationId <= 0) {
            return ['ok' => false, 'erreur' => 'Identifiant de réservation invalide.'];
        }
        if (!self::estDateValide($dateAnnulation)) {
            return ['ok' => false, 'erreur' => 'Date d’annulation invalide.'];
        }

        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $pdo->prepare('SELECT * FROM reservation WHERE id = :id');
            $stmt->execute([':id' => $reservationId]);
            $resa = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$resa) {
                $pdo->exec('ROLLBACK');
                return ['ok' => false, 'erreur' => 'Réservation introuvable.'];
            }
            if ((string) $resa['statut'] === 'ANNULEE') {
                $pdo->exec('ROLLBACK');
                return ['ok' => false, 'erreur' => 'Cette réservation est déjà annulée.'];
            }
            if ($dateAnnulation >= (string) $resa['depart']) {
                $pdo->exec('ROLLBACK');
                return ['ok' => false, 'erreur' => 'Annulation impossible : départ atteint ou séjour terminé.'];
            }

            $arrivee = (string) $resa['arrivee'];
            $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
            $hauteSaison = self::estHauteSaisonArrivee($arrivee);
            $pct = self::pourcentagePenalite($joursAvant, $hauteSaison);

            $net = (int) $resa['net'];
            $verse = (int) $resa['verse'];

            $penalite = $pct > 0 ? intdiv($net * $pct + 50, 100) : 0;
            $remboursement = max(0, $verse - $penalite);
            $resteDu = max(0, $penalite - $verse);

            $upd = $pdo->prepare('
                UPDATE reservation
                SET statut = \'ANNULEE\',
                    penalite = :penalite,
                    remboursement = :remboursement,
                    annulee_le = :annulee_le
                WHERE id = :id
            ');
            $upd->execute([
                ':penalite'      => $penalite,
                ':remboursement' => $remboursement,
                ':annulee_le'    => $dateAnnulation,
                ':id'            => $reservationId,
            ]);

            $pdo->exec('COMMIT');

            return [
                'ok'            => true,
                'penalite'      => $penalite,
                'remboursement' => $remboursement,
                'reste_du'      => $resteDu,
                'pct'           => $pct,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }
            return ['ok' => false, 'erreur' => 'Erreur lors de l’annulation : ' . $e->getMessage()];
        }
    }
}