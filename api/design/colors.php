<?php
/**
 * Define and resolve the palettes and semantic color roles used by MD Design.
 *
 * @since 6.0
 */

class md_design_colors {

	private $merged = array();
	private $unresolved = array();
	private $resolved_palette = array();
	private $saved = array();
	private $source = array();
	private $from_site;
	private $min_contrast = 4.5;

	/**
	 * Fixed palette keys and their built-in hex values.
	 *
	 * @since 6.0
	 */

	public $palette = array(
		'background' => '#FFFFFF',
		'surface' => '#F0F0F0',
		'card' => '#FFFFFF',
		'primary' => '#AE2525',
		'secondary' => '#2E2E2E',
		'tertiary' => '#DDDDDD',
		'divider' => '#CCCCCC',
		'highlight' => '#FFFBCC',
		'text-main' => '#1E1E1E',
		'text-secondary' => '#6B6B6B',
		'button' => '#1C8735',
		'white' => '#FFFFFF'
	);

	/**
	 * Color roles. Each default is a palette key, a color or empty. `inherit`
	 * points to the role it falls back to; `auto` points to the background a text
	 * role sits on.
	 *
	 * @since 6.0
	 */

	public $roles = array(
		'site' => array(
			'bg_color' => array(
				'label' => 'Background',
				'default' => 'background'
			),
			'text_color' => array(
				'label' => 'Text',
				'default' => 'text-main',
				'auto' => array( 'content', 'main_bg_color' )
			),
			'muted_text_color' => array(
				'label' => 'Muted Text',
				'default' => 'text-secondary',
				'auto' => array( 'content', 'main_bg_color' )
			),
			'contrast_text_color' => array(
				'label' => 'Contrast Text',
				'default' => '#FFFFFF'
			),
			'link_color' => array(
				'label' => 'Links',
				'default' => 'primary'
			),
			'muted_link_color' => array(
				'label' => 'Muted Links',
				'default' => '',
				'inherit' => array( 'site', 'muted_text_color' )
			),
			'accent_color' => array(
				'label' => 'Accent',
				'default' => 'primary',
				'readable' => array( 'site', 'bg_color' )
			),
			'headline_color' => array(
				'label' => 'Headlines',
				'default' => '',
				'inherit' => array( 'site', 'text_color' )
			),
			'headline_link_color' => array(
				'label' => 'Headline Links',
				'default' => '',
				'inherit' => array( 'site', 'headline_color' )
			)
		),
		'actions' => array(
			'primary' => array(
				'bg_color' => array(
					'label' => 'Background',
					'default' => 'button'
				),
				'text_color' => array(
					'label' => 'Text',
					'default' => '#FFFFFF',
					'auto' => array( 'actions', 'primary', 'bg_color' )
				)
			),
			'secondary' => array(
				'bg_color' => array(
					'label' => 'Background',
					'default' => 'secondary'
				),
				'text_color' => array(
					'label' => 'Text',
					'default' => '#FFFFFF',
					'auto' => array( 'actions', 'secondary', 'bg_color' )
				)
			),
			'status' => array(
				'danger_color' => array(
					'label' => 'Danger',
					'default' => '#AE2525',
					'readable' => array( 'site', 'bg_color' )
				),
				'warning_color' => array(
					'label' => 'Warning',
					'default' => '#C75000',
					'readable' => array( 'site', 'bg_color' )
				),
				'success_color' => array(
					'label' => 'Success',
					'default' => '#15803D',
					'readable' => array( 'site', 'bg_color' )
				)
			)
		),
		'header' => array(
			'bg_color' => array(
				'label' => 'Background',
				'default' => 'card'
			),
			'text_color' => array(
				'label' => 'Text',
				'default' => 'text-main',
				'auto' => array( 'header', 'bg_color' )
			),
			'border_color' => array(
				'label' => 'Border',
				'default' => 'divider'
			),
			'menu' => array(
				'link_color' => array(
					'label' => 'Links',
					'default' => '',
					'inherit' => array( 'header', 'text_color' )
				),
				'link_hover_color' => array(
					'label' => 'Links Hover',
					'default' => 'primary'
				),
				'hover_bg_color' => array(
					'label' => 'Hover Background',
					'default' => ''
				),
				'link_active_color' => array(
					'label' => 'Links Active',
					'default' => '',
					'inherit' => array( 'header', 'menu', 'link_hover_color' )
				)
			),
			'submenu' => array(
				'bg_color' => array(
					'label' => 'Background',
					'default' => 'card'
				),
				'link_color' => array(
					'label' => 'Links',
					'default' => '',
					'inherit' => array( 'header', 'text_color' ),
					'auto' => array( 'header', 'submenu', 'bg_color' )
				),
				'link_hover_color' => array(
					'label' => 'Links Hover',
					'default' => 'primary'
				),
				'border_color' => array(
					'label' => 'Border',
					'default' => 'divider'
				)
			)
		),
		'content' => array(
			'main_bg_color' => array(
				'label' => 'Main Background',
				'default' => 'surface'
			),
			'border_color' => array(
				'label' => 'Content Border',
				'default' => 'divider'
			),
			'box_bg_color' => array(
				'label' => 'Content Box',
				'default' => 'card'
			),
			'box_border_color' => array(
				'label' => 'Box Border',
				'default' => '',
				'inherit' => array( 'content', 'border_color' )
			),
			'box_text_color' => array(
				'label' => 'Text',
				'default' => 'text-main',
				'auto' => array( 'content', 'box_bg_color' )
			),
			'box_muted_text_color' => array(
				'label' => 'Muted Text',
				'default' => 'text-secondary',
				'auto' => array( 'content', 'box_bg_color' )
			),
			'box_link_color' => array(
				'label' => 'Links',
				'default' => '',
				'inherit' => array( 'site', 'link_color' )
			),
			'page_cover_overlay_color' => array(
				'label' => 'Page Cover Overlay',
				'default' => '#00000080'
			)
		),
		'sidebar' => array(
			'bg_color' => array(
				'label' => 'Background',
				'default' => ''
			),
			'text_color' => array(
				'label' => 'Text',
				'default' => '#6b6b6b',
				'auto' => array( 'sidebar', 'bg_color' )
			),
			'title_color' => array(
				'label' => 'Title',
				'default' => 'text-main',
				'auto' => array( 'sidebar', 'bg_color' )
			),
			'title_link_color' => array(
				'label' => 'Title Link',
				'default' => '',
				'inherit' => array( 'sidebar', 'title_color' )
			),
			'link_color' => array(
				'label' => 'Links',
				'default' => '',
				'inherit' => array( 'sidebar', 'text_color' )
			)
		),
		'panel' => array(
			'bg_color' => array(
				'label' => 'Background',
				'default' => 'surface'
			),
			'text_color' => array(
				'label' => 'Text',
				'default' => 'text-main',
				'auto' => array( 'panel', 'bg_color' )
			),
			'link_color' => array(
				'label' => 'Links',
				'default' => '',
				'inherit' => array( 'site', 'muted_text_color' ),
				'auto' => array( 'panel', 'bg_color' )
			),
			'border_color' => array(
				'label' => 'Border',
				'default' => 'divider'
			)
		),
		'footer' => array(
			'bg_color' => array(
				'label' => 'Background',
				'default' => 'card'
			),
			'text_color' => array(
				'label' => 'Text',
				'default' => 'text-main',
				'auto' => array( 'footer', 'bg_color' )
			),
			'border_color' => array(
				'label' => 'Border',
				'default' => 'divider'
			),
			'title_color' => array(
				'label' => 'Title',
				'default' => '',
				'inherit' => array( 'footer', 'text_color' )
			),
			'title_link_color' => array(
				'label' => 'Title Link',
				'default' => '',
				'inherit' => array( 'footer', 'title_color' )
			),
			'link_color' => array(
				'label' => 'Links',
				'default' => '#6b6b6b',
				'auto' => array( 'footer', 'bg_color' )
			)
		)
	);

