<div class="columns-2 columns-single gap-single">

	<?php foreach ( $options[$key] as $field => $opts ) : ?>
	<div class="col mb-single">
		<?php $this->color_field( array( $key, $field ), $opts ); ?>
	</div>
	<?php endforeach; ?>

</div>
