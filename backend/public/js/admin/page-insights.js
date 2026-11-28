(function () {
  "use strict";

  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const regions = Array.from(document.querySelectorAll("[data-admin-insights]"));
  if (!regions.length) return;

  const metricSets = {
    employees: {
      title: "Current account totals",
      note: "Organization totals; filters below change only the table",
      get(data) {
        const users = data.users || {};
        const roles = users.by_role || {};
        return [
          ["Employees", roles.employee, "Employee accounts", "primary"],
          ["HR accounts", roles.hr, "HR team", "teal"],
          ["Admin accounts", roles.admin, "Workspace administrators", "blue"],
          ["Face setup needed", users.face_not_enrolled, "Accounts not yet enrolled", "muted"]
        ];
      }
    },
    attendance: {
      title: "Today's attendance",
      note: "Live totals from the workspace, independent of page filters",
      get(data) {
        const attendance = data.attendance_today || {};
        return [
          ["Present", attendance.present, "Checked in today", "teal"],
          ["Late", attendance.late, "Late arrivals today", "gold"],
          ["Absent", attendance.absent, "Marked absent today", "red"],
          ["On leave", attendance.on_leave, "Leave status today", "blue"],
          ["Incomplete", attendance.incomplete, "Records needing attention", "muted"]
        ];
      }
    },
    leave: {
      title: "HR operations",
      note: "Current workspace totals",
      get(data) {
        const leave = data.leave || {};
        const discipline = data.discipline || {};
        const users = data.users || {};
        return [
          ["Pending leave", leave.pending, "Waiting for a decision", "gold"],
          ["Employees", (users.by_role || {}).employee, "Employee accounts", "primary"],
          ["Active warnings", discipline.active_warnings, "Current records", "blue"],
          ["Active strikes", discipline.active_strikes, "Current records", "red"]
        ];
      }
    },
    discipline: {
      title: "Active records",
      note: "Live totals across the organization",
      get(data) {
        const discipline = data.discipline || {};
        const leave = data.leave || {};
        const users = data.users || {};
        return [
          ["Active warnings", discipline.active_warnings, "Not revoked or used", "gold"],
          ["Active strikes", discipline.active_strikes, "Not revoked", "red"],
          ["Pending leave", leave.pending, "Waiting for a decision", "blue"],
          ["Employees", (users.by_role || {}).employee, "Employee accounts", "primary"]
        ];
      }
    },
    departments: {
      title: "Department overview",
      note: "Live totals across the organization",
      get(data) {
        const departments = data.departments || {};
        const users = data.users || {};
        return [
          ["Active departments", departments.active, "Available to the team", "primary"],
          ["Without a head", departments.without_head, "Leadership not assigned", "gold"],
          ["Employees", (users.by_role || {}).employee, "Employee accounts", "teal"],
          ["Enrollment needed", users.face_not_enrolled, "Face attendance setup", "muted"]
        ];
      }
    }
  };

  function format(value) {
    if (value === null || value === undefined || value === "") return "—";
    const parsed = Number(value);
    return Number.isFinite(parsed) ? parsed.toLocaleString() : "—";
  }

  function card([label, value, detail, tone]) {
    const item = ui.element("article", { className: `page-insight page-insight-${tone}` });
    item.append(
      ui.element("span", { className: "page-insight-label" }, label),
      ui.element("strong", { className: "page-insight-value" }, format(value)),
      ui.element("small", { className: "page-insight-detail" }, detail)
    );
    return item;
  }

  function render(region, data) {
    const set = metricSets[region.dataset.adminInsights];
    const grid = ui.element("div", { className: "page-insight-grid" });
    const heading = ui.element("div", { className: "page-insights-heading" });
    const metrics = set.get(data);
    if (metrics.length === 5) grid.classList.add("page-insight-grid-five");
    heading.append(
      ui.element("h2", {}, set.title),
      ui.element("p", {}, set.note)
    );
    metrics.forEach((metric) => grid.append(card(metric)));
    region.replaceChildren(heading, grid);
  }

  function renderError(region, error) {
    const notice = ui.element("div", { className: "page-insights-error", role: "status" });
    notice.append(ui.element("span", {}, `Live statistics are unavailable: ${ui.explainError(error)}`));
    const retry = ui.element("button", { type: "button", className: "button button-secondary" }, "Retry");
    retry.addEventListener("click", load);
    notice.append(retry);
    region.replaceChildren(notice);
  }

  async function load() {
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) return;
    const role = String((window.TerviqSession && window.TerviqSession.user && window.TerviqSession.user.role) || "").toLowerCase();
    if (role !== "admin") {
      regions.forEach((region) => {
        region.hidden = true;
      });
      return;
    }
    regions.forEach((region) => {
      region.hidden = false;
    });
    regions.forEach((region) => {
      region.replaceChildren(ui.element("div", { className: "page-insights-loading" }, "Loading live workspace statistics…"));
    });
    try {
      const response = await api.get("/admin/dashboard");
      const data = response && (response.dashboard || response.data || response);
      regions.forEach((region) => {
        if (metricSets[region.dataset.adminInsights]) render(region, data || {});
      });
    } catch (error) {
      regions.forEach((region) => renderError(region, error));
    }
  }

  load();
})();
