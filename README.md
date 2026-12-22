# PresenceHR: HR & Attendance System

An HR system with face-recognition attendance, leave requests, warnings and strikes, and project tracking. Built with Laravel and a separate Python face service.

## Features

- **Face attendance:** a camera recognizes people when they arrive. Liveness detection (MiniFASNet) rejects photos, phone screens, and videos.
- **Roles:** Admin, HR, HR supervisor, and Employee, plus department heads and project leads set on the data.
- **Attendance:** Present, Late, Absent, On leave, and Incomplete are calculated by the server. HR can correct a day with a reason.
- **Leave:** medical and normal leave, full day or early, with balances and approval.
- **Warnings and strikes:** 3 warnings make 1 strike (the rule is set per department).
- **Projects and tasks:** several departments per project, members, a lead, progress, an overdue flag, and file attachments.
- **Reports:** view-only statistics with charts for HR.
- **Emails:** forgot password, password reset by Admin or HR, and face enrollment reset.
- **Nothing is deleted:** everything is archived and can be restored.

## Project structure

```
HR System/
├── backend/        Laravel app: web pages (Blade + JS) and the /api
├── face-service/   Python FastAPI service: camera, liveness, recognition
├── docs/           PRD, ERD, Pages, and Tech Design
└── README.md
```

| Folder         | What it is                                                                                                                                                          |
| -------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `backend`      | The Laravel application. It serves the pages (`terviq.*` routes) and the API under `/api`, and it is the only service that uses the MySQL database.                 |
| `face-service` | The Python service. It opens the camera, checks liveness, recognizes faces, and keeps the face embeddings in its own database. Laravel calls it with a service key. |
| `docs`         | Project documents (see below).                                                                                                                                      |

## How it works

```
Browser --- cookie (JWT) ---> Laravel (pages + /api) ---> MySQL
                                  ^           |
                              HTTP request/response + service key
                                  |           v
                             Python FastAPI (YuNet, SFace, MiniFASNet)
                                  |
                             own database: face_embeddings
```

- The browser talks only to Laravel. It never calls the face service.
- Laravel sends face frames to the Python service and receives the matched user id. Laravel applies the match threshold and all the time rules.
- Raw camera images are never stored.

## Tech stack

| Layer             | Technology                                            |
| ----------------- | ----------------------------------------------------- |
| Backend and pages | PHP, Laravel, Blade, JavaScript                       |
| Auth              | JWT (tymon/jwt-auth) in cookies, with CSRF on refresh |
| Database          | MySQL (UUID primary keys)                             |
| Face service      | Python, FastAPI, OpenCV (YuNet and SFace), MiniFASNet |
| Email             | Laravel Mail (SMTP)                                   |
| Local setup       | XAMPP on Windows                                      |

## Requirements

- PHP 8.2 or newer and Composer
- MySQL (XAMPP is fine)
- Python 3.10 or newer
- A webcam for the face service
- Git

## Setup

### 1. Clone

```bash
git clone <your-repo-url> "HR System"
cd "HR System"
```

### 2. Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Create an empty MySQL database, then edit `backend/.env`:

```env
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hr_system
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=

# Face service connection (use the names from your .env.example)
FACE_SERVICE_URL=http://127.0.0.1:8001
FACE_SERVICE_KEY=change-me
```

Then run:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

The app is at http://127.0.0.1:8000. Project and task attachments are stored through `storage:link`.

Start the scheduler in another terminal. It creates each department's daily attendance rows at 03:00 in that department's timezone. Active holidays and non-working days are skipped:

```bash
php artisan schedule:work
```

### 3. Face service (Python)

```bash
cd face-service
python -m venv .venv
.venv\Scripts\activate          # Windows
# source .venv/bin/activate     # Linux or macOS
pip install -r requirements.txt
```

Create `face-service/.env`:

```env
SERVICE_KEY=change-me            # must match FACE_SERVICE_KEY in the backend
LARAVEL_URL=http://127.0.0.1:8000
```

Start it:

```bash
uvicorn main:app --port 8001
```

Face service endpoints (called by Laravel only):

| Method | Endpoint            | Purpose                                                                 |
| ------ | ------------------- | ----------------------------------------------------------------------- |
| POST   | `/enroll`           | Enroll a user synchronously and return the result to Laravel             |
| DELETE | `/enroll/{user_id}` | Remove a user's embedding                                               |
| POST   | `/recognize`        | Liveness check, then match a face                                       |
| GET    | `/health`           | Service is up                                                           |

Keep this port private. Only Laravel should be able to reach it.

## First login

The seeder creates the Admin account (see `backend/database/seeders`). The Admin creates HR users, and HR creates employees. Every new account gets a temporary password and must change it on first login.

## Roles at a glance

| Role            | Main abilities                                                 |
| --------------- | -------------------------------------------------------------- |
| Admin           | Manages HR users, departments, and company settings            |
| HR              | Manages employees, attendance, leave, discipline, and projects |
| HR supervisor   | Same as HR, plus HR users and HR leave and discipline          |
| Employee        | Own data, leave requests, and assigned projects                |
| Department head | Employee who sees and creates projects for their department    |
| Project lead    | Employee who manages the tasks of one project                  |

Admin and HR share the `admin/*` pages. The content changes by role.

## Main pages

| URL                                                        | Page                            |
| ---------------------------------------------------------- | ------------------------------- |
| `/`                                                        | Landing                         |
| `/login`, `/forgot-password`, `/reset-password`            | Authentication                  |
| `/hr/dashboard`, `/admin/dashboard`, `/employee/dashboard` | Dashboards                      |
| `/employee/profile`, `/employee/projects`                  | Employee pages                  |
| `/admin/users`, `/admin/attendance`, `/admin/departments`  | People, attendance, departments |
| `/admin/discipline`, `/admin/leave-requests`               | Warnings, strikes, and leave    |
| `/admin/holidays`                                          | Company holidays (Admin only)   |
| `/admin/projects`, `/admin/projects/{id}`                  | Projects                        |

Run `php artisan route:list` to see every web and API route.

## Documentation

| File                  | What it covers                               |
| --------------------- | -------------------------------------------- |
| `docs/PRD.md`         | Product requirements, roles, and permissions |
| `docs/ERD.md`         | Database tables                              |
| `docs/PAGES.md`       | Pages, roles, and design system              |
| `docs/TECH_DESIGN.md` | Architecture, flows, and API endpoints       |

## Testing

```bash
cd backend
php artisan test
```

Before launch, test the liveness check by hand with a printed photo, a phone screen, and a replayed video. None of them should record attendance.

## Troubleshooting

| Problem                        | Check                                                                                                                                 |
| ------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------- |
| Face enrollment fails | The face service is running, the service keys match in both `.env` files, and its model files and face database are available. |
| Camera does not open           | Another app is using the webcam, or the face service is running on a machine without one.                                             |
| Emails do not arrive           | The `MAIL_*` values in `backend/.env`. Try the log mailer while developing.                                                           |
| Cannot log in                  | The user may be archived, or the cookie is blocked by the browser.                                                                    |
| Attachments do not load        | Run `php artisan storage:link`.                                                                                                       |

## Security notes

- Face data is biometric. It stays in the face service database and is never returned by the API.
- Role checks run on the server for every action, not only in the pages.
- Never commit `.env` files, keys, or face data.
