<?php

$terms = $links = array();
$post_id = $fields['post_id'] ?? get_the_ID();
$post_type = $fields['post_type'] ?? md_get_post_type( $post_id );
$taxonomies = get_object_taxonomies( $post_type );
$show = $fields['term'] ?? '';
$style = $fields['style'] ?? '';
$limit = 0;

if ( $show === 'all' )
	$show_taxonomies = $taxonomies;
elseif ( $show )
	$show_taxonomies = array( $show );
else
	$show_taxonomies = array( $taxonomies[0] ?? 'category' );

foreach ( $show_taxonomies as $taxonomy ) {
	$taxonomy_terms = get_the_terms( $post_id, $taxonomy );

	if ( is_array( $taxonomy_terms ) )
		$terms = array_merge( $terms, $taxonomy_terms );
}

if ( empty( $terms ) )
	return;

if ( ! empty( $fields['settings']['first'] ) )
	$limit = 1;
elseif ( ( $fields['builder_area'] ?? '' ) === 'archives' )
	$limit = is_numeric( $fields['limit'] ?? '' ) ? absint( $fields['limit'] ) : 3;

// Older sites saved style as a tag checkbox array

if ( is_array( $style ) )
	$style = ! empty( $style['tag'] ) ? 'tag' : '';

$visible_terms = $limit ? array_slice( $terms, 0, $limit ) : $terms;
$remainder = count( $terms ) - count( $visible_terms );

$is_single_link = count( $visible_terms ) === 1 && ! $remainder && $style === 'icon' && empty( $fields['name'] );

foreach ( $visible_terms as $term ) {
	$link_classes = array( 'byline-' . $term->slug, 'byline-tax-' . str_replace( '_', '-', $term->taxonomy ), 'clickout' );
	$term_icon = '';

	if ( $style === 'tag' )
		$link_classes[] = 'taglink taglink-outline';
	elseif ( $style === 'icon' )
		$term_icon = md_category_icon( $term, 'micro' );

	$links[] = array(
		'url' => esc_url( get_term_link( $term ) ),
		'classes' => $link_classes,
		'html' => $term_icon . esc_html( $term->name )
	);
}

if ( $is_single_link ) {

	$single_classes = array_merge( array( 'byline-category' ), $links[0]['classes'] );

	echo '<a href="' . $links[0]['url'] . '" class="' . md_byline_classes( $fields, $single_classes ) . '">' . $links[0]['html'] . '</a>';

}
else {

	echo '<span class="' . md_byline_classes( $fields, 'byline-category' ) . '">';

	if ( $style !== 'icon' )
		echo md_icon( 'tags' );

	if ( ! empty( $fields['name'] ) )
		echo '<span class="byline-label">' . esc_html( $fields['name'] ) . '</span> ';

	foreach ( $links as $link )
		echo '<a href="' . $link['url'] . '" class="' . esc_attr( join( ' ', $link['classes'] ) ) . '">' . $link['html'] . '</a>';

	if ( $remainder ) {
		$more = sprintf( __( '+%s more', 'md' ), number_format_i18n( $remainder ) );

		echo '<span class="byline-category-more">' . esc_html( $more ) . '</span>';
	}

	echo '</span>';

}
