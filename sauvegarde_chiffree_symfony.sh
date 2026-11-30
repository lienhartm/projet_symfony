#!/usr/bin/env bash
#
# Sauvegarde chiffrée du projet Symfony sur une clé USB.
# À exécuter depuis n'importe quel répertoire.
#
# Prérequis : Docker Compose, GPG, tar, gzip, sha256sum, mountpoint.
# Le script ne supprime aucune sauvegarde existante et ne copie
# aucun fichier en clair sur la clé USB.

set -Eeuo pipefail
umask 077

PROJECT_DIR="/var/www/html/Studi/Projet_Symfony"
USB_MOUNT="/run/media/lm/04B6-EAC0"
DATE="$(date +%F_%H%M%S)"
BACKUP_DIR="${PROJECT_DIR}/sauvegardes"
USB_DEST="${USB_MOUNT}/Sauvegardes_Projet_Symfony_${DATE}"
WORK_DIR=""

die() {
    printf '\nERREUR : %s\n' "$*" >&2
    exit 1
}

cleanup() {
    if [[ -n "${WORK_DIR}" && -d "${WORK_DIR}" ]]; then
        rm -rf -- "${WORK_DIR}"
    fi
}
trap cleanup EXIT

printf '%s\n' "=== Sauvegarde chiffrée du projet Symfony ==="

[[ -d "${PROJECT_DIR}" ]] || die "Projet introuvable : ${PROJECT_DIR}"
[[ -f "${PROJECT_DIR}/docker-compose.yaml" ]] || die "docker-compose.yaml introuvable."
[[ -d "${USB_MOUNT}" ]] || die "Point de montage USB absent : ${USB_MOUNT}"
mountpoint -q "${USB_MOUNT}" || die "La clé USB n'est pas montée sur ${USB_MOUNT}."

for cmd in docker gpg tar gzip sha256sum mountpoint; do
    command -v "${cmd}" >/dev/null 2>&1 || die "Commande requise absente : ${cmd}"
done

cd "${PROJECT_DIR}"
mkdir -p -- "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

# Vérifie que le service MariaDB est disponible.
docker compose ps --status running --services | grep -qx 'database' \
    || die "Le service Docker Compose 'database' n'est pas démarré."

WORK_DIR="$(mktemp -d "${BACKUP_DIR}/.sauvegarde-travail.XXXXXX")"
chmod 700 "${WORK_DIR}"

SQL_PLAIN="${WORK_DIR}/mariadb-${DATE}.sql"
APP_PLAIN="${WORK_DIR}/fichiers-application-${DATE}.tar.gz"
SQL_ENC="${WORK_DIR}/mariadb-${DATE}.sql.gpg"
APP_ENC="${WORK_DIR}/fichiers-application-${DATE}.tar.gz.gpg"

printf '\n[1/7] Export des bases MariaDB...\n'
docker compose exec -T database sh -c \
    'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" \
      --single-transaction --routines --triggers --events --hex-blob \
      --databases symfony symfony_prod symfony_test' \
    > "${SQL_PLAIN}" \
    || die "Échec de l'export MariaDB."

[[ -s "${SQL_PLAIN}" ]] || die "Le dump SQL est vide."
grep -q -- '-- Dump completed on ' "${SQL_PLAIN}" \
    || die "Marqueur de fin du dump SQL absent."

printf '\n[2/7] Archivage des fichiers applicatifs...\n'
tar \
    --exclude='app/vendor' \
    --exclude='app/var' \
    --exclude='app/.git' \
    --exclude='app/node_modules' \
    --exclude='sauvegardes' \
    --exclude='app/sauvegardes' \
    -czf "${APP_PLAIN}" \
    app \
    docker \
    docker-compose.yaml \
    .env \
    docker_remove.sh \
    docker_run.sh \
    docker_stop.sh \
    first_instal.sh \
    README.md \
    README.txt \
    || die "Échec de l'archivage des fichiers."

[[ -s "${APP_PLAIN}" ]] || die "L'archive applicative est vide."
gzip -t "${APP_PLAIN}" || die "Archive gzip invalide."
tar -tzf "${APP_PLAIN}" >/dev/null || die "Archive tar invalide."

printf '\n[3/7] Chiffrement AES-256 avec GPG...\n'
printf '%s\n' "Saisis une phrase secrète robuste. GPG la demandera pour chaque fichier."
gpg --symmetric --cipher-algo AES256 \
    --output "${SQL_ENC}" "${SQL_PLAIN}" \
    || die "Échec du chiffrement SQL."

gpg --symmetric --cipher-algo AES256 \
    --output "${APP_ENC}" "${APP_PLAIN}" \
    || die "Échec du chiffrement de l'archive."

[[ -s "${SQL_ENC}" && -s "${APP_ENC}" ]] || die "Un fichier chiffré est absent ou vide."

printf '\n[4/7] Vérification du déchiffrement (sans écrire les données en clair)...\n'
gpg --decrypt --output /dev/null "${SQL_ENC}" \
    || die "La vérification du fichier SQL chiffré a échoué."
gpg --decrypt --output /dev/null "${APP_ENC}" \
    || die "La vérification de l'archive chiffrée a échoué."

printf '\n[5/7] Préparation de la destination USB...\n'
mkdir -- "${USB_DEST}" || die "Impossible de créer le dossier de destination USB."

cp -- "${SQL_ENC}" "${APP_ENC}" "${USB_DEST}/" \
    || die "Échec de la copie vers la clé USB."

(
    cd "${USB_DEST}"
    sha256sum ./*.gpg > SHA256SUMS
)

printf '\n[6/7] Vérification des copies sur la clé USB...\n'
(
    cd "${USB_DEST}"
    sha256sum --check SHA256SUMS
) || die "Les empreintes SHA-256 ne correspondent pas."

sync

printf '\n[7/7] Finalisation...\n'
# Conserve aussi les fichiers chiffrés sur le disque local.
cp -- "${SQL_ENC}" "${APP_ENC}" "${BACKUP_DIR}/"
(
    cd "${BACKUP_DIR}"
    sha256sum \
        "mariadb-${DATE}.sql.gpg" \
        "fichiers-application-${DATE}.tar.gz.gpg" \
        > "SHA256SUMS-${DATE}.txt"
)
chmod 600 \
    "${BACKUP_DIR}/mariadb-${DATE}.sql.gpg" \
    "${BACKUP_DIR}/fichiers-application-${DATE}.tar.gz.gpg" \
    "${BACKUP_DIR}/SHA256SUMS-${DATE}.txt"

sync

printf '\nSUCCÈS : sauvegarde chiffrée terminée.\n'
printf 'Dossier USB : %s\n' "${USB_DEST}"
printf 'Copie locale chiffrée : %s\n' "${BACKUP_DIR}"
printf '\nLa clé USB est encore montée. Ferme les fenêtres qui l utilisent,\n'
printf 'puis démonte-la proprement avec :\n'
printf '  sync && udisksctl unmount -b /dev/sdb1\n'
printf '\nNe débranche la clé qu après confirmation du démontage.\n'
printf 'Conserve la phrase secrète GPG séparément de la clé USB.\n'
printf '\nNOTE : le dossier app/var est exclu. Si tu y stockes des documents\n'
printf 'dans le futur (APP_SHARE_DIR), ajoute-les à une sauvegarde dédiée.\n'
