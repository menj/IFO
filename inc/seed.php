<?php
/**
 * Content seed: populates the site from content/seed.json.
 *
 * Runs automatically when the theme is activated (switchable under
 * IFO Options → Content) and on demand from the Content tab. Items are
 * matched by post type and slug, so running it again never duplicates
 * anything; existing items are left alone unless "overwrite" is chosen.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Path to the seed file.
 *
 * @return string
 */
function ifo_seed_path() {
	/**
	 * Filter the content seed file path.
	 *
	 * @param string $path Absolute path.
	 */
	return apply_filters( 'ifo_seed_file', IFO_DIR . '/content/seed.json' );
}

/**
 * Current site seed revision, used to label import reports accurately.
 *
 * @return string
 */
function ifo_seed_revision() {
	$path = ifo_seed_path();
	return IFO_CONTENT_SCHEMA_VERSION . ':' . ( is_readable( $path ) ? hash_file( 'sha256', $path ) : 'missing' );
}

/**
 * Decoded seed, or a WP_Error.
 *
 * @return array|WP_Error
 */
function ifo_seed_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}
	$path = ifo_seed_path();
	if ( ! is_readable( $path ) ) {
		$data = new WP_Error( 'ifo_seed_missing', __( 'The content seed file is missing.', 'ifo' ) );
		return $data;
	}
	$json = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $json ) ) {
		$data = new WP_Error( 'ifo_seed_invalid', __( 'The content seed file is not valid JSON.', 'ifo' ) );
		return $data;
	}
	$data = wp_parse_args(
		$json,
		array(
			'source'     => '',
			'generated'  => '',
			'categories' => array(),
			'pages'      => array(),
			'posts'      => array(),
			'books'      => array(),
		)
	);
	return $data;
}

/**
 * Find an existing item by type and slug, in any status but trash.
 *
 * @param string   $type   Post type.
 * @param string   $slug   Slug.
 * @param int|null $parent Parent ID to match (hierarchical types), or null for any.
 * @return int Post ID or 0.
 */
