#!/usr/bin/env bash
# Passes the content of the ZIP file from Build/zip.sh to tailor, the upload tool of the TYPO3 Extension Repository.
# Usage: Build/ter.sh create-artefact            only checks the package
#        Build/ter.sh ter:publish [options]      uploads it, needs TYPO3_API_TOKEN. A published version cannot be replaced.
set -euo pipefail
cd "$(dirname "$0")/.."

command=${1:?Command is missing}
shift
zip=$(find "$PWD/dist" -name 'update_report_*.zip')
[[ -f $zip ]] || { echo 'Run Build/zip.sh first.' >&2; exit 1; }
version=$(basename "$zip" .zip)
version=${version#update_report_}
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

composer install --working-dir=Build/tailor --quiet --no-interaction --prefer-dist
tailor=$PWD/Build/tailor/vendor/bin/tailor
# The unpacked folder instead of the ZIP file: tailor takes the first folder in a ZIP file for the root of the extension.
unzip -q "$zip" -d "$work/extension"
cd "$work"
"$tailor" "$command" "$version" update_report --path="$work/extension" "$@"
if [[ $command == create-artefact ]]; then
    created=$(find "$work" -name "update_report_$version.zip")
    list() { unzip -Z1 "$1" | grep -v '/$' | sort; }
    diff <(list "$zip") <(list "$created") || { echo 'FAILED: tailor packs other files' >&2; exit 1; }
fi
