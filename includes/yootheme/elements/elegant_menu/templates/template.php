<?php

defined( 'ABSPATH' ) || exit;

$el = $this->el( 'div' );

$preset = ! empty( $props['preset'] ) ? (int) $props['preset'] : YEM_Plugin::default_preset_id();
$menu   = ! empty( $props['menu'] ) ? (string) $props['menu'] : '';

echo $el( $props, $attrs ); // phpcs:ignore
echo YEM_Renderer::render_preset( $preset, array( 'menu' => $menu ) ); // phpcs:ignore
echo $el->end(); // phpcs:ignore
