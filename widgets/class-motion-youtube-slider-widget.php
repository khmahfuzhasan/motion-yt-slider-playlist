<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Motion_YouTube_Video_Slider_Playlist_Widget extends \Elementor\Widget_Base {

	private $source_notice = '';
	private $cache_status = '';
	private $api_client = null;

	public function get_name() {
		return 'motion_youtube_video_slider_playlist';
	}

	public function get_title() {
		return esc_html__( 'Motion YouTube Slider', 'motion-yt-slider' );
	}

	public function get_icon() {
		return 'eicon-play';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array(
			'youtube',
			'video',
			'slider',
			'playlist',
			'channel',
			'shorts',
			'reels',
			'motion',
			'carousel',
			'media',
		);
	}

	public function get_style_depends() {
		return array( 'motion-yt-vsp-style' );
	}

	public function get_script_depends() {
		return array( 'motion-yt-vsp-script' );
	}

	use Motion_YouTube_Slider_Controls;

	private function sanitize_channel_id( $channel_id ) {
		$channel_id = trim( (string) $channel_id );

		if ( preg_match( '/^UC[a-zA-Z0-9_-]{22}$/', $channel_id ) ) {
			return $channel_id;
		}

		$parts = wp_parse_url( $channel_id );
		if ( ! empty( $parts['path'] ) && preg_match( '#/channel/(UC[a-zA-Z0-9_-]{22})#', $parts['path'], $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	private function extract_playlist_id( $input ) {
		$input = trim( (string) $input );

		if ( empty( $input ) ) {
			return '';
		}

		if ( preg_match( '/^[a-zA-Z0-9_-]{10,}$/', $input ) && false === strpos( $input, 'youtube.' ) && false === strpos( $input, '/' ) ) {
			return $input;
		}

		$parts = wp_parse_url( $input );
		if ( ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $query_args );
			if ( ! empty( $query_args['list'] ) ) {
				return sanitize_text_field( wp_unslash( $query_args['list'] ) );
			}
		}

		if ( preg_match( '/[?&]list=([a-zA-Z0-9_-]+)/', $input, $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	private function get_channel_url_from_input( $input ) {
		$input = trim( (string) $input );

		if ( empty( $input ) ) {
			return '';
		}

		$channel_id = $this->sanitize_channel_id( $input );
		if ( ! empty( $channel_id ) ) {
			return $this->get_channel_url( $channel_id );
		}

		if ( preg_match( '/^@[a-zA-Z0-9_.-]+$/', $input ) ) {
			return 'https://www.youtube.com/' . rawurlencode( $input );
		}

		$parts = wp_parse_url( $input );
		if ( ! empty( $parts['host'] ) && false !== strpos( $parts['host'], 'youtube.com' ) && ! empty( $parts['path'] ) ) {
			if ( preg_match( '#^/(@[a-zA-Z0-9_.-]+|c/[^/?#]+|user/[^/?#]+)$#', $parts['path'] ) ) {
				return 'https://www.youtube.com' . $parts['path'];
			}
		}

		return '';
	}

	private function extract_video_id( $input ) {
		$input = trim( (string) $input );

		if ( empty( $input ) ) {
			return '';
		}

		if ( preg_match( '/^[a-zA-Z0-9_-]{11}$/', $input ) ) {
			return $input;
		}

		$patterns = array(
			'/youtube\.com\/watch\?.*?[?&]?v=([a-zA-Z0-9_-]{11})/i',
			'/youtu\.be\/([a-zA-Z0-9_-]{11})/i',
			'/youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/i',
			'/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/i',
			'/youtube\.com\/live\/([a-zA-Z0-9_-]{11})/i',
			'/youtube\.com\/v\/([a-zA-Z0-9_-]{11})/i',
		);

		foreach ( $patterns as $pattern ) {
			if ( preg_match( $pattern, $input, $matches ) ) {
				return $matches[1];
			}
		}

		$parts = wp_parse_url( $input );
		if ( ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $query_args );
			if ( ! empty( $query_args['v'] ) && preg_match( '/^[a-zA-Z0-9_-]{11}$/', $query_args['v'] ) ) {
				return $query_args['v'];
			}
		}

		return '';
	}

	private function get_url_control_value( $control ) {
		if ( is_array( $control ) && ! empty( $control['url'] ) ) {
			return $control['url'];
		}

		if ( is_string( $control ) ) {
			return $control;
		}

		return '';
	}

	private function get_url_control_data( $control, $fallback_url = '' ) {
		$url      = $fallback_url;
		$target   = '_blank';
		$rel_bits = array( 'noopener', 'noreferrer' );

		if ( is_array( $control ) ) {
			if ( ! empty( $control['url'] ) ) {
				$url = $control['url'];
			}

			$target = ! empty( $control['is_external'] ) ? '_blank' : '';

			if ( ! empty( $control['nofollow'] ) ) {
				$rel_bits[] = 'nofollow';
			}
		} elseif ( is_string( $control ) && '' !== trim( $control ) ) {
			$url = trim( $control );
		}

		if ( empty( $url ) ) {
			return array(
				'url'    => '',
				'target' => '',
				'rel'    => '',
			);
		}

		$rel_bits = array_unique( array_filter( $rel_bits ) );

		return array(
			'url'    => $url,
			'target' => $target,
			'rel'    => implode( ' ', $rel_bits ),
		);
	}

	private function get_video_watch_url( $video_id ) {
		return $video_id ? 'https://www.youtube.com/watch?v=' . rawurlencode( $video_id ) : '';
	}

	private function get_embed_host( $settings ) {
		return ! empty( $settings['playlist_youtube_privacy_mode'] ) && 'yes' === $settings['playlist_youtube_privacy_mode']
			? 'https://www.youtube-nocookie.com'
			: 'https://www.youtube.com';
	}

	private function get_channel_url( $channel_id ) {
		return $channel_id ? 'https://www.youtube.com/channel/' . rawurlencode( $channel_id ) : '';
	}

	private function get_playlist_url( $playlist_id ) {
		return $playlist_id ? 'https://www.youtube.com/playlist?list=' . rawurlencode( $playlist_id ) : '';
	}

	private function get_default_playlist_all_url( $settings, $videos ) {
		$source = ! empty( $settings['video_source'] ) ? $settings['video_source'] : 'manual';

		if ( 'playlist' === $source ) {
			$playlist_ids = $this->get_selected_playlist_ids( $settings );
			if ( ! empty( $playlist_ids[0] ) ) {
				return $this->get_playlist_url( $playlist_ids[0] );
			}
		}

		if ( ! empty( $settings['channel_id'] ) ) {
			$channel_url = $this->get_channel_url_from_input( $settings['channel_id'] );
			if ( ! empty( $channel_url ) ) {
				return $channel_url;
			}
		}

		if ( 'manual' === $source ) {
			$header_link = $this->get_url_control_data( isset( $settings['header_link'] ) ? $settings['header_link'] : '' );
			if ( ! empty( $header_link['url'] ) ) {
				return $header_link['url'];
			}

			if ( ! empty( $videos[0]['channel_url'] ) ) {
				return $videos[0]['channel_url'];
			}
		}

		return '';
	}

	private function get_selected_playlist_ids( $settings ) {
		$playlist_ids = array();
		$selected     = ! empty( $settings['selected_playlist_ids'] ) ? $settings['selected_playlist_ids'] : '';

		if ( is_array( $selected ) ) {
			$raw_ids = $selected;
		} else {
			$raw_ids = preg_split( '/[\r\n,]+/', (string) $selected );
		}

		foreach ( (array) $raw_ids as $raw_id ) {
			$playlist_id = $this->extract_playlist_id( $raw_id );
			if ( ! empty( $playlist_id ) ) {
				$playlist_ids[] = $playlist_id;
			}
		}

		return array_values( array_unique( $playlist_ids ) );
	}

	private function render_button_icon( $icon, $fallback = '' ) {
		if ( ! empty( $icon['value'] ) ) {
			\Elementor\Icons_Manager::render_icon(
				$icon,
				array(
					'aria-hidden' => 'true',
				)
			);
			return;
		}

		if ( '' !== $fallback ) {
			echo '<span aria-hidden="true">' . wp_kses_post( $fallback ) . '</span>';
		}
	}

	private function render_action_button_content( $icon, $text ) {
		$this->render_button_icon( $icon );
		echo '<span class="motion-yt-action-label">' . esc_html( $text ) . '</span>';
	}

	private function render_like_count( $count ) {
		if ( '' === $count || null === $count || (int) $count <= 0 ) {
			return;
		}

		echo '<span class="motion-yt-action-count">' . esc_html( $this->format_count( $count ) ) . '</span>';
	}

	private function set_source_notice( $message ) {
		if ( empty( $this->source_notice ) && ! empty( $message ) ) {
			$this->source_notice = $message;
		}
	}

	private function set_cache_status( $status ) {
		if ( ! empty( $status ) ) {
			$this->cache_status = $status;
		}
	}

	private function get_api_client() {
		if ( null === $this->api_client ) {
			$this->api_client = new \Motion_YouTube_Slider_API();
		}

		return $this->api_client;
	}

	private function get_cache_status_message() {
		$last_fetch = get_option( 'motion_yt_vsp_last_fetch', array() );

		if ( ! empty( $last_fetch['time'] ) ) {
			return sprintf(
				/* translators: %s: human-readable time difference, such as "2 hours". */
				esc_html__( 'YouTube cache updated %s ago.', 'motion-yt-slider' ),
				human_time_diff( (int) $last_fetch['time'], current_time( 'timestamp' ) )
			);
		}

		if ( 'cached' === $this->cache_status ) {
			return esc_html__( 'Showing cached YouTube data.', 'motion-yt-slider' );
		}

		if ( 'backup' === $this->cache_status ) {
			return esc_html__( 'Showing backup YouTube data because the latest request failed.', 'motion-yt-slider' );
		}

		return '';
	}

	private function iso8601_duration_to_human( $duration ) {
		try {
			$interval = new \DateInterval( $duration );
		} catch ( \Exception $e ) {
			return '';
		}

		$hours   = (int) $interval->h;
		$minutes = (int) $interval->i;
		$seconds = (int) $interval->s;

		if ( $hours > 0 ) {
			return sprintf( '%d:%02d:%02d', $hours, $minutes, $seconds );
		}

		return sprintf( '%d:%02d', $minutes, $seconds );
	}

	private function duration_seconds_from_iso8601( $duration ) {
		try {
			$interval = new \DateInterval( $duration );
		} catch ( \Exception $e ) {
			return 0;
		}

		return ( $interval->d * DAY_IN_SECONDS ) + ( $interval->h * HOUR_IN_SECONDS ) + ( $interval->i * MINUTE_IN_SECONDS ) + $interval->s;
	}

	private function format_count( $count ) {
		$count = (float) $count;

		if ( $count >= 1000000000 ) {
			return round( $count / 1000000000, 1 ) . 'B';
		}
		if ( $count >= 1000000 ) {
			return round( $count / 1000000, 1 ) . 'M';
		}
		if ( $count >= 1000 ) {
			return round( $count / 1000, 1 ) . 'K';
		}

		return number_format_i18n( $count, 0 );
	}

	private function format_published_meta( $published_at, $view_count = null ) {
		$published = '';
		$views     = '';

		if ( ! empty( $published_at ) ) {
			$timestamp = strtotime( $published_at );
			if ( $timestamp ) {
				$published = sprintf(
					/* translators: %s: human-readable time difference, such as "2 hours". */
					esc_html__( '%s ago', 'motion-yt-slider' ),
					human_time_diff( $timestamp, current_time( 'timestamp' ) )
				);
			}
		}

		if ( null !== $view_count && '' !== $view_count ) {
			$views = $this->format_count( $view_count ) . ' ' . esc_html__( 'views', 'motion-yt-slider' );
		}

		if ( $published && $views ) {
			return $published . ' • ' . $views;
		}

		return $published ? $published : $views;
	}

	private function get_thumbnail_from_snippet( $snippet, $quality = 'high' ) {
		if ( empty( $snippet['thumbnails'] ) || ! is_array( $snippet['thumbnails'] ) ) {
			return '';
		}

		$quality_order = array(
			'maxres'   => array( 'maxres', 'standard', 'high', 'medium', 'default' ),
			'standard' => array( 'standard', 'high', 'medium', 'default' ),
			'high'     => array( 'high', 'medium', 'default' ),
			'medium'   => array( 'medium', 'high', 'default' ),
			'default'  => array( 'default', 'medium', 'high' ),
		);

		$order = ! empty( $quality_order[ $quality ] ) ? $quality_order[ $quality ] : $quality_order['high'];

		foreach ( $order as $key ) {
			if ( ! empty( $snippet['thumbnails'][ $key ]['url'] ) ) {
				return $snippet['thumbnails'][ $key ]['url'];
			}
		}

		return '';
	}

	private function is_elementor_editor_context() {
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

	private function youtube_api_get( $endpoint, $params, $cache_key, $cache_hours = 4, $allow_editor_request = false ) {
		$response     = $this->get_api_client()->request( $endpoint, $params, $cache_key, $cache_hours, $allow_editor_request );
		$cache_status = $this->get_api_client()->get_cache_status();

		if ( ! empty( $cache_status ) ) {
			$this->set_cache_status( $cache_status );
		}

		return $response;
	}

	private function should_allow_editor_api_request( $settings ) {
		if ( ! $this->is_elementor_editor_context() || ! is_user_logged_in() ) {
			return false;
		}

		return (bool) get_transient( 'motion_yt_vsp_editor_update_' . get_current_user_id() );
	}

	private function get_manual_oembed_data( $video_url ) {
		return $this->get_api_client()->get_oembed_data( $video_url );
	}

	private function get_manual_videos( $settings ) {
		$videos = array();

		if ( empty( $settings['manual_videos'] ) || ! is_array( $settings['manual_videos'] ) ) {
			return $videos;
		}

		$use_oembed = ! empty( $settings['manual_auto_oembed'] ) && 'yes' === $settings['manual_auto_oembed'];

		foreach ( $settings['manual_videos'] as $item ) {
			$video_url = isset( $item['video_url'] ) ? $item['video_url'] : '';
			$video_id  = $this->extract_video_id( $video_url );

			if ( empty( $video_id ) ) {
				continue;
			}

			$oembed = $use_oembed ? $this->get_manual_oembed_data( $video_url ) : array();

			$title_link     = $this->get_url_control_data( isset( $item['video_title_url'] ) ? $item['video_title_url'] : '', $this->get_video_watch_url( $video_id ) );
			$publisher_link = $this->get_url_control_data( isset( $item['video_publisher_url'] ) ? $item['video_publisher_url'] : '' );
			$thumbnail_url  = $this->get_url_control_value( isset( $item['video_thumbnail_url'] ) ? $item['video_thumbnail_url'] : '' );
			$title          = ! empty( $item['video_title'] ) ? $item['video_title'] : ( ! empty( $oembed['title'] ) ? $oembed['title'] : '' );
			$publisher      = ! empty( $item['video_publisher'] ) ? $item['video_publisher'] : ( ! empty( $oembed['author_name'] ) ? $oembed['author_name'] : ( ! empty( $settings['header_title'] ) ? $settings['header_title'] : '' ) );

			if ( empty( $publisher_link['url'] ) && ! empty( $oembed['author_url'] ) ) {
				$publisher_link = $this->get_url_control_data( $oembed['author_url'] );
			}

			if ( empty( $thumbnail_url ) && ! empty( $oembed['thumbnail_url'] ) ) {
				$thumbnail_url = $oembed['thumbnail_url'];
			}

			$videos[] = array(
				'video_id'       => $video_id,
				'title'          => $title,
				'title_url'      => $title_link['url'],
				'title_target'   => $title_link['target'],
				'title_rel'      => $title_link['rel'],
				'meta'           => ! empty( $item['video_meta'] ) ? $item['video_meta'] : '',
				'description'    => ! empty( $item['video_description'] ) ? $item['video_description'] : '',
				'duration'       => ! empty( $item['video_duration'] ) ? $item['video_duration'] : '',
				'thumbnail'      => $thumbnail_url ? $thumbnail_url : 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
				'channel_title'  => $publisher,
				'channel_url'    => $publisher_link['url'],
				'channel_target' => $publisher_link['target'],
				'channel_rel'    => $publisher_link['rel'],
				'published_at'   => '',
				'like_count'     => '',
			);
		}

		return $videos;
	}

	private function get_channel_data_from_api( $settings ) {
		$api_key     = ! empty( $settings['api_key'] ) ? trim( $settings['api_key'] ) : '';
		$channel_id  = ! empty( $settings['channel_id'] ) ? $this->sanitize_channel_id( $settings['channel_id'] ) : '';
		$cache_hours = ! empty( $settings['cache_hours'] ) ? (int) $settings['cache_hours'] : 4;
		$allow_editor_request = $this->should_allow_editor_api_request( $settings );

		if ( empty( $api_key ) || empty( $channel_id ) ) {
			$this->set_source_notice( esc_html__( 'YouTube API key or Channel ID is missing.', 'motion-yt-slider' ) );
			return false;
		}

		$cache_key = 'motion_yt_channel_' . md5( $channel_id . '|' . $api_key );

		$response = $this->youtube_api_get(
			'channels',
			array(
				'part' => 'snippet,statistics,contentDetails',
				'id'   => $channel_id,
				'key'  => $api_key,
			),
			$cache_key,
			$cache_hours,
			$allow_editor_request
		);

		if ( empty( $response['success'] ) ) {
			if ( ! empty( $response['backup']['items'][0] ) ) {
				$this->set_cache_status( 'backup' );
				$this->set_source_notice( esc_html__( 'Using cached channel data because the latest YouTube API request failed.', 'motion-yt-slider' ) );
				return $response['backup']['items'][0];
			}
			$this->set_source_notice( ! empty( $response['message'] ) ? $response['message'] : esc_html__( 'Channel API request failed.', 'motion-yt-slider' ) );
			return array(
				'api_error' => ! empty( $response['message'] ) ? $response['message'] : esc_html__( 'Channel API request failed.', 'motion-yt-slider' ),
			);
		}

		$data = $response['data'];

		if ( empty( $data['items'][0] ) ) {
			$this->set_source_notice( esc_html__( 'No channel found for this Channel ID.', 'motion-yt-slider' ) );
			return array(
				'api_error' => esc_html__( 'No channel found for this Channel ID.', 'motion-yt-slider' ),
			);
		}

		return $data['items'][0];
	}

	private function get_playlist_candidate_limit( $settings ) {
		$max_videos = ! empty( $settings['max_videos'] ) ? max( 1, min( 50, (int) $settings['max_videos'] ) ) : 12;

		return max( 50, min( 100, $max_videos * 2 ) );
	}

	private function get_playlist_items_from_api( $settings, $source_playlist_id, $max_results = null, $suppress_source_notice = false ) {
		$api_key     = ! empty( $settings['api_key'] ) ? trim( $settings['api_key'] ) : '';
		$max_videos  = null !== $max_results ? (int) $max_results : ( ! empty( $settings['max_videos'] ) ? (int) $settings['max_videos'] : 12 );
		$max_videos  = max( 1, min( 200, $max_videos ) );
		$cache_hours = ! empty( $settings['cache_hours'] ) ? (int) $settings['cache_hours'] : 4;
		$allow_editor_request = $this->should_allow_editor_api_request( $settings );

		if ( empty( $api_key ) || empty( $source_playlist_id ) ) {
			if ( ! $suppress_source_notice ) {
				$this->set_source_notice( esc_html__( 'YouTube API key or Playlist ID is missing.', 'motion-yt-slider' ) );
			}
			return false;
		}

		$items      = array();
		$page_token = '';

		do {
			$remaining = $max_videos - count( $items );
			if ( $remaining <= 0 ) {
				break;
			}

			$params = array(
				'part'       => 'snippet,contentDetails',
				'playlistId' => $source_playlist_id,
				'maxResults' => min( 50, $remaining ),
				'key'        => $api_key,
			);

			if ( ! empty( $page_token ) ) {
				$params['pageToken'] = $page_token;
			}

			$cache_key = 'motion_yt_playlist_items_' . md5( $source_playlist_id . '|' . $api_key . '|' . $max_videos . '|' . $page_token );

			$response = $this->youtube_api_get(
				'playlistItems',
				$params,
				$cache_key,
				$cache_hours,
				$allow_editor_request
			);

			if ( empty( $response['success'] ) ) {
				if ( ! empty( $response['backup']['items'] ) ) {
					$this->set_cache_status( 'backup' );
					if ( ! $suppress_source_notice ) {
						$this->set_source_notice( esc_html__( 'Using cached playlist data because the latest YouTube API request failed.', 'motion-yt-slider' ) );
					}
					$items = array_merge( $items, $response['backup']['items'] );
					break;
				}

				if ( ! $suppress_source_notice ) {
					$this->set_source_notice( ! empty( $response['message'] ) ? $response['message'] : esc_html__( 'Playlist API request failed.', 'motion-yt-slider' ) );
				}

				return ! empty( $items ) ? $items : false;
			}

			$data = $response['data'];

			if ( ! empty( $data['items'] ) && is_array( $data['items'] ) ) {
				$items = array_merge( $items, $data['items'] );
			}

			$page_token = ! empty( $data['nextPageToken'] ) ? $data['nextPageToken'] : '';
		} while ( ! empty( $page_token ) && count( $items ) < $max_videos );

		if ( empty( $items ) ) {
			if ( ! $suppress_source_notice ) {
				$this->set_source_notice( esc_html__( 'No videos found in this playlist.', 'motion-yt-slider' ) );
			}
			return false;
		}

		return array_slice( $items, 0, $max_videos );
	}

	private function get_combined_playlist_items_from_api( $settings, $playlist_ids ) {
		$max_videos = ! empty( $settings['max_videos'] ) ? max( 1, min( 50, (int) $settings['max_videos'] ) ) : 12;
		$playlist_ids = array_values( array_unique( array_filter( (array) $playlist_ids ) ) );

		if ( empty( $playlist_ids ) ) {
			$this->set_source_notice( esc_html__( 'Playlist ID is missing.', 'motion-yt-slider' ) );
			return false;
		}

		$candidate_limit = $this->get_playlist_candidate_limit( $settings );

		if ( 1 === count( $playlist_ids ) ) {
			return $this->get_playlist_items_from_api( $settings, $playlist_ids[0], $candidate_limit );
		}

		$combined_items = array();
		$seen_video_ids = array();

		foreach ( $playlist_ids as $playlist_id ) {
			$playlist_items = $this->get_playlist_items_from_api( $settings, $playlist_id, $candidate_limit, true );

			if ( empty( $playlist_items ) || ! is_array( $playlist_items ) ) {
				continue;
			}

			foreach ( $playlist_items as $item ) {
				$video_id = ! empty( $item['contentDetails']['videoId'] ) ? $item['contentDetails']['videoId'] : '';

				if ( empty( $video_id ) || isset( $seen_video_ids[ $video_id ] ) ) {
					continue;
				}

				$seen_video_ids[ $video_id ] = true;
				$item['_motion_playlist_id'] = $playlist_id;
				$combined_items[] = $item;
			}
		}

		if ( empty( $combined_items ) ) {
			$this->set_source_notice( esc_html__( 'No videos found in the selected playlists.', 'motion-yt-slider' ) );
			return false;
		}

		return $combined_items;
	}

	private function allocate_combined_playlist_videos( $videos_by_playlist, $playlist_ids, $max_videos ) {
		$playlist_ids = array_values( array_unique( array_filter( (array) $playlist_ids ) ) );
		$max_videos   = max( 1, min( 50, (int) $max_videos ) );

		if ( empty( $playlist_ids ) ) {
			return array();
		}

		if ( 1 === count( $playlist_ids ) ) {
			return array_slice( ! empty( $videos_by_playlist[ $playlist_ids[0] ] ) ? $videos_by_playlist[ $playlist_ids[0] ] : array(), 0, $max_videos );
		}

		$playlist_count = count( $playlist_ids );
		$base_count     = (int) floor( $max_videos / $playlist_count );
		$remaining      = $max_videos - ( $base_count * $playlist_count );
		$allocations    = array();

		foreach ( $playlist_ids as $playlist_id ) {
			$available = ! empty( $videos_by_playlist[ $playlist_id ] ) ? count( $videos_by_playlist[ $playlist_id ] ) : 0;
			$take      = min( $base_count, $available );

			$allocations[ $playlist_id ] = $take;
			$remaining += max( 0, $base_count - $take );
		}

		while ( $remaining > 0 ) {
			$added = false;

			foreach ( $playlist_ids as $playlist_id ) {
				$available = ! empty( $videos_by_playlist[ $playlist_id ] ) ? count( $videos_by_playlist[ $playlist_id ] ) : 0;

				if ( $allocations[ $playlist_id ] >= $available ) {
					continue;
				}

				$allocations[ $playlist_id ]++;
				$remaining--;
				$added = true;

				if ( $remaining <= 0 ) {
					break;
				}
			}

			if ( ! $added ) {
				break;
			}
		}

		$videos = array();

		foreach ( $playlist_ids as $playlist_id ) {
			if ( empty( $allocations[ $playlist_id ] ) || empty( $videos_by_playlist[ $playlist_id ] ) ) {
				continue;
			}

			$videos = array_merge(
				$videos,
				array_slice( $videos_by_playlist[ $playlist_id ], 0, $allocations[ $playlist_id ] )
			);
		}

		return array_slice( $videos, 0, $max_videos );
	}

	private function get_video_details_from_api( $settings, $video_ids ) {
		$api_key     = ! empty( $settings['api_key'] ) ? trim( $settings['api_key'] ) : '';
		$cache_hours = ! empty( $settings['cache_hours'] ) ? (int) $settings['cache_hours'] : 4;
		$allow_editor_request = $this->should_allow_editor_api_request( $settings );

		$video_ids = array_filter( array_unique( array_map( 'trim', (array) $video_ids ) ) );

		if ( empty( $api_key ) || empty( $video_ids ) ) {
			$this->set_source_notice( esc_html__( 'YouTube API key or video IDs are missing.', 'motion-yt-slider' ) );
			return false;
		}

		$all_items = array();
		$chunks    = array_chunk( $video_ids, 50 );

		foreach ( $chunks as $chunk ) {
			$cache_key = 'motion_yt_video_details_' . md5( implode( ',', $chunk ) . '|' . $api_key );

			$response = $this->youtube_api_get(
				'videos',
				array(
					'part' => 'snippet,statistics,contentDetails',
					'id'   => implode( ',', $chunk ),
					'key'  => $api_key,
				),
				$cache_key,
				$cache_hours,
				$allow_editor_request
			);

			if ( empty( $response['success'] ) ) {
				if ( ! empty( $response['backup']['items'] ) ) {
					$this->set_cache_status( 'backup' );
					$this->set_source_notice( esc_html__( 'Using cached video details because the latest YouTube API request failed.', 'motion-yt-slider' ) );
					$all_items = array_merge( $all_items, $response['backup']['items'] );
					continue;
				}

				if ( empty( $all_items ) ) {
					$this->set_source_notice( ! empty( $response['message'] ) ? $response['message'] : esc_html__( 'Video details API request failed.', 'motion-yt-slider' ) );
					return false;
				}

				continue;
			}

			$data = $response['data'];

			if ( ! empty( $data['items'] ) && is_array( $data['items'] ) ) {
				$all_items = array_merge( $all_items, $data['items'] );
			}
		}

		if ( empty( $all_items ) ) {
			$this->set_source_notice( esc_html__( 'No public video details were returned by YouTube.', 'motion-yt-slider' ) );
			return false;
		}

		return $all_items;
	}

	private function get_api_videos( $settings ) {
		$source            = ! empty( $settings['video_source'] ) ? $settings['video_source'] : 'manual';
		$thumbnail_quality = ! empty( $settings['api_thumbnail_quality'] ) ? $settings['api_thumbnail_quality'] : 'high';
		$max_videos        = ! empty( $settings['max_videos'] ) ? max( 1, min( 50, (int) $settings['max_videos'] ) ) : 12;

		if ( 'manual' === $source ) {
			return array();
		}

		$playlist_id  = '';
		$playlist_ids = array();

		if ( 'channel_content' === $source ) {
			$channel_data = $this->get_channel_data_from_api( $settings );

			if ( empty( $channel_data['contentDetails']['relatedPlaylists']['uploads'] ) ) {
				$this->set_source_notice( esc_html__( 'No upload playlist was found for this channel.', 'motion-yt-slider' ) );
				return false;
			}
			$playlist_id = $channel_data['contentDetails']['relatedPlaylists']['uploads'];
		} elseif ( 'playlist' === $source ) {
			$playlist_ids = $this->get_selected_playlist_ids( $settings );
		}

		if ( 'playlist' === $source && empty( $playlist_ids ) ) {
			$this->set_source_notice( esc_html__( 'Playlist ID is missing.', 'motion-yt-slider' ) );
			return false;
		}

		if ( 'channel_content' === $source && empty( $playlist_id ) ) {
			$this->set_source_notice( esc_html__( 'Playlist ID is missing.', 'motion-yt-slider' ) );
			return false;
		}

		$playlist_items = 'playlist' === $source
			? $this->get_combined_playlist_items_from_api( $settings, $playlist_ids )
			: $this->get_playlist_items_from_api( $settings, $playlist_id );
		if ( empty( $playlist_items ) || ! is_array( $playlist_items ) ) {
			return false;
		}

		$video_ids = array();
		foreach ( $playlist_items as $item ) {
			if ( ! empty( $item['contentDetails']['videoId'] ) ) {
				$video_ids[] = $item['contentDetails']['videoId'];
			}
		}

		$video_details = $this->get_video_details_from_api( $settings, $video_ids );
		if ( empty( $video_details ) || ! is_array( $video_details ) ) {
			$this->set_source_notice( esc_html__( 'No video details were available for this source.', 'motion-yt-slider' ) );
			return false;
		}

		$details_map = array();
		foreach ( $video_details as $video ) {
			if ( ! empty( $video['id'] ) ) {
				$details_map[ $video['id'] ] = $video;
			}
		}

		$videos              = array();
		$videos_by_playlist  = array();
		$is_multi_playlist   = 'playlist' === $source && count( $playlist_ids ) > 1;

		if ( $is_multi_playlist ) {
			foreach ( $playlist_ids as $selected_playlist_id ) {
				$videos_by_playlist[ $selected_playlist_id ] = array();
			}
		}

		foreach ( $playlist_items as $item ) {
			$video_id = ! empty( $item['contentDetails']['videoId'] ) ? $item['contentDetails']['videoId'] : '';
			if ( empty( $video_id ) || empty( $details_map[ $video_id ] ) ) {
				continue;
			}

			$detail            = $details_map[ $video_id ];
			$duration          = ! empty( $detail['contentDetails']['duration'] ) ? $detail['contentDetails']['duration'] : '';
			$duration_seconds  = $this->duration_seconds_from_iso8601( $duration );
			$enable_videos     = ! empty( $settings['enable_videos'] ) && 'yes' === $settings['enable_videos'];
			$enable_shorts     = ! empty( $settings['enable_shorts'] ) && 'yes' === $settings['enable_shorts'];
			$is_short          = ( $duration_seconds > 0 && $duration_seconds <= 90 );

			if ( 'channel_content' === $source ) {
				if ( ! $enable_videos && ! $enable_shorts ) {
					continue;
				}

				if ( $enable_videos && ! $enable_shorts && $is_short ) {
					continue;
				}

				if ( ! $enable_videos && $enable_shorts && ! $is_short ) {
					continue;
				}
			}

			$thumbnail = $this->get_thumbnail_from_snippet(
				! empty( $detail['snippet'] ) ? $detail['snippet'] : array(),
				$thumbnail_quality
			);

			$title_link   = $this->get_url_control_data( $this->get_video_watch_url( $video_id ) );
			$channel_link = $this->get_url_control_data( ! empty( $detail['snippet']['channelId'] ) ? $this->get_channel_url( $detail['snippet']['channelId'] ) : '' );

			$video_data = array(
				'video_id'       => $video_id,
				'title'          => ! empty( $detail['snippet']['title'] ) ? $detail['snippet']['title'] : '',
				'title_url'      => $title_link['url'],
				'title_target'   => $title_link['target'],
				'title_rel'      => $title_link['rel'],
				'meta'           => $this->format_published_meta(
					! empty( $detail['snippet']['publishedAt'] ) ? $detail['snippet']['publishedAt'] : '',
					isset( $detail['statistics']['viewCount'] ) ? $detail['statistics']['viewCount'] : null
				),
				'description'    => ! empty( $detail['snippet']['description'] ) ? $detail['snippet']['description'] : '',
				'duration'       => $this->iso8601_duration_to_human( $duration ),
				'thumbnail'      => $thumbnail,
				'channel_title'  => ! empty( $detail['snippet']['channelTitle'] ) ? $detail['snippet']['channelTitle'] : '',
				'channel_url'    => $channel_link['url'],
				'channel_target' => $channel_link['target'],
				'channel_rel'    => $channel_link['rel'],
				'published_at'   => ! empty( $detail['snippet']['publishedAt'] ) ? $detail['snippet']['publishedAt'] : '',
				'like_count'     => isset( $detail['statistics']['likeCount'] ) ? $detail['statistics']['likeCount'] : '',
			);

			if ( $is_multi_playlist ) {
				$item_playlist_id = ! empty( $item['_motion_playlist_id'] ) ? $item['_motion_playlist_id'] : '';
				if ( isset( $videos_by_playlist[ $item_playlist_id ] ) ) {
					$videos_by_playlist[ $item_playlist_id ][] = $video_data;
				}
				continue;
			}

			$videos[] = $video_data;
		}

		if ( $is_multi_playlist ) {
			return $this->allocate_combined_playlist_videos( $videos_by_playlist, $playlist_ids, $max_videos );
		}

		return array_slice( $videos, 0, $max_videos );
	}

	private function build_videos_data( $settings ) {
		$videos = array();

		if ( 'manual' === $settings['video_source'] ) {
			$videos = $this->get_manual_videos( $settings );
		} else {
			$api_videos = $this->get_api_videos( $settings );

			if ( ! empty( $api_videos ) && is_array( $api_videos ) ) {
				$videos = $api_videos;
			} else {
				$videos = $this->get_manual_videos( $settings );

				if ( empty( $videos ) && $this->is_elementor_editor_context() ) {
					$this->set_source_notice( esc_html__( 'Editor preview is showing placeholder videos because no cached YouTube data exists yet. The frontend will use your configured YouTube source.', 'motion-yt-slider' ) );
					$videos = $this->get_editor_placeholder_videos();
				}
			}
		}

		return array_values( array_filter( $videos ) );
	}

	private function get_editor_placeholder_videos() {
		$items = array(
			array(
				'id'       => 'dQw4w9WgXcQ',
				'title'    => esc_html__( 'Editor Preview Video 1', 'motion-yt-slider' ),
				'meta'     => esc_html__( 'Preview data', 'motion-yt-slider' ),
				'duration' => '3:32',
			),
			array(
				'id'       => 'ysz5S6PUM-U',
				'title'    => esc_html__( 'Editor Preview Video 2', 'motion-yt-slider' ),
				'meta'     => esc_html__( 'Preview data', 'motion-yt-slider' ),
				'duration' => '1:00',
			),
			array(
				'id'       => 'ScMzIvxBSi4',
				'title'    => esc_html__( 'Editor Preview Video 3', 'motion-yt-slider' ),
				'meta'     => esc_html__( 'Preview data', 'motion-yt-slider' ),
				'duration' => '1:14',
			),
		);
		$videos = array();

		foreach ( $items as $item ) {
			$title_link = $this->get_url_control_data( $this->get_video_watch_url( $item['id'] ) );
			$videos[]   = array(
				'video_id'       => $item['id'],
				'title'          => $item['title'],
				'title_url'      => $title_link['url'],
				'title_target'   => $title_link['target'],
				'title_rel'      => $title_link['rel'],
				'meta'           => $item['meta'],
				'description'    => esc_html__( 'Placeholder preview item for Elementor editor styling.', 'motion-yt-slider' ),
				'duration'       => $item['duration'],
				'thumbnail'      => 'https://i.ytimg.com/vi/' . $item['id'] . '/hqdefault.jpg',
				'channel_title'  => esc_html__( 'Motion YouTube Slider', 'motion-yt-slider' ),
				'channel_url'    => '',
				'channel_target' => '',
				'channel_rel'    => '',
				'published_at'   => '',
			);
		}

		return $videos;
	}

	private function get_header_data( $settings, $videos ) {
		$header = array(
			'logo'        => '',
			'title'       => '',
			'video_count' => count( $videos ),
			'subscribers' => '',
			'views'       => '',
			'url'         => '',
			'target'      => '',
			'rel'         => '',
		);

		if ( 'manual' === $settings['video_source'] ) {
			$header_link = $this->get_url_control_data( isset( $settings['header_link'] ) ? $settings['header_link'] : '' );

			$header['logo']        = ! empty( $settings['header_logo']['url'] ) ? $settings['header_logo']['url'] : '';
			$header['title']       = ! empty( $settings['header_title'] ) ? $settings['header_title'] : '';
			$header['video_count'] = ! empty( $settings['header_total_videos'] ) ? $settings['header_total_videos'] : count( $videos );
			$header['subscribers'] = ! empty( $settings['header_subscribers'] ) ? $settings['header_subscribers'] : '';
			$header['views']       = ! empty( $settings['header_views'] ) ? $settings['header_views'] : '';
			$header['url']         = $header_link['url'];
			$header['target']      = $header_link['target'];
			$header['rel']         = $header_link['rel'];
			return $header;
		}

		if ( ! empty( $settings['api_key'] ) && ! empty( $settings['channel_id'] ) ) {
			$channel_id = $this->sanitize_channel_id( $settings['channel_id'] );
			if ( ! empty( $channel_id ) ) {
				$header_link      = $this->get_url_control_data( $this->get_channel_url( $channel_id ) );
				$header['url']    = $header_link['url'];
				$header['target'] = $header_link['target'];
				$header['rel']    = $header_link['rel'];
			}

			$channel_data = $this->get_channel_data_from_api( $settings );

			if ( ! empty( $channel_data ) && empty( $channel_data['api_error'] ) ) {
				if ( ! empty( $channel_data['snippet']['title'] ) ) {
					$header['title'] = $channel_data['snippet']['title'];
				}

				if ( ! empty( $channel_data['snippet']['thumbnails']['high']['url'] ) ) {
					$header['logo'] = $channel_data['snippet']['thumbnails']['high']['url'];
				} elseif ( ! empty( $channel_data['snippet']['thumbnails']['default']['url'] ) ) {
					$header['logo'] = $channel_data['snippet']['thumbnails']['default']['url'];
				}

				if ( isset( $channel_data['statistics']['videoCount'] ) ) {
					$header['video_count'] = $this->format_count( $channel_data['statistics']['videoCount'] );
				}

				if ( isset( $channel_data['statistics']['subscriberCount'] ) ) {
					$header['subscribers'] = $this->format_count( $channel_data['statistics']['subscriberCount'] );
				}

				if ( isset( $channel_data['statistics']['viewCount'] ) ) {
					$header['views'] = $this->format_count( $channel_data['statistics']['viewCount'] );
				}
			}
		}

		if ( empty( $header['title'] ) && ! empty( $videos[0]['channel_title'] ) ) {
			$header['title'] = $videos[0]['channel_title'];
		}

		return $header;
	}

	private function render_playlist_header( $settings, $videos ) {
		if ( empty( $settings['show_header'] ) || 'yes' !== $settings['show_header'] ) {
			return;
		}

		$header = $this->get_header_data( $settings, $videos );

		$show_logo        = ! empty( $settings['show_header_logo'] ) && 'yes' === $settings['show_header_logo'] && ! empty( $header['logo'] );
		$show_title       = ! empty( $settings['show_header_title'] ) && 'yes' === $settings['show_header_title'] && ! empty( $header['title'] );
		$show_video_count = ! empty( $settings['show_header_total_videos'] ) && 'yes' === $settings['show_header_total_videos'] && '' !== $header['video_count'];
		$show_subscribers = ! empty( $settings['show_header_subscribers'] ) && 'yes' === $settings['show_header_subscribers'] && '' !== $header['subscribers'];
		$show_views       = ! empty( $settings['show_header_views'] ) && 'yes' === $settings['show_header_views'] && '' !== $header['views'];

		if ( ! $show_logo && ! $show_title && ! $show_video_count && ! $show_subscribers && ! $show_views ) {
			return;
		}

		$use_header_link = ! empty( $settings['show_header_link'] ) && 'yes' === $settings['show_header_link'] && ! empty( $header['url'] );
		?>
		<?php if ( $use_header_link ) : ?>
			<a class="motion-yt-dynamic-header" href="<?php echo esc_url( $header['url'] ); ?>"<?php echo ! empty( $header['target'] ) ? ' target="' . esc_attr( $header['target'] ) . '"' : ''; ?><?php echo ! empty( $header['rel'] ) ? ' rel="' . esc_attr( $header['rel'] ) . '"' : ''; ?>>
		<?php else : ?>
			<div class="motion-yt-dynamic-header">
		<?php endif; ?>
			<?php if ( $show_logo ) : ?>
				<div class="motion-yt-header-logo">
					<img src="<?php echo esc_url( $header['logo'] ); ?>" alt="<?php echo esc_attr( $header['title'] ); ?>" loading="lazy">
				</div>
			<?php endif; ?>

			<div class="motion-yt-header-content">
				<?php if ( $show_title ) : ?>
					<h3 class="motion-yt-header-title"><?php echo esc_html( $header['title'] ); ?></h3>
				<?php endif; ?>

				<?php if ( $show_video_count || $show_subscribers || $show_views ) : ?>
					<div class="motion-yt-header-stats">
						<?php if ( $show_video_count ) : ?>
							<span class="motion-yt-header-stat"><strong><?php echo esc_html( $header['video_count'] ); ?></strong> <?php esc_html_e( 'Videos', 'motion-yt-slider' ); ?></span>
						<?php endif; ?>
						<?php if ( $show_subscribers ) : ?>
							<span class="motion-yt-header-stat"><strong><?php echo esc_html( $header['subscribers'] ); ?></strong> <?php esc_html_e( 'Subscribers', 'motion-yt-slider' ); ?></span>
						<?php endif; ?>
						<?php if ( $show_views ) : ?>
							<span class="motion-yt-header-stat"><strong><?php echo esc_html( $header['views'] ); ?></strong> <?php esc_html_e( 'Views', 'motion-yt-slider' ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php if ( $use_header_link ) : ?>
			</a>
		<?php else : ?>
			</div>
		<?php endif; ?>
		<?php
	}

	private function render_playlist_mode( $videos, $settings, $widget_id ) {
		$first                = ! empty( $videos[0] ) ? $videos[0] : false;
		$visible_desktop      = ! empty( $settings['playlist_visible_desktop'] ) ? (int) $settings['playlist_visible_desktop'] : 3;
		$visible_tablet       = ! empty( $settings['playlist_visible_tablet'] ) ? (int) $settings['playlist_visible_tablet'] : 2;
		$visible_mobile       = ! empty( $settings['playlist_visible_mobile'] ) ? (int) $settings['playlist_visible_mobile'] : 1;
		$playlist_skin        = ! empty( $settings['playlist_skin'] ) ? $settings['playlist_skin'] : 'youtube_dark';
		if ( in_array( $playlist_skin, array( 'minimal', 'custom' ), true ) ) {
			$playlist_skin = 'youtube_dark';
		}
		$playlist_type        = ! empty( $settings['playlist_nav_type'] ) ? $settings['playlist_nav_type'] : 'scroll';
		$playlist_slide_style = ! empty( $settings['playlist_slide_style'] ) ? $settings['playlist_slide_style'] : 'horizontal';
		$playlist_nav_position = ! empty( $settings['playlist_nav_position'] ) ? $settings['playlist_nav_position'] : 'outside';
		$open_video_in        = ! empty( $settings['playlist_open_video_in'] ) ? $settings['playlist_open_video_in'] : ( ! empty( $settings['playlist_enable_lightbox'] ) && 'yes' === $settings['playlist_enable_lightbox'] ? 'lightbox' : 'inline' );
		$playlist_lightbox    = 'slider' === $playlist_type && 'lightbox' === $open_video_in;
		$playback_behavior    = ! empty( $settings['playlist_playback_behavior'] ) ? $settings['playlist_playback_behavior'] : 'autoplay';
		$autoplay_next        = ! empty( $settings['playlist_autoplay_next'] ) && 'yes' === $settings['playlist_autoplay_next'] && 'inline' === $open_video_in && 'autoplay' === $playback_behavior;
		$playlist_all_text    = ! empty( $settings['playlist_all_playlists_text'] ) ? $settings['playlist_all_playlists_text'] : esc_html__( 'See All Playlists', 'motion-yt-slider' );
		$playlist_all_link    = $this->get_url_control_data(
			isset( $settings['playlist_all_playlists_url'] ) ? $settings['playlist_all_playlists_url'] : '',
			$this->get_default_playlist_all_url( $settings, $videos )
		);
		$playlist_all_url     = $playlist_all_link['url'];
		$show_count_label     = ! empty( $settings['playlist_show_count_label'] ) && 'yes' === $settings['playlist_show_count_label'];
		$show_like            = ! empty( $settings['playlist_show_like_btn'] ) && 'yes' === $settings['playlist_show_like_btn'];
		$show_like_count      = ! empty( $settings['playlist_show_like_count'] ) && 'yes' === $settings['playlist_show_like_count'];
		$show_share           = ! empty( $settings['playlist_show_share_btn'] ) && 'yes' === $settings['playlist_show_share_btn'];
		$show_subscribe       = ! empty( $settings['playlist_show_subscribe_btn'] ) && 'yes' === $settings['playlist_show_subscribe_btn'];
		$show_publisher       = ! empty( $settings['playlist_show_publisher'] ) && 'yes' === $settings['playlist_show_publisher'];
		$show_video_meta      = ! empty( $settings['playlist_show_video_meta'] ) && 'yes' === $settings['playlist_show_video_meta'];
		$show_duration        = ! empty( $settings['playlist_show_duration'] ) && 'yes' === $settings['playlist_show_duration'];
		$show_description     = ! empty( $settings['playlist_show_description'] ) && 'yes' === $settings['playlist_show_description'];
		$show_search          = ! empty( $settings['playlist_show_search'] ) && 'yes' === $settings['playlist_show_search'];
		$search_placeholder   = ! empty( $settings['playlist_search_placeholder'] ) ? $settings['playlist_search_placeholder'] : esc_html__( 'Search videos...', 'motion-yt-slider' );
		$description_lines    = ! empty( $settings['playlist_description_lines'] ) ? max( 1, (int) $settings['playlist_description_lines'] ) : 3;
		$like_action          = ! empty( $settings['playlist_like_action'] ) ? $settings['playlist_like_action'] : 'open_youtube';
		$like_text            = ! empty( $settings['playlist_like_text'] ) ? $settings['playlist_like_text'] : esc_html__( 'Like', 'motion-yt-slider' );
		$liked_text           = ! empty( $settings['playlist_liked_text'] ) ? $settings['playlist_liked_text'] : esc_html__( 'Liked', 'motion-yt-slider' );
		$share_text           = ! empty( $settings['playlist_share_text'] ) ? $settings['playlist_share_text'] : esc_html__( 'Share', 'motion-yt-slider' );
		$subscribe_text       = ! empty( $settings['playlist_subscribe_text'] ) ? $settings['playlist_subscribe_text'] : esc_html__( 'Subscribe', 'motion-yt-slider' );
		$subscribed_text      = ! empty( $settings['playlist_subscribed_text'] ) ? $settings['playlist_subscribed_text'] : esc_html__( 'Subscribed', 'motion-yt-slider' );
		$subscribe_position   = ! empty( $settings['playlist_subscribe_position'] ) ? $settings['playlist_subscribe_position'] : 'bottom';
		$subscribe_link       = $this->get_url_control_data( isset( $settings['playlist_subscribe_url'] ) ? $settings['playlist_subscribe_url'] : '' );
		$channel_id           = ! empty( $settings['channel_id'] ) ? $this->sanitize_channel_id( $settings['channel_id'] ) : '';
		$subscribe_url        = ! empty( $subscribe_link['url'] ) ? $subscribe_link['url'] : ( $channel_id ? 'https://www.youtube.com/channel/' . $channel_id . '?sub_confirmation=1' : '' );
		$embed_host           = $this->get_embed_host( $settings );

		if ( empty( $first ) ) {
			return;
		}

		$layout_classes = array(
			'motion-yt-playlist-layout',
			'motion-yt-playlist-layout-' . sanitize_html_class( $playlist_type ),
			'motion-yt-skin-' . sanitize_html_class( $playlist_skin ),
		);

		if ( 'slider' === $playlist_type ) {
			$layout_classes[] = 'motion-yt-playlist-slide-style-' . sanitize_html_class( $playlist_slide_style );
			$layout_classes[] = 'motion-yt-playlist-nav-' . sanitize_html_class( in_array( $playlist_nav_position, array( 'inside', 'outside' ), true ) ? $playlist_nav_position : 'outside' );
		}

		if ( $playlist_lightbox ) {
			$layout_classes[] = 'motion-yt-playlist-lightbox';
		}
		?>
		<div
			class="<?php echo esc_attr( implode( ' ', $layout_classes ) ); ?>"
			data-playlist-visible-desktop="<?php echo esc_attr( $visible_desktop ); ?>"
			data-playlist-visible-tablet="<?php echo esc_attr( $visible_tablet ); ?>"
			data-playlist-visible-mobile="<?php echo esc_attr( $visible_mobile ); ?>"
			data-playlist-nav-type="<?php echo esc_attr( $playlist_type ); ?>"
			data-playlist-lightbox="<?php echo esc_attr( $playlist_lightbox ? 'yes' : 'no' ); ?>"
			data-open-video-in="<?php echo esc_attr( $open_video_in ); ?>"
			data-playback-behavior="<?php echo esc_attr( $playback_behavior ); ?>"
			data-autoplay-next="<?php echo esc_attr( $autoplay_next ? 'yes' : 'no' ); ?>"
			data-embed-host="<?php echo esc_url( $embed_host ); ?>"
			data-show-duration="<?php echo esc_attr( $show_duration ? 'yes' : 'no' ); ?>"
		>
			<div class="motion-yt-playlist-mode-header">
				<?php $this->render_playlist_header( $settings, $videos ); ?>
				<?php if ( $show_subscribe && ! empty( $subscribe_url ) && 'top_right' === $subscribe_position ) : ?>
					<div class="motion-yt-playlist-header-actions">
						<button type="button" class="motion-yt-subscribe-btn" data-action="subscribe" data-subscribe-url="<?php echo esc_attr( $subscribe_url ); ?>" data-default-text="<?php echo esc_attr( $subscribe_text ); ?>" data-subscribed-text="<?php echo esc_attr( $subscribed_text ); ?>" aria-pressed="false"><?php $this->render_action_button_content( isset( $settings['playlist_subscribe_icon'] ) ? $settings['playlist_subscribe_icon'] : array(), $subscribe_text ); ?></button>
					</div>
				<?php endif; ?>
			</div>

			<div class="motion-yt-playlist-body">
				<?php if ( ! $playlist_lightbox ) : ?>
					<div class="motion-yt-main-player-wrap">
						<div class="motion-yt-main-player-stage" data-current-video-id="<?php echo esc_attr( $first['video_id'] ); ?>">
							<?php
							/* translators: %s: video title. */
							$main_player_aria_label = sprintf( __( 'Play video: %s', 'motion-yt-slider' ), $first['title'] );
							?>
							<div
								class="motion-yt-main-player-thumb motion-yt-video-launcher"
								role="button"
								tabindex="0"
								data-video-id="<?php echo esc_attr( $first['video_id'] ); ?>"
								data-player-context="inline"
								data-widget-id="<?php echo esc_attr( $widget_id ); ?>"
								aria-label="<?php echo esc_attr( $main_player_aria_label ); ?>"
							>
								<img src="<?php echo esc_url( $first['thumbnail'] ); ?>" alt="<?php echo esc_attr( $first['title'] ); ?>" loading="eager" decoding="async" fetchpriority="high">
								<span class="motion-yt-play-icon">&#9658;</span>
								<?php if ( $show_duration && ! empty( $first['duration'] ) ) : ?>
									<span class="motion-yt-duration"><?php echo esc_html( $first['duration'] ); ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="motion-yt-main-info">
							<h3 class="motion-yt-main-title" aria-live="polite">
								<?php if ( ! empty( $first['title_url'] ) ) : ?>
									<a class="motion-yt-main-title-link" href="<?php echo esc_url( $first['title_url'] ); ?>"<?php echo ! empty( $first['title_target'] ) ? ' target="' . esc_attr( $first['title_target'] ) . '"' : ''; ?><?php echo ! empty( $first['title_rel'] ) ? ' rel="' . esc_attr( $first['title_rel'] ) . '"' : ''; ?>><?php echo esc_html( $first['title'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $first['title'] ); ?>
								<?php endif; ?>
							</h3>

							<?php if ( ( $show_publisher && ! empty( $first['channel_title'] ) ) || ( $show_video_meta && ! empty( $first['meta'] ) ) ) : ?>
								<div class="motion-yt-main-channel-row">
									<?php if ( $show_publisher && ! empty( $first['channel_title'] ) ) : ?>
										<?php if ( ! empty( $first['channel_url'] ) ) : ?>
											<a class="motion-yt-main-channel" href="<?php echo esc_url( $first['channel_url'] ); ?>"<?php echo ! empty( $first['channel_target'] ) ? ' target="' . esc_attr( $first['channel_target'] ) . '"' : ''; ?><?php echo ! empty( $first['channel_rel'] ) ? ' rel="' . esc_attr( $first['channel_rel'] ) . '"' : ''; ?>><?php echo esc_html( $first['channel_title'] ); ?></a>
										<?php else : ?>
											<span class="motion-yt-main-channel"><?php echo esc_html( $first['channel_title'] ); ?></span>
										<?php endif; ?>
									<?php endif; ?>
									<?php if ( $show_publisher && ! empty( $first['channel_title'] ) && $show_video_meta && ! empty( $first['meta'] ) ) : ?>
										<span class="motion-yt-main-dot">&bull;</span>
									<?php endif; ?>
									<?php if ( $show_video_meta && ! empty( $first['meta'] ) ) : ?>
										<span class="motion-yt-main-meta"><?php echo esc_html( $first['meta'] ); ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( $show_description ) : ?>
								<div class="motion-yt-main-description"<?php echo empty( $first['description'] ) ? ' hidden' : ''; ?> style="<?php echo esc_attr( '--motion-yt-description-lines:' . $description_lines . ';' ); ?>"><?php echo esc_html( ! empty( $first['description'] ) ? $first['description'] : '' ); ?></div>
							<?php endif; ?>

							<div class="motion-yt-main-actions">
								<?php if ( $show_like ) : ?>
									<button type="button" class="motion-yt-main-action-btn" data-action="like" data-click-behavior="<?php echo esc_attr( $like_action ); ?>" data-default-text="<?php echo esc_attr( $like_text ); ?>" data-active-text="<?php echo esc_attr( $liked_text ); ?>" data-video-id="<?php echo esc_attr( $first['video_id'] ); ?>" data-video-title="<?php echo esc_attr( $first['title'] ); ?>" data-like-count="<?php echo esc_attr( isset( $first['like_count'] ) ? $first['like_count'] : '' ); ?>" data-show-like-count="<?php echo esc_attr( $show_like_count ? 'yes' : 'no' ); ?>"<?php echo 'local' === $like_action ? ' aria-pressed="false"' : ''; ?>><?php $this->render_action_button_content( isset( $settings['playlist_like_icon'] ) ? $settings['playlist_like_icon'] : array(), $like_text ); ?><?php $show_like_count ? $this->render_like_count( isset( $first['like_count'] ) ? $first['like_count'] : '' ) : null; ?></button>
								<?php endif; ?>
								<?php if ( $show_share ) : ?>
									<button type="button" class="motion-yt-main-action-btn" data-action="share" data-video-id="<?php echo esc_attr( $first['video_id'] ); ?>" data-video-title="<?php echo esc_attr( $first['title'] ); ?>"><?php $this->render_action_button_content( isset( $settings['playlist_share_icon'] ) ? $settings['playlist_share_icon'] : array(), $share_text ); ?></button>
								<?php endif; ?>
								<?php if ( $show_subscribe && ! empty( $subscribe_url ) && 'bottom' === $subscribe_position ) : ?>
									<button type="button" class="motion-yt-subscribe-btn" data-action="subscribe" data-subscribe-url="<?php echo esc_attr( $subscribe_url ); ?>" data-default-text="<?php echo esc_attr( $subscribe_text ); ?>" data-subscribed-text="<?php echo esc_attr( $subscribed_text ); ?>" aria-pressed="false"><?php $this->render_action_button_content( isset( $settings['playlist_subscribe_icon'] ) ? $settings['playlist_subscribe_icon'] : array(), $subscribe_text ); ?></button>
								<?php endif; ?>
							</div>
						</div>
					</div>
				<?php endif; ?>

				<div class="motion-yt-playlist-panel">
					<?php if ( $show_count_label || ( ! empty( $playlist_all_url ) && ! empty( $playlist_all_text ) ) ) : ?>
						<div class="motion-yt-playlist-head">
							<?php if ( $show_count_label ) : ?>
								<div class="motion-yt-playlist-head-count"><?php echo esc_html( count( $videos ) ); ?> <?php esc_html_e( 'videos', 'motion-yt-slider' ); ?></div>
							<?php endif; ?>
							<?php if ( ! empty( $playlist_all_url ) && ! empty( $playlist_all_text ) ) : ?>
								<a class="motion-yt-playlist-all-link" href="<?php echo esc_url( $playlist_all_url ); ?>"<?php echo ! empty( $playlist_all_link['target'] ) ? ' target="' . esc_attr( $playlist_all_link['target'] ) . '"' : ''; ?><?php echo ! empty( $playlist_all_link['rel'] ) ? ' rel="' . esc_attr( $playlist_all_link['rel'] ) . '"' : ''; ?>>
									<?php echo esc_html( $playlist_all_text ); ?>
								</a>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $show_search ) : ?>
						<div class="motion-yt-playlist-search-wrap">
							<label class="screen-reader-text" for="<?php echo esc_attr( $widget_id ); ?>-search"><?php esc_html_e( 'Search playlist videos', 'motion-yt-slider' ); ?></label>
							<input id="<?php echo esc_attr( $widget_id ); ?>-search" class="motion-yt-playlist-search" type="search" placeholder="<?php echo esc_attr( $search_placeholder ); ?>" autocomplete="off">
							<div class="motion-yt-playlist-search-status" aria-live="polite" hidden><?php esc_html_e( 'No matching videos found.', 'motion-yt-slider' ); ?></div>
						</div>
					<?php endif; ?>

					<?php if ( 'slider' === $playlist_type ) : ?>
						<div class="motion-yt-playlist-slider">
							<button type="button" class="motion-yt-playlist-nav-btn motion-yt-playlist-prev" aria-label="<?php esc_attr_e( 'Previous playlist item', 'motion-yt-slider' ); ?>">
								<?php $this->render_button_icon( isset( $settings['playlist_prev_icon'] ) ? $settings['playlist_prev_icon'] : array(), '&larr;' ); ?>
							</button>
							<div class="motion-yt-playlist-items-viewport">
								<div class="motion-yt-playlist-items-track" role="listbox" aria-label="<?php esc_attr_e( 'Playlist videos', 'motion-yt-slider' ); ?>">
					<?php else : ?>
						<div class="motion-yt-playlist-scroll-list" role="listbox" aria-label="<?php esc_attr_e( 'Playlist videos', 'motion-yt-slider' ); ?>">
					<?php endif; ?>

					<?php foreach ( $videos as $index => $video ) : ?>
						<?php
						/* translators: 1: video number, 2: video title. */
						$playlist_item_aria_label = sprintf( __( 'Play video %1$d: %2$s', 'motion-yt-slider' ), $index + 1, $video['title'] );
						?>
						<div
							class="motion-yt-playlist-item <?php echo 0 === $index ? 'is-active' : ''; ?>"
							role="option"
							tabindex="0"
							data-video-id="<?php echo esc_attr( $video['video_id'] ); ?>"
							data-title="<?php echo esc_attr( $video['title'] ); ?>"
							data-title-url="<?php echo esc_attr( ! empty( $video['title_url'] ) ? $video['title_url'] : '' ); ?>"
							data-title-target="<?php echo esc_attr( ! empty( $video['title_target'] ) ? $video['title_target'] : '' ); ?>"
							data-title-rel="<?php echo esc_attr( ! empty( $video['title_rel'] ) ? $video['title_rel'] : '' ); ?>"
							data-meta="<?php echo esc_attr( $video['meta'] ); ?>"
							data-description="<?php echo esc_attr( ! empty( $video['description'] ) ? $video['description'] : '' ); ?>"
							data-thumb="<?php echo esc_attr( $video['thumbnail'] ); ?>"
							data-duration="<?php echo esc_attr( $video['duration'] ); ?>"
							data-channel-title="<?php echo esc_attr( $video['channel_title'] ); ?>"
							data-channel-url="<?php echo esc_attr( ! empty( $video['channel_url'] ) ? $video['channel_url'] : '' ); ?>"
							data-channel-target="<?php echo esc_attr( ! empty( $video['channel_target'] ) ? $video['channel_target'] : '' ); ?>"
							data-channel-rel="<?php echo esc_attr( ! empty( $video['channel_rel'] ) ? $video['channel_rel'] : '' ); ?>"
							data-like-count="<?php echo esc_attr( isset( $video['like_count'] ) ? $video['like_count'] : '' ); ?>"
							data-search-text="<?php echo esc_attr( strtolower( wp_strip_all_tags( $video['title'] . ' ' . $video['channel_title'] . ' ' . $video['meta'] ) ) ); ?>"
							data-widget-id="<?php echo esc_attr( $widget_id ); ?>"
							aria-current="<?php echo 0 === $index ? 'true' : 'false'; ?>"
							aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>"
							aria-label="<?php echo esc_attr( $playlist_item_aria_label ); ?>"
						>
							<div class="motion-yt-playlist-index"><?php echo esc_html( str_pad( (string) ( $index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></div>

							<div class="motion-yt-playlist-thumb">
								<img src="<?php echo esc_url( $video['thumbnail'] ); ?>" alt="<?php echo esc_attr( $video['title'] ); ?>" loading="lazy" decoding="async">
								<span class="motion-yt-play-icon motion-yt-playlist-icon">&#9658;</span>
								<?php if ( $show_duration && ! empty( $video['duration'] ) ) : ?>
									<span class="motion-yt-duration"><?php echo esc_html( $video['duration'] ); ?></span>
								<?php endif; ?>
							</div>

							<div class="motion-yt-playlist-content">
								<h4 class="motion-yt-video-title">
									<?php echo esc_html( $video['title'] ); ?>
								</h4>
								<?php if ( $show_publisher && ! empty( $video['channel_title'] ) ) : ?>
									<div class="motion-yt-video-channel"><?php echo esc_html( $video['channel_title'] ); ?></div>
								<?php endif; ?>
								<?php if ( $show_video_meta && ! empty( $video['meta'] ) ) : ?>
									<div class="motion-yt-video-meta"><?php echo esc_html( $video['meta'] ); ?></div>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>

					<?php if ( 'slider' === $playlist_type ) : ?>
								</div>
							</div>
							<button type="button" class="motion-yt-playlist-nav-btn motion-yt-playlist-next" aria-label="<?php esc_attr_e( 'Next playlist item', 'motion-yt-slider' ); ?>">
								<?php $this->render_button_icon( isset( $settings['playlist_next_icon'] ) ? $settings['playlist_next_icon'] : array(), '&rarr;' ); ?>
							</button>
						</div>
					<?php else : ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	private function render_video_schema( $videos, $settings ) {
		if ( empty( $settings['playlist_enable_schema'] ) || 'yes' !== $settings['playlist_enable_schema'] || empty( $videos ) ) {
			return;
		}

		$graph = array();
		$embed_host = $this->get_embed_host( $settings );

		foreach ( $videos as $video ) {
			if ( empty( $video['video_id'] ) || empty( $video['title'] ) ) {
				continue;
			}

			$item = array(
				'@type'    => 'VideoObject',
				'name'     => wp_strip_all_tags( $video['title'] ),
				'embedUrl' => esc_url_raw( $embed_host . '/embed/' . rawurlencode( $video['video_id'] ) ),
				'url'      => ! empty( $video['title_url'] ) ? esc_url_raw( $video['title_url'] ) : $this->get_video_watch_url( $video['video_id'] ),
			);

			if ( ! empty( $video['description'] ) ) {
				$item['description'] = wp_trim_words( wp_strip_all_tags( $video['description'] ), 45, '' );
			}

			if ( ! empty( $video['thumbnail'] ) ) {
				$item['thumbnailUrl'] = array( esc_url_raw( $video['thumbnail'] ) );
			}

			if ( ! empty( $video['published_at'] ) ) {
				$published_timestamp = strtotime( $video['published_at'] );
				if ( $published_timestamp ) {
					$item['uploadDate'] = gmdate( 'c', $published_timestamp );
				}
			}

			if ( ! empty( $video['channel_title'] ) ) {
				$item['publisher'] = array(
					'@type' => 'Organization',
					'name'  => wp_strip_all_tags( $video['channel_title'] ),
				);
			}

			$graph[] = $item;
		}

		if ( empty( $graph ) ) {
			return;
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Schema data is prepared above and JSON-encoded for an application/ld+json script tag.
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
		}

	protected function render() {
		$settings  = $this->get_settings_for_display();
		$this->source_notice = '';
		$this->cache_status  = '';
		$videos    = $this->build_videos_data( $settings );
		$widget_id = 'motion-yt-' . $this->get_id();
		$show_cache_status = ! empty( $settings['playlist_show_cache_status'] ) && 'yes' === $settings['playlist_show_cache_status'] && current_user_can( 'edit_posts' );
		$cache_status_message = $show_cache_status ? $this->get_cache_status_message() : '';

		if ( empty( $videos ) ) {
			echo '<div class="motion-yt-empty" role="status" aria-live="polite">';
			echo '<strong class="motion-yt-empty-title">' . esc_html__( 'No videos found.', 'motion-yt-slider' ) . '</strong>';
			if ( ! empty( $this->source_notice ) && current_user_can( 'edit_posts' ) ) {
				echo '<span class="motion-yt-source-notice">';
				echo esc_html( $this->source_notice );
				echo '</span>';
			}
			if ( ! empty( $cache_status_message ) ) {
				echo '<span class="motion-yt-cache-status">';
				echo esc_html( $cache_status_message );
				echo '</span>';
			}
			echo '<span class="motion-yt-empty-hint">' . esc_html__( 'Please check your source settings or add manual videos.', 'motion-yt-slider' ) . '</span>';
			echo '</div>';
			return;
		}

		$this->add_render_attribute(
			'wrapper',
			array(
				'class' => array(
					'motion-yt-widget',
					'motion-yt-layout-playlist',
				),
				'id'    => $widget_id,
			)
		);
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div class="motion-yt-sr-status" aria-live="polite" aria-atomic="true"></div>
			<?php if ( ! empty( $this->source_notice ) && current_user_can( 'edit_posts' ) ) : ?>
				<div class="motion-yt-source-notice"><?php echo esc_html( $this->source_notice ); ?></div>
			<?php endif; ?>
			<?php if ( ! empty( $cache_status_message ) ) : ?>
				<div class="motion-yt-cache-status"><?php echo esc_html( $cache_status_message ); ?></div>
			<?php endif; ?>

			<?php $this->render_playlist_mode( $videos, $settings, $widget_id ); ?>
			<?php $this->render_video_schema( $videos, $settings ); ?>

			<div class="motion-yt-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?php esc_attr_e( 'Video player', 'motion-yt-slider' ); ?>">
				<div class="motion-yt-modal-backdrop"></div>
				<div class="motion-yt-modal-dialog">
					<button type="button" class="motion-yt-modal-close" aria-label="<?php esc_attr_e( 'Close', 'motion-yt-slider' ); ?>">&times;</button>
					<div class="motion-yt-modal-player"></div>
				</div>
			</div>
		</div>
		<?php
	}
}
