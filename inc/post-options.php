<?php
/**
 * One box in the editor sidebar for the per-post settings of the features that
 * used to be plugins: unlisted, end mark, typography overrides, page language
 * and hreflang alternates. It is an ordinary meta box, so it works in both the
 * block editor and the classic editor.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post types that get the box.
 *
 * @return string[]
 */
function ifo_post_options_types() {
	return array_values( array_unique( array_merge( array( 'post', 'page', 'ifo_book' ), ifo_option_types( 'lm_post_types' ), ifo_option_types( 'em_post_types' ), ifo_option_types( 'hl_post_types' ) ) ) );
}

/**
 * Language tags allowed for hreflang: BCP 47 such as en, fr-CA, zh-Hant, or x-default.
 *
 * @param string $tag Tag.
 * @return string Lower-case tag, or ''.
 */
function ifo_valid_lang_tag( $tag ) {
	$tag = trim( (string) $tag );
	return preg_match( '/^(?:x-default|[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8}){0,3})$/', $tag ) ? $tag : '';
}

/**
 * The hreflang alternates saved with a post, as language => URL.
 *
 * @param int $post_id Post ID.
 * @return array<string,string>
 */
function ifo_post_hreflang( $post_id ) {
	$out = array();
	foreach ( (array) get_post_meta( (int) $post_id ) as $key => $values ) {
		if ( 0 !== strpos( $key, 'hreflang-' ) ) {
			continue;
		}
		$lang = ifo_valid_lang_tag( substr( $key, 9 ) );
		$url  = esc_url_raw( isset( $values[0] ) && is_string( $values[0] ) ? $values[0] : '', array( 'http', 'https' ) );
		if ( $lang && $url ) {
			$out[ $lang ] = $url;
		}
	}
	ksort( $out );
	return $out;
}

add_action(
	'add_meta_boxes',
	static function () {
		add_meta_box( 'ifo-post-options', __( 'Page options', 'ifo' ), 'ifo_render_post_options', ifo_post_options_types(), 'side', 'default' );
	}
);

/**
 * Render the box.
 *
 * @param WP_Post $post Post.
 */
