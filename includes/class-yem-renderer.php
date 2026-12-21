<?php
/**
 * Builds the menu markup from a WordPress nav menu and a settings array.
 */

defined( 'ABSPATH' ) || exit;

class YEM_Renderer {

	private static $count = 0;

	/**
	 * Render a saved preset. $overrides may replace single settings (e.g. menu).
	 */
	public static function render_preset( $preset_id, array $overrides = array(), array $args = array() ) {
		$preset_id = (int) $preset_id;
		$settings  = YEM_Settings::get_preset_settings( $preset_id );
		foreach ( $overrides as $key => $value ) {
			if ( null !== $value && '' !== $value && array_key_exists( $key, $settings ) ) {
				$settings[ $key ] = $value;
			}
		}
		$args['preset'] = $preset_id;
		return self::render( YEM_Settings::sanitize( $settings ), $args );
	}

	/**
	 * @param array $s    Sanitised settings.
	 * @param array $args preview (bool), items (array|null), preset (int), class (string), label (string).
	 */
	public static function render( array $s, array $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'preview' => false,
				'items'   => null,
				'preset'  => 0,
				'class'   => '',
				'label'   => '',
			)
		);

		$items = is_array( $args['items'] ) ? $args['items'] : self::get_menu_items( $s['menu'] );
		if ( ! $items && $args['preview'] ) {
			$items = self::sample_items();
		}
		if ( ! $items ) {
			return current_user_can( 'edit_theme_options' ) ? '<!-- Elegant Menus: no menu items found. Choose a menu in the preset settings. -->' : '';
		}

		wp_enqueue_style( 'elegant-menus' );
		wp_enqueue_script( 'elegant-menus' );

		self::$count++;
		$uid  = 'yem-' . ( $args['preset'] ? (int) $args['preset'] . '-' : '' ) . self::$count;
		$tree = self::build_tree( $items );

		if ( 'navbar' === $s['menu_type'] ) {
			return self::render_navbar( $s, $args, $tree, $uid );
		}

		$classes = YEM_Settings::modifier_classes( $s );
		$style   = '';
		foreach ( YEM_Settings::css_vars( $s ) as $var => $value ) {
			$style .= $var . ':' . $value . ';';
		}
		$style   = esc_attr( $style );
		$mods    = esc_attr( implode( ' ', $classes ) );
		// Accessible names are real (visually hidden) text, so page translators such as Weglot translate them.
		$label   = $args['label'] ? $args['label'] : __( 'Menu', 'elegant-menus' );
		$options = array( 'duration' => (int) $s['duration'] );
		if ( $s['below_navbar'] ) {
			$options['below'] = true;
		}
		if ( 'navbar' === $s['trigger_position'] && ! $args['preview'] ) {
			$options['navbar'] = array(
				'side'     => $s['navbar_side'],
				'selector' => $s['navbar_selector'],
			);
		}
		// In YOOtheme the toggle takes UIkit's navbar-toggle styling (colours, hover, height, light/dark header).
		$toggle_class = 'yem-toggle' . ( $s['navbar_style'] && ! $args['preview'] ? ' uk-navbar-toggle' : '' );

		$wrapper_classes = 'yem ' . $mods . ( $args['preview'] ? ' yem--preview' : ' ' . esc_attr( self::visibility_class( $s ) ) ) . ( $args['class'] ? ' ' . esc_attr( $args['class'] ) : '' );

		ob_start();

		if ( $s['hide_theme_toggle'] && ! $args['preview'] ) {
			echo '<style>.tm-header .uk-navbar-toggle:not(.yem-toggle):has([uk-navbar-toggle-icon]),.tm-header-mobile .uk-navbar-toggle:not(.yem-toggle):has([uk-navbar-toggle-icon]),.tm-header [uk-navbar-toggle-icon].uk-navbar-toggle:not(.yem-toggle),.tm-header-mobile [uk-navbar-toggle-icon].uk-navbar-toggle:not(.yem-toggle){display:none!important}</style>';
		}
		echo self::visibility_style( $s, $args, $uid ); // phpcs:ignore
		?>
