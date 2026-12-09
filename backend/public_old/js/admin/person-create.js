(function () {
  "use strict";
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const root = document.querySelector("[data-person-create]");
  if (!root) return;

  const form = root.querySelector("[data-create-person-form]");
  const department = form.elements.department_id;
  const departmentState = root.querySelector("[data-department-state]");
  const feedback = root.querySelector("[data-person-feedback]");
  const status = root.querySelector("[data-form-status]");
  const submitButton = root.querySelector("[data-submit-person]");
  const role = form.elements.role;
  const hrFields = root.querySelector("[data-hr-fields]");
  let departmentsReady = false;
  let saving = false;

  function clearFieldErrors() {
    root.querySelectorAll("[data-field]").forEach((field) => {
      field.removeAttribute("aria-invalid");
      field.querySelectorAll("[aria-invalid]").forEach((control) => control.removeAttribute("aria-invalid"));
      const old = field.querySelector("[data-field-error]");
      if (old) old.remove();
    });
  }

  function clearFeedback() {
    feedback.hidden = true;
    feedback.replaceChildren();
    clearFieldErrors();
  }

  function fieldError(fieldName, message) {
    const wrapper = root.querySelector(`[data-field="${CSS.escape(fieldName)}"]`);
    if (!wrapper) return;
    wrapper.setAttribute("aria-invalid", "true");
    const control = wrapper.querySelector("input, select, textarea");
    if (control) control.setAttribute("aria-invalid", "true");
    let detail = wrapper.querySelector("[data-field-error]");
    if (!detail) {
      detail = ui.element("span", { className: "field-help", dataset: { fieldError: "true" } });
      wrapper.append(detail);
    }
    detail.textContent = message;
  }

  function showError(message, errors) {
    feedback.replaceChildren();
    feedback.hidden = false;
    feedback.append(ui.element("strong", {}, message));
    const messages = [];
    if (errors && typeof errors === "object") {
      Object.entries(errors).forEach(([name, values]) => {
        const first = Array.isArray(values) ? values[0] : values;
        if (first) {
          messages.push(String(first));
          fieldError(name, String(first));
        }
      });
    }
    if (messages.length) {
      const list = ui.element("ul", { className: "person-form-error-list" });
      messages.forEach((item) => list.append(ui.element("li", {}, item)));
      feedback.append(list);
    }
  }

  function refreshRoleFields() {
    const isHr = role.value === "hr";
    hrFields.hidden = !isHr;
    form.elements.is_supervisor.disabled = !isHr;
    form.elements.is_head_of_department.disabled = !isHr;
    if (!isHr) {
      form.elements.is_supervisor.checked = false;
      form.elements.is_head_of_department.checked = false;
    }
  }

  async function loadDepartments() {
    departmentsReady = false;
    submitButton.disabled = true;
    department.disabled = true;
    departmentState.textContent = "Loading department list…";
    department.replaceChildren(ui.element("option", { value: "" }, "Loading departments…"));
    try {
      const items = await ui.fillDepartments(department, false);
      department.replaceChildren(ui.element("option", { value: "" }, "No department"));
      items.forEach((item) => department.append(ui.element("option", { value: item.id }, item.name)));
      department.disabled = false;
      departmentsReady = true;
      departmentState.textContent = items.length ? `${items.length} department${items.length === 1 ? "" : "s"} available.` : "No departments are currently available.";
      submitButton.disabled = false;
    } catch (error) {
      department.replaceChildren(ui.element("option", { value: "" }, "Department list unavailable"));
      departmentState.replaceChildren(ui.element("span", {}, `Departments could not be loaded: ${ui.explainError(error)} `));
      const retry = ui.element("button", { type: "button", className: "button button-secondary" }, "Retry");
      retry.addEventListener("click", loadDepartments);
      departmentState.append(retry);
      submitButton.disabled = true;
    }
  }

  function makePayload() {
    const body = ui.formData(form);
    const payload = {
      name: String(body.name || "").trim(),
      email: String(body.email || "").trim(),
      password: body.password,
      password_confirmation: body.password_confirmation,
      role: body.role
    };
    ["department_id", "job_title", "hire_date", "salary", "phone", "address"].forEach((key) => {
      if (body[key] !== undefined && String(body[key]).trim() !== "") {
        payload[key] = key === "salary" ? Number(body[key]) : String(body[key]).trim();
      }
    });
    if (body.role === "hr") {
      payload.is_supervisor = Boolean(body.is_supervisor);
      payload.is_head_of_department = Boolean(body.is_head_of_department);
    }
    return payload;
  }

  role.addEventListener("change", () => {
    clearFeedback();
    refreshRoleFields();
  });

  form.addEventListener("input", (event) => {
    const field = event.target.closest("[data-field]");
    if (field) {
      field.removeAttribute("aria-invalid");
      field.querySelectorAll("[aria-invalid]").forEach((control) => control.removeAttribute("aria-invalid"));
      const old = field.querySelector("[data-field-error]");
      if (old) old.remove();
    }
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (saving || !departmentsReady) return;
    clearFeedback();
    if (!form.checkValidity()) {
      const validationErrors = {};
      Array.from(form.elements).forEach((control) => {
        if (control.willValidate && !control.validity.valid && control.name) {
          validationErrors[control.name] = control.validationMessage;
          fieldError(control.name, control.validationMessage);
        }
      });
      showError("Please check the highlighted fields.", validationErrors);
      const firstInvalid = form.querySelector(":invalid");
      if (firstInvalid) firstInvalid.focus();
      return;
    }
    if (form.elements.password.value !== form.elements.password_confirmation.value) {
      fieldError("password_confirmation", "Enter the same password in both password fields.");
      showError("Please check the highlighted fields.");
      return;
    }
    if (role.value === "hr" && form.elements.is_head_of_department.checked && !department.value) {
      fieldError("department_id", "Choose a department before assigning department head.");
      showError("A department is required for a department head.");
      department.focus();
      return;
    }
    const payload = makePayload();
    saving = true;
    submitButton.disabled = true;
    ui.setBusy(submitButton, true, "Creating…");
    status.textContent = "Creating the new account…";
    try {
      await api.post("/user/users", payload);
      status.textContent = "Employee account created. Returning to Employees…";
      window.location.assign(root.dataset.peopleUrl);
    } catch (error) {
      const errors = error && error.data && error.data.errors;
      showError(ui.explainError(error), errors);
      status.textContent = "The employee account could not be created. Review the errors and try again.";
      saving = false;
      ui.setBusy(submitButton, false);
    }
  });

  async function start() {
    refreshRoleFields();
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) {
      showError("Sign in with an Admin account to create an employee.");
      return;
    }
    loadDepartments();
  }
  start();
})();
