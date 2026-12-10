<?php
/**
 * Category and tag structure.
 *
 * Runs once on a dashboard visit (option ifo_taxonomy_v2):
 * - categories are named and filed as in content/seed.json (Site News added,
 *   Obituaries plural, In the Press with a small "the");
 * - Articles becomes the default category and Uncategorized is deleted;
 * - every tag name is put in lower case (shown in small capitals);
 * - seed posts get the category and tags the seed gives them.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		if ( '1' === get_option( 'ifo_taxonomy_v2' ) || ! current_user_can( 'manage_options' ) || ! function_exists( 'ifo_seed_data' ) ) {
			return;
		}
		$seed = ifo_seed_data();
		if ( is_wp_error( $seed ) ) {
			return;
		}
		$cat_ids = array();
		foreach ( (array) $seed['categories'] as $cat ) {
			$term = get_term_by( 'slug', $cat['slug'], 'category' );
			if ( $term ) {
				wp_update_term( $term->term_id, 'category', array( 'name' => $cat['name'] ) );
				$cat_ids[ $cat['slug'] ] = (int) $term->term_id;
			} else {
				$made = wp_insert_term( $cat['name'], 'category', array( 'slug' => $cat['slug'] ) );
				if ( ! is_wp_error( $made ) ) {
					$cat_ids[ $cat['slug'] ] = (int) $made['term_id'];
				}
			}
		}
		if ( isset( $cat_ids['articles'] ) ) {
			update_option( 'default_category', $cat_ids['articles'] );
			$unc = get_term_by( 'slug', 'uncategorized', 'category' );
			if ( $unc && $unc->term_id !== $cat_ids['articles'] ) {
				wp_delete_term( $unc->term_id, 'category', array( 'default' => $cat_ids['articles'] ) );
			}
		}
		foreach ( get_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => false ) ) as $tag ) {
			$lower = mb_strtolower( $tag->name );
			if ( $lower !== $tag->name ) {
				wp_update_term( $tag->term_id, 'post_tag', array( 'name' => $lower ) );
			}
		}
		foreach ( (array) $seed['posts'] as $item ) {
			$id = ifo_seed_find( 'post', $item['slug'] );
			if ( ! $id ) {
				continue;
			}
			$cats = array_values( array_intersect_key( $cat_ids, array_flip( (array) $item['categories'] ) ) );
			if ( $cats ) {
				wp_set_post_categories( $id, $cats );
			}
			if ( ! empty( $item['tags'] ) ) {
				wp_set_post_tags( $id, array_map( 'sanitize_text_field', $item['tags'] ), true );
			}
		}
		update_option( 'ifo_taxonomy_v2', '1', false );
	}
);

/** Keep new tags in lower case. */
add_filter(
	'pre_insert_term',
	static fn( $term, $taxonomy ) => 'post_tag' === $taxonomy && is_string( $term ) ? mb_strtolower( $term ) : $term,
	10,
	2
);
