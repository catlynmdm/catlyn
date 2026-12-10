# demo.catlyn.io

The public demo: the `catlyn/demo` package from Packagist, run with its own `docker-compose.yaml`
on the shared VPS `vezo-vps` (169.58.227.85) behind Coolify's Traefik. It goes back to a clean
state every day at 07:00 IST.

| Piece    | Where                                                                                   |
| -------- | --------------------------------------------------------------------------------------- |
| DNS      | A record `demo.catlyn.io` → `169.58.227.85` (Hostinger)                                 |
| Project  | `/opt/catlyn-demo/app`, compose project `catlyn-demo`, plus `docker-compose.override.yaml` from here |
| Secrets  | `/opt/catlyn-demo-env/.env` (mode 600): `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `ADMIN_PASSWORD`, `APP_SECRET` |
| Routing  | Traefik labels on nginx; `/` redirects to `/app/`; Let's Encrypt certificate            |
| Reset    | `/etc/cron.d/catlyn-demo-reset`: `reset.sh` at 01:30 UTC, log in `/var/log/catlyn-demo-reset.log` |
| Snapshot | `/opt/catlyn-demo/snapshot` (database dump and `var/`, `public/var`), made by `snapshot.sh` |

Visitors sign in at <https://demo.catlyn.io/app> as `demouser` / `enterpriseadmin` (product
manager's role, not an admin). The login page shows them with a one-click
*Sign in as demo user* button, and the classic admin's sign-in page (`/admin/login`) has the same
account filled in, both through `app/config/packages/demo_login.yaml`. The team users from the demo README (password
`Catlyn-Demo-2026!`) work too. The admin UI's `admin` user has the password in the secrets file:
`ssh vezo-vps 'grep ADMIN /opt/catlyn-demo-env/.env'`.

## Commands on the server

Every compose command needs the secrets in the environment:

```sh
cd /opt/catlyn-demo/app && set -a && . /opt/catlyn-demo-env/.env && set +a
docker compose -p catlyn-demo ps
```

## Upgrade to a new release

```sh
docker compose -p catlyn-demo exec -T php composer update --no-interaction
docker compose -p catlyn-demo exec -T php bin/console cache:clear
/opt/catlyn-demo/snapshot.sh        # the new state becomes the one reset.sh restores
```

## Install from scratch

```sh
mkdir -p /opt/catlyn-demo/app /opt/catlyn-demo-env && chmod 700 /opt/catlyn-demo-env
# write /opt/catlyn-demo-env/.env with the four values above (openssl rand -hex 16 each)
chown 1000:1000 /opt/catlyn-demo/app
docker run --rm -u 1000:1000 -v /opt/catlyn-demo/app:/w -w /w catlynmdm/php:8.5 \
    composer create-project catlyn/demo .
# copy docker-compose.override.yaml into app/, reset.sh and snapshot.sh into /opt/catlyn-demo/
cd /opt/catlyn-demo/app && set -a && . /opt/catlyn-demo-env/.env && set +a
docker compose -p catlyn-demo up -d && sleep 40
docker compose -p catlyn-demo exec -T php vendor/bin/catlyn-install --no-interaction
printf 'APP_ENV=prod\nAPP_DEBUG=0\nAPP_SECRET=%s\nSYMFONY_TRUSTED_PROXIES=private_ranges\n' "$APP_SECRET" > .env.local
chown 1000:1000 .env.local
printf 'catlyn_workspace:\n    demo_login: { username: demouser, password: enterpriseadmin }\ncatlyn_admin:\n    demo_login: { username: demouser, password: enterpriseadmin }\n' > config/packages/demo_login.yaml
docker compose -p catlyn-demo exec -T php bin/console cache:clear
# then create the user demouser with the product-manager role (admin UI or a short script)
/opt/catlyn-demo/snapshot.sh
echo '30 1 * * * root /opt/catlyn-demo/reset.sh >> /var/log/catlyn-demo-reset.log 2>&1' > /etc/cron.d/catlyn-demo-reset
```
