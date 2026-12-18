<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class ReservationService
{
    /**
     * Enregistre une réservation de manière atomique et sécurisée (R15).
     * @return array{ok: bool, erreurs: list<string>, id?: int, devis?: array}
     */
    public static function reserver(PDO $pdo, array $demande, string $dateJour): array
    {
        $validateur = new ValidateurDemande();
        $verif = $validateur->valider(
            $pdo,
            $demande['id_bungalow'],
            $demande['arrivee'],
            $demande['depart'],
            $demande['adultes'],
            $demande['enfants'],
            $dateJour
        );
        $erreurs = $verif['erreurs'];

        if ($erreurs === []) {
            if (trim($demande['nom_client']) === '') {
                $erreurs[] = 'Le nom du client est obligatoire pour réserver.';
            }
            if (trim($demande['email']) === '') {
                $erreurs[] = 'L’adresse email est obligatoire pour réserver.';
            }

            $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
            $minNuits = TarifNuit::sejourMinimal($nuits);
            if (count($nuits) < $minNuits) {
                $erreurs[] = "Séjour minimal de {$minNuits} nuits requis pour ces dates.";
            }
        }

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs];
        }

        // Début de la transaction verrouillée dès le départ (R15)
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $dispo = new Disponibilite();
            if ($dispo->aConflit($pdo, $demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
                $pdo->exec('ROLLBACK');
                return [
                    'ok' => false,
                    'erreurs' => ['Le bungalow n’est plus disponible sur cette période (réservation ou fermeture).'],
                ];
            }

            $devis = Devis::calculer($pdo, (int) $verif['bungalow']['prix_base'], $demande, $dateJour);

            $sql = '
                INSERT INTO reservation (
                    id_bungalow, nom_client, email, arrivee, depart,
                    adultes, enfants, statut, net, taxe, verse, cree_le
                ) VALUES (
                    :id_bungalow, :nom_client, :email, :arrivee, :depart,
                    :adultes, :enfants, \'CONFIRMEE\', :net, :taxe, :verse, :cree_le
                )
            ';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_bungalow' => $demande['id_bungalow'],
                ':nom_client'  => trim($demande['nom_client']),
                ':email'       => trim($demande['email']),
                ':arrivee'     => $demande['arrivee'],
                ':depart'      => $demande['depart'],
                ':adultes'     => $demande['adultes'],
                ':enfants'     => $demande['enfants'],
                ':net'         => $devis['net'],
                ':taxe'        => $devis['taxe'],
                ':verse'       => $devis['acompte'],
                ':cree_le'     => $dateJour,
            ]);

            $id = (int) $pdo->lastInsertId();
            $pdo->exec('COMMIT');

            return [
                'ok' => true,
                'erreurs' => [],
                'id' => $id,
                'devis' => $devis,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }
            throw $e;
        }
    }
}
