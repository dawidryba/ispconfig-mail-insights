#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
version=$(cat mailinsights/version)
mkdir -p dist
rm -f "dist/mailinsights-$version.pkg" dist/mailinsights.pkg
zip -qrX "dist/mailinsights-$version.pkg" mailinsights -x '*.DS_Store'
cp "dist/mailinsights-$version.pkg" dist/mailinsights.pkg
echo "dist/mailinsights-$version.pkg"
