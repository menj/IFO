<?php
/**
 * Appearance → IFO Options: tabbed settings screen.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		register_setting(
			'ifo_options_group',
			'ifo_options',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'ifo_sanitize_options',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_menu',
	static function () {
		$hook = add_theme_page(
			__( 'IFO Options', 'ifo' ),
			__( 'IFO Options', 'ifo' ),
			'edit_theme_options',
			'ifo-options',
			'ifo_render_options_page'
		);
		add_action(
			'admin_enqueue_scripts',
			static function ( $current ) use ( $hook ) {
				if ( $current !== $hook ) {
					return;
				}
				wp_enqueue_media();
				wp_enqueue_style( 'wp-color-picker' );
				wp_enqueue_style( 'ifo-admin', IFO_URI . '/css/admin.css', array(), IFO_VERSION );
				wp_enqueue_script( 'ifo-admin', IFO_URI . '/js/admin.js', array( 'jquery', 'wp-color-picker' ), IFO_VERSION, true );
				$presets = array();
				foreach ( ifo_colour_presets() as $key => $p ) {
					$presets[ $key ] = $p['colours'];
				}
				wp_localize_script(
					'ifo-admin',
					'ifoAdmin',
					array(
						'presets' => $presets,
						'i18n'    => array(
							'choose' => __( 'Choose image', 'ifo' ),
							'use'    => __( 'Use this image', 'ifo' ),
						),
					)
				);
			}
		);
	}
);

// Quick link from the Themes screen.
add_filter(
	'theme_action_links',
	static function ( $actions, $theme ) {
		if ( $theme instanceof WP_Theme && get_stylesheet() === $theme->get_stylesheet() && current_user_can( 'edit_theme_options' ) ) {
			$actions['ifo-options'] = '<a href="' . esc_url( admin_url( 'themes.php?page=ifo-options' ) ) . '">' . esc_html__( 'IFO Options', 'ifo' ) . '</a>';
		}
		return $actions;
	},
	10,
	2
);

/* --------------------------------------------------------------------------
 * Field helpers
 * ----------------------------------------------------------------------- */

/**
 * Open a field row.
 *
 * @param string $label Label.
 * @param string $for   Input id.
 * @param string $help  Help text.
 */
function ifo_row_open( $label, $for = '', $help = '' ) {
	echo '<div class="ifo-field">';
	echo '<div class="ifo-field__label">';
	if ( $for ) {
		echo '<label for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>';
	} else {
		echo '<span>' . esc_html( $label ) . '</span>';
	}
	if ( $help ) {
		echo '<p class="ifo-field__help">' . wp_kses( $help, array( 'code' => array(), 'strong' => array(), 'a' => array( 'href' => true ) ) ) . '</p>';
	}
	echo '</div><div class="ifo-field__control">';
}

/** Close a field row. */
function ifo_row_close() {
	echo '</div></div>';
}

/**
 * Text input.
 *
 * @param string $key   Option key.
 * @param string $label Label.
 * @param string $help  Help.
 * @param string $type  Input type.
 * @param array  $attrs Extra attributes.
 */
function ifo_text( $key, $label, $help = '', $type = 'text', $attrs = array() ) {
	$id = 'ifo-' . str_replace( '_', '-', $key );
	ifo_row_open( $label, $id, $help );
	$extra = '';
	foreach ( $attrs as $a => $v ) {
		$extra .= ' ' . esc_attr( $a ) . '="' . esc_attr( $v ) . '"';
	}
	printf(
		'<input type="%1$s" id="%2$s" name="ifo_options[%3$s]" value="%4$s" class="ifo-input"%5$s />',
		esc_attr( $type ),
		esc_attr( $id ),
		esc_attr( $key ),
		esc_attr( (string) ifo_opt( $key ) ),
		$extra // phpcs:ignore WordPress.Security.EscapeOutput
	);
	ifo_row_close();
}

/**
 * Textarea.
 *
 * @param string $key   Option key.
 * @param string $label Label.
 * @param string $help  Help.
 * @param int    $rows  Rows.
 * @param array  $attrs Extra attributes.
 */
function ifo_textarea( $key, $label, $help = '', $rows = 3, $attrs = array() ) {
	$id = 'ifo-' . str_replace( '_', '-', $key );
	ifo_row_open( $label, $id, $help );
	$extra = '';
	foreach ( $attrs as $a => $v ) {
		$extra .= ' ' . esc_attr( $a ) . '="' . esc_attr( $v ) . '"';
	}
	printf(
		'<textarea id="%1$s" name="ifo_options[%2$s]" rows="%3$d" class="ifo-input"%5$s>%4$s</textarea>',
		esc_attr( $id ),
		esc_attr( $key ),
		(int) $rows,
		esc_textarea( (string) ifo_opt( $key ) ),
		$extra // phpcs:ignore WordPress.Security.EscapeOutput
	);
	ifo_row_close();
}

/**
 * Toggle switch.
 *
 * @param string $key   Option key.
 * @param string $label Label.
 * @param string $help  Help.
 */
function ifo_toggle( $key, $label, $help = '' ) {
	$id = 'ifo-' . str_replace( '_', '-', $key );
	ifo_row_open( $label, $id, $help );
	printf(
		'<label class="ifo-switch"><input type="checkbox" id="%1$s" name="ifo_options[%2$s]" value="1" %3$s /><span class="ifo-switch__track" aria-hidden="true"></span></label>',
		esc_attr( $id ),
		esc_attr( $key ),
		checked( (int) ifo_opt( $key ), 1, false )
	);
	ifo_row_close();
}

/**
 * Media picker storing an attachment ID.
 *
 * @param string $key      Option key.
 * @param string $label    Label.
 * @param string $help     Help.
 * @param string $fallback Default image URL for the preview.
 */
