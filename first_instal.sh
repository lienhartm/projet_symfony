#!/usr/bin/env bash
set -Eeuo pipefail

# Installation initiale du projet Symfony dans son environnement Docker.
# À placer à la racine du projet, à côté de docker-compose.yml.

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

COMPOSE_FILE=""
if [[ -f docker-compose.yaml ]]; then
    COMPOSE_FILE="docker-compose.yaml"
elif [[ -f docker-compose.yml ]]; then
    COMPOSE_FILE="docker-compose.yml"
elif [[ -f compose.yaml ]]; then
    COMPOSE_FILE="compose.yaml"
elif [[ -f compose.yml ]]; then
    COMPOSE_FILE="compose.yml"
else
    echo "ERREUR : aucun fichier Docker Compose trouvé."
    exit 1
fi

if ! command -v docker >/dev/null 2>&1; then
    echo "ERREUR : Docker n'est pas installé ou absent du PATH."
    exit 1
fi

echo "==> Vérification du démon Docker"

if ! docker info >/dev/null 2>&1; then
    echo "ERREUR : impossible de communiquer avec le démon Docker."
    echo "Vérifie que Docker est démarré et que ton utilisateur dispose des droits nécessaires."
    exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
    echo "ERREUR : le plugin Docker Compose n'est pas disponible."
    exit 1
fi

if [[ ! -f docker/php/Dockerfile ]]; then
    echo "ERREUR : docker/php/Dockerfile est introuvable."
    exit 1
fi

mkdir -p app

echo "==> Validation de la configuration Docker"
docker compose -f "$COMPOSE_FILE" config --quiet

echo "==> Construction de l'image PHP / Apache"
docker compose -f "$COMPOSE_FILE" build web

if [[ ! -f app/composer.json ]]; then
    if [[ -n "$(find app -mindepth 1 -maxdepth 1 -print -quit 2>/dev/null)" ]]; then
        echo "ERREUR : app/ n'est pas vide mais ne contient pas composer.json."
        echo "Vérifie son contenu avant de lancer une installation Symfony."
        exit 1
    fi

    echo "==> Installation du squelette Symfony dans app/"
    docker compose -f "$COMPOSE_FILE" run --rm --no-deps \
        -w /var/www/html web \
        composer create-project symfony/skeleton .
else
    echo "==> Un projet Composer existe déjà dans app/ : aucune réinstallation de Symfony."
fi

echo "==> Démarrage des services Docker"
docker compose -f "$COMPOSE_FILE" up -d

echo "==> Installation / vérification des dépendances Composer"
docker compose -f "$COMPOSE_FILE" exec -T web composer install --no-interaction

if [[ ! -f app/bin/console ]]; then
    echo "ERREUR : app/bin/console est introuvable après l'installation."
    exit 1
fi

echo "==> Validation du fichier composer.json"

docker compose -f "$COMPOSE_FILE" exec -T web \
    composer validate --strict

echo "==> Vérification de Symfony"
docker compose -f "$COMPOSE_FILE" exec -T web php bin/console about

echo "==> Vérification de l'état des conteneurs"

docker compose -f "$COMPOSE_FILE" ps

echo "==> Vérification de la disponibilité de MariaDB"

docker compose -f "$COMPOSE_FILE" exec -T database \
    mariadb-admin ping --silent

echo
echo "Installation terminée."
echo "Application : http://localhost:3000"
echo "phpMyAdmin  : http://localhost:3001"
echo "État Docker : docker compose ps"
