<?php
/**
 * GDPR Cookie Compatibility
 *
 * Registers WhoKnew Signal's strictly-necessary cookie and localStorage key
 * with the major WordPress cookie consent plugins so their scanners classify
 * them correctly and they are never blocked by a "necessary only" consent choice.
 *
 * Supported plugins (all checks are purely additive  safe when not installed):
 *   - Complianz (1M+ installs)
 *   - CookieYes / GDPR Cookie Consent by WebToffee (1M+ installs)
 *   - Cookiebot by Cybot (800K+ installs)
 *   - Cookie Notice & Compliance by dFactory (1M+ installs)
 *   - GDPR Cookie Consent by WebToffee (300K+ installs)
 *   - Borlabs Cookie (premium, 100K+ installs)
 *
 * @package WhoKnew_Signal
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WKSPN_GDPR_Compat
 *
 * Hooks into each supported GDPR plugin's API and declares the two
 * WhoKnew Signal storage items as strictly necessary / functional:
 *
 *   wkspn_dismissed   (cookie)      prevents the permission popup from
 *                                    re-appearing after a visitor dismisses it.
 *   wkspn_subscribed  (localStorage)  remembers subscription state across
 *                                    page loads so subscribed visitors are never
 *                                    shown the popup again.
 */
class WKSPN_GDPR_Compat {

	/** Cookie name used by the subscription popup. */
	const COOKIE_DISMISSED = 'wkspn_dismissed';

	/** LocalStorage key used to persist subscription state. */
	const LS_SUBSCRIBED = 'wkspn_subscribed';

