<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

/**
 * Helper class for regulation handling
 * *
 * @link       https://www.myagileprivacy.com/
 * @package    MyAgilePrivacy
 * @subpackage MyAgilePrivacy/includes
 * @author     https://www.myagileprivacy.com/
 */

final class MyAgilePrivacyRegulationHelper {

	//stored settings
	private static $the_settings = array();

	//stored site and policy settings
	private static $site_and_policy_settings = array();

	//stored countries
	private static $available_countries = array();

	//EEA member states: 27 EU plus Iceland, Liechtenstein and Norway
	private static $eea_country_codes = array(
		'at', 'be', 'bg', 'hr', 'cy', 'cz', 'dk', 'ee', 'fi', 'fr', 'de', 'gr', 'hu', 'ie',
		'it', 'lv', 'lt', 'lu', 'mt', 'nl', 'pl', 'pt', 'ro', 'sk', 'si', 'es', 'se',
		'is', 'li', 'no',
	);

	//stored regulations
	private static $available_regulations = array(
		'gdpr' 			=>	array(
								'area' 			=> 	'eu',
								'regulation'	=>	'gdpr_like',
								'human_name'	=>	'GDPR (EU)',
							),
		'gdpr_gb'		=>	array(
								'area' 			=> 	'gb',
								'regulation'	=>	'gdpr_gb',
								'human_name'	=>	'UK GDPR (United Kingdom)',
							),
		'lpd'			=>	array(
								'area' 			=> 	'ch',
								'regulation'	=>	'lpd',
								'human_name'	=>	'nLPD / nFADP (Switzerland)',
							),
		'pipeda'		=>	array(
								'area' 			=> 	'ca',
								'regulation'	=>	'pipeda',
								'human_name'	=>	'PIPEDA (Canada)',
							),
		'lgpd'			=>	array(
								'area' 			=>	'br',
								'regulation'	=>	'lgpd',
								'human_name'	=>	'LGPD (Brazil)',
							),
		'apdpa'			=>	array(
								'area' 			=> 	'alabama',
								'regulation'	=>	'apdpa',
								'human_name'	=>	'APDPA (Alabama)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true ),
							),
		'ccpa'			=>	array(
								'area' 			=> 	'california',
								'regulation'	=>	'ccpa',
								'human_name'	=>	'CCPA / CPRA (California)',
								'us'			=>	array( 'uoom' => true, 'prof' => false, 'sens' => 'none', 'proactive' => true ), 'gpp' => array( 'state' => 'ca', 'sid' => 8 ),
							),
		'cpa'			=>	array(
								'area' 			=> 	'colorado',
								'regulation'	=>	'cpa',
								'human_name'	=>	'CPA (Colorado)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => false ), 'gpp' => array( 'state' => 'co', 'sid' => 10 ),
							),
		'ctdpa'			=>	array(
								'area' 			=> 	'connecticut',
								'regulation'	=>	'ctdpa',
								'human_name'	=>	'CTDPA (Connecticut)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true, 'geo_ban' => true ), 'gpp' => array( 'state' => 'ct', 'sid' => 12 ),
							),
		'dpdpa'			=>	array(
								'area' 			=> 	'delaware',
								'regulation'	=>	'dpdpa',
								'human_name'	=>	'DPDPA (Delaware)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true ), 'gpp' => array( 'state' => 'de', 'sid' => 17 ),
							),
		'fdbr'			=>	array(
								'area' 			=> 	'florida',
								'regulation'	=>	'fdbr',
								'human_name'	=>	'FDBR (Florida)',
								'us'			=>	array( 'uoom' => false, 'prof' => true, 'sens' => 'consent', 'proactive' => true ), 'gpp' => array( 'state' => 'fl', 'sid' => 13 ),
							),
		'incdpa'		=>	array(
								'area' 			=> 	'indiana',
								'regulation'	=>	'incdpa',
								'human_name'	=>	'INCDPA (Indiana)',
								'us'			=>	array( 'uoom' => false, 'prof' => true, 'sens' => 'consent', 'proactive' => true ),
							),
		'icdpa'			=>	array(
								'area' 			=> 	'iowa',
								'regulation'	=>	'icdpa',
								'human_name'	=>	'ICDPA (Iowa)',
								'us'			=>	array( 'uoom' => false, 'prof' => false, 'sens' => 'notice', 'proactive' => true ), 'gpp' => array( 'state' => 'ia', 'sid' => 18 ),
							),
		'kcdpa'			=>	array(
								'area' 			=> 	'kentucky',
								'regulation'	=>	'kcdpa',
								'human_name'	=>	'KCDPA (Kentucky)',
								'us'			=>	array( 'uoom' => false, 'prof' => true, 'sens' => 'consent', 'proactive' => true ),
							),
		'ldpa'			=>	array(
								'area' 			=> 	'louisiana',
								'regulation'	=>	'ldpa',
								'human_name'	=>	'LDPA (Louisiana)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true ),
							),
		'modpa'			=>	array(
								'area' 			=> 	'maryland',
								'regulation'	=>	'modpa',
								'human_name'	=>	'MODPA (Maryland)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'ban', 'proactive' => true ),
							),
		'mcdpa'			=>	array(
								'area' 			=> 	'minnesota',
								'regulation'	=>	'mcdpa',
								'human_name'	=>	'MCDPA (Minnesota)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true ), 'gpp' => array( 'state' => 'mn', 'sid' => 23 ),
							),
		'mtcdpa'		=>	array(
								'area' 			=> 	'montana',
								'regulation'	=>	'mtcdpa',
								'human_name'	=>	'MTCDPA (Montana)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true ), 'gpp' => array( 'state' => 'mt', 'sid' => 14 ),
							),
		'ndpa'			=>	array(
								'area' 			=> 	'nebraska',
								'regulation'	=>	'ndpa',
								'human_name'	=>	'NDPA (Nebraska)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true ), 'gpp' => array( 'state' => 'ne', 'sid' => 19 ),
							),
		'nevada'		=>	array(
								'area' 			=> 	'nevada',
								'regulation'	=>	'nevada',
								'human_name'	=>	'NRS 603A (Nevada)',
								'us'			=>	array( 'uoom' => false, 'prof' => false, 'sens' => 'none', 'proactive' => true ),
							),
		'nhpa'			=>	array(
								'area' 			=> 	'new_hampshire',
								'regulation'	=>	'nhpa',
								'human_name'	=>	'NHPA (New Hampshire)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true ), 'gpp' => array( 'state' => 'nh', 'sid' => 20 ),
							),
		'njdpa'			=>	array(
								'area' 			=> 	'new_jersey',
								'regulation'	=>	'njdpa',
								'human_name'	=>	'NJDPA (New Jersey)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true, 'geo_ban' => true ), 'gpp' => array( 'state' => 'nj', 'sid' => 21 ),
							),
		'okcdpa'		=>	array(
								'area' 			=> 	'oklahoma',
								'regulation'	=>	'okcdpa',
								'human_name'	=>	'SB 546 (Oklahoma)',
								'us'			=>	array( 'uoom' => false, 'prof' => true, 'sens' => 'consent', 'proactive' => true ),
							),
		'ocpa'			=>	array(
								'area' 			=> 	'oregon',
								'regulation'	=>	'ocpa',
								'human_name'	=>	'OCPA (Oregon)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true, 'geo_ban' => true ), 'gpp' => array( 'state' => 'or', 'sid' => 15 ),
							),
		'ridtppa'		=>	array(
								'area' 			=> 	'rhode_island',
								'regulation'	=>	'ridtppa',
								'human_name'	=>	'RIDTPPA (Rhode Island)',
								'us'			=>	array( 'uoom' => false, 'prof' => true, 'sens' => 'consent', 'proactive' => true ),
							),
		'tipa'			=>	array(
								'area' 			=> 	'tennessee',
								'regulation'	=>	'tipa',
								'human_name'	=>	'TIPA (Tennessee)',
								'us'			=>	array( 'uoom' => false, 'prof' => true, 'sens' => 'consent', 'proactive' => true ), 'gpp' => array( 'state' => 'tn', 'sid' => 22 ),
							),
		'tdpsa'			=>	array(
								'area' 			=> 	'texas',
								'regulation'	=>	'tdpsa',
								'human_name'	=>	'TDPSA (Texas)',
								'us'			=>	array( 'uoom' => true, 'prof' => true, 'sens' => 'consent', 'proactive' => true ), 'gpp' => array( 'state' => 'tx', 'sid' => 16 ),
							),
		'ucpa'			=>	array(
								'area' 			=> 	'utah',
								'regulation'	=>	'ucpa',
								'human_name'	=>	'UCPA (Utah)',
								'us'			=>	array( 'uoom' => false, 'prof' => false, 'sens' => 'notice', 'proactive' => true ), 'gpp' => array( 'state' => 'ut', 'sid' => 11 ),
							),
		'vcdpa'			=>	array(
								'area' 			=> 	'virginia',
								'regulation'	=>	'vcdpa',
								'human_name'	=>	'VCDPA (Virginia)',
								'us'			=>	array( 'uoom' => false, 'prof' => true, 'sens' => 'consent', 'proactive' => true, 'geo_ban' => true ), 'gpp' => array( 'state' => 'va', 'sid' => 9 ),
							),
	);

	//options of the US sensitive data questions, in the order of the policy assistant
	private static $us_sensitive_options = array(
		'child' => array( 'u13', '13_15', '16_17' ),
	);

	//US regulations that share the questions on the sale of sensitive and biometric data
	private static $us_sale_regulations = array( 'tdpsa', 'ldpa', 'fdbr' );

	//step 5 answers a law or a gate can take away ('us' any US law, 'us_other' any but the CCPA, 'box_yes' all at "yes")
	const MAP_US_GATED_ANSWERS = array(
		'us_ads_gate'           => array( 'laws' => array( 'us' ), 'gate' => '' ),
		'ccpa_shares'           => array( 'laws' => array( 'ccpa' ), 'gate' => 'us_ads_gate' ),
		'us_targeted_ads'       => array( 'laws' => array( 'us_other' ), 'gate' => 'us_ads_gate' ),
		'tdpsa_sells_sensitive' => array( 'laws' => array( 'tdpsa', 'ldpa', 'fdbr' ), 'gate' => '', 'box_yes' => array( 'ccpa_sells', 'us_sensitive' ) ),
		'tdpsa_sells_biometric' => array( 'laws' => array( 'tdpsa', 'ldpa', 'fdbr' ), 'gate' => 'tdpsa_sells_sensitive', 'box_yes' => array( 'ccpa_sells', 'us_sensitive' ) ),
		'ctdpa_llm_gate'        => array( 'laws' => array( 'ctdpa' ), 'gate' => '' ),
		'ctdpa_llm_collects'    => array( 'laws' => array( 'ctdpa' ), 'gate' => 'ctdpa_llm_gate' ),
		'ctdpa_llm_uses'        => array( 'laws' => array( 'ctdpa' ), 'gate' => 'ctdpa_llm_gate' ),
		'ctdpa_llm_sells'       => array( 'laws' => array( 'ctdpa' ), 'gate' => 'ctdpa_llm_gate' ),
		'ccpa_sensitive_beyond' => array( 'laws' => array( 'ccpa' ), 'gate' => 'us_sensitive_use' ),
	);

	//national laws and the location where each of them can produce its text
	const MAP_NATIONAL_LAW_SEATS = array( 'lpd' => 'ch', 'pipeda' => 'ca', 'lgpd' => 'br' );

	//selected US regulations, kept until a helper is built again
	private static $us_selected_memo = null;

	//stored areas
	private static $availablea_areas = array(
		'eu',
		'gb',
		'us',
		'ch',
		'ca',
		'br',

		'alabama',
		'california',
		'colorado',
		'connecticut',
		'delaware',
		'florida',
		'indiana',
		'iowa',
		'kentucky',
		'louisiana',
		'maryland',
		'minnesota',
		'montana',
		'nebraska',
		'nevada',
		'new_hampshire',
		'new_jersey',
		'oklahoma',
		'oregon',
		'rhode_island',
		'tennessee',
		'texas',
		'utah',
		'virginia',
	);

	/**
	 *	Constructor
	 */
	public function __construct( $the_settings = null )
	{
		if( !is_array( $the_settings ) )
		{
			$the_settings = MyAgilePrivacy::get_settings();
		}

		self::$the_settings = $the_settings;
		self::$us_selected_memo = null;

		if( isset( $the_settings['site_and_policy_settings'] ) )
		{
			self::$site_and_policy_settings = $the_settings['site_and_policy_settings'];

			if( is_array( self::$site_and_policy_settings ) )
			{
				$default_site_and_policy_settings = MyAgilePrivacy::get_default_settings( 'site_and_policy_settings' );

				if( is_array( $default_site_and_policy_settings ) )
				{
					unset( $default_site_and_policy_settings['completion_percentage'] );

					self::$site_and_policy_settings = self::$site_and_policy_settings + $default_site_and_policy_settings;

					// read only: an array where the default is not one reads as the default
					foreach( $default_site_and_policy_settings as $sp_key => $sp_default )
					{
						if( !is_array( $sp_default ) && is_array( self::$site_and_policy_settings[ $sp_key ] ) )
						{
							self::$site_and_policy_settings[ $sp_key ] = $sp_default;
						}
					}
				}
			}
		}

		$available_countries = MyAgilePrivacy::get_option( MAP_PLUGIN_COUNTRIES, null );

		self::$available_countries = array();

		if( is_array( $available_countries ) )
		{
			foreach( $available_countries as $k => $v )
			{
				if( is_array( $v ) )
				{
					self::$available_countries[ $k ] = $v;
				}
			}
		}
	}

	//getter class
	public function getSiteAndPolicySettings()
	{
		return self::$site_and_policy_settings;
	}

	//getter class
	public function getAvailableCountries()
	{
		return self::$available_countries;
	}

