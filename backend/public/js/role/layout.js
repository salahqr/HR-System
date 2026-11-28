(function () {
  "use strict";
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const body = document.body;

  function getUser(response) {
    return response && (response.user || (response.data && (response.data.user || response.data)) || response);
  }

  function workspaceRole(value) {
    const role = String(value || "").trim().toLowerCase().replace(/[\s-]+/g, "_");
    if (role === "admin") return "admin";
    if (["hr", "supervisor_hr", "hr_supervisor"].includes(role)) return "hr";
    if (["employee", "department_head"].includes(role)) return "employee";
    return "";
  }

  function destinationFor(user) {
    const role = workspaceRole(user && user.role);
    if (role === "admin") return body.dataset.adminDashboardUrl;
    if (role === "hr") return body.dataset.hrDashboardUrl;
    if (role === "employee") return body.dataset.employeeDashboardUrl;
    return body.dataset.loginUrl;
  }

  async function verifyRole() {
    try {
      const identity = getUser(await api.get("/auth/nme"));
      if (!identity || !identity.id || !identity.role) throw new Error("The identity endpoint did not return a user ID and role.");
      window.TerviqSession = { user: identity };
      if (identity.must_change_password) {
        const resetUrl = body.dataset.firstLoginUrl;
        if (!resetUrl) throw new Error("The first-login password page is not configured.");
        window.sessionStorage.setItem("terviq-forced-password-reset", "1");
        window.sessionStorage.setItem("terviq-password-reset-email", identity.email || "");
        window.location.assign(`${resetUrl}?first_login=1`);
        return false;
      }
      const user = identity;
      const name = document.querySelector("[data-role-user-name]");
      if (name) name.textContent = user.name || "";
      const role = String(user.role).trim().toLowerCase().replace(/[\s-]+/g, "_");
      const actual = workspaceRole(role);
      const isHr = actual === "hr";
      const isHead = !!user.is_head_of_department || role === "department_head";
      if (actual !== body.dataset.expectedRole) {
        window.location.assign(destinationFor(user) || body.dataset.loginUrl);
        return false;
      }
      const home = document.querySelector("[data-role-home]");
      if (home) home.href = destinationFor(user) || body.dataset.loginUrl;
      document.querySelectorAll("[data-role-nav-for]").forEach((group) => {
        group.hidden = group.dataset.roleNavFor !== actual;
      });
      const chip = document.querySelector(".role-chip");
      if (chip) chip.textContent = isHr ? (user.is_supervisor ? "HR supervisor" : "HR workspace") : (isHead ? "Department head" : "Employee workspace");
      const updateNavLocation = () => document.querySelectorAll(".role-nav-group:not([hidden]) a").forEach((link) => {
        const href = link.getAttribute("href") || "";
        const active = href.startsWith("#") && href.slice(1) === window.location.hash.slice(1);
        if (active) link.setAttribute("aria-current", "location");
        else link.removeAttribute("aria-current");
      });
      updateNavLocation();
      window.addEventListener("hashchange", updateNavLocation);
      return true;
    } catch (error) {
      if (error.status === 401) return false;
      const main = document.querySelector(".role-main");
      if (main) {
        const notice = ui.element("div", { className: "notice notice-error", role: "alert" }, `Account details could not be loaded from GET /api/auth/nme. ${ui.explainError(error)}`);
        main.prepend(notice);
      }
      return false;
    }
  }

  window.TerviqSessionReady = verifyRole();

  const logout = document.querySelector("[data-logout]");
  if (!logout) return;
  logout.addEventListener("click", async () => {
    window.TerviqUI.setBusy(logout, true, "Signing out…");
    try {
      await window.TerviqApi.request("/auth/logout", { method: "POST" });
      window.location.assign(document.body.dataset.loginUrl);
    } catch (error) {
      window.TerviqUI.notify(window.TerviqUI.explainError(error), true);
      window.TerviqUI.setBusy(logout, false);
    }
  });
})();
