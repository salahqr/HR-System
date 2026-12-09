(function () {
  "use strict";

  const root = document.querySelector("[data-face-enrollment]");
  if (!root) return;

  const video = root.querySelector("[data-face-enrollment-video]");
  const placeholder = root.querySelector("[data-face-enrollment-placeholder]");
  const status = root.querySelector("[data-face-enrollment-status]");
  const startButton = root.querySelector("[data-face-enrollment-start]");
  const stopButton = root.querySelector("[data-face-enrollment-stop]");
  const api = window.TerviqApi;
  let stream = null;
  let identity = null;

  function setStatus(message, isError) {
    status.textContent = message;
    status.classList.toggle("is-error", !!isError);
  }

  function closeCamera() {
    window.TerviqFaceCamera.stop(video, stream);
    stream = null;
    placeholder.hidden = false;
    startButton.textContent = "Set up face attendance";
    startButton.disabled = false;
    stopButton.hidden = true;
  }

  async function beginOrEnroll() {
    if (!identity || identity.face_enrolled_at) {
      setStatus(
        identity && identity.face_enrolled_at
          ? "Face attendance is already enrolled. Ask an administrator to reset it before enrolling again."
          : "Your account is still loading. Please try again in a moment.",
        Boolean(!identity)
      );
      return;
    }

    if (!stream) {
      try {
        setStatus("Allow camera access, then center your face in the frame.", false);
        stream = await window.TerviqFaceCamera.start(video);
        placeholder.hidden = true;
        startButton.textContent = "Capture and enroll";
        stopButton.hidden = false;
        setStatus("Camera ready. Keep your face centered, then capture five frames.", false);
      } catch (error) {
        setStatus(error.message || "The camera could not be started.", true);
      }
      return;
    }

    startButton.disabled = true;
    startButton.textContent = "Capturing…";
    setStatus("Capturing five frames. Keep looking at the camera.", false);
    let frames;
    try {
      frames = await window.TerviqFaceCamera.capture(video);
      const result = await api.post(`/users/${encodeURIComponent(identity.id)}/face-profile`, { frames });
      setStatus(result.message || "Face attendance setup is complete.", false);
      closeCamera();
      identity.face_enrolled_at = new Date().toISOString();
      startButton.textContent = "Already enrolled";
      startButton.disabled = true;
    } catch (error) {
      setStatus(window.TerviqUI.explainError(error), true);
      startButton.disabled = false;
      startButton.textContent = "Try capture again";
    } finally {
      if (frames) frames.fill("");
    }
  }

  startButton.addEventListener("click", beginOrEnroll);
  stopButton.addEventListener("click", () => {
    closeCamera();
    setStatus("Camera is off.", false);
  });

  window.TerviqSessionReady.then(async (ready) => {
    if (!ready) return;
    identity = window.TerviqSession && window.TerviqSession.user;
    if (!identity || !identity.id) return;
    if (identity.face_enrolled_at) {
      setStatus("Face attendance is already enrolled. Ask an administrator to reset it before enrolling again.", false);
      startButton.textContent = "Already enrolled";
      startButton.disabled = true;
    }
  });
})();
