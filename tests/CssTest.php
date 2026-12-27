<?php
/**
 * Tests CSS template registration and destination routing.
 *
 * @since 6.0
 */

class CssTest extends MD_TestCase {

	private $css;

	protected function setUp(): void {
		parent::setUp();
		$this->css = ( new ReflectionClass( 'md_css' ) )->newInstanceWithoutConstructor();
	}

	private function source( $path ) {
		return file_get_contents( dirname( __DIR__ ) . "/{$path}" );
	}

	private function render_variables( $source = null ) {
		$file = dirname( __DIR__ ) . '/css/--vars.php';
		$render = function() use ( $file, $source ) {
			$design = new md_design( $source );
			$values = $design->values();
			$colors = $values['colors'];
			$color_css = $colors;
			$logo_colors = array();
			$outline = $color_css['actions']['primary']['bg_color'];
			$typography = $values['typography'];
			$logo = $values['logo'];
			$effects = $design->effects();
			$buttons = $design->buttons();
			$spacers = $design->spacers( $values );
			$widths = $design->widths( $values );
			$site_width = $widths['site_width'];
			$this->site_width = $site_width;
			$site_width_wide = $widths['site_width_wide'];
			$content_width = $widths['content_width'];
			$alignwide_width = $widths['alignwide_width'];
			$post_width = $widths['post_width'];
			$sidebar_width = $widths['sidebar_width'];
			$panel_width = $widths['panel_width'];
			$font_size = $typography['body']['font_size'];
			$line_height = $typography['body']['line_height'];
			$fonts = $design->fonts( $values );
			$bold = $fonts['body']['bold'];
			$design_css = new md_design_css( $design );
			$design_css->set_site_width( $site_width );
			$effects = $design_css->effects( $effects );
			$buttons = $design_css->buttons( $buttons );
			$spacers = $design_css->fluid_spacers( $spacers );
			$sizes = $design_css->sizes( $typography );
			$fonts = $design->fonts( $values );
			$h1_font_family = $design_css->css( 'heading-font-family', $fonts['heading']['font_family'] );
			$font_family = $design_css->css( 'font-family', $fonts['body']['font_family'] );
			$color_scheme = $design_css->css( 'color-scheme', 'light' );
			$design_css->css( 'color-button', $colors['palette']['button'] );
			$variables = $design_css->variables();

			ob_start();
			include $file;

			return ob_get_clean();
		};

		return $render->call( $this->css );
	}

	public function test_variables_print_from_a_source_of_design_values() {
		md_test_set_settings( array( 'effects' => array( 'border_radius' => 4 ) ) );
		$site = $this->render_variables();
		$style = $this->render_variables( array( 'effects' => array( 'border_radius' => 0 ) ) );

		$this->assertStringContainsString( '--md-border-radius: 4px;', $site );
		$this->assertStringContainsString( '--md-border-radius: 0px;', $style );
		$changed = array_values( array_diff( explode( "\n", $style ), explode( "\n", $site ) ) );

		$this->assertSame( array(
			"\t--md-border-radius: 0px;",
			"\t--md-field-radius: 0px;"
		), $changed );
	}

	public function test_canonical_templates_include_registered_dropins_and_child_styles_last() {
		md_test_set_child_theme( true );
		md_test_set_settings( array(
			'settings' => array(
				'css' => array( 'child' => true )
			)
		) );
		md_test_set_filter( 'md_dropins_css_templates', array(
			'component' => array(
				'path' => '/tmp/component.php',
				'data' => array( 'color' => 'blue' )
			)
		) );

		$templates = $this->call( $this->css, 'css_templates' );

		$this->assertSame(
			array(
				'path' => '/tmp/component.php',
				'data' => array( 'color' => 'blue' )
			),
			$templates['component']
		);
		$this->assertSame(
			array( 'component', 'child', 'child_dynamic' ),
			array_slice( array_keys( $templates ), -3 )
		);
	}

	public function test_block_editor_uses_the_complete_canonical_list_then_its_adapter() {
		$templates = array(
			'style' => '/tmp/style.php',
			'component' => '/tmp/component.php',
			'child' => '/tmp/child.css'
		);

		$block = $this->call( $this->css, 'block_editor_css', array( $templates ) );

		$this->assertSame(
			array( 'style', 'component', 'child', 'block-editor' ),
			array_keys( $block )
		);
		$this->assertStringEndsWith( '/css/block-editor.php', $block['block-editor'] );
	}

