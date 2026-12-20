<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

?>

<?php
	$map_ab_locked = isset( $map_ab_locked ) ? $map_ab_locked : false;
	$map_ab_state  = isset( $map_ab_state ) ? $map_ab_state : array( 'panel_url' => '' );

	// the shared allow-list has no place for the lock attributes: a local copy carries them
	$map_color_tags = MyAgilePrivacy::allowed_html_tags();

	if( isset( $map_color_tags['input'] ) && is_array( $map_color_tags['input'] ) )
	{
		$map_color_tags['input']['disabled']         = true;
		$map_color_tags['input']['aria-describedby'] = true;
	}

	$map_ab_lock_banner  = $map_ab_locked ? ' disabled aria-describedby="' . esc_attr( 'map-ab-locked-banner' ) . '"' : '';
	$map_ab_lock_buttons = $map_ab_locked ? ' disabled aria-describedby="' . esc_attr( 'map-ab-locked-buttons' ) . '"' : '';
?>

<div class="row" id="cookie_banner_options_container">
	<div class="col-sm-8">


		<div class="consistent-box">
			<h4 class="mb-4">
				<i class="fa-regular fa-window-maximize"></i>
				<?php echo wp_kses_post( __( 'Cookie Banner', 'MAP_txt' ) ); ?>
			</h4>

			<?php if( $map_ab_locked ) : ?>
				<div class="alert alert-info" id="map-ab-locked-banner" role="status">
					<?php echo esc_html__( 'Want to change the graphic options? Then close the running Banner A/B Test first: while it is running, these options stay locked.', 'MAP_txt' ); ?>
					<a href="<?php echo esc_url( $map_ab_state['panel_url'] ); ?>" class="alert-link"><?php echo esc_html__( 'Open Banner A/B Test', 'MAP_txt' ); ?></a>
				</div>
			<?php endif; ?>

			<!-- show banner -->
			<div class="row mb-4">
				<span id="is_on_field_caption" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Enable Cookie Banner', 'MAP_txt' ) ); ?>
				</span>

				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex" role="radiogroup" aria-labelledby="is_on_field_caption">
						<div class="round d-flex me-4">
							<?php if( $the_settings['is_on'] == true ): ?>
								<input
									type="radio"
									id="is_on_field_yes"
									name="is_on_field"
									value="true" checked="checked" />
								<label for="is_on_field_yes" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'On', 'MAP_txt' ) ); ?></label>

							<?php else: ?>
								<input
									type="radio"
									id="is_on_field_yes"
									name="is_on_field"
									value="true" />
								<label for="is_on_field_yes" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'On', 'MAP_txt' ) ); ?></label>
							<?php endif; ?>

						</div>

						<div class="round d-flex">
							<?php if( $the_settings['is_on'] == false ): ?>
								<input
									type="radio"
									id="is_on_field_no"
									name="is_on_field"
									value="false"
									checked="checked" />
								<label for="is_on_field_no" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Off', 'MAP_txt' ) ); ?></label>
							<?php else: ?>
								<input
									type="radio"
									id="is_on_field_no"
									name="is_on_field"
									value="false" />
								<label for="is_on_field_no" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Off', 'MAP_txt' ) ); ?></label>

							<?php endif; ?>
						</div>
					</div> <!-- ./ styled_radio -->
					<div class="form-text">
						<?php
							echo wp_kses_post( __( "Choose if the cookie banner should be visible on the website", 'MAP_txt' ) );
						?>.
					</div>
				</div> <!-- /.col-sm-6 -->

			</div> <!-- row -->

			<!-- banner width -->
			<div class="row mb-4">

				<label for="cookie_banner_size_field" class="col-sm-5 col-form-label">

					<?php echo wp_kses_post( __( 'Banner Size', 'MAP_txt' ) ); ?>
				</label>

				<div class="col-sm-7">

					<span class="translate-middle-y badge rounded-pill forbiddenWarning bg-danger <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] ){echo 'd-none';} ?>">
						<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small><br>
					</span>

					<div class="<?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">

						<select
							name="cookie_banner_size_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
							class="form-control hideShowInput"
							id="cookie_banner_size_field"
							data-preview="mapSize"
							data-hide-show-ref="cookie_banner_size">
							<option value="sizeWideBranded" <?php selected( $the_settings['cookie_banner_size'], 'sizeWideBranded' ); ?>><?php esc_attr_e('Big and Branded', 'MAP_txt' ); ?></option>

							<?php
								if( isset( $the_settings['pa'] ) && $the_settings['pa'] ) :
							?>

								<option value="sizeBig" <?php selected( $the_settings['cookie_banner_size'], 'sizeBig' ); ?>><?php esc_attr_e('Big', 'MAP_txt' ); ?></option>
								<option value="sizeWide" <?php selected( $the_settings['cookie_banner_size'], 'sizeWide' ); ?>><?php esc_attr_e('Wide', 'MAP_txt' ); ?></option>
								<option value="sizeBoxed" <?php selected( $the_settings['cookie_banner_size'], 'sizeBoxed' ); ?>><?php esc_attr_e('Boxed', 'MAP_txt' ); ?></option>


							<?php
								endif;
							?>

						</select>

					</div>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Layout of the cookie banner. With the Big or Boxed sizes you can also choose the horizontal position.', 'MAP_txt' ) ); ?>
					</div>
				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<?php
				$map_bi_paid     = ( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1 );
				$map_bi_id       = ( isset( $the_settings['banner_image_id'] ) && is_scalar( $the_settings['banner_image_id'] ) ) ? MyAgilePrivacy::intvalPhp8( $the_settings['banner_image_id'] ) : 0;
				$map_bi_ok       = ( $map_bi_id > 0 && MAP_Banner_Image::renderable( $map_bi_id ) );
				$map_bi_url      = $map_bi_ok ? wp_get_attachment_image_url( $map_bi_id, 'medium' ) : '';
				$map_bi_upload   = current_user_can( 'upload_files' );
				$map_bi_shown    = ( !$map_bi_paid || $the_settings['cookie_banner_size'] === 'sizeWideBranded' );
				$map_bi_limits   = MAP_Banner_Image::limits();
				$map_bi_describe = 'map-banner-image-help' . ( $map_bi_upload ? '' : ' map-banner-image-upload' ) . ( $map_ab_locked ? ' map-ab-locked-banner' : '' );
			?>
			<div class="row mb-4 cookie_banner_size<?php echo esc_attr( $map_bi_shown ? '' : ' displayNone' ); ?>" data-value="sizeWideBranded" id="map-banner-image-row" data-saved="<?php echo esc_attr( $map_bi_id ); ?>" data-saved-url="<?php echo esc_url( is_string( $map_bi_url ) ? $map_bi_url : '' ); ?>" data-logo-url="<?php echo esc_url( plugin_dir_url( dirname( __DIR__ ) ) . 'img/map_logo_branded.svg' ); ?>">

				<div class="col-sm-5 col-form-label" id="map-banner-image-label">
					<?php echo esc_html__( 'Banner image', 'MAP_txt' ); ?>
				</div>

				<div class="col-sm-7">

					<span class="translate-middle-y badge rounded-pill forbiddenWarning bg-danger <?php echo esc_attr( $map_bi_paid ? 'd-none' : '' ); ?>">
						<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small><br>
					</span>

					<div class="<?php echo esc_attr( $map_bi_paid ? '' : 'forbiddenArea' ); ?>" role="group" aria-labelledby="map-banner-image-label">

						<input type="hidden" name="banner_image_id_field" id="banner_image_id_field" value="<?php echo esc_attr( $map_bi_id ); ?>"<?php if( $map_ab_locked ){ echo ' disabled'; } ?>>

						<div class="map-banner-image-thumb" id="map-banner-image-thumb">
							<?php if( $map_bi_ok && is_string( $map_bi_url ) && $map_bi_url !== '' ) : ?>
								<img src="<?php echo esc_url( $map_bi_url ); ?>" alt="<?php echo esc_attr( MAP_Banner_Image::alt( $map_bi_id ) ); ?>">
							<?php endif; ?>
						</div>

						<button type="button" class="btn btn-sm btn-outline-secondary map-banner-image-choose" id="map-banner-image-choose" aria-describedby="<?php echo esc_attr( $map_bi_describe ); ?>"<?php if( !$map_bi_paid ){ echo ' data-map-lock-license="1"'; } if( !$map_bi_upload ){ echo ' data-map-lock-upload="1"'; } if( $map_ab_locked ){ echo ' data-map-lock-ab="1"'; } if( !$map_bi_paid || !$map_bi_upload || $map_ab_locked ){ echo ' disabled'; } ?>>
							<?php echo esc_html__( 'Choose image', 'MAP_txt' ); ?>
						</button>

						<button type="button" class="btn btn-sm btn-outline-secondary map-banner-image-remove" id="map-banner-image-remove" aria-describedby="<?php echo esc_attr( $map_ab_locked ? 'map-banner-image-help map-ab-locked-banner' : 'map-banner-image-help' ); ?>"<?php if( !$map_bi_paid ){ echo ' data-map-lock-license="1"'; } if( $map_ab_locked ){ echo ' data-map-lock-ab="1"'; } if( !$map_bi_paid || $map_ab_locked ){ echo ' disabled'; } ?>>
							<?php echo esc_html__( 'Remove image', 'MAP_txt' ); ?>
						</button>

					</div>

					<div class="form-text" id="map-banner-image-help">
						<?php /* translators: %1$d is the minimum width in pixels, %2$d the recommended width, %3$d the maximum file size in kilobytes. */ echo esc_html( sprintf( __( 'Replaces the My Agile Privacy® logo when the banner size is Big and Branded. Use a JPEG, PNG or WebP image without animation, at least %1$d pixels wide (%2$d recommended), from square to four times as wide as it is tall, and no larger than %3$d KB. The alternative text is the one set in the Media Library.', 'MAP_txt' ), $map_bi_limits['min_width'], $map_bi_limits['recommended_width'], $map_bi_limits['max_kb'] ) ); ?>
					</div>

					<?php if( !$map_bi_upload ) : ?>
						<div class="form-text" id="map-banner-image-upload">
							<?php echo esc_html__( 'Your account cannot use files from the Media Library, so you cannot choose a new image.', 'MAP_txt' ); ?>
						</div>
					<?php endif; ?>

					<?php if( $map_bi_id > 0 && !$map_bi_ok ) : ?>
						<div class="form-text map-banner-image-state" id="map-banner-image-state">
							<?php echo esc_html__( 'The image is no longer available: the banner shows the My Agile Privacy® logo.', 'MAP_txt' ); ?>
						</div>
					<?php endif; ?>

					<div class="map-banner-image-alert" id="map-banner-image-alert" role="alert"></div>

				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<div class="row mb-4">
				<label for="cookie_banner_vertical_position_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Vertical Banner Position', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">

					<select
						name="cookie_banner_vertical_position_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
						class="form-control"
						id="cookie_banner_vertical_position_field"
						data-preview="mapPosition">

						<option value="Top" <?php selected( $the_settings['cookie_banner_vertical_position'], 'Top' ); ?>><?php esc_attr_e('Top', 'MAP_txt' ); ?></option>
						<option value="Center" <?php selected( $the_settings['cookie_banner_vertical_position'], 'Center' ); ?>><?php esc_attr_e('Center', 'MAP_txt' ); ?></option>
						<option value="Bottom" <?php selected( $the_settings['cookie_banner_vertical_position'], 'Bottom' ); ?>><?php esc_attr_e('Bottom', 'MAP_txt' ); ?></option>
					</select>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Vertical placement of the banner. Center displays it as an overlay in the middle of the screen.', 'MAP_txt' ) ); ?>
					</div>

				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<div class="cookie_banner_size displayNone" data-value="sizeBig sizeBoxed">

				<div class="row mb-4">
					<label for="cookie_banner_horizontal_position_field" class="col-sm-5 col-form-label">
						<?php echo wp_kses_post( __( 'Horizontal Banner Position', 'MAP_txt' ) ); ?>
					</label>
					<div class="col-sm-7">

						<select
							name="cookie_banner_horizontal_position_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
							class="form-control"
							id="cookie_banner_horizontal_position_field"
							data-preview="mapPosition">

							<option value="Center" <?php selected( $the_settings['cookie_banner_horizontal_position'], 'Center' ); ?>><?php esc_attr_e('Center', 'MAP_txt' ); ?></option>
							<option value="Left" <?php selected( $the_settings['cookie_banner_horizontal_position'], 'Left' ); ?>><?php esc_attr_e('Left', 'MAP_txt' ); ?></option>
							<option value="Right" <?php selected( $the_settings['cookie_banner_horizontal_position'], 'Right' ); ?>><?php esc_attr_e('Right', 'MAP_txt' ); ?></option>
						</select>

						<div class="form-text">
							<?php echo wp_kses_post( __( 'Available when the banner size is Big or Boxed.', 'MAP_txt' ) ); ?>
						</div>

					</div> <!-- col-sm-7 -->
				</div> <!-- row -->

			</div>

			<!-- banner position -->

			<div class="row mb-4">
				<label for="floating_banner_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Floating Banner', 'MAP_txt' ) ); ?>
				</label>

				<div class="col-sm-7">

					<select
						name="floating_banner_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
						class="form-control"
						id="floating_banner_field"
						data-preview="floating_banner">
						<option value="0" <?php selected( $the_settings['floating_banner'], 0 ); ?>><?php esc_attr_e('No', 'MAP_txt' ); ?></option>
						<option value="1" <?php selected( $the_settings['floating_banner'], 1 ); ?>><?php esc_attr_e('Yes', 'MAP_txt' ); ?></option>
					</select>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'When enabled, the banner floats detached from the page edges instead of sticking to them.', 'MAP_txt' ) ); ?>
					</div>

				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->


			<!-- banner shadow -->
			<div class="row mb-4">
				<label for="cookie_banner_shadow_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Cookie Banner Shadow', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">

					<select
						name="cookie_banner_shadow_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
						class="form-control"
						id="cookie_banner_shadow_field"
						data-preview="shadow">
						<option value="false" <?php selected( $the_settings['cookie_banner_shadow'], 'false' ); ?>><?php esc_attr_e('None', 'MAP_txt' ); ?></option>

						<option value="map-shadow-soft" <?php selected( $the_settings['cookie_banner_shadow'], 'map-shadow-soft' ); ?>><?php esc_attr_e('Soft', 'MAP_txt' ); ?></option>

						<option value="map-shadow-hard" <?php selected( $the_settings['cookie_banner_shadow'], 'map-shadow-hard' ); ?>><?php esc_attr_e('Strong', 'MAP_txt' ); ?></option>
					</select>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Select the shadow effect for the cookie banner', 'MAP_txt' ) ); ?>.
					</div>
				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<!-- banner radius -->
			<div class="row mb-4">
				<label for="elements_border_radius_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Elements Border Radius', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">
				<div class="input-group">
				<input
					type="number"
					min="0"
					max="50"
					data-preview="border_radius"
					class="form-control"
					id="elements_border_radius_field" name="elements_border_radius_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
					value="<?php echo esc_attr( stripslashes( is_scalar( $the_settings['elements_border_radius'] ) ? (string) $the_settings['elements_border_radius'] : '' ) ); ?>" />
					<span class="input-group-text">pixel</span>
				</div>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Insert the border radius value for cookie banner and buttons, in pixel', 'MAP_txt' ) ); ?>
					</div>
				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<!-- banner width -->
			<div class="row mb-4">
				<label for="cookie_banner_animation_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Banner Animation Effect', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">

					<select
						name="cookie_banner_animation_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
						class="form-control"
						id="cookie_banner_animation_field">
						<option value="none" <?php selected( $the_settings['cookie_banner_animation'], 'none' ); ?>><?php esc_attr_e('None', 'MAP_txt' ); ?></option>
						<option value="slide" <?php selected( $the_settings['cookie_banner_animation'], 'slide' ); ?>><?php esc_attr_e('Slide', 'MAP_txt' ); ?></option>
						<option value="fade" <?php selected( $the_settings['cookie_banner_animation'], 'fade' ); ?>><?php esc_attr_e('Fade', 'MAP_txt' ); ?></option>
					</select>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Entrance animation used when the banner appears.', 'MAP_txt' ) ); ?>
					</div>

				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<!-- banner title -->
			<div class="row mb-4">
				<span id="title_is_on_field_caption" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Enable banner heading', 'MAP_txt' ) ); ?>
				</span>

				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex" role="radiogroup" aria-labelledby="title_is_on_field_caption">
						<div class="round d-flex me-4">
							<?php if( $the_settings['title_is_on'] == true ): ?>
								<input
									type="radio"
									id="title_is_on_field_yes"
									class="hideShowInput"
									name="title_is_on_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
									value="true"
									checked="checked"
									data-hide-show-ref="show_banner_title"
									data-meaning="1"
									data-preview="bannerTitle" />
								<label for="title_is_on_field_yes" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'On', 'MAP_txt' ) ); ?></label>


							<?php else: ?>
								<input
									type="radio"
									id="title_is_on_field_yes"
									class="hideShowInput"
									name="title_is_on_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
									value="true"
									data-hide-show-ref="show_banner_title"
									data-meaning="1"
									data-preview="bannerTitle" />
								<label for="title_is_on_field_yes" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'On', 'MAP_txt' ) ); ?></label>

							<?php endif; ?>

						</div>

						<div class="round d-flex">
							<?php if( $the_settings['title_is_on'] == false ): ?>
								<input
									type="radio"
									id="title_is_on_field_no"
									class="hideShowInput"
									name="title_is_on_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
									value="false"
									checked="checked"
									data-hide-show-ref="show_banner_title"
									data-meaning="0"
									data-preview="bannerTitle" />
								<label for="title_is_on_field_no" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Off', 'MAP_txt' ) ); ?></label>
							<?php else: ?>
								<input
									type="radio"
									id="title_is_on_field_no"
									class="hideShowInput"
									name="title_is_on_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
									value="false"
									data-hide-show-ref="show_banner_title"
									data-meaning="0"
									data-preview="bannerTitle" />
								<label for="title_is_on_field_no" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Off', 'MAP_txt' ) ); ?></label>
							<?php endif; ?>
						</div>
					</div> <!-- ./ styled_radio -->
					<div class="form-text">
						<?php
							echo wp_kses_post( __( "Choose if the banner title should be visible", 'MAP_txt' ) );
						?>.
					</div>
				</div> <!-- /.col-sm-6 -->

			</div> <!-- row -->
			<!-- banner title -->
			<div class="row mb-4 show_banner_title">
				<label for="bar_heading_text_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Banner title', 'MAP_txt' ) ); ?>
					<a href="<?php echo esc_url( $translation_menu_link ); ?>" aria-label="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>" data-bs-toggle="tooltip" title="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></a>

				</label>

				<div class="col-sm-7">
					<input
						type="text"
						data-preview="title_text"
						class="form-control"
						id="bar_heading_text_field"
						name=""
						value="<?php echo esc_attr( $the_translations[$selected_lang]['banner_title'] ); ?>" readonly />
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->


			<div class="row mb-4">
				<label for="notify_message_v2_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Message', 'MAP_txt' ) ); ?>
					<a href="<?php echo esc_url( $translation_menu_link ); ?>" aria-label="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>" data-bs-toggle="tooltip" title="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></a>
				</label>

				<div class="col-sm-7">

					<?php
						echo '<textarea id="notify_message_v2_field" name="" class="form-control text_style map-fs-12" rows="4" readonly>';
						echo apply_filters( 'format_to_edit', esc_attr( stripslashes( $the_translations[$selected_lang]['notify_message_v2'] ) ) ) . '</textarea>';
					?>


					<div class="form-text d-none">
						<?php echo wp_kses_post( __( 'Example code:', 'MAP_txt' ) ); ?>
						<br>
						<textarea class="text_style form-control map-fs-12" rows="9" disabled aria-label="<?php echo esc_attr__( 'Example code:', 'MAP_txt' ); ?>"><?php echo wp_kses_post( __( 'This website uses technical and profiling cookies. Clicking on "Accept" authorizes all profiling cookies. Clicking on "Refuse" or the X will refuse all profiling cookies. By clicking on "Customize" you can select which profiling cookies to activate.[myagileprivacy_extra_info]', 'MAP_txt' ) ); ?></textarea>
					</div>

				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<div class="row mb-4">
				<label for="layer_1_button_order_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Button order', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">

					<?php $layer_1_button_order_selected = is_string( $the_settings['layer_1_button_order'] ) ? $the_settings['layer_1_button_order'] : ''; ?><select
						name="layer_1_button_order_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
						class="form-control"
						data-preview="buttons-order"
						id="layer_1_button_order_field">

						<option value="accept_reject_customize" <?php selected( $layer_1_button_order_selected,'accept_reject_customize' ); ?>>

							<?php esc_attr_e('Accept', 'MAP_txt' ); ?> - <?php esc_attr_e('Refuse', 'MAP_txt' ); ?> - <?php esc_attr_e('Customize', 'MAP_txt' ); ?>

						</option>
						<option value="accept_customize_reject" <?php selected( $layer_1_button_order_selected,'accept_customize_reject' ); ?>>

							<?php esc_attr_e('Accept', 'MAP_txt' ); ?> - <?php esc_attr_e('Customize', 'MAP_txt' ); ?> - <?php esc_attr_e('Refuse', 'MAP_txt' ); ?>

						</option>
						<option value="reject_accept_customize" <?php selected( $layer_1_button_order_selected,'reject_accept_customize' ); ?>>

							<?php esc_attr_e('Refuse', 'MAP_txt' ); ?> - <?php esc_attr_e('Accept', 'MAP_txt' ); ?> - <?php esc_attr_e('Customize', 'MAP_txt' ); ?>

						</option>
						<option value="reject_customize_accept" <?php selected( $layer_1_button_order_selected,'reject_customize_accept' ); ?>>

							<?php esc_attr_e('Refuse', 'MAP_txt' ); ?> - <?php esc_attr_e('Customize', 'MAP_txt' ); ?> - <?php esc_attr_e('Accept', 'MAP_txt' ); ?>

						</option>
						<option value="customize_accept_reject" <?php selected( $layer_1_button_order_selected,'customize_accept_reject' ); ?>>

							<?php esc_attr_e('Customize', 'MAP_txt' ); ?> - <?php esc_attr_e('Accept', 'MAP_txt' ); ?> - <?php esc_attr_e('Refuse', 'MAP_txt' ); ?>

						</option>
						<option value="customize_reject_accept" <?php selected( $layer_1_button_order_selected,'customize_reject_accept' ); ?>>

							<?php esc_attr_e('Customize', 'MAP_txt' ); ?> - <?php esc_attr_e('Refuse', 'MAP_txt' ); ?> - <?php esc_attr_e('Accept', 'MAP_txt' ); ?>

						</option>

					</select>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Display order of the consent buttons in the banner.', 'MAP_txt' ) ); ?>
					</div>

				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<!-- banner flat css-->
			<div class="row mb-4 d-none">
				<span class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Enable shadows and rounding effects', 'MAP_txt' ) ); ?>
				</span>

				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex">
						<div class="round d-flex me-4">
							<input type="hidden" name="with_css_effects_field" value="false" id="with_css_effects_field_no">

							<input
								name="with_css_effects_field"
								type="checkbox"
								value="true"
								id="with_css_effects_field"
								<?php checked( $the_settings['with_css_effects'], true ); ?>>
							<label for="with_css_effects_field" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Enable shadows and rounding effects', 'MAP_txt' ) ); ?></label>

						</div>
					</div> <!-- ./ styled_radio -->
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<!-- font size banner -->
			<div class="row mb-4">
				<label for="text_size_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Cookie Banner Font Size', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">
				<div class="input-group">
				<input
					type="number"
					min="4"
					max="50"
					class="form-control"
					id="text_size_field"
					data-preview="text-size"
					name="text_size_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
					value="<?php echo esc_attr( stripslashes( is_scalar( $the_settings['text_size'] ) ? (string) $the_settings['text_size'] : '' ) ); ?>" />
					<span class="input-group-text">pixel</span>
				</div>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Insert the font size for the cookie banner heading, text buttons and for the blocked content notification bar text, in pixel <small>(suggested value: 18)</small>', 'MAP_txt' ) ); ?>.
					</div>
				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<!-- line height banner -->
			<div class="row mb-4">
				<label for="text_lineheight_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Cookie Banner Line Height', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">
				<div class="input-group">
				<input
					type="number"
					min="0"
					max="100"
					class="form-control"
					id="text_lineheight_field"
					data-preview="line-height"
					name="text_lineheight_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>
					value="<?php echo esc_attr( stripslashes( is_scalar( $the_settings['text_lineheight'] ) ? (string) $the_settings['text_lineheight'] : '' ) ); ?>" />
					<span class="input-group-text">pixel</span>
				</div>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Insert the line height for the cookie banner heading, text buttons and for the blocked content notification bar text, in pixel <small>(suggested value: 30)</small>', 'MAP_txt' ) ); ?>.
					</div>
				</div> <!-- col-sm-7 -->
			</div> <!-- row -->

			<!-- banner color presets -->
			<div class="row mb-4">
				<label for="color_preset" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Color Preset', 'MAP_txt' ) ); ?>
				</label>

				<div class="col-sm-7">

					<select
						name="color_preset"
						class="form-control"
						id="color_preset"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-banner' ); ?>>
						<option value="none"><?php esc_attr_e( 'Select a preset', 'MAP_txt' ); ?></option>
						<option value="light"><?php esc_attr_e( 'Light', 'MAP_txt' ); ?></option>
						<option value="dark"><?php esc_attr_e( 'Dark', 'MAP_txt' ); ?></option>
						<option value="parchment"><?php esc_attr_e( 'Ancient Parchment', 'MAP_txt' ); ?></option>
						<option value="wintersky"><?php esc_attr_e( 'Winter Sky', 'MAP_txt' ); ?></option>
						<option value="mistyforest"><?php esc_attr_e( 'Misty Forest', 'MAP_txt' ); ?></option>
						<option value="greentea"><?php esc_attr_e( 'Green Tea', 'MAP_txt' ); ?></option>
						<option value="lavender"><?php esc_attr_e( 'Lavender Blooms', 'MAP_txt' ); ?></option>
					</select>

					<div class="form-text">
						<?php
							echo wp_kses_post( __( "Select a color preset for the cookie banner, or customize by your own", 'MAP_txt' ) );
						?>.
					</div>
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->


			<!-- banner background color -->
			<div class="row mb-4">
				<label for="background_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Cookie Banner Color', 'MAP_txt' ) ); ?>
				</label>

				<div class="col-sm-7">

					<?php
						$map_color_input = '<input type="color" id="background_field" name="background_field" value="' . esc_attr( $the_settings['background'] ) . '" data-default-color="#ffffff" data-preview="bg_color"';
						echo wp_kses( $map_color_input . $map_ab_lock_banner . '>', $map_color_tags );
					?>

					<div class="form-text">
						<?php
							echo wp_kses_post( __( "Select the background color of the cookie banner", 'MAP_txt' ) );
						?>.
					</div>
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<div class="show_banner_title">
				<!-- heading background color -->
				<div class="row mb-4">
					<label for="heading_background_color_field" class="col-sm-5 col-form-label">
						<?php echo wp_kses_post( __( 'Heading background Color', 'MAP_txt' ) ); ?>
					</label>
					<div class="col-sm-7">
						<?php
							$map_color_input = '<input type="color" id="heading_background_color_field" name="heading_background_color_field" value="' . esc_attr( $the_settings['heading_background_color'] ) . '" data-default-color="#F14307" data-preview="title_background_color"';
							echo wp_kses( $map_color_input . $map_ab_lock_banner . '>', $map_color_tags );
						?>
						<div class="form-text">
							<?php
								echo wp_kses_post( __( "Select the background color of the cookie banner heading", 'MAP_txt' ) );
							?>.
						</div>
					</div> <!-- /.col-sm-6 -->
				</div> <!-- row -->
				<!-- heading text color -->
				<div class="row mb-4">
					<label for="heading_text_color_field" class="col-sm-5 col-form-label">
						<?php echo wp_kses_post( __( 'Heading text Color', 'MAP_txt' ) ); ?>
					</label>
					<div class="col-sm-7">
						<?php
							$map_color_input = '<input type="color" id="heading_text_color_field" name="heading_text_color_field" value="' . esc_attr( $the_settings['heading_text_color'] ) . '" data-default-color="#ffffff" data-preview="title_color"';
							echo wp_kses( $map_color_input . $map_ab_lock_banner . '>', $map_color_tags );
						?>
						<div class="form-text">
							<?php
								echo wp_kses_post( __( "Select the text color of the cookie banner heading", 'MAP_txt' ) );
							?>.
						</div>
					</div> <!-- /.col-sm-6 -->
				</div> <!-- row -->
			</div>

			<!-- banner text color -->
			<div class="row mb-4">
				<label for="text_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Text Color', 'MAP_txt' ) ); ?>
				</label>

				<div class="col-sm-7">
					<?php
						$map_color_input = '<input type="color" id="text_field" name="text_field" value="' . esc_attr( $the_settings['text'] ) . '" data-default-color="#000" data-preview="text_color"';
						echo wp_kses( $map_color_input . $map_ab_lock_banner . '>', $map_color_tags );
					?>

					<div class="form-text">
						<?php
							echo wp_kses_post( __( "Select the text color of the cookie banner", 'MAP_txt' ) );
						?>.
					</div>
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->



			<?php map_render_help_fox( 'customize_banner' ); ?>
		</div> <!-- consistent-box -->


		<div class="consistent-box">
			<h4 class="mb-4">
				<i class="fa-regular fa-window-maximize"></i>
				<?php echo wp_kses_post( __( 'Buttons Customization', 'MAP_txt' ) ); ?>
			</h4>

			<?php if( $map_ab_locked ) : ?>
				<div class="alert alert-info" id="map-ab-locked-buttons" role="status">
					<?php echo esc_html__( 'Want to change the graphic options? Then close the running Banner A/B Test first: while it is running, these options stay locked.', 'MAP_txt' ); ?>
					<a href="<?php echo esc_url( $map_ab_state['panel_url'] ); ?>" class="alert-link"><?php echo esc_html__( 'Open Banner A/B Test', 'MAP_txt' ); ?></a>
				</div>
			<?php endif; ?>

			<div class="form-text mb-3">
				<?php echo wp_kses_post( __( 'Set text and background colors for each consent button. Button texts are editable from the Texts and Translations section.', 'MAP_txt' ) ); ?>
			</div>

			<div id="map_buttons_background_alert" class="alert alert-warning d-none" role="alert">
				<p>

					<strong><?php
						echo wp_kses_post( __( 'Attention: We strongly recommend using the same text and background colors for all the buttons.', 'MAP_txt' ) );
					?></strong>

					<br>

					<?php
						echo wp_kses_post( __( 'Using different colors might be perceived as a "dark pattern," potentially misleading users and conflicting with privacy regulations. Please consider using the same colors for all the buttons.', 'MAP_txt' ) );
					?>

				</p>

				<?php if( ! $map_ab_locked ) : ?>
				<p class="mb-0">
					<?php
						echo wp_kses_post( __( 'You can use the default color settings or <a href="#" role="button" class="standardize_colors_button">click here to standardize the colors</a>.', 'MAP_txt' ) );
					?>
				</p>
				<?php endif; ?>
			</div>

			<div class="row mb-4">
				<span id="show_buttons_icons_caption" class="col-sm-5 col-form-label">
				<?php echo wp_kses_post( __( 'Show Buttons icon', 'MAP_txt' ) ); ?>
				</span>

				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex" role="radiogroup" aria-labelledby="show_buttons_icons_caption">
						<div class="round d-flex me-4">
							<?php if( $the_settings['show_buttons_icons'] == true ): ?>

								<input
									type="radio"
									id="show_buttons_icons_field_yes"
									name="show_buttons_icons_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-buttons' ); ?>
									value="true"
									checked="checked"
									data-meaning="1"
									data-preview="button_icon" />
								<label for="show_buttons_icons_field_yes" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes', 'MAP_txt' ) ); ?></label>

							<?php else: ?>

								<input
									type="radio"
									id="show_buttons_icons_field_yes"
									name="show_buttons_icons_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-buttons' ); ?>
									value="true"
									data-meaning="1"
									data-preview="button_icon" />
								<label for="show_buttons_icons_field_yes" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Yes', 'MAP_txt' ) ); ?></label>

							<?php endif; ?>

						</div>

						<div class="round d-flex">
							<?php if( $the_settings['show_buttons_icons'] == false ): ?>

								<input
									type="radio"
									id="show_buttons_icons_field_no"
									name="show_buttons_icons_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-buttons' ); ?>
									value="false"
									checked="checked"
									data-meaning="0" data-preview="button_icon" />

								<label for="show_buttons_icons_field_no" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'No', 'MAP_txt' ) ); ?></label>

							<?php else: ?>

								<input
									type="radio"
									id="show_buttons_icons_field_no"
									name="show_buttons_icons_field"<?php MyAgilePrivacyAdmin::print_ab_lock_attrs( $map_ab_locked, 'map-ab-locked-buttons' ); ?>
									value="false" data-meaning="0"
									data-preview="button_icon" />

								<label for="show_buttons_icons_field_no" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo wp_kses_post( __( 'No', 'MAP_txt' ) ); ?></label>

							<?php endif; ?>
						</div>
					</div> <!-- ./ styled_radio -->

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Show a small icon inside each consent button.', 'MAP_txt' ) ); ?>
					</div>
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<div class="card fullwidth">
				<div class="row mb-3">
					<div class="col-sm-12">
						<h6 class="h5"><?php echo wp_kses_post( __( 'Accept button', 'MAP_txt' ) ); ?></h6>
					</div>
				</div>

				<div class="row">
					<div class="col-sm-4 text-center">
						<div>
							<label for="button_accept_text_field">
								<strong><?php echo wp_kses_post( __( 'Text', 'MAP_txt' ) ); ?></strong>
								<a href="<?php echo esc_url( $translation_menu_link ); ?>" aria-label="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>" data-bs-toggle="tooltip" title="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></a>
							</label>
						</div>
						<input
							type="text"
							class="form-control"
							id="button_accept_text_field"
							name=""
							data-preview="accept-text"
							value="<?php echo esc_attr( $the_translations[$selected_lang]['accept'] ); ?>" readonly />
					</div>

					<div class="col-sm-4 text-center">
						<div>
							<label for="button_accept_link_color_field"><strong><?php echo wp_kses_post( __( 'Text Color', 'MAP_txt' ) ); ?></strong></label></div>
						<?php
							$map_color_input = '<input type="color" id="button_accept_link_color_field" name="button_accept_link_color_field" data-preview="accept-text-color" value="' . esc_attr( $the_settings['button_accept_link_color'] ) . '" data-default-color="#ffffff"';
							echo wp_kses( $map_color_input . $map_ab_lock_buttons . '>', $map_color_tags );
						?>
					</div>

					<div class="col-sm-4 text-center">
						<div><label for="button_accept_button_color_field"><strong><?php echo wp_kses_post( __( 'Background Color', 'MAP_txt' ) ); ?></strong></label></div>
						<?php
							$map_color_input = '<input type="color" id="button_accept_button_color_field" name="button_accept_button_color_field" data-preview="accept" value="' . esc_attr( $the_settings['button_accept_button_color'] ) . '" data-default-color="#34C759"';
							echo wp_kses( $map_color_input . $map_ab_lock_buttons . '>', $map_color_tags );
						?>
					</div>
				</div>


			</div><!-- /.card -->

			<div class="card fullwidth">
				<div class="row mb-3">
					<div class="col-sm-12">
						<h6 class="h5"><?php echo wp_kses_post( __( 'Refuse button', 'MAP_txt' ) ); ?></h6>
					</div>
				</div>

				<div class="row">
					<div class="col-sm-4 text-center">
						<div>
							<label for="button_reject_text_field">
								<strong><?php echo wp_kses_post( __( 'Text', 'MAP_txt' ) ); ?></strong>
								<a href="<?php echo esc_url( $translation_menu_link ); ?>" aria-label="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>" data-bs-toggle="tooltip" title="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></a>
							</label>
						</div>
						<input
							type="text"
							class="form-control"
							id="button_reject_text_field"
							name=""
							value="<?php echo esc_attr( $the_translations[$selected_lang]['refuse'] ); ?>" readonly />
					</div>

					<div class="col-sm-4 text-center">
						<div><label for="button_reject_link_color_field"><strong><?php echo wp_kses_post( __( 'Text Color', 'MAP_txt' ) ); ?></strong></label></div>
						<?php
							$map_color_input = '<input type="color" id="button_reject_link_color_field" name="button_reject_link_color_field" data-preview="refuse-text-color" data-default-color="#ffffff" value="' . esc_attr( $the_settings['button_reject_link_color'] ) . '"';
							echo wp_kses( $map_color_input . $map_ab_lock_buttons . '>', $map_color_tags );
						?>
					</div>

					<div class="col-sm-4 text-center">
						<div><label for="button_reject_button_color_field"><strong><?php echo wp_kses_post( __( 'Background Color', 'MAP_txt' ) ); ?></strong></label></div>
						<?php
							$map_color_input = '<input type="color" id="button_reject_button_color_field" name="button_reject_button_color_field" data-preview="refuse" data-default-color="#636366" value="' . esc_attr( $the_settings['button_reject_button_color'] ) . '"';
							echo wp_kses( $map_color_input . $map_ab_lock_buttons . '>', $map_color_tags );
						?>
					</div>
				</div>
			</div><!-- /.card -->

			<div class="card fullwidth">
				<div class="row mb-3">
					<div class="col-sm-12">
						<h6 class="h5"><?php echo wp_kses_post( __( 'Customize button', 'MAP_txt' ) ); ?></h6>
					</div>
				</div>

				<div class="row">
					<div class="col-sm-4 text-center">
						<div>
							<label for="button_customize_text_field">
								<strong><?php echo wp_kses_post( __( 'Text', 'MAP_txt' ) ); ?></strong>
								<a href="<?php echo esc_url( $translation_menu_link ); ?>" aria-label="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>" data-bs-toggle="tooltip" title="<?php esc_attr_e('You can edit this text from the Texts and Translations section.', 'MAP_txt' ); ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></a>
							</label>
						</div>
						<input
							type="text"
							class="form-control"
							id="button_customize_text_field"
							name=""
							value="<?php echo esc_attr( $the_translations[$selected_lang]['customize'] ); ?>"
							readonly />
					</div>

					<div class="col-sm-4 text-center">
						<div><label for="button_customize_link_color_field"><strong><?php echo wp_kses_post( __( 'Text Color', 'MAP_txt' ) ); ?></strong></label></div>
						<?php
							$map_color_input = '<input type="color" id="button_customize_link_color_field" name="button_customize_link_color_field" data-preview="customize-text-color" data-default-color="#ffffff" value="' . esc_attr( $the_settings['button_customize_link_color'] ) . '"';
							echo wp_kses( $map_color_input . $map_ab_lock_buttons . '>', $map_color_tags );
						?>
					</div>

					<div class="col-sm-4 text-center">
						<div><label for="button_customize_button_color_field"><strong><?php echo wp_kses_post( __( 'Background Color', 'MAP_txt' ) ); ?></strong></label></div>
						<?php
							$map_color_input = '<input type="color" id="button_customize_button_color_field" name="button_customize_button_color_field" data-default-color="#636366" data-preview="customize" value="' . esc_attr( $the_settings['button_customize_button_color'] ) . '"';
							echo wp_kses( $map_color_input . $map_ab_lock_buttons . '>', $map_color_tags );
						?>
					</div>
				</div>
			</div><!-- /.card -->

			<?php map_render_help_fox( 'customize_banner', 'appearance' ); ?>
		</div> <!-- consistent-box -->



		<span class="translate-middle-y badge rounded-pill forbiddenWarning bg-danger  <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
			<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
		</span>

		<div class="consistent-box <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
			<h4 class="mb-4">
				<i class="fa-solid fa-circle-exclamation"></i>
				<?php echo wp_kses_post( __( 'Notification bar', 'MAP_txt' ) ); ?>
			</h4>

			<!-- content blocked notification checkbox -->
			<div class="row mb-4">
				<span class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Enable Blocked Content Notification Bar', 'MAP_txt' ) ); ?>
				</span>
				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex">
						<div class="round d-flex me-4">

							<input type="hidden" name="blocked_content_notify_field" value="false" id="blocked_content_notify_field_no">

							<input
								class="hideShowInput"
								data-hide-show-ref="blocked_content_reladed_options"
								name="blocked_content_notify_field"
								type="checkbox"
								value="true"
								id="blocked_content_notify_field"
								<?php checked( $the_settings['blocked_content_notify'], true ); ?>>

							<label for="blocked_content_notify_field" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Enable Notification Bar', 'MAP_txt' ) ); ?></label>
						</div>
					</div>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Shows a bar on the site listing the content blocked on the current page until consent is given.', 'MAP_txt' ) ); ?>
					</div>
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<!-- notification bar on "no choice" checkbox -->
			<div class="row mb-4 blocked_content_reladed_options displayNone">
				<span class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Blocked Content Notification Bar', 'MAP_txt' ) ); ?>
				</span>
				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex">
						<div class="round d-flex me-4">

							<input type="hidden" name="show_ntf_bar_on_not_yet_consent_choice_field" value="false" id="show_ntf_bar_on_not_yet_consent_choice_field_no">

							<input
								name="show_ntf_bar_on_not_yet_consent_choice_field"
								type="checkbox"
								value="true"
								id="show_ntf_bar_on_not_yet_consent_choice_field"
								<?php checked( $the_settings['show_ntf_bar_on_not_yet_consent_choice'], true ); ?>>

							<label for="show_ntf_bar_on_not_yet_consent_choice_field" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Show the bar even if there is no consent choice', 'MAP_txt' ) ); ?></label>
						</div>
					</div>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Show the Blocked Content Notification Bar even if the user has not yet expressed a consent choice', 'MAP_txt' ) ); ?>
					</div>

				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<!-- autoclose notification bar checkbox -->
			<div class="row mb-4 blocked_content_reladed_options displayNone">
				<span class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Auto Close Blocked Content Notification Bar', 'MAP_txt' ) ); ?>
				</span>
				<div class="col-sm-7">
					<div class="styled_radio d-inline-flex">
						<div class="round d-flex me-4">

							<input type="hidden" name="blocked_content_notify_auto_shutdown_field" value="false" id="blocked_content_notify_auto_shutdown_field_no">

							<input
								name="blocked_content_notify_auto_shutdown_field"
								type="checkbox"
								value="true"
								id="blocked_content_notify_auto_shutdown_field"
								<?php checked( $the_settings['blocked_content_notify_auto_shutdown'], true ); ?>>

							<label for="blocked_content_notify_auto_shutdown_field" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo wp_kses_post( __( 'Auto Close Blocked Content Notification Bar', 'MAP_txt' ) ); ?></label>
						</div>
					</div>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'This will close automatically the blocked content notification bar after some second', 'MAP_txt' ) ); ?>.
					</div>

				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<!-- autoclose notification timinig -->
			<div class="row mb-4 blocked_content_reladed_options displayNone">
				<label for="blocked_content_notify_auto_shutdown_time_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Auto Close Timeout', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">

					<input
						type="text"
						class="form-control"
						id="blocked_content_notify_auto_shutdown_time_field"
						name="blocked_content_notify_auto_shutdown_time_field"
						value="<?php echo esc_attr( stripslashes( is_scalar( $the_settings['blocked_content_notify_auto_shutdown_time' ] ) ? (string) $the_settings['blocked_content_notify_auto_shutdown_time' ] : '' ) ); ?>" />

					<div class="form-text">
						<?php echo wp_kses_post( __( 'The value is in milliseconds. (Default value: 3000).', 'MAP_txt' ) ); ?>
					</div>

				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->


			<?php map_render_help_fox( 'customize_banner', 'warning-messages' ); ?>
		</div> <!-- consistent-box -->



		<span class="translate-middle-y badge rounded-pill forbiddenWarning bg-danger  <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] == 1){echo 'd-none';} ?>">
			<small><?php echo wp_kses_post( __( 'Premium Feature', 'MAP_txt' ) ); ?></small>
		</span>

		<div class="consistent-box <?php if( isset( $the_settings['pa'] ) && $the_settings['pa'] != 1){echo 'forbiddenArea';} ?>">
			<h4 class="mb-4">
				<i class="fa-solid fa-font"></i>
				<?php echo wp_kses_post( __( 'Blocked content widget', 'MAP_txt' ) ); ?>
			</h4>

			<!-- blocked content widget text color -->
			<div class="row mb-4">
				<label for="map_inline_notify_color_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Blocked Content Widget text color', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">
					<?php
						echo wp_kses( '<input type="color" id="map_inline_notify_color_field" name="map_inline_notify_color_field" value="' . esc_attr( $the_settings['map_inline_notify_color'] ) . '">', MyAgilePrivacy::allowed_html_tags() );
					?>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Select the text color of the blocked content inline widget', 'MAP_txt' ) ); ?>.
					</div>
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<!-- blocked content widget background color -->
			<div class="row mb-4">
				<label for="map_inline_notify_background_field" class="col-sm-5 col-form-label">
					<?php echo wp_kses_post( __( 'Blocked Content Widget background color', 'MAP_txt' ) ); ?>
				</label>
				<div class="col-sm-7">
					<?php
						echo wp_kses( '<input type="color" id="map_inline_notify_background_field" name="map_inline_notify_background_field" value="' . esc_attr( $the_settings['map_inline_notify_background'] ) . '">', MyAgilePrivacy::allowed_html_tags() );
					?>

					<div class="form-text">
						<?php echo wp_kses_post( __( 'Select the background color of the blocked content inline widget', 'MAP_txt' ) ); ?>.
					</div>
				</div> <!-- /.col-sm-6 -->
			</div> <!-- row -->

			<?php map_render_help_fox( 'customize_banner', 'warning-messages' ); ?>
		</div> <!-- consistent-box -->


	</div> <!-- /.col-sm-8 -->

