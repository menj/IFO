/**
 * IFO Options screen: tabs, media pickers and colour schemes.
 */
( function ( $, data ) {
	'use strict';

	/* ---------- Tabs ---------- */
	var $tabs = $( '.ifo-tabs__tab' );
	var $panels = $( '.ifo-panel' );

	function activate( slug, focus ) {
		if ( ! /^[a-z0-9_-]+$/.test( String( slug ) ) ) {
			return;
		}
		var $tab = $tabs.filter( '[data-tab="' + slug + '"]' );
		if ( ! $tab.length ) {
			return;
		}
		$tabs.attr( { 'aria-selected': 'false', tabindex: '-1' } );
		$tab.attr( { 'aria-selected': 'true', tabindex: '0' } );
		$panels.attr( 'hidden', true );
		$( '#ifo-panel-' + slug ).removeAttr( 'hidden' );
		$( '.ifo-admin, .ifo-admin__actions' ).toggleClass( 'is-content-tab', 'content' === slug );
		if ( focus ) {
			$tab.trigger( 'focus' );
		}
		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', '#' + slug );
		}
		$( 'input[name="_wp_http_referer"]' ).val( function ( i, v ) {
			return v.split( '#' )[ 0 ] + '#' + slug;
		} );
	}

	$tabs.on( 'click', function () {
		activate( $( this ).data( 'tab' ), false );
	} );

	$tabs.on( 'keydown', function ( e ) {
		var i = $tabs.index( this );
		var next = null;
		if ( 'ArrowRight' === e.key ) {
			next = ( i + 1 ) % $tabs.length;
		} else if ( 'ArrowLeft' === e.key ) {
			next = ( i - 1 + $tabs.length ) % $tabs.length;
		} else if ( 'Home' === e.key ) {
			next = 0;
		} else if ( 'End' === e.key ) {
			next = $tabs.length - 1;
		}
		if ( null !== next ) {
			e.preventDefault();
			activate( $tabs.eq( next ).data( 'tab' ), true );
		}
	} );

	var start = window.location.hash.replace( '#', '' );
	if ( start ) {
		activate( start, false );
	}

	/* ---------- Content catalogue ---------- */
	var $catalogue = $( '#ifo-book-list' );
	var $search = $( '#ifo-book-search' );
	var $status = $( '#ifo-book-status' );
	var filterWasActive = false;
	function filterBooks() {
		var query = String( $search.val() || '' ).trim().toLowerCase();
		var status = String( $status.val() || '' );
		var active = Boolean( query || status );
		var visible = 0;
		$catalogue.find( '.ifo-content__book' ).each( function () {
			var $book = $( this );
			if ( active && ! filterWasActive ) {
				$book.data( 'wasOpen', this.open );
			}
			var bookMatch = String( $book.attr( 'data-book' ) || '' ).toLowerCase().indexOf( query ) !== -1;
			var count = 0;
			$book.find( 'tbody tr' ).each( function () {
				var $row = $( this );
				var rowMatch = String( $row.attr( 'data-search' ) || '' ).toLowerCase().indexOf( query ) !== -1;
				var show = ( bookMatch || rowMatch ) && ( ! status || $row.attr( 'data-state' ) === status );
				this.hidden = ! show;
				if ( show ) { count++; }
			} );
			this.hidden = ! count;
			if ( count ) { visible++; }
			if ( active ) {
				this.open = Boolean( count );
			} else if ( filterWasActive ) {
				this.open = Boolean( $book.data( 'wasOpen' ) );
			}
		} );
		filterWasActive = active;
		$( '#ifo-book-empty' ).prop( 'hidden', Boolean( visible ) );
		$( '#ifo-book-results' ).text( visible + ' / ' + $catalogue.find( '.ifo-content__book' ).length );
	}
	$search.on( 'input', filterBooks );
	$status.on( 'change', filterBooks );
	$( '#ifo-book-show-source' ).on( 'change', function () {
		$catalogue.toggleClass( 'show-source', this.checked );
	} );
	$( '#ifo-expand-books, #ifo-collapse-books' ).on( 'click', function () {
		var expand = this.id === 'ifo-expand-books';
		$catalogue.find( '.ifo-content__book:not([hidden])' ).prop( 'open', expand );
	} );
	$( '#ifo-content-refresh' ).on( 'click', function () { window.location.reload(); } );
	var contentDirty = false;
	$( '.ifo-admin__form' ).on( 'change', 'input[name^="ifo_options"],select[name^="ifo_options"],textarea[name^="ifo_options"]', function () {
		contentDirty = true;
	} );
	window.addEventListener( 'ifo:books-updated', function () {
		$( '#ifo-content-refresh-note' ).prop( 'hidden', false );
		if ( ! contentDirty && $( '.ifo-admin' ).hasClass( 'is-content-tab' ) ) {
			window.location.reload();
		}
	} );
	if ( $catalogue.length ) { filterBooks(); }

	/* ---------- Media pickers ---------- */
	$( '.ifo-media' ).each( function () {
		var $box = $( this );
		var $id = $box.find( '.ifo-media__id' );
		var $img = $box.find( '.ifo-media__preview img' );
		var $reset = $box.find( '.ifo-media__reset' );
		var frame;

		$box.find( '.ifo-media__choose' ).on( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( {
					title: data.i18n.choose,
					button: { text: data.i18n.use },
					library: { type: 'image' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var att = frame.state().get( 'selection' ).first().toJSON();
					var size = att.sizes && att.sizes.medium ? att.sizes.medium : att;
					$id.val( att.id );
					$img.attr( 'src', size.url );
					$reset.removeAttr( 'hidden' );
				} );
			}
			frame.open();
		} );

		$reset.on( 'click', function () {
			$id.val( 0 );
			$img.attr( 'src', $box.data( 'fallback' ) );
			$reset.attr( 'hidden', true );
		} );
	} );

	/* ---------- Colours ---------- */
	var applying = false;
	var $inputs = $( '.ifo-colour__input' );

	function setCustom() {
		if ( ! applying ) {
			$( 'input[name="ifo_options[colour_preset]"][value="custom"]' ).prop( 'checked', true );
			paintCustom();
		}
	}

	function paintCustom() {
		var roles = [ 'midnight', 'royal', 'gold', 'cream' ];
		var $sw = $( '.ifo-preset.is-custom .ifo-preset__swatches i' );
		roles.forEach( function ( role, i ) {
			$sw.eq( i ).css( 'background', $inputs.filter( '[data-role="' + role + '"]' ).val() );
		} );
	}

	$inputs.wpColorPicker( {
		change: function ( event, ui ) {
			$( event.target ).val( ui.color.toString() );
			setCustom();
		}
	} );

	$( 'input[name="ifo_options[colour_preset]"]' ).on( 'change', function () {
		var preset = data.presets[ this.value ];
		if ( ! preset ) {
			return;
		}
		applying = true;
		$inputs.each( function () {
			var role = $( this ).data( 'role' );
			if ( preset[ role ] ) {
				$( this ).wpColorPicker( 'color', preset[ role ] );
			}
		} );
		applying = false;
		paintCustom();
	} );

	/* ---------- Import running indicator ---------- */
	$( '#ifo-seed-form, #ifo-book-files-form, #ifo-update-form' ).on( 'submit', function ( event ) {
		var $form = $( this );
		var ask = ( data.i18n && data.i18n.confirmImport ) || 'Run the update now? It may take a minute.';
		if ( ! window.confirm( ask ) ) {
			event.preventDefault();
			return;
		}
		var label = ( data.i18n && data.i18n.importing ) || 'Importing… please keep this page open.';
		$( '[form="' + this.id + '"]' ).each( function () {
			var $b = $( this );
			if ( $b.is( ':submit' ) ) {
				$b.addClass( 'is-busy' ).attr( 'aria-busy', 'true' );
			}
		} );
		$( '#ifo-import-status' ).remove();
		$( '<div id="ifo-import-status" class="notice notice-info ifo-import-status" role="status"><p><span class="spinner is-active"></span> </p></div>' )
			.find( 'p' ).append( document.createTextNode( label ) ).end()
			.prependTo( '.ifo-admin' );
		// Disable after the browser has read the form so the request still posts.
		window.setTimeout( function () {
			$( '[form="' + $form.attr( 'id' ) + '"]' ).prop( 'disabled', true );
		}, 0 );
	} );

	$( '#ifo-content-logs-form' ).on( 'submit', function ( event ) {
		if ( ! window.confirm( 'Clear the saved import reports? Published content will not change.' ) ) { event.preventDefault(); }
	} );

	paintCustom();
}( jQuery, window.ifoAdmin || { presets: {}, i18n: {} } ) );
