<?php

$post_id = $fields['post_id'] ?? get_the_ID();
$time = $fields['set_time'] ?? get_the_time( 'U', $post_id );
$days = ! empty( $fields['time'] ) ? $fields['time'] : 7;
$label = ! empty( $fields['name'] ) ? $fields['name'] : __( 'New!', 'md' );

if ( $time < strtotime( "-$days days" ) )
	return;

?>

<span class="<?php echo md_byline_classes( $fields, 'byline-badge badge' ); ?>"><?php echo esc_html( $label ); ?></span>
