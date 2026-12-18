<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class ValidateurDemande
{
    /**
     * @return array{erreurs: list<string>, date_invalide: bool, bungalow: ?array<string, mixed>}
     */
    public function valider(
        PDO $pdo,
        int $bungalowId,
        string $arrivee,
        string $depart,
        int $adultes,
        int $enfants,
        string $dateJour
    ): array {
        // R1 : vraie date AAAA-MM-JJ ; si invalide, seul ce refus est retourné.
        if (
            !$this->estDateValide($arrivee)
            || !$this->estDateValide($depart)
            || !$this->estDateValide($dateJour)
        ) {
            return [
                'erreurs' => ['Date invalide (format attendu : AAAA-MM-JJ et date existante).'],
                'date_invalide' => true,
                'bungalow' => null,
            ];
        }

        $erreurs = [];

        if ($arrivee < $dateJour) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = 'La date de départ doit être strictement après la date d’arrivée.';
        }

        $stmt = $pdo->prepare('SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $bungalowId]);
        $bungalow = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$bungalow) {
            $erreurs[] = 'Bungalow inexistant.';
            return [
                'erreurs' => $erreurs,
                'date_invalide' => false,
                'bungalow' => null,
            ];
        }

        // R4 : au moins un adulte et 30 nuits maximum.
        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = "Le nombre d'enfants ne peut pas être négatif.";
        }
        if ($arrivee < $depart) {
            $nuits = Dates::ecartJours($arrivee, $depart);
            if ($nuits > 30) {
                $erreurs[] = 'Un séjour dure 30 nuits au plus.';
            }
        }

        // R3 : adultes + ceil(enfants / 2) <= capacité.
        $placesRequises = $adultes + intdiv(max(0, $enfants) + 1, 2);
        $capacite = (int) $bungalow['capacite'];
        if ($placesRequises > $capacite) {
            $erreurs[] = sprintf(
                'Capacité dépassée (%d places demandées pour %d places).',
                $placesRequises,
                $capacite
            );
        }

        return [
            'erreurs' => $erreurs,
            'date_invalide' => false,
            'bungalow' => $bungalow,
        ];
    }

    private function estDateValide(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$annee, $mois, $jour] = array_map('intval', explode('-', $date));
        return checkdate($mois, $jour, $annee);
    }
}