function ifo_media( $key, $label, $help, $fallback ) {
	$id  = (int) ifo_opt( $key );
	$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
	ifo_row_open( $label, '', $help );
	printf(
		'<div class="ifo-media" data-fallback="%1$s">
			<div class="ifo-media__preview"><img src="%2$s" alt="" /></div>
			<input type="hidden" name="ifo_options[%3$s]" value="%4$d" class="ifo-media__id" />
			<div class="ifo-media__actions">
				<button type="button" class="button ifo-media__choose">%5$s</button>
				<button type="button" class="button-link ifo-media__reset"%7$s>%6$s</button>
			</div>
		</div>',
		esc_url( $fallback ),
		esc_url( $url ? $url : $fallback ),
		esc_attr( $key ),
		(int) $id,
		esc_html__( 'Choose image', 'ifo' ),
		esc_html__( 'Use the default', 'ifo' ),
		$id ? '' : ' hidden'
	);
	ifo_row_close();
}

/* --------------------------------------------------------------------------
 * Page
 * ----------------------------------------------------------------------- */

/** Render the options screen. */
function ifo_render_options_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$tabs = array(
		'general'  => __( 'General', 'ifo' ),
		'front'    => __( 'Front Page', 'ifo' ),
		'books'    => __( 'Books', 'ifo' ),
		'footer'   => __( 'Footer', 'ifo' ),
		'colours'  => __( 'Colours', 'ifo' ),
		'authors'  => __( 'Authors & Posts', 'ifo' ),
		'typography' => __( 'Typography', 'ifo' ),
		'reading'  => __( 'Reading Tools', 'ifo' ),
		'performance' => __( 'Performance', 'ifo' ),
		'security' => __( 'Security', 'ifo' ),
		'schema'   => __( 'Structured Data', 'ifo' ),
		'legacy'   => __( 'Legacy Content', 'ifo' ),
		'content'  => __( 'Content', 'ifo' ),
	);
	$o = ifo_options();
	?>
	<div class="wrap ifo-admin">
		<header class="ifo-admin__head">
			<img src="<?php echo esc_url( ifo_logo_url() ); ?>" width="48" height="48" alt="" />
			<div>
				<h1><?php esc_html_e( 'IFO Options', 'ifo' ); ?></h1>
				<p><?php echo esc_html( sprintf( /* translators: %s: version */ __( 'Ismail Faruqi Online theme %s', 'ifo' ), IFO_VERSION ) ); ?></p>
			</div>
		</header>

		<?php settings_errors(); ?>

		<form method="post" action="options.php" class="ifo-admin__form">
			<?php settings_fields( 'ifo_options_group' ); ?>
			<input type="hidden" name="ifo_options[_ifo_features_form]" value="1" />

			<nav class="ifo-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Option groups', 'ifo' ); ?>">
				<?php
				$first = true;
				foreach ( $tabs as $slug => $label ) :
					?>
					<button type="button" role="tab" class="ifo-tabs__tab" id="ifo-tab-<?php echo esc_attr( $slug ); ?>" aria-controls="ifo-panel-<?php echo esc_attr( $slug ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-tab="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php
					$first = false;
				endforeach;
				?>
			</nav>

			<?php /* ---------------- General ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-general" aria-labelledby="ifo-tab-general">
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Header', 'ifo' ); ?></h2>
				<?php
				ifo_media( 'logo_id', __( 'Emblem', 'ifo' ), __( 'Round logo used in the header pennant, the footer and this screen. A square image with a transparent background works best.', 'ifo' ), IFO_URI . '/assets/img/logo.webp' );
				ifo_toggle( 'show_pennant', __( 'Pennant behind the emblem', 'ifo' ), __( 'The navy, gold-edged banner that hangs from the top of the header.', 'ifo' ) );
				ifo_textarea( 'header_quote', __( 'Header quote', 'ifo' ), __( 'Short quote shown at the top right of every page. Leave empty to show the site tagline from Settings → General instead.', 'ifo' ), 3 );
				ifo_text( 'header_quote_cite', __( 'Quote source', 'ifo' ), __( 'The restored Frost quotation automatically links to its foreword when published. Custom quotations remain editable.', 'ifo' ) );
				ifo_toggle( 'bio_timeline', __( 'Biography timeline', 'ifo' ), __( 'Show the sourced chronological timeline after the existing biography. Its text and references are stored in content/biography.json; the saved page is not overwritten.', 'ifo' ) );
				?>
				<p class="ifo-note"><?php echo wp_kses( sprintf( /* translators: %s: Site Editor URL */ __( 'Menu links live in the header and footer template parts. Edit them in the <a href="%s">Site Editor</a> under Patterns → Template Parts.', 'ifo' ), esc_url( admin_url( 'site-editor.php?postType=wp_template_part' ) ) ), array( 'a' => array( 'href' => true ) ) ); ?></p>
			</section>

			<?php /* ---------------- Front page ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-front" aria-labelledby="ifo-tab-front" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Hero', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'hero_arabic', __( 'Name in Arabic', 'ifo' ), '', 'text', array( 'dir' => 'rtl', 'lang' => 'ar' ) );
				ifo_toggle( 'hero_arabic_image', __( 'Calligraphy for the Arabic name', 'ifo' ), __( 'Shows the lettered artwork instead of typeset text. It is only used while the Arabic name above is unchanged; if you change the name, the text is shown.', 'ifo' ) );
				ifo_text( 'hero_name', __( 'Name', 'ifo' ) );
				ifo_textarea( 'hero_text', __( 'Introduction', 'ifo' ), '', 4 );
				ifo_text( 'hero_button_label', __( 'Biography button label', 'ifo' ) );
				ifo_text( 'hero_button_url', __( 'Biography button link', 'ifo' ), __( 'A full URL, or a path on this site such as <code>/about/</code>.', 'ifo' ) );
				ifo_text( 'hero_donate_label', __( 'Donate button label', 'ifo' ) );
				ifo_text( 'hero_donate_url', __( 'Donate button link', 'ifo' ), __( 'Use a secure HTTPS payment link or a site-relative path. Leave the label or link empty to hide the Donate button.', 'ifo' ) );
				ifo_row_open( __( 'Portrait style', 'ifo' ), 'ifo-hero-portrait', __( 'The cut-out sits in front of the hero background; the smoke version is the original blended artwork. A portrait chosen below replaces both.', 'ifo' ) );
				printf( '<select id="ifo-hero-portrait" name="ifo_options[hero_portrait]" class="ifo-input"><option value="cutout"%1$s>%2$s</option><option value="smoke"%3$s>%4$s</option></select>', selected( ifo_opt( 'hero_portrait' ), 'cutout', false ), esc_html__( 'Cut-out', 'ifo' ), selected( ifo_opt( 'hero_portrait' ), 'smoke', false ), esc_html__( 'Smoke', 'ifo' ) );
				ifo_row_close();
				ifo_media( 'portrait_id', __( 'Portrait', 'ifo' ), __( 'Blended onto the hero background with a multiply effect, so white areas disappear. Use a photo on a white or very light background.', 'ifo' ), IFO_URI . '/assets/img/portrait.avif' );
				?>

				<h2 class="ifo-panel__title"><?php esc_html_e( 'Quotation', 'ifo' ); ?></h2>
				<?php
				ifo_render_quotation_interval();
				ifo_textarea( 'statement_text', __( 'Quotation', 'ifo' ), __( 'Large quotation above the books. Also in the rotation, when that is on. Put words between *asterisks* to set them in the accent colour. Leave empty to hide it.', 'ifo' ), 3 );
				ifo_text( 'statement_cite', __( 'Source', 'ifo' ) );
				ifo_text( 'statement_url', __( 'Source link', 'ifo' ), __( 'A full URL, or a path on this site such as <code>/about/</code>. Optional.', 'ifo' ) );
				ifo_render_quotation_list();
				ifo_textarea( 'statement_more', __( 'Your own quotations', 'ifo' ), __( 'One per line: quotation | source | link. Source and link are optional. They join the rotation.', 'ifo' ), 4 );
				?>

				<h2 class="ifo-panel__title"><?php esc_html_e( 'Works grid', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'features_heading', __( 'Heading', 'ifo' ) );
				ifo_toggle( 'features_auto', __( 'Build the grid from the site', 'ifo' ), __( 'Shows the theses, then the published works, oldest first, with their covers, then a card for each section with its count. The hand-typed items below are used only when this is off.', 'ifo' ) );
				ifo_toggle( 'features_numbered', __( 'Show numbers (001–006)', 'ifo' ) );
				ifo_row_open( __( 'Items', 'ifo' ), '', __( 'Up to six. Empty titles are skipped. Links are optional.', 'ifo' ) );
				echo '<div class="ifo-repeater">';
				for ( $i = 0; $i < 6; $i++ ) {
					$row = isset( $o['features'][ $i ] ) ? $o['features'][ $i ] : array( 'title' => '', 'url' => '' );
					printf(
						'<div class="ifo-repeater__row"><span class="ifo-repeater__num">%1$s</span><input type="text" class="ifo-input" name="ifo_options[features][%2$d][title]" value="%3$s" placeholder="%4$s" aria-label="%4$s" /><input type="text" class="ifo-input" name="ifo_options[features][%2$d][url]" value="%5$s" placeholder="%6$s" aria-label="%6$s" /></div>',
						esc_html( sprintf( '%03d', $i + 1 ) ),
						(int) $i,
						esc_attr( $row['title'] ),
						esc_attr__( 'Title', 'ifo' ),
						esc_attr( $row['url'] ),
						esc_attr__( 'Link (optional)', 'ifo' )
					);
				}
				echo '</div>';
				ifo_row_close();
				?>

				<h2 class="ifo-panel__title"><?php esc_html_e( 'Video feature', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'video_heading', __( 'Heading', 'ifo' ) );
				ifo_text( 'video_url', __( 'YouTube link', 'ifo' ), __( 'Any YouTube watch, share, Shorts or embed link. The player loads from youtube-nocookie.com only when a visitor presses play.', 'ifo' ), 'url' );
				ifo_text( 'video_title', __( 'Video title', 'ifo' ), __( 'Read out by screen readers and used in the structured data.', 'ifo' ) );
				ifo_textarea( 'video_text', __( 'Text beside the video', 'ifo' ), __( 'Basic HTML allowed: links, bold, italic. A blank line starts a new paragraph.', 'ifo' ), 8 );
				?>

				<h2 class="ifo-panel__title"><?php esc_html_e( 'Search band', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'search_heading', __( 'Heading', 'ifo' ) );
				ifo_textarea( 'search_text', __( 'Introduction', 'ifo' ), '', 2 );
				ifo_text( 'search_placeholder', __( 'Search box placeholder', 'ifo' ) );
				?>
			</section>

			<?php /* ---------------- Books ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-books" aria-labelledby="ifo-tab-books" hidden>
				<?php ifo_render_book_display(); ?>
			</section>

			<?php /* ---------------- Footer ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-footer" aria-labelledby="ifo-tab-footer" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'About column', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'footer_about_title', __( 'Heading', 'ifo' ) );
				ifo_textarea( 'footer_about', __( 'About text', 'ifo' ), '', 3 );
				ifo_text( 'footer_email', __( 'Email', 'ifo' ), __( 'Shown obfuscated to slow down address harvesters.', 'ifo' ), 'email' );
				ifo_text( 'footer_phone', __( 'Phone', 'ifo' ) );
				ifo_text( 'footer_contact', __( 'Contact person', 'ifo' ) );
				?>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Contact form', 'ifo' ); ?></h2>
				<?php
				ifo_text( 'contact_email', __( 'Send messages to', 'ifo' ), sprintf( /* translators: %s: admin email */ __( 'Leave empty to use the site’s admin email (%s). Used by the IFO Contact Form block on the Contact page.', 'ifo' ), esc_html( get_option( 'admin_email' ) ) ), 'email' );
				ifo_textarea( 'contact_success', __( 'Thank-you message', 'ifo' ), __( 'Shown after a message is sent.', 'ifo' ), 2 );
				?>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Bottom line', 'ifo' ); ?></h2>
				<?php ifo_text( 'footer_copyright', __( 'Copyright', 'ifo' ), __( '<code>{year}</code> becomes the current year. Links allowed.', 'ifo' ) ); ?>
			</section>

			<?php /* ---------------- Colours ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-colours" aria-labelledby="ifo-tab-colours" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Colour scheme', 'ifo' ); ?></h2>
				<?php ifo_row_open( __( 'Scheme', 'ifo' ), '', __( 'Pick a scheme, then fine-tune any colour below. Changing a colour switches the scheme to Custom.', 'ifo' ) ); ?>
				<div class="ifo-presets" role="radiogroup">
					<?php foreach ( ifo_colour_presets() as $key => $preset ) : ?>
						<label class="ifo-preset">
							<input type="radio" name="ifo_options[colour_preset]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $o['colour_preset'], $key ); ?> />
							<span class="ifo-preset__swatches" aria-hidden="true">
								<?php foreach ( array( 'midnight', 'royal', 'gold', 'cream' ) as $r ) : ?>
									<i style="background:<?php echo esc_attr( $preset['colours'][ $r ] ); ?>"></i>
								<?php endforeach; ?>
							</span>
							<span class="ifo-preset__name"><?php echo esc_html( $preset['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
					<label class="ifo-preset is-custom">
						<input type="radio" name="ifo_options[colour_preset]" value="custom" <?php checked( $o['colour_preset'], 'custom' ); ?> />
						<span class="ifo-preset__swatches" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
						<span class="ifo-preset__name"><?php esc_html_e( 'Custom', 'ifo' ); ?></span>
					</label>
				</div>
				<?php ifo_row_close(); ?>

				<div class="ifo-colours">
					<?php foreach ( ifo_colour_roles() as $role => $meta ) : ?>
						<div class="ifo-colour">
							<label for="ifo-colour-<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $meta['label'] ); ?></label>
							<input type="text" class="ifo-colour__input" id="ifo-colour-<?php echo esc_attr( $role ); ?>" name="ifo_options[colours][<?php echo esc_attr( $role ); ?>]" value="<?php echo esc_attr( $o['colours'][ $role ] ); ?>" data-role="<?php echo esc_attr( $role ); ?>" />
						</div>
					<?php endforeach; ?>
				</div>
				<p class="ifo-note"><?php esc_html_e( 'These colours also replace the theme palette in the block editor, so anything coloured from the palette follows the scheme.', 'ifo' ); ?></p>
			</section>

			<?php /* ---------------- Security ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-performance" aria-labelledby="ifo-tab-performance" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Asset delivery', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'perf_responsive', __( 'Responsive images', 'ifo' ), __( 'Use smaller bundled images and catalogue thumbnails. Original files are retained.', 'ifo' ) );
				ifo_toggle( 'perf_min_css', __( 'Minified CSS', 'ifo' ), __( 'Serve production CSS to visitors; keep the full source in the editor.', 'ifo' ) );
				ifo_toggle( 'perf_home_css', __( 'Smaller homepage stylesheet', 'ifo' ), __( 'Only for unmodified theme homepage, header and footer templates; other pages use the complete stylesheet.', 'ifo' ) );
				ifo_toggle( 'perf_preload_hero', __( 'Preload homepage portrait', 'ifo' ), __( 'Discover the bundled portrait earlier. Custom uploads use WordPress image priority.', 'ifo' ) );
				ifo_toggle( 'perf_preload_font', __( 'Preload primary font', 'ifo' ), __( 'Optional; compare network timings before enabling, as it competes with the portrait.', 'ifo' ) );
				?>
				<p><?php esc_html_e( 'See docs/performance.md for image regeneration, hosting settings and verification.', 'ifo' ); ?></p>
			</section>

			<section class="ifo-panel" role="tabpanel" id="ifo-panel-security" aria-labelledby="ifo-tab-security" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Hardening', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'disable_app_passwords', __( 'Disable application passwords', 'ifo' ), __( 'Removes REST API application passwords, which give long-lived logins that skip two-factor checks.', 'ifo' ) );
				ifo_toggle( 'disable_xmlrpc', __( 'Disable XML-RPC', 'ifo' ), __( 'Blocks the legacy remote-publishing API, a frequent brute-force and pingback target. Turn off only if Jetpack or a desktop editor needs it.', 'ifo' ) );
				ifo_toggle( 'hide_generator', __( 'Hide the WordPress version', 'ifo' ), __( 'Removes the generator tag from pages and feeds.', 'ifo' ) );
				ifo_toggle( 'disable_file_edit', __( 'Disable the file editors', 'ifo' ), __( 'Removes Appearance → Theme File Editor and Plugins → Plugin File Editor, so a stolen admin login cannot be used to write PHP.', 'ifo' ) );
				ifo_toggle( 'block_user_enum', __( 'Block username discovery', 'ifo' ), __( 'Stops <code>?author=1</code> lookups, hides the public users REST endpoint from visitors, and leaves author pages out of the core sitemap.', 'ifo' ) );
				ifo_text( 'login_slug', __( 'Login address', 'ifo' ), __( 'Move the login form from <code>wp-login.php</code> to <code>/your-word/</code>. Visitors who are not logged in get a 404 at the old address and at wp-admin. Empty keeps WordPress\'s own. Locked out? Add <code>define( \'IFO_LOGIN_SLUG_OFF\', true );</code> to wp-config.php.', 'ifo' ) );
				ifo_text( 'login_redirect', __( 'Send blocked visitors to', 'ifo' ), __( 'Page slug; default 404.', 'ifo' ) );
				ifo_toggle( 'custom_login', __( 'Branded login page', 'ifo' ), __( 'Shows the emblem and the site colours on the login screen, links the emblem to the site, and gives the same message for a wrong username or a wrong password.', 'ifo' ) );
				?>
			</section>

			<section class="ifo-panel" role="tabpanel" id="ifo-panel-authors" aria-labelledby="ifo-tab-authors" hidden>
				<?php ifo_render_feature_panel( 'authors' ); ?>
			</section>

			<section class="ifo-panel" role="tabpanel" id="ifo-panel-typography" aria-labelledby="ifo-tab-typography" hidden>
				<?php ifo_render_feature_panel( 'typography' ); ?>
			</section>

			<section class="ifo-panel" role="tabpanel" id="ifo-panel-reading" aria-labelledby="ifo-tab-reading" hidden>
				<?php ifo_render_feature_panel( 'reading' ); ?>
			</section>

			<?php /* ---------------- Structured data ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-schema" aria-labelledby="ifo-tab-schema" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Schema.org markup', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'schema_markup', __( 'Describe pages for search engines', 'ifo' ), __( 'Adds schema.org data (JSON-LD) to every page: the site, the page, its breadcrumb trail, articles, books and chapters, archive lists, the homepage video and the person in the hero. While Rank Math’s Schema module is on, Rank Math describes the site, pages, articles and breadcrumbs, and the theme adds only what Rank Math does not: books, chapters, lists, videos and the hero person.', 'ifo' ) );
				ifo_toggle( 'ard_manifest', __( 'Agentic Resource Discovery (ARD)', 'ifo' ), __( 'Publishes a read-only JSON catalogue of public scholarly resources at /.well-known/ard.json and an explicit discovery link. Respects the WordPress search visibility setting; does not expose tools or private content.', 'ifo' ) );
				$ifo_modes = array(
					'theme'     => __( 'No SEO plugin with its own schema is active: the theme prints the full description of every page.', 'ifo' ),
					'rank_math' => __( 'Rank Math’s Schema module is active: the theme adds its books, chapters, lists, videos and hero person to Rank Math’s graph and leaves everything else to Rank Math. Set the Schema Type of the Books post type to “None” in Rank Math → Titles & Meta → Books, so books and chapters are not also described as articles.', 'ifo' ),
					'other'     => __( 'Another SEO plugin describes the site and its pages: the theme prints only its books, chapters, lists, videos and hero person.', 'ifo' ),
				);
				?>
				<p class="ifo-note"><?php echo esc_html( $ifo_modes[ ifo_schema_mode() ] ); ?></p>
			</section>

			<?php /* ---------------- Legacy ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-legacy" aria-labelledby="ifo-tab-legacy" hidden>
				<h2 class="ifo-panel__title"><?php esc_html_e( 'Content from the Newspaper theme', 'ifo' ); ?></h2>
				<?php
				ifo_toggle( 'legacy_shortcodes', __( 'Clean page-builder shortcodes', 'ifo' ), __( 'Strips leftover <code>[vc_*]</code> and <code>[td_*]</code> shortcodes when posts are shown, keeping the text inside them. Images and videos from <code>[vc_single_image]</code> and <code>[vc_video]</code> are converted. The database is not touched.', 'ifo' ) );
				ifo_toggle( 'legacy_video_meta', __( 'Show Newspaper featured videos', 'ifo' ), __( 'Posts that had a featured video in Newspaper show it in place of the featured image.', 'ifo' ) );
				?>
				<p><?php esc_html_e( 'Manage redirects and category addresses in Rank Math.', 'ifo' ); ?></p>
			</section>

			<?php /* ---------------- Content seed ---------------- */ ?>
			<section class="ifo-panel" role="tabpanel" id="ifo-panel-content" aria-labelledby="ifo-tab-content" hidden>
				<?php ifo_render_content_dashboard(); ?>
			</section>

			<div class="ifo-admin__actions">
				<?php submit_button( __( 'Save changes', 'ifo' ), 'primary', 'submit', false ); ?>
			</div>
		</form>

		<form id="ifo-seed-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ifo_seed_import" />
			<?php wp_nonce_field( 'ifo_seed_import' ); ?>
		</form>

		<form id="ifo-bibliography-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ifo_apply_bibliography" />
			<?php wp_nonce_field( 'ifo_apply_bibliography' ); ?>
			<?php $bibliography = ifo_bibliography_page(); ?>
			<input type="hidden" name="ifo_bibliography_hash" value="<?php echo esc_attr( $bibliography ? ifo_bibliography_fingerprint( $bibliography->post_content ) : '' ); ?>" />
		</form>

		<form id="ifo-update-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ifo_run_update" />
			<?php wp_nonce_field( 'ifo_run_update' ); ?>
		</form>

		<form id="ifo-book-files-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ifo_book_files_import" />
			<?php wp_nonce_field( 'ifo_book_files_import' ); ?>
		</form>
		<form id="ifo-content-logs-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ifo_reset_content_reports" />
			<?php wp_nonce_field( 'ifo_reset_content_reports' ); ?>
		</form>
	</div>
	<?php
}

