<?php
/**
 * Reading time: "Reading time: 6 minutes" on posts and excerpts, and the
 * [reading_time] shortcode. Replaces the Reading Time WP plugin; its settings
 * are imported once, and its [rt_reading_time] shortcode keeps working.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

if ( ifo_plugin_still_active( 'reading_time' ) ) {
	return;
}

/**
 * Minutes needed to read a post, rounded up (at least 1).
 *
 * @param WP_Post|int|null $post Post.
 * @return int
 */
function ifo_reading_minutes( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 0;
	}
	$text  = preg_replace( '~</(?:p|h[1-6]|li|td|div)>|<br\b[^>]*>~i', ' ', strip_shortcodes( $post->post_content ) );
	$text  = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	$words = (int) preg_match_all( '/\S+/u', $text );
	$wpm   = max( 50, (int) ifo_opt( 'rd_wpm' ) );
	$extra = 0;
	if ( ifo_opt( 'rd_images' ) ) {
		// Each picture holds the eye a moment: 12 seconds for the first, 3 from the tenth on.
		$images = preg_match_all( '/<img\s/i', $post->post_content );
		for ( $i = 1; $i <= $images; $i++ ) {
			$extra += ( $i >= 10 ? 3 : 13 - $i ) * $wpm / 60;
		}
	}
	return max( 1, (int) ceil( ( $words + $extra ) / $wpm ) );
}

/**
 * The reading-time label as HTML.
 *
 * @param WP_Post|int|null $post  Post.
 * @param string           $label Label; empty uses the option.
 * @return string
 */
function ifo_reading_time_html( $post = null, $label = '' ) {
	$minutes = ifo_reading_minutes( $post );
	if ( ! $minutes ) {
		return '';
	}
	$label = '' !== $label ? $label : (string) ifo_opt( 'rd_label' );
	$unit  = 1 === $minutes ? ifo_opt( 'rd_one' ) : ifo_opt( 'rd_many' );
	return '<span class="ifo-reading-time">' . ( '' !== $label ? '<span class="ifo-reading-time__label">' . esc_html( $label ) . '</span> ' : '' )
		. '<span class="ifo-reading-time__value">' . (int) $minutes . ' ' . esc_html( $unit ) . '</span></span>';
}

/**
 * Does this post show reading time?
 *
 * @param WP_Post|null $post Post.
 * @return bool
 */
function ifo_reading_time_applies( $post ) {
	return $post && ifo_opt( 'rd_enabled' ) && in_array( $post->post_type, ifo_option_types( 'rd_post_types' ), true );
}

add_filter(
	'the_content',
	static function ( $content ) {
		$post = get_post();
		if ( ! in_the_loop() || ! is_main_query() || ! is_singular() || ! ifo_reading_time_applies( $post ) ) {
			return $content;
		}
		wp_enqueue_style( 'ifo-content', IFO_URI . '/css/content.css', array(), IFO_VERSION );
		$line = '<p class="ifo-reading-time-line">' . ifo_reading_time_html( $post ) . '</p>';
		return 'after' === ifo_opt( 'rd_position' ) ? $content . $line : $line . $content;
	},
	6
);

add_filter(
	'get_the_excerpt',
	static function ( $excerpt, $post ) {
		if ( ! ifo_opt( 'rd_excerpt' ) || ! ifo_reading_time_applies( $post ) || is_feed() ) {
			return $excerpt;
		}
		return wp_strip_all_tags( ifo_reading_time_html( $post ) ) . ' — ' . $excerpt;
	},
	20,
	2
);

foreach ( array( 'reading_time', 'rt_reading_time' ) as $ifo_rd_tag ) {
	add_shortcode(
		$ifo_rd_tag,
		static function ( $atts ) {
			$atts = shortcode_atts(
				array(
					'post_id' => 0,
					'label'   => '',
				),
				$atts
			);
			wp_enqueue_style( 'ifo-content', IFO_URI . '/css/content.css', array(), IFO_VERSION );
			return ifo_reading_time_html( $atts['post_id'] ? (int) $atts['post_id'] : null, sanitize_text_field( $atts['label'] ) );
		}
	);
}
unset( $ifo_rd_tag );
