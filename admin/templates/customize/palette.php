<div class="md-palette-grid">

	<?php foreach ( $palette as $color_key => $color ) : ?>

	<div class="md-palette-item">
		<?php $this->fields->field( array( 'palette', $color_key, 'hex' ), array(
			'hex_only' => true,
			'label' => $color['name'],
			'default' => $palette_defaults[$color_key]
		) ); ?>
	</div>

	<?php endforeach; ?>

</div>

<?php $this->fields->field( 'custom', array(
	'button_text' => __( 'Add Color', 'md' ),
	'wrap_classes' => 'md-custom-colors',
	'callback' => function( $group, $field ) {
		$color = md_setting( array( 'colors', $group, $field ) );
		$key = ! empty( $color['key'] ) ? $color['key'] : ( ! empty( $color['name'] ) ? $color['name'] : '' );

		echo '<div class="md-custom-color-row columns-3 columns-25-50-25 columns-half">'.
			 '<div class="col col1">';

		$this->fields->field( array( $group, $field, 'hex' ), array(
			'hex_only' => true
		) );

		echo '</div>'.
			 '<div class="col col2">';

		$this->fields->field( array( $group, $field, 'name' ) );

		echo '</div>'.
			 '<div class="col col3">';

		$this->fields->field( array( $group, $field, 'key' ), array(
			'placeholder' => sanitize_title( $key )
		) );

		echo '</div></div>';
	}
) ); ?>
