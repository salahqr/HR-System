(function () {
  "use strict";
  const form = document.querySelector("[data-reset-form]");
  if (!form) return;
  const feedback = document.querySelector("[data-feedback]");
  const segments = window.location.pathname.split("/").filter(Boolean);
  const query = new URLSearchParams(window.location.search);
  const routeCode = query.get("code") || segments[segments.length - 1] || "";
  const routeEmail = query.get("email") || "";
  const codeInput = form.elements.code;
  const emailInput = form.elements.email;
  const isFirstLogin = new URLSearchParams(window.location.search).get("first_login") === "1" ||
    window.sessionStorage.getItem("terviq-forced-password-reset") === "1";
  const savedEmail = window.sessionStorage.getItem("terviq-password-reset-email");
  if (/^[A-Z0-9]{6}$/i.test(routeCode)) codeInput.value = routeCode.toUpperCase();
  if (routeEmail) {
    emailInput.value = routeEmail;
    emailInput.readOnly = true;
  } else if (savedEmail) {
    emailInput.value = savedEmail;
    if (isFirstLogin) emailInput.readOnly = true;
  }
  if (isFirstLogin) {
    const title = document.querySelector("[data-reset-title]");
    const copy = document.querySelector("[data-reset-copy]");
    const note = document.querySelector("[data-first-login-reset-note]");
    const emailField = form.querySelector("[data-reset-email-field]");
    const codeField = form.querySelector("[data-reset-code-field]");
    [emailField, codeField].forEach((field) => {
      if (!field) return;
      field.hidden = true;
      field.querySelectorAll("input").forEach((input) => {
        input.disabled = true;
        input.required = false;
      });
    });
    if (title) title.textContent = "Set your first password";
    if (copy) copy.textContent = "Your temporary password is verified. Choose a password for your account.";
    if (note) note.hidden = false;
  }
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const password = form.elements.password.value;
    if (password !== form.elements.password_confirmation.value) {
      feedback.textContent = "The passwords do not match.";
      feedback.setAttribute("role", "alert");
      return;
    }
    const email = emailInput.value.trim();
    const code = codeInput.value.trim().toUpperCase();
    if (!isFirstLogin && !/^[A-Z0-9]{6}$/.test(code)) {
      feedback.textContent = "Enter the six-character code from your email.";
      feedback.setAttribute("role", "alert");
      return;
    }
    const button = form.querySelector('button[type="submit"]');
    window.TerviqUI.setBusy(button, true, "Updating…");
    feedback.textContent = "";
    try {
      const result = isFirstLogin
        ? await window.TerviqApi.post("/auth/first-login-password", {
          password,
          password_confirmation: form.elements.password_confirmation.value
        })
        : await window.TerviqApi.post("/auth/reset-password", {
          email,
          code,
          password
        });
      feedback.textContent = (result && result.message) || "Your password has been updated.";
      feedback.setAttribute("role", "status");
      window.sessionStorage.removeItem("terviq-forced-password-reset");
      window.sessionStorage.removeItem("terviq-password-reset-email");
      form.reset();
      window.setTimeout(() => window.location.assign(document.body.dataset.loginUrl), 1600);
    } catch (error) {
      feedback.textContent = window.TerviqUI.explainError(error);
      feedback.setAttribute("role", "alert");
    } finally {
      window.TerviqUI.setBusy(button, false);
    }
  });
})();
