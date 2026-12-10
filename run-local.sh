#!/usr/bin/env bash
set -euo pipefail
umask 077

cd -- "$(dirname -- "${BASH_SOURCE[0]}")"
state="${SHOPVULN_LOCAL_STATE:-$HOME/.local/share/shopvuln}"
port="${SHOPVULN_PORT:-8787}"
mkdir -p -- "$state"
state="$(cd -- "$state" && pwd -P)"
if [[ ! -O "$state" || "$(stat -c %a -- "$state")" != 700 ]]; then
    echo "The private MySQL directory must be owned by your user and have mode 700: $state" >&2
    exit 1
fi
socket="$state/mysql.sock"
if (( ${#socket} > 100 )); then
    echo "Set SHOPVULN_LOCAL_STATE to a shorter absolute path for the MySQL socket." >&2
    exit 1
fi

exec 9>"$state/launcher.lock"
if ! flock -n 9; then
    echo "ShopVuln is already running with this data directory." >&2
    exit 1
fi

if [[ ! -d "$state/data/mysql" ]]; then
    echo "Initializing the private MySQL data directory..."
    mysqld --no-defaults --initialize-insecure --datadir="$state/data" >>"$state/mysql.log" 2>&1
fi

mysqld --no-defaults --datadir="$state/data" --socket="$socket" --pid-file="$state/mysql.pid" \
    --skip-networking --mysqlx=OFF >>"$state/mysql.log" 2>&1 9>&- &
mysql_pid=$!
cleanup() {
    kill "$mysql_pid" 2>/dev/null || true
    wait "$mysql_pid" || true
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

admin=(mysql --no-defaults --protocol=SOCKET --socket="$socket" -u root)
ready=0
for (( attempt=0; attempt<120; attempt++ )); do
    if "${admin[@]}" -e 'SELECT 1' >/dev/null 2>&1; then
        ready=1
        break
    fi
    if ! kill -0 "$mysql_pid" 2>/dev/null; then
        break
    fi
    sleep 0.25
done
if (( ! ready )); then
    echo "Private MySQL did not start. See $state/mysql.log." >&2
    exit 1
fi

if [[ ! -f "$state/db-password" ]]; then
    php -r 'echo bin2hex(random_bytes(24)), PHP_EOL;' >"$state/db-password"
fi
IFS= read -r db_password < "$state/db-password"
if [[ ! "$db_password" =~ ^[a-f0-9]{48}$ ]]; then
    echo "Invalid local database credential file." >&2
    exit 1
fi

if [[ ! -f "$state/schema-ready" ]]; then
    "${admin[@]}" < database/shopvuln.sql
    "${admin[@]}" <<SQL
CREATE USER IF NOT EXISTS 'shopvuln'@'localhost' IDENTIFIED BY '$db_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON shopvuln.* TO 'shopvuln'@'localhost';
SQL
    touch "$state/schema-ready"
fi

export SHOPVULN_DSN="mysql:unix_socket=$socket;dbname=shopvuln;charset=utf8mb4"
export SHOPVULN_DB_USER=shopvuln
export SHOPVULN_DB_PASSWORD="$db_password"
if [[ ! -f "$state/demo-accounts" ]]; then
    php setup.php | tee "$state/demo-accounts.tmp"
    mv -- "$state/demo-accounts.tmp" "$state/demo-accounts"
    echo "Demo login details saved to $state/demo-accounts."
fi

echo "Open http://127.0.0.1:$port/ in your browser."
php -S "127.0.0.1:$port" -t public
