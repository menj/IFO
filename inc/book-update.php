<?php
/**
 * Book update: publishes the books that ship with the theme as soon as the
 * theme is activated or updated, or its book files change, with a progress
 * indicator in the admin.
 *
 * The update works through the books one at a time. Each step runs in the
 * background (a WordPress cron request started at once), and the indicator's
 * status requests also run the next step when no background request has
 * taken it, so the update finishes even where the host blocks background
 * requests. There is no hourly schedule.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Seconds after which a step that has not reported back is taken over. */
const IFO_BOOK_UPDATE_STALE = 330;

/**
 * Current state of the book update.
 *
 * @return array{state:string,reason:string,queue:string[],total:int,done:int,current:string,started:int,beat:int,finished:int,report:array}
 */
function ifo_book_update_state() {
	$s = get_option( 'ifo_book_update' );
	if ( ! is_array( $s ) || IFO_CONTENT_SCHEMA_VERSION !== ( $s['schema'] ?? '' ) ) {
		$s = array();
	}
	return wp_parse_args(
		is_array( $s ) ? $s : array(),
		array(
			'schema'   => IFO_CONTENT_SCHEMA_VERSION,
			'revision' => '',
			'state'    => 'idle',
			'reason'   => '',
			'queue'    => array(),
			'total'    => 0,
			'done'     => 0,
			'current'  => '',
			'started'  => 0,
			'beat'     => 0,
			'finished' => 0,
			'report'   => array(),
		)
	);
}

/**
 * Save the state of the book update.
 *
 * @param array $s State.
 */
function ifo_book_update_save( $s ) {
	update_option( 'ifo_book_update', $s, true );
}

/**
 * Start (or restart) the book update for every book with a book.json.
 *
 * @param string $reason activation, update, files or manual.
 */
function ifo_book_update_start( $reason ) {
	if ( 'running' === ifo_book_update_state()['state'] ) {
		return;
	}
	$books = array_keys( ifo_book_manifests() );
	ifo_book_update_save(
		array(
			'schema'   => IFO_CONTENT_SCHEMA_VERSION,
			'revision' => ifo_book_files_signature(),
			'state'    => $books ? 'running' : 'done',
			'reason'   => $reason,
			'queue'    => $books,
			'total'    => count( $books ),
			'done'     => 0,
			'current'  => '',
			'started'  => time(),
			'beat'     => 0,
			'finished' => $books ? 0 : time(),
			'report'   => array(
				'created'   => 0,
				'updated'   => 0,
				'unchanged' => 0,
				'kept'      => 0,
				'waiting'   => 0,
				'books'     => 0,
				'errors'    => array(),
			),
		)
	);
	delete_transient( 'ifo_book_update_lock' );
	if ( $books ) {
		ifo_book_update_kick();
	}
}

/** Run the next step in the background, at once. */
function ifo_book_update_kick() {
	if ( ! wp_next_scheduled( 'ifo_book_update_step' ) ) {
		wp_schedule_single_event( time() - 1, 'ifo_book_update_step' );
	}
	spawn_cron();
}

/**
 * Import the next book in the queue. One book per call, so no request runs
 * long; a lock keeps two requests from importing the same book.
 *
 * @return bool Whether a step ran.
 */
