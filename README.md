# SkillHub - Backend API

## Stack technique
- PHP 8.2 / Symfony 6.4
- PostgreSQL 15
- MongoDB 6
- Docker

## Installation

```bash
# Lancer les conteneurs
docker-compose up -d --build

# Installer les dépendances
docker exec -it skillhub_app composer install

# Générer les clés JWT
docker exec -it skillhub_app php bin/console lexik:jwt:generate-keypair

# Lancer les migrations
docker exec -it skillhub_app php bin/console doctrine:migrations:migrate
```

## Endpoints API

| Méthode | Route | Description |
|---------|-------|-------------|
| GET | /api/health | Health check |
| POST | /api/register | Inscription |
| POST | /api/login | Connexion (JWT) |
| GET | /api/profile | Profil utilisateur |
| GET | /api/users | Liste utilisateurs |
| GET | /api/users/{id} | Détail utilisateur |
| POST | /api/users | Créer utilisateur |
| PUT | /api/users/{id} | Modifier utilisateur |
| DELETE | /api/users/{id} | Supprimer utilisateur |

## Bases de données

```bash
# PostgreSQL
docker exec -it skillhub_postgres psql -U skillhub_user -d skillhub

# MongoDB
docker exec -it skillhub_mongo mongosh -u mongo_user -p mongo_secret_pwd --authenticationDatabase admin
```

## Choix techniques

- **Symfony** : Framework MVC robuste, standard en entreprise
- **Doctrine ORM** : Mapping objet-relationnel pour PostgreSQL
- **JWT** : Authentification stateless pour l'API
- **MongoDB** : Stockage des logs (données non structurées)
- **Docker** : Environnement isolé et reproductible
