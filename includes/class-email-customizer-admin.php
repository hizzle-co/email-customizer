<?php
/**
 * Main admin class.
 *
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contains the main admin class.
 *
 */
class Email_Customizer_Admin extends Email_Customizer_Presstomizer {
	/**
	 * Class constructor.
	 *
	 * @param string $id An alphanumeric unique id for your specific instance.
	 */
	public function __construct( $id ) {

		parent::__construct( $id );
		$this->load_admin_hooks();
	}

	/**
	 * Loads admin hooks.
	 *
	 */
	public function load_admin_hooks() {

		add_filter( 'plugin_action_links_email-customizer/email-customizer.php', array( $this, 'link_to_settings' ) );
		add_action( 'admin_menu', array( $this, 'display_customizer_link' ) );
		add_action( 'admin_init', array( $this, 'maybe_switch_template' ) );
		add_action( 'admin_post_email_customizer_preview', array( $this, 'preview_template' ) );

		if ( isset( $_GET[ $this->id ] ) || $this->is_autosaving() ) {
			add_action( 'customize_register', array( $this, 'add_general_panel' ) );
			add_action( 'customize_register', array( $this, 'add_header_panel' ) );
			add_action( 'customize_register', array( $this, 'add_body_panel' ) );
			add_action( 'customize_register', array( $this, 'add_footer_panel' ) );
			add_action( 'customize_register', array( $this, 'add_css_panel' ) );
			add_action( 'customize_register', array( $this, 'register_partials' ) );
			add_action( 'customize_controls_print_footer_scripts', array( $this, 'render_templates' ) );
		}
	}

	/**
	 * Links to the settings page.
	 *
	 * @param array $actions
	 */
	public function link_to_settings( $actions ) {

		$actions[] = sprintf(
			'<a href="%s" style="color: #33691e;">%s</a>',
			esc_url( $this->get_customizer_url() ),
			__( 'Edit template', 'email-customizer' )
		);

		return $actions;
	}

	/**
	 * Add an admin link to the customizer.
	 */
	public function display_customizer_link() {

		add_submenu_page(
			'themes.php',
			__( 'Email Customizer', 'email-customizer' ),
			__( 'Email Customizer', 'email-customizer' ),
			$this->get_capability(),
			$this->get_customizer_url(),
			null
		);
	}

	/**
	 * Handles $_GET requests to switch templates.
	 */
	public function maybe_switch_template() {
		// A read-only preview must not initialize or replace saved designs.
		if ( isset( $_GET['action'] ) && 'email_customizer_preview' === $_GET['action'] ) {
			return;
		}

		if ( current_user_can( $this->get_capability() ) && isset( $_GET['email-customizer-switch-template'] ) ) {
			check_admin_referer( 'email-customizer-switch-template' );
			$this->switch_template( sanitize_key( wp_unslash( $_GET['email-customizer-switch-template'] ) ) );
		}

		// Redirect to welcome page.
		if ( ! get_option( 'email-customizer-redirected', false ) && ! wp_doing_ajax() ) {

			// Ensure were not activating from network, or bulk.
			if ( ! is_network_admin() && ! isset( $_GET['activate-multi'] ) ) {

				// Prevent further redirects.
				update_option( 'email-customizer-redirected', '1' );

				// Redirect to the welcome page.
				if ( ! get_option( 'email_customizer', array() ) ) {
					$this->switch_template( 'default' );
				}
			}
		}
	}

	/**
	 * Saves the current design and restores the selected template's saved settings.
	 *
	 * @param string $template_name Template slug, or previous for an untracked design.
	 * @return bool Whether the template was applied.
	 */
	public function apply_template( $template_name ) {
		$templates = array_keys( Email_Customizer_Template::get_template_labels() );
		$state     = get_option( 'email_customizer_template_state', array() );
		$state     = is_array( $state ) ? $state : array();
		$saved     = isset( $state['settings'] ) && is_array( $state['settings'] ) ? $state['settings'] : array();
		$current   = get_option( 'email_customizer', array() );
		$current   = is_array( $current ) ? $current : array();
		$active    = isset( $state['active'] ) && in_array( $state['active'], $templates, true ) ? $state['active'] : 'previous';

		if ( ! in_array( $template_name, $templates, true ) && 'previous' !== $template_name ) {
			return false;
		}

		// Older versions did not record template identity. Keep that design separately.
		if ( ! empty( $current ) ) {
			$saved[ $active ] = $current;
		}

		if ( isset( $saved[ $template_name ] ) && is_array( $saved[ $template_name ] ) ) {
			$settings = $saved[ $template_name ];
		} elseif ( 'previous' === $template_name ) {
			return false;
		} else {
			$template = new Email_Customizer_Template( array() );
			$method   = $template_name . '_template';
			$settings = $template->$method();
		}

		update_option( 'email_customizer', $settings );
		update_option(
			'email_customizer_template_state',
			array(
				'active'   => $template_name,
				'settings' => $saved,
			),
			false
		);

		return true;
	}

