<style type="text/css">

:root {
	color-scheme: <?php echo $color_scheme; ?>;
	--md-font-size: <?php echo $sizes['body']['font_size']; ?>;
	--md-font-size-small: <?php echo $sizes['small']['font_size']; ?>;
	--md-font-size-tiny: <?php echo $sizes['tiny']['font_size']; ?>;
	--md-font-size-intro: <?php echo $sizes['intro']['font_size']; ?>;
	--md-line-height: <?php echo $sizes['body']['line_height']; ?>;
	--md-line-height-small: <?php echo $sizes['small']['line_height']; ?>;
	--md-line-height-tiny: <?php echo $sizes['tiny']['line_height']; ?>;
	--md-line-height-intro: <?php echo $sizes['intro']['line_height']; ?>;
	--md-bold: <?php echo $bold; ?>;

	--md-huge: <?php echo $sizes['huge']['font_size']; ?>;
	--md-huge-line-height: <?php echo $sizes['huge']['line_height']; ?>;
	--md-h1: <?php echo $sizes['h1']['font_size']; ?>;
	--md-h1-line-height: <?php echo $sizes['h1']['line_height']; ?>;
	--md-h2: <?php echo $sizes['h2']['font_size']; ?>;
	--md-h2-line-height: <?php echo $sizes['h2']['line_height']; ?>;
	--md-h3: <?php echo $sizes['h3']['font_size']; ?>;
	--md-h3-line-height: <?php echo $sizes['h3']['line_height']; ?>;
	--md-h4: <?php echo $sizes['h4']['font_size']; ?>;
	--md-h4-line-height: <?php echo $sizes['h4']['line_height']; ?>;
	--md-h5: <?php echo $sizes['h5']['font_size']; ?>;
	--md-h5-line-height: <?php echo $sizes['h5']['line_height']; ?>;
	--md-h6: <?php echo $sizes['h6']['font_size']; ?>;
	--md-h6-line-height: <?php echo $sizes['h6']['line_height']; ?>;

	--md-small: <?php echo $spacers['small']['desktop']; ?>px;
	--md-third: <?php echo $spacers['third']['desktop']; ?>px;
	--md-half: <?php echo $spacers['half']['desktop']; ?>px;
	--md-single: <?php echo $spacers['single']['desktop']; ?>px;
	--md-mid: <?php echo $spacers['mid']['desktop']; ?>px;
	--md-double: <?php echo $spacers['double']['desktop']; ?>px;
	--md-triple: <?php echo $spacers['triple']['desktop']; ?>px;
	--md-quad: <?php echo $spacers['quad']['desktop']; ?>px;

	--md-single-x: <?php echo $spacers['single']['fluid']; ?>;
	--md-mid-x: <?php echo $spacers['mid']['fluid']; ?>;
	--md-double-x: <?php echo $spacers['double']['fluid']; ?>;
	--md-triple-x: <?php echo $spacers['triple']['fluid']; ?>;
	--md-quad-x: <?php echo $spacers['quad']['fluid']; ?>;

	--md-width-site: <?php echo $site_width; ?>px;
	--md-width-content: <?php echo $content_width; ?>px;
	--md-width-alignwide: <?php echo $alignwide_width; ?>px;
	--md-width-post: <?php echo $post_width; ?>px;
	--md-width-sidebar: <?php echo $sidebar_width; ?>px;
	--md-width-panel: <?php echo $panel_width; ?>px;
	--md-width-site-wide: <?php echo $site_width_wide; ?>px;

	--md-border-radius: <?php echo $effects['border_radius']; ?>;
	--md-border-width: <?php echo $effects['border_width']; ?>;
	--md-field-radius: <?php echo $effects['field_radius']; ?>;
	--md-field-border-width: <?php echo $effects['field_border_width']; ?>;
	--md-field-bg: <?php echo $effects['field_bg']; ?>;
	--md-field-focus-outline: <?php echo $effects['field_focus_outline']; ?>;
	--md-field-focus-shadow: <?php echo $effects['field_focus_shadow']; ?>;
	--md-field-gap: <?php echo $effects['field_gap']; ?>;
	--md-field-align: <?php echo $effects['field_align']; ?>;
	--md-field-inner-radius: <?php echo $effects['field_inner_radius']; ?>;
	--md-field-button-radius: <?php echo $effects['field_button_radius']; ?>;
	--md-field-overlap: <?php echo $effects['field_overlap']; ?>;
	--md-box-shadow: <?php echo $effects['box_shadow']['default']; ?>;
	--md-box-shadow-small: <?php echo $effects['box_shadow']['small']; ?>;
	--md-box-shadow-medium: <?php echo $effects['box_shadow']['medium']; ?>;
	--md-box-shadow-large: <?php echo $effects['box_shadow']['large']; ?>;
	--md-box-shadow-huge: <?php echo $effects['box_shadow']['huge']; ?>;
	--md-button-border: 0;
	--md-button-radius: <?php echo $buttons['radius']; ?>;
	--md-button-shadow: <?php echo $buttons['shadow']; ?>;
	--md-shadow-color: <?php echo $effects['shadow_color']; ?>;
	--md-shade-color: #000;
	--md-transition: 0.3s;
	--md-transition-slow: 0.5s;

	--md-color-background: <?php echo $colors['palette']['background']; ?>;
	--md-color-surface: <?php echo $colors['palette']['surface']; ?>;
	--md-color-card: <?php echo $colors['palette']['card']; ?>;
	--md-color-primary: <?php echo $colors['palette']['primary']; ?>;
	--md-color-secondary: <?php echo $colors['palette']['secondary']; ?>;
	--md-color-tertiary: <?php echo $colors['palette']['tertiary']; ?>;
	--md-color-divider: <?php echo $colors['palette']['divider']; ?>;
	--md-color-highlight: <?php echo $colors['palette']['highlight']; ?>;
	--md-color-text: <?php echo $colors['palette']['text-main']; ?>;
	--md-color-text-secondary: <?php echo $colors['palette']['text-secondary']; ?>;
	--md-color-warning: <?php echo $colors['actions']['status']['warning_color']; ?>;
	--md-color-danger: <?php echo $colors['actions']['status']['danger_color']; ?>;
	--md-color-success: <?php echo $colors['actions']['status']['success_color']; ?>;
	--md-color-white: <?php echo $colors['palette']['white']; ?>;

	--md-site-background: <?php echo $color_css['site']['bg_color']; ?>;
	--md-site-text: <?php echo $color_css['site']['text_color']; ?>;
	--md-site-text-muted: <?php echo $color_css['site']['muted_text_color']; ?>;
	--md-site-text-contrast: <?php echo $color_css['site']['contrast_text_color']; ?>;
	--md-site-links: <?php echo $color_css['site']['link_color']; ?>;
	--md-site-links-muted: <?php echo $color_css['site']['muted_link_color']; ?>;
	--md-accent: <?php echo $color_css['site']['accent_color']; ?>;
	--md-site-headlines: <?php echo $color_css['site']['headline_color']; ?>;
	--md-site-headline-links: <?php echo $color_css['site']['headline_link_color']; ?>;
	--md-site-title: <?php echo $logo_colors['site_title'] ?? $logo['site_title']['color']; ?>;
	--md-site-tagline: <?php echo $logo_colors['site_tagline'] ?? $logo['site_tagline']['color']; ?>;
	--md-highlight-text: <?php echo md_color_is_light( $colors['palette']['highlight'] ) ? '#1E1E1E' : '#FFFFFF'; ?>;

	--md-tint: color-mix(in srgb, currentColor 8%, transparent);
	--md-tint-strong: color-mix(in srgb, currentColor 15%, transparent);
	--md-shade: color-mix(in srgb, var(--md-shade-color) 50%, transparent);
	--md-shade-strong: color-mix(in srgb, var(--md-shade-color) 75%, transparent);
	--md-text: var(--md-site-text);
	--md-text-muted: var(--md-site-text-muted);
	--md-links: var(--md-site-links);
	--md-links-muted: var(--md-site-links-muted);
	--md-headlines: var(--md-site-headlines);
	--md-headline-links: var(--md-site-headline-links);
	--md-border: var(--md-content-border);

	--md-action-primary: <?php echo $color_css['actions']['primary']['bg_color']; ?>;
	--md-action-primary-text: <?php echo $color_css['actions']['primary']['text_color']; ?>;
	--md-action-secondary: <?php echo $color_css['actions']['secondary']['bg_color']; ?>;
	--md-action-secondary-text: <?php echo $color_css['actions']['secondary']['text_color']; ?>;
	--md-action-outline: <?php echo $outline; ?>;

	--md-header-background: <?php echo $color_css['header']['bg_color']; ?>;
	--md-header-text: <?php echo $color_css['header']['text_color']; ?>;
	--md-header-border: <?php echo $color_css['header']['border_color']; ?>;
	--md-header-menu-links: <?php echo $color_css['header']['menu']['link_color']; ?>;
	--md-header-menu-hover: <?php echo $color_css['header']['menu']['link_hover_color']; ?>;
	--md-header-menu-hover-background: <?php echo $color_css['header']['menu']['hover_bg_color'] ?: 'rgba(0, 0, 0, 0.08)'; ?>;
	--md-header-menu-active: <?php echo $color_css['header']['menu']['link_active_color']; ?>;
	--md-header-submenu-background: <?php echo $color_css['header']['submenu']['bg_color']; ?>;
	--md-header-submenu-links: <?php echo $color_css['header']['submenu']['link_color']; ?>;
	--md-header-submenu-hover: <?php echo $color_css['header']['submenu']['link_hover_color']; ?>;
	--md-header-submenu-border: <?php echo $color_css['header']['submenu']['border_color']; ?>;

	--md-content-main-background: <?php echo $color_css['content']['main_bg_color']; ?>;
	--md-content-box-background: <?php echo $color_css['content']['box_bg_color']; ?>;
	--md-content-box-border: <?php echo $color_css['content']['box_border_color']; ?>;
	--md-content-box-text: <?php echo $color_css['content']['box_text_color']; ?>;
	--md-content-box-text-muted: <?php echo $color_css['content']['box_muted_text_color']; ?>;
	--md-content-box-links: <?php echo $color_css['content']['box_link_color']; ?>;
	--md-content-border: <?php echo $color_css['content']['border_color']; ?>;
	--md-page-cover-overlay: <?php echo $colors['content']['page_cover_overlay_color']; ?>;
	--md-form-background: var(--md-content-box-background);
	--md-form-text: var(--md-content-box-text);
	--md-form-text-muted: var(--md-content-box-text-muted);
	--md-form-border: var(--md-content-box-border);
	--md-tag-background: var(--md-color-tertiary);
	--md-tag-text: var(--md-on-tertiary);
	--md-tag-text-muted: var(--md-on-tertiary);

	--md-sidebar-background: <?php echo ! empty( $color_css['sidebar']['bg_color'] ) ? $color_css['sidebar']['bg_color'] : 'transparent'; ?>;
	--md-sidebar-text: <?php echo $color_css['sidebar']['text_color']; ?>;
	--md-sidebar-links: <?php echo $color_css['sidebar']['link_color']; ?>;
	--md-sidebar-title: <?php echo $color_css['sidebar']['title_color']; ?>;
	--md-sidebar-title-links: <?php echo $color_css['sidebar']['title_link_color']; ?>;

	--md-panel-background: <?php echo $color_css['panel']['bg_color']; ?>;
	--md-panel-text: <?php echo $color_css['panel']['text_color']; ?>;
	--md-panel-links: <?php echo $color_css['panel']['link_color']; ?>;
	--md-panel-border: <?php echo $color_css['panel']['border_color']; ?>;

	--md-footer-background: <?php echo $color_css['footer']['bg_color']; ?>;
	--md-footer-text: <?php echo $color_css['footer']['text_color']; ?>;
	--md-footer-border: <?php echo $color_css['footer']['border_color']; ?>;
	--md-footer-links: <?php echo $color_css['footer']['link_color']; ?>;
	--md-footer-title: <?php echo $color_css['footer']['title_color']; ?>;
	--md-footer-title-links: <?php echo $color_css['footer']['title_link_color']; ?>;

	<?php foreach ( $variables as $name => $value )
		echo "\t--md-$name: $value;\n"; ?>
}

