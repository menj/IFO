<?php
/**
 * IFO Options tabs for the built-in features that replace plugins: Authors &
 * Posts, Typography and Reading Tools. The fields are drawn from the schema
 * in feature-options.php, so a field exists in one place only.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * One field, drawn from its schema entry.
 *
 * @param string $key   Option key.
 * @param string $label Label.
 * @param string $help  Help text.
 * @param array  $names Display names for the choices of a key or list field.
 */
function ifo_feature_field( $key, $label, $help = '', $names = array() ) {
	$schema = ifo_feature_schema();
	if ( ! isset( $schema[ $key ] ) ) {
		return;
	}
	$def = $schema[ $key ];
	$id  = 'ifo-' . str_replace( '_', '-', $key );
	$val = ifo_opt( $key );
	$nm  = static function ( $choice ) use ( $names ) {
		return isset( $names[ $choice ] ) ? $names[ $choice ] : ucfirst( str_replace( '-', ' ', $choice ) );
	};
	switch ( $def['type'] ) {
		case 'flag':
			ifo_toggle( $key, $label, $help );
			return;
		case 'key':
			ifo_row_open( $label, $id, $help );
			printf( '<select id="%1$s" name="ifo_options[%2$s]" class="ifo-input">', esc_attr( $id ), esc_attr( $key ) );
			foreach ( $def['choices'] as $c ) {
				printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $c ), selected( $val, $c, false ), esc_html( $nm( $c ) ) );
			}
			echo '</select>';
			ifo_row_close();
			return;
		case 'int':
			ifo_text(
				$key,
				$label,
				$help,
				'number',
				array(
					'min'  => $def['min'],
					'max'  => $def['max'],
					'step' => 1,
				)
			);
			return;
		case 'hex':
			ifo_text( $key, $label, $help, 'text', array( 'placeholder' => '#c5974b', 'maxlength' => 7 ) );
			return;
		case 'area':
			ifo_row_open( $label, 'ifo-' . $key, $help );
			printf( '<textarea id="ifo-%1$s" name="ifo_options[%1$s]" rows="5" class="large-text code">%2$s</textarea>', esc_attr( $key ), esc_textarea( (string) $val ) );
			ifo_row_close();
			return;
		case 'types':
		case 'taxes':
		case 'list':
			$choices = 'types' === $def['type'] ? ifo_feature_post_types() : ( 'taxes' === $def['type'] ? ifo_feature_taxonomies() : $def['choices'] );
			if ( 'toc_post_types' === $key ) {
				$choices = array_diff( $choices, array( 'page' ) );
			}
			$chosen  = (array) $val;
			ifo_row_open( $label, '', $help );
			echo '<div class="ifo-checks">';
			foreach ( $choices as $c ) {
				$text = $nm( $c );
				if ( 'types' === $def['type'] ) {
					$obj  = get_post_type_object( $c );
					$text = $obj ? $obj->labels->name : $c;
				} elseif ( 'taxes' === $def['type'] ) {
					$obj  = get_taxonomy( $c );
					$text = $obj ? $obj->labels->name : $c;
				}
				printf(
					'<label><input type="checkbox" name="ifo_options[%1$s][]" value="%2$s"%3$s /> %4$s</label> ',
					esc_attr( $key ),
					esc_attr( $c ),
					checked( in_array( $c, $chosen, true ), true, false ),
					esc_html( $text )
				);
			}
			echo '</div>';
			ifo_row_close();
			return;
		default:
			ifo_text( $key, $label, $help );
	}
}

/**
 * Draw the options of one feature tab.
 *
 * @param string $tab Tab slug: authors, typography or reading.
 */
