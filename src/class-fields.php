<?php
/**
 * Adds cache-safe protection controls and a public same-site challenge endpoint.
 *
 * @package RktskyAntispam
 * @since 0.1.0
 */

namespace Rktsky\Antispam;

defined( 'ABSPATH' ) || exit;

/**
 * Connects rendered forms to the local challenge protocol without inline scripts.
 *
 * @since 0.1.0
 */
final class Fields {
	/**
	 * Provider enablement.
	 *
	 * @since 0.1.0
	 * @var Settings
	 */
	private Settings $settings;
	/**
	 * Form intent and challenge protocol.
	 *
	 * @since 0.1.0
	 * @var Token
	 */
	private Token $token;

	/**
	 * Receives per-site configuration and stateless challenge authentication.
	 *
	 * @since 0.1.0
	 * @param Settings $settings Provider settings.
	 * @param Token    $token Signed protocol.
	 * @return void
	 */
	public function __construct( Settings $settings, Token $token ) {
		$this->settings = $settings;
		$this->token    = $token;
	}

	/**
	 * Registers the deliberately public challenge issuer with bounded REST arguments.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		register_rest_route(
			'rktsky-antispam/v1',
			'/challenge',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'challenge' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'provider' => array(
						'required' => true,
						'type'     => 'string',
						'enum'     => Providers::ids(),
					),
					'form'     => array(
						'required'  => true,
						'type'      => 'string',
						'pattern'   => '^[a-zA-Z0-9_-]{1,64}$',
						'maxLength' => 64,
					),
					'intent'   => array(
						'required'  => true,
						'type'      => 'string',
						'pattern'   => '^[a-f0-9]{64}$',
						'maxLength' => 64,
					),
				),
			)
		);
	}

	/**
	 * Returns a new challenge only for an enabled, signed rendered scope.
	 *
	 * Public issuance authenticates no visitor and performs no database writes.
	 *
	 * @since 0.1.0
	 * @param \WP_REST_Request $request REST-validated public arguments.
	 * @return \WP_REST_Response|\WP_Error Uncacheable challenge or generic failure.
	 */
	public function challenge( \WP_REST_Request $request ) {
		$provider = (string) $request->get_param( 'provider' );
		$form_id  = (string) $request->get_param( 'form' );
		$intent   = (string) $request->get_param( 'intent' );
		if ( ! $this->settings->enabled( $provider ) || ! $this->token->valid_intent( $intent, $provider, $form_id ) ) {
			return new \WP_Error( 'rktsky_antispam_scope', __( 'Form verification is unavailable. Reload the page and try again.', 'rocketsky-antispam' ), array( 'status' => 403 ) );
		}
		$proof            = $this->token->issue( $provider, $form_id );
		$proof['minimum'] = $this->settings->all()['minimum_seconds'];
		$response         = new \WP_REST_Response( $proof );
		$response->header( 'Cache-Control', 'no-store, private, max-age=0' );
		return $response;
	}

	/**
	 * Renders only this integration's inside-form controls and enqueues one small asset.
	 *
	 * @since 0.1.0
	 * @param string $provider Native provider identifier.
	 * @param string $form_id Native form identifier.
	 * @return string Escaped controls; empty for unsupported or disabled scopes.
	 */
	public function markup( string $provider, string $form_id ): string {
		$attributes = $this->attributes( $provider, $form_id );
		if ( ! $attributes ) {
			return '';
		}
		$intent   = $attributes['data-rk-antispam-intent'];
		$endpoint = $attributes['data-rk-antispam-endpoint'];
		ob_start();
		include dirname( __DIR__ ) . '/templates/fields.php';
		return (string) ob_get_clean();
	}

	/**
	 * Prints server-rendered controls and their no-JavaScript instruction.
	 *
	 * WordPress 7.2 KSES drops even allowlisted NOSCRIPT markup. Keep the fixed
	 * wrapper separate from the filtered controls and escape its translated text.
	 *
	 * @since 0.5.9
	 * @param string                           $markup Owned controls; empty when disabled.
	 * @param array<string,array<string,bool>> $allowed_html Exact controls and optional transport wrapper policy.
	 * @return void
	 */
	public static function render_markup( string $markup, array $allowed_html ): void {
		if ( '' === $markup ) {
			return;
		}
		echo wp_kses( $markup, $allowed_html );
		?>
		<noscript><p><?php esc_html_e( 'Enable JavaScript to submit this form.', 'rocketsky-antispam' ); ?></p></noscript>
		<?php
	}

	/**
	 * Prepares the same filtered controls for a provider's native HTML return hook.
	 *
	 * @since 0.5.9
	 * @param string                           $markup Owned controls; empty when disabled.
	 * @param array<string,array<string,bool>> $allowed_html Exact controls and optional transport wrapper policy.
	 * @return string Escaped owned markup or an empty string.
	 */
	public static function escaped_markup( string $markup, array $allowed_html ): string {
		ob_start();
		self::render_markup( $markup, $allowed_html );
		return (string) ob_get_clean();
	}

	/**
	 * Defines only the server-rendered protection fragment for late HTML filtering.
	 *
	 * This contract follows templates/fields.php; it must never filter a provider's
	 * complete form. The fixed no-JavaScript instruction has its own output context.
	 * The browser creates its honeypot after rendering, outside this server fragment.
	 *
	 * @since 0.5.6
	 * @return array<string,array<string,bool>> Exact owned element and attribute names.
	 */
	public static function allowed_html(): array {
		return array(
			'span'  => array(
				'hidden'           => true,
				'data-rk-antispam' => true,
				'data-provider'    => true,
				'data-form'        => true,
				'data-intent'      => true,
				'data-endpoint'    => true,
			),
			'input' => array(
				'type'         => true,
				'name'         => true,
				'value'        => true,
				'autocomplete' => true,
			),
		);
	}

	/**
	 * Supplies a signed descriptor for forms whose native renderer replaces children.
	 *
	 * Values remain unescaped until their adapter writes HTML attributes. The
	 * browser restores only our controls and never alters provider fields.
	 *
	 * @since 0.3.0
	 * @param string $provider Known provider identifier.
	 * @param string $form_id Native form identifier.
	 * @return array<string,string> Descriptor attributes, or empty for disabled scopes.
	 */
	public function attributes( string $provider, string $form_id ): array {
		$intent = $this->token->intent( $provider, $form_id );
		if ( ! $this->settings->enabled( $provider ) || '' === $intent ) {
			return array();
		}
		wp_enqueue_script(
			'rktsky-antispam',
			plugins_url( 'assets/protection.js', RKTSKY_ANTISPAM_FILE ),
			array(),
			RKTSKY_ANTISPAM_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		return array(
			'data-rk-antispam-provider' => $provider,
			'data-rk-antispam-form'     => $form_id,
			'data-rk-antispam-intent'   => $intent,
			'data-rk-antispam-endpoint' => rest_url( 'rktsky-antispam/v1/challenge' ),
		);
	}
}
