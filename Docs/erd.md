# ERD

MySQL, 11 tables. Laravel adds `created_at` and `updated_at` where needed (not shown).
Everyone (Admin, HR, employees) is a row in `users`. The Admin has no department, job title, hire date, salary, or leave numbers (null).
Nothing is deleted: `archived_at` hides a row, and an archived user cannot log in.
Only Laravel reads and writes these tables. Face recognition is handled by a separate service and is not part of this ERD.

## users
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar | |
| email | varchar, unique | |
| password | varchar | hidden |
| role | enum(admin, hr, employee) | |
| department_id | FK departments, null | null for the Admin, required for HR and employee |
| job_title | varchar, null | |
| hire_date | date, null | |
| salary | decimal(10,2), null | |
| phone | varchar, null | |
| address | varchar, null | |
| medical_used | int, null | days used this year, updated when a request is approved |
| normal_used | int, null | days used this year, updated when a request is approved |
| must_change_password | boolean | |
| archived_at | timestamp, null | |

## departments
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar, unique | |
| head_id | FK users, null | |
| work_start_time | time | different for each department |
| grace_period_minutes | int | late only after start time plus this |
| working_days | json | e.g. mon to fri |
| timezone | varchar | |
| strike_amount | decimal(10,2) | 50.00 |
| archived_at | timestamp, null | |

The Admin sets these values. When the Admin changes the strike rule, Laravel updates every department.

## holidays
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| date | date, unique | |
| name | varchar | |

## attendance (one row per person per working day)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | FK users | |
| date | date | unique with user_id |
| come_in | datetime, null | |
| get_out | datetime, null | |
| break_minutes | int | default 0 |
| status | enum(present, late, absent, on_leave, holiday) | calculated and stored |
| verification_method | enum(face, manual) | face is the camera. Manual once HR edits the row. |
| edited_by | FK users, null | |
| edit_reason | varchar, null | filled when HR edits the row |

## leave_requests
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | FK users | |
| leave_type | enum(medical, normal) | decides which balance is used |
| leave_kind | enum(full_day, early) | |
| start_date | date | |
| end_date | date | |
| leave_time | time, null | only for early |
| amount | smallint | working days, or 1 for early. The server calculates it. |
| note | varchar, null | |
| status | enum(pending, approved, rejected, cancelled) | |
| approved_by | FK users, null | HR who decided |
| decision_comment | varchar, null | |

## warnings
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | FK users | |
| reason | varchar | |
| issued_by | FK users | |
| strike_id | FK strikes, null | set when this warning is part of a strike |
| revoked_at | timestamp, null | |
| revoked_reason | varchar, null | |

The total of warnings is a count of the user's active warnings, not stored.

## strikes
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | FK users | |
| amount | decimal(10,2) | copied from the user's department `strike_amount` when created |
| revoked_at | timestamp, null | |
| revoked_reason | varchar, null | |

## projects
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar | |
| description | text, null | |
| lead_id | FK users | |
| start_date | date | |
| due_date | date | |
| status | enum(not_started, in_progress, on_hold, completed, cancelled) | |
| archived_at | timestamp, null | |

## project_departments
| Column | Type | Notes |
|---|---|---|
| project_id | FK projects | PK is both columns |
| department_id | FK departments | |

## project_members
| Column | Type | Notes |
|---|---|---|
| project_id | FK projects | PK is both columns |
| user_id | FK users | |

## tasks
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| project_id | FK projects | |
| title | varchar | |
| assignee_id | FK users | must be a project member |
| due_date | date, null | |
| status | enum(todo, in_progress, done) | |
| archived_at | timestamp, null | |

## Static values (not in the database)
These are fixed config, not stored in any table. 

| Name | Value | Used for |
|---|---|---|
| medical_allowance | 40 days per year | leave balance for medical leave |
| normal_allowance | 40 days per year | leave balance for normal leave |
| warnings_per_strike | 3 | active warnings needed to create a strike |


## Face detection
Face data lives in the Python service's own database (`face_embeddings`: id, user_id, embedding as JSON). It is not part of this database