	public function test_advanced_block_styling_keeps_core_spacing_out_of_the_editor() {
		$block = $this->source( 'css/block-editor.php' );
		$blocks = $this->source( 'api/assets/blocks.php' );

		$this->assertStringContainsString( ':root :where(.editor-styles-wrapper .is-root-container) > * { margin-block-start: 0; }', $block );
		$this->assertStringContainsString( 'html:not(.md-builder) .editor-styles-wrapper .wp-block-details:not(.is-style-plain) { margin-inline', $block );
		$this->assertStringNotContainsString( '.md-builder .editor-styles-wrapper .wp-block-post-content .wp-block-heading', $block );
		$this->assertStringContainsString( "\$json['styles']['spacing']['blockGap'] = '';", $blocks );
	}

	public function test_editor_stylesheets_compile_minified() {
		$css = $this->source( 'api/assets/css.php' );

		foreach ( array( 'classic-editor', 'block-editor' ) as $file ) {
			$this->assertMatchesRegularExpression(
				"/'{$file}' => array\\(\\s*'output' => '{$file}\\.css',\\s*'minify' => true,/",
				$css
			);
		}
	}

	public function test_compiled_icon_font_uses_a_scheme_independent_theme_path() {
		$icons = $this->source( 'css/font-icons.php' );

		$this->assertStringContainsString( 'wp_make_link_relative( md_font_icons_url() )', $icons );
		$this->assertStringNotContainsString( "url('<?php echo md_font_icons_url(); ?>')", $icons );
	}

	public function test_theme_stylesheet_contains_metadata_only() {
		$style = $this->source( 'style.css' );

		$this->assertStringContainsString( 'Theme Name: Marketers Delight', $style );
		$this->assertStringContainsString( 'Version: 6.', $style );
		$this->assertStringNotContainsString( '{', $style );
		$this->assertStringNotContainsString( '@font-face', $style );
	}

	public function test_compiled_stylesheet_retains_its_table_of_contents() {
		$guide = $this->call( $this->css, 'style_guide', array( array(
			'style' => '/tmp/style.php',
			'format' => '/tmp/format.php',
			'page-cover' => '/tmp/page-cover.php'
		) ) );
		$template = $this->source( 'css/style.php' );

		$this->assertStringContainsString( '1. Style', $guide );
		$this->assertStringContainsString( '2. Format', $guide );
		$this->assertStringContainsString( '3. Page Cover', $guide );
		$this->assertStringNotContainsString( '$style_header', $template );
		$this->assertStringContainsString( 'prepend_theme_header( $css, $file )', $this->source( 'api/assets/css.php' ) );
		$this->assertStringContainsString( 'Table of contents:', $template );
		$this->assertStringContainsString( "MD_DIR . 'style.css'", $this->source( 'api/assets/css.php' ) );
		$this->assertStringNotContainsString( 'preg_replace_callback', $this->source( 'api/assets/css.php' ) );
	}

	public function test_generated_stylesheet_prepends_parent_metadata_outside_overridable_templates() {
		$css = $this->call( $this->css, 'prepend_theme_header', array( 'body { color: red; }', 'style' ) );
		$header = trim( $this->source( 'style.css' ) );

		$this->assertStringStartsWith( $header, $css );
		$this->assertStringEndsWith( 'body { color: red; }', $css );
		$this->assertSame( 'body { color: red; }', $this->call( $this->css, 'prepend_theme_header', array( 'body { color: red; }', 'block-editor' ) ) );
	}

	public function test_compiler_does_not_maintain_retry_or_error_state() {
		$enqueue = $this->source( 'api/assets/enqueue.php' );
		$compile = $this->source( 'api/assets/compile.php' );
		$css = $this->source( 'api/assets/css.php' );
		$source = $enqueue . $compile . $css . $this->source( 'functions/asset-functions.php' );

		$this->assertStringNotContainsString( 'maybe_compile', $source );
		$this->assertStringNotContainsString( 'ensure_compiled', $source );
		$this->assertStringNotContainsString( 'missing_assets', $source );
		$this->assertStringNotContainsString( 'function writable', $source );
		$this->assertStringNotContainsString( 'function inline_css', $source );
		$this->assertStringNotContainsString( 'Keep a copy the frontend can inline', $source );
		$this->assertStringNotContainsString( 'compile_notice', $source );
		$this->assertStringNotContainsString( 'marketers_delight_compiled_version', $source );
		$this->assertStringNotContainsString( 'marketers_delight_compile_error', $source );
		$this->assertStringNotContainsString( 'marketers_delight_compile_retry', $source );
		$this->assertStringContainsString( "if ( ! md_setting( array( 'settings', 'css', 'inline' ) ) )", $enqueue );
		$this->assertStringContainsString( "if ( md_setting( array( 'settings', 'css', 'inline' ) ) )", $enqueue );
	}

