<div class="md-sections md-content-wrap-wide">

	<nav class="md-sections-nav" aria-label="<?php esc_attr_e( 'Sections', 'md' ); ?>">

		<?php $group = '';

		foreach ( $sections as $key => $item ) :
			$classes = 'md-sections-item';

			if ( $key === $current )
				$classes .= ' is-current';

			if ( ! empty( $item['changed'] ) )
				$classes .= ' is-changed';
		?>

			<?php if ( $item['group'] !== $group ) : $group = $item['group']; ?>
			<span class="md-sections-group"><?php echo esc_html( $group ); ?></span>
			<?php endif; ?>

			<a href="<?php echo esc_url( add_query_arg( 'section', $key, $url ) ); ?>" class="<?php echo $classes; ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $item['label'] ); ?></a>

		<?php endforeach; ?>

	</nav>

	<section class="md-sections-pane" aria-labelledby="md_section_title">

		<header class="md-sections-head">
			<?php if ( ! empty( $section['icon'] ) ) echo md_dropin_icon_tile( $section['icon'] ); ?>
			<div class="md-sections-title">
				<h2 id="md_section_title"><?php echo esc_html( $section['label'] ); ?></h2>
				<?php if ( ! empty( $section['description'] ) ) : ?>
				<p><?php echo esc_html( $section['description'] ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $section['devices'] ) ) $this->fields->devices( false ); ?>
		</header>

		<div class="md-sections-body">
			<?php call_user_func( $section['callback'], $current, $section ); ?>
		</div>

	</section>

</div>
