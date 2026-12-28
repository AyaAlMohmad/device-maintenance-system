<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

# Project notes: device maintenance system

Backend for managing lab devices, their faults and periodic maintenance (Laravel 13, MySQL). The Blade templates are in `resources/views` (layouts `app` and `guest`), styled by `public/assets/css/style.css` with the small `public/assets/js/app.js`; no build step. UI text is in `lang/{ar,en}/ui.php`.

## Commands

- Tests: `php artisan test --compact` (SQLite in memory; missing views resolve to `tests/Fixtures/views/blank.blade.php` through `Tests\Support\FallbackViewFinder`).
- Format: `vendor/bin/pint --format agent` (`--dirty` also works).
- Reset the database with demo data: `php artisan migrate:fresh --seed`. Seeded accounts, all with the password `password`: `admin@example.com` (مدير النظام), `supervisor@example.com` (الإدارة; network and programming labs), `management2@example.com` (الإدارة (الصيانة والقياس); maintenance and measurement labs), `technician@example.com` (مخبري, under `supervisor`) and `technician2@example.com` (مخبري 2, under `management2`). Usernames are the part before the `@`.

## Conventions

- Roles are the `App\Enums\UserRole` enum on `users.role`; permissions live only in `app/Policies`.
- Store and update actions are authorized in their form request's `authorize()`; every other action calls `Gate::authorize()` in the controller.
- Business rules that touch more than one model are in `app/Actions` (`ReportFault`, `UpdateFaultStatus`, `ScheduleMaintenance`, `StartMaintenance`, `CompleteMaintenance`, `SummarizeCalibrations`, `SaveUser`, `SaveLab`, `DeleteAccount`).
- Enums use `App\Enums\HasLabel`: `->label()` for display and `::options()` for select inputs. Labels are in `lang/{ar,en}/enums.php`, flash messages in `lang/{ar,en}/messages.php`.
- The default locale is `ar`; `GET /locale/{ar|en}` (`locale.switch`) stores the choice in the session.
- Flash keys are `success` and `error`.
- There is no public registration: accounts are created on the Users page. Admins create supervisors and technicians (never admins, and they cannot change their own role); supervisors create and manage only their own technicians (`users.manager_id`). Login accepts an email or a username in the `email` field. Suspended users (`users.is_active`) cannot log in and are logged out by `EnsureUserIsActive`.
- Maintenance statuses `scheduled` and `in_progress` are "open" (`MaintenanceStatus::open()`); overdue, upcoming and reminders include both. `maintenances.start` moves scheduled work to in progress.
- `category` is kept only on preventive maintenance and `performed_by` only on calibrations (cleared on save otherwise).
- Settings are key/value rows read with `Setting::values()` (cached; write with `Setting::store()`). Dates and times are stored in the app timezone (UTC); the institute timezone is applied for display only, through `<x-datetime>`.
- `account.*` is self-service for every signed-in user and acts only on `auth()->user()`; role, supervisor and suspension cannot be changed there. The last active admin cannot delete their account. `settings.*` (system settings) is admin-only.
- The guest layout shows a contact block when the `email` or `phone` setting is filled.
- Every change notifies the people concerned (see Notifications below). Only the due date and replacement reminders need the scheduler: `php artisan schedule:work` locally, or a per-minute cron running `php artisan schedule:run`.
- Database notifications store `key` and `params`, translated on display by `App\Notifications\NotificationMessage::render()`.

## Data scoping

- Admins see everything. Supervisors see the labs where `labs.supervisor_id` is theirs, with their devices, faults, maintenances and comments.
- Technicians see only the labs assigned to them (`lab_technician`, limited to labs of their `manager_id`) and those labs' devices, plus any device with a fault or maintenance assigned to them, whatever its status (not its lab, and view only; they can report faults and schedule their own maintenance on it). The device rule is `Device::visibleTo` and its twin `isVisibleTo`.
- Technicians see only the maintenances assigned to them, and the faults assigned to them, reported by them, or unassigned in their labs. A record can be visible without its device or lab being visible.
- `User::accessibleLabIds()` (null = unrestricted) is the source of truth for labs; `Fault` and `Maintenance` keep their rule in the `visibleTo($user)` scope and its per-record twin `isVisibleTo`. Every list, count and select query uses the scope (technician selects: `User::techniciansVisibleTo`), policies' `view` uses `isVisibleTo`, and form requests only accept in-scope ids. Keep new queries scoped, including relation queries.
- Lab assignments are edited from the technician's user form (`SaveUser`) or the lab form (`SaveLab`); both drop pairs where the technician does not belong to the lab's supervisor. Technicians cannot take unassigned maintenance; someone who manages the lab gives it to them.
## Permission matrix

Within the data above (policies are the only place for permissions; requests enforce and views gate on the same abilities):

| | Admin | Supervisor | Technician |
| --- | --- | --- | --- |
| Labs | all | view, edit own (not `supervisor_id`) | view |
| Devices | all | add, edit, delete only without faults/maintenances | view |
| Faults: report / edit | any / any | yes / any pending | yes / own pending report |
| Faults: assign | any technician | own technicians | no |
| Faults: status | all | all | assigned to them, or unassigned in their labs (takes it) |
| Faults: delete | yes | no | no |
| Maintenance: create, edit, start, complete | all, any technician | all, own technicians | create on devices of their labs; the rest only on work assigned to them; always assigned to themselves |
| Maintenance: delete | yes | yes | no |
| Fault types, system settings | manage | no | no |
| Users | all | own technicians | no |
| Reports, lifecycle, dashboard, comments | yes | yes | yes |

