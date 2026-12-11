(() => {
  // src/scripts/hero.js
  (() => {
    const liveVideo = document.querySelector("video.show-image");
    if (liveVideo) {
      let update = function() {
        const on = !liveVideo.muted && !liveVideo.paused;
        button.innerHTML = (on ? "PAUSE SOUND" : "PLAY SOUND") + ' <svg class="sound-icon" viewBox="0 0 16 16" aria-hidden="true">' + (on ? '<path d="M4 3h3v10H4zM10 3h3v10h-3z" fill="currentColor"/>' : '<path d="M4 2l10 6-10 6z" fill="currentColor"/>') + "</svg>";
        button.setAttribute("aria-pressed", String(on));
        button.setAttribute("aria-label", on ? "Mute LIVE video sound" : "Play LIVE video sound");
      };
      let frame = liveVideo.closest(".live-video-frame");
      if (!frame) {
        frame = document.createElement("div");
        frame.className = "show-image live-video-frame";
        liveVideo.replaceWith(frame);
        frame.append(liveVideo);
      }
      const button = document.createElement("button");
      button.type = "button";
      button.className = "live-sound micro";
      frame.append(button);
      liveVideo.controls = false;
      liveVideo.muted = true;
      liveVideo.defaultMuted = true;
      liveVideo.preload = "auto";
      button.addEventListener("click", async () => {
        if (liveVideo.muted || liveVideo.paused) {
          liveVideo.muted = false;
          try {
            await liveVideo.play();
          } catch (_error) {
            liveVideo.muted = true;
          }
        } else liveVideo.muted = true;
        update();
      });
      for (const event of ["volumechange", "pause", "playing", "error"])
        liveVideo.addEventListener(event, update);
      update();
    }
    const letter = document.querySelector(".hero-letter");
    if (!letter || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const letters = ["J", "A", "H", "S", "O", "N"];
    let index = 0, timer;
    document.fonts.load('normal 900 100px "Permanent Marker"').then(() => {
      timer = setInterval(() => {
        if (!document.hidden) {
          index = (index + 1) % letters.length;
          letter.textContent = letters[index];
        }
      }, 700);
    });
    window.addEventListener("pagehide", () => clearInterval(timer));
  })();
})();
