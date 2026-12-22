
(function () {
    "use strict";

    const api = window.TerviqApi;
    const ui = window.TerviqUI;
    const root = document.querySelector("[data-profile-page]");

    if (!root) return;

    const ROLE_LABELS = {
        admin: "Admin",
        hr: "HR",
        employee: "Employee"
    };

    const segments = window.location.pathname.split("/").filter(Boolean);
    const userId = root.dataset.userId || segments[segments.length - 1] || "";

    const state = root.querySelector("[data-profile-state]");
    const layout = root.querySelector("[data-profile-layout]");
    const editButton = root.querySelector("[data-profile-edit]");
    const editDialog = root.querySelector("[data-profile-edit-dialog]");
    const editForm = root.querySelector("[data-profile-edit-form]");
    const editFeedback = root.querySelector("[data-profile-edit-feedback]");
    const editDepartments = root.querySelector("#profile-edit-department");
    const attendanceDialog = root.querySelector("[data-profile-attendance-dialog]");
    const attendanceForm = root.querySelector("[data-profile-attendance-form]");
    const attendanceFeedback = root.querySelector("[data-attendance-edit-feedback]");

    const resetFaceButton = root.querySelector("[data-reset-face]");
    const resetFaceDialog = root.querySelector("[data-reset-face-dialog]");
    const confirmResetFaceButton = root.querySelector("[data-confirm-reset-face]");
    const resetFaceFeedback = root.querySelector("[data-reset-face-dialog-feedback]");
    const resetFaceEmployee = root.querySelector("[data-reset-face-employee]");
    const passwordResetButton = root.querySelector("[data-send-password-reset]");
    const passwordResetDialog = root.querySelector("[data-password-reset-dialog]");
    const confirmPasswordResetButton = root.querySelector("[data-confirm-password-reset]");
    const passwordResetFeedback = root.querySelector("[data-password-reset-dialog-feedback]");
    const passwordResetEmployee = root.querySelector("[data-password-reset-employee]");

    let person = null;
    let selectedAttendance = null;
    let disciplinePage = 1;
    let leavePage = 1;
    let profileSaving = false;
    let faceResetting = false;
    let passwordResetting = false;

    function currentUser() {
        return window.TerviqSession && window.TerviqSession.user;
    }

    function isSelf(personRecord) {
        const user = currentUser();
        return !!(user && personRecord && String(user.id) === String(personRecord.id));
    }

    function currentUserCanEdit() {
        const user = currentUser();

        if (!user || !person) return false;
        if (isSelf(person)) return true;
        if (person.archived_at) return false;

        if (user.role === "admin") return person.role !== "admin";
        if (user.role === "hr") return !!user.is_supervisor || person.role === "employee";

        return false;
    }


    function updateEditAvailability() {
    if (!editButton) return;
    editButton.hidden = !currentUserCanEdit();

    const note = root.querySelector("[data-salary-note]");
    if (note) note.hidden = !(currentUserCanEdit() && !isSelf(person));
}

    function canManageFace() {
        const user = currentUser();

        return !!(
            user &&
            person &&
            ["admin", "hr"].includes(user.role) &&
            String(user.id) !== String(person.id) &&
            !person.archived_at
        );
    }

    function updateFaceResetAvailability() {
        if (!resetFaceButton) return;

        resetFaceButton.hidden = !canManageFace();
        resetFaceButton.disabled =
            !canManageFace() ||
            !person.face_enrolled_at ||
            faceResetting;
    }

    function canManagePassword() {
        const user = currentUser();

        return !!(
            user &&
            user.role === "admin" &&
            person &&
            String(user.id) !== String(person.id) &&
            person.role !== "admin" &&
            !person.archived_at
        );
    }

    function updatePasswordResetAvailability() {
        if (!passwordResetButton) return;
        passwordResetButton.hidden = !canManagePassword();
        passwordResetButton.disabled = !canManagePassword() || passwordResetting;
    }

    function updateEditRoleFields() {
        const isHr = editForm.elements.role.value === "hr";
        const user = currentUser();
        const ownContactOnly = isSelf(person);

        const canSetSupervisor = isHr && user && user.role === "admin" && !ownContactOnly;

        const canSetHead =
            !!editForm.elements.department_id.value &&
            user &&
            ["admin", "hr"].includes(user.role) &&
            !ownContactOnly;

        root.querySelectorAll("[data-profile-hr-field]").forEach((field) => {
            const control = field.querySelector('input[type="checkbox"]');

            const visible =
                field.dataset.profileHrField === "supervisor"
                    ? canSetSupervisor
                    : canSetHead;

            field.hidden = !visible;

            if (control) control.disabled = !visible;
        });

        editForm.elements.is_supervisor.disabled = !canSetSupervisor;
        editForm.elements.is_head_of_department.disabled = !canSetHead;

        if (!isHr) {
            editForm.elements.is_supervisor.checked = false;
        }

        if (!editForm.elements.department_id.value) {
            editForm.elements.is_head_of_department.checked = false;
        }
    }

    async function withDepartmentHeadStatus(personRecord) {
        if (typeof personRecord.is_head_of_department === "boolean") {
            return Object.assign({}, personRecord, {
                head_status_loaded: true
            });
        }

        if (!personRecord.department_id) {
            return Object.assign({}, personRecord, {
                is_head_of_department: false,
                head_status_loaded: true
            });
        }

        const response = await api.get(
            `/departments/${encodeURIComponent(personRecord.department_id)}`
        );

        const department = response && (
            response.department ||
            response.data ||
            response
        );

        return Object.assign({}, personRecord, {
            department_name:
                personRecord.department_name ||
                (department && department.name),

            is_head_of_department:
                !!(
                    department &&
                    department.head &&
                    String(department.head.id) === String(personRecord.id)
                ),

            head_status_loaded: true
        });
    }

    function setEditForm(personRecord) {
        editForm.reset();

        editFeedback.textContent = "";
        editFeedback.removeAttribute("role");

        const ownContactOnly = isSelf(personRecord);

        root.querySelector("[data-profile-edit-title]").textContent =
            ownContactOnly
                ? "Update your contact details"
                : `Edit ${personRecord.name || "employee"}`;

        editForm.elements.name.value = personRecord.name || "";
        editForm.elements.email.value = personRecord.email || "";
        editForm.elements.role.value = personRecord.role || "employee";
        editForm.elements.department_id.value = personRecord.department_id || "";
        editForm.elements.job_title.value = personRecord.job_title || "";
        editForm.elements.hire_date.value = String(personRecord.hire_date || "").slice(0, 10);
        editForm.elements.salary.value = personRecord.salary ?? "";
        editForm.elements.phone.value = personRecord.phone || "";
        editForm.elements.address.value = personRecord.address || "";

        editForm.elements.is_supervisor.checked = !!personRecord.is_supervisor;
        editForm.elements.is_head_of_department.checked = !!personRecord.is_head_of_department;

        editForm.querySelectorAll("[name]").forEach((control) => {
            control.disabled =
                ownContactOnly &&
                !["phone", "address"].includes(control.name);
        });

        const user = currentUser();

        if (user && user.role !== "admin") {
            editForm.elements.role.disabled = true;
        }

        updateEditRoleFields();

        const note = root.querySelector("[data-profile-edit-note]");

        note.textContent = ownContactOnly
            ? "You can update your phone number and address."
            : "Only Admins can assign HR supervisor access. Department heads are selected from any active account in the department settings.";

        editDialog.showModal();
    }

    async function openProfileEdit() {
        if (!currentUserCanEdit() || profileSaving) return;

        ui.setBusy(editButton, true, "Loading…");

        let departmentError = "";

        try {
            const response = await api.get(
                `/user/users/${encodeURIComponent(userId)}`
            );

            person = response && response.user
                ? response.user
                : response;

            if (!person || !person.id) {
                throw new Error("The API did not return an employee record.");
            }

            if (isSelf(person)) {
                editDepartments.replaceChildren(
                    ui.element(
                        "option",
                        { value: person.department_id || "" },
                        person.department_name || "Not editable for your account"
                    )
                );

                editDepartments.disabled = true;
            } else {
                try {
                    person = await withDepartmentHeadStatus(person);

                    const departments = await ui.fillDepartments(null, false);

                    editDepartments.disabled = false;

                    editDepartments.replaceChildren(
                        ui.element("option", { value: "" }, "No department")
                    );

                    departments.forEach((department) => {
                        editDepartments.append(
                            ui.element(
                                "option",
                                { value: department.id },
                                department.name
                            )
                        );
                    });
                } catch (error) {
                    departmentError =
                        `Department access details could not be loaded. ${ui.explainError(error)}`;

                    editDepartments.replaceChildren(
                        ui.element(
                            "option",
                            { value: person.department_id || "" },
                            person.department_name || "Department list unavailable"
                        )
                    );

                    editDepartments.disabled = true;
                    person.head_status_loaded = false;
                }
            }

            setEditForm(person);

            if (departmentError) {
                editFeedback.textContent = departmentError;
                editFeedback.setAttribute("role", "alert");
            }
        } catch (error) {
            ui.notify(ui.explainError(error), true);
        } finally {
            ui.setBusy(editButton, false);
            updateEditAvailability();
        }
    }

    function cleanEditBody(raw) {
        const body = Object.assign({}, raw);
        const effectiveRole = body.role || (person && person.role);

        if (body.salary === "") {
            delete body.salary;
        } else if (body.salary !== undefined) {
            body.salary = Number(body.salary);
        }

        [
            "department_id",
            "job_title",
            "hire_date",
            "phone",
            "address"
        ].forEach((key) => {
            if (body[key] === "") delete body[key];
        });

        if (effectiveRole !== "hr") {
            delete body.is_supervisor;
        }

        if (!currentUser() || currentUser().role !== "admin") {
            delete body.is_supervisor;
        }

        if (!person.head_status_loaded) {
            delete body.is_head_of_department;
        }

        return body;
    }

    function changedEditFields(body) {
        const changed = {};

        Object.keys(body).forEach((key) => {
            if (
                body[key] !== undefined &&
                String(body[key] ?? "") !== String(person[key] ?? "")
            ) {
                changed[key] = body[key];
            }
        });

        return changed;
    }

    function toInputDateTime(value) {
        return value
            ? String(value).replace(" ", "T").slice(0, 16)
            : "";
    }

    function toApiDateTime(value) {
        if (!value) return null;
        return `${value.replace("T", " ")}:00`;
    }

    function canCorrectAttendance() {
        const user = window.TerviqSession && window.TerviqSession.user;

        return !!(
            user &&
            person &&
            String(user.id) !== String(person.id)
        );
    }

    function openAttendanceEdit(row) {
        if (!canCorrectAttendance()) return;

        selectedAttendance = row;

        attendanceForm.reset();

        attendanceForm.elements.come_in.value = toInputDateTime(row.come_in);
        attendanceForm.elements.get_out.value = toInputDateTime(row.get_out);
        attendanceForm.elements.break_minutes.value = row.break_minutes ?? 0;
        attendanceForm.elements.status.value = row.status || "";
        attendanceForm.elements.edit_reason.value = "";

        attendanceFeedback.textContent = "";

        attendanceDialog.showModal();
    }

    /* =========================================
       PROFILE DETAILS - GROUPED SECTIONS
    ========================================= */

    function drawDetails(user) {
        const target = root.querySelector("[data-profile-details]");

        target.replaceChildren();

        const groups = [
            [
                "Contact",
                [
                    ["Email", user.email],
                    ["Phone", user.phone],
                    ["Address", user.address]
                ]
            ],
            [
                "Employment",
                [
                    ["Job title", user.job_title],
                    ["Department", user.department_name],
                    ["Hire date", ui.formatDate(user.hire_date)],
                    ["Salary information", user.salary],
                    ["Record status", user.archived_at ? "Archived" : "Active"]
                ]
            ],
            [
                "Access",
                [
                    ["Role", ROLE_LABELS[user.role] || user.role],
                    [
                        "HR supervisor access",
                        user.role === "hr"
                            ? (user.is_supervisor ? "Assigned" : "Not assigned")
                            : "Not applicable"
                    ],
                    [
                        "Department head",
                        user.department_id && user.is_head_of_department
                            ? "Assigned"
                            : "Not assigned"
                    ]
                ]
            ]
        ];

        groups.forEach(([title, items]) => {
            const section = ui.element("section", {
                className: "detail-group"
            });

            const grid = ui.element("div", {
                className: "detail-grid"
            });

            items.forEach(([label, value]) => {
                const item = ui.element("div", {
                    className: "detail-item"
                });

                item.append(
                    ui.element("span", {}, label),
                    ui.element(
                        "strong",
                        {},
                        value === undefined || value === null || value === ""
                            ? "—"
                            : value
                    )
                );

                grid.append(item);
            });

            section.append(
                ui.element("h3", {}, title),
                grid
            );

            target.append(section);
        });
    }

    /* =========================================
       PROFILE CHIPS
    ========================================= */

    function drawProfileChips(user) {
        const chips = root.querySelector("[data-profile-chips]");

        if (!chips) return;

        chips.replaceChildren();

        [
            [ROLE_LABELS[user.role] || user.role, "role"],
            [user.department_name, "dept"],
            [
                user.archived_at ? "Archived" : "Active",
                user.archived_at ? "archived" : "active"
            ]
        ]
            .filter(([text]) => text)
            .forEach(([text, kind]) => {
                chips.append(
                    ui.element(
                        "span",
                        { className: `profile-chip profile-chip-${kind}` },
                        text
                    )
                );
            });
    }

    function formatMinutes(value) {
        if (value === undefined || value === null || value === "") {
            return "—";
        }

        const minutes = Number(value);

        if (!Number.isFinite(minutes) || minutes < 0) {
            return "—";
        }

        const hours = Math.floor(minutes / 60);
        const remainder = Math.round(minutes % 60);

        return hours
            ? `${hours}h ${remainder}m`
            : `${remainder}m`;
    }

    function updateOverviewSummary(summary) {
        const days = summary && summary.days
            ? summary.days
            : {};

        const values = {
            present: days.present,
            late: days.late,
            worked: formatMinutes(summary && summary.worked_minutes),
            break: formatMinutes(summary && summary.break_minutes)
        };

        Object.entries(values).forEach(([key, value]) => {
            const target = root.querySelector(
                `[data-profile-stat="${key}"]`
            );

            if (target) {
                target.textContent =
                    value === undefined || value === null
                        ? "—"
                        : String(value);
            }
        });

        const month = root.querySelector("#profile-month").value;

        const label = month
            ? new Intl.DateTimeFormat(undefined, {
                month: "long",
                year: "numeric"
            }).format(new Date(`${month}-01T00:00:00`))
            : "Selected month";

        root.querySelector("[data-profile-summary-month]").textContent =
            `Attendance summary for ${label}`;
    }

    /* =========================================
       LOAD PROFILE
    ========================================= */

    async function loadProfile() {
        state.textContent = "Loading profile…";

        try {
            if (!userId) {
                throw new Error("The employee profile URL is missing its user ID.");
            }

            const response = await api.get(
                `/user/users/${encodeURIComponent(userId)}`
            );

            person = response && response.user
                ? response.user
                : response;

            if (!person || !person.id) {
                throw new Error("The API did not return a user record.");
            }

            if (window.TerviqSessionReady) {
                await window.TerviqSessionReady;
            }

            if (
                person.department_id &&
                currentUser() &&
                ["admin", "hr"].includes(currentUser().role)
            ) {
                try {
                    person = await withDepartmentHeadStatus(person);
                } catch (_) {
                    person.head_status_loaded = false;
                }
            }

            if (currentUser() && String(currentUser().id) === String(person.id)) {
                document.title = "My profile | PresenceHR";
                const heading = root.querySelector(".profile-page-heading h1");
                if (heading) heading.textContent = "My profile";
                const eyebrow = root.querySelector(".profile-page-heading .profile-eyebrow");
                if (eyebrow) eyebrow.textContent = "MY ACCOUNT";
                const description = root.querySelector(".profile-page-heading p");
                if (description) description.textContent = "View your account details and attendance.";
            }
            root.querySelector("[data-profile-name]").textContent =
                person.name || "Unnamed employee";

            root.querySelector("[data-profile-summary]").textContent =
                [
                    person.job_title,
                    person.department_name,
                    ROLE_LABELS[person.role] || person.role
                ]
                    .filter(Boolean)
                    .join(" · ") || "Profile details";

            root.querySelector("[data-profile-initials]").textContent =
                ui.initials(person.name);

            drawProfileChips(person);
            drawDetails(person);

            state.hidden = true;
            layout.hidden = false;

            updateEditAvailability();

            /* FACE ENROLLMENT STATUS */

            const faceState = root.querySelector("[data-face-state]");

            if (person.face_enrolled_at) {
                faceState.textContent =
                    `Enrolled ${ui.formatDate(person.face_enrolled_at)}.`;
            } else if (person.archived_at) {
                faceState.textContent =
                    "Archived profiles cannot use face enrollment.";
            } else {
                faceState.textContent = "Not enrolled.";
            }

            updateFaceResetAvailability();
            updatePasswordResetAvailability();

            updateOverviewSummary(null);
            loadAttendance();

        } catch (error) {
            state.className = "notice notice-error";
            state.setAttribute("role", "alert");
            state.textContent = ui.explainError(error);
        }
    }

    /* =========================================
       TABS
    ========================================= */

    function showTab(name, updateAddress) {
        const validTabs = [
            "overview",
            "attendance",
            "leave",
            "warnings",
            "strikes"
        ];

        if (!validTabs.includes(name)) {
            name = "overview";
        }

        root.querySelectorAll("[data-profile-tab]").forEach((button) => {
            const selected = button.dataset.profileTab === name;

            button.setAttribute("aria-selected", String(selected));
            button.tabIndex = selected ? 0 : -1;
        });

        root.querySelectorAll("[data-profile-panel]").forEach((panel) => {
            panel.hidden = panel.dataset.profilePanel !== name;
        });

        if (name === "leave") {
            leavePage = 1;
            loadLeaveHistory();
        }

        if (name === "warnings" || name === "strikes") {
            disciplinePage = 1;
            loadDiscipline(name);
        }

        if (
            updateAddress &&
            window.location.hash !== `#${name}`
        ) {
            window.history.pushState(
                { profileTab: name },
                "",
                `#${name}`
            );
        }
    }

    function restoreTabFromAddress() {
        const hash = window.location.hash.replace(/^#/, "");
        showTab(hash || "overview", false);
    }

    /* =========================================
       ATTENDANCE
    ========================================= */

    async function loadAttendance() {
        const month = root.querySelector("#profile-month").value;

        if (!month) return;

        const container = root.querySelector("[data-profile-attendance]");

        container.replaceChildren(
            ui.element(
                "div",
                { className: "loading-state" },
                "Loading attendance…"
            )
        );

        try {
            const result = await api.get(
                `/users/${encodeURIComponent(userId)}/attendance${api.queryString({
                    month,
                    per_page: 100
                })}`
            );

            const attendance = ui.normalizePage(result.attendance || {});
            const summary = result.summary || {};
            const days = summary.days || {};

            const stats = root.querySelector("[data-attendance-summary]");

            stats.replaceChildren();

            [
                ["Present", days.present],
                ["Late", days.late],
                ["Break time", formatMinutes(summary.break_minutes)],
                ["Worked time", formatMinutes(summary.worked_minutes)]
            ].forEach(([label, value]) => {
                const card = ui.element("div", {
                    className: "panel metric-card"
                });

                card.append(
                    ui.element("span", {}, label),
                    ui.element(
                        "strong",
                        {},
                        value === undefined || value === null ? "—" : value
                    )
                );

                stats.append(card);
            });

            updateOverviewSummary(summary);

            const columns = [
                {
                    key: "date",
                    label: "Date",
                    render: (row) => ui.formatDate(row.date)
                },
                { key: "come_in", label: "Check in" },
                { key: "get_out", label: "Check out" },
                { key: "break_minutes", label: "Break (min)" },
                {
                    key: "status",
                    label: "Status",
                    render: (row) => ui.badge(row.status)
                },
                {
                    key: "verification_method",
                    label: "Verified by"
                }
            ];

            if (canCorrectAttendance()) {
                columns.push({
                    key: "actions",
                    label: "Actions",
                    render: (row) =>
                        ui.iconButton(
                            "correct",
                            `Correct attendance for ${person.name || "employee"}`,
                            () => openAttendanceEdit(row)
                        )
                });
            }

            ui.table(
                container,
                columns,
                attendance.data,
                "No attendance records are available for this month."
            );

        } catch (error) {
            updateOverviewSummary(null);

            container.replaceChildren(
                ui.element(
                    "div",
                    {
                        className: "notice notice-error",
                        role: "alert"
                    },
                    ui.explainError(error)
                )
            );
        }
    }

    /* =========================================
       LEAVE HISTORY
    ========================================= */

    async function loadLeaveHistory() {
        const container = root.querySelector("[data-profile-leave]");
        const pager = root.querySelector("[data-profile-leave-pagination]");

        if (!container) {
            console.error(
                "Missing [data-profile-leave] container in the Leave panel."
            );
            return;
        }

        container.replaceChildren(
            ui.element(
                "div",
                { className: "loading-state" },
                "Loading leave history…"
            )
        );

        if (pager) {
            pager.replaceChildren();
        }

        try {
            const response = await api.get(
                `/leave-requests/users/${encodeURIComponent(userId)}/leave-requests${api.queryString({
                    page: leavePage
                })}`
            );

            const result = ui.normalizePage(response);

            const rows = result.data || [];

            const columns = [
                {
                    key: "leave_type",
                    label: "Leave type",
                    render: (row) =>
                        row.leave_type === "medical" ? "Medical" : "Normal"
                },
                {
                    key: "leave_kind",
                    label: "Leave kind",
                    render: (row) =>
                        row.leave_kind === "full_day" ? "Full day" : "Early leave"
                },
                {
                    key: "start_date",
                    label: "Start date",
                    render: (row) => ui.formatDate(row.start_date)
                },
                {
                    key: "end_date",
                    label: "End date",
                    render: (row) =>
                        row.end_date ? ui.formatDate(row.end_date) : "—"
                },
                {
                    key: "amount",
                    label: "Days"
                },
                {
                    key: "status",
                    label: "Status",
                    render: (row) => ui.badge(row.status)
                },
                {
                    key: "created_at",
                    label: "Requested",
                    render: (row) => ui.formatDate(row.created_at)
                }
            ];

            ui.table(
                container,
                columns,
                rows,
                "No leave requests were found for this employee."
            );

            if (pager) {
                ui.pagination(
                    pager,
                    result,
                    leavePage,
                    (next) => {
                        leavePage = next;
                        loadLeaveHistory();
                    }
                );
            }

        } catch (error) {
            container.replaceChildren(
                ui.element(
                    "div",
                    {
                        className: "notice notice-error",
                        role: "alert"
                    },
                    ui.explainError(error)
                )
            );
        }
    }

    /* =========================================
       WARNINGS AND STRIKES
    ========================================= */

    async function loadDiscipline(kind) {
        const container = root.querySelector(
            kind === "warnings"
                ? "[data-profile-warnings]"
                : "[data-profile-strikes]"
        );

        const pager = root.querySelector(
            kind === "warnings"
                ? "[data-profile-warnings-pagination]"
                : "[data-profile-strikes-pagination]"
        );

        container.replaceChildren(
            ui.element(
                "div",
                { className: "loading-state" },
                `Loading ${kind}…`
            )
        );

        try {
            const result = ui.normalizePage(
                await api.get(
                    `/${kind}${api.queryString({
                        user_id: userId,
                        page: disciplinePage
                    })}`
                )
            );

            const rows = result.data.map((row) =>
                Object.assign({}, row, {
                    person_name:
                        (row.user && row.user.name) || "—"
                })
            );

            const cols = kind === "warnings"
                ? [
                    { key: "reason", label: "Reason" },
                    {
                        key: "created_at",
                        label: "Date",
                        render: (row) => ui.formatDate(row.created_at)
                    },
                    {
                        key: "issuer",
                        label: "Issued by",
                        render: (row) => row.issuer && row.issuer.name
                    },
                    {
                        key: "status",
                        label: "Status",
                        render: (row) => ui.badge(row.status)
                    }
                ]
                : [
                    { key: "reason", label: "Reason" },
                    {
                        key: "created_at",
                        label: "Date",
                        render: (row) => ui.formatDate(row.created_at)
                    },
                    {
                        key: "penalty_amount",
                        label: "Recorded amount"
                    },
                    {
                        key: "status",
                        label: "Status",
                        render: (row) => ui.badge(row.status)
                    }
                ];

            ui.table(
                container,
                cols,
                rows,
                `No ${kind} were returned for this employee.`
            );

            ui.pagination(
                pager,
                result,
                disciplinePage,
                (next) => {
                    disciplinePage = next;
                    loadDiscipline(kind);
                }
            );

        } catch (error) {
            container.replaceChildren(
                ui.element(
                    "div",
                    {
                        className: "notice notice-error",
                        role: "alert"
                    },
                    ui.explainError(error)
                )
            );
        }
    }

    /* =========================================
       RESET FACE ENROLLMENT POPUP
    ========================================= */

    function openResetFaceDialog() {
        if (!person || !canManageFace() || !person.face_enrolled_at || faceResetting) {
            return;
        }

        resetFaceFeedback.textContent = "";
        resetFaceFeedback.removeAttribute("role");

        resetFaceEmployee.textContent = person.name || "this employee";

        confirmResetFaceButton.hidden = false;
        confirmResetFaceButton.disabled = false;
        confirmResetFaceButton.textContent = "Reset enrollment";

        resetFaceDialog.querySelectorAll("[data-close-reset-face]").forEach((button) => {
            button.disabled = false;
            button.textContent = button.classList.contains("icon-button")
                ? "×"
                : "Cancel";
        });

        resetFaceDialog.showModal();
    }

    async function confirmFaceReset() {
        if (
            faceResetting ||
            !person ||
            !canManageFace() ||
            !person.face_enrolled_at
        ) {
            return;
        }

        faceResetting = true;

        resetFaceFeedback.textContent = "";
        resetFaceFeedback.removeAttribute("role");

        ui.setBusy(confirmResetFaceButton, true, "Resetting…");

        resetFaceDialog.querySelectorAll("[data-close-reset-face]").forEach((button) => {
            button.disabled = true;
        });

        updateFaceResetAvailability();

        try {
            const result = await api.request(
                `/users/${encodeURIComponent(userId)}/face-profile/reset`,
                { method: "POST" }
            );

            // Update the local employee record after the API confirms success.
            person.face_enrolled_at = null;

            // Update the enrollment status on the profile.
            root.querySelector("[data-face-state]").textContent = "Not enrolled.";

            // Disable reset because the employee is no longer enrolled.
            updateFaceResetAvailability();

            resetFaceFeedback.textContent =
                (result && result.message) ||
                "Face enrollment was reset successfully. The employee can register their face again.";

            resetFaceFeedback.setAttribute("role", "status");

            // Keep the popup open so the success message is visible.
            confirmResetFaceButton.hidden = true;

            resetFaceDialog.querySelectorAll("[data-close-reset-face]").forEach((button) => {
                button.disabled = false;

                if (!button.classList.contains("icon-button")) {
                    button.textContent = "Close";
                }
            });

        } catch (error) {
            resetFaceFeedback.textContent = ui.explainError(error);
            resetFaceFeedback.setAttribute("role", "alert");

            resetFaceDialog.querySelectorAll("[data-close-reset-face]").forEach((button) => {
                button.disabled = false;
            });

        } finally {
            faceResetting = false;

            ui.setBusy(confirmResetFaceButton, false);

            updateFaceResetAvailability();
        }
    }

    function openPasswordResetDialog() {
        if (!person || !canManagePassword() || passwordResetting) return;

        passwordResetFeedback.textContent = "";
        passwordResetFeedback.removeAttribute("role");
        passwordResetEmployee.textContent = person.name || "this employee";
        confirmPasswordResetButton.hidden = false;
        confirmPasswordResetButton.disabled = false;
        confirmPasswordResetButton.textContent = "Send reset email";
        passwordResetDialog.querySelectorAll("[data-close-password-reset]").forEach((button) => {
            button.disabled = false;
        });
        passwordResetDialog.showModal();
    }

    async function confirmPasswordReset() {
        if (!person || !canManagePassword() || passwordResetting) return;

        passwordResetting = true;
        passwordResetFeedback.textContent = "";
        passwordResetFeedback.removeAttribute("role");
        ui.setBusy(confirmPasswordResetButton, true, "Sending…");
        passwordResetDialog.querySelectorAll("[data-close-password-reset]").forEach((button) => {
            button.disabled = true;
        });
        updatePasswordResetAvailability();

        try {
            const result = await api.request(
                `/users/${encodeURIComponent(userId)}/password-reset-email`,
                { method: "POST" }
            );
            passwordResetFeedback.textContent =
                (result && result.message) || "Password reset instructions were emailed.";
            passwordResetFeedback.setAttribute("role", "status");
            confirmPasswordResetButton.hidden = true;
            passwordResetDialog.querySelectorAll("[data-close-password-reset]").forEach((button) => {
                button.disabled = false;
                if (!button.classList.contains("icon-button")) button.textContent = "Close";
            });
        } catch (error) {
            passwordResetFeedback.textContent = ui.explainError(error);
            passwordResetFeedback.setAttribute("role", "alert");
            passwordResetDialog.querySelectorAll("[data-close-password-reset]").forEach((button) => {
                button.disabled = false;
            });
        } finally {
            passwordResetting = false;
            ui.setBusy(confirmPasswordResetButton, false);
            updatePasswordResetAvailability();
        }
    }

    /* =========================================
       EVENT LISTENERS
    ========================================= */

    root.querySelectorAll("[data-profile-tab]").forEach((button) => {
        button.addEventListener("click", () => {
            showTab(button.dataset.profileTab, true);
        });

        button.addEventListener("keydown", (event) => {
            const tabs = Array.from(
                root.querySelectorAll("[data-profile-tab]")
            );

            const index = tabs.indexOf(button);
            let next = index;

            if (event.key === "ArrowRight" || event.key === "ArrowDown") {
                next = (index + 1) % tabs.length;
            } else if (
                event.key === "ArrowLeft" ||
                event.key === "ArrowUp"
            ) {
                next = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === "Home") {
                next = 0;
            } else if (event.key === "End") {
                next = tabs.length - 1;
            } else {
                return;
            }

            event.preventDefault();

            tabs[next].focus();
            showTab(tabs[next].dataset.profileTab, true);
        });
    });

    window.addEventListener("popstate", restoreTabFromAddress);

    root.querySelector("[data-load-attendance]")
        .addEventListener("click", loadAttendance);

    editButton.addEventListener("click", openProfileEdit);

    editForm.elements.role.addEventListener(
        "change",
        updateEditRoleFields
    );

    editForm.elements.department_id.addEventListener(
        "change",
        updateEditRoleFields
    );

    root.querySelectorAll("[data-close-profile-edit]").forEach((button) => {
        button.addEventListener("click", () => editDialog.close());
    });

    // Open the styled face reset confirmation popup.
    if (resetFaceButton) {
        resetFaceButton.addEventListener("click", openResetFaceDialog);
    }

    // Confirm the reset through the existing API.
    if (confirmResetFaceButton) {
        confirmResetFaceButton.addEventListener("click", confirmFaceReset);
    }

    // Close the reset popup using its close and cancel buttons.
    resetFaceDialog.querySelectorAll("[data-close-reset-face]").forEach((button) => {
        button.addEventListener("click", () => {
            if (!faceResetting) {
                resetFaceDialog.close();
            }
        });
    });

    if (passwordResetButton) {
        passwordResetButton.addEventListener("click", openPasswordResetDialog);
    }
    if (confirmPasswordResetButton) {
        confirmPasswordResetButton.addEventListener("click", confirmPasswordReset);
    }
    if (passwordResetDialog) {
        passwordResetDialog.querySelectorAll("[data-close-password-reset]").forEach((button) => {
            button.addEventListener("click", () => {
                if (!passwordResetting) passwordResetDialog.close();
            });
        });
    }

    /* =========================================
       SAVE EMPLOYEE PROFILE
    ========================================= */

    editForm.addEventListener("submit", async (event) => {
        event.preventDefault();

        if (
            profileSaving ||
            !currentUserCanEdit() ||
            !editForm.reportValidity()
        ) {
            return;
        }

        const isOwnProfile = isSelf(person);

        const raw = isOwnProfile
            ? {
                phone: editForm.elements.phone.value.trim(),
                address: editForm.elements.address.value.trim()
            }
            : cleanEditBody(ui.formData(editForm));

        const body = changedEditFields(raw);

        if (!Object.keys(body).length) {
            editFeedback.textContent = "No changes to save.";
            editFeedback.setAttribute("role", "status");
            return;
        }

        const submitButton = editForm.querySelector(
            'button[type="submit"]'
        );

        profileSaving = true;

        editFeedback.textContent = "";

        ui.setBusy(submitButton, true, "Saving…");

        try {
            await api.put(
                `/user/users/${encodeURIComponent(person.id)}`,
                body
            );

            editDialog.close();

            ui.notify("Employee record updated.");

            await loadProfile();

        } catch (error) {
            editFeedback.textContent = ui.explainError(error);
            editFeedback.setAttribute("role", "alert");

        } finally {
            profileSaving = false;
            ui.setBusy(submitButton, false);
        }
    });

    /* =========================================
       ATTENDANCE CORRECTION
    ========================================= */

    root.querySelectorAll("[data-close-attendance-edit]").forEach((button) => {
        button.addEventListener("click", () => attendanceDialog.close());
    });

    attendanceForm.addEventListener("submit", async (event) => {
        event.preventDefault();

        if (
            !selectedAttendance ||
            !canCorrectAttendance() ||
            !attendanceForm.reportValidity()
        ) {
            return;
        }

        const body = {
            come_in: toApiDateTime(attendanceForm.elements.come_in.value),
            get_out: toApiDateTime(attendanceForm.elements.get_out.value),
            break_minutes: Number(attendanceForm.elements.break_minutes.value),
            edit_reason: attendanceForm.elements.edit_reason.value.trim()
        };

        if (attendanceForm.elements.status.value) {
            body.status = attendanceForm.elements.status.value;
        }

        const submitButton = attendanceForm.querySelector(
            'button[type="submit"]'
        );

        ui.setBusy(submitButton, true, "Saving…");
        attendanceFeedback.textContent = "";

        try {
            await api.put(
                `/attendance/${encodeURIComponent(selectedAttendance.id)}`,
                body
            );

            attendanceDialog.close();

            ui.notify("Attendance correction saved.");

            await loadAttendance();

        } catch (error) {
            attendanceFeedback.textContent = ui.explainError(error);
            attendanceFeedback.setAttribute("role", "alert");

        } finally {
            ui.setBusy(submitButton, false);
        }
    });

    /* =========================================
       INITIALIZE PAGE
    ========================================= */

    const now = new Date();

    root.querySelector("#profile-month").value =
        `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}`;

    showTab(
        window.location.hash.replace(/^#/, "") || "overview",
        false
    );

    loadProfile();

})();
