#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
php -v
composer validate
php artisan cms:doctor
php artisan migrate:status