	/**
	 * Build from a set of design values (md_design passes its own), or from the
	 * active style when there's none.
	 *
	 * @since 6.3
	 */

	public function __construct( $source = null ) {
		$this->source = (array) $source;
		$this->from_site = $source === null;

		if ( $this->from_site ) {
			$styles = new md_styles;
			$this->source = $styles->active_source();
		}
	}

	/**
	 * A readable color on a background: $preferred when it reaches 4.5:1, else the
	 * palette's text, white, a fixed dark, black, or a fixed dark or light.
	 *
	 * @since 6.3
	 */

	public function text_on( $background, $preferred = '' ) {
		$palette = $this->base_palette();
		$candidates = array( $preferred, $palette['text-main']['hex'], '#FFFFFF', '#1E1E1E', '#000000' );
		$text = '';

		foreach ( $candidates as $candidate )
			if ( ! $text && $candidate && md_color_contrast( $candidate, $background ) >= 4.5 )
				$text = $candidate;

		if ( ! $text )
			$text = md_color_is_light( $background ) ? '#1E1E1E' : '#FFFFFF';

		return $text;
	}

	/**
	 * The built-in palette with saved hex overrides. Additional colors are left
	 * out, so the palette screen always shows the same set.
	 *
	 * @since 6.0
	 */

