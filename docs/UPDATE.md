# BD Courier Manager Update Guide

Use this process for future BD Courier Manager plugin updates.

## Safe Update Process

1. Back up the database and plugin files:

```bash
mysqldump -u DB_USER -p DB_NAME > ~/backups/hafsamart-db-before-bdcm-update.sql
tar -czf ~/backups/steadfast-plugin-before-update.tar.gz platform/plugins/steadfast
```

2. Put the site in maintenance mode if needed:

```bash
php artisan down
```

3. Pull or upload the new plugin code:

```bash
cd /path/to/project
git pull origin main
```

If deploying by upload, replace the plugin folder at:

```text
platform/plugins/steadfast
```

4. Install Composer dependencies if `composer.json` or `composer.lock` changed:

```bash
composer install --no-dev --optimize-autoloader
```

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

7. Restart queue worker:

```bash
sudo supervisorctl restart hafsamart-worker:*
```

8. Test plugin pages:
   - Orders Manage
   - Couriers
   - SMS Automation
   - SMS Campaigns
   - Tracking Page
   - Health Check
   - Reports
   - Logs
   - Invoice and shipping label print

9. Bring the site back:

```bash
php artisan up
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

## Rollback Plan

1. Restore the previous plugin folder:

```bash
rm -rf platform/plugins/steadfast
tar -xzf ~/backups/steadfast-plugin-before-update.tar.gz -C /path/to/project
```

2. Restore the database only if migrations or data changes caused the issue:

```bash
mysql -u DB_USER -p DB_NAME < ~/backups/hafsamart-db-before-bdcm-update.sql
```

3. Clear and rebuild caches:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

4. Restart the queue worker:

```bash
sudo supervisorctl restart hafsamart-worker:*
```

5. Bring the site back online:

```bash
php artisan up
```
