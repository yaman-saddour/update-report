#!/usr/bin/env bash
# Builds dist/update_report_<version>.zip from the last commit, ready for the extension manager.
set -euo pipefail
cd "$(dirname "$0")/.."

version=$(sed -nE "s/^ *'version' => '([^']+)'.*/\1/p" ext_emconf.php)
composer_version=$(sed -nE 's/^ *"version": "([^"]+)".*/\1/p' composer.json)
[[ $version =~ ^[0-9]+\.[0-9]+\.[0-9]+$ && $version == "$composer_version" ]] || {
    echo "Versions differ: ext_emconf.php '$version', composer.json '$composer_version'" >&2
    exit 1
}
rm -rf dist
mkdir dist
git archive --format=zip -o "dist/update_report_$version.zip" HEAD
echo "dist/update_report_$version.zip"
