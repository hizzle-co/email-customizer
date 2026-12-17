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
		foreach ( array( 'default', 'flat', 'dark', 'simple', 'hero_image' ) as $slug ) {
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
}
