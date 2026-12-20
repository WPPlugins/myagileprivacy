<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

/**
 * The admin-specific functionalities
 *
 * @link       https://www.myagileprivacy.com/
 *
 * @package    MyAgilePrivacy
 * @subpackage MyAgilePrivacy/admin
 */

/**
 * The admin-specific functionalities
 *
 * @package    MyAgilePrivacy
 * @subpackage MyAgilePrivacy/admin
 * @author     https://www.myagileprivacy.com/
 */

final class MyAgilePrivacyAdmin {

	// fingerprint of the English texts of the newsletter requirements in step 4
	const MAP_PE_REQUIREMENTS_HASH = '4b210a25';

	/**
	 * Plugin Name
	 *
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * Plugin Version
	 *
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	private $sync_lock_taken = false;

	private $sync_lock_value = null;

	// locale of the last textdomain load attempt, shared by every instance
	private static $textdomain_locale = null;

	/**
	 * Constructor
	 *
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version, $plugin_obj )
	{
		$this->plugin_name = $plugin_name;
		$this->version = $version;
		$this->set_locale();
	}


	/**
	 * Custom text-domain loader.
	 * @access   private
	 */
	private function my_load_plugin_textdomain( $domain, $deprecated = false, $plugin_rel_path = false ) {

		$locale = self::plugin_textdomain_locale( $domain );

		self::$textdomain_locale = $locale;

		$mofile = $domain . '-' . $locale . '.mo';

		if( false !== $plugin_rel_path ) {
			$path = WP_PLUGIN_DIR . '/' . trim( $plugin_rel_path, '/' );
		} elseif( false !== $deprecated ) {
			_deprecated_argument( __FUNCTION__, '2.7.0' );
			$path = ABSPATH . trim( $deprecated, '/' );
		} else {
			$path = WP_PLUGIN_DIR;
		}

		$fullpath = $path . '/' . $mofile;

		//Skip loading when the .mo file is absent.
		if( !is_readable( $fullpath ) )
		{
			return false;
		}

		return load_textdomain( $domain, $fullpath );
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * @access   private
	 */
	private function set_locale()
	{
		if( self::$textdomain_locale !== null &&
			self::$textdomain_locale === self::plugin_textdomain_locale( MAP_PLUGIN_TEXTDOMAIN ) &&
			is_textdomain_loaded( MAP_PLUGIN_TEXTDOMAIN ) )
		{
			return;
		}

		$loaded = $this->my_load_plugin_textdomain(
			MAP_PLUGIN_TEXTDOMAIN,
			false,
			dirname( dirname( plugin_basename( __FILE__ ) ) ) . '/lang/'
		);
	}

	/**
	 * First loaded before the current user is known (site language): loaded again on init when the user's language differs.
	 * @access   public
	 */
	public function reload_textdomain_for_user()
	{
		$doing_ajax = function_exists( 'wp_doing_ajax' ) ? wp_doing_ajax() : ( defined( 'DOING_AJAX' ) && DOING_AJAX );

		if( ( $doing_ajax && !is_user_logged_in() ) ||
			self::$textdomain_locale === self::plugin_textdomain_locale( MAP_PLUGIN_TEXTDOMAIN ) )
		{
			return;
		}

		// reloadable (WP 6.1+): a plain unload would block the just-in-time loader for the rest of the request
		if( is_textdomain_loaded( MAP_PLUGIN_TEXTDOMAIN ) )
		{
			unload_textdomain( MAP_PLUGIN_TEXTDOMAIN, true );
		}

		$this->set_locale();
	}

	/**
	 * The locale of the last textdomain load attempt, null before the first one.
	 * @access   public
	 */
	public static function loaded_textdomain_locale()
	{
		return self::$textdomain_locale;
	}

	/**
	 * The locale the textdomain is loaded with.
	 * @access   private
	 */
	private static function plugin_textdomain_locale( $domain )
	{
		if( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '5.0', '<' ) )
		{
			if( version_compare( $GLOBALS['wp_version'], '4.7', '<' ) )
			{
				return apply_filters( 'plugin_locale', get_locale(), $domain );
			}

			return apply_filters( 'plugin_locale', is_admin() ? get_user_locale() : get_locale(), $domain );
		}

		return apply_filters( 'plugin_locale', determine_locale(), $domain );
	}

	/**
	 * f. for activating myagilepixel
	 */
	public function admin_auto_enable_cookie()
	{
		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'START admin_auto_enable_cookie' );

		if( !function_exists( 'is_plugin_active' ) )
		{
			include_once(ABSPATH . 'wp-admin/includes/plugin.php' );
		}

		if( is_plugin_active( 'myagilepixel/myagilepixel.php' ) )
		{
			$auto_activate_keys = array();

			if( defined( 'MAPX_my_agile_pixel_ga_on' ) )
			{
				$elem = array(
					'next_status'	=> 	'publish',
					'key'			=>	'my_agile_pixel_ga',
				);

				$auto_activate_keys[] = $elem;

				$elem = array(
					'next_status'	=> 	'__blocked',
					'key'			=>	'google_analytics',
				);

				$auto_activate_keys[] = $elem;
			}

			if( defined( 'MAPX_my_agile_pixel_fbq_on' ) )
			{
				$elem = array(
					'next_status'	=> 	'publish',
					'key'			=>	'my_agile_pixel_fbq',
				);

				$auto_activate_keys[] = $elem;

				$elem = array(
					'next_status'	=> 	'__blocked',
					'key'			=>	'facebook_remarketing',
				);

				$auto_activate_keys[] = $elem;
			}

			if( defined( 'MAPX_my_agile_pixel_tiktok_on' ) )
			{
				$elem = array(
					'next_status'	=> 	'publish',
					'key'			=>	'my_agile_pixel_tiktok',
				);

				$auto_activate_keys[] = $elem;

				$elem = array(
					'next_status'	=> 	'__blocked',
					'key'			=>	'tik_tok',
				);

				$auto_activate_keys[] = $elem;
			}

			//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $auto_activate_keys );

			if( count( $auto_activate_keys ) > 0 )
			{
				// Get settings
				$the_settings = MyAgilePrivacy::get_settings();

				$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

				$something_changed = false;

				foreach( $auto_activate_keys as $k => $v )
				{
					//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $v, true );

					if( $v )
					{
						$post_status_to_search = array( 'draft', 'publish', '__blocked', '__always_allowed' );

						$cc_args = array(
							'posts_per_page'   	=> 	-1,
							'post_type'        	=>	MAP_POST_TYPE_COOKIES,
							'meta_key'         	=> 	'_map_api_key',
							'meta_value'       	=> 	$v['key'],
							'post_status' 		=> 	$post_status_to_search,
						);

						//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $cc_args, true );
						$cc_query = new WP_Query( $cc_args );

						if( $cc_query->have_posts() )
						{
							foreach ( $cc_query->get_posts() as $p )
							{
								$main_post_id = $p->ID;

								$post_type = get_post_type( $main_post_id );

								//double check for strange theme / plugins
								if( $post_type == MAP_POST_TYPE_COOKIES )
								{
									$this_post_status = get_post_status( $main_post_id );

									if( is_array( $post_status_to_search ) &&
										in_array( $this_post_status, $post_status_to_search ) )
									{
										$original_post_status = $p->post_status;

										if( $original_post_status != $v['next_status'] )
										{
											//update
											$my_post = array(
												'ID'           	=> 	$main_post_id,
												'post_status'	=>	$v['next_status'],
											);

											if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $my_post );

											wp_update_post( $my_post );

											if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( "published ". print_r($v, true ) );

											update_post_meta( $main_post_id, "_map_auto_detected", 1 );

											$something_changed = true;
										}

										if( $currentAndSupportedLanguages['with_multilang'] )
										{
											//no further actions
										}
									}
								}
							}

							MyAgilePrivacy::internal_query_reset();
						}
					}
				}

				if( $something_changed )
				{
					MyAgilePrivacy::flush_json_cache();
				}
			}
		}


		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'END admin_auto_enable_cookie' );
	}


	/** f. cookie state realignment */
	public function map_reverse_pixel_cookies( $force_all_channels = false )
	{
		if( !function_exists( 'is_plugin_active' ) )
		{
			include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
		}

		$pixel_active = is_plugin_active( 'myagilepixel/myagilepixel.php' );

		if( !$force_all_channels )
		{
			$seen = MyAgilePrivacy::get_option( MAP_PLUGIN_PIXEL_SEEN, null );

			if( $pixel_active )
			{
				if( !$seen )
				{
					MyAgilePrivacy::update_option( MAP_PLUGIN_PIXEL_SEEN, 1 );
				}
			}
			else if( !$seen )
			{
				return;
			}
		}

		$channels = array(
			array( 'const' => 'MAPX_my_agile_pixel_ga_on', 'pixel_key' => 'my_agile_pixel_ga', 'std_key' => 'google_analytics' ),
			array( 'const' => 'MAPX_my_agile_pixel_fbq_on', 'pixel_key' => 'my_agile_pixel_fbq', 'std_key' => 'facebook_remarketing' ),
			array( 'const' => 'MAPX_my_agile_pixel_tiktok_on', 'pixel_key' => 'my_agile_pixel_tiktok', 'std_key' => 'tik_tok' ),
		);

		$changed = false;

		foreach( $channels as $ch )
		{
			$channel_on = ( !$force_all_channels ) && $pixel_active && defined( $ch['const'] );

			if( $channel_on )
			{
				continue;
			}

			if( $this->map_set_pixel_cookie_status( $ch['pixel_key'], 'publish', 'draft' ) )
			{
				$changed = true;

				if( $this->map_set_pixel_cookie_status( $ch['std_key'], '__blocked', 'publish' ) )
				{
					$changed = true;
				}
			}
		}

		MyAgilePrivacy::internal_query_reset();

		if( $changed )
		{
			MyAgilePrivacy::flush_json_cache();
		}
		else if( !$pixel_active && !$force_all_channels )
		{
			MyAgilePrivacy::update_option( MAP_PLUGIN_PIXEL_SEEN, 0 );
		}
	}


	/** f. set cookie post-status by api key */
	public function map_set_pixel_cookie_status( $api_key, $from_status, $to_status )
	{
		$changed = false;

		$cc_args = array(
			'posts_per_page'         => -1,
			'post_type'              => MAP_POST_TYPE_COOKIES,
			'post_status'            => $from_status,
			'meta_key'               => '_map_api_key',
			'meta_value'             => $api_key,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		);

		$cc_query = new WP_Query( $cc_args );

		if( $cc_query->have_posts() )
		{
			foreach( $cc_query->get_posts() as $p )
			{
				if( get_post_type( $p->ID ) != MAP_POST_TYPE_COOKIES )
				{
					continue;
				}

				if( get_post_status( $p->ID ) != $from_status )
				{
					continue;
				}

				$auto_detected = get_post_meta( $p->ID, '_map_auto_detected', true );

				if( intval( $auto_detected ) != 1 )
				{
					continue;
				}

				wp_update_post( array(
					'ID'          => $p->ID,
					'post_status' => $to_status,
				) );

				$changed = true;
			}
		}

		return $changed;
	}


	/** f. realignment on admin footer */
	public function map_reverse_pixel_cookies_footer()
	{
		$this->map_reverse_pixel_cookies( false );
	}


	/** f. realignment on plugin deactivation */
	public function map_on_pixel_deactivated( $plugin )
	{
		if( $plugin === 'myagilepixel/myagilepixel.php' )
		{
			$this->map_reverse_pixel_cookies( true );
		}
	}


	/*
	 * f. for clearing log file
	*/
	public function admin_clear_logfile()
	{
		//clean logfile when debugger is off
		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER == false )
		{
			if( defined( 'MAP_PLUGIN_NAME' ) )
			{
				$plugin_name = MAP_PLUGIN_NAME;
			}
			else
			{
				$plugin_name = 'my-agile-privacy';
			}

			$dirPath = WP_CONTENT_DIR . '/debug/';
			$filePath = $dirPath.$plugin_name.'.txt';

			if( is_file( $filePath ) )
			{
				wp_delete_file( $filePath );
			}
		}
	}

	/**
	 * Unset some data for polylang
	 *
	 */
	public function add_cpt_to_pll( $post_types, $is_settings )
	{
		if( $is_settings )
		{
			// hides cpt from the list of custom post types in Polylang settings
			unset( $post_types[ MAP_POST_TYPE_COOKIES ] );
			unset( $post_types[ MAP_POST_TYPE_POLICY ] );
		}
		else
		{
			// enables language and translation management
			$post_types[ MAP_POST_TYPE_COOKIES ] =  MAP_POST_TYPE_COOKIES;
			$post_types[ MAP_POST_TYPE_POLICY ] =  MAP_POST_TYPE_POLICY;
		}
		return $post_types;
	}

	/**
	 * Keeps the consent key of an entry out of the copies Polylang makes.
	 */
	public function map_pll_skip_consent_key( $metas )
	{
		return is_array( $metas ) ? array_diff( $metas, array( MAP_CUSTOM_KEY_META ) ) : $metas;
	}


	/**
	 * Stylesheets for the admin area.
	 *
	 * @access   public
	 */
	/**
	 * Tells whether the current screen belongs to the plugin.
	 *
	 * @return bool
	 */
	public static function is_map_screen()
	{
		$screen = get_current_screen();

		if( !is_object( $screen ) )
		{
			return false;
		}

		$bases = array(
			'my-agile-privacy-c_page_my-agile-privacy-c_settings',
			'my-agile-privacy-c_page_my-agile-privacy-c_backup_restore',
			'my-agile-privacy-c_page_my-agile-privacy-c_helpdesk',
			'my-agile-privacy-c_page_my-agile-privacy-c_dashboard',
			'my-agile-privacy-c_page_my-agile-privacy-c_stats',
			'my-agile-privacy-c_page_my-agile-privacy-c_ab_test',
			'my-agile-privacy-c_page_my-agile-privacy-c_optout_archive',
			'my-agile-privacy-c_page_my-agile-privacy-c_translations',
			'my-agile-privacy-c_page_my-agile-privacy-c_guided_wizard',
			'my-agile-privacy-c_page_my-agile-privacy-c_trial',
		);

		if( isset( $screen->base ) && in_array( $screen->base, $bases, true ) )
		{
			return true;
		}

		if( isset( $screen->post_type ) &&
			( $screen->post_type == MAP_POST_TYPE_COOKIES || $screen->post_type == MAP_POST_TYPE_POLICY )
		)
		{
			return true;
		}

		return false;
	}

	/**
	 * Whether a callback is defined in the plugin directory or in the WordPress core directories.
	 *
	 * @param  mixed $callback
	 * @return bool
	 */
	private static function is_own_or_core_callback( $callback )
	{
		try
		{
			if( is_array( $callback ) && 2 === count( $callback ) )
			{
				$target = is_object( $callback[0] ) ? get_class( $callback[0] ) : $callback[0];
				$ref    = new ReflectionMethod( $target, $callback[1] );
			}
			elseif( is_object( $callback ) && !( $callback instanceof Closure ) && method_exists( $callback, '__invoke' ) )
			{
				$ref = new ReflectionMethod( $callback, '__invoke' );
			}
			elseif( is_string( $callback ) && false !== strpos( $callback, '::' ) )
			{
				$callback_parts = explode( '::', $callback, 2 );
				$ref = new ReflectionMethod( $callback_parts[0], $callback_parts[1] );
			}
			elseif( is_string( $callback ) || $callback instanceof Closure )
			{
				$ref = new ReflectionFunction( $callback );
			}
			else
			{
				return true;
			}

			$file = (string) $ref->getFileName();
		}
		catch( Exception $e )
		{
			return true;
		}

		if( '' === $file )
		{
			return true;
		}

		$file = wp_normalize_path( $file );

		if( 0 === strpos( $file, wp_normalize_path( ABSPATH.'wp-admin' ) ) ||
			0 === strpos( $file, wp_normalize_path( ABSPATH.'wp-includes' ) )
		)
		{
			return true;
		}

		$own = array( MAP_PLUGIN_SLUG, 'myagilepixel' );

		foreach( $own as $slug )
		{
			if( false !== strpos( $file, '/'.$slug ) )
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Keeps unrelated notices out of the plugin screens.
	 *
	 */
	public function hide_foreign_notices()
	{
		if( !self::is_map_screen() )
		{
			return;
		}

		global $wp_filter;

		$hooks = array( 'admin_notices', 'all_admin_notices' );

		foreach( $hooks as $hook )
		{
			if( !isset( $wp_filter[ $hook ] ) )
			{
				continue;
			}

			if( is_object( $wp_filter[ $hook ] ) && isset( $wp_filter[ $hook ]->callbacks ) && is_array( $wp_filter[ $hook ]->callbacks ) )
			{
				$hook_callbacks = $wp_filter[ $hook ]->callbacks;
			}
			elseif( is_array( $wp_filter[ $hook ] ) )
			{
				$hook_callbacks = $wp_filter[ $hook ];
			}
			else
			{
				continue;
			}

			$to_remove = array();

			foreach( $hook_callbacks as $priority => $callbacks )
			{
				foreach( $callbacks as $callback )
				{
					if( !isset( $callback['function'] ) || self::is_own_or_core_callback( $callback['function'] ) )
					{
						continue;
					}

					$to_remove[] = array( $callback['function'], $priority );
				}
			}

			foreach( $to_remove as $item )
			{
				remove_action( $hook, $item[0], $item[1] );
			}
		}
	}

	public function enqueue_styles()
	{
		wp_enqueue_style( 'map-notices', plugin_dir_url( __FILE__ ) ."css/map-notices.css", array(),$this->version, 'all' );

		if( MyAgilePrivacy::map_can_edit() )
		{
			wp_enqueue_style( 'map-adminbar', plugin_dir_url( __FILE__ ) ."css/map-adminbar.css", array(),$this->version, 'all' );
		}

		$do_load = false;

		if( self::is_map_screen() )
		{
			$do_load = true;
		}

		if( $do_load )
		{
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_style( 'admin-myagileprivacy', plugin_dir_url( __FILE__ ) ."css/my-agile-privacy-admin.css", array(),$this->version, 'all' );
			wp_enqueue_style( $this->plugin_name.'-bootstrap', plugin_dir_url( __FILE__ ) ."css/bootstrap.min.css", array(),$this->version, 'all' );
			wp_enqueue_style( $this->plugin_name.'-fawesome', plugin_dir_url( __FILE__ ) ."css/f-awesome-all.css", array(),$this->version, 'all' );
			wp_enqueue_style( $this->plugin_name.'-animate', plugin_dir_url( __FILE__ ) ."css/animate.min.css", array(),$this->version, 'all' );
			wp_enqueue_style( $this->plugin_name.'-prism', plugin_dir_url( __FILE__ ) ."css/prism.css", array(),$this->version, 'all' );
			wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) ."css/preview.css", array(),$this->version, 'all' );
		}

	}

	/**
	 * Js for the admin area.
	 *
	 */
	public function enqueue_scripts()
	{
		$do_load = false;

		if( self::is_map_screen() )
		{
			$do_load = true;
		}

		if( $do_load )
		{
			wp_enqueue_script( $this->plugin_name.'-prism', plugin_dir_url( __FILE__ ) . 'js/prism.js', array( 'jquery'), $this->version, false );
			wp_enqueue_script( $this->plugin_name.'-popper', plugin_dir_url( __FILE__ ) . 'js/popper.min.js', array( 'jquery' ), $this->version, false );
			wp_enqueue_script( $this->plugin_name.'-bootstrap', plugin_dir_url( __FILE__ ) . 'js/bootstrap.bundle.min.js', array( 'jquery' ), $this->version, false );
			wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/my-agile-privacy-admin.js', array( 'jquery' ,'wp-color-picker' ), $this->version, false );
			self::map_banner_image_assets( $this->plugin_name, $this->version );

			wp_localize_script( $this->plugin_name, 'map_ajax',
				array(
					'ajax_url' 						=> admin_url( 'admin-ajax.php' ),
					'security' 						=> wp_create_nonce( 'check_license_status' ),
					// localized scalars arrive as strings: compare them with == in JS
					'trial_security' 				=> wp_create_nonce( 'map_request_trial' ),
					'trial_b_security' 				=> wp_create_nonce( 'map_request_trial_b' ),
			) );

			// the outcome texts belong to the catalog, not to the JavaScript
			wp_localize_script( $this->plugin_name, 'map_trial_i18n',
				array(
					'invalid'     => __( 'Please fill in your name and a valid email address.', 'MAP_txt' ),
					'sent'        => __( 'Done. We have sent a confirmation link to %s: open it to start the trial.', 'MAP_txt' ),
					'refused'     => __( 'We cannot start a trial for this site.', 'MAP_txt' ),
					'pending'     => __( 'A request is already waiting for confirmation. Check your inbox.', 'MAP_txt' ),
					'unreachable' => __( 'We could not reach the server. Please try again in a few minutes.', 'MAP_txt' ),
					'granted'     => __( 'Done. The paid features are on for this site: the page is reloading.', 'MAP_txt' ),
					'no_site'     => __( 'This site is not connected to your license yet. Save your settings first, then ask again.', 'MAP_txt' ),
					'no_licence'  => __( 'Enter your license code first.', 'MAP_txt' ),
					'site_used'   => __( 'This site has already had its trial, and it cannot be reopened.', 'MAP_txt' ),
					'family_used' => __( 'This site has already had its trial, and it cannot be reopened.', 'MAP_txt' ),
					'cap_reached' => __( 'Your license has used all of its trials. Contact us to try the paid features on another site.', 'MAP_txt' ),
					'reseller'    => __( 'Your license was sold to you by a reseller: ask them for the trial.', 'MAP_txt' ),
			) );
		}
	}

	//conditionally reconfig tinymce
	public function map_tinymce_config( $init )
	{
		$do_load = false;

		global $typenow;
		if( $typenow &&
			( $typenow == MAP_POST_TYPE_COOKIES || $typenow == MAP_POST_TYPE_POLICY )
		)
		{
			$do_load = true;
		}

		if( is_admin() && $do_load )
		{
			$init['wpautop'] = false;
		}

		return $init;
	}


	/**
	* Function for calling remote sync via cronjob
	 * @access   public
	*/
	public function do_cron_sync_install_counter()
	{
		$rconfig = MyAgilePrivacy::get_rconfig();

		if( is_array( $rconfig ) &&
			isset( $rconfig['disable_install_counter'] ) &&
			$rconfig['disable_install_counter'] == 1 )
		{
			return;
		}

		$data = $this->js_get_plugin_stats();

		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $data );

		if( $data && isset( $data ) )
		{
			MyAgilePrivacy::update_option( MAP_PLUGIN_STATS, $data );
		}
	}


	/**
	* Function for calling remote sync via cronjob
	 * @access   public
	*/
	public function do_cron_sync()
	{
		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'do_cron_sync start' );

		MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );

		$this->triggered_do_cron_sync();

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'do_cron_sync end' );

		return true;
	}


	/**
	* Sync of the texts booked by a save of the Personal Data Policy.
	*/
	public function refresh_policy_texts( $again = false )
	{
		global $locale;

		$sync_locale = $locale;
		$result = null;

		try
		{
			$result = $this->sync_cookies_and_fixed_texts( true );
		}
		catch( Exception $e )
		{
			$this->end_policy_texts_refresh( $sync_locale, $e );
		}
		catch( Error $e )
		{
			$this->end_policy_texts_refresh( $sync_locale, $e );
		}

		// another sync holds the lock: one more try
		if( 'busy' === $result && true !== $again &&
			false === wp_next_scheduled( 'map_refresh_policy_texts' ) && false === wp_next_scheduled( 'map_refresh_policy_texts_again' ) )
		{
			wp_schedule_single_event( time() + 60, 'map_refresh_policy_texts_again' );
		}

		return $result;
	}

	/**
	* Second and last try of the sync booked by a save of the Personal Data Policy.
	*/
	public function refresh_policy_texts_again()
	{
		return $this->refresh_policy_texts( true );
	}

	/**
	* Leaves the state as it was after a failed sync of the texts, without touching the flags of the regular sync.
	*/
	private function end_policy_texts_refresh( $sync_locale, $e )
	{
		global $locale;

		$locale = $sync_locale;

		MyAgilePrivacy::$doing_internal_write = false;

		$this->release_sync_lock();

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'texts refresh error: ' . get_class( $e ) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() );
	}


	/**
	* Function for calling remote sync via cronjob (triggered via wp_footer hook and do_cron_sync)
	*/
	public function triggered_do_cron_sync()
	{
		global $locale;

		$sync_locale = $locale;

		try
		{
			return $this->run_cron_sync();
		}
		catch( Exception $e )
		{
			$this->recover_failed_sync( $sync_locale, $e );
		}
		catch( Error $e )
		{
			$this->recover_failed_sync( $sync_locale, $e );
		}

		return null;
	}


	/**
	* sanitize_textarea_field(), with the WordPress 4.7 body where the function is missing.
	*/
	private function sanitize_textarea_value( $str )
	{
		if( function_exists( 'sanitize_textarea_field' ) )
		{
			return sanitize_textarea_field( $str );
		}

		$filtered = wp_check_invalid_utf8( $str );

		if( strpos( $filtered, '<' ) !== false )
		{
			$filtered = wp_pre_kses_less_than( $filtered );
			$filtered = wp_strip_all_tags( $filtered, false );
			$filtered = str_replace( "<\n", "&lt;\n", $filtered );
		}

		$filtered = trim( $filtered );

		$found = false;

		while( preg_match( '/%[a-f0-9]{2}/i', $filtered, $match ) )
		{
			$filtered = str_replace( $match[0], '', $filtered );
			$found = true;
		}

		if( $found )
		{
			$filtered = trim( preg_replace( '/ +/', ' ', $filtered ) );
		}

		return apply_filters( 'sanitize_textarea_field', $filtered, $str );
	}


	/**
	* Leaves the sync state consistent after an unexpected error.
	*/
	private function recover_failed_sync( $sync_locale, $e )
	{
		global $locale;

		$locale = $sync_locale;

		if( MyAgilePrivacy::get_option( MAP_PLUGIN_DO_SYNC_NOW, 0 ) )
		{
			MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 0 );
			MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_LAST_EXECUTION, time() );

			set_transient( 'map_sync_pause', 1, HOUR_IN_SECONDS );

			MyAgilePrivacy::$doing_internal_write = false;
		}

		$this->release_sync_lock();

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'sync error: ' . get_class( $e ) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() );
	}

	/**
	* Whether the last sync is older than the expected interval.
	*/
	private function is_sync_stale( $last_execution, $now )
	{
		return !$last_execution || $now - (int) $last_execution > 82800;
	}

	/**
	* Takes the sync lock; false when another request holds it.
	*/
	private function take_sync_lock()
	{
		global $wpdb;

		if( $this->sync_lock_taken )
		{
			return true;
		}

		if( defined( 'MAP_DEV_MODE' ) && MAP_DEV_MODE )
		{
			$this->sync_lock_taken = true;
			return true;
		}

		$now = time();

		// the time of the take, made unique so that the release only removes this request's lock
		$lock_value = sprintf( '%d.%06d', $now, mt_rand( 0, 999999 ) );

		$affected = $wpdb->query( $wpdb->prepare(
			"INSERT IGNORE INTO {$wpdb->options} ( option_name, option_value, autoload ) VALUES ( %s, %s, 'no' )",
			MAP_PLUGIN_SYNC_LOCK,
			$lock_value
		) );

		if( !$affected )
		{
			$held_since = $wpdb->get_var( $wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
				MAP_PLUGIN_SYNC_LOCK
			) );

			if( $held_since === null ||
				( is_numeric( $held_since ) && $now - (int) $held_since <= MAP_SYNC_LOCK_TRESHOLD ) )
			{
				return false;
			}

			// only one of the requests that found it expired wins the swap
			$affected = $wpdb->query( $wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				$lock_value,
				MAP_PLUGIN_SYNC_LOCK,
				$held_since
			) );
		}

		MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_SYNC_LOCK );

		$this->sync_lock_taken = ( $affected > 0 );
		$this->sync_lock_value = $this->sync_lock_taken ? $lock_value : null;

		return $this->sync_lock_taken;
	}

	/**
	* Releases the sync lock taken by this request.
	*/
	private function release_sync_lock()
	{
		global $wpdb;

		if( !$this->sync_lock_taken )
		{
			return;
		}

		// a lock taken over by another request after expiry is not ours to remove
		if( $this->sync_lock_value !== null )
		{
			$wpdb->query( $wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
				MAP_PLUGIN_SYNC_LOCK,
				$this->sync_lock_value
			) );

			MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_SYNC_LOCK );
		}

		$this->sync_lock_taken = false;
		$this->sync_lock_value = null;
	}


	/**
	* Body of the remote sync.
	*/
	private function run_cron_sync()
	{
		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'start triggered_do_cron_sync' );

		//Apply account preferences.
		MyAgilePrivacy::checkDoNotAskLicenseCode();

		$the_settings = MyAgilePrivacy::get_settings();
		$rconfig = MyAgilePrivacy::get_rconfig();

		$now = time();

		$MAP_DB_PATCH_2_DONE = MyAgilePrivacy::get_option( MAP_DB_PATCH_2_DONE, false );

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $MAP_DB_PATCH_2_DONE );

		if( !$MAP_DB_PATCH_2_DONE )
		{
			$patch2_status = MyAgilePrivacy::dbMigrateDbasePatch2();

			MyAgilePrivacy::update_option( MAP_DB_PATCH_2_DONE, true );

			if( $patch2_status )
			{
				MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
			}
		}

		$MAP_DB_PATCH_3_DONE = MyAgilePrivacy::get_option( MAP_DB_PATCH_3_DONE, false );

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $MAP_DB_PATCH_3_DONE );

		if( !$MAP_DB_PATCH_3_DONE )
		{
			$patch3_status = MyAgilePrivacy::dbMigrateDbasePatch3();

			MyAgilePrivacy::update_option( MAP_DB_PATCH_3_DONE, true );

			if( $patch3_status )
			{
				MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
			}
		}

		//Force a sync if the last one is older than the expected interval.
		$do_sync_now = MyAgilePrivacy::get_option( MAP_PLUGIN_DO_SYNC_NOW , 1 ) ||
			$this->is_sync_stale( MyAgilePrivacy::get_option( MAP_PLUGIN_DO_SYNC_LAST_EXECUTION, null ), $now );

		if( $do_sync_now && get_transient( 'map_sync_pause' ) )
		{
			$do_sync_now = 0;
		}

		$map_lock_busy = false;

		if( $do_sync_now && !$this->take_sync_lock() )
		{
			$do_sync_now = 0;
			$map_lock_busy = true;
		}

		// the request that held the lock may have completed the sync meanwhile
		if( $do_sync_now )
		{
			wp_cache_delete( MAP_PLUGIN_DO_SYNC_NOW, 'options' );
			wp_cache_delete( MAP_PLUGIN_DO_SYNC_LAST_EXECUTION, 'options' );
			wp_cache_delete( 'alloptions', 'options' );

			if( !MyAgilePrivacy::get_option( MAP_PLUGIN_DO_SYNC_NOW, 0 ) )
			{
				if( $this->is_sync_stale( MyAgilePrivacy::get_option( MAP_PLUGIN_DO_SYNC_LAST_EXECUTION, null ), time() ) )
				{
					if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'detected stale sync_last_execution' );

					// raised so that a failure is handled by recover_failed_sync()
					MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
				}
				else
				{
					$do_sync_now = 0;
					$this->release_sync_lock();
				}
			}
		}

		$map_cache_finished = true;

		if( $do_sync_now )
		{
			if( isset( $the_settings['pa'] ) &&
				$the_settings['pa'] == 1
				&& !( isset( $rconfig['forbid_local_js_caching'] ) && $rconfig['forbid_local_js_caching'] == 1 )
			)
			{
				$map_cache = $this->map_refresh_local_cache( $rconfig, $the_settings, $this->map_local_cache_deadline() );
				$map_cache_finished = $map_cache['finished'];

				MyAgilePrivacy::refresh_iab_vendor_count( $rconfig, $the_settings );
			}

			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'START triggered_do_cron_sync' );

			// Get settings
			$the_settings = MyAgilePrivacy::get_settings();

			$sync_result = $this->sync_cookies_and_fixed_texts( false );

			// a changed code gets its own sync: the raised flag stays
			if( $sync_result === 'license_changed' )
			{
				$this->release_sync_lock();
				return;
			}

			// reread from the database: the sync above ran long, and a save may have landed meanwhile
			wp_cache_delete( MAP_PLUGIN_SETTINGS_FIELD, 'options' );
			wp_cache_delete( 'alloptions', 'options' );

			$the_settings = MyAgilePrivacy::get_settings();

			self::map_site_manifest_mark( $map_cache_finished );

			//bof adjust last_sync data

			$this_sync_datetime_human = strtotime( "now" );

			$wp_date_format = MyAgilePrivacy::get_option( 'date_format', null );

			if( $wp_date_format )
			{
				$wp_date_format .= ' H:i:s';

				if( function_exists( 'wp_date' ) )
				{
					$this_sync_datetime_human = wp_date( $wp_date_format, $now );
				}
				else
				{
					$this_sync_datetime_human = date_i18n( $wp_date_format, $now );
				}
			}

			MyAgilePrivacy::update_scan_runtime( array( 'last_sync' => $this_sync_datetime_human ) );

			//eof adjust last_sync data

			//Transition scan mode to live.
			if( $the_settings['scan_mode'] == 'learning_mode' )
			{
				$now = time();

				$scan_runtime = MyAgilePrivacy::get_scan_runtime();

				if( $scan_runtime['learning_mode_last_active_timestamp'] === null )
				{
					MyAgilePrivacy::update_scan_runtime( array( 'learning_mode_last_active_timestamp' => $now ) );
				}
				else
				{
					$turn_to_live = false;

					if( MAP_DEV_MODE )
					{
						if( $now - (int) $scan_runtime['learning_mode_last_active_timestamp'] > 3600 )
						{
							$turn_to_live = true;
						}
					}
					else
					{
						if( $now - (int) $scan_runtime['learning_mode_last_active_timestamp'] > 604800 )
						{
							$turn_to_live = true;
						}
					}

					if( $turn_to_live )
					{
						MyAgilePrivacy::update_scan_runtime( array( 'learning_mode_last_active_timestamp' => null ) );

						// reread right before writing the settings
						wp_cache_delete( MAP_PLUGIN_SETTINGS_FIELD, 'options' );
						wp_cache_delete( 'alloptions', 'options' );

						//Transition scan mode to live.
						$the_settings = MyAgilePrivacy::get_settings();
						$the_settings['scan_mode'] = 'config_finished';

						MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $the_settings );
						$the_settings = MyAgilePrivacy::get_settings();
					}
				}
			}

			MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 0 );

			$now = time();
			MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_LAST_EXECUTION, $now );

			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'END triggered_do_cron_sync' );

			$this->do_cron_sync_install_counter();

			$this->release_sync_lock();
			MAP_Admin_Notice_Manager::instance()->remove( 'map_sync_busy' );
		}
		else
		{
			if( !$map_lock_busy )
			{
				$this->map_consume_site_manifest_pending();
			}

			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'exiting triggered_do_cron_sync' );
		}

		//MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'end triggered_do_cron_sync' );

		return $map_lock_busy ? 'busy' : null;
	}

	// Stores a content baseline for the post.
	private function map_store_textual_baseline( $post_id, $is_cookie )
	{
		if( ! $post_id || is_wp_error( $post_id ) ) return;

		$p = get_post( $post_id );
		if( ! $p ) return;

		$basis = $is_cookie ? ( $p->post_title . $p->post_content ) : $p->post_content;

		update_post_meta( $post_id, "_map_local_textual_baseline", hash( 'sha256', $basis ) );
	}

	// Stores a translations baseline for the post.
	private function map_store_translations_baseline( $post_id, $translations, $is_cookie )
	{
		if( ! $post_id || is_wp_error( $post_id ) ) return;

		$baseline = self::map_translations_hashes( $translations, $is_cookie );

		$json = json_encode( $baseline );
		if( ! is_string( $json ) ) return;

		update_post_meta( $post_id, "_map_translations_baseline", wp_slash( $json ) );
	}

	// Hashes of the received translations, by language.
	private static function map_translations_hashes( $translations, $is_cookie )
	{
		$baseline = array();

		if( is_array( $translations ) )
		{
			foreach( $translations as $lang_key => $trans_item )
			{
				if( ! is_array( $trans_item ) ) continue;

				$name = ( isset( $trans_item['name'] ) && is_string( $trans_item['name'] ) ) ? wp_unslash( $trans_item['name'] ) : '';
				$text = ( isset( $trans_item['text'] ) && is_string( $trans_item['text'] ) ) ? wp_unslash( $trans_item['text'] ) : '';

				$basis = $is_cookie ? ( $name . $text ) : $text;

				$baseline[ $lang_key ] = hash( 'sha256', $basis );
			}
		}

		return $baseline;
	}

	// True when a synced policy text changes for its readers: another server text, other translations, or a local edit overwritten.
	private static function map_fixed_text_changes( $post_id, $v, $with_multilang )
	{
		$hash = ( isset( $v['textual_hash'] ) && is_scalar( $v['textual_hash'] ) ) ? (string) $v['textual_hash'] : '';
		$written = get_post_meta( $post_id, '_map_written_textual_hash', true );

		if( '' !== $hash && ( !is_string( $written ) || $written !== $hash ) )
		{
			return true;
		}

		if( $with_multilang && isset( $v['translations'] ) && $v['translations'] )
		{
			$raw = get_post_meta( $post_id, '_map_translations_baseline', true );
			$before = is_string( $raw ) ? json_decode( $raw, true ) : null;
			$after = self::map_translations_hashes( $v['translations'], false );

			if( !is_array( $before ) )
			{
				return true;
			}

			ksort( $before );
			ksort( $after );

			if( $before !== $after )
			{
				return true;
			}
		}

		$local = get_post_meta( $post_id, '_map_local_textual_baseline', true );
		$post = get_post( $post_id );

		return ( is_string( $local ) && '' !== $local && $post && is_string( $post->post_content ) && hash( 'sha256', $post->post_content ) !== $local );
	}

	// True when a synced policy text changes for the readers of a language it already had.
	private static function map_fixed_text_revised( $post_id, $v, $with_multilang )
	{
		$hash = ( isset( $v['textual_hash'] ) && is_scalar( $v['textual_hash'] ) ) ? (string) $v['textual_hash'] : '';
		$written = get_post_meta( $post_id, '_map_written_textual_hash', true );

		if( !is_string( $written ) || '' === $written )
		{
			$written = get_post_meta( $post_id, '_map_textual_hash', true );
		}

		if( '' !== $hash && ( !is_scalar( $written ) || (string) $written !== $hash ) )
		{
			return true;
		}

		if( $with_multilang && isset( $v['translations'] ) && $v['translations'] )
		{
			return self::map_translations_revised( $post_id, $v['translations'], false );
		}

		return false;
	}

	// True when the synced text of a service changes for the readers of a language it already had.
	private static function map_service_text_revised( $post_id, $v, $main_written, $with_multilang )
	{
		if( $main_written )
		{
			$hash = ( isset( $v['textual_hash'] ) && is_scalar( $v['textual_hash'] ) ) ? (string) $v['textual_hash'] : '';
			$seen = get_post_meta( $post_id, '_map_textual_hash', true );

			if( '' !== $hash && ( !is_scalar( $seen ) || (string) $seen !== $hash ) )
			{
				return true;
			}

			$name = ( isset( $v['name'] ) && is_scalar( $v['name'] ) ) ? wp_unslash( (string) $v['name'] ) : '';
			$stored_name = get_post_meta( $post_id, '_map_name', true );
			$title = get_post_field( 'post_title', $post_id, 'raw' );

			// the title may hold entities where the meta could not be stored
			if( ( !is_string( $stored_name ) || $stored_name !== $name ) &&
				is_string( $title ) && html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) !== html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ) )
			{
				return true;
			}
		}

		if( $with_multilang && isset( $v['translations'] ) && $v['translations'] )
		{
			return self::map_translations_revised( $post_id, $v['translations'], true );
		}

		return false;
	}

	// True when a language present before and after gets another text, or when no baseline was stored.
	private static function map_translations_revised( $post_id, $translations, $is_cookie )
	{
		$raw = get_post_meta( $post_id, '_map_translations_baseline', true );
		$before = is_string( $raw ) ? json_decode( $raw, true ) : null;

		if( !is_array( $before ) )
		{
			return true;
		}

		foreach( self::map_translations_hashes( $translations, $is_cookie ) as $lang_key => $lang_hash )
		{
			if( isset( $before[ $lang_key ] ) && $before[ $lang_key ] !== $lang_hash )
			{
				return true;
			}
		}

		return false;
	}

	// Data category keys listed for a service.
	private static function map_service_data_categories( $post_id )
	{
		$raw = get_post_meta( $post_id, '_map_data_categories', true );
		$list = is_string( $raw ) ? MyAgilePrivacy::sanitize_service_data_categories( json_decode( $raw, true ) ) : null;

		return is_array( $list ) ? $list : array();
	}

	// True when a category listed by a published service gets other names.
	private static function map_data_category_names_revised( $old_map, $new_map )
	{
		$old_map = is_array( $old_map ) ? $old_map : array();
		$new_map = is_array( $new_map ) ? $new_map : array();
		$changed = array();

		foreach( array_keys( $old_map + $new_map ) as $key )
		{
			$before = ( isset( $old_map[ $key ]['names'] ) && is_array( $old_map[ $key ]['names'] ) ) ? $old_map[ $key ]['names'] : array();
			$after = ( isset( $new_map[ $key ]['names'] ) && is_array( $new_map[ $key ]['names'] ) ) ? $new_map[ $key ]['names'] : array();

			ksort( $before );
			ksort( $after );

			if( $before !== $after )
			{
				$changed[ (string) $key ] = true;
			}
		}

		if( empty( $changed ) )
		{
			return false;
		}

		global $wpdb;

		$rows = $wpdb->get_col( $wpdb->prepare(
			"SELECT pm.meta_value FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_map_data_categories'
			 WHERE p.post_type = %s AND p.post_status = 'publish'",
			MAP_POST_TYPE_COOKIES
		) );

		foreach( (array) $rows as $raw )
		{
			$list = is_string( $raw ) ? MyAgilePrivacy::sanitize_service_data_categories( json_decode( $raw, true ) ) : null;

			if( !is_array( $list ) )
			{
				continue;
			}

			foreach( $list as $key )
			{
				if( isset( $changed[ $key ] ) )
				{
					return true;
				}
			}
		}

		return false;
	}

	// Books the clear of the page caches, moving one already booked so that it follows the texts written now.
	private static function map_book_texts_cache_flush()
	{
		if( !MyAgilePrivacy::move_page_cache_flush() )
		{
			MyAgilePrivacy::schedule_page_cache_flush();
		}
	}

	// Data categories map of the sync answer, or null when the answer does not carry a usable one.
	private static function map_data_categories_from_answer( $action_result, $cookies, &$discarded )
	{
		$discarded = array();

		if( !is_array( $action_result ) || !isset( $action_result['data_categories_map'] ) || !is_array( $cookies ) )
		{
			return null;
		}

		$map = MyAgilePrivacy::sanitize_data_categories_map( $action_result['data_categories_map'], $discarded );

		if( empty( $map ) )
		{
			return null;
		}

		foreach( $cookies as $item )
		{
			if( is_array( $item ) && isset( $item['data_categories'] ) )
			{
				return $map;
			}
		}

		return null;
	}

	// Stores the data categories of a synced service.
	private static function map_apply_data_categories( $post_id, $item, $dc_map )
	{
		if( !is_array( $dc_map ) || empty( $dc_map ) || !$post_id || is_wp_error( $post_id ) || !is_array( $item ) )
		{
			return 'skip';
		}

		if( !isset( $item['data_categories'] ) )
		{
			delete_post_meta( $post_id, '_map_data_categories' );
			return 'deleted';
		}

		$list = MyAgilePrivacy::sanitize_service_data_categories( $item['data_categories'] );

		if( null !== $list )
		{
			foreach( $list as $key )
			{
				if( !isset( $dc_map[ $key ] ) )
				{
					$list = null;
					break;
				}
			}
		}

		if( null === $list )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'data_categories discarded for remote_id ' . ( ( isset( $item['remote_id'] ) && is_scalar( $item['remote_id'] ) ) ? (string) $item['remote_id'] : '?' ) );
			return 'invalid';
		}

		$json = empty( $list ) ? '[]' : wp_json_encode( $list );

		if( !is_string( $json ) )
		{
			return 'invalid';
		}

		update_post_meta( $post_id, '_map_data_categories', wp_slash( $json ) );
		return 'written';
	}

	/**
	* Values compared before and after the sync.
	 * @access   private
	 */
	private static function map_rconfig_grants( $rconfig )
	{
		$keys = array( 'advanced_authorized', 'stats_auth', 'geo_auth', 'abtest_auth' );
		$out  = array();

		foreach( $keys as $key )
		{
			$out[ $key ] = ( is_array( $rconfig ) && isset( $rconfig[ $key ] ) && $rconfig[ $key ] === true );
		}

		return $out;
	}

	/**
	* Function for executing remote sync
	 * @access   public
	 */
	public function sync_cookies_and_fixed_texts( $bypass_cache=false, $run_dedupe=false )
	{
		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();

		// the footer sync arrives here already holding the lock
		$map_own_sync_lock = !$this->sync_lock_taken;

		if( $map_own_sync_lock && !$this->take_sync_lock() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( "HALT sync_cookies_and_fixed_texts already in progress" );
			return 'busy';
		}

		MyAgilePrivacy::settle_geo_defaults();

		MyAgilePrivacy::$doing_internal_write = true;

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( "START sync_cookies_and_fixed_texts" );

		if( function_exists( 'wp_raise_memory_limit' ) )
		{
			wp_raise_memory_limit( 'admin' );
		}

		$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

		// decided before the summary: an unusable language list leaves cookies and policies untouched
		$map_ml_guard = MyAgilePrivacy::multilang_guard_state( $currentAndSupportedLanguages );
		$map_write_posts = ( 0 === $map_ml_guard );
		if( $map_ml_guard && defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( self::map_multilang_guard_note( $currentAndSupportedLanguages, $map_ml_guard ) );

		if( isset( $the_settings['default_locale'] ) )
		{
			global $locale;

			$old_locale = $locale;
			$locale = $the_settings['default_locale'];
		}

		$urlparts = wp_parse_url( home_url() );
		$domain = ( is_array( $urlparts ) && isset( $urlparts['host'] ) ) ? $urlparts['host'] : '';

		// a discarded answer is asked again in full by the sync that writes the posts
		$bypass_cache_check = MAP_Consent_State::bypass_due() || $bypass_cache || ( $map_write_posts && !empty( $the_settings['license_valid'] ) && $this->map_sync_resume_ask() );
		if( !$bypass_cache_check && $map_write_posts )
		{
			//check for records

			$post_status_to_search = array( 'draft', 'publish', '__blocked', '__always_allowed' );

			$cc_args = array(
				'posts_per_page'   	=> 	1,
				'post_type'        	=>	MAP_POST_TYPE_COOKIES,
				'post_status' 		=> 	$post_status_to_search,
				'fields'           	=> 	'ids',
				'no_found_rows'    	=> 	true,
			);

			$cc_query = new WP_Query( $cc_args );

			if( !$cc_query->have_posts() )
			{
				$bypass_cache_check = true;
			}
		}

		$map_bypass_reason = self::map_site_manifest_bypass( $bypass_cache_check, $the_settings );

		$data_to_send = array(
			'action'				=>	'get_cookies_and_fixed_text',
			'software_key'			=>	MAP_SOFTWARE_KEY,
			'hash'					=>	$the_settings['license_code'],
			'domain'				=>	$domain,
			'locale'				=>	$locale,
			'version'				=>	MAP_PLUGIN_VERSION,
			'site_manifest_format'	=>	MAP_SITE_MANIFEST_FORMAT,
			'bypass_cache'			=>	$bypass_cache_check,
		);

		if( $map_bypass_reason )
		{
			$data_to_send['bypass_reason'] = 'site_manifest';
		}

		$data_to_send['options_summary'] = $this->get_options_summary();
		$data_to_send['server_data'] = MyAgilePrivacy::getServerFootPrint();

		if( $currentAndSupportedLanguages['with_multilang'] &&
			is_array( $currentAndSupportedLanguages['language_list_codes'] ) )
		{
			$data_to_send['languages'] = implode( ',', $currentAndSupportedLanguages['language_list_codes'] );
		}

		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $data_to_send );

		$action_result = MyAgilePrivacy::call_api( $data_to_send );

		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $action_result );

		// an answer for a replaced code is discarded
		wp_cache_delete( MAP_PLUGIN_SETTINGS_FIELD, 'options' );
		wp_cache_delete( 'alloptions', 'options' );

		$map_code_check_settings = MyAgilePrivacy::get_settings();
		$map_stored_license_code = ( isset( $map_code_check_settings['license_code'] ) && is_scalar( $map_code_check_settings['license_code'] ) ) ? (string) $map_code_check_settings['license_code'] : '';
		$map_sent_license_code = ( isset( $data_to_send['hash'] ) && is_scalar( $data_to_send['hash'] ) ) ? (string) $data_to_send['hash'] : '';
		$map_license_changed = ( $map_stored_license_code !== $map_sent_license_code );

		$rr = false;
		$pa = 0;
		$is_dm = false;

		if( $map_license_changed ||
			!$action_result ||
			!is_array( $action_result ) ||
			isset( $action_result['internal_error_message'] )
		)
		{
			$rr = false;
		}
		else
		{
			if( MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'success', false ) )
			{
				$rr = true;

				$license_valid = true;
				$grace_period = false;

				if( !( is_scalar( MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'paid_license', 0 ) ) && MyAgilePrivacy::intvalPhp8( MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'paid_license', 0 ) ) > 0 ) )
				{
					$license_user_status = 'Demo license';
					$is_dm = true;

					if( isset( $action_result['error_msg'] ) && is_string( $action_result['error_msg'] ) )
					{
						$license_valid = false;
						$license_user_status = $action_result['error_msg'];
					}
				}
				else
				{
					if( isset( $action_result['grace_period'] ) && $action_result['grace_period'] == 1 )
					{
						$license_user_status = 'Grace period - expiring soon';
						$grace_period = true;
					}
					elseif( isset( $action_result['error_msg'] ) && is_string( $action_result['error_msg'] ) )
					{
						$license_user_status = $action_result['error_msg'];
					}
					else
					{
						$license_user_status = 'License valid';
					}

					$pa = 1;
				}
			}
			else
			{
				$rr = true;
				$license_valid = false;
				$grace_period = false;
				$license_user_status = ( isset( $action_result['error_msg'] ) && is_string( $action_result['error_msg'] ) ) ? $action_result['error_msg'] : null;
			}
		}

		if( $rr )
		{
			// kept until its posts are written: a discarded answer is asked again in full
			if( MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'success', false ) && MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'valid_license', false ) ) $this->map_sync_resume_note( !$map_write_posts );
			// values before the sync, compared further down
			$map_pre_sync_pa = ( isset( $the_settings['pa'] ) ) ? $the_settings['pa'] : 0;
			$map_pre_sync_rconfig = MyAgilePrivacy::get_rconfig();
			$map_pre_sync_grants = self::map_rconfig_grants( $map_pre_sync_rconfig );

			$customer_email = ( isset( $action_result['customer_email'] ) && is_string( $action_result['customer_email'] ) ) ? $action_result['customer_email'] : null;
			$summary_text = ( isset( $action_result['summary_text'] ) && is_string( $action_result['summary_text'] ) ) ? $action_result['summary_text'] : null;
			$license_name = ( isset( $action_result['license_name'] ) && is_string( $action_result['license_name'] ) ) ? $action_result['license_name'] : '';

			$the_settings['license_user_status'] = $license_user_status;
			$the_settings['is_dm'] = $is_dm;
			$the_settings['license_valid'] = $license_valid;
			$the_settings['grace_period'] = $grace_period;
			$the_settings['customer_email'] = $customer_email;
			$the_settings['summary_text'] = $summary_text;
			$the_settings['license_name'] = $license_name;
			$the_settings['wl_b'] = ( isset( $action_result['wl_b'] ) ) ? $action_result['wl_b'] : 0;
			$the_settings['parse_config'] = ( isset( $action_result['parse_config'] ) ) ? $action_result['parse_config'] : null;
			$the_settings['parse_config_version_number'] = ( isset( $action_result['parse_config_version_number'] ) ) ? $action_result['parse_config_version_number'] : null;
			$the_settings['last_legit_sync'] = strtotime( "now" );
			$the_settings['pa'] = $pa;
			$rconfig = ( isset( $action_result['rconfig'] ) ) ? $action_result['rconfig'] : array();
			$l_allowed = ( isset( $action_result['l_allowed'] ) ) ? $action_result['l_allowed'] : array();

			// reread from the database, so a save made during the remote call is not overwritten
			wp_cache_delete( MAP_PLUGIN_SETTINGS_FIELD, 'options' );
			wp_cache_delete( 'alloptions', 'options' );

			$map_fresh_settings = MyAgilePrivacy::get_settings();

			$map_fresh_code = ( is_array( $map_fresh_settings ) && isset( $map_fresh_settings['license_code'] ) && is_scalar( $map_fresh_settings['license_code'] ) ) ? (string) $map_fresh_settings['license_code'] : '';
			$map_license_changed = ( $map_fresh_code !== $map_sent_license_code );

			if( !$map_license_changed )
			{
				MyAgilePrivacy::update_option( MAP_PLUGIN_RCONFIG, $rconfig );
				MyAgilePrivacy::update_option( MAP_PLUGIN_L_ALLOWED, $l_allowed );
			}

			if( !$map_license_changed && is_array( $map_fresh_settings ) )
			{
				$map_sync_owned_fields = array(
					'customer_email', 'grace_period', 'is_dm', 'last_legit_sync', 'license_name',
					'license_user_status', 'license_valid', 'pa', 'parse_config',
					'parse_config_version_number', 'summary_text', 'wl_b',
				);

				foreach( $map_sync_owned_fields as $map_sync_field )
				{
					if( array_key_exists( $map_sync_field, $the_settings ) )
					{
						$map_fresh_settings[ $map_sync_field ] = $the_settings[ $map_sync_field ];
					}
				}

				$the_settings = $map_fresh_settings;
			}

			if( $map_license_changed )
			{
				// the answer belongs to the previous code: nothing of it is written
				$rr = false;
				$rconfig = MyAgilePrivacy::get_rconfig();
				$the_settings = MyAgilePrivacy::get_settings();
			}
			else
			{
				MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $the_settings );
				$the_settings = MyAgilePrivacy::get_settings();

				// refresh the cached frontend config when these values changed
				$map_post_sync_grants = self::map_rconfig_grants( $rconfig );
				if( $map_pre_sync_pa != $pa || $map_pre_sync_grants !== $map_post_sync_grants )
				{
					MyAgilePrivacy::flush_json_cache();

					$map_sync_helper = new MyAgilePrivacyRegulationHelper( $the_settings );

					if( !empty( $the_settings['site_and_policy_settings']['site_features_ccpa_optout_confirmed'] ) ||
						$map_sync_helper->hasUsCapability( 'uoom', true ) || $map_sync_helper->isGppLawSelected() )
					{
						MyAgilePrivacy::schedule_page_cache_flush();
					}
				}

				if( $pa != 1 )
				{
					MyAgilePrivacy::flush_manifest_file_cache();
					self::map_drop_site_manifest();
				}
				else
				{
					self::map_store_site_manifest( $action_result );
					self::map_site_manifest_mark( null );
				}
			}
		}
		else
		{
			$license_user_status = $the_settings['license_user_status'];
			$is_dm = $the_settings['is_dm'];
			$license_valid = $the_settings['license_valid'];
			$grace_period = $the_settings['grace_period'];
			$customer_email = $the_settings['customer_email'];
			$summary_text = $the_settings['summary_text'];
			$rconfig = MyAgilePrivacy::get_rconfig();
		}

		//eof update part

		if( $rr )
		{
			$cookies = ( isset( $action_result['cookies'] ) && is_array( $action_result['cookies'] ) ) ? $action_result['cookies'] : array();
			$fixed_text = ( isset( $action_result['fixed_text'] ) && is_array( $action_result['fixed_text'] ) ) ? $action_result['fixed_text'] : array();
			$countries = ( isset( $action_result['countries'] ) && is_array( $action_result['countries'] ) ) ? array_filter( $action_result['countries'], 'is_array' ) : null;

			if( empty( $countries ) )
			{
				$countries = null;
			}

			$map_dc_discarded = array();
			$map_dc_map = self::map_data_categories_from_answer( $action_result, $cookies, $map_dc_discarded );
			$map_dc_on = ( null !== $map_dc_map );

			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER )
			{
				if( isset( $action_result['data_categories_map'] ) && !$map_dc_on ) MyAgilePrivacy::write_log( 'data_categories_map not used' );
				if( $map_dc_discarded ) MyAgilePrivacy::write_log( array( 'data_categories_map entries discarded' => $map_dc_discarded ) );
			}

			$map_texts_revised = false;

			if( $map_dc_on )
			{
				$map_dc_old = MyAgilePrivacy::get_option( MAP_PLUGIN_DATA_CATEGORIES_MAP, array() );

				MyAgilePrivacy::update_option( MAP_PLUGIN_DATA_CATEGORIES_MAP, $map_dc_map );

				if( self::map_data_category_names_revised( $map_dc_old, $map_dc_map ) )
				{
					MyAgilePrivacy::touch_policy_revision();
					$map_texts_revised = true;
				}
			}

			$sync_datetime_human = strtotime( "now" );
			$sync_datetime = time();

			$wp_date_format = MyAgilePrivacy::get_option( 'date_format', null );

			if( $wp_date_format )
			{
				$wp_date_format .= ' H:i:s';

				if( function_exists( 'wp_date' ) )
				{
					$sync_datetime_human = wp_date( $wp_date_format, $sync_datetime );
				}
				else
				{
					$sync_datetime_human = date_i18n( $wp_date_format, $sync_datetime );
				}
			}

			if( $action_result &&
				MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'success', false ) &&
				MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'valid_license', false )
			)
			{
				if( $map_write_posts )
				{
					if( $run_dedupe )
					{
						$this->map_collapse_duplicate_posts( MAP_POST_TYPE_POLICY );
						$this->map_collapse_duplicate_posts( MAP_POST_TYPE_COOKIES );
					}

					foreach( $cookies as $k => $v )
					{
						// skip malformed entries
						if( !is_array( $v ) ||
							( isset( $v['name'] ) && !is_scalar( $v['name'] ) ) ||
							( isset( $v['text'] ) && !is_scalar( $v['text'] ) ) )
						{
							continue;
						}

						if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $v );

						$post_status_to_search = array( 'publish', 'pending', 'draft', 'auto-draft', 'future', 'private', 'inherit', '__expired', '__blocked', '__always_allowed', 'trash' );

						$cc_args = array(
							'posts_per_page'   	=> 	-1,
							'post_type'        	=>	MAP_POST_TYPE_COOKIES,
							'meta_key'         	=> 	'_map_remote_id',
							'meta_value'       	=> 	$v['remote_id'],
							'post_status' 		=> 	$post_status_to_search,
						);

						$cc_query = new WP_Query( $cc_args );

						if( $cc_query->have_posts() )
						{
							foreach ( $cc_query->get_posts() as $p )
							{
								$main_post_id = $p->ID;

								$post_type = get_post_type( $main_post_id );

								//double check for strange theme / plugins
								if( $post_type == MAP_POST_TYPE_COOKIES )
								{
									$this_post_status = get_post_status( $main_post_id );

									if( is_array( $post_status_to_search ) &&
										in_array( $this_post_status, $post_status_to_search ) )
									{
										update_post_meta( $main_post_id, "_map_country_code", ( isset( $v['country_code'] ) && is_scalar( $v['country_code'] ) ) ? sanitize_key( (string) $v['country_code'] ) : '' );

										$map_dc_before = ( !$map_texts_revised && 'publish' === $this_post_status ) ? self::map_service_data_categories( $main_post_id ) : null;

										self::map_apply_data_categories( $main_post_id, $v, $map_dc_map );

										if( null !== $map_dc_before && $map_dc_before !== self::map_service_data_categories( $main_post_id ) )
										{
											MyAgilePrivacy::touch_policy_revision();
											$map_texts_revised = true;
										}

										$do_content_sync = false;
										$do_crit_metadata_sync = false;

										$allow_sync = get_post_meta( $main_post_id, '_map_allow_sync', true );

										if( $allow_sync )
										{
											$do_content_sync = true;
										}

										if( $the_settings['enable_metadata_sync'] &&
											isset( $v['forced_metadata_sync'] ) &&
											$v['forced_metadata_sync'] == 1 )
										{
											$do_crit_metadata_sync = true;
										}

										if( $do_content_sync || $do_crit_metadata_sync )
										{
											$name_key_to_read = $v[ 'name' ];
											$text_key_to_read = $v[ 'text' ];

											//update
											$my_post = array(
												'ID'           	=> 	$main_post_id,
											);

											if( $do_content_sync )
											{
												$my_post['post_title'] = $name_key_to_read;
												$my_post['post_content'] = $text_key_to_read;
											}

											$the_post_status = get_post_status( $main_post_id );

											if( $the_post_status == '__expired' )
											{
												$my_post['post_status'] = 'draft';
											}

											//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $my_post );

											$map_service_revised = ( !$map_texts_revised && 'publish' === $this_post_status && self::map_service_text_revised( $main_post_id, $v, $do_content_sync, $currentAndSupportedLanguages['with_multilang'] ) );

											$map_service_updated = wp_update_post( $my_post );

											if( $map_service_revised && $map_service_updated && !is_wp_error( $map_service_updated ) )
											{
												MyAgilePrivacy::touch_policy_revision();
												$map_texts_revised = true;
											}

											if( $do_content_sync )
											{
												$this->map_store_textual_baseline( $main_post_id, true );
											}

											update_post_meta( $main_post_id, "_map_name", $v['name'] );
											update_post_meta( $main_post_id, "_map_is_free", $v['is_free'] );
											update_post_meta( $main_post_id, "_map_is_readonly", $v['is_readonly'] );
											update_post_meta( $main_post_id, "_map_help_url", $v['help_url'] );
											update_post_meta( $main_post_id, "_map_api_key", $v['api_key'] );
											if( isset( $v['source_hash'] ) ) update_post_meta( $main_post_id, "_map_source_hash", $v['source_hash'] );
											update_post_meta( $main_post_id, "_map_textual_hash", $v['textual_hash'] );
											update_post_meta( $main_post_id, "_map_suggested_is_necessary", ( $v['is_necessary'] ) ? 'necessary' : 'not-necessary' );


											$this_post_meta = get_post_meta( $main_post_id );

											$_set_page_reload_on_user_consent = isset( $this_post_meta['_map_page_reload_on_user_consent'][0] ) ? true : false;

											if( !$_set_page_reload_on_user_consent )
											{
												update_post_meta( $main_post_id, "_map_page_reload_on_user_consent", $v['page_reload_on_user_consent'] );
											}

											update_post_meta( $main_post_id, "_map_sync_datetime_human", $sync_datetime_human );
											update_post_meta( $main_post_id, "_map_sync_datetime", $sync_datetime );

											if( $do_crit_metadata_sync )
											{
												update_post_meta( $main_post_id, "_map_is_necessary", ( $v['is_necessary'] ) ? 'necessary' : 'not-necessary' );

												update_post_meta( $main_post_id, "_map_page_reload_on_user_consent", $v['page_reload_on_user_consent'] );
											}

											if( $currentAndSupportedLanguages['with_multilang'] )
											{
												if( isset( $v['translations'] ) && $v['translations'] )
												{
													update_post_meta( $main_post_id, "_map_translations", wp_slash( json_encode( $v['translations'] ) ) );

													$this->map_store_translations_baseline( $main_post_id, $v['translations'], true );
												}
											}
										}
										else
										{
											if( get_post_status( $main_post_id ) == '__expired' )
											{
												//update
												$my_post = array(
													'ID'           	=> 	$main_post_id ,
													'post_status'	=> 'draft',
												);

												wp_update_post( $my_post );

												if( $currentAndSupportedLanguages['with_multilang'] )
												{
													if( isset( $v['translations'] ) && $v['translations'] )
													{
														update_post_meta( $main_post_id, "_map_translations", wp_slash( json_encode( $v['translations'] ) ) );

														$this->map_store_translations_baseline( $main_post_id, $v['translations'], true );
													}
												}
											}

											update_post_meta( $main_post_id, "_map_api_key", $v['api_key'] );
											update_post_meta( $main_post_id, "_map_help_url", $v['help_url'] );
											if( isset( $v['source_hash'] ) ) update_post_meta( $main_post_id, "_map_source_hash", $v['source_hash'] );
											update_post_meta( $main_post_id, "_map_textual_hash", $v['textual_hash'] );
										}
									}
								}
							}

							MyAgilePrivacy::internal_query_reset();
						}
						else
						{
							//create
							$name_key_to_read = $v[ 'name' ];
							$text_key_to_read = $v[ 'text' ];

							$meta_input = array(
								'_map_remote_id'					=>	$v['remote_id'],
								'_map_country_code'					=>	( isset( $v['country_code'] ) && is_scalar( $v['country_code'] ) ) ? sanitize_key( (string) $v['country_code'] ) : '',
								'_map_name'							=>	$v['name'],
								'_map_is_free'						=>	$v['is_free'],
								'_map_is_necessary'					=>	( $v['is_necessary'] ) ? 'necessary' : 'not-necessary',
								'_map_suggested_is_necessary'		=>	( $v['is_necessary'] ) ? 'necessary' : 'not-necessary',
								'_map_is_readonly'					=>	$v['is_readonly'],
								'_map_help_url'						=>	$v['help_url'],
								'_map_api_key'						=>	$v['api_key'],
								'_map_source_hash'					=>	isset( $v['source_hash'] ) ? $v['source_hash'] : '',
								'_map_textual_hash'					=>	$v['textual_hash'],
								'_map_allow_sync'					=>	1,
								'_map_page_reload_on_user_consent'	=>	$v['page_reload_on_user_consent'],
								'_map_sync_datetime_human'			=>	$sync_datetime_human,
								'_map_sync_datetime'				=>	$sync_datetime,
							);

							$new_post = array (
								'post_type' 		=>	MAP_POST_TYPE_COOKIES,
								'post_title' 		=>	$name_key_to_read,
								'post_content' 		=>	$text_key_to_read,
								'post_status' 		=>	'draft',
								'comment_status' 	=>	'closed',
								'ping_status' 		=>	'closed',
								'meta_input'		=>	$meta_input,
							);

							//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $new_post );

							$main_post_id = wp_insert_post( $new_post );

							self::map_apply_data_categories( $main_post_id, $v, $map_dc_map );

							$this->map_store_textual_baseline( $main_post_id, true );

							//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $main_post_id );

							if( $currentAndSupportedLanguages['with_multilang'] )
							{
								if( isset( $v['translations'] ) && $v['translations'] )
								{
									update_post_meta( $main_post_id, "_map_translations", wp_slash( json_encode( $v['translations'] ) ) );

									$this->map_store_translations_baseline( $main_post_id, $v['translations'], true );
								}
							}

						}
					}

					$map_texts_flush = false;

					foreach( $fixed_text as $k => $v )
					{
						// skip malformed entries
						if( !is_array( $v ) ||
							( isset( $v['name'] ) && !is_scalar( $v['name'] ) ) ||
							( isset( $v['text'] ) && !is_scalar( $v['text'] ) ) )
						{
							continue;
						}

						//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $v );

						$cc_args = array(
							'posts_per_page'   => 	-1,
							'post_type'        =>	MAP_POST_TYPE_POLICY,
							'meta_key'         => 	'_map_remote_id',
							'meta_value'       => 	$v['remote_id'],
							'post_status'      => 	array( 'publish', 'pending', 'draft', 'auto-draft', 'future', 'private', 'inherit', '__expired', 'trash' )
						);

						$cc_query = new WP_Query( $cc_args );

						if( $cc_query->have_posts() )
						{
							foreach ( $cc_query->get_posts() as $p )
							{
								$main_post_id = $p->ID;

								$post_type = get_post_type( $main_post_id );

								//double check for strange theme / plugins
								if( $post_type == MAP_POST_TYPE_POLICY )
								{
									$allow_sync = get_post_meta( $main_post_id, '_map_allow_sync', true );

									if( $allow_sync == 1 )
									{
										$name_key_to_read = $v[ 'name' ];
										$text_key_to_read = $v[ 'text' ];

										//update
										$my_post = array(
											'ID'           	=> 	$main_post_id ,
											'post_title'   	=> 	$name_key_to_read,
											'post_content' 	=> 	$text_key_to_read,
										);

										$the_post_status = get_post_status( $main_post_id );

										if( get_post_status( $main_post_id ) == '__expired' )
										{
											$my_post['post_status'] = 'publish';

											$the_post_status = 'publish';
										}

										//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $my_post );

										$map_doc_revised = ( !$map_texts_revised && 'publish' === $the_post_status && self::map_fixed_text_revised( $main_post_id, $v, $currentAndSupportedLanguages['with_multilang'] ) );

										if( !$map_texts_flush && self::map_fixed_text_changes( $main_post_id, $v, $currentAndSupportedLanguages['with_multilang'] ) )
										{
											$map_texts_flush = true;
											self::map_book_texts_cache_flush();
										}

										$map_updated = wp_update_post( $my_post );

										if( $map_doc_revised && $map_updated && !is_wp_error( $map_updated ) )
										{
											MyAgilePrivacy::touch_policy_revision();
											$map_texts_revised = true;
										}

										$this->map_store_textual_baseline( $main_post_id, false );

										if( $map_updated && !is_wp_error( $map_updated ) && isset( $v['textual_hash'] ) && is_scalar( $v['textual_hash'] ) && '' !== (string) $v['textual_hash'] )
										{
											update_post_meta( $main_post_id, '_map_written_textual_hash', (string) $v['textual_hash'] );
										}

										update_post_meta( $main_post_id, "_map_name", $v['name'] );
										update_post_meta( $main_post_id, "_map_is_free", $v['is_free'] );
										update_post_meta( $main_post_id, "_map_sync_datetime_human", $sync_datetime_human );
										update_post_meta( $main_post_id, "_map_sync_datetime", $sync_datetime );

										if( $currentAndSupportedLanguages['with_multilang'] )
										{
											if( isset( $v['translations'] ) && $v['translations'] )
											{
												update_post_meta( $main_post_id, "_map_translations", wp_slash( json_encode( $v['translations'] ) ) );

												$this->map_store_translations_baseline( $main_post_id, $v['translations'], false );
											}
										}
									}
									else
									{
										if( get_post_status( $main_post_id ) == '__expired' )
										{
											//update
											$my_post = array(
												'ID'           	=> 	$main_post_id ,
												'post_status'	=> 'publish',
											);

											wp_update_post( $my_post );

											if( $currentAndSupportedLanguages['with_multilang'] )
											{
												if( isset( $v['translations'] ) && $v['translations'] )
												{
													update_post_meta( $main_post_id, "_map_translations", wp_slash( json_encode( $v['translations'] ) ) );

													$this->map_store_translations_baseline( $main_post_id, $v['translations'], false );
												}
											}
										}
									}

									if( isset( $v['source_hash'] ) ) update_post_meta( $main_post_id, "_map_source_hash", $v['source_hash'] );
									update_post_meta( $main_post_id, "_map_textual_hash", $v['textual_hash'] );
								}
							}
						}
						else
						{
							//create

							$name_key_to_read = $v[ 'name' ];
							$text_key_to_read = $v[ 'text' ];

							//create
							$new_post = array (
								'post_type' 		=>	MAP_POST_TYPE_POLICY,
								'post_title' 		=>	$name_key_to_read,
								'post_content' 		=>	$text_key_to_read,
								'post_status' 		=>	'publish',
								'comment_status' 	=>	'closed',
								'ping_status' 		=>	'closed',
								'meta_input'		=>	array(
															'_map_remote_id'			=>	$v['remote_id'],
															'_map_name'					=>	$v['name'],
															'_map_is_free'				=>	$v['is_free'],
															'_map_source_hash'			=>	isset( $v['source_hash'] ) ? $v['source_hash'] : '',
															'_map_textual_hash'			=>	$v['textual_hash'],
															'_map_allow_sync'			=>	1,
															'_map_sync_datetime_human'	=>	$sync_datetime_human,
															'_map_sync_datetime'		=>	$sync_datetime,
														)
							);

							if( !$map_texts_flush )
							{
								$map_texts_flush = true;
								self::map_book_texts_cache_flush();
							}

							$main_post_id = wp_insert_post( $new_post );

							$this->map_store_textual_baseline( $main_post_id, false );

							if( $main_post_id && !is_wp_error( $main_post_id ) && isset( $v['textual_hash'] ) && is_scalar( $v['textual_hash'] ) && '' !== (string) $v['textual_hash'] )
							{
								update_post_meta( $main_post_id, '_map_written_textual_hash', (string) $v['textual_hash'] );
							}

							if( $currentAndSupportedLanguages['with_multilang'] )
							{
								if( isset( $v['translations'] ) && $v['translations'] )
								{
									update_post_meta( $main_post_id, "_map_translations", wp_slash( json_encode( $v['translations'] ) ) );

									$this->map_store_translations_baseline( $main_post_id, $v['translations'], false );
								}
							}
						}
					}
					$map_resume_added = $this->map_sync_resume_clear();
				}
			}

			if(
				!( $action_result &&
					MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'success', false ) &&
					MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'valid_license', false )
				) || !$license_valid
			)
			{
				if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'make expire' );

				//check if exists

				$post_status_to_search = array( 'publish', 'pending', 'draft', 'auto-draft', 'future', 'private', 'inherit', '__expired', '__blocked', '__always_allowed' );

				//cookies
				$cc_args = array(
					'posts_per_page'  			=> 	-1,
					'post_type'        			=>	MAP_POST_TYPE_COOKIES,
					'meta_key'         			=> 	'_map_is_free',
					'meta_value'       			=> 	0,
					'post_status' 				=> 	$post_status_to_search,
					'no_found_rows'    			=> 	true,
					'update_post_meta_cache'	=> 	false,
					'update_post_term_cache'	=> 	false,
				);

				$cc_query = new WP_Query( $cc_args );

				if( $cc_query->have_posts() )
				{
					foreach ( $cc_query->get_posts() as $p )
					{
						$main_post_id = $p->ID;

						$post_type = get_post_type( $main_post_id );

						//double check for strange theme / plugins
						if( $post_type == MAP_POST_TYPE_COOKIES )
						{
							$this_post_status = get_post_status( $main_post_id );

							if( is_array( $post_status_to_search ) &&
								in_array( $this_post_status, $post_status_to_search ) )
							{
								if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $main_post_id );

								//update
								$my_post = array(
									'ID'           	=> 	$main_post_id ,
									'post_status'	=>	'__expired',
								);

								wp_update_post( $my_post );

								if( $currentAndSupportedLanguages['with_multilang'] )
								{
									if( isset( $v['translations'] ) && $v['translations'] )
									{
										update_post_meta( $main_post_id, "_map_translations", wp_slash( json_encode( $v['translations'] ) ) );
									}
								}
							}
						}
					}

					MyAgilePrivacy::internal_query_reset();
				}

				//check if exists
				$post_status_to_search = array( 'publish', 'pending', 'draft', 'auto-draft', 'future', 'private', 'inherit', '__expired' );

				//fixed texts
				$cc_args = array(
					'posts_per_page'  	=> 	-1,
					'post_type'        	=>	MAP_POST_TYPE_POLICY,
					'meta_key'         	=> 	'_map_is_free',
					'meta_value'       	=> 	0,
					'post_status' 		=> 	$post_status_to_search,
				);

				$cc_query = new WP_Query( $cc_args );

				if( $cc_query->have_posts() )
				{
					foreach ( $cc_query->get_posts() as $p )
					{
						$main_post_id = $p->ID;

						$post_type = get_post_type( $main_post_id );

						//double check for strange theme / plugins
						if( $post_type == MAP_POST_TYPE_POLICY )
						{
							$this_post_status = get_post_status( $main_post_id );

							if( is_array( $post_status_to_search ) &&
								in_array( $this_post_status, $post_status_to_search ) )
							{
								//update
								$my_post = array(
									'ID'           	=> 	$main_post_id ,
									'post_status'	=>	'__expired',
								);

								wp_update_post( $my_post );

								if( $currentAndSupportedLanguages['with_multilang'] )
								{
									if( isset( $v['translations'] ) && $v['translations'] )
									{
										update_post_meta( $main_post_id, "_map_translations", wp_slash( json_encode( $v['translations'] ) ) );
									}
								}
							}
						}
					}

					MyAgilePrivacy::internal_query_reset();
				}
			}

			// an answer without the lists keeps the stored ones
			if( is_array( $countries ) )
			{
				MyAgilePrivacy::update_option( MAP_PLUGIN_COUNTRIES, $countries );
			}

			if( isset( $action_result['localized_countries'] ) )
			{
				MyAgilePrivacy::update_option( MAP_PLUGIN_LOCALIZED_COUNTRIES, $action_result['localized_countries'] );
			}
		}

		$map_brake_now = MAP_Consent_State::sync_apply( ( $rr && !$map_license_changed ) ? $action_result : null );
		if( !empty( $map_resume_added ) && is_array( $rconfig ) ) $rconfig['autoconsume_options'] = self::map_merge_added_cookies( isset( $rconfig['autoconsume_options'] ) ? $rconfig['autoconsume_options'] : null, $map_resume_added );
		if( isset( $rconfig ) && isset( $rconfig['autoconsume_options'] ) )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $rconfig['autoconsume_options'] );

			$autoconsume_options = is_string( $rconfig['autoconsume_options'] ) ? json_decode( $rconfig['autoconsume_options'], true ) : null;

			$rconfig['autoconsume_options'] = null;
			MyAgilePrivacy::update_option( MAP_PLUGIN_RCONFIG, $rconfig );

			if( isset( $autoconsume_options['forced'] ) )
			{
				// reached on the failed call too, and after the import loop: the array in hand is old
				wp_cache_delete( MAP_PLUGIN_SETTINGS_FIELD, 'options' );
				wp_cache_delete( 'alloptions', 'options' );

				$map_forced_fresh = MyAgilePrivacy::get_settings();

				if( is_array( $map_forced_fresh ) )
				{
					$the_settings = $map_forced_fresh;
				}

				if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $the_settings );

				if( isset( $autoconsume_options['forced']['forced_auto_update'] ) )
				{
					$the_settings['forced_auto_update'] = ( $autoconsume_options['forced']['forced_auto_update'] == 1 ) ? true : false;
					MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $the_settings );
				}

				if( isset( $autoconsume_options['forced']['enable_metadata_sync'] ) )
				{
					$the_settings['enable_metadata_sync'] = ( $autoconsume_options['forced']['enable_metadata_sync'] == 1 ) ? true : false;
					MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $the_settings );
				}

				if( isset( $autoconsume_options['forced']['learning_mode'] ) && $autoconsume_options['forced']['learning_mode'] == 1 )
				{
					$the_settings['scan_mode'] = 'learning_mode';
					MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $the_settings );
					MyAgilePrivacy::update_scan_runtime( array( 'learning_mode_last_active_timestamp' => null ) );
				}

				if( isset( $autoconsume_options['forced']['reset_consent'] ) && $autoconsume_options['forced']['reset_consent'] == 1 && !$map_brake_now )
				{
					// written from the stored values, with the caches of the pages that carry the earlier cookie names
					$timestamp = MAP_Consent_State::forced_reset();

					if( false !== $timestamp )
					{
						$the_settings['cookie_reset_timestamp'] = $timestamp;
					}
				}

				if( isset( $autoconsume_options['added_cookies'] ) && is_array( $autoconsume_options['added_cookies'] ) && $autoconsume_options['added_cookies'] )
				{
					$added_cookies = $autoconsume_options['added_cookies'];
					$added_cookies = array_filter( $added_cookies );

					if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $added_cookies );

					if( !$map_write_posts ) $this->map_sync_resume_keep_added( $added_cookies );
					if( $map_write_posts )
					{
						foreach( $added_cookies as $k => $v )
						{
							if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $v );

							//check if exists
							$post_status_to_search = array( 'draft', 'publish' );

							$cc_args = array(
								'posts_per_page'   	=> 	-1,
								'post_type'        	=>	MAP_POST_TYPE_COOKIES,
								'meta_key'         	=> 	'_map_remote_id',
								'meta_value'       	=> 	$v,
								'post_status' 		=> 	$post_status_to_search,
							);

							$cc_query = new WP_Query( $cc_args );

							if( $cc_query->have_posts() )
							{
								foreach ( $cc_query->get_posts() as $p )
								{
									$main_post_id = $p->ID;

									$post_type = get_post_type( $main_post_id );

									//double check for strange theme / plugins
									if( $post_type == MAP_POST_TYPE_COOKIES )
									{
										$this_post_status = get_post_status( $main_post_id );

										if( is_array( $post_status_to_search ) &&
											in_array( $this_post_status, $post_status_to_search ) )
										{
											//update
											$my_post = array(
												'ID'           	=> 	$main_post_id,
												'post_status'	=>	'publish',
											);

											if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $my_post );

											wp_update_post( $my_post );

											if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( "published ".$v , true );

											if( $currentAndSupportedLanguages['with_multilang'] )
											{
												//no further actions
											}
										}
									}
								}

								MyAgilePrivacy::internal_query_reset();
							}
						}
					}
				}

				if( isset( $autoconsume_options['forced']['do_empty_cache'] ) && $autoconsume_options['forced']['do_empty_cache'] == 1 )
				{
					MyAgilePrivacy::flush_manifest_file_cache();
					// Invalidate the JSON cache since cookie data has changed
					MyAgilePrivacy::flush_json_cache();
					// third-party page caches are cleared in a request of their own
					MyAgilePrivacy::schedule_page_cache_flush();
				}
			}
		}

		MyAgilePrivacy::seed_policy_revision();

		if( $map_own_sync_lock )
		{
			$this->release_sync_lock();
		}

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( "END sync_cookies_and_fixed_texts" );

		//note: any new return added to this function must reset this flag
		MyAgilePrivacy::$doing_internal_write = false;

		if( isset( $old_locale ) )
		{
			$locale = $old_locale;
		}

		MyAgilePrivacy::track_applied_cookie_domain();
		MyAgilePrivacy::track_geo_regime( true );
		return $map_license_changed ? 'license_changed' : true;
	}


	/**
	 * Removes duplicate synced posts, keeping the best original per remote id. Returns the number removed.
	 */
	private function map_collapse_duplicate_posts( $cpt )
	{
		global $wpdb;

		if( function_exists( 'set_time_limit' ) )
		{
			@set_time_limit( 0 );
		}

		$el  = 'post_' . $cpt;
		$icl = $wpdb->prefix . 'icl_translations';
		$icl_found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $icl ) ) );
		$has_wpml  = ( is_string( $icl_found ) && strtolower( $icl_found ) === strtolower( $icl ) );

		$needs_config = ( $cpt === MAP_POST_TYPE_COOKIES );
		$config_col   = '';
		if( $needs_config )
		{
			$config_col = ", ( SELECT 1 FROM {$wpdb->postmeta} mc WHERE mc.post_id = p.ID AND mc.meta_key IN ( '_map_code', '_map_raw_code', '_map_installation_type' ) AND mc.meta_value <> '' LIMIT 1 ) AS has_config";
		}

		if( $has_wpml )
		{
			$rows = $wpdb->get_results( $wpdb->prepare(
				"SELECT p.ID, p.post_status, p.post_date, pm.meta_value AS rid, t.source_language_code AS src{$config_col}
				 FROM {$wpdb->posts} p
				 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_map_remote_id' AND pm.meta_value <> ''
				 LEFT JOIN {$icl} t ON t.element_id = p.ID AND t.element_type = %s
				 WHERE p.post_type = %s", $el, $cpt ) );
		}
		else
		{
			$rows = $wpdb->get_results( $wpdb->prepare(
				"SELECT p.ID, p.post_status, p.post_date, pm.meta_value AS rid{$config_col}
				 FROM {$wpdb->posts} p
				 INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_map_remote_id' AND pm.meta_value <> ''
				 WHERE p.post_type = %s", $cpt ) );
		}

		if( !$rows || count( $rows ) < 2 )
		{
			return 0;
		}

		$delete_ids = array();
		$groups     = array();

		foreach( $rows as $r )
		{
			if( $has_wpml && $r->src !== null )
			{
				$delete_ids[] = (int) $r->ID;
				continue;
			}
			if( !isset( $groups[ $r->rid ] ) )
			{
				$groups[ $r->rid ] = array();
			}
			$groups[ $r->rid ][] = $r;
		}

		foreach( $groups as $rid => $list )
		{
			if( count( $list ) < 2 )
			{
				continue;
			}

			$keep = null;
			foreach( $list as $r )
			{
				if( $keep === null || ( $needs_config ? $this->map_cookie_is_better( $r, $keep ) : $this->map_policy_is_better( $r, $keep ) ) )
				{
					$keep = $r;
				}
			}
			foreach( $list as $r )
			{
				if( (int) $r->ID !== (int) $keep->ID )
				{
					$delete_ids[] = (int) $r->ID;
				}
			}
		}

		$delete_ids = array_values( array_unique( $delete_ids ) );
		if( empty( $delete_ids ) )
		{
			return 0;
		}

		$total = count( $delete_ids );

		foreach( array_chunk( $delete_ids, 500 ) as $ids )
		{
			$ph = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ({$ph})", $ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->term_relationships} WHERE object_id IN ({$ph})", $ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE ID IN ({$ph}) AND post_type = %s", array_merge( $ids, array( $cpt ) ) ) );
			if( $has_wpml )
			{
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$icl} WHERE element_type = %s AND element_id IN ({$ph})", array_merge( array( $el ), $ids ) ) );
			}
			foreach( $ids as $id )
			{
				wp_cache_delete( $id, 'posts' );
				wp_cache_delete( $id, 'post_meta' );
			}
		}

		// Bump the posts cache marker.
		wp_cache_set( 'last_changed', microtime(), 'posts' );

		// Final sweep of orphan WPML rows for this CPT.
		if( $has_wpml )
		{
			$wpdb->query( $wpdb->prepare(
				"DELETE FROM {$icl} WHERE element_type = %s AND element_id NOT IN ( SELECT ID FROM {$wpdb->posts} WHERE post_type = %s )",
				$el, $cpt ) );
		}

		MyAgilePrivacy::flush_json_cache();

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER )
		{
			MyAgilePrivacy::write_log( 'map_collapse_duplicate_posts (' . $cpt . '): removed ' . $total . ' duplicate/translation posts' );
		}

		return $total;
	}

	/**
	 * Chooses which duplicate policy post to keep.
	 */
	private function map_policy_is_better( $a, $b )
	{
		$ap = ( $a->post_status === 'publish' ) ? 1 : 0;
		$bp = ( $b->post_status === 'publish' ) ? 1 : 0;
		if( $ap !== $bp )
		{
			return $ap > $bp;
		}
		if( $a->post_date !== $b->post_date )
		{
			return $a->post_date > $b->post_date;
		}
		return (int) $a->ID > (int) $b->ID;
	}

	/**
	 * Chooses which duplicate cookie post to keep; prefers the user-configured copy.
	 */
	private function map_cookie_is_better( $a, $b )
	{
		$ac = ( !empty( $a->has_config ) ) ? 1 : 0;
		$bc = ( !empty( $b->has_config ) ) ? 1 : 0;
		if( $ac !== $bc )
		{
			return $ac > $bc;
		}
		$at = ( $a->post_status === 'trash' ) ? 0 : 1;
		$bt = ( $b->post_status === 'trash' ) ? 0 : 1;
		if( $at !== $bt )
		{
			return $at > $bt;
		}
		if( $a->post_date !== $b->post_date )
		{
			return $a->post_date > $b->post_date;
		}
		return (int) $a->ID > (int) $b->ID;
	}


	/**
	 * Import Cookie Callback
	 *
	 */
	public function import_admin_settings_form_callback()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( ' import_admin_settings_form_callback -> missing user permission' );
			wp_die( 'Unauthorized', '', 403 );
		}
		// Check nonce:
		check_admin_referer( 'myagileprivacy-update-' . MAP_PLUGIN_SETTINGS_FIELD );

		if( isset( $_FILES['the_imported_file'] ) &&
			$_FILES['the_imported_file']['error'] == UPLOAD_ERR_OK &&
			is_uploaded_file( $_FILES['the_imported_file']['tmp_name'] ) )
		{
			$file_content = file_get_contents( $_FILES['the_imported_file']['tmp_name'] );

			$cookies = json_decode( $file_content, true );

			if( !is_array( $cookies ) ||
				!isset( $cookies['standard'] ) || !is_array( $cookies['standard'] ) ||
				!isset( $cookies['custom'] ) || !is_array( $cookies['custom'] ) )
			{
				return false;
			}

			$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

			$map_scalar_keys = array( 'title', 'content', '_map_installation_type', '_map_code', '_map_raw_code', '_map_is_necessary', '_map_is_readonly', '_map_js_dependencies' );

			foreach( $cookies['standard'] as $k => $v )
			{
				if( !is_array( $v ) )
				{
					continue;
				}

				// skip malformed entries
				foreach( $map_scalar_keys as $map_scalar_key )
				{
					if( isset( $v[ $map_scalar_key ] ) && !is_scalar( $v[ $map_scalar_key ] ) )
					{
						continue 2;
					}
				}

				$post_status_to_search = array( 'publish', 'pending', 'draft', 'auto-draft', 'future', 'private', 'inherit' );

				$cc_args = array(
					'posts_per_page'   	=> 	-1,
					'post_type'        	=>	MAP_POST_TYPE_COOKIES,
					'meta_key'         	=> 	'_map_api_key',
					'meta_value'       	=> 	$k,
					'post_status' 		=> 	$post_status_to_search,
				);

				$cc_query = new WP_Query( $cc_args );

				if( $cc_query->have_posts() )
				{
					foreach ( $cc_query->get_posts() as $p )
					{
						$main_post_id = $p->ID;

						$post_type = get_post_type( $main_post_id );

						//double check for strange theme / plugins
						if( $post_type == MAP_POST_TYPE_COOKIES )
						{
							$this_post_status = get_post_status( $main_post_id );

							if( is_array( $post_status_to_search ) &&
								in_array( $this_post_status, $post_status_to_search ) )
							{
								$my_post = array(
									'ID'           	=> 	$main_post_id,
									'post_status'	=>	'publish',
								);

								wp_update_post( $my_post );

								//wp slash because of wp_unslash on display
								$this_map_translations = ( isset( $v['_map_translations'] ) && is_string( $v['_map_translations'] ) && $v['_map_translations'] !== '' ) ? wp_slash( $v['_map_translations'] ) : null;

								update_post_meta( $main_post_id, "_map_installation_type", MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_installation_type' ) );
								update_post_meta( $main_post_id, "_map_code", MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_code' ) );
								update_post_meta( $main_post_id, "_map_raw_code", MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_raw_code' ) );
								update_post_meta( $main_post_id, "_map_is_necessary", MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_is_necessary' ) );
								update_post_meta( $main_post_id, "_map_is_readonly", MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_is_readonly' ) );
								update_post_meta( $main_post_id, "_map_allow_sync", MyAgilePrivacy::intvalPhp8( MyAgilePrivacy::nullCoalesceArrayItem( $v,'_map_allow_sync' ) ) );
								update_post_meta( $main_post_id, "_map_auto_detected", MyAgilePrivacy::intvalPhp8( MyAgilePrivacy::nullCoalesceArrayItem( $v,'_map_auto_detected' ) ) );
								update_post_meta( $main_post_id, "_map_auto_detected_override", MyAgilePrivacy::intvalPhp8( MyAgilePrivacy::nullCoalesceArrayItem( $v,'_map_auto_detected_override' ) ) );
								update_post_meta( $main_post_id, "_map_js_dependencies", MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_js_dependencies' ) );
								update_post_meta( $main_post_id, "_map_translations", $this_map_translations );
							}
						}
					}

					MyAgilePrivacy::internal_query_reset();
				}
			}

			foreach( $cookies['custom'] as $k => $v )
			{
				if( !is_array( $v ) )
				{
					continue;
				}

				// skip malformed entries
				foreach( $map_scalar_keys as $map_scalar_key )
				{
					if( isset( $v[ $map_scalar_key ] ) && !is_scalar( $v[ $map_scalar_key ] ) )
					{
						continue 2;
					}
				}

				//wp slash because of wp_unslash on display
				$this_map_translations = ( isset( $v['_map_translations'] ) && is_string( $v['_map_translations'] ) && $v['_map_translations'] !== '' ) ? wp_slash( $v['_map_translations'] ) : null;

				$new_post = array (
					'post_type' 		=>	MAP_POST_TYPE_COOKIES,
					'post_title' 		=>	MyAgilePrivacy::nullCoalesceArrayItem( $v, 'title', '' ),
					'post_content' 		=>	MyAgilePrivacy::nullCoalesceArrayItem( $v, 'content', '' ),
					'post_status' 		=>	'publish',
					'comment_status' 	=>	'closed',
					'ping_status' 		=>	'closed',
					'meta_input'		=>	array(
												'_map_installation_type'		=>	MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_installation_type' ),
												'_map_code'						=>	MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_code' ),
												'_map_raw_code'					=>	MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_raw_code' ),
												'_map_is_necessary'				=>	MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_is_necessary' ),
												'_map_is_readonly'				=>	MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_is_readonly' ),
												'_map_allow_sync'				=>	MyAgilePrivacy::intvalPhp8( MyAgilePrivacy::nullCoalesceArrayItem( $v,'_map_allow_sync' ) ),
												'_map_auto_detected'			=>	MyAgilePrivacy::intvalPhp8( MyAgilePrivacy::nullCoalesceArrayItem( $v,'_map_auto_detected' ) ),
												'_map_auto_detected_override'	=>	MyAgilePrivacy::intvalPhp8( MyAgilePrivacy::nullCoalesceArrayItem( $v,'_map_auto_detected_override' ) ),
												'_map_js_dependencies'			=>	MyAgilePrivacy::nullCoalesceArrayItem( $v, '_map_js_dependencies' ),
												'_map_translations'				=>	$this_map_translations,
											)
				);

				$main_post_id = wp_insert_post( $new_post );
			}
		}

	    // Invalidate the JSON cache since cookie data has changed
	    MyAgilePrivacy::flush_json_cache();

		wp_safe_redirect( wp_get_referer() );
		exit;
	}


	/**
	 * Export Cookie Callback
	 *
	 */
	public function backup_admin_settings_form_callback()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'backup_admin_settings_form_callback -> missing user permission' );
			wp_die( 'Unauthorized', '', 403 );
		}

		// Check nonce:
		check_admin_referer( 'myagileprivacy-update-' . MAP_PLUGIN_SETTINGS_FIELD );

		if( function_exists( 'wp_raise_memory_limit' ) )
		{
			wp_raise_memory_limit( 'admin' );
		}

		$export_data = array(
			'standard'				=>	array(),
			'custom'				=>	array(),
			'file_format_version'	=>	MAP_EXPORT_FORMAT_VERSION,
			'map_version'			=>	MAP_PLUGIN_VERSION,
		);

		$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

		$post_status_to_search = array( 'publish' );

		$cc_args = array(
			'posts_per_page'   			=> 	-1,
			'post_type'        			=>	MAP_POST_TYPE_COOKIES,
			'post_status' 				=> 	$post_status_to_search,
			'no_found_rows'    			=> 	true,
			'update_post_meta_cache'	=> 	false,
			'update_post_term_cache'	=> 	false,
		);

		$cc_query = new WP_Query( $cc_args );

		if( $cc_query->have_posts() )
		{
			foreach ( $cc_query->get_posts() as $p )
			{
				$main_post_id = $p->ID;

				$post_type = get_post_type( $main_post_id );

				//double check for strange theme / plugins
				if( $post_type == MAP_POST_TYPE_COOKIES )
				{
					$this_post_status = get_post_status( $main_post_id );

					if( is_array( $post_status_to_search ) &&
						in_array( $this_post_status, $post_status_to_search ) )
					{
						$all_meta = get_post_meta( $main_post_id );

						$key = ( isset( $all_meta['_map_api_key'] ) && $all_meta['_map_api_key'][0]) ? $all_meta['_map_api_key'][0] : null;

						if( $key )
						{
							$this_map_translations = MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_translations' );

							$elem_to_save = array(
								'_map_installation_type'		=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_installation_type', '' ),
								'_map_code'						=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_code' ),
								'_map_raw_code'					=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_raw_code' ),
								'_map_is_necessary'				=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_is_necessary', 'not-necessary' ),
								'_map_is_readonly'				=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_is_readonly', 0 ),
								'_map_allow_sync'				=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_allow_sync', 1 ),
								'_map_auto_detected'			=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_auto_detected', 0 ),
								'_map_auto_detected_override'	=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_auto_detected_override', 0 ),
								'_map_js_dependencies'			=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_js_dependencies', 0 ),
								'_map_translations'				=>	$this_map_translations,
							);

							$export_data['standard'][ $key ] = $elem_to_save;
						}
						else
						{
							$this_map_translations = MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_translations' );

							if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $this_map_translations );

							$elem_to_save = array(
								'title'							=>	get_the_title( $main_post_id ),
								'content'						=>	get_post_field( 'post_content', $main_post_id ),
								'_map_installation_type'		=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_installation_type', '' ),
								'_map_code'						=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_code' ),
								'_map_raw_code'					=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_raw_code' ),
								'_map_is_necessary'				=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_is_necessary', 'not-necessary' ),
								'_map_is_readonly'				=>	0,
								'_map_allow_sync'				=>	0,
								'_map_auto_detected'			=>	0,
								'_map_auto_detected_override'	=>	0,
								'_map_js_dependencies'			=>	MyAgilePrivacy::nullCoalesceMetaItem( $all_meta, '_map_js_dependencies', 0 ),
								'_map_translations'				=>	$this_map_translations,
							);

							$export_data['custom'][] = $elem_to_save;
						}
					}
				}

				wp_cache_delete( $main_post_id, 'post_meta' );
			}

			MyAgilePrivacy::internal_query_reset();
		}

		$json_data = MyAgilePrivacy::jsonEncodeSafe( $export_data );

		if( !headers_sent() )
		{
			header( 'Content-disposition: attachment; filename=export.json' );
			header( 'Content-type: application/json' );
		}

		echo( $json_data );

		return;
	}

	//display scan mode in admin topbar
	public function map_adminbar_cookieshield_link()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			return;
		}

		global $wp_admin_bar;
		$the_settings = MyAgilePrivacy::get_settings();

		$cookie_shield_raw_status = 'turned_off';
		$cookie_shied_value = 'Off';

		if( isset( $the_settings['pa'] ) &&
			$the_settings['pa'] == 1 &&
			isset( $the_settings['scan_mode'] )
		)
		{
			$cookie_shield_raw_status = $the_settings['scan_mode'];
		}

		switch( $cookie_shield_raw_status )
		{
			case 'learning_mode':
				$cookie_shied_value = 'Learning Mode';
			break;

			case 'config_finished':
				$cookie_shied_value = 'Live';
			break;

			case 'turned_off':
				$cookie_shied_value = 'Off';
			break;

			default:
				$cookie_shied_value = 'Off';
			break;
		}

		$this_href = null;

		if( MyAgilePrivacy::map_can_edit() )
		{
			$this_href = admin_url( 'admin.php?page=my-agile-privacy-c_settings#cookieshield' );
		}

		$wp_admin_bar->add_menu( array(
			'id'    => 'map_cookieshield',
			'title' => '<img src="'. plugin_dir_url( __FILE__ ) . 'img/logo.png" alt="" class="map_cookieshield_logo" /> <span class="map_cookieshield_text_status">Cookie Shield: '.$cookie_shied_value.'</span>',
			'href'  => $this_href,
			'meta'  => array(
				'class' => esc_attr( $cookie_shield_raw_status )
			),
		) );

	}


	/**
	 * get options summary
	 *
	 */
	public function get_options_summary()
	{
		if( function_exists( 'wp_raise_memory_limit' ) )
		{
			wp_raise_memory_limit( 'admin' );
		}

		$rconfig = MyAgilePrivacy::get_rconfig();

		$cleaned_options = array();
		$cookies = array();
		$policies = array();

		$manifest_assoc = null;

		if( !MAP_DEV_MODE &&
			$rconfig &&
			isset( $rconfig['allow_manifest'] ) &&
			$rconfig['allow_manifest']
		)
		{
			$manifest_assoc = self::map_summary_manifest_assoc( MyAgilePrivacy::get_option( MAP_MANIFEST_ASSOC, null ) );
		}

		$current_lang = MyAgilePrivacy::get_locale();

		$php_version = null;

		if( defined( 'PHP_MAJOR_VERSION' ) && defined( 'PHP_MINOR_VERSION' ) )
		{
			$php_version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.0';
		}

		$MyAgilePrivacyRegulationHelper = new MyAgilePrivacyRegulationHelper();
		$frontend_regulation = $MyAgilePrivacyRegulationHelper->getFrontendConfig();

		$filesystem_write_access = MyAgilePrivacy::verify_filesystem_write_access();
		$zip_support = MyAgilePrivacy::verify_zip_support();
		$remote_download = MyAgilePrivacy::verify_remote_download();

		$can_install_and_activate = $filesystem_write_access && $zip_support && $remote_download &&
			MyAgilePrivacy::verify_file_mods_allowed();
		$map_langs = MyAgilePrivacy::getCurrentAndSupportedLanguages();

		$other_data = array(
			'map_version'					=>	MAP_PLUGIN_VERSION,
			'summary_version'				=>	MAP_SUMMARY_VERSION,
			'php_version'					=>	$php_version,
			'locale'						=>	$current_lang,
			'with_my_agile_pixel'			=> 	false,
			'with_woocommerce'				=>	class_exists( 'woocommerce' ),
			'my_agile_pixel_version'		=> 	null,
			'my_agile_pixel_options'		=> 	null,
			'theme_name'					=> 	null,
			'currentAndSupportedLanguages' 	=> 	$map_langs,
			'advanced_version'				=>	$this->map_summary_advanced_version(),
			'multilang_active_count'		=>	MyAgilePrivacy::multilang_active_count( $map_langs ),
			'multilang_guard'				=>	MyAgilePrivacy::multilang_guard_state( $map_langs ), 'optout_archive_extract' => ( function_exists( 'map_call_advanced_get_optout_archive_extract' ) ) ? map_call_advanced_get_optout_archive_extract() : '',
			'integrityChecks'				=>	MyAgilePrivacy::getGlobalIntegrityChecks( 'backend' ),
			'frontend_regulation'			=>	$frontend_regulation,
			'is_multisite'					=>	is_multisite(),

			'filesystem_write_access'		=>	$filesystem_write_access,
			'zip_support'					=>	$zip_support,
			'remote_download'				=>	$remote_download,
			'can_install_and_activate'		=>	$can_install_and_activate,
		);

		//bof theme calc
		$my_theme = wp_get_theme();
		if( $my_theme && is_object( $my_theme ) )
		{
			$other_data['theme_name'] = $my_theme->get( 'Name' );
		}
		//eof theme calc

		//bof
		$with_my_agile_pixel = false;

		if( !function_exists( 'is_plugin_active' ) )
		{
			include_once(ABSPATH . 'wp-admin/includes/plugin.php' );
		}

		if( is_plugin_active( 'myagilepixel/myagilepixel.php' ) )
		{
			$with_my_agile_pixel = true;

			if( defined( 'MAPX_PLUGIN_VERSION' ) )
			{
				$other_data['my_agile_pixel_version'] = MAPX_PLUGIN_VERSION;
			}

			if( defined( 'MAPX_PLUGIN_SETTINGS_FIELD' ) )
			{
				$pixel_options = MyAgilePrivacy::get_option( MAPX_PLUGIN_SETTINGS_FIELD, null );

				if( is_array( $pixel_options ) )
				{
					foreach( array( 'license_code', 'facebook_access_token', 'tiktok_access_token', 'blacklisted_ip' ) as $pixel_key )
					{
						if( array_key_exists( $pixel_key, $pixel_options ) )
						{
							$pixel_options[ $pixel_key ] = ( isset( $pixel_options[ $pixel_key ] ) ) ? '(set)' : '(not set)';
						}
					}

					$other_data['my_agile_pixel_options'] = $pixel_options;
				}
			}
		}
		$other_data['with_my_agile_pixel'] = $with_my_agile_pixel;

		//eof

		// Get settings
		$the_settings = array_merge( MyAgilePrivacy::get_settings(), MyAgilePrivacy::get_scan_runtime() );
		$do_not_send_in_clear_settings_key = MyAgilePrivacy::get_do_not_send_in_clear_settings_key();

		if( isset( $the_settings['pa'] ) &&
			MyAgilePrivacy::looseEqualsPhp8( $the_settings['pa'], 1 ) &&
			function_exists( 'map_bot_detection_on' ) &&
			map_bot_detection_on() )
		{
			$other_data['bot_diag'] = $this->get_bot_diag();
		}

		$html_scan = $this->get_html_scan_diag();

		if( $html_scan !== '' )
		{
			$other_data['html_scan'] = $html_scan;
		}

		//purge do_not_send fields

		foreach( $the_settings as $k => $v )
		{
			if( is_array( $do_not_send_in_clear_settings_key ) &&
				in_array( $k, $do_not_send_in_clear_settings_key ) )
			{
				$cleaned_options[$k] = ( isset( $v ) ) ? '(set)' : '(not set)';
			}
			elseif( 'site_and_policy_settings' === $k && is_array( $v ) )
			{
				//the identity fields are nested here
				foreach( $v as $sk => $sv )
				{
					if( is_array( $do_not_send_in_clear_settings_key ) &&
						in_array( $sk, $do_not_send_in_clear_settings_key, true ) )
					{
						$v[$sk] = ( is_scalar( $sv ) && '' !== trim( (string) $sv ) ) ? '(set)' : '(not set)';
					}
				}

				$cleaned_options[$k] = array_key_exists( 'site_type', $v ) ? array_merge( $v, array( 'site_type' => MyAgilePrivacy::sanitise_settings( 'site_type', $v['site_type'] ) ) ) : $v; if( array_key_exists( 'site_industry', $cleaned_options[$k] ) ) { $cleaned_options[$k]['site_industry'] = MyAgilePrivacy::sanitise_settings( 'site_industry', $cleaned_options[$k]['site_industry'] ); }
			}
			else
			{
				$cleaned_options[$k] = $v;
			}
		}

		//the template values repeat the identity fields
		if( isset( $other_data['integrityChecks']['template_config'] ) &&
			is_array( $other_data['integrityChecks']['template_config'] ) &&
			is_array( $do_not_send_in_clear_settings_key ) )
		{
			foreach( $other_data['integrityChecks']['template_config'] as $tk => $tv )
			{
				if( is_string( $tk ) &&
					in_array( preg_replace( '/^(shortcode_|map_)/', '', $tk ), $do_not_send_in_clear_settings_key, true ) &&
					!is_bool( $tv ) )
				{
					$other_data['integrityChecks']['template_config'][$tk] = ( is_scalar( $tv ) && '' !== trim( (string) $tv ) ) ? '(set)' : '(not set)';
				}
			}
		}

		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $cleaned_options );

		$post_status_to_search = array( 'publish', '__blocked', '__always_allowed' );

		$cc_args = array(
			'posts_per_page'   			=> 	-1,
			'post_type'        			=>	MAP_POST_TYPE_COOKIES,
			'post_status' 				=> 	$post_status_to_search,
			'no_found_rows'    			=> 	true,
			'update_post_meta_cache'	=> 	false,
			'update_post_term_cache'	=> 	false,
		);

		$cc_query = new WP_Query( $cc_args );

		//load cookies
		if( $cc_query->have_posts() )
		{
			foreach ( $cc_query->get_posts() as $p )
			{
				$main_post_id = $p->ID;

				$post_type = get_post_type( $main_post_id );

				//double check for strange theme / plugins
				if( $post_type == MAP_POST_TYPE_COOKIES )
				{
					$this_post_status = get_post_status( $main_post_id );

					if( is_array( $post_status_to_search ) &&
						in_array( $this_post_status, $post_status_to_search ) )
					{
						//retrieve all meta, also customizations (js code)
						$all_meta = get_post_meta( $main_post_id );
						$all_meta_summarized = MyAgilePrivacy::summarizeMeta( $all_meta );

						$key = MyAgilePrivacy::nullCoalesceArrayItem( $all_meta_summarized, '_map_remote_id', null );
						$map_auto_detected = MyAgilePrivacy::nullCoalesceArrayItem( $all_meta_summarized, '_map_auto_detected', false );

						if( $key )
						{
							//calc hash and check

							$do_include = false;

							if( $this_post_status == 'publish' ||
								$this_post_status == '__blocked' ||
								$this_post_status == '__always_allowed' ||
								( $this_post_status == 'draft' && $map_auto_detected == 1 ) )
							{
								$do_include = true;
							}

							if( $do_include )
							{

								if( isset( $all_meta['_map_suggested_is_necessary'] ) &&
									$all_meta['_map_suggested_is_necessary'][0] == 'necessary' &&
									isset( $all_meta['_map_is_necessary'] ) &&
									$all_meta['_map_is_necessary'][0] == 'not-necessary'
								)
								{
									$necessary_value = 'necessary';
								}
								else
								{
									$necessary_value = isset( $all_meta['_map_is_necessary'] ) ? (string)$all_meta['_map_is_necessary'][0] : null;
								}

								$item_for_hash_calculation = array(
									isset( $all_meta['_map_remote_id'] ) ? (string)$all_meta['_map_remote_id'][0] : '',
									isset( $all_meta['_map_api_key'] ) ? (string)$all_meta['_map_api_key'][0] : '',
									$necessary_value,
									isset( $all_meta['_map_is_readonly'] ) ? (string)$all_meta['_map_is_readonly'][0] : null,
								);

								//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $item_for_hash_calculation );

								$recalculated_hash = hash( 'sha256', json_encode( $item_for_hash_calculation ) );
								$recalculated_textual_hash = hash( 'sha256', $p->post_title.$p->post_content );

								//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $recalculated_hash );

								$final_item = array(
									'post_id'					=>	$main_post_id,
									'post_status'				=>	$this_post_status,
									'all_meta' 					=>	$all_meta_summarized,
									'recalculated_hash'			=>	$recalculated_hash,
									'recalculated_textual_hash'	=>	$recalculated_textual_hash,
								);

								$this_map_translations_decoded = ( isset( $all_meta["_map_translations"][0] ) ) ? wp_unslash( json_decode( $all_meta["_map_translations"][0], true ) )  : null;

								if( $this_map_translations_decoded && is_array( $this_map_translations_decoded ) )
								{
									$recalculated_translations_hash = array();

									foreach( $this_map_translations_decoded as $trans_key => $trans_item )
									{
										if( !is_array( $trans_item ) ) continue;

										$hash_lang_item = array(
											'key'	=>	$trans_key,
											'hash'	=>	hash( 'sha256', MyAgilePrivacy::nullCoalesceArrayItem( $trans_item, 'name', '' ).MyAgilePrivacy::nullCoalesceArrayItem( $trans_item, 'text', '' ) )
										);

										$recalculated_translations_hash[ $trans_key ] = $hash_lang_item;
									}

									$final_item['recalculated_translations_hash'] = $recalculated_translations_hash;
								}

								$cookies[ $key ] = $final_item;
							}
						}
						else
						{
							if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $all_meta );
						}
					}
				}

				wp_cache_delete( $main_post_id, 'post_meta' );
			}

			MyAgilePrivacy::internal_query_reset();
		}

		$post_status_to_search = array( 'publish' );

		$cc_args = array(
			'posts_per_page'   			=> 	-1,
			'post_type'        			=>	MAP_POST_TYPE_POLICY,
			'post_status' 				=> 	$post_status_to_search,
			'no_found_rows'    			=> 	true,
			'update_post_meta_cache'	=> 	false,
			'update_post_term_cache'	=> 	false,
		);

		$cc_query = new WP_Query( $cc_args );

		//load policies for any language (not stricly necessary due to synced options)
		if( $cc_query->have_posts() )
		{
			foreach ( $cc_query->get_posts() as $p )
			{
				$main_post_id = $p->ID;

				$post_type = get_post_type( $main_post_id );

				//double check for strange theme / plugins
				if( $post_type == MAP_POST_TYPE_POLICY )
				{
					$this_post_status = get_post_status( $main_post_id );

					if( is_array( $post_status_to_search ) &&
						in_array( $this_post_status, $post_status_to_search ) )
					{
						//retrieve all meta, customizations included
						$all_meta = get_post_meta( $main_post_id );

						$key = isset( $all_meta['_map_remote_id'][0] ) ? $all_meta['_map_remote_id'][0] : null;

						if( $key )
						{
							//calc hash and check

							$item_for_hash_calculation = array(
								isset( $all_meta['_map_remote_id'] ) ? (string)$all_meta['_map_remote_id'][0] : null,
								(string)$p->post_title,
							);

							$recalculated_hash = hash( 'sha256', json_encode( $item_for_hash_calculation ) );
							$recalculated_textual_hash = hash( 'sha256', $p->post_content );

							$final_item = array(
								'post_id'					=>	$main_post_id,
								'all_meta' 					=>	MyAgilePrivacy::summarizeMeta( $all_meta ),
								'recalculated_hash'			=>	$recalculated_hash,
								'recalculated_textual_hash'	=>	$recalculated_textual_hash,
							);

							$this_map_translations_decoded = ( isset( $all_meta["_map_translations"][0] ) ) ? wp_unslash( json_decode( $all_meta["_map_translations"][0], true ) )  : null;

							if( $this_map_translations_decoded && is_array( $this_map_translations_decoded ) )
							{
								$recalculated_translations_hash = array();

								foreach( $this_map_translations_decoded as $trans_key => $trans_item )
								{
									if( !is_array( $trans_item ) ) continue;

									$hash_lang_item = array(
										'key'	=>	$trans_key,
										'hash'	=>	hash( 'sha256', (string) MyAgilePrivacy::nullCoalesceArrayItem( $trans_item, 'text', '' ) )
									);

									$recalculated_translations_hash[ $trans_key ] = $hash_lang_item;
								}

								$final_item['recalculated_translations_hash'] = $recalculated_translations_hash;
							}

							$policies[ $key ] = $final_item;
						}
					}
				}

				wp_cache_delete( $main_post_id, 'post_meta' );
			}

			MyAgilePrivacy::internal_query_reset();
		}

		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $cookies );
		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $policies );

		$advanced_usage = ( function_exists( 'map_call_advanced_get_usage_facts' ) ) ? map_call_advanced_get_usage_facts() : array();

		$output = array(
			'cleaned_options' 	=>	$cleaned_options,
			'cookies'			=>	$cookies,
			'policies'			=>	$policies,
			'other_data'		=>	$other_data,
			'manifest_assoc'	=>	$manifest_assoc,
			'advanced_usage'	=>	$advanced_usage,
		);

		$output = MAP_Consent_State::with_brake_echo( array( 'site_manifest_echo' => self::get_site_manifest_echo(), 'cf_nets_echo' => $this->get_cf_nets_echo() ) ) + $output;

		$usage_extract = ( function_exists( 'map_call_advanced_get_usage_extract' ) ) ? map_call_advanced_get_usage_extract() : '';

		if( $usage_extract !== '' )
		{
			$output = array( 'usage_extract' => $usage_extract ) + $output;
		}

		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $output );

		return $output;
	}

	/**
	 * Diagnostic values; a field that cannot be read is null.
	 *
	 * @return array
	 */
	private function get_bot_diag()
	{
		$diag = array(
			'd'		=>	null,
			'dd'	=>	null,
			'mig'	=>	null,
			'migd'	=>	null,
			'bs'	=>	null,
			'seen'	=>	null,
		);

		if( !defined( 'MAP_PLUGIN_TRAFFIC_OUTCOME' ) ||
			!defined( 'MAP_PLUGIN_STATS_MIG' ) ||
			!defined( 'MAP_PLUGIN_STATS_BOT_SINCE' ) ||
			!defined( 'MAP_PLUGIN_ADV_SEEN_VERSION' ) )
		{
			return $diag;
		}

		try
		{
			$now = time();

			// all four first: each call also drops the autoloaded set
			MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_TRAFFIC_OUTCOME );
			MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_STATS_MIG );
			MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_STATS_BOT_SINCE );
			MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_ADV_SEEN_VERSION );

			$outcome = get_option( MAP_PLUGIN_TRAFFIC_OUTCOME, null );
			$mark = get_option( MAP_PLUGIN_STATS_MIG, null );
			$since = get_option( MAP_PLUGIN_STATS_BOT_SINCE, null );
			$seen = get_option( MAP_PLUGIN_ADV_SEEN_VERSION, null );

			if( is_array( $outcome ) &&
				isset( $outcome['d'], $outcome['td'] ) &&
				is_int( $outcome['d'] ) &&
				is_int( $outcome['td'] ) &&
				in_array( $outcome['d'], array( 0, 1, 2 ), true ) )
			{
				$diag['d'] = $outcome['d'];
				$diag['dd'] = self::diag_days( $now, $outcome['td'] );
			}

			if( is_array( $mark ) &&
				isset( $mark['t'], $mark['state'] ) &&
				is_string( $mark['t'] ) &&
				preg_match( '/^(\d{1,10})(\.\d{6})?$/D', $mark['t'], $m ) &&
				in_array( $mark['state'], array( 'run', 'fail' ), true ) )
			{
				$diag['mig'] = $mark['state'];
				$diag['migd'] = self::diag_days( $now, (float) $m[1] );
			}

			if( is_string( $since ) &&
				preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $since, $m ) &&
				checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) )
			{
				$diag['bs'] = $since;
			}

			if( is_string( $seen ) &&
				preg_match( '/^([0-9A-Za-z.\-]{1,32})\|(hdr|const)\|(\d{1,10})$/D', $seen, $m ) )
			{
				$diag['seen'] = $m[1];
			}
		}
		catch( Exception $e )
		{
			return $diag;
		}
		catch( Error $e )
		{
			return $diag;
		}

		return $diag;
	}

	/**
	 * Last page served without the full analysis, as one JSON string; empty when none.
	 *
	 * @return string
	 */
	private function get_html_scan_diag()
	{
		if( !defined( 'MAP_PLUGIN_HTML_SCAN_STATE' ) )
		{
			return '';
		}

		try
		{
			$diag = MyAgilePrivacy::get_html_scan_state();

			if( null === $diag )
			{
				return '';
			}

			if( time() - $diag['at'] > MAP_HTML_SCAN_STATE_TTL )
			{
				delete_option( MAP_PLUGIN_HTML_SCAN_STATE );

				return '';
			}

			$json = wp_json_encode( $diag );

			return ( is_string( $json ) ) ? $json : '';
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
	 * Whole days from a past time to now, negative for a time ahead of the clock.
	 *
	 * @param int $now
	 * @param int|float $then
	 * @return int
	 */
	private static function diag_days( $now, $then )
	{
		$days = floor( ( (float) $now - (float) $then ) / 86400 );

		return (int) max( -2147483647, min( 2147483647, $days ) );
	}

	/**
	 * Update Translation Table Callback
	 *
	 */
	public function update_translations_form_callback()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'update_translations_form_callback -> missing user permission' );
			wp_send_json_error( array( 'code' => 'forbidden' ), 403 );
		}

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();
		$the_settings_save = $the_settings;

		// Check nonce:
		check_admin_referer( 'myagileprivacy-update-' . MAP_PLUGIN_SETTINGS_FIELD );

		if( isset( $_POST['action'] ) && $_POST['action'] == 'update_translations_form' )
		{
			$submitted_translations = ( isset( $_POST['translations'] ) && is_array( $_POST['translations'] ) ) ? $_POST['translations'] : array();
			$sanitized_submitted_translations = array();

			//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $submitted_translations );

			foreach( $submitted_translations as $lang => $translations )
			{
				if( !is_array( $translations ) )
				{
					continue;
				}

				if( !isset( $sanitized_submitted_translations[ $lang ] ) ||
					!is_array( $sanitized_submitted_translations[ $lang ] ) )
				{
					$sanitized_submitted_translations[ $lang ] = array();
				}

				foreach( $translations as $key => $value )
				{
					$sanitized_submitted_translations[ $lang ][ $key ] = wp_unslash( sanitize_text_field( $value ) );
				}
			}

			//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $sanitized_submitted_translations );

			$map_fixed_translations_json = wp_json_encode( $sanitized_submitted_translations );

			if( false !== $map_fixed_translations_json )
			{
				$the_settings['fixed_translations_encoded'] = $map_fixed_translations_json;

				$the_settings = $this->map_reconciled_settings( $the_settings, array( 'fixed_translations_encoded' ) );

				MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $the_settings );
			}
		}

		$answer = array(
			'success'					=>	true,
			'post_translations' 		=> 	isset( $_POST['translations'] ) ? $_POST['translations'] : array(),
		);

	    // Invalidate the JSON cache since data has changed
	    MyAgilePrivacy::flush_json_cache();

		wp_send_json( $answer );
	}


	/**
	 * Returns the settings reread from the database, with the caller's own fields carried over.
	 *
	 * @param array $current  the array the caller holds
	 * @param array $owned    keys the caller is entitled to write
	 * @return array
	 */
	//company location and per-country geo switches, normalized for comparison
	private static function map_geo_cache_signature( $settings )
	{
		$sp = ( is_array( $settings ) && isset( $settings['site_and_policy_settings'] ) && is_array( $settings['site_and_policy_settings'] ) )
			? $settings['site_and_policy_settings']
			: array();

		$signature = array(
			'base_location' => ( isset( $sp['base_location'] ) && is_scalar( $sp['base_location'] ) ) ? (string) $sp['base_location'] : '',
		);

		foreach( array( 'geo_force_optout', 'geo_force_block' ) as $map_key )
		{
			$on = array();

			if( isset( $sp[ $map_key ] ) && is_array( $sp[ $map_key ] ) )
			{
				foreach( $sp[ $map_key ] as $iso => $flag )
				{
					if( true === $flag || 'true' === $flag || 1 === $flag || '1' === $flag )
					{
						$on[] = (string) $iso;
					}
				}
			}

			sort( $on );
			$signature[ $map_key ] = $on;
		}

		return $signature;
	}

	private function map_reconciled_settings( $current, $owned )
	{
		// the delete is what makes the reread reach the database instead of the request cache
		wp_cache_delete( MAP_PLUGIN_SETTINGS_FIELD, 'options' );
		wp_cache_delete( 'alloptions', 'options' );

		$fresh = MyAgilePrivacy::get_settings();

		if( !is_array( $fresh ) || !is_array( $current ) )
		{
			return $current;
		}

		foreach( array_unique( $owned ) as $field )
		{
			if( array_key_exists( $field, $current ) )
			{
				$fresh[ $field ] = $current[ $field ];
			}
		}

		return $fresh;
	}


	/**
	 * Update Options Callback
	 *
	 */
	public function update_admin_settings_form_callback()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'update_admin_settings_form_callback -> missing user permission' );
			wp_send_json_error( array( 'code' => 'forbidden' ), 403 );
		}

		$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

		$with_missing_fields = false;
		$action_result = null;

		$do_clear_file_cache = false;
		$do_revalidation = false;
		$do_page_cache_flush = false;

		$license_user_status = null;
		$license_valid = null;
		$grace_period = false;
		$customer_email = null;
		$summary_text = null;
		$license_name = '';

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();
		$the_settings_save = $the_settings;
		$map_ccpa_signature = self::map_ccpa_optout_signature();
		$map_gpc_variant_before = MyAgilePrivacy::gpc_mark_variant( new MyAgilePrivacyRegulationHelper( $the_settings ) );

		new MyAgilePrivacyRegulationHelper();

		// keys this callback is entitled to write, collected as they are assigned
		$map_owned_fields = array();

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $_POST );

		// Check nonce:
		check_admin_referer( 'myagileprivacy-update-' . MAP_PLUGIN_SETTINGS_FIELD );

		// check form submit
		if( isset( $_POST['action'] ) && $_POST['action'] == 'update_admin_settings_form' )
		{
			// Check nonce:
			check_admin_referer( 'myagileprivacy-update-' . MAP_PLUGIN_SETTINGS_FIELD );

			$map_locked_keys = array( 'pa', 'license_valid', 'license_user_status', 'grace_period', 'wl_b', 'summary_text', 'customer_email', 'license_name', 'missing_api_support', 'missing_api_support_timestamp', 'missing_api_support_failures_count', 'missing_api_support_failures_window_start', 'cookie_reset_timestamp' );

			// these keys keep their stored values
			if( ! function_exists( 'map_stats_enabled' ) || ! map_stats_enabled() )
			{
				$map_locked_keys[] = 'stats_enabled';
				$map_locked_keys[] = 'send_ga4_event_on_consent_change';
			}

			$map_ab_state  = function_exists( 'map_call_advanced_get_ab_state' ) ? map_call_advanced_get_ab_state() : array( 'running' => false, 'panel_url' => '' );
			$map_ab_locked = ( isset( $map_ab_state['running'] ) && $map_ab_state['running'] );

			$map_sync_busy = false;

			// appearance keys keep their stored values while a test is running
			if( $map_ab_locked )
			{
				$map_locked_keys = array_merge( $map_locked_keys, MyAgilePrivacy::get_banner_variant_keys() );
				$map_locked_keys[] = 'stats_enabled';
			}

			$map_stats_migrating = false;

			// the collection switch keeps its stored value while the stats rows are being updated
			if( !$map_ab_locked &&
				isset( $_POST['stats_enabled_field'] ) &&
				is_string( $_POST['stats_enabled_field'] ) &&
				( !empty( $the_settings['stats_enabled'] ) ) !== ( !empty( MyAgilePrivacy::sanitise_settings( 'stats_enabled', $_POST['stats_enabled_field'] ) ) ) &&
				function_exists( 'map_call_advanced_stats_migrating' ) &&
				map_call_advanced_stats_migrating() )
			{
				$map_locked_keys[] = 'stats_enabled';
				$map_stats_migrating = true;
			}

			$map_default_settings = MyAgilePrivacy::get_default_settings();

			foreach( $the_settings as $key => $value )
			{
				if( in_array( $key, $map_locked_keys, true ) )
				{
					continue;
				}

				$map_default_value = ( is_array( $map_default_settings ) && array_key_exists( $key, $map_default_settings ) ) ? $map_default_settings[ $key ] : null;

				if( isset( $_POST[$key] ) && is_array( $_POST[$key] ) && is_array( $value ) )
				{
					$map_posted_value = $_POST[$key];

					// a sub-key sent as an array where the default is not one keeps its stored value
					if( is_array( $map_default_value ) )
					{
						foreach( $map_posted_value as $sub_key => $sub_value )
						{
							if( is_array( $sub_value ) &&
								array_key_exists( $sub_key, $map_default_value ) &&
								!is_array( $map_default_value[ $sub_key ] ) )
							{
								unset( $map_posted_value[ $sub_key ] );
							}
						}
					}

					//store sanitized values only
					$the_settings[ $key ] = MyAgilePrivacy::sanitise_array_settings( $key, $map_posted_value );
					$map_owned_fields[] = $key;
				}
				elseif( isset( $_POST[$key . '_field'] ) && !is_array( $_POST[$key . '_field'] ) && !is_array( $map_default_value ) )
				{
					//store sanitized values only
					$the_settings[ $key ] = MyAgilePrivacy::sanitise_settings( $key, $_POST[$key . '_field'] );
					$map_owned_fields[] = $key;
				}
			};
			$map_banner_image_code = isset( $_POST['reset_settings'] ) ? null : self::map_banner_image_settle( $the_settings, $the_settings_save, $map_owned_fields );
			$the_settings = in_array( 'site_and_policy_settings', $map_owned_fields, true ) ? self::map_assistant_keep_saved( $the_settings_save, $the_settings, isset( $_POST['site_and_policy_settings'] ) ? $_POST['site_and_policy_settings'] : null ) : $the_settings;
			$the_settings = in_array( 'site_and_policy_settings', $map_owned_fields, true ) ? self::map_assistant_keep_paid( $the_settings_save, $the_settings ) : $the_settings;

			//sanitize geo_force_optout (array of country_iso => bool)
			if( isset( $the_settings['site_and_policy_settings']['geo_force_optout'] ) &&
				is_array( $the_settings['site_and_policy_settings']['geo_force_optout'] ) )
			{
				$geo_fo_clean = array();
				foreach( $the_settings['site_and_policy_settings']['geo_force_optout'] as $iso => $val )
				{
					$iso_clean = sanitize_key( $iso );
					if( '' !== $iso_clean )
					{
						$geo_fo_clean[ $iso_clean ] = ( $val === 'true' || $val === true || $val === '1' || $val === 1 );
					}
				}
				// not claimed here: the loop above claims it when the form sends it
				$the_settings['site_and_policy_settings']['geo_force_optout'] = $geo_fo_clean;
			}

			//sanitize geo_force_block (array of country_iso => bool)
			if( isset( $the_settings['site_and_policy_settings']['geo_force_block'] ) &&
				is_array( $the_settings['site_and_policy_settings']['geo_force_block'] ) )
			{
				$geo_fb_clean = array();
				foreach( $the_settings['site_and_policy_settings']['geo_force_block'] as $iso => $val )
				{
					$iso_clean = sanitize_key( $iso );
					if( '' !== $iso_clean )
					{
						$geo_fb_clean[ $iso_clean ] = ( $val === 'true' || $val === true || $val === '1' || $val === 1 );
					}
				}
				$the_settings['site_and_policy_settings']['geo_force_block'] = $geo_fb_clean;
			}

			$the_settings = self::map_keep_identity_email( $the_settings_save, $the_settings );

			// with Colorado or Delaware the company name is required too: once set it can be changed, not removed
			$the_settings = self::map_cpa_keep_identity_name( $the_settings_save, $the_settings );

			if( in_array( 'site_and_policy_settings', $map_owned_fields, true ) )
			{
				$the_settings = self::map_assistant_server_keys( $the_settings_save, $the_settings, isset( $_POST['site_and_policy_settings'] ) ? $_POST['site_and_policy_settings'] : null );
			}

			if( $the_settings_save['is_on'] == false &&
				$the_settings['is_on'] == true )
			{
				$do_revalidation = true;
				$do_clear_file_cache = true;
			}

			if(
				isset( $the_settings_save['license_code'] ) &&
				isset( $the_settings['license_code'] ) &&
				$the_settings_save['license_code'] == '' &&
				$the_settings_save['license_code'] != $the_settings['license_code'] &&
				$the_settings_save['scan_mode'] == 'turned_off'
			)
			{
				$the_settings['scan_mode'] = 'learning_mode';
				$map_owned_fields[] = 'scan_mode';
			}

			if( $the_settings_save['default_locale'] != $the_settings['default_locale'] )
			{
				$do_revalidation = true;
				$do_clear_file_cache = true;
			}

			if( $the_settings_save['enable_iab_tcf'] != $the_settings['enable_iab_tcf'] )
			{
				$do_clear_file_cache = true;
			}

			$map_location_changed = self::map_base_location_changed( $the_settings_save, $the_settings );

			if( isset( $_POST['force_sync'] ) )
			{
				$do_revalidation = true;
				$do_clear_file_cache = true;
			}

			if( isset( $_POST['scan_mode_field'] ) &&
				( $_POST['scan_mode_field'] == 'turned_off' || $_POST['scan_mode_field'] == 'config_finished' ) )
			{
				MyAgilePrivacy::update_option( MAP_PLUGIN_JS_DETECTED_FIELDS, '' );
			}

			if( isset( $_POST['reset_consent'] ) )
			{
				// the generation is taken at the end of the save, from the stored values
				$do_page_cache_flush = true;
			}

			if( isset( $_POST['reset_cookie_settings'] ) )
			{
				// the posts are removed only by a request that can rebuild them
				if( !$this->take_sync_lock() )
				{
					$map_sync_busy = true;
				}
				else
				{
					try
					{
						// raised first, so that a failure below is rebuilt by the next page
						MyAgilePrivacy::update_option( MAP_PLUGIN_VALIDATION_TIMESTAMP, null );
						MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
						// removed only when the sync below can write them again
						if( 0 === MyAgilePrivacy::multilang_guard_state( MyAgilePrivacy::getCurrentAndSupportedLanguages() ) ) MyAgilePrivacy::dropCustomPostTypesPosts();

						//refresh cookies (bypass_cache)
						$this->sync_cookies_and_fixed_texts( true );
					}
					finally
					{
						$this->release_sync_lock();
					}
				}
			}

			if( isset( $_POST['reset_settings'] ) )
			{
				$default_settings = MyAgilePrivacy::get_default_settings();

				$do_not_reset_array = array(
					'license_code',
					'license_user_status',
					'license_valid',
					'grace_period',
					'customer_email',
					'summary_text',
					'license_name',
					'default_locale',
					'website_name',
					'identity_name',
					'identity_address',
					'identity_email',
					'pa',
					'wl_b',
					'site_and_policy_settings',
					'stats_enabled',
				);

				// appearance keys keep their stored values while a test is running
				if( $map_ab_locked )
				{
					$do_not_reset_array = array_merge( $do_not_reset_array, MyAgilePrivacy::get_banner_variant_keys() );
				}

				foreach( $default_settings as $key => $value )
				{
					if( is_array( $value ) )
					{
						if( !in_array( $key, $do_not_reset_array ) )
						{
							foreach( $value as $sub_key => $sub_value )
							{
								if( !is_array( $sub_value ) && !in_array( $sub_key, $do_not_reset_array ) )
								{
									$the_settings[ $key ][ $sub_key ] = MyAgilePrivacy::sanitise_settings( $sub_key, $sub_value );
									$map_owned_fields[] = $key;
								}
							}
						}
					}
					else
					{
						if( !in_array( $key, $do_not_reset_array ) )
						{
							$the_settings[ $key ] = MyAgilePrivacy::sanitise_settings( $key, $value );
							$map_owned_fields[] = $key;
						}
					}
				}

				MyAgilePrivacy::update_option( MAP_MANIFEST_ASSOC, null );
				self::map_drop_site_manifest(); self::map_site_manifest_note( array( 'rfp' => '', 'rv' => '' ) );
				MyAgilePrivacy::update_option( MAP_PLUGIN_SCAN_RUNTIME, MyAgilePrivacy::get_scan_runtime_defaults() );
			}

			$rr = false;
			$pa = 0;
			$is_dm = false;

			$missing_key = false;

			if( !$the_settings['license_valid'] ||
				!$the_settings_save['pa'] ||
				( isset( $_POST['license_code_field'] ) &&
					!MyAgilePrivacy::looseEqualsPhp8( $the_settings_save['license_code'], $_POST['license_code_field'] ) )
			)
			{
				$missing_key = true;
			}

			$now = time();
			$the_timestamp = MyAgilePrivacy::get_option( MAP_PLUGIN_VALIDATION_TIMESTAMP, null );

			if( ( $do_revalidation ||
					$the_timestamp === null ||
					$now - (int) $the_timestamp > 86400 ||
					$missing_key ) &&
				isset( $_POST['license_code_field'] )
			)
			{
				$do_clear_file_cache = true;

				//validation part
				$urlparts = wp_parse_url( home_url() );
				$domain = ( is_array( $urlparts ) && isset( $urlparts['host'] ) ) ? $urlparts['host'] : '';

				$data_to_send = array(
					'action'			=>	'validation',
					'software_key'		=>	MAP_SOFTWARE_KEY,
					'hash'				=>	sanitize_text_field( $_POST['license_code_field'] ),
					'domain'			=>	$domain,
					'version'			=>	MAP_PLUGIN_VERSION,
					'bypass_cache'		=>	( $do_revalidation || $missing_key ) ? 1 : 0,
					'options_summary'	=>	$this->get_options_summary(),
					'server_data'		=>	MyAgilePrivacy::getServerFootPrint(),
				);

				//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $data_to_send );

				$action_result = MyAgilePrivacy::call_api( $data_to_send );

				//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $action_result );

				if( !$action_result ||
					!is_array( $action_result ) ||
					isset( $action_result['internal_error_message'] )
				)
				{
					$rr = false;
				}
				else
				{
					if( MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'success', false ) )
					{
						$rr = true;

						$license_valid = true;
						$grace_period = false;

						if( !( is_scalar( MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'paid_license', 0 ) ) && MyAgilePrivacy::intvalPhp8( MyAgilePrivacy::nullCoalesceArrayItem( $action_result, 'paid_license', 0 ) ) > 0 ) )
						{
							$license_user_status = 'Demo license';
							$is_dm = true;

							if( isset( $action_result['error_msg'] ) && is_string( $action_result['error_msg'] ) )
							{
								$license_valid = false;
								$license_user_status = $action_result['error_msg'];
							}
						}
						else
						{
							if( isset( $action_result['grace_period'] ) && $action_result['grace_period'] == 1 )
							{
								$license_user_status = 'Grace period - expiring soon';
								$grace_period = true;
							}
							elseif( isset( $action_result['error_msg'] ) && is_string( $action_result['error_msg'] ) )
							{
								$license_user_status = $action_result['error_msg'];
							}
							else
							{
								$license_user_status = 'License valid';
							}

							$pa = 1;
						}
					}
					else
					{
						$rr = true;
						$license_valid = false;
						$grace_period = false;
						$license_user_status = ( isset( $action_result['error_msg'] ) && is_string( $action_result['error_msg'] ) ) ? $action_result['error_msg'] : null;
					}
				}

				MyAgilePrivacy::update_option( MAP_PLUGIN_VALIDATION_TIMESTAMP, $now );

				if(
					!$license_valid ||
					( $the_settings_save['license_valid'] != $license_valid ) ||
					( $the_settings_save['is_dm'] )
				)
				{
					if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'trigger cookie update via db and hooks' );

					//trigger cookie update	via db and hooks
					MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_LAST_EXECUTION, null );
					MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
				}
			}

			if( $do_clear_file_cache || $map_location_changed )
			{
				// a running sync would switch the flag off after the files are gone
				if( !$this->take_sync_lock() )
				{
					$map_sync_busy = true;
				}
				else
				{
					try
					{
						// raised first, so that a partial flush is rebuilt by the next page
						MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
						if( $do_clear_file_cache ) MyAgilePrivacy::flush_manifest_file_cache();
					}
					finally
					{
						$this->release_sync_lock();
					}
				}
			}

			if( $rr )
			{
				$customer_email = ( isset( $action_result['customer_email'] ) && is_string( $action_result['customer_email'] ) ) ? $action_result['customer_email'] : null;
				$summary_text = ( isset( $action_result['summary_text'] ) && is_string( $action_result['summary_text'] ) ) ? $action_result['summary_text'] : null;
				$license_name = ( isset( $action_result['license_name'] ) && is_string( $action_result['license_name'] ) ) ? $action_result['license_name'] : '';

				$the_settings['license_user_status'] = $license_user_status;
				$the_settings['is_dm'] = $is_dm;
				$the_settings['license_valid'] = $license_valid;
				$the_settings['grace_period'] = $grace_period;
				$the_settings['customer_email'] = $customer_email;
				$the_settings['summary_text'] = $summary_text;
				$the_settings['license_name'] = $license_name;
				$the_settings['wl_b'] = ( isset( $action_result['wl_b'] ) ) ? $action_result['wl_b'] : 0;
				$the_settings['parse_config'] = ( isset( $action_result['parse_config'] ) ) ? $action_result['parse_config'] : null;
				$the_settings['parse_config_version_number'] = ( isset( $action_result['parse_config_version_number'] ) ) ? $action_result['parse_config_version_number'] : null;
				$the_settings['last_legit_sync'] = strtotime( "now" );
				$the_settings['pa'] = $pa;
				$map_owned_fields = array_merge( $map_owned_fields, array(
					'license_user_status', 'is_dm', 'license_valid', 'grace_period', 'customer_email',
					'summary_text', 'license_name', 'wl_b', 'parse_config',
					'parse_config_version_number', 'last_legit_sync', 'pa',
				) );

				$rconfig = ( isset( $action_result['rconfig'] ) ) ? $action_result['rconfig'] : array();
				$l_allowed = ( isset( $action_result['l_allowed'] ) ) ? $action_result['l_allowed'] : array();

				MyAgilePrivacy::update_option( MAP_PLUGIN_RCONFIG, $rconfig );
				MyAgilePrivacy::update_option( MAP_PLUGIN_L_ALLOWED, $l_allowed );

				// the remote call above took seconds: do not write back what was read before it
				$the_settings = $this->map_reconciled_settings( $the_settings, $map_owned_fields );

				if( $pa != 1 )
				{
					MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $the_settings );
					MyAgilePrivacy::flush_manifest_file_cache();
					self::map_drop_site_manifest();
				}
			}
			else
			{
				$license_user_status = $the_settings['license_user_status'];
				$is_dm = $the_settings['is_dm'];
				$license_valid = $the_settings['license_valid'];
				$grace_period = $the_settings['grace_period'];
				$customer_email = $the_settings['customer_email'];
				$summary_text = $the_settings['summary_text'];
				$license_name = $the_settings['license_name'];

				$rconfig = MyAgilePrivacy::get_rconfig();
			}

			$lc_hide_local = ( isset( $rconfig ) && isset( $rconfig['lc_hide_local'] ) && MyAgilePrivacy::looseEqualsPhp8( $rconfig['lc_hide_local'], 1 ) ) ? 1 : 0;
			$lc_owner_description = ( isset( $rconfig ) && isset( $rconfig['lc_owner_description'] ) ) ? $rconfig['lc_owner_description'] : null;
			$lc_owner_email = ( isset( $rconfig ) && isset( $rconfig['lc_owner_email'] ) ) ? $rconfig['lc_owner_email'] : null;
			$lc_owner_website = ( isset( $rconfig ) && isset( $rconfig['lc_owner_website'] ) ) ? $rconfig['lc_owner_website'] : null;

			if(
				isset( $the_settings['dont_ask_license_code'] ) &&
				$the_settings['dont_ask_license_code'] &&
				isset( $the_settings['dont_ask_license_code_timestamp'] ) &&
				$the_settings['dont_ask_license_code_timestamp'] == 0
			)
			{
				$the_settings['dont_ask_license_code_timestamp'] = time();
				$map_owned_fields[] = 'dont_ask_license_code_timestamp';
			}

			if(
				isset( $the_settings['dont_ask_license_code'] ) &&
				!$the_settings['dont_ask_license_code'] &&
				isset( $the_settings['dont_ask_license_code_timestamp'] ) &&
				$the_settings['dont_ask_license_code_timestamp'] != 0
			)
			{
				$the_settings['dont_ask_license_code_timestamp'] = 0;
				$map_owned_fields[] = 'dont_ask_license_code_timestamp';
			}

			// after the steps that hold the sync lock; the reread below keeps the generation it writes
			$map_reset_failed = isset( $_POST['reset_consent'] ) && false === MAP_Consent_State::admin_reset();
			// second pass: covers the branch where the call failed and never reconciled
			$the_settings = $this->map_reconciled_settings( $the_settings, $map_owned_fields );

			$the_settings = in_array( 'site_and_policy_settings', $map_owned_fields, true ) ? self::map_assistant_minors_mark( $the_settings, isset( $_POST['map_wizard_step'] ) ? $_POST['map_wizard_step'] : null ) : $the_settings;
			$the_settings = self::map_ccpa_drop_stale_confirmation( $the_settings, ( isset( $_POST['map_usq_optout_tick'] ) && is_string( $_POST['map_usq_optout_tick'] ) ) ? $_POST['map_usq_optout_tick'] : '', ( isset( $the_settings_save['site_and_policy_settings']['site_features_ccpa_optout_confirmed'] ) && true === $the_settings_save['site_and_policy_settings']['site_features_ccpa_optout_confirmed'] ) );

			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $the_settings );

			MyAgilePrivacy::update_option( MAP_PLUGIN_SETTINGS_FIELD, $the_settings );

			// a saved policy setting reaches the cached pages too
			if( in_array( 'site_and_policy_settings', $map_owned_fields, true ) ) MyAgilePrivacy::schedule_page_cache_flush();

			// cached pages carry the geolocation behavior of the previous values
			if( self::map_geo_cache_signature( $the_settings_save ) !== self::map_geo_cache_signature( $the_settings ) ||
				self::map_ccpa_optout_signature() !== $map_ccpa_signature )
			{
				$do_page_cache_flush = true;
			}

			// Let integrations react to a settings change ( old + new snapshots ).
			do_action( 'map_settings_saved', $the_settings_save, $the_settings );

			if( isset( $_POST['force_sync'] ) )
			{
				MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_LAST_EXECUTION, null );
				MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );

				//refresh cookies (bypass_cache)
				$sync_result = $this->sync_cookies_and_fixed_texts( true, true );

				if( $sync_result === 'busy' )
				{
					$map_sync_busy = true;
				}
			}

			if( isset( $_POST['force_sync'] ) && !$map_sync_busy )
			{
				//bof adjust last_sync data

				$now = time();
				$this_sync_datetime_human = strtotime( "now" );

				$wp_date_format = MyAgilePrivacy::get_option( 'date_format', null );

				if( $wp_date_format )
				{
					$wp_date_format .= ' H:i:s';

					if( function_exists( 'wp_date' ) )
					{
						$this_sync_datetime_human = wp_date( $wp_date_format, $now );
					}
					else
					{
						$this_sync_datetime_human = date_i18n( $wp_date_format, $now );
					}
				}

				// reread: the sync just above wrote fields that the old array would undo
				wp_cache_delete( MAP_PLUGIN_SETTINGS_FIELD, 'options' );
				wp_cache_delete( 'alloptions', 'options' );

				$the_settings = MyAgilePrivacy::get_settings();

				MyAgilePrivacy::update_scan_runtime( array( 'last_sync' => $this_sync_datetime_human ) );

				//eof adjust last_sync data
			}

			$cookie_shield_raw_status = null;
			$cookie_shied_value = null;

			if( isset( $the_settings ) && $the_settings['scan_mode'] )
			{
				$cookie_shield_raw_status = $the_settings['scan_mode'];

				switch( $cookie_shield_raw_status )
				{
					case 'learning_mode':
						$cookie_shied_value = 'Learning Mode';
					break;

					case 'config_finished':
						$cookie_shied_value = 'Live';
					break;

					case 'turned_off':
						$cookie_shied_value = 'Off';
					break;

					default:
						$cookie_shied_value = 'Off';
					break;
				}
			}

			$answer = array(
				'success'					=>	true,
				'license_user_status'		=>	$license_user_status,
				'is_dm'						=> 	$is_dm,
				'license_valid'				=>	$license_valid,
				'grace_period'				=>	$grace_period,
				'customer_email'			=>	$customer_email,
				'summary_text'				=>	$summary_text,
				'license_name'				=>	$license_name,
				'lc_hide_local'				=>	$lc_hide_local,
				'lc_owner_description'		=>	$lc_owner_description,
				'lc_owner_email'			=>	$lc_owner_email,
				'lc_owner_website'			=>	$lc_owner_website,
				'with_missing_fields'		=>	$with_missing_fields,
				'cookie_shield_raw_status'	=>	$cookie_shield_raw_status,
				'cookie_shied_value' 		=>	$cookie_shied_value,
				'internal_error_message'	=>	( $action_result && isset( $action_result['internal_error_message'] ) ) ? $action_result['internal_error_message'] : null,
				'banner_image'				=>	self::map_banner_image_answer( $map_banner_image_code, $the_settings ),
			);

			// the opt-out confirmation as saved, read as the page shows it
			$map_saved_helper = new MyAgilePrivacyRegulationHelper( $the_settings );

			$answer['ccpa_optout_confirmed']     = $map_saved_helper->isCcpaOptoutBoxChecked();
			$answer['ccpa_optout_confirmed_set'] = MyAgilePrivacyRegulationHelper::getCcpaOptoutSignature();

			if( MyAgilePrivacy::gpc_mark_variant( new MyAgilePrivacyRegulationHelper() ) !== $map_gpc_variant_before )
			{
				$answer['gpc_variant_changed'] = true;
			}

			if( $map_sync_busy )
			{
				$answer['sync_busy']         = true;
				$answer['sync_busy_message'] = esc_html__( 'Settings saved. A synchronization is already running: try again in a few minutes.', 'MAP_txt' );
			}
			if( $map_reset_failed ) $answer['consent_reset_failed_message'] = esc_html__( 'Settings saved. Visitors\' consent choices were not reset: in a few minutes, select “Do reset given consent” again and save.', 'MAP_txt' );

			if( $map_ab_locked )
			{
				// the settings page is the only form carrying this field
				if( isset( $_POST['with_css_effects_field'] ) )
				{
					$answer['ab_locked']         = true;
					$answer['ab_locked_message'] = esc_html__( 'Settings saved. The graphic options did not change: a Banner A/B Test is running.', 'MAP_txt' );
				}

				if( isset( $_POST['stats_enabled_field'] ) )
				{
					$answer['ab_locked_stats'] = true;
				}
			}

			if( $map_stats_migrating )
			{
				$answer['stats_migrating'] = true;
			}

			MyAgilePrivacy::track_applied_cookie_domain();

		    // Invalidate the JSON cache since cookie data has changed
		    MyAgilePrivacy::flush_json_cache();

			// pages cached before a consent reset carry the earlier cookie names
			if( $do_page_cache_flush )
			{
				MyAgilePrivacy::tryOtherPluginCacheClearScoped();
			}

			wp_send_json( $answer );

			//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $answer );
		}
	}

	/**
	* Guided Wizard view
	*/
	public function guided_wizard_view()
	{
		// check user capabilities
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'guided_wizard_view -> missing user permission' );
			return false;
		}

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();
		$MyAgilePrivacyRegulationHelper = new MyAgilePrivacyRegulationHelper();
		$site_and_policy_settings = $MyAgilePrivacyRegulationHelper->getSiteAndPolicySettings();
		$available_countries = $MyAgilePrivacyRegulationHelper->getAvailableCountries();
		$rconfig = MyAgilePrivacy::get_rconfig();

		$regulation_config = $MyAgilePrivacyRegulationHelper->getRegulationForBackendEdit();
		$regulation_config_encoded = MyAgilePrivacy::jsonEncodeSafe( $regulation_config );

		if( false === $regulation_config_encoded )
		{
			$regulation_config_encoded = '{}';
		}

		if( !empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) &&
			strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] )== 'xmlhttprequest' )
		{
			exit();
		}

		$css_compatibility_fix = false;

		if( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '4.2', '<' ) )
		{
			$css_compatibility_fix = true;
		}

		require_once plugin_dir_path( __FILE__ ).'views/policy_assistant_html.php';
	}


	/**
	 * Function for admin display order fix
	 *
	 * @access   public
	 */
	public function map_order_post_type($query)
	{
		$orderby = MyAgilePrivacy::nullCoalesceArrayItem( $_REQUEST, 'orderby', null );
		$order   = MyAgilePrivacy::nullCoalesceArrayItem( $_REQUEST, 'order', null );

		if( $query->is_admin ) {

			if( $query->get( 'post_type' ) == MAP_POST_TYPE_COOKIES ||
				$query->get( 'post_type' ) == MAP_POST_TYPE_POLICY
			)
			{
				if( !$orderby )
				{
					$query->set( 'orderby', 'title' );
				}

				if( !$order )
				{
					$query->set( 'order', 'ASC' );
				}
			}
		}
		return $query;
	}


	/**
	 * Function for fixing link (MAP_POST_TYPE_COOKIES / MAP_POST_TYPE_POLICY), also loads css and js
	 *
	 */
	public function map_fix_view_links( $views )
	{
		$do_load = false;

		if( isset( $_GET['post_type'] ) )
		{
			if( $_GET['post_type']  == MAP_POST_TYPE_POLICY ) 
			{
				$do_load = true; 

				?>

					<div class="map-hero">
						<div class="map-avatar">
							<img src="<?php echo plugin_dir_url( __FILE__ ) ?>img/fox-profile.png" alt="">
						</div>

						<div id="_my_agile_privacy_backend" class="policyWrapperView postbox map_infobox">
							<?php echo "<strong>" . wp_kses_post( __( 'Welcome to the Policy list! ', 'MAP_txt' ) ) . "</strong>"; ?><br>
							<?php echo wp_kses_post( __( 'Here you will find a list of all the available policies. You can modify specific options by clicking on the policy.', 'MAP_txt' ) ); ?>
							<div class="mt-2"><?php map_render_helpdesk_link( 'policy_management', null, true, 'policy-list' ); ?></div>
						</div>
					</div>

				<?php
			}
			

			elseif( $_GET['post_type']  == MAP_POST_TYPE_COOKIES )
			{
				$do_load = true;

				unset( $views['all'] );
				unset( $views['mine'] );
				unset( $views['__expired'] );

				$img_url = plugin_dir_url( __FILE__ ) . 'img/fox-profile.png';

			    echo '<div class="map-hero">'
			            . '<div class="map-avatar">'
			                . '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr__( 'Fox profile', 'MAP_txt' ) . '">'
			            . '</div>'

			            . '<div id="my_agile_privacy_backend" class="cookieWrapperView postbox map_infobox">'
			                . "<strong>" . wp_kses_post( __( 'Welcome to your Cookie list!', 'MAP_txt' ) ) . "</strong>" . '<br>'
			                . wp_kses_post( __( 'In this section, you will find a detailed list of the cookies and third-party services used on your website.', 'MAP_txt' ) ) . '<br>'
			                . wp_kses_post( __( 'We encourage you to use the "Cookie Shield" function in Learning mode to automatically detect the cookies and third-party services active on your site. This feature allows you to easily configure and customize cookie management, enabling you to publish or keep in draft those you consider most appropriate.', 'MAP_txt' ) ) . '<br><br>'
			                . wp_kses_post( __( 'Here is the mapping of the possible states of the Cookies:', 'MAP_txt' ) ) . '<br>'
			                . wp_kses_post( __( '<b>Published</b>: the Cookie configuration is active according to the specified settings.', 'MAP_txt' ) ) . '<br>'
			                . wp_kses_post( __( '<b>Draft</b>: represents a Cookie or a software that you are not currently using, and is available as a "library".', 'MAP_txt' ) ) . '<br>'
			                . wp_kses_post( __( '<b>Blocked without notification</b>: represents a Cookie that you want to block without it appearing in the list of Cookies for which you are requesting consent.', 'MAP_txt' ) ) . '<br>'
			                . wp_kses_post( __( '<b>Allowed without notification</b>: represents a Cookie that you do not wish to block, and you want to prevent it from appearing in the list of cookies. This setting is intended for advanced users and should be used with caution.', 'MAP_txt' ) )
			                . '<div class="mt-2">' . map_render_helpdesk_link( 'cookie_management', null, false, 'cookie-list' ) . '</div>'
			            . '</div>'
			        . '</div>';
			}

			if( $do_load )
			{
				wp_enqueue_style( 'wp-color-picker' );

				wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) ."css/my-agile-privacy-admin.css", array(), $this->version, 'all' );
				wp_enqueue_style( $this->plugin_name.'-bootstrap', plugin_dir_url( __FILE__ ) ."css/bootstrap.min.css", array(), $this->version, 'all' );
				wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/my-agile-privacy-admin.js', array( 'jquery' ,'wp-color-picker' ), $this->version, false );
			}
		}

		return $views;
	}

	/**
	 * Function for adding __blocked / always allowed select to post quick edit
	 */
	function map_fix_post_status_quick_edit()
	{
		global $post;

		$final_output_script = "";

		if( isset( $post ) && $post->post_type == MAP_POST_TYPE_COOKIES )
		{
			$label_blocked = wp_kses_post( __( 'Blocked without notification', 'MAP_txt' ) );
			$label_allowed = wp_kses_post( __( 'Allowed without notification', 'MAP_txt' ) );

			$this_options = '<option value="__blocked">'.$label_blocked.'</option>' .
						'<option value="__always_allowed">'.$label_allowed.'</option>';

			$final_output_script = '<script type="text/javascript">' . PHP_EOL;

			$final_output_script .= '
									jQuery( "select[name=\"_status\"]" ).append( \''.$this_options.'\' );
									'. PHP_EOL;


			$final_output_script .= '</script>' . PHP_EOL;

			echo $final_output_script;
		}
	}


	/**
	 * Function for adding __blocked / always allowed select to post edit
	 */
	function map_fix_post_status_edit()
	{
		global $post;

		$final_output_script = "";

		$complete_blocked = '';
		$complete_allowed = '';

		if( $post->post_type == MAP_POST_TYPE_COOKIES )
		{

			$label_blocked = wp_kses_post( __( 'Blocked without notification', 'MAP_txt' ) );
			$label_allowed = wp_kses_post( __( 'Allowed without notification', 'MAP_txt' ) );

			if( $post->post_status == '__blocked' )
			{
				$complete_blocked = ' selected="selected"';
			}

			if( $post->post_status == '__always_allowed' )
			{
				$complete_allowed = ' selected="selected"';
			}

			$this_options = '<option value="__blocked" '.$complete_blocked.'>'.$label_blocked.'</option>' .
						'<option value="__always_allowed" '.$complete_allowed.'>'.$label_allowed.'</option>';


			$final_output_script = '<script type="text/javascript">' . PHP_EOL;

			$final_output_script .= '
									jQuery("select#post_status").append( \''.$this_options.'\' );
									'. PHP_EOL;

			if( $post->post_status == '__blocked' )
			{
				$final_output_script .= 'jQuery("#post-status-display").text("'.$label_blocked.'");' . PHP_EOL;
			}

			if( $post->post_status == '__always_allowed' )
			{
				$final_output_script .= 'jQuery("#post-status-display").text("'.$label_allowed.'");' . PHP_EOL;
			}

			$final_output_script .= '</script>' . PHP_EOL;

			echo $final_output_script;
		}
	}


	/**
	 * Add Admin Pages
	 *
	 */
	public function add_admin_pages()
	{
		global $submenu;

		$rconfig = MyAgilePrivacy::get_rconfig();

		if( MyAgilePrivacy::map_can_edit() )
		{
			remove_menu_page( 'edit.php?post_type='.MAP_POST_TYPE_POLICY );
		}

		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			__('Dashboard', 'MAP_txt'),
			__('Dashboard', 'MAP_txt'),
			MyAgilePrivacy::get_capability( 'options' ),
			MAP_POST_TYPE_COOKIES.'_dashboard',
			array( $this, 'dashboard_view' )
		);

		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			__('Privacy Settings', 'MAP_txt'),
			__('Privacy Settings', 'MAP_txt'),
			MyAgilePrivacy::get_capability( 'options' ),
			MAP_POST_TYPE_COOKIES.'_settings',
			array( $this, 'admin_page_html' )
		);

		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			__( 'Policy Assistant', 'MAP_txt' ),
			__( 'Policy Assistant', 'MAP_txt' ),
			MyAgilePrivacy::get_capability( 'options' ),
			MAP_POST_TYPE_COOKIES.'_guided_wizard',
			array( $this, 'guided_wizard_view' )
		);

		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			wp_kses_post( __( 'Policies List', 'MAP_txt' ) ),
			wp_kses_post( __( 'Policies List', 'MAP_txt' ) ),
			MyAgilePrivacy::get_capability( 'options' ),
			'edit.php?post_type='.MAP_POST_TYPE_POLICY
		);

		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			wp_kses_post( __( 'Texts and Translations', 'MAP_txt' ) ),
			wp_kses_post( __( 'Texts and Translations', 'MAP_txt' ) ),
			MyAgilePrivacy::get_capability( 'options' ),
			MAP_POST_TYPE_COOKIES.'_translations',
			array( $this, 'translations_view' )
		);

		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			__('Consent Statistics', 'MAP_txt'),
			__('Consent Statistics', 'MAP_txt'),
			MyAgilePrivacy::get_capability( 'options' ),
			MAP_POST_TYPE_COOKIES.'_stats',
			array( $this, 'stats_view' )
		);

		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			__('Banner A/B Test', 'MAP_txt'),
			__('Banner A/B Test', 'MAP_txt'),
			MyAgilePrivacy::get_capability( 'options' ),
			MAP_POST_TYPE_COOKIES.'_ab_test',
			array( $this, 'ab_test_view' )
		);

		if( self::map_optout_archive_listed() )
		{
			add_submenu_page(
				'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
				__( 'Opt-out Archive', 'MAP_txt' ),
				__( 'Opt-out Archive', 'MAP_txt' ),
				MyAgilePrivacy::get_capability( 'options' ),
				MAP_POST_TYPE_COOKIES.'_optout_archive',
				array( $this, 'optout_archive_view' )
			);
		}

		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			wp_kses_post( __( 'Backup & Restore', 'MAP_txt' ) ),
			wp_kses_post( __( 'Backup & Restore', 'MAP_txt' ) ),
			MyAgilePrivacy::get_capability( 'options' ),
			MAP_POST_TYPE_COOKIES.'_backup_restore',
			array( $this, 'backup_restore_view' )
		);


		add_submenu_page(
			'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
			wp_kses_post( __( 'Help Desk', 'MAP_txt' ) ),
			wp_kses_post( __( 'Help Desk', 'MAP_txt' ) ),
			MyAgilePrivacy::get_capability( 'options' ),
			MAP_POST_TYPE_COOKIES.'_helpdesk',
			array( $this, 'helpdesk_view' )
		);

		if( self::map_trial_offered() )
		{
			add_submenu_page(
				'edit.php?post_type='.MAP_POST_TYPE_COOKIES,
				wp_kses_post( __( 'Free trial', 'MAP_txt' ) ),
				wp_kses_post( __( 'Free trial', 'MAP_txt' ) ),
				MyAgilePrivacy::get_capability( 'options' ),
				MAP_POST_TYPE_COOKIES.'_trial',
				array( $this, 'trial_view' )
			);
		}

		//reorder settings menu
		if( isset( $submenu ) &&
			is_array( $submenu ) &&
			!empty( $submenu )
		)
		{
			$out = array();
			$settings_menu = array();
			$dashboard_menu = array();
			$policy_assistant_menu = array();

			if( isset( $submenu['edit.php?post_type='.MAP_POST_TYPE_COOKIES] ) && is_array( $submenu['edit.php?post_type='.MAP_POST_TYPE_COOKIES ] ))
			{
				foreach( $submenu['edit.php?post_type='.MAP_POST_TYPE_COOKIES] as $k => $v )
				{
					if( $v[2] != 'post-new.php?post_type='.MAP_POST_TYPE_COOKIES )
					{
						// Slug check
						if( $v[2] == MAP_POST_TYPE_COOKIES.'_settings' )
						{
							$settings_menu = $v;
						}
						elseif( $v[2] == MAP_POST_TYPE_COOKIES.'_dashboard' )
						{
							$dashboard_menu = $v;
						}
						elseif( $v[2] == MAP_POST_TYPE_COOKIES.'_guided_wizard' )
						{
							$policy_assistant_menu = $v;
						}
						else
						{
							if( $v[2] == 'edit.php?post_type='.MAP_POST_TYPE_COOKIES )
							{
								$v[2] = 'edit.php?post_type='.MAP_POST_TYPE_COOKIES.'&post_status=publish';
								$out[$k] = $v;
							}
							else
							{
								$out[$k] = $v;
							}
						}
					}
				}

				//dashboard first

				if( !( isset( $rconfig ) && isset( $rconfig['keep_v1_policies'] ) && $rconfig['keep_v1_policies'] ) )
				{
					array_unshift( $out, $policy_assistant_menu );
				}

				array_unshift( $out, $dashboard_menu );

				//settings next
				array_splice( $out, 1, 0, array( $settings_menu ) );

				$submenu['edit.php?post_type='.MAP_POST_TYPE_COOKIES] = $out;
			}
		}
	}


	/**
	* Backup / restore view
	*/
	public function backup_restore_view()
	{
		// check user capabilities
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'backup_restore_view -> missing user permission' );
			return false;
		}

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();
		$MyAgilePrivacyRegulationHelper = new MyAgilePrivacyRegulationHelper();
		$site_and_policy_settings = $MyAgilePrivacyRegulationHelper->getSiteAndPolicySettings();
		$rconfig = MyAgilePrivacy::get_rconfig();

		if( !empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) &&
			strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] )== 'xmlhttprequest' )
		{
			exit();
		}

		if( !( isset( $rconfig ) &&
				isset( $rconfig['disable_install_counter'] ) &&
				$rconfig['disable_install_counter'] == 1 ) )
		{
			global $map_stats;

			$map_stats = MyAgilePrivacy::get_option( MAP_PLUGIN_STATS, null );
		}


		$css_compatibility_fix = false;

		if( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '4.2', '<' ) )
		{
			$css_compatibility_fix = true;
		}

		require_once plugin_dir_path( __FILE__ ).'views/backup_restore_html.php';
	}

	/**
	* Consent Statistics view
	*/
	public function stats_view()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			return;
		}

		if( function_exists( 'map_call_advanced_render_stats' ) && map_call_advanced_render_stats() )
		{
			return;
		}

		$this->map_render_upsell_page(
			'stats',
			__( 'My Agile Privacy®: Consent Statistics', 'MAP_txt' ),
			array(
				__( 'Consent Statistics is a premium feature. Measure how visitors interact with your cookie banner - interaction, consent and opt-in rates, with no personal data collected. Upgrade your license to unlock it.', 'MAP_txt' ),
			)
		);
	}

	/**
	 * Prints the attributes that freeze an appearance control.
	 */
	public static function print_ab_lock_attrs( $locked, $describedby )
	{
		if( !$locked )
		{
			return;
		}

		echo ' disabled aria-describedby="' . esc_attr( $describedby ) . '"';
	}

	public function ab_test_view()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			return;
		}

		if( function_exists( 'map_call_advanced_render_ab_test' ) && map_call_advanced_render_ab_test() )
		{
			return;
		}

		$this->map_render_upsell_page(
			'abtest',
			__( 'My Agile Privacy®: Banner A/B Test', 'MAP_txt' ),
			array(
				__( 'Want to know which Banner configuration earns the most consent? Then activate the license: Banner A/B Test compares up to four configurations on real visitors and applies the winner with one click.', 'MAP_txt' ),
			)
		);
	}

	/**
	 * License state read from the settings.
	 */
	private static function map_has_paid_license()
	{
		$settings = MyAgilePrivacy::get_settings();

		return ( is_array( $settings ) && isset( $settings['pa'] ) && $settings['pa'] == 1 );
	}

	/**
	 * Menu visibility for the "Free trial" item.
	 */
	private static function map_trial_offered()
	{
		// visible whenever a trial has a state to show
		if( self::map_trial_state() !== 'none' || self::map_trial_b_state() !== 'none' )
		{
			return true;
		}

		if( self::map_has_paid_license() )
		{
			return false;
		}

		if( function_exists( 'map_stats_enabled' ) && map_stats_enabled() &&
			function_exists( 'map_abtest_enabled' ) && map_abtest_enabled() &&
			function_exists( 'map_geo_enabled' ) && map_geo_enabled() )
		{
			return false;
		}

		return true;
	}

	/**
	 * Whether to invite the visitor to ask for a trial.
	 */
	public static function map_trial_invitable()
	{
		return ( self::map_trial_offered()
					&& self::map_trial_state() === 'none'
					&& self::map_trial_b_state() === 'none' );
	}

	/**
	 * Trial state of this site: "active", "requested" or "none".
	 */
	public static function map_trial_state()
	{
		$rconfig = MyAgilePrivacy::get_rconfig();

		// check the type before use
		if( is_array( $rconfig ) && isset( $rconfig['is_trial'] ) && $rconfig['is_trial'] === true )
		{
			return 'active';
		}

		if( is_array( $rconfig ) && isset( $rconfig['trial_used'] ) && $rconfig['trial_used'] === true )
		{
			return 'finished';
		}

		$asked = get_option( MAP_PLUGIN_TRIAL_REQUESTED );

		// the marker lasts as long as the confirmation link
		if( $asked && MyAgilePrivacy::isNumericPhp8( $asked ) && ( time() - MyAgilePrivacy::intvalPhp8( $asked ) ) < ( 8 * HOUR_IN_SECONDS ) )
		{
			return 'requested';
		}

		return 'none';
	}

	/**
	 * Trial state for a licensed site: active, available, used, or none.
	 */
	public static function map_trial_b_state()
	{
		$rconfig = MyAgilePrivacy::get_rconfig();

		if( !is_array( $rconfig ) )
		{
			return 'none';
		}

		if( isset( $rconfig['trial_b_used'] ) && $rconfig['trial_b_used'] === true )
		{
			return ( self::map_trial_b_end() !== null ) ? 'active' : 'used';
		}

		if( isset( $rconfig['trial_b_available'] ) && $rconfig['trial_b_available'] === true )
		{
			return 'available';
		}

		return 'none';
	}

	/**
	 * End date of the running trial, or null.
	 */
	public static function map_trial_b_end()
	{
		return self::map_trial_date_key( 'trial_b_until' );
	}

	/**
	 * True for a license sold through a reseller.
	 */
	public static function map_trial_is_reseller()
	{
		$rconfig = MyAgilePrivacy::get_rconfig();

		return ( is_array( $rconfig ) && isset( $rconfig['is_reseller'] ) && $rconfig['is_reseller'] === true );
	}

	/**
	 * A date value, only when it looks like one.
	 */
	private static function map_trial_date_key( $key )
	{
		$rconfig = MyAgilePrivacy::get_rconfig();

		if( is_array( $rconfig ) && isset( $rconfig[ $key ] ) && is_string( $rconfig[ $key ] )
			&& preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $rconfig[ $key ], $date_parts )
			&& checkdate( (int) $date_parts[2], (int) $date_parts[3], (int) $date_parts[1] ) )
		{
			return $rconfig[ $key ];
		}

		return null;
	}

	/**
	 * End date of a running trial, or null.
	 */
	public static function map_trial_end()
	{
		$rconfig = MyAgilePrivacy::get_rconfig();

		return self::map_trial_date_key( 'trial_end' );
	}

	/**
	 * Link to the plans page; $page ( 'stats' or 'abtest' ) adds the campaign parameters.
	 */
	public static function map_trial_plans_url( $page = '' )
	{
		$url = 'https://www.myagileprivacy.com/' . MAP_Helpdesk_Links::get_site_language_key() . '/';

		$campaigns = array(
			'stats'  => 'upsell_stats',
			'abtest' => 'upsell_abtest',
		);

		if( !is_string( $page ) || !isset( $campaigns[ $page ] ) )
		{
			return $url;
		}

		$args = array(
			'utm_source'   => 'referral',
			'utm_medium'   => self::map_has_paid_license() ? 'plugin-pro' : 'plugin-basic',
			'utm_campaign' => $campaigns[ $page ],
		);

		if( self::map_trial_state() === 'active' )
		{
			$args['utm_content'] = 'trial';
		}

		return add_query_arg( $args, $url );
	}

	/**
	 * Whether the feature of $page is included.
	 */
	private static function map_upsell_license_includes( $page )
	{
		if( !self::map_has_paid_license() )
		{
			return false;
		}

		$rconfig = MyAgilePrivacy::get_rconfig();

		if( !is_array( $rconfig ) )
		{
			return false;
		}

		$keys = ( $page === 'abtest' ) ? array( 'advanced_authorized', 'stats_auth', 'abtest_auth' ) : array( 'advanced_authorized', 'stats_auth' );

		foreach( $keys as $key )
		{
			if( !isset( $rconfig[ $key ] ) || $rconfig[ $key ] !== true )
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether the automatic setup can switch the feature on by itself.
	 */
	private static function map_upsell_turns_on_by_itself()
	{
		if( !function_exists( 'map_is_advanced_active' ) || !class_exists( 'MAP_Package_Installer' ) )
		{
			return false;
		}

		$remote_version = map_advanced_get_remote_version();

		if( $remote_version === '' || map_advanced_get_download_url() === '' )
		{
			return false;
		}

		$error = get_option( MAP_PLUGIN_ADVANCED_INSTALL_ERROR, array() );

		if( is_array( $error ) && !empty( $error['timestamp'] ) && ( time() - (int) $error['timestamp'] ) < DAY_IN_SECONDS )
		{
			return false;
		}

		if( MAP_Admin_Notice_Manager::instance()->has( 'map_advanced_state' ) )
		{
			return false;
		}

		$installer = new MAP_Package_Installer();

		if( $installer->auto_install_blocker() === '' )
		{
			return true;
		}

		// the setup on admin_init may have activated it earlier in this same request
		return ( $installer->is_advanced_installed()
					&& $installer->get_installed_advanced_version() === $remote_version
					&& ( !$installer->is_advanced_active() || did_action( 'activate_' . MAP_Package_Installer::MAP_ADVANCED_BASENAME ) ) );
	}

	/**
	 * State of the page of a feature that is not available.
	 */
	private static function map_upsell_state( $page )
	{
		if( self::map_upsell_license_includes( $page ) )
		{
			if( function_exists( 'map_is_advanced_active' ) && map_is_advanced_active() )
			{
				return '0d';
			}

			if( !current_user_can( 'manage_options' ) )
			{
				return '0c';
			}

			if( self::map_upsell_turns_on_by_itself() )
			{
				return '0a';
			}

			if( MAP_Admin_Notice_Manager::instance()->has( 'map_advanced_state' ) )
			{
				return '0b';
			}

			return '0d';
		}

		if( self::map_trial_b_state() === 'available' )
		{
			return 'trial_b';
		}

		if( self::map_trial_state() === 'active' )
		{
			return 'trial';
		}

		if( !self::map_has_paid_license() )
		{
			return 'plans';
		}

		return 'unavailable';
	}

	/**
	 * Prints the "See the plans" button of the page of a feature that is not available.
	 */
	private static function map_print_plans_button( $page )
	{
		echo '<p class="mt-3"><a class="button-agile" href="' . esc_url( self::map_trial_plans_url( $page ) ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'See the plans', 'MAP_txt' )
			. '<span class="screen-reader-text"> ' . esc_html__( 'opens in a new tab', 'MAP_txt' ) . '</span>'
			. '</a></p>';
	}

	/**
	 * Renders the page of a feature that is not available.
	 */
	private function map_render_upsell_page( $page, $title, $paragraphs )
	{
		$state = self::map_upsell_state( $page );

		$included = array(
			'0a' => __( 'Your license includes this feature. It switches on by itself within a few minutes: then reload this page and turn it on.', 'MAP_txt' ),
			'0b' => __( 'Your license includes this feature: follow the My Agile Privacy® notice at the top of this page to activate it.', 'MAP_txt' ),
			'0c' => __( 'Your license includes this feature: ask a site administrator to activate it.', 'MAP_txt' ),
			'0d' => __( 'Your license includes this feature. If it is still off tomorrow, contact support.', 'MAP_txt' ),
		);

		echo '<div class="wrap dashboardOptionsWrapper" id="my_agile_privacy_backend">';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		echo '<div class="container-fluid"><div class="row"><div class="col-md-9"><div class="consistent-box">';
		echo '<p><span class="badge rounded-pill forbiddenWarning bg-danger"><small>' . esc_html__( 'Premium Feature', 'MAP_txt' ) . '</small></span></p>';

		if( !isset( $included[ $state ] ) )
		{
			$map_first = true;

			foreach( $paragraphs as $map_paragraph )
			{
				echo '<p' . ( $map_first ? ' class="lead"' : '' ) . '>' . esc_html( $map_paragraph ) . '</p>';

				$map_first = false;
			}
		}

		if( isset( $included[ $state ] ) )
		{
			echo '<div class="alert alert-info mt-3 mb-0">' . esc_html( $included[ $state ] );

			if( $state === '0d' )
			{
				echo ' <a href="' . esc_url( MAP_Helpdesk_Links::get( 'contact' ) ) . '" class="alert-link">' . esc_html__( 'Contact us', 'MAP_txt' ) . '</a>';
			}

			echo '</div>';
		}
		elseif( $state === 'trial_b' )
		{
			echo '<p class="mt-3"><a class="button-agile" href="' . esc_url( admin_url( 'edit.php?post_type=' . MAP_POST_TYPE_COOKIES . '&page=' . MAP_POST_TYPE_COOKIES . '_trial' ) ) . '">'
			   . esc_html__( 'Request a free trial', 'MAP_txt' )
			   . '</a></p>';
		}
		elseif( $state === 'trial' )
		{
			echo '<div class="alert alert-info mt-3 mb-0">' . esc_html__( 'This feature is not included in the free trial.', 'MAP_txt' ) . '</div>';
			self::map_print_plans_button( $page );
		}
		elseif( $state === 'plans' )
		{
			self::map_print_plans_button( $page );
		}
		else
		{
			echo '<div class="alert alert-info mt-3 mb-0">' . esc_html__( 'This feature is not available with your license.', 'MAP_txt' ) . '</div>';
		}

		echo '</div></div></div></div>';
		echo '</div>';
	}


	/**
	 * Returns the domain the trial is requested for.
	 */
	public static function map_trial_domain()
	{
		$host = function_exists( 'get_site_url' ) ? get_site_url() : '';
		$parts = parse_url( $host );

		if( is_array( $parts ) && isset( $parts['host'] ) && $parts['host'] )
		{
			return $parts['host'];
		}

		return $host;
	}

	/**
	 * Trial request.
	 */
	public function map_request_trial()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			wp_send_json_error( array( 'code' => 'forbidden' ), 403 );
		}

		check_ajax_referer( 'map_request_trial', 'security' );

		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email = ( isset( $_POST['email'] ) && is_string( $_POST['email'] ) ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$type  = ( isset( $_POST['user_type'] ) && is_string( $_POST['user_type'] ) ) ? sanitize_key( wp_unslash( $_POST['user_type'] ) ) : '';

		// the consent is optional
		$consent = ( isset( $_POST['marketing_consent'] ) && MyAgilePrivacy::looseEqualsPhp8( $_POST['marketing_consent'], 1 ) ) ? 1 : 0;

		// plain text only
		$name = trim( preg_replace( '/[\r\n\t]+/', ' ', $name ) );
		$name = preg_replace( '/\s{2,}/', ' ', $name );

		if( function_exists( 'mb_substr' ) )
		{
			$name = mb_substr( $name, 0, 120 );
		}
		else
		{
			$name = substr( $name, 0, 120 );
		}

		if( $name === '' || !is_email( $email ) )
		{
			wp_send_json_error( array( 'code' => 'invalid' ), 400 );
		}

		if( $type !== 'azienda' && $type !== 'privato' )
		{
			$type = 'privato';
		}

		// the language of the administrator filling the form, not the site's
		$language = MAP_Helpdesk_Links::get_language_key();

		$answer = MyAgilePrivacy::call_api( array(
			'action'            => 'trial_request',
			'software_key'      => 'map_wp',
			'domain'            => self::map_trial_domain(),
			'name'              => $name,
			'email'             => $email,
			'user_type'         => $type,
			'language'          => $language,
			'marketing_consent' => $consent,
		) );

		// the answer is read defensively
		if( !is_array( $answer ) || isset( $answer['internal_error_message'] ) )
		{
			wp_send_json_error( array( 'code' => 'unreachable' ), 502 );
		}

		if( empty( $answer['success'] ) )
		{
			$code = ( isset( $answer['code'] ) && is_string( $answer['code'] ) ) ? sanitize_key( $answer['code'] ) : 'refused';

			wp_send_json_error( array( 'code' => $code ), 200 );
		}

		// remembered while the confirmation link is valid
		update_option( MAP_PLUGIN_TRIAL_REQUESTED, time() );

		wp_send_json_success( array( 'email' => $email ) );
	}

	/**
	 * Trial request of a licensed site.
	 */
	public function map_request_trial_b()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			wp_send_json_error( array( 'code' => 'forbidden' ), 403 );
		}

		check_ajax_referer( 'map_request_trial_b', 'security' );

		$settings = MyAgilePrivacy::get_settings();

		$hash = ( is_array( $settings ) && isset( $settings['license_code'] ) ) ? trim( (string)$settings['license_code'] ) : '';

		if( $hash === '' )
		{
			wp_send_json_error( array( 'code' => 'no_licence' ), 400 );
		}

		$answer = MyAgilePrivacy::call_api( array(
			'action'       => 'trial_b_request',
			'software_key' => 'map_wp',
			'hash'         => $hash,
			'domain'       => self::map_trial_domain(),
		) );

		if( !is_array( $answer ) || isset( $answer['internal_error_message'] ) )
		{
			wp_send_json_error( array( 'code' => 'unreachable' ), 502 );
		}

		if( empty( $answer['success'] ) )
		{
			$code = ( isset( $answer['code'] ) && is_string( $answer['code'] ) ) ? sanitize_key( $answer['code'] ) : 'refused';

			wp_send_json_error( array( 'code' => $code ), 200 );
		}

		// resync so the new state shows at once
		MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
		delete_transient( 'map_sync_pause' );

		// synced here and not left to admin_footer: the reload that follows draws the page before its footer
		$this->triggered_do_cron_sync();

		wp_send_json_success( array() );
	}

	/**
	 * Renders the "Free trial" page.
	 */
	public function trial_view()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			return;
		}

		require_once plugin_dir_path( __FILE__ ).'views/trial_html.php';
	}

	public function dashboard_view()
	{
		// check user capabilities
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'dashboard_view -> missing user permission' );
			return false;
		}

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();
		$MyAgilePrivacyRegulationHelper = new MyAgilePrivacyRegulationHelper();
		$site_and_policy_settings = $MyAgilePrivacyRegulationHelper->getSiteAndPolicySettings();
		$rconfig = MyAgilePrivacy::get_rconfig();

		$settings_menu_link = admin_url( 'edit.php?post_type=my-agile-privacy-c&page=my-agile-privacy-c_settings' );
		$cookie_list_menu_link = admin_url( 'edit.php?post_type=my-agile-privacy-c&&post_status=publish' );
		$policy_assistant_menu_link = admin_url( 'edit.php?post_type=my-agile-privacy-c&page=my-agile-privacy-c_guided_wizard' );

		if( !empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) &&
			strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] )== 'xmlhttprequest' )
		{
			exit();
		}

		$css_compatibility_fix = false;

		if( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '4.2', '<' ) )
		{
			$css_compatibility_fix = true;
		}

		$locale = MyAgilePrivacy::get_locale();

		global $wpdb;

		//get global integrity checks
		$global_integrity_checks = MyAgilePrivacy::getGlobalIntegrityChecks( 'frontend' );

		$is_on = isset( $the_settings['is_on'] ) ? $the_settings['is_on'] : false;

		// Secure queries using prepared statements
		$cookie_published_count = $wpdb->get_var(
		    $wpdb->prepare(
		        "SELECT COUNT(DISTINCT pm.meta_value)
		         FROM {$wpdb->posts} p
		         INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
		         WHERE p.post_type = %s
		           AND p.post_status = %s
		           AND pm.meta_key = %s",
		        MAP_POST_TYPE_COOKIES,
		        'publish',
		        '_map_api_key'
		    )
		);
		$last_scan_date_human = '-';

		$scan_runtime = MyAgilePrivacy::get_scan_runtime();

		if( $scan_runtime['last_scan_date_internal'] )
		{
			$last_scan_date_human = $scan_runtime['last_scan_date_internal'];

			$wp_date_format = MyAgilePrivacy::get_option( 'date_format', null );

			if( $wp_date_format )
			{
				if( function_exists( 'wp_date' ) )
				{
					$last_scan_date_human = wp_date( $wp_date_format, $scan_runtime['last_scan_date_internal'] );
				}
				else
				{
					$last_scan_date_human = date_i18n( $wp_date_format, $scan_runtime['last_scan_date_internal'] );
				}
			}
		}

		$regulation_selected = $MyAgilePrivacyRegulationHelper->getRegulationsSelected( true );
		$regulation_suspended = $MyAgilePrivacyRegulationHelper->getRegulationsSuspended( true );

		require_once plugin_dir_path( __FILE__ ).'views/dashboard_html.php';
	}

	/**
	* Help Desk report view
	*/
	public function helpdesk_view()
	{
		// check user capabilities
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'helpdesk_view -> missing user permission' );
			return false;
		}

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();
		$MyAgilePrivacyRegulationHelper = new MyAgilePrivacyRegulationHelper();
		$site_and_policy_settings = $MyAgilePrivacyRegulationHelper->getSiteAndPolicySettings();
		$rconfig = MyAgilePrivacy::get_rconfig();

		if( !empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) &&
			strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] )== 'xmlhttprequest' )
		{
			exit();
		}

		$css_compatibility_fix = false;

		if( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '4.2', '<' ) )
		{
			$css_compatibility_fix = true;
		}

		require_once plugin_dir_path( __FILE__ ).'views/helpdesk_html.php';
	}


	public function translations_view()
	{
		// check user capabilities
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'translations_view -> missing user permission' );
			return false;
		}

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();
		$MyAgilePrivacyRegulationHelper = new MyAgilePrivacyRegulationHelper();
		$site_and_policy_settings = $MyAgilePrivacyRegulationHelper->getSiteAndPolicySettings();
		$templateConfig = $MyAgilePrivacyRegulationHelper->getTemplateConfig();
		$rconfig = MyAgilePrivacy::get_rconfig();

		if( !empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) &&
			strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] )== 'xmlhttprequest' )
		{
			exit();
		}

		$css_compatibility_fix = false;

		if( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '4.2', '<' ) )
		{
			$css_compatibility_fix = true;
		}

		$the_translations = MyAgilePrivacy::getFixedTranslations();

		$iab_tcf_context = false;

		if(
			$rconfig &&
			isset( $rconfig['allow_iab'] ) &&
			$rconfig['allow_iab'] == 1 &&
			$the_settings['enable_iab_tcf']
		)
		{
			$iab_tcf_context = true;
		}

		$no_cookies = false;

		$post_status_to_search = array( 'publish' );

		$cc_args = array(
			'posts_per_page'   	=> 	1,
			'post_type'        	=>	MAP_POST_TYPE_COOKIES,
			'post_status' 		=> 	$post_status_to_search,
			'fields'           	=> 	'ids',
			'no_found_rows'    	=> 	true,
		);

		$cc_query = new WP_Query( $cc_args );

		if( !$cc_query->have_posts() )
		{
			$no_cookies = true;
		}

		$show_lpd = false;
		if( isset( $templateConfig['map_lpd_text'] ) && $templateConfig['map_lpd_text'] == 1 )
		{
			$show_lpd = true;
		}

		$mapx_items = array();

		if( is_plugin_active( 'myagilepixel/myagilepixel.php' ) )
		{
			$added_first_layer_text_skip = false;

			$logic_check = 'basic';

			if( defined( 'MAPX_PLUGIN_VERSION' ) && version_compare( MAPX_PLUGIN_VERSION, '3.0.9', '>=' ) )
			{
				$logic_check = 'detailed';

				if( defined( 'MAPX_added_first_layer_text_skip' ) && MAPX_added_first_layer_text_skip )
				{
					$added_first_layer_text_skip = true;
				}
			}

			if( !$added_first_layer_text_skip )
			{
				if( $logic_check == 'basic' )
				{
					if( defined( 'MAPX_my_agile_pixel_ga_on' ) )
					{
						$mapx_items[] = 'ga_4_version';
					}

					if( defined( 'MAPX_my_agile_pixel_fbq_on' ) )
					{
						$mapx_items[] = 'facebook_remarketing';
					}

					if( defined( 'MAPX_my_agile_pixel_tiktok_on' ) )
					{
						$mapx_items[] = 'tiktok_pixel';
					}
				}
				elseif( $logic_check == 'detailed' )
				{
					if( defined( 'MAPX_my_agile_pixel_ga_on' ) &&
						defined( 'MAPX_my_agile_pixel_ga_on_anonymous' ) &&
						MAPX_my_agile_pixel_ga_on_anonymous )
					{
						$mapx_items[] = 'ga_4_version';
					}

					if( defined( 'MAPX_my_agile_pixel_fbq_on' ) &&
						defined( 'MAPX_my_agile_pixel_fbq_on_anonymous' ) &&
						MAPX_my_agile_pixel_fbq_on_anonymous )
					{
						$mapx_items[] = 'facebook_remarketing';
					}

					if( defined( 'MAPX_my_agile_pixel_tiktok_on' ) &&
						defined( 'MAPX_my_agile_pixel_tiktok_on_anonymous' ) &&
						MAPX_my_agile_pixel_tiktok_on_anonymous )
					{
						$mapx_items[] = 'tiktok_pixel';
					}
				}
			}
		}

		$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

		require_once plugin_dir_path( __FILE__ ).'views/translations_html.php';
	}


	/**
	* Admin page html callback
	 * @access   public
	*/
	public function admin_page_html()
	{
		// check user capabilities
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'admin_page_html -> missing user permission' );
			return false;
		}

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();

		$map_ab_state  = function_exists( 'map_call_advanced_get_ab_state' ) ? map_call_advanced_get_ab_state() : array( 'running' => false, 'panel_url' => '' );
		$map_ab_locked = ( isset( $map_ab_state['running'] ) && $map_ab_state['running'] );

		$MyAgilePrivacyRegulationHelper = new MyAgilePrivacyRegulationHelper();
		$site_and_policy_settings = $MyAgilePrivacyRegulationHelper->getSiteAndPolicySettings();

		//clean colors
		$param_to_clean = array(
			'background',
			'background_field',
			'heading_background_color',
			'heading_text_color',
			'text',
			'button_accept_link_color',
			'button_accept_button_color',
			'button_reject_link_color',
			'button_reject_button_color',
			'button_customize_link_color',
			'button_customize_button_color',
			'map_inline_notify_color',
			'map_inline_notify_background',
		);

		foreach( $the_settings as $k => &$v )
		{
			if( is_array( $param_to_clean ) &&
				in_array( $k, $param_to_clean ) )
			{
				$v = MyAgilePrivacy::clean_hex_color( $v );
			}
		}

		$rconfig = MyAgilePrivacy::get_rconfig();

		if( !( isset( $rconfig ) &&
				isset( $rconfig['disable_install_counter'] ) &&
				$rconfig['disable_install_counter'] == 1 ) )
		{
			global $map_stats;

			$map_stats = MyAgilePrivacy::get_option( MAP_PLUGIN_STATS, null );
		}

		if( !empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) &&
			strtolower( $_SERVER['HTTP_X_REQUESTED_WITH'] )== 'xmlhttprequest' )
		{
			exit();
		}

		$wasm_environment = false;

		if( isset( $_SERVER ) &&
			isset( $_SERVER['SERVER_SOFTWARE'] ) &&
			$_SERVER['SERVER_SOFTWARE'] == 'PHP.wasm'
		)
		{
			$wasm_environment = true;
		}

		$css_compatibility_fix = false;

		if( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '4.2', '<' ) )
		{
			$css_compatibility_fix = true;
		}

		$translation_menu_link = admin_url( 'edit.php?post_type=my-agile-privacy-c&page=my-agile-privacy-c_translations' );
		$policy_assistant_menu_link = admin_url( 'edit.php?post_type=my-agile-privacy-c&page=my-agile-privacy-c_guided_wizard' );

		$the_translations = MyAgilePrivacy::getFixedTranslations();
		$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

		$selected_lang = MyAgilePrivacy::getCurrentLang4Char();

		require_once plugin_dir_path( __FILE__ ).'views/admin_page_html.php';
	}

	/**
	* Function for outputting action link ( wp plugins area)
	 * @access   public
	*/
	public function plugin_action_links( $links )
	{
		$links[] = '<a href="'. get_admin_url( null, 'edit.php?post_type='.MAP_POST_TYPE_COOKIES.'&page=my-agile-privacy-c_settings' ) .'&page=my-agile-privacy-c_dashboard">'.wp_kses_post( __( 'Dashboard', 'MAP_txt' ) ).'</a>';
		$links[] = '<a href="'. get_admin_url( null, 'edit.php?post_type='.MAP_POST_TYPE_COOKIES.'&page=my-agile-privacy-c_settings' ) .'">'.wp_kses_post( __( 'Settings', 'MAP_txt' ) ).'</a>';
		$links[] = '<a href="' . esc_url( MAP_Helpdesk_Links::get( 'contact' ) ) . '" target="_blank">'.wp_kses_post( __( 'Support', 'MAP_txt' ) ).'</a>';
		$links[] = '<a href="' . esc_url( MAP_Helpdesk_Links::get( 'changelog' ) ) . '" target="_blank">'.wp_kses_post( __( 'Changelog', 'MAP_txt' ) ).'</a>';

		return $links;
	}

	//Remove WPML's language box
	public function remove_wpml_metaboxes()
	{
		global $post;

		//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'remove_wpml_metaboxes' );

		if( isset( $post->post_type ) && $post->post_type === MAP_POST_TYPE_COOKIES )
		{
			 remove_meta_box('icl_div_config', $post->post_type, 'normal');  // Remove WPML's language box
		}

		if( isset( $post->post_type ) && $post->post_type === MAP_POST_TYPE_POLICY )
		{
			 remove_meta_box('icl_div_config', $post->post_type, 'normal');  // Remove WPML's language box
		}
	}

	/**
	* Admin Init: locale and custom meta boxes
	 * @access   public
	*/
	public function admin_init_and_add_meta_box()
	{
		$this->set_locale();

		$this->remove_wpml_metaboxes();

		//add metabox (cookies)
		add_meta_box( "_map_remote_id",wp_kses_post( __( 'Cookie ID', 'MAP_txt' ) ), array( $this, "metabox_map_remote_id" ), MAP_POST_TYPE_COOKIES, "side", "default" );
		add_meta_box( "_map_name",wp_kses_post( __( 'Cookie Name', 'MAP_txt' ) ), array( $this, "metabox_map_name" ), MAP_POST_TYPE_COOKIES, "side", "default" );
		add_meta_box( "_map_is_free",wp_kses_post( __( 'Free Available', 'MAP_txt' ) ), array( $this, "metabox_is_free" ), MAP_POST_TYPE_COOKIES, "side", "default" );
		add_meta_box( "_map_is_necessary",wp_kses_post( __( 'Is necessary?', 'MAP_txt' ) ), array( $this, "metabox_map_is_necessary" ), MAP_POST_TYPE_COOKIES, "side", "default" );
		add_meta_box( "_map_page_reload_on_user_consent",wp_kses_post( __( 'Requires page reload on user acceptance?', 'MAP_txt' ) ), array( $this, "metabox_map_page_reload_on_user_consent" ), MAP_POST_TYPE_COOKIES, "side", "default" );
		add_meta_box( "_map_allow_sync",wp_kses_post( __( 'Allow updates?', 'MAP_txt' ) ), array( $this, "metabox_map_allow_sync" ), MAP_POST_TYPE_COOKIES, "side", "default" );
		add_meta_box( "_map_script_installation",wp_kses_post( __( 'Script Installation', 'MAP_txt' ) ), array( $this, "metabox_script_installation" ), MAP_POST_TYPE_COOKIES, "advanced", "default" );

		//add metabox (policies)
		add_meta_box( "_map_allow_sync",wp_kses_post( __( 'Allow updates?', 'MAP_txt' ) ), array( $this, "metabox_map_allow_sync" ), MAP_POST_TYPE_POLICY, "side", "default" );

		//hide metabox
		remove_meta_box( '_map_remote_id', MAP_POST_TYPE_COOKIES, 'side' );
		remove_meta_box( '_map_name', MAP_POST_TYPE_COOKIES, 'side' );
		remove_meta_box( '_map_is_free', MAP_POST_TYPE_COOKIES, 'side' );

		//db version handling
		$db_version = MyAgilePrivacy::get_option( MAP_PLUGIN_DB_VERSION, null );

		if( !$db_version )
		{
			MyAgilePrivacy::update_option( MAP_PLUGIN_DB_VERSION, MAP_PLUGIN_DB_VERSION_NUMBER );
		}
		elseif( is_scalar( $db_version ) && MyAgilePrivacy::intvalPhp8( $db_version ) < 2 &&
			!( defined( 'DOING_AJAX' ) && DOING_AJAX ) && MyAgilePrivacy::map_can_edit() )
		{
			$this->map_iab_module_gate();
		}
		elseif( is_scalar( $db_version ) && MyAgilePrivacy::intvalPhp8( $db_version ) < 3 &&
			!( defined( 'DOING_AJAX' ) && DOING_AJAX ) && MyAgilePrivacy::map_can_edit() )
		{
			self::map_retire_us_notices();
		}
	}

	/**
	 * Removes the persistent notices no longer in use, then refreshes the cached pages once.
	 */
	private static function map_retire_us_notices()
	{
		if( class_exists( 'MAP_Admin_Notice_Manager' ) )
		{
			$manager = MAP_Admin_Notice_Manager::instance();

			foreach( array( 'map_us_sens_attestation_missing', 'map_us_sens_mechanism_missing', 'map_ccpa_limit_own_notice', 'map_us_cpa_refusal_unrecorded', 'map_ccpa_optout_tools_off' ) as $notice_id )
			{
				$manager->remove( $notice_id );
			}
		}

		MyAgilePrivacy::update_option( MAP_PLUGIN_DB_VERSION, 3 );
		MyAgilePrivacy::flush_json_cache();
		MyAgilePrivacy::schedule_page_cache_flush();
	}

	/**
	 * Moves the stored version on once the local advertising module is the current one.
	 */
	private function map_iab_module_gate()
	{
		$since_key = MAP_PLUGIN_DB_KEY_PREFIX . '_iab_gate_since';
		$state     = self::map_local_iab_module_state();
		$since     = MyAgilePrivacy::get_option( $since_key, null );
		$since     = is_scalar( $since ) ? MyAgilePrivacy::intvalPhp8( $since ) : 0;

		$waiting = ( 'old' === $state || 'missing' === $state );

		if( 'missing' === $state && $since > 0 )
		{
			$last = MyAgilePrivacy::get_option( MAP_PLUGIN_DO_SYNC_LAST_EXECUTION, null );
			$last = is_scalar( $last ) ? MyAgilePrivacy::intvalPhp8( $last ) : 0;

			// a sync ended since the first check and left no local copy
			if( $last > $since )
			{
				if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'map_iab_module_gate: no local module after a sync, gate passed' );

				$waiting = false;
			}
		}

		if( $waiting && $since > 0 && time() - $since > DAY_IN_SECONDS )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'map_iab_module_gate: local module still not current after a day, gate passed' );

			$waiting = false;
		}

		if( !$waiting )
		{
			MyAgilePrivacy::update_option( MAP_PLUGIN_DB_VERSION, 2 );
			delete_option( $since_key );
			MyAgilePrivacy::schedule_page_cache_flush();
			return;
		}

		if( $since <= 0 )
		{
			MyAgilePrivacy::update_option( $since_key, time() );
		}

		if( get_transient( 'map_iab_gate_retry' ) )
		{
			return;
		}

		set_transient( 'map_iab_gate_retry', 1, HOUR_IN_SECONDS );

		// a missing copy is fetched by the sync as it is
		if( 'missing' === $state )
		{
			MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
			return;
		}

		// aged, so that the sync replaces it once the new one is in hand
		$directory = MyAgilePrivacy::get_base_directory_for_cache();
		$file      = $directory ? $directory . 'MyAgilePrivacyIabTCF.js' : '';

		if( '' === $file || !function_exists( 'touch' ) || !@touch( $file, time() - 2 * DAY_IN_SECONDS ) )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'map_iab_module_gate: local module not aged, no sync asked' );
			return;
		}

		clearstatcache( true, $file );

		MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
	}

	/**
	 * State of the advertising module that pages load from the local copy: 'current', 'old', 'missing' before a sync fetched it, or 'skip' when they do not load it from there.
	 */
	private static function map_local_iab_module_state()
	{
		$settings = MyAgilePrivacy::get_settings();
		$rconfig  = MyAgilePrivacy::get_rconfig();

		$local = ( isset( $settings['pa'] ) && MyAgilePrivacy::looseEqualsPhp8( $settings['pa'], 1 ) &&
			!empty( $settings['enable_iab_tcf'] ) &&
			is_array( $rconfig ) && isset( $rconfig['allow_iab'] ) && MyAgilePrivacy::looseEqualsPhp8( $rconfig['allow_iab'], 1 ) &&
			!( isset( $rconfig['forbid_local_js_caching'] ) && MyAgilePrivacy::looseEqualsPhp8( $rconfig['forbid_local_js_caching'], 1 ) ) );

		$directory = MyAgilePrivacy::get_base_directory_for_cache();
		$file      = $directory ? $directory . 'MyAgilePrivacyIabTCF.js' : '';

		if( !$local || '' === $file )
		{
			return 'skip';
		}

		if( !is_file( $file ) )
		{
			return 'missing';
		}

		$content = @file_get_contents( $file );

		if( !is_string( $content ) || !preg_match( '/^\/\/ Version: ([0-9]+(?:\.[0-9]+)*)/', $content, $matches ) )
		{
			return 'old';
		}

		$min = MyAgilePrivacy::site_manifest_min_version( 'iab' );

		return ( '' !== $min && version_compare( $matches[1], $min, '>=' ) && false !== strpos( $content, 'MAPIABTCF_acceptAllSkips' ) ) ? 'current' : 'old';
	}



	/**
	* metabox render function: remote_id
	* @access   public
	*/
	public function metabox_map_remote_id()
	{
		global $post;

		if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
		{
			return;
		}

		$custom = get_post_custom( $post->ID );

		$_map_remote_id = ( isset( $custom["_map_remote_id"][0] ) ) ? $custom["_map_remote_id"][0] : '';

		?>
		<label>Cookie ID:</label>
		<input
			name="_map_remote_id"
			value="<?php echo esc_attr( $_map_remote_id ); ?>"
			class="map-w-95" />
		<?php
	}

	/**
	 * metabox render function: name
	 * @access   public
	*/
	public function metabox_map_name()
	{
		global $post;

		if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
		{
			return;
		}

		$custom = get_post_custom( $post->ID );
		$_map_name = ( isset( $custom["_map_name"][0] ) ) ? $custom["_map_name"][0] : '';
		?>
		<label>Cookie Name:</label>
		<input
			name="_map_name"
			value="<?php echo esc_attr( $_map_name ); ?>"
			class="map-w-95" />
		<?php
	}

	/**
	 * metabox render function: is_free
	 * @access   public
	*/
	public function metabox_is_free()
	{
		global $post;

		if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
		{
			return;
		}

		$custom = get_post_custom( $post->ID );
		$_map_is_free = ( isset( $custom["_map_is_free"][0] ) ) ? $custom["_map_is_free"][0] : '';
		?>
		<label>Is Free:</label>
		<input
			name="_map_is_free"
			value="<?php echo esc_attr( $_map_is_free ); ?>"
			class="map-w-95" />
		<?php
	}

	public function metabox_map_page_reload_on_user_consent()
	{
		global $post;

		if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
		{
			return;
		}

		$custom = get_post_custom( $post->ID );
		$selected = ( isset( $custom["_map_page_reload_on_user_consent"][0] ) ) ? $custom["_map_page_reload_on_user_consent"][0] : '';

		?>
		<label class="mt-2" for="_map_page_reload_on_user_consent"><?php echo wp_kses_post( __( "Requires page reload on user acceptance?", 'MAP_txt' ) ); ?></label>
		<br>

		<select
			class="mt-2 mb-2"
			name='_map_page_reload_on_user_consent'
			id='_map_page_reload_on_user_consent'>
			<?php $post_types = array(
				'1'	=>	esc_attr( __( 'Yes', 'MAP_txt' ) ),
				'0'	=> 	esc_attr( __( 'No', 'MAP_txt' ) ),
			);
			foreach( $post_types as $key => $post_type ): ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php if( $selected == esc_attr( $key ) ):?>selected<?php endif; ?>><?php echo esc_html( $post_type ); ?></option>
			<?php endforeach; ?>
		</select>

		<p><?php echo wp_kses_post( __( "If this setting is enabled, the first-time activation by the user will trigger a page reload.", 'MAP_txt' ) ); ?><br>
			<?php echo wp_kses_post( __( "This setting does not apply if the cookie is set as 'necessary'.", 'MAP_txt' ) ); ?>
		</p>

		<?php
	}


	/**
	 * metabox render function: allow_sync
	 * @access   public
	*/
	public function metabox_map_allow_sync()
	{
		global $post;

		if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
		{
			return;
		}

		$custom = get_post_custom( $post->ID );

		$map_remote_id = ( isset( $custom["_map_remote_id"][0] ) ) ? $custom["_map_remote_id"][0] : '';

		if( $map_remote_id ):

		$selected = ( isset( $custom["_map_allow_sync"][0] ) ) ? $custom["_map_allow_sync"][0] : '';

		?>
		<label class="mt-2" for="_map_allow_sync"><?php echo wp_kses_post( __( "Allow automatic updates ?", 'MAP_txt' ) ); ?></label>
		<br>

		<select
			class="mt-2 mb-2"
			name='_map_allow_sync'
			id='_map_allow_sync'>
			<?php $post_types = array(
				'1'	=>	esc_attr( __( 'Yes', 'MAP_txt' ) ),
				'0'	=> 	esc_attr( __( 'No', 'MAP_txt' ) ),
			);
			foreach( $post_types as $key => $post_type ): ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php if( $selected == esc_attr( $key ) ):?>selected<?php endif; ?>><?php echo esc_html( $post_type ); ?></option>
			<?php endforeach; ?>
		</select>


		<p><?php echo wp_kses_post( __( "If enabled, this will auto update this element text. Disable it if you would to change the text and keep it unchanged.", 'MAP_txt' ) ); ?></p>
		<?php
		else:
		?>
		<p><?php echo wp_kses_post( __( "This setting is unavailable on custom added cookie", 'MAP_txt' ) ); ?>.</p>
		<?php
		endif;
	}


	/**
	 * metabox render function: is_necessary
	 * @access   public
	*/
	public function metabox_map_is_necessary()
	{
		global $post;

		if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
		{
			return;
		}

		$custom = get_post_custom( $post->ID );

		$selected = ( isset( $custom["_map_is_necessary"][0] ) ) ? $custom["_map_is_necessary"][0] : '';

		$is_google_analytics_like = ( isset( $custom["_map_api_key"] ) &&
			isset( $custom["_map_api_key"][0] ) &&
			( 	$custom["_map_api_key"][0] == 'google_analytics' ||
				$custom["_map_api_key"][0] == 'my_agile_pixel_ga' )
			) ? true : false;

		$is_video_key = ( isset( $custom["_map_api_key"] ) &&
			isset( $custom["_map_api_key"][0] ) &&
			in_array( $custom["_map_api_key"][0], array( 'youtube', 'vimeo' ), true )
			) ? true : false;

		?>
		<div <?php if( $is_google_analytics_like || $is_video_key ) echo 'class="map-hidden"';?>>

			<label class="mt-2" for="_map_is_necessary"><?php echo wp_kses_post( __( "Is necessary?", 'MAP_txt' ) ); ?></label>

			<br>

			<select
				class="mt-2 mb-2"
				name='_map_is_necessary'
				id='_map_is_necessary'>
				<?php $post_types = array( 'necessary', 'not-necessary' );
				foreach( $post_types as $post_type ): ?>
				<option value="<?php echo esc_attr( $post_type ); ?>" <?php if( $selected == esc_attr( $post_type ) ):?>selected<?php endif; ?>><?php echo esc_html( $post_type ); ?></option>
				<?php endforeach; ?>
			</select>

			<p>
				<?php echo wp_kses_post( __( 'Setting the cookie as "necessary" will disable the preventive blocking, making the tool always active regardless of user consent.', 'MAP_txt' ) ); ?><br>
				<?php echo wp_kses_post( __( 'Setting the cookie as "not necessary" will activate the cookie only upon user consent.', 'MAP_txt' ) ); ?><br>
				<?php

					if( isset( $custom["_map_suggested_is_necessary"] ) &&
						isset( $custom["_map_suggested_is_necessary"][0] )
					)
					{
						echo wp_kses_post( __( 'Suggested value for this Cookie', 'MAP_txt' ) ).':<b> '.esc_html( $custom["_map_suggested_is_necessary"][0] ).'</b>.';
					}
				?>
			</p>

		</div>

		<?php

		if( $is_google_analytics_like )
		{
			echo '<p>'.wp_kses_post( __( 'Managed setting via Privacy Settings ▸ Consent ▸ Google Consent Mode v2', 'MAP_txt' ) ).'</p>';
		}

		if( $is_video_key )
		{
			echo '<p>'.wp_kses_post( __( 'Managed setting via Privacy Settings ▸ Cookie Shield ▸ Video privacy mode', 'MAP_txt' ) ).'</p>';
		}
	}

	/**
	 * metabox render function: installation method
	 * @access   public
	*/
	public function metabox_script_installation()
	{
		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/my-agile-privacy-admin.js', array( 'jquery' ,'wp-color-picker' ), $this->version, false );

		wp_localize_script( $this->plugin_name, 'map_ajax',
			array(
				'ajax_url' 						=> admin_url( 'admin-ajax.php' ),
				'security' 						=> wp_create_nonce( 'check_license_status' ),
		) );

		global $post;

		if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
		{
			return;
		}

		$custom = get_post_custom( $post->ID );

		$locale = MyAgilePrivacy::get_locale();

		$_map_is_readonly = ( isset( $custom["_map_is_readonly"][0] ) ) ? $custom["_map_is_readonly"][0] : false;

		$_map_auto_detected = ( isset( $custom["_map_auto_detected"][0] ) ) ? $custom["_map_auto_detected"][0] : 0;
		$_map_auto_detected_override = ( isset( $custom["_map_auto_detected_override"][0] ) ) ? intval( $custom["_map_auto_detected_override"][0] ) : 0;

		$_map_installation_type = ( isset( $custom["_map_installation_type"][0] ) ) ? $custom["_map_installation_type"][0] : '';
		$_map_code = ( isset( $custom["_map_code"][0] ) ) ? $custom["_map_code"][0] : '';
		$_map_noscript = ( isset( $custom["_map_noscript"][0] ) ) ? $custom["_map_noscript"][0] : '';
		$_map_raw_code = ( isset( $custom["_map_raw_code"][0] ) ) ? $custom["_map_raw_code"][0] : '';
		$_map_help_url = ( isset( $custom["_map_help_url"][0] ) ) ? $custom["_map_help_url"][0] : '';
		$_map_api_key = ( isset( $custom["_map_api_key"][0] ) ) ? $custom["_map_api_key"][0] : '';
		$_map_js_dependencies = ( isset( $custom["_map_js_dependencies"][0] ) ) ? $custom["_map_js_dependencies"][0] : '';
		?>

		<?php

			if( $_map_is_readonly ):

		?>
			<div id="my_agile_privacy_backend" class="MAP_cookieWrapperEdit">

				<?php echo wp_kses_post( __( "This Cookie is reserved by the system and it is not possible to associate other scripts with its execution.", 'MAP_txt' ) ); ?>
			</div>

		<?php

			else:
		?>

			<div id="my_agile_privacy_backend" class="MAP_cookieWrapperEdit">

			<?php

				$addedClass = '';
				if( $_map_auto_detected ):

				$addedClass = 'displayNone';
			?>

				<div>
					<?php echo wp_kses_post( __( "Warning: this cookie has been detected automatically and usually you shouldn't need to install other code.", 'MAP_txt' ) ); ?>
				</div>

				<div class="row mt-3 mb-2">

					<div class="col-sm-12">

						<div class="styled_radio d-inline-flex">
							<div class="round d-flex me-12">

								<input type="hidden" name="_map_auto_detected_override" value="0" id="_map_auto_detected_override_no">

								<input
									name="_map_auto_detected_override"
									type="checkbox"
									value="1"
									id="_map_auto_detected_override"
									class="hideShowInput"
									data-hide-show-ref="map_auto_detected_override_wrapper"
									<?php checked( $_map_auto_detected_override, true ); ?>>

								<label for="_map_auto_detected_override" class="round-label"><span class="me-3 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( "Add custom code anyway.", 'MAP_txt' ) ); ?></label>
							</div>
						</div> <!-- ./ styled_radio -->

					</div>
				</div> <!-- row -->


			<?php
				endif;
			?>

				<div class="row mb-3 MAP_cookieWrapperEdit map_auto_detected_override_wrapper <?php echo esc_attr( $addedClass ) ; ?>" data-value="1">

					<div class="col-sm-12">

						<label for="_map_installation_type" class="col-form-label"><b><?php echo wp_kses_post( __( "Script Installation type", 'MAP_txt' ) ); ?></b></label>

						<div class="col-sm-7">

							<select
								id="_map_installation_type"
								name="_map_installation_type"
								class="form-control hideShowInput"
								data-hide-show-ref="map_installation_type_wrapper">
								<?php

								$valid_options = array(

									'js_noscript'		=>	array( 'label' => esc_attr( __( 'JavaScript-Noscript code', 'MAP_txt' ) ),
																			'selected' => false ),
									'raw_code'			=>	array( 'label' => esc_attr( __( 'Raw code', 'MAP_txt' ) ),
																			'selected' => false ),
								);

								$selected_value = $_map_installation_type;

								if( isset( $valid_options[ $_map_installation_type ] ) )
								{
									$valid_options[ $selected_value ]['selected'] = true;
								}

								foreach( $valid_options as $key => $data )
								{
									if( $data['selected'] )
									{
										?>
										<option value="<?php echo esc_attr( $key ); ?>" selected><?php echo esc_attr( $data['label'] ); ?></option>
										<?php
									}
									else
									{
										?>
										<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_attr( $data['label'] ); ?></option>
										<?php
									}
								}

								?>
							</select>

						</div>

						<?php
							if( $_map_api_key ):
						?>

							<p class="mt-3">
								 <?php
								 echo wp_kses_post( __( "The API KEY for this cookie is", 'MAP_txt' ) );
								 echo ' <b>'.esc_html( $_map_api_key ).'</b>.<br>';
								 echo wp_kses_post( __( "You will need this only for advanced installation", 'MAP_txt' ) );
								 ?>.
							</p>

						<?php
							endif;
						?>

						<?php
							if( $locale && $locale == 'it_IT' && $_map_help_url ):
						?>

							<p>
								<a target="blank" href="<?php echo esc_url( $_map_help_url); ?>"><?php echo wp_kses_post( __( "Need help ? See this cookie installation guide", 'MAP_txt' ) ); ?></a>
							</p>

						<?php
							endif;
						?>

					</div>


					<div class="map_installation_type_wrapper displayNone" data-value="js_noscript">

						<label for="_map_code"><b><?php echo wp_kses_post( __( "Custom JavaScript Code", 'MAP_txt' ) ); ?></b></label>

						<div class="position-relative code-block-container code-block-container-small mb-4">
							<textarea id="_map_code" name="_map_code" class="code-editor code-editor-small" spellcheck="false"><?php echo esc_attr( $_map_code ); ?></textarea>

							<pre class="line-numbers code-viewer code-viewer-small"><code class="language-js"><?php echo esc_attr( $_map_code ); ?></code></pre>
						</div>

						<label for="_map_noscript"><b><?php echo wp_kses_post( __( "Noscript Code", 'MAP_txt' ) ); ?></b></label>

						<div class="position-relative code-block-container code-block-container-small">
							<textarea id="_map_noscript" name="_map_noscript" class="code-editor code-editor-small" spellcheck="false"><?php echo esc_attr( $_map_noscript ); ?></textarea>

							<pre class="code-viewer code-viewer-small"><code class="line-numbers language-html"><?php echo esc_attr( $_map_noscript ); ?></code></pre>
						</div>

					</div>

					<div class="map_installation_type_wrapper displayNone" data-value="raw_code">

						<label for="_map_raw_code"><b><?php echo wp_kses_post( __( "Raw Html Code", 'MAP_txt' ) ); ?></b></label>

						<div class="position-relative code-block-container code-block-container-small">
							<textarea id="_map_raw_code" name="_map_raw_code" class="code-editor code-editor-small" spellcheck="false"><?php echo esc_attr( $_map_raw_code ); ?></textarea>

							<pre class="line-numbers code-viewer code-viewer-small"><code class="language-html"><?php echo esc_attr( $_map_raw_code ); ?></code></pre>
						</div>
					</div>
				</div>

				<?php

					$map_widget_langs = array();

					if( $_map_api_key )
					{
						$map_widget_context = MyAgilePrivacy::getCurrentAndSupportedLanguages();
						$map_widget_texts   = MyAgilePrivacy::getFixedTranslations();

						foreach( $map_widget_context['supported_languages'] as $map_widget_code => $map_widget_data )
						{
							if( isset( $map_widget_texts[ $map_widget_code ]['blocked_element'] ) )
							{
								$map_widget_langs[ $map_widget_code ] = array(
									'label'	=>	ucfirst( $map_widget_data['en_label'] ),
									'text'	=>	$map_widget_texts[ $map_widget_code ]['blocked_element'],
								);
							}
						}

						//the visible list is empty until the language set is received
						if( empty( $map_widget_langs ) )
						{
							$map_widget_fallback = MyAgilePrivacy::normalizeLocaleTo4Char( get_locale() );

							if( !$map_widget_fallback ||
								!isset( $map_widget_texts[ $map_widget_fallback ]['blocked_element'] ) )
							{
								$map_widget_fallback = 'en_US';
							}

							$map_widget_all = MyAgilePrivacy::get_supported_languages();

							$map_widget_langs[ $map_widget_fallback ] = array(
								'label'	=>	isset( $map_widget_all[ $map_widget_fallback ]['en_label'] ) ? ucfirst( $map_widget_all[ $map_widget_fallback ]['en_label'] ) : $map_widget_fallback,
								'text'	=>	$map_widget_texts[ $map_widget_fallback ]['blocked_element'],
							);
						}
					}

				?>

				<?php if( $_map_api_key && !empty( $map_widget_langs ) ): ?>

					<div class="map-widget-generator mt-4">

						<button type="button" class="button-agile btn-md map-widget-generate-btn"><?php echo wp_kses_post( __( "Generate reconsent widget code", 'MAP_txt' ) ); ?></button>

						<div class="map-widget-panel displayNone mt-3">

							<p class="map-widget-note"><?php echo wp_kses_post( __( "Paste this code into your page where the blocked element appears. The notice is shown to visitors who have not accepted this cookie, and disappears on its own once they do.", 'MAP_txt' ) ); ?></p>

							<?php if( count( $map_widget_langs ) > 1 ): ?>

								<p class="map-widget-lang-row">
									<label for="map_widget_lang_select" class="me-2"><b><?php echo wp_kses_post( __( "Language", 'MAP_txt' ) ); ?></b></label>
									<select id="map_widget_lang_select" class="map-widget-lang-select mt-2 lh-sm">
										<?php foreach( $map_widget_langs as $map_widget_code => $map_widget_lang ): ?>
											<option value="<?php echo esc_attr( $map_widget_code ); ?>"><?php echo esc_html( $map_widget_lang['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</p>

							<?php endif; ?>

							<?php

								$map_widget_first = true;

								foreach( $map_widget_langs as $map_widget_code => $map_widget_lang )
								{
									$map_widget_snippet = '<div class="map_custom_notify map_api_key_'.$_map_api_key.' showConsentAgain mapShowItem">'."\n".$map_widget_lang['text']."\n".'</div>';

							?>

								<div class="map-widget-snippet<?php echo $map_widget_first ? '' : ' displayNone'; ?>" data-map-widget-lang="<?php echo esc_attr( $map_widget_code ); ?>">
									<pre class="map-widget-code language-html"><code class="language-html"><?php echo esc_html( $map_widget_snippet ); ?></code></pre>
								</div>

							<?php

									$map_widget_first = false;
								}

							?>

							<button type="button" class="button-agile btn-md map-widget-copy-btn" data-map-widget-copied="<?php echo esc_attr( __( "Copied", 'MAP_txt' ) ); ?>"><?php echo wp_kses_post( __( "Copy", 'MAP_txt' ) ); ?></button>

						</div>

					</div>

				<?php endif; ?>

				<?php if( $_map_api_key ): ?>

					<div class="map_js_dependencies_wrapper mt-4">
						<label><b><?php echo wp_kses_post( __( "Custom JavaScript dependencies", 'MAP_txt' ) ); ?></b></label>

						<span class="forbiddenWarning badge rounded-pill bg-danger metabox-pill d-none">
							<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
						</span>

						<div class="checkForbiddenArea">

							<p>
								<i><?php echo wp_kses_post( __( "Warning: this feature is intended for advanced users and developers.", 'MAP_txt' ) ); ?></i><br>
								<?php echo wp_kses_post( __( "If you are experiencing JavaScript errors with scripts dependent on this cookie, you can list them here by writing part of the source file path or part of the inline JavaScript code.", 'MAP_txt' ) ); ?><br>
								<?php echo wp_kses_post( __( "Thanks to this functionality, these scripts will be unblocked only after the user has accepted this cookie.", 'MAP_txt' ) ); ?>
							</p>

							<div id="map-ips-list-container" class="row dynamic_fields_container">
								<?php
								$_map_js_dependencies_array = json_decode( $_map_js_dependencies, true );

								if( is_array( $_map_js_dependencies_array ) &&
									!empty( $_map_js_dependencies_array ) ):
									foreach( $_map_js_dependencies_array as $the_item ):
										if( is_array( $the_item ) && isset( $the_item['value'] ) && !MyAgilePrivacy::looseEqualsPhp8( $the_item['value'], '' ) ):
								?>
										<div class="map-dependency-entry map-dynamic-entry mb-2 col-sm-12">
											<div class="input-group">

												<select
													class="form-select2"
													name="js_dependencies_type[]"
													aria-label="<?php echo esc_attr__( 'Dependency type', 'MAP_txt' ); ?>">
													<option value="js_patterns_src" <?php selected( isset( $the_item['type'] ) ? $the_item['type'] : '', 'js_patterns_src' ); ?>>JavaScript script src path</option>

													<option value="js_patterns_code" <?php selected( isset( $the_item['type'] ) ? $the_item['type'] : '', 'js_patterns_code' ); ?>>JavaScript inline code</option>
												</select>

												<input
													class="form-control is-valid"
													name="js_dependencies_field[]"
													value="<?php echo esc_attr( $the_item['value'] ); ?>" type="text"
													autocomplete="off"
													aria-label="<?php echo esc_attr__( 'Dependency value', 'MAP_txt' ); ?>"/>
												<button class="btn btn-danger map-btn-remove" type="button">-</button>
											</div>
										</div>
								<?php
										endif;
									endforeach;
								endif;
								?>

								<div class="map-dependency-entry map-dynamic-entry mb-2 col-sm-12">
									<div class="input-group">
										<select
											class="form-select"
											name="js_dependencies_type[]"
											aria-label="<?php echo esc_attr__( 'Dependency type', 'MAP_txt' ); ?>">
											<option value="js_patterns_src">JavaScript script src path</option>
											<option value="js_patterns_code">JavaScript inline code</option>
										</select>

										<input
											class="form-control"
											name="js_dependencies_field[]"
											type="text"
											autocomplete="off"
											aria-label="<?php echo esc_attr__( 'Dependency value', 'MAP_txt' ); ?>"/>
										<button class="btn btn-success map-btn-add" type="button">+</button>
									</div>
								</div>
							</div>
						</div>
					</div> <!-- map_js_dependencies_wrapper -->
				<?php endif; ?>
		<?php

			endif;
		?>

		<?php
	}


	/**
	 * function for custom metabox save (cookies)
	 * @access   public
	*/
	public function save_custom_metabox_cookies( $main_post_id )
	{
		global $post;

		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'save_custom_metabox_cookies -> missing user permission' );
			return false;
		}

		if( !isset( $_POST['_wpnonce'] ) || !wp_verify_nonce( $_POST['_wpnonce'], 'update-post_' . $main_post_id ) )
		{
			return false;
		}

		if( isset( $_POST["_map_remote_id"] ) )
		{
			update_post_meta( $main_post_id, "_map_remote_id", sanitize_text_field( $_POST["_map_remote_id"] ) );
		}

		if( isset( $_POST["_map_name"] ) )
		{
			update_post_meta( $main_post_id, "_map_name", sanitize_text_field( $_POST["_map_name"] ) );
		}

		if( isset( $_POST["_map_installation_type"] ) )
		{
			update_post_meta( $main_post_id, "_map_installation_type", sanitize_text_field( $_POST["_map_installation_type"] ) );
		}

		if( isset( $_POST["_map_code"] ) && is_string( $_POST["_map_code"] ) )
		{
			update_post_meta( $main_post_id, "_map_code", $this->sanitize_textarea_value( $_POST["_map_code"] ) );
		}

		if( isset( $_POST["_map_raw_code"] ) && is_string( $_POST["_map_raw_code"] ) )
		{
			update_post_meta( $main_post_id, "_map_raw_code", esc_html( $_POST["_map_raw_code"] ) );
		}

		if( isset( $_POST["_map_noscript"] ) && is_string( $_POST["_map_noscript"] ) )
		{
			update_post_meta( $main_post_id, "_map_noscript", esc_html( $_POST["_map_noscript"] ) );
		}

		if( isset( $_POST["_map_is_free"] ) )
		{
			update_post_meta( $main_post_id, "_map_is_free", sanitize_text_field( $_POST["_map_is_free"] ) );
		}

		if( isset( $_POST["_map_is_necessary"] ) )
		{
			update_post_meta( $main_post_id, "_map_is_necessary", sanitize_text_field( $_POST["_map_is_necessary"] ) );
		}

		if( isset( $_POST["_map_allow_sync"] ) )
		{
			update_post_meta( $main_post_id, "_map_allow_sync", sanitize_text_field( $_POST["_map_allow_sync"] ) );
		}

		if( isset( $_POST["_map_page_reload_on_user_consent"] ) )
		{
			update_post_meta( $main_post_id, "_map_page_reload_on_user_consent", intval( $_POST["_map_page_reload_on_user_consent"] ) );
		}

		if( isset( $_POST["_map_auto_detected_override"] ) )
		{
			update_post_meta( $main_post_id, "_map_auto_detected_override", intval( $_POST["_map_auto_detected_override"] ) );
		}

		if( isset( $_POST["js_dependencies_field"] ) &&
			isset( $_POST["js_dependencies_type"] ) &&
			is_array( $_POST["js_dependencies_field"] ) &&
			is_array( $_POST["js_dependencies_type"] ) )
		{
			$js_dependencies = array();

			foreach( $_POST['js_dependencies_field'] as $index => $value )
			{
				if( !is_string( $value ) )
				{
					continue;
				}

				$type = ( isset( $_POST['js_dependencies_type'][$index] ) && is_string( $_POST['js_dependencies_type'][$index] ) ) ? sanitize_text_field( $_POST['js_dependencies_type'][$index] ) : '';
				$value = str_replace( '"', '\"', stripslashes( sanitize_text_field( $value ) ) );
				if( !empty( $value ) )
				{
					$js_dependencies[] = array(
						'type' => $type,
						'value' => $value
					);
				}
			}

			$map_js_dependencies_json = wp_json_encode( $js_dependencies );

			if( false !== $map_js_dependencies_json )
			{
				update_post_meta( $main_post_id, '_map_js_dependencies', $map_js_dependencies_json );
			}
		}

		if( isset( $_POST["map_translations"] ) && is_array( $_POST["map_translations"] ) )
		{
			$translations = $_POST["map_translations"];
			$sanitized_translations = array();

			$stored_translations_raw = get_post_meta( $main_post_id, '_map_translations', true );
			$stored_translations = is_string( $stored_translations_raw ) ? json_decode( $stored_translations_raw, true ) : null;

			if( !is_array( $stored_translations ) )
			{
				$stored_translations = array();
			}

			$the_first_name = null;

			foreach( $translations as $lang_code => $translation)
			{
				if( !is_array( $translation ) )
				{
					if( isset( $stored_translations[ $lang_code ] ) && is_array( $stored_translations[ $lang_code ] ) )
					{
						$sanitized_translations[ $lang_code ] = $stored_translations[ $lang_code ];
					}

					continue;
				}

				$the_name = '';

				if( isset( $translation['name'] ) && is_string( $translation['name'] ) )
				{
					$the_name = sanitize_text_field( $translation['name'] );

					if( !$the_first_name && $the_name)
					{
						$the_first_name = $the_name;
					}
				}
				elseif( isset( $stored_translations[ $lang_code ]['name'] ) )
				{
					$the_name = $stored_translations[ $lang_code ]['name'];
				}

				$sanitized_translations[ $lang_code ] = array(
					'name' 	=> 	$the_name,
					'text' 	=> 	( isset( $translation['text'] ) && is_string( $translation['text'] ) ) ? wp_kses_post( $translation['text'] ) : ''
				);
			}

			$json_translations = wp_json_encode( $sanitized_translations );

			if( false !== $json_translations )
			{
				update_post_meta( $main_post_id, '_map_translations', wp_slash( $json_translations ) );
			}

			//title align for manually added cookies
			$main_post = get_post( $main_post_id );
			$_map_remote_id_value = get_post_meta( $main_post_id, '_map_remote_id', true);

			if( $the_first_name &&
				empty( $_map_remote_id_value ) )
			{
				$updated_post = array(
					'ID'         => $main_post_id,
					'post_title' => $the_first_name,
				);

				//for preserving infinite loop due to wp_update_post hooks
				static $is_updating = false;

				if( $is_updating )
				{
					return;
				}

				$is_updating = true;
				$result = wp_update_post( $updated_post );
				$is_updating = false;
			}
		}

	    // Invalidate the JSON cache since cookie data has changed
	    MyAgilePrivacy::flush_json_cache();
	}

	/**
	 * Locks the post status of policy entries for non-admin users.
	 */
	public function map_lock_policy_status( $data, $postarr )
	{
		if( !isset( $data['post_type'] ) || $data['post_type'] !== MAP_POST_TYPE_POLICY )
		{
			return $data;
		}

		if( empty( $postarr['ID'] ) )
		{
			return $data;
		}

		if( !is_user_logged_in() )
		{
			return $data;
		}

		if( MyAgilePrivacy::$doing_internal_write )
		{
			return $data;
		}

		if( current_user_can( MyAgilePrivacy::get_capability( 'options' ) ) )
		{
			return $data;
		}

		$existing_status = get_post_status( $postarr['ID'] );

		if( $existing_status && isset( $data['post_status'] ) && $data['post_status'] !== $existing_status )
		{
			$data['post_status'] = $existing_status;
		}

		return $data;
	}

	/**
	 * function for custom metabox save (policies)
	 * @access   public
	*/
	public function save_custom_metabox_policies( $main_post_id )
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'save_custom_metabox_policies -> missing user permission' );
			return false;
		}

		if( !isset( $_POST['_wpnonce'] ) || !wp_verify_nonce( $_POST['_wpnonce'], 'update-post_' . $main_post_id ) )
		{
			return false;
		}

		$rconfig = MyAgilePrivacy::get_rconfig();

		global $post;

		if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
		{
			return;
		}

		$custom = get_post_custom( $post->ID );

		if( isset( $_POST["_map_allow_sync"] ) )
		{
			update_post_meta( $main_post_id, "_map_allow_sync", sanitize_text_field( $_POST["_map_allow_sync"] ) );
		}

		if( $custom &&
			isset( $custom["_map_remote_id"] ) &&
			$custom["_map_remote_id"] &&
			isset( $custom["_map_remote_id"][0] ) &&
			$custom["_map_remote_id"][0] &&
			$custom["_map_remote_id"][0] == 'personal_data_policy' )
		{
			if( !( isset( $rconfig ) &&
					isset( $rconfig['disable_cronjob'] ) &&
					$rconfig['disable_cronjob'] == 1 ) )
			{
				//refresh texts
				if( false === wp_next_scheduled( 'map_refresh_policy_texts' ) )
				{
					wp_schedule_single_event( time() + 5, 'map_refresh_policy_texts' );
				}
			}
		}

		if( isset( $_POST['map_translations'] ) && is_array( $_POST['map_translations'] ) )
		{
			$translations = $_POST['map_translations'];
			$sanitized_translations = array();

			$stored_translations_raw = get_post_meta( $main_post_id, '_map_translations', true );
			$stored_translations = is_string( $stored_translations_raw ) ? json_decode( $stored_translations_raw, true ) : null;

			if( !is_array( $stored_translations ) )
			{
				$stored_translations = array();
			}

			foreach( $translations as $lang_code => $translation)
			{
				if( !is_array( $translation ) )
				{
					if( isset( $stored_translations[ $lang_code ] ) && is_array( $stored_translations[ $lang_code ] ) )
					{
						$sanitized_translations[ $lang_code ] = $stored_translations[ $lang_code ];
					}

					continue;
				}

				$sanitized_translations[ $lang_code ] = array(
					'text' 	=> 	( isset( $translation['text'] ) && is_string( $translation['text'] ) ) ? wp_kses_post( $translation['text'] ) : ''
				);
			}

			$json_translations = wp_json_encode( $sanitized_translations );

			if( false !== $json_translations )
			{
				update_post_meta( $main_post_id, '_map_translations', wp_slash( $json_translations ) );
			}
		}

	    // Invalidate the JSON cache since cookie data has changed
	    MyAgilePrivacy::flush_json_cache();
	}


	/**
	 * function for defining column names ( custom post type )
	 * @access   public
	*/
	public function manage_cookies_edit_columns( $columns )
	{
		$columns = array(
			"cb" 							=> "<input type=\"checkbox\" />",
			"title"							=> wp_kses_post( __( 'Cookie Name', 'MAP_txt' ) ),
			"auto_detected"					=> wp_kses_post( __( 'Auto Detected', 'MAP_txt' ) ),
			"necessary"						=> wp_kses_post( __( 'Preventive blocking status', 'MAP_txt' ) ),
			"suggested"						=> wp_kses_post( __( 'Suggested setting', 'MAP_txt' ) ),
			"allow_sync"					=> wp_kses_post( __( 'Allow automatic updates ?', 'MAP_txt' ) ),
			"installation_type"				=> wp_kses_post( __( 'Additional code installation type', 'MAP_txt' ) ),
			"page_reload_on_user_consent"	=> wp_kses_post( __( 'Requires page reload on user acceptance', 'MAP_txt' ) ),
			"map_sync_datetime_human"		=> wp_kses_post( __( 'Last update', 'MAP_txt' ) ),
		);
		return $columns;
	}

	/**
	 * function for getting column data ( custom post type )
	 * @access   public
	*/
	public function manage_cookies_posts_custom_columns( $column, $post_id=0 )
	{
		global $post;
		$custom = get_post_custom();

		$locale = MyAgilePrivacy::get_locale();

		switch ( $column )
		{
			case "map_sync_datetime_human":

				if( isset( $custom["_map_sync_datetime_human"][0] ) )
				{
					echo esc_html( $custom["_map_sync_datetime_human"][0] );
				}
				else
				{
					echo '-';
				}

				break;

			case "installation_type":

				if( isset( $custom["_map_installation_type"][0] ) )
				{
					if(
						(
							isset( $custom["_map_auto_detected"] ) &&
							$custom["_map_auto_detected"][0] == '1' &&
							isset( $custom["_map_auto_detected_override"] ) &&
							$custom["_map_auto_detected_override"][0] == '1'
						) ||

						( isset( $custom["_map_auto_detected"] ) &&
							$custom["_map_auto_detected"][0] == '0' )
					)
					{
						switch ( $custom["_map_installation_type"][0] )
						{
							case 'js_noscript':
								echo wp_kses_post( __( 'Javascript-Noscript code', 'MAP_txt' ) );
								break;
							case 'raw_code':
								echo wp_kses_post( __( 'Raw code', 'MAP_txt' ) );
								break;
						}
					}
					else
					{
						echo '-';
					}
				}
				else
				{
					echo '-';
				}
				break;

			case "page_reload_on_user_consent":

				if( isset( $custom["_map_is_necessary"][0] ) )
				{
					switch( $custom["_map_is_necessary"][0] )
					{
						case 'necessary':
							echo '-';

							break;
						case 'not-necessary':
							if( isset( $custom["_map_page_reload_on_user_consent"] ) &&
								$custom["_map_page_reload_on_user_consent"][0] == 1 )
							{
								echo wp_kses_post( __( 'Yes', 'MAP_txt' ) );
							}
							else
							{
								echo wp_kses_post( __( 'No', 'MAP_txt' ) );
							}

							break;
					}
				}

				break;


			case "auto_detected":

				if( isset( $custom["_map_auto_detected"] ) &&
					$custom["_map_auto_detected"][0] == 1 )
				{
					echo "<span class='map-dot map-dot-on' role='img' aria-label='".esc_attr( __( 'Yes', 'MAP_txt' ) )."' title='".esc_attr( __( 'Yes', 'MAP_txt' ) )."'>&#11044;</span>";
				}
				else
				{
					echo "<span class='map-dot map-dot-off' role='img' aria-label='".esc_attr( __( 'No', 'MAP_txt' ) )."' title='".esc_attr( __( 'No', 'MAP_txt' ) )."'>&#11044;</span>";
				}
				break;

			case "code":

				if( isset( $custom["_map_code"][0] ) )
				{
					echo esc_html( $custom["_map_code"][0] );
				}
				elseif( isset( $custom["_map_raw_code"][0] ) )
				{
					echo esc_html( $custom["_map_raw_code"][0] );
				}
				break;

			case "necessary":

				if( isset( $custom["_map_api_key"] ) &&
					isset( $custom["_map_api_key"][0] ) &&
					(
						$custom["_map_api_key"][0] == 'google_analytics' ||
						$custom["_map_api_key"][0] == 'my_agile_pixel_ga' )
				)
				{
					echo wp_kses_post( __( 'Managed setting via Privacy Settings ▸ Consent ▸ Google Consent Mode v2', 'MAP_txt' ) );
				}
				elseif( isset( $custom["_map_api_key"][0] ) &&
					in_array( $custom["_map_api_key"][0], array( 'youtube', 'vimeo' ), true ) )
				{
					echo wp_kses_post( __( 'Managed setting via Privacy Settings ▸ Cookie Shield ▸ Video privacy mode', 'MAP_txt' ) );
				}
				else
				{
					if( isset( $custom["_map_is_necessary"][0] ) )
					{
						switch( $custom["_map_is_necessary"][0] )
						{
							case 'necessary':
								echo wp_kses_post( __( 'Preventive blocking is not active<br>(cookie setting: “necessary”)', 'MAP_txt' ) );
								break;

							case 'not-necessary':
								echo wp_kses_post( __( 'Preventive blocking <strong>is active</strong><br>(cookie setting: “not-necessary”)', 'MAP_txt' ) );
								break;
						}
					}
				}
				break;

			case "suggested":

				if( isset( $custom["_map_api_key"] ) &&
					isset( $custom["_map_api_key"][0] ) &&
					(
						$custom["_map_api_key"][0] == 'google_analytics' ||
						$custom["_map_api_key"][0] == 'my_agile_pixel_ga' )
				)
				{
					echo '-';
				}
				elseif( isset( $custom["_map_api_key"][0] ) &&
					in_array( $custom["_map_api_key"][0], array( 'youtube', 'vimeo' ), true ) )
				{
					echo '-';
				}
				else
				{
					if( isset( $custom["_map_suggested_is_necessary"][0] ) )
					{
						switch( $custom["_map_suggested_is_necessary"][0] )
						{
							case 'necessary':
								echo '<b>necessary</b>';
								break;

							case 'not-necessary':
								echo '<b>not-necessary</b>';
								break;
						}
					}
				}

				break;

			case "allow_sync":

				if( isset( $custom["_map_allow_sync"][0] ) )
				{
					if( $custom["_map_allow_sync"][0] )
					{
						echo wp_kses_post( __( 'Yes', 'MAP_txt' ) );
					}
					else
					{
						echo wp_kses_post( __( 'No', 'MAP_txt' ) );
					}
				}
				else
				{
					echo '-';
				}
				break;
		}
	}


	/**
	 * function for defining column names ( custom post type )
	 * @access   public
	*/
	public function manage_policies_edit_columns( $columns )
	{
		$columns = array(
			"cb" 						=> "<input type=\"checkbox\" />",
			"title"						=> "Policy",
			"allow_sync"				=> wp_kses_post( __( "Allow automatic updates ?", 'MAP_txt' ) ),
			"map_sync_datetime_human"	=> wp_kses_post( __( 'Last update', 'MAP_txt' ) ),
		);
		return $columns;
	}


	/**
	 * function for getting column data ( custom post type )
	 * @access   public
	*/
	public function manage_policies_posts_custom_columns( $column, $post_id=0 )
	{
		global $post;
		$custom = get_post_custom();

		switch ( $column )
		{
			case "map_sync_datetime_human":

				if( isset( $custom["_map_sync_datetime_human"][0] ) )
				{
					echo esc_html( $custom["_map_sync_datetime_human"][0] );
				}
				else
				{
					echo '-';
				}

				break;

			case "allow_sync":

				if( isset( $custom["_map_allow_sync"][0] ) )
				{
					if( $custom["_map_allow_sync"][0] )
					{
						echo wp_kses_post( __( 'Yes', 'MAP_txt' ) );
					}
					else
					{
						echo wp_kses_post( __( 'No', 'MAP_txt' ) );
					}
				}
				else
				{
					echo '-';
				}
				break;
		}
	}

	/**
	 * policy content quickview generation
	 * @access   public
	*/
	public static function genPolicyQuickViewContent( $the_id, $lang_code_2char=null )
	{
		//get translations
		$the_translations = MyAgilePrivacy::getFixedTranslations();

		$map_remote_id = get_post_meta( $the_id, '_map_remote_id', true );

		if( $lang_code_2char )
		{
			$_map_translations = get_post_meta( $the_id, '_map_translations', true );
			$translations = is_string( $_map_translations ) ? wp_unslash( json_decode( $_map_translations, true ) ) : null;

			$content = ( isset( $translations[ $lang_code_2char ]['text'] ) && is_string( $translations[ $lang_code_2char ]['text'] ) ) ? $translations[ $lang_code_2char ]['text'] : '';

			//for accessing $the_translations
			$current_lang = MyAgilePrivacy::translate2charTo4CharLangCode( $lang_code_2char );
		}
		else
		{
			$content = get_post_field( 'post_content', $the_id );

			//for accessing $the_translations
			$current_lang = MyAgilePrivacy::getCurrentLang4Char();
		}

		if( !$map_remote_id )
		{
			$map_remote_id = 'cookie_policy';
		}

		$the_settings = MyAgilePrivacy::get_settings();
		$rconfig = MyAgilePrivacy::get_rconfig();

		$content = MyAgilePrivacy::internalMAPCleanupAndCompilePolicy( $content, $the_translations, $current_lang, 'backend', '' );

		return $content;
	}

	/**
	 * inline help text after editor (policies)
	 * @access   public
	*/
	public function inline_help_text_after_editor()
	{
		global $my_admin_page;
		$screen = get_current_screen();

		if( is_admin() && is_object( $screen ) && ( $screen->id == MAP_POST_TYPE_POLICY ) )
		{
			if( !function_exists( 'map_policy_add_content_after_editor' ) ) {
			function map_policy_add_content_after_editor() {
				global $post;

				if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
				{
					return;
				}

				$the_id = $post->ID;

				$_map_translations = get_post_meta( $the_id, '_map_translations', true );
				$translations = is_string( $_map_translations ) ? wp_unslash( json_decode( $_map_translations, true ) ) : null;

				$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

				$_map_name = get_post_meta( $the_id, '_map_name', true );

				$shortcode = '';

				if( $_map_name )
				{
					switch( $_map_name )
					{
						case 'cookie_policy':
							$shortcode = '[myagileprivacy_fixed_text text="cookie_policy"]';
							break;
						case 'personal_data_policy':
							$shortcode = '[myagileprivacy_fixed_text text="personal_data_policy"]';
							break;
					}

					?>


					<div class="map-hero">
						<div class="map-avatar">
							<img src="<?php echo plugin_dir_url( __FILE__ ) ?>img/fox-profile.png" alt="">
						</div>

						<div id="_my_agile_privacy_backend" class="policyWrapperView postbox map_infobox">
							<?php
								echo "<strong>" . wp_kses_post( __( "Welcome to the preview of your Policy!", 'MAP_txt' ) ) . '</strong><br>';
								echo wp_kses_post( __( "Remember to add the following shortcode to the correct page:", 'MAP_txt' ) ).'<br>';
								echo '<code>'.wp_kses( $shortcode, MyAgilePrivacy::allowed_html_tags() ).'</code><br>';
								echo wp_kses_post( __( "Remember also associate in the Privacy Settings -> Policies tab.", 'MAP_txt' ) );
								?>
							<div class="mt-3">
								<?php
									$MyAgilePrivacyRegulationHelper = new MyAgilePrivacyRegulationHelper();

									echo "<strong>" . wp_kses_post( __( "Active regulations", 'MAP_txt' ) ) . ':</strong><br>';
									echo "<div>";

									$regulation_selected = $MyAgilePrivacyRegulationHelper->getRegulationsSelected( true );
									$regulation_suspended = $MyAgilePrivacyRegulationHelper->getRegulationsSuspended( true );

									if( count( $regulation_selected ) > 0 )
									{
										foreach( $regulation_selected as $reg )
										{
											$map_reg_suspended = in_array( $reg, $regulation_suspended, true );
											if( $map_reg_suspended ) { MyAgilePrivacyAdmin::map_print_suspended_open(); }
											?>
												<span class="badge rounded-pill bg-primary">
													<?php echo esc_html( $reg ); ?>
												</span>
											<?php if( $map_reg_suspended ) { MyAgilePrivacyAdmin::map_print_suspended_close(); }
										}
									}
									else
									{
										echo "-";
									}

									echo "</div>";
								?>
							</div>

							<div class="mt-2"><?php map_render_helpdesk_link( 'policy_management', null, true, 'policy-manual-edit' ); ?></div>
						</div>
					</div>

					<div class="my_agile_privacy_backend_inline map_text_edit">
						<div class="map-text-quickview">
							<div class="map-custom-card">
								<div class="map-custom-card-header">
									<h1><?php echo wp_kses_post( __( "Quickview for", 'MAP_txt' ) ).' '.esc_html( $post->post_title ) ?> <button type="button" class="button-agile btn-md map-do-edit-this-text"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo wp_kses_post( __( 'Edit Policy', 'MAP_txt' ) ); ?></button></h1>
								</div>
								<div class="map-custom-card-body">

									<?php

										if( $currentAndSupportedLanguages['with_multilang'] )
										{
									?>

											<div class="map-translations-list">

												<ul class="nav nav-tabs" id="translationTabs" role="tablist">
													<?php
													$first = true;

													foreach( $currentAndSupportedLanguages['supported_languages'] as $lang_code => $lang_data ):

														$lang_code_2char = $lang_data['2char'];
														$active = $first ? 'active' : '';
														$aria_selected = $first ? 'true' : 'false';
														$this_label = ucfirst( $lang_data['en_label'] );

													?>
														<li class="nav-item" role="presentation">
															<button class="nav-link <?php echo esc_attr( $active ); ?>" id="preview_<?php echo esc_attr( $lang_code_2char ); ?>-tab" data-bs-toggle="tab" data-bs-target="#preview_<?php echo esc_attr( $lang_code_2char ); ?>-content" type="button" role="tab" aria-controls="preview_<?php echo esc_attr( $lang_code_2char ); ?>-content" aria-selected="<?php echo esc_attr( $aria_selected ); ?>">
																<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . 'img/flags/' . $lang_code_2char . '.png' ); ?>" alt="<?php echo esc_attr( $this_label ); ?>" class="map-lang-flag">
																<?php echo esc_html( $this_label ); ?>
															</button>
														</li>
													<?php
														$first = false;
													endforeach;
													?>
												</ul>


												<div class="tab-content" id="translationTabsContent">
													<?php
													$first = true;

													foreach( $currentAndSupportedLanguages['supported_languages'] as $lang_code => $lang_data ):

														$lang_code_2char = $lang_data['2char'];
														$active = $first ? 'show active' : '';
														$this_name = null;
														$this_text = null;
														$this_label = ucfirst( $lang_data['en_label'] );

														if( isset( $translations ) &&
															$translations &&
															isset( $translations[ $lang_data['2char'] ]) )
														{
															$translation = $translations[ $lang_data['2char'] ];

															$this_text = isset( $translation['text'] ) ? $translation['text'] : null;
														}

													?>
														<div class="tab-pane fade <?php echo esc_attr( $active ); ?>" id="preview_<?php echo esc_attr( $lang_code_2char ); ?>-content" role="tabpanel" aria-labelledby="preview_<?php echo esc_attr( $lang_code_2char ); ?>-tab">
															<span class="map-preview-caption"><?php echo wp_kses_post( __( 'Policy Preview', 'MAP_txt' ) ); ?></span>

															<?php

																$the_quickview_content = MyAgilePrivacyAdmin::genPolicyQuickViewContent( $the_id, $lang_code_2char );

																echo wp_kses_post( $the_quickview_content );
															?>
														</div>
													<?php
														$first = false;
													endforeach;
													?>
												</div>
											</div>

									<?php

										}
										else
										{
											$the_quickview_content = MyAgilePrivacyAdmin::genPolicyQuickViewContent( $the_id, null );
											echo wp_kses_post( $the_quickview_content );
										}

									?>


								</div>
							</div>
						</div>
						<div class="map-wrap-editor displayNone">
							<label for="content" class="screen-reader-text"><?php echo esc_html__( 'Policy text', 'MAP_txt' ); ?></label>
							<div class="alert alert-warning" role="alert">
								<?php echo wp_kses_post( __( 'Attention: Modifying the policy without specific expertise may result in loss of compliance.', 'MAP_txt' ) ); ?><br>
								<?php echo wp_kses_post( __( 'By modifying the text, you assume all risks.', 'MAP_txt' ) ); ?><br>
								<?php echo wp_kses_post( __( 'Remember to disable automatic updates for this policy to avoid losing the changes made.', 'MAP_txt' ) ); ?><br>
							</div>

							<?php

								if( $currentAndSupportedLanguages['with_multilang'] ):
							?>

									<div class="map-translations-list">

										<ul class="nav nav-tabs" id="translationTabs" role="tablist">
											<?php
											$first = true;

											foreach( $currentAndSupportedLanguages['supported_languages'] as $lang_code => $lang_data ):

												$lang_code_2char = $lang_data['2char'];
												$active = $first ? 'active' : '';
												$aria_selected = $first ? 'true' : 'false';
												$this_label = ucfirst( $lang_data['en_label'] );

											?>
												<li class="nav-item" role="presentation">
													<button class="nav-link <?php echo esc_attr( $active ); ?>" id="<?php echo esc_attr( $lang_code_2char ); ?>-tab" data-bs-toggle="tab" data-bs-target="#<?php echo esc_attr( $lang_code_2char ); ?>-content" type="button" role="tab" aria-controls="<?php echo esc_attr( $lang_code_2char ); ?>-content" aria-selected="<?php echo esc_attr( $aria_selected ); ?>">
														<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . 'img/flags/' . $lang_code_2char . '.png' ); ?>" alt="<?php echo esc_attr( $this_label ); ?>" class="map-lang-flag">
														<?php echo esc_html( $this_label ); ?>
													</button>
												</li>
											<?php
												$first = false;
											endforeach;
											?>
										</ul>

										<div class="tab-content" id="translationTabsContent">
											<?php
											$first = true;

											foreach( $currentAndSupportedLanguages['supported_languages'] as $lang_code => $lang_data ):

												$lang_code_2char = $lang_data['2char'];
												$active = $first ? 'show active' : '';
												$this_name = null;
												$this_text = '';
												$this_label = ucfirst( $lang_data['en_label'] );

												if( isset( $translations ) &&
													$translations &&
													isset( $translations[ $lang_data['2char'] ]) )
												{
													$translation = $translations[ $lang_data['2char'] ];

													$this_text = isset( $translation['text'] ) ? $translation['text'] : '';
												}

											?>
												<div class="tab-pane fade <?php echo esc_attr( $active ); ?>" id="<?php echo esc_attr( $lang_code_2char ); ?>-content" role="tabpanel" aria-labelledby="<?php echo esc_attr( $lang_code_2char ); ?>-tab">

													<?php
														$editor_id = 'map_translation_' . $lang_code_2char;
														$editor_settings = array(
															'textarea_name' => 'map_translations[' . $lang_code_2char . '][text]',
															'textarea_rows' => 10,
															'media_buttons' => false,
														);
														wp_editor( $this_text, $editor_id, $editor_settings );
													?>
												</div>
											<?php
												$first = false;
											endforeach;
											?>
										</div>
									</div>

							<?php
								endif;
							?>

						<?php

							if( $currentAndSupportedLanguages['with_multilang'] ):
						?>

							</div>
							<div class="displayNone">

						<?php
							endif;
				}
			}
			}

			if( !function_exists( 'map_policy_add_text_after_editor' ) )
			{
				function map_policy_add_text_after_editor()
				{
					// Text to display after the editor
					echo '</div></div>';
				}
			}

			if( ! function_exists( 'map_policy_strip_native_editor_content' ) )
			{
				function map_policy_strip_native_editor_content( $content, $default_editor )
				{
					global $post;

					if( ! ( isset( $post ) && is_object( $post ) && isset( $post->ID ) && isset( $post->post_content ) ) )
					{
						return $content;
					}

					if( $content !== $post->post_content )
					{
						return $content;
					}

					$baseline = get_post_meta( $post->ID, '_map_local_textual_baseline', true );

					if( $baseline && hash( 'sha256', $post->post_content ) === $baseline )
					{
						return MyAgilePrivacy::internalMAPStripUnselectedRegulations( $content );
					}

					return $content;
				}
			}

			$map_current_langs = MyAgilePrivacy::getCurrentAndSupportedLanguages();

			if( ! ( isset( $map_current_langs['with_multilang'] ) && $map_current_langs['with_multilang'] ) )
			{
				add_filter( 'the_editor_content', 'map_policy_strip_native_editor_content', 9, 2 );
			}

			add_action( 'edit_form_after_title', 'map_policy_add_content_after_editor' );
			add_action( 'edit_form_after_editor', 'map_policy_add_text_after_editor' );
		}

		if( is_admin() && is_object( $screen ) && ( $screen->id == MAP_POST_TYPE_COOKIES ) )
		{
			global $post;

			if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
			{
				return;
			}

			$the_id = $post->ID;

			$_map_translations = get_post_meta( $the_id, '_map_translations', true );
			$translations = is_string( $_map_translations ) ? wp_unslash( json_decode( $_map_translations, true ) ) : null;

			$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

			if( !function_exists( 'map_cookie_add_content_after_editor' ) ) {
			function map_cookie_add_content_after_editor()
			{
				global $post;

				if( !( isset( $post ) && is_object( $post ) && isset( $post->ID ) ) )
				{
					return;
				}

				$the_id = $post->ID;

				$_map_translations = get_post_meta( $the_id, '_map_translations', true );
				$translations = is_string( $_map_translations ) ? wp_unslash( json_decode( $_map_translations, true ) ) : null;

				$currentAndSupportedLanguages = MyAgilePrivacy::getCurrentAndSupportedLanguages();

				?>
					<div class="map-hero">
							<div class="map-avatar">
								<img src="<?php echo plugin_dir_url( __FILE__ ) ?>img/fox-profile.png" alt="">
							</div>

						<div id="_my_agile_privacy_backend" class="policyWrapperView postbox map_infobox">

							<?php echo wp_kses_post( __( 'On this page, you can choose which cookies to keep always active (necessary) and which to enable only with your consent. You can decide whether to refresh the page after acceptance and, if you’re an advanced user, manage any JavaScript dependencies. Warning: change these settings only if you know what you’re doing; incorrect configurations can compromise site functionality and regulatory compliance. If in doubt, keep the recommended settings. ', 'MAP_txt' ) ); ?>

							<div class="mt-2"><?php map_render_helpdesk_link( 'cookie_management', null, true, 'preventive-blocking' ); ?></div>
						</div>
				</div>

				<div class="my_agile_privacy_backend_inline map_text_edit">
					<div class="map-text-quickview">
						<div class="map-custom-card">
							<div class="map-custom-card-header">
								<h1><?php echo wp_kses_post( __( "Quickview for", 'MAP_txt' ) ).' '.esc_html( $post->post_title ) ?> <button type="button" class="button-agile btn-md map-do-edit-this-text"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo wp_kses_post( __( 'Edit Cookie Text', 'MAP_txt' ) ); ?></button></h1>
							</div>
							<div class="map-custom-card-body">

								<?php

									if( $currentAndSupportedLanguages['with_multilang'] )
									{
								?>

										<div class="map-translations-list">

											<ul class="nav nav-tabs" id="translationTabs" role="tablist">
												<?php
												$first = true;

												foreach( $currentAndSupportedLanguages['supported_languages'] as $lang_code => $lang_data ):

													$lang_code_2char = $lang_data['2char'];
													$active = $first ? 'active' : '';
													$aria_selected = $first ? 'true' : 'false';
													$this_label = ucfirst( $lang_data['en_label'] );

												?>
													<li class="nav-item" role="presentation">
														<button class="nav-link <?php echo esc_attr( $active ); ?>" id="preview_<?php echo esc_attr( $lang_code_2char ); ?>-tab" data-bs-toggle="tab" data-bs-target="#preview_<?php echo esc_attr( $lang_code_2char ); ?>-content" type="button" role="tab" aria-controls="preview_<?php echo esc_attr( $lang_code_2char ); ?>-content" aria-selected="<?php echo esc_attr( $aria_selected ); ?>">
															<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . 'img/flags/' . $lang_code_2char . '.png' ); ?>" alt="<?php echo esc_attr( $this_label ); ?>" class="map-lang-flag">
															<?php echo esc_html( $this_label ); ?>
														</button>
													</li>
												<?php
													$first = false;
												endforeach;
												?>
											</ul>


											<div class="tab-content" id="translationTabsContent">
												<?php
												$first = true;

												foreach( $currentAndSupportedLanguages['supported_languages'] as $lang_code => $lang_data ):

													$lang_code_2char = $lang_data['2char'];
													$active = $first ? 'show active' : '';
													$this_name = null;
													$this_text = null;
													$this_label = ucfirst( $lang_data['en_label'] );

													if( isset( $translations ) &&
														$translations &&
														isset( $translations[ $lang_data['2char'] ]) )
													{
														$translation = $translations[ $lang_data['2char'] ];

														$this_text = isset( $translation['text'] ) ? $translation['text'] : null;

														$_map_tr_baseline_raw = get_post_meta( $the_id, '_map_translations_baseline', true );
														$_map_tr_baseline = is_string( $_map_tr_baseline_raw ) ? json_decode( $_map_tr_baseline_raw, true ) : null;

														if( is_string( $this_text ) &&
															is_array( $_map_tr_baseline ) &&
															isset( $_map_tr_baseline[ $lang_data['2char'] ] ) &&
															hash( 'sha256', $this_text ) === $_map_tr_baseline[ $lang_data['2char'] ] )
														{
															$this_text = MyAgilePrivacy::internalMAPStripUnselectedRegulations( $this_text );
														}
													}

												?>
													<div class="tab-pane fade <?php echo esc_attr( $active ); ?>" id="preview_<?php echo esc_attr( $lang_code_2char ); ?>-content" role="tabpanel" aria-labelledby="preview_<?php echo esc_attr( $lang_code_2char ); ?>-tab">
														<label for="map_translations[<?php echo esc_attr( $lang_code_2char ); ?>][name]"><?php echo wp_kses_post( __( 'Cookie Text Preview', 'MAP_txt' ) ); ?></label>

														<?php

															$the_quickview_content = MyAgilePrivacyAdmin::genPolicyQuickViewContent( $the_id, $lang_code_2char );

															echo wp_kses_post( $the_quickview_content );
														?>
													</div>
												<?php
													$first = false;
												endforeach;
												?>
											</div>
										</div>

								<?php

									}
									else
									{
										$the_quickview_content = MyAgilePrivacyAdmin::genPolicyQuickViewContent( $the_id, null );
										echo wp_kses_post( $the_quickview_content );
									}

								?>


							</div>
						</div>
					</div>
					<div class="map-wrap-editor displayNone">
						<label for="content" class="screen-reader-text"><?php echo esc_html__( 'Cookie text', 'MAP_txt' ); ?></label>
						<div class="alert alert-warning" role="alert">
							<?php echo wp_kses_post( __( 'Attention: Modifying the cookie without specific expertise may result in loss of compliance.', 'MAP_txt' ) ); ?><br>
							<?php echo wp_kses_post( __( 'By modifying the text, you assume all risks.', 'MAP_txt' ) ); ?><br>
							<?php echo wp_kses_post( __( 'Remember to disable automatic updates for this cookie to avoid losing the changes made.', 'MAP_txt' ) ); ?><br>
						</div>

						<?php

							if( $currentAndSupportedLanguages['with_multilang'] ):
						?>

								<div class="map-translations-list">

									<ul class="nav nav-tabs" id="translationTabs" role="tablist">
										<?php
										$first = true;

										foreach( $currentAndSupportedLanguages['supported_languages'] as $lang_code => $lang_data ):

											$lang_code_2char = $lang_data['2char'];
											$active = $first ? 'active' : '';
											$aria_selected = $first ? 'true' : 'false';
											$this_label = ucfirst( $lang_data['en_label'] );

										?>
											<li class="nav-item" role="presentation">
												<button class="nav-link <?php echo esc_attr( $active ); ?>" id="<?php echo esc_attr( $lang_code_2char ); ?>-tab" data-bs-toggle="tab" data-bs-target="#<?php echo esc_attr( $lang_code_2char ); ?>-content" type="button" role="tab" aria-controls="<?php echo esc_attr( $lang_code_2char ); ?>-content" aria-selected="<?php echo esc_attr( $aria_selected ); ?>">
													<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . 'img/flags/' . $lang_code_2char . '.png' ); ?>" alt="<?php echo esc_attr( $this_label ); ?>" class="map-lang-flag">
													<?php echo esc_html( $this_label ); ?>
												</button>
											</li>
										<?php
											$first = false;
										endforeach;
										?>
									</ul>

									<div class="tab-content" id="translationTabsContent">
										<?php
										$first = true;

										foreach( $currentAndSupportedLanguages['supported_languages'] as $lang_code => $lang_data ):

											$lang_code_2char = $lang_data['2char'];
											$active = $first ? 'show active' : '';
											$this_name = null;
											$this_text = '';
											$this_label = ucfirst( $lang_data['en_label'] );

											if( isset( $translations ) &&
												$translations &&
												isset( $translations[ $lang_data['2char'] ]) )
											{
												$translation = $translations[ $lang_data['2char'] ];

												$this_text = isset( $translation['text'] ) ? $translation['text'] : '';
											}

										?>
											<div class="tab-pane fade <?php echo esc_attr( $active ); ?>" id="<?php echo esc_attr( $lang_code_2char ); ?>-content" role="tabpanel" aria-labelledby="<?php echo esc_attr( $lang_code_2char ); ?>-tab">

												<?php
													$editor_id = 'map_translation_' . $lang_code_2char;
													$editor_settings = array(
														'textarea_name' => 'map_translations[' . $lang_code_2char . '][text]',
														'textarea_rows' => 10,
														'media_buttons' => false,
													);
													wp_editor( $this_text, $editor_id, $editor_settings );
												?>
											</div>
										<?php
											$first = false;
										endforeach;
										?>
									</div>
								</div>

						<?php
							endif;
						?>

					<?php

						if( $currentAndSupportedLanguages['with_multilang'] ):
					?>

						</div>
						<div class="displayNone">

					<?php
						endif;

			}
			}

			if( !function_exists( 'map_cookie_add_text_after_editor' ) )
			{
				function map_cookie_add_text_after_editor()
				{
					// Text to display after the editor
					echo '</div></div>';
				}
			}

			add_action( 'edit_form_after_title', 'map_cookie_add_content_after_editor' );
			add_action( 'edit_form_after_editor', 'map_cookie_add_text_after_editor' );
		}
	}


	/**
	 * Check license callback function
	 *
	 */
	public function check_license_status()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			wp_send_json_error( array( 'code' => 'forbidden' ), 403 );
		}

		//check security param
		check_ajax_referer( 'check_license_status', 'security' );

		$success = false;

		// Get settings
		$the_settings = MyAgilePrivacy::get_settings();

		if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 )
		{
			$success = true;
		}

		$answer = array(
			'success'				=>	$success,
		);

		wp_send_json( $answer );

		die();
	}


	/**
	 * download plugin stats
	 * @access   public
	*/
	public function js_get_plugin_stats()
	{
		$url = add_query_arg( array(
			'action'                  => 'plugin_information',
			'slug'                    => MAP_PLUGIN_SLUG,
			'fields[active_installs]' => '1',
		), 'https://api.wordpress.org/plugins/info/1.2/' );

		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if( !is_wp_error( $response ) )
		{
			$plugin_info = json_decode( wp_remote_retrieve_body( $response ) );

			return $plugin_info ? $plugin_info : null;
		}
		else
		{
			reset( $response->errors );
			$error_code = key( $response->errors );
			$error_message = $response->errors[ $error_code ][0];

			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( $error_message );
		}

		return null;
	}

	//f. for review expired notice
	public function show_expired_notice()
	{
		$show_expired_notice = MyAgilePrivacy::should_show_expired_notice();

		if( $show_expired_notice )
		{
			//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( "showing review notice, review_url_key=$review_url_key, review_urls=".print_r( $review_urls, true ) );

			require_once plugin_dir_path( __FILE__ ).'views/expired_notice_html.php';
		}

	}

	//f. for review banner show
	public function show_review_notice()
	{
		//Apply account preferences.
		MyAgilePrivacy::checkDoNotAskLicenseCode();

		$show_feedback_notice = MyAgilePrivacy::should_show_feedback_notice();
		$rconfig = MyAgilePrivacy::get_rconfig();

		$review_urls = null;
		$review_url_key = null;

		//default url
		$review_url = 'https://wordpress.org/support/plugin/myagileprivacy/reviews/#new-post';

		if( isset( $rconfig ) && isset( $rconfig['review_urls'] ) && $rconfig['review_urls'] )
		{
			$review_urls = $rconfig['review_urls'];
		}

		$locale = MyAgilePrivacy::get_locale();

		if( $locale && $locale == 'it_IT' )
		{
			$review_url_key = 'it';
		}
		else
		{
			$review_url_key = 'en';
		}

		if( $locale && $review_urls && isset( $review_urls[ $review_url_key ] ) && is_string( $review_urls[ $review_url_key ] ) )
		{
			$review_url = $review_urls[ $review_url_key ];
		}

		if( $show_feedback_notice )
		{
			//if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( "showing review notice, review_url_key=$review_url_key, review_urls=".print_r( $review_urls, true ) );

			require_once plugin_dir_path( __FILE__ ).'views/feedback_notice_html.php';
		}
	}

	//f event review later
	public function review_later()
	{
		// nonce check
		check_ajax_referer('map_review_nonce', 'security');

		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'review_later -> missing user permission' );
			wp_die( 'Unauthorized', '', 403 );
		}

		MyAgilePrivacy::update_option( MAP_REVIEW_STATUS, 'later' );
		MyAgilePrivacy::update_option( MAP_NOTICE_LAST_SHOW_TIME, time() );

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'setting review status to later' );

		wp_die();
	}

	//f event review done
	public function review_done()
	{
		// nonce check
		check_ajax_referer( 'map_review_nonce', 'security' );

		if( !MyAgilePrivacy::map_can_edit() )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'review_done -> missing user permission' );
			wp_die( 'Unauthorized', '', 403 );
		}

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'setting review status to done' );

		MyAgilePrivacy::update_option( MAP_REVIEW_STATUS, 'done' );
		MyAgilePrivacy::update_option( MAP_NOTICE_LAST_SHOW_TIME, time() );

		wp_die();
	}

	//plugins_loaded callback: check whether a post-update routine needs to run
	public function map_check_post_update_transient()
	{
		$installed_version = MyAgilePrivacy::get_option( MAP_PLUGIN_INSTALLED_VERSION, false );
		$effective_version = MyAgilePrivacy::get_effective_installed_version();

		if( $installed_version === $effective_version )
		{
			return;
		}

		// written before the routine, so the next requests do not repeat it
		MyAgilePrivacy::update_option( MAP_PLUGIN_INSTALLED_VERSION, $effective_version );

		// a new installation has nothing to refresh
		if( $installed_version === false && !is_array( MyAgilePrivacy::get_option( MAP_PLUGIN_SETTINGS_FIELD, false ) ) )
		{
			MAP_Consent_State::new_install_store(); MyAgilePrivacy::us_refusal_adopt_mark(); return;
		}

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'map_check_post_update_transient: version changed, calling post-update routine' );

		//Runs the post-update routine once; it is idempotent.
		$this->map_post_update_routine( $installed_version );
	}

	//post-update routine: runs once on the first request after a MAP plugin update
	public function map_post_update_routine( $prev_version = null )
	{
		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'map_post_update_routine called after plugin update' );

		// before anything that may write the generation
		MyAgilePrivacy::seed_policy_revision_on_update( $prev_version );

		MyAgilePrivacy::us_refusal_adopt_mark(); MyAgilePrivacy::flush_manifest_file_cache();
		// Invalidate the JSON cache since cookie data has changed
		MyAgilePrivacy::flush_json_cache();
		// third-party page caches are cleared in a request of their own
		MyAgilePrivacy::schedule_page_cache_flush();

        MyAgilePrivacy::update_option( MAP_PLUGIN_VALIDATION_TIMESTAMP, null );
        MyAgilePrivacy::update_option( MAP_PLUGIN_DO_SYNC_NOW, 1 );
		MyAgilePrivacy::update_option( MAP_MANIFEST_ASSOC, null );

		// rows left by earlier versions
		delete_option( MAP_PLUGIN_DB_KEY_PREFIX . 'sync_in_progress' );
		delete_transient( 'map_just_updated' );
	}

	//refreshes the frontend cache when My Agile Pixel is switched on or off
	public function map_on_pixel_toggled( $plugin )
	{
		if( $plugin === 'myagilepixel/myagilepixel.php' )
		{
			MyAgilePrivacy::flush_json_cache();
		}
	}

	//watches My Agile Pixel activation and settings
	public function map_watch_pixel_state()
	{
		add_action( 'activated_plugin', array( $this, 'map_on_pixel_toggled' ), 10, 1 );
		add_action( 'deactivated_plugin', array( $this, 'map_on_pixel_toggled' ), 10, 1 );
		add_action( 'deactivated_plugin', array( 'MyAgilePrivacy', 'track_geo_regime_on_deactivation' ), 10, 1 );

		if( defined( 'MAPX_PLUGIN_SETTINGS_FIELD' ) && is_string( MAPX_PLUGIN_SETTINGS_FIELD ) && MAPX_PLUGIN_SETTINGS_FIELD !== '' )
		{
			add_action( 'add_option_' . MAPX_PLUGIN_SETTINGS_FIELD, array( $this, 'map_on_pixel_settings_saved' ) );
			add_action( 'update_option_' . MAPX_PLUGIN_SETTINGS_FIELD, array( $this, 'map_on_pixel_settings_saved' ) );
		}
	}

	//refreshes the frontend cache after a My Agile Pixel settings write
	public function map_on_pixel_settings_saved()
	{
		MyAgilePrivacy::flush_json_cache();
	}

	/**
	 * State of the stored network list, as a JSON string.
	 *
	 * @return string
	 */
	private function get_cf_nets_echo()
	{
		$echo = array( 'n' => 0, 'h' => '' );

		try
		{
			$rconfig = MyAgilePrivacy::get_rconfig();
			$list = ( is_array( $rconfig ) && isset( $rconfig['cf_nets'] ) ) ? $rconfig['cf_nets'] : array();

			if( !is_array( $list ) )
			{
				$echo['n'] = -1;
			}
			elseif( count( $list ) > 0 )
			{
				$echo['n'] = -1;
				$plain = ( array_keys( $list ) === range( 0, count( $list ) - 1 ) );

				foreach( $list as $item )
				{
					if( !$plain || !is_string( $item ) || false !== strpos( $item, "\n" ) )
					{
						$plain = false;
						break;
					}
				}

				if( $plain )
				{
					$echo = array( 'n' => count( $list ), 'h' => hash( 'sha256', implode( "\n", $list ) ) );
				}
			}
		}
		catch( Exception $e )
		{
			$echo = array( 'n' => -1, 'h' => '' );
		}
		catch( Error $e )
		{
			$echo = array( 'n' => -1, 'h' => '' );
		}

		$json = wp_json_encode( $echo );

		return ( is_string( $json ) ) ? $json : '{"n":-1,"h":""}';
	}

	/**
	 * Menu visibility for the "Opt-out Archive" item: tools on, or rows still to be kept.
	 */
	private static function map_optout_archive_listed()
	{
		if( MyAgilePrivacy::us_tools_on() || MyAgilePrivacy::us_refusal_archive_on() )
		{
			return true;
		}

		return ( function_exists( 'map_call_advanced_optout_archive_has_rows' ) && map_call_advanced_optout_archive_has_rows() );
	}

	/**
	 * Opt-out Archive view
	 */
	public function optout_archive_view()
	{
		if( !MyAgilePrivacy::map_can_edit() )
		{
			return;
		}

		$rendered = function_exists( 'map_call_advanced_render_optout_archive' ) ? map_call_advanced_render_optout_archive() : false;

		if( true === $rendered )
		{
			return;
		}

		echo '<div class="wrap" id="my_agile_privacy_backend">';
		echo '<h1>' . esc_html__( 'Opt-out Archive', 'MAP_txt' ) . '</h1>';

		if( null === $rendered )
		{
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Unknown error.', 'MAP_txt' ) . '</p></div>';
		}
		else
		{
			echo '<div class="notice notice-warning inline"><p>' . esc_html( self::map_ccpa_tools_off_text() ) . '</p></div>';
		}

		echo '</div>';
	}

	/**
	 * Text shown while the opt-out tools are not available.
	 */
	public static function map_ccpa_tools_off_text()
	{
		return __( 'The link, the tab and the Opt-out Archive are provided by the plugin\'s advanced features, which are not active on this site right now. The advanced features are installed and activated automatically with your license: if this message does not go away, contact support.', 'MAP_txt' ) . ' ' . __( 'Until then, keep each request and response for 24 months.', 'MAP_txt' );
	}

	/**
	 * Caption and shortcode of each U.S. state privacy link, by kind.
	 *
	 * @return array kind => array( caption, shortcode )
	 */
	public static function map_us_link_shortcodes()
	{
		return array(
			'sale'         => array( __( 'The shortcode for the “Do Not Sell or Share My Personal Information” link is:', 'MAP_txt' ), '[myagileprivacy_do_not_sell]' ),
			'other_states' => array( __( 'The shortcode for the “Do Not Sell or Share My Personal Information” and “Other U.S. State Privacy Choices” links is:', 'MAP_txt' ), '[myagileprivacy_do_not_sell]' ),
			'choices'      => array( __( 'The shortcode for the “Your Privacy Choices” link is:', 'MAP_txt' ), '[myagileprivacy_do_not_sell]' ),
			'limit'        => array( __( 'The shortcode for the “Limit the Use of My Sensitive Personal Information” link is:', 'MAP_txt' ), '[myagileprivacy_limit_use]' ),
		);
	}

	/**
	 * Kinds of the U.S. state privacy links that are on.
	 *
	 * @return array
	 */
	public static function map_us_links_on()
	{
		$helper = new MyAgilePrivacyRegulationHelper();
		$on     = array();

		if( 'ca' === MyAgilePrivacy::us_optout_variant( $helper ) )
		{
			$on[] = MyAgilePrivacy::ccpa_other_states_on( $helper ) ? 'other_states' : 'sale';
		}

		if( MyAgilePrivacy::us_choices_on( $helper ) )
		{
			$on[] = 'choices';
		}

		if( MyAgilePrivacy::ccpa_limit_on( $helper ) )
		{
			$on[] = 'limit';
		}

		return $on;
	}

	/**
	 * State of the opt-out tools as the saved settings describe it, for the page cache.
	 */
	private static function map_ccpa_optout_signature()
	{
		$helper   = new MyAgilePrivacyRegulationHelper();
		$settings = MyAgilePrivacy::get_settings();
		$us_sens  = $helper->getUsSensitiveAnswers();

		return array(
			$us_sens['sensitive'],
			$us_sens['cat'],
			$us_sens['mode'],
			$us_sens['child'],
			$helper->getGppSensitive(),
			$helper->getGppUsSections( $helper->isGppRegionReady() ),
			$helper->getGppNotices(),
			$helper->getGppMinors(),
			MyAgilePrivacy::iab_sf1_mode( $helper ),
			MyAgilePrivacy::ccpa_limit_on( $helper ),
			$helper->isCcpaOptoutConfirmed(),
			$helper->isCcpaSensitiveBeyond(),
			array_keys( $helper->getUsRegulationsSelected() ),
			$helper->getUsAnswers(),
			MyAgilePrivacy::ccpa_other_states_on( $helper ),
			MyAgilePrivacy::us_profiling_on( $helper ),
			MyAgilePrivacy::us_optout_variant( $helper ),
			MyAgilePrivacy::us_tools_on( $helper ),
			MyAgilePrivacy::us_choices_on( $helper ),
			MyAgilePrivacy::us_link_section( $helper ),
			$helper->isGpcStrict(),
			$helper->usNoProactive(), $helper->usKeepRefusal(),
			$helper->usConsentFlowsAvailable(),
			$helper->getConsentController(),
			( isset( $settings['is_cookie_policy_url'] ) && $settings['is_cookie_policy_url'] ),
			( isset( $settings['cookie_policy_page'] ) && is_scalar( $settings['cookie_policy_page'] ) ) ? (string) $settings['cookie_policy_page'] : '',
		);
	}

	/**
	 * Keeps the opt-out confirmation only while it covers the links the answers enable; with a new tick, records them.
	 *
	 * @param array  $settings settings about to be saved
	 * @param string $tick_set links shown when the box was ticked, '' when the request does not carry them
	 * @param bool   $was_ticked whether the box was ticked in the settings before the save
	 * @return array
	 */
	public static function map_ccpa_drop_stale_confirmation( $settings, $tick_set = '', $was_ticked = false )
	{
		if( !is_array( $settings ) ||
			!isset( $settings['site_and_policy_settings'] ) ||
			!is_array( $settings['site_and_policy_settings'] ) ||
			!( isset( $settings['pa'] ) && MyAgilePrivacy::looseEqualsPhp8( $settings['pa'], 1 ) ) )
		{
			return $settings;
		}

		$sp        = $settings['site_and_policy_settings'];
		$ticked    = ( isset( $sp['site_features_ccpa_optout_confirmed'] ) && true === $sp['site_features_ccpa_optout_confirmed'] );
		$tick_set  = MyAgilePrivacyRegulationHelper::readCcpaOptoutSet( $tick_set );
		$saved_set = MyAgilePrivacyRegulationHelper::readCcpaOptoutSet( isset( $sp['ccpa_optout_confirmed_set'] ) ? $sp['ccpa_optout_confirmed_set'] : '' );

		$helper    = new MyAgilePrivacyRegulationHelper( $settings );
		$set       = $helper->getCcpaOptoutSet();
		$confirm   = $helper->getCcpaConfirmableSet();
		$keep      = $helper->isCcpaOptoutConfirmable();
		$hold      = $helper->keepsCcpaConfirmationOnSave( $ticked, $tick_set, ( true === $was_ticked ) );

		// the request settings must not linger in the shared helper state
		new MyAgilePrivacyRegulationHelper();

		// a tick given on the page records the links shown now, the smaller set when the list shrank before saving
		if( $ticked && '' !== $tick_set && $tick_set !== $saved_set && MyAgilePrivacyRegulationHelper::isCcpaOptoutSetWithin( $set, $tick_set ) )
		{
			$saved_set = $set;
		}

		if( ( $ticked || $hold ) && $keep && MyAgilePrivacyRegulationHelper::isCcpaOptoutSetWithin( $confirm, $saved_set ) )
		{
			$settings['site_and_policy_settings']['site_features_ccpa_optout_confirmed'] = true;
			$settings['site_and_policy_settings']['ccpa_optout_confirmed_set'] = $saved_set;
		}
		else
		{
			$settings['site_and_policy_settings']['site_features_ccpa_optout_confirmed'] = false;
			$settings['site_and_policy_settings']['ccpa_optout_confirmed_set'] = '';
		}

		return $settings;
	}

	/**
	 * Policy Assistant keys the form does not write: the newsletter confirmation date, the confirmed links, the age bands rule.
	 *
	 * @param array $before settings before the save
	 * @param array $after settings about to be saved
	 * @param mixed $posted the posted Policy Assistant fields
	 * @return array
	 */
	private static function map_assistant_server_keys( $before, $after, $posted )
	{
		if( !is_array( $after ) || !isset( $after['site_and_policy_settings'] ) || !is_array( $after['site_and_policy_settings'] ) )
		{
			return $after;
		}

		$old = ( is_array( $before ) && isset( $before['site_and_policy_settings'] ) && is_array( $before['site_and_policy_settings'] ) ) ? $before['site_and_policy_settings'] : array();
		$sp  = $after['site_and_policy_settings'];

		// only the server writes these
		foreach( array( 'pe_confirm_signature', 'pe_confirm_time', 'ccpa_optout_confirmed_set', 'site_features_minors_asked' ) as $key )
		{
			if( array_key_exists( $key, $old ) )
			{
				$sp[ $key ] = $old[ $key ];
			}
			else
			{
				unset( $sp[ $key ] );
			}
		}

		if( is_array( $posted ) && array_key_exists( 'pe_confirm_signature', $posted ) )
		{
			$signature = MyAgilePrivacy::sanitise_settings( 'pe_confirm_signature', $posted['pe_confirm_signature'] );
			$stored    = ( isset( $old['pe_confirm_signature'] ) && is_string( $old['pe_confirm_signature'] ) ) ? $old['pe_confirm_signature'] : '';

			$sp['pe_confirm_signature'] = $signature;

			if( '' === $signature )
			{
				unset( $sp['pe_confirm_time'] );
			}
			elseif( $signature !== $stored )
			{
				$sp['pe_confirm_time'] = time();
			}
		}

		$after['site_and_policy_settings'] = $sp;

		return self::map_us_child_bands_rule( $after );
	}

	/**
	 * Keeps the stored company name when Colorado or Delaware is selected and the new one has no visible text.
	 *
	 * @param array $before settings before the save
	 * @param array $after settings about to be saved
	 * @return array
	 */
	private static function map_cpa_keep_identity_name( $before, $after )
	{
		if( !is_array( $before ) ||
			!is_array( $after ) ||
			!isset( $before['site_and_policy_settings']['identity_name'] ) ||
			!isset( $after['site_and_policy_settings'] ) ||
			!is_array( $after['site_and_policy_settings'] ) ||
			MyAgilePrivacyRegulationHelper::isControllerNameEmpty( $before['site_and_policy_settings']['identity_name'] ) ||
			!MyAgilePrivacyRegulationHelper::isControllerNameEmpty( isset( $after['site_and_policy_settings']['identity_name'] ) ? $after['site_and_policy_settings']['identity_name'] : '' ) )
		{
			return $after;
		}

		$helper   = new MyAgilePrivacyRegulationHelper( $after );
		$colorado = $helper->isColoradoSelected();
		$selected = $helper->getUsRegulationsSelected();
		$delaware = ( isset( $after['pa'] ) && is_scalar( $after['pa'] ) && MyAgilePrivacy::looseEqualsPhp8( $after['pa'], 1 ) && isset( $selected['dpdpa'] ) );

		// the request settings must not linger in the shared helper state
		new MyAgilePrivacyRegulationHelper();

		if( $colorado || $delaware )
		{
			$after['site_and_policy_settings']['identity_name'] = $before['site_and_policy_settings']['identity_name'];
		}

		return $after;
	}

	/**
	* Notes a sync answer whose posts are not written yet; a discarded one also counts.
	*/
	private function map_sync_resume_note( $discarded )
	{
		$mark = MyAgilePrivacy::get_option( MAP_PLUGIN_SYNC_RESUME, null );
		$pending = is_array( $mark );

		if( $pending && !$discarded )
		{
			return;
		}

		$mark = $this->map_sync_resume_read();
		$mark['count'] = $discarded ? $mark['count'] + 1 : $mark['count'];

		MyAgilePrivacy::update_option( MAP_PLUGIN_SYNC_RESUME, $mark );
	}

	/**
	* The stored note with its fields checked, or a new one.
	*/
	private function map_sync_resume_read()
	{
		$mark = MyAgilePrivacy::get_option( MAP_PLUGIN_SYNC_RESUME, null );
		$pending = is_array( $mark );
		$out = array(
			'since'	=>	( $pending && isset( $mark['since'] ) && is_scalar( $mark['since'] ) ) ? MyAgilePrivacy::intvalPhp8( $mark['since'] ) : time(),
			'count'	=>	( $pending && isset( $mark['count'] ) && is_scalar( $mark['count'] ) ) ? MyAgilePrivacy::intvalPhp8( $mark['count'] ) : 0,
		);

		if( $pending && isset( $mark['asked'] ) && is_scalar( $mark['asked'] ) )
		{
			$out['asked'] = MyAgilePrivacy::intvalPhp8( $mark['asked'] );
		}

		if( $pending && isset( $mark['added'] ) && is_array( $mark['added'] ) )
		{
			$out['added'] = array_values( array_map( 'strval', array_filter( $mark['added'], 'is_scalar' ) ) );
		}

		return $out;
	}

	/**
	* Whether a pending note asks for the whole answer now.
	*/
	private function map_sync_resume_ask()
	{
		if( !is_array( MyAgilePrivacy::get_option( MAP_PLUGIN_SYNC_RESUME, null ) ) )
		{
			return false;
		}

		$mark = $this->map_sync_resume_read();

		if( isset( $mark['asked'] ) && abs( time() - $mark['asked'] ) < 12 * HOUR_IN_SECONDS )
		{
			return false;
		}

		$mark['asked'] = time();

		MyAgilePrivacy::update_option( MAP_PLUGIN_SYNC_RESUME, $mark );

		return true;
	}

	/**
	* Keeps services to publish for the sync that writes the posts.
	*/
	private function map_sync_resume_keep_added( $added )
	{
		$mark = $this->map_sync_resume_read();
		$kept = isset( $mark['added'] ) ? $mark['added'] : array();

		foreach( $added as $item )
		{
			if( is_scalar( $item ) && !in_array( (string) $item, $kept, true ) )
			{
				$kept[] = (string) $item;
			}
		}

		$mark['added'] = $kept;

		MyAgilePrivacy::update_option( MAP_PLUGIN_SYNC_RESUME, $mark );
	}

	/**
	* Clears the note once the posts of the answer are written; returns the services it kept.
	*/
	private function map_sync_resume_clear()
	{
		if( !is_array( MyAgilePrivacy::get_option( MAP_PLUGIN_SYNC_RESUME, null ) ) )
		{
			return array();
		}

		$mark = $this->map_sync_resume_read();

		delete_option( MAP_PLUGIN_SYNC_RESUME );
		MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_SYNC_RESUME );

		return isset( $mark['added'] ) ? $mark['added'] : array();
	}

	/**
	* Adds kept services to the automatic options of the answer.
	*/
	private static function map_merge_added_cookies( $raw, $added )
	{
		$options = is_string( $raw ) ? json_decode( $raw, true ) : null;

		if( !is_array( $options ) )
		{
			$options = array();
		}

		if( !isset( $options['forced'] ) || !is_array( $options['forced'] ) )
		{
			$options['forced'] = array();
		}

		$list = ( isset( $options['added_cookies'] ) && is_array( $options['added_cookies'] ) ) ? $options['added_cookies'] : array();
		$options['added_cookies'] = array_values( array_unique( array_merge( array_map( 'strval', array_filter( $list, 'is_scalar' ) ), $added ) ) );

		$json = json_encode( $options );

		return is_string( $json ) ? $json : $raw;
	}

	/**
	* Log line for a sync that leaves cookies and policies untouched.
	*/
	private static function map_multilang_guard_note( $langs, $state )
	{
		global $sitepress;

		// read from the plugins themselves: with the default language undetermined the flags of the list are already off
		$found = array(
			'wpml'				=>	function_exists( 'icl_object_id' ) && $sitepress,
			'polylang'			=>	defined( 'POLYLANG_FILE' ) && function_exists( 'pll_default_language' ),
			'falang'			=>	function_exists( 'FALANG' ) && function_exists( 'falang_default_language' ),
			'translatepress'	=>	defined( 'TRP_PLUGIN_VERSION' ),
			'weglot'			=>	class_exists( 'Weglot\Parser\Parser' ),
		);
		$plugin = implode( ',', array_keys( array_filter( $found ) ) );

		if( 2 === $state )
		{
			$reason = 'default language not determined';
		}
		elseif( empty( $langs['language_list_codes'] ) )
		{
			$reason = 'empty language list';
		}
		else
		{
			$reason = 'default language not in the list';
		}

		if( function_exists( 'wp_doing_cron' ) ? wp_doing_cron() : ( defined( 'DOING_CRON' ) && DOING_CRON ) )
		{
			$context = 'cron';
		}
		elseif( defined( 'WP_CLI' ) && WP_CLI )
		{
			$context = 'cli';
		}
		elseif( defined( 'DOING_AJAX' ) && DOING_AJAX )
		{
			$context = 'ajax';
		}
		else
		{
			$context = is_admin() ? 'admin' : 'frontend';
		}

		return array( 'multilang guard' => $state, 'reason' => $reason, 'plugin' => $plugin, 'context' => $context );
	}

	/**
	* Installed version of the advanced plugin, or an empty string.
	*/
	private function map_summary_advanced_version()
	{
		if( defined( 'MAP_ADVANCED_VERSION' ) && is_string( MAP_ADVANCED_VERSION ) )
		{
			return MAP_ADVANCED_VERSION;
		}

		if( class_exists( 'MAP_Package_Installer' ) )
		{
			try
			{
				$installer = new MAP_Package_Installer();
				$version = $installer->get_installed_advanced_version();

				return is_string( $version ) ? $version : '';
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

		return '';
	}

	/**
	 * Policy Assistant values a save does not clear or lower: location, audience, completion.
	 *
	 * @param array $before settings before the save
	 * @param array $after settings about to be saved
	 * @param mixed $posted the posted Policy Assistant fields
	 * @return array
	 */
	private static function map_assistant_keep_saved( $before, $after, $posted )
	{
		if( !is_array( $after ) || !isset( $after['site_and_policy_settings'] ) || !is_array( $after['site_and_policy_settings'] ) )
		{
			return $after;
		}

		$old = ( is_array( $before ) && isset( $before['site_and_policy_settings'] ) && is_array( $before['site_and_policy_settings'] ) ) ? $before['site_and_policy_settings'] : array();
		$sp  = $after['site_and_policy_settings'];

		// a saved location or audience is changed, not removed
		foreach( array( 'base_location', 'customer_location' ) as $key )
		{
			if( isset( $old[ $key ] ) && is_string( $old[ $key ] ) && '' !== trim( $old[ $key ] ) &&
				( !isset( $sp[ $key ] ) || !is_string( $sp[ $key ] ) || '' === trim( $sp[ $key ] ) ) )
			{
				$sp[ $key ] = $old[ $key ];
			}
		}

		if( is_array( $posted ) && array_key_exists( 'completion_percentage', $posted ) )
		{
			$percent = ( isset( $sp['completion_percentage'] ) && is_scalar( $sp['completion_percentage'] ) ) ? MyAgilePrivacy::intvalPhp8( $sp['completion_percentage'] ) : 0;
			$percent = max( 0, min( 100, $percent ) );

			if( isset( $old['completion_percentage'] ) && is_scalar( $old['completion_percentage'] ) )
			{
				$percent = max( $percent, min( 100, MyAgilePrivacy::intvalPhp8( $old['completion_percentage'] ) ) );
			}

			$sp['completion_percentage'] = $percent;
		}

		$after['site_and_policy_settings'] = $sp;

		return $after;
	}

	/**
	 * Step 4 mark of the Policy Assistant.
	 *
	 * @param array $settings settings about to be saved
	 * @param mixed $step the posted step the save leaves
	 * @return array
	 */
	private static function map_assistant_minors_mark( $settings, $step )
	{
		if( !is_array( $settings ) || !isset( $settings['site_and_policy_settings'] ) || !is_array( $settings['site_and_policy_settings'] ) ||
			!is_string( $step ) || !preg_match( '/^[1-6]$/', $step ) )
		{
			return $settings;
		}

		if( !( isset( $settings['pa'] ) && MyAgilePrivacy::looseEqualsPhp8( $settings['pa'], 1 ) ) )
		{
			$settings['site_and_policy_settings']['site_features_minors_asked'] = false;
		}
		elseif( '4' === $step )
		{
			$settings['site_and_policy_settings']['site_features_minors_asked'] = true;
		}

		return $settings;
	}

	/**
	 * Policy Assistant regulations and areas a save keeps as stored when they cannot produce their text.
	 *
	 * @param array $before settings before the save
	 * @param array $after settings about to be saved
	 * @return array
	 */
	private static function map_assistant_keep_paid( $before, $after )
	{
		if( !is_array( $before ) || !is_array( $after ) || !isset( $after['site_and_policy_settings'] ) || !is_array( $after['site_and_policy_settings'] ) ||
			( isset( $before['pa'] ) && is_scalar( $before['pa'] ) && MyAgilePrivacy::looseEqualsPhp8( $before['pa'], 1 ) ) )
		{
			return $after;
		}

		$old  = ( isset( $before['site_and_policy_settings'] ) && is_array( $before['site_and_policy_settings'] ) ) ? $before['site_and_policy_settings'] : array();
		$sp   = $after['site_and_policy_settings'];
		$seat = ( isset( $sp['base_location'] ) && is_scalar( $sp['base_location'] ) ) ? (string) $sp['base_location'] : '';

		foreach( MyAgilePrivacyRegulationHelper::getPaidAssistantKeys( $seat ) as $key )
		{
			if( array_key_exists( $key, $old ) )
			{
				$sp[ $key ] = $old[ $key ];
			}
			else
			{
				unset( $sp[ $key ] );
			}
		}

		$after['site_and_policy_settings'] = $sp;

		return $after;
	}

	/**
	 * Opens the group of a suspended regulation badge, its label and its information button.
	 */
	public static function map_print_suspended_open()
	{
		echo '<span class="map-reg-suspended">';
	}

	/**
	 * Prints the label and the information button of a suspended regulation, then closes the group.
	 */
	public static function map_print_suspended_close()
	{
		$text = __( 'Your license does not allow this regulation to be reactivated. It stays saved and becomes active again on its own when you renew or reactivate your license.', 'MAP_txt' );

		echo '<span class="map-reg-suspended-mark">';
		echo '<span class="badge rounded-pill map-badge-suspended ms-1">' . esc_html( _x( 'suspended', 'regulation status', 'MAP_txt' ) ) . '</span>';
		echo '<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="' . esc_attr( $text ) . '"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>';
		echo '</span></span>';
	}

	/**
	 * The company email is required: once set it can be changed, not removed.
	 *
	 * @param array $before settings before the save
	 * @param array $after settings about to be saved
	 * @return array
	 */
	private static function map_keep_identity_email( $before, $after )
	{
		if( isset( $before['site_and_policy_settings']['identity_email'] ) &&
			is_string( $before['site_and_policy_settings']['identity_email'] ) &&
			'' !== $before['site_and_policy_settings']['identity_email'] &&
			is_array( $after ) && isset( $after['site_and_policy_settings'] ) &&
			is_array( $after['site_and_policy_settings'] ) &&
			( !isset( $after['site_and_policy_settings']['identity_email'] ) ||
				!is_string( $after['site_and_policy_settings']['identity_email'] ) ||
				'' === trim( $after['site_and_policy_settings']['identity_email'] ) ) )
		{
			$after['site_and_policy_settings']['identity_email'] = $before['site_and_policy_settings']['identity_email'];
		}

		return $after;
	}

	/**
	 * A ticked age band wins over the box stating none is known.
	 *
	 * @param array $settings settings about to be saved
	 * @return array
	 */
	private static function map_us_child_bands_rule( $settings )
	{
		if( !is_array( $settings ) || !isset( $settings['site_and_policy_settings'] ) || !is_array( $settings['site_and_policy_settings'] ) )
		{
			return $settings;
		}

		$sp = $settings['site_and_policy_settings'];

		if( isset( $sp['site_features_us_child_not_known'] ) && true === $sp['site_features_us_child_not_known'] )
		{
			foreach( array( 'u13', '13_15', '16_17' ) as $band )
			{
				if( isset( $sp[ 'site_features_us_child_' . $band ] ) && true === $sp[ 'site_features_us_child_' . $band ] )
				{
					$sp['site_features_us_child_not_known'] = false;
				}
			}
		}

		$settings['site_and_policy_settings'] = $sp;

		return $settings;
	}

	/**
	 * Rules of a settings save that an import applies too.
	 *
	 * @param array $before settings before the import
	 * @param array $after settings about to be stored
	 * @return array
	 */
	public static function map_import_save_rules( $before, $after )
	{
		$after = self::map_assistant_keep_saved( $before, $after, null );
		$after = self::map_assistant_keep_paid( $before, $after );
		$after = self::map_keep_identity_email( $before, $after );
		$after = self::map_cpa_keep_identity_name( $before, $after );

		return self::map_us_child_bands_rule( $after );
	}

	/**
	 * Absolute time limit of a local cache refresh.
	 */
	private function map_local_cache_deadline()
	{
		$limit = 120;
		$max = @ini_get( 'max_execution_time' );
		$max = is_scalar( $max ) ? MyAgilePrivacy::intvalPhp8( $max ) : 0;

		if( $max > 0 )
		{
			$limit = (int) max( 1, min( 120, floor( $max / 3 ) ) );
		}

		return time() + $limit;
	}

	/**
	 * Whether the local cache is kept on this site.
	 */
	private static function map_local_cache_gate( $rconfig, $settings )
	{
		if( defined( 'MAP_DEV_MODE' ) && MAP_DEV_MODE )
		{
			return false;
		}

		if( !is_array( $settings ) || !isset( $settings['pa'] ) || !is_scalar( $settings['pa'] ) ||
			!MyAgilePrivacy::looseEqualsPhp8( $settings['pa'], 1 ) )
		{
			return false;
		}

		return !( is_array( $rconfig ) && isset( $rconfig['forbid_local_js_caching'] ) &&
			is_scalar( $rconfig['forbid_local_js_caching'] ) && MyAgilePrivacy::looseEqualsPhp8( $rconfig['forbid_local_js_caching'], 1 ) );
	}

	/**
	 * Whether the advertising module files are kept locally.
	 */
	private static function map_cache_iab_on( $rconfig, $settings )
	{
		return ( is_array( $rconfig ) && isset( $rconfig['allow_iab'] ) && is_scalar( $rconfig['allow_iab'] ) &&
			MyAgilePrivacy::looseEqualsPhp8( $rconfig['allow_iab'], 1 ) &&
			is_array( $settings ) && !empty( $settings['enable_iab_tcf'] ) );
	}

	/**
	 * Whether the external loader is kept locally.
	 */
	private static function map_cache_ext_on( $rconfig )
	{
		return ( is_array( $rconfig ) && isset( $rconfig['manifest_added_files'] ) && is_array( $rconfig['manifest_added_files'] ) &&
			isset( $rconfig['manifest_added_files']['map_loader.js'] ) && is_array( $rconfig['manifest_added_files']['map_loader.js'] ) );
	}

	/**
	 * Release number of an artifact for this plugin version, or an empty string.
	 */
	private static function map_cache_pin( $artifact )
	{
		return MyAgilePrivacy::release_pin( $artifact );
	}

	/**
	 * Printable release number of an artifact.
	 */
	private static function map_cache_pin_label( $artifact )
	{
		$pin = self::map_cache_pin( $artifact );

		return ( '' !== $pin ) ? $pin : 'x';
	}

	/**
	 * Source and fingerprint the local cache follows for the given data.
	 */
	private static function map_cache_source_for( $rconfig, $settings )
	{
		$ext = self::map_cache_ext_on( $rconfig );
		$stored = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST, null );

		if( MyAgilePrivacy::site_manifest_usable( $stored ) )
		{
			$manifest = MyAgilePrivacy::parse_site_manifest( $stored );
			$fp = $manifest['fp'];

			if( $ext && !isset( $manifest['files']['map_loader.js'] ) )
			{
				$fp .= '|' . self::map_cache_pin_label( 'map-loader' ) . '|ext=1';
			}

			return array( 'source' => 'site', 'fp' => $fp, 'manifest' => $manifest );
		}

		$fp = self::map_cache_pin_label( 'cookie-shield' ) . '|' . self::map_cache_pin_label( 'iab' ) .
			'|iab=' . ( self::map_cache_iab_on( $rconfig, $settings ) ? '1' : '0' ) .
			'|' . self::map_cache_pin_label( 'map-loader' ) . '|ext=' . ( $ext ? '1' : '0' );

		return array( 'source' => 'pin', 'fp' => $fp, 'manifest' => null );
	}

	/**
	 * Raises or clears the pending local cache refresh; a null state only raises it.
	 */
	private static function map_site_manifest_mark( $finished )
	{
		$rconfig = MyAgilePrivacy::get_rconfig();
		$settings = MyAgilePrivacy::get_settings();
		$stored = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST_PENDING, null );
		$current = is_string( $stored ) ? $stored : '';
		$want = '';

		if( self::map_local_cache_gate( $rconfig, $settings ) )
		{
			$now = self::map_cache_source_for( $rconfig, $settings );
			$assoc = MyAgilePrivacy::get_option( MAP_MANIFEST_ASSOC, null );
			$applied = ( is_array( $assoc ) && isset( $assoc['source'], $assoc['fp'] ) &&
				$assoc['source'] === $now['source'] && $assoc['fp'] === $now['fp'] );

			if( false === $finished || !$applied )
			{
				$want = $now['fp'];
			}
			elseif( null === $finished )
			{
				return;
			}
		}

		// the row is kept even when empty, so that pages read it from the autoloaded options
		if( $want !== $current || !is_string( $stored ) )
		{
			MyAgilePrivacy::update_option( MAP_SITE_MANIFEST_PENDING, $want );
		}
	}

	/**
	 * Runs a pending local cache refresh, without a call to the server.
	 */
	private function map_consume_site_manifest_pending()
	{
		$pending = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST_PENDING, '' );

		if( !is_string( $pending ) || '' === $pending )
		{
			return null;
		}

		if( MyAgilePrivacy::get_option( MAP_PLUGIN_DO_SYNC_NOW, 0 ) || get_transient( 'map_sync_pause' ) || get_transient( 'map_download_brake' ) ||
			get_transient( 'map_site_manifest_retry' ) )
		{
			return null;
		}

		if( !$this->take_sync_lock() )
		{
			return null;
		}

		MyAgilePrivacy::drop_option_cache( MAP_SITE_MANIFEST_PENDING );
		MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_RCONFIG );
		MyAgilePrivacy::drop_option_cache( MAP_PLUGIN_SETTINGS_FIELD );

		$pending = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST_PENDING, '' );

		if( !is_string( $pending ) || '' === $pending )
		{
			$this->release_sync_lock();
			return null;
		}

		try
		{
			$rconfig = MyAgilePrivacy::get_rconfig();
			$the_settings = MyAgilePrivacy::get_settings();

			if( self::map_local_cache_gate( $rconfig, $the_settings ) )
			{
				set_transient( 'map_site_manifest_retry', 1, 15 * MINUTE_IN_SECONDS );

				$result = $this->map_refresh_local_cache( $rconfig, $the_settings, $this->map_local_cache_deadline() );

				MyAgilePrivacy::refresh_iab_vendor_count( $rconfig, $the_settings );

				self::map_site_manifest_mark( $result['finished'] );
			}
			else
			{
				MyAgilePrivacy::update_option( MAP_SITE_MANIFEST_PENDING, '' );
			}
		}
		catch( Exception $e )
		{
			self::map_pending_refresh_failed( $e );
		}
		catch( Error $e )
		{
			self::map_pending_refresh_failed( $e );
		}

		$this->release_sync_lock();

		return null;
	}

	/**
	 * Leaves the state consistent after a failed pending refresh.
	 */
	private static function map_pending_refresh_failed( $e )
	{
		MyAgilePrivacy::update_option( MAP_SITE_MANIFEST_PENDING, '' );

		set_transient( 'map_sync_pause', 1, HOUR_IN_SECONDS );

		if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'cache refresh error: ' . get_class( $e ) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() );
	}

	/**
	 * Refreshes the local copies of the scripts: array( 'finished' => bool, 'source' => string, 'fp' => string ).
	 */
	private function map_refresh_local_cache( $rconfig, $the_settings, $deadline )
	{
		if( defined( 'MAP_DEV_MODE' ) && MAP_DEV_MODE )
		{
			$this->map_refresh_dev_cache( $rconfig, $the_settings );

			return array( 'finished' => true, 'source' => '', 'fp' => '' );
		}

		$directory = MyAgilePrivacy::get_base_directory_for_cache();

		self::map_drop_stale_tmp_files( $directory );

		$now = self::map_cache_source_for( $rconfig, $the_settings );
		$prev = MyAgilePrivacy::get_option( MAP_MANIFEST_ASSOC, null );

		$run = array(
			'base'    => 'https://localcdn.myagileprivacy.com/',
			'dir'     => is_string( $directory ) ? $directory : '',
			'hash'    => function_exists( 'hash_file' ),
			'staging' => self::map_cache_staging_ok( $directory ),
			'prev'    => ( is_array( $prev ) && isset( $prev['files'] ) && is_array( $prev['files'] ) ) ? $prev['files'] : array(),
			'public'  => null,
			'rconfig' => $rconfig,
			'reject'  => self::map_artifact_reject_get(),
			'changed' => false,
			'src'     => array(),
			'why'     => array(),
		);

		if( !$run['hash'] )
		{
			$run['why'][] = 'no_hash_file';
		}

		$jobs = self::map_cache_jobs( $now, $rconfig, $the_settings, $run );
		$files = array();
		$done = array();
		$finished = true;
		$index = 0;

		foreach( $jobs as $job )
		{
			if( $index > 0 && time() >= $deadline )
			{
				$finished = false;
				break;
			}

			$index++;

			$entries = $this->map_cache_run_job( $job, $run );
			$done[ $job['a'] ] = true;

			foreach( $entries as $name => $entry )
			{
				$files[ $name ] = $entry;
			}
		}

		// what was not reached keeps what it had
		if( !$finished )
		{
			foreach( $run['prev'] as $name => $entry )
			{
				$artifact = self::map_cache_entry_artifact( $name );

				if( !isset( $done[ $artifact ] ) && isset( $jobs[ $artifact ] ) && !isset( $files[ $name ] ) && is_array( $entry ) )
				{
					$files[ $name ] = $entry;
				}
			}
		}

		$public = is_array( $run['public'] ) ? $run['public'] : null;
		$version_file = ( null !== $public && isset( $public['manifest_version_file'] ) && is_scalar( $public['manifest_version_file'] ) ) ? $public['manifest_version_file'] :
			( ( is_array( $prev ) && isset( $prev['manifest_version_file'] ) && is_scalar( $prev['manifest_version_file'] ) ) ? $prev['manifest_version_file'] : null );

		$source = $now['source'];
		$fp = $now['fp'];

		if( !$finished )
		{
			$source = ( is_array( $prev ) && isset( $prev['source'] ) && is_string( $prev['source'] ) ) ? $prev['source'] : '';
			$fp = ( is_array( $prev ) && isset( $prev['fp'] ) && is_string( $prev['fp'] ) ) ? $prev['fp'] : '';
		}

		MyAgilePrivacy::update_option( MAP_MANIFEST_ASSOC, array(
			'manifest_version_file' => $version_file,
			'files'                 => $files,
			'source'                => $source,
			'fp'                    => $fp,
		) );

		self::map_site_manifest_note( array( 'src' => $run['src'], 'cwhy' => implode( ',', array_unique( $run['why'] ) ) ) );

		if( $run['changed'] )
		{
			MyAgilePrivacy::flush_json_cache();
		}

		// whatever kept it out, a missing main script must not bring the sync back on every page
		if( !MyAgilePrivacy::cached_file_exists( 'cookie-shield.js' ) && !get_transient( 'map_download_brake' ) )
		{
			set_transient( 'map_download_brake', 1, 12 * HOUR_IN_SECONDS );
		}

		return array( 'finished' => $finished, 'source' => $now['source'], 'fp' => $now['fp'] );
	}

	/**
	 * Artifact a cached file belongs to.
	 */
	private static function map_cache_entry_artifact( $name )
	{
		$artifact = MyAgilePrivacy::site_manifest_name_artifact( $name );

		return ( '' !== $artifact ) ? $artifact : 'extra';
	}

	/**
	 * Work list of a refresh, keyed by artifact.
	 */
	private static function map_cache_jobs( $now, $rconfig, $settings, $run )
	{
		$iab = self::map_cache_iab_on( $rconfig, $settings );
		$ext = self::map_cache_ext_on( $rconfig );
		$jobs = array();

		if( 'site' === $now['source'] )
		{
			$groups = array();

			foreach( $now['manifest']['files'] as $name => $entry )
			{
				$artifact = $entry['a'];

				if( !$iab && ( 'iab' === $artifact || 'iab-data' === $artifact ) )
				{
					continue;
				}

				if( !isset( $groups[ $artifact ] ) )
				{
					$groups[ $artifact ] = array( 'version' => $entry['version'], 'list' => array() );
				}

				$groups[ $artifact ]['list'][ $name ] = array(
					'url' => $run['base'] . $entry['path'],
					'sha' => isset( $entry['sha256'] ) ? $entry['sha256'] : null,
					'v'   => $entry['version'],
				);
			}

			foreach( array( 'cookie-shield', 'iab', 'map-loader' ) as $artifact )
			{
				if( isset( $groups[ $artifact ] ) )
				{
					$jobs[ $artifact ] = array( 'a' => $artifact, 'type' => 'site', 'version' => $groups[ $artifact ]['version'], 'list' => $groups[ $artifact ]['list'] );
				}
			}

			if( $ext && !isset( $jobs['map-loader'] ) )
			{
				$jobs['map-loader'] = array( 'a' => 'map-loader', 'type' => 'pin', 'version' => self::map_cache_pin( 'map-loader' ) );
			}

			if( isset( $groups['iab-data'] ) )
			{
				$jobs['iab-data'] = array( 'a' => 'iab-data', 'type' => 'data', 'list' => $groups['iab-data']['list'] );
			}
		}
		else
		{
			$jobs['cookie-shield'] = array( 'a' => 'cookie-shield', 'type' => 'pin', 'version' => self::map_cache_pin( 'cookie-shield' ) );

			if( $iab )
			{
				$jobs['iab'] = array( 'a' => 'iab', 'type' => 'pin', 'version' => self::map_cache_pin( 'iab' ) );
			}

			if( $ext )
			{
				$jobs['map-loader'] = array( 'a' => 'map-loader', 'type' => 'pin', 'version' => self::map_cache_pin( 'map-loader' ) );
			}

			if( $iab )
			{
				$jobs['iab-data'] = array( 'a' => 'iab-data', 'type' => 'public-data' );
			}
		}

		if( count( self::map_cache_extra_list( $rconfig ) ) > 0 )
		{
			$jobs['extra'] = array( 'a' => 'extra', 'type' => 'extra' );
		}

		return $jobs;
	}

	/**
	 * Runs one artifact of a refresh and returns its entries for the stored association.
	 */
	private function map_cache_run_job( $job, &$run )
	{
		$artifact = $job['a'];

		if( 'site' === $job['type'] )
		{
			$run['src'][ $artifact ] = 'site';

			return self::map_cache_apply_code( $artifact, $job['version'], $job['list'], true, $run );
		}

		if( 'pin' === $job['type'] )
		{
			return self::map_cache_run_pin( $artifact, $job['version'], $run );
		}

		if( 'data' === $job['type'] )
		{
			return self::map_cache_apply_data( $job['list'], $run );
		}

		if( 'public-data' === $job['type'] )
		{
			$public = self::map_cache_public_manifest( $run );

			if( null === $public )
			{
				return self::map_cache_keep_entries( 'iab-data', null, $run );
			}

			$list = array();

			foreach( $public['files'] as $key => $details )
			{
				$name = is_string( $key ) ? basename( $key ) : '';

				if( 'iab-data' === MyAgilePrivacy::site_manifest_name_artifact( $name ) && 'MyAgilePrivacyIabTCF/' . $name === $key &&
					is_array( $details ) && isset( $details['version'] ) && MyAgilePrivacy::is_plain_version( $details['version'] ) )
				{
					$list[ $name ] = array( 'url' => $run['base'] . $key, 'sha' => null, 'v' => $details['version'] );
				}
			}

			return self::map_cache_apply_data( $list, $run );
		}

		return self::map_cache_apply_extra( $run );
	}

	/**
	 * Refreshes one artifact from its release folder.
	 */
	private static function map_cache_run_pin( $artifact, $pin, &$run )
	{
		$code = 404;
		$files = array();

		if( '' === $pin )
		{
			$run['why'][] = $artifact . ':pin_invalid';
		}
		elseif( isset( $run['reject'][ $artifact ] ) && $run['reject'][ $artifact ]['v'] === $pin )
		{
			$run['src'][ $artifact ] = 'kept';
			$run['why'][] = $artifact . ':held';

			return self::map_cache_keep_entries( $artifact, $pin, $run );
		}
		else
		{
			$fetched = MyAgilePrivacy::fetch_release_files( $artifact, $pin );
			$code = $fetched['code'];
			$files = $fetched['files'];
		}

		if( 200 === $code && !empty( $files ) )
		{
			$run['src'][ $artifact ] = 'pin';
			$list = array();

			foreach( $files as $name => $sha256 )
			{
				$list[ $name ] = array( 'url' => $run['base'] . 'releases/' . $artifact . '/' . $pin . '/' . $name, 'sha' => $sha256, 'v' => $pin );
			}

			return self::map_cache_apply_code( $artifact, $pin, $list, true, $run );
		}

		if( 200 === $code )
		{
			$run['src'][ $artifact ] = 'kept';
			$run['why'][] = $artifact . ':rejected';
			self::map_artifact_reject_set( $artifact, $pin, $run );

			return self::map_cache_keep_entries( $artifact, $pin, $run );
		}

		if( 404 !== $code )
		{
			$run['src'][ $artifact ] = 'kept';
			$run['why'][] = $artifact . ( 0 === $code ? ':unreachable' : ':pin_unavailable' );

			return self::map_cache_keep_entries( $artifact, $pin, $run );
		}

		$root = self::map_cache_root_files( $artifact, $run );
		$min = MyAgilePrivacy::site_manifest_min_version( $artifact );

		if( empty( $root['list'] ) || '' === $min || version_compare( $root['version'], $min, '<' ) )
		{
			$run['src'][ $artifact ] = 'kept';
			$run['why'][] = $artifact . ':root_below';

			return self::map_cache_keep_entries( $artifact, ( '' !== $pin ) ? $pin : null, $run );
		}

		$run['src'][ $artifact ] = 'root';

		return self::map_cache_apply_code( $artifact, $root['version'], $root['list'], false, $run );
	}

	/**
	 * Files of an artifact at the CDN root: array( 'version' => string, 'list' => array ).
	 */
	private static function map_cache_root_files( $artifact, &$run )
	{
		$out = array( 'version' => '', 'list' => array() );

		if( 'map-loader' === $artifact )
		{
			$rconfig = $run['rconfig'];
			$details = self::map_cache_ext_on( $rconfig ) ? $rconfig['manifest_added_files']['map_loader.js'] : null;

			if( is_array( $details ) && isset( $details['version'] ) && MyAgilePrivacy::is_plain_version( $details['version'] ) )
			{
				$out['version'] = $details['version'];
				$out['list']['map_loader.js'] = array( 'url' => $run['base'] . 'map_loader.js', 'sha' => null, 'v' => $details['version'] );
			}

			return $out;
		}

		$public = self::map_cache_public_manifest( $run );

		if( null === $public )
		{
			return $out;
		}

		$main = ( 'cookie-shield' === $artifact ) ? 'cookie-shield.js' : 'MyAgilePrivacyIabTCF/MyAgilePrivacyIabTCF.js';

		foreach( $public['files'] as $key => $details )
		{
			if( !is_string( $key ) || !is_array( $details ) || !isset( $details['version'] ) || !MyAgilePrivacy::is_plain_version( $details['version'] ) )
			{
				continue;
			}

			$name = basename( $key );
			$expected_key = ( 'cookie-shield' === $artifact ) ? $name : 'MyAgilePrivacyIabTCF/' . $name;

			if( MyAgilePrivacy::site_manifest_name_artifact( $name ) !== $artifact || $expected_key !== $key )
			{
				continue;
			}

			$out['list'][ $name ] = array( 'url' => $run['base'] . $key, 'sha' => null, 'v' => $details['version'] );

			if( $key === $main )
			{
				$out['version'] = $details['version'];
			}
		}

		if( '' === $out['version'] )
		{
			$out['list'] = array();
		}

		return $out;
	}

	/**
	 * Public manifest of the CDN root, read once per refresh, or null.
	 */
	private static function map_cache_public_manifest( &$run )
	{
		if( null !== $run['public'] )
		{
			return is_array( $run['public'] ) ? $run['public'] : null;
		}

		$run['public'] = false;

		if( '' === $run['dir'] )
		{
			return null;
		}

		MyAgilePrivacy::download_remote_file( $run['base'] . 'version_manifest.json', 'version_manifest.json', null, null, null, true );

		$content = @file_get_contents( $run['dir'] . 'version_manifest.json' );
		$manifest = is_string( $content ) ? json_decode( $content, true ) : null;

		if( is_array( $manifest ) && isset( $manifest['files'] ) && is_array( $manifest['files'] ) )
		{
			$run['public'] = $manifest;

			return $manifest;
		}

		return null;
	}

	/**
	 * Entry of the stored association for a cached file.
	 */
	private static function map_cache_entry( $name, $artifact, $version, $local_version )
	{
		$iab = ( 'iab' === $artifact || 'iab-data' === $artifact );

		$entry = array(
			'filename'       => $name,
			'version'        => $version,
			'iab'            => $iab,
			'remote_details' => array( 'version' => $version, 'iab' => $iab ),
		);

		if( MyAgilePrivacy::is_plain_version( $local_version ) )
		{
			$entry['local_version'] = $local_version;
		}

		return $entry;
	}

	/**
	 * Version of the bytes on disk recorded by the previous refresh, or null.
	 */
	private static function map_cache_prev_local_version( $name, $run )
	{
		if( isset( $run['prev'][ $name ] ) && is_array( $run['prev'][ $name ] ) && isset( $run['prev'][ $name ]['local_version'] ) &&
			MyAgilePrivacy::is_plain_version( $run['prev'][ $name ]['local_version'] ) )
		{
			return $run['prev'][ $name ]['local_version'];
		}

		return null;
	}

	/**
	 * Previous entries of an artifact, with the wanted version when one is given.
	 */
	private static function map_cache_keep_entries( $artifact, $version, $run )
	{
		$out = array();

		foreach( $run['prev'] as $name => $entry )
		{
			if( !is_string( $name ) || !is_array( $entry ) || self::map_cache_entry_artifact( $name ) !== $artifact )
			{
				continue;
			}

			$wanted = ( null !== $version ) ? $version :
				( ( isset( $entry['version'] ) && is_string( $entry['version'] ) ) ? $entry['version'] : '' );

			$out[ $name ] = self::map_cache_entry( $name, $artifact, $wanted, self::map_cache_prev_local_version( $name, $run ) );
		}

		return $out;
	}

	/**
	 * Updates a whole code artifact through staging files, or leaves it as it was.
	 */
	private static function map_cache_apply_code( $artifact, $version, $list, $hashed, &$run )
	{
		$dir = $run['dir'];
		$verify = ( $hashed && $run['hash'] );

		if( '' === $dir || empty( $list ) )
		{
			$run['src'][ $artifact ] = 'kept';

			return self::map_cache_keep_entries( $artifact, $version, $run );
		}

		if( $hashed && isset( $run['reject'][ $artifact ] ) && $run['reject'][ $artifact ]['v'] === $version )
		{
			$run['src'][ $artifact ] = 'kept';
			$run['why'][] = $artifact . ':held';

			return self::map_cache_keep_entries( $artifact, $version, $run );
		}

		$pending = array();

		foreach( $list as $name => $item )
		{
			$path = $dir . $name;

			if( $verify )
			{
				$same = ( is_file( $path ) && $item['sha'] === @hash_file( 'sha256', $path ) );
			}
			else
			{
				$same = ( is_file( $path ) && $version === self::map_cache_prev_local_version( $name, $run ) );
			}

			if( !$same )
			{
				$pending[ $name ] = $item;
			}
		}

		$entries = array();

		foreach( $list as $name => $item )
		{
			$entries[ $name ] = self::map_cache_entry( $name, $artifact, $version, $version );
		}

		if( empty( $pending ) )
		{
			return $entries;
		}

		$staged = array();
		$failed = false;

		foreach( $pending as $name => $item )
		{
			$sha = $verify ? $item['sha'] : null;

			if( $run['staging'] )
			{
				$suffix = $verify ? substr( $sha, 0, 32 ) : MyAgilePrivacy::download_tmp_suffix();

				if( !MyAgilePrivacy::download_remote_file( $item['url'], $name, $item['v'], null, $sha, true, $suffix ) )
				{
					$failed = true;
					break;
				}

				$staged[ $name ] = MyAgilePrivacy::local_cache_tmp_path( $name, $suffix );
			}
			else
			{
				// a folder that takes no new file is written file by file
				if( !MyAgilePrivacy::download_remote_file( $item['url'], $name, $item['v'], null, $sha, true ) )
				{
					$failed = true;
					break;
				}

				$run['changed'] = true;
			}
		}

		if( !$failed && !empty( $staged ) )
		{
			uksort( $staged, array( 'MyAgilePrivacyAdmin', 'map_cache_rename_order' ) );

			foreach( $staged as $name => $path )
			{
				if( ( $verify && $pending[ $name ]['sha'] !== @hash_file( 'sha256', $path ) ) ||
					!MyAgilePrivacy::move_staged_file( $path, $dir . $name ) )
				{
					$run['src'][ $artifact ] = 'kept';
					$run['why'][] = $artifact . ':rename';
					self::map_cache_drop_files( $staged );

					return self::map_cache_keep_entries( $artifact, $version, $run );
				}

				unset( $staged[ $name ] );
				$run['changed'] = true;
			}
		}

		if( $failed )
		{
			self::map_cache_drop_files( $staged );
			$run['src'][ $artifact ] = 'kept';

			if( MyAgilePrivacy::cdn_was_unreachable() )
			{
				$run['why'][] = $artifact . ':unreachable';
			}
			elseif( $hashed )
			{
				$run['why'][] = $artifact . ':rejected';
				self::map_artifact_reject_set( $artifact, $version, $run );
			}
			else
			{
				$run['why'][] = $artifact . ':root_failed';
			}

			return self::map_cache_keep_entries( $artifact, $version, $run );
		}

		return $entries;
	}

	/**
	 * Data files first, scripts last.
	 */
	public static function map_cache_rename_order( $a, $b )
	{
		$a_js = ( '.js' === substr( $a, -3 ) ) ? 1 : 0;
		$b_js = ( '.js' === substr( $b, -3 ) ) ? 1 : 0;

		if( $a_js !== $b_js )
		{
			return $a_js - $b_js;
		}

		return strcmp( $a, $b );
	}

	/**
	 * Removes the given files when present.
	 */
	private static function map_cache_drop_files( $paths )
	{
		foreach( $paths as $path )
		{
			if( is_string( $path ) && '' !== $path && file_exists( $path ) )
			{
				wp_delete_file( $path );
			}
		}
	}

	/**
	 * Data files, refreshed by age.
	 */
	private static function map_cache_apply_data( $list, &$run )
	{
		$entries = array();

		foreach( $list as $name => $item )
		{
			$ok = MyAgilePrivacy::download_remote_file( $item['url'], $name, $item['v'] );
			$entries[ $name ] = self::map_cache_entry( $name, 'iab-data', $item['v'], $ok ? $item['v'] : self::map_cache_prev_local_version( $name, $run ) );
		}

		return $entries;
	}

	/**
	 * Further files listed by the configuration: local name => array( 'key' => listed path, 'details' => listed entry ).
	 */
	private static function map_cache_extra_list( $rconfig )
	{
		$list = array();

		if( !is_array( $rconfig ) || !isset( $rconfig['manifest_added_files'] ) || !is_array( $rconfig['manifest_added_files'] ) )
		{
			return $list;
		}

		foreach( $rconfig['manifest_added_files'] as $key => $details )
		{
			if( !is_string( $key ) || !is_array( $details ) || !isset( $details['version'] ) || !is_string( $details['version'] ) )
			{
				continue;
			}

			$name = basename( $key );

			if( '' === $name || MyAgilePrivacy::site_manifest_allowed_name( $name ) )
			{
				continue;
			}

			$list[ $name ] = array( 'key' => $key, 'details' => $details );
		}

		return $list;
	}

	/**
	 * Further files listed by the configuration, refreshed by age.
	 */
	private static function map_cache_apply_extra( &$run )
	{
		$entries = array();

		foreach( self::map_cache_extra_list( $run['rconfig'] ) as $name => $item )
		{
			$key = $item['key'];
			$details = $item['details'];
			$iab = ( isset( $details['iab'] ) && is_scalar( $details['iab'] ) ) ? $details['iab'] : null;
			$ok = MyAgilePrivacy::download_remote_file( $run['base'] . $key, $name, $details['version'], null );

			$entries[ $name ] = array(
				'filename'       => $name,
				'version'        => $details['version'],
				'iab'            => $iab,
				'remote_details' => array( 'version' => $details['version'], 'iab' => $iab ),
			);

			$local_version = $ok ? $details['version'] : self::map_cache_prev_local_version( $name, $run );

			if( MyAgilePrivacy::is_plain_version( $local_version ) )
			{
				$entries[ $name ]['local_version'] = $local_version;
			}
		}

		return $entries;
	}

	/**
	 * Whether a staging file can be created in the cache folder.
	 */
	private static function map_cache_staging_ok( $directory )
	{
		if( !is_string( $directory ) || '' === $directory || !wp_mkdir_p( $directory ) )
		{
			return false;
		}

		$probe = MyAgilePrivacy::local_cache_tmp_path( 'probe.json', MyAgilePrivacy::download_tmp_suffix() );

		if( '' === $probe || !function_exists( 'file_put_contents' ) || false === @file_put_contents( $probe, '' ) )
		{
			return false;
		}

		wp_delete_file( $probe );

		return true;
	}

	/**
	 * Removes staging files older than an hour.
	 */
	private static function map_drop_stale_tmp_files( $directory )
	{
		if( !is_string( $directory ) || '' === $directory || !is_dir( $directory ) || !function_exists( 'scandir' ) )
		{
			return;
		}

		$objects = @scandir( $directory );

		if( !is_array( $objects ) )
		{
			return;
		}

		$limit = time() - HOUR_IN_SECONDS;

		foreach( $objects as $object )
		{
			if( !is_string( $object ) || 1 !== preg_match( '/^[A-Za-z0-9][A-Za-z0-9._-]*\.[A-Za-z0-9]{1,32}\.tmp\z/', $object ) )
			{
				continue;
			}

			$path = $directory . $object;

			if( is_file( $path ) && !is_link( $path ) && @filemtime( $path ) < $limit )
			{
				wp_delete_file( $path );
			}
		}
	}

	/**
	 * Artifact versions recently refused.
	 */
	private static function map_artifact_reject_get()
	{
		$stored = get_transient( 'map_artifact_reject' );
		$out = array();

		if( !is_array( $stored ) )
		{
			return $out;
		}

		foreach( $stored as $artifact => $item )
		{
			if( is_string( $artifact ) && is_array( $item ) && isset( $item['v'], $item['t'] ) && is_string( $item['v'] ) && is_int( $item['t'] ) &&
				abs( time() - $item['t'] ) < 12 * HOUR_IN_SECONDS )
			{
				$out[ $artifact ] = $item;
			}
		}

		return $out;
	}

	/**
	 * Records an artifact version refused for its content.
	 */
	private static function map_artifact_reject_set( $artifact, $version, &$run )
	{
		$run['reject'][ $artifact ] = array( 'v' => (string) $version, 't' => time() );

		set_transient( 'map_artifact_reject', $run['reject'], 12 * HOUR_IN_SECONDS );
	}

	/**
	 * Updates the stored site manifest state used by the summary.
	 */
	private static function map_site_manifest_note( $changes )
	{
		$state = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST_STATE, array() );

		if( !is_array( $state ) )
		{
			$state = array();
		}

		foreach( $changes as $key => $value )
		{
			$state[ $key ] = $value;
		}

		MyAgilePrivacy::update_option( MAP_SITE_MANIFEST_STATE, $state, false );
	}

	/**
	 * Removes the stored site manifest, cached copies included.
	 */
	private static function map_drop_site_manifest()
	{
		delete_option( MAP_SITE_MANIFEST );

		// for a row stored with autoload the core keeps the cached copy that the alternative read method returns
		MyAgilePrivacy::drop_option_cache( MAP_SITE_MANIFEST );
	}

	/**
	 * True for the answer that withdraws the site manifest.
	 */
	private static function map_is_site_manifest_withdrawal( $raw )
	{
		return ( is_array( $raw ) && isset( $raw['format'] ) && ( is_int( $raw['format'] ) || is_string( $raw['format'] ) ) &&
			MyAgilePrivacy::looseEqualsPhp8( $raw['format'], MAP_SITE_MANIFEST_FORMAT ) &&
			array_key_exists( 'withdrawn', $raw ) && true === $raw['withdrawn'] );
	}

	/**
	 * Stores the site manifest of an answer; false when the answer has none or an invalid one.
	 */
	private static function map_store_site_manifest( $action_result )
	{
		if( !is_array( $action_result ) || !array_key_exists( 'site_manifest', $action_result ) )
		{
			return false;
		}

		$raw = $action_result['site_manifest'];
		$settings = MyAgilePrivacy::get_settings();
		$lic = MyAgilePrivacy::site_manifest_lic( ( is_array( $settings ) && isset( $settings['license_code'] ) ) ? $settings['license_code'] : null );
		$state = array( 'rv' => MAP_PLUGIN_VERSION, 'rlic' => $lic, 'why' => '' );

		if( self::map_is_site_manifest_withdrawal( $raw ) )
		{
			self::map_drop_site_manifest();

			$state['rfp'] = 'withdrawn';
			self::map_site_manifest_note( $state );

			return true;
		}

		$manifest = MyAgilePrivacy::parse_site_manifest( $raw );

		if( empty( $manifest ) )
		{
			if( defined( 'MAP_DEBUGGER' ) && MAP_DEBUGGER ) MyAgilePrivacy::write_log( 'site_manifest discarded' );

			$state['rfp'] = ( is_array( $raw ) && isset( $raw['fp'] ) && MyAgilePrivacy::is_sha256_hex( $raw['fp'] ) ) ? $raw['fp'] : '';
			$state['why'] = 'discarded';
			self::map_site_manifest_note( $state );

			return false;
		}

		$manifest['lic'] = $lic;

		MyAgilePrivacy::update_option( MAP_SITE_MANIFEST, $manifest, false );

		$state['rfp'] = $manifest['fp'];

		if( $manifest['for'] !== MAP_PLUGIN_VERSION )
		{
			$state['why'] = 'for';
		}

		self::map_site_manifest_note( $state );

		return true;
	}

	/**
	 * Applies the full answer rule of the site manifest; true when it is the only reason.
	 */
	private static function map_site_manifest_bypass( &$bypass_cache_check, $the_settings )
	{
		if( !self::map_site_manifest_bypass_due( $the_settings ) )
		{
			return false;
		}

		$only_reason = !$bypass_cache_check;
		$bypass_cache_check = true;

		return $only_reason;
	}

	/**
	 * Whether this sync asks for a full answer.
	 */
	private static function map_site_manifest_bypass_due( $the_settings )
	{
		if( !is_array( $the_settings ) || !isset( $the_settings['pa'] ) || !is_scalar( $the_settings['pa'] ) ||
			!MyAgilePrivacy::looseEqualsPhp8( $the_settings['pa'], 1 ) )
		{
			return false;
		}

		$due = false;

		if( MyAgilePrivacy::get_option( MAP_SITE_MANIFEST_BYPASS_FOR, '' ) !== MAP_PLUGIN_VERSION )
		{
			MyAgilePrivacy::update_option( MAP_SITE_MANIFEST_BYPASS_FOR, MAP_PLUGIN_VERSION, false );
			$due = true;
		}

		if( !self::map_site_manifest_received( $the_settings ) )
		{
			$at = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST_BYPASS_AT, 0 );
			$at = is_scalar( $at ) ? MyAgilePrivacy::intvalPhp8( $at ) : 0;

			if( $at <= 0 || abs( time() - $at ) >= 82800 )
			{
				MyAgilePrivacy::update_option( MAP_SITE_MANIFEST_BYPASS_AT, time(), false );
				$due = true;
			}
		}

		return $due;
	}

	/**
	 * Whether a site manifest answer arrived for this version and license code.
	 */
	private static function map_site_manifest_received( $the_settings )
	{
		$state = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST_STATE, array() );
		$lic = MyAgilePrivacy::site_manifest_lic( ( is_array( $the_settings ) && isset( $the_settings['license_code'] ) ) ? $the_settings['license_code'] : null );

		return ( is_array( $state ) && isset( $state['rv'], $state['rlic'] ) && $state['rv'] === MAP_PLUGIN_VERSION && $state['rlic'] === $lic );
	}

	/**
	 * Site manifest state as a JSON string for the summary.
	 */
	private static function get_site_manifest_echo()
	{
		$echo = array( 'src' => array(), 'rfp' => '', 'sfp' => '', 'for' => '', 'pin' => '', 'why' => '' );

		try
		{
			$state = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST_STATE, array() );

			if( is_array( $state ) )
			{
				if( self::map_site_manifest_received( MyAgilePrivacy::get_settings() ) && isset( $state['rfp'] ) &&
					( 'withdrawn' === $state['rfp'] || MyAgilePrivacy::is_sha256_hex( $state['rfp'] ) ) )
				{
					$echo['rfp'] = $state['rfp'];
				}

				$why = array();

				foreach( array( 'why', 'cwhy' ) as $why_key )
				{
					if( isset( $state[ $why_key ] ) && is_string( $state[ $why_key ] ) && '' !== $state[ $why_key ] &&
						1 === preg_match( '/^[a-z0-9_:,.-]{1,400}\z/', $state[ $why_key ] ) )
					{
						$why[] = $state[ $why_key ];
					}
				}

				$echo['why'] = implode( ',', $why );

				if( isset( $state['src'] ) && is_array( $state['src'] ) )
				{
					foreach( array( 'cookie-shield', 'iab', 'map-loader' ) as $artifact )
					{
						if( isset( $state['src'][ $artifact ] ) && in_array( $state['src'][ $artifact ], array( 'site', 'pin', 'root', 'kept' ), true ) )
						{
							$echo['src'][ $artifact ] = $state['src'][ $artifact ];
						}
					}
				}
			}

			$stored = MyAgilePrivacy::get_option( MAP_SITE_MANIFEST, null );

			if( is_array( $stored ) && isset( $stored['files'] ) && is_array( $stored['files'] ) )
			{
				$echo['sfp'] = MyAgilePrivacy::site_manifest_fp( $stored['files'] );
			}

			if( is_array( $stored ) && isset( $stored['for'] ) && is_string( $stored['for'] ) &&
				1 === preg_match( '/^[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.]+)?\z/', $stored['for'] ) && strlen( $stored['for'] ) <= 64 )
			{
				$echo['for'] = $stored['for'];
			}

			$echo['pin'] = self::map_cache_pin_label( 'cookie-shield' ) . '|' . self::map_cache_pin_label( 'iab' ) . '|' . self::map_cache_pin_label( 'map-loader' );
		}
		catch( Exception $e )
		{
			$echo['why'] = 'error';
		}
		catch( Error $e )
		{
			$echo['why'] = 'error';
		}

		if( empty( $echo['src'] ) )
		{
			$echo['src'] = new stdClass();
		}

		$json = wp_json_encode( $echo );

		return ( is_string( $json ) && strlen( $json ) <= 4096 ) ? $json : '{"src":{},"rfp":"","sfp":"","for":"","pin":"","why":"error"}';
	}

	/**
	 * Stored association as the summary reports it.
	 */
	private static function map_summary_manifest_assoc( $assoc )
	{
		if( !is_array( $assoc ) )
		{
			return $assoc;
		}

		unset( $assoc['source'], $assoc['fp'] );

		if( isset( $assoc['files'] ) && is_array( $assoc['files'] ) )
		{
			foreach( $assoc['files'] as $name => $entry )
			{
				if( is_array( $entry ) )
				{
					unset( $assoc['files'][ $name ]['local_version'] );
				}
			}
		}

		return $assoc;
	}

	/**
	 * Local cache refresh of a development install, from the bundled manifest.
	 */
	private function map_refresh_dev_cache( $rconfig, $the_settings )
	{
		$cdn_basepath = 'https://localcdn.myagileprivacy.com/';
		$manifest_filename = plugin_dir_path( MAP_PLUGIN_FILENAME ) . 'dev/version_manifest.json';
		$manifest_content  = @file_get_contents( $manifest_filename );
		$manifest          = ( $manifest_content !== false ) ? json_decode( $manifest_content, true ) : null;

		if( !( $manifest && isset( $manifest['manifest_version_file'] ) && isset( $manifest['files'] ) && is_array( $manifest['files'] ) ) )
		{
			MyAgilePrivacy::update_option( MAP_MANIFEST_ASSOC, null );
			return;
		}

		if( isset( $rconfig['manifest_added_files'] ) &&
			is_array( $rconfig['manifest_added_files'] ) &&
			count( $rconfig['manifest_added_files'] ) > 0 )
		{
			foreach( $rconfig['manifest_added_files'] as $manifest_added_file_key => $manifest_added_file_value )
			{
				$manifest['files'][ $manifest_added_file_key ] = $manifest_added_file_value;
			}
		}

		$manifest_assoc = array();

		$manifest_assoc['manifest_version_file'] = $manifest['manifest_version_file'];
		$manifest_assoc['files'] = array();

		foreach( $manifest['files'] as $remote_file => $remote_details )
		{
			if( !is_array( $remote_details ) || !isset( $remote_details['version'] ) || !is_string( $remote_details['version'] ) )
			{
				continue;
			}

			$version = $remote_details['version'];
			$iab = isset( $remote_details['iab'] ) ? $remote_details['iab'] : null;
			$remote_url = $cdn_basepath . $remote_file;
			$local_file = basename( $remote_file );

			$this_item = array(
				'filename'			=>	$local_file,
				'version'			=> 	$version,
				'iab'				=> 	$iab,
				'remote_details'	=>	$remote_details,
			);

			if( !self::map_cache_iab_on( $rconfig, $the_settings ) && strpos( $remote_url, "MyAgilePrivacyIabTCF" ) !== false )
			{
				continue;
			}

			$manifest_assoc['files'][ $local_file ] = $this_item;
			MyAgilePrivacy::download_remote_file( $remote_url, $local_file, $version, null );
		}

		MyAgilePrivacy::update_option( MAP_MANIFEST_ASSOC, $manifest_assoc );
	}

	// True when a save changes the location of the site.
	private static function map_base_location_changed( $before, $after )
	{
		$values = array();

		foreach( array( $before, $after ) as $s )
		{
			$values[] = ( is_array( $s ) && isset( $s['site_and_policy_settings']['base_location'] ) && is_scalar( $s['site_and_policy_settings']['base_location'] ) )
				? (string) $s['site_and_policy_settings']['base_location'] : '';
		}

		return ( $values[0] !== $values[1] );
	}

	/**
	 * Messages for a refused banner image, by reason.
	 *
	 * @return array
	 */
	public static function map_banner_image_messages()
	{
		$limits = MAP_Banner_Image::limits();

		return array(
			'invalid'         => __( 'The selected image is no longer available. Choose another image from the Media Library.', 'MAP_txt' ),
			'forbidden_image' => __( 'Your account cannot use files from the Media Library. Ask a site administrator to choose the image.', 'MAP_txt' ),
			'format'          => __( 'The banner image must be a JPEG, PNG or WebP file.', 'MAP_txt' ),
			'ratio'           => __( 'The banner image must be square or up to four times as wide as it is tall.', 'MAP_txt' ),
			/* translators: %1$d is the minimum width in pixels, %2$d the recommended width. */
			'small'           => sprintf( __( 'The banner image must be at least %1$d pixels wide. We recommend %2$d pixels.', 'MAP_txt' ), $limits['min_width'], $limits['recommended_width'] ),
			/* translators: %d is the maximum file size in kilobytes. */
			'weight'          => sprintf( __( 'The banner image must not exceed %d KB.', 'MAP_txt' ), $limits['max_kb'] ),
			'license'         => __( 'The banner image is available with a paid license.', 'MAP_txt' ),
		);
	}

	/**
	 * Keeps a newly chosen banner image only when it can be accepted.
	 *
	 * @param array $the_settings
	 * @param array $the_settings_save
	 * @param array $owned
	 * @return string|null
	 */
	private static function map_banner_image_settle( &$the_settings, $the_settings_save, &$owned )
	{
		if( !in_array( 'banner_image_id', $owned, true ) ) return null;

		$before = ( isset( $the_settings_save['banner_image_id'] ) && is_scalar( $the_settings_save['banner_image_id'] ) ) ? MyAgilePrivacy::intvalPhp8( $the_settings_save['banner_image_id'] ) : 0;
		$after  = ( isset( $the_settings['banner_image_id'] ) && is_scalar( $the_settings['banner_image_id'] ) ) ? MyAgilePrivacy::intvalPhp8( $the_settings['banner_image_id'] ) : 0;

		if( $after === 0 || $after === $before ) return null;

		$paid = ( isset( $the_settings_save['pa'] ) && is_scalar( $the_settings_save['pa'] ) && MyAgilePrivacy::intvalPhp8( $the_settings_save['pa'] ) === 1 );

		if( !$paid )
		{
			$code = 'license';
		}
		elseif( !isset( $the_settings['cookie_banner_size'] ) || $the_settings['cookie_banner_size'] !== 'sizeWideBranded' )
		{
			$code = '';
		}
		else
		{
			$check = MAP_Banner_Image::validate( $after );
			$code  = ( $check === true ) ? null : $check['code'];
		}

		if( $code === null ) return null;

		$the_settings['banner_image_id'] = $before;
		$owned = array_values( array_diff( $owned, array( 'banner_image_id' ) ) );

		return $code;
	}

	/**
	 * Banner image block of the settings answer.
	 *
	 * @param string|null $code
	 * @param array       $the_settings
	 * @return array
	 */
	private static function map_banner_image_answer( $code, $the_settings )
	{
		$saved = ( isset( $the_settings['banner_image_id'] ) && is_scalar( $the_settings['banner_image_id'] ) ) ? MyAgilePrivacy::intvalPhp8( $the_settings['banner_image_id'] ) : 0;
		$url   = ( $saved > 0 && MAP_Banner_Image::renderable( $saved ) ) ? wp_get_attachment_image_url( $saved, 'medium' ) : '';

		$answer = array(
			'saved'   => $saved,
			'url'     => is_string( $url ) ? $url : '',
			'error'   => null,
			'reason'  => '',
			'message' => '',
		);

		if( is_string( $code ) && $code !== '' )
		{
			$messages = self::map_banner_image_messages();

			$answer['error']   = $code;
			$answer['reason']  = isset( $messages[ $code ] ) ? $messages[ $code ] : '';
			$answer['message'] = esc_html__( 'Settings saved. The banner image did not change.', 'MAP_txt' ).' '.esc_html( $answer['reason'] );
		}

		return $answer;
	}

	/**
	 * Media picker and banner image settings on the screens that use them.
	 *
	 * @param string $plugin_name
	 * @param string $version
	 */
	private static function map_banner_image_assets( $plugin_name, $version )
	{
		$screen = get_current_screen();
		$base   = ( is_object( $screen ) && isset( $screen->base ) ) ? $screen->base : '';

		$settings_screen = ( $base === 'my-agile-privacy-c_page_my-agile-privacy-c_settings' );

		if( !$settings_screen && $base !== 'my-agile-privacy-c_page_my-agile-privacy-c_ab_test' ) return;

		if( current_user_can( 'upload_files' ) ) wp_enqueue_media();

		if( !$settings_screen ) return;

		wp_localize_script( $plugin_name, 'map_banner_image',
			array(
				'limits'      => MAP_Banner_Image::limits(),
				'messages'    => self::map_banner_image_messages(),
				'frame_title' => __( 'Choose the banner image', 'MAP_txt' ),
				'frame_button'=> __( 'Use this image', 'MAP_txt' ),
		) );
	}
}
