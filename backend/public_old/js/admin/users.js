(function () {
  "use strict";
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const pageRoot = document.querySelector("[data-users-page]");
  if (!pageRoot) return;
  const profileRouteTemplate = pageRoot.dataset.userProfileRouteTemplate;

  function profileRoute(personId) {
    if (!profileRouteTemplate) throw new Error("The named user-profile route is missing from this page.");
    return profileRouteTemplate.replace("__TERVIQ_USER_ID__", encodeURIComponent(personId));
  }

  const table = pageRoot.querySelector("[data-people-table]");
  const pager = pageRoot.querySelector("[data-people-pagination]");
  const dialog = pageRoot.querySelector("[data-person-dialog]");
  const form = pageRoot.querySelector("[data-person-form]");
  const feedback = pageRoot.querySelector("[data-form-feedback]");
  const departmentFilter = pageRoot.querySelector("#people-department");
  const departmentInput = pageRoot.querySelector("#person-department");
  const nameInput = pageRoot.querySelector("#people-search");
  const jobInput = pageRoot.querySelector("#people-job");
  const statusInput = pageRoot.querySelector("#people-status");
  const pageSize = 10;
  let page = 1;
  let currentPage = null;
  let editing = null;
  let debounce = 0;

  function actor() {
    return window.TerviqSession && window.TerviqSession.user;
  }

  function actorRole() {
    return String((actor() && actor().role) || "").toLowerCase();
  }

  function isSelf(person) {
    const current = actor();
    return !!(current && person && String(current.id) === String(person.id));
  }

  function canCreate() {
    const current = actor();
    return !!current && (
      current.role === "admin" ||
      current.role === "hr"
    );
  }

  function canEdit(person) {
    const current = actor();
    if (!current || !person) return false;
    if (isSelf(person)) return true;
    if (current.role === "admin") return person.role !== "admin";
    if (current.role === "hr") return current.is_supervisor || person.role === "employee";
    return false;
  }

  function canArchive(person) {
    return canEdit(person) && !isSelf(person);
  }

  function updateCreateAvailability() {
    const button = pageRoot.querySelector("[data-open-create]");
    if (button) button.hidden = !canCreate();
    const current = actor();
    const description = pageRoot.querySelector("[data-directory-description]");
    const scope = pageRoot.querySelector("[data-directory-scope]");
    if (current && current.role === "hr" && !current.is_supervisor) {
      if (description) description.textContent = "Manage employee accounts with your HR access. Archived profiles remain recoverable.";
      if (scope) scope.textContent = "Search employees by name, title or department. This account only sees employee profiles.";
    }
  }

  function configureRoleOptions(person) {
    const select = form.elements.role;
    const currentRole = person && person.role;
    const role = actorRole();
    const roles = person
      ? ["admin", "hr", "employee"]
      : role === "admin"
        ? ["admin", "hr", "employee"]
        : role === "hr" && actor().is_supervisor
          ? ["hr", "employee"]
          : role === "hr"
            ? ["employee"]
          : [];
    select.replaceChildren(...roles.map((value) => ui.element("option", { value }, value === "hr" ? "HR" : `${value[0].toUpperCase()}${value.slice(1)}`)));
    if (currentRole && roles.includes(currentRole)) select.value = currentRole;
    else if (roles.length) select.value = roles.includes("employee") ? "employee" : roles[0];
    select.disabled = !!person && (role !== "admin" || isSelf(person));
  }

  function updatePrivilegeFields(person) {
    const role = form.elements.role.value;
    const current = actor();
    const isHr = role === "hr";
    const ownContactOnly = !!person && isSelf(person);
    const canSetSupervisor = isHr && current && current.role === "admin" && !ownContactOnly;
    const canSetHead = !!form.elements.department_id.value && current && ["admin", "hr"].includes(current.role) && !ownContactOnly;
    pageRoot.querySelector("[data-supervisor-field]").hidden = !canSetSupervisor;
    pageRoot.querySelector("[data-head-field]").hidden = !canSetHead;
    form.elements.is_supervisor.disabled = !canSetSupervisor;
    form.elements.is_head_of_department.disabled = !canSetHead;
    if (!isHr) {
      form.elements.is_supervisor.checked = false;
    }
    if (!form.elements.department_id.value) {
      form.elements.is_head_of_department.checked = false;
    }
  }

  async function setupDepartments() {
    try {
      const departments = await ui.fillDepartments(departmentFilter, true);
      departmentInput.replaceChildren(ui.element("option", { value: "" }, "No department"));
      departments.forEach((item) => departmentInput.append(ui.element("option", { value: item.id }, item.name)));
    } catch (error) {
      ui.notify(`Department list could not be loaded: ${ui.explainError(error)}`, true);
    }
  }

  function roleLabel(role) {
    return String(role || "employee")
      .replaceAll("_", " ")
      .replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function accountTypeCell(person) {
    const wrap = ui.element("div", { className: "account-type-stack" });
    wrap.append(ui.element("strong", {}, roleLabel(person.role)));
    const capabilities = [];
    if (person.is_head_of_department || person.headed_departments_exists) capabilities.push("Department head");
    if (person.is_project_manager || person.led_projects_exists) capabilities.push("Project manager");
    if (capabilities.length) {
      const badges = ui.element("div", { className: "account-capabilities" });
      capabilities.forEach((label) => badges.append(ui.element("span", { className: "account-capability" }, label)));
      wrap.append(badges);
    }
    return wrap;
  }

  function getNameCell(person) {
    const wrap = ui.element("div", { className: "table-person" });
    const link = ui.element("a", { href: profileRoute(person.id) }, person.name || "Unnamed employee");
    link.classList.add("person-profile-link");
    wrap.append(link, ui.element("small", {}, person.job_title || "No job title"));
    return wrap;
  }

  function actionCell(person) {
    const actions = ui.element("div", { className: "table-actions" });
    actions.append(ui.iconLink("view", `View ${person.name || "employee"} profile`, profileRoute(person.id)));
    if (!person.archived_at && canEdit(person)) {
      actions.append(ui.iconButton("edit", `Edit ${person.name || "employee"}`, (event) => openEdit(person, event.currentTarget)));
      if (canArchive(person)) actions.append(ui.iconButton("archive", `Archive ${person.name || "employee"}`, () => archivePerson(person)));
    } else if (person.archived_at && canArchive(person)) {
      actions.append(ui.iconButton("restore", `Restore ${person.name || "employee"}`, () => restorePerson(person)));
    }
    return actions;
  }

  async function load() {
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) {
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, "Sign in with an authorized TERVIQ account to view employee records."));
      pager.replaceChildren();
      return;
    }
    updateCreateAvailability();
    table.replaceChildren();
    table.append(ui.element("div", { className: "loading-state" }, "Loading employees…"));
    const query = {
      name: nameInput.value.trim(),
      job_title: jobInput.value.trim(),
      department_id: departmentFilter.value,
      status: statusInput.value,
      page,
      per_page: pageSize
    };
    try {
      const result = ui.normalizePage(await api.get(`/user/users${api.queryString(query)}`));
      currentPage = result;
      const rows = result.data.map((person) => {
        const archived = !!person.archived_at;
        return Object.assign({}, person, { record_status: archived ? "archived" : "active" });
      });
      ui.table(table, [
        { key: "name", label: "Employee", render: getNameCell },
        { key: "role", label: "Account type", render: accountTypeCell },
        { key: "department_name", label: "Department" },
        { key: "email", label: "Work email" },
        { key: "record_status", label: "Status", render: (person) => ui.badge(person.record_status) },
        { key: "actions", label: "Actions", render: actionCell }
      ], rows, "No employees match these filters. Try another name, title, department or account status.");
      ui.pagination(pager, result, page, (next) => { page = next; load(); });
    } catch (error) {
      table.replaceChildren();
      const notice = ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error));
      table.append(notice);
    }
  }

  function setFormMode(person) {
    editing = person || null;
    form.reset();
    feedback.textContent = "";
    pageRoot.querySelector("[data-dialog-title]").textContent = editing ? (isSelf(editing) ? "Edit your contact details" : `Edit ${editing.name}`) : "Add employee";
    configureRoleOptions(editing);
    const passwordFields = pageRoot.querySelectorAll("[data-password-field]");
    passwordFields.forEach((field) => { field.hidden = !!editing; });
    form.elements.password.required = !editing;
    form.elements.password_confirmation.required = !editing;
    if (editing) {
      form.elements.name.value = editing.name || "";
      form.elements.email.value = editing.email || "";
      form.elements.role.value = editing.role || "employee";
      form.elements.department_id.value = editing.department_id || "";
      form.elements.job_title.value = editing.job_title || "";
      form.elements.hire_date.value = String(editing.hire_date || "").slice(0, 10);
      form.elements.salary.value = editing.salary ?? "";
      form.elements.phone.value = editing.phone || "";
      form.elements.address.value = editing.address || "";
      form.elements.is_supervisor.checked = !!editing.is_supervisor;
      form.elements.is_head_of_department.checked = !!editing.is_head_of_department;
    } else {
      if (actorRole() === "admin") form.elements.role.value = "employee";
    }
    form.querySelectorAll("[name]").forEach((control) => {
      control.disabled = !!editing && isSelf(editing) && !["phone", "address"].includes(control.name);
    });
    if (editing && actorRole() !== "admin") form.elements.role.disabled = true;
    updatePrivilegeFields(editing);
    const note = pageRoot.querySelector(".user-form-note");
    note.textContent = editing && isSelf(editing)
      ? "You can update your phone number and address."
      : editing
        ? "Only Admins can assign HR supervisor access. Department heads can be selected from any account with a department."
        : actorRole() === "admin"
          ? "New accounts must change their password at first sign-in. Only Admins can assign HR supervisor access."
          : "New accounts must change their password at first sign-in. Supervisor access is assigned by an Admin.";
    dialog.showModal();
  }

  async function withDepartmentHeadStatus(person) {
    if (typeof person.is_head_of_department === "boolean") {
      return Object.assign({}, person, { head_status_loaded: true });
    }
    if (!person.department_id) {
      return Object.assign({}, person, { is_head_of_department: false, head_status_loaded: true });
    }
    const departmentResponse = await api.get(`/departments/${encodeURIComponent(person.department_id)}`);
    const department = departmentResponse && (departmentResponse.department || departmentResponse.data || departmentResponse);
    return Object.assign({}, person, {
      is_head_of_department: !!(department && department.head && String(department.head.id) === String(person.id)),
      head_status_loaded: true
    });
  }

  async function openEdit(person, button) {
    if (button) ui.setBusy(button, true, "Loading…");
    try {
      const result = await api.get(`/user/users/${encodeURIComponent(person.id)}`);
      const fullPerson = (result && result.user) || result || person;
      let record = fullPerson;
      let headError = "";
      try {
        record = await withDepartmentHeadStatus(fullPerson);
      } catch (error) {
        record = Object.assign({}, fullPerson, { head_status_loaded: false });
        headError = `Department-head access could not be checked. ${ui.explainError(error)}`;
      }
      setFormMode(record);
      if (headError) {
        pageRoot.querySelector("[data-head-field]").hidden = true;
        feedback.textContent = headError;
        feedback.setAttribute("role", "alert");
      }
    } catch (error) {
      ui.notify(ui.explainError(error), true);
    } finally {
      if (button) ui.setBusy(button, false);
    }
  }

  async function archivePerson(person) {
    try {
      await api.put(`/user/users/${encodeURIComponent(person.id)}`, { is_active: false });
      ui.notify(`${person.name} was archived and can be restored.`);
      load();
    } catch (error) {
      ui.notify(ui.explainError(error), true);
    }
  }

  async function restorePerson(person) {
    try {
      await api.put(`/user/users/${encodeURIComponent(person.id)}`, { is_active: true });
      ui.notify(`${person.name} was restored.`);
      load();
    } catch (error) {
      ui.notify(ui.explainError(error), true);
    }
  }

  function cleanBody(raw) {
    const output = Object.assign({}, raw);
    const effectiveRole = output.role || (editing && editing.role);
    ["salary"].forEach((key) => {
      if (output[key] === "") delete output[key];
      else if (output[key] !== undefined) output[key] = Number(output[key]);
    });
    ["department_id", "job_title", "hire_date", "phone", "address"].forEach((key) => {
      if (output[key] === "") delete output[key];
    });
    if (effectiveRole !== "hr") delete output.is_supervisor;
    if (actorRole() !== "admin") delete output.is_supervisor;
    return output;
  }

  function changedFields(body) {
    if (!editing) return body;
    const changed = {};
    Object.keys(body).forEach((key) => {
      if (body[key] !== undefined && String(body[key] ?? "") !== String(editing[key] ?? "")) changed[key] = body[key];
    });
    return changed;
  }

  const openCreate = pageRoot.querySelector("[data-open-create]");
  if (openCreate) openCreate.addEventListener("click", () => setFormMode(null));
  pageRoot.querySelectorAll("[data-close-dialog]").forEach((button) => button.addEventListener("click", () => dialog.close()));
  [nameInput, jobInput].forEach((input) => input.addEventListener("input", () => {
    window.clearTimeout(debounce);
    debounce = window.setTimeout(() => { page = 1; load(); }, 280);
  }));
  [departmentFilter, statusInput].forEach((input) => input.addEventListener("change", () => { page = 1; load(); }));
  form.elements.role.addEventListener("change", () => {
    updatePrivilegeFields(editing);
  });
  form.elements.department_id.addEventListener("change", () => updatePrivilegeFields(editing));
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    if (!editing && form.elements.password.value !== form.elements.password_confirmation.value) {
      feedback.textContent = "The passwords do not match.";
      return;
    }
    if (form.elements.is_head_of_department.checked && !form.elements.department_id.value) {
      feedback.textContent = "Select a department before assigning department-head access.";
      return;
    }
    let body;
    if (editing && isSelf(editing)) {
      body = { phone: form.elements.phone.value.trim(), address: form.elements.address.value.trim() };
    } else {
      body = cleanBody(ui.formData(form));
    }
    if (editing) {
      delete body.password;
      delete body.password_confirmation;
      if (!editing.head_status_loaded) delete body.is_head_of_department;
    }
    const payload = changedFields(body);
    if (editing && Object.keys(payload).length === 0) {
      feedback.textContent = "No changes to save.";
      return;
    }
    const submit = form.querySelector('button[type="submit"]');
    ui.setBusy(submit, true, "Saving…");
    feedback.textContent = "";
    try {
      if (editing) await api.put(`/user/users/${encodeURIComponent(editing.id)}`, payload);
      else await api.post("/user/users", payload);
      dialog.close();
      ui.notify(editing ? "Employee record updated." : "Employee account created.");
      page = 1;
      await load();
    } catch (error) {
      feedback.textContent = ui.explainError(error);
      feedback.setAttribute("role", "alert");
    } finally {
      ui.setBusy(submit, false);
    }
  });

  const requestedCreate = new URLSearchParams(window.location.search).get("create") === "1";
  setupDepartments().then(async () => {
    if (!requestedCreate || !openCreate) return;
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) return;
    if (!canCreate()) return;
    openCreate.click();
    const nextUrl = new URL(window.location.href);
    nextUrl.searchParams.delete("create");
    window.history.replaceState({}, "", nextUrl);
  });
  load();
})();
