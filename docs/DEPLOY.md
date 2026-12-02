# Deploying FunAsia.net

How to put FunAsia on a production server and keep it running. Written for whoever sets up hosting (Laravel Cloud, or a VPS managed with Laravel Forge).

## 1. Server

| Need | Version / notes |
|---|---|
| PHP | 8.4 with `pdo_mysql`, `intl`, `gd`, `exif`, `zip`, `bcmath`, OPcache on |
| Database | MariaDB 10.4+ (10.11 LTS recommended) or MySQL 8. Spatial functions (`ST_Distance_Sphere`, `POINT`) are required, so no SQLite or Postgres |
| Node | 22, only to build assets during deploy |
| DuckDB CLI | Free, for the monthly Overture directory import. Install the `duckdb` binary and set `DUCKDB_BINARY` if it is not on the PATH. The import reads Overture's public cloud files, so allow outbound HTTPS and a few GB of transfer a month |
| Web server | Nginx (Forge default) pointing at `public/` |
| HTTPS | Required. Put Cloudflare in front for DNS, WAF and bot protection |

The app trusts proxy headers (`trustProxies('*')` in `bootstrap/app.php`), which is right behind Cloudflare or a load balancer. **Firewall the server so only the proxy can reach ports 80/443**, or client IPs (used for rate limits) can be spoofed.

## 2. Environment

Copy `.env.example` to `.env` and set at least:

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://funasia.net`, `APP_KEY` (`php artisan key:generate`)
- `DB_*` for the production database
- `MAIL_MAILER` plus the provider's keys (Postmark, Resend or SES). Account emails, ad decisions and alert digests depend on it
- `QUEUE_CONNECTION=database` (or `redis`)
- `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` (see section 5). Leave empty and payments show "coming soon"
- `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_FROM_NUMBER` for phone verification
- `LEGAL_*`, `PRIVACY_*`, `DMCA_*`: shown on the legal pages; confirm before launch
- `OVERPASS_ENDPOINTS`: your own Overpass server for directory imports (public servers are rate-limited)

## 3. Deploy script

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize          # config, routes, views, events
php artisan filament:optimize
php artisan queue:restart
```

## 4. Always-on processes

- **Scheduler:** cron `* * * * * php /path/artisan schedule:run`. It runs:
  - `news:fetch` every 15 min, `hub:warm` every 30 min, `podcasts:fetch` hourly
  - `alerts:send` daily 14:00 UTC (9 am Eastern), `sellers:check-volume` daily 03:30 UTC
  - `guides:advisories` every 6 hours (US and Canadian travel advice; the Canadian server can take a minute)
  - monthly: `festivals:islamic-dates` (1st), `geo:import-airports` (2nd), `businesses:import-overture` (3rd, can run for an hour or more)
- **Queue worker:** `php artisan queue:work --tries=3 --max-time=3600` as a Forge daemon / Cloud worker. Emails (ad decisions, chat notices, alerts) are queued.

## 5. Stripe

1. In the Stripe dashboard, add a webhook endpoint `https://funasia.net/stripe/webhook` with events `checkout.session.completed`, `invoice.paid`, `customer.subscription.deleted`.
2. Put its signing secret in `STRIPE_WEBHOOK_SECRET` and the secret key in `STRIPE_SECRET`.
3. Set up Stripe Tax (US states, Canadian GST/HST) and then `STRIPE_AUTOMATIC_TAX=true`.
4. Test with Stripe's test keys and `stripe trigger checkout.session.completed` before switching to live keys.

## 6. First run (once)

```bash
php artisan db:seed --force                # roles, geography, categories, festivals
php artisan geo:import-cities              # 20,000+ US and Canadian towns (GeoNames)
php artisan businesses:import-osm          # directory places near each hub (slow; resumable)
php artisan businesses:import-overture     # more community businesses from Overture Maps (needs DuckDB; long)
php artisan geo:import-airports && php artisan guides:advisories && php artisan festivals:islamic-dates
php artisan news:fetch && php artisan podcasts:fetch && php artisan hub:warm
php artisan funasia:grant-role you@example.com admin
```

## 7. Monitoring and backups

- Uptime check on `https://funasia.net/up` (returns 200 when the app boots).
- Error tracking: Laravel Nightwatch, or Sentry (`composer require sentry/sentry-laravel`, set `SENTRY_LARAVEL_DSN`).
- Daily database backups kept 30 days (the privacy policy promises backups are overwritten within 30 days), plus the `storage/app/public` photos.
- Submit `https://funasia.net/sitemap.xml` in Google Search Console and Bing Webmaster Tools.

## 8. Before opening to the public

- [ ] A lawyer has reviewed `app/Modules/Legal/content/*.md` (terms, privacy, guidelines, copyright)
- [ ] DMCA agent registered with the US Copyright Office; `DMCA_AGENT` / `DMCA_ADDRESS` set
- [ ] Privacy officer named (`PRIVACY_OFFICER`, required by Quebec Law 25)
- [ ] French interface complete before serving Quebec (`php artisan lang:missing fr`)
- [ ] Moderators assigned (`funasia:grant-role … moderator`) and a review rota across time zones
- [ ] Festival dates confirmed in /admin → Festivals
- [ ] Stripe live keys and webhook tested; prices in `config/funasia.php` final
