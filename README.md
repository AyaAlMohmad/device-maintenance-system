# Device Maintenance System

A web system for managing, monitoring, maintaining and calibrating the devices in the labs and rooms of the Computer Technology Institute in Homs. Built with Laravel 13, PHP 8.3 and MySQL.

## Features

- **Devices and labs:** a central database of devices, their specifications and their status (working, faulty, under maintenance, out of service), linked to labs and their supervisors. A device's status updates automatically from its open faults.
- **Faults:** report a fault with its type and severity (low to critical), assign it to a technician and follow it until it is repaired.
- **Preventive maintenance and calibration:** schedule maintenance and calibration with dates and repeat intervals. Completing a periodic job schedules the next one automatically. Calibration results (passed, adjusted, failed), cost and notes are recorded.
- **Operational lifetime:** set the expected lifetime of each device; the system calculates its retirement date, remaining life and the share of life already used, and flags devices that need replacing.
- **Reminders:** a scheduled command sends daily notifications for upcoming and overdue maintenance and calibration, and for devices nearing the end of their life.
- **Comments:** lab staff and administrators can discuss faults and maintenance jobs through comments, and the people involved are notified.
- **Dashboard and reports:** overall statistics, plus reports for administrators and supervisors on devices, faults, maintenance costs, calibration results and devices due for replacement.
- **Roles and permissions:** administrator, lab supervisor and maintenance technician. Permissions are defined in `app/Policies`.
- **Languages:** Arabic (default) and English, switched with `GET /locale/{ar|en}`.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# set the database settings in .env, then:
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Demo accounts (password: `password`):

| Role | Email |
| --- | --- |
| Administrator | `admin@example.com` |
| Lab supervisor | `supervisor@example.com` |
| Maintenance technician | `technician@example.com` |

Reset the database with demo data: `php artisan migrate:fresh --seed`.

## Scheduled reminders

`php artisan app:send-reminders` runs every day at 07:00 through the Laravel scheduler. On a server, enable the scheduler with this cron entry:

```
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

## Tests

```bash
php artisan test --compact
vendor/bin/pint --format agent
```

## About the views

The controllers return Blade view names (such as `dashboard`, `devices.index` and `reports.index`). The templates are delivered separately under `resources/views`. The list of views and their variables is in `AGENTS.md`.