function ifo_seed_find( $type, $slug, $parent = null ) {
	$query = array(
		'name'             => $slug,
		'post_type'        => $type,
		'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'numberposts'      => 1,
		'fields'           => 'ids',
		'suppress_filters' => true,
		'no_found_rows'    => true,
		'ifo_include_unlisted' => true,
	);
	if ( null !== $parent ) {
		$query['post_parent'] = (int) $parent;
	}
	$ids = get_posts( $query );
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Seed status: how much of the seed is already on the site.
 *
 * @return array{total:int,present:int,pages:int,posts:int,categories:int}|WP_Error
 */
function ifo_seed_status() {
	$seed = ifo_seed_data();
	if ( is_wp_error( $seed ) ) {
		return $seed;
	}
	$present = 0;
	$total   = 0;
	foreach ( array( 'page' => $seed['pages'], 'post' => $seed['posts'] ) as $type => $items ) {
		foreach ( $items as $item ) {
			++$total;
			if ( ! empty( $item['slug'] ) && ifo_seed_find( $type, $item['slug'] ) ) {
				++$present;
			}
		}
	}
	$chapters = 0;
	$manifests = ifo_book_manifests();
	foreach ( (array) $seed['books'] as $book ) {
		++$total;
		$book_id = ! empty( $book['slug'] ) ? ifo_seed_find( 'ifo_book', $book['slug'], 0 ) : 0;
		if ( $book_id ) {
			++$present;
		}
		$managed = isset( $manifests[ $book['slug'] ] ) ? wp_list_pluck( ifo_book_manifest_chapters( $book['slug'], $manifests[ $book['slug'] ]['manifest'] ), 'slug' ) : array();
		foreach ( isset( $book['chapters'] ) ? (array) $book['chapters'] : array() as $chapter ) {
			if ( in_array( $chapter['slug'], $managed, true ) ) {
				continue;
			}
			++$total;
			++$chapters;
			if ( $book_id && ! empty( $chapter['slug'] ) && ifo_seed_find( 'ifo_book', $chapter['slug'], $book_id ) ) {
				++$present;
			}
		}
	}
	return array(
		'total'      => $total,
		'present'    => $present,
		'pages'      => count( $seed['pages'] ),
		'posts'      => count( $seed['posts'] ),
		'books'      => count( (array) $seed['books'] ),
		'chapters'   => $chapters,
		'categories' => count( $seed['categories'] ),
	);
}

/**
 * Author for seeded items: the current user, else the first administrator.
 *
 * @return int
 */
function ifo_seed_author() {
	$id = get_current_user_id();
	if ( $id ) {
		return $id;
	}
	$admins = get_users(
		array(
			'role'    => 'administrator',
			'number'  => 1,
			'orderby' => 'ID',
			'fields'  => 'ID',
		)
	);
	return $admins ? (int) $admins[0] : 0;
}

/**
 * Find a seeded attachment by its file name in the uploads folder.
 *
 * @param string $file File name relative to the uploads folder.
 * @return int
 */
function ifo_seed_find_attachment( $file ) {
	$ids = get_posts(
		array(
			'post_type'        => 'attachment',
			'post_status'      => 'inherit',
			'meta_key'         => '_wp_attached_file', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'       => $file, // phpcs:ignore WordPress.DB.SlowDBQuery
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Put the bundled images in the uploads folder (top level, under their own
 * names) and register them in the Media Library.
 *
 * @param array $media  Seed media entries.
 * @param array $report Import report, updated in place.
 * @return array<string,array{id:int,url:string}> Keyed by file name and every alias.
 */
function ifo_seed_media( $media, &$report ) {
	$map = array();
	if ( ! $media ) {
		return $map;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$uploads = wp_upload_dir( null, false );
	// A fresh install may have no uploads folder yet: make it.
	if ( empty( $uploads['error'] ) && ! is_dir( $uploads['basedir'] ) && ! wp_mkdir_p( $uploads['basedir'] ) ) {
		/* translators: %s: folder path */
		$uploads['error'] = sprintf( __( 'The uploads folder %s could not be created.', 'ifo' ), $uploads['basedir'] );
	}
	if ( ! empty( $uploads['error'] ) ) {
		$report['errors'][] = $uploads['error'];
		return $map;
	}

	foreach ( (array) $media as $item ) {
		if ( empty( $item['file'] ) ) {
			continue;
		}
		$file = sanitize_file_name( $item['file'] );
		$id   = ifo_seed_find_attachment( $file );

		if ( ! $id ) {
			$target = trailingslashit( $uploads['basedir'] ) . $file;
			if ( ! file_exists( $target ) ) {
				$source = IFO_DIR . '/content/media/' . $file;
				if ( ! is_readable( $source ) || ! @copy( $source, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
					/* translators: %s: file name */
					$report['errors'][] = sprintf( __( 'Image %s could not be copied to the uploads folder.', 'ifo' ), $file );
					continue;
				}
			}
			$type = wp_check_filetype( $file );
			$id   = wp_insert_attachment(
				array(
					'post_title'     => isset( $item['title'] ) ? sanitize_text_field( $item['title'] ) : $file,
					'post_mime_type' => $type['type'],
					'post_excerpt'   => isset( $item['caption'] ) ? sanitize_text_field( $item['caption'] ) : '',
					'post_status'    => 'inherit',
					'guid'           => trailingslashit( $uploads['baseurl'] ) . $file,
				),
				$target,
				0,
				true
			);
			if ( is_wp_error( $id ) ) {
				$report['errors'][] = $id->get_error_message();
				continue;
			}
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $target ) );
			if ( ! empty( $item['alt'] ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $item['alt'] ) );
			}
			update_post_meta( $id, '_ifo_seed', 1 );
			++$report['media'];
		}

		$entry        = array( 'id' => (int) $id, 'url' => wp_get_attachment_url( $id ) );
		$map[ $file ] = $entry;
		foreach ( isset( $item['aliases'] ) ? (array) $item['aliases'] : array() as $alias ) {
			$map[ basename( $alias ) ] = $entry;
		}
	}
	return $map;
}

/**
 * Point image links in imported content at the restored files.
 *
 * Any /wp-content/uploads/... address whose file name is known (directly or
 * as an alias of a bundled image) is rewritten; others are left as they are.
 *
 * @param string $html Content.
 * @param array  $map  Result of ifo_seed_media().
 * @return string
 */
function ifo_seed_rewrite_media( $html, $map ) {
	if ( ! $map || false === strpos( $html, '/wp-content/uploads/' ) ) {
		return $html;
	}
	// <img> tags that used a resized copy keep that display size.
	$html = preg_replace_callback(
		'~<img\b[^>]*>~i',
		static function ( $tag ) {
			$tag = $tag[0];
			if ( preg_match( '/\\swidth=/i', $tag ) || ! preg_match( '~/wp-content/uploads/[^"\'\s]*-([0-9]+)x([0-9]+)\\.[a-z0-9]+["\']~i', $tag, $m ) ) {
				return $tag;
			}
			return preg_replace( '~^<img\b~i', '<img width="' . (int) $m[1] . '" height="' . (int) $m[2] . '"', $tag );
		},
		$html
	);
	return preg_replace_callback(
		'~(?:https?:)?(?://[^"\'\s<>()]*)?/wp-content/uploads/(?:[0-9]{4}/[0-9]{2}/)?([^"\'\s<>()?#]+)~',
		static function ( $m ) use ( $map ) {
			$name = basename( $m[1] );
			if ( ! isset( $map[ $name ] ) ) {
				return $m[0];
			}
			// A resized copy (name-450x560.ext) maps to the nearest generated size.
			if ( preg_match( '/-([0-9]+)x([0-9]+)\\.[a-z0-9]+$/i', $name, $size ) ) {
				$img = image_downsize( $map[ $name ]['id'], array( (int) $size[1], (int) $size[2] ) );
				if ( $img && ! empty( $img[0] ) ) {
					return $img[0];
				}
			}
			return $map[ $name ]['url'];
		},
		$html
	);
}

/**
 * Create (or, with overwrite, update) one seed item.
 *
 * @param string $type   Post type.
 * @param array  $item   Seed entry.
 * @param array  $ctx    cat_ids, media, author, stamp, overwrite, and parent for books.
 * @param array  $report Import report, updated in place.
 * @return int Post ID of the new, updated or existing item; 0 on error.
 */
function ifo_seed_item( $type, $item, $ctx, &$report ) {
	global $wpdb;

	if ( empty( $item['slug'] ) || ! isset( $item['title'], $item['content'] ) ) {
		$report['errors'][] = __( 'An item without a slug, title or content was skipped.', 'ifo' );
		return 0;
	}
	$parent   = isset( $ctx['parent'] ) ? (int) $ctx['parent'] : null;
	$slug     = sanitize_title( $item['slug'] );
	$existing = ifo_seed_find( $type, $slug, $parent );
	// A draft with the same slug (such as WordPress's own Privacy Policy
	// starter page) is replaced rather than counted as present.
	$replace = $existing && 'draft' === get_post_status( $existing );
	if ( $existing && ! $replace && empty( $ctx['overwrite'] ) ) {
		++$report['skipped'];
		return $existing;
	}

	$meta = array(
		'_ifo_seed'      => $ctx['stamp'],
		'_wpas_done_all' => 1, // Jetpack: treat as already shared.
	);
	if ( ! empty( $item['meta'] ) && is_array( $item['meta'] ) ) {
		foreach ( $item['meta'] as $key => $value ) {
			// Keep the key's case: plugins such as Custom Guest Authors use BS_* keys.
			$key = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $key );
			if ( '' !== $key ) {
				$meta[ $key ] = is_scalar( $value ) ? (string) $value : $value;
			}
		}
	}

	$post = array(
		'post_type'      => $type,
		'post_status'    => 'publish',
		'post_name'      => $slug,
		'post_title'     => (string) $item['title'],
		'post_content'   => ifo_seed_rewrite_media( (string) $item['content'], $ctx['media'] ),
		'post_excerpt'   => isset( $item['excerpt'] ) ? (string) $item['excerpt'] : '',
		'post_author'    => $ctx['author'],
		'post_parent'    => $parent ? $parent : 0,
		'comment_status' => isset( $item['comment_status'] ) && 'open' === $item['comment_status'] ? 'open' : 'closed',
		'ping_status'    => 'closed',
		'menu_order'     => isset( $item['menu_order'] ) ? (int) $item['menu_order'] : 0,
		'meta_input'     => $meta,
	);
	if ( ! empty( $item['date'] ) ) {
		$post['post_date']     = $item['date'];
		$post['post_date_gmt'] = ! empty( $item['date_gmt'] ) && '0000-00-00 00:00:00' !== $item['date_gmt'] ? $item['date_gmt'] : get_gmt_from_date( $item['date'] );
	}
	if ( $existing ) {
		$post['ID'] = $existing;
		unset( $post['post_author'] );
	}

	$id = wp_insert_post( wp_slash( $post ), true );
	if ( is_wp_error( $id ) || ! $id ) {
		/* translators: 1: item title, 2: error message */
		$report['errors'][] = sprintf( __( '“%1$s” could not be imported: %2$s', 'ifo' ), $item['title'], is_wp_error( $id ) ? $id->get_error_message() : __( 'Post could not be saved.', 'ifo' ) );
		return 0;
	}

	// wp_insert_post() stamps "now" as the modified date; restore the original.
	if ( ! empty( $item['modified'] ) ) {
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->posts,
			array(
				'post_modified'     => $item['modified'],
				'post_modified_gmt' => get_gmt_from_date( $item['modified'] ),
			),
			array( 'ID' => $id )
		);
		clean_post_cache( $id );
	}

	// Book chapters: mark the text as the theme's own, so a book file can
	// replace it (see inc/book-files.php), and drop any earlier file hash so
	// the file is imported again over the seeded text.
	if ( 'ifo_book' === $type && $parent ) {
		delete_post_meta( $id, '_ifo_source_hash' );
		update_post_meta( $id, '_ifo_imported_modified', get_post_field( 'post_modified_gmt', $id ) );
		update_post_meta( $id, '_ifo_imported_content_hash', hash( 'sha256', (string) get_post_field( 'post_content', $id, 'raw' ) ) );
	}

	// Former slugs are redirected by Rank Math (inc/rank-math-redirects.php), not by _wp_old_slug.

	if ( ! empty( $item['featured'] ) && isset( $ctx['media'][ $item['featured'] ] ) ) {
		set_post_thumbnail( $id, $ctx['media'][ $item['featured'] ]['id'] );
	}

	if ( 'post' === $type ) {
		$cats = array();
		foreach ( isset( $item['categories'] ) ? (array) $item['categories'] : array() as $slug_cat ) {
			$slug_cat = sanitize_title( $slug_cat );
			if ( isset( $ctx['cat_ids'][ $slug_cat ] ) ) {
				$cats[] = $ctx['cat_ids'][ $slug_cat ];
			}
		}
		if ( $cats ) {
			wp_set_post_categories( $id, $cats );
		}
	}

	if ( ! empty( $item['tags'] ) && is_object_in_taxonomy( $type, 'post_tag' ) ) {
		wp_set_post_tags( $id, array_map( 'sanitize_text_field', (array) $item['tags'] ) );
	}

	if ( $existing ) {
		++$report['updated'];
	} else {
		++$report['created'];
	}
	return (int) $id;
}

/**
 * Import the seed.
 *
 * @param array $args {
 *     Options.
 *
 *     @type bool          $overwrite Replace items that already exist.
 *     @type string[]|null $books     Add only these books.
 *     @type string[]|null $posts     Add only these posts.
 * }
 * @return array{created:int,updated:int,skipped:int,categories:int,errors:string[],time:string}
 */
function ifo_seed_import( $args = array() ) {
	global $wpdb;

	$args   = wp_parse_args(
		$args,
		array(
			'overwrite' => false,
			'books'     => null, // Slugs: add only these books, their chapters and covers.
			'posts'     => null, // Slugs: add only these posts, their categories and pictures.
		)
	);
	$report = array(
		'created'    => 0,
		'updated'    => 0,
		'skipped'    => 0,
		'categories' => 0,
		'media'      => 0,
		'errors'     => array(),
		'time'       => current_time( 'mysql' ),
		'revision'   => ifo_seed_revision(),
		'scope'      => is_array( $args['books'] ) || is_array( $args['posts'] ) ? 'partial' : 'all',
	);

	$seed = ifo_seed_data();
	if ( is_wp_error( $seed ) ) {
		$report['errors'][] = $seed->get_error_message();
		if ( 'all' === $report['scope'] ) {
			update_option( 'ifo_seed_report', $report, false );
		}
		return $report;
	}

	if ( is_array( $args['books'] ) ) {
		$only          = array_map( 'sanitize_title', $args['books'] );
		$seed['books']  = array_values(
			array_filter(
				(array) $seed['books'],
				static function ( $b ) use ( $only ) {
					return isset( $b['slug'] ) && in_array( sanitize_title( $b['slug'] ), $only, true );
				}
			)
		);
		$covers        = wp_list_pluck( $seed['books'], 'featured' );
		$seed['media'] = array_values(
			array_filter(
				isset( $seed['media'] ) ? (array) $seed['media'] : array(),
				static function ( $m ) use ( $covers ) {
					return isset( $m['file'] ) && in_array( $m['file'], $covers, true );
				}
			)
		);
		$seed['pages']      = array();
		$seed['posts']      = array();
		$seed['categories'] = array();
	} elseif ( is_array( $args['posts'] ) ) {
		$only          = $args['posts'];
		$seed['pages'] = array();
		$seed['books'] = array();
		$seed['posts'] = array_values( array_filter( (array) $seed['posts'], static fn( $p ) => in_array( $p['slug'] ?? '', $only, true ) ) );
		$cats          = array_merge( array(), ...array_map( static fn( $p ) => (array) ( $p['categories'] ?? array() ), $seed['posts'] ) );
		$pictures      = array_filter( array_column( $seed['posts'], 'featured' ) );

		$seed['categories'] = array_values( array_filter( (array) $seed['categories'], static fn( $c ) => in_array( $c['slug'] ?? '', $cats, true ) ) );
		$seed['media']      = array_values( array_filter( (array) ( $seed['media'] ?? array() ), static fn( $m ) => in_array( $m['file'] ?? '', $pictures, true ) ) );
	}

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	// Keep the archive's markup exactly as stored, and stay quiet while importing:
	// no pings, no enclosure checks, no social sharing of decades-old posts.
	kses_remove_filters();
	remove_action( 'publish_post', '_publish_post_hook', 5 );
	wp_defer_term_counting( true );

	// Categories.
	$cat_ids = array();
	foreach ( (array) $seed['categories'] as $cat ) {
		if ( empty( $cat['slug'] ) ) {
			continue;
		}
		$slug = sanitize_title( $cat['slug'] );
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( ! $term ) {
			$made = wp_insert_term(
				isset( $cat['name'] ) ? $cat['name'] : $slug,
				'category',
				array(
					'slug'        => $slug,
					'description' => isset( $cat['description'] ) ? $cat['description'] : '',
					'parent'      => ! empty( $cat['parent'] ) && isset( $cat_ids[ sanitize_title( $cat['parent'] ) ] ) ? $cat_ids[ sanitize_title( $cat['parent'] ) ] : 0,
				)
			);
			if ( is_wp_error( $made ) ) {
				$report['errors'][] = $made->get_error_message();
				continue;
			}
			$cat_ids[ $slug ] = (int) $made['term_id'];
			++$report['categories'];
		} else {
			$cat_ids[ $slug ] = (int) $term->term_id;
		}
	}

	$media  = ifo_seed_media( isset( $seed['media'] ) ? $seed['media'] : array(), $report );
	$author = ifo_seed_author();
	$stamp  = $seed['generated'] ? $seed['generated'] : '1';

	$ctx = array(
		'cat_ids'   => $cat_ids,
		'media'     => $media,
		'author'    => $author,
		'stamp'     => $stamp,
		'overwrite' => ! empty( $args['overwrite'] ),
	);

	foreach ( array( 'page' => $seed['pages'], 'post' => $seed['posts'] ) as $type => $items ) {
		foreach ( (array) $items as $item ) {
			ifo_seed_item( $type, $item, $ctx, $report );
		}
	}

	// Book manifests own chapter text. Historical seed copies remain only for
	// recognising older imports, not as competing publication sources.
	$manifests = ifo_book_manifests();
	foreach ( (array) $seed['books'] as $book ) {
		$fields = array();
		foreach ( array( 'subtitle', 'authors', 'kind', 'lang', 'year', 'publisher', 'isbn', 'source', 'pdf' ) as $f ) {
			if ( ! empty( $book[ $f ] ) ) {
				$fields[ 'ifo_book_' . $f ] = (string) $book[ $f ];
			}
		}
		$book['meta']    = isset( $book['meta'] ) ? array_merge( (array) $book['meta'], $fields ) : $fields;
		$book['content'] = isset( $book['content'] ) ? $book['content'] : '';
		$book_id         = ifo_seed_item( 'ifo_book', $book, $ctx + array( 'parent' => 0 ), $report );
		if ( ! $book_id ) {
			continue;
		}
		$managed = isset( $manifests[ $book['slug'] ] ) ? wp_list_pluck( ifo_book_manifest_chapters( $book['slug'], $manifests[ $book['slug'] ]['manifest'] ), 'slug' ) : array();
		foreach ( isset( $book['chapters'] ) ? array_values( (array) $book['chapters'] ) : array() as $i => $chapter ) {
			if ( in_array( $chapter['slug'], $managed, true ) ) {
				continue;
			}
			$chapter['menu_order'] = $i + 1;
			if ( ! empty( $chapter['label'] ) ) {
				$chapter['meta'] = array_merge( isset( $chapter['meta'] ) ? (array) $chapter['meta'] : array(), array( 'ifo_chapter_label' => (string) $chapter['label'] ) );
			}
			ifo_seed_item( 'ifo_book', $chapter, $ctx + array( 'parent' => $book_id ), $report );
		}
	}

	wp_defer_term_counting( false );
	add_action( 'publish_post', '_publish_post_hook', 5, 1 );
	kses_init_filters();

	if ( 'all' === $report['scope'] ) {
		update_option( 'ifo_seed_report', $report, false );
	}
	return $report;
}

/**
 * Trash WordPress's "Hello world!" post and "Sample Page" when they are still
 * exactly as the installer left them (never edited since).
 */
function ifo_seed_remove_starter_content() {
	foreach ( array( 'post' => 'hello-world', 'page' => 'sample-page' ) as $type => $slug ) {
		$id = ifo_seed_find( $type, $slug );
		if ( ! $id ) {
			continue;
		}
		$post = get_post( $id );
		if ( $post && $post->post_modified === $post->post_date && ! get_post_meta( $id, '_ifo_seed', true ) ) {
			wp_trash_post( $id );
		}
	}
}

/**
 * On theme activation: the 2024 permalinks (/%category%/%postname%/) when
 * permalinks are plain, and
 * the content seed.
 */
add_action(
	'after_switch_theme',
	static function () {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			update_option( 'permalink_structure', '/%category%/%postname%/' );
		}
		if ( ifo_flag( 'seed_on_activate' ) && current_user_can( 'edit_theme_options' ) ) {
			ifo_seed_remove_starter_content();
			$report = ifo_seed_import();
			// Chapter text from book files follows in the background, with a
			// progress indicator (see inc/book-update.php).
			set_transient( 'ifo_seed_notice', $report, 10 * MINUTE_IN_SECONDS );
		}
		flush_rewrite_rules( false );
	}
);

