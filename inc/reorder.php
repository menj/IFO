<?php
/**
 * Manual order of posts within a category (or any taxonomy term). Replaces
 * the ReOrder Post Within Categories plugin and reads its data: one `_rpwc2`
 * row per post and term, the term ID as the value, ranked by meta ID.
 *
 * Under Reorder in a post type's menu, pick a term and drag its posts into
 * order (or select several and move them to a position, the top or the
 * bottom). On the term's archive, ranked posts then follow that order; posts
 * not yet placed come first or last (IFO Options → Authors & Posts). Each
 * term can switch its order off on the site while it is being prepared. Lists
 * of one term (the theme's category lists, Query Loop blocks) follow it when
 * they list by date; lists sorted another way only when the term says so. Previous/next links on
 * a post follow the order, and a post sent to the bin leaves it.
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
	$taxes = array_values( array_filter( (array) ifo_opt( 'ro_taxonomies' ), 'taxonomy_exists' ) );
	return apply_filters( 'ifo_reorder_taxonomies', $taxes ? $taxes : array( 'category' ) );
}

/**
 * Post types that use an orderable taxonomy.
 *
 * @return string[]
 */
function ifo_reorder_post_types() {
	$types = array();
	foreach ( ifo_reorder_taxonomies() as $tax ) {
		$obj = get_taxonomy( $tax );
		if ( $obj ) {
			$types = array_merge( $types, (array) $obj->object_type );
		}
	}
	return array_values( array_unique( array_filter( $types, 'post_type_exists' ) ) );
}

/**
 * Whether a term's order is used on the site (on unless switched off), and
 * whether it also overrides the order of Query Loop lists.
 *
 * @param int    $term_id Term.
 * @param string $what    'live' or 'override'.
 * @return bool
 */
