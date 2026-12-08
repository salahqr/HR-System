(function () {
  "use strict";

  const FRAME_COUNT = 5;
  const FRAME_DELAY_MS = 300;
  const MAX_WIDTH = 640;

  function pause(ms) {
    return new Promise((resolve) => window.setTimeout(resolve, ms));
  }

  async function start(video) {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      throw new Error("This browser cannot access a camera. Use a current browser over HTTPS.");
    }

    const stream = await navigator.mediaDevices.getUserMedia({
      audio: false,
      video: {
        facingMode: "user",
        width: { ideal: MAX_WIDTH },
        height: { ideal: 480 }
      }
    });

    video.srcObject = stream;
    await video.play();
    return stream;
  }

  async function capture(video) {
    if (!video.videoWidth || !video.videoHeight) {
      throw new Error("The camera is still starting. Wait a moment, then try again.");
    }

    const scale = Math.min(1, MAX_WIDTH / video.videoWidth);
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(video.videoWidth * scale));
    canvas.height = Math.max(1, Math.round(video.videoHeight * scale));
    const context = canvas.getContext("2d", { alpha: false });
    if (!context) throw new Error("This browser could not prepare a camera frame.");

    const frames = [];
    for (let i = 0; i < FRAME_COUNT; i += 1) {
      if (i) await pause(FRAME_DELAY_MS);
      context.drawImage(video, 0, 0, canvas.width, canvas.height);
      frames.push(canvas.toDataURL("image/jpeg", 0.76));
    }
    canvas.width = 0;
    canvas.height = 0;
    return frames;
  }

  function stop(video, stream) {
    if (stream) stream.getTracks().forEach((track) => track.stop());
    if (video) video.srcObject = null;
  }

  window.TerviqFaceCamera = { start, capture, stop };
})();
