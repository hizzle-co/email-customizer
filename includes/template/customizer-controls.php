<?php
$template_state = get_option( 'email_customizer_template_state', array() );
$template_state = is_array( $template_state ) ? $template_state : array();
$active_template = isset( $template_state['active'] ) ? $template_state['active'] : 'previous';
$has_previous_design = isset( $template_state['settings']['previous'] ) || ( 'previous' === $active_template && $this->get_options() );
?>
<div class="email-customizer-change-theme-popup">

	<div>

		<label style="display: block;">

			<div>
				<strong><?php esc_html_e( 'Select Template', 'email-customizer' ); ?></strong>
			</div> 

			<select class="regular-text">
				<option value="default" <?php selected( $active_template, 'default' ); ?>><?php esc_html_e( 'Default', 'email-customizer' ); ?></option>
				<option value="flat" <?php selected( $active_template, 'flat' ); ?>><?php esc_html_e( 'Flat', 'email-customizer' ); ?></option>
				<option value="dark" <?php selected( $active_template, 'dark' ); ?>><?php esc_html_e( 'Dark', 'email-customizer' ); ?></option>
				<option value="simple" <?php selected( $active_template, 'simple' ); ?>><?php esc_html_e( 'Simple', 'email-customizer' ); ?></option>
				<option value="hero_image" <?php selected( $active_template, 'hero_image' ); ?>><?php esc_html_e( 'Hero Image', 'email-customizer' ); ?></option>
				<?php if ( $has_previous_design ) : ?>
					<option value="previous" <?php selected( $active_template, 'previous' ); ?>><?php esc_html_e( 'Previous design', 'email-customizer' ); ?></option>
				<?php endif; ?>
			</select>

		</label>

		<p><?php esc_html_e( 'Your changes will be saved before switching. Return to a template to restore its saved design.', 'email-customizer' ); ?></p>
		<p class="email-customizer-switch-error" role="alert" hidden></p>
		<input type="submit" class="button button-primary email-customizer-change-theme-popup-submit" value="<?php esc_attr_e( 'Use Template', 'email-customizer' ); ?>" style="margin-top: 10px;">
	</div>

	<span class="email-customizer-popup-close">
		<span class="dashicons dashicons-no" title="<?php esc_attr_e( 'Close', 'email-customizer' ); ?>" style="font-size: 2.5em;cursor: pointer"></span>
	</span>
</div>
