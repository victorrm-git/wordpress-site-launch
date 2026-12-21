<?php
/**
 * Settings editable in Appearance > Customize, with defaults in the code.
 * Usage in templates: echo esc_html( mytheme_opt( 'mytheme_hero_title' ) );
 */
function mytheme_defaults() {
	return array(
		'mytheme_hero_title' => 'Home page headline.',
		'mytheme_hero_lead'  => 'One sentence that says what the company does and what it expects from the visitor.',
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
	$wp_customize->add_section( 'mytheme_section', array( 'title' => 'My theme', 'priority' => 30 ) );
	$fields = array(
		'mytheme_hero_title' => array( 'Home page: headline', 'text', 'sanitize_text_field' ),
		'mytheme_hero_lead'  => array( 'Home page: text', 'textarea', 'sanitize_textarea_field' ),
		'mytheme_email'      => array( 'Contact email (shown on the site)', 'email', 'sanitize_email' ),
		'mytheme_phone'      => array( 'Phone', 'text', 'sanitize_text_field' ),
		'mytheme_address'    => array( 'Address (footer)', 'text', 'sanitize_text_field' ),
		'mytheme_vat'        => array( 'VAT number', 'text', 'sanitize_text_field' ),
		'mytheme_recipient'  => array( 'Email that receives the form (empty: the administrator\'s)', 'email', 'sanitize_email' ),
		'mytheme_legal_url'  => array( 'Link to the legal notice', 'url', 'esc_url_raw' ),
	);
	foreach ( $fields as $id => $f ) {
		$wp_customize->add_setting( $id, array( 'default' => mytheme_defaults()[ $id ], 'sanitize_callback' => $f[2] ) );
		$wp_customize->add_control( $id, array( 'label' => $f[0], 'section' => 'mytheme_section', 'type' => $f[1] ) );
	}
} );