/**
 * Articles the theme gained after the old site's archive (its last post is of
 * 28 May 2024) and has not yet offered to this site.
 *
 * Each is offered once: one the owner deletes afterwards stays deleted.
 *
 * @return string[] Slugs.
 */
function ifo_seed_new_posts() {
	$seed = ifo_seed_data();
	if ( is_wp_error( $seed ) ) {
		return array();
	}
	$done = (array) get_option( 'ifo_seed_posts_offered', array() );
	$new  = array();
	foreach ( (array) $seed['posts'] as $post ) {
		if ( ( $post['date'] ?? '' ) > '2024-12-31' && ! in_array( $post['slug'], $done, true ) ) {
			$new[] = $post['slug'];
		}
	}
	return $new;
}

/** Add the new articles this site does not have, and note them as offered. */
function ifo_seed_add_new_posts() {
	$new = ifo_seed_new_posts();
	if ( ! $new ) {
		return true;
	}
	$report = ifo_seed_import( array( 'posts' => $new ) );
	$here   = array_values( array_filter( $new, static fn( $slug ) => (bool) ifo_seed_find( 'post', $slug ) ) );
	update_option( 'ifo_seed_posts_offered', array_values( array_unique( array_merge( (array) get_option( 'ifo_seed_posts_offered', array() ), $here ) ) ), false );
	return ! $report['errors'];
}

