<style type="text/css">

/*------------------------------*\
	$LOOP
\*------------------------------*/

.clear:after,
.entry.image-inline .the-content:after,
.entry.image-inline .the-content .wrap:after {
	clear: both;
	content: '';
	display: table;
}

.loop:not(.content):not(:last-child) { margin-block-end: var(--md-single); }

.expanded, .loop { --md-loop-content-width: var(--md-width-post); }

.expanded .entry .item:not(.post-title) > .wrap,
.expanded .content-wrap.builder > .item:not(.post-title) > .wrap {
	margin-inline: auto;
	max-width: var(--md-loop-content-width);
	width: 100%;
}

.loop.columns {
	--md-columns: var(--md-loop-columns);
	--md-columns-base: var(--md-loop-columns-mobile, 1);
}

.loop.has-mobile-columns { --md-columns-mobile: var(--md-loop-columns-mobile, 2); }

.loop.columns > .entry, .archive-sections-group > .box {
	display: flex;
	flex-direction: column;
}

:is(.loop.columns > .entry, .archive-sections-group > .box) > .post-footer { margin-block-start: auto; }

/* SLIM */

.loop.columns.slim { gap: var(--md-half); }

.slim.box-entry > .entry > .entry-title:not(.cover):not(:empty),
.slim.box-entry > .entry > :not(.loop) > .entry-title:not(.cover):not(:empty) { padding-block-end: var(--md-half); }

/* BOX STYLE */

.box-style, .box {
	--md-text: var(--md-content-box-text);
	--md-text-muted: var(--md-content-box-text-muted);
	--md-links: var(--md-content-box-links);
	--md-links-muted: var(--md-content-box-text-muted);
	--md-headlines: var(--md-content-box-text);
	--md-headline-links: var(--md-content-box-text);
	--md-border: var(--md-content-box-border);
	--md-tag-background: var(--md-color-surface);
	--md-tag-text: var(--md-text);
	--md-tag-text-muted: var(--md-text-muted);
}

:is(.box-entry, .loop-article.box-group) { --md-loop-item-padding: var(--md-single) var(--md-half); }

.loop-article.box-group { --md-loop-item-padding: var(--md-half) 0; }

.box {
	background-color: var(--md-content-box-background);
	color: var(--md-text);
}

.box,
.content .page-title.cover,
.content .section-title.cover,
.entry .cover,
.content-wrap.builder > .cover,
.featured-media { border-radius: var(--md-border-radius); }

.featured-media :is(a, img) { border-radius: inherit; }

.box-entry > .entry > .cover,
.box-entry > .entry > :not(.loop) > .cover,
.box-entry > .entry.image-above > .featured-media,
.box-entry > .entry.image-above > :not(.loop) > .featured-media,
.header-cover .box-entry > .entry.image-full > .featured-media,
.header-cover .box-entry > .entry.image-full > :not(.loop) > .featured-media { border-radius: var(--md-border-radius) var(--md-border-radius) 0 0; }

.box-entry > .entry.image-above > :is(.cover, .featured-media + .item),
.box-entry > .entry.image-above > :not(.loop) > :is(.cover, .featured-media + .item) { border-radius: 0 0 var(--md-border-radius) var(--md-border-radius); }

.box-entry .byline.entry-top ~ :is(.cover, .featured-media) {
	border-start-start-radius: 0;
	border-start-end-radius: 0;
}

.box-entry > .entry.image-below > .featured-media,
.box-entry > .entry.image-below > .featured-media + .the-content,
.box-entry > .entry.image-below > :not(.loop) > .featured-media,
.box-entry > .entry.image-below > :not(.loop) > .featured-media + .the-content { border-radius: 0; }

.box, .cover:not(:where(.header-cover .main > .cover)) { box-shadow: var(--md-box-shadow); }

.box-entry > .entry,
.box-group,
.box-entry > .entry.image-full > .featured-media,
.box-entry > .entry.image-full > :not(.loop) > .featured-media,
.box-entry > .entry > .comments .comment-details {
	background-color: var(--md-content-box-background);
	color: var(--md-text);
}

.box-group, .box-entry > .entry {
	border-radius: var(--md-border-radius);
	box-shadow: var(--md-box-shadow);
}

.box-group { padding: var(--md-single-x); }

