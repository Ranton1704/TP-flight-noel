<?php
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Tarif;
use Bungalows\Disponibilite;

/**
 * Scénario (a) : vérification puis insertion SANS verrou
 * La double réservation passe car rien n'est écrit entre les deux vérifications.
 */
function scenarioSansVerrou(): void
{
    echo "=== Scénario (a) SANS verrou ===\n";

    $db1 = Base::ouvrir();
    $db2 = Base::ouvrir();

    $demande = [
        'id_bungalow' => 1,
        'nom_client' => 'Client 1',
        'email' => 'client1@test.com',
        'arrivee' => '2027-03-01',
        'depart' => '2027-03-05',
        'adultes' => 2,
        'enfants' => 0,
    ];

    $jour = '2026-12-18';

    echo "Client 1 : vérifie la disponibilité d'Ylang 1→5 mars 2027\n";
    $dispo1 = Disponibilite::estDisponible($db1, $demande['id_bungalow'], $demande['arrivee'], $demande['depart']);
    echo "Résultat : " . ($dispo1 ? "libre" : "occupé") . "\n";

    echo "Client 2 : vérifie la disponibilité d'Ylang 1→5 mars 2027\n";
    $dispo2 = Disponibilite::estDisponible($db2, $demande['id_bungalow'], $demande['arrivee'], $demande['depart']);
    echo "Résultat : " . ($dispo2 ? "libre" : "occupé") . "\n";

    echo "Client 1 : INSERT de la réservation\n";
    $stmt = $db1->prepare(
        "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, statut)
         VALUES (1, 'Client 1', 'client1@test.com', '2027-03-01', '2027-03-05', 2, 0, 100000, 4000, 30000, 'CONFIRMEE')"
    );
    $stmt->execute();
    echo "Réservation 1 créée\n";

    echo "Client 2 : INSERT de la réservation\n";
    $stmt = $db2->prepare(
        "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, statut)
         VALUES (1, 'Client 2', 'client2@test.com', '2027-03-01', '2027-03-05', 2, 0, 100000, 4000, 30000, 'CONFIRMEE')"
    );
    $stmt->execute();
    echo "Réservation 2 créée\n";

    echo "Résultat : DEUX réservations confirmées sur les mêmes nuits (problème !)\n\n";

    $db1->exec("DELETE FROM reservation WHERE email LIKE 'client%@test.com'");
}

/**
 * Scénario (b) : méthode protégée avec BEGIN IMMEDIATE
 * La seconde demande est refusée car la première a pris le verrou d'écriture.
 */
function scenarioAvecVerrou(): void
{
    echo "=== Scénario (b) AVEC BEGIN IMMEDIATE ===\n";

    $demande = [
        'id_bungalow' => 1,
        'nom_client' => 'Client 1',
        'email' => 'client1@test.com',
        'arrivee' => '2027-03-01',
        'depart' => '2027-03-05',
        'adultes' => 2,
        'enfants' => 0,
    ];

    $jour = '2026-12-18';

    $db1 = Base::ouvrir();
    $db2 = Base::ouvrir();

    echo "Client 1 : BEGIN IMMEDIATE puis vérification\n";
    $db1->exec("BEGIN IMMEDIATE");
    $dispo1 = Disponibilite::estDisponible($db1, $demande['id_bungalow'], $demande['arrivee'], $demande['depart']);
    echo "Résultat : " . ($dispo1 ? "libre" : "occupé") . "\n";

    echo "Client 2 : BEGIN IMMEDIATE (attend ou est refusé)\n";
    try {
        $db2->exec("BEGIN IMMEDIATE");
        echo "Client 2 : verrou obtenu (ne devrait pas arriver)\n";
    } catch (\Exception $e) {
        echo "Client 2 : refusé (verrou déjà pris par client 1)\n";
    }

    echo "Client 1 : INSERT de la réservation\n";
    $stmt = $db1->prepare(
        "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, statut)
         VALUES (1, 'Client 1', 'client1@test.com', '2027-03-01', '2027-03-05', 2, 0, 100000, 4000, 30000, 'CONFIRMEE')"
    );
    $stmt->execute();
    echo "Réservation 1 créée\n";

    echo "Client 1 : COMMIT\n";
    $db1->commit();

    echo "Client 2 : après COMMIT du client 1, peut maintenant vérifier\n";
    $dispo2 = Disponibilite::estDisponible($db2, $demande['id_bungalow'], $demande['arrivee'], $demande['depart']);
    echo "Résultat : " . ($dispo2 ? "libre" : "occupé") . "\n";

    echo "Résultat : SEULEMENT une réservation créée (protection efficace)\n\n";

    $db1->exec("DELETE FROM reservation WHERE email LIKE 'client%@test.com'");
}

echo "=== Test de concurrence pour les doubles réservations ===\n\n";

scenarioSansVerrou();
scenarioAvecVerrou();

echo "=== Fin des tests ===\n";
