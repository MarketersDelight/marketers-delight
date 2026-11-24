<style type="text/css">

/*------------------------------*\
	$HEADER
\*------------------------------*/

.header {
	background-color: var(--md-header-background);
	color: var(--md-header-text);
	<?php echo $typography['header']; ?>
}

<?php if ( $effects['divider_width'] ) : ?>
.header:not(.cover) { border-block-end: <?php echo $effects['divider_width']; ?> solid var(--md-header-border); }
<?php endif; ?>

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
	position: absolute;
		inset-inline-start: 0;
		inset-block-start: var(--md-half);
	width: 100%;
	z-index: 10;
}

.admin-bar.full-cover .header { inset-block-start: var(--wp-admin--admin-bar--height); }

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

<?php if ( $logo_width ) : ?>
.logo {
	flex: 1 0 <?php echo $logo_width; ?>;
	max-width: <?php echo $logo_width; ?>;
}
<?php endif; ?>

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
	<?php echo $typography['site_title']; ?>
}

.site-name, .site-name a, .site-name a:hover { color: var(--md-site-title); }

.tagline {
	color: var(--md-site-tagline);
	<?php echo $typography['tagline']; ?>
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
	.menu-scroller { border-block-start: var(--md-border-width) solid var(--md-header-border); }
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

@media (min-width: 600px) {
		.admin-bar .header.sticky { inset-block-start: var(--wp-admin--admin-bar--height); }
}

@media (max-width: 600px) {
	<?php echo md_setting( array( 'header', 'display', 'hide_title_mobile' ) ) ? '.site-name span { display: none; }' : ''; ?>
	<?php echo md_setting( array( 'header', 'display', 'hide_tagline_mobile' ) ) ? '.tagline { display: none; }' : ''; ?>
	<?php if ( $logo_width_mobile ) : ?>
	.logo { flex-basis: <?php echo $logo_width_mobile; ?>; max-width: <?php echo $logo_width_mobile; ?>; }
	<?php endif; ?>
}
