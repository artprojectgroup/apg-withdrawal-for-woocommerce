<?php
/**
 * Common helper functions for the APG Withdrawal for WooCommerce plugin.
 *
 * @package APG_Withdrawal_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

global $apg_withdrawal;

/**
 * Static plugin data used in the admin area.
 *
 * @var array{
 *   plugin:string,
 *   plugin_uri:string,
 *   donacion:string,
 *   soporte:string,
 *   plugin_url:string,
 *   ajustes:string,
 *   puntuacion:string
 * }
 */
/* Devuelve la direccion de la web en el idioma de quien mira la pantalla. Se resuelve al usarla y
nunca al cargar el plugin, porque hasta que WordPress no identifica al usuario no se sabe su idioma. */
function apg_withdrawal_enlace( $clave ) {
	global $apg_withdrawal;

	if ( ! isset( $apg_withdrawal['enlaces'][ $clave ] ) ) {
		return '';
	}

	$par = $apg_withdrawal['enlaces'][ $clave ];

	return ( 0 === strpos( get_user_locale(), 'es' ) ) ? $par[0] : $par[1];
}

$apg_withdrawal = array(
	'plugin'     => 'APG Withdrawal for WooCommerce',
	'plugin_uri' => 'apg-withdrawal-for-woocommerce',
	//Cada direccion de la web, en espanol y en ingles.
	'enlaces' => array(
		'web' => array( 'https://artprojectgroup.es/', 'https://artprojectgroup.com/' ),
		'plugin_url' => array( 'https://artprojectgroup.es/plugins-para-woocommerce/apg-desistimiento-para-woocommerce', 'https://artprojectgroup.com/woocommerce-plugins/apg-withdrawal-for-woocommerce' ),
		'donacion' => array( 'https://artprojectgroup.es/tienda/donacion', 'https://artprojectgroup.com/shop/donation' ),
		'soporte' => array( 'https://artprojectgroup.es/tienda/soporte-tecnico', 'https://artprojectgroup.com/shop/technical-support' ),
		'documentacion' => array( 'https://artprojectgroup.es/documentacion/apg-desistimiento-para-woocommerce', 'https://artprojectgroup.com/documentation/apg-withdrawal-for-woocommerce' ),
		),
	'ajustes'    => 'admin.php?page=apg-withdrawal-for-woocommerce',
	'puntuacion' => 'https://www.wordpress.org/support/view/plugin-reviews/apg-withdrawal-for-woocommerce',
);

/**
 * One-shot migration of legacy "Digital content waiver" settings to the 0.5.0
 * model. Runs once per installation, gated by the `apg_withdrawal_migrated_to_0_5`
 * option flag so re-activating the plugin does not re-run it. Mappings:
 *
 *   - mode `virtual`             → `digital`
 *   - mode `specific`            → `digital`, plus every category and product
 *                                  that was previously selected is marked with
 *                                  `_apg_withdrawal_type = digital` (preserving
 *                                  the prior behaviour at product level via the
 *                                  Phase 1.1 category-inheritance helper).
 *
 * After the mapping, the two now-unused arrays `digital_waiver_categories` and
 * `digital_waiver_products` are cleared inside the settings option.
 *
 * @return void
 */
function apg_withdrawal_maybe_migrate_settings_to_0_5() {
	if ( '1' === (string) get_option( 'apg_withdrawal_migrated_to_0_5', '0' ) ) {
		return;
	}

	$settings = get_option( 'apg_withdrawal_settings', array() );
	if ( ! is_array( $settings ) ) {
		update_option( 'apg_withdrawal_migrated_to_0_5', '1' );
		return;
	}

	$mode = isset( $settings['digital_waiver_mode'] ) ? (string) $settings['digital_waiver_mode'] : 'disabled';

	if ( 'virtual' === $mode ) {
		$settings['digital_waiver_mode'] = 'digital';
	} elseif ( 'specific' === $mode ) {
		$category_ids = isset( $settings['digital_waiver_categories'] ) && is_array( $settings['digital_waiver_categories'] )
			? array_map( 'absint', $settings['digital_waiver_categories'] )
			: array();
		$product_ids = isset( $settings['digital_waiver_products'] ) && is_array( $settings['digital_waiver_products'] )
			? array_map( 'absint', $settings['digital_waiver_products'] )
			: array();

		foreach ( $category_ids as $term_id ) {
			if ( ! $term_id ) {
				continue;
			}
			$existing = (string) get_term_meta( $term_id, '_apg_withdrawal_type', true );
			if ( '' === $existing || 'allowed' === $existing ) {
				update_term_meta( $term_id, '_apg_withdrawal_type', 'digital' );
			}
		}

		foreach ( $product_ids as $product_id ) {
			if ( ! $product_id ) {
				continue;
			}
			$existing = (string) get_post_meta( $product_id, '_apg_withdrawal_type', true );
			if ( '' === $existing || 'allowed' === $existing ) {
				update_post_meta( $product_id, '_apg_withdrawal_type', 'digital' );
			}
		}

		$settings['digital_waiver_mode']       = 'digital';
		$settings['digital_waiver_categories'] = array();
		$settings['digital_waiver_products']   = array();
	}

	update_option( 'apg_withdrawal_settings', $settings );
	update_option( 'apg_withdrawal_migrated_to_0_5', '1' );
}
add_action( 'init', 'apg_withdrawal_maybe_migrate_settings_to_0_5', 5 );

