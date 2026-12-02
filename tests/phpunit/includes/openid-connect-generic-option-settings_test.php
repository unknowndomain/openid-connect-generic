<?php
/**
 * Class OpenID_Connect_Generic_Option_Settings_Test
 *
 * @package   OpenID_Connect_Generic
 */

/**
 * Plugin WordPress options handling class test case.
 */
class OpenID_Connect_Generic_Option_Settings_Test extends WP_UnitTestCase {

	/**
	 * Test case setup method.
	 *
	 * @return void
	 */
	public function setUp(): void {

		parent::setUp();

	}

	/**
	 * Test case cleanup method.
	 *
	 * @return void
	 */
	public function tearDown(): void {

		parent::tearDown();

	}

	/**
	 * Saving keeps the stored value of a setting a constant sets, and never stores the constant's value (#721).
	 *
	 * @group OptionSettingsTests
	 */
	public function test_save_keeps_stored_values_for_constants() {
		$option = OpenID_Connect_Generic_Option_Settings::OPTION_NAME;
		update_option(
			$option,
			array(
				'client_id'      => 'stored-id',
				'enforce_privacy' => 0,
			)
		);

		$settings = $this->create_settings_with_constants(
			array(
				'OIDC_CLIENT_ID'       => 'constant-id',
				'OIDC_CLIENT_SECRET'   => 'constant-secret',
				'OIDC_ENFORCE_PRIVACY' => 1,
			)
		);
		$this->assertSame( 'constant-id', $settings->client_id );
		$this->assertSame( 'OIDC_CLIENT_ID', $settings->get_constant( 'client_id' ) );
		$this->assertNull( $settings->get_constant( 'scope' ) );

		$settings->scope = 'openid email';
		$settings->save();

		$saved = get_option( $option );
		$this->assertSame( 'stored-id', $saved['client_id'] );
		$this->assertSame( 0, $saved['enforce_privacy'] );
		$this->assertArrayNotHasKey( 'client_secret', $saved, 'A constant with no stored value is not saved.' );
		$this->assertSame( 'openid email', $saved['scope'] );

		delete_option( $option );
	}

	/**
	 * Create settings as if the given constants were defined.
	 *
	 * @param array $constants Constant name => value.
	 *
	 * @return OpenID_Connect_Generic_Option_Settings
	 */
	private function create_settings_with_constants( $constants ) {
		return new class( $constants ) extends OpenID_Connect_Generic_Option_Settings {
			/**
			 * The constants to treat as defined.
			 *
			 * @var array
			 */
			private $constants;

			/**
			 * Treat the given constants as defined.
			 *
			 * @param array $constants Constant name => value.
			 */
			public function __construct( $constants ) {
				$this->constants = $constants;
				parent::__construct( array() );
			}

			/**
			 * Whether a constant is treated as defined.
			 *
			 * @param string $constant The constant's name.
			 *
			 * @return bool
			 */
			protected function is_constant_defined( $constant ) {
				return array_key_exists( $constant, $this->constants );
			}

			/**
			 * A treated-as-defined constant's value.
			 *
			 * @param string $constant The constant's name.
			 *
			 * @return mixed
			 */
			protected function get_constant_value( $constant ) {
				return $this->constants[ $constant ];
			}
		};
	}

	/**
	 * Test plugin option settings get_option_name() method.
	 *
	 * @group ClientTests
	 */
	public function test_plugin_option_settings_get_option_name() {

		$this->assertTrue( true, 'Needs Unit Tests.' );

	}

	/**
	 * Test that a saved list replaces its default instead of being merged with it.
	 *
	 * @group OptionSettingsTests
	 */
	public function test_saved_list_replaces_default_list() {
		$defaults = array(
			'login_type'           => 'button',
			'password_login_roles' => array( 'subscriber', 'customer' ),
		);

		update_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME, array( 'password_login_roles' => array( 'editor' ) ) );
		$settings = new OpenID_Connect_Generic_Option_Settings( $defaults );
		$this->assertSame( array( 'editor' ), $settings->password_login_roles );
		$this->assertSame( 'button', $settings->login_type, 'Missing settings should still get their default' );

