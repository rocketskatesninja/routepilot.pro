#!/usr/bin/env bash
#
# RoutePilot staging deploy (serv, https://routepilot.local).
#
#     scripts/deploy-staging.sh           put this working tree on staging, as it is (committed or not)
#     scripts/deploy-staging.sh --reset   after a push: drop staging's copies and pull main from GitHub
#
# Staging gets changes before GitHub does, so the tree is copied over rather than
# pulled. The frontend is built ON serv: Vite bakes serv's .env (VITE_REVERB_HOST)
# into the build. Production is deploy.sh on punch.
#
set -euo pipefail
cd "$(dirname "$0")/.."

HOST=serv
DIR=/var/www/routepilot.pro

if [[ "${1:-}" == "--reset" ]]; then
    echo "▶ Back to GitHub main…"
    # -e: a root-owned ACME folder that git can't remove (and must not).
    ssh "$HOST" "cd $DIR && git checkout -- . && git clean -fdq -e public/.well-known && git pull --ff-only"
else
    echo "▶ Copying the working tree…"
    # Contents only (-c), never owners, groups or folder modes: storage/ and bootstrap/cache
    # belong to the app's own account there (routepilot), and -a would hand them this machine's.
    git ls-files -co --exclude-standard -z | rsync -lcE --no-implied-dirs --from0 --files-from=- --ignore-missing-args ./ "$HOST:$DIR/"
    # Files this tree removed since main.
    git diff --name-only --diff-filter=D -z origin/main | ssh "$HOST" "cd $DIR && xargs -0 -r rm -f --"
fi

ssh "$HOST" "cd $DIR && bash -s" <<'REMOTE'
set -euo pipefail
echo "▶ Dependencies…"
composer install --no-interaction --quiet   # with dev packages: the tests run here
npm install --no-audit --no-fund --silent

echo "▶ Building frontend…"
npm run build > /tmp/routepilot-build.log 2>&1 || { tail -30 /tmp/routepilot-build.log; exit 1; }

echo "▶ Migrations + clearing caches…"
php artisan migrate --force
php artisan optimize:clear > /dev/null     # never cached here: the test suite would read the cache

echo "▶ Handing storage back to the app's account…"
scripts/fix-permissions.sh

echo "▶ Reloading PHP-FPM + restarting SSR/worker/Reverb…"
sudo systemctl reload php8.5-fpm
sudo systemctl restart routepilot-ssr routepilot-worker routepilot-reverb

echo "✅ Staging @ $(git rev-parse --short HEAD)$(git status --short | grep -q . && echo ' + uncommitted changes') — $(date '+%Y-%m-%d %H:%M:%S')"
REMOTE
