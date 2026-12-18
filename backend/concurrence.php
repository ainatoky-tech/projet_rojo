<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\ReservationService;

$fichierDb = sys_get_temp_dir() . '/test_concurrence_' . uniqid() . '.sqlite';
$schema = file_get_contents(__DIR__ . '/schema.sql');

function creerConnexion(string $fichier): PDO
{
    $pdo = new PDO('sqlite:' . $fichier);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA busy_timeout = 0');
    return $pdo;
}

// Initialisation de la base temporaire
$init = creerConnexion($fichierDb);
$init->exec($schema);
$init->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Ylang', 2, 120000)");
unset($init);

echo "=== (a) SANS VERROU : croisement de deux clients ===\n";
$c1 = creerConnexion($fichierDb);
$c2 = creerConnexion($fichierDb);
$dispo = new Disponibilite();

$librePourC1 = !$dispo->aConflit($c1, 1, '2027-04-10', '2027-04-12');
$librePourC2 = !$dispo->aConflit($c2, 1, '2027-04-10', '2027-04-12');
echo 'Client 1 voit libre ? ' . ($librePourC1 ? 'OUI' : 'NON') . "\n";
echo 'Client 2 voit libre ? ' . ($librePourC2 ? 'OUI' : 'NON') . "\n";

$insertSql = "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
              VALUES (1, ?, 'client@exemple.mg', '2027-04-10', '2027-04-12', 2, 0, 'CONFIRMEE', 240000, 8000, 72000, '2026-12-18')";
if ($librePourC1) {
    $c1->prepare($insertSql)->execute(['Client 1']);
}
if ($librePourC2) {
    $c2->prepare($insertSql)->execute(['Client 2']);
}

$nb = (int) $c1->query("SELECT COUNT(*) FROM reservation WHERE id_bungalow = 1 AND arrivee = '2027-04-10'")->fetchColumn();
echo "Résultat sans verrou : $nb réservations enregistrées pour le même séjour (DOUBLE RÉSERVATION !)\n\n";

echo "=== (b) AVEC BEGIN IMMEDIATE (ReservationService) ===\n";
$p1 = creerConnexion($fichierDb);
$p2 = creerConnexion($fichierDb);

$p1->exec('BEGIN IMMEDIATE');
echo "Client 1 a verrouillé la base (BEGIN IMMEDIATE) et vérifie la disponibilité...\n";

$demande = [
    'id_bungalow' => 1,
    'nom_client' => 'Client 2 Sécurisé',
    'email' => 'c2@exemple.mg',
    'arrivee' => '2027-05-10',
    'depart' => '2027-05-12',
    'adultes' => 2,
    'enfants' => 0,
];

try {
    ReservationService::reserver($p2, $demande, '2026-12-18');
} catch (PDOException $e) {
    echo 'Client 2 bloqué pendant la transaction de Client 1 : ' . $e->getMessage() . "\n";
}

$p1->prepare("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
              VALUES (1, 'Client 1 Sécurisé', 'c1@exemple.mg', '2027-05-10', '2027-05-12', 2, 0, 'CONFIRMEE', 288000, 8000, 87000, '2026-12-18')")
   ->execute();
$p1->exec('COMMIT');
echo "Client 1 a validé (COMMIT).\n";

$res2 = ReservationService::reserver($p2, $demande, '2026-12-18');
echo 'Client 2 retente après COMMIT : ' . ($res2['ok'] ? 'ACCEPTÉ' : 'REFUSÉ (' . $res2['erreurs'][0] . ')') . "\n";

unlink($fichierDb);
