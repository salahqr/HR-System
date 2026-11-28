(function () {
  "use strict";
  const root = document.querySelector("[data-hr-dashboard]");
  if (!root) return;
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const attendance = root.querySelector("[data-hr-attendance]");
  const attendancePager = root.querySelector("[data-hr-pagination]");
  const leaveList = root.querySelector("[data-hr-leave]");
  const leavePager = root.querySelector("[data-hr-leave-pagination]");
  const leaveFilter = root.querySelector("[data-hr-leave-filter]");
  const employeeList = root.querySelector("[data-hr-employees]");
  const employeePager = root.querySelector("[data-hr-employees-pagination]");
  const departments = root.querySelector("[data-hr-departments]");
  const departmentPager = root.querySelector("[data-hr-department-pagination]");
  const discipline = root.querySelector("[data-hr-discipline]");
  const projects = root.querySelector("[data-hr-projects]");
  const profileName = root.querySelector("[data-hr-profile-name]");
  const profileMeta = root.querySelector("[data-hr-profile-meta]");
  const projectRouteTemplate = root.dataset.projectRouteTemplate || "";
  let attendancePage = 1;
  let leavePage = 1;
  let employeePage = 1;
  let departmentPage = 1;
  const headSearchCache = new Map();

  function sessionAllowed() {
    return window.TerviqSessionReady ? Promise.resolve(window.TerviqSessionReady) : Promise.resolve(true);
  }

  function showAccessState(text) {
    [attendance, leaveList, employeeList, departments, discipline, projects].forEach((container) => {
      container.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, text));
    });
    [attendancePager, leavePager, employeePager, departmentPager].forEach((pager) => pager.replaceChildren());
  }

  function time(value) {
    if (!value) return "—";
    const text = String(value);
    const clock = text.includes("T") ? text.split("T")[1] : text.includes(" ") ? text.split(" ")[1] : text;
    return clock.slice(0, 5) || "—";
  }

  function formatStatus(value) {
    return String(value || "pending").replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function retryState(container, text, retry) {
    const box = ui.element("div", { className: "notice notice-error", role: "alert" });
    box.append(ui.element("strong", {}, "Could not load this section"), ui.element("p", {}, text));
    const button = ui.element("button", { type: "button", className: "button button-secondary hr-retry" }, "Try again");
    button.addEventListener("click", retry);
    box.append(button);
    container.replaceChildren(box);
  }

  function employeeCard(row) {
    const card = ui.element("article", { className: "hr-person-card" });
    const top = ui.element("div", { className: "hr-person-top" });
    const identity = ui.element("div", { className: "hr-person-identity" });
    identity.append(
      ui.element("span", { className: "hr-requester-initials", "aria-hidden": "true" }, ui.initials(row.name)),
      ui.element("div", {}, "")
    );
    identity.lastElementChild.append(
      ui.element("strong", {}, row.name || "Employee"),
      ui.element("small", {}, row.email || "Email not available")
    );
    top.append(identity, ui.badge(formatStatus(row.role || "employee")));
    card.append(top);
    return card;
  }

  async function findHeadCandidates(search) {
    const key = search.trim().toLowerCase();
    if (!headSearchCache.has(key)) {
      const promise = api.get(`/user/users${api.queryString({
        name: search.trim() || undefined,
        status: "active",
        per_page: 100
      })}`).then((response) => ui.normalizePage(response).data.filter((person) => person && person.id && !person.archived_at));
      headSearchCache.set(key, promise);
    }
    try {
      return await headSearchCache.get(key);
    } catch (error) {
      headSearchCache.delete(key);
      throw error;
    }
  }

  async function populateHeadOptions(department, select, search = "") {
    const requestId = String(Number(select.dataset.requestId || 0) + 1);
    select.dataset.requestId = requestId;
    select.disabled = true;
    const card = select.closest(".hr-department-card");
    const save = card && card.querySelector("[data-save-department-head]");
    if (save) save.disabled = true;
    select.replaceChildren(ui.element("option", { value: "" }, "Loading active accounts…"));
    try {
      const candidates = await findHeadCandidates(search);
      if (select.dataset.requestId !== requestId) return;
      select.replaceChildren(ui.element("option", { value: "" }, "No department head"));
      const currentHead = department.head;
      if (department.head_id && currentHead && !candidates.some((person) => String(person.id) === String(department.head_id))) {
        select.append(ui.element("option", { value: department.head_id }, `${currentHead.name} · current head`));
      }
      candidates.forEach((person) => {
        const role = formatStatus(person.role || "employee");
        const detail = [person.job_title, person.department_name, role].filter(Boolean).join(" · ");
        select.append(ui.element("option", { value: person.id }, detail ? `${person.name} · ${detail}` : person.name));
      });
      select.value = department.head_id || "";
      select.disabled = false;
      if (save) save.disabled = false;
      const errorPanel = card && card.querySelector("[data-head-options-error]");
      if (errorPanel) errorPanel.remove();
    } catch (error) {
      if (select.dataset.requestId !== requestId) return;
      select.replaceChildren(ui.element("option", { value: "" }, "Could not load accounts"));
      select.disabled = true;
      if (save) save.disabled = true;
      if (card) {
        let errorPanel = card.querySelector("[data-head-options-error]");
        if (!errorPanel) {
          errorPanel = ui.element("div", { className: "field-help", "data-head-options-error": "" });
          card.append(errorPanel);
        }
        errorPanel.replaceChildren(document.createTextNode(`${ui.explainError(error)} `));
        const retry = ui.element("button", { type: "button", className: "button button-secondary hr-head-retry" }, "Retry");
        retry.addEventListener("click", () => populateHeadOptions(department, select, search));
        errorPanel.append(retry);
      }
    }
  }

  async function loadEmployees() {
    employeeList.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading people…"));
    employeePager.replaceChildren();
    try {
      const result = ui.normalizePage(await api.get(`/user/users${api.queryString({ status: "active", page: employeePage })}`));
      const visibleEmployees = result.data.filter((person) => person && person.id && person.role === "employee" && !person.archived_at);
      if (!visibleEmployees.length) {
        employeeList.replaceChildren(ui.element("div", { className: "empty-state" }, ""));
        employeeList.firstElementChild.append(ui.element("strong", {}, "No employees on this page"), ui.element("p", {}, "Open the employee directory to search across all accounts visible to your role."));
      } else {
        const list = ui.element("div", { className: "hr-person-list" });
        visibleEmployees.forEach((person) => list.append(employeeCard(person)));
        employeeList.replaceChildren(list);
      }
      ui.pagination(employeePager, result, employeePage, (next) => { employeePage = next; loadEmployees(); });
    } catch (error) {
      retryState(employeeList, ui.explainError(error), loadEmployees);
    }
  }

  function departmentCard(department) {
    const card = ui.element("article", { className: "hr-department-card" });
    const top = ui.element("div", { className: "hr-department-top" });
    const title = ui.element("div", {});
    const headName = department.head && department.head.name || department.head_name;
    title.append(ui.element("strong", {}, department.name || "Department"), ui.element("small", {}, headName ? `Head · ${headName}` : "No department head"));
    top.append(title, ui.element("span", { className: "hr-department-count" }, `${department.users_count ?? "—"} people`));
    card.append(top);
    if (department.id) {
      const label = ui.element("label", { className: "hr-head-control" }, "Department head");
      const search = ui.element("input", {
        className: "control",
        type: "search",
        placeholder: "Search active accounts",
        "aria-label": `Search head accounts for ${department.name || "department"}`
      });
      const select = ui.element("select", { className: "control", "aria-label": `Department head for ${department.name || "department"}` });
      const save = ui.element("button", { type: "button", className: "button button-secondary", "data-save-department-head": "" }, "Save head");
      save.disabled = true;
      save.addEventListener("click", () => updateDepartmentHead(department, select, save));
      let delay = 0;
      search.addEventListener("input", () => {
        window.clearTimeout(delay);
        delay = window.setTimeout(() => populateHeadOptions(department, select, search.value), 220);
      });
      label.append(search, select);
      card.append(label, save);
      populateHeadOptions(department, select);
    }
    return card;
  }

  async function updateDepartmentHead(department, select, button) {
    button.disabled = true;
    button.textContent = "Saving…";
    try {
      await api.put(`/departments/${encodeURIComponent(department.id)}`, { head_id: select.value || null });
      ui.notify("Department head updated.");
      headSearchCache.clear();
      await loadDepartments();
    } catch (error) {
      ui.notify(ui.explainError(error), true);
      button.disabled = false;
      button.textContent = "Save head";
    }
  }

  async function loadDepartments() {
    departments.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading departments…"));
    departmentPager.replaceChildren();
    try {
      const raw = await api.get(`/departments${api.queryString({ page: departmentPage, per_page: 10 })}`);
      const page = ui.normalizePage(raw);
      const rows = page.data;
      if (!rows.length) {
        departments.replaceChildren(ui.element("div", { className: "empty-state" }, ""));
        departments.firstElementChild.append(ui.element("strong", {}, "No departments to show"), ui.element("p", {}, "Your account has no department records in view."));
        return;
      }
      const list = ui.element("div", { className: "hr-department-list" });
      rows.forEach((department) => list.append(departmentCard(department)));
      departments.replaceChildren(list);
      ui.pagination(departmentPager, page, departmentPage, (next) => { departmentPage = next; loadDepartments(); });
    } catch (error) {
      retryState(departments, ui.explainError(error), loadDepartments);
    }
  }

  function leaveCard(row) {
    const card = ui.element("article", { className: "hr-leave-card" });
    const top = ui.element("div", { className: "hr-leave-card-top" });
    const info = ui.element("div", { className: "hr-leave-requester" });
    info.append(
      ui.element("span", { className: "hr-requester-initials", "aria-hidden": "true" }, ui.initials(row.user && row.user.name)),
      ui.element("div", {}, "")
    );
    const text = info.lastElementChild;
    text.append(
      ui.element("strong", {}, row.user && row.user.name || "Employee"),
      ui.element("small", {}, `${formatStatus(row.leave_type)} · ${formatStatus(row.leave_kind)}`)
    );
    top.append(info, ui.badge(row.status));
    const dates = ui.element("div", { className: "hr-leave-dates" });
    dates.append(
      ui.element("div", {}, ""),
      ui.element("div", {}, "")
    );
    dates.children[0].append(ui.element("span", {}, "Dates"), ui.element("strong", {}, `${ui.formatDate(row.start_date)}${row.end_date && row.end_date !== row.start_date ? ` – ${ui.formatDate(row.end_date)}` : ""}`));
    dates.children[1].append(ui.element("span", {}, "Duration"), ui.element("strong", {}, row.leave_kind === "early" ? (row.leave_time ? `Early · ${time(row.leave_time)}` : "Early departure") : `${row.amount === undefined || row.amount === null ? "—" : row.amount} day${Number(row.amount) === 1 ? "" : "s"}`));
    card.append(top, dates);
    if (row.note) card.append(ui.element("p", { className: "hr-leave-note" }, row.note));
    if (row.decision_comment) card.append(ui.element("p", { className: "hr-decision-comment" }, `Reviewer note: ${row.decision_comment}`));

    const actor = window.TerviqSession && window.TerviqSession.user;
    const isOwnRequest = actor && row.user && String(actor.id) === String(row.user.id);
    const canDecide = !isOwnRequest && actor && (
      actor.is_supervisor ||
      (actor.role === "hr" && row.user && row.user.role === "employee")
    );
    if (row.status === "pending" && canDecide) {
      const actions = ui.element("div", { className: "hr-leave-actions" });
      const approve = ui.element("button", { type: "button", className: "button button-primary" }, "Approve");
      const reject = ui.element("button", { type: "button", className: "button button-secondary" }, "Reject");
      approve.addEventListener("click", () => decide(row, "approved", "", approve, actions));
      reject.addEventListener("click", () => {
        actions.replaceChildren();
        const form = ui.element("form", { className: "hr-rejection-form" });
        const label = ui.element("label", {}, "Reason for rejection (required)");
        const textarea = ui.element("textarea", { className: "control", name: "decision_comment", rows: "2", maxlength: "255", required: "required" });
        label.append(textarea);
        const submit = ui.element("button", { type: "submit", className: "button button-danger" }, "Confirm rejection");
        const cancel = ui.element("button", { type: "button", className: "button button-secondary" }, "Keep pending");
        cancel.addEventListener("click", () => actions.replaceChildren(approve, reject));
        form.append(label, submit, cancel);
        form.addEventListener("submit", (event) => {
          event.preventDefault();
          if (!textarea.value.trim()) {
            textarea.setAttribute("aria-invalid", "true");
            textarea.focus();
            return;
          }
          decide(row, "rejected", textarea.value.trim(), submit, actions);
        });
        actions.append(form);
        textarea.focus();
      });
      actions.append(approve, reject);
      card.append(actions);
    }
    return card;
  }

  async function decide(row, status, decisionComment, button, actions) {
    const oldLabel = button.textContent;
    button.disabled = true;
    button.textContent = status === "approved" ? "Approving…" : "Submitting…";
    try {
      await api.put(`/leave-requests/${encodeURIComponent(row.id)}/decision`, {
        status,
        ...(status === "rejected" ? { decision_comment: decisionComment } : {})
      });
      ui.notify(status === "approved" ? "Leave request approved." : "Leave request rejected.");
      await loadLeave();
    } catch (error) {
      ui.notify(ui.explainError(error), true);
      button.disabled = false;
      button.textContent = oldLabel;
      if (actions) actions.setAttribute("aria-live", "polite");
    }
  }

  async function loadAttendance() {
    attendance.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading attendance…"));
    attendancePager.replaceChildren();
    try {
      const result = ui.normalizePage(await api.get(`/attendance${api.queryString({ page: attendancePage })}`));
      ui.table(attendance, [
        { key: "name", label: "Employee", render: (row) => row.user && row.user.name || "—" },
        { key: "date", label: "Date", render: (row) => ui.formatDate(row.date) },
        { key: "come_in", label: "Arrival", render: (row) => time(row.come_in) },
        { key: "get_out", label: "Departure", render: (row) => time(row.get_out) },
        { key: "status", label: "Status", render: (row) => ui.badge(row.status) },
        { key: "verification_method", label: "Method", render: (row) => row.verification_method || "—" }
      ], result.data, "No attendance records are available for this page.");
      ui.pagination(attendancePager, result, attendancePage, (next) => { attendancePage = next; loadAttendance(); });
    } catch (error) {
      retryState(attendance, ui.explainError(error), loadAttendance);
    }
  }

  async function loadLeave() {
    leaveList.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading leave requests…"));
    leavePager.replaceChildren();
    try {
      const result = ui.normalizePage(await api.get(`/leave-requests${api.queryString({ status: leaveFilter.value, page: leavePage })}`));
      if (!result.data.length) {
        leaveList.replaceChildren(ui.element("div", { className: "empty-state" }, ""));
        const empty = leaveList.firstElementChild;
        empty.append(ui.element("strong", {}, "No leave requests here"), ui.element("p", {}, "Requests in your role-scoped view will appear here."));
      } else {
        const list = ui.element("div", { className: "hr-leave-list" });
        result.data.forEach((row) => list.append(leaveCard(row)));
        leaveList.replaceChildren(list);
      }
      ui.pagination(leavePager, result, leavePage, (next) => { leavePage = next; loadLeave(); });
    } catch (error) {
      retryState(leaveList, ui.explainError(error), loadLeave);
    }
  }

  async function loadDiscipline() {
    discipline.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading warnings and strikes…"));
    try {
      const [warningsPage, strikesPage] = await Promise.all([
        api.get("/warnings?status=active"),
        api.get("/strikes?status=active")
      ]);
      const warningsData = ui.normalizePage(warningsPage);
      const strikesData = ui.normalizePage(strikesPage);
      const summary = ui.element("div", { className: "hr-discipline-summary" });
      summary.append(
        ui.element("div", {}, ""),
        ui.element("div", {}, "")
      );
      summary.children[0].append(ui.element("strong", {}, Number(warningsData.total || 0).toLocaleString()), ui.element("span", {}, "Active warnings"));
      summary.children[1].append(ui.element("strong", {}, Number(strikesData.total || 0).toLocaleString()), ui.element("span", {}, "Active strikes"));
      const list = ui.element("div", { className: "hr-record-list" });
      [...warningsData.data.slice(0, 3).map((row) => ({ ...row, recordType: "Warning" })),
        ...strikesData.data.slice(0, 3).map((row) => ({ ...row, recordType: "Strike" }))]
        .sort((a, b) => String(b.created_at || "").localeCompare(String(a.created_at || "")))
        .slice(0, 5)
        .forEach((row) => {
          const item = ui.element("div", { className: "hr-record-item" });
          const copy = ui.element("div", {});
          copy.append(
            ui.element("strong", {}, row.user && row.user.name || row.recordType),
            ui.element("small", {}, `${row.recordType} · ${ui.formatDate(row.created_at)}`)
          );
          item.append(copy, ui.element("span", { className: "hr-record-reason" }, row.reason || "No reason recorded"));
          list.append(item);
        });
      if (!list.childElementCount) {
        list.append(ui.element("div", { className: "empty-state" }, "No active warnings or strikes."));
      }
      discipline.replaceChildren(summary, list);
    } catch (error) {
      retryState(discipline, ui.explainError(error), loadDiscipline);
    }
  }

  async function loadProjects() {
    projects.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading projects…"));
    try {
      const page = ui.normalizePage(await api.get("/projects"));
      const rows = page.data.slice(0, 5);
      if (!rows.length) {
        projects.replaceChildren(ui.element("div", { className: "empty-state" }, ""));
        projects.firstElementChild.append(ui.element("strong", {}, "No projects in view"), ui.element("p", {}, "Projects visible to this HR account will appear here."));
        return;
      }
      const list = ui.element("div", { className: "hr-project-list" });
      rows.forEach((project) => {
        const href = projectRouteTemplate.replace("__TERVIQ_PROJECT_ID__", encodeURIComponent(project.id));
        const link = ui.element("a", { className: "hr-project-card", href: href || "#hr-projects" });
        const copy = ui.element("div", {});
        copy.append(
          ui.element("strong", {}, project.name || "Untitled project"),
          ui.element("small", {}, `${project.lead && project.lead.name ? `Lead: ${project.lead.name}` : "No lead"} · Due ${ui.formatDate(project.due_date)}`)
        );
        link.append(copy, ui.badge(formatStatus(project.status)));
        list.append(link);
      });
      projects.replaceChildren(list);
    } catch (error) {
      retryState(projects, ui.explainError(error), loadProjects);
    }
  }

  async function loadProfile(identity) {
    const current = identity && (identity.user || identity);
    profileName.textContent = current && current.name || "HR workspace";
    profileMeta.textContent = current && current.email || "Account identity confirmed";
    const id = current && current.id;
    if (!id) return;
    try {
      const profile = await api.get(`/user/users/${encodeURIComponent(id)}`);
      const person = profile && (profile.user || profile);
      profileName.textContent = person.name || current.name || "HR workspace";
      profileMeta.textContent = [person.email || current.email, person.is_supervisor ? "HR supervisor" : person.role && formatStatus(person.role)].filter(Boolean).join(" · ") || "Your account profile";
    } catch (error) {
      if (error.status === 403 || error.status === 404) profileMeta.textContent = "Profile details are restricted for this account.";
      else profileMeta.textContent = "Profile details could not be loaded.";
    }
  }

  async function start() {
    const allowed = await sessionAllowed().catch(() => false);
    if (!allowed) {
      showAccessState("Sign in with an HR account to use this workspace.");
      profileName.textContent = "Sign-in required";
      profileMeta.textContent = "Your HR session is not available.";
      return;
    }
    try {
      const identity = await api.get("/auth/nme");
      const person = identity && (identity.user || identity);
      if (person && person.role && person.role !== "hr") {
        showAccessState("This workspace is available to HR accounts only.");
        profileName.textContent = person.name || "Workspace unavailable";
        profileMeta.textContent = "This account does not have the HR role.";
        return;
      }
      const departmentScope = root.querySelector("[data-hr-head-scope]");
      const account = window.TerviqSession && window.TerviqSession.user || person;
      if (departmentScope) {
        departmentScope.textContent = account && account.is_supervisor
          ? "Search covers active accounts visible to HR supervisors, including other HR and Admin roles."
          : "Search is limited to accounts visible to your HR role. If the account you need is missing, ask an Admin to assign it.";
      }
      loadProfile(identity);
      loadAttendance();
      loadLeave();
      await Promise.all([loadEmployees(), loadDepartments(), loadDiscipline(), loadProjects()]);
    } catch (error) {
      const message = error.status === 403 ? "Your account does not have permission to use this HR workspace." : ui.explainError(error);
      showAccessState(message);
      profileName.textContent = "Workspace unavailable";
      profileMeta.textContent = message;
    }
  }

  leaveFilter.addEventListener("change", () => { leavePage = 1; loadLeave(); });
  start();
})();
