<?php
/**
 * Isolated bootstrap for testing the post-type -> taxonomy -> term option
 * inheritance chain (functions/meta-functions.php, features/loop/functions.php,
 * md_api::loop_query_vars()) in real code, not a re-implementation of it.
 *
 * Kept separate from tests/bootstrap.php because that bootstrap already
 * declares its own stub md_setting()/md_post_meta()/md_term_meta()/md_user_meta()
 * and requires api/*.php files that would redeclare those names again if this
 * real option/meta function files were pulled into the same process.
 *
 * @since 6.0
 */

$GLOBALS['__test_options'] = array();
$GLOBALS['__test_post_meta'] = array();
$GLOBALS['__test_term_meta'] = array();
$GLOBALS['__test_user_meta'] = array();
$GLOBALS['__test_filters'] = array();
$GLOBALS['__test_term_children'] = array();
$GLOBALS['__test_object_taxonomies'] = array();
$GLOBALS['__test_taxonomies'] = array();
$GLOBALS['__test_post_terms'] = array();
$GLOBALS['__test_ancestors'] = array();
$GLOBALS['__test_post_ancestors'] = array();
$GLOBALS['__test_post_types'] = array();
$GLOBALS['__test_terms'] = array();
$GLOBALS['__test_categories'] = array();
$GLOBALS['__test_titles'] = array();
$GLOBALS['__test_post_time'] = 0;
$GLOBALS['__test_avatar_found'] = false;
$GLOBALS['__test_thumbnail_id'] = 0;
$GLOBALS['__test_query'] = array(
	'is_admin' => false,
	'is_singular' => false,
	'is_404' => false,
	'is_home' => false,
	'is_post_type_archive' => false,
	'is_author' => false,
	'is_category' => false,
	'is_tag' => false,
	'is_tax' => false,
	'is_search' => false,
	'is_archive' => false,
	'is_page' => false,
	'is_date' => false,
	'is_year' => false,
	'is_month' => false,
	'is_day' => false,
	'is_paged' => false,
	'post_parent_id' => 0,
	'previous_post' => false,
	'next_post' => false,
	'comments_open' => false,
	'comments_number' => 0,
	'post_password_required' => false,
	'queried_object' => null,
	'queried_object_id' => 1,
	'query_var' => array(),
	'post_type' => '',
);
$GLOBALS['__test_active_sidebars'] = array();
$GLOBALS['__test_rendered_byline_items'] = array();
$GLOBALS['__test_real_templates'] = false;
$GLOBALS['__test_lazy_threshold'] = PHP_INT_MAX;

/**
 * Test helpers, not WP stubs.
 */

function md_test_reset() {
	$GLOBALS['__test_did_actions'] = array();
	$GLOBALS['__test_doing_actions'] = array();
	$GLOBALS['__test_options'] = array();
	$GLOBALS['__test_post_meta'] = array();
	$GLOBALS['__test_term_meta'] = array();
	$GLOBALS['__test_user_meta'] = array();
	$GLOBALS['__test_user_keys'] = array();
	$GLOBALS['__test_filters'] = array();
	$GLOBALS['__test_term_children'] = array();
	$GLOBALS['__test_object_taxonomies'] = array();
	$GLOBALS['__test_taxonomies'] = array();
	$GLOBALS['__test_post_terms'] = array();
	$GLOBALS['__test_ancestors'] = array();
	$GLOBALS['__test_post_ancestors'] = array();
	$GLOBALS['__test_post_types'] = array();
	$GLOBALS['__test_terms'] = array();
	$GLOBALS['__test_categories'] = array();
	$GLOBALS['__test_titles'] = array();
	$GLOBALS['__test_post_time'] = 0;
	$GLOBALS['__test_avatar_found'] = false;
	$GLOBALS['__test_thumbnail_id'] = 0;
	$GLOBALS['__test_query'] = array(
		'is_admin' => false,
		'is_singular' => false,
		'is_404' => false,
		'is_home' => false,
		'is_post_type_archive' => false,
		'is_author' => false,
		'is_category' => false,
		'is_tag' => false,
		'is_tax' => false,
		'is_search' => false,
		'is_archive' => false,
		'is_page' => false,
		'is_date' => false,
		'is_year' => false,
		'is_month' => false,
		'is_day' => false,
		'is_paged' => false,
		'post_parent_id' => 0,
		'previous_post' => false,
		'next_post' => false,
		'comments_open' => false,
		'comments_number' => 0,
		'post_password_required' => false,
		'queried_object' => null,
		'queried_object_id' => 1,
		'query_var' => array(),
		'post_type' => '',
	);
	$GLOBALS['__test_active_sidebars'] = array();
	$GLOBALS['__test_rendered_byline_items'] = array();
	$GLOBALS['__test_real_templates'] = false;
	$GLOBALS['__test_lazy_threshold'] = PHP_INT_MAX;

	md_flush_option_caches();
	md_setting_defaults( true );
}

