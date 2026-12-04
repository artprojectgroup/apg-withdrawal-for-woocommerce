<?php
/**
 * Who the visitor is: the one place in the plugin that answers it.
 *
 * The address matters here for two things, and both are spoiled if the visitor
 * gets to choose it: the rate limiter that bounds how many declarations one
 * person may send, and the address stored with a declaration as evidence of who
 * sent it and when, which is the whole point of Article 16a(8).
 *
 * Three rules, all of them learned the hard way elsewhere:
 *
 *   1. One resolver. Two ways of resolving an address in one codebase means one
 *      good one and one that can be forged.
 *   2. A proxy header counts only when the connection itself comes from a proxy
 *      the shop trusts. Declaring "this site is behind a proxy" is not enough:
 *      whoever reaches the origin directly writes the header themselves.
 *   3. `X-Forwarded-For` is read from the right. A proxy appends the address it
 *      saw and keeps in front whatever the visitor sent, so the leftmost entry
 *      is the one the visitor chose.
 *
 * Adapted from the resolver in the Art Project Group security reference.
 *
 * @package APG_Withdrawal_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the proxy headers the shop has declared as trustworthy.
 *
 * Empty by default. A header only earns its place here when every request that
 * reaches PHP is known to pass through that proxy.
 *
 * @return array `$_SERVER` keys, in order of preference.
 */
function apg_withdrawal_trusted_proxy_headers() {
	/**
	 * Filters the proxy headers the site trusts to carry the real client IP.
	 *
	 * @param array $headers `$_SERVER` keys, in order of preference.
	 */
	return array_values( array_filter( array_map( 'strval', (array) apply_filters( 'apg_withdrawal_trusted_proxy_headers', array() ) ) ) );
}

/**
 * Returns the proxies whose headers are believed.
 *
 * With no list, only a proxy inside the site's own network is believed. A load
 * balancer reachable at a public address has to be declared, which is the safe
 * default: an undeclared proxy means its header is ignored, never that a
 * stranger's header is accepted.
 *
 * @return array Addresses or CIDR ranges.
 */
function apg_withdrawal_trusted_proxies() {
	/**
	 * Filters the addresses or CIDR ranges of the proxies in front of the site.
	 *
	 * @param array $proxies Addresses or ranges.
	 */
	return array_values( array_filter( array_map( 'strval', (array) apply_filters( 'apg_withdrawal_trusted_proxies', array() ) ) ) );
}

/**
 * Writes an IPv4 address that arrived in IPv6 form as the IPv4 address it is.
 *
 * @param string $address Address.
 * @return string
 */
