<?php
/**
 * Apply a revised bibliography without re-importing unrelated site content.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

const IFO_BIBLIOGRAPHY_REVISION = '2026-12-16-3';
const IFO_BIBLIOGRAPHY_LEGACY_BLOB = '4ca9841d0e7ba48e54543fc00898a63ac4be3025';
const IFO_BIBLIOGRAPHY_ANNOTATED_BLOB = '0da6602167dac368949eaf067946e3213f035087';
const IFO_BIBLIOGRAPHY_UNLINKED_BLOB = '16c16cd3114490dc8a90bb9f5a82d6264030dd34';
const IFO_BIBLIOGRAPHY_CLEAN_BLOB = '7a2052acfaa7d3dae63477cc82dd3e67f56245a6';

const IFO_BIBLIOGRAPHY_PREVIOUS_BLOBS = array(
	IFO_BIBLIOGRAPHY_LEGACY_BLOB,
	IFO_BIBLIOGRAPHY_ANNOTATED_BLOB,
	IFO_BIBLIOGRAPHY_UNLINKED_BLOB,
	IFO_BIBLIOGRAPHY_CLEAN_BLOB,
);

/**
 * Canonical page content, maintained by the seed builder.
 *
 * @return string
 */
function ifo_bibliography_content() {
	$seed = ifo_seed_data();
	if ( is_wp_error( $seed ) ) {
		return '';
	}
	foreach ( $seed['pages'] as $page ) {
		if ( 'bibliography' === ( $page['slug'] ?? '' ) ) {
			return (string) ( $page['content'] ?? '' );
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
	$page = get_page_by_path( 'bibliography', OBJECT, 'page' );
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
	return in_array( ifo_bibliography_fingerprint( $page->post_content ), IFO_BIBLIOGRAPHY_PREVIOUS_BLOBS, true ) ? 'previous' : 'local';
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
	if ( ! $approved && ! in_array( $hash, IFO_BIBLIOGRAPHY_PREVIOUS_BLOBS, true ) ) {
		return new WP_Error( 'ifo_bibliography_local', __( 'Local bibliography edits were preserved. Approve replacement only after reviewing them.', 'ifo' ) );
	}
	update_post_meta( $page->ID, '_ifo_bibliography_previous_content', wp_slash( $current ) );
	if ( get_post_meta( $page->ID, '_ifo_bibliography_previous_content', true ) !== $current ) {
		return new WP_Error( 'ifo_bibliography_backup', __( 'The previous bibliography could not be backed up. No content was replaced.', 'ifo' ) );
	}
	wp_save_post_revision( $page->ID );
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
