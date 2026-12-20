(function( $ ) {
	'use strict';

	var map_backend_prefix = '[MAP_BACKEND] ';

	$(function() {

		try {

			console.debug( map_backend_prefix + 'backend init start');

			$( document ).ready(function(){

				console.debug( map_backend_prefix + 'dom ready');

				//for policy and cookies and other inline elements
				var $my_agile_privacy_backend_inline = $( '.my_agile_privacy_backend_inline' );

				//for generic panels
				var $my_agile_privacy_backend = $( '#my_agile_privacy_backend' );

				var reload_at_afterfinish = false;


				if( $my_agile_privacy_backend_inline.length )
				{
					console.debug( map_backend_prefix + '#my_agile_privacy_backend_inline context');

					if( $my_agile_privacy_backend_inline.hasClass( 'map_text_edit') )
					{
						console.debug( map_backend_prefix + '.map_text_edit inline subcontext');

						//policy unlock edit
						$('.map-do-edit-this-text', $my_agile_privacy_backend_inline ).bind( 'click', function(){

							$( '.map-text-quickview', $my_agile_privacy_backend_inline ).addClass( 'displayNone' );
							$( '.map-wrap-editor', $my_agile_privacy_backend_inline ).removeClass( 'displayNone' );
						});
					}

					if( $my_agile_privacy_backend_inline.hasClass( 'map_cookie_edit') )
					{
						console.debug( map_backend_prefix + '.map_cookie_edit inline subcontext');

						$( '#title' ).hide();
						$( '#title-prompt-text' ).hide();
					}
				}

				if( $my_agile_privacy_backend.length )
				{
					console.debug( map_backend_prefix + '#my_agile_privacy_backend context');

					$my_agile_privacy_backend.bind( 'mapDomLoaded', function(){

						var $loadingMessage = $( '.loadingMessage' );
						var $loadingWrapper = $( '.loadingWrapper' );

						$loadingMessage.addClass( 'displayNone' );
						$loadingWrapper.removeClass( 'displayNone' );
					});

					if( document.readyState === 'complete' )
					{
						$my_agile_privacy_backend.trigger( 'mapDomLoaded' );
					}
					else
					{
						$( window ).on( 'load', function() {

							$my_agile_privacy_backend.trigger( 'mapDomLoaded' );
						});
					}

					setTimeout(function(){

						$my_agile_privacy_backend.trigger( 'mapDomLoaded' );

					}, 30000 );

					$( ':input[name="license_code_field"]' ).bind( 'change keyup', function(){
						reload_at_afterfinish = true;
					});

					var $input = $( ':input.hideShowInput', $my_agile_privacy_backend );

					if( $input.length )
					{
						console.debug( map_backend_prefix + '.initInputHideShowWrapper context' );

						$input.each(function(){

							var $this = $( this );

							$this.bind( 'change', function(){

								var $this = $( this );
								var hide_show_ref = $this.attr( 'data-hide-show-ref' );

								//meaning is for radio
								var meaning = $this.attr( 'data-meaning' );

								var $ref = $( '.' + hide_show_ref);

								if( $this.is( 'input[type="checkbox"]' ) )
								{
									if( $this.is( '.reverseHideShow' ) )
									{
										var $alt_ref = $( '.' + hide_show_ref +'_reverse' );

										if( $this.is( ':checked' ) )
										{
											$ref.addClass( 'displayNone' );

											if( $alt_ref.length ) $alt_ref.removeClass( 'displayNone' );
										}
										else
										{
											$ref.removeClass( 'displayNone' );

											if( $alt_ref.length ) $alt_ref.addClass( 'displayNone' );
										}
									}
									else
									{
										if( $this.is( ':checked' ) )
										{
											$ref.removeClass( 'displayNone' );
										}
										else
										{
											$ref.addClass( 'displayNone' );
										}
									}
								}
								else if( $this.is( 'input[type="radio"]' ) )
								{
									if( $this.is( ':checked' ) )
									{
										if( meaning == "1" )
										{
											$ref.removeClass( 'displayNone' );
										}
										else
										{
											$ref.addClass( 'displayNone' );
										}
									}
									else
									{
										if( meaning == "1" )
										{
											$ref.addClass( 'displayNone' );
										}
										else
										{
											$ref.removeClass( 'displayNone' );
										}
									}
								}
								else if( $this.is( 'select' ) )
								{
									var value = $this.val();

									$ref.addClass( 'displayNone' );

									var $target = $( '.' + hide_show_ref + '[data-value~="' + value + '"]' );
									$target.removeClass( 'displayNone' );
								}


							}).trigger( 'change' );
						});
					}


					//copies text without the clipboard api, inside the given container if any
					var map_widget_legacy_copy = function( the_text, on_done, on_fail, container )
					{
						var el = document.createElement( 'textarea' );
						var parent = container || document.body;

						el.value = the_text;
						el.setAttribute( 'readonly', '' );
						el.style.position = 'absolute';
						el.style.left = '-9999px';

						parent.appendChild( el );
						el.select();

						var ok = false;

						try { ok = document.execCommand( 'copy' ); } catch( e ) { ok = false; }

						parent.removeChild( el );

						if( ok ) { on_done(); }
						else if( on_fail ) { on_fail(); }
					};

					var init_generic_options = false;

					if( $my_agile_privacy_backend.hasClass( 'MAP_policyWrapperEdit' ) || $my_agile_privacy_backend.hasClass( 'MAP_cookieWrapperEdit' ) )
					{
						init_generic_options = true;

						console.debug( map_backend_prefix + '.MAP_policyWrapperEdit / .MAP_cookieWrapperEdit context');

						//check for active license
						var data = {
							action: 'check_license_status',
							security : map_ajax?.security
						};

						jQuery.post( map_ajax.ajax_url, data, function( response )
						{
							if( !response.success )
							{
								jQuery('#my_agile_privacy_backend.MAP_policyWrapperEdit .forbiddenWarning' ).removeClass( 'd-none' );
								jQuery('#my_agile_privacy_backend.MAP_policyWrapperEdit .checkForbiddenArea' ).addClass( 'forbiddenArea' );


								jQuery('#my_agile_privacy_backend.MAP_cookieWrapperEdit .forbiddenWarning' ).removeClass( 'd-none' );
								jQuery('#my_agile_privacy_backend.MAP_cookieWrapperEdit .checkForbiddenArea' ).addClass( 'forbiddenArea' );

							}
						}, 'json' );

						//reconsent widget snippet: reveal, language switch, copy
						var $map_widget_generator = $( '.map-widget-generator', $my_agile_privacy_backend );

						if( $map_widget_generator.length )
						{
							$( '.map-widget-generate-btn', $map_widget_generator ).on( 'click', function(){

								$( '.map-widget-panel', $map_widget_generator ).toggleClass( 'displayNone' );
							});

							$( '.map-widget-lang-select', $map_widget_generator ).on( 'change', function(){

								var the_lang = $( this ).val();

								$( '.map-widget-snippet', $map_widget_generator ).each(function(){

									$( this ).toggleClass( 'displayNone', $( this ).attr( 'data-map-widget-lang' ) !== the_lang );
								});
							});

							$( '.map-widget-copy-btn', $map_widget_generator ).on( 'click', function(){

								var $btn = $( this );
								var $code = $( '.map-widget-snippet:not(.displayNone) code', $map_widget_generator ).first();

								if( !$code.length ) { return; }

								var the_text = $code.get( 0 ).textContent;
								var confirm_label = $btn.attr( 'data-map-widget-copied' );
								var original_label = $btn.text();

								var show_confirm = function()
								{
									if( !confirm_label ) { return; }

									$btn.text( confirm_label );

									window.setTimeout(function(){ $btn.text( original_label ); }, 2000 );
								};

								if( window.navigator && navigator.clipboard && navigator.clipboard.writeText )
								{
									navigator.clipboard.writeText( the_text ).then( show_confirm, function(){

										map_widget_legacy_copy( the_text, show_confirm );
									});
								}
								else
								{
									map_widget_legacy_copy( the_text, show_confirm );
								}
							});
						}

					}

					if( $my_agile_privacy_backend.hasClass( 'cookieWrapperView' ) )
					{
						console.debug( map_backend_prefix + '.cookieWrapperView context');
					}

					if( $my_agile_privacy_backend.hasClass( 'policyWrapperView' ) )
					{
						console.debug( map_backend_prefix + '.policyWrapperView context');
					}

					if( $my_agile_privacy_backend.hasClass( 'genericOptionsWrapper' ) )
					{
						init_generic_options = true;

						console.debug( map_backend_prefix + '.genericOptionsWrapper context');

						if( typeof $.fn.wpColorPicker === 'function' )
						{
							$( '.wpColorPicker' ).wpColorPicker();
						}

						var $is_cookie_policy_url_field = $( ':input[name="is_cookie_policy_url_field"]' );

						$is_cookie_policy_url_field.bind( 'change', function( e ){

							e.stopPropagation();

							var $is_cookie_policy_url_yes_detail = $( '.is_cookie_policy_url_yes_detail' );
							var $is_cookie_policy_url_no_detail = $( '.is_cookie_policy_url_no_detail' );

							var $this = $( this );

							if( $this.is( ':checked' ) )
							{
								var val = $this.val();

								if( val == 'true' )
								{
									$is_cookie_policy_url_yes_detail.removeClass( 'displayNone' );
									$is_cookie_policy_url_no_detail.addClass( 'displayNone' );
								}
								else
								{
									$is_cookie_policy_url_yes_detail.addClass( 'displayNone' );
									$is_cookie_policy_url_no_detail.removeClass( 'displayNone' );
								}
							}

						}).trigger( 'change' );


						var $is_personal_data_policy_url_field = $( ':input[name="is_personal_data_policy_url_field"]' );

						$is_personal_data_policy_url_field.bind( 'change', function( e ){

							console.debug( map_backend_prefix + 'change is_personal_data_policy_url_field event');

							e.stopPropagation();

							var $is_personal_data_policy_url_yes_detail = $( '.is_personal_data_policy_url_yes_detail' );
							var $is_personal_data_policy_url_no_detail = $( '.is_personal_data_policy_url_no_detail' );

							var $this = $( this );

							if( $this.is( ':checked' ) )
							{
								var val = $this.val();

								if( val == 'true' )
								{
									$is_personal_data_policy_url_yes_detail.removeClass( 'displayNone' );
									$is_personal_data_policy_url_no_detail.addClass( 'displayNone' );
								}
								else
								{
									$is_personal_data_policy_url_yes_detail.addClass( 'displayNone' );
									$is_personal_data_policy_url_no_detail.removeClass( 'displayNone' );
								}
							}

						}).trigger( 'change' );

						$( '.changeLicenseCode' ).bind( 'click', function( e ){

							e.preventDefault();

							var $license_code_field = $( ':input[name="license_code_field"]' );
							var $license_code_wrapper = $( '.license_code_wrapper' );
							var $hide_code_wrapper = $( '.hide_code_wrapper' );

							$license_code_field.prop( 'disabled', false );
							$license_code_field.val( '' );
							$license_code_wrapper.removeClass( 'd-none' );
							$hide_code_wrapper.addClass( 'd-none' );

						});

						$( '#map_user_settings_form' ).submit( function(e){

							e.preventDefault();
							var $this = $( this );

							// the form skips native validation: a field in a hidden tab would block the save silently
							$this.find( 'input[required]' ).each( function(){

								if( $.trim( this.value ) === '' ) this.value = '';
							});

							var map_invalid_field = $this.find( 'input, select, textarea' ).filter( function(){

								return typeof this.checkValidity === 'function' && !this.checkValidity();
							}).get( 0 );

							if( map_invalid_field )
							{
								var map_report_invalid = function(){

									map_invalid_field.focus();
									map_invalid_field.reportValidity();
								};

								var $map_invalid_pane = $( map_invalid_field ).closest( '.tab-pane' );
								var map_invalid_tab = $map_invalid_pane.length ? $( '[data-bs-target="#' + $map_invalid_pane.attr( 'id' ) + '"]', $my_agile_privacy_backend ).get( 0 ) : null;

								if( map_invalid_tab && !$map_invalid_pane.hasClass( 'active' ) )
								{
									map_invalid_tab.addEventListener( 'shown.bs.tab', map_report_invalid, { once: true } );
									bootstrap.Tab.getOrCreateInstance( map_invalid_tab ).show();
								}
								else
								{
									map_report_invalid();
								}

								return;
							}

							var data = $this.serialize();
							var url = $this.attr( 'action' );

							var $reset_settings = $( '#reset_settings', $this );

							if( ( $reset_settings.length && $reset_settings.is( ':checked' ) ) || $this.hasClass( 'reload_at_afterfinish' ) )
							{
								reload_at_afterfinish = true;
							}

							var $submit_button = $this.find( 'input[type="submit"]' );
							var $fake_submit_buttons = $( this ).find( '.fake-save-button' );

							var $brief_wrapper = $( '.brief_wrapper' );
							var $last_sync_field = $( 'input[name="last_sync_field"]' );
							var $license_user_status_field = $( 'input[name="license_user_status_field"]' );
							var $customer_email = $( 'input[name="customer_email_field"]' );
							var $summary_text = $( ':input[name="summary_text_field"]' );
							var $license_name_field = $( '#license_name_field' );
							var $license_name_wrapper = $( '.license_name_wrapper' );

							var $premium_pills = $( '#my_agile_privacy_backend .nav-pills .nav-link.premium' );
							var $premium_pills_content = $( 'div', $premium_pills );
							var $premium_badge = $( '.badge', $premium_pills );
							var $forbiddenWarning = $( '#my_agile_privacy_backend .forbiddenWarning');
							var $forbiddenArea = $( '#my_agile_privacy_backend .forbiddenArea');

							var $license_code_wrapper = $( '.license_code_wrapper' );
							var $hide_code_wrapper = $( '.hide_code_wrapper' );
							var $lc_owner_description = $( '.lc_owner_description' );
							var $lc_owner_email_wrapper = $( '.lc_owner_email_wrapper' );
							var $lc_owner_website_wrapper = $( '.lc_owner_website_wrapper' );
							var $lc_owner_email = $( '.lc_owner_email' );
							var $lc_owner_website = $( '.lc_owner_website' );

							//console.log( data );

							$submit_button.css( {'opacity':'.6','cursor':'default'} ).prop( 'disabled', true );
							$fake_submit_buttons.css( {'opacity':'.6','cursor':'default'} ).prop( 'disabled', true );

							$( '.map_wait' ).fadeIn();

							$.ajax({
								url : url,
								type : 'POST',
								data : data,
								success : function( data )
								{
									//console.log( data );

									$submit_button.css({ 'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );
									$fake_submit_buttons.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									$( '.map_wait' ).fadeOut();

									if( data.license_valid )
									{
										if( data.grace_period )
										{
											$license_user_status_field.removeClass( 'warning_style success_style grace_period_style' ).addClass( 'grace_period_style' );
										}
										else
										{
											$license_user_status_field.removeClass( 'warning_style success_style grace_period_style' ).addClass( 'success_style' );
										}

										$premium_pills.removeClass( 'disabled' );
										$premium_pills_content.removeClass( 'opacity-50' );
										$premium_badge.addClass( 'd-none' );
										$forbiddenWarning.addClass( 'd-none' );
										$forbiddenArea.removeClass( 'forbiddenArea' );

										if( data.lc_hide_local == 1 )
										{
											$license_code_wrapper.addClass( 'd-none' );
											$hide_code_wrapper.removeClass( 'd-none' );
											$lc_owner_description.text( data.lc_owner_description );

											if( data.lc_owner_email )
											{
												var $owner_email_link = $( '<a>' ).attr( 'target', 'blank' ).text( data.lc_owner_email );
												$owner_email_link.attr( 'href', 'mailto:' + data.lc_owner_email );

												$lc_owner_email.empty().append( $owner_email_link );
												$lc_owner_email_wrapper.removeClass( 'd-none' );
											}
											else
											{
												$lc_owner_email_wrapper.addClass( 'd-none' );
											}

											if( data.lc_owner_website && /^https?:\/\//i.test( data.lc_owner_website ) )
											{
												var $owner_website_link = $( '<a>' ).attr( 'target', 'blank' ).text( data.lc_owner_website );
												$owner_website_link.attr( 'href', data.lc_owner_website );

												$lc_owner_website.empty().append( $owner_website_link );
												$lc_owner_website_wrapper.removeClass( 'd-none' );
											}
											else
											{
												$lc_owner_website_wrapper.addClass( 'd-none' );
											}
										}
										else
										{
											$license_code_wrapper.removeClass( 'd-none' );
											$hide_code_wrapper.addClass( 'd-none' );

											$lc_owner_email_wrapper.addClass( 'd-none' );
											$lc_owner_website_wrapper.addClass( 'd-none' );

											$lc_owner_description.html( '' );
											$lc_owner_email.html( '' );
											$lc_owner_website.html( '' );
										}
									}
									else
									{
										$license_user_status_field.removeClass( 'warning_style success_style grace_period_style' ).addClass( 'warning_style' );

										$premium_pills.addClass( 'disabled' );
										$premium_pills_content.addClass( 'opacity-50' );
										$premium_badge.removeClass( 'd-none' );

										$license_code_wrapper.removeClass( 'd-none' );
										$hide_code_wrapper.addClass( 'd-none' );

										$lc_owner_email_wrapper.addClass( 'd-none' );
										$lc_owner_website_wrapper.addClass( 'd-none' );

										$lc_owner_description.html( '' );
										$lc_owner_email.html( '' );
										$lc_owner_website.html( '' );
									}

									$license_user_status_field.val( data.license_user_status );

									if( data.license_name )
									{
										$license_name_field.val( data.license_name );
										$license_name_wrapper.removeClass( 'd-none' );
									}
									else
									{
										$license_name_field.val( '' );
										$license_name_wrapper.addClass( 'd-none' );
									}

									if( data.summary_text )
									{
										$brief_wrapper.removeClass( 'displayNone displayBlock' ).addClass( 'displayBlock' );

										$customer_email.val( data.customer_email );
										$summary_text.val( data.summary_text )
									}
									else
									{
										$brief_wrapper.removeClass( 'displayNone displayBlock' ).addClass( 'displayNone' );

										$customer_email.val( '' );
										$summary_text.val( '' );
									}

									if( !data?.sync_busy )
									{
										$last_sync_field.val( 'right now' );
									}

									$submit_button.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									if( !!data?.with_missing_fields )
									{
										map_pupup_notify.warning( map_settings_warning_text );
									}
									else if( !!data?.sync_busy_message || !!data?.consent_reset_failed_message )
									{
										map_pupup_notify.warning( data.sync_busy_message || data.consent_reset_failed_message );
									}
									else if( !!data?.ab_locked_message )
									{
										map_pupup_notify.warning( data.ab_locked_message );
									}
									else if( !!data?.banner_image?.message )
									{
										map_pupup_notify.warning( data.banner_image.message );
									}
									else
									{
										map_pupup_notify.success( map_settings_success_text );
									}

									document.dispatchEvent( new CustomEvent( 'myagileprivacy_admin_settings_saved', { detail : data } ) );

									//topbar update
									if( !!data?.cookie_shield_raw_status )
									{
										$( '#wp-admin-bar-map_cookieshield' ).removeClass().addClass( data.cookie_shield_raw_status );

										$( '#wp-admin-bar-map_cookieshield .map_cookieshield_text_status' ).html( 'Cookie Shield: ' +data.cookie_shied_value );
									}

									//unset "critical" checkbox
									jQuery( ':input.uncheck_on_send', $my_agile_privacy_backend).each(function(){

										var $this = jQuery( this );

										$this.prop('checked', false );
									});


									if( reload_at_afterfinish )
									{
										setTimeout( function(){
											location.reload();
										}, 200 );
									}

								},
								error:function ()
								{
									$submit_button.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									map_pupup_notify.error( map_settings_error_message_text );
								}
							});
						});
					}

					if( $my_agile_privacy_backend.hasClass( 'backupRestoreWrapper' ) )
					{
						init_generic_options = true;

						console.debug( map_backend_prefix + '.backupRestoreWrapper context');

						$( '#map_user_settings_form' ).submit( function(e){

							e.preventDefault();
							var $this = $( this );

							//destructive action guard: "Clean All Cookie" drops every configured cookie
							if( $this.find( 'input[name="reset_cookie_settings"]' ).val() == '1' )
							{
								if( typeof map_confirm_clean_cookies_text !== 'undefined' && !confirm( map_confirm_clean_cookies_text ) )
								{
									return false;
								}
							}

							if( $this.hasClass( 'reload_at_afterfinish' ) )
							{
								reload_at_afterfinish = true;
							}

							var data = $this.serialize();
							var url = $this.attr( 'action' );

							var $submit_button = $this.find( 'input[type="submit"]' );
							var $fake_submit_buttons = $( this ).find( '.fake-save-button' );

							//console.log( data );

							$submit_button.css( {'opacity':'.6','cursor':'default'} ).prop( 'disabled', true );
							$fake_submit_buttons.css( {'opacity':'.6','cursor':'default'} ).prop( 'disabled', true );

							$( '.map_wait' ).fadeIn();

							$.ajax({
								url : url,
								type : 'POST',
								data : data,
								success : function( data )
								{
									//console.log( data );

									$submit_button.css({ 'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );
									$fake_submit_buttons.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									$( '.map_wait' ).fadeOut();

									$submit_button.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									if( !!data?.with_missing_fields )
									{
										map_pupup_notify.warning( map_settings_warning_text );
									}
									else
									{
										map_pupup_notify.success( map_settings_success_text );
									}

									document.dispatchEvent( new CustomEvent( 'myagileprivacy_admin_settings_saved', { detail : data } ) );

									if( reload_at_afterfinish )
									{
										setTimeout( function(){
											location.reload();
										}, 200 );
									}

								},
								error:function ()
								{
									$submit_button.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									map_pupup_notify.error( map_settings_error_message_text );
								}
							});
						});

					}

					if( $my_agile_privacy_backend.hasClass( 'dashboardOptionsWrapper' ) )
					{
						init_generic_options = true;

						console.debug( map_backend_prefix + '.dashboardOptionsWrapper context');

						reload_at_afterfinish = true;

						var isDirty = false;

 						// Mark the page as "dirty" when the user interacts with fields
						$my_agile_privacy_backend
							.on( 'input.unsaved change.unsaved keyup.unsaved keydown.unsaved', 'input, textarea, select', function() {
								isDirty = true;
							});

						$( window ).on( 'beforeunload.unsaved', function( e ) {
							if (!isDirty) return;
							e.preventDefault();
							e.returnValue = map_leaveout_text;
							return map_leaveout_text;
						});

						$( '#map_user_settings_form' ).submit( function( e ){

							isDirty = false;

							e.preventDefault();
							var $this = $( this );
							var data = $this.serialize();
							var url = $this.attr( 'action' );

							var $submit_button = $this.find( 'input[type="submit"]' );
							var $fake_submit_buttons = $( this ).find( '.fake-save-button' );

							//console.log( data );

							$submit_button.css( {'opacity':'.6','cursor':'default'} ).prop( 'disabled', true );
							$fake_submit_buttons.css( {'opacity':'.6','cursor':'default'} ).prop( 'disabled', true );

							$( '.map_wait' ).fadeIn();

							$.ajax({
								url : url,
								type : 'POST',
								data : data,
								success : function( data )
								{
									//console.log( data );

									$submit_button.css({ 'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );
									$fake_submit_buttons.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									$( '.map_wait' ).fadeOut();

									$submit_button.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									if( !!data?.with_missing_fields )
									{
										map_pupup_notify.warning( map_settings_warning_text );
									}
									else
									{
										map_pupup_notify.success( map_settings_success_text );
									}

									document.dispatchEvent( new CustomEvent( 'myagileprivacy_admin_settings_saved', { detail : data } ) );

									if( reload_at_afterfinish )
									{
										setTimeout( function(){
											location.reload();
										}, 200 );
									}

								},
								error:function ()
								{
									$submit_button.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									map_pupup_notify.error( map_settings_error_message_text );
								}
							});
						});

						// restore the wizard state persisted before the post-save reload
						var map_step_match = /^#map-step-([A-Za-z]+)$/.exec( window.location.hash );

						if( map_step_match )
						{
							var $map_step_button = $( '[data-bs-target="#collapse' + map_step_match[1] + '"]', $my_agile_privacy_backend ).first();

							if( $map_step_button.length && !$( '#collapse' + map_step_match[1] ).hasClass( 'show' ) )
							{
								$map_step_button.trigger( 'click' );
							}
						}

						// persist the open step through the reload ( non-element-id token )
						$( '#map_user_settings_form' ).on( 'submit', function(){

							try{

								var map_open_step = $( '.accordion-collapse.show', $my_agile_privacy_backend ).attr( 'id' );

								if( map_open_step )
								{
									window.location.hash = '#map-step-' + map_open_step.replace( 'collapse', '' );
								}
							}
							catch( error )
							{
								console.error( error );
							}
						});

						// a pending license code is submitted before leaving the step
						var $map_license_save_wrapper = $( '.map-license-save-wrapper', $my_agile_privacy_backend );
						var $map_step_buttons = $( '#settingsAccordion .accordion-button', $my_agile_privacy_backend );

						$( ':input[name="license_code_field"]', $my_agile_privacy_backend ).on( 'change keyup', function(){

							$map_license_save_wrapper.removeClass( 'displayNone' );
							$map_step_buttons.prop( 'disabled', true );
						});

						$( '#map-license-save', $my_agile_privacy_backend ).on( 'click', function(){

							$map_step_buttons.prop( 'disabled', false );

							$( '#map_user_settings_form' ).submit();
						});
					}

					if( $my_agile_privacy_backend.hasClass( 'translationsWrapper' ) )
					{
						init_generic_options = true;

						console.debug( map_backend_prefix + '.translationsWrapper context');

						$( 'span[data-edit]', $my_agile_privacy_backend )
							.on( 'keydown', function( e ) {
								const key = e.key || e.originalEvent.key;
								const code = e.which || e.keyCode;

								if( key === 'Enter' || code === 13 )
								{
									e.preventDefault();
									$( this ).trigger( 'click' );
								} else if( key === ' ' || code === 32 )
								{
									e.preventDefault(); // prevents scroll
									$( this ).data( 'spacePressed', true );
								}
							})
							.on( 'keyup', function( e ) {
								const key = e.key || e.originalEvent.key;
								const code = e.which || e.keyCode;

								if( ( key === ' ' || code === 32 ) && $( this ).data('spacePressed') )
								{
									$( this ).removeData( 'spacePressed' );
									$( this ).trigger( 'click' );
								}
							})
							.on('blur', function() {
								$( this ).removeData( 'spacePressed' );
							});

						$('.reset_lang_values').each( function(){

							var $button = $(this);
							$button.click( function(e)
							{
								e.preventDefault();

								if( confirm( map_confirm_lang_reset_text ) )
								{
									var $container = $button.closest( '.lang-panel' );
									var all_input = $( ':input[name^="translations"]', $container);
									all_input.val('');

									$( '#map_user_settings_form' ).data( 'map_reloadPage', true );

									reload_at_afterfinish = true;
									$( '#map_user_settings_form' ).submit();
								}
							});
						});


						//bof translation edit in place
						var currentEditField;
						var editModal_element = document.getElementById( 'MAP_editModal' );

						if( editModal_element )
						{
							const modal = new bootstrap.Modal( editModal_element );
							$( '#my_agile_privacy_backend.translationsWrapper .text-preview [data-edit]' ).on( 'click', function() {

								var $this = $( this );

								console.debug( map_backend_prefix + 'Element clicked:', $this.attr('data-edit'));

								currentEditField = $this.attr( 'data-edit' );
								var inputType = $this.attr( 'data-input-type' ) || 'input';
								var currentValue = $( `input[name="${currentEditField}"]` ).val();

								let inputElement;
								if( inputType === 'textarea' )
								{
									inputElement = $( '<textarea>' ).addClass( 'form-control' ).val( currentValue );
								}
								else
								{
									inputElement = $( '<input>' ).attr( 'type', 'text' ).addClass( 'form-control' ).val( currentValue );
								}

								$( '.modal-body' ).empty().append( inputElement );
								modal.show();
							});

							$( '#my_agile_privacy_backend.translationsWrapper #saveChanges' ).on( 'click', function()
							{
								const newValue = $( '#my_agile_privacy_backend.translationsWrapper .modal-body .form-control').val();
								$( `input[name="${currentEditField}"]` ).val( newValue );
								$( `[data-edit="${currentEditField}"]` ).text( newValue );

								modal.hide();
							});
						}

						//eof translation edit in place

						$( '#map_user_settings_form' ).submit( function(e){

							e.preventDefault();
							var $this = $( this );
							var data = $this.serialize();
							var url = $this.attr( 'action' );

							var $submit_button = $this.find( 'input[type="submit"]' );
							var $fake_submit_buttons = $( this ).find( '.fake-save-button' );

							//console.log( data );

							$submit_button.css( {'opacity':'.6','cursor':'default'} ).prop( 'disabled', true );
							$fake_submit_buttons.css( {'opacity':'.6','cursor':'default'} ).prop( 'disabled', true );

							$( '.map_wait' ).fadeIn();

							$.ajax({
								url : url,
								type : 'POST',
								data : data,
								success : function( data )
								{
									//console.log( data );

									$submit_button.css({ 'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );
									$fake_submit_buttons.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									$( '.map_wait' ).fadeOut();

									$submit_button.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									if( !!data?.with_missing_fields )
									{
										map_pupup_notify.warning( map_settings_warning_text );
									}
									else
									{
										map_pupup_notify.success( map_settings_success_text );
									}

									document.dispatchEvent( new CustomEvent( 'myagileprivacy_admin_settings_saved', { detail : data } ) );

									if( reload_at_afterfinish )
									{
										setTimeout( function(){
											location.reload();
										}, 200 );
									}

								},
								error:function ()
								{
									$submit_button.css( {'opacity':'1','cursor':'pointer'} ).prop( 'disabled', false );

									map_pupup_notify.error( map_settings_error_message_text );
								}
							});
						});
					}

					if( $my_agile_privacy_backend.hasClass( 'siteAndPoliciesSettingsWrapper' ) )
					{
						console.debug( map_backend_prefix + '.siteAndPoliciesSettingsWrapper context');

						let currentStep = 1;
						const totalSteps = 6;

						// menu of the steps: saved percentage and step, highest step of this visit, save in progress
						let mapWizardSavedPercent = Math.max( 0, Math.min( 100, parseInt( $( '#policy_completion_percentage' ).val(), 10 ) || 0 ) );
						let mapWizardSavedStep = Math.round( mapWizardSavedPercent * totalSteps / 100 );
						let mapWizardMaxStep = 1;
						let mapWizardSaving = false;
						let mapWizardSayTimer = null;

						// Read regulation_config (support both local scope and window)
						let cfg = {};

						try
						{
							if( typeof regulation_config !== 'undefined' ) cfg = regulation_config;
						}
						catch ( error )
						{
							console.error( error );
						}

						if( !cfg || typeof cfg !== 'object' ) cfg = window.regulation_config || {};

						// Collects baseLocation + selected area keys (checked checkboxes), all lowercase and unique
						function collectSelectedAreas()
						{
							const $w = $my_agile_privacy_backend;

							const baseLocation = (($w.find( '[name="site_and_policy_settings[base_location]"]' ).val() || '') + '')
							.trim().toLowerCase() || null;
							const customerLocation = (($w.find( '[name="site_and_policy_settings[customer_location]"]' ).val() || '') + '')
							.trim().toLowerCase() || null;

							const set = new Set();

							if( baseLocation == 'us' )
							{
								( Array.isArray( cfg?.usa_sub_list ) ? cfg.usa_sub_list : [] ).forEach( ( value, index ) => {
									set.add( value );
								});
							}
							else
							{
								// Always include baseLocation if present
								if( baseLocation ) set.add( baseLocation );
							}

							// Only collect customer areas when the selector is "select_countries"
							if( customerLocation === 'select_countries' )
							{
								const re = /^site_and_policy_settings\[customer_area_([^\]]+)\]$/;
								$w.find( ':checkbox[name^="site_and_policy_settings[customer_area_"]' ).each( function()
									{
										const $chk = $( this );

										if( $chk.is( ':checked' ) )
										{
											const name = $chk.attr( 'name' ) || '';
											const m = name.match( re );
											if( m && m[1] ) set.add( String( m[1] ).toLowerCase() );
										}
									});
							}

							return { baseLocation, customerLocation, values: Array.from( set ) };
						}

						// Hides all .regulation_wrapper, then shows the matching ones or the error message
						function applyRegulationConfig()
						{
							const $w = $my_agile_privacy_backend;

							// Hide all wrappers and the error message first
							$w.find( '.regulation_wrapper, .regulation_wrapper_error_message' ).addClass( 'displayNone' );

							// Collect values and normalize to lowercase
							const { values, baseLocation } = collectSelectedAreas();
							const valueSet = new Set( values.map( v => String( v ).toLowerCase() ) );

							//console.log( valueSet );

							const toShowSet = new Set();

							// Match values against each list in regulation_config
							Object.keys( cfg ).forEach( listKey => {



								const list = Array.isArray( cfg[listKey] ) ? cfg[listKey] : [];
								const listLC = list.map( x => String( x ).toLowerCase() );

								// the GDPR card follows the EU among the countries or the location, as mapGdprSeat() reads it
								if( listKey == 'gdpr_like_list' )
								{
									if( valueSet.has( 'eu' ) || mapGdprSeat( baseLocation, listLC ) )
									{
										toShowSet.add( 'regulation_gdpr_like' );
									}

									return;
								}

								const hasMatch = listLC.some( code => valueSet.has( code ) );

								if( hasMatch )
								{
									const regulationKey = 'regulation_' + listKey.replace(/_list$/, '' );
									toShowSet.add( regulationKey );
								}

							});

							// Show all matching wrappers
							let shownCount = 0;

							//console.log( toShowSet );

							toShowSet.forEach( regKey => {

								const $targets = $w.find( `.regulation_wrapper[data-regulation="${regKey}"]` );
								if( $targets.length )
								{
									$targets.removeClass( 'displayNone' );
									shownCount += $targets.length;
								}
							});

							// If nothing is shown, display the error message
							if( shownCount === 0 )
							{
								$w.find( '.regulation_wrapper_error_message' ).removeClass( 'displayNone' );
							}

							mapStep2Refresh();
							mapPeRefresh();
							mapUsqRefresh();
						}

						//step 2: the boxes below the cards, the national cards open by location, the row without regulations
						const $mapStep2 = $( '#step-2', $my_agile_privacy_backend );
						const mapStep2Pa = $mapStep2.attr( 'data-map-pa' ) === '1';
						const mapStep2BoxKeys = { us: 'us_no_state_law' };
						const mapStep2Eea = ( $mapStep2.attr( 'data-map-eea' ) || '' ).split( ',' ).filter( Boolean );
						let mapGdprTicked = $( '#regulation_gdpr_like', $mapStep2 ).prop( 'checked' ) === true;
						let mapStep2NoneShown = null;
						let mapStep2Missing = '';

						//true when the location shows the GDPR card
						function mapGdprSeat( base, listLC )
						{
							if( !base || listLC.indexOf( base ) === -1 ) return false;
							if( !mapStep2Pa || mapGdprTicked || base === 'sm' || mapStep2Eea.indexOf( base ) !== -1 ) return true;

							return ![ 'gdpr_gb_list', 'lpd_list', 'lgpd_list', 'pipeda_list' ].some( function( k ){
								return Array.isArray( cfg[ k ] ) && cfg[ k ].map( x => String( x ).toLowerCase() ).indexOf( base ) !== -1;
							});
						}

						//the card of the law of the location, empty when the location has none
						function mapStep2SeatCard()
						{
							const base = mapStep2Base();
							let key = '';

							if( base === 'sm' || mapStep2Eea.indexOf( base ) !== -1 ) key = 'regulation_gdpr_like';
							else if( base === 'br' ) key = 'regulation_lgpd';
							else if( base === 'ch' ) key = 'regulation_lpd';
							else if( base === 'ca' ) key = 'regulation_pipeda';
							else if( base === 'gb' ) key = mapStep2Pa ? 'regulation_gdpr_gb' : 'regulation_gdpr_like';

							return key ? $mapStep2.find( '.regulation_wrapper[data-regulation="' + key + '"]' ) : $();
						}

						function mapStep2Base()
						{
							return ( ( $( '#base_location', $mapStep2 ).val() || '' ) + '' ).trim().toLowerCase();
						}

						//mirror of MyAgilePrivacyRegulationHelper::isUsAreaSelected()
						function mapUsAudience()
						{
							if( mapStep2Base() === 'us' ) return true;
							if( ( $( '#customer_location', $mapStep2 ).val() || '' ) === 'my_country' ) return false;

							return $mapStep2.find( ':checkbox[name^="site_and_policy_settings[customer_area_"]' ).filter( function(){
								const m = /^site_and_policy_settings\[customer_area_([^\]]+)\]$/.exec( this.name || '' );
								return !!m && [ 'eu', 'gb', 'us', 'ch', 'ca', 'br' ].indexOf( m[1] ) === -1 && this.checked;
							}).length > 0;
						}

						function mapStep2Shown( el )
						{
							return !$( el ).closest( '.displayNone' ).length;
						}

						//the checkbox of a card that the owner can tick now
						function mapStep2Checkable( $wrapper )
						{
							const $box = $wrapper.find( '.card-footer input[type="checkbox"]' );

							return mapStep2Shown( $wrapper ) && $box.length && !$box.prop( 'disabled' ) && !$box.closest( '.d-none' ).length;
						}

						function mapStep2Wrappers()
						{
							return $mapStep2.find( '.regulation_wrapper' ).filter( function(){ return mapStep2Shown( this ); } );
						}

						//which box is offered: 'us' or ''
						function mapStep2BoxCode()
						{
							const base = mapStep2Base();

							if( base === 'us' || ( ( base === 'unsupported' || mapStep2Pa ) && mapUsAudience() ) )
							{
								return mapStep2Wrappers().filter( '[data-map-prof]' ).length ? 'us' : '';
							}

							return '';
						}

						//the cards a box excludes
						function mapStep2BoxCards( code )
						{
							return ( code === 'us' ) ? mapStep2Wrappers().filter( '[data-map-prof]' ) : $();
						}

						function mapStep2Say( text )
						{
							const $live = $( '#map_step2_live', $mapStep2 );

							$live.text( '' );
							window.setTimeout( function(){ $live.text( text ); }, 50 );
						}

						function mapStep2Refresh()
						{
							if( !$mapStep2.length ) return;

							const base = mapStep2Base();

							// national cards that can be ticked
							$mapStep2.find( '.regulation_wrapper[data-map-seat]' ).each( function(){
								const $wrapper = $( this );
								const open = mapStep2Pa || $wrapper.attr( 'data-map-seat' ) === base;

								$wrapper.find( '.policy-card' ).attr( 'data-clickable', open ? 'true' : 'false' );
								$wrapper.find( '.card-footer .styled_radio' ).toggleClass( 'd-none', !open );
								$wrapper.find( '.forbiddenWarning' ).toggleClass( 'd-none', open );
							});

							const code = mapStep2BoxCode();

							$mapStep2.find( '.map-step2-box' ).each( function(){
								$( this ).toggleClass( 'displayNone', $( this ).attr( 'data-map-box' ) !== code );
							});

							// the line on small businesses is not for the "Other" location
							const $usMore = $( '#us_no_state_law_more', $mapStep2 );
							const usMore = ( code === 'us' && base !== 'unsupported' );

							$usMore.toggleClass( 'displayNone', !usMore );
							$( '#us_no_state_law', $mapStep2 ).attr( 'aria-describedby', 'us_no_state_law_help' + ( usMore ? ' us_no_state_law_more' : '' ) + ' us_no_state_law_still' );

							const $shown = mapStep2Wrappers();
							const checkable = $shown.filter( function(){ return mapStep2Checkable( $( this ) ); } ).length > 0;
							const none = ( base === 'unsupported' && !checkable && !code );

							$( '#map_step2_none', $mapStep2 ).toggleClass( 'displayNone', !none );
							$( '#map_step2_cards_intro', $mapStep2 ).toggleClass( 'displayNone', !$shown.length );

							// the guide link above the cards, only while the country list that carries it is closed
							const countriesOpen = ( $( '#customer_location', $mapStep2 ).val() || '' ) === 'select_countries';
							$( '#map_step2_us_guide', $mapStep2 ).toggleClass( 'displayNone', !( !countriesOpen && mapUsAudience() && $shown.filter( '[data-map-prof]' ).length > 0 ) );

							if( mapStep2NoneShown !== null && none && !mapStep2NoneShown )
							{
								mapStep2Say( $( '#map_step2_none', $mapStep2 ).text() );
							}

							mapStep2NoneShown = none;
						}

						//a ticked box clears the cards it excludes, a ticked card clears the box
						$mapStep2.on( 'change', 'input[data-map-box-check]', function(){

							if( !this.checked ) return;

							const code = $( this ).attr( 'data-map-box-check' );
							let cleared = 0;

							mapStep2BoxCards( code ).each( function(){
								const $wrapper = $( this );
								const $card = $wrapper.find( '.card-footer input[type="checkbox"]' );

								if( mapStep2Checkable( $wrapper ) && $card.prop( 'checked' ) )
								{
									$card.prop( 'checked', false );
									cleared++;
								}
							});

							if( cleared )
							{
								applyRegulationConfig();
								mapStep2Say( map_step2_txt[ code + '_off' ] || '' );
							}
						});

						$mapStep2.on( 'change', '.regulation_wrapper .card-footer input[type="checkbox"]', function(){

							if( !this.checked ) return;

							if( this.id === 'regulation_gdpr_like' ) mapGdprTicked = true;

							const code = mapStep2BoxCode();
							const $box = code ? $( '#' + mapStep2BoxKeys[ code ], $mapStep2 ) : $();

							if( $box.prop( 'checked' ) && mapStep2BoxCards( code ).filter( $( this ).closest( '.regulation_wrapper' ) ).length )
							{
								$box.prop( 'checked', false );
								mapStep2Say( map_step2_txt.box_off );
							}
						});

						//a box saved together with its law: the law is kept, once the step is shown
						function mapStep2Reconcile()
						{
							const code = mapStep2BoxCode();
							const $box = code ? $( '#' + mapStep2BoxKeys[ code ], $mapStep2 ) : $();

							if( !mapStep2Pa || !$box.prop( 'checked' ) ) return;

							const both = mapStep2BoxCards( code ).filter( function(){
								return mapStep2Checkable( $( this ) ) && $( this ).find( '.card-footer input[type="checkbox"]' ).prop( 'checked' );
							}).length > 0;

							if( both )
							{
								$box.prop( 'checked', false );
								mapStep2Say( map_step2_txt.box_off );
							}
						}

						//step 2 regulations: '' when the step can be left, otherwise the message to show
						function mapStep2RegulationsMessage()
						{
							const base = mapStep2Base();
							const $shown = mapStep2Wrappers();
							const code = mapStep2BoxCode();
							const $box = code ? $( '#' + mapStep2BoxKeys[ code ], $mapStep2 ) : $();
							const ticked = function(){ return mapStep2Checkable( $( this ) ) && $( this ).find( '.card-footer input[type="checkbox"]' ).prop( 'checked' ); };
							const $seat = mapStep2SeatCard();

							if( $seat.length && mapStep2Checkable( $seat ) && !$seat.filter( ticked ).length ) return 'seat_' + $seat.attr( 'data-regulation' );

							if( $shown.filter( ticked ).length ) return '';

							if( $box.prop( 'checked' ) )
							{
								if( code !== 'us' || base === 'us' ) return '';

								const otherOpen = $shown.not( '[data-map-prof]' ).filter( function(){ return mapStep2Checkable( $( this ) ); } ).length > 0;

								return otherOpen ? 'other' : '';
							}

							if( !$( '#map_step2_none', $mapStep2 ).hasClass( 'displayNone' ) ) return '';

							return ( code && ( base === 'us' || base === 'unsupported' ) ) ? 'box' : 'plain';
						}

						//leaving step 2: message of the regulations, title of the first section to complete, announcement and focus
						function mapStep2CheckLeave( validSoFar )
						{
							const variant = mapStep2RegulationsMessage();
							const $regMsg = $( '#map_step2_regulations_msg', $mapStep2 );
							const $countriesMsg = $( '#map_step2_countries_msg', $mapStep2 );

							$regMsg.toggleClass( 'displayNone', !variant );
							$regMsg.children( '[data-map-msg]' ).each( function(){
								$( this ).toggleClass( 'displayNone', $( this ).attr( 'data-map-msg' ) !== variant );
							});

							const sections = [
								{ title: '#map_step2_location_title', bad: $( '#base_location', $mapStep2 ).hasClass( 'is-invalid' ), focus: $( '#base_location', $mapStep2 ) },
								{ title: '#map_step2_audience_title', bad: $( '#customer_location', $mapStep2 ).hasClass( 'is-invalid' ) || ( $countriesMsg.length > 0 && mapStep2Shown( $countriesMsg[0] ) ), focus: $( '#customer_location', $mapStep2 ).hasClass( 'is-invalid' ) ? $( '#customer_location', $mapStep2 ) : $mapStep2.find( '.map_customer_countries_wrapper input[type="checkbox"]' ).first() },
								{ title: '#map_step2_regulations_title', bad: !!variant, focus: ( variant.indexOf( 'seat_' ) === 0 ) ? mapStep2SeatCard().find( '.card-footer input[type="checkbox"]' ) : $mapStep2.find( '.regulation_wrapper, .map-step2-box' ).filter( function(){ return mapStep2Shown( this ); } ).find( 'input[type="checkbox"]:not(:disabled)' ).filter( function(){ return !$( this ).closest( '.d-none' ).length; } ).first() },
							];
							const first = sections.filter( function( s ){ return s.bad; } )[0];

							mapStep2Missing = first ? $.trim( $( first.title, $mapStep2 ).text() ) : '';

							if( !first ) return validSoFar;

							const said = [];

							if( $countriesMsg.length && mapStep2Shown( $countriesMsg[0] ) ) said.push( $.trim( $countriesMsg.text() ) );
							if( variant ) said.push( $.trim( $regMsg.children( '[data-map-msg="' + variant + '"]' ).text() ) );

							if( said.length ) mapStep2Say( said.join( ' ' ) );

							if( first.focus && first.focus.length ) first.focus.trigger( 'focus' );
							else $( first.title, $mapStep2 ).trigger( 'focus' );

							return false;
						}

						// Wizard navigation functions
						function updateWizardUI()
						{
							//console.debug( map_backend_prefix + 'updateWizardUI, currentStep=' + currentStep );

							// Hide all steps
							$( '.wizard-step', $my_agile_privacy_backend ).removeClass( 'active' );

							// Show current step
							$( '#step-' + currentStep, $my_agile_privacy_backend ).addClass( 'active' );

							// Update progress bar: the saved percentage changes only with a save
							const progressPercent = Math.min( 100, ( currentStep / totalSteps ) * 100 );
							$( '#map_policy_assistant_progress-bar' ).css( 'width', progressPercent + '%' );

							if( currentStep <= totalSteps )
							{
								mapWizardMaxStep = Math.max( mapWizardMaxStep, currentStep );
							}

							// Update step indicators
							$( '.step-indicator', $my_agile_privacy_backend ).removeClass( 'active' );
							$( '.step-indicator[data-step="' + currentStep + '"]', $my_agile_privacy_backend ).addClass( 'active' );

							// DB-IP attribution: visible only on step 2 (geo tab)
							var $dbip = $( '#dbip-attribution' );
							if( $dbip.length ) {
								if( currentStep === 2 ) { $dbip.removeClass( 'displayNone' ); }
								else                    { $dbip.addClass( 'displayNone' ); }
							}

							// Update navigation buttons
							if( currentStep === 1 )
							{
								$( '.map-wizard-prev-btn', $my_agile_privacy_backend ).addClass(' displayNone' );

								$( '.map-wizard-next-btn', $my_agile_privacy_backend ).addClass(' displayNone' );

								$( '.map-wizard-next-btn-first-step', $my_agile_privacy_backend ).removeClass(' displayNone' );
							}
							else
							{
								$( '.map-wizard-prev-btn', $my_agile_privacy_backend ).removeClass(' displayNone' );

								$( '.map-wizard-next-btn', $my_agile_privacy_backend ).removeClass(' displayNone' );

								$( '.map-wizard-next-btn-first-step', $my_agile_privacy_backend ).addClass(' displayNone' );
							}

							if( currentStep === totalSteps )
							{
								$( '.map-wizard-next-btn', $my_agile_privacy_backend ).addClass(' displayNone' );
								$( '.map-wizard-finish-btn', $my_agile_privacy_backend ).removeClass(' displayNone' );
							}
							else
							{
								$( '.map-wizard-finish-btn', $my_agile_privacy_backend ).addClass(' displayNone' );
							}

							// saved percentage, not the one of the input field
							const actualSavedPercent = 0;

							// Show button only if actual saved percentage is 100% and not on completion step
							if( actualSavedPercent >= 100 && currentStep < 6 )
							{
								$( '.map-wizard-save-complete-btn', $my_agile_privacy_backend ).removeClass(' displayNone' );
							}
							else
							{
								$( '.map-wizard-save-complete-btn', $my_agile_privacy_backend ).addClass(' displayNone' );
							}

							if( currentStep === 2 && mapPeLastStep !== 2 )
							{
								mapStep2Reconcile();
							}

							// back in step 5 the kept answers follow the saved values again
							if( currentStep === 5 && mapPeLastStep !== 5 )
							{
								mapUsqHooked = {};
							}

							mapPeLastStep = currentStep;
							mapPeRefresh();
							mapUsqRefresh();
							mapWizardSayClear();
							mapWizardNavRefresh();
						}

						//validation func
						function validateCurrentStep()
						{
							const currentStepElement = $( '#step-' + currentStep );
							let isValid = true;

							// Check required fields in current step
							currentStepElement
								.find( 'input[required], select[required]' )
								.each( function() {

								var $elem = $( this );
								var value = $elem.val();
								var empty = ( typeof value === 'string' ) ? $.trim( value ) === '' : !value;

								// the company name needs visible text, not only tags, entities or spaces
								if( !empty && this.id === 'identity_name' )
								{
									empty = mapUsqNameEmpty( value );
								}

								if( empty )
								{
									isValid = false;
									$elem.addClass( 'is-invalid' ).attr( 'aria-invalid', 'true' );
								}
								else
								{
									$elem.removeClass( 'is-invalid' ).removeAttr( 'aria-invalid' );
								}
							});

							// Collect all checkboxes with data-checkbox-group
							var boxes = currentStepElement
										.find( 'input[type="checkbox"][data-checkbox-group]' )
										.get();

							// Build the set of present groups
							var groupsMap = Object.create( null );
							for( var i = 0; i < boxes.length; i++ )
							{
								var g = boxes[i].getAttribute( 'data-checkbox-group' );
								if (g !== null && g !== '')
								{
									//check for wrapper visibility
									var $this_wrapper = $( '.' + g );

									if( $this_wrapper.length )
									{
										if( !$this_wrapper.hasClass( 'displayNone' ) )
										{
											groupsMap[g] = true;
										}
									}
									else
									{
										groupsMap[g] = true;
									}
								}
							}

							//console.log( groupsMap );

							var keys = Object.keys( groupsMap );

							if( currentStep === 2 )
							{
								keys = keys.filter( function( g ){ return g !== 'map_regulation'; } );
							}

							for( var k = 0; k < keys.length; k++ )
							{
								var val = keys[k];

								var map_group_message_warning = $( '.map_group_message_warning[data-checkbox-group-message="'+ val + '"]');

								if( map_group_message_warning.length )
								{
									map_group_message_warning.addClass( 'displayNone' );
								}

								if( currentStepElement.find( 'input[type="checkbox"][data-checkbox-group="' + val + '"]:checked:not(:disabled)' ).length === 0 )
								{
									isValid = false;

									if( map_group_message_warning.length )
									{
										map_group_message_warning.removeClass( 'displayNone' );
									}

									break;
								}
							}

							if( currentStep === 2 && !mapStep2CheckLeave( isValid ) )
							{
								isValid = false;
							}

							mapPeBlocked = false;

							if( currentStep === 4 && !mapPeCheckLeave() )
							{
								isValid = false;
							}

							if( currentStep === 5 && !mapUsqCheckLeave() )
							{
								isValid = false;
							}

							//console.debug( map_backend_prefix + 'isValid for currentStep=' + currentStep + ', status=' + isValid );

							return isValid;
						}

						//save function: arrival is the step the save leads to, quiet skips the popup of a saved step
						function saveStepData( arrival, quiet )
						{
							var $form = $( '#map_policy_assistant_form' );

							$( '#last_update_timestamp' ).val( Math.floor( Date.now() / 1000 ) );

							// the percentage rises with the save, never above 100 and never below the saved value
							var percentSent = Math.min( 100, Math.max( mapWizardSavedPercent, Math.floor( ( arrival - 1 ) * 100 / totalSteps ) ) );

							$( '#policy_completion_percentage' ).val( percentSent );

							// fields computed from the page state, never from the visible boxes alone
							var peSent = mapPeSignatureField();

							$( '#map_pe_signature', $form ).val( peSent );
							// the step the save leaves
							$( '#map_wizard_step', $form ).val( currentStep );
							mapUsqRefresh();

							var data = $form.serialize();
							var url = $form.attr( 'action' );

							$( '.map_wait' ).fadeIn();

							mapWizardSaving = true;
							$( '#map_wizard_nav', $my_agile_privacy_backend ).attr( 'aria-busy', 'true' );

							const failed = function( text )
							{
								mapWizardSaveEnd();
								$( '#policy_completion_percentage' ).val( mapWizardSavedPercent );
								mapWizardSay( text, 100 );
							};

							return $.ajax({
								url: url,
								type: 'POST',
								data: data,
								success: function( response )
								{
									$( '.map_wait' ).fadeOut();

									if( response && response.success )
									{
										mapWizardSaveEnd();
										mapWizardSavedPercent = percentSent;
										mapWizardSavedStep = Math.max( mapWizardSavedStep, Math.min( arrival, totalSteps + 1 ) - 1 );

										// the page now holds the saved values
										mapPeConfirmedSignature = peSent;

										// another signature saved: the server wrote another date than the printed one
										if( peSent !== mapPePrintedSignature )
										{
											mapPePrintedDateValid = false;
										}

										$form.find( 'input[type="radio"], input[type="checkbox"]' ).each( function(){
											this.defaultChecked = this.checked;
										});

										if( typeof response.ccpa_optout_confirmed === 'boolean' )
										{
											mapUsqTickSet = ( typeof response.ccpa_optout_confirmed_set === 'string' ) ? response.ccpa_optout_confirmed_set : '';

											if( !response.ccpa_optout_confirmed )
											{
												$( '#site_features_ccpa_optout_confirmed', $mapUsqStep ).prop( 'checked', false );
											}
										}

										mapPeRefresh();
										mapUsqRefresh();
										mapWizardNavRefresh();

										// the banner text for the browser signal changed: the files served outside WordPress follow
										if( response.gpc_variant_changed === true )
										{
											document.dispatchEvent( new CustomEvent( 'myagileprivacy_admin_settings_saved', { detail : response } ) );
										}

										if( !quiet )
										{
											map_pupup_notify.success( map_settings_step_saved_text );
										}
									}
									else
									{
										failed( map_settings_error_message_text );
									}
								},
								error: function()
								{
									$( '.map_wait' ).fadeOut();
									failed( map_settings_connection_error );
								}
							});
						}

						//email pixels in step 4: visibility, children, requirements confirmation, texts window
						const $mapPeStep = $( '#step-4', $my_agile_privacy_backend );
						const $mapPeConfirm = $( '#map_pe_confirm', $my_agile_privacy_backend );
						const $mapPeStatus = $( '#map_pe_status', $my_agile_privacy_backend );
						const mapPeModalEl = document.getElementById( 'map_pe_texts_modal' );
						const mapPeHash = $( '#map_pe_requirements', $mapPeStep ).attr( 'data-map-pe-hash' ) || '';
						//confirmed signature: changed only by the owner's tick and by a save
						let mapPeConfirmedSignature = $mapPeStep.attr( 'data-map-pe-signature' ) || '';
						//signature the printed date refers to, and whether that date still holds after the saves of this visit
						const mapPePrintedSignature = mapPeConfirmedSignature;
						let mapPePrintedDateValid = true;
						//true while step 2 shows a saved value the page cannot read, until the owner changes something
						let mapPeStep2Broken = false;
						let mapPeLastStep = null;
						let mapPeOpener = null;
						let mapPeBlocked = false;

						function mapPeRegulationSelected( regKey )
						{
							const $wrap = $my_agile_privacy_backend.find( '.regulation_wrapper[data-regulation="' + regKey + '"]' );

							return $wrap.length > 0 && !$wrap.hasClass( 'displayNone' ) && $wrap.find( '#' + regKey ).is( ':checked' );
						}

						function mapPeState()
						{
							const uk = mapPeRegulationSelected( 'regulation_gdpr_gb' );
							const reg = mapPeRegulationSelected( 'regulation_gdpr_like' ) || uk;
							const pa = $mapPeStep.attr( 'data-map-pa' ) === '1';
							const newsletter = $( '#site_features_newsletter', $mapPeStep ).is( ':checked' );
							const track = $( '#site_features_newsletter_tracking', $mapPeStep ).is( ':checked' );
							const clicks = $( '#site_features_newsletter_click_tracking', $mapPeStep ).is( ':checked' );
							const service = $( '#site_features_service_email_tracking', $mapPeStep ).is( ':checked' );
							const account = $( '#site_features_account_reg', $mapPeStep ).is( ':checked' );
							const effTrack = pa && reg && newsletter && track;
							const effService = pa && reg && service;

							return {
								reg: reg,
								uk: uk,
								newsletter: newsletter,
								track: track,
								account: account,
								effTrack: effTrack,
								effClicks: effTrack && clicks,
								effService: effService,
								showReq: effTrack || effService,
								noTrack: newsletter && reg && !effTrack
							};
						}

						//signature of the requirements shown now: fingerprint of the texts and the five states
						function mapPeCurrentSignature( s )
						{
							return [ mapPeHash ].concat( [ s.effTrack, s.effClicks, s.effService, s.account, s.uk ].map( function( on ){ return on ? '1' : '0'; } ) ).join( '|' );
						}

						//value of the hidden signature field, as the next save sends it
						function mapPeSignatureField()
						{
							const s = mapPeState();
							const pa = $mapPeStep.attr( 'data-map-pa' ) === '1';
							const current = mapPeCurrentSignature( s );

							if( !pa || mapPeStep2Broken )
							{
								return mapPeConfirmedSignature;
							}

							return ( s.showReq && mapPeConfirmedSignature === current ) ? current : '';
						}

						function mapPeRefresh()
						{
							if( !$mapPeStep.length || !$mapPeConfirm.length )
							{
								return;
							}

							const s = mapPeState();
							const confirmed = s.showReq && mapPeConfirmedSignature !== '' && mapPeConfirmedSignature === mapPeCurrentSignature( s );
							const $on = $( '#map_pe_confirmed_on', $mapPeStep );
							const showOn = confirmed && $on.length > 0 && mapPePrintedDateValid && mapPeConfirmedSignature === mapPePrintedSignature;

							$mapPeConfirm.prop( 'checked', confirmed );
							$on.toggleClass( 'displayNone', !showOn );
							mapUsqDescribe( $mapPeConfirm, 'map_pe_confirmed_on', showOn );

							$( '#map_pe_row_tracking', $mapPeStep ).toggleClass( 'displayNone', !( s.newsletter && s.reg ) );
							$( '#map_pe_row_clicks', $mapPeStep ).toggleClass( 'displayNone', !( s.newsletter && s.reg && s.track ) );
							$( '#map_pe_no_tracking', $mapPeStep ).toggleClass( 'displayNone', !s.noTrack );
							$( '#map_pe_texts_row', $mapPeStep ).toggleClass( 'displayNone', !s.newsletter );
							$( '#map_pe_row_service', $mapPeStep ).toggleClass( 'displayNone', !s.reg );
							$( '#map_pe_requirements', $mapPeStep ).toggleClass( 'displayNone', !s.showReq );

							const $scope = $mapPeStep.add( mapPeModalEl ? $( mapPeModalEl ) : $() );

							$scope.find( '.map-pe-if-account' ).toggleClass( 'displayNone', !s.account );
							$scope.find( '.map-pe-if-noaccount' ).toggleClass( 'displayNone', s.account );
							$scope.find( '.map-pe-if-uk' ).toggleClass( 'displayNone', !s.uk );
							$scope.find( '.map-pe-if-track' ).toggleClass( 'displayNone', !s.effTrack );
							$scope.find( '.map-pe-if-single' ).toggleClass( 'displayNone', s.effTrack );
							$scope.find( '.map-pe-if-clicks' ).toggleClass( 'displayNone', !s.effClicks );
							$scope.find( '.map-pe-if-noclicks' ).toggleClass( 'displayNone', s.effClicks );
							$scope.find( '.map-pe-if-service' ).toggleClass( 'displayNone', !s.effService );
							$scope.find( '.map-pe-if-service-on' ).toggleClass( 'displayNone', !s.effService );
							$scope.find( '.map-pe-if-service-off' ).toggleClass( 'displayNone', s.effService );
							$scope.find( '.map-pe-if-notrack' ).toggleClass( 'displayNone', !s.noTrack );

							$( '.map-wizard-next-btn', $my_agile_privacy_backend ).toggleClass( 'map-pe-pending', currentStep === 4 && s.showReq && !$mapPeConfirm.is( ':checked' ) );
						}

						//blocks only the way forward out of step 4
						function mapPeCheckLeave()
						{
							mapPeBlocked = false;

							if( !$mapPeConfirm.length || !mapPeState().showReq || $mapPeConfirm.is( ':checked' ) )
							{
								$mapPeStatus.text( '' );
								return true;
							}

							mapPeBlocked = true;
							$mapPeStatus.text( $mapPeStatus.attr( 'data-map-pe-blocked' ) || '' );
							$mapPeConfirm.trigger( 'focus' );

							return false;
						}

						$( '#site_features_newsletter', $mapPeStep ).on( 'change', function(){

							if( !this.checked )
							{
								$( '#site_features_newsletter_tracking', $mapPeStep ).prop( 'checked', false ).trigger( 'change' );
							}
						});

						$( '#site_features_newsletter_tracking', $mapPeStep ).on( 'change', function(){

							if( !this.checked )
							{
								$( '#site_features_newsletter_click_tracking', $mapPeStep ).prop( 'checked', false ).trigger( 'change' );
							}
						});

						$mapPeStep.on( 'change', 'input', function( e ){

							if( this === $mapPeConfirm.get( 0 ) )
							{
								mapPeConfirmedSignature = this.checked ? mapPeCurrentSignature( mapPeState() ) : '';

								if( this.checked )
								{
									$mapPeStatus.text( '' );
								}
							}

							// a change of the owner on an element of the signature: the state can be read again
							if( e.originalEvent )
							{
								mapPeStep2Broken = false;
							}

							mapPeRefresh();
						});

						// a saved location or audience the menus cannot show
						mapPeStep2Broken = ( ( $( '#base_location', $my_agile_privacy_backend ).val() || '' ) === '' && ( $mapPeStep.attr( 'data-map-pe-base' ) || '' ) !== '' ) ||
							( ( $( '#customer_location', $my_agile_privacy_backend ).val() || '' ) === '' && ( $mapPeStep.attr( 'data-map-pe-audience' ) || '' ) !== '' );

						$( '#step-2', $my_agile_privacy_backend ).on( 'change', ':input', function( e ){

							if( e.originalEvent )
							{
								mapPeStep2Broken = false;
							}
						});

						if( mapPeModalEl && window.bootstrap && bootstrap.Modal )
						{
							const mapPeModal = new bootstrap.Modal( mapPeModalEl );
							const $mapPeCopyStatus = $( '#map_pe_copy_status', mapPeModalEl );

							const mapPeSay = function( text, ok )
							{
								$mapPeCopyStatus.text( '' ).toggleClass( 'map-pe-copy-ko', !ok );
								window.setTimeout( function(){ $mapPeCopyStatus.text( text ); }, 50 );
							};

							$( '#map_pe_texts_btn', $mapPeStep ).on( 'click', function(){

								mapPeOpener = this;
								mapPeRefresh();
								mapPeModal.show();
							});

							mapPeModalEl.addEventListener( 'hidden.bs.modal', function(){

								$mapPeCopyStatus.text( '' );

								if( mapPeOpener && document.body.contains( mapPeOpener ) )
								{
									mapPeOpener.focus();
								}
							});

							$( '#map_pe_lang_select', mapPeModalEl ).on( 'change', function(){

								const the_lang = $( this ).val();

								$( '.map-pe-lang', mapPeModalEl ).each( function(){
									$( this ).toggleClass( 'displayNone', $( this ).attr( 'data-map-pe-lang' ) !== the_lang );
								});
							});

							$( '.map-pe-copy', mapPeModalEl ).on( 'click', function(){

								const btn = this;
								const $btn = $( btn );
								const src = $btn.closest( '.map-pe-box' ).find( '.map-pe-copy-src' ).not( '.displayNone' ).get( 0 );

								if( !src ) { return; }

								const the_text = src.textContent;

								const done = function()
								{
									const original_label = $btn.attr( 'data-map-pe-label' ) || $btn.text();

									$btn.attr( 'data-map-pe-label', original_label ).text( $btn.attr( 'data-map-pe-copied' ) || original_label );
									window.setTimeout( function(){ $btn.text( original_label ); }, 2000 );

									mapPeSay( $btn.attr( 'data-map-pe-copied' ) || '', true );
								};

								const failed = function()
								{
									const range = document.createRange();
									const selection = window.getSelection();

									range.selectNodeContents( src );
									selection.removeAllRanges();
									selection.addRange( range );

									mapPeSay( $mapPeCopyStatus.attr( 'data-map-pe-copy-failed' ) || '', false );
								};

								const legacy = function()
								{
									map_widget_legacy_copy( the_text, done, failed, $( '.modal-body', mapPeModalEl ).get( 0 ) );
									btn.focus();
								};

								if( window.navigator && navigator.clipboard && navigator.clipboard.writeText )
								{
									navigator.clipboard.writeText( the_text ).then( done, legacy );
								}
								else
								{
									legacy();
								}
							});
						}

						//US state questions in step 5: visibility, linked answers, required answers
						const $mapUsqStep = $( '#step-5', $my_agile_privacy_backend );
						//answers a law or a gate can take away: MyAgilePrivacyRegulationHelper::MAP_US_GATED_ANSWERS, printed by the view
						let mapUsqGated = {};
						let mapUsqUoom = [];

						try
						{
							mapUsqGated = JSON.parse( $mapUsqStep.attr( 'data-map-gated' ) || '{}' ) || {};
							mapUsqUoom = JSON.parse( $mapUsqStep.attr( 'data-map-uoom' ) || '[]' ) || [];
						}
						catch( e ) {}

						//links the confirmation box was ticked for: the saved set, changed only by a tick and by a save
						let mapUsqTickSet = $mapUsqStep.attr( 'data-map-optout-set' ) || '';
						//answers kept on screen during this visit of step 5
						let mapUsqHooked = {};

						function mapUsqAnswer( key )
						{
							const $checked = $mapUsqStep.find( 'input[type="radio"][name="site_and_policy_settings[' + key + ']"]:checked' );

							return $checked.length ? $checked.val() : '';
						}

						//the answer as saved: the radio checked when the page was built or at the last save
						function mapUsqSavedAnswer( key )
						{
							const $saved = $mapUsqStep.find( 'input[type="radio"][name="site_and_policy_settings[' + key + ']"]' ).filter( function(){ return this.defaultChecked; } );

							return $saved.length ? $saved.val() : '';
						}

						//true when one of the selected US regulations asks the answer
						function mapUsqAsked( laws, selected )
						{
							return selected.some( function( reg ){
								return laws.indexOf( reg ) !== -1 || laws.indexOf( 'us' ) !== -1 || ( reg !== 'ccpa' && laws.indexOf( 'us_other' ) !== -1 );
							});
						}

						//same rule as MyAgilePrivacyRegulationHelper::isUsGatedAskedByBox(), on the raw answers
						function mapUsqAskedByBox( row, saved )
						{
							if( !Array.isArray( row.box_yes ) || !row.box_yes.length )
							{
								return false;
							}

							const pa = $mapUsqStep.attr( 'data-map-pa' ) === '1';

							if( !pa || ( !Object.keys( mapUsqUsSelected() ).length && !mapUsAudience() ) )
							{
								return false;
							}

							return row.box_yes.every( function( key ){ return ( saved ? mapUsqSavedAnswer( key ) : mapUsqAnswer( key ) ) === 'yes'; } );
						}

						//same states as MyAgilePrivacyRegulationHelper::getUsGatedAnswer(): 'yes', 'no', 'not_applicable', 'unknown'
						function mapUsqEffective( key, ignoreLaws, saved )
						{
							const row = mapUsqGated[ key ];

							if( !row || !Array.isArray( row.laws ) )
							{
								return 'not_applicable';
							}

							if( !ignoreLaws && !mapUsqAsked( row.laws, Object.keys( mapUsqUsSelected() ) ) && !mapUsqAskedByBox( row, saved ) )
							{
								return 'not_applicable';
							}

							let gate = 'yes';

							if( row.gate === 'us_sensitive_use' )
							{
								gate = mapUsqSensitiveUseGate( saved );
							}
							else if( row.gate )
							{
								gate = mapUsqEffective( row.gate, ignoreLaws, saved );
							}

							if( gate === 'no' )
							{
								return 'no';
							}

							if( gate !== 'yes' )
							{
								return gate === 'not_applicable' ? 'not_applicable' : 'unknown';
							}

							const value = saved ? mapUsqSavedAnswer( key ) : mapUsqAnswer( key );

							return value === '' ? 'unknown' : value;
						}

						//same rule as MyAgilePrivacyRegulationHelper::getUsSensitiveUseGate()
						function mapUsqSensitiveUseGate( saved )
						{
							const sensitive = saved ? mapUsqSavedAnswer( 'us_sensitive' ) : mapUsqAnswer( 'us_sensitive' );
							const box = document.getElementById( 'site_features_sensitive_data' );
							const ticked = !!box && ( saved ? box.defaultChecked : box.checked );

							if( sensitive === 'yes' || ticked || mapUsqEffective( 'tdpsa_sells_sensitive', true, saved ) === 'yes' || mapUsqEffective( 'tdpsa_sells_biometric', true, saved ) === 'yes' )
							{
								return 'yes';
							}

							return sensitive === 'no' ? 'no' : 'unknown';
						}

						//true when the gate of an answer is open, whatever the laws
						function mapUsqGateOpen( key )
						{
							const row = mapUsqGated[ key ];

							if( !row || !row.gate )
							{
								return true;
							}

							return ( row.gate === 'us_sensitive_use' ? mapUsqSensitiveUseGate( false ) : mapUsqEffective( row.gate, true ) ) === 'yes';
						}

						//given: a "yes" or a "no", also behind a gate closed by the owner
						function mapUsqGiven( state )
						{
							return state === 'yes' || state === 'no';
						}

						//same rule as MyAgilePrivacyRegulationHelper::isCcpaMinors16Counted(), on the saved radios
						function mapUsqMinors16Counted()
						{
							return mapUsqSavedAnswer( 'ccpa_minors16' ) === 'yes' &&
								( mapUsqSavedAnswer( 'ccpa_sells' ) === 'yes' || ( mapUsqSavedAnswer( 'ccpa_shares' ) === 'yes' && mapUsqSavedAnswer( 'us_ads_gate' ) !== 'no' ) );
						}

						//answers kept on screen without their law: same rule as MyAgilePrivacyRegulationHelper::getUsKeptAnswers()
						function mapUsqKept( box )
						{
							const selected = mapUsqUsSelected();
							const kept = {};

							[ 'ccpa_sensitive_beyond', 'tdpsa_sells_sensitive', 'tdpsa_sells_biometric' ].forEach( function( key ){
								kept[ key ] = box && mapUsqEffective( key ) === 'not_applicable' && mapUsqEffective( key, true, true ) === 'yes';
							});

							kept.ccpa_minors16 = box && !selected.hasOwnProperty( 'ccpa' ) && mapUsqMinors16Counted();

							return kept;
						}

						//kept answers shown now: the saved rule, or a "yes" of this visit while its gate stays open
						function mapUsqKeptShown( box )
						{
							const kept = mapUsqKept( box );
							const shown = {};

							Object.keys( kept ).forEach( function( key ){

								const notAsked = box && ( key === 'ccpa_minors16' ? !mapPeRegulationSelected( 'regulation_ccpa' ) : mapUsqEffective( key ) === 'not_applicable' );
								const gateOpen = key === 'ccpa_minors16' || mapUsqGateOpen( key );

								if( notAsked && ( kept[ key ] || ( key !== 'ccpa_minors16' && mapUsqEffective( key, true ) === 'yes' ) ) )
								{
									mapUsqHooked[ key ] = true;
								}

								shown[ key ] = notAsked && !!mapUsqHooked[ key ] && gateOpen;
							});

							return shown;
						}

						function mapUsqChecked( id )
						{
							return $( '#' + id, $my_agile_privacy_backend ).is( ':checked' );
						}

						//adds or removes an id in the description of an element
						function mapUsqDescribe( $el, id, on )
						{
							const ids = ( $el.attr( 'aria-describedby' ) || '' ).split( ' ' ).filter( function( x ){ return x && x !== id; } );

							if( on )
							{
								ids.push( id );
							}

							if( ids.length )
							{
								$el.attr( 'aria-describedby', ids.join( ' ' ) );
							}
							else
							{
								$el.removeAttr( 'aria-describedby' );
							}
						}

						//true when a US state is among the areas of the site audience
						function mapUsqInAudience( area )
						{
							if( mapStep2Base() === 'us' )
							{
								return true;
							}

							return ( $( '#customer_location', $my_agile_privacy_backend ).val() || '' ) !== 'my_country' &&
								$my_agile_privacy_backend.find( 'input[type="checkbox"][name="site_and_policy_settings[customer_area_' + area + ']"]' ).is( ':checked' );
						}

						//the US switch of the geolocation cards of step 2 that leaves US visitors without preventive blocking: 'force', 'keep' or ''
						function mapUsqUsNoBlockBy()
						{
							const $keep = $my_agile_privacy_backend.find( '.mapgeo-keep-toggle[data-region="us"]' );
							const $force = $my_agile_privacy_backend.find( '.mapgeo-force-toggle[data-region="us"]' );

							if( $force.length > 0 && $force.is( ':checked' ) )
							{
								return 'force';
							}

							return ( $keep.length > 0 && !$keep.is( ':checked' ) ) ? 'keep' : '';
						}

						//true when US visitors get no preventive blocking, as the geolocation cards of step 2 show it
						function mapUsqUsNoBlock()
						{
							return mapUsqUsNoBlockBy() !== '';
						}

						//same rule as MyAgilePrivacyRegulationHelper::isUsMinorsAsked()
						function mapUsqKidsAsked( sens )
						{
							return sens.box && ( mapUsqChecked( 'site_features_minors_data' ) || sens.child.u13 );
						}

						//same rule as MyAgilePrivacyRegulationHelper::getUsMinorsSource()
						function mapUsqKidsSource( sens )
						{
							const value = mapUsqAnswer( 'us_minors_source' );

							return ( ( value === 'by_parent' || value === 'directed' ) && mapUsqKidsAsked( sens ) ) ? value : '';
						}

						//true where the policies use the United States frame: location us and no law of the GDPR kind
						function mapUsqUsFrame()
						{
							const pa = $mapUsqStep.attr( 'data-map-pa' ) === '1';

							return mapStep2Base() === 'us' && !( mapPeRegulationSelected( 'regulation_gdpr_like' ) ||
								( pa && [ 'regulation_gdpr_gb', 'regulation_lpd', 'regulation_lgpd' ].some( mapPeRegulationSelected ) ) );
						}

						//announcement of an answer removed by the last change
						let mapUsqPendingSay = '';

						//true when every link of a set is within a signature
						function mapUsqSetWithin( set, signature )
						{
							if( !set || !signature )
							{
								return false;
							}

							const signed = signature.split( ',' );

							return set.split( ',' ).every( function( code ){ return signed.indexOf( code ) !== -1; } );
						}

						//links shown in the list of the confirmation box at the last refresh
						let mapUsqLastSet = '';
						let mapUsqFirstRefresh = true;
						const mapUsqPrintedChecked = $( '#site_features_ccpa_optout_confirmed', $mapUsqStep ).prop( 'checked' );

						function mapUsqRefresh()
						{
							if( !$mapUsqStep.length )
							{
								return;
							}

							const pa = $mapUsqStep.attr( 'data-map-pa' ) === '1';
							const adv = $mapUsqStep.attr( 'data-map-adv' ) === '1';
							const usKeys = Object.keys( mapUsqUsSelected() );
							const usBox = pa && usKeys.length > 0;
							const ca = pa && usKeys.indexOf( 'ccpa' ) !== -1;
							const sells = mapUsqAnswer( 'ccpa_sells' ) === 'yes';
							const adsGate = mapUsqEffective( 'us_ads_gate' );
							const shares = mapUsqEffective( 'ccpa_shares' ) === 'yes';
							const ads = mapUsqEffective( 'us_targeted_ads' );
							const sens = mapUsqSensAnswers();
							const kept = mapUsqKeptShown( sens.box );
							const bands = [ 'u13', '13_15', '16_17' ].some( function( b ){ return mapUsqChecked( 'site_features_us_child_' + b ); } );

							// section 1: the transfer mechanisms only with the GDPR or a law of the same kind
							$( '#map_usq_transfer_mechanisms', $my_agile_privacy_backend ).toggleClass( 'displayNone', ![ 'regulation_gdpr_like', 'regulation_gdpr_gb', 'regulation_lpd', 'regulation_lgpd' ].some( mapPeRegulationSelected ) );

							// section 2
							const adsMismatch = usBox && adsGate === 'no' && mapUsqChecked( 'site_features_advertising' );
							const profByLaw = usBox && mapUsqUsHas( 'prof' );
							const profShown = profByLaw || ca;

							// the sale question also without laws, for the US audience (sens.box); the rest of the section only with a law
							$( '#map_usq_s2', $mapUsqStep ).toggleClass( 'displayNone', !( sens.box || kept.ccpa_minors16 ) );
							$( '#map_usq_disclaimer', $mapUsqStep ).toggleClass( 'displayNone', !usBox );
							$( '#map_usq_sells_row', $mapUsqStep ).toggleClass( 'displayNone', !sens.box );
							$( '#map_usq_ads_gate_row', $mapUsqStep ).toggleClass( 'displayNone', !usBox );
							$( '#map_usq_ads_mismatch', $mapUsqStep ).toggleClass( 'displayNone', !adsMismatch );
							mapUsqDescribe( $( '#us_ads_gate_group', $mapUsqStep ), 'map_usq_ads_mismatch', adsMismatch );
							$( '#map_usq_ads_details', $mapUsqStep ).toggleClass( 'displayNone', !( usBox && adsGate === 'yes' ) );
							$( '#map_usq_shares_row', $mapUsqStep ).toggleClass( 'displayNone', !ca );
							$( '#map_usq_ads_row', $mapUsqStep ).toggleClass( 'displayNone', !( usBox && ads !== 'not_applicable' ) );
							$( '#map_usq_minors_row', $mapUsqStep ).toggleClass( 'displayNone', !( ( ca && ( sells || shares ) ) || kept.ccpa_minors16 ) );
							const minorsYes = mapUsqAnswer( 'ccpa_minors16' ) === 'yes';
							$( '#map_usq_minors_note', $mapUsqStep ).toggleClass( 'displayNone', !minorsYes );
							mapUsqDescribe( $( '#ccpa_minors16_group', $mapUsqStep ), 'map_usq_minors_note', minorsYes );
							// minors under the Delaware law: the regulation selected and an age group under 18 ticked
							const deMinors = pa && usKeys.indexOf( 'dpdpa' ) !== -1 && bands;
							$( '#map_usq_de_minors', $mapUsqStep ).toggleClass( 'displayNone', !deMinors );
							mapUsqDescribe( $( '#map_usq_sens_child', $mapUsqStep ), 'map_usq_de_minors', deMinors );
							// the purpose of a sale or sharing, as the CCPA section states it
							const purposeWarn = ca && ( sells || shares ) && mapUsqComplete( 'ccpa' );
							$( '#map_usq_sale_purpose', $mapUsqStep ).toggleClass( 'displayNone', !purposeWarn );
							mapUsqDescribe( $( '#ccpa_sells_group', $mapUsqStep ), 'map_usq_sale_purpose', purposeWarn && sells );
							mapUsqDescribe( $( '#ccpa_shares_group', $mapUsqStep ), 'map_usq_sale_purpose', purposeWarn && shares );
							$( '#map_usq_inferences_row', $mapUsqStep ).toggleClass( 'displayNone', !ca );

							// the sale of inferences: California as a law, a sale or a sharing, and the inferences box ticked
							const infSoldShown = ca && ( sells || shares ) && mapUsqChecked( 'site_features_ccpa_inferences' );
							$( '#map_usq_inf_sold_row', $mapUsqStep ).toggleClass( 'displayNone', !infSoldShown );

							if( !infSoldShown )
							{
								mapUsqClearError( $( '#ccpa_inferences_sold_group', $mapUsqStep ) );
							}

							$( '#map_usq_cats_row', $mapUsqStep ).toggleClass( 'displayNone', !ca );
							$( '#map_usq_prof_row', $mapUsqStep ).toggleClass( 'displayNone', !profShown );

							const admtYes = ca && mapUsqAnswer( 'us_profiling' ) === 'yes';
							const admtWarn = admtYes && mapUsqComplete( 'ccpa' );
							$( '#map_usq_admt_warn', $mapUsqStep ).toggleClass( 'displayNone', !admtWarn );
							mapUsqDescribe( $( '#us_profiling_group', $mapUsqStep ), 'map_usq_admt_warn', admtWarn );

							// the opt-out form address: optional, an error on the field when written and not accepted
							const admtUrlRaw = ( $( '#ccpa_admt_form_url', $mapUsqStep ).val() || '' ).replace( /^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '' );
							const admtUrlInvalid = admtYes && admtUrlRaw !== '' && mapUsqRequestUrl( admtUrlRaw ) === '';
							$( '#map_usq_admt_form_row', $mapUsqStep ).toggleClass( 'displayNone', !admtYes );
							$( '#map_usq_admt_form_invalid', $mapUsqStep ).toggleClass( 'displayNone', !admtUrlInvalid );
							$( '#ccpa_admt_form_url', $mapUsqStep ).attr( 'aria-invalid', admtUrlInvalid ? 'true' : null );
							mapUsqDescribe( $( '#ccpa_admt_form_url', $mapUsqStep ), 'map_usq_admt_form_invalid', admtUrlInvalid );

							// section 3
							const saleAsked = mapUsqEffective( 'tdpsa_sells_sensitive' );
							const saleShown = pa && saleAsked !== 'not_applicable';
							const saleLaw = pa && !!mapUsqGated.tdpsa_sells_sensitive && mapUsqAsked( mapUsqGated.tdpsa_sells_sensitive.laws, usKeys );
							const saleYes = saleAsked === 'yes';
							const saleSensitive = saleYes || mapUsqEffective( 'tdpsa_sells_biometric' ) === 'yes';
							const njmdLaw = mapPeRegulationSelected( 'regulation_njdpa' ) || mapPeRegulationSelected( 'regulation_modpa' );
							const njmd = njmdLaw || mapUsqInAudience( 'new_jersey' ) || mapUsqInAudience( 'maryland' );
							const njmdShown = pa && saleSensitive && njmd;
							const njmdSells = njmdShown && mapUsqAnswer( 'njmd_sale_excluded' ) === 'no';

							$( '#map_usq_beyond_row', $mapUsqStep ).toggleClass( 'displayNone', !( ( ca && mapUsqSensitiveUseGate( false ) === 'yes' ) || kept.ccpa_sensitive_beyond ) );
							$( '#map_usq_tdpsa', $mapUsqStep ).toggleClass( 'displayNone', !( saleShown || kept.tdpsa_sells_sensitive || kept.tdpsa_sells_biometric ) );
							$( '#tdpsa_sells_sensitive_group .map-usq-tip', $mapUsqStep ).toggleClass( 'displayNone', !saleLaw );
							$( '#map_usq_bio_row', $mapUsqStep ).toggleClass( 'displayNone', !( ( saleShown && saleYes ) || kept.tdpsa_sells_biometric ) );
							$( '#map_usq_njmd_row', $mapUsqStep ).toggleClass( 'displayNone', !njmdShown );
							$( '#map_usq_sale_njmd', $mapUsqStep ).toggleClass( 'displayNone', !njmdShown || njmdSells );
							$( '#map_usq_sale_njmd_sell', $mapUsqStep ).toggleClass( 'displayNone', !njmdSells );
							mapUsqDescribe( $( '#njmd_sale_excluded_group', $mapUsqStep ), 'map_usq_sale_njmd_sell', njmdSells );

							// required only with New Jersey or Maryland as a law, where the answer changes the policy
							const $njmdQ = $( '#njmd_sale_excluded_group', $mapUsqStep );

							if( $njmdQ.length && $njmdQ.hasClass( 'map-usq-q' ) !== njmdLaw )
							{
								$njmdQ.toggleClass( 'map-usq-q', njmdLaw ).toggleClass( 'map-usq-qo', !njmdLaw ).attr( 'aria-required', njmdLaw ? 'true' : 'false' );

								if( !njmdLaw )
								{
									mapUsqClearError( $njmdQ );
								}
							}
							$( '#map_usq_sale_fdbr', $mapUsqStep ).toggleClass( 'displayNone', !( pa && saleYes ) );
							$( '#map_usq_sale_consent', $mapUsqStep ).toggleClass( 'displayNone', !( pa && saleYes ) );
							$( '#map_usq_d7', $mapUsqStep ).toggleClass( 'displayNone', !( pa && usKeys.length === 0 && mapUsAudience() && ( sells || sens.sensitive === 'yes' || bands ) ) );
							$( '#map_usq_banner_recall', $mapUsqStep ).toggleClass( 'displayNone', !( sens.box && mapUsAudience() && mapUsqUsNoBlock() &&
								( mapUsqChecked( 'site_features_advertising' ) || mapUsqChecked( 'site_features_minors_data' ) || sens.sensitive === 'yes' || bands ) ) );

							// at most one of the two warnings, the one of the US switch in use in step 2
							const usNoBlockBy = ( sens.sensitive === 'yes' && ( sens.mode === 'ban' || sens.mode === 'consent' ) ) ? mapUsqUsNoBlockBy() : '';

							[ [ 'map_usq_us_noblock_keep', 'keep' ], [ 'map_usq_us_noblock_force', 'force' ] ].forEach( function( item ){

								$( '#' + item[0], $mapUsqStep ).toggleClass( 'displayNone', usNoBlockBy !== item[1] );
								mapUsqDescribe( $( '#us_sensitive_group', $mapUsqStep ), item[0], usNoBlockBy === item[1] );
							});

							// children under 13: asked with the minors box of step 4 or under 13, required with under 13
							const $kids = $( '#us_minors_source_group', $mapUsqStep );
							const kidsU13 = sens.child.u13;
							const kidsShown = mapUsqKidsAsked( sens );
							const kidsRequired = kidsShown && kidsU13;

							if( kidsU13 && mapUsqChecked( 'us_minors_source_none' ) )
							{
								$( '#us_minors_source_none', $mapUsqStep ).prop( 'checked', false );

								if( mapUsqInChange )
								{
									mapUsqPendingSay = $kids.attr( 'data-map-removed' ) || '';
								}
							}

							$( '#map_usq_kids_row', $mapUsqStep ).toggleClass( 'displayNone', !kidsShown );
							$( '#us_minors_source_none_row', $mapUsqStep ).toggleClass( 'displayNone', kidsU13 );

							if( $kids.hasClass( 'map-usq-q' ) !== kidsRequired )
							{
								$kids.toggleClass( 'map-usq-q', kidsRequired ).toggleClass( 'map-usq-qo', !kidsRequired ).attr( 'aria-required', kidsRequired ? 'true' : 'false' );

								if( !kidsRequired )
								{
									mapUsqClearError( $kids );
								}
							}

							$( '#map_usq_kids_a8', $mapUsqStep ).toggleClass( 'displayNone', mapUsqKidsSource( sens ) !== 'directed' );

							// kept answers: not required, with the line that explains them
							[ 'ccpa_sensitive_beyond', 'tdpsa_sells_sensitive', 'tdpsa_sells_biometric', 'ccpa_minors16' ].forEach( function( key ){

								const $group = $( '#' + key + '_group', $mapUsqStep );
								const common = kept[ key ] && key !== 'ccpa_minors16' && sens.laws;
								const neutral = kept[ key ] && !common;

								$group.toggleClass( 'map-usq-kept', kept[ key ] ).attr( 'aria-required', kept[ key ] ? 'false' : 'true' );
								$( '#' + key + '_kept_common', $mapUsqStep ).toggleClass( 'displayNone', !common );
								$( '#' + key + '_kept_neutral', $mapUsqStep ).toggleClass( 'displayNone', !neutral );
								mapUsqDescribe( $group, key + '_kept_common', common );
								mapUsqDescribe( $group, key + '_kept_neutral', neutral );
							});

							// section 4: Colorado only while the consent after an opt-out lacks a prerequisite; Connecticut behind its gate
							const cpaNameMissing = mapUsqNameEmpty( $( '#identity_name', $my_agile_privacy_backend ).val() );
							const cpaPolicyMissing = $( '#map_usq_cpa', $mapUsqStep ).attr( 'data-map-cpa-policy' ) === '1';
							const cpaShown = pa && mapPeRegulationSelected( 'regulation_cpa' ) && ( cpaNameMissing || cpaPolicyMissing );
							const ctShown = pa && usKeys.indexOf( 'ctdpa' ) !== -1;

							$( '#map_usq_cpa', $mapUsqStep ).toggleClass( 'displayNone', !cpaShown );
							$( '#map_usq_cpa_name_row', $mapUsqStep ).toggleClass( 'displayNone', !cpaNameMissing );
							$( '#map_usq_cpa_policy_missing', $mapUsqStep ).toggleClass( 'displayNone', !cpaPolicyMissing );
							$( '#map_usq_ctdpa', $mapUsqStep ).toggleClass( 'displayNone', !ctShown );
							$( '#map_usq_ctdpa_details', $mapUsqStep ).toggleClass( 'displayNone', !( ctShown && mapUsqEffective( 'ctdpa_llm_gate' ) === 'yes' ) );
							// California and the 45 days
							const contentShown = mapUsAudience();
							const replyShown = mapUsqUsFrame();

							$( '#map_usq_content_row', $mapUsqStep ).toggleClass( 'displayNone', !contentShown );
							$( '#map_usq_content_a16', $mapUsqStep ).toggleClass( 'displayNone', mapUsqAnswer( 'us_minors_content' ) !== 'yes' );
							$( '#map_usq_reply_row', $mapUsqStep ).toggleClass( 'displayNone', !replyShown );

							// request methods: California or Louisiana as a law; the number only for California with "no"
							const reqCa = pa && mapPeRegulationSelected( 'regulation_ccpa' );
							const reqLa = pa && mapPeRegulationSelected( 'regulation_ldpa' );
							const reqShown = reqCa || reqLa;
							const reqOnline = mapUsqAnswer( 'ccpa_online_only' );
							const reqTelShown = reqCa && reqOnline === 'no';
							const reqUrlRaw = ( $( '#ccpa_request_url', $mapUsqStep ).val() || '' ).replace( /^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '' );
							const reqUrlMissing = mapUsqRequestUrl( reqUrlRaw ) === '';
							const reqUrlInvalid = reqShown && reqUrlRaw !== '' && reqUrlMissing;
							const reqTelMissing = mapUsqTollFree( $( '#ccpa_toll_free', $mapUsqStep ).val() ) === '';
							let reqUrlWarn = '';

							if( reqUrlMissing )
							{
								reqUrlWarn = ( reqCa && reqOnline === 'no' ) ? 'map_usq_req_url_now' : ( ( reqLa && reqOnline === 'no' ) ? 'map_usq_req_url_site' : ( ( reqCa && reqOnline === 'yes' ) ? 'map_usq_req_url_online' : '' ) );
							}

							$( '#map_usq_req', $mapUsqStep ).toggleClass( 'displayNone', !reqShown );
							$( '#map_usq_req_tel_row', $mapUsqStep ).toggleClass( 'displayNone', !reqTelShown );

							// the question is required only with the block shown, as the New Jersey and Maryland one
							if( !reqShown )
							{
								mapUsqClearError( $( '#ccpa_online_only_group', $mapUsqStep ) );
							}

							// an address written and not accepted: an error on the field, not a block on leaving the step
							$( '#map_usq_req_url_invalid', $mapUsqStep ).toggleClass( 'displayNone', !reqUrlInvalid );
							$( '#ccpa_request_url', $mapUsqStep ).attr( 'aria-invalid', reqUrlInvalid ? 'true' : null );
							mapUsqDescribe( $( '#ccpa_request_url', $mapUsqStep ), 'map_usq_req_url_invalid', reqUrlInvalid );

							[ 'map_usq_req_url_now', 'map_usq_req_url_online', 'map_usq_req_url_site' ].forEach( function( id ){

								$( '#' + id, $mapUsqStep ).toggleClass( 'displayNone', reqUrlWarn !== id );
								mapUsqDescribe( $( '#ccpa_request_url', $mapUsqStep ), id, reqUrlWarn === id );
							});

							$( '#map_usq_req_tel_missing', $mapUsqStep ).toggleClass( 'displayNone', !( reqTelShown && reqTelMissing ) );
							mapUsqDescribe( $( '#ccpa_toll_free', $mapUsqStep ), 'map_usq_req_tel_missing', reqTelShown && reqTelMissing );

							$( '#map_usq_s4', $mapUsqStep ).toggleClass( 'displayNone', !( cpaShown || ctShown || contentShown || replyShown || reqShown ) );

							// section 5: tools the answers declare, counting only the states whose answers are complete
							const caComplete = mapUsqComplete( 'ccpa' );
							const otherComplete = usKeys.some( function( k ){ return k !== 'ccpa' && mapUsqComplete( k ); } );
							const otherSale = otherComplete && mapUsqGiven( ads ) && mapUsqAnswer( 'ccpa_sells' ) !== '' && ( ads === 'yes' || sells );
							const caSale = ca && ( sells || shares );
							const nSale = pa && otherSale && !caSale && ( !ca || caComplete );
							const beyond = mapUsqEffective( 'ccpa_sensitive_beyond' );
							const limitAnswered = ca && ( beyond === 'yes' || ( beyond === 'unknown' && caComplete && mapUsqSensitiveUseGate( false ) === 'yes' ) );
							const limitByMinors = caSale && caComplete && mapUsqAnswer( 'ccpa_minors16' ) === 'yes';
							const limitDeclared = limitAnswered || limitByMinors;
							const profDeclared = profByLaw && mapUsqAnswer( 'us_profiling' ) === 'yes' && mapUsqUsHas( 'prof', true );
							const otherStates = ca && ( otherSale || profDeclared );
							const choices = !caSale && ( nSale || profDeclared );
							const toolsDeclared = caSale || nSale || limitDeclared || profDeclared;
							const codes = [];

							if( !( ca && !caComplete ) )
							{
								if( caSale )
								{
									codes.push( 'dns' );

									if( otherStates )
									{
										codes.push( 'other' );
									}
								}
								else if( choices )
								{
									codes.push( 'choices' );
								}

								if( limitDeclared )
								{
									codes.push( 'limit' );
								}
							}

							const set = codes.join( ',' );
							const $confirm = $( '#site_features_ccpa_optout_confirmed', $mapUsqStep );

							mapUsqLastSet = set;

							// the box shows the confirmation only while the links listed now are within the ticked ones
							if( pa )
							{
								if( mapUsqFirstRefresh && !mapUsqPrintedChecked && mapUsqSetWithin( set, mapUsqTickSet ) )
								{
									mapUsqTickSet = '';
								}

								$confirm.prop( 'checked', mapUsqSetWithin( set, mapUsqTickSet ) );
								$( '#map_usq_optout_tick', $mapUsqStep ).val( mapUsqTickSet );
							}

							mapUsqFirstRefresh = false;

							const optoutConfirmed = $confirm.is( ':checked' );
							// same rule as MyAgilePrivacyRegulationHelper::isCcpaLimitPending(): the other links stay confirmed, the right to limit waits for the tick
							const limitPending = pa && limitByMinors && !limitAnswered && mapUsqTickSet.split( ',' ).indexOf( 'limit' ) === -1 &&
								mapUsqSetWithin( codes.filter( function( code ){ return code !== 'limit'; } ).join( ',' ), mapUsqTickSet );
							const anyUoom = usKeys.some( function( k ){ return mapUsqUoom.indexOf( k ) !== -1; } );

							[ 'dns', 'other', 'choices', 'limit' ].forEach( function( code ){
								$( '#map_usq_optout_item_' + code, $mapUsqStep ).toggleClass( 'displayNone', codes.indexOf( code ) === -1 );
							});

							$( '#map_usq_optout_item_gpc', $mapUsqStep ).toggleClass( 'displayNone', !( nSale && !anyUoom && adv ) );
							$( '#map_usq_optout_confirm_row', $mapUsqStep ).toggleClass( 'displayNone', pa && set === '' );
							$( '#map_usq_tools', $mapUsqStep ).toggleClass( 'displayNone', !toolsDeclared );
							$( '#map_usq_ca_incomplete', $mapUsqStep ).toggleClass( 'displayNone', !ca || caComplete );
							$( '#map_usq_optout_menu_sale', $mapUsqStep ).toggleClass( 'displayNone', !( caSale && !otherStates ) );
							$( '#map_usq_optout_menu_other_states', $mapUsqStep ).toggleClass( 'displayNone', !( caSale && otherStates ) );
							$( '#map_usq_optout_menu_choices', $mapUsqStep ).toggleClass( 'displayNone', !choices );
							$( '#map_usq_optout_menu_limit', $mapUsqStep ).toggleClass( 'displayNone', !limitDeclared || limitPending );

							// opt-out tools section
							$( '#map_usq_tools_adv', $mapUsqStep ).toggleClass( 'displayNone', !adv );
							$( '#map_usq_adv_off', $mapUsqStep ).toggleClass( 'displayNone', adv );
							$( '#map_usq_optout_unconfirmed', $mapUsqStep ).toggleClass( 'displayNone', !adv || optoutConfirmed || limitPending || set === '' );
							$( '#map_usq_optout_menu', $mapUsqStep ).toggleClass( 'displayNone', !adv || !( optoutConfirmed || limitPending ) || ( ca && !caComplete ) );
							$( '#map_usq_limit_manual', $mapUsqStep ).toggleClass( 'displayNone', !( ( limitDeclared && !( adv && caComplete ) ) || limitPending ) );

							mapUsqSensRefresh();
						}

						//US sensitive data: options in the order of the regulation helper
						const $mapUsqSens = $( '#map_usq_sensitive', $mapUsqStep );
						const mapUsqSensOptions = {
							child: [ 'u13', '13_15', '16_17' ]
						};
						let mapUsqInChange = false;

						//selected US regulations with their sensitive data regime
						function mapUsqUsSelected()
						{
							const selected = {};

							$my_agile_privacy_backend.find( '.regulation_wrapper[data-map-sens]' ).each( function(){

								const regKey = $( this ).attr( 'data-regulation' ) || '';

								if( mapPeRegulationSelected( regKey ) )
								{
									selected[ regKey.replace( /^regulation_/, '' ) ] = $( this ).attr( 'data-map-sens' );
								}
							});

							return selected;
						}

						//true when a selected US regulation has the capability, for example 'prof'; with complete, only one whose answers are complete
						function mapUsqUsHas( cap, complete )
						{
							let found = false;

							$my_agile_privacy_backend.find( '.regulation_wrapper[data-map-' + cap + '="1"]' ).each( function(){

								const regKey = $( this ).attr( 'data-regulation' ) || '';

								if( mapPeRegulationSelected( regKey ) && ( !complete || mapUsqComplete( regKey.replace( /^regulation_/, '' ) ) ) )
								{
									found = true;
								}
							});

							return found;
						}

						//true when the answers asked for the regulation are given: same rules as MyAgilePrivacyRegulationHelper::isRegulationComplete()
						function mapUsqComplete( key )
						{
							if( key === 'ccpa' )
							{
								const caSells = mapUsqAnswer( 'ccpa_sells' );
								const caShares = mapUsqEffective( 'ccpa_shares' );

								// without an answer the use beyond the permitted purposes counts only behind an open gate
								if( caSells === '' || !mapUsqGiven( caShares ) || ( !mapUsqGiven( mapUsqEffective( 'ccpa_sensitive_beyond' ) ) && mapUsqSensitiveUseGate( false ) !== 'yes' ) )
								{
									return false;
								}

								return !( ( caSells === 'yes' || caShares === 'yes' ) && mapUsqAnswer( 'ccpa_minors16' ) === '' );
							}

							if( key === 'ctdpa' )
							{
								return mapUsqGiven( mapUsqEffective( 'ctdpa_llm_collects' ) ) && mapUsqGiven( mapUsqEffective( 'ctdpa_llm_uses' ) ) && mapUsqGiven( mapUsqEffective( 'ctdpa_llm_sells' ) );
							}

							if( mapUsqGated.tdpsa_sells_sensitive && mapUsqGated.tdpsa_sells_sensitive.laws.indexOf( key ) !== -1 )
							{
								return mapUsqGiven( mapUsqEffective( 'tdpsa_sells_sensitive' ) ) && mapUsqGiven( mapUsqEffective( 'tdpsa_sells_biometric' ) );
							}

							return true;
						}

						//same rule as MyAgilePrivacyRegulationHelper::sanitiseRequestUrl(): the address kept, or ''
						function mapUsqRequestUrl( value )
						{
							let url = ( typeof value === 'string' ) ? value.replace( /^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '' ) : '';

							if( url === '' || new TextEncoder().encode( url ).length > 2000 )
							{
								return '';
							}

							if( !/^[a-z][a-z0-9+.-]*:\/\//i.test( url ) && /^[^ \t\n\v\f\r\/:?#@]+\.[^ \t\n\v\f\r\/:?#@]+(:[0-9]{1,5})?([\/?#]|$)/.test( url ) )
							{
								url = 'https://' + url;
							}

							if( !/^https?:\/\/[^ \t\n\v\f\r<>"'`\\]+$/i.test( url ) || /^https?:\/\/[^\/?#]*[@\[]/i.test( url ) )
							{
								return '';
							}

							// the characters esc_url_raw() takes away
							url = url.replace( /[\x00-\x7f]/g, function( c ){ return /[a-z0-9\-~+_.?#=!&;,\/:%@$|*'()\[\]]/i.test( c ) ? c : ''; } );

							while( /%0[da]/i.test( url ) )
							{
								url = url.replace( /%0[da]/gi, '' );
							}

							url = url.split( ';//' ).join( '://' ).replace( /^https?:/i, function( s ){ return s.toLowerCase(); } ).replace( /\[/g, '%5B' ).replace( /\]/g, '%5D' );

							const host = url.match( /^https?:\/\/([^\/?#]+)/i );
							const labels = host ? host[1].replace( /:[0-9]{1,5}$/, '' ).replace( /\.$/, '' ).split( '.' ) : [];

							return ( labels.length >= 2 && labels.every( function( label ){ return /^(?:[a-z0-9]|[^\x00-\x7f])(?:(?:[a-z0-9_-]|[^\x00-\x7f])*(?:[a-z0-9]|[^\x00-\x7f]))?$/i.test( label ); } ) ) ? url : '';
						}

						//same rule as MyAgilePrivacyRegulationHelper::sanitiseTollFree(): the number kept, or ''
						function mapUsqTollFree( value )
						{
							const number = ( typeof value === 'string' ) ? value.replace( / +/g, ' ' ).replace( /^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '' ) : '';

							if( number.length > 30 || !/^\+?[0-9(][0-9 ().-]*[0-9]$/.test( number ) )
							{
								return '';
							}

							const digits = number.replace( /[^0-9]/g, '' ).length;

							return ( digits >= 10 && digits <= 15 ) ? number : '';
						}

						//true when a company name has no visible text: same idea as MyAgilePrivacyRegulationHelper::isControllerNameEmpty()
						function mapUsqNameEmpty( value )
						{
							if( typeof value !== 'string' || $.trim( value ) === '' )
							{
								return true;
							}

							const doc = new DOMParser().parseFromString( mapUsqStripTags( value.replace( /<(script|style)[^>]*?>[\s\S]*?<\/\1>/gi, '' ) ), 'text/html' );

							return ( doc.body ? doc.body.textContent : '' ).replace( /\s+/g, '' ) === '';
						}

						//tags removed as PHP strip_tags() does: a "<" not followed by a space opens a tag up to its ">"
						function mapUsqStripTags( value )
						{
							let out = '';
							let depth = 0;
							let quote = '';

							for( let i = 0; i < value.length; i++ )
							{
								const c = value.charAt( i );

								if( depth > 0 )
								{
									if( quote )
									{
										if( c === quote ) { quote = ''; }
									}
									else if( c === '"' || c === '\'' ) { quote = c; }
									else if( c === '<' ) { depth++; }
									else if( c === '>' ) { depth--; }

									continue;
								}

								if( c === '<' && !/\s/.test( value.charAt( i + 1 ) ) )
								{
									depth = 1;
									continue;
								}

								out += c;
							}

							return out;
						}

						function mapUsqTicks( prefix, names, asked )
						{
							const ticks = {};

							names.forEach( function( name ){
								ticks[ name ] = asked && mapUsqChecked( prefix + name );
							});

							return ticks;
						}

						//effective answers: same rules as MyAgilePrivacyRegulationHelper::getUsSensitiveAnswers()
						function mapUsqSensAnswers()
						{
							const pa = $mapUsqStep.attr( 'data-map-pa' ) === '1';
							const selected = mapUsqUsSelected();
							const laws = pa && Object.keys( selected ).length > 0;
							const box = pa && ( laws || mapUsAudience() );
							const values = Object.keys( selected ).map( function( k ){ return selected[ k ]; } );
							let mode = 'none';

							if( pa )
							{
								mode = [ 'ban', 'consent', 'notice' ].filter( function( sens ){ return values.indexOf( sens ) !== -1; } )[ 0 ] || 'none';
							}

							let sensitive = box ? mapUsqAnswer( 'us_sensitive' ) : '';

							// a "no" contradicted by another answer counts as not given, whatever the laws, unless its gate is closed
							if( sensitive === 'no' && ( mapUsqEffective( 'ccpa_sensitive_beyond', true ) === 'yes' || mapUsqEffective( 'tdpsa_sells_sensitive', true ) === 'yes' || mapUsqEffective( 'tdpsa_sells_biometric', true ) === 'yes' ) )
							{
								sensitive = '';
							}

							const cat = {};

							for( let i = 1; i <= 17; i++ )
							{
								cat[ i ] = sensitive === 'yes' && mapUsqChecked( 'site_features_us_sens_c' + i );
							}

							return {
								box: box,
								laws: laws,
								mode: mode,
								selected: selected,
								sensitive: sensitive,
								cat: cat,
								child: mapUsqTicks( 'site_features_us_child_', mapUsqSensOptions.child, box )
							};
						}

						function mapUsqSensRefresh()
						{
							if( !$mapUsqSens.length )
							{
								return;
							}

							const a = mapUsqSensAnswers();

							$mapUsqSens.toggleClass( 'displayNone', !a.box );
							$( '#map_usq_sens_yes', $mapUsqSens ).toggleClass( 'displayNone', a.sensitive !== 'yes' );
						}

						//title of the first section with a missing answer, '' when none
						let mapUsqLeaveTitle = '';

						//every visible question needs an answer: one radio, or at least one visible box; a kept answer is not asked
						function mapUsqCheckLeave()
						{
							let $first = null;

							mapUsqLeaveTitle = '';

							$mapUsqStep.find( '.map-usq-q, .map-usq-qc' ).each( function(){

								const $group = $( this );
								const $radios = $group.is( '.map-usq-qc' )
									? $group.find( 'input[type="checkbox"]' ).filter( function(){ return !$( this ).closest( '.displayNone' ).length; } )
									: $group.find( 'input[type="radio"]' );
								const missing = !$group.closest( '.displayNone' ).length && !$group.hasClass( 'map-usq-kept' ) && !$radios.filter( ':checked' ).length;

								if( missing )
								{
									mapUsqSetError( $group );

									if( !$first )
									{
										$first = $radios.first();
										mapUsqLeaveTitle = $.trim( $group.closest( '.map-usq-section' ).find( '.map-usq-title' ).first().text() );
									}
								}
								else
								{
									mapUsqClearError( $group );
								}
							});

							if( $first )
							{
								$first.trigger( 'focus' );
								return false;
							}

							return true;
						}

						//unanswered group: flag, text message, and the message joined to the group description
						function mapUsqSetError( $group )
						{
							const errorId = $group.attr( 'aria-labelledby' ) + '_error';
							const text = ( typeof map_usq_txt !== 'undefined' ) ? ( $group.is( '.map-usq-qc' ) ? map_usq_txt.select : map_usq_txt.answer ) : map_settings_need_validation_text;

							$group.addClass( 'map-usq-invalid' ).attr( 'aria-invalid', 'true' );

							if( !document.getElementById( errorId ) )
							{
								$( '<p class="map-usq-error"></p>' ).attr( 'id', errorId ).text( text ).insertAfter( $group.children( 'legend' ) );
							}

							const described = ( $group.attr( 'aria-describedby' ) || '' ).split( ' ' ).filter( Boolean );

							if( described.indexOf( errorId ) === -1 )
							{
								described.push( errorId );
								$group.attr( 'aria-describedby', described.join( ' ' ) );
							}
						}

						function mapUsqClearError( $group )
						{
							const errorId = $group.attr( 'aria-labelledby' ) + '_error';
							const described = ( $group.attr( 'aria-describedby' ) || '' ).split( ' ' ).filter( function( id ){ return id && id !== errorId; } );

							$group.removeClass( 'map-usq-invalid' ).removeAttr( 'aria-invalid' );
							$( document.getElementById( errorId ) ).remove();

							if( described.length )
							{
								$group.attr( 'aria-describedby', described.join( ' ' ) );
							}
							else
							{
								$group.removeAttr( 'aria-describedby' );
							}
						}

						//warnings that are currently shown
						function mapUsqShownWarnings()
						{
							return $mapUsqStep.find( '.map-usq-warn, #map_usq_req_url_invalid, #map_usq_admt_form_invalid' ).filter( function(){ return !$( this ).closest( '.displayNone' ).length; } ).get();
						}

						//text of a warning without its hidden parts
						function mapUsqText( el )
						{
							const $copy = $( el ).clone();

							$copy.find( '.displayNone' ).remove();

							return $copy.text();
						}

						function mapUsqSay( text )
						{
							const $live = $( '#map_usq_live', $mapUsqStep );

							$live.text( '' );
							window.setTimeout( function(){ $live.text( text ); }, 50 );
						}

						// answers set by the linked questions, until the owner changes them: the inferences box by the sharing answer
						let mapUsqAutoInferences = false;

						$mapUsqStep.on( 'change', 'input[name="site_and_policy_settings[ccpa_shares]"]', function(){

							if( !this.checked )
							{
								return;
							}

							const $inferences = $( '#site_features_ccpa_inferences', $mapUsqStep );

							if( this.value === 'yes' )
							{
								if( !$inferences.prop( 'checked' ) )
								{
									$inferences.prop( 'checked', true );
									mapUsqAutoInferences = true;
								}
							}
							else if( mapUsqAutoInferences )
							{
								$inferences.prop( 'checked', false );
								mapUsqAutoInferences = false;
							}
						});

						$mapUsqStep.on( 'change', '#site_features_ccpa_inferences', function(){

							mapUsqAutoInferences = false;
						});

						// age groups: the box stating none is known and the groups exclude each other
						$mapUsqStep.on( 'change', '#site_features_us_child_not_known', function(){

							if( this.checked )
							{
								$( '#site_features_us_child_u13, #site_features_us_child_13_15, #site_features_us_child_16_17', $mapUsqStep ).prop( 'checked', false );
							}
						});

						$mapUsqStep.on( 'change', '#site_features_us_child_u13, #site_features_us_child_13_15, #site_features_us_child_16_17', function(){

							if( this.checked )
							{
								$( '#site_features_us_child_not_known', $mapUsqStep ).prop( 'checked', false );
							}
						});

						// the tick records the links listed at that moment
						$mapUsqStep.on( 'change', '#site_features_ccpa_optout_confirmed', function(){

							if( $mapUsqStep.attr( 'data-map-pa' ) === '1' )
							{
								mapUsqTickSet = this.checked ? mapUsqLastSet : '';
							}
						});

						$mapUsqStep.on( 'change', 'input', function(){

							const $group = $( this ).closest( '.map-usq-q, .map-usq-qc' );
							const shownBefore = mapUsqShownWarnings();

							if( $group.length )
							{
								mapUsqClearError( $group );
							}

							mapUsqInChange = true;
							mapUsqRefresh();
							mapUsqInChange = false;

							const appeared = mapUsqShownWarnings().filter( function( el ){ return shownBefore.indexOf( el ) === -1; } );
							const said = appeared.map( mapUsqText );

							if( mapUsqPendingSay )
							{
								said.unshift( mapUsqPendingSay );
								mapUsqPendingSay = '';
							}

							if( said.length )
							{
								mapUsqSay( said.join( ' ' ) );
							}
						});

						// links to the steps where an answer is changed
						$mapUsqStep.on( 'click', '#map_usq_go_step4', function(){

							mapGoToStep( 4 );
						});

						$mapUsqStep.on( 'click', '#map_usq_go_step2', function(){

							mapGoToStep( 2, { focus: $( '#map_step2_regulations_title', $my_agile_privacy_backend ) } );
						});

						$mapUsqStep.on( 'click', '#map_usq_go_step2_banner', function(){

							const $toggle = $my_agile_privacy_backend.find( '.mapgeo-keep-toggle[data-region="us"], .mapgeo-force-toggle[data-region="us"]' ).first();

							mapGoToStep( 2, { focus: $toggle.length ? $toggle : $( '#map_step2_regulations_title', $my_agile_privacy_backend ) } );
						});

						$( '#step-4', $my_agile_privacy_backend ).on( 'change', 'input', mapUsqRefresh );

						$( '#step-2 :input', $my_agile_privacy_backend ).on( 'change keyup', function(){

							//console.debug( map_backend_prefix + 'change' );

							applyRegulationConfig();

						}).first().trigger('change');

						// Next button click
						$( '.map-wizard-next-btn, .map-wizard-next-btn-first-step', $my_agile_privacy_backend ).on( 'click', function() {

							//console.debug( map_backend_prefix + 'click on next' );

							if( mapWizardSaving )
							{
								return;
							}

							mapWizardSayClear();

							if( validateCurrentStep() )
							{
								// Save current step data before proceeding; a failed save speaks in the status line of the menu
								saveStepData( currentStep + 1 ).done( function( response )
								{
									if( response && response.success )
									{
										if( currentStep < totalSteps )
										{
											currentStep++;
											updateWizardUI();

											$('html, body').animate({
											    scrollTop: $my_agile_privacy_backend.offset().top
											  }, 600);


										}
									}
								});
							}
							else if( currentStep === 2 && mapStep2Missing && typeof map_step2_txt !== 'undefined' )
							{
								map_pupup_notify.warning( $( '<div>' ).text( map_step2_txt.complete.split( '%s' ).join( mapStep2Missing ) ).html() );
							}
							else if( currentStep === 5 && mapUsqLeaveTitle && typeof map_step2_txt !== 'undefined' )
							{
								map_pupup_notify.warning( $( '<div>' ).text( map_step2_txt.complete.split( '%s' ).join( mapUsqLeaveTitle ) ).html() );
							}
							else if( !mapPeBlocked )
							{
								// Show validation error
								map_pupup_notify.warning( map_settings_need_validation_text );
							}
						});


						// Previous button click
						$( '.map-wizard-prev-btn', $my_agile_privacy_backend ).on( 'click', function() {

							//console.debug( map_backend_prefix + 'click on prev' );

							if( currentStep > 1 && !mapWizardSaving )
							{
								mapWizardSayClear();
								currentStep--;
								updateWizardUI();

								$('html, body').animate({
								    scrollTop: $my_agile_privacy_backend.offset().top
								  }, 600);

							}
						});

						// Form submission - Complete Configuration button
						$( '.map-wizard-finish-btn', $my_agile_privacy_backend ).on( 'click', function( e ) {

							//console.debug( map_backend_prefix + 'click on finish' );

							e.preventDefault();

							// Enter in a text field submits through this hidden button: it only finishes from the last step
							if( currentStep !== totalSteps || mapWizardSaving )
							{
								return;
							}

							mapWizardSayClear();

							if( validateCurrentStep() )
							{
								// Save final step data; a failed save speaks in the status line of the menu
								saveStepData( totalSteps + 1 ).done( function( response )
								{
									if( response && response.success )
									{
										// Move to completion step
										currentStep = 7; // Go to completion step
										updateWizardUI();

										// Hide navigation buttons on completion step
										$( '.wizard-navigation', $my_agile_privacy_backend ).hide();

										// Hide progress bar on completion step
										$( '.wizard-progress', $my_agile_privacy_backend ).hide();
									}
								});
							} else {
								// Show validation error
								map_pupup_notify.error( map_settings_error_message_text );
							}
						});

						$( '.map-sensitive-data-toggle', $my_agile_privacy_backend ).on( 'click', function( e ) {
							e.preventDefault();
							$( '.map-sensitive-data-examples', $my_agile_privacy_backend ).slideToggle();
						});

						// Toggle checkbox on policy-card click, decided at click time
						$my_agile_privacy_backend.on( 'click', '.policy-card', function( e ) {
							const $target = $( e.target );

							if( this.getAttribute( 'data-clickable' ) !== 'true' ) return;

							// a label, a link, a button, a tooltip or the read more row keep their own behavior
							if( $target.is( 'input[type="checkbox"], label' ) || $target.closest( 'label, a, button, [data-bs-toggle], .map-card-more-row' ).length ) return;

							const $checkbox = $( this ).find( '.card-footer input[type="checkbox"]' );

							if( $checkbox.length && !$checkbox.prop( 'disabled' ) && !$checkbox.closest( '.d-none' ).length )
							{
								$checkbox.prop( 'checked', !$checkbox.prop( 'checked' ) ).trigger( 'change' );
							}
						});

						// Tie each card link to its card title for screen readers
						$( '.regulation_wrapper', $my_agile_privacy_backend ).each( function() {
							const key = this.getAttribute( 'data-regulation' );
							const title = this.querySelector( '.card-title' );
							const link = this.querySelector( '.map-regulation-link' );

							if( key && title && link )
							{
								title.id = key + '_title';
								link.setAttribute( 'aria-describedby', title.id );
							}
						});

						// Collapse long regulation cards behind a read more button
						const mapRegulationGrid = $my_agile_privacy_backend[0].querySelector( '.map-regulation-grid' );

						if( mapRegulationGrid && window.ResizeObserver && window.CSS && CSS.supports && CSS.supports( 'overflow', 'clip' ) )
						{
							const mapMoreLabel = mapRegulationGrid.getAttribute( 'data-map-more' ) || '';
							const mapLessLabel = mapRegulationGrid.getAttribute( 'data-map-less' ) || '';
							const mapCardParts = new Map();
							const mapHeadCards = new Map();

							const mapSetCardExpanded = function( card, open )
							{
								const parts = mapCardParts.get( card );

								card.classList.toggle( 'is-expanded', open );
								parts.button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
								parts.label.textContent = open ? mapLessLabel : mapMoreLabel;
								parts.icon.classList.toggle( 'fa-chevron-down', !open );
								parts.icon.classList.toggle( 'fa-chevron-up', open );
							};

							const mapMeasureRegulationCards = function( cards )
							{
								// Read everything first, then write, so the observer never loops
								const readings = cards.map( function( card ){
									const parts = mapCardParts.get( card );

									if( !parts.text.getClientRects().length ) return null;

									const line = parseFloat( getComputedStyle( parts.text ).lineHeight );
									const lines = parseFloat( getComputedStyle( card ).getPropertyValue( '--map-card-text-lines' ) );
									const focused = document.activeElement === parts.button;

									if( !isFinite( line ) || !isFinite( lines ) ) return { card: card, parts: parts, needs: false, focused: focused };

									return { card: card, parts: parts, needs: parts.text.scrollHeight - lines * line > 2 * line, focused: focused };
								});

								readings.forEach( function( r ){
									if( !r ) return;

									if( r.needs )
									{
										r.card.classList.add( 'is-clamped' );
										r.parts.row.hidden = false;
										return;
									}

									if( r.focused && r.parts.title )
									{
										r.parts.title.setAttribute( 'tabindex', '-1' );
										r.parts.title.focus( { preventScroll: true } );
										r.parts.title.scrollIntoView( { block: 'nearest', behavior: 'instant' } );
									}

									mapSetCardExpanded( r.card, false );
									r.card.classList.remove( 'is-clamped' );
									r.parts.row.hidden = true;
								});
							};

							Array.prototype.slice.call( mapRegulationGrid.querySelectorAll( '.policy-card' ) ).forEach( function( card ){
								const body = card.querySelector( '.card-body' );

								if( !body || !body.children.length ) return;

								const head = body.children[0];
								const title = head.querySelector( '.card-title' );
								const wrapper = card.closest( '.regulation_wrapper' );
								const regulation = wrapper ? wrapper.getAttribute( 'data-regulation' ) : null;
								const text = document.createElement( 'div' );
								const row = document.createElement( 'div' );
								const button = document.createElement( 'button' );
								const label = document.createElement( 'span' );
								const icon = document.createElement( 'i' );

								text.className = 'map-card-text';
								Array.prototype.slice.call( body.children, 1 ).forEach( function( child ){
									text.appendChild( child );
								});

								row.className = 'map-card-more-row';
								row.hidden = true;
								button.type = 'button';
								button.className = 'map-card-more';
								button.setAttribute( 'aria-expanded', 'false' );
								label.className = 'map-card-more-label';
								label.textContent = mapMoreLabel;
								icon.className = 'fa-solid fa-chevron-down';
								icon.setAttribute( 'aria-hidden', 'true' );
								button.appendChild( label );
								button.appendChild( icon );
								row.appendChild( button );
								body.appendChild( text );
								body.appendChild( row );

								if( regulation )
								{
									text.id = regulation + '_text';
									button.setAttribute( 'aria-controls', text.id );

									if( title )
									{
										title.id = regulation + '_title';
										button.setAttribute( 'aria-describedby', title.id );
									}
								}

								mapCardParts.set( card, { text: text, row: row, button: button, label: label, icon: icon, title: title } );
								mapHeadCards.set( head, card );

								button.addEventListener( 'click', function(){
									const open = !card.classList.contains( 'is-expanded' );

									mapSetCardExpanded( card, open );

									if( !open ) button.scrollIntoView( { block: 'nearest', behavior: 'instant' } );
								});
							});

							const mapCardObserver = new ResizeObserver( function( entries ){
								const cards = [];

								entries.forEach( function( entry ){
									const card = mapHeadCards.get( entry.target );

									if( card && cards.indexOf( card ) === -1 ) cards.push( card );
								});

								mapMeasureRegulationCards( cards );
							});

							mapHeadCards.forEach( function( card, head ){
								mapCardObserver.observe( head );
							});
						}

						updateWizardUI();

						// link of the Colorado notice: the company name is asked in step 3
						if( window.location.hash === '#map_usq_cpa' )
						{
							mapGoToStep( 3, { focus: $( '#identity_name', $my_agile_privacy_backend ) } );
						}

						// the same link clicked while already on this page: the hash alone would not move the wizard
						$( document ).on( 'click', 'a[href$="#map_usq_cpa"]', function( e ){

							e.preventDefault();
							mapGoToStep( 3, { focus: $( '#identity_name', $my_agile_privacy_backend ) } );
						});

						$mapUsqStep.on( 'click', '#map_usq_cpa_go_step3', function(){

							mapGoToStep( 3, { focus: $( '#identity_name', $my_agile_privacy_backend ) } );
						});

						$( '#map_wizard_nav', $my_agile_privacy_backend ).on( 'click', '.map-wizard-step', function(){

							const step = parseInt( this.getAttribute( 'data-step' ), 10 );

							mapGoToStep( step, { save: step > currentStep } );
						});

						$( '#map_policy_assistant_form', $my_agile_privacy_backend ).on( 'change', ':input', mapWizardNavRefresh );

						$( '#site_type', $my_agile_privacy_backend ).on( 'change', mapSiteTypeRefresh );
						mapSiteTypeRefresh();

						//unanswered visible questions of step 5, read without touching the page
						function mapUsqMissing()
						{
							const missing = [];

							$mapUsqStep.find( '.map-usq-q, .map-usq-qc' ).each( function(){

								const $group = $( this );
								const $inputs = $group.is( '.map-usq-qc' )
									? $group.find( 'input[type="checkbox"]' ).filter( function(){ return !$( this ).closest( '.displayNone' ).length; } )
									: $group.find( 'input[type="radio"]' );

								if( !$group.closest( '.displayNone' ).length && !$group.hasClass( 'map-usq-kept' ) && !$inputs.filter( ':checked' ).length )
								{
									missing.push( $inputs.get( 0 ) || this );
								}
							});

							return missing;
						}

						//leaving step 4 needs the confirmation: read from the confirmed signature, not from the box
						function mapPeNeedsConfirm()
						{
							if( !$mapPeConfirm.length )
							{
								return false;
							}

							const s = mapPeState();

							return s.showReq && mapPeConfirmedSignature !== mapPeCurrentSignature( s );
						}

						//what a step still needs, read without touching the page: the elements to complete, in order
						function mapStepMissing( n )
						{
							const $step = $( '#step-' + n, $my_agile_privacy_backend );
							const missing = [];
							const groups = [];

							$step.find( 'input[required], select[required]' ).each( function(){

								const value = $( this ).val();
								let empty = ( typeof value === 'string' ) ? $.trim( value ) === '' : !value;

								if( !empty && this.id === 'identity_name' )
								{
									empty = mapUsqNameEmpty( value );
								}

								if( empty )
								{
									missing.push( this );
								}
							});

							$step.find( 'input[type="checkbox"][data-checkbox-group]' ).each( function(){

								const g = this.getAttribute( 'data-checkbox-group' );
								const $wrapper = g ? $( '.' + g ) : $();

								if( !g || groups.indexOf( g ) !== -1 || ( n === 2 && g === 'map_regulation' ) || ( $wrapper.length && $wrapper.hasClass( 'displayNone' ) ) )
								{
									return;
								}

								groups.push( g );

								const $boxes = $step.find( 'input[type="checkbox"][data-checkbox-group="' + g + '"]' );

								if( !$boxes.filter( ':checked:not(:disabled)' ).length )
								{
									missing.push( $boxes.get( 0 ) );
								}
							});

							if( n === 2 && mapStep2RegulationsMessage() )
							{
								const $first = $mapStep2.find( '.regulation_wrapper, .map-step2-box' ).filter( function(){ return mapStep2Shown( this ); } ).find( 'input[type="checkbox"]:not(:disabled)' ).filter( function(){ return !$( this ).closest( '.d-none' ).length; } ).first();

								missing.push( $first.get( 0 ) || $( '#map_step2_regulations_title', $mapStep2 ).get( 0 ) );
							}

							if( n === 4 && mapPeNeedsConfirm() )
							{
								missing.push( $mapPeConfirm.get( 0 ) );
							}

							if( n === 5 )
							{
								mapUsqMissing().forEach( function( el ){ missing.push( el ); } );
							}

							return missing;
						}

						//highest step a jump can reach now
						function mapWizardLimit()
						{
							return Math.min( totalSteps, Math.max( mapWizardSavedStep + 1, mapWizardMaxStep, currentStep + 1 ) );
						}

						//status area of the menu: one text at a time, after a short delay
						function mapWizardSay( text, delay )
						{
							const $live = $( '#map_wizard_live', $my_agile_privacy_backend );

							window.clearTimeout( mapWizardSayTimer );
							$live.text( '' );
							mapWizardSayTimer = window.setTimeout( function(){ $live.text( text ); }, delay || 50 );
						}

						function mapWizardSayClear()
						{
							window.clearTimeout( mapWizardSayTimer );
							$( '#map_wizard_live', $my_agile_privacy_backend ).text( '' );
						}

						function mapWizardSaveEnd()
						{
							mapWizardSaving = false;
							$( '#map_wizard_nav', $my_agile_privacy_backend ).removeAttr( 'aria-busy' );
						}

						//state of each step in the menu: current, completed, not reached yet, reachable
						function mapWizardNavRefresh()
						{
							const limit = mapWizardLimit();

							$( '#map_wizard_nav .map-wizard-step', $my_agile_privacy_backend ).each( function(){

								const step = parseInt( this.getAttribute( 'data-step' ), 10 );
								const far = step > limit;
								const done = !far && step <= mapWizardSavedStep && !mapStepMissing( step ).length;
								const state = far ? 'far' : ( done ? 'done' : 'open' );

								if( step === currentStep )
								{
									this.setAttribute( 'aria-current', 'step' );
								}
								else
								{
									this.removeAttribute( 'aria-current' );
								}

								$( this ).toggleClass( 'map-wizard-far', far );
								$( this ).find( '.map-wizard-done' ).toggleClass( 'displayNone', !done );
								$( this ).find( '.map-wizard-say' ).each( function(){
									$( this ).toggleClass( 'displayNone', this.getAttribute( 'data-map-state' ) !== state );
								});
							});
						}

						function mapWizardFocus( $target )
						{
							if( $target && $target.length )
							{
								$target.get( 0 ).scrollIntoView( { block: 'center' } );
								$target.trigger( 'focus' );
							}
						}

						function mapWizardTitle( step )
						{
							return $( '#step-' + step + ' h3', $my_agile_privacy_backend ).first().attr( 'tabindex', '-1' );
						}

						//focus on the first missing element of a step, unless its own messages already moved it there
						function mapWizardFocusMissing( step )
						{
							const el = document.getElementById( 'step-' + step );
							const first = mapStepMissing( step )[0];

							if( el && first && !$.contains( el, document.activeElement ) )
							{
								mapWizardFocus( $( first ) );
							}
						}

						//arrival on the current step; asked is the step requested when the jump stopped before it
						function mapWizardArrive( $focus, asked )
						{
							updateWizardUI();

							if( !asked )
							{
								mapWizardFocus( ( $focus && $focus.length ) ? $focus : mapWizardTitle( currentStep ) );
								return;
							}

							const step = currentStep;
							const text = map_wizard_txt.stop.split( '%1$d' ).join( String( asked ) ).split( '%2$d' ).join( String( step ) );

							if( !mapStepMissing( step ).length )
							{
								mapWizardFocus( mapWizardTitle( step ) );
								mapWizardSay( text, 100 );
								return;
							}

							// the step is shown first, then its own messages, then the menu
							window.setTimeout( function(){

								if( currentStep !== step )
								{
									return;
								}

								validateCurrentStep();
								mapWizardFocusMissing( step );
								mapWizardSay( text, 300 );
							}, 100 );
						}

						//every jump between steps: the menu, the links inside the steps and the link of the Colorado notice
						function mapGoToStep( step, options )
						{
							const o = options || {};

							if( mapWizardSaving || currentStep > totalSteps || !( step >= 1 && step <= totalSteps ) )
							{
								return;
							}

							// the current step: nothing, except the focus a link asks for
							if( step === currentStep )
							{
								mapWizardFocus( o.focus );
								return;
							}

							mapWizardSayClear();

							if( step < currentStep )
							{
								currentStep = step;
								mapWizardArrive( o.focus );
								return;
							}

							const target = Math.min( step, mapWizardLimit() );

							if( !validateCurrentStep() )
							{
								// steps 2, 4 and 5 already speak for themselves when they have a message of their own
								const $countriesMsg = $( '#map_step2_countries_msg', $mapStep2 );
								const ownStep2 = currentStep === 2 && ( mapStep2RegulationsMessage() !== '' || ( $countriesMsg.length > 0 && mapStep2Shown( $countriesMsg[0] ) ) );

								if( !ownStep2 && !( currentStep === 4 && mapPeBlocked ) && !( currentStep === 5 && mapUsqLeaveTitle !== '' ) )
								{
									mapWizardSay( map_settings_need_validation_text, 100 );
								}

								mapWizardFocusMissing( currentStep );
								return;
							}

							let arrival = target;

							for( let s = currentStep + 1; s < target; s++ )
							{
								if( mapStepMissing( s ).length )
								{
									arrival = s;
									break;
								}
							}

							const arrive = function()
							{
								currentStep = arrival;
								mapWizardArrive( o.focus, arrival < step ? step : 0 );
							};

							if( o.save )
							{
								saveStepData( arrival, true ).done( function( response ){

									if( response && response.success )
									{
										arrive();
									}
								});
							}
							else
							{
								arrive();
							}
						}

						//site type: the label and the help of the questions it highlights; a locked row shows the label only
						function mapSiteTypeRefresh()
						{
							const type = ( $( '#site_type', $my_agile_privacy_backend ).val() || '' ) + '';

							$my_agile_privacy_backend.find( '[data-map-st]' ).each( function(){

								const $q = $( this );
								const on = type !== '' && ( $q.attr( 'data-map-st' ) || '' ).split( ' ' ).indexOf( type ) !== -1;
								const $target = $q.is( 'fieldset' ) ? $q : $q.find( 'input[type="checkbox"]' ).first();
								const base = $q.is( 'fieldset' ) ? ( $q.attr( 'id' ) || '' ).replace( /_group$/, '' ) : ( $target.attr( 'id' ) || '' );
								// on a locked row the label sits right after the dimmed box
								const $label = $( document.getElementById( base + '_st' ) );
								const $help = $q.find( '.map-st-help' ).first();
								const help = on && $help.length > 0 && !$q.hasClass( 'forbiddenArea' );

								$label.toggleClass( 'displayNone', !on );
								$help.toggleClass( 'displayNone', !help );

								if( $label.length )
								{
									mapUsqDescribe( $target, $label.attr( 'id' ), on );
								}

								if( $help.length )
								{
									mapUsqDescribe( $target, $help.attr( 'id' ), help );
								}
							});
						}
					}

					if( init_generic_options )
					{
						if( typeof $.fn.wpColorPicker === 'function' )
						{
							$( '.wpColorPicker' ).wpColorPicker();
						}

						//preview
						var $preview_cookiebanner = $( '#preview-cookiebanner' );

						if( $preview_cookiebanner.length )
						{
							console.debug( map_backend_prefix + '#preview-cookiebanner context');

							var $all_preview_fields = $( '*[data-preview]' );

							var $all_view_buttons = $( 'button[data-view]', '#device-view-container' );

							$all_preview_fields.each(function(){
								var $this = $( this );

								$this.on( 'change', function( e, autoInit ){
									var preview_attr = $this.attr( 'data-preview' );

									$preview_cookiebanner.removeClass( 'displayNone' );

									var this_value = $this.val();

									switch( preview_attr )
									{
										case 'iab':

											if( $this.is( ':checked') )
											{
												//console.log( 'iab checked');

												$('.added_iab_text').removeClass( 'displayNone' );
												$preview_cookiebanner.addClass( 'map-iab-context' );
											}
											else
											{
												//console.log( 'iab NOT checked');

												$('.added_iab_text').addClass( 'displayNone' );
												$preview_cookiebanner.removeClass( 'map-iab-context' );
											}

											break;


										case 'bg_color':
											$preview_cookiebanner.css( 'background-color', this_value );
											break;

										case 'text_color':
											$( '.text', $preview_cookiebanner ).css( 'background-color', this_value );
											break;

										case 'accept':
											$( '#preview-' + preview_attr, $preview_cookiebanner ).css( 'background-color', this_value );
											$( '#detail-preview-' + preview_attr).css( 'background-color', this_value );
											break;

										case 'refuse':
										case 'customize':
											$( '#preview-' + preview_attr, $preview_cookiebanner ).css( 'background-color', this_value );
											break;

										case 'refuse-text-color':
											$( '#preview-refuse .preview-button-label', $preview_cookiebanner ).css( 'background', this_value );
											break;

										case 'customize-text-color':
											$( '#preview-customize .preview-button-label', $preview_cookiebanner ).css( 'background', this_value );
											break;

										case 'text-size':
										case 'line-height':
											// preview bars follow the text size and line height
											var map_prev_size = parseInt( jQuery( '#text_size_field' ).val(), 10 );
											var map_prev_lh   = parseInt( jQuery( '#text_lineheight_field' ).val(), 10 );

											$( '#preview-text-container .text', $preview_cookiebanner ).css( {
												'height'        : Math.max( 2, Math.round( ( isNaN( map_prev_size ) ? 18 : map_prev_size ) / 3.6 ) ) + 'px',
												'margin-bottom' : Math.max( 1, Math.round( ( isNaN( map_prev_lh ) ? 30 : map_prev_lh ) / 6 ) ) + 'px'
											} );
											break;

										case 'buttons-order':
											var map_order_ids = { accept : 'preview-accept', reject : 'preview-refuse', customize : 'preview-customize' };
											var map_order_box = document.getElementById( 'preview-button-container' );

											if( map_order_box )
											{
												String( this_value || 'accept_reject_customize' ).split( '_' ).forEach( function( name ) {
													var button = document.getElementById( map_order_ids[ name ] );

													if( button ) { map_order_box.appendChild( button ); }
												} );
											}
											break;

										case 'border_radius':
											$preview_cookiebanner.css( 'border-radius', this_value +'px' );
											$( '.preview-button', $preview_cookiebanner ).css( 'border-radius', this_value + 'px' );
											$( '#detail-preview-accept' ).css( 'border-radius', this_value + 'px' );
											break;

										case 'accept-text':
											$( '#detail-preview-accept .preview-botton-text' ).text( this_value );
											break;

										case 'accept-text-color':
											$( '#detail-preview-accept' ).css( 'color', this_value );
											$( '.preview-button-icon','#detail-preview-accept' ).css( 'background-color', this_value );
											$( '#preview-accept .preview-button-label', $preview_cookiebanner ).css( 'background', this_value );
											break;

										case 'floating_banner':

											if( this_value == false )
											{
												$preview_cookiebanner.removeClass( 'map_floating_banner' );
											}
											else if( this_value == true )
											{
												$preview_cookiebanner.addClass( 'map_floating_banner' );
											}
											break;

										case 'shadow':

											$preview_cookiebanner.removeClassStartingWith( 'map-shadow-' );

											if( this_value === 'map-shadow-soft' || this_value === 'map-shadow-hard' )
											{
												$preview_cookiebanner.addClass( this_value );
											}

											break;

										case 'title_background_color':
											jQuery( '#preview-title', $preview_cookiebanner ).css( 'background-color', this_value );
											break;

										case 'title_color':
											jQuery( '#preview-title', $preview_cookiebanner ).css( 'color', this_value );
											jQuery( '.banner-title-logo', '#preview-title' ).css( 'background', this_value );
											break;

										case 'title_text':
											if( this_value == '' )
											{
												var heading_color = jQuery( '[data-preview="title_color"]' ).val();

												jQuery( '#preview-title', $preview_cookiebanner ).html( '<div class="banner-title-logo" style="background:' + heading_color + ';"></div>  My Agile Privacy®' );
											}
											else
											{
												jQuery( '#preview-title', $preview_cookiebanner ).text( this_value );
											}
											break;

										case 'mapSize':

											$preview_cookiebanner.removeClassStartingWith( preview_attr );

											var newClass = "";

											switch( this_value )
											{
												case 'sizeWideBranded':
													newClass = "mapSizeWideBranded";
													break;
												case 'sizeWide':
													newClass = "mapSizeWide";
													break;
												case 'sizeBig':
													newClass = "mapSizeBig mapSizeBoxed";
													break;
												case 'sizeBoxed':
													newClass = "mapSizeBoxed";
													break;
											}

											$preview_cookiebanner.addClass( newClass );

											break;

										case 'mapPosition':

											$preview_cookiebanner.removeClassStartingWith( preview_attr );

											var vertical_value = jQuery( '#cookie_banner_vertical_position_field' ).val();
											var horizontal_value = jQuery( '#cookie_banner_horizontal_position_field' ).val();

											var newClass = "mapPosition" + vertical_value + horizontal_value;

											$preview_cookiebanner.addClass( newClass );

											break;

										case 'bannerTitle':

											var this_meaning = $this.attr( 'data-meaning' );

											if( $this.is( ':checked' ) )
											{
												if( this_meaning == "1" )
												{

													jQuery( '#preview-title', $preview_cookiebanner ).show();
												}
												else
												{

													jQuery( '#preview-title', $preview_cookiebanner ).hide();
												}
											}
											else
											{
												if( this_meaning == "1" )
												{

													jQuery( '#preview-title', $preview_cookiebanner ).hide();
												}
												else
												{

													jQuery( '#preview-title', $preview_cookiebanner ).show();
												}
											}

											break;

											case 'button_icon':

												var this_meaning = $this.attr( 'data-meaning' );

												if( $this.is( ':checked' ) )
												{
													if( this_meaning == "1" )
													{

														jQuery( '#accept-detail-preview .preview-button-icon' ).show();
													}
													else
													{

														jQuery( '#accept-detail-preview .preview-button-icon' ).hide();
													}
												}
												else
												{
													if( this_meaning == "1" )
													{

														jQuery( '#accept-detail-preview .preview-button-icon' ).hide();
													}
													else
													{

														jQuery( '#accept-detail-preview .preview-button-icon' ).show();
													}
												}


											break;

										default: //noaction


									}
								}).trigger( 'change', true );
							});

							$all_view_buttons.each(function(){
								var $button = $( this );
								var device = $button.attr( 'data-view' );

								$button.bind( 'click', function( e ){
									e.preventDefault();

									$all_view_buttons.removeClass( 'active' );
									$button.addClass( 'active' );

									switch( device )
									{
										case 'mobile':
											$( '.browser', '#live-preview' ).addClass( 'mobile-view' );

										break;
										case 'desktop':
											$( '.browser', '#live-preview' ).removeClass( 'mobile-view' );
										default:
									}
								});
							});
						}


						var $save_trigger_buttons = $( '.fake-save-button' );
						if( $save_trigger_buttons.length )
						{
							//console.debug( map_backend_prefix + '.fake-save-button context');

							$save_trigger_buttons.on( 'click', function( e )
							{
								e.preventDefault();

								$( '#map-save-button' ).trigger( 'click' );
							});
						}

						var $color_preset_select = $( '#color_preset' );

						if( $color_preset_select.length )
						{
							//console.debug( map_backend_prefix + '#color_preset context');

							$color_preset_select.on( 'change', function(){
								var preset = $color_preset_select.val();

								var $text_color_input = $( '#text_field' );
								var $banner_background_input = $( '#background_field' );

								var $heading_background_input = $( '#heading_background_color_field' );
								var $heading_color_input = $( '#heading_text_color_field' );

								var $accept_button_text_color_input = $( '#button_accept_link_color_field' );
								var $accept_button_background_input = $( '#button_accept_button_color_field' );

								var $refuse_button_text_color_input = $( '#button_reject_link_color_field' );
								var $refuse_button_background_input = $( '#button_reject_button_color_field' );

								var $customize_button_text_color_input = $( '#button_customize_link_color_field' );
								var $customize_button_background_input = $( '#button_customize_button_color_field' );

								switch( preset )
								{
									case 'light':
										$text_color_input = $( '#text_field' ).val( '#333333' ).trigger( 'change' );
										$banner_background_input = $( '#background_field' ).val( '#ffffff' ).trigger( 'change' );

										$heading_color_input = $( '#heading_text_color_field' ).val( '#ffffff' ).trigger( 'change' );
										$heading_background_input = $( '#heading_background_color_field' ).val( '#0279ff' ).trigger( 'change' );

										$accept_button_text_color_input = $( '#button_accept_link_color_field' ).val( '#ffffff' ).trigger( 'change' );
										$accept_button_background_input = $( '#button_accept_button_color_field' ).val( '#32ade6' ).trigger( 'change' );

										$refuse_button_text_color_input = $( '#button_reject_link_color_field' ).val( '#ffffff' ).trigger( 'change' );
										$refuse_button_background_input = $( '#button_reject_button_color_field' ).val( '#32ade6' ).trigger( 'change' );

										$customize_button_text_color_input = $( '#button_customize_link_color_field' ).val( '#ffffff' ).trigger( 'change' );
										$customize_button_background_input = $( '#button_customize_button_color_field' ).val( '#32ade6' ).trigger( 'change' );
									break;

									case 'dark':
										$text_color_input = $( '#text_field' ).val( '#989899' ).trigger( 'change' );
										$banner_background_input = $( '#background_field' ).val( '#2c2c2e' ).trigger( 'change' );

										$heading_color_input = $( '#heading_text_color_field' ).val( '#ffffff' ).trigger( 'change' );
										$heading_background_input = $( '#heading_background_color_field' ).val( '#1c1c1e' ).trigger( 'change' );

										$accept_button_text_color_input = $( '#button_accept_link_color_field' ).val( '#ffffff' ).trigger( 'change' );
										$accept_button_background_input = $( '#button_accept_button_color_field' ).val( '#5e5ce6' ).trigger( 'change' );

										$refuse_button_text_color_input = $( '#button_reject_link_color_field' ).val( '#ffffff' ).trigger( 'change' );
										$refuse_button_background_input = $( '#button_reject_button_color_field' ).val( '#5e5ce6' ).trigger( 'change' );

										$customize_button_text_color_input = $( '#button_customize_link_color_field' ).val( '#ffffff' ).trigger( 'change' );
										$customize_button_background_input = $( '#button_customize_button_color_field' ).val( '#5e5ce6' ).trigger( 'change' );
									break;

									case 'parchment':
										$text_color_input = $( '#text_field' ).val( '#784B2A' ).trigger( 'change' );
										$banner_background_input = $( '#background_field' ).val( '#FDF5E7' ).trigger( 'change' );

										$heading_color_input = $( '#heading_text_color_field' ).val( '#FDF5E7' ).trigger( 'change' );
										$heading_background_input = $( '#heading_background_color_field' ).val( '#784B2A' ).trigger( 'change' );

										$accept_button_text_color_input = $( '#button_accept_link_color_field' ).val( '#FDF5E7' ).trigger( 'change' );
										$accept_button_background_input = $( '#button_accept_button_color_field' ).val( '#784B2A' ).trigger( 'change' );

										$refuse_button_text_color_input = $( '#button_reject_link_color_field' ).val( '#FDF5E7' ).trigger( 'change' );
										$refuse_button_background_input = $( '#button_reject_button_color_field' ).val( '#784B2A' ).trigger( 'change' );

										$customize_button_text_color_input = $( '#button_customize_link_color_field' ).val( '#FDF5E7' ).trigger( 'change' );
										$customize_button_background_input = $( '#button_customize_button_color_field' ).val( '#784B2A' ).trigger( 'change' );

									break;

									case 'wintersky':
										$text_color_input = $( '#text_field' ).val( '#2A4178' ).trigger( 'change' );
										$banner_background_input = $( '#background_field' ).val( '#E7F2FD' ).trigger( 'change' );

										$heading_color_input = $( '#heading_text_color_field' ).val( '#E7F2FD' ).trigger( 'change' );
										$heading_background_input = $( '#heading_background_color_field' ).val( '#2A4178' ).trigger( 'change' );

										$accept_button_text_color_input = $( '#button_accept_link_color_field' ).val( '#E7F2FD' ).trigger( 'change' );
										$accept_button_background_input = $( '#button_accept_button_color_field' ).val( '#2A4178' ).trigger( 'change' );

										$refuse_button_text_color_input = $( '#button_reject_link_color_field' ).val( '#E7F2FD' ).trigger( 'change' );
										$refuse_button_background_input = $( '#button_reject_button_color_field' ).val( '#2A4178' ).trigger( 'change' );

										$customize_button_text_color_input = $( '#button_customize_link_color_field' ).val( '#E7F2FD' ).trigger( 'change' );
										$customize_button_background_input = $( '#button_customize_button_color_field' ).val( '#2A4178' ).trigger( 'change' );

									break;

									case 'mistyforest':
										$text_color_input = $( '#text_field' ).val( '#2A7858' ).trigger( 'change' );
										$banner_background_input = $( '#background_field' ).val( '#E7FDE9' ).trigger( 'change' );

										$heading_color_input = $( '#heading_text_color_field' ).val( '#E7FDE9' ).trigger( 'change' );
										$heading_background_input = $( '#heading_background_color_field' ).val( '#2A7858' ).trigger( 'change' );

										$accept_button_text_color_input = $( '#button_accept_link_color_field' ).val( '#E7FDE9' ).trigger( 'change' );
										$accept_button_background_input = $( '#button_accept_button_color_field' ).val( '#2A7858' ).trigger( 'change' );

										$refuse_button_text_color_input = $( '#button_reject_link_color_field' ).val( '#E7FDE9' ).trigger( 'change' );
										$refuse_button_background_input = $( '#button_reject_button_color_field' ).val( '#2A7858' ).trigger( 'change' );

										$customize_button_text_color_input = $( '#button_customize_link_color_field' ).val( '#E7FDE9' ).trigger( 'change' );
										$customize_button_background_input = $( '#button_customize_button_color_field' ).val( '#2A7858' ).trigger( 'change' );

									break;

									case 'greentea':
										$text_color_input = $( '#text_field' ).val( '#69782A' ).trigger( 'change' );
										$banner_background_input = $( '#background_field' ).val( '#FAFDE7' ).trigger( 'change' );

										$heading_color_input = $( '#heading_text_color_field' ).val( '#FAFDE7' ).trigger( 'change' );
										$heading_background_input = $( '#heading_background_color_field' ).val( '#69782A' ).trigger( 'change' );

										$accept_button_text_color_input = $( '#button_accept_link_color_field' ).val( '#FAFDE7' ).trigger( 'change' );
										$accept_button_background_input = $( '#button_accept_button_color_field' ).val( '#69782A' ).trigger( 'change' );

										$refuse_button_text_color_input = $( '#button_reject_link_color_field' ).val( '#FAFDE7' ).trigger( 'change' );
										$refuse_button_background_input = $( '#button_reject_button_color_field' ).val( '#69782A' ).trigger( 'change' );

										$customize_button_text_color_input = $( '#button_customize_link_color_field' ).val( '#FAFDE7' ).trigger( 'change' );
										$customize_button_background_input = $( '#button_customize_button_color_field' ).val( '#69782A' ).trigger( 'change' );

									break;

									case 'lavender':
										$text_color_input = $( '#text_field' ).val( '#5D2A78' ).trigger( 'change' );
										$banner_background_input = $( '#background_field' ).val( '#FDE7FB' ).trigger( 'change' );

										$heading_color_input = $( '#heading_text_color_field' ).val( '#FDE7FB' ).trigger( 'change' );
										$heading_background_input = $( '#heading_background_color_field' ).val( '#5D2A78' ).trigger( 'change' );

										$accept_button_text_color_input = $( '#button_accept_link_color_field' ).val( '#FDE7FB' ).trigger( 'change' );
										$accept_button_background_input = $( '#button_accept_button_color_field' ).val( '#5D2A78' ).trigger( 'change' );

										$refuse_button_text_color_input = $( '#button_reject_link_color_field' ).val( '#FDE7FB' ).trigger( 'change' );
										$refuse_button_background_input = $( '#button_reject_button_color_field' ).val( '#5D2A78' ).trigger( 'change' );

										$customize_button_text_color_input = $( '#button_customize_link_color_field' ).val( '#FDE7FB' ).trigger( 'change' );
										$customize_button_background_input = $( '#button_customize_button_color_field' ).val( '#5D2A78' ).trigger( 'change' );

									break;

									default:
										//
									break;
								}
							});
						}

						$( "select[name^='microsoft_consent_']" ).each( function(){

							var $this = $( this );
							var $row = $this.closest( '.row' );
							var $alertDiv = $this.siblings( '.suggested-value-alert' );

							if( $this.val() === 'granted' )
							{
								$this.addClass( 'is-invalid' );
								$row.addClass( 'alert-warning' );
								$alertDiv.removeClass( 'd-none' );
							}
						});

						$( "select[name^='microsoft_consent_']" ).on( 'change', function() {

							var $this = $( this );
							var $row = $this.closest( '.row' );
							var $alertDiv = $this.siblings( '.suggested-value-alert' );

							if( $this.val() === 'granted')
							{
								$this.addClass( 'is-invalid' );
								$row.addClass( 'alert-warning' );
								$alertDiv.removeClass( 'd-none' );
							}
							else if( $this.val() === 'denied' )
							{
								$this.removeClass( 'is-invalid' );
								$row.removeClass( 'alert-warning' );
								$alertDiv.addClass( 'd-none' );
							}
						});

						$( ".cmode_v2_implementation_type_options[data-value='native'] select[name^='cmode_v2_gtag_']" ).each( function(){

							var $this = $( this );
							var $row = $this.closest( '.row' );
							var $alertDiv = $this.siblings( '.suggested-value-alert' );

							if( $this.val() === 'granted' )
							{
								$this.addClass( 'is-invalid' );
								$row.addClass( 'alert-warning' );
								$alertDiv.removeClass( 'd-none' );
							}
						});

						$( ".cmode_v2_implementation_type_options[data-value='native']" ).on( 'change', 'select[name^="cmode_v2_gtag_"]', function() {

							var $this = $( this );
							var $row = $this.closest( '.row' );
							var $alertDiv = $this.siblings( '.suggested-value-alert' );

							if( $this.val() === 'granted')
							{
								$this.addClass( 'is-invalid' );
								$row.addClass( 'alert-warning' );
								$alertDiv.removeClass( 'd-none' );
							}
							else if( $this.val() === 'denied' )
							{
								$this.removeClass( 'is-invalid' );
								$row.removeClass( 'alert-warning' );
								$alertDiv.addClass( 'd-none' );
							}
						});

						//check if buttons background are equals
						$( '#cookie_banner_options_container input[type="color"][id$="_button_color_field"]' ).on( 'change', checkButtonsEqualColors ).trigger( 'change' );
						$( '#cookie_banner_options_container input[type="color"][id$="_link_color_field"]' ).on( 'change', checkButtonsEqualColors );

						//normalize buttons background color
						$( '#cookie_banner_options_container .standardize_colors_button' ).on( 'click', function( e ) {
							e.preventDefault();
							standardizeColors();
						});

						// bof Code Higlight via Prisma.js in admin fields

						var $textarea_code_editor = $( 'textarea.code-editor' );

						if( $textarea_code_editor.length )
						{
							//console.debug( map_backend_prefix + '#color_preset context');

							$textarea_code_editor.each(function (){
								var $this = $(this);

								let codeContainer = $this.next();
								let codeRender = codeContainer.find('code');

								// on input we update di pre -> code values
								$this.on('input', function () {
									let text = $this.val();

									if (text[text.length - 1] == "\n") { // If the last character is a newline character
										text += " "; // Add a placeholder space character to the final line
									}

									let text_replaced = text.replace(new RegExp("&", "g"), "&amp;").replace(new RegExp("<", "g"), "&lt;");

									codeRender.html( text_replaced );

									Prism.highlightElement( codeRender[0] );

								});


								$this.on( 'input scroll', function () {
									// Get and set x and y
									codeContainer.scrollTop($(this).scrollTop());
									codeContainer.scrollLeft($(this).scrollLeft());
								});

								$this.on( 'keydown', function (event) {

									if (event.key == "Tab") {
										/* Tab key pressed */
										event.preventDefault(); // stop normal
										let code = $this.val();
										let before_tab = code.slice(0, this.selectionStart); // text before tab
										let after_tab = code.slice(this.selectionEnd, this.value.length); // text after tab
										let cursor_pos = this.selectionEnd + 1; // where cursor moves after tab - moving forward by 1 char to after tab
										$this.val(before_tab + "\t" + after_tab); // add tab char
										// move cursor
										this.selectionStart = cursor_pos;
										this.selectionEnd = cursor_pos;

										$this.trigger( 'input' );
									}
								});
							});
						}

						// eof Code Higlight via Prisma.js in admin fields

						//dynamic map-btn-add / map-btn-remove
						createDynamicFields( '#my_agile_privacy_backend' );
					}

					//bof hash url navigation // tabbed content
					var $map_tab_buttons = $my_agile_privacy_backend.find( '.nav-pills [data-bs-toggle="pill"]' );

					var map_restore_tab = function( last_attempt ){

						var hash = window.location.hash;

						$map_tab_buttons.each( function( key, val ){
							var $val = $( val );

							if( hash && hash == $val.attr( 'data-bs-target' ) && !$val.hasClass( 'active' ) )
							{
								if( $val.is( ':visible' ) )
								{
									$val.trigger( 'click' );
								}

								if( !$val.hasClass( 'active' ) && ( last_attempt || !$val.closest( '.loadingWrapper.displayNone' ).length ) )
								{
									history.replaceState( null, '', window.location.pathname + window.location.search );
								}
							}
						});
					};

					map_restore_tab( false );

					if( $map_tab_buttons.closest( '.loadingWrapper.displayNone' ).length )
					{
						$my_agile_privacy_backend.one( 'mapDomLoaded', function(){
							map_restore_tab( true );
						});
					}

					$map_tab_buttons.on( 'show.bs.tab', function(){
						history.replaceState( null, '', $( this ).attr( 'data-bs-target' ) );
					});

					//eof hash url navigation // tabbed content

					var tooltipTriggerList = [].slice.call( document.querySelectorAll( '[data-bs-toggle="tooltip"]' ) );
					var tooltipList = tooltipTriggerList.map( function( tooltipTriggerEl ) {
						return new bootstrap.Tooltip(tooltipTriggerEl)
					});

					document.addEventListener( 'keydown', function( e ) {
						if( e.key === 'Escape' )
						{
							tooltipList.forEach( function( tooltip ) { tooltip.hide(); } );
						}
					});
				}

				//policy edit info box
				var $map_policy_infobox = $( '#_my_agile_privacy_backend' );

				if( $map_policy_infobox.length && typeof bootstrap !== 'undefined' )
				{
					var infoboxTooltipList = [];

					$map_policy_infobox.find( '[data-bs-toggle="tooltip"]' ).each( function() {
						if( !bootstrap.Tooltip.getInstance( this ) )
						{
							infoboxTooltipList.push( new bootstrap.Tooltip( this ) );
						}
					});

					if( infoboxTooltipList.length )
					{
						document.addEventListener( 'keydown', function( e ) {
							if( e.key === 'Escape' )
							{
								infoboxTooltipList.forEach( function( tooltip ) { tooltip.hide(); } );
							}
						});
					}
				}


			});

			console.debug( map_backend_prefix + 'backend init end.');

		}
		catch( error )
		{
			console.error( error );
		}

	});


	$.fn.removeClassStartingWith = function ( filter ) {

		try{

			$( this ).removeClass( function( index, className ) {
				return ( className.match( new RegExp("\\S*" + filter + "\\S*", 'g' ) ) || []).join( ' ' );
			});

			return this;

		}
		catch( error )
		{
			console.error( error );
		}
	};

	//f for creating dynamic fields (js_dependencies_field)
	function createDynamicFields( $extrawrapper )
	{
		try {

			//add button
			$( $extrawrapper ).on( 'click', '.map-btn-add', function( e ){

				//console.debug( map_backend_prefix + 'click on mapx-btn-add' );

				e.preventDefault();

				var this_button = $( this );
				var box_container = this_button.closest( '.dynamic_fields_container' );
				var current_dynamic_entry = this_button.parents( '.map-dynamic-entry:first' );
				var cloned_item = current_dynamic_entry.clone();
				cloned_item.find( 'input' ).val( '' );
				cloned_item.find( 'select' ).css( 'width', '300px' );
				box_container.append( cloned_item );

				box_container.find( '.map-dynamic-entry:not(:last) .map-btn-add' )
									.removeClass( 'map-btn-add' ).addClass( 'map-btn-remove' )
									.removeClass( 'btn-success' ).addClass( 'btn-danger' )
									.html( '-' );

			});

			//remove button
			$( $extrawrapper ).on( 'click', '.map-btn-remove', function( e ){
				e.preventDefault();
				$( this ).parents( '.map-dynamic-entry:first' ).remove();
			});

		}
		catch( error )
		{
			console.error( error );
		}
	};


	// same result as MyAgilePrivacy::clean_hex_color()
	function cleanHexColor( hex )
	{
		hex = ( typeof hex === 'string' || typeof hex === 'number' ) ? String( hex ).toLowerCase() : ( hex === true ? '1' : '' );

		if( hex.length === 7 || hex.length === 4 ) hex = hex.substring( 1 );

		if( /^[a-f0-9]{6}$/.test( hex ) ) return '#' + hex;

		if( /^[a-f0-9]{3}$/.test( hex ) ) return '#' + hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];

		return '#000000';
	}

	//check if buttons background are equals
	function checkButtonsEqualColors()
	{
		try{
			// Check background colors
			const bgColors = $( '#cookie_banner_options_container input[type="color"][id$="_button_color_field"]' )
				.map(function() {
					return cleanHexColor( $( this ).val() );
				}).get();

			const bgAllEqual = bgColors.every( color => color === bgColors[0] );

			// Check link colors
			const linkColors = $( '#cookie_banner_options_container input[type="color"][id$="_link_color_field"]' )
				.map(function() {
					return cleanHexColor( $( this ).val() );
				}).get();

			const linkAllEqual = linkColors.every( color => color === linkColors[0] );

			// Show/hide alert based on results
			if( bgAllEqual && linkAllEqual )
			{
				$( '#map_buttons_background_alert' ).addClass( 'd-none' );
			}
			else
			{
				$( '#map_buttons_background_alert' ).removeClass( 'd-none' );
			}
		}
		catch( error )
		{
			console.error( error );
		}
	}

	//normalize buttons background color
	function standardizeColors()
	{
		try{
			// Standardize background colors
			var sourceBgColor = $( '#button_accept_button_color_field' ).val();
			$( '#button_reject_button_color_field, #button_customize_button_color_field' )
				.val( sourceBgColor )
				.trigger( 'change' );

			console.debug( map_backend_prefix + 'Background colors standardized to: ' + sourceBgColor);

			// Standardize link colors
			var sourceLinkColor = $( '#button_accept_link_color_field' ).val();
			$( '#button_reject_link_color_field, #button_customize_link_color_field' )
				.val( sourceLinkColor )
				.trigger( 'change' );

			console.debug( map_backend_prefix + 'Link colors standardized to: ' + sourceLinkColor);
		}
		catch( error )
		{
			console.error( error );
		}
	}

	// Toast notifications: .success() / .error() / .warning().
	var map_pupup_notify =
	{
		LIFE : 4000,

		error   : function( message ) { this.build( message, 'error',   'fa-xmark' ); },
		success : function( message ) { this.build( message, 'success', 'fa-check' ); },
		warning : function( message ) { this.build( message, 'warning', 'fa-exclamation' ); },

		// One strip holds them all, so a second toast stacks under the first.
		toaster : function()
		{
			var $t = $( '.map-toaster' );
			if ( ! $t.length ) { $t = $( '<div class="map-toaster"></div>' ).appendTo( 'body' ); }
			return $t;
		},

		build : function( message, kind, icon )
		{
			try{
				var self = this;
				var elm  = $( '<div class="map_notify_popup is-' + kind + '" role="status" aria-live="polite"></div>' );

				$( '<span class="map-toast-ico" aria-hidden="true"><i class="fa-solid ' + icon + '"></i></span>' ).appendTo( elm );
				$( '<span class="map-toast-msg"></span>' ).html( message ).appendTo( elm );

				this.toaster().append( elm );

				// Two frames: the starting state is painted before the transition.
				window.requestAnimationFrame( function(){
					window.requestAnimationFrame( function(){ elm.addClass( 'is-visible' ); } );
				} );

				self.arm( elm );
			}
			catch( error )
			{
				console.error( error );
			}
		},

		// The countdown pauses while the pointer is on the toast and while the tab is in the background.
		arm : function( elm )
		{
			var self = this, timer = null, left = this.LIFE, startedAt = 0;

			function stop()
			{
				if ( timer === null ) { return; }
				window.clearTimeout( timer );
				timer = null;
				left -= ( Date.now() - startedAt );
			}
			function start()
			{
				if ( timer !== null || left <= 0 ) { return; }
				startedAt = Date.now();
				timer = window.setTimeout( function(){ self.dismiss( elm, onHidden ); }, left );
			}
			function onHidden()
			{
				document.removeEventListener( 'visibilitychange', onVisibility );
			}
			function onVisibility()
			{
				if ( document.hidden ) { stop(); } else { start(); }
			}

			document.addEventListener( 'visibilitychange', onVisibility );
			elm.on( 'mouseenter', stop ).on( 'mouseleave', start );
			elm.on( 'click', function(){ stop(); self.dismiss( elm, onHidden ); } );

			if ( ! document.hidden ) { start(); }
		},

		dismiss : function( elm, done )
		{
			if ( elm.data( 'leaving' ) ) { return; }
			elm.data( 'leaving', true ).removeClass( 'is-visible' ).addClass( 'is-leaving' );
			window.setTimeout( function(){
				elm.remove();
				if ( typeof done === 'function' ) { done(); }
			}, 220 );
		},

		// Alternative entry point.
		showNotify : function( elm )
		{
			this.toaster().append( elm );
			window.requestAnimationFrame( function(){
				window.requestAnimationFrame( function(){ elm.addClass( 'is-visible' ); } );
			} );
			this.arm( elm );
		}
	}

	// ── Geo cards module (policy assistant, step 2) ───────────────────────────
	$(function() {
		if (typeof MAPGEO_DATA === 'undefined') { return; }

		var D         = MAPGEO_DATA;
		var FLAG_BASE = D.flag_base;
		var REGIONS   = D.regions;
		var ORDER     = D.order;
		var US_STATES = D.us_states;
		var NOTE      = D.note;
		var TXT       = D.txt;
		var FORCED    = D.forced;
		var KEPT      = D.kept || {};

		function sedeForte() {
			var baseEl   = document.getElementById('base_location');
			var baseLoc  = baseEl ? baseEl.value.toLowerCase() : '';
			var gdprLike = (typeof regulation_config !== 'undefined' && regulation_config.gdpr_like_list) ? regulation_config.gdpr_like_list : [];
			return gdprLike.indexOf(baseLoc) !== -1;
		}

		function isMyCountryMode() {
			var el = document.getElementById('customer_location');
			return el && el.value === 'my_country';
		}

		function baseRegion() {
			var baseEl   = document.getElementById('base_location');
			var v        = baseEl ? baseEl.value.toLowerCase() : '';
			if (!v || v === 'unsupported') { return null; }
			var explicit = { gb: 'uk', us: 'us', ch: 'ch', ca: 'ca', br: 'br' };
			if (explicit[v]) { return explicit[v]; }
			var gdprLike = (typeof regulation_config !== 'undefined' && regulation_config.gdpr_like_list) ? regulation_config.gdpr_like_list : [];
			return (gdprLike.indexOf(v) !== -1) ? 'ue' : null;
		}

		function isSelected(k) {
			if (isMyCountryMode()) { return baseRegion() === k; }
			if (k === 'us') {
				var baseEl = document.getElementById('base_location');
				if (baseEl && baseEl.value.toLowerCase() === 'us') { return true; }
				for (var i = 0; i < US_STATES.length; i++) {
					var cb = document.getElementById('customer_area_' + US_STATES[i]);
					if (cb && cb.checked) { return true; }
				}
				return false;
			}
			var el = document.getElementById(REGIONS[k].checkbox);
			return !!(el && el.checked);
		}

		function canForce(k) { return sedeForte() && REGIONS[k].nat === 'noblock'; }

		function canKeep(k) { return !sedeForte() && REGIONS[k].nat === 'noblock'; }

		function effType(k) {
			if (REGIONS[k].nat === 'block') { return 'block'; }
			if (sedeForte()) { return FORCED[k] ? 'noblock' : 'block'; }
			return KEPT[k] ? 'block' : 'noblock';
		}

		// render() rebuilds the cards, so the switch that was used gets the focus back
		function refocus(selector, region) {
			var el = document.querySelector(selector + '[data-region="' + region + '"]');
			if (el) { el.focus(); }
		}

		function keepToggle(k) {
			var ck = KEPT[k] ? ' checked' : '';
			return '<label class="mapgeo-toggle"><span class="mapgeo-sw">' +
				'<input type="hidden" name="site_and_policy_settings[geo_force_block][' + k + ']" value="false">' +
				'<input type="checkbox" name="site_and_policy_settings[geo_force_block][' + k + ']" value="true"' + ck + ' data-region="' + k + '" class="mapgeo-keep-toggle">' +
				'<span class="mapgeo-kn"></span></span>' + esc(TXT.keep_toggle) + '</label>';
		}

		function usNoBlockNote() {
			return NOTE.us_noblock_consent ? '<div class="mapgeo-note mapgeo-note-warn">' + esc(NOTE.us_noblock_consent) + '</div>' : '';
		}

		function nativeNote(k) {
			if (k === 'ue') { return sedeForte() ? NOTE.ue_strong : NOTE.ue_light; }
			return NOTE[k] || '';
		}

		function esc(s) {
			var d = document.createElement('div');
			d.textContent = (s == null ? '' : s);
			return d.innerHTML;
		}

		// joins the items with the separators of the admin language (wp_sprintf_l templates)
		function listOf(items) {
			var two   = (D.list && typeof D.list.two === 'string') ? D.list.two : '{1}, {2}';
			var three = (D.list && typeof D.list.three === 'string') ? D.list.three : '{1}, {2}, {3}';
			var n     = items.length;
			if (n < 2) { return n ? items[0] : ''; }
			if (n === 2) { return two.split('{1}').join(items[0]).split('{2}').join(items[1]); }
			var a = three.indexOf('{1}'), b = three.indexOf('{2}'), c = three.indexOf('{3}');
			if (a < 0 || b < a || c < b) { return items.join(', '); }
			return three.slice(0, a) + items.slice(0, -1).join(three.slice(a + 3, b)) + three.slice(b + 3, c) + items[n - 1] + three.slice(c + 3);
		}

		function badge(type) {
			return type === 'block'
				? '<span class="mapgeo-badge mapgeo-badge-block">🔒 ' + esc(TXT.badge_block) + '</span>'
				: '<span class="mapgeo-badge mapgeo-badge-noblock">🔓 ' + esc(TXT.badge_noblock) + '</span>';
		}

		function render() {
			var forte = sedeForte();
			var html  = '';

			ORDER.forEach(function (k) {
				if (!isSelected(k)) { return; }
				var eff        = effType(k);
				var toggleHtml = '';
				if (canForce(k)) {
					var ck = FORCED[k] ? ' checked' : '';
					toggleHtml =
						'<label class="mapgeo-toggle"><span class="mapgeo-sw">' +
						'<input type="hidden" name="site_and_policy_settings[geo_force_optout][' + k + ']" value="false">' +
						'<input type="checkbox" name="site_and_policy_settings[geo_force_optout][' + k + ']" value="true"' + ck + ' data-region="' + k + '" class="mapgeo-force-toggle">' +
						'<span class="mapgeo-kn"></span></span>' + esc(TXT.toggle) + '</label>';
				} else if (canKeep(k)) {
					toggleHtml = keepToggle(k);
				}
				var noteHtml;
				if (canKeep(k) && eff === 'block') {
					noteHtml = '<div class="mapgeo-note">' + esc(NOTE.us_kept) + '</div>';
				} else if (canForce(k) && eff === 'noblock') {
					noteHtml = '<div class="mapgeo-note mapgeo-note-warn">' + esc(NOTE.forced_risk) + '</div>';
				} else if (canForce(k) && eff === 'block') {
					noteHtml = '<div class="mapgeo-note">' + esc(NOTE.force_off) + '</div>';
				} else {
					noteHtml = '<div class="mapgeo-note">' + esc(nativeNote(k)) + '</div>';
				}
				if (k === 'us' && toggleHtml && eff === 'noblock') {
					toggleHtml += usNoBlockNote();
				}
				var flagHtml = REGIONS[k].flag ? '<img class="mapgeo-flag" src="' + FLAG_BASE + REGIONS[k].flag + '" alt="">' : '';
				html += '<div class="mapgeo-card">' + flagHtml + '<div class="mapgeo-card-title">' + esc(REGIONS[k].label) + '</div>' + badge(eff) + noteHtml + toggleHtml + '</div>';
			});

			// "Other countries" card - always present.
			var usUnlisted = !forte && !isSelected('us');
			var usOpen     = usUnlisted && !KEPT.us;
			var rowNote    = '<div class="mapgeo-note">' + esc(usOpen ? NOTE.others_block_us : NOTE.others_block) + '</div>';
			var rowToggle  = usUnlisted ? keepToggle('us') + (usOpen ? usNoBlockNote() : '') : '';
			html += '<div class="mapgeo-card-default"><div class="mapgeo-card-title">🌍 ' + esc(TXT.others) + '</div>' + badge('block') + rowNote + rowToggle + '</div>';

			// Global notice.
			var hasBlock = true, hasNoBlock = usOpen;
			ORDER.forEach(function (k) {
				if (!isSelected(k)) { return; }
				if (effType(k) === 'block') { hasBlock = true; } else { hasNoBlock = true; }
			});
			var noticeHtml;
			if (hasBlock && hasNoBlock) {
				noticeHtml = '<div class="mapgeo-notice mapgeo-notice-info"><strong>📍 ' + esc(TXT.notice_mixed_strong) + '</strong> ' + esc(TXT.notice_mixed) + '</div>';
			} else {
				noticeHtml = '<div class="mapgeo-notice mapgeo-notice-neutral">✓ ' + esc(TXT.notice_block) + '</div>';
			}

			document.getElementById('mapgeo_notice').innerHTML = noticeHtml;
			document.getElementById('mapgeo_cards').innerHTML  = html;

			// summary line: the selected countries with preventive blocking, never the United States
			var summary = document.getElementById('mapgeo_summary');
			if (summary) {
				var areas = isMyCountryMode() ? [] : ORDER.filter(function (k) { return k !== 'us' && isSelected(k) && effType(k) === 'block'; })
					.map(function (k) { return REGIONS[k].label; });
				summary.classList.toggle('displayNone', !areas.length || !TXT.summary);
				document.getElementById('mapgeo_summary_areas').textContent = areas.length ? TXT.summary.split('%s').join(listOf(areas)) : '';
			}

			// Re-bind force toggles (re-created on every render).
			document.querySelectorAll('.mapgeo-force-toggle').forEach(function (cb) {
				cb.addEventListener('change', function () {
					var region = this.getAttribute('data-region');
					FORCED[region] = this.checked;
					render();
					refocus('.mapgeo-force-toggle', region);
				});
			});
			document.querySelectorAll('.mapgeo-keep-toggle').forEach(function (cb) {
				cb.addEventListener('change', function () {
					var region = this.getAttribute('data-region');
					KEPT[region] = this.checked;
					render();
					refocus('.mapgeo-keep-toggle', region);
				});
			});
		}

		var baseEl    = document.getElementById('base_location');
		var custLocEl = document.getElementById('customer_location');
		if (baseEl)    { baseEl.addEventListener('change', render); }
		if (custLocEl) { custLocEl.addEventListener('change', render); }
		US_STATES.forEach(function (s) {
			var cb = document.getElementById('customer_area_' + s);
			if (cb) { cb.addEventListener('change', render); }
		});
		['eu', 'gb', 'ch', 'ca', 'br'].forEach(function (r) {
			var cb = document.getElementById('customer_area_' + r);
			if (cb) { cb.addEventListener('change', render); }
		});

		render();
	});

	// ── Advertiser Consent Mode toggle visibility ──
	$(function() {
		var $iab   = $( '#enable_iab_tcf_field' );
		var $cmode = $( '#enable_cmode_v2_field' );
		var $wrap  = $( '.map_acm_wrapper' );

		if ( ! $wrap.length ) { return; }

		function syncAcmVisibility() {
			var show = $iab.is( ':checked' ) && $cmode.is( ':checked' );
			$wrap.toggleClass( 'displayNone', ! show );
		}

		$iab.on( 'change', syncAcmVisibility );
		$cmode.on( 'change', syncAcmVisibility );
		syncAcmVisibility();
	});

	// ── Free trial request ──
	$(function() {
		var $form = $( '#map_trial_form' );

		if ( ! $form.length ) { return; }

		var $outcome = $( '#map_trial_outcome' );
		var $submit  = $( '#map_trial_submit' );

		function say( text, ok ) {
			$outcome.text( text ).toggleClass( 'map-trial-ko', ! ok ).prop( 'hidden', false );
		}

		$form.on( 'submit', function( e ) {
			e.preventDefault();

			var name  = $.trim( $( '#map_trial_name' ).val() );
			var email = $.trim( $( '#map_trial_email' ).val() );

			if ( ! name || ! email ) {
				say( map_trial_i18n.invalid, false );
				return;
			}

			$submit.prop( 'disabled', true );
			$outcome.prop( 'hidden', true );

			$.post( map_ajax.ajax_url, {
				action: 'map_request_trial',
				security: map_ajax.trial_security,
				name: name,
				email: email,
				user_type: $( 'input[name="map_trial_type"]:checked' ).val(),
				// sent as a form value, compared with == 1
				marketing_consent: $( '#map_trial_consent' ).is( ':checked' ) ? 1 : 0
			} ).done( function( response ) {
				if ( response && response.success ) {
					// the request is sent: nothing left on the page to lose
					$( window ).off( 'beforeunload.unsaved' );
					$form.prop( 'hidden', true );
					say( map_trial_i18n.sent.replace( '%s', email ), true );
					return;
				}

				var code = ( response && response.data && response.data.code ) ? response.data.code : 'refused';

				say( map_trial_i18n[ code ] ? map_trial_i18n[ code ] : map_trial_i18n.refused, false );
				$submit.prop( 'disabled', false );
			} ).fail( function() {
				say( map_trial_i18n.unreachable, false );
				$submit.prop( 'disabled', false );
			});
		});
	});

	// ── Trial request without form ──
	$(function() {
		var $submit = $( '#map_trial_b_submit' );

		if ( ! $submit.length ) { return; }

		var $outcome = $( '#map_trial_b_outcome' );

		function say( text, ok ) {
			$outcome.text( text ).toggleClass( 'map-trial-ko', ! ok ).prop( 'hidden', false );
		}

		$submit.on( 'click', function( e ) {
			e.preventDefault();

			$submit.prop( 'disabled', true );
			$outcome.prop( 'hidden', true );

			$.post( map_ajax.ajax_url, {
				action: 'map_request_trial_b',
				security: map_ajax.trial_b_security
			} ).done( function( response ) {
				if ( response && response.success ) {
					// reload to show the new state
					say( map_trial_i18n.granted, true );
					window.setTimeout( function() { window.location.reload(); }, 1500 );
					return;
				}

				var code = ( response && response.data && response.data.code ) ? response.data.code : 'refused';

				say( map_trial_i18n[ code ] ? map_trial_i18n[ code ] : map_trial_i18n.refused, false );
				$submit.prop( 'disabled', false );
			} ).fail( function() {
				say( map_trial_i18n.unreachable, false );
				$submit.prop( 'disabled', false );
			});
		});
	});

})( jQuery );

( function( $ ) {

	'use strict';

	$( function() {

		var $row = $( '#map-banner-image-row' );

		if( !$row.length || typeof map_banner_image === 'undefined' ) return;

		var cfg     = map_banner_image;
		var $field  = $( '#banner_image_id_field' );
		var $thumb  = $( '#map-banner-image-thumb' );
		var $alert  = $( '#map-banner-image-alert' );
		var $state  = $( '#map-banner-image-state' );
		var $choose = $( '#map-banner-image-choose' );
		var $remove = $( '#map-banner-image-remove' );
		var $size   = $( '#cookie_banner_size_field' );
		var frame   = null;

		var saved    = { id: parseInt( $row.attr( 'data-saved' ), 10 ) || 0, url: $row.attr( 'data-saved-url' ) || '', alt: $thumb.find( 'img' ).attr( 'alt' ) || '' };
		var logo_url = $row.attr( 'data-logo-url' ) || '';

		function say( text ) {
			$alert.text( text || '' );
		}

		function show( id, url, alt ) {
			$field.val( id );
			$thumb.empty();

			if( id > 0 && url ) {
				$( '<img>' ).attr( { src: url, alt: alt || 'Logo' } ).appendTo( $thumb );
			}

			var $box = $( '#preview-cookiebanner .branded-logo' );
			var $img = $box.find( 'img' );

			if( id > 0 && url ) {
				$box.addClass( 'map-preview-custom' );
				$img.attr( { src: url, alt: alt || 'Logo' } );
			}
			else {
				$box.removeClass( 'map-preview-custom' );
				$img.attr( { src: logo_url, alt: 'My Agile Privacy®' } );
			}
		}

		function refreshLocks() {
			$( [ $choose.get( 0 ), $remove.get( 0 ) ] ).each( function() {
				var $b = $( this );
				var locked = $b.is( '[data-map-lock-license]' ) || $b.is( '[data-map-lock-upload]' ) || $b.is( '[data-map-lock-ab]' );
				$b.prop( 'disabled', locked );
			} );
		}

		function refusal( att ) {
			var limits = cfg.limits;
			var width  = parseInt( att.width, 10 ) || 0;
			var height = parseInt( att.height, 10 ) || 0;
			var bytes  = parseInt( att.filesizeInBytes, 10 ) || 0;

			if( $.inArray( att.mime, limits.mimes ) === -1 ) return 'format';
			if( width <= 0 || height <= 0 ) return 'invalid';
			if( width < height || width > height * Number( limits.max_ratio ) ) return 'ratio';
			if( width < Number( limits.min_width ) ) return 'small';
			if( bytes > 0 && bytes > Number( limits.max_kb ) * 1024 ) return 'weight';

			return '';
		}

		function pick( att ) {
			var code = refusal( att );

			if( code ) {
				say( cfg.messages[ code ] || '' );
				return;
			}

			say( '' );

			var url = ( att.sizes && att.sizes.medium ) ? att.sizes.medium.url : att.url;

			show( parseInt( att.id, 10 ) || 0, url, $.trim( att.alt || '' ) );
		}

		$choose.on( 'click', function( e ) {
			e.preventDefault();

			if( $choose.prop( 'disabled' ) || typeof wp === 'undefined' || !wp.media ) return;

			if( !frame ) {
				frame = wp.media( {
					title: cfg.frame_title,
					button: { text: cfg.frame_button },
					library: { type: cfg.limits.mimes },
					multiple: false
				} );

				frame.on( 'select', function() {
					pick( frame.state().get( 'selection' ).first().toJSON() );
				} );
			}

			frame.open();
		} );

		$remove.on( 'click', function( e ) {
			e.preventDefault();

			if( $remove.prop( 'disabled' ) ) return;

			say( '' );
			show( 0, '', '' );
		} );

		$size.on( 'change', function() {
			if( $size.val() !== 'sizeWideBranded' ) {
				say( '' );
				show( saved.id, saved.url, saved.alt );
			}
		} );

		document.addEventListener( 'myagileprivacy_admin_settings_saved', function( e ) {
			var data = e.detail || {};
			var bi   = data.banner_image;

			if( data.license_valid && !data.is_dm ) {
				$( [ $choose.get( 0 ), $remove.get( 0 ) ] ).removeAttr( 'data-map-lock-license' );
				refreshLocks();
			}

			if( !bi || typeof bi.saved === 'undefined' ) return;

			saved.id  = parseInt( bi.saved, 10 ) || 0;
			saved.url = bi.url || '';
			saved.alt = ( saved.id === ( parseInt( $field.val(), 10 ) || 0 ) ) ? ( $thumb.find( 'img' ).attr( 'alt' ) || saved.alt ) : saved.alt;

			$row.attr( 'data-saved', saved.id );

			if( bi.error ) {
				show( saved.id, saved.url, saved.alt );
				say( bi.reason || '' );
			}
			else {
				say( '' );
			}

			if( $state.length && saved.id > 0 && saved.url ) $state.remove();
		} );

		if( saved.id > 0 && saved.url ) show( saved.id, saved.url, saved.alt );
	} );

} )( jQuery );
