<?php
/**
 * Unlisted posts and pages: hidden from lists, search, feeds, sitemaps, menus
 * of pages and previous/next links, but still open at their own address.
 * Replaces the Unlist Posts & Pages plugin. Switch a post on in the "Page
 * options" box in the editor.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * IDs of the unlisted posts, and the chapters of unlisted books (cached).
 *
 * @return int[]
 */
function ifo_unlisted_ids() {
	$ids = get_option( 'ifo_unlisted_ids', null );
	if ( null === $ids ) {
		global $wpdb;
		$ids = array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ifo_unlisted' AND meta_value <> ''" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $ids ) {
			$chapters = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ifo_book' AND post_parent IN (" . implode( ',', $ids ) . ')' ); // phpcs:ignore WordPress.DB -- Integers from the query above.
			$ids      = array_values( array_unique( array_merge( $ids, array_map( 'intval', $chapters ) ) ) );
		}
		update_option( 'ifo_unlisted_ids', $ids, true );
	}
	return (array) $ids;
}

// Keep the cached list right when the flag changes.
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $ifo_hook ) {
	add_action(
		$ifo_hook,
		static function ( $meta_id, $post_id, $meta_key ) {
			if ( '_ifo_unlisted' === $meta_key ) {
				delete_option( 'ifo_unlisted_ids' );
			}
		},
		10,
		3
	);
}
foreach ( array( 'deleted_post', 'save_post_ifo_book' ) as $ifo_hook ) {
	add_action(
		$ifo_hook,
		static function () {
			delete_option( 'ifo_unlisted_ids' );
		}
	);
}

if ( ifo_feature_opt( 'ul_enabled' ) && ! ifo_plugin_still_active( 'unlist' ) ) {
	// Lists, search, archives and feeds. Singular views and wp-admin are left alone.
	add_action(
		'pre_get_posts',
		static function ( $query ) {
			if ( is_admin() || $query->is_singular() || $query->get( 'ifo_include_unlisted' ) ) {
				return;
			}
			$ids = ifo_unlisted_ids();
			if ( $ids ) {
				// WP_Query ignores post__not_in when an inclusion list is set.
				$included = $query->get( 'post__in' );
				if ( $included && is_array( $included ) ) {
					$visible = array_values( array_diff( $included, $ids ) );
					// An empty inclusion list would select every post.
					$query->set( 'post__in', $visible ? $visible : array( 0 ) );
					return;
				}
				$query->set( 'post__not_in', array_unique( array_merge( (array) $query->get( 'post__not_in' ), $ids ) ) );
			}
		}
	);

	// Previous and next post links.
	foreach ( array( 'get_next_post_where', 'get_previous_post_where' ) as $ifo_hook ) {
		add_filter(
			$ifo_hook,
			static function ( $where ) {
				$ids = ifo_unlisted_ids();
				return $ids ? $where . ' AND p.ID NOT IN (' . implode( ',', array_map( 'absint', $ids ) ) . ')' : $where;
			}
		);
	}

	// Page lists, the core sitemap.
	add_filter(
		'wp_list_pages_excludes',
		static function ( $exclude ) {
			return array_merge( (array) $exclude, ifo_unlisted_ids() );
		}
	);
	add_filter(
		'wp_sitemaps_posts_query_args',
		static function ( $args ) {
			$args['post__not_in'] = array_unique( array_merge( (array) ( $args['post__not_in'] ?? array() ), ifo_unlisted_ids() ) );
			return $args;
		}
	);

	add_filter(
		'rank_math/sitemap/entry',
		static function ( $url, $type, $object ) {
			return 'post' === $type && isset( $object->ID ) && in_array( (int) $object->ID, ifo_unlisted_ids(), true ) ? false : $url;
		},
		10,
		3
	);

	// Tell search engines not to index the page.
	add_filter(
		'wp_robots',
		static function ( $robots ) {
			if ( is_singular() && in_array( get_queried_object_id(), ifo_unlisted_ids(), true ) ) {
				return wp_robots_no_robots( $robots );
			}
			return $robots;
		}
	);
	add_filter(
		'rank_math/frontend/robots',
		static function ( $robots ) {
			if ( is_singular() && in_array( get_queried_object_id(), ifo_unlisted_ids(), true ) ) {
				$robots['index'] = 'noindex';
			}
			return $robots;
		}
	);
}

// A column on the Posts and Pages lists.
add_action(
	'admin_init',
	static function () {
		foreach ( array( 'post', 'page' ) as $type ) {
			add_filter(
				"manage_{$type}s_columns",
				static function ( $cols ) {
					$cols['ifo_unlisted'] = __( 'Unlisted', 'ifo' );
					return $cols;
				}
			);
			add_action(
				"manage_{$type}s_custom_column",
				static function ( $col, $id ) {
					if ( 'ifo_unlisted' === $col && get_post_meta( $id, '_ifo_unlisted', true ) ) {
						echo '<span class="dashicons dashicons-hidden" title="' . esc_attr__( 'Unlisted', 'ifo' ) . '"></span><span class="screen-reader-text">' . esc_html__( 'Unlisted', 'ifo' ) . '</span>';
					}
				},
				10,
				2
			);
		}
	}
);
