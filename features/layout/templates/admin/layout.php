<div id="md_layout" class="<?php echo esc_attr( $classes ); ?>">

	<div class="col col1">

		<!-- Header -->

		<div class="md-conditional md-conditional-invert mb-single">

			<?php $this->fields->field( 'header', array(
				'label' => __( 'Header', 'md' ),
				'classes' => 'md-conditional-option',
				'options' => array(
					'remove' => __( 'Remove <b>Header</b>', 'md' )
				),
				'inherit' => array(
					'remove' => array(
						'on' => __( 'Remove <b>Header</b>', 'md' ),
						'off' => __( 'Show <b>Header</b>', 'md' )
					)
				)
			) ); ?>

			<div id="header_options" class="md-conditional-item md-conditional-1 mb-single<?php echo empty( $header['remove'] ) ? ' is-condition' : ''; ?>">

				<?php
				$this->fields->field( 'header', array(
					'options' => array(
						'logo' => __( 'Remove <b>Logo</b>', 'md' ),
					),
					'inherit' => array(
						'logo' => array(
							'on' => __( 'Remove <b>Logo</b>', 'md' ),
							'off' => __( 'Show <b>Logo</b>', 'md' )
						)
					)
				) );

				if ( ! md_setting( array( 'header', 'display', 'site_tagline' ) ) )
					$this->fields->field( 'header', array(
						'options' => array(
							'tagline' => __( 'Remove <b>Tagline</b>', 'md' )
						),
						'inherit' => array(
							'tagline' => array(
								'on' => __( 'Remove <b>Tagline</b>', 'md' ),
								'off' => __( 'Show <b>Tagline</b>', 'md' )
							)
						)
					) );

				if ( md_has_header_elements() )
					$this->fields->field( 'header', array(
						'options' => array(
							'elements' => __( 'Remove <b>Elements</b>', 'md' )
						),
						'inherit' => array(
							'elements' => array(
								'on' => __( 'Remove <b>Elements</b>', 'md' ),
								'off' => __( 'Show <b>Elements</b>', 'md' )
							)
						)
					) );

				if ( md_has_menu() ) {

					echo '<div class="md-conditional md-conditional-invert">';

					$this->fields->field( 'header', array(
						'classes' => 'md-conditional-option',
						'options' => array(
							'menu' => __( 'Remove <b>Menu</b>', 'md' )
						),
						'inherit' => array(
							'menu' => array(
								'on' => __( 'Remove <b>Menu</b>', 'md' ),
								'off' => __( 'Show <b>Menu</b>', 'md' )
							)
						)
					) );

					echo '<div class="md-conditional-item md-conditional-1' . ( empty( $header['menu'] ) ? ' is-condition' : '' ) . '">';

					$this->fields->field( 'header_menu', array(
						'empty_label' => __( 'Use default menu', 'md' ),
						'inherit' => true,
						'options' => $menus
					) );

					echo '</div></div>';

				} ?>

			</div>

		</div>

		<div class="md-conditional md-conditional-invert">

			<?php $this->fields->field( 'footer', array(
				'label' => __( 'Footer', 'md' ),
				'classes' => 'md-conditional-option',
				'options' => array(
					'remove' => __( 'Remove <b>Footer</b>', 'md' )
				),
				'inherit' => array(
					'remove' => array(
						'on' => __( 'Remove <b>Footer</b>', 'md' ),
						'off' => __( 'Show <b>Footer</b>', 'md' )
					)
				)
			) ); ?>

			<div id="footer_options" class="md-conditional-item md-conditional-1<?php echo empty( $footer['remove'] ) ? ' is-condition' : ''; ?>">
				<?php $this->fields->field( 'footer', array(
					'options' => array(
						'columns' => __( 'Remove <b>Columns</b>', 'md' )
					),
					'inherit' => array(
						'columns' => array(
							'on' => __( 'Remove <b>Columns</b>', 'md' ),
							'off' => __( 'Show <b>Columns</b>', 'md' )
						)
					)
				) ); ?>
			</div>

		</div>

	</div>

	<!-- Content -->

	<div class="col col2">

		<?php if ( $is_admin && ! $is_taxonomy ) {

		echo '<div class="mb-third">';

		$this->fields->field( 'featured_image', array(
			'empty_label' => __( 'Use default position', 'md' ),
			'inherit' => true,
			'groups' => $this->fields->data->featured_image_groups()
		) );

		echo '</div>';


		echo '<div class="mb-third">';

		do_action( 'md_hook_layout_admin_single_fields', $this->fields );

		echo '</div>';

		} ?>

		<div class="mb-third">

		<p class="md-label-wrap"><label class="md-label"><?php echo __( 'Content', 'md' ); ?></label></p>

		<?php $content_options = array(
			'remove' => __( 'Remove <b>Content Area</b>', 'md' )
		);
		$content_inherit = array(
			'remove' => array(
				'on' => __( 'Remove <b>Content Area</b>', 'md' ),
				'off' => __( 'Show <b>Content Area</b>', 'md' )
			)
		);

		if ( $is_post ) {
			$content_options['the_content'] = __( 'Remove <b>Post Content</b>', 'md' );
			$content_inherit['the_content'] = array(
				'on' => __( 'Remove <b>Post Content</b>', 'md' ),
				'off' => __( 'Show <b>Post Content</b>', 'md' )
			);
			$content_options['builder'] = __( 'Enable <b>Builder</b>', 'md' );
			$content_options['wpautop'] = __( 'Disable <strong>WP format</strong>', 'md' );
			$content_inherit['builder'] = array(
				'on' => __( 'Enable <b>Builder</b>', 'md' ),
				'off' => __( 'Disable <b>Builder</b>', 'md' )
			);
			$content_inherit['wpautop'] = array(
				'on' => __( 'Disable <strong>WP format</strong>', 'md' ),
				'off' => __( 'Enable <strong>WP format</strong>', 'md' )
			);
		}

		$this->fields->field( 'content', array(
			'options' => $content_options,
			'inherit' => $content_inherit
		) ); ?>

		<div id="content_options" class="mb-single" style="display: <?php echo empty( $content['remove'] ) ? 'block' : 'none'; ?>;">

			<?php do_action( 'md_hook_layout_content_fields', $this->fields, $context );

			$this->fields->field( 'content', array(
				'options' => array(
					'headline' => __( 'Remove <b>Page Title</b>', 'md' )
				),
				'inherit' => array(
					'headline' => array(
						'on' => __( 'Remove <b>Page Title</b>', 'md' ),
						'off' => __( 'Show <b>Page Title</b>', 'md' )
					)
				)
			) );

			if ( $post_type !== 'page' && $is_post ) {
				if ( $author_box )
					$this->fields->field( 'content', array(
						'options' => array(
							'author_box' => __( 'Remove <b>Author Box</b>', 'md' )
						)
					) );
				else
					$this->fields->field( 'content', array(
						'options' => array(
							'add_author_box' => __( 'Add <b>Author Box</b>', 'md' )
						)
					) );

				$this->fields->field( 'content', array(
					'options' => $post_nav_options
				) );
			}

			if ( $is_admin && ! $is_taxonomy && $settings_post_type !== 'author' )
				$this->fields->field( 'content', array(
					'options' => array(
						'add_author_box' => __( 'Add <b>Author Box</b>', 'md' ),
						'post_nav' => __( 'Remove <b>Post Nav</b>', 'md' )
					)
				) );

			$box_style = array(
				'options' => array(
					'box_style' => __( 'Remove <b>Box Style</b>', 'md' )
				),
				'inherit' => array(
					'box_style' => array(
						'on' => __( 'Remove <b>Box Style</b>', 'md' ),
						'off' => __( 'Show <b>Box Style</b>', 'md' ),
						'default' => md_loop_style( array( 'body' => true ) ) === 'plain'
					)
				)
			);

			$legacy_style = $this->fields->saved( 'content_style' );

			if ( $legacy_style && $this->fields->saved( array( 'content', 'box_style' ) ) === null )
				$box_style['value'] = array( 'box_style' => $legacy_style === 'box' ? 0 : true );

			$this->fields->field( 'content', $box_style );

			$this->fields->field( 'content_style', array(
				'type' => 'text',
				'hidden' => true,
				'value' => ''
			) ); ?>

		</div>

	</div>

	</div>

	<!-- Sidebar / Panels -->

	<?php if ( ! $is_taxonomy ) : ?>

	<div class="col col3">

		<div id="layout_fields_tabs" class="md-tabs" style="display: <?php echo empty( $content['remove'] ) ? 'block' : 'none'; ?>;">

			<div class="nav-tab-wrapper">
				<a href="#" class="md-tab nav-tab nav-tab-active" data-md-tab="md-layout-sidebar"><?php echo esc_html( $context['toggles']['sidebar']['title'] ); ?></a>
				<a href="#" class="md-tab nav-tab" data-md-tab="md-layout-panel"><?php echo esc_html( $context['toggles']['panel']['title'] ); ?></a>
			</div>

			<div id="sidebar_fields" class="md-layout-sidebar md-tab-content active <?php echo esc_attr( $sidebar['classes'] ); ?>">
				<?php $this->toggle_fields( 'sidebar', $sidebar, $context ); ?>
			</div>

			<div id="panel_fields" class="md-layout-panel md-tab-content <?php echo esc_attr( $panel['classes'] ); ?>">
				<?php $this->toggle_fields( 'panel', $panel, $context ); ?>
			</div>

			<?php do_action( 'md_hook_layout_after_toggles', $this->fields, $context ); ?>

		</div>

	</div>

	<?php endif; ?>

</div>
