#!/usr/bin/env bash
set -euo pipefail
# Run only against a NEW, EMPTY staging DB. Do not run against production.
if [[ $# -ne 3 || "$3" != "--confirm-empty-staging" ]]; then
  echo "Usage: $0 /path/database.sql staging_database --confirm-empty-staging"; exit 1
fi
dump="$1"; db="$2"
[[ "$db" =~ ^cms_restore_[a-zA-Z0-9_]+$ ]] || { echo "Target name must start cms_restore_"; exit 1; }
[[ -f "$dump" ]] || exit 1
command -v mysql >/dev/null
echo "Use a restricted MySQL login path (mysql_config_editor) named cms_restore; not production credentials."
count="$(mysql --login-path=cms_restore --batch --skip-column-names -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$db';")"
[[ "$count" == 0 ]] || { echo "Target is not empty; refusing restore."; exit 1; }
mysql --login-path=cms_restore "$db" < "$dump"
echo "Staging database imported. Validate counts, restore media separately and run acceptance tests."
