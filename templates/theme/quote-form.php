<?php
/**
 * Contact or quote form without plugins.
 * - Nonce, honeypot for bots, limit of 3 submissions per IP every 10 minutes.
 * - Optional PDF attachment, up to MYTHEME_MAX_UPLOAD, deleted after sending.
 * - Sent with wp_mail (set up WP Mail SMTP to keep it out of spam).
 * Requires mytheme_opt() from customizer.php. The form HTML is in quote-form.html.
 */
define( 'MYTHEME_MAX_UPLOAD', 8 * 1024 * 1024 ); // 8 MB.

add_action( 'admin_post_nopriv_mytheme_form', 'mytheme_handle_form' );
add_action( 'admin_post_mytheme_form', 'mytheme_handle_form' );

function mytheme_form_redirect( $status ) {
	$url = add_query_arg( 'form_status', $status, home_url( '/' ) ) . '#contact-form';
	wp_safe_redirect( $url );
	exit;
}

function mytheme_handle_form() {
	if ( ! isset( $_POST['mytheme_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mytheme_nonce'] ) ), 'mytheme_form' ) ) {
		mytheme_form_redirect( 'error' );
	}

	// Honeypot for bots: a hidden field that a person leaves empty.
	if ( ! empty( $_POST['mytheme_website'] ) ) {
		mytheme_form_redirect( 'ok' );
	}

	// Simple limit: 3 submissions per IP every 10 minutes.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'mytheme_q_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 3 ) {
		mytheme_form_redirect( 'limit' );
	}
	set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

	$company  = isset( $_POST['mytheme_company'] ) ? sanitize_text_field( wp_unslash( $_POST['mytheme_company'] ) ) : '';
	$contact  = isset( $_POST['mytheme_contact'] ) ? sanitize_text_field( wp_unslash( $_POST['mytheme_contact'] ) ) : '';
	$email    = isset( $_POST['mytheme_email'] ) ? sanitize_email( wp_unslash( $_POST['mytheme_email'] ) ) : '';
	$country  = isset( $_POST['mytheme_country'] ) ? sanitize_text_field( wp_unslash( $_POST['mytheme_country'] ) ) : '';
	$message = isset( $_POST['mytheme_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mytheme_message'] ) ) : '';
	$consent  = ! empty( $_POST['mytheme_consent'] );

	if ( ! $company || ! $contact || ! is_email( $email ) || ! $message || ! $consent ) {
		mytheme_form_redirect( 'incomplete' );
	}

	$attachments = array();
	$tmp_dir     = '';
	if ( ! empty( $_FILES['mytheme_file']['name'] ) ) {
		$file = $_FILES['mytheme_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( UPLOAD_ERR_OK !== $file['error'] || $file['size'] > MYTHEME_MAX_UPLOAD || ! is_uploaded_file( $file['tmp_name'] ) ) {
			mytheme_form_redirect( 'file' );
		}
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], array( 'pdf' => 'application/pdf' ) );
		if ( 'pdf' !== $check['ext'] ) {
			mytheme_form_redirect( 'file' );
		}
		$tmp_dir = trailingslashit( get_temp_dir() ) . 'mytheme-' . wp_generate_password( 12, false );
		wp_mkdir_p( $tmp_dir );
		$name = sanitize_file_name( pathinfo( $file['name'], PATHINFO_FILENAME ) );
		$dest = trailingslashit( $tmp_dir ) . ( $name ? $name : 'attachment' ) . '.pdf';
		if ( ! move_uploaded_file( $file['tmp_name'], $dest ) ) {
			mytheme_form_redirect( 'file' );
		}
		$attachments[] = $dest;
	}

	$to = mytheme_opt( 'mytheme_recipient' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}

	$subject = sprintf( 'New message from the website: %s (%s)', $company, $country ? $country : 'country not given' );
	$body    = "Company: {$company}\nContact: {$contact}\nEmail: {$email}\nCountry: {$country}\n\nMessage:\n{$message}\n\n" .
		( $attachments ? 'A PDF is attached.' : 'No attachment.' ) .
		"\n\nSent from the form at " . home_url( '/' ) . ' on ' . wp_date( 'Y-m-d H:i' ) . '.';
	$headers = array( 'Reply-To: ' . str_replace( array( "\r", "\n" ), '', $contact ) . ' <' . $email . '>' );

	$sent = wp_mail( $to, $subject, $body, $headers, $attachments );

	foreach ( $attachments as $a ) {
		wp_delete_file( $a );
	}
	if ( $tmp_dir ) {
		@rmdir( $tmp_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	mytheme_form_redirect( $sent ? 'ok' : 'error' );
}

function mytheme_form_notice() {
	if ( empty( $_GET['form_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$s   = sanitize_key( $_GET['form_status'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$map = array(
		'ok'         => array( 'ok', 'Thank you. We have received your message and will reply within a few days.' ),
		'incomplete' => array( 'err', 'Some required information is missing. Check the required fields and the privacy checkbox.' ),
		'file'    => array( 'err', 'The file must be a PDF of 8 MB at most.' ),
		'limit'     => array( 'err', 'You have sent several forms in a row. Try again in a few minutes.' ),
		'error'      => array( 'err', 'The message could not be sent. Try again or write to us by email.' ),
	);
	if ( isset( $map[ $s ] ) ) {
		printf( '<p class="notice %s" role="status">%s</p>', esc_attr( $map[ $s ][0] ), esc_html( $map[ $s ][1] ) );
	}
}
