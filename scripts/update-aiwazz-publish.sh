#!/bin/bash
# AiWazz Publish: update the server to a new image, with automatic rollback.
# Usage (from the Mac):
#   ssh root@104.237.6.214 'bash -s ghcr.io/radhamadhavmeapi/trypost@sha256:<digest>' < scripts/update-aiwazz-publish.sh
# What it does: backs up compose/.env/overrides, stops only the app container
# (pgsql/redis keep running), swaps the image (old one removed first: the disk
# is small), starts it, checks it, and rolls back at once if any check fails.
# Stops if free disk would fall under 2 GB. Prints no secret.
set -uo pipefail
umask 077
NEW="$1"
T=/opt/aiwazz-video/trypost
B=/root/backups/$(date +%Y-%m-%d-%H%M)-update
mkdir -p "$B" && chmod 700 "$B"
cp -a "$T/compose.yaml" "$T/.env" "$T/overrides" "$T/secrets" "$B/"
OLD_REF=$(docker inspect trypost --format "{{.Config.Image}}")
echo "$OLD_REF" > "$B/ROLLBACK_IMAGE.txt"
MIN_FREE_KB=$((2 * 1024 * 1024))

free_kb() { df --output=avail -k / | tail -1 | tr -d ' '; }
say() { echo "[deploy $(date +%H:%M:%S)] $*"; }

rollback() {
    say "ROLLBACK: $*"
    docker logs --tail 300 trypost > "$B/failed-$(date +%H%M%S).log" 2>&1 || true
    cd "$T"
    docker compose stop app >/dev/null 2>&1; docker compose rm -f app >/dev/null 2>&1
    cp "$B/compose.yaml" "$T/compose.yaml"; cp "$B/.env" "$T/.env"
    cp -a "$B/overrides/." "$T/overrides/"; cp -a "$B/secrets/." "$T/secrets/"
    if ! docker image inspect "$OLD_REF" >/dev/null 2>&1; then
        docker rmi "$NEW" >/dev/null 2>&1
        say "free before old pull: $(( $(free_kb) / 1024 )) MB"
        docker pull -q "$OLD_REF" || { say "old image pull FAILED"; exit 2; }
    fi
    docker compose up -d app
    say "rolled back to the old image; free: $(( $(free_kb) / 1024 )) MB"
    exit 1
}

wait_healthy() {
    for _ in $(seq 1 60); do
        s=$(docker inspect -f '{{.State.Health.Status}}' trypost 2>/dev/null || echo missing)
        [ "$s" = healthy ] && return 0
        [ "$s" = missing ] && return 1
        sleep 5
    done
    return 1
}

say "free at start: $(( $(free_kb) / 1024 )) MB"

# 3) Point compose at the new image.
sed -i -E "s#^(\s*image:\s*)ghcr.io/[^ ]+#\1$NEW#" "$T/compose.yaml"
grep -q "image: $NEW" "$T/compose.yaml" || rollback "compose image not updated"

# 4) Swap images (brief downtime of publish.aiwazz.in only).
cd "$T"
say "stopping the TryPost app container (pgsql and redis keep running)"
docker compose stop app && docker compose rm -f app >/dev/null
docker rmi "$OLD_REF" >/dev/null 2>&1 || rollback "could not remove the old image"
say "free after removing old image: $(( $(free_kb) / 1024 )) MB"
docker pull -q "$NEW" >/dev/null || rollback "pull failed"
FREE=$(free_kb)
say "free after pull: $(( FREE / 1024 )) MB"
[ "$FREE" -ge "$MIN_FREE_KB" ] || rollback "free space under 2 GB after pull"

docker compose up -d app || rollback "compose up failed"
wait_healthy || rollback "container not healthy within 5 minutes"
say "container healthy"

# 5) Checks inside and outside.
docker exec trypost pgrep -fa 'artisan (reverb|horizon|schedule)' | awk '{print "  running:", $3, $4}'
for _ in $(seq 1 15); do docker exec trypost pgrep -f 'artisan reverb:start' >/dev/null && break; sleep 2; done
docker exec trypost pgrep -f 'artisan reverb:start' >/dev/null && echo '  reverb process running' || rollback 'reverb process not running'
code() { curl -s -o /dev/null -w "%{http_code}" --max-time 20 "$1"; }
FAIL=0
for u in https://publish.aiwazz.in/login https://publish.aiwazz.in/legal/privacy https://publish.aiwazz.in/legal/terms https://publish.aiwazz.in/legal/data-deletion; do
    c=$(code "$u"); echo "  $u $c"; [ "$c" = 200 ] || FAIL=1
done
for p in privacy terms data-deletion; do
    body=$(curl -s --max-time 20 "https://publish.aiwazz.in/legal/$p")
    echo "$body" | grep -q "publish.aiwazz.in" && ! echo "$body" | sed 's/<[^>]*>//g' | grep -q localhost \
        && echo "  legal/$p shows publish.aiwazz.in, no localhost" || { echo "  legal/$p address check FAILED"; FAIL=1; }
done
echo "$(curl -s --max-time 20 https://publish.aiwazz.in/legal/privacy)" | grep -q "<h1>Privacy Policy</h1>" && echo "  privacy heading present" || FAIL=1
c=$(curl -s -o /dev/null -w "%{http_code} %{redirect_url}" --max-time 20 https://publish.aiwazz.in/); echo "  / -> $c"
# Browsers open WebSockets over HTTP/1.1 (the site also speaks HTTP/2, where an
# Upgrade request is invalid), and Reverb may need a few seconds after "healthy".
for _ in $(seq 1 15); do
    c=$(curl --http1.1 -s -o /dev/null -w "%{http_code}" --max-time 5 -H "Upgrade: websocket" -H "Connection: Upgrade" -H "Sec-WebSocket-Version: 13" -H "Sec-WebSocket-Key: dGhlIHNhbXBsZSBub25jZQ==" "https://publish.aiwazz.in/app/$(grep -m1 "^REVERB_APP_KEY=" "$T/.env" | cut -d= -f2- | tr -d '"')?protocol=7&client=js&version=8.4.0")
    [ "$c" = 101 ] && break
    sleep 2
done
echo "  reverb websocket handshake: $c"
[ "$c" = 101 ] || { echo "  reverb handshake not 101"; FAIL=1; }
c=$(code https://aiwazz.in); echo "  aiwazz.in $c"; [ "$c" = 200 ] || FAIL=1
c=$(code https://login.aiwazz.in); echo "  login.aiwazz.in $c"; [ "$c" = 200 ] || FAIL=1
c=$(code http://127.0.0.1:8100/api/health); echo "  voice 127.0.0.1:8100/api/health $c"; [ "$c" = 200 ] || FAIL=1
[ "$FAIL" = 0 ] || rollback "post-deploy checks failed"

docker image inspect "$NEW" --format '  new image digest: {{index .RepoDigests 0}}'
say "free at end: $(( $(free_kb) / 1024 )) MB"
free -m | sed -n 2p | awk '{print "  RAM available: " $7 " MB"}'
docker stats --no-stream --format '  {{.Name}} {{.MemUsage}}'
say "DONE"
