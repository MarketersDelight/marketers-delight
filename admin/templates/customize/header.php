<div class="columns-2 columns-single gap-single">

	<?php foreach ( array( 'bg_color', 'text_color', 'border_color' ) as $field ) : ?>
	<div class="col mb-single">
		<?php $this->color_field( array( 'header', $field ), $options['header'][$field] ); ?>
	</div>
	<?php endforeach; ?>

</div>
