<?php
/**
 * Tests the category Loop's "Included IDs order": terms come back in the order
 * their IDs were picked in.
 *
 * @since 6.2.4
 */

require_once dirname( __DIR__, 2 ) . '/features/loop/category-loop.php';

class CategoryLoopOrderTest extends MD_InheritanceTestCase {

	private function ids( $terms ) {
		$ids = array();

		foreach ( $terms as $term )
			$ids[] = $term->term_id;

		return $ids;
	}

	public function test_terms_follow_the_picked_order() {
		$terms = array( (object) array( 'term_id' => 1 ), (object) array( 'term_id' => 4 ), (object) array( 'term_id' => 75 ), (object) array( 'term_id' => 76 ) );
		$sorted = md_category_loop_sort_by_include( $terms, array( 76, 1, 75, 4 ) );

		$this->assertSame( array( 76, 1, 75, 4 ), $this->ids( $sorted ) );
	}

	public function test_ids_as_strings_and_unlisted_terms() {
		$terms = array( (object) array( 'term_id' => 9 ), (object) array( 'term_id' => '4' ), (object) array( 'term_id' => 1 ) );
		$sorted = md_category_loop_sort_by_include( $terms, array( '4', '1' ) );

		$this->assertSame( array( '4', 1, 9 ), $this->ids( $sorted ), 'terms outside the list go last' );
	}
}
