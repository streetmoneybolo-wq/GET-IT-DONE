/**
 * SML Live Watch — canonical per-room social cards.
 *
 * WPCode: PHP Snippet / Auto Insert / Run Everywhere.
 * Replace snippet #7358 with this file. Do not add an opening PHP tag.
 *
 * One record is the source of truth for the page and every crawler card:
 * title, description, canonical watch URL, and creator thumbnail/poster.
 * Rank Math's Facebook and Twitter emitters are replaced on room pages so
 * stale logo dimensions, MIME types, secure URLs, or duplicate image tags can
 * never compete with the stream thumbnail.
 */

if ( ! function_exists( 'sml_lsc_room_handle' ) ) {
	function sml_lsc_room_handle() {
		if ( empty( $_GET['room'] ) ) {
			return '';
		}
		$handle = sanitize_text_field( wp_unslash( (string) $_GET['room'] ) );
		return preg_match( '/^[A-Za-z0-9_-]{1,60}$/', $handle ) ? $handle : '';
	}

	function sml_lsc_stream_id() {
		if ( empty( $_GET['stream'] ) || ! function_exists( 'sml_scheduled_live_clean_id' ) ) {
			return '';
		}
		return sml_scheduled_live_clean_id( wp_unslash( (string) $_GET['stream'] ) );
	}

	function sml_lsc_is_room_page() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = '/' . trim( strtolower( (string) strtok( $uri, '?' ) ), '/' ) . '/';
		return '/live/' === $path && '' !== sml_lsc_room_handle();
	}

	function sml_lsc_record() {
		static $record = null;
		if ( null !== $record ) {
			return $record;
		}
		$record = array();
		if ( ! sml_lsc_is_room_page()
			|| ! function_exists( 'sml_scheduled_live_user_for_handle' )
			|| ! function_exists( 'sml_scheduled_live_public_payload' ) ) {
			return $record;
		}

		$user = sml_scheduled_live_user_for_handle( sml_lsc_room_handle() );
		if ( ! $user || empty( $user->ID ) ) {
			return $record;
		}
		$payload = sml_scheduled_live_public_payload( absint( $user->ID ), false, sml_lsc_stream_id() );
		if ( is_array( $payload ) ) {
			$record = $payload;
		}
		return $record;
	}

	/**
	 * Social networks reject very large animated GIFs. A poster listed here must
	 * be a still frame derived from that creator's exact stream thumbnail — never
	 * a site logo or an unrelated fallback. The watch page keeps the GIF itself.
	 */
	function sml_lsc_poster_attachments() {
		return array( 'grandmasterobi' => 7359 );
	}

	function sml_lsc_local_image_file( $url, $attachment_id ) {
		$file = $attachment_id ? (string) get_attached_file( $attachment_id ) : '';
		if ( '' !== $file && is_file( $file ) ) {
			return $file;
		}

		$uploads  = wp_get_upload_dir();
		$base_url = rtrim( (string) ( $uploads['baseurl'] ?? '' ), '/' );
		$base_dir = trailingslashit( wp_normalize_path( (string) ( $uploads['basedir'] ?? '' ) ) );
		$clean_url = (string) strtok( $url, '?' );
		if ( '' === $base_url || '' === $base_dir || 0 !== strpos( $clean_url, $base_url . '/' ) ) {
			return '';
		}

		$relative  = rawurldecode( substr( $clean_url, strlen( $base_url ) + 1 ) );
		$candidate = wp_normalize_path( $base_dir . ltrim( $relative, '/' ) );
		return 0 === strpos( $candidate, $base_dir ) && is_file( $candidate ) ? $candidate : '';
	}

	function sml_lsc_image() {
		$row = sml_lsc_record();
		$url = esc_url_raw( (string) ( $row['thumbnail_url'] ?? '' ) );
		if ( '' === $url || 0 !== strpos( $url, 'https://' ) ) {
			return array();
		}

		$attachment_id = attachment_url_to_postid( $url );
		if ( preg_match( '/\.gif(?:\?|$)/i', $url ) ) {
			$posters = sml_lsc_poster_attachments();
			$handle  = sml_lsc_room_handle();
			if ( ! empty( $posters[ $handle ] ) ) {
				$poster_url = wp_get_attachment_url( absint( $posters[ $handle ] ) );
				if ( $poster_url ) {
					$url           = esc_url_raw( $poster_url );
					$attachment_id = absint( $posters[ $handle ] );
				}
			}
		}

		$meta       = $attachment_id ? wp_get_attachment_metadata( $attachment_id ) : array();
		$mime       = $attachment_id ? get_post_mime_type( $attachment_id ) : '';
		$width      = absint( $meta['width'] ?? 0 );
		$height     = absint( $meta['height'] ?? 0 );
		$local_file = sml_lsc_local_image_file( $url, $attachment_id );
		if ( ( ! $width || ! $height ) && '' !== $local_file ) {
			$size = wp_getimagesize( $local_file );
			if ( is_array( $size ) ) {
				$width  = absint( $size[0] ?? 0 );
				$height = absint( $size[1] ?? 0 );
				$mime   = $mime ?: sanitize_mime_type( (string) ( $size['mime'] ?? '' ) );
			}
		}
		if ( ! $mime ) {
			$path = (string) wp_parse_url( $url, PHP_URL_PATH );
			$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			$mime = array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp' )[ $ext ] ?? '';
		}

		$row = sml_lsc_record();
		return array(
			'url'    => $url,
			'width'  => $width,
			'height' => $height,
			'mime'   => $mime,
			'alt'    => sanitize_text_field( (string) ( $row['title'] ?? 'StockMarketLoop live stream' ) ),
		);
	}

	function sml_lsc_values() {
		$row = sml_lsc_record();
		if ( empty( $row ) ) {
			return array();
		}
		$title       = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
		$description = trim( wp_strip_all_tags( (string) ( $row['description'] ?? '' ) ) );
		$canonical   = esc_url_raw( (string) ( $row['watch_url'] ?? '' ) );
		if ( '' === $canonical ) {
			$canonical = add_query_arg(
				array_filter( array( 'room' => sml_lsc_room_handle(), 'stream' => sml_lsc_stream_id() ) ),
				home_url( '/live/' )
			);
		}
		if ( '' === $title || '' === $description ) {
			return array();
		}
		return array(
			'title'       => $title,
			'description' => $description,
			'canonical'   => $canonical,
			'image'       => sml_lsc_image(),
		);
	}

	function sml_lsc_meta_tag( $attribute, $name, $content ) {
		if ( '' === (string) $content ) {
			return;
		}
		echo '<meta ' . esc_attr( $attribute ) . '="' . esc_attr( $name ) . '" content="' . esc_attr( (string) $content ) . '">' . "\n";
	}

	function sml_lsc_emit_facebook() {
		$data = sml_lsc_values();
		if ( empty( $data ) ) {
			return;
		}
		$image = $data['image'];
		sml_lsc_meta_tag( 'property', 'og:type', 'video.other' );
		sml_lsc_meta_tag( 'property', 'og:site_name', get_bloginfo( 'name' ) );
		sml_lsc_meta_tag( 'property', 'og:title', $data['title'] );
		sml_lsc_meta_tag( 'property', 'og:description', $data['description'] );
		sml_lsc_meta_tag( 'property', 'og:url', $data['canonical'] );
		if ( ! empty( $image['url'] ) ) {
			sml_lsc_meta_tag( 'property', 'og:image', $image['url'] );
			sml_lsc_meta_tag( 'property', 'og:image:secure_url', $image['url'] );
			sml_lsc_meta_tag( 'property', 'og:image:type', $image['mime'] );
			if ( ! empty( $image['width'] ) && ! empty( $image['height'] ) ) {
				sml_lsc_meta_tag( 'property', 'og:image:width', $image['width'] );
				sml_lsc_meta_tag( 'property', 'og:image:height', $image['height'] );
			}
			sml_lsc_meta_tag( 'property', 'og:image:alt', $image['alt'] );
		}
	}

	function sml_lsc_emit_twitter() {
		$data = sml_lsc_values();
		if ( empty( $data ) ) {
			return;
		}
		$image = $data['image'];
		sml_lsc_meta_tag( 'name', 'twitter:card', 'summary_large_image' );
		sml_lsc_meta_tag( 'name', 'twitter:title', $data['title'] );
		sml_lsc_meta_tag( 'name', 'twitter:description', $data['description'] );
		if ( ! empty( $image['url'] ) ) {
			sml_lsc_meta_tag( 'name', 'twitter:image', $image['url'] );
			sml_lsc_meta_tag( 'name', 'twitter:image:alt', $image['alt'] );
		}
	}

	/* Rank Math resolves canonical earlier than its Open Graph callbacks on this
	 * WordPress.com stack, so register this filter immediately at snippet load. */
	add_filter( 'rank_math/frontend/canonical', static function ( $canonical ) {
		if ( ! sml_lsc_is_room_page() ) {
			return $canonical;
		}
		$data = sml_lsc_values();
		return empty( $data['canonical'] ) ? $canonical : $data['canonical'];
	}, PHP_INT_MAX );

	/* WordPress.com can cache Rank Math's canonical before frontend filters run.
	 * Normalize the one generated canonical in the final room-page HTML as the
	 * last line of defense; other pages are never buffered or touched. */
	add_action( 'template_redirect', static function () {
		if ( ! sml_lsc_is_room_page() ) {
			return;
		}
		$data = sml_lsc_values();
		if ( empty( $data['canonical'] ) ) {
			return;
		}
		$canonical = esc_url( $data['canonical'] );
		ob_start( static function ( $html ) use ( $canonical ) {
			$tag   = '<link rel="canonical" href="' . $canonical . '" />';
			$count = 0;
			$html  = preg_replace( '#<link\s+rel=["\']canonical["\'][^>]*>#i', $tag, $html, 1, $count );
			if ( ! $count ) {
				$html = preg_replace( '#</head>#i', $tag . "\n</head>", $html, 1 );
			}

			/* Some host integrations append generic social tags after Rank Math.
			 * Keep the first room-specific tag and remove only later duplicates. */
			if ( preg_match( '#<head\b[^>]*>(.*?)</head>#is', $html, $head_match, PREG_OFFSET_CAPTURE ) ) {
				$head       = $head_match[1][0];
				$head_start = $head_match[1][1];
				$seen       = array();
				$unique     = array_fill_keys(
					array(
						'description', 'og:type', 'og:site_name', 'og:title', 'og:description', 'og:url',
						'og:image', 'og:image:secure_url', 'og:image:type', 'og:image:width', 'og:image:height',
						'og:image:alt', 'twitter:card', 'twitter:title', 'twitter:description', 'twitter:image',
						'twitter:image:alt',
					),
					true
				);
				$head = preg_replace_callback(
					'/<meta\b[^>]*>/i',
					static function ( $matches ) use ( &$seen, $unique ) {
						if ( ! preg_match( '/\b(?:name|property)\s*=\s*(["\'])(.*?)\1/i', $matches[0], $attribute ) ) {
							return $matches[0];
						}
						$key = strtolower( html_entity_decode( $attribute[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
						if ( ! isset( $unique[ $key ] ) ) {
							return $matches[0];
						}
						if ( isset( $seen[ $key ] ) ) {
							return '';
						}
						$seen[ $key ] = true;
						return $matches[0];
					},
					$head
				);
				$html = substr_replace( $html, $head, $head_start, strlen( $head_match[1][0] ) );
			}
			return $html;
		} );
	}, -999 );

	add_action( 'wp', function () {
		$data = sml_lsc_values();
		if ( empty( $data ) ) {
			return;
		}

		add_filter( 'rank_math/frontend/title', static function () use ( $data ) {
			return $data['title'];
		}, 99 );
		add_filter( 'rank_math/frontend/description', static function () use ( $data ) {
			return $data['description'];
		}, 99 );
		add_filter( 'rank_math/frontend/canonical', static function () use ( $data ) {
			return $data['canonical'];
		}, PHP_INT_MAX );

		/* Replace, do not supplement, Rank Math's network tags. */
		remove_all_actions( 'rank_math/opengraph/facebook' );
		remove_all_actions( 'rank_math/opengraph/twitter' );
		add_action( 'rank_math/opengraph/facebook', 'sml_lsc_emit_facebook', 10 );
		add_action( 'rank_math/opengraph/twitter', 'sml_lsc_emit_twitter', 10 );
	}, 99 );
}
