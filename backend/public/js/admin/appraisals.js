(function () {
  "use strict";
  const api = window.TerviqApi, ui = window.TerviqUI, root = document.querySelector("[data-appraisals-page]");
  if (!root) return;
  const table = root.querySelector("[data-appraisals-table]"), pager = root.querySelector("[data-appraisals-pagination]"), dialog = root.querySelector("[data-appraisal-dialog]"), form = root.querySelector("[data-appraisal-form]");
  let page = 1;
  async function load() {
    try {
      const result = ui.normalizePage(await api.get(`/appraisals${api.queryString({ page })}`));
      ui.table(table, [
        { key: "employee", label: "Employee", render: (r) => r.employee?.name || "—" },
        { key: "period", label: "Review period", render: (r) => `${ui.formatDate(r.period_start)} – ${ui.formatDate(r.period_end)}` },
        { key: "rating", label: "Rating", render: (r) => `${r.rating} / 5` },
        { key: "reviewer", label: "Reviewer", render: (r) => r.reviewer?.name || "—" },
        { key: "status", label: "Visibility", render: (r) => ui.badge(r.status) },
        { key: "summary", label: "Goals", render: (r) => r.goals || "—" },
      ], result.data, "No appraisals have been written yet.");
      ui.pagination(pager, result, page, (next) => { page = next; load(); });
    } catch (error) { table.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error))); pager.replaceChildren(); }
  }
  async function openForm() {
    form.reset();
    const page = ui.normalizePage(await api.get("/user/users?status=active&per_page=100"));
    const select = form.elements.employee_id;
    select.replaceChildren(ui.element("option", { value: "" }, "Choose employee"));
    (page.data || []).filter((u) => u.role === "employee").forEach((u) => select.append(ui.element("option", { value: u.id }, `${u.name}${u.job_title ? ` · ${u.job_title}` : ""}`)));
    form.elements.status.value = "draft"; root.querySelector("[data-appraisal-feedback]").textContent = ""; window.WorkspacePage.open(dialog);
  }
  root.querySelector("[data-open-appraisal]").addEventListener("click", () => openForm().catch((e) => ui.notify(ui.explainError(e), "error")));
  root.querySelectorAll("[data-close-appraisal]").forEach((b) => b.addEventListener("click", () => window.WorkspacePage.close(dialog)));
  form.addEventListener("submit", async (event) => {
    event.preventDefault(); if (!form.reportValidity()) return;
    const body = Object.fromEntries(new FormData(form));
    body.rating = Number(body.rating);
    ["achievements", "improvements", "goals"].forEach((key) => { body[key] = body[key].trim() || null; });
    const button = root.querySelector("[data-appraisal-submit]"); ui.setBusy(button, true, "Saving…");
    try { await api.post("/appraisals", body); window.WorkspacePage.close(dialog); ui.notify("Appraisal saved."); load(); }
    catch (error) { root.querySelector("[data-appraisal-feedback]").textContent = ui.explainError(error); }
    finally { ui.setBusy(button, false); }
  });
  load();
})();