/**
 * State labels for the chapter dashboard.
 *
 * @return array
 */
function ifo_content_state_labels() {
	return array(
		'current'   => __( 'Synced', 'ifo' ),
		'new'       => __( 'Ready to import', 'ifo' ),
		'changed'   => __( 'Source changed', 'ifo' ),
		'edited'    => __( 'Edited on site', 'ifo' ),
		'invalid'   => __( 'Invalid JSON', 'ifo' ),
		'legacy'    => __( 'Migration needed', 'ifo' ),
		'missing'   => __( 'Source missing', 'ifo' ),
		'site-only' => __( 'Site only', 'ifo' ),
	);
}

/**
 * Count chapters by their current state.
 *
 * @param array $chapters Manifest chapter statuses.
 * @return array
 */
function ifo_content_chapter_counts( $chapters ) {
	$counts = array_fill_keys( array_keys( ifo_content_state_labels() ), 0 );
	foreach ( $chapters as $chapter ) {
		if ( isset( $counts[ $chapter['state'] ] ) ) {
			++$counts[ $chapter['state'] ];
		}
	}
	return $counts;
}

/**
 * One summary metric.
 *
 * @param string|int $value Metric value.
 * @param string     $label Metric caption.
 */
function ifo_content_metric( $value, $label ) {
	?>
	<div class="ifo-content__metric"><strong><?php echo esc_html( (string) $value ); ?></strong><span><?php echo esc_html( $label ); ?></span></div>
	<?php
}

