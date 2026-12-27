<?php
/**
 * Settings admin panel.
 *
 * @since 4.3
 */

class md_settings extends md_api {

	/**
	 * Run dashboard actions.
	 *
	 * @since 4.7
	 */

	public function actions() {
		add_action( 'md_license_updater', array( $this, 'updater' ), 10, 2 );
		add_filter( 'md_design_sections', array( $this, 'design_sections' ), 20 );
	}

	/**
	 * The Layout section on Design, first in the Site group: widths here, then
	 * Box Style from Effects. Saved to the site, so every style uses them.
	 *
	 * @since 6.3
	 */

	public function design_sections( $sections ) {
		$design = $this->design();
		$defaults = $design->defaults();
		$values = $design->values();
		$widths = $design->widths( $values );
		$line_height = $values['typography']['body']['line_height']['desktop'];
		$placeholders = array(
			'content' => $defaults['width']['post'],
			'sidebar' => $defaults['width']['sidebar'],
			'panel' => $defaults['width']['panel_width'],
			'site' => $defaults['width']['site']
		);
		$descriptions = array(
			'content' => __( 'The exact length your text reads in the content box.', 'md' ),
			'sidebar' => '',
			'panel' => '',
			'site' => sprintf( __( 'Content, sidebar and the space between them. Now <code>%spx</code>', 'md' ), esc_html( $widths['site_width'] ) )
		);
		$rows = array();

		foreach ( $placeholders as $key => $placeholder )
			$rows[] = array(
				'field' => array( 'width', $key ),
				'args' => array(
					'placeholder' => $placeholder,
					'min' => $placeholder - $line_height * 4,
					'max' => $placeholder + $line_height * 8,
					'description' => $descriptions[$key]
				)
			);

		$layout = array(
			'layout' => array(
				'icon' => 'dashicons-align-wide',
				'group' => __( 'Site', 'md' ),
				'label' => __( 'Layout', 'md' ),
				'description' => __( 'Widths and boxes for every page, in every style.', 'md' ),
				'groups' => array(
					array(
						'label' => __( 'Widths', 'md' ),
						'description' => __( 'How wide your content, sidebar and site are.', 'md' ),
						'fields' => $this->fields,
						'rows' => $rows
					)
				)
			)
		);
		$position = array_search( 'header', array_keys( $sections ), true );

		if ( $position === false )
			$position = count( $sections );

		$before = array_slice( $sections, 0, $position, true );
		$after = array_slice( $sections, $position, null, true );

		return array_merge( $before, $layout, $after );
	}

	/**
	 * Register admin page.
	 *
	 * @since 5.0
	 */

	public function register() {
		return array(
			'admin_page' => array(
				'name' => __( 'Edit Theme', 'md' ),
				'menu_title' => __( 'Theme', 'md' ) . md_dropin_update_badge(),
				'tab_name' => __( 'Settings', 'md' ),
				'admin_header' => true,
				'toplevel' => true,
				'position' => 61,
				'icon' => 'none',
				'fields' => array(
					'404_page' => array(
						'type' => 'number',
						'label' => __( '404 Page ID', 'md' )
					),
					'head' => array(
						'type' => 'checkbox',
						'label' => __( 'Optimize WP', 'md' ),
						'options' => array(
							'block_widgets' => __( '<b>Restore</b> Widgets block editor', 'md' ),
							'core_blocks' => __( '<b>Restore</b> WordPress block styling<br><span class="description">Use WordPress&rsquo;s own block CSS, global styles, and layout engine instead of MD&rsquo;s leaner block styling. Every block control shows in the editor.</span>', 'md' ),
							'wpjson' => __( '<code>&lt;head&gt;</code> <b>Remove</b> REST API and oEmbed discovery links', 'md' ),
							'optimize' => __( '<code>&lt;head&gt;</code> <b>Restore</b> all default <code>wp_head</code> tags', 'md' ),
							'oembed' => __( '<code>&lt;/body&gt;</code> <b>Remove</b> <code>wp-embed.js</code> script', 'md' )
						)
					),
					'css' => array(
						'type' => 'checkbox',
						'label' => __( 'CSS Manager', 'md' ),
						'options' => array(
							'child' => sprintf( __( 'Combine child theme CSS into %s', 'md' ), '<code>style.css</code>' ),
							'inline' => sprintf( __( 'Print %s inline', 'md' ), '<code>style.css</code>' )
						)
					),
					'abilities' => array(
						'type' => 'checkbox',
						'label' => __( 'Apps & AI', 'md' ),
						'options' => array(
							'disable' => __( '<b>Disable</b> MD abilities for apps and AI assistants', 'md' )
						)
					),
					'width' => array(
						'content' => array(
							'type' => 'range',
							'label' => __( 'Post Width', 'md' )
						),
						'sidebar' => array(
							'type' => 'range',
							'label' => __( 'Sidebar Width', 'md' )
						),
						'panel' => array(
							'type' => 'range',
							'label' => __( 'Panel Width', 'md' )
						),
						'site' => array(
							'type' => 'range',
							'label' => __( 'Site Width', 'md' )
						)
					),
					'sidebars' => array(
						'type' => 'group',
						'group_key_lowercase' => true, // widgets must save all lowercase
						'fields' => array(
							'name' => array( 'type' => 'text' ),
							'sticky' => array(
								'type' => 'checkbox',
								'options' => array( 'enable', 'last' )
							)
						)
					),
					'panels' => array(
						'type' => 'group',
						'label' => __( 'Manage Panels', 'md' ),
						'group_key_lowercase' => true, // widgets must save all lowercase
						'fields' => array(
							'name' => array( 'type' => 'text' )
						)
					)
				)
			)
		);
	}

