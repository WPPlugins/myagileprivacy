<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}


/**
 * My Agile Privacy core renderer.
 *
 *
 * @package    MyAgilePrivacy
 * @subpackage MyAgilePrivacy/includes
 * @author     https://www.myagileprivacy.com/
 */

/**
 * Renderer class for the My Agile Privacy notification banner and cookie settings modal.
 */
if( !class_exists( 'MyAgilePrivacyBannerRenderer' ) )
{
	final class MyAgilePrivacyBannerRenderer
	{
		/** @var array */
		private $the_settings;

		/** @var array */
		private $rconfig;

		/** @var array */
		private $the_translations;

		/** @var string */
		private $current_lang;

		/** @var bool */
		private $is_polylang_enabled;

		/** @var bool */
		private $is_wpml_enabled;

		/** @var array|null */
		private $clarity_consent_mode_consents;

		/** @var array|null */
		private $microsoft_consent_mode_consents;

		/** @var array|null */
		private $consent_mode_consents;

		/** @var MyAgilePrivacyFrontend */
		private $frontend;

		/**
		 * Lazy-loaded cache for cookie categories data.
		 *
		 * @var array|null
		 */
		private $cookies_categories_data = null;

		/** @var array|null */
		private $default_texts = null;

		/** @var array|false|null */
		private $gpc_mark_data = null;

		/**
		 * @param array                  $the_settings
		 * @param array                  $rconfig
		 * @param array                  $the_translations
		 * @param string                 $current_lang
		 * @param bool                   $is_polylang_enabled
		 * @param bool                   $is_wpml_enabled
		 * @param array|null             $clarity_consent_mode_consents
		 * @param array|null             $microsoft_consent_mode_consents
		 * @param array|null             $consent_mode_consents
		 * @param MyAgilePrivacyFrontend $frontend
		 */
		public function __construct(
			$the_settings,
			$rconfig,
			$the_translations,
			$current_lang,
			$is_polylang_enabled,
			$is_wpml_enabled,
			$clarity_consent_mode_consents,
			$microsoft_consent_mode_consents,
			$consent_mode_consents,
			$frontend
		)
		{
			$this->the_settings                    = $the_settings;
			$this->rconfig                         = $rconfig;
			$this->the_translations                = $the_translations;
			$this->current_lang                    = $current_lang;
			$this->is_polylang_enabled             = $is_polylang_enabled;
			$this->is_wpml_enabled                 = $is_wpml_enabled;
			$this->clarity_consent_mode_consents   = $clarity_consent_mode_consents;
			$this->microsoft_consent_mode_consents = $microsoft_consent_mode_consents;
			$this->consent_mode_consents           = $consent_mode_consents;
			$this->frontend                        = $frontend;
		}

		/**
		 * Returns the full HTML output for the banner and modal.
		 *
		 * @return string
		 */
		public function render()
		{
			$html  = '<!-- Consent Management Platform and Privacy Management by My Agile Privacy® | www.myagileprivacy.com -->'.PHP_EOL;
			$html .= '<!--googleoff: all-->'.PHP_EOL;
			$html .= $this->render_banner();
			$html .= $this->render_blocked_content_notification();
			$html .= $this->render_modal();
			$html .= $this->render_hidden_banner_help();
			$html .= $this->render_custom_css();
			$html .= '<!--googleon: all-->'.PHP_EOL;

			return $html;
		}

		/**
		 * Returns (and caches) the cookie categories data.
		 *
		 * @return array
		 */
		private function get_cookies_categories_data()
		{
			if( $this->cookies_categories_data === null )
			{
				$this->cookies_categories_data = $this->frontend->get_cookie_categories_description( 'publish' );
			}

			return $this->cookies_categories_data;
		}

		/**
		 * Returns true if the cookie list for the second layer contains zero items.
		 *
		 * @return bool
		 */
		private function has_no_cookies()
		{
			$cookies_categories_data = $this->get_cookies_categories_data();

			foreach( $cookies_categories_data as $v )
			{
				foreach( $v as $value )
				{
					// At least one item found - not empty.
					return false;
				}
			}

			return true;
		}

		/**
		 * Returns the computed style variables used across multiple render methods.
		 *
		 * @return array
		 */
		private function get_style_vars()
		{
		    $s = $this->the_settings;
		    $color_style         = ( $s['text'] != '' ) ? 'color:'.$s['text'].' !important' : '';
		    $background_style    = $s['background'] != '' ? 'background-color:'.$s['background'] : '';
		    $border_radius_style = 'border-radius:'.$s['elements_border_radius'].'px';

		    $text_size_val       = (int) $s['text_size'];
		    $text_lineheight_val = (int) $s['text_lineheight'];

			$text_size       = '--map-text-size:'.$text_size_val.'px; font-size:var(--map-text-size)';
			$text_lineheight = '--map-text-lh:'.$text_lineheight_val.'px; line-height:var(--map-text-lh)';

		    return array(
		        'color_style'                           => $color_style,
		        'background_style'                      => $background_style,
		        'border_radius_style'                   => $border_radius_style,
		        'text_size'                             => $text_size,
		        'text_lineheight'                       => $text_lineheight,
		        'composed_style'                        => implode( ';', array( $color_style, $background_style, $border_radius_style, $text_size, $text_lineheight ) ),
		        'composed_style_paragraph_first_layer'  => implode( ';', array( $text_size, $text_lineheight, $color_style ) ),
		        'composed_style_paragraph_second_layer' => implode( ';', array( $text_size, $text_lineheight ) ),
		        'notification_bar_composed_style'       => implode( ';', array( $color_style, $background_style, $border_radius_style ) ),
		    );
		}

		/**
		 * Returns the computed position and size CSS classes for the banner.
		 *
		 * @return array
		 */
		private function get_position_vars()
		{
			$s = $this->the_settings;

			$iab_tcf_context = $this->is_iab_tcf_context();
			$no_cookies = $this->has_no_cookies();

			$cookie_banner_vertical_position   = $s['cookie_banner_vertical_position'];
			$cookie_banner_horizontal_position = $s['cookie_banner_horizontal_position'];

			$with_no_cookies_class = ( $no_cookies && !$iab_tcf_context ) ? 'mapNoCookies' : '';
			$with_css_effects_class = ( $s['with_css_effects'] == true ) ? 'withEffects' : '';
			$map_shadow_class       = in_array( $s['cookie_banner_shadow'], array( 'map-shadow-soft', 'map-shadow-hard' ), true ) ? $s['cookie_banner_shadow'] : '';
			$floating_banner        = ( $s['floating_banner'] == false ) ? '' : 'map_floating_banner';
			$animation_class        = 'map_animation_'.$s['cookie_banner_animation'];

			$new_position = null;
			$new_size     = 'mapSizeBoxed';

			if( $cookie_banner_vertical_position )
			{
				switch( $s['cookie_banner_size'] )
				{
					case 'sizeWideBranded':
						$new_size = 'mapSizeWideBranded';
						$cookie_banner_horizontal_position = 'Center';
						break;
					case 'sizeWide':
						$new_size = 'mapSizeWide';
						$cookie_banner_horizontal_position = 'Center';
						break;
					case 'sizeBig':
						$new_size = 'mapSizeBig mapSizeBoxed';
						break;
					case 'sizeBoxed':
						$new_size = 'mapSizeBoxed';
						break;
					default:
						$new_size = 'mapSizeBoxed';
				}

				$new_position = 'mapPosition'.$cookie_banner_vertical_position.$cookie_banner_horizontal_position;
			}

			if( !$new_position )
			{
				$new_position = $s['is_bottom'] ? 'mapPositionBottomCenter' : 'mapPositionTopCenter';
				$new_size     = 'mapSizeBoxed';
			}

			if( !( isset( $s['pa'] ) && $s['pa'] ) ||
				( isset( $this->rconfig['expired_60_days'] ) && $this->rconfig['expired_60_days'] )
			)
			{
				$new_size = 'mapSizeWideBranded';
			}

			$composed_class = implode( ' ', array( $with_no_cookies_class, $new_position, $new_size, $floating_banner, $with_css_effects_class, $animation_class, $map_shadow_class ) );

			if( !$new_position )
			{
				$position_class_alt = ( $s['is_bottom'] == false ) ? 'isBottom' : 'isTop';
			}
			else
			{
				$position_class_alt = ( $cookie_banner_vertical_position == 'Top' ) ? 'isBottom' : 'isTop';
			}

			return array(
				'new_position'                    => $new_position,
				'new_size'                        => $new_size,
				'composed_class'                  => $composed_class,
				'position_class_alt'              => $position_class_alt,
				'with_css_effects_class'          => $with_css_effects_class,
				'map_shadow_class'                => $map_shadow_class,
				'cookie_banner_vertical_position' => $cookie_banner_vertical_position,
			);
		}

		/**
		 * Returns whether the IAB TCF context is active.
		 *
		 * @return bool
		 */
		private function is_iab_tcf_context()
		{
			return (
				$this->rconfig &&
				isset( $this->rconfig['allow_iab'] ) &&
				$this->rconfig['allow_iab'] == 1 &&
				$this->the_settings['enable_iab_tcf']
			);
		}

		/**
		 * Returns the resolved cookie policy URL, taking WPML and Polylang into account.
		 *
		 * @return string|null
		 */
		private function get_cookie_policy_url()
		{
			$s = $this->the_settings;

			$is_url = isset( $s['is_cookie_policy_url'] )   ? $s['is_cookie_policy_url']   : null;
			$url    = isset( $s['cookie_policy_url'] )       ? $s['cookie_policy_url']       : null;
			$page   = isset( $s['cookie_policy_page'] )      ? $s['cookie_policy_page']      : null;

			if( $is_url && $url ) return $url;

			if( !$is_url && $page )
			{
				if( $this->is_wpml_enabled )    return MyAgilePrivacy::get_published_page_url( icl_object_id( $page, 'page', true ) );
				if( $this->is_polylang_enabled ) return MyAgilePrivacy::get_published_page_url( pll_get_post( $page ) );
				return MyAgilePrivacy::get_published_page_url( $page );
			}

			return null;
		}

		/**
		 * Returns the resolved personal data policy URL, taking WPML and Polylang into account.
		 *
		 * @return string|null
		 */
		private function get_personal_data_policy_url()
		{
			$s = $this->the_settings;

			$is_url = isset( $s['is_personal_data_policy_url'] ) ? $s['is_personal_data_policy_url'] : null;
			$url    = isset( $s['personal_data_policy_url'] )    ? $s['personal_data_policy_url']    : null;
			$page   = isset( $s['personal_data_policy_page'] )   ? $s['personal_data_policy_page']   : null;

			if( $is_url && $url ) return $url;

			if( !$is_url && $page )
			{
				if( $this->is_wpml_enabled )    return MyAgilePrivacy::get_published_page_url( icl_object_id( $page, 'page', true ) );
				if( $this->is_polylang_enabled ) return MyAgilePrivacy::get_published_page_url( pll_get_post( $page ) );
				return MyAgilePrivacy::get_published_page_url( $page );
			}

			return null;
		}

		/**
		 * Returns the branded content HTML block, or empty string if not applicable.
		 *
		 * @param string $new_size
		 * @return string
		 */
		private function render_branded_content( $new_size )
		{
			if( $new_size == 'mapSizeWideBranded' ||
				!( isset( $this->the_settings['pa'] ) && $this->the_settings['pa'] ) ||
				( isset( $this->rconfig['expired_60_days'] ) && $this->rconfig['expired_60_days'] )
			)
			{
				if( isset( $this->rconfig['expired_60_days'] ) && $this->rconfig['expired_60_days'] )
				{
					$the_url = '#';

					if( defined( 'MAP_EXPIRED_CALLBACK_URL_DEFAULT' ) )
					{
						$the_url = MyAgilePrivacy::get_expired_callback_url( $this->current_lang );
					}

					return
						'<div class="map_branded-box">'.
							'<a href="'.esc_url( $the_url ).'" target="blank">'.
								'<img width="80" src="'.esc_attr( plugin_dir_url( __DIR__ ) ).'frontend/img/warning_triangle.png" alt="'.esc_attr( __( 'Some features of My Agile Privacy® are currently unavailable. Please check your license to restore full functionality.', 'MAP_txt' ) ).'">'.
							'</a>'.
						'</div>';
				}
				else
				{
					return $this->render_custom_image( $new_size,
						'<div class="map_branded-box">'.
							'<img src="'.esc_attr( plugin_dir_url( __DIR__ ) ).'frontend/img/map_logo_branded.svg" width="300" height="141" alt="Privacy and Consent by My Agile Privacy®">'.
						'</div>' );
				}
			}

			return '';
		}

		/**
		 * Returns the button shortcode string based on the configured button order.
		 *
		 * @return string
		 */
		private function get_button_shortcode_string()
		{
			$default = '[myagileprivacy_cookie_accept][myagileprivacy_cookie_reject][myagileprivacy_cookie_customize]';
			$order   = $this->the_settings['layer_1_button_order'];
			$enums   = MyAgilePrivacy::get_banner_variant_enums();

			if( !is_string( $order ) || !in_array( $order, $enums['layer_1_button_order'], true ) )
			{
				return $default;
			}

			$parts   = explode( '_', $order );

			if( count( $parts ) == 3 )
			{
				$result = '';
				foreach( $parts as $part )
				{
					$result .= '[myagileprivacy_cookie_'.$part.']';
				}
				return $result;
			}

			return $default;
		}

		/**
		 * Returns the notification message HTML, applying paragraph split if applicable.
		 *
		 * @param bool   $iab_tcf_context
		 * @param string $composed_style_paragraph_first_layer
		 * @param string $iab_extra_class
		 * @param string $cookie_policy_html_inside_popup
		 * @param string $personal_data_policy_html_inside_popup
		 * @param string $button_shortcode_string
		 * @return string
		 */
		private function render_notify_message(
			$iab_tcf_context,
			$composed_style_paragraph_first_layer,
			$iab_extra_class,
			$cookie_policy_html_inside_popup,
			$personal_data_policy_html_inside_popup,
			$button_shortcode_string
		)
		{
			$lang = $this->current_lang;
			$t    = $this->the_translations[ $lang ];
			$s    = $this->the_settings;

			$no_cookies = $this->has_no_cookies();

			$allowed_paragraph_split         = false;
			$map_notification_container_flex = '';

			if( $iab_tcf_context )
			{
			    $notify_message_text = $t['notify_message_v2'];
			}
			elseif( $no_cookies )
			{
			    $notify_message_text             = $t['notify_message_nocookie'];
			    $allowed_paragraph_split         = true;
			    $map_notification_container_flex = 'map_flex';
			}
			else
			{
			    $notify_message_text = $t['notify_message_v2'];

			    if( $t['notify_message_v2'] == $t['notify_message_v2_short'] )
			    {
			        $allowed_paragraph_split         = true;
			        $map_notification_container_flex = 'map_flex';
			    }
			}

			if( !$iab_tcf_context &&
				isset( $s['enable_cmode_v2'] ) && $s['enable_cmode_v2'] &&
				!( isset( $s['bypass_cmode_enable'] ) && $s['bypass_cmode_enable'] ) &&
				!empty( $t['cmode_v2_first_layer_notice'] )
			)
			{
				$notify_message_text .= ' ' . $t['cmode_v2_first_layer_notice'];
			}

			$notify_message = do_shortcode( stripslashes( esc_html( $notify_message_text.'[myagileprivacy_extra_info]' ) ) );

			if( $allowed_paragraph_split )
			{
				$paragraphs = preg_split( '/\.(?!\d)/', $notify_message );
				$paragraphs = array_map( 'trim', $paragraphs );
				$paragraphs = array_filter( $paragraphs );

				if( count( $paragraphs ) > 1 )
				{
					$notify_message = '';
					foreach( $paragraphs as $paragraph )
					{
						if( $paragraph && $paragraph != '' )
						{
							$notify_message .= '<p class="map_p_splitted" style="'.esc_attr( $composed_style_paragraph_first_layer ).'">'.$paragraph.'.&nbsp;</p>';
						}
					}
				}
			}

			$first_layer_extra_text = '';

			$cookie_policy_first_layer_check = ( $cookie_policy_html_inside_popup &&
				isset( $s['add_cookie_policy_to_first_layer'] ) &&
				$s['add_cookie_policy_to_first_layer'] );

			$personal_data_policy_first_layer_check = ( $personal_data_policy_html_inside_popup &&
				isset( $s['add_personal_policy_to_first_layer'] ) &&
				$s['add_personal_policy_to_first_layer'] );

			if( $cookie_policy_first_layer_check || $personal_data_policy_first_layer_check )
			{
				$first_layer_extra_text = '<div class="map-modal-cookie-policy-link">';

				if( $cookie_policy_first_layer_check )
				{
					$first_layer_extra_text .= wp_kses( $cookie_policy_html_inside_popup, MyAgilePrivacy::allowed_html_tags() );
				}

				if( $personal_data_policy_first_layer_check )
				{
					$first_layer_extra_text .= wp_kses( $personal_data_policy_html_inside_popup, MyAgilePrivacy::allowed_html_tags() );
				}

				$first_layer_extra_text .= '</div>';
			}

			$map_notification_container_extra_class = implode( ' ', array( $iab_extra_class, $map_notification_container_flex ) );

			return do_shortcode(
				'<div class="map-area-container">'.
					'<div data-nosnippet class="map_notification-message '.esc_attr( $map_notification_container_extra_class ).'">'.
						$notify_message.$first_layer_extra_text.
					'</div>'.
					'<div class="map_notification_container '.esc_attr( $iab_extra_class ).'">'.
						esc_attr( $button_shortcode_string ).
					'</div>'.
				'</div>'
			);
		}

		/**
		 * Returns the full first-layer banner HTML.
		 *
		 * @return string
		 */
		private function render_banner()
		{
			$s    = $this->the_settings;
			$lang = $this->current_lang;
			$t    = $this->the_translations[ $lang ];

			$style_vars    = $this->get_style_vars();
			$position_vars = $this->get_position_vars();

			$iab_tcf_context = $this->is_iab_tcf_context();
			$iab_extra_class = $iab_tcf_context ? 'map-iab-context' : '';

			$cookie_policy_url        = $this->get_cookie_policy_url();
			$personal_data_policy_url = $this->get_personal_data_policy_url();

			$cookie_policy_html_inside_popup        = '';
			$personal_data_policy_html_inside_popup = '';
			$cookie_policy_html_inside_banner       = '';

			if( $cookie_policy_url )
			{
				$cookie_policy_html_inside_popup = '<a target="blank" href="'.esc_url( $cookie_policy_url ).'" tabindex="0" aria-label="'.esc_attr( $t['view_the_cookie_policy'] ).'">'.esc_html( $t['view_the_cookie_policy'] ).'</a>';
			}

			if( $personal_data_policy_url )
			{
				$personal_data_policy_html_inside_popup = '<a target="blank" href="'.esc_url( $personal_data_policy_url ).'" tabindex="0" aria-label="'.esc_attr( $t['view_the_personal_data_policy'] ).'">'.esc_html( $t['view_the_personal_data_policy'] ).'</a>';
			}

			if( isset( $s['cookie_policy_link'] ) && $s['cookie_policy_link'] && $cookie_policy_url )
			{
				$cookie_policy_html_inside_banner = $cookie_policy_html_inside_popup;
			}

			$spacing_text = ( isset( $s['cookie_policy_link'] ) && $s['cookie_policy_link'] && $cookie_policy_html_inside_banner ) ? ' / ' : '';

			$_s_bg_color            = ( preg_match( '/^#[0-9a-fA-F]{3,6}$/', $s['heading_background_color'] ) ) ? $s['heading_background_color'] : '';
			$_s_txt_color           = ( preg_match( '/^#[0-9a-fA-F]{3,6}$/', $s['heading_text_color'] ) )        ? $s['heading_text_color']        : '';
			$map_heading_style      = 'background-color:'.$_s_bg_color.'; color: '.$_s_txt_color.';';
			$map_heading_class      = ( $s['title_is_on'] == true ) ? '' : 'map_displayNone';
			$_s_text_color          = ( is_string( $s['text'] ) && preg_match( '/^#[0-9a-fA-F]{3,6}$/', $s['text'] ) ) ? $s['text'] : '';
			$map_close_color        = ( $s['title_is_on'] == true ) ? $_s_txt_color : $_s_text_color;
			$map_close_button_style = '';

			if( $map_close_color != '' )
			{
				$map_close_button_style = 'color: '.$map_close_color.'!important; color: var(--map-close-color)!important; --map-close-color: '.$map_close_color.';';

				if( $_s_text_color != '' )
				{
					$map_close_button_style .= ' --map-close-color-notitle: '.$_s_text_color.';';
				}
			}
			$notify_logo_color      = ( $s['heading_background_color'] == '#ffffff' ) ? '#F93F00' : $_s_bg_color;
			$banner_logo_color      = $_s_txt_color;
			$banner_title           = esc_html( $t['banner_title'] );

			$notify_message = $this->render_notify_message(
				$iab_tcf_context,
				$style_vars['composed_style_paragraph_first_layer'],
				$iab_extra_class,
				$cookie_policy_html_inside_popup,
				$personal_data_policy_html_inside_popup,
				$this->get_button_shortcode_string()
			);

			$notify_title =
				'<div class="map_notify_title '.esc_attr( $map_heading_class ).'" style="'.esc_attr( $map_heading_style ).';">'.
					( $banner_title != '' ? esc_html( $banner_title ) : '<div class="banner-title-logo" style="background:'.esc_attr( $banner_logo_color ).';"></div> My Agile Privacy®' ).
				'</div>';

			$notify_close_button =
				'<div class="map-closebutton-right">'.
					'<a tabindex="0" role="button" class="map-button map-reject-button" data-map_action="reject" aria-label="'.esc_attr( $t['close'] ).'" style="'.esc_attr( $map_close_button_style ).'">&#x2715;</a>'.
				'</div>';

			$html =
				'<div'.
					' role="dialog"'.
					' aria-label="My Agile Privacy®"'.
					' tabindex="0"'.
					' id="my-agile-privacy-notification-area"'.
					' class="'.esc_attr( $position_vars['composed_class'] ).' mapButtonsAside mapTitleCollapsible"'.
					' data-nosnippet="true"'.
					' style="'.esc_attr( $style_vars['composed_style'].';--map-radius:'.MyAgilePrivacy::intvalPhp8( $s['elements_border_radius'] ).'px' ).'"'.
					' data-animation="'.esc_attr( $s['cookie_banner_animation'] ).'"'.
					' data-wg-notranslate '.
					'>'.
					$notify_title.
					$notify_close_button.
					'<div id="my-agile-privacy-notification-content">'.
						$this->render_branded_content( $position_vars['new_size'] ).
						$notify_message.
					'</div>'.
				'</div>';

			$html .= $this->render_show_again_widget(
				$notify_logo_color,
				$cookie_policy_html_inside_banner,
				$spacing_text,
				$style_vars['border_radius_style']
			);

			return $html;
		}

		/**
		 * Returns the "show again" consent widget HTML.
		 *
		 * @param string $notify_logo_color
		 * @param string $cookie_policy_html_inside_banner
		 * @param string $spacing_text
		 * @param string $border_radius_style
		 * @return string
		 */
		private function render_show_again_widget( $notify_logo_color, $cookie_policy_html_inside_banner, $spacing_text, $border_radius_style )
		{
			$s    = $this->the_settings;
			$lang = $this->current_lang;

			$consent_widget_style       = isset( $s['consent_widget_style'] ) ? $s['consent_widget_style'] : 'text_and_logo';
			$disable_logo               = $s['disable_logo'];
			$showagain_tab              = $s['showagain_tab'];
			$notify_position_horizontal = $s['notify_position_horizontal'];

			$show_again            = esc_html( $this->the_translations[ $lang ]['manage_consent'] );
			$showagain_div_classes = 'map_displayNone';
			$the_empty_href        = '#';

			if( $disable_logo )                         $showagain_div_classes .= ' nologo';
			if( $consent_widget_style === 'logo_only' ) $showagain_div_classes .= ' notext';
			if( $consent_widget_style === 'text_only' ) $showagain_div_classes .= ' nologo';
			if( $showagain_tab == 0 )                   $showagain_div_classes .= ' disactive';
			if( $s['with_css_effects'] == true )        $showagain_div_classes .= ' withEffects';

			switch( $notify_position_horizontal )
			{
				case 'left':   $showagain_div_classes .= ' left_position';   break;
				case 'center': $showagain_div_classes .= ' center_position'; break;
				case 'right':  $showagain_div_classes .= ' right_position';  break;
			}

			$widget_inner_html = '';

			if( $consent_widget_style === 'logo_only' )
			{
				$widget_inner_html = '<button class="map_logo_container map_logo_only showConsent" tabindex="0" role="button" style="background-color:'.esc_attr( $notify_logo_color ).';" aria-label="'.wp_kses( $show_again, MyAgilePrivacy::allowed_html_tags() ).'"></button>';
			}
			elseif( $consent_widget_style === 'text_only' )
			{
				$widget_inner_html = '<a tabindex="0" role="button" class="showConsent" href="'.$the_empty_href.'" data-nosnippet>'.wp_kses( $show_again, MyAgilePrivacy::allowed_html_tags() ).'</a>'.$spacing_text.$cookie_policy_html_inside_banner;
			}
			else
			{
				$widget_inner_html = '<div class="map_logo_container" style="background-color:'.esc_attr( $notify_logo_color ).';"></div><a tabindex="0" role="button" class="showConsent" href="'.$the_empty_href.'" data-nosnippet>'.wp_kses( $show_again, MyAgilePrivacy::allowed_html_tags() ).'</a>'.$spacing_text.$cookie_policy_html_inside_banner;
			}

			return
				'<div data-nosnippet class="'.esc_attr( $showagain_div_classes ).'" id="'.esc_attr( $s['showagain_div_id'] ).'" style="'.esc_attr( $border_radius_style ).'">'.
					$widget_inner_html.
				'</div>'.
				$this->render_gpc_mark( $notify_logo_color );
		}

		/**
		 * Texts of the browser signal mark, all from one language: the current one, else English; null when one is missing.
		 *
		 * @param array $keys name => lang-helper key
		 * @return array|null
		 */
		private function gpc_mark_texts( $keys )
		{
			if( null === $this->default_texts )
			{
				$this->default_texts = MyAgilePrivacyLangHelper::getDefaultText();
			}

			foreach( array( $this->current_lang, 'en_US' ) as $code )
			{
				$out = array();

				foreach( $keys as $name => $key )
				{
					$text = ( is_string( $code ) && isset( $this->default_texts[ $code ][ $key ] ) && is_string( $this->default_texts[ $code ][ $key ] ) ) ? $this->ccpa_text_ready( $this->default_texts[ $code ][ $key ] ) : '';

					if( '' === $text )
					{
						$out = null;
						break;
					}

					$out[ $name ] = $text;
				}

				if( null !== $out )
				{
					return $out;
				}
			}

			return null;
		}

		/**
		 * Data of the browser signal mark, false when the mark is not printed.
		 *
		 * @return array|false
		 */
		private function gpc_mark_data()
		{
			if( null !== $this->gpc_mark_data )
			{
				return $this->gpc_mark_data;
			}

			$this->gpc_mark_data = false;

			$s = $this->the_settings;

			if( !( isset( $s['pa'] ) && $s['pa'] == 1 ) )
			{
				return false;
			}

			$full    = $this->ccpa_text( 'optout_honored' );
			$honored = $this->gpc_mark_texts( array( 'short' => 'gpc_mark', 'label' => 'gpc_mark_label' ) );

			if( '' === $full || null === $honored )
			{
				return false;
			}

			$honored['full'] = $full;

			$helper   = new MyAgilePrivacyRegulationHelper();
			$variant  = MyAgilePrivacy::gpc_mark_variant( $helper );
			$detected = null;

			if( 'detected' === $variant )
			{
				$detected = $helper->isGpcNoSaleAdsWording() ?
					$this->gpc_mark_texts( array( 'full' => 'gpc_detected_ads', 'short' => 'gpc_detected_mark', 'label' => 'gpc_detected_ads_label' ) ) :
					$this->gpc_mark_texts( array( 'full' => 'gpc_detected', 'short' => 'gpc_detected_mark', 'label' => 'gpc_detected_label' ) );

				if( null === $detected )
				{
					$variant = 'honored';
				}
			}

			$choices = $this->gpc_mark_texts( array( 'short' => 'gpc_mark_choices', 'label' => 'gpc_mark_choices_label', 'status' => 'gpc_choices_status' ) );

			$this->gpc_mark_data = array(
				'variant'  => $variant,
				'honored'  => $honored,
				'detected' => $detected,
				'choices'  => $choices,
			);

			return $this->gpc_mark_data;
		}

		/**
		 * Returns the browser signal mark next to the consent widget and its status region, '' when it is not printed.
		 *
		 * @param string $notify_logo_color
		 * @return string
		 */
		private function render_gpc_mark( $notify_logo_color )
		{
			$gpc = $this->gpc_mark_data();

			if( !$gpc )
			{
				return '';
			}

			$s     = $this->the_settings;
			$shown = ( 'detected' === $gpc['variant'] ) ? $gpc['detected'] : $gpc['honored'];
			$class = 'map-gpc-pill';

			switch( $s['notify_position_horizontal'] )
			{
				case 'left':   $class .= ' left_position';   break;
				case 'center': $class .= ' center_position'; break;
				case 'right':  $class .= ' right_position';  break;
			}

			$radius = isset( $s['elements_border_radius'] ) && is_scalar( $s['elements_border_radius'] ) ? max( 0, min( 99, MyAgilePrivacy::intvalPhp8( $s['elements_border_radius'] ) ) ) : 15;

			$attrs = array(
				'data-map-accent'        => MyAgilePrivacy::gpc_mark_accent( $notify_logo_color ),
				'data-map-radius'        => (string) $radius,
				'data-map-variant'       => $gpc['variant'],
				'data-map-honored-full'  => $gpc['honored']['full'],
				'data-map-honored-short' => $gpc['honored']['short'],
				'data-map-honored-label' => $gpc['honored']['label'],
			);

			if( is_array( $gpc['detected'] ) )
			{
				$attrs['data-map-detected-full']  = $gpc['detected']['full'];
				$attrs['data-map-detected-short'] = $gpc['detected']['short'];
				$attrs['data-map-detected-label'] = $gpc['detected']['label'];
			}

			if( is_array( $gpc['choices'] ) )
			{
				$attrs['data-map-choices-short'] = $gpc['choices']['short'];
				$attrs['data-map-choices-label'] = $gpc['choices']['label'];
			}

			$html = '<div id="map-gpc-mark" class="'.esc_attr( $class ).'" hidden data-nosnippet data-wg-notranslate';

			foreach( $attrs as $name => $value )
			{
				$html .= ' '.esc_attr( $name ).'="'.esc_attr( $value ).'"';
			}

			$html .= '>'.
				'<button type="button" class="map-gpc-mark" aria-haspopup="dialog" data-map-gpc-phase="mark">'.
					'<span class="map-gpc-check" aria-hidden="true"></span>'.
					'<span class="map-gpc-word map-gpc-full">'.esc_html( $shown['full'] ).'</span>'.
					'<span class="map-gpc-word map-gpc-short">'.esc_html( $shown['short'] ).'</span>'.
					'<span class="map-gpc-sr"> '.esc_html( $shown['label'] ).'</span>'.
				'</button>'.
			'</div>'.
			'<p id="map-gpc-live" class="map-gpc-sr" role="status"></p>';

			return $html;
		}

		/**
		 * Returns the blocked content notification bar HTML, or empty string if disabled.
		 *
		 * @return string
		 */
		private function render_blocked_content_notification()
		{
			$s = $this->the_settings;

			if( !( $s['pa'] == 1 && $s['blocked_content_notify'] ) )
			{
				return '';
			}

			$style_vars    = $this->get_style_vars();
			$position_vars = $this->get_position_vars();

			$blocked_content_text = esc_html( $this->the_translations[ $this->current_lang ]['blocked_content'] ).':';
			$autoclose            = ( $s['blocked_content_notify_auto_shutdown'] == false ) ? '' : 'autoShutDown';
			$composed_class_alt   = implode( ' ', array( $position_vars['position_class_alt'], $autoclose, $position_vars['with_css_effects_class'], $position_vars['map_shadow_class'] ) );

			return
				'<div'.
					' class="map-blocked-content-notification-area '.esc_attr( $composed_class_alt ).'"'.
					' id="map-blocked-content-notification-area"'.
					' style="'.esc_attr( $style_vars['notification_bar_composed_style'] ).'"'.
				'>'.
					'<div class="map-area-container">'.
						'<div class="map_notification-message data-nosnippet">'.
							$blocked_content_text.'<br>'.
							'<span class="map_blocked_elems_desc"></span>'.
						'</div>'.
					'</div>'.
				'</div>';
		}

		/**
		 * Returns the help dialog shown when the banner cannot be displayed.
		 *
		 * @return string
		 */
		private function render_hidden_banner_help()
		{
			$t        = $this->the_translations[ $this->current_lang ];
			$fallback = $this->the_translations['en_US'];
			$keys     = array( 'hidden_banner_title', 'hidden_banner_text', 'hidden_banner_howto', 'close' );
			$txt      = array();

			foreach( $keys as $key )
			{
				$txt[ $key ] = isset( $t[ $key ] ) ? $t[ $key ] : ( isset( $fallback[ $key ] ) ? $fallback[ $key ] : '' );
			}

			return
				'<div id="map-hidden-banner-help" class="map-hidden-banner-help" data-nosnippet="true" data-wg-notranslate>'.
					'<div class="map-hidden-banner-help-backdrop"></div>'.
					'<div class="map-hidden-banner-help-dialog" role="dialog" aria-modal="true" aria-labelledby="map-hidden-banner-help-title" aria-describedby="map-hidden-banner-help-text" tabindex="-1">'.
						'<button type="button" class="map-hidden-banner-help-close map-hidden-banner-help-x" aria-label="'.esc_attr( $txt['close'] ).'">&#x2715;</button>'.
						'<p class="map-hidden-banner-help-title" id="map-hidden-banner-help-title">'.esc_html( $txt['hidden_banner_title'] ).'</p>'.
						'<div id="map-hidden-banner-help-text">'.
							'<p>'.esc_html( $txt['hidden_banner_text'] ).'</p>'.
							'<p>'.esc_html( $txt['hidden_banner_howto'] ).'</p>'.
						'</div>'.
						'<div class="map-hidden-banner-help-actions">'.
							'<button type="button" class="map-hidden-banner-help-close map-hidden-banner-help-button">'.esc_html( $txt['close'] ).'</button>'.
						'</div>'.
					'</div>'.
				'</div>';
		}

		/**
		 * Returns the full cookie settings modal HTML.
		 *
		 * @return string
		 */
		private function render_modal()
		{
			$s    = $this->the_settings;
			$lang = $this->current_lang;
			$t    = $this->the_translations[ $lang ];

			$style_vars    = $this->get_style_vars();
			$position_vars = $this->get_position_vars();

			$iab_tcf_context = $this->is_iab_tcf_context();
			$no_cookies      = $this->has_no_cookies();

			$cookie_policy_url        = $this->get_cookie_policy_url();
			$personal_data_policy_url = $this->get_personal_data_policy_url();

			$cookie_policy_html_inside_popup        = '';
			$personal_data_policy_html_inside_popup = '';

			if( $cookie_policy_url )
			{
				$cookie_policy_html_inside_popup = '<a target="blank" href="'.esc_url( $cookie_policy_url ).'" tabindex="0" aria-label="'.esc_attr( $t['view_the_cookie_policy'] ).'">'.esc_html( $t['view_the_cookie_policy'] ).'</a>';
			}

			if( $personal_data_policy_url )
			{
				$personal_data_policy_html_inside_popup = '<a target="blank" href="'.esc_url( $personal_data_policy_url ).'" tabindex="0" aria-label="'.esc_attr( $t['view_the_personal_data_policy'] ).'">'.esc_html( $t['view_the_personal_data_policy'] ).'</a>';
			}

			$layer2_overflow_wrapper_class = 'map-cookielist-overflow-container';

			if( $this->rconfig &&
				isset( $this->rconfig['disable_layer2_overflow'] ) &&
				$this->rconfig['disable_layer2_overflow'] )
			{
				$layer2_overflow_wrapper_class = '';
			}

			$with_no_cookies_class = ( $no_cookies && !$iab_tcf_context ) ? 'mapNoCookies' : '';

			$html  = '<div class="map-modal '.esc_attr( $with_no_cookies_class ).'" id="mapSettingsPopup" data-nosnippet="true" role="dialog" tabindex="-1" aria-labelledby="map-settings-title" data-wg-notranslate>';
			$html .= '<div class="map-modal-dialog">';
			$html .= '<div class="map-modal-content map-bar-popup '.esc_attr( $position_vars['with_css_effects_class'] ).'">';
			$html .= '<div class="map-modal-body">';
			$html .= '<div class="map-container-fluid map-tab-container" style="'.esc_attr( MyAgilePrivacy::ccpa_accent_style( $s ) ).'">';

			$html .= '<div class="map-privacy-overview">';
			$html .= '<p class="map-h4-heading" id="map-settings-title" data-nosnippet>'.esc_html( $t['privacy_settings'] ).'</p>';

			$gpc = $this->gpc_mark_data();

			if( isset( $t['optout_honored'] ) && is_string( $t['optout_honored'] ) && $t['optout_honored'] !== '' )
			{
				if( $gpc && 'detected' === $gpc['variant'] )
				{
					$html .= '<p class="map-optout-status" id="map-optout-status" data-nosnippet hidden><span class="map-optout-status-honored">'.esc_html( $t['optout_honored'] ).'</span><span class="map-optout-status-detected" hidden>'.esc_html( $gpc['detected']['full'] ).'</span></p>';
				}
				else
				{
					$html .= '<p class="map-optout-status" id="map-optout-status" data-nosnippet hidden>'.esc_html( $t['optout_honored'] ).'</p>';
				}
			}

			if( $gpc && is_array( $gpc['choices'] ) )
			{
				$html .= '<p class="map-gpc-choices-status" id="map-gpc-choices-status" data-nosnippet hidden>'.esc_html( $gpc['choices']['status'] ).'</p>';
			}

			$html .= '</div>';

			$html .= '<p data-nosnippet style="'.esc_attr( $style_vars['composed_style_paragraph_second_layer'] ).'">';
			$html .= esc_html( $t['this_website_uses_cookies'] ).'<br>';
			$html .= '<span class="map-modal-cookie-policy-link">'.wp_kses( $cookie_policy_html_inside_popup, MyAgilePrivacy::allowed_html_tags() ).' '.wp_kses( $personal_data_policy_html_inside_popup, MyAgilePrivacy::allowed_html_tags() ).'</span>';
			$html .= '</p>';

			$gpc_conflict_html = '';

			// without the California sale the notice speaks of sale and targeted advertising
			$gpc_conflict_helper = new MyAgilePrivacyRegulationHelper();
			$us_neutral          = ( !$gpc_conflict_helper->isCaliforniaSelected() || 'n' === MyAgilePrivacy::us_optout_variant( $gpc_conflict_helper ) );
			$us_ads_only         = MyAgilePrivacy::us_optout_ads_only( $gpc_conflict_helper );
			$gpc_conflict_key    = 'gpc_conflict';

			foreach( array( 'gpc_conflict_a' => $us_ads_only, 'gpc_conflict_n' => $us_neutral ) as $gpc_conflict_try => $gpc_conflict_use )
			{
				if( $gpc_conflict_use && isset( $t[ $gpc_conflict_try ] ) && is_string( $t[ $gpc_conflict_try ] ) && $t[ $gpc_conflict_try ] !== '' )
				{
					$gpc_conflict_key = $gpc_conflict_try;
					break;
				}
			}

			if( isset( $t[ $gpc_conflict_key ] ) && is_string( $t[ $gpc_conflict_key ] ) && $t[ $gpc_conflict_key ] !== '' )
			{
				$gpc_conflict_html = '<p class="map-gpc-conflict" id="map-gpc-conflict" data-nosnippet hidden>'.esc_html( $t[ $gpc_conflict_key ] ).'</p>';
			}

			// the notice sits with the switches it is about: on top of the cookie list, above the tabs when the IAB ones share it
			$gpc_conflict_in_list = ( $gpc_conflict_html !== '' && !$iab_tcf_context && !$no_cookies );

			if( !$gpc_conflict_in_list )
			{
				$html .= $gpc_conflict_html;
			}

			$html .= $this->render_us_sensitive_note( $gpc_conflict_helper );

			// the cookie list first: the confirmation speaks of the Consent Mode switches it prints
			if( $no_cookies && !$iab_tcf_context )
			{
				$cookie_pane_html = '<p>'.esc_html( $t['layer2_nocookie'] ).'</p>';
			}
			else
			{
				$cookie_pane_html = ( $gpc_conflict_in_list ? $gpc_conflict_html : '' ).$this->render_cookie_list( $position_vars['with_css_effects_class'] );
			}

			$google_switches = ( false !== strpos( $cookie_pane_html, 'map-consent-mode-preference-checkbox map-consent-google' ) );

			$html .= $this->render_ccpa_confirm( $google_switches );

			$iab_locked_key = $this->us_text_key( 'ccpa_iab_locked', $us_neutral, $us_ads_only );

			if( $iab_tcf_context && $this->ccpa_text( $iab_locked_key ) !== '' )
			{
				$html .= '<p class="map-ccpa-iab-note" id="map-ccpa-iab-note" data-nosnippet hidden>'.esc_html( $this->ccpa_text( $iab_locked_key ) ).'</p>';
			}

			if( $iab_tcf_context && $this->ccpa_text( 'ccpa_iab_google_locked' ) !== '' )
			{
				$html .= '<p class="map-ccpa-iab-note" id="map-ccpa-iab-google-note" data-nosnippet hidden>'.esc_html( $this->ccpa_text( 'ccpa_iab_google_locked' ) ).'</p>';
			}

			if( $iab_tcf_context && $this->ccpa_text( 'ccpa_iab_google_locked_full' ) !== '' )
			{
				$html .= '<p class="map-ccpa-iab-note" id="map-ccpa-iab-google-full-note" data-nosnippet hidden>'.esc_html( $this->ccpa_text( 'ccpa_iab_google_locked_full' ) ).'</p>';
			}

			if( $iab_tcf_context )
			{
				$html .= $this->render_iab_sf1_notes( $gpc_conflict_helper );
			}

			if( $iab_tcf_context && $google_switches )
			{
				$html .= $this->render_iab_cmode_notes();
			}

			$html .= '<div class="'.esc_attr( $layer2_overflow_wrapper_class ).'">';

			$extra_tabs = $this->get_layer2_extra_tabs( array(
				'current_lang'    => $lang,
				't'               => $t,
				'iab_tcf_context' => $iab_tcf_context,
				'no_cookies'      => $no_cookies,
			) );

			if( $iab_tcf_context || !empty( $extra_tabs ) )
			{
				$html .= $this->render_layer2_tabs( $cookie_pane_html, $iab_tcf_context, $no_cookies, $extra_tabs );
			}
			else
			{
				$html .= $cookie_pane_html;
			}

			$html .= '</div>'; // overflow-cookielist-container
			$html .= '</div>'; // map-container-fluid

			$html .= $this->render_credits();

			$html .= '</div>'; // map-modal-body
			$html .= '<button type="button" tabindex="0" class="map-modal-close" id="mapModalClose" aria-label="'.esc_attr( $t['close'] ).'">✕</button>';
			$html .= '</div>'; // map-modal-content
			$html .= '</div>'; // map-modal-dialog
			$html .= '</div>'; // map-modal

			$html .= '<div class="map-modal-backdrop map-fade map-settings-overlay"></div>';
			$html .= '<div class="map-modal-backdrop map-fade map-popupbar-overlay"></div>';

			return $html;
		}

		/**
		 * Returns the hidden note on sensitive data, '' when the answers do not call for it.
		 *
		 * @param MyAgilePrivacyRegulationHelper $helper
		 * @return string
		 */
		private function render_us_sensitive_note( $helper )
		{
			$answers = $helper->getUsSensitiveAnswers();

			if( !$answers['laws'] || 'yes' !== $answers['sensitive'] )
			{
				return '';
			}

			$text = $this->ccpa_default_text( 'us_sens_note' );

			if( '' === $text )
			{
				return '';
			}

			return '<p class="map-us-sensitive-note" id="map-us-sensitive-note" data-nosnippet hidden>'.esc_html( $text ).'</p>';
		}

		/**
		 * Returns the hidden notes on precise geolocation of the advertising partners, '' when it is not kept apart.
		 *
		 * @param MyAgilePrivacyRegulationHelper $helper
		 * @return string
		 */
		private function render_iab_sf1_notes( $helper )
		{
			$mode = MyAgilePrivacy::iab_sf1_mode( $helper );

			if( '' === $mode )
			{
				return '';
			}

			$html = '';
			$text = $this->ccpa_default_text( ( 'off' === $mode ) ? 'iab_sf1_locked' : 'iab_sf1_note' );

			if( '' !== $text )
			{
				$html .= '<p class="map-iab-sf1-note" id="map-iab-sf1-note" data-nosnippet hidden>'.esc_html( $text ).'</p>';
			}

			$all_text = ( 'separate' === $mode ) ? $this->ccpa_default_text( 'iab_sf1_all_note' ) : '';

			if( '' !== $all_text )
			{
				$html .= '<p class="map-iab-sf1-all-note" id="map-iab-sf1-all-note" data-nosnippet hidden>'.esc_html( $all_text ).'</p>';
			}

			return $html;
		}

		/**
		 * Returns the hidden notes above «accept all» and «reject all» of the advertising partners on the Google Consent Mode settings.
		 *
		 * @return string
		 */
		private function render_iab_cmode_notes()
		{
			$html = '';

			if( '' !== $this->ccpa_text( 'iab_accept_all_consent_mode' ) )
			{
				$html .= '<p class="map-iab-cmode-note" id="map-iab-cmode-note" data-nosnippet hidden>'.$this->ccpa_text_filled( 'iab_accept_all_consent_mode' ).'</p>';
			}

			if( '' !== $this->ccpa_text( 'iab_consent_mode_gpc_off' ) )
			{
				$html .= '<p class="map-iab-cmode-note" id="map-iab-cmode-gpc-note" data-nosnippet hidden>'.$this->ccpa_text_filled( 'iab_consent_mode_gpc_off' ).'</p>';
			}

			return $html;
		}

		/**
		 * Returns the key of a US text: targeted advertising only, without the California sale, or the California one.
		 *
		 * @param string $key
		 * @param bool   $neutral
		 * @param bool   $ads_only
		 * @return string
		 */
		private function us_text_key( $key, $neutral, $ads_only )
		{
			if( $ads_only && '' !== $this->ccpa_text( $key.'_a' ) )
			{
				return $key.'_a';
			}

			if( $neutral && '' !== $this->ccpa_text( $key.'_n' ) )
			{
				return $key.'_n';
			}

			return $key;
		}

		/**
		 * Returns the key of a fixed US consent text, in its targeted advertising only form when there is one.
		 *
		 * @param string $key
		 * @param bool   $ads_only
		 * @return string
		 */
		private function us_default_text_key( $key, $ads_only )
		{
			return ( $ads_only && '' !== $this->ccpa_default_text( $key.'_a' ) ) ? $key.'_a' : $key;
		}

		/**
		 * Returns a fixed text of the privacy requests in the current language, in English when it is missing.
		 *
		 * @param string $key
		 * @return string
		 */
		private function ccpa_text( $key )
		{
			$t = ( isset( $this->the_translations[ $this->current_lang ] ) && is_array( $this->the_translations[ $this->current_lang ] ) ) ? $this->the_translations[ $this->current_lang ] : array();

			if( isset( $t[ $key ] ) && is_string( $t[ $key ] ) && $t[ $key ] !== '' )
			{
				return $this->ccpa_text_ready( $t[ $key ] );
			}

			if( isset( $this->the_translations['en_US'][ $key ] ) && is_string( $this->the_translations['en_US'][ $key ] ) )
			{
				return $this->ccpa_text_ready( $this->the_translations['en_US'][ $key ] );
			}

			return '';
		}

		/**
		 * Returns a fixed text with the {service} placeholder turned into the element the script fills.
		 *
		 * @param string $key
		 * @return string
		 */
		private function ccpa_text_with_service( $key )
		{
			return str_replace( esc_html( '{service}' ), '<span class="map-ccpa-confirm-service"></span>', esc_html( $this->ccpa_text( $key ) ) );
		}

		/**
		 * Returns a fixed text, escaped, with the section names and the link to the Google information filled in.
		 *
		 * @param string $key
		 * @return string
		 */
		private function ccpa_text_filled( $key )
		{
			$url = 'https://policies.google.com/technologies/partner-sites?hl='.$this->google_info_hl();

			return strtr( esc_html( $this->ccpa_text( $key ) ), array(
				'{iab_section}'         => esc_html( $this->ccpa_text( 'advertising_preferences' ) ),
				'{additional_consents}' => esc_html( (string) preg_replace( '/^[\s\x{00A0}\x{202F}]+|[\s\x{00A0}\x{202F}]+$/u', '', $this->ccpa_text( 'additional_consents' ) ) ),
				'{google_info}'         => '<a href="'.esc_url( $url ).'" target="_blank" rel="noopener">'.esc_html( $this->ccpa_text( 'google_partner_sites_title' ) ).'</a>',
			) );
		}

		/**
		 * Returns the language of the Google page on partner sites for the banner language, English when it is not listed.
		 *
		 * @return string
		 */
		private function google_info_hl()
		{
			static $hl = array(
				'it_IT' => 'it', 'en_US' => 'en', 'fr_FR' => 'fr', 'es_ES' => 'es', 'de_DE' => 'de', 'pt_PT' => 'pt-BR', 'nl_NL' => 'nl',
				'pl_PL' => 'pl', 'el' => 'el', 'hu_HU' => 'hu', 'nb_NO' => 'no', 'sv_SE' => 'sv', 'ru_RU' => 'ru', 'fi' => 'fi',
				'da_DK' => 'da', 'tr_TR' => 'tr', 'cs_CZ' => 'cs', 'ro_RO' => 'ro', 'sk_SK' => 'sk', 'sl_SI' => 'sl', 'hr' => 'hr',
				'lt_LT' => 'lt', 'lv_LV' => 'lv', 'sq_AL' => 'en', 'az' => 'en', 'bs_BA' => 'hr', 'bg_BG' => 'bg', 'ca' => 'ca',
				'et' => 'et', 'mk_MK' => 'en', 'sr_RS' => 'sr', 'uk' => 'uk',
			);

			return ( is_string( $this->current_lang ) && isset( $hl[ $this->current_lang ] ) ) ? $hl[ $this->current_lang ] : 'en';
		}

		/**
		 * Returns a default text of the privacy requests in the current language, in English when it is missing.
		 *
		 * @param string $key
		 * @return string
		 */
		private function ccpa_default_text( $key )
		{
			if( null === $this->default_texts )
			{
				$this->default_texts = MyAgilePrivacyLangHelper::getDefaultText();
			}

			foreach( array( $this->current_lang, 'en_US' ) as $code )
			{
				if( isset( $this->default_texts[ $code ][ $key ] ) && is_string( $this->default_texts[ $code ][ $key ] ) && '' !== $this->default_texts[ $code ][ $key ] )
				{
					return $this->ccpa_text_ready( $this->default_texts[ $code ][ $key ] );
				}
			}

			return '';
		}

		/**
		 * Returns the text, or '' while it is still a placeholder.
		 *
		 * @param string $text
		 * @return string
		 */
		private function ccpa_text_ready( $text )
		{
			return ( 0 === strpos( $text, '__MAP_PENDING' . '_TEXT__' ) ) ? '' : $text;
		}

		/**
		 * Returns a consent detail text with the controller and the section link filled in; {service} and {tab} are left to the script.
		 *
		 * @param string $key
		 * @param string $controller plain text
		 * @param string $heading escaped heading, a link when the Cookie Policy has an address
		 * @return string
		 */
		private function ccpa_consent_text( $key, $controller, $heading )
		{
			return strtr( esc_html( $this->ccpa_default_text( $key ) ), array(
				'{service}'         => '<span class="map-ccpa-confirm-service"></span>',
				'{controller}'      => esc_html( $controller ),
				'{section_heading}' => $heading,
				'{iab_section}'     => esc_html( $this->ccpa_text( 'advertising_preferences' ) ),
			) );
		}

		/**
		 * Returns the confirmation asked before an opt-out is withdrawn or a single service or advertising partner is allowed, always hidden.
		 * @param bool $google_switches true when the panel prints the Google Consent Mode switches
		 * @return string
		 */
		private function render_ccpa_confirm( $google_switches = false )
		{
			$helper   = new MyAgilePrivacyRegulationHelper();
			$colorado = $helper->isColoradoSelected();
			$flows    = $colorado && $helper->usConsentFlowsAvailable();
			$neutral  = ( !$helper->isCaliforniaSelected() || 'n' === MyAgilePrivacy::us_optout_variant( $helper ) );
			$ads_only = MyAgilePrivacy::us_optout_ads_only( $helper );
			$iab      = $this->is_iab_tcf_context();

			// without the California sale the service confirmation speaks of US state laws
			$service_question = $this->us_text_key( 'ccpa_service_question', $neutral, $ads_only );
			$service_gpc      = $this->us_text_key( 'ccpa_service_gpc', $neutral, $ads_only );
			$withdraw_question = $this->us_text_key( 'ccpa_withdraw_question', $neutral, $ads_only );
			$withdraw_gpc     = $this->us_text_key( 'ccpa_withdraw_gpc', $neutral, $ads_only );
			$all_accept       = $this->us_text_key( 'ccpa_all_accept', $neutral, $ads_only );
			$all_question     = $this->us_text_key( 'ccpa_all_question', $neutral, $ads_only );

			// «accept all» of the advertising partners in its complete form: only with both of its texts
			$iab_full = $iab && '' !== $this->ccpa_text( 'ccpa_iab_question_all_full' ) && '' !== $this->ccpa_text( 'ccpa_iab_all_full_details' );
			$iab_all  = $iab_full ? 'iab-all iab-all-full' : 'iab-all';
			// the Google Consent Mode settings are named only where the panel shows their switches
			$iab_cmode = $iab_full && true === $google_switches && '' !== $this->ccpa_text( 'ccpa_iab_question_all_full_cmode' ) && '' !== $this->ccpa_text( 'ccpa_iab_all_full_consent_mode' );

			$html  = '<div class="map-ccpa-confirm" id="map-ccpa-confirm" role="group" aria-labelledby="map-ccpa-confirm-question" data-map-ccpa-error="'.esc_attr( $this->ccpa_text( 'ccpa_account_error' ) ).'" data-map-ccpa-limit="'.esc_attr( $this->ccpa_text( 'ccpa_exception_limit' ) ).'" data-map-ccpa-all-accept="'.esc_attr( $this->ccpa_text( $all_accept ) ).'" data-map-ccpa-all-keep="'.esc_attr( $this->ccpa_text( 'ccpa_all_keep' ) ).'" data-map-refusal-review="'.esc_attr( $this->ccpa_text( 'refusal_review' ) ).'"';

			if( $colorado )
			{
				$html .= ' data-map-ccpa-flows="'.esc_attr( $flows ? '1' : '0' ).'"';
			}

			$html .= ' data-nosnippet hidden>';

			$html .= '<p class="map-ccpa-confirm-question" id="map-ccpa-confirm-question" tabindex="-1">';
			$html .= '<span data-map-ccpa-variant="withdraw">'.esc_html( $this->ccpa_text( $withdraw_question ) ).'</span>';
			$html .= '<span data-map-ccpa-variant="service">'.$this->ccpa_text_with_service( $service_question ).'</span>';
			$html .= '<span data-map-ccpa-variant="all">'.esc_html( $this->ccpa_text( $all_question ) ).'</span>';

			if( $colorado )
			{
				$html .= '<span data-map-ccpa-variant="unavailable">'.esc_html( $this->ccpa_default_text( $this->us_default_text_key( 'ccpa_consent_unavailable', $ads_only ) ) ).'</span>';
			}

			if( $iab )
			{
				$html .= '<span data-map-ccpa-variant="iab-vendor">'.$this->ccpa_text_with_service( 'ccpa_iab_question_vendor' ).'</span>';
				$html .= '<span data-map-ccpa-variant="iab-purpose">'.$this->ccpa_text_with_service( 'ccpa_iab_question_purpose' ).'</span>';
				$html .= '<span data-map-ccpa-variant="iab-all">'.esc_html( $this->ccpa_text( 'ccpa_iab_question_all' ) ).'</span>';
			}

			if( $iab_full )
			{
				$html .= '<span data-map-ccpa-variant="iab-all-full">'.esc_html( $this->ccpa_text( $iab_cmode ? 'ccpa_iab_question_all_full_cmode' : 'ccpa_iab_question_all_full' ) ).'</span>';
			}

			$html .= '</p>';

			if( $iab_full )
			{
				$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-full" id="map-ccpa-confirm-full-details" data-map-ccpa-variant="iab-all-full">'.$this->ccpa_text_filled( 'ccpa_iab_all_full_details' ).'</p>';

				if( $iab_cmode )
				{
					$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-full" id="map-ccpa-confirm-full-cmode" data-map-ccpa-variant="iab-all-full">'.$this->ccpa_text_filled( 'ccpa_iab_all_full_consent_mode' ).'</p>';
				}
			}

			$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-gpc" data-map-ccpa-variant="withdraw all">'.esc_html( $this->ccpa_text( $withdraw_gpc ) ).'</p>';
			$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-gpc" data-map-ccpa-variant="service">'.$this->ccpa_text_with_service( $service_gpc ).'</p>';

			if( $iab )
			{
				$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-gpc" data-map-ccpa-variant="iab-vendor iab-purpose iab-all">'.esc_html( $this->ccpa_text( 'ccpa_iab_gpc' ) ).'</p>';
			}

			// the details name the controller and the Cookie Policy section: only where both are there
			if( $flows )
			{
				$controller = $helper->getConsentController();
				$heading    = esc_html( $this->ccpa_default_text( 'ccpa_section_heading' ) );
				$policy_url = $this->get_cookie_policy_url();

				if( is_string( $policy_url ) && '' !== $policy_url )
				{
					$policy_url = preg_replace( '/#.*$/s', '', $policy_url ).'#'.MyAgilePrivacy::MAP_COOKIE_LIST_ANCHOR_ID;
					$heading    = '<a href="'.esc_url( $policy_url ).'" target="_blank" rel="noopener">'.$heading.'</a>';
				}

				$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-details" id="map-ccpa-confirm-details" data-map-ccpa-variant="withdraw all">'.$this->ccpa_consent_text( $this->us_default_text_key( 'ccpa_consent_details', $ads_only ), $controller, $heading ).'</p>';
				$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-details" id="map-ccpa-confirm-details-tab" data-map-ccpa-variant="service" data-map-ccpa-details="tab">'.$this->ccpa_consent_text( $this->us_default_text_key( 'ccpa_consent_details_service', $ads_only ), $controller, $heading ).'</p>';
				$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-details" id="map-ccpa-confirm-details-settings" data-map-ccpa-variant="service" data-map-ccpa-details="settings">'.$this->ccpa_consent_text( $this->us_default_text_key( 'ccpa_consent_details_service_settings', $ads_only ), $controller, $heading ).'</p>';

				if( $iab )
				{
					$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-details" id="map-ccpa-confirm-details-iab" data-map-ccpa-variant="iab-vendor iab-purpose iab-all">'.$this->ccpa_consent_text( $this->us_default_text_key( 'ccpa_consent_details_iab', $ads_only ), $controller, $heading ).'</p>';
				}

				if( $iab_full && '' !== $this->ccpa_default_text( 'ccpa_consent_details_iab_full' ) )
				{
					$html .= '<p class="map-ccpa-confirm-note map-ccpa-confirm-details" id="map-ccpa-confirm-details-iab-full" data-map-ccpa-variant="iab-all-full">'.$this->ccpa_consent_text( $this->us_default_text_key( 'ccpa_consent_details_iab_full', $ads_only ), $controller, $heading ).'</p>';
				}
			}

			$html .= '<p class="map-ccpa-confirm-error" role="status"></p>';

			$html .= '<p class="map-ccpa-confirm-buttons">';
			$html .= '<button type="button" class="map-ccpa-confirm-button map-ccpa-confirm-yes" data-map-ccpa-variant="withdraw">'.esc_html( $this->ccpa_text( 'ccpa_withdraw_yes' ) ).'</button>';
			$html .= '<button type="button" class="map-ccpa-confirm-button map-ccpa-confirm-yes" data-map-ccpa-variant="service">'.$this->ccpa_text_with_service( 'ccpa_service_yes' ).'</button>';
			$html .= '<button type="button" class="map-ccpa-confirm-button map-ccpa-confirm-yes" data-map-ccpa-variant="all">'.esc_html( $this->ccpa_text( 'ccpa_all_yes' ) ).'</button>';

			if( $iab )
			{
				$html .= '<button type="button" class="map-ccpa-confirm-button map-ccpa-confirm-yes" data-map-ccpa-variant="iab-vendor iab-purpose">'.esc_html( $this->ccpa_text( 'ccpa_iab_yes' ) ).'</button>';
				$html .= '<button type="button" class="map-ccpa-confirm-button map-ccpa-confirm-yes" data-map-ccpa-variant="'.esc_attr( $iab_all ).'">'.esc_html( $this->ccpa_text( 'ccpa_iab_yes_all' ) ).'</button>';
			}

			$html .= '<button type="button" class="map-ccpa-confirm-button map-ccpa-confirm-no" data-map-ccpa-variant="'.esc_attr( $iab ? 'withdraw all iab-vendor iab-purpose '.$iab_all : 'withdraw all' ).'">'.esc_html( $this->ccpa_text( 'ccpa_withdraw_no' ) ).'</button>';
			$html .= '<button type="button" class="map-ccpa-confirm-button map-ccpa-confirm-no" data-map-ccpa-variant="service">'.esc_html( $this->ccpa_text( 'ccpa_service_no' ) ).'</button>';

			if( $colorado )
			{
				$html .= '<button type="button" class="map-ccpa-confirm-button map-ccpa-confirm-no" data-map-ccpa-variant="unavailable">'.esc_html( $this->ccpa_text( 'close' ) ).'</button>';
			}

			$html .= '</p>';

			$html .= '</div>';

			return $html;
		}

		/**
		 * Returns the validated second layer tabs added through the map_layer2_tabs filter.
		 *
		 * @param array $context
		 * @return array
		 */
		private function get_layer2_extra_tabs( $context )
		{
			$tabs = array();

			try {
				$filtered = apply_filters( 'map_layer2_tabs', array(), $context );
			}
			catch( Exception $e )
			{
				return $tabs;
			}
			catch( Error $e )
			{
				return $tabs;
			}

			if( !is_array( $filtered ) )
			{
				return $tabs;
			}

			$taken = array(
				'map-privacy-cookie-thirdypart-wrapper' => true,
				'map-privacy-iab-tcf-wrapper'           => true,
			);

			foreach( $filtered as $tab )
			{
				if( !is_array( $tab ) ||
					!isset( $tab['id'], $tab['label'], $tab['html'] ) ||
					!is_string( $tab['id'] ) ||
					!is_string( $tab['label'] ) ||
					!is_string( $tab['html'] ) )
				{
					continue;
				}

				if( strlen( $tab['id'] ) > 64 ||
					!preg_match( '/\Amap-privacy-[a-z0-9]+(?:-[a-z0-9]+)*-wrapper\z/', $tab['id'] ) ||
					isset( $taken[ $tab['id'] ] ) )
				{
					continue;
				}

				$label = trim( $tab['label'] );

				if( $label === '' )
				{
					continue;
				}

				$taken[ $tab['id'] ] = true;

				$tabs[] = array(
					'id'      => $tab['id'],
					'label'   => $label,
					'html'    => $tab['html'],
					'dormant' => !( isset( $tab['dormant'] ) && $tab['dormant'] === false ),
				);
			}

			return $tabs;
		}

		/**
		 * Returns the second layer tabs: wrapper, tab list and panels.
		 *
		 * @param string $cookie_pane_html
		 * @param bool   $iab_tcf_context
		 * @param bool   $no_cookies
		 * @param array  $extra_tabs
		 * @return string
		 */
		private function render_layer2_tabs( $cookie_pane_html, $iab_tcf_context, $no_cookies, $extra_tabs )
		{
			$t = $this->the_translations[ $this->current_lang ];

			$cookie_in_nav = !( $iab_tcf_context && $no_cookies );

			$panes = array();

			$panes[] = array(
				'id'      => 'map-privacy-cookie-thirdypart-wrapper',
				'label'   => $t['cookies_and_thirdy_part_software'],
				'html'    => $cookie_pane_html,
				'in_nav'  => $cookie_in_nav,
				'active'  => $cookie_in_nav,
				'dormant' => false,
				'extra'   => false,
			);

			if( $iab_tcf_context )
			{
				$panes[] = array(
					'id'      => 'map-privacy-iab-tcf-wrapper',
					'label'   => $t['advertising_preferences'],
					'html'    => '',
					'in_nav'  => true,
					'active'  => !$cookie_in_nav,
					'dormant' => false,
					'extra'   => false,
				);
			}

			foreach( $extra_tabs as $tab )
			{
				$panes[] = array(
					'id'      => $tab['id'],
					'label'   => $tab['label'],
					'html'    => $tab['html'],
					'in_nav'  => true,
					'active'  => false,
					'dormant' => $tab['dormant'],
					'extra'   => true,
				);
			}

			$nav_count   = 0;
			$awake_count = 0;

			foreach( $panes as $pane )
			{
				if( $pane['in_nav'] )
				{
					$nav_count++;

					if( !$pane['dormant'] )
					{
						$awake_count++;
					}
				}
			}

			$with_nav = ( $nav_count >= 2 );

			$html = '<div class="map-consent-extrawrapper">';

			if( $with_nav )
			{
				$nav_class = ( $awake_count < 2 ) ? 'map-wrappertab-navigation map-tab-dormant' : 'map-wrappertab-navigation';

				$html .= '<ul class="'.esc_attr( $nav_class ).'" role="tablist">';

				foreach( $panes as $pane )
				{
					if( !$pane['in_nav'] )
					{
						continue;
					}

					$tab_class = $pane['active'] ? 'map-tab-navigation active-wrappertab-nav' : 'map-tab-navigation';

					$html .= $pane['dormant'] ? '<li role="presentation" class="'.esc_attr( 'map-tab-dormant' ).'">' : '<li role="presentation">';
					$html .= '<a href="#'.esc_attr( $pane['id'] ).'" id="'.esc_attr( $pane['id'].'-tab' ).'" class="'.esc_attr( $tab_class ).'" role="tab" aria-selected="'.esc_attr( $pane['active'] ? 'true' : 'false' ).'" aria-controls="'.esc_attr( $pane['id'] ).'" tabindex="'.esc_attr( $pane['active'] ? '0' : '-1' ).'">'.esc_html( $pane['label'] ).'</a>';
					$html .= '</li>';
				}

				$html .= '</ul>';
			}

			foreach( $panes as $pane )
			{
				$pane_class = 'map-wrappertab '.( $pane['active'] ? 'map-wrappertab-active' : '' ).' '.$pane['id'];

				if( $pane['dormant'] )
				{
					$pane_class .= ' map-tab-dormant';
				}

				$html .= '<div id="'.esc_attr( $pane['id'] ).'" class="'.esc_attr( $pane_class ).'"';

				if( $with_nav && $pane['in_nav'] )
				{
					$html .= ' role="tabpanel" aria-labelledby="'.esc_attr( $pane['id'].'-tab' ).'"';
				}

				$html .= '>';

				if( $pane['extra'] )
				{
					$html .= wp_kses( $pane['html'], $this->layer2_tab_allowed_html() );
				}
				else
				{
					$html .= $pane['html'];
				}

				$html .= '</div>';
			}

			$html .= '</div>'; // map-consent-extrawrapper

			return $html;
		}

		/**
		 * Returns the HTML allowed in the panels added through the map_layer2_tabs filter.
		 *
		 * @return array
		 */
		private function layer2_tab_allowed_html()
		{
			$common = array(
				'id'               => true,
				'class'            => true,
				'role'             => true,
				'hidden'           => true,
				'tabindex'         => true,
				'title'            => true,
				'lang'             => true,
				'dir'              => true,
				'aria-label'       => true,
				'aria-labelledby'  => true,
				'aria-describedby' => true,
				'aria-controls'    => true,
				'aria-expanded'    => true,
				'aria-hidden'      => true,
				'aria-live'        => true,
				'aria-atomic'      => true,
				'aria-relevant'    => true,
				'aria-busy'        => true,
				'aria-pressed'     => true,
				'aria-selected'    => true,
				'aria-checked'     => true,
				'aria-current'     => true,
				'aria-disabled'    => true,
				'aria-modal'       => true,
				'data-nosnippet'   => true,
				'data-*'           => true,
			);

			$tags = array(
				'div', 'p', 'span', 'section', 'strong', 'b', 'em', 'i', 'small', 'br',
				'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'h5', 'label', 'time',
			);

			$allowed = array();

			foreach( $tags as $tag )
			{
				$allowed[ $tag ] = $common;
			}

			$allowed['label']['for']     = true;
			$allowed['time']['datetime'] = true;

			$allowed['a'] = array_merge( $common, array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			) );

			$allowed['button'] = array_merge( $common, array(
				'type'     => true,
				'disabled' => true,
				'name'     => true,
				'value'    => true,
			) );

			$allowed['input'] = array_merge( $common, array(
				'type'     => true,
				'name'     => true,
				'value'    => true,
				'checked'  => true,
				'disabled' => true,
			) );

			return $allowed;
		}

		/**
		 * Returns the full cookie list HTML for the modal second layer.
		 *
		 * @param string $with_css_effects_class
		 * @return string
		 */
		private function render_cookie_list( $with_css_effects_class )
		{
			$s    = $this->the_settings;
			$lang = $this->current_lang;
			$t    = $this->the_translations[ $lang ];

			$is_enabled_text    = esc_html( $t['is_enabled'] );
			$is_disabled_text   = esc_html( $t['is_disabled'] );
			$always_enable_text = esc_html( $t['always_enable'] );

			$enable_cmode_v2        = ( isset( $s['enable_cmode_v2'] ) && $s['enable_cmode_v2'] && !( isset( $s['bypass_cmode_enable'] ) && $s['bypass_cmode_enable'] ) );
			$enable_microsoft_cmode = ( isset( $s['enable_microsoft_cmode'] ) && $s['enable_microsoft_cmode'] );
			$enable_clarity_cmode   = ( isset( $s['enable_clarity_cmode'] ) && $s['enable_clarity_cmode'] );

			$consent_mode_valid_post_api_key           = array( 'my_agile_pixel_ga', 'google_analytics', 'google_tag_manager', 'stape' );
			$microsoft_consent_mode_valid_post_api_key = array( 'microsoft_ads' );
			$clarity_consent_mode_valid_post_api_key   = array( 'microsoft_clarity' );

			$consent_mode_options_shown           = false;
			$microsoft_consent_mode_options_shown = false;
			$clarity_consent_mode_options_shown   = false;

			$cookies_categories_data = $this->get_cookies_categories_data();

			$dc_map = MyAgilePrivacy::get_option( MAP_PLUGIN_DATA_CATEGORIES_MAP, array() );
			$dc_map = is_array( $dc_map ) ? $dc_map : array();
			if( null === $this->default_texts )
			{
				$this->default_texts = MyAgilePrivacyLangHelper::getDefaultText();
			}
			$dc_texts = $this->default_texts;
			$dc_ctx = MyAgilePrivacyFrontend::data_categories_label_and_lang( $dc_texts, $lang );
			$dc_banner_label = ( is_array( $dc_texts ) && isset( $dc_texts[ $lang ]['data_categories_label_banner'] ) ) ? $dc_texts[ $lang ]['data_categories_label_banner'] : null;
			if( is_string( $dc_banner_label ) && '' !== trim( $dc_banner_label ) )
			{
				$dc_ctx['label'] = $dc_banner_label;
			}
			$dc     = array(
				'map'   => $dc_map,
				'label' => $dc_ctx['label'],
				'lang2' => $dc_ctx['lang2'],
				'more'  => MyAgilePrivacyFrontend::data_categories_more_info_label( $dc_texts, $lang ),
			);

			$all_remote_ids = array();
			$html           = '';

			foreach( $cookies_categories_data as $k => $v )
			{
				foreach( $v as $key => $value )
				{
					$the_remote_id = $value['remote_id'];

					if( in_array( $the_remote_id, $all_remote_ids ) ) continue;
					$all_remote_ids[] = $the_remote_id;

					//fallback if post_data->post_title empty
					$cookie_display_title = !empty( $value['post_title'] ) ? $value['post_title'] : ( ( isset( $value['post_data'] ) && is_object( $value['post_data'] ) ) ? $value['post_data']->post_title : '' );

					$cleaned_cookie_name         = str_replace( '"', '', $cookie_display_title );
					$the_post_is_readonly        = isset( $value['post_meta']['_map_is_readonly'][0] )                 ? $value['post_meta']['_map_is_readonly'][0]                 : false;
					$the_post_installation_type  = isset( $value['post_meta']['_map_installation_type'][0] )           ? $value['post_meta']['_map_installation_type'][0]           : 'js_noscript';
					$the_post_code               = isset( $value['post_meta']['_map_code'][0] )                        ? $value['post_meta']['_map_code'][0]                        : null;
					$the_noscript                = isset( $value['post_meta']['_map_noscript'][0] )                    ? $value['post_meta']['_map_noscript'][0]                    : null;
					$the_post_raw_code           = isset( $value['post_meta']['_map_raw_code'][0] )                    ? $value['post_meta']['_map_raw_code'][0]                    : null;
					$the_post_api_key            = isset( $value['post_meta']['_map_api_key'][0] )                     ? $value['post_meta']['_map_api_key'][0]                     : null;
					$page_reload_on_user_consent = isset( $value['post_meta']['_map_page_reload_on_user_consent'][0] ) ? $value['post_meta']['_map_page_reload_on_user_consent'][0] : null;

					$this_to_show_consent_mode           = false;
					$this_to_show_microsoft_consent_mode = false;
					$this_to_show_clarity_consent_mode   = false;
					$this_extra_header_class             = '';
					$this_extra_content_class            = '';
					$this_content_display                = 'display:none;';

					if( !$consent_mode_options_shown && $enable_cmode_v2 && $the_post_api_key && in_array( $the_post_api_key, $consent_mode_valid_post_api_key ) )
					{
						$this_to_show_consent_mode  = true;
						$consent_mode_options_shown = true;
						$this_extra_header_class    = ' map-tab-active map-do-not-collapse';
						$this_extra_content_class   = ' map-do-not-collapse';
						$this_content_display       = 'display:block;';
					}

					if( !$microsoft_consent_mode_options_shown && $enable_microsoft_cmode && $the_post_api_key && in_array( $the_post_api_key, $microsoft_consent_mode_valid_post_api_key ) )
					{
						$this_to_show_microsoft_consent_mode  = true;
						$microsoft_consent_mode_options_shown = true;
						$this_extra_header_class              = ' map-tab-active map-do-not-collapse';
						$this_extra_content_class             = ' map-do-not-collapse';
						$this_content_display                 = 'display:block;';
					}

					if( !$clarity_consent_mode_options_shown && $enable_clarity_cmode && $the_post_api_key && in_array( $the_post_api_key, $clarity_consent_mode_valid_post_api_key ) )
					{
						$this_to_show_clarity_consent_mode  = true;
						$clarity_consent_mode_options_shown = true;
						$this_extra_header_class            = ' map-tab-active map-do-not-collapse';
						$this_extra_content_class           = ' map-do-not-collapse';
						$this_content_display               = 'display:block;';
					}

					$wrapper_added_class = '';

					if( $k == 'necessary' )
					{
						$wrapper_added_class .= ' _always_on';
					}
					else
					{
						if( $page_reload_on_user_consent ) $wrapper_added_class .= ' map_page_reload_on_user_consent';
					}

					if( $the_post_code || $the_post_raw_code ) $wrapper_added_class .= ' _with_code';

					$html .= $this->render_cookie_item(
						$k,
						$value,
						$the_remote_id,
						$cleaned_cookie_name,
						$the_post_api_key,
						$the_post_code,
						$the_post_raw_code,
						$the_noscript,
						$the_post_installation_type,
						$the_post_is_readonly,
						$wrapper_added_class,
						$with_css_effects_class,
						$this_extra_header_class,
						$this_extra_content_class,
						$this_content_display,
						$always_enable_text,
						$is_enabled_text,
						$is_disabled_text,
						$this_to_show_consent_mode,
						$this_to_show_microsoft_consent_mode,
						$this_to_show_clarity_consent_mode,
						$dc
					);
				}
			}

			return $html;
		}

		/**
		 * Returns the HTML for a single cookie item row in the modal list.
		 *
		 * @param string $k
		 * @param array  $value
		 * @param string $the_remote_id
		 * @param string $cleaned_cookie_name
		 * @param string $the_post_api_key
		 * @param string $the_post_code
		 * @param string $the_post_raw_code
		 * @param string $the_noscript
		 * @param string $the_post_installation_type
		 * @param bool   $the_post_is_readonly
		 * @param string $wrapper_added_class
		 * @param string $with_css_effects_class
		 * @param string $this_extra_header_class
		 * @param string $this_extra_content_class
		 * @param string $this_content_display
		 * @param string $always_enable_text
		 * @param string $is_enabled_text
		 * @param string $is_disabled_text
		 * @param bool   $this_to_show_consent_mode
		 * @param bool   $this_to_show_microsoft_consent_mode
		 * @param bool   $this_to_show_clarity_consent_mode
		 * @param array  $dc Data categories context: map, label, lang2, more
		 * @return string
		 */
		private function render_cookie_item(
			$k,
			$value,
			$the_remote_id,
			$cleaned_cookie_name,
			$the_post_api_key,
			$the_post_code,
			$the_post_raw_code,
			$the_noscript,
			$the_post_installation_type,
			$the_post_is_readonly,
			$wrapper_added_class,
			$with_css_effects_class,
			$this_extra_header_class,
			$this_extra_content_class,
			$this_content_display,
			$always_enable_text,
			$is_enabled_text,
			$is_disabled_text,
			$this_to_show_consent_mode,
			$this_to_show_microsoft_consent_mode,
			$this_to_show_clarity_consent_mode,
			$dc
		)
		{
			$s = $this->the_settings;
			$t = $this->the_translations[ $this->current_lang ];

			//fallback if post_data->post_title empty
			$cookie_display_title = !empty( $value['post_title'] ) ? $value['post_title'] : ( ( isset( $value['post_data'] ) && is_object( $value['post_data'] ) ) ? $value['post_data']->post_title : '' );

			$html  = '<div class="map-tab-section map_cookie_description_wrapper '.esc_attr( $wrapper_added_class ).'" data-cookie-baseindex="'.esc_attr( $the_remote_id ).'" data-cookie-name="'.esc_attr( $cleaned_cookie_name ).'" data-cookie-api-key="'.esc_attr( $the_post_api_key ).'">';
			$html .= '<div class="map-tab-header map-standard-header '.esc_attr( $with_css_effects_class.$this_extra_header_class ).'">';
			$html .= '<a class="map_expandItem map-nav-link map-settings-mobile" data-toggle="map-toggle-tab" role="button" tabindex="0">'.esc_html( $cookie_display_title ).'</a>';

			if( $k == 'necessary' )
			{
				$html .= '<span class="map-necessary-caption" role="button" tabindex="0">'.esc_html( $always_enable_text ).'</span>';
			}
			else
			{
				$html .=
					'<div class="map-switch">'.
						'<input data-cookie-baseindex="'.esc_attr( $the_remote_id ).'" type="hidden" id="map-checkbox-'.esc_attr( $the_remote_id ).'" class="map-user-preference-checkbox MapDoNotTouch" value="0"/>'.
						'<div class="map-slider map-for-map-checkbox-'.esc_attr( $the_remote_id ).'" role="checkbox" aria-label="'.esc_attr( $cookie_display_title ).'" tabindex="0" aria-checked="false" data-map-enable="'.esc_attr( $is_enabled_text ).'" data-map-disable="'.esc_attr( $is_disabled_text ).'">'.
							'<span class="sr-only">'.esc_html( $cookie_display_title ).'</span>'.
						'</div>'.
					'</div>';
			}

			$html .= '</div>'; // map-tab-header

			$html .= '<div class="map-tab-content'.esc_attr( $this_extra_content_class ).'" style="'.esc_attr( $this_content_display ).'">';
			$html .= '<div data-nosnippet class="map-tab-pane map-fade">'.wp_kses_post( (string) $value['post_content'] ).'</div>';

			$has_text = ( is_string( $cookie_display_title ) && '' !== $cookie_display_title ) || ( is_string( $value['post_content'] ) && '' !== $value['post_content'] );
			$html .= MyAgilePrivacyFrontend::render_data_categories_details( isset( $value['post_meta'] ) ? $value['post_meta'] : null, $dc['map'], $dc['label'], $dc['more'], $dc['lang2'], $has_text, $cookie_display_title );

			if( isset( $s['pa'] ) && $s['pa'] == 1 && $this_to_show_clarity_consent_mode && is_array( $this->clarity_consent_mode_consents ) )
			{
				$html .= '<p>'.esc_html( $t['additional_consents'] ).':</p>';
				foreach( $this->clarity_consent_mode_consents as $vv )
				{
					$html .= $this->render_consent_mode_item( $vv, $is_enabled_text, $is_disabled_text, 'map-consent-clarity' );
				}
			}

			if( isset( $s['pa'] ) && $s['pa'] == 1 && $this_to_show_microsoft_consent_mode && is_array( $this->microsoft_consent_mode_consents ) )
			{
				$html .= '<p>'.esc_html( $t['additional_consents'] ).':</p>';
				foreach( $this->microsoft_consent_mode_consents as $vv )
				{
					$html .= $this->render_consent_mode_item( $vv, $is_enabled_text, $is_disabled_text, 'map-consent-microsoft' );
				}
			}

			if( isset( $s['pa'] ) && $s['pa'] == 1 && $this_to_show_consent_mode && is_array( $this->consent_mode_consents ) )
			{
				$html .= '<p>'.esc_html( $t['additional_consents'] ).':</p>';
				foreach( $this->consent_mode_consents as $vv )
				{
					$html .= $this->render_consent_mode_item( $vv, $is_enabled_text, $is_disabled_text, 'map-consent-google' );
				}
			}

			$html .= '</div>'; // map-tab-content

			if( $the_post_is_readonly == false && $the_post_installation_type == 'js_noscript' && $the_post_code )
			{
				$html .= '<script type="text/plain" class="my_agile_privacy_activate _js_noscript_type_mode" data-cookie-baseindex="'.esc_attr( $the_remote_id ).'" data-cookie-name="'.esc_attr( $cleaned_cookie_name ).'" data-cookie-api-key="'.esc_attr( $the_post_api_key ).'">'.strip_tags( stripslashes( $the_post_code ) ).'</script>';

				if( $the_noscript )
				{
					$html .= '<noscript data-cookie-baseindex="'.esc_attr( $the_remote_id ).'" data-cookie-name="'.esc_attr( $cleaned_cookie_name ).'" data-cookie-api-key="'.esc_attr( $the_post_api_key ).'">'.htmlspecialchars_decode( stripslashes( $the_noscript ), ENT_QUOTES ).'</noscript>';
				}
			}
			elseif( $the_post_is_readonly == false && $the_post_installation_type == 'raw_code' && $the_post_raw_code )
			{
				$html .= '<textarea aria-hidden="true" aria-label="'.esc_attr( $cleaned_cookie_name ).' raw script" class="my_agile_privacy_activate _raw_type_mode" data-cookie-baseindex="'.esc_attr( $the_remote_id ).'" data-cookie-name="'.esc_attr( $cleaned_cookie_name ).'" data-cookie-api-key="'.esc_attr( $the_post_api_key ).'">'.esc_html( stripslashes( $the_post_raw_code ) ).'</textarea>';
			}

			$html .= '</div>'; // map_cookie_description_wrapper

			return $html;
		}

		/**
		 * Returns the HTML for a single consent mode item (Google, Microsoft, Clarity).
		 *
		 * @param array  $vv               Consent item with keys: key, human_name, human_desc
		 * @param string $is_enabled_text
		 * @param string $is_disabled_text
		 * @param string $extra_class      e.g. 'map-consent-google'
		 * @return string
		 */
		private function render_consent_mode_item( $vv, $is_enabled_text, $is_disabled_text, $extra_class )
		{
			$html  = '<div class="map-tab-section map_consent_description_wrapper" data-consent-key="'.esc_attr( $vv['key'] ).'">';
				$html .= '<div class="map-tab-header map-standard-header map-nocursor withEffects">';
					$html .= '<a class="map_expandItem map-contextual-expansion map-nav-link map-consent-mode-link map-settings-mobile" data-toggle="map-toggle-tab" role="button" tabindex="0">'.esc_html( $vv['human_name'] ).'</a>';
					$html .= '<div class="map-switch">';
						$html .= '<input type="hidden" id="map-consent-'.esc_attr( $vv['key'] ).'" class="map-consent-mode-preference-checkbox '.esc_attr( $extra_class ).' MapDoNotTouch" data-consent-key="'.esc_attr( $vv['key'] ).'" value="0">';
						$html .=
							'<div'.
								' class="map-slider map-nested map-for-map-consent-'.esc_attr( $vv['key'] ).'"'.
								' data-map-enable="'.esc_attr( $is_enabled_text ).'"'.
								' data-map-disable="'.esc_attr( $is_disabled_text ).'"'.
								' role="checkbox"'.
								' aria-label="'.esc_attr( $vv['human_name'] ).'"'.
								' tabindex="0"'.
								' aria-checked="false">'.
								'<span class="sr-only">'.esc_html( $vv['human_name'] ).'</span>'.
							'</div>';
						$html .= '</div>'; // map-switch
					$html .= '</div>'; // map-tab-header
					$html .= '<div class="map-tab-content">';
					$html .= '<div data-nosnippet="" class="map-tab-pane map-fade">'.esc_html( $vv['human_desc'] ).'</div>';
					$html .= '</div>'; // map-tab-content
			$html .= '</div>'; // map_consent_description_wrapper

			return $html;
		}

		/**
		 * Returns the credits footer HTML for the modal.
		 *
		 * @return string
		 */
		private function render_credits()
		{
			$s    = $this->the_settings;
			$wl_b = isset( $s['wl_b'] ) ? intval( $s['wl_b'] ) : 0;

			if( $wl_b != 0 ) return '<br>';

			$anchor_texts = array();

			$anchor_texts[] = $this->the_translations[ $this->current_lang ]['anchor_text_1'];
			$anchor_texts[] = $this->the_translations[ $this->current_lang ]['anchor_text_2'];
			$anchor_texts[] = $this->the_translations[ $this->current_lang ]['anchor_text_3'];
			$anchor_texts[] = $this->the_translations[ $this->current_lang ]['anchor_text_4'];
			$anchor_texts[] = $this->the_translations[ $this->current_lang ]['anchor_text_5'];
			$anchor_texts[] = $this->the_translations[ $this->current_lang ]['anchor_text_6'];

			$site_name = get_bloginfo( 'name' );
			if( empty( $site_name ) )
			{
			    $site_name = home_url();
			}
			$anchor_text_index = abs( crc32( $site_name ) ) % count( $anchor_texts );
			$anchor_text = $anchor_texts[$anchor_text_index];

			$is_pro         = isset( $s['pa'] ) && $s['pa'] == 1;
			$img_pro        = $this->render_credits_image( 'privacy-by-pro', $anchor_text );
			$img_basic      = $this->render_credits_image( 'privacy-by-basic', $anchor_text );
			$img_pro_wide   = $img_pro;
			$img_basic_wide = $img_basic;

			$html = '<div data-nosnippet class="modal_credits">';

			if( isset( $this->rconfig ) && isset( $this->rconfig['credits_image_only'] ) && $this->rconfig['credits_image_only'] == 1 )
			{
				$html .= $is_pro ? $img_pro_wide : $img_basic_wide;
			}
			else
			{
				$about_paths = array(
					'it'    => 'about/',
					'en'    => 'you-are-visiting-from-a-trusted-site/',
					'fr'    => 'vous-venez-d-un-site-de-confiance/',
					'de'    => 'vertrauenswuerdige-website/',
					'es'    => 'vienes-de-un-sitio-de-confianza/',
					'pt-br' => 'voce-veio-de-um-site-confiavel/',
				);

				$site_lang = MyAgilePrivacy::get_site_language( $this->current_lang );

				$about_url = 'https://www.myagileprivacy.com/' . $site_lang . '/' . $about_paths[ $site_lang ] . '?utm_source=referral&utm_medium=plugin-pro&utm_campaign=customize';
				$about_url_basic = 'https://www.myagileprivacy.com/' . $site_lang . '/?utm_source=referral&utm_medium=plugin-pro&utm_campaign=customize_free';

				if( $is_pro )
				{
					$html .= '<a href="'.esc_attr( $about_url ).'" target="_blank" rel="nofollow" tabindex="-1" aria-label="'.esc_attr( $anchor_text ).'">'.$img_pro.'</a>';
				}
				else
				{
					$html .= '<a href="'.esc_attr( $about_url_basic ).'" target="_blank" tabindex="-1" aria-label="'.esc_attr( $anchor_text ).'">'.$img_basic.'</a>';
				}
			}

			$html .= '</div>';

			return $html;
		}

		/**
		 * Returns the credits badge image, with a WebP source except on IIS.
		 *
		 * @param string $basename Image file name without extension.
		 * @param string $alt      Alternative text.
		 * @return string
		 */
		private function render_credits_image( $basename, $alt )
		{
			global $is_IIS;

			$base = plugin_dir_url( __DIR__ ) . 'frontend/img/' . $basename;
			$img  = '<img src="'.esc_url( $base . '.png' ).'" alt="'.esc_attr( $alt ).'" width="435" height="40" loading="lazy" decoding="async" fetchpriority="low" hidden>';

			if( !empty( $is_IIS ) ) return $img;

			return '<picture><source srcset="'.esc_url( $base . '.webp' ).'" type="image/webp">'.$img.'</picture>';
		}

		/**
		 * Returns the custom CSS block HTML, or empty string if no custom CSS is set.
		 *
		 * @return string
		 */
		private function render_custom_css()
		{
			$custom_css = $this->the_settings['custom_css'];

			if( !$custom_css )
			{
				$custom_css = '';
			}

		    // Inline notify styles
		    $notify_styles = array();

		    $_inline_bg    = ( preg_match( '/^#[0-9a-fA-F]{3,6}$/', $this->the_settings['map_inline_notify_background'] ) ) ? $this->the_settings['map_inline_notify_background'] : '';
		    $_inline_color = ( preg_match( '/^#[0-9a-fA-F]{3,6}$/', $this->the_settings['map_inline_notify_color'] ) )        ? $this->the_settings['map_inline_notify_color']        : '';

		    if( $_inline_bg )
		    {
		        $notify_styles[] = 'background: ' . $_inline_bg . ';';
		    }
		    if( $_inline_color )
		    {
		        $notify_styles[] = 'color: ' . $_inline_color . ';';
		    }
		    if( count( $notify_styles ) > 0 )
		    {
		        $custom_css .= '.map_custom_notify { ' . implode( ' ', $notify_styles ) . ' }';
		    }

			return '<style type="text/css">'.esc_attr( $custom_css ).'</style>'.PHP_EOL;
		}

		/**
		 * Returns the customer image block, or the given fallback if not applicable.
		 *
		 * @param string $new_size
		 * @param string $fallback
		 * @return string
		 */
		private function render_custom_image( $new_size, $fallback )
		{
			$s = $this->the_settings;

			if( $new_size !== 'mapSizeWideBranded' ) return $fallback;
			if( !( isset( $s['pa'] ) && $s['pa'] ) ) return $fallback;
			if( isset( $this->rconfig['expired_60_days'] ) && $this->rconfig['expired_60_days'] ) return $fallback;
			if( !isset( $s['banner_image_id'] ) || !is_scalar( $s['banner_image_id'] ) ) return $fallback;

			$id = MyAgilePrivacy::intvalPhp8( $s['banner_image_id'] );

			if( $id <= 0 || !MAP_Banner_Image::renderable( $id ) ) return $fallback;

			$src = wp_get_attachment_image_src( $id, 'full' );

			if( !is_array( $src ) || empty( $src[0] ) || !is_string( $src[0] ) ) return $fallback;

			$srcset = wp_get_attachment_image_srcset( $id, 'full' );

			return
				'<div class="map_branded-box map_branded-custom">'.
					'<img class="map_branded-img skip-lazy no-lazy" data-no-lazy="1" data-skip-lazy="1"'.
						' src="'.esc_url( $src[0] ).'"'.
						( ( is_string( $srcset ) && $srcset !== '' ) ? ' srcset="'.esc_attr( $srcset ).'"' : '' ).
						' sizes="'.esc_attr( '(max-width: 450px) 160px, (max-width: 1024px) 150px, 300px' ).'"'.
						' width="'.esc_attr( isset( $src[1] ) ? MyAgilePrivacy::intvalPhp8( $src[1] ) : 300 ).'"'.
						' height="'.esc_attr( isset( $src[2] ) ? MyAgilePrivacy::intvalPhp8( $src[2] ) : 141 ).'"'.
						' alt="'.esc_attr( MAP_Banner_Image::alt( $id ) ).'"'.
						' loading="lazy" decoding="async">'.
				'</div>';
		}
	}
}

// --- instantiate and render ---

$renderer = new MyAgilePrivacyBannerRenderer(
	$the_settings,
	$rconfig,
	$the_translations,
	$current_lang,
	$is_polylang_enabled,
	$is_wpml_enabled,
	$clarity_consent_mode_consents,
	$microsoft_consent_mode_consents,
	$consent_mode_consents,
	$this
);

return $renderer->render();