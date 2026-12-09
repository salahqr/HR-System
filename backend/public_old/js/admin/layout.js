(function () {
  "use strict";
  const api = window.TerviqApi;
  const ui = window.TerviqUI;
  const body = document.body;
  const identityWarning = document.querySelector("[data-identity-warning]");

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

  function routeToFirstLoginReset(user) {
    const resetUrl = body.dataset.firstLoginUrl;
    if (!resetUrl) throw new Error("The first-login password page is not configured.");
    window.sessionStorage.setItem("terviq-forced-password-reset", "1");
    window.sessionStorage.setItem("terviq-password-reset-email", user.email || "");
    window.location.assign(`${resetUrl}?first_login=1`);
  }

  async function verifyIdentity() {
    try {
      const identity = getUser(await api.get("/auth/nme"));
      if (!identity || !identity.id || !identity.role) throw new Error("The identity endpoint did not return a user ID and role.");
      window.TerviqSession = { user: identity };
      if (identity.must_change_password) {
        routeToFirstLoginReset(identity);
        return false;
      }
      const user = identity;
      window.TerviqSession = { user };
      const name = document.querySelector("[data-user-name]");
      const role = document.querySelector("[data-user-role]");
      const avatar = document.querySelector("[data-user-initials]");
      if (name) name.textContent = user.name || "Account";
      if (role) role.textContent = user.is_supervisor ? "HR supervisor" : String(user.role).replaceAll("_", " ");
      if (avatar) avatar.textContent = ui.initials(user.name);
      const normalizedRole = workspaceRole(user.role);
      const currentPath = window.location.pathname.replace(/\/+$/, "");
      const modePicker = document.querySelector("[data-admin-mode-picker]");
      if (modePicker) {
        const isHr = normalizedRole === "hr";
        modePicker.hidden = !isHr;
        const modeSelect = modePicker.querySelector("[data-admin-mode-select]");
        if (modeSelect && isHr) {
          modeSelect.value = "/hr/dashboard";
          if (modeSelect.dataset.bound !== "true") {
            modeSelect.dataset.bound = "true";
            modeSelect.addEventListener("change", () => {
              if (modeSelect.value) window.location.assign(modeSelect.value);
            });
          }
        }
      }
      const isProjectsPage = currentPath.startsWith("/admin/projects");
      const isEmployee = normalizedRole === "employee";
      if (!["admin", "hr"].includes(normalizedRole) && !(isEmployee && isProjectsPage)) {
        const destination = destinationFor(user);
        window.location.assign(destination || body.dataset.loginUrl);
        return false;
      }
      if (normalizedRole === "hr" && currentPath.startsWith("/admin/dashboard")) {
        window.location.assign(body.dataset.hrDashboardUrl);
        return false;
      }
      const dashboardLink = document.querySelector("[data-dashboard-nav]");
      const workspaceHome = document.querySelector("[data-workspace-home]");
      const dashboardLabel = document.querySelector("[data-nav-dashboard-label]");
      if (normalizedRole === "hr") {
        if (dashboardLink) dashboardLink.href = body.dataset.hrDashboardUrl;
        if (workspaceHome) workspaceHome.href = body.dataset.hrDashboardUrl;
        if (dashboardLabel) dashboardLabel.textContent = "HR dashboard";
      } else if (isEmployee) {
        if (dashboardLink) dashboardLink.href = body.dataset.employeeDashboardUrl;
        if (workspaceHome) workspaceHome.href = body.dataset.employeeDashboardUrl;
        if (dashboardLabel) dashboardLabel.textContent = "Employee";
      }
      if (isEmployee) {
        document.querySelectorAll("[data-admin-nav]").forEach((link) => {
          const isDashboard = link.hasAttribute("data-dashboard-nav");
          const isProjects = link.hasAttribute("data-project-nav");
          link.hidden = !isDashboard && !isProjects;
        });
        const projectsLink = document.querySelector("[data-project-nav]");
        if (projectsLink) projectsLink.classList.remove("admin-nav-unavailable");
        const search = document.querySelector("[data-person-search]");
        if (search) search.hidden = true;
      }
      document.querySelectorAll("[data-admin-nav]").forEach((link) => {
        const target = new URL(link.href, window.location.href);
        const targetPath = target.pathname.replace(/\/+$/, "") || "/";
        const isProjectSection = link.hasAttribute("data-project-nav") && currentPath.startsWith("/admin/projects");
        const active = currentPath === targetPath || isProjectSection;
        link.classList.toggle("active", active);
        if (active) link.setAttribute("aria-current", "page");
        else link.removeAttribute("aria-current");
      });
      if (dashboardLink && normalizedRole === "hr") {
        const current = window.location.pathname.replace(/\/+$/, "");
        if (current !== new URL(body.dataset.hrDashboardUrl, window.location.href).pathname.replace(/\/+$/, "")) {
          dashboardLink.classList.remove("active");
          dashboardLink.removeAttribute("aria-current");
        }
      }
      return true;
    } catch (error) {
      if (error.status === 401) return false;
      if (identityWarning) {
        identityWarning.hidden = false;
        identityWarning.textContent = `Account details could not be loaded from GET /api/auth/nme. ${ui.explainError(error)}`;
      }
      return false;
    }
  }

  window.TerviqSessionReady = verifyIdentity();

  const personSearch = document.querySelector("[data-person-search]");
  if (personSearch) {
    const input = personSearch.querySelector("input");
    const results = personSearch.querySelector("[role='listbox']");
    const status = personSearch.querySelector("[data-person-search-status]");
    const profileTemplate = personSearch.dataset.profileRouteTemplate || "";
    let debounce = 0;
    let matches = [];
    let activeIndex = -1;
    let requestNumber = 0;
    window.TerviqSessionReady.then((hasWorkspaceAccess) => {
      const role = String((window.TerviqSession && window.TerviqSession.user.role) || "").toLowerCase();
      if (!hasWorkspaceAccess || !["admin", "hr"].includes(role)) {
        personSearch.hidden = true;
        closeResults();
      }
    });

    function closeResults() {
      results.hidden = true;
      input.setAttribute("aria-expanded", "false");
      input.removeAttribute("aria-activedescendant");
      activeIndex = -1;
    }
    function showMessage(message) {
      results.replaceChildren(ui.element("div", { className: "person-search-message", role: "option", "aria-disabled": "true" }, message));
      results.hidden = false;
      input.setAttribute("aria-expanded", "true");
      input.removeAttribute("aria-activedescendant");
      activeIndex = -1;
      status.textContent = message;
    }
    function setActive(index) {
      const links = Array.from(results.querySelectorAll(".person-search-result"));
      activeIndex = links.length ? (index + links.length) % links.length : -1;
      links.forEach((link, i) => {
        link.setAttribute("aria-selected", String(i === activeIndex));
        if (i === activeIndex) input.setAttribute("aria-activedescendant", link.id);
      });
      if (activeIndex < 0) input.removeAttribute("aria-activedescendant");
    }
    function render(matchesFound) {
      matches = matchesFound;
      results.replaceChildren();
      if (!matches.length) {
        showMessage("No active employees found.");
        return;
      }
      matches.forEach((person, index) => {
        const href = profileTemplate.replace("__TERVIQ_USER_ID__", encodeURIComponent(person.id));
        const link = ui.element("a", { href, id: `person-search-result-${index}`, className: "person-search-result", role: "option", "aria-selected": "false" });
        const avatar = ui.element("span", { className: "person-search-avatar", "aria-hidden": "true" }, ui.initials(person.name));
        const details = ui.element("span");
        details.append(
          ui.element("strong", {}, person.name || "Unnamed employee"),
          ui.element("small", {}, [person.job_title, person.department_name].filter(Boolean).join(" · ") || String(person.role || "Active account").replaceAll("_", " "))
        );
        link.append(avatar, details);
        results.append(link);
      });
      results.hidden = false;
      input.setAttribute("aria-expanded", "true");
      status.textContent = `${matches.length} active ${matches.length === 1 ? "employee account" : "employee accounts"} found. Use the arrow keys to navigate.`;
      activeIndex = -1;
    }
    async function searchPeople(query) {
      const currentRequest = ++requestNumber;
      if (query.length < 2) {
        closeResults();
        status.textContent = query ? "Type at least two characters to search." : "";
        return;
      }
      showMessage("Searching active employees…");
      try {
        const hasWorkspaceAccess = await window.TerviqSessionReady;
        const role = String((window.TerviqSession && window.TerviqSession.user.role) || "").toLowerCase();
        if (!hasWorkspaceAccess || !["admin", "hr"].includes(role)) {
          closeResults();
          return;
        }
        const response = await api.get(`/user/users${api.queryString({ name: query, status: "active", per_page: 6 })}`);
        if (currentRequest !== requestNumber) return;
        const page = ui.normalizePage(response);
        const activePeople = (page.data || []).filter((person) => !person.archived_at);
        render(activePeople);
      } catch (error) {
        if (currentRequest !== requestNumber) return;
        showMessage(`Employee search is unavailable. ${ui.explainError(error)}`);
      }
    }
    input.addEventListener("input", () => {
      window.clearTimeout(debounce);
      requestNumber++;
      const query = input.value.trim();
      if (query.length < 2) {
        requestNumber++;
        closeResults();
        status.textContent = query ? "Type at least two characters to search." : "";
        return;
      }
      debounce = window.setTimeout(() => searchPeople(query), 220);
    });
    input.addEventListener("keydown", (event) => {
      if (event.key === "ArrowDown" && !results.hidden) {
        event.preventDefault();
        setActive(activeIndex + 1);
      } else if (event.key === "ArrowUp" && !results.hidden) {
        event.preventDefault();
        setActive(activeIndex < 0 ? matches.length - 1 : activeIndex - 1);
      } else if (event.key === "Enter" && !results.hidden && activeIndex >= 0 && matches[activeIndex]) {
        event.preventDefault();
        results.querySelectorAll(".person-search-result")[activeIndex]?.click();
      } else if (event.key === "Escape") {
        closeResults();
      }
    });
    document.addEventListener("keydown", (event) => {
      const target = event.target;
      const isTyping = target instanceof HTMLElement && (target.isContentEditable || ["INPUT", "TEXTAREA", "SELECT"].includes(target.tagName));
      if (event.key === "/" && !isTyping && !event.altKey && !event.ctrlKey && !event.metaKey) {
        event.preventDefault();
        input.focus();
      }
    });
    document.addEventListener("pointerdown", (event) => {
      if (!personSearch.contains(event.target)) closeResults();
    });
  }

  const logoutButtons = document.querySelectorAll("[data-logout]");
  logoutButtons.forEach((button) => button.addEventListener("click", async () => {
    window.TerviqUI.setBusy(button, true, "Signing out…");
    try {
      await window.TerviqApi.request("/auth/logout", { method: "POST" });
      window.location.assign(document.body.dataset.loginUrl);
    } catch (error) {
      window.TerviqUI.notify(window.TerviqUI.explainError(error), true);
      window.TerviqUI.setBusy(button, false);
    }
  }));
})();