	/**
	 * Add license message depending on status.
	 *
	 * @since 4.7
	 */

	public function license_message() {
		$message = array();
		$status = md_license_setting( 'status' );
		$network = md_license_setting( 'network', array() );

		$message['status'] = __( 'Inactive', 'md' );

		if ( $status == 'valid' ) {
			$expire = md_license_setting( 'expire' );
			$sites = md_license_setting( 'sites' );
			$limit = md_license_setting( 'limit' );
			if ( $expire == 'lifetime' )
				$expires = '<b>Lifetime</b>';
			else
				$expires = date_i18n( get_option( 'date_format' ), strtotime( $expire, current_time( 'timestamp' ) ) );
			$message['status'] = __( 'Active', 'md' );
			$message['text']   = "Expires: <b>$expires</b> &nbsp;&middot;&nbsp; Active sites: <b>{$sites}/{$limit}</b>";
		}

		if ( empty( $status ) || $status == 'missing' || $status == 'deactivated' )
			$message['text'] = __( 'Please activate your valid <b>MD license key</b> to enable new updates sent to your site.' );

		if ( $status == 'failed' )
			$message['text'] = __( 'Something went wrong. Please try to connect your license key again.', 'md' );

		if ( $status == 'error' )
			$message['text'] = __( 'Enter your <b>MD license key</b>, then select <b>Activate license key</b>.', 'md' );

		if ( $status == 'disabled' || $status == 'revoked' ) {
			$message['status'] = __( 'Disabled', 'md' );
			$message['text'] = __( 'Your license key has been disabled. Please contact MD support for more information.', 'md' );
		}

		if ( $status == 'no_activations_left' )
			$message['text'] = sprintf( __( 'You\'ve reached your license activation limit. Please purchase more sites or disable other sites from your <a href="%s" target="_blank">MD account</a>.', 'md' ), 'https://marketersdelight.com/downloads/' );

		if ( $network ) {
			$message['text'] = sprintf(
				__( 'Your license covers <b>%1$s sites</b> and is now on <b>%2$s</b>. This network counts as %3$s, one per site. <a href="%4$s" target="_blank" rel="noopener noreferrer">Add site activations</a> to get updates and install Drop-ins again.', 'md' ),
				number_format_i18n( $network['limit'] ),
				number_format_i18n( $network['used'] ),
				number_format_i18n( $network['sites'] ),
				esc_url( $network['expansion_url'] ? $network['expansion_url'] : MD_THEME_UPDATER_URL . '/downloads/' )
			);

			if ( $status == 'valid' )
				$message['status'] = __( 'Paused', 'md' );
		}

		if ( $status == 'expired' ) {
			$message['status'] = __( 'Expired', 'md' );
			$message['text'] = sprintf(
				__( 'Your <b>MD license key has expired!</b> Renew it from your <a href="%s" class="md-renew-link" target="_blank" rel="noopener noreferrer">MD account</a> to continue receiving updates.', 'md' ),
				esc_url( MD_THEME_UPDATER_URL . '/downloads/' )
			);
		}

		if ( ! empty( $status ) && $status !== 'valid' && empty( $message['text'] ) )
			$message['text'] = __( 'This license key could not be activated for this site. Check the key or contact MD support.', 'md' );

		return $message;
	}

	/**
	 * Updater template for license key and updates details.
	 *
	 * @since 4.7
	 */

	public function updater( $license = null, $check_status = '' ) {
		$license = is_array( $license ) ? $license : md_license_setting();
		$license_message = $this->license_message();
		$network = ! empty( $license['network'] );
		$license_api = new md_license;
		$can_edit = $license_api->can_edit();
		$slug = 'marketers-delight';
		$theme = ! empty( $license['updates']['theme'] ) ? $license['updates']['theme'] : array();
		$dropins = md_dropin_updates();

		include md_template( 'admin/license-key', true );
	}

	/**
	 * Build admin fields.
	 *
	 * @since 4.5
	 */

	public function admin_page() {
		$page404 = $this->fields->get_field( array( 'settings', '404_page' ) );

		include md_template( 'admin/dashboard', true );
	}

}

new md_settings;
