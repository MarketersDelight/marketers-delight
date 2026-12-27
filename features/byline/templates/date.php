<?php

$post_id = $fields['post_id'] ?? get_the_ID();
$date_format = get_option( 'date_format' );
$show_updated = ! empty( $fields['settings']['alt'] );
$has_update = $show_updated && get_the_modified_time( 'U', $post_id ) > get_the_time( 'U', $post_id );
$same_day = get_the_modified_time( 'Y-m-d', $post_id ) === get_the_time( 'Y-m-d', $post_id );

if ( $show_updated && $same_day && ! empty( $fields['settings']['hide'] ) )
	return;

if ( $has_update ) {
	$post_time = get_the_modified_time( 'U', $post_id );
	$post_date = get_the_modified_time( $date_format, $post_id );
	$datetime = get_the_modified_time( 'c', $post_id );
	$default_name = __( 'Last updated:', 'md' );
}
else {
	$post_time = get_post_time( 'U', false, $post_id );
	$post_date = get_the_time( $date_format, $post_id );
	$datetime = get_the_date( 'c', $post_id );
	$default_name = __( 'Published on:', 'md' );
}

$key = $show_updated ? 'last_updated' : 'date';
$icon = $show_updated ? 'clock' : 'calendar';
$show_label = ! empty( $fields['settings']['label'] );
$label = ! empty( $fields['name'] ) ? $fields['name'] : $default_name;
$permalink = $fields['url'] ?? '';
$date = $post_date;

if ( isset( $fields['url_params'] ) )
	$permalink = ( $permalink ?: get_permalink( $post_id ) ) . $fields['url_params'];

if ( isset( $fields['relative_date'] ) ) {
	$relative = human_time_diff( $fields['relative_date'] );
	$date = sprintf( __( '%s ago', 'md' ), $relative );
}
elseif ( ! empty( $fields['settings']['relative'] ) ) {
	$relative = human_time_diff( $post_time, current_time( 'U' ) );
	$date = sprintf( __( '%s ago', 'md' ), $relative );
}

?>

<span class="<?php echo md_byline_classes( $fields, 'byline-date' ); ?>">

	<?php echo md_icon( $icon ); ?>

	<?php if ( $show_label ) : ?>
	<span class="byline-label"><?php echo $label; ?></span>
	<?php endif; ?>

	<time datetime="<?php echo $datetime; ?>" title="<?php echo esc_attr( $post_date ); ?>">
		<?php if ( $permalink ) : ?>
		<a href="<?php echo esc_url( $permalink ); ?>" class="clickout"><?php echo esc_html( $date ); ?></a>
		<?php else : echo esc_html( $date ); endif; ?>
	</time>

</span>

<?php do_action( "md_hook_byline_after_$key" ); ?>
