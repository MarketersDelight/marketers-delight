<div class="md-content-wrap-wide mb-single">

	<?php if ( ! empty( $notice['message'] ) ) : ?>

	<div class="notice notice-<?php echo $notice['type'] === 'error' ? 'error' : 'success'; ?> is-compact inline">
		<p><?php echo esc_html( $notice['message'] ); ?></p>
	</div>

	<?php endif;

	if ( $installer )
		md_admin::installer( $installer ); ?>

	<div class="md-styles">

	<h2 class="md-dashboard-title"><?php esc_html_e( 'Your styles', 'md' ); ?></h2>

	<div class="theme-browser rendered">
		<div class="themes wp-clearfix">

		<?php foreach ( $cards as $slug => $card ) : ?>

			<div class="theme<?php echo $card['default'] ? ' active' : ''; ?>" data-md-overlay="<?php echo esc_attr( $card['details'] ); ?>">

				<div class="theme-screenshot">
					<?php if ( $card['active'] && ! $card['default'] ) : ?>
					<span class="md-style-state"><?php esc_html_e( 'Active', 'md' ); ?></span>
					<?php endif; ?>
					<?php include md_template( 'admin/styles-look', true ); ?>
				</div>

				<button type="button" class="more-details" aria-controls="<?php echo esc_attr( $card['details'] ); ?>"><?php esc_html_e( 'Style Details', 'md' ); ?></button>

				<div class="theme-id-container">

					<h2 class="theme-name"><?php if ( $card['default'] ) : ?><span><?php esc_html_e( 'Default:', 'md' ); ?></span> <?php endif; ?><?php echo esc_html( $card['name'] ); ?></h2>

					<div class="theme-actions">

						<?php if ( $card['default'] ) : ?>
						<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact button-primary"><?php esc_html_e( 'Edit', 'md' ); ?></a>
						<?php elseif ( $card['active'] ) : ?>
						<a href="<?php echo esc_url( $card['deactivate'] ); ?>" class="button button-compact md-style-deactivate"><?php esc_html_e( 'Deactivate', 'md' ); ?></a>
						<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact"><?php esc_html_e( 'Edit', 'md' ); ?></a>
						<a href="<?php echo esc_url( $card['make_default'] ); ?>" class="button button-compact button-primary"><?php esc_html_e( 'Make Default', 'md' ); ?></a>
						<?php else : ?>
						<a href="<?php echo esc_url( $card['activate'] ); ?>" class="button button-compact activate"><?php esc_html_e( 'Activate', 'md' ); ?></a>
						<a href="<?php echo esc_url( $card['preview'] ); ?>" class="button button-compact button-primary" target="_blank"><?php esc_html_e( 'Preview', 'md' ); ?></a>
						<?php endif; ?>

					</div>

				</div>

			</div>

		<?php endforeach; ?>

		</div>
	</div>

	<?php if ( $more ) : ?>

	<h2 class="md-dashboard-title"><?php esc_html_e( 'More styles', 'md' ); ?></h2>

	<?php if ( ! md_has_license_key() ) : ?>
	<div class="md-dropins-upsell"><p><strong><?php esc_html_e( 'Get every style with MD Pro.', 'md' ); ?></strong> <?php esc_html_e( 'Install them here, then preview, activate or make one your default.', 'md' ); ?></p><a href="<?php echo esc_url( MD_THEME_UPDATER_URL . '/pricing/' ); ?>" class="button" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See MD Pro', 'md' ); ?></a></div>
	<?php endif; ?>

	<div class="theme-browser rendered">
		<div class="themes wp-clearfix">

		<?php foreach ( $more as $slug => $style ) : ?>

			<div class="theme md-style-locked">

				<div class="theme-screenshot">
					<?php if ( $style['image'] ) : ?>
					<img src="<?php echo esc_url( $style['image'] ); ?>" alt="" />
					<?php endif; ?>
				</div>

				<div class="theme-id-container">

					<h2 class="theme-name"><?php echo esc_html( $style['name'] ); ?> <span class="md-badge"><?php esc_html_e( 'Pro', 'md' ); ?></span></h2>

					<?php if ( $style['url'] ) : ?>
					<div class="theme-actions">
						<a href="<?php echo esc_url( $style['url'] ); ?>" class="button button-compact button-primary" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Unlock with Pro', 'md' ); ?></a>
					</div>
					<?php endif; ?>

				</div>

			</div>

		<?php endforeach; ?>

		</div>
	</div>

	<?php endif; ?>

	<?php foreach ( $cards as $slug => $card ) : ?>

		<div id="<?php echo esc_attr( $card['details'] ); ?>" class="theme-overlay<?php echo $card['default'] ? ' active' : ''; ?>" role="dialog" aria-label="<?php esc_attr_e( 'Style Details', 'md' ); ?>" hidden>
			<div class="theme-backdrop"></div>
			<div class="theme-wrap wp-clearfix" role="document" tabindex="-1">

				<div class="theme-header">
					<button type="button" class="close dashicons dashicons-no"><span class="screen-reader-text"><?php esc_html_e( 'Close details dialog', 'md' ); ?></span></button>
				</div>

				<div class="theme-about wp-clearfix">

					<div class="theme-screenshots">
						<div class="screenshot"><?php include md_template( 'admin/styles-look', true ); ?></div>
					</div>

					<div class="theme-info">

						<?php if ( $card['default'] ) : ?>
						<span class="current-label"><?php esc_html_e( 'Default Style', 'md' ); ?></span>
						<?php elseif ( $card['active'] ) : ?>
						<span class="current-label"><?php esc_html_e( 'Active Style', 'md' ); ?></span>
						<?php endif; ?>

						<h2 class="theme-name"><?php if ( $card['uri'] ) : ?><a href="<?php echo esc_url( $card['uri'] ); ?>" target="_blank"><?php echo esc_html( $card['name'] ); ?></a><?php else : ?><?php echo esc_html( $card['name'] ); ?><?php endif; ?><?php if ( $card['version'] ) : ?><span class="theme-version"><?php echo esc_html( sprintf( __( 'Version: %s', 'md' ), $card['version'] ) ); ?></span><?php endif; ?></h2>

						<?php if ( $card['author'] ) : ?>
						<p class="theme-author"><?php echo wp_kses_post( sprintf( __( 'By %s', 'md' ), $card['author_uri'] ? '<a href="' . esc_url( $card['author_uri'] ) . '" target="_blank">' . esc_html( $card['author'] ) . '</a>' : esc_html( $card['author'] ) ) ); ?></p>
						<?php endif; ?>

						<?php if ( $card['description'] ) : ?>
						<p class="theme-description"><?php echo esc_html( $card['description'] ); ?></p>
						<?php endif; ?>

						<dl class="md-style-meta">
							<?php if ( $card['palettes'] ) : ?>
							<dt><?php esc_html_e( 'Palettes', 'md' ); ?></dt>
							<dd>
								<a href="<?php echo esc_url( $card['palettes']['main'] ); ?>" class="button button-compact" target="_blank"><?php esc_html_e( 'Preview main', 'md' ); ?></a>
								<a href="<?php echo esc_url( $card['palettes']['alternate'] ); ?>" class="button button-compact" target="_blank"><?php esc_html_e( 'Preview alternate', 'md' ); ?></a>
							</dd>
							<?php endif; ?>
							<?php if ( $card['includes'] ) : ?>
							<dt><?php esc_html_e( 'Includes', 'md' ); ?></dt>
							<dd><?php echo esc_html( implode( ', ', $card['includes'] ) ); ?></dd>
							<?php endif; ?>
							<?php if ( $card['requires_md'] ) : ?>
							<dt><?php esc_html_e( 'Requires', 'md' ); ?></dt>
							<dd><?php echo esc_html( sprintf( __( 'MD %s', 'md' ), $card['requires_md'] ) ); ?></dd>
							<?php endif; ?>
							<?php if ( $card['tags'] ) : ?>
							<dt><?php esc_html_e( 'Tags', 'md' ); ?></dt>
							<dd><?php echo esc_html( implode( ', ', $card['tags'] ) ); ?></dd>
							<?php endif; ?>
							<dt><?php esc_html_e( 'Your edits', 'md' ); ?></dt>
							<dd><?php $card['edits'] ? esc_html_e( 'Saved', 'md' ) : esc_html_e( 'None', 'md' ); ?></dd>
						</dl>

					</div>

				</div>

				<div class="theme-actions">

					<?php if ( $card['default'] ) : ?>
					<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact button-primary"><?php esc_html_e( 'Edit', 'md' ); ?></a>
					<?php elseif ( $card['active'] ) : ?>
					<a href="<?php echo esc_url( $card['make_default'] ); ?>" class="button button-compact button-primary"><?php esc_html_e( 'Make Default', 'md' ); ?></a>
					<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact"><?php esc_html_e( 'Edit', 'md' ); ?></a>
					<a href="<?php echo esc_url( $card['preview'] ); ?>" class="button button-compact" target="_blank"><?php esc_html_e( 'Preview', 'md' ); ?></a>
					<a href="<?php echo esc_url( $card['deactivate'] ); ?>" class="button button-compact md-style-deactivate"><?php esc_html_e( 'Deactivate', 'md' ); ?></a>
					<?php else : ?>
					<a href="<?php echo esc_url( $card['preview'] ); ?>" class="button button-compact button-primary" target="_blank"><?php esc_html_e( 'Preview', 'md' ); ?></a>
					<a href="<?php echo esc_url( $card['activate'] ); ?>" class="button button-compact activate"><?php esc_html_e( 'Activate', 'md' ); ?></a>
					<a href="<?php echo esc_url( $card['make_default'] ); ?>" class="button button-compact"><?php esc_html_e( 'Make Default', 'md' ); ?></a>
					<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact"><?php esc_html_e( 'Edit', 'md' ); ?></a>
					<?php endif; ?>

					<?php if ( $card['edits'] ) : ?>
					<a href="<?php echo esc_url( $card['reset'] ); ?>" class="button button-compact" data-md-confirm="<?php echo esc_attr( $card['reset_confirm'] ); ?>"><?php esc_html_e( 'Reset', 'md' ); ?></a>
					<?php endif; ?>

					<?php if ( ! $card['active'] && $slug !== 'default' ) : ?>
					<a href="<?php echo esc_url( $card['delete'] ); ?>" class="button button-compact delete-theme" data-md-confirm="<?php echo esc_attr( $card['delete_confirm'] ); ?>"><?php esc_html_e( 'Delete', 'md' ); ?></a>
					<?php endif; ?>

				</div>

			</div>
		</div>

	<?php endforeach; ?>

	</div>

</div>
