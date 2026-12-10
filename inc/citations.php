<?php
/**
 * Citations: a "Cite this as" box with 20 citation styles, copy to clipboard
 * and export (BibTeX, RIS, EndNote, CSL-JSON, CFF, Dublin Core), a
 * parenthetical in-text mode, and Google Scholar tags. Replaces the CitePress
 * plugin and keeps its `[cite]` shortcode. The box itself is built in the
 * browser by js/citations.js from the data printed here.
 *
 * Not carried over from CitePress: citation analytics (it kept a database
 * table of visitor actions), the generated bibliography list and the block.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Citation templates by style. {placeholders} are filled in the browser.
 *
 * @return array<string,string>
 */
function ifo_citation_styles() {
	return apply_filters(
		'ifo_citation_styles',
		array(
			'apa'       => '{author}. ({publication_date}). {title}. <em>{sitename}</em>. {permalink}',
			'mla'       => '{author}. "{title}." <em>{sitename}</em>, {publication_date}, {permalink}',
			'chicago'   => '{author}. "{title}." <em>{sitename}</em>. Last modified {date}. {permalink}',
			'harvard'   => '{author}. ({publication_date}). {title}. <em>{sitename}</em>. Available at: {permalink} (Accessed: {date})',
			'vancouver' => '{author}. {title}. <em>{sitename}</em>. {publication_date}; [cited {date}]. Available from: {permalink}',
			'ieee'      => '{author}, "{title}," <em>{sitename}</em>, {publication_date}. [Online]. Available: {permalink}. [Accessed: {date}]',
			'ama'       => '{author}. {title}. <em>{sitename}</em>. Published {publication_date}. Accessed {date}. {permalink}',
			'asa'       => '{author}. {publication_date}. "{title}." <em>{sitename}</em>. Retrieved {date} ({permalink})',
			'turabian'  => '{author}. "{title}." <em>{sitename}</em>. {publication_date}. {permalink}',
			'wikipedia' => '{{cite web |url={permalink_url} |title={title} |website={sitename} |author={author} |date={publication_date_dmy} |access-date={date_dmy} |language={language}}}',
			'acs'       => '{author}. {title}. <em>{sitename}</em> [Online] {publication_date}. {permalink} (accessed {date}).',
			'aip'       => '{author}, "{title}," <em>{sitename}</em> {publication_year}. [Online]. Available: {permalink}',
			'nlm'       => '{author}. {title}. <em>{sitename}</em> [Internet]. {publication_date} [cited {date}]. Available from: {permalink}',
			'aaa'       => '{author} {publication_date} {title}. <em>{sitename}</em>, electronic document, {permalink}, accessed {date}.',
			'apsa'      => '{author}. {publication_date}. "{title}." <em>{sitename}</em>. {permalink} (accessed {date}).',
			'oscola'    => '{author}, \'{title}\' (<em>{sitename}</em>, {publication_date}) &lt;{permalink}&gt; accessed {date}',
			'nature'    => '{author}. {title}. <em>{sitename}</em> {permalink} ({publication_date}).',
			'acm'       => '{author}. {publication_date}. {title}. <em>{sitename}</em>. Retrieved {date} from {permalink}',
			'bluebook'  => '{author}, <em>{title}</em>, {sitename} ({publication_date}), {permalink}.',
			'iso690'    => '{author}. {title}. <em>{sitename}</em> [online]. {publication_date} [viewed {date}]. Available from: {permalink}',
		)
	);
}

/**
 * Parenthetical in-text templates by style.
 *
 * @return array<string,string>
 */
function ifo_citation_inline_templates() {
	$author_year = '({author} {publication_year})';
	return apply_filters(
		'ifo_citation_inline_templates',
		array(
			'apa' => '({author}, {publication_year})', 'mla' => '({author}{page})', 'chicago' => '({author} {publication_year}{page})',
			'harvard' => $author_year, 'vancouver' => '({ref})', 'ieee' => '[{ref}]', 'ama' => '({ref})', 'asa' => $author_year,
			'turabian' => '({author} {publication_year}{page})', 'wikipedia' => $author_year, 'acs' => '({ref})', 'aip' => '{ref}',
			'nlm' => '({ref})', 'aaa' => $author_year, 'apsa' => $author_year, 'oscola' => '(n {ref})', 'nature' => '{ref}',
			'acm' => '[{ref}]', 'bluebook' => $author_year, 'iso690' => '({author}, {publication_year})',
		)
	);
}

/**
 * Display names of the citation styles.
 *
 * @return array<string,string>
 */
