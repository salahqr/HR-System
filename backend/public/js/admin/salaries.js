(function () {
  "use strict";
  const api = window.TerviqApi, ui = window.TerviqUI, root = document.querySelector("[data-salaries-page]");
  if (!root) return;
  const table = root.querySelector("[data-salaries-table]"), historySection = root.querySelector("[data-salary-history-section]"), history = root.querySelector("[data-salary-history]"), pager = root.querySelector("[data-salary-pagination]"), dialog = root.querySelector("[data-salary-dialog]"), form = root.querySelector("[data-salary-form]");
  let people = [], selected = null, page = 1, peoplePage = 1;
  const wholeAmount = new Intl.NumberFormat(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 });
  function money(value) {
    if (value == null || value === "") return "Not set";
    const amount = Number(value);
    return Number.isFinite(amount) ? `${wholeAmount.format(amount)} JOD` : "Not set";
  }
  const peoplePager = root.querySelector("[data-salary-people-pagination]");
  const peoplePerPage = 10;
  function renderStatistics() {
    const stats = root.querySelector("[data-salary-stats]");
    const chart = root.querySelector("[data-salary-chart]");
    const amounts = people
      .filter((person) => person.salary !== null && person.salary !== undefined && person.salary !== "")
      .map((person) => Number(person.salary))
      .filter((amount) => Number.isFinite(amount) && amount >= 0)
      .sort((a, b) => a - b);
    const total = amounts.reduce((sum, amount) => sum + amount, 0);
    const middle = Math.floor(amounts.length / 2);
    const median = amounts.length ? (amounts.length % 2 ? amounts[middle] : (amounts[middle - 1] + amounts[middle]) / 2) : null;
    const metrics = [
      ["Total salary", amounts.length ? money(total) : "—", "Sum of recorded amounts"],
      ["Average salary", amounts.length ? money(total / amounts.length) : "—", "Per recorded salary"],
      ["Median salary", median == null ? "—" : money(median), "Middle recorded amount"],
      ["Salary coverage", `${amounts.length} / ${people.length}`, "People with salary records"]
    ];
    stats.replaceChildren(...metrics.map(([label, value, note]) => {
      const card = ui.element("article", { className: "salary-stat-card" });
      card.append(ui.element("span", { className: "salary-stat-label" }, label),
        ui.element("strong", { className: "salary-stat-value" }, value),
        ui.element("small", { className: "salary-stat-note" }, note));
      return card;
    }));
    const departments = new Map();
    people.forEach((person) => {
      if (person.salary === null || person.salary === undefined || person.salary === "") return;
      const amount = Number(person.salary);
      if (!Number.isFinite(amount) || amount < 0) return;
      const name = person.department || "No department";
      const entry = departments.get(name) || { name, total: 0, count: 0 };
      entry.total += amount;
      entry.count++;
      departments.set(name, entry);
    });
    const rows = Array.from(departments.values()).sort((a, b) => b.total - a.total);
    const max = rows.length ? rows[0].total : 0;
    if (!rows.length) {
      chart.replaceChildren(ui.element("p", { className: "salary-chart-empty" }, "No salary amounts are available for the breakdown."));
      return;
    }
    chart.replaceChildren(...rows.map((entry) => {
      const row = ui.element("div", { className: "salary-chart-row" });
      const label = ui.element("div", { className: "salary-chart-label" });
      label.append(ui.element("strong", {}, entry.name),
        ui.element("small", {}, `${entry.count} ${entry.count === 1 ? "record" : "records"}`));
      const track = ui.element("div", { className: "salary-chart-track", "aria-hidden": "true" });
      const fill = ui.element("div", { className: "salary-chart-fill" });
      fill.style.width = `${max ? (entry.total / max) * 100 : 0}%`;
      track.append(fill);
      row.append(label, track, ui.element("strong", { className: "salary-chart-amount" }, money(entry.total)));
      return row;
    }));
  }
  function renderPeople() {
    const last = Math.max(1, Math.ceil(people.length / peoplePerPage));
    peoplePage = Math.min(peoplePage, last);
    const visible = people.slice((peoplePage - 1) * peoplePerPage, peoplePage * peoplePerPage);
    ui.table(table, [
      { key: "name", label: "Employee", render: (u) => ui.element("button", { type: "button", className: "salary-person-select", "data-person-id": u.id, "aria-pressed": String(selected?.id === u.id) }, u.name) },
      { key: "job_title", label: "Position", render: (u) => u.job_title || "—" },
      { key: "department", label: "Department", render: (u) => u.department || "—" },
      { key: "salary", label: "Current salary", render: (u) => money(u.salary) },
    ], visible, "No employees are available.");
    table.querySelectorAll("[data-person-id]").forEach((button) => button.addEventListener("click", () => showHistory(people.find((u) => u.id === button.dataset.personId))));
    ui.pagination(peoplePager, { total: people.length, per_page: peoplePerPage, last_page: last }, peoplePage, (next) => {
      peoplePage = next;
      renderPeople();
    });
  }
  async function loadPeople() {
    try {
      people = await api.get("/salaries");
      renderStatistics();
      renderPeople();
    } catch (error) {
      root.querySelector("[data-salary-stats]").replaceChildren(ui.element("p", { className: "notice notice-error", role: "alert" }, "Salary statistics could not be loaded."));
      root.querySelector("[data-salary-chart]").replaceChildren(ui.element("p", { className: "salary-chart-empty" }, "Breakdown unavailable."));
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error)));
    }
  }

  async function showHistory(person, requestedPage = 1) {
    if (!person) return; selected = person; page = requestedPage; historySection.hidden = false;
    table.querySelectorAll("[data-person-id]").forEach((button) => {
      button.setAttribute("aria-pressed", String(button.dataset.personId === person.id));
    });
    root.querySelector("[data-salary-selected]").textContent = `${person.name} · Salary history`;
    root.querySelector("[data-open-salary]").disabled = false;
    try {
      const result = ui.normalizePage(await api.get(`/users/${encodeURIComponent(person.id)}/salary-history${api.queryString({ page })}`));
      ui.table(history, [
        { key: "effective_date", label: "Effective date", render: (r) => ui.formatDate(r.effective_date) },
        { key: "previous_amount", label: "Previous", render: (r) => money(r.previous_amount) },
        { key: "new_amount", label: "New salary", render: (r) => money(r.new_amount) },
        { key: "reason", label: "Reason", render: (r) => r.reason || "—" },
        { key: "changed_by", label: "Recorded by", render: (r) => r.changed_by?.name || "—" },
      ], result.data, "No salary changes have been recorded.");
      ui.pagination(pager, result, page, (next) => { showHistory(person, next); });
    } catch (error) { history.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error))); }
  }
  root.querySelector("[data-open-salary]").addEventListener("click", () => { if (!selected) return; form.reset(); form.elements.effective_date.value = new Date().toISOString().slice(0, 10); root.querySelector("[data-salary-feedback]").textContent = ""; dialog.showModal(); });
  root.querySelectorAll("[data-close-salary]").forEach((b) => b.addEventListener("click", () => dialog.close()));
  form.addEventListener("submit", async (event) => {
    event.preventDefault(); if (!form.reportValidity() || !selected) return;
    const body = Object.fromEntries(new FormData(form)); body.new_amount = Number(body.new_amount); body.reason = body.reason.trim() || null;
    const button = root.querySelector("[data-salary-submit]"); ui.setBusy(button, true, "Saving…");
    try { await api.post(`/users/${encodeURIComponent(selected.id)}/salary-changes`, body); dialog.close(); ui.notify("Salary change recorded."); await loadPeople(); await showHistory(selected); }
    catch (error) { root.querySelector("[data-salary-feedback]").textContent = ui.explainError(error); }
    finally { ui.setBusy(button, false); }
  });
  loadPeople();
})();
