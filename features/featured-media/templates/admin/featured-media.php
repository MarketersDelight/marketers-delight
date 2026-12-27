<!-- Media -->

<div class="<?php echo $args['is_post'] ? 'columns-3' : 'columns-2'; ?> columns-single md-full-select mb-third">

	<?php if ( ! $args['image_only'] ) : ?>

	<div class="col">

		<?php if ( ! $can_edit_code && $media_type === 'custom_html' ) : ?>
			<p class="md-label"><?php esc_html_e( 'Custom HTML is managed by an administrator.', 'md' ); ?></p>

		<?php else :
			$fields->field( 'media_type', array(
				'classes' => 'md-conditional-option',
				'empty_label' => $args['is_post'] ? __( 'Featured Image', 'md' ) : __( 'Image', 'md' ),
				'options' => $type_options
			) );
		endif; ?>

	</div>

	<?php endif; ?>

	<div class="col">

		<?php if ( $args['image_only'] )
			$fields->field( 'image' );
		else
			include md_template( 'features', 'featured-media/admin/media-source', true ); ?>

	</div>

</div>

<?php if ( $can_edit_code && ! $args['image_only'] ) : ?>

<div id="<?php echo $prefix; ?>_featured_media_custom_html" class="md-conditional-item md-conditional-custom_html mb-third" style="display: <?php echo $media_type === 'custom_html' ? 'block' : 'none'; ?>">
	<?php $fields->field( 'custom_html' ); ?>
</div>

<?php endif; ?>

<!-- Layout -->

<div class="md-conditional columns-3 columns-single md-full-select">

	<div class="col">
		<?php $fields->field( 'position', array(
			'classes' => 'md-conditional-option',
			'empty_label' => $args['position_label'],
			'options' => $positions,
			'groups' => $position_groups
		) ); ?>
	</div>

	<div class="col md-conditional-item md-conditional-default md-conditional-title_left md-conditional-title_right md-conditional-left md-conditional-right" style="display: <?php echo in_array( $position, $side_positions, true ) ? 'block' : 'none'; ?>">
		<?php $fields->field( 'mobile', array(
			'empty_label' => __( 'Stack (default)', 'md' )
		) ); ?>
	</div>

	<div class="col">
		<?php $fields->field( 'image_width', array(
			'type' => 'range',
			'unit' => 'px'
		) ); ?>
	</div>

</div>
