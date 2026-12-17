#!/usr/bin/env bash
set -euo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_ROOT"

command -v php >/dev/null || { echo "PHP CLI is required." >&2; exit 1; }
command -v node >/dev/null || { echo "Node.js is required." >&2; exit 1; }
command -v python3 >/dev/null || { echo "Python 3 is required for the API smoke test." >&2; exit 1; }

php -v | head -n 1
php -m | grep -qi '^intl$' || { echo "Missing PHP extension: intl" >&2; exit 1; }
php -m | grep -qi '^mbstring$' || { echo "Missing PHP extension: mbstring" >&2; exit 1; }
php -m | grep -qi '^mysqli$' || { echo "Missing PHP extension: mysqli" >&2; exit 1; }

find backend -name '*.php' -not -path '*/vendor/*' -print0 | xargs -0 -n1 php -l
python3 -m py_compile backend/tests/api_smoke.py
node --check frontend/src/api/client.js
node --check frontend/src/utils/task.js
node --check frontend/tests/task.test.js
node --check bonus/node-postgres/server.js
(cd frontend && npm test)

echo "Static checks completed. Run the API smoke test separately against a disposable MySQL database."
