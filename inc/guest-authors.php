<?php
/**
 * Guest authors: replaces the author name of a post with names typed in the
 * editor (the `guest-author` custom field, several names separated by commas).
 * Replaces the Custom Guest Authors plugin and reads the same field, so posts
 * keep their authors. Posts restored from the old site keep their `BS_*`
 * guest author fields.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Names joined as the settings ask: "A, B and C", "A, B, C" or "A & B & C".
 *
 * @param string[] $names Names.
 * @return string
 */
function ifo_join_names( $names ) {
	$names = array_values( array_filter( $names, 'strlen' ) );
	$count = count( $names );
	if ( $count < 2 ) {
		return $count ? $names[0] : '';
	}
	$style = ifo_opt( 'ga_join' );
	if ( 'comma' === $style ) {
		return implode( ', ', $names );
	}
	if ( 'ampersand' === $style ) {
		return implode( ' & ', $names );
	}
	$last = array_pop( $names );
	return implode( ', ', $names ) . ' ' . __( 'and', 'ifo' ) . ' ' . $last;
}

/**
 * The people a post is by, for display and structured data.
 *
 * In order: names in the `guest-author` field; the guest author saved by the
 * old site (`BS_*`, which may have a link); the site-wide default guest author;
 * the WordPress author of a post written on this site. Posts restored from
 * the old site with none of these have no author.
 *
 * @param int $post_id Post ID.
 * @return array<int,array{name:string,url:string}>
 */
function ifo_post_people( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		return array();
	}
	$people = array();
	if ( ifo_opt( 'ga_enabled' ) ) {
		$names = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $post_id, 'guest-author', true ) ) ) );
		foreach ( $names as $name ) {
			$people[] = array( 'name' => sanitize_text_field( $name ), 'url' => '' );
		}
	}
	if ( ! $people && 'BS_author_is_guest' === get_post_meta( $post_id, 'BS_author_type', true ) ) {
		$name = trim( (string) get_post_meta( $post_id, 'BS_guest_author_name', true ) );
		// A byline is the site's own voice, so it spells the name without the hyphen.
		$name = str_replace( array( 'al-Faruqi', 'Al-Faruqi' ), 'al Faruqi', $name );
		if ( '' !== $name ) {
			$people[] = array( 'name' => $name, 'url' => trim( (string) get_post_meta( $post_id, 'BS_guest_author_url', true ) ) );
		}
	}
	if ( ! $people && ifo_opt( 'ga_enabled' ) && '' !== trim( (string) ifo_opt( 'ga_default' ) ) && in_array( get_post_type( $post_id ), ifo_option_types( 'ga_post_types' ), true ) ) {
		$people[] = array( 'name' => trim( (string) ifo_opt( 'ga_default' ) ), 'url' => '' );
	}
	if ( ! $people && ! get_post_meta( $post_id, '_ifo_seed', true ) ) {
		// Read the user directly: get_the_author_meta() runs the display-name
		// filter below, which calls this function again (endless recursion).
		$user = get_userdata( (int) get_post_field( 'post_author', $post_id ) );
		$name = $user ? (string) $user->display_name : '';
		if ( '' !== $name ) {
			$people[] = array( 'name' => $name, 'url' => '' );
		}
	}
	return $people;
}

/**
 * Does the guest author setting apply to this post?
 *
 * @param WP_Post|null $post Post.
 * @return bool
 */
function ifo_guest_applies( $post ) {
	if ( ! $post instanceof WP_Post || ! ifo_opt( 'ga_enabled' ) || ifo_plugin_still_active( 'guest_authors' ) ) {
		return false;
	}
	return in_array( $post->post_type, ifo_option_types( 'ga_post_types' ), true );
}

/**
 * The post being displayed, from the loop or the queried object.
 *
 * @return WP_Post|null
 */
function ifo_guest_current_post() {
	$post = get_post();
	if ( ! $post instanceof WP_Post ) {
		$post = get_queried_object();
	}
	return $post instanceof WP_Post ? $post : null;
}

