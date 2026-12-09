<?php
/**
 * Contact form block (ifo/contact-form): name, email, subject, message.
 *
 * Messages are emailed with wp_mail() and not stored. Spam protection without
 * a plugin or third-party service: a hidden trap field, a signed time token
 * (form must be at least 4 seconds and at most 2 days old; works with page
 * caching, unlike a nonce) and a limit of 5 messages per hour per visitor.
 *
 * @package IFO
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_block_type(
			'ifo/contact-form',
			array(
				'api_version'           => 3,
				'title'                 => __( 'IFO Contact Form', 'ifo' ),
				'category'              => 'ifo',
				'icon'                  => 'email-alt',
				'supports'              => array( 'html' => false ),
				'attributes'            => array( 'className' => array( 'type' => 'string' ) ),
				'editor_script_handles' => array( 'ifo-editor-blocks' ),
				'render_callback'       => 'ifo_render_contact_form',
			)
		);
	},
	11
);

add_filter(
	'ifo_editor_blocks',
	static function ( $list ) {
		$list[] = array( 'name' => 'ifo/contact-form', 'title' => __( 'IFO Contact Form', 'ifo' ), 'icon' => 'email-alt' );
		return $list;
	}
);

/**
 * Signed token holding the time the form was shown.
 *
 * @param int $time Unix time.
 * @return string
 */
function ifo_contact_token( $time ) {
	return $time . '.' . substr( hash_hmac( 'sha256', 'ifo-contact|' . $time, wp_salt( 'nonce' ) ), 0, 20 );
}

/**
 * Validate a token; returns its age in seconds, or -1.
 *
 * @param string $token Token.
 * @return int
 */
function ifo_contact_token_age( $token ) {
	if ( ! preg_match( '/^(\d{9,11})\.([a-f0-9]{20})$/', (string) $token, $m ) ) {
		return -1;
	}
	if ( ! hash_equals( ifo_contact_token( (int) $m[1] ), $token ) ) {
		return -1;
	}
	return time() - (int) $m[1];
}

/**
 * Visitor key for rate limiting (hashed, never stored as an address).
 *
 * @return string
 */
function ifo_contact_visitor() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'ifo_contact_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 24 );
}

/**
 * Where messages go.
 *
 * @return string
 */
function ifo_contact_recipient() {
	$to = sanitize_email( (string) ifo_opt( 'contact_email' ) );
	return $to ? $to : (string) get_option( 'admin_email' );
}

