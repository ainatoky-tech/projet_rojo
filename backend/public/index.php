<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\AnnulationReservation;
use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Devis;
use Bungalows\Disponibilite;
use Bungalows\ReservationService;
use Bungalows\TarifNuit;
use Bungalows\ValidateurDemande;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $pdo = Base::ouvrir();
    $saisie = demande();
    $dateJour = jourDuFormulaire();

    $validateur = new ValidateurDemande();
    $verif = $validateur->valider(
        $pdo,
        $saisie['id_bungalow'],
        $saisie['arrivee'],
        $saisie['depart'],
        $saisie['adultes'],
        $saisie['enfants'],
        $dateJour
    );
    $erreurs = $verif['erreurs'];
    $reservable = false;
    $message = null;
    $lignes = [];
    $detail = [];

    if ($erreurs === [] && $verif['bungalow'] !== null) {
        // R7 : Séjour minimal
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $minNuits = TarifNuit::sejourMinimal($nuits);
        if (count($nuits) < $minNuits) {
            $erreurs[] = "Séjour minimal de {$minNuits} nuits requis pour ces dates.";
        }

        // R2 : Disponibilité
        $dispo = new Disponibilite();
        if ($dispo->aConflit($pdo, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
            $erreurs[] = 'Le bungalow n_est pas disponible sur cette période (réservation ou fermeture).';
        }

        // Si tout est valide, on calcule le devis complet
        if ($erreurs === []) {
            $devis = Devis::calculer($pdo, (int) $verif['bungalow']['prix_base'], $saisie, $dateJour);
            $lignes = $devis['lignes'];
            $detail = $devis['detail'];
            $reservable = true;
            $message = ['type' => 'ok', 'texte' => 'Demande acceptable.'];
        }
    }

    page([
        'saisie' => $saisie + ['jour' => $dateJour],
        'message' => $message,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => $reservable,
        ],
    ]);
});

// <-- ICI : juste avant Flight::start()
Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Base::ouvrir();
    $dateAnnulation = jourDuFormulaire();

    $service = new AnnulationReservation();
    $res = $service->annuler($pdo, (int) $id, $dateAnnulation);

    if (!$res['ok']) {
        page([
            'saisie' => ['jour' => $dateAnnulation],
            'message' => ['type' => 'erreur', 'texte' => $res['erreur'] ?? 'Annulation impossible.'],
            'resultat' => null,
        ]);
        return;
    }

    page([
        'saisie' => ['jour' => $dateAnnulation],
        'message' => [
            'type' => 'ok',
            'texte' => sprintf(
                'Réservation #%d annulée (%d %%) — pénalité : %s Ar, remboursement : %s Ar, reste dû : %s Ar.',
                (int) $id,
                (int) $res['pct'],
                number_format((int) $res['penalite'], 0, ' ', ' '),
                number_format((int) $res['remboursement'], 0, ' ', ' '),
                number_format((int) $res['reste_du'], 0, ' ', ' ')
            ),
        ],
        'resultat' => null,
    ]);
});


Flight::route('POST /reserver', function () {
    $pdo = Base::ouvrir();
    $saisie = demande();
    $dateJour = jourDuFormulaire();

    $res = ReservationService::reserver($pdo, $saisie, $dateJour);

    if (!$res['ok']) {
        page([
            'saisie' => $saisie + ['jour' => $dateJour],
            'message' => ['type' => 'erreur', 'texte' => $res['erreurs'][0]],
            'resultat' => [
                'erreurs' => $res['erreurs'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    page([
        'saisie' => ['jour' => $dateJour],
        'message' => [
            'type' => 'ok',
            'texte' => sprintf(
                'Réservation #%d confirmée (acompte versé : %s Ar).',
                $res['id'],
                number_format($res['devis']['acompte'], 0, ',', ' ')
            ),
        ],
    ]);
});

Flight::start();