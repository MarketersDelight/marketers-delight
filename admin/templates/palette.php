<?php
	$groups = array(
		array(
			'label' => __( 'Surfaces', 'md' ),
			'description' => __( 'Backgrounds, from the page out to cards.', 'md' ),
			'keys' => array( 'background', 'surface', 'card' )
		),
		array(
			'label' => __( 'Brand', 'md' ),
			'description' => __( 'Your accent colors.', 'md' ),
			'keys' => array( 'primary', 'secondary', 'button', 'tertiary', 'highlight' )
		),
		array(
			'label' => __( 'Text', 'md' ),
			'description' => __( 'Colors for words.', 'md' ),
			'keys' => array( 'text-main', 'text-secondary', 'white' )
		),
		array(
			'label' => __( 'Lines', 'md' ),
			'description' => __( 'Borders and dividers.', 'md' ),
			'keys' => array( 'divider' )
		)
	);

	$grouped = array();

	foreach ( $groups as $group )
		$grouped = array_merge( $grouped, $group['keys'] );

	$other = array_diff( array_keys( $palette ), $grouped );

	if ( $other )
		$groups[] = array(
			'label' => __( 'More', 'md' ),
			'description' => '',
			'keys' => $other
		);
?>

<div class="md-setting-rows">

<?php foreach ( $groups as $group ) : ?>

<?php $this->fields->setting_group( $group['label'], $group['description'] ); ?>

<div class="md-palette-grid">

	<?php foreach ( $group['keys'] as $color_key ) :
		if ( ! isset( $palette[$color_key] ) )
			continue;

	?>

	<div class="md-palette-item">
		<?php $this->fields->field( array( 'palette', $color_key, 'hex' ), array(
			'hex_only' => true,
			'label' => $palette[$color_key]['name'],
			'default' => $palette_defaults[$color_key],
			'preview' => false
		) ); ?>
	</div>

	<?php endforeach; ?>

</div>

<?php endforeach; ?>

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

</div>
