<?php

ob_start();

foreach ( $items as $item => $groups )
	foreach ( $groups as $group => $fields ) {
		$fields['c'] = $c;
		$fields['post_type'] = $fields['post_type'] ?? $post_type;
		$fields['post_id'] = $fields['post_id'] ?? $post_id;

		if ( $item === 'author' && $stack ) {
			$fields['stack'] = $stack;
			$stack = array();
		}

		md_byline_item( $item, $fields, $data );

		$c++;
	}

$content = trim( ob_get_clean() );

if ( $content )
	$byline_html = "<$html class=\"" .  esc_attr( $classes ) . '">' . $content . "</$html>";
