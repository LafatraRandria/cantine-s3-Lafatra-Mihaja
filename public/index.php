<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

function nombreCaracteres(string $texte): int
{
    $resultat = preg_match_all('/./us', $texte, $correspondances);

    return $resultat === false ? 0 : $resultat;
}

function dateValide(string $texte): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);

    return $date !== false && $date->format('Y-m-d') === $texte;
}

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

Flight::route('GET /', function () {
    afficherPage();
});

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

    $longueurNom = nombreCaracteres($client);
    if ($longueurNom < 1 || $longueurNom > 40) {
        afficherPage('R1: Le nom du client doit contenir entre 1 et 40 caractères.', 'erreur', $saisie, $dateJour);
        return;
    }

    if ($couvertsTexte === '' || !ctype_digit($couvertsTexte) || (int) $couvertsTexte < 1 || (int) $couvertsTexte > 50) {
        afficherPage('R1: Le nombre de couverts doit être un entier entre 1 et 50.', 'erreur', $saisie, $dateJour);
        return;
    }

    $couverts = (int) $couvertsTexte;

    $requeteMenu = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $requeteMenu->execute([':code' => $menu]);
    $prixCouvert = $requeteMenu->fetchColumn();
    if ($prixCouvert === false) {
        afficherPage('R1: Le menu choisi n’existe pas.', 'erreur', $saisie, $dateJour);
        return;
    }
    $prixCouvert = (int) $prixCouvert;

    if (!dateValide($dateDebutTexte) || !dateValide($dateFinTexte)) {
        afficherPage('R2 : les dates doivent exister et être au format AAAA-MM-JJ.', 'erreur', $saisie, $dateJour);
        return;
    }

    $dateDebut = new DateTimeImmutable($dateDebutTexte);
    $dateFin = new DateTimeImmutable($dateFinTexte);
    $differencePeriode = (int) $dateDebut->diff($dateFin)->format('%r%a');

    if ($differencePeriode < 0) {
        afficherPage('R2 : la date de fin ne peut pas être avant la date de début.', 'erreur', $saisie, $dateJour);
        return;
    }

    $nombreJours = $differencePeriode + 1;
    if ($nombreJours > 5) {
        afficherPage('R2 : une réservation ne peut pas dépasser 5 jours.', 'erreur', $saisie, $dateJour);
        return;
    }

    if (!dateValide($dateJour)) {
        afficherPage('R3 : la date du jour doit être au format AAAA-MM-JJ.', 'erreur', $saisie, '2026-03-02');
        return;
    }

    $dateDuJour = new DateTimeImmutable($dateJour);
    $ecart = (int) $dateDuJour->diff($dateDebut)->format('%r%a');

    if ($ecart < 2) {
        afficherPage('R3 : le premier jour doit être au moins 2 jours après la date du jour.', 'erreur', $saisie, $dateJour);
        return;
    }

    $jour = $dateDebut;
    while ($jour <= $dateFin) {
        $requeteDisponibilite = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
             AND date_debut <= :jour
             AND date_fin >= :jour"
        );
        $requeteDisponibilite->execute([':jour' => $jour->format('Y-m-d')]);
        $dejaReserves = (int) $requeteDisponibilite->fetchColumn();

        if ($dejaReserves + $couverts > 120) {
            afficherPage('R4 : il ne reste pas assez de places pour le ' . $jour->format('Y-m-d') . '.', 'erreur', $saisie, $dateJour);
            return;
        }

        $jour = $jour->modify('+1 day');
    }

    $nombreRepas = $couverts * $nombreJours;
    $montant = $nombreRepas * $prixCouvert;

    if ($ecart >= 2 && $ecart <= 4) {
        $montant = $montant + intdiv($montant * 10, 100);
    }

    if ($nombreRepas >= 100) {
        $montant = $montant - intdiv($montant * 10, 100);
    }

    $montant = intdiv($montant + 99, 100) * 100;

    $insertion = $pdo->prepare(
        "INSERT INTO reservations
        (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, remboursement)
        VALUES
        (:client, :menu, :couverts, :date_debut, :date_fin, :montant, 'confirmee', :date_reservation, 0)"
    );

    $insertion->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebutTexte,
        ':date_fin' => $dateFinTexte,
        ':montant' => $montant,
        ':date_reservation' => $dateJour,
    ]);

    afficherPage('Réservation enregistrée (montant ' . number_format($montant, 0, '', ' ') . ' Ar).', 'succes', [], $dateJour);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $dateJour = trim((string) ($donnees['date_jour'] ?? ''));

    if ($id === '' || !ctype_digit($id) || !dateValide($dateJour)) {
        afficherPage('R8 : numéro de réservation ou date du jour invalide.', 'erreur', [], dateValide($dateJour) ? $dateJour : '2026-03-02');
        return;
    }

    $recherche = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $recherche->execute([':id' => (int) $id]);
    $reservation = $recherche->fetch();

    if ($reservation === false) {
        afficherPage('R8 : cette réservation n’existe pas.', 'erreur', [], $dateJour);
        return;
    }

    if ($reservation['statut'] !== 'confirmee') {
        afficherPage('R8 : cette réservation est déjà annulée.', 'erreur', [], $dateJour);
        return;
    }

    $dateDuJour = new DateTimeImmutable($dateJour);
    $dateDebut = new DateTimeImmutable($reservation['date_debut']);
    $ecart = (int) $dateDuJour->diff($dateDebut)->format('%r%a');

    if ($ecart < 0) {
        afficherPage('R8 : impossible d’annuler une réservation qui a déjà commencé.', 'erreur', [], $dateJour);
        return;
    }

    if ($ecart >= 7) {
        $remboursement = (int) $reservation['montant'];
        $pourcentage = 100;
    } elseif ($ecart >= 3) {
        $remboursement = intdiv((int) $reservation['montant'] * 50, 100);
        $pourcentage = 50;
    } else {
        $remboursement = 0;
        $pourcentage = 0;
    }

    $miseAJour = $pdo->prepare(
        "UPDATE reservations
         SET statut = 'annulee', date_annulation = :date_annulation, remboursement = :remboursement
         WHERE id = :id"
    );
    $miseAJour->execute([
        ':date_annulation' => $dateJour,
        ':remboursement' => $remboursement,
        ':id' => (int) $id,
    ]);

    afficherPage(
        'Réservation annulée. Remboursement : ' . number_format($remboursement, 0, '', ' ') . ' Ar (' . $pourcentage . ' %).',
        'succes',
        [],
        $dateJour
    );
});

Flight::start();