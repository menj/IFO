<?php
/**
 * Historical biography timeline and the restored Frost quotation.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * The canonical editorial record; never change the saved biography post.
 *
 * @return array
 */
function ifo_biography_data() {
	static $data = null;
	if ( null === $data ) {
		$path = IFO_DIR . '/content/biography.json';
		$raw  = is_readable( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$decoded = is_string( $raw ) ? json_decode( $raw, true ) : null;
		$data = is_array( $decoded ) ? $decoded : array();
	}
	return $data;
}

/**
 * Replace only the previous stock quote and attribution. Respect a custom
 * quote or intentionally empty setting.
 *
 * @param array $saved Stored options.
 * @return array
 */
function ifo_biography_quote_upgrade( $saved ) {
	$quote = ifo_biography_data()['quote'] ?? array();
	if ( empty( $quote['text'] ) || empty( $quote['attribution'] ) ) {
		return $saved;
	}
	$old = '…for truth wants to be known. It exerts pressure on the knower to share his vision of it with his peers.';
	$cite = (string) ( $saved['header_quote_cite'] ?? 'Isma’il R. al Faruqi' );
	$cite = str_replace( array( 'Al Faruqi', 'al-Faruqi', 'Al-Faruqi' ), 'al Faruqi', $cite );
	if ( $old === ( $saved['header_quote'] ?? $old ) && 'Isma’il R. al Faruqi' === $cite ) {
		$saved['header_quote'] = $quote['text'];
		$saved['header_quote_cite'] = $quote['attribution'];
	}
	return $saved;
}

/**
 * Run the stock-quote migration once, allowing the old quote to be chosen
 * again deliberately afterwards.
 */
function ifo_biography_upgrade_once() {
	if ( get_option( 'ifo_biography_quote_v1' ) ) {
		return;
	}
	$saved = get_option( 'ifo_options', array() );
	if ( is_array( $saved ) && ( isset( $saved['header_quote'] ) || isset( $saved['header_quote_cite'] ) ) ) {
		$updated = ifo_biography_quote_upgrade( $saved );
		if ( $saved !== $updated ) {
			update_option( 'ifo_options', $updated );
		}
	}
	update_option( 'ifo_biography_quote_v1', 1, false );
}
add_action( 'init', 'ifo_biography_upgrade_once', 9 );

/**
 * Resolve an internal citation to the actual published permalink, or an
 * explicit HTTPS reference. Missing works remain plain text.
 *
 * @param array $reference Source or related work.
 * @return string
 */
function ifo_biography_reference_url( $reference ) {
	if ( ! empty( $reference['url'] ) && is_string( $reference['url'] ) ) {
		return esc_url_raw( $reference['url'], array( 'https' ) );
	}
	if ( empty( $reference['slug'] ) || ! in_array( $reference['type'] ?? '', array( 'post', 'ifo_book' ), true ) ) {
		return '';
	}
	$post = get_page_by_path( $reference['slug'], OBJECT, $reference['type'] );
	return $post && 'publish' === $post->post_status ? (string) get_permalink( $post ) : '';
}

/**
 * Link the canonical quote's attribution to Frost's complete foreword.
 *
 * @param string $quote Displayed quotation.
 * @param string $cite Displayed attribution.
 * @return string
 */
function ifo_biography_quote_citation( $quote, $cite ) {
	$default = ifo_biography_data()['quote'] ?? array();
	if ( ( $default['text'] ?? '' ) === $quote && ( $default['attribution'] ?? '' ) === $cite ) {
		$url = ifo_biography_reference_url( $default['source'] ?? array() );
		if ( $url ) {
			return '<a href="' . esc_url( $url ) . '">' . esc_html( $cite ) . '</a>';
		}
	}
	return esc_html( $cite );
}

/**
 * A server-rendered, accessible chronological list with source references.
 *
 * @return string
 */
function ifo_render_biography_timeline() {
	$data = ifo_biography_data();
	if ( empty( $data['events'] ) || ! is_array( $data['events'] ) || empty( $data['sources'] ) || ! is_array( $data['sources'] ) ) {
		return '';
	}
	$numbers = array_flip( array_keys( $data['sources'] ) );
	ob_start();
	?>
	<section class="ifo-biography-timeline" aria-labelledby="ifo-biography-timeline-title">
		<h2 id="ifo-biography-timeline-title"><?php echo esc_html( $data['title'] ); ?></h2>
		<p class="ifo-biography-timeline__intro"><?php echo esc_html( $data['intro'] ); ?></p>
		<ol class="ifo-biography-timeline__events">
			<?php foreach ( $data['events'] as $event ) : ?>
				<li class="ifo-biography-timeline__event">
					<span class="ifo-biography-timeline__date"><?php echo esc_html( $event['date'] ); ?></span>
					<div class="ifo-biography-timeline__body">
						<h3><?php echo esc_html( $event['title'] ); ?></h3>
						<p>
							<?php echo esc_html( $event['description'] ); ?>
							<?php foreach ( $event['sources'] as $key ) : ?>
								<?php if ( isset( $numbers[ $key ] ) ) : ?>
									<sup><a href="#ifo-bio-source-<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $data['sources'][ $key ]['label'] ); ?>"><?php echo esc_html( '[' . ( $numbers[ $key ] + 1 ) . ']' ); ?></a></sup>
								<?php endif; ?>
							<?php endforeach; ?>
						</p>
						<?php
						$related = $event['related'] ?? array();
						$url = ifo_biography_reference_url( $related );
						if ( $url && ! empty( $related['label'] ) ) :
							?>
							<p class="ifo-biography-timeline__related"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $related['label'] ); ?></a></p>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
		<div class="ifo-biography-timeline__sources">
			<h3><?php esc_html_e( 'Sources and further reading', 'ifo' ); ?></h3>
			<ol>
				<?php foreach ( $data['sources'] as $key => $source ) : ?>
					<?php $url = ifo_biography_reference_url( $source ); ?>
					<li id="ifo-bio-source-<?php echo esc_attr( $key ); ?>">
						<?php if ( $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $source['label'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $source['label'] ); ?>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * Add the timeline after the main biography's post-content block. This also
 * works with a Site Editor override and does not alter post_content or dates.
 *
 * @param string   $html Rendered post-content block.
 * @param array    $block Parsed block.
 * @param WP_Block $instance Block instance with post context.
 * @return string
 */
function ifo_append_biography_timeline( $html, $block, $instance ) {
	if ( ! is_page( 'biography' ) || ! ifo_opt( 'bio_timeline' ) || empty( $html ) || 'core/post-content' !== ( $block['blockName'] ?? '' ) ) {
		return $html;
	}
	$id = (int) ( $instance->context['postId'] ?? 0 );
	if ( ! $id || get_queried_object_id() !== $id || false !== strpos( $html, 'id="ifo-biography-timeline-title"' ) ) {
		return $html;
	}
	static $rendered = array();
	if ( isset( $rendered[ $id ] ) ) {
		return $html;
	}
	$timeline = ifo_render_biography_timeline();
	if ( '' === $timeline ) {
		return $html;
	}
	$rendered[ $id ] = true;
	return $html . $timeline;
}
add_filter( 'render_block_core/post-content', 'ifo_append_biography_timeline', 20, 3 );

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_page( 'biography' ) && ifo_opt( 'bio_timeline' ) ) {
			wp_enqueue_style( 'ifo-biography', IFO_URI . '/css/biography.css', array( 'ifo' ), IFO_VERSION );
		}
	}
);
