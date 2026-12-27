<style type="text/css">

/*------------------------------*\
	$MENUS
\*------------------------------*/

.menu, .menu ul { list-style: none; }

.format :is(.menu, .menu ul) {
	margin-block: 0;
	margin-inline-start: 0;
}

.menu .menu-item { margin-block-end: 0; }

.menu .menu-item a {
	display: block;
	padding-block: var(--md-third);
	text-decoration: none;
}

.menu .menu-item a:hover { text-decoration: underline; }

.menu .sub-menu { padding-inline-start: var(--md-half); }

.menu-item-title { display: block; }

.menu-item-desc {
	color: var(--md-text-muted);
	display: block;
	font-size: var(--md-font-size-tiny);
	line-height: 1.3;
	margin-block-start: var(--md-small);
}

/* NAV MENUS */

.nav-menu .menu-item {
	display: flex;
	position: relative;
}

.nav-menu .menu-item a {
	color: var(--md-header-menu-links);
	padding: var(--md-half);
	position: relative;
	width: 100%;
}

.nav-menu .menu-item-has-children > a { flex: 1; }

.nav-menu .menu-item-has-children > .trigger { padding-inline: var(--md-half); }

.nav-menu .trigger-icon:after { content: '\e80e'; }

.nav-menu .menu-item-has-desc > a {
	line-height: 1.25;
	padding-block: var(--md-third);
}

.nav-menu .current-menu-item > .toggle,
.nav-menu .menu-item:is(.current-menu-item, .current-menu-ancestor) > :is(a, .trigger) { color: var(--md-header-menu-active); }

/* SUB MENU */

.nav-menu .sub-menu {
	height: 0;
	opacity: 0;
	padding-inline-start: 0;
	transform: translateY(-10px);
	visibility: hidden;
	z-index: 70;
}

.nav-menu .sub-menu .menu-item a,
.nav-menu .sub-menu .trigger { color: var(--md-header-submenu-links); }

.nav-menu .sub-menu .menu-item a { display: block; }

@media all and (min-width: 900px) {
	.nav-menu {
		align-items: center;
		display: flex;
	}
	.nav-menu .menu-item:hover,
	.nav-menu .menu-item:hover > a,
	.nav-menu .menu-item:hover > .toggle { color: var(--md-header-menu-hover); }
	.nav-menu .menu-item:hover > a .menu-item-desc { color: inherit; }
	.nav-menu .menu-item-has-children a { padding-inline-end: 0; }
	/* SUB MENU */
	.nav-menu .sub-menu {
		background-color: var(--md-header-submenu-background);
		border: var(--md-border-width) solid var(--md-header-submenu-border);
		border-radius: var(--md-border-radius);
		box-shadow: var(--md-box-shadow-small);
		font-size: var(--md-font-size-small);
		inset-block-start: 100%;
		inset-inline-end: 0;
		line-height: var(--md-line-height-small);
		position: absolute;
		width: <?php echo $submenu_width; ?>;
	}
	.nav-menu .sub-menu .menu-item-has-children { flex-direction: row-reverse; }
	.nav-menu .menu-item-has-children:hover > .sub-menu,
	.nav-menu .menu-item-has-children.toggle-menu-item > .sub-menu {
		height: auto;
		opacity: 1;
		transition: opacity 200ms linear,transform 200ms ease-out;
		transform: translateY(0);
		visibility: visible;
	}
	.nav-menu .sub-menu .sub-menu {
		inset-block-start: 0;
		inset-inline-start: calc(-1 * <?php echo $submenu_width; ?>);
	}
	.nav-menu .sub-menu .menu-item { align-items: end; }
	.nav-menu .sub-menu .menu-item:hover {
		background-color: var(--md-tint);
		color: var(--md-header-submenu-hover);
	}
	.nav-menu .sub-menu .menu-item:first-child:hover { border-radius: var(--md-border-radius) var(--md-border-radius) 0 0; }
	.nav-menu .sub-menu .menu-item:last-child:hover { border-radius: 0 0 var(--md-border-radius) var(--md-border-radius); }
	.nav-menu .sub-menu .menu-item:not(:last-child) { border-block-end: var(--md-border-width) solid var(--md-header-submenu-border); }
	.nav-menu .sub-menu .trigger { padding: var(--md-half); }
	.nav-menu .sub-menu .trigger-icon:after { content: '\e816'; }
	/* SUB MENU ALT DIRECTION */
	.sub-alt .sub-menu { inset-inline-end: inherit; }
	.sub-alt .menu-item-has-children { flex-direction: inherit; }
	.sub-alt .sub-menu .sub-menu { inset-inline-start: <?php echo $submenu_width; ?>; }
	.sub-alt .sub-menu .menu-item-has-children a { order: inherit; }
	.sub-alt .sub-menu .trigger-icon:after { content: '\e80f'; }
}

