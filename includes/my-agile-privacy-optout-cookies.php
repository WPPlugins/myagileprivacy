<?php
if( !defined( 'ABSPATH' ) ) { exit; }

/**
 * Privacy request cookies written by the server.
 *
 * @package    MyAgilePrivacy
 * @subpackage MyAgilePrivacy/includes
 */

/**
 * Names handled here, with the accepted value and the lifetime in seconds.
 *
 * @return array name => array( 'pattern' => string, 'max_age' => int )
 */
function map_optout_cookie_specs()
{
	$long = 400 * 86400;
	$date = '/^\d{9,11}$/D';

	return array(
		'map_ccpa_optout'    => array( 'pattern' => '/^\d{9,11}\.\d{9,11}$/D', 'max_age' => $long ),
		'map_ccpa_optout_wd' => array( 'pattern' => $date, 'max_age' => $long ),
		'map_ccpa_optout_ex' => array( 'pattern' => '/^[cg][a-z0-9_]{1,40}(\.[cg][a-z0-9_]{1,40}){0,49}$/D', 'max_age' => $long ),
		'map_ccpa_limit'     => array( 'pattern' => $date, 'max_age' => $long ),
		'map_ccpa_limit_wd'  => array( 'pattern' => $date, 'max_age' => $long ),
		'map_ccpa_prof'      => array( 'pattern' => $date, 'max_age' => $long ),
		'map_ccpa_prof_wd'   => array( 'pattern' => $date, 'max_age' => $long ),
		'map_us_refusal'     => array( 'pattern' => '/^\d{9,11}(\.r)?$/D', 'max_age' => $long ),
		'map_us_reapply'     => array( 'pattern' => $date, 'max_age' => $long ),
		'map_ccpa_renew'    => array( 'pattern' => '/^1$/D', 'max_age' => 3 * 86400 ),
		'map_user_uuid'      => array( 'pattern' => '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD', 'max_age' => $long ),
	);
}

/**
 * Whether a value is acceptable for one of the names above.
 *
 * @param string $name
 * @param string $value
 * @return bool
 */
function map_optout_cookie_is_valid( $name, $value )
{
	$specs = map_optout_cookie_specs();

	return ( is_string( $name ) && isset( $specs[ $name ] ) &&
		is_string( $value ) && strlen( $value ) <= 2048 &&
		1 === preg_match( $specs[ $name ]['pattern'], $value ) );
}

/**
 * Raw Cookie header of the current request, '' when there is none.
 *
 * @return string
 */
function map_optout_cookie_request_header()
{
	return ( isset( $_SERVER['HTTP_COOKIE'] ) && is_string( $_SERVER['HTTP_COOKIE'] ) ) ? $_SERVER['HTTP_COOKIE'] : '';
}

/**
 * Every valid value of the names above in a raw Cookie header, in the order sent.
 *
 * @param string $header
 * @return array name => list of values
 */
function map_optout_cookie_parse( $header )
{
	$found = array();

	if( !is_string( $header ) || '' === $header )
	{
		return $found;
	}

	$specs = map_optout_cookie_specs();

	foreach( explode( ';', substr( $header, 0, 65536 ) ) as $pair )
	{
		$pos = strpos( $pair, '=' );

		if( false === $pos )
		{
			continue;
		}

		$name  = trim( substr( $pair, 0, $pos ) );
		$value = trim( substr( $pair, $pos + 1 ) );

		if( isset( $specs[ $name ] ) && map_optout_cookie_is_valid( $name, $value ) )
		{
			$found[ $name ][] = $value;
		}
	}

	return $found;
}

/**
 * Compares two strings of digits as numbers: -1, 0 or 1.
 *
 * @param string $a
 * @param string $b
 * @return int
 */
function map_optout_cookie_num_cmp( $a, $b )
{
	$a = ltrim( (string) $a, '0' );
	$b = ltrim( (string) $b, '0' );

	if( strlen( $a ) !== strlen( $b ) )
	{
		return ( strlen( $a ) < strlen( $b ) ) ? -1 : 1;
	}

	$cmp = strcmp( $a, $b );

	return ( $cmp < 0 ) ? -1 : ( ( $cmp > 0 ) ? 1 : 0 );
}