/**
 * Display name of the guest author(s) for a post, or '' when it has none.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function ifo_guest_display_name( $post ) {
	if ( ifo_opt( 'ga_singular_only' ) && ! is_singular() ) {
		return '';
	}
	$names = array();
	foreach ( ifo_post_people( $post->ID ) as $person ) {
		$names[] = $person['name'];
	}
	// Only the guest author fields and the default count here; the real author is WordPress's own answer.
	$has_guest = '' !== trim( (string) get_post_meta( $post->ID, 'guest-author', true ) ) || '' !== trim( (string) ifo_opt( 'ga_default' ) );
	return $has_guest ? ifo_join_names( $names ) : '';
}

// Template tags and blocks that print the author name.
add_filter(
	'the_author',
	static function ( $name ) {
		$post = ifo_guest_current_post();
		if ( ! ifo_guest_applies( $post ) ) {
			return $name;
		}
		$guest = ifo_guest_display_name( $post );
		return '' !== $guest ? $guest : $name;
	},
	20
);
add_filter(
	'get_the_author_display_name',
	static function ( $value ) {
		$post_id = get_the_ID();
		$post    = $post_id ? get_post( $post_id ) : ifo_guest_current_post();
		if ( ! ifo_guest_applies( $post ) ) {
			return $value;
		}
		$guest = ifo_guest_display_name( $post );
		return '' !== $guest ? $guest : $value;
	},
	20
);

// A guest author has no author page: no link on the name.
add_filter(
	'author_link',
	static function ( $url ) {
		$post = ifo_guest_current_post();
		return ifo_guest_applies( $post ) && '' !== ifo_guest_display_name( $post ) ? '' : $url;
	}
);
add_filter(
	'the_author_posts_link',
	static function ( $link ) {
		$post = ifo_guest_current_post();
		return ifo_guest_applies( $post ) && '' !== ifo_guest_display_name( $post ) ? wp_strip_all_tags( $link ) : $link;
	}
);

// The field, available to the block editor.
add_action(
	'init',
	static function () {
		if ( ! ifo_opt( 'ga_enabled' ) || ifo_plugin_still_active( 'guest_authors' ) ) {
			return;
		}
		foreach ( ifo_option_types( 'ga_post_types' ) as $type ) {
			if ( post_type_exists( $type ) ) {
				add_post_type_support( $type, 'custom-fields' );
				register_post_meta(
					$type,
					'guest-author',
					array(
						'show_in_rest'      => true,
						'single'            => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
							return current_user_can( 'edit_post', $post_id );
						},
					)
				);
			}
		}
	},
	20
);

// Block editor: a panel with the field.
add_action(
	'enqueue_block_editor_assets',
	static function () {
		if ( ! ifo_opt( 'ga_enabled' ) || ifo_plugin_still_active( 'guest_authors' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, ifo_option_types( 'ga_post_types' ), true ) ) {
			return;
		}
		wp_enqueue_script(
			'ifo-guest-authors',
			IFO_URI . '/js/guest-authors.js',
			array( 'wp-plugins', 'wp-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n', 'wp-core-data' ),
			IFO_VERSION,
			true
		);
	}
);

// Classic editor: a box in the sidebar.
add_action(
	'add_meta_boxes',
	static function ( $post_type ) {
		if ( ! ifo_opt( 'ga_enabled' ) || ifo_plugin_still_active( 'guest_authors' ) || use_block_editor_for_post_type( $post_type ) ) {
			return;
		}
		add_meta_box(
			'ifo-guest-authors',
			__( 'Guest authors', 'ifo' ),
			static function ( $post ) {
				wp_nonce_field( 'ifo_guest_authors', 'ifo_guest_authors_nonce' );
				printf(
					'<p><label for="ifo-guest-author">%1$s</label><input type="text" class="widefat" id="ifo-guest-author" name="ifo_guest_author" value="%2$s" placeholder="%3$s" /></p><p class="description">%4$s</p>',
					esc_html__( 'Author name(s)', 'ifo' ),
					esc_attr( (string) get_post_meta( $post->ID, 'guest-author', true ) ),
					esc_attr__( 'e.g. Jane Smith, John Doe', 'ifo' ),
					esc_html__( 'Separate several names with commas. Leave blank to use the post’s WordPress author.', 'ifo' )
				);
			},
			ifo_option_types( 'ga_post_types' ),
			'side'
		);
	}
);
add_action(
	'save_post',
	static function ( $post_id ) {
		if ( ! isset( $_POST['ifo_guest_authors_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ifo_guest_authors_nonce'] ) ), 'ifo_guest_authors' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$value = isset( $_POST['ifo_guest_author'] ) ? sanitize_text_field( wp_unslash( $_POST['ifo_guest_author'] ) ) : '';
		if ( '' !== $value ) {
			update_post_meta( $post_id, 'guest-author', $value );
		} else {
			delete_post_meta( $post_id, 'guest-author' );
		}
	}
);
