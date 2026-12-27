<?php $rows = isset( $args['rows'] ) ? $args['rows'] : 7; ?>
<?php $can_edit_code = md_can_edit_code(); ?>

<div class="md-code-editor">
	<textarea name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $id ); ?>" class="large-text" rows="<?php echo esc_attr( $rows ); ?>"<?php echo $can_edit_code ? '' : ' readonly'; ?>><?php echo esc_textarea( $option ); ?></textarea>
</div>

<?php if ( $can_edit_code ) wp_enqueue_script( 'md-code-editor' ); ?>
