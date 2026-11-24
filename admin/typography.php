<?php
/**
 * Create Site Design admin page.
 *
 * @since 5.0
 */

class md_typography extends md_api {

	/**
	 * Register admin page.
	 *
	 * @since 5.0
	 */

	public function register() {
		$fields = array();
		$groups = array( 'body', 'huge', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'sidebar', 'footer' );

		foreach ( $groups as $group ) {
			$fields[$group] = $this->fields->data->typography();

			if ( $group == 'body' ) {
				$fields[$group]['bold'] = array(
					'type' => 'select',
					'options' => array_keys( $this->fields->data->font_weights() )
				);
			}
		}

		return array(
			'admin_page' => array(
				'name' => __( 'Typography', 'md' ),
				'fields' => $fields
			)
		);
	}

	/**
	 * Add the Typography sections to Design.
	 *
	 * @since 6.3
	 */

	public function actions() {
		add_filter( 'md_design_sections', array( $this, 'design_sections' ), 10 );
	}

	/**
	 * The Typography sections, each with desktop and mobile sizes.
	 *
	 * @since 6.3
	 */

	public function design_sections( $sections ) {
		$values = $this->design()->values();
		$defaults = $this->design()->defaults();
		$defaults = $defaults['typography'];
		$own_values = $this->styles()->values( $this->styles()->editing() );
		$own = $own_values['typography'] ?? array();
		$spacing = $values['typography']['h1']['letter_spacing'] ?? '';
		$from_h1 = __( 'Inherit from <h1>', 'md' );
		$smaller = array();
		$body = $this->sizes( $defaults['body'] );
		$body['bold'] = true;
		$h1 = $this->heading_args( 'h1', $defaults, $own, __( 'Inherit from body', 'md' ) );
		$h1['letters'] = array( 'spacing' => $own['h1']['letter_spacing'] ?? '', 'case' => __( 'Normal', 'md' ) );
		$huge = $this->sizes( $defaults['huge'] );
		$huge['font_family'] = array( 'placeholder' => $from_h1 );
		$huge['font_weight'] = array( 'empty_label' => $from_h1 );
		$huge['letters'] = array( 'spacing' => $spacing, 'case' => $from_h1 );

		foreach ( array( 'h2', 'h3', 'h4', 'h5', 'h6' ) as $h ) {
			$args = $this->heading_args( $h, $defaults, $own, $from_h1 );
			$args['letters'] = array( 'spacing' => $spacing, 'case' => $from_h1 );
			$smaller[] = array(
				'label' => sprintf( __( 'Heading (%s)', 'md' ), $h ),
				'rows' => array( array( 'typography' => $h, 'args' => $args ) )
			);
		}

		$type = array(
			'body' => array(
				'icon' => 'dashicons-editor-paragraph',
				'label' => __( 'Body', 'md' ),
				'description' => __( 'The main text across your site.', 'md' ),
				'areas' => array( 'body' ),
				'groups' => array(
					array( 'rows' => array( array( 'typography' => 'body', 'args' => $body ) ) )
				)
			),
			'headings' => array(
				'icon' => 'dashicons-heading',
				'label' => __( 'Headings', 'md' ),
				'description' => __( 'H1 sets the font, weight, spacing and case of every heading.', 'md' ),
				'areas' => array( 'h1', 'huge' ),
				'groups' => array(
					array(
						'label' => __( 'Heading (h1)', 'md' ),
						'description' => __( 'Page and post titles.', 'md' ),
						'rows' => array( array( 'typography' => 'h1', 'args' => $h1 ) )
					),
					array(
						'label' => __( 'Huge', 'md' ),
						'description' => __( 'Titles set to the Huge size.', 'md' ),
						'rows' => array( array( 'typography' => 'huge', 'args' => $huge ) )
					)
				)
			),
			'smaller-headings' => array(
				'icon' => 'dashicons-editor-textcolor',
				'label' => __( 'H2 to H6', 'md' ),
				'description' => __( 'Sizes and overrides for smaller headings.', 'md' ),
				'areas' => array( 'h2', 'h3', 'h4', 'h5', 'h6' ),
				'groups' => $smaller
			)
		);
		$areas = array(
			'header' => array(
				'icon' => 'dashicons-table-row-before',
				'label' => __( 'Header', 'md' ),
				'description' => __( 'Text in your site header.', 'md' )
			),
			'sidebar' => array(
				'icon' => 'dashicons-align-pull-right',
				'label' => __( 'Sidebar', 'md' ),
				'description' => __( 'Text in your sidebars.', 'md' )
			),
			'footer' => array(
				'icon' => 'dashicons-table-row-after',
				'label' => __( 'Footer', 'md' ),
				'description' => __( 'Text in your site footer.', 'md' )
			)
		);

		foreach ( $areas as $area => $info ) {
			$args = $this->sizes( $defaults[$area] );
			$type["$area-text"] = array(
				'icon' => $info['icon'],
				'label' => $info['label'],
				'description' => $info['description'],
				'areas' => array( $area ),
				'groups' => array(
					array( 'rows' => array( array( 'typography' => $area, 'args' => $args ) ) )
				)
			);
		}

		foreach ( $type as $key => $section ) {
			$keys = array();

			foreach ( $section['areas'] as $area )
				$keys[] = array( 'typography', $area );

			unset( $section['areas'] );
			$section['group'] = __( 'Typography', 'md' );
			$section['keys'] = $keys;
			$section['devices'] = true;
			$section['callback'] = array( $this->fields, 'section_rows' );
			$sections[$key] = $section;
		}

		return $sections;
	}

	/**
	 * An area's desktop font size and line height, as typography field placeholders.
	 *
	 * @since 6.3
	 */

	private function sizes( $defaults ) {
		return array(
			'font_size' => array( 'desktop' => $defaults['font_size']['desktop'] ),
			'line_height' => array( 'desktop' => $defaults['line_height']['desktop'] )
		);
	}

	/**
	 * A heading's sizes, and its font and weight placeholders: the edited style's own,
	 * else $inherit.
	 *
	 * @since 6.3
	 */

	private function heading_args( $h, $defaults, $own, $inherit ) {
		$args = $this->sizes( $defaults[$h] );
		$font = $inherit;
		$weight = $own[$h]['font_weight'] ?? '';

		if ( ! empty( $own[$h]['font_family'] ) ) {
			$families = explode( ',', $own[$h]['font_family'] );
			$font = trim( $families[0], " '\"" );
		}

		$args['font_family'] = array( 'placeholder' => $font );
		$args['font_weight'] = array( 'empty_label' => $weight ? $weight : $inherit );

		return $args;
	}

}

new md_typography;
