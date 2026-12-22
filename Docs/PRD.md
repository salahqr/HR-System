# Product Requirements Document (PRD)

# PresenceHR: HR & Attendance System (Face-Recognition Attendance and Project Tracking)

Version 3. Updated for the current working copy.

---

## 1. Overview

PresenceHR is a simple HR system with three account roles: **Admin**, **HR**, and **Employee**. HR has one extra level, **HR supervisor**. Two more designations come from the data, not from roles: **department head** and **project lead**.

Everyone, including Admin and HR, is a row in the `users` table. HR users and employees check in by face and are managed like any other record. The Admin adds the HR users.

The system handles:
- Employee records and departments
- Attendance by face recognition, with a liveness check
- Leave requests and balances
- Warnings and strikes
- Project and task tracking, with file attachments
- Salary history and performance appraisals
- Reports (view-only statistics)
- Company settings set by the Admin

### 1.1 Goals
- Replace manual attendance sheets with fast, reliable face attendance.
- Give HR one place to manage people, time, leave, and discipline.
- Give employees clear access to their own data.
- Show what each department is working on and how far along it is.

### 1.2 Non-Goals (v1)
- Payroll, payslips, and salary deductions (removed from the project)
- Recruiting, onboarding, and benefits
- Contract dates and documents, employee manager field, overtime, timesheets
- Multi-company support
- Native mobile apps (the web app must work in mobile browsers)
- Notifications, except the emails listed in 3.1 and 3.4 (password reset and face enrollment reset)
- Arabic/RTL support
- Report exports

---

## 2. Roles and Designations

| Role / designation  | Description                                                                                                                                                                                           |
| ------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Admin**           | Creates and manages HR accounts and sets all company settings. Can edit HR users and employees, but cannot edit another Admin. Does not check in, has no department, and has no salary or leave data. |
| **HR**              | Manages employees, departments (see 3.2), attendance, leave, warnings and strikes, projects, and reports. Is also an employee record: checks in and has leave and a salary.                           |
| **HR supervisor**   | An HR user with `is_supervisor` on. Same as HR, plus can edit HR users and admin records and decide HR leave requests and discipline. Only the Admin can change `role` and `is_supervisor`.           |
| **Employee**        | Any level (intern to CEO). Checks in by face, views own data, requests leave, and works on assigned projects and tasks.                                                                               |
| **Department head** | Not a role. An employee set as `head_id` on a department. Sees and creates projects for that department.                                                                                              |
| **Project lead**    | Not a role. The employee set as `lead_id` on a project. Manages that project's tasks.                                                                                                                 |

---

## 3. Features

### 3.1 Auth
- Admin creates HR accounts. HR creates employee accounts. Accounts get a temporary password and must change it on first login (`must_change_password`).
- Login uses JWT (tymon/jwt-auth). The token is kept in cookies. A refresh endpoint keeps the user logged in, and it is protected with CSRF. Logout invalidates the token.
- **Reset by Admin or HR:** when the Admin or HR resets a user's password, the user gets an email about the reset and must change the password on next login.
- "Forgot your password": the user enters an email and always gets the same answer. If the account exists, an emailed link lets them set a new password.
- These emails and the face enrollment reset email (3.4) are the only emails the system sends.
- Archived users cannot log in.

### 3.2 Departments
- Fields: name, head, work start time, grace period, working days, timezone, warnings per strike, and strike amount.
- The Admin creates and archives departments and sets their work rules. HR can change who the department head is.
- Every HR user and employee belongs to exactly one department. The Admin has none.
- Work start time differs per department.
- Nothing is deleted. Departments are archived.

### 3.3 People and Profiles
- Fields: name, email, department, job title, hire date, salary, phone, address, role, and archived status.
- **Who can edit whom:**
  - Admin: full edit on HR users and employees, but not another Admin.
  - HR: full edit on employees only.
  - HR supervisor: can also edit HR users and admin records.
  - Anyone editing their own account: personal fields only (phone, address, password).
- Archiving a user keeps their history and blocks login. Nothing is permanently deleted.
- One profile page shows the full information. The profile brings together personal information, salary history, warnings and strikes, leave, and attendance where available. Only the allowed fields are editable.
- The employee directory is for HR and Admin. Employees have no access. Admin sees HR users and HR sees employees, scoped by role.
- Each employee sees their own salary on their dashboard and profile.

