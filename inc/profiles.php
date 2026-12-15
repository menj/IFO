<?php
/**
 * Profiles: links to al Faruqi's records elsewhere (library authority files,
 * Wikidata, Wikipedia, Goodreads …) and to the site's own accounts, shown
 * as a row of icons and, for his records, given to search engines as the
 * `sameAs` of his structured data.
 *
 * Icons: assets/icons/social/ (Minimalist Social & Platform Icons Pack,
 * GPL; LinkedIn and Scribd from Font Awesome Free, CC BY 4.0). They are
 * printed inline in the scheme's colours.
 *
 * Settings: Appearance → IFO Options → General → Profiles.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Services the icons cover: host pattern → icon file and name.
 *
 * @return array<string,array{0:string,1:string}>
 */
function ifo_profile_services() {
	return array(
		'wikipedia.org'     => array( 'wikipedia', 'Wikipedia' ),
		'wikidata.org'      => array( 'wikidata', 'Wikidata' ),
		'viaf.org'          => array( 'viaf', 'VIAF' ),
		'isni.org'          => array( 'isni', 'ISNI' ),
		'worldcat.org'      => array( 'oclc', 'WorldCat' ),
		'oclc.org'          => array( 'oclc', 'OCLC' ),
		'orcid.org'         => array( 'orcid', 'ORCID' ),
		'goodreads.com'     => array( 'goodreads', 'Goodreads' ),
		'academia.edu'      => array( 'academia', 'Academia.edu' ),
		'scribd.com'        => array( 'scribd', 'Scribd' ),
		'issuu.com'         => array( 'issuu', 'Issuu' ),
		'youtube.com'       => array( 'youtube', 'YouTube' ),
		'youtu.be'          => array( 'youtube', 'YouTube' ),
		'facebook.com'      => array( 'facebook', 'Facebook' ),
		'x.com'             => array( 'x', 'X' ),
		'twitter.com'       => array( 'x', 'X' ),
		'instagram.com'     => array( 'instagram', 'Instagram' ),
		'threads.net'       => array( 'threads', 'Threads' ),
		'threads.com'       => array( 'threads', 'Threads' ),
		'bsky.app'          => array( 'bluesky', 'Bluesky' ),
		'linkedin.com'      => array( 'linkedin', 'LinkedIn' ),
		'tiktok.com'        => array( 'tiktok', 'TikTok' ),
		't.me'              => array( 'telegram', 'Telegram' ),
		'telegram.me'       => array( 'telegram', 'Telegram' ),
		'wa.me'             => array( 'whatsapp', 'WhatsApp' ),
		'whatsapp.com'      => array( 'whatsapp', 'WhatsApp' ),
		'medium.com'        => array( 'medium', 'Medium' ),
		'substack.com'      => array( 'substack', 'Substack' ),
		'soundcloud.com'    => array( 'soundcloud', 'SoundCloud' ),
		'spotify.com'       => array( 'spotify', 'Spotify' ),
		'vimeo.com'         => array( 'vimeo', 'Vimeo' ),
		'flickr.com'        => array( 'flickr', 'Flickr' ),
		'github.com'        => array( 'github', 'GitHub' ),
		'quora.com'         => array( 'quora', 'Quora' ),
		'reddit.com'        => array( 'reddit', 'Reddit' ),
		'pinterest.com'     => array( 'pinterest', 'Pinterest' ),
		'tumblr.com'        => array( 'tumblr', 'Tumblr' ),
		'discord.gg'        => array( 'discord', 'Discord' ),
		'discord.com'       => array( 'discord', 'Discord' ),
		'profiles.wordpress.org' => array( 'wordpress-profile', 'WordPress.org' ),
		'wordpress.com'     => array( 'wordpress', 'WordPress' ),
	);
}

/**
 * The service of a link, by its host; null for an unknown site.
 *
 * @param string $url Address.
 * @return array{0:string,1:string}|null
 */
function ifo_profile_service( $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $host ) {
		return null;
	}
	$best = null;
	$len  = 0;
	foreach ( ifo_profile_services() as $pattern => $service ) {
		if ( ( $host === $pattern || str_ends_with( $host, '.' . $pattern ) ) && strlen( $pattern ) > $len ) {
			$best = $service;
			$len  = strlen( $pattern );
		}
	}
	return $best;
}

/**
 * Links from an option: one address per line.
 *
 * @param string $key Option key.
 * @return string[]
 */
function ifo_profile_links( $key ) {
	$out = array();
	foreach ( preg_split( '/\R/', (string) ifo_opt( $key ) ) as $line ) {
		$url = esc_url_raw( trim( $line ), array( 'http', 'https' ) );
		if ( '' !== $url ) {
			$out[] = $url;
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * An icon's markup, inline so it takes the text colour.
 *
 * @param string $slug Icon file name without extension.
 * @return string
 */
function ifo_profile_icon( $slug ) {
	static $cache = array();
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}
	$file = IFO_DIR . '/assets/icons/social/' . sanitize_file_name( $slug ) . '.svg';
	$svg  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( '' === $svg ) {
		$svg = '<svg viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
	}
	$svg = (string) preg_replace( '~<title>.*?</title>~s', '', $svg );
	$svg = (string) preg_replace( '~\srole="[^"]*"~', '', $svg );
	$svg = (string) preg_replace( '~<svg\b~', '<svg aria-hidden="true" focusable="false" width="20" height="20" fill="currentColor"', $svg, 1 );
	$cache[ $slug ] = $svg;
	return $svg;
}

/**
 * Row of profile icons: al Faruqi's records first, then the site's accounts.
 *
 * @return string
 */
function ifo_render_profiles() {
	$links = array_merge( ifo_profile_links( 'pf_person' ), ifo_profile_links( 'pf_site' ) );
	if ( ! $links ) {
		return '';
	}
	$items = '';
	foreach ( array_unique( $links ) as $url ) {
		$service = ifo_profile_service( $url );
		$name    = $service ? $service[1] : (string) wp_parse_url( $url, PHP_URL_HOST );
		$items  .= '<li><a href="' . esc_url( $url ) . '" rel="me noopener" target="_blank" title="' . esc_attr( $name ) . '">'
			. ifo_profile_icon( $service ? $service[0] : '' )
			. '<span class="screen-reader-text">' . esc_html( $name ) . '</span></a></li>';
	}
	return '<ul class="ifo-profiles">' . $items . '</ul>';
}

add_action(
	'init',
	static function () {
		register_block_type(
			'ifo/profiles',
			array(
				'api_version'           => 3,
				'title'                 => __( 'IFO Profiles', 'ifo' ),
				'category'              => 'ifo',
				'icon'                  => 'share',
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( 'ifo-editor-blocks' ),
				'render_callback'       => 'ifo_render_profiles',
			)
		);
	},
	11
);

add_filter(
	'ifo_editor_blocks',
	static function ( $list ) {
		$list[] = array( 'name' => 'ifo/profiles', 'title' => __( 'IFO Profiles', 'ifo' ), 'icon' => 'share' );
		return $list;
	}
);

/**
 * Add al Faruqi's records as `sameAs` wherever his Person node is built.
 *
 * @param array $person Person node.
 * @return array
 */
function ifo_profile_same_as( $person ) {
	if ( isset( $person['@id'] ) && str_ends_with( (string) $person['@id'], '/schema/person/ismail-raji-al-faruqi' ) ) {
		$links = ifo_profile_links( 'pf_person' );
		if ( $links ) {
			$person['sameAs'] = $links;
		}
	}
	return $person;
}
add_filter( 'ifo_schema_person', 'ifo_profile_same_as' );
