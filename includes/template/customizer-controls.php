<?php
/** Template gallery and sidebar support navigation. */
$template_choices = $this->get_template_choices();
?>
<div class="email-customizer-sidebar-actions" hidden>
	<a class="button" href="https://support.noptin.com/help/3264571567" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Report bugs', 'email-customizer' ); ?></a>
</div>
<div class="email-customizer-change-theme-popup" role="dialog" aria-modal="true" aria-labelledby="email-customizer-gallery-title" aria-describedby="email-customizer-gallery-help">
	<div class="email-customizer-template-gallery">
		<header class="email-customizer-gallery-header">
			<h2 id="email-customizer-gallery-title"><?php esc_html_e( 'Choose a template', 'email-customizer' ); ?></h2>
			<button type="button" class="button email-customizer-popup-close" aria-label="Close template chooser">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</header>
		<p id="email-customizer-gallery-help"><?php esc_html_e( 'Your changes will be saved before switching. Return to a template to restore its saved design.', 'email-customizer' ); ?></p>
		<fieldset class="email-customizer-template-grid">
			<legend class="screen-reader-text"><?php esc_html_e( 'Email template', 'email-customizer' ); ?></legend>
			<?php foreach ( $template_choices as $slug => $choice ) : ?>
				<div class="email-customizer-template-card">
					<input id="email-customizer-template-<?php echo esc_attr( $slug ); ?>" type="radio" name="email-customizer-template" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $choice['active'] ); ?>>
					<div class="email-customizer-template-card-body">
						<label class="email-customizer-template-selection" for="email-customizer-template-<?php echo esc_attr( $slug ); ?>">
							<span class="email-customizer-template-preview" aria-hidden="true">
								<iframe title="<?php echo esc_attr( $choice['label'] ); ?>" srcdoc="<?php echo esc_attr( $choice['preview'] ); ?>" sandbox="" tabindex="-1" loading="lazy"></iframe>
							</span>
							<span class="email-customizer-template-caption">
								<strong><?php echo esc_html( $choice['label'] ); ?></strong>
								<?php if ( $choice['active'] ) : ?>
									<span><?php esc_html_e( 'Current template', 'email-customizer' ); ?></span>
								<?php elseif ( $choice['saved'] ) : ?>
									<span><?php esc_html_e( 'Saved design', 'email-customizer' ); ?></span>
								<?php endif; ?>
							</span>
						</label>
						<a class="button email-customizer-template-preview-link" href="<?php echo esc_url( $choice['preview_url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( 'Preview ' . $choice['label'] . ' (opens in a new tab)' ); ?>"><?php esc_html_e( 'Preview', 'email-customizer' ); ?></a>
					</div>
				</div>
			<?php endforeach; ?>
		</fieldset>
		<footer class="email-customizer-gallery-footer">
			<p class="email-customizer-switch-error" role="alert" hidden></p>
			<button type="button" class="button button-primary email-customizer-change-theme-popup-submit"><?php esc_html_e( 'Use template', 'email-customizer' ); ?></button>
		</footer>
	</div>
</div>
