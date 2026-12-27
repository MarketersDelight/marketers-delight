<?php

class HeaderTest extends MD_InheritanceTestCase {

	public function test_header_renderer_preserves_mixed_case_builder_ids() {
		md_test_set_option( 'marketers_delight', array(
			'header' => array(
				'builder' => array(
					'V3Xco55' => array(
						'builder_type' => 'menu',
						'builder_area' => 'primary'
					)
				)
			)
		) );

		md_test_set_filter( 'md_header_builder_elements', array(
			'menu' => array( 'callback' => function() { return true; } )
		) );

		$builder = md_get_builder( 'header' );
		$item = $builder['data']['primary'][0];
		$source = file_get_contents( dirname( __DIR__, 2 ) . '/header.php' );

		$this->assertSame( 'V3Xco55', $item['id'] );
		$this->assertArrayHasKey( $item['id'], $builder['fields'] );
		$this->assertStringContainsString( '$id = $items[\'id\'];', $source );
		$this->assertStringNotContainsString( "sanitize_key( \$items['id'] )", $source );
	}

	private function menu_item( $id, $parent, $url, $classes = array() ) {
		return (object) array(
			'ID' => $id,
			'menu_item_parent' => $parent,
			'url' => $url,
			'classes' => $classes,
			'current' => in_array( 'current-menu-item', $classes, true )
		);
	}

	public function test_a_post_marks_its_archive_link_and_not_its_term_links() {
		require_once dirname( __DIR__, 2 ) . '/features/header/functions.php';
		md_test_set_query( array( 'is_singular' => true, 'post_type' => 'post' ) );

		$items = md_nav_menu_archive_context( array(
			$this->menu_item( 1, 0, 'https://example.test/start/', array( 'current-menu-ancestor' ) ),
			$this->menu_item( 2, 1, 'https://example.test/category/5/', array( 'current-post-ancestor', 'current-menu-parent' ) ),
			$this->menu_item( 3, 0, 'https://example.test/post/' )
		) );

		$this->assertSame( array(), array_values( $items[0]->classes ) );
		$this->assertSame( array(), array_values( $items[1]->classes ) );
		$this->assertSame( array( 'current-menu-item' ), array_values( $items[2]->classes ) );
	}

	public function test_a_dropdown_holding_the_current_post_stays_marked() {
		require_once dirname( __DIR__, 2 ) . '/features/header/functions.php';
		md_test_set_query( array( 'is_singular' => true, 'post_type' => 'post' ) );

		$items = md_nav_menu_archive_context( array(
			$this->menu_item( 1, 0, 'https://example.test/start/', array( 'current-menu-ancestor', 'current-menu-parent' ) ),
			$this->menu_item( 2, 1, 'https://example.test/this-post/', array( 'current-menu-item' ) ),
			$this->menu_item( 3, 0, 'https://example.test/post/' )
		) );

		$this->assertSame( array( 'current-menu-ancestor' ), array_values( $items[0]->classes ) );
		$this->assertSame( array( 'current-menu-item' ), array_values( $items[1]->classes ) );
		$this->assertSame( array( 'current-menu-item' ), array_values( $items[2]->classes ) );
	}

}