	public function test_runtime_assets_have_no_theme_compile_directory() {
		$theme = dirname( __DIR__ );

		$this->assertDirectoryDoesNotExist( $theme . '/compile' );
		$this->assertStringNotContainsString( "MD_DIR . 'compile/", $this->source( 'api/assets/css.php' ) );
		$this->assertStringNotContainsString( "MD_DIR . 'compile/", $this->source( 'api/assets/js.php' ) );
		$this->assertStringNotContainsString( "MD_URL . 'compile/", $this->source( 'api/assets/enqueue.php' ) );
	}

	public function test_helpers_expose_the_canonical_layout_contract() {
		$helpers = $this->source( 'css/helpers.php' );

		foreach ( array(
			'.wrap',
			'.justify-start',
			'.justify-center',
			'.justify-end',
			'.justify-between',
			'.items-start',
			'.items-center',
			'.items-end',
			'.items-stretch',
			'.self-center',
			'.column-mobile',
			'.reverse-mobile',
			'.wrap-mobile',
			'.justify-center-mobile',
			'.items-center-mobile',
			'.items-stretch-mobile',
			'.width-full-mobile',
			'.text-center-mobile'
		) as $class )
			$this->assertStringContainsString( $class, $helpers );

		$this->assertStringNotContainsString( '.fl-center', $helpers );
		$this->assertStringNotContainsString( '.center-mobile', $helpers );
		$this->assertStringContainsString( '.columns,', $helpers );
		$this->assertStringContainsString( '[class*="columns-"]', $helpers );
		$this->assertStringContainsString( '--md-columns: <?php echo $g; ?>;', $helpers );
		$this->assertStringContainsString( '--md-columns-mobile: 2;', $helpers );
		$this->assertStringContainsString( '--md-columns-template', $helpers );
		$this->assertStringContainsString( 'minmax(0, 1fr)', $helpers );
		$this->assertStringContainsString( '.columns-fluid-$g', $helpers );
		$this->assertStringContainsString( '$g = 2; $g <= 6', $helpers );
		$this->assertStringContainsString( 'var(--md-$size)', $helpers );
	}

	public function test_helper_effects_use_shared_tokens_and_respect_reduced_motion() {
		$helpers = $this->source( 'css/helpers.php' );

		$this->assertStringContainsString( '.shadow, .wp-block-image.shadow img { box-shadow: var(--md-box-shadow); }', $helpers );
		$this->assertStringContainsString( '.shadow-grow:hover { box-shadow: var(--md-box-shadow-medium); }', $helpers );
		$this->assertStringContainsString( '.wp-block-image.radius img { border-radius: var(--md-border-radius); }', $helpers );
		$this->assertStringContainsString( '@media (prefers-reduced-motion: reduce)', $helpers );
	}

	public function test_alert_text_follows_the_highlight_color() {
		$vars = $this->source( 'css/--vars.php' );

		$this->assertStringContainsString( "--md-highlight-text: <?php echo md_color_is_light( \$colors['palette']['highlight'] )", $vars );
		$this->assertStringContainsString( 'color: var(--md-highlight-text);', $this->source( 'css/helpers.php' ) );
	}

	public function test_theme_css_has_no_literal_colors_outside_variables() {
		foreach ( glob( dirname( __DIR__ ) . '/css/*.php' ) as $file ) {
			if ( basename( $file ) === '--vars.php' )
				continue;

			$css = preg_replace( '/\.author-link\.twitter[^}]*}/', '', file_get_contents( $file ) );

			$this->assertDoesNotMatchRegularExpression( '/rgba?\(\s*\d|#[0-9a-fA-F]{3,6}\b/', $css, basename( $file ) . ' has a literal colour' );
		}
	}

	private function resolved_variable( $css, $name ) {
		$value = null;

		if ( preg_match( '/^\s*' . preg_quote( $name, '/' ) . ':\s*(.*?);\s*$/m', $css, $match ) )
			$value = $match[1];

		while ( $value !== null && preg_match( '/^var\((--[\w-]+)\)$/', $value, $reference ) )
			$value = $this->resolved_variable( $css, $reference[1] );

		return $value;
	}

	public function test_theme_json_presets_have_matching_portable_css_fallbacks() {
		$json = ( new md_theme_json )->build();
		$css = $this->render_variables();

		$this->assertStringContainsString( ':where(:root)', $css );

		foreach ( $json['settings']['spacing']['spacingSizes'] as $preset )
			$this->assertStringContainsString(
				'--wp--preset--spacing--' . $preset['slug'] . ': ' . $preset['size'] . ';',
				$css
			);

		foreach ( $json['settings']['border']['radiusSizes'] as $preset )
			$this->assertSame( $preset['size'], $this->resolved_variable( $css, '--wp--preset--border-radius--' . $preset['slug'] ) );

		foreach ( $json['settings']['shadow']['presets'] as $preset )
			$this->assertSame( $preset['shadow'], $this->resolved_variable( $css, '--wp--preset--shadow--' . $preset['slug'] ) );

		foreach ( $json['settings']['color']['palette'] as $preset )
			$this->assertSame( strtolower( $preset['color'] ), strtolower( $this->resolved_variable( $css, '--wp--preset--color--' . $preset['slug'] ) ) );
	}

