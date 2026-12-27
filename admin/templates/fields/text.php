<?php

$type = ! empty( $args['hidden'] ) ? 'hidden' : ( $args['type'] === 'date' ? 'date' : 'text' );
$has_option = array_key_exists( 'option', $args );
$option = $has_option ? $args['option'] : $option;
$value = ! $has_option && isset( $args['default'] ) && $option == '' ? $args['default'] : $option;
$value = str_replace( '&amp;', '&', (string) $value );
$readonly = isset( $args['readonly'] ) || ( ! empty( $args['readonly_after_save'] ) && ! empty( $option ) );
$classes = array( 'regular-text' );

if ( ! empty( $args['classes'] ) )
    $classes[] = $args['classes'];

$attrs = array(
	'type' => $type,
	'name' => $name,
	'id' => $id,
	'value' => esc_textarea( $value ),
	'class' => implode( ' ', $classes )
);

if ( isset( $args['placeholder'] ) )
    $attrs['placeholder'] = $args['placeholder'];

if ( ! empty( $args['style'] ) )
    $attrs['style'] = $args['style'];


foreach ( $args['attributes'] ?? array() as $key => $val )
	$attrs[$key] = $val;

if ( $readonly ) {
    $attrs['readonly'] = true;
    $attrs['title'] = __( 'Field cannot be edited.', 'md' );
}

$attr = '';

foreach ( $attrs as $key => $val )
	$attr .= $val === true ? " $key" : ' ' . $key . '="' . esc_attr( $val ) . '"';

$icon = $readonly ? '<label for="' . esc_attr( $id ) . '" class="dashicons dashicons-lock"></label>' : '';
$unit = ! empty( $args['unit'] ) ? ' <label for="' . esc_attr( $id ) . '" class="md-prefix description">' . $args['unit'] . '</label> ' : '';

echo "$icon $unit <input $attr />";
