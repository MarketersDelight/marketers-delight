<?php
	$groups = array(
		array(
			'label' => __( 'Surfaces', 'md' ),
			'description' => __( 'Backgrounds, from the page out to cards.', 'md' ),
			'keys' => array( 'background', 'surface', 'card' )
		),
		array(
			'label' => __( 'Brand', 'md' ),
			'description' => __( 'Your accent colors.', 'md' ),
			'keys' => array( 'primary', 'secondary', 'button', 'tertiary', 'highlight' )
		),
		array(
			'label' => __( 'Text', 'md' ),
			'description' => __( 'Colors for words.', 'md' ),
			'keys' => array( 'text-main', 'text-secondary', 'white' )
		),
		array(
			'label' => __( 'Lines', 'md' ),
			'description' => __( 'Borders and dividers.', 'md' ),
			'keys' => array( 'divider' )
		)
	);

	$grouped = array();

	foreach ( $groups as $group )
		$grouped = array_merge( $grouped, $group['keys'] );

	$other = array_diff( array_keys( $palette ), $grouped );

	if ( $other )
		$groups[] = array(
			'label' => __( 'More', 'md' ),
			'description' => '',
			'keys' => $other
		);
?>

<div class="md-setting-rows">

<div class="md-palette-sets<?php echo $alternate ? ' has-alternate' : ''; ?>">

	<div class="md-palette-actions">
		<span class="md-palette-fill">
			<button type="button" class="button button-compact" data-md-palette-fill="<?php echo esc_attr( wp_json_encode( $fills['copy'] ) ); ?>"><?php esc_html_e( 'Copy Palette', 'md' ); ?></button>
			<button type="button" class="button button-compact button-primary" data-md-palette-fill="<?php echo esc_attr( wp_json_encode( $fills['draft'] ) ); ?>"><?php esc_html_e( 'Suggest a Draft', 'md' ); ?></button>
		</span>
		<button type="button" class="button button-compact" data-md-palette-swap data-md-swap-text="<?php echo esc_attr( $actions['swap_after'] ); ?>"><?php echo esc_html( $actions['swap'] ); ?></button>
		<button type="button" class="button-link button-link-delete" data-md-palette-remove="<?php echo esc_attr( $remove ); ?>" data-md-swap-text="<?php echo esc_attr( $actions['remove_after'] ); ?>"><?php echo esc_html( $actions['remove'] ); ?></button>
	</div>

	<?php foreach ( $views as $view => $view_defaults ) : ?>

	<div class="md-palette-set" data-md-palette="<?php echo esc_attr( $view ); ?>">

		<?php if ( $view === 'alternate' ) : ?>

		<p class="md-palette-start"><?php echo esc_html( $start ); ?></p>

		<?php endif; ?>

		<div class="md-palette-colors">

		<?php foreach ( $groups as $group ) : ?>

		<div class="md-setting-section">

		<?php $this->fields->setting_group( $group['label'], $group['description'] ); ?>

		<div class="md-palette-grid">

			<?php foreach ( $group['keys'] as $color_key ) :
				if ( ! isset( $palette[$color_key] ) )
					continue;
			?>

			<div class="md-palette-item" data-md-color-key="<?php echo esc_attr( $color_key ); ?>">
				<?php $this->fields->field( array( $view, $color_key, 'hex' ), array(
					'hex_only' => true,
					'label' => $palette[$color_key]['name'],
					'default' => $view_defaults[$color_key],
					'preview' => false
				) ); ?>
			</div>

			<?php endforeach; ?>

		</div>

		</div>

		<?php endforeach; ?>

		</div>

		<?php if ( $view === 'alternate' ) : ?>

		<?php if ( $hex_roles ) : ?>
		<p class="md-palette-hex-note"><?php echo esc_html( $hex_note ); ?></p>
		<?php endif; ?>

		<?php endif; ?>

	</div>

	<?php endforeach; ?>

</div>

<?php $this->fields->field( 'custom', array(
	'button_text' => __( 'Add Color', 'md' ),
	'wrap_classes' => 'md-custom-colors',
	'callback' => function( $group, $field ) {
		$color = md_setting( array( 'colors', $group, $field ) );
		$key = ! empty( $color['key'] ) ? $color['key'] : ( ! empty( $color['name'] ) ? $color['name'] : '' );

		echo '<div class="md-custom-color-row columns-3 columns-25-50-25 columns-half">'.
			 '<div class="col col1">';

		$this->fields->field( array( $group, $field, 'hex' ), array(
			'hex_only' => true
		) );

		echo '</div>'.
			 '<div class="col col2">';

		$this->fields->field( array( $group, $field, 'name' ) );

		echo '</div>'.
			 '<div class="col col3">';

		$this->fields->field( array( $group, $field, 'key' ), array(
			'placeholder' => sanitize_title( $key )
		) );

		echo '</div></div>';
	}
) ); ?>

</div>
