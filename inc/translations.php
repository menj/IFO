<?php
/**
 * English translations of chapters in other languages (the Arabic books).
 *
 * A chapter file such as 01-introduction.json may have a translation beside it,
 * 01-introduction.en.json, with one English paragraph or heading for each one
 * in the original, in the same order. The importer stores it with the
 * chapter (meta `_ifo_translation_en`). On the page:
 *
 * - the whole translation follows the chapter in a fold-out section, so it
 *   is there without JavaScript, for search engines and for printing;
 * - selecting text in a paragraph, or tapping it, opens a card with the
 *   original and its English (js/translation.js, css/translation.css).
 *
 * Settings: Appearance → IFO Options → Reading Tools.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * The chapter's English translation and its original language, or null.
 *
 * @param WP_Post|int|null $post Chapter.
 * @return array{html:string,lang:string}|null
 */
function ifo_translation( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || 'ifo_book' !== $post->post_type || ! ifo_opt( 'tr_enabled' ) || post_password_required( $post ) ) {
		return null;
	}
	$html = (string) get_post_meta( $post->ID, '_ifo_translation_en', true );
	if ( '' === trim( $html ) ) {
		return null;
	}
	$book = ifo_book_root( $post );
	$lang = $book ? ifo_book_lang( $book->ID ) : '';
	return array(
		'html' => $html,
		'lang' => '' !== $lang ? $lang : 'ar',
	);
}

// The original in its language, followed by the folded English translation.
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_singular( 'ifo_book' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$tr = ifo_translation();
		if ( ! $tr ) {
			return $content;
		}
		$dir  = in_array( strtok( $tr['lang'], '-' ), array( 'ar', 'fa', 'ur', 'he' ), true ) ? 'rtl' : 'ltr';
		$open = (string) ifo_opt( 'tr_label' );
		return '<div class="ifo-tr-source" lang="' . esc_attr( $tr['lang'] ) . '" dir="' . $dir . '">' . $content . '</div>'
			. '<details class="ifo-tr-full" id="ifo-translation" lang="en" dir="ltr"><summary>'
			. esc_html( '' !== $open ? $open : __( 'English translation of this chapter', 'ifo' ) )
			. '</summary><div class="ifo-tr-full__text">' . ifo_pullquote_insert( do_blocks( $tr['html'] ), get_post(), true ) . '</div></details>';
	},
	40
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_singular( 'ifo_book' ) ) {
			return;
		}
		$tr = ifo_translation( get_queried_object_id() );
		if ( ! $tr ) {
			return;
		}
		wp_enqueue_style( 'ifo-translation', IFO_URI . '/css/translation.css', array( 'ifo' ), IFO_VERSION );
		wp_enqueue_script( 'ifo-translation', IFO_URI . '/js/translation.js', array(), IFO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'ifo-translation',
			'ifoTranslation',
			array(
				'source' => ifo_lang_name( $tr['lang'] ),
				'target' => __( 'English', 'ifo' ),
				'more'   => __( 'Whole chapter in English', 'ifo' ),
				'close'  => __( 'Close', 'ifo' ),
				'tap'    => (bool) ifo_opt( 'tr_tap' ),
			)
		);
	},
	115
);
