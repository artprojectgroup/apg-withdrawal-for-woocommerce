<?php
/**
 * Withdrawal period: how long it lasts, and when it actually expires.
 *
 * Two different questions that the plugin used to answer as one.
 *
 * **How long.** Article 9 of Directive 2011/83/EU is fully harmonised: fourteen
 * calendar days across the whole EEA, and a Member State may give neither more
 * nor less for a distance contract. So the table below says 14 everywhere it
 * applies, and that is not a placeholder waiting to be filled with different
 * numbers: it is the law. (The thirty days of Article 9(1a), added by Directive
 * (EU) 2019/2161, are for contracts signed during an unsolicited visit to a
 * consumer's home or an excursion, which is not what a WooCommerce shop does.)
 * Outside the EEA the plugin states nothing and the shop's own setting governs.
 *
 * **When it expires.** This is what really differs from country to country.
 * Regulation (EEC, Euratom) No 1182/71 governs how periods in Union law are
 * reckoned: a period in days starts at the beginning of the day after the
 * triggering event and ends at the end of its last day, and where that last day
 * is a Saturday, a Sunday or a public holiday, it runs until the end of the
 * next working day. Public holidays are national, so the shop declares its own:
 * no calendar ships with the plugin, because a built-in list of everybody's
 * holidays is wrong the moment a country moves one.
 *
 * Every rule here can only ever lengthen the period, never shorten it. A shop
 * that already grants more than the law keeps what it grants.
 *
 * @package APG_Withdrawal_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the statutory withdrawal period in days, by country.
 *
 * @return array<string,int> Country code => calendar days.
 */
function apg_withdrawal_get_country_periods() {
	// The EEA: the 27 Member States plus Iceland, Liechtenstein and Norway,
	// where Directive 2011/83/EU applies through the EEA Agreement.
	$eea = array(
		'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR',
		'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK',
		'SI', 'ES', 'SE', 'IS', 'LI', 'NO',
	);

	$periods = array_fill_keys( $eea, 14 );

	/**
	 * Filters the statutory withdrawal period by country.
	 *
	 * This is where a shop adds a country the plugin says nothing about, or
	 * corrects one if a transposition ever departs from the baseline.
	 *
	 * @param array<string,int> $periods Country code => calendar days.
	 */
	return (array) apply_filters( 'apg_withdrawal_country_periods', $periods );
}

/**
 * Returns the country whose rules apply to an order.
 *
 * The consumer's country, because the right is theirs; the shop's own country
 * only when the order does not say, which happens with orders keyed in by hand.
 *
 * @param WC_Order|bool $order WooCommerce order object.
 * @return string Two-letter country code, uppercase, or empty string.
 */
function apg_withdrawal_get_order_country( $order ) {
	$country = '';

	if ( $order && is_callable( array( $order, 'get_billing_country' ) ) ) {
		$country = (string) $order->get_billing_country();
	}

	if ( '' === $country ) {
		$base    = (string) get_option( 'woocommerce_default_country', '' );
		$country = false !== strpos( $base, ':' ) ? strstr( $base, ':', true ) : $base;
	}

	/**
	 * Filters the country whose withdrawal rules apply to an order.
	 *
	 * @param string        $country Two-letter country code.
	 * @param WC_Order|bool $order   Order being examined.
	 */
	return strtoupper( (string) apply_filters( 'apg_withdrawal_order_country', $country, $order ) );
}

/**
 * Returns the withdrawal period in days that applies to an order.
 *
 * The longer of what the law requires and what the shop grants: a shop that
 * offers thirty days keeps offering thirty, and one that configured fewer than
 * the statutory minimum does not get to offer fewer.
 *
 * @param WC_Order|bool $order    WooCommerce order object.
 * @param array         $settings Plugin settings array.
 * @return int Calendar days.
 */
function apg_withdrawal_get_period_days( $order, $settings ) {
	$configurados = isset( $settings['withdrawal_days'] ) ? max( 1, absint( $settings['withdrawal_days'] ) ) : 14;
	$country      = apg_withdrawal_get_order_country( $order );
	$periods      = apg_withdrawal_get_country_periods();
	$legal        = isset( $periods[ $country ] ) ? absint( $periods[ $country ] ) : 0;

	$days = max( $configurados, $legal );

	/**
	 * Filters the withdrawal period in days for one order.
	 *
	 * @param int           $days     Days resolved from the setting and the country.
	 * @param string        $country  Country code that applied.
	 * @param WC_Order|bool $order    Order being examined.
	 * @param array         $settings Plugin settings.
	 */
	return max( 1, absint( apply_filters( 'apg_withdrawal_period_days', $days, $country, $order, $settings ) ) );
}

/**
 * Returns the public holidays the shop has declared for a country and year.
 *
 * Empty by default, on purpose: a calendar of everybody's holidays would be
 * wrong the first time a country moves one, and it would never cover the
 * regional and local ones that matter just as much to the shop next door.
 *
 * @param string $country Two-letter country code.
 * @param int    $year    Four-digit year.
 * @return array List of `Y-m-d` dates.
 */
