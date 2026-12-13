#!/usr/bin/env bash
exec mysql --protocol=SOCKET \
    --socket="$HOME/.local/share/shopvuln/mysql.sock" \
    -u shopvuln -p shopvuln
