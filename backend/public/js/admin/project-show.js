(function () {
  "use strict";
  const root = document.querySelector("[data-project-detail]");
  if (!root) return;
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const Attach = window.TerviqAttachmentUI;
  const projectId = root.dataset.projectId;
  const errorNote = root.querySelector("[data-project-error]");
  const taskDialog = root.querySelector("[data-task-dialog]");
  const taskForm = root.querySelector("[data-task-form]");
  const memberDialog = root.querySelector("[data-member-dialog]");
  const memberForm = root.querySelector("[data-member-form]");
  const projectAttachmentPicker = root.querySelector("[data-project-attachment-picker]");
  const projectAttachmentInput = root.querySelector("[data-project-attachment-input]");
  const projectAttachments = root.querySelector("[data-project-attachments]");
  const projectAttachmentStatus = root.querySelector("[data-project-attachments-status]");
  const taskCreateFilesSection = root.querySelector("[data-task-create-files-section]");
  const taskCreateFiles = root.querySelector("[data-task-create-files]");
  const taskCreatePending = root.querySelector("[data-task-create-pending]");
  let project = null;
  let directoryUsers = null;
  let taskEditing = null;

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

  function setAttachmentStatus(message, isError) {
    projectAttachmentStatus.textContent = message || "";
    projectAttachmentStatus.hidden = !message;
    projectAttachmentStatus.classList.toggle("is-error", Boolean(isError));
    projectAttachmentStatus.classList.toggle("is-success", Boolean(message) && !isError);
  }

  function actorRole() {
    return String(((window.TerviqSession && window.TerviqSession.user) || {}).role || "").toLowerCase();
  }

  function actor() {
    return window.TerviqSession && window.TerviqSession.user;
  }

  function canManageProject() {
    if (["admin", "hr"].includes(actorRole())) return true;
    if (actorRole() !== "employee" || !actor() || !actor().is_head_of_department) return false;
    const headedIds = new Set((actor().headed_department_ids || []).map(String));
    return (project && project.departments || []).some((department) => headedIds.has(String(department.id)));
  }

  function canRestore() {
    return ["admin", "hr"].includes(actorRole());
  }

  function canWork() {
    return canManageProject() || !!(
      project && actor() && String(project.lead_id) === String(actor().id)
    );
  }

  function canUpdateTask(task) {
    return canWork() || !!(
      task && actor() && String(task.assignee_id) === String(actor().id)
    );
  }

  function projectLocked() {
    return !!(project && (project.archived_at || ["completed", "cancelled"].includes(project.status)));
  }

  function showError(error) {
    errorNote.hidden = false;
    errorNote.textContent = ui.explainError(error);
  }

  function clearError() {
    errorNote.hidden = true;
  }

  function textFact(label, value) {
    const wrapper = ui.element("div", { className: "project-fact" });
    wrapper.append(ui.element("dt", {}, label), ui.element("dd", {}, value || "—"));
    return wrapper;
  }

  function statusLabel(status) {
    return String(status || "todo").replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function memberName(userId) {
    const member = (project.members || []).find((user) => String(user.id) === String(userId));
    return member ? member.name : "Unassigned";
  }

  function renderMembers() {
    const container = root.querySelector("[data-project-members]");
    const members = project.members || [];
    const canChange = canWork() && !projectLocked();
    root.querySelector("[data-member-count]").textContent = `${members.length} ${members.length === 1 ? "member" : "members"}`;
    root.querySelector("[data-add-member]").hidden = !canChange;
    container.replaceChildren();
    if (!members.length) {
      container.append(ui.element("div", { className: "empty-state" }, "No project members."));
      return;
    }
    members.forEach((member) => {
      const row = ui.element("div", { className: "project-member-row" });
      const info = ui.element("div", { className: "project-member-info" });
      info.append(ui.element("strong", {}, member.name || "Unnamed member"));
      if (String(member.id) === String(project.lead_id)) info.append(ui.badge("project lead"));
      row.append(info);
      if (canChange && String(member.id) !== String(project.lead_id)) {
        row.append(ui.iconButton("revoke", `Remove ${member.name || "member"} from project`, (event) => removeMember(member, event.currentTarget)));
      }
      container.append(row);
    });
  }

  async function removeAttachment(kind, parentId, item, button) {
    button.disabled = true;
    try {
      await api.request(`/${kind}/${encodeURIComponent(parentId)}/attachments/${encodeURIComponent(item.id)}`, { method: "DELETE" });
      ui.notify("File removed.");
      await loadProject();
    } catch (error) {
      button.disabled = false;
      showError(error);
    }
  }

  function renderProjectAttachments() {
    const canChange = canWork() && !projectLocked();
    projectAttachmentPicker.hidden = !canChange;
    Attach.renderList(projectAttachments, project.attachments || [], {
      canRemove: canWork(),
      onRemove: (item, button) => removeAttachment("projects", project.id, item, button)
    });
  }

  function renderTaskAttachments(task) {
    const cell = ui.element("div", { className: "attachment-table-cell" });
    const list = ui.element("div", {});
    Attach.renderList(list, task.attachments || [], {
      emptyText: "No files",
      canRemove: (item) => {
        const current = actor();
        return canWork() ||
          (!projectLocked() && (
            !!(current && String(item.uploaded_by) === String(current.id)) ||
            !!(current && String(task.assignee_id) === String(current.id))
          ));
      },
      onRemove: (item, button) => removeAttachment("tasks", task.id, item, button)
    });
    cell.append(list);
    const canUpload = !projectLocked() && (
      canWork() ||
      !!(actor() && String(task.assignee_id) === String(actor().id))
    );
    if (canUpload) {
      const picker = Attach.createPicker("Attach files", true);
      picker.input.addEventListener("change", async () => {
        const files = Array.from(picker.input.files || []);
        picker.input.value = "";
        if (!files.length) return;
        const outcome = await Attach.uploadFiles(files, (file) =>
          uploadAttachment(`/tasks/${encodeURIComponent(task.id)}/attachments`, file)
        );
        if (outcome.failed.length) {
          ui.notify(`Task saved, but ${outcome.failed.length} attachment${outcome.failed.length === 1 ? "" : "s"} failed: ${Attach.failureSummary(outcome.failed)}. The task was not created again.`, true);
        } else {
          ui.notify(`${outcome.uploaded.length} ${outcome.uploaded.length === 1 ? "file" : "files"} attached to the task.`);
        }
        await loadProject();
      });
      cell.append(picker.label);
    }
    return cell;
  }

  function renderTasks() {
    const container = root.querySelector("[data-project-tasks]");
    const tasks = project.tasks || [];
    const canChange = canWork() && !projectLocked();
    root.querySelector("[data-create-task]").hidden = !canChange;
    if (!tasks.length) {
      container.replaceChildren(ui.element("div", { className: "empty-state" }, "No active tasks are assigned to this project."));
      return;
    }
    ui.table(container, [
      { key: "title", label: "Task" },
      { key: "assignee", label: "Assignee", render: (task) => task.assignee && task.assignee.name || memberName(task.assignee_id) },
      { key: "due_date", label: "Due date", render: (task) => ui.formatDate(task.due_date) },
      {
        key: "status",
        label: "Status",
        render: (task) => {
          const select = ui.element("select", { className: "control task-status-select", "aria-label": `Status for ${task.title}` });
          [["todo", "To do"], ["in_progress", "In progress"], ["done", "Done"]].forEach(([value, label]) => {
            select.append(ui.element("option", { value }, label));
          });
          select.value = task.status || "todo";
           select.disabled = !canUpdateTask(task) || projectLocked();
          select.addEventListener("change", (event) => updateTaskStatus(task, event.currentTarget));
          return select;
        }
      },
      { key: "attachments", label: "Files", render: (task) => renderTaskAttachments(task) },
      {
        key: "actions",
        label: "Actions",
        render: (task) => {
          const actions = ui.element("div", { className: "table-actions" });
           if (canWork() && !projectLocked()) {
            actions.append(ui.iconButton("edit", `Edit ${task.title}`, (event) => openTaskForm(task, event.currentTarget)));
            actions.append(ui.iconButton("archive", `Archive ${task.title}`, (event) => archiveTask(task, event.currentTarget)));
          }
          return actions;
        }
      }
    ], tasks, "No active tasks.");
  }

  function render() {
    root.querySelector("[data-project-title]").textContent = project.name || "Project";
    root.querySelector("[data-project-name]").textContent = project.name || "Project";
    root.querySelector("[data-project-description]").textContent = project.description || "No project description.";
    root.querySelector("[data-project-subtitle]").textContent = project.archived_at ? "Archived project record" : "Project overview, departments, members and tasks.";
    root.querySelector("[data-project-status]").value = project.status || "not_started";
    const isArchived = !!project.archived_at;
    const canEditProject = canManageProject();
    const isFinished = ["completed", "cancelled"].includes(project.status);
    const canChangeStatus = canWork() && !isArchived && (!isFinished || canRestore());
    root.querySelector("[data-archive-project]").hidden = isArchived || !canEditProject;
    root.querySelector("[data-restore-project]").hidden = !isArchived || !canRestore();
    root.querySelector("[data-project-status]").disabled = !canChangeStatus;
    root.querySelector("[data-save-project-status]").disabled = !canChangeStatus;
    root.querySelector("[data-save-project-status]").hidden = !canChangeStatus;
    root.querySelector("[data-edit-project]").hidden = isArchived || !canEditProject;
    const editUrl = new URL(root.querySelector("[data-edit-project]").href, window.location.href);
    editUrl.searchParams.set("edit", project.id);
    root.querySelector("[data-edit-project]").href = editUrl.toString();
    const facts = root.querySelector("[data-project-facts]");
    facts.replaceChildren(
      textFact("Project lead", project.lead && project.lead.name),
      textFact("Departments", (project.departments || []).map((department) => department.name).join(", ")),
      textFact("Start date", ui.formatDate(project.start_date)),
      textFact("Due date", ui.formatDate(project.due_date)),
      textFact("Status", statusLabel(project.status)),
      textFact("Record", isArchived ? "Archived" : "Active")
    );
    renderMembers();
    renderProjectAttachments();
    renderTasks();
  }

  async function loadDirectoryUsers() {
    if (directoryUsers) return directoryUsers;
    const all = [];
    let page = 1;
    let lastPage = 1;
    do {
      const result = ui.normalizePage(await api.get(`/user/users${api.queryString({ status: "active", page, per_page: 100 })}`));
      all.push(...result.data.filter((user) => !user.archived_at));
      lastPage = Math.max(1, Number(result.last_page) || 1);
      page += 1;
    } while (page <= lastPage && page <= 20);
    directoryUsers = all;
    return all;
  }

  function eligibleUsers() {
    const departmentIds = (project.departments || []).map((department) => String(department.id));
    const currentMemberIds = new Set((project.members || []).map((member) => String(member.id)));
    return (directoryUsers || []).filter((user) =>
      departmentIds.includes(String(user.department_id)) && !currentMemberIds.has(String(user.id))
    );
  }

  async function openMemberDialog() {
    memberForm.reset();
    memberForm.querySelector("[data-member-feedback]").textContent = "";
    const select = memberForm.elements.user_id;
    select.replaceChildren(ui.element("option", { value: "" }, "Loading active employees…"));
    await loadDirectoryUsers();
    const candidates = eligibleUsers();
    select.replaceChildren(ui.element("option", { value: "" }, candidates.length ? "Choose a member" : "No eligible active users"));
    candidates.forEach((user) => {
      const label = [user.name, user.job_title, user.department_name].filter(Boolean).join(" · ");
      select.append(ui.element("option", { value: user.id }, label));
    });
    window.WorkspacePage.open(memberDialog);
  }

  async function removeMember(member, button) {
    ui.setBusy(button, true, "Removing…");
    try {
      await api.request(`/projects/${encodeURIComponent(projectId)}/members/${encodeURIComponent(member.id)}`, { method: "DELETE" });
      ui.notify(`${member.name || "Member"} removed from the project.`);
      await loadProject();
    } catch (error) {
      showError(error);
    } finally {
      ui.setBusy(button, false);
    }
  }

  function openTaskForm(task, button) {
    if (button) ui.setBusy(button, true, "Loading…");
    taskEditing = task || null;
    taskForm.reset();
    taskForm.querySelector("[data-task-feedback]").textContent = "";
    taskCreateFilesSection.hidden = Boolean(taskEditing) || !canWork();
    Attach.renderPending(taskCreatePending, []);
    root.querySelector("[data-task-dialog-title]").textContent = taskEditing ? "Edit task" : "New task";
    root.querySelector("[data-task-submit-label]").textContent = taskEditing ? "Save task" : "Create task";
    const assigneeSelect = taskForm.elements.assignee_id;
    assigneeSelect.replaceChildren();
    (project.members || []).forEach((member) => {
      assigneeSelect.append(ui.element("option", { value: member.id }, member.name || "Project member"));
    });
    if (taskEditing) {
      taskForm.elements.title.value = taskEditing.title || "";
      taskForm.elements.assignee_id.value = taskEditing.assignee_id || "";
      taskForm.elements.due_date.value = String(taskEditing.due_date || "").slice(0, 10);
    }
    window.WorkspacePage.open(taskDialog);
    if (button) ui.setBusy(button, false);
  }

  async function updateTaskStatus(task, select) {
    const previous = task.status || "todo";
    select.disabled = true;
    try {
      await api.patch(`/tasks/${encodeURIComponent(task.id)}/status`, { status: select.value });
      await loadProject();
    } catch (error) {
      select.value = previous;
      showError(error);
    } finally {
      select.disabled = projectLocked();
    }
  }

  async function archiveTask(task, button) {
    ui.setBusy(button, true, "Archiving…");
    try {
      await api.patch(`/tasks/${encodeURIComponent(task.id)}/archive`, {});
      ui.notify("Task archived.");
      await loadProject();
    } catch (error) {
      showError(error);
    } finally {
      ui.setBusy(button, false);
    }
  }

  async function loadProject() {
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) return;
    try {
      const response = await api.get(`/projects/${encodeURIComponent(projectId)}`);
      project = response && (response.project || response.data || response);
      if (!project || !project.id) throw new Error("The API did not return a project.");
      clearError();
      render();
    } catch (error) {
      showError(error);
      root.querySelector("[data-project-title]").textContent = "Project details unavailable";
      root.querySelector("[data-project-name]").textContent = "Could not load project";
      root.querySelector("[data-project-members]").replaceChildren();
      root.querySelector("[data-project-tasks]").replaceChildren();
    }
  }

  root.querySelector("[data-save-project-status]").addEventListener("click", async (event) => {
    const button = event.currentTarget;
    const status = root.querySelector("[data-project-status]").value;
    ui.setBusy(button, true, "Saving…");
    try {
      await api.patch(`/projects/${encodeURIComponent(projectId)}/status`, { status });
      ui.notify("Project status updated.");
      await loadProject();
    } catch (error) {
      showError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });
  root.querySelector("[data-archive-project]").addEventListener("click", async (event) => {
    const button = event.currentTarget;
    ui.setBusy(button, true, "Archiving…");
    try {
      await api.patch(`/projects/${encodeURIComponent(projectId)}/archive`, {});
      ui.notify("Project archived.");
      await loadProject();
    } catch (error) {
      showError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });
  root.querySelector("[data-restore-project]").addEventListener("click", async (event) => {
    const button = event.currentTarget;
    ui.setBusy(button, true, "Restoring…");
    try {
      await api.patch(`/projects/${encodeURIComponent(projectId)}/restore`, {});
      ui.notify("Project restored.");
      await loadProject();
    } catch (error) {
      showError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });
  root.querySelector("[data-add-member]").addEventListener("click", () => openMemberDialog().catch(showError));
  root.querySelector("[data-create-task]").addEventListener("click", () => openTaskForm(null));
  root.querySelectorAll("[data-close-task]").forEach((button) => button.addEventListener("click", () => window.WorkspacePage.close(taskDialog)));
  root.querySelectorAll("[data-close-member]").forEach((button) => button.addEventListener("click", () => window.WorkspacePage.close(memberDialog)));
  memberForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!memberForm.reportValidity()) return;
    const button = memberForm.querySelector('button[type="submit"]');
    ui.setBusy(button, true, "Adding…");
    try {
      await api.post(`/projects/${encodeURIComponent(projectId)}/members`, { user_id: memberForm.elements.user_id.value });
      window.WorkspacePage.close(memberDialog);
      ui.notify("Project member added.");
      await loadProject();
    } catch (error) {
      memberForm.querySelector("[data-member-feedback]").textContent = ui.explainError(error);
      showError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });
  taskForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!taskForm.reportValidity()) return;
    const body = {
      title: taskForm.elements.title.value.trim(),
      assignee_id: taskForm.elements.assignee_id.value,
      due_date: taskForm.elements.due_date.value || null
    };
    const button = taskForm.querySelector('button[type="submit"]');
    const selectedFiles = taskEditing ? [] : Array.from(taskCreateFiles.files || []);
    const validation = Attach.validateFiles(selectedFiles);
    if (validation.failed.length) {
      taskForm.querySelector("[data-task-feedback]").textContent = Attach.failureSummary(validation.failed);
      taskForm.querySelector("[data-task-feedback]").setAttribute("role", "alert");
      return;
    }
    taskForm.querySelector("[data-task-feedback]").textContent = "";
    ui.setBusy(button, true, taskEditing ? "Saving…" : "Creating…");
    try {
      let createdTask = null;
      if (taskEditing) await api.put(`/tasks/${encodeURIComponent(taskEditing.id)}`, body);
      else {
        const response = await api.post(`/projects/${encodeURIComponent(projectId)}/tasks`, body);
        createdTask = returnedRecord(response, "task");
      }
      let partialMessage = "";
      const createdTaskId = returnedId(createdTask, "task");
      if (selectedFiles.length && createdTaskId) {
        const outcome = await Attach.uploadFiles(selectedFiles, (file) =>
          uploadAttachment(`/tasks/${encodeURIComponent(createdTaskId)}/attachments`, file)
        );
        if (outcome.failed.length) {
          partialMessage = `Task created, but ${outcome.failed.length} attachment${outcome.failed.length === 1 ? "" : "s"} failed: ${Attach.failureSummary(outcome.failed)}. The task was not created again; add the remaining files from the task row.`;
        }
      } else if (selectedFiles.length) {
        partialMessage = "Task created, but files could not be attached because the API did not return the task ID. The task was not created again; use its Attach files control after refreshing.";
      }
      window.WorkspacePage.close(taskDialog);
      if (partialMessage) ui.notify(partialMessage, true);
      else ui.notify(taskEditing ? "Task updated." : (selectedFiles.length ? "Task created with files." : "Task created."));
      taskEditing = null;
      await loadProject();
    } catch (error) {
      taskForm.querySelector("[data-task-feedback]").textContent = ui.explainError(error);
      taskForm.querySelector("[data-task-feedback]").setAttribute("role", "alert");
      showError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });

  projectAttachmentInput.addEventListener("change", async () => {
    const files = Array.from(projectAttachmentInput.files || []);
    projectAttachmentInput.value = "";
    if (!files.length) return;
    setAttachmentStatus("Uploading selected files…", false);
    const outcome = await Attach.uploadFiles(files, (file) =>
      uploadAttachment(`/projects/${encodeURIComponent(projectId)}/attachments`, file)
    );
    await loadProject();
    if (outcome.failed.length) {
      setAttachmentStatus(`${outcome.failed.length} file${outcome.failed.length === 1 ? "" : "s"} did not upload: ${Attach.failureSummary(outcome.failed)}. You can select them again.`, true);
    } else {
      setAttachmentStatus(`${outcome.uploaded.length} ${outcome.uploaded.length === 1 ? "file" : "files"} uploaded.`, false);
    }
  });
  taskCreateFiles.addEventListener("change", () => Attach.renderPending(taskCreatePending, taskCreateFiles.files));

  loadProject();
})();
