# BD Courier Manager Installation

BD Courier Manager is a Botble/Shofy plugin for Bangladesh courier, tracking, SMS automation, SMS campaigns, reports, and multi-courier management.

The internal plugin folder and route namespace remain `steadfast` for compatibility. The visible plugin name is `BD Courier Manager`.

## Requirements

- Botble CMS / Shofy with Ecommerce enabled.
- PHP `^8.3` or `^8.4`, matching the current project requirement.
- MySQL or MariaDB.
- Composer on the server.
- Laravel queue support, preferably `database` or `redis` in production.
- Cron support for Laravel scheduler.
- HTTPS SSL for public tracking and courier webhooks.
- Writable `storage` and `bootstrap/cache` directories.

## Installation Steps

1. Back up the database and current plugin files.

```bash
mysqldump -u DB_USER -p DB_NAME > ~/backups/hafsamart-db-before-bdcm.sql
tar -czf ~/backups/steadfast-plugin-before-bdcm.tar.gz platform/plugins/steadfast
```

2. Upload or copy the plugin folder to:

```text
platform/plugins/steadfast
```

3. Install Composer dependencies if needed:

```bash
composer install --no-dev --optimize-autoloader
```

4. Enable the plugin from Botble admin if it is not already enabled.

5. Run migrations:

```bash
php artisan migrate --force
```

6. Clear and rebuild caches:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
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

## Setup Steps

1. Open `BD Courier Manager -> Couriers`.
2. Configure only the couriers you will use:
   - SteadFast
   - Pathao
   - RedX
   - CarryBee
3. Save API credentials in the admin settings or `.env`. Do not hardcode credentials in plugin files.
4. For CarryBee, use `Fetch Stores`, select an approved active store, then save settings.
5. Configure SMS Gateway bridge from the plugin SMS settings.
6. Configure public tracking settings and OTP behavior.
7. Configure queue:

```env
QUEUE_CONNECTION=database
```

8. Configure scheduler cron:

```bash
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

9. Configure courier webhook URLs:

```text
https://yourdomain.com/courier/webhooks/steadfast
https://yourdomain.com/courier/webhooks/pathao
https://yourdomain.com/courier/webhooks/redx
https://yourdomain.com/courier/webhooks/carrybee
```

## First Test

1. Test courier connection from the Couriers page.
2. For CarryBee, run a dry-run before sending:

```bash
php artisan courier --order=ORDER_ID --courier=carrybee --dry-run
```

3. Send one sandbox or low-risk test parcel only.
4. Confirm tracking/consignment ID is saved.
5. Confirm invoice and shipping label show the correct courier name, logo/text fallback, and tracking ID.
6. Send one test SMS.
7. Test public tracking OTP.
8. Test internal tracking and logs.