<div id="<?php echo esc_attr( $uid ); ?>" class="<?php echo $wrapper_classes; // phpcs:ignore WordPress.Security.EscapeOutput ?>" style="<?php echo $style; // phpcs:ignore ?>" data-yem="<?php echo esc_attr( wp_json_encode( $options ) ); ?>">
	<button type="button" class="<?php echo esc_attr( $toggle_class ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid ); ?>-panel">
		<span class="yem-sr"><?php esc_html_e( 'Open menu', 'elegant-menus' ); ?></span>
		<?php echo self::burger(); // phpcs:ignore ?>
		<?php if ( $s['below_navbar'] && '' !== $s['label_text'] && '' !== $s['label_close'] ) : ?>
			<span class="yem-label yem-label--swap" aria-hidden="true"><span class="yem-label__open"><?php echo esc_html( $s['label_text'] ); ?></span><span class="yem-label__close"><?php echo esc_html( $s['label_close'] ); ?></span></span>
		<?php elseif ( '' !== $s['label_text'] ) : ?>
			<span class="yem-label"><?php echo esc_html( $s['label_text'] ); ?></span>
		<?php endif; ?>
	</button>
	<div id="<?php echo esc_attr( $uid ); ?>-panel" class="yem-panel <?php echo $mods; // phpcs:ignore ?>" style="<?php echo $style; // phpcs:ignore ?>" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $uid ); ?>-title" aria-hidden="true" inert>
		<span class="yem-sr" id="<?php echo esc_attr( $uid ); ?>-title"><?php echo esc_html( $label ); ?></span>
		<div class="yem-scrim" data-yem-close></div>
		<div class="yem-bg" aria-hidden="true">
			<span class="yem-layer yem-layer--1"></span>
			<span class="yem-layer yem-layer--2"></span>
			<span class="yem-layer yem-layer--3"></span>
			<span class="yem-tint"></span>
			<?php if ( '' !== $s['bg_image'] ) : ?>
				<span class="yem-media" style="background-image:url('<?php echo esc_url( $s['bg_image'] ); ?>')"></span>
			<?php endif; ?>
		</div>
		<button type="button" class="yem-close">
			<span class="yem-sr"><?php esc_html_e( 'Close menu', 'elegant-menus' ); ?></span>
			<?php echo self::burger(); // phpcs:ignore ?>
			<?php if ( '' !== $s['label_text'] || '' !== $s['label_close'] ) : ?>
				<span class="yem-label"><?php echo esc_html( '' !== $s['label_close'] ? $s['label_close'] : $s['label_text'] ); ?></span>
			<?php endif; ?>
		</button>
		<div class="yem-content">
			<nav class="yem-nav" aria-labelledby="<?php echo esc_attr( $uid ); ?>-title">
				<div class="yem-viewport">
					<?php echo self::render_list( $tree, 0, 0, $s, $uid, '' ); // phpcs:ignore ?>
				</div>
			</nav>
			<?php if ( '' !== $s['cta_text'] ) : ?>
				<div class="yem-cta-wrap">
					<a class="yem-cta yem-cta--<?php echo esc_attr( $s['cta_style'] ); ?>" href="<?php echo esc_url( '' !== $s['cta_url'] ? $s['cta_url'] : '#' ); ?>">
						<span><?php echo esc_html( $s['cta_text'] ); ?></span>
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 12h15M13 6l6 6-6 6"/></svg>
					</a>
				</div>
			<?php endif; ?>
			<?php if ( '' !== trim( $s['footer_text'] ) ) : ?>
				<div class="yem-footer"><?php echo do_shortcode( wp_kses_post( $s['footer_text'] ) ); // phpcs:ignore -- saved HTML is kses-filtered, shortcode output is trusted like in post content. ?></div>
			<?php endif; ?>
		</div>
	</div>
