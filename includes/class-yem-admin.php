<?php
/**
 * Admin: settings meta box, live preview, list columns, duplicate action.
 */

defined( 'ABSPATH' ) || exit;

class YEM_Admin {

	public static function init() {
		add_action( 'add_meta_boxes_' . YEM_Plugin::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . YEM_Plugin::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_footer', array( __CLASS__, 'preview_overlay' ) );
		add_action( 'wp_ajax_yem_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'admin_action_yem_duplicate', array( __CLASS__, 'duplicate' ) );

		add_filter( 'manage_' . YEM_Plugin::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . YEM_Plugin::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
	}

	private static function is_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && YEM_Plugin::POST_TYPE === $screen->post_type && 'post' === $screen->base;
	}

	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'elegant-menus' );
		wp_enqueue_style( 'elegant-menus-admin', YEM_URL . 'assets/css/admin.css', array(), YEM_VERSION );

		wp_enqueue_script( 'elegant-menus' );
		wp_enqueue_script( 'elegant-menus-admin', YEM_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker', 'elegant-menus' ), YEM_VERSION, true );
		wp_localize_script(
			'elegant-menus-admin',
			'YEM_ADMIN',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'yem_preview' ),
				'presets'   => YEM_Settings::style_presets(),
				'styleKeys' => YEM_Settings::style_keys(),
				'defaults'  => YEM_Settings::defaults(),
				'copied'    => __( 'Copied!', 'elegant-menus' ),
				'pickImage' => __( 'Choose background image', 'elegant-menus' ),
				'useImage'  => __( 'Use this image', 'elegant-menus' ),
			)
		);
	}

	public static function title_placeholder( $text, $post ) {
		return YEM_Plugin::POST_TYPE === $post->post_type ? __( 'Name this menu style, e.g. "Main burger – dark"', 'elegant-menus' ) : $text;
	}

	public static function meta_boxes( $post ) {
		add_meta_box( 'yem_settings', __( 'Menu settings', 'elegant-menus' ), array( __CLASS__, 'box_settings' ), null, 'normal', 'high' );
		add_meta_box( 'yem_usage', __( 'How to use', 'elegant-menus' ), array( __CLASS__, 'box_usage' ), null, 'side', 'default' );
	}

	/* ------------------------------------------------------------- preview */

	/**
	 * Live preview: a full-window overlay opened from the burger button in the
	 * settings bar, so it never pushes the settings down the page.
	 */
	public static function preview_overlay() {
		global $post;
		if ( ! self::is_screen() || ! $post ) {
			return;
		}
		$settings = YEM_Settings::sanitize( YEM_Settings::get_preset_settings( $post->ID ) );
		?>
		<div class="yem-overlay" id="yem-overlay" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Live preview', 'elegant-menus' ); ?>">
			<div class="yem-overlay__bar">
				<strong class="yem-overlay__title"><?php esc_html_e( 'Live preview', 'elegant-menus' ); ?></strong>
				<button type="button" class="button button-primary" id="yem-preview-open"><?php esc_html_e( 'Open / close menu', 'elegant-menus' ); ?></button>
				<span class="yem-admin-devices" role="group" aria-label="<?php esc_attr_e( 'Preview width', 'elegant-menus' ); ?>">
					<button type="button" class="button is-active" data-device="desktop" title="<?php esc_attr_e( 'Desktop', 'elegant-menus' ); ?>"><span class="dashicons dashicons-desktop"></span></button>
					<button type="button" class="button" data-device="tablet" title="<?php esc_attr_e( 'Tablet', 'elegant-menus' ); ?>"><span class="dashicons dashicons-tablet"></span></button>
					<button type="button" class="button" data-device="mobile" title="<?php esc_attr_e( 'Mobile', 'elegant-menus' ); ?>"><span class="dashicons dashicons-smartphone"></span></button>
				</span>
				<span class="yem-admin-hint"><?php esc_html_e( 'Shows your unsaved changes. Click the burger (or hover the navbar menu) in the page to try it.', 'elegant-menus' ); ?></span>
				<button type="button" class="yem-overlay__close" id="yem-overlay-close" aria-label="<?php esc_attr_e( 'Close preview', 'elegant-menus' ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
			</div>
			<div class="yem-stage-wrap">
				<div class="yem-stage" id="yem-stage" data-device="desktop">
					<div class="yem-stage__header">
						<span class="yem-stage__logo">Your&nbsp;Logo</span>
						<div class="yem-stage__slot" id="yem-stage-slot">
							<?php echo YEM_Renderer::render( $settings, array( 'preview' => true, 'label' => get_the_title( $post ) ) ); // phpcs:ignore ?>
						</div>
					</div>
					<div class="yem-stage__page" aria-hidden="true">
						<div class="yem-stage__hero"><span></span><span></span><span></span></div>
						<div class="yem-stage__cards"><i></i><i></i><i></i></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public static function ajax_preview() {
		check_ajax_referer( 'yem_preview', 'nonce' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_send_json_error( null, 403 );
		}
		$raw      = isset( $_POST['yem'] ) ? wp_unslash( $_POST['yem'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised by schema below.
		$settings = YEM_Settings::sanitize( $raw );
		wp_send_json_success( array( 'html' => YEM_Renderer::render( $settings, array( 'preview' => true ) ) ) );
	}

	/* ------------------------------------------------------------ settings */

	public static function box_settings( $post ) {
		$values = YEM_Settings::get_preset_settings( $post->ID );
		wp_nonce_field( 'yem_save', 'yem_nonce' );
		?>
		<?php
		$groups = array(
			'aviation' => __( 'Aviation – for flight schools & pilot academies', 'elegant-menus' ),
			'architecture' => __( 'Architecture & engineering – for architects, engineering & construction offices', 'elegant-menus' ),
			'general'  => __( 'General', 'elegant-menus' ),
		);
		?>
		<div class="yem-tabs">
			<div class="yem-tabs__bar">
				<nav class="yem-tabs__nav" role="tablist">
					<button type="button" role="tab" class="yem-tabs__tab is-active" data-tab="quick" aria-selected="true"><span class="dashicons dashicons-art"></span><?php esc_html_e( 'Quick styles', 'elegant-menus' ); ?></button>
					<?php
					$icons = array(
						'general'    => 'admin-generic',
						'navbar'     => 'menu-alt3',
						'burger'     => 'menu',
						'animation'  => 'controls-play',
						'submenus'   => 'editor-ul',
						'content'    => 'format-image',
						'colors'     => 'admin-appearance',
						'typography' => 'editor-textcolor',
					);
					foreach ( YEM_Settings::fields() as $group_key => $group ) :
						$icon = isset( $icons[ $group_key ] ) ? $icons[ $group_key ] : 'admin-settings';
						?>
						<button type="button" role="tab" class="yem-tabs__tab" data-tab="<?php echo esc_attr( $group_key ); ?>" aria-selected="false"<?php echo self::show_attr( $group ); // phpcs:ignore ?>><span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span><?php echo esc_html( $group['label'] ); ?></button>
					<?php endforeach; ?>
				</nav>
				<button type="button" class="yem-launch" id="yem-launch" aria-controls="yem-overlay" title="<?php esc_attr_e( 'Live preview', 'elegant-menus' ); ?>">
					<span class="yem-launch__icon" aria-hidden="true"><i></i><i></i><i></i></span>
					<span class="yem-launch__text"><?php esc_html_e( 'Preview', 'elegant-menus' ); ?></span>
				</button>
			</div>

			<div class="yem-tabs__panel is-active" role="tabpanel" data-panel="quick">
		<div class="yem-quick">
					<p class="description"><?php esc_html_e( 'One click sets layout, colours, animations and type (your menu, texts and image stay). Fine-tune afterwards.', 'elegant-menus' ); ?></p>
					<?php foreach ( $groups as $group_key => $group_label ) : ?>
						<p class="yem-quick__group"><?php echo esc_html( $group_label ); ?></p>
						<div class="yem-quick__list">
							<?php foreach ( YEM_Settings::style_presets() as $key => $preset ) : ?>
								<?php
								if ( ( isset( $preset['group'] ) ? $preset['group'] : 'general' ) !== $group_key ) {
									continue;
								}
								?>
								<button type="button" class="yem-quick__item" data-preset="<?php echo esc_attr( $key ); ?>"<?php echo ! empty( $preset['note'] ) ? ' title="' . esc_attr( $preset['note'] ) . '"' : ''; ?>>
									<span class="yem-quick__swatch">
										<?php foreach ( $preset['swatch'] as $color ) : ?>
											<i style="background:<?php echo esc_attr( $color ); ?>"></i>
										<?php endforeach; ?>
									</span>
									<span class="yem-quick__name"><?php echo esc_html( $preset['label'] ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>

			</div>

			<?php foreach ( YEM_Settings::fields() as $group_key => $group ) : ?>
				<div class="yem-tabs__panel" role="tabpanel" data-panel="<?php echo esc_attr( $group_key ); ?>">
					<div class="yem-fields<?php echo 'colors' === $group_key ? ' yem-fields--colors' : ''; ?>">
						<?php
						foreach ( $group['fields'] as $key => $field ) {
							self::field( $key, $field, $values[ $key ] );
						}
						?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * data-show='{"menu_type":["navbar"]}': the field or tab is shown only for these values.
	 */
	private static function show_attr( array $def ) {
		return empty( $def['show'] ) ? '' : ' data-show="' . esc_attr( wp_json_encode( $def['show'] ) ) . '"';
	}

	private static function field( $key, array $field, $value ) {
		$id   = 'yem-field-' . $key;
		$name = 'yem[' . $key . ']';
		$wide = in_array( $field['type'], array( 'textarea', 'menu', 'image', 'svg' ), true ) ? ' yem-field--wide' : '';

		echo '<div class="yem-field yem-field--' . esc_attr( $field['type'] ) . $wide . '" data-key="' . esc_attr( $key ) . '"' . self::show_attr( $field ) . '>'; // phpcs:ignore

		if ( 'checkbox' === $field['type'] ) {
			printf(
				'<label class="yem-check"><input type="hidden" name="%1$s" value="0"><input type="checkbox" id="%2$s" name="%1$s" value="1" %3$s> <span>%4$s</span></label>',
				esc_attr( $name ),
				esc_attr( $id ),
				checked( (int) $value, 1, false ),
				esc_html( $field['label'] )
			);
		} else {
			printf( '<label class="yem-field__label" for="%s">%s</label>', esc_attr( $id ), esc_html( $field['label'] ) );

			switch ( $field['type'] ) {
				case 'select':
					printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
					foreach ( $field['options'] as $opt => $label ) {
						printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( (string) $value, (string) $opt, false ), esc_html( $label ) );
					}
					echo '</select>';
					break;

				case 'menu':
					printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
					printf( '<option value="">%s</option>', esc_html__( '— Automatic (first assigned menu) —', 'elegant-menus' ) );
					$menus = wp_get_nav_menus();
					if ( $menus ) {
						printf( '<optgroup label="%s">', esc_attr__( 'Menus', 'elegant-menus' ) );
						foreach ( $menus as $menu ) {
							printf( '<option value="%d" %s>%s</option>', (int) $menu->term_id, selected( (string) $value, (string) $menu->term_id, false ), esc_html( $menu->name ) );
						}
						echo '</optgroup>';
					}
					$locations = get_registered_nav_menus();
					if ( $locations ) {
						printf( '<optgroup label="%s">', esc_attr__( 'Theme locations', 'elegant-menus' ) );
						foreach ( $locations as $loc => $label ) {
							printf( '<option value="%s" %s>%s</option>', esc_attr( 'loc:' . $loc ), selected( (string) $value, 'loc:' . $loc, false ), esc_html( $label ) );
						}
						echo '</optgroup>';
					}
					echo '</select>';
					printf( ' <a href="%s" target="_blank">%s</a>', esc_url( admin_url( 'nav-menus.php' ) ), esc_html__( 'Edit menus ↗', 'elegant-menus' ) );
					break;

				case 'color':
					printf( '<input type="text" class="yem-color" id="%s" name="%s" value="%s" data-default-color="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_attr( $field['default'] ) );
					break;

				case 'range':
					printf(
						'<div class="yem-range"><input type="range" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="%6$s"><output for="%1$s">%3$s</output><span class="yem-range__unit">%7$s</span></div>',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $value ),
						esc_attr( $field['min'] ),
						esc_attr( $field['max'] ),
						esc_attr( isset( $field['step'] ) ? $field['step'] : 1 ),
						esc_html( isset( $field['unit'] ) ? $field['unit'] : '' )
					);
					break;

				case 'number':
					printf(
						'<input type="number" class="small-text" id="%s" name="%s" value="%s" min="%s" max="%s">',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $value ),
						esc_attr( isset( $field['min'] ) ? $field['min'] : '' ),
						esc_attr( isset( $field['max'] ) ? $field['max'] : '' )
					);
					break;

				case 'image':
					printf(
						'<div class="yem-image"><span class="yem-image__thumb"%4$s></span><input type="url" class="regular-text" id="%1$s" name="%2$s" value="%3$s" placeholder="https://"> <button type="button" class="button yem-image__pick">%5$s</button> <button type="button" class="button-link yem-image__clear">%6$s</button></div>',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $value ),
						$value ? ' style="background-image:url(\'' . esc_url( $value ) . '\')"' : '',
						esc_html__( 'Choose image', 'elegant-menus' ),
						esc_html__( 'Remove', 'elegant-menus' )
					);
					break;

				case 'svg':
					printf(
						'<div class="yem-svg"><span class="yem-svg__preview" aria-hidden="true">%4$s</span><div class="yem-svg__body"><textarea id="%1$s" name="%2$s" rows="3" class="large-text code" spellcheck="false" placeholder="&lt;svg …&gt;&lt;/svg&gt;">%3$s</textarea><label class="button yem-svg__pick">%5$s<input type="file" accept=".svg,image/svg+xml" hidden></label> <button type="button" class="button-link yem-svg__clear">%6$s</button></div></div>',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_textarea( $value ),
						$value ? '<img alt="" src="data:image/svg+xml;base64,' . base64_encode( $value ) . '">' : '',
						esc_html__( 'Choose .svg file', 'elegant-menus' ),
						esc_html__( 'Use default', 'elegant-menus' )
					);
					break;

				case 'url':
					printf( '<input type="url" class="regular-text" id="%s" name="%s" value="%s" placeholder="https://">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
					break;

				case 'textarea':
					printf( '<textarea id="%s" name="%s" rows="3" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
					break;

				default:
					printf( '<input type="text" class="regular-text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			}
		}

		if ( ! empty( $field['desc'] ) ) {
			echo '<p class="description">' . esc_html( $field['desc'] ) . '</p>';
		}
		echo '</div>';
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['yem_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['yem_nonce'] ), 'yem_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw = isset( $_POST['yem'] ) ? wp_unslash( $_POST['yem'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised by schema.
		$clean = YEM_Settings::sanitize( $raw );
		update_post_meta( $post_id, YEM_Settings::META_KEY, $clean );
		update_post_meta( $post_id, YEM_Plugin::SITEWIDE_KEY, $clean['sitewide'] ? '1' : '0' );
	}

	/* --------------------------------------------------------------- usage */

	public static function box_usage( $post ) {
		$code = sprintf( '[elegant_menu id="%d"]', $post->ID );
		?>
		<p><strong><?php esc_html_e( 'Easiest: every page', 'elegant-menus' ); ?></strong><br>
		<?php esc_html_e( 'Tick "Show on every page automatically" in the General tab and publish. Done.', 'elegant-menus' ); ?></p>
		<p><strong><?php esc_html_e( 'YOOtheme Pro builder', 'elegant-menus' ); ?></strong><br>
		<?php
		/* translators: %d: preset id */
		printf( esc_html__( 'Add the "Elegant Menu" element and enter style ID %d.', 'elegant-menus' ), (int) $post->ID );
		?>
		</p>
		<p><strong><?php esc_html_e( 'Header / Navbar position', 'elegant-menus' ); ?></strong><br>
		<?php esc_html_e( 'Appearance → Widgets → add the "Elegant Menu" widget to a YOOtheme position such as Header or Navbar.', 'elegant-menus' ); ?></p>
		<p><strong><?php esc_html_e( 'Shortcode', 'elegant-menus' ); ?></strong></p>
		<p class="yem-code"><code><?php echo esc_html( $code ); ?></code> <button type="button" class="button button-small yem-copy" data-copy="<?php echo esc_attr( $code ); ?>"><?php esc_html_e( 'Copy', 'elegant-menus' ); ?></button></p>
		<p class="description"><?php esc_html_e( 'Add menu="slug" to use a different WordPress menu with the same style.', 'elegant-menus' ); ?></p>
		<?php
	}

	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['yem_style']     = __( 'Animation', 'elegant-menus' );
				$new['yem_shortcode'] = __( 'Shortcode / ID', 'elegant-menus' );
			}
		}
		return $new;
	}

	public static function column( $column, $post_id ) {
		if ( 'yem_shortcode' === $column ) {
			printf( '<code>[elegant_menu id="%d"]</code>', (int) $post_id );
			if ( '1' === get_post_meta( $post_id, YEM_Plugin::SITEWIDE_KEY, true ) ) {
				echo ' <span class="yem-badge">' . esc_html__( 'Every page', 'elegant-menus' ) . '</span>';
			}
		} elseif ( 'yem_style' === $column ) {
			$s      = YEM_Settings::sanitize( YEM_Settings::get_preset_settings( $post_id ) );
			$fields = YEM_Settings::flat_fields();
			printf(
				'<span class="yem-dot" style="background:%s"></span><span class="yem-dot" style="background:%s"></span> %s',
				esc_attr( $s['bg_color'] ),
				esc_attr( $s['layer_color'] ),
				esc_html( strtok( $fields['animation']['options'][ $s['animation'] ], '–' ) )
			);
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( YEM_Plugin::POST_TYPE === $post->post_type && current_user_can( 'edit_post', $post->ID ) ) {
			$url                   = wp_nonce_url( admin_url( 'admin.php?action=yem_duplicate&post=' . $post->ID ), 'yem_duplicate_' . $post->ID );
			$actions['yem_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'elegant-menus' ) . '</a>';
		}
		return $actions;
	}

	public static function duplicate() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'yem_duplicate_' . $id );
		$post = get_post( $id );
		if ( ! $post || YEM_Plugin::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'elegant-menus' ) );
		}
		$new_id = wp_insert_post(
			array(
				'post_type'   => YEM_Plugin::POST_TYPE,
				/* translators: %s: original title */
				'post_title'  => sprintf( __( '%s (copy)', 'elegant-menus' ), $post->post_title ),
				'post_status' => 'draft',
			)
		);
		if ( $new_id && ! is_wp_error( $new_id ) ) {
			$copy             = YEM_Settings::get_preset_settings( $id );
			$copy['sitewide'] = 0; // a copy never appears on the site by itself
			update_post_meta( $new_id, YEM_Settings::META_KEY, $copy );
			wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new_id ) );
			exit;
		}
		wp_die( esc_html__( 'Could not duplicate.', 'elegant-menus' ) );
	}
}
