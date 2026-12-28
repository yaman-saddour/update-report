#!/usr/bin/env bash
# Installs the ZIP file into an empty TYPO3 and sends a report to a local test receiver.
# Usage: Build/smoke-test.sh <TYPO3 version, for example 13.4> [PHP binary]
set -euo pipefail
cd "$(dirname "$0")/.."

typo3=${1:?TYPO3 version is missing}
php=${2:-php}
zip=$(find "$PWD/dist" -name 'update_report_*.zip')
[[ -f $zip ]] || { echo 'Run Build/zip.sh first.' >&2; exit 1; }
work=$(mktemp -d)
receiver=
trap '[[ -z $receiver ]] || kill "$receiver" 2>/dev/null || true; rm -rf "$work"' EXIT
mkdir -p "$work/extension" "$work/project"
unzip -q "$zip" -d "$work/extension"
cd "$work/project"

composer_file=$(type -P composer)
composer() { "$php" "$composer_file" --no-interaction "$@"; }
composer init --quiet --name=test/project --type=project
composer config repositories.extension path ../extension
composer config allow-plugins.typo3/class-alias-loader true
composer config allow-plugins.typo3/cms-composer-installers true
# TYPO3 versions without public support have known advisories. That must not stop this test installation.
composer config audit.block-insecure false
composer require --quiet --no-progress --no-audit "typo3/cms-core:^$typo3" "typo3/cms-backend:^$typo3" "typo3/cms-frontend:^$typo3" \
    "typo3/cms-extbase:^$typo3" "typo3/cms-fluid:^$typo3" "typo3/cms-install:^$typo3" "typo3/cms-extensionmanager:^$typo3" "update-report/update-report:*"

run() { "$php" vendor/bin/typo3 "$@"; }
if [[ $typo3 == 11.* ]]; then # No setup command in this version yet
    mkdir -p public/typo3conf var/sqlite
    cat > public/typo3conf/LocalConfiguration.php <<P
<?php
return [
    'DB' => ['Connections' => ['Default' => ['driver' => 'pdo_sqlite', 'path' => '$work/project/var/sqlite/test.sqlite', 'charset' => 'utf8']]],
    'SYS' => ['encryptionKey' => '$(printf '0%.0s' {1..96})', 'sitename' => 'Test'],
];
P
    # Without a setup command there are no tables, so extension:setup cannot run. Composer has already activated the extension.
else
    TYPO3_DB_DRIVER=sqlite TYPO3_SERVER_TYPE=other TYPO3_PROJECT_NAME=Test TYPO3_SETUP_ADMIN_USERNAME=test TYPO3_SETUP_ADMIN_EMAIL=test@example.com \
        TYPO3_SETUP_ADMIN_PASSWORD="Test-$(od -An -N12 -tx1 /dev/urandom | tr -d ' \n')-A1!" run setup --force --no-interaction > /dev/null
    run extension:setup > /dev/null
fi
echo "TYPO3 $(run --version | grep -oE '[0-9]+\.[0-9]+\.[0-9]+' | head -n 1) with PHP $("$php" -r 'echo PHP_VERSION;')"

run updatereport:send --dry-run > dry-run.json
# shellcheck disable=SC2016
"$php" -r '
    $r = json_decode(file_get_contents("dry-run.json"), true, 512, JSON_THROW_ON_ERROR);
    $p = array_column($r["packages"], null, "key");
    $ok = array_keys($r) === ["typo3", "php", "composer", "packages"] && strpos($r["typo3"], $argv[1]) === 0 && $r["php"] === PHP_VERSION && $r["composer"]
        && $p["core"]["system"] && $p["core"]["public"] === true && !$p["update_report"]["system"] && $p["update_report"]["public"] === false;
    exit($ok ? 0 : 1);
' "$typo3" || { echo 'FAILED: unexpected dry run'; cat dry-run.json; exit 1; }

cat > ../receiver.php <<'P'
<?php
$ok = $_SERVER['REQUEST_URI'] === '/api/v1/report' && ($_SERVER['HTTP_AUTHORIZATION'] ?? '') === 'Bearer test-key';
if ($ok) {
    file_put_contents(__DIR__ . '/received.json', file_get_contents('php://input'));
}
http_response_code($ok ? 200 : 401);
P
port=$((20000 + RANDOM % 20000))
"$php" -S "127.0.0.1:$port" ../receiver.php > /dev/null 2>&1 &
receiver=$!
sleep 1

export UPDATE_REPORT_URL="http://127.0.0.1:$port" UPDATE_REPORT_TOKEN=test-key
run updatereport:send
"$php" -r 'exit(json_decode(file_get_contents("dry-run.json")) == json_decode(file_get_contents("../received.json")) ? 0 : 1);' || { echo 'FAILED: other data than announced'; exit 1; }

refused() { # Expected message
    local output
    if output=$(run updatereport:send 2>&1); then echo "FAILED: should have been refused: $1"; exit 1; fi
    grep -qF "$1" <<< "$output" || { echo "FAILED: expected '$1', got: $output"; exit 1; }
}
UPDATE_REPORT_TOKEN=wrong refused 'The key was rejected'
UPDATE_REPORT_URL=http://updates.example.com refused 'The address must start with https://'
UPDATE_REPORT_URL='' refused 'Address or key is missing'
echo 'OK'
