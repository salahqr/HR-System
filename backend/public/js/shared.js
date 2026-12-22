
(function () {
  "use strict";
  const api = window.TerviqApi;

  function element(tag, attributes, text) {
    const node = document.createElement(tag);
    Object.keys(attributes || {}).forEach((key) => {
      if (key === "className") node.className = attributes[key];
      else if (key === "dataset") Object.assign(node.dataset, attributes[key]);
      else if (key === "onClick") node.addEventListener("click", attributes[key]);
      else if (key === "htmlFor") node.htmlFor = attributes[key];
      else node.setAttribute(key, attributes[key]);
    });
    if (text !== undefined && text !== null) node.textContent = String(text);
    return node;
  }

  const iconShapes = {
    view: {
      paths: ["M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10 6Z"],
      circles: [{ cx: 12, cy: 12, r: 2.5 }]
    },
    edit: {
      paths: ["M12 20h9", "M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"]
    },
    archive: {
      paths: ["M3 4h18v4H3z", "M5 8v12h14V8", "M9 12h6"]
    },
    restore: {
      paths: ["M3 12a9 9 0 1 0 3-6.7L3 8", "M3 3v5h5", "M12 7v5l3 2"]
    },
    correct: {
      paths: [
        "M12 20h9",
        "M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z",
        "M4 12H2m3.3-5.7L4 4.9m8-1.9V1"
      ]
    },
    review: {
      paths: ["M4 5h16", "M4 10h16", "M4 15h8", "M4 20h8"],
      circles: [{ cx: 18, cy: 18, r: 3 }],
      lines: ["m20.2 20.2 2 2"]
    },
    revoke: {
      circles: [{ cx: 12, cy: 12, r: 9 }],
      paths: ["m8.5 8.5 7 7"]
    }
  };

  function iconNode(name) {
    const namespace = "http://www.w3.org/2000/svg";
    const svg = document.createElementNS(namespace, "svg");

    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("fill", "none");
    svg.setAttribute("stroke", "currentColor");
    svg.setAttribute("stroke-width", "1.8");
    svg.setAttribute("stroke-linecap", "round");
    svg.setAttribute("stroke-linejoin", "round");
    svg.setAttribute("aria-hidden", "true");
    svg.setAttribute("focusable", "false");

    const shape = iconShapes[name];

    if (!shape) {
      throw new Error(`Unknown TERVIQ icon: ${name}`);
    }

    (shape.paths || []).forEach((d) => {
      const node = document.createElementNS(namespace, "path");
      node.setAttribute("d", d);
      svg.append(node);
    });

    (shape.circles || []).forEach((circle) => {
      const node = document.createElementNS(namespace, "circle");

      Object.entries(circle).forEach(([key, value]) => {
        node.setAttribute(key, value);
      });

      svg.append(node);
    });

    (shape.lines || []).forEach((d) => {
      const node = document.createElementNS(namespace, "path");
      node.setAttribute("d", d);
      svg.append(node);
    });

    return svg;
  }

  function iconButton(name, label, onClick) {
    const button = element("button", {
      type: "button",
      className: `icon-action icon-action--${name}`,
      title: label,
      "aria-label": label
    });

    button.append(iconNode(name));

    if (onClick) {
      button.addEventListener("click", onClick);
    }

    return button;
  }

  function iconLink(name, label, href) {
    const link = element("a", {
      className: `icon-action icon-action--${name}`,
      title: label,
      "aria-label": label,
      href
    });

    link.append(iconNode(name));
    return link;
  }

  function notify(message, isError) {
    let region = document.querySelector(".toast-region");

    if (!region) {
      region = element("div", {
        className: "toast-region",
        "aria-live": "polite"
      });

      document.body.append(region);
    }

    const toast = element(
      "div",
      {
        className: "toast",
        role: isError ? "alert" : "status"
      },
      message
    );

    region.append(toast);
    window.setTimeout(() => toast.remove(), 5200);
  }

  function explainError(error) {
    const status = error && error.status;

    if (status === 401) {
      return "Your session expired. Sign in again to continue.";
    }

    if (status === 403) {
      return error.message || "You do not have permission to perform this action.";
    }

    if (status === 404) {
      return "This record or backend route could not be found.";
    }

    if (status === 422 && error.data && error.data.errors) {
      return Object.values(error.data.errors).flat().join(" ");
    }

    return (error && error.message) || "The request could not be completed.";
  }

  function setStatus(container, message, type) {
    if (!container) return;

    container.textContent = message;
    container.className = `notice${type ? ` notice-${type}` : ""}`;
    container.hidden = !message;
  }

  function statusClass(value) {
    const normalized = String(value || "")
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "_")
      .replace(/^_|_$/g, "");

    return `status status-${normalized || "info"}`;
  }

  function badge(value) {
    return element(
      "span",
      { className: statusClass(value) },
      String(value || "Unknown").replaceAll("_", " ")
    );
  }

  function initials(name) {
    return String(name || "?")
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part[0] || "")
      .join("")
      .toUpperCase();
  }

  function formatDate(value) {
    if (!value) return "—";

    const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);

    return Number.isNaN(date.getTime())
      ? String(value)
      : new Intl.DateTimeFormat(undefined, {
          year: "numeric",
          month: "short",
          day: "numeric"
        }).format(date);
  }

  function pagination(container, meta, page, onPage) {
    if (!container) return;

    container.replaceChildren();

    const total = Number(meta && meta.total) || 0;
    const perPage = Number(meta && meta.per_page) || 10;
    const last = Number(meta && meta.last_page) || 1;
    const from = Number(meta && meta.from) || (total ? (page - 1) * perPage + 1 : 0);
    const to = Number(meta && meta.to) || Math.min(page * perPage, total);

    container.append(
      element("span", {}, total ? `${from}–${to} of ${total}` : "0 records")
    );

    const controls = element("div", {
      className: "pagination-controls"
    });

    const previous = element(
      "button",
      {
        type: "button",
        "aria-label": "Previous page"
      },
      "‹"
    );

    previous.disabled = page <= 1;
    previous.addEventListener("click", () => {
      onPage(Math.max(1, page - 1));
    });

    controls.append(previous, element("span", {}, `Page ${page} of ${last}`));

    const next = element(
      "button",
      {
        type: "button",
        "aria-label": "Next page"
      },
      "›"
    );

    next.disabled = page >= last;
    next.addEventListener("click", () => {
      onPage(Math.min(last, page + 1));
    });

    controls.append(next);
    container.append(controls);
  }

  function table(container, columns, rows, emptyMessage) {
    if (!container) return;

    container.replaceChildren();

    if (!rows || !rows.length) {
      const empty = element("div", {
        className: "empty-state"
      });

      empty.append(
        element("strong", {}, "No records found"),
        element("p", {}, emptyMessage || "Try changing your search or filters.")
      );

      container.append(empty);
      return;
    }

    const scroll = element("div", {
      className: "table-wrap"
    });

    const tableEl = element("table", {
      className: "data-table"
    });
    if (!container.closest("[data-attendance-page]")) {
      tableEl.dataset.responsiveCards = "true";
    }

    const head = element("thead");
    const headRow = element("tr");

    columns.forEach((column) => {
      headRow.append(
        element("th", { scope: "col" }, column.label)
      );
    });

    head.append(headRow);

    const body = element("tbody");

    rows.forEach((row) => {
      const tr = element("tr");

      columns.forEach((column) => {
        const cell = element("td");
        if (column.label) {
          cell.dataset.label = column.label;
        }
        const value = column.render
          ? column.render(row)
          : row[column.key];

        if (value instanceof Node) {
          cell.append(value);
        } else {
          cell.textContent =
            value === undefined || value === null || value === ""
              ? "—"
              : String(value);
        }

        tr.append(cell);
      });

      body.append(tr);
    });

    tableEl.append(head, body);
    scroll.append(tableEl);
    container.append(scroll);
  }

  function setBusy(button, busy, busyText) {
    if (!button) return;

    if (busy) {
      if (button.classList.contains("icon-action")) {
        button.dataset.originalLabel = button.getAttribute("aria-label") || "";
        button.setAttribute("aria-label", busyText || "Please wait…");
        button.classList.add("is-busy");
      } else if (button.querySelector("[data-button-label]")) {
        const label = button.querySelector("[data-button-label]");
        label.dataset.originalText = label.textContent;
        label.textContent = busyText || "Please wait…";
      } else {
        button.dataset.originalText = button.textContent;
        button.textContent = busyText || "Please wait…";
      }

      button.disabled = true;
    } else {
      if (button.classList.contains("icon-action")) {
        button.setAttribute(
          "aria-label",
          button.dataset.originalLabel || button.title
        );

        button.classList.remove("is-busy");
      } else if (button.querySelector("[data-button-label]")) {
        const label = button.querySelector("[data-button-label]");
        label.textContent = label.dataset.originalText || label.textContent;
      } else {
        button.textContent = button.dataset.originalText || button.textContent;
      }

      button.disabled = false;
    }
  }

  async function fillDepartments(select, includeAll) {
    const data = await api.get("/departments?all=1");

    const departments = Array.isArray(data)
      ? data
      : (data && data.data) || [];

    if (!select) return departments;

    select.replaceChildren();

    const first = element(
      "option",
      { value: "" },
      includeAll ? "All departments" : "Choose a department"
    );

    select.append(first);

    departments.forEach((department) => {
      select.append(
        element("option", { value: department.id }, department.name)
      );
    });

    return departments;
  }

  function formData(form) {
    const output = {};

    new FormData(form).forEach((value, key) => {
      if (Object.prototype.hasOwnProperty.call(output, key)) {
        if (!Array.isArray(output[key])) {
          output[key] = [output[key]];
        }

        output[key].push(value);
      } else {
        output[key] = value;
      }
    });

    form.querySelectorAll('input[type="checkbox"][name]').forEach((input) => {
      if (!input.checked) {
        output[input.name] = false;
      } else {
        output[input.name] = true;
      }
    });

    return output;
  }

  function normalizePage(data) {
    if (Array.isArray(data)) {
      return {
        data,
        current_page: 1,
        last_page: 1,
        total: data.length,
        per_page: data.length || 1
      };
    }

    return data && Array.isArray(data.data)
      ? data
      : {
          data: [],
          current_page: 1,
          last_page: 1,
          total: 0,
          per_page: 10
        };
  }

  document.querySelectorAll("[data-admin-nav]").forEach((link) => {
    const current =
      window.location.pathname.replace(/\/+$/, "") || "/";

    const target = new URL(
      link.getAttribute("href") || "/",
      window.location.href
    ).pathname.replace(/\/+$/, "") || "/";

    if (
      current === target ||
      (target !== "/" && current.startsWith(`${target}/`))
    ) {
      link.classList.add("active");
      link.setAttribute("aria-current", "page");
    }
  });

  const menu = document.querySelector("[data-sidebar-toggle]");
  const sidebar = document.querySelector("[data-admin-sidebar]");

  if (menu && sidebar) {
    const closeSidebar = () => {
      sidebar.classList.remove("open");
      menu.setAttribute("aria-expanded", "false");
      menu.setAttribute("aria-label", "Open navigation");
      document.body.classList.remove("navigation-open");
    };

    menu.addEventListener("click", () => {
      const open = sidebar.classList.toggle("open");
      menu.setAttribute("aria-expanded", String(open));
      menu.setAttribute("aria-label", open ? "Close navigation" : "Open navigation");
      document.body.classList.toggle("navigation-open", open);
      if (open) sidebar.querySelector("a:not([hidden])")?.focus();
    });

    sidebar.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", closeSidebar);
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && sidebar.classList.contains("open")) {
        closeSidebar();
        menu.focus();
      }
    });

    document.addEventListener("pointerdown", (event) => {
      if (
        sidebar.classList.contains("open") &&
        !sidebar.contains(event.target) &&
        !menu.contains(event.target)
      ) {
        closeSidebar();
      }
    });
  }

  window.TerviqUI = {
    element,
    iconButton,
    iconLink,
    notify,
    explainError,
    setStatus,
    statusClass,
    badge,
    initials,
    formatDate,
    pagination,
    table,
    setBusy,
    fillDepartments,
    formData,
    normalizePage
  };
})();
