(function () {
  "use strict";

  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const root = document.querySelector("[data-holidays-page]");
  if (!root) return;

  const table = root.querySelector("[data-holidays-table]");
  const pager = root.querySelector("[data-holidays-pagination]");
  const dialog = root.querySelector("[data-holiday-dialog]");
  const form = root.querySelector("[data-holiday-form]");
  let selected = null;
  let page = 1;

  function actions(row) {
    const wrap = ui.element("div", { className: "holiday-actions" });
    if (row.archived_at) {
      wrap.append(ui.iconButton("restore", `Restore ${row.name}`, () => setArchived(row, false)));
    } else {
      wrap.append(
        ui.iconButton("edit", `Edit ${row.name}`, () => openForm(row)),
        ui.iconButton("archive", `Archive ${row.name}`, () => setArchived(row, true))
      );
    }
    return wrap;
  }

  async function load() {
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) return;
    const role = String(window.TerviqSession?.user?.role || "").toLowerCase();
    const actor = window.TerviqSession?.user;
    const canManage = role === "admin" || (role === "hr" && !!actor?.is_supervisor);
    if (!canManage) {
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, "Sign in with an Admin or HR supervisor account to manage holidays."));
      pager.replaceChildren();
      return;
    }

    table.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading holidays…"));
    const status = root.querySelector("#holiday-status-filter").value;
    try {
      const result = ui.normalizePage(await api.get(`/holidays${api.queryString({ status, page })}`));
      ui.table(table, [
        { key: "date", label: "Date", render: (row) => ui.formatDate(row.date) },
        { key: "name", label: "Holiday" },
        { key: "status", label: "Status", render: (row) => ui.badge(row.archived_at ? "archived" : "active") },
        { key: "actions", label: "Actions", render: actions }
      ], result.data, "No holidays match this filter.");
      ui.pagination(pager, result, page, (next) => { page = next; load(); });
    } catch (error) {
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error)));
      pager.replaceChildren();
    }
  }

  function openForm(row) {
    selected = row || null;
    form.reset();
    form.elements.date.value = row ? String(row.date).slice(0, 10) : "";
    form.elements.name.value = row ? row.name : "";
    root.querySelector("[data-holiday-dialog-title]").textContent = row ? "Edit holiday" : "Add holiday";
    root.querySelector("[data-holiday-submit]").textContent = row ? "Save changes" : "Add holiday";
    root.querySelector("[data-holiday-feedback]").textContent = "";
    dialog.showModal();
  }

  async function setArchived(row, archived) {
    const action = archived ? "archive" : "restore";
    const verb = archived ? "Archive" : "Restore";
    if (!window.confirm(`${verb} “${row.name}”?`)) return;
    try {
      await api.patch(`/holidays/${encodeURIComponent(row.id)}/${action}`);
      ui.notify(`Holiday ${archived ? "archived" : "restored"}.`);
      load();
    } catch (error) {
      ui.notify(ui.explainError(error), "error");
    }
  }

  root.querySelector("[data-open-holiday]").addEventListener("click", () => openForm(null));
  root.querySelectorAll("[data-close-holiday]").forEach((button) => button.addEventListener("click", () => dialog.close()));
  root.querySelector("#holiday-status-filter").addEventListener("change", () => { page = 1; load(); });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const button = root.querySelector("[data-holiday-submit]");
    const body = {
      date: form.elements.date.value,
      name: form.elements.name.value.trim()
    };
    if (!body.name) return;

    ui.setBusy(button, true, "Saving…");
    root.querySelector("[data-holiday-feedback]").textContent = "";
    try {
      if (selected) {
        await api.put(`/holidays/${encodeURIComponent(selected.id)}`, body);
        ui.notify("Holiday updated.");
      } else {
        await api.post("/holidays", body);
        ui.notify("Holiday added.");
      }
      dialog.close();
      load();
    } catch (error) {
      root.querySelector("[data-holiday-feedback]").textContent = ui.explainError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });

  load();
})();
