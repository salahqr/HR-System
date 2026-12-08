(function () {
  "use strict";

  const root = document.querySelector("[data-emp-projects]");
  if (!root) return;

  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const C = window.EmpCommon;
  const Attach = window.TerviqAttachmentUI;
  const q = (selector) => root.querySelector(selector);

  const manageDialog = q("[data-manage-dialog]");
  const manageBody = q("[data-manage-body]");
  const manageTitle = q("[data-manage-title]");
  const projectDialog = q("[data-project-dialog]");
  const projectForm = q("[data-project-form]");
  const projectError = q("[data-project-error]");
  const projectSubmit = q("[data-project-submit]");
  const deptField = q("[data-dept-field]");
  const deptList = q("[data-dept-list]");
  const leadSelect = q("[data-lead-select]");
  const memberList = q("[data-member-list]");
  const viewDialog = q("[data-view-dialog]");
  const viewBody = q("[data-view-body]");
  const viewTitle = q("[data-view-title]");

  const PROJECT_STATUSES = [["not_started", "Not started"], ["in_progress", "In progress"], ["on_hold", "On hold"], ["completed", "Completed"], ["cancelled", "Cancelled"]];
  const TASK_STATUSES = [["todo", "To do"], ["in_progress", "In progress"], ["done", "Done"]];

  let refresh = () => {};
  let canManage = false;
  let creationLevel = null;

  const show = (dialog) => (typeof dialog.showModal === "function" ? dialog.showModal() : dialog.setAttribute("open", "open"));
  const hide = (dialog) => (typeof dialog.close === "function" ? dialog.close() : dialog.removeAttribute("open"));
  const option = (value, text) => ui.element("option", { value }, text);
  const day = (value) => String(value || "").slice(0, 10);
  const projectLockedForAttachment = (project) =>
    Boolean(project && (project.archived_at || ["completed", "cancelled"].includes(project.status)));

  function returnedRecord(response, key) {
    return response && (
      response[key] ||
      (response.data && (response.data[key] || response.data)) ||
      response
    );
  }

  function returnedId(record, key) {
    return record && (record.id || record[`${key}_id`]);
  }

  function uploadAttachment(path, file) {
    const formData = new FormData();
    formData.append("file", file);
    return api.post(path, formData);
  }

  function attachmentFailureText(noun, failed, created) {
    const count = failed.length;
    const names = Attach.failureSummary(failed);
    const state = created ? `${noun} created` : `${noun} saved`;
    return `${state}, but ${count} ${count === 1 ? "file" : "files"} could not be uploaded${names ? `: ${names}` : ""}. Add the remaining files from the ${noun === "Project" ? "project" : "task"} details; it was not created again.`;
  }

  function destroy(path) {
    const remove = api.delete || api.del || api.remove;
    if (!remove) return Promise.reject(new Error("TerviqApi needs a delete method to remove members."));
    return remove.call(api, path);
  }

  // Active people of one department. The server only lets leads and heads search their own departments.
  async function people(departmentId) {
    const page = ui.normalizePage(await api.get(`/user/users${api.queryString({ department_id: departmentId, per_page: 100 })}`));
    return (page.data || []).filter((person) => !person.archived_at);
  }

  function section(title, hint) {
    const box = ui.element("section", { className: "emp-manage-section" });
    box.append(ui.element("h3", {}, title));
    if (hint) box.append(ui.element("p", { className: "emp-muted" }, hint));
    return box;
  }

  function removeAttachment(path, item, afterChange) {
    api.request(path, { method: "DELETE" }).then(() => {
      ui.notify("File removed.");
      refresh();
      return afterChange();
    }).catch((error) => ui.notify(ui.explainError(error), true));
  }

  function uploadTaskFiles(project, task, files, afterChange) {
    const result = Attach.uploadFiles(files, (file) =>
      uploadAttachment(`/tasks/${encodeURIComponent(task.id)}/attachments`, file)
    );
    return result.then(async (outcome) => {
      if (outcome.failed.length) {
        ui.notify(attachmentFailureText("Task", outcome.failed), true);
      } else {
        ui.notify(`${outcome.uploaded.length} ${outcome.uploaded.length === 1 ? "file" : "files"} attached.`);
      }
      refresh();
      await afterChange(project.id);
    }).catch((error) => ui.notify(ui.explainError(error), true));
  }

  function taskAttachmentsCell(project, task, canUpload, canRemove, afterChange) {
    const cell = ui.element("div", { className: "attachment-table-cell" });
    const list = ui.element("div", {});
    Attach.renderList(list, task.attachments || [], {
      emptyText: "No files",
      canRemove: (item) => {
        const current = window.TerviqSession && window.TerviqSession.user;
        return canRemove ||
          (!projectLockedForAttachment(project) && (
            !!(current && String(item.uploaded_by) === String(current.id)) ||
            !!(current && String(task.assignee_id) === String(current.id))
          ));
      },
      onRemove: (item) => removeAttachment(
        `/tasks/${encodeURIComponent(task.id)}/attachments/${encodeURIComponent(item.id)}`,
        item,
        () => afterChange(project.id)
      )
    });
    cell.append(list);
    if (canUpload) {
      const picker = Attach.createPicker("Attach files", true);
      picker.input.addEventListener("change", () => {
        const files = Array.from(picker.input.files || []);
        picker.input.value = "";
        if (files.length) uploadTaskFiles(project, task, files, afterChange);
      });
      cell.append(picker.label);
    }
    return cell;
  }

  function projectAttachmentsSection(project, locked, managerAccess, afterChange) {
    const box = section("Project files", "Shared files and images for this project.");
    const list = ui.element("div", {});
    Attach.renderList(list, project.attachments || [], {
      canRemove: managerAccess,
      onRemove: (item) => removeAttachment(
        `/projects/${encodeURIComponent(project.id)}/attachments/${encodeURIComponent(item.id)}`,
        item,
        () => afterChange(project.id)
      )
    });
    box.append(list);
    if (managerAccess && !locked) {
      const picker = Attach.createPicker("Attach project files");
      picker.input.addEventListener("change", async () => {
        const files = Array.from(picker.input.files || []);
        picker.input.value = "";
        if (!files.length) return;
        const outcome = await Attach.uploadFiles(files, (file) =>
          uploadAttachment(`/projects/${encodeURIComponent(project.id)}/attachments`, file)
        );
        ui.notify(outcome.failed.length
          ? attachmentFailureText("Project", outcome.failed)
          : `${outcome.uploaded.length} ${outcome.uploaded.length === 1 ? "file" : "files"} attached.`,
        outcome.failed.length > 0);
        refresh();
        await afterChange(project.id);
      });
      box.append(picker.label);
    }
    return box;
  }

  // Runs a change, then reloads the popup so every control shows the saved state.
  async function act(project, request, doneText) {
    try {
      await request();
      ui.notify(doneText);
      refresh();
    } catch (error) {
      ui.notify(ui.explainError(error), true);
    }
    await render(project.id);
  }

  /* ---------- Manage popup ---------- */

  function statusSection(project, locked) {
    const box = section("Project status", locked ? "This project is finished. Only HR can reopen it." : "");
    const row = ui.element("div", { className: "emp-inline" });
    const select = ui.element("select", { className: "control", "aria-label": "Project status" });
    PROJECT_STATUSES.forEach(([value, text]) => select.append(option(value, text)));
    select.value = project.status;
    const save = ui.element("button", { type: "button", className: "button button-primary" }, "Save status");
    select.disabled = locked;
    save.disabled = locked;
    save.addEventListener("click", () => act(project, () => api.patch(`/projects/${encodeURIComponent(project.id)}/status`, { status: select.value }), "Project status saved."));
    row.append(select, save);
    box.append(row);
    return box;
  }

  function assigneeSelect(project, task, members, locked) {
    const select = ui.element("select", { className: "control", "aria-label": `Assignee for ${task.title || "task"}` });
    members.forEach((member) => select.append(option(member.id, member.name)));
    if (task.assignee && !members.some((member) => member.id === task.assignee_id)) select.append(option(task.assignee_id, task.assignee.name));
    select.value = task.assignee_id;
    select.disabled = locked;
    select.addEventListener("change", () => act(project, () => api.put(`/tasks/${encodeURIComponent(task.id)}`, { assignee_id: select.value }), "Task reassigned."));
    return select;
  }

  function taskStatusSelect(project, task, locked) {
    const select = ui.element("select", { className: "control", "aria-label": `Status for ${task.title || "task"}` });
    TASK_STATUSES.forEach(([value, text]) => select.append(option(value, text)));
    select.value = task.status || "todo";
    select.disabled = locked;
    select.addEventListener("change", () => act(project, () => api.patch(`/tasks/${encodeURIComponent(task.id)}/status`, { status: select.value }), "Task status saved."));
    return select;
  }

  function archiveTaskButton(project, task, locked) {
    const button = ui.element("button", { type: "button", className: "button button-quiet" }, "Archive");
    button.disabled = locked;
    button.addEventListener("click", () => {
      if (!window.confirm("Archive this task? It leaves the list and can’t be brought back here.")) return;
      act(project, () => api.patch(`/tasks/${encodeURIComponent(task.id)}/archive`, {}), "Task archived.");
    });
    return button;
  }

  function taskForm(project, members) {
    const form = ui.element("form", { className: "emp-inline-form" });
    const title = ui.element("input", { className: "control", type: "text", name: "title", placeholder: "Task title", maxlength: "255", required: true, "aria-label": "Task title" });
    const who = ui.element("select", { className: "control", name: "assignee_id", required: true, "aria-label": "Assign the task to" });
    who.append(option("", "Assign to"));
    members.forEach((member) => who.append(option(member.id, member.name)));
    const due = ui.element("input", { className: "control", type: "date", name: "due_date", "aria-label": "Task due date", min: day(project.start_date), max: day(project.due_date) });
    const add = ui.element("button", { type: "submit", className: "button button-primary" }, "Add task");
    const fileField = ui.element("div", { className: "attachment-section emp-task-files" });
    fileField.hidden = !canManage;
    const fileHeading = ui.element("div", { className: "attachment-section-heading" });
    const fileCopy = ui.element("div");
    fileCopy.append(
      ui.element("h3", {}, "Task files"),
      ui.element("p", {}, "Optional. Uploads start after the task is saved.")
    );
    const picker = Attach.createPicker("Choose files");
    const pending = ui.element("div", {});
    const fileStatus = ui.element("p", { className: "attachment-status", role: "alert" });
    fileHeading.append(fileCopy, picker.label);
    fileField.append(fileHeading, pending, fileStatus);
    form.append(title, who, due, add, fileField);
    picker.input.addEventListener("change", () => Attach.renderPending(pending, picker.input.files));

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      add.disabled = true;
      try {
        const selectedFiles = Array.from(picker.input.files || []);
        const validation = Attach.validateFiles(selectedFiles);
        if (validation.failed.length) {
          fileStatus.textContent = Attach.failureSummary(validation.failed);
          add.disabled = false;
          return;
        }
        fileStatus.textContent = "";
        const created = await api.post(`/projects/${encodeURIComponent(project.id)}/tasks`, { title: title.value.trim(), assignee_id: who.value, due_date: due.value || null });
        const task = returnedRecord(created, "task");
        let partialMessage = "";
        const taskId = returnedId(task, "task");
        if (selectedFiles.length && taskId) {
          const outcome = await Attach.uploadFiles(selectedFiles, (file) =>
            uploadAttachment(`/tasks/${encodeURIComponent(taskId)}/attachments`, file)
          );
          if (outcome.failed.length) partialMessage = attachmentFailureText("Task", outcome.failed, true);
        } else if (selectedFiles.length) {
          partialMessage = "Task added, but its files could not be attached because the API did not return the task ID. The task was not created again; use its Attach files control after refreshing.";
        }
        if (partialMessage) ui.notify(partialMessage, true);
        else ui.notify(selectedFiles.length ? "Task added with files." : "Task added.");
        refresh();
        await render(project.id);
      } catch (error) {
        ui.notify(ui.explainError(error), true);
      } finally {
        add.disabled = false;
      }
    });
    return form;
  }

  function tasksSection(project, locked) {
    const box = section("Tasks", locked ? "This project is finished, so tasks can’t be changed." : "Add tasks, give them to members, and track their status.");
    const members = project.members || [];
    const holder = ui.element("div", { className: "emp-scroll" });
    ui.table(holder, [
      { key: "title", label: "Task", render: (task) => task.title || "Untitled task" },
      { key: "assignee", label: "Assignee", render: (task) => assigneeSelect(project, task, members, locked) },
      { key: "due_date", label: "Due", render: (task) => (task.due_date ? ui.formatDate(task.due_date) : "No due date") },
      { key: "status", label: "Status", render: (task) => taskStatusSelect(project, task, locked) },
      {
        key: "attachments",
        label: "Files",
        render: (task) => taskAttachmentsCell(
          project,
          task,
          !locked && (canManage || (viewer.meId != null && String(task.assignee_id) === String(viewer.meId))),
          canManage,
          (id) => render(id)
        )
      },
      { key: "actions", label: "", render: (task) => archiveTaskButton(project, task, locked) }
    ], project.tasks || [], "No tasks yet. Add the first one below.");
    box.append(holder);
    if (!locked) box.append(taskForm(project, members));
    return box;
  }

  async function addMemberForm(box, project) {
    const form = ui.element("form", { className: "emp-inline-form" });
    const select = ui.element("select", { className: "control", required: true, "aria-label": "Person to add" });
    select.append(option("", "Loading people…"));
    const add = ui.element("button", { type: "submit", className: "button button-primary" }, "Add member");
    add.disabled = true;
    form.append(select, add);
    box.append(form);

    try {
      const lists = await Promise.all((project.departments || []).map((dept) => people(dept.id)));
      const taken = new Set((project.members || []).map((member) => member.id));
      const candidates = [];
      lists.flat().forEach((person) => {
        if (!taken.has(person.id)) {
          taken.add(person.id);
          candidates.push(person);
        }
      });
      select.replaceChildren(option("", candidates.length ? "Choose a person" : "Everyone in these departments is already a member"));
      candidates.forEach((person) => select.append(option(person.id, person.name)));
      add.disabled = !candidates.length;
    } catch (error) {
      select.replaceChildren(option("", "People could not be loaded"));
    }

    form.addEventListener("submit", (event) => {
      event.preventDefault();
      if (select.value) act(project, () => api.post(`/projects/${encodeURIComponent(project.id)}/members`, { user_id: select.value }), "Member added.");
    });
  }

  function membersSection(project, locked) {
    const box = section("Members", locked ? "This project is finished, so members can’t be changed." : "People in the project’s departments can be added.");
    const list = ui.element("div", { className: "emp-list" });
    (project.members || []).forEach((member) => {
      const row = ui.element("div", { className: "emp-member" });
      row.append(ui.element("span", {}, member.name));
      if (member.id === project.lead_id) {
        row.append(C.badge("role", "Lead"));
      } else {
        const remove = ui.element("button", { type: "button", className: "button button-quiet" }, "Remove");
        remove.disabled = locked;
        remove.addEventListener("click", () => act(project, () => destroy(`/projects/${encodeURIComponent(project.id)}/members/${encodeURIComponent(member.id)}`), "Member removed."));
        row.append(remove);
      }
      list.append(row);
    });
    box.append(list);
    if (!locked) addMemberForm(box, project);
    return box;
  }

  // Only a department head (or HR) can archive a project.
  function archiveSection(project) {
    const box = section("Archive project", "Archiving hides the project from the lists. Nothing is deleted.");
    const button = ui.element("button", { type: "button", className: "button button-danger" }, "Archive project");
    button.addEventListener("click", async () => {
      if (!window.confirm("Archive this project? Nothing is deleted.")) return;
      try {
        await api.patch(`/projects/${encodeURIComponent(project.id)}/archive`, {});
        hide(manageDialog);
        ui.notify("Project archived.");
        refresh();
      } catch (error) {
        ui.notify(ui.explainError(error), true);
      }
    });
    box.append(button);
    return box;
  }

  async function render(id) {
    try {
      const project = await api.get(`/projects/${encodeURIComponent(id)}`);
      const locked = project.status === "completed" || project.status === "cancelled";
      manageTitle.textContent = project.name || "Manage project";
    const sections = [statusSection(project, locked), projectAttachmentsSection(project, locked, canManage, render), tasksSection(project, locked), membersSection(project, locked)];
      if (canManage) sections.push(archiveSection(project));
      manageBody.replaceChildren(...sections);
    } catch (error) {
      C.retry(manageBody, error, () => render(id));
    }
  }

  function openManage(summary, onRefresh) {
    refresh = onRefresh || (() => {});
    canManage = Boolean(summary.can_manage);
    manageTitle.textContent = summary.name || "Manage project";
    C.loading(manageBody, "Loading project…");
    show(manageDialog);
    render(summary.id);
  }

  /* ---------- Project details (every employee) ---------- */

  let viewer = { summary: null, meId: null };

  const taskLabel = (value) => (TASK_STATUSES.find(([key]) => key === value) || [value, C.label(value)])[1];

  // A person can change the status of their own tasks right here.
  function ownTaskSelect(task) {
    const select = ui.element("select", { className: "control", "aria-label": `Status for ${task.title || "task"}` });
    TASK_STATUSES.forEach(([value, text]) => select.append(option(value, text)));
    select.value = task.status || "todo";
    select.addEventListener("change", async () => {
      select.disabled = true;
      try {
        await api.patch(`/tasks/${encodeURIComponent(task.id)}/status`, { status: select.value });
        ui.notify("Task status saved.");
        refresh();
      } catch (error) {
        ui.notify(ui.explainError(error), true);
      }
      await renderView(viewer.summary.id);
    });
    return select;
  }

  async function renderView(id) {
    try {
      const project = await api.get(`/projects/${encodeURIComponent(id)}`);
      const me = viewer.meId;
      const finished = project.status === "completed" || project.status === "cancelled";
      const overdue = !finished && project.due_date && new Date(project.due_date) < new Date(C.today());
      const tasks = (project.tasks || []).slice().sort((a, b) => Number(b.assignee_id === me) - Number(a.assignee_id === me));
      const done = tasks.filter((task) => task.status === "done").length;
      viewTitle.textContent = project.name || "Project";

      const intro = ui.element("div", { className: "emp-view-head" });
      const badges = ui.element("div", { className: "emp-badges" });
      badges.append(C.badge(project.status));
      if (overdue) badges.append(C.badge("overdue", "Overdue"));
      intro.append(badges, ui.element("p", {}, project.description || "This project has no description."));

      const facts = ui.element("div", { className: "emp-details" });
      facts.append(
        C.detail("Project lead", project.lead && project.lead.name),
        C.detail("Departments", (project.departments || []).map((dept) => dept.name).join(", ")),
        C.detail("Starts", project.start_date ? ui.formatDate(project.start_date) : ""),
        C.detail("Due", project.due_date ? ui.formatDate(project.due_date) : "")
      );

      const progress = ui.element("div", { className: "emp-view-progress" });
      progress.append(
        C.progress(tasks.length ? Math.round((done / tasks.length) * 100) : 0, "Project progress"),
        ui.element("small", { className: "emp-muted" }, tasks.length ? `${done} of ${tasks.length} tasks done` : "No tasks yet")
      );

      const team = section("Team");
      const chips = ui.element("div", { className: "emp-people" });
      (project.members || []).forEach((member) => {
        const lead = member.id === project.lead_id;
        const you = member.id === me ? " (you)" : "";
        chips.append(ui.element("span", { className: lead ? "emp-person is-lead" : "emp-person" }, `${member.name}${you}${lead ? ", lead" : ""}`));
      });
      team.append(chips);

      const work = section("Tasks", "Your tasks are listed first. You can change the status of your own tasks.");
      const holder = ui.element("div", { className: "emp-scroll" });
      ui.table(holder, [
        { key: "title", label: "Task", render: (task) => task.title || "Untitled task" },
        { key: "assignee", label: "Assignee", render: (task) => (task.assignee_id === me ? "You" : (task.assignee && task.assignee.name) || "Not set") },
        { key: "due_date", label: "Due", render: (task) => (task.due_date ? ui.formatDate(task.due_date) : "No due date") },
        { key: "status", label: "Status", render: (task) => (task.assignee_id === me && !finished ? ownTaskSelect(task) : C.badge(task.status, taskLabel(task.status))) },
        {
          key: "attachments",
          label: "Files",
          render: (task) => taskAttachmentsCell(
            project,
            task,
            !finished && (String(task.assignee_id) === String(me) || Boolean(viewer.summary.can_manage)),
            Boolean(viewer.summary.can_manage),
            (projectId) => renderView(projectId)
          )
        }
      ], tasks, "No tasks have been added yet.");
      work.append(holder);

      const managerAccess = Boolean(viewer.summary.can_manage);
      const files = projectAttachmentsSection(project, finished, managerAccess, (projectId) => renderView(projectId));
      const blocks = [intro, facts, progress, files, team, work];
      if (viewer.summary.can_work) {
        const actions = ui.element("div", { className: "emp-actions" });
        const manage = ui.element("button", { type: "button", className: "button button-primary" }, "Manage project");
        manage.addEventListener("click", () => { hide(viewDialog); openManage(viewer.summary, refresh); });
        actions.append(manage);
        blocks.push(actions);
      }
      viewBody.replaceChildren(...blocks);
    } catch (error) {
      C.retry(viewBody, error, () => renderView(id));
    }
  }

  function openView(summary, onRefresh, meId) {
    refresh = onRefresh || (() => {});
    viewer = { summary, meId };
    viewTitle.textContent = summary.name || "Project";
    C.loading(viewBody, "Loading project…");
    show(viewDialog);
    renderView(summary.id);
  }

  /* ---------- New project (department heads and project managers) ---------- */

  function checkedDepartments() {
    return Array.from(deptList.querySelectorAll("input:checked")).map((input) => input.value);
  }

  function mustLeadOwnProject(departmentIds = checkedDepartments()) {
    if (!creationLevel || !creationLevel.lead) return false;
    const headedIds = new Set(creationLevel.headedDepartmentIds || []);
    return departmentIds.some((id) => !headedIds.has(id));
  }

  async function loadCandidates() {
    const ids = checkedDepartments();
    const leadOnly = mustLeadOwnProject(ids);
    leadSelect.replaceChildren(option("", ids.length ? "Loading people…" : "Pick a department first"));
    leadSelect.disabled = false;
    memberList.replaceChildren();
    if (!ids.length) return;

    try {
      const seen = new Set();
      const found = [];
      (await Promise.all(ids.map(people))).flat().forEach((person) => {
        if (!seen.has(person.id)) {
          seen.add(person.id);
          found.push(person);
        }
      });
      if (
        creationLevel &&
        leadOnly &&
        creationLevel.creatorId &&
        !seen.has(creationLevel.creatorId)
      ) {
        found.unshift({ id: creationLevel.creatorId, name: creationLevel.creatorName || "You" });
        seen.add(creationLevel.creatorId);
      }
      leadSelect.replaceChildren(option("", "Choose a lead"));
      found.forEach((person) => {
        leadSelect.append(option(person.id, person.name));
        const label = ui.element("label", { className: "emp-check" });
        label.append(ui.element("input", { type: "checkbox", name: "member_ids", value: person.id }), person.name);
        memberList.append(label);
      });
      if (leadOnly) {
        leadSelect.value = creationLevel.creatorId;
        leadSelect.disabled = true;
      } else {
        leadSelect.disabled = false;
      }
    } catch (error) {
      leadSelect.replaceChildren(option("", "People could not be loaded"));
      leadSelect.disabled = false;
    }
  }

  async function openNewProject(level, onDone) {
    refresh = onDone || (() => {});
    creationLevel = {
      ...level,
      headedDepartmentIds: (level.headedDepartments || []).map((department) => department.id),
    };
    projectForm.reset();
    Attach.renderPending(q("[data-project-create-pending]"), []);
    leadSelect.disabled = false;
    projectError.hidden = true;
    deptList.replaceChildren();
    level.departments.forEach((dept) => {
      const label = ui.element("label", { className: "emp-check" });
      label.append(ui.element("input", { type: "checkbox", name: "department_ids", value: dept.id, checked: level.departments.length === 1 }), dept.name);
      deptList.append(label);
    });
    deptField.hidden = level.departments.length === 1;
    show(projectDialog);
    await loadCandidates();
    projectForm.elements.name.focus();
  }

  async function createProject(event) {
    event.preventDefault();
    projectError.hidden = true;
    const selectedFiles = Array.from(projectForm.querySelector("[data-project-create-files]").files || []);
    const validation = Attach.validateFiles(selectedFiles);
    if (validation.failed.length) {
      projectError.textContent = Attach.failureSummary(validation.failed);
      projectError.hidden = false;
      projectError.focus();
      return;
    }
    const data = new FormData(projectForm);
    const payload = {
      name: String(data.get("name") || "").trim(),
      description: String(data.get("description") || "").trim() || null,
      lead_id: creationLevel && mustLeadOwnProject()
        ? creationLevel.creatorId
        : data.get("lead_id"),
      start_date: data.get("start_date"),
      due_date: data.get("due_date"),
      department_ids: checkedDepartments(),
      member_ids: data.getAll("member_ids")
    };

    projectSubmit.disabled = true;
    projectSubmit.textContent = "Creating…";
    try {
      const response = await api.post("/projects", payload);
      const createdProject = returnedRecord(response, "project");
      let partialMessage = "";
      const createdProjectId = returnedId(createdProject, "project");
      if (selectedFiles.length && createdProjectId) {
        const outcome = await Attach.uploadFiles(selectedFiles, (file) =>
          uploadAttachment(`/projects/${encodeURIComponent(createdProjectId)}/attachments`, file)
        );
        if (outcome.failed.length) partialMessage = attachmentFailureText("Project", outcome.failed, true);
      } else if (selectedFiles.length) {
        partialMessage = "Project created, but files could not be attached because the API did not return the project ID. The project was not created again; open its manage view to add files.";
      }
      hide(projectDialog);
      if (partialMessage) ui.notify(partialMessage, true);
      else ui.notify(selectedFiles.length ? "Project created with files." : "Project created.");
      refresh();
    } catch (error) {
      projectError.textContent = ui.explainError(error);
      projectError.hidden = false;
      projectError.focus();
    } finally {
      projectSubmit.disabled = false;
      projectSubmit.textContent = "Create project";
    }
  }

  root.querySelectorAll("[data-manage-close]").forEach((button) => button.addEventListener("click", () => hide(manageDialog)));
  root.querySelectorAll("[data-project-close]").forEach((button) => button.addEventListener("click", () => hide(projectDialog)));
  deptList.addEventListener("change", loadCandidates);
  projectForm.querySelector("[data-project-create-files]").addEventListener("change", (event) => {
    Attach.renderPending(q("[data-project-create-pending]"), event.currentTarget.files);
  });
  projectForm.elements.start_date.addEventListener("change", () => { projectForm.elements.due_date.min = projectForm.elements.start_date.value; });
  projectForm.addEventListener("submit", createProject);

  root.querySelectorAll("[data-view-close]").forEach((button) => button.addEventListener("click", () => hide(viewDialog)));

  window.EmpManage = { open: openManage, create: openNewProject, view: openView };
})();