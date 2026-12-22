(function () {
  "use strict";
  const select = document.querySelector("[data-personal-view-select]");
  if (!select) return;
  select.addEventListener("change", function () {
    window.location.assign(select.value);
  });
})();