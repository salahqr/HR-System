# Tech Design

## HR & Attendance System (PresenceHR)

Version 3. Updated for the current working copy. The ERD describes 14 business tables.

---

# Part A: Tech Decisions

## A1. Tech Stack

| Layer            | Technology                                                                                                                          |
| ---------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| Frontend         | Laravel Blade pages with JavaScript that calls the API (page routes named `terviq.*`)                                               |
| Backend API      | PHP, Laravel, JWT (tymon/jwt-auth), token kept in cookies                                                                           |
| Database         | MySQL, UUID primary keys                                                                                                            |
| Face recognition | Python, FastAPI, OpenCV (YuNet to detect, SFace to recognize), MiniFASNet for liveness, as a separate service with its own database |
| Scheduler        | Laravel Scheduler (hourly trigger; attendance rows are created at 03:00 in each department's timezone)                              |
| Email            | Laravel Mail with SMTP, used for three emails: forgot password, password reset by Admin or HR, face enrollment reset                |
| File storage     | Laravel local storage (`storage/{path}`) for project and task attachments                                                           |
| Local setup      | XAMPP (Apache and MySQL) for Laravel, and the Python service run separately                                                         |

## A2. Architecture

- The browser talks only to Laravel: web pages for the screens, and `/api` for data. Login is a JWT in a cookie.
- Laravel is the only service that reads and writes the main database.
- The Python service has its own database with one table: `face_embeddings` (user id and embedding as JSON). It holds no attendance data.
- Laravel and the Python service call each other with a shared service key. The browser never calls the Python service.

```
Browser ---- cookie (JWT) ----> Laravel (web pages + /api) ----> MySQL
                                   ^           |
                                   |           | HTTP request/response, service key
                                   |           v
                              Python FastAPI (camera, MiniFASNet, YuNet, SFace)
                                   |
                              own database: face_embeddings
```

## A3. Why a separate Python service

The face models run in Python, not in PHP. Keeping them in their own small service lets Laravel stay the only owner of the business rules (time, status, leave, discipline) and the main database.

## A4. Face service endpoints (Python, called by Laravel)

| Method | Endpoint            | Purpose                                                                                                                                                                                                                                                                    |
| ------ | ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| POST   | `/enroll`           | Receives five captured frames, runs face and liveness checks, stores the embedding, and synchronously returns the result to Laravel. |
| DELETE | `/enroll/{user_id}` | Removes that user's embedding (face reset or archive).                                                                                                                                                                                                                     |
| POST   | `/recognize`        | Recognition of a face: liveness first, then the match. It returns the matched user id and the score, or no match.                                                                                                                                                          |
| GET    | `/health`           | Tells Laravel the service is up. Used to decide the manual attendance fallback.                                                                                                                                                                                            |

- Every call needs the shared secret in the service key header. The Python port is not public.
- Laravel calls the Python recognition endpoint and receives the matched user id. Laravel applies the face match threshold and all the time rules.
- A frame that fails liveness is never matched and records nothing.

## A5. Flows

**Recognition (attendance)**
1. The Python service sees a face and runs MiniFASNet liveness. If it is fake, it stops.
2. If it is live, Python compares the face with stored embeddings and returns the matched user id and score to Laravel.
3. Laravel checks the service key and the match threshold, then updates the person's attendance row for their local date:
   - No row: create it with `come_in` and `last_scan_at`.
   - Row with an empty `get_out`: fill `get_out`.
   - Row with a filled `get_out` (back from a break): add the time away to `break_minutes` and clear `get_out`.
4. Laravel sets the status (Present or Late), using the department's start time, grace period, and timezone.
5. The image is never stored.

**Enrollment**
1. The user gives consent. Admin or HR can start it for someone, or the user starts it on their profile.
2. Laravel sends the five captured frames to `POST /enroll` and waits for the result.
3. Python checks face quality and liveness, stores the embedding, and returns success.
4. Laravel sets `face_enrolled_at` after receiving success.
5. If it fails, the user sees the failure and can try again.

**Reset**
1. Admin or HR calls `POST /api/users/{user}/face-profile/reset`.
2. Laravel clears `face_enrolled_at`, calls `DELETE /enroll/{user_id}` on Python, and emails the user.

## A6. Auth and security

- **Login:** JWT stored in cookies. `POST /api/auth/refresh` renews it and is protected with CSRF. Logout invalidates the token.
- **First login:** a user with `must_change_password` can only call `/api/auth/first-login-password` until they change it.
- **Middleware order:** authenticated (active, not archived), then role check, then policy check.
- **Password reset:** `forgot-password` always gives the same answer. The email link goes to the `reset-password` page. Admin or HR can also send a reset email for a user.
- **Record rule:** checked in Policies, never only in the UI.
  - HR acts on employees only. The HR supervisor also acts on HR users. The Admin acts on HR users and employees, never on another Admin.
  - Nobody decides or issues anything to their own record.
- **API Resources:** never return a User model directly. `password` is always hidden, `salary` is shown only to those who may see it, and face embeddings never leave the Python service.
- **Service key:** Laravel authenticates every Python service call with the shared key.
- **Secrets in `.env`:** the JWT secret and the service key.
- **Time:** timestamps are stored in UTC and shown in the department's timezone.

## A7. Running the system

| Part                    | How it runs                                       |
| ----------------------- | ------------------------------------------------- |
| Laravel (pages and API) | XAMPP, `php artisan serve`, or Apache             |
| MySQL                   | XAMPP                                             |
| Scheduler               | `php artisan schedule:work`                       |
| Face service            | `uvicorn` on an internal port, started separately |

Docker Compose is optional later. If used, the Python service must have no public port.

## A8. Minimum tests

- Attendance status: Present, Late, Absent, On leave, Incomplete, breaks, and no check-out.
- Warning and strike counting, including revoking.
- Permission checks that must return 403 (HR on an HR user, anyone on themselves, Admin on another Admin).
- Leave: overlap, balance, and used days updated on approval.
- Liveness: a written test plan with a printed photo, a phone screen, and a replayed video.

---

# Part B: Laravel API Endpoints

All endpoints are under `/api`. Everything requires login except the ones marked Public. Nothing is deleted: "delete" is archive or revoke, except removing a file attachment or a project member.

**Who column:** A = Admin, HR = HR (and HR supervisor), E = any signed-in user on their own record, DH = Department head, PL = Project lead, M = Project member, Scoped = HR on employees, supervisor HR also on HR users, the Admin on HR users and employees, never on yourself.

## 1. Auth

| Method | Endpoint                             | Who    | Purpose                                          |
| ------ | ------------------------------------ | ------ | ------------------------------------------------ |
| POST   | `/auth/login`                        | Public | Login (sets the cookie)                          |
| POST   | `/auth/logout`                       | All    | Logout                                           |
| POST   | `/auth/refresh`                      | All    | Renew the token (CSRF protected)                 |
| GET    | `/auth/me`                           | All    | Current user                                     |
| POST   | `/auth/first-login-password`         | All    | Set a new password on first login                |
| POST   | `/auth/forgot-password`              | Public | Send a reset link. Always gives the same answer. |
| POST   | `/auth/reset-password`               | Public | Set a new password with the emailed token        |
| POST   | `/users/{user}/password-reset-email` | Scoped | Reset a user's password and email them           |

## 2. Users

| Method | Endpoint             | Who       | Purpose                                                    |
| ------ | -------------------- | --------- | ---------------------------------------------------------- |
| GET    | `/user/users`        | A, HR     | List, filtered by role scope                               |
| POST   | `/user/users`        | Scoped    | Create a person (a temporary password is returned once)    |
| GET    | `/user/users/{id}`   | Scoped, E | Person details                                             |
| PUT    | `/user/users/{user}` | Scoped, E | Edit a person. Personal fields only when editing yourself. |

## 3. Departments

| Method | Endpoint                    | Who                            | Purpose        |
| ------ | --------------------------- | ------------------------------ | -------------- |
| GET    | `/departments`              | A, HR                          | List           |
| POST   | `/departments`              | A                              | Create         |
| GET    | `/departments/my`           | E                              | My department  |
| GET    | `/departments/{department}` | A, HR                          | One department |
| PUT    | `/departments/{department}` | A (all fields), HR (head only) | Update         |

## 4. Face

| Method | Endpoint                           | Who            | Purpose                                            |
| ------ | ---------------------------------- | -------------- | -------------------------------------------------- |
| POST   | `/users/{user}/face-profile`       | E, Scoped      | Start enrollment (calls the Python service)        |
| POST   | `/users/{user}/face-profile/reset` | A, HR          | Reset enrollment and email the user                |
| POST   | `/webhooks/faceRecognition`        | Legacy         | Retained for older service versions; current service returns enrollment and recognition results synchronously |

## 5. Attendance

The status is calculated by the server, never sent by the app.

| Method | Endpoint                   | Who                | Purpose                                                                                                     |
| ------ | -------------------------- | ------------------ | ----------------------------------------------------------------------------------------------------------- |
| GET    | `/attendance`              | HR                 | Attendance for everyone in scope (date, department, status filters)                                         |
| GET    | `/attendance/me/today`     | E                  | My result today                                                                                             |
| GET    | `/users/{user}/attendance` | Scoped, E          | One person's attendance by day                                                                              |
| POST   | `/attendance/recognize`    | Python service     | Record a recognized user                                                                                    |
| POST   | `/attendance/scan-public`  | Door / public scan | Public scan entry (see questions)                                                                           |
| PUT    | `/attendance/{attendance}` | Scoped             | Correct a day, with a required reason. The status is recalculated and `verification_method` becomes manual. |

## 6. Leave

| Method | Endpoint                                        | Who       | Purpose                                                                         |
| ------ | ----------------------------------------------- | --------- | ------------------------------------------------------------------------------- |
| GET    | `/leave-requests`                               | Scoped    | Requests (filters: name, type, status)                                          |
| POST   | `/leave-requests`                               | E         | Request leave (the server calculates the amount and checks overlap and balance) |
| GET    | `/leave-requests/{id}`                          | Scoped, E | One request                                                                     |
| PUT    | `/leave-requests/{id}`                          | E         | Edit my request while pending                                                   |
| PUT    | `/leave-requests/{id}/cancel`                   | E         | Cancel my request while pending                                                 |
| PUT    | `/leave-requests/{id}/decision`                 | Scoped    | Approve or reject, with an optional comment. Updates the used days on approval. |
| GET    | `/leave-requests/users/{userId}/leave-requests` | Scoped, E | One person's requests                                                           |

## 7. Warnings and strikes

| Method | Endpoint                     | Who    | Purpose                                                                                                             |
| ------ | ---------------------------- | ------ | ------------------------------------------------------------------------------------------------------------------- |
| GET    | `/warnings`                  | Scoped | Warnings (filters by person and active or revoked)                                                                  |
| POST   | `/warnings`                  | Scoped | Issue a warning. When active unlinked warnings reach the department's number, a strike is created in a transaction. |
| GET    | `/warnings/my`               | E      | My warnings                                                                                                         |
| PATCH  | `/warnings/{warning}/revoke` | Scoped | Revoke, with a required reason                                                                                      |
| GET    | `/strikes`                   | Scoped | Strikes                                                                                                             |
| POST   | `/strikes`                   | Scoped | Issue a strike by hand                                                                                              |
| GET    | `/strikes/my`                | E      | My strikes                                                                                                          |
| PATCH  | `/strikes/{strike}/revoke`   | Scoped | Revoke, with a required reason                                                                                      |

## 8. Projects

| Method | Endpoint                             | Who           | Purpose                                                       |
| ------ | ------------------------------------ | ------------- | ------------------------------------------------------------- |
| GET    | `/projects`                          | HR, DH        | Projects the user may see (department and status filters)     |
| GET    | `/projects/my`                       | E             | My projects                                                   |
| POST   | `/projects`                          | HR, DH        | Create (name, description, departments, lead, dates, status)  |
| GET    | `/projects/{project}`                | HR, DH, PL, M | Details with progress and the overdue flag                    |
| PUT    | `/projects/{project}`                | HR, DH        | Edit                                                          |
| PATCH  | `/projects/{project}/status`         | HR, DH, PL    | Change status (completing with open tasks needs confirmation) |
| PATCH  | `/projects/{project}/archive`        | HR, DH        | Archive                                                       |
| PATCH  | `/projects/{project}/restore`        | HR, DH        | Restore                                                       |
| POST   | `/projects/{project}/members`        | HR, DH        | Add a member                                                  |
| DELETE | `/projects/{project}/members/{user}` | HR, DH        | Remove a member                                               |

A department head can only manage projects of their own department.

## 9. Tasks

| Method | Endpoint                    | Who                  | Purpose                                          |
| ------ | --------------------------- | -------------------- | ------------------------------------------------ |
| GET    | `/projects/{project}/tasks` | HR, DH, PL, M        | List tasks                                       |
| POST   | `/projects/{project}/tasks` | HR, DH, PL           | Create (the assignee must be a member)           |
| GET    | `/tasks/my`                 | E                    | My tasks                                         |
| PUT    | `/tasks/{task}`             | HR, DH, PL           | Edit (title, assignee, due date)                 |
| PATCH  | `/tasks/{task}/status`      | HR, DH, PL, assignee | Change status (a member only on their own tasks) |
| PATCH  | `/tasks/{task}/archive`     | HR, DH, PL           | Archive                                          |

## 10. Attachments

The same four actions exist for projects and for tasks.

| Method | Endpoint                                                | Who           | Purpose                    |
| ------ | ------------------------------------------------------- | ------------- | -------------------------- |
| POST   | `/projects/{project}/attachments`                       | M, HR, DH     | Upload a file to a project |
| GET    | `/projects/{project}/attachments/{attachment}/download` | M, HR, DH     | Download                   |
| GET    | `/projects/{project}/attachments/{attachment}/preview`  | M, HR, DH     | Preview                    |
| DELETE | `/projects/{project}/attachments/{attachment}`          | See questions | Remove                     |
| POST   | `/tasks/{task}/attachments`                             | M, HR, DH     | Upload a file to a task    |
| GET    | `/tasks/{task}/attachments/{attachment}/download`       | M, HR, DH     | Download                   |
| GET    | `/tasks/{task}/attachments/{attachment}/preview`        | M, HR, DH     | Preview                    |
| DELETE | `/tasks/{task}/attachments/{attachment}`                | See questions | Remove                     |

## 11. Dashboards and reports

| Method | Endpoint                 | Who | Purpose                                           |
| ------ | ------------------------ | --- | ------------------------------------------------- |
| GET    | `/admin/dashboard`       | A   | HR users' stats                                   |
| GET    | `/employee/dashboard`    | E   | My dashboard data                                 |
| GET    | `/employee/access`       | E   | What the employee may see (lead, department head) |
| GET    | `/hr/reports/hr-summary` | HR  | HR dashboard and report numbers                   |

## 12. System

| Method | Endpoint   | Who    | Purpose       |
| ------ | ---------- | ------ | ------------- |
| GET    | `/healthz` | Public | Laravel is up |

## 13. Salary and appraisal records

| Method | Endpoint | Purpose |
| --- | --- | --- |
| GET | `/salaries` | Current salary overview |
| GET | `/users/{user}/salary-history` | Salary change history |
| POST | `/users/{user}/salary-changes` | Record an effective-dated salary change |
| GET | `/appraisals` | Review list |
| GET | `/appraisals/my` | Personal reviews |
| POST | `/appraisals` | Create a review |
| PUT | `/appraisals/{appraisal}` | Update a review |

## 14. Feature status

Holiday management is available through authenticated `/api/holidays` endpoints; Admins and HR supervisors can write records, which are archived rather than deleted. A dedicated Reports page and a broader company Settings page are not listed in the current web routes. Project activity and restore behavior should be documented alongside their implementation as it evolves.

---

# Part C: Web Pages (Blade routes)

| URL                     | Route name                          | Page                 |
| ----------------------- | ----------------------------------- | -------------------- |
| `/`                     | `terviq.home`                       | Landing              |
| `/landing-original`     | `terviq.landing.original`           | Original landing     |
| `/login`                | `terviq.login`                      | Standard login       |
| `/admin/login`          | `terviq.admin.login`                 | Admin login          |
| `/login/hr`             | `terviq.login.hr`                    | HR login             |
| `/login/employee`       | `terviq.login.employee`              | Employee login       |
| `/login/admin`          | `terviq.login.admin`                 | Role-specific login  |
| `/forgot-password`      | `terviq.password.request`           | Forgot password      |
| `/reset-password`       | `terviq.password.reset`             | Reset password       |
| `/hr/dashboard`         | `terviq.hr.dashboard`               | HR dashboard         |
| `/admin/dashboard`      | `terviq.admin.dashboard`            | Admin dashboard      |
| `/employee/dashboard`   | `terviq.employee.dashboard`         | Employee dashboard   |
| `/employee/profile`     | `terviq.employee.profile`           | Employee profile     |
| `/employee/projects`    | `terviq.employee.projects`          | Employee projects    |
| `/employee/appraisals`  | `terviq.employee.appraisals`        | My appraisals        |
| `/admin/users`          | `terviq.admin.users.index`          | People list          |
| `/admin/users/create`   | `terviq.admin.users.create`         | Create a person      |
| `/admin/users/{id}`     | `terviq.admin.users.show`           | Person details       |
| `/admin/attendance`     | `terviq.admin.attendance.index`     | Attendance           |
| `/admin/departments`    | `terviq.admin.departments.index`    | Departments          |
| `/admin/holidays`       | `terviq.admin.holidays.index`       | Holidays             |
| `/admin/salaries`       | `terviq.admin.salaries.index`       | Salary management    |
| `/admin/appraisals`     | `terviq.admin.appraisals.index`     | Performance reviews  |
| `/admin/discipline`     | `terviq.admin.discipline.index`     | Warnings and strikes |
| `/admin/leave-requests` | `terviq.admin.leave-requests.index` | Leave requests       |
| `/admin/projects`       | `terviq.admin.projects.index`       | Projects             |
| `/admin/projects/{id}`  | `terviq.admin.projects.show`        | Project details      |
| any other URL           | `terviq.not-found`                  | 404                  |

The `admin/*` page paths are shared where appropriate by Admin and HR (see the UI design document). A dedicated Reports or Settings page route is not listed in the current web routes. The `/admin/users/create` route redirects to the people directory with the create form selected.