	//getter class for admin backend
	public static function getRegulationForBackendEdit()
	{
		$regulation_config = array();

		$to_add_keys = array();

		foreach( self::$available_regulations as $item )
		{
			$to_add_keys[] = $item['regulation'].'_list';
		}

		if( self::$available_countries )
		{
			foreach( self::$available_countries as $k => $v )
			{
				if( in_array( $k, $to_add_keys ) )
				{
					$regulation_config[ $k ] = $v;
				}
			}
		}

		if( isset( self::$available_countries['usa_sub_list'] ) )
		{
			$regulation_config['usa_sub_list'] = self::$available_countries['usa_sub_list'];
		}

		return $regulation_config;
	}

	//f. for getting regulation list keys
	public function getRegulationList()
	{
		return array_keys( self::$available_regulations );
	}


	//get selected locations
	public static function collectSelectedAreas()
	{
		$areas = array();

		if( isset( self::$site_and_policy_settings['base_location'] ) )
		{
			if( isset( self::$site_and_policy_settings['base_location'] ) &&
				self::$site_and_policy_settings['base_location'] == 'us' )
			{
				if( is_array( self::$available_countries ) && isset( self::$available_countries['usa_sub_list'] ) )
				{
					foreach( self::$available_countries['usa_sub_list'] as $usa_item )
					{
						$areas[] = $usa_item;
					}
				}
			}
			else
			{
				$areas[] = self::$site_and_policy_settings['base_location'];
			}
		}

		if( isset( self::$site_and_policy_settings['customer_location'] ) &&
			self::$site_and_policy_settings['customer_location'] == 'select_countries' )
		{
			foreach( self::$availablea_areas as $available_area )
			{
				if( isset( self::$site_and_policy_settings[ 'customer_area_'.$available_area ] ) && self::$site_and_policy_settings[ 'customer_area_'.$available_area ] )
				{
					$areas[] = $available_area;
				}
			}
		}

		return $areas;
	}

	//get true / false about passed regulation
	public static function isRegulationSelected( $regulation_name )
	{
		$available_regulations_keys = array_keys( self::$available_regulations );

		if( !
			( 	$regulation_name &&
				in_array( $regulation_name, $available_regulations_keys )
			)
		)
		{
			return false;
		}

		$collectSelectedAreas = self::collectSelectedAreas();
		$regulation_config = self::getRegulationForBackendEdit();

		$matching_item = null;
		$matching_area = null;
		$matching_regulation = null;

		if( isset( self::$available_regulations[ $regulation_name ] ) )
		{
			$matching_item = self::$available_regulations[ $regulation_name ];
			$matching_area = $matching_item[ 'area' ];
			$matching_regulation = $matching_item[ 'regulation' ];
		}

		if(
			$regulation_config &&
			isset( $regulation_config['usa_sub_list'] ) &&
			$matching_item &&
			$matching_area &&
			$matching_regulation )
		{
			$usa_check = (
						in_array( $matching_area, $regulation_config['usa_sub_list'] ) &&
						isset( self::$site_and_policy_settings[ 'base_location' ] ) &&
						self::$site_and_policy_settings[ 'base_location' ] == 'us'
					);

			$my_country_check = (
					isset( self::$site_and_policy_settings[ 'base_location' ] ) &&
					isset( $regulation_config[$matching_regulation.'_list'] ) &&
					in_array( self::$site_and_policy_settings[ 'base_location' ], $regulation_config[$matching_regulation.'_list'] )
				);

			$select_countries_check = (
					isset( self::$site_and_policy_settings['customer_location'] ) &&
					self::$site_and_policy_settings['customer_location'] == 'select_countries' &&
					isset( self::$site_and_policy_settings[ 'customer_area_'.$matching_area ] ) &&
					self::$site_and_policy_settings[ 'customer_area_'.$matching_area ]
				);

			$regulation_check = isset( self::$site_and_policy_settings[ 'regulation_'.$matching_regulation ] ) &&
				self::$site_and_policy_settings[ 'regulation_'.$matching_regulation ];

			if(
				(
					$usa_check ||
					$my_country_check ||
					$select_countries_check
				) &&
				$regulation_check
			)
			{
				return true;
			}
		}

		return false;
	}

	//get list of selected regulations
	public function getRegulationsSelected( $human = true)
	{
		$selected_regulations = array();

		foreach( self::$available_regulations as $k => $v )
		{
			if( self::isRegulationSelected( $k ) )
			{
				if( $human )
				{
					$value = $v['human_name'];
				}
				else
				{
					$value = $k;
				}

				$selected_regulations[] = $value;
			}
		}

		return $selected_regulations;
	}

	//selected US regulations with their capabilities, keyed by regulation
	public static function getUsRegulationsSelected()
	{
		static $cache = array();

		// keyed on the settings, because a helper built on other settings replaces the shared state
		$key = md5( serialize( array( self::$site_and_policy_settings, self::$available_countries ) ) );

		if( !isset( $cache[ $key ] ) )
		{
			$selected = array();

			foreach( self::$available_regulations as $k => $v )
			{
				if( isset( $v['us'] ) && is_array( $v['us'] ) && self::isRegulationSelected( $k ) )
				{
					$selected[ $k ] = $v['us'];
				}
			}

			$cache[ $key ] = $selected;
		}

		return $cache[ $key ];
	}

	//selected US regulations whose policy assistant answers are complete, keyed by regulation
	public function getUsRegulationsComplete()
	{
		$complete = array();

		foreach( $this->getUsRegulationsSelected() as $k => $caps )
		{
			if( self::isRegulationComplete( $k ) )
			{
				$complete[ $k ] = $caps;
			}
		}

		return $complete;
	}

	//true when at least one complete US regulation has the capability: 'uoom', 'prof'; with $selected, any selected one
	public function hasUsCapability( $cap, $selected = false )
	{
		$regulations = $selected ? $this->getUsRegulationsSelected() : $this->getUsRegulationsComplete();

		foreach( $regulations as $caps )
		{
			if( isset( $caps[ $cap ] ) && true === $caps[ $cap ] )
			{
				return true;
			}
		}

		return false;
	}

	//true when the CCPA is among the selected regulations
	public function isCaliforniaSelected()
	{
		$selected = $this->getUsRegulationsSelected();

		return isset( $selected['ccpa'] );
	}

	//true when a complete US regulation other than the CCPA is selected
	public function isOtherUsSelected()
	{
		$selected = $this->getUsRegulationsComplete();
		unset( $selected['ccpa'] );

		return !empty( $selected );
	}

