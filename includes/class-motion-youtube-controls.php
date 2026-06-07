<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Motion_YouTube_Slider_Controls {
	protected function register_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function register_content_controls() {
		$this->start_controls_section(
			'section_source',
			array(
				'label' => esc_html__( 'Video Source', 'motion-yt-slider' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'video_source',
			array(
				'label'   => esc_html__( 'Source', 'motion-yt-slider' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'manual',
				'options' => array(
					'manual'          => esc_html__( 'Manual', 'motion-yt-slider' ),
					'channel_content' => esc_html__( 'Channel Content (YouTube API)', 'motion-yt-slider' ),
					'playlist'        => esc_html__( 'Playlist (YouTube API)', 'motion-yt-slider' ),
				),
			)
		);

		$this->add_control(
			'enable_videos',
			array(
				'label'        => esc_html__( 'Show Regular Videos', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'video_source' => 'channel_content',
				),
			)
		);

		$this->add_control(
			'enable_shorts',
			array(
				'label'        => esc_html__( 'Show Shorts', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array(
					'video_source' => 'channel_content',
				),
			)
		);

		$this->add_control(
			'api_key',
			array(
				'label'       => esc_html__( 'YouTube API Key', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => '',
				'condition'   => array(
					'video_source!' => 'manual',
				),
			)
		);

		$this->add_control(
			'channel_id',
			array(
				'label'       => esc_html__( 'Channel ID', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'label_block' => true,
				'description' => esc_html__( 'Starts with UC.', 'motion-yt-slider' ),
				'condition'   => array(
					'video_source' => array( 'channel_content', 'playlist' ),
				),
			)
		);

		$this->add_control(
			'selected_playlist_ids',
			array(
				'label'       => esc_html__( 'Selected Playlist IDs', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'label_block' => true,
				'description' => esc_html__( 'One playlist ID or URL per line. Paste unlisted playlist links here directly.', 'motion-yt-slider' ),
				'condition'   => array(
					'video_source' => 'playlist',
				),
			)
		);

		$this->add_control(
			'playlist_selector',
			array(
				'type'      => \Elementor\Controls_Manager::RAW_HTML,
				'raw'       => '<div class="motion-yt-editor-playlist-selector"><button type="button" class="button motion-yt-fetch-playlists">' . esc_html__( 'Load Playlists', 'motion-yt-slider' ) . '</button><div class="motion-yt-playlist-picker-status" aria-live="polite"></div><div class="motion-yt-playlist-picker-results"></div></div>',
				'condition' => array(
					'video_source' => 'playlist',
				),
			)
		);

		$this->add_control(
			'max_videos',
			array(
				'label'       => esc_html__( 'Maximum Videos to Load', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => 12,
				'min'         => 1,
				'max'         => 50,
				'description' => esc_html__( 'Controls the maximum total videos displayed. Selected playlists are split evenly and unused slots are redistributed.', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'api_thumbnail_quality',
			array(
				'label'     => esc_html__( 'API Thumbnail Quality', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'high',
				'options'   => array(
					'default'  => esc_html__( 'Default', 'motion-yt-slider' ),
					'medium'   => esc_html__( 'Medium', 'motion-yt-slider' ),
					'high'     => esc_html__( 'High', 'motion-yt-slider' ),
					'standard' => esc_html__( 'Standard', 'motion-yt-slider' ),
					'maxres'   => esc_html__( 'Max Resolution', 'motion-yt-slider' ),
				),
				'condition' => array(
					'video_source!' => 'manual',
				),
			)
		);

		$this->add_control(
			'cache_hours',
			array(
				'label'       => esc_html__( 'Cache Duration (Hours)', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'default'     => 4,
				'min'         => 3,
				'max'         => 6,
				'description' => esc_html__( 'Between 3 and 6 hours.', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'data_refresh_token',
			array(
				'type'    => \Elementor\Controls_Manager::HIDDEN,
				'default' => '',
			)
		);

		$this->add_control(
			'update_api_data',
			array(
				'type'      => \Elementor\Controls_Manager::RAW_HTML,
				'raw'       => '<div class="motion-yt-editor-update-data"><button type="button" class="button button-primary motion-yt-update-data">' . esc_html__( 'Update Data', 'motion-yt-slider' ) . '</button><div class="motion-yt-update-data-status" aria-live="polite"></div></div>',
				'condition' => array(
					'video_source!' => 'manual',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_header',
			array(
				'label' => esc_html__( 'Header', 'motion-yt-slider' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'show_header',
			array(
				'label'        => esc_html__( 'Show Header', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_header_logo',
			array(
				'label'        => esc_html__( 'Show Logo', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_header' => 'yes',
				),
			)
		);

		$this->add_control(
			'show_header_link',
			array(
				'label'        => esc_html__( 'Show Header Link', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_header' => 'yes',
				),
			)
		);

		$this->add_control(
			'header_link',
			array(
				'label'       => esc_html__( 'Header Link', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'label_block' => true,
				'default'     => array(
					'url'         => '',
					'is_external' => true,
					'nofollow'    => true,
				),
				'condition'   => array(
					'video_source'      => 'manual',
					'show_header'       => 'yes',
					'show_header_link'  => 'yes',
				),
			)
		);

		$this->add_control(
			'header_logo',
			array(
				'label'     => esc_html__( 'Logo', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::MEDIA,
				'condition' => array(
					'video_source'      => 'manual',
					'show_header'       => 'yes',
					'show_header_logo'  => 'yes',
				),
			)
		);

		$this->add_control(
			'show_header_title',
			array(
				'label'        => esc_html__( 'Show Title', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_header' => 'yes',
				),
			)
		);

		$this->add_control(
			'header_title',
			array(
				'label'       => esc_html__( 'Title', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Heather Murphy Real Estate Group', 'motion-yt-slider' ),
				'label_block' => true,
				'condition'   => array(
					'video_source'       => 'manual',
					'show_header'        => 'yes',
					'show_header_title'  => 'yes',
				),
			)
		);

		$this->add_control(
			'show_header_total_videos',
			array(
				'label'        => esc_html__( 'Show Total Videos', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_header' => 'yes',
				),
			)
		);

		$this->add_control(
			'header_total_videos',
			array(
				'label'     => esc_html__( 'Total Videos', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => '151.0',
				'condition' => array(
					'video_source'              => 'manual',
					'show_header'               => 'yes',
					'show_header_total_videos'  => 'yes',
				),
			)
		);

		$this->add_control(
			'show_header_subscribers',
			array(
				'label'        => esc_html__( 'Show Subscribers', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_header' => 'yes',
				),
			)
		);

		$this->add_control(
			'header_subscribers',
			array(
				'label'     => esc_html__( 'Subscribers', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => '32.0',
				'condition' => array(
					'video_source'              => 'manual',
					'show_header'               => 'yes',
					'show_header_subscribers'   => 'yes',
				),
			)
		);

		$this->add_control(
			'show_header_views',
			array(
				'label'        => esc_html__( 'Show Views', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'show_header' => 'yes',
				),
			)
		);

		$this->add_control(
			'header_views',
			array(
				'label'     => esc_html__( 'Views', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'default'   => '60.6K',
				'condition' => array(
					'video_source'       => 'manual',
					'show_header'        => 'yes',
					'show_header_views'  => 'yes',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_playlist_settings',
			array(
				'label' => esc_html__( 'Settings', 'motion-yt-slider' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'playlist_display_heading',
			array(
				'label' => esc_html__( 'Display', 'motion-yt-slider' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'playlist_skin',
			array(
				'label'   => esc_html__( 'Skin', 'motion-yt-slider' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'youtube_dark',
				'options' => array(
					'youtube_dark' => esc_html__( 'YouTube Dark', 'motion-yt-slider' ),
					'studio_dark'  => esc_html__( 'Studio Dark', 'motion-yt-slider' ),
					'clean_light'  => esc_html__( 'Clean Light', 'motion-yt-slider' ),
					'editorial'    => esc_html__( 'Editorial Light', 'motion-yt-slider' ),
					'course'       => esc_html__( 'Clean Course', 'motion-yt-slider' ),
					'real_estate'  => esc_html__( 'Real Estate', 'motion-yt-slider' ),
					'carded'       => esc_html__( 'Carded', 'motion-yt-slider' ),
					'creator_red'  => esc_html__( 'Creator Red', 'motion-yt-slider' ),
				),
			)
		);

		$this->add_control(
			'playlist_skin_notice',
			array(
				'type' => \Elementor\Controls_Manager::RAW_HTML,
				'raw'  => esc_html__( 'Skin presets set the full base look for titles, stats, publisher text, cards, buttons, search, and active states. Style tab controls can still override individual details.', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'playlist_playback_heading',
			array(
				'label'     => esc_html__( 'Playback', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'playlist_nav_type',
			array(
				'label'   => esc_html__( 'Playlist Style', 'motion-yt-slider' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'scroll',
				'options' => array(
					'slider' => esc_html__( 'Slider', 'motion-yt-slider' ),
					'scroll' => esc_html__( 'Scrollable', 'motion-yt-slider' ),
				),
			)
		);

		$this->add_control(
			'playlist_slide_style',
			array(
				'label'   => esc_html__( 'Slide Style', 'motion-yt-slider' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => esc_html__( 'Horizontal', 'motion-yt-slider' ),
					'vertical'   => esc_html__( 'Vertical', 'motion-yt-slider' ),
				),
				'condition' => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'playlist_open_video_in',
			array(
				'label'       => esc_html__( 'Open Video In', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => 'inline',
				'options'     => array(
					'inline'  => esc_html__( 'Inline Player', 'motion-yt-slider' ),
					'lightbox' => esc_html__( 'Lightbox', 'motion-yt-slider' ),
					'youtube' => esc_html__( 'YouTube New Tab', 'motion-yt-slider' ),
				),
				'description' => esc_html__( 'Controls main thumbnail and playlist item playback behavior.', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'playlist_playback_behavior',
			array(
				'label'       => esc_html__( 'Playlist Click Playback', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => 'autoplay',
				'options'     => array(
					'autoplay' => esc_html__( 'Autoplay Selected Video', 'motion-yt-slider' ),
					'click'    => esc_html__( 'Update Thumbnail Only', 'motion-yt-slider' ),
				),
				'description' => esc_html__( 'Used when Open Video In is set to Inline Player.', 'motion-yt-slider' ),
				'condition'   => array(
					'playlist_open_video_in' => 'inline',
				),
			)
		);

		$this->add_control(
			'playlist_autoplay_next',
			array(
				'label'        => esc_html__( 'Play Next When Video Ends', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Uses the YouTube iframe API for inline playback.', 'motion-yt-slider' ),
				'condition'    => array(
					'playlist_open_video_in'        => 'inline',
					'playlist_playback_behavior'    => 'autoplay',
				),
			)
		);

		$this->add_control(
			'playlist_youtube_privacy_mode',
			array(
				'label'        => esc_html__( 'YouTube Privacy Mode', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Uses youtube-nocookie.com for embedded players.', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'playlist_meta_heading',
			array(
				'label'     => esc_html__( 'Video Info', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'playlist_show_publisher',
			array(
				'label'        => esc_html__( 'Show Publisher', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'playlist_show_video_meta',
			array(
				'label'        => esc_html__( 'Show Views / Date Meta', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'playlist_show_duration',
			array(
				'label'        => esc_html__( 'Show Duration', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'playlist_show_description',
			array(
				'label'        => esc_html__( 'Show Description', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'playlist_description_lines',
			array(
				'label'     => esc_html__( 'Description Max Lines', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'default'   => 3,
				'min'       => 1,
				'max'       => 10,
				'condition' => array(
					'playlist_show_description' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_enable_schema',
			array(
				'label'        => esc_html__( 'Video SEO Schema', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'playlist_show_search',
			array(
				'label'        => esc_html__( 'Show Playlist Search', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'playlist_search_placeholder',
			array(
				'label'       => esc_html__( 'Search Placeholder', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Search videos...', 'motion-yt-slider' ),
				'label_block' => true,
				'condition'   => array(
					'playlist_show_search' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_show_cache_status',
			array(
				'label'        => esc_html__( 'Show Cache Status to Editors', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array(
					'video_source!' => 'manual',
				),
			)
		);

		$this->add_control(
			'playlist_visible_desktop',
			array(
				'label'   => esc_html__( 'Visible Playlist Items Desktop', 'motion-yt-slider' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 3,
				'min'     => 1,
				'max'     => 10,
				'condition' => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'playlist_visible_tablet',
			array(
				'label'   => esc_html__( 'Visible Playlist Items Tablet', 'motion-yt-slider' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 2,
				'min'     => 1,
				'max'     => 8,
				'condition' => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'playlist_visible_mobile',
			array(
				'label'   => esc_html__( 'Visible Playlist Items Mobile', 'motion-yt-slider' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 1,
				'min'     => 1,
				'max'     => 6,
				'condition' => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'playlist_nav_position',
			array(
				'label'     => esc_html__( 'Navigation Position', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'outside',
				'options'   => array(
					'outside' => esc_html__( 'Outside', 'motion-yt-slider' ),
					'inside'  => esc_html__( 'Inside', 'motion-yt-slider' ),
				),
				'condition' => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'playlist_nav_icons_heading',
			array(
				'label'     => esc_html__( 'Navigation Icons', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'playlist_prev_icon',
			array(
				'label'            => esc_html__( 'Previous Icon', 'motion-yt-slider' ),
				'type'             => \Elementor\Controls_Manager::ICONS,
				'default'          => array(
					'value'   => 'fas fa-arrow-left',
					'library' => 'fa-solid',
				),
				'fa4compatibility' => 'icon',
				'condition'        => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'playlist_next_icon',
			array(
				'label'            => esc_html__( 'Next Icon', 'motion-yt-slider' ),
				'type'             => \Elementor\Controls_Manager::ICONS,
				'default'          => array(
					'value'   => 'fas fa-arrow-right',
					'library' => 'fa-solid',
				),
				'fa4compatibility' => 'icon',
				'condition'        => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'playlist_links_heading',
			array(
				'label'     => esc_html__( 'Links', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'playlist_all_playlists_text',
			array(
				'label'       => esc_html__( 'See All Playlists Text', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'See All Playlists', 'motion-yt-slider' ),
				'label_block' => true,
			)
		);

		$this->add_control(
			'playlist_all_playlists_url',
			array(
				'label'       => esc_html__( 'See All Playlists URL', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'label_block' => true,
				'default'     => array(
					'url'         => '',
					'is_external' => true,
					'nofollow'    => true,
				),
			)
		);

		$this->add_control(
			'playlist_buttons_heading',
			array(
				'label'     => esc_html__( 'Buttons', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'playlist_show_count_label',
			array(
				'label'        => esc_html__( 'Show Video Count', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'playlist_show_like_btn',
			array(
				'label'        => esc_html__( 'Show Like Button', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'playlist_like_action',
			array(
				'label'     => esc_html__( 'Like Button Action', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'open_youtube',
				'options'   => array(
					'open_youtube' => esc_html__( 'Open YouTube Video', 'motion-yt-slider' ),
					'local'        => esc_html__( 'Local UI Only', 'motion-yt-slider' ),
				),
				'condition' => array(
					'playlist_show_like_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_show_like_count',
			array(
				'label'        => esc_html__( 'Show Like Count', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'playlist_show_like_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_show_share_btn',
			array(
				'label'        => esc_html__( 'Show Share Button', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'playlist_show_subscribe_btn',
			array(
				'label'        => esc_html__( 'Show Subscribe Button', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'playlist_action_text_heading',
			array(
				'label'     => esc_html__( 'Button Text', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'playlist_like_text',
			array(
				'label'       => esc_html__( 'Like Text', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Like', 'motion-yt-slider' ),
				'label_block' => true,
				'condition'   => array(
					'playlist_show_like_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_liked_text',
			array(
				'label'       => esc_html__( 'Liked Text', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Liked', 'motion-yt-slider' ),
				'label_block' => true,
				'condition'   => array(
					'playlist_show_like_btn' => 'yes',
					'playlist_like_action'   => 'local',
				),
			)
		);

		$this->add_control(
			'playlist_share_text',
			array(
				'label'       => esc_html__( 'Share Text', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Share', 'motion-yt-slider' ),
				'label_block' => true,
				'condition'   => array(
					'playlist_show_share_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_subscribe_text',
			array(
				'label'       => esc_html__( 'Subscribe Button Text', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Subscribe', 'motion-yt-slider' ),
				'label_block' => true,
				'condition'   => array(
					'playlist_show_subscribe_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_subscribed_text',
			array(
				'label'       => esc_html__( 'Subscribed Text', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Subscribed', 'motion-yt-slider' ),
				'label_block' => true,
				'condition'   => array(
					'playlist_show_subscribe_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_subscribe_url',
			array(
				'label'       => esc_html__( 'Subscribe Button URL', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'label_block' => true,
				'default'     => array(
					'url'         => '',
					'is_external' => true,
					'nofollow'    => true,
				),
				'description' => esc_html__( 'Optional for API sources. Recommended for Manual source so the subscribe button can show.', 'motion-yt-slider' ),
				'condition'   => array(
					'playlist_show_subscribe_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_subscribe_position',
			array(
				'label'     => esc_html__( 'Subscribe Button Position', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'bottom',
				'options'   => array(
					'bottom'    => esc_html__( 'Bottom', 'motion-yt-slider' ),
					'top_right' => esc_html__( 'Top Right', 'motion-yt-slider' ),
				),
				'condition' => array(
					'playlist_show_subscribe_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_action_icons_heading',
			array(
				'label'     => esc_html__( 'Button Icons', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'playlist_like_icon',
			array(
				'label'            => esc_html__( 'Like Icon', 'motion-yt-slider' ),
				'type'             => \Elementor\Controls_Manager::ICONS,
				'default'          => array(
					'value'   => 'far fa-thumbs-up',
					'library' => 'fa-regular',
				),
				'fa4compatibility' => 'icon',
				'condition'        => array(
					'playlist_show_like_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_share_icon',
			array(
				'label'            => esc_html__( 'Share Icon', 'motion-yt-slider' ),
				'type'             => \Elementor\Controls_Manager::ICONS,
				'default'          => array(
					'value'   => 'fas fa-share',
					'library' => 'fa-solid',
				),
				'fa4compatibility' => 'icon',
				'condition'        => array(
					'playlist_show_share_btn' => 'yes',
				),
			)
		);

		$this->add_control(
			'playlist_subscribe_icon',
			array(
				'label'            => esc_html__( 'Subscribe Icon', 'motion-yt-slider' ),
				'type'             => \Elementor\Controls_Manager::ICONS,
				'default'          => array(
					'value'   => 'fab fa-youtube',
					'library' => 'fa-brands',
				),
				'fa4compatibility' => 'icon',
				'condition'        => array(
					'playlist_show_subscribe_btn' => 'yes',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_manual_videos',
			array(
				'label'     => esc_html__( 'Manual Videos', 'motion-yt-slider' ),
				'tab'       => \Elementor\Controls_Manager::TAB_CONTENT,
				'condition' => array(
					'video_source' => 'manual',
				),
			)
		);

		$this->add_control(
			'manual_auto_oembed',
			array(
				'label'        => esc_html__( 'Auto-fill Empty Manual Fields', 'motion-yt-slider' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'motion-yt-slider' ),
				'label_off'    => esc_html__( 'No', 'motion-yt-slider' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Uses YouTube oEmbed to fill empty title, publisher, publisher URL, and thumbnail fields when possible.', 'motion-yt-slider' ),
			)
		);

		$repeater = new \Elementor\Repeater();

		$repeater->add_control(
			'video_title',
			array(
				'label'       => esc_html__( 'Video Title', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( 'Sample Video Title', 'motion-yt-slider' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'video_url',
			array(
				'label'       => esc_html__( 'YouTube URL or Video ID', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'video_title_url',
			array(
				'label'       => esc_html__( 'Video Title URL', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'label_block' => true,
				'default'     => array(
					'url'         => '',
					'is_external' => true,
					'nofollow'    => true,
				),
			)
		);

		$repeater->add_control(
			'video_thumbnail_url',
			array(
				'label' => esc_html__( 'Custom Thumbnail', 'motion-yt-slider' ),
				'type'  => \Elementor\Controls_Manager::MEDIA,
			)
		);

		$repeater->add_control(
			'video_publisher',
			array(
				'label'       => esc_html__( 'Video Publisher', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'video_publisher_url',
			array(
				'label'       => esc_html__( 'Video Publisher URL', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'label_block' => true,
				'default'     => array(
					'url'         => '',
					'is_external' => true,
					'nofollow'    => true,
				),
			)
		);

		$repeater->add_control(
			'video_meta',
			array(
				'label'       => esc_html__( 'Video Meta', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => esc_html__( '2 days ago • 4.2K views', 'motion-yt-slider' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'video_description',
			array(
				'label'       => esc_html__( 'Video Description', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXTAREA,
				'default'     => '',
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'video_duration',
			array(
				'label'       => esc_html__( 'Video Duration', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '10:24',
				'label_block' => true,
			)
		);

		$this->add_control(
			'manual_videos',
			array(
				'label'       => esc_html__( 'Videos', 'motion-yt-slider' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ video_title }}}',
				'default'     => array(
					array(
						'video_title'    => 'How to Build a WordPress Site',
						'video_url'      => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
						'video_publisher' => 'Motion YouTube',
						'video_meta'     => '2 days ago • 4.2K views',
						'video_duration' => '10:24',
					),
					array(
						'video_title'    => 'Elementor Advanced Tutorial',
						'video_url'      => 'https://youtu.be/ysz5S6PUM-U',
						'video_publisher' => 'Motion YouTube',
						'video_meta'     => '1 week ago • 12K views',
						'video_duration' => '08:10',
					),
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_style_controls() {
		$this->start_controls_section(
			'section_style_layout',
			array(
				'label' => esc_html__( 'Layout', 'motion-yt-slider' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'layout_container_heading',
			array(
				'label' => esc_html__( 'Container', 'motion-yt-slider' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'layout_bg_color',
			array(
				'label'     => esc_html__( 'Background Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-layout' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'section_padding',
			array(
				'label'      => esc_html__( 'Padding', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-layout' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'layout_gap',
			array(
				'label'      => esc_html__( 'Section Gap', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-layout' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'layout_body_gap',
			array(
				'label'      => esc_html__( 'Player / Playlist Gap', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 80 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-body' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'layout_shape_heading',
			array(
				'label'     => esc_html__( 'Shape & Shadow', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'layout_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-layout' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'layout_border',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-layout',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'layout_box_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-layout',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_header',
			array(
				'label'     => esc_html__( 'Header', 'motion-yt-slider' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'show_header' => 'yes',
				),
			)
		);

		$this->add_control(
			'header_text_heading',
			array(
				'label' => esc_html__( 'Text', 'motion-yt-slider' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->add_control(
			'header_title_color',
			array(
				'label'     => esc_html__( 'Title Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-header-title' => 'color: {{VALUE}};',
					
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'header_title_typography',
				'selector' => '{{WRAPPER}} .motion-yt-header-title',
			)
		);

		$this->add_control(
			'header_stat_color',
			array(
				'label'     => esc_html__( 'Stats Label Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-header-stat' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'header_stat_value_color',
			array(
				'label'     => esc_html__( 'Stats Value Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-header-stat strong' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'header_stats_typography',
				'selector' => '{{WRAPPER}} .motion-yt-header-stat',
			)
		);

		$this->add_control(
			'header_logo_heading',
			array(
				'label'     => esc_html__( 'Logo', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'header_logo_size',
			array(
				'label'      => esc_html__( 'Logo Size', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 32, 'max' => 160 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-header-logo img' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'header_logo_radius',
			array(
				'label'      => esc_html__( 'Logo Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-header-logo img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'header_gap',
			array(
				'label'      => esc_html__( 'Logo Gap', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 64 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-dynamic-header' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_main_player',
			array(
				'label' => esc_html__( 'Main Player', 'motion-yt-slider' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'main_player_media_heading',
			array(
				'label' => esc_html__( 'Player', 'motion-yt-slider' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->add_responsive_control(
			'main_player_radius',
			array(
				'label'      => esc_html__( 'Player Border Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-main-player-stage, {{WRAPPER}} .motion-yt-main-player-thumb' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow:hidden;',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'main_player_border',
				'selector' => '{{WRAPPER}} .motion-yt-main-player-stage, {{WRAPPER}} .motion-yt-main-player-thumb',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'main_player_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-main-player-stage',
			)
		);

		$this->add_control(
			'main_title_color',
			array(
				'label'     => esc_html__( 'Title Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-main-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'main_info_heading',
			array(
				'label'     => esc_html__( 'Info', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'main_title_typography',
				'selector' => '{{WRAPPER}} .motion-yt-main-title',
			)
		);

		$this->add_control(
			'main_channel_color',
			array(
				'label'     => esc_html__( 'Publisher Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-main-channel' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'main_meta_color',
			array(
				'label'     => esc_html__( 'Meta Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-main-channel-row, {{WRAPPER}} .motion-yt-main-meta' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'main_info_padding',
			array(
				'label'      => esc_html__( 'Info Padding', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-main-info' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_main_action_buttons' );

		$this->start_controls_tab(
			'tab_main_actions_normal',
			array(
				'label' => esc_html__( 'Buttons', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'action_btn_bg_color',
			array(
				'label'     => esc_html__( 'Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-main-action-btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'action_btn_text_color',
			array(
				'label'     => esc_html__( 'Text Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-main-action-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_main_actions_hover',
			array(
				'label' => esc_html__( 'Hover / Active', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'action_btn_hover_bg_color',
			array(
				'label'     => esc_html__( 'Hover Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-main-action-btn:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'action_btn_active_bg_color',
			array(
				'label'     => esc_html__( 'Active Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-main-action-btn.is-active, {{WRAPPER}} .motion-yt-subscribe-btn.is-subscribed' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'      => 'action_btn_typography',
				'selector'  => '{{WRAPPER}} .motion-yt-main-action-btn',
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'action_btn_border',
				'selector' => '{{WRAPPER}} .motion-yt-main-action-btn',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'action_btn_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-main-action-btn',
			)
		);

		$this->add_responsive_control(
			'action_btn_padding',
			array(
				'label'      => esc_html__( 'Button Padding', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-main-action-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'action_btn_gap',
			array(
				'label'      => esc_html__( 'Button Gap', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 32 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-main-actions' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_subscribe',
			array(
				'label'     => esc_html__( 'Subscribe Button', 'motion-yt-slider' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'playlist_show_subscribe_btn' => 'yes',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_subscribe_style' );

		$this->start_controls_tab(
			'tab_subscribe_normal',
			array(
				'label' => esc_html__( 'Normal', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'subscribe_bg_color',
			array(
				'label'     => esc_html__( 'Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-subscribe-btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'subscribe_text_color',
			array(
				'label'     => esc_html__( 'Text Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-subscribe-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_subscribe_hover',
			array(
				'label' => esc_html__( 'Hover', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'subscribe_hover_bg_color',
			array(
				'label'     => esc_html__( 'Hover Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-subscribe-btn:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'subscribe_hover_text_color',
			array(
				'label'     => esc_html__( 'Hover Text Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-subscribe-btn:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'      => 'subscribe_typography',
				'selector'  => '{{WRAPPER}} .motion-yt-subscribe-btn',
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'subscribe_border',
				'selector' => '{{WRAPPER}} .motion-yt-subscribe-btn',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'subscribe_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-subscribe-btn',
			)
		);

		$this->add_responsive_control(
			'subscribe_padding',
			array(
				'label'      => esc_html__( 'Padding', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-subscribe-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'subscribe_border_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-subscribe-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_playlist_panel',
			array(
				'label' => esc_html__( 'Playlist Panel', 'motion-yt-slider' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'playlist_panel_layout_heading',
			array(
				'label' => esc_html__( 'Panel Layout', 'motion-yt-slider' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->add_responsive_control(
			'playlist_panel_width',
			array(
				'label'      => esc_html__( 'Panel Width', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'range'      => array(
					'%' => array( 'min' => 20, 'max' => 50 ),
					'px' => array( 'min' => 260, 'max' => 700 ),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 32,
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-layout' => '--motion-yt-playlist-width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array(
					'playlist_nav_type' => 'scroll',
				),
			)
		);

		$this->add_control(
			'playlist_panel_bg',
			array(
				'label'     => esc_html__( 'Panel Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-panel' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_panel_padding',
			array(
				'label'      => esc_html__( 'Panel Padding', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_panel_radius',
			array(
				'label'      => esc_html__( 'Panel Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'playlist_panel_border',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-panel',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'playlist_panel_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-panel',
			)
		);

		$this->add_responsive_control(
			'items_gap',
			array(
				'label'      => esc_html__( 'Item Gap', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 50 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 12,
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-items-track' => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .motion-yt-playlist-scroll-list' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'playlist_scrollbar_heading',
			array(
				'label'     => esc_html__( 'Scrollbar', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array(
					'playlist_nav_type' => 'scroll',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_scroll_max_height',
			array(
				'label'      => esc_html__( 'Scrollable Max Height', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 220, 'max' => 900 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-scroll-list' => 'max-height: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array(
					'playlist_nav_type' => 'scroll',
				),
			)
		);

		$this->add_control(
			'playlist_scrollbar_thumb_color',
			array(
				'label'     => esc_html__( 'Scrollbar Thumb Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-scroll-list' => '--motion-yt-scrollbar-thumb: {{VALUE}}; scrollbar-color: {{VALUE}} var(--motion-yt-scrollbar-track, #1a1a1a);',
					'{{WRAPPER}} .motion-yt-playlist-scroll-list::-webkit-scrollbar-thumb' => 'background-color: {{VALUE}};',
				),
				'condition' => array(
					'playlist_nav_type' => 'scroll',
				),
			)
		);

		$this->add_control(
			'playlist_scrollbar_track_color',
			array(
				'label'     => esc_html__( 'Scrollbar Track Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-scroll-list' => '--motion-yt-scrollbar-track: {{VALUE}}; scrollbar-color: var(--motion-yt-scrollbar-thumb, #ff0000) {{VALUE}};',
					'{{WRAPPER}} .motion-yt-playlist-scroll-list::-webkit-scrollbar-track' => 'background-color: {{VALUE}};',
				),
				'condition' => array(
					'playlist_nav_type' => 'scroll',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_scrollbar_width',
			array(
				'label'      => esc_html__( 'Scrollbar Width', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 4, 'max' => 18 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-scroll-list::-webkit-scrollbar' => 'width: {{SIZE}}{{UNIT}};',
				),
				'condition'  => array(
					'playlist_nav_type' => 'scroll',
				),
			)
		);

		$this->add_control(
			'playlist_count_color',
			array(
				'label'     => esc_html__( 'Video Count Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-head-count' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_panel_header_heading',
			array(
				'label'     => esc_html__( 'Playlist Header', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'playlist_header_link_color',
			array(
				'label'     => esc_html__( 'See All Link Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-all-link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_header_link_hover_color',
			array(
				'label'     => esc_html__( 'See All Link Hover', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-all-link:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_playlist_search',
			array(
				'label'     => esc_html__( 'Playlist Search', 'motion-yt-slider' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'playlist_show_search' => 'yes',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_search_spacing',
			array(
				'label'      => esc_html__( 'Bottom Spacing', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 60 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-search-wrap' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_search_min_height',
			array(
				'label'      => esc_html__( 'Input Height', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 32, 'max' => 80 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-search' => 'min-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_search_padding',
			array(
				'label'      => esc_html__( 'Input Padding', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-search' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_search_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-search' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'playlist_search_border',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-search',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'playlist_search_box_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-search',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'playlist_search_typography',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-search',
			)
		);

		$this->start_controls_tabs( 'tabs_playlist_search_style' );

		$this->start_controls_tab(
			'tab_playlist_search_normal',
			array(
				'label' => esc_html__( 'Normal', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'playlist_search_bg_color',
			array(
				'label'     => esc_html__( 'Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-search' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_search_text_color',
			array(
				'label'     => esc_html__( 'Text Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-search' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_search_placeholder_color',
			array(
				'label'     => esc_html__( 'Placeholder Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-search::placeholder' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_search_border_color',
			array(
				'label'     => esc_html__( 'Border Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-search' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_playlist_search_focus',
			array(
				'label' => esc_html__( 'Focus', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'playlist_search_focus_border_color',
			array(
				'label'     => esc_html__( 'Focus Border', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-search:focus' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_search_focus_shadow_color',
			array(
				'label'     => esc_html__( 'Focus Glow', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-search:focus' => 'box-shadow: 0 0 0 3px {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'playlist_search_focus_box_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-search:focus',
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_control(
			'playlist_search_status_color',
			array(
				'label'     => esc_html__( 'No Results Text Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-search-status' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_playlist_items',
			array(
				'label' => esc_html__( 'Playlist Items', 'motion-yt-slider' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'playlist_item_container_heading',
			array(
				'label' => esc_html__( 'Item Container', 'motion-yt-slider' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->start_controls_tabs( 'tabs_playlist_item_state' );

		$this->start_controls_tab(
			'tab_playlist_item_normal',
			array(
				'label' => esc_html__( 'Normal', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'playlist_item_bg_color',
			array(
				'label'     => esc_html__( 'Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-item' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_item_border_color',
			array(
				'label'     => esc_html__( 'Border', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-item' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'playlist_item_border',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-item',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'playlist_item_box_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-item',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_playlist_item_hover',
			array(
				'label' => esc_html__( 'Hover', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'playlist_item_hover_bg_color',
			array(
				'label'     => esc_html__( 'Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-item:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_item_hover_border_color',
			array(
				'label'     => esc_html__( 'Border', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-item:hover' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'playlist_item_hover_border',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-item:hover',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'playlist_item_hover_box_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-item:hover',
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_playlist_item_active',
			array(
				'label' => esc_html__( 'Active', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'playlist_item_active_bg_color',
			array(
				'label'     => esc_html__( 'Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-item.is-active' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_item_active_border_color',
			array(
				'label'     => esc_html__( 'Border', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-item.is-active' => 'border-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'     => 'playlist_item_active_border',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-item.is-active',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'playlist_item_active_box_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-item.is-active',
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_responsive_control(
			'playlist_item_padding',
			array(
				'label'      => esc_html__( 'Item Padding', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_border_radius',
			array(
				'label'      => esc_html__( 'Item Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow:hidden;',
				),
			)
		);

		$this->add_responsive_control(
			'thumb_radius',
			array(
				'label'      => esc_html__( 'Thumbnail Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-thumb' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow:hidden;',
				),
			)
		);

		$this->add_control(
			'playlist_thumb_heading',
			array(
				'label'     => esc_html__( 'Thumbnail & Play Icon', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'playlist_thumb_width',
			array(
				'label'      => esc_html__( 'Thumbnail Width', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 64, 'max' => 220 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-item' => 'grid-template-columns: 28px {{SIZE}}{{UNIT}} 1fr;',
				),
				'condition'  => array(
					'playlist_slide_style!' => 'vertical',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_play_icon_size',
			array(
				'label'      => esc_html__( 'Play Icon Size', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 24, 'max' => 80 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'thumb_overlay_color',
			array(
				'label'     => esc_html__( 'Thumbnail Overlay', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-thumb:before' => 'background: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'play_icon_color',
			array(
				'label'     => esc_html__( 'Play Icon Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-play-icon' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'play_bg_color',
			array(
				'label'     => esc_html__( 'Play Icon Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-play-icon' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_item_index_color',
			array(
				'label'     => esc_html__( 'Number Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-index' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'playlist_item_index_bg_color',
			array(
				'label'     => esc_html__( 'Number Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-slide-style-vertical .motion-yt-playlist-index' => 'background-color: {{VALUE}};',
				),
				'condition' => array(
					'playlist_nav_type'     => 'slider',
					'playlist_slide_style'  => 'vertical',
				),
			)
		);

		$this->add_control(
			'playlist_item_title_color',
			array(
				'label'     => esc_html__( 'Title Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-item .motion-yt-video-title' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'playlist_item_title_spacing',
			array(
				'label'      => esc_html__( 'Title Bottom Spacing', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 32 ),
					'em' => array( 'min' => 0, 'max' => 3, 'step' => 0.1 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-content .motion-yt-video-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'playlist_item_text_heading',
			array(
				'label'     => esc_html__( 'Text', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'playlist_item_title_typography',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-item .motion-yt-video-title',
			)
		);

		$this->add_control(
			'playlist_item_meta_color',
			array(
				'label'     => esc_html__( 'Publisher / Meta Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-item .motion-yt-video-meta, {{WRAPPER}} .motion-yt-playlist-item .motion-yt-video-channel' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'playlist_item_meta_typography',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-item .motion-yt-video-meta, {{WRAPPER}} .motion-yt-playlist-item .motion-yt-video-channel',
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_navigation',
			array(
				'label'     => esc_html__( 'Navigation', 'motion-yt-slider' ),
				'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
				'condition' => array(
					'playlist_nav_type' => 'slider',
				),
			)
		);

		$this->add_control(
			'navigation_buttons_heading',
			array(
				'label' => esc_html__( 'Navigation Buttons', 'motion-yt-slider' ),
				'type'  => \Elementor\Controls_Manager::HEADING,
			)
		);

		$this->add_responsive_control(
			'arrows_size',
			array(
				'label'      => esc_html__( 'Arrow Size', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'default'    => array(
					'unit' => 'px',
					'size' => 52,
				),
				'mobile_default' => array(
					'unit' => 'px',
					'size' => 30,
				),
				'range'      => array(
					'px' => array( 'min' => 24, 'max' => 80 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-nav-btn' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'tabs_navigation_buttons_style' );

		$this->start_controls_tab(
			'tab_navigation_normal',
			array(
				'label' => esc_html__( 'Normal', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'arrows_bg',
			array(
				'label'     => esc_html__( 'Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-nav-btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrows_icon',
			array(
				'label'     => esc_html__( 'Icon Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-nav-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_navigation_hover',
			array(
				'label' => esc_html__( 'Hover', 'motion-yt-slider' ),
			)
		);

		$this->add_control(
			'arrows_hover_bg',
			array(
				'label'     => esc_html__( 'Background', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-nav-btn:hover' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'arrows_hover_icon',
			array(
				'label'     => esc_html__( 'Icon Color', 'motion-yt-slider' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .motion-yt-playlist-nav-btn:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			array(
				'name'      => 'arrows_border',
				'selector'  => '{{WRAPPER}} .motion-yt-playlist-nav-btn',
				'separator' => 'before',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'arrows_shadow',
				'selector' => '{{WRAPPER}} .motion-yt-playlist-nav-btn',
			)
		);

		$this->add_responsive_control(
			'arrows_radius',
			array(
				'label'      => esc_html__( 'Border Radius', 'motion-yt-slider' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .motion-yt-playlist-nav-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}
}
