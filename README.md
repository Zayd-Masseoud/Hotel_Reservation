# Riad Azur – Réservation de chambres d'hôtel

Application web de réservation de chambres d'hôtel développée avec Symfony 7.4, dans le cadre d'un projet universitaire.

Elle comprend un site client (recherche, réservation, suivi des réservations) et un tableau de bord administrateur (gestion des chambres, catégories, réservations et clients, statistiques).

## Fonctionnalités

- Recherche de chambres par mot-clé, prix maximum et dates de séjour
- Réservation avec calcul du prix côté serveur et contrôle des chevauchements (une chambre ne peut pas être réservée deux fois sur les mêmes dates)
- Inscription, connexion et gestion des rôles (client / administrateur)
- CRUD administrateur : chambres, catégories, réservations, clients
- Upload d'images sécurisé (vérification du type réel, taille max 2 Mo, nom aléatoire)
- Tableau de bord avec statistiques

## Sécurité

- Protection XSS : échappement automatique Twig et en-tête Content-Security-Policy
- Protection contre l'injection SQL : requêtes préparées (Doctrine QueryBuilder)
- Jetons CSRF sur les formulaires et les actions
- Mots de passe hachés, limitation des tentatives de connexion
- Contrôle d'accès par rôles et Voter pour les réservations
- En-têtes anti-clickjacking

## Technologies

- PHP 8.2+, Symfony 7.4
- Doctrine ORM, SQLite
- Twig, Bootstrap 5
- PHPUnit

## Installation

| Système | Commande |
|---|---|
| Windows | `setup.bat` |
| Linux / macOS | `./setup.sh` |

Le script vérifie PHP, crée le fichier `.env.local`, initialise la base SQLite avec des données de test et lance le serveur sur http://127.0.0.1:8000.

Pour réinitialiser les données : `setup.bat --reset` ou `./setup.sh --reset`.

## Comptes de test

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Admin | admin@hotel.test | Admin1234! |
| Client | client@hotel.test | Client1234! |
| Client 2 | ines@hotel.test | Client1234! |

## Tests

    php vendor/bin/phpunit --testdox

## Structure du projet

| Dossier | Rôle |
|---|---|
| `src/Entity` | Entités Doctrine (Room, Category, Reservation, User) |
| `src/Repository` | Requêtes (recherche, chevauchement, statistiques) |
| `src/Controller` | Contrôleurs (site client et `Admin/`) |
| `src/Form` | Formulaires et validation |
| `src/Service` | Logique métier (réservation, upload) |
| `src/Security` | UserChecker, ReservationVoter |
| `templates` | Vues Twig |
| `migrations` | Migrations de la base de données |

## Auteur

Zayd Masseoud – ING-4-S-SSIR-A, TEK-UP