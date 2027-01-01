<?php
/**
 * Books on display: the Books tab of IFO Options, with two switches per book.
 *
 * "On the site" uses the same flag as the Unlisted box in the editor, so a book
 * has one state wherever it is changed: hidden from lists, search and sitemaps,
 * still open at its own address. "Front page" only affects the works grid.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Flag of a book left off the front page's works grid. */
const IFO_BOOK_FRONT_OFF = '_ifo_front_off';

/**
 * Published books and theses, hidden ones included, oldest first.
 *
 * @return WP_Post[]
 */
function ifo_display_books() {
	$books = get_posts(
		array(
			'post_type'            => 'ifo_book',
			'post_parent'          => 0,
			'post_status'          => 'publish',
			'numberposts'          => -1,
			'ifo_include_unlisted' => true,
		)
	);
	$year = static function ( $book ) {
		$y = (int) get_post_meta( $book->ID, 'ifo_book_year', true );
		return $y > 0 ? $y : PHP_INT_MAX;
	};
	usort(
		$books,
		static function ( $a, $b ) use ( $year ) {
			return array( $year( $a ), $a->menu_order ) <=> array( $year( $b ), $b->menu_order );
		}
	);
	return $books;
}

/**
 * Save the switches of the Books tab. Only books listed in the form change.
 *
 * @param mixed $rows Book ID => array( 'site' => 1, 'front' => 1 ), unchecked keys absent.
 */