<?php
	$preview_cookiebanner_classes = 'displayNone';
	$preview_cookiebanner_styles = '';

	$preview_title_styles = '';

	$preview_text_styles = '';
	$preview_accept_styles = '';
	$preview_refuse_styles = '';
	$preview_customize_styles = '';
	$accept_button_styles = '';

	$border_radius_style = '';
?>

	<div class="col-sm-4">
		<div id="live-preview">
			<div class="row align-items-center mb-4">
				<div class="col-7">
					<h6 class="text-center"><?php echo wp_kses_post( __( 'Your website preview', 'MAP_txt' ) ); ?></h6>
				</div>
				<div class="col-5">
					<div id="device-view-container" class="mb-2 text-center">
						<div class="btn-group">
							<button class="btn btn-outline-primary active" data-view="desktop" aria-label="<?php echo esc_attr__( 'Desktop preview', 'MAP_txt' ); ?>"><i class="fa-solid fa-desktop"></i></button>
							<button class="btn btn-outline-primary" data-view="mobile" aria-label="<?php echo esc_attr__( 'Mobile preview', 'MAP_txt' ); ?>"><i class="fa-solid fa-mobile"></i></button>
						</div>
					</div> <!-- device-view-container -->
				</div>
			</div>
			<div class="browser">
				<div id="preview-cookiebanner" class="<?php echo esc_attr( $preview_cookiebanner_classes ); ?>" style="<?php echo esc_attr( $preview_cookiebanner_styles.$border_radius_style ); ?>">

					<div id="preview-title" style="<?php echo esc_attr( $preview_title_styles ); ?>">
						<?php

							echo ( $the_translations[ $selected_lang ]['banner_title'] == '' ? '<div class="banner-title-logo" style="background:'.esc_html( $the_translations[ $selected_lang ]['banner_title'] ).';"></div> My Agile Privacy®' : esc_attr( $the_translations[ $selected_lang ]['banner_title'] ) );

						?>
					</div>

					<div id="preview-content">
						<div class="branded-logo"><img src="<?php echo plugin_dir_url(__DIR__) ?>../img/map_logo_branded.svg" alt="My Agile Privacy&reg;"></div>
						<div class="map-preview-content">
							<div id="preview-text-container">
								<div class="text" style="<?php echo esc_attr( $preview_text_styles ); ?>"></div>
								<div class="text" style="<?php echo esc_attr( $preview_text_styles ); ?>"></div>
								<div class="text" style="<?php echo esc_attr( $preview_text_styles ); ?>"></div>

								<div class="added_iab_text displayNone">
									<div class="text" style="<?php echo esc_attr( $preview_text_styles ); ?>"></div>
									<div class="text" style="<?php echo esc_attr( $preview_text_styles ); ?>"></div>
									<div class="text" style="<?php echo esc_attr( $preview_text_styles ); ?>"></div>
									<div class="text" style="<?php echo esc_attr( $preview_text_styles ); ?>"></div>
								</div>

								<div class="text show_boxed_preview" style="<?php echo esc_attr( $preview_text_styles ); ?>"></div>
							</div>
							<div id="preview-button-container">
								<div class="preview-button" id="preview-accept" style="<?php echo esc_attr( $preview_accept_styles.$border_radius_style ); ?>"><span class="preview-button-label"></span></div>
								<div class="preview-button" id="preview-refuse" style="<?php echo esc_attr( $preview_refuse_styles.$border_radius_style ); ?>"><span class="preview-button-label"></span></div>
								<div class="preview-button" id="preview-customize" style="<?php echo esc_attr( $preview_customize_styles.$border_radius_style ); ?>"><span class="preview-button-label"></span></div>
							</div>
						</div>
					</div>

				</div>
			</div> <!-- browser -->

			<div class="mt-5">
				<h6 class="text-center"><?php echo wp_kses_post( __( 'Accept button detailed preview', 'MAP_txt' ) ); ?></h6>
				<div id="accept-detail-preview">
					<div class="preview-button" id="detail-preview-accept" style="<?php echo esc_attr( $preview_accept_styles.$border_radius_style.$accept_button_styles ); ?>"><div class="preview-button-icon" style="background:<?php echo esc_attr( $the_settings['button_accept_link_color'] ); ?>;"></div> <span class="preview-botton-text"></span></div>
				</div>
			</div>

		</div> <!-- live preview -->
	</div>
</div> <!-- /.row -->