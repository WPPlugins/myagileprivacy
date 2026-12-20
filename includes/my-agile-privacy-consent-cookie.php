<?php
if( !defined( 'ABSPATH' ) ) { exit; }

/**
 * Consent cookie codec.
 *
 * @package    MyAgilePrivacy
 * @subpackage MyAgilePrivacy/includes
 */

class MAP_Consent_Cookie_Syntax_Fail extends Exception {}

final class MAP_Consent_Cookie {

	const MAP_DAY = 86400000;
	const MAP_TRACE_KEEP = 15000;
	const MAP_HOUR = 3600000;
	const MAP_MAX_T = 4102444800000;
	const MAP_MAX_S = 4102444800;
	const MAP_CAP_C = 2048;
	const MAP_CAP_T = 512;
	const MAP_E_MAX = 1500;
	const MAP_B64 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
	const MAP_CM_EXTRA_MAX = 16;
	const MAP_CODEC_ID = 'c466d7aeae343a2e';

	public static function supported() { return 8 === PHP_INT_SIZE; }

	public static function sec_order() { return array( 'u', 'O', 'P', 'L', 'M', 'F', 'G', 'E', 'R', 'A', 'f', 'y', 'q', 'D' ); }
	public static function sec_x() { return array( 'u', 'O', 'P', 'L', 'M', 'F', 'G', 'E', 'R', 'A', 'f' ); }
	public static function blk_order() { return array( 'a', 's', 'x', 'k', 'j', 'Y', 'g', 'm', 'l', 'e', 'd', 'h', 'i', 'o', 'w', 'b', 'r', 'c', 'f', 'v' ); }
	public static function blk_x() { return array( 'a', 'g', 'm', 'l', 'i', 'w', 'b', 'r' ); }
	public static function t_order() { return array( 'z', 't', 'e', 'n', 'p' ); }
	public static function m6() { return array( 'm' => 6 ); }
	public static function d400() { return array( 'ms' => 400 * self::MAP_DAY ); }

	public static function cm_keys( $L )
	{
		if( 'g' === $L ) return array( 'ad_storage', 'ad_user_data', 'ad_personalization', 'analytics_storage', 'functionality_storage', 'personalization_storage', 'security_storage' );
		if( 'm' === $L ) return array( 'microsoft_ad_storage' );
		return array( 'clarity_ad_storage', 'clarity_analytics_storage' );
	}

	public static function cm_governed()
	{
		return array_merge( array_slice( self::cm_keys( 'g' ), 0, 4 ), self::cm_keys( 'm' ), self::cm_keys( 'l' ) );
	}

	public static function cm_name( $L )
	{
		if( 'g' === $L ) return 'map_consent_status';
		if( 'm' === $L ) return 'map_microsoft_consent_status';
		return 'map_clarity_consent_status';
	}

	public static function usa()
	{
		return array( array( 'O', 'map_ccpa_optout' ), array( 'P', 'map_ccpa_optout_wd' ), array( 'L', 'map_ccpa_limit' ), array( 'M', 'map_ccpa_limit_wd' ),
			array( 'F', 'map_ccpa_prof' ), array( 'G', 'map_ccpa_prof_wd' ), array( 'E', 'map_ccpa_optout_ex' ), array( 'R', 'map_us_refusal' ), array( 'A', 'map_us_reapply' ) );
	}

	public static function usa_pat( $name )
	{
		$date = '/^\d{9,11}$/D';
		$p = array(
			'map_ccpa_optout'    => '/^\d{9,11}\.\d{9,11}$/D',
			'map_ccpa_optout_wd' => $date,
			'map_ccpa_optout_ex' => '/^[cg][a-z0-9_]{1,40}(\.[cg][a-z0-9_]{1,40}){0,49}$/D',
			'map_ccpa_limit'     => $date,
			'map_ccpa_limit_wd'  => $date,
			'map_ccpa_prof'      => $date,
			'map_ccpa_prof_wd'   => $date,
			'map_us_refusal'     => '/^\d{9,11}(\.r)?$/D',
			'map_us_reapply'     => $date,
			'map_user_uuid'      => '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD',
		);
		return $p[ $name ];
	}

	public static function has( $o, $k ) { return is_array( $o ) && array_key_exists( $k, $o ); }
	public static function sub( $s, $start, $len = null ) { return (string) ( null === $len ? substr( $s, $start ) : substr( $s, $start, $len ) ); }
	public static function enc36( $n ) { return base_convert( (string) $n, 10, 36 ); }
	public static function dec36( $s ) { return (int) base_convert( $s, 36, 10 ); }
	public static function floor_s( $ms ) { $ms = (int) $ms; return (int) ( ( $ms - ( $ms % 1000 ) ) / 1000 ); }
	public static function cmp_int( $a, $b ) { return ( $a < $b ) ? -1 : ( ( $a > $b ) ? 1 : 0 ); }
	public static function cmp_pair( $a, $b ) { return strcmp( $a[0], $b[0] ); }

	public static function add_months( $ms, $n )
	{
		$ms  = (int) $ms;
		$rem = $ms % 1000;
		$sec = self::floor_s( $ms );
		$y   = (int) gmdate( 'Y', $sec );
		$m   = (int) gmdate( 'n', $sec ) - 1 + $n;
		$d   = (int) gmdate( 'j', $sec );
		$y  += (int) floor( $m / 12 );
		$m   = ( ( $m % 12 ) + 12 ) % 12;
		$dim = (int) gmdate( 't', gmmktime( 0, 0, 0, $m + 1, 1, $y ) );
		if( $d > $dim ) $d = $dim;
		return gmmktime( (int) gmdate( 'G', $sec ), (int) gmdate( 'i', $sec ), (int) gmdate( 's', $sec ), $m + 1, $d, $y ) * 1000 + $rem;
	}

	public static function limit( $now, $dur ) { return isset( $dur['m'] ) ? self::add_months( $now + self::MAP_DAY, $dur['m'] ) + self::MAP_DAY : $now + self::MAP_DAY + $dur['ms']; }
	public static function clamp( $now, $dur ) { return isset( $dur['m'] ) ? self::add_months( $now, $dur['m'] ) : $now + $dur['ms']; }

	public static function iso( $t ) { return gmdate( 'Y-m-d\TH:i:s', self::floor_s( $t ) ) . sprintf( '.%03dZ', $t % 1000 ); }

	public static function parse_iso( $s )
	{
		if( !is_string( $s ) || !preg_match( '/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})\.(\d{3})Z$/D', $s, $m ) ) return null;
		$sec = gmmktime( (int) $m[4], (int) $m[5], (int) $m[6], (int) $m[2], (int) $m[3], (int) $m[1] );
		if( false === $sec ) return null;
		$t = $sec * 1000 + (int) $m[7];
		if( $t < 0 || $t > self::MAP_MAX_T || self::iso( $t ) !== $s ) return null;
		return $t;
	}

	public static function gmt( $t ) { return gmdate( 'D, d M Y H:i:s', self::floor_s( $t ) ) . ' GMT'; }