function apg_withdrawal_unmap_ipv4( $address ) {
	if ( ! filter_var( $address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return $address;
	}

	$packed = inet_pton( $address );

	if ( false !== $packed && 16 === strlen( $packed ) && str_repeat( "\0", 10 ) . "\xff\xff" === substr( $packed, 0, 12 ) ) {
		$ipv4 = inet_ntop( substr( $packed, 12 ) );

		return false === $ipv4 ? $address : $ipv4;
	}

	return $address;
}

/**
 * Reports whether an address belongs to a range.
 *
 * @param string $address Address to test.
 * @param string $range   Address or CIDR range.
 * @return bool
 */
function apg_withdrawal_ip_in_range( $address, $range ) {
	$parts  = explode( '/', $range, 2 );
	$subnet = $parts[0];

	if ( ! filter_var( $address, FILTER_VALIDATE_IP ) || ! filter_var( $subnet, FILTER_VALIDATE_IP ) ) {
		return false;
	}

	$address_bin = inet_pton( $address );
	$subnet_bin  = inet_pton( $subnet );

	if ( false === $address_bin || false === $subnet_bin || strlen( $address_bin ) !== strlen( $subnet_bin ) ) {
		return false;
	}

	$max  = 8 * strlen( $address_bin );
	$bits = isset( $parts[1] ) ? (int) $parts[1] : $max;

	if ( ( isset( $parts[1] ) && ! ctype_digit( $parts[1] ) ) || $bits > $max ) {
		return false;
	}

	$bytes = intdiv( $bits, 8 );
	$rest  = $bits % 8;

	if ( substr( $address_bin, 0, $bytes ) !== substr( $subnet_bin, 0, $bytes ) ) {
		return false;
	}

	if ( 0 === $rest ) {
		return true;
	}

	$mask = ( 0xFF << ( 8 - $rest ) ) & 0xFF;

	return ( ord( $address_bin[ $bytes ] ) & $mask ) === ( ord( $subnet_bin[ $bytes ] ) & $mask );
}

/**
 * Reports whether an address belongs to the site's own network.
 *
 * The ranges are written out on purpose: what the `filter_var()` range flags
 * cover has changed between PHP versions.
 *
 * @param string $address Address.
 * @return bool
 */
function apg_withdrawal_ip_is_own_network( $address ) {
	$ranges = array(
		'10.0.0.0/8',
		'172.16.0.0/12',
		'192.168.0.0/16',
		'127.0.0.0/8',
		'169.254.0.0/16',
		'100.64.0.0/10',
		'::1/128',
		'fc00::/7',
		'fe80::/10',
	);

	foreach ( $ranges as $range ) {
		if ( apg_withdrawal_ip_in_range( $address, $range ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Reads a forwarding chain from the right.
 *
 * In `a, b, c` only `c` was added by the proxy that connected to this site: the
 * visitor may have written `a` and `b`. Addresses of the site's own network are
 * further proxies and are stepped over; anything that is not an address ends the
 * walk, because nothing to its left can be told apart from what the visitor sent.
 *
 * @param string $value Header value.
 * @return string Address, or empty string.
 */
function apg_withdrawal_ip_from_chain( $value ) {
	$entries = array_reverse( array_map( 'trim', explode( ',', (string) $value ) ) );
	$nearest = '';

	foreach ( $entries as $entry ) {
		$address = apg_withdrawal_unmap_ipv4( $entry );

		if ( ! filter_var( $address, FILTER_VALIDATE_IP ) ) {
			break;
		}

		if ( ! apg_withdrawal_ip_is_own_network( $address ) ) {
			return $address;
		}

		if ( '' === $nearest ) {
			$nearest = $address;
		}
	}

	return $nearest;
}

/**
 * Resolves the client address over a `$_SERVER`-like array.
 *
 * Kept apart from the superglobal so it can be tested without a request.
 *
 * @param array $server  `$_SERVER`-like array.
 * @param array $headers Trusted proxy headers, `$_SERVER` keys.
 * @param array $proxies Trusted proxies, addresses or CIDR ranges.
 * @return string Address, or empty string when none can be determined.
 */
function apg_withdrawal_resolve_client_ip( array $server, array $headers = array(), array $proxies = array() ) {
	$remote = isset( $server['REMOTE_ADDR'] ) ? trim( (string) $server['REMOTE_ADDR'] ) : '';

	if ( ! filter_var( $remote, FILTER_VALIDATE_IP ) ) {
		return '';
	}

	$peer      = apg_withdrawal_unmap_ipv4( $remote );
	$confiable = false;

	foreach ( $proxies as $range ) {
		if ( apg_withdrawal_ip_in_range( $peer, (string) $range ) ) {
			$confiable = true;
			break;
		}
	}

	// With no declared list, only a proxy on the site's own network is believed.
	if ( ! $confiable && empty( $proxies ) ) {
		$confiable = apg_withdrawal_ip_is_own_network( $peer );
	}

	if ( $confiable ) {
		foreach ( $headers as $header ) {
			if ( empty( $server[ $header ] ) ) {
				continue;
			}

			$client = apg_withdrawal_ip_from_chain( $server[ $header ] );

			if ( '' !== $client ) {
				return $client;
			}
		}
	}

	return $peer;
}

/**
 * Returns the address of the current request.
 *
 * @return string Client IP, or empty string when none could be determined.
 */
function apg_withdrawal_get_client_ip() {
	$server = array();

	if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
		$server['REMOTE_ADDR'] = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
	}

	$headers = apg_withdrawal_trusted_proxy_headers();

	foreach ( $headers as $header ) {
		if ( isset( $_SERVER[ $header ] ) ) {
			$server[ $header ] = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
		}
	}

	$ip = apg_withdrawal_resolve_client_ip( $server, $headers, apg_withdrawal_trusted_proxies() );

	/**
	 * Filters the resolved client address.
	 *
	 * @param string $ip Address resolved from the connection and the trusted headers.
	 */
	return (string) apply_filters( 'apg_withdrawal_client_ip', $ip );
}
