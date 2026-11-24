<?php foreach ( array( 'h2', 'h3', 'h4', 'h5', 'h6' ) as $h ) :
	$label = __( 'Inherit from <h1>', 'md' );
	$font_label = $label;
	$weight_label = $label;

	if ( ! empty( $own[$h]['font_family'] ) ) {
		$families = explode( ',', $own[$h]['font_family'] );
		$font_label = trim( $families[0], " '\"" );
	}

	if ( ! empty( $own[$h]['font_weight'] ) )
		$weight_label = $own[$h]['font_weight'];
?>

<div>
	<h4><?php echo sprintf( __( 'Heading (%s)', 'md' ), $h ); ?></h4>

	<?php $this->fields->typography( $h, array(
		'font_size' => array(
			'desktop' => $defaults[$h]['font_size']['desktop']
		),
		'line_height' => array(
			'desktop' => $defaults[$h]['line_height']['desktop']
		),
		'font_family' => array( 'placeholder' => $font_label ),
		'font_weight' => array( 'empty_label' => $weight_label ),
		'letters' => array(
			'spacing' => $values['typography']['h1']['letter_spacing'] ?? '',
			'case' => $label
		)
	) ); ?>
</div>

<?php endforeach; ?>