/**
 * Replaces the literal English plugin name in the global $apg_withdrawal array with
 * its translated counterpart once WordPress has fired `init`. Translating at array
 * initialization time would trigger `_load_textdomain_just_in_time` before the
 * domain is registered, which WordPress 6.7+ flags as a "too early" notice. All
 * call sites that read `$apg_withdrawal['plugin']` run on admin pages, filters
 * (`plugin_row_meta`, `plugin_action_links_*`) or enqueue callbacks fired after
 * `init`, so by the time they read the value it is already translated.
 *
 * @return void
 */
function apg_withdrawal_translate_plugin_name() {
	global $apg_withdrawal;
	$apg_withdrawal['plugin'] = __( 'APG Withdrawal for WooCommerce', 'apg-withdrawal-for-woocommerce' );
}
add_action( 'init', 'apg_withdrawal_translate_plugin_name' );

/**
 * Reports whether WooCommerce's own order-withdrawal feature is switched on.
 *
 * WooCommerce 11.1 added a native withdrawal flow of its own, off by default,
 * under WooCommerce → Settings → Advanced → Features. Both can run at the same
 * time, and then the shop offers customers two different forms at two different
 * addresses, each keeping its own record and sending its own acknowledgement,
 * with nothing reconciling the two.
 *
 * @return bool True when the core feature is active.
 */
function apg_withdrawal_core_feature_is_enabled() {
	if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' )
		|| ! method_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil', 'feature_is_enabled' ) ) {
		return false;
	}

	try {
		return (bool) \Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled( 'order_withdrawal' );
	} catch ( \Throwable $error ) {
		// Older WooCommerce versions do not know the feature and throw; that is
		// simply an installation where nothing can overlap.
		return false;
	}
}

/**
 * Returns the URL of the WooCommerce screen where the native feature is turned
 * off, so the warning can send the merchant straight to it.
 *
 * @return string
 */
function apg_withdrawal_core_feature_settings_url() {
	return admin_url( 'admin.php?page=wc-settings&tab=advanced&section=features' );
}

/**
 * Prints the warning shown when both withdrawal flows are active at once.
 *
 * @return void
 */
function apg_withdrawal_print_core_feature_warning() {
	if ( ! apg_withdrawal_core_feature_is_enabled() ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p><strong><?php esc_html_e( "WooCommerce's own order withdrawal feature is switched on.", 'apg-withdrawal-for-woocommerce' ); ?></strong></p>
		<p><?php esc_html_e( 'Your customers can reach two different withdrawal forms, at two different addresses. Each one keeps its own record and sends its own acknowledgement, and neither knows about the other, so the same declaration can be registered twice and answered twice.', 'apg-withdrawal-for-woocommerce' ); ?></p>
		<p>
			<a href="<?php echo esc_url( apg_withdrawal_core_feature_settings_url() ); ?>" class="button">
				<?php esc_html_e( 'Turn off the WooCommerce feature', 'apg-withdrawal-for-woocommerce' ); ?>
			</a>
		</p>
	</div>
	<?php
}

/**
 * Shows the same warning on the WooCommerce screens outside the plugin's own
 * settings page, so a merchant who switches the core feature on finds out
 * without having to open this plugin.
 *
 * @return void
 */
function apg_withdrawal_core_feature_admin_notice() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ! $screen || ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	// The settings page prints it inline, above the form.
	if ( false !== strpos( (string) $screen->id, 'apg-withdrawal-for-woocommerce' ) ) {
		return;
	}

	if ( 'edit-apg_withdrawal' !== $screen->id && 'apg_withdrawal' !== $screen->id && 'woocommerce_page_wc-settings' !== $screen->id ) {
		return;
	}

	apg_withdrawal_print_core_feature_warning();
}
add_action( 'admin_notices', 'apg_withdrawal_core_feature_admin_notice' );

