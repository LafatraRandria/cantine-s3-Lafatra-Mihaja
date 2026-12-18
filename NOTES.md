# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A |Randriambelomanana Lafatra Henintsoa Elinah Arthure| ETU4858 | LafatraRandria|
| Étudiant B |Ratovonirina Soahary Mihaja | ETU4828 | ratovinirinam0-crypto|

Adresse du dépôt public : https://github.com/LafatraRandria/cantine-s3-Lafatra-Mihaja.git

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles HTML (type="number", type="date", maxlength) sont uniquement indicatifs et faciles à contourner (requête POST directe, modification du formulaire dans les outils développeur, formats différents selon la locale). De plus, l'énoncé impose des champs en texte libre pour tester des saisies invalides, et la sécurité/intégrité des données doit toujours être garantie côté serveur en PHP.
2. Elle est appliquée dans la requête SQL de disponibilité (R4) via le filtre WHERE statut = 'confirmee' lors du calcul de SUM(couverts) par jour. Si on l'oubliait, des places déjà libérées resteraient comptabilisées : Mme Hanta verrait des refus abusifs (« plus de place ») alors que la cuisine peut encore servir les groupes.
3. Un ordre fixe garantit un comportement prévisible, reproductible entre les tests et évite de manipuler des données déjà invalides (par exemple, tenter de parser ou comparer des dates avant de vérifier leur format, ou interroger la base avec un menu inexistant).

### Niveau 2

1. On utilise des nombres entiers pour éviter les erreurs de précision des nombres décimaux. En PHP, `0.1 + 0.2 == 0.3` retourne `false`, car les nombres à virgule sont parfois stockés avec une petite approximation. En utilisant des entiers, on évite ces erreurs dans les calculs d'argent.
2. On conserve la réservation avec le statut `annulee` pour garder son historique. Si on supprimait la ligne, on perdrait les informations sur le client, les dates de réservation, le nombre de couverts et le montant payé. On pourrait également perdre la trace de l'annulation et du remboursement.
3. Passer la date du jour en paramètre permet de contrôler la date utilisée pendant les tests et d'obtenir toujours les mêmes résultats, même si les tests sont exécutés à des jours différents. Cela permet aussi de tester facilement plusieurs situations sans modifier l'horloge du serveur.