	public function test_shared_presets_keep_md_variables_as_the_internal_theme_api() {
		$variables = $this->source( 'css/--vars.php' );
		$shared = array(
			'small', 'third', 'half', 'single', 'mid', 'double', 'triple', 'quad',
			'border-radius', 'box-shadow-small', 'box-shadow-medium', 'box-shadow-large', 'box-shadow-huge',
			'color-background', 'color-surface', 'color-primary', 'color-secondary', 'color-tertiary',
			'color-divider', 'color-highlight', 'color-text', 'color-text-secondary', 'color-white'
		);

		foreach ( $shared as $token )
			$this->assertStringContainsString( '--md-' . $token . ':', $variables );

		foreach ( array( 'single', 'mid', 'double', 'triple', 'quad' ) as $token )
			$this->assertStringContainsString( '--md-' . $token . '-x:', $variables );

		$this->assertStringContainsString( '--md-box-shadow:', $variables );
		foreach ( array(
			'site-background', 'site-text', 'site-text-muted', 'site-text-contrast', 'site-links',
			'text', 'text-muted', 'links', 'links-muted', 'headlines', 'headline-links', 'border',
			'action-primary', 'action-primary-text', 'action-secondary', 'action-secondary-text',
			'color-danger', 'color-warning', 'color-success',
			'header-background', 'header-submenu-background',
			'content-main-background', 'content-border', 'content-box-background', 'content-box-border',
			'content-box-text', 'content-box-text-muted', 'content-box-links',
			'sidebar-background', 'panel-background', 'footer-background'
		) as $token )
			$this->assertStringContainsString( '--md-' . $token . ':', $variables );
	}

	public function test_status_action_colors_compile_into_shared_state_tokens() {
		md_test_set_settings( array(
			'colors' => array(
				'actions' => array(
					'status' => array(
						'danger_color' => '#B91C1C',
						'warning_color' => '#D97706',
						'success_color' => '#166534'
					)
				)
			)
		) );

		$variables = $this->render_variables();

		$this->assertStringContainsString( '--md-color-danger: #B91C1C;', $variables );
		$this->assertStringContainsString( '--md-color-warning: #D97706;', $variables );
		$this->assertStringContainsString( '--md-color-success: #166534;', $variables );
	}

	public function test_muted_links_use_the_active_context_colors() {
		$helpers = $this->source( 'css/helpers.php' );

		$this->assertStringContainsString( '.foot, .has-muted-color { color: var(--md-text-muted); }', $helpers );
		$this->assertStringContainsString( 'color: var(--md-links-muted);', $helpers );
		$this->assertStringNotContainsString( '.text-sec', $helpers );
	}

	public function test_byline_uses_muted_links_and_inherited_icon_color() {
		$title = $this->source( 'css/title.php' );

		$this->assertMatchesRegularExpression( '/\.byline a \{[^}]*color: var\(--md-links-muted\);/s', $title );
		$this->assertMatchesRegularExpression( '/\.byline \.circle-icon \{[^}]*color: inherit;/s', $title );
	}

	public function test_box_content_collapses_after_non_cover_titles() {
		$loop = $this->source( 'css/loop.php' );

		$this->assertStringContainsString( '.box-entry .entry-title:not(.cover, :empty) + .the-content { padding-block-start: 0; }', $loop );
		$this->assertStringNotContainsString( '.entry-title:not(.cover):not(:empty) + .the-content', $loop );
	}

	public function test_date_sections_wrap_each_existing_loop() {
		$loop = $this->source( 'css/loop.php' );
		$template = $this->source( 'features/loop/templates/date-posts.php' );

		$this->assertStringContainsString( '.loop-dates:not(:last-child) { margin-block-end: var(--md-mid); }', $loop );
		$this->assertStringNotContainsString( '.loop-dates:has(+ .loop-dates)', $loop );
		$this->assertStringNotContainsString( '.loop-dates + .pagination', $loop );
		$this->assertStringContainsString( '<div class="loop-dates">', $template );
		$this->assertStringContainsString( "esc_url( \$post_date['url'] )", $template );
		$this->assertStringContainsString( 'esc_attr( $loop_classes )', $template );
		$this->assertStringContainsString( "include md_template( 'features', 'loop/the-post', true );", $template );
		$this->assertStringNotContainsString( 'global $wp_query', $template );
		$this->assertStringNotContainsString( 'loop-timeline', $template );
		$this->assertStringNotContainsString( '<section', $template );
	}