	public function base_palette() {
		$palette = array();
		$names = array(
			'background' => __( 'Page', 'md' ),
			'surface' => __( 'Surface', 'md' ),
			'card' => __( 'Card', 'md' ),
			'primary' => __( 'Primary', 'md' ),
			'secondary' => __( 'Secondary', 'md' ),
			'tertiary' => __( 'Tint', 'md' ),
			'divider' => __( 'Border', 'md' ),
			'highlight' => __( 'Highlight', 'md' ),
			'text-main' => __( 'Text', 'md' ),
			'text-secondary' => __( 'Muted Text', 'md' ),
			'button' => __( 'Button', 'md' ),
			'white' => __( 'White', 'md' )
		);

		foreach ( $this->palette as $key => $hex )
			$palette[$key] = array(
				'hex' => $hex,
				'name' => $names[$key]
			);

		$colors = $this->saved_colors();

		if ( ! empty( $colors['palette'] ) )
			foreach ( $colors['palette'] as $key => $data )
				if ( ! empty( $data['hex'] ) && isset( $palette[$key] ) )
					$palette[$key]['hex'] = $data['hex'];

		return $palette;
	}

	/**
	 * This palette in the opposite scheme, as key => hex. Surfaces and grays flip,
	 * Secondary stays a 3:1 fill, other colors keep 4.5:1 on every surface.
	 *
	 * @since 6.3
	 */

	public function opposite() {
		$palette = $this->base_palette();
		$surfaces = array( 'background', 'surface', 'card', 'divider', 'highlight' );
		$flipped = array();
		$opposite = array();

		unset( $palette['white'] );

		foreach ( $surfaces as $key )
			$flipped[$key] = md_color_flip( $palette[$key]['hex'] );

		$page = $flipped['background'];
		$dark = ! md_color_is_light( $page );

		if ( $dark )
			$flipped['card'] = md_color_readable( $flipped['card'], $page, 1.12 );

		$area = $page;

		foreach ( array( 'surface', 'card' ) as $key )
			if ( ( md_color_luminance( $flipped[$key] ) > md_color_luminance( $area ) ) === $dark )
				$area = $flipped[$key];

		foreach ( $palette as $key => $color ) {
			$hsl = md_color_hsl( $color['hex'] );
			$hex = md_color_readable( $color['hex'], $area );

			if ( isset( $flipped[$key] ) )
				$hex = $flipped[$key];
			elseif ( $key === 'secondary' )
				$hex = md_color_readable( $color['hex'], $page, 3 );
			elseif ( $key === 'button' && $dark )
				$hex = md_color_readable( $hex, '#1E1E1E' );
			elseif ( $hsl[1] < 0.2 )
				$hex = md_color_flip( $color['hex'] );

			$opposite[$key] = $hex;
		}

		return $opposite;
	}

	/**
	 * Saved colors from the values set, or the site's when built from the site.
	 *
	 * @since 6.3
	 */

	private function saved_colors() {
		$colors = $this->source['colors'] ?? array();

		if ( $this->from_site && ! isset( $this->source['colors'] ) )
			$colors = md_value( 'colors' );

		return $colors;
	}

	/**
	 * A palette key as its hex, or the value as given.
	 *
	 * @since 6.3 Moved from md_color_hex().
	 */

	public function hex( $value ) {
		$hex = $value;

		if ( empty( $value ) )
			$hex = '';
		elseif ( ! is_string( $value ) || $value[0] !== '#' ) {
			$palette = apply_filters( 'md_color_palette', $this->active_palette() );
			$hex = isset( $palette[$value] ) ? $palette[$value]['hex'] : $value;
		}

		return $hex;
	}

