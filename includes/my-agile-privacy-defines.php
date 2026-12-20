<?php
if( !defined( 'ABSPATH' ) ) { exit; }

/**
 * Core definitions
 * *
 * @link       https://www.myagileprivacy.com/
 *
 * @package    MyAgilePrivacy
 * @subpackage MyAgilePrivacy/includes
 */

define( 'MAP_PLUGIN_VERSION', '3.4.2' );
define( 'MAP_PLUGIN_NAME', 'my-agile-privacy' );
define( 'MAP_PLUGIN_SLUG', 'myagileprivacy' );
define( 'MAP_USE_MINIFIED_FILES', true );
define( 'MAP_DEV_MODE', false );
define( 'MAP_SOFTWARE_KEY', 'map_wp' );
define( 'MAP_PLUGIN_TEXTDOMAIN', 'MAP_txt' );
define( 'MAP_PLUGIN_DB_KEY_PREFIX', 'MyAgilePrivacy-' );
define( 'MAP_PLUGIN_SETTINGS_FIELD', MAP_PLUGIN_DB_KEY_PREFIX . '1.0.0' );
define( 'MAP_PLUGIN_JS_DETECTED_FIELDS', MAP_PLUGIN_DB_KEY_PREFIX . '_detected_fields' );
define( 'MAP_DETECTED_KEY_PATTERN', '/^[A-Za-z0-9_.-]{1,64}$/' );
define( 'MAP_DETECTED_KEYS_MAX', 300 );
define( 'MAP_PLUGIN_RCONFIG', MAP_PLUGIN_DB_KEY_PREFIX . '_rconfig' );
define( 'MAP_PLUGIN_L_ALLOWED', MAP_PLUGIN_DB_KEY_PREFIX . '_l_allowed' );
define( 'MAP_PLUGIN_STATS', MAP_PLUGIN_DB_KEY_PREFIX . 'stats' );
define( 'MAP_PLUGIN_DO_SYNC_NOW', MAP_PLUGIN_DB_KEY_PREFIX . 'do_sync_now' );
define( 'MAP_PLUGIN_DO_SYNC_LAST_EXECUTION', MAP_PLUGIN_DB_KEY_PREFIX . 'do_sync_last_execution' );
define( 'MAP_PLUGIN_VALIDATION_TIMESTAMP', MAP_PLUGIN_DB_KEY_PREFIX . 'validation_timestamp' );
define( 'MAP_PLUGIN_DB_VERSION', MAP_PLUGIN_DB_KEY_PREFIX . 'db_version_number' );
define( 'MAP_PLUGIN_DB_VERSION_NUMBER', 3 );
define( 'MAP_PLUGIN_SYNC_LOCK', MAP_PLUGIN_DB_KEY_PREFIX . '_sync_lock' );
define( 'MAP_PLUGIN_SYNC_RESUME', MAP_PLUGIN_DB_KEY_PREFIX . '_sync_resume' );
define( 'MAP_SYNC_LOCK_TRESHOLD', 900 );
define( 'MAP_PLUGIN_INSTALLED_VERSION', MAP_PLUGIN_DB_KEY_PREFIX . '_installed_version' );
define( 'MAP_PLUGIN_US_REFUSAL_ADOPT', MAP_PLUGIN_DB_KEY_PREFIX . '_us_refusal_adopt_before' );
define( 'MAP_PLUGIN_CONSENT_MODE_PREFIX', MAP_PLUGIN_DB_KEY_PREFIX . '_cc_mode_' );
define( 'MAP_PLUGIN_CONSENT_GEN_MAX', MAP_PLUGIN_DB_KEY_PREFIX . '_cc_gen_max' );
define( 'MAP_PLUGIN_CONSENT_UPD_RESET', MAP_PLUGIN_DB_KEY_PREFIX . '_cc_upd_reset' );
define( 'MAP_CONSENT_FIXED_GEN', '1797724800' );
define( 'MAP_MANIFEST_ASSOC', MAP_PLUGIN_DB_KEY_PREFIX . 'manifest' );
define( 'MAP_PLUGIN_COUNTRIES', MAP_PLUGIN_DB_KEY_PREFIX . '_countries' );
define( 'MAP_PLUGIN_LOCALIZED_COUNTRIES', MAP_PLUGIN_DB_KEY_PREFIX . '_localized_countries' );
define( 'MAP_PLUGIN_DATA_CATEGORIES_MAP', MAP_PLUGIN_DB_KEY_PREFIX . '_data_categories_map' );
define( 'MAP_PLUGIN_PIXEL_SEEN', MAP_PLUGIN_DB_KEY_PREFIX . '_pixel_forward_seen' );
define( 'MAP_POST_TYPE_COOKIES', 'my-agile-privacy-c' );
define( 'MAP_POST_TYPE_POLICY', 'my-agile-privacy-p' );
define( 'MAP_PAGE_SLUG', 'my-agile-privacy' );
define( 'MAP_API_ENDPOINT', 'https://auth.myagileprivacy.com/wp_api' );
define( 'MAP_INLINE_SCRIPT_EXTRA_ATTRS', 'data-no-minify="1" data-no-optimize="1" data-no-defer="1" consent-skip-blocker="1" nowprocket data-cfasync="false" data-noptimize="1" data-jetpack-boost="ignore"' );
define( 'MAP_LEGIT_SYNC_TRESHOLD', 10800 );
define( 'MAP_PLUGIN_ACTIVATION_DATE', MAP_PLUGIN_DB_KEY_PREFIX.'-activation_date' );
define( 'MAP_REVIEW_STATUS', MAP_PLUGIN_DB_KEY_PREFIX.'-review_status' );
define( 'MAP_NOTICE_LAST_SHOW_TIME', MAP_PLUGIN_DB_KEY_PREFIX.'-notice_last_show_time' );
define( 'MAP_BYPASS_LICENSE_TRESHOLD', 86400 ); // 1 day: 24 * 60 * 60
define( 'MAP_NOTICE_FIRST_TRESHOLD', 604800 ); // 7 days: 7 * 24 * 60 * 60
define( 'MAP_NOTICE_SECOND_TRESHOLD', 12960000 ); // 5 months: 5 * 30 * 24 * 60 * 60
define( 'MAP_ASSETS_EXCLUSION_PATTERNS', 'plugins/myagileprivacy/' );
define( 'MAP_DB_PATCH_2_DONE', MAP_PLUGIN_DB_KEY_PREFIX.'_patch_2_done' );
define( 'MAP_DB_PATCH_3_DONE', MAP_PLUGIN_DB_KEY_PREFIX.'_patch_3_done' );
define( 'MAP_EXPORT_FORMAT_VERSION', '2.0.0' );
define( 'MAP_SUMMARY_VERSION', '2.10.0' );
define( 'MAP_INTEGRITY_CHECK_VERSION', '2.0.0' );
define( 'MAP_IAB_VENDOR_COUNT', '1759' );
define( 'MAP_EXPIRED_CALLBACK_URL_IT',      'https://www.myagileprivacy.com/it/helpdesk/perche-sul-mio-sito-compare-questa-icona/' );
define( 'MAP_EXPIRED_CALLBACK_URL_DEFAULT', 'https://www.myagileprivacy.com/en/helpdesk/why-is-this-icon-showing-on-my-website/' );
define( 'MAP_PLUGIN_PENDING_NOTICES',        MAP_PLUGIN_DB_KEY_PREFIX . '_pending_notices' );
define( 'MAP_PLUGIN_ADVANCED_INSTALL_ERROR', MAP_PLUGIN_DB_KEY_PREFIX . '_advanced_install_error' );
define( 'MAP_PLUGIN_GEO_RUNTIME',            MAP_PLUGIN_DB_KEY_PREFIX . '_geo_runtime' );
define( 'MAP_PLUGIN_GEO_DEFAULTS',           MAP_PLUGIN_DB_KEY_PREFIX . '_geo_defaults' );
define( 'MAP_PLUGIN_GTM_GATEWAY_DETECTED',   MAP_PLUGIN_DB_KEY_PREFIX . '_gtm_gateway_detected' );
define( 'MAP_PLUGIN_SCAN_RUNTIME',           MAP_PLUGIN_DB_KEY_PREFIX . '_scan_runtime' );
define( 'MAP_PLUGIN_HTML_SCAN_STATE',        MAP_PLUGIN_DB_KEY_PREFIX . '_html_scan_state' );
define( 'MAP_HTML_SCAN_STATE_TTL',           2592000 );
define( 'MAP_PLUGIN_COOKIE_DOMAIN_SEEN',     MAP_PLUGIN_DB_KEY_PREFIX . '_cookie_domain_seen' );
define( 'MAP_PLUGIN_GEO_REGIME_SEEN',        MAP_PLUGIN_DB_KEY_PREFIX . '_geo_regime_seen' );
define( 'MAP_PLUGIN_IAB_VENDOR_COUNT',       MAP_PLUGIN_DB_KEY_PREFIX . '_iab_vendor_count' );
define( 'MAP_PLUGIN_POLICY_REVISION',        MAP_PLUGIN_DB_KEY_PREFIX . '_policy_revision' );
define( 'MAP_PLUGIN_CAPS_REGISTERED',        MAP_PLUGIN_DB_KEY_PREFIX . '_caps_registered' );
define( 'MAP_PLUGIN_STATS_TABLE',            'map_stats_daily' );
define( 'MAP_PLUGIN_STATS_SCHEMA_VERSION',   MAP_PLUGIN_DB_KEY_PREFIX . '_stats_daily_schema' );
define( 'MAP_PLUGIN_STATS_LAST_PRUNE',       MAP_PLUGIN_DB_KEY_PREFIX . '_stats_daily_last_prune' );
define( 'MAP_PLUGIN_STATS_CELL_CEIL',        1000000000000 );
define( 'MAP_PLUGIN_STATS_ROW_CAP',          500000 );
define( 'MAP_PLUGIN_SPLIT_TEST',             MAP_PLUGIN_DB_KEY_PREFIX . '_split_test' );
define( 'MAP_PLUGIN_AB_EVER_APPLIED',        MAP_PLUGIN_DB_KEY_PREFIX . '_ab_ever_applied' );
define( 'MAP_PLUGIN_TRIAL_REQUESTED',        MAP_PLUGIN_DB_KEY_PREFIX . '_trial_requested' );
define( 'MAP_BOT_DETECTION', true );
define( 'MAP_PLUGIN_STATS_MIG',              MAP_PLUGIN_DB_KEY_PREFIX . '_stats_mig' );
define( 'MAP_PLUGIN_TRAFFIC_OUTCOME',        MAP_PLUGIN_DB_KEY_PREFIX . '_traffic_outcome' );
define( 'MAP_PLUGIN_STATS_BOT_SINCE',        MAP_PLUGIN_DB_KEY_PREFIX . '_stats_bot_since' );
define( 'MAP_PLUGIN_ADV_SEEN_VERSION',       MAP_PLUGIN_DB_KEY_PREFIX . '_adv_seen_version' );
define( 'MAP_PLUGIN_OPTOUT_STATE',           MAP_PLUGIN_DB_KEY_PREFIX . '_optout_state' );
define( 'MAP_PLUGIN_CUSTOM_KEYS_FROZEN',     MAP_PLUGIN_DB_KEY_PREFIX . '_custom_keys_frozen' );
define( 'MAP_PLUGIN_CUSTOM_KEYS_LOCK',       MAP_PLUGIN_DB_KEY_PREFIX . '_custom_keys_lock' );
define( 'MAP_CUSTOM_KEY_META',               '_map_consent_key' );
define( 'MAP_CUSTOM_KEYS_FREEZE_HOOK',       'map_freeze_custom_keys' );
define( 'MAP_PLUGIN_US_REFUSAL_ADOPT_LAW',   MAP_PLUGIN_DB_KEY_PREFIX . '_us_refusal_adopt_law' );
define( 'MAP_SITE_MANIFEST',                 MAP_PLUGIN_DB_KEY_PREFIX . 'site_manifest' );
define( 'MAP_SITE_MANIFEST_PENDING',         MAP_PLUGIN_DB_KEY_PREFIX . 'site_manifest_pending' );
define( 'MAP_SITE_MANIFEST_BYPASS_FOR',      MAP_PLUGIN_DB_KEY_PREFIX . 'site_manifest_bypass_for' );
define( 'MAP_SITE_MANIFEST_BYPASS_AT',       MAP_PLUGIN_DB_KEY_PREFIX . 'site_manifest_bypass_at' );
define( 'MAP_SITE_MANIFEST_STATE',           MAP_PLUGIN_DB_KEY_PREFIX . 'site_manifest_state' );
define( 'MAP_SITE_MANIFEST_FORMAT',          1 );
if( !defined( 'MAP_SITE_MANIFEST_MIN_SHIELD' ) )
{
	define( 'MAP_SITE_MANIFEST_MIN_SHIELD', '1.6.6' );
}
if( !defined( 'MAP_SITE_MANIFEST_MIN_IAB' ) )
{
	define( 'MAP_SITE_MANIFEST_MIN_IAB', '1.2.11' );
}
if( !defined( 'MAP_SITE_MANIFEST_MIN_LOADER' ) )
{
	define( 'MAP_SITE_MANIFEST_MIN_LOADER', '1.0.8' );
}
if( !defined( 'MAP_SHIELD_RELEASE' ) )
{
	define( 'MAP_SHIELD_RELEASE', '1.7.0' );
}
if( !defined( 'MAP_IAB_RELEASE' ) )
{
	define( 'MAP_IAB_RELEASE', '1.2.14' );
}
if( !defined( 'MAP_LOADER_RELEASE' ) )
{
	define( 'MAP_LOADER_RELEASE', '1.0.8' );
}
$map_tunables = array(
	'MAP_PLUGIN_JS_ERROR_TEXT_MAX' => 255,
	'MAP_RATE_ALLOWANCE'           => 500,
	'MAP_RATE_EDGE_FACTOR'         => 10,
	'MAP_RATE_SLOTS'               => 8192,
	'MAP_OPTOUT_REFUSAL_DAILY_CAP' => 20000,
);
foreach( $map_tunables as $map_tunable_name => $map_tunable_value )
{
	if( !defined( $map_tunable_name ) )
	{
		define( $map_tunable_name, $map_tunable_value );
	}
}
unset( $map_tunables, $map_tunable_name, $map_tunable_value );
define( 'MAP_CONSENT_AUTO_ON', true );
define( 'MAP_CONSENT_BRAKE_KEY', 'consent_single_brake' );
define( 'MAP_PLUGIN_CONSENT_BRAKE', MAP_PLUGIN_DB_KEY_PREFIX . '_cc_brake' );
define( 'MAP_PLUGIN_CONSENT_BRAKE_SEEN', MAP_PLUGIN_DB_KEY_PREFIX . '_consent_brake_seen' );
define( 'MAP_PLUGIN_CONSENT_BYPASS', MAP_PLUGIN_DB_KEY_PREFIX . '_consent_bypass' );
