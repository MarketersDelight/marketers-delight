<p class="description mb-third"><?php esc_html_e( 'Shows when visitors can choose between styles, or between a style\'s light and dark palettes.', 'md' ); ?></p>

<div class="columns-3 columns-half gap-third">

	<div class="col">
		<?php $this->field( array( 'builder', $group, 'show_as' ), array(
			'type' => 'select',
			'label' => __( 'Show As', 'md' ),
			'empty_label' => __( 'Icon', 'md' ),
			'options' => array( 'name' => __( 'Icon and style name', 'md' ) )
		) ); ?>
	</div>

	<div class="col">
		<?php $this->field( array( 'builder', $group, 'label' ), array(
			'type' => 'text',
			'label' => __( 'Label', 'md' ),
			'placeholder' => __( 'Style', 'md' )
		) ); ?>
	</div>

	<div class="col">
		<?php $this->field( array( 'builder', $group, 'palette_switch' ), array(
			'type' => 'select',
			'label' => __( 'Light and Dark Switch', 'md' ),
			'empty_label' => __( 'Show', 'md' ),
			'options' => array( 'hide' => __( 'Hide', 'md' ) )
		) ); ?>
	</div>

</div>
