
@extends('layouts.adminlayout')

@section('title', 'Employee profile | PresenceHR')
@section('page-title', 'Employee profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/user-profile.css') }}">
@endpush

@section('content')
<section data-profile-page data-user-id="{{ $id ?? '' }}">

    <div class="page-heading profile-page-heading">
        <div>
            <span class="profile-eyebrow">EMPLOYEE RECORD</span>
            <h1>Employee profile</h1>
            <p>Review this employee’s live record and attendance snapshot.</p>
        </div>

        <div class="profile-page-actions">
            <button class="button" type="button" data-profile-edit hidden>
                Edit employee
            </button>

            <a class="button button-secondary profile-back-link"
               href="{{ route('terviq.admin.users.index') }}">
                <span aria-hidden="true">←</span> Employees
            </a>
        </div>
    </div>

    <div data-profile-state class="sr-status" role="status">
        Loading profile…
    </div>

    <div class="profile-layout" data-profile-layout hidden>

        <div class="profile-main">

            <!-- Employee profile heading -->
            <section class="panel profile-heading">
                <span class="admin-avatar profile-avatar"
                      data-profile-initials
                      aria-hidden="true">?</span>

                <div class="profile-identity">
                    <h2 data-profile-name>—</h2>
                    <p data-profile-summary>—</p>
                    <div class="profile-chips" data-profile-chips></div>
                </div>
            </section>

            <section class="panel content-card">

                <div class="tabs" role="tablist" aria-label="Profile sections">
                    <button type="button"
                            role="tab"
                            id="profile-tab-overview"
                            aria-controls="profile-panel-overview"
                            aria-selected="true"
                            data-profile-tab="overview">
                        Overview
                    </button>

                    <button type="button"
                            role="tab"
                            id="profile-tab-attendance"
                            aria-controls="profile-panel-attendance"
                            aria-selected="false"
                            data-profile-tab="attendance">
                        Attendance
                    </button>

                    <button type="button"
                            role="tab"
                            id="profile-tab-leave"
                            aria-controls="profile-panel-leave"
                            aria-selected="false"
                            data-profile-tab="leave">
                        Leave
                    </button>

                    <button type="button"
                            role="tab"
                            id="profile-tab-warnings"
                            aria-controls="profile-panel-warnings"
                            aria-selected="false"
                            data-profile-tab="warnings">
                        Warnings
                    </button>

                    <button type="button"
                            role="tab"
                            id="profile-tab-strikes"
                            aria-controls="profile-panel-strikes"
                            aria-selected="false"
                            data-profile-tab="strikes">
                        Strikes
                    </button>
                </div>

                <!-- Overview -->
                <div id="profile-panel-overview"
                     role="tabpanel"
                     aria-labelledby="profile-tab-overview"
                     data-profile-panel="overview">

                    <div class="panel-intro">
                        <h2>Attendance this month</h2>
                        <p data-profile-summary-month>Loading the current month…</p>
                    </div>

                    <div class="profile-quick-stats"
                         data-profile-overview-summary
                         aria-label="Attendance summary">

                        <article class="profile-quick-stat">
                            <span>Present days</span>
                            <strong data-profile-stat="present">—</strong>
                        </article>

                        <article class="profile-quick-stat">
                            <span>Late days</span>
                            <strong data-profile-stat="late">—</strong>
                        </article>

                        <article class="profile-quick-stat">
                            <span>Worked time</span>
                            <strong data-profile-stat="worked">—</strong>
                        </article>

                        <article class="profile-quick-stat">
                            <span>Break time</span>
                            <strong data-profile-stat="break">—</strong>
                        </article>
                    </div>

                    <div class="panel-intro profile-details-intro">
                        <h2>Profile details</h2>
                        <p>Information returned for this employee record.</p>
                    </div>

                    <div class="detail-list" data-profile-details></div>
                </div>

                <!-- Attendance -->
                <div id="profile-panel-attendance"
                     role="tabpanel"
                     aria-labelledby="profile-tab-attendance"
                     data-profile-panel="attendance"
                     hidden>

                    <div class="panel-intro">
                        <h2>Attendance history</h2>
                        <p>Select a month to review recorded attendance.</p>
                    </div>

                    <div class="toolbar-row">
                        <div class="field">
                            <label for="profile-month">Month</label>
                            <input class="control" id="profile-month" type="month">
                        </div>

                        <button class="button button-secondary"
                                type="button"
                                data-load-attendance>
                            Load attendance
                        </button>
                    </div>

                    <div class="profile-attendance-summary data-section"
                         data-attendance-summary></div>

                    <div class="data-section" data-profile-attendance>
                        <div class="empty-state">
                            <p>Choose a month to load attendance.</p>
                        </div>
                    </div>
                </div>

                <!-- Leave -->
                <div id="profile-panel-leave"
                     role="tabpanel"
                     aria-labelledby="profile-tab-leave"
                     data-profile-panel="leave"
                     hidden>

                    <div class="panel-intro">
                        <h2>Leave history</h2>
                        <p>View this employee’s leave requests, dates, and approval status.</p>
                    </div>

                    <div class="data-section" data-profile-leave>
                        <div class="loading-state">
                            Select the Leave tab to load this employee’s leave history.
                        </div>
                    </div>

                    <div class="pagination" data-profile-leave-pagination></div>
                </div>

                <!-- Warnings -->
                <div id="profile-panel-warnings"
                     role="tabpanel"
                     aria-labelledby="profile-tab-warnings"
                     data-profile-panel="warnings"
                     hidden>

                    <div class="panel-intro">
                        <h2>Warnings</h2>
                        <p>Records associated with this employee.</p>
                    </div>

                    <div data-profile-warnings>
                        <div class="loading-state">Open the Warnings tab to load records.</div>
                    </div>

                    <div class="pagination" data-profile-warnings-pagination></div>
                </div>

                <!-- Strikes -->
                <div id="profile-panel-strikes"
                     role="tabpanel"
                     aria-labelledby="profile-tab-strikes"
                     data-profile-panel="strikes"
                     hidden>

                    <div class="panel-intro">
                        <h2>Strikes</h2>
                        <p>Records associated with this employee.</p>
                    </div>

                    <div data-profile-strikes>
                        <div class="loading-state">Open the Strikes tab to load records.</div>
                    </div>

                    <div class="pagination" data-profile-strikes-pagination></div>
                </div>
            </section>
        </div>

        <!-- Profile sidebar -->
        <aside class="profile-aside">

            <section class="panel content-card face-card">
                <span class="profile-aside-label">FACE ATTENDANCE</span>

                <h2>Face enrollment</h2>

                <p>
                    Reset this employee’s face enrollment so their face can be registered again.
                </p>

                <div class="face-state-block">
                    <span class="face-state-label">Enrollment status</span>
                    <p class="field-help" data-face-state></p>
                </div>

                <button class="button button-secondary"
                        type="button"
                        data-reset-face>
                    Reset face enrollment
                </button>

                <div class="sr-status"
                     data-enroll-feedback
                     role="status"
                     aria-live="polite"></div>
            </section>

            <section class="panel content-card face-card password-reset-card">
                <span class="profile-aside-label">ACCOUNT SECURITY</span>

                <h2>Password reset</h2>

                <p>Send this employee a short-lived reset code and a link to choose a new password.</p>

                <button class="button button-secondary"
                        type="button"
                        data-send-password-reset
                        hidden>
                    Send password reset email
                </button>

            </section>
        </aside>
    </div>

    <!-- Reset face confirmation dialog -->
    <dialog class="dialog profile-edit-dialog"
            data-reset-face-dialog
            aria-labelledby="reset-face-heading">

        <div class="dialog-header">
            <div>
                <span class="profile-eyebrow">FACE ATTENDANCE</span>
                <h2 id="reset-face-heading">Reset face enrollment?</h2>
            </div>

            <button class="icon-button"
                    type="button"
                    data-close-reset-face
                    aria-label="Close">×</button>
        </div>

        <div class="dialog-body">
         <p>
    Are you sure you want to reset the face enrollment for
    <strong data-reset-face-employee>this employee</strong>?
    Their existing face registration will be cleared, and they will
    need to register their face again.
