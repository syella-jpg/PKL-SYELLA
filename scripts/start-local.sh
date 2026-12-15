#!/usr/bin/env bash
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."
echo "Buka http://127.0.0.1:8000/menu/page.html"
# Allow chart/API reads and downloads to proceed concurrently on Linux.
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php -S 127.0.0.1:8000 -t .