	public function test_timeline_is_a_core_css_template_after_loop() {
		$templates = $this->call( $this->css, 'css_templates' );
		$loop = $this->source( 'css/loop.php' );
		$timeline = $this->source( 'css/timeline.php' );

		$this->assertSame( 'timeline', array_keys( $templates )[ array_search( 'loop', array_keys( $templates ), true ) + 1 ] );
		$this->assertStringNotContainsString( 'loop-timeline', $loop );
		$this->assertStringContainsString( '.loop-timeline', $timeline );
		$this->assertStringContainsString( '.box-entry.loop-timeline', $timeline );
	$this->assertStringContainsString( 'max-width: var(--md-width-content);', $timeline );
		$this->assertStringNotContainsString( 'calc(var(--md-width-content) + var(--md-mid) * 2)', $timeline );
		$this->assertStringContainsString( '.expanded .loop-timeline.columns', $timeline );
		$this->assertStringContainsString( ".expanded .box-style.loop-timeline.columns,\n.expanded .loop-timeline.nested { max-width: none; }", $timeline );
		$this->assertStringContainsString( '.loop-timeline .post-title.wide .byline { justify-content: flex-start; }', $timeline );
		$this->assertStringContainsString( '.loop-timeline.columns:not(.content) > .entry:last-child > .timeline-wrap:after { display: none; }', $timeline );
	}

	public function test_timeline_only_breaks_entry_top_dates_into_the_rail() {
		$timeline = $this->source( 'css/timeline.php' );

		$this->assertStringContainsString( '.expanded .loop-timeline:not(.columns, .nested) .byline.entry-top > .byline-date', $timeline );
		$this->assertStringContainsString( '@media (min-width: <?php echo $site_width; ?>px)', $timeline );
		$this->assertStringNotContainsString( '.loop-timeline .byline.before-title > .byline-date', $timeline );
	}

	public function test_entry_top_bylines_only_space_rendered_following_content() {
		$title = $this->source( 'css/title.php' );

		$this->assertStringContainsString( '.byline.entry-top:not(:last-child)', $title );
	}

	public function test_mobile_timeline_uses_a_larger_connected_rail() {
		$timeline = $this->source( 'css/timeline.php' );

		$this->assertStringContainsString( 'var(--timeline-gap) + var(--timeline-dot-size) / 2', $timeline );
		$this->assertStringContainsString( '--timeline-dot-size: var(--md-single);', $timeline );
		$this->assertStringContainsString( '--timeline-rail-width: 4px;', $timeline );
		$this->assertStringContainsString( '--timeline-gutter: var(--md-third);', $timeline );
		$this->assertStringContainsString( '--timeline-offset: calc(var(--timeline-dot-size) + var(--timeline-gutter));', $timeline );
		$this->assertStringContainsString( 'margin-inline-start: var(--timeline-offset);', $timeline );
	}

	public function test_post_nav_items_stretch_to_an_equal_clickable_height() {
		$page = $this->source( 'css/page.php' );

		$this->assertMatchesRegularExpression( '/@media \(min-width:[^{]+\) \{.*?\.post-nav \{[^}]*align-items: stretch;/s', $page );
		$this->assertStringContainsString( '.post-nav-previous, .post-nav-next {', $page );
		$this->assertStringContainsString( 'padding-block: var(--md-single);', $page );
		$this->assertStringContainsString( '.post-nav.box :where(.post-nav-previous, .post-nav-next) { padding-inline: var(--md-single); }', $page );
		$this->assertStringContainsString( '.post-nav :where(.post-nav-previous:hover, .post-nav-next:hover) .post-nav-title { text-decoration: underline; }', $page );
	}

	public function test_content_box_surfaces_establish_their_own_color_context() {
		$variables = $this->source( 'css/--vars.php' );
		$loop = $this->source( 'css/loop.php' );
		$blockquote = $this->source( 'css/format.php' );

		foreach ( array( 'text', 'text-muted', 'links', 'links-muted', 'headlines', 'headline-links' ) as $token )
			$this->assertStringContainsString( "--md-{$token}: var(--md-site-{$token});", $variables );
		$this->assertStringContainsString( '--md-border: var(--md-content-border);', $variables );

		foreach ( array( $loop, $blockquote ) as $surface ) {
			$this->assertStringContainsString( '--md-text: var(--md-content-box-text);', $surface );
			$this->assertStringContainsString( '--md-text-muted: var(--md-content-box-text-muted);', $surface );
			$this->assertStringContainsString( '--md-links: var(--md-content-box-links);', $surface );
			$this->assertStringContainsString( '--md-links-muted: var(--md-content-box-text-muted);', $surface );
			$this->assertStringContainsString( '--md-headlines: var(--md-content-box-text);', $surface );
			$this->assertStringContainsString( '--md-headline-links: var(--md-content-box-text);', $surface );
			$this->assertStringContainsString( '--md-border: var(--md-content-box-border);', $surface );
		}

		$this->assertStringContainsString( 'color: var(--md-text);', $loop );
		$this->assertStringContainsString( 'color: var(--md-text-muted);', $blockquote );
	}

