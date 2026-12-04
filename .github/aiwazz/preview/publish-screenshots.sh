#!/usr/bin/env bash
# Publish preview screenshots to the "aiwazz-screenshots" branch as a gallery.
# The branch holds one commit (force-pushed) so it never bloats the repo:
#   baseline/  first run ever (the "before" look), kept on later runs
#   latest/    this run
#   README.md  gallery GitHub renders in the browser
# Usage: publish-screenshots.sh <shots-dir> <source-sha>
set -euo pipefail

SHOTS="$(cd "$1" && pwd)"
SHA="$2"
BRANCH=aiwazz-screenshots
WORK="$(mktemp -d)"
: "${GITHUB_TOKEN:?GITHUB_TOKEN must be set}" "${GITHUB_REPOSITORY:?}"

git init -q "$WORK"
cd "$WORK"
git symbolic-ref HEAD "refs/heads/$BRANCH"
git remote add origin "https://x-access-token:${GITHUB_TOKEN}@github.com/${GITHUB_REPOSITORY}.git"

if git fetch -q --depth 1 origin "$BRANCH" 2>/dev/null; then
    git checkout -q FETCH_HEAD -- baseline 2>/dev/null || true
fi

if [ ! -d baseline ]; then
    mkdir baseline && cp "$SHOTS"/*.png "$SHOTS"/manifest.json baseline/
    echo "$SHA" > baseline/SOURCE_SHA
fi
rm -rf latest && mkdir latest && cp "$SHOTS"/*.png "$SHOTS"/manifest.json latest/
echo "$SHA" > latest/SOURCE_SHA

{
    echo "# AiWazz Publish screenshots"
    echo
    echo "Latest: commit \`${SHA:0:7}\` on \`aiwazz\` ($(date -u '+%Y-%m-%d %H:%M UTC')). Baseline (before restyle): commit \`$(cut -c1-7 baseline/SOURCE_SHA)\`."
    echo
    echo "Each page: desktop 1440 px (light, dark), then mobile 390 px (light, dark). Baseline images are in [baseline/](baseline/)."
    echo
    for page in $(for f in latest/*.png; do basename "$f"; done | sed -E 's/-(light|dark)-(desktop|mobile)\.png$//' | sort -u); do
        echo "## ${page#*-}"
        echo
        echo "| Light | Dark |"
        echo "|---|---|"
        echo "| <img src=\"latest/${page}-light-desktop.png\" width=\"480\"> | <img src=\"latest/${page}-dark-desktop.png\" width=\"480\"> |"
        echo "| <img src=\"latest/${page}-light-mobile.png\" width=\"200\"> | <img src=\"latest/${page}-dark-mobile.png\" width=\"200\"> |"
        echo
    done
} > README.md

git add -A
git -c user.name="aiwazz-preview[bot]" -c user.email="41898282+github-actions[bot]@users.noreply.github.com" \
    commit -q -m "Screenshots for ${SHA:0:7}"
git push -q -f origin "HEAD:refs/heads/$BRANCH"
echo "Published to branch $BRANCH"
