<?php
/**
 * Carga de estilos con la fecha de modificación como versión.
 * Evita que el navegador o la caché del hosting sirvan CSS antiguo tras actualizar el tema,
 * aunque se repita por error un número de versión.
 * Cambia el prefijo "mytheme" por el de tu tema.
 */
add_action( 'wp_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'mytheme-tokens', $uri . '/tokens.css', array(), (string) filemtime( $dir . '/tokens.css' ) );
	wp_enqueue_style( 'mytheme-base', $uri . '/base.css', array( 'mytheme-tokens' ), (string) filemtime( $dir . '/base.css' ) );
	wp_enqueue_style( 'mytheme', get_stylesheet_uri(), array( 'mytheme-base' ), (string) filemtime( $dir . '/style.css' ) );
} );
