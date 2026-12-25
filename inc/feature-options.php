<?php
/**
 * Options for the features that used to be separate plugins: guest authors,
 * abstract box, typography, citations, end mark, footnotes, unlisted posts,
 * hreflang and the login address. They live in the same `ifo_options` array
 * as everything else and are edited under Appearance → IFO Options.
 *
 * This file holds the defaults, the sanitising rules and the one-time import
 * of the settings the old plugins saved.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definition of every feature option: type, default and limits.
 *
 * Types: flag, text, key (one of `choices`), int (`min`, `max`), length
 * (a CSS length or number), hex, ids (comma-separated post IDs), types
 * (post type slugs), list (several of `choices`), area (plain text lines).
 *
 * @return array<string,array<string,mixed>>
 */
function ifo_feature_schema() {
	static $schema = null;
	if ( null !== $schema ) {
		return $schema;
	}
	$joins    = array( 'natural', 'comma', 'ampersand' );
	$formats  = array_keys( ifo_citation_styles() );
	$schema   = array(
		// Guest authors.
		'ga_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'ga_post_types'    => array( 'type' => 'types', 'default' => array( 'post' ) ),
		'ga_default'       => array( 'type' => 'text', 'default' => '' ),
		'ga_join'          => array( 'type' => 'key', 'default' => 'natural', 'choices' => $joins ),
		'ga_singular_only' => array( 'type' => 'flag', 'default' => 0 ),

		// Reorder.
		'ro_taxonomies'    => array( 'type' => 'taxes', 'default' => array( 'category' ) ),
		'ro_new'           => array( 'type' => 'key', 'default' => 'top', 'choices' => array( 'top', 'bottom' ) ),
		'ro_adjacent'      => array( 'type' => 'flag', 'default' => 1 ),

		// Abstract box.
		'ab_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'ab_style'         => array( 'type' => 'key', 'default' => 'modern', 'choices' => array( 'modern', 'academic', 'minimal', 'card', 'ruled', 'editorial', 'summary' ) ),
		'ab_hover'         => array( 'type' => 'flag', 'default' => 1 ),
		'ab_schema'        => array( 'type' => 'flag', 'default' => 1 ),
		'ab_schema_type'   => array( 'type' => 'key', 'default' => 'CreativeWork', 'choices' => array( 'CreativeWork', 'ScholarlyArticle', 'Article' ) ),
		'ab_radius'        => array( 'type' => 'int', 'default' => 12, 'min' => 0, 'max' => 40 ),

		// Typography: justification.
		'ty_justify'       => array( 'type' => 'flag', 'default' => 1 ),
		'ty_scope'         => array( 'type' => 'key', 'default' => 'content', 'choices' => array( 'content', 'all' ) ),
		'ty_hyphen'        => array( 'type' => 'flag', 'default' => 1 ),
		'ty_mobile_off'    => array( 'type' => 'flag', 'default' => 0 ),
		'ty_exclude'       => array( 'type' => 'text', 'default' => '.ifo-arabic, .wp-block-ifo-abstract' ),
		// Typography: drop cap.
		'ty_dc'            => array( 'type' => 'flag', 'default' => 0 ),
		'ty_dc_style'      => array( 'type' => 'key', 'default' => 'drop', 'choices' => array( 'drop', 'raised', 'diamond' ) ),
		'ty_serif'         => array( 'type' => 'flag', 'default' => 1 ),
		'ty_dc_lines'      => array( 'type' => 'int', 'default' => 3, 'min' => 2, 'max' => 4 ),
		'ty_dc_font'       => array( 'type' => 'key', 'default' => 'heading', 'choices' => array( 'heading', 'inherit', 'custom' ) ),
		'ty_dc_custom'     => array( 'type' => 'text', 'default' => '' ),
		'ty_dc_colour'     => array( 'type' => 'hex', 'default' => '' ),
		'ty_dc_mobile_off' => array( 'type' => 'flag', 'default' => 0 ),
		// Typography: text flow.
		'ty_widows'        => array( 'type' => 'flag', 'default' => 0 ),
		'ty_widow_min'     => array( 'type' => 'int', 'default' => 3, 'min' => 1, 'max' => 10 ),
		'ty_widow_pull'    => array( 'type' => 'int', 'default' => 3, 'min' => 1, 'max' => 10 ),
		'ty_dash'          => array( 'type' => 'flag', 'default' => 0 ),
		'ty_single'        => array( 'type' => 'flag', 'default' => 0 ),
		'ty_units'         => array( 'type' => 'flag', 'default' => 0 ),
		'ty_unit_list'     => array( 'type' => 'text', 'default' => 'km cm mm m kg g mg lb oz ml l BC AD BCE CE AH' ),
		'ty_caps'          => array( 'type' => 'flag', 'default' => 0 ),
		'ty_numbers'       => array( 'type' => 'flag', 'default' => 0 ),
		'ty_amps'          => array( 'type' => 'flag', 'default' => 0 ),
		'ty_hang'          => array( 'type' => 'flag', 'default' => 0 ),
		'ty_urls'          => array( 'type' => 'flag', 'default' => 0 ),
		// Typography: measure.
		'ty_line_height'   => array( 'type' => 'length', 'default' => '' ),
		'ty_para_spacing'  => array( 'type' => 'length', 'default' => '' ),
		'ty_max_width'     => array( 'type' => 'length', 'default' => '' ),

		// Citations.
		'ci_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'ci_auto'          => array( 'type' => 'flag', 'default' => 0 ),
		'ci_position'      => array( 'type' => 'key', 'default' => 'bottom', 'choices' => array( 'top', 'bottom' ) ),
		'ci_post_types'    => array( 'type' => 'types', 'default' => array( 'post' ) ),
		'ci_exclude'       => array( 'type' => 'ids', 'default' => '' ),
		'ci_formats'       => array( 'type' => 'list', 'default' => $formats, 'choices' => $formats ),
		'ci_exports'       => array( 'type' => 'list', 'default' => array( 'bibtex', 'ris', 'endnote', 'csl-json', 'cff', 'dublin-core' ), 'choices' => array( 'bibtex', 'ris', 'endnote', 'csl-json', 'cff', 'dublin-core' ) ),
		'ci_display'       => array( 'type' => 'key', 'default' => 'dropdown', 'choices' => array( 'dropdown', 'tabs', 'buttons' ) ),
		'ci_default'       => array( 'type' => 'key', 'default' => 'apa', 'choices' => $formats ),
		'ci_et_al'         => array( 'type' => 'int', 'default' => 3, 'min' => 1, 'max' => 99 ),
		'ci_scholar'       => array( 'type' => 'flag', 'default' => 1 ),
		'ci_bib_style'     => array( 'type' => 'key', 'default' => 'apa', 'choices' => $formats ),
		'ci_analytics'     => array( 'type' => 'flag', 'default' => 0 ),

		// Pull quotes.
		'pq_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'pq_post_types'    => array( 'type' => 'types', 'default' => array( 'post', 'ifo_book' ) ),
		'pq_auto'          => array( 'type' => 'flag', 'default' => 1 ),
		'pq_min_words'     => array( 'type' => 'int', 'default' => 150, 'min' => 0, 'max' => 100000 ),
		'pq_exclude'       => array( 'type' => 'ids', 'default' => '' ),

		// End mark.
		'em_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'em_post_types'    => array( 'type' => 'types', 'default' => array( 'post', 'ifo_book' ) ),
		'em_type'          => array( 'type' => 'key', 'default' => 'image', 'choices' => array( 'symbol', 'image' ) ),
		'em_symbol'        => array( 'type' => 'text', 'default' => '∎' ),
		'em_image_id'      => array( 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => PHP_INT_MAX ),
		'em_size'          => array( 'type' => 'int', 'default' => 26, 'min' => 8, 'max' => 64 ),
		'em_min_words'     => array( 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => 100000 ),
		'em_exclude'       => array( 'type' => 'ids', 'default' => '' ),
		'em_schema'        => array( 'type' => 'flag', 'default' => 0 ),
		'em_schema_type'   => array( 'type' => 'key', 'default' => 'WebPageElement', 'choices' => array( 'WebPageElement', 'CreativeWork' ) ),

		// Footnotes written as ((like this)) inside a post.
		'fn_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'fn_combine'       => array( 'type' => 'flag', 'default' => 1 ),
		'fn_tooltips'      => array( 'type' => 'flag', 'default' => 1 ),
		'fn_style'         => array( 'type' => 'key', 'default' => 'decimal', 'choices' => array( 'decimal', 'decimal-leading-zero', 'lower-alpha', 'upper-alpha', 'lower-roman', 'upper-roman', 'symbol' ) ),
		'fn_symbol'        => array( 'type' => 'text', 'default' => '*' ),

		// Unlisted posts.
		'ul_enabled'       => array( 'type' => 'flag', 'default' => 1 ),

		// Hreflang.
		'hl_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'hl_html_lang'     => array( 'type' => 'flag', 'default' => 0 ),
		'hl_post_types'    => array( 'type' => 'types', 'default' => array( 'post', 'page', 'ifo_book' ) ),

		// Modified date.
		'lm_enabled'       => array( 'type' => 'flag', 'default' => 0 ),
		'lm_post_types'    => array( 'type' => 'types', 'default' => array( 'post' ) ),
		'lm_position'      => array( 'type' => 'key', 'default' => 'before', 'choices' => array( 'before', 'after' ) ),
		'lm_template'      => array( 'type' => 'text', 'default' => 'Last updated: %modified_date%' ),
		'lm_format'        => array( 'type' => 'text', 'default' => '' ),
		'lm_relative'      => array( 'type' => 'flag', 'default' => 0 ),
		'lm_gap'           => array( 'type' => 'int', 'default' => 0, 'min' => 0, 'max' => 525600 ),
		'lm_author'        => array( 'type' => 'key', 'default' => 'editor', 'choices' => array( 'editor', 'author' ) ),
		'lm_header'        => array( 'type' => 'flag', 'default' => 0 ),

		// Reading time.
		'rd_enabled'       => array( 'type' => 'flag', 'default' => 0 ),
		'rd_post_types'    => array( 'type' => 'types', 'default' => array( 'post' ) ),
		'rd_position'      => array( 'type' => 'key', 'default' => 'before', 'choices' => array( 'before', 'after' ) ),
		'rd_excerpt'       => array( 'type' => 'flag', 'default' => 0 ),
		'rd_wpm'           => array( 'type' => 'int', 'default' => 250, 'min' => 50, 'max' => 1000 ),
		'rd_label'         => array( 'type' => 'text', 'default' => 'Reading time:' ),
		'rd_one'           => array( 'type' => 'text', 'default' => 'minute' ),
		'rd_many'          => array( 'type' => 'text', 'default' => 'minutes' ),
		'rd_images'        => array( 'type' => 'flag', 'default' => 1 ),

		// Search addresses.
		'sp_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'sp_base'          => array( 'type' => 'slug', 'default' => 'search' ),

		// Table of contents.
		'toc_enabled'      => array( 'type' => 'flag', 'default' => 1 ),
		'toc_post_types'   => array( 'type' => 'types', 'default' => array( 'post', 'page', 'ifo_book' ) ),
		'toc_min'          => array( 'type' => 'int', 'default' => 3, 'min' => 2, 'max' => 20 ),
		'toc_tags'         => array( 'type' => 'list', 'default' => array( 'h2', 'h3' ), 'choices' => array( 'h2', 'h3', 'h4', 'h5', 'h6' ) ),
		'toc_position'     => array( 'type' => 'key', 'default' => 'before_first_heading', 'choices' => array( 'before_first_heading', 'after_first_paragraph', 'top' ) ),
		'toc_title'        => array( 'type' => 'text', 'default' => 'Contents' ),
		'toc_collapsible'  => array( 'type' => 'flag', 'default' => 1 ),
		'toc_collapsed'    => array( 'type' => 'flag', 'default' => 0 ),

		// Translations of chapters in other languages.
		'tr_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'tr_tap'           => array( 'type' => 'flag', 'default' => 1 ),
		'tr_label'         => array( 'type' => 'text', 'default' => 'English translation of this chapter' ),

		// Profiles.
		'pf_person'        => array( 'type' => 'area', 'default' => '' ),
		'pf_site'          => array( 'type' => 'area', 'default' => '' ),

		// Bible references linked to The Bible Exposed.
		'bx_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'bx_base'          => array( 'type' => 'text', 'default' => 'https://thebible.exposed/bible/' ),

		// Wikipedia Preview.
		'wp_enabled'       => array( 'type' => 'flag', 'default' => 1 ),
		'wp_detect'        => array( 'type' => 'flag', 'default' => 1 ),

		// Login address.
		'login_slug'       => array( 'type' => 'slug', 'default' => '' ),
		'login_redirect'   => array( 'type' => 'slug', 'default' => '404' ),
	);
	return $schema;
}

