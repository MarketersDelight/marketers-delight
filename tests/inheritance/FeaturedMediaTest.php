<?php
/**
 * Tests author archive image and avatar fallback behavior.
 *
 * @since 6.0
 */

// WP_Query records its args and returns the post IDs a test sets

if ( ! class_exists( 'WP_Query' ) ) {
	class WP_Query {

		public $posts = array();

		public function __construct( $args = array() ) {
			$GLOBALS['__test_wp_query_args'] = $args;
			$this->posts = $GLOBALS['__test_wp_query_posts'] ?? array();
		}

		public function have_posts() {
			return ! empty( $this->posts );
		}

	}
}

class FeaturedMediaTest extends MD_InheritanceTestCase {

	private function set_author_media( $media = array() ) {
		md_test_set_query( array( 'is_author' => true, 'queried_object_id' => 7 ) );

		md_test_set_option( 'marketers_delight', array(
			'author' => array(
				'featured_media' => $media
			)
		) );
	}

	public function test_sitewide_image_is_used_when_author_has_no_photo() {
		$this->set_author_media( array(
			'image' => array( 'id' => 42 )
		) );
		$GLOBALS['__test_avatar_found'] = true;

		$media = md_has_media( 'page' );

		$this->assertArrayNotHasKey( 'author', $media, 'A Gravatar alone never replaces the image' );
		$this->assertSame( 42, $media['image']['id'] );
	}

	public function test_author_media_is_empty_when_no_avatar_or_sitewide_image_exists() {
		$this->set_author_media();

		$this->assertNull( md_has_media( 'page' ) );
	}

	public function test_author_page_title_position_does_not_override_loop_position() {
		$this->set_author_media( array(
			'position' => 'center'
		) );
		md_test_set_option( 'marketers_delight', array(
			'author' => array(
				'featured_media' => array( 'position' => 'center' ),
				'layout' => array( 'featured_image' => 'right' ),
				'loop' => array( 'featured_image' => 'left' )
			)
		) );

		$this->assertSame( 'center', md_media_position( 'page' ) );
		$this->assertSame( 'left', md_media_position( 'post' ) );
	}

	public function test_author_layout_featured_image_is_loop_position_fallback() {
		md_test_set_query( array( 'is_author' => true, 'queried_object_id' => 7 ) );
		md_test_set_option( 'marketers_delight', array(
			'author' => array(
				'featured_media' => array( 'position' => 'center' ),
				'layout' => array( 'featured_image' => 'right' )
			)
		) );

		$this->assertSame( 'right', md_media_position( 'post' ) );
	}

	public function test_loop_media_returns_the_resolved_loop_position() {
		$this->set_author_media( array(
			'position' => 'center'
		) );
		$GLOBALS['__test_thumbnail_id'] = 42;

		$media = md_has_media( 'post', array(
			'loop' => array( 'featured_image' => 'left' )
		) );

		$this->assertSame( 'left', $media['position'] );
	}

	private function latest( $media = array() ) {
		unset( $GLOBALS['__test_wp_query_args'] );
		$GLOBALS['__test_wp_query_posts'] = array( 55 );
		md_test_set_query( array( 'post_type' => 'post' ) );

		return md_latest_media_id( $media );
	}

	public function test_post_media_shows_the_latest_or_last_updated_post() {
		$this->assertSame( 55, $this->latest() );
		$this->assertArrayNotHasKey( 'orderby', $GLOBALS['__test_wp_query_args'] );
		$this->assertSame( array( 'post' ), $GLOBALS['__test_wp_query_args']['post_type'] );

		$this->assertSame( 55, $this->latest( array( 'latest_source' => 'updated' ) ) );
		$this->assertSame( 'modified', $GLOBALS['__test_wp_query_args']['orderby'] );
	}

	public function test_post_media_shows_a_chosen_published_post_only() {
		$GLOBALS['__test_post_statuses'] = array( 9 => 'publish', 10 => 'draft' );

		$this->assertSame( 9, $this->latest( array( 'latest_source' => 'post', 'latest_post' => '9' ) ) );
		$this->assertSame( 0, $this->latest( array( 'latest_source' => 'post', 'latest_post' => '10' ) ) );
		$this->assertSame( 0, $this->latest( array( 'latest_source' => 'post' ) ) );
		$this->assertArrayNotHasKey( '__test_wp_query_args', $GLOBALS, 'A chosen post never runs a query' );
	}

	public function test_post_media_skips_types_without_pages() {
		$GLOBALS['__test_hidden_post_types'] = array( 'stream_activity' );
		md_test_set_filter( 'md_latest_media_query', function( $args ) {
			$args['post_type'] = array( 'post', 'stream_activity' );
			return $args;
		} );

		$this->latest();

		$this->assertSame( array( 'post' ), $GLOBALS['__test_wp_query_args']['post_type'] );

		unset( $GLOBALS['__test_hidden_post_types'] );
	}
}
