<?php
/**
 * Front-end asset delivery and responsive image variants.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Intrinsic dimensions, responsive slots and candidate widths for theme images.
 *
 * @return array
 */
function ifo_performance_images() {
	return array(
		'portrait' => array( 'file' => 'portrait.avif', 'width' => 1600, 'height' => 1098, 'sizes' => '(max-width: 1100px) min(100vw, 640px), min(63.5vw, 920px)', 'variants' => array( 480, 768, 1024 ) ),
		'cutout'   => array( 'file' => 'portrait-cutout.avif', 'width' => 443, 'height' => 538, 'sizes' => '(max-width: 1100px) min(78vw, 420px), min(63.5vw, 920px)', 'variants' => array( 240, 360 ) ),
		'logo'     => array( 'file' => 'logo.webp', 'width' => 480, 'height' => 480, 'sizes' => 'clamp(96px, 16.5vw, 236px)', 'variants' => array( 128, 256, 384 ) ),
	);
}

add_action(
	'after_setup_theme',
	static function () {
		foreach ( array( 160, 320, 480 ) as $width ) {
			add_image_size( 'ifo-cover-' . $width, $width, 0, false );
		}
	}
);

/**
 * Generate smaller files outside public requests. Keep originals and only
 * advertise valid, smaller variants. Run manually with WP-CLI to retry.
 *
 * @return array
 */
function ifo_generate_responsive_assets() {
	$uploads = wp_upload_dir( null, false );
	$variants = array();
	if ( ! empty( $uploads['error'] ) ) {
		return $variants;
	}
	$dir = trailingslashit( $uploads['basedir'] ) . 'ifo-responsive-' . IFO_VERSION;
	if ( ! wp_mkdir_p( $dir ) ) {
		return $variants;
	}
	foreach ( ifo_performance_images() as $key => $image ) {
		$source = IFO_DIR . '/assets/img/' . $image['file'];
		$mime = 'logo' === $key ? 'image/webp' : 'image/avif';
		$ext = pathinfo( $source, PATHINFO_EXTENSION );
		$original_size = wp_filesize( $source );
		foreach ( $image['variants'] as $width ) {
			$dest = trailingslashit( $dir ) . $key . '-' . $width . '.' . $ext;
			$info = is_readable( $dest ) ? wp_getimagesize( $dest ) : false;
			if ( $info && $width === $info[0] && $mime === $info['mime'] && wp_filesize( $dest ) < $original_size ) {
				$variants[ $key ][] = $width;
				continue;
			}
			$editor = wp_get_image_editor( $source );
			if ( is_wp_error( $editor ) || is_wp_error( $editor->resize( $width, null, false ) ) ) {
				continue;
			}
			$editor->set_quality( 75 );
			// Publish only after a successful write and inspection of the file.
			$tmp = trailingslashit( $dir ) . $key . '-' . $width . '-' . wp_generate_uuid4() . '.' . $ext;
			$saved = $editor->save( $tmp, $mime );
			if ( is_wp_error( $saved ) ) {
				wp_delete_file( $tmp );
				continue;
			}
			$info = wp_getimagesize( $saved['path'] );
			if ( $info && $width === $info[0] && $mime === $info['mime'] && wp_filesize( $saved['path'] ) < $original_size ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic move within the same local uploads directory.
				if ( rename( $saved['path'], $dest ) ) {
					$variants[ $key ][] = $width;
				}
			}
			wp_delete_file( $saved['path'] );
		}
	}
	update_option( 'ifo_responsive_assets', array( 'version' => IFO_VERSION, 'variants' => $variants ), false );
	return $variants;
}

add_action(
	'admin_init',
	static function () {
		if ( ! current_user_can( 'edit_theme_options' ) || wp_doing_ajax() || ! ifo_opt( 'perf_responsive' ) ) {
			return;
		}
		// Only one request per site and release claims the generation job.
		$attempt = 'ifo_responsive_attempt_' . str_replace( '.', '_', IFO_VERSION );
		if ( add_option( $attempt, 1, '', false ) ) {
			ifo_generate_responsive_assets();
		}
	}
);

