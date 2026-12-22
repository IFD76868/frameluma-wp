#!/usr/bin/env bash
# בונה את קובצי ה-zip להעלאה לוורדפרס:
#   dist/frameluma-<גרסה>.zip         · Appearance > Themes > Add New > Upload
#   dist/frameluma-studio-<גרסה>.zip  · Plugins > Add New > Upload
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p dist
VER=$(grep -m1 "Version:" frameluma/style.css | awk '{print $2}')
rm -f "dist/frameluma-$VER.zip"
zip -rq "dist/frameluma-$VER.zip" frameluma -x "*.DS_Store"
echo "dist/frameluma-$VER.zip"
PVER=$(grep -m1 "Version:" frameluma-studio/frameluma-studio.php | awk '{print $3}')
rm -f "dist/frameluma-studio-$PVER.zip"
zip -rq "dist/frameluma-studio-$PVER.zip" frameluma-studio -x "*.DS_Store"
echo "dist/frameluma-studio-$PVER.zip"
