<?php

$post_id = isset( $fields['post_id'] ) ? $fields['post_id'] : get_the_ID();
$author_id = isset( $fields['user_id'] ) ? $fields['user_id'] : get_post_field( 'post_author', $post_id );
$author_name = get_the_author_meta( 'display_name', $author_id );
$author_url = esc_url( get_author_posts_url( $author_id ) );
$has_avatar = ! empty( $fields['settings']['avatar'] );
$avatar_size = isset( $fields['image_size'] ) ? $fields['image_size'] : 30;
$has_label = empty( $fields['settings']['label'] );
$label = ! empty( $fields['name'] ) ? $fields['name'] : __( 'by', 'md' );
$has_stack = ! empty( $fields['stack'] );
$classes = $has_stack ? 'byline-author has-stack' : 'byline-author';

if ( ! empty( $fields['settings']['first_name'] ) ) {
	$first_name = get_the_author_meta( 'first_name', $author_id );
	$author_name = ! empty( $first_name ) ? $first_name : $author_name;
}

?>

<span class="<?php echo md_byline_classes( $fields, $classes ); ?>">

	<?php if ( $has_avatar ) : ?>
		<a href="<?php echo $author_url; ?>" class="clickout" tabindex="-1" aria-hidden="true"><?php echo get_avatar( $author_id, $avatar_size ); ?></a>
	<?php else : echo md_icon( 'user' ); endif; ?>

	<?php if ( $has_stack ) : ?>
		<span class="byline-author-text">
	<?php endif; ?>

	<?php if ( $has_label ) : ?>
		<span class="byline-label"><?php echo $label; ?></span>
	<?php endif; ?>

	<a href="<?php echo $author_url; ?>" class="author-link clickout"><?php echo esc_html( $author_name ); ?></a>

	<?php if ( $has_stack ) : ?>
		<span class="byline-stack">
			<?php foreach ( $fields['stack'] as $item => $groups ) :
				foreach ( $groups as $stacked ) :
					$stacked['post_type'] = $stacked['post_type'] ?? $fields['post_type'];
					$stacked['post_id'] = $stacked['post_id'] ?? $post_id;
					md_byline_item( $item, $stacked );
				endforeach;
			endforeach; ?>
		</span>
	</span>
	<?php endif; ?>

</span>
