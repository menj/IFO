<?php
/**
 * Manual order of posts within a category (or any taxonomy term). Replaces
 * the Reorder Post Within Categories plugin and reads its data: one `_rpwc2`
 * row per post and term, the term ID as the value, ranked by meta ID.
 *
 * Under Posts → Reorder, pick a term and drag its posts into order. On the
 * term's archive page, ranked posts then follow that order (unranked posts,
 * such as new ones, come first).
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'RPWC_OPTIONS_2' ) ) {
	return; // The plugin is still active.
}

/**
 * Taxonomies whose terms can be ordered.
 *
 * @return string[]
 */
function ifo_reorder_taxonomies() {
	return apply_filters( 'ifo_reorder_taxonomies', array( 'category' ) );
}

/**
 * IDs of the terms that have a manual order.
 *
 * @return int[]
 */
function ifo_ranked_terms() {
	global $wpdb;
	$ids = get_option( 'ifo_ranked_terms', null );
	if ( ! is_array( $ids ) ) {
		// First use: take over whatever the old plugin ranked.
		$ids = array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_rpwc2'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		update_option( 'ifo_ranked_terms', $ids, false );
	}
	return $ids;
}

/**
 * Post IDs of a term in manual order, ranked ones only.
 *
 * @param int $term_id Term ID.
 * @return int[]
 */
function ifo_reorder_ranked_ids( $term_id ) {
	global $wpdb;
	return array_map(
		'intval',
		$wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_rpwc2' AND meta_value = %d ORDER BY meta_id ASC", $term_id )
		)
	);
}

// Admin screen.
add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'edit.php', __( 'Reorder posts', 'ifo' ), __( 'Reorder', 'ifo' ), 'edit_others_posts', 'ifo-reorder', 'ifo_reorder_page' );
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'posts_page_ifo-reorder' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'ifo-reorder', IFO_URI . '/css/reorder.css', array(), IFO_VERSION );
		wp_enqueue_script( 'ifo-reorder', IFO_URI . '/js/reorder.js', array( 'jquery-ui-sortable' ), IFO_VERSION, true );
		wp_localize_script(
			'ifo-reorder',
			'ifoReorder',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'ifo_reorder' ),
				'saved'   => __( 'Order saved.', 'ifo' ),
				'saving'  => __( 'Saving…', 'ifo' ),
				'unsaved' => __( 'Unsaved changes', 'ifo' ),
				'error' => __( 'The order could not be saved.', 'ifo' ),
			)
		);
	}
);

/**
 * Posts that the current user may reorder, directly assigned to the term.
 *
 * @param WP_Term $term Term.
 * @return WP_Post[]
 */
function ifo_reorder_editable_posts( $term ) {
	$posts = get_posts(
		array(
			'post_type'        => 'any',
			'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'numberposts'      => -1,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => true,
			'tax_query'        => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id, 'include_children' => false ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return array_values(
		array_filter(
			$posts,
			static function ( $post ) {
				return current_user_can( 'edit_post', $post->ID );
			}
		)
	);
}

/**
 * The Reorder screen.
 */
function ifo_reorder_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$taxes = ifo_reorder_taxonomies();
	// phpcs:ignore WordPress.Security.NonceVerification
	$term_id = isset( $_GET['term'] ) ? absint( $_GET['term'] ) : 0;
	$term    = $term_id ? get_term( $term_id ) : null;
	echo '<div class="wrap ifo-reorder"><header class="ifo-reorder__head"><h1>' . esc_html__( 'Reorder posts', 'ifo' ) . '</h1><p class="ifo-reorder__lede">' . esc_html__( 'Choose a category, then drag its posts into the order they should appear on the site.', 'ifo' ) . '</p></header>';
	echo '<nav class="ifo-reorder__tabs" aria-label="' . esc_attr__( 'Categories', 'ifo' ) . '">';
	foreach ( $taxes as $tax ) {
		foreach ( get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) ) as $t ) {
			$url = add_query_arg( array( 'page' => 'ifo-reorder', 'term' => $t->term_id ), admin_url( 'edit.php' ) );
			printf( '<a class="ifo-reorder__tab%s" href="%s"%s><span>%s</span><b>%d</b></a>', $term_id === $t->term_id ? ' is-active' : '', esc_url( $url ), $term_id === $t->term_id ? ' aria-current="page"' : '', esc_html( $t->name ), (int) $t->count );
		}
	}
	echo '</nav>';

	if ( ! $term || is_wp_error( $term ) || ! in_array( $term->taxonomy, $taxes, true ) ) {
		echo '<div class="ifo-reorder__empty">' . esc_html__( 'Pick a category above to see its posts.', 'ifo' ) . '</div></div>';
		return;
	}
	$ranked = ifo_reorder_ranked_ids( $term->term_id );
	$posts  = ifo_reorder_editable_posts( $term );
	$by_id  = array();
	foreach ( $posts as $p ) {
		$by_id[ $p->ID ] = $p;
	}
	$list = array();
	foreach ( $ranked as $id ) {
		if ( isset( $by_id[ $id ] ) ) {
			$list[] = $by_id[ $id ];
			unset( $by_id[ $id ] );
		}
	}
	$list = array_merge( array_values( $by_id ), $list ); // Unranked first, as on the site.
	printf( '<ol id="ifo-reorder-list" class="ifo-reorder__list" data-term="%d">', (int) $term->term_id );
	foreach ( $list as $p ) {
		$status = get_post_status( $p );
		printf(
			'<li data-id="%d" tabindex="0"><span class="ifo-reorder__handle" aria-hidden="true"></span><span class="ifo-reorder__title">%s</span><span class="ifo-reorder__meta">%s%s</span><span class="ifo-reorder__keys"><button type="button" class="ifo-reorder__up" aria-label="%s">↑</button><button type="button" class="ifo-reorder__down" aria-label="%s">↓</button></span></li>',
			(int) $p->ID,
			esc_html( get_the_title( $p ) ),
			'publish' === $status ? '' : '<em class="ifo-reorder__pill">' . esc_html( $status ) . '</em> ',
			esc_html( get_the_date( '', $p ) ),
			esc_attr__( 'Move up', 'ifo' ),
			esc_attr__( 'Move down', 'ifo' )
		);
	}
	echo '</ol><div class="ifo-reorder__bar"><span id="ifo-reorder-status" role="status"></span><button type="button" class="button button-primary" id="ifo-reorder-save" disabled>' . esc_html__( 'Save order', 'ifo' ) . '</button></div></div>';
}

