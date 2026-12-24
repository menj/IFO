<?php
/**
 * Citations: a "Cite this as" box with 20 citation styles, copy to clipboard
 * and export (BibTeX, RIS, EndNote, CSL-JSON, CFF, Dublin Core), a
 * parenthetical in-text mode, and Google Scholar tags. Replaces the CitePress
 * plugin and keeps its `[cite]` shortcode. The box itself is built in the
 * browser by js/citations.js from the data printed here.
 *
 * Also from CitePress: numbered references (`[cite mode="bibliography"]`)
 * gathered into a reference list by `[cite_bibliography]`, the citation
 * block (`citepress/block`, so saved pages keep working), and optional
 * counts of copies and exports, kept per page as anonymous totals in post
 * meta instead of the plugin's table of visitor records.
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
		'postId'        => (int) $post->ID,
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
		'count'   => ifo_opt( 'ci_analytics' ) ? esc_url_raw( rest_url( 'ifo/v1/cite-count' ) ) : '',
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
	$host = get_post();
	$atts = (array) $atts;
	$post = ! empty( $atts['post_id'] ) ? get_post( absint( $atts['post_id'] ) ) : $host;
	// Another work may be cited when it is published; the page itself only where citations are allowed.
	if ( $post !== $host ? ! ( $post instanceof WP_Post && 'publish' === $post->post_status && ifo_opt( 'ci_enabled' ) ) : ! ifo_citation_allowed( $post ) ) {
		return '';
	}
	$atts = shortcode_atts(
		array(
			'style' => '', 'mode' => 'box', 'formats' => '', 'exclude_formats' => '', 'custom_author' => '', 'page' => '',
			'show_copy' => 'true', 'show_export' => 'true', 'post_id' => 0,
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
	$data['mode']   = in_array( $atts['mode'], array( 'inline', 'bibliography' ), true ) ? $atts['mode'] : 'box';
	$data['page']   = sanitize_text_field( $atts['page'] );

	if ( 'bibliography' === $data['mode'] ) {
		if ( '' === trim( (string) ( is_array( $atts ) && isset( $atts['style'] ) ? $atts['style'] : '' ) ) ) {
			$data['style'] = in_array( ifo_opt( 'ci_bib_style' ), $all, true ) ? ifo_opt( 'ci_bib_style' ) : $style;
		}
		if ( ! ifo_citation_has_bibliography( $host ) ) {
			return '<span class="ifo-cite-plain" data-ifo-cite="' . esc_attr( wp_json_encode( $data ) ) . '"></span>';
		}
		return ifo_citation_reference( $post, $data );
	}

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

/**
 * Whether a page carries a reference list.
 *
 * @param WP_Post|null $post Page.
 * @return bool
 */
function ifo_citation_has_bibliography( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	$c = $post->post_content;
	return has_shortcode( $c, 'cite_bibliography' ) || has_shortcode( $c, 'citepress_cite_bibliography' );
}

/**
 * The references cited so far on this page, in order of first citation.
 *
 * @param array|null $add Entry to record: post, data.
 * @return array{refs:array<int,array>,marks:int}
 */
function ifo_citation_refs( $add = null ) {
	static $state = array( 'refs' => array(), 'marks' => 0 );
	if ( null !== $add ) {
		$id = (int) $add['post']->ID;
		++$state['marks'];
		if ( ! isset( $state['refs'][ $id ] ) ) {
			$state['refs'][ $id ] = array( 'n' => count( $state['refs'] ) + 1, 'data' => $add['data'], 'marks' => array() );
		}
		$state['refs'][ $id ]['marks'][] = $state['marks'];
	}
	return $state;
}

/**
 * A numbered reference mark in the text, linked to its entry in the list.
 *
 * @param WP_Post $post Work cited.
 * @param array   $data Citation data.
 * @return string
 */
function ifo_citation_reference( $post, $data ) {
	$state = ifo_citation_refs( array( 'post' => $post, 'data' => $data ) );
	$ref   = $state['refs'][ (int) $post->ID ];
	$page  = '' !== $data['page'] ? ', ' . $data['page'] : '';
	return sprintf(
		'<sup class="ifo-cite-ref"><a href="#ifo-ref-%1$d" id="ifo-cite-mark-%2$d" role="doc-noteref" aria-label="%3$s">[%1$d%4$s]</a></sup>',
		$ref['n'],
		$state['marks'],
		/* translators: %d: reference number */
		esc_attr( sprintf( __( 'Reference %d', 'ifo' ), $ref['n'] ) ),
		esc_html( $page )
	);
}

/**
 * `[cite_bibliography]`: the list of the references cited above it.
 *
 * Attributes: style, heading (default "References"), heading_tag (h2–h6),
 * numbered (true), link_back (true).
 *
 * @param array $atts Attributes.
 * @return string
 */
