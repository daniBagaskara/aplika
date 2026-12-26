#!/usr/bin/env bash
set -euo pipefail

# Ensure ~/.bashrc works in non-interactive shells (sourced via BASH_ENV)
sed -i '/case \$- in/,/esac/d' "$HOME/.bashrc" 2>/dev/null || true

# Install PHP 8.5 + Composer via php.new if current PHP is below 8.4.1 (required by composer.lock)
if [ -d "$HOME/.config/herd-lite/bin" ]; then
  export PATH="$HOME/.config/herd-lite/bin:$PATH"
fi

if ! php -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") ? 0 : 1);' 2>/dev/null; then
  TERM=xterm-256color /bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
  export PATH="$HOME/.config/herd-lite/bin:$PATH"
fi

if [ -d "$HOME/.config/herd-lite/bin" ]; then
  grep -qxF 'export PATH="$HOME/.config/herd-lite/bin:$PATH"' "$HOME/.bashrc" || echo 'export PATH="$HOME/.config/herd-lite/bin:$PATH"' >> "$HOME/.bashrc"
fi

# Install MariaDB server and client if missing
if ! command -v mariadbd >/dev/null 2>&1 || ! command -v mariadb >/dev/null 2>&1; then
  sudo DEBIAN_FRONTEND=noninteractive apt-get update -qq
  sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq mariadb-server mariadb-client
fi

# Initialize user-owned MariaDB data directory idempotently
MARIADB_DIR="$HOME/.local/share/mariadb"
mkdir -p "$MARIADB_DIR/data" "$MARIADB_DIR/run"
if [ ! -d "$MARIADB_DIR/data/mysql" ]; then
  mariadb-install-db --no-defaults --auth-root-authentication-method=normal --datadir="$MARIADB_DIR/data" --basedir=/usr
fi

# Install PHP and Node dependencies and build frontend assets
composer install --no-interaction --prefer-dist
if [ -f package-lock.json ]; then
  npm ci --ignore-scripts
else
  npm install --ignore-scripts --no-package-lock
fi
npm run build

# Configure local .env, app key, and storage link idempotently
if [ ! -f .env ]; then
  cp .env.example .env
  sed -i 's/^APP_ENV=.*/APP_ENV=local/' .env
  sed -i 's/^APP_DEBUG=.*/APP_DEBUG=true/' .env
  sed -i 's|^APP_URL=.*|APP_URL=http://127.0.0.1:8000|' .env
fi
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --no-interaction
[ -L public/storage ] || php artisan storage:link --no-interaction

# Ensure databases exist and migrations are applied
STARTED_TMP_DB=0
cleanup() {
  if [ "$STARTED_TMP_DB" -eq 1 ]; then
    mariadb-admin -h 127.0.0.1 -P 3306 -u root shutdown >/dev/null 2>&1 || true
  fi
}
trap cleanup EXIT

if ! mariadb -h 127.0.0.1 -P 3306 -u root -e "SELECT 1;" >/dev/null 2>&1; then
  mariadbd --no-defaults \
    --datadir="$MARIADB_DIR/data" \
    --socket="$MARIADB_DIR/run/mysqld.sock" \
    --pid-file="$MARIADB_DIR/run/mysqld.pid" \
    --port=3306 \
    --bind-address=127.0.0.1 >/tmp/mariadb-setup.log 2>&1 &
  STARTED_TMP_DB=1
  for _ in $(seq 1 30); do
    mariadb -h 127.0.0.1 -P 3306 -u root -e "SELECT 1;" >/dev/null 2>&1 && break
    sleep 0.5
  done
fi

mariadb -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE IF NOT EXISTS aplika CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS aplika_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --force --no-interaction
