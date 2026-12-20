<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

$caller = 'genericOptionsWrapper';

$locale = MyAgilePrivacy::get_locale();

?>

<div class="row">
	<div class="col-sm-8">

		<?php include 'fields.consent_mode_tab.php'; ?>

		<?php include 'fields.microsoft_consent_mode_tab.php'; ?>

		<?php include 'fields.clarity_consent_mode_tab.php'; ?>

		<?php

			$display_iab = false;

			if( isset( $rconfig ) && isset( $rconfig['allow_iab'] ) && $rconfig['allow_iab'] == 1 )
			{
				$display_iab = true;
			}

		?>

		<span class="translate-middle-y badge rounded-pill forbiddenWarningIAB bg-danger  <?php if( $display_iab ){echo 'd-none';} ?>">
			<small>

				<?php

					if( isset( $the_settings['pa'] ) &&
						$the_settings['pa'] == 1 )
					{
						echo wp_kses_post( __( 'Feature not available for your license', 'MAP_txt' ) );
					}
					else
					{
						echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) );
					}
				?>

			</small>
		</span>

		<div class="consistent-box <?php if( !$display_iab ){echo 'forbiddenAreaIAB';} ?>">

			<h4 class="mb-4">
				<i class="fa-solid fa-tablet-screen-button"></i>
				<?php echo wp_kses_post( __( 'Activate IAB Transparency and Consent Framework', 'MAP_txt' ) ); ?>
			</h4>

			<div class="row mb-4">
				<div class="col-sm-12">

					<p><?php echo wp_kses_post( __( 'The IAB TCF, which stands for Interactive Advertising Bureau Transparency and Consent Framework, is a standardized framework specifically developed to help businesses comply with data protection regulations.', 'MAP_txt' ) ); ?>

					<?php echo wp_kses_post( __( 'It serves as a mechanism that allows websites and digital advertising platforms to effectively obtain and manage user consent for the processing of personal data.', 'MAP_txt' ) ); ?><br>
					<b><?php echo wp_kses_post( __( 'It is highly recommended to enable the IAB TCF if you use ad channel banners such as Google Adsense, Ad Manager, AdMob, or similar platforms on your website.', 'MAP_txt' ) ); ?></b></p>
				</div>
			</div>

			<div class="row mb-4">
				<span class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Activate IAB TCF', 'MAP_txt' ) ); ?>
				</span>

				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex">
						<div class="round d-flex me-4">

							<input type="hidden" name="enable_iab_tcf_field" value="false" id="enable_iab_tcf_field_no" data-preview="iab">

							<input
								name="enable_iab_tcf_field"
								type="checkbox"
								value="true"
								id="enable_iab_tcf_field"
								<?php checked( $the_settings['enable_iab_tcf'], true ); ?>
								data-preview="iab">

							<label for="enable_iab_tcf_field" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes, enable. I run Google Adsense, Ad Manager, AdMob or similar platforms on my website and I would to activate the IAB Transparency and Consent Framework', 'MAP_txt' ) ); ?></label>
						</div>
					</div> <!-- ./ styled_radio -->

				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<div class="map_acm_wrapper displayNone">
			<div class="row mb-4">
				<span class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Advertiser Consent Mode', 'MAP_txt' ) ); ?>
				</span>

				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex">
						<div class="round d-flex me-4">

							<input type="hidden" name="iab_enable_advertiser_consent_mode_field" value="false" id="iab_enable_advertiser_consent_mode_field_no">

							<input
								name="iab_enable_advertiser_consent_mode_field"
								type="checkbox"
								value="true"
								id="iab_enable_advertiser_consent_mode_field"
								<?php checked( $the_settings['iab_enable_advertiser_consent_mode'], true ); ?>>

							<label for="iab_enable_advertiser_consent_mode_field" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Enable', 'MAP_txt' ) ); ?></label>
						</div>
					</div> <!-- ./ styled_radio -->

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Communicates to advertising vendors (including Google) that this site uses Google Consent Mode v2 alongside IAB TCF. Recommended setting: enabled.', 'MAP_txt' ) ); ?>
					</div>

				</div> <!-- /.col-sm-7 -->
			</div> <!-- row -->
			</div> <!-- .map_acm_wrapper -->

			<?php map_render_help_fox( 'iab' ); ?>
		</div>


		<div class="consistent-box">
			<h4 class="mb-4">
				<i class="fa-solid fa-tablet-screen-button"></i>
				<?php echo wp_kses_post( __( 'Consent Widget', 'MAP_txt' ) ); ?>
			</h4>

			<!-- widget review consent show -->
			<div class="row mb-4">
				<span class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Enable revisit consent widget', 'MAP_txt' ) ); ?>
				</span>

				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex">
						<div class="round d-flex me-4">

							<input type="hidden" name="showagain_tab_field" value="false" id="showagain_tab_field_no">

							<input
								name="showagain_tab_field"
								type="checkbox"
								value="true"
								id="showagain_tab_field"
								class="hideShowInput"
								data-hide-show-ref="showagain_tab"
								<?php checked( $the_settings['showagain_tab'], true ); ?>>

							<label for="showagain_tab_field" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Enable revisit consent widget', 'MAP_txt' ) ); ?></label>
						</div>
					</div> <!-- ./ styled_radio -->

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Warning: if you disable this option, add a link in the site footer to review/modify consent to remain GDPR-compliant. You can use the shortcode [myagileprivacy_showconsent].', 'MAP_txt' ) ); ?><br>
						<?php echo wp_kses_post( __( 'If the consent modification widget is disabled and the shortcode is not present, the widget will still be displayed to ensure compliance.', 'MAP_txt' ) ); ?>
					</div>

				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->


			<div class="showagain_tab displayNone">

				<!-- widget position -->
				<div class="row mb-4">
					<label for="notify_position_horizontal_field" class="col-sm-5 col-form-label">
						<?php echo wp_kses_post( __( 'Tab Position', 'MAP_txt' ) ); ?>
					</label>

					<div class="col-sm-7">

						<select
							id="notify_position_horizontal_field"
							name="notify_position_horizontal_field"
							class="form-control">
						<?php

						$valid_options = array(
							'right'		=>	array(  'label' => esc_attr( __( 'Right', 'MAP_txt' ) ),
																		'selected' => false ),
							'center'	=>	array(  'label' => esc_attr( __( 'Center', 'MAP_txt' ) ),
																		'selected' => false ),
							'left'		=>	array(  'label' => esc_attr( __( 'Left', 'MAP_txt' ) ),
																		'selected' => false ),
						);

						$selected_value = is_string( $the_settings['notify_position_horizontal'] ) ? $the_settings['notify_position_horizontal'] : '';

						if( isset( $valid_options[ $selected_value ] ) )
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
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_attr( $data['label'] );?></option>
								<?php
							}
						}
						?>
						</select>

						<div class="form-text">
							<?php
								echo wp_kses_post( __( "Select the horizontal position where to show the consent again widget ", 'MAP_txt' ) );
							?>.
						</div>
					</div> <!-- /.col-sm-6 -->
				</div> <!-- row -->

				<!-- widget style -->
				<?php
					$consent_widget_style = isset( $the_settings['consent_widget_style'] ) ? $the_settings['consent_widget_style'] : 'text_and_logo';
				?>
				<div class="row mb-4">
					<span id="consent_widget_style_caption" class="col-sm-5 col-form-label">
						<?php echo wp_kses_post( __( 'Widget Style', 'MAP_txt' ) ); ?>
					</span>

					<div class="col-sm-7">
						<div class="styled_radio d-inline-flex" role="radiogroup" aria-labelledby="consent_widget_style_caption">

							<div class="round d-flex me-4 mb-2">
								<input
									type="radio"
									id="consent_widget_style_field_text_and_logo"
									class="hideShowInput"
									name="consent_widget_style_field"
									value="text_and_logo"
									data-hide-show-ref="consent_widget_has_text"
									data-meaning="1"
									<?php checked( $consent_widget_style, 'text_and_logo' ); ?> />
								<label for="consent_widget_style_field_text_and_logo" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Show text and logo', 'MAP_txt' ) ); ?></label>
							</div>

							<div class="round d-flex me-4 mb-2">
								<input
									type="radio"
									id="consent_widget_style_field_text_only"
									class="hideShowInput"
									name="consent_widget_style_field"
									value="text_only"
									data-hide-show-ref="consent_widget_has_text"
									data-meaning="1"
									<?php checked( $consent_widget_style, 'text_only' ); ?> />
								<label for="consent_widget_style_field_text_only" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Show text only', 'MAP_txt' ) ); ?></label>
							</div>

							<div class="round d-flex me-4 mb-2">
								<input
									type="radio"
									id="consent_widget_style_field_logo_only"
									class="hideShowInput"
									name="consent_widget_style_field"
									value="logo_only"
									data-hide-show-ref="consent_widget_has_text"
									data-meaning="0"
									<?php checked( $consent_widget_style, 'logo_only' ); ?> />
								<label for="consent_widget_style_field_logo_only" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Show logo only', 'MAP_txt' ) ); ?></label>
							</div>

						</div> <!-- ./ styled_radio -->

						<div class="form-text">
							<?php echo wp_kses_post( __( 'Choose whether the floating widget displays the text, the logo, or both.', 'MAP_txt' ) ); ?>
						</div>
					</div> <!-- /.col-sm-7 -->
				</div> <!-- row -->

				<div class="consent_widget_has_text displayNone">

					<!-- widget review consent text -->
					<div class="row mb-4">
						<label for="showagain_text" class="col-sm-5 col-form-label">
							<?php echo wp_kses_post( __( 'Title for show again policy', 'MAP_txt' ) ); ?>
							<a href="<?php echo esc_url( $translation_menu_link ); ?>" aria-label="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>" data-bs-toggle="tooltip" title="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></a>
						</label>

						<div class="col-sm-7">

							<input
								type="text"
								class="form-control"
								id="showagain_text"
								name=""
								value="<?php echo esc_attr( $the_translations[$selected_lang]['manage_consent'] ); ?>" readonly />

						</div> <!-- /.col-sm-6 -->
					</div> <!-- row -->

					<!-- widget show cookie policy link -->
					<div class="row mb-4">
						<span class="col-sm-5 col-form-label">
							<?php echo wp_kses_post( __( 'Show Cookie Policy link', 'MAP_txt' ) ); ?>
						</span>

						<div class="col-sm-7">
							<div class="styled_radio d-inline-flex">
								<div class="round d-flex me-4">

									<input type="hidden" name="cookie_policy_link_field" value="false" id="cookie_policy_link_field_no">

									<input
										name="cookie_policy_link_field"
										type="checkbox"
										value="true"
										id="cookie_policy_link_field"
										<?php checked( $the_settings['cookie_policy_link'], true ); ?>>

									<label for="cookie_policy_link_field" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Show Cookie Policy link', 'MAP_txt' ) ); ?></label>

								</div>
							</div> <!-- ./ styled_radio -->

							<div class="form-text">
								<?php echo wp_kses_post( __( 'Adds a link to the Cookie Policy inside the widget.', 'MAP_txt' ) ); ?>
							</div>
						</div> <!-- /.col-sm-6 -->
					</div> <!-- row -->

				</div> <!-- /.consent_widget_has_text -->

			</div>

			<?php map_render_help_fox( 'customize_banner', 'revisit-widget' ); ?>
		</div> <!-- consistent-box -->



		<div class="consistent-box">
			<h4 class="mb-4">
				<i class="fa-solid fa-tablet-screen-button"></i>
				<?php echo wp_kses_post( __( 'Reset given consent', 'MAP_txt' ) ); ?>
			</h4>


			<!-- reset consent checkbox -->
			<div class="row mb-4">
				<span class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Reset given consent', 'MAP_txt' ) ); ?>
				</span>

				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex">
						<div class="round d-flex me-4">

							<input
								class="uncheck_on_send"
								name="reset_consent"
								type="checkbox"
								value="1"
								id="reset_consent">

							<label for="reset_consent" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Do reset given consent', 'MAP_txt' ) ); ?></label>
						</div>
					</div> <!-- ./ styled_radio -->

					<div class="form-text">
					<?php echo wp_kses_post( __( 'Warning: this resets the consent choices visitors have made. Use it only after changing your cookie list and if you want to ask for consent again.', 'MAP_txt' ) ); $map_reset_helper = new MyAgilePrivacyRegulationHelper(); if( $map_reset_helper->usKeepRefusal() || $map_reset_helper->usNoProactive() ) { echo '<br>'; echo wp_kses_post( __( 'This reset does not delete a refusal cookie retained under the U.S. state privacy laws you selected. A retained refusal can be enforced while the browser or device remains recognizable through that cookie; deleting site data or cookie expiry may prevent recognition. When geolocation is disabled or not operational, the refusal is retained for every visitor who refuses, wherever they connect from. If Colorado is not among the laws you selected, the plugin may ask the visitor to review the choice again after at least 12 months, as a precautionary product rule. If Colorado is selected, it never asks again on its own.', 'MAP_txt' ) ); } ?>
					</div>

				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<?php map_render_help_fox( 'options_guide', 'consent' ); ?>
		</div> <!-- consistent-box -->

	</div> <!-- /.col-sm-8 -->

	<div class="col-sm-4">
		<?php
			include 'inc.admin_sidebar.php';
		?>
	</div>
</div> <!-- /.row -->