/**
 * Content management dashboard: live status is independent of previous logs.
 */
function ifo_render_content_dashboard() {
	$books = ifo_book_files_status();
	$seed = ifo_seed_status();
	$seed_data = ifo_seed_data();
	$chapters = array();
	foreach ( $books as $info ) {
		$chapters = array_merge( $chapters, $info['chapters'] );
	}
	$counts = ifo_content_chapter_counts( $chapters );
	$available = count( array_filter( $chapters, static fn( $chapter ) => ! empty( $chapter['file'] ) && 'invalid' !== $chapter['state'] ) );
	$needs = array_sum( $counts ) - $counts['current'];
	$running = 'running' === ifo_book_update_state()['state'];
	?>
	<div class="ifo-content">
		<header class="ifo-content__hero">
			<div>
				<p class="ifo-content__eyebrow"><?php esc_html_e( 'Archive management', 'ifo' ); ?></p>
				<h2><?php esc_html_e( 'Content dashboard', 'ifo' ); ?></h2>
				<p><?php esc_html_e( 'Manage seeded pages, books and translations from their canonical JSON sources.', 'ifo' ); ?></p>
			</div>
			<div class="ifo-content__toolbar">
				<button type="button" class="button" id="ifo-content-refresh"><?php esc_html_e( 'Refresh status', 'ifo' ); ?></button>
				<button type="submit" class="button button-primary" form="ifo-update-form" <?php disabled( $running ); ?>><?php esc_html_e( 'Run update', 'ifo' ); ?></button>
			</div>
		</header>
		<p class="ifo-content__refresh-note" id="ifo-content-refresh-note" role="status" hidden><?php esc_html_e( 'The update finished. Refresh status to see the new counts and reports.', 'ifo' ); ?></p>
		<div class="ifo-content__metrics">
			<?php
			ifo_content_metric( count( $books ), __( 'Books in catalogue', 'ifo' ) );
			ifo_content_metric( count( $chapters ), __( 'Catalogue chapters', 'ifo' ) );
			ifo_content_metric( $available, __( 'Valid JSON sources', 'ifo' ) );
			ifo_content_metric( $counts['current'], __( 'Synced chapters', 'ifo' ) );
			ifo_content_metric( $counts['edited'], __( 'Local edits preserved', 'ifo' ) );
			ifo_content_metric( $needs, __( 'Not fully synced', 'ifo' ) );
			?>
		</div>
		<div class="ifo-content__actions">
			<section class="ifo-content__card">
				<h3><?php esc_html_e( 'Site seed', 'ifo' ); ?></h3>
				<?php if ( is_wp_error( $seed ) ) : ?>
					<p class="ifo-note"><?php echo esc_html( $seed->get_error_message() ); ?></p>
				<?php else : ?>
					<div class="ifo-content__seed-stats">
						<?php
						ifo_content_metric( $seed['pages'], __( 'Pages', 'ifo' ) );
						ifo_content_metric( $seed['posts'], __( 'Posts', 'ifo' ) );
						ifo_content_metric( $seed['books'], __( 'Book pages', 'ifo' ) );
						ifo_content_metric( $seed['present'] . '/' . $seed['total'], __( 'Seed items present', 'ifo' ) );
						?>
					</div>
					<p class="description"><?php esc_html_e( 'Site metadata and pages: content/seed.json. Catalogue chapters are counted separately above.', 'ifo' ); ?></p>
					<details class="ifo-content__technical">
						<summary><?php esc_html_e( 'Seed provenance', 'ifo' ); ?></summary>
						<p><?php echo esc_html( sprintf( /* translators: 1: source, 2: generation date */ __( 'Source: %1$s. Generated: %2$s.', 'ifo' ), $seed_data['source'] ?? '', $seed_data['generated'] ?? '' ) ); ?></p>
						<p><?php echo esc_html( sprintf( /* translators: 1: image count, 2: category count */ __( '%1$d media files; %2$d categories.', 'ifo' ), count( (array) ( $seed_data['media'] ?? array() ) ), $seed['categories'] ) ); ?></p>
					</details>
				<?php endif; ?>
				<?php ifo_toggle( 'seed_on_activate', __( 'Import on theme activation', 'ifo' ), __( 'Creates missing seed items. Save changes to apply this setting.', 'ifo' ) ); ?>
				<label class="ifo-check"><input type="checkbox" name="ifo_seed_overwrite" value="1" form="ifo-seed-form" /> <?php esc_html_e( 'Replace existing seed pages and posts', 'ifo' ); ?></label>
				<p><button type="submit" class="button button-secondary" form="ifo-seed-form" <?php disabled( $running ); ?>><?php esc_html_e( 'Import site seed', 'ifo' ); ?></button></p>
			</section>
			<section class="ifo-content__card">
				<h3><?php esc_html_e( 'Bibliography', 'ifo' ); ?></h3>
				<?php
				$bib_status = ifo_bibliography_status();
				$bib_page   = ifo_bibliography_page();
				$bib_labels = array(
					'current'     => __( 'The categorised bibliography is installed.', 'ifo' ),
					'previous'    => __( 'The historical seed is still installed. The new edition can be applied to this page only.', 'ifo' ),
					'local'       => __( 'The live page differs from the known seed. Local edits have been preserved; review the page before replacing it.', 'ifo' ),
					'missing'     => __( 'The page is missing. Import the site seed without the replace-existing option to create it.', 'ifo' ),
					'unavailable' => __( 'The bundled bibliography is unavailable.', 'ifo' ),
				);
				?>
				<p><?php echo esc_html( $bib_labels[ $bib_status ] ); ?></p>
				<p class="description"><?php esc_html_e( 'The new edition separates publication types, retains editions and reprints, and links to texts available on IFO. Only the bibliography page content is changed; the previous content is backed up privately.', 'ifo' ); ?></p>
				<?php if ( $bib_page && current_user_can( 'edit_post', $bib_page->ID ) ) : ?>
					<p><a href="<?php echo esc_url( get_edit_post_link( $bib_page->ID, 'raw' ) ); ?>"><?php esc_html_e( 'Review existing bibliography', 'ifo' ); ?></a></p>
					<?php if ( in_array( $bib_status, array( 'previous', 'local' ), true ) ) : ?>
						<label class="ifo-check"><input type="checkbox" name="ifo_bibliography_confirm" value="1" form="ifo-bibliography-form" required /> <?php esc_html_e( 'Replace only the bibliography after reviewing the existing page.', 'ifo' ); ?></label>
						<p><button type="submit" class="button button-secondary" form="ifo-bibliography-form"><?php esc_html_e( 'Apply categorised bibliography', 'ifo' ); ?></button></p>
					<?php endif; ?>
				<?php endif; ?>
			</section>
			<section class="ifo-content__card">
				<h3><?php esc_html_e( 'Book synchronization', 'ifo' ); ?></h3>
				<p><?php esc_html_e( 'Run update creates missing book pages and synchronizes changed JSON chapters. Matching texts and manual edits are preserved.', 'ifo' ); ?></p>
				<div class="ifo-content__seed-stats">
					<?php
					ifo_content_metric( $counts['new'], __( 'New', 'ifo' ) );
					ifo_content_metric( $counts['changed'], __( 'Changed', 'ifo' ) );
					ifo_content_metric( $counts['invalid'] + $counts['legacy'], __( 'Source issues', 'ifo' ) );
					ifo_content_metric( $counts['missing'] + $counts['site-only'], __( 'No JSON source', 'ifo' ) );
					?>
				</div>
				<details class="ifo-content__technical">
					<summary><?php esc_html_e( 'JSON source details', 'ifo' ); ?></summary>
					<p><?php esc_html_e( 'Each book has a book.json manifest and per-chapter JSON records. English translations have their own .en.json records. Custom upload overrides take priority; older overrides require conversion before import.', 'ifo' ); ?></p>
					<p><code>wp-content/uploads/ifo-books/</code><br /><code>content/books/</code></p>
				</details>
				<label class="ifo-check"><input type="checkbox" name="ifo_book_files_force" value="1" form="ifo-book-files-form" /> <?php esc_html_e( 'Also replace chapters edited on the site', 'ifo' ); ?></label>
				<p><button type="submit" class="button button-secondary" form="ifo-book-files-form" <?php disabled( $running ); ?>><?php esc_html_e( 'Import JSON chapters', 'ifo' ); ?></button></p>
			</section>
		</div>
		<?php ifo_render_book_files_panel( $books ); ?>
		<?php ifo_render_content_logs( $running ); ?>
	</div>
	<?php
}