### 3.4 Face Enrollment and Face Service
- Face recognition runs in a separate Python service (OpenCV YuNet to detect, SFace to recognize). It has its own database with one table: user id and face embedding. Raw images are not stored.
- Only Laravel talks to the Python service. Laravel is the only one that reads and writes the main database.
- **Enroll:** Laravel sends the captured frames to the Python service and waits for liveness checks and embedding storage to finish. On success, Python returns `enrolled`; Laravel then sets `face_enrolled_at`. Errors are returned before Laravel changes the account status.
- **Recognize:** Laravel sends browser-captured frames to the Python service, receives a match result, and applies the match threshold and all attendance time rules.
- Enrollment requires a quality check: single face, adequate lighting, face not too small. The user gives consent before enrollment.
- **Liveness (anti-spoofing):** the Python service runs a MiniFASNet liveness check on every camera frame before a face is recognized. A printed photo, a phone screen, or a replayed video is rejected as not live, and no attendance is recorded. Liveness runs at enrollment too, so a fake face can never be enrolled.
- Liveness is shown at login for the evaluation demo. The camera view shows the live/fake result, so it is clear the check works.
- **Reset enrollment:** when the Admin or HR resets a user's face enrollment, Laravel clears `face_enrolled_at`, tells the Python service to remove that user's embedding, and sends the user an email about the reset. The user must enroll again.

### 3.5 Attendance
- A camera recognizes people when they arrive. There is no check-in page or button.
- One attendance row per person per working day: come in, get out, break minutes, last scan time, status, and verification method.
- Breaks are calculated from camera out and in scans, or entered by HR.
- **Status** is calculated by Laravel and stored: **Present** (on time, within start time plus grace period), **Late** (after that), **Absent** (no check-in and no approved leave by end of day), **On leave** (approved leave), **Incomplete** (checked in but no check-out).
- Non-working days and active company holidays are never marked Absent, and face scans on holidays are ignored.
- The employee sees the result on their dashboard and in their attendance history.
- HR can correct any row, with a reason. The row is then marked as manual, and the editor is recorded.
- Fallback: if face recognition fails or is down, HR can record attendance manually.
- Attendance rows are never deleted.
- Anti-spoofing: MiniFASNet liveness detection runs before recognition (see 3.4). A photo or phone screen must not pass. This is tested with a printed photo, a phone screen, and a video before launch.

### 3.6 Leave Requests
- Leave type: **medical** or **normal**. Leave kind: **full day** (a date range) or **early** (one day with a leave time).
- Each employee has a yearly allowance per type. Approved and pending requests reserve balance for the calendar year of their start date; cancelled and rejected requests do not count. Requests cannot cross calendar years. Early leave is charged by the fraction of an eight-hour workday remaining after the requested departure time.
- Employee requests leave with dates and an optional note. They can cancel while it is pending.
- Statuses: pending, approved, rejected, cancelled. The decider is recorded, with an optional comment.
- Nobody approves their own request. HR decides employees' requests. A supervisor HR or the Admin decides HR users' requests.
- Rules: no overlapping requests, no request above the balance, and approved leave days are never counted as Absent. The server calculates the amount of days.
- HR sees pending requests and a calendar of who is out.

### 3.7 Warnings and Strikes
- Warnings and strikes are issued by HR, HR supervisor, or Admin under the same rules as leave: nobody issues one to themselves, HR to employees only, supervisor HR to everyone below Admin, and Admin to HR and employees.
- **Warning:** reason, issuer, and date. A warning can be revoked with who and why. It stays in history.
- **Strike:** created automatically when a person's active, unlinked warnings reach the department's `warnings_per_strike` (default 3), or issued manually. Each strike carries a penalty amount (default $50).
- Revoking an automatic strike keeps its warnings linked and used.
- The Admin sets the strike rule in Settings, and every department gets the new value. Everyone else reads it.
- Employees see their own warnings and strikes.

### 3.8 Project Tracking

**Projects**
- Fields: name, description, lead, start date, due date, and status (Not Started, In Progress, On Hold, Completed, Cancelled).
- A project can belong to **one or more departments** and has a list of **members** (from any department).
- Project lead: one employee, set on the project.
- Department heads create, edit, and archive projects for their department and assign members and the lead. HR can do this for any project.
- Projects are archived, never deleted.

**Tasks**
- Fields: title, assignee, due date, status (To Do, In Progress, Done).
- The assignee must be a project member.
- The project lead and the department head manage all tasks in their project. HR manages all tasks. A member updates only their own tasks.
- Tasks are archived, never deleted.

**Attachments**
- Files can be attached to a project or a task: original name, type, size, uploader, and date.
- Members of the project can upload and view.

**Progress and overdue**
- Progress is done tasks divided by total tasks. A project with no tasks shows 0%.
- Marking a project Completed with open tasks requires confirmation.
- A project or task is flagged overdue when its due date has passed and it is not Completed or Cancelled (task: not Done).

