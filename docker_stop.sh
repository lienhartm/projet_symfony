#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

echo "==> Arrêt des conteneurs du projet (les conteneurs et volumes sont conservés)"
docker compose stop

echo "==> État actuel"
docker compose ps
