<div class="md-conditional">

	<div class="columns-2 columns-single md-full-select mb-single">

		<div class="col col1">
			<?php $fields->field( 'featured_source', array(
				'classes' => 'md-conditional-option',
				'options' => md_featured_post_sources()
			) ); ?>
		</div>

		<div class="col col2">
			<?php $fields->field( 'featured_link', array(
				'placeholder' => __( 'Read it &rarr;', 'md' )
			) ); ?>
		</div>

	</div>

	<div class="md-conditional-item md-conditional-post" style="display: <?php echo $source === 'post' ? 'block' : 'none'; ?>">
		<?php $fields->field( 'featured_post', array(
			'description' => __( 'Find it in the post’s edit link: post=ID.', 'md' )
		) ); ?>
	</div>

</div>
