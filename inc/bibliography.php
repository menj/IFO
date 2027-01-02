<?php
/**
 * Apply a revised bibliography without re-importing unrelated site content.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

const IFO_BIBLIOGRAPHY_REVISION = 'f41d18713115b27ad57e559332a94b53db732d3d';
const IFO_BIBLIOGRAPHY_COVERS_BLOB = '2f33b14283c91dc38f9a2d77001ed76409fa4cda';
const IFO_BIBLIOGRAPHY_CHAPTERS_BLOB = '6bd85ac065f0f51bb7d2dd6acec0aa5db56348cc';
const IFO_BIBLIOGRAPHY_WORKS_ON_BLOB = 'f3d5f4c2b73e9904c87ff29cdd18d99a7e5afe1f';
const IFO_BIBLIOGRAPHY_LINKED_NIEBUHR_BLOB = '1942417af6b33605434f49abe65f577cd64f8587';
const IFO_BIBLIOGRAPHY_LEGACY_BLOB = '4ca9841d0e7ba48e54543fc00898a63ac4be3025';
const IFO_BIBLIOGRAPHY_ANNOTATED_BLOB = '0da6602167dac368949eaf067946e3213f035087';
const IFO_BIBLIOGRAPHY_UNLINKED_BLOB = '16c16cd3114490dc8a90bb9f5a82d6264030dd34';
const IFO_BIBLIOGRAPHY_CLEAN_BLOB = '7a2052acfaa7d3dae63477cc82dd3e67f56245a6';
const IFO_BIBLIOGRAPHY_LINKED_BLOB = '67581d64749c90473cf723e0b124b54e43c775af';
const IFO_BIBLIOGRAPHY_CATALOGUE_BLOB = 'a7faeec1290e809df3f7ef02da47025973c53ee1';
const IFO_BIBLIOGRAPHY_REVIEW_BLOB = 'b8a2d6485751235d074e9491c88192876158c42f';
const IFO_BIBLIOGRAPHY_SERIES_BLOB = '09f6847c22fb715e8ac90d501a28e118c0da235e';
const IFO_BIBLIOGRAPHY_LINK_BLOB = 'c25778583635f2dfb65b5aac5635ef51d28b8bef';
const IFO_BIBLIOGRAPHY_NIEBUHR_BLOB = '005504b00c75d34883737d0d78dab3db053b645a';
const IFO_BIBLIOGRAPHY_ARTICLES_BLOB = '6ab343161d3db254d4504d0e3c4d225e9b648b43';

const IFO_BIBLIOGRAPHY_PREVIOUS_BLOBS = array(
	IFO_BIBLIOGRAPHY_LEGACY_BLOB,
	IFO_BIBLIOGRAPHY_ANNOTATED_BLOB,
	IFO_BIBLIOGRAPHY_UNLINKED_BLOB,
	IFO_BIBLIOGRAPHY_CLEAN_BLOB,
	IFO_BIBLIOGRAPHY_LINKED_BLOB,
	IFO_BIBLIOGRAPHY_CATALOGUE_BLOB,
	IFO_BIBLIOGRAPHY_ARTICLES_BLOB,
	IFO_BIBLIOGRAPHY_REVIEW_BLOB,
	IFO_BIBLIOGRAPHY_SERIES_BLOB,
	IFO_BIBLIOGRAPHY_LINK_BLOB,
	IFO_BIBLIOGRAPHY_NIEBUHR_BLOB,
	IFO_BIBLIOGRAPHY_LINKED_NIEBUHR_BLOB,
	IFO_BIBLIOGRAPHY_WORKS_ON_BLOB,
	IFO_BIBLIOGRAPHY_CHAPTERS_BLOB,
	IFO_BIBLIOGRAPHY_COVERS_BLOB,
);

/**
 * Canonical page content, maintained by the seed builder.
 *
 * @return string
 */
function ifo_bibliography_content() {
	$seed = ifo_seed_data();
	if ( is_wp_error( $seed ) || ! is_array( $seed['pages'] ?? null ) ) {
		return '';
	}
	foreach ( $seed['pages'] as $page ) {
		if ( 'bibliography' === ( $page['slug'] ?? '' ) ) {
			// A partial deployment must never replace the saved page with stale data.
			$content = $page['content'] ?? null;
			return is_string( $content ) && IFO_BIBLIOGRAPHY_REVISION === ifo_bibliography_fingerprint( $content ) ? $content : '';
		}
	}
	return '';
}

/**
 * The existing page, without creating or publishing a replacement.
 *
 * @return WP_Post|null
 */
function ifo_bibliography_page() {
	$page = get_page_by_path( 'bibliography', OBJECT, array( 'page' ) );
	return $page instanceof WP_Post && 'page' === $page->post_type && 'trash' !== $page->post_status ? $page : null;
}

/**
 * Git-compatible fingerprint of the exact content, including UTF-8 bytes.
 *
 * @param string $content Raw post content.
 * @return string
 */
function ifo_bibliography_fingerprint( $content ) {
	return sha1( 'blob ' . strlen( $content ) . "\0" . $content );
}

