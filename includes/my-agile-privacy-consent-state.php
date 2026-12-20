<?php
if( !defined( 'ABSPATH' ) ) { exit; }

/**
 * Consent cookie generation and mode records.
 *
 * @package    MyAgilePrivacy
 * @subpackage MyAgilePrivacy/includes
 */

final class MAP_Consent_State {

	const MAP_TRIES = 10;

	private static $cache = array();

	private static $failed = array();

	private static $page_failed = array();

	private static function blog()
	{
		return function_exists( 'get_current_blog_id' ) ? (int) get_current_blog_id() : 0;
	}

	private static function read_failed()
	{
		$b = self::blog();

		self::$failed[ $b ] = isset( self::$failed[ $b ] ) ? self::$failed[ $b ] + 1 : 1;

		return null;
	}

	private static function failures()
	{
		$b = self::blog();

		return isset( self::$failed[ $b ] ) ? self::$failed[ $b ] : 0;
	}

	// canonical form of an int or of an already canonical string, '' otherwise
	private static function strict( $g )
	{
		if( is_int( $g ) ) return MAP_Consent_Cookie::norm_gen( $g );

		return ( is_string( $g ) && MAP_Consent_Cookie::norm_gen( $g ) === $g ) ? $g : '';
	}

	// true when this build may switch the mode
	public static function auto_on()
	{
		return defined( 'MAP_CONSENT_AUTO_ON' ) && true === MAP_CONSENT_AUTO_ON;
	}

	public static function gen_of_settings( $settings )
	{
		if( !is_array( $settings ) || !isset( $settings['cookie_reset_timestamp'] ) ) return '';

		return MAP_Consent_Cookie::norm_gen( $settings['cookie_reset_timestamp'] );
	}

	public static function gen_from_db()
	{
		global $wpdb;

		try
		{
			$raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", MAP_PLUGIN_SETTINGS_FIELD ) );
		}
		catch( Exception $e ) { return ''; }
		catch( Error $e ) { return ''; }

		if( !is_string( $raw ) ) return '';

		$settings = maybe_unserialize( $raw );

		return is_array( $settings ) ? self::gen_of_settings( $settings ) : '';
	}

