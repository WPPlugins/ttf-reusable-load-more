/**
 * Reusable Load More — Gutenberg block (no build step).
 * A dynamic block: it stores only the chosen section id and renders on the
 * server via the shortcode, so it always reflects the section's live settings.
 */
( function ( wp ) {
    if ( ! wp || ! wp.blocks || ! wp.element ) { return; }

    var el               = wp.element.createElement;
    var registerBlock    = wp.blocks.registerBlockType;
    var blockEditor      = wp.blockEditor || wp.editor;
    var components        = wp.components || {};
    var useBlockProps    = blockEditor && blockEditor.useBlockProps ? blockEditor.useBlockProps : function () { return {}; };
    var InspectorControls = blockEditor ? blockEditor.InspectorControls : null;
    var SelectControl    = components.SelectControl;
    var PanelBody        = components.PanelBody;
    var Placeholder      = components.Placeholder;
    var SSR              = wp.serverSideRender;

    var data = window.TTFRLM_BLOCK || { sections: [], label: 'Load More' };

    var options = [ { label: '— Select a section —', value: '' } ].concat(
        ( data.sections || [] ).map( function ( s ) {
            return { label: s.label + ' (' + s.id + ')', value: s.id };
        } )
    );

    registerBlock( 'ttfrlm/load-more', {
        apiVersion: 2,
        title: data.label || 'Load More',
        description: 'Insert a TTF Reusable Load More section by name.',
        icon: 'update',
        category: 'widgets',
        keywords: [ 'load more', 'posts', 'pagination', 'grid' ],
        attributes: { sectionId: { type: 'string', default: '' } },
        supports: { html: false },

        edit: function ( props ) {
            var blockProps = useBlockProps ? useBlockProps() : {};
            var sectionId  = props.attributes.sectionId;

            var picker = SelectControl ? el( SelectControl, {
                label: 'Section',
                value: sectionId,
                options: options,
                onChange: function ( val ) { props.setAttributes( { sectionId: val } ); }
            } ) : null;

            var controls = ( InspectorControls && PanelBody && picker )
                ? el( InspectorControls, {}, el( PanelBody, { title: 'Load More', initialOpen: true }, picker ) )
                : null;

            var preview;
            if ( ! sectionId ) {
                preview = Placeholder
                    ? el( Placeholder, {
                        icon: 'update',
                        label: 'TTF Reusable Load More',
                        instructions: 'Choose a saved section to display.'
                    }, picker )
                    : el( 'p', {}, 'Reusable Load More — choose a section in the sidebar.' );
            } else if ( SSR ) {
                preview = el( SSR, { block: 'ttfrlm/load-more', attributes: { sectionId: sectionId } } );
            } else {
                preview = el( 'p', {}, '[ttfrlm_load_more id="' + sectionId + '"]' );
            }

            return el( 'div', blockProps, controls, preview );
        },

        // Dynamic block — rendered by PHP render_callback.
        save: function () { return null; }
    } );
} )( window.wp );
