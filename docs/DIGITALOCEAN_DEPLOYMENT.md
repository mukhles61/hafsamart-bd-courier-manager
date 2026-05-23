# DigitalOcean Deployment

Use this checklist to deploy BD Courier Manager on a live DigitalOcean server.

## Server Backup

Back up database and plugin files before every deployment.

```bash
cd /path/to/project
mkdir -p ~/backups
mysqldump -u DB_USER -p DB_NAME > ~/backups/hafsamart-db-$(date +%F-%H%M).sql
tar -czf ~/backups/steadfast-plugin-$(date +%F-%H%M).tar.gz platform/plugins/steadfast
cp .env ~/backups/env-$(date +%F-%H%M)
```

## Deploy Code

Use Git:

```bash
cd /path/to/project
git status
git pull origin main
```

Or upload a plugin zip and extract it to:

```text
platform/plugins/steadfast
```

## Permissions

Confirm Laravel writable paths:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

## Production Environment

Recommended `.env` values:

```env
APP_ENV=production
APP_DEBUG=false
QUEUE_CONNECTION=database
```

`QUEUE_CONNECTION=redis` is also acceptable if Redis is configured.

Do not store real courier API secrets in plugin source files. Use admin settings or `.env`.

## Install Dependencies

Run only when dependencies changed:

```bash
composer install --no-dev --optimize-autoloader
```

## Run Migrations

```bash
php artisan migrate --force
```

## Repair Missing Base Tables

If `php artisan migrate` reports `Nothing to migrate` but Health Check says a required BD Courier Manager table is missing, verify the table and repair the stale migration record manually.

```bash
php artisan tinker
```

```php
Schema::hasTable('steadfasts_configs');

DB::table('migrations')->where('migration', '2024_10_19_122155_steadfast_create_steadfast_table')->delete();

exit
```

```bash
php artisan migrate --path=platform/plugins/steadfast/database/migrations/2024_10_19_122155_steadfast_create_steadfast_table.php --force
php artisan migrate --force

php artisan optimize:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

## Cache Commands

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Queue Worker

Queue worker command:

```bash
php artisan queue:work --sleep=3 --tries=3 --timeout=90
```

Supervisor example:

```ini
[program:hafsamart-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/project/artisan queue:work --sleep=3 --tries=3 --timeout=90
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/path/to/project/storage/logs/worker.log
stopwaitsecs=3600
```

Reload Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart hafsamart-worker:*
sudo supervisorctl status
```

## Scheduler Cron

Add this cron entry for the web user:

```bash
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## Webhook HTTPS URLs

Configure these in courier dashboards:

```text
https://yourdomain.com/courier/webhooks/steadfast
https://yourdomain.com/courier/webhooks/pathao
https://yourdomain.com/courier/webhooks/redx
https://yourdomain.com/courier/webhooks/carrybee
```

Webhook URLs must be public HTTPS URLs. Localhost and non-HTTPS URLs will not work for courier callbacks.

## Live Verification

1. Open Orders Manage.
2. Open Couriers.
3. Confirm only active couriers are visible:

```text
SteadFast
Pathao
RedX
CarryBee
```

4. Test courier connections.
5. Verify CarryBee approved store selection.
6. Run one dry-run before sending a CarryBee parcel:

```bash
php artisan courier --order=ORDER_ID --courier=carrybee --dry-run
```

7. Send one low-risk live test order.
8. Confirm invoice and shipping label show correct courier branding and tracking ID.
