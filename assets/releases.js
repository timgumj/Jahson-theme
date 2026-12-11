(() => {
  // src/scripts/lib/release-scene.js
  function releaseSceneState(progress, width, height, mobile, count = 4) {
    const clamp = (x) => Math.max(0, Math.min(1, x));
    const smooth = (x) => {
      x = clamp(x);
      return x * x * (3 - 2 * x);
    };
    const lerp = (a, b, t) => a + (b - a) * t;
    const cols = mobile ? 3 : 4, rows = Math.ceil(count / cols), size = mobile ? Math.min(width * 0.26, height * 0.15) : Math.min(width * 0.19, height * 0.21);
    const pull = smooth((progress - 0.3) / 0.43);
    return Array.from({ length: count }, (_, i) => {
      const col = i % cols, row = Math.floor(i / cols), x = mobile ? (col + 0.5) / cols : 0.14 + col * 0.24, y = 0.18 + row / Math.max(1, rows - 1) * 0.6;
      const reveal = smooth((progress - (0.35 + i * 0.012)) / 0.25);
      return i === 0 ? {
        x: lerp(width * 0.5, width * x, pull),
        y: lerp(height * 0.5, height * y, pull),
        w: lerp(width, size, pull),
        h: lerp(height, size, pull),
        opacity: smooth((progress - 0.17) / 0.09)
      } : {
        x: lerp(width * (i % 2 ? 1.22 : -0.22), width * x, reveal),
        y: lerp(height * (i % 2 ? 0.85 : 0.1), height * y, reveal),
        w: size * lerp(0.65, 1, reveal),
        h: size * lerp(0.65, 1, reveal),
        opacity: reveal
      };
    });
  }

  // src/scripts/releases.js
  (() => {
    const scroll = document.querySelector(".release-scroll"), stage = document.querySelector(".release-stage"), cards = [...document.querySelectorAll(".release-card")], curve = document.querySelector(".release-curve"), titlePath = document.querySelector(".release-curve textPath");
    if (!scroll || !stage || !curve || !titlePath) return;
    const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) {
      stage.classList.add("is-gallery");
      cards.forEach((card) => {
        card.tabIndex = 0;
      });
      return;
    }
    let frame = 0, gallery = false, curveMode;
    const curvePath = document.querySelector("#release-title-curve");
    if (!curvePath) return;
    function paint() {
      frame = 0;
      const rect = scroll.getBoundingClientRect(), w = stage.clientWidth, h = stage.clientHeight;
      const progress = Math.max(0, Math.min(1, -rect.top / Math.max(1, rect.height - h)));
      const mobile = w < 700;
      if (curveMode !== mobile) {
        curvePath.setAttribute(
          "d",
          mobile ? "M -700 850 Q 800 650 2300 850" : "M -700 1450 Q 800 -850 2300 1450"
        );
        curveMode = mobile;
      }
      const states = releaseSceneState(progress, w, h, mobile, cards.length);
      gallery = progress >= 0.76;
      stage.classList.toggle("is-gallery", gallery);
      titlePath.setAttribute("startOffset", (90 - progress / 0.31 * 175).toFixed(2) + "%");
      curve.style.opacity = String(Math.max(0, Math.min(1, (0.35 - progress) / 0.07)));
      curve.style.transform = "translateY(" + Math.max(0, (1 - progress / 0.28) * h * 0.28) + "px)";
      cards.forEach((card, i) => {
        const s = states[i];
        Object.assign(card.style, {
          left: s.x + "px",
          top: s.y + "px",
          width: s.w + "px",
          height: s.h + "px",
          opacity: s.opacity,
          zIndex: String(i === 0 ? 4 : 3)
        });
        card.tabIndex = gallery ? 0 : -1;
      });
    }
    function schedule() {
      if (!frame) frame = requestAnimationFrame(paint);
    }
    addEventListener("scroll", schedule, { passive: true });
    addEventListener("resize", schedule, { passive: true });
    if ("ResizeObserver" in window) new ResizeObserver(schedule).observe(stage);
    document.fonts.ready.then(schedule);
    schedule();
    cards.forEach((card) => {
      card.addEventListener("pointermove", (event) => {
        if (!gallery || event.pointerType === "touch") return;
        const r = card.getBoundingClientRect(), x = (event.clientX - r.left) / r.width - 0.5, y = (event.clientY - r.top) / r.height - 0.5;
        card.style.setProperty("--hover-x", x * 22 + "px");
        card.style.setProperty("--hover-y", y * 14 + "px");
        card.style.setProperty("--hover-rotation", x * 7 + "deg");
        card.style.setProperty("--label-x", event.clientX - r.left + "px");
        card.style.setProperty("--label-y", event.clientY - r.top + 28 + "px");
      });
      card.addEventListener("pointerleave", () => {
        ["--hover-x", "--hover-y", "--hover-rotation", "--label-x", "--label-y"].forEach(
          (key) => card.style.removeProperty(key)
        );
      });
    });
  })();
})();
