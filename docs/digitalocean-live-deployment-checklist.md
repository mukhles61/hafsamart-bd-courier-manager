# DigitalOcean Live Deployment Checklist

Use this checklist when deploying BD Courier Manager changes to the live DigitalOcean server.

## 1. Pre-Deployment Backup

- Confirm the deployment branch and commit hash to be deployed.
- Put the site in maintenance mode if needed:

```bash
php artisan down
```

- Back up the database:

```bash
mysqldump -u DB_USER -p DB_NAME > ~/backups/hafsamart-db-$(date +%F-%H%M).sql
```

- Back up plugin files:

```bash
tar -czf ~/backups/bd-courier-manager-plugin-$(date +%F-%H%M).tar.gz platform/plugins/steadfast
```

- Back up `.env` and uploaded/storage files if the deployment touches configuration or media:

```bash
cp .env ~/backups/env-$(date +%F-%H%M)
tar -czf ~/backups/storage-$(date +%F-%H%M).tar.gz storage public/storage
```

## 2. Pull Latest Plugin Code

- SSH into the DigitalOcean server.
- Go to the project root:

```bash
cd /path/to/hafsamart.com
```

- Check current status:

```bash
git status
git rev-parse --short HEAD
```

- Pull latest code:

```bash
git pull origin main
```

- Confirm the expected commit is deployed:

```bash
git rev-parse --short HEAD
```

## 3. Dependencies

- Install Composer dependencies only if `composer.json` or `composer.lock` changed:

```bash
composer install --no-dev --optimize-autoloader
```

## 4. Database Migrations

- Run migrations:

```bash
php artisan migrate --force
```

- Confirm no migration errors.

## 5. Laravel Cache Commands

Run these from the project root:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 6. Queue Worker Setup

- Confirm the queue connection in `.env`, preferably not `sync` for production:

```env
QUEUE_CONNECTION=database
```

- Ensure queue tables exist:

```bash
php artisan queue:table
php artisan migrate --force
```

- Configure Supervisor for the queue worker:

```ini
[program:hafsamart-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/hafsamart.com/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/path/to/hafsamart.com/storage/logs/worker.log
stopwaitsecs=3600
```

- Reload Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart hafsamart-worker:*
sudo supervisorctl status
```

## 7. Scheduler Cron Setup

- Add the Laravel scheduler cron for the web user:

```bash
* * * * * cd /path/to/hafsamart.com && php artisan schedule:run >> /dev/null 2>&1
```

- Confirm scheduled commands run without errors:

```bash
php artisan schedule:list
```

## 8. Courier Webhook URLs

Configure courier dashboards with the live HTTPS URLs.

- SteadFast:

```text
https://hafsamart.com/courier/webhooks/steadfast
```

- Pathao:

```text
https://hafsamart.com/courier/webhooks/pathao
```

- RedX:

```text
https://hafsamart.com/courier/webhooks/redx
```

- CarryBee:

```text
https://hafsamart.com/courier/webhooks/carrybee
```

Confirm each webhook secret/token in the courier dashboard matches the saved BD Courier Manager settings.

## 9. Post-Deploy Checks

- Open BD Courier Manager Orders Manage.
- Open Courier Settings.
- Confirm visible couriers are:

```text
SteadFast
Pathao
RedX
CarryBee
```

- Confirm eCourier is not visible/selectable.
- Test courier connections where available.
- Confirm CarryBee store selection is valid and approved.
- Confirm invoice and label render correct courier name/logo.

## 10. First Live Order Test

- Use one low-risk live order only.
- Send it to the intended courier.
- Confirm:
  - courier driver saved correctly
  - tracking/consignment ID saved
  - order status is `sent_to_courier` or mapped normalized status
  - order timeline/log is created
  - invoice shows the correct courier
  - label shows the correct courier and barcode/QR tracking ID
  - no duplicate parcel was created

For CarryBee, verify:

```bash
php artisan courier --order=ORDER_ID --courier=carrybee --dry-run
```

Only send the real CarryBee order after dry-run payload validation passes.

## 11. Rollback Plan

- If deployment fails before migrations:

```bash
git checkout PREVIOUS_COMMIT
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo supervisorctl restart hafsamart-worker:*
```

- If migrations ran and caused issues, restore the database backup:

```bash
mysql -u DB_USER -p DB_NAME < ~/backups/hafsamart-db-BACKUP.sql
```

- Restore plugin files if needed:

```bash
tar -xzf ~/backups/bd-courier-manager-plugin-BACKUP.tar.gz -C /path/to/hafsamart.com
```

- Bring the site back online:

```bash
php artisan up
```

- Verify Orders Manage, Courier Settings, invoice, label, queue worker, scheduler, and webhook logs after rollback.
