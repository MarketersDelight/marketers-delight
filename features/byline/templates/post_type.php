<?php

$post_id = $fields['post_id'] ?? get_the_ID();
$type_object = get_post_type_object( get_post_type( $post_id ) );

if ( ! $type_object )
	return;

$type = $type_object->name;

if ( is_post_type_archive() && get_query_var( 'post_type' ) === $type )
	return;

$label = $type_object->labels->singular_name;
$url = get_post_type_archive_link( $type );
$classes = md_byline_classes( $fields, array( 'byline-post-type', "byline-post-type-$type" ) );

if ( ! empty( $fields['name'] ) && ( $fields['post_type'] ?? '' ) === $type )
	$label = $fields['name'];

?>

<?php if ( $url ) : ?>

	<a href="<?php echo esc_url( $url ); ?>" class="<?php echo $classes; ?>"><?php echo md_icon( 'file' ); ?><?php echo esc_html( $label ); ?></a>

<?php else : ?>

	<span class="<?php echo $classes; ?>"><?php echo md_icon( 'file' ); ?><?php echo esc_html( $label ); ?></span>

<?php endif; ?>
