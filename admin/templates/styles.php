<div class="md-content-wrap-wide mb-single">

	<?php if ( ! empty( $notice['message'] ) ) : ?>

	<div class="notice notice-<?php echo $notice['type'] === 'error' ? 'error' : 'success'; ?> is-compact inline">
		<p><?php echo esc_html( $notice['message'] ); ?></p>
	</div>

	<?php endif; ?>

	<div class="md-styles">

		<?php foreach ( $cards as $slug => $card ) :
			$details = "md_style_details_$slug";
			$customize = admin_url( 'admin.php?page=md_settings&tab=md_colors' );

			if ( ! $card['active'] )
				$customize = add_query_arg( 'md_style', $slug, $customize );

			$preview = add_query_arg( 'md_style', $slug, home_url( '/' ) );
		?>

		<div class="md-style<?php echo $card['active'] ? ' is-active' : ''; ?>">

			<button type="button" class="md-style-image" data-md-dialog="<?php echo esc_attr( $details ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Style Details for %s', 'md' ), $card['name'] ) ); ?>">
				<?php include md_template( 'admin/styles-look', true ); ?>
			</button>

			<div class="md-style-bar">

				<h3 class="md-style-name"><?php echo esc_html( $card['name'] ); ?><?php if ( $card['active'] ) : ?> <span class="md-badge is-success"><?php esc_html_e( 'Active', 'md' ); ?></span><?php endif; ?></h3>

				<div class="md-style-actions">

					<?php if ( ! $card['active'] ) : ?>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'md_style_activate' ); ?>
						<input type="hidden" name="action" value="md_style_activate" />
						<input type="hidden" name="md_style" value="<?php echo esc_attr( $slug ); ?>" />
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Activate', 'md' ); ?></button>
					</form>

					<?php endif; ?>

					<a href="<?php echo esc_url( $customize ); ?>" class="button"><?php esc_html_e( 'Customize', 'md' ); ?></a>

				</div>

			</div>

			<dialog id="<?php echo esc_attr( $details ); ?>" class="md-style-details" aria-labelledby="<?php echo esc_attr( "{$details}_title" ); ?>">

				<div class="md-style-details-image">
					<?php include md_template( 'admin/styles-look', true ); ?>
				</div>

				<div class="md-style-details-info">

					<h2 id="<?php echo esc_attr( "{$details}_title" ); ?>"><?php echo esc_html( $card['name'] ); ?><?php if ( $card['version'] ) : ?> <span class="md-style-version"><?php echo esc_html( sprintf( __( 'Version %s', 'md' ), $card['version'] ) ); ?></span><?php endif; ?></h2>

					<?php if ( $card['author'] ) : ?>
					<p class="md-style-author"><?php echo wp_kses_post( sprintf( __( 'By %s', 'md' ), $card['author_uri'] ? '<a href="' . esc_url( $card['author_uri'] ) . '" target="_blank">' . esc_html( $card['author'] ) . '</a>' : esc_html( $card['author'] ) ) ); ?></p>
					<?php endif; ?>

					<?php if ( $card['description'] ) : ?>
					<p><?php echo esc_html( $card['description'] ); ?></p>
					<?php endif; ?>

					<ul class="md-detail-list">

						<?php if ( $card['includes'] ) : ?>
						<li><b><?php esc_html_e( 'Includes', 'md' ); ?></b> <?php echo esc_html( implode( ', ', $card['includes'] ) ); ?></li>
						<?php endif; ?>

						<?php if ( $card['requires_md'] ) : ?>
						<li><b><?php esc_html_e( 'Requires', 'md' ); ?></b> <?php echo esc_html( sprintf( __( 'MD %s', 'md' ), $card['requires_md'] ) ); ?></li>
						<?php endif; ?>

						<?php if ( $card['tags'] ) : ?>
						<li><b><?php esc_html_e( 'Tags', 'md' ); ?></b> <?php echo esc_html( implode( ', ', $card['tags'] ) ); ?></li>
						<?php endif; ?>

						<li><b><?php esc_html_e( 'Your edits', 'md' ); ?></b> <?php $card['edits'] ? esc_html_e( 'Saved', 'md' ) : esc_html_e( 'None', 'md' ); ?></li>

					</ul>

					<div class="md-style-details-actions">

						<a href="<?php echo esc_url( $customize ); ?>" class="button button-primary"><?php esc_html_e( 'Customize', 'md' ); ?></a>

						<?php if ( ! $card['active'] ) : ?>
						<a href="<?php echo esc_url( $preview ); ?>" class="button" target="_blank"><?php esc_html_e( 'Preview', 'md' ); ?></a>
						<?php endif; ?>

						<?php if ( $card['edits'] ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-md-confirm="<?php echo esc_attr( sprintf( __( 'Clear your edits to %s? It goes back to its own values.', 'md' ), $card['name'] ) ); ?>">
							<?php wp_nonce_field( 'md_style_reset' ); ?>
							<input type="hidden" name="action" value="md_style_reset" />
							<input type="hidden" name="md_style" value="<?php echo esc_attr( $slug ); ?>" />
							<button type="submit" class="button"><?php esc_html_e( 'Reset', 'md' ); ?></button>
						</form>
						<?php endif; ?>

						<?php if ( ! $card['active'] && $slug !== 'default' ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-md-confirm="<?php echo esc_attr( sprintf( __( 'Delete %s and your edits to it? This can\'t be undone.', 'md' ), $card['name'] ) ); ?>">
							<?php wp_nonce_field( 'md_style_delete' ); ?>
							<input type="hidden" name="action" value="md_style_delete" />
							<input type="hidden" name="md_style" value="<?php echo esc_attr( $slug ); ?>" />
							<button type="submit" class="button-link md-style-delete"><?php esc_html_e( 'Delete', 'md' ); ?></button>
						</form>
						<?php endif; ?>

					</div>

				</div>

				<form method="dialog" class="md-style-details-close">
					<button type="submit" class="button-link" aria-label="<?php esc_attr_e( 'Close', 'md' ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
				</form>

			</dialog>

		</div>

		<?php endforeach; ?>

	</div>

</div>