function ifo_book_update_step() {
	$s = ifo_book_update_state();
	if ( 'running' !== $s['state'] ) {
		return false;
	}
	if ( get_transient( 'ifo_book_update_lock' ) ) {
		return false;
	}
	set_transient( 'ifo_book_update_lock', 1, IFO_BOOK_UPDATE_STALE );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	ignore_user_abort( true );

	// Keep the active book queued until its report is saved. A worker that
	// times out must retry this book before moving on to the next one.
	$book         = (string) ( $s['queue'][0] ?? '' );
	$s['current'] = $book;
	$s['beat']    = time();
	ifo_book_update_save( $s );

	if ( '' !== $book ) {
		$created = false;
		if ( ! ifo_seed_find( 'ifo_book', $book, 0 ) && function_exists( 'ifo_seed_import' ) ) {
			ifo_seed_import( array( 'books' => array( $book ) ) );
			$created = (bool) ifo_seed_find( 'ifo_book', $book, 0 );
		}
		$r = ifo_book_files_import( array( 'books' => array( $book ) ) );
		foreach ( array( 'created', 'updated', 'unchanged', 'kept', 'waiting' ) as $k ) {
			$s['report'][ $k ] += (int) $r[ $k ];
		}
		$s['report']['books'] += $created ? 1 : 0;
		$s['report']['errors'] = array_merge( $s['report']['errors'], (array) $r['errors'] );
	}

	if ( '' !== $book ) {
		array_shift( $s['queue'] );
		++$s['done'];
	}
	$s['current'] = '';
	$s['beat'] = time();
	if ( ! $s['queue'] ) {
		$s['state']    = 'done';
		$s['finished'] = time();
		update_option( 'ifo_book_files_signature', $s['revision'], false );
		update_option( 'ifo_book_files_report', $s['report'] + array( 'time' => current_time( 'mysql' ), 'auto' => 'manual' !== $s['reason'] ? 1 : 0, 'revision' => $s['revision'], 'scope' => 'all' ), false );
		flush_rewrite_rules( false );
	}
	ifo_book_update_save( $s );
	delete_transient( 'ifo_book_update_lock' );
	if ( 'running' === $s['state'] ) {
		ifo_book_update_kick();
	}
	return true;
}
add_action( 'ifo_book_update_step', 'ifo_book_update_step' );

// On activation (after the content seed in inc/seed.php).
add_action(
	'after_switch_theme',
	static function () {
		ifo_book_update_start( 'activation' );
	},
	20
);

// On a theme update through WordPress (Dashboard → Updates, or an uploaded zip).
add_action(
	'upgrader_process_complete',
	static function ( $upgrader, $extra ) {
		if ( empty( $extra['type'] ) || 'theme' !== $extra['type'] ) {
			return;
		}
		$themes = isset( $extra['themes'] ) ? (array) $extra['themes'] : array();
		if ( isset( $extra['theme'] ) ) {
			$themes[] = $extra['theme'];
		}
		// An uploaded zip replacing the theme is an "install": its folder name is in the result.
		if ( isset( $upgrader->result['destination_name'] ) ) {
			$themes[] = $upgrader->result['destination_name'];
		}
		$mine = array( get_stylesheet(), get_template() );
		if ( array_intersect( $mine, $themes ) ) {
			// The new files are in place but this request still runs the old code:
			// mark the update due, and the next request starts it with the new code.
			update_option( 'ifo_book_update_due', 'update', true );
		}
	},
	10,
	2
);

/**
 * Detect changed book files and recover a stalled update. Run only in the
 * administrator dashboard or a separate cron request, never in a visitor's
 * document request.
 */
function ifo_book_update_check() {
	// Remove the obsolete recurring importer.
	if ( wp_next_scheduled( 'ifo_book_files_auto' ) ) {
		wp_clear_scheduled_hook( 'ifo_book_files_auto' );
	}
	$s = ifo_book_update_state();
	if ( 'running' === $s['state'] ) {
		if ( time() - max( $s['beat'], $s['started'] ) > IFO_BOOK_UPDATE_STALE ) {
			delete_transient( 'ifo_book_update_lock' );
			ifo_book_update_kick();
		}
		return;
	}

	$due = get_option( 'ifo_book_update_due' );
	if ( $due ) {
		delete_option( 'ifo_book_update_due' );
		ifo_book_update_start( (string) $due );
		return;
	}

	if ( get_option( 'ifo_book_files_signature' ) !== ifo_book_files_signature() ) {
		ifo_book_update_start( 'files' );
	}
}
add_action( 'ifo_book_update_check', 'ifo_book_update_check' );

/**
 * Coalesce visitor-triggered checks into a single background event. The
 * normal WordPress cron runner (or the host's real cron) executes it.
 * Keep the five-minute throttle, but do not scan or import on this request.
 */