/**
 * Read a feature switch before after_setup_theme without evaluating translated
 * theme defaults. WordPress caches get_option() for the current request.
 *
 * @param string $key Feature option.
 * @return mixed
 */
function ifo_feature_opt( $key ) {
	$saved = get_option( 'ifo_options', array() );
	if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
		return $saved[ $key ];
	}
	$schema = ifo_feature_schema();
	return $schema[ $key ]['default'] ?? null;
}

/**
 * Defaults of the feature options.
 *
 * @return array<string,mixed>
 */
function ifo_feature_defaults() {
	return wp_list_pluck( ifo_feature_schema(), 'default' );
}
add_filter(
	'ifo_option_defaults',
	static function ( $defaults ) {
		return array_merge( $defaults, ifo_feature_defaults() );
	}
);

/**
 * Public post types a feature can apply to.
 *
 * @return string[]
 */
function ifo_feature_post_types() {
	return array_values( array_diff( array_keys( get_post_types( array( 'public' => true ) ) ), array( 'attachment' ) ) );
}

/**
 * Taxonomies with an admin screen, for options that pick taxonomies.
 *
 * @return string[]
 */
function ifo_feature_taxonomies() {
	return array_values( array_diff( array_keys( get_taxonomies( array( 'show_ui' => true ) ) ), array( 'post_format', 'wp_pattern_category', 'link_category', 'nav_menu' ) ) );
}

