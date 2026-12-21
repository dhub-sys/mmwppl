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
					'menu_type'        => array(
						'type'    => 'select',
						'label'   => __( 'Menu type', 'elegant-menus' ),
						'desc'    => __( 'Burger: a button that opens a full-screen, modal or off-canvas menu. Navbar: horizontal items with elegant dropdowns (up to 4 and more levels), for the desktop header.', 'elegant-menus' ),
						'options' => array(
							'burger' => __( 'Burger menu (panel)', 'elegant-menus' ),
							'navbar' => __( 'Navbar menu with dropdowns (desktop)', 'elegant-menus' ),
						),
						'default' => 'burger',
					),
					'visibility'       => array(
						'type'    => 'select',
						'label'   => __( 'Visibility', 'elegant-menus' ),
						'desc'    => __( 'Same breakpoints as YOOtheme: Small 640px, Medium 960px, Large 1200px, X-Large 1600px. E.g. a burger "Hidden from Medium" together with a navbar menu "Visible from Medium".', 'elegant-menus' ),
						'options' => array(
							''       => __( 'Always visible', 'elegant-menus' ),
							'v-s'    => __( 'Visible from Small (Phone Landscape)', 'elegant-menus' ),
							'v-m'    => __( 'Visible from Medium (Tablet Landscape)', 'elegant-menus' ),
							'v-l'    => __( 'Visible from Large (Desktop)', 'elegant-menus' ),
							'v-xl'   => __( 'Visible from X-Large (Large Screens)', 'elegant-menus' ),
							'h-s'    => __( 'Hidden from Small (Phone Landscape)', 'elegant-menus' ),
							'h-m'    => __( 'Hidden from Medium (Tablet Landscape)', 'elegant-menus' ),
							'h-l'    => __( 'Hidden from Large (Desktop)', 'elegant-menus' ),
							'h-xl'   => __( 'Hidden from X-Large (Large Screens)', 'elegant-menus' ),
							'custom' => __( 'Custom width (px)', 'elegant-menus' ),
						),
						'default' => '',
					),
					'breakpoint'       => array(
						'type'    => 'number',
						'label'   => __( 'Custom: hidden from width (px)', 'elegant-menus' ),
						'desc'    => __( 'E.g. 1100 shows the menu only below 1100px.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 4000,
						'default' => 0,
						'show'    => array( 'visibility' => array( 'custom' ) ),
					),
					'sitewide'         => array(
						'type'    => 'checkbox',
						'label'   => __( 'Show on every page automatically', 'elegant-menus' ),
						'desc'    => __( 'No widget, element or shortcode needed. The burger is fixed to a corner of the screen (see Burger position; "Inline" becomes top right). Takes effect once the style is published.', 'elegant-menus' ),
						'default' => 0,
					),
					'menu'             => array(
						'type'    => 'menu',
						'label'   => __( 'WordPress menu', 'elegant-menus' ),
						'desc'    => __( 'Menu (or theme location) whose items are shown. Build it in Appearance → Menus; nested items become submenus (unlimited levels).', 'elegant-menus' ),
						'default' => '',
					),
					'layout'           => array(
						'type'    => 'select',
						'label'   => __( 'Menu layout', 'elegant-menus' ),
						'desc'    => __( 'Fullscreen covers the whole page. Modal is a centred window. Off-canvas slides a side panel over the page. Every opening animation works with every layout.', 'elegant-menus' ),
						'options' => array(
							'fullscreen'      => __( 'Full modal – fullscreen', 'elegant-menus' ),
							'modal'           => __( 'Centred modal window', 'elegant-menus' ),
							'offcanvas-right' => __( 'Off-canvas – right', 'elegant-menus' ),
							'offcanvas-left'  => __( 'Off-canvas – left', 'elegant-menus' ),
						),
						'default' => 'fullscreen',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'offcanvas_floating' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Floating off-canvas (detached, rounded panel)', 'elegant-menus' ),
						'default' => 0,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'panel_width_unit' => array(
						'type'    => 'select',
						'label'   => __( 'Width in', 'elegant-menus' ),
						'options' => array(
							'px' => __( 'Pixels', 'elegant-menus' ),
							'%'  => __( '% of the screen width', 'elegant-menus' ),
						),
						'default' => 'px',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'panel_width'      => array(
						'type'    => 'range',
						'label'   => __( 'Off-canvas / modal width (px)', 'elegant-menus' ),
						'min'     => 260,
						'max'     => 1000,
						'step'    => 10,
						'unit'    => 'px',
						'default' => 480,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'panel_width_pct'  => array(
						'type'    => 'range',
						'label'   => __( 'Off-canvas / modal width (%)', 'elegant-menus' ),
						'desc'    => __( 'Used when "Width in" is set to % of the screen width.', 'elegant-menus' ),
						'min'     => 20,
						'max'     => 100,
						'unit'    => '%',
						'default' => 40,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'panel_radius'     => array(
						'type'    => 'range',
						'label'   => __( 'Corner radius (modal & floating)', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 48,
						'unit'    => 'px',
						'var'     => '--yem-radius',
						'default' => 20,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'padding_x'        => array(
						'type'    => 'range',
						'label'   => __( 'Left / right padding', 'elegant-menus' ),
						'desc'    => __( '0 = automatic (responsive). On phones it is capped so the menu keeps its room.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 200,
						'unit'    => 'px',
						'default' => 0,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'trigger_position' => array(
						'type'    => 'select',
						'label'   => __( 'Burger position', 'elegant-menus' ),
						'desc'    => __( '"Inside the YOOtheme navbar" puts the burger in the header: vertically centred, it scrolls and sticks with the navbar, and follows the desktop or mobile header automatically.', 'elegant-menus' ),
						'options' => array(
							'navbar'   => __( 'Inside the YOOtheme navbar (recommended with YOOtheme)', 'elegant-menus' ),
							'inline'   => __( 'Inline (where the element / widget is placed)', 'elegant-menus' ),
							'fixed-tr' => __( 'Fixed – top right', 'elegant-menus' ),
							'fixed-tl' => __( 'Fixed – top left', 'elegant-menus' ),
							'fixed-br' => __( 'Fixed – bottom right', 'elegant-menus' ),
							'fixed-bl' => __( 'Fixed – bottom left', 'elegant-menus' ),
						),
						'default' => 'inline',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'navbar_side'      => array(
						'type'    => 'select',
						'label'   => __( 'Side of the navbar', 'elegant-menus' ),
						'options' => array(
							'right' => __( 'Right (after the menu / widgets)', 'elegant-menus' ),
							'left'  => __( 'Left (before the logo)', 'elegant-menus' ),
						),
						'default' => 'right',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'navbar_selector'  => array(
						'type'    => 'text',
						'label'   => __( 'Navbar container (advanced)', 'elegant-menus' ),
						'desc'    => __( 'Optional CSS selector of the element the burger is moved into, e.g. .tm-header .uk-navbar-center. Empty = automatic.', 'elegant-menus' ),
						'default' => '',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'navbar_style'     => array(
						'type'    => 'checkbox',
						'label'   => __( 'Burger follows the YOOtheme navbar style (colour, hover, height, transparent & sticky header)', 'elegant-menus' ),
						'desc'    => __( 'Uses the navbar toggle colours from the YOOtheme customizer instead of "Burger icon" colour below.', 'elegant-menus' ),
						'default' => 1,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'below_navbar'     => array(
						'type'    => 'checkbox',
						'label'   => __( 'Open below the navbar', 'elegant-menus' ),
						'desc'    => __( 'The menu opens under the header, which stays visible; the burger itself turns into the close X (and the label into the close text) in the same spot.', 'elegant-menus' ),
						'default' => 0,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'hide_theme_toggle' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Hide YOOtheme\'s own menu burger', 'elegant-menus' ),
						'desc'    => __( 'Avoids two burgers in the mobile header.', 'elegant-menus' ),
						'default' => 0,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'trigger_offset'   => array(
						'type'    => 'range',
						'label'   => __( 'Fixed position offset', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 80,
						'unit'    => 'px',
						'default' => 24,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'label_text'       => array(
						'type'    => 'text',
						'label'   => __( 'Burger label', 'elegant-menus' ),
						'desc'    => __( 'Optional text next to the icon, e.g. "Menu". Leave empty for icon only.', 'elegant-menus' ),
						'default' => '',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'label_close'      => array(
						'type'    => 'text',
						'label'   => __( 'Close label', 'elegant-menus' ),
						'default' => '',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'label_position'   => array(
						'type'    => 'select',
						'label'   => __( 'Label position', 'elegant-menus' ),
						'options' => array(
							'right' => __( 'Right of icon', 'elegant-menus' ),
							'left'  => __( 'Left of icon', 'elegant-menus' ),
						),
						'default' => 'right',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'numbering'        => array(
						'type'    => 'checkbox',
						'label'   => __( 'Editorial numbering (01, 02…) on top-level items', 'elegant-menus' ),
						'default' => 0,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
			'navbar'     => array(
				'label'  => __( 'Navbar & dropdowns', 'elegant-menus' ),
				'show'   => array( 'menu_type' => array( 'navbar' ) ),
				'fields' => array(
					'nav_dropdown'    => array(
						'type'    => 'select',
						'label'   => __( 'Dropdown style', 'elegant-menus' ),
						'desc'    => __( 'Every style supports 4 and more levels.', 'elegant-menus' ),
						'options' => array(
							'columns' => __( 'Flight plan columns – each level opens the next column', 'elegant-menus' ),
							'drill'   => __( 'Drill-down – one dropdown, levels slide in with Back and path', 'elegant-menus' ),
							'cascade' => __( 'Cascade – classic flyouts to the side', 'elegant-menus' ),
							'mega'    => __( 'Mega menu – level 2 as column headings, level 3 lists, level 4 expands in place', 'elegant-menus' ),
						),
						'default' => 'columns',
					),
					'nav_dd_span'     => array(
						'type'    => 'select',
						'label'   => __( 'Dropdown width', 'elegant-menus' ),
						'desc'    => __( 'Follow YOOtheme: when the YOOtheme navbar uses a dropbar (Customizer → Header → Navbar → Dropbar), dropdowns open full width under the header with their list under the item; otherwise they open under the item.', 'elegant-menus' ),
						'options' => array(
							'theme' => __( 'Follow YOOtheme (dropbar = full width)', 'elegant-menus' ),
							'style' => __( 'As the dropdown style (columns and mega full width)', 'elegant-menus' ),
							'full'  => __( 'Always full width', 'elegant-menus' ),
							'item'  => __( 'Always under the item', 'elegant-menus' ),
						),
						'default' => 'theme',
					),
					'nav_animation'   => array(
						'type'    => 'select',
						'label'   => __( 'Dropdown animation', 'elegant-menus' ),
						'options' => array(
							'glide'   => __( 'Glide – rises softly with a touch of blur', 'elegant-menus' ),
							'fade'    => __( 'Fade', 'elegant-menus' ),
							'slide'   => __( 'Slide down', 'elegant-menus' ),
							'curtain' => __( 'Curtain – unrolls from the top', 'elegant-menus' ),
						),
						'default' => 'glide',
					),
					'nav_trigger'     => array(
						'type'    => 'select',
						'label'   => __( 'Open dropdowns on', 'elegant-menus' ),
						'options' => array(
							'hover' => __( 'Hover (click on touch screens)', 'elegant-menus' ),
							'click' => __( 'Click', 'elegant-menus' ),
						),
						'default' => 'hover',
					),
					'nav_duration'    => array(
						'type'    => 'range',
						'label'   => __( 'Dropdown duration', 'elegant-menus' ),
						'min'     => 150,
						'max'     => 1000,
						'step'    => 10,
						'unit'    => 'ms',
						'default' => 420,
					),
					'nav_replace'     => array(
						'type'    => 'checkbox',
						'label'   => __( 'Replace YOOtheme\'s desktop menu', 'elegant-menus' ),
						'desc'    => __( 'The menu moves into the YOOtheme header in place of the theme\'s own navbar menu (which is hidden). Works with "Show on every page", a widget or a shortcode.', 'elegant-menus' ),
						'default' => 1,
					),
					'nav_position'    => array(
						'type'    => 'select',
						'label'   => __( 'Position in the header', 'elegant-menus' ),
						'desc'    => __( 'Automatic follows the header layout of the YOOtheme customizer (Header → Layout): e.g. Horizontal Right puts the menu on the right, Horizontal Center Logo / Stacked Center Split share it on both sides of the logo.', 'elegant-menus' ),
						'options' => array(
							'auto'    => __( 'Automatic – from the YOOtheme header layout', 'elegant-menus' ),
							'left'    => __( 'Left (after the logo)', 'elegant-menus' ),
							'center'  => __( 'Center', 'elegant-menus' ),
							'right'   => __( 'Right', 'elegant-menus' ),
							'justify' => __( 'Justify (fills the navbar)', 'elegant-menus' ),
							'split'   => __( 'Split around a centred logo', 'elegant-menus' ),
						),
						'default' => 'auto',
						'show'    => array( 'nav_replace' => array( '1' ) ),
					),
					'nav_selector'    => array(
						'type'    => 'text',
						'label'   => __( 'Exact place (advanced)', 'elegant-menus' ),
						'desc'    => __( 'Optional CSS selector: the menu goes right before this element (which is hidden if it is a menu), e.g. .tm-header .uk-navbar-right .uk-navbar-nav. Overrides the position above.', 'elegant-menus' ),
						'default' => '',
						'show'    => array( 'nav_replace' => array( '1' ) ),
					),
					'nav_theme_style' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Top-level items follow the YOOtheme navbar style', 'elegant-menus' ),
						'desc'    => __( 'Font, colours, height and transparent / sticky header from the YOOtheme customizer. Off: the font sizes and colours below.', 'elegant-menus' ),
						'default' => 1,
					),
					'nav_hover'       => array(
						'type'    => 'select',
						'label'   => __( 'Top-level hover', 'elegant-menus' ),
						'options' => array(
							'flight'    => __( 'Flight – the plane draws the nav line', 'elegant-menus' ),
							'dimension' => __( 'Dimension – a drafting dimension line with end ticks', 'elegant-menus' ),
							'underline' => __( 'Drawn underline', 'elegant-menus' ),
							'theme'     => __( 'Theme default', 'elegant-menus' ),
						),
						'default' => 'flight',
					),
					'nav_plane_fit'   => array(
						'type'    => 'select',
						'label'   => __( 'Top-level flight: where the plane lands', 'elegant-menus' ),
						'options' => array(
							'after'  => __( 'Just after the word (needs a little space beside it)', 'elegant-menus' ),
							'inside' => __( 'At the end of the word (stays within the text, line a little shorter)', 'elegant-menus' ),
						),
						'default' => 'after',
						'show'    => array( 'nav_hover' => array( 'flight' ) ),
					),
					'nav_item_pad'    => array(
						'type'    => 'range',
						'label'   => __( 'Extra left / right space of top-level items', 'elegant-menus' ),
						'desc'    => __( 'Added to the padding of each top-level item, also with the YOOtheme navbar style: the items (and their hover / active background) get wider, so there is room for the plane. The menu itself does not move.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 60,
						'unit'    => 'px',
						'var'     => '--yem-nb-ipad',
						'default' => 0,
					),
					'nav_active_line' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Keep the line under the current section (parked plane)', 'elegant-menus' ),
						'default' => 1,
					),
					'nav_parent_icon' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Small chevron on top-level items with a dropdown', 'elegant-menus' ),
						'default' => 1,
					),
					'nav_descriptions' => array(
						'type'    => 'checkbox',
						'label'   => __( 'Show menu item descriptions', 'elegant-menus' ),
						'desc'    => __( 'The "Description" field of each item in Appearance → Menus (enable it in Screen Options) appears under the item.', 'elegant-menus' ),
						'default' => 1,
					),
					'nav_card'        => array(
						'type'    => 'checkbox',
						'label'   => __( 'Featured card in full-width dropdowns', 'elegant-menus' ),
						'desc'    => __( 'Flight plan columns and Mega menu. Image: Content → Background image. Text: Content → Footer content. Button: Content → Call-to-action text and link.', 'elegant-menus' ),
						'default' => 1,
					),
					'nav_shadow'      => array(
						'type'    => 'checkbox',
						'label'   => __( 'Soft shadow under dropdowns', 'elegant-menus' ),
						'default' => 1,
					),
					'nav_font_size'   => array(
						'type'    => 'range',
						'label'   => __( 'Top-level font size', 'elegant-menus' ),
						'desc'    => __( 'When the YOOtheme navbar style is off.', 'elegant-menus' ),
						'min'     => 11,
						'max'     => 26,
						'unit'    => 'px',
						'var'     => '--yem-nb-fs',
						'default' => 15,
					),
					'nav_item_gap'    => array(
						'type'    => 'range',
						'label'   => __( 'Space between top-level items', 'elegant-menus' ),
						'desc'    => __( 'When the YOOtheme navbar style is off (with it, YOOtheme sets the gap; use "Extra left / right space" above).', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 80,
						'unit'    => 'px',
						'var'     => '--yem-nb-gap',
						'default' => 30,
					),
					'nav_dd_font_size' => array(
						'type'    => 'range',
						'label'   => __( 'Dropdown font size', 'elegant-menus' ),
						'min'     => 12,
						'max'     => 26,
						'unit'    => 'px',
						'var'     => '--yem-nb-dfs',
						'default' => 15,
					),
					'nav_dd_weight'   => array(
						'type'    => 'select',
						'label'   => __( 'Dropdown font weight', 'elegant-menus' ),
						'options' => array(
							'300' => __( 'Light', 'elegant-menus' ),
							'400' => __( 'Regular', 'elegant-menus' ),
							'500' => __( 'Medium', 'elegant-menus' ),
							'600' => __( 'Semi-bold', 'elegant-menus' ),
						),
						'var'     => '--yem-nb-fw',
						'default' => '400',
					),
					'nav_dd_spacing'  => array(
						'type'    => 'range',
						'label'   => __( 'Space between dropdown items', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 24,
						'unit'    => 'px',
						'var'     => '--yem-nb-gy',
						'default' => 7,
					),
					'nav_dd_width'    => array(
						'type'    => 'range',
						'label'   => __( 'Dropdown / column width', 'elegant-menus' ),
						'min'     => 180,
						'max'     => 420,
						'step'    => 5,
						'unit'    => 'px',
						'var'     => '--yem-nb-w',
						'default' => 260,
					),
					'nav_col_rows'    => array(
						'type'    => 'range',
						'label'   => __( 'Flight plan columns: items per column', 'elegant-menus' ),
						'desc'    => __( 'From the 2nd submenu on, a longer list is laid out in several balanced columns (e.g. 8 items with 6 = 2 columns of 4). 0 = always one column.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 20,
						'default' => 6,
						'show'    => array( 'nav_dropdown' => array( 'columns' ) ),
					),
					'nav_mega_width'  => array(
						'type'    => 'range',
						'label'   => __( 'Full-width dropdown: content width', 'elegant-menus' ),
						'min'     => 600,
						'max'     => 1800,
						'step'    => 10,
						'unit'    => 'px',
						'var'     => '--yem-nb-mw',
						'default' => 1200,
					),
					'nav_dd_radius'   => array(
						'type'    => 'range',
						'label'   => __( 'Dropdown corner radius', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 28,
						'unit'    => 'px',
						'var'     => '--yem-nb-r',
						'default' => 12,
					),
					'nav_line_color'  => array(
						'type'    => 'color',
						'label'   => __( 'Top-level line colour', 'elegant-menus' ),
						'desc'    => __( 'The hover / active line under the top-level items. Empty = the colour of the item text, which follows the navbar (light on dark, dark on light).', 'elegant-menus' ),
						'default' => '',
					),
					'nav_hover_radius' => array(
						'type'    => 'range',
						'label'   => __( 'Corner radius of the item hover background', 'elegant-menus' ),
						'desc'    => __( 'The light background behind the hovered / open item in the dropdown columns. 0 = square corners.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 24,
						'unit'    => 'px',
						'var'     => '--yem-nb-hr',
						'default' => 10,
					),
					'nav_colhead_case' => array(
						'type'    => 'select',
						'label'   => __( 'Column headings', 'elegant-menus' ),
						'desc'    => __( 'The small title above each column (e.g. the name of the parent item).', 'elegant-menus' ),
						'options' => array(
							'uppercase'  => __( 'Uppercase, spaced', 'elegant-menus' ),
							'none'       => __( 'As written', 'elegant-menus' ),
							'capitalize' => __( 'Capitalise each word', 'elegant-menus' ),
						),
						'default' => 'uppercase',
					),
					'nav_colhead_size' => array(
						'type'    => 'range',
						'label'   => __( 'Column headings – font size', 'elegant-menus' ),
						'desc'    => __( '0 = automatic (a little smaller than the items).', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 32,
						'unit'    => 'px',
						'default' => 0,
					),
					'nav_colhead_color' => array(
						'type'    => 'color',
						'label'   => __( 'Column headings – colour', 'elegant-menus' ),
						'desc'    => __( 'Empty = the muted colour of the look.', 'elegant-menus' ),
						'default' => '',
					),
					'nav_colhead_weight' => array(
						'type'    => 'select',
						'label'   => __( 'Column headings – font weight', 'elegant-menus' ),
						'options' => array(
							''    => __( 'Automatic (500)', 'elegant-menus' ),
							'300' => '300',
							'400' => '400',
							'500' => '500',
							'600' => '600',
							'700' => '700',
						),
						'default' => '',
					),
					'nav_dd_offset'   => array(
						'type'    => 'range',
						'label'   => __( 'Dropdown distance from the item', 'elegant-menus' ),
						'desc'    => __( 'Cascade and Drill-down. Full-width dropdowns sit right under the header.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 30,
						'unit'    => 'px',
						'var'     => '--yem-nb-off',
						'default' => 8,
					),
					'nav_dd_z'        => array(
						'type'    => 'number',
						'label'   => __( 'Dropdown z-index', 'elegant-menus' ),
						'desc'    => __( 'Stacking order of the submenus (dropdowns). Raise it if page elements cover them. While a dropdown is open, the header is raised to the same value, so dropdowns also cover sticky page sections.', 'elegant-menus' ),
						'min'     => 1,
						'max'     => 2147483000,
						'var'     => '--yem-nb-ddz',
						'default' => 10000,
					),
				),
			),
			'burger'     => array(
				'label'  => __( 'Burger icon', 'elegant-menus' ),
				'show'   => array( 'menu_type' => array( 'burger' ) ),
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
							'circle'   => __( 'Circle reveal – grows from the burger', 'elegant-menus' ),
							'draft'    => __( 'Drafting – a hairline sweeps across and draws the panel', 'elegant-menus' ),
							'card'     => __( 'Card glide – the panel glides in as a card with a light sheen (best for floating off-canvas & modal)', 'elegant-menus' ),
							'horizon'  => __( 'Horizon – a line levels out and opens', 'elegant-menus' ),
							'curtain'  => __( 'Curtain – two-tone drop, exits downward', 'elegant-menus' ),
							'slide'    => __( 'Slide – glides in from the side', 'elegant-menus' ),
							'layers'   => __( 'Layers – three colour sheets slide in', 'elegant-menus' ),
							'split'    => __( 'Split – halves meet in the middle', 'elegant-menus' ),
							'diagonal' => __( 'Diagonal sweep', 'elegant-menus' ),
							'inset'    => __( 'Iris – rounded frame expands', 'elegant-menus' ),
							'blur'     => __( 'Frosted glass – fade with blur', 'elegant-menus' ),
							'flip'     => __( '3D flip down', 'elegant-menus' ),
						),
						'default' => 'circle',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'item_animation' => array(
						'type'    => 'select',
						'label'   => __( 'Menu items entrance', 'elegant-menus' ),
						'options' => array(
							'mask'    => __( 'Mask – text rises from a hidden line', 'elegant-menus' ),
							'climb'   => __( 'Climb – rises at an angle and levels out', 'elegant-menus' ),
							'fade-up' => __( 'Fade up', 'elegant-menus' ),
							'slide'   => __( 'Slide from the side', 'elegant-menus' ),
							'rotate'  => __( '3D rotate', 'elegant-menus' ),
							'blur'    => __( 'Blur to focus', 'elegant-menus' ),
							'scale'   => __( 'Scale up', 'elegant-menus' ),
						),
						'default' => 'mask',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'hover_effect'   => array(
						'type'    => 'select',
						'label'   => __( 'Hover effect', 'elegant-menus' ),
						'options' => array(
							'roll'      => __( 'Text roll', 'elegant-menus' ),
							'flight'    => __( 'Flight – a small plane draws the underline', 'elegant-menus' ),
							'dimension' => __( 'Dimension – a drafting dimension line with end ticks', 'elegant-menus' ),
							'contrail'  => __( 'Contrail – a line sweeps through', 'elegant-menus' ),
							'underline' => __( 'Drawn underline', 'elegant-menus' ),
							'strike'    => __( 'Strike-through line', 'elegant-menus' ),
							'shift'     => __( 'Shift with accent dash', 'elegant-menus' ),
							'dim'       => __( 'Dim the others', 'elegant-menus' ),
							'none'      => __( 'Colour only', 'elegant-menus' ),
						),
						'default' => 'roll',
					),
					'flight_icon'    => array(
						'type'    => 'svg',
						'label'   => __( 'Flight hover: your own plane icon (SVG)', 'elegant-menus' ),
						'desc'    => __( 'Paste SVG code or choose an .svg file. Empty = built-in plane. Used by the "Flight" hover effect.', 'elegant-menus' ),
						'default' => '',
					),
					'flight_icon_rotate' => array(
						'type'    => 'select',
						'label'   => __( 'Icon direction', 'elegant-menus' ),
						'desc'    => __( 'Turn your icon so its nose points right (the direction of flight).', 'elegant-menus' ),
						'options' => array(
							'0'   => __( 'As drawn', 'elegant-menus' ),
							'90'  => __( 'Rotate 90° (icon points up)', 'elegant-menus' ),
							'-90' => __( 'Rotate −90° (icon points down)', 'elegant-menus' ),
							'180' => __( 'Rotate 180° (icon points left)', 'elegant-menus' ),
							'45'  => __( 'Rotate 45° (icon points up-right)', 'elegant-menus' ),
							'-45' => __( 'Rotate −45° (icon points down-right)', 'elegant-menus' ),
						),
						'default' => '0',
					),
					'flight_icon_size' => array(
						'type'    => 'range',
						'label'   => __( 'Icon size', 'elegant-menus' ),
						'min'     => 50,
						'max'     => 250,
						'step'    => 5,
						'unit'    => '%',
						'default' => 100,
					),
					'flight_icon_color' => array(
						'type'    => 'select',
						'label'   => __( 'Icon colour', 'elegant-menus' ),
						'options' => array(
							'tint'     => __( 'Hover colour (one colour)', 'elegant-menus' ),
							'original' => __( 'Original SVG colours', 'elegant-menus' ),
						),
						'default' => 'tint',
					),
					'duration'       => array(
						'type'    => 'range',
						'label'   => __( 'Duration', 'elegant-menus' ),
						'min'     => 300,
						'max'     => 2400,
						'step'    => 50,
						'unit'    => 'ms',
						'default' => 1100,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'stagger'        => array(
						'type'    => 'range',
						'label'   => __( 'Item stagger', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 200,
						'step'    => 5,
						'unit'    => 'ms',
						'default' => 70,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'easing'         => array(
						'type'    => 'select',
						'label'   => __( 'Easing', 'elegant-menus' ),
						'options' => array(
							'silk'   => __( 'Silk – soft and fluid (recommended)', 'elegant-menus' ),
							'glide'  => __( 'Glide – gentle start, long settle', 'elegant-menus' ),
							'expo'   => __( 'Expo – crisp and luxurious', 'elegant-menus' ),
							'quart'  => __( 'Quart – balanced', 'elegant-menus' ),
							'circ'   => __( 'Circ – fast start', 'elegant-menus' ),
							'back'   => __( 'Back – playful overshoot', 'elegant-menus' ),
							'smooth' => __( 'Smooth – soft sine', 'elegant-menus' ),
						),
						'default' => 'silk',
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
					'indicator_position' => array(
						'type'    => 'select',
						'label'   => __( 'Indicator position', 'elegant-menus' ),
						'desc'    => __( 'At the far edge, all submenu icons line up in one column whatever the length of each item.', 'elegant-menus' ),
						'options' => array(
							'end'    => __( 'Far edge (aligned column)', 'elegant-menus' ),
							'inline' => __( 'Next to the text', 'elegant-menus' ),
						),
						'default' => 'end',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
				),
			),
			'content'    => array(
				'label'  => __( 'Content & media', 'elegant-menus' ),
				'fields' => array(
					'bg_image'         => array(
						'type'    => 'image',
						'label'   => __( 'Background image', 'elegant-menus' ),
						'desc'    => __( 'Optional photo behind the menu (e.g. a cockpit, a runway at dusk). It fades in with a slow zoom.', 'elegant-menus' ),
						'default' => '',
					),
					'bg_image_opacity' => array(
						'type'    => 'range',
						'label'   => __( 'Image strength', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 100,
						'unit'    => '%',
						'default' => 35,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'bg_image_blend'   => array(
						'type'    => 'select',
						'label'   => __( 'Image blending', 'elegant-menus' ),
						'options' => array(
							'luminosity' => __( 'Tinted by the background colour (elegant)', 'elegant-menus' ),
							'normal'     => __( 'Natural colours', 'elegant-menus' ),
							'multiply'   => __( 'Multiply (for light backgrounds)', 'elegant-menus' ),
							'screen'     => __( 'Screen (glowing)', 'elegant-menus' ),
						),
						'default' => 'luminosity',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'bg_image_position' => array(
						'type'    => 'select',
						'label'   => __( 'Image focus', 'elegant-menus' ),
						'options' => array(
							'center' => __( 'Centre', 'elegant-menus' ),
							'top'    => __( 'Top', 'elegant-menus' ),
							'bottom' => __( 'Bottom', 'elegant-menus' ),
							'left'   => __( 'Left', 'elegant-menus' ),
							'right'  => __( 'Right', 'elegant-menus' ),
						),
						'default' => 'center',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'cta_text'         => array(
						'type'    => 'text',
						'label'   => __( 'Call-to-action button text', 'elegant-menus' ),
						'desc'    => __( 'E.g. "Book a discovery flight". Empty = no button.', 'elegant-menus' ),
						'default' => '',
					),
					'cta_url'          => array(
						'type'    => 'url',
						'label'   => __( 'Call-to-action link', 'elegant-menus' ),
						'default' => '',
					),
					'cta_style'        => array(
						'type'    => 'select',
						'label'   => __( 'Call-to-action style', 'elegant-menus' ),
						'options' => array(
							'filled'  => __( 'Filled (accent colour)', 'elegant-menus' ),
							'outline' => __( 'Outline', 'elegant-menus' ),
							'link'    => __( 'Text link with arrow', 'elegant-menus' ),
						),
						'default' => 'filled',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'footer_text'      => array(
						'type'    => 'textarea',
						'label'   => __( 'Footer content in the menu', 'elegant-menus' ),
						'desc'    => __( 'Optional HTML shown under the menu (contact, socials, address). Shortcodes allowed.', 'elegant-menus' ),
						'default' => '',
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'bg_pattern'        => array(
						'type'    => 'select',
						'label'   => __( 'Background pattern', 'elegant-menus' ),
						'desc'    => __( 'A fine drafting pattern over the background of the panel and the dropdowns, fading towards the edges.', 'elegant-menus' ),
						'options' => array(
							'none'      => __( 'None', 'elegant-menus' ),
							'grid'      => __( 'Grid – drafting paper', 'elegant-menus' ),
							'blueprint' => __( 'Blueprint – fine grid with major lines', 'elegant-menus' ),
							'dots'      => __( 'Dot grid', 'elegant-menus' ),
							'hatch'     => __( 'Hatch – section cut', 'elegant-menus' ),
						),
						'default' => 'none',
					),
					'pattern_opacity'   => array(
						'type'    => 'range',
						'label'   => __( 'Pattern strength', 'elegant-menus' ),
						'min'     => 5,
						'max'     => 100,
						'unit'    => '%',
						'default' => 35,
						'show'    => array( 'bg_pattern' => array( 'grid', 'blueprint', 'dots', 'hatch' ) ),
					),
					'draft_frame'       => array(
						'type'    => 'checkbox',
						'label'   => __( 'Drafting frame', 'elegant-menus' ),
						'desc'    => __( 'Fine construction lines that run past the corners, with a dot where they cross. They draw themselves in when the panel or dropdown opens.', 'elegant-menus' ),
						'default' => 0,
					),
					'line_color'        => array(
						'type'    => 'color',
						'label'   => __( 'Drafting lines (frame, pattern)', 'elegant-menus' ),
						'desc'    => __( 'The corner dots of the frame use the Hover colour.', 'elegant-menus' ),
						'var'     => '--yem-line',
						'default' => '#8b8478',
					),
					'bg_opacity'        => array(
						'type'    => 'range',
						'label'   => __( 'Background opacity', 'elegant-menus' ),
						'desc'    => __( 'Below 100% the page shows through the off-canvas / modal panel.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 100,
						'unit'    => '%',
						'default' => 100,
					),
					'backdrop_blur'  => array(
						'type'    => 'range',
						'label'   => __( 'Background blur (glass)', 'elegant-menus' ),
						'desc'    => __( 'Frosted glass: blurs the page behind the menu panel (e.g. 9px). Use it with a background opacity below 100%.', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 40,
						'unit'    => 'px',
						'var'     => '--yem-blur',
						'default' => 0,
					),
					'blur_scope'     => array(
						'type'    => 'select',
						'label'   => __( 'Blur applies to', 'elegant-menus' ),
						'desc'    => __( 'Off-canvas and modal: blur only behind the panel, or also (softer) over the rest of the page.', 'elegant-menus' ),
						'options' => array(
							'page'  => __( 'Panel and the rest of the page', 'elegant-menus' ),
							'panel' => __( 'Only the menu panel', 'elegant-menus' ),
						),
						'default' => 'page',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'layer_color'       => array(
						'type'    => 'color',
						'label'   => __( 'Accent layer (animation sheets)', 'elegant-menus' ),
						'var'     => '--yem-layer',
						'default' => '#c8a97e',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'burger_color_open' => array(
						'type'    => 'color',
						'label'   => __( 'Close icon (menu open)', 'elegant-menus' ),
						'var'     => '--yem-burger-open',
						'default' => '#f4efe6',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'burger_bg'         => array(
						'type'    => 'color',
						'label'   => __( 'Burger button background (with a shape)', 'elegant-menus' ),
						'var'     => '--yem-burger-bg',
						'default' => '#ffffff',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'scrim_color'       => array(
						'type'    => 'color',
						'label'   => __( 'Page overlay (modal & off-canvas)', 'elegant-menus' ),
						'default' => '#000000',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'scrim_opacity'     => array(
						'type'    => 'range',
						'label'   => __( 'Page overlay opacity', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 100,
						'unit'    => '%',
						'default' => 45,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'font_size_mobile' => array(
						'type'    => 'range',
						'label'   => __( 'Item size – mobile', 'elegant-menus' ),
						'min'     => 14,
						'max'     => 80,
						'unit'    => 'px',
						'var'     => '--yem-fs-m',
						'default' => 34,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'sub_font_size'  => array(
						'type'    => 'range',
						'label'   => __( 'Submenu item size', 'elegant-menus' ),
						'min'     => 12,
						'max'     => 80,
						'unit'    => 'px',
						'var'     => '--yem-fs-sub',
						'default' => 30,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'font_weight'    => array(
						'type'    => 'select',
						'label'   => __( 'Weight – menu', 'elegant-menus' ),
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'sub_font_weight' => array(
						'type'    => 'select',
						'label'   => __( 'Weight – submenu', 'elegant-menus' ),
						'options' => array(
							''    => __( 'Same as menu', 'elegant-menus' ),
							'200' => '200',
							'300' => '300',
							'400' => '400',
							'500' => '500',
							'600' => '600',
							'700' => '700',
							'800' => '800',
						),
						'default' => '',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'letter_spacing' => array(
						'type'    => 'range',
						'label'   => __( 'Letter spacing', 'elegant-menus' ),
						'min'     => -8,
						'max'     => 30,
						'unit'    => '/100 em',
						'default' => -2,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'line_height'    => array(
						'type'    => 'range',
						'label'   => __( 'Line height', 'elegant-menus' ),
						'min'     => 80,
						'max'     => 180,
						'unit'    => '%',
						'default' => 110,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'item_spacing'   => array(
						'type'    => 'range',
						'label'   => __( 'Space between items – menu', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 60,
						'unit'    => 'px',
						'var'     => '--yem-gap-y',
						'default' => 4,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'sub_item_spacing' => array(
						'type'    => 'range',
						'label'   => __( 'Space between items – submenu', 'elegant-menus' ),
						'min'     => 0,
						'max'     => 60,
						'unit'    => 'px',
						'var'     => '--yem-gap-y-sub',
						'default' => 4,
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
						'show'    => array( 'menu_type' => array( 'burger' ) ),
					),
					'valign'         => array(
						'type'    => 'select',
						'label'   => __( 'Vertical alignment', 'elegant-menus' ),
						'options' => array(
							'top'    => __( 'Top', 'elegant-menus' ),
							'middle' => __( 'Middle', 'elegant-menus' ),
							'bottom' => __( 'Bottom', 'elegant-menus' ),
						),
						'default' => 'middle',
						'show'    => array( 'menu_type' => array( 'burger' ) ),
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
	 * Ready-made looks offered in the admin. Applying one resets every key
	 * listed in style_keys() to the style's value or to the default.
	 */
	public static function style_presets() {
		$c = function ( $bg, $bg2, $layer, $text, $hover, $sub, $muted, $burger, $open ) {
			return array(
				'bg_color' => $bg, 'bg_color_2' => $bg2, 'layer_color' => $layer, 'text_color' => $text,
				'hover_color' => $hover, 'active_color' => $hover, 'sub_text_color' => $sub, 'muted_color' => $muted,
				'burger_color' => $burger, 'burger_color_open' => $open,
			);
		};

		return array(
			/* ---------------------------------------------------- aviation */
			'captain'   => array(
				'group'  => 'aviation',
				'label'  => "Captain's Gold",
				'note'   => 'Navy & gold braid, horizon reveal, plane underline',
				'swatch' => array( '#0b1a33', '#c9a227', '#f5f1e6' ),
				'values' => $c( '#0b1a33', '#1b3561', '#c9a227', '#f5f1e6', '#d9b64a', '#cdd5e4', '#8190ad', '#0b1a33', '#f5f1e6' ) + array(
					'gradient' => 'radial', 'layout' => 'fullscreen', 'animation' => 'horizon', 'item_animation' => 'climb',
					'hover_effect' => 'flight', 'easing' => 'silk', 'duration' => 1300, 'stagger' => 80,
					'font_weight' => '300', 'text_transform' => 'uppercase', 'letter_spacing' => 6, 'font_size' => 50,
					'font_size_mobile' => 28, 'sub_font_size' => 24, 'numbering' => 1, 'burger_style' => 'asym', 'line_height' => 120,
				),
			),
			'flightdeck' => array(
				'group'  => 'aviation',
				'label'  => 'Flight Deck',
				'note'   => 'Cockpit amber on night blue, floating off-canvas',
				'swatch' => array( '#070b12', '#ffb000', '#e8edf5' ),
				'values' => $c( '#070b12', '#122238', '#ffb000', '#e8edf5', '#ffb000', '#b9c4d6', '#6c7a90', '#070b12', '#e8edf5' ) + array(
					'gradient' => 'linear', 'layout' => 'offcanvas-right', 'offcanvas_floating' => 1, 'panel_width' => 520,
					'animation' => 'slide', 'item_animation' => 'climb', 'hover_effect' => 'contrail', 'easing' => 'glide',
					'duration' => 1100, 'font_weight' => '500', 'text_transform' => 'uppercase', 'letter_spacing' => 8,
					'font_size' => 30, 'font_size_mobile' => 24, 'sub_font_size' => 18, 'numbering' => 1, 'line_height' => 130,
					'item_spacing' => 8, 'burger_shape' => 'circle', 'burger_bg' => '#ffb000', 'burger_style' => 'minimal',
				),
			),
			'clearskies' => array(
				'group'  => 'aviation',
				'label'  => 'Clear Skies',
				'note'   => 'Airy sky gradient, circle reveal from the burger',
				'swatch' => array( '#f4f8fd', '#2f7fd1', '#0c2340' ),
				'values' => $c( '#f4f8fd', '#bcdaf7', '#2f7fd1', '#0c2340', '#2f7fd1', '#1f3a5c', '#7a8ea8', '#0c2340', '#0c2340' ) + array(
					'gradient' => 'linear', 'layout' => 'fullscreen', 'animation' => 'circle', 'item_animation' => 'fade-up',
					'hover_effect' => 'flight', 'easing' => 'silk', 'duration' => 1200, 'font_weight' => '400',
					'letter_spacing' => -3, 'font_size' => 64, 'bg_image_blend' => 'multiply',
				),
			),
			'radar'     => array(
				'group'  => 'aviation',
				'label'  => 'Night Radar',
				'note'   => 'Radar green, monospace, iris reveal',
				'swatch' => array( '#04110c', '#3dffa2', '#d8ffe9' ),
				'values' => $c( '#04110c', '#0b3524', '#3dffa2', '#d8ffe9', '#3dffa2', '#a9dcc2', '#4f8c70', '#04110c', '#d8ffe9' ) + array(
					'gradient' => 'radial', 'layout' => 'offcanvas-left', 'panel_width' => 560, 'animation' => 'inset',
					'item_animation' => 'blur', 'hover_effect' => 'contrail', 'easing' => 'glide', 'font_weight' => '400',
					'font_family' => '"JetBrains Mono", "IBM Plex Mono", ui-monospace, monospace', 'text_transform' => 'uppercase',
					'letter_spacing' => 2, 'font_size' => 32, 'sub_font_size' => 20, 'numbering' => 1, 'line_height' => 130,
					'submenu_mode' => 'accordion', 'indicator' => 'plus',
				),
			),
			/* ------------------------------------- architecture & engineering */
			'drafting'  => array(
				'group'  => 'architecture',
				'label'  => 'Drafting Table',
				'note'   => 'Paper white, fine grid, drafting frame with bronze dots, dimension-line hover',
				'swatch' => array( '#f7f6f2', '#a39074', '#2a313b' ),
				'values' => $c( '#f7f6f2', '#ecebe6', '#a39074', '#2a313b', '#8c7556', '#4a525d', '#9a958c', '#2a313b', '#2a313b' ) + array(
					'line_color' => '#c9c5bc', 'item_spacing' => 14, 'bg_pattern' => 'blueprint', 'pattern_opacity' => 45, 'draft_frame' => 1,
					'gradient' => 'none', 'layout' => 'offcanvas-right', 'panel_width' => 540, 'animation' => 'draft',
					'item_animation' => 'mask', 'hover_effect' => 'dimension', 'nav_hover' => 'dimension', 'nav_dd_radius' => 0,
					'easing' => 'glide', 'duration' => 1100, 'font_weight' => '300', 'letter_spacing' => -1,
					'font_size' => 34, 'font_size_mobile' => 26, 'sub_font_size' => 19, 'numbering' => 1, 'indicator' => 'plus',
					'scrim_color' => '#2a313b', 'scrim_opacity' => 25, 'backdrop_blur' => 4,
				),
			),
			'graphite'  => array(
				'group'  => 'architecture',
				'label'  => 'Graphite Studio',
				'note'   => 'Graphite grey with bronze, grid and drafting frame',
				'swatch' => array( '#45484d', '#c9b48f', '#f3f2ef' ),
				'values' => $c( '#45484d', '#36393d', '#a39074', '#f3f2ef', '#c9b48f', '#d5d3ce', '#9b9a96', '#ffffff', '#f3f2ef' ) + array(
					'line_color' => '#8a8d92', 'item_spacing' => 14, 'bg_pattern' => 'grid', 'pattern_opacity' => 30, 'draft_frame' => 1,
					'gradient' => 'linear', 'layout' => 'offcanvas-right', 'panel_width' => 540, 'animation' => 'layers',
					'item_animation' => 'mask', 'hover_effect' => 'dimension', 'nav_hover' => 'dimension', 'nav_dd_radius' => 0,
					'easing' => 'glide', 'duration' => 1100, 'font_weight' => '400', 'letter_spacing' => -1,
					'font_size' => 34, 'font_size_mobile' => 26, 'sub_font_size' => 19, 'numbering' => 1, 'indicator' => 'plus',
				),
			),
			'atelier'   => array(
				'group'  => 'architecture',
				'label'  => 'Atelier',
				'note'   => 'Ivory and bronze, light spaced capitals, hairline frame, drafting reveal',
				'swatch' => array( '#f5f2ec', '#8a7356', '#1f1f1f' ),
				'values' => $c( '#f5f2ec', '#ece7de', '#d8d2c6', '#1f1f1f', '#8a7356', '#4b4944', '#a29b90', '#1f1f1f', '#1f1f1f' ) + array(
					'line_color' => '#d8d2c6', 'bg_pattern' => 'none', 'draft_frame' => 1, 'item_spacing' => 18,
					'gradient' => 'none', 'layout' => 'offcanvas-right', 'panel_width' => 480, 'animation' => 'draft',
					'item_animation' => 'fade-up', 'hover_effect' => 'dimension', 'nav_hover' => 'dimension', 'nav_dd_radius' => 0,
					'easing' => 'glide', 'duration' => 1200, 'stagger' => 90, 'font_weight' => '300', 'text_transform' => 'uppercase',
					'letter_spacing' => 18, 'font_size' => 22, 'font_size_mobile' => 18, 'sub_font_size' => 14, 'line_height' => 160,
					'numbering' => 1, 'indicator' => 'plus', 'scrim_color' => '#1f1f1f', 'scrim_opacity' => 18, 'backdrop_blur' => 3,
				),
			),
			'vellum'    => array(
				'group'  => 'architecture',
				'label'  => 'Vellum',
				'note'   => 'Tracing paper: translucent white over the page, faint grid, slate hairlines',
				'swatch' => array( '#fbfaf7', '#6f7b86', '#2b2b2b' ),
				'values' => $c( '#fbfaf7', '#eef0f1', '#cfd3d6', '#2b2b2b', '#6f7b86', '#4c5257', '#9aa1a7', '#2b2b2b', '#2b2b2b' ) + array(
					'line_color' => '#cfd3d6', 'bg_pattern' => 'grid', 'pattern_opacity' => 30, 'draft_frame' => 1, 'item_spacing' => 14,
					'bg_opacity' => 80, 'backdrop_blur' => 14, 'gradient' => 'none', 'layout' => 'offcanvas-right', 'panel_width' => 520,
					'animation' => 'draft', 'item_animation' => 'blur', 'hover_effect' => 'dimension', 'nav_hover' => 'dimension',
					'nav_dd_radius' => 0, 'easing' => 'glide', 'duration' => 1100, 'font_weight' => '300', 'letter_spacing' => -1,
					'font_size' => 32, 'font_size_mobile' => 26, 'sub_font_size' => 18, 'numbering' => 1, 'indicator' => 'plus',
					'scrim_opacity' => 0,
				),
			),
			'plannoir'  => array(
				'group'  => 'architecture',
				'label'  => 'Plan Noir',
				'note'   => 'Charcoal plan, fine blueprint grid, bronze dots, spaced capitals, fullscreen',
				'swatch' => array( '#141414', '#b59a6d', '#ecebe7' ),
				'values' => $c( '#141414', '#1c1c1c', '#3c3b39', '#ecebe7', '#b59a6d', '#bdbab3', '#77746e', '#141414', '#ecebe7' ) + array(
					'line_color' => '#3c3b39', 'bg_pattern' => 'blueprint', 'pattern_opacity' => 40, 'draft_frame' => 1, 'item_spacing' => 16,
					'gradient' => 'none', 'layout' => 'fullscreen', 'animation' => 'draft', 'item_animation' => 'mask',
					'hover_effect' => 'dimension', 'nav_hover' => 'dimension', 'nav_dd_radius' => 0, 'easing' => 'glide',
					'duration' => 1300, 'stagger' => 90, 'font_weight' => '300', 'text_transform' => 'uppercase', 'letter_spacing' => 14,
					'font_size' => 28, 'font_size_mobile' => 20, 'sub_font_size' => 15, 'line_height' => 160, 'numbering' => 1,
					'indicator' => 'plus',
				),
			),
			'section'   => array(
				'group'  => 'architecture',
				'label'  => 'Section Line',
				'note'   => 'Gallery white, faint section hatch, black hairlines, side panel from the left',
				'swatch' => array( '#ffffff', '#9a8462', '#111111' ),
				'values' => $c( '#ffffff', '#f3f3f1', '#dcdcd8', '#111111', '#9a8462', '#3d3d3d', '#9b9b97', '#111111', '#111111' ) + array(
					'line_color' => '#dcdcd8', 'bg_pattern' => 'hatch', 'pattern_opacity' => 25, 'draft_frame' => 0, 'item_spacing' => 12,
					'gradient' => 'none', 'layout' => 'offcanvas-left', 'panel_width' => 500, 'animation' => 'draft',
					'item_animation' => 'mask', 'hover_effect' => 'dimension', 'nav_hover' => 'dimension', 'nav_dd_radius' => 0,
					'easing' => 'glide', 'duration' => 1100, 'font_weight' => '400', 'letter_spacing' => -2,
					'font_size' => 40, 'font_size_mobile' => 30, 'sub_font_size' => 20, 'indicator' => 'plus',
					'scrim_color' => '#111111', 'scrim_opacity' => 15,
				),
			),
			'blueprint' => array(
				'group'  => 'architecture',
				'label'  => 'Blueprint',
				'note'   => 'Blueprint blue, technical monospace, horizon reveal',
				'swatch' => array( '#0e2f55', '#9fd0ff', '#eef5fd' ),
				'values' => $c( '#0e2f55', '#164071', '#7fb2e5', '#eef5fd', '#9fd0ff', '#c4d8ee', '#7d9cc0', '#0e2f55', '#eef5fd' ) + array(
					'line_color' => '#9cc3e6', 'item_spacing' => 14, 'bg_pattern' => 'blueprint', 'pattern_opacity' => 28, 'draft_frame' => 1,
					'gradient' => 'radial', 'layout' => 'fullscreen', 'animation' => 'horizon', 'item_animation' => 'fade-up',
					'hover_effect' => 'dimension', 'nav_hover' => 'dimension', 'nav_dd_radius' => 0, 'easing' => 'silk', 'duration' => 1200,
					'font_family' => '"IBM Plex Mono", "JetBrains Mono", ui-monospace, monospace', 'font_weight' => '400',
					'text_transform' => 'uppercase', 'letter_spacing' => 4, 'font_size' => 34, 'font_size_mobile' => 24,
					'sub_font_size' => 18, 'numbering' => 1, 'line_height' => 130,
				),
			),
			'concrete'  => array(
				'group'  => 'architecture',
				'label'  => 'Raw Concrete',
				'note'   => 'Concrete grey, section hatch, safety-orange accent',
				'swatch' => array( '#d6d5d1', '#e2572b', '#1c1e21' ),
				'values' => $c( '#d6d5d1', '#bdbbb5', '#e2572b', '#1c1e21', '#d14a1f', '#34373b', '#77746e', '#1c1e21', '#1c1e21' ) + array(
					'line_color' => '#8f8c86', 'item_spacing' => 14, 'bg_pattern' => 'hatch', 'pattern_opacity' => 22, 'draft_frame' => 0,
					'gradient' => 'none', 'animation' => 'split', 'item_animation' => 'slide', 'hover_effect' => 'dimension',
					'nav_hover' => 'dimension', 'nav_dd_radius' => 0, 'easing' => 'expo', 'font_weight' => '500',
					'text_transform' => 'uppercase', 'letter_spacing' => 2, 'font_size' => 40, 'numbering' => 1,
				),
			),
			/* ----------------------------------------------------- general */
			'noir'      => array(
				'label'  => 'Noir & Gold',
				'swatch' => array( '#0e0e10', '#c8a97e', '#f4efe6' ),
				'values' => $c( '#0e0e10', '#2a241d', '#c8a97e', '#f4efe6', '#c8a97e', '#d9d2c5', '#8b8478', '#141414', '#f4efe6' ) + array(
					'gradient' => 'radial', 'animation' => 'circle', 'item_animation' => 'mask', 'hover_effect' => 'roll',
				),
			),
			'ivory'     => array(
				'label'  => 'Ivory Editorial',
				'swatch' => array( '#f3efe7', '#1a1a1a', '#9a6b3f' ),
				'values' => $c( '#f3efe7', '#e2d8c6', '#1a1a1a', '#161616', '#9a6b3f', '#3b3732', '#8a8176', '#161616', '#161616' ) + array(
					'gradient' => 'linear', 'animation' => 'curtain', 'item_animation' => 'mask', 'hover_effect' => 'underline',
					'font_weight' => '400', 'letter_spacing' => -3, 'numbering' => 1, 'easing' => 'glide',
				),
			),
			'midnight'  => array(
				'label'  => 'Midnight Glass',
				'swatch' => array( '#0b1020', '#6c7cff', '#eef1ff' ),
				'values' => $c( '#0b1020', '#26357a', '#6c7cff', '#eef1ff', '#9aa6ff', '#c7cdf2', '#7d86b3', '#0b1020', '#eef1ff' ) + array(
					'gradient' => 'radial', 'bg_opacity' => 74, 'backdrop_blur' => 18, 'animation' => 'blur',
					'item_animation' => 'blur', 'hover_effect' => 'shift', 'easing' => 'smooth', 'font_weight' => '500', 'letter_spacing' => -1,
				),
			),
			'blush'     => array(
				'label'  => 'Blush Off-canvas',
				'swatch' => array( '#fbefe9', '#d9826b', '#3a2622' ),
				'values' => $c( '#fbefe9', '#f2cfc2', '#d9826b', '#3a2622', '#c4654c', '#5c423c', '#a7877d', '#3a2622', '#3a2622' ) + array(
					'gradient' => 'linear', 'layout' => 'offcanvas-right', 'animation' => 'layers', 'item_animation' => 'fade-up',
					'hover_effect' => 'dim', 'font_weight' => '400', 'letter_spacing' => -1, 'submenu_mode' => 'accordion',
					'indicator' => 'plus', 'font_size' => 40, 'sub_font_size' => 22, 'backdrop_blur' => 4,
				),
			),
			'electric'  => array(
				'label'  => 'Electric Layers',
				'swatch' => array( '#111111', '#ff4d2e', '#ffffff' ),
				'values' => $c( '#111111', '#f3ede2', '#ff4d2e', '#ffffff', '#ff4d2e', '#e6e6e6', '#8c8c8c', '#111111', '#ffffff' ) + array(
					'gradient' => 'none', 'animation' => 'layers', 'item_animation' => 'rotate', 'hover_effect' => 'strike',
					'easing' => 'expo', 'font_weight' => '700', 'text_transform' => 'uppercase', 'letter_spacing' => -3,
				),
			),
			'emerald'   => array(
				'label'  => 'Emerald Split',
				'swatch' => array( '#0f2a22', '#d4af37', '#f1f5ef' ),
				'values' => $c( '#0f2a22', '#1d4a3b', '#d4af37', '#f1f5ef', '#d4af37', '#cfdcd3', '#7f9a8e', '#0f2a22', '#f1f5ef' ) + array(
					'gradient' => 'none', 'animation' => 'split', 'item_animation' => 'slide', 'hover_effect' => 'roll', 'easing' => 'circ',
				),
			),
			'mono'      => array(
				'label'  => 'Monochrome Modal',
				'swatch' => array( '#ffffff', '#111111', '#777777' ),
				'values' => $c( '#ffffff', '#f1f1f1', '#111111', '#111111', '#777777', '#333333', '#9a9a9a', '#111111', '#111111' ) + array(
					'gradient' => 'none', 'layout' => 'modal', 'panel_width' => 640, 'animation' => 'flip', 'item_animation' => 'slide',
					'hover_effect' => 'shift', 'font_weight' => '600', 'letter_spacing' => -4, 'font_size' => 44, 'align' => 'center',
					'scrim_opacity' => 35, 'backdrop_blur' => 6,
				),
			),
			'aurora'    => array(
				'label'  => 'Aurora',
				'swatch' => array( '#0d0b1e', '#7ef0d4', '#b78cff' ),
				'values' => $c( '#0d0b1e', '#4a2290', '#7ef0d4', '#f3f0ff', '#7ef0d4', '#d6ccf5', '#8a80b3', '#0d0b1e', '#f3f0ff' ) + array(
					'gradient' => 'radial', 'bg_opacity' => 82, 'backdrop_blur' => 22, 'layout' => 'offcanvas-right', 'offcanvas_floating' => 1,
					'animation' => 'circle', 'item_animation' => 'blur', 'hover_effect' => 'contrail', 'font_weight' => '300', 'font_size' => 42,
				),
			),
			'terracotta' => array(
				'label'  => 'Terracotta',
				'swatch' => array( '#f2e6da', '#b5532f', '#2b1a12' ),
				'values' => $c( '#f2e6da', '#e3c3a6', '#b5532f', '#2b1a12', '#b5532f', '#4a3328', '#9b8172', '#2b1a12', '#2b1a12' ) + array(
					'gradient' => 'linear', 'animation' => 'diagonal', 'item_animation' => 'mask', 'hover_effect' => 'underline',
					'font_family' => '"Cormorant Garamond", "Playfair Display", Georgia, serif', 'font_weight' => '500', 'font_size' => 72,
					'letter_spacing' => -2, 'line_height' => 100,
				),
			),
			'sorbet'    => array(
				'label'  => 'Sorbet',
				'swatch' => array( '#ffd9c7', '#ff6f61', '#3d1f3a' ),
				'values' => $c( '#ffe7dc', '#ffc2d1', '#ff6f61', '#3d1f3a', '#ff6f61', '#5b3557', '#a67d93', '#3d1f3a', '#3d1f3a' ) + array(
					'gradient' => 'linear', 'animation' => 'horizon', 'item_animation' => 'scale', 'hover_effect' => 'roll', 'easing' => 'back',
					'font_weight' => '700', 'letter_spacing' => -4, 'align' => 'center', 'burger_style' => 'elastic',
				),
			),
		);
	}

	/**
	 * Keys a quick style controls (everything visual, never content).
	 */
	public static function style_keys() {
		$keys = array();
		foreach ( self::fields() as $group_key => $group ) {
			if ( in_array( $group_key, array( 'colors', 'typography', 'animation' ), true ) ) {
				$keys = array_merge( $keys, array_keys( $group['fields'] ) );
			}
		}
		return array_values( array_unique( array_merge( $keys, array( 'layout', 'offcanvas_floating', 'panel_width', 'panel_width_unit', 'panel_width_pct', 'valign', 'numbering', 'submenu_mode', 'indicator', 'burger_style', 'burger_shape', 'bg_image_blend', 'nav_hover', 'nav_dd_radius' ) ) ) );
	}

	/**
	 * Settings of a saved preset (post of type yem_menu), merged with defaults.
	 */
	public static function get_preset_settings( $post_id ) {
		$saved = $post_id ? get_post_meta( $post_id, self::META_KEY, true ) : array();
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), self::migrate( $saved ) );
	}

	/**
	 * Upgrade settings saved by 1.0: drawers were animations, now they are
	 * an off-canvas layout using the "slide" animation.
	 */
	public static function migrate( array $raw ) {
		if ( isset( $raw['animation'] ) && in_array( $raw['animation'], array( 'drawer-right', 'drawer-left' ), true ) ) {
			if ( empty( $raw['layout'] ) ) {
				$raw['layout'] = 'drawer-left' === $raw['animation'] ? 'offcanvas-left' : 'offcanvas-right';
			}
			$raw['animation'] = 'slide';
		}
		if ( isset( $raw['drawer_width'] ) && ! isset( $raw['panel_width'] ) ) {
			$raw['panel_width'] = $raw['drawer_width'];
		}
		unset( $raw['drawer_width'] );
		// Before 1.11 the px breakpoint was the only visibility option.
		if ( ! isset( $raw['visibility'] ) && ! empty( $raw['breakpoint'] ) && (int) $raw['breakpoint'] > 0 ) {
			$raw['visibility'] = 'custom';
		}
		return $raw;
	}

	/**
	 * Validate raw input against the schema. Unknown keys are dropped.
	 */
	public static function sanitize( $raw ) {
		$raw   = is_array( $raw ) ? $raw : array();
		$clean = array();

		$raw   = self::migrate( $raw );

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

				case 'svg':
					$value = self::sanitize_svg( $value );
					break;

				case 'image':
				case 'url':
					$value = esc_url_raw( trim( (string) $value ) );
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
			'yem-indpos--' . $s['indicator_position'],
			'yem-blurscope--' . $s['blur_scope'],
			$s['below_navbar'] ? 'yem-below' : 'yem-over',
			$s['padding_x'] > 0 ? 'yem-padx' : 'yem-padx-auto',
			'yem-align--' . $s['align'],
			'yem-valign--' . $s['valign'],
			'yem-pos--' . $s['trigger_position'],
			'yem-labelpos--' . $s['label_position'],
			$s['navbar_style'] ? 'yem-navstyle' : 'yem-ownstyle',
			$s['bg_opacity'] < 100 ? 'yem-glass' : 'yem-solid',
			'yem-layout--' . $s['layout'],
			$s['offcanvas_floating'] && 0 === strpos( $s['layout'], 'offcanvas' ) ? 'yem-floating' : 'yem-flush',
			'' !== $s['bg_image'] ? 'yem-has-image' : 'yem-no-image',
			'' !== $s['flight_icon'] && 'original' === $s['flight_icon_color'] ? 'yem-plane--original' : 'yem-plane--tint',
			'yem-pat--' . $s['bg_pattern'],
			$s['draft_frame'] ? 'yem-draft' : '',
		);
	}

	/**
	 * CSS custom properties for one instance.
	 */
	public static function css_vars( array $s ) {
		$easings = array(
			'silk'   => array( 'cubic-bezier(.65,0,.35,1)', 'cubic-bezier(.22,1,.36,1)' ),
			'glide'  => array( 'cubic-bezier(.45,.05,.15,1)', 'cubic-bezier(.16,1,.3,1)' ),
			'expo'   => array( 'cubic-bezier(.8,0,.15,1)', 'cubic-bezier(.16,1,.3,1)' ),
			'quart'  => array( 'cubic-bezier(.76,0,.24,1)', 'cubic-bezier(.25,1,.5,1)' ),
			'circ'   => array( 'cubic-bezier(.85,0,.15,1)', 'cubic-bezier(0,.55,.45,1)' ),
			'back'   => array( 'cubic-bezier(.68,-.6,.32,1.6)', 'cubic-bezier(.34,1.56,.64,1)' ),
			'smooth' => array( 'cubic-bezier(.45,0,.55,1)', 'cubic-bezier(.33,1,.68,1)' ),
		);
		$ease    = isset( $easings[ $s['easing'] ] ) ? $easings[ $s['easing'] ] : $easings['silk'];

		$alpha = $s['bg_opacity'] / 100;
		$bg    = self::hex_to_rgba( $s['bg_color'], $alpha );
		$bg2   = self::hex_to_rgba( $s['bg_color_2'], $alpha );

		switch ( $s['gradient'] ) {
			case 'linear':
				$image = "linear-gradient(135deg, rgba(0,0,0,0) 0%, {$bg2} 100%)";
				break;
			case 'radial':
				$image = "radial-gradient(120% 90% at 85% 10%, {$bg2} 0%, rgba(0,0,0,0) 65%)";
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
			'--yem-bg-solid' => $s['bg_color'],
			'--yem-bg-image' => $image,
			'--yem-scrim'    => self::hex_to_rgba( $s['scrim_color'], $s['scrim_opacity'] / 100 ),
			'--yem-font'     => '' !== $s['font_family'] ? $s['font_family'] : 'inherit',
			'--yem-ls'       => ( $s['letter_spacing'] / 100 ) . 'em',
			'--yem-lh'       => (string) ( $s['line_height'] / 100 ),
			'--yem-img-o'    => (string) ( $s['bg_image_opacity'] / 100 ),
			'--yem-img-pos'  => $s['bg_image_position'],
			'--yem-img-blend' => $s['bg_image_blend'],
			'--yem-plane-rot' => (int) $s['flight_icon_rotate'] . 'deg',
			'--yem-plane-scale' => (string) ( $s['flight_icon_size'] / 100 ),
			'--yem-pat-o'    => (string) ( $s['pattern_opacity'] / 100 ),
		);
		if ( '' !== $s['flight_icon'] ) {
			$vars['--yem-plane']       = 'url("data:image/svg+xml;base64,' . base64_encode( $s['flight_icon'] ) . '")'; // phpcs:ignore
			$vars['--yem-plane-ratio'] = (string) self::svg_ratio( $s['flight_icon'] );
		}

		$vars['--yem-panel-w'] = '%' === $s['panel_width_unit'] ? (int) $s['panel_width_pct'] . '%' : (int) $s['panel_width'] . 'px';

		$vars['--yem-pad-x'] = (int) $s['padding_x'] . 'px';
		$vars['--yem-fw-sub'] = '' !== $s['sub_font_weight'] ? $s['sub_font_weight'] : $s['font_weight'];

		// Navbar column headings: only what is set, the stylesheet has the automatic values.
		if ( (int) $s['nav_colhead_size'] > 0 ) {
			$vars['--yem-nb-chs'] = (int) $s['nav_colhead_size'] . 'px';
		}
		if ( '' !== $s['nav_line_color'] ) {
			$vars['--yem-nb-lc'] = $s['nav_line_color'];
		}
		if ( '' !== $s['nav_colhead_color'] ) {
			$vars['--yem-nb-chc'] = $s['nav_colhead_color'];
		}
		if ( '' !== $s['nav_colhead_weight'] ) {
			$vars['--yem-nb-chw'] = $s['nav_colhead_weight'];
		}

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

	/**
	 * Keeps only drawing elements of an SVG: no scripts, event handlers,
	 * external links, embedded HTML or entities. Returns '' when invalid.
	 */
	public static function sanitize_svg( $svg ) {
		$svg = trim( (string) $svg );
		if ( '' === $svg || strlen( $svg ) > 100000 || ! class_exists( 'DOMDocument' ) ) {
			return '';
		}
		$svg = preg_replace( '/<\?xml.*?\?>|<!DOCTYPE[^>]*>|<!--.*?-->/is', '', $svg );
		if ( false !== stripos( $svg, '<!ENTITY' ) ) {
			return '';
		}

		$prev = libxml_use_internal_errors( true );
		$dom  = new DOMDocument();
		$ok   = $dom->loadXML( $svg, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		if ( ! $ok || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->localName ) ) {
			return '';
		}

		$allowed = array( 'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'use', 'symbol', 'title', 'desc', 'style' );

		foreach ( iterator_to_array( $dom->getElementsByTagName( '*' ) ) as $el ) {
			// <style> (Illustrator exports colours this way): plain rules only.
			if ( 'style' === strtolower( $el->localName ) ) {
				$css = $el->textContent;
				if ( preg_match( '/@import|expression\s*\(|javascript:|url\s*\(\s*[\'"]?\s*[^#\s\'"]|<|\x5c/i', $css ) ) {
					$el->parentNode->removeChild( $el );
				} else {
					while ( $el->firstChild ) {
						$el->removeChild( $el->firstChild );
					}
					$el->appendChild( $dom->createTextNode( trim( preg_replace( '/\s+/', ' ', $css ) ) ) );
				}
			}
			if ( ! in_array( strtolower( $el->localName ), $allowed, true ) ) {
				if ( $el->parentNode ) {
					$el->parentNode->removeChild( $el );
				}
				continue;
			}
			foreach ( iterator_to_array( $el->attributes ) as $attr ) {
				$name  = strtolower( $attr->nodeName );
				$value = trim( $attr->nodeValue );
				if ( 0 === strpos( $name, 'on' )
					|| ( false !== strpos( $name, 'href' ) && 0 !== strpos( $value, '#' ) )
					|| preg_match( '/javascript:|expression\s*\(|url\s*\(\s*[\'"]?\s*[^#\s\'"]/i', $value ) ) {
					$el->removeAttributeNode( $attr );
				}
			}
		}

		$root = $dom->documentElement;
		if ( ! $root->hasAttribute( 'viewBox' ) && $root->hasAttribute( 'width' ) && $root->hasAttribute( 'height' ) ) {
			$root->setAttribute( 'viewBox', '0 0 ' . (float) $root->getAttribute( 'width' ) . ' ' . (float) $root->getAttribute( 'height' ) );
		}
		if ( ! $root->hasAttribute( 'xmlns' ) && '' === (string) $root->namespaceURI ) {
			$root->setAttribute( 'xmlns', 'http://www.w3.org/2000/svg' );
		}

		return trim( $dom->saveXML( $root ) );
	}

	/**
	 * Width / height of an SVG from its viewBox (or width/height), 0.25–6.
	 */
	public static function svg_ratio( $svg ) {
		$w = 0;
		$h = 0;
		if ( preg_match( '/viewBox\s*=\s*["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $svg, $m ) ) {
			$w = (float) $m[1];
			$h = (float) $m[2];
		} elseif ( preg_match( '/\swidth\s*=\s*["\']([\d.]+)/i', $svg, $mw ) && preg_match( '/\sheight\s*=\s*["\']([\d.]+)/i', $svg, $mh ) ) {
			$w = (float) $mw[1];
			$h = (float) $mh[1];
		}
		if ( $w <= 0 || $h <= 0 ) {
			return 1;
		}
		return round( max( .25, min( 6, $w / $h ) ), 3 );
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
