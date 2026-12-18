<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public function aConflit(
        PDO $pdo,
        int $bungalowId,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): bool {
        $sql = '
            SELECT (
                (
                    SELECT COUNT(*)
                    FROM reservation
                    WHERE id_bungalow = :id_resa
                      AND statut = \'CONFIRMEE\'
                      AND arrivee < :fin_resa
                      AND depart > :debut_resa
                      AND (:ignore_id IS NULL OR id != :ignore_id)
                )
                +
                (
                    SELECT COUNT(*)
                    FROM fermeture
                    WHERE id_bungalow = :id_ferm
                      AND debut < :fin_ferm
                      AND fin > :debut_ferm
                )
            ) AS nb_conflits
        ';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id_resa'    => $bungalowId,
            ':debut_resa' => $arrivee,
            ':fin_resa'   => $depart,
            ':ignore_id'  => $ignorerReservationId,
            ':id_ferm'    => $bungalowId,
            ':debut_ferm' => $arrivee,
            ':fin_ferm'   => $depart,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }
}