/**
 * Date in seconds carried by a value: the opt-out date for the sign, the value itself otherwise.
 *
 * @param string $name
 * @param string $value
 * @return string
 */
function map_optout_cookie_date( $name, $value )
{
	if( 'map_ccpa_optout' === $name )
	{
		$parts = explode( '.', $value );

		return $parts[0];
	}

	return $value;
}

/**
 * One value per name: the most recent date, the exceptions present in every copy, the first code.
 *
 * @param array $found map_optout_cookie_parse() output
 * @return array name => value
 */
function map_optout_cookie_pick( $found )
{
	$picked = array();

	if( !is_array( $found ) )
	{
		return $picked;
	}

	foreach( $found as $name => $values )
	{
		if( !is_array( $values ) || empty( $values ) )
		{
			continue;
		}

		$values = array_values( $values );

		if( 'map_ccpa_optout_ex' === $name )
		{
			$common = explode( '.', $values[0] );

			foreach( $values as $value )
			{
				$common = array_values( array_intersect( $common, explode( '.', $value ) ) );
			}

			$picked[ $name ] = empty( $common ) ? null : implode( '.', array_unique( $common ) );
			continue;
		}

		if( 'map_user_uuid' === $name || 'map_ccpa_renew' === $name )
		{
			$picked[ $name ] = strtolower( $values[0] );
			continue;
		}

		$best = $values[0];

		foreach( $values as $value )
		{
			if( 'map_ccpa_optout' === $name )
			{
				$a = explode( '.', $value );
				$b = explode( '.', $best );
				$cmp = map_optout_cookie_num_cmp( $a[0], $b[0] );

				if( $cmp > 0 || ( 0 === $cmp && map_optout_cookie_num_cmp( $a[1], $b[1] ) > 0 ) )
				{
					$best = $value;
				}
			}
			elseif( 'map_us_refusal' === $name )
			{
				$a = explode( '.', $value );
				$b = explode( '.', $best );
				$cmp = map_optout_cookie_num_cmp( $a[0], $b[0] );

				if( $cmp > 0 || ( 0 === $cmp && count( $a ) > count( $b ) ) )
				{
					$best = $value;
				}
			}
			elseif( map_optout_cookie_num_cmp( $value, $best ) > 0 )
			{
				$best = $value;
			}
		}

		$picked[ $name ] = $best;
	}

	return $picked;
}

/**
 * Whether the withdrawal prevails over the request it withdraws; on equal dates the request prevails.
 *
 * @param array  $picked map_optout_cookie_pick() output
 * @param string $request_name
 * @param string $withdrawal_name
 * @return bool
 */
function map_optout_cookie_withdrawal_prevails( $picked, $request_name, $withdrawal_name )
{
	if( !isset( $picked[ $withdrawal_name ] ) || !is_string( $picked[ $withdrawal_name ] ) )
	{
		return false;
	}

	if( !isset( $picked[ $request_name ] ) || !is_string( $picked[ $request_name ] ) )
	{
		return true;
	}

	return ( map_optout_cookie_num_cmp(
		$picked[ $withdrawal_name ],
		map_optout_cookie_date( $request_name, $picked[ $request_name ] )
	) > 0 );
}

/**
 * State carried by a raw Cookie header.
 *
 * @param string|null $header raw header, the current request when null
 * @return array {
 *   bool   optout          valid opt-out sign
 *   bool   withdrawn       withdrawal of the opt-out prevails
 *   bool   limit           valid request to limit
 *   bool   limit_withdrawn withdrawal of the request to limit prevails
 *   bool   prof            valid request to opt out of profiling
 *   bool   prof_withdrawn  withdrawal of the request to opt out of profiling prevails
 *   string code            browser privacy ID, '' when absent
 * }
 */
