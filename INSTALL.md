# Installation et lancement

## Prérequis

- Docker Desktop
- Docker Compose v2
- Git

## Lancement avec Docker

Depuis la racine du projet :

```bash
docker compose --env-file .env.example up -d --build
```

L'application est accessible à :

http://localhost:8080

Le back-office est accessible à :

http://localhost:8080/admin

La base MySQL est exposée sur le port 3307.

## Comptes de démonstration

| Rôle | Identifiant | Mot de passe |
|---|---|---|
| Administrateur | admin@mediatheque.test | Demo1234! |
| Bibliothécaire | biblio@mediatheque.test | Demo1234! |
| Adhérent | adherent@mediatheque.test | Demo1234! |

Ces comptes sont réservés à la démonstration.

## Initialisation

Au démarrage, le conteneur applicatif :

1. Attend que MySQL soit disponible.
2. Exécute les migrations Doctrine.
3. Charge les fixtures si `LOAD_DEMO_DATA=1` et si la table utilisateur est vide.
4. Démarre Apache.

## Arrêter l'application

```bash
docker compose down
```

Cette commande conserve le volume de données MySQL.

Pour consulter les journaux :

```bash
docker compose logs -f app
docker compose logs -f database
```

## Tests

Après installation des dépendances :

```bash
php bin/phpunit
```

## Configuration

Les variables utilisées par Docker sont documentées dans `.env.example`.

Pour un environnement réel, remplacer le secret de démonstration et les identifiants de base de données par des valeurs sécurisées.