@media all and (max-width: 900px) {
	/* MENU ITEM */
	:where(.nav-menu) .menu-item { flex-flow: wrap; }
	:where(.nav-menu) .menu-item:not(.toggle-menu-item):hover > :is(a, .toggle) { background-color: var(--md-header-menu-hover-background); }
    .header.center.toggle-menu .header-primary:not(:last-child),
	:where(.nav-menu) .menu-item:not(:last-child) { border-block-end: var(--md-border-width) solid var(--md-header-border); }
	/* TOGGLE */
	.nav-menu .toggle .trigger-icon {
		align-items: center;
		background-color: var(--md-tint);
		border-radius: 50%;
		display: flex;
		height: var(--md-single);
		justify-content: center;
		width: var(--md-single);
	}
	.nav-menu .toggle-menu-item > .trigger .trigger-icon:after { content: '\e817'; }
	/* SUB MENU */
	.nav-menu .sub-menu { flex-basis: 100%; }
	.nav-menu .toggle-menu-item > .sub-menu {
		height: auto;
		opacity: 1;
		padding-block-end: var(--md-third);
		padding-inline-start: var(--md-half);
		transition: opacity 200ms linear, transform 200ms ease-out;
		transform: translateY(0);
		visibility: visible;
	}
	.nav-menu .sub-menu .menu-item { border-inline-start: 2px solid var(--md-header-border); }
	.nav-menu .sub-menu .menu-item:not(:last-child) { border-block-end: 0; }
	.nav-menu .sub-menu .current-menu-item { border-inline-start-color: var(--md-header-menu-active); }
	.nav-menu .sub-menu .menu-item a {
		font-size: var(--md-font-size-small);
		padding-block: var(--md-small);
	}
	.nav-menu .sub-menu .sub-menu { padding-block-end: 0; }
	/* SCROLL */
	.menu-scroller .nav-menu { display: flex; }
	.menu-scroller .nav-menu > .menu-item {
		border-block-end: 0;
		flex-shrink: 0;
		white-space: nowrap;
	}
	@supports not (anchor-scope: --item) {
		.menu-scroller .nav-menu :is(.sub-menu, .trigger) { display: none; }
	}
	@supports (anchor-scope: --item) {
		.menu-scroller .menu-item {
			anchor-name: --item;
			anchor-scope: --item;
		}
		.menu-scroller .menu-item-has-children > a { padding-inline-end: 0; }
		.menu-scroller .nav-menu .toggle .trigger-icon {
			background-color: transparent;
			height: auto;
			width: auto;
		}
		.menu-scroller .menu-item > .sub-menu {
			background-color: var(--md-header-submenu-background);
			border-radius: var(--md-border-radius);
			box-shadow: var(--md-box-shadow-small);
			padding: 0;
			position: fixed;
				inset-block-start: anchor(end);
				inset-inline-start: anchor(start);
			position-anchor: --item;
			position-try-fallbacks: flip-inline;
			white-space: normal;
			width: <?php echo $submenu_width; ?>;
		}
		.menu-scroller .sub-menu .menu-item { border-inline-start: 0; }
		.menu-scroller .sub-menu .sub-menu {
			box-shadow: none;
			position: static;
			width: auto;
		}
	}
}
