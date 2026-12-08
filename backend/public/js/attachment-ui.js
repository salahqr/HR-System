(function () {
  "use strict";

  const MAX_BYTES = 10 * 1024 * 1024;
  const ALLOWED_EXTENSIONS = new Set([
    "jpg", "jpeg", "png", "gif", "webp", "pdf", "doc", "docx",
    "xls", "xlsx", "csv", "txt"
  ]);
  const ACCEPT = ".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt";

  function formatBytes(value) {
    const bytes = Math.max(0, Number(value) || 0);
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  }

  function fileError(file) {
    if (file.size > MAX_BYTES) return `${file.name} is larger than the 10 MB limit.`;
    const extension = String(file.name || "").split(".").pop().toLowerCase();
    if (!ALLOWED_EXTENSIONS.has(extension)) return `${file.name} is not a supported file type.`;
    return "";
  }

  function safeUrl(value) {
    if (!value) return "";
    try {
      const parsed = new URL(value, window.location.href);
      return ["http:", "https:"].includes(parsed.protocol) ? parsed.href : "";
    } catch (_) {
      return "";
    }
  }

  function createPicker(labelText, compact) {
    const label = document.createElement("label");
    label.className = `attachment-picker${compact ? " is-compact" : ""}`;
    const text = document.createElement("span");
    text.textContent = labelText || "Choose files";
    const help = document.createElement("small");
    help.textContent = "Up to 10 MB each";
    const input = document.createElement("input");
    input.type = "file";
    input.multiple = true;
    input.accept = ACCEPT;
    input.setAttribute("aria-label", labelText || "Choose files to upload");
    label.append(text, help, input);
    return { label, input };
  }

  function renderPending(container, files) {
    container.replaceChildren();
    const rows = Array.from(files || []);
    if (!rows.length) return;
    const list = document.createElement("ul");
    list.className = "attachment-pending";
    rows.forEach((file) => {
      const row = document.createElement("li");
      const name = document.createElement("strong");
      name.textContent = file.name;
      const size = document.createElement("span");
      size.textContent = formatBytes(file.size);
      row.append(name, size);
      list.append(row);
    });
    container.append(list);
  }

  function renderList(container, attachments, options) {
    const config = options || {};
    const rows = Array.isArray(attachments) ? attachments : [];
    container.replaceChildren();
    container.classList.add("attachment-list");
    container.setAttribute("aria-busy", "false");
    if (!rows.length) {
      const empty = document.createElement("p");
      empty.className = "attachment-empty";
      empty.textContent = config.emptyText || "No files attached yet.";
      container.append(empty);
      return;
    }

    rows.forEach((item) => {
      const card = document.createElement("article");
      card.className = "attachment-file";
      const preview = document.createElement("div");
      preview.className = "attachment-preview";
      const previewUrl = safeUrl(item.preview_url);
      if (previewUrl && String(item.mime_type || "").startsWith("image/")) {
        const image = document.createElement("img");
        image.src = previewUrl;
        image.alt = `Preview of ${item.original_name || "attached image"}`;
        image.loading = "lazy";
        preview.append(image);
      } else {
        const mark = document.createElement("span");
        mark.className = "attachment-file-mark";
        mark.textContent = String(item.original_name || "FILE").split(".").pop().slice(0, 5);
        preview.append(mark);
      }

      const info = document.createElement("div");
      info.className = "attachment-file-info";
      const name = document.createElement("strong");
      name.className = "attachment-file-name";
      name.textContent = item.original_name || "Attached file";
      name.title = item.original_name || "Attached file";
      const details = [
        formatBytes(item.size_bytes),
        item.uploader && item.uploader.name ? item.uploader.name : "",
        item.created_at ? new Date(item.created_at).toLocaleDateString() : ""
      ].filter(Boolean);
      const meta = document.createElement("span");
      meta.className = "attachment-file-meta";
      meta.textContent = details.join(" · ");
      info.append(name, meta);

      const actions = document.createElement("div");
      actions.className = "attachment-file-actions";
      const downloadUrl = safeUrl(item.download_url);
      if (downloadUrl) {
        const download = document.createElement("a");
        download.className = "attachment-download";
        download.href = downloadUrl;
        download.target = "_blank";
        download.rel = "noopener noreferrer";
        download.download = item.original_name || "attachment";
        download.textContent = "Download";
        download.setAttribute("aria-label", `Download ${item.original_name || "attachment"}`);
        actions.append(download);
      }
      const allowRemove = typeof config.canRemove === "function"
        ? config.canRemove(item)
        : Boolean(config.canRemove);
      if (allowRemove && typeof config.onRemove === "function") {
        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "attachment-remove";
        remove.textContent = "Remove";
        remove.setAttribute("aria-label", `Remove ${item.original_name || "attachment"}`);
        remove.addEventListener("click", () => config.onRemove(item, remove));
        actions.append(remove);
      }
      card.append(preview, info, actions);
      container.append(card);
    });
  }

  function validateFiles(files) {
    const valid = [];
    const failed = [];
    Array.from(files || []).forEach((file) => {
      const error = fileError(file);
      if (error) failed.push({ file, error: new Error(error) });
      else valid.push(file);
    });
    return { valid, failed };
  }

  async function uploadFiles(files, uploadOne) {
    const uploaded = [];
    const failed = [];
    for (const file of Array.from(files || [])) {
      const validationError = fileError(file);
      if (validationError) {
        failed.push({ file, error: new Error(validationError) });
        continue;
      }
      try {
        await uploadOne(file);
        uploaded.push(file);
      } catch (error) {
        failed.push({ file, error });
      }
    }
    return { uploaded, failed };
  }

  function failureSummary(failed) {
    return Array.from(failed || []).map((result) => {
      const reason = result.error && result.error.message ? ` (${result.error.message})` : "";
      return `${result.file.name}${reason}`;
    }).join(", ");
  }

  window.TerviqAttachmentUI = {
    ACCEPT,
    MAX_BYTES,
    formatBytes,
    createPicker,
    renderPending,
    renderList,
    validateFiles,
    uploadFiles,
    failureSummary
  };
})();
