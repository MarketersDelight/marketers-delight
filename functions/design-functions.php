<?php

/**
 * Resolve the active color palette, filterable for extensions. Design screens
 * editing another style get that style's palette.
 *
 * since 6.0
 * @since 6.3 The edited style.
 */

function md_color_palette() {
	$styles = new md_styles;
	$source = $styles->editing_source();
	$colors = new md_design_colors( $source );

	return apply_filters( 'md_color_palette', $colors->active_palette() );
}

/**
 * The one list of what Design is: whole groups, and trees of keys inside
 * groups that mix design with site content. Styles own exactly these.
 *
 * @since 6.2 As md_settings_file::design_groups().
 * @since 6.3 Public.
 */

function md_design_groups() {
	$type = array_fill_keys( array( 'color', 'font_family', 'font_type', 'font_weight', 'font_size', 'line_height', 'letter_spacing', 'text_transform' ), true );

	return array(
		'colors' => true,
		'typography' => true,
		'effects' => true,
		'logo' => array(
			'logo_width' => true,
			'site_title' => $type,
			'site_tagline' => $type
		)
	);
}

/**
 * A group's design part ($keep true) or the rest of it. $tree is the group's
 * values or its fields; both have the same keys.
 *
 * @since 6.3
 */

function md_design_keys( $group, $tree, $keep = true ) {
	$design = md_design_groups();
	$tree = is_array( $tree ) ? $tree : array();

	if ( ! isset( $design[$group] ) )
		$tree = $keep ? array() : $tree;
	elseif ( $design[$group] === true )
		$tree = $keep ? $tree : array();
	else
		$tree = md_filter_keys( $tree, $design[$group], $keep );

	return $tree;
}

/**
 * Keep ($keep true) or drop the parts of a tree named in a tree of keys.
 *
 * @since 6.2 As md_settings_file::filter_fields().
 * @since 6.3 Shared.
 */

function md_filter_keys( $tree, $keys, $keep = true ) {
	$filtered = array();

	foreach ( $tree as $key => $value ) {
		if ( isset( $keys[$key] ) && is_array( $keys[$key] ) ) {
			$nested = is_array( $value ) ? md_filter_keys( $value, $keys[$key], $keep ) : array();

			if ( $nested )
				$filtered[$key] = $nested;
		}
		elseif ( isset( $keys[$key] ) === $keep )
			$filtered[$key] = $value;
	}

	return $filtered;
}

/**
 * The active style's slug: the style the site is designed in.
 *
 * @since 6.3
 */

function md_active_style() {
	$active = md_setting( array( 'styles', 'active' ) );

	if ( ! is_string( $active ) || $active === '' )
		$active = 'default';

	return $active;
}

/**
 * Return a usable color value. Resolves palette key references to their hex.
 *
 * @since 6.0
 */

function md_color_hex( $value ) {
	$colors = new md_design_colors;

	return $colors->hex( $value );
}

/**
 * Button variants beside Primary (plain .button). Each sets only the button
 * variables, so a style restyles all of them; add your own with md_button_types.
 *
 * @since 6.2.3
 */

function md_button_types() {
	return apply_filters( 'md_button_types', array(
		'secondary' => array(
			'label' => __( 'Secondary', 'md' ),
			'selectors' => array( '.button-secondary', '.button-sec' ),
			'vars' => array(
				'bg' => 'var(--md-action-secondary)',
				'text' => 'var(--md-action-secondary-text)'
			)
		),
		'outline' => array(
			'label' => __( 'Outline', 'md' ),
			'selectors' => array( '.button-outline', '.is-style-outline .wp-element-button' ),
			'vars' => array(
				'bg' => 'transparent',
				'text' => 'var(--md-action-primary)',
				'border' => '3px solid currentColor'
			)
		),
		'text' => array(
			'label' => __( 'Text', 'md' ),
			'selectors' => array( '.button-text' ),
			'vars' => array(
				'bg' => 'transparent',
				'text' => 'var(--md-links)',
				'shadow' => 'none'
			)
		)
	) );
}

/**
 * Returns the block editor color class for a palette reference, e.g. has-primary-color.
 * Returns empty string for direct hex/rgba values.
 *
 * @since 6.0
 */

function md_color_class( $value = '', $type = 'color' ) {
	$palette = md_color_palette();

	if ( empty( $value ) || ! isset( $palette[$value] ) )
		return '';

	$suffixes = array(
		'color' => 'color',
		'bg_color' => 'background-color',
		'border_color' => 'border-color'
	);

	$suffix = isset( $suffixes[$type] ) ? $suffixes[$type] : $type;

	return 'has-' . sanitize_html_class( $value ) . '-' . $suffix;
}

