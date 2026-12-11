#!/usr/bin/env bash
# בונה frameluma.zip להעלאה דרך WordPress: Appearance > Themes > Add New > Upload
set -euo pipefail
cd "$(dirname "$0")/.."
VER=$(grep -m1 "Version:" frameluma/style.css | awk '{print $2}')
mkdir -p dist
rm -f "dist/frameluma-$VER.zip"
zip -rq "dist/frameluma-$VER.zip" frameluma -x "*.DS_Store"
echo "dist/frameluma-$VER.zip"
