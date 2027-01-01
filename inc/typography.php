<?php
/**
 * Typography: justified text with hyphenation, drop caps, text-flow
 * refinements (widows, dashes, units, small caps…) and the measure of the
 * text. Replaces the Auto Justify Content plugin and reads the same per-post
 * override fields. Everything is switched in IFO Options → Typography and
 * works through body classes and custom properties, so the stylesheet
 * (css/typography.css) stays static.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

if ( ifo_plugin_still_active( 'typography' ) ) {
	return;
}

/**
 * Does the typography apply to this view?
 *
 * @return bool
 */
function ifo_typo_in_scope() {
	if ( is_admin() || is_feed() ) {
		return false;
	}
	return is_singular() || 'all' === ifo_opt( 'ty_scope' );
}

/**
 * A feature's state for the current post: the per-post override when set,
 * otherwise the site-wide switch.
 *
 * @param bool   $global   Site-wide state.
 * @param string $meta_key Override field.
 * @return bool
 */
function ifo_typo_resolve( $global, $meta_key ) {
	if ( is_singular() ) {
		$override = (string) get_post_meta( get_queried_object_id(), $meta_key, true );
		if ( 'on' === $override ) {
			return true;
		}
		if ( 'off' === $override ) {
			return false;
		}
	}
	return (bool) $global;
}

// Body classes switch the stylesheet's rules on.
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( ! ifo_typo_in_scope() ) {
			return $classes;
		}
		if ( ifo_typo_resolve( ifo_opt( 'ty_justify' ), '_ajc_justify_override' ) ) {
			$classes[] = 'ifo-justify';
			if ( ifo_opt( 'ty_mobile_off' ) ) {
				$classes[] = 'ifo-justify--desktop';
			}
			if ( ifo_typo_resolve( ifo_opt( 'ty_hyphen' ), '_ajc_hyphen_override' ) ) {
				$classes[] = 'ifo-hyphen';
			}
		}
		if ( ifo_opt( 'ty_serif' ) && ( is_singular( 'ifo_book' ) || ( is_singular( 'post' ) && function_exists( 'ifo_is_archive_text' ) && ifo_is_archive_text( get_queried_object_id() ) ) ) ) {
			$classes[] = 'ifo-reading';
		}
		// Drop caps belong to running text only: articles and book chapters,
		// never a book's description page or other pages.
		$ifo_dc_ok = ifo_dropcap_allowed();
		if ( $ifo_dc_ok && ifo_typo_resolve( ifo_opt( 'ty_dc' ), '_ajc_dropcap_override' ) && 'diamond' === ifo_opt( 'ty_dc_style' ) ) {
			$classes[] = 'ifo-dc-diamond';
			if ( ifo_opt( 'ty_dc_mobile_off' ) ) {
				$classes[] = 'ifo-dc-diamond--desktop';
			}
		} elseif ( $ifo_dc_ok && ifo_typo_resolve( ifo_opt( 'ty_dc' ), '_ajc_dropcap_override' ) ) {
			$classes[] = 'ifo-dropcap';
			$classes[] = 'raised' === ifo_opt( 'ty_dc_style' ) ? 'ifo-dropcap--raised' : 'ifo-dropcap--drop';
			if ( ifo_opt( 'ty_dc_mobile_off' ) ) {
				$classes[] = 'ifo-dropcap--desktop';
			}
		}
		if ( ifo_opt( 'ty_hang' ) ) {
			$classes[] = 'ifo-hang';
		}
		return $classes;
	}
);

/**
 * Whether drop caps apply here: articles and book chapters only, never a
 * book's description page or any other page.
 *
 * @return bool
 */
function ifo_dropcap_allowed() {
	if ( is_singular( 'post' ) ) {
		return true;
	}
	if ( ! is_singular( 'ifo_book' ) || ! wp_get_post_parent_id( get_queried_object_id() ) ) {
		return false;
	}
	// Reference matter (bibliography, references, index, glossaries, lists) opens with an entry, not prose.
	return ! preg_match( '/bibliograph|references|index|glossary|list-of|contents|abbreviations/', (string) get_post_field( 'post_name', get_queried_object_id() ) );
}

/**
 * Selectors for the exclusion setting, reduced to safe characters.
 *
 * @return string[]
 */
