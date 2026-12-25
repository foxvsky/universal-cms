#!/usr/bin/env bash
set -euo pipefail
container="${LAMP_CONTAINER:-lamp-php83}"
project="${LAMP_PROJECT_PATH:-}"
command -v docker >/dev/null || { echo 'Docker is not installed'; exit 1; }
docker inspect --format '{{.State.Status}}' "$container" | grep -qx running || { echo 'LAMP container not running'; exit 1; }
docker exec "$container" php -r 'echo "PHP ".PHP_VERSION.PHP_EOL; if(PHP_VERSION_ID<80300)exit(1); foreach(["pdo_mysql","pdo_sqlite","gd","exif","intl","mbstring","dom","fileinfo","openssl","zip"] as $e) {echo $e.": ".(extension_loaded($e)?"OK":"MISSING").PHP_EOL; if(!extension_loaded($e))$bad=true;} exit(isset($bad)?1:0);'
docker exec "$container" apachectl -t
if [[ -n "$project" ]]; then
    docker exec -w "$project" "$container" test -f public/index.php
    docker exec -w "$project" "$container" php artisan cms:security:check
else
    echo 'Set LAMP_PROJECT_PATH to the verified in-container project path to check CMS.'
fi