/**
 * Sanitise a CSS length, or a bare number (for line-height).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function ifo_sanitize_length( $value ) {
	$value = trim( (string) $value );
	return preg_match( '/^-?(?:\d+|\d*\.\d+)(?:px|em|rem|ch|%|vw|vh|pt|ex)?$/', $value ) ? $value : '';
}

/**
 * Sanitise the feature options out of a posted array.
 *
 * @param array $in Posted (unslashed) options.
 * @return array<string,mixed>
 */
function ifo_feature_sanitize( $in ) {
	$out  = array();
	$form = ! empty( $in['_ifo_features_form'] );
	foreach ( ifo_feature_schema() as $key => $def ) {
		$has = array_key_exists( $key, $in );
		// Not from the options form and not set: keep the default. Only the form can say "off" by leaving a box unticked.
		if ( ! $has && ! $form ) {
			$out[ $key ] = $def['default'];
			continue;
		}
		$raw = $has ? $in[ $key ] : null;
		if ( ! in_array( $def['type'], array( 'types', 'taxes', 'list' ), true ) && ! is_scalar( $raw ) && null !== $raw ) {
			$out[ $key ] = $def['default'];
			continue;
		}
		switch ( $def['type'] ) {
			case 'flag':
				$out[ $key ] = empty( $raw ) ? 0 : 1;
				break;
			case 'key':
				$raw         = sanitize_text_field( (string) $raw );
				$out[ $key ] = in_array( $raw, $def['choices'], true ) ? $raw : $def['default'];
				break;
			case 'int':
				$out[ $key ] = $has ? max( $def['min'], min( $def['max'], (int) $raw ) ) : $def['default'];
				break;
			case 'length':
				$out[ $key ] = ifo_sanitize_length( $raw );
				break;
			case 'hex':
				$out[ $key ] = sanitize_hex_color( (string) $raw ) ? sanitize_hex_color( (string) $raw ) : '';
				break;
			case 'ids':
				$ids         = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $raw ) ) );
				$out[ $key ] = implode( ', ', array_unique( $ids ) );
				break;
			case 'types':
				$out[ $key ] = array_values( array_intersect( array_map( 'sanitize_key', array_filter( (array) $raw, 'is_string' ) ), ifo_feature_post_types() ) );
				break;
			case 'taxes':
				$out[ $key ] = array_values( array_intersect( array_map( 'sanitize_key', array_filter( (array) $raw, 'is_string' ) ), ifo_feature_taxonomies() ) );
				break;
			case 'list':
				$out[ $key ] = array_values( array_intersect( array_filter( (array) $raw, 'is_string' ), $def['choices'] ) );
				if ( ! $out[ $key ] ) {
					$out[ $key ] = array_slice( $def['choices'], 0, 1 );
				}
				break;
			case 'slug':
				$out[ $key ] = sanitize_title( (string) $raw );
				break;
			case 'area':
				$out[ $key ] = sanitize_textarea_field( (string) $raw );
				break;
			default:
				$out[ $key ] = sanitize_text_field( (string) $raw );
		}
	}
	// Words that WordPress itself answers to cannot be a login address.
	if ( '' !== $out['login_slug'] && in_array( $out['login_slug'], ifo_login_forbidden_slugs(), true ) ) {
		$out['login_slug'] = '';
	}
	if ( '' === $out['sp_base'] ) {
		$out['sp_base'] = 'search';
	}
	if ( '' === $out['login_redirect'] ) {
		$out['login_redirect'] = '404';
	}
	return $out;
}

