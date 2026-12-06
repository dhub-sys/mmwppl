<?php
/**
 * Bootstraps post type, assets, shortcode, widget and the YOOtheme Pro element.
 */

defined( 'ABSPATH' ) || exit;

class YEM_Plugin {

	const POST_TYPE = 'yem_menu';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_front' ) );
		add_action( 'widgets_init', array( __CLASS__, 'register_widget' ) );
		add_action( 'after_setup_theme', array( __CLASS__, 'load_yootheme' ), 20 );

		add_shortcode( 'elegant_menu', array( __CLASS__, 'shortcode' ) );
	}

	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Elegant Menus', 'elegant-menus' ),
					'singular_name' => __( 'Elegant Menu', 'elegant-menus' ),
					'add_new'       => __( 'Add menu style', 'elegant-menus' ),
					'add_new_item'  => __( 'Add menu style', 'elegant-menus' ),
					'edit_item'     => __( 'Edit menu style', 'elegant-menus' ),
					'all_items'     => __( 'All menu styles', 'elegant-menus' ),
					'menu_name'     => __( 'Elegant Menus', 'elegant-menus' ),
					'not_found'     => __( 'No menu styles yet.', 'elegant-menus' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'menu_position'       => 61,
				'menu_icon'           => 'dashicons-menu-alt3',
				'supports'            => array( 'title' ),
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
			)
		);
	}

	public static function register_assets() {
		wp_register_style( 'elegant-menus', YEM_URL . 'assets/css/elegant-menus.css', array(), YEM_VERSION );
		wp_register_script( 'elegant-menus', YEM_URL . 'assets/js/elegant-menus.js', array(), YEM_VERSION, true );
	}

	/**
	 * The stylesheet is loaded on every front-end page (it is small) so the
	 * hidden panel never flashes before CSS arrives, wherever the menu sits.
	 */
	public static function enqueue_front() {
		wp_enqueue_style( 'elegant-menus' );
	}

	public static function register_widget() {
		register_widget( 'YEM_Widget' );
	}

	/**
	 * [elegant_menu id="12" menu="main-menu"]
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'menu'  => '',
				'class' => '',
			),
			$atts,
			'elegant_menu'
		);

		$id = (int) $atts['id'];
		if ( $id && self::POST_TYPE !== get_post_type( $id ) ) {
			return '';
		}
		if ( ! $id ) {
			$id = self::default_preset_id();
		}

		return YEM_Renderer::render_preset( $id, array( 'menu' => $atts['menu'] ), array( 'class' => sanitize_html_class( $atts['class'] ) ) );
	}

	/**
	 * Most recently edited published preset, used when no id is given.
	 */
	public static function default_preset_id() {
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'modified',
				'fields'         => 'ids',
			)
		);
		return $posts ? (int) $posts[0] : 0;
	}

	/**
	 * Presets as id => title, for selects.
	 */
	public static function preset_choices() {
		$choices = array();
		$posts   = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		foreach ( $posts as $post ) {
			$choices[ $post->ID ] = $post->post_title ? $post->post_title : sprintf( '#%d', $post->ID );
		}
		return $choices;
	}

	/**
	 * Registers the "Elegant Menu" element in the YOOtheme Pro page builder.
	 */
	public static function load_yootheme() {
		if ( ! class_exists( '\YOOtheme\Application', false ) ) {
			return;
		}
		try {
			$app = \YOOtheme\Application::getInstance();
			$app->load( YEM_DIR . 'includes/yootheme/bootstrap.php' );
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Elegant Menus: YOOtheme element not loaded – ' . $e->getMessage() ); // phpcs:ignore
			}
		}
	}
}
