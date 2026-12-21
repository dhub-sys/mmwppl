<?php
/**
 * Joomla side of Elegant Menus: assets, menu items and module params.
 */

defined( '_JEXEC' ) || exit;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

if ( class_exists( 'YEM_Joomla', false ) ) {
	return;
}

class YEM_Joomla {

	/** Settings that are WordPress-only and have no meaning in a Joomla module. */
	const WP_ONLY = array( 'sitewide' );

	/**
	 * Settings stored under another param name: Joomla reserves these names for
	 * its own module fields (Advanced → Layout), which would overwrite them on save.
	 */
	const PARAM = array( 'layout' => 'yem_layout' );

	/** Defaults of the Joomla edition where they differ from WordPress. */
	const DEFAULTS = array( 'nav_hover' => 'dimension', 'hover_effect' => 'dimension' );

	/**
	 * The Joomla edition has no plane: the flight hovers become the dimension line
	 * (also for modules saved before, and for looks built on the WordPress defaults).
	 */
	public static function value( $key, $value ) {
		if ( ( 'nav_hover' === $key || 'hover_effect' === $key ) && 'flight' === $value ) {
			return 'dimension';
		}
		return $value;
	}

	public static function param( $key ) {
		return isset( self::PARAM[ $key ] ) ? self::PARAM[ $key ] : $key;
	}

	public static function assets() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		try {
			$doc = Factory::getApplication()->getDocument();
			if ( ! $doc || ! method_exists( $doc, 'getWebAssetManager' ) ) {
				return;
			}
			$wa = $doc->getWebAssetManager();
			if ( ! $wa->assetExists( 'style', 'mod_elegantmenus' ) ) {
				$wa->registerStyle( 'mod_elegantmenus', 'mod_elegantmenus/elegant-menus.css', array( 'version' => YEM_VERSION ) );
			}
			if ( ! $wa->assetExists( 'script', 'mod_elegantmenus' ) ) {
				$wa->registerScript( 'mod_elegantmenus', 'mod_elegantmenus/elegant-menus.js', array( 'version' => YEM_VERSION ), array( 'defer' => true ) );
			}
			$wa->useStyle( 'mod_elegantmenus' )->useScript( 'mod_elegantmenus' );
		} catch ( \Throwable $e ) {
			// No HTML document (feed, raw …): nothing to load.
		}
	}

	/**
	 * Module params -> raw settings array (sanitised later by YEM_Settings).
	 */
	public static function settings( Registry $params ) {
		$raw = array();
		foreach ( YEM_Settings::flat_fields() as $key => $field ) {
			if ( in_array( $key, self::WP_ONLY, true ) ) {
				continue;
			}
			$value = $params->get( self::param( $key ), null );
			if ( null === $value && 'layout' === $key ) {
				// saved by 1.11 / 1.12.0 under "layout" (when Joomla had not overwritten it)
				$old   = (string) $params->get( 'layout', '' );
				$value = isset( $field['options'][ $old ] ) ? $old : null;
			}
			if ( null === $value && isset( self::DEFAULTS[ $key ] ) ) {
				$value = self::DEFAULTS[ $key ];
			}
			if ( null === $value ) {
				continue;
			}
			$value = self::value( $key, $value );
			if ( 'image' === $field['type'] ) {
				$value = self::image_url( (string) $value );
			}
			$raw[ $key ] = $value;
		}
		$raw['sitewide'] = 0;
		return YEM_Settings::sanitize( $raw );
	}

	/** Joomla media field value ("images/x.jpg#joomlaImage://…") -> absolute URL. */
	public static function image_url( $value ) {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( class_exists( HTMLHelper::class ) ) {
			$value = HTMLHelper::_( 'cleanImageURL', $value )->url;
		} else {
			$value = preg_replace( '/#.*$/', '', $value );
		}
		if ( ! preg_match( '#^(https?:)?//#i', $value ) ) {
			$value = rtrim( Uri::root(), '/' ) . '/' . ltrim( $value, '/' );
		}
		return $value;
	}

	/**
	 * Items of a Joomla menu (menutype), shaped like WordPress nav menu items:
	 * ID, menu_item_parent, title (HTML-safe), url, target, xfn, attr_title,
	 * classes, description, current / current_item_ancestor.
	 * Access level, language and "Display in Menu" are respected like mod_menu.
	 */
	public static function menu_items( $menutype ) {
		$app = Factory::getApplication();
		if ( '' === (string) $menutype ) {
			return array();
		}
		$menu   = $app->getMenu();
		$items  = $menu->getItems( 'menutype', (string) $menutype );
		$active = $menu->getActive();
		$path   = $active ? array_map( 'intval', (array) $active->tree ) : array();
		$act_id = $active ? (int) $active->id : 0;

		$out    = array();
		$hidden = array();
		foreach ( (array) $items as $item ) {
			$p = $item->getParams();
			if ( 0 === (int) $p->get( 'menu_show', 1 ) || in_array( (int) $item->parent_id, $hidden, true ) ) {
				$hidden[] = (int) $item->id;
				continue;
			}

			$link = $item->link;
			switch ( $item->type ) {
				case 'separator':
				case 'heading':
					$link = '';
					break;
				case 'url':
					if ( 0 === strpos( $link, 'index.php?' ) && false === strpos( $link, 'Itemid=' ) ) {
						$link .= '&Itemid=' . $item->id;
					}
					break;
				case 'alias':
					$link = 'index.php?Itemid=' . $p->get( 'aliasoptions' );
					if ( Multilanguage::isEnabled() ) {
						$target = $menu->getItem( (int) $p->get( 'aliasoptions' ) );
						if ( $target && $target->language && '*' !== $target->language ) {
							$link .= '&lang=' . $target->language;
						}
					}
					break;
				default:
					$link = 'index.php?Itemid=' . $item->id;
					break;
			}
			if ( '' !== $link ) {
				if ( false !== strpos( $link, 'index.php?' ) && strcasecmp( substr( $link, 0, 4 ), 'http' ) ) {
					$link = Route::_( $link, true, $p->get( 'secure' ) );
				} else {
					$link = Route::_( $link );
				}
			}

			$id      = (int) $item->id;
			$current = $id === $act_id || ( 'alias' === $item->type && (int) $p->get( 'aliasoptions' ) === $act_id && $act_id );
			$target  = '';
			if ( 1 === (int) $item->browserNav || 2 === (int) $item->browserNav ) {
				$target = '_blank';
			}

			$out[] = (object) array(
				'ID'                    => $id,
				'menu_item_parent'      => (int) $item->level > 1 ? (int) $item->parent_id : 0,
				'title'                 => htmlspecialchars( $item->title, ENT_QUOTES, 'UTF-8', false ),
				'url'                   => '' !== $link ? $link : '#',
				'target'                => $target,
				'xfn'                   => (string) $p->get( 'menu-anchor_rel', '' ),
				'attr_title'            => (string) $p->get( 'menu-anchor_title', '' ),
				'classes'               => array_filter( explode( ' ', (string) $p->get( 'menu-anchor_css', '' ) ) ),
				'description'           => (string) $item->note,
				'current'               => $current,
				'current_item_ancestor' => ! $current && in_array( $id, $path, true ),
				'current_item_parent'   => false,
			);
		}
		return $out;
	}
}
