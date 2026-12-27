<?php
/**
 * Turn design values into the pieces CSS templates print: typography lines,
 * fluid sizes, button and divider values, and the design variables.
 *
 * @since 6.3
 */

class md_design_css {

	private $design;
	private $values = array();
	private $site_width;

	/**
	 * Build from the md_design whose values these pieces print.
	 *
	 * @since 6.3
	 */

	public function __construct( $design ) {
		$this->design = $design;
	}

	/**
	 * The site width fluid sizes scale up to.
	 *
	 * @since 6.3
	 */

	public function set_site_width( $site_width ) {
		$this->site_width = $site_width;
	}

	/**
	 * A design value for a template, always as var(--md-$name), so a style's own
	 * file can change it. $unset is the variable's value when $value is empty.
	 *
	 * @since 6.3
	 */

	public function css( $name, $value, $unset = 'inherit' ) {
		$this->values[$name] = array( (string) $value, $unset );

		return "var(--md-$name)";
	}

	/**
	 * md_design::fonts() with each heading's overrides through css(), unset to
	 * the heading value.
	 *
	 * @since 6.3
	 */

	public function fonts( $fonts ) {
		$saved = $fonts['heading_overrides'] ?? array();
		unset( $fonts['heading_overrides'] );

		foreach ( array( 'huge', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $type ) {
			$override = array();

			foreach ( array( 'font_family', 'font_weight', 'letter_spacing', 'text_transform' ) as $key ) {
				$property = str_replace( '_', '-', $key );
				$value = $this->css( "$type-$property", $saved[$type][$key] ?? '', "var(--md-heading-$property)" );

				if ( $value !== '' )
					$override[$key] = $value;
			}

			if ( ! empty( $override ) )
				$fonts['heading_overrides'][$type] = $override;
		}

		return $fonts;
	}

	/**
	 * An area's typography lines (family, then size, weight and line height when
	 * $sizes, then letters), each through css() as $name-property.
	 *
	 * @since 6.3
	 */

	public function typography( $font, $name, $sizes = true ) {
		$properties = array( 'font-family' => ! empty( $font['font_family'] ) ? $font['font_family'] : '' );
		$css = '';

		if ( $sizes )
			$properties['font-size'] = ! empty( $font['font_size']['desktop'] ) ? $font['font_size']['desktop'] . 'px' : '';

		$properties['font-weight'] = ! empty( $font['font_weight'] ) ? $font['font_weight'] : '';

		if ( $sizes )
			$properties['line-height'] = ! empty( $font['line_height']['desktop'] ) ? $font['line_height']['desktop'] . 'px' : '';

		foreach ( $properties as $property => $value ) {
			$value = $this->css( "$name-$property", $value );

			if ( $value !== '' )
				$css .= "\t$property: $value;\n";
		}

		return $css . $this->letters( $font, $name );
	}

	/**
	 * An area's saved letter spacing and case as CSS lines for its own rule, or empty.
	 *
	 * @since 6.3
	 */

	public function letters( $font, $name = '' ) {
		$prefix = $name ? "$name-" : '';
		$css = '';
		$spacing = $this->design->letter_spacing( $font );
		$case = $this->design->text_transform( $font );
		$spacing = $this->css( "{$prefix}letter-spacing", $spacing );
		$case = $this->css( "{$prefix}text-transform", $case );

		if ( $spacing !== '' )
			$css .= "\tletter-spacing: $spacing;\n";

		if ( $case !== '' )
			$css .= "\ttext-transform: $case;\n";

		return $css;
	}

	/**
	 * md_design::buttons() with weight and case through css(), and form as the
	 * form button variant's variable lines.
	 *
	 * @since 6.3
	 */

	public function buttons( $buttons ) {
		$types = md_button_types();
		$form = array( 'bg' => '', 'text' => '', 'border' => '', 'shadow' => '' );

		if ( isset( $types[$buttons['form']] ) )
			$form = array_merge( $form, $types[$buttons['form']]['vars'] );

		$buttons['font_weight'] = $this->css( 'button-font-weight', $buttons['font_weight'] );
		$buttons['text_transform'] = $this->css( 'button-text-transform', $buttons['text_transform'] );
		$buttons['form'] = '';

		foreach ( $form as $var => $value ) {
			$value = $this->css( "form-button-$var", $value, "var(--md-button-$var)" );

			if ( $value !== '' )
				$buttons['form'] .= " --md-button-$var: $value;";
		}

		return $buttons;
	}

	/**
	 * md_design::effects() plus the divider width, style and space: 0px and none
	 * without dividers, so the rules match no rule at all.
	 *
	 * @since 6.3
	 */

	public function effects( $effects ) {
		$width = $effects['dividers'] ? 'var(--md-border-width)' : '';
		$style = $effects['dividers'] ? 'solid' : '';
		$space = $effects['dividers'] ? 'var(--md-mid)' : '';
		$effects['divider_width'] = $this->css( 'divider-width', $width, '0px' );
		$effects['divider_style'] = $this->css( 'divider-style', $style, 'none' );
		$effects['divider_space'] = $this->css( 'divider-space', $space, '0px' );

		return $effects;
	}

	/**
	 * Fluid font sizes and line heights for each typography area, plus the
	 * small, tiny and intro text sizes from the body size.
	 *
	 * @since 6.3
	 */

	public function sizes( $typography ) {
		$sizes = array();
		$body = $typography['body'];

		foreach ( array( 'body', 'huge', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'sidebar', 'footer' ) as $type ) {
			$font = $typography[$type];
			$sizes[$type] = array(
				'font_size' => $this->fluid( $font['font_size']['desktop'], $font['font_size']['mobile'] ?? null ),
				'line_height' => $this->fluid( $font['line_height']['desktop'], $font['line_height']['mobile'] ?? null )
			);
		}

		foreach ( array( 'small' => 1, 'tiny' => 2 ) as $scale => $step )
			$sizes[$scale] = array(
				'font_size' => $this->scaled( $body['font_size'], $step ),
				'line_height' => $this->scaled( $body['line_height'], $step )
			);

		$intro_desktop = round( $body['font_size']['desktop'] * 1.2 );
		$intro_mobile = round( $body['font_size']['mobile'] * 1.2 );
		$intro_line_desktop = round( $body['line_height']['desktop'] * 1.2 );
		$intro_line_mobile = round( $body['line_height']['mobile'] * 1.2 );
		$sizes['intro'] = array(
			'font_size' => $this->fluid( $intro_desktop, $intro_mobile ),
			'line_height' => $this->fluid( $intro_line_desktop, $intro_line_mobile )
		);

		return $sizes;
	}

	/**
	 * Adds each large spacer's fluid size, shrinking to the half spacer at 600px.
	 *
	 * @since 6.3
	 */

	public function fluid_spacers( $spacers ) {
		foreach ( array( 'single', 'mid', 'double', 'triple', 'quad' ) as $space )
			$spacers[$space]['fluid'] = $this->fluid( $spacers[$space]['desktop'], $spacers['half']['desktop'], 600 );

		return $spacers;
	}

	/**
	 * A fluid size from a desktop and mobile pair, scaled down $step text steps.
	 *
	 * @since 6.3
	 */

	private function scaled( $size, $step ) {
		$desktop = $this->design->text_scale( $size['desktop'], $step );
		$mobile = $this->design->text_scale( $size['mobile'], $step );

		return $this->fluid( $desktop, $mobile );
	}

	/**
	 * A fluid clamp between a floor (mobile) and desktop value. A floor_width (like
	 * sidebar, content or panel) changes where it starts; desktop_width defaults to the site.
	 *
	 * @since 6.0 md_css::fluid()
	 */

	public function fluid( $desktop, $floor, $floor_width = null, $desktop_width = null ) {
		$css = "{$desktop}px";

		if ( ! empty( $floor ) && $floor < $desktop ) {
			$desktop_width = $desktop_width ?: $this->site_width;
			$floor_width = $floor_width ?: ( $floor * $desktop_width / $desktop );
			$vw = round( ( $desktop - $floor ) / ( $desktop_width - $floor_width ) * 100, 6 );
			$px = round( $floor - ( $vw * $floor_width / 100 ), 5 );
			$preferred = $px ? "{$px}px + {$vw}vw" : "{$vw}vw";
			$css = "clamp({$floor}px, {$preferred}, {$desktop}px)";
		}

		return $css;
	}

	/**
	 * The variables css() handed out, name => value (its unset value when
	 * empty), for css/--vars.php.
	 *
	 * @since 6.3
	 */

	public function variables() {
		$variables = array();

		foreach ( $this->values as $name => $value )
			$variables[$name] = $value[0] !== '' ? $value[0] : $value[1];

		return $variables;
	}

}
