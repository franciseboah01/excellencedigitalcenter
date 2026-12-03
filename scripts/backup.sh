#!/usr/bin/env bash
# Sauvegarde quotidienne chiffrée de la base de données EDC (Alwaysdata)
# Stockée hors webroot (~/backups/edc) avec rotation de 14 jours.
set -euo pipefail

BACKUP_DIR="${HOME}/backups/edc"
ENV_FILE="${HOME}/www/edc/backend/.env"
PASSPHRASE_FILE="${HOME}/.edc-backup-passphrase"
RETENTION_DAYS=14
TIMESTAMP="$(date +%Y-%m-%d_%H-%M-%S)"

umask 077
mkdir -p "${BACKUP_DIR}"

if [[ ! -f "${ENV_FILE}" ]]; then
    echo "ERREUR: Fichier .env introuvable (${ENV_FILE})" >&2
    exit 1
fi

if [[ ! -f "${PASSPHRASE_FILE}" ]]; then
    echo "ERREUR: Fichier de phrase secrète introuvable (${PASSPHRASE_FILE})." >&2
    echo "Créez-le avec : openssl rand -base64 32 > ${PASSPHRASE_FILE} && chmod 600 ${PASSPHRASE_FILE}" >&2
    exit 1
fi

# Vérifier les permissions strictes (600) du fichier de phrase secrète
PERMS="$(stat -c '%a' "${PASSPHRASE_FILE}" 2>/dev/null || stat -f '%Lp' "${PASSPHRASE_FILE}")"
if [[ "${PERMS}" != "600" ]]; then
    echo "ERREUR: ${PASSPHRASE_FILE} doit avoir les permissions 600 (actuel: ${PERMS})." >&2
    exit 1
fi

# Lecture sécurisée des variables DB depuis .env
read_env() {
    grep -E "^${1}=" "${ENV_FILE}" | head -n 1 | cut -d '=' -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"
}

DB_HOST="$(read_env DB_HOST)"
DB_PORT="$(read_env DB_PORT)"
DB_DATABASE="$(read_env DB_DATABASE)"
DB_USERNAME="$(read_env DB_USERNAME)"
DB_PASSWORD="$(read_env DB_PASSWORD)"

OUT_FILE="${BACKUP_DIR}/edc_db_${TIMESTAMP}.sql.gz.enc"

MYSQL_PWD="${DB_PASSWORD}" mysqldump \
    --host="${DB_HOST}" \
    --port="${DB_PORT:-3306}" \
    --user="${DB_USERNAME}" \
    --single-transaction \
    --quick \
    --routines \
    --triggers \
    "${DB_DATABASE}" \
    | gzip -9 \
    | openssl enc -aes-256-cbc -pbkdf2 -iter 100000 -salt -pass "file:${PASSPHRASE_FILE}" -out "${OUT_FILE}"

chmod 600 "${OUT_FILE}"
sha256sum "${OUT_FILE}" > "${OUT_FILE}.sha256"
chmod 600 "${OUT_FILE}.sha256"

# Rotation : supprimer les sauvegardes de plus de 14 jours
find "${BACKUP_DIR}" -type f \( -name "edc_db_*.sql.gz.enc" -o -name "edc_db_*.sql.gz.enc.sha256" \) -mtime +"${RETENTION_DAYS}" -delete

echo "OK: Sauvegarde chiffrée créée -> ${OUT_FILE}"
