<?php
/**
 * Formulario de contacto o presupuesto sin plugins.
 * - Nonce, campo trampa para bots, límite de 3 envíos por IP cada 10 minutos.
 * - Adjunto opcional solo PDF, máximo MYTHEME_MAX_UPLOAD, borrado tras enviarlo.
 * - Envío con wp_mail (configura WP Mail SMTP para que no acabe en spam).
 * Requiere mytheme_opt() de customizer.php. El HTML del formulario está en quote-form.html.
 */
define( 'MYTHEME_MAX_UPLOAD', 8 * 1024 * 1024 ); // 8 MB.

add_action( 'admin_post_nopriv_mytheme_form', 'mytheme_handle_form' );
add_action( 'admin_post_mytheme_form', 'mytheme_handle_form' );

function mytheme_form_redirect( $status ) {
	$url = add_query_arg( 'formulario', $status, home_url( '/' ) ) . '#formulario';
	wp_safe_redirect( $url );
	exit;
}

function mytheme_handle_form() {
	if ( ! isset( $_POST['mytheme_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mytheme_nonce'] ) ), 'mytheme_form' ) ) {
		mytheme_form_redirect( 'error' );
	}

	// Trampa para bots: campo oculto que una persona deja vacío.
	if ( ! empty( $_POST['mytheme_website'] ) ) {
		mytheme_form_redirect( 'ok' );
	}

	// Límite sencillo: 3 envíos por IP cada 10 minutos.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'mytheme_q_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 3 ) {
		mytheme_form_redirect( 'limite' );
	}
	set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

	$company  = isset( $_POST['mytheme_company'] ) ? sanitize_text_field( wp_unslash( $_POST['mytheme_company'] ) ) : '';
	$contact  = isset( $_POST['mytheme_contact'] ) ? sanitize_text_field( wp_unslash( $_POST['mytheme_contact'] ) ) : '';
	$email    = isset( $_POST['mytheme_email'] ) ? sanitize_email( wp_unslash( $_POST['mytheme_email'] ) ) : '';
	$country  = isset( $_POST['mytheme_country'] ) ? sanitize_text_field( wp_unslash( $_POST['mytheme_country'] ) ) : '';
	$products = isset( $_POST['mytheme_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mytheme_message'] ) ) : '';
	$consent  = ! empty( $_POST['mytheme_consent'] );

	if ( ! $company || ! $contact || ! is_email( $email ) || ! $products || ! $consent ) {
		mytheme_form_redirect( 'incompleto' );
	}

	$attachments = array();
	$tmp_dir     = '';
	if ( ! empty( $_FILES['mytheme_file']['name'] ) ) {
		$file = $_FILES['mytheme_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( UPLOAD_ERR_OK !== $file['error'] || $file['size'] > MYTHEME_MAX_UPLOAD || ! is_uploaded_file( $file['tmp_name'] ) ) {
			mytheme_form_redirect( 'archivo' );
		}
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], array( 'pdf' => 'application/pdf' ) );
		if ( 'pdf' !== $check['ext'] ) {
			mytheme_form_redirect( 'archivo' );
		}
		$tmp_dir = trailingslashit( get_temp_dir() ) . 'mytheme-' . wp_generate_password( 12, false );
		wp_mkdir_p( $tmp_dir );
		$name = sanitize_file_name( pathinfo( $file['name'], PATHINFO_FILENAME ) );
		$dest = trailingslashit( $tmp_dir ) . ( $name ? $name : 'adjunto' ) . '.pdf';
		if ( ! move_uploaded_file( $file['tmp_name'], $dest ) ) {
			mytheme_form_redirect( 'archivo' );
		}
		$attachments[] = $dest;
	}

	$to = mytheme_opt( 'mytheme_recipient' );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}

	$subject = sprintf( 'Nuevo mensaje desde la web: %s (%s)', $company, $country ? $country : 'país no indicado' );
	$body    = "Empresa: {$company}\nContacto: {$contact}\nEmail: {$email}\nPaís: {$country}\n\nMensaje:\n{$products}\n\n" .
		( $attachments ? 'Se adjunta un PDF.' : 'Sin adjunto.' ) .
		"\n\nEnviado desde el formulario de " . home_url( '/' ) . ' el ' . wp_date( 'd/m/Y H:i' ) . '.';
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
	if ( empty( $_GET['formulario'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$s   = sanitize_key( $_GET['formulario'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$map = array(
		'ok'         => array( 'ok', 'Gracias. Hemos recibido tu mensaje y te responderemos en pocos días.' ),
		'incompleto' => array( 'err', 'Faltan datos obligatorios. Revisa los campos obligatorios y la casilla de privacidad.' ),
		'archivo'    => array( 'err', 'El archivo debe ser un PDF de 8 MB como máximo.' ),
		'limite'     => array( 'err', 'Has enviado varios formularios seguidos. Inténtalo de nuevo en unos minutos.' ),
		'error'      => array( 'err', 'No se ha podido enviar. Inténtalo de nuevo o escríbenos por email.' ),
	);
	if ( isset( $map[ $s ] ) ) {
		printf( '<p class="notice %s" role="status">%s</p>', esc_attr( $map[ $s ][0] ), esc_html( $map[ $s ][1] ) );
	}
}
