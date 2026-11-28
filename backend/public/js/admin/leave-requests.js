(function () {
  "use strict";
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const root = document.querySelector("[data-leave-page]");
  if (!root) return;
  const table = root.querySelector("[data-leave-table]");
  const pager = root.querySelector("[data-leave-pagination]");
  const dialog = root.querySelector("[data-decision-dialog]");
  const form = root.querySelector("[data-decision-form]");
  let page = 1;
  let selected = null;

  function requestDetails(row) {
    return [row.leave_type, row.leave_kind, ui.formatDate(row.start_date), row.end_date ? `to ${ui.formatDate(row.end_date)}` : row.leave_time].filter(Boolean).join(" · ");
  }

  function decisionButton(row) {
    if (row.status !== "pending" || !canDecide(row)) return ui.element("span", { className: "field-help" }, row.status === "pending" ? "Read only" : "No action");
    return ui.iconButton("review", `Review leave request from ${row.user && row.user.name ? row.user.name : "employee"}`, () => openDecision(row));
  }

  function canDecide(row) {
    const actor = window.TerviqSession && window.TerviqSession.user;
    const owner = row && row.user;
    if (!actor || !owner || String(actor.id) === String(owner.id)) return false;
    if (actor.role === "hr") return !!actor.is_supervisor || owner.role === "employee";
    if (actor.role === "admin") return owner.role === "hr" || owner.role === "employee";
    return false;
  }

  async function load() {
    if (window.TerviqSessionReady && !(await window.TerviqSessionReady)) {
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, "Sign in with an authorized Admin or HR account to review requests."));
      pager.replaceChildren();
      return;
    }
    table.replaceChildren(ui.element("div", { className: "loading-state" }, "Loading leave requests…"));
    const status = root.querySelector("#leave-status-filter").value;
    try {
      const result = ui.normalizePage(await api.get(`/leave-requests${api.queryString({ status, page })}`));
      ui.table(table, [
        { key: "user", label: "Employee", render: (row) => row.user && row.user.name },
        { key: "request", label: "Request", render: requestDetails },
        { key: "amount", label: "Days" },
        { key: "status", label: "Status", render: (row) => ui.badge(row.status) },
        { key: "note", label: "Note" },
        { key: "actions", label: "Actions", render: decisionButton }
      ], result.data, "No leave requests match this status.");
      ui.pagination(pager, result, page, (next) => { page = next; load(); });
    } catch (error) {
      table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error)));
    }
  }

  function openDecision(row) {
    selected = row;
    form.reset();
    form.elements.decision_comment.required = false;
    root.querySelector("[data-decision-summary]").textContent = `${row.user && row.user.name ? row.user.name : "Employee"} · ${requestDetails(row)}`;
    form.querySelector("[data-form-feedback]").textContent = "";
    dialog.showModal();
  }

  root.querySelector("#leave-status-filter").addEventListener("change", () => { page = 1; load(); });
  root.querySelectorAll("[data-close-dialog]").forEach((button) => button.addEventListener("click", () => dialog.close()));
  form.elements.status.addEventListener("change", () => {
    form.elements.decision_comment.required = form.elements.status.value === "rejected";
  });
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!selected || !form.reportValidity()) return;
    const status = form.elements.status.value;
    const decision_comment = form.elements.decision_comment.value.trim();
    if (status === "rejected" && !decision_comment) {
      form.querySelector("[data-form-feedback]").textContent = "A comment is required when rejecting a request.";
      return;
    }
    const button = form.querySelector('button[type="submit"]');
    ui.setBusy(button, true, "Saving…");
    try {
      const body = { status };
      if (decision_comment || status === "rejected") body.decision_comment = decision_comment;
      await api.put(`/leave-requests/${encodeURIComponent(selected.id)}/decision`, body);
      dialog.close();
      ui.notify(`Request ${status}.`);
      load();
    } catch (error) {
      form.querySelector("[data-form-feedback]").textContent = ui.explainError(error);
    } finally {
      ui.setBusy(button, false);
    }
  });
  load();
})();