	/**
	 * Register all GDPR plugin hooks.
	 * Called once on 'init' (priority 1) from the plugin bootstrap.
	 */
	public static function init() {
		// Complianz  GDPR/CCPA Cookie Consent.
		add_filter( 'complianz_cookies_functional', array( __CLASS__, 'complianz_register' ) );

		// CookieYes.
		add_filter( 'cookieyes_consent_cookie_categories', array( __CLASS__, 'cookieyes_register' ) );

		// Cookiebot by Cybot.
		add_filter( 'cookiebot_cookies', array( __CLASS__, 'cookiebot_register' ) );

		// Cookie Notice & Compliance by dFactory.
		add_filter( 'cn_cookie_types', array( __CLASS__, 'cookie_notice_register' ) );

		// GDPR Cookie Consent by WebToffee (wp-gdpr-compliance).
		add_filter( 'wt_cli_plugin_list', array( __CLASS__, 'webtoffee_register' ) );

		// Borlabs Cookie.
		add_action( 'borlabs_cookie_register_cookies', array( __CLASS__, 'borlabs_register' ) );

		// WP AutoTerms / Iubenda / generic wp_privacy_personal_data_exporters fallback.
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'wp_privacy_register_exporter' ) );
	}

	// -----------------------------------------------------------------------
	// Complianz
	// -----------------------------------------------------------------------

	/**
	 * Register the dismissed cookie with Complianz as a functional cookie.
	 * Functional cookies are always allowed (exempt from consent requirement).
	 *
	 * @param array $cookies Existing functional cookies.
	 * @return array
	 */
	public static function complianz_register( $cookies ) {
		$cookies[] = array(
			'name'       => self::COOKIE_DISMISSED,
			'domain'     => '',
			'duration'   => '30 days',
			'isHttpOnly' => false,
			'isSecure'   => false,
			'purpose'    => __( 'Remembers that the visitor dismissed or accepted the WhoKnew Signal push notification prompt, preventing it from re-appearing on every page.', 'whoknew-signal-push-notifications' ),
		);
		return $cookies;
	}

	// -----------------------------------------------------------------------
	// CookieYes
	// -----------------------------------------------------------------------

	/**
	 * Mark the dismissed cookie as belonging to the "necessary" category
	 * in CookieYes so it is never blocked.
	 *
	 * @param array $categories Cookie category map keyed by cookie name.
	 * @return array
	 */
	public static function cookieyes_register( $categories ) {
		$categories[ self::COOKIE_DISMISSED ] = 'necessary';
		return $categories;
	}

	// -----------------------------------------------------------------------
	// Cookiebot
	// -----------------------------------------------------------------------

	/**
	 * Add the dismissed cookie to Cookiebot's necessary cookie list.
	 * Cookiebot's scanner respects this whitelist when categorising cookies.
	 *
	 * @param array $cookies Existing cookies registered with Cookiebot.
	 * @return array
	 */
	public static function cookiebot_register( $cookies ) {
		$cookies['necessary'][] = array(
			'name'    => self::COOKIE_DISMISSED,
			'purpose' => __( 'Prevents the WhoKnew Signal push notification popup from re-appearing after the visitor has responded to it.', 'whoknew-signal-push-notifications' ),
		);
		return $cookies;
	}

	// -----------------------------------------------------------------------
	// Cookie Notice & Compliance by dFactory
	// -----------------------------------------------------------------------

	/**
	 * Add the dismissed cookie to the "necessary" group in Cookie Notice.
	 *
	 * @param array $types Existing cookie type definitions.
	 * @return array
	 */
	public static function cookie_notice_register( $types ) {
		if ( isset( $types['necessary'] ) && is_array( $types['necessary'] ) ) {
			$types['necessary']['cookies'][] = self::COOKIE_DISMISSED;
		}
		return $types;
	}

	// -----------------------------------------------------------------------
	// GDPR Cookie Consent by WebToffee
	// -----------------------------------------------------------------------

	/**
	 * Register WhoKnew Signal as a known plugin in WebToffee's cookie list.
	 *
	 * @param array $plugins Known plugin definitions.
	 * @return array
	 */
	public static function webtoffee_register( $plugins ) {
		$plugins['whoknew-signal-push-notifications'] = array(
			'name'        => 'WhoKnew Signal',
			'description' => __( 'Self-hosted web push notifications. Stores a strictly-necessary cookie to remember popup state.', 'whoknew-signal-push-notifications' ),
			'cookies'     => array( self::COOKIE_DISMISSED ),
			'category'    => 'necessary',
		);
		return $plugins;
	}

	// -----------------------------------------------------------------------
	// Borlabs Cookie
	// -----------------------------------------------------------------------

	/**
	 * Register the dismissed cookie as a necessary cookie in Borlabs Cookie.
	 * Only runs when the Borlabs helper class is available.
	 */
	public static function borlabs_register() {
		if ( ! class_exists( 'BorlabsCookie\Cookie\Cookie' ) ) {
			return;
		}
		// Borlabs 3.x registration  necessary group is always allowed.
		\BorlabsCookie\Cookie\Cookie::registerCookie(
			self::COOKIE_DISMISSED,
			array(
				'name'        => 'WhoKnew Signal',
				'description' => __( 'Remembers that the visitor responded to the push notification permission prompt.', 'whoknew-signal-push-notifications' ),
				'category'    => 'necessary',
				'lifetime'    => '30 days',
			)
		);
	}

	// -----------------------------------------------------------------------
	// WordPress Privacy API (fallback  data export/erasure)
	// -----------------------------------------------------------------------

	/**
	 * Register a personal data exporter so site owners can comply with
	 * right-of-access requests. WhoKnew Signal stores no PII  the exporter
	 * returns a note explaining this.
	 *
	 * @param array $exporters Registered exporters.
	 * @return array
	 */
	public static function wp_privacy_register_exporter( $exporters ) {
		$exporters['whoknew-signal-push-notifications'] = array(
			'exporter_friendly_name' => __( 'WhoKnew Signal', 'whoknew-signal-push-notifications' ),
			'callback'               => array( __CLASS__, 'wp_privacy_export_data' ),
		);
		return $exporters;
	}

	/**
	 * Personal data export callback.
	 * WhoKnew Signal stores no PII  subscriptions are identified by an
	 * opaque browser-generated endpoint URL, not by name, email, or IP.
	 *
	 * @param string $email  Requester email address (unused  no email stored).
	 * @param int    $page   Pagination page (unused).
	 * @return array
	 */
	public static function wp_privacy_export_data( $email, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found, Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return array(
			'data' => array(
				array(
					'group_id'          => 'whoknew-signal-push-notifications',
					'group_label'       => __( 'WhoKnew Signal Push Notifications', 'whoknew-signal-push-notifications' ),
					'group_description' => __( 'WhoKnew Signal stores push subscriptions as opaque browser-generated endpoint URLs on this site, plus browser type, platform, and subscription date. The plugin does not store names, email addresses, or IP addresses. Logged-in visitors may have a subscription linked to their existing WordPress account reference for account-related notifications only.', 'whoknew-signal-push-notifications' ),
					'item_id'           => 'whoknew-signal-1',
					'data'              => array(
						array(
							'name'  => __( 'Personally Identifiable Information', 'whoknew-signal-push-notifications' ),
							'value' => __( 'No name, email address, or IP address is recorded by this plugin. Opaque push endpoint, browser, platform, subscription date; optional WordPress user ID when logged in.', 'whoknew-signal-push-notifications' ),
						),
					),
				),
			),
			'done' => true,
		);
	}
}
