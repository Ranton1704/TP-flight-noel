<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Validation;
use Bungalows\Disponibilite;
use Bungalows\Tarif;
use Bungalows\Devis;
use Bungalows\Reservation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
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
    $db = Base::ouvrir();
    $demande = demande();
    $jour = jourDuFormulaire();

    // Récupérer le bungalow
    $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
    $stmt->execute([':id' => $demande['id_bungalow']]);
    $bungalow = $stmt->fetch();

    if (!$bungalow) {
        page([
            'saisie' => $demande,
            'resultat' => ['erreurs' => ['Bungalow inconnu']],
        ]);
        return;
    }

    // R1, R3, R4 : validation de la demande
    $erreurs = Validation::valider($demande, $bungalow, $jour);

    // Si pas d'erreur de validation, vérifier la disponibilité (R2)
    if (empty($erreurs)) {
        if (!Disponibilite::estDisponible($db, $demande['id_bungalow'], $demande['arrivee'], $demande['depart'])) {
            $erreurs[] = 'Bungalow occupé pour cette période';
        }
    }

    // R7 : séjour minimal (seulement si pas d'erreur précédente)
    if (empty($erreurs)) {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $sejourMinimal = Tarif::sejourMinimal($nuits);
        if (count($nuits) < $sejourMinimal) {
            $erreurs[] = "Séjour trop court : {$sejourMinimal} nuit(s) minimum requise(s)";
        }
    }

    // Si toujours pas d'erreur, calculer le devis (R5, R6, R8 à R12)
    if (empty($erreurs)) {
        $devis = Devis::calculer($db, $demande, $bungalow, $jour);

        $lignes = [
            ['Nombre de nuits', $devis['nuits']],
            ['Sous-total', $devis['sous_total']],
        ];
        if ($devis['remise_montant'] > 0) {
            $lignes[] = ["Remise {$devis['remise_type']} ({$devis['remise_pct']}%)", "-{$devis['remise_montant']}"];
        }
        $lignes[] = ['Net', $devis['net']];
        $lignes[] = ['Taxe de séjour', $devis['taxe']];
        $lignes[] = ['Total', $devis['total']];
        $lignes[] = ['Acompte à verser', $devis['acompte']];

        page([
            'saisie' => $demande,
            'resultat' => [
                'lignes' => $lignes,
                'detail' => $devis['detail'],
                'reservable' => true,
            ],
        ]);
    } else {
        page([
            'saisie' => $demande,
            'resultat' => ['erreurs' => $erreurs],
        ]);
    }
});

Flight::route('POST /reserver', function () {
    $db = Base::ouvrir();
    $demande = demande();
    $jour = jourDuFormulaire();

    $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
    $stmt->execute([':id' => $demande['id_bungalow']]);
    $bungalow = $stmt->fetch();

    if (!$bungalow) {
        page([
            'saisie' => $demande,
            'message' => ['type' => 'erreur', 'texte' => 'Bungalow inconnu'],
        ]);
        return;
    }

    $resultat = Reservation::creer($db, $demande, $bungalow, $jour);

    if ($resultat['succes']) {
        page([
            'saisie' => $demande,
            'message' => ['type' => 'ok', 'texte' => 'Réservation créée (ID ' . $resultat['id'] . ')'],
        ]);
    } else {
        page([
            'saisie' => $demande,
            'message' => ['type' => 'erreur', 'texte' => implode(', ', $resultat['erreurs'])],
        ]);
    }
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /annuler/@id    annule une réservation

Flight::start();