/**
 * Match a shipped edition, allowing only newline conversion by the editor.
 * Keep the exact raw fingerprint for backup and concurrency checks.
 *
 * @param string $content Saved page content.
 * @return bool
 */
function ifo_bibliography_is_previous( $content ) {
	$lf = str_replace( "\r\n", "\n", $content );
	if ( in_array( ifo_bibliography_fingerprint( $lf ), IFO_BIBLIOGRAPHY_PREVIOUS_BLOBS, true ) ) {
		return true;
	}

	// Editors may drop a final newline. Never strip a locally added one.
	return ! str_ends_with( $lf, "\n" )
		&& in_array( ifo_bibliography_fingerprint( $lf . "\n" ), IFO_BIBLIOGRAPHY_PREVIOUS_BLOBS, true );
}

/**
 * Serve a recognised old edition from the new seed before do_blocks() runs.
 * Public requests never change the saved post, revisions or review state.
 *
 * @param string $content Main page content.
 * @return string
 */
function ifo_bibliography_render_current( $content ) {
	if ( is_admin() || ! is_page( 'bibliography' ) || is_preview() || ! is_main_query() || ! in_the_loop() || ! is_string( $content ) ) {
		return $content;
	}
	$page = get_queried_object();
	if ( ! ( $page instanceof WP_Post ) || get_the_ID() !== $page->ID || 'bibliography' !== $page->post_name || $page->post_parent || 'publish' !== $page->post_status || post_password_required( $page ) ) {
		return $content;
	}
	if ( $page->post_content !== $content || ! ifo_bibliography_is_previous( $content ) ) {
		return $content;
	}
	$latest = ifo_bibliography_content();
	return '' !== $latest ? $latest : $content;
}
add_filter( 'the_content', 'ifo_bibliography_render_current', 1 );

/**
 * Point the page's links to articles and reviews at their addresses on this
 * site, whatever its permalinks, and leave out a link whose text is not here.
 *
 * @param string $content Rendered page content.
 * @return string
 */
function ifo_bibliography_resolve_links( $content ) {
	if ( is_admin() || ! is_page( 'bibliography' ) || ! is_string( $content ) ) {
		return $content;
	}
	return (string) preg_replace_callback(
		'~\s*<a href="/(?:articles|reviews)/([a-z0-9-]+)/"([^>]*)>(.*?)</a>~s',
		static function ( $m ) {
			$post = get_page_by_path( $m[1], OBJECT, 'post' );
			return $post && 'publish' === $post->post_status ? ' <a href="' . esc_url( get_permalink( $post ) ) . '"' . $m[2] . '>' . $m[3] . '</a>' : '';
		},
		$content
	);
}
add_filter( 'the_content', 'ifo_bibliography_resolve_links', 12 );

/**
 * Set the covers listed in content/bibliography-covers.json beside their
 * entries. The saved page is not changed; the lightbox opens each cover.
 *
 * @param string $content Rendered page content.
 * @return string
 */
function ifo_bibliography_covers( $content ) {
	if ( is_admin() || is_feed() || ! is_page( 'bibliography' ) || ! is_string( $content ) ) {
		return $content;
	}
	$covers = wp_json_file_decode( IFO_DIR . '/content/bibliography-covers.json', array( 'associative' => true ) );
	foreach ( is_array( $covers ) ? $covers : array() as $cover ) {
		$url  = IFO_URI . '/assets/img/bibliography/' . $cover['file'];
		$link = sprintf( '<a class="ifo-bib-cover" href="%1$s"><img src="%1$s" width="%2$d" height="%3$d" alt="%4$s" loading="lazy" decoding="async" /></a>', esc_url( $url ), (int) $cover['width'], (int) $cover['height'], esc_attr( $cover['alt'] ) );
		// The book's own entry: its title first, or after its authors, not an article inside the book.
		$entry   = '~<li>((?:(?!</li>|<em>|&quot;|&#8220;|“).)*<em>' . preg_quote( $cover['title'], '~' ) . '</em>(?:(?!</li>).)*)</li>~su';
		$updated = preg_replace_callback(
			$entry,
			static function ( $m ) use ( $link ) {
				return '<li class="has-cover">' . $link . '<span>' . $m[1] . '</span></li>';
			},
			$content,
			1
		);
		$content = null === $updated ? $content : $updated;
	}
	return $content;
}
add_filter( 'the_content', 'ifo_bibliography_covers', 13 );

/**
 * Compare the saved page with the known prior and new editions.
 *
 * @return string missing, unavailable, current, previous or local.
 */
function ifo_bibliography_status() {
	$page = ifo_bibliography_page();
	if ( ! $page ) {
		return 'missing';
	}
	$content = ifo_bibliography_content();
	if ( '' === $content ) {
		return 'unavailable';
	}
	if ( $content === $page->post_content ) {
		return 'current';
	}
	return ifo_bibliography_is_previous( $page->post_content ) ? 'previous' : 'local';
}

