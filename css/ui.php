<style type="text/css">

.overlay {
	background-color: var(--md-overlay, var(--md-page-cover-overlay));
	border-radius: inherit;
	content: '';
	display: block;
	inset: 0;
	opacity: var(--md-overlay-opacity, 1);
	position: absolute;
}

:where(:has(> .overlay, > .cover-image)) > :where(:not(.overlay, .cover-image)) { position: relative; }

.has-image > .overlay { background-image: linear-gradient(to bottom, transparent, color-mix(in srgb, var(--md-overlay, var(--md-page-cover-overlay)) 100%, transparent)); }

.clickable:after, .post-nav a:after {
	content: '';
	position: absolute;
		inset: 0;
	z-index: 50;
}

.clickable:focus-visible, .post-nav a:focus-visible { outline: 0; }

.clickable:focus-visible:after, .post-nav a:focus-visible:after {
	outline: 2px solid;
	outline-offset: 2px;
}

.clickout,
.byline :is(a:not(.clickable, :has(> .avatar)), .share .toggle) {
	position: relative;
	z-index: 60;
}

.close, .close.circle-icon {
	background-color: transparent;
	color: var(--md-color-danger);
	cursor: pointer;
	font-size: var(--md-h6);
}

.close:hover { background-color: var(--md-tint-strong); }

/* SCROLLER */

.scroller-nav {
	align-items: center;
	display: flex;
	min-width: 0;
}

:where(.scroller-nav:not(:last-child, .stack > *)) { margin-block-end: var(--md-single); }

.scroller-arrow {
	align-self: stretch;
	appearance: none;
	background: transparent;
	border: 0;
	border-radius: 0;
	box-shadow: none;
	color: var(--md-text-muted);
	cursor: pointer;
	flex-shrink: 0;
	font-size: var(--md-h5);
	padding: 0 var(--md-third);
	transform: none;
	transition: color 0.2s;
}

.scroller-arrow:hover {
	background: transparent;
	box-shadow: none;
	color: var(--md-links);
	transform: none;
}

.scroller-list {
	display: flex;
	flex: 1;
	flex-wrap: nowrap;
	gap: var(--md-third);
	min-width: 0;
	overflow-x: auto;
	scroll-behavior: smooth;
	scrollbar-width: none;
	-webkit-overflow-scrolling: touch;
}

.scroller-list::-webkit-scrollbar { display: none; }

.scroller-list > * {
	flex-shrink: 0;
	margin-block: 0;
}

.scroller-nav > .scroller-list {
	margin-block: calc(-1 * var(--md-third));
	padding-block: var(--md-third);
}

.scroller-arrow.arrow-hidden { display: none; }

.scroller-loop {
	display: block;
	margin-block-end: 0;
	position: relative;
}

.scroller-loop > .loop.scroll:not(:last-child) { margin-block-end: calc(-1 * var(--md-scroll-inset, var(--md-half))); }

.scroller-loop > .scroller-arrow { display: none; }

@media (min-width: 800px) {
	.scroller-loop > .scroller-arrow:not(.arrow-hidden) {
		align-items: center;
		background-color: var(--md-color-card);
		border-radius: 50%;
		box-shadow: var(--md-box-shadow-small);
		color: var(--md-text);
		display: flex;
		height: var(--md-double);
		inset-block-start: var(--md-scroller-arrow-top, 50%);
		justify-content: center;
		padding: 0;
		position: absolute;
		translate: 0 -50%;
		width: var(--md-double);
		z-index: 6;
	}

	.scroller-loop { --md-scroller-arrow-offset: min(0.5 * var(--md-double), max(var(--md-half), (100vw - var(--md-width-site)) / 2 - var(--md-half))); }

	.scroller-loop > .scroller-arrow-prev { inset-inline-start: calc(-1 * var(--md-scroller-arrow-offset)); }

	.scroller-loop > .scroller-arrow-next { inset-inline-end: calc(-1 * var(--md-scroller-arrow-offset)); }

	.scroller-loop > .scroller-arrow:hover {
		background-color: var(--md-color-card);
		box-shadow: var(--md-box-shadow);
		color: var(--md-links);
	}
}

