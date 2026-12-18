# Journal IA : ETU4828

- **Nom et prénom** : Ratovonirina Soahary Mihaja
- **Numéro d'étudiant** : ETU4828

## Usages de l'IA

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|

| 1 | 2026-12-18 14:59 | Claude (Anthropic) | Expliquer le fonctionnement de deux versions de `public/index.php` et chercher où était passé `Flight::start()` | Gardée : l'explication m'a permis de comprendre que `Flight::route` enregistre seulement les routes et que `Flight::start()` doit rester en dernière ligne | Relu mon `public/index.php` : `Flight::start()` est bien la dernière ligne, après toutes les routes |  |
| 2 | 2026-12-18 15:05| Claude (Anthropic) | Vérifier si mon code peut fonctionner selon ENONCE.pdf (R1 à R4 pour T3 et T4) | Gardée : le code collé avait R3 et R4 hors de la route `POST /reserver` (erreur de syntaxe) et un message « R3 » à la place de « R1 » ; j'ai corrigé ces deux points | Relu le code et testé les jeux d'essai N1-01 à N1-24 dans le navigateur (date du jour 2026-03-02) |  |
| 3 | 2026-12-18 15:50| Claude (Anthropic) | Préparer le journal de travail et le journal IA à partir des modèles | Modifiée : j'ai remplacé les champs prévus par mes vraies informations | Comparé avec `git log` pour les hash et les dates |  |
| 4 | 2026-12-18 | Claude (Anthropic) | Indiquer où placer R3 et R4 dans `index.php` sans modifier R1 et R2 de mon binôme | Modifiée : j'ai gardé R1 et R2 identiques et déplacé seulement R3 et R4 dans la route, avant l'`INSERT` | `php -l public/index.php`, puis N1-15 à N1-24 | [hash T3] |
| 5 | 2026-12-18 | Claude (Anthropic) | Donner le bloc R5, R6, R7 et les lignes où le coller dans mon `index.php` | Modifiée : bloc gardé, avec en plus `$prixCouvert`, `:montant` dans l'`INSERT` et le montant dans le message | `php -l public/index.php`, puis N2-01 à N2-09 (ex. N2-05 : 5 000 Ar, N2-09 : 467 800 Ar) |  |
| 6 | 2026-12-18 | Claude (Anthropic) | Afficher mon code actuel et le code cible côte à côte pour repérer où coller R5 à R7 | Gardée : sert uniquement à repérer les lignes à ajouter ou remplacer | Comparé avec mon fichier avant de coller |  |




## Bilan personnel
