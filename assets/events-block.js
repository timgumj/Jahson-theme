(() => {
  // src/scripts/events-block.js
  (() => {
    const { createElement: h } = wp.element;
    const { InspectorControls, useBlockProps } = wp.blockEditor;
    const { PanelBody, RangeControl } = wp.components;
    const ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;
    wp.blocks.registerBlockType(JTS_EVENTS_BLOCK, {
      edit({ attributes, setAttributes }) {
        return h(
          "div",
          useBlockProps(),
          h(
            InspectorControls,
            {},
            h(
              PanelBody,
              { title: "Event list" },
              h(RangeControl, {
                label: "Number of events",
                value: attributes.limit,
                min: 1,
                max: 12,
                onChange: (limit) => setAttributes({ limit })
              })
            )
          ),
          h(ServerSideRender, { block: "jts/event-list", attributes })
        );
      },
      save() {
        return null;
      }
    });
  })();
})();
