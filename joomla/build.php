<?php
/**
 * Builds the Joomla package from the shared Elegant Menus sources.
 *
 *   php joomla/build.php [output-dir]
 *
 * - copies the shared CSS / JS / images into the module's media folder;
 * - turns the WordPress settings / renderer classes into Joomla ones: their
 *   WordPress function calls become YEM_WP::name() calls (lib/class-yem-wp.php);
 * - writes the module manifest with one fieldset (tab) per settings group,
 *   generated from the same schema as the WordPress admin;
 * - zips the module, the system plugin and the package.
 */

$root = dirname( __DIR__ );
$out  = isset( $argv[1] ) ? rtrim( $argv[1], '/' ) : __DIR__ . '/dist';

// The Joomla extension has its own version (joomla/VERSION), apart from the WordPress plugin.
$version = trim( file_get_contents( __DIR__ . '/VERSION' ) );
$date    = date( 'Y-m-d' );

function rrmdir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $f ) {
		$f->isDir() ? rmdir( $f ) : unlink( $f );
	}
	rmdir( $dir );
}

function rcopy( $src, $dst ) {
	@mkdir( $dst, 0777, true );
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST ) as $f ) {
		$target = $dst . '/' . substr( $f->getPathname(), strlen( $src ) + 1 );
		$f->isDir() ? @mkdir( $target, 0777, true ) : copy( $f, $target );
	}
}

function fill( $file, array $map ) {
	file_put_contents( $file, strtr( file_get_contents( $file ), $map ) );
}

function zipdir( $dir, $zipfile ) {
	@unlink( $zipfile );
	$zip = new ZipArchive();
	$zip->open( $zipfile, ZipArchive::CREATE );
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $f ) {
		$zip->addFile( $f->getPathname(), substr( $f->getPathname(), strlen( $dir ) + 1 ) );
	}
	$zip->close();
}

/**
 * WordPress function calls -> YEM_WP::name(). Every global function that is not
 * a PHP built-in must exist in YEM_WP, otherwise the build stops.
 */