.box-entry > .entry > :is(.post-footer, .item-sep),
.box-entry > .entry > :not(.loop) > :is(.post-footer, .item-sep),
.box-entry > .entry > :not(.loop) > .wrap > :is(.post-footer, .item-sep),
.box-style.category-view > .entry > :is(.post-footer, .item-sep),
.archive-sections-group > .box > .post-footer { border-block-start: var(--md-border-width) solid var(--md-border); }

.box, .box-entry > .entry { width: auto; }

.single .content.loop > .entry:not(:last-child),
.row > .box-group:not(:last-child),
.box-entry.row.full > .item:not(:last-child, :empty),
.box-entry.row.full > .entry:not(:last-child) { margin-block-end: var(--md-single); }

.box-entry.loop-article.full > .entry { margin-inline: calc(-1 * clamp(0px, calc((var(--md-width-site) + 2 * var(--md-half) - 100vw) / 2), var(--md-half))); }

.box-entry > .entry > :where(.item:not(:empty)),
.box-entry > .entry > :not(.loop) > :where(.item),
.loop-article.box-group > .entry > :where(.item),
.loop-article.box-group > .entry > :not(.loop) > :where(.item) { padding: var(--md-loop-item-padding); }

.loop-article.box-group > .entry:first-child > :where(.item) { padding-block-start: 0; }
.loop-article.box-group > .entry:last-child > :where(.item) { padding-block-end: 0; }

.box-entry > .entry > .byline.post-footer,
.box-entry > .entry > :not(.loop) > .byline.post-footer { padding: var(--md-half); }

.box-entry > .entry > .byline.entry-top,
.box-entry > .entry > :not(.loop) > .byline.entry-top {
	border-block-end: var(--md-border-width) solid var(--md-border);
	padding: var(--md-third) var(--md-half);
}

.box-entry .entry-title:not(.cover, :empty) + .the-content { padding-block-start: 0; }

/* PLAIN STYLE */

.expanded .plain-style.loop-article.row > .entry:not(:last-child) { margin-block-end: var(--md-double); }

.compact .plain-style.loop-article.row > .entry,
.plain-style.row > .entry > .post-title:not(:last-child),
.error404 .content > .entry > .post-title:not(:last-child),
.plain-style.row > .entry > :not(.loop) > .post-title:not(:last-child),
.plain-style.row > .entry > .timeline-wrap > .featured-media:not(:last-child),
.plain-style.loop-article.row > .entry > .item:not(:last-child, :empty) { margin-block-end: var(--md-single); }

.plain-style.columns > .entry > *:not(:last-child),
.plain-style.columns > .entry > .timeline-wrap > *:not(:last-child) { margin-block-end: var(--md-half); }

.plain-style.loop-article.image-above.has-cover > .featured-media,
.plain-style.loop-article.image-below.has-cover > .post-title { margin-block-end: 0; }

/* DIVIDERS */

:where(.plain-style.row:not(.loop-list) > .entry:not(:first-child)) {
	border-block-start: <?php echo $effects['divider_width']; ?> <?php echo $effects['divider_style']; ?> var(--md-border);
	padding-block-start: <?php echo $effects['divider_space']; ?>;
}

:where(.plain-style.row:not(.loop-list) > :is(.entry.has-cover, .entry.image-above)) {
	border-block-start: 0;
	padding-block-start: 0;
}

/* LOOP LIST */

.loop-list > .entry {
	--md-media-width: var(--md-double);
	border-block-end: var(--md-border-width) solid var(--md-border);
	display: flex;
	flex-direction: column;
	gap: var(--md-third);
	padding-block: var(--md-half);
}

.expanded .loop-list.nested { --md-loop-content-width: 100%; }

.loop-list > .entry:first-child { padding-block-start: 0; }

.loop-list > .entry:last-child {
	border-block-end: 0;
	padding-block-end: 0;
}

.loop-list.columns > .entry { padding-block-start: 0; }

@media all and (min-width: 800px) {
	.loop.loop-list.columns { gap: var(--md-single) var(--md-mid); }

	.loop-list.columns > .entry {
		border-block-end: 0;
		padding-block-end: 0;
	}
}

.loop-list > .entry > .post-title .title {
	font-family: inherit;
	font-size: inherit;
	font-weight: normal;
	letter-spacing: inherit;
	line-height: inherit;
}

.loop-list > .entry > .post-title .title > a {
	color: var(--md-links);
	text-decoration: underline;
}