function map_optout_cookie_state( $header = null )
{
	if( null === $header )
	{
		$header = map_optout_cookie_request_header();
	}

	$picked = map_optout_cookie_pick( map_optout_cookie_parse( $header ) );

	$withdrawn       = map_optout_cookie_withdrawal_prevails( $picked, 'map_ccpa_optout', 'map_ccpa_optout_wd' );
	$limit_withdrawn = map_optout_cookie_withdrawal_prevails( $picked, 'map_ccpa_limit', 'map_ccpa_limit_wd' );
	$prof_withdrawn  = map_optout_cookie_withdrawal_prevails( $picked, 'map_ccpa_prof', 'map_ccpa_prof_wd' );

	return array(
		'optout'          => ( isset( $picked['map_ccpa_optout'] ) && !$withdrawn ),
		'withdrawn'       => $withdrawn,
		'limit'           => ( isset( $picked['map_ccpa_limit'] ) && !$limit_withdrawn ),
		'limit_withdrawn' => $limit_withdrawn,
		'prof'            => ( isset( $picked['map_ccpa_prof'] ) && !$prof_withdrawn ),
		'prof_withdrawn'  => $prof_withdrawn,
		'code'            => isset( $picked['map_user_uuid'] ) ? $picked['map_user_uuid'] : '',
	);
}

/**
 * Cookies a renewal writes back.
 *
 * @param string     $header raw Cookie header
 * @param bool|array $first  names just written, whose date becomes $now; true, from an older script, dates the newest one
 * @param int        $now
 * @return array name => array( 'value' => string|null, 'max_age' => int, 'dup' => bool ); null deletes
 */
function map_optout_cookie_renewal( $header, $first, $now )
{
	$specs    = map_optout_cookie_specs();
	$found    = map_optout_cookie_parse( $header );
	$picked   = map_optout_cookie_pick( $found );
	$now      = (string) (int) $now;
	$requests = array( 'map_ccpa_optout', 'map_ccpa_optout_wd', 'map_ccpa_limit', 'map_ccpa_limit_wd', 'map_ccpa_prof', 'map_ccpa_prof_wd' );
	$dated    = array_merge( $requests, array( 'map_us_refusal', 'map_us_reapply' ) );

	if( is_array( $first ) )
	{
		foreach( $first as $name )
		{
			if( is_string( $name ) && in_array( $name, $dated, true ) && isset( $picked[ $name ] ) )
			{
				if( 'map_us_refusal' === $name )
				{
					$picked[ $name ] = $now . ( ( '.r' === substr( $picked[ $name ], -2 ) ) ? '.r' : '' );
				}
				else
				{
					$picked[ $name ] = ( 'map_ccpa_optout' === $name ) ? $now . '.' . $now : $now;
				}
			}
		}
	}
	elseif( true === $first )
	{
		$newest = null;

		foreach( $requests as $name )
		{
			if( isset( $picked[ $name ] ) && ( null === $newest || map_optout_cookie_num_cmp( map_optout_cookie_date( $name, $picked[ $name ] ), $newest ) > 0 ) )
			{
				$newest = map_optout_cookie_date( $name, $picked[ $name ] );
			}
		}

		foreach( $requests as $name )
		{
			if( null !== $newest && isset( $picked[ $name ] ) && 0 === map_optout_cookie_num_cmp( map_optout_cookie_date( $name, $picked[ $name ] ), $newest ) )
			{
				$picked[ $name ] = ( 'map_ccpa_optout' === $name ) ? $now . '.' . $now : $now;
			}
		}
	}

	$out = array();

	foreach( array( 'map_ccpa_optout' => 'map_ccpa_optout_wd', 'map_ccpa_limit' => 'map_ccpa_limit_wd', 'map_ccpa_prof' => 'map_ccpa_prof_wd' ) as $request => $withdrawal )
	{
		if( !isset( $picked[ $request ] ) || !isset( $picked[ $withdrawal ] ) )
		{
			continue;
		}

		if( map_optout_cookie_withdrawal_prevails( $picked, $request, $withdrawal ) )
		{
			$out[ $request ] = null;
			unset( $picked[ $request ] );
		}
		else
		{
			$out[ $withdrawal ] = null;
			unset( $picked[ $withdrawal ] );
		}
	}

	foreach( $dated as $name )
	{
		if( isset( $picked[ $name ] ) )
		{
			$out[ $name ] = $picked[ $name ];
		}
	}

	if( array_key_exists( 'map_ccpa_optout_ex', $picked ) )
	{
		if( isset( $picked['map_ccpa_optout'] ) && null !== $picked['map_ccpa_optout_ex'] )
		{
			$out['map_ccpa_optout_ex'] = $picked['map_ccpa_optout_ex'];
		}
		elseif( isset( $picked['map_ccpa_optout_wd'] ) || null === $picked['map_ccpa_optout_ex'] )
		{
			$out['map_ccpa_optout_ex'] = null;
		}
	}

	if( isset( $picked['map_user_uuid'] ) && count( array_intersect( $requests, array_keys( $picked ) ) ) > 0 )
	{
		$out['map_user_uuid'] = $picked['map_user_uuid'];
	}

	$out['map_ccpa_renew'] = '1';

	$result = array();

	foreach( $out as $name => $value )
	{
		$result[ $name ] = array(
			'value'   => $value,
			'max_age' => ( null === $value ) ? 0 : $specs[ $name ]['max_age'],
			'dup'     => ( isset( $found[ $name ] ) && count( $found[ $name ] ) > 1 ),
		);
	}

	return $result;
}

