(function () {
    "use strict";

    const root = document.querySelector("[data-hr-dashboard]");
    if (!root) return;

    const api = window.TerviqApi;
    const ui = window.TerviqUI;

    /* ======================= 1. HELPERS ======================= */

    function node(tag, props = {}, children = []) {
        const el = ui.element(tag, props);
        el.append(
            ...[].concat(children).filter((c) => c !== null && c !== undefined),
        );
        return el;
    }

    const num = (v) => Number(v) || 0;
    const q = (selector) => root.querySelector(selector);

    function time(value) {
        if (!value) return "—";
        const text = String(value);
        const clock = text.includes("T")
            ? text.split("T")[1]
            : text.includes(" ")
              ? text.split(" ")[1]
              : text;
        return clock.slice(0, 5) || "—";
    }

    function formatStatus(value) {
        return String(value || "pending")
            .replaceAll("_", " ")
            .replace(/\b\w/g, (l) => l.toUpperCase());
    }

    const loadingBox = (text) =>
        node("div", { className: "loading-state" }, text);

    const emptyBox = (title, text) =>
        node("div", { className: "empty-state" }, [
            node("strong", {}, title),
            node("p", {}, text),
        ]);

    function errorBox(text, retry) {
        const button = node(
            "button",
            { type: "button", className: "button button-secondary hr-retry" },
            "Try again",
        );
        button.addEventListener("click", retry);
        return node(
            "div",
            { className: "notice notice-error", role: "alert" },
            [
                node("strong", {}, "Could not load this section"),
                node("p", {}, text),
                button,
            ],
        );
    }

    function patch(path, body) {
        return typeof api.patch === "function"
            ? api.patch(path, body)
            : api.request(path, { method: "PATCH", body });
    }

    function routeFor(templateKey, id) {
        return (root.dataset[templateKey] || "").replace(
            "__TERVIQ_ID__",
            encodeURIComponent(id),
        );
    }

    const shortDate = (value) => {
        const date = new Date(`${String(value || "").slice(0, 10)}T00:00:00`);
        return Number.isNaN(date.getTime())
            ? ui.formatDate(value)
            : new Intl.DateTimeFormat("en", {
                  month: "short",
                  day: "numeric",
              }).format(date);
    };

    /* ======================= 2. SECTION FACTORY ======================= */

    const sections = {};

    function defineSection(name, config) {
        const el = q(`[data-section="${name}"]`);
        if (!el) return null;

        const section = {
            name,
            el,
            body: el.querySelector("[data-body]"),
            pager: el.querySelector("[data-pager]"),
            page: 1,
            filters: {},
            data: null,
            loaded: false,
        };

        section.load = async function () {
            section.loaded = true;
            section.body.replaceChildren(
                loadingBox(config.loadingText || "Loading…"),
            );
            if (section.pager) section.pager.replaceChildren();
            try {
                const data = await config.fetch(section);
                section.data = data;
                config.render(data, section);
                if (config.paged && section.pager) {
                    ui.pagination(section.pager, data, section.page, (next) => {
                        section.page = next;
                        section.load();
                    });
                }
            } catch (error) {
                section.body.replaceChildren(
                    errorBox(ui.explainError(error), section.load),
                );
            }
        };

        sections[name] = section;
        return section;
    }

    function showAccessState(text) {
        Object.values(sections).forEach((s) => {
            s.body.replaceChildren(
                node(
                    "div",
                    { className: "notice notice-error", role: "alert" },
                    text,
                ),
            );
            if (s.pager) s.pager.replaceChildren();
        });
        q("[data-kpis]")?.replaceChildren();
    }

    /* ======================= 3. OVERVIEW (GET /hr/reports/hr-summary) ======================= */

    function normalizeReport(raw) {
        const r = raw || {};
        return {
            headcount: num(r.headcount),
            today: {
                present: num(r.today?.present),
                late: num(r.today?.late),
                absent: num(r.today?.absent),
                on_leave: num(r.today?.on_leave),
            },
            discipline: {
                warnings: num(r.discipline?.warnings),
                strikes: num(r.discipline?.strikes),
            },
            trend: Array.isArray(r.trend)
                ? r.trend.map((d) => ({
                      date: d.date,
                      present: num(d.present),
                      late: num(d.late),
                      absent: num(d.absent),
                  }))
                : [],
        };
    }

    function attendanceRate(r) {
        if (!r.headcount) return "—";
        return (
            Math.round(((r.today.present + r.today.late) / r.headcount) * 100) +
            "%"
        );
    }

    function kpiStrip(report) {
        const records = report.discipline.warnings + report.discipline.strikes;
        const metrics = [
            ["Employees", report.headcount, ""],
            ["Present", report.today.present, "good"],
            ["Late", report.today.late, "warn"],
            ["Absent", report.today.absent, "bad"],
            ["On leave", report.today.on_leave, ""],
            ["Active records", records, report.discipline.strikes ? "bad" : ""],
        ];
        return node(
            "div",
            { className: "hr-kpis" },
            metrics.map(([label, value, tone]) =>
                node(
                    "article",
                    { className: `hr-kpi${tone ? ` is-${tone}` : ""}` },
                    [
                        node("span", { className: "hr-kpi-label" }, label),
                        node(
                            "strong",
                            { className: "hr-kpi-value" },
                            value.toLocaleString(),
                        ),
                    ],
                ),
            ),
        );
    }

    function todayCard(report) {
        const t = report.today;
        const total = Math.max(
            1,
            report.headcount,
            t.present + t.late + t.on_leave + t.absent,
        );
        const parts = [
            ["present", "Present", t.present, "var(--present)"],
            ["late", "Late", t.late, "var(--hr-late-chart)"],
            ["leave", "On leave", t.on_leave, "var(--info)"],
            ["absent", "Absent", t.absent, "var(--absent)"],
        ];

        let acc = 0;
        const stops = parts.map(([, , value, color]) => {
            const from = acc;
            acc += (value / total) * 100;
            return `${color} ${from}% ${acc}%`;
        });
        stops.push(`var(--surface) ${acc}% 100%`);

        const donut = node(
            "div",
            {
                className: "hr-donut",
                role: "img",
                "aria-label": `Today: ${t.present} present, ${t.late} late, ${t.on_leave} on leave, ${t.absent} absent, from ${report.headcount} employees.`,
            },
            [
                node("div", { className: "hr-donut-center" }, [
                    node("strong", {}, attendanceRate(report)),
                    node("span", {}, "attendance"),
                ]),
            ],
        );
        donut.style.background = `conic-gradient(${stops.join(", ")})`;

        const legend = node(
            "ul",
            { className: "hr-legend" },
            parts.map(([key, label, value]) =>
                node("li", { className: `key-${key}` }, [
                    node("span", {}, label),
                    node("strong", {}, String(value)),
                    node("small", {}, `${Math.round((value / total) * 100)}%`),
                ]),
            ),
        );

        return node("div", { className: "hr-card-box" }, [
            node("h2", {}, "Today"),
            node(
                "p",
                { className: "hr-sub" },
                `${report.headcount} employees in your scope`,
            ),
            node("div", { className: "hr-today-body" }, [donut, legend]),
        ]);
    }

    function trendCard(trend) {
        if (!trend.length) {
            return node("div", { className: "hr-card-box" }, [
                node("h2", {}, "Attendance trend"),
                node(
                    "p",
                    { className: "hr-sub" },
                    "No attendance trend available yet.",
                ),
            ]);
        }

        const keys = [
            ["present", "Present"],
            ["late", "Late"],
            ["absent", "Absent"],
        ];
        const peak = Math.max(
            1,
            ...trend.map((d) => d.present + d.late + d.absent),
        );
        const step = Math.ceil(peak / 4);
        const top = step * 4;
        const ticks = [4, 3, 2, 1, 0].map((i) => i * step);
        const describe = (d) =>
            `${shortDate(d.date)}: ${d.present} present, ${d.late} late, ${d.absent} absent.`;

        const columns = trend.map((d) => {
            const bar = node("div", {
                className: "hr-chart-bar",
                title: describe(d),
            });
            keys.forEach(([key, label]) => {
                if (!d[key]) return;
                const seg = node("span", {
                    className: `seg seg-${key}`,
                    title: `${label}: ${d[key]}`,
                });
                seg.style.height = `${(d[key] / top) * 100}%`;
                bar.append(seg);
            });
            return node(
                "div",
                {
                    className: "hr-chart-col",
                    role: "listitem",
                    "aria-label": describe(d),
                },
                [
                    bar,
                    node(
                        "span",
                        { className: "hr-chart-label" },
                        shortDate(d.date),
                    ),
                ],
            );
        });

        const axis = node(
            "div",
            { className: "hr-chart-axis", "aria-hidden": "true" },
            ticks.map((t) => node("span", {}, String(t))),
        );
        const grid = node(
            "div",
            { className: "hr-chart-grid", "aria-hidden": "true" },
            ticks.map(() => node("i")),
        );
        const plot = node("div", { className: "hr-chart-plot" }, [
            grid,
            node(
                "div",
                {
                    className: "hr-chart-cols",
                    role: "list",
                    "aria-label": "Daily attendance trend",
                },
                columns,
            ),
        ]);
        const legend = node(
            "div",
            { className: "hr-trend-legend" },
            keys.map(([key, label]) =>
                node("span", { className: `key-${key}` }, label),
            ),
        );

        return node("div", { className: "hr-card-box" }, [
            node("h2", {}, "Attendance trend"),
            node("p", { className: "hr-sub" }, "Last 7 days"),
            node("div", { className: "hr-chart" }, [axis, plot]),
            legend,
        ]);
    }

    const exportButton = q("[data-export]");

    const reports = defineSection("reports", {
        loadingText: "Loading today's numbers…",
        async fetch() {
            return normalizeReport(await api.get("/hr/reports/hr-summary"));
        },
        render(report, section) {
            section.body.replaceChildren(
                todayCard(report),
                trendCard(report.trend),
            );
            q("[data-kpis]")?.replaceChildren(kpiStrip(report));
            if (exportButton) exportButton.disabled = false;
        },
    });

    exportButton?.addEventListener("click", () => {
        const report = reports && reports.data;
        if (!report) return;
        const rows = [
            ["date", "present", "late", "absent"],
            ...report.trend.map((d) => [d.date, d.present, d.late, d.absent]),
        ];
        const blob = new Blob([rows.map((r) => r.join(",")).join("\n")], {
            type: "text/csv",
        });
        const link = document.createElement("a");
        link.href = URL.createObjectURL(blob);
        link.download = `hr-attendance-${new Date().toISOString().slice(0, 10)}.csv`;
        link.click();
        URL.revokeObjectURL(link.href);
    });

    // Refresh reloads the overview and every tab that was already opened.
    q("[data-refresh]")?.addEventListener("click", () =>
        Object.values(sections).forEach(
            (s) => (s.name === "reports" || s.loaded) && s.load(),
        ),
    );

    /* ======================= 4. ATTENDANCE ======================= */

    defineSection("attendance", {
        paged: true,
        loadingText: "Loading attendance…",
        async fetch(s) {
            return ui.normalizePage(
                await api.get(
                    `/attendance${api.queryString({ page: s.page })}`,
                ),
            );
        },
        render(result, s) {
            ui.table(
                s.body,
                [
                    {
                        key: "name",
                        label: "Employee",
                        render: (row) => (row.user && row.user.name) || "—",
                    },
                    {
                        key: "date",
                        label: "Date",
                        render: (row) => ui.formatDate(row.date),
                    },
                    {
                        key: "come_in",
                        label: "Arrival",
                        render: (row) => time(row.come_in),
                    },
                    {
                        key: "get_out",
                        label: "Departure",
                        render: (row) => time(row.get_out),
                    },
                    {
                        key: "status",
                        label: "Status",
                        render: (row) => ui.badge(row.status),
                    },
                    {
                        key: "verification_method",
                        label: "Method",
                        render: (row) => row.verification_method || "—",
                    },
                ],
                result.data,
                "No attendance records are available for this page.",
            );
        },
    });

    /* ======================= 5. EMPLOYEES ======================= */

    function employeeCard(row) {
        return node(
            "a",
            {
                className: "hr-card hr-person-card hr-row hr-row-between",
                href: routeFor("userRouteTemplate", row.id),
                "aria-label": `Open profile of ${row.name || "employee"}`,
            },
            [
                node("div", { className: "hr-row" }, [
                    node(
                        "span",
                        { className: "hr-initials", "aria-hidden": "true" },
                        ui.initials(row.name),
                    ),
                    node("div", { className: "hr-stack" }, [
                        node("strong", {}, row.name || "Employee"),
                        node("small", {}, row.email || "Email not available"),
                    ]),
                ]),
                node("span", {
                    className: "hr-chevron",
                    "aria-hidden": "true",
                }),
            ],
        );
    }

    const employees = defineSection("employees", {
        paged: true,
        loadingText: "Loading people…",
        async fetch(s) {
            return ui.normalizePage(
                await api.get(
                    `/user/users${api.queryString({
                        status: "active",
                        name: s.filters.name || undefined,
                        per_page: 6,
                        page: s.page,
                    })}`,
                ),
            );
        },
        render(result, s) {
            const people = result.data.filter(
                (p) => p && p.id && p.role === "employee" && !p.archived_at,
            );
            if (!people.length) {
                s.body.replaceChildren(
                    emptyBox(
                        s.filters.name
                            ? "No match"
                            : "No employees on this page",
                        s.filters.name
                            ? "Try a different name."
                            : "Open the employee directory to see all accounts visible to your role.",
                    ),
                );
                return;
            }
            s.body.replaceChildren(
                node("div", { className: "hr-list" }, people.map(employeeCard)),
            );
        },
    });

    const employeeSearch = q("[data-employee-search]");
    if (employees && employeeSearch) {
        let timer = 0;
        employeeSearch.addEventListener("input", () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => {
                employees.filters.name = employeeSearch.value.trim();
                employees.page = 1;
                employees.load();
            }, 250);
        });
    }

    /* ======================= 6. DEPARTMENTS ======================= */

    function departmentCard(department) {
        const headName =
            (department.head && department.head.name) || department.head_name;
        return node("div", { className: "hr-card hr-row hr-row-between" }, [
            node("div", { className: "hr-stack" }, [
                node("strong", {}, department.name || "Department"),
                node(
                    "small",
                    {},
                    headName ? `Head · ${headName}` : "No department head",
                ),
            ]),
            node(
                "span",
                { className: "hr-department-count" },
                `${department.users_count ?? "—"} people`,
            ),
        ]);
    }

    defineSection("departments", {
        paged: true,
        loadingText: "Loading departments…",
        async fetch(s) {
            return ui.normalizePage(
                await api.get(
                    `/departments${api.queryString({ page: s.page, per_page: 5 })}`,
                ),
            );
        },
        render(result, s) {
            if (!result.data.length) {
                s.body.replaceChildren(
                    emptyBox(
                        "No departments to show",
                        "Your account has no department records in view.",
                    ),
                );
                return;
            }
            s.body.replaceChildren(
                node(
                    "div",
                    { className: "hr-list" },
                    result.data.map(departmentCard),
                ),
            );
        },
    });

    /* ======================= 7. WARNINGS & STRIKES ======================= */

    const disciplineSummary = (label, total) =>
        node("div", {}, [
            node("strong", {}, num(total).toLocaleString()),
            node("span", {}, label),
        ]);

    function revokeControl(row) {
        const kind = row.recordType === "Warning" ? "warnings" : "strikes";
        const button = node(
            "button",
            { type: "button", className: "button button-secondary hr-revoke" },
            "Revoke",
        );

        button.addEventListener("click", () => {
            const textarea = node("textarea", {
                className: "control",
                name: "reason",
                rows: "4",
                maxlength: "255",
                required: "required",
                placeholder: "Reason for revoking (required)",
                "aria-label": "Reason for revoking",
            });
            const confirm = node(
                "button",
                { type: "submit", className: "button button-danger hr-revoke" },
                "Confirm revoke",
            );
            const cancel = node(
                "button",
                {
                    type: "button",
                    className: "button button-secondary hr-revoke",
                },
                "Cancel",
            );
            const form = node("form", { className: "hr-revoke-form" }, [
                textarea,
                node("div", { className: "hr-revoke-row" }, [confirm, cancel]),
            ]);

            button.replaceWith(form);
            textarea.focus();

            cancel.addEventListener("click", () => {
                form.replaceWith(button);
                button.focus();
            });

            form.addEventListener("submit", async (event) => {
                event.preventDefault();
                const reason = textarea.value.trim();
                if (!reason) {
                    textarea.setAttribute("aria-invalid", "true");
                    textarea.focus();
                    return;
                }

                confirm.disabled = true;
                cancel.disabled = true;
                confirm.textContent = "Revoking…";
                try {
                    await patch(
                        `/${kind}/${encodeURIComponent(row.id)}/revoke`,
                        { reason },
                    );
                    ui.notify(`${row.recordType} revoked.`);
                    sections.discipline.load();
                    reports?.load();
                } catch (error) {
                    ui.notify(ui.explainError(error), true);
                    // 404 = record gone, 422 = already revoked: the list is stale
                    if (error.status === 404 || error.status === 422) {
                        sections.discipline.load();
                        return;
                    }
                    // otherwise keep the form open so the typed reason isn't lost
                    confirm.disabled = false;
                    cancel.disabled = false;
                    confirm.textContent = "Confirm revoke";
                }
            });
        });
        return button;
    }

    function disciplineRecord(row) {
        return node(
            "div",
            { className: `hr-record-item is-${row.recordType.toLowerCase()}` },
            [
                node("div", { className: "hr-row hr-row-between" }, [
                    node("div", { className: "hr-stack" }, [
                        node(
                            "strong",
                            {},
                            (row.user && row.user.name) || row.recordType,
                        ),
                        node(
                            "small",
                            {},
                            `${row.recordType} · ${ui.formatDate(row.created_at)}`,
                        ),
                    ]),
                    revokeControl(row),
                ]),
                node(
                    "span",
                    { className: "hr-record-reason" },
                    row.reason || "No reason recorded",
                ),
            ],
        );
    }

    defineSection("discipline", {
        loadingText: "Loading warnings and strikes…",
        async fetch() {
            const [w, st] = await Promise.all([
                api.get("/warnings?status=active"),
                api.get("/strikes?status=active"),
            ]);
            return {
                warnings: ui.normalizePage(w),
                strikes: ui.normalizePage(st),
            };
        },
        render({ warnings, strikes }, s) {
            const latest = [
                ...warnings.data
                    .slice(0, 3)
                    .map((r) => ({ ...r, recordType: "Warning" })),
                ...strikes.data
                    .slice(0, 3)
                    .map((r) => ({ ...r, recordType: "Strike" })),
            ]
                .sort((a, b) =>
                    String(b.created_at || "").localeCompare(
                        String(a.created_at || ""),
                    ),
                )
                .slice(0, 5);

            s.body.replaceChildren(
                node("div", { className: "hr-discipline-summary" }, [
                    disciplineSummary("Active warnings", warnings.total),
                    disciplineSummary("Active strikes", strikes.total),
                ]),
                node(
                    "div",
                    { className: "hr-record-list" },
                    latest.length
                        ? latest.map(disciplineRecord)
                        : [
                              emptyBox(
                                  "No active records",
                                  "Warnings and strikes appear here once issued.",
                              ),
                          ],
                ),
            );
        },
    });

    /* ======================= 8. PROJECTS ======================= */

    function projectCard(project) {
        const lead =
            project.lead && project.lead.name
                ? `Lead: ${project.lead.name}`
                : "No lead";
        return node(
            "a",
            {
                className: "hr-card hr-person-card hr-row hr-row-between",
                href: routeFor("projectRouteTemplate", project.id) || "#",
            },
            [
                node("div", { className: "hr-stack" }, [
                    node("strong", {}, project.name || "Untitled project"),
                    node(
                        "small",
                        {},
                        `${lead} · Due ${ui.formatDate(project.due_date)}`,
                    ),
                ]),
                ui.badge(formatStatus(project.status)),
            ],
        );
    }

    defineSection("projects", {
        loadingText: "Loading projects…",
        async fetch() {
            return ui.normalizePage(await api.get("/projects"));
        },
        render(result, s) {
            const rows = result.data.slice(0, 5);
            if (!rows.length) {
                s.body.replaceChildren(
                    emptyBox(
                        "No projects in view",
                        "Projects visible to this HR account will appear here.",
                    ),
                );
                return;
            }
            s.body.replaceChildren(
                node("div", { className: "hr-list" }, rows.map(projectCard)),
            );
        },
    });

    /* ======================= 9. TABS (lazy: a tab loads on first open) ======================= */

    const tabs = [...root.querySelectorAll("[data-tab]")];
    const panes = [...root.querySelectorAll("[data-tabpanel]")];

    function openTab(tab, focus) {
        tabs.forEach((t) => {
            const on = t === tab;
            t.classList.toggle("is-active", on);
            t.setAttribute("aria-selected", String(on));
            t.tabIndex = on ? 0 : -1;
        });
        panes.forEach(
            (pane) => (pane.hidden = pane.dataset.tabpanel !== tab.dataset.tab),
        );
        const section = sections[tab.dataset.tab];
        if (section && !section.loaded && !section.blocked) section.load();
        if (focus) tab.focus();
    }

    tabs.forEach((tab, i) => {
        tab.addEventListener("click", () => openTab(tab));
        tab.addEventListener("keydown", (event) => {
            const move = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
            if (!move) return;
            event.preventDefault();
            openTab(tabs[(i + move + tabs.length) % tabs.length], true);
        });
    });

    /* ======================= 10. HEADER + START ======================= */

    const greeting = q("[data-greeting]");
    const profileMeta = q("[data-profile-meta]");
    const todayLabel = q("[data-today]");
    if (todayLabel) {
        todayLabel.textContent = new Date().toLocaleDateString(undefined, {
            weekday: "long",
            day: "numeric",
            month: "long",
        });
    }

    function greet(person) {
        const hour = new Date().getHours();
        const part =
            hour < 12
                ? "Good morning"
                : hour < 18
                  ? "Good afternoon"
                  : "Good evening";
        const first =
            person && person.name ? String(person.name).split(" ")[0] : "";
        greeting.textContent = first ? `${part}, ${first}` : "HR dashboard";
        profileMeta.textContent =
            person && person.is_supervisor ? "HR supervisor" : "HR";
    }

    function blockAll(message, title, meta) {
        Object.values(sections).forEach((s) => (s.blocked = true));
        showAccessState(message);
        greeting.textContent = title;
        profileMeta.textContent = meta;
    }

    async function start() {
        const allowed = await (
            window.TerviqSessionReady
                ? Promise.resolve(window.TerviqSessionReady)
                : Promise.resolve(true)
        ).catch(() => false);

        if (!allowed) {
            blockAll(
                "Sign in with an HR account to use the HR dashboard.",
                "Sign-in required",
                "Your HR session is not available.",
            );
            return;
        }

        try {
            const identity = await api.get("/auth/nme");
            const person = identity && (identity.user || identity);

            if (person && person.role && person.role !== "hr") {
                blockAll(
                    "This dashboard is available to HR accounts only.",
                    "HR dashboard unavailable",
                    "This account does not have the HR role.",
                );
                return;
            }

            greet(person);
            reports?.load();
            sections.attendance?.load(); // first tab; the others load when opened
        } catch (error) {
            const message =
                error.status === 403
                    ? "Your account does not have permission to use the HR dashboard."
                    : ui.explainError(error);
            blockAll(message, "HR dashboard unavailable", message);
        }
    }

    start();
})();