function ifo_render_post_options( $post ) {
	wp_nonce_field( 'ifo_post_options', 'ifo_post_options_nonce' );
	$id      = $post->ID;
	$choices = array(
		''    => __( 'Site default', 'ifo' ),
		'on'  => __( 'On', 'ifo' ),
		'off' => __( 'Off', 'ifo' ),
	);
	echo '<p><label><input type="checkbox" name="ifo_unlisted" value="1" ' . checked( (bool) get_post_meta( $id, '_ifo_unlisted', true ), true, false ) . ' /> ' . esc_html__( 'Unlisted: keep out of lists, search, feeds and sitemaps (the link still works)', 'ifo' ) . '</label></p>';
	echo '<p><label><input type="checkbox" name="ifo_endmark_off" value="1" ' . checked( (bool) get_post_meta( $id, '_endmark_disable', true ), true, false ) . ' /> ' . esc_html__( 'No end mark on this page', 'ifo' ) . '</label></p>';
	echo '<p><label><input type="checkbox" name="ifo_pullquote_off" value="1" ' . checked( (bool) get_post_meta( $id, '_ifo_pullquote_off', true ), true, false ) . ' /> ' . esc_html__( 'No pull quote on this page', 'ifo' ) . '</label></p>';
	echo '<p><label><input type="checkbox" name="ifo_toc_off" value="1" ' . checked( (bool) get_post_meta( $id, '_ifo_no_toc', true ), true, false ) . ' /> ' . esc_html__( 'No table of contents on this page', 'ifo' ) . '</label></p>';

	echo '<p><label for="ifo-pullquote">' . esc_html__( 'Pull quote', 'ifo' ) . '</label><textarea id="ifo-pullquote" class="widefat" rows="3" name="ifo_pullquote">' . esc_textarea( (string) get_post_meta( $id, '_ifo_pullquote', true ) ) . '</textarea></p><p class="description">' . esc_html__( 'A sentence copied from the text; one per line for several. Leave empty for the theme’s choice.', 'ifo' ) . '</p>';

	$fn_own = (string) get_post_meta( $id, 'footnote_style', true );
	echo '<p><label for="ifo-footnote-style">' . esc_html__( 'Footnote numbering', 'ifo' ) . '</label><br /><select id="ifo-footnote-style" name="ifo_footnote_style" class="widefat"><option value="">' . esc_html__( 'Site default', 'ifo' ) . '</option>';
	foreach ( ifo_footnote_style_names() as $value => $text ) {
		echo '<option value="' . esc_attr( $value ) . '" ' . selected( $fn_own, $value, false ) . '>' . esc_html( $text ) . '</option>';
	}
	echo '</select></p>';

	$typo = array(
		'_ajc_justify_override'  => __( 'Justified text', 'ifo' ),
		'_ajc_hyphen_override'   => __( 'Hyphenation', 'ifo' ),
		'_ajc_dropcap_override'  => __( 'Drop cap', 'ifo' ),
	);
	foreach ( $typo as $key => $label ) {
		$current = (string) get_post_meta( $id, $key, true );
		echo '<p><label for="ifo-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><br /><select id="ifo-' . esc_attr( $key ) . '" name="ifo_typo[' . esc_attr( $key ) . ']" class="widefat">';
		foreach ( $choices as $value => $text ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $current, $value, false ) . '>' . esc_html( $text ) . '</option>';
		}
		echo '</select></p>';
	}

	printf(
		'<p><label for="ifo-html-lang">%1$s</label><input type="text" id="ifo-html-lang" class="widefat" name="ifo_html_lang" value="%2$s" placeholder="en-GB" /></p>',
		esc_html__( 'Page language (replaces lang="" on this page)', 'ifo' ),
		esc_attr( (string) get_post_meta( $id, '_hrefmaster_html_lang', true ) )
	);

	$lines = array();
	foreach ( ifo_post_hreflang( $id ) as $lang => $url ) {
		$lines[] = $lang . ' ' . $url;
	}
	if ( 'post' === $post->post_type ) {
		printf(
			'<hr /><p><label for="ifo-article-kind">%6$s</label><select id="ifo-article-kind" class="widefat" name="ifo_article_kind"><option value="">%7$s</option><option value="about"%8$s>%9$s</option></select></p><p><label for="ifo-source">%1$s</label><input type="text" id="ifo-source" class="widefat" name="ifo_source" value="%2$s" /></p><p><label for="ifo-year">%3$s</label><input type="text" id="ifo-year" class="widefat" name="ifo_year" maxlength="4" size="4" value="%4$s" /></p><p class="description">%5$s</p>',
			esc_html__( 'Published in (journal, book or newspaper)', 'ifo' ),
			esc_attr( (string) get_post_meta( $id, '_ifo_source', true ) ),
			esc_html__( 'Year first published', 'ifo' ),
			esc_attr( (string) get_post_meta( $id, '_ifo_year', true ) ),
			esc_html__( 'Shown in the Articles list.', 'ifo' ),
			esc_html__( 'Article is', 'ifo' ),
			esc_html__( 'By Isma’il Al Faruqi', 'ifo' ),
			selected( 'about', (string) get_post_meta( $id, '_ifo_article_kind', true ), false ),
			esc_html__( 'About Al Faruqi', 'ifo' )
		);
	}
	if ( ifo_modified_types_has( $post->post_type ) ) {
		$stamp = get_post_modified_time( 'Y-m-d\TH:i', false, $post );
		printf(
			'<hr /><p><label><input type="checkbox" name="ifo_lm_lock" value="1" %1$s /> %2$s</label></p><p><label for="ifo-lm-date">%3$s</label><input type="datetime-local" id="ifo-lm-date" class="widefat" name="ifo_lm_date" value="" placeholder="%4$s" /></p><p class="description">%5$s</p><p><label><input type="checkbox" name="ifo_lm_hide" value="1" %6$s /> %7$s</label></p>',
			checked( 'yes' === get_post_meta( $id, '_ifo_lm_lock', true ), true, false ),
			esc_html__( 'Lock the modified date: saving does not change it', 'ifo' ),
			esc_html__( 'Set the modified date', 'ifo' ),
			esc_attr( (string) $stamp ),
			/* translators: %s: current modified date */
			esc_html( sprintf( __( 'Now: %s. Leave empty to keep it.', 'ifo' ), (string) get_post_modified_time( 'j F Y, H:i', false, $post ) ) ),
			checked( (bool) get_post_meta( $id, '_ifo_lm_hide', true ), true, false ),
			esc_html__( 'Do not show "last updated" on this page', 'ifo' )
		);
	}
	printf(
		'<p><label for="ifo-hreflang">%1$s</label><textarea id="ifo-hreflang" class="widefat" rows="4" name="ifo_hreflang" placeholder="fr https://example.com/fr/page/">%2$s</textarea></p><p class="description">%3$s</p>',
		esc_html__( 'Translations (hreflang)', 'ifo' ),
		esc_textarea( implode( "\n", $lines ) ),
		esc_html__( 'One per line: language code, a space, the address. Use x-default for the fallback page.', 'ifo' )
	);
}

