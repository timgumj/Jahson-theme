(() => {
  // src/scripts/section-editor.js
  (() => {
    const { createElement: h, useState, useRef, useEffect } = wp.element, { BlockControls, InspectorControls, useBlockProps } = wp.blockEditor, { ToolbarGroup, ToolbarButton, PanelBody, TextareaControl } = wp.components;
    function Editor({ attributes, setAttributes }) {
      const [width, setWidth] = useState("100%"), [source, setSource] = useState(false), [version, setVersion] = useState(0), [height, setHeight] = useState(600);
      const frame = useRef(), latest = useRef(attributes.markup);
      latest.current = attributes.markup;
      const token = useRef(Math.random().toString(36).slice(2));
      useEffect(() => {
        function message(e) {
          if (e.source !== frame.current?.contentWindow || e.data?.token !== token.current) return;
          const m = e.data;
          if (m.type === "height") {
            setHeight(Math.min(1400, Math.max(220, m.height + 30)));
          }
          if (m.type === "update") {
            setAttributes({ markup: m.markup });
          }
          if (m.type === "image") {
            const picker = wp.media({
              title: "Replace Jahson image",
              library: { type: "image" },
              multiple: false
            });
            picker.on("select", () => {
              const img = picker.state().get("selection").first().toJSON();
              frame.current?.contentWindow.postMessage(
                {
                  type: "replace-image",
                  token: token.current,
                  index: m.index,
                  url: img.url,
                  alt: img.alt || ""
                },
                "*"
              );
            });
            picker.open();
          }
        }
        window.addEventListener("message", message);
        return () => window.removeEventListener("message", message);
      }, []);
      const [doc, setDoc] = useState("");
      useEffect(() => {
        let markup = latest.current.replace(/<script\b[\s\S]*?<\/script>/gi, "");
        const typography = "<style>" + (JTS_EDITOR.typography || "") + "</style>";
        const css = JTS_EDITOR.css.map((file) => '<link rel="stylesheet" href="' + JTS_EDITOR.assets + file + '">').join("");
        const script = `(()=>{const token=${JSON.stringify(token.current)},root=document.querySelector('#section-root');const send=o=>parent.postMessage(Object.assign({token},o),'*');function save(){const copy=root.cloneNode(true);copy.querySelectorAll('[contenteditable]').forEach(e=>e.removeAttribute('contenteditable'));send({type:'update',markup:copy.innerHTML})}root.addEventListener('click',e=>{const img=e.target.closest('img');if(img){e.preventDefault();send({type:'image',index:[...root.querySelectorAll('img')].indexOf(img)});return}const text=e.target.closest('h1,h2,h3,h4,p,figcaption,a,blockquote');if(text){e.preventDefault();text.contentEditable='true';text.focus()}});root.addEventListener('focusout',e=>{if(e.target.isContentEditable){e.target.removeAttribute('contenteditable');save()}});root.addEventListener('keydown',e=>{if(e.target.isContentEditable&&e.key==='Enter'&&!e.shiftKey){e.preventDefault();e.target.blur()}});addEventListener('message',e=>{if(e.source!==parent||e.data.token!==token)return;const m=e.data;if(m.type==='replace-image'){const img=root.querySelectorAll('img')[m.index];if(img){img.src=m.url;img.alt=m.alt;img.removeAttribute('srcset');save()}}});new ResizeObserver(()=>send({type:'height',height:root.scrollHeight})).observe(root);const cap=root.querySelector('.statement-caption'),first=cap?.querySelector('p:first-child'),link=cap?.querySelector('.text-link');if(first&&link&&link.parentElement!==first){const old=link.parentElement;first.append(link);while(old.lastElementChild?.tagName==='BR')old.lastElementChild.remove()}root.querySelectorAll('a').forEach(a=>a.addEventListener('click',e=>e.preventDefault()));})();`;
        setDoc(
          '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">' + css + typography + '<style>body{padding:0!important;overflow:auto}#section-root{min-height:200px}#section-root [contenteditable=true]{outline:2px dashed #e4ff5e;cursor:text}.hero{min-height:650px}.release-scroll{height:800px!important}.release-stage{position:relative!important}.contact-newsletter{padding:40px 3vw}img{cursor:pointer}a{cursor:text}.jts-editor-shortcode{padding:20px;background:#242424;color:#e4ff5e}</style></head><body><main id="section-root">' + markup + "</main><script>" + script + "<\/script></body></html>"
        );
      }, [version]);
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
              "Click text in the preview to edit it. Click an image to select a replacement from Media. Dynamic event, news and product lists are edited in their WordPress sections."
            )
          )
        ),
        h("div", { className: "jts-editor-section-label" }, attributes.label),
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