/**
 * Option reader for both loaders.
 *
 * @param string $name
 * @param mixed  $default
 * @return mixed
 */
function map_optout_cookie_get_option( $name, $default )
{
	if( function_exists( 'map_api_get_option' ) )
	{
		return map_api_get_option( $name, $default );
	}

	if( class_exists( 'MyAgilePrivacy', false ) )
	{
		return MyAgilePrivacy::get_option( $name, $default );
	}

	if( function_exists( 'get_option' ) )
	{
		return get_option( $name, $default );
	}

	return $default;
}

/**
 * Attributes shared by every cookie of a response, the same the frontend script applies.
 *
 * @return array {
 *   string domain  cookie domain without the leading dot, '' when there is none
 *   bool   applies the request host is the domain or one of its subdomains
 *   bool   secure
 *   bool   cleanup host-only copies can be removed on this installation
 * }
 */
function map_optout_cookie_context()
{
	$host = ( isset( $_SERVER['HTTP_HOST'] ) && is_string( $_SERVER['HTTP_HOST'] ) ) ? strtolower( trim( $_SERVER['HTTP_HOST'] ) ) : '';
	$host = preg_replace( '/:\d+$/D', '', $host );

	if( !is_string( $host ) || !preg_match( '/^[a-z0-9]([a-z0-9.-]{0,251}[a-z0-9])?$/D', $host ) )
	{
		$host = '';
	}

	$domain  = '';
	$rconfig = map_optout_cookie_get_option( defined( 'MAP_PLUGIN_RCONFIG' ) ? MAP_PLUGIN_RCONFIG : '', array() );

	if( is_array( $rconfig ) && isset( $rconfig['cookie_domain'] ) && is_string( $rconfig['cookie_domain'] ) )
	{
		$candidate = trim( $rconfig['cookie_domain'] );

		if( preg_match( '/^\.?([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/iD', $candidate ) )
		{
			$domain = strtolower( ltrim( $candidate, '.' ) );
		}
	}

	$applies = ( '' !== $domain && '' !== $host &&
		( $host === $domain || substr( $host, -( strlen( $domain ) + 1 ) ) === '.' . $domain ) );

	$secure = ( function_exists( 'is_ssl' ) && is_ssl() );

	if( !$secure )
	{
		$home   = map_optout_cookie_get_option( 'home', '' );
		$parsed = is_string( $home ) ? parse_url( $home ) : false;
		$secure = ( is_array( $parsed ) && isset( $parsed['scheme'] ) && 'https' === strtolower( $parsed['scheme'] ) );
	}

	$cleanup = true;

	if( function_exists( 'is_multisite' ) && is_multisite() )
	{
		$cleanup = ( function_exists( 'is_subdomain_install' ) && is_subdomain_install() );
	}

	return array(
		'domain'  => $domain,
		'applies' => $applies,
		'secure'  => $secure,
		'cleanup' => $cleanup,
	);
}

/**
 * One Set-Cookie value, '' when name or value are not acceptable. A null value deletes.
 *
 * @param string      $name
 * @param string|null $value
 * @param int         $max_age seconds
 * @param array       $ctx     map_optout_cookie_context() output
 * @param bool        $host_only
 * @return string
 */
