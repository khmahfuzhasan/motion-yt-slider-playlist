<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Motion_YouTube_Slider_API {

	private $cache_status = '';

	public function get_cache_status() {
		return $this->cache_status;
	}

	private function set_cache_status( $status ) {
		if ( in_array( $status, array( 'fresh', 'cached', 'backup' ), true ) ) {
			$this->cache_status = $status;
		}
	}

	private function is_editor_context() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}

		$plugin = \Elementor\Plugin::$instance;

		if ( ! empty( $plugin->editor ) && method_exists( $plugin->editor, 'is_edit_mode' ) && $plugin->editor->is_edit_mode() ) {
			return true;
		}

		if ( ! empty( $plugin->preview ) && method_exists( $plugin->preview, 'is_preview_mode' ) && $plugin->preview->is_preview_mode() ) {
			return true;
		}

		return is_admin() && ! wp_doing_ajax();
	}

	private function normalize_youtube_api_message( $body, $fallback = '' ) {
		$message = ! empty( $fallback ) ? $fallback : esc_html__( 'Unknown API error.', 'motion-yt-slider' );
		$reason  = '';

		if ( ! empty( $body['error']['message'] ) ) {
			$message = sanitize_text_field( $body['error']['message'] );
		}

		if ( ! empty( $body['error']['errors'][0]['reason'] ) ) {
			$reason = sanitize_key( $body['error']['errors'][0]['reason'] );
		}

		if ( in_array( $reason, array( 'dailyLimitExceeded', 'quotaExceeded' ), true ) ) {
			return esc_html__( 'YouTube API quota is exhausted. The widget will use cached data when available.', 'motion-yt-slider' );
		}

		if ( 'keyInvalid' === $reason ) {
			return esc_html__( 'The YouTube API key is invalid.', 'motion-yt-slider' );
		}

		if ( in_array( $reason, array( 'forbidden', 'playlistItemsNotAccessible' ), true ) ) {
			return esc_html__( 'This YouTube source is private or not accessible with the current API key.', 'motion-yt-slider' );
		}

		return $message;
	}

	public function request( $endpoint, $params, $cache_key, $cache_hours = 4, $allow_editor_request = false ) {
		$cache_hours = max( 3, min( 6, (int) $cache_hours ) );

		$cached = get_transient( $cache_key );
		if ( false !== $cached && ! empty( $cached ) ) {
			$this->set_cache_status( 'cached' );
			return array(
				'success' => true,
				'data'    => $cached,
				'cached'  => true,
			);
		}

		$backup_key = $cache_key . '_backup';
		$backup     = get_option( $backup_key, false );

		if ( $this->is_editor_context() && ! $allow_editor_request ) {
			if ( ! empty( $backup ) ) {
				$this->set_cache_status( 'backup' );
				return array(
					'success' => true,
					'data'    => $backup,
					'cached'  => true,
				);
			}

			return array(
				'success' => false,
				'message' => esc_html__( 'Editor preview skips live YouTube API requests until cached data exists. View the frontend once or save/update after configuring the source.', 'motion-yt-slider' ),
				'backup'  => false,
			);
		}

		$url = add_query_arg( $params, 'https://www.googleapis.com/youtube/v3/' . ltrim( $endpoint, '/' ) );

		$response = wp_remote_get(
			esc_url_raw( $url ),
			array(
				'timeout'   => 20,
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
				'backup'  => $backup,
			);
		}

		$code     = (int) wp_remote_retrieve_response_code( $response );
		$body_raw = wp_remote_retrieve_body( $response );
		$body     = json_decode( $body_raw, true );

		if ( 200 !== $code || empty( $body ) || ! empty( $body['error'] ) ) {
			$message = esc_html__( 'Unknown API error.', 'motion-yt-slider' );

			if ( ! empty( $body['error'] ) ) {
				$message = $this->normalize_youtube_api_message( $body, $message );
			} elseif ( ! empty( $body_raw ) ) {
				$message = sanitize_text_field( $body_raw );
			}

			return array(
				'success' => false,
				'message' => $message,
				'backup'  => $backup,
			);
		}

		set_transient( $cache_key, $body, $cache_hours * HOUR_IN_SECONDS );
		update_option( $backup_key, $body, false );
		update_option(
			'motion_yt_vsp_last_fetch',
			array(
				'time'     => current_time( 'timestamp' ),
				'endpoint' => sanitize_key( $endpoint ),
			),
			false
		);
		$this->set_cache_status( 'fresh' );

		return array(
			'success' => true,
			'data'    => $body,
		);
	}

	public function get_oembed_data( $video_url ) {
		$video_url = trim( (string) $video_url );

		if ( '' === $video_url ) {
			return array();
		}

		$cache_key = 'motion_yt_oembed_' . md5( $video_url );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached && is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get(
			esc_url_raw(
				add_query_arg(
					array(
						'url'    => $video_url,
						'format' => 'json',
					),
					'https://www.youtube.com/oembed'
				)
			),
			array(
				'timeout'   => 10,
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $data ) || ! is_array( $data ) ) {
			return array();
		}

		set_transient( $cache_key, $data, DAY_IN_SECONDS );

		return $data;
	}
}
