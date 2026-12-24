/**
 * Pop-up English translation for chapters in other languages.
 *
 * Pairs the chapter's paragraphs and headings, in order, with those of the
 * English translation printed after it (details#ifo-translation). Selecting
 * text in a paragraph, or tapping it, opens a card with the original and
 * the English, next to the paragraph.
 */
( function () {
	'use strict';

	var cfg = window.ifoTranslation || {};
	var source = document.querySelector( '.ifo-tr-source' );
	var full = document.getElementById( 'ifo-translation' );
	if ( ! source || ! full ) {
		return;
	}

	var UNITS = 'p, h2, h3, h4, h5, h6';
	function units( root ) {
		return Array.prototype.filter.call( root.querySelectorAll( UNITS ), function ( el ) {
			return ! el.closest( '.wp-block-pullquote, .ifo-footnotes, .ifo-footnotes-title, .ifo-reading-time-line, .wp-toc, .ifo-cite, .ifo-tr-card, figcaption' );
		} );
	}

	var from = units( source );
	var to = units( full.querySelector( '.ifo-tr-full__text' ) || full );
	// Keep the full translation available, but never pair mismatched paragraphs.
	if ( ! from.length || from.length !== to.length || from.some( function ( el, i ) {
		return el.tagName !== to[ i ].tagName;
	} ) ) {
		return;
	}
	var count = from.length;
	for ( var i = 0; i < count; i++ ) {
		from[ i ].setAttribute( 'data-ifo-tr', i );
		from[ i ].classList.add( 'ifo-tr-unit' );
	}

	var card = null;
	var current = null;

	function plain( el ) {
		var copy = el.cloneNode( true );
		Array.prototype.forEach.call( copy.querySelectorAll( 'sup, .ifo-fnref' ), function ( n ) {
			n.remove();
		} );
		return copy.textContent.trim();
	}

	function section( label, text, lang, dir ) {
		var wrap = document.createElement( 'div' );
		wrap.className = 'ifo-tr-card__part';
		var h = document.createElement( 'p' );
		h.className = 'ifo-tr-card__lang';
		h.textContent = label;
		var t = document.createElement( 'p' );
		t.className = 'ifo-tr-card__text';
		t.lang = lang;
		t.dir = dir;
		t.textContent = text;
		wrap.appendChild( h );
		wrap.appendChild( t );
		return wrap;
	}

	function close() {
		if ( card ) {
			card.remove();
			card = null;
		}
		if ( current ) {
			current.classList.remove( 'is-active' );
			current = null;
		}
	}

	function open( el ) {
		var n = parseInt( el.getAttribute( 'data-ifo-tr' ), 10 );
		if ( isNaN( n ) || ! to[ n ] ) {
			return;
		}
		if ( current === el && card ) {
			return;
		}
		close();
		current = el;
		el.classList.add( 'is-active' );

		card = document.createElement( 'div' );
		card.className = 'ifo-tr-card';
		card.setAttribute( 'role', 'dialog' );
		card.setAttribute( 'aria-label', cfg.target || 'English' );

		var x = document.createElement( 'button' );
		x.type = 'button';
		x.className = 'ifo-tr-card__close';
		x.setAttribute( 'aria-label', cfg.close || 'Close' );
		x.textContent = '×';
		x.addEventListener( 'click', close );
		card.appendChild( x );

		card.appendChild( section( cfg.source || '', plain( el ), source.lang || 'ar', source.dir || 'rtl' ) );
		card.appendChild( section( cfg.target || 'English', plain( to[ n ] ), 'en', 'ltr' ) );

		var more = document.createElement( 'a' );
		more.className = 'ifo-tr-card__more';
		more.href = '#ifo-translation';
		more.textContent = cfg.more || 'More';
		more.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			full.open = true;
			close();
			to[ n ].scrollIntoView( { block: 'center' } );
			to[ n ].classList.add( 'is-target' );
			setTimeout( function () {
				to[ n ].classList.remove( 'is-target' );
			}, 2400 );
		} );
		card.appendChild( more );

		document.body.appendChild( card );
		place( el );
	}

	function place( el ) {
		if ( ! card ) {
			return;
		}
		var r = el.getBoundingClientRect();
		var w = card.offsetWidth;
		var left = Math.min( Math.max( 12, r.left + ( r.width - w ) / 2 ), document.documentElement.clientWidth - w - 12 );
		var below = r.bottom + 12;
		var top = below + card.offsetHeight > window.innerHeight && r.top - card.offsetHeight - 12 > 0 ? r.top - card.offsetHeight - 12 : below;
		card.style.left = left + window.scrollX + 'px';
		card.style.top = top + window.scrollY + 'px';
		card.classList.toggle( 'is-above', top < r.top );
	}

	// Selecting text inside a paragraph.
	document.addEventListener( 'mouseup', function ( e ) {
		if ( card && card.contains( e.target ) ) {
			return;
		}
		setTimeout( function () {
			var sel = window.getSelection();
			if ( ! sel || sel.isCollapsed || ! sel.rangeCount ) {
				if ( ! cfg.tap ) {
					close();
				}
				return;
			}
			var node = sel.getRangeAt( 0 ).startContainer;
			var el = ( 1 === node.nodeType ? node : node.parentElement ).closest( '.ifo-tr-unit' );
			if ( el ) {
				open( el );
			}
		}, 10 );
	} );

	// Tapping or clicking a paragraph (not a link or note).
	source.addEventListener( 'click', function ( e ) {
		if ( ! cfg.tap || e.target.closest( 'a, button, sup' ) ) {
			return;
		}
		var sel = window.getSelection();
		if ( sel && ! sel.isCollapsed ) {
			return;
		}
		var el = e.target.closest( '.ifo-tr-unit' );
		if ( el ) {
			if ( current === el ) {
				close();
			} else {
				open( el );
			}
		}
	} );

	document.addEventListener( 'mousedown', function ( e ) {
		if ( card && ! card.contains( e.target ) && ! e.target.closest( '.ifo-tr-unit' ) ) {
			close();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			close();
		}
	} );
	window.addEventListener( 'resize', function () {
		if ( current ) {
			place( current );
		}
	} );
}() );
