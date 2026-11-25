<?php

/**
 * Get list of items that can be used in a Byline, optionally
 * limited to items available for a post type.
 *
 * @since 6.0
 */

function md_byline_items( $post_type = null ) {
	$items = apply_filters( 'md_byline', array() );

	return $post_type === null ? $items : md_builder_items_for( $items, $post_type );
}

/**
 * Where a byline item shows until its Position is saved: its registered
 * position, Inside Title for Edit, else Before Title.
 *
 * @since 6.3
 */

function md_byline_position( $type, $items = array() ) {
	$defaults = array( 'edit' => 'inside_title' );
	$position = $items[$type]['position'] ?? ( $defaults[$type] ?? 'before_title' );

	return $position;
}

/**
 * A valet way to render byline item classes in template files.
 *
 * @since 6.0
 */

function md_byline_classes( $fields, $classes = '' ) {
	$classes = array_merge( array( 'byline-item' ), (array) $classes );

	if ( ! empty( $fields['classes'] ) )
		$classes = array_merge( $classes, (array) $fields['classes'] );

	$classes = explode( ' ', join( ' ', $classes ) );

	return esc_attr( join( ' ', array_unique( array_filter( $classes ) ) ) );
}

/**
 * Print one byline item: its own template callback, or the theme's
 * byline/$type template. $data reuses an already loaded item registry.
 *
 * @since 6.0
 */

function md_byline_item( $type, $fields = array(), $data = array() ) {
	if ( ! $data )
		$data = md_byline_items();

	if ( isset( $data[$type]['template'] ) )
		call_user_func( $data[$type]['template'], $fields );
	else
		include md_template( 'features', "byline/$type", true );
}

/**
 * The items set to show under the author's name, by type and builder ID.
 * Only a byline with an author item stacks; otherwise items stay in the row.
 *
 * @since 6.2.4
 */

function md_byline_stack( $items ) {
	$stack = array();

	if ( isset( $items['author'] ) )
		foreach ( $items as $type => $groups )
			foreach ( $groups as $group => $fields )
				if ( $type !== 'author' && ! empty( $fields['stack']['author'] ) )
					$stack[$type][$group] = $fields;

	return $stack;
}

/**
 * Render the byline template with designated items.
 *
 * @since 4.0
 */

function md_byline( $location = 'before_title', $args = array() ) {
	echo md_get_byline_html( $location, $args );
}

/**
 * A byline's HTML at one position, empty when it has no items. $args['post']
 * builds another post's archive byline, like a Query Loop item's.
 *
 * @since 6.3
 */

function md_get_byline_html( $location = 'before_title', $args = array() ) {
	$post_id = get_the_ID();

	if ( ! empty( $args['post'] ) ) {
		$post_id = $args['post_id'] = $args['post']->ID;
		$args['loop'] = array(
			'query' => true,
			'post_type' => $args['post']->post_type
		);
	}

	$data = $args['byline_items'] = md_byline_items();
	$items = md_get_byline( $location, $args );
	$byline_html = '';

	if ( $items ) {
		$stack = md_byline_stack( $items );

		foreach ( $stack as $type => $groups )
			$items[$type] = array_diff_key( $items[$type], $groups );

		$items = array_filter( $items );

		$post_type = $args['loop']['post_type'] ?? get_post_type();
		$c = 1;
		$classes = array( 'byline' );
		$classes[] = str_replace( '_', '-', $location );
		$html = isset( $args['html'] ) ? $args['html'] : 'div';
		$total = count( $items );

		if ( isset( $args['classes'] ) )
			$classes[] = $args['classes'];

		if ( $total >= 3 )
			$classes[] = 'can-wrap';

		if ( ! empty( $items['share'] ) )
			$classes[] = 'has-share';

		$classes = join( ' ', $classes );

		include md_template( 'features', 'byline/byline', true );
	}

	return $byline_html;
}

/**
 * Get byline items for a position, ex: entry_top, before_title or
 * after_content. $args['byline_items'] reuses a loaded item registry.
 *
 * @since 6.0
 */

function md_get_byline( $position, $args = array() ) {
	$byline = $items = array();
	$loop = ! empty( $args['loop'] ) ? $args['loop'] : md_get_loop();
	$post_type = ! empty( $loop['query'] ) ? ( $loop['post_type'] ?? md_get_post_type() ) : ( is_author() ? 'author' : ( $loop['post_type'] ?? md_get_post_type() ) );

	// Skip build if no byline on page

	if ( ! empty( $loop['remove_byline'][$position] ) || ! empty( $loop['remove_byline']['remove'] ) )
		return $byline;

	// Build data from user options based on page type in WP

	$builder = md_get_post_type_builder( 'byline', $post_type, true );
	$registered = $args['byline_items'] ?? md_byline_items();

	// Check if items set manually in $args, or show default items while options empty

	if ( isset( $args['items'] ) )
		$items = $args['items'];
	elseif ( isset( $args['default'] ) && empty( $builder ) )
		$items = $args['default'];

	// Finally, format data for easy usage

	if ( $items )
		foreach ( $items as $item => $item_fields )
			$byline[$item][] = $item_fields;
	else {
		// A Query Loop lists posts, so it uses archive bylines even on a single

		$context = ( is_home() || is_archive() || ! empty( $loop['query'] ) ? 'archives' : 'single' );
		$context = ! empty( $args['context'] ) ? $args['context'] : $context;

		// Single inherits Archives builder entirely if empty

		if ( $context === 'single' ) {
			$has_single = false;

			foreach ( $builder as $fields )
				if ( $fields['builder_area'] === 'single' ) {
					$has_single = true;
					break;
				}

			if ( ! $has_single )
				$context = 'archives';
		}

		// Build bylines by area, unsaved positions using the item's own default

		foreach ( $builder as $id => $fields ) {
			$type = $fields['builder_type'];
			$item_position = ( $fields['position'] ?? '' ) ?: md_byline_position( $type, $registered );

			if ( $context == $fields['builder_area'] && $position == $item_position ) {
				$byline[$type][$id] = $fields;
				$byline[$type][$id]['id'] = $id;
			}
		}
	}

	$byline = apply_filters( 'md_filter_byline_items', $byline, $position, $args );

	// Items made for other post types don't show

	$available = md_builder_items_for( $registered, $args['loop']['post_type'] ?? get_post_type() );

	foreach ( $byline as $item => $groups )
		if ( isset( $registered[$item] ) && ! isset( $available[$item] ) )
			unset( $byline[$item] );

	return $byline;
}
