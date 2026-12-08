(function () {
  "use strict";

  const root = document.querySelector("[data-emp-profile]");
  if (!root) return;

  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const C = window.EmpCommon;
  const q = (selector) => root.querySelector(selector);

  const nameEl = q("[data-name]");
  const metaEl = q("[data-meta]");
  const initialsEl = q("[data-initials]");
  const editProfileButton = q("[data-edit-profile]");
  const detailsBox = q("[data-details]");
  const departmentBox = q("[data-department]");

  const leaveBox = q("[data-leave-list]");
  const leavePager = q("[data-leave-pager]");
  const leaveFilter = q("[data-leave-filter]");
  const leaveDialog = q("[data-leave-dialog]");
  const leaveForm = q("[data-leave-form]");
  const leaveError = q("[data-leave-error]");
  const leaveSubmit = q("[data-leave-submit]");
  const kindSelect = q("[data-leave-kind]");
  const fullDayFields = q("[data-full-day-fields]");
  const earlyFields = q("[data-early-fields]");

  const cancelDialog = q("[data-cancel-dialog]");
  const cancelForm = q("[data-cancel-form]");
  const cancelError = q("[data-cancel-error]");
  const cancelSubmit = q("[data-cancel-submit]");

  const accountDialog = q("[data-account-dialog]");
  const accountForm = q("[data-account-form]");
  const accountError = q("[data-account-error]");
  const accountSave = q("[data-account-save]");

  const records = {
    warnings: { path: "/warnings/my", box: q("[data-warnings]"), pager: q("[data-warning-pager]"), page: 1, noun: "warnings" },
    strikes: { path: "/strikes/my", box: q("[data-strikes]"), pager: q("[data-strike-pager]"), page: 1, noun: "strikes" }
  };

  let identity = null;
  let profile = null;
  let leavePage = 1;
  let leaveToCancel = null;
  let savingProfile = false;
  const loaded = {};

  function openDialog(dialog) {
    if (typeof dialog.showModal === "function") dialog.showModal();
    else dialog.setAttribute("open", "open");
  }

  function closeDialog(dialog) {
    if (typeof dialog.close === "function") dialog.close();
    else dialog.removeAttribute("open");
  }

  function showFormError(box, message) {
    box.textContent = message;
    box.hidden = false;
    box.focus();
  }

  function clearFormError(box) {
    box.textContent = "";
    box.hidden = true;
  }

  /* ---------- Info tab ---------- */

  async function loadProfile() {
    C.loading(detailsBox, "Loading your details…");
    nameEl.textContent = identity.name || "Your profile";
    metaEl.textContent = identity.email || "";
    initialsEl.textContent = ui.initials(identity.name) || "ME";
    try {
      const result = await api.get(`/user/users/${encodeURIComponent(identity.id)}`);
      profile = (result && (result.user || result)) || identity;

      nameEl.textContent = profile.name || identity.name || "Your profile";
      initialsEl.textContent = ui.initials(profile.name || identity.name) || "ME";
      metaEl.textContent = [profile.email, profile.job_title].filter(Boolean).join(", ");

      const grid = ui.element("div", { className: "emp-details" });
      grid.append(
        C.detail("Name", profile.name),
        C.detail("Email", profile.email),
        C.detail("Job title", profile.job_title),
        C.detail("Hire date", profile.hire_date ? ui.formatDate(profile.hire_date) : ""),
        C.detail("Salary", C.money(profile.salary)),
        C.detail("Phone", profile.phone),
        C.detail("Address", profile.address)
      );
      detailsBox.replaceChildren(grid);
      editProfileButton.disabled = false;
    } catch (error) {
      C.retry(detailsBox, error, loadProfile);
    }
  }

  async function loadDepartment() {
    C.loading(departmentBox, "Loading your department…");
    try {
      const dept = await api.get("/departments/my");
      const hasGrace = dept && dept.grace_period_minutes !== undefined && dept.grace_period_minutes !== null;
      const grid = ui.element("div", { className: "emp-details" });
      grid.append(
        C.detail("Department", dept && dept.name),
        C.detail("Department head", dept && dept.head_name),
        C.detail("Work starts", dept && dept.work_start_time ? C.clock(dept.work_start_time) : ""),
        C.detail("Grace period", hasGrace ? `${dept.grace_period_minutes} minutes` : "")
      );
      departmentBox.replaceChildren(grid);
    } catch (error) {
      if (error.status === 404) C.message(departmentBox, "You are not in a department yet. Ask HR to assign you to one.", false);
      else C.retry(departmentBox, error, loadDepartment);
    }
  }

  function openAccountEditor() {
    if (!profile || savingProfile) return;
    clearFormError(accountError);
    accountForm.elements.phone.value = profile.phone || "";
    accountForm.elements.address.value = profile.address || "";
    openDialog(accountDialog);
    accountForm.elements.phone.focus();
  }

  async function saveAccount(event) {
    event.preventDefault();
    if (!profile || savingProfile || !accountForm.reportValidity()) return;

    const payload = {
      phone: accountForm.elements.phone.value.trim() || null,
      address: accountForm.elements.address.value.trim() || null
    };
    savingProfile = true;
    clearFormError(accountError);
    accountSave.disabled = true;
    accountSave.textContent = "Saving…";
    try {
      await api.put(`/user/users/${encodeURIComponent(profile.id)}`, payload);
      closeDialog(accountDialog);
      ui.notify("Contact details saved.");
      await loadProfile();
    } catch (error) {
      showFormError(accountError, ui.explainError(error));
    } finally {
      savingProfile = false;
      accountSave.disabled = false;
      accountSave.textContent = "Save details";
    }
  }

  /* ---------- Leave tab ---------- */

  function leaveCard(row) {
    const card = ui.element("article", { className: "emp-leave-card" });
    const top = ui.element("div", { className: "emp-row" });
    const heading = ui.element("div", {});
    heading.append(
      ui.element("strong", {}, `${C.label(row.leave_type)} leave, ${C.label(row.leave_kind).toLowerCase()}`),
      ui.element("p", { className: "emp-muted" }, C.dateRange(row))
    );
    top.append(heading, C.badge(row.status));
    card.append(top);

    const early = row.leave_kind === "early";
    const amount = row.amount === undefined || row.amount === null ? "" : `${row.amount} day${Number(row.amount) === 1 ? "" : "s"}`;
    const facts = ui.element("div", { className: "emp-facts" });
    facts.append(
      ui.element("span", {}, early ? `Leaves early${row.leave_time ? ` at ${C.clock(row.leave_time)}` : ""}` : amount || "Length not set"),
      ui.element("span", {}, `Sent ${ui.formatDate(row.created_at)}`)
    );
    card.append(facts);

    if (row.note) card.append(ui.element("p", { className: "emp-note" }, row.note));
    if (row.decision_comment) card.append(ui.element("p", { className: "emp-note emp-note-review" }, `Reviewer comment: ${row.decision_comment}`));

    const upcoming = String(row.start_date || "").slice(0, 10) > C.today();
    if (row.status === "pending" || (row.status === "approved" && upcoming)) {
      const actions = ui.element("div", { className: "emp-actions" });
      if (row.status === "pending") {
        const edit = ui.element("button", { type: "button", className: "button button-secondary" }, "Edit request");
        edit.addEventListener("click", () => openLeaveForm(row));
        actions.append(edit);
      }
      const cancel = ui.element("button", { type: "button", className: "button button-quiet" }, "Cancel request");
      cancel.addEventListener("click", () => openCancelConfirm(row));
      actions.append(cancel);
      card.append(actions);
    }
    return card;
  }

  async function loadLeave() {
    C.loading(leaveBox, "Loading your leave requests…");
    leavePager.replaceChildren();
    try {
      const page = ui.normalizePage(await api.get(`/leave-requests/users/${encodeURIComponent(identity.id)}/leave-requests${api.queryString({ status: leaveFilter.value, page: leavePage })}`));
      const rows = page.data || [];
      if (!rows.length) {
        const filter = leaveFilter.value ? `${C.label(leaveFilter.value).toLowerCase()} ` : "";
        C.message(leaveBox, leaveFilter.value ? `You have no ${filter}requests.` : "You have not requested any leave yet. Use Request leave to send your first one.", false);
      } else {
        const list = ui.element("div", { className: "emp-list" });
        rows.forEach((row) => list.append(leaveCard(row)));
        leaveBox.replaceChildren(list);
      }
      ui.pagination(leavePager, page, leavePage, (next) => { leavePage = next; loadLeave(); });
    } catch (error) {
      C.retry(leaveBox, error, loadLeave);
    }
  }

  function toggleLeaveKind() {
    const early = kindSelect.value === "early";
    fullDayFields.hidden = early;
    earlyFields.hidden = !early;
    leaveForm.elements.end_date.required = !early;
    leaveForm.elements.leave_time.required = early;
    if (early) leaveForm.elements.end_date.value = "";
    else leaveForm.elements.leave_time.value = "";
  }

  function openLeaveForm(row) {
    leaveForm.reset();
    clearFormError(leaveError);
    leaveForm.elements.request_id.value = row ? row.id : "";
    if (row) {
      leaveForm.elements.leave_type.value = row.leave_type || "normal";
      leaveForm.elements.leave_kind.value = row.leave_kind || "full_day";
      leaveForm.elements.start_date.value = String(row.start_date || "").slice(0, 10);
      leaveForm.elements.end_date.value = row.leave_kind === "full_day" ? String(row.end_date || "").slice(0, 10) : "";
      leaveForm.elements.leave_time.value = row.leave_time ? C.clock(row.leave_time) : "";
      leaveForm.elements.note.value = row.note || "";
    }
    q("[data-leave-title]").textContent = row ? "Edit leave request" : "Request leave";
    leaveSubmit.textContent = row ? "Save changes" : "Send request";
    toggleLeaveKind();
    openDialog(leaveDialog);
    leaveForm.elements.leave_type.focus();
  }

  async function submitLeave(event) {
    event.preventDefault();
    clearFormError(leaveError);

    const data = new FormData(leaveForm);
    const kind = String(data.get("leave_kind"));
    const id = String(data.get("request_id") || "");
    const payload = {
      leave_type: data.get("leave_type"),
      leave_kind: kind,
      start_date: data.get("start_date"),
      ...(kind === "full_day" ? { end_date: data.get("end_date") } : { leave_time: data.get("leave_time") }),
      note: String(data.get("note") || "").trim() || null
    };

    leaveSubmit.disabled = true;
    leaveSubmit.textContent = id ? "Saving…" : "Sending…";
    try {
      if (id) await api.put(`/leave-requests/${encodeURIComponent(id)}`, payload);
      else await api.post("/leave-requests", payload);
      closeDialog(leaveDialog);
      ui.notify(id ? "Leave request saved." : "Leave request sent.");
      leavePage = 1;
      loaded.leave = true;
      await loadLeave();
    } catch (error) {
      showFormError(leaveError, ui.explainError(error));
    } finally {
      leaveSubmit.disabled = false;
      leaveSubmit.textContent = id ? "Save changes" : "Send request";
    }
  }

  function openCancelConfirm(row) {
    leaveToCancel = row;
    clearFormError(cancelError);
    q("[data-cancel-summary]").textContent =
      `${C.label(row.leave_type)} leave starting ${ui.formatDate(row.start_date)}. This can’t be undone.`;
    openDialog(cancelDialog);
  }

  async function cancelLeave(event) {
    event.preventDefault();
    if (!leaveToCancel) return;
    cancelSubmit.disabled = true;
    cancelSubmit.textContent = "Cancelling…";
    clearFormError(cancelError);
    try {
      await api.put(`/leave-requests/${encodeURIComponent(leaveToCancel.id)}/cancel`, {});
      closeDialog(cancelDialog);
      ui.notify("Leave request cancelled.");
      await loadLeave();
    } catch (error) {
      showFormError(cancelError, ui.explainError(error));
    } finally {
      cancelSubmit.disabled = false;
      cancelSubmit.textContent = "Cancel request";
    }
  }

  /* ---------- Warnings and strikes tab ---------- */

  async function loadRecords(set) {
    C.loading(set.box, "Loading records…");
    set.pager.replaceChildren();
    try {
      const page = ui.normalizePage(await api.get(`${set.path}${api.queryString({ page: set.page })}`));
      const rows = page.data || [];
      if (!rows.length) {
        C.message(set.box, `You have no ${set.noun} on record.`, false);
      } else {
        const list = ui.element("div", { className: "emp-list" });
        rows.forEach((row) => {
          const item = ui.element("article", { className: "emp-record" });
          const top = ui.element("div", { className: "emp-row" });
          top.append(
            ui.element("strong", {}, row.reason || `${C.label(set.noun.slice(0, -1))} record`),
            C.badge(row.revoked_at ? "revoked" : row.strike_id ? "used" : "active")
          );
          item.append(top, ui.element("small", { className: "emp-muted" }, ui.formatDate(row.created_at)));
          list.append(item);
        });
        set.box.replaceChildren(list);
      }
      ui.pagination(set.pager, page, set.page, (next) => { set.page = next; loadRecords(set); });
    } catch (error) {
      C.retry(set.box, error, () => loadRecords(set));
    }
  }

  /* ---------- Start ---------- */

  function onTab(key) {
    if (loaded[key]) return;
    loaded[key] = true;
    if (key === "leave") loadLeave();
    if (key === "records") {
      loadRecords(records.warnings);
      loadRecords(records.strikes);
    }
  }

  async function start() {
    const who = await C.identity();
    if (who.error) {
      [detailsBox, departmentBox, leaveBox, records.warnings.box, records.strikes.box].forEach((box) => C.message(box, who.message, true));
      nameEl.textContent = "Profile not available";
      metaEl.textContent = who.message;
      editProfileButton.hidden = true;
      q("[data-leave-create]").hidden = true;
      return;
    }

    identity = who.person || {};
    C.access().then((level) => C.roleChips(q("[data-role-chips]"), level));
    loadProfile();
    loadDepartment();

    // The dashboard links here with ?request=1 to open the leave form straight away.
    const wantsRequest = new URLSearchParams(location.search).get("request") === "1";
    if (wantsRequest) {
      const nextUrl = new URL(window.location.href);
      nextUrl.searchParams.delete("request");
      nextUrl.hash = "leave";
      history.replaceState(null, "", `${nextUrl.pathname}${nextUrl.search}${nextUrl.hash}`);
    }
    C.tabs(root, "info", onTab);
    if (wantsRequest) openLeaveForm(null);
  }

  q("[data-leave-create]").addEventListener("click", () => openLeaveForm(null));
  root.querySelectorAll("[data-leave-close]").forEach((button) => button.addEventListener("click", () => closeDialog(leaveDialog)));
  root.querySelectorAll("[data-cancel-close]").forEach((button) => button.addEventListener("click", () => closeDialog(cancelDialog)));
  root.querySelectorAll("[data-account-close]").forEach((button) => button.addEventListener("click", () => closeDialog(accountDialog)));
  leaveForm.addEventListener("submit", submitLeave);
  cancelForm.addEventListener("submit", cancelLeave);
  accountForm.addEventListener("submit", saveAccount);
  editProfileButton.addEventListener("click", openAccountEditor);
  kindSelect.addEventListener("change", toggleLeaveKind);
  leaveFilter.addEventListener("change", () => { leavePage = 1; loadLeave(); });
  leaveForm.elements.start_date.min = C.today();
  leaveForm.elements.end_date.min = C.today();
  start();
})();