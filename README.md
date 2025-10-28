# SSL Certificate Expiry Reminder (PHP)

This project provides a lightweight PHP-based reminder service that monitors SSL certificate expiry dates for configured domains and generates reminders 30, 14, 7, and 3 days before expiry.

## Features

- Uses PHP OpenSSL functions to discover remote certificate expiry dates.
- Persists reminder events in a SQLite database, preventing duplicate notifications for the same certificate and threshold.
- Sends reminder emails and writes a log entry for each notification attempt.
- Simple notification centre (`public/index.php`) to review reminder status in the browser.

## Getting started

1. **Clone the repository** and ensure PHP 8.0+ with the OpenSSL and PDO_SQLITE extensions is available.
2. **Create the configuration file** by copying the sample and editing it to match your domains and recipients:

   ```bash
   cp config/config.sample.php config/config.php
   ```

   Update the `domains` array with the domains you want to monitor and the email recipients who should receive reminders.

3. **Run the certificate check** (typically scheduled via cron):

   ```bash
   php bin/check_certificates.php
   ```

   A reminder record will be created when a certificate is within 30, 14, 7, or 3 days of expiry. When reminders are generated, emails are dispatched using PHP's built-in `mail()` function and a log entry is written to `data/notifications.log`.

4. **Review reminders** by serving the `public` directory with any web server (for example, using PHP's built-in server during development):

   ```bash
   php -S 0.0.0.0:8000 -t public
   ```

   Then open `http://localhost:8000` in your browser.

## Configuration reference

`config/config.php` should return an array with the keys shown below:

```php
return [
    'database' => [
        'path' => __DIR__ . '/../data/reminders.sqlite',
    ],
    'notification' => [
        'from_email' => 'no-reply@yourdomain.com',
        'log_file' => __DIR__ . '/../data/notifications.log',
    ],
    'domains' => [
        [
            'name' => 'Example Production',
            'host' => 'example.com',
            'port' => 443,
            'emails' => ['admin@example.com'],
        ],
    ],
];
```

- `name` is optional and used only for display purposes.
- `emails` should contain one or more recipient addresses for reminder emails.
- `from_email` is used as the sender when sending notifications via `mail()`.

## Scheduling

Add a cron entry to run the check script daily (or more frequently if needed):

```
0 9 * * * /usr/bin/php /path/to/project/bin/check_certificates.php >/tmp/ssl-reminder.log 2>&1
```

## Notification centre

The HTML dashboard at `/public/index.php` lists every reminder in the database with timestamps and statuses. It supports filtering by status via the `status` query parameter (`pending`, `sent`, `partial`, `failed`).

## Data storage

Reminder records are stored in a SQLite database at `data/reminders.sqlite`. The file is ignored by git and will be created automatically the first time the reminder script runs.

## Mail delivery

Notifications are sent via PHP's `mail()` function. Ensure the host environment is configured with an MTA (for example, `sendmail` or `postfix`). If delivery fails, the reminder keeps a `failed` or `partial` status along with the failure note. A log of attempted deliveries is appended to `data/notifications.log`.
