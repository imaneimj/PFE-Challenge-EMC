# Réseau de médiathèques - PFE Challenge EMC (Sujet 4)

Application web de gestion d'un réseau de deux médiathèques, développée avec Symfony 7.4, PHP 8.3 et MySQL 8.

## Fonctionnalités

- **Niveau 1 — Modèle et administration :** entités Doctrine, enums, migrations, fixtures et back-office EasyAdmin.
- **Niveau 2 — Gestion métier :** prêts, retours, prolongations, réservations, pénalités, transferts et gestion des exemplaires.
- **Niveau 3 — Comptes et services :** authentification, rôles, contrôle d'accès, catalogue public, espace adhérent et statistiques.
- **Niveau 4 — Import bibliographique :** recherche et import d'ouvrages par ISBN, à l'unité ou par lot, avec Open Library.
- **Niveau 5 — Déploiement :** Dockerfile, Docker Compose, configuration Apache et initialisation automatique.

## Technologies

- PHP 8.3
- Symfony 7.4
- Doctrine ORM et migrations
- MySQL 8
- EasyAdmin
- Twig
- PHPUnit
- Docker et Docker Compose

## Installation

Consulter [INSTALL.md](INSTALL.md) pour les prérequis, le lancement Docker et les comptes de démonstration.

Lancement rapide :

```bash
docker compose --env-file .env.example up -d --build
```

Application : http://localhost:8080

Back-office : http://localhost:8080/admin

## Tests

```bash
php bin/phpunit
```

## Documentation complémentaire

- [Installation](INSTALL.md)
- [Modèle de données](docs/MODELE.md)
- [Journal des décisions](docs/DECISIONS.md)

## Sécurité

- Hachage des mots de passe.
- Protection CSRF des formulaires sensibles.
- Limitation des tentatives de connexion.
- Contrôle d'accès selon les rôles.
- Vérification de propriété des ressources de l'espace adhérent.
- Journalisation des opérations sensibles.