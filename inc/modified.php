<?php
/**
 * Modified date: a "last updated" line on posts, a shortcode, a lock that
 * stops a save from changing the date, a date that can be set by hand, a
 * site-wide "last updated" time and an optional Last-Modified header.
 * Replaces the WP Last Modified Info plugin.
 *
 * Per-page settings are in the "Page options" box: lock (`_ifo_lm_lock`),
 * hide (`_ifo_lm_hide`). Settings and post fields saved by the old plugin are
 * carried over once.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Does this post type show the modified date?
 *
 * @param string $type Post type.
 * @return bool
 */
function ifo_modified_types_has( $type ) {
	return in_array( $type, ifo_option_types( 'lm_post_types' ), true );
}

if ( ifo_plugin_still_active( 'modified' ) ) {
	return;
}

/**
 * Carry over what the old plugin saved, once.
 */
function ifo_modified_import_legacy() {
	if ( get_option( 'ifo_lm_imported' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	update_option( 'ifo_lm_imported', 1, false );
	global $wpdb;
	// Post fields first: they are plain renames.
	$wpdb->query( "UPDATE {$wpdb->postmeta} SET meta_key = '_ifo_lm_lock' WHERE meta_key = '_lmt_disableupdate' AND meta_value = 'yes'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( "UPDATE {$wpdb->postmeta} SET meta_key = '_ifo_lm_hide', meta_value = '1' WHERE meta_key = '_lmt_disable' AND meta_value = 'yes'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	$old = get_option( 'lmt_plugin_global_settings' );
	if ( ! is_array( $old ) ) {
		return;
	}
	$saved = get_option( 'ifo_options', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$saved['lm_enabled']    = empty( $old['lmt_enable_last_modified_cb'] ) ? 0 : 1;
	$saved['lm_post_types'] = isset( $old['lmt_custom_post_types_list'] ) ? (array) $old['lmt_custom_post_types_list'] : array( 'post' );
	$saved['lm_position']   = isset( $old['lmt_show_last_modified_time_date_post'] ) && 'after_content' === $old['lmt_show_last_modified_time_date_post'] ? 'after' : 'before';
	if ( ! empty( $old['lmt_last_modified_info_template'] ) ) {
		$saved['lm_template'] = wp_strip_all_tags( htmlspecialchars_decode( (string) $old['lmt_last_modified_info_template'] ) );
	}
	$saved['lm_format']   = isset( $old['lmt_date_time_format'] ) ? (string) $old['lmt_date_time_format'] : '';
	$saved['lm_relative'] = isset( $old['lmt_last_modified_format_post'] ) && 'default' !== $old['lmt_last_modified_format_post'] ? 1 : 0;
	$saved['lm_gap']      = isset( $old['lmt_gap_on_post'] ) ? (int) ceil( (int) $old['lmt_gap_on_post'] / 60 ) : 0;
	update_option( 'ifo_options', ifo_feature_sanitize_merge( $saved ) );
}
add_action( 'admin_init', 'ifo_modified_import_legacy' );

/**
 * The "last updated" text of a post, or ''.
 *
 * @param WP_Post|int|null $post   Post.
 * @param string           $format Date format; empty uses the option.
 * @return string HTML.
 */
function ifo_modified_line( $post = null, $format = '' ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$published = (int) get_post_time( 'U', false, $post );
	$modified  = (int) get_post_modified_time( 'U', false, $post );
	if ( ( $modified - $published ) < (int) ifo_opt( 'lm_gap' ) * 60 ) {
		return '';
	}
	$format = '' !== $format ? $format : (string) ifo_opt( 'lm_format' );
	$format = '' !== $format ? $format : get_option( 'date_format' );
	$when   = ifo_opt( 'lm_relative' )
		/* translators: %s: time span such as "3 days" */
		? sprintf( __( '%s ago', 'ifo' ), human_time_diff( $modified, time() ) )
		: get_post_modified_time( $format, false, $post, true );

	$who    = 'author' === ifo_opt( 'lm_author' ) ? (int) $post->post_author : (int) get_post_meta( $post->ID, '_edit_last', true );
	$who    = $who ? $who : (int) $post->post_author;
	$tags   = array(
		'%modified_date%'  => '<time class="ifo-modified__time" datetime="' . esc_attr( get_post_modified_time( 'c', false, $post ) ) . '">' . esc_html( $when ) . '</time>',
		'%post_modified%'  => '<time class="ifo-modified__time" datetime="' . esc_attr( get_post_modified_time( 'c', false, $post ) ) . '">' . esc_html( $when ) . '</time>',
		'%published_date%' => esc_html( get_post_time( get_option( 'date_format' ), false, $post, true ) ),
		'%post_published%' => esc_html( get_post_time( get_option( 'date_format' ), false, $post, true ) ),
		'%author_name%'    => esc_html( (string) get_the_author_meta( 'display_name', $who ) ),
		'%post_author%'    => esc_html( (string) get_the_author_meta( 'display_name', $who ) ),
	);
	$line = trim( (string) ifo_opt( 'lm_template' ) );
	if ( '' === $line ) {
		return '';
	}
	$line = str_replace( array_keys( $tags ), array_values( $tags ), esc_html( $line ) );
	return '<p class="ifo-modified">' . $line . '</p>';
}

// Added to the text of posts.
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! ifo_opt( 'lm_enabled' ) || ! in_the_loop() || ! is_main_query() || ! is_singular() ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || ! ifo_modified_types_has( $post->post_type ) || get_post_meta( $post->ID, '_ifo_lm_hide', true ) ) {
			return $content;
		}
		$line = ifo_modified_line( $post );
		if ( '' === $line ) {
			return $content;
		}
		wp_enqueue_style( 'ifo-content', IFO_URI . '/css/content.css', array(), IFO_VERSION );
		return 'after' === ifo_opt( 'lm_position' ) ? $content . $line : $line . $content;
	},
	5
);

/*
 * Shortcode [modified]. The names the old plugin used keep working for pages
 * that already carry them.
 */
foreach ( array( 'modified', 'lmt-post-modified-info', 'lmt-page-modified-info' ) as $ifo_lm_tag ) {
	add_shortcode(
		$ifo_lm_tag,
		static function ( $atts ) {
			$atts = shortcode_atts(
				array(
					'id'     => 0,
					'format' => '',
				),
				$atts
			);
			$line = ifo_modified_line( $atts['id'] ? (int) $atts['id'] : null, sanitize_text_field( $atts['format'] ) );
			return preg_replace( '#^<p class="ifo-modified">(.*)</p>$#s', '<span class="ifo-modified">$1</span>', $line );
		}
	);
}
unset( $ifo_lm_tag );

add_shortcode(
	'lmt-site-modified-info',
	static function ( $atts ) {
		return ifo_site_modified( isset( $atts['format'] ) ? $atts['format'] : '' );
	}
);
add_shortcode(
	'site-modified',
	static function ( $atts ) {
		return ifo_site_modified( isset( $atts['format'] ) ? $atts['format'] : '' );
	}
);

/**
 * When anything on the site last changed, formatted.
 *
 * @param string $format Date format.
 * @return string
 */
function ifo_site_modified( $format = '' ) {
	$time = get_option( 'wplmi_site_global_update_info' ); // Same option as before, so the value carries over.
	if ( ! is_numeric( $time ) ) {
		return '';
	}
	$format = sanitize_text_field( (string) $format );
	return esc_html( date_i18n( '' !== $format ? $format : get_option( 'date_format' ), (int) $time ) );
}

// Remember the time of the last change anywhere on the site.
add_action(
	'save_post',
	static function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'publish' !== $post->post_status || ! is_post_type_viewable( $post->post_type ) ) {
			return;
		}
		update_option( 'wplmi_site_global_update_info', time(), false );
	},
	20,
	2
);

