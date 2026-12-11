# RockBottom

A small collectible shop for odd little treasures. This is the Laravel 12 port of the original PHP app; the old code stays in `legacy/` for reference only and is not served.

## Stack

- Laravel 12 on PHP 8.2+
- Blade views, Eloquent models, session authentication
- MySQL-compatible database (TiDB Cloud Serverless in production)
- Plain CSS and JavaScript in `public/assets`, no build step

## Local setup

```sh
composer install
cp .env.example .env
php artisan key:generate
```

Fill in the `DB_*` values in `.env`. TiDB Cloud Serverless also needs `DB_SSL_CA` pointing at `database/certs/isrgrootx1.pem`.

```sh
php artisan serve
```

The schema and demo data for the current database live in `database/rockbottom.sql`. The app reads the existing tables directly, so no migrations are required for normal use.

## Admin access

Create or update a staff account:

```sh
php artisan rb:create-admin
```

Use the prompt, or pass `--name`, `--email` and `--password` for a non-interactive run. Add `--update` to reset an existing account. The control room is at `/admin/login`.

## How the shop behaves

- Guests get a session cart; signing in merges it into the database cart.
- Quantities are limited by stock and a per item cap, and the storefront can feature at most 10 active products.
- Delivery is PHP 80 and free from PHP 1,500. The only payment method is cash on delivery.
- Orders move Pending to Processing to Shipped to Delivered. Cancelling restocks every item and cancels the payment.

## Deployment

The `Dockerfile` builds `php:8.3-apache` with `public/` as the document root, GD with WebP, and the PHP extensions the app needs. `docker-entrypoint.sh` binds Apache to `$PORT` and caches config, routes and views at boot.

`render.yaml` describes the Render web service and its environment. Set `DB_PASSWORD` in the Render dashboard when the Blueprint asks for it; everything else is defined in the file.

## Legacy code

`legacy/` contains the original PHP, SQL and assets from the pre-Laravel version. It is excluded from the Docker image and only kept so the port can be compared against the source.
