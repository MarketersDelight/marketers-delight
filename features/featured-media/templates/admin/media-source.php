<?php if ( ! $args['is_post'] ) : ?>

<div id="<?php echo $prefix; ?>_featured_media_image" class="md-conditional-item md-conditional-image md-conditional-default" style="display: <?php echo in_array( $media_type, array( '', 'image' ) ) ? 'block' : 'none'; ?>">
	<?php $fields->field( 'image' ); ?>
</div>

<?php endif; ?>

<div id="<?php echo $prefix; ?>_featured_media_video" class="md-conditional-item md-conditional-video" style="display: <?php echo $media_type == 'video' ? 'block' : 'none'; ?>">
	<?php $fields->field( 'video' ); ?>
</div>

<?php if ( ! $args['is_post'] ) : ?>

<div id="<?php echo $prefix; ?>_featured_media_latest" class="md-conditional-item md-conditional-latest" style="display: <?php echo $media_type === 'latest' ? 'block' : 'none'; ?>">

	<div class="md-conditional">

		<div class="mb-third">
			<?php $fields->field( 'latest_source', array(
				'classes' => 'md-conditional-option',
				'empty_label' => __( 'Latest post on this page', 'md' )
			) ); ?>
		</div>

		<div class="md-conditional-item md-conditional-post" style="display: <?php echo $latest_source === 'post' ? 'block' : 'none'; ?>">
			<?php $fields->field( 'latest_post', array(
				'description' => __( 'The number after post= in the post’s edit link.', 'md' ),
				'style' => 'max-width: none'
			) ); ?>
		</div>

	</div>

</div>

<?php endif; ?>
