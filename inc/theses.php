<?php
/**
 * Theses: the two academic theses are kept as books (post type ifo_book) but
 * live at /thesis/ and /thesis/<slug>/…, with their own shelf, and are left
 * off the /books/ shelf. Old /books/<thesis>/ addresses redirect.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a book (or a chapter of it) is a thesis.
 *
 * @param int|WP_Post $post Book or chapter.
 * @return bool
 */
function ifo_is_thesis( $post ) {
	$root = function_exists( 'ifo_book_root' ) ? ifo_book_root( $post ) : null;
	return $root && false !== stripos( ifo_book_kind( $root->ID ), 'thesis' );
}

/** Whether the current request is the /thesis/ shelf. */
function ifo_is_thesis_shelf() {
	return (bool) get_query_var( 'ifo_theses' );
}

add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'ifo_theses';
		return $vars;
	}
);

add_action(
	'init',
	static function () {
		add_rewrite_rule( '^thesis/?$', 'index.php?post_type=ifo_book&ifo_theses=1', 'top' );
		add_rewrite_rule( '^thesis/(.+?)/?$', 'index.php?ifo_book=$matches[1]', 'top' );
		if ( '1' !== get_option( 'ifo_thesis_rules' ) ) {
			update_option( 'ifo_flush_rewrites', 1, true );
			update_option( 'ifo_thesis_rules', '1', true );
		}
	},
	20
);

// Permalinks of theses and their chapters: /thesis/… instead of /books/….
add_filter(
	'post_type_link',
	static function ( $link, $post ) {
		if ( 'ifo_book' === $post->post_type && ifo_is_thesis( $post ) ) {
			$link = preg_replace( '~/books/~', '/thesis/', $link, 1 );
		}
		return $link;
	},
	10,
	2
);

// /books/<thesis>/… → /thesis/<thesis>/….
add_action(
	'template_redirect',
	static function () {
		if ( ! is_singular( 'ifo_book' ) || ! ifo_is_thesis( get_queried_object() ) ) {
			return;
		}
		$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( 0 === strpos( $path, '/books/' ) ) {
			wp_safe_redirect( get_permalink( get_queried_object() ), 301 );
			exit;
		}
	}
);

// The shelf template's heading and description on /thesis/.
add_filter(
	'render_block',
	static function ( $html, $block ) {
		if ( ! ifo_is_thesis_shelf() ) {
			return $html;
		}
		if ( 'core/heading' === $block['blockName'] && false !== strpos( $html, 'ifo-page-title' ) ) {
			return str_replace( '>Books</h1>', '>' . esc_html__( 'Theses', 'ifo' ) . '</h1>', $html );
		}
		if ( 'core/paragraph' === $block['blockName'] && false !== strpos( $html, 'ifo-term-description' ) ) {
			return preg_replace( '~(<p[^>]*>).*?</p>~s', '$1' . esc_html__( 'The theses of Isma’il Raji Al Faruqi for the Master’s degree and the doctorate in philosophy at Indiana University.', 'ifo' ) . '</p>', $html, 1 );
		}
		return $html;
	},
	10,
	2
);

add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( ifo_is_thesis_shelf() ) {
			$parts['title'] = __( 'Theses', 'ifo' );
		}
		return $parts;
	}
);
