<?php
/**
 * Style uploads (md_styles::install()): a .json or a .zip, replacing an
 * installed style only when asked, through the Drop-in upgrader.
 *
 * @since 6.3
 */

class StyleInstallTest extends MD_Dropin_TestCase {

	private $dir;

	protected function setUp(): void {
		parent::setUp();
		require_once MD_DIR . 'api/save/widgets.php';
		require_once MD_DIR . 'api/save/settings-file.php';

		$this->dir = MD_DROPIN_TESTS_ROOT . '/md-styles';
		self::remove( $this->dir );
	}

	private function styles() {
		return new md_styles( $this->dir );
	}

	private function style_json( $slug, $version = '1.0', $style = array() ) {
		$file = array(
			'format' => 'md-style',
			'version' => 1,
			'style' => array_merge( array(
				'slug' => $slug,
				'name' => ucfirst( $slug ),
				'version' => $version,
				'author' => 'Kolakube',
				'requires_md' => '6.3'
			), $style ),
			'sections' => array( 'design' => array() )
		);

		return wp_json_encode( $file );
	}

	private function json_file( $name, $contents ) {
		$file = MD_DROPIN_TESTS_ROOT . "/$name.json";

		file_put_contents( $file, $contents );

		return $file;
	}

	public function test_a_json_installs_into_its_own_folder() {
		$result = $this->styles()->install( $this->json_file( 'ledger', $this->style_json( 'ledger' ) ), array( 'json' => true ) );

		$this->assertIsArray( $result, is_wp_error( $result ) ? $result->get_error_message() : '' );
		$this->assertSame( 'ledger', $result['slug'] );
		$this->assertSame( 'Ledger', $result['name'] );
		$this->assertFalse( $result['replaced'] );
		$this->assertFileExists( $this->dir . '/ledger/style.json' );
		$this->assertFileExists( $this->dir . '/ledger/index.php', 'The folder gets a silent index.' );
		$this->assertSame( array( 'ledger' ), array_keys( $this->styles()->all() ) );
	}

	public function test_an_installed_style_is_only_replaced_when_asked() {
		$styles = $this->styles();
		$styles->install( $this->json_file( 'one', $this->style_json( 'ledger', '1.0' ) ), array( 'json' => true ) );
		$newer = $this->json_file( 'two', $this->style_json( 'ledger', '1.1' ) );

		$exists = $styles->install( $newer, array( 'json' => true ) );

		$this->assertWPError( $exists, 'md_style_exists' );
		$this->assertSame( '1.0', $exists->get_error_data()['current']['Version'] );
		$this->assertSame( '1.1', $exists->get_error_data()['uploaded']['Version'] );

		$replaced = $styles->install( $newer, array( 'json' => true, 'overwrite' => true ) );

		$this->assertTrue( $replaced['replaced'] );
		$this->assertSame( '1.1', $this->styles()->get( 'ledger' )['version'] );
	}

	public function test_a_zip_installs_its_folder_with_custom_css() {
		$zip = $this->zip( 'inkwell', array( 'inkwell' => array(
			'style.json' => $this->style_json( 'inkwell' ),
			'css.php' => '<?php echo $scope; ?> .title { color: red; }'
		) ) );

		$result = $this->styles()->install( $zip );

		$this->assertIsArray( $result, is_wp_error( $result ) ? $result->get_error_message() : '' );
		$this->assertSame( 'inkwell', $result['slug'] );
		$this->assertFileExists( $this->dir . '/inkwell/css.php' );
		$this->assertFileExists( $this->dir . '/inkwell/index.php' );
	}

	public function test_a_zip_replaces_an_installed_style_only_when_asked() {
		$styles = $this->styles();
		$styles->install( $this->zip( 'one', array( 'inkwell' => array( 'style.json' => $this->style_json( 'inkwell', '1.0' ), 'old.css' => '' ) ) ) );
		$newer = $this->zip( 'two', array( 'inkwell' => array( 'style.json' => $this->style_json( 'inkwell', '2.0' ) ) ) );

		$this->assertWPError( $styles->install( $newer ), 'md_style_exists' );

		$replaced = $styles->install( $newer, array( 'overwrite' => true ) );

		$this->assertTrue( $replaced['replaced'] );
		$this->assertSame( '2.0', $replaced['version'] );
		$this->assertFileDoesNotExist( $this->dir . '/inkwell/old.css', 'Replacing swaps the whole folder.' );
	}

