<?php
/**
 * Tests the native design data generated for theme.json.
 *
 * @since 6.0
 */

class ThemeJsonTest extends MD_TestCase {

	private $json;

	protected function setUp(): void {
		parent::setUp();
		$this->json = array_replace_recursive( $this->packaged(), ( new md_theme_json )->build() );
	}

	private function packaged() {
		return json_decode( file_get_contents( dirname( __DIR__ ) . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );
	}

	private function presets_by_slug( $presets ) {
		$indexed = array();

		foreach ( $presets as $preset )
			$indexed[$preset['slug']] = $preset;

		return $indexed;
	}

	public function test_uses_the_wordpress_seven_version_three_schema() {
		$this->assertSame( 'https://schemas.wp.org/wp/7.0/theme.json', $this->json['$schema'] );
		$this->assertSame( 3, $this->json['version'] );

		// Core's default "small" (13px) otherwise beats MD's "small" preset
		$this->assertFalse( $this->json['settings']['typography']['defaultFontSizes'] );
	}

	public function test_packaged_theme_json_holds_fixed_settings_only() {
		$packaged = $this->packaged();
		$dynamic = ( new md_theme_json )->build();

		$this->assertSame( $dynamic['version'], $packaged['version'] );

		// Preset lists replace each other whole on merge, so each one lives in build() only
		$this->assertArrayNotHasKey( 'palette', $packaged['settings']['color'] );
		$this->assertArrayNotHasKey( 'fontSizes', $packaged['settings']['typography'] );
		$this->assertArrayNotHasKey( 'fontFamilies', $packaged['settings']['typography'] );
		$this->assertArrayNotHasKey( 'spacingSizes', $packaged['settings']['spacing'] );
		$this->assertArrayNotHasKey( 'presets', $packaged['settings']['shadow'] );
		$this->assertArrayNotHasKey( 'radiusSizes', $packaged['settings']['border'] );
	}

	public function test_headings_only_repeat_fonts_that_differ_from_the_shared_heading() {
		$elements = $this->json['styles']['elements'];

		$this->assertArrayHasKey( 'fontWeight', $elements['heading']['typography'] );
		$this->assertArrayNotHasKey( 'fontWeight', $elements['h1']['typography'] );
		$this->assertSame( 'var:preset|font-size|h-1', $this->json['styles']['blocks']['core/post-title']['typography']['fontSize'] );
		$this->assertSame( $elements['h1']['typography']['lineHeight'], $this->json['styles']['blocks']['core/post-title']['typography']['lineHeight'] );
	}

	public function test_heading_letters_reach_the_editor_only_when_saved() {
		$elements = $this->json['styles']['elements'];

		$this->assertArrayNotHasKey( 'letterSpacing', $elements['heading']['typography'] );
		$this->assertArrayNotHasKey( 'textTransform', $elements['heading']['typography'] );

		md_test_set_settings( array(
			'typography' => array(
				'h1' => array( 'letter_spacing' => '-0.02', 'text_transform' => 'uppercase' ),
				'h3' => array( 'text_transform' => 'lowercase' )
			)
		) );

		$json = ( new md_theme_json )->build();
		$elements = $json['styles']['elements'];

		$this->assertSame( '-0.02em', $elements['heading']['typography']['letterSpacing'] );
		$this->assertSame( 'uppercase', $elements['heading']['typography']['textTransform'] );
		$this->assertArrayNotHasKey( 'textTransform', $elements['h2']['typography'] );
		$this->assertSame( 'lowercase', $elements['h3']['typography']['textTransform'] );
		$this->assertSame( 'uppercase', $json['styles']['blocks']['core/post-title']['typography']['textTransform'] );
	}

	public function test_tiny_is_always_smaller_than_small() {
		$font_sizes = $this->presets_by_slug( $this->json['settings']['typography']['fontSizes'] );

		$this->assertSame( '18px', $font_sizes['small']['size'] );
		$this->assertSame( '15px', $font_sizes['tiny']['size'] );
		$this->assertLessThan( (float) $font_sizes['small']['size'], (float) $font_sizes['tiny']['size'] );
		$this->assertSame( array( 'min' => '16px', 'max' => '18px' ), $font_sizes['small']['fluid'] );
		$this->assertSame( array( 'min' => '14px', 'max' => '15px' ), $font_sizes['tiny']['fluid'] );
	}

	public function test_typography_presets_are_fluid_and_used_by_elements() {
		$font_sizes = $this->presets_by_slug( $this->json['settings']['typography']['fontSizes'] );

		$this->assertSame( array( 'min' => '18px', 'max' => '20px' ), $font_sizes['normal']['fluid'] );
		$this->assertSame( array( 'min' => '34px', 'max' => '45px' ), $font_sizes['h-1']['fluid'] );

		foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $heading ) {
			$slug = 'h-' . substr( $heading, 1 );

			$this->assertArrayHasKey( $slug, $font_sizes );
			$this->assertSame(
				"var:preset|font-size|{$slug}",
				$this->json['styles']['elements'][$heading]['typography']['fontSize']
			);
		}

		$this->assertIsString( $this->json['styles']['elements']['h1']['typography']['lineHeight'] );
	}

	public function test_block_spacing_is_on_with_advanced_block_styling() {
		md_test_set_settings( array() );

		$json = ( new md_theme_json )->build();

		$this->assertTrue( $json['settings']['spacing']['blockGap'] );
	}

