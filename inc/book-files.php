<?php
/**
 * Book files: imports chapter text from files into Books.
 *
 * Layout (the uploads copy wins over the theme copy, so text survives theme updates):
 *
 *   wp-content/uploads/ifo-books/<book-slug>/book.json
 *   wp-content/uploads/ifo-books/<book-slug>/<NN>-<chapter-slug>.json
 *   wp-content/themes/ifo/content/books/<book-slug>/…   (same layout, shipped with the theme)
 *
 * book.json lists the book's parts and chapters in order. A chapter is created
 * only when its file exists; until then the contents list links to its page in
 * the book's PDF. Each import records a hash of the file: unchanged files are
 * skipped, and a chapter edited on the site is not overwritten unless asked.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Bump when the converters change, so existing chapters are re-rendered. */
const IFO_BOOK_CONVERTER = '4';

/**
 * Folders searched for book files, most important first.
 *
 * @return string[]
 */
function ifo_book_file_roots() {
	$uploads = wp_upload_dir( null, false );
	$roots   = array();
	if ( empty( $uploads['error'] ) ) {
		$roots[] = trailingslashit( $uploads['basedir'] ) . 'ifo-books';
	}
	$roots[] = IFO_DIR . '/content/books';
	/**
	 * Filter the folders searched for book files.
	 *
	 * @param string[] $roots Absolute paths, most important first.
	 */
	return apply_filters( 'ifo_book_file_roots', $roots );
}

/**
 * Manifests for every book with a book.json, keyed by book slug.
 *
 * @return array<string,array{dir:string,manifest:array}>
 */
function ifo_book_manifests() {
	$found = array();
	foreach ( array_reverse( ifo_book_file_roots() ) as $root ) {
		if ( ! is_dir( $root ) ) {
			continue;
		}
		foreach ( (array) glob( trailingslashit( $root ) . '*/book.json' ) as $file ) {
			if ( ! is_file( $file ) || ! is_readable( $file ) ) {
				continue;
			}
			$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! is_array( $data ) || empty( $data['chapters'] ) || ! is_array( $data['chapters'] ) ) {
				continue;
			}
			$slug = sanitize_title( isset( $data['book'] ) ? $data['book'] : basename( dirname( $file ) ) );
			// A later (more important) root replaces the manifest but keeps
			// looking for chapter files in every root.
			$found[ $slug ] = array(
				'dir'      => dirname( $file ),
				'manifest' => $data,
			);
		}
	}
	return $found;
}

/**
 * Resolve a JSON chapter, respecting upload precedence. Legacy upload
 * overrides must be migrated before the bundled chapter may replace them.
 *
 * @param string $book Book slug.
 * @param string $base Chapter filename or stem.
 * @return array
 */
function ifo_book_chapter_source( $book, $base ) {
	$base = basename( (string) $base );
	$base = (string) preg_replace( '/\.(json|md|markdown|txt|html?)$/i', '', $base );
	$empty = array( 'file' => '', 'legacy' => false );
	if ( '' === $base ) {
		return $empty;
	}
	foreach ( ifo_book_file_roots() as $root ) {
		$stem = trailingslashit( $root ) . $book . '/' . $base;
		$path = $stem . '.json';
		if ( is_file( $path ) && is_readable( $path ) ) {
			return array( 'file' => $path, 'legacy' => false );
		}
		// Never read or publish a non-JSON file. Protect older custom uploads
		// from accidentally being replaced by a lower-priority bundled file.
		if ( wp_normalize_path( $root ) !== wp_normalize_path( IFO_DIR . '/content/books' ) ) {
			foreach ( array( '.md', '.markdown', '.txt', '.html', '.htm' ) as $ext ) {
				if ( is_file( $stem . $ext ) ) {
					return array( 'file' => '', 'legacy' => true );
				}
			}
		}
	}
	return $empty;
}

/**
 * Locate the canonical JSON chapter file.
 *
 * @param string $book Book slug.
 * @param string $base Chapter filename or stem.
 * @return string
 */
function ifo_book_chapter_file( $book, $base ) {
	return ifo_book_chapter_source( $book, $base )['file'];
}

/**
 * Decode and validate a UTF-8 JSON content record.
 *
 * @param string $raw JSON bytes.
 * @return array|null
 */
