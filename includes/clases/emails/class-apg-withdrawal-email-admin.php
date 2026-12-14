<?php
/**
 * Admin notification email triggered on new withdrawal requests.
 *
 * @package APG_Withdrawal_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'APG_Withdrawal_Email_Admin', false ) ) :

	class APG_Withdrawal_Email_Admin extends WC_Email {

		/** @var array Email template data passed to the HTML and plain-text templates. */
		public $data = array();

		/**
		 * Recipient typed on the WooCommerce email settings screen, empty when nobody typed one.
		 *
		 * Kept apart because `WC_Settings_API::get_option()` called with a fallback
		 * writes that fallback into `$this->settings`, so asking it afterwards can
		 * no longer tell a chosen address from a defaulted one.
		 *
		 * @var string
		 */
		protected $configured_recipient = '';

		/**
		 * Sets up email ID, templates, and placeholders and resolves the recipient address.
		 */
		public function __construct() {
			$this->id             = 'apg_withdrawal_admin';
			$this->customer_email = false;
			$this->title          = __( 'New withdrawal request (admin)', 'apg-withdrawal-for-woocommerce' );
			$this->description    = __( 'Sent to the store administrator when a new withdrawal request is submitted.', 'apg-withdrawal-for-woocommerce' );
			$this->template_html  = 'emails/apg-withdrawal-admin.php';
			$this->template_plain = 'emails/plain/apg-withdrawal-admin.php';
			$this->template_base  = apg_withdrawal_PLUGIN_DIR . 'templates/';
			$this->placeholders   = array(
				'{site_title}'   => $this->get_blogname(),
				'{order_number}' => '',
			);

			parent::__construct();

			/* Sin segundo argumento, para que no se escriba el respaldo encima. */
			$escrito                    = $this->get_option( 'recipient' );
			$this->configured_recipient = is_string( $escrito ) ? trim( $escrito ) : '';
			$this->recipient            = '' !== $this->configured_recipient ? $this->configured_recipient : $this->default_recipient();
		}

		/**
		 * Returns the address this notification falls back to.
		 *
		 * The plugin's own setting, and the administration address when it is
		 * empty. Guarded because the class is built by WooCommerce's mailer,
		 * which can run before the plugin's functions are in memory.
		 *
		 * @return string Fallback recipient address.
		 */
		private function default_recipient() {
			if ( function_exists( 'apg_withdrawal_get_notification_email' ) ) {
				return apg_withdrawal_get_notification_email();
			}

			return (string) get_option( 'admin_email' );
		}

		/**
		 * Declares the settings fields, adding the recipient to the ones `WC_Email` brings.
		 *
		 * `WC_Email::init_form_fields()` does not declare `recipient`: every class
		 * that writes to the shop adds it itself. Without it this notification
		 * read an address nobody could write, and the screen where a shop expects
		 * to set it had no field. The parent's fields are kept and the recipient
		 * is placed right after `enabled`, where WooCommerce puts it.
		 *
		 * @return void
		 */
		public function init_form_fields() {
			parent::init_form_fields();

			$recipient = array(
				'title'       => __( 'Recipient(s)', 'apg-withdrawal-for-woocommerce' ),
				'type'        => 'text',
				'description' => sprintf(
					/* translators: %s: address the notification goes to when this field is empty. */
					__( 'Enter recipients (comma separated) for this email. Leave empty to use the address set under WooCommerce → Withdrawal, currently %s.', 'apg-withdrawal-for-woocommerce' ),
					'<code>' . esc_html( $this->default_recipient() ) . '</code>'
				),
				'placeholder' => $this->default_recipient(),
				'default'     => '',
				'desc_tip'    => true,
			);

			$campos = array();
			foreach ( $this->form_fields as $clave => $campo ) {
				$campos[ $clave ] = $campo;

				if ( 'enabled' === $clave ) {
					$campos['recipient'] = $recipient;
				}
			}

			/* Si algún día `WC_Email` dejara de traer `enabled`, el campo se añade igual. */
			if ( ! isset( $campos['recipient'] ) ) {
				$campos['recipient'] = $recipient;
			}

			$this->form_fields = $campos;
		}

		/**
		 * Returns the default email subject line.
		 *
		 * @return string Default subject string with site-title and order-number placeholders.
		 */
		public function get_default_subject() {
			return sprintf(
				/* translators: %s email heading. */
				'[{site_title}] %s #{order_number}',
				__( 'New withdrawal request for order', 'apg-withdrawal-for-woocommerce' )
			);
		}

		/**
		 * Returns the default email heading text.
		 *
		 * @return string Default heading string.
		 */
		public function get_default_heading() {
			return __( 'New withdrawal request', 'apg-withdrawal-for-woocommerce' );
		}

		/**
		 * Sets up email data and sends the admin notification email.
		 *
		 * @param int    $post_id            Withdrawal request post ID.
		 * @param string $name               Customer full name.
		 * @param string $customer_email     Customer email address.
		 * @param string $order_ref          Order reference number.
		 * @param string $scope              Withdrawal scope ('full' or 'partial').
		 * @param string $details            Additional details provided by the customer.
		 * @param string $notification_email Override recipient email address.
		 * @param string $phone              Optional customer phone number.
		 * @return void
		 */
		public function trigger( $post_id, $name, $customer_email, $order_ref, $scope, $details, $notification_email = '', $phone = '' ) {
			$this->setup_locale();

			$this->data = array(
				'post_id'        => absint( $post_id ),
				'name'           => sanitize_text_field( $name ),
				'customer_email' => sanitize_email( $customer_email ),
				'phone'          => sanitize_text_field( $phone ),
				'order_ref'      => sanitize_text_field( $order_ref ),
				'scope'          => sanitize_key( $scope ),
				'details'        => sanitize_textarea_field( $details ),
			);

			/* El destinatario del ajuste llega como respaldo, no como orden: lo
			que el comerciante haya escrito en WooCommerce -> Ajustes -> Correos
			manda sobre él. Antes era al revés, así que ese campo no servía
			de nada ni cuando existía. */
			if ( '' === $this->configured_recipient && $notification_email && is_email( $notification_email ) ) {
				$this->recipient = $notification_email;
			}

			$this->placeholders['{order_number}'] = $order_ref;

			if ( $this->is_enabled() && $this->get_recipient() ) {
				$this->send(
					$this->get_recipient(),
					$this->get_subject(),
					$this->get_content(),
					$this->get_headers(),
					$this->get_attachments()
				);
			}

			$this->restore_locale();
		}

		/**
		 * Returns the email headers, adding a Reply-To header for the customer.
		 *
		 * @return string Email headers string.
		 */
		public function get_headers() {
			$headers = parent::get_headers();

			if ( ! empty( $this->data['customer_email'] ) ) {
				$headers .= 'Reply-To: ' . sanitize_text_field( $this->data['name'] ) . ' <' . sanitize_email( $this->data['customer_email'] ) . ">\r\n";
			}

			return $headers;
		}

		/**
		 * Returns the HTML version of the email content.
		 *
		 * @return string Rendered HTML email content.
		 */
		public function get_content_html() {
			return wc_get_template_html(
				$this->template_html,
				array(
					'email_heading'      => $this->get_heading(),
					'additional_content' => $this->get_additional_content(),
					'data'               => $this->data,
					'sent_to_admin'      => true,
					'plain_text'         => false,
					'email'              => $this,
				),
				'',
				$this->template_base
			);
		}

		/**
		 * Returns the plain-text version of the email content.
		 *
		 * @return string Rendered plain-text email content.
		 */
		public function get_content_plain() {
			return wc_get_template_html(
				$this->template_plain,
				array(
					'email_heading'      => $this->get_heading(),
					'additional_content' => $this->get_additional_content(),
					'data'               => $this->data,
					'sent_to_admin'      => true,
					'plain_text'         => true,
					'email'              => $this,
				),
				'',
				$this->template_base
			);
		}
	}

endif;
