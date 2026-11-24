<div>
	<h4><?php echo __( 'Colors', 'md' ); ?></h4>

	<div class="columns-2 columns-single gap-single">

		<?php foreach ( array( 'primary' => __( 'Primary', 'md' ), 'secondary' => __( 'Secondary', 'md' ) ) as $action => $label ) : ?>
		<?php foreach ( $options['actions'][$action] as $field => $opts ) : ?>
		<div class="col">
			<?php $opts['label'] = $field === 'bg_color' ? $label : sprintf( __( '%s Text', 'md' ), $label );
			$this->color_field( array( 'actions', $action, $field ), $opts ); ?>
		</div>
		<?php endforeach; ?>
		<?php endforeach; ?>

	</div>
</div>

<div>
	<h4><?php echo __( 'Shape', 'md' ); ?></h4>

	<div class="mb-single">
		<?php $this->fields->field( 'button_radius', array(
			'id' => 'effects',
			'type' => 'range',
			'label' => __( 'Corner Radius', 'md' ),
			'placeholder' => (int) $effects['border_radius'],
			'min' => 0,
			'max' => 48
		) ); ?>
	</div>

	<div class="columns-2 columns-single gap-single mb-single">
		<div class="col md-full-select">
			<?php $this->fields->field( 'button_weight', array(
				'id' => 'effects',
				'type' => 'select',
				'label' => __( 'Font Weight', 'md' ),
				'empty_label' => sprintf( __( 'Bold Text (%s)', 'md' ), $bold ),
				'options' => $this->fields->data->font_weights()
			) ); ?>
		</div>
		<div class="col md-full-select">
			<?php $this->fields->field( 'button_case', array(
				'id' => 'effects',
				'type' => 'select',
				'label' => __( 'Letter Case', 'md' ),
				'empty_label' => __( 'Normal', 'md' ),
				'options' => array(
					'uppercase' => __( 'Uppercase', 'md' ),
					'lowercase' => __( 'Lowercase', 'md' ),
					'capitalize' => __( 'Capitalize', 'md' )
				)
			) ); ?>
		</div>
	</div>

	<?php $this->fields->field( 'button_shadow', array(
		'id' => 'effects',
		'type' => 'checkbox',
		'label' => '',
		'options' => array( 'remove' => __( 'Remove <b>Shadow</b>', 'md' ) )
	) ); ?>
</div>
