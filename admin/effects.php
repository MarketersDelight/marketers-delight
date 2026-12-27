<?php
/**
 * The Effects and Forms boxes on Design: corners, borders, shadows and fields, saved
 * to the effects design group that a style can own.
 *
 * @since 6.2.2
 */

class md_effects extends md_api {

	/**
	 * Add the Effects and Forms sections to Design.
	 *
	 * @since 6.2.2
	 */

	public function actions() {
		add_filter( 'md_design_sections', array( $this, 'design_sections' ), 30 );
	}

	/**
	 * Register the effects fields.
	 *
	 * @since 6.2.2
	 */

	public function register() {
		return array(
			'admin_page' => array(
				'name' => __( 'Effects', 'md' ),
				'fields' => array(
					'border_radius' => array(
						'type' => 'range',
						'label' => __( 'Corner Radius', 'md' )
					),
					'border_width' => array(
						'type' => 'range',
						'label' => __( 'Border Width', 'md' )
					),
					'box_style' => array(
						'type' => 'checkbox',
						'label' => __( 'Box Style', 'md' ),
						'options' => array( 'remove' )
					),
					'dividers' => array(
						'type' => 'checkbox',
						'label' => __( 'Dividers', 'md' ),
						'options' => array( 'divide' )
					),
					'button_radius' => array(
						'type' => 'range',
						'label' => __( 'Button Radius', 'md' )
					),
					'button_weight' => array(
						'type' => 'select',
						'label' => __( 'Button Weight', 'md' ),
						'options' => array_keys( $this->fields->data->font_weights() )
					),
					'button_case' => array(
						'type' => 'select',
						'label' => __( 'Button Case', 'md' ),
						'options' => array_keys( $this->fields->data->letter_cases() )
					),
					'button_shadow' => array(
						'type' => 'checkbox',
						'label' => __( 'Button Shadow', 'md' ),
						'options' => array( 'remove' )
					),
					'form_button' => array(
						'type' => 'select',
						'label' => __( 'Form Button Style', 'md' ),
						'options' => array_keys( md_button_types() )
					),
					'field_style' => array(
						'type' => 'select',
						'label' => __( 'Field Style', 'md' ),
						'options' => array( 'underline' )
					),
					'field_radius' => array(
						'type' => 'range',
						'label' => __( 'Field Radius', 'md' )
					),
					'field_join' => array(
						'type' => 'checkbox',
						'label' => __( 'Join', 'md' ),
						'options' => array( 'join' )
					),
					'shadow_style' => array(
						'type' => 'select',
						'label' => __( 'Shadow Style', 'md' ),
						'options' => array( 'hard', 'none' )
					),
					'shadow_color' => array(
						'type' => 'color',
						'label' => __( 'Shadow Color', 'md' )
					)
				)
			)
		);
	}

	/**
	 * The Forms and Effects sections, in the Elements group after Buttons, and Box
	 * Style in Layout.
	 *
	 * @since 6.3
	 */

	public function design_sections( $sections ) {
		$effects = $this->design()->effects();
		$group = __( 'Elements', 'md' );

		$sections['forms'] = array(
			'icon' => 'dashicons-feedback',
			'group' => $group,
			'label' => __( 'Forms', 'md' ),
			'description' => __( 'Search, comment and signup fields.', 'md' ),
			'keys' => array( array( 'effects', 'field_style' ), array( 'effects', 'field_radius' ), array( 'effects', 'form_button' ), array( 'effects', 'field_join' ) ),
			'callback' => array( $this->fields, 'section_rows' ),
			'groups' => array(
				array(
					'rows' => array(
						array(
							'field' => 'field_style',
							'args' => array(
								'empty_label' => __( 'Box', 'md' ),
								'options' => array( 'underline' => __( 'Underline', 'md' ) )
							)
						),
						array(
							'field' => 'field_radius',
							'args' => array(
								'placeholder' => (int) $effects['border_radius'],
								'min' => 0,
								'max' => 48
							)
						),
						array(
							'field' => 'form_button',
							'args' => array(
								'label' => __( 'Button Style', 'md' ),
								'empty_label' => __( 'Primary', 'md' ),
								'options' => $this->fields->data->button_types()
							)
						),
						array(
							'field' => 'field_join',
							'args' => array(
								'label' => '',
								'options' => array( 'join' => __( '<b>Join</b> fields and buttons together', 'md' ) )
							)
						)
					)
				)
			)
		);

		$sections['effects'] = array(
			'icon' => 'dashicons-admin-customizer',
			'group' => $group,
			'label' => __( 'Effects', 'md' ),
			'description' => __( 'Corners, borders and shadows.', 'md' ),
			'callback' => array( $this->fields, 'section_rows' ),
			'keys' => array(
				array( 'effects', 'border_radius' ),
				array( 'effects', 'border_width' ),
				array( 'effects', 'dividers' ),
				array( 'effects', 'shadow_style' ),
				array( 'effects', 'shadow_color' )
			),
			'groups' => array(
				array(
					'label' => __( 'Boxes', 'md' ),
					'description' => __( 'The cards and boxes your content sits in.', 'md' ),
					'rows' => array(
						array(
							'field' => 'border_radius',
							'args' => array(
								'placeholder' => (int) $effects['border_radius'],
								'min' => 0,
								'max' => 48
							)
						),
						array(
							'field' => 'border_width',
							'args' => array(
								'placeholder' => (int) $effects['border_width'],
								'min' => 0,
								'max' => 6
							)
						),
						array(
							'field' => 'dividers',
							'args' => array(
								'label' => '',
								'options' => array( 'divide' => __( '<b>Divide</b> content with lines', 'md' ) )
							)
						)
					)
				),
				array(
					'label' => __( 'Shadows', 'md' ),
					'description' => __( 'Under boxes, buttons and menus.', 'md' ),
					'rows' => array(
						array(
							'field' => 'shadow_style',
							'args' => array(
								'empty_label' => __( 'Soft', 'md' ),
								'options' => array(
									'hard' => __( 'Hard', 'md' ),
									'none' => __( 'None', 'md' )
								)
							)
						),
						array(
							'field' => 'shadow_color',
							'args' => array( 'default' => '#000000' )
						)
					)
				)
			)
		);

		if ( isset( $sections['layout'] ) )
			$sections['layout']['groups'][] = array(
				'label' => __( 'Boxes', 'md' ),
				'description' => __( 'Content in boxes, or right on the page background.', 'md' ),
				'fields' => $this->fields,
				'rows' => array(
					array(
						'field' => 'box_style',
						'args' => array(
							'label' => '',
							'options' => array( 'remove' => __( 'Remove <b>Box Style</b>', 'md' ) )
						)
					)
				)
			);

		return $sections;
	}

}

new md_effects;
