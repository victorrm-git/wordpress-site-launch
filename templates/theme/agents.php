<?php
/**
 * Readiness for AI agents (ChatGPT, Claude, AI search engines...).
 *
 *  1. Content-Signal in robots.txt (what the content may be used for).
 *  2. Organization node in JSON-LD (home page).
 *  3. Markdown version of the home page, pages and posts (Accept: text/markdown or ?format=md).
 *  4. llms.txt generated from the site data.
 *  5. Read-only MCP server at /mcp and its Server Card.
 *  6. WebMCP tools for agents that browse the home page.
 *  7. About, Contact and Terms pages, created once as drafts.
 *
 * Usage:
 *  - Save it as inc/agents.php and load it from functions.php, after customizer.php:
 *      require_once get_template_directory() . '/inc/agents.php';
 *  - Fill in mytheme_agents_site() with real data. Whatever stays empty is not published.
 *  - Link the pages in footer.php: <?php echo mytheme_agents_footer_links(); ?>
 *  - Add the .htaccess block from references/10-ai-agents.md BEFORE requesting Markdown.
 * Texts for visitors come in English and Spanish. For another language, add its pages to
 * mytheme_agents_pages(); the other texts fall back to English.
 * Change the prefix "mytheme" / "MYTHEME" to your theme's.
 */
defined( 'ABSPATH' ) || exit;

// The site owner's decision: search yes, AI answers yes, model training no (https://contentsignals.org).
const MYTHEME_CONTENT_SIGNAL = 'search=yes, ai-input=yes, ai-train=no';

// Raise it when the MCP tools change.
const MYTHEME_MCP_VERSION = '1.0.0';

// MCP protocol versions. Modern ones (2026-07-28 onwards) have no session and no "initialize".
const MYTHEME_MCP_MODERN = array( '2026-07-28' );
const MYTHEME_MCP_LEGACY = array( '2025-11-25', '2025-06-18', '2025-03-26' );

// Raise it to create pages added later to mytheme_agents_pages().
const MYTHEME_AGENT_PAGES_VERSION = '1';

/* ── Site data: the only part to fill in ────────────────────── */

/**
 * Public data of the site in one language. Every part of this file uses it.
 * Do not invent data or add anything private: everything here is public.
 */
function mytheme_agents_site( $lang ) {
	$es = 'es' === $lang;
	return array(
		'type'        => 'Organization', // Or a schema.org subtype: LocalBusiness, ProfessionalService...
		'name'        => mytheme_agents_blog( 'name' ),
		'description' => mytheme_agents_blog( 'description' ),
		'email'       => function_exists( 'mytheme_opt' ) ? mytheme_opt( 'mytheme_email' ) : '',
		'form_url'    => mytheme_agents_home( $lang ) . '#contact-form',
		'city'        => '', // $es ? 'Sevilla' : 'Seville'.
		'country'     => '', // Two-letter ISO code: 'IE', 'ES'...
		'profiles'    => array(
			// 'LinkedIn' => 'https://www.linkedin.com/company/...',
		),
		'services'    => array(
			// array( 'name' => $es ? 'Servicio' : 'Service', 'description' => $es ? 'Qué incluye.' : 'What it includes.' ),
		),
	);
}