	public function test_refuses_what_isnt_a_usable_style() {
		$styles = $this->styles();

		$this->assertWPError( $styles->install( $this->json_file( 'hello', '{"hello":1}' ), array( 'json' => true ) ), 'md_style_format' );
		$this->assertWPError( $styles->install( $this->json_file( 'noslug', $this->style_json( '' ) ), array( 'json' => true ) ), 'md_style_slug' );
		$this->assertWPError( $styles->install( $this->json_file( 'default', $this->style_json( 'default' ) ), array( 'json' => true ) ), 'md_style_slug' );
		$this->assertWPError( $styles->install( $this->json_file( 'future', $this->style_json( 'future', '1.0', array( 'requires_md' => '99.0' ) ) ), array( 'json' => true ) ), 'md_style_requires' );
		$this->assertWPError( $styles->install( $this->zip( 'two', array( 'a' => array( 'style.json' => $this->style_json( 'a' ) ), 'b' => array( 'f' => 'x' ) ) ) ), 'invalid_folder_structure' );
		$this->assertWPError( $styles->install( $this->zip( 'nojson', array( 'plain' => array( 'css.php' => '' ) ) ) ), 'md_style_package' );
		$this->assertWPError( $styles->install( $this->zip( 'mismatch', array( 'folder' => array( 'style.json' => $this->style_json( 'other' ) ) ) ) ), 'md_style_slug' );
		$this->assertSame( array(), $styles->all() );
	}

	private function assertWPError( $value, $code ) {
		$this->assertInstanceOf( 'WP_Error', $value );
		$this->assertSame( $code, $value->get_error_code(), $value->get_error_message() );
	}

	public function test_the_update_check_lists_styles_and_installs_included_ones() {
		$this->styles()->install( $this->json_file( 'owned', $this->style_json( 'owned' ) ), array( 'json' => true ) );
		$zip = $this->zip( 'inkwell-remote', array( 'inkwell' => array( 'style.json' => $this->style_json( 'inkwell' ) ) ) );

		add_filter( 'pre_http_request', array( new MD_Dropin_Test_MDcom( array(), null, array(
			array( 'slug' => 'inkwell', 'name' => 'Inkwell', 'status' => 'included', 'version' => '1.0', 'image' => 'https://example.com/inkwell.png', 'package' => 'https://example.com/inkwell.zip' ),
			array( 'slug' => 'console', 'name' => 'Console', 'status' => 'upgrade', 'upgrade_url' => 'https://example.com/pro/' ),
			array( 'slug' => 'owned', 'name' => 'Owned', 'status' => 'included', 'package' => 'https://example.com/owned.zip' ),
			array( 'slug' => 'broken', 'name' => 'No package', 'status' => 'included' ),
			array( 'slug' => 'odd', 'name' => 'Odd', 'status' => 'beta', 'package' => 'https://example.com/odd.zip' )
		) ), 'respond' ), 10, 3 );
		add_filter( 'pre_http_request', array( new MD_Dropin_Test_Download( 'https://example.com/inkwell.zip', $zip ), 'respond' ), 10, 3 );

		$this->assertSame( 'success', md_check_dropin_updates() );

		$styles = new md_styles( $this->dir );
		$available = $styles->available();

		$this->assertSame( array( 'inkwell', 'console' ), array_keys( $available ), 'Installed, packageless and unknown ones are left out.' );
		$this->assertSame( 'upgrade', $available['console']['status'] );
		$this->assertWPError( $styles->install_available( 'console' ), 'md_style_unavailable' );

		$result = $styles->install_available( 'inkwell' );

		$this->assertIsArray( $result, is_wp_error( $result ) ? $result->get_error_message() : '' );
		$this->assertFileExists( $this->dir . '/inkwell/style.json' );
		$this->assertSame( array( 'console' ), array_keys( ( new md_styles( $this->dir ) )->available() ) );
	}

	public function test_needs_the_right_to_upload() {
		wp_set_current_user( 0 );

		$this->assertWPError( $this->styles()->install( $this->json_file( 'ledger', $this->style_json( 'ledger' ) ), array( 'json' => true ) ), 'md_cannot_install' );
	}
}
