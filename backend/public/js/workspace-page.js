(function () {
  "use strict";
  function open(panel) {
    if (!panel) return;
    const root = panel.closest("[data-page-workspace]");
    if (!root) return;
    const previous = root.querySelector(".workspace-page-active");
    if (previous && previous !== panel) {
      previous.hidden = true;
      previous.classList.remove("workspace-page-active");
    }
    if (!root.classList.contains("has-workspace-page")) root.dataset.listScroll = String(window.scrollY);
    panel.hidden = false;
    panel.classList.add("workspace-page-active");
    root.classList.add("has-workspace-page");
    window.scrollTo({ top: 0, behavior: "instant" });
    const heading = panel.querySelector("h2");
    if (heading) {
      heading.tabIndex = -1;
      heading.focus({ preventScroll: true });
    }
  }
  function close(panel) {
    if (!panel) return;
    const root = panel.closest("[data-page-workspace]");
    if (!root) return;
    panel.hidden = true;
    panel.classList.remove("workspace-page-active");
    root.classList.remove("has-workspace-page");
    window.scrollTo({ top: Number(root.dataset.listScroll) || 0, behavior: "instant" });
  }
  window.WorkspacePage = { open, close };
})();