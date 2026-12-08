(function () {
  "use strict";
  const root = document.querySelector("[data-employee-dashboard]");
  if (!root) return;
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const attendance = root.querySelector("[data-today-attendance]");
  const date = root.querySelector("[data-today-date]");
  const department = root.querySelector("[data-my-department]");
  const myProjects = root.querySelector("[data-my-projects]");
  const myProjectsPager = root.querySelector("[data-my-projects-pagination]");
  const myTasks = root.querySelector("[data-my-tasks]");
  const myTasksPager = root.querySelector("[data-my-tasks-pagination]");
  const myLeave = root.querySelector("[data-my-leave]");
  const leavePager = root.querySelector("[data-my-leave-pagination]");
  const leaveFilter = root.querySelector("[data-leave-filter]");
  const warnings = root.querySelector("[data-my-warnings]");
  const strikes = root.querySelector("[data-my-strikes]");
  const warningPager = root.querySelector("[data-warning-pagination]");
  const strikePager = root.querySelector("[data-strike-pagination]");
  const dialog = root.querySelector("[data-leave-dialog]");
  const form = root.querySelector("[data-leave-form]");
  const cancelDialog = root.querySelector("[data-cancel-confirm]");
  const cancelForm = root.querySelector("[data-cancel-confirm-form]");
  const accountDialog = root.querySelector("[data-account-dialog]");
  const accountForm = root.querySelector("[data-account-form]");
  const accountError = root.querySelector("[data-account-error]");
  const accountSave = root.querySelector("[data-account-save]");
  const profileEditButton = root.querySelector("[data-edit-my-profile]");
  const kindSelect = root.querySelector("[data-leave-kind]");
  const fullDayFields = root.querySelector("[data-full-day-fields]");
  const earlyFields = root.querySelector("[data-early-fields]");
  const submitButton = root.querySelector("[data-leave-submit]");
  const formError = root.querySelector("[data-leave-form-error]");
  let leavePage = 1;
  let projectPage = 1;
  let taskPage = 1;
  let warningPage = 1;
  let strikePage = 1;
  let identity = null;
  let profileRecord = null;
  let leaveToCancel = null;
  let savingProfile = false;
  const projectRouteTemplate = root.dataset.projectRouteTemplate || "";

  function sessionAllowed() {
    return window.TerviqSessionReady ? Promise.resolve(window.TerviqSessionReady) : Promise.resolve(true);
  }

  function message(container, text, type) {
    const box = ui.element("div", { className: type === "error" ? "notice notice-error" : "empty-state", role: type === "error" ? "alert" : "status" });
    box.append(ui.element("strong", {}, type === "error" ? "This section is unavailable" : text));
    if (type === "error") box.append(ui.element("p", {}, text));
    container.replaceChildren(box);
  }

  function time(value) {
    if (!value) return "Not recorded";
    const text = String(value);
    const clock = text.includes("T") ? text.split("T")[1] : text.includes(" ") ? text.split(" ")[1] : text;
    return clock.slice(0, 5) || "Not recorded";
  }

  function detail(label, value) {
    const item = ui.element("div", { className: "employee-detail" });
    item.append(ui.element("span", {}, label), ui.element("strong", {}, value === undefined || value === null || value === "" ? "—" : value));
    return item;
  }

  function formatStatus(value) {
    return String(value || "Unknown").replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function localDateString(date = new Date()) {
    const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
    return local.toISOString().slice(0, 10);
  }

  function projectUrl(id) {
    if (!projectRouteTemplate) return "#employee-projects";
    return projectRouteTemplate.replace("__TERVIQ_PROJECT_ID__", encodeURIComponent(id));
  }

  function showRetry(container, error, retry) {
    const state = ui.element("div", { className: "notice notice-error", role: "alert" });
    state.append(ui.element("strong", {}, error.status === 403 ? "Access not available" : "Could not load this section"));
    state.append(ui.element("p", {}, ui.explainError(error)));
    const button = ui.element("button", { type: "button", className: "button button-secondary employee-retry" }, "Try again");
    button.addEventListener("click", retry);
    state.append(button);
    container.replaceChildren(state);
  }

  async function loadAttendance() {
    attendance.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading attendance…"));
    try {
      const result = await api.get("/attendance/me/today");
      date.textContent = result && result.date ? ui.formatDate(result.date) : "Your latest attendance record";
      const row = result && result.attendance;
      if (!row) {
        message(attendance, "No attendance has been recorded today.", "empty");
        return;
      }
      const grid = ui.element("div", { className: "employee-details" });
      grid.append(
        detail("Status", formatStatus(row.status)),
        detail("Arrival", time(row.come_in)),
        detail("Departure", time(row.get_out)),
        detail("Break", row.break_minutes === undefined || row.break_minutes === null ? "Not recorded" : `${row.break_minutes} min`),
        detail("Verification", row.verification_method || "—")
      );
      attendance.replaceChildren(grid);
    } catch (error) {
      date.textContent = error.status === 404 ? "No department schedule is assigned" : "Your latest attendance record";
      if (error.status === 404) message(attendance, "Your attendance is unavailable until a department is assigned.", "empty");
      else showRetry(attendance, error, loadAttendance);
    }
  }

  async function loadDepartment() {
    department.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading department…"));
    try {
      const result = await api.get("/departments/my");
      const grid = ui.element("div", { className: "employee-details" });
      grid.append(
        detail("Department", result && result.name),
        detail("Department head", result && result.head_name),
        detail("Start time", time(result && result.work_start_time)),
        detail("Grace period", result && result.grace_period_minutes !== undefined ? `${result.grace_period_minutes} minutes` : "—")
      );
      department.replaceChildren(grid);
    } catch (error) {
      if (error.status === 404) message(department, "Your account does not have a department assigned yet.", "empty");
      else showRetry(department, error, loadDepartment);
    }
  }

  async function loadMyProjects() {
    myProjects.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading projects…"));
    myProjectsPager.replaceChildren();
    try {
      const page = ui.normalizePage(await api.get(`/projects/my${api.queryString({ page: projectPage })}`));
      const projects = page.data || [];
      if (!projects.length) {
        message(myProjects, "You are not assigned to an active project yet.", "empty");
        return;
      }
      const list = ui.element("div", { className: "employee-project-list" });
      projects.forEach((project) => {
        const card = ui.element("a", { className: "employee-project-card", href: projectUrl(project.id), "aria-label": `Open project ${project.name || "details"}` });
        const details = ui.element("span", { className: "employee-project-copy" });
        details.append(
          ui.element("strong", {}, project.name || "Untitled project"),
          ui.element("small", {}, `Due ${ui.formatDate(project.due_date)}`)
        );
        const status = ui.badge(formatStatus(project.status));
        card.append(details, status);
        list.append(card);
      });
      myProjects.replaceChildren(list);
      ui.pagination(myProjectsPager, page, projectPage, (next) => { projectPage = next; loadMyProjects(); });
    } catch (error) {
      showRetry(myProjects, error, loadMyProjects);
    }
  }

  async function setTaskStatus(task, select) {
    const previous = task.status || "todo";
    select.disabled = true;
    select.setAttribute("aria-busy", "true");
    try {
      await api.patch(`/tasks/${encodeURIComponent(task.id)}/status`, { status: select.value });
      ui.notify("Task status updated.");
      await loadMyTasks();
    } catch (error) {
      select.value = previous;
      select.disabled = false;
      select.removeAttribute("aria-busy");
      ui.notify(ui.explainError(error), true);
    }
  }

  async function loadMyTasks() {
    myTasks.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading tasks…"));
    myTasksPager.replaceChildren();
    try {
      const page = ui.normalizePage(await api.get(`/tasks/my${api.queryString({ page: taskPage })}`));
      const tasks = page.data || [];
      if (!tasks.length) {
        message(myTasks, "No tasks are assigned to you.", "empty");
        return;
      }
      ui.table(myTasks, [
        { key: "title", label: "Task", render: (task) => task.title || "Untitled task" },
        { key: "project", label: "Project", render: (task) => task.project && task.project.name || "—" },
        { key: "due_date", label: "Due", render: (task) => ui.formatDate(task.due_date) },
        {
          key: "status",
          label: "Status",
          render: (task) => {
            const select = ui.element("select", { className: "control employee-task-status", "aria-label": `Status for ${task.title || "task"}` });
            [["todo", "To do"], ["in_progress", "In progress"], ["done", "Done"]].forEach(([value, label]) => {
              select.append(ui.element("option", { value }, label));
            });
            select.value = task.status || "todo";
            select.addEventListener("change", (event) => setTaskStatus(task, event.currentTarget));
            return select;
          }
        }
      ], tasks, "No tasks are assigned to you.");
      ui.pagination(myTasksPager, page, taskPage, (next) => { taskPage = next; loadMyTasks(); });
    } catch (error) {
      showRetry(myTasks, error, loadMyTasks);
    }
  }

  function leaveCard(row) {
    const card = ui.element("article", { className: "employee-leave-card" });
    const top = ui.element("div", { className: "employee-leave-card-top" });
    const heading = ui.element("div", {});
    heading.append(
      ui.element("strong", {}, `${formatStatus(row.leave_type)} · ${formatStatus(row.leave_kind)}`),
      ui.element("small", {}, `${ui.formatDate(row.start_date)}${row.end_date && row.end_date !== row.start_date ? ` – ${ui.formatDate(row.end_date)}` : ""}`)
    );
    top.append(heading, ui.badge(row.status));
    card.append(top);
    const facts = ui.element("div", { className: "employee-leave-facts" });
    facts.append(
      ui.element("span", {}, row.leave_kind === "early" ? `Early departure${row.leave_time ? ` · ${time(row.leave_time)}` : ""}` : `${row.amount === undefined || row.amount === null ? "—" : row.amount} day${Number(row.amount) === 1 ? "" : "s"}`),
      ui.element("span", {}, `Submitted ${ui.formatDate(row.created_at)}`)
    );
    card.append(facts);
    if (row.note) card.append(ui.element("p", { className: "employee-leave-note" }, row.note));
    if (row.decision_comment) card.append(ui.element("p", { className: "employee-decision-comment" }, `Reviewer note: ${row.decision_comment}`));
    if (row.status === "pending" || (row.status === "approved" && String(row.start_date || "").slice(0, 10) > localDateString())) {
      const actions = ui.element("div", { className: "employee-leave-actions" });
      if (row.status === "pending") {
        const edit = ui.element("button", { type: "button", className: "button button-secondary" }, "Edit request");
        edit.addEventListener("click", () => openLeaveForm(row));
        actions.append(edit);
      }
      const cancel = ui.element("button", { type: "button", className: "button button-quiet" }, "Cancel request");
      cancel.addEventListener("click", () => openCancelConfirm(row));
      actions.append(cancel);
      card.append(actions);
    }
    return card;
  }

  async function loadLeave() {
    myLeave.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading your leave…"));
    leavePager.replaceChildren();
    try {
      const result = ui.normalizePage(await api.get(`/leave-requests${api.queryString({ status: leaveFilter.value, page: leavePage })}`));
      if (!result.data.length) {
        message(myLeave, leaveFilter.value ? `No ${formatStatus(leaveFilter.value).toLowerCase()} requests to show.` : "You have not submitted a leave request yet.", "empty");
      } else {
        const list = ui.element("div", { className: "employee-leave-list" });
        result.data.forEach((row) => list.append(leaveCard(row)));
        myLeave.replaceChildren(list);
      }
      ui.pagination(leavePager, result, leavePage, (next) => { leavePage = next; loadLeave(); });
    } catch (error) {
      showRetry(myLeave, error, loadLeave);
    }
  }

  function toggleLeaveKind() {
    const early = kindSelect.value === "early";
    fullDayFields.hidden = early;
    earlyFields.hidden = !early;
    form.elements.end_date.required = !early;
    form.elements.leave_time.required = early;
    if (early) form.elements.end_date.value = "";
    else form.elements.leave_time.value = "";
  }

  function openLeaveForm(row) {
    form.reset();
    formError.hidden = true;
    formError.textContent = "";
    form.elements.request_id.value = row ? row.id : "";
    if (row) {
      form.elements.leave_type.value = row.leave_type || "normal";
      form.elements.leave_kind.value = row.leave_kind || "full_day";
      form.elements.start_date.value = String(row.start_date || "").slice(0, 10);
      form.elements.end_date.value = row.leave_kind === "full_day" ? String(row.end_date || "").slice(0, 10) : "";
      form.elements.leave_time.value = row.leave_time ? time(row.leave_time) : "";
      form.elements.note.value = row.note || "";
    }
    root.querySelector("#leave-dialog-title").textContent = row ? "Edit leave request" : "Request leave";
    submitButton.textContent = row ? "Save changes" : "Send request";
    toggleLeaveKind();
    if (typeof dialog.showModal === "function") dialog.showModal();
    else dialog.setAttribute("open", "open");
    form.elements.leave_type.focus();
  }

  function closeLeaveForm() {
    if (typeof dialog.close === "function") dialog.close();
    else dialog.removeAttribute("open");
  }

  async function submitLeave(event) {
    event.preventDefault();
    formError.hidden = true;
    const data = new FormData(form);
    const kind = String(data.get("leave_kind"));
    const payload = {
      leave_type: data.get("leave_type"),
      leave_kind: kind,
      start_date: data.get("start_date"),
      ...(kind === "full_day" ? { end_date: data.get("end_date") } : { leave_time: data.get("leave_time") }),
      note: String(data.get("note") || "").trim() || null
    };
    const id = String(data.get("request_id") || "");
    submitButton.disabled = true;
    submitButton.textContent = id ? "Saving…" : "Sending…";
    try {
      if (id) await api.put(`/leave-requests/${encodeURIComponent(id)}`, payload);
      else await api.post("/leave-requests", payload);
      closeLeaveForm();
      ui.notify(id ? "Leave request updated." : "Leave request submitted.");
      leavePage = 1;
      await loadLeave();
    } catch (error) {
      formError.textContent = ui.explainError(error);
      formError.hidden = false;
      formError.focus();
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = id ? "Save changes" : "Send request";
    }
  }

  function openCancelConfirm(row) {
    leaveToCancel = row;
    const error = root.querySelector("[data-cancel-leave-error]");
    error.hidden = true;
    error.textContent = "";
    root.querySelector("[data-cancel-leave-summary]").textContent =
      `${formatStatus(row.leave_type)} leave · ${ui.formatDate(row.start_date)}. You can’t undo this action.`;
    cancelDialog.showModal();
  }

  async function cancelLeave(event) {
    event.preventDefault();
    if (!leaveToCancel) return;
    const button = root.querySelector("[data-cancel-confirm-submit]");
    const error = root.querySelector("[data-cancel-leave-error]");
    button.disabled = true;
    button.textContent = "Cancelling…";
    error.hidden = true;
    try {
      await api.put(`/leave-requests/${encodeURIComponent(leaveToCancel.id)}/cancel`, {});
      cancelDialog.close();
      ui.notify("Leave request cancelled.");
      await loadLeave();
    } catch (error) {
      const feedback = root.querySelector("[data-cancel-leave-error]");
      feedback.textContent = ui.explainError(error);
      feedback.hidden = false;
      feedback.focus();
    } finally {
      button.disabled = false;
      button.textContent = "Cancel request";
    }
  }

  async function loadPersonalRecords(path, container, pager, page, setPage, singular) {
    container.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading records…"));
    pager.replaceChildren();
    try {
      const result = ui.normalizePage(await api.get(`${path}${api.queryString({ page })}`));
      if (!result.data.length) {
        message(container, `No ${singular} have been recorded for your account.`, "empty");
      } else {
        const list = ui.element("div", { className: "employee-record-list" });
        result.data.forEach((row) => {
          const item = ui.element("article", { className: "employee-record-item" });
          const top = ui.element("div", { className: "employee-record-top" });
          top.append(ui.element("strong", {}, row.reason || `${singular.slice(0, -1)} record`), ui.badge(row.revoked_at ? "revoked" : row.strike_id ? "used" : "active"));
          item.append(top, ui.element("small", {}, ui.formatDate(row.created_at)));
          list.append(item);
        });
        container.replaceChildren(list);
      }
      ui.pagination(pager, result, page, (next) => { setPage(next); loadPersonalRecords(path, container, pager, next, setPage, singular); });
    } catch (error) {
      showRetry(container, error, () => loadPersonalRecords(path, container, pager, page, setPage, singular));
    }
  }

  async function loadProfile() {
    const current = identity && (identity.user || identity);
    const name = root.querySelector("[data-profile-name]");
    const meta = root.querySelector("[data-profile-meta]");
    const initials = root.querySelector("[data-profile-initials]");
    name.textContent = current && current.name || "Your employee dashboard";
    meta.textContent = current && current.email || "Account identity confirmed";
    initials.textContent = ui.initials(current && current.name) || "ME";
    if (!current || !current.id) return;
    try {
      const result = await api.get(`/user/users/${encodeURIComponent(current.id)}`);
      const profile = result && (result.user || result);
      profileRecord = profile;
      name.textContent = profile.name || current.name || "Your employee dashboard";
      initials.textContent = ui.initials(profile.name || current.name) || "ME";
      meta.textContent = [profile.email || current.email, profile.department_name || (profile.department && profile.department.name)].filter(Boolean).join(" · ") || "Your personal employee view";
    } catch (error) {
      if (error.status === 403 || error.status === 404) meta.textContent = "Additional profile details are not available.";
      else meta.textContent = "Profile details could not be loaded.";
    }
  }

  function openAccountEditor() {
    if (!profileRecord || savingProfile) return;
    accountError.hidden = true;
    accountError.textContent = "";
    accountForm.elements.phone.value = profileRecord.phone || "";
    accountForm.elements.address.value = profileRecord.address || "";
    accountDialog.showModal();
    accountForm.elements.phone.focus();
  }

  async function saveAccountDetails(event) {
    event.preventDefault();
    if (!profileRecord || savingProfile || !accountForm.reportValidity()) return;
    const payload = {
      phone: accountForm.elements.phone.value.trim() || null,
      address: accountForm.elements.address.value.trim() || null
    };
    savingProfile = true;
    accountError.hidden = true;
    accountSave.disabled = true;
    accountSave.textContent = "Saving…";
    try {
      await api.put(`/user/users/${encodeURIComponent(profileRecord.id)}`, payload);
      profileRecord = Object.assign({}, profileRecord, payload);
      accountDialog.close();
      ui.notify("Contact details updated.");
      await loadProfile();
    } catch (error) {
      accountError.textContent = ui.explainError(error);
      accountError.hidden = false;
      accountError.focus();
    } finally {
      savingProfile = false;
      accountSave.disabled = false;
      accountSave.textContent = "Save details";
    }
  }

  function showSignIn() {
    [attendance, department, myProjects, myTasks, myLeave, warnings, strikes].forEach((container) => {
      message(container, "Sign in with an employee account to view this section.", "error");
    });
    root.querySelector("[data-profile-name]").textContent = "Sign-in required";
    root.querySelector("[data-profile-meta]").textContent = "Your employee session is not available.";
    profileEditButton.hidden = true;
    root.querySelector("[data-leave-create]").disabled = true;
  }

  function showRoleDenied() {
    [attendance, department, myProjects, myTasks, myLeave, warnings, strikes].forEach((container) => {
      message(container, "This account does not have the employee role.", "error");
    });
    root.querySelector("[data-profile-name]").textContent = "Employee view only";
    root.querySelector("[data-profile-meta]").textContent = "This account does not have permission to view employee-specific records.";
    profileEditButton.hidden = true;
    root.querySelector("[data-leave-create]").hidden = true;
  }

  async function start() {
    const allowed = await sessionAllowed().catch(() => false);
    if (!allowed) {
      showSignIn();
      return;
    }
    try {
      identity = await api.get("/auth/nme");
      const person = identity && (identity.user || identity);
      if (person && person.role && person.role !== "employee") {
        showRoleDenied();
        return;
      }
      loadProfile();
      loadAttendance();
      loadDepartment();
      loadMyProjects();
      loadMyTasks();
      loadLeave();
      loadPersonalRecords("/warnings/my", warnings, warningPager, warningPage, (next) => { warningPage = next; }, "warnings");
      loadPersonalRecords("/strikes/my", strikes, strikePager, strikePage, (next) => { strikePage = next; }, "strikes");
    } catch (error) {
      const text = error.status === 403 ? "Your account does not have permission to use the employee dashboard." : ui.explainError(error);
      [attendance, department, myProjects, myTasks, myLeave, warnings, strikes].forEach((container) => message(container, text, "error"));
      root.querySelector("[data-profile-name]").textContent = "Employee dashboard unavailable";
      root.querySelector("[data-profile-meta]").textContent = text;
    }
  }

  root.querySelector("[data-leave-create]").addEventListener("click", () => openLeaveForm(null));
  root.querySelectorAll("[data-leave-close]").forEach((button) => button.addEventListener("click", closeLeaveForm));
  form.addEventListener("submit", submitLeave);
  root.querySelectorAll("[data-cancel-close]").forEach((button) => button.addEventListener("click", () => cancelDialog.close()));
  cancelForm.addEventListener("submit", cancelLeave);
  root.querySelectorAll("[data-account-close]").forEach((button) => button.addEventListener("click", () => accountDialog.close()));
  profileEditButton.addEventListener("click", openAccountEditor);
  accountForm.addEventListener("submit", saveAccountDetails);
  kindSelect.addEventListener("change", toggleLeaveKind);
  leaveFilter.addEventListener("change", () => { leavePage = 1; loadLeave(); });
  dialog.addEventListener("click", (event) => {
    if (event.target === dialog) closeLeaveForm();
  });
  form.elements.start_date.min = localDateString();
  form.elements.end_date.min = localDateString();
  start();
})();