add_action(
	'save_post',
	static function ( $post_id ) {
		if ( ! isset( $_POST['ifo_post_options_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ifo_post_options_nonce'] ) ), 'ifo_post_options' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array( '_ifo_unlisted' => 'ifo_unlisted', '_endmark_disable' => 'ifo_endmark_off', '_ifo_no_toc' => 'ifo_toc_off', '_ifo_pullquote_off' => 'ifo_pullquote_off' ) as $meta => $field ) {
			if ( ! empty( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $meta, 1 );
			} else {
				delete_post_meta( $post_id, $meta );
			}
		}

		$ifo_pullquote = isset( $_POST['ifo_pullquote'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['ifo_pullquote'] ) ) ) : '';
		if ( '' !== $ifo_pullquote ) {
			update_post_meta( $post_id, '_ifo_pullquote', wp_slash( $ifo_pullquote ) );
		} else {
			delete_post_meta( $post_id, '_ifo_pullquote' );
		}

		if ( 'yes' !== get_post_meta( $post_id, '_ifo_lm_lock', true ) && ! empty( $_POST['ifo_lm_lock'] ) ) {
			update_post_meta( $post_id, '_ifo_lm_lock', 'yes' );
		} elseif ( empty( $_POST['ifo_lm_lock'] ) ) {
			delete_post_meta( $post_id, '_ifo_lm_lock' );
		}
		if ( ! empty( $_POST['ifo_lm_hide'] ) ) {
			update_post_meta( $post_id, '_ifo_lm_hide', 1 );
		} else {
			delete_post_meta( $post_id, '_ifo_lm_hide' );
		}
		$ifo_lm_date = isset( $_POST['ifo_lm_date'] ) ? sanitize_text_field( wp_unslash( $_POST['ifo_lm_date'] ) ) : '';
		if ( function_exists( 'ifo_modified_apply' ) ) {
			ifo_modified_apply( $post_id, $ifo_lm_date );
		}

		if ( isset( $_POST['ifo_article_kind'] ) ) {
			if ( 'about' === sanitize_key( wp_unslash( $_POST['ifo_article_kind'] ) ) ) {
				update_post_meta( $post_id, '_ifo_article_kind', 'about' );
			} else {
				delete_post_meta( $post_id, '_ifo_article_kind' );
			}
		}
		if ( isset( $_POST['ifo_source'], $_POST['ifo_year'] ) ) {
			$ifo_source = sanitize_text_field( wp_unslash( $_POST['ifo_source'] ) );
			$ifo_year   = preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST['ifo_year'] ) ) );
			foreach ( array( '_ifo_source' => $ifo_source, '_ifo_year' => substr( (string) $ifo_year, 0, 4 ) ) as $meta_key => $meta_value ) {
				if ( '' !== $meta_value ) {
					update_post_meta( $post_id, $meta_key, $meta_value );
				} else {
					delete_post_meta( $post_id, $meta_key );
				}
			}
		}

		$fn_style = isset( $_POST['ifo_footnote_style'] ) ? sanitize_key( wp_unslash( $_POST['ifo_footnote_style'] ) ) : '';
		if ( isset( ifo_footnote_style_names()[ $fn_style ] ) ) {
			update_post_meta( $post_id, 'footnote_style', $fn_style );
		} else {
			delete_post_meta( $post_id, 'footnote_style' );
		}

		$typo = isset( $_POST['ifo_typo'] ) && is_array( $_POST['ifo_typo'] ) ? wp_unslash( $_POST['ifo_typo'] ) : array();
		foreach ( array( '_ajc_justify_override', '_ajc_hyphen_override', '_ajc_dropcap_override' ) as $key ) {
			$value = isset( $typo[ $key ] ) ? sanitize_key( $typo[ $key ] ) : '';
			if ( in_array( $value, array( 'on', 'off' ), true ) ) {
				update_post_meta( $post_id, $key, $value );
			} else {
				delete_post_meta( $post_id, $key );
			}
		}

		$lang = isset( $_POST['ifo_html_lang'] ) ? ifo_valid_lang_tag( sanitize_text_field( wp_unslash( $_POST['ifo_html_lang'] ) ) ) : '';
		if ( '' !== $lang ) {
			update_post_meta( $post_id, '_hrefmaster_html_lang', $lang );
		} else {
			delete_post_meta( $post_id, '_hrefmaster_html_lang' );
		}

		// Alternates: replace the saved set with the lines posted (at most 100).
		$want = array();
		$text = isset( $_POST['ifo_hreflang'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ifo_hreflang'] ) ) : '';
		foreach ( array_slice( preg_split( '/\R/', $text ), 0, 100 ) as $line ) {
			$parts = preg_split( '/\s+/', trim( $line ), 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$tag = ifo_valid_lang_tag( $parts[0] );
			$url = esc_url_raw( $parts[1], array( 'http', 'https' ) );
			if ( $tag && $url ) {
				$want[ $tag ] = $url;
			}
		}
		foreach ( ifo_post_hreflang( $post_id ) as $tag => $url ) {
			if ( ! isset( $want[ $tag ] ) ) {
				delete_post_meta( $post_id, 'hreflang-' . $tag );
			}
		}
		foreach ( $want as $tag => $url ) {
			update_post_meta( $post_id, 'hreflang-' . $tag, $url );
		}
	}
);