function apg_withdrawal_get_holidays( $country, $year ) {
	$settings = function_exists( 'apg_withdrawal_get_settings' ) ? apg_withdrawal_get_settings() : array();
	$crudas   = isset( $settings['holidays'] ) ? (string) $settings['holidays'] : '';
	$fechas   = array();

	foreach ( preg_split( '/[\s,;]+/', $crudas, -1, PREG_SPLIT_NO_EMPTY ) as $fecha ) {
		// Accept both a full date and a recurring day without a year.
		if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $partes ) ) {
			$fechas[] = $fecha;
		} elseif ( preg_match( '/^(\d{2})-(\d{2})$/', $fecha, $partes ) ) {
			$fechas[] = sprintf( '%04d-%s', $year, $fecha );
		}
	}

	/**
	 * Filters the public holidays of a country for a given year.
	 *
	 * Where a shop keeps its own calendar, or pulls one from a service, this is
	 * where it goes. Dates are `Y-m-d` strings.
	 *
	 * @param array  $fechas  Dates declared in the settings.
	 * @param string $country Two-letter country code.
	 * @param int    $year    Four-digit year.
	 */
	$fechas = (array) apply_filters( 'apg_withdrawal_holidays', $fechas, $country, $year );

	return array_values( array_unique( array_filter( array_map( 'strval', $fechas ) ) ) );
}

/**
 * Reports whether a day is a working day in a country.
 *
 * @param int    $timestamp Any moment within the day, UTC.
 * @param string $country   Two-letter country code.
 * @return bool
 */
function apg_withdrawal_is_working_day( $timestamp, $country ) {
	$dia = (int) gmdate( 'N', $timestamp );

	/**
	 * Filters which weekdays are not working days, as ISO numbers (1 Monday to
	 * 7 Sunday). Saturday and Sunday by default; a shop in a country that rests
	 * on other days changes it here.
	 *
	 * @param array  $fin_de_semana ISO day numbers.
	 * @param string $country       Two-letter country code.
	 */
	$fin_de_semana = (array) apply_filters( 'apg_withdrawal_weekend_days', array( 6, 7 ), $country );

	if ( in_array( $dia, array_map( 'absint', $fin_de_semana ), true ) ) {
		return false;
	}

	return ! in_array( gmdate( 'Y-m-d', $timestamp ), apg_withdrawal_get_holidays( $country, (int) gmdate( 'Y', $timestamp ) ), true );
}

/**
 * Moves a deadline to the end of the next working day when it falls on a
 * Saturday, a Sunday or a public holiday, as Regulation (EEC, Euratom) No
 * 1182/71 requires.
 *
 * @param int    $timestamp Deadline, UTC.
 * @param string $country   Two-letter country code.
 * @return int Deadline after the rule, UTC.
 */
function apg_withdrawal_extend_to_working_day( $timestamp, $country ) {
	if ( ! apply_filters( 'apg_withdrawal_extend_to_working_day', true, $country, $timestamp ) ) {
		return $timestamp;
	}

	// A bounded walk: a fortnight of consecutive non-working days would already
	// be a misconfigured calendar, and the loop must end whatever it is fed.
	for ( $saltos = 0; $saltos < 14; $saltos++ ) {
		if ( apg_withdrawal_is_working_day( $timestamp, $country ) ) {
			return $timestamp;
		}

		$timestamp += DAY_IN_SECONDS;
	}

	return $timestamp;
}

/**
 * Returns the moment a withdrawal period expires, reckoned as Union law
 * reckons it.
 *
 * The period runs from the beginning of the day after the event and ends at the
 * end of its last day, in the shop's own timezone, and then stretches to the
 * next working day if it has to. Compared with the plain arithmetic this
 * replaces, it can only ever give the consumer more time.
 *
 * @param int           $inicio    Timestamp of the triggering event, UTC.
 * @param int           $dias      Period in calendar days.
 * @param string        $country   Two-letter country code.
 * @return int Expiry timestamp, UTC.
 */
function apg_withdrawal_compute_deadline( $inicio, $dias, $country ) {
	/**
	 * Filters whether the period is reckoned the way Regulation 1182/71 does.
	 *
	 * False restores the arithmetic the plugin used before 0.10.0 — the moment
	 * of the event plus the days — for a shop that needs the old behaviour.
	 *
	 * @param bool   $reglamento Whether to apply the rules of reckoning.
	 * @param string $country    Two-letter country code.
	 */
	if ( ! apply_filters( 'apg_withdrawal_reckon_by_regulation', true, $country ) ) {
		return $inicio + ( $dias * DAY_IN_SECONDS );
	}

	$zona = wp_timezone();

	try {
		$evento = new DateTimeImmutable( '@' . $inicio );
	} catch ( Exception $e ) {
		return $inicio + ( $dias * DAY_IN_SECONDS );
	}

	// End of the last day, counting from the day after the event, in the shop's
	// own time: a period in days does not expire at the hour of the purchase.
	$fin = $evento->setTimezone( $zona )
		->setTime( 23, 59, 59 )
		->modify( '+' . absint( $dias ) . ' days' );

	return apg_withdrawal_extend_to_working_day( $fin->getTimestamp(), $country );
}