	public function test_classic_editor_stays_curated_and_auto_detects_dropin_opt_ins() {
		md_test_set_dropins( array( 'example' ) );
		md_test_set_filter( 'md_dropins_css_templates', array(
			'component' => '/tmp/component.php'
		) );

		$classic = $this->call( $this->css, 'classic_editor_css' );

		$this->assertSame(
			array( 'classic-editor', 'example-classic-editor' ),
			array_keys( $classic )
		);
		$this->assertArrayNotHasKey( 'component', $classic );
	}

	public function test_render_applies_file_replacements_before_cleanup() {
		$css = new class extends md_css {
			public function __construct() {}

			public function templates( $file ) {
				echo "<style type=\"text/css\">\n.format { color: red; }\n</style>";
			}
		};
		$css->files = array(
			'classic-editor' => array(
				'replace' => array( '.format' => '.mce-content-body' )
			)
		);

		$rendered = $this->call( $css, 'render', array( 'classic-editor' ) );

		$this->assertStringContainsString( '.mce-content-body { color: red; }', $rendered );
		$this->assertStringNotContainsString( '.format', $rendered );
		$this->assertSame( '.mce-content-body { color: red; }', $css->clean( $rendered ) );
		$this->assertSame( '.mce-content-body{color:red;}', $css->minify( 'classic-editor' ) );
	}

	public function test_block_styles_use_a_cacheable_settings_import() {
		$enqueue = $this->source( 'api/assets/enqueue.php' );

		$this->assertStringContainsString(
			"add_filter( 'block_editor_settings_all', array( \$this, 'block_editor_styles' ) );",
			$enqueue
		);
		$this->assertStringContainsString( '@import url("', $enqueue );
		$this->assertStringContainsString( 'set_url_scheme( $this->compiled->url( $file ) )', $enqueue );
		$this->assertStringContainsString( 'esc_url_raw( $url )', $enqueue );
		$this->assertStringNotContainsString( 'file_get_contents( $path )', $enqueue );
		$this->assertStringNotContainsString( '__unstableResolvedAssets', $enqueue );
	}

	public function test_block_layout_classes_are_available_before_iframe_renders() {
		$admin = $this->source( 'admin/admin.php' );
		$block = $this->source( 'css/block-editor.php' );
		$script = $this->source( 'admin/js/editors.js' );
		$admin_script = $this->source( 'admin/js/admin.js' );

		$this->assertStringContainsString(
			"add_action( 'enqueue_block_assets', array( \$this, 'enqueue_block_editor_layout' ) );",
			$admin
		);
		$this->assertStringContainsString(
			"'document.documentElement.classList.add(' . wp_json_encode( \$layout )",
			$admin
		);
		$this->assertStringContainsString(
			"blockEditorClasses = [ 'md-builder', 'expanded', 'compact' ]",
			$script
		);
		$this->assertStringContainsString( "wp_enqueue_script( 'md-editors'", $admin );
		$this->assertStringContainsString( "\$is_block_editor = \$screen->base === 'post' && (bool) \$screen->is_block_editor();", $admin );
		$this->assertStringContainsString( "in_array( \$screen->post_type, md_post_type_meta() )", $admin );
		$this->assertStringContainsString( "'isBlockEditor' => \$is_block_editor", $admin );
		$this->assertStringNotContainsString( 'enqueue_block_editor_assets', $admin );
		$this->assertStringContainsString( "'is-' . \$this->editor_content_style( \$post_id ) . '-style'", $admin );
		$this->assertStringContainsString( "add_filter( 'tiny_mce_before_init', array( \$this, 'classic_editor_layout' ) );", $admin );
		$this->assertStringContainsString( "'marketers_delight_layout_content_box_style'", $script );
		$this->assertStringContainsString( "'is-' + style + '-style'", $script );
		$this->assertStringContainsString( 'editorContext.inheritedContentStyle', $script );
		$this->assertStringContainsString( 'iframe.contentDocument.documentElement', $script );
		$this->assertStringContainsString( "'tinymce-editor-setup.mdEditorClasses'", $script );
		$this->assertStringContainsString( 'function getContentStyle( boxStyle, builderCheckbox )', $script );
		$this->assertStringContainsString( "return 'plain';", $script );
		$this->assertStringContainsString( "! \$exclude_single && md_post_meta( array( 'layout', 'content', 'builder' ), \$post_id )", $admin );
		$this->assertStringNotContainsString( 'classicEditorStyle', $admin_script );
		$this->assertStringContainsString( '.expanded .editor-styles-wrapper .edit-post-visual-editor__post-title-wrapper', $block );
		$this->assertStringContainsString( ':is(.expanded, .md-builder) .editor-styles-wrapper .editor-post-title', $block );
		$this->assertStringNotContainsString( 'block_editor_layout_styles', $admin );
		$this->assertStringNotContainsString( 'syncLayoutVariables', $script );
		$this->assertStringNotContainsString( '--md-editor-', $block );
	}