/**
 * Build the same source and srcset for rendering and preload.
 *
 * @param string $key Known image key.
 * @return array
 */
function ifo_bundled_image_attributes( $key ) {
	$image = ifo_performance_images()[ $key ];
	$attrs = array(
		'src'    => add_query_arg( 'ver', IFO_VERSION, IFO_URI . '/assets/img/' . $image['file'] ),
		'width'  => $image['width'],
		'height' => $image['height'],
	);
	$map = get_option( 'ifo_responsive_assets', array() );
	if ( ! ifo_opt( 'perf_responsive' ) || ! isset( $map['version'], $map['variants'][ $key ] ) || IFO_VERSION !== $map['version'] ) {
		return $attrs;
	}
	$uploads = wp_upload_dir( null, false );
	if ( ! empty( $uploads['error'] ) ) {
		return $attrs;
	}
	$folder = 'ifo-responsive-' . IFO_VERSION . '/';
	$srcset = array();
	foreach ( array_intersect( $image['variants'], (array) $map['variants'][ $key ] ) as $width ) {
		$file = $key . '-' . $width . '.' . pathinfo( $image['file'], PATHINFO_EXTENSION );
		if ( is_readable( trailingslashit( $uploads['basedir'] ) . $folder . $file ) ) {
			$srcset[] = esc_url_raw( trailingslashit( $uploads['baseurl'] ) . $folder . $file ) . ' ' . $width . 'w';
		}
	}
	if ( $srcset ) {
		$srcset[] = esc_url_raw( $attrs['src'] ) . ' ' . $image['width'] . 'w';
		$attrs['srcset'] = implode( ', ', $srcset );
		$attrs['sizes']  = $image['sizes'];
	}
	return $attrs;
}

/**
 * Render image attributes provided by the trusted theme helpers.
 *
 * @param array $attrs Image attributes.
 * @return string
 */
function ifo_image_markup( $attrs ) {
	$html = '<img';
	foreach ( $attrs as $name => $value ) {
		$html .= ' ' . esc_attr( $name ) . '="' . ( 'src' === $name ? esc_url( $value ) : esc_attr( $value ) ) . '"';
	}
	return $html . ' />';
}

/**
 * Render the configured portrait, preserving the image alternative text.
 *
 * @param array $options Theme options.
 * @param bool  $cutout Whether the cutout style is active.
 * @return string
 */
function ifo_render_responsive_portrait( $options, $cutout ) {
	$key = $cutout ? 'cutout' : 'portrait';
	/* translators: %s: name. */
	$attrs = array( 'alt' => sprintf( __( 'Portrait of %s', 'ifo' ), $options['hero_name'] ), 'loading' => 'eager', 'fetchpriority' => is_front_page() ? 'high' : 'auto', 'decoding' => 'async' );
	if ( ! empty( $options['portrait_id'] ) ) {
		$custom = wp_get_attachment_image( (int) $options['portrait_id'], 'full', false, array_merge( $attrs, array( 'sizes' => ifo_performance_images()['portrait']['sizes'] ) ) );
		if ( $custom ) {
			return $custom;
		}
	}
	return ifo_image_markup( array_merge( ifo_bundled_image_attributes( $key ), $attrs ) );
}

/**
 * Render the header or footer logo, including custom media attachments.
 *
 * @param bool $footer Whether this is the footer logo.
 * @return string
 */