/**
 * It can be tedious to apply classes and styles separately, so get
 * your color value with this function to get a resolved state.
 *
 * @since 6.0
 */

function md_get_color( $value, $type = 'color' ) {
	$class = empty( $value ) ? '' : md_color_class( $value, $type );

	return array(
		'class' => $class,
		'style' => $class || empty( $value ) ? array() : array( $type => $value )
	);
}

/**
 * A color's relative luminance from 0 to 1, or null if it isn't a hex color.
 *
 * @since 6.2
 */

function md_color_luminance( $color ) {
	$hex = preg_replace( '/^#?([a-f0-9])([a-f0-9])([a-f0-9])$/i', '$1$1$2$2$3$3', md_color_hex( $color ) );

	if ( ! preg_match( '/^#?([a-f0-9]{6})/i', $hex, $match ) )
		return null;

	$luminance = 0;
	$weights = array( 0.2126, 0.7152, 0.0722 );

	foreach ( str_split( $match[1], 2 ) as $index => $channel ) {
		$value = hexdec( $channel ) / 255;
		$value = $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
		$luminance += $weights[$index] * $value;
	}

	return $luminance;
}

/**
 * Check whether a palette color or hex is light enough for dark text. Dark
 * text reads better above a relative luminance of about 0.18, light text
 * below it. Anything that isn't a palette color or hex counts as dark.
 *
 * @since 6.0.3
 */

function md_color_is_light( $color ) {
	$luminance = md_color_luminance( $color );

	return $luminance !== null && $luminance > 0.18;
}

/**
 * Get the site text color that reads best on a background: Text on light
 * backgrounds, Contrast Text on dark ones. No background returns nothing.
 *
 * @since 6.0.3
 */

function md_contrast_text( $bg ) {
	if ( ! $bg )
		return '';

	return md_color_is_light( $bg ) ? 'var(--md-site-text)' : 'var(--md-site-text-contrast)';
}

/**
 * Read a block's colors into one setting per color: a palette slug or hex.
 * Older {color}Slug and {color}Class values win and are removed; empty takes
 * block.json's default.
 *
 * @since 6.0.3
 */

function md_block_colors( $attributes, $block_name, $colors ) {
	$palette = md_color_palette();
	$block = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );

	foreach ( $colors as $color ) {
		$slug = $attributes["{$color}Slug"] ?? '';

		if ( ! isset( $palette[$slug] ) && preg_match( '/^has-(.+?)-(?:background-|border-)?color$/', $attributes["{$color}Class"] ?? '', $match ) )
			$slug = $match[1];

		if ( isset( $palette[$slug] ) )
			$attributes[$color] = $slug;

		if ( empty( $attributes[$color] ) )
			$attributes[$color] = $block->attributes[$color]['default'] ?? '';

		unset( $attributes["{$color}Slug"], $attributes["{$color}Class"] );
	}

	return $attributes;
}

/**
 * Return inline style selector with sanitized values.
 *
 * @since 5.0
 */

