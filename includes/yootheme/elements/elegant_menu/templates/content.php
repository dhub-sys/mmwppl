<?php

defined( 'ABSPATH' ) || exit;

// Fallback content when the builder layout is not rendered by YOOtheme.
echo '[elegant_menu' . ( ! empty( $props['preset'] ) ? ' id="' . (int) $props['preset'] . '"' : '' ) . ']';
