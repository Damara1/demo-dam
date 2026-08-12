#!/usr/bin/env bash
# Setup ElectMonitor database and upload folder
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"

DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
APP_DB_USER="${APP_DB_USER:-election}"
APP_DB_PASS="${APP_DB_PASS:-election_pass}"

MYSQL=(mysql)
if [[ -n "$DB_PASS" ]]; then
  MYSQL=(mysql -u "$DB_USER" -p"$DB_PASS")
else
  MYSQL=(mysql -u "$DB_USER")
fi

echo "Importing schema..."
"${MYSQL[@]}" < "$ROOT/database/schema.sql"

echo "Creating application DB user..."
"${MYSQL[@]}" -e "CREATE USER IF NOT EXISTS '${APP_DB_USER}'@'localhost' IDENTIFIED BY '${APP_DB_PASS}';
GRANT ALL PRIVILEGES ON election_monitor.* TO '${APP_DB_USER}'@'localhost';
FLUSH PRIVILEGES;"

HASH=$(php -r "echo password_hash('password123', PASSWORD_DEFAULT);")
"${MYSQL[@]}" election_monitor -e "UPDATE users SET password_hash='${HASH}';"

mkdir -p "$ROOT/assets/uploads"
chmod 775 "$ROOT/assets/uploads" || true

echo "Done. Demo password for seeded users: password123"
echo "Start with: php -S 0.0.0.0:8080 -t $ROOT $ROOT/router.php"
