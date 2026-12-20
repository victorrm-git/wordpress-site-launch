<?php
/**
 * Ajustes editables en Apariencia > Personalizar, con valores por defecto en el código.
 * Uso en plantillas: echo esc_html( mytheme_opt( 'mytheme_hero_title' ) );
 */
function mytheme_defaults() {
	return array(
		'mytheme_hero_title' => 'Titular de portada.',
		'mytheme_hero_lead'  => 'Una frase que diga qué hace la empresa y qué espera del visitante.',
		'mytheme_email'      => '',
		'mytheme_phone'      => '',
		'mytheme_address'    => '',
		'mytheme_vat'        => '',
		'mytheme_recipient'  => '',
		'mytheme_legal_url'  => '',
	);
}

function mytheme_opt( $key ) {
	$d = mytheme_defaults();
	return get_theme_mod( $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'mytheme_section', array( 'title' => 'Mi tema', 'priority' => 30 ) );
	$fields = array(
		'mytheme_hero_title' => array( 'Portada: titular', 'text', 'sanitize_text_field' ),
		'mytheme_hero_lead'  => array( 'Portada: texto', 'textarea', 'sanitize_textarea_field' ),
		'mytheme_email'      => array( 'Email de contacto (se muestra en la web)', 'email', 'sanitize_email' ),
		'mytheme_phone'      => array( 'Teléfono', 'text', 'sanitize_text_field' ),
		'mytheme_address'    => array( 'Dirección (pie de página)', 'text', 'sanitize_text_field' ),
		'mytheme_vat'        => array( 'Número de IVA', 'text', 'sanitize_text_field' ),
		'mytheme_recipient'  => array( 'Email que recibe el formulario (vacío: el del administrador)', 'email', 'sanitize_email' ),
		'mytheme_legal_url'  => array( 'Enlace al aviso legal', 'url', 'esc_url_raw' ),
	);
	foreach ( $fields as $id => $f ) {
		$wp_customize->add_setting( $id, array( 'default' => mytheme_defaults()[ $id ], 'sanitize_callback' => $f[2] ) );
		$wp_customize->add_control( $id, array( 'label' => $f[0], 'section' => 'mytheme_section', 'type' => $f[1] ) );
	}
} );
