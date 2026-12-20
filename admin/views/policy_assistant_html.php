<?php

	if( !defined( 'MAP_PLUGIN_NAME' ) )
	{
		exit('Not allowed.');
	}

	$contact_us_url = MAP_Helpdesk_Links::get( 'contact' );

	$map_pe_pa = ( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 );
	$map_pe_texts = MyAgilePrivacy::get_email_consent_texts();
	$map_pe_tabs = array();
	$map_pe_current = null;

	// newsletter requirements confirmed in step 4: signature and date as saved
	$map_pe_signature = ( isset( $site_and_policy_settings['pe_confirm_signature'] ) && is_string( $site_and_policy_settings['pe_confirm_signature'] ) ) ? MyAgilePrivacy::sanitise_settings( 'pe_confirm_signature', $site_and_policy_settings['pe_confirm_signature'] ) : '';
	$map_pe_time = ( '' !== $map_pe_signature && isset( $site_and_policy_settings['pe_confirm_time'] ) && is_int( $site_and_policy_settings['pe_confirm_time'] ) ) ? $site_and_policy_settings['pe_confirm_time'] : 0;
	$map_pe_confirmed_on = '';

	if( $map_pe_time > 0 )
	{
		$map_pe_date_format = MyAgilePrivacy::get_option( 'date_format', 'Y-m-d' );
		$map_pe_date_format = is_string( $map_pe_date_format ) && '' !== $map_pe_date_format ? $map_pe_date_format : 'Y-m-d';
		$map_pe_gmt_offset = MyAgilePrivacy::get_option( 'gmt_offset', 0 );
		$map_pe_gmt_offset = is_numeric( $map_pe_gmt_offset ) ? (float) $map_pe_gmt_offset : 0;
		$map_pe_confirmed_on = function_exists( 'wp_date' ) ? wp_date( $map_pe_date_format, $map_pe_time ) : date_i18n( $map_pe_date_format, $map_pe_time + (int) ( $map_pe_gmt_offset * HOUR_IN_SECONDS ) );
		$map_pe_confirmed_on = is_string( $map_pe_confirmed_on ) ? $map_pe_confirmed_on : '';
	}

	$map_usq_adv = ( function_exists( 'map_call_advanced_optout_available' ) && map_call_advanced_optout_available() );
	$map_usq_cpa_policy_missing = $MyAgilePrivacyRegulationHelper->isCookiePolicyPageMissing();

	// steps of the menu: icon and visible label
	$map_wizard_steps = array(
		1	=> array( 'fa-solid fa-globe', __( 'Policy Assistant', 'MAP_txt' ) ),
		2	=> array( 'fa-solid fa-globe', __( 'Localization', 'MAP_txt' ) ),
		3	=> array( 'fa-regular fa-address-card', __( 'Identity', 'MAP_txt' ) ),
		4	=> array( 'fa-regular fa-window-maximize', __( 'Site Features', 'MAP_txt' ) ),
		5	=> array( 'fa-solid fa-share-nodes', __( 'Data Sharing', 'MAP_txt' ) ),
		6	=> array( 'fa-solid fa-shield', __( 'Protection Systems', 'MAP_txt' ) ),
	);

	// site type of step 1 and the label of the questions it highlights
	$map_site_type = MyAgilePrivacyRegulationHelper::getSiteType();
	$map_site_type_labels = array(
		'brochure'			=> __( 'Brochure website', 'MAP_txt' ),
		'ecommerce'			=> __( 'Online store', 'MAP_txt' ),
		'lead_generation'	=> __( 'Lead generation', 'MAP_txt' ),
		'publisher'			=> __( 'Blog or publisher', 'MAP_txt' ),
		'saas'				=> __( 'SaaS or web app', 'MAP_txt' ),
		'membership'		=> __( 'Membership or community', 'MAP_txt' ),
		'nonprofit'			=> __( 'Nonprofit', 'MAP_txt' ),
		'other'				=> __( 'Other or mixed', 'MAP_txt' ),
	);
	$map_st_label = __( 'Usually relevant for this kind of website', 'MAP_txt' );
	// on a locked row the label sits outside the dimmed box
	$map_st_locked = ( isset( $the_settings['pa'] ) && !MyAgilePrivacy::looseEqualsPhp8( $the_settings['pa'], 1 ) );

	// national cards of step 2 that can be ticked
	$map_step2_base = ( isset( $site_and_policy_settings['base_location'] ) && is_string( $site_and_policy_settings['base_location'] ) ) ? strtolower( $site_and_policy_settings['base_location'] ) : '';
	$map_step2_open = array(
		'lpd'		=> ( $map_pe_pa || 'ch' === $map_step2_base ),
		'pipeda'	=> ( $map_pe_pa || 'ca' === $map_step2_base ),
		'lgpd'		=> ( $map_pe_pa || 'br' === $map_step2_base ),
	);

	// boxes below the cards of step 2
	$map_step2_boxes = array(
		'us'	=> array( 'key' => 'us_no_state_law', 'label' => __( 'None of the U.S. state privacy laws above applies to my business.', 'MAP_txt' ), 'help' => __( 'Select this box only if you have reviewed the scope described in each U.S. state card above and none of them covers your business.', 'MAP_txt' ), 'more' => __( 'Some of these regulations also apply to small businesses.', 'MAP_txt' ), 'still' => __( 'Your policies will still contain general information on data processing.', 'MAP_txt' ) ),
	);

	// titles of the cards that step 2 asks for by location
	$map_step2_seat_titles = array(
		'regulation_gdpr_like'	=> __( 'GDPR (European Union)', 'MAP_txt' ),
		'regulation_gdpr_gb'	=> __( 'UK GDPR (United Kingdom)', 'MAP_txt' ),
		'regulation_lgpd'		=> __( 'LGPD (Brazil - General Data Protection Law)', 'MAP_txt' ),
		'regulation_lpd'		=> __( 'nLPD / nFADP (Switzerland - Federal Act on Data Protection)', 'MAP_txt' ),
		'regulation_pipeda'		=> __( 'PIPEDA (Canada - federal private-sector law)', 'MAP_txt' ),
	);

	// texts of the Alabama, Florida, Louisiana and Oklahoma cards and of the shared sale box
	$map_usx_t = array(
		'S1'	=> __( 'Alabama', 'MAP_txt' ),
		'S2'	=> __( 'Florida', 'MAP_txt' ),
		'S3'	=> __( 'Louisiana', 'MAP_txt' ),
		'S4'	=> __( 'Oklahoma', 'MAP_txt' ),
		'AL1'	=> __( 'APDPA (Alabama Personal Data Protection Act)', 'MAP_txt' ),
		'AL2'	=> __( 'Applies to those who do business in Alabama or target products/services to Alabama residents and:', 'MAP_txt' ),
		'AL3'	=> __( 'control or process the personal data of more than 25,000 consumers (excluding personal data processed solely to complete a payment transaction); or', 'MAP_txt' ),
		'AL4'	=> __( 'derive more than 25% of gross revenue from the sale of personal data, regardless of the number of consumers.', 'MAP_txt' ),
		'AL5'	=> __( 'Businesses with fewer than 500 employees and nonprofit organizations with fewer than 100 employees are exempt from the law, provided they do not sell personal data.', 'MAP_txt' ),
		'AL6'	=> __( 'In force from May 1, 2027.', 'MAP_txt' ),
		'FL1'	=> __( 'FDBR (Florida Digital Bill of Rights)', 'MAP_txt' ),
		'FL2'	=> __( 'Applies to for-profit businesses that do business in Florida, collect personal data of Florida residents and determine the purposes and means of processing, when they meet both of the following conditions:', 'MAP_txt' ),
		'FL3'	=> __( 'global gross annual revenues exceeding USD 1 billion; and', 'MAP_txt' ),
		'FL4'	=> __( 'derive 50% or more of global gross annual revenues from the sale of online advertisements, or operate a smart speaker and voice command service with a virtual assistant, or an app store offering at least 250,000 software applications.', 'MAP_txt' ),
		'FL5'	=> __( 'Regardless of these thresholds, any for-profit business that does business in Florida and collects personal data may sell sensitive data only with the consumer\'s prior consent, and must give notice of the sale.', 'MAP_txt' ),
		'LA1'	=> __( 'LDPA (Louisiana Data Privacy Act)', 'MAP_txt' ),
		'LA2'	=> __( 'Applies to those who do business in Louisiana and meet at least one of these thresholds:', 'MAP_txt' ),
		'LA3'	=> __( 'annual gross revenues exceeding USD 25 million; or', 'MAP_txt' ),
		'LA4'	=> __( 'annually buy, receive, sell or share for commercial purposes the personal information of 75,000 or more consumers, households or devices; or', 'MAP_txt' ),
		'LA5'	=> __( 'derive 50% or more of annual revenues from selling consumers\' personal information.', 'MAP_txt' ),
		'LA6'	=> __( 'In force from January 1, 2027.', 'MAP_txt' ),
		'OK1'	=> __( 'SB 546 (Oklahoma data privacy law)', 'MAP_txt' ),
		'OK2'	=> __( 'Applies to those who do business in Oklahoma or target products/services to Oklahoma residents and, during a calendar year:', 'MAP_txt' ),
		'R4'	=> __( 'Under the Texas, Louisiana and Florida laws, sensitive data are personal data revealing racial or ethnic origin, religious beliefs, a mental or physical health diagnosis, sexuality or sexual orientation, or citizenship or immigration status; genetic or biometric data processed to uniquely identify a person; personal data collected from a child whose age you know or willfully disregard (under 13; in Florida, under 18); precise geolocation data. Selling means sharing, disclosing or transferring personal data to a third party for money or other valuable consideration; disclosing it to a processor acting on your behalf is not a sale.', 'MAP_txt' ),
	);

	if( !empty( $map_pe_texts ) )
	{
		$map_pe_context = MyAgilePrivacy::getCurrentAndSupportedLanguages();
		$map_pe_tabs = MyAgilePrivacy::get_email_consent_text_tabs( $map_pe_texts, isset( $map_pe_context['supported_languages'] ) ? $map_pe_context['supported_languages'] : array() );
		$map_pe_current = MyAgilePrivacy::getCurrentLang4Char();

		if( !empty( $map_pe_tabs ) && !isset( $map_pe_tabs[ $map_pe_current ] ) )
		{
			reset( $map_pe_tabs );
			$map_pe_current = key( $map_pe_tabs );
		}
	}
?>

<script type="text/javascript">
	var map_settings_success_text = <?php echo wp_json_encode( __( 'Settings updated.', 'MAP_txt' ) ); ?>;
	var map_settings_step_saved_text = <?php echo wp_json_encode( __( 'Step saved!', 'MAP_txt' ) ); ?>;
	var map_settings_warning_text = <?php echo wp_json_encode( __( 'Settings saved successfully, but some mandatory data is missing. Please check the required fields', 'MAP_txt' ) ); ?>;
	var map_settings_need_validation_text = <?php echo wp_json_encode( __( 'Please fill in all required fields before proceeding.', 'MAP_txt' ) ); ?>;
	var map_settings_error_message_text = <?php echo wp_json_encode( __( 'Unable to update Settings.', 'MAP_txt' ) ); ?>;
	var map_settings_connection_error = <?php echo wp_json_encode( __( 'Connection error. Please try again.', 'MAP_txt' ) ); ?>;
	var map_step2_txt = {
		us_off:		<?php echo wp_json_encode( __( 'The U.S. state laws you had selected have been deselected.', 'MAP_txt' ) ); ?>,
		box_off:	<?php echo wp_json_encode( __( 'The box below the cards has been deselected.', 'MAP_txt' ) ); ?>,
		complete:	<?php /* translators: %s: title of a section of the Policy Assistant, such as "Business location" */ echo wp_json_encode( __( 'To continue, complete the “%s” section.', 'MAP_txt' ) ); ?>
	};
	var map_usq_txt = {
		answer:		<?php echo wp_json_encode( __( 'Answer this question.', 'MAP_txt' ) ); ?>,
		select:		<?php echo wp_json_encode( __( 'Select at least one item.', 'MAP_txt' ) ); ?>
	};
	var map_wizard_txt = {
		stop:		<?php /* translators: %1$d: number of the step the user asked for, %2$d: number of the step the Policy Assistant stopped at */ echo wp_json_encode( __( 'To go to step %1$d, first review and save step %2$d.', 'MAP_txt' ) ); ?>
	};
</script>


<script type="text/javascript">
	<?php

		echo 'const regulation_config = ' . $regulation_config_encoded . ';';
	?>
</script>

