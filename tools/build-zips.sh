#!/usr/bin/env bash
# ساخت فایل‌های zip قابل نصب قالب و افزونه آرابوک در پوشه dist/
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$ROOT/dist"

command -v zip >/dev/null 2>&1 || { echo "zip is not installed." >&2; exit 1; }

mkdir -p "$DIST"
rm -f "$DIST/arabook-core.zip" "$DIST/arabook-theme.zip"

EXCLUDES=( -x '*.DS_Store' -x '*/.git*' -x '*/node_modules/*' -x '*.log' )

( cd "$ROOT/wp-content/plugins" && zip -rq "$DIST/arabook-core.zip" arabook-core "${EXCLUDES[@]}" )
( cd "$ROOT/wp-content/themes" && zip -rq "$DIST/arabook-theme.zip" arabook "${EXCLUDES[@]}" )

echo "Built:"
ls -lh "$DIST"/*.zip
