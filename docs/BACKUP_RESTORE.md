# Database backup and restore

## Automated backups

The scheduler runs nightly:

```bash
php artisan hotel:backup-database --keep=14
```

Schedule entry (requires `php artisan schedule:work` or a cron calling `schedule:run`):

- Command: `hotel:backup-database --keep=14`
- Time: 02:15 app timezone
- Output: `storage/app/backups/hotel_<connection>_<timestamp>.sql` (MySQL/MariaDB) or `.sqlite`

Keep the scheduler running in production (Herd / Windows Task Scheduler / cron).

### Windows / Herd (development)

In a terminal for this project:

```bash
php artisan schedule:work
```

Or register a Windows Task Scheduler job that runs every minute:

```bash
php C:\Users\lyaru\Herd\Hotel\artisan schedule:run
```

## Manual backup

```bash
php artisan hotel:backup-database
```

## Restore (MySQL / MariaDB)

1. Put the app in maintenance mode if needed: `php artisan down`
2. Restore the dump:

```bash
mysql -u USER -p DATABASE_NAME < storage/app/backups/hotel_mysql_YYYY-mm-dd_HHMMSS.sql
```

3. Clear caches: `php artisan optimize:clear`
4. `php artisan up`

## Restore (SQLite)

1. Stop the app / queue workers
2. Replace `database/database.sqlite` with the `.sqlite` backup file
3. `php artisan optimize:clear`

## Notes

- Backup files are local to the app server under `storage/app/backups` (gitignored via `storage/app/*`).
- Copy backups off-box regularly (cloud object storage or host snapshots).
- Webhook and login hardening are separate from backups; both are required for production readiness.
