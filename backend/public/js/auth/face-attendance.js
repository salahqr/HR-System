(function () {
  "use strict";

  const root = document.querySelector("[data-face-attendance-scan]");
  if (!root) return;

  const video = root.querySelector("[data-face-scan-video]");
  const placeholder = root.querySelector("[data-face-scan-placeholder]");
  const status = root.querySelector("[data-face-scan-status]");
  const startButton = root.querySelector("[data-face-scan-start]");
  const api = window.TerviqApi;
  let stream = null;
  let busy = false;

  function setStatus(message, isError) {
    status.textContent = message;
    status.classList.toggle("is-error", !!isError);
  }

  function closeCamera() {
    window.TerviqFaceCamera.stop(video, stream);
    stream = null;
    placeholder.hidden = false;
    startButton.textContent = "Start attendance scan";
  }

  startButton.addEventListener("click", async () => {
    if (busy) return;

    if (!stream) {
      try {
        setStatus("Allow camera access, then center your face in the frame.", false);
        stream = await window.TerviqFaceCamera.start(video);
        placeholder.hidden = true;
        startButton.textContent = "Capture and check in";
        setStatus("Camera ready. Keep your face centered, then capture five frames.", false);
      } catch (error) {
        setStatus(error.message || "The camera could not be started.", true);
      }
      return;
    }

    busy = true;
    startButton.disabled = true;
    startButton.textContent = "Checking…";
    let frames;
    try {
      setStatus("Checking the enrolled face and recording today's attendance…", false);
      frames = await window.TerviqFaceCamera.capture(video);
      const result = await api.post("/attendance/scan-public", { frames });
      if (result.status === "recognized") {
        const name = result.name ? ` for ${result.name}` : "";
        setStatus(`${result.message || "Attendance scan recorded."}${name}`, false);
      } else {
        setStatus(result.message || "Face not recognized. Try again or sign in with your work account.", true);
      }
    } catch (error) {
      setStatus(window.TerviqUI.explainError(error), true);
    } finally {
      if (frames) frames.fill("");
      closeCamera();
      busy = false;
      startButton.disabled = false;
    }
  });
})();