	public function test_nested_clone_groups_do_not_use_css_id_selectors() {
		$script = $this->source( 'admin/js/admin.js' );

		$this->assertStringContainsString(
			"groupID = \$( document.getElementById( 'md_group_' + group ) )",
			$script
		);
		$this->assertStringContainsString(
			"tags = e.find( '[for], [name], [id], [data-clone-group]' )",
			$script
		);
		$this->assertStringNotContainsString( "\$( '#md_group_' + group )", $script );
		$this->assertStringNotContainsString( "e.find( 'label, input, textarea, select' )", $script );
	}

	public function test_editor_surfaces_follow_existing_content_style_classes() {
		$theme = $this->source( 'marketers-delight.php' );
		$layout = $this->source( 'css/layout.php' );
		$loop = $this->source( 'css/loop.php' );
		$block = $this->source( 'css/block-editor.php' );
		$classic = $this->source( 'css/classic-editor.php' );

		$this->assertStringContainsString( "'is-' . \$loop['style'] . '-style'", $theme );
		$this->assertStringContainsString( 'background-color: var(--md-content-main-background);', $layout );
		$this->assertStringNotContainsString( '.is-box-style .main', $layout );
		$this->assertStringNotContainsString( '.main:has(.box-style.loop)', $loop );
		$this->assertStringContainsString( 'background-color: var(--md-content-main-background);', $block );
		$this->assertStringContainsString( 'background-color: var(--md-content-main-background);', $classic );
		$this->assertStringContainsString( '.is-box-style .editor-styles-wrapper {', $block );
		$this->assertStringContainsString( '.mce-content-body.is-box-style {', $classic );

		foreach ( array( $block, $classic ) as $editor ) {
			$this->assertStringContainsString( '--md-text: var(--md-content-box-text);', $editor );
			$this->assertStringContainsString( '--md-border: var(--md-content-box-border);', $editor );
			$this->assertStringContainsString( 'background-color: var(--md-content-box-background);', $editor );
			$this->assertStringContainsString( 'color: var(--md-text);', $editor );
		}
		$this->assertStringNotContainsString( "\$colors['content']['body_color']", $block );
		$this->assertStringNotContainsString( "\$colors['content']['body_color']", $classic );
	}

	public function test_compact_content_keeps_bottom_rhythm_until_sidebar_columns_activate() {
		$layout = $this->source( 'css/layout.php' );

		$this->assertStringContainsString( '.compact .content:not(:last-child) { margin-block-end: var(--md-single); }', $layout );
		$this->assertMatchesRegularExpression(
			'/@media \(min-width: 900px\).*\.compact \.content:not\(:last-child\) \{ margin-block-end: 0; \}/s',
			$layout
		);
		$this->assertStringNotContainsString( '.expanded .content:not(:last-child)', $layout );
	}

	public function test_content_and_sidebar_columns_are_one_single_spacer_apart() {
		$layout = $this->source( 'css/layout.php' );
		$panel = $this->source( 'css/panel.php' );

		$this->assertMatchesRegularExpression( '/\.compact \.content-wrap \{[^}]*gap: var\(--md-single\);/s', $layout );
		$this->assertMatchesRegularExpression( '/\.toggle-panel \.content-wrap \{[^}]*gap: var\(--md-single\);/s', $panel );
	}

	public function test_alignment_breakouts_keep_theme_selectors_and_leave_editor_widths_to_theme_json() {
		$alignments = $this->source( 'css/alignments.php' );
		$block = $this->source( 'css/block-editor.php' );

		$this->assertStringContainsString( '.expanded .alignfull', $alignments );
		$this->assertStringContainsString( '.expanded .alignwide', $alignments );
		$this->assertStringContainsString( '.compact :is(.alignwide, .alignfull)', $alignments );
		$this->assertStringNotContainsString( '.expanded.editor-styles-wrapper .wp-block-group .alignwide', $block );
		$this->assertStringNotContainsString( '--md-editor-wide-width', $block );
		$this->assertStringNotContainsString( '--md-editor-full-width', $block );
	}