/**
 * Collapsible and filterable book catalogue.
 *
 * @param array $books Current book status data.
 */
function ifo_render_book_files_panel( $books ) {
	$labels = ifo_content_state_labels();
	?>
	<section class="ifo-content__catalogue">
		<div class="ifo-content__section-head">
			<div><h3><?php esc_html_e( 'Book catalogue', 'ifo' ); ?></h3><p><?php esc_html_e( 'Expand a book to inspect individual chapters. Status is calculated from the current sources and existing posts.', 'ifo' ); ?></p></div>
			<div class="ifo-content__toolbar">
				<button type="button" class="button" id="ifo-expand-books"><?php esc_html_e( 'Expand all', 'ifo' ); ?></button>
				<button type="button" class="button" id="ifo-collapse-books"><?php esc_html_e( 'Collapse all', 'ifo' ); ?></button>
			</div>
		</div>
		<div class="ifo-content__filters">
			<label><span><?php esc_html_e( 'Search books or chapters', 'ifo' ); ?></span><input type="search" id="ifo-book-search" placeholder="<?php esc_attr_e( 'Search titles, labels or slugs', 'ifo' ); ?>" /></label>
			<label><span><?php esc_html_e( 'Sync status', 'ifo' ); ?></span><select id="ifo-book-status"><option value=""><?php esc_html_e( 'All statuses', 'ifo' ); ?></option>
				<?php foreach ( $labels as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></label>
			<label class="ifo-content__show-source"><input type="checkbox" id="ifo-book-show-source" /> <?php esc_html_e( 'Show JSON filenames', 'ifo' ); ?></label>
		</div>
		<p id="ifo-book-results" class="description" role="status"></p>
		<div id="ifo-book-list" class="ifo-content__books">
			<?php foreach ( $books as $slug => $book ) : ?>
				<?php
				$counts = ifo_content_chapter_counts( $book['chapters'] );
				$total = count( $book['chapters'] );
				$attention = $total - $counts['current'];
				?>
				<details class="ifo-content__book" data-book="<?php echo esc_attr( $book['title'] . ' ' . $slug ); ?>">
					<summary>
						<span class="ifo-content__book-name"><strong><?php echo esc_html( $book['title'] ); ?></strong><small><?php echo esc_html( $slug ); ?></small></span>
						<span class="ifo-content__book-progress">
							<span><?php echo esc_html( sprintf( /* translators: 1: synced chapters, 2: all chapters */ __( '%1$d/%2$d synced', 'ifo' ), $counts['current'], $total ) ); ?></span>
							<progress max="<?php echo esc_attr( (string) max( 1, $total ) ); ?>" value="<?php echo esc_attr( (string) $counts['current'] ); ?>" aria-label="<?php esc_attr_e( 'Synced chapters', 'ifo' ); ?>"></progress>
						</span>
						<span class="ifo-state is-<?php echo $attention ? 'changed' : 'current'; ?>"><?php echo esc_html( $attention ? sprintf( /* translators: %d: number of chapters not fully synced */ __( '%d to review', 'ifo' ), $attention ) : __( 'Synced', 'ifo' ) ); ?></span>
					</summary>
					<div class="ifo-content__table-wrap">
						<table class="widefat ifo-content__table">
							<thead><tr><th scope="col"><?php esc_html_e( 'Chapter', 'ifo' ); ?></th><th scope="col"><?php esc_html_e( 'Title', 'ifo' ); ?></th><th scope="col" class="ifo-content__source"><?php esc_html_e( 'JSON source', 'ifo' ); ?></th><th scope="col"><?php esc_html_e( 'Status', 'ifo' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $book['chapters'] as $chapter ) : ?>
									<tr data-state="<?php echo esc_attr( $chapter['state'] ); ?>" data-search="<?php echo esc_attr( $chapter['label'] . ' ' . $chapter['title'] . ' ' . $chapter['slug'] . ' ' . basename( $chapter['file'] ) ); ?>">
										<td class="ifo-content__chapter-label"><?php echo esc_html( '' !== $chapter['label'] ? $chapter['label'] : '—' ); ?></td>
										<td>
											<?php if ( $chapter['id'] && get_edit_post_link( $chapter['id'] ) ) : ?>
												<a href="<?php echo esc_url( get_edit_post_link( $chapter['id'] ) ); ?>"><?php echo esc_html( $chapter['title'] ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $chapter['title'] ); ?>
											<?php endif; ?>
										</td>
										<td class="ifo-content__source"><code><?php echo esc_html( $chapter['file'] ? basename( $chapter['file'] ) : '—' ); ?></code></td>
										<td><span class="ifo-state is-<?php echo esc_attr( $chapter['state'] ); ?>"><?php echo esc_html( $labels[ $chapter['state'] ] ?? $chapter['state'] ); ?></span></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
		<p id="ifo-book-empty" class="ifo-note" <?php echo $books ? 'hidden' : ''; ?>><?php esc_html_e( 'No matching books or chapters.', 'ifo' ); ?></p>
	</section>
	<?php
}

/**
 * Show only reports for the current source revision. Old reports remain
 * historical in the database until replaced or explicitly cleared.
 *
 * @param bool $running Whether a book update is active.
 */
function ifo_render_content_logs( $running ) {
	$reports = array(
		'seed' => array( 'label' => __( 'Site seed import', 'ifo' ), 'option' => 'ifo_seed_report', 'revision' => ifo_seed_revision(), 'fields' => array( 'created' => __( 'Added', 'ifo' ), 'updated' => __( 'Updated', 'ifo' ), 'skipped' => __( 'Skipped', 'ifo' ), 'media' => __( 'Media created', 'ifo' ) ) ),
		'books' => array( 'label' => __( 'Book synchronization', 'ifo' ), 'option' => 'ifo_book_files_report', 'revision' => ifo_book_files_signature(), 'fields' => array( 'created' => __( 'Published', 'ifo' ), 'updated' => __( 'Updated', 'ifo' ), 'unchanged' => __( 'Unchanged', 'ifo' ), 'kept' => __( 'Local edits kept', 'ifo' ), 'waiting' => __( 'Waiting', 'ifo' ) ) ),
	);
	?>
	<section class="ifo-content__logs">
		<div class="ifo-content__section-head">
			<div><h3><?php esc_html_e( 'Import activity', 'ifo' ); ?></h3><p><?php esc_html_e( 'Latest complete reports for the active JSON revision. Earlier reports are not shown as current results.', 'ifo' ); ?></p></div>
			<button class="button" type="submit" form="ifo-content-logs-form" <?php disabled( $running ); ?>><?php esc_html_e( 'Clear reports', 'ifo' ); ?></button>
		</div>
		<div class="ifo-content__actions">
			<?php foreach ( $reports as $key => $config ) : ?>
				<?php
				$report = get_option( $config['option'] );
				$current = is_array( $report ) && 'all' === ( $report['scope'] ?? '' ) && ( $report['revision'] ?? '' ) === $config['revision'];
				?>
				<article class="ifo-content__card">
					<h4><?php echo esc_html( $config['label'] ); ?></h4>
					<?php if ( 'books' === $key && $running ) : ?>
						<p role="status"><?php esc_html_e( 'Synchronization is running. The completed report will appear after refresh.', 'ifo' ); ?></p>
					<?php elseif ( ! $current ) : ?>
						<p class="description"><?php esc_html_e( 'No completed report for this source revision.', 'ifo' ); ?></p>
					<?php else : ?>
						<p class="description"><?php echo esc_html( $report['time'] ?? '' ); ?></p>
						<div class="ifo-content__seed-stats">
							<?php
							foreach ( $config['fields'] as $field => $label ) {
								ifo_content_metric( (int) ( $report[ $field ] ?? 0 ), $label );
							}
							?>
						</div>
						<?php if ( ! empty( $report['errors'] ) ) : ?>
							<details class="ifo-content__technical" open><summary><?php echo esc_html( sprintf( /* translators: %d: number of reported problems */ __( '%d reported problems', 'ifo' ), count( $report['errors'] ) ) ); ?></summary><ul class="ifo-errors"><?php foreach ( $report['errors'] as $error ) : ?>
								<li><?php echo esc_html( $error ); ?></li>
							<?php endforeach; ?></ul></details>
						<?php endif; ?>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

add_action(
	'admin_post_ifo_reset_content_reports',
	static function () {
		if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_others_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to clear these reports.', 'ifo' ), 403 );
		}
		check_admin_referer( 'ifo_reset_content_reports' );
		$state = ifo_book_update_state();
		if ( 'running' === $state['state'] ) {
			wp_die( esc_html__( 'Finish the current update before clearing reports.', 'ifo' ), 409 );
		}
		delete_option( 'ifo_seed_report' );
		delete_option( 'ifo_book_files_report' );
		update_option( 'ifo_book_update_seen', $state['finished'], false );
		wp_safe_redirect( admin_url( 'themes.php?page=ifo-options#content' ) );
		exit;
	}
);