function ifo_typo_exclusions() {
	$out = array();
	foreach ( explode( ',', (string) ifo_opt( 'ty_exclude' ) ) as $sel ) {
		$sel = trim( $sel );
		if ( '' !== $sel && preg_match( '/^[A-Za-z0-9_\-\.#\[\]="\':>\s\*~\+]+$/', $sel ) ) {
			$out[] = $sel;
		}
	}
	return $out;
}

// The stylesheet and the values it reads.
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! ifo_typo_in_scope() ) {
			return;
		}
		wp_enqueue_style( 'ifo-typography', IFO_URI . '/css/typography.css', array( 'ifo' ), IFO_VERSION );

		$props = array();
		$rules = '';
		$lh    = ifo_sanitize_length( ifo_opt( 'ty_line_height' ) );
		$ps    = ifo_sanitize_length( ifo_opt( 'ty_para_spacing' ) );
		$mw    = ifo_sanitize_length( ifo_opt( 'ty_max_width' ) );
		if ( '' !== $lh ) {
			$rules .= '.wp-block-post-content :is(p,li){line-height:' . $lh . '}';
		}
		if ( '' !== $ps ) {
			$rules .= '.wp-block-post-content p{margin-bottom:' . $ps . '}';
		}
		if ( '' !== $mw ) {
			$rules .= '.wp-block-post-content{max-width:' . $mw . '}';
		}
		$sizes    = array( 2 => '2.8em', 3 => '4em', 4 => '5.4em' );
		$dc_lines = (int) ifo_opt( 'ty_dc_lines', 3 );
		$props[]  = '--ifo-dc-size:' . ( $sizes[ $dc_lines ] ?? $sizes[3] );
		$colour  = sanitize_hex_color( (string) ifo_opt( 'ty_dc_colour' ) );
		if ( $colour ) {
			$props[] = '--ifo-dc-colour:' . $colour;
		}
		$font = ifo_opt( 'ty_dc_font' );
		if ( 'inherit' === $font ) {
			$props[] = '--ifo-dc-font:inherit';
		} elseif ( 'custom' === $font && preg_match( '/^[A-Za-z0-9 ,"\'\-]+$/', (string) ifo_opt( 'ty_dc_custom' ) ) ) {
			$props[] = '--ifo-dc-font:' . ifo_opt( 'ty_dc_custom' );
		}
		$css = 'body{' . implode( ';', $props ) . '}' . $rules;

		$exclude = ifo_typo_exclusions();
		if ( $exclude && ifo_opt( 'ty_justify' ) ) {
			$sel  = implode(
				',',
				array_map(
					static function ( $s ) {
						return 'body ' . $s;
					},
					$exclude
				)
			);
			$css .= $sel . ',' . implode(
				',',
				array_map(
					static function ( $s ) {
						return 'body ' . $s . ' :is(p,li)';
					},
					$exclude
				)
			) . '{text-align:inherit;hyphens:manual}';
		}
		wp_add_inline_style( 'ifo-typography', $css );
	}
);

/**
 * Run a function over the text between tags, leaving code, scripts and the
 * like untouched.
 *
 * @param string   $html     HTML.
 * @param callable $fn       Receives a text string, returns it changed.
 * @param string[] $skip_in  Extra tags whose text is left alone.
 * @return string
 */
function ifo_typo_map_text( $html, $fn, $skip_in = array() ) {
	$skip  = array_merge( array( 'script', 'style', 'pre', 'code', 'kbd', 'samp', 'textarea', 'svg', 'math' ), $skip_in );
	$parts = preg_split( '/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) {
		return $html;
	}
	$depth = 0;
	foreach ( $parts as $i => $part ) {
		if ( '' === $part ) {
			continue;
		}
		if ( '<' === $part[0] ) {
			if ( preg_match( '#^<(/?)([a-z0-9]+)#i', $part, $m ) && in_array( strtolower( $m[2] ), $skip, true ) && '/>' !== substr( $part, -2 ) ) {
				$depth += '' === $m[1] ? 1 : -1;
				$depth  = max( 0, $depth );
			}
			continue;
		}
		if ( 0 === $depth && '' !== trim( $part ) ) {
			$parts[ $i ] = $fn( $part ) ?? $part;
		}
	}
	return implode( '', $parts );
}

/**
 * Apply the text-flow refinements that are switched on.
 *
 * @param string $content Post content.
 * @return string
 */
