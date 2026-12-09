(function () {
  "use strict";

  const root = document.querySelector("[data-emp-projects]");
  if (!root) return;

  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const C = window.EmpCommon;
  const q = (selector) => root.querySelector(selector);

  const taskBox = q("[data-task-list]");
  const taskPager = q("[data-task-pager]");
  const taskFilter = q("[data-task-filter]");

  // Two project lists use the same code: "my projects" for everyone,
  // "department projects" only for department heads.
  const lists = {
    projects: {
      path: "/projects/my",
      box: q("[data-project-list]"),
      pager: q("[data-project-pager]"),
      filter: q("[data-project-filter]"),
      page: 1,
      empty: "You are not part of a project yet."
    },
    department: {
      path: "/projects",
      box: q("[data-dept-projects]"),
      pager: q("[data-dept-pager]"),
      filter: q("[data-dept-filter]"),
      page: 1,
      empty: "There are no projects in your departments yet. Use New project to start one."
    }
  };

  let taskPage = 1;
  let me = null;
  let level = { head: false, lead: false, departments: [], headedDepartments: [] };
  const loaded = {};

  const cardOptions = () => ({
    meId: me && me.id,
    onOpen: (project) => window.EmpManage.view(project, refreshLists, me && me.id),
    onManage: (project) => window.EmpManage.open(project, refreshLists)
  });

  async function loadCards(set) {
    C.loading(set.box, "Loading projects…");
    set.pager.replaceChildren();
    try {
      const page = ui.normalizePage(await api.get(`${set.path}${api.queryString({ status: set.filter.value, page: set.page })}`));
      const rows = page.data || [];
      if (!rows.length) {
        C.message(set.box, set.filter.value ? "No projects have this status." : set.empty, false);
      } else {
        const grid = ui.element("div", { className: "emp-project-grid" });
        rows.forEach((project) => grid.append(C.projectCard(project, cardOptions())));
        set.box.replaceChildren(grid);
      }
      ui.pagination(set.pager, page, set.page, (next) => { set.page = next; loadCards(set); });
    } catch (error) {
      C.retry(set.box, error, () => loadCards(set));
    }
  }

  async function changeTaskStatus(task, select) {
    const previous = task.status || "todo";
    select.disabled = true;
    try {
      await api.patch(`/tasks/${encodeURIComponent(task.id)}/status`, { status: select.value });
      ui.notify("Task status updated.");
      await loadTasks();
    } catch (error) {
      select.value = previous;
      select.disabled = false;
      ui.notify(ui.explainError(error), true);
    }
  }

  function dueCell(task) {
    const overdue = task.due_date && task.status !== "done" && new Date(task.due_date) < new Date(C.today());
    const cell = ui.element("span", { className: overdue ? "emp-overdue" : "" }, task.due_date ? ui.formatDate(task.due_date) : "No due date");
    if (overdue) cell.title = "This task is overdue";
    return cell;
  }

  async function loadTasks() {
    C.loading(taskBox, "Loading tasks…");
    taskPager.replaceChildren();
    try {
      const page = ui.normalizePage(await api.get(`/tasks/my${api.queryString({ status: taskFilter.value, page: taskPage })}`));
      const rows = page.data || [];
      if (!rows.length) {
        C.message(taskBox, taskFilter.value ? "No tasks have this status." : "No tasks are assigned to you.", false);
      } else {
        ui.table(taskBox, [
          { key: "title", label: "Task", render: (task) => task.title || "Untitled task" },
          { key: "project", label: "Project", render: (task) => (task.project && task.project.name) || "Not set" },
          { key: "due_date", label: "Due", render: dueCell },
          {
            key: "status",
            label: "Status",
            render: (task) => {
              const select = ui.element("select", { className: "control emp-status-select", "aria-label": `Status for ${task.title || "task"}` });
              [["todo", "To do"], ["in_progress", "In progress"], ["done", "Done"]].forEach(([value, name]) => {
                select.append(ui.element("option", { value }, name));
              });
              select.value = task.status || "todo";
              select.addEventListener("change", (event) => changeTaskStatus(task, event.currentTarget));
              return select;
            }
          }
        ], rows, "No tasks are assigned to you.");
      }
      ui.pagination(taskPager, page, taskPage, (next) => { taskPage = next; loadTasks(); });
    } catch (error) {
      C.retry(taskBox, error, loadTasks);
    }
  }

  // Called after a lead or head changes something, so every open list shows the new state.
  function refreshLists() {
    Object.keys(lists).forEach((key) => { if (loaded[key]) loadCards(lists[key]); });
    if (loaded.tasks) loadTasks();
  }

  async function start() {
    const who = await C.identity();
    if (who.error) {
      [lists.projects.box, taskBox].forEach((box) => C.message(box, who.message, true));
      return;
    }
    me = who.person || {};
    level = await C.access();
    if (level.error) {
      const accessError = q("[data-access-error]");
      accessError.textContent = `Project and department permissions could not be loaded. ${ui.explainError(level.error)}`;
      accessError.hidden = false;
    }
    level.creatorId = me.id;
    level.creatorName = me.name || "You";
    C.roleChips(q("[data-role-chips]"), level);

    // A normal employee and a project lead never see the department tab.
    if (!level.head) {
      q('[data-tab="department"]').remove();
      q('[data-tab-panel="department"]').remove();
    }

    const createButton = q("[data-project-create]");
    if (createButton) {
      createButton.hidden = !(level.head || level.lead);
      createButton.addEventListener("click", () => window.EmpManage.create(level, refreshLists));
    }

    C.tabs(root, "projects", (key) => {
      if (loaded[key]) return;
      loaded[key] = true;
      if (key === "tasks") loadTasks();
      else loadCards(lists[key]);
    });

    // Dashboard shortcuts can open a project or start project creation directly.
    const params = new URLSearchParams(location.search);
    const openId = params.get("open");
    const shouldCreate = params.get("create") === "1";
    if (openId || shouldCreate) {
      params.delete("open");
      params.delete("create");
      const query = params.toString();
      history.replaceState(null, "", `${location.pathname}${query ? `?${query}` : ""}${location.hash}`);
    }
    if (openId) {
      window.EmpManage.view({ id: openId }, refreshLists, me.id);
    } else if (shouldCreate && (level.head || level.lead)) {
      window.EmpManage.create(level, refreshLists);
    }
  }

  Object.values(lists).forEach((set) => set.filter.addEventListener("change", () => { set.page = 1; loadCards(set); }));
  taskFilter.addEventListener("change", () => { taskPage = 1; loadTasks(); });
  start();
})();