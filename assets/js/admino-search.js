/**
 * Admino Dashboard Search — vanilla JS command palette.
 * No dependencies (no jQuery, no external libraries). Only loaded in
 * wp-admin, and only when the feature is enabled.
 */
( function () {
	'use strict';

	if ( typeof window.adminoSearchData === 'undefined' ) {
		return;
	}

	var DATA = window.adminoSearchData;
	var CATEGORY_ORDER = [ 'menu', 'submenu', 'setting', 'plugin', 'custom' ];
	var CATEGORY_ICON = {
		menu: 'dashicons-admin-generic',
		submenu: 'dashicons-arrow-right-alt2',
		setting: 'dashicons-admin-settings',
		plugin: 'dashicons-admin-plugins',
		custom: 'dashicons-star-filled',
	};
	var MAX_RESULTS = 40;

	var items = prepareItems( Array.isArray( DATA.items ) ? DATA.items : [] );
	var quick = Array.isArray( DATA.quick ) ? DATA.quick : [];

	var overlay = null;
	var modal = null;
	var input = null;
	var resultsEl = null;
	var statusEl = null;
	var closeButton = null;
	var triggerLink = null;
	var lastFocused = null;
	var previousBodyOverflow = '';
	var activeIndex = -1;
	var visibleRows = []; // Flat list of currently rendered {el, item}
	var debounceTimer = null;

	/* -------------------------------------------------------------- */
	/* Persian-aware normalization                                     */
	/* -------------------------------------------------------------- */

	function normalize( value ) {
		if ( ! value ) {
			return '';
		}
		return value
			.toString()
			.toLowerCase()
			.replace( /\u064A/g, '\u06CC' ) // ي -> ی
			.replace( /\u0643/g, '\u06A9' ) // ك -> ک
			.replace( /\u200c/g, ' ' ) // ZWNJ (نیم‌فاصله) -> space
			.trim();
	}

	function prepareItems( raw ) {
		var out = [];
		for ( var i = 0; i < raw.length; i++ ) {
			var it = raw[ i ];
			if ( ! it || ! it.title || ! it.url ) {
				continue;
			}
			it._normTitle = normalize( it.title );
			it._normContext = normalize( it.context || '' );
			it._normKeywords = [];
			if ( Array.isArray( it.keywords ) ) {
				for ( var k = 0; k < it.keywords.length; k++ ) {
					it._normKeywords.push( normalize( it.keywords[ k ] ) );
				}
			}
			out.push( it );
		}
		return out;
	}

	/* -------------------------------------------------------------- */
	/* Scoring / ranking                                                */
	/* -------------------------------------------------------------- */

	function scoreItem( it, q ) {
		if ( ! q ) {
			return 0;
		}
		var title = it._normTitle;
		if ( title === q ) {
			return 100;
		}
		if ( title.indexOf( q ) === 0 ) {
			return 80;
		}
		var words = title.split( ' ' );
		for ( var w = 0; w < words.length; w++ ) {
			if ( words[ w ].indexOf( q ) === 0 ) {
				return 60;
			}
		}
		if ( title.indexOf( q ) !== -1 ) {
			return 40;
		}
		for ( var k = 0; k < it._normKeywords.length; k++ ) {
			var kw = it._normKeywords[ k ];
			if ( kw === q ) {
				return 55;
			}
			if ( kw.indexOf( q ) === 0 ) {
				return 45;
			}
			if ( kw.indexOf( q ) !== -1 ) {
				return 28;
			}
		}
		if ( it._normContext && it._normContext.indexOf( q ) !== -1 ) {
			return 8;
		}
		return -1;
	}

	function search( query ) {
		var q = normalize( query );
		if ( ! q ) {
			return null; // signal: show quick access instead
		}
		var scored = [];
		for ( var i = 0; i < items.length; i++ ) {
			var s = scoreItem( items[ i ], q );
			if ( s >= 0 ) {
				scored.push( { item: items[ i ], score: s } );
			}
		}
		scored.sort( function ( a, b ) {
			return b.score - a.score;
		} );
		if ( scored.length > MAX_RESULTS ) {
			scored = scored.slice( 0, MAX_RESULTS );
		}
		return { list: scored, query: q };
	}

	/* -------------------------------------------------------------- */
	/* DOM building                                                     */
	/* -------------------------------------------------------------- */

	function el( tag, className, attrs ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( attrs ) {
			for ( var key in attrs ) {
				if ( Object.prototype.hasOwnProperty.call( attrs, key ) ) {
					node.setAttribute( key, attrs[ key ] );
				}
			}
		}
		return node;
	}

	function buildModal() {
		overlay = el( 'div', 'admino-search-overlay' );

		modal = el( 'div', 'admino-search-modal', {
			role: 'dialog',
			'aria-modal': 'true',
			'aria-label': DATA.i18n.ariaLabel || '',
		} );

		var inputRow = el( 'div', 'admino-search-input-row' );
		var icon = el( 'span', 'admino-search-input-icon dashicons dashicons-search', { 'aria-hidden': 'true' } );

		input = el( 'input', 'admino-search-input', {
			type: 'text',
			autocomplete: 'off',
			spellcheck: 'false',
			placeholder: DATA.i18n.placeholder || '',
			'aria-label': DATA.i18n.ariaLabel || DATA.i18n.placeholder || '',
			role: 'combobox',
			'aria-expanded': 'false',
			'aria-controls': 'admino-search-listbox',
		} );

		closeButton = el( 'button', 'admino-search-close', {
			type: 'button',
			'aria-label': DATA.i18n.closeLabel || DATA.i18n.closeHint || '',
			title: DATA.i18n.closeLabel || DATA.i18n.closeHint || '',
		} );
		var closeIcon = el( 'span', 'dashicons dashicons-no-alt', { 'aria-hidden': 'true' } );
		closeButton.appendChild( closeIcon );

		inputRow.appendChild( icon );
		inputRow.appendChild( input );
		inputRow.appendChild( closeButton );

		resultsEl = el( 'div', 'admino-search-results', {
			id: 'admino-search-listbox',
			role: 'listbox',
		} );

		statusEl = el( 'div', 'admino-search-sr-status', {
			role: 'status',
			'aria-live': 'polite',
			'aria-atomic': 'true',
		} );

		var footer = el( 'div', 'admino-search-footer' );
		footer.appendChild( buildFooterHint( '↑ ↓', DATA.i18n.navHint, 'admino-search-hint-nav' ) );
		footer.appendChild( buildFooterHint( 'Enter', DATA.i18n.openHint, '' ) );
		footer.appendChild( buildFooterHint( 'Esc', DATA.i18n.closeHint, '' ) );

		modal.appendChild( inputRow );
		modal.appendChild( resultsEl );
		modal.appendChild( footer );
		modal.appendChild( statusEl );
		overlay.appendChild( modal );
		document.body.appendChild( overlay );

		overlay.addEventListener( 'mousedown', function ( e ) {
			if ( e.target === overlay ) {
				closeModal();
			}
		} );
		modal.addEventListener( 'mousedown', function ( e ) {
			e.stopPropagation();
		} );

		input.addEventListener( 'input', function () {
			clearTimeout( debounceTimer );
			debounceTimer = setTimeout( function () {
				render( input.value );
			}, 60 );
		} );

		input.addEventListener( 'keydown', onInputKeydown );
		closeButton.addEventListener( 'click', closeModal );
		modal.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Tab' ) {
				var target = e.shiftKey ? input : closeButton;
				if ( ( ! e.shiftKey && document.activeElement === closeButton ) || ( e.shiftKey && document.activeElement === input ) ) {
					target = e.shiftKey ? closeButton : input;
				}
				e.preventDefault();
				target.focus();
			}
		} );
	}

	function buildFooterHint( kbd, label, extraClass ) {
		var wrap = el( 'span', 'admino-search-footer-hint ' + ( extraClass || '' ) );
		var k = el( 'span', 'admino-search-kbd' );
		k.textContent = kbd;
		wrap.appendChild( k );
		var span = document.createElement( 'span' );
		span.textContent = label || '';
		wrap.appendChild( span );
		return wrap;
	}

	/* -------------------------------------------------------------- */
	/* Rendering results                                                */
	/* -------------------------------------------------------------- */

	function buildIconNode( iconClass ) {
		var wrap = el( 'span', 'admino-search-item-icon' );
		if ( iconClass && iconClass.indexOf( 'dashicons-' ) === 0 ) {
			wrap.classList.add( 'dashicons', iconClass );
		} else {
			wrap.classList.add( 'dashicons', 'dashicons-admin-generic' );
		}
		return wrap;
	}

	function highlightInto( container, title, normTitle, q ) {
		container.textContent = '';
		if ( ! q ) {
			container.textContent = title;
			return;
		}
		var idx = normTitle.indexOf( q );
		if ( idx === -1 ) {
			container.textContent = title;
			return;
		}
		var before = title.slice( 0, idx );
		var match = title.slice( idx, idx + q.length );
		var after = title.slice( idx + q.length );
		if ( before ) {
			container.appendChild( document.createTextNode( before ) );
		}
		var mark = el( 'mark', 'admino-search-highlight' );
		mark.textContent = match;
		container.appendChild( mark );
		if ( after ) {
			container.appendChild( document.createTextNode( after ) );
		}
	}

	function buildRow( item, query, rowIndex ) {
		var row = el( 'div', 'admino-search-item', {
			role: 'option',
			'aria-selected': 'false',
			id: 'admino-search-option-' + rowIndex,
			'data-index': String( rowIndex ),
		} );

		row.appendChild( buildIconNode( item.icon ) );

		var textWrap = el( 'div', 'admino-search-item-text' );
		var titleEl = el( 'span', 'admino-search-item-title' );
		highlightInto( titleEl, item.title, item._normTitle, query );
		textWrap.appendChild( titleEl );

		if ( item.context ) {
			var contextEl = el( 'span', 'admino-search-item-context' );
			contextEl.textContent = item.context;
			textWrap.appendChild( contextEl );
		}

		row.appendChild( textWrap );

		var arrow = el( 'span', 'admino-search-item-arrow dashicons dashicons-arrow-left-alt2', { 'aria-hidden': 'true' } );
		row.appendChild( arrow );

		row.addEventListener( 'mouseenter', function () {
			setActive( rowIndex );
		} );
		row.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
			openItem( item );
		} );

		return { el: row, item: item };
	}

	function groupLabel( category ) {
		return ( DATA.i18n.categories && DATA.i18n.categories[ category ] ) || DATA.i18n.categories.custom || '';
	}

	function renderEmpty( query ) {
		var wrap = el( 'div', 'admino-search-empty' );
		var icon = el( 'span', 'dashicons dashicons-search', { 'aria-hidden': 'true' } );
		var text = el( 'span', 'admino-search-empty-text' );
		text.textContent = query
			? ( DATA.i18n.empty || '' ).replace( '%s', query )
			: DATA.i18n.empty || '';
		wrap.appendChild( icon );
		wrap.appendChild( text );
		resultsEl.appendChild( wrap );
		if ( statusEl ) {
			statusEl.textContent = text.textContent;
		}
	}

	function render( rawQuery ) {
		resultsEl.textContent = '';
		visibleRows = [];
		activeIndex = -1;
		input.removeAttribute( 'aria-activedescendant' );

		var outcome = search( rawQuery );
		var rowIndex = 0;

		if ( outcome === null ) {
			// Initial / empty-query state: quick access shortcuts.
			if ( ! quick.length ) {
				renderEmpty( '' );
				return;
			}
			var group = el( 'div', 'admino-search-group' );
			var label = el( 'div', 'admino-search-group-label' );
			label.textContent = DATA.i18n.quickAccess || '';
			group.appendChild( label );

			for ( var i = 0; i < quick.length; i++ ) {
				var qi = quick[ i ];
				qi._normTitle = normalize( qi.title );
				var row = buildRow( qi, '', rowIndex );
				group.appendChild( row.el );
				visibleRows.push( row );
				rowIndex++;
			}
			resultsEl.appendChild( group );
			if ( statusEl ) {
				statusEl.textContent = ( DATA.i18n.resultsCount || '%s' ).replace( '%s', String( quick.length ) );
			}
			setActive( 0 );
			return;
		}

		if ( ! outcome.list.length ) {
			renderEmpty( rawQuery );
			return;
		}

		var byCategory = {};
		for ( var j = 0; j < outcome.list.length; j++ ) {
			var cat = outcome.list[ j ].item.category || 'custom';
			if ( ! byCategory[ cat ] ) {
				byCategory[ cat ] = [];
			}
			byCategory[ cat ].push( outcome.list[ j ].item );
		}

		for ( var c = 0; c < CATEGORY_ORDER.length; c++ ) {
			var catKey = CATEGORY_ORDER[ c ];
			var list = byCategory[ catKey ];
			if ( ! list || ! list.length ) {
				continue;
			}
			var groupEl = el( 'div', 'admino-search-group' );
			var labelEl = el( 'div', 'admino-search-group-label' );
			labelEl.textContent = groupLabel( catKey );
			groupEl.appendChild( labelEl );

			for ( var m = 0; m < list.length; m++ ) {
				var rowData = buildRow( list[ m ], outcome.query, rowIndex );
				groupEl.appendChild( rowData.el );
				visibleRows.push( rowData );
				rowIndex++;
			}
			resultsEl.appendChild( groupEl );
		}

		// Keep third-party providers visible even when they introduce a new category.
		for ( var category in byCategory ) {
			if ( ! Object.prototype.hasOwnProperty.call( byCategory, category ) || CATEGORY_ORDER.indexOf( category ) !== -1 ) {
				continue;
			}
			var customGroup = el( 'div', 'admino-search-group' );
			var customLabel = el( 'div', 'admino-search-group-label' );
			customLabel.textContent = groupLabel( 'custom' );
			customGroup.appendChild( customLabel );
			for ( var n = 0; n < byCategory[ category ].length; n++ ) {
				var customRow = buildRow( byCategory[ category ][ n ], outcome.query, rowIndex );
				customGroup.appendChild( customRow.el );
				visibleRows.push( customRow );
				rowIndex++;
			}
			resultsEl.appendChild( customGroup );
		}

		if ( statusEl ) {
			statusEl.textContent = ( DATA.i18n.resultsCount || '%s' ).replace( '%s', String( visibleRows.length ) );
		}

		setActive( 0 );
	}

	function setActive( index ) {
		if ( ! visibleRows.length ) {
			activeIndex = -1;
			return;
		}
		if ( index < 0 ) {
			index = 0;
		}
		if ( index > visibleRows.length - 1 ) {
			index = visibleRows.length - 1;
		}
		if ( activeIndex > -1 && visibleRows[ activeIndex ] ) {
			visibleRows[ activeIndex ].el.classList.remove( 'is-active' );
			visibleRows[ activeIndex ].el.setAttribute( 'aria-selected', 'false' );
		}
		activeIndex = index;
		var row = visibleRows[ activeIndex ];
		row.el.classList.add( 'is-active' );
		row.el.setAttribute( 'aria-selected', 'true' );
		input.setAttribute( 'aria-activedescendant', row.el.id );
		if ( typeof row.el.scrollIntoView === 'function' ) {
			row.el.scrollIntoView( { block: 'nearest' } );
		}
	}

	function openItem( item ) {
		if ( ! item || ! item.url ) {
			return;
		}
		closeModal();
		window.location.href = item.url;
	}

	/* -------------------------------------------------------------- */
	/* Keyboard handling                                                */
	/* -------------------------------------------------------------- */

	function onInputKeydown( e ) {
		if ( e.key === 'ArrowDown' ) {
			e.preventDefault();
			setActive( activeIndex + 1 );
		} else if ( e.key === 'ArrowUp' ) {
			e.preventDefault();
			setActive( activeIndex - 1 );
		} else if ( e.key === 'Enter' ) {
			e.preventDefault();
			if ( activeIndex > -1 && visibleRows[ activeIndex ] ) {
				openItem( visibleRows[ activeIndex ].item );
			}
		} else if ( e.key === 'Escape' ) {
			e.preventDefault();
			closeModal();
		}
	}

	function isTypingContext( target ) {
		if ( ! target ) {
			return false;
		}
		var tag = target.tagName ? target.tagName.toUpperCase() : '';
		if ( tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' ) {
			return true;
		}
		if ( target.isContentEditable ) {
			return true;
		}
		if ( target.closest && target.closest( '.CodeMirror, .wp-editor-area, .mce-content-body' ) ) {
			return true;
		}
		return false;
	}

	function matchesShortcut( e ) {
		if ( String( e.key ).toLowerCase() !== 'k' ) {
			return false;
		}
		var primary = e.ctrlKey || e.metaKey;
		switch ( DATA.shortcut ) {
			case 'ctrl_k':
				return primary && ! e.shiftKey && ! e.altKey;
			case 'ctrl_alt_k':
				return primary && e.altKey && ! e.shiftKey;
			case 'alt_shift_k':
				return ! primary && e.altKey && e.shiftKey;
			case 'ctrl_shift_k':
				return primary && e.shiftKey && ! e.altKey;
			default:
				return false;
		}
	}

	function onGlobalKeydown( e ) {
		if ( e.repeat || ! matchesShortcut( e ) ) {
			return;
		}
		if ( isOpen() ) {
			// Let the palette handle its own keys; still allow the
			// shortcut to toggle it closed for a quick "open, then close" flow.
			e.preventDefault();
			closeModal();
			return;
		}
		if ( isTypingContext( e.target ) ) {
			return;
		}
		e.preventDefault();
		openModal();
	}

	/* -------------------------------------------------------------- */
	/* Open / close                                                     */
	/* -------------------------------------------------------------- */

	function isOpen() {
		return !! ( overlay && overlay.classList.contains( 'is-open' ) );
	}

	function openModal() {
		if ( ! overlay ) {
			buildModal();
		}
		lastFocused = document.activeElement;
		previousBodyOverflow = document.body.style.overflow;
		document.body.style.overflow = 'hidden';

		overlay.classList.add( 'is-open' );
		input.setAttribute( 'aria-expanded', 'true' );
		if ( triggerLink ) {
			triggerLink.setAttribute( 'aria-expanded', 'true' );
		}
		input.value = '';
		render( '' );

		window.setTimeout( function () {
			input.focus();
		}, 0 );
	}

	function closeModal() {
		if ( ! overlay || ! isOpen() ) {
			return;
		}
		overlay.classList.remove( 'is-open' );
		input.setAttribute( 'aria-expanded', 'false' );
		input.removeAttribute( 'aria-activedescendant' );
		document.body.style.overflow = previousBodyOverflow;
		if ( triggerLink ) {
			triggerLink.setAttribute( 'aria-expanded', 'false' );
		}

		if ( lastFocused && typeof lastFocused.focus === 'function' ) {
			lastFocused.focus();
		}
	}

	/* -------------------------------------------------------------- */
	/* Wiring                                                           */
	/* -------------------------------------------------------------- */

	function attachTrigger() {
		var trigger = document.getElementById( 'wp-admin-bar-admino-dashboard-search' );
		if ( ! trigger ) {
			return;
		}
		triggerLink = trigger.querySelector( 'a.ab-item' );
		if ( ! triggerLink ) {
			return;
		}
		triggerLink.setAttribute( 'aria-haspopup', 'dialog' );
		triggerLink.setAttribute( 'aria-expanded', 'false' );
		triggerLink.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			openModal();
		} );
	}

	function init() {
		attachTrigger();
		document.addEventListener( 'keydown', onGlobalKeydown );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