// Sets the whole option, bypassing update_option(), so it drops the merged cache by hand

function md_test_set_option( $key, $value ) {
	$GLOBALS['__test_options'][$key] = $value;

	md_option_cache( $key, true );
}

function md_test_set_term_meta( $term_id, $meta ) {
	$GLOBALS['__test_term_meta'][$term_id] = $meta;
}

// Defaults to the post ID get_the_ID() returns below, the test's "current post"

function md_test_set_post_meta( $meta, $post_id = 1 ) {
	$GLOBALS['__test_post_meta'][$post_id] = $meta;
}

function md_test_set_user_meta( $user_id, $meta ) {
	$GLOBALS['__test_user_meta'][$user_id] = $meta;
}

function md_test_set_filter( $tag, $value ) {
	$GLOBALS['__test_filters'][$tag] = $value;

	// Registered defaults are held for the request, so rebuild them

	if ( strpos( $tag, 'md_setting_defaults' ) === 0 )
		md_option_defaults( $tag === 'md_setting_defaults' ? 'marketers_delight' : substr( $tag, strlen( 'md_setting_defaults_' ) ), true );
}

// $children = array of child term IDs (non-empty means "has children").

function md_test_set_term_children( $term_id, $taxonomy, $children ) {
	$GLOBALS['__test_term_children']["{$taxonomy}:{$term_id}"] = $children;
}

function md_test_set_taxonomy( $taxonomy, $public = true, $object_types = array(), $hierarchical = false ) {
	$GLOBALS['__test_taxonomies'][$taxonomy] = (object) array(
		'public' => $public,
		'object_type' => $object_types,
		'hierarchical' => $hierarchical
	);
}

function md_test_set_object_taxonomies( $post_type, array $taxonomies ) {
	$GLOBALS['__test_object_taxonomies'][$post_type] = $taxonomies;
}

function md_test_set_post_terms( $post_id, $taxonomy, array $terms ) {
	$GLOBALS['__test_post_terms']["{$post_id}:{$taxonomy}"] = array_map( function( $term_id ) use ( $taxonomy ) {
		return (object) array(
			'term_id' => $term_id,
			'taxonomy' => $taxonomy
		);
	}, $terms );
}

function md_test_set_ancestors( $term_id, $taxonomy, array $ancestors ) {
	$GLOBALS['__test_ancestors']["{$taxonomy}:{$term_id}"] = $ancestors;
}

function md_test_set_post_ancestors( $post_id, array $ancestors ) {
	$GLOBALS['__test_post_ancestors'][$post_id] = $ancestors;
}

function md_test_set_post_type_object( $post_type, $label, $has_archive = true, $hierarchical = false, $singular = null, $singular_indexable = true ) {
	$GLOBALS['__test_post_types'][$post_type] = (object) array(
		'name' => $post_type,
		'labels' => (object) array(
			'name' => $label,
			'singular_name' => $singular ?: $label
		),
		'has_archive' => $has_archive,
		'hierarchical' => $hierarchical,
		'md_singular_indexable' => $singular_indexable
	);
}

function md_test_set_settings_parent( $post_type, $parent ) {
	md_test_set_post_type_object( $post_type, ucfirst( str_replace( '_', ' ', $post_type ) ) );
	$GLOBALS['__test_post_types'][$post_type]->md_settings_parent = $parent;
}

