<?php
/**
 * Registers plugin administration, settings, and authorized review actions.
 *
 * @package RktskyAntispam
 * @since 0.1.0
 */

namespace Rktsky\Antispam;

defined( 'ABSPATH' ) || exit;

/**
 * Prepares the administrator view without changing other WordPress screens.
 *
 * @since 0.1.0
 */
final class Admin {

	/**
	 * Validated site settings.
	 *
	 * @since 0.1.0
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Aggregate statistics repository.
	 *
	 * @since 0.1.0
	 * @var Store
	 */
	private Store $store;

	/**
	 * Optional-content quarantine repository; access is restricted by this controller.
	 *
	 * @since 0.2.0
	 * @var Quarantine|null
	 */
	private ?Quarantine $quarantine;

	/**
	 * Reviewed-outcome metrics; absent only during a staged bootstrap.
	 *
	 * @since 0.2.0
	 * @var Feedback|null
	 */
	private ?Feedback $feedback;

	/**
	 * Shared destination descriptions for integration setup and spam review.
	 *
	 * @since 0.5.0
	 * @var SpamHandling
	 */
	private SpamHandling $spam_handling;

	/**
	 * Screen hook returned by WordPress.
	 *
	 * @since 0.1.0
	 * @var string
	 */
	private string $screen_hook = '';

	/**
	 * Receives the services needed by the settings screen.
	 *
	 * @since 0.1.0
	 * @since 0.2.0 Accepts the encrypted quarantine and reviewed-outcome services.
	 * @since 0.5.0 Shares review destinations with contextual provider notices.
	 * @param Settings          $settings Site settings service.
	 * @param Store             $store Aggregate statistics repository.
	 * @param Quarantine|null   $quarantine Local rejected-submission repository; null keeps the overview available during bootstrap.
	 * @param Feedback|null     $feedback Reviewed-outcome service, without submission content.
	 * @param SpamHandling|null $spam_handling Shared presentation service; defaults to the current retention policy.
	 * @return void
	 */
	public function __construct( Settings $settings, Store $store, ?Quarantine $quarantine = null, ?Feedback $feedback = null, ?SpamHandling $spam_handling = null ) {
		$this->settings      = $settings;
		$this->store         = $store;
		$this->quarantine    = $quarantine;
		$this->feedback      = $feedback;
		$this->spam_handling = $spam_handling ?? new SpamHandling( $settings, $quarantine );
	}

