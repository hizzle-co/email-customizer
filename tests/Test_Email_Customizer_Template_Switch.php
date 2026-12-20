<?php
/**
 * Regression tests for saved Email Customizer template designs.
 */
require_once dirname( __DIR__ ) . '/includes/class-email-customizer-defaults.php';
require_once dirname( __DIR__ ) . '/includes/class-email-customizer-template.php';
require_once dirname( __DIR__ ) . '/includes/class-email-customizer-presstomizer.php';
require_once dirname( __DIR__ ) . '/includes/class-email-customizer-admin.php';

/** Tests template switching against WordPress options without redirects. */
class Test_Email_Customizer_Template_Switch extends WP_UnitTestCase {
	/** @var Email_Customizer_Admin Customizer under test. */
	private $admin;

	/** Creates an isolated customizer instance and clears saved designs. */
	public function set_up() {
		parent::set_up();
		delete_option( 'email_customizer' );
		delete_option( 'email_customizer_template_state' );
		$this->admin = ( new ReflectionClass( 'Email_Customizer_Admin' ) )->newInstanceWithoutConstructor();
	}

	/** Every preset retains its own colors, HTML, logo, CSS, and empty values. */
	public function test_each_template_restores_its_saved_settings() {
		$designs = array();
		foreach ( array_keys( Email_Customizer_Template::get_template_labels() ) as $slug ) {
			$this->assertTrue( $this->admin->apply_template( $slug ) );
			$settings = get_option( 'email_customizer' );
			$settings['header_2'] = '<a href="https://bsky.app/profile/example.test">Bluesky</a>' . $slug;
			$settings['logo'] = 'https://example.test/' . $slug . '.png';
			$settings['bg_color'] = '#123456';
			$settings['custom_css'] = '.footer-1 { color: red; }';
			$settings['footer_2'] = '';
			$designs[ $slug ] = $settings;
			update_option( 'email_customizer', $settings );
		}
		foreach ( $designs as $slug => $settings ) {
			$this->assertTrue( $this->admin->apply_template( $slug ) );
			$this->assertSame( $settings, get_option( 'email_customizer' ) );
		}
	}

	/** Untracked pre-upgrade designs remain recoverable without guessing their preset. */
	public function test_legacy_design_is_preserved_separately() {
		$legacy = array( 'header_2' => 'My existing links', 'custom_css' => '', 'logo' => 'old.png' );
		update_option( 'email_customizer', $legacy );
		$this->assertTrue( $this->admin->apply_template( 'dark' ) );
		$this->assertSame( $legacy, get_option( 'email_customizer_template_state' )['settings']['previous'] );
		$this->assertTrue( $this->admin->apply_template( 'previous' ) );
		$this->assertSame( $legacy, get_option( 'email_customizer' ) );
		$this->assertTrue( $this->admin->apply_template( 'flat' ) );
		$this->assertTrue( $this->admin->apply_template( 'previous' ) );
		$this->assertSame( $legacy, get_option( 'email_customizer' ) );
	}

	/** Re-selecting the current template must keep its latest published edits. */
	public function test_reselecting_active_template_preserves_latest_changes() {
		$this->admin->apply_template( 'dark' );
		$settings = get_option( 'email_customizer' );
		$settings['header_1'] = 'Latest saved edit';
		update_option( 'email_customizer', $settings );
		$this->admin->apply_template( 'dark' );
		$this->assertSame( $settings, get_option( 'email_customizer' ) );
	}

	/** Unsupported slugs and missing legacy designs never replace settings. */
	public function test_invalid_selection_leaves_options_unchanged() {
		$this->assertFalse( $this->admin->apply_template( 'previous' ) );
		$this->admin->apply_template( 'default' );
		$settings = get_option( 'email_customizer' );
		$state = get_option( 'email_customizer_template_state' );
		$this->assertFalse( $this->admin->apply_template( 'default_template' ) );
		$this->assertFalse( $this->admin->apply_template( 'previous' ) );
		$this->assertSame( $settings, get_option( 'email_customizer' ) );
		$this->assertSame( $state, get_option( 'email_customizer_template_state' ) );
	}

