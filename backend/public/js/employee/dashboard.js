(function () {
  "use strict";

  const root = document.querySelector("[data-emp-dashboard]");
  if (!root) return;

  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const C = window.EmpCommon;
  const q = (selector) => root.querySelector(selector);
  const errorBox = q("[data-error]");
  const periodSelect = q("[data-period]");

  const text = (selector, value) => { q(selector).textContent = value; };
  const round = (value) => Math.round(value * 10) / 10;
  const plural = (count, word) => `${count} ${word}${count === 1 ? "" : "s"}`;

  function showProblem(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
  }

  function renderToday(row) {
    const status = row && row.status;
    q("[data-today-badge]").replaceChildren(status ? C.badge(status) : C.badge("unknown", "Not recorded"));
    text("[data-today-time]", row && row.come_in ? C.clock(row.come_in) : "--");

    let note = "No check-in recorded today";
    if (row && row.get_out) note = `Left at ${C.clock(row.get_out)}`;
    else if (row && row.come_in) note = "Not checked out yet";
    text("[data-today-note]", note);
  }

  function renderSummary(summary) {
    const counts = (summary && summary.counts) || {};
    const rows = [["present", "Present"], ["late", "Late"], ["absent", "Absent"]].map(([key, name]) => ({
      key, name, count: Math.max(0, Number(counts[key]) || 0)
    }));
    const total = Math.max(0, Number(summary && summary.working_days) || 0)
      || rows.reduce((sum, row) => sum + row.count, 0);

    const bar = q("[data-attendance-bar]");
    const legend = q("[data-attendance-legend]");
    bar.replaceChildren();
    legend.replaceChildren();

    const colors = {
        present: "var(--present)",
        late: "var(--emp-late-chart)",
        absent: "var(--absent)",
    };
    let from = 0;
    const stops = rows
        .filter((row) => row.count)
        .map((row) => {
            const to = from + (row.count / total) * 100;
            const stop = `${colors[row.key]} ${from}% ${to}%`;
            from = to;
            return stop;
        });
    bar.style.background = stops.length
        ? `conic-gradient(${stops.join(", ")}, var(--border) ${from}% 100%)`
        : "var(--border)";
    bar.dataset.center = total
        ? `${Math.round((rows[0].count / total) * 100)}%`
        : "–";

    rows.forEach((row) => {
      const percent = total ? (row.count / total) * 100 : 0;

      const segment = ui.element("span", { className: `emp-bar-${row.key}`, title: `${row.name}: ${plural(row.count, "day")}` });
      segment.style.width = `${percent}%`;
      bar.append(segment);

      const line = ui.element("div", { className: "emp-legend-row" });
      const name = ui.element("span", { className: "emp-legend-name" });
      name.append(ui.element("i", { className: `emp-dot emp-bar-${row.key}` }), row.name);
      line.append(name, ui.element("strong", {}, `${plural(row.count, "day")}, ${Math.round(percent)}%`));
      legend.append(line);
    });

    text("[data-working-days]", plural(total, "day"));
  }

  function renderLeaveBalance(balance) {
    const list = q("[data-leave-balance]");
    list.replaceChildren();
    let allowance = 0;
    let reserved = 0;

    [["medical", "Medical"], ["normal", "Normal"]].forEach(([key, name]) => {
      const total = Number(balance[`${key}_allowance`]) || 0;
      const spent = Number(balance[`${key}_used`]) || 0;
      const pending = Number(balance[`${key}_pending`]) || 0;
      allowance += total;
      reserved += spent + pending;

      const item = ui.element("div", { className: "emp-leave-item" });
      const top = ui.element("div", { className: "emp-row" });
      top.append(
        ui.element("strong", {}, name),
        ui.element("span", { className: "emp-muted" }, `${round(spent)} used, ${round(pending)} pending, ${round(Math.max(0, total - spent - pending))} left of ${round(total)}`)
      );
      item.append(top, C.progress(total ? ((spent + pending) / total) * 100 : 0, `${name} leave reserved`));
      list.append(item);
    });

    text("[data-leave-left]", round(Math.max(0, allowance - reserved)));
    text("[data-leave-total]", `${round(allowance)} days (${round(reserved)} used or pending)`);
  }

  function renderRequests(rows) {
    const box = q("[data-request-list]");
    if (!rows.length) {
      C.message(box, "You have not requested any leave yet.", false);
      return;
    }
    const list = ui.element("div", { className: "emp-list" });
    rows.forEach((row) => {
      const item = ui.element("div", { className: "emp-request" });
      const info = ui.element("div", {});
      info.append(
        ui.element("strong", {}, `${C.label(row.leave_type)} leave, ${C.label(row.leave_kind).toLowerCase()}`),
        ui.element("p", { className: "emp-muted" }, C.dateRange(row))
      );
      item.append(info, C.badge(row.status));
      list.append(item);
    });
    box.replaceChildren(list);
  }

  async function loadSummary() {
    errorBox.hidden = true;
    try {
      const data = await api.get(`/employee/dashboard${api.queryString({ period: periodSelect.value })}`);
      const openStrikes = Number(data.open_strikes) || 0;
      const openWarnings = Number(data.open_warnings) || 0;

      renderToday(data.attendance && data.attendance.today);
      renderSummary(data.attendance && data.attendance.summary);
      renderLeaveBalance(data.leave_balance || {});
      renderRequests(data.recent_leave_requests || []);

      text("[data-open-strikes]", openStrikes);
      text("[data-open-warnings]", `${plural(openWarnings, "open warning")} not yet turned into a strike`);
    } catch (error) {
      showProblem(ui.explainError(error));
    }
  }

  async function loadAppraisals() {
    const box = q("[data-appraisal-summary]");
    try {
      const page = ui.normalizePage(await api.get("/appraisals/my"));
      const rows = page.data || [];
      if (!rows.length) {
        C.message(box, "No published appraisals are available yet.", false);
        return;
      }
      const list = ui.element("div", { className: "emp-list" });
      rows.slice(0, 3).forEach((review) => {
        const item = ui.element("div", { className: "emp-request" });
        const details = ui.element("div", {});
        details.append(
          ui.element("strong", {}, `${ui.formatDate(review.period_start)} – ${ui.formatDate(review.period_end)}`),
          ui.element("p", { className: "emp-muted" }, `Rating: ${review.rating}/5`)
        );
        item.append(details);
        list.append(item);
      });
      box.replaceChildren(list);
    } catch (error) {
      C.retry(box, error, loadAppraisals);
    }
  }

  // The employee's own record already includes the salary.
  async function loadSalary(id) {
    try {
      const result = await api.get(`/user/users/${encodeURIComponent(id)}`);
      const user = (result && (result.user || result)) || {};
      text("[data-salary]", C.money(user.salary) || "Not set");
    } catch (error) {
      text("[data-salary]", "Not available");
    }
  }

  async function start() {
    const who = await C.identity();
    if (who.error) {
      showProblem(who.message);
      return;
    }

    const name = who.person && who.person.name;
    text("[data-greeting]", name ? `Welcome back, ${name}` : "Welcome back");
    text("[data-date]", new Intl.DateTimeFormat("en", { weekday: "long", year: "numeric", month: "long", day: "numeric" }).format(new Date()));

    if (who.person && who.person.id) loadSalary(who.person.id);
    loadSummary();
    loadAppraisals();
  }

  periodSelect.addEventListener("change", loadSummary);
  start();
})();
