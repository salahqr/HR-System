(function () {
  "use strict";
  const api = window.TerviqApi, ui = window.TerviqUI, root = document.querySelector("[data-my-appraisals-page]");
  if (!root) return;
  const area = root.querySelector("[data-my-appraisals]");
  api.get("/appraisals/my").then((raw) => {
    const page = ui.normalizePage(raw), rows = page.data || [];
    if (!rows.length) { area.replaceChildren(ui.element("div", { className: "empty-state" }, "No appraisals have been published for you yet.")); return; }
    const list = ui.element("div", { className: "employee-review-list" });
    rows.forEach((r) => {
      const card = ui.element("article", { className: "employee-review-card" });
      const header = ui.element("header", { className: "employee-review-head" });
      const details = ui.element("div", {});
      details.append(
        ui.element("h2", { className: "employee-review-period" }, `${ui.formatDate(r.period_start)} – ${ui.formatDate(r.period_end)}`),
        ui.element("p", { className: "employee-review-meta" }, `Published by ${r.reviewer?.name || "HR"}`)
      );
      const rating = ui.element("div", { className: "employee-review-rating", "aria-label": `Rating ${r.rating} out of 5` });
      rating.append(ui.element("strong", {}, String(r.rating)), ui.element("span", {}, "out of 5"));
      header.append(details, rating);
      const sections = ui.element("div", { className: "employee-review-sections" });
      [["Achievements", r.achievements], ["Development areas", r.improvements], ["Goals for next period", r.goals]].filter(([, value]) => value).forEach(([label, value]) => {
        const section = ui.element("section", { className: "employee-review-section" });
        section.append(ui.element("h3", {}, label), ui.element("p", {}, value));
        sections.append(section);
      });
      card.append(header);
      if (sections.childElementCount) card.append(sections);
      list.append(card);
    });
    area.replaceChildren(list);
  }).catch((error) => area.replaceChildren(ui.element("div", { className: "notice notice-error", role: "alert" }, ui.explainError(error))));
})();
