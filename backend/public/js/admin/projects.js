(function () {
  "use strict";
  const root = document.querySelector("[data-projects-page]");
  if (!root) return;
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const Attach = window.TerviqAttachmentUI;
  const table = root.querySelector("[data-projects-table]");
  const pager = root.querySelector("[data-projects-pagination]");
  const errorNote = root.querySelector("[data-project-error]");
  const search = root.querySelector("#project-search");
  const statusFilter = root.querySelector("#project-status");
  const departmentFilter = root.querySelector("#project-department");
  const archiveFilter = root.querySelector("#project-archive-filter");
  const dialog = root.querySelector("[data-project-dialog]");
  const form = root.querySelector("[data-project-form]");
  const leadSelect = form.elements.lead_id;
  const departmentSelect = form.elements.department_ids;
  const memberSelect = form.elements.member_ids;
  const createFilesSection = form.querySelector("[data-project-create-files-section]");
  const createFiles = form.querySelector("[data-project-create-files]");
  const createPending = form.querySelector("[data-project-create-pending]");
  let editing = null;
  let page = 1;
  let debounce = 0;
  let departments = [];
  let directoryUsers = null;
  let visibleUsers = [];

  function actor() {
    return window.TerviqSession && window.TerviqSession.user;
  }

  function canManageWorkspace() {
    return ["admin", "hr"].includes(actorRole()) || (
      actorRole() === "employee" && !!(actor() && actor().is_head_of_department)
    );
  }

  function canManageProject(project) {
    if (["admin", "hr"].includes(actorRole())) return true;
    if (actorRole() !== "employee" || !actor() || !actor().is_head_of_department) return false;
    const headedIds = new Set((actor().headed_department_ids || []).map(String));
    return (project.departments || []).some((department) => headedIds.has(String(department.id)));
  }

  function canRestore() {
    return ["admin", "hr"].includes(actorRole());
  }

  function actorRole() {
    return String((actor() && actor().role) || "").toLowerCase();
  }

  function projectUrl(id) {
    return root.dataset.projectRouteTemplate.replace("__TERVIQ_PROJECT_ID__", encodeURIComponent(id));
  }

  function statusLabel(status) {
    return String(status || "not_started").replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function renderActions(project) {
    const actions = ui.element("div", { className: "table-actions" });
    actions.append(ui.iconLink("view", `View ${project.name || "project"}`, projectUrl(project.id)));
    if (canManageProject(project) && !project.archived_at) {
      actions.append(ui.iconButton("edit", `Edit ${project.name || "project"}`, (event) => editProject(project, event.currentTarget)));
      actions.append(ui.iconButton("archive", `Archive ${project.name || "project"}`, (event) => setArchived(project, true, event.currentTarget)));
    } else if (canRestore() && project.archived_at) {
      actions.append(ui.iconButton("restore", `Restore ${project.name || "project"}`, (event) => setArchived(project, false, event.currentTarget)));
    }
    return actions;
  }

  async function loadDepartments() {
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) return [];
    const departmentField = departmentFilter.closest(".field");
    if (actorRole() === "employee" && !(actor() && actor().is_head_of_department)) {
      if (departmentField) departmentField.hidden = true;
      return;
    }
    departments = await ui.fillDepartments(null, true);
    departmentFilter.replaceChildren(ui.element("option", { value: "" }, "All departments"));
    departmentSelect.replaceChildren();
    departments.forEach((department) => {
      departmentFilter.append(ui.element("option", { value: department.id }, department.name));
      departmentSelect.append(ui.element("option", { value: department.id }, department.name));
    });
  }

  async function loadDirectoryUsers() {
    if (directoryUsers) return directoryUsers;
    const all = [];
    let currentPage = 1;
    let lastPage = 1;
    do {
      const response = ui.normalizePage(await api.get(`/user/users${api.queryString({ status: "active", page: currentPage, per_page: 100 })}`));
      all.push(...response.data.filter((user) => !user.archived_at));
      lastPage = Math.max(1, Number(response.last_page) || 1);
      currentPage += 1;
    } while (currentPage <= lastPage && currentPage <= 20);
    directoryUsers = all;
    return directoryUsers;
  }

  function selectedDepartmentIds() {
    return Array.from(departmentSelect.selectedOptions).map((option) => option.value).filter(Boolean);
  }

  function updateMemberOptions() {
    const departmentIds = selectedDepartmentIds();
    const chosenLead = leadSelect.value;
    const chosenMembers = new Set(Array.from(memberSelect.selectedOptions).map((option) => option.value));
    visibleUsers = (directoryUsers || []).filter((user) =>
      user.department_id && departmentIds.includes(String(user.department_id))
    );
    leadSelect.replaceChildren(ui.element("option", { value: "" }, visibleUsers.length ? "Choose a project lead" : "Choose a department first"));
    memberSelect.replaceChildren();
    visibleUsers.forEach((user) => {
      const label = [user.name, user.job_title, user.department_name].filter(Boolean).join(" · ");
      leadSelect.append(ui.element("option", { value: user.id }, label));
      memberSelect.append(ui.element("option", { value: user.id }, label));
    });
    if (visibleUsers.some((user) => String(user.id) === String(chosenLead))) leadSelect.value = chosenLead;
    Array.from(memberSelect.options).forEach((option) => { option.selected = chosenMembers.has(option.value); });
    const blocked = departmentIds.length === 0;
    leadSelect.disabled = blocked;
    memberSelect.disabled = blocked || !!editing;
    if (editing) root.querySelector("[data-project-members-field]").hidden = true;
  }

  async function openForm(project) {
    editing = project || null;
    form.reset();
    createFilesSection.hidden = Boolean(editing);
    Attach.renderPending(createPending, []);
    form.querySelector("[data-project-form-feedback]").textContent = "";
    root.querySelector("[data-project-dialog-title]").textContent = editing ? `Edit ${editing.name}` : "New project";
    root.querySelector("[data-project-submit-label]").textContent = editing ? "Save changes" : "Create project";
    root.querySelector("[data-project-members-field]").hidden = !!editing;
    form.elements.name.value = editing ? (editing.name || "") : "";
    form.elements.description.value = editing ? (editing.description || "") : "";
    form.elements.start_date.value = editing ? String(editing.start_date || "").slice(0, 10) : "";
    form.elements.due_date.value = editing ? String(editing.due_date || "").slice(0, 10) : "";
    if (editing) {
      const ids = (editing.departments || []).map((department) => String(department.id));
      Array.from(departmentSelect.options).forEach((option) => { option.selected = ids.includes(option.value); });
    }
    await loadDirectoryUsers();
    updateMemberOptions();
    if (editing) {
      leadSelect.value = editing.lead_id || (editing.lead && editing.lead.id) || "";
    }
    window.WorkspacePage.open(dialog);
  }

  async function editProject(project, button) {
    ui.setBusy(button, true, "Loading…");
    try {
      const response = await api.get(`/projects/${encodeURIComponent(project.id)}`);
      const detail = response && (response.project || response.data || response);
      await openForm(detail);
    } catch (error) {
      ui.notify(ui.explainError(error), true);
    } finally {
      ui.setBusy(button, false);
    }
  }

  async function setArchived(project, archived, button) {
    ui.setBusy(button, true, archived ? "Archiving…" : "Restoring…");
    try {
      const action = archived ? "archive" : "restore";
      await api.request(`/projects/${encodeURIComponent(project.id)}/${action}`, { method: "PATCH" });
      ui.notify(archived ? "Project archived." : "Project restored.");
      await load();
    } catch (error) {
      ui.notify(ui.explainError(error), true);
    } finally {
      ui.setBusy(button, false);
    }
  }

  async function load() {
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) return;
    const createButton = root.querySelector("[data-open-project]");
    if (createButton) createButton.hidden = !canManageWorkspace();
    const archiveField = archiveFilter.closest(".field");
    if (archiveField) archiveField.hidden = !canRestore();
    table.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading projects…"));
    errorNote.hidden = true;
    const query = {
      search: search.value.trim() || undefined,
      status: statusFilter.value || undefined,
      department_id: departmentFilter.value || undefined,
      archived: archiveFilter.value === "archived" ? true : undefined,
      page
    };
    try {
      const result = ui.normalizePage(await api.get(`/projects${api.queryString(query)}`));
      const projects = result.data || [];
      ui.table(table, [
        { key: "name", label: "Project", render: (project) => ui.element("a", { href: projectUrl(project.id), className: "person-profile-link" }, project.name || "Untitled project") },
        { key: "lead", label: "Lead", render: (project) => project.lead && project.lead.name || "—" },
        { key: "departments", label: "Departments", render: (project) => (project.departments || []).map((department) => department.name).join(", ") || "—" },
        { key: "due_date", label: "Due date", render: (project) => ui.formatDate(project.due_date) },
        { key: "status", label: "Status", render: (project) => ui.badge(statusLabel(project.status)) },
        { key: "open_tasks_count", label: "Open tasks", render: (project) => String(project.open_tasks_count ?? 0) },
        { key: "actions", label: "Actions", render: renderActions }
      ], projects, archiveFilter.value === "archived" ? "No archived projects match these filters." : "No active projects match these filters.");
      ui.pagination(pager, result, page, (next) => { page = next; load(); });
    } catch (error) {
      table.replaceChildren();
      pager.replaceChildren();
      errorNote.hidden = false;
      errorNote.textContent = ui.explainError(error);
    }
  }

  root.querySelector("[data-open-project]").addEventListener("click", () => openForm(null).catch((error) => {
    ui.notify(ui.explainError(error), true);
  }));
  root.querySelectorAll("[data-close-project]").forEach((button) => button.addEventListener("click", () => window.WorkspacePage.close(dialog)));
  departmentSelect.addEventListener("change", updateMemberOptions);
  [statusFilter, departmentFilter, archiveFilter].forEach((control) => control.addEventListener("change", () => { page = 1; load(); }));
  search.addEventListener("input", () => {
    window.clearTimeout(debounce);
    debounce = window.setTimeout(() => { page = 1; load(); }, 250);
  });
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const selectedFiles = editing ? [] : Array.from(createFiles.files || []);
    const fileValidation = Attach.validateFiles(selectedFiles);
    if (fileValidation.failed.length) {
      form.querySelector("[data-project-form-feedback]").textContent = Attach.failureSummary(fileValidation.failed);
      form.querySelector("[data-project-form-feedback]").setAttribute("role", "alert");
      return;
    }
    const departmentIds = selectedDepartmentIds();
    if (!departmentIds.length) {
      form.querySelector("[data-project-form-feedback]").textContent = "Select at least one department.";
      return;
    }
    if (!leadSelect.value) {
      form.querySelector("[data-project-form-feedback]").textContent = "Choose an active project lead from the selected departments.";
      return;
    }
    const body = {
      name: form.elements.name.value.trim(),
      description: form.elements.description.value.trim() || null,
      lead_id: leadSelect.value,
      start_date: form.elements.start_date.value,
      due_date: form.elements.due_date.value,
      department_ids: departmentIds
    };
    if (!editing) body.member_ids = Array.from(memberSelect.selectedOptions).map((option) => option.value);
    const button = form.querySelector('button[type="submit"]');
    ui.setBusy(button, true, editing ? "Saving…" : "Creating…");
    form.querySelector("[data-project-form-feedback]").textContent = "";
    try {
      let createdProject = null;
      if (editing) await api.put(`/projects/${encodeURIComponent(editing.id)}`, body);
      else {
        const response = await api.post("/projects", body);
        createdProject = response && (response.project || response.data || response);
      }
      let partialMessage = "";
      if (selectedFiles.length && createdProject && createdProject.id) {
        const outcome = await Attach.uploadFiles(selectedFiles, (file) => {
          const formData = new FormData();
          formData.append("file", file);
          return api.post(`/projects/${encodeURIComponent(createdProject.id)}/attachments`, formData);
        });
        if (outcome.failed.length) {
          partialMessage = `Project created, but ${outcome.failed.length} file${outcome.failed.length === 1 ? "" : "s"} could not be uploaded: ${Attach.failureSummary(outcome.failed)}. The project was not created again; attach the remaining files from its details.`;
        }
      } else if (selectedFiles.length) {
        partialMessage = "Project created, but files could not be attached because the API did not return its ID. The project was not created again; attach the files from its details.";
      }
      window.WorkspacePage.close(dialog);
      if (partialMessage) ui.notify(partialMessage, true);
      else ui.notify(editing ? "Project updated." : (selectedFiles.length ? "Project created with files." : "Project created."));
      editing = null;
      page = 1;
      await load();
    } catch (error) {
      form.querySelector("[data-project-form-feedback]").textContent = ui.explainError(error);
      form.querySelector("[data-project-form-feedback]").setAttribute("role", "alert");
    } finally {
      ui.setBusy(button, false);
    }
  });

  createFiles.addEventListener("change", () => Attach.renderPending(createPending, createFiles.files));

  loadDepartments().then(async () => {
    await load();
    const editId = new URLSearchParams(window.location.search).get("edit");
    if (editId) await editProject({ id: editId, name: "project" }, null);
    const requestedCreate = new URLSearchParams(window.location.search).get("create") === "1";
    if (requestedCreate && canManageWorkspace()) {
      await openForm(null);
      const nextUrl = new URL(window.location.href);
      nextUrl.searchParams.delete("create");
      window.history.replaceState({}, "", nextUrl);
    }
  }).catch((error) => {
    errorNote.hidden = false;
    errorNote.textContent = `Department filters could not be loaded. ${ui.explainError(error)}`;
  });
})();