// On the first dashboard visit after an update; before inc/seo.php fills in
// the Rank Math fields (priority 20).
add_action(
	'admin_init',
	static function () {
		if ( wp_doing_ajax() || ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$revision = IFO_VERSION . ':' . ifo_seed_revision();
		if ( get_option( 'ifo_seed_posts_checked' ) === $revision || get_transient( 'ifo_seed_posts_lock' ) ) {
			return;
		}
		set_transient( 'ifo_seed_posts_lock', 1, 5 * MINUTE_IN_SECONDS );
		if ( ifo_seed_add_new_posts() ) {
			update_option( 'ifo_seed_posts_checked', $revision, false );
		}
		delete_transient( 'ifo_seed_posts_lock' );
	},
	15
);

// One-time notice after the activation import.
add_action(
	'admin_notices',
	static function () {
		$report = get_transient( 'ifo_seed_notice' );
		if ( ! $report || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		delete_transient( 'ifo_seed_notice' );
		$class = $report['errors'] ? 'notice-warning' : 'notice-success';
		printf(
			'<div class="notice %1$s is-dismissible"><p><strong>%2$s</strong> %3$s <a href="%4$s">%5$s</a></p></div>',
			esc_attr( $class ),
			esc_html__( 'Ismail Faruqi Online:', 'ifo' ),
			esc_html(
				sprintf(
					/* translators: 1: created, 2: skipped, 3: categories, 4: images */
					__( 'site content imported: %1$d items added, %2$d already present, %3$d categories and %4$d images created.', 'ifo' ),
					$report['created'],
					$report['skipped'],
					$report['categories'],
					$report['media']
				)
			),
			esc_url( admin_url( 'themes.php?page=ifo-options#content' ) ),
			esc_html__( 'Details', 'ifo' )
		);
	}
);

// Manual import from IFO Options → Content.
add_action(
	'admin_post_ifo_seed_import',
	static function () {
		if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to import content.', 'ifo' ), 403 );
		}
		check_admin_referer( 'ifo_seed_import' );
		ifo_seed_import( array( 'overwrite' => ! empty( $_POST['ifo_seed_overwrite'] ) ) );
		ifo_book_files_import();
		wp_safe_redirect( admin_url( 'themes.php?page=ifo-options&ifo-seeded=1#content' ) );
		exit;
	}
);