## Departments, warranty and fault reports

- Departments group labs (`labs.department_id`); only admins manage them and set a lab's department. Lists of departments follow `Department::visibleTo` (departments of the labs the user may see).
- A device's operational life counts from `in_service_date`, or else `purchase_date` (`Device::lifetimeStartDate()`).
- `faults.report_type` is breakdown, inspection needed or replacement needed. Only breakdowns change the device's status.
- `faults.occurred_at` is typed in the institute's timezone and stored in the application's (`ReadsOccurrenceTime`); it defaults to now.
- `maintenances.fault_id` links corrective maintenance to a fault of the same device; completing it does not resolve the fault.
- `app:send-reminders` also warns admins and the lab's supervisor 30 days before a warranty expires.

## Notifications
Sent immediately (never queued) by `EventNotifier`, `AccountNotifier` and `InventoryNotifier` as `Activity` rows (translation key, params, url). Nobody is told about their own action; suspended users are skipped, except as the owner of a changed account.

| Event | Recipients |
| --- | --- |
| Fault reported | admins, lab supervisor |
| Fault assigned, reassigned, unassigned | new and previous assignee, their supervisors, lab supervisor, admins, reporter |
| Fault status, edit, delete; comments | reporter, assignee, assignee's supervisor, lab supervisor, admins |
| Maintenance scheduled, reassigned, started, edited, cancelled, completed, deleted; comments | technician (new and previous), their supervisors, lab supervisor, admins |
| Account created or changed (status, role, supervisor, labs, password, details) | the user; their supervisor (old and new); admins when a supervisor acts on a technician |
| Account deleted | technician: supervisor and admins; others: admins |
| Lab created, edited, deleted, supervisor or technicians changed | admins, supervisor (old and new), technicians added, removed and assigned |
| Device created, edited, deleted | admins, lab supervisor, technicians assigned to the lab |

The reporter is included only while they can view the fault. Technicians and their supervisors are included even for a lab outside their scope; the link is then not offered. Cast foreign keys to integers: forms post strings and visibility checks compare strictly.

## Views expected by the controllers

| View | Variables |
| --- | --- |
| `auth.login` | none |
| `dashboard` | `stats`, `recentDevices`, `recentFaults`, `upcomingMaintenances`, `overdueMaintenances`, `assignedFaults`, `devicesNearingEndOfLife`, `unreadNotificationsCount` |
| `labs.index` | `labs` (paginator, `devices_count`) |
| `departments.index` | `departments` (paginator, `labs_count`) |
| `departments.create`, `departments.edit` | `department` on edit |
| `labs.create`, `labs.edit` | `supervisors` and `departments` (null unless admin), `technicians` (assignable), and `lab` on edit |
| `labs.show` | `lab`, `technicians` (assigned), `devices` (paginator) |
| `devices.index` | `devices` (paginator), `filters`, `labs`, `departments`, `statuses`, `types` |
| `devices.create`, `devices.edit` | `labs`, `statuses`, `types`, and `device` on edit |
| `devices.show` | `device`, `faults`, `maintenances` |
| `fault-types.index` | `faultTypes` (paginator, `faults_count`) |
| `fault-types.create`, `fault-types.edit` | `faultType` on edit |
| `faults.index` | `faults` (paginator), `filters`, `statuses`, `severities`, `faultTypes`, `reportTypes`, `technicians`, `devices`, `stats` |
| `faults.create` | `devices`, `selectedDeviceId`, `faultTypes`, `severities`, `reportTypes` |
| `faults.show` | `fault` (with `comments.user`), `maintenances` (linked), `statuses`, `technicians` |
| `faults.edit` | `fault`, `faultTypes`, `severities` |
| `maintenances.index` | `maintenances` (paginator), `filters`, `statuses`, `types`, `technicians`, `devices`, `stats`, `calibrationStats` and `calibrationRows` (null unless `type=calibration`), `schedule` (groups; null unless `type=preventive&status=scheduled`) |
| `maintenances.create`, `maintenances.edit` | `devices`, `types`, `categories`, `technicians`, `selectedDeviceId` and `linkedFault` on create, `maintenance` on edit |
| `maintenances.show` | `maintenance` (with `comments.user`) |
| `notifications.index` | `notifications` (paginator) |
| `reports.index` | `filters`, `devicesByStatus`, `faultsBySeverity`, `faultsByType`, `mostFaultyDevices`, `maintenanceCostTotal`, `maintenanceCostByType`, `maintenanceCostByMonth`, `completedMaintenances`, `completedCalibrations`, `calibrationsByResult`, `devicesNearingEndOfLife`, `departments`, `readinessByDepartment`, `readinessByLab`, `openReplacementReports` |
| `lifecycle.index` | `devices` (paginator) |
| `settings.edit` | `settings` |
| `account.edit` | `user` |
| `users.index` | `users` (paginator), `filters`, `roles` |
| `users.create`, `users.edit` | `roles` (those the actor may assign), `managers` (supervisors; null unless admin), `labs` (assignable to a technician), and `user` on edit |

Form field names are the keys of each form request's `rules()` in `app/Http/Requests`. Route names are listed by `php artisan route:list --except-vendor`. These include `expected_lifetime_years` (devices), `type` (maintenances: preventive, corrective or calibration), `device_ids[]` (scheduling several devices at once), `result` (required when completing a calibration) and `cost` (maintenance completion), and `body` (comments).

Reminders for due maintenance, calibration and device replacement are database notifications sent by `php artisan app:send-reminders`, scheduled daily in `routes/console.php`.
