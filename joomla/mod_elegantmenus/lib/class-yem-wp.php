<?php
/**
 * The few WordPress helpers the shared settings / renderer classes use, mapped
 * onto Joomla. The build step rewrites their calls to YEM_WP::name(), so nothing
 * is added to the global function namespace.
 */

defined( '_JEXEC' ) || exit;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\HTML\HTMLHelper;

if ( class_exists( 'YEM_WP', false ) ) {
	return;
}

class YEM_WP {

	public static function __( $text, $domain = '' ) {
		return $text;
	}

	public static function esc_html( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false );
	}

	public static function esc_attr( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false );
	}

	public static function esc_html_e( $text, $domain = '' ) {
		echo self::esc_html( $text );
	}

	public static function esc_attr_e( $text, $domain = '' ) {
		echo self::esc_attr( $text );
	}

	public static function esc_url_raw( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		$url = str_replace( array( "\0", "\r", "\n", "\t", ' ' ), array( '', '', '', '', '%20' ), $url );
		if ( preg_match( '#^([a-z][a-z0-9+.\-]*):#i', $url, $m ) ) {
			if ( ! in_array( strtolower( $m[1] ), array( 'http', 'https', 'mailto', 'tel', 'sms', 'ftp', 'ftps', 'news', 'irc', 'xmpp', 'webcal', 'urn' ), true ) ) {
				return '';
			}
		}
		return $url;
	}

	public static function esc_url( $url ) {
		return self::esc_attr( self::esc_url_raw( $url ) );
	}

	public static function wp_kses_post( $html ) {
		$html = (string) $html;
		if ( '' === $html ) {
			return '';
		}
		if ( class_exists( InputFilter::class ) ) {
			// Same filter Joomla uses for "safehtml": no scripts, no event handlers.
			return InputFilter::getInstance( array(), array(), 1, 1 )->clean( $html, 'html' );
		}
		return strip_tags( $html, '<a><b><strong><i><em><br><p><span><small><ul><ol><li><img>' );
	}

	public static function wp_strip_all_tags( $s ) {
		$s = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $s );
		return trim( strip_tags( $s ) );
	}

	public static function wp_json_encode( $data ) {
		return json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	public static function wp_parse_args( $args, $defaults = array() ) {
		return array_merge( (array) $defaults, (array) $args );
	}

	public static function sanitize_text_field( $s ) {
		$s = self::wp_strip_all_tags( (string) $s );
		return trim( preg_replace( '/[\r\n\t ]+/', ' ', $s ) );
	}

	public static function sanitize_hex_color( $c ) {
		return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $c ) ? (string) $c : null;
	}

	public static function sanitize_key( $k ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
	}

	public static function sanitize_html_class( $c ) {
		return preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $c );
	}

	public static function apply_filters( $tag, $value ) {
		return $value;
	}

	public static function current_user_can( $cap ) {
		return false;
	}

	/** Footer / card text runs through Joomla's content plugins, like an article. */
	public static function do_shortcode( $html ) {
		if ( class_exists( HTMLHelper::class ) && class_exists( Factory::class ) ) {
			try {
				return HTMLHelper::_( 'content.prepare', (string) $html, '', 'mod_elegantmenus.content' );
			} catch ( \Throwable $e ) {
				return (string) $html;
			}
		}
		return (string) $html;
	}

	public static function wp_enqueue_style( $handle ) {
		YEM_Joomla::assets();
	}

	public static function wp_enqueue_script( $handle ) {
		YEM_Joomla::assets();
	}

	/* WordPress menu lookups: Joomla passes the items in, these never find anything. */

	public static function get_nav_menu_locations() {
		return array();
	}

	public static function wp_get_nav_menu_object( $ref ) {
		return null;
	}

	public static function wp_get_nav_menus() {
		return array();
	}

	public static function wp_get_nav_menu_items( $id, $args = array() ) {
		return array();
	}

	public static function get_post_meta( $id, $key = '', $single = false ) {
		return array();
	}
}
