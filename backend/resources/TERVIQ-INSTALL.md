# TERVIQ full Laravel application

This bundle combines the supplied Laravel 12 backend with the updated TERVIQ
public site, authentication screens, Admin and HR workspace, employee
workspace, performance and salary pages, styles, scripts, and web/API routes.
It is a complete source project, not only a frontend drop-in.

## Setup

1. Extract the project and enter its root directory.
2. Copy `.env.example` to `.env`. The uploaded `.env` was deliberately excluded.
3. Configure the database and mail transport in `.env`. Password reset codes
   are sent by email and expire after five minutes.
4. For SQLite, make sure `database/database.sqlite` exists (an empty file is
   included). Install dependencies and create fresh application/JWT secrets:

   ```sh
   composer install
   php artisan key:generate
   php artisan jwt:secret
   ```

5. Review the migrations and back up any existing database before applying them:

   ```sh
   php artisan migrate
   ```

   For a new local installation, `php artisan db:seed` adds the included sample
   organization. Do not run `migrate:fresh` against a database with records you
   need to keep.

6. Start the Laravel server:

   ```sh
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   The frontend assets are served from `public/`; there is no separate Vite
   build step.

Run the backend tests with `composer test` or `vendor/bin/phpunit`. Inspect API
routes with `php artisan route:list --path=api`.

## Included pages

| URL | Page |
| --- | --- |
| `/` | Updated public landing page |
| `/landing-original` | Preserved original landing page |
| `/login` | Sign in |
| `/forgot-password` | Request a reset code |
| `/reset-password` | Enter the code and choose a password |
| `/admin/dashboard` | Admin dashboard |
| `/admin/dashboard-original` | Preserved original Admin dashboard |
| `/hr/dashboard` | HR dashboard |
| `/employee/dashboard` | Employee attendance, department, leave, salary, and appraisals |
| `/employee/appraisals` | Published employee performance reviews |
| `/admin/users` and `/admin/users/{id}` | Employee directory and profile |
| `/admin/departments` | Department list, settings, and searchable head selector |
| `/admin/attendance` | Attendance records and corrections |
| `/admin/leave-requests` | Leave request decisions |
| `/admin/appraisals` | Create and publish employee performance reviews |
| `/admin/salaries` | Salary records and change history (Admin and HR supervisors) |
| `/admin/holidays` | Company holidays (Admin and HR supervisors) |
| `/admin/discipline` | Warnings and strikes |

The `/admin/users/create` URL opens the employee creation dialog. Unknown web
URLs return the branded 404 page.

## Role behavior

- Admins open the Admin dashboard and can manage all supported records.
- HR users open the HR dashboard. HR supervisor access is assigned by Admins.
- Employees open their personal workspace and can view their salary and
  appraisals published by HR.
- Department heads keep their normal account role and can manage department
  settings for departments whose `head_id` points to their account.
- Assigning a department head accepts any active account and does not change
  that person's own `department_id`.
- Web views are page shells, not an authorization boundary. API middleware and
  controller policies enforce role and department scope.

## Authentication and first login

User creation sets `must_change_password`. The login flow reads
`GET /api/auth/nme`; the identity response contains the role, department-head
scope, and password-change flag. While the flag is set, the JWT middleware
allows identity lookup and logout but blocks other protected API requests. The
first-login screen requests a six-character code from
`POST /api/auth/forgot-password`, then submits `{email, code, password}` to
`POST /api/auth/reset-password`. A successful reset changes the password,
clears `must_change_password`, and consumes the code.

## API routes included

- Appraisal routes support listing, drafting, publishing, and employee review history.
- Salary routes support current salary lists, dated salary changes, and change history.
- Holiday routes support listing, editing, archiving, and restoring company dates.
- Department edits use `PUT /api/departments/{department}`.
- Identity includes `must_change_password`, `is_supervisor`,
  `is_head_of_department`, and `headed_department_ids`.
- Project/task screens and API operations are removed. Historical database
  migrations remain so existing installations can keep their stored records.

## Data and operational notes

- `.env`, `vendor/`, runtime logs, compiled view caches, and generated cache
  files are not included. Create your own `.env` and install dependencies.
- Working-day values use three-letter lowercase day names (`mon`, `tue`, etc.),
  matching leave calculations.
- Records are archived rather than permanently deleted.
- Salary changes are recorded with effective date and reason; payroll,
  payslips, and deductions are not included.
- Individual profile leave-history filtering and editing of warning/strike
  records are not included because the supplied API does not provide those
  operations. Warning/strike create and revoke actions remain available where
  permitted.
- Automatic face scanning depends on the external recognition service and is
  not part of the browser interface. The provider callback route is protected
  by the backend signature middleware.
