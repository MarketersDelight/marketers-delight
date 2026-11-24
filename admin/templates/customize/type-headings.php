<?php
	$label = __( 'Inherit from body', 'md' );
	$font_label = $label;
	$weight_label = $label;
	$huge_label = __( 'Inherit from <h1>', 'md' );

	if ( ! empty( $own['h1']['font_family'] ) ) {
		$families = explode( ',', $own['h1']['font_family'] );
		$font_label = trim( $families[0], " '\"" );
	}

	if ( ! empty( $own['h1']['font_weight'] ) )
		$weight_label = $own['h1']['font_weight'];
?>

<div>
	<h4><?php echo __( 'Heading (h1)', 'md' ); ?></h4>

	<?php $this->fields->typography( 'h1', array(
		'font_size' => array(
			'desktop' => $defaults['h1']['font_size']['desktop']
		),
		'line_height' => array(
			'desktop' => $defaults['h1']['line_height']['desktop']
		),
		'font_family' => array( 'placeholder' => $font_label ),
		'font_weight' => array( 'empty_label' => $weight_label ),
		'letters' => array( 'spacing' => $own['h1']['letter_spacing'] ?? '', 'case' => __( 'Normal', 'md' ) )
	) ); ?>
</div>

<div>
	<h4><?php echo __( 'Huge', 'md' ); ?></h4>

	<?php $this->fields->typography( 'huge', array(
		'font_size' => array(
			'desktop' => $defaults['huge']['font_size']['desktop']
		),
		'line_height' => array(
			'desktop' => $defaults['huge']['line_height']['desktop']
		),
		'font_family' => array( 'placeholder' => $huge_label ),
		'font_weight' => array( 'empty_label' => $huge_label ),
		'letters' => array(
			'spacing' => $values['typography']['h1']['letter_spacing'] ?? '',
			'case' => $huge_label
		)
	) ); ?>
</div>
