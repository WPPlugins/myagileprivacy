<?php

if( !defined( 'MAP_PLUGIN_NAME' ) )
{
	exit('Not allowed.');
}

if( !class_exists( 'MAP_Banner_Image' ) )
{
	/**
	 * Image shown in the branded banner.
	 */
	class MAP_Banner_Image
	{
		// per request state, by site
		private static $watched = array();
		private static $queued  = false;

		/**
		 * Limits of the banner image.
		 *
		 * @return array
		 */
		public static function limits()
		{
			return array(
				'mimes'             => array( 'image/jpeg', 'image/png', 'image/webp' ),
				'min_width'         => 300,
				'recommended_width' => 600,
				'max_ratio'         => 4,
				'max_kb'            => 300,
			);
		}

		/**
		 * Returns the attachment, or null.
		 *
		 * @param mixed $id
		 * @return WP_Post|null
		 */
		private static function attachment( $id )
		{
			if( !is_scalar( $id ) ) return null;

			$id = MyAgilePrivacy::intvalPhp8( $id );

			if( $id <= 0 ) return null;

			$post = get_post( $id );

			if( !is_object( $post ) || $post->post_type !== 'attachment' || $post->post_status === 'trash' ) return null;

			return $post;
		}

		/**
		 * Whether the attachment can be shown in the banner.
		 *
		 * @param mixed $id
		 * @return bool
		 */
		public static function renderable( $id )
		{
			$post = self::attachment( $id );

			if( !$post ) return false;

			$limits = self::limits();

			return in_array( get_post_mime_type( $post ), $limits['mimes'], true );
		}

		/**
		 * Checks a newly chosen image.
		 *
		 * @param mixed $id
		 * @return true|array
		 */
		public static function validate( $id )
		{
			$limits = self::limits();
			$post   = self::attachment( $id );

			if( !$post ) return array( 'code' => 'invalid', 'expected' => $limits );

			if( !current_user_can( 'upload_files' ) || !current_user_can( 'read_post', $post->ID ) )
			{
				return array( 'code' => 'forbidden_image', 'expected' => $limits );
			}

			if( !in_array( get_post_mime_type( $post ), $limits['mimes'], true ) ) return array( 'code' => 'format', 'expected' => $limits );

			$meta   = wp_get_attachment_metadata( $post->ID );
			$width  = ( is_array( $meta ) && isset( $meta['width'] ) && is_scalar( $meta['width'] ) ) ? MyAgilePrivacy::intvalPhp8( $meta['width'] ) : 0;
			$height = ( is_array( $meta ) && isset( $meta['height'] ) && is_scalar( $meta['height'] ) ) ? MyAgilePrivacy::intvalPhp8( $meta['height'] ) : 0;

			if( $width <= 0 || $height <= 0 ) return array( 'code' => 'invalid', 'expected' => $limits );

			if( $width < $height || $width > $height * $limits['max_ratio'] ) return array( 'code' => 'ratio', 'expected' => $limits );

			if( $width < $limits['min_width'] ) return array( 'code' => 'small', 'expected' => $limits );

			$bytes = null;

			if( is_array( $meta ) && isset( $meta['filesize'] ) && MyAgilePrivacy::isNumericPhp8( $meta['filesize'] ) )
			{
				$bytes = MyAgilePrivacy::intvalPhp8( $meta['filesize'] );
			}
			else
			{
				$file = get_attached_file( $post->ID );

				if( is_string( $file ) && $file !== '' && @is_file( $file ) )
				{
					$size = @filesize( $file );

					if( $size !== false ) $bytes = $size;
				}
			}

			if( $bytes !== null && $bytes > $limits['max_kb'] * 1024 ) return array( 'code' => 'weight', 'expected' => $limits );

			return true;
		}

		/**
		 * Alternative text in the current language.
		 *
		 * @param int $id
		 * @return string
		 */
		public static function alt( $id )
		{
			$id     = MyAgilePrivacy::intvalPhp8( $id );
			$source = $id;

			if( has_filter( 'wpml_object_id' ) )
			{
				$translated = apply_filters( 'wpml_object_id', $id, 'attachment', true );

				if( is_scalar( $translated ) && MyAgilePrivacy::intvalPhp8( $translated ) > 0 ) $source = MyAgilePrivacy::intvalPhp8( $translated );
			}
			elseif( function_exists( 'pll_get_post' ) )
			{
				$translated = pll_get_post( $id );

				if( is_scalar( $translated ) && MyAgilePrivacy::intvalPhp8( $translated ) > 0 ) $source = MyAgilePrivacy::intvalPhp8( $translated );
			}

			$alt = get_post_meta( $source, '_wp_attachment_image_alt', true );

			if( ( !is_string( $alt ) || trim( $alt ) === '' ) && $source !== $id )
			{
				$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
			}

			$alt = is_string( $alt ) ? trim( $alt ) : '';

			return ( $alt !== '' ) ? $alt : 'Logo';
		}

		/**
		 * Registers the listeners for attachment changes.
		 */
		public static function register_hooks()
		{
			add_action( 'delete_attachment', array( 'MAP_Banner_Image', 'changed' ), 10, 1 );
			add_action( 'edit_attachment', array( 'MAP_Banner_Image', 'changed' ), 10, 1 );
			add_action( 'added_post_meta', array( 'MAP_Banner_Image', 'meta_changed' ), 10, 3 );
			add_action( 'updated_post_meta', array( 'MAP_Banner_Image', 'meta_changed' ), 10, 3 );
			add_action( 'deleted_post_meta', array( 'MAP_Banner_Image', 'meta_changed' ), 10, 3 );
		}

		/**
		 * Attachment identifiers in use, with their translations.
		 *
		 * @return array
		 */
		private static function watched()
		{
			$blog = get_current_blog_id();

			if( isset( self::$watched[ $blog ] ) ) return self::$watched[ $blog ];

			$ids    = array();
			$stored = MyAgilePrivacy::get_option( MAP_PLUGIN_SETTINGS_FIELD );

			if( is_array( $stored ) && isset( $stored['banner_image_id'] ) && is_scalar( $stored['banner_image_id'] ) )
			{
				$ids[] = MyAgilePrivacy::intvalPhp8( $stored['banner_image_id'] );
			}

			if( function_exists( 'map_call_advanced_get_banner_image_ids' ) )
			{
				$ids = array_merge( $ids, map_call_advanced_get_banner_image_ids() );
			}

			$set = array();

			foreach( $ids as $id )
			{
				if( $id <= 0 ) continue;

				$set[ $id ] = true;

				$group = array();

				if( has_filter( 'wpml_element_trid' ) )
				{
					$trid = apply_filters( 'wpml_element_trid', null, $id, 'post_attachment' );

					if( $trid )
					{
						$translations = apply_filters( 'wpml_get_element_translations', null, $trid, 'post_attachment' );

						if( is_array( $translations ) )
						{
							foreach( $translations as $translation )
							{
								if( is_object( $translation ) && isset( $translation->element_id ) ) $group[] = $translation->element_id;
							}
						}
					}
				}
				elseif( function_exists( 'pll_get_post_translations' ) )
				{
					$group = pll_get_post_translations( $id );
				}

				if( !is_array( $group ) ) continue;

				foreach( $group as $member )
				{
					if( is_scalar( $member ) && MyAgilePrivacy::intvalPhp8( $member ) > 0 ) $set[ MyAgilePrivacy::intvalPhp8( $member ) ] = true;
				}
			}

			self::$watched[ $blog ] = $set;

			return $set;
		}

		/**
		 * Notes a change to an attachment.
		 *
		 * @param int $post_id
		 */
		public static function changed( $post_id )
		{
			if( !is_scalar( $post_id ) ) return;

			$post_id = MyAgilePrivacy::intvalPhp8( $post_id );

			if( $post_id <= 0 ) return;

			$watched = self::watched();

			if( empty( $watched ) || !isset( $watched[ $post_id ] ) ) return;

			if( did_action( 'shutdown' ) )
			{
				self::$queued = false;
				MyAgilePrivacy::flush_json_cache();
				return;
			}

			if( self::$queued ) return;

			self::$queued = true;

			add_action( 'shutdown', array( 'MAP_Banner_Image', 'flush' ) );
		}

		/**
		 * Notes a change to the metadata of an attachment.
		 *
		 * @param mixed  $meta_id
		 * @param int    $object_id
		 * @param string $meta_key
		 */
		public static function meta_changed( $meta_id, $object_id, $meta_key )
		{
			if( $meta_key !== '_wp_attachment_metadata' && $meta_key !== '_wp_attachment_image_alt' ) return;

			self::changed( $object_id );
		}

		/**
		 * Invalidates the cached banner once per request.
		 */
		public static function flush()
		{
			if( !self::$queued ) return;

			self::$queued = false;

			MyAgilePrivacy::flush_json_cache();
		}
	}
}
