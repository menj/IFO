<?php
/**
 * Google's SEO Starter Guide, applied to every page.
 *
 * What the guide asks for and where it is done:
 * - unique, accurate page titles: chapters are titled "Chapter — Book";
 * - a unique description on every page: inc/meta.php, plus the fallback here;
 * - one version of each URL: canonical links (inc/meta.php);
 * - breadcrumb lists: the Breadcrumbs block, in the header;
 * - an HTML site map page (the Site Map block) next to the core XML sitemap;
 * - a useful 404 page that returns a 404 and is not indexed;
 * - descriptive anchor text: "Continue reading" links carry the post's title;
 * - search-result pages kept out of the index and out of crawling (robots.txt);
 * - alt text on images.
 *
 * Rank Math, when active, has the say: the theme fills a field only when Rank
 * Math has nothing for it, and adds what Rank Math does not offer. Other SEO
 * plugins are left alone entirely.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/** Whether Rank Math is active. */
function ifo_seo_rm() {
	return defined( 'RANK_MATH_VERSION' );
}

/** Whether the theme writes the page's SEO tags (no SEO plugin is active). */
function ifo_seo_theme_owns() {
	return ! ifo_meta_has_seo_plugin();
}

/* --------------------------------------------------------------------------
 * Titles
 * ----------------------------------------------------------------------- */

// Chapters would all be "Introduction", "Preface" …: name the book as well.
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( ifo_seo_theme_owns() && is_singular( 'ifo_book' ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && $post->post_parent ) {
				$parts['title'] = get_the_title( $post ) . ' — ' . get_the_title( $post->post_parent );
			}
		}
		return $parts;
	},
	20
);

// Rank Math: only when the chapter has no Rank Math title of its own.
add_filter(
	'rank_math/frontend/title',
	static function ( $title ) {
		if ( ! is_singular( 'ifo_book' ) ) {
			return $title;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || ! $post->post_parent || '' !== trim( (string) get_post_meta( $post->ID, 'rank_math_title', true ) ) ) {
			return $title;
		}
		$own = get_the_title( $post );
		$at  = '' === $own ? false : strpos( (string) $title, $own );
		return false === $at ? $title : substr_replace( $title, $own . ' — ' . get_the_title( $post->post_parent ), $at, strlen( $own ) );
	}
);

/* --------------------------------------------------------------------------
 * Descriptions: Rank Math first, the theme's own when Rank Math has none.
 * ----------------------------------------------------------------------- */

add_filter(
	'rank_math/frontend/description',
	static function ( $description ) {
		if ( '' !== trim( (string) $description ) ) {
			return $description;
		}
		$own = ifo_meta_final_description();
		return '' !== $own ? $own : $description;
	}
);

/* --------------------------------------------------------------------------
 * Robots: search results and the 404 page stay out of the index.
 * ----------------------------------------------------------------------- */

add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( ! ifo_seo_theme_owns() ) {
			return $robots; // Rank Math has its own settings for these pages.
		}
		if ( is_search() ) {
			unset( $robots['max-image-preview'] );
			$robots['noindex'] = true;
			$robots['follow']  = true;
		} elseif ( is_404() ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}
);

/** Whether the owner has written robots.txt in Rank Math. */
function ifo_seo_rm_robots_custom() {
	$general = get_option( 'rank-math-options-general' );
	return is_array( $general ) && ! empty( $general['robots_txt_content'] );
}

// robots.txt: crawlers have no use for search-result pages.
add_filter(
	'robots_txt',
	static function ( $output, $public ) {
		if ( ! $public || ( ifo_meta_has_seo_plugin() && ( ! ifo_seo_rm() || ifo_seo_rm_robots_custom() ) ) ) {
			return $output;
		}
		$base  = function_exists( 'ifo_search_base' ) ? ifo_search_base() : '';
		$lines = array( 'Disallow: /?s=', 'Disallow: /*?s=', 'Disallow: /' . ( '' !== $base ? $base : 'search' ) . '/' );
		$block = implode( "\n", $lines ) . "\n";
		$new   = preg_replace( '/^User-agent: \*\R/m', '$0' . $block, (string) $output, 1, $count );
		return $count ? $new : $output . "\nUser-agent: *\n" . $block;
	},
	5,
	2
);

/* --------------------------------------------------------------------------
 * Anchor text: no bare "Continue reading".
 * ----------------------------------------------------------------------- */