function ifo_bf_decode_json( $raw ) {
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) || ! isset( $data['format'], $data['content'] ) ||
		! in_array( $data['format'], array( 'markdown', 'text', 'html' ), true ) ||
		! is_string( $data['content'] ) || '' === trim( $data['content'] ) ) {
		return null;
	}
	return array( 'format' => $data['format'], 'content' => $data['content'] );
}

/**
 * Load the canonical chapter and its optional English translation.
 *
 * @param string $path JSON chapter path.
 * @return array|WP_Error
 */
function ifo_bf_read_source( $path ) {
	$raw = is_readable( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
	$data = is_string( $raw ) ? ifo_bf_decode_json( $raw ) : null;
	if ( null === $data ) {
		return new WP_Error( 'ifo_invalid_chapter_json', __( 'Chapter JSON is invalid, empty or unreadable.', 'ifo' ) );
	}
	$translation = null;
	$stem = substr( $path, 0, -5 );
	$tr = $stem . '.en.json';
	if ( is_file( $tr ) ) {
		$raw = is_readable( $tr ) ? file_get_contents( $tr ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$translation = is_string( $raw ) ? ifo_bf_decode_json( $raw ) : null;
		if ( null === $translation ) {
			return new WP_Error( 'ifo_invalid_translation_json', __( 'English translation JSON is invalid, empty or unreadable.', 'ifo' ) );
		}
	} elseif ( 0 !== strpos( wp_normalize_path( $path ), trailingslashit( wp_normalize_path( IFO_DIR . '/content/books' ) ) ) ) {
		foreach ( array( '.md', '.markdown', '.txt', '.html', '.htm' ) as $ext ) {
			if ( is_file( $stem . '.en' . $ext ) ) {
				return new WP_Error( 'ifo_legacy_translation', __( 'Convert the existing English translation override to JSON first.', 'ifo' ) );
			}
		}
	}
	return array( 'chapter' => $data, 'translation' => $translation );
}

/**
 * Hash decoded source records, not JSON whitespace or filenames.
 *
 * @param array $source Valid chapter and translation records.
 * @return string
 */
function ifo_bf_source_hash( $source ) {
	return hash( 'sha256', IFO_BOOK_CONVERTER . '|' . wp_json_encode( $source ) );
}

/**
 * Recognise unchanged imports from before the JSON-only migration.
 *
 * @param int   $id Existing chapter.
 * @param array $source Valid chapter and translation records.
 * @return bool
 */
function ifo_bf_source_matches( $id, $source ) {
	$stored = (string) get_post_meta( $id, '_ifo_source_hash', true );
	if ( hash_equals( $stored, ifo_bf_source_hash( $source ) ) ) {
		return true;
	}
	$old = strtolower( pathinfo( (string) get_post_meta( $id, '_ifo_source_file', true ), PATHINFO_EXTENSION ) );
	$format = in_array( $old, array( 'md', 'markdown' ), true ) ? 'markdown' : ( 'txt' === $old ? 'text' : ( in_array( $old, array( 'html', 'htm' ), true ) ? 'html' : '' ) );
	if ( $format !== $source['chapter']['format'] || ( $source['translation'] && 'markdown' !== $source['translation']['format'] ) ) {
		return false;
	}
	$translation = $source['translation'] ? trim( $source['translation']['content'] ) : '';
	return hash_equals( $stored, sha1( IFO_BOOK_CONVERTER . '|' . $source['chapter']['content'] . $translation ) );
}

/**
 * Store canonical source identity without changing the post or its dates.
 *
 * @param int    $id Chapter post ID.
 * @param string $path JSON source.
 * @param array  $source Valid decoded records.
 */
function ifo_bf_store_source( $id, $path, $source ) {
	$hash = ifo_bf_source_hash( $source );
	if ( get_post_meta( $id, '_ifo_source_hash', true ) !== $hash ) {
		update_post_meta( $id, '_ifo_source_hash', $hash );
	}
	$file = str_replace( WP_CONTENT_DIR, 'wp-content', $path );
	if ( get_post_meta( $id, '_ifo_source_file', true ) !== $file ) {
		update_post_meta( $id, '_ifo_source_file', $file );
	}
}

/**
 * The manifest's chapters with their resolved files, in order.
 *
 * Each entry: slug, title, label, part, pdf_page, file, order.
 *
 * @param string $book     Book slug.
 * @param array  $manifest Manifest.
 * @return array[]
 */
function ifo_book_manifest_chapters( $book, $manifest ) {
	$out   = array();
	$part  = '';
	$order = 0;
	foreach ( (array) $manifest['chapters'] as $entry ) {
		if ( ! is_array( $entry ) ) {
			continue;
		}
		if ( isset( $entry['part'] ) && ! isset( $entry['slug'] ) ) {
			$part = (string) $entry['part'];
			continue;
		}
		if ( empty( $entry['slug'] ) || empty( $entry['title'] ) ) {
			continue;
		}
		++$order;
		$slug  = sanitize_title( $entry['slug'] );
		$source = ifo_book_chapter_source( $book, isset( $entry['file'] ) ? $entry['file'] : sprintf( '%02d-%s', $order, $slug ) );
		$out[] = array(
			'slug'     => $slug,
			'title'    => (string) $entry['title'],
			'label'    => isset( $entry['label'] ) ? (string) $entry['label'] : '',
			'part'     => $part,
			'pdf_page' => isset( $entry['pdf_page'] ) ? (int) $entry['pdf_page'] : 0,
			'file'     => $source['file'],
			'legacy'   => $source['legacy'],
			'order'    => $order,
		);
	}
	return $out;
}

/* --------------------------------------------------------------------------
 * Converters: file text → block markup
 * ----------------------------------------------------------------------- */

/**
 * Paragraph block.
 *
 * @param string $html Inner HTML.
 * @return string
 */
function ifo_bf_p( $html ) {
	return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->";
}

/**
 * Heading block.
 *
 * @param int    $level 2–6.
 * @param string $html  Inner HTML.
 * @return string
 */
function ifo_bf_h( $level, $html ) {
	$level = max( 2, min( 6, (int) $level ) );
	$attrs = 2 === $level ? '' : ' {"level":' . $level . '}';
	return '<!-- wp:heading' . $attrs . " -->\n<h" . $level . ' class="wp-block-heading">' . $html . '</h' . $level . ">\n<!-- /wp:heading -->";
}

/**
 * Inline Markdown: escape, then *em*, **strong**, `code`, [text](url).
 *
 * @param string $text     Source.
 * @param bool   $markdown Apply Markdown emphasis and links.
 * @return string
 */
function ifo_bf_inline( $text, $markdown ) {
	$html = esc_html( $text );
	if ( $markdown ) {
		$html = preg_replace( '/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html );
		$html = preg_replace( '/(?<![\*\w])\*(?!\s)(.+?)(?<!\s)\*(?!\*)/s', '<em>$1</em>', $html );
		$html = preg_replace( '/(?<![\w])_(?!\s)(.+?)(?<!\s)_(?![\w])/s', '<em>$1</em>', $html );
		$html = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $html );
		$html = preg_replace_callback(
			'/\[([^\]]+)\]\(([^)\s]+)\)/',
			static function ( $m ) {
				return '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '">' . $m[1] . '</a>';
			},
			$html
		);
	}
	return $html;
}

/**
 * Convert Markdown or plain text to blocks.
 *
 * Shared rules: blank lines separate paragraphs (single line breaks inside a
 * paragraph are joined with a space, except after a line that ends in two
 * spaces, where the break is kept); "#" or "##" starts a section heading (h2),
 * "###" a subsection (h3), "####" a minor heading (h4), and "#####"
 * and "######" the further levels (h5, h6) of a deeply divided chapter; lines
 * starting "> " are quotations; footnote markers are [^n] with notes written
 * as "[^n]: text" on their own line. Markdown also handles emphasis, links and
 * lists; a numbered list keeps the number of its first item, so an item set
 * apart as its own paragraph ("2. …") is numbered as printed. Nothing else in
 * the text is changed.
 *
 * @param string $text     Source.
 * @param bool   $markdown Markdown (true) or plain text (false).
 * @param string $key      Unique key for footnote anchors.
 * @return string
 */
function ifo_bf_convert_text( $text, $markdown, $key ) {
	$text  = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
	$text  = preg_replace( '/^\xEF\xBB\xBF/', '', $text );
	$notes = array();

	// Pull out footnote definitions (they may span following indented lines).
	$text = preg_replace_callback(
		'/^\[\^([^\]\s]+)\]:[ \t]*(.*(?:\n(?: {2,}|\t).*)*)/m',
		static function ( $m ) use ( &$notes ) {
			$notes[ $m[1] ] = trim( preg_replace( '/\s*\n\s*/', ' ', $m[2] ) );
			return '';
		},
		$text
	);

	$blocks = array();
	foreach ( preg_split( '/\n[ \t]*\n+/', trim( $text ) ) as $chunk ) {
		$chunk = trim( $chunk, "\n" );
		if ( '' === trim( $chunk ) ) {
			continue;
		}
		$lines = explode( "\n", $chunk );

		if ( 1 === count( $lines ) && preg_match( '/^(#{1,6})\s+(.+?)\s*#*$/', $lines[0], $m ) ) {
			// The chapter title is the page's h1, so "#" and "##" both give h2.
			$blocks[] = ifo_bf_h( max( 2, strlen( $m[1] ) ), ifo_bf_inline( $m[2], $markdown ) );
			continue;
		}
		if ( preg_match( '/^>\s?/', $lines[0] ) ) {
			$inner = array();
			foreach ( preg_split( '/\n>\s*\n/', implode( "\n", $lines ) ) as $para ) {
				$para    = preg_replace( '/^>\s?/m', '', $para );
				$inner[] = ifo_bf_p( ifo_bf_inline( preg_replace( '/\s*\n\s*/', ' ', trim( $para ) ), $markdown ) );
			}
			$blocks[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">" . implode( "\n", $inner ) . "</blockquote>\n<!-- /wp:quote -->";
			continue;
		}
		if ( $markdown && preg_match( '/^\s*(?:[-*+]|\d+[.)])\s+/', $lines[0] ) ) {
			$ordered = (bool) preg_match( '/^\s*(\d+)[.)]\s+/', $lines[0], $num );
			$start   = $ordered ? (int) $num[1] : 1;
			$items   = array();
			foreach ( $lines as $line ) {
				if ( preg_match( '/^\s*(?:[-*+]|\d+[.)])\s+(.*)$/', $line, $m ) ) {
					$items[] = $m[1];
				} elseif ( $items ) {
					$items[ count( $items ) - 1 ] .= ' ' . trim( $line );
				}
			}
			$li = '';
			foreach ( $items as $item ) {
				$li .= "<!-- wp:list-item -->\n<li>" . ifo_bf_inline( $item, true ) . "</li>\n<!-- /wp:list-item -->\n";
			}
			// A list item set apart as its own paragraph keeps its printed number.
			$attrs    = $ordered ? ( 1 === $start ? ' {"ordered":true}' : ' {"ordered":true,"start":' . $start . '}' ) : '';
			$blocks[] = '<!-- wp:list' . $attrs . " -->\n<" . ( $ordered ? 'ol' . ( 1 === $start ? '' : ' start="' . $start . '"' ) : 'ul' ) . " class=\"wp-block-list\">\n" . $li . '</' . ( $ordered ? 'ol' : 'ul' ) . ">\n<!-- /wp:list -->";
			continue;
		}
		// A line ending in two spaces keeps its break (bibliographies, formula legends).
		$parts = array();
		foreach ( preg_split( '/ {2,}\n/', trim( $chunk ) ) as $part ) {
			$parts[] = ifo_bf_inline( preg_replace( '/\s*\n\s*/', ' ', trim( $part ) ), $markdown );
		}
		$blocks[] = ifo_bf_p( implode( '<br>', $parts ) );
	}

	return ifo_bf_footnotes( implode( "\n\n", $blocks ), $notes, $key );
}

/**
 * Turn [^n] markers into linked superscripts and append the notes.
 *
 * Notes are numbered in the order they are defined, as in the printed book,
 * and every note is listed: one the text never refers to (some printed notes
 * have no marker) is kept, without a link back.
 *
 * @param string $html  Blocks.
 * @param array  $notes Note text keyed by marker, in definition order.
 * @param string $key   Anchor prefix.
 * @return string
 */
function ifo_bf_footnotes( $html, $notes, $key ) {
	if ( ! $notes ) {
		return $html;
	}
	$num = array();
	foreach ( array_keys( $notes ) as $i => $marker ) {
		$num[ (string) $marker ] = $i + 1;
	}
	$seen = array();
	$html = preg_replace_callback(
		'/\[\^([^\]\s]+)\]/',
		static function ( $m ) use ( &$seen, $num, $key ) {
			if ( ! isset( $num[ $m[1] ] ) ) {
				return $m[0];
			}
			$n  = $num[ $m[1] ];
			$id = isset( $seen[ $m[1] ] ) ? '' : ' id="fnref-' . esc_attr( $key . '-' . $n ) . '"';
			$seen[ $m[1] ] = true;
			return '<sup class="ifo-fnref"><a href="#fn-' . esc_attr( $key . '-' . $n ) . '"' . $id . '>' . $n . '</a></sup>';
		},
		$html
	);
	$items = '';
	foreach ( $notes as $marker => $text ) {
		$n     = $num[ (string) $marker ];
		$back  = isset( $seen[ (string) $marker ] ) ? ' <a href="#fnref-' . esc_attr( $key . '-' . $n ) . '" aria-label="' . esc_attr__( 'Back to the text', 'ifo' ) . '">↩</a>' : '';
		$items .= "<!-- wp:list-item -->\n<li id=\"fn-" . esc_attr( $key . '-' . $n ) . '">' . ifo_bf_inline( $text, true ) . $back . "</li>\n<!-- /wp:list-item -->\n";
	}
	return $html . "\n\n" . '<!-- wp:heading {"className":"ifo-footnotes-title"} -->' . "\n" . '<h2 class="wp-block-heading ifo-footnotes-title">' . esc_html__( 'Notes', 'ifo' ) . "</h2>\n<!-- /wp:heading -->\n\n"
		. '<!-- wp:list {"ordered":true,"className":"ifo-footnotes"} -->' . "\n<ol class=\"wp-block-list ifo-footnotes\">\n" . $items . "</ol>\n<!-- /wp:list -->";
}

/**
 * Convert a validated JSON record to the same WordPress markup as before.
 *
 * @param array  $data Valid decoded chapter or translation.
 * @param string $key Footnote anchor prefix.
 * @return string
 */
function ifo_bf_convert_record( $data, $key ) {
	if ( 'html' === $data['format'] ) {
		return trim( preg_replace( '/^\xEF\xBB\xBF/', '', $data['content'] ) );
	}
	return ifo_bf_convert_text( $data['content'], 'markdown' === $data['format'], $key );
}

/**
 * Convert JSON chapter text to post content.
 *
 * @param string      $path JSON file.
 * @param string      $key Footnote anchor prefix.
 * @param string|null $raw Already-read JSON, if supplied.
 * @return string
 */
function ifo_bf_convert_file( $path, $key, $raw = null ) {
	if ( null === $raw ) {
		$raw = is_readable( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	$data = is_string( $raw ) ? ifo_bf_decode_json( $raw ) : null;
	return $data ? ifo_bf_convert_record( $data, $key ) : '';
}

/* --------------------------------------------------------------------------
 * Import
 * ----------------------------------------------------------------------- */

/**
 * Status of every manifest chapter.
 *
 * States: missing (no file yet), new (file, not imported), current,
 * changed (file differs from the import), edited (changed on the site since).
 *
 * @return array<string,array{book_id:int,title:string,chapters:array}>
 */
function ifo_book_files_status() {
	$out = array();
	foreach ( ifo_book_manifests() as $book => $info ) {
		$book_id  = ifo_seed_find( 'ifo_book', $book, 0 );
		$chapters = array();
		foreach ( ifo_book_manifest_chapters( $book, $info['manifest'] ) as $ch ) {
			$id    = $book_id ? ifo_seed_find( 'ifo_book', $ch['slug'], $book_id ) : 0;
			$state = 'missing';
			if ( $ch['legacy'] ) {
				$state = 'legacy';
			} elseif ( $ch['file'] ) {
				$source = ifo_bf_read_source( $ch['file'] );
				if ( is_wp_error( $source ) ) {
					$state = 'invalid';
				} elseif ( ! $id ) {
					$state = 'new';
				} elseif ( ifo_bf_edited( $id, $book, $ch['slug'] ) ) {
					$state = 'edited';
				} else {
					$state = ifo_bf_source_matches( $id, $source ) ? 'current' : 'changed';
				}
			} elseif ( $id ) {
				$state = 'site-only';
			}
			$chapters[] = $ch + array(
				'id'    => $id,
				'state' => $state,
			);
		}
		$out[ $book ] = array(
			'book_id'  => $book_id,
			'title'    => isset( $info['manifest']['title'] ) ? (string) $info['manifest']['title'] : $book,
			'chapters' => $chapters,
		);
	}
	return $out;
}

/**
 * Whether a chapter was edited on the site since the theme last wrote it,
 * from a book file or from the content seed.
 *
 * Chapters the seed created before 1.10.0 carry no stamp. They count as
 * unedited while their modified date is still the one the seed gave them.
 *
 * @param int    $id   Chapter post ID.
 * @param string $book Book slug.
 * @param string $slug Chapter slug.
 * @return bool
 */
function ifo_bf_edited( $id, $book, $slug ) {
	// A locked or manually assigned modified date does not detect content edits.
	$content_hash = (string) get_post_meta( $id, '_ifo_imported_content_hash', true );
	if ( '' !== $content_hash ) {
		return ! hash_equals( $content_hash, hash( 'sha256', (string) get_post_field( 'post_content', $id, 'raw' ) ) );
	}
	if ( 'yes' === get_post_meta( $id, '_ifo_lm_lock', true ) ) {
		return true;
	}
	$modified = (string) get_post_field( 'post_modified_gmt', $id );
	$stamp    = (string) get_post_meta( $id, '_ifo_imported_modified', true );
	if ( '' !== $stamp ) {
		return $stamp !== $modified;
	}
	$seed = get_post_meta( $id, '_ifo_seed', true ) ? ifo_seed_data() : null;
	if ( ! is_array( $seed ) ) {
		return true;
	}
	foreach ( (array) $seed['books'] as $b ) {
		if ( ! isset( $b['slug'] ) || $b['slug'] !== $book ) {
			continue;
		}
		foreach ( isset( $b['chapters'] ) ? (array) $b['chapters'] : array() as $c ) {
			if ( isset( $c['slug'], $c['modified'] ) && $c['slug'] === $slug ) {
				return get_gmt_from_date( $c['modified'] ) !== $modified;
			}
		}
	}
	return true;
}

/**
 * Import chapter files for every book that exists on the site.
 *
 * @param array $args {
 *     Options.
 *
 *     @type bool          $force Replace chapters edited on the site.
 *     @type string[]|null $books Only these book slugs (all when null).
 * }
 * @return array{created:int,updated:int,unchanged:int,kept:int,waiting:int,errors:string[]}
 */
function ifo_book_files_import( $args = array() ) {
	$args   = wp_parse_args( $args, array( 'force' => false, 'books' => null ) );
	$only   = is_array( $args['books'] ) ? array_map( 'sanitize_title', $args['books'] ) : null;
	$report = array(
		'created'   => 0,
		'updated'   => 0,
		'unchanged' => 0,
		'kept'      => 0,
		'waiting'   => 0,
		'errors'    => array(),
		'time'      => current_time( 'mysql' ),
		'revision'  => ifo_book_files_signature(),
		'scope'     => null === $only ? 'all' : 'partial',
	);

	kses_remove_filters();
	remove_action( 'publish_post', '_publish_post_hook', 5 );
	$author = ifo_seed_author();

	foreach ( ifo_book_manifests() as $book => $info ) {
		if ( null !== $only && ! in_array( $book, $only, true ) ) {
			continue;
		}
		$book_id = ifo_seed_find( 'ifo_book', $book, 0 );
		if ( ! $book_id ) {
			/* translators: %s: book slug */
			$report['errors'][] = sprintf( __( 'Book “%s” has files but no book page yet; import the seed content first.', 'ifo' ), $book );
			continue;
		}
		foreach ( ifo_book_manifest_chapters( $book, $info['manifest'] ) as $ch ) {
			if ( $ch['legacy'] ) {
				++$report['waiting'];
				$report['errors'][] = $ch['title'] . ': ' . __( 'Convert the legacy upload override to JSON before importing.', 'ifo' );
				continue;
			}
			if ( ! $ch['file'] ) {
				++$report['waiting'];
				continue;
			}
			$source_data = ifo_bf_read_source( $ch['file'] );
			if ( is_wp_error( $source_data ) ) {
				$report['errors'][] = $ch['title'] . ': ' . $source_data->get_error_message();
				continue;
			}
			$id = ifo_seed_find( 'ifo_book', $ch['slug'], $book_id );

			if ( $id && ! $args['force'] && ifo_bf_source_matches( $id, $source_data ) ) {
				ifo_bf_store_source( $id, $ch['file'], $source_data );
				if ( ifo_bf_edited( $id, $book, $ch['slug'] ) ) {
					++$report['kept'];
				} else {
					++$report['unchanged'];
				}
				continue;
			}
			if ( $id && ! $args['force'] && ifo_bf_edited( $id, $book, $ch['slug'] ) ) {
				++$report['kept'];
				continue;
			}

			$content = ifo_bf_convert_record( $source_data['chapter'], $ch['slug'] );
			// The shipped archive is trusted theme code; files in uploads
			// must not bypass WordPress's post HTML sanitization.
			$trusted = realpath( IFO_DIR . '/content/books' );
			$source  = realpath( $ch['file'] );
			if ( false === $trusted || false === $source || 0 !== strpos( $source, $trusted . DIRECTORY_SEPARATOR ) ) {
				$content = wp_kses_post( $content );
			}
			if ( '' === trim( $content ) ) {
				$report['errors'][] = $ch['title'] . ': ' . __( 'No chapter content could be converted.', 'ifo' );
				continue;
			}
			$post = array(
				'post_type'      => 'ifo_book',
				'post_status'    => $id ? get_post_status( $id ) : ( 'publish' === get_post_status( $book_id ) ? 'publish' : 'draft' ),
				'post_parent'    => $book_id,
				'post_name'      => $ch['slug'],
				'post_title'     => $ch['title'],
				'post_content'   => $content,
				'menu_order'     => $ch['order'],
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			);
			if ( $id ) {
				$post['ID'] = $id;
			} else {
				$post['post_author'] = $author;
			}
			$saved = wp_insert_post( wp_slash( $post ), true );
			if ( is_wp_error( $saved ) || ! $saved ) {
				$report['errors'][] = $ch['title'] . ': ' . ( is_wp_error( $saved ) ? $saved->get_error_message() : __( 'The chapter could not be saved.', 'ifo' ) );
				continue;
			}
			update_post_meta( $saved, 'ifo_chapter_label', $ch['label'] );
			update_post_meta( $saved, 'ifo_part', $ch['part'] );
			update_post_meta( $saved, 'ifo_pdf_page', $ch['pdf_page'] );
			ifo_bf_store_source( $saved, $ch['file'], $source_data );
			if ( $source_data['translation'] ) {
				$tr_html = ifo_bf_convert_record( $source_data['translation'], $ch['slug'] . '-en' );
				update_post_meta( $saved, '_ifo_translation_en', wp_slash( null === $source || false === $trusted || 0 !== strpos( (string) $source, $trusted . DIRECTORY_SEPARATOR ) ? wp_kses_post( $tr_html ) : $tr_html ) );
				$n_src = substr_count( $content, '<!-- wp:paragraph' ) + substr_count( $content, '<!-- wp:heading' );
				$n_tr  = substr_count( $tr_html, '<!-- wp:paragraph' ) + substr_count( $tr_html, '<!-- wp:heading' );
				if ( $n_src !== $n_tr ) {
					/* translators: 1: chapter title, 2: paragraphs in the chapter, 3: paragraphs in the translation */
					$report['errors'][] = sprintf( __( '%1$s: the English translation has %3$d paragraphs and headings, the chapter %2$d; the pop-up translations will not line up until they match.', 'ifo' ), $ch['title'], $n_src, $n_tr );
				}
			} else {
				delete_post_meta( $saved, '_ifo_translation_en' );
			}
			update_post_meta( $saved, '_wpas_done_all', 1 );
			clean_post_cache( $saved );
			update_post_meta( $saved, '_ifo_imported_modified', get_post_field( 'post_modified_gmt', $saved ) );
			update_post_meta( $saved, '_ifo_imported_content_hash', hash( 'sha256', (string) get_post_field( 'post_content', $saved, 'raw' ) ) );

			if ( $id ) {
				++$report['updated'];
			} else {
				++$report['created'];
			}
		}

		// Do not delete or trash existing chapters when files or manifests change.
	}

	add_action( 'publish_post', '_publish_post_hook', 5, 1 );
	kses_init_filters();
	if ( null === $only ) {
		update_option( 'ifo_book_files_report', $report, false );
	}
	return $report;
}

// Manual import from IFO Options → Content.
add_action(
	'admin_post_ifo_book_files_import',
	static function () {
		if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_others_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to import content.', 'ifo' ), 403 );
		}
		check_admin_referer( 'ifo_book_files_import' );
		ifo_book_files_import( array( 'force' => ! empty( $_POST['ifo_book_files_force'] ) ) );
		wp_safe_redirect( admin_url( 'themes.php?page=ifo-options#content' ) );
		exit;
	}
);

/* --------------------------------------------------------------------------
 * Automatic import
 * ----------------------------------------------------------------------- */

/**
 * Fingerprint of every book file (name, size, time) and the converter
 * version: it changes when a file is added, changed or removed.
 *
 * @return string
 */
function ifo_book_files_signature() {
	$parts = array( IFO_CONTENT_SCHEMA_VERSION, IFO_BOOK_CONVERTER );
	foreach ( ifo_book_file_roots() as $root ) {
		foreach ( (array) glob( trailingslashit( $root ) . '*/*' ) as $file ) {
			if ( is_file( $file ) && preg_match( '/\.json$/i', $file ) ) {
				$parts[] = $file . '|' . filesize( $file ) . '|' . filemtime( $file );
			}
		}
	}
	return md5( implode( "\n", $parts ) );
}

// "Run update" button: creates missing book pages and imports the book files,
// in the background with the progress indicator (see inc/book-update.php).
add_action(
	'admin_post_ifo_run_update',
	static function () {
		if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_others_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to import content.', 'ifo' ), 403 );
		}
		check_admin_referer( 'ifo_run_update' );
		ifo_book_update_start( 'manual' );
		wp_safe_redirect( admin_url( 'themes.php?page=ifo-options#content' ) );
		exit;
	}
);

/* --------------------------------------------------------------------------
 * Front end: contents from the manifest, PDF page links, meta description
 * ----------------------------------------------------------------------- */

/**
 * Contents entries for a book from its manifest, or null when it has none.
 *
 * @param WP_Post $book Book.
 * @return array[]|null
 */
function ifo_book_manifest_toc( $book ) {
	$manifests = ifo_book_manifests();
	if ( ! isset( $manifests[ $book->post_name ] ) ) {
		return null;
	}
	$pdf     = trim( (string) get_post_meta( $book->ID, 'ifo_book_pdf', true ) );
	$lang    = function_exists( 'ifo_book_lang' ) ? ifo_book_lang( $book->ID ) : '';
	$entries = array();
	foreach ( ifo_book_manifest_chapters( $book->post_name, $manifests[ $book->post_name ]['manifest'] ) as $ch ) {
		$id        = ifo_seed_find( 'ifo_book', $ch['slug'], $book->ID );
		$published = $id && 'publish' === get_post_status( $id );
		$entries[] = array(
			'part'  => $ch['part'],
			'label' => $ch['label'],
			'title' => $published ? get_the_title( $id ) : $ch['title'],
			'url'   => $published ? get_permalink( $id ) : ( $pdf && $ch['pdf_page'] ? ifo_link( $pdf ) . '#page=' . $ch['pdf_page'] : '' ),
			'pdf'   => ! $published && $pdf && $ch['pdf_page'] ? $ch['pdf_page'] : 0,
			'lang'  => $published ? '' : $lang,
		);
	}
	return $entries;
}

/**
 * Short plain-text summary of a post: its excerpt, else its opening
 * paragraphs without headings, footnote markers or notes.
 *
 * @param WP_Post|int $post Post.
 * @param int         $max  Longest length, in characters.
 * @return string
 */
function ifo_text_summary( $post, $max = 158 ) {
	$post = get_post( $post );
	if ( ! $post || post_password_required( $post ) ) {
		return '';
	}
	$text = (string) $post->post_excerpt;
	if ( '' === trim( $text ) ) {
		$body = preg_replace( '~<sup class="ifo-fnref">.*?</sup>~s', '', (string) $post->post_content );
		$body = preg_split( '~<h2[^>]*ifo-footnotes-title~', strip_shortcodes( $body ) )[0];
		preg_match_all( '~<p[^>]*>(.*?)</p>~s', $body, $paras );
		$text = wp_strip_all_tags( implode( ' ', array_slice( $paras[1], 0, 3 ) ) );
	}
	$text = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) );
	if ( mb_strlen( $text ) > $max ) {
		$text = rtrim( mb_substr( $text, 0, $max - 3 ), ' ,.;:' ) . '…';
	}
	return $text;
}

// Meta description for books and chapters when no SEO plugin provides one.
add_action(
	'wp_head',
	static function () {
		if ( ! is_singular( 'ifo_book' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
			return;
		}
		$text = ifo_text_summary( get_queried_object() );
		if ( '' === $text ) {
			return;
		}
		echo '<meta name="description" content="' . esc_attr( $text ) . '" />' . "\n";
	},
	1
);
