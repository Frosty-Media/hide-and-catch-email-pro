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
	const { Button, Notice, PanelBody, TextareaControl, Icon } = wp.components;
	const { useDispatch, useSelect } = wp.data;
	const { createElement: el, Fragment } = wp.element;
	const { __, sprintf } = wp.i18n;

	const BLOCK_NAME = 'hace/gate';

	// The free plugin's "Hide the entire post content" checkbox in its Hide & Catch Email meta box.
	const HIDE_POST_FIELD = 'hace-field-hide';

	const TEMPLATE = [
		[ 'core/paragraph', { placeholder: __( 'Add the content visitors unlock by submitting the form…', 'hide-and-catch-email-pro' ) } ],
	];

	/**
	 * One submission unlocks everything hidden on a post, so the block allows one instance ("multiple": false).
	 * Posts made before that may hold several: explain, and offer to hide the whole post instead.
	 *
	 * @return {Element|null} Notice, or null when the post has one block.
	 */
	const MultipleGatesNotice = () => {
		const count = useSelect( ( select ) => select( 'core/block-editor' ).getGlobalBlockCount( BLOCK_NAME ), [] );
		const { replaceBlocks } = useDispatch( 'core/block-editor' );
		const { createNotice } = useDispatch( 'core/notices' );

		if ( count < 2 ) {
			return null;
		}

		const hidePost = () => {
			const checkbox = document.getElementById( HIDE_POST_FIELD );

			if ( ! checkbox ) {
				createNotice(
					'warning',
					__( 'Open the Hide & Catch Email box below the editor and tick "Hide the entire post content".', 'hide-and-catch-email-pro' ),
					{ type: 'snackbar' }
				);
				return;
			}

			checkbox.checked = true;
			// Keep the content, drop the wrappers: every block's inner blocks take its place.
			const editor = wp.data.select( 'core/block-editor' );
			editor
				.getClientIdsWithDescendants()
				.filter( ( clientId ) => editor.getBlockName( clientId ) === BLOCK_NAME )
				.map( ( clientId ) => editor.getBlock( clientId ) )
				.forEach( ( gate ) => replaceBlocks( gate.clientId, gate.innerBlocks ) );
			createNotice(
				'info',
				__( 'The whole post will be hidden behind the email form once you save it.', 'hide-and-catch-email-pro' ),
				{ type: 'snackbar' }
			);
		};

		return el(
			Notice,
			{ status: 'warning', isDismissible: false, className: 'hace-gate-editor__notice' },
			el(
				'p',
				null,
				sprintf(
					/* translators: %d: number of Hidden Content blocks in the post. */
					__( 'This post has %d Hidden Content blocks, but one submission unlocks all of them, so only one is allowed. Move the hidden sections into this block, or hide the whole post instead.', 'hide-and-catch-email-pro' ),
					count
				)
			),
			el(
				Button,
				{ variant: 'secondary', onClick: hidePost },
				__( 'Hide the whole post instead', 'hide-and-catch-email-pro' )
			)
		);
	};

	registerBlockType( BLOCK_NAME, {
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
						} ),
						el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'One block per post: a submission unlocks everything hidden on the post. To hide several sections, put them all in this block, or hide the whole post in the Hide & Catch Email settings.', 'hide-and-catch-email-pro' )
						)
					)
				),
				el(
					'div',
					blockProps,
					el( MultipleGatesNotice ),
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
