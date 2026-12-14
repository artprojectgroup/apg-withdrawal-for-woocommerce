<?php
/**
 * Settings page for the APG Withdrawal for WooCommerce plugin.
 *
 * @package APG_Withdrawal_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

global $apg_withdrawal;

$apg_withdrawal_settings = apg_withdrawal_get_settings();

settings_errors();

$tab = 1;
?>
<div class="wrap woocommerce">
	<h2><?php esc_html_e( 'APG Withdrawal Options.', 'apg-withdrawal-for-woocommerce' ); ?></h2>
	<h3><a href="<?php echo esc_url( apg_withdrawal_enlace( 'plugin_url' ) ); ?>" title="Art Project Group"><?php echo esc_html( $apg_withdrawal['plugin'] ); ?></a></h3>
	<p><?php esc_html_e( 'Add to WooCommerce an online withdrawal workflow with customer form, My Account integration and admin request log.', 'apg-withdrawal-for-woocommerce' ); ?></p>
	<?php apg_withdrawal_print_core_feature_warning(); ?>
	<?php include __DIR__ . '/cuadro-informacion.php'; ?>
	<form id="formulario" method="post" action="options.php">
		<?php settings_fields( 'apg_withdrawal_settings_group' ); ?>
		<?php // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage -- Static plugin image does not require attachment ID ?>
		<div class="cabecera"> <a href="<?php echo esc_url( apg_withdrawal_enlace( 'plugin_url' ) ); ?>" title="<?php echo esc_attr( $apg_withdrawal['plugin'] ); ?>" target="_blank"><img src="<?php echo esc_url( plugins_url( 'assets/images/cabecera.jpg', apg_withdrawal_DIRECCION ) ); ?>" class="imagen" alt="<?php echo esc_attr( $apg_withdrawal['plugin'] ); ?>" /></a> </div>
		<table class="form-table apg-table">
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[notification_email]">
						<?php esc_html_e( 'Notification email', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<input id="apg_withdrawal_settings[notification_email]" name="apg_withdrawal_settings[notification_email]" type="email" value="<?php echo esc_attr( $apg_withdrawal_settings['notification_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" />
					<p class="description">
					<?php
					echo wp_kses(
						sprintf(
							/* translators: 1: administration email address, 2: link to the WooCommerce email settings screen. */
							esc_html__( 'Address the shop\'s own notifications go to. Leave it empty to use the administration address (%1$s), which then follows any change made under Settings → General. The new request notification can also be addressed from %2$s, and what is set there takes precedence over this field.', 'apg-withdrawal-for-woocommerce' ),
							'<code>' . esc_html( get_option( 'admin_email' ) ) . '</code>',
							'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=email&section=apg_withdrawal_admin' ) ) . '">' . esc_html__( 'WooCommerce → Settings → Emails', 'apg-withdrawal-for-woocommerce' ) . '</a>'
						),
						array(
							'code' => array(),
							'a'    => array( 'href' => true ),
						)
					);
					?>
					</p>
				</td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[merchant_phone]">
						<?php esc_html_e( 'Merchant phone (optional)', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<input id="apg_withdrawal_settings[merchant_phone]" name="apg_withdrawal_settings[merchant_phone]" type="tel" value="<?php echo esc_attr( isset( $apg_withdrawal_settings['merchant_phone'] ) ? $apg_withdrawal_settings['merchant_phone'] : '' ); ?>" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" />
					<p class="description"><?php esc_html_e( 'Phone number displayed alongside the store name, address and email in the printable Annex I.B model withdrawal form. Leave empty to omit the phone line.', 'apg-withdrawal-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[page_id]">
						<?php esc_html_e( 'Withdrawal page', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<?php
					echo wp_kses(
						wp_dropdown_pages(
							array(
								'name'              => 'apg_withdrawal_settings[page_id]',
								'selected'          => absint( $apg_withdrawal_settings['page_id'] ),
								'echo'              => 0,
								'show_option_none'  => __( 'Select a page', 'apg-withdrawal-for-woocommerce' ),
								'option_none_value' => '0',
							)
						),
						array(
							'select' => array(
								'name'  => true,
								'id'    => true,
								'class' => true,
							),
							'option' => array(
								'value'    => true,
								'selected' => true,
							),
						)
					);
					?>
					<p class="description"><?php printf( wp_kses( /* translators: %s: shortcode tag */ __( 'Page where the shortcode %s is published.', 'apg-withdrawal-for-woocommerce' ), array( 'code' => array() ) ), '<code>[apg_withdrawal_form]</code>' ); ?></p>
				</td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[button_text]">
						<?php esc_html_e( 'Confirmation button text', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp"><input id="apg_withdrawal_settings[button_text]" name="apg_withdrawal_settings[button_text]" type="text" value="<?php echo esc_attr( $apg_withdrawal_settings['button_text'] ); ?>" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" /></td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[jurisdiction]">
						<?php esc_html_e( 'Jurisdiction', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<select id="apg_withdrawal_settings[jurisdiction]" name="apg_withdrawal_settings[jurisdiction]" class="wc-enhanced-select" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>">
						<?php foreach ( apg_withdrawal_get_jurisdictions() as $apg_jurisdiction_code => $apg_jurisdiction_label ) : ?>
						<option value="<?php echo esc_attr( $apg_jurisdiction_code ); ?>" <?php selected( isset( $apg_withdrawal_settings['jurisdiction'] ) ? $apg_withdrawal_settings['jurisdiction'] : 'EU', $apg_jurisdiction_code ); ?>><?php echo esc_html( $apg_jurisdiction_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">
						<?php
						printf(
							/* translators: %s: date Article 106 bis TRLGDCU takes effect, in the store's date format. */
							esc_html__( 'Decides which statutory reference is shown to the customer on the confirmation screen. The European Union option cites Directive 2011/83/EU; the Spanish one cites the TRLGDCU and, from %s, its Article 106 bis on the online withdrawal function. Both apply the same requirements, and the Spanish option is where any national extra gets switched on.', 'apg-withdrawal-for-woocommerce' ),
							esc_html( apg_withdrawal_es_online_function_date() )
						);
						?>
					</p>
				</td>
			</tr>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label for="apg_withdrawal_settings[withdrawal_days]">
							<?php esc_html_e( 'Withdrawal window (days)', 'apg-withdrawal-for-woocommerce' ); ?>
						</label>
					</th>
					<td class="forminp">
						<input id="apg_withdrawal_settings[withdrawal_days]" name="apg_withdrawal_settings[withdrawal_days]" type="number" min="14" value="<?php echo esc_attr( $apg_withdrawal_settings['withdrawal_days'] ); ?>" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" />
						<p class="description"><?php esc_html_e( 'Orders older than this number of days will not show the withdrawal button. The form still accepts late requests with a legal warning.', 'apg-withdrawal-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label for="apg_withdrawal_settings[grace_days]">
							<?php esc_html_e( 'Extra grace days', 'apg-withdrawal-for-woocommerce' ); ?>
						</label>
					</th>
					<td class="forminp"><input id="apg_withdrawal_settings[grace_days]" name="apg_withdrawal_settings[grace_days]" type="number" min="0" value="<?php echo esc_attr( $apg_withdrawal_settings['grace_days'] ); ?>" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" /></td>
				</tr>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label for="apg_withdrawal_settings[holidays]">
							<?php esc_html_e( 'Public holidays', 'apg-withdrawal-for-woocommerce' ); ?>
						</label>
					</th>
					<td class="forminp">
						<textarea id="apg_withdrawal_settings[holidays]" name="apg_withdrawal_settings[holidays]" rows="3" cols="40" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>"><?php echo esc_textarea( isset( $apg_withdrawal_settings['holidays'] ) ? $apg_withdrawal_settings['holidays'] : '' ); ?></textarea>
						<p class="description"><?php esc_html_e( 'When the period would end on a Saturday, a Sunday or one of these days, it runs until the end of the next working day, as the EU rules on reckoning periods require. One date per line: 2027-01-06 for a single year, or 01-06 for one that falls on the same date every year. Leave it empty and only weekends count.', 'apg-withdrawal-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label for="apg_withdrawal_settings[deadline_source]">
							<?php esc_html_e( 'Deadline source', 'apg-withdrawal-for-woocommerce' ); ?>
						</label>
					</th>
					<td class="forminp">
						<select id="apg_withdrawal_settings[deadline_source]" name="apg_withdrawal_settings[deadline_source]" class="wc-enhanced-select" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>">
							<option value="completed" <?php selected( $apg_withdrawal_settings['deadline_source'], 'completed' ); ?>><?php esc_html_e( 'Completed date', 'apg-withdrawal-for-woocommerce' ); ?></option>
							<option value="created" <?php selected( $apg_withdrawal_settings['deadline_source'], 'created' ); ?>><?php esc_html_e( 'Order created date', 'apg-withdrawal-for-woocommerce' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Use completed date as the default legal approximation. If the order is not completed yet, the plugin will fall back automatically.', 'apg-withdrawal-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label for="apg_withdrawal_settings[store_ip]">
							<?php esc_html_e( 'Store IP address?', 'apg-withdrawal-for-woocommerce' ); ?>
						</label>
				</th>
				<td class="forminp"><input id="apg_withdrawal_settings[store_ip]" name="apg_withdrawal_settings[store_ip]" type="checkbox" value="1" <?php checked( $apg_withdrawal_settings['store_ip'], '1' ); ?> tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" /></td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[store_user_agent]">
						<?php esc_html_e( 'Store browser identifier?', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp"><input id="apg_withdrawal_settings[store_user_agent]" name="apg_withdrawal_settings[store_user_agent]" type="checkbox" value="1" <?php checked( $apg_withdrawal_settings['store_user_agent'], '1' ); ?> tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" /></td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[delete_data_on_uninstall]">
						<?php esc_html_e( 'Delete all data on uninstall?', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<input id="apg_withdrawal_settings[delete_data_on_uninstall]" name="apg_withdrawal_settings[delete_data_on_uninstall]" type="checkbox" value="1" <?php checked( $apg_withdrawal_settings['delete_data_on_uninstall'] ?? '1', '1' ); ?> tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" />
					<p class="description"><?php esc_html_e( 'If checked, all withdrawal requests, their metadata and the plugin settings will be permanently deleted when the plugin is uninstalled. Leave unchecked to keep your data.', 'apg-withdrawal-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		<?php
		$wc_order_statuses   = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
		$order_status_map    = isset( $apg_withdrawal_settings['order_status_map'] ) && is_array( $apg_withdrawal_settings['order_status_map'] ) ? $apg_withdrawal_settings['order_status_map'] : array(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
		$email_on_status     = isset( $apg_withdrawal_settings['email_on_status'] ) && is_array( $apg_withdrawal_settings['email_on_status'] ) ? $apg_withdrawal_settings['email_on_status'] : array(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
		$withdrawal_statuses = array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
			'accepted'  => __( 'Accepted', 'apg-withdrawal-for-woocommerce' ),
			'rejected'  => __( 'Rejected', 'apg-withdrawal-for-woocommerce' ),
			'completed' => __( 'Completed', 'apg-withdrawal-for-woocommerce' ),
		);
		?>

		<h3><?php esc_html_e( 'Request handling', 'apg-withdrawal-for-woocommerce' ); ?></h3>
		<p><?php esc_html_e( 'How a withdrawal declaration is captured and what it does to the linked order.', 'apg-withdrawal-for-woocommerce' ); ?></p>
		<table class="form-table apg-table">
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[order_status_on_request]">
						<?php esc_html_e( 'Order status when a request is received', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<select id="apg_withdrawal_settings[order_status_on_request]" name="apg_withdrawal_settings[order_status_on_request]" class="wc-enhanced-select" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>">
						<option value=""><?php esc_html_e( 'Do not change the order status', 'apg-withdrawal-for-woocommerce' ); ?></option>
						<?php foreach ( $wc_order_statuses as $apg_wc_status_key => $apg_wc_status_label ) : ?>
						<option value="<?php echo esc_attr( $apg_wc_status_key ); ?>" <?php selected( isset( $apg_withdrawal_settings['order_status_on_request'] ) ? $apg_withdrawal_settings['order_status_on_request'] : '', $apg_wc_status_key ); ?>><?php echo esc_html( $apg_wc_status_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'The plugin registers its own "Withdrawal requested" order status, so the affected orders can be filtered, sorted and bulk-edited with the native WooCommerce tools. Leave the default to keep the order untouched.', 'apg-withdrawal-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[iban_field]">
						<?php esc_html_e( 'Account for the refund (IBAN)', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<select id="apg_withdrawal_settings[iban_field]" name="apg_withdrawal_settings[iban_field]" class="wc-enhanced-select" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>">
						<option value="hidden" <?php selected( isset( $apg_withdrawal_settings['iban_field'] ) ? $apg_withdrawal_settings['iban_field'] : 'hidden', 'hidden' ); ?>><?php esc_html_e( 'Do not ask for it', 'apg-withdrawal-for-woocommerce' ); ?></option>
						<option value="optional" <?php selected( isset( $apg_withdrawal_settings['iban_field'] ) ? $apg_withdrawal_settings['iban_field'] : 'hidden', 'optional' ); ?>><?php esc_html_e( 'Ask for it, optional', 'apg-withdrawal-for-woocommerce' ); ?></option>
						<option value="required" <?php selected( isset( $apg_withdrawal_settings['iban_field'] ) ? $apg_withdrawal_settings['iban_field'] : 'hidden', 'required' ); ?>><?php esc_html_e( 'Ask for it, required', 'apg-withdrawal-for-woocommerce' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Useful when the amount cannot be returned through the original payment method. The number is validated with the international IBAN control digits (ISO 7064 MOD-97-10) before being accepted, is stored with the request as banking data, is included in the privacy exporter and is deleted outright by the privacy eraser. Only enable it if you actually need it.', 'apg-withdrawal-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[guest_verification]">
						<?php esc_html_e( 'Confirm guest requests by email?', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<input id="apg_withdrawal_settings[guest_verification]" name="apg_withdrawal_settings[guest_verification]" type="checkbox" value="1" <?php checked( isset( $apg_withdrawal_settings['guest_verification'] ) ? $apg_withdrawal_settings['guest_verification'] : '0', '1' ); ?> tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" />
					<p class="description"><?php esc_html_e( 'When a visitor who is not logged in submits the form, the request is held and a single-use link is sent to the email address on the order; only opening that link registers it. The request keeps the date and time of the original submission, so the customer never loses days of their withdrawal period. Logged-in customers are unaffected.', 'apg-withdrawal-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Contract termination', 'apg-withdrawal-for-woocommerce' ); ?></h3>
		<p>
			<?php
			printf(
				wp_kses(
					/* translators: %s: shortcode tag. */
					__( 'Article 23 of the proposed Digital Fairness Act will require shops that let customers sign up online to let them terminate the contract online too, for as long as it lasts. It is a proposal, so nothing is required of you yet: switch it on only if you want to be ready early. Publish %s on the page you select.', 'apg-withdrawal-for-woocommerce' ),
					array( 'code' => array() )
				),
				'<code>[apg_withdrawal_termination_form]</code>'
			);
			?>
		</p>
		<table class="form-table apg-table">
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[termination_enabled]">
						<?php esc_html_e( 'Offer online contract termination?', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<input id="apg_withdrawal_settings[termination_enabled]" name="apg_withdrawal_settings[termination_enabled]" type="checkbox" value="1" <?php checked( isset( $apg_withdrawal_settings['termination_enabled'] ) ? $apg_withdrawal_settings['termination_enabled'] : '0', '1' ); ?> tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" />
					<p class="description"><?php esc_html_e( 'Off by default. Terminating is not withdrawing: it carries no deadline and stays available for as long as the contract does, so it suits shops with subscriptions or continuing services.', 'apg-withdrawal-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[termination_page_id]">
						<?php esc_html_e( 'Contract termination page', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<?php
					echo wp_kses(
						wp_dropdown_pages(
							array(
								'name'              => 'apg_withdrawal_settings[termination_page_id]',
								'selected'          => absint( isset( $apg_withdrawal_settings['termination_page_id'] ) ? $apg_withdrawal_settings['termination_page_id'] : 0 ),
								'echo'              => 0,
								'show_option_none'  => __( 'Select a page', 'apg-withdrawal-for-woocommerce' ),
								'option_none_value' => '0',
							)
						),
						array(
							'select' => array(
								'name'  => true,
								'id'    => true,
								'class' => true,
							),
							'option' => array(
								'value'    => true,
								'selected' => true,
							),
						)
					);
					?>
					<p class="description">
						<?php
						printf(
							wp_kses(
								/* translators: %s: shortcode tag. */
								__( 'Page where the shortcode %s is published. Link to it from your footer or your account area with the link shortcode.', 'apg-withdrawal-for-woocommerce' ),
								array( 'code' => array() )
							),
							'<code>[apg_withdrawal_termination_form]</code>'
						);
						?>
					</p>
				</td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[termination_label]">
						<?php esc_html_e( 'Termination link text', 'apg-withdrawal-for-woocommerce' ); ?>
					</label>
				</th>
				<td class="forminp">
					<input id="apg_withdrawal_settings[termination_label]" name="apg_withdrawal_settings[termination_label]" type="text" value="<?php echo esc_attr( isset( $apg_withdrawal_settings['termination_label'] ) ? $apg_withdrawal_settings['termination_label'] : '' ); ?>" placeholder="<?php echo esc_attr( apg_withdrawal_get_termination_label() ); ?>" tabindex="<?php echo esc_attr( $tab ); $tab++; ?>" />
					<p class="description"><?php esc_html_e( 'Leave it empty for the prescribed wording. Article 23 asks for "terminate the contract here" or an unambiguous equivalent, so anything you write here has to be just as plain.', 'apg-withdrawal-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Automation', 'apg-withdrawal-for-woocommerce' ); ?></h3>
		<p><?php esc_html_e( 'Automatically update withdrawal request status when the linked WooCommerce order changes status.', 'apg-withdrawal-for-woocommerce' ); ?></p>
		<table class="form-table apg-table">
			<?php foreach ( $withdrawal_statuses as $w_status => $w_label ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file ?>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<?php
					printf(
						/* translators: %s withdrawal status label. */
						esc_html__( 'Mark as %s when order becomes', 'apg-withdrawal-for-woocommerce' ),
						'<strong>' . esc_html( $w_label ) . '</strong>'
					);
					?>
				</th>
				<td class="forminp">
					<?php
					$selected = isset( $order_status_map[ $w_status ] ) ? (array) $order_status_map[ $w_status ] : array(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
					if ( ! empty( $wc_order_statuses ) ) :
					?>
					<select
						multiple="multiple"
						name="apg_withdrawal_settings[order_status_map][<?php echo esc_attr( $w_status ); ?>][]"
						data-placeholder="<?php esc_attr_e( 'Select order statuses&hellip;', 'apg-withdrawal-for-woocommerce' ); ?>"
						aria-label="<?php esc_attr_e( 'Order status', 'apg-withdrawal-for-woocommerce' ); ?>"
						class="wc-enhanced-select"
						tabindex="<?php echo esc_attr( $tab ); $tab++; ?>"
					>
						<?php foreach ( $wc_order_statuses as $wc_key => $wc_label ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file ?>
						<option value="<?php echo esc_attr( $wc_key ); ?>" <?php selected( in_array( $wc_key, $selected, true ), true ); ?>><?php echo esc_html( $wc_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php else : ?>
					<em><?php esc_html_e( 'WooCommerce order statuses not available.', 'apg-withdrawal-for-woocommerce' ); ?></em>
					<?php endif; ?>
				</td>
			</tr>
			<?php endforeach; ?>
		</table>

		<h3><?php esc_html_e( 'Customer email notifications', 'apg-withdrawal-for-woocommerce' ); ?></h3>
		<p>
			<?php esc_html_e( 'Send an email to the customer when the withdrawal request status changes. Configure content in', 'apg-withdrawal-for-woocommerce' ); ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=email' ) ); ?>"><?php esc_html_e( 'WooCommerce &rsaquo; Settings &rsaquo; Emails', 'apg-withdrawal-for-woocommerce' ); ?></a>.
		</p>
		<table class="form-table apg-table">
			<?php foreach ( $withdrawal_statuses as $w_status => $w_label ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file ?>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings_email_<?php echo esc_attr( $w_status ); ?>">
						<?php
						printf(
							/* translators: %s withdrawal status label. */
							esc_html__( 'Email when changed to %s', 'apg-withdrawal-for-woocommerce' ),
							'<strong>' . esc_html( $w_label ) . '</strong>'
						);
						?>
					</label>
				</th>
				<td class="forminp">
					<input
						id="apg_withdrawal_settings_email_<?php echo esc_attr( $w_status ); ?>"
						name="apg_withdrawal_settings[email_on_status][<?php echo esc_attr( $w_status ); ?>]"
						type="checkbox"
						value="1"
						<?php checked( isset( $email_on_status[ $w_status ] ) && '1' === $email_on_status[ $w_status ] ); ?>
						tabindex="<?php echo esc_attr( $tab ); $tab++; ?>"
					/>
				</td>
			</tr>
			<?php endforeach; ?>
		</table>

		<?php
		$digital_waiver_mode         = isset( $apg_withdrawal_settings['digital_waiver_mode'] ) ? $apg_withdrawal_settings['digital_waiver_mode'] : 'disabled'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
		$digital_waiver_custom_label = isset( $apg_withdrawal_settings['digital_waiver_custom_label'] ) ? $apg_withdrawal_settings['digital_waiver_custom_label'] : ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
		$exclusion_notice_types      = array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
			'excluded'     => __( 'Withdrawal excluded (generic)', 'apg-withdrawal-for-woocommerce' ),
			'digital'      => __( 'Digital content', 'apg-withdrawal-for-woocommerce' ),
			'personalized' => __( 'Personalised product', 'apg-withdrawal-for-woocommerce' ),
			'manual'       => __( 'Manual review required', 'apg-withdrawal-for-woocommerce' ),
		);
		?>

		<h3><?php esc_html_e( 'Exclusion notice texts', 'apg-withdrawal-for-woocommerce' ); ?></h3>
		<p><?php esc_html_e( 'Text shown on the product page (between the price and the Add to Cart button) and inside the withdrawal request form for products classified with each withdrawal type. Edit any field to override the built-in default. Leave a field empty to keep the translated default text.', 'apg-withdrawal-for-woocommerce' ); ?></p>
		<table class="form-table apg-table">
			<?php foreach ( $exclusion_notice_types as $notice_type_slug => $notice_type_label ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file ?>
				<?php
				$notice_key      = 'exclusion_notice_' . $notice_type_slug; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
				$notice_saved    = isset( $apg_withdrawal_settings[ $notice_key ] ) ? (string) $apg_withdrawal_settings[ $notice_key ] : ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
				$notice_to_show  = '' !== $notice_saved ? $notice_saved : apg_withdrawal_get_default_exclusion_notice( $notice_type_slug ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Local template variables in included file
				?>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label for="apg_withdrawal_settings[<?php echo esc_attr( $notice_key ); ?>]"><?php echo esc_html( $notice_type_label ); ?></label>
					</th>
					<td class="forminp">
						<textarea
							id="apg_withdrawal_settings[<?php echo esc_attr( $notice_key ); ?>]"
							name="apg_withdrawal_settings[<?php echo esc_attr( $notice_key ); ?>]"
							rows="3"
							style="width:560px;max-width:100%;"
							tabindex="<?php echo esc_attr( $tab ); $tab++; ?>"
						><?php echo esc_textarea( $notice_to_show ); ?></textarea>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>

		<h3><?php esc_html_e( 'Digital content waiver', 'apg-withdrawal-for-woocommerce' ); ?></h3>
		<p><?php esc_html_e( 'Show an optional acknowledgement at checkout when the customer is buying digital content or virtual services subject to the immediate-execution waiver of the right of withdrawal. The list of products that trigger this checkbox is driven by the per-product / per-category "Withdrawal type" field (mark them as "Digital content").', 'apg-withdrawal-for-woocommerce' ); ?></p>
		<table class="form-table apg-table">
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[digital_waiver_mode]"><?php esc_html_e( 'When to show the checkbox', 'apg-withdrawal-for-woocommerce' ); ?></label>
				</th>
				<td class="forminp">
					<select
						id="apg_withdrawal_settings[digital_waiver_mode]"
						name="apg_withdrawal_settings[digital_waiver_mode]"
						class="wc-enhanced-select"
						tabindex="<?php echo esc_attr( $tab ); $tab++; ?>"
					>
						<option value="disabled" <?php selected( $digital_waiver_mode, 'disabled' ); ?>><?php esc_html_e( 'Never (disabled)', 'apg-withdrawal-for-woocommerce' ); ?></option>
						<option value="digital" <?php selected( $digital_waiver_mode, 'digital' ); ?>><?php esc_html_e( 'On products classified as digital content', 'apg-withdrawal-for-woocommerce' ); ?></option>
						<option value="all" <?php selected( $digital_waiver_mode, 'all' ); ?>><?php esc_html_e( 'On every order', 'apg-withdrawal-for-woocommerce' ); ?></option>
					</select>
				</td>
			</tr>
			<tr valign="top">
				<th scope="row" class="titledesc">
					<label for="apg_withdrawal_settings[digital_waiver_custom_label]"><?php esc_html_e( 'Custom checkbox text', 'apg-withdrawal-for-woocommerce' ); ?></label>
				</th>
				<td class="forminp">
					<input
						type="text"
						id="apg_withdrawal_settings[digital_waiver_custom_label]"
						name="apg_withdrawal_settings[digital_waiver_custom_label]"
						value="<?php echo esc_attr( '' !== $digital_waiver_custom_label ? $digital_waiver_custom_label : apg_withdrawal_get_digital_waiver_label() ); ?>"
						class="regular-text"
						style="width:560px;max-width:100%;"
						tabindex="<?php echo esc_attr( $tab ); $tab++; ?>"
					/>
					<p class="description"><?php esc_html_e( 'Pre-filled with the default acknowledgement text. Edit it to customise it, or clear the field to revert to the default at any time.', 'apg-withdrawal-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		<?php submit_button(); ?>
	</form>
</div>
