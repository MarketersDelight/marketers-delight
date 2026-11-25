<?php

/**
 * Add Featured Post to the Page CTA types.
 *
 * @since 6.3
 */

function md_featured_post_cta_type( $types ) {
	$types['featured'] = array(
		'label' => __( 'Featured Post', 'md' ),
		'fields' => array(
			'featured_source' => array(
				'type' => 'select',
				'label' => __( 'Show', 'md' ),
				'options' => array_keys( md_featured_post_sources() )
			),
			'featured_post' => array(
				'type' => 'number',
				'label' => __( 'Post ID', 'md' )
			),
			'featured_link' => array(
				'type' => 'text',
				'label' => __( 'Link Text', 'md' )
			)
		),
		'description' => __( 'One post from this page’s posts, with a link to read it.', 'md' ),
		'admin_callback' => 'md_featured_post_admin'
	);

	return $types;
}

add_filter( 'md_page_cta_types', 'md_featured_post_cta_type' );

/**
 * Where a Featured Post CTA finds its post. Drop-ins add sources here and
 * shape their query with md_featured_post_query.
 *
 * @since 6.3
 */

function md_featured_post_sources() {
	return apply_filters( 'md_featured_post_sources', array(
		'latest' => __( 'Latest post', 'md' ),
		'updated' => __( 'Recently updated', 'md' ),
		'post' => __( 'A post I choose', 'md' )
	) );
}

/**
 * The post a Featured Post CTA shows, from the same posts as the Latest
 * item. Sticky posts and the post being viewed are skipped.
 *
 * @since 6.3
 */

function md_featured_post_id( $cta ) {
	$source = ! empty( $cta['featured_source'] ) ? $cta['featured_source'] : 'latest';
	$chosen = ! empty( $cta['featured_post'] ) ? (int) $cta['featured_post'] : 0;
	$viewed = is_singular() ? get_queried_object_id() : 0;
	$id = 0;

	if ( $source === 'post' ) {
		if ( $chosen && $chosen !== $viewed && get_post_status( $chosen ) === 'publish' )
			$id = $chosen;
	}
	else {
		$args = md_archive_scope_args();
		$exclude = (array) get_option( 'sticky_posts', array() );

		if ( $viewed )
			$exclude[] = $viewed;

		$args['post__not_in'] = $exclude;

		if ( $source === 'updated' )
			$args['orderby'] = 'modified';

		$args = apply_filters( 'md_featured_post_query', $args, $source, $cta );
		$query = new WP_Query( $args );

		if ( $query->posts )
			$id = (int) $query->posts[0];
	}

	return $id;
}

/**
 * The card: the linked title between the post's own Before and After Title
 * bylines, and a link line. Empty when no post matches, so the CTA doesn't show.
 *
 * @since 6.3
 */

function md_featured_post_cta( $context, $cta ) {
	$post_id = md_featured_post_id( $cta );
	$html = '';

	if ( $post_id ) {
		$featured = get_post( $post_id );
		$link = ! empty( $cta['featured_link'] ) ? $cta['featured_link'] : __( 'Read it &rarr;', 'md' );

		$html = md_get_post_title_html( $featured );
		$html .= '<span class="featured-link" aria-hidden="true">' . wp_kses_post( $link ) . '</span>';
	}

	return $html;
}

add_filter( 'md_cta_featured', 'md_featured_post_cta', 10, 2 );

/**
 * Featured Post CTA panel.
 *
 * @since 6.3
 */

function md_featured_post_admin( $fields ) {
	$source = $fields->saved( 'featured_source' );

	include md_template( 'features', 'page-cta/admin/featured', true );
}
