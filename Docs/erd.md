# ERD

MySQL, 12 tables. All primary keys are UUIDs. Laravel adds `created_at` and `updated_at` to every table except the two pivot tables (`project_departments`, `project_members`); they are not shown below.
Everyone (Admin, HR, employees) is a row in `users`. The Admin has no department, job title, hire date, salary, or leave numbers (null).
Nothing is deleted: `archived_at` hides a row, and an archived user cannot log in.
Only Laravel reads and writes these tables. Face recognition is handled by a separate service with its own database and is not part of this ERD.

## users
| Column               | Type                      | Notes                                                              |
| -------------------- | ------------------------- | ------------------------------------------------------------------ |
| id                   | uuid PK                   |                                                                    |
| name                 | varchar                   |                                                                    |
| email                | varchar, unique           |                                                                    |
| password             | varchar, null             | hidden                                                             |
| role                 | enum(admin, hr, employee) | default employee                                                   |
| department_id        | FK departments, null      | null for the Admin, required for HR and employee                   |
| job_title            | varchar, null             |                                                                    |
| hire_date            | date, null                |                                                                    |
| salary               | decimal(10,2), null       |                                                                    |
| phone                | varchar, null             |                                                                    |
| address              | varchar, null             |                                                                    |
| face_enrolled_at     | timestamp, null           | set when the user's face is enrolled in the face service           |
| is_supervisor        | boolean                   | default false                                                      |
| medical_allowance    | int, null                 | days per year, default 20                                          |
| normal_allowance     | int, null                 | days per year, default 20                                          |
| medical_used         | int, null                 | default 0, days used this year, updated when a request is approved |
| normal_used          | int, null                 | default 0, days used this year, updated when a request is approved |
| must_change_password | boolean                   | default false                                                      |
| archived_at          | timestamp, null           |                                                                    |

Remaining leave is calculated as allowance minus used, not stored.

## departments
| Column               | Type            | Notes                                                |
| -------------------- | --------------- | ---------------------------------------------------- |
| id                   | uuid PK         |                                                      |
| name                 | varchar, unique |                                                      |
| head_id              | FK users, null  |                                                      |
| work_start_time      | time            | different for each department                        |
| grace_period_minutes | int             | late only after start time plus this                 |
| working_days         | json            | e.g. mon to fri                                      |
| timezone             | varchar         |                                                      |
| warnings_per_strike  | tinyint         | default 3, active warnings needed to create a strike |
| strike_amount        | decimal(10,2)   | default 50.00                                        |
| archived_at          | timestamp, null |                                                      |

The Admin sets these values. When the Admin changes the strike rule, Laravel updates every department.

## holidays
| Column | Type         | Notes |
| ------ | ------------ | ----- |
| id     | uuid PK      |       |
| date   | date, unique |       |
| name   | varchar      |       |

## attendance (one row per person per working day)
| Column              | Type                                              | Notes                                             |
| ------------------- | ------------------------------------------------- | ------------------------------------------------- |
| id                  | uuid PK                                           |                                                   |
| user_id             | FK users                                          |                                                   |
| date                | date                                              | unique with user_id                               |
| come_in             | datetime, null                                    |                                                   |
| get_out             | datetime, null                                    |                                                   |
| last_scan_at        | timestamp, null                                   | time of the latest camera scan                    |
| break_minutes       | int                                               | default 0                                         |
| status              | enum(present, late, absent, on_leave, incomplete) | calculated and stored                             |
| verification_method | enum(face, manual), null                          | face is the camera. Manual once HR edits the row. |
| edited_by           | FK users, null                                    |                                                   |
| edit_reason         | varchar, null                                     | filled when HR edits the row                      |

## leave_requests
| Column           | Type                                         | Notes                                                   |
| ---------------- | -------------------------------------------- | ------------------------------------------------------- |
| id               | uuid PK                                      |                                                         |
| user_id          | FK users                                     |                                                         |
| leave_type       | enum(medical, normal)                        | decides which balance is used                           |
| leave_kind       | enum(full_day, early)                        |                                                         |
| start_date       | date                                         |                                                         |
| end_date         | date                                         |                                                         |
| leave_time       | time, null                                   | only for early                                          |
| amount           | decimal(4,2)                                 | working days, or 1 for early. The server calculates it. |
| note             | varchar, null                                |                                                         |
| status           | enum(pending, approved, rejected, cancelled) | default pending                                         |
| approved_by      | FK users, null                               | HR who decided                                          |
| decision_comment | varchar, null                                |                                                         |