function md_style( $fields ) {
	$attributes = array();

	if ( ! empty( $fields['vars'] ) )
		foreach ( $fields['vars'] as $prop => $val )
			$attributes[] = '--' . esc_attr( $prop ) . ': ' . esc_attr( $val ) . ';';

	if ( ! empty( $fields['bg_color'] ) ) {
		$val = md_color_hex( $fields['bg_color'] );
		if ( $val )
			$attributes[] = 'background-color: ' . esc_attr( $val ) . ';';
	}

	if ( ! empty( $fields['bg_image'] ) )
		$attributes[] = 'background-image: url(' . esc_url( $fields['bg_image'] ) . ');';

	if ( ! empty( $fields['bg_size'] ) )
		$attributes[] = 'background-size: ' . esc_attr( $fields['bg_size'] ) . ';';

	if ( ! empty( $fields['border'][0] ) ) {
		$border_style = ! empty( $fields['border'][1] ) ? $fields['border'][1] : 'solid';

		if ( ! empty( $fields['border'][2] ) )
			$attributes[] = 'border: ' . esc_attr( $fields['border'][0] ) . 'px ' . esc_attr( $border_style ) . ' ' . esc_attr( $fields['border'][2] ) . ';';
		else
			$attributes[] = 'border-width: ' . esc_attr( $fields['border'][0] ) . 'px; border-style: ' . esc_attr( $border_style ) . ';';
	}

	if ( ! empty( $fields['border_color'] ) ) {
		$val = md_color_hex( $fields['border_color'] );

		if ( $val )
			$attributes[] = 'border-color: ' . esc_attr( $val ) . ';';
	}

	if ( ! empty( $fields['border_radius'] ) )
		$attributes[] = 'border-radius: ' . intval( $fields['border_radius'] ) . 'px';

	if ( ! empty( $fields['color'] ) ) {
		$val = md_color_hex( $fields['color'] );
		if ( $val )
			$attributes[] = 'color: ' . esc_attr( $val ) . ';';
	}

	if ( ! empty( $fields['flex'] ) )
		$attributes[] = 'flex: ' . esc_attr( $fields['flex'] ) . ';';

	if ( ! empty( $fields['height'] ) )
		$attributes[] = 'height: ' . esc_attr( $fields['height'] ) . 'px;';

	if ( ! empty( $fields['max_width'] ) )
		$attributes[] = 'max-width: ' . esc_attr( $fields['max_width'] ) . ';';

	if ( ! empty( $fields['width'] ) )
		$attributes[] = 'width: ' . esc_attr( $fields['width'] ) . ( isset( $fields['width_unit'] ) ? $fields['width_unit'] : 'px' ) . ';';

	return ! empty( $attributes ) ? ' style="' . implode( '', $attributes ) . '"' : '';
}

/**
 * Return a full list of MD icons. Read documentation and see how to
 * filter in your own icons:
 * https://marketersdelight.com/font-icons/
 *
 * @since 4.9.3
 */

function md_icons( $show_defaults = null ) {
	$icons = include MD_DIR . 'api/icons.php';
	$data =md_setting( array( 'icons', 'data' ), array() );
	$custom = md_setting( 'custom_icons', array() );

	if ( $show_defaults !== true && ! empty( $custom ) ) {
		foreach ( $icons as $icon => $fields )
			if ( ! in_array( $icon, $custom ) )
				unset( $icons[$icon] );

		$icons = array_merge( $icons, $data );
	}

	return $icons;
}

/**
 * Get Icons data in various formats.
 *
 * @since 5.0
 */

function md_get_icons( $sort = null, $show_defaults = null, $prefix = null ) {
	$icons = array();
	$prefix = isset( $prefix ) ? $prefix : '';

	foreach ( md_icons( $show_defaults ) as $icon => $fields ) {
		$icon = "$prefix{$icon}";

		if ( isset( $fields['label'] ) )
			$icons['options'][$icon] = $fields['label'];

		$icons['ids'][] = $icon;
	}

	if ( isset( $sort ) )
		$icons = $icons[$sort];

	return $icons;
}

/**
 * Render an MD font icon.
 *
 * @since 5.2.3
 */

function md_icon( $icon, $args = null ) {
	$style = array();
	$title = '';
	$classes[] = "md-icon-{$icon}";

	if ( isset( $args['classes'] ) )
		$classes[] = $args['classes'];

	if ( isset( $args['color'] ) )
		$style['color'] = $args['color'];

	if ( isset( $args['title'] ) )
		$title = ' title="' . esc_attr( $args['title'] ) . '"';

	$classes = join( ' ', $classes );

	if ( is_bool( $args ) )
		return esc_attr( $classes );

	return '<i class="' . esc_attr( $classes ) . '"' . md_style( $style ) . $title . '></i>';
}

/**
 * Scale a body text value down to Small (step 1) or Tiny (step 2). Small is 0.9
 * of body, and Tiny is 0.85 of Small. Font sizes and line heights both use it,
 * so Body, Small and Tiny always keep the same proportions.
 *
 * @since 6.0
 */

function md_text_scale( $value, $step = 1 ) {
	$ratios = array( 1, 0.9, 0.9 * 0.85 );

	return round( $value * $ratios[$step] );
}

/**
 * Get MD font icons URL.
 *
 * @since 5.2.3
 */

function md_font_icons_url() {
	$path = MD_DIR . 'md.woff2';
	$file = MD_URL . 'md.woff2';

	if ( file_exists( get_stylesheet_directory() . '/md.woff2' ) ) {
		$path = get_stylesheet_directory() . '/md.woff2';
		$file = get_stylesheet_directory_uri() . '/md.woff2';
	}

	return add_query_arg( 'ver', filemtime( $path ), $file );
}
