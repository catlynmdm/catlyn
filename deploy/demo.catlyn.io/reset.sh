#!/bin/bash
# Puts demo.catlyn.io back to the snapshot taken right after install (cron: 01:30 UTC = 07:00 IST).
set -euo pipefail
cd /opt/catlyn-demo/app
set -a; . /opt/catlyn-demo-env/.env; set +a
S=/opt/catlyn-demo/snapshot
C="docker compose -p catlyn-demo"

$C stop supervisord nginx
# fresh queues: drop RabbitMQ's volume
$C rm -fs rabbitmq && docker volume rm -f catlyn-demo_catlyn-rabbitmq >/dev/null
$C up -d rabbitmq redis db
$C exec -T redis redis-cli FLUSHALL >/dev/null
# the db container may have just started: wait until MariaDB answers (up to 2 minutes)
for i in $(seq 1 60); do
  $C exec -T db mariadb -uroot -p"$DB_ROOT_PASSWORD" -e "SELECT 1" >/dev/null 2>&1 && break
  [ "$i" = 60 ] && { echo "MariaDB did not start"; $C up -d nginx supervisord; exit 1; }
  sleep 2
done

# database
$C exec -T db mariadb -uroot -p"$DB_ROOT_PASSWORD" -e 'DROP DATABASE IF EXISTS catlyn; CREATE DATABASE catlyn CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci; GRANT ALL ON catlyn.* TO "catlyn"@"%";'
gunzip -c $S/catlyn.sql.gz | $C exec -T db mariadb -uroot -p"$DB_ROOT_PASSWORD" catlyn

# files: everything under var/ and public/var except caches and logs comes back from the snapshot
rm -rf public/var
find var -mindepth 1 -maxdepth 1 ! -name cache ! -name log -exec rm -rf {} +
tar -xzf $S/files.tar.gz
chown -R 1000:1000 public/var var

$C exec -T php php bin/console cache:clear --no-interaction >/dev/null
$C up -d nginx supervisord
echo "$(date -u +%FT%TZ) reset done"