function ifo_render_feature_panel( $tab ) {
	$f = 'ifo_feature_field';
	if ( 'authors' === $tab ) {
		echo '<h2 class="ifo-panel__title">' . esc_html__( 'Guest authors', 'ifo' ) . '</h2>';
		$f( 'ga_enabled', __( 'Guest authors', 'ifo' ), __( 'Adds an "Author names" field to posts. A name there replaces the WordPress user wherever the author is shown, and in the structured data.', 'ifo' ) );
		$f( 'ga_post_types', __( 'Post types', 'ifo' ) );
		$f( 'ga_default', __( 'Default author', 'ifo' ), __( 'Shown on posts with no author names. Leave empty to use the post\'s WordPress user.', 'ifo' ) );
		$f( 'ga_join', __( 'Joining several names', 'ifo' ), '', array( 'natural' => 'A, B and C', 'comma' => 'A, B, C', 'ampersand' => 'A & B & C' ) );
		$f( 'ga_singular_only', __( 'Single pages only', 'ifo' ), __( 'Leaves the WordPress author in lists and archives.', 'ifo' ) );

		echo '<h2 class="ifo-panel__title">' . esc_html__( 'Unlisted posts', 'ifo' ) . '</h2>';
		$f( 'ul_enabled', __( 'Unlisted posts and pages', 'ifo' ), __( 'Tick "Unlisted" in the Page options box of a post or page: it keeps its address but leaves archives, search, menus listing pages, the sitemap and the previous/next links, and is marked noindex.', 'ifo' ) );

		echo '<h2 class="ifo-panel__title">' . esc_html__( 'Language alternates', 'ifo' ) . '</h2>';
		$f( 'hl_html_lang', __( 'Page language', 'ifo' ), __( 'Lets a page set its own language code (for example ar) on the html element.', 'ifo' ) );
		$f( 'hl_post_types', __( 'Post types', 'ifo' ) );

		echo '<h2 class="ifo-panel__title">' . esc_html__( 'Reorder', 'ifo' ) . '</h2>';
		$f( 'ro_taxonomies', __( 'Taxonomies', 'ifo' ), __( 'Their terms can be put in a manual order, under Reorder in the menu of each post type that uses them.', 'ifo' ) );
		$f( 'ro_new', __( 'New posts', 'ifo' ), __( 'Where posts not yet placed appear in an ordered list.', 'ifo' ), array( 'top' => __( 'At the top', 'ifo' ), 'bottom' => __( 'At the bottom', 'ifo' ) ) );
		$f( 'ro_adjacent', __( 'Previous and next follow the order', 'ifo' ), __( 'On a post in an ordered category, the previous/next links go to its neighbours in that order.', 'ifo' ) );
		return;
	}

	if ( 'typography' === $tab ) {
		echo '<h2 class="ifo-panel__title">' . esc_html__( 'Justified text', 'ifo' ) . '</h2>';
		$f( 'ty_justify', __( 'Justify text', 'ifo' ) );
		$f( 'ty_scope', __( 'Where', 'ifo' ), '', array( 'content' => __( 'Page and post content only', 'ifo' ), 'all' => __( 'Whole site', 'ifo' ) ) );
		$f( 'ty_hyphen', __( 'Hyphenation', 'ifo' ), __( 'Breaks long words at the line end, which keeps justified lines even.', 'ifo' ) );
		$f( 'ty_mobile_off', __( 'Phones keep ragged text', 'ifo' ), __( 'Justifies only on screens wider than 768px.', 'ifo' ) );
		$f( 'ty_exclude', __( 'Leave out', 'ifo' ), __( 'CSS selectors, separated by commas, that are never justified.', 'ifo' ) );

		echo '<h2 class="ifo-panel__title">' . esc_html__( 'Drop cap', 'ifo' ) . '</h2>';
		$f( 'ty_dc', __( 'Drop cap on the first paragraph', 'ifo' ), __( 'Or use <code>[dropcap]</code> by hand.', 'ifo' ) );
		$f( 'ty_dc_style', __( 'Style', 'ifo' ), '', array( 'drop' => __( 'Dropped', 'ifo' ), 'raised' => __( 'Raised', 'ifo' ), 'diamond' => __( 'In a diamond', 'ifo' ) ) );
		$f( 'ty_serif', __( 'Serif type for long texts', 'ifo' ), __( 'Articles, reviews and book chapters are set in a book face; headings, menus and the rest of the site keep their own.', 'ifo' ) );
		$f( 'ty_dc_lines', __( 'Lines tall', 'ifo' ) );
		$f( 'ty_dc_font', __( 'Font', 'ifo' ), '', array( 'heading' => __( 'Heading font', 'ifo' ), 'inherit' => __( 'Body font', 'ifo' ), 'custom' => __( 'Custom', 'ifo' ) ) );
		$f( 'ty_dc_custom', __( 'Custom font stack', 'ifo' ) );
		$f( 'ty_dc_colour', __( 'Colour', 'ifo' ), __( 'Empty uses the accent colour of the colour scheme.', 'ifo' ) );
		$f( 'ty_dc_mobile_off', __( 'Not on phones', 'ifo' ) );

		echo '<h2 class="ifo-panel__title">' . esc_html__( 'Text flow', 'ifo' ) . '</h2>';
		$f( 'ty_widows', __( 'Prevent single-word last lines', 'ifo' ), __( 'Joins the last words of a paragraph with non-breaking spaces.', 'ifo' ) );
		$f( 'ty_widow_min', __( 'Apply to paragraphs of at least … words', 'ifo' ) );
		$f( 'ty_widow_pull', __( 'Keep the last … words together', 'ifo' ) );
		$f( 'ty_dash', __( 'Unbreakable dashes', 'ifo' ) );
		$f( 'ty_single', __( 'Keep one-letter words with the next word', 'ifo' ) );
		$f( 'ty_units', __( 'Keep numbers with their units', 'ifo' ) );
		$f( 'ty_unit_list', __( 'Units', 'ifo' ) );
		$f( 'ty_caps', __( 'Small capitals for runs of capitals', 'ifo' ) );
		$f( 'ty_numbers', __( 'Old-style figures', 'ifo' ) );
		$f( 'ty_amps', __( 'Styled ampersands', 'ifo' ) );
		$f( 'ty_hang', __( 'Hanging opening quotation marks', 'ifo' ) );
		$f( 'ty_urls', __( 'Allow long web addresses to wrap', 'ifo' ) );

		echo '<h2 class="ifo-panel__title">' . esc_html__( 'Measure', 'ifo' ) . '</h2>';
		$f( 'ty_line_height', __( 'Line height', 'ifo' ), __( 'A number (1.7) or length. Empty keeps the theme\'s.', 'ifo' ) );
		$f( 'ty_para_spacing', __( 'Space between paragraphs', 'ifo' ), __( 'For example 1.2em.', 'ifo' ) );
		$f( 'ty_max_width', __( 'Maximum text width', 'ifo' ), __( 'For example 68ch.', 'ifo' ) );
		return;
	}

	// Reading tools.
	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Abstract box', 'ifo' ) . '</h2>';
	$f( 'ab_enabled', __( 'Abstract box', 'ifo' ), __( 'The Abstract block, or <code>[abstract]…[/abstract]</code>. Boxes written for the old plugin keep working.', 'ifo' ) );
	$f( 'ab_style', __( 'Style', 'ifo' ) );
	$f( 'ab_hover', __( 'Lift on hover', 'ifo' ) );
	$f( 'ab_radius', __( 'Corner radius (px)', 'ifo' ) );
	$f( 'ab_schema', __( 'Structured data', 'ifo' ), __( 'Adds the abstract to the page\'s JSON-LD.', 'ifo' ) );
	$f( 'ab_schema_type', __( 'Schema type', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Citations', 'ifo' ) . '</h2>';
	$f( 'ci_enabled', __( 'Citation boxes', 'ifo' ), __( '<code>[cite]</code> shows how to cite the page, in the styles chosen below, with copy and export.', 'ifo' ) );
	$f( 'ci_auto', __( 'Add automatically', 'ifo' ), __( 'Shows the box on every page of the post types below, without the shortcode.', 'ifo' ) );
	$f( 'ci_position', __( 'Position', 'ifo' ) );
	$f( 'ci_post_types', __( 'Post types', 'ifo' ) );
	$f( 'ci_exclude', __( 'Leave out (post IDs)', 'ifo' ) );
	$f( 'ci_formats', __( 'Citation styles', 'ifo' ), '', array( 'apa' => 'APA', 'mla' => 'MLA', 'ama' => 'AMA', 'asa' => 'ASA', 'ieee' => 'IEEE', 'acs' => 'ACS', 'aip' => 'AIP', 'nlm' => 'NLM', 'aaa' => 'AAA', 'apsa' => 'APSA', 'acm' => 'ACM', 'oscola' => 'OSCOLA', 'iso690' => 'ISO 690' ) );
	$f( 'ci_default', __( 'Default style', 'ifo' ), '', array( 'apa' => 'APA', 'mla' => 'MLA' ) );
	$f( 'ci_display', __( 'Style picker', 'ifo' ) );
	$f( 'ci_exports', __( 'Export formats', 'ifo' ), '', array( 'bibtex' => 'BibTeX', 'ris' => 'RIS', 'endnote' => 'EndNote', 'csl-json' => 'CSL-JSON', 'cff' => 'CFF', 'dublin-core' => 'Dublin Core' ) );
	$f( 'ci_et_al', __( '"et al." after … authors', 'ifo' ) );
	$f( 'ci_scholar', __( 'Google Scholar meta tags', 'ifo' ) );
	$f( 'ci_bib_style', __( 'Reference list style', 'ifo' ), __( '<code>[cite mode="bibliography" post_id="…"]</code> numbers a reference in the text; <code>[cite_bibliography]</code> lists them.', 'ifo' ), array( 'apa' => 'APA', 'mla' => 'MLA' ) );
	$f( 'ci_analytics', __( 'Count copies and exports', 'ifo' ), __( 'Keeps a running count per page and style. Nothing about the visitor is stored.', 'ifo' ) );
	ifo_citation_analytics_table();

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Pull quotes', 'ifo' ) . '</h2>';
	$f( 'pq_enabled', __( 'Pull quotes', 'ifo' ), __( 'One line of the text, in its own words, set apart in a frame. Page options can choose another line or switch it off for one page. A text with a Pullquote block of its own is left alone.', 'ifo' ) );
	$f( 'pq_post_types', __( 'Post types', 'ifo' ) );
	$f( 'pq_auto', __( 'Pick a line when none is chosen', 'ifo' ), __( 'For new articles and chapters, and for a text edited since its line was chosen.', 'ifo' ) );
	$f( 'pq_min_words', __( 'Pick only from texts of at least … words', 'ifo' ) );
	$f( 'pq_exclude', __( 'Leave out (post IDs)', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'End mark', 'ifo' ) . '</h2>';
	$f( 'em_enabled', __( 'End mark', 'ifo' ), __( 'A small symbol or image after the last paragraph. Also <code>[endmark]</code>; switch it off for one page in Page options.', 'ifo' ) );
	$f( 'em_post_types', __( 'Post types', 'ifo' ) );
	$f( 'em_type', __( 'Kind', 'ifo' ) );
	$f( 'em_symbol', __( 'Symbol', 'ifo' ) );
	ifo_media( 'em_image_id', __( 'Image', 'ifo' ), __( 'Used when the kind is Image. Leave empty for the theme’s round portrait of Al Faruqi.', 'ifo' ), IFO_URI . '/assets/img/endmark-faruqi.webp' );
	$f( 'em_size', __( 'Size (px)', 'ifo' ) );
	$f( 'em_min_words', __( 'Only on texts of at least … words', 'ifo' ) );
	$f( 'em_exclude', __( 'Leave out (post IDs)', 'ifo' ) );
	$f( 'em_schema', __( 'Structured data', 'ifo' ), __( 'Describes the end mark in the page\'s JSON-LD.', 'ifo' ) );
	$f( 'em_schema_type', __( 'Schema type', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Footnotes', 'ifo' ) . '</h2>';
	$f( 'fn_enabled', __( 'Footnotes in double brackets', 'ifo' ), __( 'Text written as <code>((a note))</code> becomes a numbered footnote with a list at the end. Books keep their own <code>[^n]</code> notes.', 'ifo' ) );
	$f( 'fn_combine', __( 'Combine repeated notes', 'ifo' ) );
	$f( 'fn_tooltips', __( 'Show the note on hover', 'ifo' ) );
	$f(
		'fn_style',
		__( 'Numbering', 'ifo' ),
		__( 'A post can choose its own in Page options.', 'ifo' ),
		ifo_footnote_style_names()
	);
	$f( 'fn_symbol', __( 'Symbol', 'ifo' ), __( 'For “Symbols” numbering: repeated for each note (*, **, ***).', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Last updated', 'ifo' ) . '</h2>';
	$f( 'lm_enabled', __( 'Show the modified date', 'ifo' ), __( 'A "last updated" line on posts. Or place <code>[modified]</code> anywhere.', 'ifo' ) );
	$f( 'lm_post_types', __( 'Post types', 'ifo' ) );
	$f( 'lm_position', __( 'Position', 'ifo' ), '', array( 'before' => __( 'Before the text', 'ifo' ), 'after' => __( 'After the text', 'ifo' ) ) );
	$f( 'lm_template', __( 'Wording', 'ifo' ), __( 'Tags: <code>%modified_date%</code>, <code>%published_date%</code>, <code>%author_name%</code>.', 'ifo' ) );
	$f( 'lm_format', __( 'Date format', 'ifo' ), __( 'PHP date format. Empty uses Settings → General.', 'ifo' ) );
	$f( 'lm_relative', __( 'Show as "3 days ago"', 'ifo' ) );
	$f( 'lm_gap', __( 'Hide when updated within … minutes of publishing', 'ifo' ) );
	$f( 'lm_author', __( 'Author tag shows', 'ifo' ), '', array( 'editor' => __( 'Last person to edit', 'ifo' ), 'author' => __( 'Original author', 'ifo' ) ) );
	$f( 'lm_header', __( 'Send a Last-Modified header', 'ifo' ), __( 'Lets browsers and search engines know when a page last changed.', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Reading time', 'ifo' ) . '</h2>';
	$f( 'rd_enabled', __( 'Show reading time', 'ifo' ), __( 'Or place <code>[reading_time]</code> anywhere.', 'ifo' ) );
	$f( 'rd_post_types', __( 'Post types', 'ifo' ) );
	$f( 'rd_position', __( 'Position', 'ifo' ), '', array( 'before' => __( 'Before the text', 'ifo' ), 'after' => __( 'After the text', 'ifo' ) ) );
	$f( 'rd_excerpt', __( 'Also in excerpts', 'ifo' ) );
	$f( 'rd_wpm', __( 'Words per minute', 'ifo' ) );
	$f( 'rd_images', __( 'Count pictures', 'ifo' ) );
	$f( 'rd_label', __( 'Label', 'ifo' ) );
	$f( 'rd_one', __( 'Unit, one', 'ifo' ) );
	$f( 'rd_many', __( 'Unit, several', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Table of contents', 'ifo' ) . '</h2>';
	$f( 'toc_enabled', __( 'Table of contents', 'ifo' ), __( 'A linked list of the sections at the start of long texts, with anchors on each heading and schema.org data. Or place <code>[wp_toc]</code> where it should go; switch it off for one page in Page options.', 'ifo' ) );
	$f( 'toc_post_types', __( 'Additional post types', 'ifo' ), __( 'Pages automatically use the built-in table of contents from two matching headings onwards.', 'ifo' ) );
	$f( 'toc_min', __( 'Minimum headings for additional post types', 'ifo' ) );
	$f( 'toc_tags', __( 'Heading levels', 'ifo' ), '', array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6' ) );
	$f( 'toc_position', __( 'Position', 'ifo' ), '', array( 'before_first_heading' => __( 'Before the first heading', 'ifo' ), 'after_first_paragraph' => __( 'After the first paragraph', 'ifo' ), 'top' => __( 'At the top', 'ifo' ) ) );
	$f( 'toc_title', __( 'Title', 'ifo' ) );
	$f( 'toc_collapsible', __( 'Can be folded', 'ifo' ) );
	$f( 'toc_collapsed', __( 'Folded at first', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Profiles', 'ifo' ) . '</h2>';
	$f( 'pf_person', __( 'Al Faruqi elsewhere', 'ifo' ), __( 'One address per line: his records in VIAF, ISNI, WorldCat, Wikidata, Wikipedia, Goodreads and the like. Shown as icons in the footer and given to search engines as the same person.', 'ifo' ) );
	$f( 'pf_site', __( 'The site’s accounts', 'ifo' ), __( 'One address per line: YouTube, Facebook, X and so on. Shown as icons after his records.', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Translations', 'ifo' ) . '</h2>';
	$f( 'tr_enabled', __( 'English translations', 'ifo' ), __( 'For chapters in Arabic or another language with a translation file beside them (<code>01-introduction.en.md</code>, one English paragraph for each original paragraph). Selecting text in a paragraph shows its English; the whole translation follows the chapter.', 'ifo' ) );
	$f( 'tr_tap', __( 'Also open on tap or click', 'ifo' ), __( 'Without it, only selecting text opens the translation.', 'ifo' ) );
	$f( 'tr_label', __( 'Heading of the full translation', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Search addresses', 'ifo' ) . '</h2>';
	$f( 'sp_enabled', __( 'Readable search addresses', 'ifo' ), __( 'Searches go to <code>/search/word/</code> instead of <code>/?s=word</code>. Needs pretty permalinks.', 'ifo' ) );
	$f( 'sp_base', __( 'Word in the address', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Bible references', 'ifo' ) . '</h2>';
	$f( 'bx_enabled', __( 'Link Bible references', 'ifo' ), __( 'Chapter-and-verse references in the text (Genesis 6:2-4, Matthew 22:21, سفر التكوين ٣٢ : ٢٨) open the verse on The Bible Exposed. The text itself is not changed.', 'ifo' ) );
	$f( 'bx_base', __( 'Bible address', 'ifo' ), __( 'Book, chapter and verse are added as <code>genesis/6/#v2</code>.', 'ifo' ) );

	echo '<h2 class="ifo-panel__title">' . esc_html__( 'Wikipedia previews', 'ifo' ) . '</h2>';
	$f( 'wp_enabled', __( 'Wikipedia previews', 'ifo' ), __( 'A card with the start of the article appears when a marked link is used. When one is opened, the reader\'s browser asks wikipedia.org for it; nothing is requested before that.', 'ifo' ) );
	$f( 'wp_detect', __( 'Detect links', 'ifo' ), __( 'Also treats ordinary links to Wikipedia as previews.', 'ifo' ) );
}