/**
 * Update only the bibliography's content, protecting concurrent local edits.
 * Keep an exact private backup even on sites with revisions disabled.
 *
 * @param string $expected Fingerprint of the reviewed existing page.
 * @param bool   $approved Whether replacement of local edits was approved.
 * @return int|WP_Error Existing page ID or error.
 */
function ifo_bibliography_update_page( $expected, $approved = false ) {
	$page = ifo_bibliography_page();
	if ( ! $page || ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_post', $page->ID ) ) {
		return new WP_Error( 'ifo_bibliography_access', __( 'The bibliography is missing or cannot be edited by this account.', 'ifo' ) );
	}
	$content = ifo_bibliography_content();
	if ( '' === $content ) {
		return new WP_Error( 'ifo_bibliography_seed', __( 'The bundled bibliography is unavailable.', 'ifo' ) );
	}
	$current = $page->post_content;
	$hash = ifo_bibliography_fingerprint( $current );
	if ( ! is_string( $expected ) || ! hash_equals( $hash, $expected ) ) {
		return new WP_Error( 'ifo_bibliography_conflict', __( 'The page changed since it was reviewed. Refresh the Content tab and review it again.', 'ifo' ) );
	}
	if ( $content === $current ) {
		return $page->ID;
	}
	if ( ! $approved && ! ifo_bibliography_is_previous( $current ) ) {
		return new WP_Error( 'ifo_bibliography_local', __( 'Local bibliography edits were preserved. Approve replacement only after reviewing them.', 'ifo' ) );
	}
	update_post_meta( $page->ID, '_ifo_bibliography_previous_content', wp_slash( $current ) );
	if ( get_post_meta( $page->ID, '_ifo_bibliography_previous_content', true ) !== $current ) {
		return new WP_Error( 'ifo_bibliography_backup', __( 'The previous bibliography could not be backed up. No content was replaced.', 'ifo' ) );
	}
	wp_save_post_revision( $page->ID );
	if ( get_post_field( 'post_content', $page->ID, 'raw' ) !== $current ) {
		return new WP_Error( 'ifo_bibliography_conflict', __( 'The page changed since it was reviewed. Refresh the Content tab and review it again.', 'ifo' ) );
	}
	$id = wp_update_post(
		wp_slash(
			array(
				'ID'           => $page->ID,
				'post_content' => $content,
			)
		),
		true
	);
	if ( ! is_wp_error( $id ) && $id ) {
		if ( get_post_field( 'post_content', $id, 'raw' ) !== $content ) {
			return new WP_Error( 'ifo_bibliography_verify', __( 'WordPress changed the bibliography during saving. Review the saved copy and the private backup.', 'ifo' ) );
		}
		update_option( 'ifo_bibliography_reviewed_revision', IFO_BIBLIOGRAPHY_REVISION, false );
	}
	return $id;
}

/**
 * On the first administrator visit, apply only to the known historical seed.
 * A page with any local changes remains untouched.
 */
function ifo_bibliography_maybe_upgrade() {
	if ( ! current_user_can( 'edit_theme_options' ) || wp_doing_ajax() || IFO_BIBLIOGRAPHY_REVISION === get_option( 'ifo_bibliography_reviewed_revision' ) ) {
		return;
	}
	$page = ifo_bibliography_page();
	if ( ! $page || 'publish' !== $page->post_status || ! current_user_can( 'edit_post', $page->ID ) ) {
		return;
	}
	$status = ifo_bibliography_status();
	if ( 'previous' === $status ) {
		ifo_bibliography_update_page( ifo_bibliography_fingerprint( $page->post_content ) );
	} elseif ( in_array( $status, array( 'current', 'local' ), true ) ) {
		update_option( 'ifo_bibliography_reviewed_revision', IFO_BIBLIOGRAPHY_REVISION, false );
	}
}
add_action( 'admin_init', 'ifo_bibliography_maybe_upgrade', 30 );

// The separate Content-tab action never re-imports the site seed.
add_action(
	'admin_post_ifo_apply_bibliography',
	static function () {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to update the bibliography.', 'ifo' ), 403 );
		}
		check_admin_referer( 'ifo_apply_bibliography' );
		$expected = isset( $_POST['ifo_bibliography_hash'] ) ? sanitize_text_field( wp_unslash( $_POST['ifo_bibliography_hash'] ) ) : '';
		if ( empty( $_POST['ifo_bibliography_confirm'] ) ) {
			wp_die( esc_html__( 'Review the existing bibliography and confirm replacement of this page only.', 'ifo' ), 400 );
		}
		$result = ifo_bibliography_update_page( $expected, true );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), 409 );
		}
		wp_safe_redirect( admin_url( 'themes.php?page=ifo-options#content' ) );
		exit;
	}
);

/**
 * The bibliography page's reference-list style.
 */
add_filter(
	'body_class',
	static function ( $classes ) {
		if ( is_page( 'bibliography' ) ) {
			$classes[] = 'ifo-bibliography';
		}
		return $classes;
	}
);
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_page( 'bibliography' ) ) {
			wp_enqueue_style( 'ifo-bibliography', IFO_URI . '/css/bibliography.css', array( 'ifo' ), IFO_VERSION );
		}
	}
);
