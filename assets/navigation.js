(() => {
  // src/scripts/lib/navigation.js
  function initNavigation(doc = document) {
    const toggle = doc.querySelector(".menu-toggle");
    const menu = doc.querySelector("#menu");
    const close = menu?.querySelector(".menu-close");
    if (!toggle || !menu || !close) return;
    let previous = null;
    let overflow = "";
    let inertStates = [];
    const targets = [
      doc.querySelector(".unified-header"),
      doc.querySelector("main"),
      doc.querySelector("body > footer")
    ].filter(Boolean);
    function setMenu(open) {
      if (open === menu.classList.contains("open")) return;
      menu.classList.toggle("open", open);
      doc.body.classList.toggle("menu-open", open);
      menu.inert = !open;
      toggle.setAttribute("aria-expanded", String(open));
      if (open) {
        previous = doc.activeElement;
        overflow = doc.body.style.overflow;
        inertStates = targets.map((el) => el.inert);
        targets.forEach((el) => {
          el.inert = true;
        });
        doc.body.style.overflow = "hidden";
        close.focus();
      } else {
        targets.forEach((el, i) => {
          el.inert = inertStates[i];
        });
        doc.body.style.overflow = overflow;
        previous?.focus();
      }
    }
    toggle.addEventListener("click", () => setMenu(true));
    close.addEventListener("click", () => setMenu(false));
    menu.querySelectorAll("a").forEach((link) => link.addEventListener("click", () => setMenu(false)));
    doc.addEventListener("keydown", (event) => {
      if (!menu.classList.contains("open")) return;
      if (event.key === "Escape") {
        event.preventDefault();
        setMenu(false);
        return;
      }
      if (event.key !== "Tab") return;
      const nodes = [
        ...menu.querySelectorAll('a[href],button:not([disabled]),[tabindex="0"]')
      ].filter((el) => el.getClientRects().length);
      if (!nodes.length) return;
      const first = nodes[0], last = nodes.at(-1);
      if (event.shiftKey && doc.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && doc.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });
    return { open: () => setMenu(true), close: () => setMenu(false) };
  }

  // src/scripts/navigation.js
  initNavigation();
})();