function map_optout_cookie_line( $name, $value, $max_age, $ctx, $host_only = false )
{
	if( !is_string( $name ) || !preg_match( '/^[A-Za-z0-9_-]{1,128}$/D', $name ) || !is_array( $ctx ) )
	{
		return '';
	}

	if( null === $value )
	{
		$value   = '';
		$max_age = 0;
	}

	if( !is_string( $value ) || ( !preg_match( '/^[A-Za-z0-9._-]{0,2048}$/D', $value ) && !map_optout_cookie_is_date( $name, $value ) ) )
	{
		return '';
	}

	$max_age = max( 0, (int) $max_age );
	$expires = ( $max_age > 0 ) ? gmdate( 'D, d M Y H:i:s', time() + $max_age ) . ' GMT' : 'Thu, 01 Jan 1970 00:00:00 GMT';

	$line = $name . '=' . $value . '; Expires=' . $expires . '; Max-Age=' . $max_age . '; Path=/';

	if( !$host_only && !empty( $ctx['applies'] ) && isset( $ctx['domain'] ) && is_string( $ctx['domain'] ) && '' !== $ctx['domain'] )
	{
		$line .= '; Domain=.' . $ctx['domain'];
	}

	if( !empty( $ctx['secure'] ) )
	{
		$line .= '; Secure';
	}

	return $line . '; SameSite=Lax';
}

/**
 * Writes or deletes one cookie with the frontend attributes, host-only copy included; null deletes.
 *
 * @param string      $name
 * @param string|null $value
 * @param int         $max_age seconds
 * @param array|null  $ctx     map_optout_cookie_context() output, computed when null
 * @param bool        $drop_host_only
 * @return bool
 */
function map_optout_cookie_send( $name, $value, $max_age, $ctx = null, $drop_host_only = false )
{
	if( headers_sent() )
	{
		return false;
	}

	if( !is_array( $ctx ) )
	{
		$ctx = map_optout_cookie_context();
	}

	$line = map_optout_cookie_line( $name, $value, $max_age, $ctx );

	if( '' === $line )
	{
		return false;
	}

	if( !empty( $ctx['applies'] ) && !empty( $ctx['cleanup'] ) && ( null === $value || $drop_host_only ) )
	{
		header( 'Set-Cookie: ' . map_optout_cookie_line( $name, null, 0, $ctx, true ), false );
	}

	header( 'Set-Cookie: ' . $line, false );

	return true;
}

/**
 * Browser privacy ID: the one of the consent cookie, then the one in the request when valid, otherwise a new UUID v4 when $generate.
 *
 * @param bool $generate
 * @return string
 */
function map_optout_cookie_code( $generate = true )
{
	$u = map_optout_cookie_u();

	if( '' !== $u )
	{
		return $u;
	}

	$state = map_optout_cookie_state();

	if( '' !== $state['code'] || !$generate )
	{
		return $state['code'];
	}

	return map_optout_cookie_uuid();
}

/**
 * Browser privacy ID kept in the consent cookie of the request, '' when there is none or it cannot be read.
 *
 * @param string|null $header raw Cookie header, the one of the current request when null
 * @param int|null    $now    milliseconds, the current time when null
 * @return string
 */
function map_optout_cookie_u( $header = null, $now = null )
{
	try
	{
		if( !class_exists( 'MAP_Consent_Cookie', false ) || !class_exists( 'MAP_Consent_State', false ) || !MAP_Consent_Cookie::supported() )
		{
			return '';
		}

		if( null === $header )
		{
			$header = map_optout_cookie_request_header();
		}

		if( !is_string( $header ) || '' === $header )
		{
			return '';
		}

		$copies = array();

		foreach( explode( ';', substr( $header, 0, 65536 ) ) as $pair )
		{
			$pos = strpos( $pair, '=' );

			if( false !== $pos && 'map_c' === trim( substr( $pair, 0, $pos ) ) )
			{
				$copies[] = trim( substr( $pair, $pos + 1 ) );
			}
		}

		if( !count( $copies ) )
		{
			return '';
		}

		$gen = MAP_Consent_State::gen_from_db();

		if( '' === $gen || !MAP_Consent_State::mode_on( $gen ) )
		{
			return '';
		}

		if( !is_int( $now ) )
		{
			$now = time() * 1000;
		}

		$ctx  = MAP_Consent_Cookie::ctx_from_config( array( 'cookie_reset_timestamp' => $gen ), array( 'now' => $now ) );
		$attr = map_optout_cookie_context();

		$ctx['cookieDomain']        = !empty( $attr['applies'] );
		$ctx['cookieDomainOffHost'] = ( '' !== $attr['domain'] && !$ctx['cookieDomain'] );

		$c = null;

		foreach( $copies as $value )
		{
			$one = MAP_Consent_Cookie::decode_c( $value, $now, $ctx );

			if( !is_array( $one ) || isset( $one['fail'] ) )
			{
				return '';
			}

			$c = ( null === $c ) ? $one : MAP_Consent_Cookie::merge_copies( $c, $one, $now, $ctx );

			if( !is_array( $c ) || isset( $c['fail'] ) )
			{
				return '';
			}
		}

		if( !isset( $c['sec']['u'] ) || !is_string( $c['sec']['u'] ) )
		{
			return '';
		}

		$uuid = strtolower( MAP_Consent_Cookie::u_to_uuid( $c['sec']['u'] ) );

		return map_optout_cookie_is_valid( 'map_user_uuid', $uuid ) ? $uuid : '';
	}
	catch( Exception $e )
	{
		return '';
	}
	catch( Error $e )
	{
		return '';
	}
}

