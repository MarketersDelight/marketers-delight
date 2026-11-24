<div>
	<h4><?php echo __( 'Boxes', 'md' ); ?></h4>

	<div class="mb-single">
		<?php $this->fields->field( 'border_radius', array(
			'placeholder' => (int) $effects['border_radius'],
			'min' => 0,
			'max' => 48
		) ); ?>
	</div>

	<div class="mb-single">
		<?php $this->fields->field( 'border_width', array(
			'placeholder' => (int) $effects['border_width'],
			'min' => 0,
			'max' => 6
		) ); ?>
	</div>

	<?php $this->fields->field( 'box_style', array(
		'label' => '',
		'options' => array( 'remove' => __( 'Remove <b>Box Style</b>', 'md' ) )
	) ); ?>

	<?php $this->fields->field( 'dividers', array(
		'label' => '',
		'options' => array( 'divide' => __( '<b>Divide</b> content with lines', 'md' ) )
	) ); ?>
</div>

<div>
	<h4><?php echo __( 'Shadows', 'md' ); ?></h4>

	<div class="md-full-select mb-single">
		<?php $this->fields->field( 'shadow_style', array(
			'empty_label' => __( 'Soft', 'md' ),
			'options' => array(
				'hard' => __( 'Hard', 'md' ),
				'none' => __( 'None', 'md' )
			)
		) ); ?>
	</div>

	<?php $this->fields->field( 'shadow_color', array(
		'default' => '#000000'
	) ); ?>
</div>
