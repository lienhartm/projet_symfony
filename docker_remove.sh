#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT_DIR"

REMOVE_VOLUMES=false
if [[ "${1:-}" == "--volumes" ]]; then
    REMOVE_VOLUMES=true
elif [[ $# -gt 0 ]]; then
    echo "Usage : $0 [--volumes]"
    exit 2
fi

if [[ "$REMOVE_VOLUMES" == true ]]; then
    echo "ATTENTION : --volumes supprimera aussi les volumes Docker, donc les données MariaDB."
    read -r -p "Confirmer la suppression des conteneurs, réseaux et volumes ? (oui/N) " answer
    if [[ "$answer" != "oui" ]]; then
        echo "Opération annulée."
        exit 0
    fi
    docker compose down --remove-orphans --volumes
else
    echo "Suppression des conteneurs et réseaux du projet."
    echo "Les volumes persistants (notamment la base MariaDB) seront conservés."
    docker compose down --remove-orphans
fi

echo "==> Suppression terminée"