/**
 * The cookies of a renewal with the browser privacy ID given, written next to a request the renewal sends back.
 *
 * @param array  $items map_optout_cookie_renewal() output
 * @param string $code
 * @return array
 */
function map_optout_cookie_with_code( $items, $code )
{
	if( !is_array( $items ) || !map_optout_cookie_is_valid( 'map_user_uuid', $code ) )
	{
		return $items;
	}

	foreach( array( 'map_ccpa_optout', 'map_ccpa_optout_wd', 'map_ccpa_limit', 'map_ccpa_limit_wd', 'map_ccpa_prof', 'map_ccpa_prof_wd' ) as $name )
	{
		if( isset( $items[ $name ]['value'] ) && is_string( $items[ $name ]['value'] ) )
		{
			$specs = map_optout_cookie_specs();

			$items['map_user_uuid'] = array(
				'value'   => $code,
				'max_age' => $specs['map_user_uuid']['max_age'],
				'dup'     => ( isset( $items['map_user_uuid']['dup'] ) && true === $items['map_user_uuid']['dup'] ),
			);

			return $items;
		}
	}

	return $items;
}

/**
 * New UUID v4, lower case.
 *
 * @return string
 */
function map_optout_cookie_uuid()
{
	$bytes = '';

	if( function_exists( 'random_bytes' ) )
	{
		try
		{
			$bytes = random_bytes( 16 );
		}
		catch( Exception $e )
		{
			$bytes = '';
		}
		catch( Error $e )
		{
			$bytes = '';
		}
	}

	if( is_string( $bytes ) && 16 === strlen( $bytes ) )
	{
		$bytes[6] = chr( ( ord( $bytes[6] ) & 0x0f ) | 0x40 );
		$bytes[8] = chr( ( ord( $bytes[8] ) & 0x3f ) | 0x80 );
		$hex = bin2hex( $bytes );

		return substr( $hex, 0, 8 ) . '-' . substr( $hex, 8, 4 ) . '-' . substr( $hex, 12, 4 ) . '-' . substr( $hex, 16, 4 ) . '-' . substr( $hex, 20, 12 );
	}

	if( function_exists( 'wp_generate_uuid4' ) )
	{
		$uuid = strtolower( (string) wp_generate_uuid4() );

		if( map_optout_cookie_is_valid( 'map_user_uuid', $uuid ) )
		{
			return $uuid;
		}
	}

	return sprintf( '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
		mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff ),
		mt_rand( 0, 0xffff ),
		mt_rand( 0, 0x0fff ) | 0x4000,
		mt_rand( 0, 0x3fff ) | 0x8000,
		mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff )
	);
}

/**
 * Whether the request is accepted.
 *
 * @return bool
 */
function map_optout_cookie_token_ok()
{
	if( !defined( 'AUTH_KEY' ) || !defined( 'AUTH_SALT' ) || !function_exists( 'hash_hmac' ) )
	{
		return false;
	}

	$expected = hash_hmac( 'sha256', 'map_api_v1', AUTH_KEY . AUTH_SALT );

	return ( isset( $_POST['map_api_token'] ) && is_string( $_POST['map_api_token'] ) && '' !== $_POST['map_api_token'] &&
		is_string( $expected ) && hash_equals( $expected, $_POST['map_api_token'] ) );
}