function ifo_citation_names() {
	return array(
		'apa' => 'APA', 'mla' => 'MLA', 'chicago' => 'Chicago', 'harvard' => 'Harvard', 'vancouver' => 'Vancouver', 'ieee' => 'IEEE',
		'ama' => 'AMA', 'asa' => 'ASA', 'turabian' => 'Turabian', 'wikipedia' => 'Wikipedia', 'acs' => 'ACS', 'aip' => 'AIP',
		'nlm' => 'NLM', 'aaa' => 'AAA', 'apsa' => 'APSA', 'oscola' => 'OSCOLA', 'nature' => 'Nature', 'acm' => 'ACM',
		'bluebook' => 'Bluebook', 'iso690' => 'ISO 690',
	);
}

/**
 * Names of the export formats and their file extensions.
 *
 * @return array<string,array{label:string,ext:string}>
 */
function ifo_citation_exports() {
	return array(
		'bibtex'      => array( 'label' => __( 'BibTeX', 'ifo' ), 'ext' => 'bib' ),
		'ris'         => array( 'label' => __( 'RIS (Zotero, Mendeley)', 'ifo' ), 'ext' => 'ris' ),
		'endnote'     => array( 'label' => __( 'EndNote', 'ifo' ), 'ext' => 'enw' ),
		'csl-json'    => array( 'label' => __( 'CSL-JSON', 'ifo' ), 'ext' => 'json' ),
		'cff'         => array( 'label' => __( 'CFF', 'ifo' ), 'ext' => 'cff' ),
		'dublin-core' => array( 'label' => __( 'Dublin Core', 'ifo' ), 'ext' => 'xml' ),
	);
}

/**
 * Author names of a post for citing: the guest authors or the WordPress author.
 *
 * @param WP_Post $post Post.
 * @return string[]
 */
function ifo_citation_authors( $post ) {
	$names = array();
	foreach ( ifo_post_people( $post->ID ) as $person ) {
		$names[] = $person['name'];
	}
	return $names;
}

/**
 * Names joined for a bibliography entry: "A, B & C", or "A et al." beyond the threshold.
 *
 * @param string[] $names Names.
 * @return string
 */
function ifo_citation_author_line( $names ) {
	$count = count( $names );
	if ( 0 === $count ) {
		return '';
	}
	if ( $count > (int) ifo_opt( 'ci_et_al' ) ) {
		return $names[0] . ' et al.';
	}
	if ( $count > 1 ) {
		$last = array_pop( $names );
		return implode( ', ', $names ) . ' & ' . $last;
	}
	return $names[0];
}

/**
 * Is the citation box available for this post?
 *
 * @param WP_Post|null $post Post.
 * @return bool
 */
function ifo_citation_allowed( $post ) {
	if ( ! $post instanceof WP_Post || ! ifo_opt( 'ci_enabled' ) || ifo_plugin_still_active( 'citations' ) ) {
		return false;
	}
	if ( ! in_array( $post->post_type, ifo_option_types( 'ci_post_types' ), true ) ) {
		return false;
	}
	$excluded = array_map( 'absint', preg_split( '/[\s,]+/', (string) ifo_opt( 'ci_exclude' ), -1, PREG_SPLIT_NO_EMPTY ) );
	return ! in_array( $post->ID, $excluded, true );
}

/**
 * Everything the browser needs to build the citation of a post.
 *
 * @param WP_Post $post   Post.
 * @param string  $custom Author override.
 * @return array<string,mixed>
 */
function ifo_citation_data( $post, $custom = '' ) {
	$decode  = static function ( $text ) {
		return html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	};
	$names   = '' !== $custom ? array( $custom ) : ifo_citation_authors( $post );
	$created = get_post_time( 'Y-m-d', false, $post );
	$locale  = substr( get_locale(), 0, 2 );
	return array(
		'author'        => '' !== $custom ? $custom : ifo_citation_author_line( $names ),
		'surnames'      => array_map(
			static function ( $n ) {
				$parts = preg_split( '/\s+/', trim( $n ) );
				return end( $parts );
			},
			$names
		),
		'siteName'      => $decode( get_bloginfo( 'name' ) ),
		'title'         => $decode( get_the_title( $post ) ),
		'accessed'      => date_i18n( get_option( 'date_format' ) ),
		'accessedDMY'   => date_i18n( 'j F Y' ),
		'published'     => get_the_date( '', $post ),
		'publishedDMY'  => date_i18n( 'j F Y', strtotime( $created ) ),
		'year'          => ifo_original_year( $post->ID ) ? ifo_original_year( $post->ID ) : ( ifo_is_archive_text( $post->ID ) ? 'n.d.' : get_the_date( 'Y', $post ) ),
		'publishedISO'  => $created,
		'url'           => get_permalink( $post ),
		'language'      => $locale ? $locale : 'en',
		'orcid'         => sanitize_text_field( (string) get_post_meta( $post->ID, 'orcid', true ) ),
	);
}

