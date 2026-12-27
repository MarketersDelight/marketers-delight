<?php

$latest = get_post( $media['latest'] );
$image_size = $size;
$image = '';

if ( $size === 'full' )
	$image_size = 'medium_large';

if ( has_post_thumbnail( $latest ) )
	$image = get_the_post_thumbnail( $latest, $image_size );

echo apply_filters( 'md_latest_media_image', $image, $latest );

$title = get_the_title( $latest );
$latest_type = get_post_type_object( $latest->post_type );

if ( ! $title )
	$title = md_first_words( $latest, 14 );

if ( ! $title && $latest_type )
	$title = $latest_type->labels->singular_name;

$byline_args = array( 'post' => $latest );
$text = md_get_byline_html( 'before_title', $byline_args );
$text .= '<p class="title h4"><a class="clickable" href="' . esc_url( get_permalink( $latest ) ) . '">' . esc_html( $title ) . '</a></p>';
$text .= md_get_byline_html( 'before_description', $byline_args );
$text .= md_get_byline_html( 'after_title', $byline_args );

echo '<div class="latest-text">' . apply_filters( 'md_latest_media_text', $text, $latest ) . '</div>';
