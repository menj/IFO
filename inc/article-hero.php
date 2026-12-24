<?php
/**
 * Article heading for articles and reviews: a two-panel band with the
 * picture on one side and, on a navy panel, the year of first publication,
 * the journal and the kind of text, the title, the authors, where it was
 * first published, and buttons to cite or share it.
 *
 * Block ifo/article-hero, placed in templates/single.html. It prints nothing
 * on other posts, which keep the ordinary title and byline.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_block_type(
			'ifo/article-hero',
			array(
				'api_version'           => 3,
				'title'                 => __( 'IFO Article Heading', 'ifo' ),
				'category'              => 'ifo',
				'icon'                  => 'cover-image',
				'uses_context'          => array( 'postId', 'postType' ),
				'supports'              => array( 'html' => false, 'align' => array( 'full' ) ),
				'editor_script_handles' => array( 'ifo-editor-blocks' ),
				'render_callback'       => 'ifo_render_article_hero',
			)
		);
	},
	11
);

add_filter(
	'ifo_editor_blocks',
	static function ( $list ) {
		$list[] = array( 'name' => 'ifo/article-hero', 'title' => __( 'IFO Article Heading', 'ifo' ), 'icon' => 'cover-image' );
		return $list;
	}
);

/**
 * Whether the current view gets the article heading.
 *
 * @return bool
 */
function ifo_has_article_hero() {
	return is_singular( 'post' ) && function_exists( 'ifo_is_archive_text' ) && ifo_is_archive_text( get_queried_object_id() );
}

add_filter(
	'body_class',
	static function ( $classes ) {
		if ( ifo_has_article_hero() ) {
			$classes[] = 'ifo-has-hero';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! ifo_has_article_hero() ) {
			return;
		}
		wp_enqueue_style( 'ifo-article-hero', IFO_URI . '/css/article-hero.css', array( 'ifo' ), IFO_VERSION );
		wp_enqueue_script( 'ifo-article-hero', IFO_URI . '/js/article-hero.js', array(), IFO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script( 'ifo-article-hero', 'ifoHero', array( 'copied' => __( 'Link copied', 'ifo' ) ) );
	},
	115
);

// The heading above has the page's one <h1>: the template's own title, which
// css/article-hero.css hides, is not printed as well.
add_filter(
	'render_block_core/post-title',
	static function ( $html, $block ) {
		$class = (string) ( $block['attrs']['className'] ?? '' );
		return str_contains( $class, 'ifo-page-title' ) && ifo_has_article_hero() ? '' : $html;
	},
	10,
	2
);

/**
 * Renders the article heading.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Content.
 * @param WP_Block $block      Block.
 * @return string
 */
function ifo_render_article_hero( $attributes, $content, $block ) {
	$id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
	if ( ! $id || ! ifo_is_archive_text( $id ) ) {
		return '';
	}

	$year   = ifo_original_year( $id );
	$source = trim( (string) get_post_meta( $id, '_ifo_source', true ) );
	$kind   = has_category( 'reviews', $id ) ? __( 'Review', 'ifo' ) : __( 'Article', 'ifo' );

	$kicker = array();
	if ( '' !== $year ) {
		$kicker[] = esc_html( $year );
	}
	if ( '' !== $source ) {
		$kicker[] = esc_html( $source );
	}
	$kicker[] = esc_html( $kind );

	$authors = wp_strip_all_tags( ifo_render_post_author( array(), '', $block ) );
	$authors = '' !== $authors ? '<span class="ifo-hero__authors">' . esc_html( $authors ) . '</span>' : '';

	$image = get_the_post_thumbnail( $id, 'large', array( 'class' => 'ifo-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '' ) );

	$first = '' !== $source ? '<i>' . esc_html( $source ) . '</i>' . ( '' !== $year ? ', ' . esc_html( $year ) : '' ) : esc_html( $year );

	ob_start();
	?>
	<section class="ifo-hero alignfull<?php echo $image ? '' : ' ifo-hero--plain'; ?>" aria-labelledby="ifo-hero-title">
		<div class="ifo-hero__media"><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput -- core markup. ?></div>
		<div class="ifo-hero__panel">
			<p class="ifo-hero__kicker"><?php echo implode( '<span class="ifo-hero__sep" aria-hidden="true">◆</span>', $kicker ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></p>
			<h1 class="ifo-hero__title" id="ifo-hero-title"><?php echo esc_html( wp_strip_all_tags( get_the_title( $id ) ) ); ?></h1>
			<span class="ifo-hero__rule" aria-hidden="true"></span>
			<?php if ( '' !== trim( wp_strip_all_tags( $authors ) ) ) : ?>
				<p class="ifo-hero__meta ifo-hero__by"><?php echo $authors; // phpcs:ignore WordPress.Security.EscapeOutput -- block output. ?></p>
			<?php endif; ?>
			<?php if ( '' !== $first ) : ?>
				<p class="ifo-hero__meta"><span class="ifo-hero__label"><?php esc_html_e( 'First published', 'ifo' ); ?></span> <?php echo $first; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></p>
			<?php endif; ?>
			<div class="ifo-hero__actions">
				<a class="ifo-hero__button" href="#ifo-how-to-cite" data-ifo-hero-cite><?php esc_html_e( 'How to cite', 'ifo' ); ?></a>
				<?php
				$ifo_url   = rawurlencode( (string) get_permalink( $id ) );
				$ifo_title = rawurlencode( wp_strip_all_tags( get_the_title( $id ) ) );
				foreach ( array(
					'x'        => array( 'X', 'https://x.com/intent/post?url=' . $ifo_url . '&text=' . $ifo_title ),
					'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $ifo_url ),
					'whatsapp' => array( 'WhatsApp', 'https://wa.me/?text=' . $ifo_title . '%20' . $ifo_url ),
					'telegram' => array( 'Telegram', 'https://t.me/share/url?url=' . $ifo_url . '&text=' . $ifo_title ),
				) as $ifo_slug => $ifo_share ) {
					/* translators: %s: social network */
					$ifo_label = sprintf( __( 'Share on %s', 'ifo' ), $ifo_share[0] );
					printf( '<a class="ifo-hero__icon" href="%1$s" target="_blank" rel="noopener" aria-label="%2$s" title="%2$s">%3$s</a>', esc_url( $ifo_share[1] ), esc_attr( $ifo_label ), ifo_profile_icon( $ifo_slug ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- theme SVG.
				}
				?>
				<button type="button" class="ifo-hero__icon" data-ifo-hero-copy="<?php echo esc_url( get_permalink( $id ) ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'ifo' ); ?>" title="<?php esc_attr_e( 'Copy link', 'ifo' ); ?>">
					<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" d="M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1"/></svg>
				</button>
				<?php $ifo_cat = get_category_by_slug( has_category( 'reviews', $id ) ? 'reviews' : 'articles' ); ?>
				<a class="ifo-hero__icon" href="<?php echo esc_url( $ifo_cat ? get_category_feed_link( $ifo_cat->term_id ) : get_feed_link() ); ?>" aria-label="<?php esc_attr_e( 'Feed', 'ifo' ); ?>" title="<?php esc_attr_e( 'Feed', 'ifo' ); ?>">
					<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" d="M5 11a8 8 0 0 1 8 8M5 5a14 14 0 0 1 14 14"/><circle cx="6" cy="18" r="1.4" fill="currentColor"/></svg>
				</a>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}