function md_test_set_term( $term_id, $taxonomy, $name ) {
	$GLOBALS['__test_terms']["{$taxonomy}:{$term_id}"] = (object) array(
		'term_id' => $term_id,
		'taxonomy' => $taxonomy,
		'name' => $name
	);
}

function md_test_set_categories( $post_id, array $categories ) {
	$GLOBALS['__test_categories'][$post_id] = $categories;
}

function md_test_set_title( $post_id, $title ) {
	$GLOBALS['__test_titles'][$post_id] = $title;
}

function md_test_set_post_time( $timestamp ) {
	$GLOBALS['__test_post_time'] = (int) $timestamp;
}

// Controls is_category()/is_tax()/is_singular()/etc and get_queried_object().

function md_test_set_query( array $state ) {
	$GLOBALS['__test_query'] = array_merge( $GLOBALS['__test_query'], $state );
}

// Snapshot tests render the theme's real templates, not fixtures; reset after each test

function md_test_use_real_templates() {
	$GLOBALS['__test_real_templates'] = true;
}

function md_test_set_active_sidebars( array $sidebars ) {
	$GLOBALS['__test_active_sidebars'] = $sidebars;
}

// WP function stubs

function apply_filters( $tag, $value ) {
	if ( ! array_key_exists( $tag, $GLOBALS['__test_filters'] ) )
		return $value;

	$filter = $GLOBALS['__test_filters'][$tag];

	if ( is_callable( $filter ) )
		return call_user_func_array( $filter, array_slice( func_get_args(), 1 ) );

	return $filter;
}

function add_filter() {
	return true;
}

function has_filter( $tag ) {
	return array_key_exists( $tag, $GLOBALS['__test_filters'] );
}

function add_action() {
	return true;
}

function has_action() {
	return false;
}

function md_template( $file, $path = null, $include = null ) {
	$template = is_string( $path ) ? $path : $file;

	if ( ! $GLOBALS['__test_real_templates'] || ! is_string( $path ) )
		return __DIR__ . "/fixtures/$template.php";

	// Maps like md_template(): features/page-title/title → features/page-title/templates/title.php

	$parts = explode( '/', $template );
	$name = array_pop( $parts );
	$first = array_shift( $parts );
	$dir = trim( $first . '/templates/' . implode( '/', $parts ), '/' );
	$base = $file === 'dropins' ? dirname( __DIR__, 4 ) . '/md-dropins' : dirname( __DIR__, 2 ) . "/$file";

	return "$base/$dir/$name.php";
}

function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['__test_options'] ) ? $GLOBALS['__test_options'][$key] : $default;
}

function get_post_meta( $id, $key, $single = false ) {
	return isset( $GLOBALS['__test_post_meta'][$id] ) ? $GLOBALS['__test_post_meta'][$id] : array();
}

function get_term_meta( $id, $key, $single = false ) {
	return isset( $GLOBALS['__test_term_meta'][$id] ) ? $GLOBALS['__test_term_meta'][$id] : array();
}

function get_user_meta( $id, $key, $single = false ) {
	if ( isset( $GLOBALS['__test_user_keys'][$id] ) && $key !== 'marketers_delight' )
		return $GLOBALS['__test_user_keys'][$id][$key] ?? '';

	return isset( $GLOBALS['__test_user_meta'][$id] ) ? $GLOBALS['__test_user_meta'][$id] : array();
}

// The current post's author is user 3; attachment IDs over 900 aren't images.

function get_post_field( $field, $post = null, $context = 'display' ) {
	return $field === 'post_author' ? 3 : '';
}

function wp_attachment_is_image( $id ) {
	return $id > 0 && $id < 900;
}

function is_admin() {
	return $GLOBALS['__test_query']['is_admin'];
}

function is_singular( $post_types = '' ) {
	if ( ! $GLOBALS['__test_query']['is_singular'] )
		return false;

	if ( empty( $post_types ) )
		return true;

	return in_array( $GLOBALS['__test_query']['post_type'], (array) $post_types, true );
}

