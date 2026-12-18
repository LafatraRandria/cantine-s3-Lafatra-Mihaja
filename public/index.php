<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

function afficherPage(?string $message = null, string $type = 'succes', array $saisie = [], string $dateJour = '2026-03-02'): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    afficherPage();
});

// T1 
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $client = trim((string) ($donnees['client'] ?? ''));
    $menu = trim((string) ($donnees['menu'] ?? ''));
    $couvertsTexte = trim((string) ($donnees['couverts'] ?? ''));
    $dateDebutTexte = trim((string) ($donnees['date_debut'] ?? ''));
    $dateFinTexte = trim((string) ($donnees['date_fin'] ?? ''));
    $dateJour = trim((string) ($donnees['date_jour'] ?? '2026-03-02'));

    $saisie = [
        'client' => $client,
        'menu' => $menu,
        'couverts' => $couvertsTexte,
        'date_debut' => $dateDebutTexte,
        'date_fin' => $dateFinTexte,
    ];

    $insertion = $pdo->prepare(
        "INSERT INTO reservations
        (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, remboursement)
        VALUES
        (:client, :menu, :couverts, :date_debut, :date_fin, 0, 'confirmee', :date_reservation, 0)"
    );

    $insertion->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => (int) $couvertsTexte,
        ':date_debut' => $dateDebutTexte,
        ':date_fin' => $dateFinTexte,
        ':date_reservation' => $dateJour,
    ]);

    afficherPage('Réservation enregistrée (montant 0 Ar).', 'succes', [], $dateJour);
});

Flight::start();