/**
 * The shared, once-per-page data: templates and labels.
 */
function ifo_citation_print_shared() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done   = true;
	$shared = array(
		'styles'  => ifo_citation_styles(),
		'inline'  => ifo_citation_inline_templates(),
		'names'   => ifo_citation_names(),
		'et_al'   => (int) ifo_opt( 'ci_et_al' ),
		'copied'  => __( 'Citation copied', 'ifo' ),
	);
	add_action(
		'wp_footer',
		static function () use ( $shared ) {
			echo '<script type="application/json" id="ifo-cite-shared">' . wp_json_encode( $shared, JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n";
		},
		5
	);
}

/**
 * The [cite] shortcode.
 *
 * Attributes: style, mode (box or inline), formats and exclude_formats (comma
 * lists), custom_author, page (inline), show_copy, show_export.
 *
 * @param array $atts Attributes.
 * @return string
 */
function ifo_citation_shortcode( $atts ) {
	$post = get_post();
	if ( ! ifo_citation_allowed( $post ) ) {
		return '';
	}
	$atts = shortcode_atts(
		array(
			'style' => '', 'mode' => 'box', 'formats' => '', 'exclude_formats' => '', 'custom_author' => '', 'page' => '',
			'show_copy' => 'true', 'show_export' => 'true',
		),
		$atts,
		'cite'
	);

	$all     = array_keys( ifo_citation_styles() );
	$formats = (array) ifo_opt( 'ci_formats' );
	if ( '' !== trim( $atts['formats'] ) ) {
		$formats = array_intersect( array_map( 'sanitize_key', explode( ',', $atts['formats'] ) ), $all );
	}
	if ( '' !== trim( $atts['exclude_formats'] ) ) {
		$formats = array_diff( $formats, array_map( 'sanitize_key', explode( ',', $atts['exclude_formats'] ) ) );
	}
	$formats = array_values( array_intersect( $all, $formats ) );
	if ( ! $formats ) {
		$formats = array( 'apa' );
	}
	$style = sanitize_key( $atts['style'] );
	if ( ! in_array( $style, $formats, true ) ) {
		$style = in_array( ifo_opt( 'ci_default' ), $formats, true ) ? ifo_opt( 'ci_default' ) : $formats[0];
	}

	static $instance = 0;
	++$instance;
	wp_enqueue_style( 'ifo-citations' );
	wp_enqueue_script( 'ifo-citations' );
	ifo_citation_print_shared();

	$data           = ifo_citation_data( $post, sanitize_text_field( $atts['custom_author'] ) );
	$data['style']  = $style;
	$data['formats'] = $formats;
	$data['mode']   = 'inline' === $atts['mode'] ? 'inline' : 'box';
	$data['page']   = sanitize_text_field( $atts['page'] );

	if ( 'inline' === $data['mode'] ) {
		return '<span class="ifo-cite-inline" data-ifo-cite="' . esc_attr( wp_json_encode( $data ) ) . '"></span>';
	}

	$names   = ifo_citation_names();
	$exports = array_intersect_key( ifo_citation_exports(), array_flip( (array) ifo_opt( 'ci_exports' ) ) );
	$mode    = ifo_opt( 'ci_display' );
	$id      = 'ifo-cite-' . (int) $post->ID . '-' . $instance;
	$data['display'] = $mode;
	$show_copy       = ! in_array( strtolower( $atts['show_copy'] ), array( 'false', '0', 'no' ), true );
	$show_export     = $exports && ! in_array( strtolower( $atts['show_export'] ), array( 'false', '0', 'no' ), true );

	ob_start();
	?>
	<div class="ifo-cite" id="<?php echo esc_attr( $id ); ?>" role="region" aria-label="<?php esc_attr_e( 'Citation', 'ifo' ); ?>" data-ifo-cite="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
		<div class="ifo-cite__head">
			<span class="ifo-cite__label"><?php esc_html_e( 'Cite this as', 'ifo' ); ?></span>
			<?php if ( count( $formats ) > 1 && 'dropdown' === $mode ) : ?>
				<select class="ifo-cite__select" aria-label="<?php esc_attr_e( 'Citation style', 'ifo' ); ?>">
					<?php foreach ( $formats as $f ) : ?>
						<option value="<?php echo esc_attr( $f ); ?>" <?php selected( $style, $f ); ?>><?php echo esc_html( $names[ $f ] ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( count( $formats ) > 1 ) : ?>
				<div class="ifo-cite__tabs" role="group" aria-label="<?php esc_attr_e( 'Citation style', 'ifo' ); ?>">
					<?php foreach ( $formats as $f ) : ?>
						<button type="button" class="ifo-cite__tab" data-style="<?php echo esc_attr( $f ); ?>" aria-pressed="<?php echo $style === $f ? 'true' : 'false'; ?>"><?php echo esc_html( $names[ $f ] ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<span class="ifo-cite__single"><?php echo esc_html( $names[ $formats[0] ] ); ?></span>
			<?php endif; ?>
			<span class="ifo-cite__tools">
				<?php if ( $show_copy ) : ?>
					<button type="button" class="ifo-cite__btn ifo-cite__copy"><?php esc_html_e( 'Copy', 'ifo' ); ?></button>
				<?php endif; ?>
				<?php if ( $show_export ) : ?>
					<span class="ifo-cite__export">
						<button type="button" class="ifo-cite__btn ifo-cite__export-toggle" aria-expanded="false" aria-haspopup="true"><?php esc_html_e( 'Export', 'ifo' ); ?></button>
						<span class="ifo-cite__menu" role="menu" hidden>
							<?php foreach ( $exports as $key => $export ) : ?>
								<button type="button" role="menuitem" class="ifo-cite__option" data-format="<?php echo esc_attr( $key ); ?>" data-ext="<?php echo esc_attr( $export['ext'] ); ?>"><?php echo esc_html( $export['label'] ); ?></button>
							<?php endforeach; ?>
						</span>
					</span>
				<?php endif; ?>
			</span>
		</div>
		<div class="ifo-cite__output" aria-live="polite"></div>
		<span class="ifo-cite__status screen-reader-text" role="status"></span>
	</div>
	<?php
	return ob_get_clean();
}

if ( ifo_feature_opt( 'ci_enabled' ) && ! ifo_plugin_still_active( 'citations' ) ) {
	add_shortcode( 'cite', 'ifo_citation_shortcode' );
	add_shortcode( 'citepress_cite', 'ifo_citation_shortcode' );

	add_action(
		'wp_enqueue_scripts',
		static function () {
			wp_register_style( 'ifo-citations', IFO_URI . '/css/citations.css', array( 'ifo' ), IFO_VERSION );
			wp_register_script( 'ifo-citations', IFO_URI . '/js/citations.js', array(), IFO_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	);

	// Show the box automatically after (or before) the text.
	add_filter(
		'the_content',
		static function ( $content ) {
			if ( ! ifo_opt( 'ci_auto' ) || ! is_singular() || ! in_the_loop() || ! is_main_query() || false !== strpos( $content, 'ifo-cite' ) || has_shortcode( $content, 'cite' ) ) {
				return $content;
			}
			$box = ifo_citation_shortcode( array() );
			if ( '' === $box ) {
				return $content;
			}
			return 'top' === ifo_opt( 'ci_position' ) ? $box . $content : $content . $box;
		},
		30
	);

	// Google Scholar (Highwire Press) tags.
	add_action(
		'wp_head',
		static function () {
			$post = get_queried_object();
			if ( ! ifo_opt( 'ci_scholar' ) || ! is_singular() || ! ifo_citation_allowed( $post ) ) {
				return;
			}
			$data = ifo_citation_data( $post );
			$tags = array( array( 'citation_title', $data['title'] ) );
			foreach ( ifo_citation_authors( $post ) as $name ) {
				$tags[] = array( 'citation_author', $name );
			}
			$original = ifo_original_year( $post->ID );
			if ( $original ) {
				$tags[] = array( 'citation_publication_date', $original );
			} elseif ( ! ifo_is_archive_text( $post->ID ) ) {
				$tags[] = array( 'citation_publication_date', get_the_date( 'Y/m/d', $post ) );
			}
			$tags[] = array( 'citation_journal_title', $data['siteName'] );
			$tags[] = array( 'citation_public_url', $data['url'] );
			$tags[] = array( 'citation_language', $data['language'] );
			if ( '' !== $data['orcid'] ) {
				$tags[] = array( 'citation_author_orcid', $data['orcid'] );
			}
			echo "\n";
			foreach ( apply_filters( 'ifo_citation_scholar_tags', $tags, $post ) as $tag ) {
				printf( '<meta name="%s" content="%s" />' . "\n", esc_attr( $tag[0] ), esc_attr( $tag[1] ) );
			}
		},
		5
	);
}