/**
 * Names of the plugins these features replace, keyed by a constant or
 * function that is present while the plugin is active.
 *
 * @return array<string,string> Feature => plugin name.
 */
function ifo_replaced_plugins() {
	$found = array();
	$map   = array(
		'guest_authors' => array( 'CGA_VERSION', 'Custom Guest Authors' ),
		'abstract'      => array( 'ABSTRACT_BOX_VERSION', 'Abstract Box' ),
		'typography'    => array( 'Auto_Justify_Content', 'Auto Justify Content' ),
		'citations'     => array( 'citepress_get_citation_styles', 'CitePress' ),
		'login_url'     => array( 'WPS_HIDE_LOGIN_BASENAME', 'WPS Hide Login' ),
		'endmark'       => array( 'Endmark_Plugin', 'Endmark' ),
		'footnotes'     => array( 'FME_VERSION', 'Footnotes Made Easy' ),
		'unlist'        => array( 'Unlist_Posts', 'Unlist Posts & Pages' ),
		'hreflang'      => array( 'HREFMASTER_VERSION', 'HrefMaster' ),
		'contact'       => array( 'WPCF7_VERSION', 'Contact Form 7' ),
		'modified'      => array( 'WPLMI_VERSION', 'WP Last Modified Info' ),
		'reading_time'  => array( 'Reading_Time_WP', 'Reading Time WP' ),
		'search'        => array( 'wpseosearch_base', 'Pretty Search Permalinks' ),
		'wikipedia'     => array( 'WIKIPEDIAPREVIEW_VERSION', 'Wikipedia Preview' ),
		'reorder'       => array( 'RPWC_OPTIONS_2', 'Reorder Post Within Categories' ),
	);
	foreach ( $map as $feature => $test ) {
		if ( defined( $test[0] ) || class_exists( $test[0], false ) || function_exists( $test[0] ) ) {
			$found[ $feature ] = $test[1];
		}
	}
	return $found;
}

