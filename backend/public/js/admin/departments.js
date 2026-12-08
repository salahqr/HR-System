
(function () {
    "use strict";

    const api = window.TerviqApi;
    const ui = window.TerviqUI;
    const root = document.querySelector("[data-departments-page]");

    if (!root) return;

    const table = root.querySelector("[data-departments-table]");
    const pager = root.querySelector("[data-departments-pagination]");
    const dialog = root.querySelector("[data-department-dialog]");
    const viewDialog = root.querySelector("[data-department-view]");
    const viewContent = root.querySelector("[data-department-view-content]");
    const form = root.querySelector("[data-department-form]");
    const head = root.querySelector("#department-head");
    const headSearch = root.querySelector("#department-head-search");
    const activeField = root.querySelector("[data-department-active-field]");

    const statusInput = form.elements.is_active;
    const statusText = root.querySelector("[data-status-text]");
    const statusHelp = root.querySelector("[data-status-help]");

    let editingDepartment = null;
    let page = 1;
    let delay = 0;
    let headSearchDelay = 0;
    let headSearchRequest = 0;

    const DAYS = [
        ["mon", "M", "Monday"],
        ["tue", "T", "Tuesday"],
        ["wed", "W", "Wednesday"],
        ["thu", "T", "Thursday"],
        ["fri", "F", "Friday"],
        ["sat", "S", "Saturday"],
        ["sun", "S", "Sunday"]
    ];

    /* =========================================
       DEPARTMENT DISPLAY HELPERS
    ========================================= */

    function dayPills(days) {
        const active = Array.isArray(days)
            ? days.map((day) => String(day).slice(0, 3).toLowerCase())
            : [];

        const wrap = ui.element("div", {
            className: "day-pills"
        });

        wrap.setAttribute("role", "img");
        wrap.setAttribute(
            "aria-label",
            `Working days: ${active.join(", ") || "none"}`
        );

        DAYS.forEach(([key, letter, full]) => {
            const pill = ui.element(
                "span",
                {
                    className: `day-pill${active.includes(key) ? " is-on" : ""}`
                },
                letter
            );

            pill.title = full;
            wrap.append(pill);
        });

        return wrap;
    }

    function departmentCell(row) {
        const cell = ui.element("div", {
            className: "dept-cell"
        });

        const text = ui.element("div", {
            className: "dept-cell-text"
        });

        text.append(
            ui.element("strong", {}, row.name || "—")
        );

        if (row.timezone) {
            text.append(
                ui.element("small", {}, row.timezone)
            );
        }

        cell.append(
            ui.element(
                "span",
                {
                    className: "dept-mark",
                    "aria-hidden": "true"
                },
                ui.initials(row.name)
            ),
            text
        );

        return cell;
    }

    function headCell(row) {
        if (!row.head || !row.head.name) {
            return ui.element(
                "span",
                {
                    className: "dept-muted"
                },
                "Unassigned"
            );
        }

        const cell = ui.element("div", {
            className: "head-cell"
        });

        cell.append(
            ui.element(
                "span",
                {
                    className: "head-avatar",
                    "aria-hidden": "true"
                },
                ui.initials(row.head.name)
            ),
            ui.element("span", {}, row.head.name)
        );

        return cell;
    }

    function renderDepartmentView(department) {
        const wrap = ui.element("div", {
            className: "dept-view"
        });

        const archived = !!department.archived_at ||
            department.is_active === false;

        const hero = ui.element("div", {
            className: "dept-view-hero"
        });

        const heroText = ui.element("div", {});

        heroText.append(
            ui.element("h3", {}, department.name || "Department"),
            ui.element(
                "p",
                {},
                department.head && department.head.name
                    ? `Led by ${department.head.name}`
                    : "No head assigned"
            )
        );

        hero.append(
            ui.element(
                "span",
                {
                    className: "dept-mark dept-mark-lg",
                    "aria-hidden": "true"
                },
                ui.initials(department.name)
            ),
            heroText,
            ui.element(
                "span",
                {
                    className: `dept-chip ${archived ? "is-archived" : "is-active"}`
                },
                archived ? "Archived" : "Active"
            )
        );

        const stats = ui.element("div", {
            className: "dept-view-stats"
        });

        [
            ["Team members", department.users_count ?? "—"],
            [
                "Workday starts",
                String(department.work_start_time || "").slice(0, 5) || "—"
            ],
            [
                "Grace period",
                department.grace_period_minutes === undefined
                    ? "—"
                    : `${department.grace_period_minutes} min`
            ]
        ].forEach(([label, value]) => {
            const card = ui.element("div", {
                className: "dept-stat"
            });

            card.append(
                ui.element("span", {}, label),
                ui.element("strong", {}, String(value))
            );

            stats.append(card);
        });

        const schedule = ui.element("div", {
            className: "dept-view-schedule"
        });

        const daysBox = ui.element("div", {
            className: "detail-item"
        });

        daysBox.append(
            ui.element("span", {}, "Working days"),
            dayPills(department.working_days)
        );

        const zoneBox = ui.element("div", {
            className: "detail-item"
        });

        zoneBox.append(
            ui.element("span", {}, "Timezone"),
            ui.element("strong", {}, department.timezone || "—")
        );

        schedule.append(daysBox, zoneBox);
        wrap.append(hero, stats, schedule);

        return wrap;
    }

    /* =========================================
       STATUS SYNCHRONIZATION
    ========================================= */

    function syncStatus() {
        if (!statusInput) return;

        const on = statusInput.checked;

        if (statusText) {
            statusText.textContent = on ? "Active" : "Archived";
        }

        if (statusHelp) {
            statusHelp.textContent = on
                ? "Active departments can have a head and team members."
                : "Archiving removes the department head. It only works if the department has no active members.";
        }

        if (head) {
            head.disabled = !on;
        }

        if (headSearch) {
            headSearch.disabled = !on;
        }
    }

    if (statusInput) {
        statusInput.addEventListener("change", syncStatus);
    }

    /* =========================================
       LOAD DEPARTMENT HEADS
    ========================================= */

    async function loadHeads(search = "") {
        const requestId = ++headSearchRequest;

        const previousId = head.value;

        const previousOption = previousId && head.selectedOptions[0]
            ? head.selectedOptions[0].cloneNode(true)
            : null;

        head.replaceChildren(
            ui.element(
                "option",
                { value: "" },
                "Loading active accounts…"
            )
        );

        try {
            const result = ui.normalizePage(
                await api.get(
                    `/user/users${api.queryString({
                        name: search || undefined,
                        status: "active",
                        per_page: 100
                    })}`
                )
            );

            if (requestId !== headSearchRequest) return [];

            const activeCandidates = result.data.filter(
                (user) => !user.archived_at
            );

            head.replaceChildren(
                ui.element(
                    "option",
                    { value: "" },
                    "No head assigned"
                )
            );

            activeCandidates.forEach((user) => {
                const role = String(user.role || "employee")
                    .replaceAll("_", " ");

                const details = [
                    user.job_title,
                    user.department_name,
                    role
                ].filter(Boolean);

                const label = details.length
                    ? `${user.name} · ${details.join(" · ")}`
                    : user.name;

                head.append(
                    ui.element(
                        "option",
                        { value: user.id },
                        label
                    )
                );
            });

            if (previousId) {
                if (
                    !activeCandidates.some(
                        (user) => String(user.id) === String(previousId)
                    ) &&
                    previousOption
                ) {
                    head.append(previousOption);
                }

                head.value = previousId;
            }

            if (!activeCandidates.length && !previousId) {
                head.replaceChildren(
                    ui.element(
                        "option",
                        { value: "" },
                        "No active accounts match this search"
                    )
                );
            }

            return activeCandidates;
        } catch (error) {
            if (requestId !== headSearchRequest) return [];

            head.replaceChildren(
                ui.element(
                    "option",
                    { value: "" },
                    "Could not load active accounts"
                )
            );

            throw error;
        }
    }

    /* =========================================
       TABLE ACTIONS
    ========================================= */

    function renderActions(row) {
        const actions = ui.element("div", {
            className: "table-actions"
        });

        actions.append(
            ui.iconButton(
                "view",
                `View ${row.name || "department"}`,
                (event) => viewDepartment(row, event.currentTarget)
            )
        );

        const current = window.TerviqSession &&
            window.TerviqSession.user;

        if (current && ["admin", "hr"].includes(current.role)) {
            const label = current.role === "hr"
                ? `Update head for ${row.name || "department"}`
                : `Edit ${row.name || "department"}`;

            actions.append(
                ui.iconButton(
                    "edit",
                    label,
                    (event) => editDepartment(row, event.currentTarget)
                )
            );
        }

        return actions;
    }

    /* =========================================
       VIEW DEPARTMENT
    ========================================= */

    async function viewDepartment(row, button) {
        if (button) {
            ui.setBusy(button, true, "Loading…");
        }

        viewContent.replaceChildren(
            ui.element(
                "div",
                { className: "loading-state" },
                "Loading department…"
            )
        );

        viewDialog.showModal();

        try {
            const response = await api.get(
                `/departments/${encodeURIComponent(row.id)}`
            );

            const department = response &&
                (response.department || response.data || response);

            viewContent.replaceChildren(
                renderDepartmentView(department)
            );
        } catch (error) {
            viewContent.replaceChildren(
                ui.element(
                    "div",
                    {
                        className: "notice notice-error",
                        role: "alert"
                    },
                    ui.explainError(error)
                )
            );
        } finally {
            if (button) {
                ui.setBusy(button, false);
            }
        }
    }

    /* =========================================
       EDIT DEPARTMENT
    ========================================= */

    async function editDepartment(row, button) {
        if (button) {
            ui.setBusy(button, true, "Loading…");
        }

        try {
            const response = await api.get(
                `/departments/${encodeURIComponent(row.id)}`
            );

            const department = response &&
                (response.department || response.data || response);

            editingDepartment = department;

            form.reset();

            form.querySelector("[data-form-feedback]").textContent = "";

            root.querySelector(
                "[data-department-dialog-title]"
            ).textContent = `Edit ${department.name}`;

            root.querySelector(
                "[data-department-submit-label]"
            ).textContent =
                window.TerviqSession?.user?.role === "hr"
                    ? "Save department head"
                    : "Save department";

            configureDepartmentFields();

            activeField.hidden =
                window.TerviqSession?.user?.role !== "admin";

            form.elements.name.value = department.name || "";

            form.elements.work_start_time.value =
                String(department.work_start_time || "").slice(0, 5);

            form.elements.grace_period_minutes.value =
                department.grace_period_minutes ?? 0;

            form.elements.timezone.value =
                department.timezone || "";

            form.elements.is_active.checked =
                !department.archived_at &&
                department.is_active !== false;

            form.querySelectorAll(
                'input[name="working_days"]'
            ).forEach((input) => {
                input.checked =
                    Array.isArray(department.working_days) &&
                    department.working_days.includes(input.value);
            });

            headSearch.value = "";

            const candidates = await loadHeads("");

            const currentHead = department.head || null;

            if (
                currentHead &&
                !candidates.some(
                    (user) => String(user.id) === String(currentHead.id)
                )
            ) {
                head.append(
                    ui.element(
                        "option",
                        { value: currentHead.id },
                        `${currentHead.name} · current department head`
                    )
                );
            }

            head.value =
                (currentHead && currentHead.id) ||
                department.head_id ||
                "";

            syncStatus();
            dialog.showModal();
        } catch (error) {
            ui.notify(ui.explainError(error), true);
        } finally {
            if (button) {
                ui.setBusy(button, false);
            }
        }
    }

    /* =========================================
       FORM PERMISSIONS
    ========================================= */

    function configureDepartmentFields() {
        const isAdmin =
            window.TerviqSession?.user?.role === "admin";

        root.querySelectorAll(
            "[data-department-admin-field]"
        ).forEach((field) => {
            field.hidden =
                !isAdmin ||
                (field === activeField && !editingDepartment);

            field.querySelectorAll(
                "input, select, textarea"
            ).forEach((control) => {
                control.disabled = !isAdmin;
            });
        });

        const name = form.elements.name;

        if (name) {
            name.required = isAdmin;
        }

        const startTime = form.elements.work_start_time;

        if (startTime) {
            startTime.required = isAdmin;
        }

        const grace = form.elements.grace_period_minutes;

        if (grace) {
            grace.required = isAdmin;
        }

        const timezone = form.elements.timezone;

        if (timezone) {
            timezone.required = isAdmin;
        }
    }

    /* =========================================
       LOAD DEPARTMENTS
    ========================================= */

    async function load() {
        if (
            window.TerviqSessionReady &&
            !(await window.TerviqSessionReady)
        ) {
            return;
        }

        const current = window.TerviqSession &&
            window.TerviqSession.user;

        const createButton = root.querySelector(
            "[data-open-department]"
        );

        if (createButton) {
            createButton.hidden =
                !current || !["admin", "hr"].includes(current.role);
        }

        table.replaceChildren(
            ui.element(
                "div",
                { className: "loading-state" },
                "Loading departments…"
            )
        );

        try {
            const query = {
                name: root.querySelector("#department-search").value.trim(),
                status: root.querySelector("#department-status").value,
                page,
                per_page: 10
            };

            const result = ui.normalizePage(
                await api.get(
                    `/departments${api.queryString(query)}`
                )
            );

            ui.table(
                table,
                [
                    {
                        key: "name",
                        label: "Department",
                        render: departmentCell
                    },
                    {
                        key: "head",
                        label: "Head",
                        render: headCell
                    },
                    {
                        key: "users_count",
                        label: "Team",
                        render: (row) =>
                            ui.element(
                                "span",
                                { className: "team-count" },
                                String(row.users_count ?? 0)
                            )
                    },
                    {
                        key: "work_start_time",
                        label: "Starts",
                        render: (row) =>
                            String(row.work_start_time || "").slice(0, 5) || "—"
                    },
                    {
                        key: "working_days",
                        label: "Working days",
                        render: (row) => dayPills(row.working_days)
                    },
                    {
                        key: "is_active",
                        label: "Status",
                        render: (row) =>
                            ui.badge(
                                row.is_active === false || row.archived_at
                                    ? "archived"
                                    : "active"
                            )
                    },
                    {
                        key: "actions",
                        label: "Actions",
                        render: renderActions
                    }
                ],
                result.data,
                "No departments match these filters."
            );

            ui.pagination(
                pager,
                result,
                page,
                (next) => {
                    page = next;
                    load();
                }
            );
        } catch (error) {
            table.replaceChildren(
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
       CREATE DEPARTMENT
    ========================================= */

    const createButton = root.querySelector(
        "[data-open-department]"
    );

    if (createButton) {
        createButton.addEventListener("click", async () => {
            editingDepartment = null;

            form.reset();
            headSearch.value = "";

            form.querySelector("[data-form-feedback]").textContent = "";

            activeField.hidden = true;

            root.querySelector(
                "[data-department-dialog-title]"
            ).textContent = "Create department";

            root.querySelector(
                "[data-department-submit-label]"
            ).textContent = "Create department";

            root.querySelector(
                "[data-department-head-help]"
            ).textContent =
                "Any active account can lead a department, including someone already assigned to another department.";

            configureDepartmentFields();
            syncStatus();

            try {
                await loadHeads();
            } catch (error) {
                ui.notify(
                    `Active accounts could not be loaded: ${ui.explainError(error)}`,
                    true
                );
            }

            dialog.showModal();
        });
    }

    /* =========================================
       DIALOG CONTROLS
    ========================================= */

    root.querySelectorAll(
        "[data-close-dialog]"
    ).forEach((button) => {
        button.addEventListener("click", () => {
            dialog.close();
        });
    });

    root.querySelectorAll(
        "[data-close-view]"
    ).forEach((button) => {
        button.addEventListener("click", () => {
            viewDialog.close();
        });
    });

    /* =========================================
       SEARCH AND FILTERS
    ========================================= */

    root.querySelector(
        "#department-search"
    ).addEventListener("input", () => {
        window.clearTimeout(delay);

        delay = window.setTimeout(() => {
            page = 1;
            load();
        }, 280);
    });

    root.querySelector(
        "#department-status"
    ).addEventListener("change", () => {
        page = 1;
        load();
    });

    /* =========================================
       DEPARTMENT HEAD SEARCH
    ========================================= */

    headSearch.addEventListener("input", () => {
        window.clearTimeout(headSearchDelay);

        form.querySelector(
            "[data-form-feedback]"
        ).textContent = "";

        headSearchDelay = window.setTimeout(async () => {
            try {
                await loadHeads(headSearch.value.trim());
            } catch (error) {
                form.querySelector(
                    "[data-form-feedback]"
                ).textContent =
                    `Active accounts could not be searched: ${ui.explainError(error)}`;
            }
        }, 220);
    });

    /* =========================================
       CREATE / UPDATE SUBMISSION
    ========================================= */

    form.addEventListener("submit", async (event) => {
        event.preventDefault();

        if (!form.reportValidity()) {
            return;
        }

        const data = new FormData(form);

        const isAdmin =
            window.TerviqSession?.user?.role === "admin";

        const days = data.getAll("working_days");

        if (isAdmin && !days.length) {
            form.querySelector(
                "[data-form-feedback]"
            ).textContent = "Choose at least one working day.";

            return;
        }

        const payload = isAdmin
            ? {
                name: data.get("name").trim(),
                work_start_time: data.get("work_start_time"),
                grace_period_minutes: Number(
                    data.get("grace_period_minutes")
                ),
                working_days: days,
                timezone: data.get("timezone").trim()
            }
            : {};

        if (editingDepartment && isAdmin) {
            payload.head_id = data.get("head_id") || null;
            payload.is_active = form.elements.is_active.checked;
        } else if (editingDepartment) {
            payload.head_id = data.get("head_id") || null;
        } else if (data.get("head_id")) {
            payload.head_id = data.get("head_id");
        }

        const button = form.querySelector(
            'button[type="submit"]'
        );

        ui.setBusy(
            button,
            true,
            editingDepartment ? "Saving…" : "Creating…"
        );

        try {
            if (editingDepartment) {
                await api.put(
                    `/departments/${encodeURIComponent(editingDepartment.id)}`,
                    payload
                );
            } else {
                await api.post("/departments", payload);
            }

            dialog.close();

            ui.notify(
                editingDepartment
                    ? "Department updated."
                    : "Department created."
            );

            editingDepartment = null;
            page = 1;

            await load();
        } catch (error) {
            form.querySelector(
                "[data-form-feedback]"
            ).textContent = ui.explainError(error);
        } finally {
            ui.setBusy(button, false);
        }
    });

    /* =========================================
       INITIAL LOAD
    ========================================= */

    load();

    const requestedCreate = new URLSearchParams(window.location.search).get("create") === "1";
    if (requestedCreate && createButton) {
        Promise.resolve(window.TerviqSessionReady).then((ready) => {
            const current = window.TerviqSession && window.TerviqSession.user;
            if (ready === false || !current || !["admin", "hr"].includes(current.role)) return;
            createButton.click();
            const nextUrl = new URL(window.location.href);
            nextUrl.searchParams.delete("create");
            window.history.replaceState({}, "", nextUrl);
        });
    }

})();
