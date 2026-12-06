<?php
/**
 * Settings schema, defaults, sanitising and CSS-variable mapping.
 *
 * Every option of a menu preset is declared once in fields(); the admin form,
 * the sanitiser and the front-end renderer all read from that one schema.
 */

defined( 'ABSPATH' ) || exit;

class YEM_Settings {

	const META_KEY = '_yem_settings';

	/**
	 * Grouped schema (group => [label, fields]).
	 */
	public static function fields() {
		static $fields = null;
		if ( null !== $fields ) {
			return $fields;
		}

		$fields = array(
			'general'    => array(
				'label'  => __( 'General', 'elegant-menus' ),
				'fields' => array(
					'menu'             => array(
						'type'    => 'menu',
						'label'   => __( 'WordPress menu', 'elegant-menus' ),
						'desc'    => __( 'Menu (or theme location) whose items are shown. Build it in Appearance → Menus; nested items become submenus (unlimited levels).', 'elegant-menus' ),
						'default' => '',
					),
					'trigger_position' => array(
						'type'    => 'select',
						'label'   => __( 'Burger position', 'elegant-menus' ),
						'options' => array(
							'inline'   => __( 'Inline (where the element / widget is placed)', 'elegant-menus' ),
							'fixed-tr' => __( 'Fixed – top right', 'elegant-menus' ),
							'fixed-tl' => __( 'Fixed – top left', 'elegant-menus' ),
							'fixed-br' => __( 'Fixed – bottom right', 'elegant-menus' ),
							'fixed-bl' => __( 'Fixed – bottom left', 'elegant-menus' ),
						),
						'default' => 'inline',
					),
					'trigger_offset'   => array(
						'type'    => 'range',
						'label'   => __( 'Fixed position offset', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 80,
						'unit'    => 'px',
						'default' => 24,
					),
					'breakpoint'       => array(
						'type'    => 'number',
						'label'   => __( 'Hide burger from width (px)', 'elegant-menus' ),
						'desc'    => __( '0 = always visible. E.g. 960 shows the burger only below 960px, so you can keep YOOtheme\'s normal navbar on desktop.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 4000,
						'default' => 0,
					),
					'label_text'       => array(
						'type'    => 'text',
						'label'   => __( 'Burger label', 'elegant-menus' ),
						'desc'    => __( 'Optional text next to the icon, e.g. "Menu". Leave empty for icon only.', 'elegant-menus' ),
						'default' => '',
					),
					'label_close'      => array(
						'type'    => 'text',
						'label'   => __( 'Close label', 'elegant-menus' ),
						'default' => '',
					),
					'label_position'   => array(
						'type'    => 'select',
						'label'   => __( 'Label position', 'elegant-menus' ),
						'options' => array(
							'right' => __( 'Right of icon', 'elegant-menus' ),
							'left'  => __( 'Left of icon', 'elegant-menus' ),
						),
						'default' => 'right',
					),
					'numbering'        => array(
						'type'    => 'checkbox',
						'label'   => __( 'Editorial numbering (01, 02…) on top-level items', 'elegant-menus' ),
						'default' => 0,
					),
					'footer_text'      => array(
						'type'    => 'textarea',
						'label'   => __( 'Footer content in the menu', 'elegant-menus' ),
						'desc'    => __( 'Optional HTML shown under the menu (contact, socials, address). Shortcodes allowed.', 'elegant-menus' ),
						'default' => '',
					),
					'z_index'          => array(
						'type'    => 'number',
						'label'   => __( 'Z-index', 'elegant-menus' ),
						'min'     => 1,
						'max'     => 2147483000,
						'default' => 10000,
					),
				),
			),
			'burger'     => array(
				'label'  => __( 'Burger icon', 'elegant-menus' ),
				'fields' => array(
					'burger_style'     => array(
						'type'    => 'select',
						'label'   => __( 'Icon morph', 'elegant-menus' ),
						'options' => array(
							'classic' => __( 'Classic – lines to X', 'elegant-menus' ),
							'squeeze' => __( 'Squeeze – collapse, then rotate', 'elegant-menus' ),
							'spin'    => __( 'Spin – half turn into X', 'elegant-menus' ),
							'elastic' => __( 'Elastic – springy overshoot', 'elegant-menus' ),
							'twist'   => __( 'Twist – whole icon rotates', 'elegant-menus' ),
							'minimal' => __( 'Minimal – two lines', 'elegant-menus' ),
							'asym'    => __( 'Asymmetric – staggered lines', 'elegant-menus' ),
						),
						'default' => 'squeeze',
					),
					'burger_shape'     => array(
						'type'    => 'select',
						'label'   => __( 'Button shape', 'elegant-menus' ),
						'options' => array(
							'none'    => __( 'None (icon only)', 'elegant-menus' ),
							'circle'  => __( 'Circle / pill', 'elegant-menus' ),
							'rounded' => __( 'Rounded square', 'elegant-menus' ),
							'square'  => __( 'Square', 'elegant-menus' ),
						),
						'default' => 'none',
					),
					'burger_size'      => array(
						'type'    => 'range',
						'label'   => __( 'Icon width', 'elegant-menus' ),
						'min'     => 16,
						'max'     => 64,
						'unit'    => 'px',
						'var'     => '--yem-bs',
						'default' => 30,
					),
					'burger_thickness' => array(
						'type'    => 'range',
						'label'   => __( 'Line thickness', 'elegant-menus' ),
						'min'     => 1,
						'max'     => 6,
						'unit'    => 'px',
						'var'     => '--yem-bt',
						'default' => 2,
					),
					'burger_gap'       => array(
						'type'    => 'range',
						'label'   => __( 'Line gap', 'elegant-menus' ),
						'min'     => 2,
						'max'     => 14,
						'unit'    => 'px',
						'var'     => '--yem-bgap',
						'default' => 6,
					),
					'burger_padding'   => array(
						'type'    => 'range',
						'label'   => __( 'Button padding', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 30,
						'unit'    => 'px',
						'var'     => '--yem-bpad',
						'default' => 10,
					),
				),
			),
			'animation'  => array(
				'label'  => __( 'Animation', 'elegant-menus' ),
				'fields' => array(
					'animation'      => array(
						'type'    => 'select',
						'label'   => __( 'Opening animation', 'elegant-menus' ),
						'options' => array(
							'circle'       => __( 'Circle reveal – grows from the burger', 'elegant-menus' ),
							'curtain'      => __( 'Curtain – two-tone drop, exits downward', 'elegant-menus' ),
							'split'        => __( 'Split – halves meet in the middle', 'elegant-menus' ),
							'diagonal'     => __( 'Diagonal sweep', 'elegant-menus' ),
							'layers'       => __( 'Layers – three colour sheets slide in', 'elegant-menus' ),
							'inset'        => __( 'Iris – rounded frame expands', 'elegant-menus' ),
							'blur'         => __( 'Frosted glass – fade with blur', 'elegant-menus' ),
							'flip'         => __( '3D flip down', 'elegant-menus' ),
							'drawer-right' => __( 'Drawer – from the right', 'elegant-menus' ),
							'drawer-left'  => __( 'Drawer – from the left', 'elegant-menus' ),
						),
						'default' => 'circle',
					),
					'item_animation' => array(
						'type'    => 'select',
						'label'   => __( 'Menu items entrance', 'elegant-menus' ),
						'options' => array(
							'mask'    => __( 'Mask – text rises from a hidden line', 'elegant-menus' ),
							'fade-up' => __( 'Fade up', 'elegant-menus' ),
							'slide'   => __( 'Slide from the side', 'elegant-menus' ),
							'rotate'  => __( '3D rotate', 'elegant-menus' ),
							'blur'    => __( 'Blur to focus', 'elegant-menus' ),
							'scale'   => __( 'Scale up', 'elegant-menus' ),
						),
						'default' => 'mask',
					),
					'hover_effect'   => array(
						'type'    => 'select',
						'label'   => __( 'Hover effect', 'elegant-menus' ),
						'options' => array(
							'roll'      => __( 'Text roll', 'elegant-menus' ),
							'underline' => __( 'Drawn underline', 'elegant-menus' ),
							'strike'    => __( 'Strike-through line', 'elegant-menus' ),
							'shift'     => __( 'Shift with accent dash', 'elegant-menus' ),
							'dim'       => __( 'Dim the others', 'elegant-menus' ),
							'none'      => __( 'Colour only', 'elegant-menus' ),
						),
						'default' => 'roll',
					),
					'duration'       => array(
						'type'    => 'range',
						'label'   => __( 'Duration', 'elegant-menus' ),
						'min'     => 300,
						'max'     => 1800,
						'step'    => 50,
						'unit'    => 'ms',
						'default' => 900,
					),
					'stagger'        => array(
						'type'    => 'range',
						'label'   => __( 'Item stagger', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 200,
						'step'    => 5,
						'unit'    => 'ms',
						'default' => 60,
					),
					'easing'         => array(
						'type'    => 'select',
						'label'   => __( 'Easing', 'elegant-menus' ),
						'options' => array(
							'expo'   => __( 'Expo – crisp and luxurious', 'elegant-menus' ),
							'quart'  => __( 'Quart – balanced', 'elegant-menus' ),
							'circ'   => __( 'Circ – fast start', 'elegant-menus' ),
							'back'   => __( 'Back – playful overshoot', 'elegant-menus' ),
							'smooth' => __( 'Smooth – soft sine', 'elegant-menus' ),
						),
						'default' => 'expo',
					),
					'drawer_width'   => array(
						'type'    => 'range',
						'label'   => __( 'Drawer width', 'elegant-menus' ),
						'min'     => 260,
						'max'     => 900,
						'step'    => 10,
						'unit'    => 'px',
						'var'     => '--yem-drawer-w',
						'default' => 480,
					),
					'backdrop_blur'  => array(
						'type'    => 'range',
						'label'   => __( 'Backdrop blur', 'elegant-menus' ),
						'desc'    => __( 'Blurs the page behind the menu. Combine with background opacity below 100% for a glass effect.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 40,
						'unit'    => 'px',
						'var'     => '--yem-blur',
						'default' => 0,
					),
				),
			),
			'submenus'   => array(
				'label'  => __( 'Submenus', 'elegant-menus' ),
				'fields' => array(
					'submenu_mode' => array(
						'type'    => 'select',
						'label'   => __( 'Submenu behaviour', 'elegant-menus' ),
						'options' => array(
							'drilldown' => __( 'Drill-down – each level slides in as its own panel', 'elegant-menus' ),
							'accordion' => __( 'Accordion – levels expand in place', 'elegant-menus' ),
						),
						'default' => 'drilldown',
					),
					'indicator'    => array(
						'type'    => 'select',
						'label'   => __( 'Submenu indicator', 'elegant-menus' ),
						'options' => array(
							'chevron' => __( 'Chevron', 'elegant-menus' ),
							'plus'    => __( 'Plus / minus', 'elegant-menus' ),
							'arrow'   => __( 'Arrow', 'elegant-menus' ),
						),
						'default' => 'chevron',
					),
					'back_label'   => array(
						'type'    => 'text',
						'label'   => __( 'Back button text (drill-down)', 'elegant-menus' ),
						'default' => 'Back',
					),
					'show_crumb'   => array(
						'type'    => 'checkbox',
						'label'   => __( 'Show parent title next to Back', 'elegant-menus' ),
						'default' => 1,
					),
				),
			),
			'colors'     => array(
				'label'  => __( 'Colours', 'elegant-menus' ),
				'fields' => array(
					'bg_color'          => array(
						'type'    => 'color',
						'label'   => __( 'Background', 'elegant-menus' ),
						'default' => '#0e0e10',
					),
					'bg_color_2'        => array(
						'type'    => 'color',
						'label'   => __( 'Background 2 (gradient / middle layer)', 'elegant-menus' ),
						'default' => '#1f1c19',
					),
					'gradient'          => array(
						'type'    => 'select',
						'label'   => __( 'Background style', 'elegant-menus' ),
						'options' => array(
							'none'   => __( 'Solid', 'elegant-menus' ),
							'linear' => __( 'Linear gradient', 'elegant-menus' ),
							'radial' => __( 'Radial glow', 'elegant-menus' ),
						),
						'default' => 'radial',
					),
					'bg_opacity'        => array(
						'type'    => 'range',
						'label'   => __( 'Background opacity', 'elegant-menus' ),
						'min'     => 20,
						'max'     => 100,
						'unit'    => '%',
						'default' => 100,
					),
					'layer_color'       => array(
						'type'    => 'color',
						'label'   => __( 'Accent layer (animation sheets)', 'elegant-menus' ),
						'var'     => '--yem-layer',
						'default' => '#c8a97e',
					),
					'text_color'        => array(
						'type'    => 'color',
						'label'   => __( 'Menu text', 'elegant-menus' ),
						'var'     => '--yem-text',
						'default' => '#f4efe6',
					),
					'hover_color'       => array(
						'type'    => 'color',
						'label'   => __( 'Hover', 'elegant-menus' ),
						'var'     => '--yem-hover',
						'default' => '#c8a97e',
					),
					'active_color'      => array(
						'type'    => 'color',
						'label'   => __( 'Current page', 'elegant-menus' ),
						'var'     => '--yem-active',
						'default' => '#c8a97e',
					),
					'sub_text_color'    => array(
						'type'    => 'color',
						'label'   => __( 'Submenu text', 'elegant-menus' ),
						'var'     => '--yem-sub-text',
						'default' => '#d9d2c5',
					),
					'muted_color'       => array(
						'type'    => 'color',
						'label'   => __( 'Muted (numbers, back, footer, icons)', 'elegant-menus' ),
						'var'     => '--yem-muted',
						'default' => '#8b8478',
					),
					'burger_color'      => array(
						'type'    => 'color',
						'label'   => __( 'Burger icon', 'elegant-menus' ),
						'var'     => '--yem-burger',
						'default' => '#141414',
					),
					'burger_color_open' => array(
						'type'    => 'color',
						'label'   => __( 'Close icon (menu open)', 'elegant-menus' ),
						'var'     => '--yem-burger-open',
						'default' => '#f4efe6',
					),
					'burger_bg'         => array(
						'type'    => 'color',
						'label'   => __( 'Burger button background (with a shape)', 'elegant-menus' ),
						'var'     => '--yem-burger-bg',
						'default' => '#ffffff',
					),
					'scrim_color'       => array(
						'type'    => 'color',
						'label'   => __( 'Page overlay (drawers)', 'elegant-menus' ),
						'default' => '#000000',
					),
					'scrim_opacity'     => array(
						'type'    => 'range',
						'label'   => __( 'Page overlay opacity', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 100,
						'unit'    => '%',
						'default' => 45,
					),
				),
			),
			'typography' => array(
				'label'  => __( 'Typography', 'elegant-menus' ),
				'fields' => array(
					'font_family'    => array(
						'type'    => 'font',
						'label'   => __( 'Font family', 'elegant-menus' ),
						'desc'    => __( 'Empty = inherit from YOOtheme. E.g. "Cormorant Garamond", serif', 'elegant-menus' ),
						'default' => '',
					),
					'font_size'      => array(
						'type'    => 'range',
						'label'   => __( 'Item size – desktop', 'elegant-menus' ),
						'min'     => 16,
						'max'     => 140,
						'unit'    => 'px',
						'var'     => '--yem-fs',
						'default' => 58,
					),
					'font_size_mobile' => array(
						'type'    => 'range',
						'label'   => __( 'Item size – mobile', 'elegant-menus' ),
						'min'     => 14,
						'max'     => 80,
						'unit'    => 'px',
						'var'     => '--yem-fs-m',
						'default' => 34,
					),
					'sub_font_size'  => array(
						'type'    => 'range',
						'label'   => __( 'Submenu item size', 'elegant-menus' ),
						'min'     => 12,
						'max'     => 80,
						'unit'    => 'px',
						'var'     => '--yem-fs-sub',
						'default' => 30,
					),
					'font_weight'    => array(
						'type'    => 'select',
						'label'   => __( 'Weight', 'elegant-menus' ),
						'options' => array(
							'200' => '200',
							'300' => '300',
							'400' => '400',
							'500' => '500',
							'600' => '600',
							'700' => '700',
							'800' => '800',
						),
						'var'     => '--yem-fw',
						'default' => '300',
					),
					'letter_spacing' => array(
						'type'    => 'range',
						'label'   => __( 'Letter spacing', 'elegant-menus' ),
						'min'     => -8,
						'max'     => 30,
						'unit'    => '/100 em',
						'default' => -2,
					),
					'line_height'    => array(
						'type'    => 'range',
						'label'   => __( 'Line height', 'elegant-menus' ),
						'min'     => 80,
						'max'     => 180,
						'unit'    => '%',
						'default' => 110,
					),
					'item_spacing'   => array(
						'type'    => 'range',
						'label'   => __( 'Space between items', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 40,
						'unit'    => 'px',
						'var'     => '--yem-gap-y',
						'default' => 4,
					),
					'text_transform' => array(
						'type'    => 'select',
						'label'   => __( 'Text transform', 'elegant-menus' ),
						'options' => array(
							'none'       => __( 'None', 'elegant-menus' ),
							'uppercase'  => __( 'UPPERCASE', 'elegant-menus' ),
							'capitalize' => __( 'Capitalize', 'elegant-menus' ),
							'lowercase'  => __( 'lowercase', 'elegant-menus' ),
						),
						'var'     => '--yem-tt',
						'default' => 'none',
					),
					'align'          => array(
						'type'    => 'select',
						'label'   => __( 'Alignment', 'elegant-menus' ),
						'options' => array(
							'left'   => __( 'Left', 'elegant-menus' ),
							'center' => __( 'Center', 'elegant-menus' ),
							'right'  => __( 'Right', 'elegant-menus' ),
						),
						'default' => 'left',
					),
				),
			),
		);

		return $fields;
	}

	/**
	 * Flat key => field definition.
	 */
	public static function flat_fields() {
		$flat = array();
		foreach ( self::fields() as $group ) {
			foreach ( $group['fields'] as $key => $field ) {
				$flat[ $key ] = $field;
			}
		}
		return $flat;
	}

	public static function defaults() {
		$defaults = array();
		foreach ( self::flat_fields() as $key => $field ) {
			$defaults[ $key ] = $field['default'];
		}
		return $defaults;
	}

	/**
	 * Ready-made colour/animation combinations offered in the admin.
	 */
	public static function style_presets() {
		return array(
			'noir'     => array(
				'label'  => 'Noir & Gold',
				'swatch' => array( '#0e0e10', '#c8a97e', '#f4efe6' ),
				'values' => array(
					'bg_color' => '#0e0e10', 'bg_color_2' => '#1f1c19', 'gradient' => 'radial', 'bg_opacity' => 100,
					'layer_color' => '#c8a97e', 'text_color' => '#f4efe6', 'hover_color' => '#c8a97e', 'active_color' => '#c8a97e',
					'sub_text_color' => '#d9d2c5', 'muted_color' => '#8b8478', 'burger_color' => '#141414', 'burger_color_open' => '#f4efe6',
					'animation' => 'circle', 'item_animation' => 'mask', 'hover_effect' => 'roll', 'easing' => 'expo',
					'font_weight' => '300', 'text_transform' => 'none', 'letter_spacing' => -2, 'backdrop_blur' => 0,
				),
			),
			'ivory'    => array(
				'label'  => 'Ivory Editorial',
				'swatch' => array( '#f3efe7', '#1a1a1a', '#9a6b3f' ),
				'values' => array(
					'bg_color' => '#f3efe7', 'bg_color_2' => '#e7dfd0', 'gradient' => 'linear', 'bg_opacity' => 100,
					'layer_color' => '#1a1a1a', 'text_color' => '#161616', 'hover_color' => '#9a6b3f', 'active_color' => '#9a6b3f',
					'sub_text_color' => '#3b3732', 'muted_color' => '#8a8176', 'burger_color' => '#161616', 'burger_color_open' => '#161616',
					'animation' => 'curtain', 'item_animation' => 'mask', 'hover_effect' => 'underline', 'easing' => 'quart',
					'font_weight' => '400', 'text_transform' => 'none', 'letter_spacing' => -3, 'numbering' => 1, 'backdrop_blur' => 0,
				),
			),
			'midnight' => array(
				'label'  => 'Midnight Glass',
				'swatch' => array( '#0b1020', '#6c7cff', '#eef1ff' ),
				'values' => array(
					'bg_color' => '#0b1020', 'bg_color_2' => '#1d2a5c', 'gradient' => 'radial', 'bg_opacity' => 78,
					'layer_color' => '#6c7cff', 'text_color' => '#eef1ff', 'hover_color' => '#9aa6ff', 'active_color' => '#9aa6ff',
					'sub_text_color' => '#c7cdf2', 'muted_color' => '#7d86b3', 'burger_color' => '#0b1020', 'burger_color_open' => '#eef1ff',
					'animation' => 'blur', 'item_animation' => 'blur', 'hover_effect' => 'shift', 'easing' => 'smooth',
					'font_weight' => '500', 'text_transform' => 'none', 'letter_spacing' => -1, 'backdrop_blur' => 18,
				),
			),
			'blush'    => array(
				'label'  => 'Blush Drawer',
				'swatch' => array( '#fbefe9', '#d9826b', '#3a2622' ),
				'values' => array(
					'bg_color' => '#fbefe9', 'bg_color_2' => '#f4d8cd', 'gradient' => 'linear', 'bg_opacity' => 100,
					'layer_color' => '#d9826b', 'text_color' => '#3a2622', 'hover_color' => '#c4654c', 'active_color' => '#c4654c',
					'sub_text_color' => '#5c423c', 'muted_color' => '#a7877d', 'burger_color' => '#3a2622', 'burger_color_open' => '#3a2622',
					'animation' => 'drawer-right', 'item_animation' => 'fade-up', 'hover_effect' => 'dim', 'easing' => 'quart',
					'font_weight' => '400', 'text_transform' => 'none', 'letter_spacing' => -1, 'submenu_mode' => 'accordion', 'indicator' => 'plus',
					'font_size' => 40, 'sub_font_size' => 22, 'backdrop_blur' => 4,
				),
			),
			'electric' => array(
				'label'  => 'Electric Layers',
				'swatch' => array( '#111111', '#ff4d2e', '#ffffff' ),
				'values' => array(
					'bg_color' => '#111111', 'bg_color_2' => '#f3ede2', 'gradient' => 'none', 'bg_opacity' => 100,
					'layer_color' => '#ff4d2e', 'text_color' => '#ffffff', 'hover_color' => '#ff4d2e', 'active_color' => '#ff4d2e',
					'sub_text_color' => '#e6e6e6', 'muted_color' => '#8c8c8c', 'burger_color' => '#111111', 'burger_color_open' => '#ffffff',
					'animation' => 'layers', 'item_animation' => 'rotate', 'hover_effect' => 'strike', 'easing' => 'expo',
					'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => -3, 'backdrop_blur' => 0,
				),
			),
			'emerald'  => array(
				'label'  => 'Emerald Split',
				'swatch' => array( '#0f2a22', '#d4af37', '#f1f5ef' ),
				'values' => array(
					'bg_color' => '#0f2a22', 'bg_color_2' => '#173d31', 'gradient' => 'none', 'bg_opacity' => 100,
					'layer_color' => '#d4af37', 'text_color' => '#f1f5ef', 'hover_color' => '#d4af37', 'active_color' => '#d4af37',
					'sub_text_color' => '#cfdcd3', 'muted_color' => '#7f9a8e', 'burger_color' => '#0f2a22', 'burger_color_open' => '#f1f5ef',
					'animation' => 'split', 'item_animation' => 'slide', 'hover_effect' => 'roll', 'easing' => 'circ',
					'font_weight' => '300', 'text_transform' => 'none', 'letter_spacing' => 0, 'backdrop_blur' => 0,
				),
			),
		);
	}

	/**
	 * Settings of a saved preset (post of type yem_menu), merged with defaults.
	 */
	public static function get_preset_settings( $post_id ) {
		$saved = $post_id ? get_post_meta( $post_id, self::META_KEY, true ) : array();
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Validate raw input against the schema. Unknown keys are dropped.
	 */
	public static function sanitize( $raw ) {
		$raw   = is_array( $raw ) ? $raw : array();
		$clean = array();

		foreach ( self::flat_fields() as $key => $field ) {
			$value = array_key_exists( $key, $raw ) ? $raw[ $key ] : $field['default'];

			switch ( $field['type'] ) {
				case 'select':
					$value = (string) $value;
					$value = array_key_exists( $value, $field['options'] ) ? $value : $field['default'];
					break;

				case 'color':
					$value = sanitize_hex_color( is_string( $value ) ? trim( $value ) : '' );
					$value = $value ? $value : $field['default'];
					break;

				case 'range':
				case 'number':
					$value = is_numeric( $value ) ? (int) round( (float) $value ) : $field['default'];
					if ( isset( $field['min'] ) ) {
						$value = max( $field['min'], $value );
					}
					if ( isset( $field['max'] ) ) {
						$value = min( $field['max'], $value );
					}
					break;

				case 'checkbox':
					$value = empty( $value ) ? 0 : 1;
					break;

				case 'textarea':
					$value = wp_kses_post( (string) $value );
					break;

				case 'font':
					$value = preg_replace( '/[^\p{L}\p{N} ,\'"\-]/u', '', (string) $value );
					$value = trim( substr( $value, 0, 200 ) );
					break;

				case 'menu':
				case 'text':
				default:
					$value = sanitize_text_field( (string) $value );
					break;
			}

			$clean[ $key ] = $value;
		}

		return $clean;
	}

	/**
	 * Modifier classes for wrapper and panel (all values are schema-validated).
	 */
	public static function modifier_classes( array $s ) {
		return array(
			'yem-b--' . $s['burger_style'],
			'yem-shape--' . $s['burger_shape'],
			'yem-anim--' . $s['animation'],
			'yem-items--' . $s['item_animation'],
			'yem-hover--' . $s['hover_effect'],
			'yem-sub--' . $s['submenu_mode'],
			'yem-ind--' . $s['indicator'],
			'yem-align--' . $s['align'],
			'yem-pos--' . $s['trigger_position'],
			'yem-labelpos--' . $s['label_position'],
		);
	}

	/**
	 * CSS custom properties for one instance.
	 */
	public static function css_vars( array $s ) {
		$easings = array(
			'expo'   => array( 'cubic-bezier(.87,0,.13,1)', 'cubic-bezier(.16,1,.3,1)' ),
			'quart'  => array( 'cubic-bezier(.76,0,.24,1)', 'cubic-bezier(.25,1,.5,1)' ),
			'circ'   => array( 'cubic-bezier(.85,0,.15,1)', 'cubic-bezier(0,.55,.45,1)' ),
			'back'   => array( 'cubic-bezier(.68,-.6,.32,1.6)', 'cubic-bezier(.34,1.56,.64,1)' ),
			'smooth' => array( 'cubic-bezier(.45,0,.55,1)', 'cubic-bezier(.33,1,.68,1)' ),
		);
		$ease    = isset( $easings[ $s['easing'] ] ) ? $easings[ $s['easing'] ] : $easings['expo'];

		$alpha = $s['bg_opacity'] / 100;
		$bg    = self::hex_to_rgba( $s['bg_color'], $alpha );
		$bg2   = self::hex_to_rgba( $s['bg_color_2'], $alpha );

		switch ( $s['gradient'] ) {
			case 'linear':
				$image = "linear-gradient(135deg, {$bg} 0%, {$bg2} 100%)";
				break;
			case 'radial':
				$image = "radial-gradient(120% 90% at 85% 10%, {$bg2} 0%, {$bg} 60%)";
				break;
			default:
				$image = 'none';
		}

		$vars = array(
			'--yem-dur'      => $s['duration'] . 'ms',
			'--yem-stagger'  => $s['stagger'] . 'ms',
			'--yem-ease'     => $ease[0],
			'--yem-ease-out' => $ease[1],
			'--yem-z'        => (string) $s['z_index'],
			'--yem-off'      => $s['trigger_offset'] . 'px',
			'--yem-bg'       => $bg,
			'--yem-bg2'      => $bg2,
			'--yem-bg-image' => $image,
			'--yem-scrim'    => self::hex_to_rgba( $s['scrim_color'], $s['scrim_opacity'] / 100 ),
			'--yem-font'     => '' !== $s['font_family'] ? $s['font_family'] : 'inherit',
			'--yem-ls'       => ( $s['letter_spacing'] / 100 ) . 'em',
			'--yem-lh'       => (string) ( $s['line_height'] / 100 ),
		);

		// Fields that map 1:1 onto a variable.
		foreach ( self::flat_fields() as $key => $field ) {
			if ( empty( $field['var'] ) ) {
				continue;
			}
			$unit                    = ( isset( $field['unit'] ) && 'px' === $field['unit'] ) ? 'px' : '';
			$vars[ $field['var'] ] = $s[ $key ] . $unit;
		}

		return $vars;
	}

	public static function hex_to_rgba( $hex, $alpha = 1 ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return 'rgba(0,0,0,' . $alpha . ')';
		}
		$alpha = max( 0, min( 1, (float) $alpha ) );
		$a     = rtrim( rtrim( number_format( $alpha, 2, '.', '' ), '0' ), '.' );
		return sprintf( 'rgba(%d,%d,%d,%s)', hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ), '' === $a ? '0' : $a );
	}
}
