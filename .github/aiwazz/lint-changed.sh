#!/usr/bin/env bash
# AiWazz: lint only what we changed versus upstream, and only files upstream
# keeps clean. Upstream itself fails Prettier/ESLint in check mode on hundreds
# of files (its lint.yml runs in fix mode), so a file that was already failing
# upstream is reported but does not fail the build: reformatting it would make
# upstream merges painful.
#
# Usage: lint-changed.sh <pint|prettier|eslint> <changed-files-list> <upstream-worktree>
set -euo pipefail

tool=$1 list=$2 upstream=$3

case "$tool" in
    pint) pattern='\.php$' exclude='\.blade\.php$' ;;
    prettier) pattern='\.(ts|js|mjs|vue|css|json)$' exclude='^(public|resources/views/mail)/|package-lock\.json$' ;;
    eslint) pattern='\.(ts|js|mjs|vue)$' exclude='^(public|resources/js/components/ui)/' ;;
    *) echo "unknown tool $tool" >&2; exit 2 ;;
esac

check() { # <dir> <file>
    case "$tool" in
        pint) (cd "$1" && vendor/bin/pint --test -q "$2") ;;
        prettier) (cd "$1" && npx prettier --check "$2" >/dev/null 2>&1) ;;
        eslint) (cd "$1" && npx eslint "$2" >/dev/null 2>&1) ;;
    esac
}

files=()
while IFS= read -r line; do files+=("$line"); done < <(grep -E "$pattern" "$list" | grep -vE "$exclude" || true)
if [ ${#files[@]} -eq 0 ]; then echo "No files for $tool"; exit 0; fi

strict=()
for file in "${files[@]}"; do
    if [ -f "$upstream/$file" ] && ! check "$upstream" "$file"; then
        echo "::notice file=$file::$tool already fails on upstream main; not enforced"
    else
        strict+=("$file")
    fi
done

if [ ${#strict[@]} -eq 0 ]; then echo "Nothing to enforce for $tool"; exit 0; fi
echo "Enforcing $tool on ${#strict[@]} file(s)"
case "$tool" in
    pint) vendor/bin/pint --test "${strict[@]}" ;;
    prettier) npx prettier --check "${strict[@]}" ;;
    eslint) npx eslint "${strict[@]}" ;;
esac