/*
 * The lock. Before a save is written, remember the date the post has now; if
 * the post is locked, keep it. Saving the Page options box applies a lock that
 * was only just ticked.
 */
$GLOBALS['ifo_lm_previous'] = array();

add_filter(
	'wp_insert_post_data',
	static function ( $data, $postarr ) {
		if ( empty( $postarr['ID'] ) || 'auto-draft' === $data['post_status'] || 'revision' === $data['post_type'] ) {
			return $data;
		}
		$existing = get_post( (int) $postarr['ID'] );
		if ( ! $existing || '0000-00-00 00:00:00' === $existing->post_modified ) {
			return $data;
		}
		$GLOBALS['ifo_lm_previous'][ (int) $postarr['ID'] ] = array( $existing->post_modified, $existing->post_modified_gmt );
		if ( 'yes' === get_post_meta( $existing->ID, '_ifo_lm_lock', true ) ) {
			$data['post_modified']     = $existing->post_modified;
			$data['post_modified_gmt'] = $existing->post_modified_gmt;
		}
		return $data;
	},
	99,
	2
);

/**
 * Apply the lock or a hand-set date after the Page options box is saved.
 *
 * @param int    $post_id Post ID.
 * @param string $custom  Date from the form (Y-m-d\TH:i), or ''.
 */
function ifo_modified_apply( $post_id, $custom = '' ) {
	global $wpdb, $ifo_lm_previous;
	$new = null;
	$post = get_post( $post_id );
	if ( ! $post ) {
		return;
	}
	if ( '' !== $custom && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $custom ) ) {
		$local = str_replace( 'T', ' ', $custom ) . ':00';
		if ( strtotime( $local ) >= strtotime( $post->post_date ) ) {
			$new = array( $local, get_gmt_from_date( $local ) );
		}
	} elseif ( 'yes' === get_post_meta( $post_id, '_ifo_lm_lock', true ) && isset( $ifo_lm_previous[ $post_id ] ) ) {
		$new = $ifo_lm_previous[ $post_id ];
	}
	if ( $new ) {
		$wpdb->update( $wpdb->posts, array( 'post_modified' => $new[0], 'post_modified_gmt' => $new[1] ), array( 'ID' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $post_id );
	}
}

// Last-Modified header on single pages.
add_action(
	'template_redirect',
	static function () {
		if ( ! ifo_opt( 'lm_header' ) || ! is_singular() || is_user_logged_in() || is_preview() || post_password_required() ) {
			return;
		}
		$time = get_post_modified_time( 'U', true, get_queried_object_id() );
		if ( $time ) {
			header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', (int) $time ) . ' GMT' );
		}
	},
	0
);
