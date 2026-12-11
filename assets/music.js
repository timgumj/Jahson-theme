(() => {
  // src/scripts/music.js
  (() => {
    document.querySelectorAll(".music-index-row").forEach(
      (row) => row.addEventListener(
        "pointermove",
        (e) => {
          if (e.pointerType === "touch" || !matchMedia("(min-width:1025px) and (hover:hover) and (pointer:fine)").matches)
            return;
          const size = Math.min(280, Math.max(150, innerWidth * 0.18));
          const x = Math.max(12, Math.min(innerWidth - size - 12, e.clientX + 24));
          const y = Math.max(size / 2 + 12, Math.min(innerHeight - size / 2 - 12, e.clientY));
          row.style.setProperty("--preview-x", x + "px");
          row.style.setProperty("--preview-y", y + "px");
        },
        { passive: true }
      )
    );
    const room = document.querySelector(".music-room"), canvas = document.querySelector(".music-canvas");
    if (!room || !canvas) return;
    const fine = matchMedia("(hover:hover) and (pointer:fine)"), reduce = matchMedia("(prefers-reduced-motion:reduce)");
    let pending = 0, mx = 0, my = 0;
    function render() {
      pending = 0;
      canvas.style.setProperty("--mx", mx + "px");
      canvas.style.setProperty("--my", my + "px");
    }
    room.addEventListener(
      "pointermove",
      (e) => {
        if (!fine.matches || reduce.matches || innerWidth < 700) return;
        const r = room.getBoundingClientRect();
        mx = ((e.clientX - r.left) / r.width - 0.5) * 95;
        my = ((e.clientY - r.top) / r.height - 0.5) * 65;
        if (!pending) pending = requestAnimationFrame(render);
      },
      { passive: true }
    );
    room.addEventListener("pointerleave", () => {
      mx = my = 0;
      if (!pending) pending = requestAnimationFrame(render);
    });
    document.querySelectorAll(".music-artwork").forEach(
      (card) => card.addEventListener("pointermove", (e) => {
        if (!fine.matches) return;
        const r = card.getBoundingClientRect();
        card.style.setProperty("--name-x", e.clientX - r.left + "px");
        card.style.setProperty("--name-y", e.clientY - r.top + 25 + "px");
      })
    );
  })();
})();
