# Device Maintenance System

A web system for managing, monitoring, maintaining and calibrating the devices in the labs and rooms of the Computer Technology Institute in Homs. Built with Laravel 13, PHP 8.3 and MySQL.

## Features

- **Devices and labs:** a central database of devices (computers, laptops, printers, projectors, network and measurement equipment), their specifications and status (working, faulty, under maintenance, out of service), linked to labs and the management responsible for them. A device's status updates automatically from its open faults.
- **Faults:** report a fault with its type and severity (low to critical), assign it to lab staff and follow it until it is repaired. A summary counter and filters (status, severity, device, type, lab staff) are available on the list.
- **Maintenance and calibration:** preventive, corrective and calibration jobs with statuses scheduled, in progress, completed and cancelled. Periodic jobs can be scheduled for several devices at once, with a category (inspection, cleaning, performance test) and a repeat interval. Completing a periodic job schedules the next one. Calibrations record the result (passed, adjusted, failed), the performing body and cost, with a validity summary (valid, due soon, overdue).
- **Operational lifetime:** every device has an expected lifetime; a dedicated page shows purchase year, used and remaining years and a progress indicator, and flags devices that need replacing.
- **Notifications:** database notifications for every operation (faults, maintenance, comments, accounts, labs and devices), sent to the people concerned along the hierarchy and never to the person who did the action. Daily reminders for due maintenance, calibration and device replacement are sent by `php artisan app:send-reminders`.
- **Comments:** discuss faults and maintenance jobs; the people involved are notified.
- **Dashboard and reports:** overall statistics, recent devices and faults, upcoming and overdue maintenance, and reports on devices, faults, maintenance costs and calibration results, scoped to what the user can see.
- **Roles, hierarchy and data scoping:** system admin, management and lab staff. System admins see everything. A management account sees and manages the labs it is responsible for and the lab staff it creates. A lab staff member sees the devices of the labs assigned to him, the devices he has a fault or maintenance on, and only his own maintenance. Permissions live in `app/Policies`; the full matrix is in `AGENTS.md`.
- **Accounts:** there is no public registration. System admins create management and lab staff accounts from the Users page, and management creates its own lab staff. Each user manages their own profile, password and account from "My account". Accounts can be suspended and users can sign in with their email or username.
- **System settings:** system admins set the institute name, contact email and phone (shown on the login page) and the timezone.
- **Interface:** Blade views using `public/assets/css/style.css` with a branded login page, Arabic (default, RTL) and English (LTR), switched with `GET /locale/{ar|en}`.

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

Demo accounts (password: `password`; the lab staff account belongs to the management account and is assigned to labs):

| Role | Email |
| --- | --- |
| System Admin | `admin@example.com` |
| Management | `supervisor@example.com` |
| Lab Staff | `technician@example.com` |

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

## Views and conventions

The Blade templates are in `resources/views` and share the layouts in `resources/views/layouts`. The list of views and their variables, the permission matrix, data scoping rules and notification recipients are documented in `AGENTS.md`.