function ifo_save_book_display( $rows ) {
	if ( ! is_array( $rows ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	foreach ( $rows as $id => $row ) {
		$id = absint( $id );
		if ( ! $id || ! is_array( $row ) || 'ifo_book' !== get_post_type( $id ) || wp_get_post_parent_id( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		foreach ( array( 'site' => '_ifo_unlisted', 'front' => IFO_BOOK_FRONT_OFF ) as $key => $meta ) {
			$off = empty( $row[ $key ] );
			if ( (bool) get_post_meta( $id, $meta, true ) === $off ) {
				continue;
			}
			if ( $off ) {
				update_post_meta( $id, $meta, 1 );
			} else {
				delete_post_meta( $id, $meta );
			}
		}
	}
}

/** The Books tab. */
function ifo_render_book_display() {
	$groups = array(
		array( __( 'Theses', 'ifo' ), array() ),
		array( __( 'Published works', 'ifo' ), array() ),
	);
	foreach ( ifo_display_books() as $book ) {
		$groups[ ifo_is_thesis( $book ) ? 0 : 1 ][1][] = $book;
	}
	if ( ! $groups[0][1] && ! $groups[1][1] ) {
		echo '<p class="ifo-note">' . esc_html__( 'No books yet. Import them from the Content tab.', 'ifo' ) . '</p>';
		return;
	}
	?>
	<p class="ifo-note">
		<?php esc_html_e( '“On the site” off hides a book and its chapters from the Books and Theses pages, the front page, search and sitemaps, and asks search engines not to index them. Nothing is deleted, and direct links still open. “Front page” off removes a book from the front page only.', 'ifo' ); ?>
		<?php if ( ! ifo_feature_opt( 'ul_enabled' ) ) : ?>
			<strong><?php esc_html_e( 'Unlisted posts are switched off in this theme, so “On the site” has no effect until they are on again.', 'ifo' ); ?></strong>
		<?php endif; ?>
	</p>
	<?php
	foreach ( $groups as $group ) :
		if ( ! $group[1] ) {
			continue;
		}
		?>
		<div class="ifo-books__head">
			<h2 class="ifo-panel__title"><?php echo esc_html( $group[0] ); ?></h2>
			<span aria-hidden="true"><?php esc_html_e( 'On the site', 'ifo' ); ?></span>
			<span aria-hidden="true"><?php esc_html_e( 'Front page', 'ifo' ); ?></span>
		</div>
		<ul class="ifo-books">
			<?php
			foreach ( $group[1] as $book ) :
				$title = get_the_title( $book );
				$year  = (string) get_post_meta( $book->ID, 'ifo_book_year', true );
				$cover = get_the_post_thumbnail( $book, 'medium', array( 'alt' => '', 'loading' => 'lazy' ) );
				?>
				<li class="ifo-books__row">
					<span class="ifo-books__cover"><?php echo $cover; // phpcs:ignore WordPress.Security.EscapeOutput -- Core thumbnail markup. ?></span>
					<span class="ifo-books__title"><a href="<?php echo esc_url( get_edit_post_link( $book ) ); ?>"><?php echo esc_html( $title ); ?></a><small><?php echo esc_html( $year ); ?></small></span>
					<?php
					$switches = array(
						/* translators: %s: book title */
						'site'  => array( '_ifo_unlisted', __( '%s: on the site', 'ifo' ), __( 'On the site', 'ifo' ) ),
						/* translators: %s: book title */
						'front' => array( IFO_BOOK_FRONT_OFF, __( '%s: on the front page', 'ifo' ), __( 'Front page', 'ifo' ) ),
					);
					printf( '<input type="hidden" name="ifo_options[book_display][%d][id]" value="1" />', (int) $book->ID );
					foreach ( $switches as $key => $switch ) {
						printf(
							'<label class="ifo-switch ifo-books__%1$s"><span class="ifo-books__label" aria-hidden="true">%5$s</span><input type="checkbox" name="ifo_options[book_display][%2$d][%1$s]" value="1" aria-label="%3$s" %4$s /><span class="ifo-switch__track" aria-hidden="true"></span></label>',
							esc_attr( $key ),
							(int) $book->ID,
							esc_attr( sprintf( $switch[1], $title ) ),
							checked( (bool) get_post_meta( $book->ID, $switch[0], true ), false, false ),
							esc_html( $switch[2] )
						);
					}
					?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	endforeach;
}

/**
 * One-time change (1.31.0): sharper covers for Al Tawhid and Christian Ethics.
 * Posts and books still using the theme's earlier picture take the new one; a
 * cover the owner chose is kept, and the earlier files stay in the library.
 */
function ifo_covers_upgrade_once() {
	if ( wp_doing_ajax() || get_option( 'ifo_covers_131' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$seed = ifo_seed_data();
	if ( is_wp_error( $seed ) ) {
		return;
	}
	foreach ( (array) $seed['media'] as $item ) {
		if ( ! in_array( $item['file'], array( 'al-tawhid-cover.webp', 'christian-ethics-book-cover.webp' ), true ) ) {
			continue;
		}
		$old = array_filter( array_map( 'ifo_seed_find_attachment', $item['aliases'] ) );
		if ( ! $old ) {
			continue;
		}
		$users = get_posts(
			array(
				'post_type'            => array( 'post', 'page', 'ifo_book' ),
				'post_status'          => 'any',
				'numberposts'          => -1,
				'fields'               => 'ids',
				'ifo_include_unlisted' => true,
				'meta_query'           => array( array( 'key' => '_thumbnail_id', 'value' => $old, 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( ! $users ) {
			continue;
		}
		$report = array( 'media' => 0, 'errors' => array() );
		$map    = ifo_seed_media( array( $item ), $report );
		if ( empty( $map[ $item['file'] ] ) ) {
			return; // Uploads not writable: try again on the next visit.
		}
		foreach ( $users as $id ) {
			set_post_thumbnail( $id, $map[ $item['file'] ]['id'] );
		}
	}
	update_option( 'ifo_covers_131', 1, true );
}
add_action( 'admin_init', 'ifo_covers_upgrade_once' );

/**
 * One-time repair (1.31.1): books imported before their cover was bundled were
 * left without one. Fill in the missing covers; a cover already set is kept.
 */
function ifo_covers_fill_once() {
	if ( wp_doing_ajax() || get_option( 'ifo_covers_1311' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$seed = ifo_seed_data();
	if ( is_wp_error( $seed ) ) {
		return;
	}
	$media = array_column( (array) $seed['media'], null, 'file' );
	foreach ( (array) $seed['books'] as $book ) {
		$item = $media[ $book['featured'] ?? '' ] ?? null;
		$id   = $item ? ifo_seed_find( 'ifo_book', $book['slug'], 0 ) : 0;
		if ( ! $id || get_post_thumbnail_id( $id ) ) {
			continue;
		}
		$report = array( 'media' => 0, 'errors' => array() );
		$map    = ifo_seed_media( array( $item ), $report );
		if ( empty( $map[ $item['file'] ] ) ) {
			return; // Uploads not writable: try again on the next visit.
		}
		set_post_thumbnail( $id, $map[ $item['file'] ]['id'] );
	}
	update_option( 'ifo_covers_1311', 1, true );
}
add_action( 'admin_init', 'ifo_covers_fill_once', 11 );