</div>
		<?php
		return trim( ob_get_clean() );
	}

	/**
	 * Visibility class (YOOtheme breakpoints: s 640, m 960, l 1200, xl 1600).
	 */
	private static function visibility_class( array $s ) {
		return ( '' !== $s['visibility'] && 'custom' !== $s['visibility'] ) ? 'yem-vis--' . $s['visibility'] : '';
	}

	private static function visibility_style( array $s, array $args, $uid ) {
		if ( $args['preview'] || 'custom' !== $s['visibility'] || $s['breakpoint'] <= 0 ) {
			return '';
		}
		return sprintf( '<style>@media (min-width:%dpx){#%s{display:none!important}}</style>', (int) $s['breakpoint'], esc_attr( $uid ) );
	}

	/* ------------------------------------------------------------ navbar */

	/**
	 * Horizontal menu with dropdowns: cascade, drill-down, flight plan columns or mega.
	 */
	private static function render_navbar( array $s, array $args, array $tree, $uid ) {
		$classes = array(
			'yem-nb',
			'yem-nbdd--' . $s['nav_dropdown'],
			'yem-nban--' . $s['nav_animation'],
			'yem-nbhover--' . $s['nav_hover'],
			'yem-hover--' . $s['hover_effect'],
			'yem-nbtrig--' . $s['nav_trigger'],
			// the admin preview has no YOOtheme navbar to take the style from
			$s['nav_theme_style'] && ! $args['preview'] ? 'yem-nb--theme' : 'yem-nb--own',
			$s['nav_active_line'] ? 'yem-nb--activeline' : '',
			'inside' === $s['nav_plane_fit'] ? 'yem-nb--planein' : '',
			$s['nav_item_pad'] > 0 ? 'yem-nb--ipad' : '',
			$s['nav_shadow'] ? 'yem-nb--shadow' : '',
			$s['bg_opacity'] < 100 ? 'yem-glass' : 'yem-solid',
			'' !== $s['flight_icon'] && 'original' === $s['flight_icon_color'] ? 'yem-plane--original' : 'yem-plane--tint',
			'yem-pat--' . $s['bg_pattern'],
			$s['draft_frame'] ? 'yem-draft' : '',
			'uppercase' !== $s['nav_colhead_case'] ? 'yem-nbch--' . $s['nav_colhead_case'] : '',
		);
		if ( $args['preview'] ) {
			$classes[] = 'yem-nb--preview';
		} else {
			$classes[] = self::visibility_class( $s );
		}
		if ( $args['class'] ) {
			$classes[] = $args['class'];
		}
		$classes = implode( ' ', array_filter( array_map( 'sanitize_html_class', $classes ) ) );

		$vars              = YEM_Settings::css_vars( $s );
		$vars['--yem-nb-dur'] = (int) $s['nav_duration'] . 'ms';
		$style             = '';
		foreach ( $vars as $var => $value ) {
			$style .= $var . ':' . $value . ';';
		}

		$options = array(
			'dropdown' => $s['nav_dropdown'],
			'trigger'  => $s['nav_trigger'],
			'ddwidth'  => $s['nav_dd_span'],
		);
		if ( $s['nav_replace'] && ! $args['preview'] ) {
			$options['replace']  = true;
			$options['selector'] = $s['nav_selector'];
			$options['position'] = $s['nav_position'];
			$options['layout']   = YEM_Plugin::yootheme_header_layout();
		}

		$label = $args['label'] ? $args['label'] : __( 'Main menu', 'elegant-menus' );
		$ul    = 'yem-nb__menu' . ( $s['nav_theme_style'] && ! $args['preview'] ? ' uk-navbar-nav' : '' );

		$html  = self::visibility_style( $s, $args, $uid );
		$html .= '<div id="' . esc_attr( $uid ) . '" class="' . esc_attr( $classes ) . '" style="' . esc_attr( $style ) . '" data-yem-nb="' . esc_attr( wp_json_encode( $options ) ) . '">';
		$html .= '<nav class="yem-nb__nav" aria-label="' . esc_attr( $label ) . '"><ul class="' . esc_attr( $ul ) . '">';

		foreach ( isset( $tree[0] ) ? $tree[0] : array() as $item ) {
			$id       = (int) $item->ID;
			$has      = ! empty( $tree[ $id ] );
			$current  = ! empty( $item->current );
			$ancestor = ! empty( $item->current_item_ancestor ) || ! empty( $item->current_item_parent );
			$plain    = trim( wp_strip_all_tags( $item->title ) );
			$dd_id    = $uid . '-dd-' . $id;

			$li = array( 'yem-nb__top' );
			if ( $has ) {
				$li[] = 'has-children';
				$li[] = 'uk-parent';
			}
			if ( $current || $ancestor ) {
				$li[] = 'uk-active';
				$li[] = 'is-active';
			}
			if ( ! empty( $item->yem_user_classes ) ) {
				$li = array_merge( $li, $item->yem_user_classes );
			}

			$html .= '<li class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', $li ) ) ) . '">';
			$html .= '<a class="yem-nb__link"' . self::link_atts( $item ) . ( $has ? ' aria-haspopup="true" aria-expanded="false"' : '' ) . '>'
				. '<span class="yem-nb__label">' . wp_kses_post( $item->title ) . '</span>'
				. ( $has && $s['nav_parent_icon'] ? '<span class="yem-nb__caret" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M6 9l6 6 6-6"/></svg></span>' : '' )
				. '</a>';

			if ( $has ) {
				/* translators: %s: menu item title */
				$html .= '<button type="button" class="yem-nb__toggle" aria-expanded="false" aria-controls="' . esc_attr( $dd_id ) . '"><span class="yem-sr">' . esc_html( sprintf( __( 'Submenu: %s', 'elegant-menus' ), $plain ) ) . '</span></button>';
				$html .= '<div class="yem-nb__dd" id="' . esc_attr( $dd_id ) . '">' . self::navbar_dropdown( $s, $tree, $id, $plain ) . '</div>';
			}
			$html .= '</li>';
		}

		$html .= '</ul></nav></div>';
		return $html;
	}

	private static function navbar_dropdown( array $s, array $tree, $parent, $parent_title ) {
		switch ( $s['nav_dropdown'] ) {
			case 'mega':
				$out = '<div class="yem-nb__wide"><div class="yem-nb__mega">';
				foreach ( $tree[ $parent ] as $item ) {
					$id   = (int) $item->ID;
					$out .= '<div class="yem-nb__group' . ( self::is_current( $item ) ? ' is-active-item' : '' ) . '">'
						. '<a class="yem-nb__heading yem-link"' . self::link_atts( $item ) . '>' . self::link_inner( $item, $s ) . '</a>'
						. ( $s['nav_descriptions'] && ! empty( $item->description ) ? '<p class="yem-nb__desc">' . esc_html( $item->description ) . '</p>' : '' )
						. ( ! empty( $tree[ $id ] ) ? self::navbar_list( $s, $tree, $id, 3, 'acc', '' ) : '' )
						. '</div>';
				}
				return $out . '</div>' . self::navbar_card( $s ) . '</div>';

			case 'columns':
				return '<div class="yem-nb__wide"><div class="yem-nb__cols">' . self::navbar_list( $s, $tree, $parent, 2, 'cols', $parent_title ) . '</div>' . self::navbar_card( $s ) . '</div>';

			case 'drill':
				return '<div class="yem-nb__drill">' . self::navbar_list( $s, $tree, $parent, 2, 'drill', $parent_title ) . '</div>';

			default:
				return self::navbar_list( $s, $tree, $parent, 2, 'cascade', $parent_title );
		}
	}

	/**
	 * One level. $mode: cascade | drill | cols | acc (mega accordion).
	 */
	private static function navbar_list( array $s, array $tree, $parent, $level, $mode, $parent_title ) {
		if ( empty( $tree[ $parent ] ) ) {
			return '';
		}
		$count = count( $tree[ $parent ] );
		$multi = '';
		if ( 'cols' === $mode && $level > 2 && $s['nav_col_rows'] > 0 && $count > $s['nav_col_rows'] ) {
			// balanced: 8 items with 6 per column = 2 columns of 4
			$cols  = (int) ceil( $count / $s['nav_col_rows'] );
			$rows  = (int) ceil( $count / $cols );
			$multi = ' yem-nb__list--multi" style="--cols:' . $cols . ';--rows:' . $rows;
		}
		$html = '<ul class="yem-nb__list' . $multi . '" data-level="' . (int) $level . '">';
		$i    = 0;

		if ( 'cols' === $mode && '' !== $parent_title ) {
			$html .= '<li class="yem-nb__colhead" aria-hidden="true">' . esc_html( $parent_title ) . '</li>';
		}
		if ( 'drill' === $mode && $level > 2 ) {
			$html .= '<li class="yem-nb__item yem-nb__item--back"><button type="button" class="yem-nb__back"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 12H5M11 6l-6 6 6 6"/></svg><span>' . esc_html( $s['back_label'] ) . '</span></button>'
				. ( '' !== $parent_title ? '<span class="yem-nb__crumb">' . esc_html( $parent_title ) . '</span>' : '' ) . '</li>';
			$i = 1;
		}

		foreach ( $tree[ $parent ] as $item ) {
			$id    = (int) $item->ID;
			$plain = trim( wp_strip_all_tags( $item->title ) );
			$sub   = self::navbar_list( $s, $tree, $id, $level + 1, $mode, $plain );
			$has   = '' !== $sub;
			$li    = array( 'yem-nb__item' );
			if ( $has ) {
				$li[] = 'has-children';
			}
			if ( ! empty( $item->current ) ) {
				$li[] = 'is-active-item';
			}
			if ( ! empty( $item->current_item_ancestor ) || ! empty( $item->current_item_parent ) ) {
				$li[] = 'is-active-parent';
			}
			if ( ! empty( $item->yem_user_classes ) ) {
				$li = array_merge( $li, $item->yem_user_classes );
			}

			$html .= '<li class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', $li ) ) ) . '" style="--i:' . (int) $i . '"><div class="yem-nb__row">';
			$html .= '<a class="yem-link"' . self::link_atts( $item ) . ( $has && 'drill' !== $mode && 'acc' !== $mode ? ' aria-haspopup="true" aria-expanded="false"' : '' ) . '>' . self::link_inner( $item, $s ) . '</a>';

			if ( $has ) {
				/* translators: %s: menu item title */
				$aria = esc_html( sprintf( __( 'Submenu: %s', 'elegant-menus' ), $plain ) );
				if ( 'drill' === $mode || 'acc' === $mode ) {
					$icon  = 'acc' === $mode ? '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path class="yem-ind-h" d="M5 12h14"/><path class="yem-ind-v" d="M12 5v14"/></svg>' : '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"/></svg>';
					$html .= '<button type="button" class="yem-nb__next" aria-expanded="false"><span class="yem-sr">' . $aria . '</span>' . $icon . '</button>';
				} else {
					$html .= '<span class="yem-nb__chev" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M9 6l6 6-6 6"/></svg></span>';
				}
			}
			if ( $s['nav_descriptions'] && ! empty( $item->description ) ) {
				$html .= '<span class="yem-nb__desc">' . esc_html( $item->description ) . '</span>';
			}
			$html .= '</div>';
			if ( $has ) {
				$html .= 'acc' === $mode ? '<div class="yem-nb__acc"><div>' . $sub . '</div></div>' : $sub;
			}
			$html .= '</li>';
			$i++;
		}
		return $html . '</ul>';
	}

	private static function is_current( $item ) {
		return ! empty( $item->current ) || ! empty( $item->current_item_ancestor ) || ! empty( $item->current_item_parent );
	}

	private static function link_inner( $item, array $s ) {
		$title = wp_kses_post( $item->title );
		$out   = '<span class="yem-mask"><span class="yem-inner"><span class="yem-text">' . $title
			. ( 'roll' === $s['hover_effect'] ? '<span class="yem-roll" aria-hidden="true">' . $title . '</span>' : '' )
			. '</span></span></span>';
		return $out;
	}

	private static function link_atts( $item ) {
		$url  = ! empty( $item->url ) ? $item->url : '#';
		$atts = ' href="' . esc_url( $url ) . '"';
		if ( ! empty( $item->target ) ) {
			$atts .= ' target="' . esc_attr( $item->target ) . '"';
		}
		$rel = ! empty( $item->xfn ) ? $item->xfn : '';
		if ( '_blank' === ( isset( $item->target ) ? $item->target : '' ) && false === strpos( $rel, 'noopener' ) ) {
			$rel = trim( $rel . ' noopener' );
		}
		if ( $rel ) {
			$atts .= ' rel="' . esc_attr( $rel ) . '"';
		}
		if ( ! empty( $item->attr_title ) ) {
			$atts .= ' title="' . esc_attr( $item->attr_title ) . '"';
		}
		if ( ! empty( $item->current ) ) {
			$atts .= ' aria-current="page"';
		}
		return $atts;
	}

	private static function navbar_card( array $s ) {
		if ( ! $s['nav_card'] || ( '' === $s['bg_image'] && '' === $s['cta_text'] && '' === trim( $s['footer_text'] ) ) ) {
			return '';
		}
		$out = '<aside class="yem-nb__card">';
		if ( '' !== $s['bg_image'] ) {
			$out .= '<span class="yem-nb__card-img" style="background-image:url(\'' . esc_url( $s['bg_image'] ) . '\')"></span>';
		}
		$out .= '<div class="yem-nb__card-body">';
		if ( '' !== trim( $s['footer_text'] ) ) {
			$out .= '<div class="yem-nb__card-text">' . do_shortcode( wp_kses_post( $s['footer_text'] ) ) . '</div>';
		}
		if ( '' !== $s['cta_text'] ) {
			$out .= '<a class="yem-nb__card-cta" href="' . esc_url( '' !== $s['cta_url'] ? $s['cta_url'] : '#' ) . '"><span>' . esc_html( $s['cta_text'] ) . '</span><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 12h15M13 6l6 6-6 6"/></svg></a>';
		}
		return $out . '</div></aside>';
	}

	private static function burger() {
		return '<span class="yem-burger" aria-hidden="true"><span class="yem-line yem-line--1"></span><span class="yem-line yem-line--2"></span><span class="yem-line yem-line--3"></span></span>';
	}

	private static function indicator( $type ) {
		switch ( $type ) {
			case 'plus':
				return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path class="yem-ind-h" d="M4 12h16"/><path class="yem-ind-v" d="M12 4v16"/></svg>';
			case 'arrow':
				return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 12h15M13 6l6 6-6 6"/></svg>';
			default:
				return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>';
		}
	}

	private static function render_list( array $tree, $parent, $level, array $s, $uid, $parent_title ) {
		if ( empty( $tree[ $parent ] ) ) {
			return '';
		}

		$drill = 'drilldown' === $s['submenu_mode'];
		$i     = 0;
		$html  = '<ul class="yem-list" data-level="' . (int) $level . '">';

		if ( $level > 0 && $drill ) {
			$html .= '<li class="yem-item yem-item--back" style="--i:0"><div class="yem-row">'
				. '<button type="button" class="yem-back"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 12H5M11 6l-6 6 6 6"/></svg><span>' . esc_html( $s['back_label'] ) . '</span></button>'
				. ( $s['show_crumb'] && '' !== $parent_title ? '<span class="yem-crumb">' . esc_html( $parent_title ) . '</span>' : '' )
				. '</div></li>';
			$i = 1;
		}

		$n = 0;
		foreach ( $tree[ $parent ] as $item ) {
			$n++;
			$title     = wp_kses_post( $item->title );
			$plain     = trim( wp_strip_all_tags( $item->title ) );
			$sub_id    = $uid . '-sub-' . (int) $item->ID;
			$sub       = self::render_list( $tree, (int) $item->ID, $level + 1, $s, $uid, $plain );
			$has_sub   = '' !== $sub;
			$current   = ! empty( $item->current );
			$ancestor  = ! empty( $item->current_item_ancestor ) || ! empty( $item->current_item_parent );

			$li_classes = array( 'yem-item' );
			if ( $has_sub ) {
				$li_classes[] = 'has-children';
			}
			if ( $current ) {
				$li_classes[] = 'is-active-item';
			}
			if ( $ancestor ) {
				$li_classes[] = 'is-active-parent';
			}
			if ( ! empty( $item->yem_user_classes ) ) {
				$li_classes = array_merge( $li_classes, $item->yem_user_classes );
			}
			$li_classes = implode( ' ', array_map( 'sanitize_html_class', $li_classes ) );

			$url  = ! empty( $item->url ) ? $item->url : '#';
			$atts = ' href="' . esc_url( $url ) . '"';
			if ( ! empty( $item->target ) ) {
				$atts .= ' target="' . esc_attr( $item->target ) . '"';
			}
			$rel = ! empty( $item->xfn ) ? $item->xfn : '';
			if ( '_blank' === ( isset( $item->target ) ? $item->target : '' ) && false === strpos( $rel, 'noopener' ) ) {
				$rel = trim( $rel . ' noopener' );
			}
			if ( $rel ) {
				$atts .= ' rel="' . esc_attr( $rel ) . '"';
			}
			if ( ! empty( $item->attr_title ) ) {
				$atts .= ' title="' . esc_attr( $item->attr_title ) . '"';
			}
			if ( $current ) {
				$atts .= ' aria-current="page"';
			}

			$num = ( 0 === $level && $s['numbering'] ) ? '<span class="yem-num">' . sprintf( '%02d', $n ) . '</span>' : '';

			$html .= '<li class="' . esc_attr( $li_classes ) . '" style="--i:' . (int) $i . '"><div class="yem-row">';
			$html .= '<a class="yem-link"' . $atts . '>' . $num
				. '<span class="yem-mask"><span class="yem-inner"><span class="yem-text">' . $title
				. ( 'roll' === $s['hover_effect'] ? '<span class="yem-roll" aria-hidden="true">' . $title . '</span>' : '' )
				. '</span></span></span></a>';

			if ( $has_sub ) {
				/* translators: %s: parent menu item title */
				$aria  = sprintf( __( 'Submenu: %s', 'elegant-menus' ), $plain );
				$html .= '<button type="button" class="yem-sub-toggle" aria-expanded="false" aria-controls="' . esc_attr( $sub_id ) . '"><span class="yem-sr">' . esc_html( $aria ) . '</span>'
					. self::indicator( $s['indicator'] ) . '</button>';
			}
			$html .= '</div>';

			if ( $has_sub ) {
				$html .= '<div class="yem-sub-wrap" id="' . esc_attr( $sub_id ) . '"><div class="yem-sub-inner">' . $sub . '</div></div>';
			}
			$html .= '</li>';
			$i++;
		}

		return $html . '</ul>';
	}

	/**
	 * Resolve a menu reference: term ID, slug, name or "loc:<theme_location>".
	 */
	public static function get_menu_items( $ref ) {
		$menu = null;
		$loc  = '';
		$ref  = (string) $ref;

		if ( 0 === strpos( $ref, 'loc:' ) ) {
			$locations = get_nav_menu_locations();
			$loc       = substr( $ref, 4 );
			if ( ! empty( $locations[ $loc ] ) ) {
				$menu = wp_get_nav_menu_object( $locations[ $loc ] );
			}
		} elseif ( '' !== $ref ) {
			$menu = wp_get_nav_menu_object( is_numeric( $ref ) ? (int) $ref : $ref );
		}

		if ( ! $menu && '' === $ref ) {
			// Fallback: first assigned location, then the first menu.
			foreach ( (array) get_nav_menu_locations() as $menu_id ) {
				if ( $menu_id ) {
					$menu = wp_get_nav_menu_object( $menu_id );
					if ( $menu ) {
						break;
					}
				}
			}
			if ( ! $menu ) {
				$menus = wp_get_nav_menus();
				$menu  = $menus ? $menus[0] : null;
			}
		}

		if ( ! $menu ) {
			return array();
		}

		$items = wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) );
		if ( ! $items ) {
			return array();
		}

		foreach ( $items as $item ) {
			$item->yem_user_classes = array_values( array_filter( (array) $item->classes ) );
		}

		if ( function_exists( '_wp_menu_item_classes_by_context' ) ) {
			_wp_menu_item_classes_by_context( $items );
		}

		/*
		 * Same filter wp_nav_menu() runs, so plugins that add or change menu
		 * items (language switchers such as Weglot or WPML, visibility rules…)
		 * work here too. Items keep the order the filters return.
		 */
		$args  = (object) array(
			'menu'            => $menu,
			'theme_location'  => $loc,
			'container'       => '',
			'container_class' => '',
			'container_id'    => '',
			'menu_class'      => 'yem-list',
			'menu_id'         => '',
			'echo'            => false,
			'fallback_cb'     => '',
			'before'          => '',
			'after'           => '',
			'link_before'     => '',
			'link_after'      => '',
			'items_wrap'      => '<ul>%3$s</ul>',
			'item_spacing'    => 'preserve',
			'depth'           => 0,
			'walker'          => '',
			'elegant_menus'   => true,
		);
		$items = apply_filters( 'wp_nav_menu_objects', $items, $args );

		return is_array( $items ) ? array_values( $items ) : array();
	}

	/**
	 * Parent ID => ordered children. Orphans are promoted to the top level.
	 */
	private static function build_tree( array $items ) {
		$ids = array();
		foreach ( $items as $item ) {
			$ids[ (int) $item->ID ] = true;
		}
		unset( $item );

		$tree = array();
		foreach ( $items as $item ) {
			$parent = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;
			if ( $parent && ! isset( $ids[ $parent ] ) ) {
				$parent = 0;
			}
			$tree[ $parent ][] = $item;
		}

		// Order is kept as given: wp_get_nav_menu_items() sorts by menu_order,
		// and items added by filters stay where the filter put them.
		return $tree;
	}

	/**
	 * Demo items for the admin preview when no menu has been chosen yet.
	 */
	public static function sample_items() {
		$data = array(
			array( 1, 0, 'Home' ),
			array( 2, 0, 'Studio' ),
			array( 21, 2, 'About us', 'Who we are and how we work' ),
			array( 22, 2, 'Team', 'The people behind the work' ),
			array( 23, 2, 'History' ),
			array( 231, 23, '1998 – 2010' ),
			array( 232, 23, '2010 – today' ),
			array( 2321, 232, 'Awards' ),
			array( 2322, 232, 'Press' ),
			array( 3, 0, 'Services' ),
			array( 31, 3, 'Branding', 'Identity, naming and guidelines' ),
			array( 311, 31, 'Strategy' ),
			array( 312, 31, 'Visual identity' ),
			array( 3121, 312, 'Logo design' ),
			array( 3122, 312, 'Typography' ),
			array( 32, 3, 'Web design', 'Sites that feel effortless' ),
			array( 321, 32, 'UX research' ),
			array( 322, 32, 'WordPress' ),
			array( 33, 3, 'Photography', 'Studio and on location' ),
			array( 4, 0, 'Projects' ),
			array( 5, 0, 'Journal' ),
			array( 6, 0, 'Contact' ),
		);

		$items = array();
		foreach ( $data as $order => $row ) {
			$items[] = (object) array(
				'ID'               => $row[0],
				'menu_item_parent' => $row[1],
				'title'            => $row[2],
				'url'              => '#',
				'menu_order'       => $order,
				'target'           => '',
				'xfn'              => '',
				'attr_title'       => '',
				'description'      => isset( $row[3] ) ? $row[3] : '',
				'current'          => 1 === $row[0],
			);
		}
		return $items;
	}
}
