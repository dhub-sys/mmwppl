<?php
/**
 * YOOtheme Pro module: adds the "Elegant Menu" element to the page builder.
 */

defined( 'ABSPATH' ) || exit;

use YOOtheme\Builder;

return array(
	'extend' => array(
		Builder::class => function ( Builder $builder ) {
			$builder->addTypePath( __DIR__ . '/elements/*/element.json' );
		},
	),
);