/**
 * Renewal of the privacy request cookies; nothing stored.
 *
 * @return array( 'status' => int, 'body' => array )
 */
function map_optout_cookie_handle_renew()
{
	if( !headers_sent() )
	{
		if( function_exists( 'header_remove' ) )
		{
			header_remove( 'Access-Control-Allow-Origin' );
		}

		header( 'Cache-Control: private, no-store' );
	}

	if( !isset( $_SERVER['REQUEST_METHOD'] ) || !is_string( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== strtoupper( $_SERVER['REQUEST_METHOD'] ) )
	{
		return array( 'status' => 405, 'body' => array( 'success' => false ) );
	}

	if( !map_optout_cookie_token_ok() )
	{
		return array( 'status' => 403, 'body' => array( 'success' => false, 'message' => 'Invalid token' ) );
	}

	$first  = map_optout_cookie_first_param( isset( $_POST['first'] ) ? $_POST['first'] : null );
	$ctx    = map_optout_cookie_context();
	$sent   = false;
	$header = map_optout_cookie_request_header();
	$items  = map_optout_cookie_with_code( map_optout_cookie_renewal( $header, $first, time() ), map_optout_cookie_u( $header ) );

	foreach( $items as $name => $item )
	{
		if( map_optout_cookie_send( $name, $item['value'], $item['max_age'], $ctx, $item['dup'] ) )
		{
			$sent = true;
		}
	}

	if( !$sent )
	{
		return array( 'status' => 500, 'body' => array( 'success' => false ) );
	}

	return array( 'status' => 200, 'body' => array( 'success' => true ) );
}

/**
 * The first parameter of a renewal: the list of names just written, true for the older form '1', false otherwise.
 *
 * @param mixed $raw
 * @return bool|array
 */
function map_optout_cookie_first_param( $raw )
{
	if( !is_string( $raw ) || '' === $raw )
	{
		return false;
	}

	if( '1' === $raw )
	{
		return true;
	}

	if( !preg_match( '/^(optout|wd|limit|limit_wd|prof|prof_wd|refusal|reapply)(,(optout|wd|limit|limit_wd|prof|prof_wd|refusal|reapply)){0,7}$/D', $raw ) )
	{
		return false;
	}

	$names = array(
		'optout'   => 'map_ccpa_optout',
		'wd'       => 'map_ccpa_optout_wd',
		'limit'    => 'map_ccpa_limit',
		'limit_wd' => 'map_ccpa_limit_wd',
		'prof'     => 'map_ccpa_prof',
		'prof_wd'  => 'map_ccpa_prof_wd',
		'refusal'  => 'map_us_refusal',
		'reapply'  => 'map_us_reapply',
	);

	$first = array();

	foreach( array_unique( explode( ',', $raw ) ) as $key )
	{
		$first[] = $names[ $key ];
	}

	return $first;
}

/**
 * admin-ajax entry of the renewal, for sites where api/api.php cannot be reached.
 *
 * @return void
 */
function map_optout_cookie_ajax_renew()
{
	$result = map_optout_cookie_handle_renew();

	if( function_exists( 'status_header' ) )
	{
		status_header( $result['status'] );
	}

	wp_send_json( $result['body'] );
}

if( !( defined( 'SHORTINIT' ) && SHORTINIT ) && function_exists( 'add_action' ) )
{
	add_action( 'wp_ajax_nopriv_map_optout_renew', 'map_optout_cookie_ajax_renew' );
	add_action( 'wp_ajax_map_optout_renew', 'map_optout_cookie_ajax_renew' );
}

/**
 * Whether a value is the date of one of the two generation date cookies.
 *
 * @param string $name
 * @param string $value
 * @return bool
 */
function map_optout_cookie_is_date( $name, $value )
{
	return is_string( $name ) && is_string( $value )
		&& 1 === preg_match( '/^map_(last_c_m|form)_date_[1-9][0-9]{0,11}$/D', $name )
		&& 1 === preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{3}Z$/D', $value );
}
