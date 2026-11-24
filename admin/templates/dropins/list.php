<div class="md-dropins md-content-wrap-wide">

	<?php

	echo md_dropins::notice();

	if ( $table->status === 'all' )
		echo md_dropins::upsell();

	if ( current_user_can( 'upload_plugins' ) ) : ?>

	<?php md_admin::installer( $installer ); ?>

	<?php elseif ( is_multisite() ) : ?>

	<p class="md-dropins-network-intro"><?php esc_html_e( 'Your network admin installs, updates and deletes Drop-ins. Turn on the ones you want for this site.', 'md' ); ?></p>

	<?php endif;

	if ( $table->status === 'more' ) : ?>

	<p class="md-dropins-more-intro"><?php esc_html_e( 'These Drop-ins come with MD Pro. Upgrade and they move to Available, ready to install from here.', 'md' ); ?></p>

	<?php endif; ?>

	<form method="post" id="bulk-action-form" action="<?php echo esc_url( md_dropins::url() ); ?>">

		<input type="hidden" name="page" value="md_dropins" />

		<input type="hidden" name="dropin_status" value="<?php echo esc_attr( $table->status ); ?>" />

		<?php $table->display(); ?>

	</form>

</div>
