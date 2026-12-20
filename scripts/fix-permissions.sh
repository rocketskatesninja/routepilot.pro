#!/usr/bin/env bash
#
# RoutePilot runs as its own account (routepilot) on the servers: the PHP pool, the
# queue workers, the scheduler, Reverb and SSR. Every other account, the web
# server's included, can read nothing here but uploaded images.
#
#     scripts/fix-permissions.sh
#
# Hands the folders the app writes to back to that account and closes them to
# everyone else. Both deploys end with it. Run it yourself after anything you did
# in this tree as your own user that left files in storage/ or bootstrap/cache
# (a tinker session, a test run, artisan commands).
#
set -euo pipefail
cd "$(dirname "$0")/.."

APP_USER=routepilot
id "$APP_USER" > /dev/null 2>&1 || { echo "No '$APP_USER' account on this machine — nothing to do."; exit 0; }

sudo chown -R "$APP_USER:$APP_USER" storage bootstrap/cache
sudo chmod -R ug+rwX,o-rwx storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} +

# Uploaded images are served by the web server itself (the public/storage link), so
# it has to be able to walk to them and read them. Nothing else here is open to it.
sudo chmod o+x storage storage/app
sudo chmod -R o+rX storage/app/public

# Secrets: yours to edit, the app's to read, nobody else's.
sudo chgrp "$APP_USER" .env
sudo chmod 640 .env