/** Title or tagline from Settings > General, without HTML entities (WordPress stores them escaped). */
function mytheme_agents_blog( $field ) {
	return html_entity_decode( get_bloginfo( $field ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Pages for agents and visitors: key => language => slug and title (also the footer label).
 * Only created in the site's active languages.
 */
function mytheme_agents_pages() {
	return array(
		'about'   => array(
			'es' => array( 'slug' => 'sobre-nosotros', 'title' => 'Sobre nosotros' ),
			'en' => array( 'slug' => 'about', 'title' => 'About' ),
		),
		'contact' => array(
			'es' => array( 'slug' => 'contacto', 'title' => 'Contacto' ),
			'en' => array( 'slug' => 'contact', 'title' => 'Contact' ),
		),
		'terms'   => array(
			'es' => array( 'slug' => 'condiciones-de-uso', 'title' => 'Condiciones de uso' ),
			'en' => array( 'slug' => 'terms', 'title' => 'Terms of use' ),
		),
	);
}

/* ── Languages and links (Polylang is optional) ──────────────────────────── */

function mytheme_agents_langs() {
	$langs = function_exists( 'pll_languages_list' ) ? pll_languages_list() : array();
	return $langs ? array_values( $langs ) : array( substr( get_locale(), 0, 2 ) );
}

function mytheme_agents_default_lang() {
	$lang = function_exists( 'pll_default_language' ) ? pll_default_language() : '';
	return $lang ? $lang : mytheme_agents_langs()[0];
}

/** The requested language, if the site has it; otherwise the page language; otherwise the default. */
function mytheme_agents_lang( $lang = '' ) {
	$langs = mytheme_agents_langs();
	if ( is_string( $lang ) && in_array( $lang, $langs, true ) ) {
		return $lang;
	}
	$current = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
	return in_array( $current, $langs, true ) ? $current : mytheme_agents_default_lang();
}

function mytheme_agents_home( $lang ) {
	return function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' );
}

/** URL of a published page from mytheme_agents_pages(), or '' if it does not exist or is a draft. */
function mytheme_agents_page_url( $key, $lang ) {
	$pages = mytheme_agents_pages();
	if ( empty( $pages[ $key ][ $lang ] ) ) {
		return '';
	}
	$page = get_page_by_path( $pages[ $key ][ $lang ]['slug'] );
	return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
}

function mytheme_agents_privacy_url( $lang ) {
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $id && function_exists( 'pll_get_post' ) ) {
		$translated = (int) pll_get_post( $id, $lang );
		$id         = $translated ? $translated : $id;
	}
	return ( $id && 'publish' === get_post_status( $id ) ) ? get_permalink( $id ) : '';
}

/** Published pages in one language: title => URL. */
function mytheme_agents_links( $lang, $with_privacy = true ) {
	$links = array();
	foreach ( mytheme_agents_pages() as $key => $langs ) {
		$url = mytheme_agents_page_url( $key, $lang );
		if ( $url ) {
			$links[ $langs[ $lang ]['title'] ] = $url;
		}
	}
	$privacy = $with_privacy ? mytheme_agents_privacy_url( $lang ) : '';
	if ( $privacy ) {
		$links[ 'es' === $lang ? 'Política de privacidad' : 'Privacy policy' ] = $privacy;
	}
	return $links;
}

function mytheme_agents_footer_links() {
	$out = '';
	foreach ( mytheme_agents_links( mytheme_agents_lang(), false ) as $label => $url ) {
		$out .= '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . "</a>\n";
	}
	return $out;
}

/* ── Responses ────────────────────────────────────────────────────────── */

/**
 * Keeps the current response out of every cache. The X-LiteSpeed-Cache-Control header
 * is not enough: the LiteSpeed Cache plugin sends its own at the end and overwrites it.
 * That is why its action and the constants it honours are used too.
 */
function mytheme_agents_no_cache() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( ! defined( 'LSCACHE_NO_CACHE' ) ) {
		define( 'LSCACHE_NO_CACHE', true );
	}
	do_action( 'litespeed_control_set_nocache', 'response for agents' );
	nocache_headers();
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
}

function mytheme_agents_json( $data, $pretty = false ) {
	return wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | ( $pretty ? JSON_PRETTY_PRINT : 0 ) );
}

