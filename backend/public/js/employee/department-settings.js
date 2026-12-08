(function () {
  "use strict";

  const root = document.querySelector("[data-emp-projects]");
  if (!root) return;

  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const C = window.EmpCommon;
  const panel = root.querySelector("[data-department-settings]");
  const select = root.querySelector("[data-headed-department]");
  const editButton = root.querySelector("[data-edit-department]");
  const headerEditButton = root.querySelector("[data-edit-department-header]");
  const dialog = root.querySelector("[data-department-dialog]");
  const form = root.querySelector("[data-department-form]");
  const errorBox = root.querySelector("[data-department-error]");
  const saveButton = root.querySelector("[data-department-save]");
  if (!panel || !select || !editButton || !dialog || !form) return;

  const show = () => (typeof dialog.showModal === "function" ? dialog.showModal() : dialog.setAttribute("open", "open"));
  const hide = () => (typeof dialog.close === "function" ? dialog.close() : dialog.removeAttribute("open"));

  function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
    errorBox.focus();
  }

  async function openEditor() {
    errorBox.hidden = true;
    editButton.disabled = true;
    try {
      const response = await api.get(`/departments/${encodeURIComponent(select.value)}`);
      const department = response.department || response;
      form.elements.name.value = department.name || "";
      form.elements.work_start_time.value = String(department.work_start_time || "").slice(0, 5);
      form.elements.grace_period_minutes.value = Number(department.grace_period_minutes) || 0;
      form.elements.timezone.value = department.timezone || "";
      const workingDays = new Set(Array.isArray(department.working_days) ? department.working_days : []);
      form.querySelectorAll('[name="working_days"]').forEach((input) => {
        input.checked = workingDays.has(input.value);
      });
      show();
      form.elements.name.focus();
    } catch (error) {
      ui.notify(ui.explainError(error), true);
    } finally {
      editButton.disabled = false;
    }
  }

  async function save(event) {
    event.preventDefault();
    errorBox.hidden = true;
    const workingDays = Array.from(form.querySelectorAll('[name="working_days"]:checked'), (input) => input.value);
    if (!workingDays.length) {
      showError("Choose at least one working day.");
      return;
    }

    const payload = {
      name: form.elements.name.value.trim(),
      work_start_time: form.elements.work_start_time.value,
      grace_period_minutes: Number(form.elements.grace_period_minutes.value),
      working_days: workingDays,
      timezone: form.elements.timezone.value.trim()
    };

    saveButton.disabled = true;
    saveButton.textContent = "Saving…";
    try {
      const response = await api.put(`/departments/${encodeURIComponent(select.value)}`, payload);
      const department = response.department || response;
      const selectedOption = select.options[select.selectedIndex];
      if (selectedOption) selectedOption.textContent = department.name;
      hide();
      ui.notify("Department details updated.");
    } catch (error) {
      showError(ui.explainError(error));
    } finally {
      saveButton.disabled = false;
      saveButton.textContent = "Save department";
    }
  }

  root.querySelectorAll("[data-department-close]").forEach((button) => {
    button.addEventListener("click", hide);
  });
  editButton.addEventListener("click", openEditor);
  if (headerEditButton) headerEditButton.addEventListener("click", openEditor);
  form.addEventListener("submit", save);

  async function start() {
    const who = await C.identity();
    if (who.error) return;
    const level = await C.access();
    const departments = Array.isArray(level.headedDepartments) ? level.headedDepartments : [];
    if (!level.head || !departments.length) return;

    departments.forEach((department) => {
      select.append(ui.element("option", { value: department.id }, department.name));
    });
    panel.hidden = false;
    if (headerEditButton) headerEditButton.hidden = false;

    const params = new URLSearchParams(window.location.search);
    if (params.get("edit_department") === "1" && select.value) {
      params.delete("edit_department");
      const query = params.toString();
      window.history.replaceState(
        null,
        "",
        `${window.location.pathname}${query ? `?${query}` : ""}${window.location.hash}`
      );
      await openEditor();
    }
  }

  start();
})();