		update_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME, array( 'password_login_roles' => array() ) );
		$settings = new OpenID_Connect_Generic_Option_Settings( $defaults );
		$this->assertSame( array(), $settings->password_login_roles );

		delete_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME );
		$settings = new OpenID_Connect_Generic_Option_Settings( $defaults );
		$this->assertSame( array( 'subscriber', 'customer' ), $settings->password_login_roles );
	}

	/**
	 * Test that OIDC_PASSWORD_LOGIN_ROLES overrides the saved roles, isn't saved, and leaves the saved roles in place.
	 *
	 * @group OptionSettingsTests
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_password_login_roles_constant_overrides_saved_roles() {
		update_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME, array( 'password_login_roles' => array( 'editor' ) ) );
		define( 'OIDC_PASSWORD_LOGIN_ROLES', array( 'subscriber' ) );

		$settings = new OpenID_Connect_Generic_Option_Settings( array( 'password_login_roles' => array( 'subscriber', 'customer' ) ) );
		$this->assertSame( array( 'subscriber' ), $settings->password_login_roles );

		$settings->save();
		$this->assertSame( array( 'editor' ), get_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME )['password_login_roles'] );
	}

	/**
	 * Test that OIDC_WOOCOMMERCE_LOGIN overrides the saved WooCommerce Login value, isn't saved, and leaves the saved value in place.
	 *
	 * @group OptionSettingsTests
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_woocommerce_login_constant_overrides_saved_value() {
		update_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME, array( 'woocommerce_login' => 'end' ) );
		define( 'OIDC_WOOCOMMERCE_LOGIN', 'auto' );

		$settings = new OpenID_Connect_Generic_Option_Settings( array( 'woocommerce_login' => '' ) );
		$this->assertSame( 'auto', $settings->woocommerce_login );

		$settings->save();
		$this->assertSame( 'end', get_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME )['woocommerce_login'] );
	}

	/**
	 * Test that the newer OIDC_* constants override saved values, aren't saved, and leave the saved values in place.
	 *
	 * @group OptionSettingsTests
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_newer_constants_override_saved_values() {
		$saved = array(
			'login_button_text'      => 'Saved text',
			'login_button_icon'      => 'https://example.com/saved.png',
			'alternate_redirect_uri' => 0,
			'identity_key'           => 'preferred_username',
			'identify_with_username' => 0,
			'email_format'           => '{email}',
			'nickname_key'           => 'preferred_username',
			'displayname_format'     => '',
		);
		update_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME, $saved );
		define( 'OIDC_LOGIN_BUTTON_TEXT', 'Login with SSO' );
		define( 'OIDC_LOGIN_BUTTON_ICON', 'https://example.com/sso.svg' );
		define( 'OIDC_ALTERNATE_REDIRECT_URI', 1 );
		define( 'OIDC_IDENTITY_KEY', 'unique_name' );
		define( 'OIDC_IDENTIFY_WITH_USERNAME', 1 );
		define( 'OIDC_EMAIL_FORMAT', '{unique_name}' );
		define( 'OIDC_NICKNAME_KEY', 'name' );
		define( 'OIDC_DISPLAYNAME_FORMAT', '{name}' );

		$settings = new OpenID_Connect_Generic_Option_Settings( $saved );
		$this->assertSame( 'Login with SSO', $settings->login_button_text );
		$this->assertSame( 'https://example.com/sso.svg', $settings->login_button_icon );
		$this->assertSame( 1, $settings->alternate_redirect_uri );
		$this->assertSame( 'unique_name', $settings->identity_key );
		$this->assertSame( 1, $settings->identify_with_username );
		$this->assertSame( '{unique_name}', $settings->email_format );
		$this->assertSame( 'name', $settings->nickname_key );
		$this->assertSame( '{name}', $settings->displayname_format );

		$settings->save();
		$this->assertSame( $saved, array_intersect_key( get_option( OpenID_Connect_Generic_Option_Settings::OPTION_NAME ), $saved ) );
	}

}
