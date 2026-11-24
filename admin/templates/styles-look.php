<?php if ( $card['image'] ) : ?>

<img src="<?php echo esc_url( $card['image'] ); ?>" alt="" loading="lazy" />

<?php else :
	$look = $card['look'];
	$vars = '';

	foreach ( $look['vars'] as $var => $value )
		$vars .= "--md-look-$var: $value; ";
?>

<span class="md-style-look" style="<?php echo esc_attr( trim( $vars ) ); ?>">
	<span class="md-style-look-card">
		<span class="md-style-look-aa">Aa</span>
		<span class="md-style-look-fonts"><?php echo esc_html( $look['heading_font'] ); ?> / <?php echo esc_html( $look['body_font'] ); ?></span>
		<span class="md-style-look-button"><?php esc_html_e( 'Button', 'md' ); ?></span>
	</span>
	<span class="md-style-look-palette">
		<?php foreach ( $look['palette'] as $color ) : ?>
		<span style="background-color: <?php echo esc_attr( $color ); ?>;"></span>
		<?php endforeach; ?>
	</span>
</span>

<?php endif; ?>
