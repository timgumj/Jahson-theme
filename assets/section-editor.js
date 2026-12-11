(() => {
  // src/scripts/lib/section-media.js
  function parse(markup) {
    const template = document.createElement("template");
    template.innerHTML = markup || "";
    return template;
  }
  function pathFor(node, root) {
    const path = [];
    while (node && node !== root) {
      path.unshift([...node.parentNode.children].indexOf(node));
      node = node.parentNode;
    }
    return path;
  }
  function backgroundURL(node) {
    const value = node.style.backgroundImage || node.style.background;
    return value.match(/url\(\s*["']?(.*?)["']?\s*\)/i)?.[1] || "";
  }
  function sectionMedia(markup, assets = "") {
    const template = parse(markup), root = template.content, media = [];
    function add(node, kind, url, label) {
      media.push({ path: pathFor(node, root), kind, url, label });
    }
    for (const [index, img] of [...root.querySelectorAll("img")].entries()) {
      const background = img.matches(".hero-poster, .section-media") || img.parentElement?.matches(".hero-video");
      add(
        img,
        "image",
        img.getAttribute("src") || "",
        background ? "Section background image" : `Image ${index + 1}${img.alt ? ": " + img.alt : ""}`
      );
    }
    for (const video of root.querySelectorAll("video")) {
      add(
        video,
        "poster",
        video.getAttribute("poster") || "",
        "Video poster (image shown before playback)"
      );
    }
    const candidates = new Set(root.querySelectorAll("[style], .live-scene, .closing"));
    for (const node of candidates) {
      let url = backgroundURL(node);
      if (!url && node.matches(".live-scene, .closing") && !node.querySelector(".section-media")) {
        url = assets + (node.matches(".live-scene") ? "feel-it.jpg" : "stage-band.jpg");
      }
      if (url) add(node, "background", url, "Section background image");
    }
    return media;
  }
  function replaceSectionMedia(markup, target, attachment) {
    const url = attachment?.url;
    try {
      if (!url || !["http:", "https:"].includes(new URL(url, "https://example.invalid").protocol))
        return markup;
    } catch {
      return markup;
    }
    const template = parse(markup);
    let node = template.content;
    for (const index of target.path) node = node?.children[index];
    if (!node) return markup;
    if (target.kind === "image" && node.tagName === "IMG") {
      if ((node.getAttribute("src") || "") !== target.url) return markup;
      node.setAttribute("src", url);
      node.setAttribute("alt", attachment.alt || "");
      node.removeAttribute("srcset");
      node.removeAttribute("sizes");
      if (node.parentElement?.tagName === "PICTURE") {
        node.parentElement.querySelectorAll("source").forEach((source) => {
          source.setAttribute("srcset", url);
          source.removeAttribute("sizes");
          source.removeAttribute("type");
        });
      }
    } else if (target.kind === "poster" && node.tagName === "VIDEO") {
      node.setAttribute("poster", url);
    } else if (target.kind === "background") {
      node.style.backgroundImage = 'url("' + url.replaceAll("\\", "\\\\").replaceAll('"', '\\"') + '")';
    } else return markup;
    return template.innerHTML;
  }

  // src/scripts/section-editor.js
  (() => {
    const { createElement: h, useState, useRef, useEffect } = wp.element, { BlockControls, InspectorControls, useBlockProps } = wp.blockEditor, { ToolbarGroup, ToolbarButton, PanelBody, TextareaControl, Button } = wp.components;
    function Editor({ attributes, setAttributes }) {
      const [width, setWidth] = useState("100%"), [source, setSource] = useState(false), [version, setVersion] = useState(0), [height, setHeight] = useState(600);
      const frame = useRef(), latest = useRef(attributes.markup);
      latest.current = attributes.markup;
      const token = useRef(Math.random().toString(36).slice(2));
      function chooseMedia(target) {
        const picker = wp.media({ title: target.label, library: { type: "image" }, multiple: false });
        picker.on("select", () => {
          const attachment = picker.state().get("selection").first().toJSON();
          const markup = replaceSectionMedia(latest.current, target, attachment);
          latest.current = markup;
          setAttributes({ markup });
        });
        picker.open();
      }
      useEffect(() => {
        function message(e) {
          if (e.source !== frame.current?.contentWindow || e.data?.token !== token.current) return;
          const m = e.data;
          if (m.type === "height") {
            setHeight(Math.min(1400, Math.max(220, m.height + 30)));
          }
          if (m.type === "update" && typeof m.markup === "string") {
            setAttributes({ markup: m.markup });
          }
          if (m.type === "image") {
            const target = sectionMedia(latest.current, JTS_EDITOR.assets).filter(
              (item) => item.kind === "image"
            )[m.index];
            if (target) chooseMedia(target);
          }
        }
        window.addEventListener("message", message);
        return () => window.removeEventListener("message", message);
      }, []);
      const [doc, setDoc] = useState("");
      useEffect(() => {
        token.current = Math.random().toString(36).slice(2);
        let markup = latest.current.replace(/<script\b[\s\S]*?<\/script>/gi, "");
        const typography = "<style>" + (JTS_EDITOR.typography || "") + "</style>";
        const css = JTS_EDITOR.css.map((file) => '<link rel="stylesheet" href="' + JTS_EDITOR.assets + file + '">').join("");
        const script = `(()=>{const token=${JSON.stringify(token.current)},root=document.querySelector('#section-root');const send=o=>parent.postMessage(Object.assign({token},o),'*');function save(){const copy=root.cloneNode(true);copy.querySelectorAll('[contenteditable]').forEach(e=>e.removeAttribute('contenteditable'));send({type:'update',markup:copy.innerHTML})}root.addEventListener('click',e=>{const img=e.target.closest('img');if(img){e.preventDefault();send({type:'image',index:[...root.querySelectorAll('img')].indexOf(img)});return}const text=e.target.closest('h1,h2,h3,h4,p,figcaption,a,blockquote');if(text){e.preventDefault();text.contentEditable='true';text.focus()}});root.addEventListener('focusout',e=>{if(e.target.isContentEditable){e.target.removeAttribute('contenteditable');save()}});root.addEventListener('keydown',e=>{if(e.target.isContentEditable&&e.key==='Enter'&&!e.shiftKey){e.preventDefault();e.target.blur()}});new ResizeObserver(()=>send({type:'height',height:root.scrollHeight})).observe(root);const cap=root.querySelector('.statement-caption'),first=cap?.querySelector('p:first-child'),link=cap?.querySelector('.text-link');if(first&&link&&link.parentElement!==first){const old=link.parentElement;first.append(link);while(old.lastElementChild?.tagName==='BR')old.lastElementChild.remove()}root.querySelectorAll('a').forEach(a=>a.addEventListener('click',e=>e.preventDefault()));})();`;
        setDoc(
          '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">' + css + typography + '<style>body{padding:0!important;overflow:auto}#section-root{min-height:200px}#section-root [contenteditable=true]{outline:2px dashed #e4ff5e;cursor:text}.hero{min-height:650px}.release-scroll{height:800px!important}.release-stage{position:relative!important}.contact-newsletter{padding:40px 3vw}img{cursor:pointer}a{cursor:text}.jts-editor-shortcode{padding:20px;background:#242424;color:#e4ff5e}</style></head><body><main id="section-root">' + markup + "</main><script>" + script + "<\/script></body></html>"
        );
      }, [attributes.markup, version]);
      return h(
        "div",
        useBlockProps({ className: "jts-editor-section" }),
        h(
          BlockControls,
          {},
          h(
            ToolbarGroup,
            {},
            ["Desktop", "Tablet", "Mobile"].map(
              (n, i) => h(ToolbarButton, { key: n, onClick: () => setWidth(["100%", "768px", "375px"][i]) }, n)
            ),
            h(
              ToolbarButton,
              {
                onClick: () => {
                  if (source) setVersion((v) => v + 1);
                  setSource(!source);
                }
              },
              source ? "Visual preview" : "Edit HTML"
            )
          )
        ),
        h(
          InspectorControls,
          {},
          h(
            PanelBody,
            { title: "Jahson section" },
            h(TextareaControl, {
              label: "Section label",
              value: attributes.label,
              onChange: (label) => setAttributes({ label })
            }),
            h(
              "p",
              {},
              "Change images and backgrounds using the labelled controls above this section preview. Click preview text to edit it. Event, news and product records are edited in their WordPress sections."
            )
          )
        ),
        h("div", { className: "jts-editor-section-label" }, attributes.label),
        h(
          "div",
          { className: "jts-editor-media-controls" },
          h("p", {}, "Section images & backgrounds"),
          ...sectionMedia(attributes.markup, JTS_EDITOR.assets).map(
            (target) => h(
              "div",
              { key: target.kind + ":" + target.path.join("."), className: "jts-editor-media-item" },
              target.url ? h("img", { src: target.url, alt: "", className: "jts-editor-media-thumbnail" }) : null,
              h(
                "div",
                {},
                h("strong", {}, target.label),
                h(
                  Button,
                  { variant: "secondary", onClick: () => chooseMedia(target) },
                  target.kind === "poster" ? "Change video poster" : target.label.includes("background") ? "Change background image" : "Replace image"
                )
              )
            )
          ),
          sectionMedia(attributes.markup, JTS_EDITOR.assets).length ? null : h(
            "p",
            {},
            "This section has no stored image. Product, news and event images are managed in their respective WordPress screens."
          )
        ),
        source ? h(TextareaControl, {
          label: "Section HTML",
          value: attributes.markup,
          onChange: (markup) => setAttributes({ markup }),
          rows: 20
        }) : h(
          "div",
          { style: { maxWidth: width, margin: "0 auto" } },
          h("iframe", {
            ref: frame,
            srcDoc: doc,
            sandbox: "allow-scripts",
            title: attributes.label,
            style: { width: "100%", height: height + "px", border: 0, background: "#101010" }
          })
        )
      );
    }
    wp.blocks.registerBlockType(JTS_EDITOR.block, {
      edit: Editor,
      save: ({ attributes }) => h(wp.element.RawHTML, {}, attributes.markup)
    });
  })();
})();
