#!/bin/bash
# Saves the demo's current state as the one reset.sh restores every morning. Run it after an
# install or upgrade, once the demo looks the way visitors should find it.
set -euo pipefail
cd /opt/catlyn-demo/app
set -a; . /opt/catlyn-demo-env/.env; set +a
S=/opt/catlyn-demo/snapshot
mkdir -p $S && chmod 700 $S
docker compose -p catlyn-demo exec -T db mariadb-dump -uroot -p"$DB_ROOT_PASSWORD" --single-transaction --routines --triggers catlyn | gzip > $S/catlyn.sql.gz
tar -czf $S/files.tar.gz --exclude=var/cache --exclude=var/log public/var var
chmod 600 $S/*
ls -lh $S
