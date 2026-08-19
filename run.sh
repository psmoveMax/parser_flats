#!/bin/bash
# Крон-обёртка: один процесс за раз, логи рядом с проектом.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"

mkdir -p "$ROOT/storage/logs" "$ROOT/storage/app/private"
LOG="$ROOT/storage/logs/cron.log"
LOCK="$ROOT/storage/app/parse.lock"

if [ ! -x "$ROOT/artisan" ]; then
  echo "$(date -Is) нет artisan: $ROOT/artisan" >> "$LOG"
  exit 1
fi

if [ -f "$LOG" ] && [ "$(wc -c < "$LOG")" -gt 10485760 ]; then
  mv "$LOG" "$LOG.old"
fi

exec 9>"$LOCK"
if ! flock -n 9; then
  echo "$(date -Is) skip: already running" >> "$LOG"
  exit 0
fi

{
  echo "===== $(date -Is) start ====="
  php "$ROOT/artisan" listings:parse --no-ansi
  echo "===== $(date -Is) done ====="
} >> "$LOG" 2>&1
