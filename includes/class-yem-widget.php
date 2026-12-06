<?php
/**
 * Widget for YOOtheme widget positions (Header, Navbar, Toolbar, …).
 */

defined( 'ABSPATH' ) || exit;

class YEM_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'elegant_menu',
			__( 'Elegant Menu', 'elegant-menus' ),
			array(
				'description'                 => __( 'Burger button that opens an animated Elegant Menu.', 'elegant-menus' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	public function widget( $args, $instance ) {
		$preset = ! empty( $instance['preset'] ) ? (int) $instance['preset'] : YEM_Plugin::default_preset_id();
		$menu   = isset( $instance['menu'] ) ? $instance['menu'] : '';
		$html   = YEM_Renderer::render_preset( $preset, array( 'menu' => $menu ) );

		if ( '' === $html ) {
			return;
		}
		echo $args['before_widget'] . $html . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function form( $instance ) {
		$preset  = isset( $instance['preset'] ) ? (int) $instance['preset'] : 0;
		$menu    = isset( $instance['menu'] ) ? $instance['menu'] : '';
		$presets = YEM_Plugin::preset_choices();
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'preset' ) ); ?>"><?php esc_html_e( 'Menu style', 'elegant-menus' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'preset' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'preset' ) ); ?>">
				<option value="0"><?php esc_html_e( '— Latest edited —', 'elegant-menus' ); ?></option>
				<?php foreach ( $presets as $id => $title ) : ?>
					<option value="<?php echo (int) $id; ?>" <?php selected( $preset, $id ); ?>><?php echo esc_html( $title ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'menu' ) ); ?>"><?php esc_html_e( 'Override WordPress menu (optional)', 'elegant-menus' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'menu' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'menu' ) ); ?>">
				<option value=""><?php esc_html_e( '— Use the style\'s menu —', 'elegant-menus' ); ?></option>
				<?php foreach ( wp_get_nav_menus() as $nav ) : ?>
					<option value="<?php echo (int) $nav->term_id; ?>" <?php selected( (string) $menu, (string) $nav->term_id ); ?>><?php echo esc_html( $nav->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php if ( ! $presets ) : ?>
			<p><a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . YEM_Plugin::POST_TYPE ) ); ?>"><?php esc_html_e( 'Create your first menu style →', 'elegant-menus' ); ?></a></p>
		<?php endif; ?>
		<?php
		return '';
	}

	public function update( $new_instance, $old_instance ) {
		return array(
			'preset' => isset( $new_instance['preset'] ) ? absint( $new_instance['preset'] ) : 0,
			'menu'   => isset( $new_instance['menu'] ) ? sanitize_text_field( $new_instance['menu'] ) : '',
		);
	}
}
