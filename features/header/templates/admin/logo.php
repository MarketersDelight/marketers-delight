<div class="md-content-wrap md-header-logo<?php echo ! empty( $values['logo']['logo_html_display']['enable'] ) ? ' md-has-logo-html' : ''; ?>">

	<?php $this->fields->devices(); ?>

	<h2 class="md-title"><?php echo __( 'Logo', 'md' ); ?></h2>

	<p><?php echo __( 'Your logo is the same in every style. Its width is set per style.', 'md' ); ?></p>

	<hr class="mb-single" />

	<div class="columns-2 columns-single mb-single">
		<div class="col">
			<?php $this->fields->field( 'logo', array(
				'height' => '200px'
			) ); ?>
		</div>
		<div class="col">
			<?php $this->fields->field( 'logo_alt', array(
				'height' => '200px',
				'description' => __( 'Shown on dark backgrounds, like a full-width header cover.', 'md' )
			) ); ?>
		</div>
	</div>

	<div class="columns-2 columns-single mb-single">
		<div class="col">
			<?php foreach ( array( 'desktop', 'mobile' ) as $device ) : ?>
				<div class="md-<?php echo $device; ?>">
					<?php $this->fields->field( array( 'logo_width', $device ) ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="col">
			<?php $this->fields->field( 'logo_html_display' ); ?>
		</div>
	</div>

	<div class="md-header-logo-html mb-single">
		<?php $this->fields->field( 'logo_html', array(
			'rows' => 8,
			'description' => sprintf( __( '<b>Tip:</b> Use custom HTML here, including <a href="%s" target="_blank">MD helper classes</a>.', 'md' ), 'https://marketersdelight.com/style-guide/' )
		) ); ?>
	</div>

	<div class="columns-2 columns-single mb-single">
		<div class="col">
			<?php $this->fields->field( array( 'site_title', 'text' ), array(
				'placeholder' => get_bloginfo( 'name' )
			) ); ?>
		</div>
		<div class="col">
			<?php $this->fields->field( array( 'site_tagline', 'text' ), array(
				'placeholder' => get_bloginfo( 'description' )
			) ); ?>
		</div>
	</div>

</div>