	/**
	 * Attaches administrator hooks without enqueuing public-facing assets.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_rktsky_antispam_clear', array( $this, 'clear' ) );
		add_action( 'admin_post_rktsky_antispam_quarantine_delete', array( $this, 'delete_quarantine' ) );
		add_action( 'admin_post_rktsky_antispam_review', array( $this, 'review' ) );
		add_action( 'admin_post_rktsky_antispam_classify_delivered', array( $this, 'classify_delivered' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RKTSKY_ANTISPAM_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds one settings submenu so the plugin does not take over the dashboard.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function menu(): void {
		$this->screen_hook = (string) add_options_page(
			__( 'Rocketsky Antispam', 'rocketsky-antispam' ),
			__( 'Rocketsky Antispam', 'rocketsky-antispam' ),
			'manage_options',
			'rocketsky-antispam',
			array( $this, 'render' )
		);
	}

	/**
	 * Loads the local stylesheet only on the plugin settings screen.
	 *
	 * @since 0.1.0
	 * @param string $hook Current WordPress administration screen hook.
	 * @return void
	 */
	public function assets( string $hook ): void {
		if ( '' === $this->screen_hook || $hook !== $this->screen_hook ) {
			return;
		}
		wp_enqueue_style( 'rktsky-antispam-admin', plugins_url( 'assets/admin.css', RKTSKY_ANTISPAM_FILE ), array(), RKTSKY_ANTISPAM_VERSION );
		wp_enqueue_script(
			'rktsky-antispam-admin',
			plugins_url( 'assets/admin.js', RKTSKY_ANTISPAM_FILE ),
			array(),
			RKTSKY_ANTISPAM_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Adds a direct settings link within the plugin's existing action row.
	 *
	 * @since 0.1.0
	 * @param string[] $links Existing plugin action links.
	 * @return string[] Existing links with the local settings link prepended.
	 */
	public function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=rocketsky-antispam&tab=settings' ) ) . '">' . esc_html__( 'Settings', 'rocketsky-antispam' ) . '</a>' );
		return $links;
	}

	/**
	 * Renders one task-specific screen after checking administrator access.
	 *
	 * Configuration screens do not query activity or retained submissions. Only
	 * fixed template names are selected; query input never becomes an include path.
	 * The shared Settings API merges omitted fields, keeping each form independent.
	 *
	 * @since 0.1.0
	 * @since 0.4.0 Separates monitoring, integrations, rules, review and site settings.
	 * @since 0.5.2 Shows effective quarantine availability without changing saved choices.
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options       = $this->settings->all();
		$tabs          = array(
			'overview'     => __( 'Overview', 'rocketsky-antispam' ),
			'integrations' => __( 'Integrations', 'rocketsky-antispam' ),
			'rules'        => __( 'Filter rules', 'rocketsky-antispam' ),
			'quarantine'   => __( 'Review spam', 'rocketsky-antispam' ),
			'settings'     => __( 'Settings', 'rocketsky-antispam' ),
		);
		$requested_tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only allowlisted navigation.
		$tab           = isset( $tabs[ $requested_tab ] ) ? $requested_tab : 'overview';
		$base_url      = admin_url( 'options-general.php?page=rocketsky-antispam' );
		$view_urls     = array();
		foreach ( array_keys( $tabs ) as $view ) {
			$view_urls[ $view ] = add_query_arg( 'tab', $view, $base_url );
		}
		$privacy_mode  = ! empty( $options['privacy_mode'] );
		$privacy_url   = admin_url( 'options-privacy.php' );
		$clear_url     = admin_url( 'admin-post.php' );
		$spam_handling = $this->spam_handling;
		if ( 'settings' === $tab ) {
			$notification_address = get_option( 'admin_email', '' );
			require dirname( RKTSKY_ANTISPAM_FILE ) . '/templates/settings.php';
			return;
		}
		if ( 'rules' === $tab ) {
			$rule_lists = array();
			foreach ( array( 'spam_keywords', 'spam_patterns', 'countries', 'trusted_proxies' ) as $key ) {
				$value              = $options[ $key ] ?? '';
				$rule_lists[ $key ] = is_array( $value ) ? implode( 'countries' === $key ? ', ' : "\n", $value ) : (string) $value;
			}
			$languages         = array(
				'de' => __( 'German', 'rocketsky-antispam' ),
				'en' => __( 'English', 'rocketsky-antispam' ),
				'fr' => __( 'French', 'rocketsky-antispam' ),
				'it' => __( 'Italian', 'rocketsky-antispam' ),
				'es' => __( 'Spanish', 'rocketsky-antispam' ),
				'nl' => __( 'Dutch', 'rocketsky-antispam' ),
				'pt' => __( 'Portuguese', 'rocketsky-antispam' ),
			);
			$country_available = class_exists( Country::class ) && ( new Country( $this->settings ) )->available();
			require dirname( RKTSKY_ANTISPAM_FILE ) . '/templates/rules.php';
			return;
		}
		$quarantine_enabled     = null !== $this->quarantine && $this->quarantine->enabled();
		$quarantine_unavailable = ! $privacy_mode && ! empty( $options['quarantine_enabled'] ) && ( null === $this->quarantine || ! $this->quarantine->encryption_ready() );
		$quarantine_status      = $quarantine_enabled ? __( 'Quarantine is on', 'rocketsky-antispam' ) : ( $quarantine_unavailable ? __( 'Encryption unavailable', 'rocketsky-antispam' ) : __( 'Quarantine is off', 'rocketsky-antispam' ) );
		$reason_labels          = $this->reason_labels();
		if ( 'quarantine' === $tab ) {
			if ( null === $this->quarantine ) {
				wp_die( esc_html__( 'Quarantine storage is unavailable.', 'rocketsky-antispam' ), '', array( 'response' => 503 ) );
			}
			$entry_id        = $this->query_id( 'entry' );
			$entry           = $entry_id > 0 ? $this->quarantine->read( $entry_id ) : null;
			$review_status   = $entry && $this->feedback ? $this->feedback->status( 'quarantine', (string) $entry_id ) : null;
			$listing         = $entry_id > 0 ? array() : $this->quarantine->listing( max( 1, $this->query_id( 'paged' ) ) );
			$provider_labels = Providers::labels();
			$quarantine_url  = $view_urls['quarantine'];
			$delete_url      = $clear_url;
			require dirname( RKTSKY_ANTISPAM_FILE ) . '/templates/quarantine.php';
			return;
		}
		$model             = $this->integration_model( $options );
		$integrations      = $model['integrations'];
		$available_groups  = $model['available_groups'];
		$missing_providers = $model['missing_providers'];
		$active_count      = $model['active_count'];
		if ( 'integrations' === $tab ) {
			$hidden_notices       = ContextNotices::has_hidden();
			$notice_restore_url   = admin_url( 'admin-post.php' );
			$notice_restore_nonce = ContextNotices::restore_nonce_action();
			require dirname( RKTSKY_ANTISPAM_FILE ) . '/templates/integrations.php';
			return;
		}
		$timestamp            = time();
		$summary              = $this->store->summary( 7, $timestamp );
		$statistics_available = $this->store->statistics_available();
		$checked_count        = (int) $summary['accepted'] + (int) $summary['blocked'];
		$rejection_rate       = $checked_count > 0 ? (int) $summary['blocked'] / $checked_count : null;
		$blocked_comments     = $this->store->blocked_comments();
		$indexed              = array_column( $summary['daily'], null, 'day' );
		$days                 = array();
		$calendar             = Dates::calendar();
		$history              = $this->store->history( $timestamp );
		foreach ( Dates::days( 7, $timestamp ) as $date ) {
			$day          = $date['day'];
			$row          = $indexed[ $day ] ?? array(
				'day'      => $day,
				'accepted' => 0,
				'blocked'  => 0,
			);
			$row['label'] = $date['label'];
			$days[]       = $row;
		}
		$quality = $this->feedback ? $this->feedback->metrics() : array(
			'tp'          => 0,
			'fp'          => 0,
			'fn'          => 0,
			'tn'          => 0,
			'reviewed'    => 0,
			'pending'     => 0,
			'precision'   => null,
			'recall'      => null,
			'accuracy'    => null,
			'period_days' => 90,
		);
		require dirname( RKTSKY_ANTISPAM_FILE ) . '/templates/overview.php';
	}

	/**
	 * Prepares provider states without inspecting form contents or counting forms.
	 *
	 * Missing providers keep their saved choice but cannot appear active. Their
	 * controls remain inside a native disclosure on the integrations screen.
	 *
	 * @since 0.4.0
	 * @param array<string,mixed> $options Validated per-site configuration.
	 * @return array{integrations:array,available_groups:array,missing_providers:array,active_count:int} Presentation-only provider states.
	 */
	private function integration_model( array $options ): array {
		$detected     = Integrations::detected();
		$labels       = Providers::labels();
		$integrations = array(
			'comments'        => array(
				'detail' => __( 'Protects WordPress comments. Configure pingbacks and trackbacks below.', 'rocketsky-antispam' ),
				'mark'   => 'W',
			),
			'registration'    => array(
				'detail' => __( 'Checks WordPress registration before an account is created. Rocketsky Antispam does not store account fields.', 'rocketsky-antispam' ),
				'mark'   => 'W',
			),
			'cf7'             => array(
				'detail' => __( 'Checks Contact Form 7 submissions for spam.', 'rocketsky-antispam' ),
				'mark'   => 'C7',
			),
			'gravityforms'    => array(
				'detail' => __( 'Checks submissions while keeping Gravity Forms validation and spam handling.', 'rocketsky-antispam' ),
				'mark'   => 'G',
			),
			'wpforms'         => array(
				'detail' => __( 'Checks submissions for spam and keeps the form plugin\'s own validation.', 'rocketsky-antispam' ),
				'mark'   => 'WP',
			),
			'formidable'      => array(
				'detail' => __( 'Checks submissions for spam and keeps the form plugin\'s own validation.', 'rocketsky-antispam' ),
				'mark'   => 'F',
			),
			'fluentforms'     => array(
				'detail' => __( 'Checks submissions for spam and keeps the form plugin\'s own validation.', 'rocketsky-antispam' ),
				'mark'   => 'FF',
			),
			'wsform'          => array(
				'detail' => __( 'Checks submissions for spam and keeps the form plugin\'s own validation.', 'rocketsky-antispam' ),
				'mark'   => 'WS',
			),
			'elementor'       => array(
				'detail' => __( 'Checks forms built with Elementor Pro.', 'rocketsky-antispam' ),
				'mark'   => 'E',
			),
			'divi'            => array(
				'detail' => __( 'Uses token and hidden field checks for Divi 4 and 5 contact forms.', 'rocketsky-antispam' ),
				'mark'   => 'D',
			),
			'wc_checkout'     => array(
				'detail' => __( 'Checks classic and block checkout before payment. Order and payment fields are excluded from content filters and quarantine.', 'rocketsky-antispam' ),
				'mark'   => 'WC',
			),
			'wc_registration' => array(
				'detail' => __( 'Protects registration on My Account. Registration during checkout is covered by checkout protection.', 'rocketsky-antispam' ),
				'mark'   => 'WC',
			),
		);
		foreach ( $integrations as $provider => &$integration ) {
			$integration['name'] = $labels[ $provider ];
		}
		unset( $integration );
		$integration_groups = array(
			array(
				'label'     => 'WordPress',
				'providers' => array( 'comments', 'registration' ),
			),
			array(
				'label'     => __( 'Form plugins', 'rocketsky-antispam' ),
				'providers' => array( 'cf7', 'gravityforms', 'wpforms', 'formidable', 'fluentforms', 'wsform' ),
			),
			array(
				'label'     => __( 'Page builders', 'rocketsky-antispam' ),
				'providers' => array( 'elementor', 'divi' ),
			),
			array(
				'label'     => 'WooCommerce',
				'providers' => array( 'wc_checkout', 'wc_registration' ),
			),
		);
		$active_count       = 0;
		foreach ( $integrations as $provider => $integration ) {
			if ( ! empty( $detected[ $provider ] ) && ! empty( $options[ $provider ] ) ) {
				++$active_count;
			}
		}
		$available_groups  = array();
		$missing_providers = array();
		foreach ( $integration_groups as $group ) {
			$available = array();
			foreach ( $group['providers'] as $provider ) {
				if ( ! empty( $detected[ $provider ] ) ) {
					$available[] = $provider;
				} else {
					$missing_providers[] = $provider;
				}
				$integrations[ $provider ]['available']  = ! empty( $detected[ $provider ] );
				$integrations[ $provider ]['configured'] = ! empty( $options[ $provider ] );
			}
			if ( ! empty( $available ) ) {
				$available_groups[] = array(
					'label'     => $group['label'],
					'providers' => $available,
				);
			}
		}
		return array(
			'integrations'      => $integrations,
			'available_groups'  => $available_groups,
			'missing_providers' => $missing_providers,
			'active_count'      => $active_count,
		);
	}

	/**
	 * Provides the same fixed reason labels on aggregate and quarantine screens.
	 *
	 * @since 0.2.0
	 * @return array<string,string> Fixed translated reason labels.
	 */
	private function reason_labels(): array {
		return array(
			'honeypot'      => __( 'Hidden field filled', 'rocketsky-antispam' ),
			'missing'       => __( 'Missing protection token', 'rocketsky-antispam' ),
			'invalid'       => __( 'Invalid protection token', 'rocketsky-antispam' ),
			'expired'       => __( 'Expired protection token', 'rocketsky-antispam' ),
			'replay'        => __( 'Token already used', 'rocketsky-antispam' ),
			'too_fast'      => __( 'Submitted too quickly', 'rocketsky-antispam' ),
			'pingback'      => __( 'Trackback or pingback', 'rocketsky-antispam' ),
			'storage'       => __( 'Verification storage unavailable', 'rocketsky-antispam' ),
			'malformed'     => __( 'Malformed protection fields', 'rocketsky-antispam' ),
			'context'       => __( 'Form does not match token', 'rocketsky-antispam' ),
			'rest'          => __( 'Unprotected comment request', 'rocketsky-antispam' ),
			'name_link'     => __( 'Repeated link in name', 'rocketsky-antispam' ),
			'keyword'       => __( 'Blocked keyword', 'rocketsky-antispam' ),
			'bbcode'        => __( 'BBCode link markup', 'rocketsky-antispam' ),
			'pattern'       => __( 'Matched content pattern', 'rocketsky-antispam' ),
			'pattern_limit' => __( 'Content rule processing limit', 'rocketsky-antispam' ),
			'native_spam'   => __( 'Form plugin\'s spam check', 'rocketsky-antispam' ),
			'language'      => __( 'Language filter', 'rocketsky-antispam' ),
			'country'       => __( 'Country filter', 'rocketsky-antispam' ),
		);
	}

	/**
	 * Reads a bounded decimal identifier for authorized read-only view navigation.
	 *
	 * @since 0.2.0
	 * @param string $name Allowlisted query key supplied by this controller.
	 * @return int Nonnegative bounded identifier, or zero for malformed input.
	 */
	private function query_id( string $name ): int {
		$value = isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Authorized read-only pagination and record lookup.
		return preg_match( '/^[0-9]{1,9}$/D', $value ) ? (int) $value : 0;
	}

	/**
	 * Deletes one quarantined entry after a POST, capability and record-bound nonce check.
	 *
	 * Deletion never resubmits content or changes native provider records. Missing
	 * records are reported without rendering any submitted field values.
	 *
	 * @since 0.2.0
	 * @return void
	 */
	public function delete_quarantine(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'rocketsky-antispam' ), '', array( 'response' => 403 ) );
		}
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			wp_die( esc_html__( 'This action requires a form submission.', 'rocketsky-antispam' ), '', array( 'response' => 405 ) );
		}
		$entry_id = isset( $_POST['entry'] ) && is_string( $_POST['entry'] ) ? sanitize_text_field( wp_unslash( $_POST['entry'] ) ) : '';
		if ( ! preg_match( '/^[1-9][0-9]{0,8}$/D', $entry_id ) ) {
			wp_die( esc_html__( 'The quarantine record is unavailable.', 'rocketsky-antispam' ), '', array( 'response' => 400 ) );
		}
		check_admin_referer( 'rktsky_antispam_quarantine_delete_' . $entry_id );
		if ( null === $this->quarantine ) {
			wp_die( esc_html__( 'Quarantine storage is unavailable.', 'rocketsky-antispam' ), '', array( 'response' => 503 ) );
		}
		$deleted = $this->quarantine->delete( (int) $entry_id );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => 'rocketsky-antispam',
					'tab'            => 'quarantine',
					'record-deleted' => $deleted ? '1' : '0',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Records one explicit assessment of an unexpired, already tracked quarantine item.
	 *
	 * This POST changes reviewed-outcome counts only. It never publishes a comment,
	 * resends a form, or creates tracking evidence for an untracked old record.
	 *
	 * @since 0.2.0
	 * @return void
	 */
	public function review(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'rocketsky-antispam' ), '', array( 'response' => 403 ) );
		}
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			wp_die( esc_html__( 'This action requires a form submission.', 'rocketsky-antispam' ), '', array( 'response' => 405 ) );
		}
		$entry_id   = isset( $_POST['entry'] ) && is_string( $_POST['entry'] ) ? sanitize_text_field( wp_unslash( $_POST['entry'] ) ) : '';
		$assessment = isset( $_POST['assessment'] ) && is_string( $_POST['assessment'] ) ? sanitize_key( wp_unslash( $_POST['assessment'] ) ) : '';
		if ( ! preg_match( '/^[1-9][0-9]{0,8}$/D', $entry_id ) || ! in_array( $assessment, array( 'spam', 'normal' ), true ) ) {
			wp_die( esc_html__( 'The quarantine record is unavailable.', 'rocketsky-antispam' ), '', array( 'response' => 400 ) );
		}
		check_admin_referer( 'rktsky_antispam_review_' . $entry_id );
		$entry    = $this->quarantine ? $this->quarantine->read( (int) $entry_id ) : null;
		$reviewed = null !== $entry && $this->feedback && $this->feedback->review( 'quarantine', $entry_id, 'spam' === $assessment );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => 'rocketsky-antispam',
					'tab'            => 'quarantine',
					'entry'          => $entry_id,
					'review-updated' => $reviewed ? '1' : '0',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Classifies one delivered submission or forgets its opaque stable reference.
	 *
	 * Only the feedback service receives this bounded reference, stores its keyed
	 * digest and enforces duplicate handling. Forgetting detaches reviewed metadata
	 * without deleting provider entries. No reference or message is echoed.
	 *
	 * @since 0.2.0
	 * @return void
	 */
	public function classify_delivered(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'rocketsky-antispam' ), '', array( 'response' => 403 ) );
		}
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			wp_die( esc_html__( 'This action requires a form submission.', 'rocketsky-antispam' ), '', array( 'response' => 405 ) );
		}
		check_admin_referer( 'rktsky_antispam_classify_delivered' );
		$provider   = isset( $_POST['provider'] ) && is_string( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : '';
		$reference  = isset( $_POST['reference'] ) && is_string( $_POST['reference'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['reference'] ) ) ) : '';
		$assessment = isset( $_POST['assessment'] ) && is_string( $_POST['assessment'] ) ? sanitize_key( wp_unslash( $_POST['assessment'] ) ) : '';
		$valid      = in_array( $provider, Providers::ids(), true ) && '' !== $reference && strlen( $reference ) <= 128 && in_array( $assessment, array( 'spam', 'normal', 'forget' ), true );
		$recorded   = false;
		if ( $valid && $this->feedback ) {
			$recorded = 'forget' === $assessment ? $this->feedback->forget_manual( $provider, $reference ) : $this->feedback->report_delivered( $provider, $reference, 'spam' === $assessment );
		}
		$notice = $recorded && 'forget' === $assessment ? 'reference-forgotten' : 'classification-saved';
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => 'rocketsky-antispam',
					'tab'   => 'quarantine',
					$notice => $recorded ? '1' : '0',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Clears anonymous activity counters after a capability and POST nonce check.
	 *
	 * Replay protection remains the repository's responsibility and must survive
	 * this action. A redirect prevents refresh from repeating the POST.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public function clear(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'rocketsky-antispam' ), '', array( 'response' => 403 ) );
		}
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			wp_die( esc_html__( 'This action requires a form submission.', 'rocketsky-antispam' ), '', array( 'response' => 405 ) );
		}
		check_admin_referer( 'rktsky_antispam_clear' );
		$this->store->clear();
		wp_safe_redirect( admin_url( 'options-general.php?page=rocketsky-antispam&tab=settings&statistics-cleared=1' ) );
		exit;
	}
}
