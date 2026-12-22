#!/usr/bin/env bash
# וורדפרס מקומי לבדיקות: WordPress + SQLite + WooCommerce, התבנית והתוסף מהריפו (קישור סימבולי).
# שימוש: tests/setup-wp.sh <תיקייה>   ·   משתנים: WP_ZIP, SQLITE_ZIP, WOO_ZIP, WPCLI (קבצים מקומיים, לא חובה)
set -euo pipefail
DIR=${1:?usage: setup-wp.sh <dir>}
REPO=$(cd "$(dirname "$0")/.." && pwd)
DL=$(mktemp -d)
WOO_VER=${WOO_VER:-10.4.3}
SQLITE_VER=${SQLITE_VER:-v2.2.16}
fetch() { [ -n "${2:-}" ] && [ -f "$2" ] && cp "$2" "$DL/$3" || curl -fsSL --retry 3 -o "$DL/$3" "$1"; }
fetch https://wordpress.org/latest.zip "${WP_ZIP:-}" wp.zip
fetch "https://codeload.github.com/WordPress/sqlite-database-integration/zip/refs/tags/$SQLITE_VER" "${SQLITE_ZIP:-}" sqlite.zip
fetch "https://github.com/woocommerce/woocommerce/releases/download/$WOO_VER/woocommerce.zip" "${WOO_ZIP:-}" woo.zip
fetch https://github.com/wp-cli/wp-cli/releases/download/v2.12.0/wp-cli-2.12.0.phar "${WPCLI:-}" wp-cli.phar
rm -rf "$DIR" && mkdir -p "$DIR" && cd "$DIR"
unzip -q "$DL/wp.zip" -d "$DL/wp" && mv "$DL"/wp/*/* .
cd wp-content/plugins
unzip -q "$DL/sqlite.zip" && mv sqlite-database-integration-* sqlite-database-integration
unzip -q "$DL/woo.zip"
sed "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$DIR/wp-content/plugins/sqlite-database-integration#; s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" sqlite-database-integration/db.copy > ../db.php
ln -s "$REPO/frameluma-studio" frameluma-studio
ln -s "$REPO/frameluma" ../themes/frameluma
cp "$DL/wp-cli.phar" "$DIR/wp-cli.phar"
cd "$DIR"
cp wp-config-sample.php wp-config.php
W="php $DIR/wp-cli.phar --allow-root --path=$DIR"
$W core install --url=http://localhost:8099 --title=FrameLuma --admin_user=admin --admin_password=admin --admin_email=a@example.com --skip-email
$W option update home http://localhost:8099
$W option update siteurl http://localhost:8099
$W rewrite structure '/%postname%/'
$W plugin activate woocommerce frameluma-studio
$W theme activate frameluma
cat > "$DIR/router.php" <<PHP
<?php
\$p = parse_url(\$_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (\$p !== '/' && is_file('$DIR' . \$p)) return false;
\$_SERVER['SCRIPT_NAME'] = '/index.php';
require '$DIR/index.php';
PHP
echo "ready: $DIR"
