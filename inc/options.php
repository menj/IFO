<?php
/**
 * Theme options: defaults, colour presets, getter and sanitiser.
 *
 * Everything is stored in one option row, `ifo_options`.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Colour roles, mapped to the theme.json palette slugs they drive.
 *
 * @return array<string,array{slug:string,label:string}>
 */
function ifo_colour_roles() {
	return array(
		'cream'       => array( 'slug' => 'base', 'label' => __( 'Cream (page background)', 'ifo' ) ),
		'ink'         => array( 'slug' => 'contrast', 'label' => __( 'Ink (body text)', 'ifo' ) ),
		'gold'        => array( 'slug' => 'accent-1', 'label' => __( 'Gold', 'ifo' ) ),
		'bronze'      => array( 'slug' => 'accent-2', 'label' => __( 'Bronze (dark gold)', 'ifo' ) ),
		'gold_light'  => array( 'slug' => 'ifo-gold-light', 'label' => __( 'Pale gold', 'ifo' ) ),
		'midnight'    => array( 'slug' => 'accent-3', 'label' => __( 'Midnight (header, bands)', 'ifo' ) ),
		'navy'        => array( 'slug' => 'accent-5', 'label' => __( 'Navy (footer, headings)', 'ifo' ) ),
		'royal'       => array( 'slug' => 'accent-4', 'label' => __( 'Royal navy (buttons, links)', 'ifo' ) ),
		'glow'        => array( 'slug' => 'ifo-glow', 'label' => __( 'Glow (menu bar, pattern stars)', 'ifo' ) ),
		'lights'      => array( 'slug' => 'ifo-lights', 'label' => __( 'Header light streaks', 'ifo' ) ),
		'line'        => array( 'slug' => 'accent-6', 'label' => __( 'Pattern line', 'ifo' ) ),
	);
}

/**
 * Built-in colour schemes. "classic" matches the 2024 design file.
 *
 * @return array<string,array{label:string,colours:array<string,string>}>
 */
function ifo_colour_presets() {
	return array(
		'classic'  => array(
			'label'   => __( 'Classic navy and gold', 'ifo' ),
			'colours' => array(
				'cream' => '#fdf5e0', 'ink' => '#1c2142', 'gold' => '#c5974b', 'bronze' => '#9e6d2f', 'gold_light' => '#e3c48a',
				'midnight' => '#0c112e', 'navy' => '#151d46', 'royal' => '#252f61', 'glow' => '#2c588b', 'lights' => '#45b4ff', 'line' => '#e4e2e8',
			),
		),
		'emerald'  => array(
			'label'   => __( 'Emerald and gold', 'ifo' ),
			'colours' => array(
				'cream' => '#fbf6e6', 'ink' => '#14261f', 'gold' => '#c39a4e', 'bronze' => '#94692c', 'gold_light' => '#e6cb8f',
				'midnight' => '#06201a', 'navy' => '#0d3328', 'royal' => '#165440', 'glow' => '#2f8a68', 'lights' => '#5fe0b0', 'line' => '#e3e8e2',
			),
		),
		'maroon'   => array(
			'label'   => __( 'Maroon and gold', 'ifo' ),
			'colours' => array(
				'cream' => '#fcf4e8', 'ink' => '#2a1517', 'gold' => '#c49a52', 'bronze' => '#946629', 'gold_light' => '#e5c893',
				'midnight' => '#230a0e', 'navy' => '#3a1218', 'royal' => '#5c1d27', 'glow' => '#9a3a47', 'lights' => '#ff9a7a', 'line' => '#ebe2e1',
			),
		),
		'graphite' => array(
			'label'   => __( 'Graphite and brass', 'ifo' ),
			'colours' => array(
				'cream' => '#f6f4ef', 'ink' => '#1d1f23', 'gold' => '#b8954f', 'bronze' => '#8a6a2e', 'gold_light' => '#dcc38e',
				'midnight' => '#121417', 'navy' => '#202329', 'royal' => '#33373f', 'glow' => '#5b6b80', 'lights' => '#c9d6ea', 'line' => '#e2e3e6',
			),
		),
	);
}

/**
 * Default option values.
 *
 * @return array<string,mixed>
 */