	/** A malformed archive does not prevent preserving existing settings. */
	public function test_malformed_state_preserves_current_design() {
		update_option( 'email_customizer_template_state', 'invalid' );
		update_option( 'email_customizer', array( 'header_1' => 'Keep me' ) );
		$this->assertTrue( $this->admin->apply_template( 'flat' ) );
		$this->assertTrue( $this->admin->apply_template( 'previous' ) );
		$this->assertSame( array( 'header_1' => 'Keep me' ), get_option( 'email_customizer' ) );
	}

	/** Previews use current and archived settings without writing or switching designs. */
	public function test_gallery_previews_saved_designs_without_mutating_options() {
		$this->admin->apply_template( 'dark' );
		$dark = get_option( 'email_customizer' );
		$dark['header_1'] = 'Archived dark design';
		update_option( 'email_customizer', $dark );
		$this->admin->apply_template( 'flat' );
		$current = get_option( 'email_customizer' );
		$current['header_1'] = 'Latest published design';
		update_option( 'email_customizer', $current );
		$state = get_option( 'email_customizer_template_state' );
		$choices = $this->admin->get_template_choices();
		$this->assertCount( 8, $choices );
		$this->assertStringContainsString( 'Archived dark design', $choices['dark']['preview'] );
		$this->assertStringContainsString( 'Latest published design', $choices['flat']['preview'] );
		$this->assertTrue( $choices['flat']['active'] );
		$this->assertTrue( $choices['dark']['saved'] );
		$this->assertStringContainsString( 'zuzzana.jpg', $choices['hero_image']['preview'] );
		$this->assertSame( $current, get_option( 'email_customizer' ) );
		$this->assertSame( $state, get_option( 'email_customizer_template_state' ) );
	}

	/** Legacy designs have a selectable preview and all previews remain sandboxed. */
	public function test_gallery_renders_legacy_design_and_accessible_selection() {
		update_option( 'email_customizer', array( 'header_1' => 'Existing custom header' ) );
		$choices = $this->admin->get_template_choices();
		$this->assertCount( 9, $choices );
		$this->assertTrue( $choices['previous']['active'] );
		$this->assertStringContainsString( 'Existing custom header', $choices['previous']['preview'] );
		ob_start();
		$this->admin->render_templates();
		$html = ob_get_clean();
		$this->assertSame( 9, substr_count( $html, 'type="radio"' ) );
		$this->assertSame( 9, substr_count( $html, 'sandbox=""' ) );
		$this->assertStringContainsString( 'role="dialog"', $html );
		$this->assertStringContainsString( 'https://support.noptin.com/help/3264571567', $html );
		$this->assertSame( 9, substr_count( $html, 'class="button email-customizer-template-preview-link"' ) );
		$this->assertSame( 1, preg_match( '/name="email-customizer-template" value="previous"\s+checked=/', $html ) );
		if ( getenv( 'EMAIL_CUSTOMIZER_GALLERY_FIXTURE' ) ) {
			file_put_contents( getenv( 'EMAIL_CUSTOMIZER_GALLERY_FIXTURE' ), $html );
		}
	}

