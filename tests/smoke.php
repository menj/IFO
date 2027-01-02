<?php
/**
 * Regression checks executed by WP-CLI against a disposable WordPress site.
 * Never run against production.
 *
 * @package IFO
 */
defined( 'WP_CLI' ) && WP_CLI || exit;

function ifo_test( $condition, $message ) {
	if ( ! $condition ) {
		WP_CLI::error( $message );
	}
	WP_CLI::log( 'PASS: ' . $message );
}

ifo_test( function_exists( 'ifo_plugin_still_active' ), 'Feature helper loads before citations' );
ifo_test( 3 === (int) ifo_opt( 'ty_dc_lines' ), 'Default typography settings are available' );
ifo_test( shortcode_exists( 'cite' ), 'Native citation shortcode is registered' );
$original = get_option( 'ifo_options' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'ty_dc_lines' => 4 ) ) );
ifo_test( 4 === (int) ifo_opt( 'ty_dc_lines' ), 'Options cache refreshes on update' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'ty_dc_lines' => 0, 'fn_tooltips' => 0 ) ) );
$notes = ifo_footnotes_process( '<p title="((attribute))">Text ((Note <em>one</em>)) ((ref:1))</p><pre>((code))</pre>', 123 );
ifo_test( false !== strpos( $notes, 'title="((attribute))"' ), 'Footnotes do not modify attributes' );
ifo_test( false !== strpos( $notes, '<pre>((code))</pre>' ), 'Footnotes leave code untouched' );
ifo_test( false !== strpos( $notes, 'fnref-123-1-2' ), 'Repeated footnotes link to the original note' );
ifo_test( false === strpos( $notes, 'data-note=' ), 'Disabled tooltips are not rendered' );
$malformed = ifo_footnotes_process( '<p>((note)) <!--ifo-keep-999--></p>', 124 );
ifo_test( false !== strpos( $malformed, '<!--ifo-keep-999-->' ), 'Unknown placeholders are not dereferenced' );
ifo_test( 1 === substr_count( ifo_bx_html( '<p>See Jhn 1 for this.</p>' ), 'ifo-bible-ref' ), 'A chapter alone is linked on a page with no verse reference' );
$token = ifo_contact_token( time() - 5 );
ifo_test( ifo_contact_token_age( $token ) >= 5, 'Valid signed contact token' );
ifo_test( -1 === ifo_contact_token_age( $token . 'x' ), 'Tampered contact token rejected' );
$root = wp_insert_post( array( 'post_type' => 'ifo_book', 'post_status' => 'publish', 'post_title' => 'Test Book', 'post_name' => 'ci-book' ), true );
ifo_test( ! is_wp_error( $root ) && $root > 0, 'Book type is available' );
$chapter = wp_insert_post( array( 'post_type' => 'ifo_book', 'post_status' => 'draft', 'post_parent' => $root, 'post_title' => 'Test Chapter', 'post_name' => 'test-chapter', 'post_content' => 'Original text' ), true );
ifo_test( ! is_wp_error( $chapter ) && $chapter > 0, 'Chapter can be created' );
update_post_meta( $chapter, '_ifo_imported_content_hash', hash( 'sha256', 'Original text' ) );
ifo_test( ! ifo_bf_edited( $chapter, 'ci-book', 'test-chapter' ), 'Unchanged imported text is recognized' );
wp_update_post( array( 'ID' => $chapter, 'post_content' => 'Manually edited text' ) );
ifo_test( ifo_bf_edited( $chapter, 'ci-book', 'test-chapter' ), 'Content hash detects manual edits' );
update_post_meta( $chapter, '_ifo_unlisted', 1 );
ifo_test( $chapter === ifo_seed_find( 'ifo_book', 'test-chapter', $root ), 'Internal imports can find unlisted chapters' );
wp_delete_post( $chapter, true );
wp_delete_post( $root, true );
// Books on display: the switches of the Books tab.
$shown_book    = wp_insert_post( array( 'post_type' => 'ifo_book', 'post_status' => 'publish', 'post_title' => 'Shown CI Book', 'post_name' => 'shown-ci-book' ) );
$shown_chapter = wp_insert_post( array( 'post_type' => 'ifo_book', 'post_status' => 'publish', 'post_parent' => $shown_book, 'post_title' => 'Shown CI Chapter', 'post_name' => 'shown-ci-chapter' ) );
$book_switch   = static function ( $row ) use ( $shown_book ) {
	ifo_sanitize_options( array( 'book_display' => array( $shown_book => $row + array( 'id' => 1 ) ) ) );
};
$chapter_query = array( 'post_type' => 'ifo_book', 'fields' => 'ids', 'post__in' => array( $shown_book, $shown_chapter ) );
ifo_test( str_contains( ifo_render_features(), 'Shown CI Book' ) && str_contains( ifo_render_book_shelf(), 'Shown CI Book' ), 'A book is on display by default' );
$book_switch( array( 'site' => 1 ) );
ifo_test( ! str_contains( ifo_render_features(), 'Shown CI Book' ) && str_contains( ifo_render_book_shelf(), 'Shown CI Book' ), 'The front page switch affects the front page only' );
$book_switch( array( 'front' => 1 ) );
ifo_test( ! str_contains( ifo_render_features(), 'Shown CI Book' ) && ! str_contains( ifo_render_book_shelf(), 'Shown CI Book' ), 'A book off the site leaves the front page and the shelf' );
ifo_test( array() === get_posts( $chapter_query ), 'A book off the site takes its chapters out of lists and search' );
ifo_test( array( $shown_chapter ) === wp_list_pluck( ifo_book_chapters( $shown_book ), 'ID' ), 'A book off the site keeps its contents at its own address' );
ob_start();
ifo_render_book_display();
ifo_test( str_contains( ob_get_clean(), 'Shown CI Book' ), 'The Books tab still lists a hidden book' );
$book_switch( array( 'site' => 1, 'front' => 1 ) );
ifo_test( str_contains( ifo_render_features(), 'Shown CI Book' ) && 2 === count( get_posts( $chapter_query ) ), 'Switching a book on restores it' );
ifo_test( ! isset( ifo_sanitize_options( array() )['book_display'] ), 'Book switches are not stored in the theme options' );
wp_delete_post( $shown_chapter, true );
wp_delete_post( $shown_book, true );
ifo_test( function_exists( 'ifo_book_update_start' ) && ! wp_next_scheduled( 'ifo_book_files_auto' ), 'Book update loads, with no hourly import' );
$state = ifo_book_update_public_state();
ifo_test( isset( $state['state'], $state['done'], $state['total'], $state['message'] ), 'Book update reports its progress' );
wp_clear_scheduled_hook( 'ifo_book_update_check' );
delete_transient( 'ifo_book_update_checked' );
$book_update_before = ifo_book_update_state();
$book_due_before = get_option( 'ifo_book_update_due' );
ifo_book_update_schedule_check();
$book_check = wp_next_scheduled( 'ifo_book_update_check' );
ifo_test( false !== $book_check && false !== has_action( 'ifo_book_update_check', 'ifo_book_update_check' ), 'Visitor-triggered book checks are queued for WP-Cron' );
ifo_test( $book_update_before === ifo_book_update_state() && $book_due_before === get_option( 'ifo_book_update_due' ), 'Queuing a book check does not start or change the import on the request' );
ifo_book_update_schedule_check();
ifo_test( $book_check === wp_next_scheduled( 'ifo_book_update_check' ) && 1 === (int) get_transient( 'ifo_book_update_checked' ), 'Repeated visitor requests reuse the throttled check' );
wp_clear_scheduled_hook( 'ifo_book_update_check' );
// Simulate an interrupted worker immediately after its first checkpoint.
$checkpoint = static function ( $old, $new ) {
	if ( 'ci-retry' === $new['current'] ) {
		throw new RuntimeException( 'ci-interrupted' );
	}
};
$pending = $book_update_before;
$pending['queue'] = array( 'ci-retry', 'ci-next' );
$pending['state'] = 'running';
$pending['total'] = 2;
$pending['done'] = 0;
ifo_book_update_save( $pending );
add_action( 'update_option_ifo_book_update', $checkpoint, 10, 2 );
try {
	ifo_book_update_step();
	ifo_test( false, 'Expected a worker interruption' );
} catch ( RuntimeException $e ) {
	ifo_test( 'ci-interrupted' === $e->getMessage() && $pending['queue'] === ifo_book_update_state()['queue'], 'Interrupted book remains first in the queue' );
} finally {
	remove_action( 'update_option_ifo_book_update', $checkpoint, 10 );
	delete_transient( 'ifo_book_update_lock' );
	ifo_book_update_save( $book_update_before );
}
delete_transient( 'ifo_book_update_checked' );
ifo_test( get_theme_file_uri( 'content/books/x/y.pdf' ) === ifo_link( 'theme:content/books/x/y.pdf' ), 'theme: links point into the theme' );
$manifests = ifo_book_manifests();
ifo_test( isset( $manifests['particularism-in-hebrew-scripture'], $manifests['contemporary-sects-in-judaism'] ), 'The Arabic editions have book manifests' );
foreach ( array( 'particularism-in-hebrew-scripture/usul-al-sahyuniyyah-fi-al-din-al-yahudi.pdf', 'contemporary-sects-in-judaism/al-milal-al-muasirah-fi-al-din-al-yahudi.pdf' ) as $f ) {
	ifo_test( file_exists( get_theme_file_path( 'content/books/' . $f ) ), 'Bundled PDF exists: ' . $f );
}
ifo_test( 1 === (int) ifo_opt( 'perf_responsive' ), 'Responsive images enabled by default' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'hero_button_label' => 'Read More', 'hero_button_url' => '/biography/' ) ) );
ifo_test( 'Read al Faruqi’s Biography' === ifo_opt( 'hero_button_label' ), 'Legacy biography label is descriptive' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'hero_button_label' => 'Read More', 'hero_button_url' => '/custom/' ) ) );
ifo_test( 'Read More' === ifo_opt( 'hero_button_label' ), 'Custom CTA destination is respected' );
$paypal = 'https://www.paypal.com/paypalme/menj';
ifo_test( $paypal === ifo_option_defaults()['hero_donate_url'], 'Donate defaults to the owner-specified PayPal link' );
ifo_test( $paypal === ifo_sanitize_donation_url( $paypal ), 'HTTPS donation link is accepted' );
ifo_test( '/support/' === ifo_sanitize_donation_url( '/support/' ), 'Local support page is accepted' );
foreach ( array( '', 'javascript:alert(1)', 'http://example.test/pay', '//example.test/pay', '/\\example.test', array() ) as $invalid ) {
	ifo_test( '' === ifo_sanitize_donation_url( $invalid ), 'Invalid or empty donation destination is rejected' );
}
update_option( 'ifo_options', array_merge( (array) $original, array( 'hero_button_label' => 'Biography', 'hero_button_url' => '/biography/', 'hero_donate_label' => 'Donate', 'hero_donate_url' => $paypal ) ) );
$hero = do_blocks( '<!-- wp:ifo/hero /-->' );
ifo_test( false !== strpos( $hero, 'class="ifo-hero__cta"' ) && false !== strpos( $hero, 'href="' . $paypal . '"' ), 'Hero renders both actions with the correct PayPal destination' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'hero_donate_url' => '' ) ) );
ifo_test( false === strpos( do_blocks( '<!-- wp:ifo/hero /-->' ), 'ifo-button--donate' ), 'Empty donation link hides Donate' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'hero_button_label' => '', 'hero_donate_label' => 'Donate', 'hero_donate_url' => $paypal ) ) );
ifo_test( false !== strpos( do_blocks( '<!-- wp:ifo/hero /-->' ), 'href="' . $paypal . '"' ), 'Donate remains available when the biography action is disabled' );
$portrait = ifo_render_responsive_portrait( array( 'portrait_id' => 0, 'hero_name' => 'Isma’il Raji al Faruqi' ), false );
ifo_test( false !== strpos( $portrait, 'loading="eager"' ), 'Portrait is not lazy loaded' );
ifo_test( false !== strpos( $portrait, 'width="1600"' ), 'Portrait retains intrinsic dimensions' );
ifo_test( false !== strpos( $portrait, 'Portrait of Isma’il Raji al Faruqi' ), 'Portrait alternative text preserved' );
ifo_test( false !== strpos( ifo_render_responsive_logo( true ), 'loading="lazy"' ), 'Footer logo is lazy loaded' );
$works = ifo_render_statement( array( 'statement_text' => 'One *two* <b>', 'statement_cite' => 'A & B', 'statement_url' => '' ) );
ifo_test( '<figure class="ifo-statement"><blockquote><p>One <em>two</em> &lt;b&gt;</p></blockquote><figcaption>A &amp; B</figcaption></figure>' === $works, 'Front-page quotation highlights marked words and escapes the rest' );
ifo_test( '' === ifo_render_statement( array( 'statement_text' => ' ', 'statement_cite' => 'A', 'statement_url' => '' ) ), 'An empty quotation is hidden' );
$quoted = false;
foreach ( ifo_seed_data()['posts'] as $item ) {
	$quoted = $quoted || ( 'essence-of-islamic-civilization' === $item['slug'] && str_contains( wp_strip_all_tags( $item['content'] ), rtrim( str_replace( '*', '', ifo_option_defaults()['statement_text'] ), '.' ) ) );
}
ifo_test( $quoted, 'The front-page quotation is al Faruqi’s own words' );
$shelf = array();
foreach ( range( 1, 8 ) as $n ) {
	$shelf[] = wp_insert_post( array( 'post_type' => 'ifo_book', 'post_status' => 'publish', 'post_title' => 'Shelf ' . $n, 'meta_input' => array( 'ifo_book_year' => 1950 + $n, 'ifo_book_kind' => 1 === $n ? 'Ph.D. thesis' : '' ) ) );
}
$works = do_blocks( '<!-- wp:ifo/features /-->' );
ifo_test( 1 === substr_count( $works, 'ifo-statement"' ) && str_contains( $works, '1951 · Ph.D. thesis' ) && strpos( $works, '--theses"' ) < strpos( $works, '--books"' ) && str_contains( $works, 'ifo-features__more' ), 'Works band: quotation, theses, published works, link to all books' );
array_map( 'wp_delete_post', $shelf, array_fill( 0, count( $shelf ), true ) );
update_option( 'ifo_options', array_merge( (array) $original, array( 'features_heading' => 'Works & Tribute' ) ) );
delete_option( 'ifo_features_heading_128' );
ifo_features_heading_once();
ifo_test( 'Books & Theses' === ifo_opt( 'features_heading' ), 'The old works heading is replaced once' );
update_option( 'ifo_options', array_merge( (array) $original, array( 'features_heading' => 'Works & Tribute' ) ) );
ifo_features_heading_once();
ifo_test( 'Works & Tribute' === ifo_opt( 'features_heading' ), 'A heading chosen afterwards is kept' );
update_option( 'ifo_options', $original );
$footer = do_blocks( '<!-- wp:ifo/contact /-->' );
ifo_test( str_contains( $footer, '<p class="ifo-contact__about">' ) && ! str_contains( $footer, '<ul' ), 'About paragraph aligns independently of optional contact rows' );
foreach ( array( 'about' => 'Ismail Faruqi Online', 'biography' => 'Dr. Ismail al Faruqi', 'bibliography' => 'works', 'articles' => 'articles' ) as $slug => $label ) {
	ifo_test( 1 === substr_count( $footer, 'href="' . esc_url( home_url( '/' . $slug . '/' ) ) . '">' . $label . '</a>' ), 'Footer links to ' . $slug . ' once' );
}
ifo_test( 'Our works &amp; &lt;articles&gt;' === ifo_footer_about_html( 'Our works & <articles>' ), 'Custom footer copy stays escaped and unmodified' );
ifo_test( in_array( 'ifo-cover-320', get_intermediate_image_sizes(), true ), 'Responsive book cover size is registered' );
ifo_test( file_exists( IFO_DIR . '/css/ifo.min.css' ) && file_exists( IFO_DIR . '/css/ifo-home.min.css' ), 'Production stylesheets exist' );
ifo_test( wp_filesize( IFO_DIR . '/css/ifo-home.min.css' ) < wp_filesize( IFO_DIR . '/css/ifo.min.css' ), 'Homepage stylesheet is smaller' );
$record = array( 'format' => 'markdown', 'content' => "An exact text with ā and العربية.[^1]\n\n[^1]: Note." );
ifo_test( $record === ifo_bf_decode_json( wp_json_encode( $record ) ), 'JSON preserves chapter text and diacritics' );
ifo_test( null === ifo_bf_decode_json( '{"format":"invalid","content":"text"}' ), 'Invalid JSON chapter format rejected' );
ifo_test( null === ifo_bf_decode_json( '{"format":"markdown","content":""}' ), 'Empty JSON chapter rejected' );
ifo_test( ifo_bf_convert_text( $record['content'], true, 'test' ) === ifo_bf_convert_record( $record, 'test' ), 'JSON renders identical footnotes and text' );
$count = 0;
foreach ( ifo_book_manifests() as $slug => $info ) {
	foreach ( ifo_book_manifest_chapters( $slug, $info['manifest'] ) as $entry ) {
		if ( $entry['file'] ) {
			++$count;
			ifo_test( 'json' === pathinfo( $entry['file'], PATHINFO_EXTENSION ) && ! is_wp_error( ifo_bf_read_source( $entry['file'] ) ), 'Valid JSON chapter: ' . $entry['slug'] );
		}
	}
}
ifo_test( $count >= 70, 'Bundled book chapter files resolve as JSON' );
$bio = ifo_biography_data();
ifo_test( 31 === count( $bio['events'] ), 'All 31 biography milestones are present' );
ifo_test( 'He became a man of two worlds, intelligently at ease in both and at peace with neither.' === $bio['quote']['text'], 'Frost quotation matches the foreword' );
ifo_test( $bio['quote']['text'] === ifo_option_defaults()['header_quote'], 'Canonical quotation is the header default' );
$old_quote = array( 'header_quote' => '…for truth wants to be known. It exerts pressure on the knower to share his vision of it with his peers.', 'header_quote_cite' => 'Isma’il R. al Faruqi' );
ifo_test( $bio['quote']['text'] === ifo_biography_quote_upgrade( $old_quote )['header_quote'], 'Old default quote migrates' );
$custom_quote = array( 'header_quote' => 'Custom quote', 'header_quote_cite' => 'Custom citation' );
ifo_test( $custom_quote === ifo_biography_quote_upgrade( $custom_quote ), 'Custom quote remains untouched' );
$bio_dates = array_column( $bio['events'], 'date' );
$sorted_dates = $bio_dates;
sort( $sorted_dates, SORT_STRING );
ifo_test( $bio_dates === $sorted_dates && 4 === count( array_column( $bio['events'], 'period' ) ), 'Biography dates are chronological across four periods' );
ifo_test( ! isset( $bio['sources']['archive'] ), 'Biography citations use independent references' );
ifo_test( ! empty( $bio['events'][0]['period'] ), 'Biography opens with a named period' );
$bio_page = array_values( array_filter( ifo_seed_data()['pages'], static fn( $page ) => 'biography' === $page['slug'] ) );
ifo_test( 1 === count( $bio_page ) && file_get_contents( IFO_DIR . '/tools/content/pages/biography.html' ) === $bio_page[0]['content'], 'Biography source and seed agree' );
foreach ( $bio['events'] as $event ) {
	foreach ( $event['sources'] as $source ) {
		ifo_test( isset( $bio['sources'][ $source ] ), 'Biography milestone has a defined reference' );
	}
}
$timeline = ifo_render_biography_timeline();
ifo_test( false !== strpos( $timeline, 'Life and Intellectual Journey' ) && false !== strpos( $timeline, 'Works Cited' ), 'Timeline renders source references' );
$map_block = ifo_site_map_block( 'x', 'Book', 'Title', '', array( new WP_Post( (object) array( 'ID' => 0, 'filter' => 'raw', 'post_title' => 'ماهى الصهيونية' ) ) ), true );
ifo_test( str_contains( $map_block, '<ul class="ifo-sitemap__list ifo-sitemap__list--numbered" dir="rtl"><li lang="ar" dir="rtl">' ), 'Arabic titles on the site map run from the right' );
$bio_works = array_map( static fn( $source ) => preg_replace( '/^(al |[^\p{L}]+)+/u', '', str_replace( array( '*', '{', '}', '. The ' ), array( '', '', '', '. ' ), str_replace( array( '*{', '}*' ), '', $source['label'] ) ) ), array_values( $bio['sources'] ) );
$bio_order = $bio_works;
sort( $bio_order, SORT_STRING | SORT_FLAG_CASE );
ifo_test( $bio_order === $bio_works, 'Works cited are in alphabetical order' );
ifo_test( ! preg_match( '/[*{}]/', substr( $timeline, (int) strpos( $timeline, 'class="ifo-bio-sources"' ) ) ) && str_contains( $timeline, '<cite><a href=' ), 'Works cited show italics and linked titles' );
ifo_test( 1 === preg_match( '#Institute of Islamic Studies\.<sup><a class="ifo-bio-ref" href="\#ifo-bio-source-cv"[^>]*><span><b>\[</b>\d+<b>\]</b></span></a></sup>\s*In Montréal#u', $timeline ) && ! preg_match( '/\[[a-z]+\]/', wp_strip_all_tags( $timeline ) ), 'A reference can follow the words it supports' );
ifo_test( 31 === substr_count( $timeline, 'class="ifo-biography-timeline__event' ), 'All milestones render' );
$bio_photos = $bio['photos'];
foreach ( array_filter( array_column( $bio['events'], 'photo' ) ) as $event_photo ) {
	$bio_photos = array_merge( $bio_photos, isset( $event_photo['file'] ) ? array( $event_photo ) : $event_photo );
}
ifo_test( 8 === count( $bio_photos ) && 8 === substr_count( $timeline, '<figure class="ifo-bio-photo' ), 'All biography photographs render' );
ifo_test( 4 === substr_count( $timeline, '__event has-photo"' ) && 4 === substr_count( $timeline, 'class="ifo-bio-peek"' ), 'Each timeline photograph has its button' );
preg_match_all( '/aria-controls="(ifo-bio-card-\d+)"/', $timeline, $controls );
ifo_test( 4 === count( array_unique( $controls[1] ) ) && 4 === count( array_filter( $controls[1], fn( $id ) => str_contains( $timeline, 'id="' . $id . '" class="ifo-bio-card' ) ) ), 'Each photograph button names its own card' );
foreach ( $bio_photos as $bio_photo ) {
	$bio_size = getimagesize( IFO_DIR . '/assets/img/biography/' . $bio_photo['file'] );
	ifo_test( $bio_size && $bio_size[0] === $bio_photo['width'] && $bio_size[1] === $bio_photo['height'] && '' !== $bio_photo['alt'], 'Photograph size and description: ' . $bio_photo['file'] );
}
ifo_test( '' === ifo_biography_photo( array( 'file' => 'missing.webp', 'width' => 1, 'height' => 1 ), 'ifo-bio-photo' ), 'A missing photograph renders nothing' );
foreach ( array( '1921-01-01', '1944-01', '1948-05', '1948-09-19', '1949-06-12', '1951-09-02', '1952-11-29', '1963-09-02', '1968-07', '1973-11-21', '1983', '1986-05-27' ) as $bio_date ) {
	ifo_test( str_contains( $timeline, 'datetime="' . $bio_date . '"' ), 'Timeline contains ' . $bio_date );
}
ifo_test( ! str_contains( $timeline, 'web.archive.org' ), 'Timeline omits the archived site as a citation' );
$reading = ifo_biography_further_reading( '<p>Local text <a href="http://en.wikipedia.org/wiki/Ismail_al-Faruqi">Wikipedia</a></p>' );
ifo_test( str_contains( $reading, 'Local text' ) && $reading === ifo_biography_further_reading( $reading ), 'Further reading preserves local links and adds missing references once' );
foreach ( array( 'Ismail_al-Faruqi', 'Lois_Lamya_al-Faruqi', 'Murder_of_the_Faruqis' ) as $entry ) {
	$href = 'href="https://en.wikipedia.org/wiki/' . $entry . '"';
	ifo_test( 1 === substr_count( $reading, $href ) && 1 === substr_count( $bio_page[0]['content'] . $timeline, $href ), 'One Wikipedia link on existing and new biographies for ' . $entry );
}
// Front page quotations: verbatim, switchable, changing with the date.
$quote_flat   = static fn( $t ) => preg_replace( '/\s+/u', ' ', str_replace( '*', '', html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
$quote_source = array();
foreach ( ifo_seed_data()['posts'] as $item ) {
	$quote_source[ 'articles/' . $item['slug'] ] = $quote_flat( $item['content'] );
}
$quote_bad = array();
foreach ( ifo_quotations() as $row ) {
	if ( ! isset( $quote_source[ $row['path'] ] ) ) {
		list( $quote_book, $quote_chapter ) = explode( '/', $row['path'] );
		$quote_files                        = glob( IFO_DIR . "/content/books/$quote_book/[0-9][0-9]-$quote_chapter.json" );
		$quote_source[ $row['path'] ]       = $quote_files ? $quote_flat( json_decode( file_get_contents( $quote_files[0] ), true )['content'] ) : '';
	}
	if ( ! str_contains( $quote_source[ $row['path'] ], $quote_flat( $row['text'] ) ) || 0 !== substr_count( $row['text'], '*' ) % 2 ) {
		$quote_bad[] = $row['text'];
	}
}
ifo_test( count( ifo_quotations() ) >= 30 && ! $quote_bad, 'Every front page quotation is word for word in its work: ' . implode( ' / ', $quote_bad ) );
$quote_opts = array_merge( ifo_option_defaults(), array( 'statement_days' => 3, 'statement_more' => "Mine | Me | /about/\n\nBare" ) );
$quote_pool = ifo_quotation_pool( $quote_opts );
$quote_seen = array();
$quote_noon = strtotime( '2027-01-01 12:00:00 UTC' );
for ( $i = 0; $i < count( $quote_pool ); $i++ ) {
	$quote_seen[] = ifo_quotation_current( $quote_opts, $quote_noon + 3 * $i * DAY_IN_SECONDS )['statement_text'];
}
ifo_test( count( ifo_quotations() ) + 2 === count( $quote_pool ) && count( $quote_pool ) === count( array_unique( $quote_seen ) ), 'Every quotation has its turn, one every three days' );
$quote_runs = array();
for ( $i = 0; $i < 9; $i++ ) {
	$quote_runs[] = ifo_quotation_current( $quote_opts, $quote_noon + $i * DAY_IN_SECONDS )['statement_text'];
}
ifo_test( in_array( count( array_unique( $quote_runs ) ), array( 3, 4 ), true ), 'A quotation stays for three days' );
ifo_test( $quote_opts['statement_text'] === ifo_quotation_current( array_merge( $quote_opts, array( 'statement_days' => 0 ) ) )['statement_text'], 'Rotation off keeps the typed quotation' );
ifo_test( '' === ifo_quotation_current( array_merge( $quote_opts, array( 'statement_text' => '' ) ) )['statement_text'], 'An empty quotation still hides the section' );
$quote_post = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Quoted', 'post_name' => 'quoted-article' ) );
ifo_test( get_permalink( $quote_post ) === ifo_quotation_url( 'articles/quoted-article' ) && '' === ifo_quotation_url( 'articles/not-on-the-site' ), 'A quotation links to the article at its real address, or to nothing' );
wp_delete_post( $quote_post, true );
$quote_ids   = array_keys( ifo_quotations() );
$quote_saved = ifo_sanitize_options( array( '_ifo_quotations_form' => 1, 'statement_on' => array_slice( $quote_ids, 1 ), 'statement_days' => '7' ) );
ifo_test( array( $quote_ids[0] ) === $quote_saved['statement_off'] && 7 === $quote_saved['statement_days'] && array( $quote_ids[0] ) === ifo_sanitize_options( $quote_saved )['statement_off'], 'An unticked quotation stays out, also when options are saved elsewhere' );

// 1.31.1: missing covers, the thesis breadcrumb and the saved introduction.
$fill_before = ifo_seed_find( 'ifo_book', 'on-arabism', 0 );
$fill_id     = $fill_before ? $fill_before : wp_insert_post( array( 'post_type' => 'ifo_book', 'post_status' => 'publish', 'post_name' => 'on-arabism', 'post_title' => 'On Arabism' ) );
$fill_thumb  = get_post_thumbnail_id( $fill_id );
delete_post_thumbnail( $fill_id );
delete_option( 'ifo_covers_1311' );
ifo_covers_fill_once();
ifo_test( 'on-arabism-urubah-and-religion.webp' === basename( (string) get_attached_file( get_post_thumbnail_id( $fill_id ) ) ), 'A book without a cover gets the bundled one' );
if ( $fill_before ) {
	$fill_thumb ? set_post_thumbnail( $fill_id, $fill_thumb ) : delete_post_thumbnail( $fill_id );
} else {
	wp_delete_post( $fill_id, true );
}
$shelf_query = $GLOBALS['wp_query'];
foreach ( array( 'Books' => array(), 'Theses' => array( 'ifo_theses' => 1 ) ) as $shelf_name => $shelf_vars ) {
	$GLOBALS['wp_query'] = new WP_Query( array( 'post_type' => 'ifo_book' ) + $shelf_vars );
	$shelf_trail         = ifo_schema_trail();
	ifo_test( $shelf_name === end( $shelf_trail )[0], 'Breadcrumb of the shelf: ' . $shelf_name );
}
$GLOBALS['wp_query'] = $shelf_query;
$hero_options = get_option( 'ifo_options' );
$hero_new     = ifo_option_defaults()['hero_text'];
$hero_old     = str_replace( 'co-founded', 'established', $hero_new );
foreach ( array( array( $hero_old, $hero_new ), array( $hero_old . ' Mine.', $hero_old . ' Mine.' ) ) as $hero_case ) {
	update_option( 'ifo_options', array_merge( (array) $hero_options, array( 'hero_text' => $hero_case[0] ) ) );
	delete_option( 'ifo_hero_text_1311' );
	ifo_hero_text_once();
	ifo_test( $hero_case[1] === get_option( 'ifo_options' )['hero_text'], 'Only the stock introduction is corrected' );
}
update_option( 'ifo_options', $hero_options );

// Bibliography covers, on a page of their own that is removed again.
$previous_bib = $GLOBALS['wp_query'];
$covers_page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'bibliography', 'post_title' => 'Bibliography' ) );
$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $covers_page ) );
$covered = ifo_bibliography_covers( file_get_contents( IFO_DIR . '/tools/content/pages/bibliography.html' ) );
ifo_test( 3 === substr_count( $covered, 'class="has-cover"' ) && 1 === substr_count( $covered, 'trialogue-of-the-abrahamic-faiths.webp"><img' ), 'Each bibliography cover sits beside its own entry' );
ifo_test( ! preg_match( '~has-cover"><a[^>]*><img[^>]*></a><span>(?:&quot;|“)~u', $covered ), 'Covers stay off articles that appeared in the book' );
$GLOBALS['wp_query'] = $previous_bib;
wp_delete_post( $covers_page, true );
$bio_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'biography', 'post_title' => 'Biography', 'post_content' => 'Local biography' ) );
$previous_query = $GLOBALS['wp_query'];
$previous_main  = $GLOBALS['wp_the_query'];
$previous_post  = $GLOBALS['post'] ?? null;
$GLOBALS['wp_query'] = $GLOBALS['wp_the_query'] = new WP_Query( array( 'page_id' => $bio_id ) );
$GLOBALS['wp_query']->the_post();
ifo_test( 'Local biography' === ifo_biography_current_text( 'Local biography' ), 'An edited biography is left alone' );
ifo_test( ifo_biography_text_hash( '<p>It\'s "here"</p>' ) === ifo_biography_text_hash( "<!-- wp:paragraph -->\n<p class=\"x\">It’s “here”</p>\n" ) && ifo_biography_text_hash( 'One word' ) !== ifo_biography_text_hash( 'One more word' ), 'Biography versions are compared by their words' );
ifo_test( ! in_array( ifo_biography_text_hash( $bio_page[0]['content'] ), $bio['previous_text_sha256'], true ), 'The current biography is not listed as an earlier version' );
$bio_rendered = apply_filters( 'the_content', '<h2>Early years</h2><h2>Teaching</h2>Local biography' );
$lois_link = '<a href="https://en.wikipedia.org/wiki/Lois_Lamya_al-Faruqi">Lois Lamya al Faruqi</a>';
ifo_test( str_contains( $bio_rendered, 'He married ' . $lois_link . '.' ) && 1 === substr_count( wp_strip_all_tags( preg_replace( '#<figure.*?</figure>#s', '', $bio_rendered ) ), 'Lois' ), 'The marriage entry names Lois once in a brief linked sentence' );
ifo_test( 1 === substr_count( ifo_append_biography_timeline( $lois_link ), $lois_link ), 'An existing editorial link is preserved without a duplicate' );
ifo_test( str_contains( $bio_rendered, 'Local biography' ) && 1 === substr_count( $bio_rendered, 'href="#ifo-biography-timeline-title"' ) && 1 === substr_count( $bio_rendered, '<nav class="wp-toc ' ), 'Biography retains local prose and links the timeline in one WP TOC' );
ifo_test( 1 === substr_count( ifo_append_biography_timeline( $bio_rendered ), 'id="ifo-biography-timeline-title"' ), 'Timeline is never appended twice' );
$bio_options = get_option( 'ifo_options' );
update_option( 'ifo_options', array_merge( (array) $bio_options, array( 'bio_timeline' => 0 ) ) );
$without_timeline = apply_filters( 'the_content', 'Local biography' );
ifo_test( 3 === substr_count( $without_timeline, 'https://en.wikipedia.org/wiki/' ) && ! str_contains( $without_timeline, 'ifo-biography-timeline-title' ), 'Further reading is independent of the timeline switch' );
update_option( 'ifo_options', $bio_options );
$GLOBALS['wp_query'] = $previous_query;
$GLOBALS['wp_the_query'] = $previous_main;
$GLOBALS['post'] = $previous_post;
wp_delete_post( $bio_id, true );
// ARD catalogue never advertises non-public records.
$original_public = get_option( 'blog_public' );
update_option( 'blog_public', 1 );
update_option( 'ifo_options', array_merge( (array) $original, array( 'ard_manifest' => 1 ) ) );
$ard_posts = array();
foreach ( array( 'Public ARD Test' => 'publish', 'Draft ARD Test' => 'draft', 'Private ARD Test' => 'private', 'Protected ARD Test' => 'publish', 'Unlisted ARD Test' => 'publish', 'Noindex ARD Test' => 'publish' ) as $title => $status ) {
	$ard_posts[ $title ] = wp_insert_post( array( 'post_type' => 'post', 'post_status' => $status, 'post_title' => $title, 'post_content' => 'Not part of the catalogue' ) );
}
wp_update_post( array( 'ID' => $ard_posts['Protected ARD Test'], 'post_password' => 'test-only' ) );
update_post_meta( $ard_posts['Unlisted ARD Test'], '_ifo_unlisted', 1 );
update_post_meta( $ard_posts['Noindex ARD Test'], 'rank_math_robots', array( 'noindex' ) );
$public_id = $ard_posts['Public ARD Test'];
$unlisted_id = $ard_posts['Unlisted ARD Test'];
$listing = array( 'post_type' => 'post', 'fields' => 'ids', 'post__in' => array( $public_id, $unlisted_id ) );
ifo_test( array( $public_id ) === get_posts( $listing ), 'Explicit lists omit unlisted posts' );
$listing['post__in'] = array( $unlisted_id );
ifo_test( array() === get_posts( $listing ), 'A fully unlisted selection stays empty' );
update_post_meta( $public_id, 'rank_math_focus_keyword', 'manual' );
ifo_seo_apply( $public_id, 'manual' );
ifo_seo_apply( $public_id, 'changed' );
ifo_test( 'manual' === get_post_meta( $public_id, 'rank_math_focus_keyword', true ), 'A coinciding SEO suggestion cannot claim a manual field' );
$sample = get_post( $public_id );
$sample->post_content = str_repeat( 'ك', 180 );
ifo_test( mb_strlen( ifo_seo_description( $sample, 'ك' ) ) > 140, 'Long terms remain readable in descriptions' );
$sample->post_content = '<h2>Lecture</h2><p>* * *</p><p>Dr. Voll spoke of history, of the study of religions as Georgetown University has long pursued it with patience and care in many seminars, and of da’wah.</p><p>Tawhid is the core of Islam. It orders thought.</p>';
ifo_test( str_starts_with( ifo_seo_description( $sample, 'tawhid' ), 'Tawhid is the core' ) && str_starts_with( ifo_seo_description( $sample, "da'wah" ), 'Dr. Voll spoke' ), 'Descriptions start at a sentence, never inside a word' );
$sample->post_title = 'On the Nature of Islamic Da’wah';
ifo_test( str_starts_with( ifo_seo_title( $sample, "da'wah" ), '%title%' ) && str_starts_with( ifo_seo_title( $sample, 'mission' ), 'Mission: %title%' ), 'A title that has the keyword is not opened by it again' );
ifo_test( array( '@id' => 'org' ) === ifo_schema_rm_author( (object) array( 'ID' => 0, 'post_type' => 'page', 'post_author' => 0 ), 'org' ), 'Pages without a named author are the site’s own' );
$sample->post_content = str_repeat( '<p>0</p>', (int) ifo_opt( 'rd_wpm' ) + 1 );
ifo_test( 2 === ifo_reading_minutes( $sample ), 'Adjacent paragraphs and numeric zero count as words' );
$manifest = ifo_ard_manifest();
ifo_test( 1 === count( $manifest['entries'] ) && 'application/json' === $manifest['entries'][0]['type'], 'ARD describes a real JSON resource catalogue' );
$ard_titles = wp_list_pluck( $manifest['entries'][0]['data']['resources'], 'title' );
ifo_test( in_array( 'Public ARD Test', $ard_titles, true ), 'Public post appears in ARD' );
foreach ( array( 'Draft ARD Test', 'Private ARD Test', 'Protected ARD Test', 'Unlisted ARD Test', 'Noindex ARD Test' ) as $title ) {
	ifo_test( ! in_array( $title, $ard_titles, true ), 'Excluded from ARD: ' . $title );
}
foreach ( $ard_posts as $id ) {
	wp_delete_post( $id, true );
}
update_option( 'blog_public', 0 );
ifo_test( ! ifo_ard_enabled() && array( 'entries' => array() ) === ifo_ard_manifest(), 'Private site does not expose a resource catalogue' );
update_option( 'blog_public', $original_public );
update_option( 'ifo_options', $original );

