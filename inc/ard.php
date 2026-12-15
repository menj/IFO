<?php
/**
 * Agentic Resource Discovery: a read-only catalogue of public scholarly
 * resources. Implements ARD v0.91 discovery without claiming an MCP server,
 * registry, agent or any write capability.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Respect the site's public visibility and the owner's independent switch.
 *
 * @return bool
 */
function ifo_ard_enabled() {
	return (bool) get_option( 'blog_public' ) && (bool) ifo_opt( 'ard_manifest' );
}

/**
 * A supported link even on plain permalinks or hosts that reserve .well-known.
 *
 * @return string
 */
function ifo_ard_url() {
	return add_query_arg( 'ifo_ard', '1', home_url( '/' ) );
}

/**
 * Do not advertise drafts, private, protected, unlisted or explicitly
 * noindex items. This catalogue contains titles and public URLs only.
 *
 * @param WP_Post $post Candidate post.
 * @return bool
 */
function ifo_ard_public_post( $post ) {
	return is_post_publicly_viewable( $post )
		&& '' === $post->post_password
		&& ! get_post_meta( $post->ID, '_ifo_unlisted', true )
		&& ! in_array( 'noindex', (array) get_post_meta( $post->ID, 'rank_math_robots', true ), true )
		&& '1' !== (string) get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true );
}

/**
 * Create a real inline application/json dataset rather than advertising
 * nonexistent tools. Resolve published resources through WordPress so links
 * follow the live permalink structure and content updates automatically.
 *
 * @return array
 */
function ifo_ard_manifest() {
	$home = home_url( '/' );
	$host = strtolower( (string) wp_parse_url( $home, PHP_URL_HOST ) );
	if ( ! ifo_ard_enabled() || ! preg_match( '/^[a-z0-9.-]+$/D', $host ) ) {
		return array( 'entries' => array() );
	}

	$resources = array(
		array(
			'kind'  => 'website',
			'title' => wp_strip_all_tags( get_bloginfo( 'name' ) ),
			'url'   => $home,
		),
	);

	$pages = array();
	foreach ( array( 'about', 'biography', 'bibliography', 'credits' ) as $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $page instanceof WP_Post ) {
			$pages[] = $page;
		}
	}
	$books = get_posts(
		array(
			'post_type'        => 'ifo_book',
			'post_status'      => 'publish',
			'post_parent'      => 0,
			'has_password'     => false,
			'numberposts'      => 100,
			'orderby'          => 'title',
			'order'            => 'ASC',
			'suppress_filters' => false,
		)
	);
	$articles = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'has_password'     => false,
			'numberposts'      => 100,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => false,
		)
	);
	foreach ( array_merge( $pages, $books, $articles ) as $post ) {
		if ( ! ifo_ard_public_post( $post ) ) {
			continue;
		}
		$url = get_permalink( $post );
		if ( ! $url ) {
			continue;
		}
		$kind = $post->post_type;
		if ( 'ifo_book' === $kind ) {
			$kind = ifo_is_thesis( $post ) ? 'thesis' : 'book';
		}
		$resources[] = array(
			'kind'  => $kind,
			'title' => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
			'url'   => $url,
		);
	}

	return array(
		'entries' => array(
			array(
				'identifier'            => 'urn:air:' . $host . ':scholarly-archive',
				'displayName'           => 'Ismail Faruqi Online scholarly resource catalogue',
				'type'                  => 'application/json',
				'description'           => 'A read-only reference catalogue of publicly published resources about Isma’il Raji al Faruqi and his scholarly works.',
				'tags'                  => array( 'Islamic studies', 'comparative religion', 'bibliography', 'scholarly archive' ),
				'representativeQueries' => array(
					'Where can I read the biography of Isma’il Raji al Faruqi?',
					'Find published books and theses by Isma’il Raji al Faruqi.',
					'Find articles and bibliographic resources in the Ismail Faruqi Online archive.',
				),
				'data'                  => array(
					'website'   => $home,
					'scope'     => 'Selected public reference pages, up to 100 book or thesis records and up to 100 recent posts. No unpublished records or full text.',
					'resources' => $resources,
				),
			),
		),
	);
}

// A query alias works even when the web server does not forward .well-known.
add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'ifo_ard';
		return $vars;
	}
);

/**
 * Serve only the exact ARD path or its explicitly advertised query alias.
 * No rewrite flush, redirects, REST permissions or global robots changes.
 *
 * @param WP $wp WordPress request.
 */
function ifo_ard_serve( $wp ) {
	$path  = ifo_request_path();
	$alias = '/' === $path && '1' === ( $wp->query_vars['ifo_ard'] ?? '' );
	if ( '/.well-known/ard.json' !== $path && ! $alias ) {
		return;
	}

	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'get';
	nocache_headers();
	header( 'X-Content-Type-Options: nosniff' );
	if ( ! ifo_ard_enabled() ) {
		wp_send_json( array( 'error' => 'Not found' ), 404 );
	}
	if ( ! in_array( $method, array( 'get', 'head' ), true ) ) {
		header( 'Allow: GET, HEAD' );
		wp_send_json( array( 'error' => 'Method not allowed' ), 405 );
	}
	if ( 'head' === $method ) {
		status_header( 200 );
		header( 'Content-Type: application/json; charset=UTF-8' );
		exit;
	}
	wp_send_json( ifo_ard_manifest(), 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}
add_action( 'parse_request', 'ifo_ard_serve', 0 );

add_action(
	'wp_head',
	static function () {
		if ( ifo_ard_enabled() && ! is_feed() && ! is_embed() ) {
			printf( "<link rel=\"ard\" type=\"application/json\" href=\"%s\" />\n", esc_url( ifo_ard_url() ) );
		}
	},
	5
);
