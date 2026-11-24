<div id="<?php echo esc_attr( $installer['id'] ); ?>" class="md-installer" data-installer="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" hidden>

	<div class="md-installer-box">

		<p class="description md-installer-help"><?php echo esc_html( $installer['help'] ); ?></p>

		<form method="post" enctype="multipart/form-data" class="wp-upload-form md-installer-form">

			<label class="screen-reader-text" for="<?php echo esc_attr( $installer['id'] ); ?>_files"><?php echo esc_html( $installer['label'] ); ?></label>

			<input type="file" id="<?php echo esc_attr( $installer['id'] ); ?>_files" name="files[]" accept="<?php echo esc_attr( $installer['accept'] ); ?>" multiple />

			<input type="submit" class="button" value="<?php esc_attr_e( 'Install Now', 'md' ); ?>" disabled />

		</form>

	</div>

	<div class="md-installer-results" hidden>

		<p class="md-installer-results-actions" hidden>
			<a class="md-installer-refresh" href="<?php echo esc_url( $installer['list_url'] ); ?>" hidden><?php esc_html_e( 'Show them in the list', 'md' ); ?></a>
			<button type="button" class="button button-primary md-installer-replace-all" hidden></button>
		</p>

		<table class="widefat">
			<thead>
				<tr>
					<th><?php echo esc_html( $installer['column'] ); ?></th>
					<th><?php esc_html_e( 'Current', 'md' ); ?></th>
					<th><?php esc_html_e( 'Uploaded', 'md' ); ?></th>
					<th><?php esc_html_e( 'Requires MD', 'md' ); ?></th>
					<th><?php esc_html_e( 'Status', 'md' ); ?></th>
				</tr>
			</thead>
			<tbody aria-live="polite"></tbody>
		</table>

	</div>

</div>