function ifo_render_responsive_logo( $footer ) {
	$sizes = $footer ? 'clamp(110px, 11vw, 160px)' : ifo_performance_images()['logo']['sizes'];
	$attrs = array( 'alt' => get_bloginfo( 'name' ), 'loading' => $footer ? 'lazy' : 'eager', 'decoding' => 'async' );
	if ( ! $footer ) {
		$attrs['class'] = 'ifo-brand__logo';
	}
	$id = (int) ifo_opt( 'logo_id' );
	if ( $id ) {
		$custom = wp_get_attachment_image( $id, 'medium', false, array_merge( $attrs, array( 'sizes' => $sizes ) ) );
		if ( $custom ) {
			return $custom;
		}
	}
	$image = ifo_bundled_image_attributes( 'logo' );
	if ( isset( $image['srcset'] ) ) {
		$image['sizes'] = $sizes;
	}
	return ifo_image_markup( array_merge( $image, $attrs ) );
}

/**
 * Smaller covers for the catalogue; preserve WordPress's attachment fallback.
 *
 * @param WP_Post $book Book post.
 * @param bool    $home Whether the image is in the homepage grid.
 * @return string
 */
function ifo_cover_thumbnail( $book, $home ) {
	$attrs = array( 'loading' => 'lazy', 'decoding' => 'async' );
	if ( $home ) {
		$attrs['alt'] = '';
	}
	$size = 'medium';
	if ( ifo_opt( 'perf_responsive' ) ) {
		$id = get_post_thumbnail_id( $book );
		if ( $id && image_get_intermediate_size( $id, 'ifo-cover-320' ) ) {
			$size = 'ifo-cover-320';
		}
		if ( $home ) {
			$attrs['sizes'] = '(max-width: 599px) 42vw, (max-width: 1100px) 28vw, (max-width: 1384px) 16vw, 210px';
		}
	}
	return get_the_post_thumbnail( $book, $size, $attrs );
}

/**
 * Only the stock homepage and its stock header/footer may use the reduced CSS.
 * Saved Site Editor changes and previews retain the complete styles.
 *
 * @return bool
 */
function ifo_stock_homepage() {
	if ( is_admin() || ! is_front_page() || is_preview() || is_customize_preview() || ! wp_is_block_theme() ) {
		return false;
	}
	foreach ( array( 'front-page' => 'wp_template', 'header' => 'wp_template_part', 'footer' => 'wp_template_part' ) as $slug => $type ) {
		$template = get_block_template( get_stylesheet() . '//' . $slug, $type );
		if ( ! $template || 'theme' !== $template->source || ! empty( $template->wp_id ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Choose an existing stylesheet; never leave a page unstyled.
 *
 * @return string
 */
function ifo_stylesheet_filename() {
	if ( is_admin() || ! ifo_opt( 'perf_min_css' ) ) {
		return 'ifo.css';
	}
	if ( ifo_opt( 'perf_home_css' ) && ifo_stock_homepage() && is_readable( IFO_DIR . '/css/ifo-home.min.css' ) ) {
		return 'ifo-home.min.css';
	}
	return is_readable( IFO_DIR . '/css/ifo.min.css' ) ? 'ifo.min.css' : 'ifo.css';
}

add_filter(
	'wp_preload_resources',
	static function ( $resources ) {
		if ( ! ifo_stock_homepage() ) {
			return $resources;
		}
		$options = ifo_options();
		if ( ifo_opt( 'perf_preload_hero' ) && empty( $options['portrait_id'] ) ) {
			$attrs = ifo_bundled_image_attributes( 'cutout' === $options['hero_portrait'] ? 'cutout' : 'portrait' );
			$preload = array( 'as' => 'image', 'fetchpriority' => 'high' );
			if ( isset( $attrs['srcset'] ) ) {
				// No href: avoid downloading the original as well as the selected candidate.
				$preload['imagesrcset'] = $attrs['srcset'];
				$preload['imagesizes']  = $attrs['sizes'];
			} else {
				$preload['href'] = $attrs['src'];
			}
			$resources[] = $preload;
		}
		if ( ifo_opt( 'perf_preload_font' ) ) {
			$resources[] = array(
				'href'        => IFO_URI . '/assets/fonts/montserrat-latin-wght-normal.woff2',
				'as'          => 'font',
				'type'        => 'font/woff2',
				'crossorigin' => 'anonymous',
			);
		}
		return $resources;
	}
);
