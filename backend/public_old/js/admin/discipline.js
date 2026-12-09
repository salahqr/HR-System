(function () {
  "use strict";
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const root = document.querySelector("[data-discipline-page]");
  if (!root) return;
  const table = root.querySelector("[data-discipline-table]");
  const pager = root.querySelector("[data-discipline-pagination]");
  const createDialog = root.querySelector("[data-discipline-dialog]");
  const createForm = root.querySelector("[data-discipline-form]");
  const revokeDialog = root.querySelector("[data-revoke-dialog]");
  const revokeForm = root.querySelector("[data-revoke-form]");
  let kind = "warnings";
  let page = 1;
  let selected = null;

  function actionCell(row) {
    if (row.status !== "active") return ui.element("span", { className: "field-help" }, "No action");
    const button = ui.iconButton("revoke", `Revoke ${kind === "warnings" ? "warning" : "strike"}`, () => openRevoke(row));
    button.classList.add("discipline-revoke-button");
    button.append(ui.element("span", {}, "Revoke"));
    return button;
  }

  function columns() {
    if (kind === "warnings") return [
      { key: "user", label: "Employee", render: (row) => row.user && row.user.name },
      { key: "reason", label: "Reason" },
      { key: "created_at", label: "Date", render: (row) => ui.formatDate(row.created_at) },
      { key: "issuer", label: "Issued by", render: (row) => row.issuer && row.issuer.name },
      { key: "actions", label: "Actions", render: actionCell },
      { key: "status", label: "Status", render: (row) => ui.badge(row.status) }
    ];
    return [
      { key: "user", label: "Employee", render: (row) => row.user && row.user.name },
      { key: "reason", label: "Reason" },
      { key: "created_at", label: "Date", render: (row) => ui.formatDate(row.created_at) },
      { key: "issuer", label: "Issued by", render: (row) => row.is_automatic ? "Automatic" : row.issuer && row.issuer.name },
      { key: "penalty_amount", label: "Recorded amount" },
      { key: "actions", label: "Actions", render: actionCell },
      { key: "status", label: "Status", render: (row) => ui.badge(row.status) }
    ];
  }

  async function load() {
    table.replaceChildren(ui.element("div", { className: "loading-state" }, `Loading ${kind}…`));
    const status = root.querySelector("[data-discipline-status]").value;
    try {
      const result = ui.normalizePage(await api.get(`/${kind}${api.queryString({ status, page })}`));
      const rows = result.data.map((row) => Object.assign({}, row, {
        status: row.revoked_at ? "revoked" : kind === "warnings" && row.strike_id ? "used" : "active"
      }));
      ui.table(table, columns(), rows, `No ${kind} match this status.`);
      ui.pagination(pager, result, page, (next) => { page = next; load(); });
    } catch (error) {
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error)));
    }
  }

  function selectKind(next) {
    kind = next;
    page = 1;
    root.querySelectorAll("[data-discipline-tab]").forEach((button) => button.setAttribute("aria-selected", String(button.dataset.disciplineTab === (kind === "warnings" ? "warnings" : "strikes"))));
    const status = root.querySelector("[data-discipline-status]");
    const used = status.querySelector('option[value="used"]');
    used.hidden = kind !== "warnings";
    if (kind === "strikes" && status.value === "used") status.value = "";
    load();
  }

  function openRevoke(row) {
    selected = row;
    revokeForm.reset();
    revokeForm.querySelector("[data-revoke-feedback]").textContent = "";
    revokeDialog.showModal();
  }

  let peopleSearchDelay = 0;
  async function loadPeople(search) {
    const select = createForm.elements.user_id;
    select.replaceChildren(ui.element("option", { value: "" }, "Loading employees…"));
    try {
      const result = ui.normalizePage(await api.get(`/user/users${api.queryString({ name: search, status: "active", per_page: 100 })}`));
      const people = result.data.filter((user) => !user.archived_at);
      select.replaceChildren(ui.element("option", { value: "" }, people.length ? "Choose an employee" : "No matching employees"));
      people.forEach((person) => {
        const label = [person.name, person.job_title, person.department_name].filter(Boolean).join(" · ");
        select.append(ui.element("option", { value: person.id }, label));
      });
    } catch (error) {
      select.replaceChildren(ui.element("option", { value: "" }, "Could not load employees"));
      createForm.querySelector("[data-form-feedback]").textContent = ui.explainError(error);
    }
  }

  root.querySelectorAll("[data-discipline-tab]").forEach((button) => button.addEventListener("click", () => selectKind(button.dataset.disciplineTab)));
  root.querySelector("[data-discipline-status]").addEventListener("change", () => { page = 1; load(); });
  root.querySelector("[data-open-discipline]").addEventListener("click", () => {
    createForm.reset();
    createForm.querySelector("[data-form-feedback]").textContent = "";
    loadPeople("");
    createDialog.showModal();
  });
  createForm.querySelector("#discipline-user-search").addEventListener("input", (event) => {
    window.clearTimeout(peopleSearchDelay);
    peopleSearchDelay = window.setTimeout(() => loadPeople(event.currentTarget.value.trim()), 260);
  });
  createForm.elements.kind.addEventListener("change", () => {
    const strike = createForm.elements.kind.value === "strike";
    createForm.querySelector("[data-penalty-field]").hidden = !strike;
    createForm.querySelector("[data-discipline-dialog-title]").textContent = strike ? "Create strike" : "Create warning";
  });
  root.querySelectorAll("[data-close-dialog]").forEach((button) => button.addEventListener("click", () => createDialog.close()));
  root.querySelectorAll("[data-close-revoke]").forEach((button) => button.addEventListener("click", () => revokeDialog.close()));

  createForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!createForm.reportValidity()) return;
    const formData = new FormData(createForm);
    const type = formData.get("kind");
    const body = {
      user_id: String(formData.get("user_id") || "").trim(),
      reason: String(formData.get("reason") || "").trim()
    };
    if (type === "strike" && formData.get("penalty_amount")) body.penalty_amount = Number(formData.get("penalty_amount"));
    const button = createForm.querySelector('button[type="submit"]');
    ui.setBusy(button, true, "Creating…");
    try {
      const result = await api.post(type === "strike" ? "/strikes" : "/warnings", body);
      createDialog.close();
      if (type === "warning" && result && result.strike) ui.notify("Warning created and an automatic strike was recorded.");
      else ui.notify(type === "strike" ? "Strike recorded." : "Warning recorded.");
      selectKind(type === "strike" ? "strikes" : "warnings");
    } catch (error) {
      createForm.querySelector("[data-form-feedback]").textContent = ui.explainError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });

  revokeForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!selected || !revokeForm.reportValidity()) return;
    const reason = revokeForm.elements.reason.value.trim();
    const endpoint = kind === "warnings" ? `/warnings/${encodeURIComponent(selected.id)}/revoke` : `/strikes/${encodeURIComponent(selected.id)}/revoke`;
    const button = revokeForm.querySelector('button[type="submit"]');
    ui.setBusy(button, true, "Revoking…");
    try {
      await api.patch(endpoint, { reason });
      revokeDialog.close();
      ui.notify(`${kind === "warnings" ? "Warning" : "Strike"} revoked.`);
      load();
    } catch (error) {
      revokeForm.querySelector("[data-revoke-feedback]").textContent = ui.explainError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });

  createForm.querySelector("[data-penalty-field]").hidden = true;
  load();
})();