function ifo_option_defaults() {
	$works = array(
		__( 'Al Tawhid: Its Implications for Thought and Life', 'ifo' ),
		__( 'Christian Ethics', 'ifo' ),
		__( 'The Cultural Atlas of Islam', 'ifo' ),
		__( 'Islamization of Knowledge', 'ifo' ),
		__( 'Trialogue of the Abrahamic Faiths', 'ifo' ),
		__( 'Islam and Other Faiths', 'ifo' ),
	);
	$items = array();
	foreach ( $works as $title ) {
		$items[] = array( 'title' => $title, 'url' => '' );
	}

	$defaults = array(
		// General.
		'header_quote'       => '',
		'header_quote_cite'  => '',
		'logo_id'            => 0,
		'show_pennant'       => 1,
		// Hero.
		'hero_arabic'        => 'إسماعيل راجي الفاروقي',
		'hero_name'          => 'Isma’il Raji’ al-Faruqi',
		'hero_text'          => __( 'Palestinian-American philosopher and scholar of comparative religion (1921–1986), remembered for his work on tawhid, Islamic thought and the Islamization of knowledge.', 'ifo' ),
		'hero_button_label'  => __( 'Read More', 'ifo' ),
		'hero_button_url'    => '/biography/',
		'portrait_id'        => 0,
		// Works grid.
		'features_heading'   => __( 'Major Works', 'ifo' ),
		'features_numbered'  => 1,
		'features'           => $items,
		// Video.
		'video_heading'      => __( 'Watch and Listen', 'ifo' ),
		'video_url'          => '',
		'video_title'        => '',
		'video_text'         => '',
		// Search band.
		'search_heading'     => __( 'Search the Archive', 'ifo' ),
		'search_text'        => __( 'Find articles, books, lectures, journal entries and reviews by and about al-Faruqi.', 'ifo' ),
		'search_placeholder' => __( 'Search articles, books and the journal', 'ifo' ),
		// Footer.
		'footer_about_title' => __( 'About us', 'ifo' ),
		'footer_about'       => __( 'Ismail Faruqi Online preserves and shares the life, works and legacy of Isma’il Raji’ al-Faruqi.', 'ifo' ),
		'footer_email'       => 'contact@ismailfaruqi.com',
		'footer_phone'       => '',
		'footer_contact'     => '',
		'footer_copyright'   => '© {year} Ismail Faruqi Online · <a href="/legal-notice/">Legal Notice</a> · <a href="/privacy-policy/">Privacy Policy</a>',
		// Colours.
		'colour_preset'      => 'classic',
		'colours'            => ifo_colour_presets()['classic']['colours'],
		// Security.
		'disable_app_passwords' => 1,
		'disable_xmlrpc'        => 1,
		'hide_generator'        => 1,
		'disable_file_edit'     => 1,
		'block_user_enum'       => 1,
		// Legacy content.
		'legacy_shortcodes'     => 1,
		'legacy_video_meta'     => 1,
		'redirect_news'         => 1,
		// Content seed.
		'seed_on_activate'      => 1,
	);

	/**
	 * Filter the default theme options.
	 *
	 * @param array $defaults Default values.
	 */
	return apply_filters( 'ifo_option_defaults', $defaults );
}

/**
 * All saved options merged over defaults (cached per request).
 *
 * @return array<string,mixed>
 */
function ifo_options() {
	static $cache = null;
	if ( null === $cache || doing_action( 'update_option_ifo_options' ) ) {
		$saved = get_option( 'ifo_options', array() );
		$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), ifo_option_defaults() );
		$cache['colours'] = wp_parse_args( (array) $cache['colours'], ifo_option_defaults()['colours'] );
	}
	return $cache;
}

/**
 * On/off switch read straight from the database, safe to call before `init`
 * (it never touches translated defaults). Used by the security and legacy
 * modules, which hook in while the theme loads.
 *
 * @param string $key Switch key.
 * @return bool
 */
function ifo_flag( $key ) {
	$on_by_default = array(
		'disable_app_passwords' => 1,
		'disable_xmlrpc'        => 1,
		'hide_generator'        => 1,
		'disable_file_edit'     => 1,
		'block_user_enum'       => 1,
		'legacy_shortcodes'     => 1,
		'legacy_video_meta'     => 1,
		'redirect_news'         => 1,
		'seed_on_activate'      => 1,
	);
	$saved = get_option( 'ifo_options', array() );
	if ( is_array( $saved ) && array_key_exists( $key, $saved ) ) {
		return (bool) $saved[ $key ];
	}
	return ! empty( $on_by_default[ $key ] );
}

/**
 * One option value.
 *
 * @param string $key     Option key.
 * @param mixed  $default Fallback when the key is unknown.
 * @return mixed
 */