function is_404() {
	return $GLOBALS['__test_query']['is_404'];
}

function is_home() {
	return $GLOBALS['__test_query']['is_home'];
}

function is_post_type_archive() {
	return $GLOBALS['__test_query']['is_post_type_archive'];
}

function is_author() {
	return $GLOBALS['__test_query']['is_author'];
}

function is_category() {
	return $GLOBALS['__test_query']['is_category'];
}

function is_tag() {
	return $GLOBALS['__test_query']['is_tag'];
}

function is_tax() {
	return $GLOBALS['__test_query']['is_tax'];
}

function is_search() {
	return $GLOBALS['__test_query']['is_search'];
}

function is_archive() {
	return $GLOBALS['__test_query']['is_archive'] ||
		$GLOBALS['__test_query']['is_post_type_archive'] ||
		$GLOBALS['__test_query']['is_author'] ||
		$GLOBALS['__test_query']['is_category'] ||
		$GLOBALS['__test_query']['is_tag'] ||
		$GLOBALS['__test_query']['is_tax'];
}

function is_page() {
	return $GLOBALS['__test_query']['is_page'];
}

function is_date() {
	return $GLOBALS['__test_query']['is_date'];
}

function is_year() {
	return $GLOBALS['__test_query']['is_year'];
}

function is_month() {
	return $GLOBALS['__test_query']['is_month'];
}

function is_day() {
	return $GLOBALS['__test_query']['is_day'];
}

function is_paged() {
	return $GLOBALS['__test_query']['is_paged'];
}

function is_active_sidebar( $sidebar ) {
	return in_array( $sidebar, $GLOBALS['__test_active_sidebars'], true );
}

function get_queried_object() {
	return $GLOBALS['__test_query']['queried_object'];
}

function get_queried_object_id() {
	return $GLOBALS['__test_query']['queried_object_id'];
}

function get_avatar_data( $id_or_email, $args = array() ) {
	return array( 'found_avatar' => $GLOBALS['__test_avatar_found'] );
}

function get_post_thumbnail_id() {
	return $GLOBALS['__test_thumbnail_id'];
}

function get_the_ID() {
	return $GLOBALS['__test_query']['the_id'] ?? 1;
}

function get_post_time( $format = 'U', $gmt = false, $post = null ) {
	return $GLOBALS['__test_post_time'];
}

function home_url( $path = '' ) {
	return 'https://example.test' . $path;
}

function untrailingslashit( $value ) {
	return rtrim( $value, '/\\' );
}

if ( ! function_exists( 'trailingslashit' ) ) {
	function trailingslashit( $value ) {
		return untrailingslashit( $value ) . '/';
	}
}

function wp_normalize_path( $path ) {
	return str_replace( '\\', '/', $path );
}

if ( ! defined( 'MD_INSTALLED_DROPINS' ) )
	define( 'MD_INSTALLED_DROPINS', dirname( __DIR__ ) . '/fixtures/dropins' );

function get_the_title( $post_id = 0 ) {
	if ( is_object( $post_id ) ) {
		if ( isset( $post_id->ID ) && isset( $GLOBALS['__test_titles'][$post_id->ID] ) )
			return $GLOBALS['__test_titles'][$post_id->ID];

		return isset( $post_id->post_title ) ? $post_id->post_title : '';
	}

	return isset( $GLOBALS['__test_titles'][$post_id] ) ? $GLOBALS['__test_titles'][$post_id] : "Post {$post_id}";
}

function post_type_archive_title( $prefix = '', $display = true ) {
	$post_type = get_post_type_object( $GLOBALS['__test_query']['post_type'] );
	$title = $post_type ? $prefix . $post_type->labels->name : '';

	if ( $display )
		echo $title;

	return $title;
}

function single_term_title( $prefix = '', $display = true ) {
	$term = get_queried_object();
	$title = $term && isset( $term->name ) ? $prefix . $term->name : '';

	if ( $display )
		echo $title;

	return $title;
}

function md_parse_text( $text, $context = '' ) {
	return $text;
}

