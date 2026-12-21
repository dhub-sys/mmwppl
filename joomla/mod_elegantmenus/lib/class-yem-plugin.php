<?php
/**
 * Joomla counterpart of the WordPress YEM_Plugin helpers the renderer uses.
 */

defined( '_JEXEC' ) || exit;

use Joomla\CMS\Factory;

if ( class_exists( 'YEM_Plugin', false ) ) {
	return;
}

class YEM_Plugin {

	/**
	 * Desktop header layout chosen in the YOOtheme customizer (e.g. "horizontal-right"), or ''.
	 */
	public static function yootheme_header_layout() {
		$layout = '';
		if ( function_exists( 'YOOtheme\app' ) && class_exists( 'YOOtheme\Config' ) ) {
			try {
				$layout = (string) \YOOtheme\app( \YOOtheme\Config::class )->get( '~theme.header.layout', '' );
			} catch ( \Throwable $e ) {
				$layout = '';
			}
		}
		if ( '' === $layout ) {
			try {
				$template = Factory::getApplication()->getTemplate( true );
				$raw      = isset( $template->params ) ? $template->params->get( 'config', '' ) : '';
				$data     = is_string( $raw ) ? json_decode( $raw, true ) : null;
				if ( is_array( $data ) && isset( $data['header']['layout'] ) ) {
					$layout = (string) $data['header']['layout'];
				}
			} catch ( \Throwable $e ) {
				$layout = '';
			}
		}
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $layout ) );
	}

	public static function is_yootheme() {
		try {
			return 'yootheme' === Factory::getApplication()->getTemplate() || class_exists( '\YOOtheme\Application', false );
		} catch ( \Throwable $e ) {
			return false;
		}
	}
}
