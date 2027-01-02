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
	if ( ( $saved['header_quote'] ?? $old ) === $old && 'Isma’il R. al Faruqi' === $cite ) {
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
	$post = get_page_by_path( $reference['slug'], OBJECT, array( $reference['type'] ) );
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
 * Date label with the recorded precision, from a single year to a full date.
 *
 * @param array $event Timeline entry.
 * @return string
 */
function ifo_biography_date( $event ) {
	$date = $event['date'];
	$parts = explode( '-', $date );
	$detail = '';
	if ( isset( $parts[1] ) ) {
		$month = gmdate( 'F', gmmktime( 0, 0, 0, (int) $parts[1], 1, 2000 ) );
		$detail = ( isset( $parts[2] ) ? (int) $parts[2] . ' ' : '' ) . $month;
	}
	$html = '<time datetime="' . esc_attr( $date ) . '">' . esc_html( $parts[0] );
	if ( '' !== $detail ) {
		$html .= ' <small>' . esc_html( $detail ) . '</small>';
	}
	$html .= '</time>';
	if ( ! empty( $event['end'] ) ) {
		$html .= '–<time datetime="' . esc_attr( $event['end'] ) . '">' . esc_html( $event['end'] ) . '</time>';
	}
	return $html;
}

/**
 * A source in MLA style. In the JSON, *asterisks* stand for italics and {braces}
 * for the title that links to the work.
 *
 * @param string $label Entry text.
 * @param string $url   Address of the work, if it can be read online.
 * @return string
 */
function ifo_biography_work( $label, $url ) {
	$html = preg_replace( '/\*([^*]+)\*/u', '<cite>$1</cite>', esc_html( $label ) );
	return str_replace( array( '{', '}' ), $url ? array( '<a href="' . esc_url( $url ) . '">', '</a>' ) : '', $html );
}

/**
 * Add the numbered references of a timeline entry. A marker such as [cv] in the
 * text places that reference straight after the words it supports; the others
 * follow the text.
 *
 * @param string $text    Escaped description.
 * @param array  $keys    Source keys of the entry.
 * @param array  $sources All sources, in the order they are numbered.
 * @return string
 */
function ifo_biography_cite( $text, $keys, $sources ) {
	$numbers = array_flip( array_keys( $sources ) );
	foreach ( $keys as $key ) {
		if ( ! isset( $numbers[ $key ] ) ) {
			continue;
		}
		$number = $numbers[ $key ] + 1;
		$label  = str_replace( array( '*', '{', '}' ), '', $sources[ $key ]['label'] );
		$mark   = sprintf(
			'<sup><a class="ifo-bio-ref" href="#ifo-bio-source-%1$s" aria-label="%2$s" data-source="%3$s"><span><b>[</b>%4$d<b>]</b></span></a></sup>',
			esc_attr( $key ),
			esc_attr( /* translators: 1: number of a source, 2: its title */ sprintf( __( 'Source %1$d: %2$s', 'ifo' ), $number, $label ) ),
			esc_attr( $label ),
			$number
		);
		$text   = str_contains( $text, '[' . $key . ']' ) ? str_replace( '[' . $key . ']', $mark, $text ) : $text . $mark;
	}
	return $text;
}

/**
 * Render the dated milestones, grouped by period, with one source register.
 *
 * @param string $existing Biography HTML with any existing editorial links.
 * @return string
 */
function ifo_render_biography_timeline( $existing = '' ) {
	$data = ifo_biography_data();
	if ( empty( $data['events'] ) || empty( $data['sources'] ) || ! is_array( $data['events'] ) || ! is_array( $data['sources'] ) ) {
		return '';
	}
	$periods = array();
	$period = '';
	foreach ( $data['events'] as $event ) {
		$period = $event['period'] ?? $period;
		$periods[ $period ][] = $event;
	}
	$links = array_column( $data['further_reading'] ?? array(), 'url', 'label' );
	$years = array_column( $data['events'], 'date' );
	ob_start();
	?>
	<section class="ifo-biography-timeline" aria-labelledby="ifo-biography-timeline-title">
		<header class="ifo-bio-banner">
			<div>
				<strong><?php echo esc_html( $data['name'] ); ?></strong>
				<h2 id="ifo-biography-timeline-title"><?php echo esc_html( $data['title'] ); ?></h2>
				<span><?php echo esc_html( substr( reset( $years ), 0, 4 ) . ' – ' . substr( end( $years ), 0, 4 ) ); ?></span>
			</div>
			<img src="<?php echo esc_url( IFO_URI . '/assets/img/portrait-cutout.avif' ); ?>" width="443" height="538" loading="lazy" alt="" />
		</header>
		<?php foreach ( $periods as $label => $events ) : ?>
			<section class="ifo-bio-period">
				<h3 data-no-toc><i aria-hidden="true"></i><?php echo esc_html( $label ); ?></h3>
				<ol role="list">
					<?php foreach ( $events as $event ) : ?>
						<?php
						$card_id = wp_unique_id( 'ifo-bio-card-' );
						$photo   = ifo_biography_event_photos( $event['photo'] ?? array(), $card_id );
						?>
						<li class="ifo-biography-timeline__event<?php echo $photo ? ' has-photo' : ''; ?>">
							<div class="ifo-bio-date"><?php echo ifo_biography_date( $event ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in the helper. ?></div>
							<div class="ifo-bio-body">
								<h4 data-no-toc><?php echo esc_html( $event['title'] ); ?></h4>
								<p>
									<?php
									$link_label = $event['link_label'] ?? '';
									$href = $links[ $link_label ] ?? '';
									if ( $href && ! str_contains( $existing, $href ) && ! str_contains( $existing, set_url_scheme( $href, 'http' ) ) && str_contains( $event['description'], $link_label ) ) {
										list( $before, $after ) = explode( $link_label, $event['description'], 2 );
										$text = esc_html( $before ) . '<a href="' . esc_url( $href ) . '">' . esc_html( $link_label ) . '</a>' . esc_html( $after );
									} else {
										$text = esc_html( $event['description'] );
									}
									echo ifo_biography_cite( $text, $event['sources'], $data['sources'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above and in the helper.
									?>
								</p>
								<?php
								$related = $event['related'] ?? array();
								$url = ifo_biography_reference_url( $related );
								if ( $url && ! empty( $related['label'] ) ) :
									?>
									<a class="ifo-bio-related" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $related['label'] ); ?></a>
								<?php endif; ?>
								<?php if ( $photo ) : ?>
									<button type="button" class="ifo-bio-peek" aria-expanded="false" aria-controls="<?php echo esc_attr( $card_id ); ?>" aria-label="<?php echo esc_attr( /* translators: %s: title of a timeline entry */ sprintf( __( 'Photograph: %s', 'ifo' ), $event['title'] ) ); ?>"><?php esc_html_e( 'Photograph', 'ifo' ); ?></button>
									<?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in the helper. ?>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endforeach; ?>
		<?php if ( ! empty( $data['photos'] ) ) : ?>
			<section class="ifo-bio-photos">
				<header>
					<span><?php esc_html_e( 'From the archive', 'ifo' ); ?></span>
					<h3 data-no-toc><?php esc_html_e( 'Gallery', 'ifo' ); ?></h3>
				</header>
				<div>
					<?php
					foreach ( $data['photos'] as $photo ) {
						echo ifo_biography_photo( $photo, 'ifo-bio-photos__item' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in the helper.
					}
					?>
				</div>
			</section>
		<?php endif; ?>
		<details class="ifo-bio-sources">
			<summary><?php esc_html_e( 'Works Cited', 'ifo' ); ?></summary>
			<ol role="list">
				<?php foreach ( $data['sources'] as $key => $source ) : ?>
					<?php $url = ifo_biography_reference_url( $source ); ?>
					<li id="ifo-bio-source-<?php echo esc_attr( $key ); ?>">
						<span><?php echo ifo_biography_work( $source['label'], $url ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in the helper. ?></span>
					</li>
				<?php endforeach; ?>
			</ol>
		</details>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * The card of photographs that belongs to a timeline entry.
 *
 * @param array  $photos One photo record, or a list of them.
 * @param string $id     Element ID, which the entry's button refers to.
 * @return string
 */
function ifo_biography_event_photos( $photos, $id ) {
	$photos  = isset( $photos['file'] ) ? array( $photos ) : $photos;
	$figures = array();
	foreach ( $photos as $photo ) {
		$figures[] = ifo_biography_photo( $photo, 'ifo-bio-photo' );
	}
	$figures = array_filter( $figures );
	if ( ! $figures ) {
		return '';
	}
	$small = 1 === count( $figures ) && str_contains( reset( $figures ), 'is-small' );
	return '<div id="' . esc_attr( $id ) . '" class="ifo-bio-card' . ( $small ? ' is-small' : '' ) . '">' . implode( '', $figures ) . '</div>';
}

/**
 * A photograph with its caption; the picture links to the full size, which the
 * lightbox opens.
 *
 * @param array  $photo    Photo record: file, width, height, alt, title, caption, small.
 * @param string $modifier Class of the figure.
 * @return string
 */
function ifo_biography_photo( $photo, $modifier ) {
	$file = sanitize_file_name( $photo['file'] ?? '' );
	if ( '' === $file || empty( $photo['width'] ) || empty( $photo['height'] ) || ! is_readable( IFO_DIR . '/assets/img/biography/' . $file ) ) {
		return '';
	}
	$url     = IFO_URI . '/assets/img/biography/' . $file;
	$caption = ( empty( $photo['title'] ) ? '' : '<strong>' . esc_html( $photo['title'] ) . '</strong> ' ) . esc_html( $photo['caption'] ?? '' );
	return sprintf(
		'<figure class="%1$s" style="--ratio:%2$s"><a href="%3$s"><img src="%3$s" width="%4$d" height="%5$d" alt="%6$s" loading="lazy" decoding="async" /></a><figcaption>%7$s</figcaption></figure>',
		esc_attr( $modifier . ( empty( $photo['small'] ) ? '' : ' is-small' ) ),
		esc_attr( number_format( $photo['width'] / $photo['height'], 3, '.', '' ) ),
		esc_url( $url ),
		(int) $photo['width'],
		(int) $photo['height'],
		esc_attr( $photo['alt'] ?? '' ),
		trim( $caption )
	);
}

/**
 * Hash of the words alone: markup, spacing and quotation marks do not count.
 *
 * @param string $content Block markup.
 * @return string
 */
function ifo_biography_text_hash( $content ) {
	$text = html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = str_replace( array( '‘', '’', '“', '”' ), array( "'", "'", '"', '"' ), $text );
	return hash( 'sha256', (string) preg_replace( '/[\s\x{00A0}]+/u', '', $text ) );
}

/**
 * Show the current text where the saved page still has the words of an earlier
 * stock biography. A page edited on the site is left alone. Never write it.
 *
 * @param string $content Original block markup.
 * @return string
 */
function ifo_biography_current_text( $content ) {
	if ( ! is_string( $content ) || ! is_page( 'biography' ) || is_admin() || is_preview() || ! is_main_query() || get_the_ID() !== get_queried_object_id() || 'biography' !== get_post_field( 'post_name', get_the_ID(), 'raw' ) ) {
		return $content;
	}
	if ( ! in_array( ifo_biography_text_hash( $content ), (array) ( ifo_biography_data()['previous_text_sha256'] ?? array() ), true ) ) {
		return $content;
	}
	$seed = ifo_seed_data();
	if ( ! is_wp_error( $seed ) && is_array( $seed['pages'] ?? null ) ) {
		foreach ( $seed['pages'] as $page ) {
			if ( 'biography' === ( $page['slug'] ?? '' ) && ! empty( $page['content'] ) && is_string( $page['content'] ) ) {
				return $page['content'];
			}
		}
	}
	return $content;
}
add_filter( 'the_content', 'ifo_biography_current_text', 1 );

/**
 * Show Wikipedia separately from the historical sources, even with the timeline off.
 * Keep existing editorial links and upgrade old HTTP addresses in the rendered HTML.
 *
 * @param string $html Biography text.
 * @return string
 */
function ifo_biography_further_reading( $html ) {
	$references = ifo_biography_data()['further_reading'] ?? array();
	$missing = array_column( $references, 'label', 'url' );
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'A' ) ) {
		$href = $tags->get_attribute( 'href' );
		if ( ! is_string( $href ) ) {
			continue;
		}
		$url = preg_replace( '~^http://~i', 'https://', $href );
		if ( isset( $missing[ $url ] ) ) {
			if ( $url !== $href ) {
				$tags->set_attribute( 'href', $url );
			}
			unset( $missing[ $url ] );
		}
	}
	$html = $tags->get_updated_html();
	if ( ! $missing ) {
		return $html;
	}
	$links = '';
	foreach ( $missing as $url => $label ) {
		$links .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
	}
	return $html . '<aside class="ifo-bio-reading"><h3 data-no-toc>' . esc_html__( 'Further reading on Wikipedia', 'ifo' ) . '</h3><ul>' . $links . '</ul></aside>';
}

/**
 * Insert before WP TOC so the timeline appears once in page navigation.
 *
 * @param string $html Main biography.
 * @return string
 */
function ifo_append_biography_timeline( $html ) {
	if ( ! is_page( 'biography' ) || is_admin() || is_feed() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) || ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$page = get_queried_object();
	if ( ! ( $page instanceof WP_Post ) || 'biography' !== $page->post_name || $page->post_parent || get_the_ID() !== $page->ID || post_password_required( $page ) || str_contains( $html, 'id="ifo-biography-timeline-title"' ) ) {
		return $html;
	}
	if ( ifo_opt( 'bio_timeline' ) ) {
		$html .= ifo_render_biography_timeline( $html );
	}
	return ifo_biography_further_reading( $html );
}
add_filter( 'the_content', 'ifo_append_biography_timeline', 97 );

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_page( 'biography' ) && ifo_opt( 'bio_timeline' ) ) {
			wp_enqueue_style( 'ifo-biography', IFO_URI . '/css/biography.css', array( 'ifo' ), IFO_VERSION );
			wp_enqueue_script( 'ifo-biography', IFO_URI . '/js/biography.js', array(), IFO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	}
);