</p>

            <div class="sr-status"
                 data-reset-face-dialog-feedback
                 role="status"
                 aria-live="polite"></div>
        </div>

        <footer class="dialog-footer">
            <button class="button button-secondary"
                    type="button"
                    data-close-reset-face>
                Cancel
            </button>

            <button class="button"
                    type="button"
                    data-confirm-reset-face>
                Reset enrollment
            </button>
        </footer>

    </dialog>

    <!-- Send password reset email confirmation dialog -->
    <dialog class="dialog profile-edit-dialog"
            data-password-reset-dialog
            aria-labelledby="password-reset-heading">

        <div class="dialog-header">
            <div>
                <span class="profile-eyebrow">ACCOUNT SECURITY</span>
                <h2 id="password-reset-heading">Send a password reset email?</h2>
            </div>

            <button class="icon-button"
                    type="button"
                    data-close-password-reset
                    aria-label="Close">×</button>
        </div>

        <div class="dialog-body">
            <p>
                Send a one-time code to
                <strong data-password-reset-employee>this employee</strong>.
                The code expires after five minutes.
            </p>
            <div class="sr-status"
                 data-password-reset-dialog-feedback
                 role="status"
                 aria-live="polite"></div>
        </div>

        <footer class="dialog-footer">
            <button class="button button-secondary"
                    type="button"
                    data-close-password-reset>
                Cancel
            </button>

            <button class="button"
                    type="button"
                    data-confirm-password-reset>
                Send reset email
            </button>
        </footer>
    </dialog>

    <!-- Edit employee dialog -->
    <dialog class="dialog profile-edit-dialog"
            data-profile-edit-dialog
            aria-labelledby="profile-edit-heading">

        <form data-profile-edit-form>

            <header class="dialog-header">
                <div>
                    <span class="profile-eyebrow">EMPLOYEE RECORD</span>
                    <h2 id="profile-edit-heading" data-profile-edit-title>Edit employee</h2>
                </div>

                <button class="icon-button"
                        type="button"
                        data-close-profile-edit
                        aria-label="Close">×</button>
            </header>

            <div class="dialog-body">
                <div class="form-grid">

                    <div class="field">
                        <label for="profile-edit-name">Full name</label>
                        <input id="profile-edit-name" name="name" required maxlength="255">
                    </div>

                    <div class="field">
                        <label for="profile-edit-email">Work email</label>
                        <input id="profile-edit-email" name="email" type="email" required maxlength="255">
                    </div>

                    <div class="field">
                        <label for="profile-edit-role">Account type</label>
                        <select id="profile-edit-role" name="role">
                            <option value="employee">Employee</option>
                            <option value="hr">HR</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="profile-edit-department">Department</label>
                        <select id="profile-edit-department" name="department_id">
                            <option value="">No department</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="profile-edit-title">Job title</label>
                        <input id="profile-edit-title" name="job_title" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="profile-edit-hire-date">Hire date</label>
                        <input id="profile-edit-hire-date" name="hire_date" type="date">
                    </div>

                    <div class="field">
                        <label for="profile-edit-salary">Salary information</label>
                        <input id="profile-edit-salary" name="salary" type="number" min="0" step="0.01">
                    </div>

                    <div class="field">
                        <label for="profile-edit-phone">Phone</label>
                        <input id="profile-edit-phone" name="phone" maxlength="20">
                    </div>

                    <div class="field span-all">
                        <label for="profile-edit-address">Address</label>
                        <textarea id="profile-edit-address" name="address" maxlength="500"></textarea>
                    </div>

                    <label class="field" data-profile-hr-field="supervisor">
                        <span class="field-label">HR supervisor</span>
                        <span>
                            <input type="checkbox" name="is_supervisor" value="1">
                            Assign supervisor access
                        </span>
                    </label>

                    <label class="field" data-profile-hr-field="head">
                        <span class="field-label">Department head</span>
                        <span>
                            <input type="checkbox" name="is_head_of_department" value="1">
                            Assign department head
                        </span>
                    </label>

                </div>

                <p class="profile-edit-note" data-profile-edit-note></p>
                <div class="sr-status" data-profile-edit-feedback role="status" aria-live="polite"></div>
            </div>

            <footer class="dialog-footer">
                <button class="button button-secondary" type="button" data-close-profile-edit>
                    Cancel
                </button>

                <button class="button" type="submit">Save employee</button>
            </footer>

        </form>
    </dialog>

    <!-- Edit attendance dialog -->
    <dialog class="dialog profile-edit-dialog"
            data-profile-attendance-dialog
            aria-labelledby="profile-attendance-edit-heading">

        <form data-profile-attendance-form>

            <header class="dialog-header">
                <div>
                    <span class="profile-eyebrow">ATTENDANCE CORRECTION</span>
                    <h2 id="profile-attendance-edit-heading">Edit attendance record</h2>
                </div>

                <button class="icon-button"
                        type="button"
                        data-close-attendance-edit
                        aria-label="Close">×</button>
            </header>

            <div class="dialog-body">

                <div class="notice">
                    <span class="notice-icon" aria-hidden="true">i</span>
                    <span>
                        Times use the department timezone. Add a reason so the change is clear in the record.
                    </span>
                </div>

                <div class="form-grid">

                    <div class="field">
                        <label for="profile-attendance-check-in">Check in</label>
                        <input id="profile-attendance-check-in" name="come_in" type="datetime-local">
                    </div>

                    <div class="field">
                        <label for="profile-attendance-check-out">Check out</label>
                        <input id="profile-attendance-check-out" name="get_out" type="datetime-local">
                    </div>

                    <div class="field">
                        <label for="profile-attendance-break">Break minutes</label>
                        <input id="profile-attendance-break"
                               name="break_minutes"
                               type="number"
                               min="0"
                               max="1440"
                               step="1">
                    </div>

                    <div class="field">
                        <label for="profile-attendance-status">Status</label>
                        <select id="profile-attendance-status" name="status">
                            <option value="">Recalculate from check-in</option>
                            <option value="present">Present</option>
                            <option value="late">Late</option>
                            <option value="absent">Absent</option>
                            <option value="on_leave">On leave</option>
                            <option value="incomplete">Incomplete</option>
                        </select>
                    </div>

                    <div class="field span-all">
                        <label for="profile-attendance-reason">Reason for correction</label>
                        <textarea id="profile-attendance-reason"
                                  name="edit_reason"
                                  minlength="3"
                                  maxlength="255"
                                  required></textarea>
                    </div>

                </div>

                <div class="sr-status"
                     data-attendance-edit-feedback
                     aria-live="polite"></div>
            </div>

            <footer class="dialog-footer">
                <button class="button button-secondary"
                        type="button"
                        data-close-attendance-edit>
                    Cancel
                </button>

                <button class="button" type="submit">Save correction</button>
            </footer>

        </form>
    </dialog>

</section>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/user-profile.js') }}" defer></script>
@endpush