**Activity log**
- Every status change, task update, member change, and reassignment is recorded with who, what, and when.

### 3.9 Reports
- HR dashboard summaries show attendance, leave, discipline, and project information. A dedicated Reports page remains a future item.
- Filters by department and date range. No exports in v1.

### 3.10 Company Settings (Admin)
- Admin sets: departments and their work rules (start time, grace period, working days, timezone), holidays, yearly leave allowances, and the strike rule.

### 3.11 Dashboards
- **Admin:** HR accounts and company settings.
- **HR:** the landing workspace after login: quick actions (add employee, issue warning or strike), who came in and who is not in today, pending leave requests, and revoking warnings and strikes.
- **Employee:** summary cards (today's attendance, leave balance, open strikes, own salary, projects) and recent leave requests. Clicking a project opens its details.
- **Employee pages:** Dashboard, Projects, My appraisals, Profile. The Projects page keeps three levels apart: normal employee, project lead, and department head.

### 3.12 Salary Management and Appraisals
- Salary management shows current salaries and department totals. A salary change records the previous amount, new amount, effective date, reason, and editor.
- Appraisals record a review period, rating, achievements, improvements, and goals. Reviews can be draft or published. Employees can view their published appraisals on their own page.

### 3.13 Landing Page
- A public page that tells the story of PresenceHR and links to login. Pages share a color palette, typography, and spacing through shared CSS variables and feature styles.

---

## 4. Permission Matrix

| Capability               | Admin                                    | HR                                       | HR supervisor                           | Employee                                                              |
| ------------------------ | ---------------------------------------- | ---------------------------------------- | --------------------------------------- | --------------------------------------------------------------------- |
| HR accounts              | Create / edit / archive / reset password | None                                     | Edit                                    | None                                                                  |
| Employee accounts        | Edit                                     | Create / edit / archive / reset password | Same as HR                              | Own personal fields only                                              |
| Admin accounts           | Cannot edit another Admin                | None                                     | Edit                                    | None                                                                  |
| Role and supervisor flag | Full                                     | None                                     | None                                    | None                                                                  |
| Departments              | Create / edit / archive                  | Change head only                         | Change head only                        | None                                                                  |
| Company settings         | Full                                     | Read                                     | Read                                    | None                                                                  |
| Face enrollment          | Reset                                    | Reset all                                | Reset all                               | Own                                                                   |
| Attendance               | None                                     | View / correct all                       | View / correct all                      | View own                                                              |
| Leave                    | Decide HR requests                       | Decide employee requests                 | Decide everyone's                       | Request / cancel own                                                  |
| Warnings and strikes     | Issue / revoke for HR and employees      | Issue / revoke for employees             | Issue / revoke for everyone below Admin | View own                                                              |
| Projects                 | None                                     | Create / edit / archive / assign all     | Same as HR                              | Department head: own departments. Others: view (see 4.1)              |
| Tasks                    | None                                     | Manage all                               | Manage all                              | Department head and lead: all tasks in the project. Member: own tasks |
| Reports (planned)        | None                                     | Future dedicated page                    | Future dedicated page                  | None                                                                  |
| Dashboard                | Admin dashboard                          | HR workspace                             | HR workspace                            | Personal only                                                         |

### 4.1 Project visibility rule
An employee sees a project only if they are:
- a **member** of the project,
- its **lead**, or
- the **head of a department** the project belongs to.

Other employees in the department do not see it. On visible projects, employees see only teammates' names and task status, never salary, attendance, or discipline data.

---

## 5. Non-Functional Requirements

- Face attendance returns a result within a few seconds under normal load.
- The liveness check adds only a small delay, so face attendance still returns a result within a few seconds.
- A frame that fails liveness is never matched against stored embeddings.
- Works on desktop and mobile browsers. English only.
- Role checks are enforced on every action by middleware and policies, not only hidden in the UI.
- Face data is biometric. It lives only in the Python service database and is never shown to users.
- Salary is visible to HR, the Admin, and the owning employee only.
- Sensitive actions are logged: salary changes, attendance corrections, warnings, strikes, and project changes.
- If face recognition is down, HR can still record attendance manually.
- Nothing is deleted anywhere: users, departments, projects, and tasks are archived.

---

## 6. Out of Scope for v1

- Payroll, payslips, and deductions
- Notifications other than the password-reset and face-enrollment-reset emails
- Arabic/RTL support
- Gantt charts, task comments, and time tracking
- Overtime, timesheets, contract documents, and a manager field
- Shift scheduling (one start time per department)
- Report exports