	/**
	 * Switches templates and redirects to the customizer.
	 *
	 * @param string $template_name Template slug.
	 */
	public function switch_template( $template_name ) {
		if ( $this->apply_template( $template_name ) ) {
			wp_safe_redirect( $this->get_customizer_url() );
			exit;
		}
	}

	/**
	 * Loads the email template class.
	 */
	public function load_email_template() {
		$template = new Email_Customizer_Template( get_option( 'email_customizer', array() ), true );
		$template->render();
	}

	/**
	 * Displays our page on the frontend.
	 *
	 */
	public function display_frontend() {
		$this->load_email_template();
	}

	/**
	 * Register custom customizer scripts.
	 *
	 * @since 1.0.0
	 */
	public function customizer_preview_scripts() {
		$version = filemtime( plugin_dir_path( __FILE__ ) . 'assets/customizer-preview.js' );
		wp_enqueue_script( 'email_customizer_customize', plugin_dir_url( __FILE__ ) . 'assets/customizer-preview.js', array( 'jquery' ), $version, true );
	}

	/**
	 * Register custom customizer scripts.
	 *
	 * @since 1.0.0
	 */
	public function customizer_controls_scripts() {
		$version = filemtime( plugin_dir_path( __FILE__ ) . 'assets/customizer-controls.css' );
		wp_enqueue_style( 'email_customizer_customize', plugin_dir_url( __FILE__ ) . 'assets/customizer-controls.css', array(), $version );

		$version = filemtime( plugin_dir_path( __FILE__ ) . 'assets/customizer-controls.js' );
		wp_enqueue_script( 'email_customizer_customize_controls', plugin_dir_url( __FILE__ ) . 'assets/customizer-controls.js', array( 'jquery', 'customize-controls' ), $version, true );

		wp_localize_script(
			'email_customizer_customize_controls',
			'email_customizer_i10n',
			array(
				'changeTheme' => __( 'Change Template', 'email-customizer' ),
				'close'       => __( 'Close', 'email-customizer' ),
				'switcherURL' => add_query_arg(
					array(
						'email-customizer-switch-template' => '%template%',
						'_wpnonce'                         => wp_create_nonce( 'email-customizer-switch-template' ),
					),
					admin_url()
				),
				'saveError'   => __( 'Your changes could not be saved. Please try again before switching templates.', 'email-customizer' ),
			)
		);
	}

	/**
	 * Helper function to add a color control.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer instance
	 * @param string $setting_id The setting id
	 * @param string $label The control label
	 * @param string $section The section id
	 * @param string $default_value The default value
	 *
	 */
	public function add_color( $wp_customize, $setting_id, $label, $section, $default_value ) {

		$wp_customize->add_setting(
			$setting_id,
			array(
				'type'                 => 'option',
				'default'              => $default_value,
				'transport'            => 'postMessage',
				'capability'           => 'edit_theme_options',
				'sanitize_callback'    => 'sanitize_hex_color',
				'sanitize_js_callback' => 'maybe_hash_hex_color',
			)
		);

		$this->add_control(
			$wp_customize,
			new WP_Customize_Color_Control(
				$wp_customize,
				sanitize_key( $setting_id ),
				array(
					'label'    => $label,
					'section'  => $section,
					'settings' => $setting_id,
				)
			)
		);
	}