/* Portable fallbacks for presets registered in theme.json. */

:where(:root) {
	--wp--preset--spacing--small: <?php echo $spacers['small']['desktop']; ?>px;
	--wp--preset--spacing--third: <?php echo $spacers['third']['desktop']; ?>px;
	--wp--preset--spacing--half: <?php echo $spacers['half']['desktop']; ?>px;
	--wp--preset--spacing--single: <?php echo $spacers['single']['desktop']; ?>px;
	--wp--preset--spacing--mid: <?php echo $spacers['mid']['desktop']; ?>px;
	--wp--preset--spacing--double: <?php echo $spacers['double']['desktop']; ?>px;
	--wp--preset--spacing--triple: <?php echo $spacers['triple']['desktop']; ?>px;
	--wp--preset--spacing--quad: <?php echo $spacers['quad']['desktop']; ?>px;

	--wp--preset--font-size--tiny: var(--md-font-size-tiny);
	--wp--preset--font-size--small: var(--md-font-size-small);
	--wp--preset--font-size--normal: var(--md-font-size);
	--wp--preset--font-size--intro: var(--md-font-size-intro);
	<?php foreach ( array( 1, 2, 3, 4, 5, 6 ) as $level ) : ?>
	--wp--preset--font-size--h-<?php echo $level; ?>: var(--md-h<?php echo $level; ?>);
	<?php endforeach; ?>
	--wp--preset--font-size--huge: var(--md-huge);
	--wp--preset--font-family--body: <?php echo $font_family; ?>;
	--wp--preset--font-family--heading: <?php echo $h1_font_family; ?>;

	--wp--preset--border-radius--rounded: var(--md-border-radius);
	--wp--preset--shadow--small: var(--md-box-shadow-small);
	--wp--preset--shadow--medium: var(--md-box-shadow-medium);
	--wp--preset--shadow--large: var(--md-box-shadow-large);
	--wp--preset--shadow--huge: var(--md-box-shadow-huge);
	--wp--preset--shadow--hard: 6px 6px 0 currentColor;

	--wp--preset--color--background: var(--md-color-background);
	--wp--preset--color--surface: var(--md-color-surface);
	--wp--preset--color--card: var(--md-color-card);
	--wp--preset--color--primary: var(--md-color-primary);
	--wp--preset--color--secondary: var(--md-color-secondary);
	--wp--preset--color--tertiary: var(--md-color-tertiary);
	--wp--preset--color--divider: var(--md-color-divider);
	--wp--preset--color--highlight: var(--md-color-highlight);
	--wp--preset--color--text-main: var(--md-color-text);
	--wp--preset--color--text-secondary: var(--md-color-text-secondary);
	--wp--preset--color--button: var(--md-color-button);
	--wp--preset--color--white: var(--md-color-white);
}