function ifo_book_update_schedule_check() {
	if ( get_transient( 'ifo_book_update_checked' ) ) {
		return;
	}
	set_transient( 'ifo_book_update_checked', 1, 5 * MINUTE_IN_SECONDS );
	if ( ! wp_next_scheduled( 'ifo_book_update_check' ) ) {
		wp_schedule_single_event( time(), 'ifo_book_update_check' );
	}
}

add_action(
	'init',
	static function () {
		if ( wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		if ( is_admin() ) {
			ifo_book_update_check();
			return;
		}

		ifo_book_update_schedule_check();
	},
	30
);

/**
 * The update's state for the indicator.
 *
 * @return array
 */
function ifo_book_update_public_state() {
	$s       = ifo_book_update_state();
	$current = '';
	if ( '' !== $s['current'] ) {
		$m       = ifo_book_manifests();
		$current = isset( $m[ $s['current'] ]['manifest']['title'] ) ? $m[ $s['current'] ]['manifest']['title'] : $s['current'];
	}
	return array(
		'state'   => $s['state'],
		'done'    => (int) $s['done'],
		'total'   => (int) $s['total'],
		'current' => html_entity_decode( wp_strip_all_tags( (string) $current ), ENT_QUOTES, 'UTF-8' ),
		'report'  => $s['report'],
		'message' => ifo_book_update_message( $s ),
	);
}

/**
 * Sentence describing the update.
 *
 * @param array $s State.
 * @return string
 */
function ifo_book_update_message( $s ) {
	if ( 'running' === $s['state'] ) {
		return sprintf(
			/* translators: 1: books done, 2: books in all */
			__( 'Updating the books: %1$d of %2$d done. You can keep working; this runs in the background.', 'ifo' ),
			$s['done'],
			$s['total']
		);
	}
	if ( 'idle' === $s['state'] ) {
		return __( 'No book update has run for this content format.', 'ifo' );
	}
	$r = $s['report'];
	return sprintf(
		/* translators: 1: books checked, 2: new book pages, 3: chapters created, 4: chapters updated, 5: chapters edited on the site and kept */
		__( 'Books updated: %1$d checked, %2$d new book pages, %3$d chapters published, %4$d updated, %5$d edited on the site and kept.', 'ifo' ),
		$s['total'],
		(int) ( $r['books'] ?? 0 ),
		(int) ( $r['created'] ?? 0 ),
		(int) ( $r['updated'] ?? 0 ),
		(int) ( $r['kept'] ?? 0 )
	);
}

// Status for the indicator. Also runs the next step itself when no background
// request has, so the update moves on while the indicator is open.
add_action(
	'wp_ajax_ifo_book_update',
	static function () {
		check_ajax_referer( 'ifo_book_update', 'nonce' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$s = ifo_book_update_state();
		if ( 'running' === $s['state'] && ! get_transient( 'ifo_book_update_lock' ) && time() - max( $s['beat'], $s['started'] ) > 3 ) {
			ifo_book_update_step();
		}
		wp_send_json_success( ifo_book_update_public_state() );
	}
);

// Dismiss the finished notice.
add_action(
	'wp_ajax_ifo_book_update_seen',
	static function () {
		check_ajax_referer( 'ifo_book_update', 'nonce' );
		if ( current_user_can( 'edit_theme_options' ) ) {
			update_option( 'ifo_book_update_seen', ifo_book_update_state()['finished'], false );
		}
		wp_send_json_success();
	}
);

/**
 * Whether the indicator is shown: while running, and once afterwards until dismissed.
 *
 * @return bool
 */
function ifo_book_update_visible() {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_theme_options' ) ) {
		return false;
	}
	$s = ifo_book_update_state();
	if ( 'running' === $s['state'] ) {
		return true;
	}
	return 'done' === $s['state'] && $s['finished'] && (int) get_option( 'ifo_book_update_seen' ) !== (int) $s['finished'] && time() - $s['finished'] < DAY_IN_SECONDS && ifo_book_files_signature() === $s['revision'];
}

/** Stylesheet and script of the indicator, coloured from the active scheme. */
function ifo_book_update_assets() {
	wp_enqueue_style( 'ifo-book-update', IFO_URI . '/css/book-update.css', array(), IFO_VERSION );
	$c   = wp_parse_args( (array) ifo_opt( 'colours', array() ), ifo_colour_presets()['classic']['colours'] );
	$css = sprintf(
		'.ifo-bu,#wp-admin-bar-ifo-book-update{--ifo-bu-navy:%1$s;--ifo-bu-royal:%2$s;--ifo-bu-gold:%3$s;--ifo-bu-cream:%4$s;--ifo-bu-line:%5$s}',
		sanitize_hex_color( $c['navy'] ),
		sanitize_hex_color( $c['royal'] ),
		sanitize_hex_color( $c['gold'] ),
		sanitize_hex_color( $c['cream'] ),
		sanitize_hex_color( $c['line'] )
	);
	wp_add_inline_style( 'ifo-book-update', $css );
	wp_enqueue_script( 'ifo-book-update', IFO_URI . '/js/book-update.js', array(), IFO_VERSION, true );
	wp_localize_script(
		'ifo-book-update',
		'ifoBookUpdate',
		array(
			'ajax'   => admin_url( 'admin-ajax.php' ),
			'nonce'  => wp_create_nonce( 'ifo_book_update' ),
			'state'  => ifo_book_update_public_state(),
			'labels' => array(
				'running' => __( 'Updating books', 'ifo' ),
				'done'    => __( 'Books updated', 'ifo' ),
				'now'     => __( 'Now:', 'ifo' ),
				'errors'  => __( 'Some files could not be imported; see IFO Options → Content.', 'ifo' ),
			),
		)
	);
}

add_action(
	'admin_enqueue_scripts',
	static function () {
		if ( ifo_book_update_visible() ) {
			ifo_book_update_assets();
		}
	}
);
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ifo_book_update_visible() && is_admin_bar_showing() ) {
			ifo_book_update_assets();
		}
	}
);