	/**
	 * Helper function to add a code input control.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer instance
	 * @param string $setting_id The setting id
	 * @param string $label The control label
	 * @param string $section The section id
	 * @param string $default_value The default value
	 *
	 */
	public function add_code( $wp_customize, $setting_id, $label, $section, $default_value = '' ) {

		$wp_customize->add_setting(
			$setting_id,
			array(
				'type'                 => 'option',
				'default'              => $default_value,
				'transport'            => 'postMessage',
				'capability'           => 'edit_theme_options',
				'sanitize_callback'    => 'wp_kses_post',
				'sanitize_js_callback' => '',
			)
		);

		$this->add_control(
			$wp_customize,
			new WP_Customize_Control(
				$wp_customize,
				sanitize_key( $setting_id ),
				array(
					'label'    => $label,
					'type'     => 'textarea',
					'section'  => $section,
					'settings' => $setting_id,
				)
			)
		);
	}

	/**
	 * Helper function to add a text input control.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer instance
	 * @param string $setting_id The setting id
	 * @param string $label The control label
	 * @param string $section The section id
	 * @param string $default_value The default value
	 *
	 */
	public function add_text( $wp_customize, $setting_id, $label, $section, $default_value = '', $type = 'text' ) {

		$wp_customize->add_setting(
			$setting_id,
			array(
				'type'                 => 'option',
				'default'              => $default_value,
				'transport'            => 'postMessage',
				'capability'           => 'edit_theme_options',
				'sanitize_callback'    => 'sanitize_text_field',
				'sanitize_js_callback' => '',
			)
		);

		$this->add_control(
			$wp_customize,
			new WP_Customize_Control(
				$wp_customize,
				sanitize_key( $setting_id ),
				array(
					'label'    => $label,
					'type'     => $type,
					'section'  => $section,
					'settings' => $setting_id,
				)
			)
		);
	}

	/**
	 * Helper function to add a checkbox input control.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer instance
	 * @param string $setting_id The setting id
	 * @param string $label The control label
	 * @param string $section The section id
	 * @param bool $default_value The default value
	 *
	 */
	public function add_checkbox( $wp_customize, $setting_id, $label, $section, $default_value = false ) {

		$wp_customize->add_setting(
			$setting_id,
			array(
				'type'                 => 'option',
				'default'              => $default_value,
				'transport'            => 'postMessage',
				'capability'           => 'edit_theme_options',
				'sanitize_callback'    => 'wp_validate_boolean',
				'sanitize_js_callback' => '',
			)
		);

		$this->add_control(
			$wp_customize,
			new WP_Customize_Control(
				$wp_customize,
				sanitize_key( $setting_id ),
				array(
					'label'    => $label,
					'type'     => 'checkbox',
					'section'  => $section,
					'settings' => $setting_id,
				)
			)
		);
	}

	/**
	 * Helper function to add an image control.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer instance
	 * @param string $setting_id The setting id
	 * @param string $label The control label
	 * @param string $section The section id
	 * @param string $default_value The default value
	 *
	 */
	public function add_image( $wp_customize, $setting_id, $label, $section, $default_value = '' ) {

		$wp_customize->add_setting(
			$setting_id,
			array(
				'type'                 => 'option',
				'default'              => $default_value,
				'transport'            => 'postMessage',
				'capability'           => 'edit_theme_options',
				'sanitize_callback'    => array( $this, 'sanitize_image' ),
				'sanitize_js_callback' => '',
			)
		);

		$this->add_control(
			$wp_customize,
			new WP_Customize_Image_Control(
				$wp_customize,
				sanitize_key( $setting_id ),
				array(
					'label'     => $label,
					'section'   => $section,
					'settings'  => $setting_id,
					'mime_type' => 'image',
				)
			)
		);
	}

	/**
	 * Sanitizes an image image
	 * Control: text, WP_Customize_Image_Control
	 *
	 */
	public function sanitize_image( $input, $setting ) {
		$image = $this->validate_image( $input, $setting->default );
		return empty( $image ) ? '' : esc_url_raw( $image );
	}

	/**
	 * Validation: image
	 * Control: text, WP_Customize_Image_Control
	 *
	 */
	public function validate_image( $input, $default = '' ) {

		// Valid mime types.
		$mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'gif'          => 'image/gif',
			'png'          => 'image/png',
			'bmp'          => 'image/bmp',
			'tiff|tif'     => 'image/tiff',
			'ico'          => 'image/x-icon',
			'heic'         => 'image/heic',
		);

		// Return an array with file extension and mime_type.
		$file = wp_check_filetype( $input, $mimes );

