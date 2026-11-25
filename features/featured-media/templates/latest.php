<?php

$latest = get_post( $media['latest'] );

if ( has_post_thumbnail( $latest ) )
	echo get_the_post_thumbnail( $latest, $size === 'full' ? 'medium_large' : $size );

echo '<div class="latest-text">' . md_get_post_title_html( $latest ) . '</div>';
