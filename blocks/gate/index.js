/**
 * Hidden Content (Email Gate) block: editor UI.
 *
 * Written against the wp.* globals so no build step is required. Block
 * metadata (title, attributes, supports) comes from block.json via the server.
 */
( ( wp ) => {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { InnerBlocks, InspectorControls, useBlockProps, useInnerBlocksProps } = wp.blockEditor;
	const { PanelBody, TextareaControl, Icon } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;

	const TEMPLATE = [
		[ 'core/paragraph', { placeholder: __( 'Add the content visitors unlock by submitting the form…', 'hide-and-catch-email-pro' ) } ],
	];

	registerBlockType( 'hace/gate', {
		edit( { attributes, setAttributes } ) {
			const blockProps = useBlockProps( { className: 'hace-gate-editor' } );
			const innerBlocksProps = useInnerBlocksProps(
				{ className: 'hace-gate-editor__content' },
				{ template: TEMPLATE, templateLock: false }
			);

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Form', 'hide-and-catch-email-pro' ) },
						el( TextareaControl, {
							label: __( 'Text above the form', 'hide-and-catch-email-pro' ),
							help: __( 'Leave empty to use the text from the post’s Hide & Catch Email settings.', 'hide-and-catch-email-pro' ),
							value: attributes.intro,
							onChange: ( intro ) => setAttributes( { intro } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					'div',
					blockProps,
					el(
						'div',
						{ className: 'hace-gate-editor__label' },
						el( Icon, { icon: 'lock', size: 16 } ),
						el( 'span', null, __( 'Hidden until the visitor submits the email form', 'hide-and-catch-email-pro' ) )
					),
					el( 'div', innerBlocksProps )
				)
			);
		},

		save() {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
