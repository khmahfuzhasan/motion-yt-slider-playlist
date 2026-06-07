<?php
/**
 * Plugin Name: Motion YouTube Slider
 * Description: Elementor YouTube playlist widget with manual/API sources, slider or scrollable playlists, lightbox playback, channel header, caching, Shorts/Videos filtering, and style controls.
 * Version: 1.10.0
 * Author: Mahfuz Hasan
 * Author URI: https://showrav.com
 * Plugin URI: https://github.com/khmahfuzhasan/Motion-YouTube-Slider
 * Requires Plugins: elementor
 * Text Domain: motion-yt-slider
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MOTION_YT_VSP_VERSION', '1.10.0' );
define( 'MOTION_YT_VSP_FILE', __FILE__ );
define( 'MOTION_YT_VSP_PATH', plugin_dir_path( __FILE__ ) );
define( 'MOTION_YT_VSP_URL', plugin_dir_url( __FILE__ ) );

final class Motion_YouTube_Video_Slider_Playlist_Plugin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	public function init() {
		if ( is_admin() ) {
			add_action( 'wp_ajax_motion_yt_vsp_fetch_playlists', array( $this, 'ajax_fetch_playlists' ) );
			add_action( 'wp_ajax_motion_yt_vsp_update_data', array( $this, 'ajax_update_data' ) );
		}

		if ( ! did_action( 'elementor/loaded' ) ) {
			if ( is_admin() ) {
				add_action( 'admin_notices', array( $this, 'render_elementor_missing_notice' ) );
			}
			return;
		}

		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_scripts' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_styles' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( $this, 'enqueue_editor_assets' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'enqueue_preview_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_preview_assets' ) );

		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	public function render_elementor_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$elementor_url = admin_url( 'plugin-install.php?s=elementor&tab=search&type=term' );
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: Elementor plugin install page link. */
						__( 'Motion YouTube Slider requires Elementor to be installed and active. Please install or activate %s to use this plugin.', 'motion-yt-slider' ),
						'<a href="' . esc_url( $elementor_url ) . '">Elementor</a>'
					),
					array(
						'a' => array(
							'href' => array(),
						),
					)
				);
				?>
			</p>
		</div>
		<?php
	}

	public function register_styles() {
		wp_register_style(
			'motion-yt-vsp-style',
			MOTION_YT_VSP_URL . 'assets/css/style.css',
			array(),
			MOTION_YT_VSP_VERSION
		);
	}

	public function register_scripts() {
		wp_register_script(
			'motion-yt-vsp-script',
			MOTION_YT_VSP_URL . 'assets/js/script.js',
			array( 'jquery' ),
			MOTION_YT_VSP_VERSION,
			true
		);

		wp_localize_script(
			'motion-yt-vsp-script',
			'motionYTVSP',
			array(
				'strings' => array(
					'thumbnailUnavailable' => esc_html__( 'Video thumbnail unavailable', 'motion-yt-slider' ),
					'videoPlayer'          => esc_html__( 'Video player', 'motion-yt-slider' ),
					'playVideo'            => esc_html__( 'Play video', 'motion-yt-slider' ),
					'liked'                => esc_html__( 'Liked', 'motion-yt-slider' ),
					'like'                 => esc_html__( 'Like', 'motion-yt-slider' ),
					'subscribe'            => esc_html__( 'Subscribe', 'motion-yt-slider' ),
					'subscribed'           => esc_html__( 'Subscribed', 'motion-yt-slider' ),
					'noSearchResults'      => esc_html__( 'No matching videos found.', 'motion-yt-slider' ),
					/* translators: %s: selected video title. */
					'selectedVideo'        => esc_html__( 'Selected video: %s', 'motion-yt-slider' ),
					'sliderStart'          => esc_html__( 'You are at the first playlist item.', 'motion-yt-slider' ),
					'sliderEnd'            => esc_html__( 'You are at the last playlist item.', 'motion-yt-slider' ),
					'shareTitle'           => esc_html__( 'Share', 'motion-yt-slider' ),
					'copy'                 => esc_html__( 'Copy', 'motion-yt-slider' ),
					'copied'               => esc_html__( 'Copied', 'motion-yt-slider' ),
					'embed'                => esc_html__( 'Embed', 'motion-yt-slider' ),
					'whatsApp'             => esc_html__( 'WhatsApp', 'motion-yt-slider' ),
					'facebook'             => esc_html__( 'Facebook', 'motion-yt-slider' ),
					'x'                    => esc_html__( 'X', 'motion-yt-slider' ),
					'email'                => esc_html__( 'Email', 'motion-yt-slider' ),
					'reddit'               => esc_html__( 'Reddit', 'motion-yt-slider' ),
					'pinterest'            => esc_html__( 'Pinterest', 'motion-yt-slider' ),
					'linkedIn'             => esc_html__( 'LinkedIn', 'motion-yt-slider' ),
					'tumblr'               => esc_html__( 'Tumblr', 'motion-yt-slider' ),
					'telegram'             => esc_html__( 'Telegram', 'motion-yt-slider' ),
				),
			)
		);
	}

	private function clear_plugin_cache() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk transient cleanup requires deleting dynamic option-name patterns.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_motion_yt_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_motion_yt_' ) . '%',
				$wpdb->esc_like( 'motion_yt_' ) . '%_backup'
			)
		);
	}

	public function enqueue_editor_assets() {
		$this->register_scripts();
		$this->register_styles();

		wp_enqueue_script(
			'motion-yt-vsp-editor',
			MOTION_YT_VSP_URL . 'assets/js/editor.js',
			array( 'jquery' ),
			MOTION_YT_VSP_VERSION,
			true
		);

		wp_enqueue_style(
			'motion-yt-vsp-editor',
			MOTION_YT_VSP_URL . 'assets/css/editor.css',
			array(),
			MOTION_YT_VSP_VERSION
		);

		wp_localize_script(
			'motion-yt-vsp-editor',
			'motionYTVSPEditor',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'motion_yt_vsp_fetch_playlists' ),
				'strings' => array(
					'missingFields' => esc_html__( 'Enter a YouTube API key and Channel ID first.', 'motion-yt-slider' ),
					'loading'       => esc_html__( 'Fetching playlists...', 'motion-yt-slider' ),
					'empty'         => esc_html__( 'No public playlists were found for this channel.', 'motion-yt-slider' ),
					'error'         => esc_html__( 'Could not fetch playlists.', 'motion-yt-slider' ),
					'updating'      => esc_html__( 'Updating data...', 'motion-yt-slider' ),
					'updated'       => esc_html__( 'Cache cleared. Refreshing preview...', 'motion-yt-slider' ),
					'updateFailed'  => esc_html__( 'Could not update data.', 'motion-yt-slider' ),
					/* translators: %s: playlist video count. */
					'videoCount'    => esc_html__( '%s videos', 'motion-yt-slider' ),
				),
			)
		);
	}

	public function enqueue_preview_assets() {
		$this->register_scripts();
		$this->register_styles();

		wp_enqueue_script( 'motion-yt-vsp-script' );
		wp_enqueue_style( 'motion-yt-vsp-style' );
	}

	public function register_widgets( $widgets_manager ) {
		require_once MOTION_YT_VSP_PATH . 'includes/class-motion-youtube-api.php';
		require_once MOTION_YT_VSP_PATH . 'includes/class-motion-youtube-controls.php';
		require_once MOTION_YT_VSP_PATH . 'widgets/class-motion-youtube-slider-widget.php';

		$widgets_manager->register(
			new \Motion_YouTube_Video_Slider_Playlist_Widget()
		);
	}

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

	private function normalize_youtube_api_message( $body ) {
		if ( ! empty( $body['error']['message'] ) ) {
			return sanitize_text_field( $body['error']['message'] );
		}

		return esc_html__( 'YouTube API request failed.', 'motion-yt-slider' );
	}

	public function ajax_fetch_playlists() {
		check_ajax_referer( 'motion_yt_vsp_fetch_playlists', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'You do not have permission to fetch playlists.', 'motion-yt-slider' ),
				),
				403
			);
		}

		$api_key    = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		$channel_id = isset( $_POST['channel_id'] ) ? $this->sanitize_channel_id( sanitize_text_field( wp_unslash( $_POST['channel_id'] ) ) ) : '';

		if ( empty( $api_key ) || empty( $channel_id ) ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'YouTube API key or Channel ID is missing.', 'motion-yt-slider' ),
				),
				400
			);
		}

		$cache_key = 'motion_yt_channel_playlists_' . md5( $channel_id . '|' . $api_key );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached && is_array( $cached ) ) {
			wp_send_json_success(
				array(
					'playlists' => $cached,
					'cached'    => true,
				)
			);
		}

		$playlists  = array();
		$page_token = '';
		$page       = 0;

		do {
			$params = array(
				'part'       => 'snippet,contentDetails',
				'channelId'  => $channel_id,
				'maxResults' => 50,
				'key'        => $api_key,
			);

			if ( ! empty( $page_token ) ) {
				$params['pageToken'] = $page_token;
			}

			$response = wp_remote_get(
				esc_url_raw( add_query_arg( $params, 'https://www.googleapis.com/youtube/v3/playlists' ) ),
				array(
					'timeout'   => 20,
					'sslverify' => true,
				)
			);

			if ( is_wp_error( $response ) ) {
				wp_send_json_error(
					array(
						'message' => sanitize_text_field( $response->get_error_message() ),
					),
					500
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( 200 !== $code || empty( $body ) || ! empty( $body['error'] ) ) {
				wp_send_json_error(
					array(
						'message' => $this->normalize_youtube_api_message( $body ),
					),
					400
				);
			}

			if ( ! empty( $body['items'] ) && is_array( $body['items'] ) ) {
				foreach ( $body['items'] as $item ) {
					if ( empty( $item['id'] ) ) {
						continue;
					}

					$snippet = ! empty( $item['snippet'] ) ? $item['snippet'] : array();
					$thumbs  = ! empty( $snippet['thumbnails'] ) ? $snippet['thumbnails'] : array();

					$playlists[] = array(
						'id'          => sanitize_text_field( $item['id'] ),
						'title'       => ! empty( $snippet['title'] ) ? sanitize_text_field( $snippet['title'] ) : $item['id'],
						'video_count' => isset( $item['contentDetails']['itemCount'] ) ? (int) $item['contentDetails']['itemCount'] : 0,
						'thumbnail'   => ! empty( $thumbs['default']['url'] ) ? esc_url_raw( $thumbs['default']['url'] ) : '',
					);
				}
			}

			$page_token = ! empty( $body['nextPageToken'] ) ? sanitize_text_field( $body['nextPageToken'] ) : '';
			$page++;
		} while ( ! empty( $page_token ) && $page < 10 );

		set_transient( $cache_key, $playlists, 30 * MINUTE_IN_SECONDS );

		wp_send_json_success(
			array(
				'playlists' => $playlists,
				'cached'    => false,
			)
		);
	}

	public function ajax_update_data() {
		check_ajax_referer( 'motion_yt_vsp_fetch_playlists', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'You do not have permission to update YouTube data.', 'motion-yt-slider' ),
				),
				403
			);
		}

		$this->clear_plugin_cache();
		set_transient( 'motion_yt_vsp_editor_update_' . get_current_user_id(), 1, 2 * MINUTE_IN_SECONDS );

		wp_send_json_success(
			array(
				'token'   => (string) time(),
				'message' => esc_html__( 'YouTube data update started.', 'motion-yt-slider' ),
			)
		);
	}
}

Motion_YouTube_Video_Slider_Playlist_Plugin::instance();
