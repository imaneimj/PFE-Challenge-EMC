# Réseau de médiathèques - PFE Challenge EMC (Sujet 4)

Application Symfony 7.4 / MySQL 8 pour gérer un réseau de deux médiathèques.

## Niveaux
- [x] Niveau 1 - Modèle, migrations, fixtures, back-office
- [x] Niveau 2 - Règles métier et tests
- [ ] Niveau 3 - Comptes, catalogue public, statistiques
- [x] Niveau 4 - Import Open Library (ISBN unitaire et par lot : /biblio/import)
- [ ] Niveau 5 - Docker et INSTALL.md

## Lancer (développement)
    docker compose up -d
    composer install
    php bin/console doctrine:migrations:migrate -n
    php bin/console doctrine:fixtures:load -n
    symfony server:start

Back-office : /admin. Comptes de démo : admin@mediatheque.test, biblio@mediatheque.test, adherent@mediatheque.test (mot de passe de démonstration : Demo1234!).

## Sécurité
Hachage des mots de passe, CSRF sur le login, limitation des tentatives, accès /admin par rôle.

## Documentation
`docs/MODELE.md`, `docs/DECISIONS.md`.