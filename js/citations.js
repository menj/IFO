/**
 * Citation boxes: builds the citation in the chosen style, copies it, and
 * downloads it as BibTeX, RIS, EndNote, CSL-JSON, CFF or Dublin Core. The
 * data comes from the page (data-ifo-cite on each box, templates in the
 * #ifo-cite-shared JSON).
 */
( function () {
	'use strict';

	var shared = {};
	var sharedEl = document.getElementById( 'ifo-cite-shared' );
	if ( sharedEl ) {
		try {
			shared = JSON.parse( sharedEl.textContent );
		} catch ( e ) {
			shared = {};
		}
	}
	if ( ! shared.styles ) {
		return;
	}

	function esc( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text == null ? '' : String( text );
		return div.innerHTML;
	}

	function xml( text ) {
		return String( text ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
	}

	function quote( text ) {
		return String( text ).replace( /\\/g, '\\\\' ).replace( /"/g, '\\"' );
	}

	/** Build a link with DOM attributes, not concatenated HTML. */
	function permalink( value ) {
		var link = document.createElement( 'a' );
		try {
			var url = new URL( String( value ), document.baseURI );
			if ( url.protocol !== 'https:' && url.protocol !== 'http:' ) {
				return esc( value );
			}
			link.href = url.href;
			link.rel = 'bookmark';
			link.textContent = String( value );
			return link.outerHTML;
		} catch ( e ) {
			return esc( value );
		}
	}

	/** Fill a template; every value is escaped, the link is built here. */
	function fill( template, d, extra ) {
		var map = {
			author: esc( d.author ),
			sitename: esc( d.siteName ),
			title: esc( d.title ),
			date: esc( d.accessed ),
			date_dmy: esc( d.accessedDMY ),
			publication_date: esc( d.published ),
			publication_date_dmy: esc( d.publishedDMY ),
			publication_year: esc( d.year ),
			permalink_url: esc( d.url ),
			permalink: permalink( d.url ),
			language: esc( d.language || 'en' ),
		};
		Object.keys( extra || {} ).forEach( function ( k ) {
			map[ k ] = extra[ k ];
		} );
		return template.replace( /\{([a-z_]+)\}/g, function ( all, key ) {
			return Object.prototype.hasOwnProperty.call( map, key ) ? map[ key ] : all;
		} );
	}

	function authorsShort( d ) {
		var names = d.surnames || [];
		var limit = shared.et_al || 3;
		if ( ! names.length ) {
			return d.siteName;
		}
		if ( names.length > limit ) {
			return names[ 0 ] + ' et al.';
		}
		if ( names.length === 1 ) {
			return names[ 0 ];
		}
		return names.slice( 0, -1 ).join( ', ' ) + ' & ' + names[ names.length - 1 ];
	}

	function citation( d, style ) {
		var template = shared.styles[ style ];
		if ( ! template ) {
			return '';
		}
		var html = fill( template, d );
		if ( 'wikipedia' === style ) {
			var tmp = document.createElement( 'div' );
			tmp.innerHTML = html;
			return { text: tmp.textContent, wiki: true };
		}
		return { html: html.replace( /\s\./g, '.' ).replace( /\s,/g, ',' ).replace( /\s+/g, ' ' ) };
	}

	function exportText( format, d ) {
		var key = ( d.siteName || '' ).replace( /[^a-zA-Z0-9]/g, '' ) + d.year;
		var title = d.title;
		var iso = d.publishedISO || d.year + '-01-01';
		var now = new Date();
		switch ( format ) {
			case 'bibtex':
				return [ '@article{' + key + ',', '  title={' + title + '},', '  author={' + d.author + '},', '  journal={' + d.siteName + '},', '  year={' + d.year + '},', '  url={' + d.url + '}', '}' ].join( '\n' );
			case 'ris':
				return [ 'TY  - JOUR', 'TI  - ' + title, 'AU  - ' + d.author, 'JO  - ' + d.siteName, 'PY  - ' + d.year, 'UR  - ' + d.url, 'ER  -' ].join( '\n' );
			case 'endnote':
				return [ '%0 Journal Article', '%T ' + title, '%A ' + d.author, '%J ' + d.siteName, '%D ' + d.year, '%U ' + d.url ].join( '\n' );
			case 'csl-json':
				return JSON.stringify( [ {
					type: 'webpage',
					id: key,
					title: title,
					author: ( d.surnames && d.surnames.length ? [ { literal: d.author } ] : [ { literal: d.siteName } ] ),
					'container-title': d.siteName,
					URL: d.url,
					issued: /^\d{4}/.test( d.year ) ? { 'date-parts': [ [ parseInt( d.year, 10 ) ] ] } : { literal: d.year },
					accessed: { 'date-parts': [ [ now.getFullYear(), now.getMonth() + 1, now.getDate() ] ] },
					language: d.language || 'en',
				} ], null, 2 );
			case 'cff':
				return [ 'cff-version: 1.2.0', 'message: "If you use this work, please cite it as below."', 'title: "' + quote( title ) + '"', 'authors:', '  - name: "' + quote( d.author || d.siteName ) + '"', 'date-released: ' + iso, 'url: "' + quote( d.url ) + '"', 'type: article', 'journal: "' + quote( d.siteName ) + '"' ].join( '\n' ) + '\n';
			case 'dublin-core':
				return '<?xml version="1.0" encoding="UTF-8"?>\n<metadata xmlns:dc="http://purl.org/dc/elements/1.1/">\n' +
					'  <dc:title>' + xml( title ) + '</dc:title>\n' +
					'  <dc:creator>' + xml( d.author || d.siteName ) + '</dc:creator>\n' +
					'  <dc:publisher>' + xml( d.siteName ) + '</dc:publisher>\n' +
					'  <dc:date>' + iso + '</dc:date>\n' +
					'  <dc:identifier>' + xml( d.url ) + '</dc:identifier>\n' +
					'  <dc:type>Text</dc:type>\n  <dc:format>text/html</dc:format>\n' +
					'  <dc:language>' + ( d.language || 'en' ) + '</dc:language>\n</metadata>\n';
		}
		return '';
	}

	function download( text, name, type ) {
		var url = URL.createObjectURL( new Blob( [ text ], { type: type + ';charset=utf-8' } ) );
		var a = document.createElement( 'a' );
		a.href = url;
		a.download = name;
		document.body.appendChild( a );
		a.click();
		document.body.removeChild( a );
		setTimeout( function () {
			URL.revokeObjectURL( url );
		}, 1000 );
	}

	var types = { bibtex: 'application/x-bibtex', ris: 'application/x-research-info-systems', endnote: 'text/plain', 'csl-json': 'application/json', cff: 'text/yaml', 'dublin-core': 'application/xml' };

	// Anonymous totals of copies and exports, when the site counts them.
	function count( d, action, what ) {
		if ( ! shared.count || ! d.postId || ! navigator.sendBeacon ) {
			return;
		}
		var body = new FormData();
		body.append( 'post', d.postId );
		body.append( 'action', action );
		body.append( 'what', what );
		navigator.sendBeacon( shared.count, body );
	}

	function initBox( box ) {
		var d;
		try {
			d = JSON.parse( box.getAttribute( 'data-ifo-cite' ) );
		} catch ( e ) {
			return;
		}
		var out = box.querySelector( '.ifo-cite__output' );
		if ( ! d || ! out ) {
			return;
		}
		var select = box.querySelector( '.ifo-cite__select' );
		var tabs = box.querySelectorAll( '.ifo-cite__tab' );
		var status = box.querySelector( '.ifo-cite__status' );
		var style = d.style;

		function render() {
			var c = citation( d, style );
			if ( c.wiki ) {
				out.textContent = c.text;
				out.classList.add( 'is-wiki' );
			} else {
				out.innerHTML = c.html || '';
				out.classList.remove( 'is-wiki' );
			}
		}

		// The picker is as wide as the chosen style's name, not the longest one.
		function fit() {
			if ( ! select || ( window.CSS && CSS.supports && CSS.supports( 'field-sizing', 'content' ) ) ) {
				return;
			}
			var probe = document.createElement( 'span' );
			var cs = window.getComputedStyle( select );
			probe.style.cssText = 'position:absolute;visibility:hidden;white-space:pre;font:' + cs.font + ';letter-spacing:' + cs.letterSpacing + ';text-transform:' + cs.textTransform;
			probe.textContent = select.options[ select.selectedIndex ].text;
			document.body.appendChild( probe );
			select.style.width = ( probe.getBoundingClientRect().width + parseFloat( cs.paddingRight ) + 2 ) + 'px';
			document.body.removeChild( probe );
		}

		if ( select ) {
			fit();
			select.addEventListener( 'change', function () {
				style = select.value;
				fit();
				render();
			} );
		}
		Array.prototype.forEach.call( tabs, function ( tab ) {
			tab.addEventListener( 'click', function () {
				style = tab.getAttribute( 'data-style' );
				Array.prototype.forEach.call( tabs, function ( t ) {
					t.setAttribute( 'aria-pressed', t === tab ? 'true' : 'false' );
				} );
				render();
			} );
		} );

		var copy = box.querySelector( '.ifo-cite__copy' );
		if ( copy ) {
			copy.addEventListener( 'click', function () {
				var text = out.textContent;
				count( d, 'copy', style );
				var done = function () {
					if ( status ) { status.textContent = shared.copied || ''; }
					copy.classList.add( 'is-done' );
					setTimeout( function () {
						copy.classList.remove( 'is-done' );
						if ( status ) { status.textContent = ''; }
					}, 1800 );
				};
				var fallback = function () {
					var ta = document.createElement( 'textarea' );
					ta.value = text;
					ta.setAttribute( 'readonly', '' );
					ta.style.position = 'fixed';
					ta.style.opacity = '0';
					document.body.appendChild( ta );
					ta.select();
					try {
						if ( document.execCommand( 'copy' ) ) { done(); }
					} catch ( e ) { /* nothing to do */ }
					document.body.removeChild( ta );
				};
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( text ).then( done, fallback );
				} else {
					fallback();
				}
			} );
		}

		var toggle = box.querySelector( '.ifo-cite__export-toggle' );
		var menu = box.querySelector( '.ifo-cite__menu' );
		if ( toggle && menu ) {
			var close = function () {
				menu.hidden = true;
				toggle.setAttribute( 'aria-expanded', 'false' );
			};
			toggle.addEventListener( 'click', function ( e ) {
				e.stopPropagation();
				menu.hidden = ! menu.hidden;
				toggle.setAttribute( 'aria-expanded', menu.hidden ? 'false' : 'true' );
			} );
			document.addEventListener( 'click', close );
			box.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key ) {
					close();
					toggle.focus();
				}
			} );
			Array.prototype.forEach.call( menu.querySelectorAll( '.ifo-cite__option' ), function ( opt ) {
				opt.addEventListener( 'click', function () {
					var format = opt.getAttribute( 'data-format' );
					count( d, 'export', format );
					download( exportText( format, d ), 'citation.' + opt.getAttribute( 'data-ext' ), types[ format ] || 'text/plain' );
					close();
				} );
			} );
		}

		render();
	}

	function initInline( el ) {
		var d;
		try {
			d = JSON.parse( el.getAttribute( 'data-ifo-cite' ) );
		} catch ( e ) {
			return;
		}
		var template = ( shared.inline || {} )[ d.style ] || '({author}, {publication_year})';
		var page = d.page ? ', p. ' + d.page : '';
		el.innerHTML = fill( template, d, { author: esc( authorsShort( d ) ), page: esc( page ), ref: '1' } );
	}

	// A full citation as plain text: a reference list entry, or [cite mode="bibliography"].
	function initPlain( el ) {
		var d;
		try {
			d = JSON.parse( el.getAttribute( 'data-ifo-cite' ) );
		} catch ( e ) {
			return;
		}
		var c = citation( d, d.style );
		if ( c.wiki ) {
			el.textContent = c.text;
		} else {
			el.innerHTML = c.html || '';
		}
	}

	Array.prototype.forEach.call( document.querySelectorAll( '.ifo-cite[data-ifo-cite]' ), initBox );
	Array.prototype.forEach.call( document.querySelectorAll( '.ifo-cite-plain[data-ifo-cite]' ), initPlain );
	Array.prototype.forEach.call( document.querySelectorAll( '.ifo-cite-inline[data-ifo-cite]' ), initInline );
}() );