<div class="wrap siteAndPoliciesSettingsWrapper" id="my_agile_privacy_backend">
	<h1>My Agile Privacy®: <?php echo wp_kses_post( __( 'Policy Assistant', 'MAP_txt' ) ); ?></h1>

	<p class="map-help-section">
		<?php map_render_helpdesk_link( 'policy_assistant', __( 'Online Help: how to customize your Privacy Policies', 'MAP_txt' ) ); ?>
	</p>

	<div class="consistent-box">
		<h4 class="mb-4"><i class="fa-solid fa-scale-balanced"></i> <?php echo wp_kses_post( __( 'Policy Assistant', 'MAP_txt' ) ); ?></h4>
		<form action="admin-ajax.php" method="post" id="map_policy_assistant_form">
			<input type="hidden" name="action" value="update_admin_settings_form" id="action" />
			<input type="hidden" name="site_and_policy_settings[completion_percentage]" value="<?php echo esc_attr( isset( $site_and_policy_settings['completion_percentage'] ) ? $site_and_policy_settings['completion_percentage'] : '' ); ?>" id="policy_completion_percentage" />
			<input type="hidden" name="site_and_policy_settings[last_update_timestamp]" value="<?php echo esc_attr( $site_and_policy_settings['last_update_timestamp'] ); ?>" id="last_update_timestamp" />
			<input type="hidden" name="map_wizard_step" value="" id="map_wizard_step" />
			<?php
				if( function_exists( 'wp_nonce_field' ) )
				{
					wp_nonce_field( 'myagileprivacy-update-' . MAP_PLUGIN_SETTINGS_FIELD );
				}
			?>
			<div class="container-fluid mt-5">
				<!-- Progress Bar -->
				<div class="wizard-progress mb-4">
					<div class="progress">
						<div class="progress-bar map-w-20" role="progressbar" aria-hidden="true" id="map_policy_assistant_progress-bar"></div>
					</div>
					<nav class="map-wizard-nav mt-2" id="map_wizard_nav" aria-label="<?php echo esc_attr( __( 'Policy Assistant steps', 'MAP_txt' ) ); ?>">
						<ol class="map-wizard-steps">
							<?php foreach( $map_wizard_steps as $map_wizard_n => $map_wizard_step ) : ?><li><button type="button" class="map-wizard-step step-indicator<?php echo esc_attr( 1 === $map_wizard_n ? ' active' : '' ); ?>" data-step="<?php echo esc_attr( $map_wizard_n ); ?>"<?php if( 1 === $map_wizard_n ) : ?> aria-current="step"<?php endif; ?>><i class="<?php echo esc_attr( $map_wizard_step[0] ); ?>" aria-hidden="true"></i> <span class="map-wizard-step-label"><?php echo esc_html( $map_wizard_step[1] ); ?></span><span class="screen-reader-text">, </span><span class="screen-reader-text map-wizard-say" data-map-state="open"><?php /* translators: Screen reader text read after the visible step name, e.g. "Identity, Step 1 of 6, completed". %1$d: step number; %2$d: total steps. */ echo esc_html( sprintf( __( 'Step %1$d of %2$d', 'MAP_txt' ), $map_wizard_n, count( $map_wizard_steps ) ) ); ?></span><span class="screen-reader-text map-wizard-say displayNone" data-map-state="done"><?php /* translators: Screen reader text read after the visible step name, e.g. "Identity, Step 1 of 6, completed": the step is saved and complete. %1$d: step number; %2$d: total steps. */ echo esc_html( sprintf( __( 'Step %1$d of %2$d, completed', 'MAP_txt' ), $map_wizard_n, count( $map_wizard_steps ) ) ); ?></span><span class="screen-reader-text map-wizard-say displayNone" data-map-state="far"><?php /* translators: Screen reader text read after the visible step name, e.g. "Data Sharing, Step 5 of 6, not reached yet": the step is beyond the furthest step the user can reach now. %1$d: step number; %2$d: total steps. */ echo esc_html( sprintf( __( 'Step %1$d of %2$d, not reached yet', 'MAP_txt' ), $map_wizard_n, count( $map_wizard_steps ) ) ); ?></span><i class="fa-solid fa-check map-wizard-done displayNone" aria-hidden="true"></i></button></li><?php endforeach; ?>

						</ol>
					</nav>
					<p class="map-wizard-live" id="map_wizard_live" role="status" aria-live="polite"></p>
				</div>
				<div class="wizard-steps">
					<!-- Step 1: Introduction -->
					<div class="wizard-step active" id="step-1">

						<div class="row">
							<div class="col-12">
								<h3><?php echo wp_kses_post( __( 'Welcome!', 'MAP_txt' ) ); ?></h3>

							</div>
						</div>

						<div class="row mb-3">

							<div class="col-md-8">
								<label class="form-label">
									<?php echo wp_kses_post( __( "With this tool, you can improve your site’s compliance by configuring options related to the site, your information, and your specific methods for processing your users’ data. Changes made here are reflected in the Cookie Policy, the Privacy Policy, and the preventive Cookie blocking behavior.", 'MAP_txt' ) ); ?>
									<br>

									<?php echo wp_kses_post( __( 'You can review and update your choices at any time.', 'MAP_txt' ) ); ?>
								</label>
								<label class="form-label">
									<?php echo wp_kses_post( __( 'Use the “Save & Next” button to proceed!', 'MAP_txt' ) ); ?>
								</label>

								<div class="map-site-type mt-3">
									<label for="site_type" class="form-label"><strong><?php echo esc_html( __( 'What kind of website is this?', 'MAP_txt' ) ); ?></strong></label>
									<select id="site_type" name="site_and_policy_settings[site_type]" class="form-control map-site-type-select" aria-describedby="site_type_help">
										<option value=""<?php selected( $map_site_type, '' ); ?>><?php echo esc_html( __( 'Not specified', 'MAP_txt' ) ); ?></option>
										<?php foreach( MyAgilePrivacyRegulationHelper::MAP_SITE_TYPES as $map_site_type_key ) : ?><option value="<?php echo esc_attr( $map_site_type_key ); ?>"<?php selected( $map_site_type, $map_site_type_key ); ?>><?php echo esc_html( isset( $map_site_type_labels[ $map_site_type_key ] ) ? $map_site_type_labels[ $map_site_type_key ] : $map_site_type_key ); ?></option><?php endforeach; ?>

									</select>
									<p class="map-site-type-help" id="site_type_help"><?php echo esc_html( __( 'Optional. It only highlights the questions that are usually relevant for this kind of website: nothing is hidden or filled in for you.', 'MAP_txt' ) ); ?></p>
								</div><?php $map_site_industry = MyAgilePrivacyRegulationHelper::getSiteIndustry(); ?><div class="map-site-type mt-3"><label for="site_industry" class="form-label"><strong><?php echo esc_html( __( 'What industry is this website in?', 'MAP_txt' ) ); ?></strong></label><select id="site_industry" name="site_and_policy_settings[site_industry]" class="form-control map-site-type-select" aria-describedby="site_industry_help"><option value=""<?php selected( $map_site_industry, '' ); ?>><?php echo esc_html( __( 'Not specified', 'MAP_txt' ) ); ?></option><?php foreach( MyAgilePrivacyRegulationHelper::siteIndustryLabels() as $map_industry_key => $map_industry_label ) : ?><option value="<?php echo esc_attr( $map_industry_key ); ?>"<?php selected( $map_site_industry, $map_industry_key ); ?>><?php echo esc_html( $map_industry_label ); ?></option><?php endforeach; ?></select><p class="map-site-type-help" id="site_industry_help"><?php echo esc_html( __( 'Optional. It does not change the policies or the questions.', 'MAP_txt' ) ); ?></p></div>

							</div>

							<div class="col-md-4">

								<div class="card-group pb-4">
									<div class="card rounded-3 p-0 pb-5 m-0 mx-1">
										<div class="card-header bg-transparent"><h5 class="pt-2"><?php echo wp_kses_post( __( 'What are "Policies" ?', 'MAP_txt' ) ); ?></h5></div>

										<div class="card-body">
											<p>
												<?php echo wp_kses_post( __( 'Policies are documents that clearly explain how your website handles data and what regulations apply.', 'MAP_txt' ) ); ?>
											</p>

											<p>
												<?php echo wp_kses_post( __( '<strong>Privacy Policy:</strong> tells users what personal data you collect, why and on what legal basis, who you share it with, and how users can exercise their rights.', 'MAP_txt' ) ); ?>

												<br>

												<?php echo wp_kses_post( __( '<strong>Cookie Policy:</strong> describes which cookies and similar technologies you use, for what purposes, which require consent, and how users can manage their preferences.', 'MAP_txt' ) ); ?>

											</p>

										</div>

										<?php map_render_help_fox( 'policy_assistant', 'welcome' ); ?>

									</div>

								</div>

							</div>

						</div>
					</div>

					<!-- Step 2: Localization -->
					<div class="wizard-step" id="step-2" data-map-pa="<?php echo esc_attr( $map_pe_pa ? '1' : '0' ); ?>" data-map-eea="<?php echo esc_attr( implode( ',', MyAgilePrivacyRegulationHelper::getEeaCountryCodes() ) ); ?>">
						<div class="row">
							<div class="col-12">
								<h3><?php echo wp_kses_post( __( 'Localization', 'MAP_txt' ) ); ?></h3>
								<p class="text-muted"><?php echo esc_html( __( "Tell us where your business is based and where your site's audience is located, then select the regulations that apply.", 'MAP_txt' ) ); ?></p>
								<p class="screen-reader-text" id="map_step2_live" role="status" aria-live="polite"></p>
							</div>
						</div>
						<div class="row mb-3">

							<div class="col-md-8">

								<h4 class="h5 mb-2" id="map_step2_location_title"><?php echo esc_html( __( 'Business location', 'MAP_txt' ) ); ?></h4>

								<div class="row mb-3">
									<div class="col-md-3">
										<label for="base_location" class="form-label">
											<?php echo wp_kses_post( __( 'Where are you based?', 'MAP_txt' ) ); ?> <span class="">(*)</span>
										</label>
									</div>
									<div class="col-md-9">

										<?php

											$valid_options = array();

											if( isset( $available_countries['all_supported_countries'] ) )
											{
												foreach( $available_countries['all_supported_countries'] as $country_key => $country_item )
												{
													$valid_options[ $country_key ] = array(
														'label' 	=> esc_attr( $country_item ),
														'selected' 	=> false
													);
												}
											}

											$valid_options[ 'unsupported' ] = array(
												'label' 	=> esc_attr( __( 'Other - None of the above', 'MAP_txt' ) ),
												'selected' 	=> false
											);

											$selected_value = is_string( $site_and_policy_settings['base_location'] ) ? $site_and_policy_settings['base_location'] : '';

											if( isset( $valid_options[ $selected_value ] ) )
											{
												$valid_options[ $selected_value ]['selected'] = true;
											}

										?>

										<select
											id="base_location"
											name="site_and_policy_settings[base_location]"
											class="form-control hideShowInput"
											data-hide-show-ref="unsupported_country_wrapper"
											required>

											<option value=""><?php echo wp_kses_post( __( 'Select your location', 'MAP_txt' ) ); ?></option>

											<?php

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
														<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_attr( $data['label'] );?></option>
														<?php
													}
												}

											?>
										</select>

										<div class="unsupported_country_wrapper displayNone"  data-value="unsupported">
											<p class="small">
												<?php echo wp_kses_post( __( 'Is your country not on the list?', 'MAP_txt' ) ); ?> <a href="<?php echo esc_url( $contact_us_url ); ?>" target="_blank" rel="noopener"><?php echo wp_kses_post( __( 'Contact us for assistance.', 'MAP_txt' ) ); ?></a>.
											</p>
										</div>

									</div>
								</div>

								<h4 class="h5 mb-2" id="map_step2_audience_title"><?php echo esc_html( __( 'Site audience', 'MAP_txt' ) ); ?></h4>

								<div class="row mb-3">

									<div class="col-md-3">
										<label for="customer_location" class="form-label">
											<?php echo wp_kses_post( __( 'Where is your site\'s audience located?', 'MAP_txt' ) ); ?> <span class="">(*)</span>
										</label>
									</div>
									<div class="col-md-9">

										<?php

											$valid_options = array(
												'my_country'				=>	array(  'label' => esc_attr( __( 'Only in my country', 'MAP_txt' ) ),
																						'selected' => false ),
												'select_countries'			=>	array(  'label' => esc_attr( __( 'Select countries', 'MAP_txt' ) ),
																						'selected' => false ),

											);

											$selected_value = is_string( $site_and_policy_settings['customer_location'] ) ? $site_and_policy_settings['customer_location'] : '';

											if( isset( $valid_options[ $selected_value ] ) )
											{
												$valid_options[ $selected_value ]['selected'] = true;
											}

										?>


										<select
											id="customer_location"
											name="site_and_policy_settings[customer_location]"
											class="form-select hideShowInput"
											data-hide-show-ref="map_customer_countries_wrapper"
											aria-describedby="customer_location_help"
											required>

											<option value=""><?php echo wp_kses_post( __( 'Select your audience location', 'MAP_txt' ) ); ?></option>

											<?php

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

										<p class="text-muted small mt-1" id="customer_location_help"><?php echo wp_kses_post( __( 'Consider the countries of the people your site is aimed at or whose behavior it monitors (for example through profiling or behavioral advertising), not every country from which it can be visited. If in doubt, select the country: the card of each regulation, below, explains when it applies, and only the regulations you confirm are added to your policies.', 'MAP_txt' ) ); ?><?php if( function_exists( 'map_geo_enabled' ) && map_geo_enabled() ) { echo ' ' . esc_html( __( 'These choices decide which regulations appear below and which areas the banner summary shows.', 'MAP_txt' ) ); } ?></p>

									</div>
								</div>

								<div class="row mb-3 map_customer_countries_wrapper displayNone" data-value="select_countries">

									<div class="col-md-3">
										<label class="form-label">
											<?php echo wp_kses_post( __( 'Select countries', 'MAP_txt' ) ); ?> <span class="">(*)</span>
										</label>
									</div>
									<div class="col-md-9">
										<div class="styled_radio d-flex">
											<div class="round d-flex me-4">

												<input type="hidden" name="site_and_policy_settings[customer_area_eu]" value="false" id="customer_area_eu_no">

												<input
													type="checkbox"
													id="customer_area_eu"
													name="site_and_policy_settings[customer_area_eu]"
													value="true"
													data-checkbox-group="map_customer_countries_wrapper"
													<?php checked( $site_and_policy_settings['customer_area_eu'], true ); ?>
													/>
												<label for="customer_area_eu" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Any European Union country', 'MAP_txt' ) ); ?></label>
											</div>
										</div>


										<span class="translate-lower-middle-y badge rounded-pill forbiddenWarning bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
											<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
										</span>

										<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4">

												<input type="hidden" name="site_and_policy_settings[customer_area_gb]" value="false" id="customer_area_gb_no">

												<input
													type="checkbox"
													id="customer_area_gb"
													name="site_and_policy_settings[customer_area_gb]"
													value="true"
													data-checkbox-group="map_customer_countries_wrapper"
													<?php checked( $site_and_policy_settings['customer_area_gb'], true ); ?>
													/>

												<label for="customer_area_gb" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'United Kingdom', 'MAP_txt' ) ); ?></label>
											</div>
										</div>


										<div class="ms-0 mb-2">
											<label ><?php echo wp_kses_post( __( 'United States', 'MAP_txt' ) ); ?></label><?php map_render_us_laws_guide_link(); ?>
										</div>

										<div class="ms-5">

											<div class="row">

												<div class="col-md-3">

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_alabama]" value="false" id="customer_area_alabama_no">

															<input
																type="checkbox"
																id="customer_area_alabama"
																name="site_and_policy_settings[customer_area_alabama]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_alabama'], true ); ?>
																/>

															<label for="customer_area_alabama" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( $map_usx_t['S1'] ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">

														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_california]" value="false" id="customer_area_california_no">

															<input
																type="checkbox"
																id="customer_area_california"
																name="site_and_policy_settings[customer_area_california]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_california'], true ); ?>
																/>

															<label for="customer_area_california" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'California', 'MAP_txt' ) ); ?></label>
														</div>
													</div>


													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_colorado]" value="false" id="customer_area_colorado_no">

															<input
																type="checkbox"
																id="customer_area_colorado"
																name="site_and_policy_settings[customer_area_colorado]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_colorado'], true ); ?>
																/>

															<label for="customer_area_colorado" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Colorado', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_connecticut]" value="false" id="customer_area_connecticut_no">

															<input
																type="checkbox"
																id="customer_area_connecticut"
																name="site_and_policy_settings[customer_area_connecticut]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_connecticut'], true ); ?>
																/>

															<label for="customer_area_connecticut" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Connecticut', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_delaware]" value="false" id="customer_area_delaware_no">

															<input
																type="checkbox"
																id="customer_area_delaware"
																name="site_and_policy_settings[customer_area_delaware]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_delaware'], true ); ?>
																/>

															<label for="customer_area_delaware" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Delaware', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_florida]" value="false" id="customer_area_florida_no">

															<input
																type="checkbox"
																id="customer_area_florida"
																name="site_and_policy_settings[customer_area_florida]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_florida'], true ); ?>
																/>

															<label for="customer_area_florida" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( $map_usx_t['S2'] ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_indiana]" value="false" id="customer_area_indiana_no">

															<input
																type="checkbox"
																id="customer_area_indiana"
																name="site_and_policy_settings[customer_area_indiana]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_indiana'], true ); ?>
																/>

															<label for="customer_area_indiana" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Indiana', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_iowa]" value="false" id="customer_area_iowa_no">

															<input
																type="checkbox"
																id="customer_area_iowa"
																name="site_and_policy_settings[customer_area_iowa]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_iowa'], true ); ?>
																/>

															<label for="customer_area_iowa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Iowa', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_kentucky]" value="false" id="customer_area_kentucky_no">

															<input
																type="checkbox"
																id="customer_area_kentucky"
																name="site_and_policy_settings[customer_area_kentucky]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_kentucky'], true ); ?>
																/>

															<label for="customer_area_kentucky" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Kentucky', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_louisiana]" value="false" id="customer_area_louisiana_no">

															<input
																type="checkbox"
																id="customer_area_louisiana"
																name="site_and_policy_settings[customer_area_louisiana]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_louisiana'], true ); ?>
																/>

															<label for="customer_area_louisiana" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( $map_usx_t['S3'] ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_maryland]" value="false" id="customer_area_maryland_no">

															<input
																type="checkbox"
																id="customer_area_maryland"
																name="site_and_policy_settings[customer_area_maryland]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_maryland'], true ); ?>
																/>

															<label for="customer_area_maryland" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Maryland', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_minnesota]" value="false" id="customer_area_minnesota_no">

															<input
																type="checkbox"
																id="customer_area_minnesota"
																name="site_and_policy_settings[customer_area_minnesota]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_minnesota'], true ); ?>
																/>

															<label for="customer_area_minnesota" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Minnesota', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_montana]" value="false" id="customer_area_montana_no">

															<input
																type="checkbox"
																id="customer_area_montana"
																name="site_and_policy_settings[customer_area_montana]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_montana'], true ); ?>
																/>

															<label for="customer_area_montana" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Montana', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_nebraska]" value="false" id="customer_area_nebraska_no">

															<input
																type="checkbox"
																id="customer_area_nebraska"
																name="site_and_policy_settings[customer_area_nebraska]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_nebraska'], true ); ?>
																/>

															<label for="customer_area_nebraska" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Nebraska', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_nevada]" value="false" id="customer_area_nevada_no">

															<input
																type="checkbox"
																id="customer_area_nevada"
																name="site_and_policy_settings[customer_area_nevada]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_nevada'], true ); ?>
																/>

															<label for="customer_area_nevada" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Nevada', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

												</div>


												<div class="col-md-3">

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_new_hampshire]" value="false" id="customer_area_new_hampshire_no">

															<input
																type="checkbox"
																id="customer_area_new_hampshire"
																name="site_and_policy_settings[customer_area_new_hampshire]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_new_hampshire'], true ); ?>
																/>

															<label for="customer_area_new_hampshire" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'New Hampshire', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_new_jersey]" value="false" id="customer_area_new_jersey_no">

															<input
																type="checkbox"
																id="customer_area_new_jersey"
																name="site_and_policy_settings[customer_area_new_jersey]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_new_jersey'], true ); ?>
																/>

															<label for="customer_area_new_jersey" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'New Jersey', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_oklahoma]" value="false" id="customer_area_oklahoma_no">

															<input
																type="checkbox"
																id="customer_area_oklahoma"
																name="site_and_policy_settings[customer_area_oklahoma]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_oklahoma'], true ); ?>
																/>

															<label for="customer_area_oklahoma" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( $map_usx_t['S4'] ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_oregon]" value="false" id="customer_area_oregon_no">

															<input
																type="checkbox"
																id="customer_area_oregon"
																name="site_and_policy_settings[customer_area_oregon]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_oregon'], true ); ?>
																/>

															<label for="customer_area_oregon" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Oregon', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_rhode_island]" value="false" id="customer_area_rhode_island_no">

															<input
																type="checkbox"
																id="customer_area_rhode_island"
																name="site_and_policy_settings[customer_area_rhode_island]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_rhode_island'], true ); ?>
																/>

															<label for="customer_area_rhode_island" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Rhode Island', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_tennessee]" value="false" id="customer_area_tennessee_no">

															<input
																type="checkbox"
																id="customer_area_tennessee"
																name="site_and_policy_settings[customer_area_tennessee]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_tennessee'], true ); ?>
																/>

															<label for="customer_area_tennessee" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Tennessee', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_texas]" value="false" id="customer_area_texas_no">

															<input
																type="checkbox"
																id="customer_area_texas"
																name="site_and_policy_settings[customer_area_texas]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_texas'], true ); ?>
																/>

															<label for="customer_area_texas" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Texas', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_utah]" value="false" id="customer_area_utah_no">

															<input
																type="checkbox"
																id="customer_area_utah"
																name="site_and_policy_settings[customer_area_utah]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_utah'], true ); ?>
																/>

															<label for="customer_area_utah" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Utah', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

													<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
														<div class="round d-flex me-4">

															<input type="hidden" name="site_and_policy_settings[customer_area_virginia]" value="false" id="customer_area_virginia_no">

															<input
																type="checkbox"
																id="customer_area_virginia"
																name="site_and_policy_settings[customer_area_virginia]"
																value="true"
																data-checkbox-group="map_customer_countries_wrapper"
																<?php checked( $site_and_policy_settings['customer_area_virginia'], true ); ?>
																/>

															<label for="customer_area_virginia" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Virginia', 'MAP_txt' ) ); ?></label>
														</div>
													</div>

												</div>

											</div>
										</div>

										<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4">

												<input type="hidden" name="site_and_policy_settings[customer_area_ch]" value="false" id="customer_area_ch_no">

												<input
													type="checkbox"
													id="customer_area_ch"
													name="site_and_policy_settings[customer_area_ch]"
													value="true"
													data-checkbox-group="map_customer_countries_wrapper"
													<?php checked( $site_and_policy_settings['customer_area_ch'], true ); ?>
													/>

												<label for="customer_area_ch" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Switzerland', 'MAP_txt' ) ); ?></label>
											</div>
										</div>

										<div class="styled_radio _d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4">

												<input type="hidden" name="site_and_policy_settings[customer_area_ca]" value="false" id="customer_area_ca_no">

												<input
													type="checkbox"
													id="customer_area_ca"
													name="site_and_policy_settings[customer_area_ca]"
													value="true"
													data-checkbox-group="map_customer_countries_wrapper"
													<?php checked( $site_and_policy_settings['customer_area_ca'], true ); ?>
													/>

												<label for="customer_area_ca" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Canada', 'MAP_txt' ) ); ?></label>
											</div>
										</div>

										<div class="styled_radio _d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4">

												<input type="hidden" name="site_and_policy_settings[customer_area_br]" value="false" id="customer_area_br_no">

												<input
													type="checkbox"
													id="customer_area_br"
													name="site_and_policy_settings[customer_area_br]"
													value="true"
													data-checkbox-group="map_customer_countries_wrapper"
													<?php checked( $site_and_policy_settings['customer_area_br'], true ); ?>
													/>

												<label for="customer_area_br" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Brazil', 'MAP_txt' ) ); ?></label>
											</div>
										</div>

										<p
											class="map_group_message_warning alert-warning displayNone text-center py-3"
											id="map_step2_countries_msg"
											data-checkbox-group-message="map_customer_countries_wrapper"><?php echo esc_html( __( 'Select at least one country.', 'MAP_txt' ) ); ?></p>
									</div>

								</div>

							</div>

							<div class="col-md-4">

								<div class="card-group">
									<div class="card rounded-3 p-0 pb-5 m-0 mx-1">
										<div class="card-header bg-transparent">

											<h5 class="pt-2"><?php echo wp_kses_post( __( 'What is "Localization"?', 'MAP_txt' ) ); ?></h5>
										</div>

										<div class="card-body pb-0">

											<p>
												<?php echo wp_kses_post( __( 'The privacy and cookie regulations that apply to your site depend on where your company is established and on the criteria set by each law. Visits or purchases from a country do not automatically make its law applicable: depending on the law, what matters may be whether you target or monitor people there, do business there or exceed certain thresholds.', 'MAP_txt' ) ); ?>
											</p>

										</div>

										<?php map_render_help_fox( 'policy_assistant', 'localization' ); ?>

									</div>

								</div>

							</div>

						</div>


						<?php if( function_exists( 'map_geo_enabled' ) && map_geo_enabled() ) : ?>
						<?php
							// Saved per-region forced opt-out overrides.
							$geo_force_optout_current = ( isset( $site_and_policy_settings['geo_force_optout'] ) && is_array( $site_and_policy_settings['geo_force_optout'] ) )
								? $site_and_policy_settings['geo_force_optout']
								: array();
							$geo_force_effective = MyAgilePrivacyRegulationHelper::getEffectiveGeoForce( $site_and_policy_settings );
							$geo_force_block_current = $geo_force_effective['geo_force_block'];
							// list separators of the admin language, read as two- and three-item templates
							$map_geo_list_two = wp_sprintf_l( '%l', array( '{1}', '{2}' ) );
							$map_geo_list_three = wp_sprintf_l( '%l', array( '{1}', '{2}', '{3}' ) );
						?>
						<div class="mapgeo-section">
							<h4 class="mb-1"><?php echo wp_kses_post( __( 'Banner behavior by geographic area', 'MAP_txt' ) ); ?></h4>
							<p class="text-muted small"><?php echo wp_kses_post( __( 'Depending on your company location, the Cookie Banner may behave differently for visitors from different areas. The summary below shows the behavior for the selected areas. "Other countries" shows the behavior for visitors not in the list.', 'MAP_txt' ) ); ?></p>
							<p class="mapgeo-summary displayNone" id="mapgeo_summary"><strong id="mapgeo_summary_areas"></strong> <?php echo esc_html( __( 'The plugin blocks scripts and iframes recognized and configured through the plugin as non-essential, preventing those services from storing or accessing information on the visitor’s device unless and until the visitor gives valid consent.', 'MAP_txt' ) ); ?><button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'This describes how the plugin is configured; it does not mean that the laws of these areas always require prior consent.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button></p>
						</div>

						<div id="mapgeo_notice"></div>
						<div id="mapgeo_cards" class="mapgeo-cards"></div>

						<script type="text/javascript">
						var MAPGEO_DATA = {
							flag_base: <?php echo wp_json_encode( plugin_dir_url( __FILE__ ) . '../img/' ); ?>,
							regions: {
								ue: { label: <?php echo wp_json_encode( __( 'European Union', 'MAP_txt' ) ); ?>, nat:'block',   checkbox:'customer_area_eu', flag:'flag-ue.png' },
								uk: { label: <?php echo wp_json_encode( __( 'United Kingdom', 'MAP_txt' ) ); ?>, nat:'block',   checkbox:'customer_area_gb', flag:'flag-uk.png' },
								us: { label: <?php echo wp_json_encode( __( 'United States', 'MAP_txt' ) ); ?>,  nat:'noblock', checkbox:null,               flag:'flag-us.png' },
								ch: { label: <?php echo wp_json_encode( __( 'Switzerland', 'MAP_txt' ) ); ?>,    nat:'block',   checkbox:'customer_area_ch', flag:'flag-ch.png' },
								ca: { label: <?php echo wp_json_encode( __( 'Canada', 'MAP_txt' ) ); ?>,         nat:'block',   checkbox:'customer_area_ca', flag:'flag-ca.png' },
								br: { label: <?php echo wp_json_encode( __( 'Brazil', 'MAP_txt' ) ); ?>,         nat:'block',   checkbox:'customer_area_br', flag:'flag-br.png' }
							},
							order:     ['ue','uk','us','ch','ca','br'],
							us_states: ['alabama','california','colorado','connecticut','delaware','florida','indiana','iowa','kentucky','louisiana','maryland','minnesota','montana','nebraska','nevada','new_hampshire','new_jersey','oklahoma','oregon','rhode_island','tennessee','texas','utah','virginia'],
							note: {
								ue_strong:           <?php echo wp_json_encode( __( 'Preventive blocking applied globally.', 'MAP_txt' ) ); ?>,
								ue_light:            <?php echo wp_json_encode( __( 'Applies to EU visitors only, via targeting. Cookies blocked until consent.', 'MAP_txt' ) ); ?>,
								uk:                  <?php echo wp_json_encode( __( 'Same behavior as the EU for visitors from the United Kingdom.', 'MAP_txt' ) ); ?>,
								us:                  <?php echo wp_json_encode( __( 'Scripts loaded by default for US residents. No preventive blocking applied, and the browser\'s Global Privacy Control (GPC) signal is respected; the visitor\'s choice is made available to advertising tools through the IAB GPP standard.', 'MAP_txt' ) ); ?>,
								ch:                  <?php echo wp_json_encode( __( 'Treated as a GDPR-like area: preventive blocking applied.', 'MAP_txt' ) ); ?>,
								ca:                  <?php echo wp_json_encode( __( 'Consent required.', 'MAP_txt' ) ); ?>,
								br:                  <?php echo wp_json_encode( __( 'Same behavior as the EU for visitors from Brazil.', 'MAP_txt' ) ); ?>,
								us_kept:             <?php echo wp_json_encode( __( 'Preventive blocking also applies to visitors from the United States: scripts stay blocked until consent.', 'MAP_txt' ) ); ?>,
								us_noblock_consent:  <?php echo wp_json_encode( __( 'Do not use this setting if the services on your site process sensitive data, or data of minors, for which state law requires consent.', 'MAP_txt' ) ); ?>,
								forced_risk:         <?php echo wp_json_encode( __( '⚠️ You have chosen to disable preventive blocking at your own risk: the GDPR still applies to these visitors. Any Global Privacy Control (GPC) signal from the browser will still be respected.', 'MAP_txt' ) ); ?>,
								force_off:           <?php echo wp_json_encode( __( 'Preventive blocking applied.', 'MAP_txt' ) ); ?>,
								others_block:        <?php echo wp_json_encode( __( 'Preventive blocking applies to all countries not in the list.', 'MAP_txt' ) ); ?>,
								others_block_us:     <?php echo wp_json_encode( __( 'Preventive blocking applies to visitors from all countries not in the list and to those whose location cannot be determined. Exception: visitors identified as being in the United States, for whom scripts are not blocked preventively and the browser\'s Global Privacy Control (GPC) signal is respected; the visitor\'s choice is made available to advertising tools through GPP.', 'MAP_txt' ) ); ?>
							},
							txt: {
								badge_block:         <?php echo wp_json_encode( __( 'preventive blocking', 'MAP_txt' ) ); ?>,
								badge_noblock:       <?php echo wp_json_encode( __( 'no preventive blocking', 'MAP_txt' ) ); ?>,
								toggle:              <?php echo wp_json_encode( __( 'Force disable preventive blocking', 'MAP_txt' ) ); ?>,
								keep_toggle:         <?php echo wp_json_encode( __( 'Keep preventive blocking for US visitors', 'MAP_txt' ) ); ?>,
								others:              <?php echo wp_json_encode( __( 'Other countries', 'MAP_txt' ) ); ?>,
								notice_mixed_strong: <?php echo wp_json_encode( __( 'Geolocation active:', 'MAP_txt' ) ); ?>,
								notice_mixed:        <?php echo wp_json_encode( __( 'preventive blocking will be applied in the Geographic Areas as shown below.', 'MAP_txt' ) ); ?>,
								notice_block:        <?php echo wp_json_encode( __( 'Uniform behavior: preventive blocking for all visitors.', 'MAP_txt' ) ); ?>,
								summary:             <?php /* translators: %s: list of geographic areas, such as "European Union and Switzerland" */ echo wp_json_encode( __( '%s: preventive blocking.', 'MAP_txt' ) ); ?>
							},
							list: { two: <?php echo wp_json_encode( $map_geo_list_two ); ?>, three: <?php echo wp_json_encode( $map_geo_list_three ); ?> },
							forced: <?php echo wp_json_encode( (object) array_map( function( $v ){ return ( $v === true || $v === 'true' || $v === 1 || $v === '1' ); }, $geo_force_optout_current ) ); ?>,
							kept: <?php echo wp_json_encode( (object) array_map( function( $v ){ return ( $v === true || $v === 'true' || $v === 1 || $v === '1' ); }, $geo_force_block_current ) ); ?>
						};
						</script>
						<?php endif; // map_geo_enabled ?>

						<div class="row mt-4">
							<div class="col-md-12">
								<h4 class="mb-1" id="map_step2_regulations_title" tabindex="-1"><?php echo esc_html( __( 'Applicable regulations', 'MAP_txt' ) ); ?></h4>
								<p class="text-muted small mt-1 displayNone" id="map_step2_cards_intro"><?php echo esc_html( __( 'Each card explains when its regulation applies.', 'MAP_txt' ) ); ?></p><div class="displayNone" id="map_step2_us_guide"><?php map_render_us_laws_guide_link(); ?></div>
							</div>
						</div>
						<div class="row mb-3">
							<div class="col-md-12">

								<!-- CARDS -->
								<div class="row g-4 pb-4 map-regulation-grid" data-map-more="<?php echo esc_attr( __( 'Read more', 'MAP_txt' ) ); ?>" data-map-less="<?php echo esc_attr( __( 'Show less', 'MAP_txt' ) ); ?>">

									<!-- GDPR -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_gdpr_like">
										<div class="card h-100 policy-card" data-clickable="true">
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'GDPR (European Union)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-ue.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2"><?php echo esc_html( __( 'The GDPR applies if at least one of these is true:', 'MAP_txt' ) ); ?></p>
												<ul class="mb-0">
													<li><?php /* translators: item of the bulleted list introduced by "The GDPR applies if at least one of these is true:" */ echo esc_html( __( 'Your business is established in the EU or the EEA, for example with an office or a branch, and processes the data in the context of the activities of that establishment, regardless of where the processing takes place.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "The GDPR applies if at least one of these is true:" */ echo esc_html( __( 'Your business is not established in the EU or the EEA, but offers goods or services, even free of charge, to people who are in the EU or the EEA.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "The GDPR applies if at least one of these is true:" */ echo esc_html( __( 'Your business is not established in the EU or the EEA, but monitors the behavior of people while they are in the EU or the EEA, for example with tracking, profiling or behavioral advertising.', 'MAP_txt' ) ); ?></li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_gdpr_like]" value="false" id="regulation_gdpr_like_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_gdpr_like"
															name="site_and_policy_settings[regulation_gdpr_like]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_gdpr_like'], true ); ?>
															/>
														<label for="regulation_gdpr_like" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_gdpr_like' ); ?>

											</div>
										</div>
									</div>

									<!-- UK GDPR -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_gdpr_gb">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'UK GDPR (United Kingdom)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-uk.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2"><?php echo esc_html( __( 'The UK GDPR applies if at least one of these is true:', 'MAP_txt' ) ); ?></p>
												<ul class="mb-0">
													<li><?php /* translators: item of the bulleted list introduced by "The UK GDPR applies if at least one of these is true:" */ echo esc_html( __( 'Your business is established in the United Kingdom, for example with an office or a branch, and processes the data in the context of the activities of that establishment, regardless of where the processing takes place.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "The UK GDPR applies if at least one of these is true:" */ echo esc_html( __( 'Your business is not established in the United Kingdom, but offers goods or services, even free of charge, to people who are in the United Kingdom.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "The UK GDPR applies if at least one of these is true:" */ echo esc_html( __( 'Your business is not established in the United Kingdom, but monitors the behavior of people while they are in the United Kingdom, for example with tracking, profiling or behavioral advertising.', 'MAP_txt' ) ); ?></li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_gdpr_gb]" value="false" id="regulation_gdpr_gb_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_gdpr_gb"
															name="site_and_policy_settings[regulation_gdpr_gb]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_gdpr_gb'], true ); ?>
															/>
														<label for="regulation_gdpr_gb" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_gdpr_gb' ); ?>

												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>
										</div>
									</div>

									<!-- APDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_apdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'apdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'apdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo esc_html( $map_usx_t['AL1'] ); ?></h3>
													<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . '../img/flag-us.png' ); ?>" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo esc_html( $map_usx_t['AL2'] ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo esc_html( $map_usx_t['AL3'] ); ?>
													</li>
													<li>
														<?php echo esc_html( $map_usx_t['AL4'] ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo esc_html( $map_usx_t['AL5'] ); ?>
												</p>
												<p class="mt-2 mb-0">
													<?php echo esc_html( $map_usx_t['AL6'] ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_apdpa]" value="false" id="regulation_apdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_apdpa"
															name="site_and_policy_settings[regulation_apdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_apdpa'], true ); ?>
															/>
														<label for="regulation_apdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_apdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- CCPA/CPRA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_ccpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'ccpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'ccpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'CCPA / CPRA (California)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to for-profit businesses that do business in California, collect or have collected personal information of California residents, and determine the purposes and means of processing, when they meet at least one of the following conditions:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'annual gross revenues exceeding USD 26,625,000 in the preceding calendar year (amount subject to periodic adjustment); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'buy, sell, or share, in a year, the personal information of 100,000 or more California consumers or households; or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'derive 50% or more of annual revenues from selling or sharing personal information.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_ccpa]" value="false" id="regulation_ccpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_ccpa"
															name="site_and_policy_settings[regulation_ccpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_ccpa'], true ); ?>
															/>
														<label for="regulation_ccpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_ccpa' ); ?>

												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- CPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_cpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'cpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'cpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'CPA (Colorado Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Colorado or intentionally target products/services to Colorado residents and meet at least one of these thresholds:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'during a calendar year, control or process the personal data of at least 100,000 consumers; or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive revenue, or receive a discount on the price of goods or services, from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'Some Colorado obligations on biometric data and minors apply regardless of these thresholds.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_cpa]" value="false" id="regulation_cpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_cpa"
															name="site_and_policy_settings[regulation_cpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_cpa'], true ); ?>
															/>
														<label for="regulation_cpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_cpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>
										</div>
									</div>

									<!-- CTDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_ctdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'ctdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'ctdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'CTDPA (Connecticut Data Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who meet at least one of these conditions:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'do business in Connecticut or target products/services to Connecticut residents and, in the preceding calendar year, controlled or processed the personal data of at least 35,000 consumers (excluding personal data processed solely to complete a payment transaction); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process sensitive data of consumers (excluding personal data controlled or processed solely to complete a payment transaction); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'offer for sale personal data of consumers in the course of its business.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'Anyone who processes sensitive data of Connecticut consumers or offers their personal data for sale is subject to the law with no numerical threshold, even if based outside the state.', 'MAP_txt' ) ); ?>
												</p>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'The obligations protecting minors also apply to those who do not meet the conditions above, when they offer an online service, product or feature to consumers they actually know, or willfully disregard, are under 18. The law also prohibits controllers and third parties from selling consumers\' precise geolocation data.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_ctdpa]" value="false" id="regulation_ctdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_ctdpa"
															name="site_and_policy_settings[regulation_ctdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_ctdpa'], true ); ?>
															/>
														<label for="regulation_ctdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_ctdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- DPDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_dpdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'dpdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'dpdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'DPDPA (Delaware Personal Data Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Delaware or target products/services to Delaware residents and, in the previous calendar year:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 35,000 consumers (10,000 from January 1, 2027), excluding data processed solely to complete a payment; or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 10,000 consumers (5,000 from January 1, 2027) and derive more than 20% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_dpdpa]" value="false" id="regulation_dpdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_dpdpa"
															name="site_and_policy_settings[regulation_dpdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_dpdpa'], true ); ?>
															/>
														<label for="regulation_dpdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_dpdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- FDBR -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_fdbr" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'fdbr' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'fdbr' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo esc_html( $map_usx_t['FL1'] ); ?></h3>
													<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . '../img/flag-us.png' ); ?>" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo esc_html( $map_usx_t['FL2'] ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo esc_html( $map_usx_t['FL3'] ); ?>
													</li>
													<li>
														<?php echo esc_html( $map_usx_t['FL4'] ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo esc_html( $map_usx_t['FL5'] ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_fdbr]" value="false" id="regulation_fdbr_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_fdbr"
															name="site_and_policy_settings[regulation_fdbr]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_fdbr'], true ); ?>
															/>
														<label for="regulation_fdbr" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_fdbr' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- INCDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_incdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'incdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'incdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'INCDPA (Indiana Consumer Data Protection Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Indiana or target products/services to Indiana residents and, during a calendar year:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 100,000 consumers; or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive over 50% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_incdpa]" value="false" id="regulation_incdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_incdpa"
															name="site_and_policy_settings[regulation_incdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_incdpa'], true ); ?>
															/>
														<label for="regulation_incdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_incdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- ICDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_icdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'icdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'icdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'ICDPA (Iowa Consumer Data Protection Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Iowa or target products/services to Iowa residents and, during a calendar year:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 100,000 consumers; or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive over 50% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_icdpa]" value="false" id="regulation_icdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_icdpa"
															name="site_and_policy_settings[regulation_icdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_icdpa'], true ); ?>
															/>
														<label for="regulation_icdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_icdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- KCDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_kcdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'kcdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'kcdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'KCDPA (Kentucky Consumer Data Protection Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Kentucky or target products/services to Kentucky residents and, during a calendar year:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 100,000 consumers; or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive over 50% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_kcdpa]" value="false" id="regulation_kcdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_kcdpa"
															name="site_and_policy_settings[regulation_kcdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_kcdpa'], true ); ?>
															/>
														<label for="regulation_kcdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_kcdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- LDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_ldpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'ldpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'ldpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo esc_html( $map_usx_t['LA1'] ); ?></h3>
													<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . '../img/flag-us.png' ); ?>" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo esc_html( $map_usx_t['LA2'] ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo esc_html( $map_usx_t['LA3'] ); ?>
													</li>
													<li>
														<?php echo esc_html( $map_usx_t['LA4'] ); ?>
													</li>
													<li>
														<?php echo esc_html( $map_usx_t['LA5'] ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo esc_html( $map_usx_t['LA6'] ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_ldpa]" value="false" id="regulation_ldpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_ldpa"
															name="site_and_policy_settings[regulation_ldpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_ldpa'], true ); ?>
															/>
														<label for="regulation_ldpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_ldpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- MODPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_modpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'modpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'modpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'MODPA (Maryland Online Data Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Maryland or target products/services to Maryland residents and, in the previous calendar year:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 35,000 consumers (excluding personal data processed solely to complete a payment transaction); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 10,000 consumers and derive more than 20% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'It also applies to nonprofit organizations, subject to limited exceptions.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_modpa]" value="false" id="regulation_modpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_modpa"
															name="site_and_policy_settings[regulation_modpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_modpa'], true ); ?>
															/>
														<label for="regulation_modpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_modpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- MCDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_mcdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'mcdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'mcdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'MCDPA (Minnesota Consumer Data Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Minnesota or target products/services to Minnesota residents and:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'during a calendar year, control or process the personal data of at least 100,000 consumers (excluding data processed solely to complete a payment transaction); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive more than 25% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'Entities that fall within the small business definition (SBA - Small Business Administration) are largely exempt from the law, but may not sell sensitive data without the consumer\'s prior consent.', 'MAP_txt' ) ); ?>
												</p>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'The small business exemption refers to U.S. federal SBA criteria, which include a place of business in the United States, the industry size standard and the affiliation rules.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_mcdpa]" value="false" id="regulation_mcdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_mcdpa"
															name="site_and_policy_settings[regulation_mcdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_mcdpa'], true ); ?>
															/>
														<label for="regulation_mcdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_mcdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- MTCDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_mtcdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'mtcdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'mtcdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'MTCDPA (Montana Consumer Data Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Montana or produce products/services targeted to Montana residents and:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers (excluding data processed solely to complete a payment transaction); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 15,000 consumers and derive more than 25% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'The obligations protecting minors also apply below these thresholds to those who do business in Montana or intentionally target products/services to its residents, when they offer an online service, product or feature to consumers they actually know, or willfully disregard, are under 18.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_mtcdpa]" value="false" id="regulation_mtcdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_mtcdpa"
															name="site_and_policy_settings[regulation_mtcdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_mtcdpa'], true ); ?>
															/>
														<label for="regulation_mtcdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_mtcdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>


									<!-- NDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_ndpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'ndpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'ndpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'NDPA (Nebraska Data Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Nebraska or produce products/services consumed by Nebraska residents and process or sell personal data.', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'No numerical thresholds.', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'Entities that qualify as a small business under the federal Small Business Act are largely exempt from the law, but may not sell sensitive data without the consumer\'s prior consent.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'The small business exemption refers to U.S. federal SBA criteria, which include a place of business in the United States, the industry size standard and the affiliation rules.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_ndpa]" value="false" id="regulation_ndpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_ndpa"
															name="site_and_policy_settings[regulation_ndpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_ndpa'], true ); ?>
															/>
														<label for="regulation_ndpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_ndpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- NEVADA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_nevada" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'nevada' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'nevada' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'NRS 603A (Nevada Privacy Law)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to operators of commercial websites or online services that collect and maintain certain personal information (covered information) from consumers residing in Nevada and that have a connection with Nevada; even a single transaction with a Nevada resident may be enough to establish that connection.', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'No thresholds based on the number of consumers or on revenue. The law provides, among other things, disclosure obligations and an opt-out right with respect to the sale of such information, according to the specific and narrow definition of “sale” set out in the statute. Only operators located in Nevada whose revenue comes mainly from sources other than the online sale or lease of goods, services or credit and whose website or online service has fewer than 20,000 unique visitors per year are exempt from the notice, not from the opt-out.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_nevada]" value="false" id="regulation_nevada_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_nevada"
															name="site_and_policy_settings[regulation_nevada]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_nevada'], true ); ?>
															/>
														<label for="regulation_nevada" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_nevada' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- NHPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_nhpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'nhpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'nhpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'NHPA (New Hampshire Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in New Hampshire or target products/services to New Hampshire residents and, during a one-year period:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 35,000 consumers (excluding data processed solely to complete a payment); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 10,000 consumers and derive more than 25% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_nhpa]" value="false" id="regulation_nhpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_nhpa"
															name="site_and_policy_settings[regulation_nhpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_nhpa'], true ); ?>
															/>
														<label for="regulation_nhpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_nhpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- NJDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_njdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'njdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'njdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'NJDPA (New Jersey Data Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in New Jersey or target products/services to New Jersey residents and, during a calendar year:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 100,000 consumers (excluding data processed solely to complete a payment transaction); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive revenue, or receive a discount on the price of goods or services, from the sale of personal data (no minimum revenue percentage is required).', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_njdpa]" value="false" id="regulation_njdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_njdpa"
															name="site_and_policy_settings[regulation_njdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_njdpa'], true ); ?>
															/>
														<label for="regulation_njdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_njdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- OKCDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_okcdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'okcdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'okcdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo esc_html( $map_usx_t['OK1'] ); ?></h3>
													<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . '../img/flag-us.png' ); ?>" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo esc_html( $map_usx_t['OK2'] ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 100,000 consumers; or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive over 50% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo esc_html( $map_usx_t['LA6'] ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_okcdpa]" value="false" id="regulation_okcdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_okcdpa"
															name="site_and_policy_settings[regulation_okcdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_okcdpa'], true ); ?>
															/>
														<label for="regulation_okcdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_okcdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- OCPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_ocpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'ocpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'ocpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'OCPA (Oregon Consumer Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Oregon or provide products/services to Oregon residents and, during a calendar year:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 100,000 consumers (excluding data processed solely to complete a payment transaction); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive 25% or more of annual gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'It also applies to nonprofit organizations, subject to limited exceptions.', 'MAP_txt' ) ); ?>
												</p>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'Regardless of these thresholds, it also applies to motor vehicle manufacturers and their affiliates that control or process personal data obtained from a consumer\'s use of a motor vehicle or any of its components.', 'MAP_txt' ) ); ?>
												</p>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'The law also prohibits controllers from selling precise geolocation data and, when they actually know or willfully disregard that a consumer is under 16, that consumer\'s personal data.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_ocpa]" value="false" id="regulation_ocpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_ocpa"
															name="site_and_policy_settings[regulation_ocpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_ocpa'], true ); ?>
															/>
														<label for="regulation_ocpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_ocpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- RIDTPPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_ridtppa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'ridtppa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'ridtppa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'RIDTPPA (Rhode Island Data Transparency and Privacy Protection Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to for-profit entities that do business in Rhode Island or target products/services to Rhode Island residents and, in the previous calendar year:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 35,000 consumers (excluding personal data processed solely to complete a payment transaction); or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 10,000 consumers and derive more than 20% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'The notice transparency obligations also apply, without numerical thresholds, to commercial websites and internet service providers that collect, store, and sell personally identifiable information of customers residing in Rhode Island.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_ridtppa]" value="false" id="regulation_ridtppa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_ridtppa"
															name="site_and_policy_settings[regulation_ridtppa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_ridtppa'], true ); ?>
															/>
														<label for="regulation_ridtppa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_ridtppa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- TIPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_tipa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'tipa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'tipa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'TIPA (Tennessee Information Protection Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Tennessee or target products/services to Tennessee residents and meet all of the following:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'annual revenue of more than USD 25 million; and', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 175,000 consumers during a calendar year; or control or process the personal data of at least 25,000 consumers and derive more than 50% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_tipa]" value="false" id="regulation_tipa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_tipa"
															name="site_and_policy_settings[regulation_tipa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_tipa'], true ); ?>
															/>
														<label for="regulation_tipa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_tipa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- TDPSA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_tdpsa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'tdpsa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'tdpsa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'TDPSA (Texas Data Privacy and Security Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Texas or produce products/services consumed by Texas residents and process or sell personal data.', 'MAP_txt' ) ); ?>
												</p>

												<p class="mb-0">
													<?php echo wp_kses_post( __( 'No numerical thresholds. Entities that qualify as a small business under the U.S. Small Business Administration (SBA) definition are largely exempt from the law, but may not sell sensitive data without the consumer\'s prior consent.', 'MAP_txt' ) ); ?>
												</p>
												<p class="mt-2 mb-0">
													<?php echo wp_kses_post( __( 'The small business exemption refers to U.S. federal SBA criteria, which include a place of business in the United States, the industry size standard and the affiliation rules.', 'MAP_txt' ) ); ?>
												</p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_tdpsa]" value="false" id="regulation_tdpsa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_tdpsa"
															name="site_and_policy_settings[regulation_tdpsa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_tdpsa'], true ); ?>
															/>
														<label for="regulation_tdpsa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_tdpsa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>

										</div>
									</div>

									<!-- UCPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_ucpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'ucpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'ucpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'UCPA (Utah Consumer Privacy Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Utah or target products/services to Utah residents and satisfy all of the following conditions:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'have annual revenue of at least USD 25 million; and', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 100,000 consumers during a calendar year; or control or process the personal data of at least 25,000 consumers and derive over 50% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_ucpa]" value="false" id="regulation_ucpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_ucpa"
															name="site_and_policy_settings[regulation_ucpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_ucpa'], true ); ?>
															/>
														<label for="regulation_ucpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_ucpa' ); ?>

												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>
										</div>
									</div>


									<!-- VCDPA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_vcdpa" data-map-sens="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsSens( 'vcdpa' ) ); ?>" data-map-prof="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getUsProf( 'vcdpa' ) ); ?>">
										<div class="card h-100 policy-card" <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 ) echo 'data-clickable="true"'; ?>>
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'VCDPA (Virginia Consumer Data Protection Act)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-us.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2">
													<?php echo wp_kses_post( __( 'Applies to those who do business in Virginia or target products/services to Virginia residents and:', 'MAP_txt' ) ); ?>
												</p>
												<ul class="mb-0">
													<li>
														<?php echo wp_kses_post( __( 'during a calendar year, control or process the personal data of at least 100,000 consumers; or', 'MAP_txt' ) ); ?>
													</li>
													<li>
														<?php echo wp_kses_post( __( 'control or process the personal data of at least 25,000 consumers and derive over 50% of gross revenue from the sale of personal data.', 'MAP_txt' ) ); ?>
													</li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 0){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_vcdpa]" value="false" id="regulation_vcdpa_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_vcdpa"
															name="site_and_policy_settings[regulation_vcdpa]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_vcdpa'], true ); ?>
															/>
														<label for="regulation_vcdpa" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_vcdpa' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>


											</div>
										</div>
									</div>






									<!-- LPD -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_lpd" data-map-seat="ch">
										<div class="card h-100 policy-card" data-clickable="<?php echo esc_attr( $map_step2_open['lpd'] ? 'true' : 'false' ); ?>">
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'nLPD / nFADP (Switzerland - Federal Act on Data Protection)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-ch.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-0"><?php echo esc_html( __( 'The nFADP applies to processing that has effects in Switzerland, even if it is initiated abroad. Depending on the circumstances, this may include processing connected with offering goods or services to people in Switzerland or monitoring their behavior there.', 'MAP_txt' ) ); ?><button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'The nFADP covers private persons, including businesses, and federal bodies. Cantonal authorities are governed by cantonal data protection law.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button></p>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( !$map_step2_open['lpd'] ){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_lpd]" value="false" id="regulation_lpd_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_lpd"
															name="site_and_policy_settings[regulation_lpd]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_lpd'], true ); ?>
															/>
														<label for="regulation_lpd" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_lpd' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( $map_step2_open['lpd'] ){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>
										</div>
									</div>


									<!-- PIPEDA -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_pipeda" data-map-seat="ca">
										<div class="card h-100 policy-card" data-clickable="<?php echo esc_attr( $map_step2_open['pipeda'] ? 'true' : 'false' ); ?>">
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'PIPEDA (Canada - federal private-sector law)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-ca.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2"><?php echo esc_html( __( 'PIPEDA generally applies if at least one of these is true:', 'MAP_txt' ) ); ?><button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'In some health sectors, substantially similar provincial health laws may apply.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button></p>
												<ul class="mb-0">
													<li><?php /* translators: item of the bulleted list introduced by "PIPEDA generally applies if at least one of these is true:" */ echo esc_html( __( 'Your organization collects, uses or discloses personal information in the course of commercial activities in Canada. For activities occurring entirely within Québec, Alberta or British Columbia, a substantially similar provincial law may apply instead if your organization and the activity are covered by that law.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "PIPEDA generally applies if at least one of these is true:" */ echo esc_html( __( 'Personal information crosses provincial or national borders in the course of commercial activities.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "PIPEDA generally applies if at least one of these is true:" */ echo esc_html( __( 'Your organization is a federally regulated business, such as a bank, airline or telecommunications company. PIPEDA also covers personal information about its employees and job applicants when processed in connection with that federal business.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "PIPEDA generally applies if at least one of these is true:" */ echo esc_html( __( 'Your organization is outside Canada but the processing has a real and substantial connection with Canada. Targeting Canadian customers is one relevant factor, while the mere accessibility of a website from Canada is generally not enough.', 'MAP_txt' ) ); ?></li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( !$map_step2_open['pipeda'] ){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_pipeda]" value="false" id="regulation_pipeda_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_pipeda"
															name="site_and_policy_settings[regulation_pipeda]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_pipeda'], true ); ?>
															/>
														<label for="regulation_pipeda" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_pipeda' ); ?>


												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( $map_step2_open['pipeda'] ){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>


											</div>

										</div>
									</div>

									<!-- LGPD -->
									<div class="col-12 col-md-4 regulation_wrapper displayNone" data-regulation="regulation_lgpd" data-map-seat="br">
										<div class="card h-100 policy-card" data-clickable="<?php echo esc_attr( $map_step2_open['lgpd'] ? 'true' : 'false' ); ?>">
											<div class="card-body">
												<div class="d-flex align-items-start justify-content-between">
													<h3 class="h5 card-title"><?php echo wp_kses_post( __( 'LGPD (Brazil - General Data Protection Law)', 'MAP_txt' ) ); ?></h3>
													<img src="<?php echo plugin_dir_url( __FILE__ ) ?>../img/flag-br.png" alt="" class="policy-card-flag">
												</div>
												<p class="mb-2"><?php echo esc_html( __( 'The LGPD applies, wherever your business is established and wherever the data is stored, if at least one of these is true:', 'MAP_txt' ) ); ?></p>
												<ul class="mb-0">
													<li><?php /* translators: item of the bulleted list introduced by "The LGPD applies, wherever your business is established and wherever the data is stored, if at least one of these is true:" */ echo esc_html( __( 'The processing takes place in Brazil.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "The LGPD applies, wherever your business is established and wherever the data is stored, if at least one of these is true:" */ echo esc_html( __( 'Your processing aims to offer goods or services to people in Brazil, or to process data of people who are in Brazil.', 'MAP_txt' ) ); ?></li>
													<li><?php /* translators: item of the bulleted list introduced by "The LGPD applies, wherever your business is established and wherever the data is stored, if at least one of these is true:" */ echo esc_html( __( 'The data was collected in Brazil, that is, the person was in Brazil when it was collected.', 'MAP_txt' ) ); ?></li>
												</ul>
											</div>
											<div class="card-footer">

												<div class="styled_radio d-flex <?php if( !$map_step2_open['lgpd'] ){echo 'd-none';} ?>">
													<div class="round d-flex me-4">

														<input type="hidden" name="site_and_policy_settings[regulation_lgpd]" value="false" id="regulation_lgpd_no">

														<input
															class="form-check-input"
															type="checkbox"
															id="regulation_lgpd"
															name="site_and_policy_settings[regulation_lgpd]"
															value="true"
															data-checkbox-group="map_regulation"
															<?php checked( $site_and_policy_settings['regulation_lgpd'], true ); ?>
															/>
														<label for="regulation_lgpd" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes - this applies to my processing. Add it to my policies.', 'MAP_txt' ) ); ?></label>
													</div>
												</div>

												<?php map_render_regulation_link( 'regulation_lgpd' ); ?>

												<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( $map_step2_open['lgpd'] ){echo 'd-none';} ?>">
													<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
												</span>

											</div>
										</div>
									</div>

									<?php
										foreach( $map_step2_boxes as $map_step2_box_code => $map_step2_box )
										{
											$map_step2_box_on = ( isset( $site_and_policy_settings[ $map_step2_box['key'] ] ) && true === $site_and_policy_settings[ $map_step2_box['key'] ] );
									?>
									<div class="col-12 map-step2-box displayNone" id="map_step2_box_<?php echo esc_attr( $map_step2_box_code ); ?>" data-map-box="<?php echo esc_attr( $map_step2_box_code ); ?>">
										<div class="map-step2-box-inner">
											<div class="styled_radio d-flex">
												<div class="round d-flex me-4">
													<input type="hidden" name="site_and_policy_settings[<?php echo esc_attr( $map_step2_box['key'] ); ?>]" value="false" id="<?php echo esc_attr( $map_step2_box['key'] ); ?>_no">
													<input class="form-check-input" type="checkbox" id="<?php echo esc_attr( $map_step2_box['key'] ); ?>" name="site_and_policy_settings[<?php echo esc_attr( $map_step2_box['key'] ); ?>]" value="true" data-checkbox-group="map_regulation" data-map-box-check="<?php echo esc_attr( $map_step2_box_code ); ?>" aria-describedby="<?php echo esc_attr( $map_step2_box['key'] ); ?>_help" <?php checked( $map_step2_box_on, true ); ?> />
													<label for="<?php echo esc_attr( $map_step2_box['key'] ); ?>" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( $map_step2_box['label'] ); ?></label>
												</div>
											</div>
											<p class="small text-muted mb-1" id="<?php echo esc_attr( $map_step2_box['key'] ); ?>_help"><?php echo esc_html( $map_step2_box['help'] ); ?></p>
											<p class="small text-muted mb-0 map-step2-box-more" id="<?php echo esc_attr( $map_step2_box['key'] ); ?>_more"><?php echo esc_html( $map_step2_box['more'] ); ?></p>
											<?php if( isset( $map_step2_box['still'] ) ) : ?>
											<p class="small text-muted mb-0" id="<?php echo esc_attr( $map_step2_box['key'] ); ?>_still"><?php echo esc_html( $map_step2_box['still'] ); ?></p>
											<?php endif; ?>
										</div>
									</div>
									<?php
										}
									?>

									<p class="col-12 map-step2-none displayNone" id="map_step2_none"><?php echo esc_html( __( 'You can continue without confirming any regulation.', 'MAP_txt' ) ); ?></p>

									<p
										class="map_group_message_warning alert-warning displayNone text-center py-3 mt-5"
										id="map_step2_regulations_msg"
										data-checkbox-group-message="map_regulation"><span data-map-msg="plain"><?php echo esc_html( __( 'Select at least one regulation.', 'MAP_txt' ) ); ?></span><span data-map-msg="box"><?php echo esc_html( __( 'Select at least one regulation, or the box below the cards.', 'MAP_txt' ) ); ?></span><span data-map-msg="other"><?php echo esc_html( __( 'To continue, also select at least one of the other regulations above: the box below the cards covers only U.S. state laws.', 'MAP_txt' ) ); ?></span><?php foreach( $map_step2_seat_titles as $map_step2_seat_key => $map_step2_seat_title ) : ?><span data-map-msg="<?php echo esc_attr( 'seat_' . $map_step2_seat_key ); ?>"><?php /* translators: %s: the full title of the regulation card required for the country where the business is established, as shown on the card, e.g. "LGPD (Brazil - General Data Protection Law)". */ echo esc_html( sprintf( __( 'To continue, select the regulation of the country where your business is established: %s.', 'MAP_txt' ), $map_step2_seat_title ) ); ?></span><?php endforeach; ?></p>

								</div>

							</div>
						</div>

					</div>


					<!-- Step 3: Identity -->
					<div class="wizard-step" id="step-3">
						<div class="row">
							<div class="col-12">
								<h3><?php echo wp_kses_post( __( 'Identity', 'MAP_txt' ) ); ?></h3>
								<p class="text-muted"><?php echo wp_kses_post( __( 'Tell us about your information.', 'MAP_txt' ) ); ?></p>
							</div>
						</div>
						<div class="row mb-3">


							<div class="col-md-8">

								<div class="row mb-3">

									<div class="col-md-3">
										<label for="identity_name" class="form-label">
											<?php echo wp_kses_post( __( 'Company Name / Site Holder', 'MAP_txt' ) ); ?> <span class="">(*)</span>
										</label>
									</div>
									<div class="col-md-9">
										<input
											type="text"
											id="identity_name"
											name="site_and_policy_settings[identity_name]"
											class="form-control"
											value="<?php echo esc_attr( stripslashes( is_scalar( $site_and_policy_settings['identity_name'] ) ? (string) $site_and_policy_settings['identity_name'] : '' ) ); ?>"
											required />
									</div>

								</div>

								<div class="row mb-3">
									<div class="col-md-3">
										<label for="identity_address" class="form-label">
											<?php echo wp_kses_post( __( 'Company Address', 'MAP_txt' ) ); ?>
										</label>
									</div>
									<div class="col-md-9">

										<input
											type="text"
											id="identity_address"
											name="site_and_policy_settings[identity_address]"
											class="form-control"
											value="<?php echo esc_attr( stripslashes( is_scalar( $site_and_policy_settings['identity_address'] ) ? (string) $site_and_policy_settings['identity_address'] : '' ) ); ?>"
											/>

									</div>
								</div>
								<div class="row mb-3">
									<div class="col-md-3">
										<label for="identity_vat_id" class="form-label">
											<?php echo wp_kses_post( __( 'Vat Id', 'MAP_txt' ) ); ?>
										</label>
									</div>
									<div class="col-md-9">

										<input
											type="text"
											id="identity_vat_id"
											name="site_and_policy_settings[identity_vat_id]"
											class="form-control"
											value="<?php echo esc_attr( stripslashes( is_scalar( $site_and_policy_settings['identity_vat_id'] ) ? (string) $site_and_policy_settings['identity_vat_id'] : '' ) ); ?>"
											/>
									</div>
								</div>
								<div class="row mb-3">
									<div class="col-md-3">
										<label for="identity_email" class="form-label">
											<?php echo wp_kses_post( __( 'Company E-mail', 'MAP_txt' ) ); ?> <span class="">(*)</span>
										</label>
									</div>
									<div class="col-md-9">

										<input
											type="text"
											id="identity_email"
											name="site_and_policy_settings[identity_email]"
											class="form-control"
											value="<?php echo esc_attr( stripslashes( is_scalar( $site_and_policy_settings['identity_email'] ) ? (string) $site_and_policy_settings['identity_email'] : '' ) ); ?>"
											required/>
									</div>
								</div>

								<div class="row mb-3">
									<div class="col-md-3">
										<label class="form-label">
											<?php echo wp_kses_post( __( 'I have a DPO (Data Protection Officer)', 'MAP_txt' ) ); ?>
										</label>
									</div>
									<div class="col-md-9">

										<span class="translate-lower-middle-y forbiddenWarning badge rounded-pill bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
											<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
										</span>

										<div class="styled_radio d-inline-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4">

												<input type="hidden" name="site_and_policy_settings[display_dpo]" value="false" id="display_dpo_no">

												<input
													type="checkbox"
													id="display_dpo"
													name="site_and_policy_settings[display_dpo]"
													class="hideShowInput"
													data-hide-show-ref="map_dpo_fields_wrapper"
													value="true"
													<?php checked( $site_and_policy_settings['display_dpo'], true ); ?>
													/>
												<label for="display_dpo" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes, I have a DPO', 'MAP_txt' ) ); ?></label>
											</div>
										</div>

									</div>
									<div class="col-md-9 mt-3 map_dpo_fields_wrapper displayNone">

										<div class="row mb-2">
											<div class="col-md-4">
												<label for="dpo_email" class="form-label">
													<?php echo wp_kses_post( __( 'DPO Email', 'MAP_txt' ) ); ?> <span class="">(*)</span>
												</label>
											</div>
											<div class="col-md-8">

												<input
													type="text"
													id="dpo_email"
													name="site_and_policy_settings[dpo_email]"
													class="form-control"
													value="<?php echo esc_attr( stripslashes( is_scalar( $site_and_policy_settings['dpo_email'] ) ? (string) $site_and_policy_settings['dpo_email'] : '' ) );?>"
													/>

											</div>
										</div>

										<div class="row mb-2">
											<div class="col-md-4">
												<label for="dpo_name" class="form-label">
													<?php echo wp_kses_post( __( 'DPO Name / Company name', 'MAP_txt' ) ); ?>
												</label>
											</div>
											<div class="col-md-8">

												<input
													type="text"
													id="dpo_name"
													name="site_and_policy_settings[dpo_name]"
													class="form-control"
													value="<?php echo esc_attr( stripslashes( is_scalar( $site_and_policy_settings['dpo_name'] ) ? (string) $site_and_policy_settings['dpo_name'] : '' ) );?>"
													/>

											</div>
										</div>
										<div class="row mb-2">
											<div class="col-md-4">
												<label for="dpo_address" class="form-label">
													<?php echo wp_kses_post( __( 'DPO Address', 'MAP_txt' ) ); ?>
												</label>
											</div>
											<div class="col-md-8">

												<input
													type="text"
													id="dpo_address"
													name="site_and_policy_settings[dpo_address]"
													class="form-control"
													value="<?php echo esc_attr( stripslashes( is_scalar( $site_and_policy_settings['dpo_address'] ) ? (string) $site_and_policy_settings['dpo_address'] : '' ) );?>"
													/>

											</div>
										</div>

									</div>
								</div>

							</div>


							<div class="col-md-4">

								<div class="card-group">
									<div class="card rounded-3 p-0 pb-5 m-0 mx-1">
										<div class="card-header bg-transparent">

											<h5 class="pt-2">

												<?php echo wp_kses_post( __( 'Who is the Data Controller and what information is needed?', 'MAP_txt' ) ); ?>

											</h5>
										</div>

										<div class="card-body pb-0">

											<p>
												<?php echo wp_kses_post( __( 'Enter the details of the entity that determines the purposes and means of processing: legal or personal name, full address, contact email for users/privacy matters, tax details and VAT number. This information will appear in the policies and will be the point of reference for user requests.', 'MAP_txt' ) ); ?>
											</p>

										</div>

										<div class="card-header bg-transparent">

											<h5 class="pt-0">

												<?php echo wp_kses_post( __( 'What is a DPO?', 'MAP_txt' ) ); ?>

											</h5>
										</div>

										<div class="card-body">

											<p>
												<?php echo wp_kses_post( __( 'The Data Protection Officer (DPO) monitors privacy compliance, serves as a point of contact for users and Supervisory Authorities, and advises the Controller. A DPO is often mandatory for public bodies, for those who carry out regular and systematic large-scale monitoring, or who process special categories of personal data on a large scale. If you do not have a DPO, requests will be handled directly by the Controller.', 'MAP_txt' ) ); ?>
											</p>

										</div>

										<?php map_render_help_fox( 'policy_assistant', 'identity' ); ?>

									</div>



								</div>

							</div>


						</div>



					</div>
					<!-- Step 4: Site Features -->
					<div class="wizard-step" id="step-4" data-map-pa="<?php echo esc_attr( $map_pe_pa ? '1' : '0' ); ?>" data-map-pe-signature="<?php echo esc_attr( $map_pe_signature ); ?>" data-map-pe-base="<?php echo esc_attr( ( isset( $site_and_policy_settings['base_location'] ) && is_scalar( $site_and_policy_settings['base_location'] ) ) ? (string) $site_and_policy_settings['base_location'] : '' ); ?>" data-map-pe-audience="<?php echo esc_attr( ( isset( $site_and_policy_settings['customer_location'] ) && is_scalar( $site_and_policy_settings['customer_location'] ) ) ? (string) $site_and_policy_settings['customer_location'] : '' ); ?>">
						<input type="hidden" name="site_and_policy_settings[pe_confirm_signature]" value="<?php echo esc_attr( $map_pe_signature ); ?>" id="map_pe_signature">
						<div class="row">
							<div class="col-12">
								<h3><?php echo wp_kses_post( __( 'Site Features', 'MAP_txt' ) ); ?></h3>
								<p class="text-muted"><?php echo wp_kses_post( __( 'Check the features present on your site', 'MAP_txt' ) ); ?></p>
							</div>
						</div>
						<div class="row mb-3">

							<div class="col-md-8">

								<div class="row mb-3">
									<div class="col-md-3">
										<label class="form-label"><?php echo wp_kses_post( __( 'Check the features present on your site', 'MAP_txt' ) ); ?></label>
									</div>
									<div class="col-md-9">
										<div class="styled_radio">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_contact_forms]" value="false" id="site_features_contact_forms_no">

												<input
													type="checkbox"
													id="site_features_contact_forms"
													name="site_and_policy_settings[site_features_contact_forms]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_contact_forms'], true ); ?>
													/>


												<label for="site_features_contact_forms" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Contact forms', 'MAP_txt' ) ); ?></label>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Forms that collect user information, such as names, email addresses, and phone numbers, as well as user requests.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>

										<span class="translate-middle-y badge rounded-pill forbiddenWarning bg-danger mt-3 <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
											<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
										</span>

										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>" data-map-st="nonprofit">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_payments]" value="false" id="site_features_payments_no">

												<input
													type="checkbox"
													id="site_features_payments"
													name="site_and_policy_settings[site_features_payments]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_payments'], true ); ?>
													/>

												<label for="site_features_payments" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Payments', 'MAP_txt' ) ); ?></label>
												<?php if( !$map_st_locked ) : ?><span class="map-st-label displayNone" id="site_features_payments_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Online payment processing, e-commerce transactions, credit card transactions, and financial data handling.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
											<div class="map-pe-help map-st-help displayNone" id="site_features_payments_st_help">
												<p><?php echo esc_html( __( 'Tick this if you collect donations online.', 'MAP_txt' ) ); ?></p>
											</div>
										</div>
										<?php if( $map_st_locked ) : ?><span class="map-st-label map-st-label-out displayNone" id="site_features_payments_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>" data-map-st="ecommerce saas membership">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_account_reg]" value="false" id="site_features_account_reg_no">

												<input
													type="checkbox"
													id="site_features_account_reg"
													name="site_and_policy_settings[site_features_account_reg]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_account_reg'], true ); ?>
													/>

												<label for="site_features_account_reg" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Account registration', 'MAP_txt' ) ); ?></label>
												<?php if( !$map_st_locked ) : ?><span class="map-st-label displayNone" id="site_features_account_reg_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'User registration, user accounts and login, user profiles, and membership areas.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>
										<?php if( $map_st_locked ) : ?><span class="map-st-label map-st-label-out displayNone" id="site_features_account_reg_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>" data-map-st="publisher ecommerce">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_newsletter]" value="false" id="site_features_newsletter_no">

												<input
													type="checkbox"
													id="site_features_newsletter"
													name="site_and_policy_settings[site_features_newsletter]"
													value="true"
													class="hideShowInput"
													data-hide-show-ref="site_features_newsletter_wrapper"
													<?php checked( $site_and_policy_settings['site_features_newsletter'], true ); ?>
													/>

												<label for="site_features_newsletter" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Newsletter', 'MAP_txt' ) ); ?></label>
												<?php if( !$map_st_locked ) : ?><span class="map-st-label displayNone" id="site_features_newsletter_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Email marketing and newsletters, postal mailings (direct mail), SMS/MMS, other messaging services.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>
										<?php if( $map_st_locked ) : ?><span class="map-st-label map-st-label-out displayNone" id="site_features_newsletter_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>


										<div class="styled_radio ms-5 site_features_newsletter_wrapper displayNone <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_show_marketing_data_retention]" value="false" id="site_features_show_marketing_data_retention_no">

												<input
													type="checkbox"
													id="site_features_show_marketing_data_retention"
													name="site_and_policy_settings[site_features_show_marketing_data_retention]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_show_marketing_data_retention'], true ); ?>
													/>

												<label for="site_features_show_marketing_data_retention" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'I retain data for a maximum of 24 months from the last meaningful interaction', 'MAP_txt' ) ); ?></label>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'By "last meaningful interaction" we mean, for example, a request submitted through the website or a reply to a communication received that shows an interest in continuing to receive them. Email opens and clicks do not count.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>

										<div class="styled_radio ms-5 map-pe-row displayNone <?php if( !$map_pe_pa ){ echo 'forbiddenArea'; } ?>" id="map_pe_row_tracking">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_newsletter_tracking]" value="false" id="site_features_newsletter_tracking_no">

												<input
													type="checkbox"
													id="site_features_newsletter_tracking"
													name="site_and_policy_settings[site_features_newsletter_tracking]"
													value="true"
													aria-describedby="site_features_newsletter_tracking_help"
													<?php checked( $site_and_policy_settings['site_features_newsletter_tracking'], true ); ?>
													/>

												<label for="site_features_newsletter_tracking" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( __( 'Newsletters contain a pixel that detects opens, only for recipients who give their optional consent', 'MAP_txt' ) ); ?></label>
											</div>
											<div class="map-pe-help" id="site_features_newsletter_tracking_help">
												<p><?php echo esc_html( __( 'A tiny, invisible image (tracking pixel) is downloaded when the message is opened and records the date, time, device and IP address of each recipient. The data is used only to measure how effective the communications are, not to profile, personalize content or change how often messages are sent.', 'MAP_txt' ) ); ?></p>
												<p><?php echo esc_html( __( 'Consent is required even if you only look at overall campaign statistics, such as the open rate: platforms use a different pixel for each recipient, and this Privacy Policy applies to recipients in every country, including France, where the CNIL does not exempt aggregate statistics. Without consent the message must not contain the pixel.', 'MAP_txt' ) ); ?></p>
												<p><?php echo esc_html( __( 'If your platform tracks clicks only, this setup is not supported: turn off click tracking.', 'MAP_txt' ) ); ?></p>
											</div>
										</div>

										<div class="styled_radio map-pe-row map-pe-child displayNone <?php if( !$map_pe_pa ){ echo 'forbiddenArea'; } ?>" id="map_pe_row_clicks">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_newsletter_click_tracking]" value="false" id="site_features_newsletter_click_tracking_no">

												<input
													type="checkbox"
													id="site_features_newsletter_click_tracking"
													name="site_and_policy_settings[site_features_newsletter_click_tracking]"
													value="true"
													aria-describedby="site_features_newsletter_click_tracking_help"
													<?php checked( $site_and_policy_settings['site_features_newsletter_click_tracking'], true ); ?>
													/>

												<label for="site_features_newsletter_click_tracking" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( __( 'Newsletter links are tracked too (clicks)', 'MAP_txt' ) ); ?></label>
											</div>
											<div class="map-pe-help" id="site_features_newsletter_click_tracking_help">
												<p><?php echo esc_html( __( 'Links in the messages go through tracked addresses that record which link each recipient clicked, with the date, time, browser and IP address.', 'MAP_txt' ) ); ?></p>
											</div>
										</div>

										<p class="ms-5 map-pe-note displayNone" id="map_pe_no_tracking"><span class="map-pe-if-service-off"><?php echo esc_html( __( 'You have not indicated pixels in the newsletters: your emails must contain neither pixels nor tracked links, not even for overall statistics only. Many platforms turn them on by themselves: in the platform, turn off open and click tracking, including in automated and transactional emails.', 'MAP_txt' ) ); ?></span><span class="map-pe-if-service-on displayNone"><?php echo esc_html( __( 'You have not indicated pixels in the newsletters: your emails must contain neither pixels nor tracked links, not even for overall statistics only. Many platforms turn them on by themselves: in the platform, turn off open and click tracking, including in automated and transactional emails, except for the date-only pixel in the service emails indicated below.', 'MAP_txt' ) ); ?></span></p>

										<?php if( !empty( $map_pe_tabs ) ): ?><div class="ms-5 map-pe-row displayNone" id="map_pe_texts_row">
											<button type="button" class="button-agile-outline btn-sm" id="map_pe_texts_btn" aria-haspopup="dialog" aria-controls="map_pe_texts_modal"><?php echo esc_html( __( 'Texts for the sign-up form…', 'MAP_txt' ) ); ?></button>
										</div><?php endif; ?>

										<div class="styled_radio map-pe-row displayNone <?php if( !$map_pe_pa ){ echo 'forbiddenArea'; } ?>" id="map_pe_row_service">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_service_email_tracking]" value="false" id="site_features_service_email_tracking_no">

												<input
													type="checkbox"
													id="site_features_service_email_tracking"
													name="site_and_policy_settings[site_features_service_email_tracking]"
													value="true"
													aria-describedby="site_features_service_email_tracking_help"
													<?php checked( $site_and_policy_settings['site_features_service_email_tracking'], true ); ?>
													/>

												<label for="site_features_service_email_tracking" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><span class="map-pe-if-account"><?php echo esc_html( __( 'Account authentication emails or legally required communications contain a pixel that stores only the date of the last open', 'MAP_txt' ) ); ?></span><span class="map-pe-if-noaccount displayNone"><?php echo esc_html( __( 'Legally required communications contain a pixel that stores only the date of the last open', 'MAP_txt' ) ); ?></span></label>
											</div>
											<div class="map-pe-help" id="site_features_service_email_tracking_help">
												<p class="map-pe-if-account"><?php echo esc_html( __( 'Without consent only when strictly necessary: for account security (for example activation or password reset) or to help document the opening of a communication you are required by law to send for a requested service (for example a data breach notification). These emails contain no promotional messages. Time, IP address and device data must not be stored or used: if the pixel is used to recognize the device or the IP address (for example to flag logins from an unknown device), this option does not cover it and must not be turned on for those emails.', 'MAP_txt' ) ); ?></p>
												<p class="map-pe-if-noaccount displayNone"><?php echo esc_html( __( 'Without consent only when strictly necessary to help document the opening of a communication you are required by law to send for a requested service (for example a data breach notification). These emails contain no promotional messages. Time, IP address and device data must not be stored or used. Authentication emails are included only if the site allows account registration (checkbox above).', 'MAP_txt' ) ); ?></p>
												<p class="map-pe-if-uk displayNone"><span class="map-pe-if-account"><?php echo esc_html( __( 'In the United Kingdom the exemption for legally required communications applies only if the pixel is the only reasonable way to meet the obligation: as a rule, remove it from legal notices and keep it only in authentication emails.', 'MAP_txt' ) ); ?></span><span class="map-pe-if-noaccount displayNone"><?php echo esc_html( __( 'In the United Kingdom the exemption for legally required communications applies only if the pixel is the only reasonable way to meet the obligation: as a rule, remove it and do not turn on this option.', 'MAP_txt' ) ); ?></span></p>
											</div>
										</div>

										<div class="map-pe-requirements displayNone" id="map_pe_requirements" data-map-pe-hash="<?php echo esc_attr( MyAgilePrivacyAdmin::MAP_PE_REQUIREMENTS_HASH ); ?>">
											<p class="map-pe-req-lead"><?php echo esc_html( __( 'Before you continue, check that you and your sending platform meet these requirements:', 'MAP_txt' ) ); ?></p>
											<div class="map-pe-if-track">
												<p class="map-pe-req-title"><?php echo esc_html( __( 'Newsletter tracking', 'MAP_txt' ) ); ?></p>
												<ul class="map-pe-list">
													<li><?php echo esc_html( __( 'Recipients who have not given consent, or have withdrawn it, receive messages without pixels or tracked links, except for the personal links to unsubscribe or manage consents.', 'MAP_txt' ) ); ?></li>
													<li><?php echo esc_html( __( 'Every message contains a link to withdraw only the tracking consent, without logging in or entering the address again.', 'MAP_txt' ) ); ?></li>
													<li><?php echo esc_html( __( 'After withdrawal, opens and clicks of messages already sent are no longer recorded (links still lead to their page) and the tracking data collected is deleted or anonymized.', 'MAP_txt' ) ); ?></li>
													<li><?php echo esc_html( __( 'In the sends after withdrawal the pixel is actually removed from the message: turning off statistics is not enough.', 'MAP_txt' ) ); ?></li>
													<li><?php echo esc_html( __( 'Subscribers already on the list are not tracked until they consent: the consent request and the notice of the new Privacy Policy are sent without pixels or tracked links, except for the personal link to give consent, and no reply counts as a refusal.', 'MAP_txt' ) ); ?></li>
													<li><?php echo esc_html( __( 'Opens and clicks are not used to segment recipients, personalize content, change the frequency or timing of sends, suspend those who do not open or locate recipients from their IP address: in the platform, turn off automatic rules based on opens (inactive contact cleanup, best-time sending, re-engagement automations).', 'MAP_txt' ) ); ?></li>
													<li><?php echo esc_html( __( 'The pixel and the tracked links use a random code instead of the email address: the address does not appear in the request.', 'MAP_txt' ) ); ?></li>
												</ul>
											</div>
											<div class="map-pe-if-service">
												<p class="map-pe-req-title"><?php echo esc_html( __( 'Pixels in service emails', 'MAP_txt' ) ); ?></p>
												<ul class="map-pe-list">
													<li><?php echo esc_html( __( 'The pixel is only in the emails of a closed list you have defined, each with the reason why it is strictly necessary.', 'MAP_txt' ) ); ?></li>
													<li><?php echo esc_html( __( 'These emails contain no promotional messages.', 'MAP_txt' ) ); ?></li>
													<li><?php echo esc_html( __( 'Only the date of the last open is stored, replaced at each new open; time, IP address and device data are not stored or used, not even in the logs and statistics of the platform. Have the platform confirm this in writing: if it does not guarantee it, do not put the pixel in these emails.', 'MAP_txt' ) ); ?></li>
													<li><span class="map-pe-if-account"><?php echo esc_html( __( 'The date is deleted when it is no longer needed for account security or to help document the opening.', 'MAP_txt' ) ); ?></span><span class="map-pe-if-noaccount displayNone"><?php echo esc_html( __( 'The date is deleted when it is no longer needed to help document the opening.', 'MAP_txt' ) ); ?></span></li>
													<li><?php echo esc_html( __( 'If a recipient objects, you no longer record the open date for them (remove the pixel or exclude them from the tracking), unless there are overriding legitimate grounds, to be documented.', 'MAP_txt' ) ); ?></li>
												</ul>
											</div>
											<ul class="map-pe-list">
												<li><span class="map-pe-if-clicks displayNone"><?php echo esc_html( __( 'The platform processes the data collected by the pixels and the tracked links only on your behalf, as a processor under an agreement pursuant to Art. 28 GDPR.', 'MAP_txt' ) ); ?></span><span class="map-pe-if-noclicks"><?php echo esc_html( __( 'The platform processes the data collected by the pixels only on your behalf, as a processor under an agreement pursuant to Art. 28 GDPR.', 'MAP_txt' ) ); ?></span></li>
											</ul>
											<div class="styled_radio">
												<div class="round d-flex me-4 align-items-center">
													<input type="checkbox" id="map_pe_confirm" value="1" aria-describedby="map_pe_status" />
													<label for="map_pe_confirm" class="round-label map-pe-confirm-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( __( 'I confirm that my sending platform and I meet the requirements above', 'MAP_txt' ) ); ?></label>
												</div>
											</div>
											<?php if( '' !== $map_pe_confirmed_on ) : ?>
											<p class="map-pe-confirmed-on displayNone" id="map_pe_confirmed_on"><?php /* translators: %s: date of the confirmation */ echo esc_html( sprintf( __( 'Confirmed on %s.', 'MAP_txt' ), $map_pe_confirmed_on ) ); ?></p>
											<?php endif; ?>
										</div>
										<p class="map-pe-status" id="map_pe_status" role="status" data-map-pe-blocked="<?php echo esc_attr( __( 'To continue, confirm the requirements above.', 'MAP_txt' ) ); ?>"></p>


										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_reviews_collect]" value="false" id="site_features_reviews_collect_no">

												<input
													type="checkbox"
													id="site_features_reviews_collect"
													name="site_and_policy_settings[site_features_reviews_collect]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_reviews_collect'], true ); ?>
													/>

												<label for="site_features_reviews_collect" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Reviews / Feedback collection', 'MAP_txt' ) ); ?></label>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Customer reviews, ratings, testimonials, surveys, and feedback forms.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>" data-map-st="ecommerce membership saas">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_minors_data]" value="false" id="site_features_minors_data_no">

												<input
													type="checkbox"
													id="site_features_minors_data"
													name="site_and_policy_settings[site_features_minors_data]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_minors_data'], true ); ?>
													/>

												<label for="site_features_minors_data" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Processing of minors\' personal data', 'MAP_txt' ) ); ?></label>
												<?php if( !$map_st_locked ) : ?><span class="map-st-label displayNone" id="site_features_minors_data_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Collection of personal data of users under 18.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
											<div class="map-pe-help map-st-help displayNone" id="site_features_minors_data_st_help">
												<p><?php echo esc_html( __( 'Tick this only if you know, or have reason to know, that you process personal data of minors.', 'MAP_txt' ) ); ?></p>
											</div>
										</div>
										<?php if( $map_st_locked ) : ?><span class="map-st-label map-st-label-out displayNone" id="site_features_minors_data_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_social_login]" value="false" id="site_features_social_login_no">

												<input
													type="checkbox"
													id="site_features_social_login"
													name="site_and_policy_settings[site_features_social_login]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_social_login'], true ); ?>
													/>

												<label for="site_features_social_login" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Social login', 'MAP_txt' ) ); ?></label>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Enable if the site allows sign-in or registration via social accounts.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>" data-map-st="brochure lead_generation">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_advertising]" value="false" id="site_features_advertising_no">

												<input
													type="checkbox"
													id="site_features_advertising"
													name="site_and_policy_settings[site_features_advertising]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_advertising'], true ); ?>
													/>

												<label for="site_features_advertising" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Advertising and marketing partners', 'MAP_txt' ) ); ?></label>
												<?php if( !$map_st_locked ) : ?><span class="map-st-label displayNone" id="site_features_advertising_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Enable if the site runs advertising and/or shares data with commercial or affiliate partners for marketing or advertising purposes.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
											<div class="map-pe-help map-st-help displayNone" id="site_features_advertising_st_help">
												<p><?php echo esc_html( __( 'Tick this if your site loads an advertising pixel, for example Meta or Google Ads, even when you sell nothing online.', 'MAP_txt' ) ); ?></p>
											</div>
										</div>
										<?php if( $map_st_locked ) : ?><span class="map-st-label map-st-label-out displayNone" id="site_features_advertising_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>" data-map-st="nonprofit membership">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[site_features_sensitive_data]" value="false" id="site_features_sensitive_data_no">

												<input
													type="checkbox"
													id="site_features_sensitive_data"
													name="site_and_policy_settings[site_features_sensitive_data]"
													value="true"
													<?php checked( $site_and_policy_settings['site_features_sensitive_data'], true ); ?>
													/>

												<label for="site_features_sensitive_data" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Processing of special categories of personal data', 'MAP_txt' ) ); ?></label>
												<?php if( !$map_st_locked ) : ?><span class="map-st-label displayNone" id="site_features_sensitive_data_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Collection and processing of special categories of personal data.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
											<div class="map-pe-help map-st-help displayNone" id="site_features_sensitive_data_st_help">
												<p><?php echo esc_html( __( 'Membership of an association, a cause or a faith group can reveal special categories of personal data.', 'MAP_txt' ) ); ?></p>
											</div>
										</div>
										<?php if( $map_st_locked ) : ?><span class="map-st-label map-st-label-out displayNone" id="site_features_sensitive_data_st"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?>
										<div class="mt-2">
											<p>
												<a href="#" class="map-sensitive-data-toggle"><?php echo wp_kses_post( __( 'What are the special categories of personal data?', 'MAP_txt' ) ); ?></a>
											</p>
												<ul class="map-sensitive-data-examples mt-2 map-hidden">
													<li><strong><?php echo wp_kses_post( __( 'Health data', 'MAP_txt' ) ); ?></strong> <?php echo wp_kses_post( __( '(e.g., diagnoses, medical conditions, treatments and medications, test results/reports, disability)', 'MAP_txt' ) ); ?></li>
													<li><strong><?php echo wp_kses_post( __( 'Political opinions', 'MAP_txt' ) ); ?></strong> <?php echo wp_kses_post( __( '(e.g., membership, support or donations to parties/movements)', 'MAP_txt' ) ); ?></li>
													<li><strong><?php echo wp_kses_post( __( 'Religious or philosophical beliefs', 'MAP_txt' ) ); ?></strong> <?php echo wp_kses_post( __( '(e.g., membership in a religious denomination or ethical belief organization)', 'MAP_txt' ) ); ?></li>
													<li><strong><?php echo wp_kses_post( __( 'Racial or ethnic origin', 'MAP_txt' ) ); ?></strong> <?php echo wp_kses_post( __( '(e.g., stated ethnicity or racial background)', 'MAP_txt' ) ); ?></li>
													<li><strong><?php echo wp_kses_post( __( 'Biometric data processed for the purpose of unique identification', 'MAP_txt' ) ); ?></strong> <?php echo wp_kses_post( __( '(e.g., fingerprints, facial recognition templates, iris/retina scans, voice templates)', 'MAP_txt' ) ); ?></li>
													<li><strong><?php echo wp_kses_post( __( 'Genetic data', 'MAP_txt' ) ); ?></strong> <?php echo wp_kses_post( __( '(e.g., DNA profiles, results of genetic testing)', 'MAP_txt' ) ); ?></li>
													<li><strong><?php echo wp_kses_post( __( 'Sex life or sexual orientation', 'MAP_txt' ) ); ?></strong> <?php echo wp_kses_post( __( '(e.g., information on relationships or practices, self-declared orientation, memberships revealing orientation)', 'MAP_txt' ) ); ?></li>
													<li><strong><?php echo wp_kses_post( __( 'Trade union membership', 'MAP_txt' ) ); ?></strong> <?php echo wp_kses_post( __( '(e.g., union enrollment, payroll dues/withholdings)', 'MAP_txt' ) ); ?></li>
												</ul>
										</div>
									</div>
								</div>

							</div>
							<div class="col-md-4">

								<div class="card-group">
									<div class="card rounded-3 p-0 pb-5 m-0 mx-1">
										<div class="card-header bg-transparent">

											<h5 class="pt-2">

												<?php echo wp_kses_post( __( 'What should be included under "Site Features"?', 'MAP_txt' ) ); ?>

											</h5>
										</div>

										<div class="card-body">

											<p>
												<?php echo wp_kses_post( __( 'For transparency to users, you should disclose what is actually active (contact forms, newsletters, payments, members-only area, reviews, social media integrations, analytics/marketing). ', 'MAP_txt' ) ); ?><br>
												<?php echo wp_kses_post( __( 'This allows the policies to be tailored, explaining to your users what data you collect and why. ', 'MAP_txt' ) ); ?><br>
												<?php echo wp_kses_post( __( 'Select only the features that are actually active.', 'MAP_txt' ) ); ?><br>
												<?php echo wp_kses_post( __( 'Also include features completed on an external platform that processes data on your behalf, for example a hosted checkout or a booking portal.', 'MAP_txt' ) ); ?>
											</p>

										</div>

										<?php map_render_help_fox( 'policy_assistant', 'site-features' ); ?>

									</div>

								</div>

							</div>

						</div>
					</div>
					<!-- Step 5: Data Sharing -->
					<div class="wizard-step" id="step-5" data-map-pa="<?php echo esc_attr( $map_pe_pa ? '1' : '0' ); ?>" data-map-adv="<?php echo esc_attr( ( function_exists( 'map_call_advanced_optout_available' ) && map_call_advanced_optout_available() ) ? '1' : '0' ); ?>" data-map-gated="<?php echo esc_attr( wp_json_encode( MyAgilePrivacyRegulationHelper::MAP_US_GATED_ANSWERS ) ); ?>" data-map-uoom="<?php echo esc_attr( wp_json_encode( MyAgilePrivacyRegulationHelper::getUsUoomRegulations() ) ); ?>" data-map-optout-set="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getCcpaOptoutSignature() ); ?>">
						<div class="row">
							<div class="col-12">
								<h3><?php echo wp_kses_post( __( 'Data Sharing', 'MAP_txt' ) ); ?></h3>
								<p class="text-muted"><?php echo wp_kses_post( __( 'Information about data sharing with third parties.', 'MAP_txt' ) ); ?></p>
							</div>
						</div>
						<div class="row mb-3">


							<div class="col-md-8">
								<section class="map-usq-section" id="map_usq_s1" aria-labelledby="map_usq_s1_title">
								<h4 class="map-usq-title" id="map_usq_s1_title"><?php echo esc_html( __( 'Suppliers in other countries', 'MAP_txt' ) ); ?></h4>
								<?php if( $map_pe_pa ) : ?>
								<p class="map-usq-intro"><?php echo esc_html( __( 'Your Personal Data Policy lists the countries your data goes to.', 'MAP_txt' ) ); ?></p>
								<?php endif; ?>
								<div class="row mb-3">
									<div class="col-md-3">
										<label class="form-label">
											<?php echo wp_kses_post( __( 'In your business, do you use suppliers located outside the EU, Switzerland or other countries recognized as adequate?', 'MAP_txt' ) ); ?>
										</label>
									</div>

									<div class="col-md-9">

										<span class="translate-lower-middle-y badge rounded-pill forbiddenWarning bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
											<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
										</span>

										<div class="styled_radio d-inline-flex <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4">

												<input type="hidden" name="site_and_policy_settings[outside_adequate_suppliers]" value="false" id="outside_adequate_suppliers_no">

												<input
													type="checkbox"
													id="outside_adequate_suppliers"
													name="site_and_policy_settings[outside_adequate_suppliers]"
													class="hideShowInput"
													data-hide-show-ref="map_outside_adequate_countries_wrapper"
													value="true"
													<?php checked( $site_and_policy_settings['outside_adequate_suppliers'], true ); ?>
													/>

												<label for="outside_adequate_suppliers" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes, I use suppliers outside EU / Switzerland / adequate countries', 'MAP_txt' ) ); ?></label>
											</div>
										</div>
										<div class="map_outside_adequate_countries_wrapper mt-3 displayNone">
											<label class="form-label">
												<?php echo wp_kses_post( __( 'Select countries', 'MAP_txt' ) ); ?> <span class="">(*)</span>
											</label>

											<div class="row">

												<?php

													$columns = 4;
													$colClass = 'col-md-3';
													$total = ( isset( $available_countries['not_adequate'] ) ) ? count( $available_countries['not_adequate'] ) : 0;
													$currentCol = -1;
													$idx = 0;

													if( isset( $available_countries['not_adequate'] ) )
													{
														foreach( $available_countries['not_adequate'] as $country_key => $country_item )
														{
															if( !is_scalar( $country_item ) )
															{
																continue;
															}

															// Compute which column the i-th item belongs to (balanced chunks)
															$colIdx = ( $total > 0 ) ? (int) floor( $idx * $columns / $total ) : 0;

															// When the target column changes, close the previous div and open a new column
															if( $colIdx !== $currentCol )
															{
																if( $currentCol !== -1 )
																{
																	echo "  </div>" . PHP_EOL;
																}

																echo "  <div class=\"$colClass\">" . PHP_EOL;

																$currentCol = $colIdx;
															}

															?>

															<div class="styled_radio d-flex">
																<div class="round d-flex me-4">

																	<input type="hidden" name="site_and_policy_settings[outside_country_<?php echo esc_attr( $country_key );?>]" value="false" id="<?php echo esc_attr( $country_key );?>_no">

																	<input
																		type="checkbox"
																		id="outside_country_<?php echo esc_attr( $country_key );?>"
																		name="site_and_policy_settings[outside_country_<?php echo esc_attr( $country_key );?>]"
																		value="true"
																		data-checkbox-group="map_outside_adequate_countries_wrapper"
																		<?php

																			$this_key = 'outside_country_' . $country_key;
																			checked( isset( $site_and_policy_settings[$this_key] ) ? $site_and_policy_settings[$this_key] : false, true );
																		?>
																		/>


																	<label for="outside_country_<?php echo esc_attr( $country_key );?>" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( $country_item ); ?></label>
																</div>
															</div>


															<?php

															$idx++;

														}
													}


													if($currentCol !== -1)
													{
														 echo "  </div>" . PHP_EOL;
													}

												?>

											</div>

										</div>
									</div>
								</div>

								</section>

								<p class="screen-reader-text" id="map_usq_live" role="status" aria-live="polite"></p>

								<section class="map-usq-section displayNone" id="map_usq_s2" aria-labelledby="map_usq_s2_title">
									<h4 class="map-usq-title" id="map_usq_s2_title"><?php echo esc_html( __( 'Sale, advertising and automated decisions', 'MAP_txt' ) ); ?></h4>
									<p class="map-usq-note" id="map_usq_disclaimer"><?php echo esc_html( __( 'The Policy Assistant generates the texts from your answers and does not replace the advice of a privacy expert. The laws you select may also require operational procedures beyond the banner and the policies.', 'MAP_txt' ) ); ?></p>
									<p class="map-usq-intro"><?php echo esc_html( __( 'Depending on the laws you selected, your answers decide what your Personal Data Policy says about these uses and which opt-out links the plugin provides.', 'MAP_txt' ) ); ?></p>

									<div id="map_usq_sells_row">
										<?php $map_usq_q = array( 'ccpa_sells', __( 'Do you sell, disclose or make people\'s data available to another company in exchange for money or something else of value, or have you done so in the past 12 months? This can include a tool on the site that receives the data and uses it for its own purposes.', 'MAP_txt' ), __( 'Depending on the applicable law, a disclosure may not be treated as a sale when it is made to a qualifying service provider or processor acting only on your behalf under the required contract, when the person intentionally directs the disclosure, or as part of a qualifying corporate transaction. Transfers to affiliates are not excluded under every law.', 'MAP_txt' ), '', 'ecommerce lead_generation publisher', __( 'Advertising and affiliate marketing tools often give visitors\' data to another company in exchange for a service.', 'MAP_txt' ) ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
									</div>

									<div id="map_usq_ads_gate_row">
										<?php $map_usq_q = array( 'us_ads_gate', __( 'Do you, or any service you use, currently use visitors’ or customers’ data for advertising on this site or elsewhere? If California applies, also answer “Yes” if you did so at any time during the past 12 months. Examples include pixels or tags, customer-list uploads, APIs, and server-side integrations.', 'MAP_txt' ), '', '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										<p class="map-usq-warn displayNone" id="map_usq_ads_mismatch"><?php /* translators: %s: label of a site feature in step 4 */ echo esc_html( sprintf( __( 'In step 4 you selected “%s”. This may not match your answer above; review both answers.', 'MAP_txt' ), __( 'Advertising and marketing partners', 'MAP_txt' ) ) ); ?></p>
									</div>

									<div class="displayNone" id="map_usq_ads_details">
										<div class="displayNone" id="map_usq_shares_row">
											<?php $map_usq_q = array( 'ccpa_shares', __( 'Do any of these tools currently send or make visitors’ data available to another business or third party for advertising based on activity across other businesses or distinctly branded websites, apps, or services? Also answer “Yes” if any tool or integration you used during the past 12 months did so.', 'MAP_txt' ), __( 'Sharing means making personal information available to a third party for advertising targeted on the consumer\'s activity across other businesses or distinctly branded websites, apps or services, even if no money or other valuable consideration is exchanged. The CCPA calls it sharing for cross-context behavioral advertising.', 'MAP_txt' ), '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										</div>
										<div class="displayNone" id="map_usq_ads_row">
											<?php $map_usq_q = array( 'us_targeted_ads', __( 'Do you show, or have shown on your behalf, ads selected based on a person\'s activity over time across unaffiliated sites or apps?', 'MAP_txt' ), '', '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										</div>
									</div>

									<p class="map-usq-warn displayNone" id="map_usq_sale_purpose"><?php echo esc_html( __( 'Your policy states that personal information is sold or shared for targeted advertising and site traffic statistics. Check that this is the case for the tools on your site.', 'MAP_txt' ) ); ?></p>

									<div class="displayNone" id="map_usq_minors_row">
										<?php $map_usq_q = array( 'ccpa_minors16', __( 'Do you sell or share data of people you know are under 16?', 'MAP_txt' ), __( 'This also applies if you willfully disregard a person\'s age: under the CCPA, that counts as knowing it (Section 1798.120(c) of the California Civil Code).', 'MAP_txt' ), 'minors' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										<p class="map-usq-warn displayNone" id="map_usq_minors_note"><?php echo esc_html( __( 'Before selling or sharing data of consumers under 16, obtain their opt-in consent; under 13, their parent\'s.', 'MAP_txt' ) ); ?></p>
									</div>

									<p class="map-usq-warn displayNone" id="map_usq_de_minors"><?php echo esc_html( __( 'Under the Delaware law, if you know or willfully disregard that a consumer is 13 to 17, obtain their consent before using their data for targeted advertising, sale or profiling with significant effects; under 13, you need a parent\'s consent.', 'MAP_txt' ) ); ?></p>

									<fieldset class="map-usq-qo displayNone" id="map_usq_inferences_row" aria-labelledby="map_usq_inferences_legend">
										<legend class="map-usq-legend"><span id="map_usq_inferences_legend"><?php echo esc_html( __( 'Do you use other data to derive information or build profiles about visitors, such as their interests, preferences, characteristics or likely behavior?', 'MAP_txt' ) ); ?></span></legend>
										<div class="styled_radio">
											<div class="round d-flex align-items-center">
												<input type="hidden" name="site_and_policy_settings[site_features_ccpa_inferences]" value="false" id="site_features_ccpa_inferences_no">
												<input type="checkbox" id="site_features_ccpa_inferences" name="site_and_policy_settings[site_features_ccpa_inferences]" value="true" aria-describedby="site_features_ccpa_inferences_help" <?php checked( isset( $site_and_policy_settings['site_features_ccpa_inferences'] ) ? $site_and_policy_settings['site_features_ccpa_inferences'] : false, true ); ?> />
												<label for="site_features_ccpa_inferences" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( __( 'Profiles of visitors\' interests (for example, "interested in sports"), which the law calls "inferences"', 'MAP_txt' ) ); ?></label>
											</div>
										</div>
										<p class="map-usq-help map-usq-opt-help" id="site_features_ccpa_inferences_help"><?php echo esc_html( __( 'Tick this if you or your advertising partners build a profile of visitors\' interests from their data. It is already ticked if you answered “Yes” to the question on advertising based on activity across different sites or apps.', 'MAP_txt' ) ); ?></p>
									</fieldset>

									<div class="displayNone" id="map_usq_inf_sold_row">
										<?php $map_usq_q = array( 'ccpa_inferences_sold', __( 'Do you also sell or share the profiles of visitors\' interests (“inferences”)?', 'MAP_txt' ), '', '', '', '', false, __( 'Answer “Yes” if you give these profiles to other businesses, or make them available to them, in exchange for something of value or for advertising based on activity across different sites or apps.', 'MAP_txt' ) ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
									</div>

									<div class="map-usq-note displayNone" id="map_usq_cats_row">
										<p id="map_usq_cats_text"><?php echo esc_html( __( 'Your Personal Data Policy will list the categories of data that match your answers in step 4 and on this page. To change them, edit those answers.', 'MAP_txt' ) ); ?></p>
										<button type="button" class="btn btn-outline-secondary btn-sm" id="map_usq_go_step4" aria-describedby="map_usq_cats_text"><?php echo esc_html( __( 'Go to step 4', 'MAP_txt' ) ); ?></button>
									</div>

									<div class="displayNone" id="map_usq_prof_row">
										<?php $map_usq_q = array( 'us_profiling', __( 'Do you use an automated system to make, or materially support, decisions about a person in matters such as loans, housing, insurance, education, employment, criminal justice, health care or access to essential goods or services?', 'MAP_txt' ), '', '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										<p class="map-usq-warn displayNone" id="map_usq_admt_warn"><?php echo esc_html( __( 'From January 1, 2027, under the CCPA, if you use automated decisionmaking technology to make significant decisions about California consumers, you must give them a notice before that use. Unless an exception applies, you must offer at least two ways to opt out, including the online form linked from that notice, which your Personal Data Policy refers to; your Personal Data Policy also commits you to accepting opt-out requests at the contact details it gives. You must verify the requester\'s identity for requests to access information about that use, and you must not require it for opt-out requests.', 'MAP_txt' ) ); ?></p>

										<div class="map-usq-field displayNone" id="map_usq_admt_form_row">
											<label for="ccpa_admt_form_url" class="map-usq-label"><?php echo esc_html( __( 'Address of the page or form where people can opt out of the use of automated decisionmaking technology', 'MAP_txt' ) ); ?></label>
											<input type="text" inputmode="url" id="ccpa_admt_form_url" name="site_and_policy_settings[ccpa_admt_form_url]" class="form-control" value="<?php echo esc_attr( ( isset( $site_and_policy_settings['ccpa_admt_form_url'] ) && is_string( $site_and_policy_settings['ccpa_admt_form_url'] ) ) ? $site_and_policy_settings['ccpa_admt_form_url'] : '' ); ?>" aria-describedby="ccpa_admt_form_url_help" />
											<p class="map-usq-error displayNone" id="map_usq_admt_form_invalid"><?php echo esc_html( __( 'This is not a valid web address and will not be saved. Enter the address of a web page, for example https://www.example.com/privacy-requests.', 'MAP_txt' ) ); ?></p>
											<p class="map-usq-help" id="ccpa_admt_form_url_help"><?php echo esc_html( __( 'Your Personal Data Policy will link to this address, because California law requires it to include links to any online request form or portal you offer. Enter the address of the form linked from the notice you give before using this technology, or of the page where people fill it in. Do not enter the address of your Personal Data Policy.', 'MAP_txt' ) ); ?></p>
										</div>
									</div>
								</section>

								<section class="map-usq-section displayNone" id="map_usq_sensitive" aria-labelledby="map_usq_sensitive_title">
									<h4 class="map-usq-title" id="map_usq_sensitive_title"><?php echo esc_html( __( 'Sensitive data', 'MAP_txt' ) ); ?></h4>
									<p class="map-usq-intro"><?php echo esc_html( __( 'Your answers decide whether and how your Personal Data Policy describes data such as health information, religious beliefs or precise geolocation.', 'MAP_txt' ) ); ?></p>

									<?php $map_usq_q = array( 'us_sensitive', __( 'Does the site, or a service you use on it, process sensitive data, such as health information, religious beliefs or precise geolocation, even if you derive it from other data, such as purchases?', 'MAP_txt' ), '', '', 'nonprofit membership saas' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>

									<div class="displayNone" id="map_usq_sens_yes">
										<fieldset class="map-usq-qc" aria-labelledby="map_usq_sens_cats_legend" aria-describedby="map_usq_sens_cats_help">
											<legend class="map-usq-legend"><span id="map_usq_sens_cats_legend"><?php echo esc_html( __( 'Select all that apply.', 'MAP_txt' ) ); ?></span></legend>
											<p class="map-usq-help" id="map_usq_sens_cats_help"><?php echo esc_html( __( 'Use the help text where shown: some categories apply only when the data is used or analyzed in a specified way.', 'MAP_txt' ) ); ?></p>
											<?php foreach( array(
												array( 'site_features_us_sens_c1', __( 'Racial or ethnic origin', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c2', __( 'Religious or philosophical beliefs', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c3', __( 'Health: a mental or physical health condition or diagnosis, medical history, pregnancy, or medical treatment', 'MAP_txt' ), __( 'Select this when you collect, analyze, infer, or otherwise process information about a person’s physical or mental health, including conditions, diagnoses, treatment, pregnancy, symptoms, or health-related measurements. Under some state laws, this may also include data identifying someone seeking health care or data used to infer health status.', 'MAP_txt' ) ),
												array( 'site_features_us_sens_c4', __( 'Sex life, sexual orientation or sexuality', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c5', __( 'Citizenship or immigration status', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c6', __( 'Genetic data, including genetic data used to identify a person', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c7', __( 'Biometric data, including biometric data used to identify or authenticate a person', 'MAP_txt' ), __( 'Select this when biometric information, such as a faceprint, fingerprint, iris scan, or voiceprint, is processed to uniquely identify a person. Images, recordings, or physical measurements not used for identification may be treated differently under some state laws.', 'MAP_txt' ) ),
												array( 'site_features_us_sens_c8', __( 'Precise geolocation', 'MAP_txt' ), __( 'Select this when technology identifies or can identify a person’s or device’s present or past location within a small geographic area. The distance threshold and specific exclusions vary under some state laws.', 'MAP_txt' ) ),
												array( 'site_features_us_sens_c9', __( 'Social Security, driver\'s license, state ID card or passport number', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c10', __( 'Account log-in, or financial account, debit or credit card number, together with the code or password that gives access to the account', 'MAP_txt' ), __( 'Select this when you hold an account login or a financial, debit-card, or credit-card number together with a password, security or access code, or other credential that permits access to the account. A number or username by itself may be treated differently under some state laws.', 'MAP_txt' ) ),
												array( 'site_features_us_sens_c11', __( 'Union membership', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c12', __( 'Contents of mail, email or text messages, when your website is not the intended recipient', 'MAP_txt' ), __( 'Select this when you access or process the contents of a person’s mail, email, or messages and your business is not the intended recipient. Metadata and messages sent directly to your business may be treated differently under some state laws.', 'MAP_txt' ) ),
												array( 'site_features_us_sens_c13', __( 'Consumer health data', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c14', __( 'Status as a victim of crime', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c15', __( 'National origin', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c16', __( 'Status as transgender or nonbinary', 'MAP_txt' ), '' ),
												array( 'site_features_us_sens_c17', __( 'Neural data', 'MAP_txt' ), __( 'Select this when information is generated by measuring the activity of a person’s central or peripheral nervous system and is not inferred from non-neural information. Under some state laws, whether it is treated as sensitive also depends on whether it is used or intended for identification.', 'MAP_txt' ) ),
											) as $map_usq_opt ) : ?>
											<?php include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_option.php'; ?>
											<?php endforeach; ?>
										</fieldset>
									</div>

									<fieldset class="map-usq-qc" id="map_usq_sens_child" aria-labelledby="map_usq_sens_child_legend">
										<legend class="map-usq-legend"><span id="map_usq_sens_child_legend"><?php echo esc_html( __( 'Do you know, or have reason to know, that you process personal data of users in any of these age groups?', 'MAP_txt' ) ); ?></span></legend>
										<?php foreach( array(
											array( 'site_features_us_child_u13', __( 'Under 13', 'MAP_txt' ), __( 'Also select this when parents or guardians enter data about children under 13, or when part of your site is directed to children under 13. Under several U.S. state laws, personal data collected from a child you know to be under 13 is sensitive data; for California, so is the personal information of consumers you know to be under 16, or whose age you willfully disregard.', 'MAP_txt' ) ),
											array( 'site_features_us_child_13_15', __( '13 to 15', 'MAP_txt' ), __( 'Also select this when parents or guardians enter data about minors aged 13 to 15. For California, sensitive data also includes the personal information of consumers you know to be under 16, or whose age you willfully disregard.', 'MAP_txt' ) ),
											array( 'site_features_us_child_16_17', __( '16 to 17', 'MAP_txt' ), '' ),
											array( 'site_features_us_child_not_known', __( 'I do not know, and have no reason to know, that I process personal data of users in any of these age groups.', 'MAP_txt' ), '' ),
										) as $map_usq_opt ) : ?>
										<?php include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_option.php'; ?>
										<?php endforeach; ?>
									</fieldset>

									<?php
										$map_kids_value = ( isset( $site_and_policy_settings['us_minors_source'] ) && is_string( $site_and_policy_settings['us_minors_source'] ) ) ? $site_and_policy_settings['us_minors_source'] : '';
										$map_kids_u13 = rtrim( __( 'Under 13', 'MAP_txt' ), '.' );
										$map_kids_none = rtrim( __( 'Neither of these', 'MAP_txt' ), '.' );
										/* translators: %1$s: label of an age group, such as "Under 13"; %2$s: label of an answer, such as "Neither of these" */
										$map_kids_removed = sprintf( __( 'You selected “%1$s”, so the answer “%2$s” has been removed: choose one of the other two answers.', 'MAP_txt' ), $map_kids_u13, $map_kids_none );
									?>
									<div class="displayNone" id="map_usq_kids_row">
										<fieldset class="map-usq-qo" role="radiogroup" id="us_minors_source_group" aria-labelledby="us_minors_source_legend" aria-required="false" data-map-removed="<?php echo esc_attr( $map_kids_removed ); ?>">
											<legend class="map-usq-legend"><span id="us_minors_source_legend"><?php echo esc_html( __( 'Which of these describes how your site handles data of children under 13?', 'MAP_txt' ) ); ?></span></legend>
											<input type="hidden" name="site_and_policy_settings[us_minors_source]" value="" id="us_minors_source_empty">
											<?php foreach( array(
												array( 'by_parent', __( 'Only parents or guardians enter their children\'s data; children do not use the site and do not send text, audio, photos or videos.', 'MAP_txt' ) ),
												array( 'directed', __( 'Part of the site is directed to children under 13, or you know that children under 13 use the site directly, for example by sending data, audio, photos or videos.', 'MAP_txt' ) ),
												array( 'none', __( 'Neither of these', 'MAP_txt' ) ),
											) as $map_kids_opt ) : ?>
											<div class="styled_radio map-usq-opt" id="<?php echo esc_attr( 'us_minors_source_' . $map_kids_opt[0] . '_row' ); ?>">
												<div class="round d-flex align-items-center">
													<input type="radio" id="<?php echo esc_attr( 'us_minors_source_' . $map_kids_opt[0] ); ?>" name="site_and_policy_settings[us_minors_source]" value="<?php echo esc_attr( $map_kids_opt[0] ); ?>" <?php checked( $map_kids_value, $map_kids_opt[0] ); ?> />
													<label for="<?php echo esc_attr( 'us_minors_source_' . $map_kids_opt[0] ); ?>" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo esc_html( $map_kids_opt[1] ); ?></label>
												</div>
											</div>
											<?php endforeach; ?>
										</fieldset>
										<p class="map-usq-warn displayNone" id="map_usq_kids_a8"><?php echo esc_html( __( 'The notice dedicated to children\'s data, the link on the home page and next to the forms, and the direct notice to parents must be prepared by you.', 'MAP_txt' ) ); ?></p>
									</div>

									<div class="displayNone" id="map_usq_beyond_row">
										<?php $map_usq_q = array( 'ccpa_sensitive_beyond', __( 'Do you use or disclose sensitive data for purposes that require you to offer people the right to limit that use or disclosure, for example for personalized advertising or advertising based on what people do on sites, apps or services of other companies or brands, or to infer characteristics for a purpose that is not in the list of exceptions?', 'MAP_txt' ), __( 'For California, sensitive data also includes the personal information of consumers you know to be under 16, or whose age you willfully disregard: take this into account when you answer.', 'MAP_txt' ) . ' ' . __( 'The purposes for which the right to limit does not apply are listed in Section 7027(m) of the CCPA regulations: providing the goods or services the consumer expects; preventing, detecting and investigating security incidents; resisting malicious, deceptive, fraudulent or illegal actions; ensuring the physical safety of people; short-term, transient use, such as non-personalized advertising shown during the visit; services performed on your behalf, such as account management, order fulfillment and payments; verifying or maintaining the quality or safety of a service or device; processing that is not meant to infer characteristics about the consumer. If you also use it for other purposes, for example to build profiles, answer Yes.', 'MAP_txt' ) . ' ' . __( 'The CCPA calls this “sensitive personal information”.', 'MAP_txt' ), 'denial' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
									</div>

									<div class="displayNone" id="map_usq_tdpsa">
										<?php $map_usq_q = array( 'tdpsa_sells_sensitive', __( 'Do you sell sensitive data?', 'MAP_txt' ), $map_usx_t['R4'], 'denial' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										<div class="displayNone" id="map_usq_bio_row">
											<?php $map_usq_q = array( 'tdpsa_sells_biometric', __( 'Do you sell biometric data, such as fingerprints or facial recognition data?', 'MAP_txt' ), '', 'denial' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										</div>
										<div class="displayNone" id="map_usq_njmd_row">
											<?php $map_usq_q = array( 'njmd_sale_excluded', __( 'Do you exclude the sensitive data of New Jersey and Maryland residents from the sale?', 'MAP_txt' ), '', '', '', '', false, __( 'Answer “Yes” only if you never give the sensitive data of New Jersey and Maryland residents to anyone in exchange for money or anything else of value. Disclosing them to a processor acting on your behalf is not a sale.', 'MAP_txt' ) ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										</div>
										<p class="map-usq-warn displayNone" id="map_usq_sale_njmd"><?php echo esc_html( __( 'New Jersey and Maryland prohibit the sale of their residents\' sensitive data.', 'MAP_txt' ) ); ?></p>
										<p class="map-usq-warn displayNone" id="map_usq_sale_njmd_sell"><?php echo esc_html( __( 'New Jersey and Maryland prohibit the sale of their residents\' sensitive data: stop selling them, or ask your lawyer for advice.', 'MAP_txt' ) ); ?></p>
										<p class="map-usq-warn displayNone" id="map_usq_sale_fdbr"><?php echo esc_html( __( 'Florida requires this notice from every for-profit business that operates in the state and sells its residents\' sensitive data, regardless of size: the plugin adds it to your Personal Data Policy.', 'MAP_txt' ) ); ?></p>
										<div class="displayNone" id="map_usq_sale_consent">
											<p class="map-usq-warn"><?php echo esc_html( __( 'Texas, Nebraska and Florida prohibit even small businesses from selling sensitive data without the person\'s prior consent: collect it before the sale.', 'MAP_txt' ) ); ?></p>
											<details class="map-usq-howto">
												<summary><?php echo esc_html( __( 'How to collect consent', 'MAP_txt' ) ); ?></summary>
												<p><?php echo esc_html( __( 'For example, add a separate, unchecked checkbox to the form where the data is entered, such as “I agree that [business name] may sell my [type of sensitive data] to [categories of buyers]”, and keep a record of each consent.', 'MAP_txt' ) ); ?></p>
											</details>
										</div>
									</div>

									<div class="map-usq-note displayNone" id="map_usq_d7">
										<p id="map_usq_d7_text"><?php echo esc_html( __( 'Some U.S. state laws apply to this kind of processing regardless of the size of your business. Review the state cards in step 2.', 'MAP_txt' ) ); ?></p>
										<button type="button" class="btn btn-outline-secondary btn-sm" id="map_usq_go_step2" aria-describedby="map_usq_d7_text"><?php echo esc_html( __( 'Go to step 2', 'MAP_txt' ) ); ?></button>
									</div>

									<p class="map-usq-warn displayNone" id="map_usq_us_noblock_keep"><?php echo esc_html( __( 'In step 2 you have turned off “Keep preventive blocking for US visitors”. If the services on your site process sensitive data, or data of minors, turn it back on: some state laws require consent before processing, and Maryland prohibits the sale of sensitive data.', 'MAP_txt' ) ); ?></p>
									<p class="map-usq-warn displayNone" id="map_usq_us_noblock_force"><?php echo esc_html( __( 'In step 2 you have turned on “Force disable preventive blocking” for US visitors. If the services on your site process sensitive data, or data of minors, turn it off: some state laws require consent before processing, and Maryland prohibits the sale of sensitive data.', 'MAP_txt' ) ); ?></p>

									<div class="map-usq-note displayNone" id="map_usq_banner_recall">
										<p id="map_usq_banner_recall_text"><?php echo esc_html( __( 'U.S. visitors currently see no cookie banner on your site. You can apply preventive blocking to them too in step 2.', 'MAP_txt' ) ); ?></p>
										<button type="button" class="btn btn-outline-secondary btn-sm" id="map_usq_go_step2_banner" aria-describedby="map_usq_banner_recall_text"><?php echo esc_html( __( 'Go to step 2', 'MAP_txt' ) ); ?></button>
									</div>
								</section>
								<section class="map-usq-section displayNone" id="map_usq_s4" aria-labelledby="map_usq_s4_title">
									<h4 class="map-usq-title" id="map_usq_s4_title"><?php echo esc_html( __( 'Questions for specific U.S. states', 'MAP_txt' ) ); ?></h4>
									<p class="map-usq-intro"><?php echo esc_html( __( 'Here are the extra questions for some U.S. state laws you selected in step 2, or for your U.S. audience. The other questions on U.S. state laws are in the sections above.', 'MAP_txt' ) ); ?></p>

									<div class="displayNone" id="map_usq_content_row">
										<?php $map_usq_q = array( 'us_minors_content', __( 'Can registered users, including users under 18, post content or information on the site that other users can see?', 'MAP_txt' ), '', '', '', '', true ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										<p class="map-usq-warn displayNone" id="map_usq_content_a16"><?php echo esc_html( __( 'If the site is directed to minors, or you have actual knowledge that a minor is using it, California law requires that a registered user under 18 who resides in California be able to remove content or information they posted, or request and obtain its removal. Make sure the site provides this option and the required notices.', 'MAP_txt' ) ); ?></p>
									</div>

									<div class="displayNone" id="map_usq_reply_row">
										<?php $map_usq_opt = array( 'site_features_us_reply_45_days', __( 'I commit to answering requests from United States residents within 45 days of receipt.', 'MAP_txt' ), '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_option.php'; ?>
									</div>

								<div class="map-usq-sub displayNone" id="map_usq_cpa" data-map-cpa-policy="<?php echo esc_attr( $map_usq_cpa_policy_missing ? '1' : '0' ); ?>">
									<h5 class="map-usq-subtitle" id="map_usq_cpa_title"><?php echo esc_html( __( 'Colorado (CPA): consent after an opt-out', 'MAP_txt' ) ); ?></h5>
									<div class="displayNone" id="map_usq_cpa_name_row">
										<p class="map-usq-warn" id="map_usq_cpa_name_missing"><?php echo esc_html( __( 'Enter the legal name of the business or other controller responsible for the processing in step 3 (Identity): the consent request identifies that controller to the visitor.', 'MAP_txt' ) ); ?></p>
										<button type="button" class="btn btn-outline-secondary btn-sm mb-2" id="map_usq_cpa_go_step3"><?php echo esc_html( __( 'Go to step 3', 'MAP_txt' ) ); ?></button>
									</div>
									<p class="map-usq-warn displayNone" id="map_usq_cpa_policy_missing"><?php echo esc_html( __( 'Select a published page of this site as your Cookie Policy, in the Policies and Regulations tab of the Settings.', 'MAP_txt' ) ); ?></p>
								</div>

								<div class="map-usq-sub displayNone" id="map_usq_ctdpa">
									<h5 class="map-usq-subtitle" id="map_usq_ctdpa_title"><?php echo esc_html( __( 'Connecticut (CTDPA): training of large language models', 'MAP_txt' ) ); ?></h5>

									<?php $map_usq_q = array( 'ctdpa_llm_gate', __( 'Do you collect, use or sell people\'s data so that you or another company can train a large language model or a similar generative AI model?', 'MAP_txt' ), '', '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>

									<div class="displayNone" id="map_usq_ctdpa_details">
										<?php $map_usq_q = array( 'ctdpa_llm_collects', __( 'Do you collect personal data to train large AI language models (LLMs)?', 'MAP_txt' ), __( 'The Connecticut law refers to large language models (LLMs): large AI models designed to process and generate language, such as those behind chatbots. What counts is training a model, not simply using an AI service.', 'MAP_txt' ), '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										<?php $map_usq_q = array( 'ctdpa_llm_uses', __( 'Do you use personal data to train large AI language models (LLMs)?', 'MAP_txt' ), '', '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
										<?php $map_usq_q = array( 'ctdpa_llm_sells', __( 'Do you sell personal data to train large AI language models (LLMs)?', 'MAP_txt' ), __( 'Under the CTDPA, selling means exchanging personal data with a third party for money or other valuable consideration. Disclosing personal data to an AI provider that processes it only on your behalf, as a processor, is not a sale.', 'MAP_txt' ), '' ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>
									</div>
								</div>

								<div class="map-usq-sub displayNone" id="map_usq_req">
									<h5 class="map-usq-subtitle" id="map_usq_req_title"><?php echo esc_html( __( 'How people submit privacy requests', 'MAP_txt' ) ); ?></h5>

									<?php $map_usq_q = array( 'ccpa_online_only', __( 'Do you operate only online and have a direct relationship with the people you collect personal information from?', 'MAP_txt' ), '', '', '', '', false, __( 'Answer “No” if you also sell or provide services offline, for example in a store or by phone, or if you do not deal directly with the people you collect personal information from.', 'MAP_txt' ) ); include plugin_dir_path( __FILE__ ) . 'inc/inc.usq_yesno.php'; ?>

									<div class="map-usq-field" id="map_usq_req_url_row">
										<label for="ccpa_request_url" class="map-usq-label"><?php echo esc_html( __( 'Address of the page or form where people can submit their requests', 'MAP_txt' ) ); ?></label>
										<input type="text" inputmode="url" id="ccpa_request_url" name="site_and_policy_settings[ccpa_request_url]" class="form-control" value="<?php echo esc_attr( ( isset( $site_and_policy_settings['ccpa_request_url'] ) && is_string( $site_and_policy_settings['ccpa_request_url'] ) ) ? $site_and_policy_settings['ccpa_request_url'] : '' ); ?>" aria-describedby="ccpa_request_url_help" />
										<p class="map-usq-error displayNone" id="map_usq_req_url_invalid"><?php echo esc_html( __( 'This is not a valid web address and will not be saved. Enter the address of a web page, for example https://www.example.com/privacy-requests.', 'MAP_txt' ) ); ?></p>
										<p class="map-usq-help" id="ccpa_request_url_help"><?php echo esc_html( __( 'For example, a web form or an online portal where people can send their request. Do not enter the address of your Personal Data Policy.', 'MAP_txt' ) ); ?></p>
										<p class="map-usq-warn displayNone" id="map_usq_req_url_now"><?php echo esc_html( __( 'California law requires a way to submit requests to know, delete or correct personal information on your website. Enter the address of the page or form where people can submit them.', 'MAP_txt' ) ); ?></p>
										<p class="map-usq-warn displayNone" id="map_usq_req_url_online"><?php echo esc_html( __( 'From January 1, 2027, you need a way to submit privacy requests online, such as a web form or an online portal. Enter its address above.', 'MAP_txt' ) ); ?></p>
										<p class="map-usq-warn displayNone" id="map_usq_req_url_site"><?php echo esc_html( __( 'From January 1, 2027, you need a way to submit privacy requests online, such as a web form or an online portal, reachable from your website. Enter its address above.', 'MAP_txt' ) ); ?></p>
									</div>

									<div class="map-usq-field displayNone" id="map_usq_req_tel_row">
										<label for="ccpa_toll_free" class="map-usq-label"><?php echo esc_html( __( 'Toll-free telephone number for requests', 'MAP_txt' ) ); ?></label>
										<input type="tel" id="ccpa_toll_free" name="site_and_policy_settings[ccpa_toll_free]" class="form-control" value="<?php echo esc_attr( ( isset( $site_and_policy_settings['ccpa_toll_free'] ) && is_string( $site_and_policy_settings['ccpa_toll_free'] ) ) ? $site_and_policy_settings['ccpa_toll_free'] : '' ); ?>" aria-describedby="ccpa_toll_free_help" />
										<p class="map-usq-help" id="ccpa_toll_free_help"><?php echo esc_html( __( 'Enter it as people should dial it, in the format +1 800 XXX XXXX.', 'MAP_txt' ) ); ?></p>
										<p class="map-usq-warn displayNone" id="map_usq_req_tel_missing"><?php echo esc_html( __( 'Based on your answer, California law requires a toll-free telephone number for requests to know, delete or correct personal information. Enter a valid number above.', 'MAP_txt' ) ); ?></p>
									</div>
								</div>
								</section>

								<section class="map-usq-section displayNone" id="map_usq_tools" aria-labelledby="map_usq_tools_title">
									<h4 class="map-usq-title" id="map_usq_tools_title"><?php echo esc_html( __( 'Links for opt-out and limit requests', 'MAP_txt' ) ); ?></h4>
									<p class="map-usq-intro"><?php echo esc_html( __( 'Here you enable the links and tools people use to make these requests, such as opting out of the sale of their data.', 'MAP_txt' ) ); ?></p>
									<div class="<?php echo esc_attr( $map_usq_adv ? '' : 'displayNone' ); ?>" id="map_usq_tools_adv">
									<p class="map-usq-warn" id="map_usq_optout_scope"><?php echo esc_html( __( 'Apply opt-out and limit requests in all your systems, not only on this website.', 'MAP_txt' ) ); ?></p>
										<?php if( 'page' !== MyAgilePrivacy::get_ccpa_policy_target() ) : ?>
										<p class="map-usq-warn" id="map_usq_policy_page_note"><?php echo esc_html( __( 'The links need a published Personal Data Policy page.', 'MAP_txt' ) ); ?></p>
										<?php endif; ?>
									</div>
									<p class="map-usq-warn <?php echo esc_attr( $map_usq_adv ? 'displayNone' : '' ); ?>" id="map_usq_adv_off"><?php echo esc_html( MyAgilePrivacyAdmin::map_ccpa_tools_off_text() ); ?></p>
									<div class="styled_radio map-usq-confirm" id="map_usq_optout_confirm_row">
										<div class="round d-flex me-4 align-items-center">
											<input type="hidden" name="site_and_policy_settings[site_features_ccpa_optout_confirmed]" value="false" id="site_features_ccpa_optout_confirmed_no">
											<input type="hidden" name="map_usq_optout_tick" value="<?php echo esc_attr( MyAgilePrivacyRegulationHelper::getCcpaOptoutSignature() ); ?>" id="map_usq_optout_tick">
											<input type="checkbox" id="site_features_ccpa_optout_confirmed" name="site_and_policy_settings[site_features_ccpa_optout_confirmed]" value="true" aria-describedby="map_usq_optout_list" <?php checked( $MyAgilePrivacyRegulationHelper->isCcpaOptoutBoxChecked(), true ); ?> />
											<label for="site_features_ccpa_optout_confirmed" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( __( 'Enable the links and tools listed below, based on your answers', 'MAP_txt' ) ); ?></label>
										</div>
										<ul class="map-usq-optout-list" id="map_usq_optout_list">
											<li class="displayNone" id="map_usq_optout_item_dns"><?php echo esc_html( __( 'the “Do Not Sell or Share My Personal Information” link', 'MAP_txt' ) ); ?></li>
											<li class="displayNone" id="map_usq_optout_item_other"><?php echo esc_html( __( 'the “Other U.S. State Privacy Choices” link', 'MAP_txt' ) ); ?></li>
											<li class="displayNone" id="map_usq_optout_item_choices"><?php echo esc_html( __( 'the “Your Privacy Choices” link', 'MAP_txt' ) ); ?></li>
											<li class="displayNone" id="map_usq_optout_item_limit"><?php echo esc_html( __( 'the “Limit the Use of My Sensitive Personal Information” link', 'MAP_txt' ) ); ?></li>
											<li class="displayNone" id="map_usq_optout_item_gpc"><?php echo esc_html( __( 'the use of the Global Privacy Control (GPC) signal as an opt-out request in every area', 'MAP_txt' ) ); ?></li>
											<li><?php echo esc_html( __( 'the privacy settings tab', 'MAP_txt' ) ); ?></li>
											<li><?php echo esc_html( __( 'the buttons in the Personal Data Policy', 'MAP_txt' ) ); ?></li>
											<li><?php echo esc_html( __( 'the Opt-out Archive', 'MAP_txt' ) ); ?></li>
										</ul>
									</div>
									<p class="map-usq-warn displayNone" id="map_usq_optout_unconfirmed"><?php echo esc_html( __( 'Until you tick this box, these features stay off; provide another opt-out method.', 'MAP_txt' ) ); ?></p>
									<p class="map-usq-warn displayNone" id="map_usq_limit_manual"><?php echo esc_html( __( 'The "Limit the Use" link is available when you use sensitive personal information for other purposes and enable the tools above.', 'MAP_txt' ) ); ?></p>
									<p class="map-usq-warn displayNone" id="map_usq_ca_incomplete"><?php echo esc_html( __( 'Answer all the California questions: until then, these features stay off.', 'MAP_txt' ) ); ?></p>
									<div class="map-usq-note displayNone" id="map_usq_optout_menu">
										<p><?php /* translators: shown above the list of active U.S. state privacy link shortcodes; the shortcodes go in the site-wide header or footer, not on one page */ echo esc_html( __( 'Place these shortcodes in your site\'s header or footer, so the links appear on every page and are as visible as the other links next to them.', 'MAP_txt' ) ); ?></p>
										<ul>
											<?php foreach( MyAgilePrivacyAdmin::map_us_link_shortcodes() as $map_usq_menu_kind => $map_usq_menu_link ) : ?>
											<li class="displayNone" id="<?php echo esc_attr( 'map_usq_optout_menu_' . $map_usq_menu_kind ); ?>"><?php echo esc_html( $map_usq_menu_link[0] ); ?> <code><?php echo esc_html( $map_usq_menu_link[1] ); ?></code></li>
											<?php endforeach; ?>
										</ul>
									</div>
								</section>
							</div>

							<div class="col-md-4">

								<div class="card-group">
									<div class="card rounded-3 p-0 pb-5 m-0 mx-1">
										<div class="card-header bg-transparent">

											<h5 class="pt-2">

												<?php echo wp_kses_post( __( 'What does "Data sharing/transfers abroad" mean?', 'MAP_txt' ) ); ?>

											</h5>
										</div>

										<div class="card-body">

											<p>

												<?php echo wp_kses_post( __( 'A transfer occurs when personal data is disclosed or made accessible to a recipient outside the European Economic Area (EEA) or, under Swiss law, outside Switzerland: for example a hosting, CDN, help desk, analytics, email, CRM or advertising provider, or one of its subprocessors. A transfer to a country covered by an adequacy decision is still a transfer, but needs no further safeguards.', 'MAP_txt' ) ); ?><br>
												<?php echo wp_kses_post( __( 'Indicate whether data is transferred outside the EEA or, where Swiss law applies, disclosed abroad and, if so, specify the countries involved.', 'MAP_txt' ) ); ?>


											</p>
											<p>
												<a href="https://ec.europa.eu/info/law/law-topic/data-protection/international-dimension-data-protection/adequacy-decisions_en" target="blank"><?php echo wp_kses_post( __( 'List of countries deemed adequate.', 'MAP_txt' ) ); ?></a>
											</p>

											<p id="map_usq_transfer_mechanisms">
												<?php echo wp_kses_post( __( 'Each transfer must rely on one of the mechanisms provided by law, for example:', 'MAP_txt' ) ); ?><br>

												-<?php echo wp_kses_post( __( 'Adequacy decisions of the European Commission or of the Swiss Federal Council;', 'MAP_txt' ) ); ?><br>
												-<?php echo wp_kses_post( __( 'Standard Contractual Clauses approved by the European Commission;', 'MAP_txt' ) ); ?><br>
												-<?php echo wp_kses_post( __( 'The EU-U.S. or Swiss-U.S. Data Privacy Framework, when the recipient is certified;', 'MAP_txt' ) ); ?><br>
												-<?php echo wp_kses_post( __( 'Other instruments recognized under supranational or national law.', 'MAP_txt' ) ); ?>

											</p>

										</div>

										<?php map_render_help_fox( 'policy_assistant', 'data-sharing' ); ?>

									</div>

								</div>

							</div>

						</div>
					</div>
					<!-- Step 6: Protection Systems -->
					<div class="wizard-step" id="step-6">
						<div class="row">
							<div class="col-12">
								<h3><?php echo wp_kses_post( __( 'Protection Systems', 'MAP_txt' ) ); ?></h3>
								<p class="text-muted"><?php echo wp_kses_post( __( 'Check the protection systems in place', 'MAP_txt' ) ); ?></p>
							</div>
						</div>
						<div class="row mb-3">


							<div class="col-md-8">
								<div class="row mb-3">
									<div class="col-md-3">
										<label class="form-label"><?php echo wp_kses_post( __( 'Check the protection systems in place', 'MAP_txt' ) ); ?></label>
									</div>
									<div class="col-md-9">
										<div class="styled_radio">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[protection_system_https]" value="false" id="protection_system_https_no">

												<input
													type="checkbox"
													id="protection_system_https"
													name="site_and_policy_settings[protection_system_https]"
													value="true"
													<?php checked( $site_and_policy_settings['protection_system_https'], true ); ?>
													/>

												<label for="protection_system_https" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Communication encryption (https)', 'MAP_txt' ) ); ?></label>

												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Communications between your browser and the site are protected by HTTPS encryption, which prevents the interception or tampering of data exchanged while you browse.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>

										<span class="translate-middle-y badge rounded-pill forbiddenWarning bg-danger mt-3 <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
											<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
										</span>

										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[protection_system_log_control]" value="false" id="protection_system_log_control_no">

												<input
													type="checkbox"
													id="protection_system_log_control"
													name="site_and_policy_settings[protection_system_log_control]"
													value="true"
													<?php checked( $site_and_policy_settings['protection_system_log_control'], true ); ?>
													/>

												<label for="protection_system_log_control" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Log monitoring', 'MAP_txt' ) ); ?></label>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'The system logs and monitors access and activity to detect suspicious or unauthorized attempts and ensure data security.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[protection_system_backup]" value="false" id="protection_system_backup_no">

												<input
													type="checkbox"
													id="protection_system_backup"
													name="site_and_policy_settings[protection_system_backup]"
													value="true"
													<?php checked( $site_and_policy_settings['protection_system_backup'], true ); ?>
													/>

												<label for="protection_system_backup" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Periodic backups', 'MAP_txt' ) ); ?></label>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Data is regularly backed up and stored to protect it against accidental loss or technical incidents.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>

											</div>
										</div>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[protection_system_audit]" value="false" id="protection_system_audit_no">

												<input
													type="checkbox"
													id="protection_system_audit"
													name="site_and_policy_settings[protection_system_audit]"
													value="true"
													<?php checked( $site_and_policy_settings['protection_system_audit'], true ); ?>
													/>

												<label for="protection_system_audit" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Security audits and checks', 'MAP_txt' ) ); ?></label>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Regular security assessments and tests are conducted to identify and address potential system vulnerabilities.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>
										<div class="styled_radio <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
											<div class="round d-flex me-4 align-items-center">

												<input type="hidden" name="site_and_policy_settings[protection_system_access_limited]" value="false" id="protection_system_access_limited_no">

												<input
													type="checkbox"
													id="protection_system_access_limited"
													name="site_and_policy_settings[protection_system_access_limited]"
													value="true"
													<?php checked( $site_and_policy_settings['protection_system_access_limited'], true ); ?>
													/>

												<label for="protection_system_access_limited" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Restriction of data access to duly authorized subjects only', 'MAP_txt' ) ); ?></label>
												<button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( __( 'Tick this if access to the site\'s data is limited to those who need it. For example: admin area accessible only to the owner and the appointed web provider, personal accounts that are not shared, strong passwords, no unused accounts or accounts with more permissions than needed.', 'MAP_txt' ) ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button>
											</div>
										</div>
									</div>
								</div>
							</div>

							<div class="col-md-4">

								<div class="card-group">
									<div class="card rounded-3 p-0 pb-5 m-0 mx-1">
										<div class="card-header bg-transparent">

											<h5 class="pt-2">

												<?php echo wp_kses_post( __( 'What should be included under "Security Measures"?', 'MAP_txt' ) ); ?>

											</h5>
										</div>

										<div class="card-body">
											<p>
												<?php echo wp_kses_post( __( 'Clearly show your users the measures you have implemented to protect data.', 'MAP_txt' ) ); ?><br>
												<?php echo wp_kses_post( __( 'List only measures that are actually in place and maintained over time.', 'MAP_txt' ) ); ?>
											</p>
										</div>

										<?php map_render_help_fox( 'policy_assistant', 'protection-systems' ); ?>

									</div>

								</div>

							</div>

						</div>
					</div>
					<!-- Step 7: Completion -->
					<div class="wizard-step completion-step" id="step-7">
						
						<div class="row">
							<div class="col-12 text-center">
								<div class="mb-4 success-confirmation alert-success p-4">
									<i class="fa-regular fa-check-circle map-fs-4rem"></i>
									<h3><?php echo wp_kses_post( __( 'Policy Configuration Complete!', 'MAP_txt' ) ); ?></h3>
								</div>
								<p class="text-muted mb-4"><strong><?php echo wp_kses_post( __( 'Your Policies has been successfully configured and update based on your preferences.', 'MAP_txt' ) ); ?></strong></p>
							</div>
						</div>

						<div class="row my-4">
							<div class="col-md-6">
								<div class="whats-next">
									<h5><?php echo wp_kses_post( __( 'What happens next?', 'MAP_txt' ) ); ?></h5>
									<ul class="mb-0">
										<li class="mb-2"><i class="fa-solid fa-arrow-right text-primary me-2"></i> <?php echo wp_kses_post( __( 'Your Privacy Policies are already updated.', 'MAP_txt' ) ); ?></li>
										<li class="mb-2"><i class="fa-solid fa-arrow-right text-primary me-2"></i> <?php echo wp_kses_post( __( 'You can further customize settings in the main plugin panel.', 'MAP_txt' ) ); ?></li>
									</ul>
								</div>
							</div>

							<div class="col-md-6">
								<div class="whats-next">
									<h5 class="alt_bg"><?php echo wp_kses_post( __( 'What Steps Should I Take Now?', 'MAP_txt' ) ); ?></h5>
									<ul class="mb-4">
										<li class="mb-2"><i class="fa-solid fa-arrow-right text-primary me-2"></i> <?php echo wp_kses_post( __( 'First, create the Cookie Policy and Privacy Policy pages. Then insert the corresponding shortcode into each page.', 'MAP_txt' ) ); ?></li>
										<li class="mb-2"><i class="fa-solid fa-arrow-right text-primary me-2"></i> <?php echo wp_kses_post( __( 'If these pages don’t exist yet, create and publish them, then add the relevant shortcodes to the page content.', 'MAP_txt' ) ); ?></li>
										<li class="mb-2"><i class="fa-solid fa-arrow-right text-primary me-2"></i> <?php echo wp_kses_post( __( 'You can find the shortcodes on the page shown below.', 'MAP_txt' ) ); ?></li>
										<li class="mb-2"><i class="fa-solid fa-arrow-right text-primary me-2"></i> <?php echo wp_kses_post( __( 'Final step: Go to the link below to complete the association.', 'MAP_txt' ) ); ?></li>
									</ul>
									<div class="text-center">
										<a href="<?php echo esc_url( add_query_arg( array( 'post_type' => 'my-agile-privacy-c', 'page' => 'my-agile-privacy-c_settings' ), admin_url( 'edit.php' ) ) ); ?>#policies" class="button-agile me-3">
											<i class="fa-solid fa-cog"></i> <?php echo wp_kses_post( __( 'Go to Settings > Policy Tab', 'MAP_txt' ) ); ?>
										</a>
									</div>
								</div>
							</div>
						</div>
						
					</div>
				</div> <!-- /.wizard-steps -->
				<!-- Navigation Buttons -->
				<div class="wizard-navigation mt-4">
					<div class="row">
						<div class="col-6">
							<button type="button" class="button-agile-outline map-wizard-prev-btn displayNone" id="wizard-prev-btn">
								<i class="fa-solid fa-arrow-left"></i> <?php echo wp_kses_post( __( 'Previous', 'MAP_txt' ) ); ?>
							</button>
						</div>
						<div class="col-6 text-end">
							<span class="map_wait text-muted ms-2">
								<i class="fas fa-circle-notch fa-fw fa-spin"></i> <?php echo wp_kses_post( __( 'Saving in progress', 'MAP_txt' ) ); ?>...
							</span>

							<button type="button" class="button-agile map-wizard-next-btn-first-step displayNone" id="wizard-next-btn-first-step">
								<?php echo wp_kses_post( __( 'Save & Next', 'MAP_txt' ) ); ?> <i class="fa-solid fa-arrow-right"></i>
							</button>

							<button type="button" class="button-agile map-wizard-next-btn displayNone" id="wizard-next-btn">
								<?php echo wp_kses_post( __( 'Save & Next', 'MAP_txt' ) ); ?> <i class="fa-solid fa-arrow-right"></i>
							</button>

							<button type="submit" name="update_guided_wizard_form" class="button-agile map-wizard-finish-btn displayNone" id="wizard-finish-btn">
								<i class="fa-solid fa-check"></i> <?php echo wp_kses_post( __( 'Complete Configuration', 'MAP_txt' ) ); ?>
							</button>
						</div>
					</div>
				</div>
			</div> <!-- /.container-fluid -->
		</form>
	</div> <!-- consistent-box -->

<?php if( !empty( $map_pe_tabs ) ): ?>
<div class="modal fade map-pe-modal" id="map_pe_texts_modal" tabindex="-1" aria-labelledby="map_pe_texts_modal_title">
	<div class="modal-dialog modal-lg modal-dialog-scrollable">
		<div class="modal-content">
			<div class="modal-header">
				<h2 class="modal-title h5" id="map_pe_texts_modal_title"><?php echo esc_html( __( 'Texts for the sign-up form', 'MAP_txt' ) ); ?></h2>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo esc_attr( __( 'Close', 'MAP_txt' ) ); ?>"></button>
			</div>
			<div class="modal-body">
				<p><?php echo esc_html( __( 'Copy these checkboxes into the form people use to subscribe to the newsletter.', 'MAP_txt' ) ); ?></p>
				<p class="map-pe-lang-row">
					<?php if( count( $map_pe_tabs ) > 1 ): ?>
						<label for="map_pe_lang_select"><?php echo esc_html( __( 'Language of the texts:', 'MAP_txt' ) ); ?></label>
						<select id="map_pe_lang_select" class="map-pe-lang-select">
							<?php foreach( $map_pe_tabs as $map_pe_code => $map_pe_tab ): ?>
								<option value="<?php echo esc_attr( $map_pe_code ); ?>" <?php selected( $map_pe_code, $map_pe_current ); ?>><?php echo esc_html( $map_pe_tab['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else: ?>
						<?php echo esc_html( __( 'Language of the texts:', 'MAP_txt' ) ); ?> <strong><?php echo esc_html( $map_pe_tabs[ $map_pe_current ]['label'] ); ?></strong>
					<?php endif; ?>
					<?php echo esc_html( __( '(in every language you have the form in)', 'MAP_txt' ) ); ?>
				</p>

				<?php foreach( $map_pe_tabs as $map_pe_code => $map_pe_tab ): ?>
				<div class="map-pe-lang<?php echo ( $map_pe_code === $map_pe_current ) ? '' : ' displayNone'; ?>" data-map-pe-lang="<?php echo esc_attr( $map_pe_code ); ?>">
					<?php if( $map_pe_tab['fallback'] ): ?><p class="map-pe-fallback"><?php echo esc_html( __( 'These texts are not available in this language yet: the English version is shown.', 'MAP_txt' ) ); ?></p><?php endif; ?>
					<div class="map-pe-box">
						<div class="map-pe-box-head">
							<p class="map-pe-box-title" id="map_pe_title_newsletter_<?php echo esc_attr( $map_pe_code ); ?>"><?php echo esc_html( __( 'Checkbox 1 · Newsletter (required to subscribe)', 'MAP_txt' ) ); ?></p>
							<button type="button" class="button-agile-outline btn-sm map-pe-copy" aria-describedby="map_pe_title_newsletter_<?php echo esc_attr( $map_pe_code ); ?>" data-map-pe-copied="<?php echo esc_attr( __( 'Copied', 'MAP_txt' ) ); ?>"><?php echo esc_html( __( 'Copy', 'MAP_txt' ) ); ?></button>
						</div>
						<p class="map-pe-text" lang="<?php echo esc_attr( $map_pe_tab['lang'] ); ?>"><span aria-hidden="true">☐ </span><span class="map-pe-copy-src"><?php echo esc_html( $map_pe_tab['texts']['newsletter'] ); ?></span></p>
					</div>
					<div class="map-pe-box map-pe-if-track">
						<div class="map-pe-box-head">
							<p class="map-pe-box-title" id="map_pe_title_tracking_<?php echo esc_attr( $map_pe_code ); ?>"><?php /* translators: %s: short title of the tracking checkbox */ echo esc_html( sprintf( __( 'Checkbox 2 · %s', 'MAP_txt' ), $map_pe_tab['texts']['tracking_title'] ) ); ?></p>
							<button type="button" class="button-agile-outline btn-sm map-pe-copy" aria-describedby="map_pe_title_tracking_<?php echo esc_attr( $map_pe_code ); ?>" data-map-pe-copied="<?php echo esc_attr( __( 'Copied', 'MAP_txt' ) ); ?>"><?php echo esc_html( __( 'Copy', 'MAP_txt' ) ); ?></button>
						</div>
						<p class="map-pe-text" lang="<?php echo esc_attr( $map_pe_tab['lang'] ); ?>"><span aria-hidden="true">☐ </span><span class="map-pe-copy-src map-pe-if-noclicks"><?php echo esc_html( $map_pe_tab['texts']['tracking'] ); ?></span><span class="map-pe-copy-src map-pe-if-clicks displayNone"><?php echo esc_html( $map_pe_tab['texts']['tracking_clicks'] ); ?></span></p>
						<p class="map-pe-variant"><span class="map-pe-if-clicks displayNone"><?php echo esc_html( __( 'Version with opens and clicks (because you also turned on click tracking).', 'MAP_txt' ) ); ?></span><span class="map-pe-if-noclicks"><?php echo esc_html( __( 'Version with opens only.', 'MAP_txt' ) ); ?></span></p>
					</div>
				</div>
				<?php endforeach; ?>

				<p class="map-pe-note map-pe-if-notrack displayNone"><span class="map-pe-if-service-off"><?php echo esc_html( __( 'You have not indicated pixels in the newsletters: checkbox 1 is enough. Your emails must contain neither pixels nor tracked links, not even for overall statistics only: many platforms turn them on by themselves, so in the platform turn off open and click tracking, including in automated and transactional emails.', 'MAP_txt' ) ); ?></span><span class="map-pe-if-service-on displayNone"><?php echo esc_html( __( 'You have not indicated pixels in the newsletters: checkbox 1 is enough. Your emails must contain neither pixels nor tracked links, not even for overall statistics only: many platforms turn them on by themselves, so in the platform turn off open and click tracking, including in automated and transactional emails, except for the date-only pixel in service emails.', 'MAP_txt' ) ); ?></span></p>

				<p class="map-pe-note map-pe-if-service displayNone"><?php echo esc_html( __( 'Service emails: no checkbox in the form. The pixel goes only in the emails of your closed list, without promotional messages, and only the date of the last open is stored.', 'MAP_txt' ) ); ?></p>

				<div class="map-pe-doi">
					<p class="map-pe-req-title"><?php echo esc_html( __( 'Recommended in any case: double confirmation (double opt-in)', 'MAP_txt' ) ); ?></p>
					<p><?php echo esc_html( __( 'After sign-up, send an email with a confirmation link, without pixels, without promotional content and without tracked links other than the confirmation link. Activate the subscription, and any tracking, only when the person clicks the link. This way you know that the address really belongs to the person who signed up and you have stronger proof of consent. Also keep the date and time of the confirmation.', 'MAP_txt' ) ); ?></p>
				</div>

				<p class="map-pe-req-title"><?php echo esc_html( __( 'How to use them', 'MAP_txt' ) ); ?></p>
				<ul class="map-pe-list map-pe-if-track">
					<li><?php echo esc_html( __( 'Two separate checkboxes, none of them pre-checked. The tracking checkbox is optional: the subscription works even if it is not checked.', 'MAP_txt' ) ); ?></li>
					<li><?php echo esc_html( __( 'Put the link to the Personal Data Policy next to the checkboxes (point c for the newsletter, section 4 for tracking): it must be readable before subscribing.', 'MAP_txt' ) ); ?></li>
					<li><?php echo esc_html( __( 'Send pixels and tracked links only to those who checked the tracking checkbox; send communications to everyone else without pixels or tracked links.', 'MAP_txt' ) ); ?></li>
					<li><?php echo esc_html( __( 'In every email include a link to withdraw tracking only, without logging in or entering the address again.', 'MAP_txt' ) ); ?></li>
					<li><?php echo esc_html( __( 'Subscribers already on the list: do not track them until they give consent; ask for it with an email without pixels or tracked links.', 'MAP_txt' ) ); ?></li>
				</ul>
				<ul class="map-pe-list map-pe-if-single">
					<li><?php echo esc_html( __( 'Checkbox not pre-checked.', 'MAP_txt' ) ); ?></li>
					<li><?php echo esc_html( __( 'Put the link to the Personal Data Policy next to the checkbox (point c): it must be readable before subscribing.', 'MAP_txt' ) ); ?></li>
				</ul>

				<p class="map-pe-help-link"><?php map_render_helpdesk_link( 'contact_forms', __( 'How to make contact forms compliant', 'MAP_txt' ) ); ?></p>
				<p class="map-pe-copy-status" id="map_pe_copy_status" role="status" data-map-pe-copy-failed="<?php echo esc_attr( __( 'Copy failed: select the text and copy it manually.', 'MAP_txt' ) ); ?>"></p>
			</div>
			<div class="modal-footer">
				<button type="button" class="button-agile" data-bs-dismiss="modal"><?php echo esc_html( __( 'Close', 'MAP_txt' ) ); ?></button>
			</div>
		</div>
	</div>
</div>
<?php endif; ?>

<?php if( function_exists( 'map_geo_enabled' ) && map_geo_enabled() ) : ?>
<p id="dbip-attribution" class="text-muted small mt-2 displayNone"><?php echo wp_kses_post( __( 'Geolocation provided by <a href="https://db-ip.com" target="_blank" rel="noopener noreferrer">DB-IP.com</a> (CC BY 4.0).', 'MAP_txt' ) ); ?></p>
<?php endif; ?>

</div> <!-- /#my_agile_privacy_backend -->


