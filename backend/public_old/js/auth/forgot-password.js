(function () {
  "use strict";
  const form = document.querySelector("[data-forgot-form]");
  if (!form) return;
  const feedback = document.querySelector("[data-feedback]");
  const resetLink = document.querySelector("[data-reset-link]");
  const firstLoginNote = document.querySelector("[data-first-login-note]");
  const title = document.querySelector("[data-password-help-title]");
  const copy = document.querySelector("[data-password-help-copy]");
  const email = form.elements.email;
  const isFirstLogin = new URLSearchParams(window.location.search).get("first_login") === "1" ||
    window.sessionStorage.getItem("terviq-forced-password-reset") === "1";
  if (isFirstLogin) {
    if (firstLoginNote) firstLoginNote.hidden = false;
    if (title) title.textContent = "Set your first password";
    if (copy) copy.textContent = "We’ll email a six-character code to verify your account before you choose a new password.";
    const savedEmail = window.sessionStorage.getItem("terviq-password-reset-email");
    if (savedEmail) {
      email.value = savedEmail;
      email.readOnly = true;
    }
  }
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const button = form.querySelector('button[type="submit"]');
    const address = email.value.trim();
    window.TerviqUI.setBusy(button, true, "Sending…");
    feedback.textContent = "";
    try {
      const result = await window.TerviqApi.post("/auth/forgot-password", { email: address });
      window.sessionStorage.setItem("terviq-password-reset-email", address);
      const resetUrl = new URL(form.dataset.resetPageUrl, window.location.href);
      if (isFirstLogin) resetUrl.searchParams.set("first_login", "1");
      if (resetLink) {
        resetLink.href = resetUrl.toString();
        resetLink.hidden = false;
        resetLink.textContent = "Enter the code and choose a password";
      }
      feedback.textContent = (result && result.message) || "A six-character reset code was sent to your email.";
      feedback.setAttribute("role", "status");
    } catch (error) {
      feedback.textContent = window.TerviqUI.explainError(error);
      feedback.setAttribute("role", "alert");
    } finally {
      window.TerviqUI.setBusy(button, false);
    }
  });
})();