	/**
	 * The full selectable palette: built-in colors plus Additional Colors, used
	 * by color pickers, helpers, the editor and role resolution.
	 *
	 * @since 6.0
	 */

	public function active_palette() {
		$palette = $this->base_palette();
		$colors = $this->saved_colors();

		if ( ! empty( $colors['custom'] ) )
			foreach ( $colors['custom'] as $data )
				if ( ! empty( $data['name'] ) && ! empty( $data['hex'] ) ) {
					$key = sanitize_title( ! empty( $data['key'] ) ? $data['key'] : $data['name'] );
					$palette[$key] = array(
						'hex' => $data['hex'],
						'name' => $data['name']
					);
				}

		return $palette;
	}

	/**
	 * Translate the active MD palette into the name, slug, and color structure
	 * expected by the Block Editor and theme.json. No defaults or inheritance
	 * are resolved here; this only reformats the selectable palette.
	 *
	 * @since 4.9
	 */

	public function editor_colors() {
		$colors = array();

		foreach ( $this->active_palette() as $key => $color )
			$colors[] = array(
				'name' => $color['name'],
				'slug' => $key,
				'color' => $color['hex']
			);

		return $colors;
	}

	/**
	 * Build the Block Editor gradient presets from the active palette.
	 *
	 * @since 6.0
	 */

	public function editor_gradients( $c = array() ) {
		$c = $c ? $c : array_column( $this->editor_colors(), 'color', 'slug' );
		$gradients = array(
			'primary-secondary' => array( __( 'Primary to Secondary', 'md' ), "linear-gradient(135deg, {$c['primary']} 0%, {$c['secondary']} 100%)" ),
			'primary-fade' => array( __( 'Primary Fade', 'md' ), "linear-gradient(180deg, {$c['primary']} 0%, {$c['background']} 100%)" ),
			'surface' => array( __( 'Surface', 'md' ), "linear-gradient(180deg, {$c['background']} 0%, {$c['surface']} 100%)" ),
			'highlight' => array( __( 'Highlight', 'md' ), "linear-gradient(180deg, {$c['highlight']} 0%, {$c['background']} 100%)" ),
			'dark' => array( __( 'Dark', 'md' ), "linear-gradient(180deg, {$c['secondary']} 0%, {$c['text-main']} 100%)" )
		);
		$presets = array();

		foreach ( $gradients as $slug => $gradient )
			$presets[] = array(
				'name' => $gradient[0],
				'slug' => $slug,
				'gradient' => $gradient[1]
			);

		return $presets;
	}

	/**
	 * Project the descriptive role tree into a matching unresolved value tree.
	 * Palette keys, literal colors, and empty inherited defaults are preserved;
	 * labels and other admin metadata are removed.
	 *
	 * @since 6.0
	 */

	public function defaults() {
		return $this->role_defaults( $this->roles );
	}

	/**
	 * Recursively project role fields into their unresolved default values.
	 *
	 * @since 6.0
	 */

	private function role_defaults( $roles ) {
		if ( array_key_exists( 'default', $roles ) )
			return $roles['default'];

		$defaults = array();

		foreach ( $roles as $key => $fields )
			$defaults[$key] = $this->role_defaults( $fields );

		return $defaults;
	}

	/**
	 * Turn a merged color tree into final CSS values: palette keys become hex,
	 * then each role resolves. $saved holds only what was saved, which `auto`
	 * leaves alone.
	 *
	 * @since 6.0
	 */

	public function resolve( $colors, $palette, $saved = array() ) {
		$this->unresolved = $colors;
		$this->resolved_palette = $palette;

		foreach ( array_keys( $this->roles ) as $group )
			if ( isset( $colors[$group] ) )
				$colors[$group] = $this->resolve_palette_colors( $colors[$group], $palette );

		$this->merged = $colors;
		$this->saved = (array) $saved;

		return $this->resolve_roles( $this->roles, array(), $colors );
	}

	/**
	 * Each resolved role's palette key, in the role tree's shape: the key it was set
	 * to or inherits, or '' for typed colors and roles `auto` changed.
	 *
	 * @since 6.3
	 */

