#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

required_files=(
    .github/workflows/test.yml
    .github/workflows/coverage.yml
    .github/workflows/dependabot.yml
    .github/dependabot.yml
    composer.json
    phpunit.xml
    phpstan.neon
    pint.json
    scripts/benchmark.php
    tests/Pest.php
    tests/fixtures/public-api.php
    src/Concerns/InteractsWithEnums.php
    src/Enums/HttpStatusCode.php
)

for file in "${required_files[@]}"; do
    if [[ ! -f "$file" ]]; then
        echo "Missing required file: $file" >&2
        exit 1
    fi
done

if ! command -v actionlint >/dev/null; then
    echo 'Install actionlint with go install github.com/rhysd/actionlint/cmd/actionlint@v1.7.12 and add it to PATH.' >&2
    exit 1
fi

composer validate --strict

find src tests scripts -type f -name '*.php' -print0 |
    while IFS= read -r -d '' file; do
        php -l "$file" >/dev/null
    done

actionlint .github/workflows/*.yml
echo 'Composer, PHP syntax and GitHub Actions checks passed.'
