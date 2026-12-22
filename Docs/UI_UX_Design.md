# HR & Attendance System: Pages

See the design: [Figma Design](https://www.figma.com/design/wyiIVUoTmY8R55fSoChygr/HR-System?node-id=9-2&t=UXjg0oj7N6tUtkKv-1)

Nothing is deleted anywhere: every "delete" is an **Archive**, and archived items can be restored.

---

## 1. How the views are organized

The pages live in folders. Admin and HR share the `admin` folder, so one page is built once and shows different content depending on who opens it. Employees have their own small folder, and department heads and project leads use the same employee pages with extra things shown.

| Folder           | Pages                                                                                                                           | Used by                                                                    |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| `auth`           | `login`, `admin-login`, `forgot-password`, `reset-password`                                                                                             | Public                                                                     |
| `errors`         | `404`                                                                                                                           | Everyone                                                                   |
| `employee`       | `dashboard`, `profile`, `Projects`, `appraisals`                                                                                              | Every employee, including department heads and project leads               |
| `hr`             | `dashboard`                                                                                                                     | HR and HR supervisor                                                       |
| `admin`          | `dashboard`                                                                                                                     | Admin                                                                      |
| `admin` (shared) | `users`, `person-create`, `user-profile`, `attendance`, `departments`, `discipline`, `leave-requests`, `projects`, `project-show`, `salaries`, `appraisals` | Admin, HR, and HR supervisor. The content changes by role (see section 4). |
| `admin`          | `holidays`                                                                                                                       | Admin                                                                      |

Rule: one page per job. The page never copies itself per role. The role decides which rows, buttons, and tabs appear, and the server enforces it too.

---

## 2. Landing & Authentication

| Page                      | Who      | What is in it                                                                                                                                                                                             |
| ------------------------- | -------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Landing**               | Public   | A simple info page: a headline, three short feature points (face attendance, leave, projects), a Login button, and a footer. No sign-up.                                                                  |
| **`auth/login`**          | Public   | Email and password, and a "Forgot password?" link to the forgot page. First-time password changes are handled during sign-in. Shows the live/fake liveness result from the camera, for the evaluation demo. |
| **`auth/forgot-password`**         | Public   | One email field. The answer is always the same, whether the account exists or not.                                                                                                                        |
| **`auth/reset-password`** | Public   | Opened from the email link: new password and confirm password. An expired or used link shows a message and a link back to login.                                                                          |
| **`errors/404`**          | Everyone | Page not found, with a link back to the user's own dashboard (or to login if signed out).                                                                                                                 |

---

## 3. Pages by folder

The public sign-in entry is `/login`. Admin has a separate `/admin/login` page. Role-specific sign-in pages are also available under `/login/`.

### `employee` (Employee)

| Page                | What is in it                                                                                                                                                                                                                                                                                                                             |
| ------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **`emp/dashboard`** | View only: today's result (Present, Late, or On leave, with the time), leave balances, my warnings and strikes, my salary, and my projects with progress.                                                                                                                                                                                 |
| **`emp/profile`**   | My full information. I edit only phone, address, password, and face enrollment (first time: consent, camera capture, and whether it succeeded). Everything else is locked. Tabs: Info, Salary, Warnings and strikes (view only), Leave (with a **Request leave** dialog and Cancel for pending requests), and Attendance (history by day). |
| **`emp/projects`**  | The employee's project list, with a progress bar and an overdue flag on each. Opening one goes to the project details. What appears depends on the person (section 4).                                                                                                                                                                    |

### `hr` and `admin` dashboards

| Page                  | What is in it                                                                                                                                                                       |
| --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **`hr/dashboard`**    | The HR workspace: Present, Late, and Absent today, who is not in yet, pending leave requests, face not enrolled, overdue projects, and quick actions (add employee, issue warning). |
| **`admin/dashboard`** | HR users' stats: active HR users, face not enrolled, and open strikes.                                                                                                              |

### `admin` (shared by Admin and HR)

| Page                      | What is in it                                                                                                                                                                                                                                                                                                                                                                                                                 |
| ------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **`admin/users`**         | The people list. Stats cards, search by name or email, a status filter (Active or Archived), 10 per page, and a Face column (Enrolled or Not enrolled). Each row has Archive or Restore and Reset password. **Add** opens the people creation form in the directory. The `person-create` view also exists in the source tree.                                                                                                                                                                                  |
| **`admin/person-create`** | A form view in the source tree for: name, email, department, job title, hire date, salary, phone, address. On save, the temporary password is shown once. The Admin also picks the role and the supervisor flag.                                                                                                                                                                                                                                |
| **`admin/user-profile`**  | One person's details, opened from the users list, or my own profile for HR and Admin. Tabs: **Info** (with **Reset face enrollment**), **Salary** (current salary, list of changes, and strike penalty amounts as information only), **Warnings and strikes** (issue and revoke), **Leave** (balances, requests, approve or reject), and **Attendance** (history by day, month picker, correct a day with a required reason). |
| **`admin/attendance`**    | Attendance for everyone in scope: a date picker, filters by department and status, a table with come in, get out, breaks, and status, correct a row with a required reason, and a manual record for when face recognition fails.                                                                                                                                                                                              |
| **`admin/department`**    | List with the head, the number of employees, the work rules, and the status. **Add** and **Update** open forms. Archive or Restore.                                                                                                                                                                                                                                                                                           |
| **`admin/discipline`**    | All warnings and strikes: filters by person, type, and active or revoked, **Issue warning** and **Issue strike** forms, and **Revoke** with a required reason.                                                                                                                                                                                                                                                               |
| **`admin/leave-request`** | A **Pending** card on top and a **History** card below. Approve or reject with an optional comment. Filters: name, type, and status.                                                                                                                                                                                                                                                                                          |
| **`admin/projects`**      | All projects with department and status filters, a progress bar, and an overdue flag. Create, edit, and archive.                                                                                                                                                                                                                                                                                                              |
| **`admin/project-show`**  | Tabs: **Tasks** (add, edit, archive, change status), **Members** (add and remove, Lead badge), **Files** (attachments), and **Activity**. Progress and the overdue flag are shown at the top. **Edit project** opens the project form from the projects view. **Archive** is in the "..." menu and asks for confirmation.                                                                                                                            |

### Additional screens and planned views

| Screen | Contents |
| --- | --- |
| `admin/salaries` | Salary overview, department totals, current salaries, and dated change history. |
| `admin/appraisals` | Draft and published reviews, ratings, achievements, improvements, and goals. |
| `employee/appraisals` | Personal published appraisal feedback. |
| `admin/holidays` | Holiday list and management controls. |

The following descriptions include planned views where noted.

| Page            | Who                       | What is in it                                                                                                                                                                                                                                                                    |
| --------------- | ------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Reports** (planned) | HR                        | View only: a date range and a department filter, tiles (on-time rate, late arrivals, absences, leave days), and charts (attendance by week, leave days by type, late and absent by department, projects by status).                                                              |
| **Holidays**    | Admin and HR supervisor   | Active and archived holiday list with add, edit, archive, restore, and active/archive filters. Active holidays are skipped by attendance and leave day calculations. |
| **Door screen** | None (device only)        | A tiny screen that shows only green or red. Runs on the door device with no login.                                                                                                                                                                                               |

There is no check-in page. The camera does it, and the employee sees the result on the dashboard.

---

## 4. Same page, different view by role

### Admin and HR pages

| Page                          | Admin                                                                           | HR                             | HR supervisor                              |
| ----------------------------- | ------------------------------------------------------------------------------- | ------------------------------ | ------------------------------------------ |
| `users`                       | HR users. Can add HR users.                                                     | Employees. Can add employees.  | Employees and HR users. Can add employees. |
| `user-profile`                | Edit HR users and employees (not another Admin). Salary tab. No Attendance tab. | Edit employees only. All tabs. | Edit employees and HR users. All tabs.     |
| `attendance`                  | Not shown                                                                       | All employees and HR users     | All employees and HR users                 |
| `department`                  | Add, update all work rules, archive or restore                                  | List, and change the head only | List, and change the head only             |
| `discipline`                  | Issue and revoke for HR users and employees                                     | Issue and revoke for employees | Issue and revoke for everyone below Admin  |
| `leave-request`               | HR users' requests                                                              | Employees' requests            | Everyone's requests                        |
| `projects` and `project-show` | Not shown                                                                       | Everything on all projects     | Everything on all projects                 |

Nobody decides or issues anything to their own record.

### Employee pages (`emp`)

| What is shown       | Normal employee                                              | Project lead                              | Department head                                                                              |
| ------------------- | ------------------------------------------------------------ | ----------------------------------------- | -------------------------------------------------------------------------------------------- |
| `emp/projects` list | Projects they are a member of                                | Their projects, with a Lead badge         | Their projects, plus every project of their department, with a **New project** button        |
| Project details     | Read the project. Update only their own tasks. Upload files. | Add, edit, archive, and assign all tasks. | Everything the lead can do, plus edit the project, add and remove members, and set the lead. |
| Dashboard           | Their own data                                               | Same                                      | Same, plus the progress of their department's projects                                       |

One person can be both lead and department head, and then sees both sets.

---

## 5. Navigation

Build the **Landing page** first, then the **main layout** with the nav bar and shared parts. Every other page is imported into it.

| Role                 | Nav bar                                                                                                        |
| -------------------- | -------------------------------------------------------------------------------------------------------------- |
| Employee             | Dashboard, Projects, My appraisals, user menu (Profile, Log out)                                                              |
| HR and HR supervisor | Dashboard, People, Attendance, Departments, Holidays (supervisor only), Leave Requests, Discipline, Projects, Appraisals, Salaries (where available), user menu |
| Admin                | Dashboard, People, Departments, Holidays, Salaries, Appraisals, Attendance, Leave Requests, Discipline, user menu      |

---
## 6. Design System

Pages share the variables in `public/css/index.css` and load additional styles for their layouts and features. Colors, font, and spacing are defined as CSS variables on `:root`; feature styles may also use local colors.

### Brand and neutrals

| Variable          | Name       | Hex       |
| ----------------- | ---------- | --------- |
| `--primary`       | Blue       | `#3968AC` |
| `--primary-hover` | Dark Blue  | `#2F5590` |
| `--accent`        | Teal       | `#0F766E` |
| `--accent-hover`  | Dark Teal  | `#115E59` |
| `--bg`            | White      | `#FFFFFF` |
| `--surface`       | Light Grey | `#F4F6FA` |
| `--text`          | Deep Navy  | `#0B1220` |
| `--muted`         | Slate      | `#475569` |
| `--border`        | Light Grey | `#E2E8F0` |

The PresenceHR mark uses the shared blue and teal strokes. Its background is transparent so the page surface shows through, including on admin sign-in.

### Status

| Status                                   | Text      | Background |
| ---------------------------------------- | --------- | ---------- |
| Present / Approved (`--present`)         | `#15803D` | `#DCFCE7`  |
| Late / Pending (`--late`)                | `#B45309` | `#FEF3C7`  |
| Absent / Rejected / Overdue (`--absent`) | `#B91C1C` | `#FEE2E2`  |
| Information (`--info`)                   | `#3968AC` | `#DBEAFE`  |

### Sidebar

| Variable                                 | Hex                   |
| ---------------------------------------- | --------------------- |
| `--sidebar`                              | `#121820`             |
| `--sidebar-hover`                        | `#1C2530`             |
| `--sidebar-text`                         | `#CBD5E1`             |
| `--sidebar-wave` / `--sidebar-wave-fill` | `#267C80` / `#1B3E48` |

Width is `--sidebar-width` (248px) and the top bar height is `--topbar-height` (68px).

### Landing page

| Variable              | Hex       |
| --------------------- | --------- |
| `--landing-wash`      | `#EDF4F6` |
| `--landing-card`      | `#F7FAFA` |
| `--landing-teal-wash` | `#DDF3EE` |
| `--landing-blue-wash` | `#E5EEFC` |

### Type, spacing, and shape

- **Font:** Inter (400, 500, 600, 700), with the system font as a fallback. Base size is 0.875rem.
- **Sizes:** `--text-sm` 0.875rem, `--text-md` 1rem, `--text-lg` 1.25rem, `--text-xl` 1.75rem.
- **Spacing:** 4, 8, 12, 16, 24, 32px (`--space-1` to `--space-6`).
- **Radius:** 8px normal, 16px large. **Shadows:** a light card shadow and a raised one for popups.
- **Accessibility:** a 3px primary focus outline on keyboard focus, and an `.sr-only` class for screen-reader text.

### Cookie banner

A banner fixed at the bottom of the screen, with two buttons: accept (teal) and a ghost button. It explains that the login token is kept in a cookie.