/**
 * Renders an admin notice indicating WooCommerce is required.
 *
 * @return void
 */
function apg_withdrawal_requiere_wc() {
	?>
	<div class="notice notice-error">
		<p><?php esc_html_e( 'APG Withdrawal for WooCommerce requires WooCommerce to be installed and active.', 'apg-withdrawal-for-woocommerce' ); ?></p>
	</div>
	<?php
}

/**
 * Returns the plugin settings merged with defaults.
 *
 * @return array Plugin settings array.
 */
function apg_withdrawal_get_settings() {
	$defaults = array(
		'notification_email' => '',
		'merchant_phone'     => '',
		'page_id'            => '0',
		'create_page'        => '1',
		'store_ip'           => '1',
		'store_user_agent'   => '1',
		'grace_days'         => '0',
		'withdrawal_days'    => '14',
		'deadline_source'    => 'completed',
		'button_text'        => __( 'Confirm withdrawal', 'apg-withdrawal-for-woocommerce' ),
		'order_status_map'   => array(
			'accepted'  => array(),
			'rejected'  => array(),
			'completed' => array(),
		),
		'email_on_status'    => array(
			'accepted'  => '0',
			'rejected'  => '1',
			'completed' => '1',
		),
		'digital_waiver_mode'             => 'disabled',
		'digital_waiver_categories'       => array(),
		'digital_waiver_products'         => array(),
		'digital_waiver_custom_label'     => '',
		'exclusion_notice_excluded'       => '',
		'exclusion_notice_digital'        => '',
		'exclusion_notice_personalized'   => '',
		'exclusion_notice_manual'         => '',
		'jurisdiction'                    => 'EU',
		'iban_field'                      => 'hidden',
		'guest_verification'              => '0',
		'order_status_on_request'         => '',
		// Article 23 of the proposed Digital Fairness Act. Off by default: it is
		// a proposal that applies around 2029, so an update must not put a new
		// function on anybody's shop without them asking for it.
		'termination_enabled'             => '0',
		'termination_page_id'             => '0',
		'termination_label'               => '',
		'holidays'                        => '',
	);

	return wp_parse_args( get_option( 'apg_withdrawal_settings', array() ), $defaults );
}

/**
 * Returns the address the shop's own notifications go to.
 *
 * Empty means nobody has chosen one, so the administration address answers,
 * read at send time. The default used to be resolved to `admin_email` and
 * written into the settings on activation, which froze on that day's value:
 * changing the address under Settings -> General moved nothing afterwards.
 *
 * @return string Notification address, never empty on a sane installation.
 */
function apg_withdrawal_get_notification_email() {
	$settings = apg_withdrawal_get_settings();
	$address  = isset( $settings['notification_email'] ) ? (string) $settings['notification_email'] : '';

	return is_email( $address ) ? $address : (string) get_option( 'admin_email' );
}

/**
 * Returns the admin URL of a request, for the notifications that announce it.
 *
 * `get_edit_post_link()` answers for the user looking, and the user looking is
 * the customer who just sent the form: it returns null, and the shop's own
 * notification arrived with no way of opening what it was announcing. The URL
 * is built directly instead. It grants nothing — whoever follows it still has
 * to be able to edit the request once WordPress asks.
 *
 * @param int $post_id Withdrawal request post ID.
 * @return string Admin URL, or empty string when there is no request.
 */
function apg_withdrawal_get_request_edit_url( $post_id ) {
	$post_id = absint( $post_id );

	if ( ! $post_id ) {
		return '';
	}

	return admin_url( 'post.php?post=' . $post_id . '&action=edit' );
}

/**
 * Returns the withdrawal form page ID from settings.
 *
 * @return int Page ID.
 */
function apg_withdrawal_get_page_id() {
	$settings = apg_withdrawal_get_settings();

	return absint( $settings['page_id'] );
}