function ifo_reorder_flag( $term_id, $what ) {
	$v = get_term_meta( $term_id, 'live' === $what ? '_ifo_reorder_live' : '_ifo_reorder_override', true );
	return 'live' === $what ? '0' !== $v : '1' === $v;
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

/**
 * Once: take over the plugin's settings (taxonomies, and each term's switches).
 */
add_action(
	'admin_init',
	static function () {
		if ( get_option( 'ifo_reorder_imported' ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		update_option( 'ifo_reorder_imported', 1, false );
		$rp = get_option( '_rpwc2_sort_options', false );
		if ( ! is_array( $rp ) ) {
			return;
		}
		if ( ! empty( $rp['categories_checked'] ) && is_array( $rp['categories_checked'] ) ) {
			$taxes = array();
			foreach ( $rp['categories_checked'] as $list ) {
				$taxes = array_merge( $taxes, (array) $list );
			}
			$taxes = array_values( array_intersect( array_unique( array_map( 'sanitize_key', $taxes ) ), ifo_feature_taxonomies() ) );
			$saved = get_option( 'ifo_options', array() );
			if ( $taxes && is_array( $saved ) ) {
				$saved['ro_taxonomies'] = $taxes;
				update_option( 'ifo_options', $saved );
			}
		}
		foreach ( $rp as $type => $terms ) {
			if ( ! is_array( $terms ) || ! post_type_exists( (string) $type ) ) {
				continue;
			}
			foreach ( $terms as $term_id => $set ) {
				if ( is_array( $set ) && term_exists( (int) $term_id ) ) {
					if ( isset( $set['order'] ) && ! $set['order'] ) {
						update_term_meta( (int) $term_id, '_ifo_reorder_live', '0' );
					}
					if ( ! empty( $set['override'] ) ) {
						update_term_meta( (int) $term_id, '_ifo_reorder_override', '1' );
					}
				}
			}
		}
	}
);

/** The post type the Reorder screen is for. */
function ifo_reorder_screen_type() {
	// phpcs:ignore WordPress.Security.NonceVerification
	$type = isset( $_REQUEST['post_type'] ) && is_string( $_REQUEST['post_type'] ) ? sanitize_key( $_REQUEST['post_type'] ) : 'post';
	return in_array( $type, ifo_reorder_post_types(), true ) ? $type : '';
}

add_action(
	'admin_menu',
	static function () {
		foreach ( ifo_reorder_post_types() as $type ) {
			$obj    = get_post_type_object( $type );
			$parent = 'post' === $type ? 'edit.php' : 'edit.php?post_type=' . $type;
			if ( $obj && $obj->show_ui ) {
				/* translators: %s: post type name, e.g. Posts */
				add_submenu_page( $parent, sprintf( __( 'Reorder %s', 'ifo' ), $obj->labels->name ), __( 'Reorder', 'ifo' ), 'edit_others_posts', 'ifo-reorder', 'ifo_reorder_page' );
			}
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( ! str_ends_with( (string) $hook, '_page_ifo-reorder' ) ) {
			return;
		}
		wp_enqueue_style( 'ifo-reorder', IFO_URI . '/css/reorder.css', array(), IFO_VERSION );
		wp_enqueue_script( 'ifo-reorder', IFO_URI . '/js/reorder.js', array( 'jquery-ui-sortable' ), IFO_VERSION, true );
		wp_localize_script(
			'ifo-reorder',
			'ifoReorder',
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'ifo_reorder' ),
				'saved'    => __( 'Order saved.', 'ifo' ),
				'saving'   => __( 'Saving…', 'ifo' ),
				'unsaved'  => __( 'Unsaved changes', 'ifo' ),
				'error'    => __( 'The order could not be saved.', 'ifo' ),
				'reset'    => __( 'Forget the manual order of this category? Its posts go back to date order. This cannot be undone.', 'ifo' ),
				/* translators: %d: number of selected posts. */
				'selected' => __( '%d selected', 'ifo' ),
				'settings' => __( 'Settings saved.', 'ifo' ),
			)
		);
	}
);

/**
 * Posts of one type that the current user may reorder, directly in the term.
 *
 * @param WP_Term $term Term.
 * @param string  $type Post type.
 * @return WP_Post[]
 */
function ifo_reorder_editable_posts( $term, $type = 'post' ) {
	$posts = get_posts(
		array(
			'post_type'        => $type,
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
 * A term's posts in their current order, as on the site.
 *
 * @param WP_Term $term Term.
 * @param string  $type Post type.
 * @return WP_Post[]
 */
function ifo_reorder_list( $term, $type ) {
	$by_id = array();
	foreach ( ifo_reorder_editable_posts( $term, $type ) as $p ) {
		$by_id[ $p->ID ] = $p;
	}
	$ranked = array();
	foreach ( ifo_reorder_ranked_ids( $term->term_id ) as $id ) {
		if ( isset( $by_id[ $id ] ) ) {
			$ranked[] = $by_id[ $id ];
			unset( $by_id[ $id ] );
		}
	}
	return 'bottom' === ifo_opt( 'ro_new' ) ? array_merge( $ranked, array_values( $by_id ) ) : array_merge( array_values( $by_id ), $ranked );
}

/**
 * The Reorder screen.
 */
function ifo_reorder_page() {
	$type = ifo_reorder_screen_type();
	if ( ! current_user_can( 'edit_others_posts' ) || '' === $type ) {
		return;
	}
	$taxes = array_values( array_intersect( ifo_reorder_taxonomies(), get_object_taxonomies( $type ) ) );
	// phpcs:ignore WordPress.Security.NonceVerification
	$term_id = isset( $_GET['term'] ) ? absint( $_GET['term'] ) : 0;
	$term    = $term_id ? get_term( $term_id ) : null;
	$obj     = get_post_type_object( $type );
	/* translators: %s: post type name */
	echo '<div class="wrap ifo-reorder"><header class="ifo-reorder__head"><h1>' . esc_html( sprintf( __( 'Reorder %s', 'ifo' ), $obj->labels->name ) ) . '</h1><p class="ifo-reorder__lede">' . esc_html__( 'Choose a category, then drag its posts into the order they should appear on the site.', 'ifo' ) . '</p></header>';
	foreach ( $taxes as $tax ) {
		$tobj  = get_taxonomy( $tax );
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			continue;
		}
		if ( count( $taxes ) > 1 ) {
			echo '<h2 class="ifo-reorder__tax">' . esc_html( $tobj->labels->name ) . '</h2>';
		}
		echo '<nav class="ifo-reorder__tabs" aria-label="' . esc_attr( $tobj->labels->name ) . '">';
		foreach ( $terms as $t ) {
			$url = add_query_arg( array( 'post_type' => $type, 'page' => 'ifo-reorder', 'term' => $t->term_id ), admin_url( 'edit.php' ) );
			$on  = $term_id === $t->term_id;
			$dot = in_array( (int) $t->term_id, ifo_ranked_terms(), true ) ? '<i class="ifo-reorder__dot' . ( ifo_reorder_flag( $t->term_id, 'live' ) ? '' : ' is-off' ) . '" title="' . esc_attr__( 'Has a manual order', 'ifo' ) . '"></i>' : '';
			printf( '<a class="ifo-reorder__tab%s" href="%s"%s>%s<span>%s</span><b>%d</b></a>', $on ? ' is-active' : '', esc_url( $url ), $on ? ' aria-current="page"' : '', $dot, esc_html( $t->name ), (int) $t->count ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</nav>';
	}

	if ( ! $term || is_wp_error( $term ) || ! in_array( $term->taxonomy, $taxes, true ) ) {
		echo '<div class="ifo-reorder__empty">' . esc_html__( 'Pick a category above to see its posts.', 'ifo' ) . '</div></div>';
		return;
	}
	$list = ifo_reorder_list( $term, $type );
	printf(
		'<div class="ifo-reorder__settings" data-term="%1$d"><label class="ifo-reorder__switch"><input type="checkbox" data-flag="live"%2$s /> %3$s</label><label class="ifo-reorder__switch"><input type="checkbox" data-flag="override"%4$s /> %5$s</label><span class="ifo-reorder__note" role="status"></span></div>',
		(int) $term->term_id,
		checked( ifo_reorder_flag( $term->term_id, 'live' ), true, false ),
		esc_html__( 'Use this order on the site', 'ifo' ),
		checked( ifo_reorder_flag( $term->term_id, 'override' ), true, false ),
		esc_html__( 'Also in lists sorted another way (e.g. by year)', 'ifo' )
	);
	printf(
		'<div class="ifo-reorder__tools"><span class="ifo-reorder__count" aria-live="polite"></span><button type="button" class="button" data-move="top" disabled>%1$s</button><button type="button" class="button" data-move="bottom" disabled>%2$s</button><label class="ifo-reorder__to">%3$s <input type="number" min="1" max="%4$d" class="small-text" /></label><button type="button" class="button" data-move="to" disabled>%5$s</button><button type="button" class="button-link ifo-reorder__reset">%6$s</button></div>',
		esc_html__( 'To the top', 'ifo' ),
		esc_html__( 'To the bottom', 'ifo' ),
		esc_html__( 'Position', 'ifo' ),
		count( $list ),
		esc_html__( 'Move', 'ifo' ),
		esc_html__( 'Reset order', 'ifo' )
	);
	printf( '<ol id="ifo-reorder-list" class="ifo-reorder__list" data-term="%d" data-type="%s">', (int) $term->term_id, esc_attr( $type ) );
	foreach ( $list as $p ) {
		$status = get_post_status( $p );
		printf(
			'<li data-id="%1$d" tabindex="0"><span class="ifo-reorder__handle" aria-hidden="true"></span><input type="checkbox" class="ifo-reorder__pick" aria-label="%7$s" /><span class="ifo-reorder__title">%2$s</span><span class="ifo-reorder__meta">%3$s%4$s</span><span class="ifo-reorder__keys"><button type="button" class="ifo-reorder__up" aria-label="%5$s">↑</button><button type="button" class="ifo-reorder__down" aria-label="%6$s">↓</button></span></li>',
			(int) $p->ID,
			esc_html( get_the_title( $p ) ),
			'publish' === $status ? '' : '<em class="ifo-reorder__pill">' . esc_html( $status ) . '</em> ',
			esc_html( get_the_date( '', $p ) ),
			esc_attr__( 'Move up', 'ifo' ),
			esc_attr__( 'Move down', 'ifo' ),
			/* translators: %s: post title */
			esc_attr( sprintf( __( 'Select %s', 'ifo' ), get_the_title( $p ) ) )
		);
	}
	echo '</ol><div class="ifo-reorder__bar"><span id="ifo-reorder-status" role="status"></span><button type="button" class="button button-primary" id="ifo-reorder-save" disabled>' . esc_html__( 'Save order', 'ifo' ) . '</button></div></div>';
}

/**
 * Check an AJAX request and return the term and post type it is for.
 *
 * @return array{0:WP_Term,1:string}
 */
function ifo_reorder_request() {
	check_ajax_referer( 'ifo_reorder', 'nonce' );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_send_json_error( null, 403 );
	}
	$term_id = isset( $_POST['term'] ) && is_scalar( $_POST['term'] ) ? absint( $_POST['term'] ) : 0;
	$term    = $term_id ? get_term( $term_id ) : null;
	$type    = ifo_reorder_screen_type();
	if ( ! $term || is_wp_error( $term ) || '' === $type || ! in_array( $term->taxonomy, ifo_reorder_taxonomies(), true ) ) {
		wp_send_json_error( null, 400 );
	}
	return array( $term, $type );
}

/**
 * The rank rows of a term that belong to posts of one type.
 *
 * @param int    $term_id Term.
 * @param string $type    Post type.
 * @return array|null
 */
function ifo_reorder_rows( $term_id, $type ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_id, m.post_id FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_rpwc2' AND m.meta_value = %d AND p.post_type = %s ORDER BY m.meta_id ASC", $term_id, $type ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

// Save: rewrite the rows in the new order, so meta IDs rise with the rank.
add_action(
	'wp_ajax_ifo_reorder_save',
	static function () {
		list( $term, $type ) = ifo_reorder_request();
		$term_id             = (int) $term->term_id;
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in ifo_reorder_request().
		if ( ! isset( $_POST['order'] ) || ! is_array( $_POST['order'] ) ) {
			wp_send_json_error( null, 400 );
		}
		$order = wp_unslash( $_POST['order'] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		foreach ( $order as $id ) {
			if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || ! absint( $id ) ) {
				wp_send_json_error( null, 400 );
			}
		}
		$order    = array_map( 'absint', $order );
		$expected = array_map( 'intval', wp_list_pluck( ifo_reorder_editable_posts( $term, $type ), 'ID' ) );
		$sorted   = $order;
		sort( $sorted );
		sort( $expected );
		if ( $sorted !== $expected ) {
			wp_send_json_error( null, 409 );
		}
		global $wpdb;
		$previous = ifo_reorder_rows( $term_id, $type );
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

// Reset: forget the term's order for this post type.
add_action(
	'wp_ajax_ifo_reorder_reset',
	static function () {
		list( $term, $type ) = ifo_reorder_request();
		foreach ( (array) ifo_reorder_rows( (int) $term->term_id, $type ) as $row ) {
			delete_metadata_by_mid( 'post', (int) $row->meta_id );
		}
		if ( ! ifo_reorder_ranked_ids( (int) $term->term_id ) ) {
			update_option( 'ifo_ranked_terms', array_values( array_diff( ifo_ranked_terms(), array( (int) $term->term_id ) ) ), false );
		}
		wp_send_json_success();
	}
);

// The term's switches.
add_action(
	'wp_ajax_ifo_reorder_flag',
	static function () {
		list( $term ) = ifo_reorder_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in ifo_reorder_request().
		$flag         = isset( $_POST['flag'] ) && 'override' === $_POST['flag'] ? 'override' : 'live';
		$on           = ! empty( $_POST['on'] ) && 'false' !== $_POST['on'];
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		update_term_meta( (int) $term->term_id, 'live' === $flag ? '_ifo_reorder_live' : '_ifo_reorder_override', $on ? '1' : '0' );
		wp_send_json_success();
	}
);

// A post sent to the bin leaves every order.
add_action(
	'trashed_post',
	static function ( $post_id ) {
		delete_post_meta( $post_id, '_rpwc2' );
	}
);

/**
 * The ranked, switched-on term a query lists, if any.
 *
 * @param WP_Query $query Query.
 * @return int Term ID, or 0.
 */
function ifo_reorder_query_term( $query ) {
	if ( $query->is_main_query() ) {
		if ( ! ( $query->is_category() || $query->is_tag() || $query->is_tax() ) ) {
			return 0;
		}
		$term = $query->get_queried_object();
		if ( ! $term instanceof WP_Term || ! in_array( $term->taxonomy, ifo_reorder_taxonomies(), true ) ) {
			return 0;
		}
		$term_id = (int) $term->term_id;
	} else {
		// A list of one term (the theme's lists, a Query Loop block, get_posts).
		$tq   = $query->get( 'tax_query' );
		$tq   = is_array( $tq ) ? array_values( array_filter( $tq, 'is_array' ) ) : array();
		$term = null;
		if ( 1 === count( $tq ) && isset( $tq[0]['taxonomy'], $tq[0]['terms'] ) && in_array( $tq[0]['taxonomy'], ifo_reorder_taxonomies(), true ) && 1 === count( (array) $tq[0]['terms'] ) ) {
			$t    = current( (array) $tq[0]['terms'] );
			$term = get_term_by( isset( $tq[0]['field'] ) && 'slug' === $tq[0]['field'] ? 'slug' : 'id', $t, $tq[0]['taxonomy'] );
		} elseif ( ! $tq && is_string( $query->get( 'category_name' ) ) && '' !== $query->get( 'category_name' ) && false === strpbrk( $query->get( 'category_name' ), ',+' ) ) {
			$term = get_term_by( 'slug', $query->get( 'category_name' ), 'category' );
		} elseif ( ! $tq && $query->get( 'cat' ) && 1 === count( wp_parse_id_list( $query->get( 'cat' ) ) ) ) {
			$term = get_term( (int) $query->get( 'cat' ), 'category' );
		}
		if ( ! $term instanceof WP_Term || ! in_array( $term->taxonomy, ifo_reorder_taxonomies(), true ) ) {
			return 0;
		}
		// A list in date order takes the term's order; one sorted otherwise (Obituary by year) only when the term says so.
		$orderby = $query->get( 'orderby' );
		$by_date = empty( $orderby ) || ( is_string( $orderby ) && in_array( strtolower( $orderby ), array( 'date', 'post_date', 'date id', 'post_date id' ), true ) );
		if ( ! $by_date && ! ifo_reorder_flag( $term->term_id, 'override' ) ) {
			return 0;
		}
		$term_id = (int) $term->term_id;
	}
	return in_array( $term_id, ifo_ranked_terms(), true ) && ifo_reorder_flag( $term_id, 'live' ) ? $term_id : 0;
}

// Front end: apply the order on the term's archive, and on lists that ask for it.
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		if ( $query->get( 'ifo_rank_term' ) || $query->get( 'suppress_filters' ) ) {
			return;
		}
		$term_id = ifo_reorder_query_term( $query );
		if ( $term_id ) {
			$query->set( 'ifo_rank_term', $term_id );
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
		$new = 'bottom' === ifo_opt( 'ro_new' ) ? 'DESC' : 'ASC';
		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN (SELECT post_id, MIN(meta_id) AS meta_id FROM {$wpdb->postmeta} WHERE meta_key = '_rpwc2' AND meta_value = %d GROUP BY post_id) AS ifo_rank ON ifo_rank.post_id = {$wpdb->posts}.ID", $term_id );
		$clauses['orderby'] = "(ifo_rank.meta_id IS NOT NULL) {$new}, ifo_rank.meta_id ASC, {$wpdb->posts}.post_date DESC";
		return $clauses;
	},
	10,
	2
);

/**
 * The neighbours of a post in the order of its first ordered term.
 *
 * @param WP_Post $post Post.
 * @return array{prev:int,next:int}|null Null when the post is in no ordered term.
 */
function ifo_reorder_neighbours( $post ) {
	static $cache = array();
	if ( isset( $cache[ $post->ID ] ) ) {
		return $cache[ $post->ID ];
	}
	$cache[ $post->ID ] = null;
	foreach ( ifo_reorder_taxonomies() as $tax ) {
		$terms = get_the_terms( $post, $tax );
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			if ( ! in_array( (int) $t->term_id, ifo_ranked_terms(), true ) || ! ifo_reorder_flag( $t->term_id, 'live' ) ) {
				continue;
			}
			$ids = get_posts(
				array(
					'post_type'     => $post->post_type,
					'numberposts'   => -1,
					'fields'        => 'ids',
					'ifo_rank_term' => (int) $t->term_id,
					'tax_query'     => array( array( 'taxonomy' => $tax, 'terms' => $t->term_id, 'include_children' => false ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
					'suppress_filters' => false,
				)
			);
			$at = array_search( $post->ID, array_map( 'intval', $ids ), true );
			if ( false === $at ) {
				continue;
			}
			// The list runs first to last; "previous" is the one before, "next" the one after.
			$cache[ $post->ID ] = array(
				'prev' => $at > 0 ? (int) $ids[ $at - 1 ] : 0,
				'next' => isset( $ids[ $at + 1 ] ) ? (int) $ids[ $at + 1 ] : 0,
			);
			return $cache[ $post->ID ];
		}
	}
	return null;
}

// Previous/next links follow the order.
foreach ( array( 'previous', 'next' ) as $ifo_dir ) {
	add_filter(
		"get_{$ifo_dir}_post_where",
		static function ( $where, $in_same_term, $excluded, $taxonomy, $post ) use ( $ifo_dir ) {
			if ( ! ifo_opt( 'ro_adjacent' ) || ! $post instanceof WP_Post ) {
				return $where;
			}
			$n = ifo_reorder_neighbours( $post );
			if ( null === $n ) {
				return $where;
			}
			global $wpdb;
			return $wpdb->prepare( 'WHERE p.ID = %d', 'previous' === $ifo_dir ? $n['prev'] : $n['next'] );
		},
		20,
		5
	);
}
unset( $ifo_dir );
