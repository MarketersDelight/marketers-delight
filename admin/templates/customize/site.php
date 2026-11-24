<div class="columns-2 columns-single gap-single">

	<?php foreach ( $options['site'] as $field => $opts ) : ?>
	<div class="col mb-single">
		<?php $this->color_field( array( 'site', $field ), $opts ); ?>
	</div>
	<?php endforeach; ?>
	<?php foreach ( $options['actions']['status'] as $field => $opts ) : ?>
	<div class="col mb-single">
		<?php $this->color_field( array( 'actions', 'status', $field ), $opts ); ?>
	</div>
	<?php endforeach; ?>

</div>
