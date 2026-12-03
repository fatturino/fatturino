#!/usr/bin/env bash
# Local quality gate (mirrors CI quality-php + quality-frontend). No Docker.
# Skip: SKIP_QUALITY_CHECK=1
# Note: the Postgres concurrency job in CI
# (vendor/bin/pest --configuration=phpunit.integration.xml) is not run here.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT}"

if [[ "${SKIP_QUALITY_CHECK:-}" == "1" ]]; then
  echo "SKIP_QUALITY_CHECK=1 — skipping quality checks."
  exit 0
fi

need() {
  if ! command -v "$1" >/dev/null 2>&1; then
    echo "error: '$1' is required on PATH." >&2
    exit 1
  fi
}

need php
need composer
need bun

echo "==> PHP $(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
echo "==> Composer dependencies"
composer install --no-progress --no-interaction --prefer-dist --optimize-autoloader

echo "==> Composer audit"
composer audit --locked --no-interaction

if [[ ! -f .env ]]; then
  echo "==> Preparing .env from .env.example"
  cp .env.example .env
  php artisan key:generate --force
fi

echo "==> Pint"
vendor/bin/pint --test

echo "==> Livewire SFC format"
composer lint-livewire-format

echo "==> Tests"
composer test

echo "==> Bun dependencies"
bun install --frozen-lockfile

echo "==> Bun audit"
bun audit

echo "==> Frontend build"
bun run build

echo "==> Quality checks OK"
"