		// If $input has a valid mime_type, return it;
		// otherwise, return the default.
		return ( $file['ext'] ? $input : $default );
	}

	/**
	 * Adds the "Custom CSS" panel to the customizer.
	 *
	 * @param WP_Customize_Manager $wp_customize
	 */
	public function add_css_panel( $wp_customize ) {

		$section_description  = '<p>';
		$section_description .= __( 'Add your own CSS code here to customize the appearance and layout of your emails.', 'email-customizer' );
		$section_description .= sprintf(
			' <a href="%1$s" class="external-link" target="_blank">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( 'https://codex.wordpress.org/CSS' ),
			__( 'Learn more about CSS', 'email-customizer' ),
			/* translators: Accessibility text. */
			__( '(opens in a new tab)', 'email-customizer' )
		);
		$section_description .= '</p>';

		$section_description .= '<p id="editor-keyboard-trap-help-1">' . __( 'When using a keyboard to navigate:', 'email-customizer' ) . '</p>';
		$section_description .= '<ul>';
		$section_description .= '<li id="editor-keyboard-trap-help-2">' . __( 'In the editing area, the Tab key enters a tab character.', 'email-customizer' ) . '</li>';
		$section_description .= '<li id="editor-keyboard-trap-help-3">' . __( 'To move away from this area, press the Esc key followed by the Tab key.', 'email-customizer' ) . '</li>';
		$section_description .= '<li id="editor-keyboard-trap-help-4">' . __( 'Screen reader users: when in forms mode, you may need to press the Esc key twice.', 'email-customizer' ) . '</li>';
		$section_description .= '</ul>';
		$section_description .= '<p class="section-description-buttons">';
		$section_description .= '<button type="button" class="button-link section-description-close">' . __( 'Close', 'email-customizer' ) . '</button>';
		$section_description .= '</p>';

		$this->add_section(
			$wp_customize,
			'email_customizer_css',
			array(
				'title'              => __( 'Additional CSS', 'email-customizer' ),
				'description_hidden' => true,
				'description'        => $section_description,
			)
		);

		$wp_customize->add_setting(
			'email_customizer[custom_css]',
			array(
				'type'                 => 'option',
				'default'              => Email_Customizer_Defaults::additional_css(),
				'transport'            => 'postMessage',
				'capability'           => 'edit_theme_options',
				'sanitize_callback'    => '',
				'sanitize_js_callback' => '',
			)
		);

		$this->add_control(
			$wp_customize,
			new WP_Customize_Code_Editor_Control(
				$wp_customize,
				'email_customizer_custom_css',
				array(
					'label'       => __( 'Custom CSS', 'email-customizer' ),
					'section'     => 'email_customizer_css',
					'settings'    => 'email_customizer[custom_css]',
					'code_type'   => 'text/css',
					'input_attrs' => array(
						'aria-describedby' => 'editor-keyboard-trap-help-1 editor-keyboard-trap-help-2 editor-keyboard-trap-help-3 editor-keyboard-trap-help-4',
					),
				)
			)
		);
	}

	/**
	 * Adds the "General" panel to the customizer.
	 *
	 * @param WP_Customize_Manager $wp_customize
	 */
	public function add_general_panel( $wp_customize ) {

		// Register the panel.
		$this->add_section(
			$wp_customize,
			'email_customizer_general',
			array(
				'title' => __( 'General', 'email-customizer' ),
			)
		);

		// Style WooCommerce Emails.
		if ( class_exists( 'WooCommerce' ) ) {
			$this->add_checkbox(
				$wp_customize,
				'email_customizer[style_woocommerce_emails]',
				__( 'Style WooCommerce Emails', 'email-customizer' ),
				'email_customizer_general',
				false
			);
		}

		// Container Width.
		$this->add_text(
			$wp_customize,
			'email_customizer[container_width]',
			__( 'Container Width', 'email-customizer' ),
			'email_customizer_general',
			Email_Customizer_Defaults::container_width()
		);

		// Container Width.
		$this->add_text(
			$wp_customize,
			'email_customizer[header_left_width]',
			__( 'Left Header Width', 'email-customizer' ),
			'email_customizer_general',
			Email_Customizer_Defaults::header_left_width()
		);

		// Spacing Height.
		$this->add_text(
			$wp_customize,
			'email_customizer[spacing]',
			__( 'Section Spacing', 'email-customizer' ),
			'email_customizer_general',
			Email_Customizer_Defaults::row_spacing()
		);

		// Background Image.
		$this->add_image(
			$wp_customize,
			'email_customizer[bg_image]',
			__( 'Background Image', 'email-customizer' ),
			'email_customizer_general',
			Email_Customizer_Defaults::bg_image()
		);

		// Background Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[bg_color]',
			__( 'Background Color', 'email-customizer' ),
			'email_customizer_general',
			Email_Customizer_Defaults::bg_color()
		);
	}

	/**
	 * Adds the "Header" panel to the customizer.
	 *
	 * @param WP_Customize_Manager $wp_customize
	 */
	public function add_header_panel( $wp_customize ) {

		// Register the panel.
		$this->add_section(
			$wp_customize,
			'email_customizer_header',
			array(
				'title' => __( 'Header', 'email-customizer' ),
			)
		);

		// Logo.
		$this->add_image(
			$wp_customize,
			'email_customizer[logo]',
			__( 'Logo', 'email-customizer' ),
			'email_customizer_header',
			Email_Customizer_Defaults::logo()
		);

		$this->add_text(
			$wp_customize,
			'email_customizer[logo_width]',
			__( 'Logo Width', 'email-customizer' ),
			'email_customizer_header',
			'24px'
		);

		$this->add_text(
			$wp_customize,
			'email_customizer[logo_height]',
			__( 'Logo Height', 'email-customizer' ),
			'email_customizer_header'
		);

		// Header text.  - Text on the left.
		$this->add_code(
			$wp_customize,
			'email_customizer[header_1]',
			__( 'Header Text 1', 'email-customizer' ),
			'email_customizer_header',
			Email_Customizer_Defaults::header_1()
		);

		// Header text.  - Text on the right.
		$this->add_code(
			$wp_customize,
			'email_customizer[header_2]',
			__( 'Header Text 2', 'email-customizer' ),
			'email_customizer_header',
			Email_Customizer_Defaults::header_2()
		);

		// Text Size.
		$this->add_text(
			$wp_customize,
			'email_customizer[header_font_size]',
			__( 'Font Size', 'email-customizer' ),
			'email_customizer_header',
			Email_Customizer_Defaults::header_font_size()
		);

		// Font family.
		$this->add_text(
			$wp_customize,
			'email_customizer[heading_family]',
			__( 'Font Family', 'email-customizer' ),
			'email_customizer_header'
		);

		// Background Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[header_bg]',
			__( 'Background Color', 'email-customizer' ),
			'email_customizer_header',
			Email_Customizer_Defaults::header_bg()
		);

		// Text Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[header_text_color]',
			__( 'Text Color', 'email-customizer' ),
			'email_customizer_header',
			Email_Customizer_Defaults::header_text_color()
		);

		// Link Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[header_link_color]',
			__( 'Link Color', 'email-customizer' ),
			'email_customizer_header',
			Email_Customizer_Defaults::header_link_color()
		);
	}

	/**
	 * Adds the "Content" panel to the customizer.
	 *
	 * @param WP_Customize_Manager $wp_customize
	 */
	public function add_body_panel( $wp_customize ) {

		// Register the panel.
		$this->add_section(
			$wp_customize,
			'email_customizer_content',
			array(
				'title' => __( 'Content', 'email-customizer' ),
			)
		);

		// Header text.
		$this->add_code(
			$wp_customize,
			'email_customizer[before_content]',
			__( 'Before Content', 'email-customizer' ),
			'email_customizer_content'
		);

		// Text Size.
		$this->add_text(
			$wp_customize,
			'email_customizer[content_font_size]',
			__( 'Font Size', 'email-customizer' ),
			'email_customizer_content',
			Email_Customizer_Defaults::content_font_size()
		);

		// Font family.
		$this->add_text(
			$wp_customize,
			'email_customizer[content_family]',
			__( 'Font Family', 'email-customizer' ),
			'email_customizer_content'
		);

		// Background Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[content_bg]',
			__( 'Background Color', 'email-customizer' ),
			'email_customizer_content',
			Email_Customizer_Defaults::content_bg()
		);

		// Text Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[content_text_color]',
			__( 'Text Color', 'email-customizer' ),
			'email_customizer_content',
			Email_Customizer_Defaults::content_text_color()
		);

		// Link Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[content_link_color]',
			__( 'Link Color', 'email-customizer' ),
			'email_customizer_content',
			Email_Customizer_Defaults::content_link_color()
		);
	}

	/**
	 * Adds the "Footer" panel to the customizer.
	 *
	 * @param WP_Customize_Manager $wp_customize
	 */
	public function add_footer_panel( $wp_customize ) {

		// Register the panel.
		$this->add_section(
			$wp_customize,
			'email_customizer_footer',
			array(
				'title' => __( 'Footer', 'email-customizer' ),
			)
		);

		// Footer text.  - Text on the left.
		$this->add_code(
			$wp_customize,
			'email_customizer[footer_1]',
			__( 'Footer Text 1', 'email-customizer' ),
			'email_customizer_footer',
			Email_Customizer_Defaults::footer_1()
		);

		// Footer text.  - Text on the right.
		$this->add_code(
			$wp_customize,
			'email_customizer[footer_2]',
			__( 'Footer Text 2', 'email-customizer' ),
			'email_customizer_footer',
			Email_Customizer_Defaults::footer_2()
		);

		// Text Size.
		$this->add_text(
			$wp_customize,
			'email_customizer[footer_font_size]',
			__( 'Font Size', 'email-customizer' ),
			'email_customizer_footer',
			Email_Customizer_Defaults::footer_font_size()
		);

		// Font family.
		$this->add_text(
			$wp_customize,
			'email_customizer[footer_family]',
			__( 'Font Family', 'email-customizer' ),
			'email_customizer_footer'
		);

		// Background Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[footer_bg]',
			__( 'Background Color', 'email-customizer' ),
			'email_customizer_footer',
			Email_Customizer_Defaults::footer_bg()
		);

		// Text Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[footer_text_color]',
			__( 'Text Color', 'email-customizer' ),
			'email_customizer_footer',
			Email_Customizer_Defaults::footer_text_color()
		);

		// Link Color.
		$this->add_color(
			$wp_customize,
			'email_customizer[footer_link_color]',
			__( 'Link Color', 'email-customizer' ),
			'email_customizer_footer',
			Email_Customizer_Defaults::footer_link_color()
		);
	}

	/**
	 * Renders a refresh partial.
	 *
	 * @param WP_Customize_Partial $partial
	 */
	public function render_partial( $partial ) {

		$customized = json_decode( wp_unslash( $_POST['customized'] ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $customized ) || ! isset( $customized[ $partial->id ] ) ) {
			return '&nbsp;';
		}

		$value = Email_Customizer_Template::parse_tags( $customized[ $partial->id ] );
		return empty( $value ) ? '&nbsp;' : wp_kses_post( $value );
	}

	/**
	 * Registers refresh partials.
	 *
	 * @param WP_Customize_Manager $wp_customize
	 */
	public function register_partials( $wp_customize ) {

		// Left header text.
		$wp_customize->selective_refresh->add_partial(
			'email_customizer[header_1]',
			array(
				'selector'        => '.heading__left-title-text',
				'render_callback' => array( $this, 'render_partial' ),
			)
		);

		// Right header text.
		$wp_customize->selective_refresh->add_partial(
			'email_customizer[header_2]',
			array(
				'selector'        => '.heading__right-title',
				'render_callback' => array( $this, 'render_partial' ),
			)
		);

		// Before content text.
		$wp_customize->selective_refresh->add_partial(
			'email_customizer[before_content]',
			array(
				'selector'        => '.hero-section',
				'render_callback' => array( $this, 'render_partial' ),
			)
		);

		// Footer 1 text.
		$wp_customize->selective_refresh->add_partial(
			'email_customizer[footer_1]',
			array(
				'selector'        => '.footer-1',
				'render_callback' => array( $this, 'render_partial' ),
			)
		);

		// Footer 2 text.
		$wp_customize->selective_refresh->add_partial(
			'email_customizer[footer_2]',
			array(
				'selector'        => '.footer-2',
				'render_callback' => array( $this, 'render_partial' ),
			)
		);
	}

	/**
	 * Returns template options.
	 *
	 * @return array An array of options.
	 */
	public function get_options() {
		$options = get_option( 'email_customizer' );
		return is_array( $options ) ? $options : array();
	}

	/**
	 * Returns a single template option.
	 *
	 * @return string The option value.
	 */
	public function get_option( $option, $default = '' ) {
		$options = $this->get_options( 'email_customizer' );
		return isset( $options[ $option ] ) ? $options[ $option ] : $default;
	}

	/**
	 * Checks if we're autosaving our instance.
	 *
	 */
	public function is_autosaving() {

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( empty( $_POST['customize_changeset_data'] ) && empty( $_POST['customized'] ) ) {
			return false;
		}

		if ( ! empty( $_POST['customize_changeset_data'] ) ) {
			return strpos( $_POST['customize_changeset_data'], 'email_customizer' ) !== false;
		}

		return strpos( $_POST['customized'], 'email_customizer' ) !== false;
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Returns the saved settings and selection state for each available design.
	 *
	 * @return array Template labels, selection state, and settings.
	 */
	public function get_template_designs() {
		$labels = Email_Customizer_Template::get_template_labels();

		$state   = get_option( 'email_customizer_template_state', array() );
		$state   = is_array( $state ) ? $state : array();
		$saved   = isset( $state['settings'] ) && is_array( $state['settings'] ) ? $state['settings'] : array();
		$current = $this->get_options();
		$active  = isset( $state['active'] ) && isset( $labels[ $state['active'] ] ) ? $state['active'] : 'previous';

		// Published edits to the current template are newer than its archived snapshot.
		if ( ! empty( $current ) ) {
			$saved[ $active ] = $current;
		}

		if ( isset( $saved['previous'] ) && is_array( $saved['previous'] ) ) {
			$labels['previous'] = __( 'Previous design', 'email-customizer' );
		}

		if ( empty( $current ) && 'previous' === $active ) {
			$active = 'default';
		}

		$defaults = new Email_Customizer_Template( array() );
		$choices  = array();
		foreach ( $labels as $slug => $label ) {
			$has_saved = isset( $saved[ $slug ] ) && is_array( $saved[ $slug ] );
			$method    = $slug . '_template';
			$settings  = $has_saved ? $saved[ $slug ] : $defaults->$method();

			$choices[ $slug ] = array(
				'label'    => $label,
				'active'   => $slug === $active,
				'saved'    => $has_saved,
				'settings' => $settings,
			);
		}
		return $choices;
	}

	/**
	 * Returns thumbnails and new-tab preview links for the template gallery.
	 *
	 * @return array Template choices with passive thumbnails and preview URLs.
	 */
	public function get_template_choices() {
		$choices = $this->get_template_designs();
		foreach ( $choices as $slug => &$choice ) {
			$template              = new Email_Customizer_Template( $choice['settings'], true );
			$choice['preview']     = $template->get_thumbnail_html();
			$choice['preview_url'] = add_query_arg(
				array(
					'action'   => 'email_customizer_preview',
					'template' => $slug,
					'_wpnonce' => wp_create_nonce( 'email-customizer-preview-' . $slug ),
				),
				admin_url( 'admin-post.php' )
			);
			unset( $choice['settings'] );
		}
		unset( $choice );
		return $choices;
	}

	/**
	 * Builds a full-size preview with placeholder content without changing settings.
	 *
	 * @param string $slug Template slug, including previous for a legacy design.
	 * @return string|false Standalone email HTML, or false for an unavailable design.
	 */
	public function get_template_preview_html( $slug ) {
		$designs = $this->get_template_designs();
		if ( ! isset( $designs[ $slug ] ) ) {
			return false;
		}
		$settings            = $designs[ $slug ]['settings'];
		$settings['content'] = Email_Customizer_Defaults::preview_content();
		$template            = new Email_Customizer_Template( $settings );
		return $template->get_thumbnail_html();
	}

	/**
	 * Serves an authenticated, read-only template preview in a separate browser tab.
	 *
	 * @return void
	 */
	public function preview_template() {
		if ( ! current_user_can( $this->get_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to preview email templates.', 'email-customizer' ), '', array( 'response' => 403 ) );
		}

		$slug = isset( $_GET['template'] ) && is_string( $_GET['template'] ) ? sanitize_key( wp_unslash( $_GET['template'] ) ) : '';
		check_admin_referer( 'email-customizer-preview-' . $slug );
		$html = $this->get_template_preview_html( $slug );
		if ( false === $html ) {
			wp_die( esc_html__( 'This template is not available.', 'email-customizer' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		// The shared email renderer escapes the settings and produces the full document.
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Displays control templates.
	 *
	 */
	public function render_templates() {
		require_once plugin_dir_path( __FILE__ ) . 'template/customizer-controls.php';
	}
}

// Test Emails.