function ifo_typo_process( $content ) {
	$thin = '&#8239;';
	if ( ifo_opt( 'ty_dash' ) ) {
		$content = ifo_typo_map_text(
			$content,
			static function ( $t ) use ( $thin ) {
				$t = preg_replace( '/\s*(\x{2014}|&mdash;|&#8212;|&#x2014;)\s*/u', $thin . '$1' . $thin, $t );
				return preg_replace( '/\s*(\x{2013}|&ndash;|&#8211;|&#x2013;)\s*/u', $thin . '$1' . $thin, $t );
			}
		);
	}
	if ( ifo_opt( 'ty_single' ) ) {
		$content = ifo_typo_map_text(
			$content,
			static function ( $t ) {
				return preg_replace( '/\b([a-zA-Z]) (?=\w)/u', '$1&nbsp;', $t );
			}
		);
	}
	if ( ifo_opt( 'ty_widows' ) ) {
		$min_len  = (int) ifo_opt( 'ty_widow_min' );
		$max_pull = (int) ifo_opt( 'ty_widow_pull' );
		$content  = preg_replace_callback(
			'/<p([^>]*)>(.*?)<\/p>/si',
			static function ( $m ) use ( $min_len, $max_pull ) {
				$visible = rtrim( wp_strip_all_tags( $m[2] ) );
				$space   = strrpos( $visible, ' ' );
				if ( false === $space ) {
					return $m[0];
				}
				$len = mb_strlen( substr( $visible, $space + 1 ) );
				if ( $len > $min_len || $len > $max_pull ) {
					return $m[0];
				}
				$inner = preg_replace( '/\s+([^\s<>]+(?:<\/[a-z][a-z0-9]*>)*\s*)$/iu', '&nbsp;$1', $m[2], 1 );
				return '<p' . $m[1] . '>' . ( null === $inner ? $m[2] : $inner ) . '</p>';
			},
			$content
		) ?? $content;
	}
	if ( ifo_opt( 'ty_caps' ) ) {
		$content = ifo_typo_map_text(
			$content,
			static function ( $t ) {
				return preg_replace( '/\b([A-Z]{2,})\b/', '<span class="ifo-caps">$1</span>', $t );
			},
			array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' )
		);
	}
	if ( ifo_opt( 'ty_hang' ) ) {
		$quotes  = '(?:"|\'|\x{201C}|\x{2018}|\x{00AB}|&ldquo;|&lsquo;|&laquo;|&quot;)';
		$content = preg_replace_callback(
			'/<p([^>]*)>\s*(' . $quotes . ')/u',
			static function ( $m ) {
				return '<p' . $m[1] . '><span class="ifo-hang-quote">' . $m[2] . '</span>';
			},
			$content
		) ?? $content;
	}
	if ( ifo_opt( 'ty_urls' ) ) {
		$content = ifo_typo_map_text(
			$content,
			static function ( $t ) {
				$t = preg_replace_callback(
					'#https?://[^\s<>"\']*#i',
					static function ( $u ) {
						return preg_replace( '#([/.\-?&=\#])(?!$)#u', '$1<wbr>', $u[0] );
					},
					$t
				);
				return preg_replace_callback(
					'/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/u',
					static function ( $e ) {
						return preg_replace( '/(@|\.)(?!$)/u', '$1<wbr>', $e[0] );
					},
					$t
				);
			},
			array( 'a' )
		);
	}
	if ( ifo_opt( 'ty_units' ) ) {
		$units = array_unique( array_filter( preg_split( '/[\s,]+/', (string) ifo_opt( 'ty_unit_list' ) ) ) );
		if ( $units ) {
			usort(
				$units,
				static function ( $a, $b ) {
					return mb_strlen( $b ) - mb_strlen( $a );
				}
			);
			$pattern = '/\b(\d+(?:[.,]\d+)?)\s(' . implode(
				'|',
				array_map(
					static function ( $unit ) {
						return preg_quote( $unit, '/' );
					},
					$units
				)
			) . ')\b/u';
			$content = ifo_typo_map_text(
				$content,
				static function ( $t ) use ( $pattern ) {
					return preg_replace( $pattern, '$1&nbsp;$2', $t );
				}
			);
		}
	}
	if ( ifo_opt( 'ty_numbers' ) ) {
		// Footnote markers and links keep their own look.
		$content = ifo_typo_map_text(
			$content,
			static function ( $t ) {
				return preg_replace( '/(?<![a-zA-Z#&])\b(\d+(?:\.\d+)?)\b(?![a-zA-Z%;])/u', '<span class="ifo-num">$1</span>', $t );
			},
			array( 'sup', 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' )
		);
	}
	if ( ifo_opt( 'ty_amps' ) ) {
		$content = ifo_typo_map_text(
			$content,
			static function ( $t ) {
				return str_replace( '&amp;', '<span class="ifo-amp">&amp;</span>', $t );
			}
		);
	}
	return $content;
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! ifo_typo_in_scope() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( ! array_filter( array( ifo_opt( 'ty_dash' ), ifo_opt( 'ty_single' ), ifo_opt( 'ty_widows' ), ifo_opt( 'ty_caps' ), ifo_opt( 'ty_hang' ), ifo_opt( 'ty_urls' ), ifo_opt( 'ty_units' ), ifo_opt( 'ty_numbers' ), ifo_opt( 'ty_amps' ) ) ) ) {
			return $content;
		}
		return ifo_typo_process( $content );
	},
	20
);

