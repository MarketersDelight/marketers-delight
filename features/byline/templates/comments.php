<?php

$post_id = $fields['post_id'] ?? get_the_ID();

if ( ! md_has_comments( $post_id ) )
	return;

$comments = get_comments_number( $post_id );
$no_comments = (int) $comments === 0;

if ( $no_comments && ! empty( $fields['settings']['hide'] ) )
	return;

$comments_url = esc_url( get_comments_link( $post_id ) );
$count = number_format_i18n( $comments );
$label = _nx( 'comment', 'comments', $comments, 'Number of comments', 'md' );

if ( $no_comments && ! empty( $fields['title'] ) )
	$text = $fields['title'];
elseif ( ! empty( $fields['name'] ) )
	$text = $fields['name'];
elseif ( ! empty( $fields['settings']['label'] ) )
	$text = '{count} {label}';
else
	$text = '{count}';

$text = strtr( $text, array(
	'{count}' => $count,
	'{label}' => $label,
	'{comments}' => "$count $label"
) );

?>

<span class="<?php echo md_byline_classes( $fields, 'byline-comments' ); ?>">
	<a href="<?php echo $comments_url; ?>" class="clickout"><?php echo md_icon( 'chat' ); ?><span class="md-byline-label"><?php echo esc_html( $text ); ?></span></a>
</span>