// The bibliography-only migration never touches unrelated pages or local edits.
$legacy_bib = file_get_contents( IFO_DIR . '/tools/sources/bibliography/legacy-page.html' );
ifo_test( IFO_BIBLIOGRAPHY_LEGACY_BLOB === ifo_bibliography_fingerprint( $legacy_bib ), 'Legacy bibliography fingerprint matches the archived source' );
$legacy_crlf = str_replace( "\n", "\r\n", $legacy_bib );
ifo_test( ifo_bibliography_is_previous( $legacy_crlf ), 'Editor line ending conversion preserves a shipped bibliography' );
ifo_test( ! ifo_bibliography_is_previous( $legacy_bib . "\n" ), 'A locally added final newline counts as an edit' );
ifo_test( ! ifo_bibliography_is_previous( $legacy_crlf . "\r\n\r\n" ), 'Trailing blank lines survive CRLF conversion' );
$bib_id = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'bibliography', 'post_title' => 'Bibliography', 'post_content' => $legacy_bib, 'post_date' => '2007-01-21 02:32:41' ) ), true );
ifo_test( ! is_wp_error( $bib_id ) && $bib_id > 0, 'Historical bibliography fixture created' );
ifo_test( 'previous' === ifo_bibliography_status(), 'Known historical content is recognised' );
ifo_test( IFO_BIBLIOGRAPHY_REVISION === ifo_bibliography_fingerprint( ifo_bibliography_content() ), 'The deployment revision matches the bundled page' );
$previous_query = $GLOBALS['wp_query'];
$previous_main  = $GLOBALS['wp_the_query'];
$previous_post  = $GLOBALS['post'] ?? null;
$admin_id       = get_current_user_id();
wp_set_current_user( 0 );
$GLOBALS['wp_query'] = $GLOBALS['wp_the_query'] = new WP_Query( array( 'page_id' => $bib_id ) );
$GLOBALS['wp_query']->the_post();
$public_bib = apply_filters( 'the_content', get_the_content() );
ifo_test( 1 === substr_count( $public_bib, '<nav class="wp-toc ' ) && ! str_contains( $public_bib, 'id="bibliography-contents"' ), 'Public bibliography immediately uses one built-in TOC' );
ifo_test( 12 === substr_count( $public_bib, 'https://search.worldcat.org/title/' ) && str_contains( $public_bib, '10.5840/listening19791414' ) && str_contains( $public_bib, '10.35632/ajis.v3i1.2902' ), 'Anonymous requests see the updated links before dashboard migration' );
ifo_test( $legacy_bib === get_post_field( 'post_content', $bib_id, 'raw' ) && ! metadata_exists( 'post', $bib_id, '_ifo_bibliography_previous_content' ), 'Public display performs no page migration' );
// New articles: links wait for them, each is offered once, deletions are respected.
$niebuhr = 'on-the-significance-of-niebuhrs-ideas-of-society';
$had     = ifo_seed_find( 'post', $niebuhr );
if ( $had ) {
	wp_delete_post( $had, true );
}
delete_option( 'ifo_seed_posts_offered' );
$niebuhr_link = '<a href="/articles/' . $niebuhr . '/">Read on IFO</a>';
ifo_test( '' === ifo_bibliography_resolve_links( $niebuhr_link ), 'The bibliography does not link to an article the site lacks' );
ifo_test( in_array( $niebuhr, ifo_seed_new_posts(), true ) && ! in_array( 'why-islam', ifo_seed_new_posts(), true ) && ifo_seed_add_new_posts(), 'Only articles newer than the old site are offered' );
$added = ifo_seed_find( 'post', $niebuhr );
ifo_test( $added && str_contains( ifo_bibliography_resolve_links( $niebuhr_link ), get_permalink( $added ) ), 'A new article is added and linked at its own address' );
wp_delete_post( $added, true );
ifo_seed_add_new_posts();
ifo_test( ! ifo_seed_find( 'post', $niebuhr ), 'A new article the owner deleted is not added again' );
ifo_test( ! ifo_bibliography_is_previous( $legacy_bib . 'Local correction' ), 'An edited copy is never treated as the old seed' );
$GLOBALS['wp_query']     = $previous_query;
$GLOBALS['wp_the_query'] = $previous_main;
$GLOBALS['post']         = $previous_post;
wp_set_current_user( $admin_id );
delete_option( 'ifo_bibliography_reviewed_revision' );
ifo_bibliography_maybe_upgrade();
ifo_test( 'current' === ifo_bibliography_status(), 'Unchanged bibliography is upgraded in place' );
ifo_test( '2007-01-21 02:32:41' === get_post_field( 'post_date', $bib_id ) && 'bibliography' === get_post_field( 'post_name', $bib_id ), 'Bibliography retains date and slug' );
ifo_test( $legacy_bib === get_post_meta( $bib_id, '_ifo_bibliography_previous_content', true ), 'Previous content is backed up exactly' );
// Simulate a singular main loop with an older selection that excluded pages.
update_option( 'ifo_options', array_merge( (array) $original, array( 'toc_post_types' => array( 'post' ), 'toc_min' => 5 ) ) );
$previous_query = $GLOBALS['wp_query'];
$previous_main  = $GLOBALS['wp_the_query'];
$previous_post  = $GLOBALS['post'] ?? null;
$GLOBALS['wp_query'] = $GLOBALS['wp_the_query'] = new WP_Query( array( 'page_id' => $bib_id ) );
$GLOBALS['wp_query']->the_post();
$two_sections = '<h2 id="one">One</h2><p>First.</p><h2 id="two">Two</h2><p>Second.</p>';
foreach ( array( $two_sections, '[wp_toc]' . $two_sections ) as $source ) {
	$rendered = apply_filters( 'the_content', $source );
	ifo_test( 1 === substr_count( $rendered, '<nav class="wp-toc ' ) && str_contains( $rendered, 'class="wp-toc-summary"' ) && str_contains( $rendered, 'href="#one"' ) && str_contains( $rendered, 'href="#two"' ), 'Two-section pages get one theme TOC with automatic or explicit placement' );
}
ifo_test( ! str_contains( apply_filters( 'the_content', '<h2>One section</h2>' ), '<nav class="wp-toc ' ), 'Short pages skip automatic navigation' );
$headings = '<h2>COVID-19</h2><h2>HTML5<sup class="ifo-fnref"><a href="#note">2</a></sup></h2>';
$heading_html = apply_filters( 'the_content', $headings );
ifo_test( str_contains( $heading_html, 'itemprop="name">COVID-19</span>' ) && str_contains( $heading_html, 'itemprop="name">HTML5</span>' ), 'TOC preserves meaningful digits and skips marked footnotes' );
$map = ifo_site_map_block( 'books', 'Book', 'Books', '', array() ) . ifo_site_map_block( 'pages', 'About', 'Pages', '', array() );
$map_html = apply_filters( 'the_content', $map );
ifo_test( 1 === substr_count( $map_html, '<nav class="wp-toc ' ) && str_contains( $map_html, 'href="#books"' ) && str_contains( $map_html, 'href="#pages"' ) && ! str_contains( ifo_site_map_html(), 'ifo-sitemap__jump' ), 'Site map uses only WP TOC with stable fragment links' );
$bib_rendered = apply_filters( 'the_content', get_post_field( 'post_content', $bib_id, 'raw' ) );
ifo_test( 1 === substr_count( $bib_rendered, '<nav class="wp-toc ' ) && str_contains( $bib_rendered, 'class="wp-toc-summary"' ), 'Bibliography uses one collapsible theme TOC' );
preg_match_all( '/<h2\b[^>]*\bid="([^"]+)"/', $bib_rendered, $bib_sections );
preg_match_all( '/<a href="#([^"]+)"/', $bib_rendered, $bib_links );
ifo_test( 14 === count( $bib_sections[1] ) && $bib_links[1] === $bib_sections[1], 'TOC links match all 14 bibliography headings in order' );
$GLOBALS['wp_query']     = $previous_query;
$GLOBALS['wp_the_query'] = $previous_main;
$GLOBALS['post']         = $previous_post;
update_option( 'ifo_options', $original );
wp_update_post( array( 'ID' => $bib_id, 'post_content' => 'Local editorial correction' ) );
delete_option( 'ifo_bibliography_reviewed_revision' );
ifo_bibliography_maybe_upgrade();
ifo_test( 'local' === ifo_bibliography_status(), 'Local bibliography changes survive automatic update' );
$local_hash = ifo_bibliography_fingerprint( 'Local editorial correction' );
ifo_test( is_wp_error( ifo_bibliography_update_page( IFO_BIBLIOGRAPHY_LEGACY_BLOB, true ) ), 'Stale approval does not replace newer content' );
ifo_test( is_wp_error( ifo_bibliography_update_page( $local_hash ) ), 'Local replacement requires explicit approval' );
ifo_test( $bib_id === ifo_bibliography_update_page( $local_hash, true ) && 'current' === ifo_bibliography_status(), 'Explicit approval updates the bibliography only' );
ifo_test( 'Local editorial correction' === get_post_meta( $bib_id, '_ifo_bibliography_previous_content', true ), 'Local version is retained in the private backup' );
wp_delete_post( $bib_id, true );
delete_option( 'ifo_bibliography_reviewed_revision' );
// Pull quotes: every chosen line is still in its text, and every article and prose chapter gets one.
$pq_data  = json_decode( file_get_contents( IFO_DIR . '/content/pullquotes.json' ), true );
$pq_wrong = array();
foreach ( ifo_seed_data()['posts'] as $item ) {
	$line = $pq_data['articles'][ $item['slug'] ] ?? null;
	if ( null === $line || ( '' !== $line && ! ifo_pullquote_find( ifo_pullquote_paragraphs( wpautop( do_blocks( $item['content'] ) ) ), $line ) ) ) {
		$pq_wrong[] = $item['slug'];
	}
}
foreach ( glob( IFO_DIR . '/content/books/*/[0-9]*.json' ) as $file ) {
	$book  = basename( dirname( $file ) );
	$name  = basename( $file, '.json' );
	$line  = $pq_data['books'][ $book ][ $name ] ?? null;
	$plain = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/\[\^\d+\]|[*_]|<[^>]+>/', '', json_decode( file_get_contents( $file ), true )['content'] ) ) );
	if ( null === $line || ( '' !== $line && ! ifo_pullquote_find( array( array( 'text' => $plain ) ), $line ) ) ) {
		$pq_wrong[] = $book . '/' . $name;
	}
}
ifo_test( ! $pq_wrong, 'Every article and chapter has a pull quote in its own words: ' . implode( ', ', $pq_wrong ) );
$pq_id   = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'PQ', 'post_content' => 'x' ) );
$pq_post = get_post( $pq_id );
$pq_text = '<p>Opening words of the text.</p><p>A second paragraph.</p><h2>Part</h2><p>The scholar’s <em>ijtihad</em> is never finished, and every age must take it up again with an open mind.</p><p>' . str_repeat( 'filler words, ', 80 ) . '</p>';
$pq_html = ifo_pullquote_insert( $pq_text, $pq_post );
ifo_test( 1 === substr_count( $pq_html, 'ifo-pullquote' ) && str_contains( $pq_html, '<blockquote><p>The scholar’s <em>ijtihad</em> is never' ) && ! str_contains( $pq_html, '</h2><div' ), 'A text without a chosen line gets one of its sentences, not under a heading' );
ifo_test( $pq_text === str_replace( substr( $pq_html, strpos( $pq_html, '<div class="wp-block-pullquote' ), strpos( $pq_html, '</div>' ) + 6 - strpos( $pq_html, '<div class="wp-block-pullquote' ) ), '', $pq_html ), 'The text around a pull quote is unchanged' );
update_post_meta( $pq_id, '_ifo_pullquote', "A second paragraph.\nWords <b>of</b> the owner" );
$pq_html = ifo_pullquote_insert( $pq_text, $pq_post );
ifo_test( 2 === substr_count( $pq_html, 'ifo-pullquote' ) && str_contains( $pq_html, 'Words &lt;b&gt;of' ), 'Page options choose the pull quotes' );
update_post_meta( $pq_id, '_ifo_pullquote_off', 1 );
ifo_test( $pq_text === ifo_pullquote_insert( $pq_text, $pq_post ), 'A page can switch its pull quote off' );
delete_post_meta( $pq_id, '_ifo_pullquote_off' );
$pq_hand = '<figure class="wp-block-pullquote"></figure>' . $pq_text;
ifo_test( $pq_hand === ifo_pullquote_insert( $pq_hand, $pq_post ), 'A Pullquote block placed by hand is left alone' );
wp_delete_post( $pq_id, true );
WP_CLI::success( 'IFO regression checks passed.' );
