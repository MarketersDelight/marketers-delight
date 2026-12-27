<style type="text/css">

/*------------------------------*\
	$HEADER
\*------------------------------*/

.header {
	background-color: var(--md-header-background);
	color: var(--md-header-text);
	<?php echo $text_styles['header']; ?>
}

.header:not(.cover) { border-block-end: <?php echo $effects['divider_width']; ?> <?php echo $effects['divider_style']; ?> var(--md-header-border); }

.header.sticky {
	position: sticky;
		inset-block-start: 0;
		inset-inline: 0;
	z-index: 80;
}

.header a { text-decoration: none; }

<?php if ( ! empty ( $colors['header']['bg_color'] ) ) : ?>
.is-box-style .header.cover { background-color: transparent; }
<?php endif; ?>

.full-cover .header {
	background-color: transparent;
	margin-block-start: var(--md-half);
	position: absolute;
		inset-inline-start: 0;
	width: 100%;
	z-index: 10;
}

.header .inner {
	align-items: center;
	display: flex;
	justify-content: space-between;
}

.header-controls {
	align-items: center;
	display: flex;
	gap: var(--md-half);
	padding-block: var(--md-third);
}

.header-triggers {
	align-items: center;
	display: flex;
	gap: var(--md-half);
}

.header .trigger { color: var(--md-header-text); }

.header .menu-scroller { margin-block-end: 0; }

/* LAYOUTS */

.header.simple :is(.inner, .header-primary, .header-aside, .header-controls, .header-triggers) { justify-content: center; }

.header.simple .site-title { text-align: center; }

.header.simple .logo + .site-details { text-align: start; }

.left .header-triggers { justify-content: space-between; }

.right .header-triggers {
	flex-direction: row-reverse;
	justify-content: start;
}

.right .logo { order: 2; }

.right .site-title {
	justify-content: end;
	text-align: right;
}

/* SITE TITLE + TAGLINE */

.logo {
	--md-logo-accent: var(--md-accent);
	flex: <?php echo $logo_flex; ?>;
	max-width: <?php echo $logo_width; ?>;
}

.logo a { display: block; }

.site-title {
	align-items: center;
	display: flex;
	<?php echo md_setting( array( 'header', 'display', 'align_logo' ) ) ? 'flex-direction: column; text-align: center;' : ''; ?>
	gap: var(--md-small) var(--md-half);
	position: relative;
}

.site-title a:before {
	content: '';
	height: 100%;
	position: absolute;
		inset-inline-start: 0;
		inset-block-start: 0;
	width: 100%;
}

<?php if ( md_setting( array( 'header', 'display', 'align_tagline' ) ) ) : ?>
.site-details {
	align-items: center;
	display: flex;
	gap: var(--md-third);
}
<?php endif; ?>

.site-name {
	<?php echo $text_styles['site_title']; ?>
}

.site-name, .site-name a, .site-name a:hover { color: var(--md-site-title); }

.tagline {
	color: var(--md-site-tagline);
	<?php echo $text_styles['tagline']; ?>
}

.tagline a { color: var(--md-site-tagline); }

/* QUERIES */

@media (min-width: 900px) {
	.header-primary, .header-aside {
		align-items: center;
		display: flex;
		gap: var(--md-half);
	}
	.header-triggers, .header-controls .trigger { display: none; }
	.menu-scroller .scroller-arrow { display: none; }
	.menu-scroller .scroller-list { overflow: visible; }
	/* LAYOUTS */
	.right .header-primary { order: 2; }
	.right .header-controls { order: 3; }
	.right .search-form, .right .input-field { flex-direction: row-reverse; }
	.right .form-icons .input { padding-inline: var(--md-half) 0; }
	.center .header-primary { order: -1; }
	.center .header-aside {
		justify-content: end;
		order: 3;
	}
	.center .site-title { justify-content: center; }
	.header.simple .header-primary, .header.simple .header-aside { padding-block: var(--md-third); }
	/* STATES */
	.header.toggle-search .inner { column-gap: var(--md-half); }
	.toggle-search.from-aside .header-primary, .toggle-search.from-primary .header-aside,
	.toggle-search .header-menu, .toggle-search .link { display: none; }
	.toggle-search .search-form,
	.toggle-search.from-primary .header-primary, .toggle-search.from-aside .header-aside { flex: 1; }
}