/**
 * Is the plugin that used to provide this feature still active? When it is,
 * the theme's version stays out of the way so nothing runs twice.
 *
 * @param string $feature Feature key from ifo_replaced_plugins().
 * @return bool
 */
function ifo_plugin_still_active( $feature ) {
	return array_key_exists( $feature, ifo_replaced_plugins() );
}

/**
 * Post types an option lists, falling back to `post`.
 *
 * @param string $key Option key.
 * @return string[]
 */
function ifo_option_types( $key ) {
	$types = (array) ifo_opt( $key );
	return $types ? $types : array( 'post' );
}

/**
 * Take over the settings the old plugins saved, once. Runs in wp-admin by an
 * administrator; later changes are made in IFO Options only.
 */
function ifo_features_import_legacy() {
	if ( get_option( 'ifo_features_imported' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	update_option( 'ifo_features_imported', IFO_VERSION, false );

	$saved = get_option( 'ifo_options', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$set   = static function ( $key, $value ) use ( &$saved ) {
		if ( ! array_key_exists( $key, $saved ) ) {
			$saved[ $key ] = $value;
		}
	};

	// Custom Guest Authors.
	if ( false !== get_option( 'cga_join_style', false ) ) {
		$set( 'ga_join', get_option( 'cga_join_style' ) );
		$set( 'ga_default', (string) get_option( 'cga_default_guest_author', '' ) );
		$set( 'ga_singular_only', 'singular' === get_option( 'cga_apply_on', 'all' ) ? 1 : 0 );
		$set( 'ga_post_types', (array) get_option( 'cga_enabled_post_types', array( 'post' ) ) );
	}

	// Abstract Box.
	$ab = get_option( 'abstract_box_options', false );
	if ( is_array( $ab ) ) {
		$map = array( 'style' => 'ab_style', 'hover_effect' => 'ab_hover', 'enable_schema' => 'ab_schema', 'schema_type' => 'ab_schema_type', 'border_radius' => 'ab_radius' );
		foreach ( $map as $from => $to ) {
			if ( isset( $ab[ $from ] ) ) {
				$set( $to, is_bool( $ab[ $from ] ) ? (int) $ab[ $from ] : $ab[ $from ] );
			}
		}
	}

	// Auto Justify Content.
	$ajc = array(
		'ajc_enabled'             => 'ty_justify',
		'ajc_hyphen'              => 'ty_hyphen',
		'ajc_mobile'              => 'ty_mobile_off',
		'ajc_exclude'             => 'ty_exclude',
		'ajc_dc_enabled'          => 'ty_dc',
		'ajc_dc_style'            => 'ty_dc_style',
		'ajc_dc_lines'            => 'ty_dc_lines',
		'ajc_dc_mobile'           => 'ty_dc_mobile_off',
		'ajc_dc_color'            => 'ty_dc_colour',
		'ajc_prevent_widows'      => 'ty_widows',
		'ajc_widow_min_length'    => 'ty_widow_min',
		'ajc_widow_max_pull'      => 'ty_widow_pull',
		'ajc_dash_spacing'        => 'ty_dash',
		'ajc_single_char_spacing' => 'ty_single',
		'ajc_unit_spacing'        => 'ty_units',
		'ajc_unit_list'           => 'ty_unit_list',
		'ajc_style_caps'          => 'ty_caps',
		'ajc_style_numbers'       => 'ty_numbers',
		'ajc_style_amps'          => 'ty_amps',
		'ajc_hanging_punctuation' => 'ty_hang',
		'ajc_wrap_urls'           => 'ty_urls',
		'ajc_line_height'         => 'ty_line_height',
		'ajc_paragraph_spacing'   => 'ty_para_spacing',
		'ajc_max_width'           => 'ty_max_width',
	);
	foreach ( $ajc as $from => $to ) {
		$value = get_option( $from, null );
		if ( null === $value ) {
			continue;
		}
		if ( 'ty_mobile_off' === $to || 'ty_dc_mobile_off' === $to ) {
			$value = $value ? 0 : 1; // The old switch said "apply on mobile"; the new one says "off on mobile".
		}
		$set( $to, is_bool( $value ) || in_array( $value, array( '0', '1' ), true ) ? (int) $value : $value );
	}
	$scope = get_option( 'ajc_scope', null );
	if ( null !== $scope ) {
		$set( 'ty_scope', 'all' === $scope ? 'all' : 'content' );
	}

	// CitePress.
	$cp = get_option( 'citepress_setting', false );
	if ( is_array( $cp ) ) {
		$set( 'ci_auto', isset( $cp['auto_display'] ) && 'yes' === $cp['auto_display'] ? 1 : 0 );
		$set( 'ci_position', isset( $cp['display_position'] ) && 'top' === $cp['display_position'] ? 'top' : 'bottom' );
		$set( 'ci_scholar', isset( $cp['show_google_scholar'] ) && 'no' === $cp['show_google_scholar'] ? 0 : 1 );
		if ( ! empty( $cp['post_types'] ) ) {
			$set( 'ci_post_types', (array) $cp['post_types'] );
		}
		if ( ! empty( $cp['enabled_formats'] ) ) {
			$set( 'ci_formats', (array) $cp['enabled_formats'] );
		}
		if ( ! empty( $cp['enabled_export_formats'] ) ) {
			$set( 'ci_exports', (array) $cp['enabled_export_formats'] );
		}
		if ( isset( $cp['et_al_threshold'] ) ) {
			$set( 'ci_et_al', (int) $cp['et_al_threshold'] );
		}
		if ( isset( $cp['excluded_posts'] ) ) {
			$set( 'ci_exclude', (string) $cp['excluded_posts'] );
		}
	}

	// Endmark.
	$em = get_option( 'endmark_settings', false );
	if ( is_array( $em ) ) {
		$set( 'em_enabled', empty( $em['enabled'] ) ? 0 : 1 );
		$set( 'em_post_types', isset( $em['post_types'] ) ? (array) $em['post_types'] : array( 'post' ) );
		$set( 'em_type', isset( $em['type'] ) && 'image' === $em['type'] ? 'image' : 'symbol' );
		if ( ! empty( $em['symbol'] ) ) {
			$set( 'em_symbol', (string) $em['symbol'] );
		}
		if ( ! empty( $em['image_id'] ) ) {
			$set( 'em_image_id', (int) $em['image_id'] );
		}
		if ( ! empty( $em['image_size_px'] ) ) {
			$set( 'em_size', (int) $em['image_size_px'] );
		}
		if ( ! empty( $em['min_word_count'] ) ) {
			$set( 'em_min_words', (int) $em['min_word_count'] );
		}
	}

	// Footnotes Made Easy.
	$fn = get_option( 'swas_footnote_options', false );
	if ( is_array( $fn ) ) {
		$set( 'fn_combine', empty( $fn['combine_identical_notes'] ) ? 0 : 1 );
		$set( 'fn_tooltips', empty( $fn['pretty_tooltips'] ) ? 0 : 1 );
		if ( ! empty( $fn['list_style_type'] ) ) {
			$set( 'fn_style', sanitize_key( $fn['list_style_type'] ) );
		}
		if ( ! empty( $fn['list_style_symbol'] ) ) {
			$set( 'fn_symbol', html_entity_decode( (string) $fn['list_style_symbol'], ENT_QUOTES, 'UTF-8' ) );
		}
	}

	// HrefMaster.
	if ( false !== get_option( 'hrefmaster_post_types', false ) ) {
		$set( 'hl_post_types', (array) get_option( 'hrefmaster_post_types' ) );
		$set( 'hl_html_lang', 'true' === get_option( 'hrefmaster_enable_html_lang', 'false' ) ? 1 : 0 );
	}

	// WPS Hide Login.
	$slug = get_option( 'whl_page', '' );
	if ( is_string( $slug ) && '' !== $slug ) {
		$set( 'login_slug', sanitize_title( $slug ) );
		$set( 'login_redirect', sanitize_title( (string) get_option( 'whl_redirect_admin', '404' ) ) );
	}

	// Unlist Posts & Pages: the IDs become a flag on each post.
	$hidden = get_option( 'unlist_posts', array() );
	if ( is_array( $hidden ) ) {
		foreach ( array_filter( array_map( 'absint', $hidden ) ) as $id ) {
			update_post_meta( $id, '_ifo_unlisted', 1 );
		}
	}

	// Reading Time WP.
	$rt = get_option( 'rt_reading_time_options' );
	if ( is_array( $rt ) ) {
		$set( 'rd_enabled', empty( $rt['before_content'] ) ? 0 : 1 );
		$set( 'rd_excerpt', empty( $rt['before_excerpt'] ) ? 0 : 1 );
		$set( 'rd_post_types', isset( $rt['post_types'] ) ? array_keys( array_filter( (array) $rt['post_types'] ) ) : array( 'post' ) );
		$set( 'rd_wpm', isset( $rt['wpm'] ) ? (int) $rt['wpm'] : 250 );
		$set( 'rd_images', empty( $rt['exclude_images'] ) ? 1 : 0 );
		foreach ( array( 'label' => 'rd_label', 'postfix' => 'rd_many', 'postfix_singular' => 'rd_one' ) as $from => $to ) {
			if ( isset( $rt[ $from ] ) ) {
				$set( $to, trim( wp_strip_all_tags( (string) $rt[ $from ] ) ) );
			}
		}
	}
	// Pretty Search Permalinks.
	if ( false !== get_option( 'wpseosearch_base', false ) ) {
		$set( 'sp_base', (string) get_option( 'wpseosearch_base' ) );
	}

	update_option( 'ifo_options', ifo_feature_sanitize_merge( $saved ) );
}
add_action( 'admin_init', 'ifo_features_import_legacy' );

/**
 * Sanitise the feature keys of an options array while leaving the rest as is.
 *
 * @param array $options Saved options.
 * @return array
 */
function ifo_feature_sanitize_merge( $options ) {
	return array_merge( $options, ifo_feature_sanitize( $options ) );
}

/**
 * Words the login address cannot be: query variables and paths WordPress uses.
 *
 * @return string[]
 */
function ifo_login_forbidden_slugs() {
	$wp = new WP();
	return array_merge( $wp->public_query_vars, $wp->private_query_vars, array( 'wp-admin', 'wp-login', 'wp-content', 'wp-includes', 'wp-json', 'feed', 'admin', 'login-php' ) );
}

// Tell an administrator when a replaced plugin can be switched off.
add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'activate_plugins' ) || ! ifo_replaced_plugins() ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && 'plugins' !== $screen->id && 'appearance_page_ifo-options' !== $screen->id ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: plugin names */
					__( 'The IFO theme now provides the features of these plugins, so they can be deactivated: %s. While one is active, the theme’s own version of that feature stays off.', 'ifo' ),
					implode( ', ', ifo_replaced_plugins() )
				)
			)
		);
	}
);

/**
 * One-time repair (1.10.2): an earlier import saved every switch that was on
 * by default as off. Put those back to their defaults once; after that, the
 * Typography and Reading Tools tabs decide.
 */
function ifo_features_repair() {
	if ( get_option( 'ifo_features_repaired' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	update_option( 'ifo_features_repaired', 1, false );
	$saved = get_option( 'ifo_options', array() );
	if ( ! is_array( $saved ) || ! get_option( 'ifo_features_imported' ) ) {
		return;
	}
	foreach ( ifo_feature_schema() as $key => $def ) {
		if ( 'flag' === $def['type'] && 1 === $def['default'] && isset( $saved[ $key ] ) && empty( $saved[ $key ] ) ) {
			$saved[ $key ] = 1;
		}
	}
	update_option( 'ifo_options', $saved );
}
add_action( 'admin_init', 'ifo_features_repair', 20 );