.loop-list > .entry > :is(.post-title, .the-content) {
	margin-inline: auto;
	max-width: var(--md-loop-content-width);
	width: 100%;
}

.loop-list > .entry > .post-title .title > a:hover { text-decoration: none; }

.loop-list > .entry:has(> .the-content) > .post-title .title { font-weight: var(--md-bold); }

.loop-list > .entry:has(> .the-content) > .post-title .title > a { color: var(--md-headline-links); }

.loop-list > .entry > .the-content { color: var(--md-text-muted); }

.loop-list > .entry .byline {
	font-size: var(--md-font-size-tiny);
	line-height: var(--md-line-height-tiny);
}

/* LOOP DATES */

.loop-date-title {
	font-size: var(--md-h3);
	line-height: var(--md-h3-line-height);
	margin-block-end: var(--md-single);
}

.loop-date-title:has(+ .plain-style) {
	border-block-end: var(--md-border-width) solid var(--md-border);
	padding-block-end: var(--md-third);
}

.loop-dates:not(:last-child) { margin-block-end: var(--md-mid); }

/* CATEGORY VIEWS */

.category-title .entry-title { row-gap: var(--md-small); }

.categories.row > :not(:last-child) { margin-block-end: var(--md-single); }

.category-title .title {
	font-size: var(--md-h3);
	line-height: var(--md-h3-line-height);
}

.category-title-wrap { flex-wrap: wrap; }

.category-title-wrap > .category-more {
	align-self: baseline;
	flex-basis: 100%;
	flex-shrink: 0;
	margin-inline-start: auto;
}

.category-title-wrap > .category-more a { color: var(--md-links); }

.category-more { position: relative; }

.loop.scroll { display: grid; }

@media (min-width: 800px) {
	.loop.columns.scroll { --md-scroll-column: calc((100% - var(--md-loop-columns) * var(--md-scroll-gap, var(--md-half))) / (var(--md-loop-columns) + var(--md-scroll-peek, 0.25))); }
}

.loop:is(.scroll, .scroll-mobile) { align-items: stretch; }

.loop.scroll > .entry .title {
	-webkit-box-orient: vertical;
	-webkit-line-clamp: 3;
	display: -webkit-box;
	overflow: hidden;
}

.scroll > .category-more {
	align-items: center;
	align-self: stretch;
	background-color: var(--md-tint);
	border-radius: var(--md-border-radius);
	display: flex;
	justify-content: center;
	margin: 0;
	padding: var(--md-single);
	text-align: center;
}

.entry[class*="ratio-"] .featured-media img {
	height: auto;
	object-fit: cover;
	width: 100%;
}

.entry.ratio-4-3 .featured-media img { aspect-ratio: 4 / 3; }
.entry.ratio-16-9 .featured-media img { aspect-ratio: 16 / 9; }
.entry.ratio-3-2 .featured-media img { aspect-ratio: 3 / 2; }
.entry.ratio-1-1 .featured-media img { aspect-ratio: 1; }

:is(.category-view, .category-posts) > .entry > .description {
	color: var(--md-text-muted);
	font-size: var(--md-font-size-small);
	line-height: var(--md-line-height-small);
}

:is(.category-view, .category-posts) > .entry > :is(.category-title, .description):not(:last-child, :has(+ .post-footer, + .description)) { margin-block-end: var(--md-single); }

:is(.category-view, .category-posts) > .entry > .category-title:has(+ .description) { margin-block-end: var(--md-third); }

:is(.category-view, .category-posts) > .entry > :is(.category-title, .description):has(+ .post-footer) { margin-block-end: var(--md-half); }

:is(.category-view, .category-posts) > .box-group {
	display: flex;
	flex-direction: column;
}

.category-view > .box-group:not(:has(.description)) { justify-content: center; }

:is(.category-view, .category-posts).box-style > .entry > .post-footer {
	margin-top: auto;
	padding-block-start: var(--md-half);
}

/* QUERIES */

@media (min-width: <?php echo $post_width; ?>px) {
	.box-entry.full { --md-loop-item-padding: var(--md-mid); }
	.category-title-wrap > .category-more { flex-basis: auto; }
	:is(.loop, .categories).slim .title {
		font-size: var(--md-h5);
		line-height: var(--md-h5-line-height);
	}
}
