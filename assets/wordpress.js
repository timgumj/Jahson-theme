(() => {
  // src/scripts/wordpress.js
  (() => {
    const caption = document.querySelector(".statement-caption"), left = caption?.querySelector("p:first-child"), music = caption?.querySelector(".text-link");
    if (left && music && music.parentElement !== left) {
      const old = music.parentElement;
      left.append(music);
      while (old.lastElementChild?.tagName === "BR") old.lastElementChild.remove();
    }
    const desktop = matchMedia("(min-width:1025px) and (hover:hover) and (pointer:fine)");
    document.querySelectorAll(".show-row").forEach(
      (row) => row.addEventListener(
        "pointermove",
        (event) => {
          if (event.pointerType === "touch" || !desktop.matches || !row.querySelector(".jts-event-preview"))
            return;
          const size = Math.min(280, Math.max(150, innerWidth * 0.18));
          const right = event.clientX + 24;
          const x = right + size > innerWidth - 12 ? Math.max(12, event.clientX - size - 24) : right;
          const y = Math.max(size / 2 + 12, Math.min(innerHeight - size / 2 - 12, event.clientY));
          row.style.setProperty("--event-preview-x", x + "px");
          row.style.setProperty("--event-preview-y", y + "px");
        },
        { passive: true }
      )
    );
    if (window.jQuery) {
      jQuery(document.body).on(
        "added_to_cart removed_from_cart wc_fragments_refreshed updated_wc_div",
        () => {
          document.querySelectorAll(".header-cart").forEach((a) => {
            const n = a.querySelector("[data-cart-count]")?.textContent || "0";
            a.setAttribute("aria-label", "Basket, " + n + " items");
          });
        }
      );
    }
  })();
  (() => {
    const hero = document.querySelector(".jts-product-hero");
    const panel = hero?.querySelector(".jts-product-panel");
    if (!hero || !panel) return;
    const desktop = matchMedia("(min-width:1025px)");
    let frame;
    function align() {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        if (!desktop.matches) {
          hero.style.removeProperty("--jts-product-image-top");
          hero.style.removeProperty("--jts-product-image-height");
          return;
        }
        const bounds = hero.getBoundingClientRect(), box = panel.getBoundingClientRect();
        const top = Math.max(0, box.top - bounds.top);
        const bottom = parseFloat(getComputedStyle(hero).paddingBottom) || 0;
        hero.style.setProperty("--jts-product-image-top", top + "px");
        hero.style.setProperty(
          "--jts-product-image-height",
          Math.max(1, bounds.height - top - bottom) + "px"
        );
      });
    }
    const observer = new ResizeObserver(align);
    observer.observe(panel);
    observer.observe(hero);
    window.addEventListener("resize", align, { passive: true });
    desktop.addEventListener("change", align);
    document.fonts?.ready.then(align);
    align();
  })();
  (() => {
    if (document.body.classList.contains("jts-home")) {
      document.querySelectorAll("main a").forEach((link) => {
        const label = link.textContent.replace(/\s+/g, " ").trim().toUpperCase();
        if (["ALL EVENTS", "VIEW LATEST NEWS", "VISIT THE SHOP"].includes(label))
          link.classList.add("jts-underlined");
      });
      const statement = document.querySelector(".statement"), image = statement?.querySelector(".statement-inset"), science = statement?.querySelector("h2 .right");
      if (image && science && !science.contains(image)) {
        const word = document.createElement("span");
        word.className = "statement-science-word";
        word.textContent = science.textContent.trim();
        science.replaceChildren(image, word);
        science.classList.add("statement-science-row");
      }
    }
  })();
})();
