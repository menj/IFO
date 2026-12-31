<?php
/**
 * Related reading between books and articles, from content/related.json.
 *
 * An article lists the books it bears on; a book's main page lists the
 * articles. Shown after the text, on the main query only.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Book slug => article slugs. */
function ifo_related_map() {
	static $map = null;
	if ( null === $map ) {
		$file = IFO_DIR . '/content/related.json';
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$map  = isset( $data['books'] ) && is_array( $data['books'] ) ? $data['books'] : array();
	}
	return $map;
}

/** Related posts for the current page, with a heading. */
function ifo_related_items() {
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return array( '', array() );
	}
	$map = ifo_related_map();
	if ( 'ifo_book' === $post->post_type && ! $post->post_parent ) {
		$slugs = $map[ $post->post_name ] ?? array();
		$items = array();
		foreach ( $slugs as $slug ) {
			$p = get_page_by_path( $slug, OBJECT, 'post' );
			if ( $p && 'publish' === $p->post_status ) {
				$items[] = $p;
			}
		}
		return array( 1 === count( $items ) ? __( 'Related article', 'ifo' ) : __( 'Related articles', 'ifo' ), $items );
	}
	if ( 'post' === $post->post_type ) {
		$items = array();
		foreach ( $map as $book => $slugs ) {
			if ( in_array( $post->post_name, (array) $slugs, true ) ) {
				$b = get_page_by_path( $book, OBJECT, 'ifo_book' );
				if ( $b && 'publish' === $b->post_status && ! ( ifo_feature_opt( 'ul_enabled' ) && in_array( $b->ID, ifo_unlisted_ids(), true ) ) ) {
					$items[] = $b;
				}
			}
		}
		return array( 1 === count( $items ) ? __( 'Related book', 'ifo' ) : __( 'Related books', 'ifo' ), $items );
	}
	return array( '', array() );
}

add_filter(
	'render_block_core/post-content',
	static function ( $html ) {
		static $done = false;
		if ( $done || ! is_singular() || ! is_main_query() ) {
			return $html;
		}
		list( $heading, $items ) = ifo_related_items();
		if ( ! $items ) {
			return $html;
		}
		$done = true;
		ob_start();
		?>
		<aside class="ifo-related" aria-labelledby="ifo-related-title">
			<h2 class="ifo-related__title" id="ifo-related-title"><?php echo esc_html( $heading ); ?></h2>
			<ul class="ifo-related__list">
				<?php foreach ( $items as $p ) : ?>
					<?php $cover = get_the_post_thumbnail( $p, 'thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
					<li class="ifo-related__item">
						<a class="ifo-related__link" href="<?php echo esc_url( get_permalink( $p ) ); ?>">
							<?php if ( $cover ) : ?>
								<span class="ifo-related__thumb"><?php echo $cover; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<?php endif; ?>
							<span class="ifo-related__name"><?php echo esc_html( get_the_title( $p ) ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</aside>
		<?php
		return $html . ob_get_clean();
	}
);
