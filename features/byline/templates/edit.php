<?php

$post_id = $fields['post_id'] ?? get_the_ID();
$text = md_icon( 'pencil', array( 'classes' => 'circle-icon' ) );
$before = '<span class="' . md_byline_classes( $fields, 'byline-edit' ) . '">';

if ( ! empty( $fields['name'] ) )
	$text .= '<span class="byline-label">' . esc_html( $fields['name'] ) . '</span>';

edit_post_link( $text, $before, '</span>', $post_id );