add_filter(
	'render_block_core/post-excerpt',
	static function ( $html, $block ) {
		$id = isset( $block['context']['postId'] ) ? (int) $block['context']['postId'] : (int) get_the_ID();
		if ( ! $id || false === strpos( $html, 'wp-block-post-excerpt__more-link' ) ) {
			return $html;
		}
		$title = wp_strip_all_tags( get_the_title( $id ) );
		return preg_replace(
			'~(<a\b[^>]*wp-block-post-excerpt__more-link[^>]*>)(.*?)(</a>)~s',
			'$1$2<span class="screen-reader-text">: ' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), esc_html( $title ) ) . '</span>$3',
			$html,
			1
		);
	},
	10,
	2
);

/* --------------------------------------------------------------------------
 * Breadcrumbs
 * ----------------------------------------------------------------------- */

/** Whether Rank Math's own breadcrumbs are switched on. */
function ifo_seo_rm_breadcrumbs() {
	return function_exists( 'rank_math_the_breadcrumbs' ) && class_exists( '\\RankMath\\Helper' ) && \RankMath\Helper::get_settings( 'general.breadcrumbs' );
}

/** The breadcrumb list: Rank Math's when it is on, otherwise the theme's. */
function ifo_render_breadcrumbs() {
	// Books and chapters draw their own trail above the title.
	if ( is_front_page() || is_404() || is_singular( 'ifo_book' ) ) {
		return '';
	}
	if ( ifo_seo_rm_breadcrumbs() ) {
		ob_start();
		rank_math_the_breadcrumbs();
		$rm = trim( (string) ob_get_clean() );
		if ( '' !== $rm ) {
			return '<div ' . ifo_wrap( 'ifo-crumbs ifo-crumbs--rm' ) . '>' . $rm . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	if ( ! function_exists( 'ifo_schema_trail' ) ) {
		return '';
	}
	$trail = ifo_schema_trail();
	if ( count( $trail ) < 2 ) {
		return '';
	}
	$last  = count( $trail ) - 1;
	$items = '';
	foreach ( array_values( $trail ) as $i => $crumb ) {
		$name = 0 === $i ? __( 'Home', 'ifo' ) : wp_strip_all_tags( (string) $crumb[0] );
		if ( $i === $last ) {
			$items .= '<li aria-current="page">' . esc_html( $name ) . '</li>';
		} else {
			$items .= '<li><a href="' . esc_url( (string) $crumb[1] ) . '">' . esc_html( $name ) . '</a></li>';
		}
	}
	return '<nav ' . ifo_wrap( 'ifo-crumbs' ) . ' aria-label="' . esc_attr__( 'Breadcrumb', 'ifo' ) . '"><ol>' . $items . '</ol></nav>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/* --------------------------------------------------------------------------
 * HTML site map
 * ----------------------------------------------------------------------- */

/**
 * A list of links to posts.
 *
 * @param WP_Post[] $posts   Posts.
 * @param string    $class   List class.
 * @return string
 */
function ifo_site_map_list( $posts, $class = '' ) {
	$out = '';
	foreach ( $posts as $p ) {
		$out .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</a></li>';
	}
	return '' === $out ? '' : '<ul class="ifo-sitemap__list ' . esc_attr( $class ) . '">' . $out . '</ul>';
}

/**
 * One section: a heading with its count, then the content.
 *
 * @param string $id      Anchor.
 * @param string $title   Heading.
 * @param string $url     Heading link, or ''.
 * @param int    $count   Number of entries.
 * @param string $content Section body.
 * @return string
 */
function ifo_site_map_section( $id, $title, $url, $count, $content ) {
	$name = '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title );
	return '<section class="ifo-sitemap__section" id="' . esc_attr( $id ) . '"><h2 class="ifo-sitemap__heading">' . $name . '<span class="ifo-sitemap__count">' . (int) $count . '</span></h2>' . $content . '</section>';
}

/** The site map: books and their chapters, theses, then articles by subject, then pages. */
function ifo_site_map_html() {
	$args  = array(
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'update_post_meta_cache' => false,
	);
	$order = array( 'menu_order' => 'ASC', 'title' => 'ASC' );
	$roots = get_posts( $args + array( 'post_type' => 'ifo_book', 'post_parent' => 0, 'orderby' => $order ) );
	$kids  = array();
	if ( $roots ) {
		$all = get_posts( $args + array( 'post_type' => 'ifo_book', 'post_parent__in' => wp_list_pluck( $roots, 'ID' ), 'orderby' => $order ) );
		foreach ( $all as $chapter ) {
			$kids[ $chapter->post_parent ][] = $chapter;
		}
	}
	$shelves = array(
		'books'  => array( __( 'Books', 'ifo' ), (string) get_post_type_archive_link( 'ifo_book' ), array() ),
		'theses' => array( __( 'Theses', 'ifo' ), home_url( '/theses/' ), array() ),
	);
	foreach ( $roots as $root ) {
		$shelves[ function_exists( 'ifo_is_thesis' ) && ifo_is_thesis( $root ) ? 'theses' : 'books' ][2][] = $root;
	}
	$sections = array();
	foreach ( $shelves as $key => $shelf ) {
		if ( ! $shelf[2] ) {
			continue;
		}
		$cards = '';
		foreach ( $shelf[2] as $root ) {
			$chapters = $kids[ $root->ID ] ?? array();
			$cards   .= '<article class="ifo-sitemap__card"><h3 class="ifo-sitemap__card-title"><a href="' . esc_url( get_permalink( $root ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $root ) ) ) . '</a></h3>';
			if ( $chapters ) {
				$cards .= '<p class="ifo-sitemap__card-meta">' . esc_html( sprintf( /* translators: %d: chapters */ _n( '%d chapter', '%d chapters', count( $chapters ), 'ifo' ), count( $chapters ) ) ) . '</p>' . ifo_site_map_list( $chapters, 'ifo-sitemap__chapters' );
			}
			$cards .= '</article>';
		}
		$sections[] = array( $key, $shelf[0], $shelf[1], count( $shelf[2] ), '<div class="ifo-sitemap__cards">' . $cards . '</div>' );
	}
	foreach ( get_categories( array( 'parent' => 0, 'hide_empty' => true ) ) as $cat ) {
		$posts = get_posts( $args + array( 'post_type' => 'post', 'cat' => $cat->term_id, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( $posts ) {
			$sections[] = array( 'cat-' . $cat->slug, $cat->name, get_category_link( $cat ), count( $posts ), ifo_site_map_list( $posts, 'ifo-sitemap__columns' ) );
		}
	}
	$pages = get_pages( array( 'sort_column' => 'post_title' ) );
	if ( $pages ) {
		$sections[] = array( 'pages', __( 'Pages', 'ifo' ), '', count( $pages ), ifo_site_map_list( $pages, 'ifo-sitemap__columns' ) );
	}

	$jump = '';
	$body = '';
	foreach ( $sections as $sec ) {
		$jump .= '<li><a href="#' . esc_attr( $sec[0] ) . '">' . esc_html( $sec[1] ) . '</a></li>';
		$body .= ifo_site_map_section( $sec[0], $sec[1], $sec[2], $sec[3], $sec[4] );
	}
	return '<nav class="ifo-sitemap__jump" aria-label="' . esc_attr__( 'Site map sections', 'ifo' ) . '"><ul>' . $jump . '</ul></nav>' . $body;
}

/** The Site Map block. */
function ifo_render_site_map() {
	$html = get_transient( 'ifo_site_map_2' );
	if ( false === $html ) {
		$html = ifo_site_map_html();
		set_transient( 'ifo_site_map_2', $html, DAY_IN_SECONDS );
	}
	return '<div ' . ifo_wrap( 'ifo-sitemap' ) . '>' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

// The map follows the content.
foreach ( array( 'save_post', 'deleted_post', 'edited_term', 'created_term', 'delete_term' ) as $ifo_hook ) {
	add_action(
		$ifo_hook,
		static function () {
			delete_transient( 'ifo_site_map_2' );
		}
	);
}

// Create the Site Map page once, unless the owner already has a page at /sitemap/.
add_action(
	'admin_init',
	static function () {
		if ( ! current_user_can( 'publish_pages' ) || get_option( 'ifo_site_map_page' ) ) {
			return;
		}
		update_option( 'ifo_site_map_page', 1, false );
		if ( get_page_by_path( 'sitemap' ) ) {
			return;
		}
		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Site Map', 'ifo' ),
				'post_name'    => 'sitemap',
				'post_content' => '<!-- wp:ifo/site-map /-->',
			)
		);
	},
	30
);

/* --------------------------------------------------------------------------
 * Images
 * ----------------------------------------------------------------------- */

// The same rule for every image: when the library has no alt text for a
// featured image, the post's own title stands in.
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr, $attachment ) {
		if ( '' !== trim( (string) ( $attr['alt'] ?? '' ) ) || ! is_singular() ) {
			return $attr;
		}
		$id = get_queried_object_id();
		if ( (int) get_post_thumbnail_id( $id ) === (int) $attachment->ID ) {
			$attr['alt'] = wp_strip_all_tags( get_the_title( $id ) );
		}
		return $attr;
	},
	20,
	2
);
