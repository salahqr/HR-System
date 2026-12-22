(function () {
  "use strict";

  const api = window.TerviqApi;
  const ui = window.TerviqUI;

  // Badge colour for each status word the API returns.
  const TONES = {
    present: "good", approved: "good", completed: "good", done: "good",
    late: "warn", pending: "warn", on_hold: "warn", incomplete: "warn", active: "warn",
    absent: "bad", rejected: "bad", revoked: "bad", overdue: "bad",
    in_progress: "info", on_leave: "info", role: "info"
  };

  function label(value) {
    const text = String(value || "Unknown").replaceAll("_", " ");
    return text.charAt(0).toUpperCase() + text.slice(1);
  }

  function badge(value, text) {
    const tone = TONES[String(value || "").toLowerCase()] || "muted";
    return ui.element("span", { className: `emp-badge emp-badge-${tone}` }, text || label(value));
  }

  // "08:52:00", "2026-11-29 08:52:00" or an ISO date-time -> "08:52".
  function clock(value) {
    if (!value) return "--";
    const text = String(value);
    const part = text.includes("T") ? text.split("T")[1] : text.includes(" ") ? text.split(" ")[1] : text;
    return part.slice(0, 5) || "--";
  }

  function today() {
    const now = new Date();
    return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  }

  function dateRange(row) {
    const start = ui.formatDate(row.start_date);
    const same = !row.end_date || String(row.end_date).slice(0, 10) === String(row.start_date).slice(0, 10);
    return same ? start : `${start} to ${ui.formatDate(row.end_date)}`;
  }

  function loading(container, text) {
    container.replaceChildren(ui.element("div", { className: "loading-state" }, text || "Loading…"));
  }

  function message(container, text, isError) {
    const box = ui.element("div", {
      className: isError ? "notice notice-error" : "empty-state",
      role: isError ? "alert" : "status"
    });
    box.append(ui.element("strong", {}, isError ? "This section is not available" : text));
    if (isError) box.append(ui.element("p", {}, text));
    container.replaceChildren(box);
  }

  function retry(container, error, again) {
    const box = ui.element("div", { className: "notice notice-error", role: "alert" });
    box.append(
      ui.element("strong", {}, error && error.status === 403 ? "You don’t have access to this section" : "This section did not load"),
      ui.element("p", {}, ui.explainError(error))
    );
    const button = ui.element("button", { type: "button", className: "button button-secondary" }, "Try again");
    button.addEventListener("click", again);
    box.append(button);
    container.replaceChildren(box);
  }

  function progress(percent, name) {
    const value = Math.max(0, Math.min(100, Number(percent) || 0));
    const track = ui.element("div", {
      className: "emp-progress",
      role: "progressbar",
      "aria-label": name,
      "aria-valuemin": "0",
      "aria-valuemax": "100",
      "aria-valuenow": String(Math.round(value))
    });
    const fill = ui.element("div", { className: "emp-progress-fill" });
    fill.style.width = `${value}%`;
    track.append(fill);
    return track;
  }

  function detail(name, value) {
    const item = ui.element("div", { className: "emp-detail" });
    const empty = value === undefined || value === null || value === "";
    item.append(ui.element("span", {}, name), ui.element("strong", {}, empty ? "Not set" : String(value)));
    return item;
  }

  // Tabs that follow the URL hash (#info, #leave ...). onShow runs every time a tab opens.
  function projectCard(project, opts = {}) {
    const total = Number(project.tasks_total) || 0;
    const done = Number(project.tasks_done) || 0;
    const percent = total ? Math.round((done / total) * 100) : 0;
    const finished = project.status === "completed" || project.status === "cancelled";
    const startOfToday = new Date();
    startOfToday.setHours(0, 0, 0, 0);
    const overdue = !finished && project.due_date && new Date(project.due_date) < startOfToday;

    const card = ui.element("article", { className: "emp-project" });
    const top = ui.element("div", { className: "emp-row" });
    const badges = ui.element("div", { className: "emp-badges" });
    if (opts.meId && project.lead && project.lead.id === opts.meId) badges.append(badge("role", "You lead this"));
    else if (project.can_manage) badges.append(badge("role", "You manage this"));
    badges.append(badge(project.status));
    if (overdue) badges.append(badge("overdue", "Overdue"));
    const name = project.name || "Untitled project";
    let title;
    if (opts.onOpen) {
      title = ui.element("button", { type: "button", className: "emp-project-title" }, name);
      title.addEventListener("click", () => opts.onOpen(project));
    } else if (opts.href) {
      title = ui.element("a", { className: "emp-project-title", href: opts.href }, name);
    } else {
      title = ui.element("strong", {}, name);
    }
    top.append(title, badges);

    const lead = project.lead && project.lead.name ? project.lead.name : "not set";
    const due = project.due_date ? `Due ${ui.formatDate(project.due_date)}` : "No due date";
    card.append(top, ui.element("p", { className: "emp-muted" }, `Lead: ${lead}. ${due}.`));
    if (project.tasks_total !== undefined) {
      card.append(
        progress(percent, `${project.name || "Project"} progress`),
        ui.element("small", { className: "emp-muted" }, total ? `${done} of ${total} tasks done` : "No tasks yet")
      );
    } else {
      const open = Number(project.open_tasks_count) || 0;
      card.append(ui.element("small", { className: "emp-muted" }, `${open} open task${open === 1 ? "" : "s"}`));
    }

    const actions = ui.element("div", { className: "emp-actions" });
    if (opts.onOpen) {
      const view = ui.element("button", { type: "button", className: "button button-secondary" }, "View details");
      view.addEventListener("click", () => opts.onOpen(project));
      actions.append(view);
    } else if (opts.href) {
      actions.append(ui.element("a", { className: "button button-secondary", href: opts.href }, "View details"));
    }
    // Only a project lead or a department head gets this button.
    if (project.can_work && opts.onManage) {
      const manage = ui.element("button", { type: "button", className: "button button-primary" }, "Manage");
      manage.addEventListener("click", () => opts.onManage(project));
      actions.append(manage);
    }
    if (actions.childElementCount) card.append(actions);

    // Clicking anywhere else on the card opens the details too.
    if (opts.onOpen || opts.href) {
      card.classList.add("emp-project-clickable");
      card.addEventListener("click", (event) => {
        if (event.target.closest("a, button, select")) return;
        if (opts.onOpen) opts.onOpen(project);
        else window.location.href = opts.href;
      });
    }
    return card;
  }

  // Tabs that follow the URL hash (#info, #leave ...). onShow runs every time a tab opens.
  function tabs(root, fallback, onShow) {
    const buttons = Array.from(root.querySelectorAll("[data-tab]"));
    const panels = Array.from(root.querySelectorAll("[data-tab-panel]"));

    function show(key) {
      if (!panels.some((panel) => panel.dataset.tabPanel === key)) key = fallback;
      buttons.forEach((button) => {
        const on = button.dataset.tab === key;
        button.classList.toggle("is-active", on);
        button.setAttribute("aria-selected", String(on));
      });
      panels.forEach((panel) => { panel.hidden = panel.dataset.tabPanel !== key; });
      root.querySelectorAll("[data-profile-section]").forEach((link) => {
        const active = link.dataset.profileSection === (key === "info" ? "profile" : key);
        link.classList.toggle("is-active", active);
        if (active) link.setAttribute("aria-current", "page");
        else link.removeAttribute("aria-current");
      });
      if (onShow) onShow(key);
    }

    buttons.forEach((button) => button.addEventListener("click", () => {
      const url = new URL(window.location.href);
      url.hash = button.dataset.tab;
      history.replaceState(null, "", `${url.pathname}${url.search}${url.hash}`);
      show(button.dataset.tab);
    }));
    window.addEventListener("hashchange", () => show(location.hash.slice(1)));
    show(location.hash.slice(1));
  }

  // Confirms the session and that the account is an employee.
   // Confirms the session and that the account is an employee.
  async function identity() {
    const ready = window.TerviqSessionReady
      ? await Promise.resolve(window.TerviqSessionReady).catch(() => false)
      : true;
    if (!ready) return { error: true, message: "Sign in with an employee account to see this page." };

    try {
      const result = await api.get("/auth/nme");
      const person = result && (result.user || result);
      const role = String((person && person.role) || "").trim().toLowerCase().replace(/[\s-]+/g, "_");
      const path = window.location.pathname.replace(/\/+$/, "");

      const isEmployee = ["employee", "department_head"].includes(role);
      const isAdminPreview =
        document.body.dataset.adminPreview === "true" &&
        role === "admin" &&
        path === "/employee/dashboard";
      const isHrPersonal =
        document.body.dataset.personalView === "true" &&
        ["hr", "supervisor_hr", "hr_supervisor"].includes(role);

      if (person && role && !isEmployee && !isAdminPreview && !isHrPersonal) {
        return { error: true, message: "This page is only for employee accounts." };
      }
      return { person };
    } catch (error) {
      return {
        error: true,
        message: error.status === 403 ? "Your account does not have access to this page." : ui.explainError(error)
      };
    }
  }

  function money(value, currency = "JOD") {
    if (value === null || value === undefined || value === "") return "";
    const amount = Number(value);
    if (!Number.isFinite(amount)) return "";
    return new Intl.NumberFormat("en", { style: "currency", currency, minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount);
  }

  // What this employee can do beyond a normal employee. Keep access failures visible to the caller.
  let accessRequest = null;
  async function access() {
    if (!accessRequest) accessRequest = api.get("/employee/access").catch((error) => ({ accessError: error }));
    const data = (await accessRequest) || {};
    if (data.accessError) {
      return {
        head: false,
        lead: false,
        headedDepartments: [],
        departments: [],
        error: data.accessError
      };
    }
    return {
      head: Boolean(data.is_department_head),
      lead: Boolean(data.is_project_lead),
      headedDepartments: data.headed_departments || [],
      departments: data.project_creation_departments || data.headed_departments || []
    };
  }

  function roleChips(container, level) {
    if (!container) return;
    container.replaceChildren();
    if (level.head) container.append(badge("role", "Department head"));
    if (level.lead) container.append(badge("role", "Project manager"));
    container.hidden = !container.childElementCount;
  }

  window.EmpCommon = { label, badge, clock, today, dateRange, loading, message, retry, progress, detail, projectCard, tabs, identity, access, roleChips, money };
})();