	public function test_spacing_and_button_styles_use_md_tokens() {
		$settings = $this->json['settings']['spacing'];
		$spacing = $this->presets_by_slug( $settings['spacingSizes'] );
		$button = $this->json['styles']['elements']['button'];

		$this->assertTrue( $settings['blockGap'] );
		$this->assertTrue( $settings['margin'] );
		$this->assertTrue( $settings['padding'] );
		$this->assertFalse( $settings['customSpacingSize'] );
		$this->assertFalse( $settings['defaultSpacingSizes'] );
		$this->assertSame( 0, $settings['spacingScale']['steps'] );
		$this->assertCount( 8, $spacing );
		$this->assertSame( '32px', $spacing['single']['size'] );
		$this->assertSame( 'var:preset|border-radius|rounded', $button['border']['radius'] );
		$this->assertSame( 'var(--md-action-primary)', $button['color']['background'], 'Colors are variables, so palettes and sections reach core buttons.' );
		$this->assertSame( 'var:preset|spacing|half', $button['spacing']['padding']['top'] );
		$this->assertSame(
			'calc(var(--wp--preset--spacing--half) + var(--wp--preset--spacing--third))',
			$button['spacing']['padding']['right']
		);
		$this->assertArrayNotHasKey( 'border', $this->json['styles']['blocks']['core/button'] );
	}

	public function test_design_controls_for_block_built_pages() {
		$settings = $this->json['settings'];

		$this->assertTrue( $settings['dimensions']['aspectRatio'] );
		$this->assertTrue( $settings['dimensions']['minHeight'] );
		$this->assertTrue( $settings['position']['sticky'] );
		$this->assertTrue( $settings['background']['backgroundImage'] );
		$this->assertTrue( $settings['border']['color'] );
		$this->assertTrue( $settings['border']['width'] );
		$this->assertTrue( $settings['border']['style'] );
		$this->assertTrue( $settings['appearanceTools'] );
		$this->assertTrue( $settings['color']['link'] );
		$this->assertTrue( $settings['typography']['lineHeight'] );
		$this->assertTrue( $settings['typography']['textColumns'] );
		$this->assertTrue( $settings['typography']['writingMode'] );
		$this->assertFalse( $settings['spacing']['customSpacingSize'] );
	}

	public function test_gradient_and_duotone_presets_use_the_palette() {
		$palette = array_column( $this->json['settings']['color']['palette'], 'color', 'slug' );
		$gradients = $this->presets_by_slug( $this->json['settings']['color']['gradients'] );
		$duotones = $this->presets_by_slug( $this->json['settings']['color']['duotone'] );

		$this->assertFalse( $this->json['settings']['color']['defaultDuotone'] );
		$this->assertCount( 5, $gradients );
		$this->assertStringContainsString( $palette['primary'], $gradients['primary-secondary']['gradient'] );
		$this->assertStringContainsString( $palette['secondary'], $gradients['primary-secondary']['gradient'] );
		$this->assertSame( array( $palette['text-main'], $palette['background'] ), $duotones['ink']['colors'] );
	}

	public function test_effect_presets_use_the_md_radius_and_shadow_scale() {
		$radii = $this->presets_by_slug( $this->json['settings']['border']['radiusSizes'] );
		$shadows = $this->presets_by_slug( $this->json['settings']['shadow']['presets'] );

		$this->assertTrue( $this->json['settings']['border']['radius'] );
		$this->assertSame( '8px', $radii['rounded']['size'] );
		$this->assertFalse( $this->json['settings']['shadow']['defaultPresets'] );
		$this->assertCount( 5, $shadows );
		$this->assertSame( '6px 6px 0 currentColor', $shadows['hard']['shadow'] );
		$this->assertSame( '0 1px 3px rgba(0, 0, 0, 0.15)', $shadows['small']['shadow'] );
		$this->assertSame( '0 16px 48px rgba(0, 0, 0, 0.20)', $shadows['huge']['shadow'] );
	}

	public function test_palette_slugs_match_block_editor_class_names() {
		$slugs = array_column( $this->json['settings']['color']['palette'], 'slug' );

		$this->assertContains( 'divider', $slugs );
		$this->assertNotContains( 'border', $slugs );
		$this->assertNotContains( 'border-color', $slugs );
		$this->assertContains( 'primary', $slugs );
	}

	public function test_layout_uses_md_post_and_alignwide_widths() {
		$this->assertSame( '672px', $this->json['settings']['layout']['contentSize'] );
		$this->assertSame( '896px', $this->json['settings']['layout']['wideSize'] );
	}

	public function test_dynamic_data_merges_through_runtime_filter() {
		$data = new class {
			public $merged;

			public function get_data() {
				return array( 'settings' => array( 'typography' => array( 'fontFamilies' => array( 'theme' => array(
					array( 'fontFamily' => 'Old Body', 'name' => 'Body', 'slug' => 'body' ),
					array( 'fontFamily' => 'Child Mono', 'name' => 'Mono', 'slug' => 'mono' )
				) ) ) ) );
			}

			public function update_with( $data ) {
				$this->merged = $data;

				return $this;
			}
		};
		$result = ( new md_theme_json )->filter( $data );
		$source = file_get_contents( dirname( __DIR__ ) . '/api/design/theme-json.php' );
		$bootstrap = file_get_contents( dirname( __DIR__ ) . '/functions.php' );

		$families = array_column( $data->merged['settings']['typography']['fontFamilies'], 'fontFamily', 'slug' );

		$this->assertSame( $data, $result );
		$this->assertSame( 'Child Mono', $families['mono'] );
		$this->assertNotSame( 'Old Body', $families['body'] );
		$this->assertCount( count( array_unique( array_keys( $families ) ) ), $data->merged['settings']['typography']['fontFamilies'] );
		$this->assertStringContainsString( 'wp_theme_json_data_theme', $source );
		$this->assertStringNotContainsString( 'md_test_compile', $bootstrap );
	}

}
