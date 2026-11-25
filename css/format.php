<style type="text/css">

/*------------------------------*\
	$FORMAT
\*------------------------------*/

/* ATTRIBUTES */

a {
	color: var(--md-links);
	text-decoration: underline;
}

a:hover { text-decoration: none; }

:focus-visible {
	outline: 2px solid;
	outline-offset: 2px;
}

:is(button, input[type="submit"], .button, .wp-element-button):focus-visible { outline-offset: -4px; }

strong, b { font-weight: var(--md-bold); }

img, a img {
	height: auto;
	max-width: 100%;
	vertical-align: top;
}

iframe, video, object { max-width: 100%; }

abbr { cursor: help; }

cite { color: var(--md-text-muted); }

sup { line-height: 1; }

hr, .wp-block-separator {
	border: 0;
	border-block-end: 1px solid color-mix(in srgb, var(--md-color-white) 30%, transparent);
	border-block-start: 1px solid color-mix(in srgb, var(--md-shadow-color) 10%, transparent);
	height: 0;
}

:not(pre) > code {
	border-radius: var(--md-border-radius);
	padding: 2px 5px;
}

pre {
	margin-block-end: var(--md-single);
	overflow: auto;
	padding: var(--md-single);
}

code, pre {
	color: var(--md-text);
	font-family: Consolas, Monaco, Menlo, Courier, Verdana, sans-serif;
}

:not(pre) > code, pre {
	background-color: var(--md-tint);
	font-size: 0.9em;
}

/* FORMAT */

.format { word-wrap: break-word; }

:where(.format) :where(ul, ol, p, hr, table, blockquote, pre, .wp-caption, .wp-block-gallery, .wp-block-image, .wp-block-query, .wp-block-table) { margin-block-end: var(--md-single); }

<?php include md_css( 'headings', true ); ?>

/* LISTS */

:where(.format ul:is(.wp-block-list, :not([class*="wp-block-"]))) { list-style: square; }

.list-check { margin-inline-start: var(--md-single); }

.the-content :is(ul, ol):where(.wp-block-list, :not([class*="wp-block-"])):where(:not(.list, .list-check)) { padding-inline-start: var(--md-single); }

:where(.format :is(ul, ol):is(.wp-block-list, :not([class*="wp-block-"]))) > li, .list-check li:not(:last-child) {
	margin-block-end: var(--md-third);
	position: relative;
}

.format ul ul {
	margin-block-end: var(--md-half);
	padding-inline-start: var(--md-half);
}

.format .list { margin-inline-start: 0; }

ol.list, ul.list, .list-check, .format .list-check { list-style: none; }

.list-links li a,
.list li:not(:last-child),
.list > :is(ul, ol):not(:last-child) {
	border-block-end: var(--md-border-width) solid var(--md-border);
	padding-block-end: var(--md-half);
}

.list-links li { margin-block-end: 0; }

.list-links li a { display: block; }

.list-links li:last-child a { border-block-end: 0; }

.list-check li:before {
	background-color: var(--md-tint);
	border-radius: 50%;
	color: var(--md-action-primary);
	margin-inline: calc(-1 * (var(--md-single) + var(--md-small) + 2px)) var(--md-third);
	padding: var(--md-small);
}

.text-center [class^="list"] { text-align: left; }

:is(.text-center, .has-text-align-center) :is(ul, ol):not([class^="list"], li > *),
:is(ul, ol):is(.text-center, .has-text-align-center) {
	margin-inline: auto;
	text-align: start;
	width: fit-content;
}

:is(.text-right, .has-text-align-right) :is(ul, ol):not([class^="list"], li > *),
:is(ul, ol):is(.text-right, .has-text-align-right) {
	margin-inline: auto 0;
	text-align: start;
	width: fit-content;
}

/* BLOCK/PULL QUOTES */

blockquote {
	--md-text: var(--md-content-box-text);
	--md-text-muted: var(--md-content-box-text-muted);
	--md-links: var(--md-content-box-links);
	--md-links-muted: var(--md-content-box-text-muted);
	--md-headlines: var(--md-content-box-text);
	--md-headline-links: var(--md-content-box-text);
	--md-border: var(--md-content-box-border);
	background-color: var(--md-content-box-background);
	border: var(--md-border-width) solid var(--md-border);
	border-inline-start-width: 7px;
	border-radius: var(--md-border-radius);
	box-shadow: var(--md-box-shadow-small);
	color: var(--md-text-muted);
	display: block;
	font-style: italic;
	margin-inline: 0;
	padding: var(--md-single);
	position: relative;
}

blockquote:before, blockquote:after {
	color: var(--md-border);
	font-family: Georgia, serif;
	font-size: var(--md-huge);
	font-weight: var(--md-bold);
	position: absolute;
}

blockquote:before {
	content: open-quote;
	inset-inline-start: var(--md-small);
}

blockquote:after {
	content: close-quote;
	inset-inline-end: var(--md-half);
}

.wp-block-pullquote { text-align: center; }

blockquote.is-style-plain, .is-style-plain blockquote {
	background-color: transparent;
	border: 0;
	box-shadow: none;
	font-style: normal;
	padding: 0;
}

blockquote.is-style-plain:before, blockquote.is-style-plain:after,
.is-style-plain blockquote:before, .is-style-plain blockquote:after { content: ''; }

.format blockquote p { margin-block-end: var(--md-half); }

.format blockquote p + cite {
	display: block;
	margin-block-start: calc(-1 * var(--md-half));
}

@media (min-width: 700px) {
	:is(blockquote, .wp-block-pullquote):is(.alignleft, .alignright) { width: calc(var(--md-single) * 6); }
}

/* SLIM */

.slim {
	font-size: var(--md-font-size-small);
	line-height: var(--md-line-height-small);
}

.slim :is(ul, ol, p, hr, table, blockquote, pre) { margin-block-end: var(--md-half); }

.slim :is(.wp-caption, .wp-block-image, .wp-block-table),
.slim .the-content > .featured-media,
.slim .the-content > :where(.wrap) > .featured-media { margin-block-end: var(--md-half); }

.slim :last-child { margin-block-end: 0; }

.slim .entry-title, .slim .title-wrap { row-gap: var(--md-small); }

.slim .entry-title .wrap { column-gap: var(--md-half); }

<?php if ( ! has_filter( 'md_filter_disable_format_fix' ) ) : ?>
.format *:last-child { margin-block-end: 0; }
<?php endif; ?>