	public function test_heading_tokens_are_fluid_and_heading_rules_consume_them() {
		$variables = $this->render_variables();
		$headings = $this->source( 'css/headings.php' );

		foreach ( array( 'huge', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $heading ) {
			$this->assertMatchesRegularExpression( '/--md-' . $heading . ': (clamp\(|\d)/', $variables );
			$this->assertMatchesRegularExpression( '/--md-' . $heading . '-line-height: (clamp\(|\d)/', $variables );
		}

		$this->assertStringContainsString( 'font-size: var(--md-{$attribute});', $headings );
		$this->assertStringContainsString( 'line-height: var(--md-{$attribute}-line-height);', $headings );
	}

	public function test_letters_print_as_variables() {
		md_test_set_settings( array( 'typography' => array( 'h1' => array( 'letter_spacing' => -0.02, 'text_transform' => 'uppercase' ) ) ) );
		$read = new ReflectionMethod( 'md_css', 'variables' );
		$variables = $read->invoke( new md_css );

		$this->assertSame( '-0.02em', $variables['--md-heading-letter-spacing'] );
		$this->assertSame( 'uppercase', $variables['--md-heading-text-transform'] );
	}

	public function test_status_fills_get_a_readable_text_pair() {
		$read = new ReflectionMethod( 'md_css', 'variables' );
		md_test_set_settings( array() );

		$light = $read->invoke( new md_css );

		md_test_set_settings( array( 'colors' => array( 'palette' => array( 'background' => array( 'hex' => '#121212' ), 'text-main' => array( 'hex' => '#EEEEEE' ) ) ) ) );

		$dark = $read->invoke( new md_css );

		foreach ( array( 'danger', 'warning', 'success' ) as $status )
			$this->assertSame( 'var(--md-site-text-contrast)', $light['--md-on-' . $status], "White on $status in light" );

		$this->assertSame( '#000000', $dark['--md-on-success'], 'Black on the mid-tone green in dark, where #1E1E1E and white miss 4.5:1' );

		$colors = new md_design_colors( array() );

		foreach ( array( '#AE2525', '#C75000', '#15803D' ) as $hex )
			$this->assertGreaterThanOrEqual( 4.5, md_color_contrast( $colors->text_on( md_color_readable( $hex, '#121212' ) ), md_color_readable( $hex, '#121212' ) ), "$hex in dark" );
	}

	public function test_on_accent_reads_on_the_accent_fill() {
		$read = new ReflectionMethod( 'md_css', 'variables' );
		md_test_set_settings( array() );

		$dark = $read->invoke( new md_css );

		md_test_set_settings( array( 'colors' => array( 'site' => array( 'accent_color' => '#FFD21F' ) ) ) );

		$light = $read->invoke( new md_css );

		$this->assertSame( 'var(--md-site-text-contrast)', $dark['--md-on-accent'], 'White on the default red' );
		$this->assertSame( 'var(--md-color-text)', $light['--md-on-accent'], 'Text on a light yellow' );
	}

	public function test_dividers_replace_the_border_style_rules() {
		foreach ( array( 'css/loop.php', 'css/title.php', 'css/header.php', 'css/layout.php' ) as $file ) {
			$this->assertStringContainsString( "<?php echo \$effects['divider_width']; ?>", $this->source( $file ) );
			$this->assertStringNotContainsString( '.border-style', $this->source( $file ) );
			$this->assertStringNotContainsString( 'is-border-style', $this->source( $file ) );
		}

		$this->assertStringContainsString( ':where(.plain-style.row:not(.loop-list) > .entry:not(:first-child)) {', $this->source( 'css/loop.php' ) );
	}

	public function test_classic_resolves_desktop_typography_above_the_admin_breakpoint() {
		$classic = $this->source( 'css/classic-editor.php' );
		$block = $this->source( 'css/block-editor.php' );

		$this->assertStringContainsString( 'font-size: var(--md-font-size);', $classic );
		$this->assertStringContainsString( 'line-height: var(--md-line-height);', $classic );
		$this->assertStringContainsString( '@media (min-width: 783px)', $classic );
		$this->assertStringContainsString(
			"--md-h2: <?php echo \$h2['font_size']['desktop']; ?>px;",
			$classic
		);
		$this->assertStringNotContainsString( '--md-single-x:', $classic );

		$this->assertStringContainsString( 'font-size: var(--md-font-size);', $block );
		$this->assertStringContainsString( 'line-height: var(--md-line-height);', $block );
		$this->assertStringNotContainsString( '--md-h2:', $block );
	}

	/**
	 * The stretched "All" link must stay inside its own row, or it covers every link in the category.
	 *
	 * @since 6.2.4
	 */

	public function test_category_more_link_stays_inside_its_row() {
		$this->assertStringContainsString( '.category-more { position: relative; }', $this->source( 'css/loop.php' ) );
	}

}
