<?php
/**
 * Site-wide options (Elegant Menus > Settings) and the "Flight" hover for the
 * theme's own desktop navbar (YOOtheme / UIkit .uk-navbar-nav).
 */

defined( 'ABSPATH' ) || exit;

class YEM_Navflight {

	const OPTION = 'yem_options';

	public static function init() {
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 99 );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 50 );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
			add_action( 'admin_init', array( __CLASS__, 'register' ) );
		}
	}

	public static function defaults() {
		return array(
			'navflight'        => 0,
			'navflight_color'  => '',
			'navflight_active' => 1,
			'navflight_gap'    => 6,
			'navflight_style'  => 'plane',
		);
	}

	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	public static function enabled() {
		$o = self::get();
		return ! empty( $o['navflight'] );
	}

	/* ------------------------------------------------------------ frontend */

	public static function body_class( $classes ) {
		if ( self::enabled() ) {
			$o         = self::get();
			$base      = 'dimension' === $o['navflight_style'] ? 'yem-navdim' : 'yem-navflight';
			$classes[] = $base;
			if ( ! empty( $o['navflight_active'] ) ) {
				$classes[] = $base . '--active';
			}
		}
		return $classes;
	}

	public static function head() {
		if ( ! self::enabled() ) {
			return;
		}
		$o    = self::get();
		$vars = '--yem-navflight-gap:' . (int) $o['navflight_gap'] . 'px;';
		if ( '' !== $o['navflight_color'] ) {
			$vars .= '--yem-navflight-color:' . $o['navflight_color'] . ';';
		}
		echo '<style id="yem-navflight-vars">.yem-navflight,.yem-navdim{' . esc_html( $vars ) . '}</style>' . "\n";
	}

	/**
	 * Measures where the text sits inside each navbar link (the link is as tall as
	 * the navbar and has side padding), so the line is drawn right under the words.
	 */
	public static function footer() {
		if ( ! self::enabled() ) {
			return;
		}
		?>
<script id="yem-navflight">
(function () {
	var SEL = ':is(.yem-navflight, .yem-navdim) .tm-header .uk-navbar-nav > li > a';
	function measure(a) {
		var r = document.createRange();
		r.selectNodeContents(a);
		var t = r.getBoundingClientRect(), b = a.getBoundingClientRect();
		if (!t.width || !b.width) return;
		a.style.setProperty('--x0', (t.left - b.left).toFixed(1) + 'px');
		a.style.setProperty('--x1', (b.right - t.right).toFixed(1) + 'px');
		a.style.setProperty('--fb', (b.bottom - t.bottom).toFixed(1) + 'px');
	}
	function all() { Array.prototype.forEach.call(document.querySelectorAll(SEL), measure); }
	var timer;
	function later() { clearTimeout(timer); timer = setTimeout(all, 120); }
	document.addEventListener('mouseover', function (e) {
		var a = e.target.closest && e.target.closest(SEL);
		if (a && !a.contains(e.relatedTarget)) measure(a);
	});
	document.addEventListener('focusin', function (e) {
		var a = e.target.closest && e.target.closest(SEL);
		if (a) measure(a);
	});
	window.addEventListener('resize', later);
	window.addEventListener('load', all);
	if (document.fonts && document.fonts.ready) document.fonts.ready.then(all);
	if (window.ResizeObserver) {
		var ro = new ResizeObserver(later);
		Array.prototype.forEach.call(document.querySelectorAll('.tm-header .uk-navbar'), function (n) { ro.observe(n); });
	}
	all();
})();
</script>
		<?php
	}

	/* --------------------------------------------------------------- admin */

	public static function admin_menu() {
		add_submenu_page(
			'edit.php?post_type=' . YEM_Plugin::POST_TYPE,
			__( 'Elegant Menus settings', 'elegant-menus' ),
			__( 'Settings', 'elegant-menus' ),
			'manage_options',
			'yem-settings',
			array( __CLASS__, 'page' )
		);
	}

	public static function register() {
		register_setting(
			'yem_options_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$color = isset( $in['navflight_color'] ) ? sanitize_hex_color( trim( (string) $in['navflight_color'] ) ) : '';
		$gap   = isset( $in['navflight_gap'] ) ? (int) $in['navflight_gap'] : 6;
		return array(
			'navflight'        => empty( $in['navflight'] ) ? 0 : 1,
			'navflight_color'  => $color ? $color : '',
			'navflight_active' => empty( $in['navflight_active'] ) ? 0 : 1,
			'navflight_gap'    => max( 0, min( 30, $gap ) ),
			'navflight_style'  => isset( $in['navflight_style'] ) && 'dimension' === $in['navflight_style'] ? 'dimension' : 'plane',
		);
	}

	public static function page() {
		$o = self::get();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Elegant Menus settings', 'elegant-menus' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'yem_options_group' ); ?>
				<h2><?php esc_html_e( 'Hover line on the theme navbar', 'elegant-menus' ); ?></h2>
				<p class="description"><?php esc_html_e( 'The menu\'s "Flight" hover (a small plane draws the underline) on the desktop navbar of YOOtheme / UIkit, as its nav line. Right-to-left languages (e.g. Arabic with Weglot) fly the other way.', 'elegant-menus' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Navbar flight hover', 'elegant-menus' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[navflight]" value="1" <?php checked( $o['navflight'], 1 ); ?>> <?php esc_html_e( 'Enable on the desktop navbar', 'elegant-menus' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="yem-navflight-style"><?php esc_html_e( 'Line style', 'elegant-menus' ); ?></label></th>
						<td>
							<select id="yem-navflight-style" name="<?php echo esc_attr( self::OPTION ); ?>[navflight_style]">
								<option value="plane" <?php selected( $o['navflight_style'], 'plane' ); ?>><?php esc_html_e( 'Flight – a small plane draws the line', 'elegant-menus' ); ?></option>
								<option value="dimension" <?php selected( $o['navflight_style'], 'dimension' ); ?>><?php esc_html_e( 'Dimension – a drafting dimension line with end ticks', 'elegant-menus' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Current page', 'elegant-menus' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[navflight_active]" value="1" <?php checked( $o['navflight_active'], 1 ); ?>> <?php esc_html_e( 'Keep the line under the active item', 'elegant-menus' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="yem-navflight-color"><?php esc_html_e( 'Colour', 'elegant-menus' ); ?></label></th>
						<td>
							<input type="text" id="yem-navflight-color" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[navflight_color]" value="<?php echo esc_attr( $o['navflight_color'] ); ?>" placeholder="#c9a227">
							<p class="description"><?php esc_html_e( 'Empty = the link colour, which already follows the navbar (transparent / sticky, light / dark).', 'elegant-menus' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="yem-navflight-gap"><?php esc_html_e( 'Space under the text', 'elegant-menus' ); ?></label></th>
						<td><input type="number" id="yem-navflight-gap" class="small-text" min="0" max="30" name="<?php echo esc_attr( self::OPTION ); ?>[navflight_gap]" value="<?php echo esc_attr( $o['navflight_gap'] ); ?>"> px</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
