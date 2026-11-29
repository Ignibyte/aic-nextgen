# Running an app

An AIC app runs two ways, from the same `bootstrap/serve.php`:

- **Under PHP 8.5**, through `public/index.php`: php-fpm behind nginx, or FrankenPHP. This is the
  runtime to put in production today.
- **Compiled with elephc** into one prefork HTTP server ([native.md](native.md)). It answers as PHP
  does on every step gate:23 runs, but the compiler is young, and its fork carries fixes upstream
  has not taken yet. Treat it as experimental: run it beside PHP, compare, and keep PHP as the
  production path until you trust it with your traffic.

Both serve the committed `build/` output, so a deploy needs no build step and no dev packages:
`composer install --no-dev` is enough. Run `composer run build` (a dev command) before you commit
a change, never on the server.

## What every deploy sets

| Variable | What it is |
|---|---|
| `AIC_APP_SECRET` | The app secret, 32 bytes or more ([security.md](security.md)). The app does not boot without it. |
| `PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER`, `PGPASSWORD` | The Postgres 17 database, as `config/database.php` reads them. |
| `AIC_MAIL_HOST`, `AIC_MAIL_PORT`, `AIC_MAIL_FROM` | Where notifications go out by SMTP. |

Then, once per release and on a schedule:

- `bin/aic migrate` applies the migrations.
- `bin/aic schedule:run` every minute (a systemd timer or cron) queues the schedules due.
- `bin/aic queue:work`, under a service that restarts it, runs the queued jobs.
- Each interpreted worker installs from its own folder, `composer install --no-dev` in
  `workers/<name>/`, and `php workers/<name>/bin/aic.php queue:work`, under a service that restarts
  it, runs its queue ([workers.md](workers.md#deploying)).

## Open streams and workers

Every open event stream holds one PHP worker until its connection ends: a compiled child (`--workers`
times `--handler-concurrency`; AIC serves 2 of 8) or a php-fpm child (`pm.max_children`). A broadcast
stream (#314) bounds that: each connection lasts `AppConfig::$broadcast->holdSeconds`, then the client
reconnects with its last id and misses nothing, and at most `streams` are open across the site; one more
is told to come back after `refusedRetryMs`. Set `streams` below one compiled worker's
`--handler-concurrency`, not below the total: connections do not spread evenly between workers, and a
page that lands on a worker whose children all hold streams waits until one ends. Measured on AIC's own
compiled site (2 workers of 8, the cap out of the way): 14 open streams left `/health` answering in
16 ms; at 15 the page waited past 10 seconds. The default cap is 7. Under php-fpm keep it below
`pm.max_children`. A site that needs more open streams than that wants the socket server,
`bin/aic socket:serve` (#32), which holds connections without workers.

Stored files live under `var/storage/` ([modules.md](modules.md#assets) covers the public build
assets). Keep `var/storage/` on a volume that survives a release.

## The socket server

A module's Socket (#32) is served by `bin/aic socket:serve`, never by the site's workers. Run it under
a service that restarts it, beside the site, with the site's environment, and send the socket paths'
upgrades to it from the proxy. It listens on `AppConfig::$sockets`, `127.0.0.1:8091` by default.
Under nginx:

```nginx
location /ws/ {
    proxy_pass http://127.0.0.1:8091;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $http_host;
    proxy_read_timeout 1h;
}
```

The `Host` header must reach the server as the browser sent it: an upgrade opens only when its
`Origin` names that host. Under Caddy, `handle /ws/* { reverse_proxy 127.0.0.1:8091 }` goes before
the site's `php_server` (`deploy/frankenphp/Caddyfile`). DDEV runs the server as a
`web_extra_daemons` entry, with `.ddev/nginx/socket.conf` in front.

The compiled socket server is `bootstrap/socket.php` over the site's class bundle
([native.md](native.md#compiled-socket-server)). gate:23 builds it at `.native-site/socket/main`;
it takes the same arguments (`--host=`, `--port=`, `--seconds=`) and environment. It is as young as
the compiled site, so keep `bin/aic socket:serve` in production until you trust it.

A socket server on its own host or port, not behind the site's proxy, needs two settings in
`AppConfig::$sockets` (#32): `url`, the `ws(s)://host[:port]` a page connects to, which the HTML
policy then names in `connect-src`, and `origins`, the site origins (`https://example.com`) whose
pages it admits besides its own host. AIC's fixture reads them from `AIC_SOCKET_URL` and
`AIC_SOCKET_ORIGINS` (comma-separated) in `config/app.php`.

## FrankenPHP

FrankenPHP runs AIC in classic mode with no change to the app: each request runs `public/index.php`
with fresh PHP state, as under php-fpm. Worker mode is not supported. AIC's fixture app ships the
two files, under `deploy/frankenphp/`:

```caddyfile
{
	frankenphp
}

{$SERVER_NAME:localhost} {
	root * /app/public
	encode zstd br gzip
	php_server
}
```

```dockerfile
FROM dunglas/frankenphp:php8.5

RUN install-php-extensions pdo_pgsql zip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json ./
COPY framework framework
COPY gates gates
COPY scaffold scaffold
COPY workflow workflow
RUN composer install --no-dev --no-scripts --no-interaction --optimize-autoloader

COPY bin/aic bin/aic
COPY bootstrap bootstrap
COPY build build
COPY config config
COPY modules modules
COPY public public
COPY themes themes
RUN composer dump-autoload --no-dev --optimize --no-scripts

COPY deploy/frankenphp/Caddyfile /etc/frankenphp/Caddyfile
```

An app that requires `ignibyte/aic-*` from Packagist or a VCS repository copies its own root instead of
the four package folders. Build from a clean checkout, so no local `vendor/` or cache goes in:

```bash
docker build -f deploy/frankenphp/Dockerfile -t my-app .
docker run -d --name my-app -p 80:80 -p 443:443 \
  -e SERVER_NAME=example.com -e AIC_APP_SECRET=... -e PGHOST=... -e PGPASSWORD=... my-app
docker exec my-app bin/aic migrate
```

`SERVER_NAME` is a domain, for automatic HTTPS, or a bare port such as `:8080` behind another
proxy. AIC serves `/assets/` itself, with the cache headers [modules.md](modules.md#assets)
describes; the Caddyfile needs no rule for them.

## php-fpm

Point the web server's document root at `public/` and send every request that is not a file to
`public/index.php`. DDEV's nginx-fpm setup in `.ddev/` is the reference: it is how the gates run the
app under PHP.
