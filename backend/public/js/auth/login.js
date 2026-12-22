(function () {
    "use strict";
    const form = document.querySelector("[data-login-form]");
    if (!form) return;
    const feedback = document.querySelector("[data-feedback]");

    function workspaceRole(value) {
        const role = String(value || "")
            .trim()
            .toLowerCase()
            .replace(/[\s-]+/g, "_");
        if (role === "admin") return "admin";
        if (["hr", "supervisor_hr", "hr_supervisor"].includes(role))
            return "hr";
        if (["employee", "department_head"].includes(role)) return "employee";
        return "";
    }

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const button = form.querySelector('button[type="submit"]');
        window.TerviqUI.setBusy(button, true, "Signing in…");
        feedback.textContent = "";
        try {
            // The endpoint decides which roles are allowed: /auth/login (employee + HR)
            // or /auth/admin/login (admin only). The server enforces it.
            await window.TerviqApi.post(
                form.dataset.loginEndpoint || "/auth/login",
                {
                    email: form.elements.email.value.trim(),
                    password: form.elements.password.value,
                },
            );

const identityResponse = await window.TerviqApi.get("/auth/nme");
            const identity =
                identityResponse && (identityResponse.user || identityResponse);
            if (!identity || !identity.id)
                throw new Error(
                    "Your account could not be loaded after sign-in.",
                );
            window.TerviqSession = { user: identity };

            if (identity.must_change_password) {
                window.sessionStorage.setItem(
                    "terviq-forced-password-reset",
                    "1",
                );
                window.sessionStorage.setItem(
                    "terviq-password-reset-email",
                    identity.email || form.elements.email.value.trim(),
                );
                const resetUrl = document.body.dataset.firstLoginUrl;
                if (!resetUrl)
                    throw new Error(
                        "The first-login password page is not configured.",
                    );
                window.location.assign(`${resetUrl}?first_login=1`);
                return;
            }

            window.sessionStorage.removeItem("terviq-forced-password-reset");
            window.sessionStorage.removeItem("terviq-password-reset-email");

            const role = workspaceRole(identity.role);
            const destination =
                role === "admin"
                    ? document.body.dataset.adminDashboardUrl
                    : role === "hr"
                      ? document.body.dataset.hrDashboardUrl
                      : role === "employee"
                        ? document.body.dataset.employeeDashboardUrl
                        : "";

            if (destination) {
                window.location.assign(destination);
            } else {
                feedback.textContent =
                    "Your account role was not recognized. Ask your administrator to confirm the role before continuing.";
                feedback.setAttribute("role", "alert");
            }
        } catch (error) {
            feedback.textContent = window.TerviqUI.explainError(error);
            feedback.setAttribute("role", "alert");
        } finally {
            window.TerviqUI.setBusy(button, false);
        }
    });
})();
