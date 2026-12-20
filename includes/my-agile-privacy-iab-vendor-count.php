<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

if( !class_exists( 'MAP_Iab_Vendor_Count' ) )
{
	/**
	 * Counts the vendors listed by the IAB module from its two data files.
	 */
	class MAP_Iab_Vendor_Count
	{
		const MAP_RULE = '1';

		const MAP_MEMORY_FACTOR = 24;

		const MAP_CONFIRM_EVERY = 604800;

		const MAP_VALID_FOR = 2592000;

		// JavaScript \s, spelled out: the regex engines of PHP and Python each read \s differently
		const MAP_URL_PATTERN = '/^[hH][tT][tT][pP][sS]?:\/\/[^\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+\z/u';

		/**
		 * Fingerprint of the two files, false when one cannot be read.
		 */
		public static function signature( $vendor_list_file, $google_file )
		{
			if( !is_string( $vendor_list_file ) || !is_string( $google_file ) || !is_file( $vendor_list_file ) || !is_file( $google_file ) )
			{
				return false;
			}

			$vendor_list_md5 = @md5_file( $vendor_list_file );
			$google_md5 = @md5_file( $google_file );

			if( !is_string( $vendor_list_md5 ) || !is_string( $google_md5 ) )
			{
				return false;
			}

			return self::MAP_RULE . ':' . $vendor_list_md5 . ':' . $google_md5;
		}

		/**
		 * Whether the memory left is enough to decode the two files.
		 */
		public static function memory_allows( $vendor_list_file, $google_file )
		{
			$size = @filesize( $vendor_list_file ) + @filesize( $google_file );

			$limit = self::ini_bytes( function_exists( 'ini_get' ) ? ini_get( 'memory_limit' ) : '' );

			if( $limit <= 0 )
			{
				return true;
			}

			return ( $limit - memory_get_usage() ) > $size * self::MAP_MEMORY_FACTOR;
		}

		/**
		 * Bytes of a php.ini size value, 0 when unlimited or unreadable.
		 */
		public static function ini_bytes( $value )
		{
			if( !is_string( $value ) || !preg_match( '/^\s*([0-9]+)\s*([kKmMgG]?)/', $value, $m ) )
			{
				return 0;
			}

			$bytes = (float) $m[1];
			$unit = strtolower( $m[2] );

			if( 'g' === $unit ) $bytes *= 1073741824;
			if( 'm' === $unit ) $bytes *= 1048576;
			if( 'k' === $unit ) $bytes *= 1024;

			return ( $bytes >= PHP_INT_MAX ) ? PHP_INT_MAX : (int) $bytes;
		}

		/**
		 * Counts the two files: an array, or 'memory', 'unreadable', 'invalid'.
		 */
		public static function count_files( $vendor_list_file, $google_file )
		{
			$read = self::read_files( $vendor_list_file, $google_file );

			return is_array( $read ) ? self::count_json( $read[0], $read[1] ) : $read;
		}

		/**
		 * Contents of the two files: an array of two strings, or 'memory', 'unreadable'.
		 */
		public static function read_files( $vendor_list_file, $google_file )
		{
			if( !is_string( $vendor_list_file ) || !is_string( $google_file ) || !is_file( $vendor_list_file ) || !is_file( $google_file ) )
			{
				return 'unreadable';
			}

			if( !self::memory_allows( $vendor_list_file, $google_file ) )
			{
				return 'memory';
			}

			$vendor_list_json = @file_get_contents( $vendor_list_file );
			$google_json = @file_get_contents( $google_file );

			if( !is_string( $vendor_list_json ) || !is_string( $google_json ) )
			{
				return 'unreadable';
			}

			return array( $vendor_list_json, $google_json );
		}

		/**
		 * Fingerprint of two documents already read, in the form of signature().
		 */
		public static function signature_of( $vendor_list_json, $google_json )
		{
			return self::MAP_RULE . ':' . md5( (string) $vendor_list_json ) . ':' . md5( (string) $google_json );
		}

		/**
		 * Counts the two documents: an array with n, tcf, google, vlv, or 'invalid'.
		 */
		public static function count_json( $vendor_list_json, $google_json )
		{
			if( !is_string( $vendor_list_json ) || !is_string( $google_json ) )
			{
				return 'invalid';
			}

			$vendor_list = json_decode( self::strip_bom( $vendor_list_json ), true );

			if( !is_array( $vendor_list ) || !isset( $vendor_list['vendors'] ) || !is_array( $vendor_list['vendors'] ) )
			{
				return 'invalid';
			}

			$tcf = 0;

			foreach( $vendor_list['vendors'] as $vendor )
			{
				if( is_array( $vendor ) && !array_key_exists( 'deletedDate', $vendor ) )
				{
					$tcf++;
				}
			}

			$vlv = ( isset( $vendor_list['vendorListVersion'] ) && is_int( $vendor_list['vendorListVersion'] ) ) ? $vendor_list['vendorListVersion'] : 0;

			unset( $vendor_list );

			$google_list = json_decode( self::strip_bom( $google_json ), false, 512, JSON_BIGINT_AS_STRING );

			if( !is_array( $google_list ) )
			{
				return 'invalid';
			}

			$google = 0;

			foreach( $google_list as $item )
			{
				if( self::google_valid( $item ) )
				{
					$google++;
				}
			}

			if( $tcf + $google < 1 )
			{
				return 'invalid';
			}

			return array(
				'n'			=> $tcf + $google,
				'tcf'		=> $tcf,
				'google'	=> $google,
				'vlv'		=> $vlv,
			);
		}

		/**
		 * Whether a Google provider has a numeric id and a web address.
		 */
		public static function google_valid( $item )
		{
			if( !is_object( $item ) )
			{
				return false;
			}

			$fields = get_object_vars( $item );

			if( !array_key_exists( 'url', $fields ) || !is_string( $fields['url'] ) || 1 !== preg_match( self::MAP_URL_PATTERN, $fields['url'] ) )
			{
				return false;
			}

			$id = array_key_exists( 'id', $fields ) ? $fields['id'] : null;

			if( is_int( $id ) )
			{
				return $id >= 0;
			}

			if( is_float( $id ) )
			{
				return is_finite( $id ) && $id >= 0 && $id < 1e21 && floor( $id ) == $id;
			}

			if( is_string( $id ) )
			{
				return 1 === preg_match( '/^[0-9]+\z/', $id );
			}

			return false;
		}

		/**
		 * The document without a leading UTF-8 byte order mark.
		 */
		private static function strip_bom( $json )
		{
			return ( "\xEF\xBB\xBF" === substr( $json, 0, 3 ) ) ? (string) substr( $json, 3 ) : $json;
		}
	}
}