	public static function parse_gmt( $s )
	{
		if( !is_string( $s ) || !preg_match( '/^(Sun|Mon|Tue|Wed|Thu|Fri|Sat), (\d{2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) (\d{4}) (\d{2}):(\d{2}):(\d{2}) GMT$/D', $s, $m ) ) return null;
		$months = array( 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' );
		$mon = array_search( $m[3], $months, true );
		if( false === $mon ) return null;
		$sec = gmmktime( (int) $m[5], (int) $m[6], (int) $m[7], $mon + 1, (int) $m[2], (int) $m[4] );
		if( false === $sec ) return null;
		$t = $sec * 1000;
		if( $t < 0 || $t > self::MAP_MAX_T || self::gmt( $t ) !== $s ) return null;
		return $t;
	}

	public static function bytes_to_b64u( $b )
	{
		$out = '';
		$n   = count( $b );
		for( $i = 0; $i < $n; $i += 3 )
		{
			$v    = ( $b[ $i ] << 16 ) | ( ( $i + 1 < $n ? $b[ $i + 1 ] : 0 ) << 8 ) | ( $i + 2 < $n ? $b[ $i + 2 ] : 0 );
			$take = ( $i + 2 < $n ) ? 4 : ( ( $i + 1 < $n ) ? 3 : 2 );
			$four = substr( self::MAP_B64, ( $v >> 18 ) & 63, 1 ) . substr( self::MAP_B64, ( $v >> 12 ) & 63, 1 ) . substr( self::MAP_B64, ( $v >> 6 ) & 63, 1 ) . substr( self::MAP_B64, $v & 63, 1 );
			$out .= substr( $four, 0, $take );
		}
		return $out;
	}

	public static function b64u_to_bytes( $s )
	{
		$bits = 0;
		$acc  = 0;
		$out  = array();
		$len  = strlen( $s );
		for( $i = 0; $i < $len; $i++ )
		{
			$v = strpos( self::MAP_B64, $s[ $i ] );
			if( false === $v ) return null;
			$acc   = ( ( $acc << 6 ) | $v ) & 0xffffff;
			$bits += 6;
			if( $bits >= 8 ) { $bits -= 8; $out[] = ( $acc >> $bits ) & 255; }
		}
		return $out;
	}

	public static function uuid_bytes_ok( $b ) { return is_array( $b ) && 16 === count( $b ) && 4 === ( $b[6] >> 4 ) && 0x80 === ( $b[8] & 0xc0 ); }

	public static function parse_u( $s )
	{
		if( !preg_match( '/^[A-Za-z0-9_-]{22}$/D', $s ) ) return null;
		$b = self::b64u_to_bytes( $s );
		return ( self::uuid_bytes_ok( $b ) && self::bytes_to_b64u( $b ) === $s ) ? $s : null;
	}

	public static function uuid_to_u( $hex )
	{
		$h = strtolower( str_replace( '-', '', $hex ) );
		$b = array();
		for( $i = 0; $i < 32; $i += 2 ) $b[] = hexdec( substr( $h, $i, 2 ) );
		return self::uuid_bytes_ok( $b ) ? self::bytes_to_b64u( $b ) : null;
	}

	public static function u_to_uuid( $u )
	{
		$h = '';
		foreach( self::b64u_to_bytes( $u ) as $byte ) $h .= sprintf( '%02x', $byte );
		return substr( $h, 0, 8 ) . '-' . substr( $h, 8, 4 ) . '-' . substr( $h, 12, 4 ) . '-' . substr( $h, 16, 4 ) . '-' . substr( $h, 20 );
	}

	public static function pget( $o, $prop, $k )
	{
		if( !isset( $o[ $prop ] ) ) return null;
		foreach( $o[ $prop ] as $p ) if( $p[0] === $k ) return $p[1];
		return null;
	}

	public static function pset( &$o, $prop, $k, $v )
	{
		if( !isset( $o[ $prop ] ) ) $o[ $prop ] = array();
		foreach( $o[ $prop ] as $i => $p ) { if( $p[0] === $k ) { $o[ $prop ][ $i ][1] = $v; return; } }
		$o[ $prop ][] = array( $k, $v );
	}

	public static function pdel( &$o, $prop, $k )
	{
		if( !isset( $o[ $prop ] ) ) return;
		$keep = array();
		foreach( $o[ $prop ] as $p ) if( $p[0] !== $k ) $keep[] = $p;
		if( count( $keep ) ) $o[ $prop ] = $keep; else unset( $o[ $prop ] );
	}

	public static function canon( $x )
	{
		if( null === $x ) return 'null';
		if( is_array( $x ) )
		{
			if( 0 === count( $x ) ) return '[]';
			$out = array();
			if( array_keys( $x ) === range( 0, count( $x ) - 1 ) )
			{
				foreach( $x as $v ) $out[] = self::canon( $v );
				return '[' . implode( ',', $out ) . ']';
			}
			$keys = array();
			foreach( array_keys( $x ) as $k ) $keys[] = (string) $k;
			usort( $keys, 'strcmp' );
			foreach( $keys as $k ) $out[] = json_encode( $k, JSON_UNESCAPED_SLASHES ) . ':' . self::canon( $x[ $k ] );
			return '{' . implode( ',', $out ) . '}';
		}
		if( is_bool( $x ) ) return $x ? 'true' : 'false';
		if( is_int( $x ) ) return (string) $x;
		if( is_string( $x ) ) return json_encode( $x, JSON_UNESCAPED_SLASHES );
		throw new Exception( 'canon: unexpected ' . gettype( $x ) );
	}

	public static function fail( $why ) { return array( 'fail' => $why ); }

	public static function need_time( $s, $max = self::MAP_MAX_T )
	{
		if( !preg_match( '/^(0|[1-9a-z][0-9a-z]{0,8})$/D', $s ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
		$t = self::dec36( $s );
		if( $t > $max ) throw new MAP_Consent_Cookie_Syntax_Fail();
		return $t;
	}

	public static function need_q( $s )
	{
		if( !preg_match( '/^(0|[1-9a-z][0-9a-z]{0,8})$/D', $s ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
		return self::dec36( $s );
	}

	public static function uniq_sorted( $list )
	{
		$s = array_values( $list );
		usort( $s, 'strcmp' );
		$out = array();
		foreach( $s as $i => $v ) if( 0 === $i || $v !== $s[ $i - 1 ] ) $out[] = $v;
		return $out;
	}

	public static function is_int_id( $s ) { return 1 === preg_match( '/^(0|[1-9][0-9]{0,14})$/D', $s ); }
	public static function is_raw_id( $s ) { return 1 === preg_match( '/^[A-Za-z0-9_]{1,64}$/D', $s ); }

	public static function parse_ids( $body, $ints )
	{
		$parts = explode( '-', $body );
		if( $ints )
		{
			$out = array();
			$sum = 0;
			foreach( $parts as $i => $p )
			{
				$re = ( 0 === $i ) ? '/^(0|[1-9a-z][0-9a-z]{0,9})$/D' : '/^[1-9a-z][0-9a-z]{0,9}$/D';
				if( !preg_match( $re, $p ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$sum += self::dec36( $p );
				if( $sum > 999999999999999 ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$out[] = $sum;
			}
			return $out;
		}
		foreach( $parts as $p ) if( !self::is_raw_id( $p ) || self::is_int_id( $p ) || self::is_cm_tok( $p ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
		return self::uniq_sorted( $parts );
	}

	public static function parse_sec_field( &$o, $L, $body )
	{
		switch( $L )
		{
			case 'u':
				if( null === self::parse_u( $body ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['u'] = $body;
				return;
			case 'O':
				if( !preg_match( '/^([0-9a-z]+)-([0-9a-z]+)$/D', $body, $m ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['O'] = array( self::need_time( $m[1], self::MAP_MAX_S ), self::need_time( $m[2], self::MAP_MAX_S ) );
				return;
			case 'P': case 'L': case 'M': case 'F': case 'G': case 'A':
				$o[ $L ] = self::need_time( $body, self::MAP_MAX_S );
				return;
			case 'y': $o['y'] = self::need_time( $body ); return;
			case 'q': $o['q'] = self::need_q( $body ); return;
			case 'E':
				$toks = explode( '-', $body );
				if( count( $toks ) > 50 || strlen( $body ) > self::MAP_E_MAX ) throw new MAP_Consent_Cookie_Syntax_Fail();
				foreach( $toks as $t ) if( !preg_match( '/^[cg][a-z0-9_]{1,40}$/D', $t ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['E'] = $toks;
				return;
			case 'R':
				if( !preg_match( '/^([0-9a-z]+)(-r)?$/D', $body, $m ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['R'] = ( isset( $m[2] ) && '' !== $m[2] ) ? array( 't' => self::need_time( $m[1], self::MAP_MAX_S ), 'r' => true ) : array( 't' => self::need_time( $m[1], self::MAP_MAX_S ) );
				return;
			case 'f':
				if( '1' !== $body ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['f'] = '1';
				return;
			case 'D':
				if( 'h' !== $body && 'd' !== $body ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['D'] = $body;
				return;
		}
	}

	public static function parse_blk_field( &$o, $L, $body )
	{
		switch( $L )
		{
			case 'a':
				if( !preg_match( '/^[yn-]{2}$/D', $body ) || '--' === $body ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['a'] = $body;
				return;
			case 's': case 'x': $o[ $L ] = self::parse_ids( $body, true ); return;
			case 'k': case 'j': $o[ $L ] = self::parse_ids( $body, false ); return;
			case 'Y':
				$p = explode( '-', $body );
				if( count( $p ) % 2 ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$y = array();
				for( $i = 0; $i < count( $p ); $i += 2 )
				{
					if( !self::is_raw_id( $p[ $i ] ) || null !== self::pget( array( 'Y' => $y ), 'Y', $p[ $i ] ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
					$y[] = array( $p[ $i ], self::need_time( $p[ $i + 1 ] ) );
				}
				usort( $y, array( 'MAP_Consent_Cookie', 'cmp_pair' ) );
				$o['Y'] = $y;
				return;
			case 'e':
				$ep = explode( '-', $body );
				$el = array();
				if( count( $ep ) % 2 || count( $ep ) / 2 > self::MAP_CM_EXTRA_MAX ) throw new MAP_Consent_Cookie_Syntax_Fail();
				for( $ei = 0; $ei < count( $ep ); $ei += 2 )
				{
					if( !self::is_cm_extra( $ep[ $ei ] ) || !preg_match( '/^[01]$/D', $ep[ $ei + 1 ] ) || ( count( $el ) && strcmp( $el[ count( $el ) - 1 ][0], $ep[ $ei ] ) >= 0 ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
					$el[] = array( $ep[ $ei ], $ep[ $ei + 1 ] );
				}
				$o['e'] = $el;
				return;
			case 'g': case 'm': case 'l':
				$len = count( self::cm_keys( $L ) );
				if( !preg_match( '/^[01-]{1,' . $len . '}$/D', $body ) || '-' === substr( $body, -1 ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o[ $L ] = $body;
				return;
			case 'd': case 'h': case 'i': case 'w': case 'c': case 'f': case 'v': $o[ $L ] = self::need_time( $body ); return;
			case 'b':
				if( !preg_match( '/^([in])([0-9a-z]+)-(s?d?p?)$/D', $body, $m ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['b'] = array( 'form' => $m[1], 't' => self::need_time( $m[2] ), 'letters' => $m[3] );
				return;
			case 'r':
				if( !preg_match( '/^(rp|r|p)$/D', $body ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['r'] = $body;
				return;
			case 'o':
				if( '1' !== $body ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['o'] = 1;
				return;
		}
	}

	public static function parse_t_field( &$o, $L, $body )
	{
		switch( $L )
		{
			case 'z':
				if( !preg_match( '/^([A-Za-z0-9]{0,16})-([bn])(-([a-z]{2})?)?$/D', $body, $m ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o['z'] = array( 'country' => $m[1], 'native' => ( 'b' === $m[2] ) ? 'block' : 'noblock' );
				if( isset( $m[3] ) && '' !== $m[3] ) $o['z']['region'] = isset( $m[4] ) ? $m[4] : '';
				return;
			case 't': case 'e': case 'n':
				if( '1' !== $body ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$o[ $L ] = '1';
				return;
			case 'p':
				$parts  = explode( '_', $body );
				$o['p'] = array();
				if( 1 === count( $parts ) )
				{
					if( !preg_match( '/^((?:[1-9a-z][0-9a-z]{0,11})?)-(0|[1-9a-z][0-9a-z]{0,8})(?:-([0-9a-z]+))?$/D', $body, $m ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
					$tr = array( 'gen' => $m[1], 'q' => self::dec36( $m[2] ) );
					if( isset( $m[3] ) && '' !== $m[3] ) $tr['t'] = self::need_time( $m[3] );
					$o['p'][] = $tr;
					return;
				}
				$seen = array();
				foreach( $parts as $s )
				{
					if( !preg_match( '/^((?:[1-9a-z][0-9a-z]{0,11})?)-(0|[1-9a-z][0-9a-z]{0,8})-([0-9a-z]*)-([0-9a-z]+)$/D', $s, $n ) || isset( $seen[ 'g' . $n[1] ] ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
					$seen[ 'g' . $n[1] ] = 1;
					$tr = array( 'gen' => $n[1], 'q' => self::dec36( $n[2] ) );
					if( '' !== $n[3] ) $tr['t'] = self::need_time( $n[3] );
					$tr['x'] = self::need_time( $n[4] );
					$o['p'][] = $tr;
				}
				return;
		}
	}

	public static function parse_x( &$o, $body, $xable, $order )
	{
		if( '' === $body ) return;
		$seen = array();
		foreach( explode( '-', $body ) as $e )
		{
			if( !preg_match( '/^([A-Za-z])(0|[1-9a-z][0-9a-z]{0,8})$/D', $e, $m ) || isset( $seen[ $m[1] ] ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
			$seen[ $m[1] ] = 1;
			$t = self::need_time( $m[2] );
			if( in_array( $m[1], $order, true ) && !in_array( $m[1], $xable, true ) ) continue;
			self::pset( $o, 'X', $m[1], $t );
		}
	}

	public static function split_fields( $str )
	{
		if( !is_string( $str ) ) return self::fail( 'syntax' );
		if( strlen( $str ) > 4096 ) return self::fail( 'length' );
		if( !preg_match( '/^[A-Za-z0-9._-]*$/D', $str ) ) return self::fail( 'syntax' );
		$parts = explode( '.', $str );
		if( '1' !== $parts[0] ) return self::fail( preg_match( '/^[0-9]+$/D', $parts[0] ) ? 'version' : 'syntax' );
		$f = array_slice( $parts, 1 );
		foreach( $f as $one ) if( !preg_match( '/^[A-Za-z][A-Za-z0-9_-]*$/D', $one ) ) return self::fail( 'syntax' );
		return array( 'fields' => $f );
	}

	public static function parse_c( $str )
	{
		$f = self::split_fields( $str );
		if( isset( $f['fail'] ) ) return $f;
		$obj    = array( 'v' => 1, 'sec' => array(), 'blocks' => array() );
		$cur    = -1;
		$xraw   = null;
		$seen   = array();
		$keys   = array();
		try
		{
			foreach( $f['fields'] as $field )
			{
				$L    = substr( $field, 0, 1 );
				$body = self::sub( $field, 1 );
				if( 'B' === $L )
				{
					self::close_part( $obj, $cur, $xraw );
					if( !preg_match( '/^((?:[1-9a-z][0-9a-z]{0,11})?)$/D', $body, $m ) || isset( $keys[ 'g' . $body ] ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
					$keys[ 'g' . $body ] = 1;
					$obj['blocks'][] = array( 'gen' => isset( $m[1] ) ? $m[1] : '', 'raw' => $field );
					$cur  = count( $obj['blocks'] ) - 1;
					$xraw = null;
					$seen = array();
					continue;
				}
				if( isset( $seen[ $L ] ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$seen[ $L ] = 1;
				if( $cur >= 0 ) $obj['blocks'][ $cur ]['raw'] .= '.' . $field;
				if( 'X' === $L ) { $xraw = $body; continue; }
				$order = ( $cur >= 0 ) ? self::blk_order() : self::sec_order();
				if( !in_array( $L, $order, true ) )
				{
					if( $cur >= 0 ) $obj['blocks'][ $cur ]['unk'][] = array( $L, $body ); else $obj['sec']['unk'][] = array( $L, $body );
					continue;
				}
				if( $cur >= 0 ) self::parse_blk_field( $obj['blocks'][ $cur ], $L, $body ); else self::parse_sec_field( $obj['sec'], $L, $body );
			}
			self::close_part( $obj, $cur, $xraw );
		}
		catch( MAP_Consent_Cookie_Syntax_Fail $e )
		{
			return self::fail( 'syntax' );
		}
		return $obj;
	}

	public static function close_part( &$obj, $cur, $xraw )
	{
		if( null === $xraw ) return;
		if( $cur >= 0 ) self::parse_x( $obj['blocks'][ $cur ], $xraw, self::blk_x(), self::blk_order() );
		else self::parse_x( $obj['sec'], $xraw, self::sec_x(), self::sec_order() );
	}

	public static function parse_t( $str )
	{
		$f = self::split_fields( $str );
		if( isset( $f['fail'] ) ) return $f;
		$obj  = array( 'v' => 1 );
		$seen = array();
		$xraw = null;
		try
		{
			foreach( $f['fields'] as $field )
			{
				$L    = substr( $field, 0, 1 );
				$body = self::sub( $field, 1 );
				if( isset( $seen[ $L ] ) ) throw new MAP_Consent_Cookie_Syntax_Fail();
				$seen[ $L ] = 1;
				if( 'X' === $L ) { $xraw = $body; continue; }
				if( !in_array( $L, self::t_order(), true ) ) { $obj['unk'][] = array( $L, $body ); continue; }
				self::parse_t_field( $obj, $L, $body );
			}
			if( null !== $xraw ) self::parse_x( $obj, $xraw, self::t_order(), self::t_order() );
			if( isset( $obj['p'] ) && 1 === count( $obj['p'] ) && null !== self::pget( $obj, 'X', 'p' ) ) $obj['p'][0]['x'] = self::pget( $obj, 'X', 'p' );
			self::pdel( $obj, 'X', 'p' );
		}
		catch( MAP_Consent_Cookie_Syntax_Fail $e )
		{
			return self::fail( 'syntax' );
		}
		return $obj;
	}

	public static function present( $o, $L ) { return self::has( $o, $L ) || null !== self::pget( $o, 'unk', $L ); }

	public static function drop_field( &$o, $L )
	{
		unset( $o[ $L ] );
		self::pdel( $o, 'unk', $L );
		self::pdel( $o, 'X', $L );
	}

	public static function strip_grant( $kind, $L, $v )
	{
		if( 'sec' === $kind ) return in_array( $L, array( 'O', 'L', 'F', 'R', 'A' ), true ) ? $v : null;
		if( 't' === $kind ) return ( 'p' === $L ) ? $v : null;
		switch( $L )
		{
			case 'a':
				$a = str_replace( 'y', '-', $v );
				return ( '--' === $a ) ? null : $a;
			case 'g': case 'm': case 'l':
				$g = rtrim( str_replace( '1', '-', $v ), '-' );
				return ( '' === $g ) ? null : $g;
			case 'x': case 'j': case 'i': case 'b': case 'r':
				return $v;
		}
		return null;
	}

	public static function dur( $kind, $L, $known, $req = false )
	{
		if( !$known ) return self::m6();
		if( 'sec' === $kind ) return ( 'u' === $L && !$req ) ? self::m6() : self::d400();
		if( 't' === $kind )
		{
			if( 'n' === $L ) return array( 'ms' => 12 * self::MAP_HOUR );
			if( 'p' === $L ) return self::m6();
			return array( 'ms' => 7 * self::MAP_DAY );
		}
		return self::m6();
	}

	public static function order_pairs( &$o, $prop, $order )
	{
		if( !isset( $o[ $prop ] ) ) return;
		$unk = array();
		if( isset( $o['unk'] ) ) foreach( $o['unk'] as $p ) $unk[] = $p[0];
		$ranked = array();
		foreach( $o[ $prop ] as $i => $p )
		{
			$r = array_search( $p[0], $order, true );
			if( false === $r ) { $u = array_search( $p[0], $unk, true ); $r = count( $order ) + ( false === $u ? -1 : $u ); }
			$ranked[] = array( $r, $i, $p );
		}
		usort( $ranked, array( 'MAP_Consent_Cookie', 'cmp_rank' ) );
		$out = array();
		foreach( $ranked as $e ) $out[] = $e[2];
		$o[ $prop ] = $out;
	}

	public static function cmp_rank( $a, $b )
	{
		$c = self::cmp_int( $a[0], $b[0] );
		return ( 0 !== $c ) ? $c : self::cmp_int( $a[1], $b[1] );
	}

	public static function keep_denying( &$o, $kind, $L, $known, $now, $dur, $with_x )
	{
		if( !$known )
		{
			if( $with_x ) self::pset( $o, 'X', $L, self::clamp( $now, $dur ) );
			return;
		}
		$v = self::strip_grant( $kind, $L, $o[ $L ] );
		if( null === $v ) { self::drop_field( $o, $L ); return; }
		$o[ $L ] = $v;
		if( $with_x ) self::pset( $o, 'X', $L, self::clamp( $now, $dur ) );
	}

	public static function norm_own_expiry( &$o, $kind, $L, $known, $now, $h_state, $req = false )
	{
		$dur = self::dur( $kind, $L, $known, $req );
		$exp = self::pget( $o, 'X', $L );
		if( null !== $exp )
		{
			if( $exp <= $now ) self::drop_field( $o, $L );
			elseif( $exp > self::limit( $now, $dur ) || $exp > self::MAP_MAX_T ) self::pset( $o, 'X', $L, self::clamp( $now, $dur ) );
			return;
		}
		if( 'blk' !== $kind || 'none' === $h_state )
		{
			if( $known ) self::keep_denying( $o, $kind, $L, $known, $now, $dur, true );
			return;
		}
		if( 'expired' === $h_state ) self::drop_field( $o, $L );
	}

	public static function norm_sec( &$o, $now )
	{
		foreach( self::sec_x() as $L ) if( 'u' !== $L && self::has( $o, $L ) ) self::norm_own_expiry( $o, 'sec', $L, true, $now, 'none' );
		if( self::has( $o, 'u' ) ) self::norm_own_expiry( $o, 'sec', 'u', true, $now, 'none', self::has_request( $o ) );
		$unk = isset( $o['unk'] ) ? $o['unk'] : array();
		foreach( $unk as $p ) if( null !== self::pget( $o, 'X', $p[0] ) ) self::norm_own_expiry( $o, 'sec', $p[0], false, $now, 'none' );
		self::tidy_x( $o, self::sec_order() );
	}

	public static function tidy_x( &$o, $order )
	{
		if( isset( $o['X'] ) )
		{
			$keep = array();
			foreach( $o['X'] as $p ) if( self::present( $o, $p[0] ) ) $keep[] = $p;
			if( count( $keep ) ) $o['X'] = $keep; else unset( $o['X'] );
		}
		if( isset( $o['unk'] ) && !count( $o['unk'] ) ) unset( $o['unk'] );
		self::order_pairs( $o, 'X', $order );
	}

	public static function norm_block( &$o, $now, $srv = false )
	{
		$h_state = 'none';
		if( self::has( $o, 'h' ) )
		{
			if( $o['h'] <= $now ) $h_state = 'expired';
			else
			{
				$h_state = 'ok';
				if( $o['h'] > self::limit( $now, self::m6() ) || $o['h'] > self::MAP_MAX_T ) $o['h'] = self::clamp( $now, self::m6() );
			}
		}
		if( !$srv && self::has( $o, 'f' ) && ( self::add_months( $o['f'], 6 ) <= $now || self::add_months( $o['f'], 6 ) > self::limit( $now, self::m6() ) ) ) unset( $o['f'] );
		if( self::has( $o, 'v' ) && ( self::add_months( $o['v'], 6 ) + self::MAP_DAY <= $now || $o['v'] > $now + self::MAP_DAY ) ) unset( $o['v'] );
		if( self::has( $o, 'o' ) && !self::has( $o, 'd' ) ) unset( $o['o'] );
		if( self::has( $o, 'c' ) && $o['c'] <= $now ) unset( $o['c'] );
		elseif( self::has( $o, 'c' ) && $o['c'] > $now + self::MAP_DAY + 400 * self::MAP_DAY ) $o['c'] = $now + 400 * self::MAP_DAY;
		if( isset( $o['s'] ) && isset( $o['x'] ) ) $o['s'] = self::without( $o['s'], $o['x'] );
		if( isset( $o['k'] ) && isset( $o['j'] ) ) $o['k'] = self::without( $o['k'], $o['j'] );
		$had_g = self::has( $o, 'g' );
		foreach( self::blk_order() as $L )
		{
			if( in_array( $L, array( 'h', 'Y', 'c', 'f', 'v', 'o', 's', 'x', 'k', 'j', 'd', 'e' ), true ) || !self::has( $o, $L ) ) continue;
			if( in_array( $L, array( 'g', 'm', 'l' ), true ) ) self::norm_cm( $o, $L, $now, $h_state );
			else self::norm_own_expiry( $o, 'blk', $L, true, $now, $h_state );
		}
		if( 'expired' === $h_state && self::has( $o, 'a' ) && 'y' === $o['a'][0] && null !== self::pget( $o, 'X', 'a' ) ) { $o['a'] = '-' . $o['a'][1]; if( '--' === $o['a'] ) self::drop_field( $o, 'a' ); }
		if( self::has( $o, 'e' ) && !self::has( $o, 'g' ) && ( 'ok' !== $h_state || $had_g ) ) unset( $o['e'] );
		if( self::has( $o, 'd' ) && ( 'expired' === $h_state || 'none' === $h_state ) ) unset( $o['d'] );
		$unk = isset( $o['unk'] ) ? $o['unk'] : array();
		foreach( $unk as $p ) self::norm_own_expiry( $o, 'blk', $p[0], false, $now, $h_state );
		foreach( array( 's' => false, 'k' => false, 'x' => true, 'j' => true ) as $L => $deny )
		{
			if( !isset( $o[ $L ] ) ) continue;
			$keep = array();
			foreach( $o[ $L ] as $id )
			{
				$key = (string) $id;
				$y   = self::pget( $o, 'Y', $key );
				if( null !== $y )
				{
					if( $y <= $now ) { self::pdel( $o, 'Y', $key ); continue; }
					if( $y > self::limit( $now, self::m6() ) || $y > self::MAP_MAX_T ) self::pset( $o, 'Y', $key, self::clamp( $now, self::m6() ) );
					$keep[] = $id;
					continue;
				}
				if( 'ok' === $h_state ) { $keep[] = $id; continue; }
				if( 'expired' === $h_state ) continue;
				if( $deny ) { self::pset( $o, 'Y', $key, self::clamp( $now, self::m6() ) ); $keep[] = $id; }
			}
			if( count( $keep ) ) $o[ $L ] = $keep; else unset( $o[ $L ] );
		}
		if( isset( $o['Y'] ) )
		{
			$ids = array();
			foreach( array( 's', 'x', 'k', 'j' ) as $L ) if( isset( $o[ $L ] ) ) foreach( $o[ $L ] as $id ) $ids[] = (string) $id;
			foreach( array( 'g', 'm', 'l' ) as $L ) if( isset( $o[ $L ] ) ) for( $i = 0; $i < strlen( $o[ $L ] ); $i++ ) if( '-' !== $o[ $L ][ $i ] ) $ids[] = self::cm_tok( $L, $i );
			$keep = array();
			foreach( $o['Y'] as $p ) if( in_array( $p[0], $ids, true ) ) $keep[] = $p;
			usort( $keep, array( 'MAP_Consent_Cookie', 'cmp_pair' ) );
			if( count( $keep ) ) $o['Y'] = $keep; else unset( $o['Y'] );
		}
		self::tidy_x( $o, self::blk_order() );
		if( self::has( $o, 'h' ) && ( 'expired' === $h_state || !self::h_dependents( $o ) ) ) unset( $o['h'] );
	}

	public static function cm_tok( $L, $i ) { $k = self::cm_keys( $L ); return 'g' . $k[ $i ]; }

	public static function is_cm_tok( $t )
	{
		foreach( array( 'g', 'm', 'l' ) as $L ) foreach( self::cm_keys( $L ) as $k ) if( 'g' . $k === $t ) return true;
		return false;
	}

	public static function cm_all_tokens( $o, $L )
	{
		for( $i = 0; $i < strlen( $o[ $L ] ); $i++ ) if( '-' !== $o[ $L ][ $i ] && null === self::pget( $o, 'Y', self::cm_tok( $L, $i ) ) ) return false;
		return true;
	}

	public static function norm_cm( &$o, $L, $now, $h_state )
	{
		$lim   = self::limit( $now, self::m6() );
		$clamp = self::clamp( $now, self::m6() );
		$exp   = self::pget( $o, 'X', $L );
		if( null !== $exp )
		{
			$state = ( $exp <= $now ) ? 'gone' : 'ok';
			if( 'ok' === $state && ( $exp > $lim || $exp > self::MAP_MAX_T ) ) self::pset( $o, 'X', $L, $clamp );
		}
		else $state = ( 'ok' === $h_state ) ? 'ok' : ( ( 'expired' === $h_state ) ? 'gone' : 'stripX' );
		$ch    = $o[ $L ];
		$loose = 0;
		for( $i = 0; $i < strlen( $ch ); $i++ )
		{
			if( '-' === $ch[ $i ] ) continue;
			$tok = self::cm_tok( $L, $i );
			$y   = self::pget( $o, 'Y', $tok );
			if( null !== $y )
			{
				if( $y <= $now ) { self::pdel( $o, 'Y', $tok ); $ch[ $i ] = ( '1' === $ch[ $i ] && 'ok' === $state && in_array( self::cm_keys( $L )[ $i ], self::cm_governed(), true ) ) ? 'z' : '-'; }
				elseif( $y > $lim || $y > self::MAP_MAX_T ) self::pset( $o, 'Y', $tok, $clamp );
				continue;
			}
			if( 'gone' === $state || ( 'ok' !== $state && '1' === $ch[ $i ] ) ) $ch[ $i ] = '-';
			else $loose++;
		}
		$other = false !== strpos( $ch, '0' ) || false !== strpos( $ch, '1' );
		for( $j = 0; $j < strlen( $ch ); $j++ ) if( 'z' === $ch[ $j ] ) { if( $other ) { $ch[ $j ] = '0'; $loose++; } else $ch[ $j ] = '-'; }
		$v = rtrim( $ch, '-' );
		if( '' === $v ) { self::drop_field( $o, $L ); return; }
		$o[ $L ] = $v;
		if( !$loose ) self::pdel( $o, 'X', $L );
		elseif( 'stripX' === $state ) self::pset( $o, 'X', $L, $clamp );
	}

	public static function without( $list, $drop )
	{
		$out = array();
		foreach( $list as $v ) if( !in_array( $v, $drop, true ) ) $out[] = $v;
		return $out;
	}

	public static function h_dependents( $o )
	{
		foreach( self::blk_order() as $L )
		{
			if( in_array( $L, array( 'h', 'Y', 'c', 'f', 'v', 'o', 's', 'x', 'k', 'j', 'e' ), true ) || !self::has( $o, $L ) ) continue;
			if( null === self::pget( $o, 'X', $L ) && !( in_array( $L, array( 'g', 'm', 'l' ), true ) && self::cm_all_tokens( $o, $L ) ) ) return true;
		}
		if( self::has( $o, 'e' ) && !self::has( $o, 'g' ) ) return true;
		if( isset( $o['unk'] ) ) foreach( $o['unk'] as $p ) if( null === self::pget( $o, 'X', $p[0] ) ) return true;
		foreach( array( 's', 'x', 'k', 'j' ) as $L )
		{
			if( isset( $o[ $L ] ) ) foreach( $o[ $L ] as $id ) if( null === self::pget( $o, 'Y', (string) $id ) ) return true;
		}
		return false;
	}

	public static function block_empty( $o )
	{
		foreach( array_keys( $o ) as $k ) if( 'gen' !== $k && 'raw' !== $k ) return false;
		return true;
	}

	public static function norm_c( $obj, $now, $srv = false )
	{
		if( !is_array( $obj ) || isset( $obj['fail'] ) ) return $obj;
		self::norm_sec( $obj['sec'], $now );
		$keep = array();
		foreach( $obj['blocks'] as $b )
		{
			self::norm_block( $b, $now, true === $srv );
			if( !self::block_empty( $b ) ) $keep[] = $b;
		}
		$obj['blocks'] = $keep;
		return $obj;
	}

	public static function norm_t( $obj, $now )
	{
		if( !is_array( $obj ) || isset( $obj['fail'] ) ) return $obj;
		foreach( self::t_order() as $L ) if( 'p' !== $L && self::has( $obj, $L ) ) self::norm_own_expiry( $obj, 't', $L, true, $now, 'none' );
		if( isset( $obj['p'] ) ) self::norm_traces( $obj, $now );
		$unk = isset( $obj['unk'] ) ? $obj['unk'] : array();
		foreach( $unk as $p ) if( null !== self::pget( $obj, 'X', $p[0] ) ) self::norm_own_expiry( $obj, 't', $p[0], false, $now, 'none' );
		self::tidy_x( $obj, self::t_order() );
		return $obj;
	}

	public static function norm_traces( &$obj, $now )
	{
		$x = self::pget( $obj, 'X', 'p' );
		if( null !== $x && 1 === count( $obj['p'] ) && !isset( $obj['p'][0]['x'] ) ) $obj['p'][0]['x'] = $x;
		self::pdel( $obj, 'X', 'p' );
		$keep = array();
		foreach( $obj['p'] as $tr )
		{
			if( !isset( $tr['x'] ) ) $tr['x'] = self::clamp( $now, self::m6() );
			elseif( $tr['x'] <= $now ) continue;
			elseif( $tr['x'] > self::limit( $now, self::m6() ) || $tr['x'] > self::MAP_MAX_T ) $tr['x'] = self::clamp( $now, self::m6() );
			$keep[] = $tr;
		}
		usort( $keep, array( 'MAP_Consent_Cookie', 'cmp_trace' ) );
		if( count( $keep ) ) $obj['p'] = $keep; else unset( $obj['p'] );
	}
	public static function cmp_trace( $a, $b ) { return strcmp( $a['gen'], $b['gen'] ); }

	public static function has_request( $sec )
	{
		foreach( array( 'O', 'P', 'L', 'M', 'F', 'G' ) as $L ) if( self::has( $sec, $L ) ) return true;
		return false;
	}

	public static function old_copy( $o, $ctx )
	{
		return is_array( $ctx ) && isset( $ctx['cookieDomain'] ) && true === $ctx['cookieDomain'] && is_array( $o ) && !isset( $o['fail'] ) && isset( $o['sec']['D'] ) && 'h' === $o['sec']['D'];
	}

	public static function decode_c( $str, $now, $ctx = null )
	{
		$o   = self::parse_c( $str );
		$srv = is_array( $ctx ) && isset( $ctx['server'] ) && true === $ctx['server'];
		if( is_array( $o ) && !isset( $o['fail'] ) )
		{
			foreach( $o['blocks'] as $i => $b ) if( null === $ctx || $b['gen'] === self::gen_of( $ctx ) ) unset( $o['blocks'][ $i ]['raw'] );
		}
		$o = self::norm_c( $o, $now, $srv );
		if( self::old_copy( $o, $ctx ) )
		{
			foreach( $o['blocks'] as $i => $b ) if( $b['gen'] === self::gen_of( $ctx ) ) $o['blocks'][ $i ] = self::denials_only( $b );
			$o = self::norm_c( $o, $now );
		}
		return $o;
	}

	public static function denials_only( $b )
	{
		$o = array( 'gen' => $b['gen'] );
		foreach( array( 'a', 'g', 'm', 'l' ) as $L )
		{
			if( !self::has( $b, $L ) ) continue;
			$v = self::strip_grant( 'blk', $L, $b[ $L ] );
			if( null === $v ) continue;
			$o[ $L ] = $v;
			$x = self::pget( $b, 'X', $L );
			if( null !== $x ) self::pset( $o, 'X', $L, $x );
		}
		foreach( array( 'x', 'j' ) as $L ) if( isset( $b[ $L ] ) ) $o[ $L ] = $b[ $L ];
		if( self::has( $b, 'r' ) )
		{
			$o['r'] = $b['r'];
			$x = self::pget( $b, 'X', 'r' );
			if( null !== $x ) self::pset( $o, 'X', 'r', $x );
		}
		if( isset( $b['Y'] ) ) $o['Y'] = $b['Y'];
		if( self::has( $b, 'h' ) ) $o['h'] = $b['h'];
		return $o;
	}

	public static function import_denials( &$o, $B, $now )
	{
		$h6  = self::add_months( $now, 6 );
		$idx = null;
		foreach( $o['blocks'] as $i => $z ) if( $z['gen'] === $B['gen'] ) $idx = $i;
		$fresh   = ( null === $idx );
		$blk     = $fresh ? array( 'gen' => $B['gen'] ) : $o['blocks'][ $idx ];
		$changed = false;
		$a   = str_split( isset( $blk['a'] ) ? $blk['a'] : '--' );
		$ach = false;
		for( $i = 0; $i < 2; $i++ ) if( isset( $B['a'] ) && 'n' === substr( $B['a'], $i, 1 ) && 'n' !== $a[ $i ] ) { $a[ $i ] = 'n'; $ach = true; }
		if( $ach )
		{
			$blk['a'] = implode( '', $a );
			$x = self::pget( $blk, 'X', 'a' );
			if( 'y' !== $a[0] ) self::deny_for( $blk, 'X', 'a', ( null !== $x ) ? $x : ( isset( $blk['h'] ) ? $blk['h'] : null ), $h6 );
			unset( $blk['i'] );
			self::pdel( $blk, 'X', 'i' );
			$changed = true;
		}
		$all = ( $ach && 'n' === substr( $B['a'], 1, 1 ) ) ? array_merge( isset( $blk['s'] ) ? $blk['s'] : array(), isset( $blk['k'] ) ? $blk['k'] : array() ) : array();
		foreach( array_merge( isset( $B['x'] ) ? $B['x'] : array(), isset( $B['j'] ) ? $B['j'] : array(), $all ) as $id )
		{
			$p = self::id_list( (string) $id, false );
			if( null === $p || ( isset( $blk[ $p['L'] ] ) && in_array( $p['v'], $blk[ $p['L'] ], true ) ) ) continue;
			self::import_deny( $blk, $id, $h6 );
			$changed = true;
		}
		foreach( array( 'g', 'm', 'l' ) as $L )
		{
			if( !isset( $B[ $L ] ) ) continue;
			$keys = self::cm_keys( $L );
			for( $k = 0; $k < strlen( $B[ $L ] ); $k++ )
			{
				if( '0' !== $B[ $L ][ $k ] || ( isset( $blk[ $L ] ) && '0' === substr( $blk[ $L ], $k, 1 ) ) ) continue;
				$blk[ $L ] = self::cm_set( isset( $blk[ $L ] ) ? $blk[ $L ] : null, $L, $keys[ $k ], false );
				$tok = self::cm_tok( $L, $k );
				$y   = self::pget( $blk, 'Y', $tok );
				$x   = self::pget( $blk, 'X', $L );
				self::deny_for( $blk, 'Y', $tok, ( null !== $y ) ? $y : ( ( null !== $x ) ? $x : ( isset( $blk['h'] ) ? $blk['h'] : null ) ), $h6 );
				$changed = true;
			}
		}
		$letters = ( isset( $B['r'] ) ? $B['r'] : '' ) . ( isset( $blk['r'] ) ? $blk['r'] : '' );
		$r = ( false !== strpos( $letters, 'r' ) ? 'r' : '' ) . ( false !== strpos( $letters, 'p' ) ? 'p' : '' );
		if( '' !== $r && ( !isset( $blk['r'] ) || $r !== $blk['r'] ) )
		{
			$blk['r'] = $r;
			$x = self::pget( $blk, 'X', 'r' );
			self::deny_for( $blk, 'X', 'r', ( null !== $x ) ? $x : ( isset( $blk['h'] ) ? $blk['h'] : null ), $h6 );
			$changed = true;
		}
		if( !$changed ) return;
		unset( $blk['raw'] );
		if( isset( $blk['Y'] ) ) usort( $blk['Y'], array( 'MAP_Consent_Cookie', 'cmp_pair' ) );
		if( $fresh ) { self::settle_one( $blk, $h6 ); $o['blocks'][] = $blk; }
		else $o['blocks'][ $idx ] = $blk;
	}

	public static function settle_one( &$b, $h6 )
	{
		$b['h'] = $h6;
		foreach( array( 'X', 'Y' ) as $P )
		{
			if( !isset( $b[ $P ] ) ) continue;
			$keep = array();
			foreach( $b[ $P ] as $p ) if( $p[1] !== $h6 ) $keep[] = $p;
			if( count( $keep ) ) $b[ $P ] = $keep; else unset( $b[ $P ] );
		}
	}
	public static function decode_t( $str, $now ) { return self::norm_t( self::parse_t( $str ), $now ); }

	public static function enc_ids( $list, $ints )
	{
		if( $ints )
		{
			$s = array_values( $list );
			usort( $s, array( 'MAP_Consent_Cookie', 'cmp_int' ) );
			$out  = array();
			$prev = 0;
			foreach( $s as $i => $n )
			{
				if( $i && $n === $prev ) continue;
				$out[] = self::enc36( $i ? $n - $prev : $n );
				$prev  = $n;
			}
			return implode( '-', $out );
		}
		return implode( '-', self::uniq_sorted( $list ) );
	}

	public static function enc_x( $o, $order )
	{
		if( !isset( $o['X'] ) || !count( $o['X'] ) ) return null;
		$c = array( 'X' => $o['X'] );
		if( isset( $o['unk'] ) ) $c['unk'] = $o['unk'];
		self::order_pairs( $c, 'X', $order );
		$out = array();
		foreach( $c['X'] as $p ) $out[] = $p[0] . self::enc36( $p[1] );
		return 'X' . implode( '-', $out );
	}

	public static function enc_sec_field( $o, $L )
	{
		switch( $L )
		{
			case 'u': return $o['u'];
			case 'O': return self::enc36( $o['O'][0] ) . '-' . self::enc36( $o['O'][1] );
			case 'E': return implode( '-', $o['E'] );
			case 'R': return self::enc36( $o['R']['t'] ) . ( !empty( $o['R']['r'] ) ? '-r' : '' );
			case 'f': return '1';
			case 'D': return $o['D'];
		}
		return self::enc36( $o[ $L ] );
	}

	public static function enc_blk_field( $o, $L )
	{
		switch( $L )
		{
			case 'a': case 'g': case 'm': case 'l': case 'r': return $o[ $L ];
			case 's': case 'x': return self::enc_ids( $o[ $L ], true );
			case 'k': case 'j': return self::enc_ids( $o[ $L ], false );
			case 'Y':
				$y = $o['Y'];
				usort( $y, array( 'MAP_Consent_Cookie', 'cmp_pair' ) );
				$out = array();
				foreach( $y as $p ) $out[] = $p[0] . '-' . self::enc36( $p[1] );
				return implode( '-', $out );
			case 'b': return $o['b']['form'] . self::enc36( $o['b']['t'] ) . '-' . $o['b']['letters'];
			case 'e':
				$out = array();
				foreach( $o['e'] as $p ) $out[] = $p[0] . '-' . $p[1];
				return implode( '-', $out );
		}
		return self::enc36( $o[ $L ] );
	}

	public static function enc_t_field( $o, $L )
	{
		if( 'z' === $L ) return $o['z']['country'] . '-' . ( 'block' === $o['z']['native'] ? 'b' : 'n' ) . ( self::has( $o['z'], 'region' ) ? '-' . $o['z']['region'] : '' );
		if( 'p' === $L && 1 === count( $o['p'] ) ) return $o['p'][0]['gen'] . '-' . self::enc36( $o['p'][0]['q'] ) . ( isset( $o['p'][0]['t'] ) ? '-' . self::enc36( $o['p'][0]['t'] ) : '' );
		if( 'p' === $L )
		{
			$out = array();
			foreach( $o['p'] as $tr ) $out[] = $tr['gen'] . '-' . self::enc36( $tr['q'] ) . '-' . ( isset( $tr['t'] ) ? self::enc36( $tr['t'] ) : '' ) . '-' . self::enc36( $tr['x'] );
			return implode( '_', $out );
		}
		return $o[ $L ];
	}

	public static function enc_part( $o, $order, $kind )
	{
		$out = array();
		foreach( $order as $L )
		{
			if( !self::has( $o, $L ) ) continue;
			if( 'sec' === $kind ) $out[] = $L . self::enc_sec_field( $o, $L );
			elseif( 'blk' === $kind ) $out[] = $L . self::enc_blk_field( $o, $L );
			else $out[] = $L . self::enc_t_field( $o, $L );
		}
		if( isset( $o['unk'] ) ) foreach( $o['unk'] as $p ) $out[] = $p[0] . $p[1];
		$x = self::enc_x( $o, $order );
		if( null !== $x ) $out[] = $x;
		return $out;
	}

	public static function encode_c( $obj, $scope = null )
	{
		if( !is_array( $obj ) || isset( $obj['fail'] ) ) throw new Exception( 'cannot encode a failed or missing value' );
		$sec = isset( $obj['sec'] ) ? $obj['sec'] : array();
		if( 'h' === $scope || 'd' === $scope ) $sec['D'] = $scope;
		$out = array_merge( array( '1' ), self::enc_part( $sec, self::sec_order(), 'sec' ) );
		if( isset( $obj['blocks'] ) )
		{
			foreach( $obj['blocks'] as $b )
			{
				if( isset( $b['raw'] ) ) { $out[] = $b['raw']; continue; }
				$out[] = 'B' . $b['gen'];
				$out   = array_merge( $out, self::enc_part( $b, self::blk_order(), 'blk' ) );
			}
		}
		return implode( '.', $out );
	}

	public static function encode_t( $obj )
	{
		if( !is_array( $obj ) || isset( $obj['fail'] ) ) throw new Exception( 'cannot encode a failed or missing value' );
		if( isset( $obj['p'] ) && 1 === count( $obj['p'] ) && isset( $obj['p'][0]['x'] ) ) self::pset( $obj, 'X', 'p', $obj['p'][0]['x'] );
		return implode( '.', array_merge( array( '1' ), self::enc_part( $obj, self::t_order(), 't' ) ) );
	}

	public static function norm_gen( $g )
	{
		$s = is_string( $g ) ? ltrim( $g, '_' ) : ( is_int( $g ) ? (string) $g : '' );
		return preg_match( '/^[1-9][0-9]{0,11}$/D', $s ) ? $s : '';
	}

	public static function gen_of( $ctx )
	{
		$g = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		return ( '' === $g ) ? '' : self::enc36( (int) $g );
	}

	public static function cmp_by_d( $a, $b )
	{
		$c = self::cmp_int( $a[0], $b[0] );
		return ( 0 !== $c ) ? $c : self::cmp_int( $a[1], $b[1] );
	}

	public static function scope_of( $ctx ) { return ( is_array( $ctx ) && array_key_exists( 'cookieDomain', $ctx ) ) ? ( true === $ctx['cookieDomain'] ? 'd' : 'h' ) : null; }

	public static function fit_cap( $obj, $ctx )
	{
		$o = $obj;
		$g = self::gen_of( $ctx );
		$scope = self::scope_of( $ctx );
		if( strlen( self::encode_c( $o, $scope ) ) <= self::MAP_CAP_C ) return $o;
		$steps  = array();
		$others = array();
		foreach( $o['blocks'] as $i => $b )
		{
			if( $b['gen'] !== $g ) $others[] = array( self::has( $b, 'd' ) ? $b['d'] : -1, $i );
		}
		usort( $others, array( 'MAP_Consent_Cookie', 'cmp_by_d' ) );
		foreach( $others as $e ) $steps[] = $e[1];
		foreach( $steps as $s )
		{
			if( strlen( self::encode_c( $o, $scope ) ) <= self::MAP_CAP_C ) break;
			$rb = self::denials_only( $o['blocks'][ $s ] );
			self::norm_block( $rb, $ctx['now'] );
			$rb['raw'] = implode( '.', array_merge( array( 'B' . $rb['gen'] ), self::enc_part( $rb, self::blk_order(), 'blk' ) ) );
			$o['blocks'][ $s ] = $rb;
		}
		$keep = array();
		foreach( $o['blocks'] as $b ) if( !self::block_empty( $b ) ) $keep[] = $b;
		$o['blocks'] = $keep;
		if( strlen( self::encode_c( $o, $scope ) ) <= self::MAP_CAP_C ) return $o;
		$steps  = array();
		$others = array();
		foreach( $o['blocks'] as $i => $b ) if( $b['gen'] !== $g ) $others[] = array( self::has( $b, 'd' ) ? $b['d'] : -1, $i );
		usort( $others, array( 'MAP_Consent_Cookie', 'cmp_by_d' ) );
		foreach( $others as $e ) $steps[] = $e[1];
		$orig = $o['blocks'];
		$gone = array();
		foreach( $steps as $s )
		{
			if( strlen( self::encode_c( $o, $scope ) ) <= self::MAP_CAP_C ) break;
			$gone[ $s ] = 1;
			$keep = array();
			foreach( $orig as $i => $b ) if( !isset( $gone[ $i ] ) ) $keep[] = $b;
			$o['blocks'] = $keep;
		}
		if( strlen( self::encode_c( $o, $scope ) ) <= self::MAP_CAP_C ) return $o;
		$now     = $ctx['now'];
		foreach( $o['blocks'] as $i => $b ) if( $b['gen'] === $g && isset( $b['e'] ) ) { unset( $o['blocks'][ $i ]['e'] ); if( strlen( self::encode_c( $o, $scope ) ) <= self::MAP_CAP_C ) return $o; }
		$refusal = array( 'gen' => $g, 'a' => 'nn', 'd' => $now, 'h' => self::add_months( $now, 6 ) );
		$found   = false;
		foreach( $o['blocks'] as $i => $b )
		{
			if( $b['gen'] === $g )
			{
				$pb = self::pending_block( $b, $ctx );
				$rb = $refusal;
				foreach( array( 'g', 'm', 'l' ) as $L ) if( isset( $pb[ $L ] ) ) $rb[ $L ] = $pb[ $L ];
				$o['blocks'][ $i ] = $rb;
				$found = true;
			}
		}
		if( strlen( self::encode_c( $o, $scope ) ) <= self::MAP_CAP_C ) return $o;
		if( isset( $o['sec']['unk'] ) ) foreach( $o['sec']['unk'] as $p ) self::pdel( $o['sec'], 'X', $p[0] );
		unset( $o['sec']['unk'] );
		self::tidy_x( $o['sec'], self::sec_order() );
		if( strlen( self::encode_c( $o, $scope ) ) <= self::MAP_CAP_C ) return $o;
		self::pdel( $o['sec'], 'X', 'E' );
		unset( $o['sec']['E'] );
		self::tidy_x( $o['sec'], self::sec_order() );
		return $o;
	}

	public static function fit_cap_t( $obj, $ctx = null )
	{
		$o = $obj;
		if( strlen( self::encode_t( $o ) ) <= self::MAP_CAP_T ) return $o;
		unset( $o['unk'] );
		self::tidy_x( $o, self::t_order() );
		if( null === $ctx || !isset( $o['p'] ) || strlen( self::encode_t( $o ) ) <= self::MAP_CAP_T ) return $o;
		$g   = self::gen_of( $ctx );
		$old = array();
		foreach( $o['p'] as $tr ) if( $tr['gen'] !== $g ) $old[] = $tr;
		usort( $old, array( 'MAP_Consent_Cookie', 'cmp_trace_age' ) );
		foreach( $old as $gone )
		{
			if( strlen( self::encode_t( $o ) ) <= self::MAP_CAP_T ) break;
			$keep = array();
			foreach( $o['p'] as $tr ) if( $tr['gen'] !== $gone['gen'] ) $keep[] = $tr;
			$o['p'] = $keep;
		}
		if( !count( $o['p'] ) ) unset( $o['p'] );
		return $o;
	}
	public static function cmp_trace_age( $a, $b )
	{
		$c = self::cmp_int( isset( $a['t'] ) ? $a['t'] : 0, isset( $b['t'] ) ? $b['t'] : 0 );
		return ( 0 !== $c ) ? $c : strcmp( $a['gen'], $b['gen'] );
	}

	public static function vals( $cookies, $name )
	{
		if( !self::has( $cookies, $name ) ) return array();
		$v   = $cookies[ $name ];
		$out = array();
		foreach( is_array( $v ) ? $v : array( $v ) as $x ) if( is_string( $x ) ) $out[] = $x;
		return $out;
	}

	public static function num_cmp( $a, $b )
	{
		$a = ltrim( (string) $a, '0' );
		$b = ltrim( (string) $b, '0' );
		if( strlen( $a ) !== strlen( $b ) ) return ( strlen( $a ) < strlen( $b ) ) ? -1 : 1;
		$c = strcmp( $a, $b );
		return ( $c < 0 ) ? -1 : ( ( $c > 0 ) ? 1 : 0 );
	}

	public static function usa_pick( $name, $values )
	{
		if( !count( $values ) ) return null;
		$values = array_values( $values );
		if( 'map_ccpa_optout_ex' === $name )
		{
			$common = explode( '.', $values[0] );
			foreach( $values as $value ) $common = array_values( array_intersect( $common, explode( '.', $value ) ) );
			return empty( $common ) ? null : implode( '.', array_values( array_unique( $common ) ) );
		}
		if( 'map_user_uuid' === $name ) return strtolower( $values[0] );
		$best = $values[0];
		foreach( $values as $value )
		{
			$a = explode( '.', $value );
			$b = explode( '.', $best );
			if( 'map_ccpa_optout' === $name )
			{
				$c = self::num_cmp( $a[0], $b[0] );
				if( $c > 0 || ( 0 === $c && self::num_cmp( $a[1], $b[1] ) > 0 ) ) $best = $value;
			}
			elseif( 'map_us_refusal' === $name )
			{
				$c = self::num_cmp( $a[0], $b[0] );
				if( $c > 0 || ( 0 === $c && count( $a ) > count( $b ) ) ) $best = $value;
			}
			elseif( self::num_cmp( $value, $best ) > 0 ) $best = $value;
		}
		return $best;
	}

	public static function cm_parse( $values, $keys )
	{
		$state = array();
		foreach( $values as $v )
		{
			$one = array();
			foreach( explode( '|', $v ) as $pair )
			{
				$p = explode( ':', $pair );
				$one[ $p[0] ] = ( isset( $p[1] ) && 'true' === $p[1] );
			}
			foreach( $keys as $k )
			{
				if( array_key_exists( $k, $one ) ) $state[ $k ] = array_key_exists( $k, $state ) ? ( $state[ $k ] && $one[ $k ] ) : $one[ $k ];
			}
		}
		$s = '';
		foreach( $keys as $k ) $s .= array_key_exists( $k, $state ) ? ( $state[ $k ] ? '1' : '0' ) : '-';
		$s = rtrim( $s, '-' );
		return ( '' === $s ) ? null : $s;
	}

	public static function cm_string( $L, $v )
	{
		$keys = self::cm_keys( $L );
		$out  = array();
		for( $i = 0; $i < strlen( $v ); $i++ ) if( '-' !== $v[ $i ] ) $out[] = $keys[ $i ] . ':' . ( '1' === $v[ $i ] ? 'true' : 'false' );
		return implode( '|', $out );
	}

	public static function is_cm_extra( $k )
	{
		return is_string( $k ) && 1 === preg_match( '/^[a-z0-9_]{1,40}$/D', $k ) && !in_array( $k, self::cm_keys( 'g' ), true );
	}
	public static function cm_extra( $values )
	{
		$state = array();
		foreach( $values as $v )
		{
			$one = array();
			foreach( explode( '|', $v ) as $pair )
			{
				$p = explode( ':', $pair );
				if( self::is_cm_extra( $p[0] ) ) $one[ $p[0] ] = ( isset( $p[1] ) && 'true' === $p[1] );
			}
			foreach( $one as $k => $b ) $state[ $k ] = array_key_exists( $k, $state ) ? ( $state[ $k ] && $b ) : $b;
		}
		return self::extra_list( $state );
	}
	public static function extra_list( $state )
	{
		$keys = array_map( 'strval', array_keys( $state ) );
		usort( $keys, 'strcmp' );
		$keys = array_slice( $keys, 0, self::MAP_CM_EXTRA_MAX );
		$out  = array();
		foreach( $keys as $k ) $out[] = array( $k, $state[ $k ] ? '1' : '0' );
		return count( $out ) ? $out : null;
	}
	public static function extra_merge( $a, $b, $over )
	{
		$state = array();
		if( is_array( $a ) ) foreach( $a as $p ) $state[ $p[0] ] = '1' === $p[1];
		if( is_array( $b ) ) foreach( $b as $p ) $state[ $p[0] ] = ( !$over && array_key_exists( $p[0], $state ) ) ? ( $state[ $p[0] ] && '1' === $p[1] ) : '1' === $p[1];
		return self::extra_list( $state );
	}
	public static function cm_g_string( $g, $e )
	{
		$out = array();
		if( null !== $g && '' !== $g ) { $s = self::cm_string( 'g', $g ); if( '' !== $s ) $out[] = $s; }
		if( is_array( $e ) ) foreach( $e as $p ) $out[] = $p[0] . ':' . ( '1' === $p[1] ? 'true' : 'false' );
		return implode( '|', $out );
	}

	public static function tech()
	{
		return array( array( 'z', 'map_geo' ), array( 't', 'map_tp' ), array( 'e', 'map_geo_tp' ), array( 'n', 'map_gtm_gw_reported' ) );
	}

	public static function geo_of( $v )
	{
		if( !is_string( $v ) || !preg_match( '/^\{"country":"([A-Za-z0-9]{0,16})","native":"(block|noblock)"(?:,"region":"([a-z]{2})?")?\}$/D', $v, $m ) ) return false;
		$z = array( 'country' => $m[1], 'native' => $m[2] );
		if( false !== strpos( $v, ',"region":' ) ) $z['region'] = isset( $m[3] ) ? $m[3] : '';
		return $z;
	}

	public static function optin_of( $v )
	{
		if( !is_string( $v ) || !preg_match( '/^([^~]+)~(s?d?p?)$/D', $v, $m ) ) return false;
		if( preg_match( '/^[0-9]{1,15}$/D', $m[1] ) ) return array( 'form' => 'n', 't' => (int) $m[1], 'letters' => $m[2] );
		$t = self::parse_iso( $m[1] );
		return ( null === $t ) ? false : array( 'form' => 'i', 't' => $t, 'letters' => $m[2] );
	}

	public static function geo_json( $z )
	{
		return '{"country":"' . $z['country'] . '","native":"' . $z['native'] . '"' . ( self::has( $z, 'region' ) ? ',"region":"' . $z['region'] . '"' : '' ) . '}';
	}

	public static function ends_with( $s, $tail ) { return strlen( $s ) > strlen( $tail ) && substr( $s, -strlen( $tail ) ) === $tail; }

	public static function usa_section( $cookies, $now )
	{
		$sec    = array();
		$picked = array();
		foreach( self::usa() as $p )
		{
			$ok = array();
			foreach( self::vals( $cookies, $p[1] ) as $x ) if( preg_match( self::usa_pat( $p[1] ), $x ) ) $ok[] = $x;
			$v = self::usa_pick( $p[1], $ok );
			if( null !== $v ) $picked[ $p[1] ] = $v;
		}
		foreach( array( array( 'map_ccpa_optout', 'map_ccpa_optout_wd' ), array( 'map_ccpa_limit', 'map_ccpa_limit_wd' ), array( 'map_ccpa_prof', 'map_ccpa_prof_wd' ) ) as $p )
		{
			if( !isset( $picked[ $p[0] ] ) || !isset( $picked[ $p[1] ] ) ) continue;
			$req = explode( '.', $picked[ $p[0] ] );
			if( self::num_cmp( $picked[ $p[1] ], $req[0] ) > 0 ) unset( $picked[ $p[0] ] ); else unset( $picked[ $p[1] ] );
		}
		if( isset( $picked['map_ccpa_optout_ex'] ) && !isset( $picked['map_ccpa_optout'] ) && isset( $picked['map_ccpa_optout_wd'] ) ) unset( $picked['map_ccpa_optout_ex'] );
		foreach( self::usa() as $p ) if( isset( $picked[ $p[1] ] ) ) self::usa_to_field( $sec, $p[0], $picked[ $p[1] ], $now );
		return $sec;
	}

	public static function usa_to_field( &$sec, $L, $v, $now )
	{
		if( 'O' === $L ) { $o = explode( '.', $v ); $sec['O'] = array( min( (int) $o[0], self::MAP_MAX_S ), min( (int) $o[1], self::MAP_MAX_S ) ); }
		elseif( 'E' === $L ) { $e = self::fit_tokens( explode( '.', $v ) ); if( !count( $e ) ) { unset( $sec['E'] ); return; } $sec['E'] = $e; }
		elseif( 'R' === $L ) $sec['R'] = preg_match( '/\.r$/D', $v ) ? array( 't' => min( (int) $v, self::MAP_MAX_S ), 'r' => true ) : array( 't' => min( (int) $v, self::MAP_MAX_S ) );
		else $sec[ $L ] = min( (int) $v, self::MAP_MAX_S );
		self::pset( $sec, 'X', $L, $now + 400 * self::MAP_DAY );
	}

	public static function find_block( $c, $gen36 )
	{
		if( !is_array( $c ) || isset( $c['fail'] ) || !isset( $c['blocks'] ) ) return null;
		foreach( $c['blocks'] as $b ) if( $b['gen'] === $gen36 ) return $b;
		return null;
	}

	public static function page_mode( $cfg, $obj, $ctx )
	{
		if( is_array( $cfg ) && ( array_key_exists( 'consent_cookie_v', $cfg ) || array_key_exists( 'consent_cookie_single', $cfg ) ) )
		{
			return isset( $cfg['consent_cookie_v'] ) && 1 === $cfg['consent_cookie_v'] && isset( $cfg['consent_cookie_single'] ) && true === $cfg['consent_cookie_single'];
		}
		$c = is_array( $obj ) && isset( $obj['c'] ) ? $obj['c'] : null;
		return null !== self::find_block( $c, self::gen_of( $ctx ) );
	}

	public static function cm_exp( $blk, $L, $field )
	{
		$e = null;
		for( $i = 0; $i < strlen( $blk[ $L ] ); $i++ )
		{
			if( '-' === $blk[ $L ][ $i ] ) continue;
			$y = self::pget( $blk, 'Y', self::cm_tok( $L, $i ) );
			$v = ( null !== $y ) ? $y : $field;
			if( null !== $v && ( null === $e || $v < $e ) ) $e = $v;
		}
		return $e;
	}

	public static function fit_tokens( $toks )
	{
		$out = array();
		foreach( $toks as $t )
		{
			$try = $out;
			$try[] = $t;
			if( strlen( implode( '-', $try ) ) > self::MAP_E_MAX ) break;
			$out = $try;
		}
		return $out;
	}

	public static function pad9( $n ) { return str_pad( (string) $n, 9, '0', STR_PAD_LEFT ); }

	public static function legacy_usa_value( $sec, $L )
	{
		switch( $L )
		{
			case 'O': return self::pad9( $sec['O'][0] ) . '.' . self::pad9( $sec['O'][1] );
			case 'E': return implode( '.', $sec['E'] );
			case 'R': return self::pad9( $sec['R']['t'] ) . ( !empty( $sec['R']['r'] ) ? '.r' : '' );
		}
		return self::pad9( $sec[ $L ] );
	}

	public static function fail_refusal( &$out, $sfx, $now )
	{
		$h = self::add_months( $now, 6 );
		$out[ 'map_accepted_all_cookie_policy' . $sfx ]       = array( 'v' => '-1', 'exp' => $h );
		$out[ 'map_accepted_something_cookie_policy' . $sfx ] = array( 'v' => '-1', 'exp' => $h );
	}

	public static function fexp( $blk, $L )
	{
		$x = self::pget( $blk, 'X', $L );
		return ( null !== $x ) ? $x : ( isset( $blk['h'] ) ? $blk['h'] : null );
	}

	public static function iexp( $blk, $id )
	{
		$y = self::pget( $blk, 'Y', $id );
		return ( null !== $y ) ? $y : ( isset( $blk['h'] ) ? $blk['h'] : null );
	}

	public static function put( &$out, $name, $v, $exp ) { $out[ $name ] = array( 'v' => $v, 'exp' => $exp ); }

	public static function today_names( $obj, $ctx, $pending = null )
	{
		$out = array();
		$now = $ctx['now'];
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$c   = isset( $obj['c'] ) ? $obj['c'] : null;
		$t   = isset( $obj['t'] ) ? $obj['t'] : null;
		$blk = ( is_array( $c ) && !isset( $c['fail'] ) ) ? self::find_block( $c, self::gen_of( $ctx ) ) : null;
		$pend = is_array( $c ) && !isset( $c['fail'] ) && ( null !== $pending ? true === $pending : self::trace_open( $c, $t, $ctx ) );
		if( $pend )
		{
			$pc = ( null !== $blk ) ? $c : array( 'v' => 1, 'sec' => array(), 'blocks' => array( array( 'gen' => self::gen_of( $ctx ) ) ) );
			$pb  = self::find_block( self::pending_c( $pc, $ctx, $now ), self::gen_of( $ctx ) );
			$blk = ( null !== $pb ) ? $pb : array( 'gen' => self::gen_of( $ctx ) );
		}
		if( null !== $blk )
		{
			$sec = isset( $c['sec'] ) ? $c['sec'] : array();
			$acc = self::accepted_of( $blk );
			if( null !== $acc[0] ) self::put( $out, 'map_accepted_all_cookie_policy' . $sfx, $acc[0]['v'], $acc[0]['exp'] );
			if( null !== $acc[1] ) self::put( $out, 'map_accepted_something_cookie_policy' . $sfx, $acc[1]['v'], $acc[1]['exp'] );
			foreach( array( array( 's', '1' ), array( 'x', '-1' ), array( 'k', '1' ), array( 'j', '-1' ) ) as $p )
			{
				if( isset( $blk[ $p[0] ] ) ) foreach( $blk[ $p[0] ] as $id ) self::put( $out, 'map_cookie_' . $id . $sfx, $p[1], self::iexp( $blk, (string) $id ) );
			}
			foreach( array( 'm', 'l' ) as $L ) if( self::has( $blk, $L ) ) self::put( $out, self::cm_name( $L ) . $sfx, self::cm_string( $L, $blk[ $L ] ), self::cm_exp( $blk, $L, self::fexp( $blk, $L ) ) );
			if( self::has( $blk, 'g' ) || self::has( $blk, 'e' ) ) self::put( $out, self::cm_name( 'g' ) . $sfx, self::cm_g_string( isset( $blk['g'] ) ? $blk['g'] : null, isset( $blk['e'] ) ? $blk['e'] : null ), self::has( $blk, 'g' ) ? self::cm_exp( $blk, 'g', self::fexp( $blk, 'g' ) ) : self::fexp( $blk, 'g' ) );
			if( self::has( $blk, 'd' ) ) self::put( $out, !empty( $ctx['shield'] ) ? 'map_last_c_m_date' : 'map_last_c_m_date' . $sfx, self::iso( $blk['d'] ), isset( $blk['h'] ) ? $blk['h'] : null );
			if( self::has( $blk, 'i' ) ) self::put( $out, 'map_implicit_consent' . $sfx, self::iso( $blk['i'] ), self::fexp( $blk, 'i' ) );
			if( self::has( $blk, 'w' ) ) self::put( $out, 'map_gpc_consent' . $sfx, self::iso( $blk['w'] ), self::fexp( $blk, 'w' ) );
			if( isset( $blk['b'] ) ) self::put( $out, 'map_iab_optin' . $sfx, ( 'i' === $blk['b']['form'] ? self::iso( $blk['b']['t'] ) : (string) $blk['b']['t'] ) . '~' . $blk['b']['letters'], self::fexp( $blk, 'b' ) );
			if( self::has( $blk, 'r' ) ) self::put( $out, 'map_refusal_mark' . $sfx, $blk['r'], self::fexp( $blk, 'r' ) );
			if( self::has( $blk, 'c' ) ) self::put( $out, 'MAP_GMTString' . $sfx, self::gmt( $blk['c'] ), $blk['c'] );
			foreach( self::usa() as $p ) if( self::has( $sec, $p[0] ) ) self::put( $out, $p[1], self::legacy_usa_value( $sec, $p[0] ), self::pget( $sec, 'X', $p[0] ) );
			if( self::has( $sec, 'u' ) ) self::put( $out, 'map_user_uuid', self::u_to_uuid( $sec['u'] ), self::pget( $sec, 'X', 'u' ) );
			if( self::has( $sec, 'f' ) ) self::put( $out, 'map_iab_sf1_rev', '1', self::pget( $sec, 'X', 'f' ) );
			if( self::has( $sec, 'y' ) && $sec['y'] <= $now && $now - $sec['y'] < 3 * self::MAP_DAY ) self::put( $out, 'map_ccpa_renew', '1', $sec['y'] + 3 * self::MAP_DAY );
			if( self::marks_stale( $c, $blk, array(), $ctx ) ) unset( $out[ 'map_implicit_consent' . $sfx ] );
			if( self::marks_stale( $c, $blk, array(), $ctx, true ) ) unset( $out[ 'map_gpc_consent' . $sfx ] );
		}
		if( is_array( $t ) && !isset( $t['fail'] ) )
		{
			if( isset( $t['z'] ) ) self::put( $out, 'map_geo', self::geo_json( $t['z'] ), self::pget( $t, 'X', 'z' ) );
			foreach( array( array( 't', 'map_tp' ), array( 'e', 'map_geo_tp' ), array( 'n', 'map_gtm_gw_reported' ) ) as $p )
			{
				if( self::has( $t, $p[0] ) ) self::put( $out, $p[1], '1', self::pget( $t, 'X', $p[0] ) );
			}
		}
		return $out;
	}

	public static function marks_stale( $c, $blk, $cookies, $ctx, $signal = false )
	{
		if( !( !empty( $ctx['shield'] ) || '' === self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null ) ) ) return false;
		if( !self::has( $blk, 'd' ) )
		{
			foreach( self::vals( is_array( $cookies ) ? $cookies : array(), 'map_last_c_m_date' ) as $v ) if( null !== self::parse_iso( $v ) ) return true;
			return false;
		}
		$lim = self::add_months( $blk['d'], 6 );
		foreach( $c['blocks'] as $b )
		{
			if( $b['gen'] === $blk['gen'] ) continue;
			if( self::has( $b, 'd' ) && $b['d'] > $blk['d'] ) return true;
			if( true !== $signal ) continue;
			$xa = self::pget( $b, 'X', 'a' );
			if( null !== $xa && $xa >= $lim ) return true;
			if( isset( $b['Y'] ) ) foreach( $b['Y'] as $p ) if( $p[1] >= $lim ) return true;
		}
		foreach( self::vals( is_array( $cookies ) ? $cookies : array(), 'map_last_c_m_date' ) as $v )
		{
			$t = self::parse_iso( $v );
			if( null !== $t && $t > $blk['d'] ) return true;
		}
		return false;
	}

	public static function marks_valid( $obj, $cookies, $ctx )
	{
		$c   = isset( $obj['c'] ) ? $obj['c'] : null;
		$blk = ( is_array( $c ) && !isset( $c['fail'] ) ) ? self::find_block( $c, self::gen_of( $ctx ) ) : null;
		if( null === $blk ) return array( 'implicit' => false, 'signal' => false );
		$stale = self::marks_stale( $c, $blk, $cookies, $ctx );
		$a     = isset( $blk['a'] ) ? $blk['a'] : '--';
		return array(
			'implicit' => self::has( $blk, 'i' ) && !$stale && ( self::has( $blk, 'd' ) ? $blk['i'] === $blk['d'] : 'y' === $a[0] ),
			'signal'   => self::has( $blk, 'w' ) && self::has( $blk, 'd' ) && $blk['w'] === $blk['d'] && !self::marks_stale( $c, $blk, $cookies, $ctx, true ),
		);
	}

	public static function has_neighbour( $cookies, $gen )
	{
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$old = ( '' !== $gen ) ? '__' . $gen : '';
		foreach( array_keys( $cookies ) as $n )
		{
			if( preg_match( '/^map_accepted_(?:all|something)_cookie_policy(.*)$/D', (string) $n, $m ) && $m[1] !== $sfx && ( '' === $old || $m[1] !== $old ) ) return true;
		}
		return false;
	}

	public static function legacy_deletes( $cookies, $ctx, $c = null )
	{
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$own = array();
		foreach( array( 'map_implicit_consent', 'map_gpc_consent', 'map_iab_optin', 'map_refusal_mark', 'MAP_GMTString', self::cm_name( 'g' ), self::cm_name( 'm' ), self::cm_name( 'l' ) ) as $n ) $own[] = $n . $sfx;
		$shared = array( 'map_user_uuid', 'map_iab_sf1_rev', 'map_geo', 'map_tp', 'map_geo_tp', 'map_gtm_gw_reported', 'map_last_c_m_date' );
		if( '' !== $sfx ) { $own[] = 'map_last_c_m_date' . $sfx; $own[] = 'map_form_date' . $sfx; }
		$nb  = self::has_neighbour( $cookies, $gen );
		$sec    = ( is_array( $c ) && !isset( $c['fail'] ) && isset( $c['sec'] ) ) ? $c['sec'] : array();
		$keep_u = isset( $ctx['ccpaTab'] ) && true === $ctx['ccpaTab'];
		foreach( self::usa() as $p ) if( 'R' !== $p[0] && 'A' !== $p[0] && ( self::has( $sec, $p[0] ) || count( self::vals( $cookies, $p[1] ) ) ) ) $keep_u = true;
		$out = array();
		foreach( array_keys( $cookies ) as $n )
		{
			$n = (string) $n;
			if( 'map_user_uuid' === $n && $keep_u ) continue;
			if( in_array( $n, $own, true ) || null !== self::legacy_id( $n, $gen ) || ( !$nb && in_array( $n, $shared, true ) ) ) $out[] = $n;
		}
		usort( $out, 'strcmp' );
		return $out;
	}

	public static function mirror_kept( $c0, $cookies, $ctx )
	{
		$gen  = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx  = ( '' !== $gen ) ? '_' . $gen : '';
		$acc  = array( 'map_accepted_all_cookie_policy' . $sfx, 'map_accepted_something_cookie_policy' . $sfx );
		$mine = array( 'map_refusal_mark' . $sfx, self::cm_name( 'g' ) . $sfx, self::cm_name( 'm' ) . $sfx, self::cm_name( 'l' ) . $sfx );
		foreach( array_keys( $cookies ) as $n )
		{
			$n = (string) $n;
			if( in_array( $n, $mine, true ) || null !== self::legacy_id( $n, $gen ) ) return array();
			if( in_array( $n, $acc, true ) ) foreach( self::vals( $cookies, $n ) as $v ) if( '-1' !== $v ) return array();
		}
		$blk  = ( is_array( $c0 ) && !isset( $c0['fail'] ) ) ? self::find_block( $c0, self::gen_of( $ctx ) ) : null;
		$a    = ( null !== $blk && isset( $blk['a'] ) ) ? $blk['a'] : '--';
		$kept = array();
		foreach( $acc as $i => $n ) if( '-' === substr( $a, $i, 1 ) && count( self::vals( $cookies, $n ) ) ) $kept[] = $n;
		return $kept;
	}

	public static function mirror_only( $c0, $cookies, $ctx )
	{
		$kept = self::mirror_kept( $c0, $cookies, $ctx );
		if( !count( $kept ) ) return $cookies;
		$out = array();
		foreach( $cookies as $n => $v ) if( !in_array( (string) $n, $kept, true ) ) $out[ $n ] = $v;
		return $out;
	}

	public static function import_bare( $c0, $cookies, $ctx, $base = false, $t = null )
	{
		$g36 = self::gen_of( $ctx );
		$tmp = is_array( $c0 ) ? $c0 : array( 'v' => 1, 'sec' => array(), 'blocks' => array() );
		$tmp['blocks'][] = array( 'gen' => $g36 );
		$r = self::import_foreign( array( 'c' => $tmp, 't' => $t ), $cookies, $ctx, false !== $base ? $base : $c0 );
		if( count( $r['imported'] ) ) return array( 'c' => self::settle_block( $r['c'], $g36, $ctx['now'] ), 'imported' => $r['imported'], 'renewed_only' => isset( $r['renewed_only'] ) ? $r['renewed_only'] : array(), 'dated_by' => isset( $r['dated_by'] ) ? $r['dated_by'] : null, 'form_mark' => isset( $r['form_mark'] ) ? $r['form_mark'] : null );
		return !empty( $r['served'] ) ? array( 'c' => $r['c'], 'imported' => array() ) : array( 'c' => $c0, 'imported' => array() );
	}

	public static function write_plan( $obj, $cookies, $ctx, $prev = false )
	{
		$c0   = isset( $obj['c'] ) ? $obj['c'] : null;
		$g36  = self::gen_of( $ctx );
		$bare = !( is_array( $c0 ) && isset( $c0['fail'] ) ) && null === self::find_block( $c0, $g36 );
		$kept = self::mirror_kept( false !== $prev ? $prev : $c0, $cookies, $ctx );
		$ck   = self::mirror_only( false !== $prev ? $prev : $c0, $cookies, $ctx );
		$r    = $bare ? self::import_bare( $c0, $ck, $ctx, $prev, isset( $obj['t'] ) ? $obj['t'] : null ) : self::import_foreign( $obj, $ck, $ctx, $prev );
		$held = array();
		$usan = array();
		foreach( self::usa() as $p ) $usan[] = $p[1];
		foreach( $r['imported'] as $n ) if( !in_array( $n, isset( $r['renewed_only'] ) ? $r['renewed_only'] : array(), true ) && !in_array( $n, $usan, true ) ) $held[] = $n;
		if( count( $held ) ) foreach( array_keys( $cookies ) as $n )
		{
			$n = (string) $n;
			if( null !== self::legacy_id( $n, self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null ) ) && in_array( '-1', self::vals( $cookies, $n ), true ) && !in_array( $n, $held, true ) ) $held[] = $n;
		}
		if( count( $held ) && isset( $r['dated_by'] ) && null !== $r['dated_by'] ) $held[] = $r['dated_by'];
		if( count( $held ) && isset( $r['form_mark'] ) && null !== $r['form_mark'] ) $held[] = $r['form_mark'];
		$r    = self::keep_uuid( self::align_usa( self::close_pairs( $r, $cookies, $ctx, $prev ), $cookies, $ctx, $prev ), $cookies, $ctx );
		if( is_array( $r['c'] ) && !isset( $r['c']['fail'] ) ) $r['c'] = self::fit_cap( $r['c'], $ctx );
		$keep = self::mirror( array( 'c' => $r['c'], 't' => null ), $ctx );
		$keep = $keep['set'];
		$m    = self::mirror( array( 'c' => $r['c'], 't' => null ), $ctx, $cookies, false !== $prev ? $prev : $c0 );
		$del  = array();
		if( $bare )
		{
			foreach( $r['imported'] as $n ) if( !isset( $keep[ $n ] ) ) $del[] = $n;
			foreach( $m['del'] as $n ) if( 0 !== strpos( $n, 'map_accepted_' ) && !in_array( $n, $del, true ) ) $del[] = $n;
			$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
			foreach( array_keys( $cookies ) as $n )
			{
				$n = (string) $n;
				if( null !== self::legacy_id( $n, $gen ) && in_array( '1', self::vals( $cookies, $n ), true ) && !in_array( $n, $del, true ) ) $del[] = $n;
			}
		}
		else
		{
			foreach( self::legacy_deletes( $cookies, $ctx, $r['c'] ) as $n ) if( !isset( $keep[ $n ] ) ) $del[] = $n;
			foreach( $m['del'] as $n ) if( !in_array( $n, $del, true ) ) $del[] = $n;
			$rb  = ( is_array( $r['c'] ) && !isset( $r['c']['fail'] ) ) ? self::find_block( $r['c'], $g36 ) : null;
			$ra  = ( null !== $rb && isset( $rb['a'] ) ) ? $rb['a'] : '--';
			$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
			$sfx = ( '' !== $gen ) ? '_' . $gen : '';
			$acc = array( 'map_accepted_all_cookie_policy' . $sfx, 'map_accepted_something_cookie_policy' . $sfx );
			$out = array();
			foreach( $del as $n ) { $i = array_search( $n, $acc, true ); if( !( in_array( $n, $kept, true ) && false !== $i && '-' === substr( $ra, $i, 1 ) ) ) $out[] = $n; }
			$del = $out;
		}
		$out = array();
		foreach( $del as $n ) if( !in_array( $n, $held, true ) ) $out[] = $n;
		$del = $out;
		usort( $del, 'strcmp' );
		if( isset( $r['uuid'] ) ) $m['set']['map_user_uuid'] = $r['uuid'];
		return array( 'c' => $r['c'], 'imported' => $r['imported'], 'set' => $m['set'], 'del' => $del );
	}

	public static function close_pairs( $r, $cookies, $ctx, $prev = false )
	{
		$c = $r['c'];
		if( !is_array( $c ) || isset( $c['fail'] ) ) return $r;
		$ps = ( is_array( $prev ) && !isset( $prev['fail'] ) && isset( $prev['sec'] ) ) ? $prev['sec'] : array();
		$changed = false;
		foreach( array( array( 'O', 'map_ccpa_optout', 'P', 'map_ccpa_optout_wd' ), array( 'L', 'map_ccpa_limit', 'M', 'map_ccpa_limit_wd' ), array( 'F', 'map_ccpa_prof', 'G', 'map_ccpa_prof_wd' ) ) as $q )
		{
			if( !self::has( $c['sec'], $q[0] ) || !self::has( $c['sec'], $q[2] ) ) continue;
			$wins = $c['sec'][ $q[2] ] > ( 'O' === $q[0] ? $c['sec']['O'][0] : $c['sec'][ $q[0] ] );
			$lose = $wins ? $q[0] : $q[2];
			if( count( self::vals( $cookies, $wins ? $q[1] : $q[3] ) ) || ( false !== $prev && !self::has( $ps, $lose ) ) ) continue;
			unset( $c['sec'][ $lose ] );
			self::pdel( $c['sec'], 'X', $lose );
			if( 'O' === $lose ) { unset( $c['sec']['E'] ); self::pdel( $c['sec'], 'X', 'E' ); }
			$changed = true;
		}
		if( !$changed ) return $r;
		if( !count( $r['imported'] ) && empty( $r['bumped'] ) ) self::bump( $c );
		return array( 'c' => self::norm_c( $c, $ctx['now'] ), 'imported' => $r['imported'], 'bumped' => true );
	}

	public static function align_usa( $r, $cookies, $ctx, $prev = false )
	{
		$c   = $r['c'];
		$dom = ( isset( $ctx['cookieDomain'] ) && true === $ctx['cookieDomain'] ) || ( isset( $ctx['cookieDomainOffHost'] ) && true === $ctx['cookieDomainOffHost'] );
		if( !$dom || !is_array( $c ) || isset( $c['fail'] ) ) return $r;
		$ps = ( is_array( $prev ) && !isset( $prev['fail'] ) && isset( $prev['sec'] ) ) ? $prev['sec'] : null;
		$changed = false;
		foreach( self::usa() as $p )
		{
			if( 'E' === $p[0] || !self::has( $c['sec'], $p[0] ) ) continue;
			if( false !== $prev && !( null !== $ps && self::has( $ps, $p[0] ) && self::legacy_usa_value( $ps, $p[0] ) === self::legacy_usa_value( $c['sec'], $p[0] ) ) ) continue;
			$phys  = array();
			$equal = false;
			foreach( self::vals( $cookies, $p[1] ) as $x )
			{
				if( !preg_match( self::usa_pat( $p[1] ), $x ) ) continue;
				$phys[] = $x;
				$tx = array();
				self::usa_to_field( $tx, $p[0], $x, $ctx['now'] );
				if( self::legacy_usa_value( $tx, $p[0] ) === self::legacy_usa_value( $c['sec'], $p[0] ) ) $equal = true;
			}
			if( !count( $phys ) || $equal ) continue;
			$t = array();
			self::usa_to_field( $t, $p[0], self::usa_pick( $p[1], $phys ), $ctx['now'] );
			$mine   = self::legacy_usa_value( $c['sec'], $p[0] );
			$theirs = self::legacy_usa_value( $t, $p[0] );
			if( $mine === $theirs || ( 'R' === $p[0] && !empty( $c['sec']['R']['r'] ) !== !empty( $t['R']['r'] ) ) ) continue;
			$c['sec'][ $p[0] ] = $t[ $p[0] ];
			$changed = true;
		}
		if( !$changed ) return $r;
		if( !count( $r['imported'] ) ) self::bump( $c );
		return array( 'c' => self::norm_c( $c, $ctx['now'] ), 'imported' => $r['imported'], 'bumped' => true );
	}

	public static function keep_uuid( $r, $cookies, $ctx )
	{
		$c = $r['c'];
		if( !is_array( $c ) || isset( $c['fail'] ) ) return $r;
		$dom  = ( isset( $ctx['cookieDomain'] ) && true === $ctx['cookieDomain'] ) || ( isset( $ctx['cookieDomainOffHost'] ) && true === $ctx['cookieDomainOffHost'] );
		$req  = self::has_request( $c['sec'] );
		$phys = array();
		foreach( self::vals( $cookies, 'map_user_uuid' ) as $x ) if( preg_match( self::usa_pat( 'map_user_uuid' ), $x ) ) $phys[] = $x;
		$pu  = count( $phys ) ? self::uuid_to_u( self::usa_pick( 'map_user_uuid', $phys ) ) : null;
		$out = array( 'c' => $c, 'imported' => $r['imported'] );
		if( !self::has( $c['sec'], 'u' ) )
		{
			if( null === $pu ) return $out;
			$own = self::find_block( $c, self::gen_of( $ctx ) );
			$c['sec']['u'] = $pu;
			self::pset( $c['sec'], 'X', 'u', $req ? $ctx['now'] + 400 * self::MAP_DAY : ( ( null !== $own && self::has( $own, 'h' ) ) ? $own['h'] : self::add_months( $ctx['now'], 6 ) ) );
			if( !count( $r['imported'] ) && empty( $r['bumped'] ) ) self::bump( $c );
			$out['c'] = self::norm_c( $c, $ctx['now'] );
			return $out;
		}
		if( !$dom || !$req ) return $out;
		foreach( $phys as $x ) if( self::uuid_to_u( strtolower( $x ) ) === $c['sec']['u'] ) return $out;
		$out['uuid'] = array( 'v' => self::u_to_uuid( $c['sec']['u'] ), 'exp' => self::pget( $c['sec'], 'X', 'u' ) );
		return $out;
	}

	public static function zone_implicit( $obj, $ctx )
	{
		$c = isset( $obj['c'] ) ? $obj['c'] : null;
		if( is_array( $c ) && isset( $c['fail'] ) ) return false;
		$blk = self::find_block( $c, self::gen_of( $ctx ) );
		return !( null !== $blk && isset( $blk['a'] ) && 'n' === $blk['a'][0] && null !== self::pget( $blk, 'X', 'a' ) );
	}

	public static function accepted_of( $blk )
	{
		$out = array( null, null );
		if( null === $blk ) return $out;
		$a   = isset( $blk['a'] ) ? $blk['a'] : '--';
		$exp = self::fexp( $blk, 'a' );
		for( $i = 0; $i < 2; $i++ ) if( '-' !== $a[ $i ] ) $out[ $i ] = array( 'v' => 'y' === $a[ $i ] ? '1' : '-1', 'exp' => $exp );
		return $out;
	}

	public static function settle_block( $c, $gen36, $now )
	{
		foreach( $c['blocks'] as $i => $b )
		{
			if( $b['gen'] !== $gen36 ) continue;
			self::settle_one( $b, self::add_months( $now, 6 ) );
			$c['blocks'][ $i ] = $b;
		}
		return self::norm_c( $c, $now );
	}

	public static function legacy_id( $name, $gen )
	{
		if( 0 !== strpos( $name, 'map_cookie_' ) ) return null;
		$rest = self::sub( $name, 11 );
		if( '' !== $gen )
		{
			if( self::ends_with( $rest, '__' . $gen ) ) return null;
			if( !self::ends_with( $rest, '_' . $gen ) ) return null;
			$id = substr( $rest, 0, -strlen( '_' . $gen ) );
		}
		else
		{
			if( preg_match( '/_\d{9,11}$/D', $rest ) ) return null;
			$id = $rest;
		}
		return ( null !== self::id_list( (string) $id, false ) ) ? (string) $id : null;
	}

	public static function deny_for( &$o, $prop, $key, $cur, $h6 ) { if( null === $cur || $cur < $h6 ) self::pset( $o, $prop, $key, $h6 ); }

	public static function foreign( $cookies, $mir, $n )
	{
		$out = array();
		foreach( self::vals( $cookies, $n ) as $x ) if( !( isset( $mir[ $n ] ) && $mir[ $n ]['v'] === $x ) ) $out[] = $x;
		return $out;
	}

	public static function import_deny( &$blk, $id, $h6 )
	{
		$p = self::id_list( (string) $id, false );
		self::remove_id( $blk, $p['other'], $p['v'] );
		if( !( isset( $blk[ $p['L'] ] ) && in_array( $p['v'], $blk[ $p['L'] ], true ) ) ) self::add_id( $blk, $p['L'], $p['v'] );
		$y = self::pget( $blk, 'Y', (string) $p['v'] );
		self::deny_for( $blk, 'Y', (string) $p['v'], ( null !== $y ) ? $y : ( isset( $blk['h'] ) ? $blk['h'] : null ), $h6 );
	}

	public static function import_foreign( $obj, $cookies, $ctx, $base = false )
	{
		$now = $ctx['now'];
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$c   = isset( $obj['c'] ) ? $obj['c'] : null;
		$g36 = self::gen_of( $ctx );
		if( !is_array( $c ) || isset( $c['fail'] ) || null === self::find_block( $c, $g36 ) ) return array( 'c' => $c, 'imported' => array() );
		$o  = $c;
		$bi = -1;
		foreach( $o['blocks'] as $i => $b ) if( $b['gen'] === $g36 ) $bi = $i;
		$blk = $o['blocks'][ $bi ];
		$sec = $o['sec'];
		$got = array();
		$ren = array();
		$b0   = ( false !== $base ) ? $base : $c;
		$bsec = ( is_array( $b0 ) && !isset( $b0['fail'] ) && isset( $b0['sec'] ) ) ? $b0['sec'] : array();
		$mm  = self::mirror( array( 'c' => $b0, 't' => null ), $ctx );
		$mir = $mm['set'];
		$h6  = self::add_months( $now, 6 );
		$hh  = isset( $blk['h'] ) ? $blk['h'] : null;
		$h_imp = $h6;
		$dn    = ( ( isset( $ctx['shield'] ) && true === $ctx['shield'] ) || '' === $gen ) ? 'map_last_c_m_date' : 'map_last_c_m_date' . $sfx;
		$ld    = null;
		$ld_own = false;
		foreach( ( $dn !== 'map_last_c_m_date' . $sfx && '' !== $sfx ) ? array( $dn, 'map_last_c_m_date' . $sfx ) : array( $dn ) as $nm )
		{
			foreach( self::foreign( $cookies, $mir, $nm ) as $v ) { $x = self::parse_iso( $v ); if( null !== $x && ( null === $ld || $x > $ld ) ) { $ld = $x; $ld_own = ( $nm !== $dn ); } }
		}
		$fmark = null;
		if( !$ld_own && null !== $ld && '' !== $sfx && $dn === 'map_last_c_m_date' . $sfx )
		{
			foreach( self::foreign( $cookies, $mir, 'map_form_date' . $sfx ) as $v ) if( self::parse_iso( $v ) === $ld ) { $ld_own = true; $fmark = 'map_form_date' . $sfx; }
		}
		$undated = isset( $ctx['gpc'] ) && true === $ctx['gpc'] && !( isset( $ctx['prevImport'] ) && true === $ctx['prevImport'] && !( isset( $ctx['prevFull'] ) && true === $ctx['prevFull'] ) );
		$rmark = false;
		foreach( self::foreign( $cookies, $mir, 'map_refusal_mark' . $sfx ) as $v ) if( preg_match( '/^rp?$/D', $v ) ) $rmark = true;
		if( !$undated && null !== $ld && ( $ld_own || $rmark ) )
		{
			$po = self::vals( $cookies, 'map_ccpa_optout' );
			$po = count( $po ) ? $po[0] : null;
			$pm = is_string( $po ) && preg_match( '/^(\d{9,11})\.(\d{9,11})$/D', $po, $om );
			$o2 = $pm ? (int) $om[2] : ( self::has( $bsec, 'O' ) ? $bsec['O'][1] : null );
			$o1 = $pm ? (int) $om[1] : ( self::has( $bsec, 'O' ) ? $bsec['O'][0] : null );
			if( $ld_own || !( null !== $o2 && abs( $o2 - self::floor_s( $ld ) ) <= 1 && $o1 < $o2 ) ) $undated = true;
		}
		$blk0 = self::find_block( $c, $g36 );
		$ot    = ( isset( $obj['t'] ) && is_array( $obj['t'] ) && !isset( $obj['t']['fail'] ) ) ? self::own_trace( $obj['t'], $g36 ) : null;
		if( null !== $ot && isset( $ot['x'] ) && ( null === $ld || $ot['x'] >= self::add_months( $ld, 6 ) ) && self::trace_open( $c, $obj['t'], $ctx ) )
		{
			if( $ot['x'] + 1 > $now && $ot['x'] + 1 < $h6 ) $h_imp = $ot['x'] + 1;
		}
		else
		{
			if( null !== $ot && ( !isset( $ot['t'] ) || ( null !== $ld && $ot['t'] >= $ld ) ) ) $undated = true;
			if( null !== $ld && !$undated && $ld <= $now && ( !self::has( $blk0, 'd' ) || $ld > $blk0['d'] ) && self::add_months( $ld, 6 ) > $now && self::add_months( $ld, 6 ) < $h6 ) $h_imp = self::add_months( $ld, 6 );
		}
		if( isset( $ctx['prevImport'] ) && true === $ctx['prevImport'] && !$undated && null !== $ld && $ld <= $now && self::add_months( $ld, 6 ) > $now && self::add_months( $ld, 6 ) < $h6 ) $h_imp = self::add_months( $ld, 6 );
		$a   = isset( $blk['a'] ) ? $blk['a'] : '--';
		foreach( array( 'map_accepted_all_cookie_policy' . $sfx, 'map_accepted_something_cookie_policy' . $sfx ) as $i => $n )
		{
			if( in_array( '-1', self::foreign( $cookies, $mir, $n ), true ) && 'n' !== $a[ $i ] ) { $a[ $i ] = 'n'; $got[] = $n; }
		}
		if( count( $got ) )
		{
			$blk['a'] = $a;
			$x = self::pget( $blk, 'X', 'a' );
			if( 'y' !== $a[0] ) self::deny_for( $blk, 'X', 'a', ( null !== $x ) ? $x : $hh, $h_imp );
			unset( $blk['i'] );
			self::pdel( $blk, 'X', 'i' );
		}
		if( in_array( 'map_accepted_something_cookie_policy' . $sfx, $got, true ) )
		{
			$all = array_merge( isset( $blk['s'] ) ? $blk['s'] : array(), isset( $blk['k'] ) ? $blk['k'] : array() );
			foreach( $all as $id ) self::import_deny( $blk, $id, $h_imp );
		}
		$renew   = in_array( '-1', self::vals( $cookies, 'map_accepted_all_cookie_policy' . $sfx ), true ) || in_array( '-1', self::vals( $cookies, 'map_accepted_something_cookie_policy' . $sfx ), true );
		$renewed = false;
		$mark = false;
		foreach( self::vals( $cookies, 'map_refusal_mark' . $sfx ) as $v ) if( preg_match( '/^rp?$/D', $v ) ) $mark = true;
		$bblk = ( is_array( $b0 ) && !isset( $b0['fail'] ) ) ? self::find_block( $b0, $g36 ) : null;
		if( $mark && in_array( '-1', self::vals( $cookies, 'map_accepted_something_cookie_policy' . $sfx ), true ) && ( isset( $blk['s'] ) || isset( $blk['k'] ) ) )
		{
			$all = array_merge( isset( $blk['s'] ) ? $blk['s'] : array(), isset( $blk['k'] ) ? $blk['k'] : array() );
			foreach( $all as $id )
			{
				$p = self::id_list( (string) $id, false );
				if( null !== $p && null !== $bblk && isset( $bblk[ $p['L'] ] ) && in_array( $p['v'], $bblk[ $p['L'] ], true ) && isset( $blk[ $p['other'] ] ) && in_array( $p['v'], $blk[ $p['other'] ], true ) ) continue;
				self::import_deny( $blk, $id, $h_imp );
				$renewed = true;
			}
		}
		$names = array_map( 'strval', array_keys( $cookies ) );
		usort( $names, 'strcmp' );
		foreach( $names as $n )
		{
			$id = self::legacy_id( $n, $gen );
			if( null === $id || !in_array( '-1', self::foreign( $cookies, $mir, $n ), true ) ) continue;
			$p = self::id_list( $id, false );
			if( null !== $bblk && isset( $bblk[ $p['L'] ] ) && in_array( $p['v'], $bblk[ $p['L'] ], true ) && isset( $blk[ $p['other'] ] ) && in_array( $p['v'], $blk[ $p['other'] ], true ) ) continue;
			if( isset( $blk[ $p['L'] ] ) && in_array( $p['v'], $blk[ $p['L'] ], true ) )
			{
				if( !$renew ) continue;
				$y = self::pget( $blk, 'Y', (string) $p['v'] );
				if( null === $y ) $y = isset( $blk['h'] ) ? $blk['h'] : null;
				if( null !== $y && $y >= $h_imp ) continue;
				$renewed = true;
				$ren[] = $n;
			}
			self::import_deny( $blk, $id, $h_imp );
			$got[] = $n;
		}
		if( $renewed && isset( $blk['a'] ) && false !== strpos( $blk['a'], 'n' ) && 'y' !== $blk['a'][0] )
		{
			$x = self::pget( $blk, 'X', 'a' );
			self::deny_for( $blk, 'X', 'a', ( null !== $x ) ? $x : $hh, $h_imp );
		}
		$pconv = isset( $ctx['prevConv'] ) && true === $ctx['prevConv'];
		$kx    = $h_imp === $h6 && ( $pconv || ( isset( $ctx['prevAlone'] ) && true === $ctx['prevAlone'] && null !== $ld && self::add_months( $ld, 6 ) > $now && self::add_months( $ld, 6 ) < $h6 ) );
		$h_k   = ( $kx && !$pconv ) ? self::add_months( $ld, 6 ) : $h_imp;
		foreach( array( 'g', 'm', 'l' ) as $L )
		{
			$n    = self::cm_name( $L ) . $sfx;
			$seen = self::cm_parse( self::foreign( $cookies, $mir, $n ), self::cm_keys( $L ) );
			if( null === $seen ) continue;
			$keys    = self::cm_keys( $L );
			$changed = false;
			for( $i = 0; $i < strlen( $seen ); $i++ )
			{
				$cur = isset( $blk[ $L ] ) ? $blk[ $L ] : '';
				if( '0' === $seen[ $i ] && $i < strlen( $cur ) && '0' === $cur[ $i ] && ( $h_imp !== $h6 || $kx ) )
				{
					$tok = self::cm_tok( $L, $i );
					$y   = self::pget( $blk, 'Y', $tok );
					$x   = self::pget( $blk, 'X', $L );
					$y0  = ( null !== $y ) ? $y : ( ( null !== $x ) ? $x : $hh );
					if( null === $y0 || $y0 < $h_k )
					{
						self::deny_for( $blk, 'Y', $tok, $y0, $h_k );
						$changed = true;
					}
					continue;
				}
				if( '0' !== $seen[ $i ] || ( $i < strlen( $cur ) && '0' === $cur[ $i ] ) ) continue;
				$blk[ $L ] = self::cm_set( isset( $blk[ $L ] ) ? $blk[ $L ] : null, $L, $keys[ $i ], false );
				$tok = self::cm_tok( $L, $i );
				$y   = self::pget( $blk, 'Y', $tok );
				$x   = self::pget( $blk, 'X', $L );
				self::deny_for( $blk, 'Y', $tok, ( null !== $y ) ? $y : ( ( null !== $x ) ? $x : $hh ), $h_imp );
				$changed = true;
			}
			if( $changed ) $got[] = $n;
		}
		$fe = self::cm_extra( self::foreign( $cookies, $mir, self::cm_name( 'g' ) . $sfx ) );
		if( null !== $fe )
		{
			$ne = self::extra_merge( isset( $blk['e'] ) ? $blk['e'] : null, $fe, true );
			if( !isset( $blk['e'] ) || $ne !== $blk['e'] ) { $blk['e'] = $ne; if( !in_array( self::cm_name( 'g' ) . $sfx, $got, true ) ) $got[] = self::cm_name( 'g' ) . $sfx; }
		}
		$rn      = 'map_refusal_mark' . $sfx;
		$letters = isset( $blk['r'] ) ? $blk['r'] : '';
		$before  = ( null !== $bblk && isset( $bblk['r'] ) ) ? $bblk['r'] : '';
		foreach( self::foreign( $cookies, $mir, $rn ) as $v ) if( preg_match( '/^(rp|r|p)$/D', $v ) ) foreach( array( 'r', 'p' ) as $ch ) if( false !== strpos( $v, $ch ) && !( false !== strpos( $before, $ch ) && false === strpos( isset( $blk['r'] ) ? $blk['r'] : '', $ch ) ) ) $letters .= $ch;
		$r = ( false !== strpos( $letters, 'r' ) ? 'r' : '' ) . ( false !== strpos( $letters, 'p' ) ? 'p' : '' );
		if( '' !== $r && ( !isset( $blk['r'] ) || $r !== $blk['r'] ) )
		{
			$blk['r'] = $r;
			$x = self::pget( $blk, 'X', 'r' );
			self::deny_for( $blk, 'X', 'r', ( null !== $x ) ? $x : $hh, $h_imp );
			$got[] = $rn;
		}
		foreach( array( array( 'O', 'map_ccpa_optout' ), array( 'L', 'map_ccpa_limit' ), array( 'F', 'map_ccpa_prof' ), array( 'R', 'map_us_refusal' ), array( 'A', 'map_us_reapply' ) ) as $p )
		{
			$f = array();
			foreach( self::foreign( $cookies, $mir, $p[1] ) as $x )
			{
				if( !preg_match( self::usa_pat( $p[1] ), $x ) ) continue;
				$t = array();
				self::usa_to_field( $t, $p[0], $x, $now );
				$f[] = self::legacy_usa_value( $t, $p[0] );
			}
			if( !count( $f ) ) continue;
			$mine = self::has( $sec, $p[0] ) ? self::legacy_usa_value( $sec, $p[0] ) : null;
			$best = self::usa_pick( $p[1], array_merge( null !== $mine ? array( $mine ) : array(), $f ) );
			if( $best === $mine ) continue;
			$wd  = array( 'O' => 'P', 'L' => 'M', 'F' => 'G' );
			$wdn = array( 'O' => 'map_ccpa_optout_wd', 'L' => 'map_ccpa_limit_wd', 'F' => 'map_ccpa_prof_wd' );
			$t   = array();
			self::usa_to_field( $t, $p[0], $best, $now );
			$req_t = ( 'O' === $p[0] ) ? $t['O'][0] : ( ( 'R' === $p[0] ) ? $t['R']['t'] : $t[ $p[0] ] );
			$w     = isset( $wd[ $p[0] ] ) ? $wd[ $p[0] ] : null;
			$by_form = null !== $w && self::has( $sec, $w ) && self::has( $bsec, $w ) && self::canon( $bsec[ $w ] ) === self::canon( $sec[ $w ] ) && !count( self::vals( $cookies, $wdn[ $p[0] ] ) );
			$fresh = null !== $w && self::has( $sec, $w ) && !( self::has( $bsec, $w ) && self::canon( $bsec[ $w ] ) === self::canon( $sec[ $w ] ) );
			if( null !== $w && self::has( $sec, $w ) && ( $sec[ $w ] > $req_t || ( $fresh && $sec[ $w ] == $req_t ) ) && !$by_form ) continue;
			$later = false;
			if( null !== $w ) foreach( self::vals( $cookies, $wdn[ $p[0] ] ) as $x )
			{
				if( preg_match( '/^\d{9,11}$/D', $x ) && (int) $x > $req_t ) $later = true;
			}
			if( null !== $w && !self::has( $sec, $w ) && $later ) continue;
			self::usa_to_field( $sec, $p[0], $best, $now );
			$got[] = $p[1];
			if( null !== $w && self::has( $sec, $w ) && ( $by_form || !( $sec[ $w ] > $req_t ) ) ) { unset( $sec[ $w ] ); self::pdel( $sec, 'X', $w ); }
		}
		$served = false;
		foreach( array( array( 'P', 'map_ccpa_optout_wd', 'O', 'map_ccpa_optout' ), array( 'M', 'map_ccpa_limit_wd', 'L', 'map_ccpa_limit' ), array( 'G', 'map_ccpa_prof_wd', 'F', 'map_ccpa_prof' ) ) as $q )
		{
			if( !self::has( $sec, $q[2] ) || count( self::vals( $cookies, $q[3] ) ) ) continue;
			if( !self::has( $bsec, $q[2] ) ) continue;
			$f = array();
			foreach( self::foreign( $cookies, $mir, $q[1] ) as $x ) if( preg_match( self::usa_pat( $q[1] ), $x ) ) $f[] = $x;
			if( !count( $f ) ) continue;
			$t = array();
			self::usa_to_field( $t, $q[0], self::usa_pick( $q[1], $f ), $now );
			if( !( $t[ $q[0] ] > ( 'O' === $q[2] ? $sec['O'][0] : $sec[ $q[2] ] ) ) ) continue;
			self::usa_to_field( $sec, $q[0], self::usa_pick( $q[1], $f ), $now );
			unset( $sec[ $q[2] ] );
			self::pdel( $sec, 'X', $q[2] );
			if( 'O' === $q[2] ) { unset( $sec['E'] ); self::pdel( $sec, 'X', 'E' ); }
			$served = true;
		}
		$fwd = array();
		foreach( self::foreign( $cookies, $mir, 'map_ccpa_optout_wd' ) as $x ) if( preg_match( self::usa_pat( 'map_ccpa_optout_wd' ), $x ) ) $fwd[] = $x;
		if( !self::has( $sec, 'O' ) && !self::has( $sec, 'P' ) && count( $fwd ) ) { self::usa_to_field( $sec, 'P', self::usa_pick( 'map_ccpa_optout_wd', $fwd ), $now ); $got[] = 'map_ccpa_optout_wd'; }
		$fx = array();
		foreach( self::foreign( $cookies, $mir, 'map_ccpa_optout_ex' ) as $x ) if( preg_match( self::usa_pat( 'map_ccpa_optout_ex' ), $x ) ) $fx[] = $x;
		if( isset( $sec['E'] ) && isset( $bsec['E'] ) && count( self::vals( $cookies, 'map_ccpa_optout' ) ) && !count( self::vals( $cookies, 'map_ccpa_optout_ex' ) ) )
		{
			unset( $sec['E'] );
			self::pdel( $sec, 'X', 'E' );
			$got[] = 'map_ccpa_optout_ex';
		}
		elseif( isset( $sec['E'] ) && count( $fx ) )
		{
			$e = array();
			foreach( $sec['E'] as $t )
			{
				$in = true;
				foreach( $fx as $x ) if( !in_array( $t, explode( '.', $x ), true ) ) $in = false;
				if( $in ) $e[] = $t;
			}
			if( count( $e ) !== count( $sec['E'] ) )
			{
				if( count( $e ) ) $sec['E'] = $e; else { unset( $sec['E'] ); self::pdel( $sec, 'X', 'E' ); }
				$got[] = 'map_ccpa_optout_ex';
			}
		}
		if( !count( $got ) && !$renewed && !$served ) return array( 'c' => $c, 'imported' => array() );
		if( isset( $blk['Y'] ) ) usort( $blk['Y'], array( 'MAP_Consent_Cookie', 'cmp_pair' ) );
		$o['blocks'][ $bi ] = $blk;
		$o['sec'] = $sec;
		self::bump( $o );
		usort( $got, 'strcmp' );
		return array( 'c' => self::norm_c( $o, $now ), 'imported' => $got, 'served' => $served, 'renewed_only' => $ren, 'dated_by' => ( null !== $ld && count( $got ) ) ? ( $ld_own ? 'map_last_c_m_date' . $sfx : $dn ) : null, 'form_mark' => ( null !== $fmark && count( $got ) ) ? $fmark : null );
	}

	public static function adopt_flag( $ad, $k ) { return is_array( $ad ) && isset( $ad[ $k ] ) && true === $ad[ $k ]; }

	public static function prev_date( $cookies, $gsfx )
	{
		$ld = null;
		foreach( array( 'map_last_c_m_date', 'map_last_c_m_date' . $gsfx ) as $n )
		{
			foreach( self::vals( $cookies, $n ) as $v ) { $x = self::parse_iso( $v ); if( null !== $x && ( null === $ld || $x > $ld ) ) $ld = $x; }
		}
		return $ld;
	}

	public static function prev_overrides( $c, $cookies, $psfx )
	{
		$acc = array( 'map_accepted_all_cookie_policy', 'map_accepted_something_cookie_policy' );
		$one = false;
		foreach( $acc as $n ) { $v = self::vals( $cookies, $n . $psfx ); if( count( $v ) && '1' === $v[0] ) $one = true; }
		if( !$one ) return false;
		$wv = self::vals( $cookies, 'map_gpc_consent' . $psfx );
		if( count( $wv ) )
		{
			foreach( array( 'map_last_c_m_date', 'map_last_c_m_date' . $psfx ) as $n ) if( in_array( $wv[0], self::vals( $cookies, $n ), true ) ) return false;
		}
		$sec = ( is_array( $c ) && !isset( $c['fail'] ) && isset( $c['sec'] ) && is_array( $c['sec'] ) ) ? $c['sec'] : array();
		$u   = array();
		foreach( array( array( 'O', 'map_ccpa_optout' ), array( 'P', 'map_ccpa_optout_wd' ), array( 'R', 'map_us_refusal' ) ) as $p )
		{
			$vs = array();
			foreach( self::vals( $cookies, $p[1] ) as $x ) if( preg_match( self::usa_pat( $p[1] ), $x ) ) $vs[] = $x;
			if( self::has( $sec, $p[0] ) ) $vs[] = self::legacy_usa_value( $sec, $p[0] );
			$u[ $p[1] ] = self::usa_pick( $p[1], $vs );
		}
		$r  = $u['map_us_refusal'];
		$wd = $u['map_ccpa_optout_wd'];
		return null !== $r && !( null !== $wd && (int) $wd >= (int) $r ) && !self::optout_holds( $u );
	}

	public static function prev_import( $c, $cookies, $ctx )
	{
		$none = array( 'c' => $c, 'imported' => array(), 'adopted' => null );
		if( !is_array( $ctx ) || !array_key_exists( 'prevGen', $ctx ) || ( is_array( $c ) && isset( $c['fail'] ) ) ) return $none;
		$cookies = is_array( $cookies ) ? $cookies : array();
		$pg  = self::norm_gen( $ctx['prevGen'] );
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$now = $ctx['now'];
		if( $pg === $gen ) return $none;
		$psfx = ( '' !== $pg ) ? '_' . $pg : '';
		$sfx  = ( '' !== $gen ) ? '_' . $gen : '';
		$g36  = self::gen_of( $ctx );
		$o    = $c;
		$got  = array();
		$blk0 = is_array( $c ) ? self::find_block( $c, $g36 ) : null;
		$ld   = self::prev_date( $cookies, $psfx );
		$stale = null !== $ld && self::add_months( $ld, 6 ) <= $now;
		$due   = !( null !== $blk0 && self::has( $blk0, 'v' ) && !( null !== $ld && $ld > $blk0['v'] ) ) && !$stale;
		$later = null !== $blk0 && self::has( $blk0, 'd' ) && !( self::has( $blk0, 'i' ) && $blk0['i'] === $blk0['d'] ) && !self::has( $blk0, 'o' ) && null !== $ld && $ld <= $blk0['d'];
		if( $stale && !( null !== $blk0 && self::has( $blk0, 'v' ) && $blk0['v'] >= self::add_months( $ld, 6 ) ) ) { $due = true; $ld = null; $later = false; }
		$acc  = array( 'map_accepted_all_cookie_policy', 'map_accepted_something_cookie_policy' );
		$pa0      = ( null !== $blk0 && isset( $blk0['a'] ) ) ? $blk0['a'] : '--';
		$only_imp = null !== $blk0 && null !== $ld && false === strpos( $pa0, 'y' );
		foreach( array( 'd', 'c', 'w', 'f' ) as $L ) if( $only_imp && self::has( $blk0, $L ) ) $only_imp = false;
		foreach( array( 'X', 'Y' ) as $F ) if( $only_imp && isset( $blk0[ $F ] ) ) foreach( $blk0[ $F ] as $p ) if( $p[1] > self::add_months( $ld, 6 ) ) $only_imp = false;
		$head_d = !$due && $only_imp && isset( $ctx['gpc'] ) && true === $ctx['gpc'] && self::has( $blk0, 'v' ) && $blk0['v'] === $ld && 'nn' !== $pa0
			&& self::prev_overrides( $c, $cookies, $psfx );
		if( $head_d && isset( $ctx['prevHead'] ) && true === $ctx['prevHead'] ) $due = true;
		$alone = true;
		$own   = array( $psfx, $sfx, ( '' !== $pg ) ? '__' . $pg : $psfx, ( '' !== $gen ) ? '__' . $gen : $sfx );
		foreach( array_keys( $cookies ) as $n ) if( preg_match( '/^map_accepted_(?:all|something)_cookie_policy(.*)$/D', (string) $n, $m ) && !in_array( $m[1], $own, true ) ) $alone = false;
		if( $due )
		{
			$vk = array();
			foreach( $acc as $n ) if( in_array( '-1', self::vals( $cookies, $n . $psfx ), true ) ) $vk[ $n . $sfx ] = '-1';
			$names = array_keys( $cookies );
			foreach( $names as $n )
			{
				$n  = (string) $n;
				$id = self::legacy_id( $n, $pg );
				if( null !== $id && in_array( '-1', self::vals( $cookies, $n ), true ) ) $vk[ 'map_cookie_' . $id . $sfx ] = '-1';
			}
			foreach( array( 'g', 'm', 'l' ) as $L )
			{
				$keys = self::cm_keys( $L );
				$seen = self::cm_parse( self::vals( $cookies, self::cm_name( $L ) . $psfx ), $keys );
				$deny = array();
				for( $i = 0; null !== $seen && $i < strlen( $seen ); $i++ ) if( '0' === $seen[ $i ] ) $deny[] = $keys[ $i ] . ':false';
				if( count( $deny ) ) $vk[ self::cm_name( $L ) . $sfx ] = implode( '|', $deny );
			}
			$neg = 0;
			foreach( $acc as $n ) if( in_array( '-1', self::vals( $cookies, $n . $psfx ), true ) ) $neg++;
			$full = 2 === $neg;
			$conv = isset( $ctx['gpc'] ) && true === $ctx['gpc'] && 1 === $neg && self::prev_overrides( $c, $cookies, $psfx );
			if( $conv )
			{
				foreach( $acc as $n ) $vk[ $n . $sfx ] = '-1';
				foreach( array_keys( $cookies ) as $n )
				{
					$id = self::legacy_id( (string) $n, $pg );
					if( null !== $id ) $vk[ 'map_cookie_' . $id . $sfx ] = '-1';
				}
				$cmode = isset( $ctx['consentMode'] ) && true === $ctx['consentMode'];
				foreach( array( 'g', 'm', 'l' ) as $L )
				{
					$keys = self::cm_keys( $L );
					$seen = self::cm_parse( self::vals( $cookies, self::cm_name( $L ) . $psfx ), $keys );
					$seen = ( null === $seen ) ? '' : $seen;
					$deny = array();
					foreach( $keys as $i => $k ) if( in_array( $k, self::cm_governed(), true ) && ( ( $i < strlen( $seen ) && '-' !== $seen[ $i ] ) || ( 'g' === $L && $cmode ) ) ) $deny[] = $k . ':false';
					if( count( $deny ) ) $vk[ self::cm_name( $L ) . $sfx ] = implode( '|', $deny );
				}
			}
			if( $later )
			{
				$ba = isset( $blk0['a'] ) ? $blk0['a'] : '--';
				foreach( $acc as $i => $n ) if( 'y' === $ba[ $i ] ) unset( $vk[ $n . $sfx ] );
				foreach( array_keys( $vk ) as $n )
				{
					$id = self::legacy_id( (string) $n, $gen );
					if( null === $id ) continue;
					$p = self::id_list( $id, false );
					if( null !== $p && isset( $blk0[ $p['other'] ] ) && in_array( $p['v'], $blk0[ $p['other'] ], true ) ) unset( $vk[ $n ] );
				}
				foreach( array( 'g', 'm', 'l' ) as $L )
				{
					$cn = self::cm_name( $L ) . $sfx;
					if( !isset( $vk[ $cn ] ) ) continue;
					$keys = self::cm_keys( $L );
					$bv   = isset( $blk0[ $L ] ) ? $blk0[ $L ] : '';
					$keep = array();
					foreach( explode( '|', $vk[ $cn ] ) as $p ) { $q = explode( ':', $p ); $i = array_search( $q[0], $keys, true ); if( !( false !== $i && $i < strlen( $bv ) && '1' === $bv[ $i ] ) ) $keep[] = $p; }
					if( count( $keep ) ) $vk[ $cn ] = implode( '|', $keep ); else unset( $vk[ $cn ] );
				}
			}
			if( count( $vk ) )
			{
				if( null !== $ld ) $vk[ ( ( isset( $ctx['shield'] ) && $ctx['shield'] ) || '' === $gen ) ? 'map_last_c_m_date' : 'map_last_c_m_date' . $sfx ] = self::iso( $ld );
				$ix = $ctx;
				$ix['prevImport'] = true;
				$ix['prevFull'] = $full || $conv;
				$ix['prevConv'] = $conv;
				$ix['prevAlone'] = $alone;
				$r = ( null !== $blk0 ) ? self::import_foreign( array( 'c' => $c, 't' => null ), $vk, $ix, $c ) : self::import_bare( $c, $vk, $ix, false, null );
				$o1 = ( is_array( $r['c'] ) && !isset( $r['c']['fail'] ) ) ? $r['c'] : null;
				$bi = null;
				if( null !== $o1 ) foreach( $o1['blocks'] as $i => $b ) if( $b['gen'] === $g36 ) $bi = $i;
				$ch = count( $r['imported'] ) > 0 || $r['c'] !== $c;
				$hp = ( !$conv && null !== $ld && $ld <= $now && self::add_months( $ld, 6 ) > $now && self::add_months( $ld, 6 ) < self::add_months( $now, 6 ) ) ? self::add_months( $ld, 6 ) : self::add_months( $now, 6 );
				if( $alone && null !== $bi && isset( $o1['blocks'][ $bi ]['a'] ) && 'y' !== $o1['blocks'][ $bi ]['a'][0] )
				{
					$ba  = $o1['blocks'][ $bi ]['a'];
					$hit = false;
					foreach( $acc as $i => $n ) if( isset( $vk[ $n . $sfx ] ) && '-1' === $vk[ $n . $sfx ] && 'n' === $ba[ $i ] ) $hit = true;
					if( $hit )
					{
						$xa = self::pget( $o1['blocks'][ $bi ], 'X', 'a' );
						if( null === $xa && isset( $o1['blocks'][ $bi ]['h'] ) ) $xa = $o1['blocks'][ $bi ]['h'];
						if( null === $xa || $xa < $hp ) { self::pset( $o1['blocks'][ $bi ], 'X', 'a', $hp ); if( !$ch ) self::bump( $o1 ); $ch = true; }
					}
				}
				if( $ch && null !== $bi )
				{
					$o = $o1;
					$o['blocks'][ $bi ]['v'] = ( null !== $ld ) ? $ld : $now;
					if( $conv && !self::has( $o['blocks'][ $bi ], 'd' ) ) { $o['blocks'][ $bi ]['d'] = $now; if( !self::has( $o['blocks'][ $bi ], 'h' ) ) $o['blocks'][ $bi ]['h'] = self::add_months( $now, 6 ); }
					foreach( $r['imported'] as $n ) if( 0 !== strpos( $n, 'map_last_c_m_date' ) ) $got[] = $n;
				}
			}
		}
		$adopted = null;
		$ad = isset( $ctx['adopt'] ) ? $ctx['adopt'] : null;
		$law = self::adopt_flag( $ad, 'law' );
		$nob = self::adopt_flag( $ad, 'usNoblock' );
		$out = self::adopt_flag( $ad, 'geoOut' );
		$dec = ( is_array( $ad ) && isset( $ad['decided'] ) && is_string( $ad['decided'] ) && in_array( $ad['decided'], array( 'law', 'reapply', 'none' ), true ) ) ? $ad['decided'] : null;
		if( is_array( $ad ) && !self::adopt_flag( $ad, 'done' ) && null !== $dec )
		{
			$adopted = $dec;
			if( 'none' !== $dec )
			{
				if( !is_array( $o ) || isset( $o['fail'] ) ) $o = array( 'v' => 1, 'sec' => array(), 'blocks' => array() );
				self::usa_to_field( $o['sec'], 'law' === $dec ? 'R' : 'A', (string) self::floor_s( $now ), $now );
				self::bump( $o );
				$got[] = 'law' === $dec ? 'map_us_refusal' : 'map_us_reapply';
			}
		}
		elseif( is_array( $ad ) && !self::adopt_flag( $ad, 'done' ) && isset( $ad['before'] ) && is_int( $ad['before'] ) && $ad['before'] > 0 && ( $law || self::adopt_flag( $ad, 'reapplyOn' ) ) && ( $law || $nob || $out ) )
		{
			$sec = ( is_array( $o ) && !isset( $o['fail'] ) ) ? $o['sec'] : array();
			$usa = false;
			foreach( self::usa() as $p ) if( self::has( $sec, $p[0] ) || count( self::vals( $cookies, $p[1] ) ) ) $usa = true;
			$dt   = self::prev_date( $cookies, $psfx );
			$full = true;
			foreach( $acc as $n ) { $v = self::vals( $cookies, $n . $psfx ); if( !count( $v ) || '-1' !== $v[0] ) $full = false; }
			if( $full && null !== $dt && $dt < $ad['before'] * 1000 && !$usa && !( isset( $ctx['gpc'] ) && true === $ctx['gpc'] ) && !$out )
			{
				if( $law || $nob )
				{
					if( !is_array( $o ) || isset( $o['fail'] ) ) $o = array( 'v' => 1, 'sec' => array(), 'blocks' => array() );
					$adopted = $law ? 'law' : 'reapply';
					self::usa_to_field( $o['sec'], 'law' === $adopted ? 'R' : 'A', (string) self::floor_s( $now ), $now );
					self::bump( $o );
					$got[] = 'law' === $adopted ? 'map_us_refusal' : 'map_us_reapply';
				}
			}
			else $adopted = 'none';
		}
		if( $o !== $c ) $o = self::norm_c( $o, $now );
		sort( $got, SORT_STRING );
		return array( 'c' => $o, 'imported' => $got, 'adopted' => $adopted, 'headD' => $head_d );
	}

	public static function cached_view( $cfg, $obj, $cookies, $ctx )
	{
		$out = is_array( $cookies ) ? $cookies : array();
		if( !is_array( $ctx ) || !array_key_exists( 'fixedGen', $ctx ) ) return $out;
		$fg  = self::norm_gen( $ctx['fixedGen'] );
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$c   = ( is_array( $obj ) && isset( $obj['c'] ) ) ? $obj['c'] : null;
		if( $fg === $gen || '' === $fg || self::page_mode( $cfg, $obj, $ctx ) ) return $out;
		$fx = $ctx;
		$fx['gen'] = $fg;
		$cc   = ( is_array( $c ) && !isset( $c['fail'] ) ) ? $c : null;
		$t0   = ( is_array( $obj ) && isset( $obj['t'] ) ) ? $obj['t'] : null;
		$pend = !( is_array( $c ) && isset( $c['fail'] ) ) && self::trace_open( $cc, $t0, $fx );
		$fsfx = '_' . $fg;
		$psfx = ( '' !== $gen ) ? '_' . $gen : '';
		$acc  = array( 'map_accepted_all_cookie_policy', 'map_accepted_something_cookie_policy' );
		$mir = array();
		foreach( $acc as $n ) if( in_array( '-1', self::vals( is_array( $cookies ) ? $cookies : array(), $n . $fsfx ), true ) ) $mir[] = $n;
		$own = ( null !== $cc ) ? self::find_block( $cc, self::gen_of( $fx ) ) : null;
		if( !$pend && !count( $mir ) && null === $own ) return $out;
		$nm = ( null !== $own ) ? self::today_names( array( 'c' => $cc, 't' => $t0 ), $fx ) : array();
		$ref = array();
		foreach( $acc as $n ) $ref[ $n ] = $pend || in_array( $n, $mir, true ) || ( isset( $nm[ $n . $fsfx ] ) && '-1' === $nm[ $n . $fsfx ]['v'] );
		foreach( $acc as $n ) if( $ref[ $n ] ) $out[ $n . $psfx ] = '-1';
		if( $ref['map_accepted_something_cookie_policy'] )
		{
			foreach( array_keys( $out ) as $n )
			{
				$n = (string) $n;
				if( null !== self::legacy_id( $n, $gen ) && in_array( '1', self::vals( $out, $n ), true ) ) $out[ $n ] = '-1';
			}
		}
		foreach( $nm as $n => $e )
		{
			$id = self::legacy_id( (string) $n, $fg );
			if( null !== $id && '-1' === $e['v'] ) $out[ 'map_cookie_' . $id . $psfx ] = '-1';
		}
		foreach( array( 'g', 'm', 'l' ) as $L )
		{
			$keys = self::cm_keys( $L );
			$deny = array();
			if( $pend && 'g' === $L && isset( $ctx['consentMode'] ) && true === $ctx['consentMode'] ) $deny = array_slice( $keys, 0, 4 );
			if( !isset( $nm[ self::cm_name( $L ) . $fsfx ] ) && !count( $deny ) ) continue;
			if( isset( $nm[ self::cm_name( $L ) . $fsfx ] ) ) foreach( explode( '|', $nm[ self::cm_name( $L ) . $fsfx ]['v'] ) as $p ) { $q = explode( ':', $p ); if( in_array( $q[0], $keys, true ) && isset( $q[1] ) && 'false' === $q[1] && !in_array( $q[0], $deny, true ) ) $deny[] = $q[0]; }
			if( !count( $deny ) ) continue;
			$cv    = self::vals( $out, self::cm_name( $L ) . $psfx );
			$pairs = ( count( $cv ) && '' !== $cv[0] ) ? explode( '|', $cv[0] ) : array();
			foreach( $deny as $k )
			{
				$i = -1;
				foreach( $pairs as $j => $p ) { $q = explode( ':', $p ); if( $q[0] === $k ) $i = $j; }
				if( -1 === $i ) $pairs[] = $k . ':false'; else $pairs[ $i ] = $k . ':false';
			}
			$out[ self::cm_name( $L ) . $psfx ] = implode( '|', $pairs );
		}
		$ov = array( 'map_ccpa_optout' => isset( $nm['map_ccpa_optout'] ) ? $nm['map_ccpa_optout']['v'] : null, 'map_ccpa_optout_wd' => isset( $nm['map_ccpa_optout_wd'] ) ? $nm['map_ccpa_optout_wd']['v'] : null );
		if( null !== $ov['map_ccpa_optout'] && self::optout_holds( $ov ) && !count( self::vals( $out, 'map_ccpa_optout' ) ) ) $out['map_ccpa_optout'] = $ov['map_ccpa_optout'];
		foreach( array( 'map_us_refusal', 'map_us_reapply' ) as $n ) if( isset( $nm[ $n ] ) && !count( self::vals( $out, $n ) ) ) $out[ $n ] = $nm[ $n ]['v'];
		return $out;
	}

	public static function fixed_gen_of( $c, $cookies, $page_gen, $t = null )
	{
		$pg    = self::norm_gen( $page_gen );
		$floor = ( '' === $pg ) ? 0 : (int) $pg;
		$gs    = array();
		if( is_array( $c ) && !isset( $c['fail'] ) && isset( $c['blocks'] ) && is_array( $c['blocks'] ) )
		{
			foreach( $c['blocks'] as $b )
			{
				if( !isset( $b['gen'] ) || !is_string( $b['gen'] ) || '' === $b['gen'] ) continue;
				$s = self::norm_gen( base_convert( $b['gen'], 36, 10 ) );
				if( '' !== $s && (int) $s > $floor ) $gs[] = (int) $s;
			}
		}
		if( !count( $gs ) && is_array( $cookies ) )
		{
			foreach( array_keys( $cookies ) as $n )
			{
				if( !is_string( $n ) || !preg_match( '/^map_accepted_(?:all|something)_cookie_policy_([1-9][0-9]{0,11})$/D', $n, $m ) || !count( self::vals( $cookies, $n ) ) ) continue;
				if( (int) $m[1] > $floor ) $gs[] = (int) $m[1];
			}
		}
		if( !count( $gs ) && is_array( $t ) && !isset( $t['fail'] ) && isset( $t['p'] ) && is_array( $t['p'] ) )
		{
			foreach( $t['p'] as $tr )
			{
				if( !isset( $tr['gen'] ) || !is_string( $tr['gen'] ) || '' === $tr['gen'] ) continue;
				$g = self::norm_gen( base_convert( $tr['gen'], 36, 10 ) );
				if( '' !== $g && $floor < (int) $g ) $gs[] = (int) $g;
			}
		}
		return count( $gs ) ? (string) min( $gs ) : null;
	}

	public static function is_list( $x )
	{
		return is_array( $x ) && ( 0 === count( $x ) || array_keys( $x ) === range( 0, count( $x ) - 1 ) );
	}

	public static function ctx_from_config( $cfg, $env )
	{
		$c   = ( is_array( $cfg ) && !( count( $cfg ) && self::is_list( $cfg ) ) ) ? $cfg : array();
		$e   = ( is_array( $env ) && !( count( $env ) && self::is_list( $env ) ) ) ? $env : array();
		$now = ( isset( $e['now'] ) && ( is_int( $e['now'] ) || ( is_float( $e['now'] ) && is_finite( $e['now'] ) ) ) ) ? (int) floor( $e['now'] ) : 0;
		$out = array( 'gen' => self::norm_gen( isset( $c['cookie_reset_timestamp'] ) ? $c['cookie_reset_timestamp'] : null ), 'now' => $now );
		if( array_key_exists( 'consent_prev_gen', $c ) ) $out['prevGen'] = self::norm_gen( $c['consent_prev_gen'] );
		if( array_key_exists( 'fixedGen', $e ) && '' !== self::norm_gen( $e['fixedGen'] ) ) $out['fixedGen'] = self::norm_gen( $e['fixedGen'] );
		$out['consentMode'] = isset( $c['enable_cmode_v2'] ) && true === $c['enable_cmode_v2'];
		$out['ccpaTab']     = isset( $c['ccpa_tab'] ) && true === $c['ccpa_tab'];
		$d    = ( isset( $c['cookie_domain'] ) && is_string( $c['cookie_domain'] ) ) ? strtolower( $c['cookie_domain'] ) : '';
		$host = ( isset( $e['host'] ) && is_string( $e['host'] ) ) ? strtolower( $e['host'] ) : '';
		if( '.' === substr( $d, 0, 1 ) ) $d = (string) substr( $d, 1 );
		$applies = '' !== $d && '' !== $host && ( $host === $d || ( strlen( $host ) > strlen( $d ) && substr( $host, -( strlen( $d ) + 1 ) ) === '.' . $d ) );
		$out['cookieDomain']        = $applies;
		$out['cookieDomainOffHost'] = '' !== $d && !$applies;
		$out['shield'] = isset( $e['shield'] ) && true === $e['shield'];
		$out['gpc']    = isset( $e['gpc'] ) && true === $e['gpc'];
		$out['services'] = array();
		if( isset( $e['services'] ) && self::is_list( $e['services'] ) )
		{
			foreach( $e['services'] as $id ) if( is_string( $id ) && preg_match( '/^(?:[0-9]{1,9}|_c[0-9]{1,9})$/D', $id ) ) $out['services'][] = $id;
		}
		foreach( array( 'cmNoSwitches', 'adopt' ) as $k ) if( isset( $e[ $k ] ) && is_array( $e[ $k ] ) && count( $e[ $k ] ) && !self::is_list( $e[ $k ] ) ) $out[ $k ] = $e[ $k ];
		if( isset( $e['prevHead'] ) && true === $e['prevHead'] ) $out['prevHead'] = true;
		return $out;
	}

	public static function mirror( $obj, $ctx, $cookies = null, $prev = false )
	{
		$r = self::mirror_all( $obj, $ctx );
		if( !is_array( $cookies ) ) return $r;
		$set    = array();
		$gen    = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx    = ( '' !== $gen ) ? '_' . $gen : '';
		$acc    = array( 'map_accepted_all_cookie_policy' . $sfx, 'map_accepted_something_cookie_policy' . $sfx );
		$before = null;
		if( false !== $prev ) { $before = self::mirror_all( array( 'c' => $prev, 't' => null ), $ctx ); $before = $before['set']; }
		foreach( $r['set'] as $n => $e )
		{
			$n    = (string) $n;
			$v    = self::vals( $cookies, $n );
			$same = in_array( $e['v'], $v, true );
			if( $same && in_array( $n, $acc, true ) ) $same = is_array( $before ) && isset( $before[ $n ] ) && $before[ $n ]['exp'] === $e['exp'];
			if( !$same ) $set[ $n ] = $e;
		}
		$del = array();
		foreach( $r['del'] as $n ) if( count( self::vals( $cookies, $n ) ) ) $del[] = $n;
		return array( 'set' => $set, 'del' => $del );
	}

	public static function mirror_all( $obj, $ctx )
	{
		$set = array();
		$del = array();
		$now = $ctx['now'];
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$c   = isset( $obj['c'] ) ? $obj['c'] : null;
		if( is_array( $c ) && isset( $c['fail'] ) )
		{
			self::fail_refusal( $set, $sfx, $now );
			return array( 'set' => $set, 'del' => $del );
		}
		$blk  = self::find_block( $c, self::gen_of( $ctx ) );
		$sec  = ( is_array( $c ) && isset( $c['sec'] ) ) ? $c['sec'] : array();
		$acc  = self::accepted_of( $blk );
		foreach( array( 'map_accepted_all_cookie_policy' . $sfx, 'map_accepted_something_cookie_policy' . $sfx ) as $i => $n )
		{
			if( null !== $acc[ $i ] && '-1' === $acc[ $i ]['v'] ) $set[ $n ] = array( 'v' => $acc[ $i ]['v'], 'exp' => $acc[ $i ]['exp'] ); else $del[] = $n;
		}
		foreach( self::usa() as $p )
		{
			if( self::has( $sec, $p[0] ) ) $set[ $p[1] ] = array( 'v' => self::legacy_usa_value( $sec, $p[0] ), 'exp' => self::pget( $sec, 'X', $p[0] ) );
			else $del[] = $p[1];
		}
		usort( $del, 'strcmp' );
		return array( 'set' => $set, 'del' => $del );
	}

	public static function one( $cookies, $n )
	{
		$v = self::vals( is_array( $cookies ) ? $cookies : array(), $n );
		return count( $v ) ? $v[0] : null;
	}

	public static function export_save( $cookies, $ctx )
	{
		$gen  = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx  = ( '' !== $gen ) ? '_' . $gen : '';
		$all  = self::one( $cookies, 'map_accepted_all_cookie_policy' . $sfx );
		$some = self::one( $cookies, 'map_accepted_something_cookie_policy' . $sfx );
		$cm   = self::one( $cookies, self::cm_name( 'g' ) . $sfx );
		$ov   = array( 'map_ccpa_optout' => self::one( $cookies, 'map_ccpa_optout' ), 'map_ccpa_optout_wd' => self::one( $cookies, 'map_ccpa_optout_wd' ), 'map_ccpa_optout_ex' => self::one( $cookies, 'map_ccpa_optout_ex' ) );
		if( !self::optout_holds( $ov ) || ( ( null !== $all || null !== $some ) && null !== $cm ) || self::google_tokened( $ov, $ctx, $cookies ) ) return null;
		$list = array();
		foreach( array_slice( self::cm_keys( 'g' ), 0, 4 ) as $k ) $list[] = $k . ':false';
		return array( 'kind' => 'plain', 'sets' => array( array( self::cm_name( 'g' ) . $sfx, implode( '|', $list ), 180 ) ) );
	}

	public static function google_tokened( $ov, $ctx = null, $src = null )
	{
		$kept = self::optout_kept( $ov, $ctx, $src );
		foreach( array_slice( self::cm_keys( 'g' ), 0, 4 ) as $k ) if( isset( $kept[ $k ] ) ) return true;
		return false;
	}

	public static function prune_exceptions_save( $view, $cookies, $ctx, $pending = false )
	{
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$cookies = is_array( $cookies ) ? $cookies : array();
		$ov  = array( 'map_ccpa_optout' => self::one( $view, 'map_ccpa_optout' ), 'map_ccpa_optout_wd' => self::one( $view, 'map_ccpa_optout_wd' ) );
		if( !self::optout_holds( $ov ) ) return null;
		$mine = self::ex_tokens( self::one( $view, 'map_ccpa_optout_ex' ) );
		$phys = self::ex_tokens( self::one( $cookies, 'map_ccpa_optout_ex' ) );
		$any  = false;
		foreach( array_merge( $mine, $phys ) as $tk ) if( self::ex_gone( $tk, $view, $sfx, true === $pending ) ) $any = true;
		if( !$any ) return null;
		$kept = array();
		foreach( $mine as $tk ) if( !self::ex_gone( $tk, $view, $sfx, true === $pending ) ) $kept[] = $tk;
		return array( 'kind' => 'plain', 'sets' => array( array( 'map_ccpa_optout_ex', implode( '.', $kept ), count( $kept ) ? 400 : 0 ) ) );
	}

	public static function optout_foreign_grant( $view, $cookies, $ctx )
	{
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$cookies = is_array( $cookies ) ? $cookies : array();
		$ov  = array( 'map_ccpa_optout' => self::one( $view, 'map_ccpa_optout' ), 'map_ccpa_optout_wd' => self::one( $view, 'map_ccpa_optout_wd' ) );
		if( !self::optout_holds( $ov ) ) return false;
		$toks = self::ex_tokens( self::one( $view, 'map_ccpa_optout_ex' ) );
		foreach( array( 'map_accepted_all_cookie_policy', 'map_accepted_something_cookie_policy' ) as $n ) if( in_array( '1', self::vals( $cookies, $n . $sfx ), true ) ) return true;
		$sv = ( isset( $ctx['services'] ) && is_array( $ctx['services'] ) ) ? $ctx['services'] : array();
		foreach( $sv as $id )
		{
			if( !is_int( $id ) && !is_string( $id ) ) continue;
			if( !in_array( 'c' . $id, $toks, true ) && in_array( '1', self::vals( $cookies, 'map_cookie_' . $id . $sfx ), true ) ) return true;
		}
		return false;
	}

	public static function refusal_renew_due( $names, $ctx )
	{
		if( !is_array( $names ) ) return false;
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$v   = array();
		foreach( $names as $n => $x ) if( is_array( $x ) && isset( $x['v'] ) && is_string( $x['v'] ) ) $v[ (string) $n ] = $x['v'];
		$ov  = array( 'map_ccpa_optout' => isset( $v['map_ccpa_optout'] ) ? $v['map_ccpa_optout'] : null, 'map_ccpa_optout_wd' => isset( $v['map_ccpa_optout_wd'] ) ? $v['map_ccpa_optout_wd'] : null );
		if( !self::optout_holds( $ov ) ) return false;
		$toks = self::ex_tokens( isset( $v['map_ccpa_optout_ex'] ) ? $v['map_ccpa_optout_ex'] : null );
		$list = array( 'map_accepted_all_cookie_policy' . $sfx, 'map_accepted_something_cookie_policy' . $sfx );
		if( isset( $ctx['services'] ) && is_array( $ctx['services'] ) ) foreach( $ctx['services'] as $id )
		{
			if( !is_int( $id ) && !is_string( $id ) ) continue;
			$n = 'map_cookie_' . $id . $sfx;
			if( !( in_array( 'c' . $id, $toks, true ) && isset( $v[ $n ] ) && '1' === $v[ $n ] ) ) $list[] = $n;
		}
		$lim = $ctx['now'] + 180 * self::MAP_DAY;
		foreach( $list as $n ) if( isset( $v[ $n ] ) && '-1' === $v[ $n ] && isset( $names[ $n ]['exp'] ) && is_int( $names[ $n ]['exp'] ) && $names[ $n ]['exp'] < $lim ) return true;
		$cn = self::cm_name( 'g' ) . $sfx;
		if( !isset( $v[ $cn ] ) ) return false;
		$st = array();
		foreach( explode( '|', $v[ $cn ] ) as $pair ) { $q = explode( ':', $pair ); if( 2 === count( $q ) ) $st[ $q[0] ] = $q[1]; }
		$den = false;
		$gr  = false;
		foreach( array_slice( self::cm_keys( 'g' ), 0, 4 ) as $k ) { if( isset( $st[ $k ] ) && 'false' === $st[ $k ] ) $den = true; if( isset( $st[ $k ] ) && 'true' === $st[ $k ] ) $gr = true; }
		return $den && !$gr && isset( $names[ $cn ]['exp'] ) && is_int( $names[ $cn ]['exp'] ) && $names[ $cn ]['exp'] < $lim;
	}

	public static function reconcile_save( $view, $cookies, $ctx, $names = null )
	{
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$ov  = array( 'map_ccpa_optout' => self::one( $view, 'map_ccpa_optout' ), 'map_ccpa_optout_wd' => self::one( $view, 'map_ccpa_optout_wd' ) );
		if( !self::optout_holds( $ov ) ) return null;
		$toks = self::ex_tokens( self::one( $view, 'map_ccpa_optout_ex' ) );
		$sv   = array();
		if( isset( $ctx['services'] ) && is_array( $ctx['services'] ) ) foreach( $ctx['services'] as $id ) if( is_int( $id ) || is_string( $id ) ) $sv[] = $id;
		$ex   = array();
		foreach( $sv as $id ) $ex[ (string) $id ] = in_array( 'c' . $id, $toks, true ) && '1' === self::one( $view, 'map_cookie_' . $id . $sfx );
		$need = '-1' !== self::one( $view, 'map_accepted_all_cookie_policy' . $sfx ) || '-1' !== self::one( $view, 'map_accepted_something_cookie_policy' . $sfx );
		foreach( $sv as $id ) if( '1' === self::one( $view, 'map_cookie_' . $id . $sfx ) && !$ex[ (string) $id ] ) $need = true;
		if( !$need && self::optout_foreign_grant( $view, $cookies, $ctx ) ) $need = true;
		$renew = !$need && self::refusal_renew_due( $names, $ctx );
		if( !$need && !$renew ) return null;
		$sets = array( array( 'map_accepted_all_cookie_policy' . $sfx, '-1', 180 ), array( 'map_accepted_something_cookie_policy' . $sfx, '-1', 180 ) );
		foreach( $sv as $id ) if( !$ex[ (string) $id ] ) $sets[] = array( 'map_cookie_' . $id . $sfx, '-1', 180 );
		$mk = self::one( $view, 'map_refusal_mark' . $sfx );
		$rm = 'r' . ( ( is_string( $mk ) && preg_match( '/^(rp|r|p)$/D', $mk ) && false !== strpos( $mk, 'p' ) ) ? 'p' : '' );
		$mn = 'map_refusal_mark' . $sfx;
		$ms = is_array( $names ) && isset( $names[ $mn ]['exp'] ) && is_int( $names[ $mn ]['exp'] ) && $names[ $mn ]['exp'] < $ctx['now'] + 180 * self::MAP_DAY;
		if( $mk !== $rm || $ms ) $sets[] = array( $mn, $rm, 180 );
		return $renew ? array( 'kind' => 'whole', 'sets' => $sets, 'unlisted' => false, 'renew' => true ) : array( 'kind' => 'whole', 'sets' => $sets, 'unlisted' => false );
	}

	public static function ex_tokens( $e )
	{
		return ( is_string( $e ) && preg_match( self::usa_pat( 'map_ccpa_optout_ex' ), $e ) ) ? explode( '.', $e ) : array();
	}

	public static function ex_gone( $tk, $view, $sfx, $pending = false )
	{
		if( 'c' === substr( $tk, 0, 1 ) ) return !$pending && '1' !== self::one( $view, 'map_cookie_' . substr( $tk, 1 ) . $sfx );
		return !self::optout_key_granted( $view, substr( $tk, 1 ), $sfx );
	}

	public static function optout_key_granted( $view, $key, $sfx )
	{
		$L   = ( 0 === strpos( $key, 'clarity_' ) ) ? 'l' : ( ( 0 === strpos( $key, 'microsoft_' ) ) ? 'm' : 'g' );
		$raw = self::one( $view, self::cm_name( $L ) . $sfx );
		return is_string( $raw ) && false !== strpos( '|' . $raw . '|', '|' . $key . ':true|' );
	}

	public static function refusal_signals_save( $cookies, $ctx )
	{
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$cm  = self::one( $cookies, self::cm_name( 'g' ) . $sfx );
		$ov  = array( 'map_ccpa_optout' => self::one( $cookies, 'map_ccpa_optout' ), 'map_ccpa_optout_wd' => self::one( $cookies, 'map_ccpa_optout_wd' ), 'map_ccpa_optout_ex' => self::one( $cookies, 'map_ccpa_optout_ex' ) );
		if( !self::optout_holds( $ov ) ) return null;
		$st = array();
		if( is_string( $cm ) ) foreach( explode( '|', $cm ) as $pair ) { $q = explode( ':', $pair ); $st[ $q[0] ] = ( isset( $q[1] ) && 'true' === $q[1] ); }
		$kept = self::optout_kept( $ov, $ctx, $cookies );
		$list = array();
		foreach( array_slice( self::cm_keys( 'g' ), 0, 4 ) as $k ) if( !( array_key_exists( $k, $st ) && false === $st[ $k ] ) && !( isset( $kept[ $k ] ) && 'c' === $kept[ $k ] ) && !( isset( $kept[ $k ] ) && array_key_exists( $k, $st ) && true === $st[ $k ] ) ) $list[] = $k . ':false';
		return count( $list ) ? array( 'kind' => 'plain', 'sets' => array( array( self::cm_name( 'g' ) . $sfx, implode( '|', $list ), 180 ) ) ) : null;
	}

	public static function optout_kept( $v, $ctx = null, $src = null )
	{
		$out  = array();
		$e    = ( is_array( $v ) && isset( $v['map_ccpa_optout_ex'] ) ) ? $v['map_ccpa_optout_ex'] : null;
		$toks = ( is_string( $e ) && preg_match( self::usa_pat( 'map_ccpa_optout_ex' ), $e ) ) ? explode( '.', $e ) : array();
		foreach( $toks as $t ) if( 'g' === substr( $t, 0, 1 ) ) $out[ substr( $t, 1 ) ] = 'g';
		$ns = ( is_array( $ctx ) && isset( $ctx['cmNoSwitches'] ) && is_array( $ctx['cmNoSwitches'] ) ) ? $ctx['cmNoSwitches'] : null;
		if( null === $ns || ( count( $ns ) && array_keys( $ns ) === range( 0, count( $ns ) - 1 ) ) ) return $out;
		$gen   = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx   = ( '' !== $gen ) ? '_' . $gen : '';
		$known = array_merge( self::cm_keys( 'g' ), self::cm_keys( 'm' ), self::cm_keys( 'l' ) );
		foreach( $ns as $m )
		{
			if( !is_array( $m ) || ( count( $m ) && array_keys( $m ) === range( 0, count( $m ) - 1 ) && !isset( $m['0'] ) ) ) continue;
			foreach( $m as $id => $keys )
			{
				if( !in_array( 'c' . $id, $toks, true ) || '1' !== self::one( is_array( $src ) ? $src : array(), 'map_cookie_' . $id . $sfx ) || !is_array( $keys ) || ( count( $keys ) && array_keys( $keys ) !== range( 0, count( $keys ) - 1 ) ) ) continue;
				foreach( $keys as $k ) if( is_string( $k ) && in_array( $k, $known, true ) ) $out[ $k ] = 'c';
			}
		}
		return $out;
	}

	public static function optout_holds( $v )
	{
		$o = ( is_array( $v ) && isset( $v['map_ccpa_optout'] ) ) ? $v['map_ccpa_optout'] : null;
		$w = ( is_array( $v ) && isset( $v['map_ccpa_optout_wd'] ) ) ? $v['map_ccpa_optout_wd'] : null;
		if( !is_string( $o ) || !preg_match( '/^(\d{9,11})\.(\d{9,11})$/D', $o, $m ) ) return false;
		return !( is_string( $w ) && preg_match( '/^\d{9,11}$/D', $w ) && (int) $w > (int) $m[1] );
	}

	public static function view_values( $names )
	{
		$o = array();
		foreach( $names as $n => $x ) $o[ $n ] = $x['v'];
		return $o;
	}

	public static function facade_state( $obj, $cookies, $ctx )
	{
		$c = isset( $obj['c'] ) ? $obj['c'] : null;
		$t = isset( $obj['t'] ) ? $obj['t'] : null;
		$raw     = is_array( $cookies ) ? $cookies : array();
		$cookies = self::mirror_only( $c, $raw, $ctx );
		$pv = self::prev_import( $c, $raw, $ctx );
		$c1 = $pv['c'];
		if( !( is_array( $c1 ) && isset( $c1['fail'] ) ) && null === self::find_block( $c1, self::gen_of( $ctx ) ) ) $r = self::import_bare( $c1, $cookies, $ctx, false, $t );
		else $r = self::import_foreign( array( 'c' => $c1, 't' => $t ), $cookies, $ctx );
		return array( 'c' => $r['c'], 't' => $t, 'pending' => self::trace_open( $c, $t, $ctx ), 'mirror' => self::mirror_kept( $c, $raw, $ctx ), 'phys' => self::phys_names( $raw ) );
	}

	public static function phys_names( $cookies )
	{
		$out = array();
		foreach( array( 'map_banner_variant', 'map_ccpa_renew' ) as $n )
		{
			$v = self::vals( $cookies, $n );
			if( count( $v ) ) $out[ $n ] = $v[0];
		}
		return $out;
	}

	public static function facade_pending( $obj, $cookies, $ctx )
	{
		$s = self::facade_state( $obj, $cookies, $ctx );
		return $s['pending'];
	}

	public static function trace_open( $c, $t, $ctx )
	{
		$tr = self::own_trace( $t, self::gen_of( $ctx ) );
		if( null === $tr ) return false;
		if( isset( $tr['t'] ) ) return !self::stamped( $c, $tr['t'], $ctx ) && !self::server_choice( $c, $tr['t'], $ctx );
		if( !is_array( $c ) || isset( $c['fail'] ) || null === self::find_block( $c, self::gen_of( $ctx ) ) ) return false;
		return $tr['q'] > ( self::has( $c['sec'], 'q' ) ? $c['sec']['q'] : 0 );
	}

	public static function own_trace( $t, $g36 )
	{
		if( !is_array( $t ) || isset( $t['fail'] ) || !isset( $t['p'] ) ) return null;
		foreach( $t['p'] as $tr ) if( $tr['gen'] === $g36 ) return $tr;
		return null;
	}

	public static function server_choice( $c, $t, $ctx )
	{
		$blk = ( is_array( $c ) && !isset( $c['fail'] ) ) ? self::find_block( $c, self::gen_of( $ctx ) ) : null;
		return null !== $blk && self::has( $blk, 'd' ) && self::has( $c['sec'], 'y' ) && $c['sec']['y'] === $blk['d'] && $blk['d'] > $t;
	}

	public static function stamped( $c, $t, $ctx )
	{
		$blk = ( is_array( $c ) && !isset( $c['fail'] ) ) ? self::find_block( $c, self::gen_of( $ctx ) ) : null;
		if( null === $blk ) return false;
		$want = array( $t, self::add_months( $t, 6 ), $t + 400 * self::MAP_DAY );
		$seen = array();
		foreach( array( 'd', 'h' ) as $L ) if( self::has( $blk, $L ) ) $seen[] = $blk[ $L ];
		foreach( array( isset( $blk['X'] ) ? $blk['X'] : array(), isset( $blk['Y'] ) ? $blk['Y'] : array(), isset( $c['sec']['X'] ) ? $c['sec']['X'] : array() ) as $list ) foreach( $list as $p ) $seen[] = $p[1];
		if( self::has( $blk, 'f' ) ) $seen[] = $blk['f'];
		foreach( $seen as $x ) if( in_array( $x, $want, true ) ) return true;
		return false;
	}

	public static function pending_block( $blk, $ctx )
	{
		$o = self::denials_only( $blk );
		foreach( array( 'g', 'm', 'l' ) as $L )
		{
			$v = str_replace( '1', '0', isset( $blk[ $L ] ) ? $blk[ $L ] : '' );
			if( 'g' === $L && isset( $ctx['consentMode'] ) && true === $ctx['consentMode'] ) { $v = str_pad( $v, 4, '-' ); $v = str_replace( '-', '0', substr( $v, 0, 4 ) ) . substr( $v, 4 ); }
			$v = rtrim( $v, '-' );
			if( '' === $v ) continue;
			$o[ $L ] = $v;
			$x = self::pget( $blk, 'X', $L );
			if( null !== $x ) self::pset( $o, 'X', $L, $x );
		}
		$e = array();
		if( isset( $blk['e'] ) ) foreach( $blk['e'] as $p ) $e[] = array( $p[0], '0' );
		if( count( $e ) && self::has( $o, 'g' ) ) $o['e'] = $e;
		return $o;
	}

	public static function pending_c( $c, $ctx, $now )
	{
		if( !is_array( $c ) || isset( $c['fail'] ) ) return $c;
		$g36 = self::gen_of( $ctx );
		foreach( $c['blocks'] as $i => $b ) if( $b['gen'] === $g36 ) $c['blocks'][ $i ] = self::pending_block( $b, $ctx );
		return self::norm_c( $c, $now );
	}

	public static function facade_names( $s, $ctx )
	{
		$c   = $s['pending'] ? self::pending_c( $s['c'], $ctx, $ctx['now'] ) : $s['c'];
		$out = self::today_names( array( 'c' => $c, 't' => $s['t'] ), $ctx, $s['pending'] );
		if( is_array( $c ) && !isset( $c['fail'] ) ) { foreach( self::usa() as $p ) if( self::has( $c['sec'], $p[0] ) ) $out[ $p[1] ] = array( 'v' => self::legacy_usa_value( $c['sec'], $p[0] ), 'exp' => self::pget( $c['sec'], 'X', $p[0] ) ); if( self::has( $c['sec'], 'u' ) && !isset( $out['map_user_uuid'] ) ) $out['map_user_uuid'] = array( 'v' => self::u_to_uuid( $c['sec']['u'] ), 'exp' => self::pget( $c['sec'], 'X', 'u' ) ); }
		if( isset( $s['mirror'] ) ) foreach( $s['mirror'] as $n ) if( !isset( $out[ $n ] ) ) $out[ $n ] = array( 'v' => '-1', 'exp' => null );
		if( isset( $s['phys'] ) ) foreach( $s['phys'] as $n => $v ) if( !isset( $out[ $n ] ) ) $out[ $n ] = array( 'v' => $v, 'exp' => null );
		return $out;
	}

	public static function facade_view( $obj, $cookies, $ctx )
	{
		$s = self::facade_state( $obj, $cookies, $ctx );
		return array( 'names' => self::facade_names( $s, $ctx ), 'pending' => $s['pending'] );
	}

	public static function facade_read( $obj, $cookies, $ctx, $name )
	{
		$n = self::facade_names( self::facade_state( $obj, $cookies, $ctx ), $ctx );
		return isset( $n[ $name ] ) ? $n[ $name ]['v'] : null;
	}

	public static function facade_exists( $obj, $cookies, $ctx, $name ) { return null !== self::facade_read( $obj, $cookies, $ctx, $name ); }

	public static function facade_write( $obj, $w, $cookies, $ctx )
	{
		$now = $ctx['now'];
		$gen = self::norm_gen( isset( $ctx['gen'] ) ? $ctx['gen'] : null );
		$sfx = ( '' !== $gen ) ? '_' . $gen : '';
		$g36 = self::gen_of( $ctx );
		$cookies = is_array( $cookies ) ? $cookies : array();
		$pv  = self::prev_import( isset( $obj['c'] ) ? $obj['c'] : null, $cookies, $ctx );
		$c0  = $pv['c'];
		$t0  = isset( $obj['t'] ) ? $obj['t'] : null;
		$obj = array( 'c' => $c0, 't' => $t0 );
		$cur = ( is_array( $c0 ) && !isset( $c0['fail'] ) ) ? self::find_block( $c0, $g36 ) : null;
		$imp0 = null !== $cur && self::has( $cur, 'i' ) && self::has( $cur, 'd' ) && $cur['i'] === $cur['d'];
		$d0   = ( null !== $cur && isset( $cur['d'] ) ) ? $cur['d'] : null;
		$kind = ( isset( $w['kind'] ) && ( 'whole' === $w['kind'] || 'point' === $w['kind'] ) ) ? $w['kind'] : 'plain';
		$a    = ( null !== $cur && isset( $cur['a'] ) ) ? $cur['a'] : '--';
		$names = array();
		$ids   = array();
		$cm    = array();
		$extra = null;
		$usa   = array();
		$gmt   = null;
		$pass  = array();
		$rmark = null;
		$imark = null;
		$idel   = false;
		$ydel   = false;
		$wset   = false;
		$bset   = false;
		$uset   = false;
		$fset   = false;
		$tset   = array();
		$revoke = array( false, false );
		$apres  = array( '-' !== $a[0], '-' !== $a[1] );
		$acc   = array( 'map_accepted_all_cookie_policy', 'map_accepted_something_cookie_policy' );
		foreach( ( isset( $w['sets'] ) ? $w['sets'] : array() ) as $st )
		{
			$n   = (string) $st[0];
			$v   = $st[1];
			$del = ( '' === $v || null === $v || ( count( $st ) > 2 && $st[2] <= 0 ) );
			if( 'map_banner_variant' === $n ) { $pdel0 = ( '' === $v || null === $v || ( count( $st ) > 2 && $st[2] < 0 ) ); $pass[] = array( $n, $pdel0 ? null : $v, ( count( $st ) > 2 && $st[2] ) ? $st[2] : null ); continue; }
			if( 'map_ccpa_renew' === $n ) { $rdel = ( '' === $v || null === $v || ( count( $st ) > 2 && $st[2] < 0 ) ); $pass[] = array( $n, $rdel ? null : $v, ( count( $st ) > 2 && $st[2] ) ? $st[2] : null ); if( $rdel ) $ydel = true; continue; }
			$ai  = -1;
			foreach( $acc as $i => $x ) if( $n === $x . $sfx ) $ai = $i;
			if( $ai >= 0 )
			{
				$a[ $ai ] = $del ? '-' : ( '1' === $v ? 'y' : ( '-1' === $v ? 'n' : $a[ $ai ] ) );
				$names[] = $acc[ $ai ];
				if( $del ) $revoke[ $ai ] = true;
				continue;
			}
			$id = self::legacy_id( $n, $gen );
			if( null !== $id ) { if( !$del && ( '1' === $v || '-1' === $v ) ) $ids[] = array( $id, $v ); continue; }
			$L = null;
			foreach( array( 'g', 'm', 'l' ) as $k ) if( $n === self::cm_name( $k ) . $sfx ) $L = $k;
			if( null !== $L )
			{
				if( $del ) continue;
				$one = array();
				foreach( explode( '|', $v ) as $pair ) { $q = explode( ':', $pair ); if( in_array( $q[0], self::cm_keys( $L ), true ) ) $one[ $q[0] ] = ( isset( $q[1] ) && 'true' === $q[1] ); }
				if( count( $one ) ) $cm[ $L ] = $one;
				if( 'g' === $L ) $extra = self::cm_extra( array( $v ) );
				continue;
			}
			$U = null;
			foreach( self::usa() as $p ) if( $p[1] === $n ) $U = $p[0];
			if( null !== $U ) { $usa[] = array( $U, $del ? null : (string) $v ); continue; }
			if( 'map_refusal_mark' . $sfx === $n ) { $rmark = $del ? '' : ( preg_match( '/^(rp|r|p)$/D', (string) $v ) ? (string) $v : null ); continue; }
			if( 'MAP_GMTString' . $sfx === $n && !$del && null !== self::parse_gmt( $v ) ) $gmt = self::parse_gmt( $v );
			if( 'map_implicit_consent' . $sfx === $n && !$del && is_string( $v ) && null !== self::parse_iso( $v ) ) $imark = self::parse_iso( $v );
			if( 'map_implicit_consent' . $sfx === $n && $del ) $idel = true;
			if( 'map_gpc_consent' . $sfx === $n ) { $wset = $del ? null : ( ( is_string( $v ) && null !== self::parse_iso( $v ) ) ? self::parse_iso( $v ) : false ); continue; }
			if( 'map_iab_optin' . $sfx === $n ) { $bset = $del ? null : self::optin_of( $v ); continue; }
			if( 'map_user_uuid' === $n ) { $uset = $del ? null : ( ( is_string( $v ) && preg_match( self::usa_pat( 'map_user_uuid' ), $v ) ) ? self::uuid_to_u( strtolower( $v ) ) : false ); continue; }
			if( 'map_iab_sf1_rev' === $n ) { $fset = $del ? null : ( ( '1' === $v && count( $st ) > 2 && $st[2] > 0 ) ? $now + (int) round( $st[2] * self::MAP_DAY ) : false ); continue; }
			foreach( self::tech() as $tp )
			{
				if( $tp[1] !== $n ) continue;
				$tset[] = array( $tp[0], $del ? null : ( 'z' === $tp[0] ? self::geo_of( $v ) : ( '1' === $v ? '1' : false ) ) );
			}
		}
		$pend = self::trace_open( $c0, $t0, $ctx );
		$mk   = self::mirror_kept( $c0, $cookies, $ctx );
		$acc0 = self::accepted_of( $cur );
		$mask = count( $mk ) > 0;
		for( $i = 0; $i < 2; $i++ ) if( !in_array( $acc[ $i ] . $sfx, $mk, true ) && !( null !== $acc0[ $i ] && '-1' === $acc0[ $i ]['v'] ) ) $mask = false;
		$vv0   = ( count( $mk ) > 0 && 'plain' === $kind ) ? self::view_values( self::facade_names( self::facade_state( $obj, $cookies, $ctx ), $ctx ) ) : null;
		$holds0 = null !== $vv0 && self::optout_holds( $vv0 );
		$kept0  = $holds0 ? self::optout_kept( $vv0, $ctx, $vv0 ) : array();
		if( $holds0 ) $mask = true;
		if( ( $pend || count( $mk ) ) && 'plain' === $kind )
		{
			$keep = array();
			foreach( $ids as $p ) if( '-1' === $p[1] ) $keep[] = $p;
			$ids = $keep;
			foreach( array_keys( $cm ) as $L )
			{
				foreach( array_keys( $cm[ $L ] ) as $k ) if( $cm[ $L ][ $k ] ) { if( $mask && in_array( $k, self::cm_governed(), true ) && !isset( $kept0[ $k ] ) ) $cm[ $L ][ $k ] = false; else unset( $cm[ $L ][ $k ] ); }
				if( !count( $cm[ $L ] ) ) unset( $cm[ $L ] );
			}
			if( null !== $extra )
			{
				$keep = array();
				foreach( $extra as $p ) if( '0' === $p[1] ) $keep[] = $p;
				$extra = count( $keep ) ? $keep : null;
			}
			$gmt = null;
			if( false !== $wset && null !== $wset ) $wset = false;
			if( false !== $bset && null !== $bset ) $bset = false;
		}
		$whole_g = false;
		if( 'whole' === $kind && isset( $cm['g'] ) && 'nn' === $a && in_array( $acc[0], $names, true ) && in_array( $acc[1], $names, true ) )
		{
			$vr   = self::view_values( self::facade_names( self::facade_state( $obj, $cookies, $ctx ), $ctx ) );
			$in_v = ( isset( $vr[ $acc[0] . $sfx ] ) || isset( $vr[ $acc[1] . $sfx ] ) ) && isset( $vr[ self::cm_name( 'g' ) . $sfx ] );
			$whole_g = !$in_v;
		}
		if( 'whole' === $kind || 'point' === $kind )
		{
			$g = array( 'kind' => $kind, 'gen' => isset( $ctx['gen'] ) ? $ctx['gen'] : null );
			if( 'whole' === $kind )
			{
				if( self::ok_a( $a ) ) $g['a'] = $a;
				$g['grant'] = array();
				$g['deny']  = array();
				foreach( $ids as $p ) { if( '1' === $p[1] ) $g['grant'][] = $p[0]; else $g['deny'][] = $p[0]; }
				if( array_key_exists( 'unlisted', $w ) ) $g['unlisted'] = $w['unlisted'];
				if( $whole_g ) $g['wholeG'] = true;
				if( isset( $w['renew'] ) && true === $w['renew'] ) $g['renew'] = true;
			}
			else
			{
				if( count( $names ) && self::ok_a( $a ) ) { $g['a'] = $a; $g['names'] = $names; }
				$g['ids'] = $ids;
			}
			if( count( $cm ) ) $g['cm'] = $cm;
			if( null !== $rmark ) $g['r'] = $rmark;
			$o = self::apply_gesture( $c0, $g, $now, $cookies );
		}
		else $o = self::plain_write( $c0, $ids, $cm, $pend, $now, $ctx );
		if( null === $o ) $o = ( is_array( $c0 ) && !isset( $c0['fail'] ) ) ? $c0 : null;
		$any = false;
		foreach( $usa as $u ) if( null !== $u[1] ) $any = true;
		if( null === $o && $any ) $o = array( 'v' => 1, 'sec' => array(), 'blocks' => array() );
		$q0   = ( is_array( $c0 ) && !isset( $c0['fail'] ) && self::has( $c0['sec'], 'q' ) ) ? $c0['sec']['q'] : 0;
		$q1   = ( is_array( $o ) && !isset( $o['fail'] ) && self::has( $o['sec'], 'q' ) ) ? $o['sec']['q'] : 0;
		$late = false;
		$bi   = -1;
		if( is_array( $o ) && !isset( $o['fail'] ) ) foreach( $o['blocks'] as $i => $b ) if( $b['gen'] === $g36 ) $bi = $i;
		if( null !== $imark && $bi >= 0 && isset( $o['blocks'][ $bi ]['d'] ) && $o['blocks'][ $bi ]['d'] === $imark && !( isset( $o['blocks'][ $bi ]['i'] ) && $o['blocks'][ $bi ]['i'] === $imark ) ) { $o['blocks'][ $bi ]['i'] = $imark; self::pdel( $o['blocks'][ $bi ], 'X', 'i' ); $late = true; }
		if( is_array( $ctx ) && array_key_exists( 'prevGen', $ctx ) && $imp0 && $bi >= 0 && isset( $o['blocks'][ $bi ]['d'] ) && $o['blocks'][ $bi ]['d'] === $d0 && !isset( $o['blocks'][ $bi ]['i'] ) && !isset( $o['blocks'][ $bi ]['o'] ) ) { $o['blocks'][ $bi ]['o'] = 1; $late = true; }
		if( $whole_g && $bi >= 0 )
		{
			$e0 = isset( $o['blocks'][ $bi ]['e'] ) ? $o['blocks'][ $bi ]['e'] : null;
			if( self::canon( $extra ) !== self::canon( $e0 ) ) { if( null !== $extra ) $o['blocks'][ $bi ]['e'] = $extra; else unset( $o['blocks'][ $bi ]['e'] ); $late = true; }
		}
		elseif( null !== $extra && $bi >= 0 )
		{
			$ne = self::extra_merge( isset( $o['blocks'][ $bi ]['e'] ) ? $o['blocks'][ $bi ]['e'] : null, $extra, true );
			if( self::canon( $ne ) !== self::canon( isset( $o['blocks'][ $bi ]['e'] ) ? $o['blocks'][ $bi ]['e'] : null ) ) { if( null !== $ne ) $o['blocks'][ $bi ]['e'] = $ne; else unset( $o['blocks'][ $bi ]['e'] ); $late = true; }
		}
		if( null !== $gmt && $bi >= 0 && ( !isset( $o['blocks'][ $bi ]['c'] ) || $o['blocks'][ $bi ]['c'] !== $gmt ) ) { $o['blocks'][ $bi ]['c'] = $gmt; $late = true; }
		if( 'plain' === $kind && null !== $rmark && $bi >= 0 )
		{
			if( '' !== $rmark && ( !isset( $o['blocks'][ $bi ]['r'] ) || $o['blocks'][ $bi ]['r'] !== $rmark ) ) { $o['blocks'][ $bi ]['r'] = $rmark; self::pset( $o['blocks'][ $bi ], 'X', 'r', self::add_months( $now, 6 ) ); $late = true; }
			elseif( '' === $rmark && isset( $o['blocks'][ $bi ]['r'] ) ) { unset( $o['blocks'][ $bi ]['r'] ); self::pdel( $o['blocks'][ $bi ], 'X', 'r' ); $late = true; }
		}
		$need_blk = ( false !== $wset && null !== $wset ) || ( false !== $bset && null !== $bset );
		if( $need_blk && $bi < 0 )
		{
			if( !is_array( $o ) || isset( $o['fail'] ) ) $o = array( 'v' => 1, 'sec' => array(), 'blocks' => array() );
			$o['blocks'][] = array( 'gen' => $g36 );
			$bi = count( $o['blocks'] ) - 1;
		}
		if( $bi >= 0 && false !== $wset )
		{
			if( null === $wset ) { if( isset( $o['blocks'][ $bi ]['w'] ) ) { unset( $o['blocks'][ $bi ]['w'] ); self::pdel( $o['blocks'][ $bi ], 'X', 'w' ); $late = true; } }
			elseif( !isset( $o['blocks'][ $bi ]['w'] ) || $o['blocks'][ $bi ]['w'] !== $wset ) { $o['blocks'][ $bi ]['w'] = $wset; self::pset( $o['blocks'][ $bi ], 'X', 'w', self::add_months( $now, 6 ) ); $late = true; }
		}
		if( $bi >= 0 && false !== $bset )
		{
			if( null === $bset ) { if( isset( $o['blocks'][ $bi ]['b'] ) ) { unset( $o['blocks'][ $bi ]['b'] ); self::pdel( $o['blocks'][ $bi ], 'X', 'b' ); $late = true; } }
			elseif( !isset( $o['blocks'][ $bi ]['b'] ) || self::canon( $o['blocks'][ $bi ]['b'] ) !== self::canon( $bset ) || 'point' === $kind )
			{
				$o['blocks'][ $bi ]['b'] = $bset;
				if( 'whole' === $kind ) self::pdel( $o['blocks'][ $bi ], 'X', 'b' ); else self::pset( $o['blocks'][ $bi ], 'X', 'b', self::add_months( $now, 6 ) );
				$late = true;
			}
		}
		$revoke_all = ( $revoke[0] && $revoke[1] ) || ( ( $apres[0] || $apres[1] ) && ( !$apres[0] || $revoke[0] ) && ( !$apres[1] || $revoke[1] ) );
		if( $bi >= 0 && 'plain' === $kind && $revoke_all && isset( $o['blocks'][ $bi ]['i'] ) && isset( $o['blocks'][ $bi ]['d'] ) && $o['blocks'][ $bi ]['i'] === $o['blocks'][ $bi ]['d'] )
		{
			$h_rev = isset( $o['blocks'][ $bi ]['h'] ) ? $o['blocks'][ $bi ]['h'] : null;
			$pin   = array( 'g', 'm', 'l', 'w', 'b', 'r' );
			if( isset( $o['blocks'][ $bi ]['unk'] ) ) foreach( $o['blocks'][ $bi ]['unk'] as $p ) $pin[] = $p[0];
			if( null !== $h_rev ) foreach( $pin as $L ) if( self::present( $o['blocks'][ $bi ], $L ) && null === self::pget( $o['blocks'][ $bi ], 'X', $L ) ) self::pset( $o['blocks'][ $bi ], 'X', $L, $h_rev );
			$gone = array( 'a', 's', 'x', 'k', 'j', 'd', 'i', 'o' );
			if( !( isset( $o['blocks'][ $bi ]['e'] ) && !isset( $o['blocks'][ $bi ]['g'] ) ) ) $gone[] = 'h';
			foreach( $gone as $L ) { unset( $o['blocks'][ $bi ][ $L ] ); self::pdel( $o['blocks'][ $bi ], 'X', $L ); }
			$late = true;
		}
		if( $bi >= 0 && $idel && isset( $o['blocks'][ $bi ]['i'] ) ) { unset( $o['blocks'][ $bi ]['i'] ); self::pdel( $o['blocks'][ $bi ], 'X', 'i' ); $late = true; }
		if( !is_array( $o ) && ( ( false !== $uset && null !== $uset ) || ( false !== $fset && null !== $fset ) ) ) $o = array( 'v' => 1, 'sec' => array(), 'blocks' => array() );
		if( is_array( $o ) && !isset( $o['fail'] ) && false !== $uset )
		{
			$req0 = false;
			foreach( array( 'O', 'P', 'L', 'M', 'F', 'G' ) as $L ) if( self::has( $o['sec'], $L ) ) $req0 = true;
			if( null === $uset ) { if( self::has( $o['sec'], 'u' ) ) { unset( $o['sec']['u'] ); self::pdel( $o['sec'], 'X', 'u' ); $late = true; } }
			elseif( !self::has( $o['sec'], 'u' ) || $o['sec']['u'] !== $uset )
			{
				$o['sec']['u'] = $uset;
				self::pset( $o['sec'], 'X', 'u', $req0 ? $now + 400 * self::MAP_DAY : ( ( $bi >= 0 && isset( $o['blocks'][ $bi ]['h'] ) ) ? $o['blocks'][ $bi ]['h'] : self::add_months( $now, 6 ) ) );
				$late = true;
			}
		}
		if( is_array( $o ) && !isset( $o['fail'] ) && false !== $fset )
		{
			if( null === $fset ) { if( self::has( $o['sec'], 'f' ) ) { unset( $o['sec']['f'] ); self::pdel( $o['sec'], 'X', 'f' ); $late = true; } }
			elseif( !self::has( $o['sec'], 'f' ) || '1' !== $o['sec']['f'] || self::pget( $o['sec'], 'X', 'f' ) !== $fset ) { $o['sec']['f'] = '1'; self::pset( $o['sec'], 'X', 'f', $fset ); $late = true; }
		}
		$late_b = $late;
		if( is_array( $o ) && !isset( $o['fail'] ) ) foreach( $usa as $u )
		{
			if( null === $u[1] ) { if( self::has( $o['sec'], $u[0] ) ) { unset( $o['sec'][ $u[0] ] ); self::pdel( $o['sec'], 'X', $u[0] ); $late = true; } continue; }
			$name = null;
			foreach( self::usa() as $p ) if( $p[0] === $u[0] ) $name = $p[1];
			if( !preg_match( self::usa_pat( $name ), $u[1] ) ) continue;
			$tf = array();
			self::usa_to_field( $tf, $u[0], $u[1], $now );
			if( self::has( $o['sec'], $u[0] ) && self::canon( $o['sec'][ $u[0] ] ) === self::canon( $tf[ $u[0] ] ) && self::pget( $o['sec'], 'X', $u[0] ) === self::pget( $tf, 'X', $u[0] ) ) continue;
			$o['sec'][ $u[0] ] = $tf[ $u[0] ];
			self::pset( $o['sec'], 'X', $u[0], self::pget( $tf, 'X', $u[0] ) );
			$late = true;
		}
		if( $ydel && is_array( $o ) && !isset( $o['fail'] ) && self::has( $o['sec'], 'y' ) ) { unset( $o['sec']['y'] ); $late = true; }
		if( $late_b && $q1 === $q0 && 'point' === $kind && !self::timed_at( $o, $o['blocks'][ $bi ], $now ) ) $o['blocks'][ $bi ]['f'] = $now;
		if( $late ) { if( $q1 === $q0 ) self::bump( $o ); $o = self::norm_c( $o, $now ); }
		$wrote = ( $q1 !== $q0 ) || $late;
		$plan  = self::write_plan( array( 'c' => $o, 't' => $t0 ), $cookies, $ctx, $c0 );
		$t1    = ( is_array( $t0 ) && !isset( $t0['fail'] ) ) ? $t0 : null;
		$others = array();
		if( null !== $t1 && isset( $t1['p'] ) ) foreach( $t1['p'] as $tr ) if( $tr['gen'] !== $g36 ) $others[] = $tr;
		$own1 = self::own_trace( $t1, $g36 );
		if( null !== $own1 && !$pend && !( isset( $own1['t'] ) && $now < $own1['t'] + self::MAP_TRACE_KEEP ) )
		{
			if( count( $others ) ) $t1['p'] = $others; else unset( $t1['p'] );
			$t1 = ( count( $t1 ) > 1 ) ? self::norm_t( $t1, $now ) : null;
		}
		if( $wrote && 'plain' !== $kind && !( $pend && 'whole' !== $kind ) && is_array( $plan['c'] ) && !isset( $plan['c']['fail'] ) && null !== self::find_block( $plan['c'], $g36 ) )
		{
			if( null === $t1 ) $t1 = array( 'v' => 1 );
			$tr = array( 'gen' => $g36, 'q' => $plan['c']['sec']['q'] );
			if( self::stamped( $plan['c'], $now, $ctx ) ) $tr['t'] = $now;
			$tr['x'] = self::add_months( $now, 6 );
			$others[] = $tr;
			$t1['p'] = $others;
			$t1 = self::norm_t( $t1, $now );
		}
		elseif( $wrote && $pend && 'point' === $kind )
		{
			foreach( $t1['p'] as $i => $tr ) if( $tr['gen'] === $g36 ) $t1['p'][ $i ]['x'] = self::add_months( $now, 6 );
			$t1 = self::norm_t( $t1, $now );
		}
		$t_any = false;
		foreach( $tset as $tp ) if( false !== $tp[1] ) $t_any = true;
		if( $t_any )
		{
			$t2  = ( null !== $t1 ) ? $t1 : array( 'v' => 1 );
			$tch = false;
			foreach( $tset as $tp )
			{
				if( false === $tp[1] ) continue;
				if( null === $tp[1] ) { if( isset( $t2[ $tp[0] ] ) ) { unset( $t2[ $tp[0] ] ); self::pdel( $t2, 'X', $tp[0] ); $tch = true; } continue; }
				$tx = $now + ( 'n' === $tp[0] ? 12 * self::MAP_HOUR : 7 * self::MAP_DAY );
				if( isset( $t2[ $tp[0] ] ) && self::canon( $t2[ $tp[0] ] ) === self::canon( $tp[1] ) && self::pget( $t2, 'X', $tp[0] ) === $tx ) continue;
				$t2[ $tp[0] ] = $tp[1];
				self::pset( $t2, 'X', $tp[0], $tx );
				$tch = true;
			}
			if( $tch ) { $t1 = self::norm_t( $t2, $now ); if( count( $t1 ) <= 1 ) $t1 = null; }
		}
		foreach( $pass as $p )
		{
			if( null !== $p[1] ) { $plan['set'][ $p[0] ] = array( 'v' => $p[1], 'exp' => null === $p[2] ? null : $now + $p[2] * self::MAP_DAY ); continue; }
			unset( $plan['set'][ $p[0] ] );
			if( count( self::vals( $cookies, $p[0] ) ) && !in_array( $p[0], $plan['del'], true ) ) { $plan['del'][] = $p[0]; usort( $plan['del'], 'strcmp' ); }
		}
		$res = array( 'c' => $plan['c'], 't' => $t1, 'set' => $plan['set'], 'del' => $plan['del'], 'imported' => $plan['imported'] );
		if( count( $pv['imported'] ) )
		{
			$im = $pv['imported'];
			foreach( $plan['imported'] as $n ) if( !in_array( $n, $im, true ) ) $im[] = $n;
			sort( $im, SORT_STRING );
			$res['imported'] = $im;
		}
		if( null !== $pv['adopted'] ) $res['adopted'] = $pv['adopted'];
		return $res;
	}

	public static function timed_at( $o, $blk, $now )
	{
		$seen = array();
		foreach( array( 'd', 'h' ) as $L ) if( self::has( $blk, $L ) ) $seen[] = $blk[ $L ];
		foreach( array( isset( $blk['X'] ) ? $blk['X'] : array(), isset( $blk['Y'] ) ? $blk['Y'] : array(), isset( $o['sec']['X'] ) ? $o['sec']['X'] : array() ) as $list ) foreach( $list as $p ) $seen[] = $p[1];
		return in_array( $now, $seen, true ) || in_array( self::add_months( $now, 6 ), $seen, true ) || in_array( $now + 400 * self::MAP_DAY, $seen, true );
	}

	public static function plain_write( $c0, $ids, $cm, $pend, $now, $ctx )
	{
		$o   = ( is_array( $c0 ) && !isset( $c0['fail'] ) ) ? $c0 : array( 'v' => 1, 'sec' => array(), 'blocks' => array() );
		$g36 = self::gen_of( $ctx );
		$bi  = -1;
		foreach( $o['blocks'] as $i => $b ) if( $b['gen'] === $g36 ) $bi = $i;
		$blk = ( $bi >= 0 ) ? $o['blocks'][ $bi ] : array( 'gen' => $g36 );
		$x6  = self::add_months( $now, 6 );
		$changed = false;
		$renewed = false;
		foreach( $ids as $iv )
		{
			$p = self::id_list( (string) $iv[0], '1' === $iv[1] );
			if( null === $p || ( isset( $blk[ $p['L'] ] ) && in_array( $p['v'], $blk[ $p['L'] ], true ) ) ) continue;
			self::remove_id( $blk, $p['other'], $p['v'] );
			self::add_id( $blk, $p['L'], $p['v'] );
			self::pset( $blk, 'Y', (string) $p['v'], $x6 );
			$changed = true;
		}
		foreach( $cm as $L => $keys )
		{
			$v = isset( $blk[ $L ] ) ? $blk[ $L ] : null;
			foreach( $keys as $k => $val ) $v = self::cm_set( $v, $L, (string) $k, $val );
			if( null !== $v && '' !== $v && ( !isset( $blk[ $L ] ) || $v !== $blk[ $L ] ) )
			{
				$blk[ $L ] = $v;
				self::pset( $blk, 'X', $L, $x6 );
				for( $i = 0; $i < strlen( $v ); $i++ ) if( '0' === $v[ $i ] ) self::pdel( $blk, 'Y', self::cm_tok( $L, $i ) );
				$changed = true;
				continue;
			}
			$loose = false;
			if( null !== $v ) for( $i = 0; $i < strlen( $v ); $i++ ) if( '-' !== $v[ $i ] && null === self::pget( $blk, 'Y', self::cm_tok( $L, $i ) ) ) $loose = true;
			$ex = self::eff_x( $blk, $L );
			if( 'g' === $L && !$pend && $loose && ( null === $ex || $ex < $x6 ) ) { self::pset( $blk, 'X', $L, $x6 ); $renewed = true; }
		}
		if( !$changed && !$renewed ) return $c0;
		unset( $blk['raw'] );
		if( isset( $blk['Y'] ) ) usort( $blk['Y'], array( 'MAP_Consent_Cookie', 'cmp_pair' ) );
		if( $bi >= 0 ) $o['blocks'][ $bi ] = $blk; else $o['blocks'][] = $blk;
		$y0 = isset( $o['sec']['y'] ) ? $o['sec']['y'] : null;
		self::bump( $o );
		if( !$changed && null !== $y0 ) $o['sec']['y'] = $y0;
		return self::norm_c( $o, $now );
	}

	public static function life_c( $c, $now )
	{
		$x   = array();
		$cap = $now + 400 * self::MAP_DAY;
		foreach( ( isset( $c['sec']['X'] ) ? $c['sec']['X'] : array() ) as $p ) $x[] = $p[1];
		foreach( $c['blocks'] as $b )
		{
			foreach( array( 'h', 'c' ) as $L ) if( self::has( $b, $L ) ) $x[] = $b[ $L ];
			foreach( array( 'X', 'Y' ) as $l ) foreach( ( isset( $b[ $l ] ) ? $b[ $l ] : array() ) as $p ) $x[] = $p[1];
		}
		return count( $x ) ? min( max( $x ), $cap ) : $cap;
	}

	public static function life_t( $t, $now )
	{
		$x   = array();
		$cap = $now + 400 * self::MAP_DAY;
		foreach( ( isset( $t['X'] ) ? $t['X'] : array() ) as $p ) $x[] = $p[1];
		foreach( ( isset( $t['p'] ) ? $t['p'] : array() ) as $tr ) if( isset( $tr['x'] ) && is_int( $tr['x'] ) ) $x[] = $tr['x'];
		return count( $x ) ? min( $cap, max( $x ) ) : $cap;
	}

	public static function rank_merge( $a, $b, $rank, $len )
	{
		$out = '';
		for( $i = 0; $i < $len; $i++ )
		{
			$x = ( $i < strlen( $a ) ) ? $a[ $i ] : '-';
			$y = ( $i < strlen( $b ) ) ? $b[ $i ] : '-';
			$out .= ( $rank[ $x ] >= $rank[ $y ] ) ? $x : $y;
		}
		return rtrim( $out, '-' );
	}

	public static function eff_x( $o, $L )
	{
		$x = self::pget( $o, 'X', $L );
		return ( null !== $x ) ? $x : ( isset( $o['h'] ) ? $o['h'] : null );
	}

	public static function pick_exp( &$o, $A, $B, $L, $deny )
	{
		$e = array();
		foreach( array( $A, $B ) as $z )
		{
			if( !self::has( $z, $L ) ) continue;
			$v = self::eff_x( $z, $L );
			if( null !== $v ) $e[] = $v;
		}
		if( !count( $e ) ) return;
		$v = $deny ? max( $e ) : min( $e );
		if( !isset( $o['h'] ) || $v !== $o['h'] ) self::pset( $o, 'X', $L, $v );
	}

	public static function mark_revoked( $A, $B, $wb )
	{
		if( !isset( $A['r'] ) ) return null;
		if( null === $wb ) return $A['r'];
		$e = self::eff_x( $A, 'r' );
		if( null === $e || !( $e < self::add_months( $wb * 1000, 6 ) ) ) return $A['r'];
		$have = ( is_array( $B ) && isset( $B['r'] ) ) ? $B['r'] : '';
		$out  = '';
		foreach( str_split( $A['r'] ) as $ch ) if( false !== strpos( $have, $ch ) ) $out .= $ch;
		return $out;
	}

	public static function tie_merge( $A, $B, $wa = null, $wb = null )
	{
		$o  = array( 'gen' => $A['gen'] );
		$hs = array();
		if( isset( $A['h'] ) ) $hs[] = $A['h'];
		if( isset( $B['h'] ) ) $hs[] = $B['h'];
		if( count( $hs ) ) $o['h'] = min( $hs );
		if( self::has( $A, 'd' ) ) $o['d'] = $A['d'];
		if( isset( $A['a'] ) || isset( $B['a'] ) )
		{
			$a = self::rank_merge( isset( $A['a'] ) ? $A['a'] : '--', isset( $B['a'] ) ? $B['a'] : '--', array( 'n' => 2, '-' => 1, 'y' => 0 ), 2 );
			$a = substr( $a . '--', 0, 2 );
			if( '--' !== $a ) { $o['a'] = $a; self::pick_exp( $o, $A, $B, 'a', 'n' === $a[0] || false === strpos( $a, 'y' ) ); }
		}
		foreach( array( 'g', 'm', 'l' ) as $L )
		{
			if( !self::has( $A, $L ) && !self::has( $B, $L ) ) continue;
			$v = self::rank_merge( isset( $A[ $L ] ) ? $A[ $L ] : '', isset( $B[ $L ] ) ? $B[ $L ] : '', array( '0' => 2, '-' => 1, '1' => 0 ), count( self::cm_keys( $L ) ) );
			if( '' === $v ) continue;
			$o[ $L ] = $v;
			for( $i = 0; $i < strlen( $v ); $i++ )
			{
				if( '-' === $v[ $i ] ) continue;
				$es = array();
				foreach( array( $A, $B ) as $z )
				{
					$zs = isset( $z[ $L ] ) ? $z[ $L ] : '';
					if( $i >= strlen( $zs ) || $zs[ $i ] !== $v[ $i ] ) continue;
					$y = self::pget( $z, 'Y', self::cm_tok( $L, $i ) );
					$e = ( null !== $y ) ? $y : self::eff_x( $z, $L );
					if( null !== $e ) $es[] = $e;
				}
				if( !count( $es ) ) continue;
				$e = ( '0' === $v[ $i ] ) ? max( $es ) : min( $es );
				if( !isset( $o['h'] ) || $e !== $o['h'] ) self::pset( $o, 'Y', self::cm_tok( $L, $i ), $e );
			}
		}
		$maps = array( 'int' => array(), 'raw' => array() );
		foreach( array( array( 's', 'int', '1' ), array( 'x', 'int', '-1' ), array( 'k', 'raw', '1' ), array( 'j', 'raw', '-1' ) ) as $p )
		{
			foreach( array( $A, $B ) as $z )
			{
				if( !isset( $z[ $p[0] ] ) ) continue;
				foreach( $z[ $p[0] ] as $id )
				{
					$key = (string) $id;
					$e   = self::pget( $z, 'Y', $key );
					if( null === $e ) $e = isset( $z['h'] ) ? $z['h'] : null;
					$cur = isset( $maps[ $p[1] ][ 'k' . $key ] ) ? $maps[ $p[1] ][ 'k' . $key ] : null;
					if( null === $cur || ( '1' === $cur['v'] && '-1' === $p[2] ) ) $maps[ $p[1] ][ 'k' . $key ] = array( 'id' => $id, 'v' => $p[2], 'e' => $e );
					elseif( $cur['v'] === $p[2] && null !== $e )
					{
						$maps[ $p[1] ][ 'k' . $key ]['e'] = ( null === $cur['e'] ) ? $e : ( '-1' === $p[2] ? max( $cur['e'], $e ) : min( $cur['e'], $e ) );
					}
				}
			}
		}
		foreach( array( array( 'int', 's', 'x' ), array( 'raw', 'k', 'j' ) ) as $p )
		{
			foreach( $maps[ $p[0] ] as $it )
			{
				$L = ( '1' === $it['v'] ) ? $p[1] : $p[2];
				$o[ $L ][] = $it['id'];
				if( null !== $it['e'] && ( !isset( $o['h'] ) || $it['e'] !== $o['h'] ) ) self::pset( $o, 'Y', (string) $it['id'], $it['e'] );
			}
		}
		if( isset( $o['s'] ) ) usort( $o['s'], array( 'MAP_Consent_Cookie', 'cmp_int' ) );
		if( isset( $o['x'] ) ) usort( $o['x'], array( 'MAP_Consent_Cookie', 'cmp_int' ) );
		if( isset( $o['k'] ) ) $o['k'] = self::uniq_sorted( $o['k'] );
		if( isset( $o['j'] ) ) $o['j'] = self::uniq_sorted( $o['j'] );
		if( isset( $o['Y'] ) ) usort( $o['Y'], array( 'MAP_Consent_Cookie', 'cmp_pair' ) );
		foreach( array( 'i', 'b' ) as $L )
		{
			$src = self::has( $A, $L ) ? $A : ( self::has( $B, $L ) ? $B : null );
			if( null !== $src ) { $o[ $L ] = $src[ $L ]; self::pick_exp( $o, $A, $B, $L, true ); }
		}
		if( self::has( $A, 'w' ) && self::has( $B, 'w' ) && $A['w'] === $B['w'] ) { $o['w'] = $A['w']; self::pick_exp( $o, $A, $B, 'w', false ); }
		$ra = self::mark_revoked( $A, $B, $wb );
		$rb = self::mark_revoked( $B, $A, $wa );
		if( ( null !== $ra && '' !== $ra ) || ( null !== $rb && '' !== $rb ) )
		{
			$r = (string) $ra . (string) $rb;
			$o['r'] = ( false !== strpos( $r, 'r' ) ? 'r' : '' ) . ( false !== strpos( $r, 'p' ) ? 'p' : '' );
			$er = array();
			foreach( array( array( $A, $ra ), array( $B, $rb ) ) as $p ) if( null !== $p[1] && '' !== $p[1] ) { $x = self::eff_x( $p[0], 'r' ); if( null !== $x ) $er[] = $x; }
			if( count( $er ) ) { $v = max( $er ); if( !isset( $o['h'] ) || $v !== $o['h'] ) self::pset( $o, 'X', 'r', $v ); }
		}
		$cs = array();
		if( isset( $A['c'] ) ) $cs[] = $A['c'];
		if( isset( $B['c'] ) ) $cs[] = $B['c'];
		if( count( $cs ) ) $o['c'] = min( $cs );
		$fs = array();
		if( isset( $A['f'] ) ) $fs[] = $A['f'];
		if( isset( $B['f'] ) ) $fs[] = $B['f'];
		if( count( $fs ) ) $o['f'] = max( $fs );
		$vs = array();
		if( isset( $A['v'] ) ) $vs[] = $A['v'];
		if( isset( $B['v'] ) ) $vs[] = $B['v'];
		if( count( $vs ) ) $o['v'] = max( $vs );
		if( self::has( $A, 'o' ) || self::has( $B, 'o' ) ) $o['o'] = 1;
		if( self::has( $A, 'e' ) || self::has( $B, 'e' ) ) $o['e'] = self::extra_merge( isset( $A['e'] ) ? $A['e'] : null, isset( $B['e'] ) ? $B['e'] : null, false );
		self::merge_unk( $o, $A, $B );
		self::tidy_x( $o, self::blk_order() );
		return $o;
	}

	public static function merge_unk( &$o, $A, $B )
	{
		$unk = isset( $A['unk'] ) ? $A['unk'] : array();
		if( isset( $B['unk'] ) ) foreach( $B['unk'] as $p ) if( null === self::pget( array( 'u' => $unk ), 'u', $p[0] ) ) $unk[] = $p;
		if( !count( $unk ) ) return;
		$o['unk'] = $unk;
		foreach( $unk as $p )
		{
			$src = ( null !== self::pget( $A, 'unk', $p[0] ) ) ? $A : $B;
			$x   = self::pget( $src, 'X', $p[0] );
			if( null !== $x ) self::pset( $o, 'X', $p[0], $x );
		}
	}

	public static function merge_blocks( $A, $B, $wa = null, $wb = null )
	{
		if( isset( $A['raw'] ) && isset( $B['raw'] ) && $A['raw'] === $B['raw'] ) return $A;
		$da = self::has( $A, 'd' ) ? $A['d'] : -1;
		$db = self::has( $B, 'd' ) ? $B['d'] : -1;
		if( $da > $db ) return $A;
		if( $db > $da ) return $B;
		return self::tie_merge( $A, $B, $wa, $wb );
	}

	public static function take( &$o, $L, $v, $xs, $deny )
	{
		$o[ $L ] = $v;
		$e = array();
		foreach( $xs as $x ) if( null !== $x ) $e[] = $x;
		if( count( $e ) ) self::pset( $o, 'X', $L, $deny ? max( $e ) : min( $e ) );
	}

	public static function merge_sec( $A, $B )
	{
		$o = array();
		if( self::has( $A, 'u' ) ) self::take( $o, 'u', $A['u'], array( self::pget( $A, 'X', 'u' ) ), false );
		elseif( self::has( $B, 'u' ) ) self::take( $o, 'u', $B['u'], array( self::pget( $B, 'X', 'u' ) ), false );
		$src = self::both( $A, $B, 'O' );
		if( count( $src ) )
		{
			$best = $src[0]['O'];
			$xs   = array();
			foreach( $src as $z )
			{
				if( $z['O'][0] > $best[0] || ( $z['O'][0] === $best[0] && $z['O'][1] > $best[1] ) ) $best = $z['O'];
				$xs[] = self::pget( $z, 'X', 'O' );
			}
			self::take( $o, 'O', $best, $xs, true );
		}
		foreach( array( 'P', 'L', 'M', 'F', 'G', 'A', 'y', 'q' ) as $L )
		{
			$s = self::both( $A, $B, $L );
			if( !count( $s ) ) continue;
			$vs = array();
			$xs = array();
			foreach( $s as $z ) { $vs[] = $z[ $L ]; $xs[] = self::pget( $z, 'X', $L ); }
			if( 'y' === $L || 'q' === $L ) { $o[ $L ] = max( $vs ); continue; }
			self::take( $o, $L, max( $vs ), $xs, in_array( $L, array( 'L', 'F', 'A' ), true ) );
		}
		$best_o = isset( $o['O'] ) ? $o['O'][0] : null;
		$es     = array();
		foreach( self::both( $A, $B, 'E' ) as $z ) if( null === $best_o || ( isset( $z['O'] ) && $z['O'][0] === $best_o ) ) $es[] = $z;
		if( count( $es ) )
		{
			$common = array();
			foreach( $es[0]['E'] as $t )
			{
				$in = true;
				foreach( $es as $z ) if( !in_array( $t, $z['E'], true ) ) $in = false;
				if( $in && !in_array( $t, $common, true ) ) $common[] = $t;
			}
			$xs = array();
			foreach( $es as $z ) $xs[] = self::pget( $z, 'X', 'E' );
			if( count( $common ) ) self::take( $o, 'E', $common, $xs, false );
		}
		$rs = self::both( $A, $B, 'R' );
		if( count( $rs ) )
		{
			$rb = $rs[0]['R'];
			$xs = array();
			foreach( $rs as $z )
			{
				if( $z['R']['t'] > $rb['t'] || ( $z['R']['t'] === $rb['t'] && !empty( $z['R']['r'] ) && empty( $rb['r'] ) ) ) $rb = $z['R'];
				$xs[] = self::pget( $z, 'X', 'R' );
			}
			self::take( $o, 'R', $rb, $xs, true );
		}
		$fs = self::both( $A, $B, 'f' );
		if( count( $fs ) )
		{
			$xs = array();
			foreach( $fs as $z ) $xs[] = self::pget( $z, 'X', 'f' );
			self::take( $o, 'f', '1', $xs, false );
		}
		if( self::has( $A, 'D' ) ) $o['D'] = $A['D']; elseif( self::has( $B, 'D' ) ) $o['D'] = $B['D'];
		self::merge_unk( $o, $A, $B );
		self::tidy_x( $o, self::sec_order() );
		return $o;
	}

	public static function both( $A, $B, $L )
	{
		$out = array();
		if( self::has( $A, $L ) ) $out[] = $A;
		if( self::has( $B, $L ) ) $out[] = $B;
		return $out;
	}

	public static function merge_copies( $a, $b, $now, $ctx = null )
	{
		if( null === $a ) return $b;
		if( null === $b ) return $a;
		if( isset( $a['fail'] ) ) return $a;
		if( isset( $b['fail'] ) ) return $b;
		$oa  = self::old_copy( $a, $ctx );
		$ob  = self::old_copy( $b, $ctx );
		$g36 = ( is_array( $ctx ) && array_key_exists( 'gen', $ctx ) ) ? self::gen_of( $ctx ) : null;
		if( $oa ) foreach( $a['blocks'] as $i => $B ) if( null === $g36 || $B['gen'] === $g36 ) $a['blocks'][ $i ] = self::denials_only( $B );
		if( $ob ) foreach( $b['blocks'] as $i => $B ) if( null === $g36 || $B['gen'] === $g36 ) $b['blocks'][ $i ] = self::denials_only( $B );
		if( $oa && !$ob ) { $z = $a; $a = $b; $b = $z; }
		$wa = ( isset( $a['sec'] ) && self::has( $a['sec'], 'P' ) ) ? $a['sec']['P'] : null;
		$wb = ( isset( $b['sec'] ) && self::has( $b['sec'], 'P' ) ) ? $b['sec']['P'] : null;
		if( $oa !== $ob ) foreach( $b['blocks'] as $i => $B )
		{
			if( ( null !== $g36 && $B['gen'] !== $g36 ) || !isset( $B['r'] ) ) continue;
			$F = null;
			foreach( $a['blocks'] as $x ) if( $x['gen'] === $B['gen'] ) $F = $x;
			$r = self::mark_revoked( $B, $F, $wa );
			if( $r === $B['r'] ) continue;
			if( '' !== $r ) $b['blocks'][ $i ]['r'] = $r; else { unset( $b['blocks'][ $i ]['r'] ); self::pdel( $b['blocks'][ $i ], 'X', 'r' ); }
		}
		$o = array( 'v' => 1, 'sec' => self::merge_sec( isset( $a['sec'] ) ? $a['sec'] : array(), isset( $b['sec'] ) ? $b['sec'] : array() ), 'blocks' => array() );
		if( $oa !== $ob )
		{
			$o['blocks'] = $a['blocks'];
			foreach( $b['blocks'] as $B ) if( null === $g36 || $B['gen'] === $g36 ) self::import_denials( $o, $B, $now );
			return self::norm_c( $o, $now );
		}
		foreach( $a['blocks'] as $A )
		{
			$B = null;
			foreach( $b['blocks'] as $z ) if( $z['gen'] === $A['gen'] ) $B = $z;
			$o['blocks'][] = ( null !== $B ) ? self::merge_blocks( $A, $B, $wa, $wb ) : $A;
		}
		foreach( $b['blocks'] as $B )
		{
			$seen = false;
			foreach( $a['blocks'] as $z ) if( $z['gen'] === $B['gen'] ) $seen = true;
			if( !$seen ) $o['blocks'][] = $B;
		}
		return self::norm_c( $o, $now );
	}

	public static function merge_t( $a, $b, $now )
	{
		if( null === $a ) return $b;
		if( null === $b ) return $a;
		if( isset( $a['fail'] ) ) return $a;
		if( isset( $b['fail'] ) ) return $b;
		$o = array( 'v' => 1 );
		foreach( array( 'z', 't', 'e', 'n' ) as $L )
		{
			if( !self::has( $a, $L ) ) { if( self::has( $b, $L ) ) self::t_take( $o, $b, $L ); continue; }
			self::t_take( $o, ( self::has( $b, $L ) && self::t_exp( $b, $L ) > self::t_exp( $a, $L ) ) ? $b : $a, $L );
		}
		$tr = array();
		if( isset( $a['p'] ) ) foreach( $a['p'] as $x ) $tr[ 'g' . $x['gen'] ] = $x;
		if( isset( $b['p'] ) ) foreach( $b['p'] as $y )
		{
			$k = 'g' . $y['gen'];
			if( !isset( $tr[ $k ] ) ) { $tr[ $k ] = $y; continue; }
			$x = $tr[ $k ];
			$later = ( isset( $y['t'] ) && isset( $x['t'] ) ) ? $y['t'] > $x['t'] : ( isset( $y['x'] ) ? $y['x'] : 0 ) > ( isset( $x['x'] ) ? $x['x'] : 0 );
			if( $later ) $tr[ $k ] = $y;
		}
		if( isset( $a['p'] ) || isset( $b['p'] ) ) $o['p'] = array_values( $tr );
		self::merge_unk( $o, $a, $b );
		self::tidy_x( $o, self::t_order() );
		return self::norm_t( $o, $now );
	}

	public static function t_take( &$o, $z, $L )
	{
		$o[ $L ] = $z[ $L ];
		$x = self::pget( $z, 'X', $L );
		if( null !== $x ) self::pset( $o, 'X', $L, $x );
	}

	public static function t_exp( $z, $L ) { $x = self::pget( $z, 'X', $L ); return ( null === $x ) ? -1 : $x; }

	public static function id_list( $id, $granted )
	{
		if( self::is_int_id( $id ) ) return array( 'L' => $granted ? 's' : 'x', 'other' => $granted ? 'x' : 's', 'v' => (int) $id );
		if( self::is_raw_id( $id ) && !self::is_cm_tok( $id ) ) return array( 'L' => $granted ? 'k' : 'j', 'other' => $granted ? 'j' : 'k', 'v' => $id );
		return null;
	}

	public static function remove_id( &$blk, $L, $v )
	{
		if( !isset( $blk[ $L ] ) ) return;
		$blk[ $L ] = self::without( $blk[ $L ], array( $v ) );
		if( !count( $blk[ $L ] ) ) unset( $blk[ $L ] );
	}

	public static function add_id( &$blk, $L, $v )
	{
		$blk[ $L ][] = $v;
		if( 's' === $L || 'x' === $L ) usort( $blk[ $L ], array( 'MAP_Consent_Cookie', 'cmp_int' ) ); else $blk[ $L ] = self::uniq_sorted( $blk[ $L ] );
	}

	public static function cm_set( $cur, $L, $key, $value )
	{
		$keys = self::cm_keys( $L );
		$idx  = array_search( $key, $keys, true );
		if( false === $idx ) return $cur;
		$s = (string) $cur;
		while( strlen( $s ) < count( $keys ) ) $s .= '-';
		$s = substr( $s, 0, $idx ) . ( $value ? '1' : '0' ) . self::sub( $s, $idx + 1 );
		return rtrim( $s, '-' );
	}

	public static function ok_a( $a ) { return is_string( $a ) && preg_match( '/^[yn-]{2}$/D', $a ) && '--' !== $a; }

	public static function drop_marks( &$blk ) { foreach( array( 'i', 'w' ) as $L ) { unset( $blk[ $L ] ); self::pdel( $blk, 'X', $L ); } }

	public static function bump( &$o )
	{
		$o['sec']['q'] = min( ( self::has( $o['sec'], 'q' ) ? $o['sec']['q'] : 0 ) + 1, 101559956668415 );
		unset( $o['sec']['y'] );
	}

	public static function apply_gesture( $obj, $g, $now, $cookies = null )
	{
		$o     = ( is_array( $obj ) && !isset( $obj['fail'] ) ) ? $obj : array( 'v' => 1, 'sec' => ( is_array( $obj ) && is_array( $cookies ) ) ? self::usa_section( $cookies, $now ) : array(), 'blocks' => array() );
		$kind = ( isset( $g['kind'] ) && is_string( $g['kind'] ) ) ? $g['kind'] : '';
		if( 'exception' === $kind ) return self::grant_exception( $obj, $o, $g, $now );
		$gen36 = self::gen_of( $g );
		$bi    = -1;
		foreach( $o['blocks'] as $i => $b ) if( $b['gen'] === $gen36 ) $bi = $i;
		if( $bi < 0 ) { $o['blocks'][] = array( 'gen' => $gen36 ); $bi = count( $o['blocks'] ) - 1; }
		$blk = $o['blocks'][ $bi ];
		if( 'whole' === $kind )
		{
			$named = array();
			foreach( array_merge( isset( $g['grant'] ) ? $g['grant'] : array(), isset( $g['deny'] ) ? $g['deny'] : array() ) as $id )
			{
				$p = self::id_list( (string) $id, true );
				if( null !== $p ) $named[] = (string) $p['v'];
			}
			$unlisted = array_key_exists( 'unlisted', $g ) ? ( true === $g['unlisted'] ) : ( isset( $g['a'] ) && 'nn' === $g['a'] );
			$deny_all = array();
			if( $unlisted ) foreach( array( 's', 'x', 'k', 'j' ) as $L ) if( isset( $blk[ $L ] ) ) foreach( $blk[ $L ] as $id ) $deny_all[] = (string) $id;
			$named = array_merge( $named, $deny_all );
			foreach( array( 's', 'x', 'k', 'j' ) as $L )
			{
				if( !isset( $blk[ $L ] ) ) continue;
				$keep = array();
				foreach( $blk[ $L ] as $id )
				{
					$key = (string) $id;
					if( in_array( $key, $named, true ) ) continue;
					if( null === self::pget( $blk, 'Y', $key ) && isset( $blk['h'] ) ) self::pset( $blk, 'Y', $key, $blk['h'] );
					$keep[] = $id;
				}
				if( count( $keep ) ) $blk[ $L ] = $keep; else unset( $blk[ $L ] );
			}
			foreach( $named as $key ) self::pdel( $blk, 'Y', $key );
			$h_old = isset( $blk['h'] ) ? $blk['h'] : null;
			$blk['d'] = $now;
			$blk['h'] = self::add_months( $now, 6 );
			unset( $blk['o'] );
			if( self::ok_a( isset( $g['a'] ) ? $g['a'] : null ) ) $blk['a'] = $g['a'];
			self::pdel( $blk, 'X', 'a' );
			foreach( array( 'i', 'w' ) as $L ) { unset( $blk[ $L ] ); self::pdel( $blk, 'X', $L ); }
			if( isset( $g['grant'] ) ) foreach( $g['grant'] as $id ) { $p = self::id_list( (string) $id, true ); if( null !== $p ) self::add_id( $blk, $p['L'], $p['v'] ); }
			foreach( array_merge( isset( $g['deny'] ) ? $g['deny'] : array(), $deny_all ) as $id )
			{
				$p = self::id_list( (string) $id, false );
				if( null === $p ) continue;
				self::remove_id( $blk, $p['other'], $p['v'] );
				if( !( isset( $blk[ $p['L'] ] ) && in_array( $p['v'], $blk[ $p['L'] ], true ) ) ) self::add_id( $blk, $p['L'], $p['v'] );
			}
			foreach( array( 'g', 'm', 'l' ) as $L )
			{
				if( !isset( $g['cm'][ $L ] ) )
				{
					if( isset( $blk[ $L ] ) && null === self::pget( $blk, 'X', $L ) && null !== $h_old ) self::pset( $blk, 'X', $L, $h_old );
					continue;
				}
				$whole = 'g' === $L && isset( $g['wholeG'] ) && true === $g['wholeG'];
				$v  = ( !$whole && isset( $blk[ $L ] ) ) ? $blk[ $L ] : null;
				$v0 = isset( $blk[ $L ] ) ? $blk[ $L ] : null;
				$x0 = self::pget( $blk, 'X', $L );
				foreach( $g['cm'][ $L ] as $k => $val )
				{
					$i = array_search( (string) $k, self::cm_keys( $L ), true );
					if( isset( $g['renew'] ) && true === $g['renew'] && true === $val && false !== $i && in_array( (string) $k, self::cm_governed(), true ) )
					{
						$y0 = self::pget( $blk, 'Y', self::cm_tok( $L, $i ) );
						$e0 = null !== $y0 ? $y0 : ( null !== $x0 ? $x0 : $h_old );
						if( is_string( $v0 ) && strlen( $v0 ) > $i && '1' === $v0[ $i ] && null !== $e0 && $e0 > $now ) { $v = self::cm_set( $v, $L, (string) $k, true ); self::pset( $blk, 'Y', self::cm_tok( $L, $i ), $e0 ); continue; }
						$val = false;
					}
					$v = self::cm_set( $v, $L, (string) $k, $val );
					if( false !== $i ) self::pdel( $blk, 'Y', self::cm_tok( $L, $i ) );
				}
				if( null !== $v && '' !== $v ) $blk[ $L ] = $v;
				self::pdel( $blk, 'X', $L );
			}
			if( self::has( $g, 'r' ) && is_string( $g['r'] ) && ( '' === $g['r'] || preg_match( '/^(rp|r|p)$/D', $g['r'] ) ) ) { if( '' !== $g['r'] ) $blk['r'] = $g['r']; else unset( $blk['r'] ); self::pdel( $blk, 'X', 'r' ); }
			if( isset( $blk['b'] ) ) self::pdel( $blk, 'X', 'b' );
			if( isset( $g['u'] ) && is_string( $g['u'] ) && null !== self::parse_u( $g['u'] ) && !self::has( $o['sec'], 'u' ) ) $o['sec']['u'] = $g['u'];
			if( self::has( $o['sec'], 'u' ) )
			{
				$req = false;
				foreach( array( 'O', 'P', 'L', 'M', 'F', 'G' ) as $L ) if( self::has( $o['sec'], $L ) ) $req = true;
				self::pset( $o['sec'], 'X', 'u', $req ? $now + 400 * self::MAP_DAY : $blk['h'] );
			}
			$o['blocks'][ $bi ] = $blk;
			self::bump( $o );
			return self::norm_c( $o, $now );
		}
		$changed = false;
		$list = ( isset( $g['ids'] ) && is_array( $g['ids'] ) ) ? $g['ids'] : ( self::has( $g, 'id' ) ? array( array( $g['id'], isset( $g['value'] ) ? $g['value'] : null ) ) : array() );
		foreach( $list as $iv )
		{
			$p = self::id_list( (string) $iv[0], '1' === $iv[1] );
			if( null !== $p && !( isset( $blk[ $p['L'] ] ) && in_array( $p['v'], $blk[ $p['L'] ], true ) ) )
			{
				self::remove_id( $blk, $p['other'], $p['v'] );
				self::add_id( $blk, $p['L'], $p['v'] );
				self::pset( $blk, 'Y', (string) $p['v'], self::add_months( $now, 6 ) );
				$changed = true;
			}
		}
		$writes_all = ( isset( $g['names'] ) && is_array( $g['names'] ) ) ? in_array( 'map_accepted_all_cookie_policy', $g['names'], true ) : true;
		if( self::has( $g, 'a' ) && self::ok_a( $g['a'] ) && 'n' === $g['a'][0] && $writes_all )
		{
			$x6 = self::add_months( $now, 6 );
			if( !isset( $blk['a'] ) || $blk['a'] !== $g['a'] || self::pget( $blk, 'X', 'a' ) !== $x6 ) { $blk['a'] = $g['a']; self::pset( $blk, 'X', 'a', $x6 ); $changed = true; }
		}
		elseif( self::has( $g, 'a' ) && self::ok_a( $g['a'] ) && 'y' === $g['a'][0] )
		{
			if( !isset( $blk['a'] ) || $blk['a'] !== $g['a'] || null !== self::pget( $blk, 'X', 'a' ) ) { $blk['a'] = $g['a']; self::pdel( $blk, 'X', 'a' ); $changed = true; }
		}
		elseif( self::has( $g, 'a' ) && self::ok_a( $g['a'] ) && ( !isset( $blk['a'] ) || $blk['a'] !== $g['a'] ) )
		{
			$blk['a'] = $g['a'];
			if( !self::has( $blk, 'h' ) ) self::pset( $blk, 'X', 'a', self::add_months( $now, 6 ) );
			$changed = true;
		}
		elseif( self::has( $g, 'a' ) && self::ok_a( $g['a'] ) && '-' === $g['a'][0] && !self::has( $blk, 'h' ) &&
			( !( isset( $g['names'] ) && is_array( $g['names'] ) ) || in_array( 'map_accepted_something_cookie_policy', $g['names'], true ) ) &&
			null !== self::pget( $blk, 'X', 'a' ) && self::pget( $blk, 'X', 'a' ) < self::add_months( $now, 6 ) )
		{
			self::pset( $blk, 'X', 'a', self::add_months( $now, 6 ) );
			$changed = true;
		}
		if( isset( $g['cm'] ) )
		{
			foreach( array( 'g', 'm', 'l' ) as $L )
			{
				if( !isset( $g['cm'][ $L ] ) ) continue;
				$v = isset( $blk[ $L ] ) ? $blk[ $L ] : null;
				foreach( $g['cm'][ $L ] as $k => $val ) $v = self::cm_set( $v, $L, (string) $k, $val );
				if( null !== $v && '' !== $v )
				{
					$x6 = self::add_months( $now, 6 );
					if( !isset( $blk[ $L ] ) || $v !== $blk[ $L ] ) { $blk[ $L ] = $v; $changed = true; }
					for( $i = 0; $i < strlen( $v ); $i++ ) if( '-' !== $v[ $i ] && self::pget( $blk, 'Y', self::cm_tok( $L, $i ) ) !== $x6 ) { self::pset( $blk, 'Y', self::cm_tok( $L, $i ), $x6 ); $changed = true; }
				}
			}
		}
		if( self::has( $g, 'r' ) && is_string( $g['r'] ) && ( '' === $g['r'] || preg_match( '/^(rp|r|p)$/D', $g['r'] ) ) && ( isset( $blk['r'] ) ? $blk['r'] : '' ) !== $g['r'] )
		{
			if( '' !== $g['r'] ) { $blk['r'] = $g['r']; self::pset( $blk, 'X', 'r', self::add_months( $now, 6 ) ); } else { unset( $blk['r'] ); self::pdel( $blk, 'X', 'r' ); }
			$changed = true;
		}
		if( !$changed ) return $obj;
		if( isset( $blk['b'] ) ) self::pset( $blk, 'X', 'b', self::add_months( $now, 6 ) );
		if( 'point' === $g['kind'] )
		{
			$seen = array();
			foreach( array( 'd', 'h' ) as $L ) if( self::has( $blk, $L ) ) $seen[] = $blk[ $L ];
			foreach( array( isset( $blk['X'] ) ? $blk['X'] : array(), isset( $blk['Y'] ) ? $blk['Y'] : array(), isset( $o['sec']['X'] ) ? $o['sec']['X'] : array() ) as $list ) foreach( $list as $p ) $seen[] = $p[1];
			if( !in_array( $now, $seen, true ) && !in_array( self::add_months( $now, 6 ), $seen, true ) && !in_array( $now + 400 * self::MAP_DAY, $seen, true ) ) $blk['f'] = $now;
		}
		if( isset( $blk['Y'] ) ) usort( $blk['Y'], array( 'MAP_Consent_Cookie', 'cmp_pair' ) );
		self::drop_marks( $blk );
		$o['blocks'][ $bi ] = $blk;
		self::bump( $o );
		return self::norm_c( $o, $now );
	}

	public static function grant_exception( $obj, $o, $g, $now )
	{
		if( !is_string( $g['token'] ) || !preg_match( '/^[cg][a-z0-9_]{1,40}$/D', $g['token'] ) ) return $obj;
		$e = isset( $o['sec']['E'] ) ? $o['sec']['E'] : array();
		if( in_array( $g['token'], $e, true ) ) return $obj;
		$e[] = $g['token'];
		if( count( $e ) > 50 || strlen( implode( '-', $e ) ) > self::MAP_E_MAX ) return $obj;
		$o['sec']['E'] = $e;
		self::pset( $o['sec'], 'X', 'E', $now + 400 * self::MAP_DAY );
		if( array_key_exists( 'gen', $g ) )
		{
			$gen36 = self::gen_of( $g );
			foreach( $o['blocks'] as $i => $b ) if( $b['gen'] === $gen36 ) self::drop_marks( $o['blocks'][ $i ] );
		}
		self::bump( $o );
		$o = self::norm_c( $o, $now );
		return ( strlen( self::encode_c( $o ) ) <= self::MAP_CAP_C ) ? $o : $obj;
	}
}