/* TOOLTIP */

.tooltip {
	align-items: center;
	background-color: var(--md-shade-strong);
	border-radius: var(--md-border-radius);
	color: var(--md-site-text-contrast);
	cursor: default;
	display: none;
	font-size: var(--md-font-size-tiny);
	gap: var(--md-third);
	justify-content: center;
	line-height: var(--md-line-height-tiny);
	padding: var(--md-third);
	position: absolute;
	width: calc(var(--md-triple) * 2);
}

.tooltip:after {
	border-style: solid;
	border-width: 5px;
	content: '';
	position: absolute;
}

.tooltip-center {
	inset-block-end: calc(100% + var(--md-small));
	inset-inline-start: 50%;
	transform: translateX(-50%);
}

.tooltip-center:after {
	border-color: var(--md-shade-strong) transparent transparent transparent;
	inset-block-start: 100%;
	inset-inline-start: 50%;
	transform: translateX(-50%);
}

.tooltip-left {
	inset-block-start: 50%;
	inset-inline-end: calc(100% + var(--md-small));
	transform: translateY(-50%);
}

.tooltip-left:after {
	border-color: transparent transparent transparent var(--md-shade-strong);
	inset-block-start: 50%;
	inset-inline-start: 100%;
	transform: translateY(-50%);
}

.tooltip-parent { position: relative; }

.tooltip-parent:hover .tooltip { display: inline-flex; }

/* TABS */

.tabs {
	--md-tab-bg: transparent;
	--md-tab-border: transparent;
	--md-tab-active-color: var(--md-color-text);
	--md-tab-active-bg: var(--md-content-box-background);
	--md-tab-active-border: var(--md-border);
	--md-tab-active-weight: var(--md-bold);
	--md-tab-color: var(--md-text-muted);
	margin-block-end: calc(var(--md-single) - 1px);
	overflow-x: auto;
	padding-block-end: 1px;
	scrollbar-width: none;
	white-space: nowrap;
}

.tabs::-webkit-scrollbar { display: none; }

.tabs > .tab {
	align-items: center;
	background-color: var(--md-tab-bg);
	border: var(--md-border-width) solid var(--md-tab-border);
	border-radius: var(--md-border-radius) var(--md-border-radius) 0 0;
	border-width: 1px 1px 0;
	color: var(--md-tab-color);
	display: inline-flex;
	gap: var(--md-third);
	padding: var(--md-half);
	text-decoration: none;
}

.tabs > .tab a {
	color: inherit;
	text-decoration: none;
}

.tabs > .tab:hover { color: var(--md-tab-active-color); }

.tabs > .tab.active {
	background-color: var(--md-tab-active-bg);
	border-color: var(--md-tab-active-border);
	border-block-end: 1px solid var(--md-tab-active-bg);
	color: var(--md-tab-active-color);
	font-weight: var(--md-tab-active-weight);
	position: relative;
	top: 1px;
	z-index: 1;
}

.tabs ~ .tab-panel { border-start-start-radius: 0; margin-block-start: -1px; }

.tab { cursor: pointer; }

.tab:focus-visible {
	outline: 2px solid var(--md-links);
	outline-offset: 2px;
}

.tab-panel:not(.active):not(.editor-styles-wrapper *) { display: none; }

/* ICON BLOCK */

.wp-block-icon { line-height: 0; }

.wp-block-icon.aligncenter {
	display: flex;
	justify-content: center;
}

.wp-block-icon svg {
	box-sizing: border-box;
	fill: currentColor;
}

:where(.wp-block-icon) svg {
	height: 1.5em;
	width: 1.5em;
}