	public function references( $roles = null, $path = array() ) {
		$references = array();

		foreach ( $roles ?? $this->roles as $key => $role ) {
			$role_path = array_merge( $path, array( $key ) );

			if ( array_key_exists( 'default', $role ) )
				$references[$key] = $this->role_key( $role_path );
			else
				$references[$key] = $this->references( $role, $role_path );
		}

		return $references;
	}

	/**
	 * The palette key a role's final color comes from, or ''.
	 *
	 * @since 6.3
	 */

	private function role_key( $path ) {
		$role = $this->path_value( $this->roles, $path );
		$value = $this->path_value( $this->unresolved, $path );
		$key = '';

		if ( ( $value === '' || $value === null ) && ! empty( $role['inherit'] ) )
			$key = $this->role_key( $role['inherit'] );
		elseif ( is_string( $value ) && isset( $this->resolved_palette[$value] ) )
			$key = $value;

		if ( $key && strtolower( $this->role_color( $path ) ) !== strtolower( $this->resolved_palette[$key]['hex'] ) )
			$key = '';

		return $key;
	}

	/**
	 * Replace scalar values matching a palette key with that color's hex.
	 *
	 * @since 6.0
	 */

	private function resolve_palette_colors( $colors, $palette ) {
		foreach ( $colors as $key => $value ) {
			if ( is_array( $value ) )
				$colors[$key] = $this->resolve_palette_colors( $value, $palette );
			elseif ( is_string( $value ) && isset( $palette[$value] ) )
				$colors[$key] = $palette[$value]['hex'];
		}

		return $colors;
	}

	/**
	 * Walk the role tree, setting each role to its final color.
	 *
	 * @since 6.2
	 */

	private function resolve_roles( $roles, $path, $values ) {
		foreach ( $roles as $key => $role ) {
			$role_path = array_merge( $path, array( $key ) );

			if ( array_key_exists( 'default', $role ) )
				$values[$key] = $this->role_color( $role_path );
			else
				$values[$key] = $this->resolve_roles( $role, $role_path, $values[$key] ?? array() );
		}

		return $values;
	}

	/**
	 * One role's final color: its own, else what it inherits. `readable` roles keep their
	 * hue at 4.5:1 unless a hex was typed; unsaved `auto` roles too close to their
	 * background become Text, Contrast Text, or a fixed dark or light.
	 *
	 * @since 6.2
	 */

	private function role_color( $path ) {
		$role = $this->path_value( $this->roles, $path );
		$color = $this->path_value( $this->merged, $path );

		if ( ( $color === '' || $color === null ) && ! empty( $role['inherit'] ) )
			$color = $this->role_color( $role['inherit'] );

		$saved = $this->path_value( $this->saved, $path );
		$typed = is_string( $saved ) && strpos( $saved, '#' ) === 0;

		if ( ! empty( $role['readable'] ) && ! $typed )
			$color = md_color_readable( $color, $this->role_color( $role['readable'] ) );

		if ( empty( $role['auto'] ) || $saved )
			return $color;

		$bg = $this->role_color( $role['auto'] );

		if ( ! $bg )
			$bg = $this->role_color( array( 'content', 'main_bg_color' ) );

		if ( ! $bg || md_color_contrast( $color, $bg ) >= $this->min_contrast )
			return $color;

		$light = md_color_is_light( $bg );
		$fixed = $light ? '#1E1E1E' : '#FFFFFF';

		if ( $path === array( 'site', 'text_color' ) )
			return $fixed;

		$text = $this->role_color( array( 'site', $light ? 'text_color' : 'contrast_text_color' ) );

		return md_color_contrast( $text, $bg ) >= $this->min_contrast ? $text : $fixed;
	}

	/**
	 * Return the label of a role identified by an array path. Inherited fields
	 * use this to display the actual source field's label in the admin.
	 *
	 * @since 6.0
	 */

	public function role_label( $path ) {
		$role = $this->path_value( $this->roles, $path );

		return ! empty( $role['label'] ) ? $role['label'] : '';
	}

	/**
	 * Read a nested value from an array-key path without modifying the source.
	 * Invalid paths return null.
	 *
	 * @since 6.0
	 */

	public function path_value( $values, $path ) {
		foreach ( $path as $key ) {
			if ( ! is_array( $values ) || ! array_key_exists( $key, $values ) )
				return null;

			$values = $values[$key];
		}

		return $values;
	}

}
