<?php
/**
 * Loads the styles with their modification date as version.
 * The browser and the hosting cache then never serve old CSS after a theme update,
 * even if a version number is repeated by mistake.
 * Change the prefix "mytheme" to your theme's.
 */
add_action( 'wp_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'mytheme-tokens', $uri . '/tokens.css', array(), (string) filemtime( $dir . '/tokens.css' ) );
	wp_enqueue_style( 'mytheme-base', $uri . '/base.css', array( 'mytheme-tokens' ), (string) filemtime( $dir . '/base.css' ) );
	wp_enqueue_style( 'mytheme', get_stylesheet_uri(), array( 'mytheme-base' ), (string) filemtime( $dir . '/style.css' ) );
} );