function ifo_citation_bibliography( $atts ) {
	$atts  = shortcode_atts(
		array( 'style' => '', 'heading' => __( 'References', 'ifo' ), 'heading_tag' => 'h3', 'numbered' => 'true', 'link_back' => 'true' ),
		$atts,
		'cite_bibliography'
	);
	$state = ifo_citation_refs();
	if ( ! $state['refs'] ) {
		return '';
	}
	$no       = array( 'false', '0', 'no' );
	$tag      = in_array( $atts['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $atts['heading_tag'] : 'h3';
	$list     = in_array( strtolower( $atts['numbered'] ), $no, true ) ? 'ul' : 'ol';
	$back     = ! in_array( strtolower( $atts['link_back'] ), $no, true );
	$style    = sanitize_key( $atts['style'] );
	$styles   = ifo_citation_styles();
	wp_enqueue_style( 'ifo-citations' );
	wp_enqueue_script( 'ifo-citations' );
	ifo_citation_print_shared();

	$out = '<section class="ifo-bib" role="doc-bibliography">';
	if ( '' !== trim( $atts['heading'] ) ) {
		$out .= '<' . $tag . ' class="ifo-bib__title">' . esc_html( $atts['heading'] ) . '</' . $tag . '>';
	}
	$out .= '<' . $list . ' class="ifo-bib__list">';
	foreach ( $state['refs'] as $ref ) {
		$data = $ref['data'];
		if ( isset( $styles[ $style ] ) ) {
			$data['style'] = $style;
		}
		$out .= '<li id="ifo-ref-' . (int) $ref['n'] . '" role="doc-endnote"><span class="ifo-cite-plain" data-ifo-cite="' . esc_attr( wp_json_encode( $data ) ) . '"></span>';
		if ( $back ) {
			foreach ( $ref['marks'] as $i => $mark ) {
				$label = count( $ref['marks'] ) > 1 ? '↩' . ( $i + 1 ) : '↩';
				/* translators: %d: reference number */
				$out  .= ' <a class="ifo-bib__back" href="#ifo-cite-mark-' . (int) $mark . '" role="doc-backlink" aria-label="' . esc_attr( sprintf( __( 'Back to reference %d in the text', 'ifo' ), $ref['n'] ) ) . '">' . esc_html( $label ) . '</a>';
			}
		}
		$out .= '</li>';
	}
	return $out . '</' . $list . '></section>';
}

/**
 * The citation block: the plugin's block, drawn on the server.
 *
 * @param array $a Block attributes.
 * @return string
 */
function ifo_citation_block( $a ) {
	$flag = static function ( $k ) use ( $a ) {
		return ! isset( $a[ $k ] ) || $a[ $k ] ? 'true' : 'false';
	};
	return ifo_citation_shortcode(
		array(
			'style'           => isset( $a['citationStyle'] ) ? (string) $a['citationStyle'] : '',
			'mode'            => isset( $a['mode'] ) ? (string) $a['mode'] : 'box',
			'custom_author'   => isset( $a['customAuthor'] ) ? (string) $a['customAuthor'] : '',
			'formats'         => isset( $a['formats'] ) ? (string) $a['formats'] : '',
			'exclude_formats' => isset( $a['excludeFormats'] ) ? (string) $a['excludeFormats'] : '',
			'page'            => isset( $a['page'] ) ? (string) $a['page'] : '',
			'post_id'         => isset( $a['postId'] ) ? (int) $a['postId'] : 0,
			'show_copy'       => $flag( 'showCopy' ),
			'show_export'     => $flag( 'showExport' ),
		)
	);
}

/**
 * Citation counts: copies and exports per page, as totals.
 *
 * @param WP_REST_Request $req Request.
 * @return WP_REST_Response
 */
function ifo_citation_count( WP_REST_Request $req ) {
	$id     = absint( $req['post'] );
	$action = sanitize_key( $req['action'] );
	$what   = sanitize_key( $req['what'] );
	$post   = get_post( $id );
	if ( ! ifo_opt( 'ci_analytics' ) || ! $post || 'publish' !== $post->post_status || ! in_array( $action, array( 'copy', 'export' ), true ) || '' === $what || strlen( $what ) > 20 ) {
		return new WP_REST_Response( null, 204 );
	}
	$known = 'copy' === $action ? array_keys( ifo_citation_styles() ) : array_keys( ifo_citation_exports() );
	if ( ! in_array( $what, $known, true ) ) {
		return new WP_REST_Response( null, 204 );
	}
	// One count per visitor and action a minute, without storing who they are.
	$key = 'ifo_cc_' . md5( $id . $action . $what . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' ) . wp_salt() );
	if ( get_transient( $key ) ) {
		return new WP_REST_Response( null, 204 );
	}
	set_transient( $key, 1, MINUTE_IN_SECONDS );
	$counts = get_post_meta( $id, '_ifo_cite_counts', true );
	$counts = is_array( $counts ) ? $counts : array();
	$counts[ $action . ':' . $what ] = ( isset( $counts[ $action . ':' . $what ] ) ? (int) $counts[ $action . ':' . $what ] : 0 ) + 1;
	update_post_meta( $id, '_ifo_cite_counts', $counts );
	return new WP_REST_Response( null, 204 );
}

/**
 * The counts, most cited first, for IFO Options.
 */
function ifo_citation_analytics_table() {
	if ( ! ifo_opt( 'ci_analytics' ) ) {
		return;
	}
	$posts = get_posts( array( 'post_type' => 'any', 'posts_per_page' => 100, 'meta_key' => '_ifo_cite_counts', 'fields' => 'ids', 'no_found_rows' => true ) );
	$rows  = array();
	foreach ( $posts as $id ) {
		$c = get_post_meta( $id, '_ifo_cite_counts', true );
		$c = is_array( $c ) ? array_filter( $c, 'is_int' ) : array();
		$copy   = 0;
		$export = 0;
		$top    = array();
		foreach ( $c as $k => $n ) {
			list( $a, $w ) = array_pad( explode( ':', $k, 2 ), 2, '' );
			'copy' === $a ? $copy += (int) $n : $export += (int) $n;
			$top[ $w ] = ( isset( $top[ $w ] ) ? $top[ $w ] : 0 ) + (int) $n;
		}
		arsort( $top );
		$rows[] = array( $id, $copy, $export, (string) key( $top ) );
	}
	usort(
		$rows,
		static function ( $a, $b ) {
			return ( $b[1] + $b[2] ) - ( $a[1] + $a[2] );
		}
	);
	echo '<div class="ifo-field"><span class="ifo-field__label">' . esc_html__( 'Most cited', 'ifo' ) . '</span>';
	if ( ! $rows ) {
		echo '<p class="description">' . esc_html__( 'Nothing counted yet.', 'ifo' ) . '</p></div>';
		return;
	}
	echo '<table class="widefat striped ifo-cite-stats"><thead><tr><th>' . esc_html__( 'Page', 'ifo' ) . '</th><th>' . esc_html__( 'Copies', 'ifo' ) . '</th><th>' . esc_html__( 'Exports', 'ifo' ) . '</th><th>' . esc_html__( 'Most used', 'ifo' ) . '</th></tr></thead><tbody>';
	foreach ( array_slice( $rows, 0, 20 ) as $r ) {
		printf( '<tr><td><a href="%s">%s</a></td><td>%d</td><td>%d</td><td>%s</td></tr>', esc_url( get_permalink( $r[0] ) ), esc_html( get_the_title( $r[0] ) ), (int) $r[1], (int) $r[2], esc_html( $r[3] ) );
	}
	echo '</tbody></table></div>';
}

if ( ifo_feature_opt( 'ci_enabled' ) && ! ifo_plugin_still_active( 'citations' ) ) {
	add_shortcode( 'cite_bibliography', 'ifo_citation_bibliography' );
	add_shortcode( 'citepress_cite_bibliography', 'ifo_citation_bibliography' );

	add_action(
		'init',
		static function () {
			wp_register_script( 'ifo-cite-block', IFO_URI . '/js/cite-block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ), IFO_VERSION, true );
			$attrs = array(
				'citationStyle'  => array( 'type' => 'string', 'default' => '' ),
				'mode'           => array( 'type' => 'string', 'default' => 'box' ),
				'showExport'     => array( 'type' => 'boolean', 'default' => true ),
				'showToggle'     => array( 'type' => 'boolean', 'default' => true ),
				'showCopy'       => array( 'type' => 'boolean', 'default' => true ),
				'showLink'       => array( 'type' => 'boolean', 'default' => true ),
				'customAuthor'   => array( 'type' => 'string', 'default' => '' ),
				'formats'        => array( 'type' => 'string', 'default' => '' ),
				'excludeFormats' => array( 'type' => 'string', 'default' => '' ),
				'page'           => array( 'type' => 'string', 'default' => '' ),
				'postId'         => array( 'type' => 'integer', 'default' => 0 ),
			);
			if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'citepress/block' ) ) {
				register_block_type( 'citepress/block', array( 'api_version' => 3, 'title' => __( 'Citation', 'ifo' ), 'category' => 'text', 'editor_script' => 'ifo-cite-block', 'attributes' => $attrs, 'render_callback' => 'ifo_citation_block' ) );
			}
		}
	);

	add_action(
		'rest_api_init',
		static function () {
			register_rest_route(
				'ifo/v1',
				'/cite-count',
				array(
					'methods'             => 'POST',
					'callback'            => 'ifo_citation_count',
					'permission_callback' => '__return_true',
					'args'                => array(
						'post'   => array( 'required' => true, 'type' => 'integer' ),
						'action' => array( 'required' => true, 'type' => 'string' ),
						'what'   => array( 'required' => true, 'type' => 'string' ),
					),
				)
			);
		}
	);
}