/* ACCORDION */

.wp-block-details {
	background: linear-gradient(var(--md-color-divider), var(--md-color-divider)) no-repeat center bottom / calc(100% - 2 * var(--md-half)) 1px;
	padding-inline: var(--md-half);
	transition: background-color var(--md-transition), box-shadow var(--md-transition);
}

.wp-block-details:last-child:not([open]) { background-image: none; }

.wp-block-details[open] {
	background-color: var(--md-color-surface);
	background-image: none;
	border-radius: var(--md-border-radius);
	box-shadow: inset 0 0 0 1px var(--md-color-divider);
}

.has-surface-background-color .wp-block-details[open] { background-color: var(--md-color-white); }

.wp-block-details.is-style-plain, .wp-block-details.is-style-plain[open] {
	background: linear-gradient(var(--md-color-divider), var(--md-color-divider)) no-repeat center bottom / 100% 1px;
	border-radius: 0;
	box-shadow: none;
	padding-inline: 0;
}

.wp-block-details.is-style-plain:last-child { background-image: none; }

.the-content .wp-block-details:not(.is-style-plain) { margin-inline: calc(-1 * var(--md-half)); }

.wp-block-details summary {
	align-items: center;
	cursor: pointer;
	display: flex;
	gap: var(--md-half);
	justify-content: space-between;
	list-style: none;
	padding-block: var(--md-half);
}

.wp-block-details summary::-webkit-details-marker { display: none; }

.wp-block-details summary::after {
	align-items: center;
	background-color: var(--md-tint);
	border-radius: 50%;
	content: '+';
	display: flex;
	flex-shrink: 0;
	font-size: 20px;
	height: 32px;
	justify-content: center;
	line-height: 1;
	transition: background-color var(--md-transition), color var(--md-transition);
	width: 32px;
}

.wp-block-details[open] summary::after {
	background-color: var(--md-accordion-accent, var(--md-color-primary));
	color: var(--md-color-white);
	content: '\2212';
}

.wp-block-details > :last-child:not(summary) { padding-block-end: var(--md-half); }

/* TABLE */

.wp-block-table { overflow-x: auto; }

figure.wp-block-table table { margin-block-end: 0; }

:is(.format, .wp-block-table) table {
	background-color: var(--md-color-card);
	border: var(--md-border-width) solid var(--md-border);
	border-collapse: separate;
	border-radius: var(--md-border-radius);
	border-spacing: 0;
	color: var(--md-on-card);
	font-size: var(--md-font-size-tiny);
	line-height: 1.5;
	overflow: hidden;
	width: 100%;
}

:is(.format, .wp-block-table) table.has-fixed-layout { table-layout: fixed; }

:is(.format, .wp-block-table) :is(th, td) {
	border-block-end: var(--md-border-width) solid var(--md-border);
	padding: var(--md-half);
	text-align: start;
	vertical-align: top;
}

:is(.format, .wp-block-table) :is(tbody, tfoot) tr:last-child :is(th, td) { border-block-end: 0; }

:is(.format, .wp-block-table) thead th {
	background-color: var(--md-color-surface);
	color: var(--md-on-surface);
	font-weight: var(--md-bold);
}

:is(.format, .wp-block-table) tfoot :is(th, td) {
	background-color: var(--md-color-surface);
	border-block-start: var(--md-border-width) solid var(--md-border);
	color: var(--md-on-surface);
	font-weight: 400;
}

.wp-block-table.is-style-stripes tbody tr:nth-child(even) :is(th, td) { background-color: var(--md-color-surface); }

.wp-block-table figcaption {
	color: var(--md-text-muted);
	font-size: var(--md-font-size-small);
	margin-block-start: var(--md-third);
	text-align: center;
}

/* QUERIES */

@media all and (min-width: 700px) {
	.expanded .scroller-list:not(.scroller-overflow) { justify-content: center; }
}
