<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

// one option of a US question: key, label, help
?>
<div class="styled_radio map-usq-opt" id="<?php echo esc_attr( $map_usq_opt[0] ); ?>_row">
	<div class="round d-flex align-items-center">
		<input type="hidden" name="site_and_policy_settings[<?php echo esc_attr( $map_usq_opt[0] ); ?>]" value="false" id="<?php echo esc_attr( $map_usq_opt[0] ); ?>_no">
		<input type="checkbox" id="<?php echo esc_attr( $map_usq_opt[0] ); ?>" name="site_and_policy_settings[<?php echo esc_attr( $map_usq_opt[0] ); ?>]" value="true"<?php if( '' !== $map_usq_opt[2] ) : ?> aria-describedby="<?php echo esc_attr( $map_usq_opt[0] ); ?>_help"<?php endif; ?> <?php checked( isset( $site_and_policy_settings[ $map_usq_opt[0] ] ) ? $site_and_policy_settings[ $map_usq_opt[0] ] : false, true ); ?> />
		<label for="<?php echo esc_attr( $map_usq_opt[0] ); ?>" class="round-label"><span class="me-2 label-checkbox" aria-hidden="true"></span><?php echo esc_html( $map_usq_opt[1] ); ?></label>
	</div>
	<?php if( '' !== $map_usq_opt[2] ) : ?>
	<p class="map-usq-help map-usq-opt-help" id="<?php echo esc_attr( $map_usq_opt[0] ); ?>_help"><?php echo esc_html( $map_usq_opt[2] ); ?></p>
	<?php endif; ?>
</div>
