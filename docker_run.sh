#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

echo "==> Démarrage de l'environnement Symfony"
docker compose up -d --build

echo
docker compose ps

echo
echo "Application Symfony : http://localhost:3000"
echo "phpMyAdmin           : http://localhost:3001"