/**
 * Decides whether a withdrawal-related label looks ambiguous from the point of
 * view of Article 11 bis of Directive 2011/83/EU (added by Directive 2023/2673),
 * which requires the wording of the online withdrawal function to make it
 * unambiguous to the consumer that they are exercising their right of withdrawal.
 *
 * A label is considered unambiguous when it contains any of the "passes" terms
 * (e.g. `withdraw`, `desistir`, `revocation`). Otherwise, if it contains any of
 * the "blacklist" terms (e.g. `contacto`, `gestionar`, `volver`) the function
 * returns true so callers can warn the merchant. Both lists are filterable so
 * additional languages or merchant-specific vocabulary can be supported without
 * editing the plugin source.
 *
 * Comparison is case-insensitive and accent-insensitive.
 *
 * @param string $label Label to evaluate.
 * @return bool True when the label looks ambiguous and should trigger a warning.
 */
function apg_withdrawal_label_is_ambiguous( $label ) {
	$label = trim( (string) $label );
	if ( '' === $label ) {
		return false;
	}

	$normalized = remove_accents( $label );
	$normalized = function_exists( 'mb_strtolower' ) ? mb_strtolower( $normalized, 'UTF-8' ) : strtolower( $normalized );

	/**
	 * Filters the list of normalised terms that make a withdrawal label
	 * unambiguous for the purposes of Article 11 bis. If the label contains
	 * any of these substrings the ambiguity check returns false (label is OK).
	 *
	 * @param string[] $terms Lowercase, accent-stripped terms.
	 */
	$passes = (array) apply_filters(
		'apg_withdrawal_label_unambiguous_terms',
		array( 'desistir', 'desistimiento', 'withdraw', 'withdrawal', 'retract', 'revocacion', 'revocation' )
	);

	foreach ( $passes as $term ) {
		$term = (string) $term;
		if ( '' !== $term && false !== strpos( $normalized, $term ) ) {
			return false;
		}
	}

	/**
	 * Filters the list of normalised terms whose presence in the label triggers
	 * the Article 11 bis ambiguity warning. Useful to add more bad terms in
	 * other languages or to relax false positives.
	 *
	 * @param string[] $terms Lowercase, accent-stripped terms.
	 */
	$blacklist = (array) apply_filters(
		'apg_withdrawal_label_ambiguous_terms',
		array( 'contactanos', 'contacto', 'contact us', 'contact', 'consultar', 'consulta', 'consult', 'gestionar', 'gestiona', 'manage', 'volver', 'back', 'ayuda', 'help', 'ver pedido', 'view order' )
	);

	foreach ( $blacklist as $term ) {
		$term = (string) $term;
		if ( '' !== $term && false !== strpos( $normalized, $term ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Returns the mapping of merchant-configurable setting strings to the names
 * under which they are registered with WPML / Polylang (and looked up later
 * by `apg_withdrawal_translate_setting_string()`). Centralised here so the
 * registration and the runtime lookup cannot drift apart.
 *
 * @return array<string,string> Map of setting key → registered string name.
 */
function apg_withdrawal_get_translatable_setting_names() {
	return array(
		'button_text'                   => 'Confirmation button text',
		'digital_waiver_custom_label'   => 'Digital waiver custom label',
		'exclusion_notice_excluded'     => 'Exclusion notice excluded',
		'exclusion_notice_digital'      => 'Exclusion notice digital',
		'exclusion_notice_personalized' => 'Exclusion notice personalized',
		'exclusion_notice_manual'       => 'Exclusion notice manual',
	);
}

/**
 * Registers the merchant-configurable settings strings with WPML / Polylang
 * via the `wpml_register_single_string` action (Polylang ships a compatibility
 * layer for the same hook). No-op when neither plugin is active. Strings whose
 * stored value is empty are skipped because the i18n default already kicks in.
 *
 * @return void
 */
function apg_withdrawal_register_translatable_strings() {
	if ( ! function_exists( 'apg_withdrawal_get_settings' ) ) {
		return;
	}

	$settings = apg_withdrawal_get_settings();
	$domain   = 'apg-withdrawal-for-woocommerce';

	foreach ( apg_withdrawal_get_translatable_setting_names() as $key => $name ) {
		$value = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
		if ( '' === $value ) {
			continue;
		}
		do_action( 'wpml_register_single_string', $domain, $name, $value ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party (WPML / Polylang) integration hook; not owned by this plugin.
	}
}
add_action( 'init', 'apg_withdrawal_register_translatable_strings', 20 );

/**
 * Returns the WPML / Polylang-translated version of a configurable setting
 * string. When no translation plugin is active, the `wpml_translate_single_string`
 * filter returns the original value unchanged.
 *
 * @param string $value Original (untranslated) string value.
 * @param string $name  Registered string name (see {@see apg_withdrawal_get_translatable_setting_names()}).
 * @return string
 */
function apg_withdrawal_translate_setting_string( $value, $name ) {
	return (string) apply_filters( 'wpml_translate_single_string', (string) $value, 'apg-withdrawal-for-woocommerce', (string) $name ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party (WPML / Polylang) integration hook; not owned by this plugin.
}

/**
 * Sanitises the configurable label of the final confirmation button. Wraps
 * `sanitize_text_field()` to add an Article 11 bis ambiguity check: when the
 * resulting label looks ambiguous (see {@see apg_withdrawal_label_is_ambiguous()})
 * a settings warning is registered so the merchant sees it on next page load.
 *
 * The merchant's choice is never overridden — autonomy is preserved — only
 * surfaced as advisory.
 *
 * @param string $value Raw value from the settings form.
 * @return string Sanitised label.
 */
function apg_withdrawal_sanitize_button_text( $value ) {
	$value = sanitize_text_field( $value );

	if ( function_exists( 'add_settings_error' ) && apg_withdrawal_label_is_ambiguous( $value ) ) {
		add_settings_error(
			'apg_withdrawal_settings',
			'apg_withdrawal_button_text_ambiguous',
			sprintf(
				/* translators: %s saved button label. */
				__( 'The confirmation button label "%s" looks ambiguous. Article 11a of Directive 2011/83/EU (added by Directive (EU) 2023/2673) requires the wording to make it clear to the consumer that they are exercising their right of withdrawal. Consider using "Confirm withdrawal" or an equivalent unambiguous wording in your language.', 'apg-withdrawal-for-woocommerce' ),
				$value
			),
			'warning'
		);
	}

	return $value;
}

/**
 * Returns the jurisdiction the plugin should behave as, as configured in
 * `Settings → Jurisdiction`. The value drives the legal wording surfaced to the
 * consumer and is the single extension point where a national transposition can
 * add requirements on top of the EU baseline without re-architecting the plugin.
 *
 * Spain transposed Directive (EU) 2023/2673 with Article 106 bis TRLGDCU,
 * added by Royal Decree-Law 44/2026 of 24 November (BOE-A-2026-24702) with
 * effect from 25 January 2027. That provision describes the same procedure the
 * plugin already implements, so `ES` still behaves exactly like `EU` except for
 * the statutory reference shown to the consumer, which cites the article from
 * the day it takes effect. Any national extra goes behind
 * `apg_withdrawal_jurisdiction_supports()` rather than being scattered across
 * the codebase.
 *
 * @return string Jurisdiction code, currently `EU` or `ES`.
 */
function apg_withdrawal_get_jurisdiction() {
	$settings     = apg_withdrawal_get_settings();
	$jurisdiction = isset( $settings['jurisdiction'] ) ? strtoupper( (string) $settings['jurisdiction'] ) : 'EU';

	if ( ! in_array( $jurisdiction, apg_withdrawal_get_jurisdictions(), true ) ) {
		$jurisdiction = 'EU';
	}

	/**
	 * Filters the effective jurisdiction. Useful for multi-store setups that
	 * resolve the jurisdiction from the customer's country instead of a single
	 * store-wide setting.
	 *
	 * @param string $jurisdiction Jurisdiction code resolved from settings.
	 */
	return (string) apply_filters( 'apg_withdrawal_jurisdiction', $jurisdiction );
}

/**
 * Returns the jurisdictions the plugin knows about, as code => label.
 *
 * @return array<string,string>
 */
function apg_withdrawal_get_jurisdictions() {
	return array(
		'EU' => __( 'European Union (baseline)', 'apg-withdrawal-for-woocommerce' ),
		'ES' => __( 'Spain', 'apg-withdrawal-for-woocommerce' ),
	);
}

/**
 * Reports whether the active jurisdiction requires a given extra behaviour on
 * top of the EU baseline. Every jurisdiction-specific branch in the plugin must
 * go through this function, so a requirement a national transposition adds on
 * top of the Directive is switched on in a single place.
 *
 * Known features:
 *   - `statutory_reference` — supported by every jurisdiction; the wording of
 *     the reference itself is resolved by
 *     {@see apg_withdrawal_get_statutory_reference()}.
 *
 * @param string $feature Feature slug.
 * @return bool True when the active jurisdiction requires the feature.
 */
function apg_withdrawal_jurisdiction_supports( $feature ) {
	$jurisdiction = apg_withdrawal_get_jurisdiction();

	$matrix = array(
		'EU' => array( 'statutory_reference' => true ),
		'ES' => array( 'statutory_reference' => true ),
	);

	$supported = isset( $matrix[ $jurisdiction ][ $feature ] ) ? (bool) $matrix[ $jurisdiction ][ $feature ] : false;

	/**
	 * Filters whether a jurisdiction-specific feature is required.
	 *
	 * @param bool   $supported    Resolved value from the built-in matrix.
	 * @param string $feature      Feature slug being queried.
	 * @param string $jurisdiction Active jurisdiction code.
	 */
	return (bool) apply_filters( 'apg_withdrawal_jurisdiction_supports', $supported, $feature, $jurisdiction );
}

/**
 * Reports whether Article 106 bis TRLGDCU is already in force, by comparing the
 * store's own date with the date the provision takes effect.
 *
 * Only the wording of the statutory reference depends on this: neither the
 * withdrawal period nor the handling of a request looks at it, so a store whose
 * clock is wrong cites the article a day early or a day late and nothing else
 * changes.
 *
 * @return bool True from 25 January 2027 on, in the store's own time zone.
 */
function apg_withdrawal_es_online_function_in_force() {
	$today = (string) wp_date( 'Y-m-d' );

	/* Both sides are ISO dates, so a plain string comparison orders them right. */
	$in_force = ( '' !== $today && $today >= apg_withdrawal_ES_ONLINE_FUNCTION_DATE );

	/**
	 * Filters whether the Spanish online withdrawal function is treated as
	 * being in force. For a store that has to word the reference differently,
	 * or that wants the final wording before the provision takes effect.
	 *
	 * @param bool   $in_force Resolved from the store's date.
	 * @param string $date     Date the provision takes effect, as `Y-m-d`.
	 */
	return (bool) apply_filters( 'apg_withdrawal_es_online_function_in_force', $in_force, apg_withdrawal_ES_ONLINE_FUNCTION_DATE );
}

/**
 * Returns the date Article 106 bis TRLGDCU takes effect, formatted the way the
 * store formats dates, so the one date the wording depends on is written in a
 * single place.
 *
 * The timestamp is built at noon UTC on purpose: WordPress runs PHP in UTC, and
 * noon leaves the date unchanged in every time zone a European store can be in,
 * which a midnight timestamp would not.
 *
 * @return string Localised date.
 */
function apg_withdrawal_es_online_function_date() {
	return (string) wp_date(
		(string) get_option( 'date_format' ),
		strtotime( apg_withdrawal_ES_ONLINE_FUNCTION_DATE . ' 12:00:00' )
	);
}

/**
 * Returns the statutory reference shown to the consumer on the confirmation
 * screen and in the acknowledgement email, worded for the active jurisdiction.
 *
 * The Spanish wording changes on its own the day Article 106 bis TRLGDCU takes
 * effect: until then it announces the date, from then on it cites the article
 * as law in force. Nothing has to be released for that to happen.
 *
 * @return string Translated reference, or empty string when the feature is off.
 */
function apg_withdrawal_get_statutory_reference() {
	if ( ! apg_withdrawal_jurisdiction_supports( 'statutory_reference' ) ) {
		return '';
	}

	if ( 'ES' === apg_withdrawal_get_jurisdiction() ) {
		if ( apg_withdrawal_es_online_function_in_force() ) {
			return __( 'This request is governed by Articles 102 to 108 of Royal Legislative Decree 1/2007 (TRLGDCU), and by Article 106 bis of that same text, which governs the online withdrawal function and transposes Article 11a of Directive 2011/83/EU.', 'apg-withdrawal-for-woocommerce' );
		}

		return sprintf(
			/* translators: %s: date Article 106 bis TRLGDCU takes effect, in the store's date format. */
			__( 'This request is governed by Articles 102 to 108 of Royal Legislative Decree 1/2007 (TRLGDCU). The online withdrawal function is governed by Article 106 bis of that same text, added by Royal Decree-Law 44/2026, which takes effect on %s.', 'apg-withdrawal-for-woocommerce' ),
			apg_withdrawal_es_online_function_date()
		);
	}

	return __( 'This request is governed by the national law transposing Directive 2011/83/EU on consumer rights and, in particular, its Article 11a on the online withdrawal function, added by Directive (EU) 2023/2673 and applicable since 19 June 2026.', 'apg-withdrawal-for-woocommerce' );
}

/**
 * Normalises an IBAN for storage and comparison: removes every character that
 * is not a letter or a digit and uppercases the rest.
 *
 * @param string $iban Raw IBAN as typed by the customer.
 * @return string Normalised IBAN (no spaces, uppercase).
 */
function apg_withdrawal_normalize_iban( $iban ) {
	return strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $iban ) );
}

/**
 * Validates an IBAN against the ISO 13616 structure and the ISO 7064 MOD-97-10
 * checksum: the first four characters are moved to the end, every letter is
 * replaced by its position in the alphabet plus 9 (A = 10 … Z = 35) and the
 * resulting number must leave a remainder of 1 when divided by 97.
 *
 * The modulo is computed in chunks so the value never exceeds PHP's integer
 * range, which matters because a full IBAN expands to up to 68 digits.
 *
 * Country-specific length tables are deliberately not enforced: they change as
 * new countries join the scheme, and the checksum already rejects the
 * overwhelming majority of typos.
 *
 * @param string $iban IBAN to validate (spaces and punctuation are ignored).
 * @return bool True when the IBAN is structurally valid and the checksum matches.
 */
function apg_withdrawal_validate_iban( $iban ) {
	$iban = apg_withdrawal_normalize_iban( $iban );

	if ( strlen( $iban ) < 15 || strlen( $iban ) > 34 ) {
		return false;
	}

	if ( ! preg_match( '/^[A-Z]{2}[0-9]{2}[A-Z0-9]+$/', $iban ) ) {
		return false;
	}

	$rearranged = substr( $iban, 4 ) . substr( $iban, 0, 4 );
	$numeric    = '';

	for ( $index = 0, $length = strlen( $rearranged ); $index < $length; $index++ ) {
		$character = $rearranged[ $index ];
		$numeric  .= ctype_alpha( $character ) ? (string) ( ord( $character ) - 55 ) : $character;
	}

	$remainder = 0;

	foreach ( str_split( $numeric, 7 ) as $chunk ) {
		$remainder = (int) ( ( $remainder . $chunk ) % 97 );
	}

	return 1 === $remainder;
}

/**
 * Formats a stored IBAN in groups of four characters for display, matching the
 * printed convention (`ES91 2100 0418 4502 0005 1332`).
 *
 * @param string $iban Stored IBAN.
 * @return string Grouped IBAN, or empty string when there is nothing to format.
 */
function apg_withdrawal_format_iban( $iban ) {
	$iban = apg_withdrawal_normalize_iban( $iban );

	return '' === $iban ? '' : trim( chunk_split( $iban, 4, ' ' ) );
}

/**
 * Fetches plugin information from the WordPress.org API and returns the linked
 * HTML markup for the star rating.
 *
 * The remote response is cached for 24 h via a transient.
 *
 * @global array $apg_withdrawal
 *
 * @param string $nombre Plugin slug on WordPress.org.
 * @return string Star rating HTML markup (or fallback text on failure).
 */
function apg_withdrawal_plugin( $nombre ) {
	global $apg_withdrawal;

	$respuesta = get_transient( 'apg_withdrawal_plugin' );
	if ( false === $respuesta ) {
		$respuesta = wp_remote_get( 'https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=' . $nombre );
		set_transient( 'apg_withdrawal_plugin', $respuesta, 24 * HOUR_IN_SECONDS );
	}
	if ( ! is_wp_error( $respuesta ) ) {
		$plugin = json_decode( wp_remote_retrieve_body( $respuesta ) );
	} else {
		/* translators: %s plugin name */
		return '<a title="' . sprintf( esc_attr__( 'Please, rate %s:', 'apg-withdrawal-for-woocommerce' ), $apg_withdrawal['plugin'] ) . '" href="' . $apg_withdrawal['puntuacion'] . '?rate=5#postform" class="estrellas">' . esc_attr__( 'Unknown rating', 'apg-withdrawal-for-woocommerce' ) . '</a>';
	}

	$rating = array(
		'rating' => ( isset( $plugin->rating ) ) ? $plugin->rating : 0,
		'type'   => 'percent',
		'number' => ( isset( $plugin->num_ratings ) ) ? $plugin->num_ratings : 0,
	);
	ob_start();
	wp_star_rating( $rating );
	$estrellas = ob_get_contents();
	ob_end_clean();

	/* translators: %s plugin name */
	return '<a title="' . sprintf( esc_attr__( 'Please, rate %s:', 'apg-withdrawal-for-woocommerce' ), $apg_withdrawal['plugin'] ) . '" href="' . $apg_withdrawal['puntuacion'] . '?rate=5#postform" class="estrellas">' . $estrellas . '</a>';
}

/**
 * Adds custom links (donation, social networks, rating, etc.) to the plugin row
 * inside the WordPress "Plugins" admin screen.
 *
 * Hook: `plugin_row_meta`.
 *
 * @global array $apg_withdrawal
 *
 * @param string[] $enlaces Existing list of plugin meta links.
 * @param string   $archivo Path of the plugin's main file being rendered.
 * @return string[] Original links merged with the plugin-specific ones when applicable.
 */
function apg_withdrawal_enlaces( $enlaces, $archivo ) {
	global $apg_withdrawal;

	if ( $archivo === apg_withdrawal_DIRECCION ) {
		$plugin    = apg_withdrawal_plugin( $apg_withdrawal['plugin_uri'] );
		$enlaces[] = '<a href="' . apg_withdrawal_enlace( 'donacion' ) . '" target="_blank" title="' . esc_attr__( 'Make a donation by ', 'apg-withdrawal-for-woocommerce' ) . 'APG"><span class="genericon genericon-cart"></span></a>';
		$enlaces[] = '<a href="' . esc_url( apg_withdrawal_enlace( 'plugin_url' ) ) . '" target="_blank" title="' . esc_attr( $apg_withdrawal['plugin'] ) . '"><strong class="artprojectgroup">APG</strong></a>';
		$enlaces[] = '<a href="https://www.facebook.com/artprojectgroup" title="' . esc_attr__( 'Follow us on ', 'apg-withdrawal-for-woocommerce' ) . 'Facebook" target="_blank"><span class="genericon genericon-facebook-alt"></span></a> <a href="https://x.com/artprojectgroup" title="' . esc_attr__( 'Follow us on ', 'apg-withdrawal-for-woocommerce' ) . 'X" target="_blank"><span class="genericon genericon-x-alt"></span></a> <a href="https://es.linkedin.com/in/artprojectgroup" title="' . esc_attr__( 'Follow us on ', 'apg-withdrawal-for-woocommerce' ) . 'LinkedIn" target="_blank"><span class="genericon genericon-linkedin"></span></a>';
		$enlaces[] = '<a href="https://profiles.wordpress.org/artprojectgroup/" title="' . esc_attr__( 'More plugins on ', 'apg-withdrawal-for-woocommerce' ) . 'WordPress" target="_blank"><span class="genericon genericon-wordpress"></span></a>';
		$enlaces[] = '<a href="mailto:info@artprojectgroup.es" title="' . esc_attr__( 'Contact us by ', 'apg-withdrawal-for-woocommerce' ) . 'e-mail"><span class="genericon genericon-mail"></span></a>';
		$enlaces[] = $plugin;
	}

	return $enlaces;
}
add_filter( 'plugin_row_meta', 'apg_withdrawal_enlaces', 10, 2 );

/**
 * Adds the "Settings" and "Support" links to the plugin's action row.
 *
 * Hook: `plugin_action_links_{plugin_basename}`.
 *
 * @global array $apg_withdrawal
 *
 * @param string[] $enlaces Existing plugin action links.
 * @return string[] Updated links with "Settings" and "Support" prepended.
 */
function apg_withdrawal_enlace_de_ajustes( $enlaces ) {
	global $apg_withdrawal;

	$nuevos = array(
		'<a href="' . esc_url( apg_withdrawal_enlace( 'soporte' ) ) . '" title="' . esc_attr__( 'Support of ', 'apg-withdrawal-for-woocommerce' ) . esc_attr( $apg_withdrawal['plugin'] ) . '">' . esc_html__( 'Support', 'apg-withdrawal-for-woocommerce' ) . '</a>',
		'<a href="' . esc_url( admin_url( $apg_withdrawal['ajustes'] ) ) . '" title="' . esc_attr__( 'Settings of ', 'apg-withdrawal-for-woocommerce' ) . esc_attr( $apg_withdrawal['plugin'] ) . '">' . esc_html__( 'Settings', 'apg-withdrawal-for-woocommerce' ) . '</a>',
		'<a href="' . esc_url( admin_url( 'edit.php?post_type=apg_withdrawal' ) ) . '" title="' . esc_attr__( 'Withdrawals', 'apg-withdrawal-for-woocommerce' ) . '">' . esc_html__( 'Withdrawals', 'apg-withdrawal-for-woocommerce' ) . '</a>',
	);

	return array_merge( $nuevos, $enlaces );
}

/**
 * Plugin basename used to build the plugin action links filter hook name.
 *
 * @var string
 */
$plugin = apg_withdrawal_DIRECCION;
add_filter( "plugin_action_links_$plugin", 'apg_withdrawal_enlace_de_ajustes' );
