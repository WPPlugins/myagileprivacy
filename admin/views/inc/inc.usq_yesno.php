<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

// one yes / no question of step 5: key, legend, tooltip, whether a kept answer can show the lines under the legend, site types, help, optional, help always shown
$map_usq_q_key = $map_usq_q[0];
$map_usq_q_help = ( isset( $map_usq_q[7] ) && is_string( $map_usq_q[7] ) ) ? $map_usq_q[7] : '';
$map_usq_q_value = ( isset( $site_and_policy_settings[ $map_usq_q_key ] ) && is_string( $site_and_policy_settings[ $map_usq_q_key ] ) ) ? $site_and_policy_settings[ $map_usq_q_key ] : '';
$map_usq_q_st = ( !empty( $map_usq_q[4] ) && isset( $map_st_label ) );
$map_usq_q_opt = !empty( $map_usq_q[6] );
?>
<fieldset class="<?php echo esc_attr( $map_usq_q_opt ? 'map-usq-qo' : 'map-usq-q' ); ?>" role="radiogroup" id="<?php echo esc_attr( $map_usq_q_key . '_group' ); ?>" aria-labelledby="<?php echo esc_attr( $map_usq_q_key . '_legend' ); ?>" aria-required="<?php echo esc_attr( $map_usq_q_opt ? 'false' : 'true' ); ?>"<?php if( $map_usq_q_st ) : ?> data-map-st="<?php echo esc_attr( $map_usq_q[4] ); ?>"<?php endif; ?><?php if( '' !== $map_usq_q_help ) : ?> aria-describedby="<?php echo esc_attr( $map_usq_q_key . '_help' ); ?>"<?php endif; ?>>
	<legend class="map-usq-legend"><span id="<?php echo esc_attr( $map_usq_q_key . '_legend' ); ?>"><?php echo esc_html( $map_usq_q[1] ); ?></span><?php if( $map_usq_q_st ) : ?><span class="map-st-label displayNone" id="<?php echo esc_attr( $map_usq_q_key . '_st' ); ?>"><?php echo esc_html( $map_st_label ); ?></span><?php endif; ?><?php if( '' !== $map_usq_q[2] ) : ?><button type="button" class="btn btn-link py-0 px-1 ms-1 text-muted lh-1 map-usq-tip" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo esc_attr( $map_usq_q[2] ); ?>"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></button><?php endif; ?></legend><?php if( $map_usq_q_st && !empty( $map_usq_q[5] ) ) : ?>

	<p class="map-usq-help map-st-help displayNone" id="<?php echo esc_attr( $map_usq_q_key . '_st_help' ); ?>"><?php echo esc_html( $map_usq_q[5] ); ?></p><?php endif; ?><?php if( '' !== $map_usq_q_help ) : ?>

	<p class="map-usq-help" id="<?php echo esc_attr( $map_usq_q_key . '_help' ); ?>"><?php echo esc_html( $map_usq_q_help ); ?></p><?php endif; ?>

	<?php if( !empty( $map_usq_q[3] ) ) : ?>
	<?php if( 'minors' !== $map_usq_q[3] ) : ?>
	<p class="map-usq-help map-usq-kept-line displayNone" id="<?php echo esc_attr( $map_usq_q_key . '_kept_common' ); ?>"><?php echo esc_html( __( 'You answered this question for a U.S. state law you have since removed in step 2. Your “Yes” still counts; if it no longer applies, answer “No” and save.', 'MAP_txt' ) ); ?></p>
	<?php endif; ?>
	<p class="map-usq-help map-usq-kept-line displayNone" id="<?php echo esc_attr( $map_usq_q_key . '_kept_neutral' ); ?>"><?php echo esc_html( __( 'You answered this question for a U.S. state law you have since removed in step 2. Your answer is still saved; if it no longer applies, answer “No” and save.', 'MAP_txt' ) ); ?></p>
	<?php endif; ?>
	<div class="styled_radio d-flex">
		<div class="round d-flex me-4">
			<input type="radio" id="<?php echo esc_attr( $map_usq_q_key . '_yes' ); ?>" name="site_and_policy_settings[<?php echo esc_attr( $map_usq_q_key ); ?>]" value="yes" <?php checked( $map_usq_q_value, 'yes' ); ?> />
			<label for="<?php echo esc_attr( $map_usq_q_key . '_yes' ); ?>" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo esc_html( __( 'Yes', 'MAP_txt' ) ); ?></label>
		</div>
		<div class="round d-flex">
			<input type="radio" id="<?php echo esc_attr( $map_usq_q_key . '_no' ); ?>" name="site_and_policy_settings[<?php echo esc_attr( $map_usq_q_key ); ?>]" value="no" <?php checked( $map_usq_q_value, 'no' ); ?> />
			<label for="<?php echo esc_attr( $map_usq_q_key . '_no' ); ?>" class="round-label"><span class="me-2 label-radio" aria-hidden="true"></span><?php echo esc_html( __( 'No', 'MAP_txt' ) ); ?></label>
		</div>
	</div>
</fieldset>