// Notice on every admin screen.
add_action(
	'admin_notices',
	static function () {
		if ( ! ifo_book_update_visible() ) {
			return;
		}
		$p       = ifo_book_update_public_state();
		$running = 'running' === $p['state'];
		$pct     = $p['total'] ? (int) round( 100 * $p['done'] / $p['total'] ) : 100;
		?>
		<div class="notice ifo-bu<?php echo $running ? ' is-running' : ' is-done is-dismissible'; ?>" role="status" aria-live="polite">
			<div class="ifo-bu__row">
				<span class="ifo-bu__spinner" aria-hidden="true"></span>
				<p class="ifo-bu__text"><strong class="ifo-bu__title"><?php echo esc_html( $running ? __( 'Updating books', 'ifo' ) : __( 'Books updated', 'ifo' ) ); ?></strong> <span class="ifo-bu__message"><?php echo esc_html( $p['message'] ); ?></span></p>
			</div>
			<div class="ifo-bu__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $pct ); ?>"><span style="width:<?php echo esc_attr( $pct ); ?>%"></span></div>
			<p class="ifo-bu__current"><?php echo $running && $p['current'] ? esc_html__( 'Now:', 'ifo' ) . ' ' . esc_html( $p['current'] ) : ''; ?></p>
		</div>
		<?php
	}
);

// Admin bar item, on the front end too, so the update is visible wherever you are.
add_action(
	'admin_bar_menu',
	static function ( $bar ) {
		if ( ! ifo_book_update_visible() ) {
			return;
		}
		$p       = ifo_book_update_public_state();
		$running = 'running' === $p['state'];
		$bar->add_node(
			array(
				'id'    => 'ifo-book-update',
				'title' => '<span class="ifo-bu__spinner" aria-hidden="true"></span><span class="ifo-bu__label">' . esc_html( $running ? sprintf( '%s %d/%d', __( 'Updating books', 'ifo' ), $p['done'], $p['total'] ) : __( 'Books updated', 'ifo' ) ) . '</span>',
				'href'  => admin_url( 'themes.php?page=ifo-options#content' ),
				'meta'  => array( 'class' => $running ? 'is-running' : 'is-done' ),
			)
		);
	},
	100
);
