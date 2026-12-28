# Device Maintenance System

A web system for managing, monitoring, maintaining and calibrating the devices in the labs and rooms of the Computer Technology Institute in Homs. Built with Laravel 13, PHP 8.3 and MySQL.

## Project background

**Purpose.** A unified electronic system for the Computer Technology Institute in Homs that replaces paper records about its lab devices.

**Problems it addresses**

- No central inventory of devices.
- No record kept for each device.
- Slow follow-up of faults.
- Irregular maintenance and calibration.
- No tracking of how long devices have been in service.
- No consolidated reports.

**Goals**

- One register of every device with its lab, department, warranty and history.
- Report faults, inspection needs and replacement needs, and follow them to the end.
- Plan maintenance and calibration and be reminded before they are due.
- Track operational lifetime and warranties.
- Give decision makers reports and readiness figures by department and lab.

## Roles

| Role | What it does |
| --- | --- |
| Lab Staff | Views the devices of the assigned labs, reports faults, inspection and replacement needs, follows their own reports, views the maintenance history and schedules maintenance. |
| Management | Supervises labs, assigns and follows faults and maintenance, and reads the reports. |
| System Admin | Manages users, roles, departments, labs, base data and settings. |

Data is scoped: Management sees only the labs it supervises and Lab Staff only their assigned labs and tasks. Only the System Admin sees the whole institute.

## Features
- **Departments:** labs are grouped into departments, used to filter devices and reports.
- **Devices and labs:** a central database of devices (computers, laptops, printers, projectors, network and measurement equipment), their specifications and status (working, faulty, under maintenance, out of service), linked to labs and the management responsible for them. A device's status updates automatically from its open faults.
- **Faults:** report a breakdown, an inspection need or a replacement need, with the time it occurred, its type and severity (low to critical), assign it to lab staff and follow it until it is repaired. A summary counter and filters (status, severity, device, type, lab staff) are available on the list.
- **Maintenance and calibration:** preventive, corrective and calibration jobs (with replaced spare parts, and corrective jobs linked to the fault they repair), with statuses scheduled, in progress, completed and cancelled. Periodic jobs can be scheduled for several devices at once, with a category (inspection, cleaning, performance test) and a repeat interval. Completing a periodic job schedules the next one. Calibrations record the result (passed, adjusted, failed), the performing body and cost, with a validity summary (valid, due soon, overdue).
- **Operational lifetime and warranty:** every device has an expected lifetime, counted from the day it entered service, and an optional warranty; a dedicated page shows purchase year, used and remaining years and a progress indicator, and flags devices that need replacing.
- **Notifications:** database notifications for every operation (faults, maintenance, comments, accounts, labs and devices), sent to the people concerned along the hierarchy and never to the person who did the action. Daily reminders for due maintenance, calibration, device replacement and expiring warranties are sent by `php artisan app:send-reminders`.
- **Comments:** discuss faults and maintenance jobs; the people involved are notified.
- **Dashboard and reports:** overall statistics, recent devices and faults, upcoming and overdue maintenance, and reports on devices, faults, maintenance costs, calibration results and device readiness by department and lab, scoped to what the user can see.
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

The demo data holds three departments, four labs with 14 devices, and sample faults, maintenance, calibrations, comments and notifications. Demo accounts (password: `password`):

| Role | Email | Name | Labs |
| --- | --- | --- | --- |
| System Admin | `admin@example.com` | مدير النظام | all |
| Management | `supervisor@example.com` | الإدارة | مخبر الشبكات، مخبر البرمجة |
| Management | `management2@example.com` | الإدارة (الصيانة والقياس) | مخبر الصيانة، مخبر القياس والمعايرة |
| Lab Staff | `technician@example.com` | مخبري | مخبر الشبكات، مخبر البرمجة |
| Lab Staff | `technician2@example.com` | مخبري 2 | مخبر الصيانة، مخبر القياس والمعايرة |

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
