(function () {
  "use strict";
  const menu = document.querySelector("[data-account-menu]");
  if (!menu) return;
  const profile = menu.querySelector("[data-my-profile]");
  const feedback = menu.querySelector("[data-account-feedback]");
  function updateProfileLink() {
    const id = window.TerviqSession && window.TerviqSession.user && window.TerviqSession.user.id;
    if (!id) return false;
    profile.href = menu.dataset.profileTemplate.replace("__TERVIQ_USER_ID__", encodeURIComponent(id));
    if (feedback) feedback.hidden = true;
    return true;
  }
  menu.addEventListener("toggle", function () {
    if (menu.open) updateProfileLink();
  });
  profile.addEventListener("click", function (event) {
    if (!updateProfileLink()) {
      event.preventDefault();
      if (feedback) feedback.hidden = false;
    }
  });
  document.addEventListener("click", function (event) {
    if (menu.open && !menu.contains(event.target)) menu.open = false;
  });
  menu.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && menu.open) {
      menu.open = false;
      menu.querySelector("summary").focus();
    }
  });
})();