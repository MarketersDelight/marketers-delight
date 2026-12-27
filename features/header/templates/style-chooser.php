<?php if ( count( $choices ) === 1 ) : ?>

<div class="header-style-chooser">
	<button type="button" class="trigger md-style-toggle" data-md-palette-toggle data-md-label-light="<?php esc_attr_e( 'Switch to dark', 'md' ); ?>" data-md-label-dark="<?php esc_attr_e( 'Switch to light', 'md' ); ?>" aria-label="<?php esc_attr_e( 'Switch between light and dark', 'md' ); ?>" title="<?php esc_attr_e( 'Switch between light and dark', 'md' ); ?>">
		<span class="md-when-light"><?php echo md_icon( 'sun', array( 'classes' => 'trigger-icon' ) ); ?></span>
		<span class="md-when-dark"><?php echo md_icon( 'moon', array( 'classes' => 'trigger-icon' ) ); ?></span>
	</button>
</div>

<?php else : ?>

<div<?php echo $trigger_only ? '' : ' id="' . esc_attr( $wrap_id ) . '"'; ?> class="header-style-chooser <?php echo $trigger_only ? 'md-style-chooser-trigger' : 'md-style-chooser'; ?>">

	<button type="button" class="trigger toggle md-style-chooser-button" data-toggle="md-style-chooser"<?php echo $trigger_only ? ' data-toggle-target="#' . esc_attr( $wrap_id ) . '"' : ''; ?> aria-haspopup="true" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>" title="<?php echo esc_attr( $label ); ?>">
		<?php echo md_icon( 'drop', array( 'classes' => 'trigger-icon' ) ); ?>
		<?php if ( $show_name ) : ?>
		<span class="trigger-text md-style-current"><?php echo esc_html( $data['name'] ); ?></span>
		<?php else : ?>
		<span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
		<?php endif; ?>
	</button>

	<?php if ( ! $trigger_only ) : ?>
	<div id="<?php echo esc_attr( $id ); ?>" class="md-style-menu" role="menu" aria-label="<?php echo esc_attr( $label ); ?>">

		<span class="md-style-menu-label" aria-hidden="true"><?php echo esc_html( $label ); ?></span>

		<?php foreach ( $choices as $slug => $name ) : ?>
		<button type="button" class="md-style-menu-item" role="menuitemradio" aria-checked="<?php echo $slug === $data['default'] ? 'true' : 'false'; ?>" data-md-style-pick="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?></button>
		<?php endforeach; ?>

		<?php if ( $palettes ) : ?>
		<span class="md-style-menu-divider" role="separator"></span>
		<div class="md-style-menu-palettes" role="group" aria-label="<?php esc_attr_e( 'Light and dark', 'md' ); ?>">
			<button type="button" class="md-style-menu-item" role="menuitemradio" aria-checked="false" data-md-scheme-pick="light" title="<?php esc_attr_e( 'Light', 'md' ); ?>"><?php echo md_icon( 'sun' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Light', 'md' ); ?></span></button>
			<button type="button" class="md-style-menu-item" role="menuitemradio" aria-checked="false" data-md-scheme-pick="dark" title="<?php esc_attr_e( 'Dark', 'md' ); ?>"><?php echo md_icon( 'moon' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Dark', 'md' ); ?></span></button>
		</div>
		<?php endif; ?>

	</div>
	<?php endif; ?>

</div>

<?php endif; ?>
