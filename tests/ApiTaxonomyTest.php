<?php
/**
 * Tests md_api's $taxonomy as one name or a list: every taxonomy gets term
 * screens and a settings tab, and a term archive of any of them gets its Loop.
 *
 * @since 6.2.3
 */

class ApiTaxonomyTest extends MD_TestCase {

	private function api( $taxonomy ) {
		$api = ( new ReflectionClass( 'md_api' ) )->newInstanceWithoutConstructor();
		$api->post_type = 'download';
		$api->taxonomy = $taxonomy;

		return $api;
	}

	public function test_one_name_still_adds_one_taxonomy() {
		$api = $this->api( 'download_category' );

		$this->assertSame( array( 'category', 'download_category' ), $api->term_meta( array( 'category' ) ) );
		$this->assertSame( array( 'download_category' ), $api->taxonomy_meta( array() ) );
	}

	public function test_a_list_adds_every_taxonomy() {
		$api = $this->api( array( 'download_category', 'download_tag' ) );

		$this->assertSame( array( 'category', 'download_category', 'download_tag' ), $api->term_meta( array( 'category' ) ) );
		$this->assertSame( array( 'download_category', 'download_tag' ), $api->taxonomy_meta( array() ) );
	}
}