function wp_strip_all_tags( $text, $remove_breaks = false ) {
	$text = strip_tags( $text );

	if ( $remove_breaks )
		$text = str_replace( array( "\r", "\n", "\t" ), ' ', $text );

	return $text;
}

function wp_specialchars_decode( $text, $quote_style = ENT_NOQUOTES ) {
	return html_entity_decode( $text, $quote_style, 'UTF-8' );
}

function wp_kses_post( $text ) {
	return $text;
}

function esc_html__( $text, $domain = 'default' ) {
	return $text;
}

function get_the_author() {
	return 'Author';
}

function get_the_date( $format = '' ) {
	return 'September 10, 2026';
}

function get_permalink( $post_id = 0 ) {
	return "https://example.test/?p={$post_id}";
}

function get_search_query() {
	return isset( $GLOBALS['__test_query']['search_query'] ) ? $GLOBALS['__test_query']['search_query'] : '';
}

function wp_get_post_parent_id( $post_id ) {
	return $GLOBALS['__test_query']['post_parent_id'];
}

function get_previous_post() {
	return $GLOBALS['__test_query']['previous_post'];
}

function get_next_post() {
	return $GLOBALS['__test_query']['next_post'];
}

function comments_open() {
	return $GLOBALS['__test_query']['comments_open'];
}

function get_comments_number() {
	return $GLOBALS['__test_query']['comments_number'];
}

function post_password_required( $post = null ) {
	if ( is_object( $post ) )
		return ! empty( $post->post_password );

	return $GLOBALS['__test_query']['post_password_required'];
}

function strip_shortcodes( $content ) {
	return preg_replace( '/\[[^\]]+\]/', '', $content );
}

function excerpt_remove_blocks( $content ) {
	return $content;
}

function wp_trim_words( $text, $num_words = 55, $more = '…' ) {
	$words = preg_split( '/\s+/', trim( wp_strip_all_tags( $text ) ), -1, PREG_SPLIT_NO_EMPTY );

	return count( $words ) > $num_words ? implode( ' ', array_slice( $words, 0, $num_words ) ) . $more : implode( ' ', $words );
}

function get_query_var( $var ) {
	return isset( $GLOBALS['__test_query']['query_var'][$var] ) ? $GLOBALS['__test_query']['query_var'][$var] : '';
}

function get_post( $post = null ) {
	return $post ?? ( $GLOBALS['post'] ?? null );
}

function get_post_type( $post_id = null ) {
	return $GLOBALS['__test_query']['post_type'];
}

// Featured Media's Post option

function get_post_status( $post_id = null ) {
	return $GLOBALS['__test_post_statuses'][$post_id] ?? false;
}

function is_post_type_viewable( $post_type ) {
	return $post_type && ! in_array( $post_type, $GLOBALS['__test_hidden_post_types'] ?? array(), true );
}

function get_post_type_object( $post_type ) {
	return isset( $GLOBALS['__test_post_types'][$post_type] ) ? $GLOBALS['__test_post_types'][$post_type] : null;
}

function get_post_type_archive_link( $post_type ) {
	return "https://example.test/{$post_type}/";
}

function get_post_ancestors( $post_id ) {
	return isset( $GLOBALS['__test_post_ancestors'][$post_id] ) ? $GLOBALS['__test_post_ancestors'][$post_id] : array();
}

function get_the_category( $post_id ) {
	return isset( $GLOBALS['__test_categories'][$post_id] ) ? $GLOBALS['__test_categories'][$post_id] : array();
}

function get_term_children( $term_id, $taxonomy ) {
	$key = "{$taxonomy}:{$term_id}";

	return isset( $GLOBALS['__test_term_children'][$key] ) ? $GLOBALS['__test_term_children'][$key] : array();
}

function get_object_taxonomies( $post_type ) {
	return isset( $GLOBALS['__test_object_taxonomies'][$post_type] ) ? $GLOBALS['__test_object_taxonomies'][$post_type] : array();
}

function is_object_in_taxonomy( $post_type, $taxonomy ) {
	return in_array( $taxonomy, get_object_taxonomies( $post_type ), true );
}

