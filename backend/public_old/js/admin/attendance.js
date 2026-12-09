(function () {
  "use strict";
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const root = document.querySelector("[data-attendance-page]");
  if (!root) return;
  const table = root.querySelector("[data-attendance-table]");
  const pager = root.querySelector("[data-attendance-pagination]");
  const dialog = root.querySelector("[data-attendance-dialog]");
  const form = root.querySelector("[data-attendance-form]");
  let page = 1;
  let selected = null;
  let debounce = 0;
  const filters = ["#attendance-name", "#attendance-date", "#attendance-from", "#attendance-to", "#attendance-status"].map((selector) => root.querySelector(selector));

  function toInputDateTime(value) {
    return value ? String(value).replace(" ", "T").slice(0, 16) : "";
  }
  function toApiDateTime(value) {
    if (!value) return null;
    return `${value.replace("T", " ")}:00`;
  }

  function actions(row) {
    return ui.iconButton("correct", `Correct attendance for ${row.user && row.user.name ? row.user.name : "employee"}`, (event) => openEdit(row, event.currentTarget));
  }

  async function load() {
    table.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading attendance…"));
    const start = root.querySelector("#attendance-from").value;
    const end = root.querySelector("#attendance-to").value;
    if (start && end && end < start) {
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, "The end date must be on or after the start date."));
      pager.replaceChildren();
      return;
    }
    const query = {
      name: root.querySelector("#attendance-name").value.trim(),
      date: root.querySelector("#attendance-date").value,
      from: root.querySelector("#attendance-from").value,
      to: root.querySelector("#attendance-to").value,
      status: root.querySelector("#attendance-status").value,
      page,
      per_page: 10
    };
    try {
      const result = ui.normalizePage(await api.get(`/attendance${api.queryString(query)}`));
      ui.table(table, [
        { key: "user", label: "Employee", render: (row) => row.user && row.user.name },
        { key: "date", label: "Date", render: (row) => ui.formatDate(row.date) },
        { key: "come_in", label: "Check in", render: (row) => formatDateTime(row.come_in) },
        { key: "get_out", label: "Check out", render: (row) => formatDateTime(row.get_out) },
        { key: "break_minutes", label: "Break (min)" },
        { key: "status", label: "Status", render: (row) => ui.badge(row.status) },
        { key: "verification_method", label: "Method" },
        { key: "actions", label: "Actions", render: actions }
      ], result.data, "No attendance records match these filters.");
      ui.pagination(pager, result, page, (next) => { page = next; load(); });
    } catch (error) {
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error)));
    }
  }

  function formatDateTime(value) {
  if (!value) return "—";

  const date = new Date(value);

  if (isNaN(date.getTime())) return "—";

  return new Intl.DateTimeFormat("en-US", {
    month: "2-digit",
    day: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    hour12: true
  }).format(date);
}

  function openEdit(row, button) {
    if (button) ui.setBusy(button, true, "Loading…");
    selected = row;
    form.reset();
    form.elements.come_in.value = toInputDateTime(row.come_in);
    form.elements.get_out.value = toInputDateTime(row.get_out);
    form.elements.break_minutes.value = row.break_minutes ?? 0;
    form.elements.status.value = row.status || "";
    form.querySelector("[data-form-feedback]").textContent = "";
    dialog.showModal();
    if (button) ui.setBusy(button, false);
  }

  root.querySelectorAll("[data-close-dialog]").forEach((button) => button.addEventListener("click", () => dialog.close()));
  filters.forEach((input) => {
    const eventName = input.type === "search" ? "input" : "change";
    input.addEventListener(eventName, () => {
      const exactDate = root.querySelector("#attendance-date");
      const fromDate = root.querySelector("#attendance-from");
      const toDate = root.querySelector("#attendance-to");
      if (input === exactDate && input.value) {
        fromDate.value = "";
        toDate.value = "";
      } else if ((input === fromDate || input === toDate) && input.value) {
        exactDate.value = "";
      }
      window.clearTimeout(debounce);
      debounce = window.setTimeout(() => { page = 1; load(); }, 250);
    });
  });
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!selected || !form.reportValidity()) return;
    const body = {
      come_in: toApiDateTime(form.elements.come_in.value),
      get_out: toApiDateTime(form.elements.get_out.value),
      break_minutes: Number(form.elements.break_minutes.value),
      edit_reason: form.elements.edit_reason.value.trim()
    };
    if (form.elements.status.value) body.status = form.elements.status.value;
    const button = form.querySelector('button[type="submit"]');
    ui.setBusy(button, true, "Saving…");
    try {
      await api.put(`/attendance/${encodeURIComponent(selected.id)}`, body);
      dialog.close();
      ui.notify("Attendance correction saved.");
      load();
    } catch (error) {
      form.querySelector("[data-form-feedback]").textContent = ui.explainError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });
  load();
})();