function ifo_opt( $key, $default = null ) {
	$o = ifo_options();
	return array_key_exists( $key, $o ) ? $o[ $key ] : $default;
}

/**
 * Normalise a link field: allow site-relative paths, anchors and full URLs.
 *
 * @param string $url Raw value.
 * @return string
 */
function ifo_sanitize_link( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( '/' === $url[0] || '#' === $url[0] ) {
		return esc_url_raw( $url, array( 'http', 'https' ) ) ? sanitize_text_field( $url ) : '';
	}
	return esc_url_raw( $url, array( 'http', 'https', 'mailto' ) );
}

/**
 * Resolve a stored link for output (relative paths become absolute).
 *
 * @param string $url Stored value.
 * @return string
 */
function ifo_link( $url ) {
	$url = (string) $url;
	if ( '' !== $url && '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		return home_url( $url );
	}
	return $url;
}

/**
 * Sanitise the whole options array on save.
 *
 * @param mixed $input Posted values.
 * @return array<string,mixed>
 */
function ifo_sanitize_options( $input ) {
	$d   = ifo_option_defaults();
	$in  = is_array( $input ) ? wp_unslash( $input ) : array();
	$out = array();

	$text = array( 'header_quote_cite', 'hero_arabic', 'hero_name', 'hero_button_label', 'features_heading', 'video_heading', 'video_title', 'search_heading', 'search_placeholder', 'footer_about_title', 'footer_contact', 'footer_phone' );
	foreach ( $text as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $d[ $k ];
	}

	$area = array( 'header_quote', 'hero_text', 'search_text', 'footer_about' );
	foreach ( $area as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : $d[ $k ];
	}

	$allowed = array(
		'a'      => array( 'href' => true, 'title' => true, 'target' => true, 'rel' => true ),
		'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array(), 'br' => array(), 'p' => array(),
		'span'   => array( 'lang' => true, 'dir' => true, 'class' => true ),
	);
	$out['video_text']       = isset( $in['video_text'] ) ? wp_kses( $in['video_text'], $allowed ) : $d['video_text'];
	$out['footer_copyright'] = isset( $in['footer_copyright'] ) ? wp_kses( $in['footer_copyright'], $allowed ) : $d['footer_copyright'];

	$out['hero_button_url'] = isset( $in['hero_button_url'] ) ? ifo_sanitize_link( $in['hero_button_url'] ) : $d['hero_button_url'];
	$out['video_url']       = isset( $in['video_url'] ) ? esc_url_raw( trim( $in['video_url'] ), array( 'http', 'https' ) ) : '';
	$out['footer_email']    = isset( $in['footer_email'] ) ? sanitize_email( $in['footer_email'] ) : '';

	foreach ( array( 'logo_id', 'portrait_id' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? absint( $in[ $k ] ) : 0;
	}

	$checks = array( 'show_pennant', 'features_numbered', 'disable_app_passwords', 'disable_xmlrpc', 'hide_generator', 'disable_file_edit', 'block_user_enum', 'legacy_shortcodes', 'legacy_video_meta', 'redirect_news', 'seed_on_activate' );
	foreach ( $checks as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}

	$out['features'] = array();
	$rows            = isset( $in['features'] ) && is_array( $in['features'] ) ? $in['features'] : array();
	for ( $i = 0; $i < 6; $i++ ) {
		$row               = isset( $rows[ $i ] ) && is_array( $rows[ $i ] ) ? $rows[ $i ] : array();
		$out['features'][] = array(
			'title' => isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '',
			'url'   => isset( $row['url'] ) ? ifo_sanitize_link( $row['url'] ) : '',
		);
	}

	$presets              = ifo_colour_presets();
	$preset               = isset( $in['colour_preset'] ) ? sanitize_key( $in['colour_preset'] ) : 'classic';
	$out['colour_preset'] = ( isset( $presets[ $preset ] ) || 'custom' === $preset ) ? $preset : 'classic';
	$out['colours']       = array();
	$base                 = isset( $presets[ $out['colour_preset'] ] ) ? $presets[ $out['colour_preset'] ]['colours'] : $d['colours'];
	foreach ( ifo_colour_roles() as $role => $meta ) {
		$hex                     = isset( $in['colours'][ $role ] ) ? sanitize_hex_color( $in['colours'][ $role ] ) : '';
		$out['colours'][ $role ] = $hex ? $hex : $base[ $role ];
	}

	return $out;
}
