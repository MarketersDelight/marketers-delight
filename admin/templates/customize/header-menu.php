<div>
	<h4><?php echo __( 'Menu', 'md' ); ?></h4>

	<div class="columns-2 columns-single gap-single">

		<?php foreach ( $options['header']['menu'] as $field => $opts ) : ?>
		<div class="col">
			<?php $this->color_field( array( 'header', 'menu', $field ), $opts ); ?>
		</div>
		<?php endforeach; ?>

	</div>
</div>

<div>
	<h4><?php echo __( 'Submenu', 'md' ); ?></h4>

	<div class="columns-2 columns-single gap-single">

		<?php foreach ( $options['header']['submenu'] as $field => $opts ) : ?>
		<div class="col">
			<?php $this->color_field( array( 'header', 'submenu', $field ), $opts ); ?>
		</div>
		<?php endforeach; ?>

	</div>
</div>