// [dropcap]A[/dropcap]: a drop cap by hand.
add_shortcode(
	'dropcap',
	static function ( $atts, $content = '' ) {
		$content = trim( wp_strip_all_tags( (string) $content ) );
		if ( '' === $content ) {
			return '';
		}
		wp_enqueue_style( 'ifo-typography' );
		return '<span class="ifo-dropcap-letter">' . esc_html( mb_substr( $content, 0, 1 ) ) . '</span>' . esc_html( mb_substr( $content, 1 ) );
	}
);

/**
 * Diamond drop cap: the first letter of the text's first paragraph is set
 * in an outlined diamond. When the text opens with a quotation, the
 * diamond holds the opening quote mark and the text goes on from the
 * first word. Texts in right-to-left scripts are left as they are.
 */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! ifo_dropcap_allowed() || ! in_the_loop() || ! is_main_query() || 'diamond' !== ifo_opt( 'ty_dc_style' ) || ! ifo_typo_resolve( ifo_opt( 'ty_dc' ), '_ajc_dropcap_override' ) ) {
			return $content;
		}
		// A note by the site above the text is not its first paragraph.
		if ( ! preg_match( '~<p(?![^>]*\bifo-source-note\b)(?:\s[^>]*)?>~', $content, $m, PREG_OFFSET_CAPTURE ) ) {
			return $content;
		}
		$start = $m[0][1] + strlen( $m[0][0] );
		$rest  = substr( $content, $start, 12 );
		// An enumerated opening, a) i) (1) A. IV. 2., is a list item, not prose: no drop cap.
		if ( preg_match( '/^\s*[(\[]?(?:[a-z]|[A-Z]|[ivxlcdm]+|[IVXLCDM]+|\d+)[).\]]\s/u', wp_strip_all_tags( substr( $content, $start, 80 ) ) ) ) {
			return $content;
		}
		if ( ! preg_match( '/^(["“‘\']?)(\p{Lu}|\p{Ll}|\p{N})/u', $rest, $c ) ) {
			return $content;
		}
		if ( '' !== $c[1] ) {
			$mark = $c[1];
			$len  = strlen( $c[1] );
			$cls  = ' ifo-dc--quote';
			$mark = '“' === $mark || '"' === $mark ? '“' : $mark;
		} else {
			$mark = $c[2];
			$len  = strlen( $c[2] );
			$cls  = '';
		}
		$span = '<span class="ifo-dc' . $cls . '" aria-hidden="true"><span class="ifo-dc__mark">' . esc_html( $mark ) . '</span></span>'
			. ( '' === $cls ? '<span class="screen-reader-text">' . esc_html( $mark ) . '</span>' : '' );
		return substr( $content, 0, $start ) . $span . substr( $content, $start + $len );
	},
	25
);

// One-time switch to the diamond drop cap and the book face (December 2026).
add_action(
	'init',
	static function () {
		if ( get_option( 'ifo_reading_design_on' ) ) {
			return;
		}
		$o = (array) get_option( 'ifo_options', array() );
		$o['ty_dc']       = 1;
		$o['ty_dc_style'] = 'diamond';
		$o['ty_serif']    = 1;
		update_option( 'ifo_options', $o );
		update_option( 'ifo_reading_design_on', 1, false );
	}
);
