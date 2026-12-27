<style type="text/css">

/*------------------------------*\
	$CLASSIC_EDITOR
\*------------------------------*/

<?php
if ( locate_template( 'css/fonts.php' ) )
	include locate_template( 'css/fonts.php' );

include locate_template( 'css/--vars.php' );
include md_css( 'format', true );
include md_css( 'buttons', true );
include md_css( 'helpers', true );
?>

/* CLASSIC EDITOR */

.mce-content-body {
	background-color: var(--md-content-main-background);
	color: var(--md-text);
	font-family: <?php echo $font_family; ?>;
	font-size: var(--md-font-size);
	line-height: var(--md-line-height);
	<?php echo $text_styles['body']; ?>
	margin-inline: auto;
	max-width: <?php echo $post_width; ?>px;
}

.mce-content-body.is-box-style {
	--md-text: var(--md-content-box-text);
	--md-text-muted: var(--md-content-box-text-muted);
	--md-links: var(--md-content-box-links);
	--md-links-muted: var(--md-content-box-text-muted);
	--md-headlines: var(--md-content-box-text);
	--md-headline-links: var(--md-content-box-text);
	--md-border: var(--md-content-box-border);
	background-color: var(--md-content-box-background);
	color: var(--md-text);
}

@media (min-width: 783px) {
	.mce-content-body {
		--md-font-size: <?php echo $font_size['desktop']; ?>px;
		--md-line-height: <?php echo $line_height['desktop']; ?>px;
		--md-huge: <?php echo $values['typography']['huge']['font_size']['desktop']; ?>px;
		--md-huge-line-height: <?php echo $values['typography']['huge']['line_height']['desktop']; ?>px;
		--md-h1: <?php echo $h1['font_size']['desktop']; ?>px;
		--md-h1-line-height: <?php echo $h1['line_height']['desktop']; ?>px;
		--md-h2: <?php echo $h2['font_size']['desktop']; ?>px;
		--md-h2-line-height: <?php echo $h2['line_height']['desktop']; ?>px;
		--md-h3: <?php echo $h3['font_size']['desktop']; ?>px;
		--md-h3-line-height: <?php echo $h3['line_height']['desktop']; ?>px;
		--md-h4: <?php echo $h4['font_size']['desktop']; ?>px;
		--md-h4-line-height: <?php echo $h4['line_height']['desktop']; ?>px;
		--md-h5: <?php echo $h5['font_size']['desktop']; ?>px;
		--md-h5-line-height: <?php echo $h5['line_height']['desktop']; ?>px;
		--md-h6: <?php echo $h6['font_size']['desktop']; ?>px;
		--md-h6-line-height: <?php echo $h6['line_height']['desktop']; ?>px;
	}
}

.mce-content-body :is(h2, h3, h4, h5, h6):not(:first-child) { margin-block-start: <?php echo $mid; ?>px; }
