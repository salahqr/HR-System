(function () {
    "use strict";
    const api = window.TerviqApi;
    const ui = window.TerviqUI;
    const root = document.querySelector("[data-admin-dashboard]");
    if (!root) return;

    const errorRegion = root.querySelector("[data-dashboard-error]");
    const chart = root.querySelector("[data-attendance-chart]");
    const emptyChart = root.querySelector("[data-attendance-empty]");
    const peopleRegion = root.querySelector("[data-dashboard-people]");
    const leaveRegion = root.querySelector("[data-dashboard-leave]");
    const strikesRegion = root.querySelector("[data-dashboard-strikes]");
    const revokeDialog = root.querySelector("[data-dashboard-revoke-dialog]");
    const revokeForm = root.querySelector("[data-dashboard-revoke-form]");
    let selectedStrike = null;
    const profileRouteTemplate = root.dataset.userProfileRouteTemplate || "";
    const categories = [
        { key: "present", label: "Present", className: "present" },
        { key: "late", label: "Late", className: "late" },
        { key: "absent", label: "Absent", className: "absent" },
        { key: "on_leave", label: "On leave", className: "leave" },
        { key: "incomplete", label: "Incomplete", className: "incomplete" },
    ];

    function displayMetric(name, value, detail) {
        const valueNode = root.querySelector(`[data-metric="${name}"]`);
        const detailNode = root.querySelector(`[data-metric-detail="${name}"]`);
        const count = Number(value);
        if (valueNode)
            valueNode.textContent = Number.isFinite(count)
                ? count.toLocaleString()
                : "—";
        if (detailNode && detail !== undefined) detailNode.textContent = detail;
    }

    function count(value) {
        const parsed = Number(value);
        return Number.isFinite(parsed) && parsed >= 0 ? parsed : 0;
    }

    function renderAttendance(attendance) {
        chart.replaceChildren();
        const counts = categories.map((category) =>
            count(attendance[category.key]),
        );
        const max = Math.max(...counts);
        categories.forEach((category, index) => {
            const value = counts[index];
            const group = ui.element("div", {
                className: `attendance-bar-group ${category.className}${value === 0 ? " is-zero" : ""}`,
            });
            const number = ui.element(
                "span",
                { className: "attendance-bar-count" },
                value.toLocaleString(),
            );
            const track = ui.element("span", {
                className: "attendance-bar-track",
                "aria-hidden": "true",
            });
            const bar = ui.element("span", { className: "attendance-bar" });
            bar.style.height = max ? `${(value / max) * 100}%` : "0%";
            track.append(bar);
            group.append(
                number,
                track,
                ui.element(
                    "span",
                    { className: "attendance-bar-label" },
                    category.label,
                ),
            );
            chart.append(group);
        });
        const total = counts.reduce((sum, value) => sum + value, 0);
        emptyChart.hidden = total !== 0;
        chart.setAttribute(
            "aria-label",
            total
                ? `Today's attendance counts: ${categories.map((category, index) => `${category.label} ${counts[index]}`).join(", ")}`
                : "Today's attendance counts are all zero.",
        );
    }

    function showRetry(region, message, onRetry) {
        region.replaceChildren();
        const notice = ui.element("div", {
            className: "notice notice-error",
            role: "alert",
        });
        notice.append(ui.element("span", {}, message));
        const retry = ui.element(
            "button",
            { type: "button", className: "button button-secondary" },
            "Retry",
        );
        retry.addEventListener("click", onRetry);
        notice.append(retry);
        region.append(notice);
    }

    function renderPeople(response) {
        const result = ui.normalizePage(
            response && (response.users || response),
        );
        const people = (result.data || []).slice(0, 5);
        if (!people.length)
            return renderEmptyList(
                peopleRegion,
                "No active employees were returned by the directory.",
            );
        const list = ui.element("ul", { className: "dashboard-record-list" });
        people.forEach((person) => {
            const row = ui.element("li", {
                className: "dashboard-record-row dashboard-people-row",
            });
            row.append(
                personIdentity(
                    person.name,
                    person.id,
                    [person.job_title, person.department_name]
                        .filter(Boolean)
                        .join(" · ") || "No role or department listed",
                ),
            );
            row.append(
                ui.element(
                    "span",
                    {
                        className: `dashboard-role-tag dashboard-role-${String(
                            person.role || "employee",
                        )
                            .toLowerCase()
                            .replace(/[^a-z0-9-]/g, "-")}`,
                    },
                    String(person.role || "Employee").replaceAll("_", " "),
                ),
            );
            list.append(row);
        });
        peopleRegion.replaceChildren(list);
    }

    function personIdentity(name, id, detail) {
        const identity = ui.element("div", {
            className: "dashboard-person-identity",
        });
        identity.append(
            ui.element(
                "span",
                { className: "dashboard-person-avatar", "aria-hidden": "true" },
                ui.initials(name),
            ),
        );
        const copy = ui.element("span", { className: "dashboard-person-copy" });
        const title =
            id && profileRouteTemplate
                ? ui.element(
                      "a",
                      {
                          className: "dashboard-person-name",
                          href: profileRouteTemplate.replace(
                              "__TERVIQ_USER_ID__",
                              encodeURIComponent(id),
                          ),
                      },
                      name || "Employee not listed",
                  )
                : ui.element(
                      "strong",
                      { className: "dashboard-person-name" },
                      name || "Employee not listed",
                  );
        copy.append(title);
        if (detail)
            copy.append(
                ui.element(
                    "small",
                    { className: "dashboard-person-detail" },
                    detail,
                ),
            );
        identity.append(copy);
        return identity;
    }

    function renderEmptyList(region, message) {
        region.replaceChildren();
        region.append(
            ui.element("div", { className: "record-empty" }, message),
        );
    }

    function formatDateRange(startValue, endValue) {
        const start = ui.formatDate(startValue);
        const end = ui.formatDate(endValue);
        return start === end ? start : `${start} – ${end}`;
    }

    function renderLeave(data) {
        const items = (
            Array.isArray(data && data.recent_pending)
                ? data.recent_pending
                : []
        ).slice(0, 4);
        if (!items.length)
            return renderEmptyList(
                leaveRegion,
                "No recent pending leave requests.",
            );
        const list = ui.element("ul", { className: "dashboard-record-list" });
        items.forEach((item) => {
            const leaveKind = [item.leave_type, item.leave_kind]
                .filter(Boolean)
                .map((part) => String(part).replaceAll("_", " "))
                .join(" · ");
            const row = ui.element("li", {
                className: "dashboard-record-row dashboard-leave-row",
            });
            row.append(
                personIdentity(
                    item.user && item.user.name,
                    item.user && item.user.id,
                    leaveKind || "Leave request",
                ),
            );
            const meta = ui.element("div", {
                className: "dashboard-leave-meta",
            });
            meta.append(
                ui.element(
                    "span",
                    {
                        className:
                            "dashboard-status-tag dashboard-status-pending",
                    },
                    "Pending",
                ),
            );
            meta.append(
                ui.element(
                    "time",
                    { className: "dashboard-record-date" },
                    formatDateRange(item.start_date, item.end_date),
                ),
            );
            row.append(meta);
            list.append(row);
        });
        leaveRegion.replaceChildren(list);
    }

    function openRevoke(strike) {
        if (!strike || strike.revoked_at || !strike.id) return;
        selectedStrike = strike;
        revokeForm.reset();
        revokeForm.querySelector(
            "[data-dashboard-revoke-feedback]",
        ).textContent = "";
        revokeForm.querySelector("[data-dashboard-revoke-person]").textContent =
            `Revoke the strike for ${(strike.user && strike.user.name) || "this employee"}. Add a reason to keep the record clear.`;
        revokeDialog.showModal();
    }

    function renderStrikes(data) {
        const items = (
            Array.isArray(data && data.recent_strikes)
                ? data.recent_strikes
                : []
        ).slice(0, 4);
        if (!items.length)
            return renderEmptyList(
                strikesRegion,
                "No recent strikes were returned.",
            );
        const list = ui.element("ul", { className: "dashboard-record-list" });
        items.forEach((item) => {
            const row = ui.element("li", {
                className: "dashboard-record-row dashboard-strike-row",
            });
            row.append(
                personIdentity(
                    item.user && item.user.name,
                    item.user && item.user.id,
                    item.reason || "No reason provided",
                ),
            );
            const meta = ui.element("div", {
                className: "dashboard-strike-meta",
            });
            meta.append(
                ui.element(
                    "span",
                    {
                        className: `dashboard-status-tag ${item.revoked_at ? "dashboard-status-revoked" : "dashboard-status-active"}`,
                    },
                    item.revoked_at
                        ? "Revoked"
                        : item.is_automatic
                          ? "Automatic"
                          : "Manual",
                ),
                ui.element(
                    "time",
                    { className: "dashboard-record-date" },
                    ui.formatDate(item.created_at),
                ),
            );
            if (!item.revoked_at && item.id) {
                const revoke = ui.element(
                    "button",
                    {
                        type: "button",
                        className: "dashboard-inline-revoke",
                        "aria-label": `Revoke strike for ${(item.user && item.user.name) || "employee"}`,
                    },
                    "Revoke",
                );
                revoke.addEventListener("click", () => openRevoke(item));
                meta.append(revoke);
            }
            row.append(meta);
            list.append(row);
        });
        strikesRegion.replaceChildren(list);
    }

    async function loadDashboard() {
        errorRegion.hidden = true;
        try {
            const response = await api.get("/admin/dashboard");
            const data =
                response && (response.dashboard || response.data || response);
            const users = data.users || {};
            const attendance = data.attendance_today || {};
            const leave = data.leave || {};
            const discipline = data.discipline || {};
            const departments = data.departments || {};
            const projects = data.projects || {};
            const roles = users.by_role || {};

            displayMetric(
                "people",
                roles.employee,
                `${count(roles.hr)} HR · ${count(roles.admin)} Admin accounts`,
            );
            displayMetric(
                "present",
                attendance.present,
                `${count(attendance.late)} late · ${count(attendance.absent)} absent`,
            );
            displayMetric("leave", leave.pending, "Waiting for review");
            displayMetric(
                "strikes",
                discipline.active_strikes,
                `${discipline.active_warnings ?? "—"} active warnings`,
            );
            displayMetric("departments", departments.active);
            displayMetric("without-head", departments.without_head);
            displayMetric("face-enrollment", users.face_not_enrolled);
            displayMetric("projects", projects.open);
            renderAttendance(attendance);
            renderLeave(leave);
            renderStrikes(discipline);
        } catch (error) {
            errorRegion.hidden = false;
            errorRegion.replaceChildren(
                ui.element(
                    "span",
                    {},
                    `Dashboard totals could not be loaded: ${ui.explainError(error)} `,
                ),
            );
            const retry = ui.element(
                "button",
                { type: "button", className: "button button-secondary" },
                "Retry",
            );
            retry.addEventListener("click", loadDashboard);
            errorRegion.append(retry);
            showRetry(
                leaveRegion,
                `Pending leave could not be loaded: ${ui.explainError(error)}`,
                loadDashboard,
            );
            showRetry(
                strikesRegion,
                `Recent strikes could not be loaded: ${ui.explainError(error)}`,
                loadDashboard,
            );
            chart.replaceChildren();
            emptyChart.hidden = false;
            emptyChart.textContent =
                "Attendance status is unavailable until dashboard data can be loaded.";
        }
    }

    async function loadPeople() {
        peopleRegion.replaceChildren(
            ui.element(
                "div",
                { className: "loading-state" },
                "Loading the newest active employees…",
            ),
        );
        try {
            const response = await api.get(
                "/user/users?per_page=5&status=active",
            );
            renderPeople(response);
        } catch (error) {
            showRetry(
                peopleRegion,
                `The employee list could not be loaded: ${ui.explainError(error)}`,
                loadPeople,
            );
        }
    }

    root.querySelectorAll("[data-close-dashboard-revoke]").forEach((button) =>
        button.addEventListener("click", () => revokeDialog.close()),
    );
    revokeForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!selectedStrike || !revokeForm.reportValidity()) return;
        const reason = revokeForm.elements.reason.value.trim();
        if (!reason) return;
        const submit = revokeForm.querySelector('button[type="submit"]');
        const feedback = revokeForm.querySelector(
            "[data-dashboard-revoke-feedback]",
        );
        ui.setBusy(submit, true, "Revoking…");
        feedback.textContent = "";
        try {
            await api.patch(
                `/strikes/${encodeURIComponent(selectedStrike.id)}/revoke`,
                { reason },
            );
            revokeDialog.close();
            ui.notify("Strike revoked.");
            selectedStrike = null;
            await loadDashboard();
        } catch (error) {
            feedback.textContent = ui.explainError(error);
            feedback.setAttribute("role", "alert");
        } finally {
            ui.setBusy(submit, false);
        }
    });

    async function start() {
        const dateNode = root.querySelector("[data-dashboard-date]");
        dateNode.dateTime = new Date().toISOString().slice(0, 10);
        dateNode.textContent = new Intl.DateTimeFormat(undefined, {
            weekday: "long",
            month: "long",
            day: "numeric",
        }).format(new Date());
        if (window.TerviqSessionReady && !(await window.TerviqSessionReady))
            return;
        await Promise.allSettled([loadDashboard(), loadPeople()]);
    }

    start();
})();
