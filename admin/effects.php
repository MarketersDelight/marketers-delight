<?php
/**
 * The Effects and Forms boxes on Design: corners, borders, shadows and fields, saved
 * to the effects design group that a style can own.
 *
 * @since 6.2.2
 */

class md_effects extends md_api {

	/**
	 * Add the Effects and Forms sections to Styles › Customize.
	 *
	 * @since 6.2.2
	 */

	public function actions() {
		add_filter( 'md_customize_sections', array( $this, 'customize_sections' ), 30 );
	}

	/**
	 * The Shapes sections.
	 *
	 * @since 6.3
	 */

	public function customize_sections( $sections ) {
		$group = __( 'Shapes', 'md' );
		$sections['effects'] = array(
			'group' => $group,
			'label' => __( 'Effects', 'md' ),
			'description' => __( 'Corners, borders and shadows.', 'md' ),
			'keys' => array( array( 'effects', 'border_radius' ), array( 'effects', 'border_width' ), array( 'effects', 'box_style' ), array( 'effects', 'dividers' ), array( 'effects', 'shadow_style' ), array( 'effects', 'shadow_color' ) ),
			'callback' => array( $this, 'section' )
		);
		$sections['forms'] = array(
			'group' => $group,
			'label' => __( 'Forms', 'md' ),
			'description' => __( 'Search, comment and signup fields.', 'md' ),
			'keys' => array( array( 'effects', 'field_style' ), array( 'effects', 'field_radius' ), array( 'effects', 'form_button' ), array( 'effects', 'field_join' ) ),
			'callback' => array( $this, 'section' )
		);

		return $sections;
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
						'options' => array( 'uppercase', 'lowercase', 'capitalize' )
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
	 * Draw the Effects or Forms section.
	 *
	 * @since 6.3
	 */

	public function section( $key ) {
		$effects = $this->design()->effects();

		include md_template( "admin/customize/$key", true );
	}

}

new md_effects;
