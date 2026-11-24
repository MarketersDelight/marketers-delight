<div>
	<h4><?php echo __( 'Site Title', 'md' ); ?></h4>

	<div class="mb-single">
		<?php $this->fields->field( array( 'site_title', 'color' ), array(
			'default' => $values['colors']['header']['text_color'],
			'fallback_label' => __( 'Header Text', 'md' )
		) ); ?>
	</div>

	<?php $this->fields->typography( 'site_title', array(
		'font_size' => array(
			'desktop' => $defaults['logo']['site_title']['font_size']['desktop']
		),
		'line_height' => array(
			'desktop' => $defaults['logo']['site_title']['line_height']['desktop']
		)
	) ); ?>
</div>

<div>
	<h4><?php echo __( 'Site Tagline', 'md' ); ?></h4>

	<div class="mb-single">
		<?php $this->fields->field( array( 'site_tagline', 'color' ), array(
			'default' => $values['colors']['site']['muted_text_color'],
			'fallback_label' => __( 'Site Muted Text', 'md' )
		) ); ?>
	</div>

	<?php $this->fields->typography( 'site_tagline' ); ?>
</div>