## strikes
| Column         | Type                | Notes                                                 |
| -------------- | ------------------- | ----------------------------------------------------- |
| id             | uuid PK             |                                                       |
| user_id        | FK users            |                                                       |
| issued_by      | FK users, null      | null means the strike was created automatically       |
| reason         | varchar             |                                                       |
| penalty_amount | decimal(10,2), null | only set when the strike is a money deduction         |
| is_automatic   | boolean             | default false, true when created from active warnings |
| revoked_at     | timestamp, null     |                                                       |
| revoked_by     | FK users, null      |                                                       |
| revoked_reason | varchar, null       |                                                       |

Index on (user_id, revoked_at).

## warnings
| Column         | Type             | Notes                                     |
| -------------- | ---------------- | ----------------------------------------- |
| id             | uuid PK          |                                           |
| user_id        | FK users         |                                           |
| issued_by      | FK users         |                                           |
| reason         | varchar          |                                           |
| strike_id      | FK strikes, null | set when this warning is part of a strike |
| revoked_at     | timestamp, null  |                                           |
| revoked_by     | FK users, null   |                                           |
| revoked_reason | varchar, null    |                                           |

Index on (user_id, strike_id, revoked_at). The total of warnings is a count of the user's active warnings, not stored.

## projects
| Column      | Type                                                          | Notes               |
| ----------- | ------------------------------------------------------------- | ------------------- |
| id          | uuid PK                                                       |                     |
| name        | varchar                                                       |                     |
| description | text, null                                                    |                     |
| lead_id     | FK users                                                      |                     |
| start_date  | date                                                          |                     |
| due_date    | date                                                          |                     |
| status      | enum(not_started, in_progress, on_hold, completed, cancelled) | default not_started |
| archived_at | timestamp, null                                               |                     |

## project_departments
| Column        | Type           | Notes              |
| ------------- | -------------- | ------------------ |
| project_id    | FK projects    | PK is both columns |
| department_id | FK departments |                    |

## project_members
| Column     | Type        | Notes              |
| ---------- | ----------- | ------------------ |
| project_id | FK projects | PK is both columns |
| user_id    | FK users    |                    |

## tasks
| Column      | Type                          | Notes                    |
| ----------- | ----------------------------- | ------------------------ |
| id          | uuid PK                       |                          |
| project_id  | FK projects                   |                          |
| title       | varchar                       |                          |
| assignee_id | FK users                      | must be a project member |
| due_date    | date, null                    |                          |
| status      | enum(todo, in_progress, done) | default todo             |
| archived_at | timestamp, null               |                          |

## work_attachments
| Column        | Type              | Notes                                  |
| ------------- | ----------------- | -------------------------------------- |
| id            | uuid PK           |                                        |
| project_id    | FK projects, null | set when the file belongs to a project |
| task_id       | FK tasks, null    | set when the file belongs to a task    |
| uploaded_by   | FK users          |                                        |
| original_name | varchar(255)      | file name as uploaded                  |
| storage_path  | varchar(512)      | where Laravel stored the file          |
| mime_type     | varchar(127)      |                                        |
| size_bytes    | bigint, unsigned  |                                        |

Indexes on (project_id, created_at) and (task_id, created_at). Deleting the project, task, or uploader deletes the attachment row (cascade).

## Static values (not in the database)
There are no static values left. Leave allowances are now columns on `users`, and `warnings_per_strike` is now a column on `departments`.

## Face detection
Face data lives in the Python service's own database, not in this one. It has one table, `face_embeddings`, with two columns:

| Column         | Type | Notes                                      |
| -------------- | ---- | ------------------------------------------ |
| user_id        | uuid | matches `users.id` in the Laravel database |
| face_embedding | JSON | the face vector                            |

The only link back to this database is `users.face_enrolled_at`, which Laravel sets when enrollment succeeds.