/** Sends a response and ends the request. $body null = no body. */
function mytheme_agents_send( $status, $body, $type = 'application/json', $headers = array() ) {
	status_header( $status );
	header( 'Access-Control-Allow-Origin: *' );
	header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
	header( 'Access-Control-Allow-Headers: Content-Type, Accept, Mcp-Session-Id, Mcp-Protocol-Version, Mcp-Method, Mcp-Name' );
	header( 'X-Robots-Tag: noindex' );
	foreach ( $headers as $h ) {
		header( $h );
	}
	if ( null !== $body ) {
		header( 'Content-Type: ' . $type . '; charset=utf-8' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	exit;
}

/* ── 1. Content-Signal in robots.txt ───────────────────────────────────── */

// Highest priority: runs after SEO plugins. It has no effect if there is a physical robots.txt.
add_filter( 'robots_txt', function ( $output ) {
	if ( false !== stripos( $output, 'Content-Signal:' ) ) {
		return $output;
	}
	$line   = 'Content-Signal: ' . MYTHEME_CONTENT_SIGNAL;
	$result = preg_replace( '/^(User-agent:\s*\*)\s*$/mi', "$1\n" . $line, $output, 1, $count );
	return $count ? $result : "User-agent: *\n" . $line . "\n\n" . $output;
}, PHP_INT_MAX );

/* ── 2. Organization (JSON-LD) ─────────────────────────────────────────── */

add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$lang = mytheme_agents_lang();
	$site = mytheme_agents_site( $lang );
	$org  = array(
		'@context'      => 'https://schema.org',
		'@type'         => $site['type'],
		'@id'           => home_url( '/' ) . '#organization',
		'name'          => $site['name'],
		'url'           => home_url( '/' ),
		'description'   => $site['description'],
		'logo'          => get_site_icon_url( 512 ),
		'email'         => $site['email'],
		'knowsLanguage' => mytheme_agents_langs(),
		'sameAs'        => array_values( $site['profiles'] ),
	);
	if ( $site['city'] || $site['country'] ) {
		$org['address'] = array_filter( array(
			'@type'           => 'PostalAddress',
			'addressLocality' => $site['city'],
			'addressCountry'  => $site['country'],
		) );
	}
	if ( $site['email'] ) {
		$contact             = mytheme_agents_page_url( 'contact', $lang );
		$org['contactPoint'] = array(
			'@type'             => 'ContactPoint',
			'contactType'       => 'customer service',
			'email'             => $site['email'],
			'url'               => $contact ? $contact : $site['form_url'],
			'availableLanguage' => mytheme_agents_langs(),
		);
	}
	foreach ( $site['services'] as $s ) {
		$org['makesOffer'][] = array(
			'@type'       => 'Offer',
			'itemOffered' => array( '@type' => 'Service', 'name' => $s['name'], 'description' => $s['description'] ),
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $org ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 5 );

/* ── 3. Markdown ───────────────────────────────────────────────────────── */

/** Does the request prefer Markdown? ?format=md, or Accept with text/markdown weighing at least as much as text/html. */
function mytheme_agents_wants_markdown() {
	if ( isset( $_GET['format'] ) && 'md' === $_GET['format'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		return true;
	}
	$accept = isset( $_SERVER['HTTP_ACCEPT'] ) ? strtolower( $_SERVER['HTTP_ACCEPT'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$weight = array( 'text/markdown' => 0.0, 'text/html' => 0.0 );
	foreach ( explode( ',', $accept ) as $part ) {
		$bits = array_map( 'trim', explode( ';', $part ) );
		$type = array_shift( $bits );
		if ( ! isset( $weight[ $type ] ) ) {
			continue;
		}
		$q = 1.0;
		foreach ( $bits as $b ) {
			if ( 0 === strpos( $b, 'q=' ) ) {
				$q = (float) substr( $b, 2 );
			}
		}
		$weight[ $type ] = max( $weight[ $type ], $q );
	}
	return $weight['text/markdown'] > 0 && $weight['text/markdown'] >= $weight['text/html'];
}

function mytheme_agents_current_url() {
	return is_front_page() ? mytheme_agents_home( mytheme_agents_lang() ) : (string) get_permalink();
}

// The same URL returns HTML or Markdown depending on Accept.
add_action( 'send_headers', function () {
	if ( ! is_admin() ) {
		header( 'Vary: Accept', false );
	}
} );

add_action( 'wp_head', function () {
	if ( is_front_page() || is_singular() ) {
		echo '<link rel="alternate" type="text/markdown" href="' . esc_url( add_query_arg( 'format', 'md', mytheme_agents_current_url() ) ) . "\">\n";
	}
}, 6 );

add_action( 'template_redirect', function () {
	if ( is_feed() || is_404() || ( ! is_front_page() && ! is_singular() ) || ! mytheme_agents_wants_markdown() ) {
		return;
	}
	$lang  = mytheme_agents_lang();
	$url   = mytheme_agents_current_url();
	$title = html_entity_decode( wp_get_document_title(), ENT_QUOTES, 'UTF-8' );
	$links = '';
	foreach ( mytheme_agents_links( $lang ) as $label => $href ) {
		$links .= '- [' . $label . '](' . $href . ")\n";
	}

	// If this got into the cache, visitors would see Markdown instead of the site.
	mytheme_agents_no_cache();
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'Vary: Accept', false );
	header( 'X-Robots-Tag: noindex' );

	ob_start( function ( $html ) use ( $lang, $url, $title, $links ) {
		$body = $html;
		if ( preg_match( '/<main\b[^>]*>(.*)<\/main>/is', $html, $m ) || preg_match( '/<body\b[^>]*>(.*)<\/body>/is', $html, $m ) ) {
			$body = $m[1];
		}
		return "---\ntitle: " . mytheme_agents_json( $title ) . "\nurl: " . $url . "\nlanguage: " . $lang . "\n---\n\n"
			. mytheme_agents_html_to_md( $body ) . "\n" . ( $links ? "\n---\n\n" . $links : '' );
	} );
}, 1 );

/** Simple HTML to Markdown. Drops scripts, forms, menus and hidden elements. */
function mytheme_agents_html_to_md( $html ) {
	if ( ! class_exists( 'DOMDocument' ) ) {
		return trim( preg_replace( "/\n{3,}/", "\n\n", wp_strip_all_tags( $html ) ) );
	}
	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div id="agents-md-root">' . $html . '</div>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$root = $doc->getElementById( 'agents-md-root' );
	if ( ! $root ) {
		return trim( wp_strip_all_tags( $html ) );
	}

	// Code blocks are set aside so that the whitespace cleanup does not touch them.
	$code = array();
	$md   = mytheme_agents_md_children( $root, $code );
	$md   = preg_replace( '/[ \t]+/', ' ', $md );
	$md   = preg_replace( "/ ?\n ?/", "\n", $md );
	$md   = preg_replace( "/\n{3,}/", "\n\n", $md );
	$md   = preg_replace( '/(\S) ([.,;:!?)])(?=\s|$)/m', '$1$2', $md );
	return trim( strtr( $md, $code ) );
}

function mytheme_agents_md_children( $node, &$code ) {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		$out .= mytheme_agents_md_node( $child, $code );
	}
	return $out;
}

function mytheme_agents_md_inline( $text ) {
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

function mytheme_agents_md_keep( $text, &$code ) {
	$key          = "\x02" . count( $code ) . "\x03";
	$code[ $key ] = $text;
	return $key;
}

function mytheme_agents_md_node( $node, &$code ) {
	if ( $node instanceof DOMText ) {
		return preg_replace( '/\s+/u', ' ', $node->nodeValue );
	}
	if ( ! $node instanceof DOMElement ) {
		return '';
	}
	$tag  = strtolower( $node->tagName );
	$skip = array( 'script', 'style', 'svg', 'noscript', 'template', 'form', 'button', 'input', 'select', 'textarea', 'iframe', 'nav', 'label' );
	if ( in_array( $tag, $skip, true ) || 'true' === $node->getAttribute( 'aria-hidden' ) || $node->hasAttribute( 'hidden' )
		|| preg_match( '/display\s*:\s*none|left\s*:\s*-\d{3,}px/i', $node->getAttribute( 'style' ) ) ) {
		return '';
	}

	if ( 'pre' === $tag ) {
		return "\n\n" . mytheme_agents_md_keep( "```\n" . trim( $node->textContent, "\r\n" ) . "\n```", $code ) . "\n\n";
	}
	if ( 'code' === $tag ) {
		return mytheme_agents_md_keep( '`' . $node->textContent . '`', $code );
	}
	if ( 'br' === $tag ) {
		return "\n";
	}
	if ( 'hr' === $tag ) {
		return "\n\n---\n\n";
	}
	if ( 'img' === $tag ) {
		$src = $node->getAttribute( 'src' );
		return ( '' === $src || 0 === strpos( $src, 'data:' ) ) ? '' : '![' . $node->getAttribute( 'alt' ) . '](' . $src . ')';
	}
	if ( 'table' === $tag ) {
		$rows = array();
		foreach ( $node->getElementsByTagName( 'tr' ) as $tr ) {
			$cells = array();
			foreach ( $tr->childNodes as $cell ) {
				if ( $cell instanceof DOMElement && in_array( strtolower( $cell->tagName ), array( 'td', 'th' ), true ) ) {
					$cells[] = str_replace( '|', '\|', mytheme_agents_md_inline( mytheme_agents_md_children( $cell, $code ) ) );
				}
			}
			if ( $cells ) {
				$rows[] = '| ' . implode( ' | ', $cells ) . ' |';
				if ( 1 === count( $rows ) ) {
					$rows[] = '|' . str_repeat( ' --- |', count( $cells ) );
				}
			}
		}
		return $rows ? "\n\n" . implode( "\n", $rows ) . "\n\n" : '';
	}
	if ( 'ul' === $tag || 'ol' === $tag ) {
		$out = "\n\n";
		$i   = 1;
		foreach ( $node->childNodes as $li ) {
			if ( ! $li instanceof DOMElement || 'li' !== strtolower( $li->tagName ) ) {
				continue;
			}
			$text = mytheme_agents_md_inline( mytheme_agents_md_children( $li, $code ) );
			if ( '' !== $text ) {
				$out .= ( 'ol' === $tag ? $i++ . '.' : '-' ) . ' ' . $text . "\n";
			}
		}
		return $out . "\n";
	}

	$inner = mytheme_agents_md_children( $node, $code );
	if ( 'blockquote' === $tag ) {
		return "\n\n> " . str_replace( "\n", "\n> ", trim( preg_replace( "/\n\s*\n+/", "\n\n", $inner ) ) ) . "\n\n";
	}
	if ( in_array( $tag, array( 'div', 'section', 'article', 'header', 'footer', 'aside', 'figure', 'main', 'dl', 'dt', 'dd' ), true ) ) {
		return "\n" . $inner . "\n";
	}
	$text = mytheme_agents_md_inline( $inner );
	if ( preg_match( '/^h([1-6])$/', $tag, $m ) ) {
		return '' === $text ? '' : "\n\n" . str_repeat( '#', (int) $m[1] ) . ' ' . $text . "\n\n";
	}
	if ( 'p' === $tag ) {
		return '' === $text ? '' : "\n\n" . $text . "\n\n";
	}
	if ( 'strong' === $tag || 'b' === $tag ) {
		return '' === $text ? '' : ' **' . $text . '** ';
	}
	if ( 'em' === $tag || 'i' === $tag ) {
		return '' === $text ? '' : ' _' . $text . '_ ';
	}
	if ( 'a' === $tag ) {
		$text = '' === $text ? $node->getAttribute( 'aria-label' ) : $text;
		$href = $node->getAttribute( 'href' );
		return ( '' === $text || '' === $href || 0 === stripos( $href, 'javascript:' ) ) ? $text : ' [' . $text . '](' . $href . ') ';
	}
	return $inner;
}

/* ── 4. llms.txt (https://llmstxt.org) ─────────────────────────────────── */

/** Title, summary and sections that contain only links. It has no effect if there is a physical llms.txt. */
function mytheme_agents_llms_txt() {
	$lang = mytheme_agents_default_lang();
	$es   = 'es' === $lang;
	$site = mytheme_agents_site( $lang );
	$home = mytheme_agents_home( $lang );

	$md  = '# ' . $site['name'] . "\n\n";
	$md .= $site['description'] ? '> ' . $site['description'] . "\n\n" : '';
	$md .= ( $es
		? 'La portada, las páginas y las entradas también están en Markdown: envía `Accept: text/markdown` o añade `?format=md` a la URL.'
		: 'The home page, pages and posts are also available as Markdown: send `Accept: text/markdown` or add `?format=md` to the URL.' ) . "\n\n";

	$md .= $es ? "## Páginas\n\n" : "## Pages\n\n";
	foreach ( mytheme_agents_langs() as $l ) {
		$md .= '- [' . $site['name'] . ' (' . $l . ')](' . mytheme_agents_home( $l ) . ")\n";
	}
	foreach ( mytheme_agents_links( $lang ) as $label => $url ) {
		$md .= '- [' . $label . '](' . $url . ")\n";
	}
	if ( $site['services'] ) {
		$md .= $es ? "\n## Servicios\n\n" : "\n## Services\n\n";
		foreach ( $site['services'] as $s ) {
			$md .= '- [' . $s['name'] . '](' . $home . '): ' . $s['description'] . "\n";
		}
	}
	if ( $site['profiles'] ) {
		$md .= $es ? "\n## Perfiles\n\n" : "\n## Profiles\n\n";
		foreach ( $site['profiles'] as $label => $url ) {
			$md .= '- [' . $label . '](' . $url . ")\n";
		}
	}
	$md .= $es ? "\n## Para agentes de IA\n\n" : "\n## For AI agents\n\n";
	$md .= '- [MCP](' . home_url( '/mcp' ) . '): ' . ( $es ? 'servidor de solo lectura (Streamable HTTP)' : 'read-only server (Streamable HTTP)' ) . "\n";
	$md .= '- [MCP Server Card](' . home_url( '/mcp/server-card' ) . '): ' . ( $es ? 'datos de conexión' : 'connection details' ) . "\n";
	return $md;
}

/* ── 5. MCP server (read-only) and Server Card ──────────────────────── */

function mytheme_agents_mcp_info() {
	return array(
		'name'    => sanitize_title( mytheme_agents_blog( 'name' ) ) . '-site',
		'title'   => mytheme_agents_blog( 'name' ),
		'version' => MYTHEME_MCP_VERSION,
	);
}

/** Server Card (SEP-2127) plus the fields of the SEP-1649 draft, which some checkers still read. */
function mytheme_agents_mcp_card() {
	$site = mytheme_agents_site( mytheme_agents_default_lang() );
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return array(
		'$schema'         => 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json',
		'name'            => implode( '.', array_reverse( explode( '.', $host ) ) ) . '/site',
		'title'           => $site['name'],
		'version'         => MYTHEME_MCP_VERSION,
		'description'     => $site['description'] ? $site['description'] : $site['name'],
		'websiteUrl'      => home_url( '/' ),
		'remotes'         => array(
			array(
				'type'                      => 'streamable-http',
				'url'                       => home_url( '/mcp' ),
				'supportedProtocolVersions' => array_merge( MYTHEME_MCP_MODERN, MYTHEME_MCP_LEGACY ),
			),
		),
		'serverInfo'      => mytheme_agents_mcp_info(),
		'protocolVersion' => MYTHEME_MCP_MODERN[0],
		'transport'       => array( 'type' => 'streamable-http', 'endpoint' => home_url( '/mcp' ) ),
		'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
		'authentication'  => array( 'required' => false ),
	);
}

/** Tools: public data only, no side effects. To get in touch, the agent uses the form or the email. */
function mytheme_agents_mcp_tools() {
	$name   = mytheme_agents_blog( 'name' );
	$schema = array(
		'type'                 => 'object',
		'properties'           => array(
			'lang' => array(
				'type'        => 'string',
				'enum'        => mytheme_agents_langs(),
				'description' => 'Response language. Default: ' . mytheme_agents_default_lang() . '.',
			),
		),
		'additionalProperties' => false,
	);
	$hints  = array( 'readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false );
	$tools  = array(
		'get_site_info'    => array( 'Get site information', "What {$name} does, its public profiles and main pages." ),
		'list_services'    => array( 'List services', "Services offered by {$name}." ),
		'get_contact_info' => array( 'Get contact information', "How to contact {$name}: email, form and location." ),
	);
	$out    = array();
	foreach ( $tools as $id => $t ) {
		$out[] = array( 'name' => $id, 'title' => $t[0], 'description' => $t[1], 'inputSchema' => $schema, 'annotations' => $hints );
	}
	return $out;
}

/** Runs a tool. null if it does not exist. */
function mytheme_agents_mcp_call( $name, $args ) {
	$asked = isset( $args['lang'] ) ? $args['lang'] : mytheme_agents_default_lang();
	$lang  = mytheme_agents_lang( $asked );
	$site  = mytheme_agents_site( $lang );
	switch ( $name ) {
		case 'get_site_info':
			return array(
				'name'        => $site['name'],
				'description' => $site['description'],
				'website'     => mytheme_agents_home( $lang ),
				'languages'   => mytheme_agents_langs(),
				'profiles'    => (object) $site['profiles'],
				'pages'       => (object) mytheme_agents_links( $lang ),
			);
		case 'list_services':
			return array( 'services' => $site['services'] );
		case 'get_contact_info':
			return array_filter( array(
				'email'        => $site['email'],
				'contact_form' => $site['form_url'],
				'contact_page' => mytheme_agents_page_url( 'contact', $lang ),
				'city'         => $site['city'],
				'country'      => $site['country'],
			) );
	}
	return null;
}

function mytheme_agents_mcp_error( $id, $code, $message, $data = null ) {
	$error = array( 'code' => $code, 'message' => $message );
	if ( null !== $data ) {
		$error['data'] = $data;
	}
	return array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => $error );
}

function mytheme_agents_header( $name ) {
	$key   = 'HTTP_' . strtoupper( str_replace( '-', '_', $name ) );
	$value = isset( $_SERVER[ $key ] ) ? trim( $_SERVER[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( preg_match( '/^=\?base64\?(.*)\?=$/', $value, $m ) ) {
		$value = (string) base64_decode( $m[1], true );
	}
	return $value;
}

/**
 * Handles one JSON-RPC message. Returns array( HTTP status, response or null for a notification ).
 * Modern clients send the version in every request (_meta); earlier ones start with "initialize".
 */
function mytheme_agents_mcp_handle( $msg ) {
	if ( ! is_array( $msg ) || ! isset( $msg['jsonrpc'], $msg['method'] ) || '2.0' !== $msg['jsonrpc'] || ! is_string( $msg['method'] ) ) {
		return array( 400, mytheme_agents_mcp_error( is_array( $msg ) && isset( $msg['id'] ) ? $msg['id'] : null, -32600, 'Invalid request' ) );
	}
	if ( ! array_key_exists( 'id', $msg ) ) {
		return array( 202, null );
	}
	$id     = $msg['id'];
	$method = $msg['method'];
	$params = isset( $msg['params'] ) && is_array( $msg['params'] ) ? $msg['params'] : array();
	$meta   = isset( $params['_meta'] ) && is_array( $params['_meta'] ) ? $params['_meta'] : array();
	$modern = isset( $meta['io.modelcontextprotocol/protocolVersion'] );
	$all    = array_merge( MYTHEME_MCP_MODERN, MYTHEME_MCP_LEGACY );
	$tool   = isset( $params['name'] ) && is_string( $params['name'] ) ? $params['name'] : '';

	if ( $modern ) {
		$version = $meta['io.modelcontextprotocol/protocolVersion'];
		if ( mytheme_agents_header( 'Mcp-Protocol-Version' ) !== $version || mytheme_agents_header( 'Mcp-Method' ) !== $method
			|| ( 'tools/call' === $method && mytheme_agents_header( 'Mcp-Name' ) !== $tool ) ) {
			return array( 400, mytheme_agents_mcp_error( $id, -32020, 'Header mismatch: MCP headers do not match the request body' ) );
		}
		if ( ! in_array( $version, MYTHEME_MCP_MODERN, true ) ) {
			return array( 400, mytheme_agents_mcp_error( $id, -32022, 'Unsupported protocol version', array( 'supported' => $all, 'requested' => $version ) ) );
		}
	}

	$cacheable    = false;
	$capabilities = array( 'tools' => array( 'listChanged' => false ) );
	$instructions = 'Read-only server with the public information of ' . mytheme_agents_blog( 'name' ) . '. To get in touch, use the email or the contact form returned by get_contact_info.';

	if ( $modern && 'server/discover' === $method ) {
		$cacheable = true;
		$result    = array( 'supportedVersions' => $all, 'capabilities' => $capabilities, 'instructions' => $instructions );
	} elseif ( ! $modern && 'initialize' === $method ) {
		$asked  = isset( $params['protocolVersion'] ) ? $params['protocolVersion'] : '';
		$result = array(
			'protocolVersion' => in_array( $asked, MYTHEME_MCP_LEGACY, true ) ? $asked : MYTHEME_MCP_LEGACY[0],
			'capabilities'    => $capabilities,
			'serverInfo'      => mytheme_agents_mcp_info(),
			'instructions'    => $instructions,
		);
	} elseif ( ! $modern && 'ping' === $method ) {
		$result = new stdClass();
	} elseif ( 'tools/list' === $method ) {
		$cacheable = true;
		$result    = array( 'tools' => mytheme_agents_mcp_tools() );
	} elseif ( 'tools/call' === $method ) {
		$data = mytheme_agents_mcp_call( $tool, isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array() );
		if ( null === $data ) {
			return array( 200, mytheme_agents_mcp_error( $id, -32602, 'Unknown tool: ' . $tool ) );
		}
		$result = array(
			'content'           => array( array( 'type' => 'text', 'text' => mytheme_agents_json( $data, true ) ) ),
			'structuredContent' => $data,
			'isError'           => false,
		);
	} else {
		return array( $modern ? 404 : 200, mytheme_agents_mcp_error( $id, -32601, 'Method not found: ' . $method ) );
	}

	if ( $modern ) {
		$result['resultType'] = 'complete';
		$result['_meta']      = array( 'io.modelcontextprotocol/serverInfo' => mytheme_agents_mcp_info() );
		if ( $cacheable ) {
			$result['ttlMs']      = HOUR_IN_SECONDS * 1000;
			$result['cacheScope'] = 'public';
		}
	}
	return array( 200, array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ) );
}

/** Own routes: /mcp, the Server Card and llms.txt. Early on init, before redirects and the 404. */
add_action( 'init', function () {
	$path = '/' . trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$base = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$hour   = array( 'Cache-Control: public, max-age=3600' );

	if ( '/llms.txt' === $path ) {
		mytheme_agents_send( 200, mytheme_agents_llms_txt(), 'text/plain', $hour );
	}
	// /mcp/server-card is the recommended path; some checkers still look for the .well-known one.
	if ( in_array( $path, array( '/mcp/server-card', '/.well-known/mcp/server-card.json' ), true ) ) {
		mytheme_agents_send( 'OPTIONS' === $method ? 204 : 200, 'OPTIONS' === $method ? null : mytheme_agents_json( mytheme_agents_mcp_card(), true ), 'application/json', $hour );
	}
	if ( '/mcp' !== $path ) {
		return;
	}

	mytheme_agents_no_cache();
	$no_store = array( 'Cache-Control: no-store' );
	if ( 'OPTIONS' === $method ) {
		mytheme_agents_send( 204, null, '', $no_store );
	}
	if ( 'POST' !== $method ) {
		mytheme_agents_send( 405, null, '', array( 'Cache-Control: no-store', 'Allow: POST, OPTIONS' ) );
	}
	$raw = (string) file_get_contents( 'php://input', false, null, 0, 65537 );
	if ( strlen( $raw ) > 65536 ) {
		mytheme_agents_send( 413, mytheme_agents_json( mytheme_agents_mcp_error( null, -32600, 'Request too large' ) ), 'application/json', $no_store );
	}
	$msg = json_decode( $raw, true );
	if ( ! is_array( $msg ) ) {
		mytheme_agents_send( 400, mytheme_agents_json( mytheme_agents_mcp_error( null, -32700, 'Parse error' ) ), 'application/json', $no_store );
	}
	list( $status, $response ) = mytheme_agents_mcp_handle( $msg );
	mytheme_agents_send( $status, null === $response ? null : mytheme_agents_json( $response ), 'application/json', $no_store );
}, 0 );

/* ── 6. WebMCP: tools for agents in the browser ──────────────── */

// fill_contact_form fills in quote-form.html but does not send it: the person accepts the privacy policy and presses Send.
add_action( 'wp_footer', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$lang = mytheme_agents_lang();
	$data = array(
		'name'     => mytheme_agents_blog( 'name' ),
		'info'     => mytheme_agents_mcp_call( 'get_site_info', array( 'lang' => $lang ) ),
		'services' => mytheme_agents_mcp_call( 'list_services', array( 'lang' => $lang ) ),
		'contact'  => mytheme_agents_mcp_call( 'get_contact_info', array( 'lang' => $lang ) ),
	);
	?>
<script>
(function () {
	// document.modelContext is the current name; navigator.modelContext, the one in older Chrome versions.
	var mc = document.modelContext || navigator.modelContext;
	if (!mc || typeof mc.registerTool !== 'function') return;
	var DATA = <?php echo wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); // phpcs:ignore WordPress.Security.EscapeOutput ?>;

	function register(tool) {
		try {
			var r = mc.registerTool(tool);
			if (r && typeof r.catch === 'function') r.catch(function () {});
		} catch (e) { /* unsupported or already registered */ }
	}
	function reader(name, description, value) {
		register({
			name: name,
			description: description,
			inputSchema: { type: 'object', properties: {} },
			annotations: { readOnlyHint: true },
			execute: async function () { return JSON.stringify(value); }
		});
	}
	reader('get_site_info', 'What ' + DATA.name + ' does, its public profiles and main pages.', DATA.info);
	reader('list_services', 'Services offered by ' + DATA.name + '.', DATA.services);
	reader('get_contact_info', 'How to contact ' + DATA.name + '.', DATA.contact);

	var form = document.querySelector('#contact-form form');
	if (!form) return;
	register({
		name: 'fill_contact_form',
		description: 'Fill in the contact form of ' + DATA.name + ' with the user\'s own details. It does not send it: the user reviews it, accepts the privacy policy and presses the button.',
		inputSchema: {
			type: 'object',
			properties: {
				company: { type: 'string', description: 'Company name.' },
				contact: { type: 'string', description: 'Name of the contact person.' },
				email: { type: 'string', format: 'email', description: 'Email for the reply.' },
				message: { type: 'string', description: 'What the person needs.' }
			},
			required: ['company', 'contact', 'email', 'message']
		},
		annotations: { readOnlyHint: false },
		execute: async function (input) {
			['company', 'contact', 'email', 'message'].forEach(function (key) {
				var field = form.elements['mytheme_' + key];
				if (field) field.value = input[key] || '';
			});
			form.scrollIntoView();
			return 'Form filled in but not sent. Ask the user to review it, accept the privacy policy and press the send button.';
		}
	});
})();
</script>
	<?php
}, 20 );

/* ── 7. About, Contact and Terms pages ─────────────────── */

/** Initial text (blocks). The brackets are data to complete: that is why pages are created as drafts. */
function mytheme_agents_page_content( $key, $lang ) {
	$es   = 'es' === $lang;
	$site = mytheme_agents_site( $lang );
	$p    = function ( $html ) {
		return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->\n\n";
	};
	$h    = function ( $text ) {
		return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $text ) . "</h2>\n<!-- /wp:heading -->\n\n";
	};
	$name = esc_html( $site['name'] );
	$mail = $site['email'] ? '<a href="mailto:' . esc_attr( $site['email'] ) . '">' . esc_html( $site['email'] ) . '</a>' : '[EMAIL]';

	if ( 'about' === $key ) {
		$out  = $p( $site['description'] ? esc_html( $site['description'] ) : ( $es ? '[QUÉ HACE LA EMPRESA Y PARA QUIÉN]' : '[WHAT THE COMPANY DOES AND FOR WHOM]' ) );
		$out .= $p( $es ? '[QUIÉN ESTÁ DETRÁS, DESDE CUÁNDO Y DÓNDE]' : '[WHO IS BEHIND IT, SINCE WHEN AND WHERE]' );
		if ( $site['services'] ) {
			$out .= $h( $es ? 'Servicios' : 'Services' );
			foreach ( $site['services'] as $s ) {
				$out .= $p( '<strong>' . esc_html( $s['name'] ) . ':</strong> ' . esc_html( $s['description'] ) );
			}
		}
		return $out;
	}
	if ( 'contact' === $key ) {
		return $p( '<strong>Email:</strong> ' . $mail )
			. $p( '<a href="' . esc_url( $site['form_url'] ) . '">' . ( $es ? 'Formulario de contacto' : 'Contact form' ) . '</a>' );
	}
	$signal = ' (<code>' . esc_html( MYTHEME_CONTENT_SIGNAL ) . '</code>)';
	return $es
		? $h( 'Titular' ) . $p( 'Este sitio web es de ' . $name . '. Contacto: ' . $mail . '.' )
			. $h( 'Uso del sitio' ) . $p( 'Puedes navegar y leer el contenido libremente. No está permitido usarlo con fines ilícitos, intentar acceder sin autorización a sus sistemas ni enviar spam con sus formularios.' )
			. $h( 'Propiedad intelectual' ) . $p( 'Los textos, las imágenes y el diseño son de ' . $name . ' o se usan con permiso. Puedes citar fragmentos breves con un enlace a la fuente.' )
			. $h( 'Uso por sistemas de inteligencia artificial' ) . $p( '[REVISAR SI CAMBIAS LA SEÑAL] El contenido puede usarse en buscadores y para responder a preguntas citando la fuente, pero no para entrenar modelos de IA, como se declara en robots.txt' . $signal . '.' )
			. $h( 'Ley aplicable' ) . $p( 'Estas condiciones se rigen por la legislación de [PAÍS].' )
		: $h( 'Owner' ) . $p( 'This website belongs to ' . $name . '. Contact: ' . $mail . '.' )
			. $h( 'Use of the site' ) . $p( 'You may browse and read the content freely. You may not use it for unlawful purposes, try to access its systems without authorisation or send spam through its forms.' )
			. $h( 'Intellectual property' ) . $p( 'Texts, images and design belong to ' . $name . ' or are used with permission. You may quote short excerpts with a link to the source.' )
			. $h( 'Use by artificial intelligence systems' ) . $p( '[REVIEW IF YOU CHANGE THE SIGNAL] Content may be used by search engines and to answer questions with attribution, but not to train AI models, as declared in robots.txt' . $signal . '.' )
			. $h( 'Governing law' ) . $p( 'These terms are governed by the laws of [COUNTRY].' );
}

/** Creates the missing pages the first time an administrator opens wp-admin. Never touches existing ones. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || ! current_user_can( 'publish_pages' ) || get_option( 'mytheme_agent_pages_version' ) === MYTHEME_AGENT_PAGES_VERSION ) {
		return;
	}
	foreach ( mytheme_agents_pages() as $key => $langs ) {
		$ids = array();
		foreach ( array_intersect_key( $langs, array_flip( mytheme_agents_langs() ) ) as $lang => $def ) {
			$existing = get_page_by_path( $def['slug'] );
			if ( $existing ) {
				$ids[ $lang ] = $existing->ID;
				continue;
			}
			$id = wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $def['title'],
				'post_name'    => $def['slug'],
				'post_content' => mytheme_agents_page_content( $key, $lang ),
			) );
			if ( ! $id ) {
				continue;
			}
			$ids[ $lang ] = $id;
			if ( function_exists( 'pll_set_post_language' ) ) {
				pll_set_post_language( $id, $lang );
			}
		}
		if ( count( $ids ) > 1 && function_exists( 'pll_save_post_translations' ) ) {
			pll_save_post_translations( $ids );
		}
	}
	update_option( 'mytheme_agent_pages_version', MYTHEME_AGENT_PAGES_VERSION, false );
} );
