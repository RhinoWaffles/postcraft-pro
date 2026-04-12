/**
 * PostCraft Pro — Admin JavaScript
 * Vanilla JS only. No jQuery dependency.
 */
/* global pcpData */

( function () {
	'use strict';

	// ============================================================
	// Helpers
	// ============================================================

	/**
	 * Show a toast notification.
	 *
	 * @param {string} message   Message text.
	 * @param {'success'|'error'} type Message type.
	 */
	function pcpToast( message, type ) {
		type = type || 'success';
		const toast = document.getElementById( 'pcp-toast' );
		if ( ! toast ) return;

		const icon = 'success' === type ? 'dashicons-yes-alt' : 'dashicons-warning';
		const msg  = document.createElement( 'div' );
		msg.className = 'pcp-toast-msg pcp-toast-msg--' + type;
		msg.innerHTML  = '<span class="dashicons ' + icon + '"></span><span>' + escHtml( message ) + '</span>';
		toast.appendChild( msg );

		setTimeout( function () {
			msg.style.animation = 'pcp-toast-out 0.25s ease forwards';
			setTimeout( function () {
				if ( msg.parentNode ) {
					msg.parentNode.removeChild( msg );
				}
			}, 260 );
		}, 4000 );
	}

	/**
	 * Escape HTML entities.
	 *
	 * @param {string} str Raw string.
	 * @return {string} Escaped string.
	 */
	function escHtml( str ) {
		const d = document.createElement( 'div' );
		d.appendChild( document.createTextNode( String( str ) ) );
		return d.innerHTML;
	}

	/**
	 * Perform an AJAX request via wp_remote_post equivalent (admin-ajax.php).
	 *
	 * @param {string}   action   WP ajax action.
	 * @param {Object}   data     Additional POST data.
	 * @param {Function} onDone   Callback with (response) once done.
	 * @param {Function} onFail   Optional callback with (errorMsg) on network failure.
	 */
	function pcpAjax( action, data, onDone, onFail ) {
		const body = new FormData();
		body.append( 'action', action );
		for ( const key in data ) {
			if ( Object.prototype.hasOwnProperty.call( data, key ) ) {
				body.append( key, data[ key ] );
			}
		}

		fetch( pcpData.ajaxUrl, {
			method: 'POST',
			body: body,
			credentials: 'same-origin',
		} )
			.then( function ( res ) {
				return res.json();
			} )
			.then( function ( json ) {
				onDone( json );
			} )
			.catch( function ( err ) {
				if ( onFail ) {
					onFail( err.message || 'Network error' );
				} else {
					pcpToast( err.message || 'Network error', 'error' );
				}
			} );
	}

	/**
	 * Set button loading state.
	 *
	 * @param {HTMLElement} btn     Button element.
	 * @param {boolean}     loading True to show loading state.
	 * @param {string}      label   Label to show when loading.
	 */
	function setButtonLoading( btn, loading, label ) {
		if ( loading ) {
			btn.disabled = true;
			btn.dataset.origText = btn.innerHTML;
			btn.innerHTML = '<span class="pcp-spinner" aria-hidden="true"></span> ' + escHtml( label );
		} else {
			btn.disabled = false;
			btn.innerHTML = btn.dataset.origText || btn.innerHTML;
		}
	}

	// ============================================================
	// Tab Switching
	// ============================================================
	function initTabs() {
		const tabNav = document.getElementById( 'pcp-tabs' );
		if ( ! tabNav ) return;

		const tabs    = tabNav.querySelectorAll( '.nav-tab' );
		const panels  = document.querySelectorAll( '.pcp-tab-panel' );

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				const target = tab.dataset.tab;

				tabs.forEach( function ( t ) {
					t.classList.remove( 'nav-tab-active' );
				} );
				panels.forEach( function ( p ) {
					p.classList.remove( 'pcp-tab-panel--active' );
				} );

				tab.classList.add( 'nav-tab-active' );
				const panel = document.getElementById( 'pcp-tab-' + target );
				if ( panel ) {
					panel.classList.add( 'pcp-tab-panel--active' );
				}
			} );
		} );
	}

	// ============================================================
	// Templates Tab: Install
	// ============================================================
	function initTemplateInstall() {
		document.addEventListener( 'click', function ( e ) {
			const btn = e.target.closest( '.pcp-btn-install' );
			if ( ! btn ) return;

			const slug = btn.dataset.template;
			const name = btn.dataset.name;

			setButtonLoading( btn, true, pcpData.i18n.installing );

			pcpAjax(
				'pcp_install_template',
				{
					nonce: pcpData.nonces.installTemplate,
					template_slug: slug,
				},
				function ( res ) {
					setButtonLoading( btn, false );
					if ( res.success ) {
						pcpToast( res.data.message, 'success' );
						// Update button to "Installed" state.
						btn.classList.remove( 'pcp-btn-install' );
						btn.classList.add( 'pcp-btn-installed', 'button-disabled' );
						btn.disabled = true;
						btn.innerHTML = '<span class="dashicons dashicons-yes"></span> ' + pcpData.i18n.installing.replace( '…', '' );
						btn.textContent = ''; // clear, then rebuild
						const icon = document.createElement( 'span' );
						icon.className = 'dashicons dashicons-yes';
						btn.innerHTML = '';
						btn.appendChild( icon );
						btn.appendChild( document.createTextNode( ' Installed' ) );
						// Mark card as installed.
						const card = btn.closest( '.pcp-template-card' );
						if ( card ) {
							card.classList.add( 'pcp-template-card--installed' );
						}
					} else {
						pcpToast( res.data.message, 'error' );
					}
				},
				function ( errMsg ) {
					setButtonLoading( btn, false );
					pcpToast( errMsg, 'error' );
				}
			);
		} );
	}

	// ============================================================
	// AI Generator Tab — multi-provider
	// ============================================================
	var pcpAiDefinition  = null;
	var pcpActiveProvider = document.querySelector( '.pcp-provider-tab--active' )
		? document.querySelector( '.pcp-provider-tab--active' ).dataset.provider
		: 'claude';

	function initAiGenerator() {

		// Provider tab switching
		document.addEventListener( 'click', function ( e ) {
			var tab = e.target.closest( '.pcp-provider-tab' );
			if ( ! tab ) return;

			var provider = tab.dataset.provider;
			pcpActiveProvider = provider;

			// Update active tab
			document.querySelectorAll( '.pcp-provider-tab' ).forEach( function ( t ) {
				t.classList.remove( 'pcp-provider-tab--active' );
			} );
			tab.classList.add( 'pcp-provider-tab--active' );

			// Show correct key panel
			document.querySelectorAll( '.pcp-provider-key-panel' ).forEach( function ( p ) {
				p.style.display = 'none';
			} );
			var panel = document.getElementById( 'pcp-key-panel-' + provider );
			if ( panel ) panel.style.display = 'block';

			// Update label next to Generate button
			var labelMap = { claude: 'Claude', openai: 'OpenAI', gemini: 'Gemini', openrouter: 'OpenRouter' };
			var lbl = document.getElementById( 'pcp-active-provider-label' );
			if ( lbl ) lbl.textContent = 'Using ' + ( labelMap[ provider ] || provider );
		} );

		// Save API key (any provider)
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.pcp-save-key-btn' );
			if ( ! btn ) return;

			var provider  = btn.dataset.provider;
			var input     = document.getElementById( 'pcp-api-key-' + provider );
			var api_key   = input ? input.value.trim() : '';
			var extraData = {};

			// For OpenRouter, also send the model string.
			if ( provider === 'openrouter' ) {
				var modelInput = document.getElementById( 'pcp-openrouter-model' );
				if ( modelInput ) extraData.openrouter_model = modelInput.value.trim();
			}

			setButtonLoading( btn, true, pcpData.i18n.saving );

			pcpAjax(
				'pcp_save_api_key',
				Object.assign( { nonce: pcpData.nonces.saveApiKey, provider: provider, api_key: api_key }, extraData ),
				function ( res ) {
					setButtonLoading( btn, false );
					pcpToast( res.data.message, res.success ? 'success' : 'error' );
					if ( res.success ) {
						// Add green dot to tab
						var tab = document.querySelector( '.pcp-provider-tab[data-provider="' + provider + '"]' );
						if ( tab && ! tab.querySelector( '.pcp-provider-tab-dot' ) ) {
							var dot = document.createElement( 'span' );
							dot.className = 'pcp-provider-tab-dot';
							dot.textContent = '●';
							tab.appendChild( dot );
						}
					}
				},
				function ( errMsg ) {
					setButtonLoading( btn, false );
					pcpToast( errMsg, 'error' );
				}
			);
		} );

		// Generate CPT
		var generateBtn = document.getElementById( 'pcp-generate-btn' );
		var spinner     = document.getElementById( 'pcp-generate-spinner' );

		if ( generateBtn ) {
			generateBtn.addEventListener( 'click', function () {
				var desc = ( document.getElementById( 'pcp-description' ) || {} ).value;
				if ( ! desc || ! desc.trim() ) {
					pcpToast( 'Please enter a description first.', 'error' );
					return;
				}

				setButtonLoading( generateBtn, true, pcpData.i18n.generating );
				if ( spinner ) spinner.style.display = 'inline-block';
				hidePreview();

				pcpAjax(
					'pcp_generate_cpt',
					{ nonce: pcpData.nonces.generateCpt, description: desc.trim(), provider: pcpActiveProvider },
					function ( res ) {
						setButtonLoading( generateBtn, false );
						if ( spinner ) spinner.style.display = 'none';
						if ( res.success ) {
							pcpAiDefinition = res.data.definition;
							showPreview( pcpAiDefinition );
						} else {
							pcpToast( res.data.message, 'error' );
						}
					},
					function ( errMsg ) {
						setButtonLoading( generateBtn, false );
						if ( spinner ) spinner.style.display = 'none';
						pcpToast( errMsg, 'error' );
					}
				);
			} );
		}

		// Install AI CPT
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '#pcp-install-ai-cpt' ) ) return;
			if ( ! pcpAiDefinition ) return;

			var installBtn = document.getElementById( 'pcp-install-ai-cpt' );
			setButtonLoading( installBtn, true, pcpData.i18n.installing );

			pcpAjax(
				'pcp_install_ai_cpt',
				{ nonce: pcpData.nonces.installAiCpt, definition: JSON.stringify( pcpAiDefinition ) },
				function ( res ) {
					setButtonLoading( installBtn, false );
					if ( res.success ) {
						pcpToast( res.data.message, 'success' );
						hidePreview();
						pcpAiDefinition = null;
						var descArea = document.getElementById( 'pcp-description' );
						if ( descArea ) descArea.value = '';
					} else {
						pcpToast( res.data.message, 'error' );
					}
				},
				function ( errMsg ) {
					setButtonLoading( installBtn, false );
					pcpToast( errMsg, 'error' );
				}
			);
		} );

		// Discard preview
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '#pcp-discard-preview' ) ) {
				hidePreview();
				pcpAiDefinition = null;
			}
		} );
	}

	/**
	 * Show the AI preview panel.
	 *
	 * @param {Object} def CPT definition.
	 */
	function showPreview( def ) {
		const panel = document.getElementById( 'pcp-preview-panel' );
		if ( ! panel ) return;

		const setEl = function ( id, text ) {
			const el = document.getElementById( id );
			if ( el ) el.textContent = text || '';
		};

		setEl( 'pcp-preview-name', ( def.cpt_name || '' ) + ' / ' + ( def.cpt_plural || '' ) );
		setEl( 'pcp-preview-slug', def.cpt_slug || '' );
		setEl( 'pcp-preview-desc', def.cpt_description || '' );

		const tbody = document.getElementById( 'pcp-preview-fields' );
		if ( tbody ) {
			tbody.innerHTML = '';
			const fields = def.fields || [];
			fields.forEach( function ( field ) {
				const tr = document.createElement( 'tr' );
				var typeBadgeClass = field.type === 'repeater' ? 'pcp-type-badge pcp-type-badge--repeater' : 'pcp-type-badge';
				tr.innerHTML =
					'<td>' + escHtml( field.label || '' ) + '</td>' +
					'<td><code>' + escHtml( field.name || '' ) + '</code></td>' +
					'<td><span class="' + typeBadgeClass + '">' + escHtml( field.type || '' ) + '</span></td>' +
					'<td>' + ( field.required
						? '<span class="dashicons dashicons-yes pcp-required-yes"></span>'
						: '<span class="dashicons dashicons-minus pcp-required-no"></span>' ) + '</td>';
				tbody.appendChild( tr );
				if ( field.type === 'repeater' && field.sub_fields && field.sub_fields.length ) {
					var subTr = document.createElement( 'tr' );
					subTr.className = 'pcp-preview-subfields-row';
					subTr.innerHTML = '<td colspan="4"><div class="pcp-preview-subfields">' +
						'<span class="pcp-preview-subfields-label">↳ Sub-fields:</span> ' +
						field.sub_fields.map( function( s ) {
							return '<span class="pcp-subfield-chip">' + escHtml( s.label || s.name ) + ' <em>(' + escHtml( s.type ) + ')</em></span>';
						} ).join( ' ' ) + '</div></td>';
					tbody.appendChild( subTr );
				}
			} );
		}

		panel.style.display = 'block';
		panel.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	/**
	 * Hide the AI preview panel.
	 */
	function hidePreview() {
		const panel = document.getElementById( 'pcp-preview-panel' );
		if ( panel ) panel.style.display = 'none';
	}

	// ============================================================
	// Manage Tab: Edit Fields Modal
	// ============================================================
	var pcpEditingSlug = null;
	var pcpFieldTypes  = ['text','textarea','number','email','url','date','select','true_false','image','file','wysiwyg','repeater'];
	var pcpSubFieldTypes = ['text','textarea','number','email','url','date','select','true_false','image'];

	function initEditFields() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.pcp-btn-edit-fields' );
			if ( ! btn ) return;

			pcpEditingSlug = btn.dataset.slug;
			var name       = btn.dataset.name;
			var fields     = JSON.parse( btn.dataset.fields || '[]' );

			document.getElementById( 'pcp-edit-fields-title' ).textContent = 'Edit Fields — ' + name;
			renderFieldsEditor( fields );
			document.getElementById( 'pcp-edit-fields-modal' ).style.display = 'flex';
		} );

		// Close modal
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '#pcp-close-fields-modal' ) || e.target.closest( '#pcp-cancel-fields-modal' ) ) {
				document.getElementById( 'pcp-edit-fields-modal' ).style.display = 'none';
			}
		} );

		// Add top-level field row
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '#pcp-add-field-row' ) ) return;
			var tbody = document.getElementById( 'pcp-fields-editor-body' );
			tbody.appendChild( buildFieldRow( { label: '', name: '', type: 'text', required: false } ) );
		} );

		// Remove top-level field row
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.pcp-remove-field-row' );
			if ( btn ) btn.closest( 'tr' ).remove();
		} );

		// Show/hide sub-fields panel when type changes to/from repeater
		document.addEventListener( 'change', function ( e ) {
			var sel = e.target.closest( '.pcp-field-type' );
			if ( ! sel ) return;
			var tr = sel.closest( 'tr' );
			if ( ! tr ) return;
			var subRow = tr.nextElementSibling;
			if ( subRow && subRow.classList.contains( 'pcp-subfields-row' ) ) {
				subRow.style.display = sel.value === 'repeater' ? 'table-row' : 'none';
			}
		} );

		// Add sub-field row
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.pcp-add-subfield-row' );
			if ( ! btn ) return;
			var tbody = btn.closest( '.pcp-subfields-panel' ).querySelector( '.pcp-subfields-tbody' );
			tbody.appendChild( buildSubFieldRow( { label: '', name: '', type: 'text' } ) );
		} );

		// Remove sub-field row
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.pcp-remove-subfield-row' );
			if ( btn ) btn.closest( 'tr' ).remove();
		} );

		// Save fields
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '#pcp-save-fields' ) ) return;
			var saveBtn = document.getElementById( 'pcp-save-fields' );
			var fields  = collectFieldRows();

			setButtonLoading( saveBtn, true, pcpData.i18n.saving );

			pcpAjax(
				'pcp_update_fields',
				{
					nonce:    pcpData.nonces.updateFields,
					cpt_slug: pcpEditingSlug,
					fields:   JSON.stringify( fields ),
				},
				function ( res ) {
					setButtonLoading( saveBtn, false );
					pcpToast( res.data.message, res.success ? 'success' : 'error' );
					if ( res.success ) {
						document.getElementById( 'pcp-edit-fields-modal' ).style.display = 'none';
						var editBtn = document.querySelector( '.pcp-btn-edit-fields[data-slug="' + pcpEditingSlug + '"]' );
						if ( editBtn ) editBtn.dataset.fields = JSON.stringify( fields );
					}
				},
				function ( errMsg ) {
					setButtonLoading( saveBtn, false );
					pcpToast( errMsg, 'error' );
				}
			);
		} );
	}

	function buildTypeSelect( types, selectedType, cssClass ) {
		return '<select class="' + cssClass + '">' +
			types.map( function ( t ) {
				return '<option value="' + t + '"' + ( t === selectedType ? ' selected' : '' ) + '>' + t + '</option>';
			} ).join( '' ) +
		'</select>';
	}

	function buildSubFieldRow( sub ) {
		var tr = document.createElement( 'tr' );
		tr.innerHTML =
			'<td><input type="text" class="pcp-sub-label" value="' + escHtml( sub.label || '' ) + '" placeholder="Label" style="width:100%"></td>' +
			'<td><input type="text" class="pcp-sub-name"  value="' + escHtml( sub.name  || '' ) + '" placeholder="field_name" style="width:100%"></td>' +
			'<td>' + buildTypeSelect( pcpSubFieldTypes, sub.type || 'text', 'pcp-sub-type' ) + '</td>' +
			'<td><button type="button" class="button button-small pcp-remove-subfield-row" title="Remove sub-field"><span class="dashicons dashicons-trash"></span></button></td>';
		return tr;
	}

	function buildSubFieldsPanel( subFields ) {
		var panel = document.createElement( 'div' );
		panel.className = 'pcp-subfields-panel';
		panel.innerHTML =
			'<p class="pcp-subfields-label"><span class="dashicons dashicons-list-view"></span> Sub-fields (Repeater rows)</p>' +
			'<table class="widefat striped pcp-subfields-table">' +
				'<thead><tr>' +
					'<th>Label</th><th>Name</th><th>Type</th><th></th>' +
				'</tr></thead>' +
				'<tbody class="pcp-subfields-tbody"></tbody>' +
			'</table>' +
			'<button type="button" class="button button-small pcp-add-subfield-row" style="margin-top:6px">' +
				'<span class="dashicons dashicons-plus-alt2"></span> Add Sub-field' +
			'</button>';

		var tbody = panel.querySelector( '.pcp-subfields-tbody' );
		( subFields || [] ).forEach( function ( sub ) {
			tbody.appendChild( buildSubFieldRow( sub ) );
		} );

		return panel;
	}

	function buildFieldRow( field ) {
		var isRepeater = field.type === 'repeater';

		// Main field row
		var tr = document.createElement( 'tr' );
		tr.innerHTML =
			'<td><input type="text" class="pcp-field-label" value="' + escHtml( field.label || '' ) + '" placeholder="Label" style="width:100%"></td>' +
			'<td><input type="text" class="pcp-field-name"  value="' + escHtml( field.name  || '' ) + '" placeholder="field_name" style="width:100%"></td>' +
			'<td>' + buildTypeSelect( pcpFieldTypes, field.type || 'text', 'pcp-field-type' ) + '</td>' +
			'<td style="text-align:center"><input type="checkbox" class="pcp-field-required"' + ( field.required ? ' checked' : '' ) + '></td>' +
			'<td><button type="button" class="button button-small pcp-remove-field-row" title="Remove"><span class="dashicons dashicons-trash"></span></button></td>';

		// Sub-fields row (hidden unless repeater)
		var subTr = document.createElement( 'tr' );
		subTr.className = 'pcp-subfields-row';
		subTr.style.display = isRepeater ? 'table-row' : 'none';
		var subTd = document.createElement( 'td' );
		subTd.colSpan = 5;
		subTd.className = 'pcp-subfields-cell';
		subTd.appendChild( buildSubFieldsPanel( field.sub_fields || [] ) );
		subTr.appendChild( subTd );

		// Return as a fragment so both rows go in together
		var frag = document.createDocumentFragment();
		frag.appendChild( tr );
		frag.appendChild( subTr );
		return frag;
	}

	function renderFieldsEditor( fields ) {
		var tbody = document.getElementById( 'pcp-fields-editor-body' );
		tbody.innerHTML = '';
		fields.forEach( function ( field ) {
			tbody.appendChild( buildFieldRow( field ) );
		} );
	}

	function collectSubFieldRows( subTbody ) {
		var subs = [];
		subTbody.querySelectorAll( 'tr' ).forEach( function ( row ) {
			var label = row.querySelector( '.pcp-sub-label' ).value.trim();
			var name  = row.querySelector( '.pcp-sub-name'  ).value.trim().toLowerCase().replace( /\s+/g, '_' );
			var type  = row.querySelector( '.pcp-sub-type'  ).value;
			if ( label && name ) {
				subs.push( { label: label, name: name, type: type, key: 'field_pcp_' + pcpEditingSlug + '_sub_' + name } );
			}
		} );
		return subs;
	}

	function collectFieldRows() {
		var fields = [];
		// Walk only direct children of the editor tbody that are NOT subfield rows
		var rows = document.querySelectorAll( '#pcp-fields-editor-body tr:not(.pcp-subfields-row)' );
		rows.forEach( function ( tr ) {
			var label    = tr.querySelector( '.pcp-field-label' ).value.trim();
			var name     = tr.querySelector( '.pcp-field-name'  ).value.trim().toLowerCase().replace( /\s+/g, '_' );
			var type     = tr.querySelector( '.pcp-field-type'  ).value;
			var required = tr.querySelector( '.pcp-field-required' ).checked;

			if ( ! label || ! name ) return;

			var fieldDef = {
				key:           'field_pcp_' + pcpEditingSlug + '_' + name,
				label:         label,
				name:          name,
				type:          type,
				required:      required,
				default_value: '',
			};

			if ( type === 'repeater' ) {
				var subRow   = tr.nextElementSibling;
				var subTbody = subRow && subRow.classList.contains( 'pcp-subfields-row' )
					? subRow.querySelector( '.pcp-subfields-tbody' )
					: null;
				fieldDef.sub_fields = subTbody ? collectSubFieldRows( subTbody ) : [];
			}

			fields.push( fieldDef );
		} );
		return fields;
	}

	// ============================================================
	// Manage Tab: Edit Taxonomies Modal
	// ============================================================
	var pcpEditingTaxSlug = null;

	function initEditTaxonomies() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.pcp-btn-edit-taxonomies' );
			if ( ! btn ) return;

			pcpEditingTaxSlug = btn.dataset.slug;
			var name          = btn.dataset.name;
			var taxonomies    = JSON.parse( btn.dataset.taxonomies || '[]' );

			document.getElementById( 'pcp-edit-taxonomies-title' ).textContent = 'Taxonomies — ' + name;
			renderTaxonomiesEditor( taxonomies );
			document.getElementById( 'pcp-edit-taxonomies-modal' ).style.display = 'flex';
		} );

		// Close
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '#pcp-close-taxonomies-modal' ) || e.target.closest( '#pcp-cancel-taxonomies-modal' ) ) {
				document.getElementById( 'pcp-edit-taxonomies-modal' ).style.display = 'none';
			}
		} );

		// Add row
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '#pcp-add-taxonomy-row' ) ) return;
			var tbody = document.getElementById( 'pcp-taxonomies-editor-body' );
			tbody.appendChild( buildTaxRow( { slug: '', singular: '', plural: '', hierarchical: true } ) );
		} );

		// Remove row
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.pcp-remove-tax-row' );
			if ( btn ) btn.closest( 'tr' ).remove();
		} );

		// Save
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '#pcp-save-taxonomies' ) ) return;
			var saveBtn    = document.getElementById( 'pcp-save-taxonomies' );
			var taxonomies = collectTaxRows();

			setButtonLoading( saveBtn, true, pcpData.i18n.saving );

			pcpAjax(
				'pcp_update_taxonomies',
				{
					nonce:      pcpData.nonces.updateTaxonomies,
					cpt_slug:   pcpEditingTaxSlug,
					taxonomies: JSON.stringify( taxonomies ),
				},
				function ( res ) {
					setButtonLoading( saveBtn, false );
					pcpToast( res.data.message, res.success ? 'success' : 'error' );
					if ( res.success ) {
						document.getElementById( 'pcp-edit-taxonomies-modal' ).style.display = 'none';
						var editBtn = document.querySelector( '.pcp-btn-edit-taxonomies[data-slug="' + pcpEditingTaxSlug + '"]' );
						if ( editBtn ) editBtn.dataset.taxonomies = JSON.stringify( taxonomies );
					}
				},
				function ( errMsg ) {
					setButtonLoading( saveBtn, false );
					pcpToast( errMsg, 'error' );
				}
			);
		} );
	}

	function buildTaxRow( tax ) {
		var tr = document.createElement( 'tr' );
		tr.innerHTML =
			'<td><input type="text" class="pcp-tax-slug" value="' + escHtml( tax.slug || '' ) + '" placeholder="genre" style="width:100%"></td>' +
			'<td><input type="text" class="pcp-tax-singular" value="' + escHtml( tax.singular || '' ) + '" placeholder="Genre" style="width:100%"></td>' +
			'<td><input type="text" class="pcp-tax-plural" value="' + escHtml( tax.plural || '' ) + '" placeholder="Genres" style="width:100%"></td>' +
			'<td style="text-align:center"><input type="checkbox" class="pcp-tax-hierarchical"' + ( tax.hierarchical ? ' checked' : '' ) + '></td>' +
			'<td><button type="button" class="button button-small pcp-remove-tax-row" title="Remove"><span class="dashicons dashicons-trash"></span></button></td>';
		return tr;
	}

	function renderTaxonomiesEditor( taxonomies ) {
		var tbody = document.getElementById( 'pcp-taxonomies-editor-body' );
		tbody.innerHTML = '';
		if ( taxonomies.length === 0 ) {
			// Start with one blank row if none exist
			tbody.appendChild( buildTaxRow( { slug: '', singular: '', plural: '', hierarchical: true } ) );
		} else {
			taxonomies.forEach( function ( tax ) {
				tbody.appendChild( buildTaxRow( tax ) );
			} );
		}
	}

	function collectTaxRows() {
		var rows       = document.querySelectorAll( '#pcp-taxonomies-editor-body tr' );
		var taxonomies = [];
		rows.forEach( function ( row ) {
			var slug         = row.querySelector( '.pcp-tax-slug' ).value.trim().toLowerCase().replace( /\s+/g, '_' );
			var singular     = row.querySelector( '.pcp-tax-singular' ).value.trim();
			var plural       = row.querySelector( '.pcp-tax-plural' ).value.trim();
			var hierarchical = row.querySelector( '.pcp-tax-hierarchical' ).checked;

			if ( slug && singular ) {
				taxonomies.push( { slug, singular, plural: plural || singular + 's', hierarchical } );
			}
		} );
		return taxonomies;
	}

	// ============================================================
	// Manage Tab: View Fields Accordion (kept for backwards compat)
	// ============================================================
	function initManage() {
		document.addEventListener( 'click', function ( e ) {
			const btn = e.target.closest( '.pcp-btn-view-fields' );
			if ( ! btn ) return;

			const slug     = btn.dataset.slug;
			const accordion = document.getElementById( 'pcp-fields-' + slug );
			if ( ! accordion ) return;

			const isOpen = accordion.style.display !== 'none';
			accordion.style.display = isOpen ? 'none' : 'table-row';
			btn.querySelector( '.dashicons' ).className = isOpen
				? 'dashicons dashicons-visibility'
				: 'dashicons dashicons-hidden';
			btn.childNodes[ btn.childNodes.length - 1 ].textContent = isOpen
				? ' ' + pcpData.i18n.viewFields
				: ' ' + pcpData.i18n.hideFields;
		} );

		// Uninstall.
		document.addEventListener( 'click', function ( e ) {
			const btn = e.target.closest( '.pcp-btn-uninstall' );
			if ( ! btn ) return;

			const slug = btn.dataset.slug;
			const name = btn.dataset.name;

			if ( ! window.confirm( pcpData.i18n.confirmUninstall + '\n\n' + name ) ) {
				return;
			}

			setButtonLoading( btn, true, pcpData.i18n.uninstalling );

			pcpAjax(
				'pcp_uninstall_cpt',
				{
					nonce: pcpData.nonces.uninstallCpt,
					cpt_slug: slug,
				},
				function ( res ) {
					if ( res.success ) {
						pcpToast( res.data.message, 'success' );
						// Remove the row(s) from the table.
						const row        = btn.closest( '.pcp-manage-row' );
						const accordion  = document.getElementById( 'pcp-fields-' + slug );
						if ( row ) row.remove();
						if ( accordion ) accordion.remove();
					} else {
						setButtonLoading( btn, false );
						pcpToast( res.data.message, 'error' );
					}
				},
				function ( errMsg ) {
					setButtonLoading( btn, false );
					pcpToast( errMsg, 'error' );
				}
			);
		} );
	}

	// ============================================================
	// Import CSV Tab
	// ============================================================
	var pcpCsvDefinition = null;
	var pcpCsvKey        = null;
	var pcpCsvRowCount   = 0;

	function initCsvImport() {
		var fileInput   = document.getElementById( 'pcp-csv-file' );
		var analyseBtn  = document.getElementById( 'pcp-analyse-csv-btn' );
		var fileInfo    = document.getElementById( 'pcp-csv-file-info' );

		if ( fileInput ) {
			fileInput.addEventListener( 'change', function () {
				var file = fileInput.files[0];
				if ( file ) {
					analyseBtn.disabled = false;
					fileInfo.textContent = file.name + ' (' + ( file.size / 1024 ).toFixed( 1 ) + ' KB)';
					fileInfo.style.display = 'block';
				} else {
					analyseBtn.disabled = true;
					fileInfo.style.display = 'none';
				}
			} );
		}

		if ( analyseBtn ) {
			analyseBtn.addEventListener( 'click', function () {
				var file = fileInput ? fileInput.files[0] : null;
				if ( ! file ) {
					pcpToast( 'Please select a CSV file first.', 'error' );
					return;
				}

				setButtonLoading( analyseBtn, true, pcpData.i18n.analysing );
				hideCsvPreview();

				var formData = new FormData();
				formData.append( 'action', 'pcp_analyse_csv' );
				formData.append( 'nonce', pcpData.nonces.analyseCsv );
				formData.append( 'csv_file', file );

				fetch( pcpData.ajaxUrl, {
					method: 'POST',
					body: formData,
					credentials: 'same-origin',
				} )
					.then( function ( res ) { return res.json(); } )
					.then( function ( json ) {
						setButtonLoading( analyseBtn, false );
						if ( json.success ) {
							pcpCsvDefinition = json.data.definition;
							pcpCsvKey        = json.data.csv_key;
							pcpCsvRowCount   = json.data.row_count;
							showCsvPreview( pcpCsvDefinition, pcpCsvRowCount );
						} else {
							pcpToast( json.data.message, 'error' );
						}
					} )
					.catch( function ( err ) {
						setButtonLoading( analyseBtn, false );
						pcpToast( err.message || 'Network error', 'error' );
					} );
			} );
		}

		// Install CSV CPT.
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '#pcp-install-csv-cpt' ) ) return;
			if ( ! pcpCsvDefinition ) return;

			var installBtn = document.getElementById( 'pcp-install-csv-cpt' );
			setButtonLoading( installBtn, true, pcpData.i18n.importing );

			pcpAjax(
				'pcp_install_csv_cpt',
				{
					nonce:      pcpData.nonces.installCsvCpt,
					definition: JSON.stringify( pcpCsvDefinition ),
					csv_key:    pcpCsvKey || '',
				},
				function ( res ) {
					setButtonLoading( installBtn, false );
					if ( res.success ) {
						pcpToast( res.data.message, 'success' );
						hideCsvPreview();
						pcpCsvDefinition = null;
						pcpCsvKey        = null;
						if ( fileInput ) fileInput.value = '';
						if ( fileInfo )  fileInfo.style.display = 'none';
						if ( analyseBtn ) analyseBtn.disabled = true;
					} else {
						pcpToast( res.data.message, 'error' );
					}
				},
				function ( errMsg ) {
					setButtonLoading( installBtn, false );
					pcpToast( errMsg, 'error' );
				}
			);
		} );

		// Discard CSV preview.
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '#pcp-discard-csv-preview' ) ) {
				hideCsvPreview();
				pcpCsvDefinition = null;
				pcpCsvKey        = null;
			}
		} );
	}

	function showCsvPreview( def, rowCount ) {
		var panel = document.getElementById( 'pcp-csv-preview-panel' );
		if ( ! panel ) return;

		var setEl = function ( id, text ) {
			var el = document.getElementById( id );
			if ( el ) el.textContent = text || '';
		};

		setEl( 'pcp-csv-preview-name', ( def.cpt_name || '' ) + ' / ' + ( def.cpt_plural || '' ) );
		setEl( 'pcp-csv-preview-slug', def.cpt_slug || '' );
		setEl( 'pcp-csv-row-count', rowCount + ' rows' );

		var tbody      = document.getElementById( 'pcp-csv-preview-fields' );
		var columnMap  = def.column_map || {};

		if ( tbody ) {
			tbody.innerHTML = '';
			var fields = def.fields || [];
			fields.forEach( function ( field ) {
				// find the CSV column that maps to this field name
				var csvCol = '';
				for ( var col in columnMap ) {
					if ( columnMap[ col ] === field.name ) { csvCol = col; break; }
				}
				var tr = document.createElement( 'tr' );
				tr.innerHTML =
					'<td>' + escHtml( csvCol || '—' ) + '</td>' +
					'<td><code>' + escHtml( field.name || '' ) + '</code></td>' +
					'<td><span class="pcp-type-badge">' + escHtml( field.type || '' ) + '</span></td>';
				tbody.appendChild( tr );
			} );
		}

		panel.style.display = 'block';
		panel.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	function hideCsvPreview() {
		var panel = document.getElementById( 'pcp-csv-preview-panel' );
		if ( panel ) panel.style.display = 'none';
	}

	// ============================================================
	// Manage Tab: Dummy Data
	// ============================================================
	function initDummyData() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.pcp-btn-dummy-data' );
			if ( ! btn ) return;

			var slug = btn.dataset.slug;
			var name = btn.dataset.name;

			if ( ! window.confirm( 'Generate 10 dummy "' + name + '" posts using AI? This will add real posts to your site.' ) ) {
				return;
			}

			setButtonLoading( btn, true, pcpData.i18n.generatingDummy );

			pcpAjax(
				'pcp_generate_dummy_posts',
				{
					nonce:    pcpData.nonces.generateDummy,
					cpt_slug: slug,
				},
				function ( res ) {
					setButtonLoading( btn, false );
					pcpToast( res.data.message, res.success ? 'success' : 'error' );
				},
				function ( errMsg ) {
					setButtonLoading( btn, false );
					pcpToast( errMsg, 'error' );
				}
			);
		} );
	}

	// ============================================================
	// Init
	// ============================================================
	document.addEventListener( 'DOMContentLoaded', function () {
		initTabs();
		initTemplateInstall();
		initAiGenerator();
		initCsvImport();
		initDummyData();
		initEditFields();
		initEditTaxonomies();
		initManage();
	} );
} )();