function port( $code, $file ) {
	$skip   = array( 'function_exists', 'class_exists', 'method_exists' );
	$tokens = token_get_all( $code );
	$out    = '';
	$prev   = null; // previous significant token
	$count  = count( $tokens );
	for ( $i = 0; $i < $count; $i++ ) {
		$t = $tokens[ $i ];
		if ( is_array( $t ) && T_STRING === $t[0] ) {
			$j = $i + 1;
			while ( $j < $count && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0] ) {
				$j++;
			}
			$is_call = $j < $count && '(' === $tokens[ $j ];
			$after   = is_array( $prev ) ? $prev[0] : $prev;
			$member  = in_array( $after, array( T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_NULLSAFE_OBJECT_OPERATOR ), true );
			if ( $is_call && ! $member && ! function_exists( $t[1] ) && ! in_array( $t[1], $skip, true ) ) {
				if ( ! method_exists( 'YEM_WP', $t[1] ) && '_wp_menu_item_classes_by_context' !== $t[1] ) {
					fwrite( STDERR, "build: $file calls {$t[1]}() which YEM_WP does not provide\n" );
					exit( 1 );
				}
				if ( '_wp_menu_item_classes_by_context' !== $t[1] ) {
					$out .= 'YEM_WP::' . $t[1];
					$prev = $t;
					continue;
				}
			}
		}
		// String callbacks ('sanitize_html_class' passed to array_map etc.).
		if ( is_array( $t ) && T_CONSTANT_ENCAPSED_STRING === $t[0] ) {
			$name = substr( $t[1], 1, -1 );
			if ( preg_match( '/^[a-z_]+$/', $name ) && ! function_exists( $name ) && method_exists( 'YEM_WP', $name ) ) {
				$k = $i + 1;
				while ( $k < $count && is_array( $tokens[ $k ] ) && T_WHITESPACE === $tokens[ $k ][0] ) {
					$k++;
				}
				$before = is_array( $prev ) ? $prev[0] : $prev;
				if ( '(' === $before && $k < $count && ',' === $tokens[ $k ] ) {
					$out .= "'YEM_WP::" . $name . "'";
					$prev = $t;
					continue;
				}
			}
		}
		$out .= is_array( $t ) ? $t[1] : $t;
		if ( ! ( is_array( $t ) && in_array( $t[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) ) {
			$prev = $t;
		}
	}
	return str_replace( "defined( 'ABSPATH' ) || exit;", "defined( '_JEXEC' ) || exit;", $out );
}

/* ------------------------------------------------------------------ stage */

rrmdir( "$out/stage" );
@mkdir( "$out/stage", 0777, true );
$mod = "$out/stage/mod_elegantmenus";
$plg = "$out/stage/plg_system_elegantmenus";
rcopy( __DIR__ . '/mod_elegantmenus', $mod );
rcopy( __DIR__ . '/plg_system_elegantmenus', $plg );

foreach ( array( 'css/elegant-menus.css' => 'css/elegant-menus.css', 'js/elegant-menus.js' => 'js/elegant-menus.js', 'img/plane.svg' => 'images/plane.svg' ) as $from => $to ) {
	@mkdir( dirname( "$mod/media/$to" ), 0777, true );
	copy( "$root/assets/$from", "$mod/media/$to" );
}
// The CSS refers to ../img/plane.svg; Joomla's media convention is images/.
fill( "$mod/media/css/elegant-menus.css", array( '../img/plane.svg' => '../images/plane.svg' ) );

define( '_JEXEC', 1 );
require "$mod/lib/class-yem-wp.php";
foreach ( array( 'settings', 'renderer' ) as $name ) {
	file_put_contents( "$mod/lib/class-yem-$name.php", port( file_get_contents( "$root/includes/class-yem-$name.php" ), "class-yem-$name.php" ) );
}
fill( "$mod/lib/bootstrap.php", array( '@VERSION@' => $version ) );
fill( "$plg/src/Extension/ElegantMenus.php", array( '@VERSION@' => $version ) );
fill( "$plg/elegantmenus.xml", array( '@VERSION@' => $version, '@DATE@' => $date ) );

/* -------------------------------------------------------- module manifest */

require "$mod/lib/class-yem-settings.php";
require "$mod/lib/class-yem-joomla.php";

$x = function ( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8' );
};

// Joomla wording where the WordPress text does not fit.
$override = array(
	'menu'             => array(
		'label' => 'Joomla menu',
		'desc'  => 'Menu whose items are shown (Menus → Manage). Nested items become submenus, with unlimited levels. Access levels, languages and "Display in Menu" are respected.',
	),
	'trigger_position' => array(
		'default' => 'navbar',
		'options' => array( 'inline' => 'Inline (in the module position)' ),
	),
	'navbar_side'      => array( 'options' => array( 'right' => 'Right (after the menu / modules)' ) ),
	'nav_replace'      => array( 'desc' => 'The menu moves into the YOOtheme header in place of the theme\'s own navbar menu (which is hidden). Works from any module position.' ),
	'nav_descriptions' => array( 'label' => 'Show menu item notes', 'desc' => 'The "Note" of each menu item (Menus → item → Note) appears under the item.' ),
	'footer_text'      => array( 'desc' => 'Optional HTML shown under the menu (contact, socials, address). Content plugins run on it.' ),
	// The Joomla edition is architectural: no aviation wording, no plane.
	'nav_dropdown'     => array( 'options' => array( 'columns' => 'Columns – each level opens the next column' ) ),
	'nav_hover'        => array( 'default' => 'dimension' ),
	'hover_effect'     => array( 'default' => 'dimension', 'options' => array( 'contrail' => 'Sweep – a line passes through' ) ),
	'item_animation'   => array( 'options' => array( 'climb' => 'Rise – rises at an angle and levels out' ) ),
	'nav_item_pad'     => array( 'desc' => 'Added to the padding of each top-level item, also with the YOOtheme navbar style: the items (and their hover / active background) get wider. The menu itself does not move.' ),
	'nav_active_line'  => array( 'label' => 'Keep the line under the current section' ),
	'nav_card'         => array( 'desc' => 'Columns and Mega menu. Image: Content → Background image. Text: Content → Footer content. Button: Content → Call-to-action text and link.' ),
	'nav_col_rows'     => array( 'label' => 'Columns: items per column' ),
	'bg_image'         => array( 'desc' => 'Optional photo behind the menu (e.g. a project, a facade, a drawing). It fades in with a slow zoom.' ),
	'cta_text'         => array( 'desc' => 'E.g. "Request a proposal". Empty = no button.' ),
);
// Fields and options left out of the Joomla edition.
$drop_fields  = array( 'sitewide', 'nav_plane_fit', 'flight_icon', 'flight_icon_rotate', 'flight_icon_size', 'flight_icon_color' );
$drop_options = array( 'nav_hover' => array( 'flight' ), 'hover_effect' => array( 'flight' ) );

$xml_fields = '';
foreach ( YEM_Settings::fields() as $group_key => $group ) {
	$xml_fields .= "\t\t\t<fieldset name=\"yem_{$group_key}\" label=\"" . $x( $group['label'] ) . "\" addfieldprefix=\"ElegantMenus\\Module\\ElegantMenus\\Site\\Field\">\n";
	if ( 'general' === $group_key ) {
		$xml_fields .= "\t\t\t\t<field name=\"yem_look\" type=\"look\" label=\"Ready-made look\" description=\"Fills the colour, typography and animation settings. Save the module to keep it.\" />\n";
	}
	foreach ( $group['fields'] as $key => $f ) {
		if ( in_array( $key, $drop_fields, true ) ) {
			continue;
		}
		$f = array_replace( $f, array_diff_key( $override[ $key ] ?? array(), array( 'options' => 1 ) ) );
		if ( isset( $override[ $key ]['options'] ) ) {
			$f['options'] = array_replace( $f['options'], $override[ $key ]['options'] );
		}
		if ( isset( $drop_options[ $key ] ) ) {
			$f['options'] = array_diff_key( $f['options'], array_flip( $drop_options[ $key ] ) );
		}

		$show = array();
		foreach ( array( $group['show'] ?? array(), $f['show'] ?? array() ) as $cond ) {
			foreach ( $cond as $field => $values ) {
				$show[] = YEM_Joomla::param( $field ) . ':' . implode( ',', array_map( 'strval', (array) $values ) );
			}
		}
		$label = $f['label'] . ( ! empty( $f['unit'] ) ? ' (' . $f['unit'] . ')' : '' );
		$attrs = 'name="' . YEM_Joomla::param( $key ) . '" label="' . $x( $label ) . '"';
		if ( ! empty( $f['desc'] ) ) {
			$attrs .= ' description="' . $x( $f['desc'] ) . '"';
		}
		if ( $show ) {
			$attrs .= ' showon="' . $x( implode( '[AND]', $show ) ) . '"';
		}
		$default = (string) $f['default'];
		$inner   = '';

		switch ( $f['type'] ) {
			case 'select':
				$attrs .= ' type="list" default="' . $x( $default ) . '"';
				foreach ( $f['options'] as $value => $text ) {
					$inner .= "\t\t\t\t\t<option value=\"" . $x( $value ) . '">' . $x( $text ) . "</option>\n";
				}
				break;
			case 'checkbox':
				$attrs .= ' type="radio" layout="joomla.form.field.radio.switcher" default="' . (int) $f['default'] . '"';
				$inner  = "\t\t\t\t\t<option value=\"0\">JNO</option>\n\t\t\t\t\t<option value=\"1\">JYES</option>\n";
				break;
			case 'color':
				$attrs .= ' type="color" default="' . $x( $default ) . '"';
				break;
			case 'range':
			case 'number':
				$attrs .= ' type="number" step="1" filter="integer" default="' . (int) $f['default'] . '"'
					. ( isset( $f['min'] ) ? ' min="' . $f['min'] . '"' : '' ) . ( isset( $f['max'] ) ? ' max="' . $f['max'] . '"' : '' );
				break;
			case 'menu':
				$attrs .= ' type="menu" default="' . $x( $default ) . '"';
				$inner  = "\t\t\t\t\t<option value=\"\">– Main menu (the one with the Home page) –</option>\n";
				break;
			case 'image':
				$attrs .= ' type="media" default=""';
				break;
			case 'svg':
				$attrs .= ' type="textarea" rows="5" filter="raw" default=""';
				break;
			case 'textarea':
				$attrs .= ' type="textarea" rows="5" filter="safehtml" default="' . $x( $default ) . '"';
				break;
			case 'url':
				$attrs .= ' type="url" filter="url" default="' . $x( $default ) . '"';
				break;
			default:
				$attrs .= ' type="text" default="' . $x( $default ) . '"';
		}
		$xml_fields .= "\t\t\t\t<field " . $attrs . ( '' !== $inner ? ">\n" . $inner . "\t\t\t\t</field>\n" : " />\n" );
	}
	$xml_fields .= "\t\t\t</fieldset>\n";
}

$manifest = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<extension type="module" client="site" method="upgrade">
	<name>mod_elegantmenus</name>
	<author>Dazzlink</author>
	<creationDate>$date</creationDate>
	<copyright>Dazzlink</copyright>
	<license>GNU General Public License version 2 or later</license>
	<version>$version</version>
	<description>MOD_ELEGANTMENUS_XML_DESCRIPTION</description>
	<namespace path="src">ElegantMenus\Module\ElegantMenus</namespace>
	<files>
		<folder module="mod_elegantmenus">services</folder>
		<folder>src</folder>
		<folder>tmpl</folder>
		<folder>lib</folder>
	</files>
	<media destination="mod_elegantmenus" folder="media">
		<folder>css</folder>
		<folder>js</folder>
		<folder>images</folder>
	</media>
	<languages>
		<language tag="en-GB">language/en-GB/mod_elegantmenus.ini</language>
		<language tag="en-GB">language/en-GB/mod_elegantmenus.sys.ini</language>
	</languages>
	<config>
		<fields name="params">
$xml_fields			<fieldset name="advanced">
				<field name="layout" type="modulelayout" label="JFIELD_ALT_LAYOUT_LABEL" class="form-select" validate="moduleLayout" />
				<field name="moduleclass_sfx" type="text" label="COM_MODULES_FIELD_MODULECLASS_SFX_LABEL" />
			</fieldset>
		</fields>
	</config>
</extension>

XML;
file_put_contents( "$mod/mod_elegantmenus.xml", $manifest );
$dom = new DOMDocument();
if ( ! $dom->loadXML( $manifest ) ) {
	fwrite( STDERR, "build: module manifest is not valid XML\n" );
	exit( 1 );
}

/* -------------------------------------------------------------------- zip */

$pkg = "$out/stage/pkg";
@mkdir( $pkg, 0777, true );
zipdir( $mod, "$pkg/mod_elegantmenus.zip" );
zipdir( $plg, "$pkg/plg_system_elegantmenus.zip" );
copy( __DIR__ . '/pkg_elegantmenus.xml', "$pkg/pkg_elegantmenus.xml" );
copy( __DIR__ . '/script.php', "$pkg/script.php" );
fill( "$pkg/pkg_elegantmenus.xml", array( '@VERSION@' => $version, '@DATE@' => $date ) );
zipdir( $pkg, "$out/pkg_elegantmenus-$version.zip" );

echo "$out/pkg_elegantmenus-$version.zip\n";
