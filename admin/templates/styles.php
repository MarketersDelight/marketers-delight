<div class="md-content-wrap-wide mb-single">

	<?php if ( ! empty( $notice['message'] ) ) : ?>

	<div class="notice notice-<?php echo $notice['type'] === 'error' ? 'error' : 'success'; ?> is-compact inline">
		<p><?php echo esc_html( $notice['message'] ); ?></p>
	</div>

	<?php endif;

	if ( $installer )
		md_admin::installer( $installer ); ?>

	<div class="md-styles">

	<div class="theme-browser rendered">
		<div class="themes wp-clearfix">

		<?php foreach ( $cards as $slug => $card ) : ?>

			<div class="theme<?php echo $card['active'] ? ' active' : ''; ?>" data-md-overlay="<?php echo esc_attr( $card['details'] ); ?>">

				<div class="theme-screenshot">
					<?php include md_template( 'admin/styles-look', true ); ?>
				</div>

				<button type="button" class="more-details" aria-controls="<?php echo esc_attr( $card['details'] ); ?>"><?php esc_html_e( 'Style Details', 'md' ); ?></button>

				<div class="theme-id-container">

					<h2 class="theme-name"><?php if ( $card['active'] ) : ?><span><?php esc_html_e( 'Active:', 'md' ); ?></span> <?php endif; ?><?php echo esc_html( $card['name'] ); ?></h2>

					<div class="theme-actions">

						<?php if ( ! $card['active'] ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'md_style_activate' ); ?>
							<input type="hidden" name="action" value="md_style_activate" />
							<input type="hidden" name="md_style" value="<?php echo esc_attr( $slug ); ?>" />
							<button type="submit" class="button button-compact activate"><?php esc_html_e( 'Activate', 'md' ); ?></button>
						</form>
						<?php endif; ?>

						<?php if ( $card['active'] ) : ?>
						<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact button-primary"><?php esc_html_e( 'Edit', 'md' ); ?></a>
						<?php else : ?>
						<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact"><?php esc_html_e( 'Edit', 'md' ); ?></a>
						<a href="<?php echo esc_url( $card['preview'] ); ?>" class="button button-compact button-primary" target="_blank"><?php esc_html_e( 'Live Preview', 'md' ); ?></a>
						<?php endif; ?>

					</div>

				</div>

			</div>

		<?php endforeach; ?>

		</div>
	</div>

	<?php foreach ( $cards as $slug => $card ) : ?>

		<div id="<?php echo esc_attr( $card['details'] ); ?>" class="theme-overlay<?php echo $card['active'] ? ' active' : ''; ?>" role="dialog" aria-label="<?php esc_attr_e( 'Style Details', 'md' ); ?>" hidden>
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

						<?php if ( $card['active'] ) : ?>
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

					<?php if ( ! $card['active'] ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'md_style_activate' ); ?>
						<input type="hidden" name="action" value="md_style_activate" />
						<input type="hidden" name="md_style" value="<?php echo esc_attr( $slug ); ?>" />
						<button type="submit" class="button button-compact activate"><?php esc_html_e( 'Activate', 'md' ); ?></button>
					</form>

					<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact"><?php esc_html_e( 'Edit', 'md' ); ?></a>
					<a href="<?php echo esc_url( $card['preview'] ); ?>" class="button button-compact button-primary" target="_blank"><?php esc_html_e( 'Live Preview', 'md' ); ?></a>
					<?php else : ?>
					<a href="<?php echo esc_url( $card['edit'] ); ?>" class="button button-compact button-primary"><?php esc_html_e( 'Edit', 'md' ); ?></a>
					<?php endif; ?>

					<?php if ( $card['edits'] ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-md-confirm="<?php echo esc_attr( sprintf( __( 'Clear your edits to %s? It goes back to its own values.', 'md' ), $card['name'] ) ); ?>">
						<?php wp_nonce_field( 'md_style_reset' ); ?>
						<input type="hidden" name="action" value="md_style_reset" />
						<input type="hidden" name="md_style" value="<?php echo esc_attr( $slug ); ?>" />
						<button type="submit" class="button button-compact"><?php esc_html_e( 'Reset', 'md' ); ?></button>
					</form>
					<?php endif; ?>

					<?php if ( ! $card['active'] && $slug !== 'default' ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-md-confirm="<?php echo esc_attr( sprintf( __( 'Delete %s and your edits to it? This can\'t be undone.', 'md' ), $card['name'] ) ); ?>">
						<?php wp_nonce_field( 'md_style_delete' ); ?>
						<input type="hidden" name="action" value="md_style_delete" />
						<input type="hidden" name="md_style" value="<?php echo esc_attr( $slug ); ?>" />
						<button type="submit" class="button button-compact delete-theme"><?php esc_html_e( 'Delete', 'md' ); ?></button>
					</form>
					<?php endif; ?>

				</div>

			</div>
		</div>

	<?php endforeach; ?>

	</div>

</div>