	public static function option_raw( $name, $fresh = false )
	{
		global $wpdb;

		$b = self::blog();

		if( !$fresh && isset( self::$cache[ $b ] ) && array_key_exists( $name, self::$cache[ $b ] ) ) return self::$cache[ $b ][ $name ];

		try
		{
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $name ), ARRAY_N );
		}
		catch( Exception $e ) { return self::read_failed(); }
		catch( Error $e ) { return self::read_failed(); }

		// a failed read is not remembered
		if( '' !== $wpdb->last_error ) return self::read_failed();

		// an empty value is a present row
		$v = ( is_array( $row ) && isset( $row[0] ) && is_string( $row[0] ) ) ? $row[0] : null;

		self::$cache[ $b ][ $name ] = $v;

		return $v;
	}

	public static function cache_drop( $name = null )
	{
		$b = self::blog();

		if( null === $name )
		{
			unset( self::$cache[ $b ] );
		}
		elseif( isset( self::$cache[ $b ] ) )
		{
			unset( self::$cache[ $b ][ $name ] );
		}
	}

	private static function insert_ignore( $name, $value )
	{
		global $wpdb;

		try
		{
			$r = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} ( option_name, option_value, autoload ) VALUES ( %s, %s, 'no' )", $name, $value ) );
		}
		catch( Exception $e ) { $r = false; }
		catch( Error $e ) { $r = false; }

		self::cache_drop( $name );

		return ( is_int( $r ) && $r > 0 );
	}

	public static function mode_on( $gen, $fresh = false )
	{
		$g = self::strict( $gen );

		return ( '' !== $g && null !== self::option_raw( MAP_PLUGIN_CONSENT_MODE_PREFIX . $g, $fresh ) );
	}

	public static function mode_insert( $gen )
	{
		$g = self::strict( $gen );

		if( '' === $g ) return false;

		return self::insert_ignore( MAP_PLUGIN_CONSENT_MODE_PREFIX . $g, '1' );
	}

	public static function gen_max()
	{
		$raw = self::option_raw( MAP_PLUGIN_CONSENT_GEN_MAX );

		return array( 'raw' => $raw, 'gen' => ( null === $raw ) ? '' : MAP_Consent_Cookie::norm_gen( $raw ) );
	}

	public static function take_generation( $now = null )
	{
		global $wpdb;

		if( !MAP_Consent_Cookie::supported() )
		{
			$g = MAP_Consent_Cookie::norm_gen( is_int( $now ) ? $now : time() );

			return ( '' !== $g ) ? $g : false;
		}

		for( $i = 0; $i < self::MAP_TRIES; $i++ )
		{
			$cur = self::gen_from_db();
			$raw = self::option_raw( MAP_PLUGIN_CONSENT_GEN_MAX, true );
			$max = ( null === $raw ) ? $cur : MAP_Consent_Cookie::norm_gen( $raw );

			$r = max( is_int( $now ) ? $now : time(), ( '' === $cur ) ? 1 : (int) $cur + 1, ( '' === $max ) ? 1 : (int) $max + 1 );
			$g = MAP_Consent_Cookie::norm_gen( $r );

			if( '' === $g ) return false;

			if( null === $raw )
			{
				if( self::insert_ignore( MAP_PLUGIN_CONSENT_GEN_MAX, $g ) ) return $g;

				continue;
			}

			try
			{
				$n = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $g, MAP_PLUGIN_CONSENT_GEN_MAX, $raw ) );
			}
			catch( Exception $e ) { $n = false; }
			catch( Error $e ) { $n = false; }

			if( is_int( $n ) && $n > 0 )
			{
				self::cache_drop( MAP_PLUGIN_CONSENT_GEN_MAX );

				return $g;
			}
		}

		return false;
	}

	public static function upd_reset( $fresh = false )
	{
		$raw = self::option_raw( MAP_PLUGIN_CONSENT_UPD_RESET, $fresh );

		if( null === $raw || !preg_match( '/^([1-9][0-9]{0,11}):([1-9][0-9]{0,11})?:([1-9][0-9]{0,11})$/D', $raw, $m ) ) return null;

		return array( 'at' => $m[1], 'prev' => $m[2], 'gen' => $m[3] );
	}

	public static function upd_reset_insert( $at, $prev, $gen )
	{
		$a = self::strict( $at );
		$g = self::strict( $gen );

		if( '' === $a || '' === $g ) return false;

		return self::insert_ignore( MAP_PLUGIN_CONSENT_UPD_RESET, $a . ':' . MAP_Consent_Cookie::norm_gen( $prev ) . ':' . $g );
	}

	public static function page_keys( $settings )
	{
		$b = self::blog();

		unset( self::$page_failed[ $b ] );

		$gen = self::gen_of_settings( $settings );
		$n = self::failures();
		$single = self::mode_on( $gen );

		// a failed read is tried once more
		if( self::failures() > $n ) $single = self::mode_on( $gen, true );

		$lost = ( self::failures() > $n + 1 );

		$keys = array(
			'consent_cookie_v'		=> 1,
			'consent_cookie_single'	=> $single,
		);

		if( $single )
		{
			$n = self::failures();
			$mark = self::upd_reset();

			if( self::failures() > $n ) $mark = self::upd_reset( true );

			$lost = $lost || ( self::failures() > $n + 1 );

			if( is_array( $mark ) ) $keys['consent_prev_gen'] = $mark['prev'];

			// the codec the page expects from its scripts
			if( class_exists( 'MAP_Consent_Cookie' ) && defined( 'MAP_Consent_Cookie::MAP_CODEC_ID' ) && is_string( MAP_Consent_Cookie::MAP_CODEC_ID ) ) $keys['consent_codec_id'] = MAP_Consent_Cookie::MAP_CODEC_ID;
		}

		if( $lost ) self::$page_failed[ $b ] = true;

		return $keys;
	}

	// true when the last page_keys() of this blog could not read its rows
	public static function page_read_failed()
	{
		return isset( self::$page_failed[ self::blog() ] );
	}

	// the mode row of a generation, written now or already there
	private static function mode_ensure( $gen )
	{
		return self::mode_insert( $gen ) || self::mode_on( $gen, true );
	}

	// generation stored in the settings, read again from the database
	private static function set_gen( $gen )
	{
		MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_SETTINGS_FIELD );

		$settings = MyAgilePrivacy::get_option( MAP_PLUGIN_SETTINGS_FIELD, array() );

		if( !is_array( $settings ) ) $settings = array();

		$settings['cookie_reset_timestamp'] = $gen;

		MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $settings );
	}

	private static function after_reset( $touch )
	{
		if( $touch ) MyAgilePrivacy::touch_policy_revision();

		MyAgilePrivacy::flush_json_cache();
		MyAgilePrivacy::schedule_page_cache_flush();
	}

	// stored state record: raw text, generation and the one that followed it
	private static function brake_state()
	{
		$raw = self::option_raw( MAP_PLUGIN_CONSENT_BRAKE, true );
		$ok = ( null !== $raw && preg_match( '/^([1-9][0-9]{0,11}):([1-9][0-9]{0,11})?$/D', $raw, $m ) );

		return array( 'raw' => $raw, 'ok' => $ok, 'gen' => $ok ? $m[1] : '', 'next' => ( $ok && isset( $m[2] ) ) ? $m[2] : '' );
	}

	// written over the text read, so a concurrent writer wins once
	private static function brake_write( $raw, $gen, $next )
	{
		global $wpdb;

		$value = $gen . ':' . $next;

		if( null === $raw ) return self::insert_ignore( MAP_PLUGIN_CONSENT_BRAKE, $value );

		try
		{
			$n = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $value, MAP_PLUGIN_CONSENT_BRAKE, $raw ) );
		}
		catch( Exception $e ) { $n = false; }
		catch( Error $e ) { $n = false; }

		self::cache_drop( MAP_PLUGIN_CONSENT_BRAKE );

		return ( is_int( $n ) && $n > 0 );
	}

	// first settings of a new installation, with the fixed generation once its mode row is there
	public static function new_install_settings( $settings, $first )
	{
		if( !is_array( $settings ) ) $settings = array();

		if( !$first || !self::auto_on() || !MAP_Consent_Cookie::supported() ) return $settings;

		$g = MAP_Consent_Cookie::norm_gen( MAP_CONSENT_FIXED_GEN );

		if( '' !== $g && self::mode_ensure( $g ) ) $settings['cookie_reset_timestamp'] = $g;

		return $settings;
	}

	// a site that runs for the first time without the activation hook
	public static function new_install_store()
	{
		$settings = self::new_install_settings( MyAgilePrivacy::initial_settings(), true );

		if( !isset( $settings['cookie_reset_timestamp'] ) ) return;

		add_option( MAP_PLUGIN_SETTINGS_FIELD, $settings );
		wp_cache_delete( MAP_PLUGIN_SETTINGS_FIELD, 'options' );
	}

	// asked once per version until a full answer arrives
	public static function bypass_due()
	{
		if( !self::auto_on() || !MAP_Consent_Cookie::supported() ) return false;

		$raw = MyAgilePrivacy::get_option( MAP_PLUGIN_CONSENT_BYPASS, '' );
		$part = is_string( $raw ) ? explode( '|', $raw ) : array();

		if( 2 === count( $part ) && MAP_PLUGIN_VERSION === $part[0] )
		{
			$at = MyAgilePrivacy::intvalPhp8( $part[1] );

			if( 0 === $at || abs( time() - $at ) < 43200 ) return false;
		}

		MyAgilePrivacy::update_option( MAP_PLUGIN_CONSENT_BYPASS, MAP_PLUGIN_VERSION . '|' . time(), false );

		return true;
	}

	// value of a key in the answer: true, false, or null when the answer does not decide
	private static function answer_key( $answer, &$valid )
	{
		$valid = ( is_array( $answer ) && isset( $answer['success'] ) && true === $answer['success'] && isset( $answer['rconfig'] ) && is_array( $answer['rconfig'] ) );

		if( !$valid || !array_key_exists( MAP_CONSENT_BRAKE_KEY, $answer['rconfig'] ) || !is_bool( $answer['rconfig'][ MAP_CONSENT_BRAKE_KEY ] ) ) return null;

		return $answer['rconfig'][ MAP_CONSENT_BRAKE_KEY ];
	}

	/**
	 * Applies a sync answer to the stored generation; true when it asked for a generation without its mode row.
	 *
	 * @param array|null $answer the answer in hand, null when there is none
	 * @return bool
	 */
	public static function sync_apply( $answer )
	{
		$valid = false;
		$key = self::answer_key( $answer, $valid );
		$done = false;
		$failed = false;

		if( $valid && MyAgilePrivacy::get_option( MAP_PLUGIN_CONSENT_BYPASS, '' ) !== MAP_PLUGIN_VERSION . '|0' )
		{
			MyAgilePrivacy::update_option( MAP_PLUGIN_CONSENT_BYPASS, MAP_PLUGIN_VERSION . '|0', false );
		}

		if( MAP_Consent_Cookie::supported() )
		{
			try
			{
				$g = self::gen_from_db();
				$has = self::mode_on( $g, true );
				$b = self::brake_state();
				$open = ( $b['ok'] && '' === $b['next'] );
				$u = self::upd_reset( true );
				$to = '';

				// a generation written back by an older copy of the settings
				if( $open && $g !== $b['gen'] && $has ) $to = $b['gen'];
				elseif( $b['ok'] && '' !== $b['next'] && $g === $b['gen'] ) $to = $b['next'];
				elseif( !$open && is_array( $u ) && $g === $u['prev'] && $g !== $u['gen'] ) $to = $u['gen'];

				if( '' !== $to )
				{
					self::set_gen( $to );
					self::after_reset( false );

					$g = $to;
					$has = self::mode_on( $g, true );
				}

				if( true === $key && $has )
				{
					$done = true;
					$n = self::take_generation();

					if( false === $n || !self::brake_write( $b['raw'], $n, '' ) )
					{
						$failed = true;
					}
					else
					{
						self::set_gen( $n );
						self::after_reset( true );
					}
				}
				elseif( false === $key && !$has && self::auto_on() && $open )
				{
					$n = self::take_generation();

					if( false === $n || !self::mode_ensure( $n ) || !self::brake_write( $b['raw'], $b['gen'], $n ) )
					{
						$failed = true;
					}
					else
					{
						self::set_gen( $n );
						self::after_reset( false );
					}
				}
				elseif( false === $key && !$has && self::auto_on() && null === $b['raw'] && null === $u )
				{
					$n = ( '' === $g ) ? MAP_Consent_Cookie::norm_gen( MAP_CONSENT_FIXED_GEN ) : self::take_generation();

					if( !is_string( $n ) || '' === $n || !self::mode_ensure( $n ) )
					{
						$failed = true;
					}
					else
					{
						self::upd_reset_insert( time(), $g, $n );

						// the record of a concurrent request wins
						$u = self::upd_reset( true );

						if( !is_array( $u ) )
						{
							$failed = true;
						}
						else
						{
							self::set_gen( $u['gen'] );
							self::after_reset( false );
						}
					}
				}
			}
			catch( Exception $e ) { $failed = true; }
			catch( Error $e ) { $failed = true; }
		}

		if( is_bool( $key ) && !$failed && MyAgilePrivacy::get_option( MAP_PLUGIN_CONSENT_BRAKE_SEEN, '' ) !== ( $key ? 'true' : 'false' ) )
		{
			MyAgilePrivacy::update_option( MAP_PLUGIN_CONSENT_BRAKE_SEEN, $key ? 'true' : 'false', false );
		}

		return $done;
	}

	// the summary entries with the key last applied, when there is one
	public static function with_brake_echo( $entries )
	{
		$seen = MyAgilePrivacy::get_option( MAP_PLUGIN_CONSENT_BRAKE_SEEN, '' );

		if( 'true' !== $seen && 'false' !== $seen ) return $entries;

		return array( 'consent_single_brake_echo' => $seen ) + $entries;
	}

	/**
	 * Reset of the generation, in the mode of the current one; the generation, or false when none was taken.
	 *
	 * @return string|false
	 */
	public static function forced_reset()
	{
		try
		{
			$keep = self::mode_on( self::gen_from_db(), true );
			$n = self::take_generation();

			if( false === $n || ( $keep && !self::mode_ensure( $n ) ) ) return false;

			self::set_gen( $n );
			self::after_reset( true );

			return $n;
		}
		catch( Exception $e ) { return false; }
		catch( Error $e ) { return false; }
	}

	/**
	 * Reset asked by an administrator; the generation, or false when none was taken.
	 *
	 * @return string|false
	 */
	public static function admin_reset()
	{
		try
		{
			$g = self::gen_from_db();
			$b = self::brake_state();
			$open = ( $b['ok'] && '' === $b['next'] );
			$mode = !$open && ( self::mode_on( $g, true ) || ( self::auto_on() && MAP_Consent_Cookie::supported() && is_array( self::upd_reset( true ) ) ) );
			$n = self::take_generation();

			if( false === $n || ( $mode && !self::mode_ensure( $n ) ) ) return false;

			if( $open ) self::brake_write( $b['raw'], $n, '' );

			self::set_gen( $n );
			self::after_reset( true );

			return $n;
		}
		catch( Exception $e ) { return false; }
		catch( Error $e ) { return false; }
	}
}