function get_taxonomy( $taxonomy ) {
	return isset( $GLOBALS['__test_taxonomies'][$taxonomy] ) ? $GLOBALS['__test_taxonomies'][$taxonomy] : null;
}

function get_term( $term_id, $taxonomy = '' ) {
	foreach ( $GLOBALS['__test_terms'] as $term )
		if ( $term->term_id == $term_id && ( ! $taxonomy || $term->taxonomy === $taxonomy ) )
			return $term;

	return null;
}

function wp_parse_id_list( $input_list ) {
	$input_list = is_array( $input_list ) ? $input_list : preg_split( '/[\s,]+/', (string) $input_list );

	return array_unique( array_map( 'absint', $input_list ) );
}

function get_term_link( $term ) {
	return "https://example.test/{$term->taxonomy}/{$term->term_id}/";
}

function get_year_link( $year ) {
	return "https://example.test/{$year}/";
}

function get_month_link( $year, $month ) {
	return sprintf( 'https://example.test/%s/%02d/', $year, $month );
}

function add_query_arg( $args, $url ) {
	return $url . '?' . http_build_query( $args );
}

function get_pagenum_link( $page, $escape = true ) {
	return $GLOBALS['__test_query']['current_url'] ?? "https://example.test/page/{$page}/";
}

function remove_query_arg( $key, $url ) {
	return $url;
}

function wp_date( $format, $timestamp ) {
	return gmdate( $format, $timestamp );
}

function number_format_i18n( $number ) {
	return number_format( $number );
}

function wp_get_post_terms( $post_id, $taxonomy ) {
	if ( is_array( $taxonomy ) ) {
		$terms = array();

		foreach ( $taxonomy as $name )
			$terms = array_merge( $terms, wp_get_post_terms( $post_id, $name ) );

		return $terms;
	}

	$key = "{$post_id}:{$taxonomy}";

	return isset( $GLOBALS['__test_post_terms'][$key] ) ? $GLOBALS['__test_post_terms'][$key] : array();
}

function get_ancestors( $term_id, $taxonomy, $resource_type = '' ) {
	$key = "{$taxonomy}:{$term_id}";

	return isset( $GLOBALS['__test_ancestors'][$key] ) ? $GLOBALS['__test_ancestors'][$key] : array();
}

function is_wp_error( $value ) {
	return false;
}

function absint( $value ) {
	return abs( (int) $value );
}

function wp_parse_args( $args, $defaults = array() ) {
	return array_merge( $defaults, (array) $args );
}

function sanitize_key( $key ) {
	$key = strtolower( (string) $key );

	return preg_replace( '/[^a-z0-9_\-]/', '', $key );
}

function esc_attr( $value ) {
	return (string) $value;
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

// Title markup stubs: plain, deterministic stand-ins for WP output

function do_action() {}

// Tests set $GLOBALS['__test_did_actions'] / ['__test_doing_actions'] to place output around hooks
function did_action( $hook ) {
	return $GLOBALS['__test_did_actions'][$hook] ?? 0;
}

function doing_action( $hook = null ) {
	return in_array( $hook, $GLOBALS['__test_doing_actions'] ?? array(), true );
}

function wpautop( $text ) {
	return '<p>' . trim( (string) $text ) . "</p>\n";
}

function esc_url( $url ) {
	return (string) $url;
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false );
}

function do_shortcode( $content ) {
	return (string) $content;
}

function in_the_loop() {
	return false;
}

// md_featured_media() counts images for the whole process, so tests opt into lazy loading

function wp_omit_loading_attr_threshold() {
	return $GLOBALS['__test_lazy_threshold'];
}

function has_excerpt() {
	return false;
}

function get_the_excerpt() {
	return '';
}

function category_description() {
	return '';
}

function get_the_author_meta( $field = '', $user_id = 0 ) {
	if ( $field === 'display_name' )
		return 'Test Author';

	return $GLOBALS['__test_user_keys'][$user_id][$field] ?? '';
}

