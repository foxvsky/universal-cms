#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
command -v php >/dev/null || { echo 'Install PHP 8.3+ first'; exit 1; }
command -v composer >/dev/null || { echo 'Install Composer first'; exit 1; }
command -v npm >/dev/null || { echo 'Install Node.js/npm first'; exit 1; }
php -r 'if(PHP_VERSION_ID<80300)exit(1); foreach(["pdo_mysql","gd","intl","mbstring","dom","fileinfo","openssl","exif"] as $e){if(!extension_loaded($e)){fwrite(STDERR,"Missing extension: $e\n");exit(1);}}'
mkdir -p storage/app/private storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
if [[ ! -f .env ]]; then cp .env.example .env; echo 'Created .env. Configure an EMPTY development MySQL database and rerun scripts/install.sh.'; exit 0; fi
composer install
if ! grep -q '^APP_KEY=base64:.' .env; then
  if grep -q '^APP_KEY=.' .env; then echo 'Existing APP_KEY present; preserving it'; else php artisan key:generate; fi
fi
npm install
npm run build
php artisan cms:doctor
echo 'Install dependencies completed. Run php artisan migrate against confirmed development database, then php artisan cms:install.'