	/** Component filtering must run during manager construction, before init. */
	public function test_email_customizer_does_not_initialize_theme_components() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$id = 'email_customizer_component_test';
		$instance = new Email_Customizer_Presstomizer( $id );
		$_GET[ $id ] = '1';
		try {
			$manager = new WP_Customize_Manager();
			$this->assertNull( $manager->nav_menus );
			$this->assertNull( $manager->widgets );
			$this->assertInstanceOf( 'WP_Customize_Selective_Refresh', $manager->selective_refresh );
		} finally {
			unset( $_GET[ $id ] );
			remove_filter( 'customize_loaded_components', array( $instance, 'filter_loaded_components' ), 999999 );
			remove_action( 'init', array( $instance, 'set_up_custom_customizer' ) );
		}
	}

	/** Regular theme customization must retain menus, widgets, and other components. */
	public function test_regular_customizer_keeps_core_components() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$instance = new Email_Customizer_Presstomizer( 'email_customizer_component_test' );
		try {
			$components = array( 'nav_menus', 'widgets', 'other' );
			$this->assertSame( $components, $instance->filter_loaded_components( $components ) );
			$manager = new WP_Customize_Manager();
			$this->assertInstanceOf( 'WP_Customize_Nav_Menus', $manager->nav_menus );
			$this->assertInstanceOf( 'WP_Customize_Widgets', $manager->widgets );
		} finally {
			remove_filter( 'customize_loaded_components', array( $instance, 'filter_loaded_components' ), 999999 );
			remove_action( 'init', array( $instance, 'set_up_custom_customizer' ) );
		}
	}


	/** Gallery thumbnails must not execute wp_head/wp_footer in Customizer requests. */
	public function test_thumbnails_exclude_live_preview_hooks() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
		$previous_manager = isset( $GLOBALS['wp_customize'] ) ? $GLOBALS['wp_customize'] : null;
		$manager = new WP_Customize_Manager();
		$GLOBALS['wp_customize'] = $manager;
		$manager->start_previewing_theme();
		$head_calls = 0;
		$footer_calls = 0;
		$head = static function () use ( &$head_calls ) { ++$head_calls; };
		$footer = static function () use ( &$footer_calls ) { ++$footer_calls; };
		add_action( 'wp_head', $head );
		add_action( 'wp_footer', $footer );
		try {
			$this->assertTrue( is_customize_preview() );
			$template = new Email_Customizer_Template( array(), true );
			$html = $template->get_thumbnail_html();
			$this->assertStringContainsString( '<html', $html );
			$this->assertStringNotContainsString( '<script', $html );
			$this->assertSame( 0, $head_calls );
			$this->assertSame( 0, $footer_calls );
			$this->assertFalse( $template->is_thumbnail );
		} finally {
			remove_action( 'wp_head', $head );
			remove_action( 'wp_footer', $footer );
			$manager->stop_previewing_theme();
			$GLOBALS['wp_customize'] = $previous_manager;
		}
	}

	/** Core scripts and explicit exceptions survive cleanup; third-party assets do not. */
	public function test_script_cleanup_avoids_deprecated_directory_check() {
		$instance = new Email_Customizer_Presstomizer( 'email_customizer_asset_test' );
		$previous_scripts = isset( $GLOBALS['wp_scripts'] ) ? $GLOBALS['wp_scripts'] : null;
		$previous_styles = isset( $GLOBALS['wp_styles'] ) ? $GLOBALS['wp_styles'] : null;
		$scripts = new WP_Scripts();
		$GLOBALS['wp_scripts'] = $scripts;
		$GLOBALS['wp_styles'] = new WP_Styles();
		$deprecated = array();
		/** Records deprecated function calls during asset cleanup. */
		$record_deprecation = static function ( $function ) use ( &$deprecated ) { $deprecated[] = $function; };
		add_action( 'deprecated_function_run', $record_deprecation );
		try {
			$sources = array(
				'core-relative' => '/' . WPINC . '/js/example.js',
				'core-admin' => '/wp-admin/js/example.js',
				'core-absolute' => includes_url( 'js/example.js' ),
				'core-protocol-relative' => preg_replace( '#^https?:#', '', admin_url( 'js/example.js' ) ),
				'query-monitor' => 'https://external.example.test/plugin.js',
				'email_customizer_asset_test-preview' => plugins_url( 'example.js' ),
				'customize-example' => plugins_url( 'customize-example.js' ),
				'plugin-example' => plugins_url( 'example.js' ),
				'theme-example' => content_url( 'themes/example/script.js' ),
				'external-example' => 'https://external.example.test/' . WPINC . '/js/example.js',
			);
			foreach ( $sources as $handle => $src ) {
				$scripts->add( $handle, $src );
				$scripts->enqueue( $handle );
			}
			$instance->remove_external_scripts();
			foreach ( array_slice( array_keys( $sources ), 0, 7 ) as $handle ) {
				$this->assertContains( $handle, $scripts->queue );
			}
			foreach ( array( 'plugin-example', 'theme-example', 'external-example' ) as $handle ) {
				$this->assertNotContains( $handle, $scripts->queue );
			}
			$this->assertSame( array(), $deprecated );
			$this->assertFalse( $instance->is_core_script( false ) );
			$this->assertFalse( $instance->is_core_script( '/wp-includes/js-other/example.js' ) );
		} finally {
			remove_action( 'deprecated_function_run', $record_deprecation );
			$GLOBALS['wp_scripts'] = $previous_scripts;
			$GLOBALS['wp_styles'] = $previous_styles;
			remove_filter( 'customize_loaded_components', array( $instance, 'filter_loaded_components' ), 999999 );
			remove_action( 'init', array( $instance, 'set_up_custom_customizer' ) );
		}
	}

	/** Full-size previews replace saved body content with lorem ipsum and keep designs intact. */
	public function test_full_size_previews_are_read_only_and_use_placeholder_content() {
		$this->admin->apply_template( 'ocean' );
		$settings = get_option( 'email_customizer' );
		$settings['header_1'] = 'My saved ocean header';
		$settings['content'] = 'Private saved body content';
		update_option( 'email_customizer', $settings );
		$state = get_option( 'email_customizer_template_state' );
		foreach ( Email_Customizer_Template::get_template_labels() as $slug => $label ) {
			$html = $this->admin->get_template_preview_html( $slug );
			$this->assertStringContainsString( 'Lorem ipsum dolor sit amet', $html );
			$this->assertStringNotContainsString( 'Private saved body content', $html );
			$this->assertStringNotContainsString( '<script', $html );
		}
		$this->assertStringContainsString( 'My saved ocean header', $this->admin->get_template_preview_html( 'ocean' ) );
		$this->assertFalse( $this->admin->get_template_preview_html( 'unknown' ) );
		$this->assertFalse( $this->admin->get_template_preview_html( 'previous' ) );
		$this->assertSame( $settings, get_option( 'email_customizer' ) );
		$this->assertSame( $state, get_option( 'email_customizer_template_state' ) );
	}

	/** Each new-tab URL targets the authenticated preview action and binds its template nonce. */
	public function test_preview_urls_are_signed_for_the_selected_template() {
		foreach ( $this->admin->get_template_choices() as $slug => $choice ) {
			parse_str( wp_parse_url( $choice['preview_url'], PHP_URL_QUERY ), $query );
			$this->assertSame( 'email_customizer_preview', $query['action'] );
			$this->assertSame( $slug, $query['template'] );
			$this->assertNotFalse( wp_verify_nonce( $query['_wpnonce'], 'email-customizer-preview-' . $slug ) );
		}
	}

	/** Preview requests must not initialize the active design on first use. */
	public function test_preview_request_does_not_initialize_saved_settings() {
		delete_option( 'email-customizer-redirected' );
		$previous_get = $_GET;
		$_GET['action'] = 'email_customizer_preview';
		try {
			$this->admin->maybe_switch_template();
			$this->assertFalse( get_option( 'email_customizer' ) );
			$this->assertFalse( get_option( 'email_customizer_template_state' ) );
			$this->assertFalse( get_option( 'email-customizer-redirected' ) );
		} finally {
			$_GET = $previous_get;
		}
	}

	/** Visitors without Customizer permission cannot access template previews. */
	public function test_preview_requires_customizer_permission() {
		wp_set_current_user( 0 );
		$this->expectException( 'WPDieException' );
		$this->admin->preview_template();
	}

	/** Bug reports belong in sidebar navigation rather than the sample email. */
	public function test_sample_email_has_no_bug_report_prompt() {
		$this->assertStringNotContainsString( 'github.com', Email_Customizer_Defaults::default_content() );
		$this->assertStringNotContainsString( 'report bugs', Email_Customizer_Defaults::default_content() );
	}

}