if ( ! class_exists( 'WP_Term' ) ) {
	class WP_Term {

		public $term_id = 0;
		public $taxonomy = '';
		public $name = '';
		public $slug = '';
		public $count = 0;

		public function __construct( $props = array() ) {
			foreach ( $props as $key => $value )
				$this->$key = $value;
		}

	}
}

function wp_get_attachment_image_url( $id, $size = 'thumbnail' ) {
	$size = is_array( $size ) ? implode( 'x', $size ) : $size;

	return "https://example.test/image-$id-$size.jpg";
}

function wp_get_attachment_image( $id, $size = 'thumbnail', $icon = false, $attr = array() ) {
	$attrs = '';

	foreach ( (array) $attr as $name => $value )
		if ( $name !== 'loading' || $value )
			$attrs .= " $name=\"$value\"";

	return '<img src="' . wp_get_attachment_image_url( $id, $size ) . '"' . $attrs . ' />';
}

function wp_get_attachment_caption( $id = 0 ) {
	return '';
}

function md_visibility_conditions() {
	return array();
}

function locate_template( $template_names, $load = false ) {
	foreach ( (array) $template_names as $name )
		if ( file_exists( dirname( __DIR__, 2 ) . "/$name" ) )
			return dirname( __DIR__, 2 ) . "/$name";

	return '';
}

require_once dirname( __DIR__, 2 ) . '/functions/option-functions.php';
require_once dirname( __DIR__, 2 ) . '/functions/meta-functions.php';
require_once dirname( __DIR__, 2 ) . '/api/values.php';
require_once dirname( __DIR__, 2 ) . '/functions/deprecated-functions.php';
require_once dirname( __DIR__, 2 ) . '/functions/page-functions.php';
require_once dirname( __DIR__, 2 ) . '/features/layout/functions.php';
require_once dirname( __DIR__, 2 ) . '/features/integrations/functions.php';
require_once dirname( __DIR__, 2 ) . '/features/loop/functions.php';
require_once dirname( __DIR__, 2 ) . '/features/loop/content.php';
require_once dirname( __DIR__, 2 ) . '/features/author/functions.php';
require_once dirname( __DIR__, 2 ) . '/features/loop/comments.php';
require_once dirname( __DIR__, 2 ) . '/features/featured-media/functions.php';
require_once dirname( __DIR__, 2 ) . '/features/page-cover/functions.php';
require_once dirname( __DIR__, 2 ) . '/features/page-title/functions.php';
require_once dirname( __DIR__, 2 ) . '/features/page-title/document-title.php';
require_once dirname( __DIR__, 2 ) . '/features/wordpress.php';
require_once dirname( __DIR__, 2 ) . '/features/page-cta/functions.php';
require_once dirname( __DIR__, 2 ) . '/api/fields/data.php';
require_once dirname( __DIR__, 2 ) . '/features/byline/functions.php';
require_once dirname( __DIR__, 2 ) . '/api/api.php';
if ( ! defined( 'WP_CONTENT_DIR' ) )
	define( 'WP_CONTENT_DIR', sys_get_temp_dir() . '/md-test-content' );

require_once dirname( __DIR__, 2 ) . '/api/styles/styles.php';
require_once dirname( __DIR__, 2 ) . '/api/design/colors.php';
require_once dirname( __DIR__, 2 ) . '/functions/design-functions.php';

/**
 * Base test case for the inheritance suite: reflection helper for invoking
 * md_api's protected/private methods (loop_query_vars() is protected), and a
 * fresh md_test_reset() before every test.
 *
 * @since 6.0
 */

class MD_InheritanceTestCase extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		md_test_reset();
	}

	// md_api's constructor wires hooks with no stubs, so build instances without it

	protected function make_api( $post_type = 'post', $taxonomy = 'category' ) {
		$reflection = new ReflectionClass( 'md_api' );
		$instance = $reflection->newInstanceWithoutConstructor();
		$instance->post_type = $post_type;
		$instance->taxonomy = $taxonomy;

		return $instance;
	}

	protected function call( $object, $method, array $args = array() ) {
		$reflection = new ReflectionMethod( $object, $method );

		return $reflection->invokeArgs( $object, $args );
	}

}
