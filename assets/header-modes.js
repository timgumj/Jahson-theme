(() => {
  // src/scripts/header-modes.js
  (() => {
    const root = document.documentElement, header = document.querySelector(".unified-header"), button = document.querySelector(".mode-switch"), key = "jahson-media-mode";
    if (!header || !button) return;
    const label = button.querySelector(".mode-label");
    if (!label) return;
    function setMode(mode, persist = false) {
      const hype = mode === "hype";
      if (hype) root.dataset.mediaMode = "hype";
      else delete root.dataset.mediaMode;
      button.setAttribute("aria-checked", String(hype));
      label.textContent = hype ? "HYPE MODE" : "NORMAL MODE";
      if (persist)
        try {
          localStorage.setItem(key, hype ? "hype" : "normal");
        } catch {
        }
    }
    setMode(root.dataset.mediaMode);
    button.addEventListener(
      "click",
      () => setMode(root.dataset.mediaMode === "hype" ? "normal" : "hype", true)
    );
    addEventListener("storage", (e) => {
      if (e.key === key) setMode(e.newValue);
    });
    function measure() {
      root.style.setProperty("--site-header-height", header.getBoundingClientRect().height + "px");
    }
    function syncScroll() {
      header.classList.toggle("is-scrolled", window.scrollY > 4);
    }
    addEventListener("scroll", syncScroll, { passive: true });
    addEventListener("pageshow", syncScroll);
    syncScroll();
    if ("ResizeObserver" in window) new ResizeObserver(measure).observe(header);
    measure();
  })();
})();