	//true when the Colorado regulation is selected
	public function isColoradoSelected()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );
		$selected = $this->getUsRegulationsSelected();

		return ( $pa && isset( $selected['cpa'] ) );
	}

	//true when a selected US regulation does not allow asking again after an opt-out
	public function usNoProactive()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		if( !$pa )
		{
			return false;
		}

		foreach( $this->getUsRegulationsSelected() as $caps )
		{
			if( isset( $caps['proactive'] ) && false === $caps['proactive'] )
			{
				return true;
			}
		}

		return false;
	}

	//sensitive data regime of a US regulation: 'consent', 'notice', 'ban', 'none', or '' when it is not a US one
	public static function getUsSens( $regulation )
	{
		if( is_string( $regulation ) &&
			isset( self::$available_regulations[ $regulation ]['us']['sens'] ) &&
			is_string( self::$available_regulations[ $regulation ]['us']['sens'] ) )
		{
			return self::$available_regulations[ $regulation ]['us']['sens'];
		}

		return '';
	}

	//'1' when a US regulation has the profiling opt-out, '0' otherwise
	public static function getUsProf( $regulation )
	{
		return self::getUsFlag( $regulation, 'prof' );
	}

	//US regulations that honor a universal opt-out mechanism
	public static function getUsUoomRegulations()
	{
		$list = array();

		foreach( self::$available_regulations as $k => $v )
		{
			if( '1' === self::getUsFlag( $k, 'uoom' ) )
			{
				$list[] = $k;
			}
		}

		return $list;
	}

	//'1' or '0' for a boolean capability of a US regulation
	private static function getUsFlag( $regulation, $cap )
	{
		return ( is_string( $regulation ) &&
			isset( self::$available_regulations[ $regulation ]['us'][ $cap ] ) &&
			true === self::$available_regulations[ $regulation ]['us'][ $cap ] ) ? '1' : '0';
	}

	//true when a selected US regulation has the given sensitive data regime
	public function hasUsSens( $sens )
	{
		foreach( $this->getUsRegulationsSelected() as $caps )
		{
			if( isset( $caps['sens'] ) && $sens === $caps['sens'] )
			{
				return true;
			}
		}

		return false;
	}

	//sensitive data regime of the selected US regulations: 'ban', then 'consent', then 'notice', otherwise 'none'
	public function usSensitiveMode()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		if( !$pa )
		{
			return 'none';
		}

		foreach( array( 'ban', 'consent', 'notice' ) as $sens )
		{
			if( $this->hasUsSens( $sens ) )
			{
				return $sens;
			}
		}

		return 'none';
	}

	//effective answers about US sensitive data: 'box' shows the questions, 'laws' carries them to the policy
	public function getUsSensitiveAnswers()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );
		$selected = self::getUsRegulationsSelected();
		$laws = ( $pa && !empty( $selected ) );
		$box = ( $pa && ( !empty( $selected ) || self::isUsAreaSelected( self::$site_and_policy_settings ) ) );
		$mode = $this->usSensitiveMode();

		$sensitive = $box ? self::getYesNoAnswer( 'us_sensitive' ) : '';

		// a "no" contradicted by another answer counts as not given
		if( 'no' === $sensitive && ( 'yes' === self::getUsGatedAnswer( 'ccpa_sensitive_beyond', true ) ||
			'yes' === self::getUsGatedAnswer( 'tdpsa_sells_sensitive', true ) ||
			'yes' === self::getUsGatedAnswer( 'tdpsa_sells_biometric', true ) ) )
		{
			$sensitive = '';
		}

		$yes = ( 'yes' === $sensitive );

		$cat = array();

		for( $i = 1; $i <= 17; $i++ )
		{
			$cat[ $i ] = ( $yes && self::isTicked( 'site_features_us_sens_c' . $i ) );
		}

		return array(
			'box'       => $box,
			'laws'      => $laws,
			'mode'      => $mode,
			'sensitive' => $sensitive,
			'cat'       => $cat,
			'child'     => self::getUsTicks( 'site_features_us_child_', self::$us_sensitive_options['child'], $box ),
		);
	}

	//age groups for the frontend: 13-15, under 13, 16-17, then the California answer on minors; null when not answered
	public function getGppMinors()
	{
		$answers = $this->getUsSensitiveAnswers();
		$child = $answers['child'];

		if( $child['13_15'] || $child['u13'] || $child['16_17'] )
		{
			$minors = array( $child['13_15'] ? 1 : 0, $child['u13'] ? 1 : 0, $child['16_17'] ? 1 : 0 );
		}
		elseif( $answers['box'] && self::isTicked( 'site_features_us_child_not_known' ) )
		{
			$minors = array( 0, 0, 0 );
		}
		else
		{
			return null;
		}

		$minors[] = ( $this->isCaliforniaSelected() && self::isCcpaMinors16Counted() ) ? 1 : 0;

		return $minors;
	}

	//true when the visitor region can carry the US state and the geolocation is on
	public function isGppRegionReady()
	{
		$regime = $this->getGeoRegime();
		if( !$regime['enabled'] || !function_exists( 'map_call_advanced_geo_region_supported' ) )
		{
			return false;
		}

		return ( true === map_call_advanced_geo_region_supported() );
	}

	//state of a step 5 answer of MAP_US_GATED_ANSWERS: 'yes', 'no', 'not_applicable' when no selected law asks it, 'unknown'
	public static function getUsGatedAnswer( $key, $ignore_laws = false )
	{
		$table = self::MAP_US_GATED_ANSWERS;

		if( !is_string( $key ) || !isset( $table[ $key ] ) )
		{
			return 'not_applicable';
		}

		if( !$ignore_laws && !self::isUsGatedAsked( $table[ $key ]['laws'] ) && !self::isUsGatedAskedByBox( $table[ $key ] ) )
		{
			return 'not_applicable';
		}

		$gate = $table[ $key ]['gate'];
		$gate_state = 'yes';

		if( 'us_sensitive_use' === $gate )
		{
			$gate_state = self::getUsSensitiveUseGate();
		}
		elseif( '' !== $gate )
		{
			$gate_state = self::getUsGatedAnswer( $gate, $ignore_laws );
		}

		// behind a gate closed by the owner the answer is a "no"
		if( 'no' === $gate_state )
		{
			return 'no';
		}

		if( 'yes' !== $gate_state )
		{
			return ( 'not_applicable' === $gate_state ) ? 'not_applicable' : 'unknown';
		}

		$value = self::getYesNoAnswer( $key );

		return ( '' === $value ) ? 'unknown' : $value;
	}

	//true when one of the selected US regulations asks the answer
	private static function isUsGatedAsked( $laws )
	{
		if( null === self::$us_selected_memo )
		{
			self::$us_selected_memo = array_keys( self::getUsRegulationsSelected() );
		}

		foreach( self::$us_selected_memo as $selected )
		{
			if( in_array( $selected, $laws, true ) ||
				in_array( 'us', $laws, true ) ||
				( 'ccpa' !== $selected && in_array( 'us_other', $laws, true ) ) )
			{
				return true;
			}
		}

		return false;
	}

	//true when the row is asked on the US questions page by its saved answers, whatever the laws
	private static function isUsGatedAskedByBox( $row )
	{
		if( !isset( $row['box_yes'] ) || !is_array( $row['box_yes'] ) || empty( $row['box_yes'] ) )
		{
			return false;
		}

		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		if( null === self::$us_selected_memo )
		{
			self::$us_selected_memo = array_keys( self::getUsRegulationsSelected() );
		}

		if( !$pa || ( empty( self::$us_selected_memo ) && !self::isUsAreaSelected( self::$site_and_policy_settings ) ) )
		{
			return false;
		}

		foreach( $row['box_yes'] as $answer )
		{
			if( 'yes' !== self::getYesNoAnswer( $answer ) )
			{
				return false;
			}
		}

		return true;
	}

	//gate of the use of sensitive data beyond the permitted purposes: 'yes' open, 'no' closed, 'unknown'
	public static function getUsSensitiveUseGate()
	{
		$sensitive = self::getYesNoAnswer( 'us_sensitive' );

		if( 'yes' === $sensitive ||
			self::isTicked( 'site_features_sensitive_data' ) ||
			'yes' === self::getUsGatedAnswer( 'tdpsa_sells_sensitive', true ) ||
			'yes' === self::getUsGatedAnswer( 'tdpsa_sells_biometric', true ) )
		{
			return 'yes';
		}

		return ( 'no' === $sensitive ) ? 'no' : 'unknown';
	}

	//true when the gated answer is given, also with a gate closed by the owner
	private static function isUsGatedGiven( $key )
	{
		$state = self::getUsGatedAnswer( $key );

		return ( 'yes' === $state || 'no' === $state );
	}

	//true when a saved "yes" about consumers under 16 counts: with a sale, or with a sharing its gate does not close
	public static function isCcpaMinors16Counted()
	{
		return ( 'yes' === self::getYesNoAnswer( 'ccpa_minors16' ) &&
			( 'yes' === self::getYesNoAnswer( 'ccpa_sells' ) ||
				( 'yes' === self::getYesNoAnswer( 'ccpa_shares' ) && 'no' !== self::getYesNoAnswer( 'us_ads_gate' ) ) ) );
	}

	//true when step 5 asks how the site handles data of children under 13
	public function isUsMinorsAsked()
	{
		$answers = $this->getUsSensitiveAnswers();
		$minors = ( isset( self::$site_and_policy_settings['site_features_minors_data'] ) && self::$site_and_policy_settings['site_features_minors_data'] );

		return ( $answers['box'] && ( $minors || $answers['child']['u13'] ) );
	}

	//effective answer on children under 13: 'by_parent', 'directed', or '' when not asked or not given
	public function getUsMinorsSource()
	{
		$value = isset( self::$site_and_policy_settings['us_minors_source'] ) ? self::$site_and_policy_settings['us_minors_source'] : '';

		if( !in_array( $value, array( 'by_parent', 'directed' ), true ) || !$this->isUsMinorsAsked() )
		{
			return '';
		}

		return $value;
	}

	//answers kept on screen without their law, each true or false, and 'laws' to pick the line under them
	public function getUsKeptAnswers()
	{
		$answers = $this->getUsSensitiveAnswers();
		$selected = self::getUsRegulationsSelected();
		$kept = array( 'laws' => $answers['laws'] );

		foreach( array( 'ccpa_sensitive_beyond', 'tdpsa_sells_sensitive', 'tdpsa_sells_biometric' ) as $key )
		{
			$kept[ $key ] = ( $answers['box'] &&
				'not_applicable' === self::getUsGatedAnswer( $key ) &&
				'yes' === self::getUsGatedAnswer( $key, true ) );
		}

		$kept['ccpa_minors16'] = ( $answers['box'] && !isset( $selected['ccpa'] ) && self::isCcpaMinors16Counted() );

		return $kept;
	}

	//true when a boolean answer of the policy assistant is ticked
	private static function isTicked( $key )
	{
		return ( isset( self::$site_and_policy_settings[ $key ] ) && true === self::$site_and_policy_settings[ $key ] );
	}

	//ticked options of a group, all false when the question is not asked
	private static function getUsTicks( $prefix, $names, $asked )
	{
		$ticks = array();

		foreach( $names as $name )
		{
			$ticks[ $name ] = ( $asked && self::isTicked( $prefix . $name ) );
		}

		return $ticks;
	}

	//name of the controller as plain text, '' when not given
	public function getConsentController()
	{
		$name = ( isset( self::$site_and_policy_settings['identity_name'] ) && is_scalar( self::$site_and_policy_settings['identity_name'] ) ) ? (string) self::$site_and_policy_settings['identity_name'] : '';

		return trim( wp_strip_all_tags( stripslashes( $name ) ) );
	}

	//true when a controller name has no visible text: tags, entities and spaces only
	public static function isControllerNameEmpty( $name )
	{
		if( !is_scalar( $name ) )
		{
			return true;
		}

		$plain = html_entity_decode( trim( wp_strip_all_tags( stripslashes( (string) $name ) ) ), ENT_QUOTES, 'UTF-8' );
		$plain = preg_replace( '/[\s\x{00A0}]+/u', '', $plain );

		return ( !is_string( $plain ) || '' === $plain );
	}

	//true when the Cookie Policy is not a published page of this site
	public function isCookiePolicyPageMissing()
	{
		$is_url = ( isset( self::$the_settings['is_cookie_policy_url'] ) && self::$the_settings['is_cookie_policy_url'] );
		$page = ( isset( self::$the_settings['cookie_policy_page'] ) && is_scalar( self::$the_settings['cookie_policy_page'] ) ) ? MyAgilePrivacy::intvalPhp8( self::$the_settings['cookie_policy_page'] ) : 0;
		$page_url = ( !$is_url && $page > 0 ) ? MyAgilePrivacy::get_published_page_url( $page ) : null;

		return ( !is_string( $page_url ) || '' === $page_url );
	}

	//what the consent requests after an opt-out lack under the Colorado rules: 'name', 'policy', in this order
	public function usConsentFlowsMissing()
	{
		$missing = array();

		if( !$this->isColoradoSelected() )
		{
			return $missing;
		}

		if( self::isControllerNameEmpty( isset( self::$site_and_policy_settings['identity_name'] ) ? self::$site_and_policy_settings['identity_name'] : '' ) )
		{
			$missing[] = 'name';
		}

		if( $this->isCookiePolicyPageMissing() )
		{
			$missing[] = 'policy';
		}

		return $missing;
	}

	//false when the consent requests after an opt-out lack what the Colorado rules require
	public function usConsentFlowsAvailable()
	{
		$missing = $this->usConsentFlowsMissing();

		return empty( $missing );
	}

	//answers about the US states other than California: 'yes', 'no' or ''
	public function getUsAnswers()
	{
		$ads = self::getUsGatedAnswer( 'us_targeted_ads' );

		return array(
			'us_targeted_ads' => ( 'yes' === $ads || 'no' === $ads ) ? $ads : '',
			'us_profiling'    => self::getYesNoAnswer( 'us_profiling' ),
		);
	}

	//true when the answers declare targeted advertising and no sale
	public function isUsAdsOnly()
	{
		return ( 'no' === self::getYesNoAnswer( 'ccpa_sells' ) && 'yes' === self::getUsGatedAnswer( 'us_targeted_ads' ) );
	}

	//true when the opt-out of the other selected US states goes through the California tools
	public function isUsOtherStatesOptout()
	{
		$ads = self::getUsGatedAnswer( 'us_targeted_ads' );
		$sells = self::getYesNoAnswer( 'ccpa_sells' );

		return ( ( 'yes' === $ads || 'no' === $ads ) &&
			'' !== $sells &&
			$this->isOtherUsSelected() &&
			( 'yes' === $ads || 'yes' === $sells ) );
	}

	//f. for collecting the country codes of published cookies
	private static function get_published_cookie_country_codes()
	{
		static $codes_cache = null;

		if( null !== $codes_cache )
		{
			return $codes_cache;
		}

		global $wpdb;

		$codes_cache = array();

		$results = $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT pm.meta_value
				FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s
				AND p.post_type = %s
				AND p.post_status = 'publish'",
			'_map_country_code',
			MAP_POST_TYPE_COOKIES
		) );

		if( is_array( $results ) )
		{
			foreach( $results as $this_code )
			{
				$this_code = strtolower( trim( (string) $this_code ) );

				if( $this_code )
				{
					$codes_cache[] = $this_code;
				}
			}
		}

		return $codes_cache;
	}

	// Revision date for a policy in the given language; null when the site has no date format.
	private static function formatPolicyRevisionDate( $timestamp, $policy_lang, $for_policy )
	{
		static $memo = array();

		$format = get_option( 'date_format' );

		if( !is_string( $format ) || '' === $format )
		{
			return null;
		}

		if( !$for_policy )
		{
			return self::revisionDateString( 'Y-m-d', $timestamp );
		}

		$lang = is_string( $policy_lang ) ? $policy_lang : '';
		$lang_parts = explode( '_', strtolower( $lang ) );
		$lang_prefix = $lang_parts[0];

		$active = ( function_exists( 'determine_locale' ) && !( function_exists( 'is_locale_switched' ) && is_locale_switched() ) ) ? determine_locale() : get_locale();
		$active_parts = explode( '_', strtolower( is_string( $active ) ? $active : '' ) );

		$memo_key = $timestamp . '|' . $lang . '|' . $format . '|' . $active;

		if( isset( $memo[ $memo_key ] ) )
		{
			return $memo[ $memo_key ];
		}

		// format left by an English install
		$core_format = ( 'F j, Y' === $format && 'en' !== $lang_prefix );

		if( '' !== $lang_prefix && $lang_prefix === $active_parts[0] )
		{
			$result = self::revisionDateString( $core_format ? translate( 'F j, Y', 'default' ) : $format, $timestamp );
		}
		elseif( !self::dateFormatIsTextual( $format ) )
		{
			$result = self::revisionDateString( $format, $timestamp );
		}
		else
		{
			$target = self::revisionDateLocale( $lang, $lang_prefix );
			$switched = ( null !== $target && function_exists( 'switch_to_locale' ) && switch_to_locale( $target ) );

			if( $switched )
			{
				try
				{
					// words of the site format belong to the site language
					$result = self::revisionDateString( translate( 'F j, Y', 'default' ), $timestamp );
				}
				finally
				{
					restore_previous_locale();
				}
			}
			else
			{
				// no language pack for the policy language
				$result = self::revisionDateString( 'Y-m-d', $timestamp );
			}
		}

		$memo[ $memo_key ] = $result;

		return $result;
	}

	// Formatted date in the site timezone.
	private static function revisionDateString( $format, $timestamp )
	{
		$out = function_exists( 'wp_date' ) ? wp_date( $format, $timestamp ) : date_i18n( $format, $timestamp );

		return is_string( $out ) ? $out : null;
	}

	// True when the format prints words: month, weekday or meridiem names, ordinal suffixes, escaped letters or non ASCII text.
	private static function dateFormatIsTextual( $format )
	{
		$length = strlen( $format );

		for( $i = 0; $i < $length; $i++ )
		{
			$char = $format[ $i ];

			if( '\\' === $char )
			{
				$next = ( $i + 1 < $length ) ? $format[ $i + 1 ] : '';

				if( '' !== $next && ( 1 === preg_match( '/^[A-Za-z]$/', $next ) || ord( $next ) >= 0x80 ) )
				{
					return true;
				}

				$i++;
				continue;
			}

			if( ord( $char ) >= 0x80 || false !== strpos( 'DlMFSaA', $char ) )
			{
				return true;
			}
		}

		return false;
	}

	// Installed locale for the language of the policy, or null.
	private static function revisionDateLocale( $policy_lang, $lang_prefix )
	{
		if( 'en' === $lang_prefix )
		{
			return 'en_US';
		}

		if( '' === $lang_prefix || !function_exists( 'get_available_languages' ) )
		{
			return null;
		}

		$available = get_available_languages();

		if( !is_array( $available ) )
		{
			return null;
		}

		if( in_array( $policy_lang, $available, true ) )
		{
			return $policy_lang;
		}

		$candidates = array();

		foreach( $available as $locale )
		{
			if( !is_string( $locale ) )
			{
				continue;
			}

			$locale_parts = explode( '_', strtolower( $locale ) );

			if( $locale_parts[0] === $lang_prefix )
			{
				$candidates[] = $locale;
			}
		}

		if( empty( $candidates ) )
		{
			return null;
		}

		sort( $candidates, SORT_STRING );

		return $candidates[0];
	}

	//f. for getting template config
	public function getTemplateConfig( $the_template_lang = null )
	{
		$explicit_template_lang = ( is_string( $the_template_lang ) && '' !== $the_template_lang );

		if( !$the_template_lang )
		{
			$the_template_lang = MyAgilePrivacy::getCurrentLang4Char();
		}

		$selected_regulations = self::getRegulationsSelected( false );

		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		$map_dpo_text = ( $pa &&
							isset( self::$site_and_policy_settings['display_dpo'] ) &&
							self::$site_and_policy_settings['display_dpo'] == 1
						) ? true : false;

		$map_dpo_text_unset = ( !$map_dpo_text ) ? true : false;

		$map_iab_tcf = ( $pa && isset( self::$the_settings['enable_iab_tcf'] ) && self::$the_settings['enable_iab_tcf'] ) ? true : false;

		$map_white_label = ( isset( self::$the_settings['wl_b'] ) && self::$the_settings['wl_b'] ) ? true : false;
		$map_white_label_off = ( !$map_white_label ) ? true : false;

		$identity_name = (
							isset( self::$site_and_policy_settings['identity_name'] ) &&
							self::$site_and_policy_settings['identity_name']
						) ? self::$site_and_policy_settings['identity_name'] : null;

		$identity_address = (
							isset( self::$site_and_policy_settings['identity_address'] ) &&
							self::$site_and_policy_settings['identity_address']
						) ? self::$site_and_policy_settings['identity_address'] : null;

		$identity_vat_id = (
							isset( self::$site_and_policy_settings['identity_vat_id'] ) &&
							self::$site_and_policy_settings['identity_vat_id']
						) ? self::$site_and_policy_settings['identity_vat_id'] : null;

		$identity_email = (
							isset( self::$site_and_policy_settings['identity_email'] ) &&
							self::$site_and_policy_settings['identity_email']
						) ? self::$site_and_policy_settings['identity_email'] : null;

		$identity_name = (
							isset( self::$site_and_policy_settings['identity_name'] ) &&
							self::$site_and_policy_settings['identity_name']
						) ? self::$site_and_policy_settings['identity_name'] : null;


		$dpo_email = (
							$map_dpo_text &&
							isset( self::$site_and_policy_settings['dpo_email'] ) &&
							self::$site_and_policy_settings['dpo_email']
						) ? self::$site_and_policy_settings['dpo_email'] : null;

		$dpo_name = (
							$map_dpo_text &&
							isset( self::$site_and_policy_settings['dpo_name'] ) &&
							self::$site_and_policy_settings['dpo_name']
						) ? self::$site_and_policy_settings['dpo_name'] : null;

		$dpo_address = (
							$map_dpo_text &&
							isset( self::$site_and_policy_settings['dpo_address'] ) &&
							self::$site_and_policy_settings['dpo_address']
						) ? self::$site_and_policy_settings['dpo_address'] : null;


		$map_gdpr_text = ( in_array( 'gdpr', $selected_regulations ) ) ? true : false;


		//fallback, not for a United States location
		if(
			!$map_gdpr_text &&
			'us' !== self::getBaseLocationKey() &&
			isset( self::$site_and_policy_settings['completion_percentage'] ) &&
			intval( self::$site_and_policy_settings['completion_percentage'] ) < 80
		)
		{
			$map_gdpr_text = true;
		}

		$map_gdpr_gb_text = ( $pa && in_array( 'gdpr_gb', $selected_regulations ) ) ? true : false;
		$map_lpd_text = ( self::isNationalLawOpen( 'lpd', $pa ) && in_array( 'lpd', $selected_regulations ) ) ? true : false;
		$map_pipeda_text = ( self::isNationalLawOpen( 'pipeda', $pa ) && in_array( 'pipeda', $selected_regulations ) ) ? true : false;
		$map_lgpd_text = ( self::isNationalLawOpen( 'lgpd', $pa ) && in_array( 'lgpd', $selected_regulations ) ) ? true : false;
		$map_apdpa_text = ( $pa && in_array( 'apdpa', $selected_regulations ) ) ? true : false;
		$map_ccpa_text = ( $pa && in_array( 'ccpa', $selected_regulations ) && self::isRegulationComplete( 'ccpa' ) ) ? true : false;
		$map_cpa_text = ( $pa && in_array( 'cpa', $selected_regulations ) ) ? true : false;
		$map_ctdpa_text = ( $pa && in_array( 'ctdpa', $selected_regulations ) && self::isRegulationComplete( 'ctdpa' ) ) ? true : false;
		$map_dpdpa_text = ( $pa && in_array( 'dpdpa', $selected_regulations ) ) ? true : false;
		$map_fdbr_text = ( $pa && in_array( 'fdbr', $selected_regulations ) && self::isRegulationComplete( 'fdbr' ) ) ? true : false;
		$map_incdpa_text = ( $pa && in_array( 'incdpa', $selected_regulations ) ) ? true : false;
		$map_icdpa_text = ( $pa && in_array( 'icdpa', $selected_regulations ) ) ? true : false;
		$map_kcdpa_text = ( $pa && in_array( 'kcdpa', $selected_regulations ) ) ? true : false;
		$map_ldpa_text = ( $pa && in_array( 'ldpa', $selected_regulations ) && self::isRegulationComplete( 'ldpa' ) ) ? true : false;
		$map_modpa_text = ( $pa && in_array( 'modpa', $selected_regulations ) ) ? true : false;
		$map_mcdpa_text = ( $pa && in_array( 'mcdpa', $selected_regulations ) ) ? true : false;
		$map_mtcdpa_text = ( $pa && in_array( 'mtcdpa', $selected_regulations ) ) ? true : false;
		$map_ndpa_text = ( $pa && in_array( 'ndpa', $selected_regulations ) ) ? true : false;
		$map_nevada_text = ( $pa && in_array( 'nevada', $selected_regulations ) ) ? true : false;
		$map_nhpa_text = ( $pa && in_array( 'nhpa', $selected_regulations ) ) ? true : false;
		$map_njdpa_text = ( $pa && in_array( 'njdpa', $selected_regulations ) ) ? true : false;
		$map_okcdpa_text = ( $pa && in_array( 'okcdpa', $selected_regulations ) ) ? true : false;
		$map_ocpa_text = ( $pa && in_array( 'ocpa', $selected_regulations ) ) ? true : false;
		$map_ridtppa_text = ( $pa && in_array( 'ridtppa', $selected_regulations ) ) ? true : false;
		$map_tipa_text = ( $pa && in_array( 'tipa', $selected_regulations ) ) ? true : false;
		$map_tdpsa_text = ( $pa && in_array( 'tdpsa', $selected_regulations ) && self::isRegulationComplete( 'tdpsa' ) ) ? true : false;

		$map_ucpa_text = ( $pa && in_array( 'ucpa', $selected_regulations ) ) ? true : false;
		$map_vcdpa_text = ( $pa && in_array( 'vcdpa', $selected_regulations ) ) ? true : false;

		$map_any_gdpr_like_text = false;

		if(
			$map_gdpr_text ||
			$map_gdpr_gb_text ||
			$map_lpd_text ||
			$map_lgpd_text
		)
		{
			$map_any_gdpr_like_text = true;
		}

		$map_any_gdpr_like_text_off = ( !$map_any_gdpr_like_text ) ? true : false;

		$map_us_frame = ( 'us' === self::getBaseLocationKey() && !$map_any_gdpr_like_text );
		$map_us_frame_off = !$map_us_frame;
		$map_us_base_text = self::isUsAreaSelected( self::$site_and_policy_settings );

		$map_any_usa_text = false;
		if(
			$map_apdpa_text ||
			$map_ccpa_text ||
			$map_cpa_text ||
			$map_ctdpa_text ||
			$map_dpdpa_text ||
			$map_fdbr_text ||
			$map_incdpa_text ||
			$map_icdpa_text ||
			$map_kcdpa_text ||
			$map_ldpa_text ||
			$map_modpa_text ||
			$map_mcdpa_text ||
			$map_mtcdpa_text ||
			$map_ndpa_text ||
			$map_nevada_text ||
			$map_nhpa_text ||
			$map_njdpa_text ||
			$map_okcdpa_text ||
			$map_ocpa_text ||
			$map_ridtppa_text ||
			$map_tipa_text ||
			$map_tdpsa_text ||
			$map_ucpa_text ||
			$map_vcdpa_text
		)
		{
			$map_any_usa_text = true;
		}

		$map_any_usa_like_text = false;

		if(
			$map_any_usa_text ||
			$map_pipeda_text
		)
		{
			$map_any_usa_like_text = true;
		}

        $map_using_contact_forms = (
        								isset( self::$site_and_policy_settings['site_features_contact_forms'] ) &&
        								self::$site_and_policy_settings['site_features_contact_forms']
        							);
        $map_accepting_payments = (
        							$pa &&
        							isset( self::$site_and_policy_settings['site_features_payments'] ) &&
        							self::$site_and_policy_settings['site_features_payments']
        						);
        $map_account_reg = (
        						$pa &&
        						isset( self::$site_and_policy_settings['site_features_account_reg'] ) &&
        						self::$site_and_policy_settings['site_features_account_reg']
        					);
        $map_using_newsletter = (
        							$pa &&
        							isset( self::$site_and_policy_settings['site_features_newsletter'] ) &&
        							self::$site_and_policy_settings['site_features_newsletter']
        						);
        $map_show_marketing_data_retention = (
        										$map_using_newsletter &&
        										isset( self::$site_and_policy_settings['site_features_show_marketing_data_retention'] ) &&
        										self::$site_and_policy_settings['site_features_show_marketing_data_retention']
        									);
        $map_accepting_reviews = (
        							$pa &&
        							isset( self::$site_and_policy_settings['site_features_reviews_collect'] ) &&
        							self::$site_and_policy_settings['site_features_reviews_collect']
        						);
        $minors_ticked = (
        							$pa &&
        							isset( self::$site_and_policy_settings['site_features_minors_data'] ) &&
        							self::$site_and_policy_settings['site_features_minors_data']
        						);
        $map_sensitive_data = (
        						$pa &&
        						isset( self::$site_and_policy_settings['site_features_sensitive_data'] ) &&
        						self::$site_and_policy_settings['site_features_sensitive_data']
        					);
        $map_using_social_login = (
        						$pa &&
        						isset( self::$site_and_policy_settings['site_features_social_login'] ) &&
        						self::$site_and_policy_settings['site_features_social_login']
        					);
        $map_using_advertising = (
        						$pa &&
        						isset( self::$site_and_policy_settings['site_features_advertising'] ) &&
        						self::$site_and_policy_settings['site_features_advertising']
        					);

        $map_email_tracking_area = ( in_array( 'gdpr', $selected_regulations, true ) || in_array( 'gdpr_gb', $selected_regulations, true ) );
        $map_newsletter_tracking = (
        								$map_using_newsletter &&
        								$map_email_tracking_area &&
        								isset( self::$site_and_policy_settings['site_features_newsletter_tracking'] ) &&
        								self::$site_and_policy_settings['site_features_newsletter_tracking']
        							);
        $map_newsletter_click_tracking = (
        									$map_newsletter_tracking &&
        									isset( self::$site_and_policy_settings['site_features_newsletter_click_tracking'] ) &&
        									self::$site_and_policy_settings['site_features_newsletter_click_tracking']
        								);
        $map_service_email_tracking = (
        								$pa &&
        								$map_email_tracking_area &&
        								isset( self::$site_and_policy_settings['site_features_service_email_tracking'] ) &&
        								self::$site_and_policy_settings['site_features_service_email_tracking']
        							);
        $map_using_email_tracking = ( $map_newsletter_tracking || $map_service_email_tracking );

		$map_https = (
						isset( self::$site_and_policy_settings['protection_system_https'] ) &&
						self::$site_and_policy_settings['protection_system_https']
					);
		$map_log_control = (
								$pa &&
								isset( self::$site_and_policy_settings['protection_system_log_control'] ) &&
								self::$site_and_policy_settings['protection_system_log_control']
							);
		$map_backup = (
						$pa &&
						isset( self::$site_and_policy_settings['protection_system_backup'] ) &&
						self::$site_and_policy_settings['protection_system_backup']
					);
		$map_audit = (
						$pa &&
						isset( self::$site_and_policy_settings['protection_system_audit'] ) &&
						self::$site_and_policy_settings['protection_system_audit']
					);
		$map_system_access_limited = (
										$pa &&
										isset( self::$site_and_policy_settings['protection_system_access_limited'] ) &&
										self::$site_and_policy_settings['protection_system_access_limited']
									);

		$map_any_security_measure = false;

		if(
			$map_https ||
			$map_log_control ||
			$map_backup ||
			$map_audit ||
			$map_system_access_limited
		)
		{
			$map_any_security_measure = true;
		}

		$map_any_marketing = false;

		if(
			$map_using_newsletter ||
			$map_using_advertising
		)
		{
			$map_any_marketing = true;
		}

		$us_sens = $this->getUsSensitiveAnswers();
		$us_u13 = $us_sens['child']['u13'];
		$us_band = in_array( true, $us_sens['child'], true );
		$minors_source = $this->getUsMinorsSource();

		// the policy keeps the answers only with a selected US law
		if( !$us_sens['laws'] )
		{
			$us_sens['sensitive'] = '';
			$us_sens['cat'] = array_fill_keys( array_keys( $us_sens['cat'] ), false );
			$us_sens['child'] = array_fill_keys( array_keys( $us_sens['child'] ), false );
		}

		$map_us_sensitive = ( 'yes' === $us_sens['sensitive'] );

		$map_using_minors_data = ( $minors_ticked && 'by_parent' !== $minors_source );
		$map_using_minors_data_off = ( !$minors_ticked && '' === $minors_source && !$us_band );
		$map_us_minors_asked_no = ( $pa && self::isTicked( 'site_features_minors_asked' ) && !$minors_ticked && '' === $minors_source && $map_us_base_text && !$us_u13 );
		$map_us_child_by_parent = ( $pa && 'by_parent' === $minors_source );
		$map_us_child_directed = ( $pa && 'directed' === $minors_source );
		$map_any_minors_data = ( $minors_ticked || '' !== $minors_source );

		$map_any_minors_or_sensitive = false;

		if(
			$map_any_minors_data ||
			$map_sensitive_data ||
			$map_us_sensitive
		)
		{
			$map_any_minors_or_sensitive = true;
		}

		$map_any_provided_data = false;

		if(
			$map_using_contact_forms ||
			$map_accepting_payments ||
			$map_account_reg ||
			$map_using_newsletter ||
			$map_accepting_reviews ||
			$map_using_social_login
		)
		{
			$map_any_provided_data = true;
		}

		$map_any_provided_data_off = ( !$map_any_provided_data ) ? true : false;

		// True if at least one published cookie is not "necessary", once per request.
		if( null === self::$not_necessary_cookies_memo )
		{
			$map_any_not_necessary_cookies_query = new WP_Query( array(
				'post_type' => MAP_POST_TYPE_COOKIES,
				'post_status' => 'publish',
				'posts_per_page' => 1,
				'fields' => 'ids',
				'no_found_rows' => true,
				'meta_query' => array(
					'relation' => 'OR',
					array( 'key' => '_map_is_necessary', 'value' => 'necessary', 'compare' => '!=' ),
					array( 'key' => '_map_is_necessary', 'compare' => 'NOT EXISTS' ),
				),
			) );
			self::$not_necessary_cookies_memo = ( ! empty( $map_any_not_necessary_cookies_query->posts ) );
		}
		$map_any_not_necessary_cookies = self::$not_necessary_cookies_memo;
		$map_any_not_necessary_cookies_off = ( ! $map_any_not_necessary_cookies );

		$map_transferring_data_to_other_countries = false;
		$map_transferring_data_to_other_countries_list = "";
		$map_transferring_data_to_other_countries_iso2 = array();

		if( $pa || 'ch' === self::getBaseLocationKey() )
		{
			$transfer_manual = array();
			$transfer_derived = array();

			// Manually selected countries
			if( $pa &&
				isset( self::$site_and_policy_settings['outside_adequate_suppliers'] ) &&
				self::$site_and_policy_settings['outside_adequate_suppliers'] &&
				is_array( self::$available_countries ) &&
				isset( self::$available_countries['not_adequate'] )
			)
			{
				foreach( self::$available_countries['not_adequate'] as $k => $v )
				{
					if( isset( self::$site_and_policy_settings['outside_country_'.$k] ) &&
						self::$site_and_policy_settings['outside_country_'.$k]
					)
					{
						$transfer_manual[ $k ] = true;
					}
				}
			}

			// a location in the EEA, San Marino or none keeps the EEA out of the derived countries
			$transfer_seat = self::getBaseLocationKey();
			$transfer_seat_eea = ( '' === $transfer_seat || 'sm' === $transfer_seat || in_array( $transfer_seat, self::$eea_country_codes, true ) );

			// Countries derived from published cookies
			foreach( self::get_published_cookie_country_codes() as $k )
			{
				if( $transfer_seat_eea ? in_array( $k, self::$eea_country_codes, true ) : ( $transfer_seat === $k && !$map_gdpr_text ) )
				{
					continue;
				}

				$transfer_derived[ $k ] = true;
			}

			$map_transferring_data_to_other_countries_iso2 = $transfer_manual + $transfer_derived;

			$map_transferring_data_to_resolved_names = array();

			foreach( array_keys( $map_transferring_data_to_other_countries_iso2 ) as $k )
			{
				$this_country_name = MyAgilePrivacy::localize_country_name( $k, $the_template_lang );

				if( $this_country_name )
				{
					$map_transferring_data_to_resolved_names[ $this_country_name ] = true;
				}
			}

			if( count( $map_transferring_data_to_resolved_names ) > 0 )
			{
				$map_transferring_data_to_resolved_names = array_keys( $map_transferring_data_to_resolved_names );
				sort( $map_transferring_data_to_resolved_names );

				$map_transferring_data_to_other_countries = true;
				$map_transferring_data_to_other_countries_list = implode( ', ', $map_transferring_data_to_resolved_names );
			}
		}


		$map_usa_no_block = ( $this->isUsNoBlockZone() && $map_any_not_necessary_cookies );

		$map_gpc_strict = $this->isGpcStrict();

		$map_usa_no_block_off = !$map_usa_no_block;
		$map_gpc_us_sections = $this->getGppUsSections( $this->isGppRegionReady() );
		$map_gpc_honored = ( $map_usa_no_block || $map_gpc_strict || !empty( $map_gpc_us_sections ) );
		$map_us_reply_45_days = ( $map_us_frame && self::isTicked( 'site_features_us_reply_45_days' ) );
		$map_us_minors_content_removal = ( $map_us_base_text && 'yes' === self::getYesNoAnswer( 'us_minors_content' ) );
		$map_lpd_transfer_generic = ( $map_lpd_text && !$map_transferring_data_to_other_countries );

		$ccpa_sells = self::getYesNoAnswer( 'ccpa_sells' );
		$ccpa_shares = self::getUsGatedAnswer( 'ccpa_shares' );

		$map_ccpa_sells = ( $map_ccpa_text && 'yes' === $ccpa_sells );
		$map_ccpa_sells_off = ( $map_ccpa_text && 'no' === $ccpa_sells );
		$map_ccpa_shares = ( $map_ccpa_text && 'yes' === $ccpa_shares );
		$map_ccpa_shares_off = ( $map_ccpa_text && 'no' === $ccpa_shares );
		$map_ccpa_sell_share = $this->isCcpaSellShare();
		$map_ccpa_sell_share_off = ( $map_ccpa_sells_off && $map_ccpa_shares_off );
		$map_ccpa_sensitive_beyond = ( $map_ccpa_text && $this->isCcpaSensitiveBeyond() );
		$map_ccpa_sensitive_beyond_off = ( $map_ccpa_text && 'no' === self::getUsGatedAnswer( 'ccpa_sensitive_beyond' ) && !$this->isCcpaMinors16Sold() );
		$map_us_optout_variant = MyAgilePrivacy::us_optout_variant( $this );
		$map_ccpa_optout_tool = ( 'ca' === $map_us_optout_variant );
		$map_ccpa_optout_tool_off = ( $map_ccpa_sell_share && !$map_ccpa_optout_tool );
		$map_us_optout_tool = ( 'n' === $map_us_optout_variant );
		$map_us_optout_tool_off = ( 'n' === $this->getUsSaleVariant() && !$map_us_optout_tool );
		$map_us_optout_ads_only = ( 'n' === $this->getUsSaleVariant() && $this->isUsAdsOnly() );
		$map_ccpa_tools = MyAgilePrivacy::us_tools_on( $this );
		$map_us_refusal_archive = MyAgilePrivacy::us_refusal_archive_on( $this );
		$map_optout_archive = ( $map_ccpa_tools || $map_us_refusal_archive );
		$map_us_gpc_archive = ( $map_us_refusal_archive && '' === $map_us_optout_variant );
		$map_us_refusal_kept = $this->usNoProactive();
		$map_us_refusal_kept_ask = ( $this->usKeepRefusal() && !$map_us_refusal_kept );
		$map_geo_regime = $this->getGeoRegime();
		$map_geo_on = ( is_array( $map_geo_regime ) && !empty( $map_geo_regime['enabled'] ) );
		$map_ccpa_limit_tool = MyAgilePrivacy::ccpa_limit_on( $this );
		$map_ccpa_limit_tool_off = ( $this->isUsLimitDeclared() && !$map_ccpa_limit_tool );
		$map_us_profiling_tool = MyAgilePrivacy::us_profiling_on( $this );
		$map_us_profiling_tool_off = ( 'yes' === self::getYesNoAnswer( 'us_profiling' ) && $this->hasUsCapability( 'prof' ) && !$map_us_profiling_tool );
		$map_ccpa_admt = ( $map_ccpa_text && 'yes' === self::getYesNoAnswer( 'us_profiling' ) );
		$map_ccpa_minors16 = ( $map_ccpa_text && $this->isCcpaMinors16Sold() );
		$map_ccpa_minors16_off = ( $map_ccpa_text && ( 'no' === self::getYesNoAnswer( 'ccpa_minors16' ) || $map_ccpa_sell_share_off ) );
		$map_ccpa_inferences = (
									$map_ccpa_text &&
									isset( self::$site_and_policy_settings['site_features_ccpa_inferences'] ) &&
									true === self::$site_and_policy_settings['site_features_ccpa_inferences']
								);
		$map_ccpa_inferences_sold = ( $map_ccpa_inferences && $map_ccpa_sell_share && 'yes' === self::getYesNoAnswer( 'ccpa_inferences_sold' ) );

		$ccpa_request_url = ( $map_ccpa_text || $map_ldpa_text ) ? self::sanitiseRequestUrl( isset( self::$site_and_policy_settings['ccpa_request_url'] ) ? self::$site_and_policy_settings['ccpa_request_url'] : '' ) : '';
		$ccpa_toll_free = ( $map_ccpa_text && 'no' === self::getYesNoAnswer( 'ccpa_online_only' ) ) ? self::sanitiseTollFree( isset( self::$site_and_policy_settings['ccpa_toll_free'] ) ? self::$site_and_policy_settings['ccpa_toll_free'] : '' ) : '';
		$map_ccpa_request_url = ( '' !== $ccpa_request_url );
		$ccpa_admt_form_url = $map_ccpa_admt ? self::sanitiseRequestUrl( isset( self::$site_and_policy_settings['ccpa_admt_form_url'] ) ? self::$site_and_policy_settings['ccpa_admt_form_url'] : '' ) : '';
		$map_ccpa_admt_form = ( '' !== $ccpa_admt_form_url );
		$map_ccpa_toll_free = ( '' !== $ccpa_toll_free );

		$ctdpa_llm_collects = self::getUsGatedAnswer( 'ctdpa_llm_collects' );
		$ctdpa_llm_uses = self::getUsGatedAnswer( 'ctdpa_llm_uses' );
		$ctdpa_llm_sells = self::getUsGatedAnswer( 'ctdpa_llm_sells' );

		$map_ctdpa_llm_collects = ( $map_ctdpa_text && 'yes' === $ctdpa_llm_collects );
		$map_ctdpa_llm_collects_off = ( $map_ctdpa_text && 'no' === $ctdpa_llm_collects );
		$map_ctdpa_llm_uses = ( $map_ctdpa_text && 'yes' === $ctdpa_llm_uses );
		$map_ctdpa_llm_uses_off = ( $map_ctdpa_text && 'no' === $ctdpa_llm_uses );
		$map_ctdpa_llm_sells = ( $map_ctdpa_text && 'yes' === $ctdpa_llm_sells );
		$map_ctdpa_llm_sells_off = ( $map_ctdpa_text && 'no' === $ctdpa_llm_sells );
		$map_ctdpa_llm_any = ( $map_ctdpa_llm_collects || $map_ctdpa_llm_uses || $map_ctdpa_llm_sells );
		$map_ctdpa_llm_none = ( $map_ctdpa_llm_collects_off && $map_ctdpa_llm_uses_off && $map_ctdpa_llm_sells_off );

		$tdpsa_sells_biometric = self::getUsGatedAnswer( 'tdpsa_sells_biometric' );
		$us_sells_sensitive = ( 'yes' === self::getUsGatedAnswer( 'tdpsa_sells_sensitive' ) || 'yes' === $tdpsa_sells_biometric );
		$us_sells_biometric = ( 'yes' === $tdpsa_sells_biometric );
		$us_njmd_sells = ( $us_sells_sensitive && 'no' === self::getYesNoAnswer( 'njmd_sale_excluded' ) );

		$map_tdpsa_sells_sensitive = ( $map_tdpsa_text && $us_sells_sensitive );
		$map_tdpsa_sells_biometric = ( $map_tdpsa_text && $us_sells_biometric );

		$map_us_notice_we_sell_sensitive = ( ( $map_tdpsa_text || $map_ldpa_text ) && $us_sells_sensitive );
		$map_us_notice_we_sell_biometric = ( ( $map_tdpsa_text || $map_ldpa_text ) && $us_sells_biometric );
		$map_fdbr_notice_sensitive = ( $pa && $us_sells_sensitive );
		$map_fdbr_notice_biometric = ( $map_fdbr_text && $us_sells_biometric );

		if( $map_us_notice_we_sell_sensitive || $map_fdbr_notice_sensitive || $map_ccpa_sensitive_beyond || $this->isUsLimitDeclared() )
		{
			$map_any_minors_or_sensitive = true;
		}

		$map_ccpa_cat_sensitive = ( $map_ccpa_text && ( $map_account_reg || $map_sensitive_data || $map_us_sensitive ) );

		$last_policy_revision_date_human = '-';
		$last_policy_revision_date = false;

		$last_update_timestamp = ( isset( self::$site_and_policy_settings['last_update_timestamp'] ) && is_scalar( self::$site_and_policy_settings['last_update_timestamp'] ) ) ? MyAgilePrivacy::intvalPhp8( self::$site_and_policy_settings['last_update_timestamp'] ) : 0;
		$policy_revision_timestamp = MyAgilePrivacy::get_policy_revision_time();

		$max_date_value = max( 0, $last_update_timestamp, $policy_revision_timestamp );

		if( $max_date_value > 0 )
		{
			$formatted_revision_date = self::formatPolicyRevisionDate( $max_date_value, $the_template_lang, $explicit_template_lang );

			if( null !== $formatted_revision_date )
			{
				$last_policy_revision_date_human = $formatted_revision_date;
				$last_policy_revision_date = true;
			}
		}

		$config = array(

			'shortcode_identity_name'				=>	$identity_name,
			'shortcode_identity_address'			=>	$identity_address,
			'shortcode_identity_vat_id'				=>	$identity_vat_id,
			'shortcode_identity_email'				=>	$identity_email,

			'map_identity_name'						=>	$identity_name,
			'map_identity_address'					=>	$identity_address,
			'map_identity_vat_id'					=>	$identity_vat_id,
			'map_identity_email'					=>	$identity_email,


			'map_dpo_text'							=>	$map_dpo_text,
			'map_dpo_text_unset'					=>	$map_dpo_text_unset,

			'shortcode_dpo_email'					=>	$dpo_email,
			'shortcode_dpo_name'					=>	$dpo_name,
			'shortcode_dpo_address'					=>	$dpo_address,
			'map_dpo_email'							=>	(
															$dpo_email
														) ? true : false,
			'map_dpo_name'							=>	(
															$dpo_name
														) ? true : false,
			'map_dpo_address'						=>	(
															$dpo_address
														) ? true : false,


			'map_dpo_other_text'					=>	( $map_dpo_text &&
															(
																$dpo_email ||
																$dpo_name ||
																$dpo_address
															)
														) ? true : false,

			'map_gdpr_text'							=>	$map_gdpr_text,
			'map_gdpr_gb_text'						=>	$map_gdpr_gb_text,
			'map_lpd_text'							=>	$map_lpd_text,
			'map_lgpd_text'							=>	$map_lgpd_text,
			'map_pipeda_text'						=>	$map_pipeda_text,

			'map_apdpa_text'						=>	$map_apdpa_text,
			'map_ccpa_text'							=>	$map_ccpa_text,
			'map_cpa_text'							=>	$map_cpa_text,
			'map_ctdpa_text'						=>	$map_ctdpa_text,
			'map_dpdpa_text'						=>	$map_dpdpa_text,
			'map_fdbr_text'							=>	$map_fdbr_text,
			'map_incdpa_text'						=>	$map_incdpa_text,
			'map_icdpa_text'						=>	$map_icdpa_text,
			'map_kcdpa_text'						=>	$map_kcdpa_text,
			'map_ldpa_text'							=>	$map_ldpa_text,
			'map_modpa_text'						=>	$map_modpa_text,
			'map_mcdpa_text' 						=>	$map_mcdpa_text,
			'map_mtcdpa_text'						=>	$map_mtcdpa_text,
			'map_ndpa_text' 						=>	$map_ndpa_text,
			'map_nevada_text'						=>	$map_nevada_text,
			'map_nhpa_text' 						=>	$map_nhpa_text,
			'map_njdpa_text' 						=>	$map_njdpa_text,
			'map_okcdpa_text'						=>	$map_okcdpa_text,
			'map_ocpa_text' 						=>	$map_ocpa_text,
			'map_ridtppa_text'						=>	$map_ridtppa_text,
			'map_tipa_text' 						=>	$map_tipa_text,
			'map_tdpsa_text' 						=>	$map_tdpsa_text,
			'map_vcdpa_text'						=>	$map_vcdpa_text,
			'map_ucpa_text'							=>	$map_ucpa_text,

			'map_any_gdpr_like_text'				=>	$map_any_gdpr_like_text,
			'map_any_gdpr_like_text_off'			=>	$map_any_gdpr_like_text_off,
			'map_any_usa_like_text'					=>	$map_any_usa_like_text,
			'map_any_usa_text'						=>	$map_any_usa_text,
			'map_us_frame'							=>	$map_us_frame,
			'map_us_frame_off'						=>	$map_us_frame_off,
			'map_us_base_text'						=>	$map_us_base_text,

            'map_using_contact_forms'				=>	$map_using_contact_forms,
            'map_accepting_payments' 				=>	$map_accepting_payments,
            'map_account_reg' 						=> 	$map_account_reg,
            'map_using_newsletter'					=>	$map_using_newsletter,
            'map_show_marketing_data_retention'		=>	$map_show_marketing_data_retention,
            'map_accepting_reviews'					=>	$map_accepting_reviews,
            'map_using_minors_data'					=>	$map_using_minors_data,
            'map_using_minors_data_off'				=>	$map_using_minors_data_off,
            'map_us_minors_asked_no'				=>	$map_us_minors_asked_no,
            'map_us_child_by_parent'				=>	$map_us_child_by_parent,
            'map_us_child_directed'					=>	$map_us_child_directed,
            'map_any_minors_data'					=>	$map_any_minors_data,
            'map_us_minors_content_removal'			=>	$map_us_minors_content_removal,
            'map_us_reply_45_days'					=>	$map_us_reply_45_days,
            'map_sensitive_data' 					=>	$map_sensitive_data,
            'map_using_social_login'				=>	$map_using_social_login,
            'map_using_advertising'					=>	$map_using_advertising,
            'map_newsletter_tracking'				=>	$map_newsletter_tracking,
            'map_newsletter_click_tracking'			=>	$map_newsletter_click_tracking,
            'map_service_email_tracking'			=>	$map_service_email_tracking,
            'map_using_email_tracking'				=>	$map_using_email_tracking,

			'map_https'								=>	$map_https,
			'map_log_control'						=>	$map_log_control,
			'map_backup'							=>	$map_backup,
			'map_audit'								=>	$map_audit,
			'map_system_access_limited'				=>	$map_system_access_limited,

            'map_any_security_measure'				=>	$map_any_security_measure,
            'map_any_marketing'						=>	$map_any_marketing,
            'map_any_minors_or_sensitive'			=>	$map_any_minors_or_sensitive,
            'map_iab_tcf'							=>	$map_iab_tcf,
            'map_white_label'						=>	$map_white_label,
            'map_white_label_off'					=>	$map_white_label_off,
            'map_any_provided_data'					=>	$map_any_provided_data,
            'map_any_provided_data_off'				=>	$map_any_provided_data_off,
            'map_any_not_necessary_cookies'			=>	$map_any_not_necessary_cookies,
            'map_any_not_necessary_cookies_off'		=>	$map_any_not_necessary_cookies_off,

            'map_usa_no_block'						=>	$map_usa_no_block,
            'map_usa_no_block_off'					=>	$map_usa_no_block_off,
            'map_gpc_strict'						=>	$map_gpc_strict,
            'map_gpc_honored'						=>	$map_gpc_honored,

            'map_ccpa_sells'						=>	$map_ccpa_sells,
            'map_ccpa_sells_off'					=>	$map_ccpa_sells_off,
            'map_ccpa_shares'						=>	$map_ccpa_shares,
            'map_ccpa_shares_off'					=>	$map_ccpa_shares_off,
            'map_ccpa_sell_share'					=>	$map_ccpa_sell_share,
            'map_ccpa_sell_share_off'				=>	$map_ccpa_sell_share_off,
            'map_ccpa_sensitive_beyond'				=>	$map_ccpa_sensitive_beyond,
            'map_ccpa_sensitive_beyond_off'			=>	$map_ccpa_sensitive_beyond_off,
            'map_ccpa_optout_tool'					=>	$map_ccpa_optout_tool,
            'map_ccpa_optout_tool_off'				=>	$map_ccpa_optout_tool_off,
            'map_us_optout_tool'					=>	$map_us_optout_tool,
            'map_us_optout_tool_off'				=>	$map_us_optout_tool_off,
            'map_us_optout_ads_only'				=>	$map_us_optout_ads_only,
            'map_us_optout_ads_only_off'			=>	!$map_us_optout_ads_only,
            'map_ccpa_tools'						=>	$map_ccpa_tools,
            'map_optout_archive'					=>	$map_optout_archive,
            'map_us_refusal_archive'				=>	$map_us_refusal_archive,
            'map_us_gpc_archive'					=>	$map_us_gpc_archive,
            'map_us_refusal_kept'					=>	$map_us_refusal_kept,
            'map_us_refusal_kept_ask'				=>	$map_us_refusal_kept_ask,
            'map_geo_on'							=>	$map_geo_on,
            'map_ccpa_limit_tool'					=>	$map_ccpa_limit_tool,
            'map_ccpa_limit_tool_off'				=>	$map_ccpa_limit_tool_off,
            'map_us_profiling_tool'					=>	$map_us_profiling_tool,
            'map_us_profiling_tool_off'				=>	$map_us_profiling_tool_off,
            'map_ccpa_admt'							=>	$map_ccpa_admt,
            'map_ccpa_admt_form'					=>	$map_ccpa_admt_form,
            'shortcode_ccpa_admt_form_url'			=>	$ccpa_admt_form_url,
            'map_ccpa_minors16'						=>	$map_ccpa_minors16,
            'map_ccpa_minors16_off'					=>	$map_ccpa_minors16_off,
            'map_ccpa_inferences'					=>	$map_ccpa_inferences,
            'map_ccpa_inferences_sold'				=>	$map_ccpa_inferences_sold,
            'map_ccpa_request_url'					=>	$map_ccpa_request_url,
            'shortcode_ccpa_request_url'			=>	$ccpa_request_url,
            'map_ccpa_toll_free'					=>	$map_ccpa_toll_free,
            'shortcode_ccpa_toll_free'				=>	$ccpa_toll_free,

            'map_ctdpa_llm_collects'				=>	$map_ctdpa_llm_collects,
            'map_ctdpa_llm_collects_off'			=>	$map_ctdpa_llm_collects_off,
            'map_ctdpa_llm_uses'					=>	$map_ctdpa_llm_uses,
            'map_ctdpa_llm_uses_off'				=>	$map_ctdpa_llm_uses_off,
            'map_ctdpa_llm_sells'					=>	$map_ctdpa_llm_sells,
            'map_ctdpa_llm_sells_off'				=>	$map_ctdpa_llm_sells_off,
            'map_ctdpa_llm_any'						=>	$map_ctdpa_llm_any,
            'map_ctdpa_llm_none'					=>	$map_ctdpa_llm_none,

            'map_tdpsa_sells_sensitive'				=>	$map_tdpsa_sells_sensitive,
            'map_tdpsa_sells_biometric'				=>	$map_tdpsa_sells_biometric,
            'map_us_notice_we_sell_sensitive'		=>	$map_us_notice_we_sell_sensitive,
            'map_us_notice_we_sell_biometric'		=>	$map_us_notice_we_sell_biometric,
            'map_fdbr_notice_sensitive'				=>	$map_fdbr_notice_sensitive,
            'map_fdbr_notice_biometric'				=>	$map_fdbr_notice_biometric,

            'map_ccpa_cat_sensitive'				=>	$map_ccpa_cat_sensitive,
            'map_us_sensitive'						=>	$map_us_sensitive,
            'map_us_sensitive_off'					=>	( 'no' === $us_sens['sensitive'] ),
            'map_us_sens_optin_text'				=>	( $map_us_sensitive && $this->hasUsSens( 'consent' ) ),
            'map_us_sens_notice_text'				=>	( $map_us_sensitive && $this->hasUsSens( 'notice' ) ),
            'map_us_sens_md_text'					=>	( $map_us_sensitive && $this->hasUsSens( 'ban' ) && !$us_njmd_sells ),
            'map_us_sens_md_law'					=>	( $map_us_sensitive && $this->hasUsSens( 'ban' ) && $us_njmd_sells ),
            'map_us_sens_nj_text'					=>	( $map_us_sensitive && $map_njdpa_text && !$us_njmd_sells ),

            'map_transferring_data_to'				=> 	$map_transferring_data_to_other_countries,
            'shortcode_transferring_data_to'		=>	$map_transferring_data_to_other_countries_list,
            'map_lpd_transfer_generic'				=>	$map_lpd_transfer_generic,


            'map_last_policy_revision_date'			=>	$last_policy_revision_date,
            'shortcode_last_policy_revision_date'	=>	$last_policy_revision_date_human,
		);

		$config['map_us_sens_cats'] = false;

		foreach( $us_sens['cat'] as $i => $on )
		{
			$config[ 'map_us_sens_c' . $i ] = $on;

			if( $on )
			{
				$config['map_us_sens_cats'] = true;
			}
		}

		foreach( $us_sens['child'] as $name => $on )
		{
			$config[ 'map_us_child_' . $name ] = $on;
		}

		return $config;
	}

	//saved location, lowercase, '' when missing
	private static function getBaseLocationKey()
	{
		return ( isset( self::$site_and_policy_settings['base_location'] ) && is_scalar( self::$site_and_policy_settings['base_location'] ) )
			? strtolower( (string) self::$site_and_policy_settings['base_location'] )
			: '';
	}

	//true when a national law can produce its text
	public static function isNationalLawOpen( $law, $pa )
	{
		return self::isNationalLawOpenAt( $law, $pa, self::getBaseLocationKey() );
	}

	//EEA member states
	public static function getEeaCountryCodes()
	{
		return self::$eea_country_codes;
	}

	//effective value of the step 2 declaration: the confirmed law wins
	public function isStep2DeclarationEffective( $key )
	{
		if( 'us_no_state_law' !== $key || !isset( self::$site_and_policy_settings[ $key ] ) || true !== self::$site_and_policy_settings[ $key ] )
		{
			return false;
		}

		$base = self::getBaseLocationKey();
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		$seat = ( 'us' === $base || ( ( 'unsupported' === $base || $pa ) && self::isUsAreaSelected( self::$site_and_policy_settings ) ) );

		return ( $seat && 0 === count( $this->getUsRegulationsSelected() ) );
	}

	//true when US visitors are among the areas of the given settings, as the Policy Assistant geo cards read them
	public static function isUsAreaSelected( $site_and_policy_settings )
	{
		if( !is_array( $site_and_policy_settings ) )
		{
			return false;
		}

		$base_location = ( isset( $site_and_policy_settings['base_location'] ) && is_scalar( $site_and_policy_settings['base_location'] ) )
			? strtolower( (string) $site_and_policy_settings['base_location'] )
			: '';

		$customer_location = ( isset( $site_and_policy_settings['customer_location'] ) && is_scalar( $site_and_policy_settings['customer_location'] ) )
			? (string) $site_and_policy_settings['customer_location']
			: '';

		if( 'us' === $base_location )
		{
			return true;
		}

		if( 'my_country' === $customer_location )
		{
			return false;
		}

		foreach( self::$availablea_areas as $area )
		{
			if( in_array( $area, array( 'eu', 'gb', 'us', 'ch', 'ca', 'br' ), true ) )
			{
				continue;
			}

			if( isset( $site_and_policy_settings[ 'customer_area_' . $area ] ) && true === $site_and_policy_settings[ 'customer_area_' . $area ] )
			{
				return true;
			}
		}

		return false;
	}

	//stored geo defaults value, false when missing
	public static function getGeoDefaults()
	{
		if( !defined( 'MAP_PLUGIN_GEO_DEFAULTS' ) )
		{
			return false;
		}

		$value = MyAgilePrivacy::get_option( MAP_PLUGIN_GEO_DEFAULTS, false );

		return ( is_string( $value ) && '' !== $value ) ? $value : false;
	}

	//per-region geo overrides as applied: the saved maps with the US entry resolved
	public static function getEffectiveGeoForce( $site_and_policy_settings )
	{
		$out = array(
			'geo_force_block'  => array(),
			'geo_force_optout' => array(),
		);

		if( !is_array( $site_and_policy_settings ) )
		{
			return $out;
		}

		foreach( $out as $key => $empty )
		{
			if( isset( $site_and_policy_settings[ $key ] ) && is_array( $site_and_policy_settings[ $key ] ) )
			{
				$out[ $key ] = $site_and_policy_settings[ $key ];
			}
		}

		if( !array_key_exists( 'us', $out['geo_force_block'] ) && 'keep' === self::getGeoDefaults() )
		{
			$out['geo_force_block']['us'] = true;
		}

		if( !empty( $out['geo_force_optout']['us'] ) && !self::isUsAreaSelected( $site_and_policy_settings ) )
		{
			$out['geo_force_optout']['us'] = false;
		}

		return $out;
	}

	//answer to a yes / no question: 'yes', 'no' or '' when unanswered
	private static function getYesNoAnswer( $key )
	{
		if( isset( self::$site_and_policy_settings[ $key ] ) &&
			( 'yes' === self::$site_and_policy_settings[ $key ] || 'no' === self::$site_and_policy_settings[ $key ] ) )
		{
			return self::$site_and_policy_settings[ $key ];
		}

		return '';
	}

	//address of the request page: an http or https URL, or an empty string
	public static function sanitiseRequestUrl( $value )
	{
		if( !is_string( $value ) )
		{
			return '';
		}

		$url = trim( $value );

		if( '' === $url || strlen( $url ) > 2000 )
		{
			return '';
		}

		// a bare host, with or without a port, gets the secure scheme
		if( !preg_match( '#^[a-z][a-z0-9+.-]*://#i', $url ) && preg_match( '#^[^\s/:?\#@]+\.[^\s/:?\#@]+(:[0-9]{1,5})?([/?\#]|$)#', $url ) )
		{
			$url = 'https://' . $url;
		}

		if( !preg_match( '#^https?://[^\s<>"\'`\\\\]+$#i', $url ) || preg_match( '#^https?://[^/?\#]*[@\[]#i', $url ) )
		{
			return '';
		}

		// square brackets would read as a placeholder in the policy text
		$clean = str_replace( array( '[', ']' ), array( '%5B', '%5D' ), (string) esc_url_raw( $url, array( 'http', 'https' ) ) );

		if( !preg_match( '#^https?://([^/?\#]+)#i', $clean, $m ) )
		{
			return '';
		}

		// a host with a dot (a final dot allowed), every label with a letter or a digit at both ends, an optional numeric port
		$host = preg_replace( '#\.$#', '', (string) preg_replace( '#:[0-9]{1,5}$#', '', $m[1] ) );
		$labels = explode( '.', (string) $host );

		if( count( $labels ) < 2 )
		{
			return '';
		}

		foreach( $labels as $label )
		{
			if( !preg_match( '#^[a-z0-9\x80-\xff]([a-z0-9\x80-\xff_-]*[a-z0-9\x80-\xff])?$#i', $label ) )
			{
				return '';
			}
		}

		return $clean;
	}

	//toll-free number: digits with + ( ) . - and spaces, 10 to 15 digits, or an empty string
	public static function sanitiseTollFree( $value )
	{
		if( !is_string( $value ) )
		{
			return '';
		}

		$number = trim( (string) preg_replace( '/ +/', ' ', $value ) );

		if( strlen( $number ) > 30 || !preg_match( '/^\+?[0-9(][0-9 ().-]*[0-9]$/', $number ) )
		{
			return '';
		}

		$digits = strlen( (string) preg_replace( '/[^0-9]/', '', $number ) );

		return ( $digits >= 10 && $digits <= 15 ) ? $number : '';
	}

	//true when the answers required by the policy assistant for this regulation are given
	public static function isRegulationComplete( $key )
	{
		if( 'ccpa' === $key )
		{
			$sells = self::getYesNoAnswer( 'ccpa_sells' );
			$shares = self::getUsGatedAnswer( 'ccpa_shares' );

			// without an answer the use beyond the permitted purposes counts only behind an open gate
			if( '' === $sells || !self::isUsGatedGiven( 'ccpa_shares' ) ||
				( !self::isUsGatedGiven( 'ccpa_sensitive_beyond' ) && 'yes' !== self::getUsSensitiveUseGate() ) )
			{
				return false;
			}

			return !( ( 'yes' === $sells || 'yes' === $shares ) && '' === self::getYesNoAnswer( 'ccpa_minors16' ) );
		}

		if( 'ctdpa' === $key )
		{
			return ( self::isUsGatedGiven( 'ctdpa_llm_collects' ) &&
					self::isUsGatedGiven( 'ctdpa_llm_uses' ) &&
					self::isUsGatedGiven( 'ctdpa_llm_sells' ) );
		}

		if( in_array( $key, self::$us_sale_regulations, true ) )
		{
			return ( self::isUsGatedGiven( 'tdpsa_sells_sensitive' ) &&
					self::isUsGatedGiven( 'tdpsa_sells_biometric' ) );
		}

		return true;
	}

	//f. for the geo regime injected into the frontend config
	public function getGeoRegime()
	{
		$regime = array(
			'enabled'      => false,
			'sede_strong'  => false,
			'force_optout' => array(),
		);

		if( !( function_exists( 'map_geo_enabled' ) && map_geo_enabled() ) )
		{
			return $regime;
		}

		$regime['enabled'] = true;

		$gdpr_like_list = ( isset( self::$available_countries['gdpr_like_list'] ) && is_array( self::$available_countries['gdpr_like_list'] ) )
			? self::$available_countries['gdpr_like_list']
			: array();

		$base_location = ( isset( self::$site_and_policy_settings['base_location'] ) && is_scalar( self::$site_and_policy_settings['base_location'] ) )
			? strtolower( (string) self::$site_and_policy_settings['base_location'] )
			: '';

		if( '' !== $base_location && in_array( $base_location, $gdpr_like_list, true ) )
		{
			$regime['sede_strong'] = true;
		}

		$geo_force = self::getEffectiveGeoForce( self::$site_and_policy_settings );

		$regime['force_optout'] = $geo_force['geo_force_optout'];

		// Skip when the outcome cannot change.
		if( $regime['sede_strong'] )
		{
			$has_forced_optout = false;
			foreach( $regime['force_optout'] as $optout_flag )
			{
				if( $optout_flag )
				{
					$has_forced_optout = true;
					break;
				}
			}

			// the opt-out tab is shown by country, so the country is needed even when the banner is the same everywhere
			if( !$has_forced_optout && !MyAgilePrivacy::us_tools_on( $this ) )
			{
				$regime['enabled'] = false;
			}

			return $regime;
		}

		$kept = array();
		foreach( $geo_force['geo_force_block'] as $kept_iso => $kept_flag )
		{
			if( true === $kept_flag || 1 === $kept_flag || '1' === $kept_flag || 'true' === $kept_flag )
			{
				$kept[ (string) $kept_iso ] = true;
			}
		}

		// Same outcome expressed with the strong-location flags, so every consumer keeps one rule.
		if( !empty( $kept ) )
		{
			$usa_like = ( isset( self::$available_countries['usa_like'] ) && is_array( self::$available_countries['usa_like'] ) )
				? self::$available_countries['usa_like']
				: array();

			$regime['force_optout'] = array();
			foreach( $usa_like as $usa_iso )
			{
				if( is_string( $usa_iso ) && !isset( $kept[ $usa_iso ] ) )
				{
					$regime['force_optout'][ $usa_iso ] = true;
				}
			}

			$regime['sede_strong'] = true;
		}

		return $regime;
	}

	//true when US visitors get the no-block regime
	public function isUsNoBlockZone()
	{
		$regime = $this->getGeoRegime();

		if( !$regime['enabled'] )
		{
			return false;
		}

		if( !$regime['sede_strong'] )
		{
			return true;
		}

		return !empty( $regime['force_optout']['us'] );
	}

	//true when the opt-out signal prevails in every zone
	public function isGpcStrict()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		return ( $pa && ( $this->hasUsCapability( 'uoom', true ) || MyAgilePrivacy::ccpa_optout_on( $this ) ) );
	}

	public function getFrontendConfig()
	{
		$return_setting = 'opt-in';

		if( isset( self::$site_and_policy_settings['base_location'] ) &&
			is_array( self::$available_countries ) )
		{
			if( isset( self::$available_countries['gdpr_like_list'] ) &&
				in_array( self::$site_and_policy_settings['base_location'], self::$available_countries['gdpr_like_list'] ) )
			{
				$return_setting = 'opt-in';
			}
			elseif( isset( self::$available_countries['usa_like'] ) &&
				in_array( self::$site_and_policy_settings['base_location'], self::$available_countries['usa_like'] ) )
			{
				$return_setting = 'opt-out';
			}
			else
			{
				$return_setting = 'opt-in';
			}
		}

		return $return_setting;
	}

	//true when the CCPA section declares a sale or a sharing of personal information
	public function isCcpaSellShare()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		if( !$pa || !$this->isRegulationSelected( 'ccpa' ) || !self::isRegulationComplete( 'ccpa' ) )
		{
			return false;
		}

		return ( 'yes' === self::getYesNoAnswer( 'ccpa_sells' ) || 'yes' === self::getUsGatedAnswer( 'ccpa_shares' ) );
	}

	//true when sensitive personal information is used beyond the permitted purposes
	public function isCcpaSensitiveBeyond()
	{
		return ( 'yes' === self::getUsGatedAnswer( 'ccpa_sensitive_beyond' ) || $this->isCcpaMinors16Sold() );
	}

	//the same answer for the frontend: true, false, or null when not given
	public function getCcpaSensitiveBeyondAnswer()
	{
		if( $this->isCcpaMinors16Sold() )
		{
			return true;
		}

		$answer = self::getUsGatedAnswer( 'ccpa_sensitive_beyond' );

		if( 'yes' !== $answer && 'no' !== $answer )
		{
			return null;
		}

		return ( 'yes' === $answer );
	}

	//opt-out section the answers declare: 'ca' (California), 'n' (other US states, without the California sale) or ''
	public function getUsSaleVariant()
	{
		if( $this->isCcpaSellShare() )
		{
			return 'ca';
		}

		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );
		$ca_settled = ( !$this->isCaliforniaSelected() || self::isRegulationComplete( 'ccpa' ) );

		return ( $pa && $ca_settled && $this->isUsOtherStatesOptout() ) ? 'n' : '';
	}

	//true when the CCPA answers declare no sale, no sharing and no targeted advertising, and step 4 lists no advertising partners
	public function isGpcNoSaleDeclared()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		if( !$pa || !$this->isCaliforniaSelected() || !self::isRegulationComplete( 'ccpa' ) )
		{
			return false;
		}

		if( 'no' !== self::getYesNoAnswer( 'ccpa_sells' ) || 'no' !== self::getUsGatedAnswer( 'ccpa_shares' ) )
		{
			return false;
		}

		if( !in_array( self::getUsGatedAnswer( 'us_targeted_ads' ), array( 'no', 'not_applicable' ), true ) )
		{
			return false;
		}

		if( 'yes' === self::getUsGatedAnswer( 'tdpsa_sells_sensitive' ) || 'yes' === self::getUsGatedAnswer( 'ctdpa_llm_sells' ) )
		{
			return false;
		}

		$advertising = isset( self::$site_and_policy_settings['site_features_advertising'] ) ? self::$site_and_policy_settings['site_features_advertising'] : false;

		return in_array( $advertising, array( false, 'false', '', 0, '0', null ), true );
	}

	//true when a selected US regulation other than the CCPA ties the browser signal to targeted advertising
	public function isGpcNoSaleAdsWording()
	{
		foreach( $this->getUsRegulationsSelected() as $key => $caps )
		{
			if( 'ccpa' !== $key && isset( $caps['uoom'] ) && true === $caps['uoom'] )
			{
				return true;
			}
		}

		return false;
	}

	//true when the answers offer the right to limit the use of sensitive personal information
	public function isUsLimitDeclared()
	{
		return ( $this->isUsLimitAnswered() || $this->isCcpaMinors16Sold() );
	}

	//true when the answer on sensitive personal information offers the right to limit
	private function isUsLimitAnswered()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		$beyond = self::getUsGatedAnswer( 'ccpa_sensitive_beyond' );

		return ( $pa && $this->isCaliforniaSelected() && self::isRegulationComplete( 'ccpa' ) &&
			( 'yes' === $beyond || ( 'unknown' === $beyond && 'yes' === self::getUsSensitiveUseGate() ) ) );
	}

	//true when the CCPA section declares a sale or a sharing and a "yes" on consumers under 16
	public function isCcpaMinors16Sold()
	{
		return ( $this->isCcpaSellShare() && 'yes' === self::getYesNoAnswer( 'ccpa_minors16' ) );
	}

	//true when the right to limit comes only from consumers under 16 and the confirmed links do not include it yet
	public function isCcpaLimitPending()
	{
		return ( $this->isCcpaMinors16Sold() &&
			!$this->isUsLimitAnswered() &&
			!in_array( 'limit', explode( ',', self::getCcpaOptoutSignature() ), true ) );
	}

	//links the confirmation must cover: the declared ones, without a pending right to limit
	public function getCcpaConfirmableSet()
	{
		$codes = array_diff( explode( ',', $this->getCcpaOptoutSet() ), $this->isCcpaLimitPending() ? array( 'limit' ) : array() );

		return implode( ',', $codes );
	}

	//true when a save keeps a standing confirmation: box untouched, pending right to limit, the other links confirmed and still allowed
	public function keepsCcpaConfirmationOnSave( $ticked, $tick_set, $was_ticked )
	{
		$signature = self::getCcpaOptoutSignature();

		return ( $was_ticked &&
			!$ticked &&
			'' !== $signature &&
			self::readCcpaOptoutSet( $tick_set ) === $signature &&
			$this->isCcpaLimitPending() &&
			self::isCcpaOptoutSetWithin( $this->getCcpaConfirmableSet(), $signature ) &&
			$this->isCcpaOptoutConfirmable() );
	}

	//true when the answers declare a profiling that can be opted out of
	public function isUsProfilingDeclared()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		return ( $pa && 'yes' === self::getYesNoAnswer( 'us_profiling' ) && $this->hasUsCapability( 'prof' ) );
	}

	//true when the answers declare at least one US privacy request tool, with the California answers complete when it is selected
	public function isUsToolDeclared()
	{
		if( $this->isCaliforniaSelected() && !self::isRegulationComplete( 'ccpa' ) )
		{
			return false;
		}

		return ( '' !== $this->getUsSaleVariant() || $this->isUsLimitDeclared() || $this->isUsProfilingDeclared() );
	}

	//true when the owner confirmed the US privacy request tools the answers declare, and the links they name now
	public function isCcpaOptoutConfirmed()
	{
		return ( $this->isUsToolDeclared() &&
			self::isTicked( 'site_features_ccpa_optout_confirmed' ) &&
			self::isCcpaOptoutSetWithin( $this->getCcpaConfirmableSet(), self::getCcpaOptoutSignature() ) );
	}

	//the confirmation box as the policy assistant shows it
	public function isCcpaOptoutBoxChecked()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		return $pa ? $this->isCcpaOptoutConfirmed() : self::isTicked( 'site_features_ccpa_optout_confirmed' );
	}

	//links the confirmation box enables with the current answers: 'dns', 'other', 'choices', 'limit', comma separated
	public function getCcpaOptoutSet()
	{
		if( $this->isCaliforniaSelected() && !self::isRegulationComplete( 'ccpa' ) )
		{
			return '';
		}

		$prof = $this->isUsProfilingDeclared();
		$codes = array();

		if( $this->isCcpaSellShare() )
		{
			$codes[] = 'dns';

			if( $this->isUsOtherStatesOptout() || $prof )
			{
				$codes[] = 'other';
			}
		}
		elseif( 'n' === $this->getUsSaleVariant() || $prof )
		{
			$codes[] = 'choices';
		}

		if( $this->isUsLimitDeclared() )
		{
			$codes[] = 'limit';
		}

		return implode( ',', $codes );
	}

	//saved set of links the owner confirmed, '' when missing or malformed
	public static function getCcpaOptoutSignature()
	{
		return self::readCcpaOptoutSet( isset( self::$site_and_policy_settings['ccpa_optout_confirmed_set'] ) ? self::$site_and_policy_settings['ccpa_optout_confirmed_set'] : '' );
	}

	//a set of link codes in their order, '' when it is not one
	public static function readCcpaOptoutSet( $value )
	{
		return ( is_string( $value ) && '' !== $value && preg_match( '/^(dns,)?(other,)?(choices,)?(limit,)?$/', $value . ',' ) ) ? $value : '';
	}

	//true when a non empty set of links is within a signature
	public static function isCcpaOptoutSetWithin( $set, $signature )
	{
		$set = self::readCcpaOptoutSet( $set );
		$signature = self::readCcpaOptoutSet( $signature );

		if( '' === $set || '' === $signature )
		{
			return false;
		}

		return !array_diff( explode( ',', $set ), explode( ',', $signature ) );
	}

	//false when the answers no longer allow the confirmation to stand
	public function isCcpaOptoutConfirmable()
	{
		$selected = self::getUsRegulationsSelected();
		$sells = self::getYesNoAnswer( 'ccpa_sells' );

		if( isset( $selected['ccpa'] ) && !( 'no' === $sells && 'no' === self::getUsGatedAnswer( 'ccpa_shares' ) ) )
		{
			return true;
		}

		if( isset( $selected['ccpa'] ) && 'no' !== self::getUsGatedAnswer( 'ccpa_sensitive_beyond' ) )
		{
			return true;
		}

		if( $this->isOtherUsSelected() && !( 'no' === $sells && 'no' === self::getUsGatedAnswer( 'us_targeted_ads' ) ) )
		{
			return true;
		}

		return ( $this->hasUsCapability( 'prof' ) && 'no' !== self::getYesNoAnswer( 'us_profiling' ) );
	}

	//per category values for the frontend, null where the answers do not tell
	public function getGppSensitive()
	{
		$answers = $this->getUsSensitiveAnswers();
		$sensitive = $answers['sensitive'];

		$categories = null;

		if( 'no' === $sensitive )
		{
			$categories = array_fill( 0, 16, 0 );
		}
		elseif( 'yes' === $sensitive && in_array( true, $answers['cat'], true ) )
		{
			$categories = array();

			for( $i = 1; $i <= 16; $i++ )
			{
				$categories[] = $answers['cat'][ $i ] ? 1 : 0;
			}
		}

		return array(
			'sensitive'     => $categories,
			'optout_notice' => ( 'no' === $sensitive ) ? 0 : null,
		);
	}

	//notices for the frontend: third parties, California sale, California sharing, targeted advertising, processing, sale elsewhere
	public function getGppNotices()
	{
		$variant = MyAgilePrivacy::us_optout_variant( $this );
		$ca = ( 'ca' === $variant );
		$others = ( 'n' === $variant || ( $ca && $this->isUsOtherStatesOptout() ) );
		$links = ( MyAgilePrivacy::ccpa_other_states_on( $this ) || MyAgilePrivacy::us_choices_on( $this ) );

		$sale = self::getYesNoAnswer( 'ccpa_sells' );
		$share = self::getUsGatedAnswer( 'ccpa_shares' );
		$ads = self::getUsGatedAnswer( 'us_targeted_ads' );
		$parties = $this->isCaliforniaSelected() ? array( $sale, $ads, $share ) : array( $sale, $ads );

		$third = '';

		if( in_array( 'yes', $parties, true ) )
		{
			$third = 'yes';
		}
		elseif( array( 'no' ) === array_values( array_unique( $parties ) ) )
		{
			$third = 'no';
		}

		return array(
			self::getGppNoticeValue( $third, $links ),
			self::getGppNoticeValue( $sale, $ca ),
			self::getGppNoticeValue( $share, $ca ),
			self::getGppNoticeValue( $ads, $others ),
			$links ? 1 : 2,
			self::getGppNoticeValue( $sale, $others ),
		);
	}

	//0 without the activity, 1 with the notice given, 2 otherwise
	private static function getGppNoticeValue( $answer, $given )
	{
		if( 'no' === $answer )
		{
			return 0;
		}

		return $given ? 1 : 2;
	}

	//GPP section of each selected US state law, keyed by state; empty when a value the section needs is missing
	public function getGppUsSections( $region_ready )
	{
		$sections = array();
		$sensitive = $this->getGppSensitive();

		if( true !== $region_ready || null === $sensitive['sensitive'] || null === $this->getGppMinors() )
		{
			return $sections;
		}

		foreach( $this->getUsRegulationsSelected() as $k => $caps )
		{
			$gpp = self::getGppEntry( $k );

			if( null !== $gpp && self::isRegulationComplete( $k ) )
			{
				$sections[ $gpp['state'] ] = $gpp['sid'];
			}
		}

		return $sections;
	}

	//true when a selected US regulation has a GPP section
	public function isGppLawSelected()
	{
		foreach( $this->getUsRegulationsSelected() as $k => $caps )
		{
			if( null !== self::getGppEntry( $k ) )
			{
				return true;
			}
		}

		return false;
	}

	//state and section id of a regulation, null when it has no GPP section
	private static function getGppEntry( $regulation )
	{
		if( is_string( $regulation ) &&
			isset( self::$available_regulations[ $regulation ]['gpp']['state'], self::$available_regulations[ $regulation ]['gpp']['sid'] ) )
		{
			return self::$available_regulations[ $regulation ]['gpp'];
		}

		return null;
	}

	// site types of step 1, in the order of the menu
	const MAP_SITE_TYPES = array( 'brochure', 'ecommerce', 'lead_generation', 'publisher', 'saas', 'membership', 'nonprofit', 'other' );

	/**
	 * Saved site type, or '' when unset or not in the list.
	 */
	public static function getSiteType()
	{
		$value = ( is_array( self::$site_and_policy_settings ) && isset( self::$site_and_policy_settings['site_type'] ) ) ? self::$site_and_policy_settings['site_type'] : '';

		return ( is_string( $value ) && in_array( $value, self::MAP_SITE_TYPES, true ) ) ? $value : '';
	}

	//true when a selected US regulation other than Colorado keeps the refusal given from the banner
	public function usKeepRefusal()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && self::$the_settings['pa'] == 1 );

		if( !$pa )
		{
			return false;
		}

		foreach( $this->getUsRegulationsSelected() as $k => $caps )
		{
			if( 'cpa' !== $k )
			{
				return true;
			}
		}

		return false;
	}

	//true when a national law can produce its text with the given location
	public static function isNationalLawOpenAt( $law, $pa, $base_location )
	{
		$seats = self::MAP_NATIONAL_LAW_SEATS;
		$seat = is_scalar( $base_location ) ? strtolower( (string) $base_location ) : '';

		return ( $pa || ( is_string( $law ) && isset( $seats[ $law ] ) && $seats[ $law ] === $seat ) );
	}

	//true when the regulation cannot produce its text with the given location alone
	public static function isRegulationPaid( $regulation_key, $base_location )
	{
		if( !is_string( $regulation_key ) || !isset( self::$available_regulations[ $regulation_key ] ) || 'gdpr' === $regulation_key )
		{
			return false;
		}

		return !self::isNationalLawOpenAt( $regulation_key, false, $base_location );
	}

	//true when the audience area cannot produce its text with the given location alone
	public static function isAreaPaid( $area, $base_location )
	{
		if( !is_string( $area ) || !in_array( $area, self::$availablea_areas, true ) || 'eu' === $area )
		{
			return false;
		}

		$laws = array_flip( self::MAP_NATIONAL_LAW_SEATS );

		return isset( $laws[ $area ] ) ? !self::isNationalLawOpenAt( $laws[ $area ], false, $base_location ) : true;
	}

	//settings keys of the regulations and areas that cannot produce their text with the given location alone
	public static function getPaidAssistantKeys( $base_location )
	{
		$keys = array();

		foreach( self::$available_regulations as $k => $v )
		{
			if( self::isRegulationPaid( $k, $base_location ) )
			{
				$keys[] = 'regulation_' . $v['regulation'];
			}
		}

		foreach( self::$availablea_areas as $area )
		{
			if( self::isAreaPaid( $area, $base_location ) )
			{
				$keys[] = 'customer_area_' . $area;
			}
		}

		return $keys;
	}

	//selected regulations that cannot produce their text with the current settings
	public function getRegulationsSuspended( $human = true )
	{
		$suspended = array();

		if( isset( self::$the_settings['pa'] ) && is_scalar( self::$the_settings['pa'] ) && MyAgilePrivacy::looseEqualsPhp8( self::$the_settings['pa'], 1 ) )
		{
			return $suspended;
		}

		$base_location = self::getBaseLocationKey();

		foreach( self::$available_regulations as $k => $v )
		{
			if( self::isRegulationPaid( $k, $base_location ) && self::isRegulationSelected( $k ) )
			{
				$suspended[] = $human ? $v['human_name'] : $k;
			}
		}

		return $suspended;
	}

	//true when a selected US regulation keeps precise geolocation off
	public function usGeoBan()
	{
		$pa = ( isset( self::$the_settings['pa'] ) && is_scalar( self::$the_settings['pa'] ) && MyAgilePrivacy::looseEqualsPhp8( self::$the_settings['pa'], 1 ) );

		return ( $pa && $this->hasUsCapability( 'geo_ban', true ) );
	}

	//true when refusals are kept for US visitors in the no-block regime
	public function usNoBlockRefusalKeep()
	{
		return $this->isUsNoBlockZone();
	}

	//published cookies that are not necessary, kept for the request
	private static $not_necessary_cookies_memo = null;

	//forgets the published cookies read earlier in the request
	public static function resetNotNecessaryCookiesMemo()
	{
		self::$not_necessary_cookies_memo = null;
	}

	// industry categories of step 1
	const MAP_SITE_INDUSTRIES = array( 'automotive', 'business_and_industrial_markets', 'finance', 'healthcare', 'technology', 'travel', 'other', 'arts_and_entertainment', 'beauty_and_fitness', 'books_and_literature', 'food_and_drink', 'games', 'hobbies_and_leisure', 'home_and_garden', 'internet_and_telecom', 'law_and_government', 'news', 'online_communities', 'people_and_society', 'pets_and_animals', 'real_estate', 'reference', 'science', 'sports', 'jobs_and_education', 'shopping' );

	/**
	 * Saved industry category, or '' when unset or not in the list.
	 */
	public static function getSiteIndustry()
	{
		$value = ( is_array( self::$site_and_policy_settings ) && isset( self::$site_and_policy_settings['site_industry'] ) ) ? self::$site_and_policy_settings['site_industry'] : '';

		return ( is_string( $value ) && in_array( $value, self::MAP_SITE_INDUSTRIES, true ) ) ? $value : '';
	}

	/**
	 * Translated industry labels, sorted for the menu with "Other" last.
	 */
	public static function siteIndustryLabels()
	{
		$labels = array(
			'automotive'						=> /* translators: Industry categories. The menu is sorted alphabetically in each language, so use short sector names. "Reference" means reference works (dictionaries, encyclopedias). */ _x( 'Automotive', 'industry category', 'MAP_txt' ),
			'business_and_industrial_markets'	=> _x( 'Business and industrial markets', 'industry category', 'MAP_txt' ),
			'finance'							=> _x( 'Finance', 'industry category', 'MAP_txt' ),
			'healthcare'						=> _x( 'Healthcare', 'industry category', 'MAP_txt' ),
			'technology'						=> _x( 'Technology', 'industry category', 'MAP_txt' ),
			'travel'							=> _x( 'Travel', 'industry category', 'MAP_txt' ),
			'arts_and_entertainment'			=> _x( 'Arts and entertainment', 'industry category', 'MAP_txt' ),
			'beauty_and_fitness'				=> _x( 'Beauty and fitness', 'industry category', 'MAP_txt' ),
			'books_and_literature'				=> _x( 'Books and literature', 'industry category', 'MAP_txt' ),
			'food_and_drink'					=> _x( 'Food and drink', 'industry category', 'MAP_txt' ),
			'games'								=> _x( 'Games', 'industry category', 'MAP_txt' ),
			'hobbies_and_leisure'				=> _x( 'Hobbies and leisure', 'industry category', 'MAP_txt' ),
			'home_and_garden'					=> _x( 'Home and garden', 'industry category', 'MAP_txt' ),
			'internet_and_telecom'				=> _x( 'Internet and telecom', 'industry category', 'MAP_txt' ),
			'law_and_government'				=> _x( 'Law and government', 'industry category', 'MAP_txt' ),
			'news'								=> _x( 'News', 'industry category', 'MAP_txt' ),
			'online_communities'				=> _x( 'Online communities', 'industry category', 'MAP_txt' ),
			'people_and_society'				=> _x( 'People and society', 'industry category', 'MAP_txt' ),
			'pets_and_animals'					=> _x( 'Pets and animals', 'industry category', 'MAP_txt' ),
			'real_estate'						=> _x( 'Real estate', 'industry category', 'MAP_txt' ),
			'reference'							=> /* translators: Industry categories. The menu is sorted alphabetically in each language, so use short sector names. "Reference" means reference works (dictionaries, encyclopedias). */ _x( 'Reference', 'industry category', 'MAP_txt' ),
			'science'							=> _x( 'Science', 'industry category', 'MAP_txt' ),
			'sports'							=> _x( 'Sports', 'industry category', 'MAP_txt' ),
			'jobs_and_education'				=> _x( 'Jobs and education', 'industry category', 'MAP_txt' ),
			'shopping'							=> _x( 'Shopping', 'industry category', 'MAP_txt' ),
		);

		uasort( $labels, array( __CLASS__, 'compareIndustryLabels' ) );

		$labels['other'] = _x( 'Other', 'industry category', 'MAP_txt' );

		return $labels;
	}

	//alphabetical order that ignores case and accents
	public static function compareIndustryLabels( $a, $b )
	{
		$fold = function_exists( 'remove_accents' ) ? 'remove_accents' : 'strval';

		return strcmp( strtolower( call_user_func( $fold, $a ) ), strtolower( call_user_func( $fold, $b ) ) );
	}
}