// Save: rewrite the rows in the new order, so meta IDs rise with the rank.
add_action(
	'wp_ajax_ifo_reorder_save',
	static function () {
		check_ajax_referer( 'ifo_reorder', 'nonce' );
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$term_id = isset( $_POST['term'] ) && is_scalar( $_POST['term'] ) ? absint( $_POST['term'] ) : 0;
		$term    = $term_id ? get_term( $term_id ) : null;
		if ( ! $term || is_wp_error( $term ) || ! in_array( $term->taxonomy, ifo_reorder_taxonomies(), true ) ) {
			wp_send_json_error( null, 400 );
		}
		if ( ! isset( $_POST['order'] ) || ! is_array( $_POST['order'] ) ) {
			wp_send_json_error( null, 400 );
		}
		$order = wp_unslash( $_POST['order'] );
		foreach ( $order as $id ) {
			if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || ! absint( $id ) ) {
				wp_send_json_error( null, 400 );
			}
		}
		$order    = array_map( 'absint', $order );
		$expected = array_map( 'intval', wp_list_pluck( ifo_reorder_editable_posts( $term ), 'ID' ) );
		$sorted   = $order;
		sort( $sorted );
		sort( $expected );
		if ( $sorted !== $expected ) {
			wp_send_json_error( null, 409 );
		}
		global $wpdb;
		$previous = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, post_id FROM {$wpdb->postmeta} WHERE meta_key = '_rpwc2' AND meta_value = %d ORDER BY meta_id ASC", $term_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( null === $previous || $wpdb->last_error ) {
			wp_send_json_error( null, 500 );
		}
		foreach ( $previous as $row ) {
			if ( ! current_user_can( 'edit_post', (int) $row->post_id ) ) {
				wp_send_json_error( null, 403 );
			}
		}
		// Stage new rows before removing old ranks. A failed insert must not
		// wipe the current order. The metadata API invalidates object caches.
		$inserted = array();
		foreach ( $order as $post_id ) {
			$meta_id = add_post_meta( $post_id, '_rpwc2', $term_id );
			if ( ! $meta_id ) {
				foreach ( $inserted as $new_id ) {
					delete_metadata_by_mid( 'post', $new_id );
				}
				wp_send_json_error( null, 500 );
			}
			$inserted[] = $meta_id;
		}
		foreach ( $previous as $row ) {
			if ( ! delete_metadata_by_mid( 'post', (int) $row->meta_id ) ) {
				wp_send_json_error( null, 500 );
			}
		}
		$ranked   = ifo_ranked_terms();
		$ranked[] = $term_id;
		update_option( 'ifo_ranked_terms', array_values( array_unique( $ranked ) ), false );
		wp_send_json_success();
	}
);

// Front end: apply the order on the term's archive.
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_category() || $query->is_tax( ifo_reorder_taxonomies() ) ) ) {
			return;
		}
		$term = $query->get_queried_object();
		if ( $term && ! empty( $term->term_id ) && in_array( (int) $term->term_id, ifo_ranked_terms(), true ) ) {
			$query->set( 'ifo_rank_term', (int) $term->term_id );
		}
	}
);

add_filter(
	'posts_clauses',
	static function ( $clauses, $query ) {
		global $wpdb;
		$term_id = (int) $query->get( 'ifo_rank_term' );
		if ( ! $term_id ) {
			return $clauses;
		}
		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN (SELECT post_id, MIN(meta_id) AS meta_id FROM {$wpdb->postmeta} WHERE meta_key = '_rpwc2' AND meta_value = %d GROUP BY post_id) AS ifo_rank ON ifo_rank.post_id = {$wpdb->posts}.ID", $term_id );
		$clauses['orderby'] = "(ifo_rank.meta_id IS NOT NULL) ASC, ifo_rank.meta_id ASC, {$wpdb->posts}.post_date DESC";
		return $clauses;
	},
	10,
	2
);
