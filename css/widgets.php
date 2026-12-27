<style type="text/css">

/*------------------------------*\
	$WIDGETS
\*------------------------------*/

.format .widget:not(:last-child) { margin-block-end: var(--md-single); }

.wp-block-latest-comments__comment { line-height: inherit; }

/* BLOCKS */

.callout {
	border-style: solid;
	border-width: 4px;
	border-radius: var(--md-border-radius);
	position: relative;
}

.callout.has-icon { padding-block-start: 0; }

.callout.has-icon:not(:first-child) { margin-block-start: var(--md-double); }

.callout-icon {
	margin-block-start: calc(calc(-1 * var(--md-triple)) / 2);
	margin-inline: auto;
}

/* MENU */

.widget_nav_menu:not(.footer *) .menu-item:not(:last-child) { border-block-end: var(--md-border-width) solid var(--md-border); }

/* SEARCH */

.wp-block-search__input {
	align-self: normal;
	margin-inline-end: 2%;
}

.format .wp-block-search .wp-block-search__input { margin-block-end: 0; }

.wp-block-search__button { align-self: flex-start; }

/* RSS */

.widget_rss .rss-widget-feed { display: none; }

.widget_rss .widget-title a {
	color: inherit;
	text-decoration: none;
}

.widget_rss li {
	align-items: baseline;
	display: flex;
	flex-wrap: wrap;
	gap: 0 var(--md-small);
	justify-content: space-between;
	padding-block: var(--md-small);
}

.widget_rss li + li { border-block-start: var(--md-border-width) solid var(--md-border); }

.widget_rss li > .rsswidget {
	color: var(--md-headline-links);
	text-decoration-color: color-mix(in srgb, currentColor 25%, transparent);
	text-underline-offset: 0.18em;
}

.widget_rss li > .rsswidget:hover { text-decoration-color: currentColor; }

.rss-date, .widget_rss cite {
	color: var(--md-text-muted);
	font-size: var(--md-font-size-tiny);
	white-space: nowrap;
}

.widget_rss cite:before { content: "\2014\00a0"; }

/* CALENDAR */

#wp-calendar {
	border-collapse: collapse;
	font-size: var(--md-font-size-small);
	line-height: 1;
	margin-block-end: var(--md-small);
	margin-block-start: 0;
	text-align: center;
	width: 100%;
}

.style-default #wp-calendar {
	--md-text: var(--md-content-box-text);
	--md-text-muted: var(--md-content-box-text-muted);
	--md-links: var(--md-content-box-links);
	--md-links-muted: var(--md-content-box-text-muted);
	--md-headlines: var(--md-content-box-text);
	--md-headline-links: var(--md-content-box-text);
	--md-border: var(--md-content-box-border);
	background-color: var(--md-content-box-background);
	border-radius: var(--md-border-radius);
	box-shadow: var(--md-box-shadow-medium);
	color: var(--md-text);
}

#wp-calendar td { padding: var(--md-third); }

#wp-calendar thead th { padding-block: var(--md-third); }

#wp-calendar thead th { background-color: var(--md-color-surface); }

#wp-calendar tbody a { font-weight: var(--md-bold); }

#wp-calendar thead tr, #wp-calendar tbody td { border-block-end: var(--md-border-width) solid var(--md-border); }

#wp-calendar caption {
	background-color: var(--md-action-primary);
	border-radius: var(--md-border-radius) var(--md-border-radius) 0 0;
	color: var(--md-action-primary-text);
	padding: var(--md-half);
}
