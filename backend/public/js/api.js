(function () {
  "use strict";

  const base = "/api";
  const authPaths = ["/auth/login", "/auth/forgot-password", "/auth/reset-password"];

  function pageRoute(key) {
    const body = window.document && window.document.body;
    const target = body && body.dataset && body.dataset[key];
    if (!target) throw new Error(`The page is missing Laravel route data: ${key}.`);
    return target;
  }

  async function decode(response) {
    if (response.status === 204) return null;
    const raw = await response.text();
    if (!raw) return null;
    try { return JSON.parse(raw); } catch (_) { return { message: raw }; }
  }

  async function perform(path, options, mayRefresh) {
    const method = (options.method || "GET").toUpperCase();
    const headers = Object.assign({ Accept: "application/json" }, options.headers || {});
    const init = { method, credentials: "same-origin", headers };
    if (options.body !== undefined) {
      if (typeof FormData !== "undefined" && options.body instanceof FormData) {
        init.body = options.body;
      } else {
        headers["Content-Type"] = "application/json";
        init.body = JSON.stringify(options.body);
      }
    }
    const response = await fetch(base + path, init);

    if (response.status === 401 && mayRefresh && !authPaths.some((item) => path.startsWith(item)) && path !== "/auth/refresh") {
      const refreshed = await fetch(base + "/auth/refresh", {
        method: "POST",
        credentials: "same-origin",
        headers: { Accept: "application/json" }
      });
      if (refreshed.ok) return perform(path, options, false);
      const loginUrl = pageRoute("loginUrl");
      const currentPath = window.location.pathname.replace(/\/+$/, "") || "/";
      const loginPath = new URL(loginUrl, window.location.href).pathname.replace(/\/+$/, "") || "/";
      if (currentPath !== loginPath) window.location.assign(loginUrl);
    }

    const data = await decode(response);
    if (!response.ok) {
      const error = new Error((data && (data.message || data.error)) || `Request failed (${response.status}).`);
      error.status = response.status;
      error.data = data;
      throw error;
    }
    return data;
  }

  function queryString(values) {
    const params = new URLSearchParams();
    Object.keys(values || {}).forEach((key) => {
      const value = values[key];
      if (value !== undefined && value !== null && String(value).trim() !== "") params.set(key, value);
    });
    const text = params.toString();
    return text ? `?${text}` : "";
  }

  window.TerviqApi = {
    request: (path, options) => perform(path, options || {}, true),
    get: (path) => perform(path, {}, true),
    post: (path, body) => perform(path, { method: "POST", body }, true),
    put: (path, body) => perform(path, { method: "PUT", body }, true),
    patch: (path, body) => perform(path, { method: "PATCH", body }, true),
    queryString
  };
})();