// Handle a submission, then redirect back (post/redirect/get).
add_action(
	'template_redirect',
	static function () {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['ifo_contact'] ) ) { // phpcs:ignore WordPress.Security
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- signed time token instead of a nonce (cache-safe).
		// Back to the page holding the form (the referer is unusable here: the
		// form posts to its own address, and WordPress drops same-page referers).
		$back = is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' );
		$back = remove_query_arg( 'ifo-contact', $back );
		$fail = static function ( $code ) use ( $back ) {
			wp_safe_redirect( add_query_arg( 'ifo-contact', $code, $back ) . '#ifo-contact', 303 );
			exit;
		};

		// Reject malformed or oversized input before processing or sending mail.
		foreach ( array( 'ifo_name' => 200, 'ifo_email' => 320, 'ifo_subject' => 300, 'ifo_message' => 20000, 'ifo_token' => 64, 'ifo_website' => 200 ) as $field => $limit ) {
			if ( isset( $_POST[ $field ] ) && ( ! is_string( $_POST[ $field ] ) || strlen( wp_unslash( $_POST[ $field ] ) ) > $limit ) ) {
				$fail( 'invalid' );
			}
		}

		// Trap field: humans never see it.
		if ( ! empty( $_POST['ifo_website'] ) ) {
			wp_safe_redirect( add_query_arg( 'ifo-contact', 'sent', $back ) . '#ifo-contact', 303 );
			exit;
		}
		$age = ifo_contact_token_age( isset( $_POST['ifo_token'] ) ? sanitize_text_field( wp_unslash( $_POST['ifo_token'] ) ) : '' );
		if ( $age < 4 || $age > 2 * DAY_IN_SECONDS ) {
			$fail( 'expired' );
		}

		$name    = isset( $_POST['ifo_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ifo_name'] ) ) : '';
		$email   = isset( $_POST['ifo_email'] ) ? trim( wp_unslash( $_POST['ifo_email'] ) ) : '';
		$subject = isset( $_POST['ifo_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['ifo_subject'] ) ) : '';
		$message = isset( $_POST['ifo_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ifo_message'] ) ) : '';
		// phpcs:enable

		if ( '' === $name || ! is_email( $email ) || '' === $subject ) {
			$fail( 'invalid' );
		}
		$key   = ifo_contact_visitor();
		$count = (int) get_transient( $key );
		if ( $count >= 5 ) {
			$fail( 'limit' );
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		$body = sprintf(
			"%s\n\n%s: %s\n%s: %s\n%s: %s\n\n%s",
			/* translators: %s: site name */
			sprintf( __( 'Message sent through the contact form on %s.', 'ifo' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			__( 'Name', 'ifo' ),
			$name,
			__( 'Email', 'ifo' ),
			$email,
			__( 'Page', 'ifo' ),
			$back,
			'' !== $message ? $message : __( '(no message)', 'ifo' )
		);
		$headers = array( 'Reply-To: ' . sanitize_email( $email ) );
		/* translators: 1: site name, 2: subject */
		$sent = wp_mail( ifo_contact_recipient(), sprintf( '[%1$s] %2$s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $subject ), $body, $headers );

		if ( ! $sent ) {
			$fail( 'mail' );
		}
		wp_safe_redirect( add_query_arg( 'ifo-contact', 'sent', $back ) . '#ifo-contact', 303 );
		exit;
	},
	0
);

/**
 * Render the form.
 *
 * @return string
 */
function ifo_render_contact_form() {
	$state    = isset( $_GET['ifo-contact'] ) ? sanitize_key( wp_unslash( $_GET['ifo-contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$messages = array(
		'sent'    => array( 'success', (string) ifo_opt( 'contact_success' ) ),
		'invalid' => array( 'error', __( 'Please fill in your name, a valid email address and a subject.', 'ifo' ) ),
		'expired' => array( 'error', __( 'The form timed out. Please send your message again.', 'ifo' ) ),
		'limit'   => array( 'error', __( 'Too many messages from your connection in the last hour. Please try again later.', 'ifo' ) ),
		'mail'    => array( 'error', __( 'Your message could not be sent just now. Please try again later.', 'ifo' ) ),
	);
	$notice = '';
	if ( isset( $messages[ $state ] ) ) {
		$notice = '<p class="ifo-form__notice is-' . esc_attr( $messages[ $state ][0] ) . '" role="' . ( 'success' === $messages[ $state ][0] ? 'status' : 'alert' ) . '">' . esc_html( $messages[ $state ][1] ) . '</p>';
	}

	$field = static function ( $name, $label, $type = 'text', $required = true, $auto = '' ) {
		$id  = 'ifo-contact-' . $name;
		$req = $required ? ' required aria-required="true"' : '';
		$opt = $required ? '' : ' <span class="ifo-form__optional">' . esc_html__( '(optional)', 'ifo' ) . '</span>';
		$ac  = $auto ? ' autocomplete="' . esc_attr( $auto ) . '"' : '';
		$limits = array( 'name' => 200, 'email' => 320, 'subject' => 300, 'message' => 20000 );
		$max = ' maxlength="' . (int) $limits[ $name ] . '"';
		if ( 'textarea' === $type ) {
			$input = '<textarea id="' . esc_attr( $id ) . '" name="ifo_' . esc_attr( $name ) . '" rows="6"' . $req . $max . '></textarea>';
		} else {
			$input = '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="ifo_' . esc_attr( $name ) . '"' . $req . $ac . $max . ' />';
		}
		return '<p class="ifo-form__field ifo-form__field--' . esc_attr( $name ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . $opt . '</label>' . $input . '</p>';
	};

	return '<div ' . ifo_wrap( 'ifo-form' ) . ' id="ifo-contact">' . $notice
		. '<form method="post" action="">'
		. '<input type="hidden" name="ifo_contact" value="1" />'
		. '<input type="hidden" name="ifo_token" value="' . esc_attr( ifo_contact_token( time() ) ) . '" />'
		. '<p class="ifo-form__trap" aria-hidden="true"><label for="ifo-contact-website">Website</label><input id="ifo-contact-website" type="text" name="ifo_website" tabindex="-1" autocomplete="off" /></p>'
		. '<div class="ifo-form__row">' . $field( 'name', __( 'Your name', 'ifo' ), 'text', true, 'name' ) . $field( 'email', __( 'Your email', 'ifo' ), 'email', true, 'email' ) . '</div>'
		. $field( 'subject', __( 'Subject', 'ifo' ) )
		. $field( 'message', __( 'Your message', 'ifo' ), 'textarea', false )
		. '<p class="ifo-form__submit"><button type="submit" class="ifo-button">' . esc_html__( 'Send message', 'ifo' ) . '</button></p>'
		. '</form></div>';
}

/*
 * Contact Form 7 replaced: pages that still carry a [contact-form-7 …] shortcode
 * show the theme's own contact form. The old form's fields are not carried over;
 * the native form asks for name, email, subject and message.
 */
if ( ! defined( 'WPCF7_VERSION' ) ) {
	foreach ( array( 'contact-form-7', 'contact-form' ) as $ifo_cf_tag ) {
		add_shortcode(
			$ifo_cf_tag,
			static function () {
				return ifo_render_contact_form();
			}
		);
	}
	unset( $ifo_cf_tag );
}