@media (max-width: 900px) {
	.full-cover .header[class*="toggle-"] { position: static; }
	.header .inner {
		flex-direction: column;
		padding-inline: 0;
	}
	.header-controls {
		padding-inline: var(--md-half);
		width: 100%;
	}
	.header-primary, .header-aside {
		display: flex;
		flex-direction: column;
		width: 100%;
	}
	.menu-scroller {
		background-color: var(--md-tint);
		border-block: var(--md-border-width) solid var(--md-header-border);
	}
	.menu-scroll .header-controls { padding-block-end: var(--md-half); }
	.header-triggers { flex: 1; }
	.header:where(:not(.menu-scroll)) :is(.primary-menu, .aside-menu),
	.header-primary .link, .header-aside .link { display: none; }
	.toggle-menu .primary-menu, .toggle-menu .aside-menu { display: block; }
	/* SEARCH */
	.header .search-form {
		display: none;
		padding: var(--md-half);
	}
	.toggle-search .search-form { display: flex; }
	/* LAYOUTS */
	.left .header-triggers, .center .header-triggers { justify-content: end; }
	.right .header-triggers { order: -1; }
	/* COVER */
	.full-cover .header[class*="toggle-"] :is(.site-name a, .logo a, .tagline, .trigger, .nav-menu > .menu-item > a) { color: inherit; }
}

<?php if ( $style_chooser ) : ?>
/* STYLE CHOOSER */

.header-style-chooser { position: relative; }

@media (min-width: 900px) {
	.toggle-search .header-style-chooser { display: none; }
}

.md-style-current { white-space: nowrap; }

:root:not([data-md-scheme="dark"]) .md-when-dark,
:root[data-md-scheme="dark"] .md-when-light { display: none; }

.md-style-menu {
	background-color: var(--md-header-submenu-background);
	border: var(--md-border-width) solid var(--md-header-submenu-border);
	border-radius: var(--md-border-radius);
	box-shadow: var(--md-box-shadow-small);
	display: none;
	flex-direction: column;
	font-size: var(--md-font-size-small);
	inset-block-start: calc(100% + var(--md-small));
	inset-inline-end: 0;
	line-height: var(--md-line-height-small);
	padding-block: var(--md-small);
	position: absolute;
	width: <?php echo $submenu_width; ?>;
	z-index: 70;
}

.toggle-md-style-chooser > .md-style-menu { display: flex; }

.md-style-menu [hidden] { display: none; }

.md-style-menu-label {
	color: var(--md-text-muted);
	font-size: var(--md-font-size-tiny);
	padding: var(--md-small) var(--md-half);
}

.md-style-menu-item {
	align-items: center;
	color: var(--md-header-submenu-links);
	cursor: pointer;
	display: flex;
	gap: var(--md-small);
	padding: var(--md-small) var(--md-half);
	text-align: start;
	width: 100%;
}

.md-style-menu-item:is(:hover, :focus-visible) { color: var(--md-header-submenu-hover); }

.md-style-menu-item[aria-checked="true"] {
	background-color: var(--md-tint-strong);
	font-weight: var(--md-bold);
}

.md-style-menu-divider {
	border-block-start: var(--md-border-width) solid var(--md-header-submenu-border);
	margin-block: var(--md-small);
}

.md-style-menu-palettes {
	display: flex;
	gap: var(--md-small);
	padding: var(--md-small) var(--md-half);
}

.md-style-menu-palettes .md-style-menu-item {
	border-radius: var(--md-border-radius);
	flex: 1;
	justify-content: center;
	padding: var(--md-small);
}

@media (max-width: 900px) {
	:is(.header-primary, .header-aside) .header-style-chooser:not(.toggle-md-style-chooser),
	.toggle-md-style-chooser > .md-style-chooser-button { display: none; }
	:is(.header-primary, .header-aside) .toggle-md-style-chooser {
		order: -1;
		padding: var(--md-small) var(--md-half) var(--md-half);
	}
	.md-style-menu {
		position: static;
		width: auto;
	}
}

<?php endif; ?>
@media (min-width: 600px) {
		.admin-bar .header.sticky { inset-block-start: var(--wp-admin--admin-bar--height); }
}

@media (max-width: 600px) {
	<?php echo md_setting( array( 'header', 'display', 'hide_title_mobile' ) ) ? '.site-name span { display: none; }' : ''; ?>
	<?php echo md_setting( array( 'header', 'display', 'hide_tagline_mobile' ) ) ? '.tagline { display: none; }' : ''; ?>
	.logo { flex-basis: <?php echo $logo_width_mobile; ?>; max-width: <?php echo $logo_width_mobile; ?>; }
}
